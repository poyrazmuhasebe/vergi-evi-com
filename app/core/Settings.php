<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Site ayarları (settings tablosu). İstek başına bir kez, dosya önbelleğinden okunur.
 */
final class Settings
{
    private static ?array $cache = null;

    public static function all(): array
    {
        if (self::$cache !== null) {
            return self::$cache;
        }
        self::$cache = Cache::remember('settings', 3600, static function (): array {
            try {
                $rows = Database::instance()->fetchAll('SELECT skey, svalue FROM settings');
            } catch (\Throwable $e) {
                Logger::error('Ayarlar okunamadı: ' . $e->getMessage());
                return [];
            }
            $out = [];
            foreach ($rows as $r) {
                $out[$r['skey']] = (string) $r['svalue'];
            }
            return $out;
        });
        return self::$cache;
    }

    public static function get(string $key, string $default = ''): string
    {
        $all = self::all();
        return isset($all[$key]) && $all[$key] !== '' ? $all[$key] : $default;
    }

    public static function set(string $key, string $value): void
    {
        $db = Database::instance();
        $exists = $db->value('SELECT COUNT(*) FROM settings WHERE skey = ?', [$key]);
        if ((int) $exists > 0) {
            $db->update('settings', ['svalue' => $value, 'updated_at' => Database::now()], 'skey = :k', ['k' => $key]);
        } else {
            $db->insert('settings', ['skey' => $key, 'svalue' => $value, 'sgroup' => 'genel', 'updated_at' => Database::now()]);
        }
        self::flush();
    }

    public static function flush(): void
    {
        self::$cache = null;
        Cache::forget('settings');
    }
}
