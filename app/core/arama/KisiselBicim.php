<?php
declare(strict_types=1);

namespace App\Core\Arama;

use App\Core\TextMatch;

/**
 * Kişisel veri BİÇİMİ tanıyıcısı (tek yer): arama günlüğünün kayıt anı süzgeci (Gunluk::hassas) ve dışarı verilen raporun sorgu
 * süzgeci (App\Core\Rapor\Gizlilik, ek katman olarak) bunu kullanır. Saf işlevler; veritabanı yok.
 *
 * Kullanıcı kararı (PDF rapor bakım turu n3, 2026-12-06): kayıt anında yalnız kişisel veri biçimleri düşer —
 *  - e-posta: "@" (tam genişlik ＠ / küçük ﹫ dahil, NFKC) ve gizlenmiş yazımlar ([at] (at), "x at gmail", "x at firma dot com");
 *  - IBAN: "tr" + en az 22 hane (her ayırıcıyla), ya da 24 haneli öbek dizisi TR IBAN sağlamasını (mod 97) tutuyorsa;
 *  - TCKN (11 hane, iki sağlama hanesi), VKN (10 hane, GİB sağlama algoritması);
 *  - telefon (TR cep 5xx, sabit hat alan kodu listesi; 0 / 90 / 0090 / +90 önekli ya da öneksiz);
 *  - kart (13–19 hane, Luhn + kart ağı öneki + yaygın öbek düzeni 4-4-4-4 / 4-6-5);
 *  - aralıksız 10+ hane; IP adresi (IPv4 noktalı ya da tutarlı ayırıcılı, "nokta"/"dot" yazımı; IPv6 iki noktalı);
 *  - etiketli numara (sağlamasız da): "tc/kimlik/vkn" + 10–11 hane, "tel/gsm/cep" + telefon uzunluğu, "abone/sicil/… no" + 7+ hane.
 * Rakam öbekleri harf OLMAYAN ayırıcılarla (boşluk . - / _ , + ( ) | ; : * # …) bölünmüşse ardışık öbeklerin HER penceresi
 * (her başlangıç–bitiş) bu biçimlere karşı denenir: yıl öbeğinden sonra yazılmış cep telefonu yakalanır, "asgari ücret 2026 22.104" ise hiçbir
 * biçime uymadığından kaydedilir. Harf + rakam karışık sözcükte ("123x456x789x01", "1a2b3c…") rakamlar ayrıca birleştirilir ve yalnız
 * sağlamalı biçimler (TCKN, VKN) denenir (QA n7). Girdi NFKC'ye çevrilir, her Unicode ondalık rakam (Arap-Hint, Devanagari …) ASCII'ye.
 *
 * Rapor süzgeci bundan SIKIDIR (7+ haneli her sayı, geniş IP/IPv6 yazımları, sağlayıcı adı geçen sorgu … raporda yine gizlenir).
 */
final class KisiselBicim
{
    /** Türkiye sabit hat alan kodları (0 olmadan; 444/850 gibi kurumsal numaralar kişisel sayılmaz). */
    private const ALAN_KODLARI = '212|216|222|224|226|228|232|236|242|246|248|252|256|258|262|264|266|272|274|276|282|284|286|288|312|318|322|324|326|328|332|'
        . '338|342|344|346|348|352|354|356|358|362|364|366|368|370|372|374|376|378|380|382|384|386|388|412|414|416|422|424|426|428|432|434|436|438|442|446|'
        . '452|454|456|458|462|464|466|472|474|476|478|482|484|486|488';

    /** E-posta sağlayıcıları. */
    public const EPOSTA_SAGLAYICI = ['gmail', 'googlemail', 'hotmail', 'outlook', 'yahoo', 'icloud', 'yandex', 'mynet', 'msn', 'protonmail',
        'proton', 'gmx', 'aol', 'ttmail', 'superonline', 'windowslive'];

    /** IPv4 öbeği (0–255, baştaki sıfır yok). */
    private const OKTET = '(?:25[0-5]|2[0-4][0-9]|1[0-9]{2}|[1-9]?[0-9])';

