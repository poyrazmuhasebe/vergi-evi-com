<?php
declare(strict_types=1);

use App\Core\Database;

// Sayfa bölümleri (Faz 2.2–2.3): '' = kök (/{slug}), 'oranlar' (/oranlar/{slug}), 'rehber' (/rehber/{slug}).
return [
    'description' => 'Sayfalara bölüm sütunu (pages.section: oranlar / rehber)',
    'up' => static function (Database $db): void {
        try {
            $db->value('SELECT section FROM pages LIMIT 1');
            return; // zaten var (yeni kurulum)
        } catch (\Throwable) {
        }
        $db->pdo()->exec("ALTER TABLE pages ADD COLUMN section VARCHAR(20) NOT NULL DEFAULT ''");
    },
];
