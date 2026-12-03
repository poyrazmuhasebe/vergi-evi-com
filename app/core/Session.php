<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Güvenli PHP oturumu: httponly, HTTPS'te secure, katı mod, boşta kalma zaman aşımı ve oturum dosyalarının proje içinde
 * tutulması.
 *
 * İki ayrı oturum çerezi (aynı ad, farklı yol — App.php'deki "çerez var mı" denetimi değişmeden çalışır):
 *  - Ön yüz: Path=<kök>/, SameSite=Lax (dış bağlantıyla gelen ziyaretçinin e-Arşiv/talep formu oturumu korunur).
 *  - Yönetim paneli: Path=<kök>/<admin_path>, SameSite=Strict — yönetim oturum kimliği başka siteden başlatılan hiçbir
 *    istekte (bağlantı tıklaması dahil) gönderilmez. Tarayıcı /yonetim isteğinde iki çerezi de gönderir; daha uzun yollu
 *    (yönetim) çerez önce gelir ve PHP ilkini alır. Yönetim çerezi yokken ön yüz oturumu gelirse ('_kapsam' = 'site')
 *    o oturuma dokunulmadan yeni bir yönetim oturumu açılır; böylece iki oturum birbirine karışmaz.
 */
final class Session
{
    /** @var array<int, callable> Oturum süre aşımıyla sonlanırken çağrılır. */
    private static array $onExpire = [];

    public static function onExpire(callable $fn): void
    {
        self::$onExpire[] = $fn;
    }

    /** Geçerli istek yönetim paneline mi? (Oturum çerezinin yolu ve SameSite değeri buna göre seçilir.) */
    public static function isAdminRequest(): bool
    {
        if (PHP_SAPI === 'cli' && !isset($_SERVER['REQUEST_URI'])) {
            return false;
        }
        $uri = rawurldecode(explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0]);
        $base = Request::basePath();
        if ($base !== '' && str_starts_with($uri, $base)) {
            $uri = substr($uri, strlen($base));
        }
        // Yetki::altYol büyük/küçük harf ve // farkını yok sayar (Router ile aynı eşleme): /YONETIM/… de yönetim oturumudur.
        return Yetki::altYol($uri) !== null;
    }

    /** Yönetim oturum çerezinin yolu (ör. "/yonetim" ya da alt klasörde "/site/yonetim"). */
    public static function adminCookiePath(): string
    {
        return Request::basePath() . '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }
        $dir = STORAGE_PATH . '/sessions';
        if (is_dir($dir) && is_writable($dir)) {
            session_save_path($dir);
        }
        ini_set('session.use_strict_mode', '1');
        ini_set('session.use_only_cookies', '1');
        ini_set('session.sid_length', '48');
        ini_set('session.sid_bits_per_character', '6');
        ini_set('session.gc_maxlifetime', (string) max(1800, (int) Config::get('session.idle_timeout', 1800)));

        $admin = self::isAdminRequest();
        session_name((string) Config::get('session.name', 'MA_OTURUM'));
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => $admin ? self::adminCookiePath() : Request::basePath() . '/',
            'secure'   => Request::isHttps(),
            'httponly' => true,
            'samesite' => $admin ? 'Strict' : 'Lax',
        ]);
        session_start();
        if ($admin) {
            if (($_SESSION['_kapsam'] ?? '') === 'site') {
                // Ön yüz oturumu geldi (yönetim çerezi yok): ona dokunmadan ayrı bir yönetim oturumu aç.
                session_write_close();
                $_SESSION = [];
                session_id(session_create_id() ?: bin2hex(random_bytes(24)));
                session_start();
            }
            $_SESSION['_kapsam'] = 'yonetim';
        } elseif (!isset($_SESSION['_kapsam'])) {
            $_SESSION['_kapsam'] = 'site';
        }

        $timeout = (int) Config::get('session.idle_timeout', 1800);
        $last = (int) ($_SESSION['_last'] ?? 0);
        if ($last > 0 && time() - $last > $timeout) {
            // Araçların oturuma bağlı dış kaynaklarını kapat (ör. GİB oturumu ve çerez kabı).
            foreach (self::$onExpire as $fn) {
                try {
                    $fn();
                } catch (\Throwable $e) {
                    Logger::error('Oturum sonu temizliği başarısız: ' . get_class($e));
                }
            }
            self::destroy();
            session_start();
            $_SESSION['_expired'] = true;
        }
        $_SESSION['_last'] = time();
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        return $_SESSION[$key] ?? $default;
    }

    public static function set(string $key, mixed $value): void
    {
        self::start();
        $_SESSION[$key] = $value;
    }

    public static function forget(string $key): void
    {
        unset($_SESSION[$key]);
    }

    public static function regenerate(): void
    {
        session_regenerate_id(true);
    }

    public static function destroy(): void
    {
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $p = session_get_cookie_params();
            setcookie(session_name(), '', [
                'expires'  => time() - 42000,
                'path'     => $p['path'],
                'secure'   => $p['secure'],
                'httponly' => $p['httponly'],
                'samesite' => $p['samesite'] ?? 'Lax',
            ]);
        }
        session_destroy();
    }

    public static function flash(string $key, mixed $value): void
    {
        self::start();
        $_SESSION['_flash'][$key] = $value;
    }

    public static function pullFlash(string $key, mixed $default = null): mixed
    {
        $v = $_SESSION['_flash'][$key] ?? $default;
        unset($_SESSION['_flash'][$key]);
        return $v;
    }
}
