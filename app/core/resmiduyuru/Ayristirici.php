<?php
declare(strict_types=1);

namespace App\Core\ResmiDuyuru;

use App\Core\Duyurular;
use App\Core\Guncelleme\Istemci as GuvenliIstemci;
use App\Core\Guncelleme\IstemciHatasi;
use App\Core\Guncelleme\RgFihrist;

/**
 * Kaynak başına ayrıştırıcılar — ağsız, saf işlevler (testler kaydedilmiş örnek sayfalarla sınar). Her biri
 * list<array{baslik, url, tarih: ?string}> döndürür; bağlantılar burada mutlak adrese çevrilir ve guvenliUrl()'den geçmeyen kayıt
 * atlanır (Duyurular::kaydet aynı denetimi bir kez daha yapar). Yapı tanınmazsa boş liste döner; toplayıcı bunu hata sayar.
 */
final class Ayristirici
{
    /** Ay adının ilk üç harfi (küçük, Türkçe) => ay; tam ad ve "Oca", "Şub" gibi kısaltmalar aynı anahtara düşer. */
    private const AYLAR = ['oca' => 1, 'şub' => 2, 'mar' => 3, 'nis' => 4, 'may' => 5, 'haz' => 6, 'tem' => 7,
        'ağu' => 8, 'eyl' => 9, 'eki' => 10, 'kas' => 11, 'ara' => 12];

    /**
     * Resmî Gazete'den yalnız vergi, sosyal güvenlik ve ticaretle ilgili başlıklar alınır. Sözcük kökleri bilinçli olarak dar:
     * "şirket" ya da "tescil" gibi geniş sözcükler kamulaştırma ve imar kararlarını da yakalıyordu.
     */
    public const RG_KONU_DESENI = '/vergi|harç|gümrük|katma değer|özel tüketim|damga|stopaj|tahsilat genel tebliğ|amme alacak|gecikme zammı'
        . '|tecil|yeniden değerleme|fonu? kesintisi|muhasebe|fatura|sosyal güvenlik|sosyal sigorta|genel sağlık sigortası'
        . '|işsizlik sigortası|asgari ücret|prim |emeklilik|ticaret|ticari/u';

    /**
     * @return list<array{baslik: string, url: string, tarih: ?string}>
     */
    public static function ayristir(string $tur, string $govde, string $taban, string $gun): array
    {
        return match ($tur) {
            'sgk' => self::sgk($govde, $taban),
            'hmb' => self::hmb($govde),
            'ticaret' => self::ticaret($govde, $taban),
            'resmi_gazete' => self::resmiGazete($govde, $gun),
            'kgk' => self::kgk($govde, $taban),
            'tcmb' => self::tcmb($govde),
            'tuik' => self::tuik($govde),
            'tbmm' => self::tbmm($govde),
            'dijitalgib' => self::dijitalGib($govde),
            default => throw new \InvalidArgumentException('Bilinmeyen ayrıştırıcı: ' . $tur),
        };
    }

    /** SGK /duyuru: a.announcement-card → .announcement-title, tarih .date-day/.date-month/.date-year (Türkçe ay adı). */
    public static function sgk(string $html, string $taban): array
    {
        $xp = self::xpath($html);
        $out = [];
        foreach ($xp->query('//a[contains(concat(" ", normalize-space(@class), " "), " announcement-card ")]') ?: [] as $a) {
            /** @var \DOMElement $a */
            $baslik = self::metin($xp, './/*[contains(concat(" ", normalize-space(@class), " "), " announcement-title ")]', $a);
            $gun = self::metin($xp, './/*[contains(@class, "date-day")]', $a);
            $ay = self::ayNo(self::metin($xp, './/*[contains(@class, "date-month")]', $a));
            $yil = self::metin($xp, './/*[contains(@class, "date-year")]', $a);
            $tarih = ctype_digit($gun) && ctype_digit($yil) && $ay > 0 ? sprintf('%04d-%02d-%02d', (int) $yil, $ay, (int) $gun) : null;
            self::ekle($out, $baslik, $a->getAttribute('href'), $taban, Duyurular::gecerliTarih($tarih));
        }
        return $out;
    }

