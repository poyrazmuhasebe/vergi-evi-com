<?php
declare(strict_types=1);

namespace App\Tools\Dovizcevirici;

use App\Core\Cache;
use App\Core\Config;
use App\Core\Logger;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Response;
use App\Controllers\ToolController;

/**
 * TCMB gösterge niteliğindeki döviz kurları — sunucu tarafı istemci, ayrıştırıcı ve önbellek.
 * Kullananlar: döviz çevirici (bu modül) ve döviz değerleme aracının "TCMB kurunu doldur" kipi (app/tools/dovizdegerleme).
 *
 * Kaynak: https://www.tcmb.gov.tr/kurlar/YYYYAA/GGAAYYYY.xml (her iş günü ~15.30'da ilan edilen günün dosyası; hafta sonu/tatilde
 * dosya yoktur → 404). Tarayıcı TCMB'ye istek atmaz (CSP connect-src 'self'): kurlar bu sınıfla sunucuda çekilir, istemciye
 * aracın kendi adresinden (/araclar/{slug}/kur) JSON olarak verilir.
 *
 * İki tarih esası:
 *  - 'ilan'    : D günü ilan edilen kurlar (D'nin dosyası; yoksa önceki iş günü).
 *  - 'gecerli' : D günü geçerli olan kurlar = D'den ÖNCEKİ son iş günü ilan edilen (Resmî Gazete'de D günü yayımlanan) kurlar.
 *                VUK 280 değerlemesinde kullanılan kurlar budur: 590 s. VUK GT'deki 31.12.2025 kurları (USD döviz alış 42,8623)
 *                TCMB'nin 30.12.2025 dosyasıyla aynıdır.
 *
 * Güvenlik: adres yalnız doğrulanmış tarihten kurulur (sabit https://www.tcmb.gov.tr, yönlendirme izlenmez, yalnız HTTPS), yanıt ≤256 KB,
 * önce IPv4, bağlantı ya da sertifika hatasında aynı süre içinde bir kez IPv6 (agdanAl; sertifika doğrulaması hep açık), zaman aşımı istek başına 8 sn (bağlantı 5 sn; OG istemcisiyle aynı
 * sınırlar) ve çağrı başına toplam 12 sn (TCMB'de TLS el sıkışması ~3,1 sn: geri gün taraması turlarla, tur içi paralel); XML yalnız UTF-8 / ISO-8859-9 kodlamada
 * kabul edilir (UTF-16 ile DOCTYPE süzgecinin atlanması önlenir), DOCTYPE/ENTITY reddedilir, LIBXML_NONET, varlık genişletme yok.
 * Tarih: YYYY-AA-GG, takvimde geçerli, 16.04.1996 (TCMB XML arşivinin ilk günü) ile bugün arası; gelecek tarih reddedilir.
 * 2005 öncesi kurlar eski TL'dir (TRL): 5083 s. Kanun md. 2 uyarınca 1.000.000'a bölünerek bugünkü TL'ye çevrilir.
 * Önbellek (App\Core\Cache, storage/cache): bulunan gün kalıcı; dosyası olmayan ya da boş (kur satırı olmayan, ör. 17.08.1999) geçmiş gün
 * 30 gün, bugün 30 dk (15.00–16.30 ilan aralığında 5 dk). Son başarılı kur tablosu ise önbellekte DEĞİL, kalıcı yedektedir
 * (storage/kur/tcmb-son.json, atomik yazım; yedekDosyasi): Cache::clear (yayın, OG, panel kaydı) ve yayindaki storage/cache
 * temizliği onu silmez. TCMB'ye ulaşılamazsa yalnız güncel tarihler için açık uyarıyla kullanılır; oran sayfası ({{tablo:doviz-kurlari}},
 * sayfa()) yalnız bu yedekten okur, TCMB'yi beklemez (yedeği saatlik bakım cron'u besler: onceden()). Asla kur uydurulmaz.
 * Dışa giden istek sınırı: site genelinde dakikada 120 (RateLimit); önbellekte olmayan GEÇMİŞ günler için ayrıca IP başına dakikada 10 ağa çıkan sorgu
 * (çok sorgu atan tek istemci ortak sınırı tüketip herkesi "alınamadı"ya düşüremesin; istenen tarih bugün/dün ise — 'gecerli' esasında da — muaf;
 * aşımda 'sinir' durumu ve açık mesaj). Aynı tarihe eşzamanlı istekler dosya kilidiyle tek dış isteğe iner (bekleyen işçi kilit açılınca
 * önbellekten okur); ağ hatası alınan gün 60 sn negatif önbellekte kalır (php-fpm işçisi her istekte 12 sn tutulmasın). Test kipinde (Config::isTest) ağa çıkılmaz: dev/tests/dovizcevirici-fikstur/.
 */
