<?php
declare(strict_types=1);

namespace App\Core;

/**
 * İki adımlı doğrulama: TOTP (RFC 6238; HMAC-SHA1, 30 sn, 6 hane — Google Authenticator, Microsoft Authenticator,
 * Aegis, 2FAS, 1Password vb. ile uyumlu), saf PHP (hash_hmac). Harici kütüphane yoktur.
 *
 * - Sır: 20 rastgele bayt, Base32 (RFC 4648, dolgusuz). Veritabanında app_key'den türetilen anahtarla şifreli saklanır
 *   (sodium_crypto_secretbox; sodium yoksa AES-256-GCM). App\Core\Crypto tarayıcıya özgü yarım anahtar kullandığı için
 *   (yalnız oturum verisi içindir) veritabanı sırrına uygun değildir; bu yüzden ayrı, sunucu tarafı bir anahtar türetilir.
 * - Doğrulama ±1 adım (±30 sn saat kayması) kabul eder; aynı ya da daha eski adımın kodu ikinci kez kabul edilmez
 *   (admins.totp_last_step — tekrar oynatma koruması).
 * - Kurtarma kodları: 10 adet, tek kullanımlık; yalnız HMAC-SHA256(app_key) özetleri saklanır.
 */
final class Totp
{
    public const PERIOD = 30;
    public const DIGITS = 6;
    public const RECOVERY_COUNT = 10;
    private const B32 = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    /** Kurtarma kodu alfabesi: karıştırılabilir karakterler (0/o, 1/l/i) yok */
    private const RC_ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    public static function newSecret(): string
    {
        return self::base32Encode(random_bytes(20));
    }

    public static function base32Encode(string $bin): string
    {
        $bits = '';
        foreach (str_split($bin) as $c) {
            $bits .= str_pad(decbin(ord($c)), 8, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 5) as $chunk) {
            $out .= self::B32[bindec(str_pad($chunk, 5, '0', STR_PAD_RIGHT))];
        }
        return $out;
    }

    public static function base32Decode(string $b32): ?string
    {
        $b32 = strtoupper(preg_replace('/[\s=-]+/', '', $b32) ?? '');
        if ($b32 === '' || strspn($b32, self::B32) !== strlen($b32)) {
            return null;
        }
        $bits = '';
        foreach (str_split($b32) as $c) {
            $bits .= str_pad(decbin(strpos(self::B32, $c)), 5, '0', STR_PAD_LEFT);
        }
        $out = '';
        foreach (str_split($bits, 8) as $byte) {
            if (strlen($byte) === 8) {
                $out .= chr(bindec($byte));
            }
        }
        return $out;
    }

    /** RFC 4226/6238 kodu: $key ham anahtar (Base32 çözülmüş), $step zaman adımı. */
    public static function hotp(string $key, int $step, int $digits = self::DIGITS, string $algo = 'sha1'): string
    {
        $msg = pack('N2', ($step >> 32) & 0xFFFFFFFF, $step & 0xFFFFFFFF);
        $h = hash_hmac($algo, $msg, $key, true);
        $o = ord($h[strlen($h) - 1]) & 0x0F;
        $bin = ((ord($h[$o]) & 0x7F) << 24) | (ord($h[$o + 1]) << 16) | (ord($h[$o + 2]) << 8) | ord($h[$o + 3]);
        return str_pad((string) ($bin % (10 ** $digits)), $digits, '0', STR_PAD_LEFT);
    }

    public static function step(?int $time = null): int
    {
        return intdiv($time ?? time(), self::PERIOD);
    }

    public static function code(string $secretB32, ?int $time = null): string
    {
        return self::hotp((string) self::base32Decode($secretB32), self::step($time));
    }

    /**
     * Kodu doğrular; başarılıysa eşleşen adımı döndürür, değilse null. $lastStep: daha önce kabul edilmiş son adım
     * (bu ve önceki adımlar reddedilir).
     */
    public static function verify(string $secretB32, string $code, ?int $lastStep = null, ?int $time = null, int $window = 1): ?int
    {
        $code = preg_replace('/\s+/', '', $code) ?? '';
        if (!preg_match('/^\d{' . self::DIGITS . '}$/', $code)) {
            return null;
        }
        $key = self::base32Decode($secretB32);
        if ($key === null) {
            return null;
        }
        $now = self::step($time);
        $found = null;
        for ($i = -$window; $i <= $window; $i++) {
            $s = $now + $i;
            if (hash_equals(self::hotp($key, $s), $code) && ($lastStep === null || $s > $lastStep)) {
                $found = $s;
            }
        }
        return $found;
    }

