<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Config;
use App\Core\Crypto;
use App\Core\Database;
use App\Core\Settings;

/**
 * Otomatik güncellemenin gizli ayarları (şimdilik: evds_api_anahtari — TCMB EVDS API anahtarı).
 * Mevcut kalıp: yönetici iki adımlı doğrulama sırrı (App\Core\Totp::encryptSecret) — app_key'den türetilen anahtarla
 * sodium_crypto_secretbox ('s1:') ya da AES-256-GCM ('g1:'); veritabanında (settings) YALNIZ şifreli değer durur, bu yüzden yedekte,
 * settings önbelleğinde ve database.sql'de açık değer yoktur. Ayar satırının etiketi boştur → Site Ayarları'nda görünmez; anahtar adı
 * SettingsController::isSensitive kalıbına uyar (işlem kaydında maskelenir). Değer hiçbir sayfada, yanıtta, günlükte ya da işlem kaydında
 * açık yazılmaz; panel yalnız "kayıtlı / kayıtlı değil" görür. Cron da okuyabilsin diye oturuma bağlı App\Core\Crypto KULLANILMAZ.
 */
final class GizliAyar
{
    public const EVDS = 'evds_api_anahtari';
    private const BAGLAM = 'vergievi-og-gizli-ayar-v1';

    /** Çözülmüş EVDS anahtarı; yoksa ya da çözülemiyorsa ''. Kaynaklar bunu Istemci başlığıyla gönderir (başlıklar hata mesajına yazılmaz). */
    public static function evdsAnahtari(): string
    {
        return self::oku(self::EVDS);
    }

    public static function varMi(string $skey): bool
    {
        return trim(Settings::get($skey)) !== '';
    }

    /** Şifreli değer var ama çözülemiyor (app_key değişmiş) mu? */
    public static function bozukMu(string $skey): bool
    {
        return self::varMi($skey) && self::oku($skey) === '';
    }

    public static function oku(string $skey): string
    {
        $v = trim(Settings::get($skey));
        if ($v === '') {
            return '';
        }
        try {
            return self::coz($v) ?? '';
        } catch (\RuntimeException) {
            return '';
        }
    }

    /** Değeri şifreleyip yazar ('' → siler). app_key geçersizse RuntimeException (değer yazılmaz). */
    public static function yaz(string $skey, string $deger): void
    {
        $sakla = $deger === '' ? '' : self::sifrele($deger);
        $db = Database::instance();
        if ($db->value('SELECT 1 FROM settings WHERE skey = ?', [$skey])) {
            $db->update('settings', ['svalue' => $sakla, 'updated_at' => Database::now()], 'skey = :k', ['k' => $skey]);
        } else {
            $db->insert('settings', ['skey' => $skey, 'svalue' => $sakla, 'sgroup' => 'guncelleme', 'label' => '', 'stype' => 'text',
                'sort_order' => 1, 'updated_at' => Database::now()]);
        }
        Settings::flush();
    }

    /** EVDS anahtarı biçimi (TCMB EVDS: harf/rakam, ~10 karakter; esnek: 6–64). */
    public static function evdsGecerliMi(string $s): bool
    {
        return preg_match('/^[A-Za-z0-9]{6,64}\z/', $s) === 1;
    }

    private static function anahtar(): string
    {
        $appKey = (string) Config::get('app_key', '');
        if (!Crypto::appKeyValid($appKey)) {
            throw new \RuntimeException('config.php içindeki app_key geçerli değil; gizli ayar şifrelenemez.');
        }
        return hash_hmac('sha256', self::BAGLAM, $appKey, true);
    }

    private static function sifrele(string $duz): string
    {
        if (function_exists('sodium_crypto_secretbox')) {
            $nonce = random_bytes(SODIUM_CRYPTO_SECRETBOX_NONCEBYTES);
            return 's1:' . base64_encode($nonce . sodium_crypto_secretbox($duz, $nonce, self::anahtar()));
        }
        $iv = random_bytes(12);
        $tag = '';
        $c = openssl_encrypt($duz, 'aes-256-gcm', self::anahtar(), OPENSSL_RAW_DATA, $iv, $tag);
        if ($c === false) {
            throw new \RuntimeException('Şifreleme başarısız.');
        }
        return 'g1:' . base64_encode($iv . $tag . $c);
    }

    private static function coz(string $s): ?string
    {
        $raw = strlen($s) > 3 ? base64_decode(substr($s, 3), true) : false;
        if ($raw === false) {
            return null;
        }
        if (str_starts_with($s, 's1:') && function_exists('sodium_crypto_secretbox_open')) {
            $n = SODIUM_CRYPTO_SECRETBOX_NONCEBYTES;
            if (strlen($raw) <= $n) {
                return null;
            }
            $p = sodium_crypto_secretbox_open(substr($raw, $n), substr($raw, 0, $n), self::anahtar());
            return $p === false ? null : $p;
        }
        if (str_starts_with($s, 'g1:') && strlen($raw) > 28) {
            $p = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', self::anahtar(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
            return $p === false ? null : $p;
        }
        return null;
    }
}