final class TcmbKur
{
    public const ADRES = 'https://www.tcmb.gov.tr/kurlar/';
    public const HOST = 'www.tcmb.gov.tr';
    /** TCMB XML arşivinin ilk dosyası (16.04.1996; daha öncesi 404). */
    public const ILK_TARIH = '1996-04-16';
    /** 5083 s. Kanun: 01.01.2005'ten önceki kurlar TRL (1.000.000 TRL = 1 YTL). */
    public const YTL_GECIS = '2005-01-01';
    public const TRL_BOLEN = 1000000;
    /** İstek başına süre sınırları — App\Core\Guncelleme\Istemci ile aynı (ZAMAN_ASIMI 8, BAGLANTI_ZAMAN_ASIMI 5). */
    public const ZAMAN_ASIMI = 8;
    public const BAGLANTI_ASIMI = 5;
    /**
     * Diğer adres ailesiyle (IPv4 ↔ IPv6) yeniden denenen curl hataları: 6 ad çözülemedi, 7 bağlanılamadı, 28 zaman aşımı, 35 TLS el
     * sıkışması, 60 sertifika doğrulanamadı. TCMB'nin iki adresi farklı sunuculara çıkıyor; biri ara sertifikayı göndermeyebiliyor.
     */
    public const YEDEK_HATALARI = [6, 7, 28, 35, 60];
    /** IPv4 başarısız olunca bu süre (sn) boyunca önce IPv6 denenir: her turda ölü yola yeniden zaman harcanmaz. */
    public const IPV6_ONCE_TTL = 1800;
    /** Aynı nedenli alınamadı kaydı bu süre (sn) içinde yalnız bir kez ERROR yazılır, tekrarları INFO olur (panel sayısı şişmesin). */
    public const HATA_KAYIT_ARALIGI = 21600;
    /**
     * Çağrı başına (geri gün taraması dahil) toplam süre; kalan süre her isteğin zaman aşımına yansıtılır. TCMB'de TLS el sıkışması
     * ~3,1 sn ve sunucu bağlantıyı 2 istekte bir kapatıyor: tarama turlarla (TUR_BOYUTLARI) yapılır, bayram zinciri 3 tur ≈ 9,6 sn
     * (9 günlük zincir de 3 turda: son sığan tur kalan günlerin hepsini sorar).
     */
    public const TOPLAM_SURE = 12;
    /**
     * Sayfa çizimi sırasında (oran sayfası {{tablo:doviz-kurlari}}) en çok bekleme (sn) — YALNIZ kalıcı yedek yokken (sayfa()). Güncel
     * kurlar bakım cron'unda (app/cli/bakim.php → onceden()) çekilip yedeğe yazılır; yedek varken sayfa TCMB'ye hiç çıkmaz. TCMB'de TLS
     * el sıkışması ~3,1 sn olduğundan bu bütçe çoğu zaman yetmez (yedek yokken "ulaşılamadı" notu).
     */
    public const SAYFA_SURE = 2;
    /**
     * Kalıcı yedeğin "son kontrol" anı (TCMB'den bugünün ilan esasının başarıyla doğrulandığı an) bu kadar saniyeden eskiyse oran sayfası
     * tabloyu bayat sayar ve tarihli uyarı basar. Bakım cron'u saatte bir (:17) çalışır: bir çalışmanın kaçırılması uyarı doğurur.
     */
    public const YEDEK_TAZE = 7200;
    /** Aynı tablo için son kontrol anı en çok bu sıklıkla (sn) yeniden yazılır. */
    public const YEDEK_YAZ_ARALIGI = 300;
    /**
     * Geri gün taraması: tur başına (paralel) istenen gün sayısı — 1 (istenen gün), 2 (hafta sonu), 4 (bayram), 6 (kalan).
     * Bir tur daha sığmayacaksa (kalan süre − en uzun tur < MIN_TUR_SURESI) o tur kalan günlerin hepsini ister: gerçek ağda
     * (tur ~3,1 sn) 3. tur 4.–13. günleri birlikte sorar, 9 günlük dosyasız zincir (Kurban 2010) de ≈9,6 sn'de çözülür.
     */
    public const TUR_BOYUTLARI = [1, 2, 4, 6];
    /** Bir turun başlaması için gereken en az kalan süre (sn; TCMB TLS el sıkışması ~3,1 sn). Yetmezse "zaman" hatası, kur uydurulmaz. */
    public const MIN_TUR_SURESI = 4;
    /** Ağ hatası / 5xx / bozuk yanıt alınan günün kısa süreli negatif önbelleği (sn): art arda istekler işçiyi 12 sn tutmasın. */
    public const NEGATIF_TTL = 60;
    /** Tarih kilidi yuva sayısı (storage/cache/tcmbkur_kilit_N.lock; aynı tarihe eşzamanlı istekler tek dış isteğe iner). */
    public const KILIT_YUVASI = 32;
    public const MESAJ_HATA = 'TCMB kurları şu an alınamadı. Lütfen biraz sonra yeniden deneyin; kur tahmin edilmez.';
    public const MESAJ_ZAMAN = 'TCMB yanıtı süre sınırı içinde tamamlanamadı (uzun tatil zinciri olabilir). Taranan günler kaydedildi; '
        . 'yeniden denediğinizde sonuç daha hızlı gelir. Kur tahmin edilmez.';
    public const MESAJ_SINIR = 'Kısa sürede çok sayıda geçmiş tarih sorguladınız; bir dakika sonra yeniden deneyin.';
    public const MESAJ_YOGUN = 'Şu an çok sayıda kur sorgusu var; bir dakika sonra yeniden deneyin. Kur tahmin edilmez.';
    public const AZAMI_BOYUT = 262144;
    /** Bayram + hafta sonu zinciri (en uzun 9 gün) için geriye bakılan takvim günü. */
    public const GERI_GUN = 12;
    public const BUGUN_TTL = 1800;
    /** Bugünün dosyası 15.00–16.30 (TCMB ilan aralığı) arasında yoksa yalnız bu kadar önbellekte kalır. */
    public const ILAN_ARALIGI_TTL = 300;
    public const YOK_TTL = 2592000;
    public const DIS_SINIR = 120;
    /**
     * Site geneli dış istek kotasından yalnız güncel kur (istenen tarih bugün/dün) için ayrılan pay (dakikada; DIS_SINIR'ın %25'i).
     * Geçmiş günler aynı sayaçta en çok DIS_SINIR − BUGUN_PAYI'na kadar ilerler; kalan pay geçmiş tarih yağmurunda da bugünün kuruna kalır.
     */
    public const BUGUN_PAYI = 30;
    /**
     * Aynı anda TCMB'ye çıkan işçi (php-fpm) sayısı üst sınırı (flock yuvaları storage/cache/tcmbkur_yuva_N.lock). Yuvalar doluysa
     * beklenmez, "yoğun" yanıtı döner: her dış istek bir işçiyi en çok TOPLAM_SURE tutar, havuz (pm.max_children) tükenmesin.
     */
    public const ESZAMANLI_DIS = 2;
    /** Önbellekte olmayan geçmiş günler için IP başına dakikada ağa çıkan sorgu (gun() çağrısı). */
    public const IP_DIS_SINIR = 10;
    /** Kur türü → [XML alanı, etiket]. */
    public const TURLER = [
        'doviz_alis' => ['ForexBuying', 'Döviz alış'],
        'doviz_satis' => ['ForexSelling', 'Döviz satış'],
        'efektif_alis' => ['BanknoteBuying', 'Efektif alış'],
        'efektif_satis' => ['BanknoteSelling', 'Efektif satış'],
    ];
    public const ESASLAR = ['ilan', 'gecerli'];

    /** @var null|\Closure(string): array{0:int,1:string} test/sahte istemci: adres → [HTTP kodu (0 = ağ hatası), gövde] */
    private static ?\Closure $istemci = null;
    private static ?int $simdi = null;
    /** Son çağrıda yapılan dış istek sayısı (test). */
    public static int $istekSayisi = 0;
    /** Son çağrıda ağa çıkan tur sayısı (test). */
    public static int $turSayisi = 0;
    /** @var null|\Closure(): float sahte saat (test) */
    private static ?\Closure $saat = null;
    /** @var null|\Closure(): bool sahte IP sınırı (test) */
    private static ?\Closure $ipSiniriTest = null;

    /** Sahte istemci (test); null → gerçek istemci (test kipinde fikstür klasörü). */
    public static function istemciAyarla(?\Closure $f): void
    {
        self::$istemci = $f;
    }

    /** Sabit "şimdi" (test); null → gerçek saat. */
    public static function simdiAyarla(?int $ts): void
    {
        self::$simdi = $ts;
    }

    public static function simdi(): int
    {
        return self::$simdi ?? time();
    }