    /**
     * Hazine ve Maliye Bakanlığı: WordPress REST yanıtı (JSON dizi). Kamuya açık sayfa /duyuru/{slug}; sitenin kendi ön yüzü her yazıyı
     * bu yolla açar (yanıttaki "link" alanı arka uç alan adını gösterdiği için kullanılmaz).
     */
    public static function hmb(string $json): array
    {
        try {
            $d = GuvenliIstemci::json($json);
        } catch (IstemciHatasi) {
            return [];
        }
        $out = [];
        foreach ($d as $x) {
            if (!is_array($x) || !is_string($x['slug'] ?? null) || !preg_match('/^[a-z0-9%_-]{1,200}$/i', $x['slug'])) {
                continue;
            }
            $baslik = is_array($x['title'] ?? null) && is_string($x['title']['rendered'] ?? null) ? $x['title']['rendered'] : '';
            $tarih = is_string($x['date'] ?? null) ? Duyurular::gecerliTarih(substr($x['date'], 0, 10)) : null;
            self::ekle($out, $baslik, 'https://www.hmb.gov.tr/duyuru/' . $x['slug'], null, $tarih);
        }
        return $out;
    }

    /**
     * Ticaret Bakanlığı /duyurular: ul.dizin-content > li > a, başlık h5. Listede tarih alanı yok; bazı duyuruların başlığı ya da
     * bağlantısı "… - 10.12.2026" / "…-10-12-2026" ile bitiyor, varsa o alınır (yoksa bulunduğu gün gösterilir).
     */
    public static function ticaret(string $html, string $taban): array
    {
        $xp = self::xpath($html);
        $out = [];
        foreach ($xp->query('//ul[contains(concat(" ", normalize-space(@class), " "), " dizin-content ")]/li/a') ?: [] as $a) {
            /** @var \DOMElement $a */
            $baslik = self::metin($xp, './/h5', $a);
            $href = $a->getAttribute('href');
            self::ekle($out, $baslik, $href, $taban, self::sondakiTarih($baslik) ?? self::sondakiTarih((string) parse_url($href, PHP_URL_PATH)));
        }
        return $out;
    }

    /**
     * KGK (Son Yayımlananlar ve Duyurular aynı yapıda): div.v2-announcement-item → tarih p.v2-anouncement-item-date-day / -month
     * ("KAS.", "EKİ.") / -year, başlık ve bağlantı div.v2-anouncement-item-title a ("anouncement" yazımı sitenin kendisinde). Bağlantılar
     * kodlanmamış Türkçe harf ve sonda boşluk taşıyabilir (adresDuzelt).
     */
    public static function kgk(string $html, string $taban): array
    {
        $xp = self::xpath($html);
        $out = [];
        foreach ($xp->query('//div[contains(concat(" ", normalize-space(@class), " "), " v2-announcement-item ")]') ?: [] as $d) {
            /** @var \DOMElement $d */
            $a = $xp->query('.//div[contains(@class, "v2-anouncement-item-title")]//a[@href]', $d);
            $a = $a && $a->length > 0 ? $a->item(0) : null;
            if (!$a instanceof \DOMElement) {
                continue;
            }
            $gun = self::metin($xp, './/p[contains(@class, "v2-anouncement-item-date-day")]', $d);
            $ay = self::ayNo(self::metin($xp, './/p[contains(@class, "v2-anouncement-item-date-month")]', $d));
            $yil = self::metin($xp, './/p[contains(@class, "v2-anouncement-item-date-year")]', $d);
            $tarih = ctype_digit($gun) && ctype_digit($yil) && $ay > 0 ? sprintf('%04d-%02d-%02d', (int) $yil, $ay, (int) $gun) : null;
            self::ekle($out, (string) preg_replace('/\s+/u', ' ', $a->textContent), self::adresDuzelt($a->getAttribute('href')), $taban,
                Duyurular::gecerliTarih($tarih));
        }
        return $out;
    }

