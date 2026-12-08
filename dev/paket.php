<?php
declare(strict_types=1);

/**
 * cPanel yükleme paketi üretir (yalnız CLI).
 *   php -c dev/php-dev.ini dev/paket.php            -> dev/setup.php ile database.sql'i yeniden üretir, sonra zip'ler
 *   php -c dev/php-dev.ini dev/paket.php --uretme   -> database.sql'i üretmez, yalnız güncel olduğunu denetler
 *
 * Çıktı: dist/vergievi-cpanel-YYYYMMDD.zip (yollar kökten başlar: zip public_html içinde açılınca dosyalar
 * doğrudan oraya düşer) ve dist/KURULUM-ANAHTARI.txt. Testleri çalıştırmaz (ayrı adım: dev/test-araclar.php, dev/test-earsiv.php).
 *
 * Her pakete yeni bir kurulum anahtarı üretilir; zip'e yalnız özeti girer (app/config/install.lock.php). Düz anahtar
 * ekrana ve dist/KURULUM-ANAHTARI.txt dosyasına yazılır; web kurulum sihirbazı (/kurulum) bunu ister.
 */
if (PHP_SAPI !== 'cli') {
    exit("Yalnızca komut satırından çalışır.\n");
}
if (!class_exists(ZipArchive::class)) {
    fwrite(STDERR, "HATA: zip eklentisi yok (dev/php-dev.ini ile çalıştırın: php -c dev/php-dev.ini dev/paket.php).\n");
    exit(1);
}

$root = dirname(__DIR__);
define('ROOT_PATH', $root);
define('APP_PATH', $root . '/app');
require $root . '/app/core/Installer.php';

use App\Core\Installer;

$fail = static function (string $m): never {
    fwrite(STDERR, "HATA: {$m}\n");
    exit(1);
};

// 1) database.sql
$sqlFile = $root . '/database/database.sql';
if (!in_array('--uretme', $argv, true)) {
    echo "database.sql üretiliyor (dev/setup.php)…\n";
    $ini = php_ini_loaded_file();
    $cmd = escapeshellarg(PHP_BINARY) . ($ini ? ' -c ' . escapeshellarg($ini) : '') . ' ' . escapeshellarg($root . '/dev/setup.php');
    passthru($cmd, $code);
    if ($code !== 0) {
        $fail('dev/setup.php başarısız oldu; paket üretilmedi.');
    }
}
if (!is_file($sqlFile) || filesize($sqlFile) < 1000) {
    $fail('database/database.sql yok. Önce: php -c dev/php-dev.ini dev/setup.php');
}
$sqlText = (string) file_get_contents($sqlFile);
// Güncellik: kaynaklardan eski olmamalı ve tüm migration sürümlerini "uygulandı" olarak içermeli.
$sources = array_merge([$root . '/database/schema.sql', $root . '/dev/seed-data.php'], glob($root . '/app/tools/*/meta.php') ?: [],
    glob($root . '/database/content/*.php') ?: [], glob($root . '/database/migrations/*.php') ?: []);
$newest = max(array_map('filemtime', $sources));
if (filemtime($sqlFile) < $newest) {
    $fail('database/database.sql kaynaklardan eski. --uretme olmadan çalıştırın ya da dev/setup.php ile yeniden üretin.');
}
foreach (glob($root . '/database/migrations/*.php') ?: [] as $mf) {
    $ver = substr(basename($mf), 0, 4);
    if (!str_contains($sqlText, "INSERT INTO schema_migrations (version, description, applied_at) VALUES ('{$ver}'")) {
        $fail("database.sql migration {$ver} kaydını içermiyor; dev/setup.php ile yeniden üretin.");
    }
}
try {
    $stmts = Installer::splitSql($sqlText);
} catch (Throwable $e) {
    $fail('database.sql bölünemedi: ' . $e->getMessage());
}

// 2) Dosya listesi
$norm = static fn (string $p): string => str_replace('\\', '/', $p);
$files = [];
$add = static function (string $rel) use (&$files, $root): void {
    if (is_file($root . '/' . $rel)) {
        $files[] = $rel;
    }
};
foreach (['index.php', '.htaccess'] as $f) {
    $add($f);
}
$excludeRe = [
    '#^app/config/config\.php$#',
    '#^app/config/install\.lock\.php$#',
    '#^app/config/.*\.tmp$#',
    '#\.md$#i',
    '#(^|/)\.git#',
    '#(^|/)(Thumbs\.db|\.DS_Store)$#',
    '#\.(log|sqlite|sqlite-wal|sqlite-shm|bak|orig|swp)$#i',
];
foreach (['app', 'assets', 'database'] as $dir) {
    $it = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root . '/' . $dir, FilesystemIterator::SKIP_DOTS));
    foreach ($it as $f) {
        if (!$f->isFile()) {
            continue;
        }
        $rel = substr($norm($f->getPathname()), strlen($norm($root)) + 1);
        foreach ($excludeRe as $re) {
            if (preg_match($re, $rel)) {
                continue 2;
            }
        }
        $files[] = $rel;
    }
}
foreach (['storage/.htaccess', 'storage/cache/.gitkeep', 'storage/logs/.gitkeep', 'storage/sessions/.gitkeep', 'uploads/.htaccess', 'uploads/.gitkeep'] as $f) {
    $add($f);
}
sort($files, SORT_STRING);

