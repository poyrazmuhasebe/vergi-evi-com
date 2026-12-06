<?php
declare(strict_types=1);

namespace App\Core\Arama;

use App\Core\Cache;
use App\Core\Logger;
use App\Core\Search;

/**
 * Parçalı arama dizini. app/core/arama/kaynaklar/*.php altındaki tüm Kaynak sağlayıcıları otomatik keşfedilir; her kaynak için
 * ayrı bir dizin parçası üretilir ve storage/cache/arama/ altına yazılır:
 *  - OPcache açıksa parça `return [...]` biçiminde PHP dosyasıdır (include paylaşımlı bellekten, unserialize yok); kapalıysa
 *    serialize biçimi (büyük PHP dizisini her istekte derlemek unserialize'dan yavaştır).
 *  - Dosya adı imzanın özetini içerir (aynı yol hiç yeniden yazılmaz → OPcache bayatlığı olmaz); yazım geçici dosya + rename (atomik).
 *  - Manifest (storage/cache/arama_dizin.cache.php, serialize): kaynak kodu → [imza, dosya, biçim]. Cache::clear() (panel kayıtları,
 *    otomatik güncelleme Depo::onbellekTemizle, takvim/parametre kaydı) ve Search::flush() manifesti siler → sonraki istekte tüm
 *    imzalar yeniden okunur ve yalnız imzası değişen parçalar yeniden üretilir. Manifest varken imzalar en çok KONTROL_SN'de bir
 *    yeniden denetlenir (panel dışı değişiklikler için emniyet).
 *  - Üretim tek süreçte: storage/cache/arama/.kilit üzerinde flock; bekleyen süreç bittiğinde manifesti yeniden okur.
 *  - Yazılamayan klasör (ör. root'un oluşturduğu storage/cache/arama) hızlı başarısızlıkla atlatılır: klasör bir kez denenir,
 *    yazılamıyorsa sistem geçici klasöründe projeye özgü bir klasör (manifest dahil) kullanılır; o da yoksa parçalar istek içinde
 *    bellekte üretilir (süre bütçesi BELLEK_BUTCE_SN; öncelikli kaynaklar önce). Durum günlüğe saatte en çok bir kez yazılır.
 */
final class Dizin
{
    /** Dizin biçimi/puanlama sürümü: değişince tüm parçalar yeniden üretilir. */
    public const SURUM = 1;
    public const GRUPLAR = ['araclar', 'sayfalar', 'takvim', 'kayitlar', 'sorular'];
    private const MANIFEST = 'arama_dizin';
    private const KONTROL_SN = 60;
    /** Bellek kipinde (hiçbir klasör yazılamıyor) istek başına parça üretim süresi üst sınırı; aşılınca kalan kaynaklar atlanır. */
    private const BELLEK_BUTCE_SN = 1.5;
    /** OPcache parçaları tutamadığında serialize biçiminde kalma süresi (sonra PHP biçimi yeniden denenir). */
    private const OPCACHE_ISARET_SN = 86400;
    /** Bellek kipinde önce üretilen kaynaklar (en çok aranan gruplar). */
    private const ONCELIK = ['arac', 'kategori', 'sayfa', 'takvim'];

    /** @var string|false|null çalışma klasörü: null = henüz seçilmedi, false = yazılabilir klasör yok (bellek kipi) */
    private static string|false|null $calisma = null;
    /** @var array<string, array> bu istekte bellekte üretilmiş parçalar (yazım başarısız olduğunda) */
    private static array $bellek = [];
    private static bool $yazimHatasi = false;

    /** @var array<string, Kaynak>|null */
    private static ?array $kaynaklar = null;
    /** @var array<string, array>|null istek içi yüklenmiş parçalar */
    private static ?array $parcalar = null;

    /** Dizindeki tüm sağlayıcılar (kod => nesne, kod sırasıyla). Geçersiz sağlayıcı günlüğe yazılır ve atlanır. */
    public static function kaynaklar(): array
    {
        if (self::$kaynaklar !== null) {
            return self::$kaynaklar;
        }
        $out = [];
        foreach (glob(__DIR__ . '/kaynaklar/*.php') ?: [] as $f) {
            $sinif = 'App\\Core\\Arama\\Kaynaklar\\' . basename($f, '.php');
            try {
                if (!class_exists($sinif)) {
                    require_once $f;
                }
                if (!class_exists($sinif) || !is_subclass_of($sinif, Kaynak::class)) {
                    continue;
                }
                $k = new $sinif();
                $kod = $k->kod();
                if (!preg_match('/^[a-z0-9_]{1,40}$/', $kod) || !in_array($k->grup(), self::GRUPLAR, true) || isset($out[$kod])) {
                    Logger::error('Arama: geçersiz ya da yinelenen kaynak atlandı: ' . $sinif);
                    continue;
                }
                $out[$kod] = $k;
            } catch (\Throwable $e) {
                Logger::error('Arama: kaynak yüklenemedi (' . basename($f) . '): ' . $e->getMessage());
            }
        }
        ksort($out);
        return self::$kaynaklar = $out;
    }