    /**
     * TCMB basın duyuruları (resmî Atom akışı): entry → title, link[href], published ("13 Ara 2026 12:00:00"). Akıştaki bağlantılar
     * http:// ile geliyor; aynı sayfa https ile de açıldığından https'e çevrilir (yoksa guvenliUrl reddeder).
     */
    public static function tcmb(string $xml): array
    {
        try {
            $x = GuvenliIstemci::xml($xml);
        } catch (IstemciHatasi) {
            return [];
        }
        $out = [];
        foreach ($x->entry ?? [] as $e) {
            $href = '';
            foreach ($e->link ?? [] as $l) {
                $rel = (string) ($l['rel'] ?? 'alternate');
                if ($rel === 'alternate' || $rel === '') {
                    $href = (string) $l['href'];
                    break;
                }
            }
            $tarih = null;
            if (preg_match('/^\s*(\d{1,2})\s+(\S+)\s+(\d{4})\b/u', (string) ($e->published ?? ''), $m) && ($ay = self::ayNo($m[2])) > 0) {
                $tarih = Duyurular::gecerliTarih(sprintf('%04d-%02d-%02d', (int) $m[3], $ay, (int) $m[1]));
            }
            self::ekle($out, (string) ($e->title ?? ''), self::httpsYap($href), null, $tarih);
        }
        return $out;
    }

    /**
     * TÜİK veri portalı son yayımlananlar (JSON {"data": [...]}): yalnız typeId 1 (haber bülteni); tablolar (2, başka siteye gider) ve
     * mikro veri setleri (6) alınmaz. Bülten adı her ay aynı olduğundan başlık "Ad (Dönem)". Kamuya açık sayfa /tr/press/{no}.
     */
    public static function tuik(string $json): array
    {
        try {
            $d = GuvenliIstemci::json($json);
        } catch (IstemciHatasi) {
            return [];
        }
        $out = [];
        foreach ((array) ($d['data'] ?? []) as $x) {
            if (!is_array($x) || (int) ($x['typeId'] ?? 0) !== 1 || !is_string($x['url'] ?? null)
                || !preg_match('#^/tr/press/(\d{1,10})$#', $x['url'], $m) || !is_string($x['name'] ?? null)) {
                continue;
            }
            $donem = is_string($x['period'] ?? null) ? trim($x['period']) : '';
            $tarih = is_string($x['date'] ?? null) ? Duyurular::gecerliTarih(substr($x['date'], 0, 10)) : null;
            self::ekle($out, trim($x['name']) . ($donem !== '' ? ' (' . $donem . ')' : ''), 'https://veriportali.tuik.gov.tr/tr/press/' . $m[1], null, $tarih);
        }
        return $out;
    }

    /**
     * TBMM kabul edilen kanunlar (sitenin kanun sorgusunun JSON yanıtı): kanunlarNoLink (<a href="/Yasama/Kanun/{GUID}">7599</a>),
     * kabulTarihi (GG/AA/YYYY; yürürlük değil, kabul tarihi), basligi (BÜYÜK HARF → başlık biçimi). Başlık "Ad (Kanun No. 7599)".
     */
    public static function tbmm(string $json): array
    {
        try {
            $d = GuvenliIstemci::json($json);
        } catch (IstemciHatasi) {
            return [];
        }
        $out = [];
        foreach ((array) ($d['data'] ?? []) as $x) {
            if (!is_array($x) || !is_string($x['kanunlarNoLink'] ?? null) || !is_string($x['basligi'] ?? null)
                || !preg_match('#href="/Yasama/Kanun/([0-9A-Fa-f]{8}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{4}-[0-9A-Fa-f]{12})"[^>]*>\s*(\d{1,5})\s*<#',
                    $x['kanunlarNoLink'], $m)) {
                continue;
            }
            $tarih = null;
            if (is_string($x['kabulTarihi'] ?? null) && preg_match('#^(\d{2})/(\d{2})/(\d{4})$#', trim($x['kabulTarihi']), $t)) {
                $tarih = Duyurular::gecerliTarih($t[3] . '-' . $t[2] . '-' . $t[1]);
            }
            self::ekle($out, self::baslikHarfi($x['basligi']) . ' (Kanun No. ' . $m[2] . ')', 'https://www.tbmm.gov.tr/Yasama/Kanun/' . strtoupper($m[1]),
                null, $tarih);
        }
        return $out;
    }

