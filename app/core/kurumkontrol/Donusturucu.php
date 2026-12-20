<?php
declare(strict_types=1);

namespace App\Core\KurumKontrol;

use App\Core\KurumRehberi;

/**
 * GİB "Adres ve Telefon Bilgileri" ham yanıtlarını sitenin kurum/numara gösterimine çevirir. Kurallar, 80 ilin kurum kayıtlarını üreten
 * araştırma betikleriyle (normalize.py + siteye_aktar.py) birebir aynıdır: aylık karşılaştırma
 * aynı kurallarla üretilmiş iki görüntüyü (önceki ve yeni tarama) karşılaştırdığı için kural farkı sahte değişiklik doğurmaz.
 *
 * Ham il biçimi: ['il' => ['ilkod' => '69', 'il' => 'BAYBURT', 'ilDisplayName' => 'Bayburt'], 'katmanlar' => [...],
 *   'birimler' => [katman => [birim, ...]], 'adresler' => [vdUzunAdi => ['katmanlar' => [...], 'birim' => [...], 'yanit' => ?array]]].
 * Çıktı (il görüntüsü): ['il' => 'Bayburt', 'birim_sayisi' => n, 'kurumlar' => [kimlik => kurum]]; kimlik GİB'deki birim adı (vdUzunAdi),
 * kurum: ad, tur, il, ilce, kod, adres, eposta, kaynak, satirlar [[birim, telefon, dahili, not], ...], ek (yalnız satırları
 * karşılaştırılan mevcut kayıt: GİB merkez binası → "Gelir İdaresi Başkanlığı"). Ayrıştırılamayan satırlar 'supheli' listesinde.
 * Kişisel veri: yalnız kurum/servis adı, adres, kurumsal telefon/faks/dahili ve kurumsal e-posta; kayıt kimliği (userid) alınmaz.
 */
final class Donusturucu
{
    public const DIKMEN = 'Dikmen Hizmet Binası';
    public const TEL_BICIMI = '/^0\d{3} \d{3} \d{2} \d{2}$/';

    private const KUCUK = ['ve', 'ile'];
    private const KORUNAN = ['OSB', 'TOKİ', 'MSB', 'PTT', 'AA', 'SGK', 'İETT', 'TCDD', 'TSK', 'DSİ'];
    private const GECERSIZ_ADRES = ['', '.', '-', 'KURULMAMIŞTIR', 'YOKTUR'];
    private const ILCE_ESLE = ['Alsancak' => 'Konak', 'Beşevler' => 'Yenimahalle', 'Bilkent' => 'Çankaya', 'Cebeci' => 'Çankaya', 'Dikimevi' => 'Çankaya',
        'Etlik' => 'Keçiören', 'Kızılay' => 'Çankaya', 'Ostim' => 'Yenimahalle', 'Siteler' => 'Altındağ', 'Sıhhıye' => 'Çankaya',
        'İncek' => 'Gölbaşı', 'Sarp' => 'Hopa', 'Kdz.Ereğli' => 'Ereğli', 'Çarşıbaaşı' => 'Çarşıbaşı'];
    private const ILCE_GECERSIZ = ['Binası', 'Kampüsü', 'Kat', 'Komutanlığı', 'Köyü', 'Mayıs', 'Müdürlüğü'];
    private const KURUM_EK = ['vd', 'def', 'dft', 'meis', 'denko', 'uyg', 'denetim', 'ihbar', 'muh', 'hukuk', 'strateji', 'egitim', 'imali', 'ikay',
        'gelkur', 'kdv', 'tah', 'usul', 'mhak', 'mhiz', 'perhiz', 'bilgi', 'bim', 'diger', 'takdir', 'sayman', 'personel', 'gelir'];
    private const BINA = ['binası', 'konağı', 'merkezi', 'kampüsü', 'bulvarı', 'caddesi', 'cad.', 'sokak', 'sok.', 'mahallesi', 'mah.', 'kat', 'yolu',
        'blok', 'yerleşkesi', 'mevkii', 'mevkiyi'];
    private const NOT_ESLE = [
        'yalnız dahili verilmiş; telefon kurum santrali' => 'Kaynakta yalnız dahili var; telefon kurumun santrali',
        'alan kodu kurum santralinden' => 'Kaynakta alan kodu yok; kurumun santralinden eklendi',
    ];
    private const HARF = 'A-Za-zÇĞİÖŞÜÂçğıöşüâ';

    // ------------------------------------------------------------------ metin yardımcıları

    /** Türkçe küçük harf (I → ı, İ → i). */
    public static function kucuk(string $s): string
    {
        return mb_strtolower(str_replace(['I', 'İ'], ['ı', 'i'], $s), 'UTF-8');
    }

    /** İlk harf büyük (i → İ, ı → I). */
    public static function ilkBuyuk(string $s): string
    {
        if ($s === '') {
            return $s;
        }
        $ilk = mb_substr($s, 0, 1);
        $ilk = ['i' => 'İ', 'ı' => 'I'][$ilk] ?? mb_strtoupper($ilk, 'UTF-8');
        return $ilk . mb_substr($s, 1);
    }

