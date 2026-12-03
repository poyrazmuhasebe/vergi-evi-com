<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Tools;

/*
 * Site içi arama (App\Core\Search): tools.keywords sütunu (virgülle ayrılmış arama anahtar kelimeleri, panelden düzenlenir).
 * Başlangıç değerleri database/content/arama-anahtar-kelimeleri.php'den (taze kurulumun seed'i de aynı dosyadan);
 * yalnız anahtar kelimesi boş olan araçlar doldurulur, panelden girilmiş değerlere dokunulmaz. SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Arama anahtar kelimeleri: tools.keywords sütunu ve başlangıç değerleri',
    'up' => static function (Database $db): void {
        $has = true;
        try {
            $db->value('SELECT keywords FROM tools LIMIT 1');
        } catch (\Throwable) {
            $has = false;
        }
        if (!$has) {
            $db->pdo()->exec("ALTER TABLE tools ADD COLUMN keywords VARCHAR(500) NOT NULL DEFAULT ''");
        }
        foreach (require dirname(__DIR__) . '/content/arama-anahtar-kelimeleri.php' as $slug => $kw) {
            $db->query("UPDATE tools SET keywords = ? WHERE slug = ? AND (keywords IS NULL OR keywords = '')", [mb_substr((string) $kw, 0, 500), (string) $slug]);
        }
        Tools::flush();
        Cache::clear();
    },
];
