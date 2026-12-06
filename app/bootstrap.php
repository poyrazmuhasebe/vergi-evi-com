<?php
declare(strict_types=1);

/**
 * Uygulama önyükleme: sabitler, otomatik yükleyici, yapılandırma, hata yönetimi.
 * Kök dizin __DIR__ üzerinden dinamik tespit edilir; klasör yolunda Türkçe
 * karakter (ç, ı, ş...) olsa da sorun çıkmaz.
 */

define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'app');
define('STORAGE_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'storage');
define('UPLOAD_PATH', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads');
define('APP_VERSION', '0.1.0');

if (PHP_VERSION_ID < 80100) {
    http_response_code(500);
    header('Content-Type: text/plain; charset=UTF-8');
    exit('Bu uygulama PHP 8.1 veya üzeri gerektirir (şu an ' . PHP_VERSION . '). cPanel → "MultiPHP Yöneticisi" ya da "PHP Sürümünü Seç" ekranından 8.1 veya üzerini seçin.');
}

/*
 * PSR-4 benzeri otomatik yükleyici.
 *   App\Core\Router            -> app/core/Router.php
 *   App\Controllers\Admin\Home -> app/controllers/admin/Home.php
 *   App\Tools\Earsiv\GibClient -> app/tools/earsiv/GibClient.php
 * Klasör adları küçük harf, sınıf dosyası adı sınıf adıyla aynıdır.
 */
spl_autoload_register(static function (string $class): void {
    if (!str_starts_with($class, 'App\\')) {
        return;
    }
    $parts = explode('\\', substr($class, 4));
    $file  = array_pop($parts);
    $dir   = $parts ? strtolower(implode(DIRECTORY_SEPARATOR, $parts)) . DIRECTORY_SEPARATOR : '';
    $path  = APP_PATH . DIRECTORY_SEPARATOR . $dir . $file . '.php';
    if (is_file($path)) {
        require $path;
    }
});

require APP_PATH . '/helpers.php';

date_default_timezone_set('Europe/Istanbul');
mb_internal_encoding('UTF-8');

App\Core\Config::load(APP_PATH . '/config/config.php');

$isDev = App\Core\Config::get('env') === 'development';
error_reporting(E_ALL);
ini_set('display_errors', $isDev ? '1' : '0');
// Yığın izlerinde fonksiyon argümanları (ör. şifre) hiçbir ortamda yer almasın.
ini_set('zend.exception_ignore_args', '1');
ini_set('log_errors', '1');
// Test kipinde Logger::dir() storage/cache/test[-kanal]/logs (testlerin "headers already sent" vb. uyarıları geliştirme günlüğüne karışmaz)
if (App\Core\Config::isTest()) {
    @mkdir(App\Core\Logger::dir(), 0775, true);
}
ini_set('error_log', App\Core\Logger::dir() . '/php-error.log');

set_exception_handler(static function (Throwable $e) use ($isDev): void {
    App\Core\Logger::error($e->getMessage(), ['file' => $e->getFile(), 'line' => $e->getLine()]);
    if (!headers_sent()) {
        http_response_code(500);
        header('Content-Type: text/html; charset=UTF-8');
    }
    if ($isDev) {
        echo '<pre style="padding:16px;white-space:pre-wrap">' . e(get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ")
" . $e->getTraceAsString()) . '</pre>';
        return;
    }
    $view = APP_PATH . '/views/pages/500.php';
    if (is_file($view)) {
        include $view;
    } else {
        echo 'Beklenmeyen bir hata oluştu. Lütfen daha sonra tekrar deneyin.';
    }
});