    /** @return array<string, array> kaynak kodu => dizin parçası (Search::dizinle biçimi + 'belge', 'kodlar', 'kod', 'grup') */
    public static function parcalar(): array
    {
        if (self::$parcalar !== null) {
            return self::$parcalar;
        }
        if (Cache::golgede()) {
            // Gölge denetimi: kaydedilmemiş değerlerle üretilen parça diske yazılmaz, manifest/klasöre dokunulmaz
            return self::$parcalar = self::bellektenUret();
        }
        if (self::calismaKlasoru() === false) {
            return self::$parcalar = self::bellektenUret();
        }
        $man = self::manifestOku();
        if ($man === null || ($man['surum'] ?? 0) !== self::SURUM || time() - (int) ($man['kontrol'] ?? 0) > self::KONTROL_SN) {
            $man = self::tazele($man);
        }
        $out = [];
        foreach (self::kaynaklar() as $kod => $_) {
            if (isset(self::$bellek[$kod])) {
                $out[$kod] = self::$bellek[$kod]; // bu istekte üretildi, diske yazılamadı
                continue;
            }
            $g = $man['parca'][$kod] ?? null;
            $p = $g ? self::parcaOku($g) : null;
            if ($p === null && !self::$yazimHatasi) {
                // Dosya kaybolmuş/bozuk: bu kaynağı zorla yeniden üret
                $man = self::tazele($man, $kod);
                $g = $man['parca'][$kod] ?? null;
                $p = $g ? self::parcaOku($g) : null;
            }
            if ($p !== null) {
                $out[$kod] = $p;
            }
        }
        return self::$parcalar = $out;
    }

    /** Dizini geçersiz kılar: manifest silinir; sonraki istek imzaları yeniden okur, değişen parçaları üretir. */
    public static function gecersiz(): void
    {
        self::$parcalar = null;
        self::$kaynaklar = null;
        self::$bellek = [];
        if (Cache::golgede()) {
            return; // gölgede dosyaya dokunulmaz (yalnız istek içi bellek sıfırlanır)
        }
        @unlink(Cache::klasor() . '/' . self::MANIFEST . '.cache.php');
        @unlink(self::yedekKlasor() . '/' . self::MANIFEST . '.cache.php');
    }

    /** Tüm parçaları siler (test/bakım): sonraki istekte hepsi baştan üretilir. */
    public static function sil(): void
    {
        self::gecersiz();
        if (Cache::golgede()) {
            return;
        }
        foreach ([self::klasor(), self::yedekKlasor()] as $k) {
            foreach (glob($k . '/*') ?: [] as $f) {
                @unlink($f);
            }
        }
    }

    /** Asıl parça klasörü (storage/cache/arama). */
    public static function klasor(): string
    {
        return Cache::klasor() . '/arama';
    }

    /** Yedek klasör güvenli mi: gerçek klasör, sahibi bu süreç, izinleri 0700 (grup/diğer erişimi yok). */
    private static function guvenliYedek(string $k): bool
    {
        if (is_link($k) || !is_dir($k)) {
            return false;
        }
        clearstatcache(true, $k);
        $perm = @fileperms($k);
        if ($perm === false || ($perm & 0077) !== 0) {
            return false;
        }
        if (function_exists('posix_geteuid')) {
            return @fileowner($k) === posix_geteuid();
        }
        return true;
    }

    /** Çalışma klasörü geçici yedek mi (orada PHP biçimi kullanılmaz). */
    private static function yedekte(): bool
    {
        $k = self::calismaKlasoru();
        return $k !== false && $k !== self::klasor();
    }

    /** Asıl klasör yazılamazsa: sistem geçici klasöründe projeye (ve test kanalına) özgü klasör. */
    public static function yedekKlasor(): string
    {
        return rtrim(sys_get_temp_dir(), '/\\') . '/vergievi-arama-' . substr(md5(Cache::klasor()), 0, 12);
    }

