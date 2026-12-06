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

/**
 * Şema anlık görüntüsü (information_schema): tablo → sütun tanımları ve indeksler. dev_mysql_schema_guard karşılaştırır.
 * @return array<string, string> "tablo" | "tablo.sütun" | "tablo#indeks" => tanım
 */
function dev_mysql_schema_snapshot(PDO $pdo): array
{
    $out = [];
    foreach ($pdo->query('SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()')->fetchAll(PDO::FETCH_COLUMN) as $t) {
        $out[(string) $t] = 'tablo';
    }
    $q = $pdo->query('SELECT TABLE_NAME, COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE()');
    foreach ($q->fetchAll(PDO::FETCH_NUM) as [$t, $c, $type, $null, $def]) {
        $out[$t . '.' . $c] = $type . ($null === 'YES' ? ' NULL' : ' NOT NULL') . ' DEFAULT ' . var_export($def, true);
    }
    $q = $pdo->query('SELECT TABLE_NAME, INDEX_NAME, NON_UNIQUE, GROUP_CONCAT(COLUMN_NAME ORDER BY SEQ_IN_INDEX) FROM information_schema.STATISTICS
        WHERE TABLE_SCHEMA = DATABASE() GROUP BY TABLE_NAME, INDEX_NAME, NON_UNIQUE');
    foreach ($q->fetchAll(PDO::FETCH_NUM) as [$t, $i, $nu, $cols]) {
        $out[$t . '#' . $i] = ((int) $nu === 0 ? 'UNIQUE ' : '') . '(' . $cols . ')';
    }
    ksort($out);
    return $out;
}

/**
 * Şema koruması (denetim K1, 2026-12-05): database.sql'den YENİ kurulmuş veritabanında, seed'in "uygulandı" saydığı (schema_migrations'ta
 * kayıtlı) migration'ları sırayla yeniden koşar. Kayıtlı olmayanlar (yeni eklenmiş, database.sql henüz yeniden üretilmemiş) zaten bekleyen
 * migration olarak koşacağı için denetlenmez.
 * Migration'lar idempotenttir; schema.sql en güncel şemayı içeriyorsa hiçbiri tablo/sütun/indeks eklemez ya da değiştirmez.
 * Bir migration şemayı değiştirirse o migration'ın DDL'i schema.sql'e işlenmemiş demektir (seed onu "uygulandı" işaretlediği için
 * yeni kurulumda hiç koşmaz). Veriyi değiştirir: çağıran ardından veritabanını yeniden kurmalıdır (dev/test-db.php öyle yapar).
 * @return list<string> boşsa tutarlı; değilse "0081: + guncelleme_not (tablo)" biçiminde farklar
 */
function dev_mysql_schema_guard(PDO $pdo): array
{
    $db = App\Core\Database::instance();
    $farklar = [];
    $kayitli = array_flip(array_map('strval', $pdo->query('SELECT version FROM schema_migrations')->fetchAll(PDO::FETCH_COLUMN)));
    $once = dev_mysql_schema_snapshot($pdo);
    foreach (App\Core\Migrator::files() as $v => $f) {
        if (!isset($kayitli[(string) $v])) {
            continue;
        }
        $m = require $f;
        try {
            ($m['up'])($db);
        } catch (Throwable $e) {
            $farklar[] = $v . ': yeni kurulumda yeniden koşarken hata (idempotent değil?): ' . mb_substr($e->getMessage(), 0, 200);
            continue;
        }
        $sonra = dev_mysql_schema_snapshot($pdo);
        foreach ($sonra as $k => $tanim) {
            if (!array_key_exists($k, $once)) {
                $farklar[] = $v . ': + ' . $k . ' (' . $tanim . ') schema.sql\'de yok';
            } elseif ($once[$k] !== $tanim) {
                $farklar[] = $v . ': ~ ' . $k . ' schema.sql\'de ' . $once[$k] . ', migration sonrası ' . $tanim;
            }
        }
        foreach (array_diff_key($once, $sonra) as $k => $tanim) {
            $farklar[] = $v . ': - ' . $k . ' migration siliyor, schema.sql\'de hâlâ var';
        }
        $once = $sonra;
    }
    return $farklar;
}
