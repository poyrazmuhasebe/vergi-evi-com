<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

use App\Core\Config;
use App\Core\Database;
use App\Core\Request;

/**
 * Yönetici (iç) trafiği işareti — imzalı VE_IC çerezi (kullanıcı kararı 1, 2026-12-05; denetim m8 ile v2).
 *
 * Yönetim oturum çerezi panel yoluyla sınırlı olduğu için ön yüz isteğinde görünmez; bu yüzden panel girişinde yolu "/" olan ayrı
 * bir çerez verilir: "v2.<yönetici id>.<son geçerlilik unix>.<iz>.<imza>", iz = HMAC(app_key, yönetici id | parola özeti) ilk 8 hane,
 * imza = HMAC-SHA256(app_key, "ve_ic|v2|id|son|iz") ilk 32 hane. HttpOnly, SameSite=Lax, HTTPS'te Secure, ömür GECERLILIK_GUN.
 * Çıkışta silinir; oturumu açık yöneticide (çerezi yoksa, süresi yarıdan azsa ya da iz güncel değilse) panel ara katmanı yeniler.
 * İstek anında veritabanına gidilmez (yalnız imza denetlenir); kuyruğa "ic = 1" ile birlikte "ia = <id>.<iz>" yazılır ve aktarımda
 * izGecerli ile yönetici kaydına bakılır: yönetici silinmiş/pasifse ya da parolası değişmişse (ortak bilgisayarda kalan, unutulmuş
 * çerez) satır iç trafik sayılmaz. Çerez değeri (imza) kuyruğa ve veritabanına YAZILMAZ. İçerik kişisel veri taşımaz ve yalnız
 * işletenin kendi tarayıcısında bulunur. Raporlarda iç trafik varsayılan olarak hariçtir (süzgeçle görülür; kova 3).
 */
final class IcTrafik
{
    public const CEREZ = 'VE_IC';
    public const GECERLILIK_GUN = 90;
    /** Yönetici kaydı yokken (veritabanı okunamadı) kullanılan iz: aktarımda hiçbir yöneticiyle eşleşmez. */
    private const BOS_IZ = '00000000';

    /** @var array<int, string>|null aktarım sürecinde yönetici id => güncel iz */
    private static ?array $izler = null;

    private static function anahtar(): string
    {
        return (string) Config::get('app_key', '');
    }

    /** Yöneticinin parola özetinden türeyen kısa iz (parola değişince değişir; parola özetinin kendisi çereze girmez). */
    public static function iz(int $adminId, string $parolaOzeti): string
    {
        return substr(hash_hmac('sha256', 've_ic_iz|v2|' . $adminId . '|' . $parolaOzeti, self::anahtar()), 0, 8);
    }

    public static function imza(int $adminId, int $son, string $iz = self::BOS_IZ): string
    {
        return substr(hash_hmac('sha256', 've_ic|v2|' . $adminId . '|' . $son . '|' . $iz, self::anahtar()), 0, 32);
    }

    /** Çerez değeri üretir ($iz verilmezse yönetici kaydından okunur). */
    public static function deger(int $adminId, ?int $simdi = null, ?string $iz = null): string
    {
        $iz ??= self::adminIz($adminId) ?? self::BOS_IZ;
        $son = ($simdi ?? time()) + self::GECERLILIK_GUN * 86400;
        return 'v2.' . $adminId . '.' . $son . '.' . $iz . '.' . self::imza($adminId, $son, $iz);
    }

    /**
     * Değeri çözer ve imzayı denetler (veritabanına gitmez). Geçerliyse [id, son, iz], değilse null.
     * @return array{0: int, 1: int, 2: string}|null
     */
    public static function coz(string $deger, ?int $simdi = null): ?array
    {
        if (strlen(self::anahtar()) < 16 || strlen($deger) > 100
            || !preg_match('/^v2\.([1-9]\d{0,9})\.(\d{10})\.([0-9a-f]{8})\.([0-9a-f]{32})$/', $deger, $m)) {
            return null;
        }
        $son = (int) $m[2];
        $simdi ??= time();
        if ($son < $simdi || $son > $simdi + self::GECERLILIK_GUN * 86400 + 60) {
            return null;
        }
        return hash_equals(self::imza((int) $m[1], $son, $m[3]), $m[4]) ? [(int) $m[1], $son, $m[3]] : null;
    }