    /**
     * Kullanılan klasör: asıl, yedek ya da false (bellek kipi). İstek başına bir kez seçilir; yazılabilirlik gerçek bir deneme
     * yazımıyla sınanır (is_writable ACL/sahiplik durumlarında yanılabilir).
     */
    public static function calismaKlasoru(): string|false
    {
        if (self::$calisma !== null) {
            return self::$calisma;
        }
        foreach ([self::klasor(), self::yedekKlasor()] as $i => $k) {
            if (!is_dir($k)) {
                @mkdir($k, $i > 0 ? 0700 : 0775, true);
            }
            // Yedek klasör paylaşılan geçici dizinde ve adı tahmin edilebilir (denetim N1): yalnız bu sürecin kullanıcısına ait,
            // bağlantı (symlink) olmayan ve grup/diğerlerine izin vermeyen klasör kabul edilir; parçalar orada yalnız serialize
            // biçiminde tutulur (PHP olarak include edilmez).
            if ($i > 0 && !self::guvenliYedek($k)) {
                continue;
            }
            $deneme = $k . '/.yazim-' . bin2hex(random_bytes(3));
            if (is_dir($k) && @file_put_contents($deneme, '1') !== false) {
                @unlink($deneme);
                if ($i > 0) {
                    self::uyar('Arama dizini klasörü yazılamıyor (' . self::klasor() . '); geçici klasör kullanılıyor: ' . $k
                        . '. Sahipliği düzeltin (ör. chown -R www-data storage/cache).');
                }
                return self::$calisma = $k;
            }
        }
        self::uyar('Arama dizini için yazılabilir klasör yok (' . self::klasor() . ', ' . self::yedekKlasor() . '); dizin her istekte '
            . 'bellekte üretiliyor (yavaş). storage/cache sahipliğini düzeltin.');
        return self::$calisma = false;
    }

    /** Durum uyarısı: süreç başına bir kez, süreçler arası saatte en çok bir kez (geçici klasördeki işaret dosyasıyla). */
    private static function uyar(string $mesaj): void
    {
        static $yazildi = [];
        if (isset($yazildi[$mesaj])) {
            return;
        }
        $yazildi[$mesaj] = true;
        $isaret = rtrim(sys_get_temp_dir(), '/\\') . '/vergievi-arama-uyari-' . substr(md5(Cache::klasor() . $mesaj), 0, 12);
        if (is_file($isaret) && (int) @filemtime($isaret) > time() - 3600) {
            return;
        }
        @touch($isaret);
        Logger::error($mesaj);
    }

    private static function manifestYolu(): string
    {
        $k = self::calismaKlasoru();
        // Asıl klasörde manifest storage/cache altında (Cache::clear siler); yedek klasörde kendi içinde (60 sn denetimle tazelenir)
        return $k === self::klasor() || $k === false ? Cache::klasor() . '/' . self::MANIFEST . '.cache.php' : $k . '/' . self::MANIFEST . '.cache.php';
    }

    /** Bellek kipi: parçalar diske yazılmadan, süre bütçesiyle, öncelikli kaynaklar önce üretilir. */
    private static function bellektenUret(): array
    {
        $bas = microtime(true);
        $kaynaklar = self::kaynaklar();
        uksort($kaynaklar, static fn ($a, $b) => [array_search($a, self::ONCELIK, true) === false ? 1 : 0, (int) array_search($a, self::ONCELIK, true), $a]
            <=> [array_search($b, self::ONCELIK, true) === false ? 1 : 0, (int) array_search($b, self::ONCELIK, true), $b]);
        $out = [];
        foreach ($kaynaklar as $kod => $k) {
            if (microtime(true) - $bas > self::BELLEK_BUTCE_SN) {
                break;
            }
            try {
                $out[$kod] = Search::parcaUret($k);
            } catch (\Throwable $e) {
                Logger::error('Arama: parça üretilemedi (' . $kod . '): ' . $e->getMessage());
            }
        }
        ksort($out);
        return $out;
    }

    private static function manifestOku(): ?array
    {
        $raw = @file_get_contents(self::manifestYolu());
        if ($raw === false || !str_starts_with($raw, "<?php exit; ?>\n")) {
            return null;
        }
        $m = @unserialize(substr($raw, 15), ['allowed_classes' => false]);
        return is_array($m) ? $m : null;
    }

    private static function manifestYaz(array $m): void
    {
        self::atomikYaz(self::manifestYolu(), "<?php exit; ?>\n" . serialize($m));
    }

