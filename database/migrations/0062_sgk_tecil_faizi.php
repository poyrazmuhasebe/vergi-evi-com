<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Tax;

/*
 * SGK tecil faizi 27.11.2026'dan itibaren yıllık %29 (denetim: docs/denetim/otomatik-guncelleme-denetimi.md MAJOR-3).
 * Dayanak: Tahsilat Genel Tebliği (Seri: C Sıra No: 10), RG 27.11.2026 sayı 33443 — "yıllık %39 olarak uygulanmakta olan tecil faizi
 * oranı bu Tebliğin yayımı tarihinden itibaren yıllık %29"; 5510 sayılı Kanun md. 88: SGK alacaklarında 6183 uygulanır, istisnalar
 * yalnız md. 51, 102 ve 106'dır (md. 48 tecil istisna DEĞİL). Önceki uygulamalar da aynı: Seri: C No: 9 (13.11.2025) ile SGK tecil
 * faizi 48 → 39; Seri: B No: 20'deki geçici %29 SGK Genelgesi 2026/15 ile uygulandı.
 *
 * DÜZELTME NOTU: migration 0049'un açıklamasındaki "SGK tecil faizi (sgk_tecil_faizi) değişmez: 5510 md. 88 gereği 6183'ü SGK
 * alacaklarında Kurum uygular" varsayımı yanlıştı — md. 88 Kurumun 6183'ü (dolayısıyla tebliğle belirlenen tecil faizini) uygulamasını
 * gerektirir. 0049 dosyası değiştirilmez (uygulanmış migration); düzeltme bu migration'dadır.
 *
 * Yapılanlar (idempotent; panelde değiştirilmiş değere/metne dokunulmaz):
 *  - param_values: sgk_tecil_faizi = 29 (valid_from 2026-11-27, yayında) — anahtarın 2026-11-27 veya sonrası bir dönem kaydı yoksa
 *    (0049'un vergi_tecil_faizi kalıbı). Temel değer (39) değişmez; 27.11.2026 öncesi tarihli hesaplar %39 ile kalır.
 *  - Dönem satırı: param_values'ta parametre_yili satırı olmayan her yürürlük tarihine (0049'un 2026-11-27 kayıtları dahil) dönem
 *    satırı eklenir; yoksa Parametre dönemleri ekranı o dönemi düzenleyemez ("Dönem bulunamadı"; denetim MINOR-1).
 *  - settings.sgk_tecil_faizi etiketi: yalnız 0049'un yazdığı metinse yeni metin (dev/seed-data.php ile aynı).
 *  - tools (sgk-borcu-taksitlendirme-hesaplama) content / faq_json ve pages "gecikme-zammi-ve-tecil-faizi-orani": yalnız mevcut metin
 *    bir önceki varsayılanla (sha256, 0049 kalıbı) eşleşiyorsa koddaki yeni metinle; eşleşmeyen için audit_log notu.
 */
