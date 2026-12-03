<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Tax;

/*
 * 27.11.2026 oran değişiklikleri (Resmî Gazete 27.11.2026, sayı 33443):
 *  - 6183 md. 51 gecikme zammı aylık %3,7 → %3,2 (12028 sayılı Cumhurbaşkanı Kararı; kararda ayrı yürürlük tarihi yok →
 *    yayım günü 27.11.2026).
 *  - 6183 md. 48 tecil faizi (vergi dairesi) yıllık %39 → %29 (Tahsilat Genel Tebliği Seri: C Sıra No: 10; yayımı tarihinde
 *    yürürlükte). SGK tecil faizi (sgk_tecil_faizi) değişmez: 5510 md. 88 gereği 6183'ü SGK alacaklarında Kurum uygular;
 *    vergi tecil aracı artık ayrı "vergi_tecil_faizi" anahtarını kullanır.
 *
 * Yapılanlar (idempotent; panelde değiştirilmiş değere dokunulmaz):
 *  - settings.gecikmezammi_oran_tarihcesi: JSON'da 2026-11-27 ve sonrası satır yoksa ["2026-11-27",3.2] eklenir (geçmiş
 *    satırlar korunur, panel düzenlemesi olsa da). JSON bozuksa dokunulmaz, not düşülür.
 *  - param_values: gecikme_zammi_aylik = 3.2 ve vergi_tecil_faizi = 29 (valid_from 2026-11-27, yayında) — anahtarın
 *    2026-11-27 veya sonrası bir dönem kaydı yoksa. Temel değerler (Site Ayarları) değişmez; geçmiş tarihli hesaplar eski oranla.
 *  - settings.vergi_tecil_faizi: yoksa temel değer 39 ile eklenir (13.11.2025–26.11.2026 oranı).
 *  - settings.fact_2_value (ana sayfa bilgi kutusu): yalnız "%3,7" ise "%3,2". Etiketler yalnız eski varsayılan metinse.
 *  - tools.content / faq_json (gecikme zammı, pişmanlık, vergi tecil, SGK tecil) ve pages "gecikme-zammi-ve-tecil-faizi-orani":
 *    yalnız mevcut metin bir önceki varsayılanla (sha256, 0010 kalıbı) eşleşiyorsa koddaki yeni metinle güncellenir;
 *    eşleşmeyen (panelden düzenlenmiş) metin için audit_log'a not yazılır (komut satırında ekrana da).
 */
