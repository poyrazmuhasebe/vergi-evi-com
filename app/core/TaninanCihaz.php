<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Tanınan cihaz çerezi (VE_TC): yöneticinin daha önce başarıyla giriş yaptığı tarayıcı.
 *
 * Kullanıcı adı başına giriş kilidi (Auth::isLocked) IP'den bağımsızdır; panel yolunu ve kullanıcı adını öğrenen biri birkaç
 * farklı adresten hatalı deneme göndererek gerçek yöneticiyi sürekli kilitleyebilirdi. Bu çerezi taşıyan tarayıcı yalnız o kilitten
 * muaftır; IP başına kilit herkes için sürer, parola yine doğrulanır.
 *
 * Değer: "v1.<yönetici id>.<son geçerlilik unix>.<iz>.<imza>"
 *  - iz = HMAC(anahtar, id | parola özeti) ilk 16 hane: parola değişince (hesap kurtarma dahil) eski çerezler geçersizleşir;
 *    parola özetinin kendisi çereze girmez.
 *  - imza = HMAC-SHA256(anahtar, "v1|id|son|iz"); anahtar app_key'den türetilir (app_key geçersizse hiçbir çerez geçerli sayılmaz).
 * Çerez HttpOnly, Secure, SameSite=Strict ve yalnız yönetim yoluna (Session::adminCookiePath) gönderilir; ömür GECERLILIK_GUN,
 * her başarılı girişte yenilenir. Çıkışta silinmez: kilit tam da oturum kapalıyken işe yarar.
 * Doğrulama yalnız kullanıcı adı eşiği aşılmışken ve çerez varsa yapılır (bir imza denetimi + bir yönetici sorgusu).
 */
final class TaninanCihaz
{
    public const CEREZ = 'VE_TC';
    public const GECERLILIK_GUN = 90;

    private static function anahtar(): ?string
    {
        $k = (string) Config::get('app_key', '');
        return Crypto::appKeyValid($k) ? hash_hmac('sha256', 'taninan-cihaz-v1', $k, true) : null;
    }

    /** Parola özetinden türeyen kısa iz (parola değişince değişir). */
    public static function iz(int $adminId, string $parolaOzeti): string
    {
        return substr(hash_hmac('sha256', 'iz|' . $adminId . '|' . $parolaOzeti, (string) self::anahtar()), 0, 16);
    }

    private static function imza(int $adminId, int $son, string $iz): string
    {
        return hash_hmac('sha256', 'v1|' . $adminId . '|' . $son . '|' . $iz, (string) self::anahtar());
    }

    /** Çerez değeri. */
    public static function deger(int $adminId, string $parolaOzeti, ?int $simdi = null): string
    {
        $son = ($simdi ?? time()) + self::GECERLILIK_GUN * 86400;
        $iz = self::iz($adminId, $parolaOzeti);
        return 'v1.' . $adminId . '.' . $son . '.' . $iz . '.' . self::imza($adminId, $son, $iz);
    }

    /**
     * Biçim, süre ve imza denetimi (veritabanına gitmez). Geçerliyse [id, son, iz], değilse null.
     * @return array{0: int, 1: int, 2: string}|null
     */
    public static function coz(string $deger, ?int $simdi = null): ?array
    {
        if (self::anahtar() === null || strlen($deger) > 120
            || !preg_match('/^v1\.([1-9]\d{0,9})\.(\d{10})\.([0-9a-f]{16})\.([0-9a-f]{64})$/D', $deger, $m)) {
            return null;
        }
        $son = (int) $m[2];
        $simdi ??= time();
        if ($son < $simdi || $son > $simdi + self::GECERLILIK_GUN * 86400 + 60) {
            return null;
        }
        return hash_equals(self::imza((int) $m[1], $son, $m[3]), $m[4]) ? [(int) $m[1], $son, $m[3]] : null;
    }

    /**
     * Bu istekteki çerez (ya da verilen değer) bu kullanıcı adının etkin hesabına ve güncel parolasına ait geçerli bir tanınan cihaz mı?
     */
    public static function gecerli(string $username, ?string $deger = null): bool
    {
        $deger ??= is_string($_COOKIE[self::CEREZ] ?? null) ? (string) $_COOKIE[self::CEREZ] : '';
        if ($deger === '' || $username === '' || ($c = self::coz($deger)) === null) {
            return false;
        }
        try {
            $row = Database::instance()->fetch('SELECT id, password_hash FROM admins WHERE username = ? AND is_active = 1', [$username]);
        } catch (\Throwable) {
            return false;
        }
        return is_array($row) && (int) $row['id'] === $c[0] && is_string($row['password_hash'] ?? null)
            && hash_equals(self::iz($c[0], (string) $row['password_hash']), $c[2]);
    }

    /** Başarılı girişten sonra çerezi koyar (parola özeti veritabanından güncel haliyle okunur; yeniden özetlenmiş olabilir). */
    public static function koy(int $adminId): void
    {
        if (self::anahtar() === null) {
            return;
        }
        try {
            $h = Database::instance()->value('SELECT password_hash FROM admins WHERE id = ? AND is_active = 1', [$adminId]);
        } catch (\Throwable) {
            return;
        }
        if (!is_string($h) || $h === '') {
            return;
        }
        $d = self::deger($adminId, $h);
        $_COOKIE[self::CEREZ] = $d;
        if (headers_sent() || PHP_SAPI === 'cli' && !Config::isTest()) {
            return;
        }
        setcookie(self::CEREZ, $d, self::cerezSecenekleri());
    }

    /** Çerez nitelikleri: yalnız yönetim yolu, yalnız HTTPS, betikten okunamaz, başka siteden gelen istekte gönderilmez. */
    public static function cerezSecenekleri(?int $simdi = null): array
    {
        return ['expires' => ($simdi ?? time()) + self::GECERLILIK_GUN * 86400, 'path' => Session::adminCookiePath(),
            'secure' => true, 'httponly' => true, 'samesite' => 'Strict'];
    }
}
