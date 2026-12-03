<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Yeni araçlar Y1 (docs/YENI_ARACLAR_PLANI.md): "Harç ve Yargı Giderleri" kategorisi (dava harcı, vekalet ücreti, icra masrafı).
 * Yalnız yoksa eklenir (idempotent). Kategori sayfa metni database/content/kategori-icerikleri.php'de varsa ve kategori içeriği boşsa yazılır.
 * Araç kayıtlarını CodeSync (app/cli/esitle.php) meta.php'den ekler.
 */
return [
    'description' => 'Araç kategorisi: Harç ve Yargı Giderleri',
    'up' => static function (Database $db): void {
        $slug = 'harc-ve-yargi-giderleri';
        if (!$db->value('SELECT 1 FROM tool_categories WHERE slug = ?', [$slug])) {
            $db->insert('tool_categories', [
                'slug' => $slug,
                'name' => 'Harç ve Yargı Giderleri',
                'short_desc' => 'Dava ve icra harçları, vekalet ücreti ve icra takip masrafları.',
                'content' => '',
                'icon' => 'scale',
                'sort_order' => 35,
                'is_active' => 1,
                'updated_at' => Database::now(),
            ]);
        }
        $file = dirname(__DIR__) . '/content/kategori-icerikleri.php';
        if (is_file($file)) {
            $icerik = (require $file)[$slug] ?? null;
            if (is_string($icerik) && $icerik !== '') {
                $db->pdo()->prepare("UPDATE tool_categories SET content = ?, updated_at = ? WHERE slug = ? AND (content IS NULL OR content = '')")
                    ->execute([$icerik, Database::now(), $slug]);
            }
        }
        Cache::clear();
    },
];
