<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;

// Dönemli (yürürlük tarihli) parametre değerleri: taslak girilip tek tıkla yayına alınır (Faz 2.1).
return [
    'description' => 'Yürürlük tarihli parametre değerleri tablosu (param_values)',
    'up' => static function (Database $db): void {
        $db->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS param_values (skey VARCHAR(80) NOT NULL, valid_from DATE NOT NULL, svalue TEXT NULL, '
            . "status VARCHAR(10) NOT NULL DEFAULT 'taslak', note VARCHAR(255) NOT NULL DEFAULT '', updated_at DATETIME NULL, "
            . 'PRIMARY KEY (skey, valid_from))' . Migrator::tableOptions($db)
        );
    },
];
