<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * SGK prim borcu tecili: araç sayfasında gösterilen kaynak satırı genişletildi (7582 s.K., 11414 s. CK, 2026/15 Genelge).
 * Yalnız eski varsayılan değer değiştirilmemişse güncellenir; panelden yazılmış bir değere dokunulmaz.
 */
return [
    'description' => 'SGK tecil kaynak satırı (7582 s.K., 11414 s. CK, SGK 2026/15)',
    'up' => static function (Database $db): void {
        $db->update('settings', ['svalue' => '6183 s.K. md. 48 (7582 s.K.), 11414 s. CK, SGK 2026/15 Genelgesi', 'updated_at' => Database::now()],
            'skey = :k AND svalue = :v', ['k' => 'sgk_tecil_kaynak', 'v' => '2026/15 sayılı SGK Genelgesi']);
        Cache::clear();
    },
];
