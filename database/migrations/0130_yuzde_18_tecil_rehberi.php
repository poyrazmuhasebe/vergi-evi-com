<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * /rehber/vergi-sgk-borcu-yuzde-18-tecil sayfası (database/content/rehberler.php). İdempotent; SQLite ve MySQL uyumlu.
 *  - Sayfa YALNIZ yoksa eklenir; var olan, panelden kapatılmış ya da düzenlenmiş sayfaya dokunulmaz.
 *  - Rehber konusu (kart-degerleri.php rehber_konulari, "vergi-ve-sgk-borclari"): konu yoksa açılır; sayfanın category_id'si yalnız boşsa atanır.
 *  - seo_meta: page:<slug> kaydı yoksa ya da başlık ve açıklaması boşsa database/content/seo.php'den yazılır.
 *  - /oranlar/gecikme-zammi-ve-tecil-faizi-orani: "Yıllık %18 özel tecil" maddesine yeni rehbere tek bağlantı cümlesi.
 *    YALNIZ mevcut metin bir önceki varsayılanla birebir aynıysa güncellenir; panelden düzenlenmişse audit_log'a not düşülür.
 *  - Sitemap pages tablosundan kendiliğinden üretilir; önbellek temizlenir.
 */
return [
    'description' => 'Vergi ve SGK borcunda %18 tecil faiziyle taksitlendirme rehberi (Seri: B Sıra No: 21, SGK 2026/24); oran sayfasına bağlantı',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $rehber = require dirname(__DIR__) . '/content/rehberler.php';
        $kd = require dirname(__DIR__) . '/content/kart-degerleri.php';
        $seo = require dirname(__DIR__) . '/content/seo.php';
        $oranlar = require dirname(__DIR__) . '/content/oranlar.php';
        $slug = 'vergi-sgk-borcu-yuzde-18-tecil';

        if (isset($rehber[$slug])) {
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

        // Oran sayfası: bir önceki varsayılanın sha256'sı (satır sonu normalleştirilmiş, sondaki boşluk kırpılmış)
        $norm = static fn (?string $t): string => rtrim(str_replace("\r\n", "\n", (string) $t));
        $eski = '820db8b7de79b8559a99461efbcc0b9291f96bbd95515dee545a76b459ae9a33';
        $yeni = (string) ($oranlar['gecikme-zammi-ve-tecil-faizi-orani'][1] ?? '');
        $row = $db->fetch("SELECT id, content FROM pages WHERE slug = 'gecikme-zammi-ve-tecil-faizi-orani' AND section = 'oranlar'");
        if ($row && $yeni !== '' && $norm($row['content']) !== $norm($yeni)) {
            if (hash('sha256', $norm($row['content'])) === $eski) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $not = '0130: /oranlar/gecikme-zammi-ve-tecil-faizi-orani içeriği panelden değiştirilmiş; "Yıllık %18 özel tecil" maddesine '
                    . '/rehber/vergi-sgk-borcu-yuzde-18-tecil bağlantı cümlesini elle ekleyin (database/content/oranlar.php)';
                $detay = mb_substr($not, 0, 500);
                // Göç yeniden çalışırsa aynı not ikinci kez düşülmez
                if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                    $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay,
                        'ip' => '', 'created_at' => $now]);
                    if (PHP_SAPI === 'cli') {
                        fwrite(STDERR, $not . "\n");
                    }
                }
            }
        }
        Cache::clear();
    },
];
