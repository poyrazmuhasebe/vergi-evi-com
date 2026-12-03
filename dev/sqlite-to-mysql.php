<?php
declare(strict_types=1);

/**
 * Yerel SQLite veritabanındaki TÜM verileri yerel MySQL/MariaDB'ye aktarır (tek seferlik geçiş; yalnız CLI).
 *   php -c dev/php-dev.ini dev/sqlite-to-mysql.php            -> hedef boşsa aktarır
 *   php -c dev/php-dev.ini dev/sqlite-to-mysql.php --sil      -> hedefteki tabloları silip yeniden aktarır
 *   --config <dosya>  başka bir config dosyasının db ayarlarını kullanır (deneme için)
 *   --kaynak <dosya>  SQLite dosyası (varsayılan: config.php → db.sqlite_path)
 * Adımlar: 1) şema canlıdaki kurulum sihirbazıyla aynı yoldan (database/database.sql → Installer::import), 2) her tablonun
 * başlangıç verisi silinip SQLite'taki satırlar aynı id'lerle kopyalanır (prepared, tek transaction, FK denetimi kapalı;
 * schema_migrations dahil), 3) AUTO_INCREMENT, SQLite'ın sqlite_sequence değerine (ya da en büyük id'ye) göre ayarlanır,
 * 4) tablo başına satır sayıları karşılaştırılır. SQLite dosyası değiştirilmez/silinmez (yedek olarak kalır).
 */
if (PHP_SAPI !== 'cli') {
    exit("Yalnızca komut satırından çalışır.\n");
}
$root = dirname(__DIR__);
require $root . '/app/bootstrap.php';
require __DIR__ . '/_mysql.php';

use App\Core\Config;

$arg = static function (string $name) use ($argv): ?string {
    $i = array_search($name, $argv, true);
    return $i !== false && isset($argv[$i + 1]) ? (string) $argv[$i + 1] : null;
};
if (($alt = $arg('--config')) !== null) {
    Config::load($alt);
}
$cfg = (array) Config::get('db', []);
if (($cfg['driver'] ?? 'mysql') !== 'mysql') {
    fwrite(STDERR, "Hedef config'te db.driver = 'mysql' olmalı.\n");
    exit(2);
}
dev_mysql_assert_local($cfg, 'Veri aktarımı');

$src = $arg('--kaynak') ?? ($root . '/' . ltrim((string) ($cfg['sqlite_path'] ?? 'storage/database.sqlite'), '/'));
if (!is_file($src)) {
    fwrite(STDERR, "SQLite dosyası bulunamadı: {$src}\n");
    exit(2);
}
// Salt okunur açılır: kaynak dosya hiçbir şekilde değişmez.
$lite = new PDO('sqlite:' . $src, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]);
$my = dev_mysql_pdo($cfg);

// 1) Şema
$existing = dev_mysql_tables($my);
if ($existing) {
    if (!in_array('--sil', $argv, true)) {
        fwrite(STDERR, 'Hedef veritabanı (' . $cfg['name'] . ') boş değil (' . count($existing) . " tablo). Silip yeniden aktarmak için --sil ekleyin.\n");
        exit(1);
    }
    echo 'Hedefteki ' . dev_mysql_drop_all($my) . " tablo silindi.\n";
}
$r = dev_mysql_install($my, $root);
echo "Şema kuruldu (database/database.sql, kurulum sihirbazı yolu): {$r['tables']} tablo, {$r['inserts']} başlangıç satırı.\n";
// database.sql bu bağlantıda NO_BACKSLASH_ESCAPES açtı; veri kopyası prepared olduğundan etkisi yok, yine de varsayılana dönülür.
$my->exec('SET SESSION sql_mode = DEFAULT');