    /** Karşılaştırma biçimi: Türkçe karaktersiz, küçük, yalnız harf/rakam ve tek boşluk. */
    public static function sade(string $s): string
    {
        $s = str_replace(['â', 'î', 'û'], ['a', 'i', 'u'], self::kucuk($s));
        $s = str_replace(['ç', 'ğ', 'ı', 'ö', 'ş', 'ü'], ['c', 'g', 'i', 'o', 's', 'u'], $s);
        return trim((string) preg_replace('/[^a-z0-9]+/', ' ', $s));
    }

    /** Büyük harfli (en az bir harf, hiç küçük harf yok). */
    private static function buyukMu(string $s): bool
    {
        return preg_match('/\p{Lu}/u', $s) === 1 && preg_match('/\p{Ll}/u', $s) !== 1;
    }

    private static function harfMi(string $s): bool
    {
        return $s !== '' && preg_match('/^\p{L}+$/u', $s) === 1;
    }

    /** Sözcük başları büyük (Python str.title benzeri: harf olmayan karakterden sonra büyük). */
    private static function baslikPy(string $s): string
    {
        $out = '';
        $onceki = false;
        foreach (mb_str_split($s) as $c) {
            $harf = preg_match('/\p{L}/u', $c) === 1;
            $out .= $harf ? ($onceki ? mb_strtolower($c, 'UTF-8') : mb_strtoupper($c, 'UTF-8')) : $c;
            $onceki = $harf;
        }
        return $out;
    }

    private static function sadeBuyuk(string $x): string
    {
        return trim(str_replace(['İ', 'Ç', 'Ğ', 'Ö', 'Ş', 'Ü', 'Â'], ['I', 'C', 'G', 'O', 'S', 'U', 'A'], mb_strtoupper($x, 'UTF-8')));
    }

    /** BÜYÜK HARF → Başlık Harfi ("C.SITKI" → "C. Sıtkı"; "ve", "ile" küçük). */
    public static function baslikHarf(string $s): string
    {
        $s = (string) preg_replace('/\.(?=\S)/u', '. ', trim($s));
        $out = [];
        foreach (preg_split('/\s+/u', $s, -1, PREG_SPLIT_NO_EMPTY) ?: [] as $i => $w) {
            $lw = self::kucuk($w);
            $out[] = ($i > 0 && in_array($lw, self::KUCUK, true)) ? $lw : self::ilkBuyuk($lw);
        }
        return implode(' ', $out);
    }

    public static function rakam(?string $s): string
    {
        return (string) preg_replace('/\D/', '', (string) $s);
    }

    /** 10/11 haneli numara → "0XXX XXX XX XX". */
    public static function tel(string $d): string
    {
        $d = self::rakam($d);
        if (strlen($d) === 10) {
            $d = '0' . $d;
        }
        return substr($d, 0, 4) . ' ' . substr($d, 4, 3) . ' ' . substr($d, 7, 2) . ' ' . substr($d, 9, 2);
    }

    // ------------------------------------------------------------------ telefon ayrıştırma

    private const RX = '/(?:\+?90\s*|0\s*)?\(?([2-5]\d{2})\)?\s*(\d{3})\s*(\d{2})\s*(\d{2})((?:\s*\/\s*\d+(?: \d{2})?(?:\s*-\s*\d+)?)*)/u';

    /**
     * GİB telefon metni → [[telefon, dahili]]; çözülemeyen artık "?<ham>" ile döner. "/ 33" (2 hane): son iki hanesi farklı ikinci hat;
     * "/1414", "/ 26 20", "/ 136": dahili; "/ 138 - 142": dahili aralığı.
     * @return list<array{0: string, 1: string}>
     */
    public static function telParcala(?string $s): array
    {
        $out = [];
        if ($s === null || $s === '') {
            return $out;
        }
        $kalan = $s;
        preg_match_all(self::RX, $s, $mm, PREG_SET_ORDER);
        foreach ($mm as $m) {
            $dg = '0' . $m[1] . $m[2] . $m[3] . $m[4];
            $parcalar = array_values(array_filter(array_map('trim', explode('/', $m[5] ?? '')), static fn ($p) => $p !== ''));
            $alt = array_values(array_filter($parcalar, static fn ($p) => preg_match('/^\d{2}$/', $p) === 1));
            $dah = [];
            foreach ($parcalar as $p) {
                if (in_array($p, $alt, true)) {
                    continue;
                }
                $dah[] = str_contains($p, '-') ? (string) preg_replace('/\s*-\s*/', '–', str_replace(' ', '', $p)) : str_replace(' ', '', $p);
            }
            $out[] = [self::tel($dg), implode(', ', $dah)];
            foreach ($alt as $e) {
                $out[] = [self::tel(substr($dg, 0, -2) . $e), ''];
            }
            $poz = strpos($kalan, $m[0]);
            if ($poz !== false) {
                $kalan = substr_replace($kalan, ' ', $poz, strlen($m[0]));
            }
        }
        if (preg_match('/\d/u', $kalan)) {
            $out[] = ['?' . $s, ''];
        }
        return self::tekil($out);
    }

