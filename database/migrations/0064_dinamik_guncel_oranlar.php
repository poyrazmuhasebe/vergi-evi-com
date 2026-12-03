<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Dinamik "güncel oran" cümleleri (iş OG sonrası): otomatik güncelleme parametre tablolarını değiştirdiğinde sayfa METİNLERİNDEKİ
 * "güncel/son değer" cümleleri de değişsin diye sabit sayılar render anında çözülen yer tutucularla değiştirildi
 * ({{kira:oran}}, {{kira:uygulama-ay}}, {{reeskont:oran}}, {{kredikarti:akdi-1}}, {{tablo:kredikarti}}, {{gecikme:baslangic}},
 * {{deger:vergi_tecil_faizi}}, {{yiufe:son-ay}}, {{tufe:sonraki-ay}} …; App\Core\RateWidgets). Tarihli örnek hesaplar sabit kalır ve
 * "… yenilemesi örneği" olarak işaretlendi. İdempotent.
 *  - pages (oranlar: kira-artis-orani, yi-ufe-endeksi, gecikme-zammi-ve-tecil-faizi-orani): yalnız mevcut metin bir önceki
 *    varsayılanla (sha256; 0010/0053/0062 kalıbı) birebir aynıysa database/content/oranlar.php'deki yeni metinle güncellenir.
 *  - tools content / faq_json (kira artış, reeskont, kredi kartı, enflasyon, gecikme zammı, tecil faizi, SGK tecil): aynı kural,
 *    yeni metin meta.php'den (Kod ile eşitle de "code" durumundaki alanları aynı metne taşır; bu migration aktarım geçmişi olmayan
 *    kurulumlarda da çalışsın diye ayrıca uygular). content değişince content_updated_at ilerler.
 *  - Panelden düzenlenmiş metne dokunulmaz; audit_log'a not düşülür. Zaten yeni metinle aynıysa hiçbir şey yapılmaz.
 */
return [
    'description' => 'Güncel oran cümleleri yer tutucuya (kira, Yİ-ÜFE, reeskont, kredi kartı, gecikme zammı, tecil faizi; panelden düzenlenmemişse)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // Oran sayfaları: slug => bir önceki varsayılan içeriğin sha256 özeti
        $sayfalar = [
            'kira-artis-orani' => '7a58b77a03f625999173da840a889b8a85f9ba8beb947097dd42beef7c28e304',
            'yi-ufe-endeksi' => '1aa56440a106adb55990dc2bcd349ae10b136a6602fe4b2f86159d8c04def4d0',
            'gecikme-zammi-ve-tecil-faizi-orani' => '80abe87fb7f9907b322878904ab096d5d7cd80266f7ca5adbdc51b926a6e6015',
        ];
        $oranlar = require dirname(__DIR__) . '/content/oranlar.php';
        foreach ($sayfalar as $slug => $onceki) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ? AND section = ?', [$slug, 'oranlar']);
            if (!$row || !isset($oranlar[$slug])) {
                continue;
            }
            $yeni = (string) $oranlar[$slug][1];
            $cur = $sha($row['content']);
            if ($cur === $sha($yeni)) {
                continue;
            }
            if ($cur === $onceki) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'slug = :s AND section = :sec', ['s' => $slug, 'sec' => 'oranlar']);
            } else {
                $notlar[] = "/oranlar/{$slug} içeriği panelden değiştirilmiş; güncel oran cümlelerini yer tutucuyla (ör. {{kira:oran}}) elle güncelleyin (database/content/oranlar.php)";
            }
        }

        // Araçlar: slug => [modül, [alan => bir önceki varsayılanın sha256 özeti]]
        $araclar = [
            'kira-artis-orani-hesaplama' => ['kiraartis', [
                'content' => 'b65f90962aa772d515f509fe2766743117a77e1535fbba64ebfe6cdb1afb0cd5',
                'faq_json' => '713ae95415270eeba1a77ef6b17477118072bc84058bcef2dd78437900c7740d']],
            'reeskont-hesaplama' => ['reeskont', [
                'content' => 'aa5c5c82e30c606add22bc4a31cde39496b702261715991a3ff41015ddc284ea',
                'faq_json' => '21c19c95990e0ad0b405920010b716b1106be20c6131279b61b22f101b773207']],
            'kredi-karti-gecikme-faizi-hesaplama' => ['kredikarti', [
                'content' => '7842372f64b9546638616e05061883beb5f4ce8eda6dd16baacd6b0b106fa030',
                'faq_json' => '21d44800413e807fe3a15217617c90c990b5982ce6a37312a39184fdbf484e40']],
            'enflasyon-hesaplama' => ['enflasyon', [
                'faq_json' => '6f749aae99ceff6ac4102ea6fc7c2ae40a070281be82030bf275d9d1a2749ada']],
            'gecikme-zammi-hesaplama' => ['gecikmezammi', [
                'content' => '79a3a2e12834fd109812c9753fb9c8a6bbba3b7bd2c2cf54cb19766363902e9d',
                'faq_json' => '5fcefa86b3043fe76f61d4e6e3e5b6e524fe012b6060a2779538c74c4b7b6df5']],
            'tecil-faizi-hesaplama' => ['vergitecil', [
                'content' => 'e0bb2876c715fd8717d1a21b92d2c4d1871a092dfb02ddc56c22996ffb6c0f16',
                'faq_json' => '918be73a7d68df3b84adfb0ab004ac0c278e3de8825693dfbc2f42c3169771da']],
            'sgk-borcu-taksitlendirme-hesaplama' => ['sgktecil', [
                'content' => 'd1ee8d9222c07c69e0fe959f736cac567e04af36c17777cb0c7398edcf563686']],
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
                    $notlar[] = "{$slug} " . ($alan === 'content' ? 'içeriği' : 'SSS') . ' panelden değiştirilmiş; güncel oran cümlelerini yer tutucuyla elle güncelleyin (Kod ile eşitle)';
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

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0064: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0064 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
