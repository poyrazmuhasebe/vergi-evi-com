<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sürümlü veritabanı güncellemeleri (database/migrations/NNNN_ad.php).
 * Her dosya şunu döndürür: ['description' => 'Kısa açıklama', 'up' => function (Database $db): void { ... }]
 * Uygulananlar schema_migrations tablosunda tutulur. Yeni kurulumlarda database.sql bu tabloyu
 * mevcut tüm sürümlerle doldurur (şema zaten günceldir); eski kurulumlar Yönetim → Kod ile eşitle ekranından günceller.
 * Kural: bir migration yayınlandıktan sonra değiştirilmez; düzeltme yeni bir dosyayla yapılır.
 */
final class Migrator
{
    public static function dir(): string
    {
        return ROOT_PATH . '/database/migrations';
    }

    /** @return array<string, string> sürüm => dosya yolu (artan sırada) */
    public static function files(): array
    {
        $out = [];
        foreach (glob(self::dir() . '/*.php') ?: [] as $f) {
            if (preg_match('/^(\d{4})_[a-z0-9_]+\.php$/', basename($f), $m)) {
                $out[$m[1]] = $f;
            }
        }
        ksort($out, SORT_STRING);
        return $out;
    }

    private static function ensureTable(Database $db): void
    {
        try {
            $db->value('SELECT COUNT(*) FROM schema_migrations');
            return;
        } catch (\Throwable) {
            // tablo yok: oluştur
        }
        $sql = 'CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(16) NOT NULL PRIMARY KEY, description VARCHAR(200) NOT NULL DEFAULT \'\', applied_at DATETIME NOT NULL)';
        if ($db->driver() !== 'sqlite') {
            $sql .= ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci';
        }
        $db->pdo()->exec($sql);
    }

    /** @return string[] */
    public static function applied(): array
    {
        $db = Database::instance();
        self::ensureTable($db);
        return array_map('strval', array_column($db->fetchAll('SELECT version FROM schema_migrations ORDER BY version'), 'version'));
    }

    /** @return array<string, string> bekleyen sürüm => açıklama */
    public static function pending(): array
    {
        $done = array_flip(self::applied());
        $out = [];
        foreach (self::files() as $v => $f) {
            if (!isset($done[$v])) {
                $m = require $f;
                $out[$v] = (string) ($m['description'] ?? basename($f));
            }
        }
        return $out;
    }

    public static function currentVersion(): string
    {
        $a = self::applied();
        return $a ? (string) end($a) : '0000';
    }

    /**
     * Bekleyenleri sırayla uygular; ilk hatada durur.
     * @return array{applied: string[], error: ?string}
     */
    public static function run(): array
    {
        $db = Database::instance();
        $applied = [];
        // Aynı anda iki istek güncelleme çalıştırmasın.
        $lock = @fopen(STORAGE_PATH . '/cache/migrate.lock', 'c');
        if (!$lock) {
            return ['applied' => [], 'error' => 'storage/cache klasörü yazılabilir değil'];
        }
        if (!flock($lock, LOCK_EX | LOCK_NB)) {
            fclose($lock);
            return ['applied' => [], 'error' => 'başka bir güncelleme şu anda çalışıyor'];
        }
        foreach (array_keys(self::pending()) as $v) {
            $m = require self::files()[$v];
            try {
                if (!is_callable($m['up'] ?? null)) {
                    throw new \RuntimeException('up fonksiyonu yok');
                }
                ($m['up'])($db);
                $db->insert('schema_migrations', ['version' => $v, 'description' => mb_substr((string) ($m['description'] ?? ''), 0, 200), 'applied_at' => Database::now()]);
                $applied[] = $v;
            } catch (\Throwable $e) {
                Logger::error('Veritabanı güncellemesi başarısız', ['surum' => $v, 'hata' => $e->getMessage()]);
                flock($lock, LOCK_UN);
                fclose($lock);
                return ['applied' => $applied, 'error' => $v];
            }
        }
        flock($lock, LOCK_UN);
        fclose($lock);
        Cache::forget('code_sync_pending');
        return ['applied' => $applied, 'error' => null];
    }

    /** MySQL için tablo seçeneklerini ekler (SQLite'ta boş). */
    public static function tableOptions(Database $db): string
    {
        return $db->driver() === 'sqlite' ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci';
    }
}