    /** @template T @param list<T> $a @return list<T> sırayı koruyarak tekil */
    private static function tekil(array $a): array
    {
        $seen = [];
        $out = [];
        foreach ($a as $x) {
            $k = serialize($x);
            if (!isset($seen[$k])) {
                $seen[$k] = true;
                $out[] = $x;
            }
        }
        return $out;
    }

    /**
     * Önce telParcala; çözülemeyen kalırsa taşra yazımları için genişletilmiş kurallar. Dönüş [[telefon|'', dahili, not]];
     * çözülemeyen [["?<ham>", '', '']].
     * @return list<array{0: string, 1: string, 2: string}>
     */
    public static function telGenis(?string $s, ?string $varsayilanAlan = null): array
    {
        $ilk = self::telParcala($s);
        $cozulemeyen = false;
        foreach ($ilk as [$t]) {
            if (str_starts_with($t, '?')) {
                $cozulemeyen = true;
            }
        }
        if ($s === null || $s === '' || !$cozulemeyen) {
            return array_map(static fn ($x) => [$x[0], $x[1], ''], $ilk);
        }
        $m = str_replace(['+90', 'pbx', 'PBX'], ['/', ' ', ' '], $s);
        $m = (string) preg_replace('/\(\d+\s*Hat\)/u', ' ', $m);
        $m = (string) preg_replace('/[()]/u', ' ', $m);
        $m = (string) preg_replace('/dahili\s*:?/iu', '/D/', $m);
        $m = str_replace('...', '/', $m);
        $parcalar = array_map('trim', preg_split('/[\/,\-–]/u', $m) ?: []);
        $out = [];
        $son = null;
        $alan = null;
        $dahiliKip = false;
        $hata = false;
        $ekleDahili = static function (string $x) use (&$out, &$son): void {
            if ($son === null) {
                foreach ($out as &$o) {
                    if ($o[2] === 'yalnız dahili') {
                        $o[1] = $o[1] . ', ' . $x;
                        return;
                    }
                }
                unset($o);
                $out[] = ['', $x, 'yalnız dahili'];
                return;
            }
            // Kaynak kuraldaki gibi: biçimli telefon ham rakamlarla karşılaştırılır, eşleşmez; numaradan sonraki dahili alınmaz.
            for ($i = count($out) - 1; $i >= 0; $i--) {
                if ($out[$i][0] === $son) {
                    $out[$i][1] = $out[$i][1] !== '' ? $out[$i][1] . ', ' . $x : $x;
                    break;
                }
            }
        };
        foreach ($parcalar as $p) {
            if ($p === '') {
                continue;
            }
            if ($p === 'D') {
                $dahiliKip = true;
                continue;
            }
            if (preg_match('/[^\d\s]/u', $p)) {
                $hata = true;
                continue;
            }
            $d = (string) preg_replace('/\s/u', '', $p);
            if ($dahiliKip && strlen($d) >= 2 && strlen($d) <= 5) {
                $ekleDahili($d);
                continue;
            }
            if (strlen($d) === 12 && str_starts_with($d, '90')) {
                $d = substr($d, 2);
            }
            if (strlen($d) === 11 && str_starts_with($d, '0')) {
                $d = substr($d, 1);
            }
            if (strlen($d) === 10 && str_contains('2345', $d[0])) {
                $son = '0' . $d;
                $alan = substr($d, 0, 3);
                $out[] = [self::tel($son), '', ''];
            } elseif (strlen($d) === 7 && ($alan !== null || ($varsayilanAlan !== null && $varsayilanAlan !== ''))) {
                $not = $alan !== null ? '' : 'alan kodu kurum santralinden';
                $son = '0' . ($alan ?? $varsayilanAlan) . $d;
                $out[] = [self::tel($son), '', $not];
            } elseif (strlen($d) === 2 && $son !== null) {
                $out[] = [self::tel(substr($son, 0, -2) . $d), '', ''];
            } elseif (strlen($d) >= 3 && strlen($d) <= 5) {
                $ekleDahili($d);
            } else {
                $hata = true;
            }
        }
        if ($hata || !$out) {
            return [['?' . $s, '', '']];
        }
        return self::tekil($out);
    }