    /**
     * İmzaları okur; değişen (ya da $zorla verilen) kaynakların parçasını üretir, manifesti yazar. Kilit altında çalışır;
     * kilidi bekleyen süreç, kilit açılınca güncel manifesti kullanır.
     */
    private static function tazele(?array $eski, ?string $zorla = null): array
    {
        $klasor = (string) self::calismaKlasoru();
        $kilit = @fopen($klasor . '/.kilit', 'c');
        if ($kilit !== false) {
            flock($kilit, LOCK_EX);
            // Başka süreç az önce tazelediyse onu kullan
            $simdi = self::manifestOku();
            if ($zorla === null && $simdi !== null && ($simdi['surum'] ?? 0) === self::SURUM
                && time() - (int) ($simdi['kontrol'] ?? 0) <= self::KONTROL_SN && ($eski === null || ($simdi['kontrol'] ?? 0) > ($eski['kontrol'] ?? 0))) {
                flock($kilit, LOCK_UN);
                fclose($kilit);
                return $simdi;
            }
            $eski = $simdi ?? $eski;
        }
        try {
            $man = ['surum' => self::SURUM, 'kontrol' => time(), 'parca' => []];
            $bicim = self::opcacheAcik() && !self::yedekte() ? 'php' : 'ser';
            $opcYetersiz = is_file($klasor . '/.opcache-yetersiz') && (int) @filemtime($klasor . '/.opcache-yetersiz') > time() - self::OPCACHE_ISARET_SN;
            foreach (self::kaynaklar() as $kod => $k) {
                try {
                    $imza = self::imza($k);
                } catch (\Throwable $e) {
                    Logger::error('Arama: imza okunamadı (' . $kod . '): ' . $e->getMessage());
                    $imza = 'hata:' . date('YmdHi');
                }
                $g = $eski['parca'][$kod] ?? null;
                // Biçim: OPcache'li süreç (web) serialize parçayı PHP biçiminde yeniden üretir (paylaşımlı bellekten okunsun);
                // OPcache'siz süreç (CLI) her iki biçimi de kullanır, böylece CLI web'in PHP parçalarını geri çevirmez
                $bicimUygun = static fn (string $b): bool => $b === $bicim || ($bicim === 'ser' && !$opcYetersiz);
                if ($zorla !== $kod && is_array($g) && $g['imza'] === $imza && $bicimUygun((string) ($g['bicim'] ?? '')) && is_file($klasor . '/' . $g['dosya'])) {
                    $man['parca'][$kod] = $g;
                    continue;
                }
                // Manifest silinmişse (Cache::clear, Search::flush) aynı imzalı parça dosyası diskte olabilir: adından tanınır,
                // yeniden üretilmez (yalnız imzası değişen kaynak üretilir)
                if ($zorla !== $kod) {
                    foreach ($bicim === 'php' || $opcYetersiz ? [$bicim] : ['ser', 'php'] as $b) {
                        $dosya = $kod . '-' . substr($imza, 0, 12) . '.' . $b;
                        if (is_file($klasor . '/' . $dosya)) {
                            $man['parca'][$kod] = ['imza' => $imza, 'dosya' => $dosya, 'bicim' => $b, 'belge' => -1];
                            continue 2;
                        }
                    }
                }
                if (self::$yazimHatasi) {
                    // Bu istekte yazım bir kez başarısız oldu: kalan kaynaklar yeniden denenmeden bellekte üretilir
                    self::bellegeUret($k);
                    continue;
                }
                $g = self::uret($k, $imza, $bicim);
                if ($g !== null) {
                    $man['parca'][$kod] = $g;
                }
            }
            if (!self::$yazimHatasi) {
                self::manifestYaz($man);
                self::eskileriSil($man);
            }
            return $man;
        } finally {
            if ($kilit !== false) {
                flock($kilit, LOCK_UN);
                fclose($kilit);
            }
        }
    }

    /** Sağlayıcı imzası + dizin sürümü + sağlayıcı ve çekirdek dosyalarının değişim zamanı (kod değişince de yeniden üretim). */
    private static function imza(Kaynak $k): string
    {
        $r = new \ReflectionClass($k);
        return md5(self::SURUM . '|' . $k->imza() . '|' . @filemtime((string) $r->getFileName()) . '|' . @filemtime(__DIR__ . '/../Search.php')
            . '|' . @filemtime(__FILE__));
    }

