<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Koyu tema logosu (Faz 5): media tablosuna 'logo_koyu' kaydı (assets/img/brand/logo-dark.svg). Header, açık logo
 * yönetimden değiştirilip koyu logo değiştirilmemişse koyu logoyu göstermez (özel logo korunur). Kayıt varsa dokunulmaz.
 */
return [
    'description' => 'Koyu tema logosu (media: logo_koyu)',
    'up' => static function (Database $db): void {
        if (!$db->value('SELECT 1 FROM media WHERE mkey = ?', ['logo_koyu'])) {
            $db->insert('media', ['mkey' => 'logo_koyu', 'title' => 'Logo (koyu tema)', 'mgroup' => 'marka',
                'default_path' => 'assets/img/brand/logo-dark.svg', 'alt_text' => 'Muhasebe Araçları', 'width' => 220, 'height' => 44,
                'usage_note' => 'Koyu temada üst bilgi; açık logo değiştirilip bu değiştirilmezse gösterilmez', 'sort_order' => 15,
                'updated_at' => Database::now()]);
        }
        Cache::clear();
    },
];
