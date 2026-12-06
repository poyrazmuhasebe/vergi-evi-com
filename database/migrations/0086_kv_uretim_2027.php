<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;
use App\Core\Tax;

/*
 * Kurumlar vergisi 2027+ üretim kazancı (KVK md. 32/8, 7582 s.K. md. 8, RG 04.06.2026; 26 Seri No. KVGT, RG 04.07.2026 sayı 33300).
 * Ayrıntı: docs/arastirma/kurumlar-vergisi-2027-uretim.md. İdempotent; SQLite ve MySQL uyumlu; panelde değiştirilmiş değere dokunulmaz.
 *  1) settings: kurumlarvergisi_uretim_puan_7582 = 12.5 (Yıllık Parametreler; 2027 ve sonraki hesap dönemlerinde üretim puanı —
 *     App\Tools\Kurumlarvergisi\Calculator::params seçer). Dönemli kayıt (param_values 2027-01-01) BİLİNÇLİ OLARAK kullanılmadı:
 *     2027-01-01 dönemi yalnız bu anahtarla açılırsa parametre_yili 2027 olur (tüm araçlar "2027 parametreleri" der) ya da yönetici
 *     o tarihte taslak dönem açamaz ("dönem zaten var"). Kayıt yoksa Tax meta varsayılanı (12.5) okunur; satır yalnız panelden düzenleme içindir.
 *     kurumlarvergisi_uretim_puan etiketi (2025–2026) yalnız eski varsayılan metinse güncellenir.
 *  2) Formüller (kurumlarvergisi, gecicivergi, asgarikv): matrahı aşan ihracat + üretim payında önce puanı yüksek olan (uretim_once;
 *     2026'ya kadar sonuç değişmez) + 2027 testleri. 0077 kuralı: son sürüm sistemin eklediği ve yayındaki ise yeni sürüm eklenir, testler
 *     geçerse yayına alınır; yöneticinin dokunduğu formüle dokunulmaz (audit_log notu).
 */
return [
    'description' => 'Kurumlar vergisi 2027+ üretim kazancı 12,5 puan (7582 s.K., 26 Seri No. KVGT): parametre ve formül sürümleri',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];

        // 1) Parametre
        $etiket = 'Üretim kazancı indirimi — 2027 ve sonraki dönemler (puan; KVK 32/8, 7582 s.K. md. 8; 26 Seri No. KVGT: %25 − 12,5 = %12,5)';
        if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', ['kurumlarvergisi_uretim_puan_7582'])) {
            $row = ['skey' => 'kurumlarvergisi_uretim_puan_7582', 'svalue' => '12.5', 'sgroup' => 'parametreler', 'label' => $etiket,
                'stype' => 'text', 'sort_order' => 68, 'updated_at' => $now];
            try {
                $db->insert('settings', $row + ['default_value' => '12.5']);
            } catch (\Throwable) {
                $db->insert('settings', $row); // default_value sütunu yok (0041 öncesi)
            }
        }
        $db->query('UPDATE settings SET label = ? WHERE skey = ? AND label = ?', [
            'Üretim kazancı indirimi (puan, KVK 32/8; 2025–2026 dönemleri, 7351 s.K.)', 'kurumlarvergisi_uretim_puan', 'Üretim kazancı indirimi (puan, KVK 32/8; 2026)',
        ]);
        Tax::flush();

        // 2) Formüller (0077 kuralı)
        foreach (['kurumlarvergisi', 'gecicivergi', 'asgarikv'] as $modul) {
            if (!is_file(APP_PATH . '/tools/' . $modul . '/formul.json')) {
                continue;
            }
            $kayit = Depo::formul($modul);
            if ($kayit === null) {
                continue; // formül hiç eklenmemiş: araç koddaki hesabı kullanır (kod güncel)
            }
            $son = Depo::sonSurum((int) $kayit['id']);
            if ($son === null || (int) $son['admin_id'] !== 0 || (string) $son['degistiren'] !== 'Sistem' || (int) $son['yayinda'] !== 1) {
                $notlar[] = $modul . ' formülü panelden değiştirilmiş; 2027 üretim kazancı için formul.json (uretim_once adımı ve 2027 testleri) ile karşılaştırın';
                continue;
            }
            $t = Arac::kodTanimi($modul);
            if ($t === null) {
                continue;
            }
            try {
                $d = Tanim::derle($t, Arac::izinliParametreler());
            } catch (Hata $e) {
                $notlar[] = $modul . ' formülü derlenemedi: ' . $e->getMessage();
                continue;
            }
            if (json_decode((string) $son['tanim'], true) == $d['kaynak']) {
                continue;
            }
            $testler = Tanim::testler($d, [Arac::class, 'paramOku']);
            $ad = (string) ($db->value('SELECT name FROM tools WHERE module = ?', [$modul]) ?: $modul);
            $no = Depo::yeniSurum($modul, $ad, $d['kaynak'], 'Sistem güncellemesi: 2027+ üretim kazancı 12,5 puan, matrahı aşan payda önce yüksek puan (migration 0086; 7582 s.K., 26 Seri No. KVGT).',
                $testler, 'Sistem', 0);
            if ($testler !== [] && array_filter($testler, static fn (array $r): bool => !$r['gecti']) === []) {
                Depo::yayinla((int) Depo::formul($modul)['id'], $no);
            } else {
                $notlar[] = $modul . ' formülünün yeni sürümü (' . $no . ') testleri geçmediği için yayına alınmadı';
            }
        }
        Arac::flush();

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0086: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0086 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
