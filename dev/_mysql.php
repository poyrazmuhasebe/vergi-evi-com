<?php
declare(strict_types=1);

/**
 * Yerel MySQL/MariaDB yardımcıları (yalnız geliştirme; dev/setup.php, dev/sqlite-to-mysql.php, dev/test-db.php kullanır).
 * Şema canlıdaki kurulum sihirbazıyla AYNI yoldan kurulur: database/database.sql → Installer::splitSql → Installer::import.
 * Tablo silen işlemler yalnız yerel sunucuya (127.0.0.1 / localhost / ::1) izin verir.
 */

use App\Core\Installer;

const DEV_MYSQL_LOCAL_HOSTS = ['127.0.0.1', 'localhost', '::1'];

/** @param array<string, mixed> $cfg config.php → db */
function dev_mysql_is_local(array $cfg): bool
{
    return in_array(strtolower(trim((string) ($cfg['host'] ?? ''))), DEV_MYSQL_LOCAL_HOSTS, true);
}

/** @param array<string, mixed> $cfg */
function dev_mysql_assert_local(array $cfg, string $op): void
{
    if (!dev_mysql_is_local($cfg)) {
        fwrite(STDERR, "GÜVENLİK: {$op} yalnız yerel veritabanı sunucusunda (127.0.0.1/localhost) çalışır; config.php host = "
            . (string) ($cfg['host'] ?? '') . "\n");
        exit(2);
    }
}

/**
 * Uygulamadan bağımsız yeni bir bağlantı (Installer::connect: utf8mb4_turkish_ci, +03:00). database.sql içindeki
 * "SET SESSION sql_mode … NO_BACKSLASH_ESCAPES" yalnız bu bağlantıyı etkiler; uygulamanın Database bağlantısına karışmaz.
 *
 * @param array<string, mixed> $cfg
 */
function dev_mysql_pdo(array $cfg): PDO
{
    try {
        return Installer::connect([
            'host' => (string) ($cfg['host'] ?? 'localhost'), 'port' => (int) ($cfg['port'] ?? 3306),
            'name' => (string) ($cfg['name'] ?? ''), 'user' => (string) ($cfg['user'] ?? ''), 'pass' => (string) ($cfg['pass'] ?? ''),
        ]);
    } catch (RuntimeException $e) {
        fwrite(STDERR, 'MySQL bağlantısı kurulamadı: ' . strip_tags($e->getMessage()) . "\n(MariaDB çalışıyor mu? dev\\mariadb-baslat.ps1)\n");
        exit(2);
    }
}

/** @return list<string> */
function dev_mysql_tables(PDO $pdo): array
{
    return Installer::existingTables($pdo);
}

/** Veritabanındaki TÜM tabloları siler (yalnız yerel; çağıran dev_mysql_assert_local ile denetler). */
function dev_mysql_drop_all(PDO $pdo): int
{
    $tables = dev_mysql_tables($pdo);
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
    foreach ($tables as $t) {
        if (!preg_match('/^\w+$/', $t)) {
            throw new RuntimeException('Beklenmeyen tablo adı: ' . $t);
        }
        $pdo->exec('DROP TABLE IF EXISTS `' . $t . '`');
    }
    $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
    return count($tables);
}

/**
 * database/database.sql'i canlıdaki kurulum sihirbazının yoluyla içe aktarır (şema + başlangıç verisi + schema_migrations).
 * @return array{statements: int, tables: int, inserts: int}
 */
function dev_mysql_install(PDO $pdo, string $root): array
{
    $sql = (string) file_get_contents($root . '/database/database.sql');
    return Installer::import($pdo, Installer::splitSql($sql));
}