    /** @return array{imza: string, dosya: string, bicim: string, belge: int}|null */
    private static function uret(Kaynak $k, string $imza, string $bicim): ?array
    {
        $kod = $k->kod();
        try {
            $p = Search::parcaUret($k);
        } catch (\Throwable $e) {
            Logger::error('Arama: parça üretilemedi (' . $kod . '): ' . $e->getMessage());
            return null;
        }
        if (self::yedekte()) {
            $bicim = 'ser'; // geçici yedek klasörde yalnız serialize (include yok)
        }
        $dosya = $kod . '-' . substr($imza, 0, 12) . '.' . $bicim;
        $icerik = $bicim === 'php'
            ? "<?php\n// Arama dizini parçası (otomatik üretildi; elle düzenlemeyin)\nreturn " . var_export($p, true) . ";\n"
            : serialize($p);
        if (!self::atomikYaz(self::calismaKlasoru() . '/' . $dosya, $icerik)) {
            // Disk dolu / izin değişti: bu istek bellekteki parçayla sürer, sonraki kaynaklar yazım denemeden üretilir
            self::$yazimHatasi = true;
            self::$bellek[$kod] = $p;
            self::uyar('Arama dizini parçası yazılamadı (' . self::calismaKlasoru() . '); bu istekte bellekte üretildi.');
            return null;
        }
        return ['imza' => $imza, 'dosya' => $dosya, 'bicim' => $bicim, 'belge' => count($p['belge'])];
    }

    /** Yazım başarısızken kaynağın parçasını yalnız bu istek için bellekte üretir. */
    private static function bellegeUret(Kaynak $k): void
    {
        try {
            self::$bellek[$k->kod()] = Search::parcaUret($k);
        } catch (\Throwable $e) {
            Logger::error('Arama: parça üretilemedi (' . $k->kod() . '): ' . $e->getMessage());
        }
    }

    private static function parcaOku(array $g): ?array
    {
        $yol = self::calismaKlasoru() . '/' . basename((string) $g['dosya']);
        if (!is_file($yol)) {
            return null;
        }
        if (($g['bicim'] ?? '') === 'php') {
            if (self::yedekte()) {
                return null; // yedek klasörde PHP parçası asla include edilmez (yeniden serialize üretilir)
            }
            $p = @include $yol;
            // OPcache parçayı tutamıyorsa (bellek/interned string tamponu dolu) PHP biçimi her istekte derlenir ve serialize'dan
            // yavaştır: işaret bırakılır, sonraki tazelemede serialize biçimine geçilir (OPCACHE_ISARET_SN boyunca)
            if (is_array($p) && function_exists('opcache_is_script_cached') && !@opcache_is_script_cached($yol)
                && @filemtime($yol) < time() - 5) {
                @touch(self::calismaKlasoru() . '/.opcache-yetersiz');
                self::uyar('Arama dizini parçaları OPcache\'e sığmıyor; serialize biçimine geçildi. opcache.memory_consumption ve '
                    . 'opcache.interned_strings_buffer (≥16) artırılmalı.');
                @unlink(self::manifestYolu());
            }
        } else {
            $raw = @file_get_contents($yol);
            $p = $raw === false ? null : @unserialize($raw, ['allowed_classes' => false]);
        }
        return is_array($p) && isset($p['belge'], $p['inv']) ? $p : null;
    }

    private static function eskileriSil(array $man): void
    {
        $tut = ['.kilit' => true, self::MANIFEST . '.cache.php' => true];
        foreach ($man['parca'] as $g) {
            $tut[$g['dosya']] = true;
        }
        foreach (glob(self::calismaKlasoru() . '/*.{php,ser}', GLOB_BRACE) ?: [] as $f) {
            // Eş zamanlı okuyan süreç olabilir: yalnız 10 sn'den eski artıklar silinir
            if (!isset($tut[basename($f)]) && @filemtime($f) < time() - 10) {
                if (function_exists('opcache_invalidate')) {
                    @opcache_invalidate($f, true); // eski parça OPcache'te yer tutmasın (bellek bir sonraki sıfırlamada geri döner)
                }
                @unlink($f);
            }
        }
    }

    private static function atomikYaz(string $yol, string $icerik): bool
    {
        $dir = dirname($yol);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $tmp = $yol . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($tmp, $icerik) === false) {
            return false;
        }
        if (!@rename($tmp, $yol)) {
            @unlink($tmp);
            return false;
        }
        if (function_exists('opcache_invalidate')) {
            @opcache_invalidate($yol, true);
        }
        return true;
    }

    private static function opcacheAcik(): bool
    {
        if (!function_exists('opcache_invalidate')) {
            return false;
        }
        $isaret = self::calismaKlasoru() . '/.opcache-yetersiz';
        if (is_file($isaret) && (int) @filemtime($isaret) > time() - self::OPCACHE_ISARET_SN) {
            return false;
        }
        return (bool) ini_get(PHP_SAPI === 'cli' ? 'opcache.enable_cli' : 'opcache.enable');
    }

    /** İstek içi önbellekleri sıfırlar (testler). */
    public static function sifirla(): void
    {
        self::$parcalar = null;
        self::$kaynaklar = null;
        self::$calisma = null;
        self::$bellek = [];
        self::$yazimHatasi = false;
    }
}
