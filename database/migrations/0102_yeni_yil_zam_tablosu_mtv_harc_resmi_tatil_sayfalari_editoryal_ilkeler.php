<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Yeni yılın zam ve oran sayfaları ile Editoryal İlkeler'e güncelleme süreci ve düzeltme günlüğü. İdempotent; SQLite ve MySQL uyumlu.
 *  - Yeni sayfalar (YALNIZ yoksa; var olan, panelden açılmış ya da düzenlenmiş sayfaya dokunulmaz):
 *    /oranlar/zam-ve-oran-tablosu, /oranlar/mtv-tutarlari, /oranlar/harc-tutarlari (database/content/oranlar.php) ve
 *    /rehber/resmi-tatiller-2027 (database/content/rehberler.php). Tablolar yer tutucudur ({{tablo:…}}); değerler yayındaki parametrelerden
 *    okunur, açıklanmamış yılın hücresi "Bekleniyor" kalır.
 *  - Kategori ve kart değeri: oran-kategorileri.php'deki kategori panelde hâlâ varsa ve sayfanın category_id'si boşsa atanır; kart değeri
 *    (kart-degerleri.php) yalnız boşsa yazılır. Rehber yazısı "Takvim ve tatiller" konusuna (kart-degerleri.php rehber_konulari) girer;
 *    her rehber yazısının bir konu etiketi olduğu için konu yoksa açılır (rehber menüsü üç konuyla çok sütunlu olur).
 *  - seo_meta: page:<slug> kaydı yoksa ya da başlık ve açıklaması boşsa database/content/seo.php'den yazılır (in_sitemap varsayılan 1).
 *  - İçerik değişikliği (sha256 korumalı): yeniden-degerleme-orani (MTV ve harç sayfalarına, zam tablosuna bağlantı) ve editoryal-ilkeler
 *    ("Oranlar nasıl güncellenir", "Düzeltme günlüğü") YALNIZ mevcut metin bir önceki varsayılanla birebir aynıysa güncellenir; panelden
 *    düzenlenmişse audit_log'a not düşülür.
 *  - Sitemap pages tablosundan kendiliğinden üretilir; önbellek temizlenir.
 */
return [
    'description' => 'Yeni yıl zam ve oran tablosu, MTV ve harç tutarları, 2027 resmî tatiller sayfaları; Editoryal İlkeler güncelleme süreci ve düzeltme günlüğü',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));
        $icerik = [
            'oranlar' => require dirname(__DIR__) . '/content/oranlar.php',
            'rehber' => require dirname(__DIR__) . '/content/rehberler.php',
        ];
        $kat = require dirname(__DIR__) . '/content/oran-kategorileri.php';
        $kd = require dirname(__DIR__) . '/content/kart-degerleri.php';
        $seo = require dirname(__DIR__) . '/content/seo.php';

        // Sayfa → [kategori slug'ı, adı, sırası]
        $katOf = [];
        foreach ($kat['kategoriler']['oranlar'] ?? [] as [$kslug, $kad, $ksira, $sayfalar]) {
            foreach ($sayfalar as $s) {
                $katOf['oranlar/' . $s] = [$kslug, $kad, $ksira];
            }
        }
        foreach ($kd['rehber_konulari'] ?? [] as [$kslug, $kad, $ksira, $sayfalar]) {
            foreach ($sayfalar as $s) {
                $katOf['rehber/' . $s] = [$kslug, $kad, $ksira];
            }
        }

        $yeni = [['oranlar', 'zam-ve-oran-tablosu'], ['oranlar', 'mtv-tutarlari'], ['oranlar', 'harc-tutarlari'], ['rehber', 'resmi-tatiller-2027']];
        foreach ($yeni as [$bolum, $slug]) {
            if (!isset($icerik[$bolum][$slug])) {
                continue;
            }
            [$title, $html, $order] = $icerik[$bolum][$slug];
            if (!$db->fetch('SELECT id FROM pages WHERE slug = ?', [$slug])) {
                $db->insert('pages', ['slug' => $slug, 'section' => $bolum, 'title' => $title, 'content' => $html, 'sort_order' => $order,
                    'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now, 'published_at' => $now]);
            }
            if (isset($katOf[$bolum . '/' . $slug])) {
                [$kslug, $kad, $ksira] = $katOf[$bolum . '/' . $slug];
                $cid = (int) $db->value('SELECT id FROM page_categories WHERE section = ? AND slug = ?', [$bolum, $kslug]);
                // Rehber konusu yeni açılır; oran kategorisi panelden silinmişse yeniden açılmaz (sayfa "Diğer"de kalır)
                if ($cid === 0 && $bolum === 'rehber') {
                    $cid = (int) $db->insert('page_categories', ['section' => 'rehber', 'slug' => $kslug, 'name' => $kad, 'sort_order' => $ksira,
                        'created_at' => $now, 'updated_at' => $now]);
                }
                if ($cid > 0) {
                    $db->query('UPDATE pages SET category_id = ? WHERE slug = ? AND section = ? AND category_id IS NULL', [$cid, $slug, $bolum]);
                }
            }
            if ($bolum === 'oranlar' && isset($kd['kart'][$slug])) {
                $db->query("UPDATE pages SET card_value = ? WHERE slug = ? AND section = 'oranlar' AND (card_value IS NULL OR card_value = '')",
                    [$kd['kart'][$slug], $slug]);
            }
            $key = 'page:' . $slug;
            if (isset($seo[$key])) {
                [$st, $sd] = $seo[$key];
                $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
                if (!$row) {
                    $db->insert('seo_meta', ['route_key' => $key, 'title' => $st, 'description' => $sd, 'updated_at' => $now]);
                } elseif (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
                    $db->update('seo_meta', ['title' => $st, 'description' => $sd, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                }
            }
        }

        // Var olan sayfalarda içerik: [bölüm, slug, bir önceki varsayılanın sha256'sı, kaynak dosyadaki metin, elle yapılacak iş]
        $kurumsal = require dirname(__DIR__) . '/content/kurumsal-sayfalar.php';
        $guncel = [
            ['oranlar', 'yeniden-degerleme-orani', '5ff0bc261720ca979f330e52c6346e6c53ea63f94b58e864fef184338e750f20',
                (string) ($icerik['oranlar']['yeniden-degerleme-orani'][1] ?? ''), 'MTV ve harç tutarları ile 2027 zam ve oran tablosu bağlantılarını elle ekleyin'],
            ['', 'editoryal-ilkeler', '46f821b19955f55d7ecd3610048b11e710c64c60e6118ca7295903c321e7ac99',
                (string) ($kurumsal['editoryal-ilkeler'][1] ?? ''), '"Oranlar nasıl güncellenir" ve "Düzeltme günlüğü" bölümlerini elle ekleyin'],
        ];
        foreach ($guncel as [$bolum, $slug, $onceki, $yeniMetin, $is]) {
            $row = $db->fetch('SELECT id, content FROM pages WHERE slug = ? AND section = ?', [$slug, $bolum]);
            if (!$row || $yeniMetin === '') {
                continue;
            }
            $cur = $sha($row['content']);
            if ($cur === $sha($yeniMetin)) {
                continue;
            }
            if ($cur === $onceki) {
                $db->update('pages', ['content' => $yeniMetin, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $notlar[] = ($bolum !== '' ? "/{$bolum}/{$slug}" : "/{$slug}") . " içeriği panelden değiştirilmiş; {$is} (database/content)";
            }
        }

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0102: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0102 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
