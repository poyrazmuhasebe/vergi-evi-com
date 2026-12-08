<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;

/*
 * Formül hata metinleri (smmmucret, memurmaasi, sgkprimi, ucretbeyan, sgktesvik formul.json): bir tutar ya da tarife eksik olduğunda
 * çıkan doğrulama mesajı "…tanımlı değil; lütfen daha sonra tekrar deneyin." yerine neyin eksik olduğunu ve ne yapılacağını söyler.
 * Eksik veri kendiliğinden tamamlanmadığı için "daha sonra deneyin" yanıltıcıydı.
 *
 * Koruma: son sürüm sistemin eklediği ve yayındaki ise VE tanımı koddaki tanımın yalnız bu hata metinlerinin eski hâllerinden biriyle
 * (bir önceki metin ya da ondan önceki yönetici dilli metin) aynısıysa yeni sürüm eklenir; taban testleri geçerse yayına alınır.
 * Başka her farkta (yöneticinin değişikliği ya da bekleyen başka kod değişikliği) dokunulmaz, audit_log'a not düşülür. İdempotent.
 */
return [
    'description' => 'Formül hata metinleri: eksik tutar ya da tarifede neyin eksik olduğunu söyleyen mesaj',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        // modül => [yeni metin => [eski metinler, yeniden eskiye]]
        $metinler = [
            'smmmucret' => ['Seçilen hizmet ve il grubu için tarifede tutar yok; ücret hesaplanamadı. Bu eksiği Hata bildirin bağlantısından iletin.' => [
                'Bu hesap için gerekli tarife tutarı tanımlı değil; lütfen daha sonra tekrar deneyin.',
                "Tarife parametresinde bu satır bulunamadı; Yıllık Parametreler'deki tarife tablosunu kontrol edin.",
            ]],
            'memurmaasi' => ['Seçilen engellilik derecesinin indirim tutarı eksik; maaş hesaplanamadı. Hata bildirin bağlantısından haber verin.' => [
                'Bu engellilik derecesi için indirim tutarı tanımlı değil; lütfen daha sonra tekrar deneyin.',
                'Engellilik indirimi tutarı geçersiz (Yıllık Parametreler: engelli_indirim_tutarlari).',
            ]],
            'sgkprimi' => ['SGK prim oranları eksik ya da birbiriyle uyumsuz; prim hesaplanamadı. Sorunu Hata bildirin bağlantısından iletin.' => [
                'Bu hesap için gerekli SGK oranları tanımlı değil; lütfen daha sonra tekrar deneyin.',
                'SGK oran parametreleri tutarsız; Yıllık Parametreler ekranını kontrol edin.',
            ]],
            'ucretbeyan' => ['Gelir vergisi tarifesinin dilim sınırları eksik olduğu için beyan sınırı kontrol edilemedi; Hata bildirin bağlantısından haber verin.' => [
                'Bu hesap için gerekli gelir vergisi tarifesi tanımlı değil; lütfen daha sonra tekrar deneyin.',
                'Ücret tarifesinde en az dört sınırlı gelir dilimi olmalı; parametreleri kontrol edin.',
            ]],
            'sgktesvik' => ['Asgari ücret ya da SGK tavan tutarı eksik olduğu için teşvik hesaplanamadı; sayfanın altındaki Hata bildirin bağlantısından haber verin.' => [
                'Bu hesap için gerekli asgari ücret ve tavan bilgisi tanımlı değil; lütfen daha sonra tekrar deneyin.',
                'Asgari ücret ve tavan katsayısı parametreleri geçersiz.',
            ]],
        ];
        $jf = JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION;
        foreach ($metinler as $modul => $degisim) {
            $kayit = Depo::formul($modul);
            if ($kayit === null) {
                continue; // formül hiç eklenmemiş: ilk sürümü koddaki güncel tanımdan gelir
            }
            $t = Arac::kodTanimi($modul);
            if ($t === null) {
                continue;
            }
            try {
                $d = Tanim::derle($t, Arac::izinliParametreler());
            } catch (Hata) {
                continue;
            }
            $son = Depo::sonSurum((int) $kayit['id']);
            $sonTanim = $son === null ? null : json_decode((string) $son['tanim'], true);
            if ($sonTanim == $d['kaynak']) {
                continue; // zaten güncel
            }
            $kodJson = (string) json_encode($d['kaynak'], $jf);
            $yeni = (string) array_key_first($degisim);
            $eskiTanimMi = false;
            foreach ($degisim[$yeni] as $eskiMetin) {
                $eski = json_decode(strtr($kodJson, [$yeni => $eskiMetin]), true);
                if (is_array($eski) && $sonTanim == $eski) {
                    $eskiTanimMi = true;
                    break;
                }
            }
            $sistemin = $son !== null && (int) $son['admin_id'] === 0 && (string) $son['degistiren'] === 'Sistem' && (int) $son['yayinda'] === 1;
            if (!$sistemin || !$eskiTanimMi) {
                $notlar[] = "{$modul} formülü panelden ya da başka bir kod değişikliğiyle farklı; eksik tutar hata metnini formül ekranından elle güncelleyin ({$yeni})";
                continue;
            }
            $testler = Tanim::testler($d, [Arac::class, 'paramOku']);
            $ad = (string) ($db->value('SELECT name FROM tools WHERE module = ?', [$modul]) ?: $modul);
            $no = Depo::yeniSurum($modul, $ad, $d['kaynak'], 'Sistem güncellemesi: eksik tutar hata metni (migration 0095).', $testler, 'Sistem', 0);
            if ($testler !== [] && array_filter($testler, static fn (array $r): bool => !$r['gecti']) === []) {
                Depo::yayinla((int) Depo::formul($modul)['id'], $no);
            } else {
                $notlar[] = "{$modul} formülünün yeni sürümü (hata metni) testlerden geçmediği için yayına alınmadı; formül ekranından inceleyin";
            }
        }
        Arac::flush();

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0095: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0095 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
