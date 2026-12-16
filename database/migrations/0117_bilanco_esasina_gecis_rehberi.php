<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * /rehber/bilanco-esasina-gecis-2027 sayfası (database/content/rehberler.php). İdempotent; SQLite ve MySQL uyumlu.
 *  - Sayfa YALNIZ yoksa eklenir; var olan, panelden kapatılmış ya da düzenlenmiş sayfaya dokunulmaz.
 *  - Rehber konusu (kart-degerleri.php rehber_konulari): her rehber yazısının bir konu etiketi olduğu için konu yoksa açılır;
 *    sayfanın category_id'si yalnız boşsa atanır.
 *  - seo_meta: page:<slug> kaydı yoksa ya da başlık ve açıklaması boşsa database/content/seo.php'den yazılır.
 *  - /oranlar/defter-tutma-hadleri: sınıf değiştirme cümlesi (tek yılda %20 kuralı, md. 177/4-5 atfı) ve kaynaklardaki mük. md. 414.
 *    YALNIZ mevcut metin bir önceki varsayılanla birebir aynıysa güncellenir; panelden düzenlenmişse audit_log'a not düşülür.
 *  - Sitemap pages tablosundan kendiliğinden üretilir; önbellek temizlenir.
 */
return [
    'description' => 'Bilanço esasına geçiş (2027) rehberi: 2026 hadleri, sınıf değiştirme şartları, e-Defter ve yıl sonu adımları; defter tutma hadleri sayfasında madde düzeltmesi',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $slug = 'bilanco-esasina-gecis-2027';
        $rehber = require dirname(__DIR__) . '/content/rehberler.php';
        $kd = require dirname(__DIR__) . '/content/kart-degerleri.php';
        $seo = require dirname(__DIR__) . '/content/seo.php';
        if (!isset($rehber[$slug])) {
            return;
        }

        [$title, $html, $order] = $rehber[$slug];
        if (!$db->fetch("SELECT id FROM pages WHERE slug = ? AND section = 'rehber'", [$slug])) {
            $db->insert('pages', ['slug' => $slug, 'section' => 'rehber', 'title' => $title, 'content' => $html, 'sort_order' => $order,
                'is_active' => 1, 'show_in_footer' => 0, 'updated_at' => $now, 'published_at' => $now]);
        }

        foreach ($kd['rehber_konulari'] ?? [] as [$kslug, $kad, $ksira, $sayfalar]) {
            if (!in_array($slug, $sayfalar, true)) {
                continue;
            }
            $cid = (int) $db->value("SELECT id FROM page_categories WHERE section = 'rehber' AND slug = ?", [$kslug]);
            if ($cid === 0) {
                $cid = (int) $db->insert('page_categories', ['section' => 'rehber', 'slug' => $kslug, 'name' => $kad, 'sort_order' => $ksira,
                    'created_at' => $now, 'updated_at' => $now]);
            }
            if ($cid > 0) {
                $db->query("UPDATE pages SET category_id = ? WHERE slug = ? AND section = 'rehber' AND category_id IS NULL", [$cid, $slug]);
            }
            break;
        }

        // Hadler sayfası: bir önceki varsayılan metnin sha256'sı (satır sonu normalleştirilmiş, sondaki boşluk kırpılmış)
        $norm = static fn (?string $t): string => rtrim(str_replace("\r\n", "\n", (string) $t));
        $oncekiHadler = '87fb734c3b46a60adb7c9bcf29d373c1cfa4a43d2c9f2f7de9bbf2de9bc194d5';
        $oranlar = require dirname(__DIR__) . '/content/oranlar.php';
        $yeniHadler = (string) ($oranlar['defter-tutma-hadleri'][1] ?? '');
        $row = $db->fetch("SELECT id, content FROM pages WHERE slug = 'defter-tutma-hadleri' AND section = 'oranlar'");
        if ($row && $yeniHadler !== '') {
            $cur = hash('sha256', $norm($row['content']));
            if ($cur === $oncekiHadler) {
                $db->update('pages', ['content' => $yeniHadler, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } elseif ($cur !== hash('sha256', $norm($yeniHadler))) {
                $not = '/oranlar/defter-tutma-hadleri içeriği panelden değiştirilmiş; sınıf değiştirme cümlesini (VUK md. 179-180, 177/4-5) '
                    . 've kaynaklardaki mük. md. 414 eklemesini elle yapın (database/content/oranlar.php)';
                $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0117: ' . $not, 0, 500),
                    'ip' => '', 'created_at' => $now]);
                if (PHP_SAPI === 'cli') {
                    fwrite(STDERR, "0117 not: {$not}\n");
                }
            }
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
        Cache::clear();
    },
];