// 2) Veri
$liteTables = $lite->query("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
$myTables = dev_mysql_tables($my);
$seq = [];
try {
    foreach ($lite->query('SELECT name, seq FROM sqlite_sequence')->fetchAll() as $s) {
        $seq[(string) $s['name']] = (int) $s['seq'];
    }
} catch (PDOException) {
    // AUTOINCREMENT kullanılmamış
}
$missingTables = array_values(array_diff($liteTables, $myTables));
$plan = [];
foreach (array_intersect($liteTables, $myTables) as $t) {
    if (!preg_match('/^\w+$/', $t)) {
        throw new RuntimeException('Beklenmeyen tablo adı: ' . $t);
    }
    $liteCols = array_column($lite->query('PRAGMA table_info("' . $t . '")')->fetchAll(), 'name');
    $myColsInfo = $my->query('SHOW COLUMNS FROM `' . $t . '`')->fetchAll();
    $myCols = array_column($myColsInfo, 'Field');
    $plan[$t] = [
        'cols' => array_values(array_intersect($liteCols, $myCols)),
        'onlyLite' => array_values(array_diff($liteCols, $myCols)),
        'onlyMy' => array_values(array_diff($myCols, $liteCols)),
        'autoinc' => (bool) array_filter($myColsInfo, static fn ($c) => str_contains((string) $c['Extra'], 'auto_increment')),
    ];
}

$copied = [];
$my->exec('SET FOREIGN_KEY_CHECKS = 0');
$my->beginTransaction();
try {
    foreach ($plan as $t => $p) {
        $my->exec('DELETE FROM `' . $t . '`'); // database.sql'in başlangıç verisi; yerine geliştirme verisi gelir
        $cols = $p['cols'];
        $colList = implode(', ', array_map(static fn ($c) => '`' . $c . '`', $cols));
        $ins = $my->prepare('INSERT INTO `' . $t . '` (' . $colList . ') VALUES (' . implode(', ', array_fill(0, count($cols), '?')) . ')');
        $sel = $lite->query('SELECT ' . implode(', ', array_map(static fn ($c) => '"' . $c . '"', $cols)) . ' FROM "' . $t . '"');
        $n = 0;
        while ($row = $sel->fetch()) {
            try {
                $ins->execute(array_values($row));
            } catch (PDOException $e) {
                $id = isset($row['id']) ? ' id=' . $row['id'] : '';
                throw new RuntimeException("{$t}{$id}: " . ($e->errorInfo[2] ?? $e->getMessage()), 0, $e);
            }
            $n++;
        }
        $copied[$t] = $n;
    }
    $my->commit();
} catch (Throwable $e) {
    if ($my->inTransaction()) {
        $my->rollBack();
    }
    $my->exec('SET FOREIGN_KEY_CHECKS = 1');
    fwrite(STDERR, 'AKTARIM HATASI (geri alındı; hedefte database.sql başlangıç verisi duruyor): ' . $e->getMessage() . "\n");
    exit(1);
}
$my->exec('SET FOREIGN_KEY_CHECKS = 1');

// 3) AUTO_INCREMENT: silinmiş son kayıtların id'leri tekrar kullanılmasın (SQLite AUTOINCREMENT davranışı korunur).
foreach ($plan as $t => $p) {
    if (!$p['autoinc']) {
        continue;
    }
    $max = (int) $my->query('SELECT COALESCE(MAX(id), 0) FROM `' . $t . '`')->fetchColumn();
    $next = max($max, $seq[$t] ?? 0) + 1;
    $my->exec('ALTER TABLE `' . $t . '` AUTO_INCREMENT = ' . $next);
}

// 4) Karşılaştırma
$bad = 0;
printf("\n%-26s %8s %8s  %s\n", 'Tablo', 'SQLite', 'MySQL', 'Durum');
foreach ($liteTables as $t) {
    $a = (int) $lite->query('SELECT COUNT(*) FROM "' . $t . '"')->fetchColumn();
    if (!isset($plan[$t])) {
        printf("%-26s %8d %8s  %s\n", $t, $a, '-', 'MySQL şemasında yok, aktarılmadı');
        $bad++;
        continue;
    }
    $b = (int) $my->query('SELECT COUNT(*) FROM `' . $t . '`')->fetchColumn();
    $note = $a === $b ? 'eşit' : 'FARKLI';
    if ($plan[$t]['onlyLite']) {
        $note .= '; yalnız SQLite sütunu (aktarılmadı): ' . implode(', ', $plan[$t]['onlyLite']);
        $bad++;
    }
    if ($plan[$t]['onlyMy']) {
        $note .= '; yalnız MySQL sütunu (varsayılan değer): ' . implode(', ', $plan[$t]['onlyMy']);
    }
    $bad += $a === $b ? 0 : 1;
    printf("%-26s %8d %8d  %s\n", $t, $a, $b, $note);
}
foreach (array_diff($myTables, $liteTables) as $t) {
    printf("%-26s %8s %8d  %s\n", $t, '-', (int) $my->query('SELECT COUNT(*) FROM `' . $t . '`')->fetchColumn(), 'SQLite\'ta yok (database.sql başlangıç verisi kaldı)');
}
echo "\nToplam " . array_sum($copied) . ' satır, ' . count($copied) . " tablo aktarıldı. SQLite dosyası yedek olarak yerinde: {$src}\n";
if ($missingTables || $bad) {
    echo "UYARI: {$bad} uyumsuzluk var (yukarıya bakın).\n";
    exit(1);
}
App\Core\Cache::clear();
echo "Tamam. Önbellek temizlendi.\n";
