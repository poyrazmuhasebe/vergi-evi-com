<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Duyuru;

/*
 * 2027 tutarları duyuru şeridi (0157) kapanır. Kayıt silinmez, panelden yeniden açılabilir. İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => '2027 tutarları duyurusunun kapanması',
    'up' => static function (Database $db): void {
        $db->update('duyurular', ['is_active' => 0, 'updated_at' => Database::now()], 'baslik = :b AND baslangic = :s AND is_active = 1',
            ['b' => '2027 tutarları sayfalarımıza eklendi', 's' => '2026-12-24 00:00:00']);
        Duyuru::flush();
    },
];
