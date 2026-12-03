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
        // X-Forwarded-Proto yalnızca güvenilir bir vekil sunucu arkasında dikkate alınır.
        return Config::get('trust_proxy', false) === true && ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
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
     * İstemci IP'si. trust_proxy kapalıyken yalnız REMOTE_ADDR (başlıklar istemciden gelir, sahtelenebilir).
     * Açıkken (Cloudflare vb. arkasında) önce CF-Connecting-IP, yoksa X-Forwarded-For'un vekilin eklediği son geçerli
     * adresi; istemcinin kendi gönderdiği XFF değerleri listenin başında kalır ve dikkate alınmaz.
     */
    public static function clientIp(): string
    {
        $remote = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
        if (Config::get('trust_proxy', false) !== true) {
            return $remote;
        }
        $cf = trim((string) ($_SERVER['HTTP_CF_CONNECTING_IP'] ?? ''));
        if ($cf !== '' && filter_var($cf, FILTER_VALIDATE_IP)) {
            return $cf;
        }
        $xff = array_reverse(array_map('trim', explode(',', (string) ($_SERVER['HTTP_X_FORWARDED_FOR'] ?? ''))));
        foreach ($xff as $ip) {
            if ($ip !== '' && filter_var($ip, FILTER_VALIDATE_IP)) {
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
