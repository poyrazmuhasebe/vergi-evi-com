<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Settings;

/*
 * E-posta altyapısı (App\Core\Mailer; Yönetim → E-posta, docs/panel/eposta-dns.md):
 *  - settings (grup 'eposta'): mail_from (gönderici adresi, varsayılan noreply@alanadi.com) ve mail_from_name
 *    (gönderici adı, "Site Adı"). Etiketleri boştur: Site Ayarları ekranında görünmez, yalnız tam yöneticinin
 *    "E-posta ayarları ve test" ekranından değiştirilir. Yalnız eksikse eklenir (0032 deseni). İdempotent.
 */
return [
    'description' => 'E-posta gönderici ayarları (mail_from, mail_from_name; yalnız eksikse)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        foreach ([
            ['mail_from', 'noreply@alanadi.com', 1],
            ['mail_from_name', 'Site Adı', 2],
        ] as [$k, $v, $order]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$k])) {
                $db->insert('settings', ['skey' => $k, 'svalue' => $v, 'sgroup' => 'eposta', 'label' => '', 'stype' => 'text', 'sort_order' => $order, 'updated_at' => $now]);
            }
        }
        Settings::flush();
    },
];
