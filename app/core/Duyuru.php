<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Site duyurusu: üst bilginin altında, belirli bir zaman aralığında görünen tek şerit (kandil, bayram, genel bilgi).
 * Kayıtlar `duyurular` tablosunda, Yönetim → Duyurular'dan yönetilir. Saatler Europe/Istanbul yerel saatidir (bootstrap).
 *
 * Seçim: yayında (is_active) ve baslangic <= şimdi < bitis olan, kapsamı sayfaya uyan kayıtlardan en geç başlayanı; aynı anda
 * en çok bir şerit. Aralık her istekte şimdiki saatle denetlenir; önbellekte yalnız kayıt listesi durur, bu yüzden bitiş saatinde
 * şerit kendiliğinden kalkar (sayfa önbelleği yok; tarayıcı önbelleği için bkz. onbellekSuresi).
 *
 * Kapatma: ziyaretçi şeridi kapatırsa jeton (kimlik + son düzenleme özeti) tarayıcının yerel deposuna yazılır; tema.js ilk boyamadan
 * önce <html data-duyuru-kapali> niteliğine taşır, partials/duyuru.php'deki tek kural şeridi gizler (kayma yok). Görünen içerik
 * değişince jeton değişir, şerit yeniden görünür (bkz. jeton).
 */
final class Duyuru
{
    public const TEMALAR = [
        'kandil' => 'Kandil (gece mavisi, altın, kandil simgesi)',
        'bayram' => 'Bayram (gece mavisi, altın, hilal ve yıldız)',
        'genel' => 'Genel (site renkleri, bilgi simgesi)',
    ];
    public const KAPSAMLAR = ['tum' => 'Tüm sayfalar', 'ana' => 'Yalnız ana sayfa'];
    /** Tema → media anahtarı (simge). Genel tema simgesi ikon kümesinden gelir. */
    public const SIMGELER = ['kandil' => 'duyuru-kandil', 'bayram' => 'duyuru-bayram'];
    /** Fotoğraf zeminli duyurular: bağlantı adresi => media anahtarı. Yalnız "genel" temada kullanılır; listede olmayan duyuru düz zeminlidir. */
    public const FONLAR = [
        '/rehber/asgari-ucret-2027-degisen-tutarlar' => 'duyuru-asgari-ucret-2027',
        '/oranlar/zam-ve-oran-tablosu' => 'duyuru-2027-guncelleme',
    ];
    private const CACHE = 'duyurular';
    /** Oturumsuz sayfalarda tarayıcı önbelleği (App::run); şerit başlangıç/bitişine bundan yakınsa süre kısalır. */
    public const ONBELLEK_SN = 300;

    /** @var list<array<string, mixed>>|null */
    private static ?array $kayitlar = null;

    /**
     * Yayındaki ve henüz bitmemiş kayıtlar (önbellekli). Tablo yoksa (migration öncesi) boş liste: site duyurusuz çalışır.
     * @return list<array<string, mixed>>
     */
    public static function kayitlar(): array
    {
        if (self::$kayitlar !== null) {
            return self::$kayitlar;
        }
        return self::$kayitlar = Cache::remember(self::CACHE, 3600, static function (): array {
            try {
                return Database::instance()->fetchAll('SELECT * FROM duyurular WHERE is_active = 1 ORDER BY baslangic DESC, id DESC');
            } catch (\Throwable) {
                return [];
            }
        });
    }

    /**
     * Bu yolda şu an gösterilecek duyuru (yoksa null).
     * @param list<array<string, mixed>>|null $kayitlar test için; null ise veritabanı
     * @return array<string, mixed>|null
     */
    public static function sayfa(string $yol, ?string $simdi = null, ?array $kayitlar = null): ?array
    {
        $simdi ??= date('Y-m-d H:i:s');
        foreach ($kayitlar ?? self::kayitlar() as $d) {
            if ((int) ($d['is_active'] ?? 0) !== 1 || !self::aralikta($d, $simdi)) {
                continue;
            }
            if (($d['kapsam'] ?? 'tum') === 'ana' && $yol !== '/') {
                continue;
            }
            return $d;
        }
        return null;
    }

    /** baslangic <= şimdi < bitis (dizgi karşılaştırması: ikisi de 'Y-m-d H:i:s'). */
    public static function aralikta(array $d, string $simdi): bool
    {
        return (string) $d['baslangic'] <= $simdi && $simdi < (string) $d['bitis'];
    }

    /** Kayıt durumu (panel listesi): yayinda | zamanlandi | bitti | pasif. */
    public static function durum(array $d, ?string $simdi = null): string
    {
        $simdi ??= date('Y-m-d H:i:s');
        if ((int) $d['is_active'] !== 1) {
            return 'pasif';
        }
        if ($simdi < (string) $d['baslangic']) {
            return 'zamanlandi';
        }
        return $simdi < (string) $d['bitis'] ? 'yayinda' : 'bitti';
    }

    /**
     * Oturumsuz sayfanın tarayıcı önbellek süresi: varsayılan ONBELLEK_SN; bir şeridin başlangıcı ya da bitişi daha yakınsa o ana
     * kadar. Böylece şerit bitiş saatinde ziyaretçinin önbelleğinde de en geç o anda kalkar.
     * @param list<array<string, mixed>>|null $kayitlar test için
     */
    public static function onbellekSuresi(?int $simdi = null, ?array $kayitlar = null): int
    {
        $simdi ??= time();
        $sure = self::ONBELLEK_SN;
        foreach ($kayitlar ?? self::kayitlar() as $d) {
            foreach (['baslangic', 'bitis'] as $alan) {
                $t = strtotime((string) $d[$alan]);
                if ($t !== false && $t > $simdi) {
                    $sure = min($sure, $t - $simdi);
                }
            }
        }
        return max(0, $sure);
    }

    /**
     * Kapatma jetonu: kimlik + görünen içeriğin kısa özeti. Metin, bağlantı ya da tema değişirse kapatmış ziyaretçiye yeniden
     * görünür; yalnız saat, kapsam ya da yayında/pasif değişirse görünmez (kapatan bir daha görmez).
     */
    public static function jeton(array $d): string
    {
        $icerik = implode("\n", array_map(static fn (string $k): string => (string) ($d[$k] ?? ''),
            ['baslik', 'ust_baslik', 'metin', 'link_url', 'link_metni', 'tema']));
        return 'd' . (int) $d['id'] . '-' . substr(hash('sha256', $icerik), 0, 8);
    }

    /** Bağlantı adresi yalnız site içi yol (/...) ya da https:// olabilir; değilse boş (bağlantı basılmaz). */
    public static function gecerliLink(string $url): string
    {
        $url = trim($url);
        if ($url === '') {
            return '';
        }
        if (preg_match('~^/(?!/)[^\s<>"\'\\\\]*$~', $url) || preg_match('~^https://[^\s<>"\'\\\\]+$~i', $url)) {
            return $url;
        }
        return '';
    }

    /** 'Y-m-d\TH:i' (datetime-local) ya da 'Y-m-d H:i[:s]' → 'Y-m-d H:i:s'; geçersizse null. */
    public static function saat(string $v): ?string
    {
        $v = str_replace('T', ' ', trim($v));
        foreach (['Y-m-d H:i:s', 'Y-m-d H:i'] as $bicim) {
            $d = \DateTimeImmutable::createFromFormat('!' . $bicim, $v);
            if ($d && $d->format($bicim) === $v) {
                return $d->format('Y-m-d H:i:s');
            }
        }
        return null;
    }

    public static function flush(): void
    {
        self::$kayitlar = null;
        Cache::forget(self::CACHE);
    }
}
