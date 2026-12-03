<?php
declare(strict_types=1);

/**
 * PHP yerleşik sunucusu için yönlendirici (yalnızca yerel geliştirme).
 * Kullanım: php -c dev/php-dev.ini -S localhost:8020 router.php
 * cPanel'de bu dosya kullanılmaz; .htaccess aynı davranışı sağlar.
 */
if (PHP_SAPI !== 'cli-server') {
    http_response_code(404);
    exit;
}

$path = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH));

// .htaccess ile kapatılan klasörleri burada da kapat.
if (preg_match('#^/(app|storage|database|docs|dev|\.git)(/|$)#i', $path) || preg_match('#/\.#', $path)) {
    http_response_code(403);
    echo 'Erişim engellendi.';
    return true;
}

// .htaccess'teki FilesMatch ile aynı: hassas uzantılar ve kökteki iç dosyalar sunulmaz.
if (preg_match('#\.(sql|md|ini|log|sqlite|lock|json)$#i', $path) || preg_match('#\.cache\.php$#i', $path)) {
    http_response_code(403);
    echo 'Erişim engellendi.';
    return true;
}

// uploads/ altında PHP çalıştırılmasın.
if (preg_match('#^/uploads/.*\.(php\d?|phtml|phar)$#i', $path)) {
    http_response_code(403);
    return true;
}

$file = __DIR__ . $path;
if ($path !== '/' && is_file($file) && basename($file) !== 'router.php') {
    if (str_starts_with($path, '/uploads/')) {
        // uploads/.htaccess'teki başlıkların yerel karşılığı
        header("Content-Security-Policy: default-src 'none'; img-src 'self'; style-src 'unsafe-inline'; sandbox");
        header('X-Content-Type-Options: nosniff');
    }
    if (preg_match('#\.(css|js|svg|woff2|png|jpe?g|webp|ico|gif)$#i', $file)) {
        header('Cache-Control: public, max-age=31536000, immutable');
    }
    return false; // Statik dosyayı sunucu kendisi versin.
}

require __DIR__ . '/index.php';