    /**
     * Bir birimin yanıtından santral, faks ve servis satırları (normalize kuralları).
     * @return list<array{birim: string, telefon: string, dahili: string, not?: string, ham?: string}>
     */
    public static function numaralar(array $y): array
    {
        $out = [];
        $santral = [];
        foreach (self::telGenis(self::str($y['telefon'] ?? null)) as [$t]) {
            if ($t !== '' && !str_starts_with($t, '?')) {
                $santral[] = $t;
            }
        }
        $alan = $santral ? substr($santral[0], 1, 3) : null;
        $ekle = static function (string $birim, ?string $ham) use (&$out, $santral, $alan): void {
            foreach (self::telGenis($ham, $alan) as [$t, $dh, $n]) {
                $kayit = ['birim' => $birim, 'telefon' => $t, 'dahili' => $dh];
                if ($n === 'yalnız dahili') {
                    $kayit['telefon'] = $santral ? $santral[0] : '';
                    $kayit['not'] = $santral ? 'yalnız dahili verilmiş; telefon kurum santrali' : 'yalnız dahili verilmiş; santral yok';
                } elseif ($n !== '') {
                    $kayit['not'] = $n;
                }
                if (str_starts_with($t, '?') || $n !== '') {
                    $kayit['ham'] = (string) $ham;
                }
                $out[] = $kayit;
            }
        };
        $ekle('Santral', self::str($y['telefon'] ?? null));
        $ekle('Faks', self::str($y['fax'] ?? null));
        foreach ((array) ($y['birimAdresDetayList'] ?? []) as $s) {
            if (!is_array($s)) {
                continue;
            }
            $bas = trim(self::str($s['title'] ?? null) ?? '');
            foreach (['telefon', 'telefon2'] as $key) {
                $ekle($bas, self::str($s[$key] ?? null));
            }
            $ekle($bas . ' faks', self::str($s['fax'] ?? null));
        }
        return $out;
    }

    private static function str(mixed $v): ?string
    {
        return is_string($v) ? $v : (is_int($v) || is_float($v) ? (string) $v : null);
    }

    /** Adres sonundan ilçe ("İlçe - İL", "İlçe/İL", "İl - İlçe", "İlçe, İl", "İlçe İL"); bulunamazsa null (tahmin yok). */
    public static function ilceBul(?string $adres, string $ilGoster): ?string
    {
        if ($adres === null || $adres === '') {
            return null;
        }
        $a = trim(rtrim(trim((string) preg_replace('/\s+/u', ' ', trim($adres))), '.'));
        $il = self::sadeBuyuk($ilGoster);
        $temiz = static fn (string $x): string => self::buyukMu($x) ? self::baslikPy($x) : $x;
        if (preg_match('/(\S+)\s*[-\/–]\s*(\S+)\s*$/u', $a, $m)) {
            $sol = (string) preg_replace('/^[\d,.:\-]+/u', '', $m[1]);
            $sag = $m[2];
            if (self::sadeBuyuk($sag) === $il && self::sadeBuyuk($sol) !== $il && self::harfMi(str_replace('.', '', $sol))) {
                return $temiz($sol);
            }
            if (self::sadeBuyuk($sol) === $il && self::harfMi($sag)) {
                return $temiz($sag);
            }
        }
        if (preg_match('/(\S+?),?\s+(\S+)\s*$/u', $a, $m) && self::sadeBuyuk($m[2]) === $il) {
            $w = rtrim($m[1], ',');
            if (self::harfMi($w) && self::buyukIlk($w) && !in_array(mb_strtolower($w, 'UTF-8'), self::BINA, true) && self::sadeBuyuk($w) !== $il) {
                return $temiz($w);
            }
        }
        return null;
    }

    private static function buyukIlk(string $w): bool
    {
        return preg_match('/^\p{Lu}/u', $w) === 1;
    }

    // ------------------------------------------------------------------ site biçimi

    public static function kelimeDuzelt(string $w): string
    {
        if (in_array($w, self::KORUNAN, true) || mb_strlen((string) preg_replace('/[^' . self::HARF . ']/u', '', $w)) < 2 || str_contains($w, '.')) {
            return $w;
        }
        return self::ilkBuyuk(self::kucuk($w));
    }

    public static function adresDuzelt(?string $adres, string $il, ?string $ilce): string
    {
        $a = trim(str_replace(["\u{a0}", "\n"], ' ', (string) $adres));
        if (in_array(mb_strtoupper($a, 'UTF-8'), self::GECERSIZ_ADRES, true) || mb_strlen((string) preg_replace('/[^\p{L}\p{N}_]/u', '', $a)) < 3) {
            return '';
        }
        $a = trim((string) preg_replace('/\s+/u', ' ', $a), ' .,');
        $a = str_replace('–', '-', $a);
        foreach ([['Hükümat', 'Hükümet'], ['Hükümek', 'Hükümet'], ['Hükemet', 'Hükümet'], ['Cumhuriyek', 'Cumhuriyet'], ['Vale Konağı', 'Vali Konağı'],
            ['Çarşıbaaşı', 'Çarşıbaşı']] as [$y, $d]) {
            $a = str_replace($y, $d, $a);
        }
        $ilsade = self::sade($il);
        $h = self::HARF;
        if (preg_match('/[\s,\/-]*([' . $h . ']+)\s*$/u', $a, $m, PREG_OFFSET_CAPTURE)
            && (self::sade($m[1][0]) === $ilsade || (mb_strlen($m[1][0]) >= 6 && str_starts_with($ilsade, self::sade($m[1][0]))))) {
            $a = rtrim(substr($a, 0, $m[0][1]), ' ,/-');
        } elseif ($ilce !== null && $ilce !== '') {
            if (preg_match('/[\s,\/-]*([' . $h . ']+)\s*[-\/]\s*(\S+)\s*$/u', $a, $m2, PREG_OFFSET_CAPTURE)
                && self::sade($m2[1][0]) === $ilsade && self::sade($m2[2][0]) === self::sade($ilce)) {
                $a = rtrim(substr($a, 0, $m2[0][1]), ' ,/-') . ' ' . $m2[2][0];
            }
        }
        $a = (string) preg_replace_callback('/[A-ZÇĞİÖŞÜÂ][A-ZÇĞİÖŞÜÂ.]+/u', static fn ($m) => self::kelimeDuzelt($m[0]), $a);
        $a = trim((string) preg_replace('/\s+-\s*$/u', '', $a), ' ,-');
        if ($ilce !== null && $ilce !== '' && str_ends_with(self::sade($a), self::sade($ilce))) {
            return preg_replace('/\s*[-\/]\s*$/u', '', $a) . '/' . $il;
        }
        return str_ends_with(self::sade($a), $ilsade) ? $a : $a . ' ' . $il;
    }

