<?php
declare(strict_types=1);

/**
 * Request::clientIp (yönetici giriş kilidi, hız sınırları, denetim kaydı): trust_proxy kapalıyken yalnız REMOTE_ADDR;
 * açıkken başlıklar (CF-Connecting-IP, yoksa X-Forwarded-For'un güvenilir vekiller atlanarak sağdan ilk adresi) YALNIZ REMOTE_ADDR
 * güvenilir vekil listesindeyse (trusted_proxies; tanımsız/boşsa Cloudflare aralıkları) okunur — güvenlik denetimi O2.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Config;
use App\Core\Request;

$prop = new ReflectionProperty(Config::class, 'items');
$keepItems = $prop->getValue();
$keepServer = $_SERVER;
$with = static function (bool $trust, array $server, ?array $proxies = null) use ($prop, $keepItems): string {
    $items = ['trust_proxy' => $trust] + $keepItems;
    unset($items['trusted_proxies']);
    if ($proxies !== null) {
        $items['trusted_proxies'] = $proxies;
    }
    $prop->setValue(null, $items);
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
    $eq('ip: XFF vekilin eklediği son adres (vekil listede)', $with(true, ['REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '6.6.6.6, 5.6.7.8'], ['10.0.0.0/8']), '5.6.7.8');
    $eq('ip: geçersiz başlıklar → REMOTE_ADDR', $with(true, ['REMOTE_ADDR' => '172.64.0.1', 'HTTP_CF_CONNECTING_IP' => 'yok', 'HTTP_X_FORWARDED_FOR' => 'x, ,']), '172.64.0.1');

    // --- O2: başlıklar yalnız güvenilir vekilden gelirse ---
    $eq('O2: trust_proxy açık, trusted_proxies yok, REMOTE_ADDR Cloudflare dışı → başlıklar yok sayılır (CF ve XFF)', [
        $with(true, ['REMOTE_ADDR' => '203.0.113.9', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4']),
        $with(true, ['REMOTE_ADDR' => '203.0.113.9', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4']),
        $with(true, ['REMOTE_ADDR' => '2001:db8::5', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4']),
    ], ['203.0.113.9', '203.0.113.9', '2001:db8::5']);
    $eq('O2: varsayılan Cloudflare aralıkları (IPv4 ve IPv6 kenarları)', [
        $with(true, ['REMOTE_ADDR' => '173.245.63.255', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4']),
        $with(true, ['REMOTE_ADDR' => '173.245.64.0', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4']),
        $with(true, ['REMOTE_ADDR' => '2606:4700:10::6816:1', 'HTTP_CF_CONNECTING_IP' => '2001:db8::1']),
        $with(true, ['REMOTE_ADDR' => '2a06:98c7:ffff::1', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4']),
        $with(true, ['REMOTE_ADDR' => '2a06:98c8::1', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4']),
    ], ['1.2.3.4', '173.245.64.0', '2001:db8::1', '1.2.3.4', '2a06:98c8::1']);
    $eq('O2: boş trusted_proxies listesi de Cloudflare varsayılanı', $with(true, ['REMOTE_ADDR' => '104.16.0.1', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4'], []), '1.2.3.4');
    $eq('O2: trusted_proxies tanımlıysa yalnız o liste (Cloudflare adresi artık güvenilmez)', [
        $with(true, ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '198.51.100.7'], ['127.0.0.1', '::1']),
        $with(true, ['REMOTE_ADDR' => '::1', 'HTTP_X_FORWARDED_FOR' => '2001:db8:1::7'], ['127.0.0.1', '::1']),
        $with(true, ['REMOTE_ADDR' => '172.64.0.1', 'HTTP_CF_CONNECTING_IP' => '1.2.3.4'], ['127.0.0.1']),
    ], ['198.51.100.7', '2001:db8:1::7', '172.64.0.1']);
    $eq('O2: XFF zincirinde güvenilir vekiller atlanır, istemcinin yazdığı baştaki değer alınmaz', [
        $with(true, ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '9.9.9.9, 198.51.100.7, 10.1.2.3'], ['127.0.0.1', '10.0.0.0/8']),
        $with(true, ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '10.1.2.3'], ['127.0.0.1', '10.0.0.0/8']),
    ], ['198.51.100.7', '127.0.0.1']);
    $eq('O2: trust_proxy kapalıyken trusted_proxies etkisiz (davranış aynen)', $with(false, ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4'], ['127.0.0.1']), '127.0.0.1');
    $eq('O2: ipInList CIDR eşleşmesi (sınırlar, /0, tek adres, aile karışmaz, geçersiz girdi)', [
        Request::ipInList('192.168.1.255', ['192.168.1.0/24']), Request::ipInList('192.168.2.0', ['192.168.1.0/24']),
        Request::ipInList('8.8.8.8', ['0.0.0.0/0']), Request::ipInList('8.8.8.8', ['8.8.8.8']), Request::ipInList('8.8.8.9', ['8.8.8.8']),
        Request::ipInList('::ffff:8.8.8.8', ['8.8.8.8/32']), Request::ipInList('2001:db8::1', ['2001:db8::/33']), Request::ipInList('2001:db8:8000::1', ['2001:db8::/33']),
        Request::ipInList('yok', ['0.0.0.0/0']), Request::ipInList('1.2.3.4', ['1.2.3.0/33', 'bozuk/8', '1.2.3.0/x']),
    ], [true, false, true, true, false, false, true, false, false, false]);
    // X-Forwarded-Proto da yalnız güvenilir vekilden
    $https = static function (bool $trust, string $remote, ?array $proxies = null) use ($with): bool {
        $with($trust, ['REMOTE_ADDR' => $remote, 'HTTP_X_FORWARDED_PROTO' => 'https', 'HTTPS' => '', 'SERVER_PORT' => 80], $proxies);
        return Request::isHttps();
    };
    $eq('O2: X-Forwarded-Proto yalnız güvenilir vekilden', [$https(true, '172.64.0.1'), $https(true, '203.0.113.9'), $https(false, '172.64.0.1'), $https(true, '127.0.0.1', ['127.0.0.1'])],
        [true, false, false, true]);
    // Health uyarısı
    $with(true, ['REMOTE_ADDR' => '203.0.113.9']);
    $hUy = static fn (): bool => (bool) array_filter(App\Core\Health::checks(), static fn (array $c) => str_contains($c['message'], 'trust_proxy açık ama'));
    $h1 = $hUy();
    $with(true, ['REMOTE_ADDR' => '172.64.0.1']);
    $h2 = $hUy();
    $with(false, ['REMOTE_ADDR' => '203.0.113.9']);
    $h3 = $hUy();
    $eq('O2: Health uyarısı yalnız trust_proxy açık ve REMOTE_ADDR listede değilken', [$h1, $h2, $h3], [true, false, false]);
    // Kurulum sihirbazının ürettiği config ve örnek config
    $cfgSample = (array) (include ROOT_PATH . '/app/config/config.sample.php');
    $eq('O2: config.sample.php trusted_proxies (boş = Cloudflare) içerir', [array_key_exists('trusted_proxies', $cfgSample), $cfgSample['trusted_proxies'] ?? null], [true, []]);
} finally {
    $prop->setValue(null, $keepItems);
    $_SERVER = $keepServer;
}
