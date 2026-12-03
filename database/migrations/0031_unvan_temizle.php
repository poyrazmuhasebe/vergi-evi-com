<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Unvan temizliği: işleten mali müşavir değildir. 0002 eski kurulumlarda vs_unvan = 'Serbest Muhasebeci Mali Müşavir' yazmıştı
 * (tool_reviewer ve araç sayfası JSON-LD'si jobTitle olarak basar). Değer yalnız birebir bu eski varsayılansa boşaltılır;
 * panelden başka bir değer girilmişse dokunulmaz. Ayar etiketi yalnız eski etiket ('Unvan') ise dev/seed-data.php'deki yeni
 * etiketle değiştirilir. İdempotent (0029/0030 deseni).
 */
return [
    'description' => 'vs_unvan: eski varsayılan meslek unvanı boşaltılır, etiket güncellenir (yalnız eski varsayılan değerler)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $db->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ? AND svalue = ?',
            ['', $now, 'vs_unvan', 'Serbest Muhasebeci Mali Müşavir']);
        $db->query('UPDATE settings SET label = ?, updated_at = ? WHERE skey = ? AND label = ?',
            ['Unvan (isteğe bağlı; işleten için meslek unvanı yalnız gerçekten varsa yazılır)', $now, 'vs_unvan', 'Unvan']);
        Cache::clear();
    },
];