    public static function ilceDuzelt(?string $ilce): string
    {
        if ($ilce === null || $ilce === '') {
            return '';
        }
        $ilce = trim($ilce);
        if (in_array($ilce, self::ILCE_GECERSIZ, true)) {
            return '';
        }
        $ilce = self::ILCE_ESLE[$ilce] ?? $ilce;
        return self::buyukMu($ilce) ? self::ilkBuyuk(self::kucuk($ilce)) : $ilce;
    }

    public static function birimAdDuzelt(string $s): string
    {
        $s = trim((string) preg_replace('/\s+/u', ' ', trim($s)));
        $s = str_replace(['Komİsyonu', ' Nolu '], ['Komisyonu', " No'lu "], $s);
        return self::buyukMu($s) ? self::baslikHarf($s) : $s;
    }

    /** Kişi adı biçimli adres (ad.soyad@, kurum kısaltması yok) yayımlanmaz; e-posta olmayan metin boş. */
    public static function epostaUygun(?string $e): string
    {
        $e = strtolower(trim((string) $e));
        if (preg_match('/^[a-z0-9._-]+@[a-z0-9.-]+\.[a-z]+$/', $e) !== 1) {
            return '';
        }
        $parca = explode('.', explode('@', $e)[0]);
        if (count($parca) === 2 && ctype_alpha($parca[0]) && ctype_alpha($parca[1])) {
            foreach ($parca as $p) {
                foreach (self::KURUM_EK as $t) {
                    if (str_contains($p, $t)) {
                        return $e;
                    }
                }
            }
            return '';
        }
        return $e;
    }

    /** GİB il adı ("AFYONKARAHISAR", "Hakkâri") → sitedeki il adı; bilinmiyorsa null. */
    public static function ilAdi(string $gibIl): ?string
    {
        foreach (KurumRehberi::IL_ADLARI as $ad) {
            if (self::sade($ad) === self::sade($gibIl)) {
                return $ad;
            }
        }
        return null;
    }

    // ------------------------------------------------------------------ dönüşüm

    /**
     * Ham il → normalize kayıtlar (araştırmadaki gib-normal.json biçimi).
     * @return list<array<string, mixed>>
     */
    public static function normalize(array $ham): array
    {
        $goster = (string) ($ham['il']['ilDisplayName'] ?? '');
        $out = [];
        foreach ((array) ($ham['adresler'] ?? []) as $ad => $v) {
            if (!is_array($v)) {
                continue;
            }
            $y = is_array($v['yanit'] ?? null) ? $v['yanit'] : [];
            $katmanlar = array_values((array) ($v['katmanlar'] ?? (isset($v['katman']) ? [$v['katman']] : [])));
            $subeler = [];
            foreach ((array) ($y['subeAdresList'] ?? []) as $s) {
                if (!is_array($s)) {
                    continue;
                }
                $subeler[] = ['ad' => self::str($s['title'] ?? null) ?? '', 'adres' => self::str($s['adres'] ?? null),
                    'telefon' => array_map(static fn ($x) => ['telefon' => $x[0], 'dahili' => $x[1]], self::telGenis(self::str($s['telefon'] ?? null))),
                    'fax' => array_map(static fn ($x) => ['telefon' => $x[0], 'dahili' => $x[1]], self::telGenis(self::str($s['fax'] ?? null)))];
            }
            $adres = self::str($y['adres'] ?? null);
            $out[] = ['il' => $goster, 'ilkod' => (string) ($ham['il']['ilkod'] ?? ''), 'katman' => (string) ($katmanlar[0] ?? ''), 'katmanlar' => $katmanlar,
                'birim' => (string) $ad, 'kisa_ad' => (string) ($v['birim']['vdAdi'] ?? ''), 'kod' => (string) ($v['birim']['vdKodu'] ?? ''),
                'adres' => $adres, 'ilce' => self::ilceBul($adres, $goster), 'eposta' => self::str($y['eposta'] ?? null),
                'ham_tel' => self::str($y['telefon'] ?? null), 'ham_fax' => self::str($y['fax'] ?? null), 'numaralar' => self::numaralar($y),
                'subeler' => $subeler, 'bos' => $y === []];
        }
        return $out;
    }

