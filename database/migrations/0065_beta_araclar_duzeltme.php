<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;

/*
 * Beta araçlar denetimi düzeltmeleri (docs/denetim/beta-araclar-denetimi.md: M1 + m1–m7): desi-hesaplama ve huzur-hakki-hesaplama. İdempotent.
 *  1. Ayar desi_bolen_secenekleri: seçeneklere tür eklendi ([ad, bölen, tür]; "kg" = sonuç kg, "iata" = sonuç kg + IATA TACT 3.9.4
 *     yuvarlaması). Yalnız değer bir önceki varsayılanla birebir aynıysa yeni varsayılana çevrilir; panelden değiştirilmişse dokunulmaz,
 *     audit_log'a not düşülür (IATA seçeneğine elle ,"iata" eklenmeli). default_value her durumda yeni varsayılan olur.
 *  2. tools content / faq_json (iki araç): yalnız mevcut metin bir önceki varsayılanla (sha256; 0064 kalıbı) aynıysa meta.php'deki yeni
 *     metinle güncellenir; panelden düzenlenmişse dokunulmaz, not düşülür. status'a DOKUNULMAZ.
 *  3. Formüller (yalnız desi ve huzurhakki; 0045/0052 kuralı, docs/panel/formul-sistemi.md §7): kaydı yoksa sürüm 1; kaydı varsa YALNIZ son
 *     sürüm sistemin eklediği ve yayındaki sürümse ve koddaki tanım farklıysa yeni sürüm eklenir; testler geçerse yayına alınır.
 *     Yöneticinin dokunduğu formüle dokunulmaz (desi aracı o durumda IATA seçeneğinde koddaki hesabı kullanır: Calculator::formulIataBilir).
 */
return [
    'description' => 'Beta araçlar düzeltmesi: desi IATA 0,5 kg yuvarlaması ve kg birimi, huzur hakkı resmî kaynaklar ve 2 puan teşvik (içerik + formül)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // 1. Desi bölen seçenekleri
        $eskiSecenek = '[["Yurt içi kargo (yaygın)",3000],["Uluslararası ekspres",5000],["Hava kargo (IATA)",6000]]';
        $yeniSecenek = '[["Yurt içi kargo (yaygın)",3000],["Uluslararası ekspres",5000,"kg"],["Hava kargo (IATA)",6000,"iata"]]';
        $row = $db->fetch('SELECT svalue FROM settings WHERE skey = ?', ['desi_bolen_secenekleri']);
        if ($row) {
            $upd = [];
            $cur = trim((string) $row['svalue']);
            if ($cur === $eskiSecenek) {
                $upd['svalue'] = $yeniSecenek;
                $upd['updated_at'] = $now;
            } elseif ($cur !== $yeniSecenek) {
                $notlar[] = 'desi_bolen_secenekleri panelden değiştirilmiş; IATA seçeneğine üçüncü öğe olarak "iata", uluslararası seçeneklere "kg" ekleyin (ör. ' . $yeniSecenek . ')';
            }
            $db->update('settings', $upd + ['default_value' => $yeniSecenek, // default_value: 0041
                'label' => 'Desi: araçtaki hazır bölen seçenekleri (JSON [ad, bölen, tür]; tür desi | kg (sonuç kg) | iata (sonuç kg + IATA TACT 3.9.4: ölçü tam cm, bir üst 0,5 kg); resmî değer değil, sektör uygulaması)'],
                'skey = :k', ['k' => 'desi_bolen_secenekleri']);
        }

        // 2. İçerik ve SSS: slug => [modül, [alan => bir önceki varsayılanın sha256 özeti]]
        $araclar = [
            'desi-hesaplama' => ['desi', [
                'content' => '507e49f7b0211b582937b81c3f0073280d058d1c40e68849240c6a8ddf35e3e0',
                'faq_json' => '03941ebec1a30661fdd41e612d6c1bcc35779c777dff0d4015c0163eaed0e8d7']],
            'huzur-hakki-hesaplama' => ['huzurhakki', [
                'content' => '53861a03b263cc6242e6ff29c70de11daf6cd8f870697db8d90d2ab402302961',
                'faq_json' => 'd5a0e0fca351ebb081a16ba2e36d91cad3c91059128288856b964540e9dde8f4']],
        ];
        foreach ($araclar as $slug => [$modul, $alanlar]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT content, faq_json FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $m = require $f;
            $kod = [
                'content' => (string) ($m['content'] ?? ''),
                'faq_json' => isset($m['faq']) ? (string) json_encode($m['faq'], JSON_UNESCAPED_UNICODE) : '',
            ];
            $upd = [];
            foreach ($alanlar as $alan => $onceki) {
                $yeni = $kod[$alan];
                $cur = $sha($row[$alan]);
                if ($yeni === '' || $cur === $sha($yeni)) {
                    continue;
                }
                if ($cur === $onceki) {
                    $upd[$alan] = $yeni;
                } else {
                    $notlar[] = "{$slug} " . ($alan === 'content' ? 'içeriği' : 'SSS') . ' panelden değiştirilmiş; denetim düzeltmelerini (docs/denetim/beta-araclar-denetimi.md) elle uygulayın (Kod ile eşitle)';
                }
            }
            if ($upd) {
                $upd['updated_at'] = $now;
                if (isset($upd['content'])) {
                    $upd['content_updated_at'] = $now;
                }
                $db->update('tools', $upd, 'slug = :s', ['s' => $slug]);
            }
        }

        // 3. Formüller (yalnız bu iki araç; sistem sürümü kuralı)
        foreach (['desi', 'huzurhakki'] as $modul) {
            $kayit = Depo::formul($modul);
            $son = null;
            if ($kayit !== null) {
                $son = Depo::sonSurum((int) $kayit['id']);
                if ($son === null || (int) $son['admin_id'] !== 0 || (string) $son['degistiren'] !== 'Sistem' || (int) $son['yayinda'] !== 1) {
                    $notlar[] = "{$modul} formülü panelden değiştirilmiş; koddaki yeni sürüm (app/tools/{$modul}/formul.json) içe aktarılmadı";
                    continue;
                }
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
            if ($son !== null && json_decode((string) $son['tanim'], true) == $d['kaynak']) {
                continue;
            }
            $testler = Tanim::testler($d, [Arac::class, 'paramOku']);
            $ad = (string) ($db->value('SELECT name FROM tools WHERE module = ?', [$modul]) ?: $modul);
            $not = $modul === 'desi'
                ? 'Sistem güncellemesi: IATA seçeneğinde TACT 3.9.4 yuvarlaması (ölçü tam cm, bir üst 0,5 kg) (migration 0065).'
                : 'Sistem güncellemesi: teşvik puanı seçime göre (imalat / imalat dışı), yeni testler (migration 0065).';
            $no = Depo::yeniSurum($modul, $ad, $d['kaynak'], $not, $testler, 'Sistem', 0);
            $gecti = $testler !== [] && array_filter($testler, static fn (array $r): bool => !$r['gecti']) === [];
            if ($gecti) {
                Depo::yayinla((int) Depo::formul($modul)['id'], $no);
            }
        }
        Arac::flush();

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0065: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0065 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
