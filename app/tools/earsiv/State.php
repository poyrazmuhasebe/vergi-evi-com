<?php
declare(strict_types=1);

namespace App\Tools\Earsiv;

use App\Core\Crypto;
use App\Core\Session;
use App\Core\Settings;

/**
 * e-Arşiv oturum durumu. Yalnızca PHP oturumunda tutulur:
 *   token   → Crypto ile şifreli (anahtarın yarısı tarayıcı çerezinde)
 *   userKey → kullanıcı kodunun HMAC özeti (tarayıcıdaki defter anahtarı için; kodun kendisi saklanmaz)
 *   name    → mükellef unvanı / adı (ekranda göstermek için)
 *   jar     → GİB çerez kabı dosyasının adı (storage/sessions; içerik Crypto ile şifreli, oturum kapanınca silinir)
 * Kullanıcı kodu ve şifre hiçbir yerde saklanmaz.
 */
final class State
{
    private const KEY = 'earsiv';

    public static function isLoggedIn(): bool
    {
        $s = $_SESSION[self::KEY] ?? null;
        if (!is_array($s) || empty($s['token'])) {
            return false;
        }
        $idle = max(5, (int) Settings::get('earsiv_idle_minutes', '20')) * 60;
        if (time() - (int) ($s['last'] ?? 0) > $idle) {
            self::logout(true);
            Session::flash('earsiv_msg', ['type' => 'warning', 'text' => 'İşlem yapılmadığı için GİB oturumunuz güvenlik amacıyla kapatıldı. Lütfen tekrar giriş yapın.']);
            return false;
        }
        // Tarayıcıdaki yarım anahtar çerezi yoksa/değiştiyse token çözülemez: oturumu kapat.
        if (Crypto::decrypt((string) $s['token']) === null) {
            self::logout(false);
            Session::flash('earsiv_msg', ['type' => 'warning', 'text' => 'GİB oturumunuz doğrulanamadı. Lütfen tekrar giriş yapın.']);
            return false;
        }
        return true;
    }

    public static function token(): ?string
    {
        $s = $_SESSION[self::KEY] ?? null;
        if (!is_array($s) || empty($s['token'])) {
            return null;
        }
        $_SESSION[self::KEY]['last'] = time();
        return Crypto::decrypt((string) $s['token']);
    }

    public static function start(string $token, string $userCode, string $name, bool $mock, bool $test): void
    {
        Session::regenerate();
        $jar = $_SESSION[self::KEY]['jar'] ?? null;
        $_SESSION[self::KEY] = [
            'token' => Crypto::encrypt($token),
            // Tarayıcıdaki defter anahtarı: kullanıcı kodunun kendisi değil, ayrı amaçlı anahtarla HMAC özeti.
            'userKey' => hash_hmac('sha256', 'defter|' . $userCode, hash('sha256', 'earsiv-defter|' . \App\Core\Config::get('app_key', ''))),
            'name' => $name,
            'last' => time(),
            'mock' => $mock,
            'test' => $test,
            'jar' => $jar,
            'nonces' => [],
        ];
    }

    public static function get(string $k, mixed $default = null): mixed
    {
        return $_SESSION[self::KEY][$k] ?? $default;
    }

    public static function set(string $k, mixed $v): void
    {
        $_SESSION[self::KEY][$k] = $v;
    }

    /**
     * Oturuma özgü GİB çerez kabı (web'den erişilemeyen storage/ altında). İçeriği GibClient tarafından
     * Crypto ile şifrelenerek yazılır/okunur; burada yalnızca boş dosya (0600) hazırlanır.
     */
    public static function cookieJar(): string
    {
        $jar = $_SESSION[self::KEY]['jar'] ?? null;
        if (!is_string($jar) || !preg_match('/^gib_[a-f0-9]{32}\.txt$/', $jar)) {
            $jar = 'gib_' . bin2hex(random_bytes(16)) . '.txt';
            $_SESSION[self::KEY]['jar'] = $jar;
        }
        $path = STORAGE_PATH . '/sessions/' . $jar;
        if (!is_file($path)) {
            // Paylaşımlı sunucuda diğer hesaplar okuyamasın: yalnızca sahibine açık.
            $old = umask(0077);
            @touch($path);
            umask($old);
            @chmod($path, 0600);
        }
        return $path;
    }

    /** Mükerrer gönderim engeli: aynı form anahtarı ikinci kez kabul edilmez. */
    public static function useNonce(string $nonce): bool
    {
        if (!preg_match('/^[a-z0-9]{8,64}$/i', $nonce)) {
            return false;
        }
        $used = (array) ($_SESSION[self::KEY]['nonces'] ?? []);
        if (in_array($nonce, $used, true)) {
            return false;
        }
        $used[] = $nonce;
        $_SESSION[self::KEY]['nonces'] = array_slice($used, -50);
        return true;
    }

    /** Basit hız sınırı: oturum başına dakikada en fazla 40 GİB isteği. */
    public static function throttle(): bool
    {
        $now = time();
        $hits = array_filter((array) ($_SESSION[self::KEY . '_rl'] ?? []), static fn ($t) => $t > $now - 60);
        if (count($hits) >= 40) {
            return false;
        }
        $hits[] = $now;
        $_SESSION[self::KEY . '_rl'] = array_values($hits);
        return true;
    }

    public static function logout(bool $callGib = true): void
    {
        $s = $_SESSION[self::KEY] ?? null;
        if ($callGib && is_array($s) && !empty($s['token']) && empty($s['mock'])) {
            $token = Crypto::decrypt((string) $s['token']);
            if ($token) {
                (new GibClient(!empty($s['test']) ? GibClient::HOST_TEST : GibClient::HOST_PROD, self::cookieJar()))->logout($token);
            }
        }
        if (is_array($s) && !empty($s['jar']) && preg_match('/^gib_[a-f0-9]{32}\.txt$/', (string) $s['jar'])) {
            @unlink(STORAGE_PATH . '/sessions/' . $s['jar']);
        }
        unset($_SESSION[self::KEY], $_SESSION['earsiv_mock_db']);
        Session::regenerate();
    }
}