    /**
     * "(İl)" eki için ad sayacı: birden çok ilde (ya da sitede başka bir kurumda) aynı adlı defterdarlık birimi.
     * @param list<array> $normalTum tüm illerin normalize kayıtları
     * @param list<string> $mevcutAdlar sitede iller dışındaki kurum adları (her biri 2 sayılır)
     * @return array<string, int>
     */
    public static function adSayaci(array $normalTum, array $mevcutAdlar = []): array
    {
        $c = [];
        foreach ($normalTum as $x) {
            if ($x['katman'] !== 'Vergi Daireleri') {
                $b = self::birimAdDuzelt((string) $x['birim']);
                $c[$b] = ($c[$b] ?? 0) + 1;
            }
        }
        foreach ($mevcutAdlar as $a) {
            $c[$a] = ($c[$a] ?? 0) + 2;
        }
        return $c;
    }

    public static function kurumAdi(array $x, string $il, array $sayac): string
    {
        $b = self::birimAdDuzelt((string) $x['birim']);
        if ($x['katman'] === 'Vergi Daireleri') {
            $k = (string) preg_replace('/\s*\(' . preg_quote(mb_strtoupper((string) $x['il'], 'UTF-8'), '/') . '\)\s*$/iu', '', trim((string) $x['kisa_ad']));
            $k = (string) preg_replace('/\s*\([^)]*\)\s*$/u', '', $k);
            return self::baslikHarf($k) . ' Vergi Dairesi';
        }
        if ($x['katman'] === 'Şubeler') {
            return $il . ' Defterdarlığı ' . preg_replace('/\bŞube$/u', 'Şubesi', $b);
        }
        if (preg_match('/\b' . preg_quote(self::sade($il), '/') . '\b/', self::sade($b))) {
            return $b;
        }
        if (str_contains($b, 'Saymanlık') || str_contains($b, 'Saymanlığı')) {
            return ($sayac[$b] ?? 0) > 1 ? "{$b} ({$il})" : $b;
        }
        return "{$il} Defterdarlığı {$b}";
    }

    public static function kaynak(array $x): string
    {
        $taban = 'GİB — Adres ve Telefon Bilgileri: https://www.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri';
        $q = static fn (string $s): string => str_replace('%7E', '~', urlencode($s));
        $u = "{$taban}?il={$x['ilkod']}&katman=" . $q((string) $x['katman']) . '&vdKod=' . $q(trim((string) $x['birim']));
        return mb_strlen($u) <= 300 ? $u : "{$taban}?il={$x['ilkod']}&katman=" . $q((string) $x['katman']);
    }