    /**
     * Çözümleme biçimi: görünmez biçim karakterleri ve birleştirici işaretler (\p{Cf} \p{Mn}: U+200B sıfır genişlikli boşluk, U+00AD yumuşak
     * tire, U+FEFF, U+200C/D, U+2060, LRM/RLM, U+034F …) silinir (QA bakım turu MAJOR-1: "12345\u{200B}678950" bitişik numaradır), NFKC
     * (intl yoksa tam genişlik karakterler ve Unicode boşluklar elle), her Unicode ondalık rakam ASCII'ye. Büyük/küçük harf korunur.
     * $bicimSil = false: görünmez karakterler kalır (rapor süzgeci onları ayrıca 'yazi' diye gizler).
     */
    public static function metin(string $q, bool $bicimSil = true): string
    {
        $q = mb_scrub($q, 'UTF-8');
        if ($bicimSil) {
            $q = (string) preg_replace('/[\p{Cf}\p{Mn}]+/u', '', $q);
        }
        if (class_exists(\Normalizer::class)) {
            $n = \Normalizer::normalize($q, \Normalizer::FORM_KC);
            if (is_string($n)) {
                $q = $bicimSil ? (string) preg_replace('/[\p{Cf}\p{Mn}]+/u', '', $n) : $n;
            }
        } else {
            $q = (string) preg_replace_callback('/[\x{FF01}-\x{FF5E}]/u', static fn (array $m): string => chr(mb_ord($m[0], 'UTF-8') - 0xFEE0), $q);
            $q = (string) preg_replace('/[\x{00A0}\x{1680}\x{2000}-\x{200A}\x{202F}\x{205F}\x{3000}]/u', ' ', $q);
            $q = str_replace(["\u{FE6B}", "\u{FF20}"], '@', $q);
        }
        return (string) preg_replace_callback('/(?![0-9])\p{Nd}/u', static fn (array $m): string => self::rakam($m[0]), $q);
    }

