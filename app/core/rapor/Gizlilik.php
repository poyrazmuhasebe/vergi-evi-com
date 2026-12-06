<?php
declare(strict_types=1);

namespace App\Core\Rapor;

use App\Core\Arama\Gunluk;
use App\Core\Config;
use App\Core\Search;

/**
 * Dışarıya (üçüncü kişiye) verilen anonim raporun gizlilik kuralları (docs/planlar/pdf-rapor/D2.md "Gizlilik kuralları" ve
 * "Faz D düzeltmeleri"). Saf işlevler (veritabanı yok). Rapor sınıfları ham sayıyı yalnız bu sınıftan geçirerek diziye koyar.
 *
 *  - Yuvarlama (kullanıcı kararı 5): her sayım en yakın 5'in katına yuvarlanır (yuvarla); 0 → 0, 1–4 → '<5'. Toplamlar ayrı
 *    yuvarlanır. Eşik kararları (KUCUK, ARAMA_ESIK, "Diğer"e toplama) ham sayıyla verilir, sonra yuvarlanır.
 *  - Oran/yüzde: yalnız yuvarlanmış pay ve paydadan (bir ondalık); payda yuvarlanmışken 5'ten küçükse ya da pay '<5' ise null.
 *  - Tablo satırı: eşik sayısı (kişiye en yakın sayım: günlük tekil toplamı ya da ziyaret) KUCUK'tan küçükse satır "Diğer"e toplanır;
 *    süzgeçten düşen (gizli) satırlar da "Diğer"e gider. Adı "Diğer" olan gerçek değer de "Diğer"e karışır.
 *  - Arama sorgusu: dönemde en az ARAMA_ESIK kez + aynı gün en az ARAMA_EN_AZ_ISTEMCI farklı istemci (tek kişinin her gün aynı şeyi
 *    araması yetmez) + içerik süzgeci (sorguNedeni: NFKC, her ayırıcıyla bölünmüş 7+ rakam, IP, e-posta ve gizlenmiş yazımı, URL,
 *    ad/soyad, 5'ten çok sözcük, Latin dışı yazı …).
 *  - Sayfa yolu: yalnız herkese açık yollar; ad, rapor sınıfında veritabanındaki herkese açık kayıttan (araç/sayfa/kategori/kurum) çözülür.
 */
final class Gizlilik
{
    public const KUCUK = 5;
    public const KUCUK_METIN = '<5';
    /** Yuvarlama adımı: sayımlar en yakın YUVARLAMA katına (kullanıcı kararı 5). */
    public const YUVARLAMA = 5;
    /** Ortalama süre hassasiyeti (saniye). */
    public const SURE_ADIM = 10;
    public const ARAMA_ESIK = 3;
    public const ARAMA_EN_AZ_ISTEMCI = 2;
    public const SORGU_EN_UZUN = 60;
    public const SORGU_EN_COK_SOZCUK = 5;
    public const DIGER = 'Diğer';

    /** Rapora hiç girmeyen yol önekleri (yönetim yolu ayrıca Config admin_path'ten). */
    public const YASAK_ONEKLER = ['/gom', '/api', '/yonetim', '/kurulum', '/hata-bildir', '/arama/oneri', '/kurum-numaralari/numaralar',
        '/kurum-numaralari/talep', '/giris', '/cikis', '/storage', '/uploads', '/assets', '/app', '/vendor', '/.well-known'];

    /** İşletim sistemi aileleri (Cozumleyici::os değerleri); listede olmayan "Diğer". */
    public const OS_AILELERI = ['Windows' => 'Windows', 'Android' => 'Android', 'iOS' => 'iOS', 'iPadOS' => 'iPadOS', 'macOS' => 'macOS', 'Mac OS' => 'macOS',
        'Linux' => 'Linux', 'Chrome OS' => 'ChromeOS', 'ChromeOS' => 'ChromeOS', 'HarmonyOS' => 'HarmonyOS'];

    /** E-posta sağlayıcıları: sorguda geçerse e-posta (ya da gizlenmiş e-posta) sayılır. */
    private const EPOSTA_SAGLAYICI = ['gmail', 'googlemail', 'hotmail', 'outlook', 'yahoo', 'icloud', 'yandex', 'mynet', 'msn', 'protonmail',
        'proton', 'gmx', 'aol', 'ttmail', 'superonline', 'windowslive'];

