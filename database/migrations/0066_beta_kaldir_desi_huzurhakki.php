<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Beta kaldırma: desi-hesaplama ve huzur-hakki-hesaplama bağımsız yeniden doğrulamadan geçti
 * (docs/denetim/beta-araclar-denetimi.md §5). Yalnız hâlâ 'beta' olan satırlar 'live' olur; idempotent.
 */
return [
    'description' => 'Desi ve huzur hakkı araçlarında beta etiketini kaldır (denetim yeniden doğrulaması)',
    'up' => static function (Database $db): void {
        foreach (['desi-hesaplama', 'huzur-hakki-hesaplama'] as $slug) {
            $db->update('tools', ['status' => 'live', 'updated_at' => Database::now()], "slug = :s AND status = 'beta'", ['s' => $slug]);
        }
        Cache::clear();
    },
];