    /** Değer geçerli mi? Geçerliyse son geçerlilik zamanı, değilse null. */
    public static function dogrula(string $deger, ?int $simdi = null): ?int
    {
        return self::coz($deger, $simdi)[1] ?? null;
    }

    /** Geçerli istekte iç trafik çerezi var mı? */
    public static function istekte(): bool
    {
        return self::istektekiIz() !== null;
    }

    /** İstekteki geçerli çerezin "<id>.<iz>" izi (kuyruğa yazılır; aktarımda izGecerli denetler) ya da null. */
    public static function istektekiIz(): ?string
    {
        $c = $_COOKIE[self::CEREZ] ?? null;
        $p = is_string($c) ? self::coz($c) : null;
        return $p !== null ? $p[0] . '.' . $p[2] : null;
    }

    /**
     * Kuyruktaki "<id>.<iz>" hâlâ geçerli bir yöneticiye mi ait? (aktarım anında; yönetici etkin ve parolası aynı). Yönetici tablosu
     * okunamazsa imzaya güvenilir (true). Süreç başına bir kez okunur.
     */
    public static function izGecerli(string $ia): bool
    {
        if (!preg_match('/^([1-9]\d{0,9})\.([0-9a-f]{8})$/', $ia, $m)) {
            return false;
        }
        if (self::$izler === null) {
            try {
                self::$izler = [];
                foreach (Database::instance()->fetchAll('SELECT id, password_hash FROM admins WHERE is_active = 1') as $r) {
                    self::$izler[(int) $r['id']] = self::iz((int) $r['id'], (string) $r['password_hash']);
                }
            } catch (\Throwable) {
                self::$izler = null;
                return true;
            }
        }
        return isset(self::$izler[(int) $m[1]]) && hash_equals(self::$izler[(int) $m[1]], $m[2]);
    }

    /** Süreç içi yönetici izi önbelleğini boşaltır (testler; parola değişikliğinden sonra). */
    public static function izleriUnut(): void
    {
        self::$izler = null;
    }

    /** Yöneticinin güncel izi (etkin değilse ya da okunamazsa null). */
    public static function adminIz(int $adminId): ?string
    {
        try {
            $h = Database::instance()->value('SELECT password_hash FROM admins WHERE id = ? AND is_active = 1', [$adminId]);
        } catch (\Throwable) {
            return null;
        }
        return is_string($h) && $h !== '' ? self::iz($adminId, $h) : null;
    }

    private static function cerez(string $deger, int $son): void
    {
        if (headers_sent() || PHP_SAPI === 'cli' && !Config::isTest()) {
            return;
        }
        setcookie(self::CEREZ, $deger, ['expires' => $son, 'path' => Request::basePath() . '/', 'secure' => Request::isHttps(),
            'httponly' => true, 'samesite' => 'Lax']);
    }

    /** Panel girişi: çerezi koy. */
    public static function koy(int $adminId): void
    {
        $d = self::deger($adminId);
        self::cerez($d, time() + self::GECERLILIK_GUN * 86400);
        $_COOKIE[self::CEREZ] = $d;
    }

    /** Oturumu açık yönetici: çerezi yoksa, süresinin yarısından azı kaldıysa ya da izi güncel değilse (parola değişti) yenile. */
    public static function yenile(int $adminId): void
    {
        $c = $_COOKIE[self::CEREZ] ?? null;
        $p = is_string($c) ? self::coz($c) : null;
        if ($p === null || $p[0] !== $adminId || $p[1] - time() < self::GECERLILIK_GUN * 86400 / 2 || $p[2] !== (self::adminIz($adminId) ?? self::BOS_IZ)) {
            self::koy($adminId);
        }
    }

    /** Çıkış: çerezi sil. */
    public static function sil(): void
    {
        self::cerez('', time() - 86400);
        unset($_COOKIE[self::CEREZ]);
    }
}
