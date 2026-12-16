<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

use App\Core\App;
use App\Core\Config;
use App\Core\Request;
use App\Core\Settings;

/**
 * Ziyaretçi kaydının istek tarafı ("Ziyaretçi paneli"; tablo ziyaretci_kayitlari, migration 0074).
 *
 * Kapsam: yalnız HTML sayfa yanıtları (View::display çağırır) — GET ve POST (hesap formu, hata bildirimi), her durum kodu
 * (404 avcıları ve 429 hız sınırı da görülür). Statik dosyalar PHP'ye hiç gelmez; JSON uçları (/arama/oneri, kurum numaraları),
 * HEAD istekleri ve yönetim paneli (admin_path altı; panel kendini saymaz) kaydedilmez. Ayar ziyaretci_kaydi = 0 ise hiçbir şey yazılmaz.
 *
 * Süre bütçesi (< 2 ms): istek başına veritabanına YAZILMAZ. Ölçüm (MariaDB 10.11, InnoDB, innodb_flush_log_at_trx_commit=1):
 * hazırlanmış tek INSERT p50 0,55 ms / p95 1,8 ms / en çok 5 ms (her commit'te fsync); hazırla + INSERT p95 2,6 ms. Dosyaya
 * satır ekleme (FILE_APPEND|LOCK_EX) p50 0,012 ms / p95 0,023 ms. Bu yüzden kayıt, kapanışta dakikalık kuyruk dosyasına
 * (storage/ziyaretci/kuyruk-YYYYmmddHHii.jsonl) tek satır JSON olarak eklenir; Depo::aktar tamamlanmış dakikaları tek işlemde
 * (çok satırlı INSERT) veritabanına taşır. Aktarımı tetikleyenler: (1) fastcgi_finish_request/litespeed_finish_request varsa
 * dakikada en çok bir kez, YANIT GÖNDERİLDİKTEN SONRA bir ziyaretçi isteği; (2) panelin canlı görünümü; (3) saatlik bakım cron'u.
 *
 * Kuyruk satırında tam referrer YOKTUR: istek anında dış kaynaktan yalnız alan adı ve arama motoru adı, site içi Referer'dan yalnız
 * YOL (sorgu dizesi olmadan) çıkarılır. Sorgu dizesi hiçbir yerde yazılmaz (yol yalnız ? öncesi). POST (JS kapalıyken hesap, form)
 * ve 4xx/5xx yanıtlar da satır olarak yazılır ama "sayfa görüntüleme" SAYILMAZ (Depo::GORUNTULEME: yalnız GET ve durum < 400).
 * Tekil ziyaretçi çerezsizdir: Kimlik::ozet (IP-anahtarı | UA-ailesi | birincil dil, günlük tuz) ilk 16 onaltılık hane. Tuz
 * storage/ziyaretci/tuz-YYYY-mm-dd dosyasında rastgele üretilir, gün bitince silinir (Depo::tuzTemizle: yeni günün ilk isteği
 * yeni tuzu üretirken öncekileri siler; aktarım ve bakım cron'u da siler); gün değişince aynı kişi yeni özet alır ve özet tuz
 * olmadan IP'ye geri çevrilemez.
 */
final class Kayit
{
    /** Bir dakikalık kuyruk dosyasının üst sınırı (sel saldırısında disk dolmasın; aşılınca o dakikanın kalanı yazılmaz). */
    public const DAKIKA_TAVAN = 8 * 1024 * 1024;

    private static bool $kayitli = false;
    /** Testler için: son yazılan satır (dizi) ve süre (ms). */
    public static ?array $sonSatir = null;
    public static float $sonSureMs = 0.0;

