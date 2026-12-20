<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Koyu tema hero fotoğrafı daha geniş kaynaktan (masa lambası metinle takvim kartı arasında görünür) yeniden üretildi; araç
 * karolarının fotoğrafları daha aydınlık çekimlerle değişti (dosya adı ve boyutu aynı, yalnız içerik). Hero'nun media kaydındaki
 * en/boy dosyanın gerçek boyutuna çekilir (CLS ve panelde gösterilen ölçü). Panelden dosya yüklenmişse kayda dokunulmaz.
 */
return [
    'description' => 'Ana sayfa koyu tema hero fotoğrafının yeni boyutu (1920×823)',
    'up' => static function (Database $db): void {
        $db->query("UPDATE media SET width = 1920, height = 823, updated_at = ? WHERE mkey = 'anasayfa-hero_koyu'
            AND (file_path IS NULL OR file_path = '') AND width = 1493 AND height = 640", [Database::now()]);
        Cache::clear();
    },
];