    /** Doğrulayıcı uygulamaların okuduğu adres (QR kod içeriği). */
    public static function uri(string $secretB32, string $account, string $issuer): string
    {
        $label = rawurlencode($issuer) . ':' . rawurlencode($account);
        return 'otpauth://totp/' . $label . '?secret=' . $secretB32 . '&issuer=' . rawurlencode($issuer)
            . '&algorithm=SHA1&digits=' . self::DIGITS . '&period=' . self::PERIOD;
    }

    /** Elle girmek için 4'lü gruplanmış anahtar */
    public static function grouped(string $secretB32): string
    {
        return trim(chunk_split($secretB32, 4, ' '));
    }

    // ---------- Sırrın şifrelenmesi (veritabanı) ----------

    private static function key(): string
    {
        $appKey = (string) Config::get('app_key', '');
        if (!Crypto::appKeyValid($appKey)) {
            throw new \RuntimeException('config.php içindeki app_key geçerli değil; iki adımlı doğrulama sırrı şifrelenemez.');
        }
        return hash_hmac('sha256', 'vergievi-totp-sirri-v1', $appKey, true);
    }

    public static function encryptSecret(string $secretB32): string
    {
        if (function_exists('sodium_crypto_secretbox')) {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return 's1:' . base64_encode($nonce . sodium_crypto_secretbox($secretB32, $nonce, self::key()));
        }
        $iv = random_bytes(12);
        $tag = '';
        $c = openssl_encrypt($secretB32, 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($c === false) {
            throw new \RuntimeException('Şifreleme başarısız.');
        }
        return 'g1:' . base64_encode($iv . $tag . $c);
    }

    public static function decryptSecret(?string $stored): ?string
    {
        if ($stored === null || strlen($stored) < 4) {
            return null;
        }
        $raw = base64_decode(substr($stored, 3), true);
        if ($raw === false) {
            return null;
        }
        if (str_starts_with($stored, 's1:') && function_exists('sodium_crypto_secretbox_open')) {
            $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
            if (strlen($raw) <= $n) {
                return null;
            }
            $p = sodium_crypto_secretbox_open(substr($raw, $n), substr($raw, 0, $n), self::key());
            return $p === false ? null : $p;
        }
        if (str_starts_with($stored, 'g1:') && strlen($raw) > 28) {
            $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
            return $p === false ? null : $p;
        }
        return null;
    }

    // ---------- Kurtarma kodları ----------

    /** @return string[] 10 adet "xxxxx-xxxxx" biçiminde kod (yalnız bir kez gösterilir) */
    public static function newRecoveryCodes(int $n = self::RECOVERY_COUNT): array
    {
        $out = [];
        $max = strlen(self::RC_ALPHABET) - 1;
        while (count($out) < $n) {
            $c = '';
            for ($i = 0; $i < 10; $i++) {
                $c .= self::RC_ALPHABET[random_int(0, $max)];
            }
            $out[substr($c, 0, 5) . '-' . substr($c, 5)] = true;
        }
        return array_keys($out);
    }

    public static function normalizeRecovery(string $code): string
    {
        return strtolower(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    public static function recoveryHash(string $code): string
    {
        return hash_hmac('sha256', 'kurtarma:' . self::normalizeRecovery($code), (string) Config::get('app_key', ''));
    }

    /** Yöneticinin kurtarma kodlarını yeniler (eskiler silinir). @return string[] düz kodlar */
    public static function regenerateRecovery(Database $db, int $adminId): array
    {
        $codes = self::newRecoveryCodes();
        $db->transaction(static function () use ($db, $adminId, $codes): void {
            $db->query('DELETE FROM admin_recovery_codes WHERE admin_id = ?', [$adminId]);
            foreach ($codes as $c) {
                $db->insert('admin_recovery_codes', ['admin_id' => $adminId, 'code_hash' => self::recoveryHash($c), 'used_at' => null, 'created_at' => Database::now()]);
            }
        });
        return $codes;
    }

    /** Kurtarma kodunu kullanır: geçerli ve kullanılmamışsa işaretler ve true döner (tek kullanım). */
    public static function useRecovery(Database $db, int $adminId, string $code): bool
    {
        $norm = self::normalizeRecovery($code);
        if (strlen($norm) !== 10) {
            return false;
        }
        $id = $db->value('SELECT id FROM admin_recovery_codes WHERE admin_id = ? AND code_hash = ? AND used_at IS NULL', [$adminId, self::recoveryHash($norm)]);
        if (!$id) {
            return false;
        }
        // Yarış durumunda yalnız bir istek kazanır.
        return $db->query('UPDATE admin_recovery_codes SET used_at = ? WHERE id = ? AND used_at IS NULL', [Database::now(), (int) $id])->rowCount() === 1;
    }

    public static function recoveryLeft(Database $db, int $adminId): int
    {
        return (int) $db->value('SELECT COUNT(*) FROM admin_recovery_codes WHERE admin_id = ? AND used_at IS NULL', [$adminId]);
    }
}
