<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * /oranlar gösterge paneli ve /rehber okuma listesi (docs/planlar/hub-tasarimlari.md, Tasarım A):
 *  - pages.card_value VARCHAR(255) NULL: sayfanın /oranlar kartında gösterilecek değer (RateWidgets yer tutucuları;
 *    biçim "[etiket |] değer [| açıklama]", App\Core\CardValue). Boşsa kartta sayfa özeti görünür.
 *  - pages.is_featured TINYINT: bölüm dizininde öne çıkan büyük kart (oranlar: üstteki canlı değer kartları, sort_order sırasıyla;
 *    rehber: en üstteki büyük yazı kartı). Panelde sayfa düzenlemede "Öne çıkan" kutusu.
 *  - Varsayılanlar database/content/kart-degerleri.php'den (ilk kurulumda dev/setup.php aynı dosyayı yazar): card_value yalnız BOŞ (NULL/'') ise yazılır (panelden girilmiş değere dokunulmaz); sayfa yoksa (ör. 0070'in
 *    henüz eklemediği oran sayfası) atlanır. is_featured varsayılanları yalnız sütun bu çalıştırmada eklendiyse yazılır
 *    (panel tercihi ezilmez).
 *  - Rehber konuları (page_categories, section = rehber) yalnız bölümde hiç kategori yoksa eklenir; sayfa yalnız category_id NULL ise atanır.
 *    (Menü: 3'ten az sütunlu bölüm düz açılır listede kalır — main.php; rehber menüsü değişmez.)
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Sayfa kart değeri (pages.card_value), öne çıkan (pages.is_featured) ve rehber konuları',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $has = static function (string $col) use ($db): bool {
            try {
                $db->value("SELECT {$col} FROM pages LIMIT 1");
                return true;
            } catch (\Throwable) {
                return false;
            }
        };
        if (!$has('card_value')) {
            $db->pdo()->exec('ALTER TABLE pages ADD COLUMN card_value VARCHAR(255) NULL');
        }
        $featuredNew = false;
        if (!$has('is_featured')) {
            $db->pdo()->exec('ALTER TABLE pages ADD COLUMN is_featured ' . ($sqlite ? 'INTEGER' : 'TINYINT') . ' NOT NULL DEFAULT 0');
            $featuredNew = true;
        }

        // Varsayılanlar (seed ile ortak): database/content/kart-degerleri.php
        $data = require dirname(__DIR__) . '/content/kart-degerleri.php';
        $cards = $data['kart'];
        foreach ($cards as $slug => $tpl) {
            $db->query("UPDATE pages SET card_value = ? WHERE section = 'oranlar' AND slug = ? AND (card_value IS NULL OR card_value = '')", [$tpl, $slug]);
        }
        if ($featuredNew) {
            foreach ($data['one_cikan'] as $slug) {
                $db->query("UPDATE pages SET is_featured = 1 WHERE section = 'oranlar' AND slug = ?", [$slug]);
            }
        }

        // Rehber konuları (okuma listesi konu etiketi/çipleri)
        try {
            $none = (int) $db->value("SELECT COUNT(*) FROM page_categories WHERE section = 'rehber'") === 0;
        } catch (\Throwable) {
            $none = false; // 0067 öncesi şema: tablo yok
        }
        if ($none) {
            $now = Database::now();
            foreach ($data['rehber_konulari'] as [$slug, $name, $sort, $pages]) {
                $cid = $db->insert('page_categories', ['section' => 'rehber', 'slug' => $slug, 'name' => $name, 'sort_order' => $sort,
                    'created_at' => $now, 'updated_at' => $now]);
                foreach ($pages as $p) {
                    $db->query("UPDATE pages SET category_id = ? WHERE section = 'rehber' AND slug = ? AND category_id IS NULL", [$cid, $p]);
                }
            }
        }
        Cache::clear();
    },
];
