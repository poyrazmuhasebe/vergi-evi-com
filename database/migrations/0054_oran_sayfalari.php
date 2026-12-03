<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Başvuru tablosu oran sayfaları (02.12.2026; kaynak docs/arastirma/yeni-araclar/oran-*.md). İdempotent.
 *  - pages (section oranlar): amortisman-oranlari-faydali-omur, tek-duzen-hesap-plani, tufe-endeksi-tablosu, defter-tutma-hadleri,
 *    fatura-duzenleme-siniri, damga-vergisi-oranlari, parametre-merkezi — database/content/oranlar.php'den, YALNIZ sayfa yoksa
 *    (0006 kalıbı; var olan sayfaya dokunulmaz). Tablolar içerikteki {{tablo:…}} ile App\Core\OranTablolari'dan canlı üretilir.
 *  - seo_meta page:<slug>: kayıt yoksa ya da başlık ve açıklaması boşsa database/content/seo.php'den.
 *  - yeniden-degerleme-orani ve gelir-vergisi-dilimleri: 2026 yeniden değerleme oranı 599 Sıra No.lu VUK Genel Tebliği
 *    (RG 24.11.2026, sayı 33440) ile %27,83 olarak ilan edildi; "hesaplanmaktadır / kesinleşir" dili güncellendi. Yalnız mevcut
 *    metin bir önceki varsayılanla (sha256, 0010 kalıbı) aynıysa güncellenir; panelden düzenlenmiş metne dokunulmaz.
 */
return [
    'description' => 'Oran sayfaları: amortisman listesi, hesap planı, TÜFE, defter hadleri, fatura sınırı, damga tablosu, parametre merkezi; 599 s. tebliğ',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $oranlar = require dirname(__DIR__) . '/content/oranlar.php';
        $seo = require dirname(__DIR__) . '/content/seo.php';

        $yeni = ['amortisman-oranlari-faydali-omur', 'tek-duzen-hesap-plani', 'tufe-endeksi-tablosu', 'defter-tutma-hadleri',
            'fatura-duzenleme-siniri', 'damga-vergisi-oranlari', 'parametre-merkezi'];
        foreach ($yeni as $slug) {
            if (!isset($oranlar[$slug])) {
                continue;
            }
            [$title, $html, $order] = $oranlar[$slug];
            if (!$db->value('SELECT 1 FROM pages WHERE slug = ?', [$slug])) {
                $db->insert('pages', ['slug' => $slug, 'section' => 'oranlar', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                    'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now, 'published_at' => $now]);
            }
            $key = 'page:' . $slug;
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

        // 599 Sıra No.lu Tebliğ: slug => bir önceki varsayılan metnin sha256 özeti
        $onceki = [
            'yeniden-degerleme-orani' => ['a79635137c7b595fc4b06590dd91641ba3341fb00493b60607603c9e110f74b2'],
            'gelir-vergisi-dilimleri' => ['7c9905a918a79b7b250cc130e90e157f15f9833759afcdcd9beaf45cb6f14ec3'],
        ];
        foreach ($onceki as $slug => $hashes) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if ($row && isset($oranlar[$slug]) && in_array(hash('sha256', $norm($row['content'])), $hashes, true)) {
                [$title, $html] = $oranlar[$slug];
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }
        Cache::clear();
    },
];