    /** Dijital Vergi Dairesi duyuru kategorileri (kategoriId => görünen ad); 3 sitenin kendisi olduğu için başlığa eklenmez. */
    private const DIJITAL_GIB_KATEGORI = [1 => 'İnternet Vergi Dairesi', 2 => 'İnteraktif Vergi Dairesi', 4 => 'e-Beyanname',
        10 => 'Defter Beyan Sistemi'];

    /**
     * Dijital Vergi Dairesi duyuruları (sitenin kendi /duyurular sayfasının listeleme ucu; JSON {"duyurular": [...]}): id, duyuruBaslik,
     * kategoriId, eklenmeTarihi (sitenin listede gösterdiği tarih). Yanıttaki duyuru metni ve özeti alınmaz. Kamuya açık sayfa
     * /duyurular#{kategoriId}/{id}: site istemci yönlendirmesiyle (adres parçası) duyuruyu açar; parça kaydın kimliği olduğundan
     * urlAnahtar() bu biçimdeki parçayı atmaz. Aynı gün aynı başlıkla farklı sistemler için duyuru çıkabildiğinden (e-Beyanname ve
     * Defter Beyan Sistemi'nde "Katma Değer Vergisi Beyannamesinde Değişiklik") başlığa sistemin adı eklenir.
     */
    public static function dijitalGib(string $json): array
    {
        try {
            $d = GuvenliIstemci::json($json);
        } catch (IstemciHatasi) {
            return [];
        }
        $out = [];
        foreach ((array) ($d['duyurular'] ?? []) as $x) {
            if (!is_array($x) || !is_string($x['id'] ?? null) || !preg_match('/^[A-Za-z0-9_-]{1,64}$/', $x['id'])
                || !is_string($x['duyuruBaslik'] ?? null)) {
                continue;
            }
            $kat = is_int($x['kategoriId'] ?? null) || (is_string($x['kategoriId'] ?? null) && ctype_digit($x['kategoriId']))
                ? (int) $x['kategoriId'] : 0;
            $tarihHam = is_string($x['eklenmeTarihi'] ?? null) ? $x['eklenmeTarihi'] : (is_string($x['baslangicTarihi'] ?? null) ? $x['baslangicTarihi'] : '');
            $baslik = trim(Duyurular::temizBaslik($x['duyuruBaslik']));
            if ($baslik !== '' && isset(self::DIJITAL_GIB_KATEGORI[$kat])) {
                $baslik .= ' (' . self::DIJITAL_GIB_KATEGORI[$kat] . ')';
            }
            self::ekle($out, $baslik, 'https://dijital.gib.gov.tr/duyurular#' . $kat . '/' . $x['id'], null,
                Duyurular::gecerliTarih(substr($tarihHam, 0, 10)));
        }
        return $out;
    }

