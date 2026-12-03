<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Tax;

/*
 * Kıdem tazminatı tavanının 2024 ve 2025 dönem kayıtları (param_values, yayında): kidem_tavani_1 (Ocak–Haziran), kidem_tavani_2
 * (Temmuz–Aralık), kidem_tavani_2_baslangic (o yılın 1 Temmuz'u). Değerler database/content/param-donemleri.php'den (taze kurulumun
 * seed'i de aynı dosyadan): 2024 35.058,58 / 41.828,42; 2025 46.655,43 / 53.919,68 TL (ÇSGB tavan tablosu, kontrol 24.11.2026).
 * Temel yıldan önceki kayıtlar Tax::getAt kuralıyla yalnız o yılın tarihlerinde kullanılır; temel yılı etkilemez, koruyucu kayıt gerekmez.
 * Yalnız kaydı olmayan (anahtar, tarih) çiftleri eklenir; panelden girilmiş kayıtlara dokunulmaz.
 */
return [
    'description' => 'Kıdem tazminatı tavanı: 2024 ve 2025 dönem kayıtları (Ocak ve Temmuz tavanları)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $keys = ['kidem_tavani_1', 'kidem_tavani_2', 'kidem_tavani_2_baslangic'];
        foreach (require dirname(__DIR__) . '/content/param-donemleri.php' as [$k, $from, $v, $status, $note]) {
            if (!in_array($k, $keys, true) || !in_array(substr($from, 0, 4), ['2024', '2025'], true)) {
                continue;
            }
            if (!$db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from = ?', [$k, $from])) {
                $db->insert('param_values', ['skey' => $k, 'valid_from' => $from, 'svalue' => $v, 'status' => $status,
                    'note' => mb_substr(trim($note . ' Migration 0025'), 0, 255), 'updated_at' => $now]);
            }
        }
        Tax::flush();
        Cache::clear();
    },
];