    /** Unicode ondalık rakam → ASCII rakam (bilinmeyen blokta olduğu gibi). */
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
     * Sorgudaki kişisel veri biçimi ya da null: 'eposta' | 'ip' | 'iban' | 'tckn' | 'vkn' | 'telefon' | 'kart' | 'uzun' (aralıksız 10+ hane).
     */
    public static function tur(string $q): ?string
    {
        $m = TextMatch::lower(self::metin($q));
        if ($m === '') {
            return null;
        }
        if (str_contains($m, '@') || self::epostaGizli($m, false)) {
            return 'eposta';
        }
        if (self::ipVar($m, false)) {
            return 'ip';
        }
        // Harf olmayan ayırıcılarla bağlı rakam öbekleri: (1) olağan yazım düzenindeki pencereler (tutar komşusuyla birleşmez),
        // (2) düzenden bağımsız HER pencere — TCKN ve telefon her zaman; VKN, kart, IBAN gövdesi yalnız yıl/tutar öbeği olmayan zincirde
        foreach (self::zincirler($m) as [$gruplar, $iban]) {
            $t = self::pencereler($gruplar, $iban, false);
            if ($t !== null) {
                return $t;
            }
        }
        foreach (self::hamZincirler($m) as [$gruplar, $serbest]) {
            $t = self::serbestPencereler($gruplar, $serbest);
            if ($t !== null) {
                return $t;
            }
        }
        if (preg_match('/[0-9]{10,}/', $m)) {
            return 'uzun';
        }
        // Harf + rakam karışık sözcük ("123x456x789x01"): harfler de ayırıcı; yalnız sağlamalı biçimler (TCKN, VKN)
        $karisik = [];
        foreach (preg_split('/\s+/u', $m, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $sozcuk) {
            if (preg_match('/\p{L}/u', $sozcuk) && preg_match_all('/[0-9]+/', $sozcuk, $g) && count($g[0]) > 1) {
                $karisik[] = $g[0];
                $t = self::pencereler($g[0], false, true);
                if ($t !== null) {
                    return $t;
                }
            }
        }
        return self::baglam($m, array_merge(array_column(self::zincirler($m), 0), $karisik));
    }

    /**
     * Etiketli numara (sağlama tutmasa da: yazım hatalı kimlik/telefon kişiyi yine işaret eder): sorgu "tc / tckn / kimlik / vkn / vergi no"
     * içeriyor ve bir pencere 10–11 hane → 'tckn'; "tel / telefon / gsm / cep" ve 0, 5 ya da 90 ile başlayan 10–12 hane → 'telefon';
     * "abone / sicil / müşteri no / hesap no / dosya no" ve 7+ hane → 'uzun'. Etiketsiz ayrık sayılar (yıl + tutar) bu kurala girmez.
     * @param list<list<string>> $zincirler
     */
    private static function baglam(string $m, array $zincirler): ?string
    {
        $k = '(?<!\p{L})';
        $kural = [];
        if (preg_match('/' . $k . '(?:tc|tck|tckn|tcno|t\.c|kimlik\w*|vkn|vergi\s*(?:no|numara\w*|kimlik\w*))(?!\p{L})/u', $m)) {
            $kural[] = ['tckn', static fn (string $d): bool => strlen($d) === 10 || strlen($d) === 11];
        }
        if (preg_match('/' . $k . '(?:tel|telefon\w*|gsm|cep)(?!\p{L})/u', $m)) {
            $kural[] = ['telefon', static fn (string $d): bool => strlen($d) >= 10 && strlen($d) <= 12 && preg_match('/^(?:0|5|90)/', $d) === 1];
        }
        if (preg_match('/' . $k . '(?:abone\w*|sicil\w*|(?:müşteri|hesap|dosya|poliçe|sözleşme)\s*(?:no|numara\w*))(?!\p{L})/u', $m)) {
            $kural[] = ['uzun', static fn (string $d): bool => strlen($d) >= 7];
        }
        if ($kural === []) {
            return null;
        }
        foreach ($zincirler as $gruplar) {
            $n = count($gruplar);
            for ($i = 0; $i < $n; $i++) {
                $d = '';
                for ($j = $i; $j < $n && strlen($d) <= 12; $j++) {
                    $d .= $gruplar[$j];
                    foreach ($kural as [$tur, $uyar]) {
                        if ($uyar($d)) {
                            return $tur;
                        }
                    }
                }
            }
        }
        return null;
    }

    /**
     * Rakam öbeği zincirleri: ardışık öbekler aralarında HARF yoksa (yalnız boşluk/noktalama/simge) aynı zincirdedir. İkinci değer:
     * zincir "tr" sözcüğüyle mi başlıyor (IBAN öneki). Tutar biçimli sayı (noktalı binlik "1.000.000", "64.948,77"; virgüllü ondalık
     * "9,48") komşularıyla birleşmez; kendi başına, ondalık kısmı atılarak tek öbek denenir ("kdv 87.446.125,50 2015" → 87446125 | 2015).
     * @return list<array{0: list<string>, 1: bool}>
     */
    private static function zincirler(string $m): array
    {
        if (!preg_match_all('/[0-9]+/', $m, $g, PREG_OFFSET_CAPTURE)) {
            return [];
        }
        $tutar = [];
        if (preg_match_all('/(?<![0-9.,])(?:[0-9]{1,3}(?:\.[0-9]{3})+(?:,[0-9]{1,2})?|[0-9]+,[0-9]{1,2})(?![0-9]|[.,][0-9])/', $m, $t, PREG_OFFSET_CAPTURE)) {
            foreach ($t[0] as [$x, $o]) {
                $tutar[] = [$o, $o + strlen($x)];
            }
        }
        $out = [];
        $zincir = [];
        $iban = false;
        $son = 0;
        foreach ($g[0] as [$d, $konum]) {
            foreach ($tutar as [$a, $b]) {
                if ($konum >= $a && $konum < $b) {
                    if ($zincir !== []) {
                        $out[] = [$zincir, $iban];
                        $zincir = [];
                    }
                    if ($konum === $a) {
                        // Ondalık kısım (",41") tutarın parçası değildir: yalnız tam kısım denenir
                        $out[] = [[(string) preg_replace('/[^0-9]/', '', (string) preg_replace('/,[0-9]+$/', '', substr($m, $a, $b - $a)))], false];
                    }
                    $son = $konum + strlen($d);
                    continue 2;
                }
            }
            $ara = substr($m, $son, $konum - $son);
            if ($zincir !== [] && preg_match('/\p{L}/u', $ara)) {
                $out[] = [$zincir, $iban];
                $zincir = [];
            }
            if ($zincir === []) {
                $iban = (bool) preg_match('/(?<!\p{L})tr[^\p{L}0-9]*$/u', substr($m, 0, $konum));
            }
            $zincir[] = $d;
            $son = $konum + strlen($d);
        }
        if ($zincir !== []) {
            $out[] = [$zincir, $iban];
        }
        return $out;
    }

    /**
     * Harfle kesilmeyen ham rakam zincirleri; öbek düzeni aranmadan denenir. Tutar biçimli sayı (noktalı binlik "59.432.095", virgüllü
     * ondalık "92,34") ve tarih ("05.02.2027") hiçbir pencereye girmez, zinciri böler ("harç 59.432.095 2025" → 432 0952025 telefon değil;
     * "2024 5.321.234" → 11 hane TCKN değil; tutarın kendisi zincirler() ile ayrıca denenir). İkinci değer "serbest": harfle kesilmeyen
     * bölümde yıl öbeği (19xx/20xx) ve tutar YOK — düzen dışı VKN/kart/IBAN gövdesi penceresi yalnız bunlarda denenir.
     * @return list<array{0: list<string>, 1: bool}>
     */
    private static function hamZincirler(string $m): array
    {
        if (!preg_match_all('/[0-9]{1,2}([.\/\-])[0-9]{1,2}\1(?:19|20)[0-9]{2}(?![0-9])|[0-9]{1,3}(?:\.[0-9]{3})+(?:,[0-9]{1,2})?(?![0-9]|[.,][0-9])'
            . '|[0-9]+,[0-9]{1,2}(?![0-9]|[.,][0-9])|[0-9]+/', $m, $g, PREG_OFFSET_CAPTURE)) {
            return [];
        }
        $out = [];
        $parcalar = []; // harfle kesilmeyen bölümün alt zincirleri (tutar ve tarih bölücüdür)
        $zincir = [];
        $serbest = true;
        $son = 0;
        $kapat = static function () use (&$out, &$parcalar, &$zincir, &$serbest): void {
            if ($zincir !== []) {
                $parcalar[] = $zincir;
            }
            foreach ($parcalar as $p) {
                $out[] = [$p, $serbest];
            }
            $parcalar = [];
            $zincir = [];
            $serbest = true;
        };
        foreach ($g[0] as [$x, $konum]) {
            if ($son > 0 && preg_match('/\p{L}/u', substr($m, $son, $konum - $son))) {
                $kapat();
            }
            $son = $konum + strlen($x);
            if (ctype_digit($x)) {
                $zincir[] = $x;
                if (preg_match('/^(?:19|20)[0-9]{2}$/', $x)) {
                    $serbest = false;
                }
                continue;
            }
            // Tarih ya da tutar ("123.456.789.01" TCKN yazımında üçüncü öbekten sonra ".01" geldiği için tutar sayılmaz: öbeklere ayrılır)
            $tarih = (bool) preg_match('/^[0-9]{1,2}[.\/\-][0-9]{1,2}[.\/\-][0-9]{4}$/', $x);
            if (!$tarih && $konum > 0 && preg_match('/[0-9.,]/', $m[$konum - 1])) {
                foreach (preg_split('/[^0-9]+/', $x) ?: [] as $d) {
                    $zincir[] = $d;
                }
                continue;
            }
            if ($zincir !== []) {
                $parcalar[] = $zincir;
            }
            $zincir = [];
            if (!$tarih) {
                $serbest = false;
            }
        }
        $kapat();
        return $out;
    }

    /**
     * Düzenden bağımsız pencereler (QA bakım turu MAJOR-1: "22 355 718 744", "0532 12 34 567", "2 2 3 5 5 7 1 8 7 4 4", yıl öbeğiyle başlayan
     * "1932 355 7184"): TCKN (iki sağlama hanesi; rastgele ~%1) ve telefon (dar kalıp) HER ZAMAN; VKN (sağlama ~%10), kart (Luhn ~%10) ve
     * 22 haneli IBAN gövdesi yalnız $serbest zincirde.
     * @param list<string> $gruplar
     */
    private static function serbestPencereler(array $gruplar, bool $serbest): ?string
    {
        $n = count($gruplar);
        for ($i = 0; $i < $n; $i++) {
            $d = '';
            for ($j = $i; $j < $n; $j++) {
                $d .= $gruplar[$j];
                $boy = strlen($d);
                if ($boy > 22) {
                    break;
                }
                if ($boy === 11 && self::tcknGecerli($d)) {
                    return 'tckn';
                }
                // Telefon: düzen dışı yazımda önek (0 / 90 / 0090) şart — öneksiz 10 hane alan kodu ya da 5xx ile rastgele tutarların ~%14'ü
                // ("kira 5305 782922"); öneksiz yazım yalnız olağan düzende (pencereler) sayılır
                if ($boy >= 11 && $boy <= 14 && $d[0] === '0' && self::telefon($d) || $boy >= 12 && $boy <= 14 && str_starts_with($d, '90') && self::telefon($d)) {
                    return 'telefon';
                }
                if (!$serbest) {
                    continue;
                }
                if ($boy === 10 && self::vknGecerli($d)) {
                    return 'vkn';
                }
                if ($boy >= 13 && $boy <= 19 && self::kart($d)) {
                    return 'kart';
                }
                if ($boy === 22 && $j > $i) {
                    return 'iban'; // TR + 2 kontrol hanesi atılmış IBAN gövdesi (her 22 hane için mod 97'yi tutan bir kontrol çifti vardır)
                }
            }
        }
        return null;
    }

    /**
     * Öbeklenme düzeni (pencere içindeki öbek sınırlarının konumu; baştan hane sayısı): ayrık sayıların rastgele birleşimi ("mtv 2026 50 1600"
     * → 2026501600) VKN sağlamasını %10, telefon alan kodunu sık tutturur. Bu yüzden çok öbekli pencere yalnız biçimin olağan yazım
     * düzenindeyse sayılır: TCKN 3-3-3-2 / 4-4-3 (alt kümeleri dahil: 3-8, 6-5 …), VKN 3-3-2-2 (3-3-4, 3-7, 6-4), telefon (önek ayrı ya da bitişik)
     * 3-3-2-2 / 3-3-4 / 3-7, IBAN (öneksiz) 2-4-4-4-4-4-2, IBAN gövdesi (TR + kontrol hanesi atılmış 22 hane) 4-4-4-4-4-2. Tek öbek (aralıksız) her zaman sayılır; etiketli numara (baglam) düzensiz yazımı da yakalar.
     */
    private const DUZEN = ['tckn' => [[3, 6, 9], [4, 8]], 'vkn' => [[3, 6, 8]], 'telefon' => [[0, 3, 6, 8], [0, 3, 7]],
        'iban' => [[2, 6, 10, 14, 18, 22]], 'iban22' => [[4, 8, 12, 16, 20]]];

    /** @param list<int> $sinirlar */
    private static function duzende(string $tur, array $sinirlar, int $kaydir = 0): bool
    {
        if ($sinirlar === []) {
            return true;
        }
        $goreli = array_map(static fn (int $b): int => $b - $kaydir, $sinirlar);
        foreach (self::DUZEN[$tur] as $izinli) {
            if (array_diff($goreli, $izinli) === []) {
                return true;
            }
        }
        return false;
    }

    /**
     * Öbek dizisinin her ardışık penceresini biçimlere karşı dener. $yalnizSaglama (harfle bölünmüş sözcük): TCKN/VKN öbeklenme düzeni
     * aranmadan, telefon yalnız 0 önekiyle, kart olağan öbekle.
     * @param list<string> $gruplar
     */
    private static function pencereler(array $gruplar, bool $iban, bool $yalnizSaglama): ?string
    {
        $n = count($gruplar);
        if ($iban && strlen(implode('', $gruplar)) >= 22) {
            return 'iban';
        }
        for ($i = 0; $i < $n; $i++) {
            $d = '';
            $sinir = [];
            for ($j = $i; $j < $n; $j++) {
                if ($j > $i) {
                    $sinir[] = strlen($d);
                }
                $d .= $gruplar[$j];
                $boy = strlen($d);
                if ($boy > 26) {
                    break;
                }
                if ($boy === 11 && self::tcknGecerli($d) && ($yalnizSaglama || self::duzende('tckn', $sinir))) {
                    return 'tckn';
                }
                if ($boy === 10 && self::vknGecerli($d) && ($yalnizSaglama || self::duzende('vkn', $sinir))) {
                    return 'vkn';
                }
                if ($yalnizSaglama) {
                    // Harfle bölünmüş "0532x123x45x67", "4707x3178x1202x6157": önekli telefon ve olağan öbekli kart (QA bakım turu MAJOR-1)
                    if ($boy >= 11 && $boy <= 14 && $d[0] === '0' && self::telefon($d)) {
                        return 'telefon';
                    }
                    if ($boy >= 13 && $boy <= 19 && $j > $i && self::kart($d, array_slice($gruplar, $i, $j - $i + 1))) {
                        return 'kart';
                    }
                    continue;
                }
                if ($boy >= 10 && $boy <= 14 && self::telefon($d) && self::duzende('telefon', $sinir, $boy - 10)) {
                    return 'telefon';
                }
                if ($boy >= 13 && $boy <= 19 && $j > $i && self::kart($d, array_slice($gruplar, $i, $j - $i + 1))) {
                    return 'kart';
                }
                if ($boy === 24 && self::ibanGecerli('TR' . $d) && self::duzende('iban', $sinir)) {
                    return 'iban';
                }
                if ($boy === 22 && $j > $i && self::duzende('iban22', $sinir)) {
                    return 'iban';
                }
            }
        }
        return null;
    }

    /** TCKN: 11 hane, ilk hane 0 değil, 10. ve 11. hane sağlaması. */
    public static function tcknGecerli(string $d): bool
    {
        if (!preg_match('/^[1-9][0-9]{10}$/', $d)) {
            return false;
        }
        $h = array_map('intval', str_split($d));
        $tek = $h[0] + $h[2] + $h[4] + $h[6] + $h[8];
        $cift = $h[1] + $h[3] + $h[5] + $h[7];
        return (($tek * 7 - $cift) % 10 + 10) % 10 === $h[9] && array_sum(array_slice($h, 0, 10)) % 10 === $h[10];
    }

    /** VKN: 10 hane, GİB sağlama algoritması (son hane). */
    public static function vknGecerli(string $d): bool
    {
        if (!preg_match('/^[0-9]{10}$/', $d)) {
            return false;
        }
        $h = array_map('intval', str_split($d));
        $t = 0;
        for ($i = 0; $i < 9; $i++) {
            $x = ($h[$i] + 9 - $i) % 10;
            if ($x === 0) {
                continue;
            }
            $p = ($x * (2 ** (9 - $i))) % 9;
            $t += $p === 0 ? 9 : $p;
        }
        return (10 - $t % 10) % 10 === $h[9];
    }

    /** TR telefon (yalnız rakamlar): [0090 | 90 | 0] + cep (50x, 53x–55x, 56x) ya da sabit hat (alan kodu listesi) + 7 hane. */
    public static function telefon(string $d): bool
    {
        return (bool) preg_match('/^(?:0090|90|0)?(?:5(?:0[1-9]|[3-5][0-9]|6[0-9])|' . self::ALAN_KODLARI . ')[0-9]{7}$/', $d);
    }

    /**
     * Kart numarası: 13–19 hane, Luhn, kart ağı öneki (Visa 4, Mastercard 51–55 / 22–27, Amex/Diners/JCB 30–38, Discover/UnionPay 6,
     * Troy 9792) ve öbek düzeni (son öbek hariç hepsi 4 hane ya da 4-6-4 / 4-6-5). Tek öbek (aralıksız) zaten 10+ hane kuralına düşer.
     * @param list<string> $gruplar
     */
    public static function kart(string $d, array $gruplar = []): bool
    {
        if (!preg_match('/^(?:4|5[1-5]|2[2-7]|3[0-8]|6|9792)[0-9]{12,18}$/', $d) || !self::luhn($d)) {
            return false;
        }
        if (count($gruplar) <= 1) {
            return true;
        }
        $boylar = array_map('strlen', $gruplar);
        $sonsuz = array_slice($boylar, 0, -1);
        return $sonsuz === array_fill(0, count($sonsuz), 4) || $boylar === [4, 6, 4] || $boylar === [4, 6, 5];
    }

    public static function luhn(string $d): bool
    {
        $t = 0;
        $cift = false;
        for ($i = strlen($d) - 1; $i >= 0; $i--) {
            $x = (int) $d[$i];
            if ($cift) {
                $x *= 2;
                if ($x > 9) {
                    $x -= 9;
                }
            }
            $t += $x;
            $cift = !$cift;
        }
        return $t % 10 === 0;
    }

    /** IBAN mod 97 sağlaması (ör. "TR" + 24 hane). */
    public static function ibanGecerli(string $iban): bool
    {
        $iban = strtoupper((string) preg_replace('/[^0-9A-Za-z]/', '', $iban));
        if (!preg_match('/^[A-Z]{2}[0-9]{2}[0-9A-Z]{10,30}$/', $iban)) {
            return false;
        }
        $s = substr($iban, 4) . substr($iban, 0, 4);
        $r = 0;
        foreach (str_split($s) as $c) {
            $v = ctype_digit($c) ? $c : (string) (ord($c) - 55);
            foreach (str_split($v) as $h) {
                $r = ($r * 10 + (int) $h) % 97;
            }
        }
        return $r === 1;
    }

    /**
     * IP adresi var mı (küçük harf girdi). Dar (kayıt anı): IPv4 nokta ayırıcılı (öbekler 0–255) ya da aynı ayırıcıyla 4 öbek ve 7+ hane
     * ("192 168 1 10", "192,168,1,10"), "nokta"/"dot" ile yazım ("192nokta168nokta1nokta10"), IPv6 iki noktalı ("::", 3+ iki nokta ya da
     * onaltılık harf — "10:30:45" saati sayılmaz). Geniş (rapor): ek olarak 1–3 haneli 4 öbek her ayırıcıyla (karışık ayırıcı dahil),
     * iki noktasız IPv6 yazımları ("2001-db8--1", "2001.db8.0.1", "2001 db8 85a3 8a2e 7334", "ip fe80 1").
     */
    public static function ipVar(string $q, bool $genis = false): bool
    {
        $q = mb_strtolower($q);
        $q = (string) preg_replace('/(?<=[0-9])\s*(?:nokta|dot|point)\s*(?=[0-9])/u', '.', $q);
        $o = self::OKTET;
        if (preg_match('/(?<![0-9.])' . $o . '\s*\.\s*' . $o . '\s*\.\s*' . $o . '\s*\.\s*' . $o . '(?![0-9]|\.[0-9])/', $q)) {
            return true;
        }
        if (preg_match_all('/(?<![0-9])(' . $o . ')([^\p{L}0-9]+)(' . $o . ')\2(' . $o . ')\2(' . $o . ')(?![0-9])/u', $q, $m, PREG_SET_ORDER)) {
            foreach ($m as $x) {
                if (strlen($x[1] . $x[3] . $x[4] . $x[5]) >= 7) {
                    return true;
                }
            }
        }
        if (preg_match_all('/(?<![0-9a-z:])[0-9a-f]{0,4}(?::[0-9a-f]{0,4}){2,7}(?![0-9a-z:])/', $q, $m)) {
            foreach ($m[0] as $aday) {
                if (preg_match('/[0-9a-f]/', $aday) && (str_contains($aday, '::') || substr_count($aday, ':') >= 3 || preg_match('/[a-f]/', $aday))) {
                    return true;
                }
            }
        }
        // Onaltılık IPv4 yazımı "0xc0a8010a" (QA bakım turu m5)
        if (preg_match('/(?<![\p{L}0-9])0x[0-9a-f]{8}(?![\p{L}0-9])/u', $q)) {
            return true;
        }
        if (!$genis) {
            return false;
        }
        if (preg_match('/(?<![0-9])[0-9]{1,3}(?:(?:\s*[.\-_,\/;:|]\s*|\s+)[0-9]{1,3}){3}(?![0-9])/', $q)) {
            return true;
        }
        // Tek iki noktalı onaltılık çift "c0a8:010a" (IPv4'ün IPv6 yazımı; saat "10:30" harfsiz olduğu için girmez)
        if (preg_match_all('/(?<![\p{L}0-9:])[0-9a-f]{3,4}:[0-9a-f]{3,4}(?![\p{L}0-9:])/u', $q, $m)) {
            foreach ($m[0] as $aday) {
                if (preg_match('/[a-f]/', $aday) && preg_match('/[0-9]/', $aday)) {
                    return true;
                }
            }
        }
        // İki noktasız IPv6: onaltılık öbekler (1–4) - . _ ya da boşlukla; en az bir öbek harf + rakam karışık (3–4 karakter: db8, 85a3,
        // fe80) ve ya 3+ öbek ya da tipik önek (2001, 2a0x, fe80, fdxx, fcxx); "--" / ".." kısaltması da öbek ayırıcıdır.
        if (preg_match_all('/(?<![\p{L}0-9])[0-9a-f]{1,4}(?:(?:[\-._]{1,2}|\s+)[0-9a-f]{1,4}){1,7}(?![\p{L}0-9])/u', $q, $m)) {
            foreach ($m[0] as $aday) {
                $obek = preg_split('/[\-._\s]+/', $aday, -1, PREG_SPLIT_NO_EMPTY) ?: [];
                $karisik = array_filter($obek, static fn (string $x): bool => strlen($x) >= 3 && preg_match('/[a-f]/', $x) && preg_match('/[0-9]/', $x));
                if ($karisik && (count($obek) >= 3 || preg_match('/^(?:2001|2a0[0-9a-f]|fe80|f[cd][0-9a-f]{2})$/', $obek[0]))) {
                    return true;
                }
            }
        }
        return false;
    }

    /**
     * Gizlenmiş e-posta (küçük harf girdi). Dar (kayıt anı): [at] (at) {at} <at> [dot] (dot) [nokta], "x(a)firma.com", "x at|et sağlayıcı",
     * "x at firma dot com", "sağlayıcı dot|nokta com", "x sağlayıcı.com" / "x sağlayıcı com" (QA bakım turu m4), sözcükten sonra sorgu sonunda
     * yalın sağlayıcı "ahmet gmail" (outlook hariç: program adı). Geniş (rapor): ek olarak sözcükler arasında yalın " at " / " dot ",
     * sorguda herhangi bir e-posta sağlayıcısı adı ve bitişik yazım "ahmetgmailcom".
     */
    public static function epostaGizli(string $q, bool $genis = false): bool
    {
        if (preg_match('/[\[\(\{<]\s*(?:at|et|dot|nokta)\s*[\]\)\}>]/u', $q)) {
            return true;
        }
        $sag = '(?:' . implode('|', self::EPOSTA_SAGLAYICI) . ')';
        $ayr = '[\s._\-]+';
        if (preg_match('/[\p{L}0-9]' . $ayr . '(?:at|et)' . $ayr . $sag . '(?![\p{L}0-9])/u', $q)
            || preg_match('/[\p{L}0-9]' . $ayr . 'at' . $ayr . '[\p{L}0-9\-]+' . $ayr . '(?:dot|nokta)' . $ayr . '[a-z]{2,}/u', $q)
            || preg_match('/(?<![\p{L}0-9])' . $sag . $ayr . '(?:dot|nokta)' . $ayr . '(?:com|net)(?![\p{L}0-9])/u', $q)
            || preg_match('/[\p{L}0-9][\[\(\{<]\s*a\s*[\]\)\}>]\s*(?:' . $sag . '|[\p{L}0-9\-]+\s*\.\s*[a-z]{2,})/u', $q)
            || preg_match('/[\p{L}0-9]' . $ayr . $sag . '(?:\s*\.\s*|\s+)(?:com|net)(?![\p{L}0-9])/u', $q)
            || preg_match('/\p{L}' . $ayr . '(?!outlook)' . $sag . '\s*$/u', $q)) {
            return true;
        }
        if (!$genis) {
            return false;
        }
        if (preg_match('/\p{L}[\s._\-]+(?:at|dot)[\s._\-]+[\p{L}0-9]/u', $q)) {
            return true;
        }
        return (bool) preg_match('/(?<![\p{L}0-9])' . $sag . '(?![\p{L}0-9])/u', $q)
            || (bool) preg_match('/[\p{L}0-9](?:gmail|googlemail|hotmail|yahoo|icloud|yandex|outlook|mynet|protonmail|windowslive)|' . $sag . '(?:com|net)(?![\p{L}])/u', $q);
    }
}