    /**
     * BÜYÜK HARFLİ başlığı Türkçe başlık biçimine çevirir ("BAZI KANUNLARDA DEĞİŞİKLİK" → "Bazı Kanunlarda Değişiklik"); bağlaçlar
     * (ve, ile, veya) küçük kalır, ilk sözcük her zaman büyük harfle başlar.
     */
    public static function baslikHarfi(string $s): string
    {
        $sozcukler = preg_split('/(\s+)/u', trim(self::kucuk($s)), -1, PREG_SPLIT_DELIM_CAPTURE) ?: [];
        $ilk = true;
        foreach ($sozcukler as $i => $w) {
            if ($w === '' || preg_match('/^\s+$/u', $w)) {
                continue;
            }
            if ($ilk || !in_array($w, ['ve', 'ile', 'veya'], true)) {
                $bas = mb_substr($w, 0, 1);
                $sozcukler[$i] = (['i' => 'İ', 'ı' => 'I'][$bas] ?? mb_strtoupper($bas)) . mb_substr($w, 1);
            }
            $ilk = false;
        }
        return implode('', $sozcukler);
    }

    /** Kurumun yazdığı bağlantıyı adres hâline getirir: baştaki/sondaki boşluk atılır, ASCII dışı harf ve iç boşluk yüzde-kodlanır. */
    public static function adresDuzelt(string $href): string
    {
        return (string) preg_replace_callback('/[^\x21-\x7E]/', static fn (array $m): string => rawurlencode($m[0]), trim($href));
    }

    /** http:// ile verilmiş .gov.tr bağlantısını https:// yapar (başka alan adına dokunmaz; guvenliUrl yine denetler). */
    public static function httpsYap(string $url): string
    {
        $url = trim($url);
        $host = strtolower((string) parse_url($url, PHP_URL_HOST));
        return preg_match('#^http://#i', $url) && str_ends_with($host, '.gov.tr') ? 'https://' . substr($url, 7) : $url;
    }

    /** Metnin sonundaki GG.AA.YYYY ya da GG-AA-YYYY tarihi (ayraçla ayrılmış; parantez içinde olabilir). */
    public static function sondakiTarih(string $s): ?string
    {
        if (!preg_match('/(?:^|[\s\-–(\/])(\d{1,2})[.\-](\d{1,2})[.\-](\d{4})\)?\s*$/u', $s, $m)) {
            return null;
        }
        return Duyurular::gecerliTarih(sprintf('%04d-%02d-%02d', (int) $m[3], (int) $m[2], (int) $m[1]));
    }

    /** Resmî Gazete günlük fihristi (windows-1254; RgFihrist::coz) → konu süzgecinden geçen başlıklar; tarih fihristin günü. */
    public static function resmiGazete(string $ham, string $gun): array
    {
        $out = [];
        foreach (RgFihrist::coz($ham, $gun) as $x) {
            if (self::rgKonuUygun($x['baslik'])) {
                self::ekle($out, $x['baslik'], $x['url'], null, $gun);
            }
        }
        return $out;
    }

    public static function rgKonuUygun(string $baslik): bool
    {
        return (bool) preg_match(self::RG_KONU_DESENI, self::kucuk($baslik) . ' ');
    }

    /**
     * Türkçe küçük harf: mb_strtolower "I"yı "i", "İ"yi "i̇" (noktalı birleşik) yapar; önce Türkçe eşleri yazılır. Ayrışık yazılmış
     * "İ" (I + U+0307) ve kaynakta zaten küçültülmüş "i̇" de düz "i" olur.
     */
    public static function kucuk(string $s): string
    {
        return str_replace("i\u{0307}", 'i', mb_strtolower(str_replace(["I\u{0307}", 'I', 'İ'], ['i', 'ı', 'i'], $s)));
    }

    /** Türkçe ay adı ya da kısaltması (büyük/küçük harf fark etmez) → 1–12; tanınmazsa 0. */
    public static function ayNo(string $ad): int
    {
        return self::AYLAR[mb_substr(self::kucuk(trim($ad, " .\t\n")), 0, 3)] ?? 0;
    }

