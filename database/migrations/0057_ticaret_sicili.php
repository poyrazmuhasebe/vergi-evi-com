<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * P2 — Ticaret sicili harçları (02.12.2026; kaynak docs/arastirma/yeni-araclar/p2-ito-harc.md). İdempotent.
 *  - pages (section oranlar) ticaret-sicili-harclari: database/content/oranlar.php'den, YALNIZ sayfa yoksa (0054 kalıbı). Tablolar
 *    {{tablo:ts-harclar|ts-belge|ts-ttsg|ts-oda}} ile App\Core\OranTablolari'dan, şirket kuruluş masrafı aracının parametrelerinden canlı üretilir.
 *  - seo_meta page:ticaret-sicili-harclari ve tool:sirket-kurulus-masrafi-hesaplama: kayıt yoksa ya da başlık ve açıklaması boşsa database/content/seo.php'den.
 *  - tools.keywords (sirket-kurulus-masrafi-hesaplama): alan boşsa database/content/arama-anahtar-kelimeleri.php'den.
 *  - Şahıs ve limited şirket kuruluş rehberleri: [DOĞRULA] kapatma (ticaret sicili harçları HKGT 98 ile resmî; TTSG ve oda tutarları
 *    "İstanbul Ticaret Odası 2026 tablosuna göre"); yalnız mevcut metin bir önceki varsayılanla (sha256, 0010 kalıbı) aynıysa güncellenir.
 * Aracın kendisi (meta.php, parametreler) CodeSync / setup --sync ile gelir; formül sürümü panelden "Koddan içe aktar" ya da sonraki formül migration'ıyla.
 */
return [
    'description' => 'Ticaret sicili harçları oran sayfası, şirket kuruluş masrafı aracı SEO ve anahtar kelimeleri, şirket kuruluş rehberlerinde harç tutarları',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $oranlar = require dirname(__DIR__) . '/content/oranlar.php';
        $seo = require dirname(__DIR__) . '/content/seo.php';

        $slug = 'ticaret-sicili-harclari';
        if (isset($oranlar[$slug]) && !$db->value('SELECT 1 FROM pages WHERE slug = ?', [$slug])) {
            [$title, $html, $order] = $oranlar[$slug];
            $db->insert('pages', ['slug' => $slug, 'section' => 'oranlar', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now, 'published_at' => $now]);
        }
        foreach (['page:' . $slug, 'tool:sirket-kurulus-masrafi-hesaplama'] as $key) {
            if (!isset($seo[$key])) {
                continue;
            }
            [$st, $sd] = $seo[$key];
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $st, 'description' => $sd, 'updated_at' => $now]);
            } elseif (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
                $db->update('seo_meta', ['title' => $st, 'description' => $sd, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        $kw = require dirname(__DIR__) . '/content/arama-anahtar-kelimeleri.php';
        if (isset($kw['sirket-kurulus-masrafi-hesaplama'])) {
            $db->query("UPDATE tools SET keywords = ? WHERE slug = ? AND (keywords IS NULL OR keywords = '')",
                [mb_substr($kw['sirket-kurulus-masrafi-hesaplama'], 0, 500), 'sirket-kurulus-masrafi-hesaplama']);
        }

        // Rehberler: slug => bir önceki varsayılan metnin sha256 özeti (0056 sonrası sürüm)
        $rehberOnceki = [
            'sahis-sirketi-nasil-kurulur' => ['cee58d6fbc398d2fb391152c8e4bbe2eb17fdc57dd296469a50de305afad7f07'],
            'limited-sirket-nasil-kurulur' => ['16a3941e87bcd2bc418406cb78e65c83b438b74635c588f7c474470d63e38811'],
        ];
        $rehber = require dirname(__DIR__) . '/content/rehberler.php';
        foreach ($rehberOnceki as $rs => $hashes) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$rs]);
            if ($row && isset($rehber[$rs]) && in_array(hash('sha256', $norm($row['content'])), $hashes, true)) {
                [$title, $html] = $rehber[$rs];
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => $rs]);
            }
        }
        Cache::clear();
    },
];