    /** Alan adı sonu (URL / alan adı biçimli sorgu ve gizlenmiş e-posta için). */
    private const TLD = 'com|net|org|gov|edu|tr|io|me|info|biz|co|app|dev|xyz|de|uk|eu|online|site|ai|tv|us|ru|nl|fr|it|es|pro|shop|store|tech|club|web|blog|k12|bel|gen|pol|tsk|name|az|cc';

    /** ASCII katlama (ad karşılaştırması; karakter başına bir karakter — konumlar korunur). */
    private const KATLA = ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u', 'é' => 'e', 'è' => 'e',
        'ê' => 'e', 'ë' => 'e', 'á' => 'a', 'à' => 'a', 'ä' => 'a', 'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ú' => 'u',
        'ù' => 'u', 'ñ' => 'n', 'İ' => 'i', 'I' => 'i'];

    /** Türkçe çekim ekleri (katlanmış; ünlü uyumuna göre): kesin ad + ek ("ahmetin", "hasana") ad sayılır. Çoğul ek bilerek yok (erenler). */
    private const EK_INCE = ['e', 'i', 'u', 'ye', 'yi', 'yu', 'in', 'un', 'nin', 'nun', 'de', 'te', 'den', 'ten', 'le', 'yle'];
    private const EK_KALIN = ['a', 'i', 'u', 'ya', 'yi', 'yu', 'in', 'un', 'nin', 'nun', 'da', 'ta', 'dan', 'tan', 'la', 'yla'];

    /** @var array{kesin: array<string, true>, belirsiz: array<string, true>, belirsizAd: array<string, true>, belirsizSoyad: array<string, true>, ifadeler: list<list<string>>}|null */
    private static ?array $sozluk = null;

    // ---------------- Sayılar ----------------

    /**
     * Dışarı verilen sayım (kullanıcı kararı 5): 0 (ve negatif) → 0; 1–4 → '<5'; ≥ 5 → en yakın 5'in katı (2.213 → 2.215, 7 → 5, 8 → 10,
     * 12 → 10, 13 → 15). Tamsayıda "tam yarı" olmaz (5'in katlarının ortası x,5).
     */
    public static function yuvarla(int $n): int|string
    {
        if ($n <= 0) {
            return 0;
        }
        if ($n < self::KUCUK) {
            return self::KUCUK_METIN;
        }
        return intdiv($n + intdiv(self::YUVARLAMA, 2), self::YUVARLAMA) * self::YUVARLAMA;
    }

    /** Geri uyum: sayi() = yuvarla() (tüm sayımlar yuvarlanır). */
    public static function sayi(int $n): int|string
    {
        return self::yuvarla($n);
    }

    public static function maskeliMi(int $n): bool
    {
        return $n > 0 && $n < self::KUCUK;
    }

    /**
     * Yüzde (bir ondalık) ya da null — YALNIZ yuvarlanmış pay ve paydadan: böylece yüzde, raporda zaten görünen (ya da görünebilecek)
     * yuvarlanmış sayıların ötesinde bilgi taşımaz. Pay '<5' ya da yuvarlanmış payda 5'ten küçükse null.
     */
    public static function oran(int $pay, int $payda): ?float
    {
        $p = self::yuvarla($pay);
        $q = self::yuvarla($payda);
        if (!is_int($p) || !is_int($q) || $q < self::KUCUK) {
            return null;
        }
        return round(min($p, $q) / $q * 100, 1);
    }

    /** Geri uyum: artık oran() ile aynı (pay da yuvarlanır). */
    public static function genelOran(int $pay, int $payda): ?float
    {
        return self::oran($pay, $payda);
    }

    /** Oran (ör. ziyaret başına sayfa) yuvarlanmış sayılardan, bir ondalık; payda '<5'/0 ya da pay '<5' ise null. */
    public static function bolum(int $pay, int $payda): ?float
    {
        $p = self::yuvarla($pay);
        $q = self::yuvarla($payda);
        if (!is_int($p) || !is_int($q) || $q < self::KUCUK) {
            return null;
        }
        return round($p / $q, 1);
    }

    /** Süre (saniye) SURE_ADIM'ın en yakın katına (73 → 70, 75 → 80). */
    public static function sure(int $sn): int
    {
        return (int) (round(max(0, $sn) / self::SURE_ADIM) * self::SURE_ADIM);
    }

    /**
     * İki raporda ORTAK yöntem/gizlilik maddeleri (veri dizisinde 'gizlilik' anahtarı; genel raporda bir kez basılır). İlk madde dönemdir.
     * @return list<string>
     */
    public static function notlar(Donem $d): array
    {
        return [
            'Dönem: ' . $d->etiket . ' (' . $d->gunSayisi() . ' gün; Türkiye saati, günler 00:00–24:00). Rapor bugünü içermez: yalnız tamamlanmış günler.',
            'Sayılar ' . self::YUVARLAMA . '\'in katına yuvarlanmıştır (en yakın kat; ör. 2.213 → 2.215); 1–4 arası "' . self::KUCUK_METIN
                . '" gösterilir, 0 kayıt olmadığını gösterir. Toplamlar ayrı yuvarlandığından satırların toplamından farklı olabilir. Yüzde ve oranlar '
                . 'yuvarlanmış sayılardan hesaplanır; "' . self::KUCUK_METIN . '" olan sayıdan yüzde verilmez.',
            'Kişisel veri yoktur: IP adresi, ziyaretçi kimliği, tarayıcı, şehir/bölge ve site yöneticisinin kendi trafiği rapora girmez. Tablolarda '
                . self::KUCUK . '\'ten az ziyaretçiye ya da ziyarete dayanan satırlar "' . self::DIGER . '" satırında toplanır.',
            'Eşikler ve yuvarlama, farklı raporların karşılaştırılmasıyla tek bir kişinin ortaya çıkarılmasını zorlaştırmak içindir; istatistiksel '
                . 'bir gizlilik güvencesi değildir.',
        ];
    }

    // ---------------- Arama sorguları ----------------

    /** Sorgu raporda gösterilebilir mi (eşikler çağıranda; burada yalnız içerik süzgeci). */
    public static function sorguGosterilebilir(string $q, bool $sonucVar = false): bool
    {
        return self::sorguNedeni($q, $sonucVar) === null;
    }

    /**
     * Sorgunun rapordaki (ve süzgeçteki) biçimi: Unicode NFKC (intl varsa; yoksa tam genişlik karakterler ve Unicode boşluklar elle),
     * her Unicode rakamı ASCII'ye, sonra Gunluk::normal (Türkçe küçük harf, tek boşluk).
     */
    public static function sorguMetni(string $q): string
    {
        $q = mb_scrub($q, 'UTF-8');
        if (class_exists(\Normalizer::class)) {
            $n = \Normalizer::normalize($q, \Normalizer::FORM_KC);
            if (is_string($n)) {
                $q = $n;
            }
        } else {
            $q = (string) preg_replace_callback('/[\x{FF01}-\x{FF5E}]/u', static fn (array $m): string => chr(mb_ord($m[0], 'UTF-8') - 0xFEE0), $q);
            $q = (string) preg_replace('/[\x{00A0}\x{1680}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]/u', ' ', $q);
        }
        $q = (string) preg_replace_callback('/(?![0-9])\p{Nd}/u', static fn (array $m): string => self::rakam($m[0]), $q);
        return Gunluk::normal($q);
    }

    /** Unicode ondalık rakam → ASCII rakam (bilinmeyen blokta olduğu gibi; o zaman Latin dışı yazı kuralı düşürür). */
    private static function rakam(string $c): string
    {
        if (class_exists(\IntlChar::class)) {
            $v = \IntlChar::charDigitValue($c);
            return is_int($v) && $v >= 0 && $v <= 9 ? (string) $v : $c;
        }
        $cp = mb_ord($c, 'UTF-8');
        foreach ([0x0660, 0x06F0, 0x07C0, 0x0966, 0x09E6, 0x0A66, 0x0AE6, 0x0B66, 0x0BE6, 0x0C66, 0x0CE6, 0x0D66, 0x0E50, 0x0ED0, 0x0F20,
            0x1040, 0x17E0, 0x1810, 0xFF10] as $sifir) {
            if ($cp >= $sifir && $cp < $sifir + 10) {
                return (string) ($cp - $sifir);
            }
        }
        return $c;
    }

    /**
     * Sorgu neden gösterilemez (test ve belge için kısa kod) ya da null. Kodlar: bos, uzun (60+ karakter ya da 5'ten çok sözcük), yazi
     * (Latin dışı yazı, emoji, sıfır genişlikli/olağan dışı karakter), kisisel (TCKN/VKN/IBAN/telefon), eposta (@, [at], (at), " at ",
     * [dot], " dot ", e-posta sağlayıcısı), ip (IPv4/IPv6), rakam (her türlü ayırıcıyla bölünmüş 7+ rakam), url, iban, plaka, adres,
     * anlamsiz, ad (ad/soyad; SONUÇ BULAN sorguda da). $sonucVar artık kullanılmıyor (geri uyum).
     */
    public static function sorguNedeni(string $q, bool $sonucVar = false): ?string
    {
        $q = self::sorguMetni($q);
        if ($q === '') {
            return 'bos';
        }
        if (mb_strlen($q) > self::SORGU_EN_UZUN) {
            return 'uzun';
        }
        // Latin dışı yazı, emoji, sıfır genişlikli/biçim karakterleri: yazı tipinde olmayabilir, süzgeç kaçağına da kapı (MINOR-3)
        if (preg_match('/[^\p{Latin}\x20-\x7E’‘“”–—…₺€·«»°]/u', $q)) {
            return 'yazi';
        }
        if (Gunluk::hassas($q) || Search::kisiselTur($q) !== null) {
            return 'kisisel';
        }
        if (str_contains($q, '@')) {
            return 'eposta';
        }
        if (self::ipVar($q)) {
            return 'ip';
        }
        // Rakamlar arasındaki her harf-dışı ayırıcı (boşluk . - / _ , + ( ) …) atılır: "123/456/789/01", "123_456_7890"
        $birlesik = (string) preg_replace('/(?<=[0-9])[^\p{L}0-9]+(?=[0-9])/u', '', $q);
        if (preg_match('/[0-9]{7,}/', $birlesik) || Search::kisiselTur($birlesik) !== null) {
            return 'rakam';
        }
        if (self::epostaGizli($q)) {
            return 'eposta';
        }
        if (preg_match('~://|\bwww\s*\.|(?<![\p{L}0-9])[\p{L}0-9-]{2,}(?:\s*\.\s*|\s+(?:nokta|dot)\s+)(?:' . self::TLD . ')(?![\p{L}0-9])~u', $q)) {
            return 'url';
        }
        // IBAN (TR + 24), TCKN/VKN/telefon biçimleri Gunluk::hassas + Search::kisiselTur'da; ek: boşluklu IBAN öneki, araç plakası
        if (preg_match('/\btr\s?[0-9]{2}[\s0-9]{6,}/u', $q)) {
            return 'iban';
        }
        if (preg_match('/(?<![\p{L}0-9])(?:0[1-9]|[1-7][0-9]|8[01])\s?[a-z]{1,3}\s?[0-9]{2,4}(?![\p{L}0-9])/u', $q)) {
            return 'plaka';
        }
        // Adres: mahalle/sokak/cadde/apartman sözcüğü + rakam
        if (preg_match('/[0-9]/', $q) && preg_match('/(?<!\p{L})(?:mah|mahallesi|mh|sok|sokak|sokağı|sk|cad|cadde|caddesi|cd|bulvar|bulvarı|blv|apt|apartmanı|daire|no)(?!\p{L})/u', $q)) {
            return 'adres';
        }
        $sozcukler = preg_split('/[^\p{L}0-9]+/u', $q, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if (count($sozcukler) > self::SORGU_EN_COK_SOZCUK) {
            return 'uzun';
        }
        $harf = (int) preg_match_all('/\p{L}/u', $q);
        if ($harf < 2) {
            return 'anlamsiz';
        }
        foreach ($sozcukler as $s) {
            // Ünlüsüz uzun dizi (klavye vuruşu: "sdfghj"; kısaltmalar kdv/sgk/bsmv/kkdf ≤ 5 harf geçer) ya da aynı harfin 4+ tekrarı
            if (preg_match('/^\p{L}+$/u', $s) && mb_strlen($s) > 5 && !preg_match('/[aeıioöuüâîû]/u', $s)) {
                return 'anlamsiz';
            }
            if (preg_match('/(\p{L})\1{3,}/u', $s)) {
                return 'anlamsiz';
            }
        }
        return self::adVar($sozcukler) ? 'ad' : null;
    }

    /** IPv4 (nokta, tire, alt çizgi, virgül, eğik çizgi ya da boşlukla 4 öbek) ya da IPv6 (kısaltılmış "::" dahil) deseni var mı. */
    public static function ipVar(string $q): bool
    {
        $q = mb_strtolower($q);
        if (preg_match('/(?<![0-9])[0-9]{1,3}(?:(?:\s*[.\-_,\/]\s*|\s+)[0-9]{1,3}){3}(?![0-9])/', $q)) {
            return true;
        }
        if (preg_match_all('/(?<![0-9a-z:])[0-9a-f]{0,4}(?::[0-9a-f]{0,4}){2,7}(?![0-9a-z:])/', $q, $m)) {
            foreach ($m[0] as $aday) {
                // "10:30:45" (saat) ipv6 sayılmaz: "::", 3+ iki nokta ya da onaltılık harf gerekir
                if (preg_match('/[0-9a-f]/', $aday) && (str_contains($aday, '::') || substr_count($aday, ':') >= 3 || preg_match('/[a-f]/', $aday))) {
                    return true;
                }
            }
        }
        return false;
    }

    /** Gizlenmiş e-posta: [at] (at) {at} <at>, [dot] (dot), sözcükler arasında yalın " at " / " dot ", e-posta sağlayıcısı adı. */
    private static function epostaGizli(string $q): bool
    {
        if (preg_match('/[\[\(\{<]\s*(?:at|et|dot|nokta)\s*[\]\)\}>]/u', $q)) {
            return true;
        }
        if (preg_match('/\p{L}[\s._\-]+(?:at|dot)[\s._\-]+[\p{L}0-9]/u', $q)) {
            return true;
        }
        return (bool) preg_match('/(?<![\p{L}0-9])(?:' . implode('|', self::EPOSTA_SAGLAYICI) . ')(?![\p{L}0-9])/u', $q);
    }

    /** ASCII katlama (küçük harf girdi; karakter sayısı korunur). */
    public static function katla(string $s): string
    {
        return strtr($s, self::KATLA);
    }

    /**
     * Ad/soyad sezgisi (app/data/rapor/adlar.php): yerleşik ifadeler (ilçe, üniversite…) çıkarıldıktan sonra kesin ad/soyad (ya da kesin
     * ad + Türkçe çekim eki) geçerse; ya da belirsiz bir AD ile ikinci bir belirsiz ad/soyad birlikte geçerse true.
     * @param list<string> $sozcukler sorgu sözcükleri (küçük harf)
     */
    private static function adVar(array $sozcukler): bool
    {
        $s = self::sozluk();
        $katli = array_map([self::class, 'katla'], $sozcukler);
        $n = count($katli);
        $atla = array_fill(0, $n, false);
        foreach ($s['ifadeler'] as $ifade) {
            $k = count($ifade);
            for ($i = 0; $i + $k <= $n; $i++) {
                if (array_slice($katli, $i, $k) === $ifade) {
                    for ($j = $i; $j < $i + $k; $j++) {
                        $atla[$j] = true;
                    }
                }
            }
        }
        $bAd = $bSoyad = 0;
        foreach ($katli as $i => $w) {
            if ($atla[$i] || !preg_match('/^\p{L}{2,}$/u', $w)) {
                continue;
            }
            if (isset($s['kesin'][$w])) {
                return true;
            }
            if (isset($s['belirsizAd'][$w])) {
                $bAd++;
                continue;
            }
            if (isset($s['belirsizSoyad'][$w])) {
                $bSoyad++;
                continue;
            }
            if (isset($s['belirsiz'][$w])) {
                continue; // belirsiz listede ama ad/soyad listesinde değil (yer adı): ek denetimi de yok
            }
            if (self::ekliAd($sozcukler[$i], $w, $s['kesin'])) {
                return true;
            }
        }
        return $bAd >= 1 && $bAd + $bSoyad >= 2;
    }

    /**
     * Kesin ad + çekim eki ("ahmetin", "hasanın", "ayşeye"): kök en az 3 harf, ek ünlü uyumuna uygun (kökün son ünlüsü; "sinema" =
     * "sinem" + "a" uyumsuz → ad değil).
     * @param array<string, true> $kesin
     */
    private static function ekliAd(string $ozgun, string $katli, array $kesin): bool
    {
        $boy = mb_strlen($katli);
        for ($k = $boy - 1; $k >= 3; $k--) {
            $kok = mb_substr($katli, 0, $k);
            if (!isset($kesin[$kok])) {
                continue;
            }
            $ek = mb_substr($katli, $k);
            $sonUnlu = preg_match('/([aeıioöuüâîû])[^aeıioöuüâîû]*$/u', mb_substr($ozgun, 0, $k), $m) ? $m[1] : 'e';
            $ekler = in_array($sonUnlu, ['a', 'ı', 'o', 'u', 'â'], true) ? self::EK_KALIN : self::EK_INCE;
            if (in_array($ek, $ekler, true)) {
                return true;
            }
        }
        return false;
    }

    /** @return array{kesin: array<string, true>, belirsiz: array<string, true>, belirsizAd: array<string, true>, belirsizSoyad: array<string, true>, ifadeler: list<list<string>>} */
    private static function sozluk(): array
    {
        if (self::$sozluk !== null) {
            return self::$sozluk;
        }
        $v = require dirname(__DIR__, 2) . '/data/rapor/adlar.php';
        $k = static fn (array $l): array => array_fill_keys(array_map(static fn (string $x): string => self::katla(mb_strtolower(trim($x))), $l), true);
        $ad = $k(array_merge($v['erkek'], $v['kadin']));
        $soyad = $k($v['soyad']);
        $belirsiz = $k($v['belirsiz']);
        $ifadeler = [];
        foreach ($v['ifadeler'] as $i) {
            $ifadeler[] = array_values(array_filter(explode(' ', self::katla(mb_strtolower($i))), 'strlen'));
        }
        return self::$sozluk = [
            'kesin' => array_diff_key($ad + $soyad, $belirsiz),
            'belirsiz' => $belirsiz,
            'belirsizAd' => array_intersect_key($belirsiz, $ad),
            'belirsizSoyad' => array_diff_key(array_intersect_key($belirsiz, $soyad), $ad),
            'ifadeler' => $ifadeler,
        ];
    }

    // ---------------- Sayfa yolları, alan adları, boyut değerleri ----------------

    /**
     * Yolun rapora girebilecek biçimi ya da null: sorgu dizgesi/parça atılır, sondaki "/" atılır (kök hariç); yönetim yolu, YASAK_ONEKLER,
     * dosya uzantılı yollar, kimlik/rastgele dizge içeren parçalar (8+ onaltılık, 5+ rakam, 40+ karakter, % kodlama, büyük harf) null.
     * Bu yalnız ilk süzgeçtir: ad, rapor sınıfında herkese açık kayıttan çözülemezse yol yine gösterilmez.
     */
    public static function yolTemiz(string $yol): ?string
    {
        $yol = (string) preg_replace('/[?#].*$/s', '', $yol);
        if ($yol === '' || $yol[0] !== '/' || str_contains($yol, '//') || str_contains($yol, '\\') || preg_match('/[\x00-\x20\x7f]/', $yol)) {
            return null;
        }
        if ($yol !== '/') {
            $yol = rtrim($yol, '/');
        }
        $kucuk = mb_strtolower($yol);
        $yonetim = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
        foreach (array_merge([$yonetim], self::YASAK_ONEKLER) as $onek) {
            if ($onek !== '/' && ($kucuk === $onek || str_starts_with($kucuk, $onek . '/'))) {
                return null;
            }
        }
        if ($yol === '/') {
            return $yol;
        }
        foreach (explode('/', substr($yol, 1)) as $parca) {
            if ($parca === '' || $parca === '.' || $parca === '..' || mb_strlen($parca) > 40 || str_contains($parca, '%') || preg_match('/\p{Lu}/u', $parca)
                || preg_match('/\.[a-z0-9]{1,5}$/i', $parca) || preg_match('/[0-9a-f]{8,}/i', $parca) || preg_match('/\d{5,}/', $parca)
                || !preg_match('/^[\p{Ll}0-9-]+$/u', $parca)) {
                return null;
            }
        }
        return $yol;
    }

    /**
     * Yönlendiren alan adı (küçük harf, www. atılmış) ya da null. Düşenler (QA m1): IP adresi; içinde IP gömülü ad (nokta/tire ile 4 sayı
     * öbeği: 10.0.0.5.nip.io, 10-0-0-5.sslip.io, dsl88-230-1-2.ttnet.net.tr — ev bağlantısının ters DNS adı); 5+ rakamlı etiket (abone/
     * müşteri numarası); joker DNS servisleri (nip.io, sslip.io, xip.io, localtest.me, lvh.me); yerel/iç adlar (localhost, .local, .lan,
     * .internal, .intranet, .corp, .home, .home.arpa, .localdomain, .private, .test, .invalid, .example, .onion); tek etiketli (noktasız)
     * ad; kendi sitemiz ve alt alanları.
     */
    public static function alanAdi(string $d): ?string
    {
        $d = rtrim(mb_strtolower(trim($d)), '.');
        $d = (string) preg_replace('/^www\./', '', $d);
        if ($d === '' || strlen($d) > 100 || filter_var(trim($d, '[]'), FILTER_VALIDATE_IP) !== false
            || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $d)
            || preg_match('/(?:^|\.)(?:localhost|local|lan|internal|intranet|corp|home|localdomain|private|test|invalid|example|onion|arpa)$/', $d)
            || preg_match('/(?:^|\.)(?:nip\.io|sslip\.io|xip\.io|localtest\.me|lvh\.me|traefik\.me)$/', $d)
            || preg_match('/(?<![0-9])[0-9]{1,3}[.\-][0-9]{1,3}[.\-][0-9]{1,3}[.\-][0-9]{1,3}(?![0-9])/', $d)
            || preg_match('/[0-9]{5,}/', $d)) {
            return null;
        }
        $kendi = mb_strtolower((string) preg_replace('/^www\./', '', (string) parse_url((string) Config::get('base_url', ''), PHP_URL_HOST)));
        foreach (array_filter(['alanadi.com', $kendi]) as $k) {
            if ($d === $k || str_ends_with($d, '.' . $k)) {
                return null;
            }
        }
        return $d;
    }

    /** Ülke kodu → Türkçe ad (yalnız ülke düzeyi). '--' yerel ağ, boş/geçersiz "Bilinmiyor". */
    public static function ulkeAdi(string $kod): string
    {
        $kod = strtoupper(trim($kod));
        if ($kod === '--') {
            return 'Yerel ağ';
        }
        if (!preg_match('/^[A-Z]{2}$/', $kod)) {
            return 'Bilinmiyor';
        }
        if (class_exists(\Locale::class)) {
            $ad = (string) \Locale::getDisplayRegion('und-' . $kod, 'tr');
            if ($ad !== '' && $ad !== $kod && !preg_match('/^[A-Z]{2}$/', $ad)) {
                return $ad;
            }
        }
        return self::ULKELER[$kod] ?? $kod;
    }

    /** intl yokken (paylaşımlı barındırma) en sık ülkeler. */
    private const ULKELER = ['TR' => 'Türkiye', 'DE' => 'Almanya', 'US' => 'Amerika Birleşik Devletleri', 'NL' => 'Hollanda', 'GB' => 'Birleşik Krallık',
        'FR' => 'Fransa', 'AZ' => 'Azerbaycan', 'CY' => 'Kıbrıs', 'BE' => 'Belçika', 'AT' => 'Avusturya', 'CH' => 'İsviçre', 'SE' => 'İsveç',
        'IE' => 'İrlanda', 'IT' => 'İtalya', 'ES' => 'İspanya', 'RU' => 'Rusya', 'UA' => 'Ukrayna', 'BG' => 'Bulgaristan', 'GR' => 'Yunanistan',
        'SA' => 'Suudi Arabistan', 'AE' => 'Birleşik Arap Emirlikleri', 'QA' => 'Katar', 'IQ' => 'Irak', 'IR' => 'İran', 'SG' => 'Singapur',
        'CN' => 'Çin', 'JP' => 'Japonya', 'IN' => 'Hindistan', 'CA' => 'Kanada', 'AU' => 'Avustralya', 'FI' => 'Finlandiya', 'DK' => 'Danimarka',
        'NO' => 'Norveç', 'PL' => 'Polonya', 'RO' => 'Romanya', 'KZ' => 'Kazakistan', 'GE' => 'Gürcistan', 'BR' => 'Brezilya'];

    public static function osAilesi(string $os): string
    {
        return self::OS_AILELERI[trim($os)] ?? ($os === '' ? 'Bilinmiyor' : self::DIGER);
    }

    public static function cihazAdi(string $c): string
    {
        return ['masaustu' => 'Masaüstü', 'mobil' => 'Mobil', 'tablet' => 'Tablet'][$c] ?? ($c === '' ? 'Bilinmiyor' : self::DIGER);
    }

    // ---------------- Tablolar ----------------

    /**
     * Kalemleri birleştirir: aynı etiketliler toplanır; $esik anahtarı KUCUK'tan küçük, 'gizli' => true ya da etiketi "Diğer" olanlar ve
     * ilk $limit dışındakiler tek "Diğer" satırına (en sonda) toplanır. Sıra: $esik'in YUVARLANMIŞ değeri çoktan aza, eşitlikte etiket.
     * @param list<array<string, mixed>> $kalemler ['etiket' => string, <sayı anahtarları> => int, 'gizli' => ?bool]
     * @param list<string> $sayilar toplanan sayı anahtarları
     * @return list<array<string, mixed>> ['etiket' => string, <sayılar> => int, 'diger' => bool]
     */
    /**
     * Sıralama anahtarı: yuvarlanmış değer (1–4 → 0). Satırlar ham sayıyla sıralanırsa aynı yuvarlanmış değerdeki satırların sırası
     * ham farkı sızdırır (QA yeniden denetim n6); eşitlikte etiket (alfabetik) belirler.
     */
    public static function siraAnahtari(int $n): int
    {
        $y = self::yuvarla($n);
        return is_int($y) ? $y : 0;
    }

    public static function birlestir(array $kalemler, string $esik, array $sayilar, int $limit): array
    {
        $grup = [];
        $diger = ['etiket' => self::DIGER, 'diger' => true] + array_fill_keys($sayilar, 0);
        $digerVar = false;
        foreach ($kalemler as $k) {
            $et = (string) $k['etiket'];
            if (!empty($k['gizli']) || $et === self::DIGER) {
                foreach ($sayilar as $s) {
                    $diger[$s] += (int) ($k[$s] ?? 0);
                }
                $digerVar = true;
                continue;
            }
            $grup[$et] ??= ['etiket' => $et, 'diger' => false] + array_fill_keys($sayilar, 0);
            foreach ($sayilar as $s) {
                $grup[$et][$s] += (int) ($k[$s] ?? 0);
            }
        }
        $liste = array_values($grup);
        usort($liste, static fn (array $a, array $b): int => [self::siraAnahtari((int) $b[$esik]), $a['etiket']] <=> [self::siraAnahtari((int) $a[$esik]), $b['etiket']]);
        $out = [];
        foreach ($liste as $r) {
            if (count($out) < $limit && $r[$esik] >= self::KUCUK) {
                $out[] = $r;
                continue;
            }
            foreach ($sayilar as $s) {
                $diger[$s] += $r[$s];
            }
            $digerVar = true;
        }
        if ($digerVar && array_sum(array_map(static fn (string $s): int => $diger[$s], $sayilar)) > 0) {
            $out[] = $diger;
        }
        return $out;
    }

    /**
     * Birleştirilmiş kalemlerden PDF satırları: [etiket, yuvarlanmış sayılar…, yüzde]. Yüzde $yuzde anahtarının $payda'ya oranıdır
     * (ikisi de yuvarlanarak; Gizlilik::oran); pay '<5' ya da payda küçükse null.
     * @param list<array<string, mixed>> $birlesik birlestir() çıktısı
     * @param list<string> $sayilar sütun sırasıyla sayı anahtarları
     * @return list<list<int|string|float|null>>
     */
    public static function satirlar(array $birlesik, array $sayilar, string $yuzde, int $payda): array
    {
        $out = [];
        foreach ($birlesik as $r) {
            $satir = [(string) $r['etiket']];
            foreach ($sayilar as $s) {
                $satir[] = self::yuvarla((int) $r[$s]);
            }
            $satir[] = self::oran((int) $r[$yuzde], $payda);
            $out[] = $satir;
        }
        return $out;
    }
}
