<?php
declare(strict_types=1);

namespace App\Core;

final class Request
{
    private string $method;
    private string $path;

    public function __construct()
    {
        $this->method = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        $uri = rawurldecode(explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0]);
        $base = self::basePath();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        $uri = '/' . trim($uri, '/');
        $this->path = $uri === '/index.php' ? '/' : $uri;
    }

    /**
     * Uygulamanın alt klasörde kurulu olduğu durumda URL ön eki (ör. "/site").
     * Kök kurulumda boş string döner.
     */
    public static function basePath(): string
    {
        static $base = null;
        if ($base !== null) {
            return $base;
        }
        $configured = (string) Config::get('base_url', '');
        if ($configured !== '') {
            $base = rtrim((string) parse_url($configured, PHP_URL_PATH), '/');
            return $base;
        }
        if (PHP_SAPI === 'cli-server' || PHP_SAPI === 'cli') {
            return $base = '';
        }
        $script = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? '/'));
        $base = rtrim($script, '/');
        return $base;
    }

    public static function baseUrl(): string
    {
        $configured = (string) Config::get('base_url', '');
        if ($configured !== '') {
            return rtrim($configured, '/');
        }
        $https = self::isHttps();
        $host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? 'localhost'));
        $host = preg_replace('/[^a-z0-9.\-:\[\]]/', '', $host) ?: 'localhost';
        // Host başlığı istemciden gelir: izinli liste tanımlıysa yalnızca listedekiler kabul edilir,
        // aksi halde listenin ilki kullanılır (sitemap/canonical/yönlendirme zehirlenmesine karşı).
        $allowed = array_map('strtolower', (array) Config::get('allowed_hosts', []));
        if ($allowed !== [] && !in_array($host, $allowed, true)) {
            $host = $allowed[0];
        }
        return ($https ? 'https' : 'http') . '://' . $host . self::basePath();
    }

    /** Adresler güvenilir yapılandırmadan mı üretiliyor? (önbelleklenebilir yanıtlar için) */
    public static function hostTrusted(): bool
    {
        return (string) Config::get('base_url', '') !== '' || (array) Config::get('allowed_hosts', []) !== [];
    }

    public static function isHttps(): bool
    {
        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            return true;
        }
        if ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443) {
            return true;
        }
        // X-Forwarded-Proto yalnızca güvenilir bir vekil sunucudan (REMOTE_ADDR trusted_proxies listesinde) gelirse dikkate alınır.
        return self::fromTrustedProxy() && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
    }

    public function method(): string
    {
        return $this->method;
    }

    public function path(): string
    {
        return $this->path;
    }

    public function isPost(): bool
    {
        return $this->method === 'POST';
    }

    public function isAjax(): bool
    {
        return ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'fetch'
            || str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    }

    public function input(string $key, mixed $default = null): mixed
    {
        return $_POST[$key] ?? $_GET[$key] ?? $default;
    }

    public function str(string $key, string $default = ''): string
    {
        $v = $this->input($key, $default);
        return is_string($v) ? trim($v) : $default;
    }

    public function int(string $key, int $default = 0): int
    {
        $v = $this->input($key, $default);
        return is_numeric($v) ? (int) $v : $default;
    }

    public function query(string $key, mixed $default = null): mixed
    {
        return $_GET[$key] ?? $default;
    }

    public function all(): array
    {
        return $_POST;
    }

    /** JSON gövdeli istekler (fetch API) için. */
    public function json(): array
    {
        static $data = null;
        if ($data === null) {
            $raw = file_get_contents('php://input') ?: '';
            $decoded = json_decode($raw, true);
            $data = is_array($decoded) ? $decoded : [];
        }
        return $data;
    }

    public function file(string $key): ?array
    {
        $f = $_FILES[$key] ?? null;
        return is_array($f) && ($f['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE ? $f : null;
    }

    public function ip(): string
    {
        return self::clientIp();
    }

    /**
     * Cloudflare'in resmî IP aralıkları — trust_proxy açık ve trusted_proxies boş/tanımsızken varsayılan güvenilir vekil listesi.
     * Kaynak: https://www.cloudflare.com/ips-v4 ve https://www.cloudflare.com/ips-v6 (2026-12-03'te alındı). Cloudflare listeyi
     * nadiren değiştirir; değişirse config.php'de trusted_proxies ile güncel liste verilebilir.
     */
    public const CLOUDFLARE_PROXIES = [
        '173.245.48.0/20', '103.21.244.0/22', '103.22.200.0/22', '103.31.4.0/22', '141.101.64.0/18', '108.162.192.0/18',
        '190.93.240.0/20', '188.114.96.0/20', '197.234.240.0/22', '198.41.128.0/17', '162.158.0.0/15', '104.16.0.0/13',
        '104.24.0.0/14', '172.64.0.0/13', '131.0.72.0/22',
        '2400:cb00::/32', '2606:4700::/32', '2803:f800::/32', '2405:b500::/32', '2405:8100::/32', '2a06:98c0::/29', '2c0f:f248::/32',
    ];

    /**
     * Güvenilir vekil listesi (CIDR ya da tek adres). trust_proxy kapalıysa boş. config trusted_proxies tanımsız/boşsa
     * Cloudflare aralıkları (geriye uyumluluk: eski "Site Cloudflare arkasında" kurulumları).
     * @return list<string>
     */
    public static function trustedProxies(): array
    {
        if (Config::get('trust_proxy', false) !== true) {
            return [];
        }
        $list = Config::get('trusted_proxies', null);
        $list = is_array($list) ? array_values(array_filter(array_map(static fn ($c) => trim((string) $c), $list), static fn (string $c) => $c !== '')) : [];
        return $list !== [] ? $list : self::CLOUDFLARE_PROXIES;
    }

    /** Adres CIDR (ör. 10.0.0.0/8, 2001:db8::/32) ya da tek adres listesindeki bir girdiyle eşleşiyor mu? IPv4/IPv6 karışmaz. */
    public static function ipInList(string $ip, array $cidrs): bool
    {
        $bin = @inet_pton($ip);
        if ($bin === false) {
            return false;
        }
        foreach ($cidrs as $cidr) {
            [$net, $bits] = array_pad(explode('/', (string) $cidr, 2), 2, null);
            $netBin = @inet_pton(trim((string) $net));
            if ($netBin === false || strlen($netBin) !== strlen($bin)) {
                continue;
            }
            $max = strlen($bin) * 8;
            $bits = $bits === null ? $max : (ctype_digit(trim($bits)) ? (int) $bits : -1);
            if ($bits < 0 || $bits > $max) {
                continue;
            }
            $full = intdiv($bits, 8);
            if (substr($bin, 0, $full) !== substr($netBin, 0, $full)) {
                continue;
            }
            $rest = $bits % 8;
            if ($rest === 0) {
                return true;
            }
            $mask = (0xFF << (8 - $rest)) & 0xFF;
            if ((ord($bin[$full]) & $mask) === (ord($netBin[$full]) & $mask)) {
                return true;
            }
        }
        return false;
    }

    /** İstek güvenilir bir vekilden mi geldi (trust_proxy açık ve REMOTE_ADDR trusted_proxies listesinde)? */
    public static function fromTrustedProxy(): bool
    {
        $list = self::trustedProxies();
        return $list !== [] && self::ipInList((string) ($_SERVER['REMOTE_ADDR'] ?? ''), $list);
    }

    /**
     * İstemci IP'si. Başlıklar (CF-Connecting-IP, X-Forwarded-For) istemciden de gelebilir, sahtelenebilir: yalnız trust_proxy açık VE
     * REMOTE_ADDR güvenilir vekil listesinde (trusted_proxies; boşsa Cloudflare aralıkları) ise okunur. Öyleyse önce CF-Connecting-IP,
     * yoksa X-Forwarded-For sağdan sola: güvenilir vekil adresleri atlanır, ilk güvenilmeyen geçerli adres istemcidir (istemcinin kendi
     * yazdığı değerler listenin başında kalır). Diğer her durumda REMOTE_ADDR.
     */
    public static function clientIp(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        if (!self::fromTrustedProxy()) {
            return $remote;
        }
        $cf = trim((string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
        if ($cf !== '' && filter_var($cf, FILTER_VALIDATE_IP)) {
            return $cf;
        }
        $list = self::trustedProxies();
        $xff = array_reverse(array_map('trim', explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))));
        foreach ($xff as $ip) {
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
                if (self::ipInList($ip, $list)) {
                    continue; // zincirdeki başka bir güvenilir vekil
                }
                return $ip;
            }
        }
        return $remote;
    }

    public function userAgent(): string
    {
        return substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255);
    }
}