    /**
     * Santral/faks/servis satırları; bilinen yazım belirsizlikleri not alanında. Çözülemeyen satırlar $supheli'ye düşer.
     * @return list<array{0: string, 1: string, 2: string, 3: string}>
     */
    public static function satirlar(array $x, array &$supheli = []): array
    {
        $out = [];
        $hamTel = trim((string) ($x['ham_tel'] ?? ''));
        $santralSayisi = count(array_filter($x['numaralar'], static fn ($y) => $y['birim'] === 'Santral'));
        foreach ($x['numaralar'] as $r) {
            $b = self::birimAdDuzelt((string) $r['birim']);
            $t = (string) $r['telefon'];
            $d = (string) $r['dahili'];
            $n = self::NOT_ESLE[$r['not'] ?? ''] ?? (string) ($r['not'] ?? '');
            if (str_starts_with($t, '?')) {
                preg_match_all('/\+90 (\d{3} \d{3} \d{2} \d{2})/u', (string) ($r['ham'] ?? ''), $pm);
                if ($x['kisa_ad'] === 'TOROS' && count($pm[1]) === 2) {
                    foreach ($pm[1] as $p) {
                        $out[] = [$b, self::tel($p), '', 'Kaynakta üçüncü numara yarım yazılmış; o numara eklenmedi'];
                    }
                } else {
                    $supheli[] = ['birim' => $b, 'ham' => (string) ($r['ham'] ?? substr($t, 1)), 'neden' => 'çözülemeyen numara'];
                }
                continue;
            }
            if ($d !== '') {
                $hepsi7 = true;
                foreach (explode(', ', $d) as $p) {
                    if (preg_match('/^\d{7}$/', $p) !== 1) {
                        $hepsi7 = false;
                    }
                }
                if ($hepsi7) {
                    $out[] = [$b, $t, '', $n];
                    foreach (explode(', ', $d) as $p) {
                        $out[] = [$b, self::tel(substr(self::rakam($t), 1, 3) . $p), '', $n];
                    }
                    continue;
                }
            }
            if (preg_match('/^(\d+)–(\d+)$/u', $d, $m)) {
                [$a, $z] = [$m[1], $m[2]];
                if (strlen($a) === 2) {
                    $out[] = [$b, $t, '', $n];
                    $araya = (int) $z - (int) $a > 1;
                    foreach ([$a, $z] as $p) {
                        $out[] = [$b, substr($t, 0, -2) . $p, '', $araya && $p === $z
                            ? 'Kaynakta "' . substr(self::rakam($t), -2) . " / {$a} - {$z}\" yazılı; ara numaralar da olabilir" : $n];
                    }
                } else {
                    $out[] = [$b, $t, "{$a}, {$z}", $n];
                }
                continue;
            }
            if ($b === 'Santral' && $d === '' && $santralSayisi === 1) {
                if (preg_match('/Dahili\s*(\d{3,4})\s*-\s*(\d{3,4})\s*$/u', $hamTel, $m)) {
                    $d = "{$m[1]}, {$m[2]}";
                    $n = "Kaynakta \"Dahili {$m[1]} - {$m[2]}\" yazılı; aralık olabilir";
                } elseif (preg_match('/\d{2} \d{2} - (\d{3})\s*$/u', $hamTel, $m)) {
                    $d = $m[1];
                }
            }
            $out[] = [$b, $t, $d, $n];
        }
        if (preg_match('/\.\.\.|Hat\)/u', $hamTel)) {
            foreach ($out as &$o) {
                if ($o[0] === 'Santral') {
                    $o[3] = 'Kaynakta "' . trim(str_replace('+90 ', '', $hamTel)) . '" yazılı; ara numaralar da geçerli olabilir';
                    break;
                }
            }
            unset($o);
        }
        if (preg_match('/\d{2} \d{2} (\d{2}) - (\d{2})\s*$/u', $hamTel, $m) && (int) $m[2] - (int) $m[1] > 1) {
            foreach ($out as &$o) {
                if ($o[0] === 'Santral' && str_ends_with(self::rakam($o[1]), $m[2])) {
                    $o[3] = "Kaynakta \"{$m[1]} - {$m[2]}\" yazılı; aralık olabilir, ara numaralar eklenmedi";
                }
            }
            unset($o);
        }
        foreach ($out as &$o) {
            $ham = $o[0] === 'Santral' ? $hamTel : '';
            if ($o[2] !== '' && preg_match('/^\d{4}(, \d{4})*$/', $o[2]) && preg_match('/\/\s*\d{2} \d{2}/u', $ham) && $o[3] === '') {
                $o[3] = 'Kaynakta "' . trim(str_replace('+90 ', '', $ham)) . '" yazılı; dört haneli parça dahili sayıldı, ayrı hat olabilir';
            }
        }
        unset($o);
        foreach ($x['numaralar'] as $r) {
            $rh = (string) ($r['ham'] ?? '');
            if ($rh !== '' && preg_match('/\/\s*\d{2} \d{2}/u', $rh) && preg_match('/^\d{4}(, \d{4})*$/', (string) $r['dahili'])) {
                foreach ($out as &$o) {
                    if ($o[0] === self::birimAdDuzelt((string) $r['birim']) && $o[2] === $r['dahili'] && $o[3] === '') {
                        $o[3] = 'Kaynakta "' . trim($rh) . '" yazılı; dört haneli parça dahili sayıldı, ayrı hat olabilir';
                    }
                }
                unset($o);
            }
        }
        return $out;
    }

