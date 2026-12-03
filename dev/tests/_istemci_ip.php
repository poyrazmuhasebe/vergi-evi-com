<?php
declare(strict_types=1);

/**
 * Request::clientIp (yönetici giriş kilidi, hız sınırları, denetim kaydı): trust_proxy kapalıyken yalnız REMOTE_ADDR;
 * açıkken CF-Connecting-IP, yoksa X-Forwarded-For'un vekilin eklediği son geçerli adresi.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Config;
use App\Core\Request;

$prop = new ReflectionProperty(Config::class, 'items');
$keepItems = $prop->getValue();
$keepServer = $_SERVER;
$with = static function (bool $trust, array $server) use ($prop, $keepItems): string {
    $prop->setValue(null, ['trust_proxy' => $trust] + $keepItems);
    foreach (['REMOTE_ADDR', 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR'] as $k) {
        unset($_SERVER[$k]);
    }
    $_SERVER = $server + $_SERVER;
    return Request::clientIp();
};
try {
    $eq('ip: vekil güvenilmez → REMOTE_ADDR', $with(false, ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4', 'HTTP_X_FORWARDED_FOR' => '5.6.7.8']), '10.0.0.1');
    $eq('ip: CF-Connecting-IP', $with(true, ['REMOTE_ADDR' => '172.64.0.1', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4', 'HTTP_X_FORWARDED_FOR' => '9.9.9.9, 1.2.3.4']), '1.2.3.4');
    $eq('ip: CF IPv6', $with(true, ['REMOTE_ADDR' => '172.64.0.1', 'HTTP_CF_CONNECTING_IP' => '2001:db8::1']), '2001:db8::1');
    $eq('ip: XFF vekilin eklediği son adres', $with(true, ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '6.6.6.6, 5.6.7.8']), '5.6.7.8');
    $eq('ip: geçersiz başlıklar → REMOTE_ADDR', $with(true, ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_CF_CONNECTING_IP' => 'yok', 'HTTP_X_FORWARDED_FOR' => 'x, ,']), '10.0.0.1');
} finally {
    $prop->setValue(null, $keepItems);
    $_SERVER = $keepServer;
}