    public static function dizin(): string
    {
        return STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() . '/ziyaretci' : '/ziyaretci');
    }

    public static function acik(): bool
    {
        try {
            return Settings::get('ziyaretci_kaydi', '1') !== '0';
        } catch (\Throwable) {
            return false;
        }
    }

    /** View::display bir HTML yanıtı ürettiğinde çağrılır: uygunsa kapanışta kaydı planlar (yanıt durum kodu kapanışta okunur). */
    public static function htmlYanit(): void
    {
        if (self::$kayitli || PHP_SAPI === 'cli' && !Config::isTest() || self::icCizim()) {
            return;
        }
        $yontem = strtoupper((string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if ($yontem !== 'GET' && $yontem !== 'POST') {
            return;
        }
        $yol = self::yol();
        if (!self::kapsamda($yol)) {
            return;
        }
        self::$kayitli = true;
        register_shutdown_function([self::class, 'kapanis'], $yol, $yontem);
    }

    /**
     * Süreç içi sayfa çizimi mi? Otomatik güncellemenin gölge denetimi (Guncelleme\Golge / Duman) araç sayfalarını panel isteğinin
     * içinde, sahte REQUEST_URI ile çizer; bu çizimler ziyaret değildir ve yöneticinin IP'siyle kuyruğa yazılmamalıdır.
     */
    public static function icCizim(): bool
    {
        return \App\Core\Guncelleme\Duman::calisiyor() || \App\Core\Guncelleme\Golge::aktif();
    }

    /** Kayıt kapsamındaki yol mu? Yönetim paneli ve JSON uçları hariç. */
    public static function kapsamda(string $yol): bool
    {
        if ($yol === '/arama/oneri' || $yol === '/kurum-numaralari/numaralar') {
            return false;
        }
        try {
            return !App::isAdminPath($yol);
        } catch (\Throwable) {
            return false;
        }
    }

    /** İstek yolu (sorgu dizesi olmadan, en çok 255 karakter, geçersiz UTF-8 temizlenmiş). */
    public static function yol(): string
    {
        $yol = (new Request())->path();
        return mb_substr(mb_scrub($yol, 'UTF-8'), 0, 255);
    }

    /** register_shutdown_function hedefi. Hata asla ziyaretçiye yansımaz. */
    public static function kapanis(string $yol, string $yontem): void
    {
        try {
            $t0 = hrtime(true);
            if (self::acik()) {
                self::yaz($yol, $yontem, (int) (http_response_code() ?: 200));
            }
            self::$sonSureMs = (hrtime(true) - $t0) / 1e6;
            Depo::firsatAktarim();
        } catch (\Throwable) {
            // ziyaretçi kaydı sayfayı asla bozmaz
        }
    }

    /**
     * Kuyruk satırını yazar (istek bağlamındaki $_SERVER'dan). Alanlar: t zaman, ip, z günlük özet, m yöntem (G/P), y yol, d durum,
     * ua, k dış kaynak alan adı, s motor (Referer motor vermediyse tanınan yapay zekâ utm_source'u; Cozumleyici::giris), l Accept-Language var mı, dl birincil dil, r site içi Referer YOLU (sorgusuz; dış Referer'da
     * boş), ic yönetici (VE_IC imzası geçerli) + ia yönetici izi (IcTrafik::istektekiIz), sf Sec-Fetch başlığı (1 var / 0 yok; HTTP'de tarayıcı göndermediği için yazılmaz).
     */
    public static function yaz(string $yol, string $yontem, int $durum): bool
    {
        if (self::icCizim()) {
            return false;
        }
        $ip = Request::clientIp();
        $ua = substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 400);
        $ref = (string) ($_SERVER['HTTP_REFERER'] ?? '');
        $host = (string) ($_SERVER['HTTP_HOST'] ?? '');
        [$kaynak, $motor, $icOnceki] = Cozumleyici::giris($ref, $host, Request::basePath(), $_GET['utm_source'] ?? null);
        $al = trim((string) ($_SERVER['HTTP_ACCEPT_LANGUAGE'] ?? ''));
        $dil = Kimlik::dil($al);
        $an = microtime(true);
        $satir = [
            't' => round($an, 3),
            'ip' => $ip,
            'z' => self::ozet($ip, $ua, date('Y-m-d', (int) $an), $dil),
            'm' => $yontem === 'POST' ? 'P' : 'G',
            'y' => $yol,
            'd' => $durum,
            'ua' => $ua,
            'k' => $kaynak,
            's' => $motor,
            'l' => $al !== '' ? 1 : 0,
            'dl' => $dil,
            'r' => $icOnceki,
        ];
        if (($ia = IcTrafik::istektekiIz()) !== null) {
            $satir['ic'] = 1;
            $satir['ia'] = $ia; // "<yönetici id>.<parola izi>"; aktarımda yönetici kaydıyla denetlenir (imza yazılmaz)
        }
        if (Request::isHttps()) {
            $satir['sf'] = isset($_SERVER['HTTP_SEC_FETCH_MODE']) || isset($_SERVER['HTTP_SEC_FETCH_DEST']) ? 1 : 0;
        }
        $dizin = self::dizin();
        if (!is_dir($dizin)) {
            @mkdir($dizin, 0770, true);
        }
        $dosya = $dizin . '/kuyruk-' . date('YmdHi', (int) $an) . '.jsonl';
        if (@filesize($dosya) > self::DAKIKA_TAVAN) {
            return false;
        }
        $json = json_encode($satir, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
        if ($json === false || @file_put_contents($dosya, $json . "\n", FILE_APPEND | LOCK_EX) === false) {
            return false;
        }
        self::$sonSatir = $satir;
        return true;
    }

    /** Çerezsiz günlük ziyaretçi özeti (Kimlik::ozet): HMAC-SHA256(IP-anahtarı | UA-ailesi | birincil dil, o günün tuzu), 16 hane. */
    public static function ozet(string $ip, string $ua, string $gun, string $dil = ''): string
    {
        return Kimlik::ozet($ip, $ua, $dil, self::tuz($gun));
    }

    /** Günün tuzu (yoksa rastgele üretilir; yarışta ilk yazan kazanır). */
    public static function tuz(string $gun): string
    {
        static $bellek = [];
        if (isset($bellek[$gun])) {
            return $bellek[$gun];
        }
        $dizin = self::dizin();
        $f = $dizin . '/tuz-' . $gun;
        $t = @file_get_contents($f);
        if ($t === false || strlen($t) !== 32) {
            if (!is_dir($dizin)) {
                @mkdir($dizin, 0770, true);
            }
            $h = @fopen($f, 'x');
            if ($h !== false) {
                fwrite($h, random_bytes(32));
                fclose($h);
                @chmod($f, 0600);
                // Yeni günün ilk isteği: önceki günlerin tuzlarını hemen imha et (KVKK metni: "gün bitince imha")
                Depo::tuzTemizle();
            } else {
                usleep(2000); // başka istek o an yazıyor
            }
            $t = @file_get_contents($f);
            if ($t === false || strlen($t) !== 32) {
                // Depolama yazılamıyor: kalıcı olmayan (yalnız bu süreç) tuz — tekil sayım bozulur ama IP'ye geri dönülemez
                $t = random_bytes(32);
            }
        }
        return $bellek[$gun] = $t;
    }

    /** Testler: kapanış planını sıfırla. */
    public static function sifirla(): void
    {
        self::$kayitli = false;
        self::$sonSatir = null;
    }
}
