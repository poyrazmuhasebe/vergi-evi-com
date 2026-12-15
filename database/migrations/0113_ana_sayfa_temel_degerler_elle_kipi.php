<?php
declare(strict_types=1);

use App\Core\Database;

/*
 * Ana sayfadaki "Güncel temel değerler" kutuları artık yürürlükteki parametrelerden otomatik üretiliyor (App\Core\TemelDegerler).
 * Bu ayar açılırsa dört kutu yine Site Ayarları'ndaki bilgi 1–4 alanlarından gelir. Varsayılan kapalı.
 * Yalnız eksikse eklenir (panelde değiştirilmiş değere dokunulmaz). İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Ana sayfa temel değer kutuları için elle kip ayarı',
    'up' => static function (Database $db): void {
        if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', ['home_facts_elle'])) {
            $db->insert('settings', ['skey' => 'home_facts_elle', 'svalue' => '0', 'sgroup' => 'genel',
                'label' => 'Ana sayfa "Güncel temel değerler" kutularını aşağıdaki bilgi 1–4 alanlarından göster (kapalıyken değerler yürürlükteki parametrelerden otomatik gelir; alanlar yalnız otomatik değer üretilemeyen kutu için kullanılır)',
                'stype' => 'bool', 'sort_order' => 9, 'default_value' => '0', 'updated_at' => Database::now()]);
        }
    },
];
