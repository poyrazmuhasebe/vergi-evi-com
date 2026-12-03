<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Kâr dağıtımı aracı: kâr payı istisnasının dayanağı GVK md. 22/3'tür (6728 s.K. ile eklenen 2. fıkradan sonra eski 2. fıkra
 * 3. fıkra oldu). tools.content'teki iki atıf ("GVK md. 22/2" ve "md. 22/2 (kâr payı istisnası)") hedefli REPLACE ile düzeltilir;
 * panelde başka şekilde düzenlenmiş metnin geri kalanına dokunulmaz. Kaynak: app/tools/kardagitimi/meta.php. İdempotent.
 */
return [
    'description' => 'Kâr dağıtımı aracı: GVK 22/2 atfı 22/3 olarak düzeltildi',
    'up' => static function (Database $db): void {
        foreach ([['GVK md. 22/2)', 'GVK md. 22/3)'], ['md. 22/2 (kâr payı istisnası)', 'md. 22/3 (kâr payı istisnası)']] as [$eski, $yeni]) {
            $db->query('UPDATE tools SET content = REPLACE(content, ?, ?) WHERE slug = ? AND content LIKE ?',
                [$eski, $yeni, 'kar-dagitimi-hesaplama', '%' . $eski . '%']);
        }
        Cache::clear();
    },
];
