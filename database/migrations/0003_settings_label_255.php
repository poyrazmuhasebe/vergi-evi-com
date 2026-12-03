<?php
declare(strict_types=1);

use App\Core\Database;

// settings.label 160 karakter bazı parametre açıklamaları için kısaydı (MySQL strict modda "Data too long").
return [
    'description' => 'Ayar etiketi sütunu 255 karaktere genişletildi (settings.label)',
    'up' => static function (Database $db): void {
        if ($db->driver() === 'sqlite') {
            return; // SQLite VARCHAR uzunluğunu uygulamaz
        }
        $db->pdo()->exec("ALTER TABLE settings MODIFY label VARCHAR(255) NOT NULL DEFAULT ''");
    },
];
