<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Gecikme zammı oran sayfası (Faz 5): ay kesrinde günlük oran 6 haneye yukarı yuvarlanır (%3,7 → %0,1234; örnek 185,10 TL),
 * gecikme faizi tanımı (tahakkuk / yargı kararı tebliği; ay kesri dikkate alınmaz) ve pişmanlık aracı bağlantısı.
 * Sayfa yalnız bir önceki varsayılan metinle eşleşiyorsa güncellenir; panelden düzenlenmişse dokunulmaz.
 */
return [
    'description' => 'Gecikme zammı oran sayfası: 6 haneye yukarı yuvarlanan günlük oran ve gecikme faizi tanımı (panelden düzenlenmemişse)',
    'up' => static function (Database $db): void {
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $slug = 'gecikme-zammi-ve-tecil-faizi-orani';
        $onceki = ['1651ef13043751c3e61126b5cda12168e84cf4370a72a8e3c58cf24464bee292'];
        $yeni = require dirname(__DIR__) . '/content/oranlar.php';
        $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
        if ($row && isset($yeni[$slug]) && in_array(hash('sha256', $norm($row['content'])), $onceki, true)) {
            [$title, $html] = $yeni[$slug];
            $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => Database::now()], 'slug = :s', ['s' => $slug]);
        }
        Cache::clear();
    },
];