// Zorunlu dosyalar ve yasaklar (son güvenlik ağı)
foreach (['index.php', '.htaccess', 'app/bootstrap.php', 'app/config/config.sample.php', 'app/.htaccess', 'database/.htaccess', 'database/database.sql',
    'storage/.htaccess', 'uploads/.htaccess', 'assets/js/kurulum.js'] as $must) {
    if (!in_array($must, $files, true)) {
        $fail("pakette zorunlu dosya yok: {$must}");
    }
}
foreach ($files as $f) {
    // Noktalı kök klasörler (sürüm denetimi, editör ve geliştirme aracı ayarları) pakete girmez
    if (preg_match('#^(dev|docs|dist|\.[^/]+)/|^app/config/config\.php$|^storage/.*\.(sqlite|log|cache\.php|json)$|\.md$#i', $f)) {
        $fail("pakete girmemesi gereken dosya: {$f}");
    }
    if (preg_match('/[^\x20-\x7E]/', $f) && !mb_check_encoding($f, 'UTF-8')) {
        $fail("dosya adı UTF-8 değil: {$f}");
    }
}

// 3) Kurulum anahtarı + zip
$dist = $root . '/dist';
if (!is_dir($dist) && !mkdir($dist, 0775, true)) {
    $fail('dist/ klasörü oluşturulamadı');
}
$name = 'vergievi-cpanel-' . date('Ymd') . '.zip';
$zipPath = $dist . '/' . $name;
$tmpZip = $zipPath . '.tmp';
@unlink($tmpZip);
$key = Installer::generateKey();
$lock = Installer::lockFileContent($key, $name);

$zip = new ZipArchive();
if ($zip->open($tmpZip, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
    $fail('zip oluşturulamadı: ' . $tmpZip);
}
// Klasör girdileri (boş klasörler de oluşsun), Unix izinleri: klasör 0755, dosya 0644
$dirs = [];
foreach (array_merge($files, ['app/config/install.lock.php']) as $f) {
    for ($d = dirname($f); $d !== '.' && $d !== ''; $d = dirname($d)) {
        $dirs[$d] = true;
    }
}
ksort($dirs, SORT_STRING);
foreach (array_keys($dirs) as $d) {
    $zip->addEmptyDir($d);
    $zip->setExternalAttributesName($d . '/', ZipArchive::OPSYS_UNIX, (040755 << 16));
}
foreach ($files as $f) {
    $zip->addFile($root . '/' . $f, $f);
    $zip->setExternalAttributesName($f, ZipArchive::OPSYS_UNIX, (0100644 << 16));
}
$zip->addFromString('app/config/install.lock.php', $lock);
$zip->setExternalAttributesName('app/config/install.lock.php', ZipArchive::OPSYS_UNIX, (0100644 << 16));
if (!$zip->close()) {
    $fail('zip yazılamadı: ' . $zip->getStatusString());
}
if (is_file($zipPath) && !unlink($zipPath)) {
    $fail('eski zip silinemedi: ' . $zipPath);
}
rename($tmpZip, $zipPath);

// Doğrulama: zip'i yeniden aç, girdileri say, kök klasör olmadığını ve kilidin geçerli olduğunu kontrol et
$z = new ZipArchive();
$z->open($zipPath);
$entries = [];
for ($i = 0; $i < $z->numFiles; $i++) {
    $n = (string) $z->getNameIndex($i);
    if (!str_ends_with($n, '/')) {
        $entries[] = $n;
    }
}
$lockBack = $z->getFromName('app/config/install.lock.php');
$z->close();
if (count($entries) !== count($files) + 1 || !in_array('index.php', $entries, true)) {
    $fail('zip içeriği beklenenle uyuşmuyor (' . count($entries) . ' / ' . (count($files) + 1) . ')');
}
$lockData = eval('?>' . $lockBack);
if (!is_array($lockData) || !password_verify(Installer::normalizeKey($key), (string) $lockData['key_hash'])) {
    $fail('install.lock.php doğrulanamadı');
}

file_put_contents($dist . '/KURULUM-ANAHTARI.txt',
    "Site Adı — kurulum anahtarı\r\n\r\nPaket: {$name}\r\nÜretim: " . date('d.m.Y H:i') . "\r\n\r\nAnahtar: {$key}\r\n\r\n"
    . "https://alanadiniz/kurulum sayfasında istenir. Yalnız bu pakette geçerlidir; kurulumdan sonra gerekmez.\r\n"
    . "Bu dosyayı sunucuya YÜKLEMEYİN ve kimseyle paylaşmayın.\r\n");

// 4) Özet
$groups = [];
foreach ($entries as $f) {
    $top = str_contains($f, '/') ? explode('/', $f, 2)[0] . '/' : $f;
    $groups[$top] = ($groups[$top] ?? 0) + 1;
}
ksort($groups);
$size = (int) filesize($zipPath);
echo "\nPaket hazır: dist/{$name}\n";
foreach ($groups as $g => $n) {
    printf("  %-14s %5d dosya\n", $g, $n);
}
printf("  %-14s %5d dosya\n", 'TOPLAM', count($entries));
printf("Boyut: %s KB (%d bayt)\n", number_format($size / 1024, 1, ',', '.'), $size);
echo 'SHA-256: ' . hash_file('sha256', $zipPath) . "\n";
echo 'database.sql: ' . count($stmts) . " ifade\n";
echo "\nKurulum anahtarı: {$key}\n(dist/KURULUM-ANAHTARI.txt dosyasına da yazıldı; sunucuya yüklemeyin.)\n";
echo "\nSonraki adım: zip'i cPanel → Dosya Yöneticisi ile public_html'e yükleyip açın, https://alanadiniz/kurulum adresini açın (docs/KURULUM_CPANEL.md).\n";