    public static function bugun(): string
    {
        return (new \DateTimeImmutable('@' . self::simdi()))->setTimezone(new \DateTimeZone('Europe/Istanbul'))->format('Y-m-d');
    }

    /** Tarih hatası (sırayla ilk), geçerliyse null. */
    public static function tarihHatasi(string $iso): ?string
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $iso, $m) || !checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            return 'Kur tarihini GG.AA.YYYY biçiminde seçin.';
        }
        if ($iso < self::ILK_TARIH) {
            return 'TCMB kur arşivi 16.04.1996\'da başlar; daha eski bir tarih seçilemez.';
        }
        if ($iso > self::bugun()) {
            return 'Gelecek tarihin kuru yoktur; bugün ya da daha eski bir tarih seçin.';
        }
        return null;
    }

    public static function dmy(string $iso): string
    {
        return preg_match('/^\d{4}-\d{2}-\d{2}$/D', $iso) ? substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4) : '';
    }

    private static function gunEkle(string $iso, int $n): string
    {
        return (new \DateTimeImmutable($iso . ' 12:00:00', new \DateTimeZone('Europe/Istanbul')))->modify(($n >= 0 ? '+' : '') . $n . ' day')->format('Y-m-d');
    }

    /**
     * İstenen tarihin kurları.
     * @param 'ilan'|'gecerli' $esas
     * durum: ok | eski (TCMB'ye ulaşılamadı, güncel tarihte önbellekteki son kur) | yok | hata (ağ/süre) | sinir (IP başına geçmiş gün
     * sınırı; JSON 429) | yogun (site geneli dış istek sınırı — geçmiş günde BUGUN_PAYI ayrılmış —, eşzamanlı dış istek yuvaları dolu ya da aynı tarihin
     * kilidi süre içinde açılmadı; JSON 503 + Retry-After).
     * @return array{durum: 'ok'|'eski'|'yok'|'hata'|'sinir'|'yogun', istenen: string, esas: string, tarih: ?string, bulten: string, trl: bool,
     *   kurlar: array<string, array{birim:int, isim:string, doviz_alis:?float, doviz_satis:?float, efektif_alis:?float, efektif_satis:?float}>,
     *   notlar: string[], mesaj: ?string}
     * @throws \InvalidArgumentException geçersiz tarih (tarihHatasi metni)
     */
    public static function gun(string $iso, string $esas = 'ilan', int $toplamSure = self::TOPLAM_SURE): array
    {
        $toplamSure = max(1, min(self::TOPLAM_SURE, $toplamSure));
        // Kısa bütçede (sayfa çizimi, SAYFA_SURE) "bir tur daha sığar mı" eşiği bütçenin yarısı: ilk tur her zaman denenir, istek
        // zaman aşımı kalan süreyle sınırlıdır (getirCoklu). Tam bütçede eski kural (MIN_TUR_SURESI) aynen geçerli.
        $minTur = $toplamSure < self::MIN_TUR_SURESI ? $toplamSure / 2 : (float) self::MIN_TUR_SURESI;
        $h = self::tarihHatasi($iso);
        if ($h !== null) {
            throw new \InvalidArgumentException($h);
        }
        $esas = in_array($esas, self::ESASLAR, true) ? $esas : 'ilan';
        self::$istekSayisi = 0;
        $bos = ['istenen' => $iso, 'esas' => $esas, 'tarih' => null, 'bulten' => '', 'trl' => false, 'kurlar' => [], 'notlar' => [], 'mesaj' => null];
        $bugun = self::bugun();
        $bas = $esas === 'gecerli' ? self::gunEkle($iso, -1) : $iso;
        self::$turSayisi = 0;
        $baslangic = self::an();
        /** @var null|'ag'|'zaman'|'sinir'|'yogun' $sorun ağa çıkılamadı / yanıt alınamadı (kur uydurulmaz) */
        $sorun = null;
        $dun = self::gunEkle($bugun, -1);
        $gunler = [];
        for ($i = 0, $d = $bas; $i <= self::GERI_GUN && $d >= self::ILK_TARIH; $i++, $d = self::gunEkle($d, -1)) {
            $gunler[] = $d;
        }
        /** @var array<string, array|'yok'|'hata'> $bilinen bu çağrıda alınan sonuçlar */
        $bilinen = [];
        $durum = static function (string $d) use (&$bilinen): array|string|null {
            if (isset($bilinen[$d])) {
                return $bilinen[$d];
            }
            $k = str_replace('-', '', $d);
            $c = Cache::get('tcmbkur_g_' . $k);
            if (is_array($c) && isset($c['tarih'], $c['kurlar'])) {
                return $c;
            }
            $yok = Cache::get('tcmbkur_y_' . $k); // değer: geçerlilik sonu (simdi() saatiyle; test saati de geçerli)
            if (is_int($yok) && $yok > self::simdi()) {
                return 'yok';
            }
            $hata = Cache::get('tcmbkur_h_' . $k); // kısa süreli negatif önbellek (ağ hatası / 5xx / bozuk yanıt)
            return is_int($hata) && $hata > self::simdi() ? 'hata' : null;
        };
        $kilit = null;
        $yuva = null;
        $ipBakildi = false;
        $enUzunTur = 0.0;
        try {
            for ($tur = 0; ; $tur++) {
                // Sırayla yürü: ilk bulunan gün sonuçtur; bilinmeyen günler bu turda (paralel) istenir.
                $istenecek = [];
                $kalan = $toplamSure - (self::an() - $baslangic);
                $boyut = self::TUR_BOYUTLARI[min($tur, count(self::TUR_BOYUTLARI) - 1)];
                if ($enUzunTur > 0 && $kalan - $enUzunTur < $minTur) {
                    // Bu turdan sonra bir tur daha sığmayacak (uzun bayram zinciri, ör. Kurban 2010: 9 gün dosyasız): kalan günlerin hepsi bu turda.
                    $boyut = PHP_INT_MAX;
                }
                foreach ($gunler as $d) {
                    $s = $durum($d);
                    if (is_array($s)) {
                        if ($istenecek === []) {
                            if ($esas === 'ilan' && $iso === $bugun) {
                                // Bugünden geriye yürüyüş tamamlandı: bu tablo şu an ilan edilmiş en son kurdur (yedeğin "son kontrol" anı)
                                self::yedekYaz($s, true);
                            }
                            return self::sonuc($s, $iso, $esas, 'ok');
                        }
                        break; // önceki bilinmeyen günler önce sorulur
                    }
                    if ($s === 'hata') {
                        if ($istenecek === []) {
                            $sorun = 'ag';
                            break 2;
                        }
                        break;
                    }
                    if ($s === null) {
                        $istenecek[] = $d;
                        if (count($istenecek) >= $boyut) {
                            break;
                        }
                    }
                }
                if ($istenecek === []) {
                    break; // hepsi "yok"
                }
                if (!$ipBakildi) {
                    $ipBakildi = true;
                    if (!self::ipSiniri($iso < $dun)) {
                        $sorun = 'sinir';
                        break;
                    }
                }
                if ($kilit === null) {
                    // Aynı tarih için eşzamanlı istekler tek dış isteğe iner: kilidi alan sorar, bekleyen kilit açılınca önbellekten okur.
                    $kilit = self::kilitAl($bas, $baslangic, $bekledi, $toplamSure, $minTur);
                    if ($kilit === null) {
                        $sorun = 'yogun';
                        break;
                    }
                    if ($bekledi) {
                        $tur = -1; // başka işçi bu günleri sordu: önbellekten yeniden değerlendir
                        continue;
                    }
                    $kalan = $toplamSure - (self::an() - $baslangic);
                }
                if ($kalan < $minTur) {
                    $sorun = 'zaman'; // TCMB'de bir tur ~3,1 sn: başlasa da tamamlanamaz
                    break;
                }
                if ($yuva === null) {
                    $yuva = self::yuvaAl();
                    if ($yuva === null) {
                        $sorun = 'yogun'; // ESZAMANLI_DIS işçi zaten TCMB'yi bekliyor
                        break;
                    }
                }
                // Geçmiş günler kotanın yalnız DIS_SINIR − BUGUN_PAYI kadarını kullanabilir (aynı sayaç); güncel kur tamamını.
                $disSinir = $iso < $dun ? self::DIS_SINIR - self::BUGUN_PAYI : self::DIS_SINIR;
                foreach ($istenecek as $d) {
                    if (!RateLimit::hit('tcmb-kur-dis-istek', $disSinir, 60)) {
                        $sorun = 'yogun';
                        break 2;
                    }
                }
                $turBas = self::an();
                $yanitlar = self::getirCoklu(array_map(self::adres(...), $istenecek), (int) ceil($kalan));
                self::$turSayisi++;
                $enUzunTur = max($enUzunTur, self::an() - $turBas);
                foreach ($istenecek as $j => $d) {
                    $k = str_replace('-', '', $d);
                    [$kod, $govde] = $yanitlar[$j];
                    if ($kod === 200 && self::bosDosya($govde, $d)) {
                        // TCMB o gün dosya yayımlamış ama kur satırı yok (ör. 17.08.1999): kalıcı durum → "kur yok" gibi önceki iş gününe geçilir.
                        Cache::set('tcmbkur_b_' . $k, 1, self::YOK_TTL);
                        $kod = 404;
                    }
                    if ($kod === 200) {
                        $v = self::ayristir($govde, $d);
                        if ($v === null) {
                            Logger::error('TCMB kur dosyası ayrıştırılamadı.', ['tarih' => $d]);
                            $bilinen[$d] = 'hata';
                            Cache::set('tcmbkur_h_' . $k, self::simdi() + self::NEGATIF_TTL, self::NEGATIF_TTL);
                            continue;
                        }
                        Cache::set('tcmbkur_g_' . $k, $v, 0);
                        self::yedekYaz($v, false);
                        $bilinen[$d] = $v;
                    } elseif ($kod === 404) {
                        $ttl = $d >= $bugun ? self::bugunTtl() : self::YOK_TTL;
                        Cache::set('tcmbkur_y_' . $k, self::simdi() + $ttl, $ttl);
                        $bilinen[$d] = 'yok';
                    } else {
                        self::hataYaz($d, $kod, (string) ($yanitlar[$j][2] ?? ''));
                        $bilinen[$d] = 'hata';
                        Cache::set('tcmbkur_h_' . $k, self::simdi() + self::NEGATIF_TTL, self::NEGATIF_TTL);
                    }
                }
            }
        } finally {
            foreach ([$kilit, $yuva] as $fh) {
                if (is_resource($fh)) {
                    flock($fh, LOCK_UN);
                    fclose($fh);
                }
            }
        }
        if ($sorun === 'sinir') {
            return ['durum' => 'sinir', 'mesaj' => self::MESAJ_SINIR] + $bos;
        }
        if ($sorun !== null) {
            // Yalnız güncel kur istenirken (bugün / dün) kalıcı yedekteki son başarılı kur, açık uyarıyla
            $son = self::yedek()['tablo'] ?? null;
            if ($iso >= $dun && is_array($son) && $son['tarih'] <= $bas) {
                $r = self::sonuc($son, $iso, $esas, 'eski');
                array_unshift($r['notlar'], 'TCMB\'ye şu an ulaşılamadı. Önbellekteki son kur (' . self::dmy($son['tarih']) . ' tarihli) gösteriliyor; '
                    . 'bu tarihten sonra yeni kur ilan edilmiş olabilir.');
                return $r;
            }
            return match ($sorun) {
                'yogun' => ['durum' => 'yogun', 'mesaj' => self::MESAJ_YOGUN] + $bos,
                'zaman' => ['durum' => 'hata', 'mesaj' => self::MESAJ_ZAMAN] + $bos,
                default => ['durum' => 'hata', 'mesaj' => self::MESAJ_HATA] + $bos,
            };
        }
        return ['durum' => 'yok', 'mesaj' => self::dmy($iso) . ' ve önceki ' . self::GERI_GUN . ' gün için TCMB kur dosyası bulunamadı.'] + $bos;
    }

    /**
     * Oran sayfası ({{tablo:doviz-kurlari}}) için bugünün ilan esasındaki kurlar — TCMB'ye ÇIKMADAN, yalnız kalıcı yedekten.
     * Yedeği saatlik bakım cron'u (onceden) tazeler. Son kontrol YEDEK_TAZE'den eskiyse durum 'eski' ve tarihli uyarı; değilse 'ok' ve
     * nötr "son kontrol" notu. Yedek yoksa (ilk kurulum, yedek dosyası silinmiş) eski davranış: en çok SAYFA_SURE sn TCMB denenir.
     * @return array gun() ile aynı biçim
     */
    public static function sayfa(): array
    {
        $bugun = self::bugun();
        $y = self::yedek();
        if ($y === null || $y['tablo']['tarih'] > $bugun) {
            return self::gun($bugun, 'ilan', self::SAYFA_SURE);
        }
        $r = self::sonuc($y['tablo'], $bugun, 'ilan', 'ok');
        $dmy = self::dmy($y['tablo']['tarih']);
        if ($y['kontrol'] <= self::simdi() - self::YEDEK_TAZE) {
            // "Bugünün kurları henüz ilan edilmedi" notu bayat veride doğrulanamaz: yerine tarihli uyarı
            $r['durum'] = 'eski';
            $r['notlar'] = array_values(array_filter($r['notlar'], static fn (string $n): bool => str_starts_with($n, '2005 öncesi')));
            array_unshift($r['notlar'], 'TCMB\'den güncel kur alınamadı'
                . ($y['kontrol'] > 0 ? ' (son başarılı kontrol ' . self::tarihSaat($y['kontrol']) . ')' : '')
                . '. Son başarılı kur tablosu (' . $dmy . ' tarihli) gösteriliyor; bu tarihten sonra yeni kur ilan edilmiş olabilir.');
            return $r;
        }
        $r['notlar'][] = 'Kurlar TCMB\'den saatte bir alınır; son kontrol ' . self::tarihSaat($y['kontrol']) . '.';
        return $r;
    }

    /** Unix zamanı → "GG.AA.YYYY SS:DD" (İstanbul). */
    private static function tarihSaat(int $ts): string
    {
        return (new \DateTimeImmutable('@' . $ts))->setTimezone(new \DateTimeZone('Europe/Istanbul'))->format('d.m.Y H:i');
    }

    /** Kalıcı yedek dosyası (önbellek klasörü DIŞINDA; test koşusunda test önbellek klasörünün altında). */
    public static function yedekDosyasi(): string
    {
        return STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() . '/kur' : '/kur') . '/tcmb-son.json';
    }

    /**
     * Kalıcı yedek: son başarılı kur tablosu ve son kontrol anı (0 = bugünün ilanı henüz doğrulanmadı). Bozuk/eksik dosya → null.
     * @return null|array{tablo: array{tarih:string, bulten:string, trl:bool, kurlar:array}, kontrol: int}
     */
    public static function yedek(): ?array
    {
        $f = self::yedekDosyasi();
        $raw = is_file($f) ? @file_get_contents($f) : false;
        $d = is_string($raw) && strlen($raw) <= self::AZAMI_BOYUT ? json_decode($raw, true) : null;
        $t = is_array($d) ? ($d['tablo'] ?? null) : null;
        if (!is_array($t) || !is_string($t['tarih'] ?? null) || !preg_match('/^\d{4}-\d{2}-\d{2}$/D', $t['tarih'])
            || !is_array($t['kurlar'] ?? null) || $t['kurlar'] === []) {
            return null;
        }
        return ['tablo' => ['tarih' => $t['tarih'], 'bulten' => (string) ($t['bulten'] ?? ''), 'trl' => (bool) ($t['trl'] ?? false), 'kurlar' => $t['kurlar']],
            'kontrol' => is_int($d['kontrol'] ?? null) ? $d['kontrol'] : 0];
    }

    /**
     * Yedeği günceller: tablo, yedektekinden eski değilse yazılır; $dogrulandi → son kontrol = şimdi (bugünden geriye yürüyüşle ilan edilmiş
     * en son kur doğrulandı).
     * Atomik: geçici dosya + rename. Gölge kipinde (App\Core\Cache::golgede) yazılmaz; yazılamazsa hizmet kesilmez.
     */
    private static function yedekYaz(array $v, bool $dogrulandi): void
    {
        if (Cache::golgede()) {
            return;
        }
        $eski = self::yedek();
        if ($eski !== null && $eski['tablo']['tarih'] > $v['tarih']) {
            return;
        }
        // Doğrulanmamış (ör. geçmiş tarih sorgusunda gelen) daha yeni tablo önceki kontrol anını korur: o an bilinen en son kurdan eski değil.
        $kontrol = $dogrulandi ? self::simdi() : ($eski['kontrol'] ?? 0);
        if ($eski !== null && $eski['tablo']['tarih'] === $v['tarih']
            && ($eski['kontrol'] === $kontrol || ($dogrulandi && $eski['kontrol'] > self::simdi() - self::YEDEK_YAZ_ARALIGI))) {
            return; // değişiklik yok ya da kontrol anı zaten yeni (önbellekten yanıtlanan her istekte dosya yeniden yazılmasın)
        }
        $f = self::yedekDosyasi();
        $dir = dirname($f);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $json = json_encode(['tablo' => ['tarih' => $v['tarih'], 'bulten' => $v['bulten'], 'trl' => $v['trl'], 'kurlar' => $v['kurlar']],
            'kontrol' => $kontrol], JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION);
        $tmp = $f . '.' . getmypid() . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if ($json === false || @file_put_contents($tmp, $json) !== strlen($json) || !@rename($tmp, $f)) {
            @unlink($tmp);
            Logger::error('TCMB kur yedeği yazılamadı.', ['dosya' => 'storage/kur/tcmb-son.json']);
        }
    }

    /**
     * Bakım cron'u: güncel kurları (bugün ilan ve bugün geçerli esasları) tam süre bütçesiyle önceden önbelleğe alır ve kalıcı yedeği
     * (son kontrol anıyla) tazeler; oran sayfası (sayfa()) çizimde TCMB'yi beklemez. @return array<string, string> esas => durum
     */
    public static function onceden(): array
    {
        // Ziyaretçi isteklerinden kalan kısa negatif önbellek (ağ hatası, NEGATIF_TTL) cron'u durdurmaz: tam bütçeyle yeniden denenir
        // (yoksa yedek kısa bir ağ hatası yüzünden bir saat daha doğrulanmadan kalırdı).
        for ($i = 0, $d = self::bugun(); $i <= self::GERI_GUN + 1; $i++, $d = self::gunEkle($d, -1)) {
            Cache::forget('tcmbkur_h_' . str_replace('-', '', $d));
        }
        $out = [];
        foreach (self::ESASLAR as $esas) {
            try {
                $out[$esas] = self::gun(self::bugun(), $esas)['durum'];
            } catch (\Throwable $e) {
                $out[$esas] = 'hata';
            }
        }
        return $out;
    }

    /** Geçen süre ölçümü için saat (sn); test sahte saati verebilir. */
    private static function an(): float
    {
        return self::$saat !== null ? (float) (self::$saat)() : microtime(true);
    }

    /** Sahte saat (test; geçen süre ve tur bütçesi); null → microtime(true). */
    public static function saatAyarla(?\Closure $f): void
    {
        self::$saat = $f;
    }

    /** Tarih kilidinin dosyası (sınırlı sayıda yuva: tarih özetinden; çakışan iki tarih yalnız sıraya girer). */
    public static function kilitDosyasi(string $bas): string
    {
        $dir = STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() : '/cache');
        return $dir . '/tcmbkur_kilit_' . (crc32($bas) % self::KILIT_YUVASI) . '.lock';
    }

    /**
     * Tarih kilidini alır. Başka işçi tutuyorsa kilit açılana dek (toplam süre bütçesi içinde) bekler; $bekledi = true olur.
     * Kilit dosyası açılamazsa hizmet kesilmez (true: kilitsiz devam).
     * @param-out bool $bekledi
     * @return resource|true|null null → süre doldu (yoğunluk)
     */
    private static function kilitAl(string $bas, float $baslangic, ?bool &$bekledi, int $toplamSure = self::TOPLAM_SURE, float $minTur = self::MIN_TUR_SURESI): mixed
    {
        $bekledi = false;
        $dir = dirname(self::kilitDosyasi($bas));
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $fh = @fopen(self::kilitDosyasi($bas), 'c');
        if ($fh === false) {
            return true; // depolama yazılamıyor: kilitsiz devam
        }
        while (!flock($fh, LOCK_EX | LOCK_NB)) {
            $bekledi = true;
            if ($toplamSure - (self::an() - $baslangic) < $minTur) {
                fclose($fh);
                return null;
            }
            usleep(self::$saat !== null ? 1000 : 100000);
        }
        return $fh;
    }

    /** Eşzamanlı dış istek yuvasının kilit dosyası (0 … ESZAMANLI_DIS − 1). */
    public static function yuvaDosyasi(int $n): string
    {
        $dir = STORAGE_PATH . (Config::isTest() ? Config::testCacheDir() : '/cache');
        return $dir . '/tcmbkur_yuva_' . $n . '.lock';
    }

    /**
     * Boş bir eşzamanlı dış istek yuvası alır (beklemeden, LOCK_NB). Hepsi doluysa null ("yoğun"). Kilit dosyası açılamazsa
     * hizmet kesilmez (true: yuvasız devam; kilitAl ile aynı kural). Yuva işlem bitince (finally) bırakılır.
     */
    private static function yuvaAl(): mixed
    {
        $dir = dirname(self::yuvaDosyasi(0));
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        $acilan = false;
        for ($n = 0; $n < self::ESZAMANLI_DIS; $n++) {
            $fh = @fopen(self::yuvaDosyasi($n), 'c');
            if ($fh === false) {
                continue;
            }
            $acilan = true;
            if (flock($fh, LOCK_EX | LOCK_NB)) {
                return $fh;
            }
            fclose($fh);
        }
        return $acilan ? null : true;
    }

    /**
     * Bugünün dosyası için "yok" önbellek süresi: TCMB ilan aralığında (15.00–16.30, İstanbul) 5 dk, diğer saatlerde 30 dk.
     */
    public static function bugunTtl(): int
    {
        $s = (new \DateTimeImmutable('@' . self::simdi()))->setTimezone(new \DateTimeZone('Europe/Istanbul'))->format('H:i');
        return $s >= '15:00' && $s < '16:30' ? self::ILAN_ARALIGI_TTL : self::BUGUN_TTL;
    }

    /** Sahte IP sınırı (test; CLI'da gerçek sınır uygulanmaz): null → gerçek. */
    public static function ipSiniriAyarla(?\Closure $f): void
    {
        self::$ipSiniriTest = $f;
    }

    /** Geçmiş gün (istenen tarih dünden eski) dış isteğinde IP başına sınır (CLI/test dışı; IP yoksa uygulanmaz). */
    private static function ipSiniri(bool $gecmis): bool
    {
        if ($gecmis && self::$ipSiniriTest !== null) {
            return (bool) (self::$ipSiniriTest)();
        }
        if (!$gecmis || PHP_SAPI === 'cli' || !isset($_SERVER['REMOTE_ADDR'])) {
            return true;
        }
        return RateLimit::hit('tcmb-kur-ip:' . ToolController::istemciAnahtari(Request::clientIp()), self::IP_DIS_SINIR, 60);
    }

    /**
     * Geçerli TCMB kök öğesi ve beklenen tarih var ama hiç <Currency> satırı yok (TCMB arşivindeki boş gün dosyaları).
     * Bozuk/beklenmeyen yanıt boş sayılmaz (o durumda ayrıştırma hatası → "alınamadı").
     */
    public static function bosDosya(string $xml, string $beklenen): bool
    {
        if ($xml === '' || strlen($xml) > self::AZAMI_BOYUT || !self::kodlamaUygun($xml) || preg_match('/<!(DOCTYPE|ENTITY)/i', $xml) || stripos($xml, '<Currency') !== false) {
            return false;
        }
        $eski = libxml_use_internal_errors(true);
        try {
            $x = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($eski);
        }
        if (!$x instanceof \SimpleXMLElement || $x->getName() !== 'Tarih_Date' || count($x->Currency) > 0) {
            return false;
        }
        return trim((string) $x['Tarih']) === self::dmy($beklenen);
    }

    /**
     * Belge UTF-8 ya da ISO-8859-9 mu? UTF-16/32 (BOM ya da NUL baytları) ve XML bildiriminde başka kodlama → red.
     * Böylece DOCTYPE/ENTITY süzgeci baytlar üzerinde güvenle çalışır.
     */
    public static function kodlamaUygun(string $xml): bool
    {
        if (str_contains($xml, "\0") || str_starts_with($xml, "\xFE\xFF") || str_starts_with($xml, "\xFF\xFE")) {
            return false;
        }
        if (preg_match('/^(?:\xEF\xBB\xBF)?\s*<\?xml\b[^>]*?\bencoding\s*=\s*["\']([^"\']*)["\']/i', $xml, $m)) {
            return in_array(strtoupper($m[1]), ['UTF-8', 'ISO-8859-9'], true);
        }
        return true; // bildirimsiz → XML varsayılanı UTF-8
    }

    /** @param array{tarih:string, bulten:string, trl:bool, kurlar:array} $v */
    private static function sonuc(array $v, string $iso, string $esas, string $durum): array
    {
        $notlar = [];
        if ($esas === 'gecerli') {
            $notlar[] = self::dmy($iso) . ' günü geçerli kurlar: TCMB\'nin ' . self::dmy($v['tarih']) . ' günü saat 15.30 civarında ilan ettiği'
                . ' (Resmî Gazete\'de izleyen iş günü yayımlanan) kurlar.';
        } elseif ($v['tarih'] < $iso) {
            $notlar[] = $iso === self::bugun()
                ? 'Bugünün kurları henüz ilan edilmedi (TCMB her iş günü saat 15.30 civarında ilan eder) ya da bugün iş günü değil; '
                    . 'son ilan edilen ' . self::dmy($v['tarih']) . ' kurları kullanıldı.'
                : (Cache::get('tcmbkur_b_' . str_replace('-', '', $iso)) === 1
                    ? self::dmy($iso) . ' tarihli TCMB kur dosyası boş (o gün kur ilan edilmedi); önceki iş günü '
                    : self::dmy($iso) . ' tarihinde TCMB kur ilan etmedi (hafta sonu ya da resmî tatil); önceki iş günü ')
                    . self::dmy($v['tarih']) . ' kurları kullanıldı.';
        }
        if ($v['trl']) {
            $notlar[] = '2005 öncesi kurlar eski Türk lirası (TRL) cinsindendir; 5083 sayılı Kanun uyarınca 1.000.000\'a bölünerek bugünkü TL\'ye çevrildi.';
        }
        return ['durum' => $durum, 'istenen' => $iso, 'esas' => $esas, 'tarih' => $v['tarih'], 'bulten' => $v['bulten'], 'trl' => $v['trl'],
            'kurlar' => $v['kurlar'], 'notlar' => $notlar, 'mesaj' => null];
    }

    /** Doğrulanmış tarihten arşiv adresi (sabit sunucu). */
    public static function adres(string $iso): string
    {
        return self::ADRES . substr($iso, 0, 4) . substr($iso, 5, 2) . '/' . substr($iso, 8, 2) . substr($iso, 5, 2) . substr($iso, 0, 4) . '.xml';
    }

    /**
     * Adresleri (aynı turdaki günler) paralel alır; sıra korunur.
     * @param string[] $urls
     * @return list<array{0:int, 1:string, 2?:string}> [HTTP kodu (0 = ağ hatası/zaman aşımı/boyut aşımı/izinsiz adres), gövde, curl hata nedeni]
     */
    private static function getirCoklu(array $urls, int $sure = self::ZAMAN_ASIMI): array
    {
        $out = [];
        $gercek = [];
        foreach (array_values($urls) as $j => $url) {
            self::$istekSayisi++;
            if (!preg_match('#^https://www\.tcmb\.gov\.tr/kurlar/\d{6}/\d{8}\.xml$#D', $url) || parse_url($url, PHP_URL_HOST) !== self::HOST) {
                $out[$j] = [0, ''];
            } elseif (self::$istemci !== null) {
                $out[$j] = (self::$istemci)($url);
            } elseif (Config::isTest()) {
                $out[$j] = self::fikstur($url); // testler ağa çıkmaz
            } elseif (!function_exists('curl_multi_init')) {
                $out[$j] = [0, ''];
            } else {
                $gercek[$j] = $url;
            }
        }
        if ($gercek !== []) {
            $out += self::agdanAl($gercek, $sure);
        }
        ksort($out);
        return array_values($out);
    }

    /**
     * Adresleri önce bir adres ailesiyle (IPv4; yakın zamanda IPv4 başarısız olduysa IPv6), istek gönderilemeden düşenleri kalan sürede
     * bir kez diğer aileyle alır. İki deneme birlikte tek turun süre sınırını aşmaz; kalan süre bir TLS el sıkışmasına yetmeyecekse
     * (MIN_TUR_SURESI) ikinci deneme yapılmaz, ziyaretçi boşuna bekletilmez.
     * @param array<int, string> $urls
     * @param null|\Closure(array<int, string>, int, float): array<int, array{0:int, 1:string, 2:int, 3:bool}> $al test için; null → paralelAl
     * @return array<int, array{0:int, 1:string, 2:string}> [HTTP kodu, gövde, neden (ör. "IPv4: curl 60, IPv6: curl 7"; başarılıysa boş)]
     */
    public static function agdanAl(array $urls, int $sure, ?\Closure $al = null): array
    {
        $al ??= self::paralelAl(...);
        $sinir = max(1, min(self::ZAMAN_ASIMI, $sure));
        $baslangic = self::an();
        $once6 = Cache::get('tcmbkur_ipv6_once') === 1;
        $out = [];
        $neden = [];
        $durum = [4 => null, 6 => null]; // aile → en az bir adres alınabildi mi (null: denenmedi)
        $kalanlar = $urls;
        foreach ($once6 ? [6, 4] : [4, 6] as $i => $aile) {
            $kalan = $sinir - (self::an() - $baslangic);
            if ($i > 0 && $kalan < self::MIN_TUR_SURESI) {
                break;
            }
            $yeniden = [];
            $durum[$aile] = false;
            foreach ($al($kalanlar, $aile, (float) $kalan) as $j => [$kod, $govde, $hata, $gonderildi]) {
                if ($hata === 0) {
                    $durum[$aile] = true;
                    $out[$j] = [$kod, $govde, ''];
                    continue;
                }
                $neden[$j][] = 'IPv' . $aile . ': curl ' . $hata;
                $out[$j] = [0, '', implode(', ', $neden[$j])];
                if (!$gonderildi && in_array($hata, self::YEDEK_HATALARI, true)) {
                    $yeniden[$j] = $kalanlar[$j];
                }
            }
            $kalanlar = $yeniden;
            if ($kalanlar === []) {
                break;
            }
        }
        if ($once6 && $durum[6] === false) {
            Cache::forget('tcmbkur_ipv6_once');
        } elseif (!$once6 && ($durum[6] === true || ($durum[6] === null && $kalanlar !== []))) {
            // IPv6 işe yaradı ya da IPv4 süreyi tükettiği için denenemedi: sonraki istek IPv6 ile başlasın
            Cache::set('tcmbkur_ipv6_once', 1, self::IPV6_ONCE_TTL);
        }
        return $out;
    }

    /**
     * Adresleri tek adres ailesiyle paralel alır (curl_multi). www.tcmb.gov.tr'de TLS el sıkışması ~3,1 sn sürebiliyor ve sunucu
     * bağlantıyı 2 istekte bir kapatıyor: aynı turdaki günler paralel istenir, tur süresi ≈ tek istek süresi.
     * @param array<int, string> $urls
     * @return array<int, array{0:int, 1:string, 2:int, 3:bool}> [HTTP kodu, gövde, curl hata no (0 = başarılı), istek gönderilmiş olabilir mi]
     */
    private static function paralelAl(array $urls, int $aile, float $sure): array
    {
        $mh = curl_multi_init();
        $tut = [];
        $govde = [];
        foreach ($urls as $j => $url) {
            $govde[$j] = '';
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => false,
                CURLOPT_FOLLOWLOCATION => false,
                CURLOPT_PROTOCOLS => CURLPROTO_HTTPS,
                CURLOPT_IPRESOLVE => $aile === 6 ? CURL_IPRESOLVE_V6 : CURL_IPRESOLVE_V4,
                CURLOPT_CONNECTTIMEOUT_MS => (int) round(min(self::BAGLANTI_ASIMI, $sure) * 1000),
                CURLOPT_TIMEOUT_MS => (int) round($sure * 1000),
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
                CURLOPT_USERAGENT => 'VergiEvi-KurIstemcisi/1.0',
                CURLOPT_HTTPHEADER => ['Accept: application/xml, text/xml'],
                CURLOPT_WRITEFUNCTION => static function ($c, string $parca) use (&$govde, $j): int {
                    if (strlen($govde[$j]) + strlen($parca) > self::AZAMI_BOYUT) {
                        return 0; // aktarımı keser (curl 23)
                    }
                    $govde[$j] .= $parca;
                    return strlen($parca);
                },
            ]);
            curl_multi_add_handle($mh, $ch);
            $tut[$j] = $ch;
        }
        do {
            $st = curl_multi_exec($mh, $calisan);
            if ($calisan > 0 && $st === CURLM_OK) {
                curl_multi_select($mh, 1.0);
            }
        } while ($calisan > 0 && $st === CURLM_OK);
        $sonuc = [];
        while (($bilgi = curl_multi_info_read($mh)) !== false) {
            $sonuc[spl_object_id($bilgi['handle'])] = (int) $bilgi['result'];
        }
        $out = [];
        foreach ($tut as $j => $ch) {
            $hata = $sonuc[spl_object_id($ch)] ?? CURLE_RECV_ERROR; // sonucu bildirilmeyen istek tamamlanmamıştır
            $out[$j] = [$hata === 0 ? (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE) : 0, $hata === 0 ? $govde[$j] : '', $hata,
                (float) curl_getinfo($ch, CURLINFO_APPCONNECT_TIME) > 0.0];
            curl_multi_remove_handle($mh, $ch);
            curl_close($ch);
        }
        curl_multi_close($mh);
        return $out;
    }

    /**
     * Alınamayan kur dosyasını nedeniyle günlüğe yazar. Süren bir arızada bakım cron'u her saat aynı hatayı alır: aynı neden
     * HATA_KAYIT_ARALIGI içinde yeniden ERROR değil INFO yazılır; neden değişirse yeniden ERROR olur.
     */
    private static function hataYaz(string $tarih, int $http, string $neden): void
    {
        $baglam = ['tarih' => $tarih, 'http' => $http] + ($neden !== '' ? ['neden' => $neden] : []);
        $k = 'tcmbkur_log_' . substr(sha1($http . '|' . $neden), 0, 12);
        $son = Cache::get($k);
        if (is_int($son) && $son > self::simdi()) {
            Logger::info('TCMB kur dosyası alınamadı (aynı neden sürüyor).', $baglam);
            return;
        }
        Cache::set($k, self::simdi() + self::HATA_KAYIT_ARALIGI, self::HATA_KAYIT_ARALIGI);
        Logger::error('TCMB kur dosyası alınamadı.', $baglam);
    }

    /** Test kipi: dev/tests/dovizcevirici-fikstur/GGAAYYYY.xml varsa 200, yoksa 404. */
    private static function fikstur(string $url): array
    {
        $f = ROOT_PATH . '/dev/tests/dovizcevirici-fikstur/' . basename($url);
        return is_file($f) ? [200, (string) file_get_contents($f)] : [404, ''];
    }

    /**
     * TCMB kur XML'ini ayrıştırır; beklenmeyen yapıda null.
     * @return array{tarih:string, bulten:string, trl:bool, kurlar:array}|null
     */
    public static function ayristir(string $xml, ?string $beklenen = null): ?array
    {
        if ($xml === '' || strlen($xml) > self::AZAMI_BOYUT || !self::kodlamaUygun($xml) || preg_match('/<!(DOCTYPE|ENTITY)/i', $xml)) {
            return null;
        }
        $eski = libxml_use_internal_errors(true);
        try {
            $x = simplexml_load_string($xml, \SimpleXMLElement::class, LIBXML_NONET | LIBXML_NOCDATA);
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($eski);
        }
        if (!$x instanceof \SimpleXMLElement || $x->getName() !== 'Tarih_Date') {
            return null;
        }
        if (!preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/D', trim((string) $x['Tarih']), $m) || !checkdate((int) $m[2], (int) $m[1], (int) $m[3])) {
            return null;
        }
        $tarih = $m[3] . '-' . $m[2] . '-' . $m[1];
        if (($beklenen !== null && $tarih !== $beklenen) || $tarih < self::ILK_TARIH) {
            return null;
        }
        $trl = $tarih < self::YTL_GECIS;
        $bulten = trim((string) $x['Bulten_No']);
        $kurlar = [];
        foreach ($x->Currency as $c) {
            $kod = trim((string) ($c['CurrencyCode'] ?? $c['Kod']));
            $birim = trim((string) $c->Unit);
            if (!preg_match('/^[A-Z]{3}$/D', $kod) || !preg_match('/^\d{1,5}$/D', $birim) || (int) $birim < 1 || isset($kurlar[$kod])) {
                continue; // eski Avro bileşenleri (birimsiz) ve bozuk satırlar atlanır
            }
            $satir = ['birim' => (int) $birim, 'isim' => mb_substr(trim(preg_replace('/\s+/u', ' ', (string) $c->Isim) ?? ''), 0, 60)];
            $var = false;
            foreach (self::TURLER as $tur => [$alan]) {
                $s = trim((string) $c->{$alan});
                $v = preg_match('/^\d{1,9}(\.\d{1,8})?$/D', $s) ? (float) $s : null;
                if ($v !== null && $trl) {
                    $v = $v / self::TRL_BOLEN;
                }
                $satir[$tur] = $v !== null && $v > 0 ? $v : null;
                $var = $var || $satir[$tur] !== null;
            }
            if ($var) {
                $kurlar[$kod] = $satir;
            }
        }
        if ($kurlar === []) {
            return null;
        }
        return ['tarih' => $tarih, 'bulten' => preg_match('#^[0-9/]{1,12}$#D', $bulten) ? $bulten : '', 'trl' => $trl, 'kurlar' => $kurlar];
    }

    /**
     * GET /araclar/{slug}/kur?tarih=YYYY-AA-GG&esas=ilan|gecerli — aracın kendi adresinden JSON (tarayıcı TCMB'ye gitmez).
     * IP başına dakikada 30 istek; aşımda 429.
     */
    public static function jsonYanit(Request $req): never
    {
        if (!RateLimit::hit('doviz-kur:' . ToolController::istemciAnahtari(Request::clientIp()), 30, 60)) {
            header('Retry-After: 60');
            Response::json(['durum' => 'hata', 'mesaj' => 'Çok fazla istek; bir dakika sonra yeniden deneyin.'], 429);
        }
        $t = $req->query('tarih');
        $e = $req->query('esas');
        try {
            $r = self::gun(is_string($t) ? mb_substr(trim($t), 0, 20) : '', is_string($e) ? $e : 'ilan');
        } catch (\InvalidArgumentException $ex) {
            Response::json(['durum' => 'gecersiz', 'mesaj' => $ex->getMessage()], 400);
        }
        if (in_array($r['durum'], ['sinir', 'yogun'], true)) {
            header('Retry-After: 60');
        }
        Response::json($r, match ($r['durum']) { 'hata', 'yogun' => 503, 'sinir' => 429, default => 200 });
    }
}
