<?php
declare(strict_types=1);

namespace App\Core\Rapor;

use App\Core\Arama\Gunluk;
use App\Core\Arama\KisiselBicim;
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
 *    araması yetmez) + içerik süzgeci (sorguNedeni: kayıt anı tanıyıcısı KisiselBicim EK KATMAN olarak, üstüne SIKI kurallar: her
 *    ayırıcıyla bölünmüş 7+ rakam, geniş IP, e-posta ve gizlenmiş yazımı, URL, ad/soyad, 5'ten çok sözcük, Latin dışı yazı …).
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

    /**
     * Yönlendirende düşen iç/yerel alan sonları (RFC 6761/6762/8375 ve yaygın ev ağı adları): .local, .lan, .home(.arpa), .internal, .box
     * (fritz.box), .router, .modem, .gateway, .ip (speedport.ip) …
     */
    private const IC_TLD = 'localhost|local|lan|internal|intranet|corp|home|localdomain|private|test|invalid|example|onion|arpa|box|router|modem|gateway|'
        . 'ip|domain|wlan|dhcp|homenet|mshome\.net|localnet|workgroup|priv|alt';

    /**
     * Yönlendirende düşen alanlar (alt alanlarıyla): IP gömülü joker DNS (nip.io, sslip.io, xip.io, *.ipv6-literal.net), yerel test adları,
     * modem/router yönetim adları (fritz.box, myfritz.net, routerlogin.net, tplinkwifi.net, speedport.ip, asusrouter.com, …), kişisel
     * dinamik DNS (duckdns, no-ip, dyndns, ddns.net, synology.me, myqnapcloud …) ve tünel adresleri (ngrok, trycloudflare, loca.lt …):
     * hepsi tek bir evi/kişiyi ya da geliştirme makinesini işaret eder (QA n7).
     */
    private const IC_ALAN = 'nip\.io|sslip\.io|xip\.io|localtest\.me|lvh\.me|traefik\.me|ipv6-literal\.net|fritz\.box|myfritz\.net|routerlogin\.(?:net|com)|'
        . 'tplinkwifi\.net|tplinklogin\.net|tplinkrepeater\.net|tplinkmodem\.net|mywifiext\.(?:net|com)|asusrouter\.com|router\.asus\.com|'
        . 'miwifi\.com|huaweimobilewifi\.com|dlinkrouter\.local|airtelwifi\.com|zyxel\.ip|speedport\.ip|easy\.box|'
        . 'duckdns\.org|no-ip\.(?:com|org|biz|info)|noip\.me|ddns\.net|hopto\.org|zapto\.org|sytes\.net|serveftp\.com|dyndns\.org|dyndns\.info|'
        . 'dynu\.net|dnsalias\.(?:com|net|org)|homeip\.net|synology\.me|myds\.me|myqnapcloud\.com|tailscale\.net|ts\.net|'
        . 'ngrok\.io|ngrok\.app|ngrok-free\.app|ngrok-free\.dev|ngrok\.dev|trycloudflare\.com|loca\.lt|localtunnel\.me|serveo\.net|'
        . 'localhost\.run|lhr\.life|pagekite\.me|telebit\.cloud|devtunnels\.ms|github\.dev|gitpod\.io|webcontainer\.io';

    /** Alan adı sonu (URL / alan adı biçimli sorgu ve gizlenmiş e-posta için). */
    private const TLD = 'com|net|org|gov|edu|tr|io|me|info|biz|co|app|dev|xyz|de|uk|eu|online|site|ai|tv|us|ru|nl|fr|it|es|pro|shop|store|tech|club|web|blog|k12|bel|gen|pol|tsk|name|az|cc';

    /** ASCII katlama (ad karşılaştırması; karakter başına bir karakter — konumlar korunur). */
    private const KATLA = ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u', 'é' => 'e', 'è' => 'e',
        'ê' => 'e', 'ë' => 'e', 'á' => 'a', 'à' => 'a', 'ä' => 'a', 'í' => 'i', 'ì' => 'i', 'ï' => 'i', 'ó' => 'o', 'ò' => 'o', 'ô' => 'o', 'ú' => 'u',
        'ù' => 'u', 'ñ' => 'n', 'İ' => 'i', 'I' => 'i'];

    /** Türkçe çekim ekleri (katlanmış; ünlü uyumuna göre): kesin ad + ek ("ahmetin", "hasana") ad sayılır. Çoğul ek bilerek yok (erenler). */
    private const EK_INCE = ['e', 'i', 'u', 'ye', 'yi', 'yu', 'in', 'un', 'nin', 'nun', 'de', 'te', 'den', 'ten', 'le', 'yle'];
    private const EK_KALIN = ['a', 'i', 'u', 'ya', 'yi', 'yu', 'in', 'un', 'nin', 'nun', 'da', 'ta', 'dan', 'tan', 'la', 'yla'];

    /** @var array<string, mixed>|null sözlük (yapısı: sozluk() dönüş türü) */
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
            // QA yeniden denetim n5 (kullanıcı kararı: kabul + not)
            'Aynı döneme ait çok sayıda örtüşen rapor birlikte değerlendirilirse küçük sayılar daraltılabilir; aynı alıcıya aynı dönemi kapsayan '
                . 'çok sayıda rapor verilmemelidir.',
        ];
    }

    // ---------------- Arama sorguları ----------------

    /** Sorgu raporda gösterilebilir mi (eşikler çağıranda; burada yalnız içerik süzgeci). */
    public static function sorguGosterilebilir(string $q, bool $sonucVar = false): bool
    {
        return self::sorguNedeni($q, $sonucVar) === null;
    }

    /**
     * Sorgunun rapordaki (ve süzgeçteki) biçimi: KisiselBicim::metin (Unicode NFKC — intl yoksa tam genişlik karakterler ve Unicode
     * boşluklar elle —, her Unicode rakamı ASCII'ye), sonra Gunluk::normal (Türkçe küçük harf, tek boşluk).
     */
    public static function sorguMetni(string $q): string
    {
        return Gunluk::normal(KisiselBicim::metin($q, false));
    }

    /**
     * Sorgu neden gösterilemez (test ve belge için kısa kod) ya da null. Kodlar: bos, uzun (60+ karakter ya da 5'ten çok sözcük), yazi
     * (Latin dışı yazı, emoji, sıfır genişlikli/olağan dışı karakter), kisisel (kayıt anı biçimleri — KisiselBicim: sağlamalı TCKN/VKN,
     * IBAN, telefon, kart, etiketli numara, aralıksız 10+ hane — ve Search::kisiselTur), eposta (@, [at], (at), " at ", [dot], " dot ",
     * e-posta sağlayıcısı), ip (IPv4/IPv6, iki noktasız ve "nokta" yazımı dahil), rakam (her türlü ayırıcıyla ya da 1–3 harfle bölünmüş
     * 7+ rakam), url, iban, plaka, adres, anlamsiz, ad (ad/soyad, bitişik ad+soyad, rakamlı ad; SONUÇ BULAN sorguda da). $sonucVar artık
     * kullanılmıyor (geri uyum).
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
        // Kayıt anı tanıyıcısı (KisiselBicim: sağlamalı TCKN/VKN, telefon, kart, IBAN, e-posta, IP, aralıksız 10+ hane) ek katman olarak;
        // Search::kisiselTur (sağlamasız 10/11 hane) da düşürür. Aşağıdaki kurallar bundan sıkıdır (rapor süzgeci sıkı kalır).
        $tur = KisiselBicim::tur($q);
        if ($tur === 'eposta' || $tur === 'ip') {
            return $tur;
        }
        if ($tur !== null || Search::kisiselTur($q) !== null) {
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
        // Harf + rakam karışık sözcükte 1–3 harfle bölünmüş rakamlar da birleşir ("tc 123x456x789x01", "1a2b3c4d5e6f7"; QA n7)
        $harfli = (string) preg_replace('/(?<=[0-9])[^\s0-9]{1,3}(?=[0-9])/u', '', $q);
        if (preg_match('/[0-9]{7,}/', $birlesik) || preg_match('/[0-9]{7,}/', $harfli) || Search::kisiselTur($birlesik) !== null) {
            return 'rakam';
        }
        if (KisiselBicim::epostaGizli($q, true)) {
            return 'eposta';
        }
        if (preg_match('~://|\bwww\s*\.|(?<![\p{L}0-9])[\p{L}0-9-]{2,}(?:\s*\.\s*|\s+(?:nokta|dot)\s+)(?:' . self::TLD . ')(?![\p{L}0-9])~u', $q)
            || preg_match('~(?<![\p{L}0-9])[\p{L}0-9-]{2,}\s+(?:com|net|org|gov|edu|k12|bel|gen|av|biz|info)\s+tr(?![\p{L}0-9])~u', $q)) {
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

    /**
     * IP deseni (geniş: KisiselBicim::ipVar($q, true)) — IPv4 her ayırıcıyla 4 öbek, "nokta"/"dot" yazımı, IPv6 iki noktalı ve iki noktasız
     * ("2001-db8--1", "2001.db8.0.1", "2001 db8 85a3 8a2e 7334"; QA n7).
     */
    public static function ipVar(string $q): bool
    {
        return KisiselBicim::ipVar($q, true);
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
            if ($atla[$i]) {
                continue;
            }
            if (!preg_match('/^\p{L}{2,}$/u', $w)) {
                // Harf + rakam karışık sözcük ("ahmet1985", "ahmetyilmaz1985"; QA n7): rakamlar atılıp harf kısmı denetlenir
                $harf = (string) preg_replace('/[0-9]+/', '', $w);
                $harfOzgun = (string) preg_replace('/[0-9]+/', '', $sozcukler[$i]);
                if (preg_match('/[0-9]/', $w) && preg_match('/^\p{L}{2,}$/u', $harf) && !self::sozlukte($s['belirsiz'], $harfOzgun, $harf)
                    && (self::sozlukte($s['kesin'], $harfOzgun, $harf) || self::bitisikAd($harfOzgun, $harf, $s))) {
                    return true;
                }
                continue;
            }
            $o = $sozcukler[$i];
            if (self::sozlukte($s['kesin'], $o, $w)) {
                return true;
            }
            if (self::sozlukte($s['belirsizAd'], $o, $w)) {
                $bAd++;
                continue;
            }
            if (self::sozlukte($s['belirsizSoyad'], $o, $w)) {
                $bSoyad++;
                continue;
            }
            if (self::sozlukte($s['belirsiz'], $o, $w)) {
                continue; // belirsiz listede ama ad/soyad listesinde değil (yer adı): ek denetimi de yok
            }
            if (self::ekliAd($o, $w, $s['kesin'], $s['ekliSozcuk']) || self::bitisikAd($o, $w, $s)) {
                return true;
            }
        }
        return $bAd >= 1 && $bAd + $bSoyad >= 2;
    }

    /**
     * Kesin ad + çekim eki ("ahmetin", "hasanın", "ayşeye"): kök en az 3 harf, ek ünlü uyumuna uygun (kökün son ünlüsü; "sinema" =
     * "sinem" + "a" uyumsuz → ad değil). Kök yazım uyumuyla aranır: "yaşını", "eşinin" (ş) "yasin"/"esin" değildir, ama ASCII "yasinin",
     * "esinin" addır (QA bakım turu m5). 'ekliSozcuk': ASCII yazımı da kök + ek olan olağan sözcükler ("arife", "tarhana") ad sayılmaz.
     * @param array<string, true> $kesin
     * @param array<string, true> $ekliSozcuk
     */
    private static function ekliAd(string $ozgun, string $katli, array $kesin, array $ekliSozcuk = []): bool
    {
        if (isset($ekliSozcuk[$katli])) {
            return false;
        }
        $boy = mb_strlen($katli);
        for ($k = $boy - 1; $k >= 3; $k--) {
            $kok = mb_substr($katli, 0, $k);
            if (!self::sozlukte($kesin, mb_substr($ozgun, 0, $k), $kok)) {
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

    /**
     * Bitişik yazılmış ad + soyad ("ahmetyilmaz", "ayseyilmaz"; QA n7): sözcük, sözlükteki bir ad (en az 3 harf) ile sözlükteki bir SOYAD
     * (en az 3 harf) birleşimiyse true. Ad + ad ("bayram"+"lara", "ali"+"mına") bilerek sayılmaz (olağan sözcüklerle çakışıyor); iki
     * parça da 'belirsiz' ise ("can"+"kaya" değil; "sultan"+"gazi") ad sayılmaz. Tek sözcüklük yerleşik adlar ("çankaya", "yunusemre")
     * 'ifadeler'den çıkarıldığı için buraya gelmez.
     * @param array{ad: array<string, true>, soyad: array<string, true>, belirsiz: array<string, true>} $s
     */
    private static function bitisikAd(string $ozgun, string $w, array $s): bool
    {
        $boy = mb_strlen($w);
        for ($k = 3; $k <= $boy - 3; $k++) {
            $on = mb_substr($w, 0, $k);
            $son = mb_substr($w, $k);
            if (self::sozlukte($s['ad'], mb_substr($ozgun, 0, $k), $on) && self::sozlukte($s['soyad'], mb_substr($ozgun, $k), $son)
                && !(isset($s['belirsiz'][$on]) && isset($s['belirsiz'][$son]))) {
                return true;
            }
        }
        return false;
    }

    /**
     * Katlanmış $katli kümede mi VE özgün yazım sözlükteki bir yazımla uyumlu mu: her harf ya aynı, ya sözlük harfinin ASCII karşılığı
     * ("ayse" = "ayşe", "sukru" = "şükrü"), ya da ı/i (büyük harfle "YASIN" → "yasın"). Türkçe harfi sözlükte olmayan yerde taşıyan sözcük
     * o ad değildir: "yaşın" ≠ "yasin", "eşin" ≠ "esin", "çan" ≠ "can" (QA n1).
     * @param array<string, true> $kume
     */
    private static function sozlukte(array $kume, string $ozgun, string $katli): bool
    {
        if (!isset($kume[$katli])) {
            return false;
        }
        $o = mb_str_split($ozgun);
        foreach (self::sozluk()['yazim'][$katli] ?? [] as $yazim) {
            $y = mb_str_split($yazim);
            if (count($y) !== count($o)) {
                continue;
            }
            $uyar = true;
            foreach ($o as $p => $c) {
                if ($c !== $y[$p] && $c !== self::katla($y[$p]) && !(($c === 'ı' || $c === 'i') && ($y[$p] === 'ı' || $y[$p] === 'i'))) {
                    $uyar = false;
                    break;
                }
            }
            if ($uyar) {
                return true;
            }
        }
        return false;
    }

    /** @return array{kesin: array<string, true>, belirsiz: array<string, true>, belirsizAd: array<string, true>, belirsizSoyad: array<string, true>, ad: array<string, true>, soyad: array<string, true>, yazim: array<string, array<string, string>>, ekliSozcuk: array<string, true>, ifadeler: list<list<string>>} */
    private static function sozluk(): array
    {
        if (self::$sozluk !== null) {
            return self::$sozluk;
        }
        $v = require dirname(__DIR__, 2) . '/data/rapor/adlar.php';
        $yazim = [];
        foreach (array_merge($v['erkek'], $v['kadin'], $v['soyad'], $v['belirsiz']) as $x) {
            $x = mb_strtolower(trim($x));
            $yazim[self::katla($x)][$x] = $x;
        }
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
            'ad' => $ad,
            'soyad' => $soyad,
            'yazim' => $yazim,
            'ekliSozcuk' => $k($v['ekliSozcuk'] ?? []),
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
     * müşteri numarası); IC_TLD (yerel/iç adlar: localhost, .local, .lan, .internal, .home.arpa, .box, .router …) ve IC_ALAN (joker DNS,
     * *.ipv6-literal.net, fritz.box ve modem adları, kişisel dinamik DNS, tünel adresleri); iki noktasız IPv6 / onaltılık öbek gömülü ad
     * ("2001-db8--1.ipv6-literal.net"); tek etiketli (noktasız) ad; kendi sitemiz ve alt alanları.
     */
    public static function alanAdi(string $d): ?string
    {
        $d = rtrim(mb_strtolower(trim($d)), '.');
        $d = (string) preg_replace('/^www\./', '', $d);
        if ($d === '' || strlen($d) > 100 || filter_var(trim($d, '[]'), FILTER_VALIDATE_IP) !== false
            || !preg_match('/^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,24}$/', $d)
            || preg_match('/(?:^|\.)(?:' . self::IC_TLD . ')$/', $d)
            || preg_match('/(?:^|\.)(?:' . self::IC_ALAN . ')$/', $d)
            || preg_match('/(?<![0-9])[0-9]{1,3}[.\-][0-9]{1,3}[.\-][0-9]{1,3}[.\-][0-9]{1,3}(?![0-9])/', $d)
            || preg_match('/[0-9]{5,}/', $d)
            || KisiselBicim::ipVar(str_replace('.', ' ', (string) preg_replace('/\.[a-z0-9-]+\.[a-z]{2,24}$/', '', $d)), true)) {
            return null;
        }
        // Alt alan adında kişi adı (QA bakım turu m5: "ahmet-yilmaz.blogspot.com", "ayse.kaya.wordpress.com", "ahmetyilmaz.github.io"):
        // kayıtlı alan (son iki etiket; .com.tr gibi ikinci düzeyde son üç) dışındaki etiketler ad süzgecinden geçer
        $kayitli = preg_match('/\.(?:com|net|org|gov|edu|k12|bel|gen|av|biz|info|tv|web|name|tsk|pol|dr|bbs|tel)\.tr$/', $d) ? 3 : 2;
        $etiket = explode('.', $d);
        if (count($etiket) > $kayitli) {
            $alt = preg_split('/[.\-_]+/', implode('.', array_slice($etiket, 0, -$kayitli)), -1, PREG_SPLIT_NO_EMPTY) ?: [];
            if ($alt !== [] && self::adVar($alt)) {
                return null;
            }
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