    /**
     * Bir ilin ham verisi → il görüntüsü (bkz. sınıf açıklaması).
     * @param array<string, int> $sayac adSayaci()
     * @return array{il: string, birim_sayisi: int, kurumlar: array<string, array>, supheli: list<array>, kisisel: array<string, int>, eklenmeyen: list<string>}
     */
    public static function il(array $ham, array $sayac = []): array
    {
        $il = self::ilAdi((string) ($ham['il']['ilDisplayName'] ?? $ham['il']['il'] ?? '')) ?? (string) ($ham['il']['ilDisplayName'] ?? '');
        $L = self::normalize($ham);
        $birimSay = [];
        foreach ((array) ($ham['birimler'] ?? []) as $liste) {
            foreach ((array) $liste as $bi) {
                if (is_array($bi) && isset($bi['vdUzunAdi'])) {
                    $birimSay[(string) $bi['vdUzunAdi']] = true;
                }
            }
        }
        // İlin defterdarlık santral/faks numaraları (ortak santral etiketi) ve alan kodu
        $defTel = [];
        $defFaks = [];
        $ilAlan = null;
        foreach ($L as $x) {
            if ($x['katman'] === 'Defterdarlık') {
                foreach (self::satirlar($x) as $r) {
                    if ($r[1] !== '' && !str_starts_with($r[1], '?')) {
                        if ($r[0] === 'Faks') {
                            $defFaks[self::rakam($r[1])] = true;
                        } else {
                            $defTel[self::rakam($r[1])] = true;
                        }
                        $ilAlan ??= substr(self::rakam($r[1]), 0, 4);
                    }
                }
            }
        }
        $kurumlar = [];
        $supheli = [];
        $eklenmeyen = [];
        $kisisel = [];
        foreach ($L as $x) {
            $adHam = "{$il} / {$x['katman']} / " . trim((string) $x['birim']);
            if ($x['katman'] === 'Tesisler' || ($x['katman'] === 'Merkez' && $x['birim'] !== self::DIKMEN)) {
                continue;
            }
            $ilce = self::ilceDuzelt($x['ilce']);
            $adres = self::adresDuzelt($x['adres'], $il, $ilce);
            $sup = [];
            $rows = self::satirlar($x, $sup);
            foreach ((array) $x['subeler'] as $s) {
                $sad = trim((string) preg_replace('/\s+/u', ' ', (string) $s['ad']));
                $sad = (string) preg_replace('/\bŞub(e)?$/u', 'Şubesi', $sad);
                $silce = (string) preg_replace('/\s*Şubesi$/u', '', $sad);
                $sadresHam = (string) ($s['adres'] ?? '');
                $sadres = self::adresDuzelt($s['adres'], $il, self::sade($silce) !== '' && str_contains(self::sade($sadresHam), self::sade($silce)) ? $silce : null);
                foreach ($s['telefon'] as $t) {
                    $rows[] = [$sad, (string) $t['telefon'], str_replace('–', ', ', (string) $t['dahili']), $sadres !== '' ? mb_substr('Şube adresi: ' . $sadres, 0, 300) : ''];
                }
                foreach ($s['fax'] as $t) {
                    $rows[] = [$sad . ' faks', (string) $t['telefon'], '', ''];
                }
            }
            $varMi = false;
            foreach ($rows as $r) {
                if ($r[1] !== '' || $r[2] !== '') {
                    $varMi = true;
                }
            }
            if (!$varMi) {
                $eklenmeyen[] = $adHam;
                foreach ($sup as $s) {
                    $supheli[] = $s + ['kimlik' => (string) $x['birim']];
                }
                continue;
            }
            $ad = self::kurumAdi($x, $il, $sayac);
            $isDef = $x['katman'] === 'Defterdarlık';
            $tur = in_array($x['katman'], ['Vergi Daireleri', 'Defterdarlık', 'Şubeler'], true) ? 'vergi_dairesi' : 'defterdarlik';
            $santralD = [];
            foreach ($rows as $r) {
                if ($r[0] === 'Santral' && $r[1] !== '') {
                    $santralD[self::rakam($r[1])] = true;
                }
            }
            $son = [];
            $gor = [];
            foreach ($rows as [$b, $t, $d, $n]) {
                if ($t === '' && $d === '') {
                    continue;
                }
                if (!$isDef && $b === 'Santral' && isset($defTel[self::rakam($t)])) {
                    $b = 'Defterdarlık santrali';
                } elseif (!$isDef && $b === 'Faks' && isset($defFaks[self::rakam($t)])) {
                    $b = 'Defterdarlık faksı';
                }
                if (in_array($b, ['Faks', 'Defterdarlık faksı'], true) && isset($santralD[self::rakam($t)]) && $n === '') {
                    $n = 'Kaynakta santral ile aynı numara';
                }
                if ($t !== '' && $ilAlan !== null && substr(self::rakam($t), 0, 4) !== $ilAlan && $n === '') {
                    $n = 'Kaynakta alan kodu ' . substr(self::rakam($t), 0, 4) . " (ilin alan kodu {$ilAlan}); doğrulanmadı";
                }
                if (str_starts_with($t, '05') || preg_match('/\b(bey|hanım|bay|bayan)\b/iu', $b) === 1) {
                    // Kişisel olabilecek satır (cep numarası, kişi adı): görüntüye alınmaz, numarası saklanmaz; yalnız sayısı
                    $kisisel[(string) $x['birim']] = ($kisisel[(string) $x['birim']] ?? 0) + 1;
                    continue;
                }
                if ($t !== '' && preg_match(self::TEL_BICIMI, $t) !== 1) {
                    $sup[] = ['birim' => $b, 'ham' => ltrim($t, '?'), 'neden' => 'telefon biçimi geçersiz'];
                    continue;
                }
                $k = $b . "\0" . $t . "\0" . $d;
                if (isset($gor[$k])) {
                    continue;
                }
                $gor[$k] = true;
                $son[] = [$b, $t, $d, mb_substr($n, 0, 300)];
            }
            foreach ($sup as $s) {
                $supheli[] = $s + ['kimlik' => (string) $x['birim']];
            }
            $kimlik = (string) $x['birim'];
            if ($kimlik === self::DIKMEN) {
                $kurumlar[$kimlik] = ['ad' => 'Gelir İdaresi Başkanlığı', 'tur' => 'bakanlik', 'il' => 'Ankara', 'ilce' => '', 'kod' => '', 'adres' => '',
                    'eposta' => '', 'kaynak' => '', 'ek' => true, 'satirlar' => $son];
                continue;
            }
            $kod = $x['katman'] === 'Vergi Daireleri' && preg_match('/^\d{6}$/', trim((string) $x['kod'])) ? trim((string) $x['kod']) : '';
            $kurumlar[$kimlik] = ['ad' => $ad, 'tur' => $tur, 'il' => $il, 'ilce' => $ilce, 'kod' => $kod, 'adres' => mb_substr($adres, 0, 300),
                'eposta' => self::epostaUygun($x['eposta']), 'kaynak' => self::kaynak($x), 'ek' => false, 'satirlar' => $son];
        }
        return ['il' => $il, 'birim_sayisi' => count($birimSay), 'kurumlar' => $kurumlar, 'supheli' => $supheli, 'kisisel' => $kisisel,
            'eklenmeyen' => $eklenmeyen];
    }
}
