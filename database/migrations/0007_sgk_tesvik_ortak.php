<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Hazine teşvik puanları tek ortak parametrede (sgk_tesvik_imalat / sgk_tesvik_diger). Önceden üç araçta ayrı anahtarlar vardı
 * (sgktesvik_puan_*, isverenmaliyeti_tesvik_*, sgkprimi_tesvik_*); varsa değerleri ve dönemli değerleri ortak anahtara taşınır.
 */
return [
    'description' => 'Hazine teşvik puanları ortak parametreye taşındı (sgk_tesvik_imalat / sgk_tesvik_diger)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $map = [
            'sgk_tesvik_imalat' => ['5', "Hazine teşviki — imalat sektörü (puan; 5510 md. 81/1-ı, imalatta 5 puan 31.12.2026 tarihine kadar, uzatılırsa yeni dönemde girin)", ['sgktesvik_puan_imalat', 'isverenmaliyeti_tesvik_imalat', 'sgkprimi_tesvik_imalat']],
            'sgk_tesvik_diger' => ['2', 'Hazine teşviki — imalat dışı sektörler (puan; 7566 s.K., 2026)', ['sgktesvik_puan_diger', 'isverenmaliyeti_tesvik_diger', 'sgkprimi_tesvik_diger']],
        ];
        foreach ($map as $key => [$default, $label, $old]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$key])) {
                $value = $default;
                foreach ($old as $o) {
                    $v = $db->value('SELECT svalue FROM settings WHERE skey = ?', [$o]);
                    if ($v !== null && $v !== false && $v !== '') {
                        $value = (string) $v;
                        break;
                    }
                }
                $db->insert('settings', ['skey' => $key, 'svalue' => $value, 'sgroup' => 'parametreler', 'label' => $label, 'stype' => 'text', 'sort_order' => 8, 'updated_at' => $now]);
            }
            foreach ($old as $o) {
                foreach ($db->fetchAll('SELECT valid_from, svalue, status FROM param_values WHERE skey = ?', [$o]) as $r) {
                    if (!$db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from = ?', [$key, $r['valid_from']])) {
                        $db->insert('param_values', ['skey' => $key, 'valid_from' => $r['valid_from'], 'svalue' => $r['svalue'], 'status' => $r['status'], 'note' => '', 'updated_at' => $now]);
                    }
                }
                $db->delete('param_values', 'skey = ?', [$o]);
                $db->delete('settings', 'skey = ?', [$o]);
            }
        }
        Cache::clear();
    },
];