    /**
     * Kaynak tanımındaki isteğe bağlı süzgeçler (Duyurular::KAYNAKLAR: izin, dislama, koru, kesin, haric_alanlar; boş liste = süzgeç
     * kapalı). Sözcükler Türkçe küçük harfle başlıkta aranır ("^" ile başlayan sözcük yalnız başlığın başında eşleşir: "^bazı kanunlarda"
     * torba kanunu yakalar, "Çocuk Koruma Kanunu ile Bazı Kanunlarda…" başlığını yakalamaz); koru sözcüğü geçen başlığa dislama uygulanmaz, kesin her durumda; alan adı kendisi ve alt
     * alanlarıyla eşleşir. Kayıttaki başka alanlar (ör. id) korunur.
     * @param list<array{baslik: string, url: string, tarih: ?string}> $kayitlar
     * @param array<string, mixed> $kaynak
     * @return list<array{baslik: string, url: string, tarih: ?string}>
     */
    public static function suz(array $kayitlar, array $kaynak): array
    {
        $izin = array_map([self::class, 'kucuk'], (array) ($kaynak['izin'] ?? []));
        $dislama = array_map([self::class, 'kucuk'], (array) ($kaynak['dislama'] ?? []));
        $koru = array_map([self::class, 'kucuk'], (array) ($kaynak['koru'] ?? []));
        $kesin = array_map([self::class, 'kucuk'], (array) ($kaynak['kesin'] ?? []));
        $alanlar = array_map('strtolower', (array) ($kaynak['haric_alanlar'] ?? []));
        $icinde = static fn (string $metin, array $sozcukler): bool => (bool) array_filter($sozcukler,
            static fn (string $s): bool => $s !== '' && $s !== '^'
                && (str_starts_with($s, '^') ? str_starts_with($metin, substr($s, 1)) : str_contains($metin, $s)));
        return array_values(array_filter($kayitlar, static function (array $k) use ($izin, $dislama, $koru, $kesin, $alanlar, $icinde): bool {
            $b = self::kucuk($k['baslik']);
            if (($izin && !$icinde($b, $izin)) || $icinde($b, $kesin) || ($icinde($b, $dislama) && !$icinde($b, $koru))) {
                return false;
            }
            $host = strtolower((string) parse_url($k['url'], PHP_URL_HOST));
            foreach ($alanlar as $al) {
                if ($al !== '' && ($host === $al || str_ends_with($host, '.' . $al))) {
                    return false;
                }
            }
            return true;
        }));
    }

    /** @param list<array{baslik: string, url: string, tarih: ?string}> $out */
    private static function ekle(array &$out, string $baslik, string $href, ?string $taban, ?string $tarih): void
    {
        $baslik = Duyurular::temizBaslik($baslik);
        $url = Duyurular::guvenliUrl($href, $taban);
        if ($baslik === '' || $url === null) {
            return;
        }
        $anahtar = Duyurular::urlAnahtar($url);
        foreach ($out as $v) {
            if (Duyurular::urlAnahtar($v['url']) === $anahtar) {
                return;
            }
        }
        $out[] = ['baslik' => $baslik, 'url' => $url, 'tarih' => $tarih];
    }

    private static function xpath(string $html): \DOMXPath
    {
        $doc = new \DOMDocument();
        $onceki = libxml_use_internal_errors(true);
        try {
            if (trim($html) !== '') {
                // Kodlama bildirimi: DOMDocument aksi hâlde ISO-8859-1 varsayar ve Türkçe harfler bozulur
                $doc->loadHTML('<?xml encoding="UTF-8">' . $html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_COMPACT);
            }
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($onceki);
        }
        return new \DOMXPath($doc);
    }

    private static function metin(\DOMXPath $xp, string $sorgu, \DOMNode $baglam): string
    {
        $n = $xp->query($sorgu, $baglam);
        return $n && $n->length > 0 ? trim((string) preg_replace('/\s+/u', ' ', (string) $n->item(0)?->textContent)) : '';
    }
}