return [
    'description' => '27.11.2026 oranları: gecikme zammı %3,2 (12028 s. CK), vergi tecil faizi %29 (Seri: C No: 10)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));
        $tarih = '2026-11-27';

        // 1) Gecikme zammı oran tarihçesi (JSON)
        $eskiTarihce = '[["2009-11-19",1.95],["2010-10-19",1.4],["2018-09-05",2],["2019-07-01",2.5],["2019-10-02",2],["2019-12-30",1.6],["2022-07-21",2.5],["2023-11-14",3.5],["2024-05-21",4.5],["2025-11-13",3.7]]';
        $yeniTarihce = '[["2009-11-19",1.95],["2010-10-19",1.4],["2018-09-05",2],["2019-07-01",2.5],["2019-10-02",2],["2019-12-30",1.6],["2022-07-21",2.5],["2023-11-14",3.5],["2024-05-21",4.5],["2025-11-13",3.7],["2026-11-27",3.2]]';
        $row = $db->fetch("SELECT svalue, default_value FROM settings WHERE skey = 'gecikmezammi_oran_tarihcesi'");
        if ($row) {
            $cur = (string) $row['svalue'];
            $t = json_decode($cur, true);
            $gecerli = is_array($t) && $t !== [];
            $var = false;
            foreach ($gecerli ? $t : [] as $r) {
                if (!is_array($r) || count($r) < 2 || !is_string($r[0]) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $r[0]) || !is_numeric($r[1])) {
                    $gecerli = false;
                    break;
                }
                $var = $var || $r[0] >= $tarih;
            }
            if (!$gecerli) {
                $notlar[] = 'gecikmezammi_oran_tarihcesi okunamadı; ["2026-11-27",3.2] satırını elle ekleyin';
            } elseif (!$var) {
                if (trim($cur) === $eskiTarihce) {
                    $yeni = $yeniTarihce;
                } else {
                    $t[] = [$tarih, 3.2];
                    usort($t, static fn ($a, $b) => strcmp($a[0], $b[0]));
                    $yeni = (string) json_encode(array_map(static fn ($r) => [$r[0], $r[1]], $t));
                }
                $db->update('settings', ['svalue' => $yeni, 'updated_at' => $now], 'skey = :k', ['k' => 'gecikmezammi_oran_tarihcesi']);
            }
            if (($row['default_value'] ?? null) === $eskiTarihce) {
                $db->update('settings', ['default_value' => $yeniTarihce], 'skey = :k', ['k' => 'gecikmezammi_oran_tarihcesi']);
            }
        }

        // 2) Vergi dairesi tecil faizi: ayrı anahtar (temel değer 39); SGK oranı ayrı kalır
        if (!$db->value("SELECT 1 FROM settings WHERE skey = 'vergi_tecil_faizi'")) {
            $db->insert('settings', ['skey' => 'vergi_tecil_faizi', 'svalue' => '39', 'sgroup' => 'parametreler',
                'label' => 'Vergi dairesi tecil faizi — yıllık % (6183 md. 48, Tahsilat Genel Tebliği; temel değer, 27.11.2026\'dan itibaren %29 Parametre dönemlerinde — Seri: C Sıra No: 10)',
                'stype' => 'text', 'sort_order' => 10, 'updated_at' => $now, 'default_value' => '39']);
        }

        // 3) Dönemli değerler (yürürlük 27.11.2026)
        foreach ([
            ['gecikme_zammi_aylik', '3.2', '12028 sayılı Cumhurbaşkanı Kararı (RG 27.11.2026, sayı 33443), 6183 md. 51'],
            ['vergi_tecil_faizi', '29', 'Tahsilat Genel Tebliği Seri: C Sıra No: 10 (RG 27.11.2026, sayı 33443), 6183 md. 48'],
        ] as [$k, $v, $not]) {
            if (!$db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from >= ?', [$k, $tarih])) {
                $db->insert('param_values', ['skey' => $k, 'valid_from' => $tarih, 'svalue' => $v, 'status' => 'yayinda', 'note' => $not, 'updated_at' => $now]);
            }
        }

        // 4) Ana sayfa bilgi kutusu ve etiketler (yalnız eski varsayılan değer/metinse)
        $db->query("UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = 'fact_2_value' AND svalue = ?", ['%3,2', $now, '%3,7']);
        $db->query("UPDATE settings SET default_value = ? WHERE skey = 'fact_2_value' AND default_value = ?", ['%3,2', '%3,7']);
        foreach ([
            ['gecikme_zammi_aylik', 'Gecikme zammı — aylık % (6183 md. 51)', 'Gecikme zammı — aylık % (6183 md. 51; temel değer, 27.11.2026\'dan itibaren %3,2 Parametre dönemlerinde — 12028 s. CK)'],
            ['sgk_tecil_faizi', 'SGK tecil faizi — yıllık % (6183 s.K. md. 48)', 'SGK tecil faizi — yıllık % (6183 s.K. md. 48, 5510 md. 88; SGK alacaklarında oranı Kurum uygular, vergi dairesi oranından ayrıdır)'],
        ] as [$k, $eski, $yeni]) {
            $db->query('UPDATE settings SET label = ? WHERE skey = ? AND label = ?', [$yeni, $k, $eski]);
        }

        // 5) Araç içerikleri ve SSS: bir önceki varsayılanla eşleşiyorsa koddaki (meta.php) yeni metin
        $onceki = [
            'gecikme-zammi-hesaplama' => ['gecikmezammi', 'ef3fc57bcc9ac9eaa8de0ce3fb170367834a8bffa6d255ce734e64ce9db3cd0c', '26991bd71988ce8c5d02b4320d211de53ddd8a1f1f9611722cdb261f57572fcc'],
            'pismanlik-zammi-hesaplama' => ['pismanlik', 'f9ce2020de04a449dc607de2ab3c58792d3694fa1065537c187db58260c0815c', '6822ebbba958012641ac54a55f7a0b211f9d4b0b393b009dc045655e7e90a502'],
            'tecil-faizi-hesaplama' => ['vergitecil', '5274b04e1f142ed552d2f94370b1d6452df1582f50f1f2b1e35e40147ef946d3', 'f620ade7d6cb0800143eeecc2cfe3cdd43f3d79ce6b4e2b211b12eb38800ce67'],
            'sgk-borcu-taksitlendirme-hesaplama' => ['sgktecil', '75f14fba814335a40e95488acec22dd786f34d3d4224605e9cd3d7668a5fd709', '5b08ea9d3c4adf85e2e804d50421f0c0c35af48d7194e5ea78a4e42862f2bea7'],
        ];
        foreach ($onceki as $slug => [$modul, $hContent, $hFaq]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT content, faq_json FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $m = require $f;
            $yeni = ['content' => (string) ($m['content'] ?? ''), 'faq_json' => (string) json_encode($m['faq'] ?? [], JSON_UNESCAPED_UNICODE)];
            $upd = [];
            foreach (['content' => $hContent, 'faq_json' => $hFaq] as $alan => $h) {
                $cur = $sha($row[$alan]);
                if ($cur === $sha($yeni[$alan])) {
                    continue; // zaten güncel
                }
                if ($cur === $h) {
                    $upd[$alan] = $yeni[$alan];
                } else {
                    $notlar[] = "{$slug} {$alan} panelden değiştirilmiş; 27.11.2026 oranlarını elle güncelleyin (Kod ile eşitle)";
                }
            }
            if ($upd) {
                $db->update('tools', $upd + ['updated_at' => $now, 'content_updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }

        // 6) Oran sayfası
        $slug = 'gecikme-zammi-ve-tecil-faizi-orani';
        $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
        $sayfalar = require dirname(__DIR__) . '/content/oranlar.php';
        if ($row && isset($sayfalar[$slug])) {
            $yeni = (string) $sayfalar[$slug][1];
            $cur = $sha($row['content']);
            if ($cur === 'e6bd38a486624b48b594f0a0758ab81bad142e76b02ad808809a79bbb2002155') {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            } elseif ($cur !== $sha($yeni)) {
                $notlar[] = "Sayfa {$slug} panelden değiştirilmiş; 27.11.2026 oranlarını elle güncelleyin";
            }
        }

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0049: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0049 not: {$n}\n");
            }
        }
        Tax::flush();
        Cache::clear();
    },
];
