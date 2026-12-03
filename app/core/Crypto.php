<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Oturumda tutulan hassas değerler (ör. GİB token'ı) için simetrik şifreleme.
 * Anahtar = app_key + oturuma özgü rastgele tuz; böylece oturum dosyası tek başına
 * ele geçirilse bile değer çözülemez. Hiçbir değer veritabanına yazılmaz.
 */
final class Crypto
{
    /** app_key yeterince uzun, rastgele ve örnek değerden farklı mı? */
    public static function appKeyValid(string $k): bool
    {
        return strlen($k) >= 32
            && !preg_match('/BURAYA|RASTGELE|DEGISTIR|ornek|example/i', $k)
            && count(array_unique(str_split($k))) >= 12;
    }

    /**
     * Şifreleme anahtarı. $create=false iken tarayıcı yarım anahtarı yoksa null döner
     * (çerez yalnızca yeni şifreleme sırasında üretilir; böylece dışarıdan gelinen bir istekle ezilemez).
     */
    private static function key(bool $create): ?string
    {
        $appKey = (string) Config::get('app_key', '');
        if (!self::appKeyValid($appKey)) {
            throw new \RuntimeException('config.php içindeki app_key en az 32 karakterlik rastgele bir değer olmalıdır (örnek değer kullanılamaz).');
        }
        $has = !empty($_COOKIE['MA_K']) && preg_match('/^[a-f0-9]{64}$/', (string) $_COOKIE['MA_K']);
        if (!$has && !$create) {
            return null;
        }
        if (!$has) {
            // Tarayıcıya özgü yarım anahtar: sunucudaki oturum dosyası tek başına yetmez.
            $half = bin2hex(random_bytes(32));
            setcookie('MA_K', $half, [
                'expires'  => 0,
                'path'     => Request::basePath() . '/',
                'secure'   => Request::isHttps(),
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            $_COOKIE['MA_K'] = $half;
        }
        return hash_hmac('sha256', (string) $_COOKIE['MA_K'], $appKey, true);
    }

    public static function encrypt(string $plain): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $cipher = openssl_encrypt($plain, 'aes-256-gcm', (string) self::key(true), OPENSSL_RAW_DATA, $iv, $tag);
        if ($cipher === false) {
            throw new \RuntimeException('Şifreleme başarısız.');
        }
        return base64_encode($iv . $tag . $cipher);
    }

    public static function decrypt(string $encoded): ?string
    {
        $raw = base64_decode($encoded, true);
        if ($raw === false || strlen($raw) < 29) {
            return null;
        }
        $iv = substr($raw, 0, 12);
        $tag = substr($raw, 12, 16);
        $cipher = substr($raw, 28);
        $key = self::key(false);
        if ($key === null) {
            return null;
        }
        $plain = openssl_decrypt($cipher, 'aes-256-gcm', $key, OPENSSL_RAW_DATA, $iv, $tag);
        return $plain === false ? null : $plain;
    }
}
