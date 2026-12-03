<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;

// "Kod ile eşitle" için: her araç alanına en son koddan aktarılan değerin özeti (panel düzenlemesini ayırt etmek için).
return [
    'description' => 'Kod ile eşitleme geçmişi tablosu (code_sync)',
    'up' => static function (Database $db): void {
        $db->pdo()->exec(
            'CREATE TABLE IF NOT EXISTS code_sync (tool_slug VARCHAR(120) NOT NULL, field VARCHAR(40) NOT NULL, hash CHAR(64) NOT NULL, '
            . 'synced_at DATETIME NOT NULL, PRIMARY KEY (tool_slug, field))' . Migrator::tableOptions($db)
        );
    },
];
