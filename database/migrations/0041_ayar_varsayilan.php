<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Ayar varsayılanları (Panel Kullanılabilirlik, 2026-12-01). settings tablosuna default_value sütunu eklenir ve doldurulur:
 * Site Ayarları ekranı her ayarın yanında "Varsayılan: …" yazar, "Varsayılana dön" bu değeri geri yükler.
 * Kaynak sırası (ilk bulunan geçerli): dev/seed-data.php settings → app/tools/<modul>/meta.php settings → (dev/ klasörü
 * olmayan paket kurulumunda) database/seed.sql içindeki settings INSERT'leri. Renk ayarlarının varsayılanı seed'deki B paletidir.
 * Kaynağı olmayan ayarın (yalnız eski migration'larla eklenmiş gizli satırlar) default_value'su NULL kalır: ekranda
 * "varsayılan tanımlı değil" görünür. Yalnız default_value boş (NULL) olan satırlar doldurulur; idempotent.
 * Yeni kurulumlar: schema.sql sütunu içerir, seed.sql default_value'yu yazar (dev/setup.php); CodeSync yeni ayarda yazar.
 */
return [
    'description' => 'Ayar varsayılan değerleri (settings.default_value): Site Ayarları "Varsayılan" ve "Varsayılana dön"',
    'up' => static function (Database $db): void {
        $var = true;
        try {
            $db->value('SELECT default_value FROM settings LIMIT 1');
        } catch (\Throwable) {
            $var = false;
        }
        if (!$var) {
            $db->pdo()->exec('ALTER TABLE settings ADD COLUMN default_value TEXT NULL');
        }

        $defaults = [];
        $seedData = ROOT_PATH . '/dev/seed-data.php';
        if (is_file($seedData)) {
            $d = require $seedData;
            foreach ((array) ($d['settings'] ?? []) as $s) {
                if (is_array($s) && isset($s[0])) {
                    $defaults[(string) $s[0]] = (string) ($s[1] ?? '');
                }
            }
        } else {
            // Paket kurulumu: dev/ yok → database/seed.sql (standart SQL dizgeleri, '' kaçışı)
            $seedSql = ROOT_PATH . '/database/seed.sql';
            $txt = is_file($seedSql) ? (string) file_get_contents($seedSql) : '';
            $str = "'((?:[^']|'')*)'";
            if (preg_match_all('/^INSERT INTO settings \(([^)]*)\) VALUES \((.*?)\);$/ms', $txt, $mm, PREG_SET_ORDER)) {
                foreach ($mm as [, $cols, $vals]) {
                    $cols = array_map('trim', explode(',', $cols));
                    preg_match_all("/{$str}|NULL|-?\d+/", $vals, $vm);
                    $row = [];
                    foreach ($vm[0] as $i => $raw) {
                        $row[$cols[$i] ?? $i] = $raw === 'NULL' ? null : (str_starts_with($raw, "'") ? str_replace("''", "'", substr($raw, 1, -1)) : $raw);
                    }
                    if (isset($row['skey'])) {
                        $defaults[(string) $row['skey']] = (string) ($row['default_value'] ?? $row['svalue'] ?? '');
                    }
                }
            }
        }
        foreach (glob(ROOT_PATH . '/app/tools/*/meta.php') ?: [] as $f) {
            $m = require $f;
            foreach ((array) (is_array($m) ? ($m['settings'] ?? []) : []) as $s) {
                if (is_array($s) && isset($s[0]) && !isset($defaults[(string) $s[0]])) {
                    $defaults[(string) $s[0]] = (string) ($s[1] ?? '');
                }
            }
        }
        foreach ($defaults as $k => $v) {
            $db->query('UPDATE settings SET default_value = ? WHERE skey = ? AND default_value IS NULL', [$v, $k]);
        }
        Cache::forget('settings');
    },
];