return [
    'description' => 'SGK tecil faizi %29 (27.11.2026; Tahsilat GT Seri: C No: 10 + 5510 md. 88), dönem satırları, SGK tecil metinleri',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));
        $tarih = '2026-11-27';

        // 1) Dönemli değer
        if (!$db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from >= ?', ['sgk_tecil_faizi', $tarih])) {
            $db->insert('param_values', ['skey' => 'sgk_tecil_faizi', 'valid_from' => $tarih, 'svalue' => '29', 'status' => 'yayinda',
                'note' => 'Tahsilat Genel Tebliği Seri: C Sıra No: 10 (RG 27.11.2026, sayı 33443), 6183 md. 48; 5510 md. 88', 'updated_at' => $now]);
        }

        // 2) Dönem satırı (parametre_yili) olmayan yürürlük tarihleri
        $donemli = [];
        foreach ($db->fetchAll('SELECT valid_from, skey, status FROM param_values') as $r) {
            $d = substr((string) $r['valid_from'], 0, 10);
            $donemli[$d] ??= ['donem' => false, 'yayinda' => false];
            $donemli[$d]['donem'] = $donemli[$d]['donem'] || $r['skey'] === 'parametre_yili';
            $donemli[$d]['yayinda'] = $donemli[$d]['yayinda'] || $r['status'] === 'yayinda';
        }
        foreach ($donemli as $d => $x) {
            if (!$x['donem']) {
                $db->insert('param_values', ['skey' => 'parametre_yili', 'valid_from' => $d, 'svalue' => substr($d, 0, 4),
                    'status' => $x['yayinda'] ? 'yayinda' : 'taslak', 'note' => $d === $tarih ? '27.11.2026 oranları (RG 33443)' : 'Dönem satırı (0062)', 'updated_at' => $now]);
            }
        }

        // 3) Parametre etiketi
        $db->query('UPDATE settings SET label = ? WHERE skey = ? AND label = ?', [
            'SGK tecil faizi — yıllık % (6183 s.K. md. 48, 5510 md. 88; temel değer, 27.11.2026\'dan itibaren %29 Parametre dönemlerinde — Seri: C Sıra No: 10)',
            'sgk_tecil_faizi',
            'SGK tecil faizi — yıllık % (6183 s.K. md. 48, 5510 md. 88; SGK alacaklarında oranı Kurum uygular, vergi dairesi oranından ayrıdır)',
        ]);

        // 4) SGK tecil aracı içeriği ve SSS (bir önceki varsayılan = 0049 sonrası metin)
        $slug = 'sgk-borcu-taksitlendirme-hesaplama';
        $f = ROOT_PATH . '/app/tools/sgktecil/meta.php';
        $row = $db->fetch('SELECT content, faq_json FROM tools WHERE slug = ?', [$slug]);
        if ($row && is_file($f)) {
            $m = require $f;
            $yeni = ['content' => (string) ($m['content'] ?? ''), 'faq_json' => (string) json_encode($m['faq'] ?? [], JSON_UNESCAPED_UNICODE)];
            $onceki = ['content' => '5062198f7d38b9aa894f3dac295a10fb86509c7734cb62fe1d5776945d4ad09b', 'faq_json' => '5b08ea9d3c4adf85e2e804d50421f0c0c35af48d7194e5ea78a4e42862f2bea7'];
            $upd = [];
            foreach ($onceki as $alan => $h) {
                $cur = $sha($row[$alan]);
                if ($cur === $sha($yeni[$alan])) {
                    continue;
                }
                if ($cur === $h) {
                    $upd[$alan] = $yeni[$alan];
                } else {
                    $notlar[] = "{$slug} {$alan} panelden değiştirilmiş; SGK tecil faizini (%29, 27.11.2026) elle güncelleyin (Kod ile eşitle)";
                }
            }
            if ($upd) {
                $db->update('tools', $upd + ['updated_at' => $now, 'content_updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }

        // 5) Oran sayfası (SGK cümlesi)
        $sayfa = 'gecikme-zammi-ve-tecil-faizi-orani';
        $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$sayfa]);
        $sayfalar = require dirname(__DIR__) . '/content/oranlar.php';
        if ($row && isset($sayfalar[$sayfa])) {
            $yeni = (string) $sayfalar[$sayfa][1];
            $cur = $sha($row['content']);
            if ($cur === '052990ef919659719c025166875248557e62d9958345ab7aee843c5b2d54befd') {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'slug = :s', ['s' => $sayfa]);
            } elseif ($cur !== $sha($yeni)) {
                $notlar[] = "Sayfa {$sayfa} panelden değiştirilmiş; SGK tecil faizi cümlesini (%29, 5510 md. 88) elle güncelleyin";
            }
        }

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0062: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0062 not: {$n}\n");
            }
        }
        Tax::flush();
        Cache::clear();
    },
];
