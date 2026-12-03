<?php
declare(strict_types=1);

namespace App\Core\Formul;

/**
 * Formül dili ayrıştırıcısı: sözcük çözümleyici (tokenizer) + Pratt ayrıştırıcı → AST (yalnız dizi; nesne/kod yok).
 * İstemci karşılığı assets/js/formul.js (aynı belirteçler, aynı öncelikler, aynı hata metinleri ve konumlar).
 *
 * Konumlar 1'den başlayan KARAKTER (Unicode kod noktası) sırasıdır; JS'te Array.from(metin) ile aynı sayılır.
 * Sınırlar (DoS koruması): en çok 2000 karakter, 500 öğe, 30 düzey iç içe, işlev başına 20 bağımsız değişken.
 *
 * AST düğümleri: n (sayı), s (metin), b (doğru/yanlış), v (ad), u (tekli işleç), i (ikili işleç), f (işlev çağrısı).
 */
final class Ayristirici
{
    public const MAKS_UZUNLUK = 2000;
    public const MAKS_OGE = 500;
    public const MAKS_DERINLIK = 30;
    public const MAKS_ARGUMAN = 20;
    public const SAYI_SINIRI = 1e18;

    /** Ad karakterleri (açık liste: iki dilde birebir aynı sınıf). */
    private const HARF = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyzÇĞİÖŞÜçğıöşüÂâÎîÛû_';

    /** İşlevler: katlanmış ad => [en az, en çok] bağımsız değişken. */
    public const ISLEVLER = [
        'eger' => [3, 3], 'min' => [1, 20], 'max' => [1, 20], 'yuvarla' => [1, 2], 'asagi' => [1, 2], 'yukari' => [1, 2],
        'mutlak' => [1, 1], 'isaret' => [1, 1], 'kok' => [1, 1], 'dilim' => [2, 2], 'dilim_marjinal' => [2, 2],
        'tablo_bul' => [2, 3], 'tablo_tarih' => [2, 3], 'gun_farki' => [2, 2], 'yili' => [1, 1], 'ayi' => [1, 1], 'gunu' => [1, 1],
        'kurus' => [1, 1], 'yuvarla_tam' => [1, 2],
        // Dalga 3a ekleri (docs/panel/formul-dil-ekleri.md)
        'ay_ekle' => [2, 2], 'ay_farki' => [2, 2], 'gun_ekle' => [2, 2], 'tarih' => [3, 3], 'ay_sonu' => [1, 1], 'haftanin_gunu' => [1, 1],
        'us' => [2, 2], 'bos' => [0, 0], 'bos_mu' => [1, 1], 'tablo_bul_alt' => [2, 3], 'tablo_tam' => [2, 4],
        'satir' => [0, 0], 'onceki' => [2, 2], 'hucre' => [3, 3], 'satir_sayisi' => [1, 1], 'topla' => [2, 2], 'son' => [2, 3],
        'en_buyuk_satir' => [2, 2], 'en_kucuk_satir' => [2, 2], 'ilk_satir' => [2, 2], 'sirala' => [2, 3], 'grupla' => [2, 20],
        'ikili_ara' => [3, 13], 'kok_bul' => [4, 14], 'bugunku_deger' => [3, 3],
    ];

    /** Bağımsız değişkeni değer değil AD olan işlevler: katlanmış ad => ad olan bağımsız değişkenin sırası (0'dan). */
    public const AD_ARGUMAN = ['onceki' => 0, 'ikili_ara' => 2, 'kok_bul' => 3];

    /** İkili işleç bağlama güçleri. */
    private const GUC = ['veya' => 1, 've' => 2, '=' => 4, '<>' => 4, '<' => 4, '>' => 4, '<=' => 4, '>=' => 4,
        '+' => 5, '-' => 5, '*' => 6, '/' => 6, '^' => 8];
    private const KARSILASTIRMA = ['=' => 1, '<>' => 1, '<' => 1, '>' => 1, '<=' => 1, '>=' => 1];

    /** @var array<int, array{t:string, v:mixed, r:string, p:int}> */
    private array $oge = [];
    private int $i = 0;
    /** @var array<string, int> tanımdaki işlevler (ad => parametre sayısı); yalnız bunlar ve yerleşikler çağrılabilir */
    private array $kullanici = [];

    /** Türkçe harfleri ASCII'ye katlar (işlev adları: "eğer" = "eger", "aşağı" = "asagi"). */
    public static function katla(string $ad): string
    {
        return strtolower(strtr($ad, ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'Ç' => 'c', 'Ğ' => 'g',
            'İ' => 'i', 'Ö' => 'o', 'Ş' => 's', 'Ü' => 'u', 'â' => 'a', 'Â' => 'a', 'î' => 'i', 'Î' => 'i', 'û' => 'u', 'Û' => 'u']));
    }

    /**
     * Formülü ayrıştırır; sözdizimi hatasında Hata ("Konum N: …").
     * @param array<string, int> $islevler tanımdaki (kullanıcı) işlevleri: ad => parametre sayısı
     */
    public static function ayristir(string $metin, array $islevler = []): array
    {
        $a = new self();
        $a->kullanici = $islevler;
        $a->oge = self::belirtecler($metin);
        $a->i = 0;
        $dugum = $a->ifade(0, 1);
        $t = $a->oge[$a->i];
        if ($t['t'] !== 'son') {
            throw new Hata('Konum ' . $t['p'] . ": Beklenmeyen '" . $t['r'] . "'.");
        }
        return $dugum;
    }

    private static function harf(string $c): bool
    {
        return $c !== '' && str_contains(self::HARF, $c);
    }

    private static function rakam(string $c): bool
    {
        return $c !== '' && $c >= '0' && $c <= '9' && strlen($c) === 1;
    }

    /** @return array<int, array{t:string, v:mixed, r:string, p:int}> */
    public static function belirtecler(string $metin): array
    {
        // Bellek koruması: karakterlere bölmeden ÖNCE bayt uzunluğu (UTF-8'de karakter başına en çok 4 bayt).
        if (strlen($metin) > self::MAKS_UZUNLUK * 4) {
            throw new Hata('Formül çok uzun (en çok ' . self::MAKS_UZUNLUK . ' karakter).');
        }
        if (!mb_check_encoding($metin, 'UTF-8')) {
            throw new Hata('Formül geçerli UTF-8 değil.');
        }
        $c = preg_split('//u', $metin, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $n = count($c);
        if ($n > self::MAKS_UZUNLUK) {
            throw new Hata('Formül çok uzun (en çok ' . self::MAKS_UZUNLUK . ' karakter).');
        }
        $out = [];
        $i = 0;
        $at = static fn (int $k): string => $c[$k] ?? '';
        while ($i < $n) {
            $ch = $c[$i];
            $p = $i + 1;
            if ($ch === ' ' || $ch === "\t" || $ch === "\n" || $ch === "\r") {
                $i++;
                continue;
            }
            if (count($out) >= self::MAKS_OGE) {
                throw new Hata('Formül çok uzun (en çok ' . self::MAKS_OGE . ' öğe).');
            }
            if (self::rakam($ch)) {
                $s = '';
                while (self::rakam($at($i))) {
                    $s .= $c[$i++];
                }
                if (($at($i) === ',' || $at($i) === '.') && self::rakam($at($i + 1))) {
                    $s .= '.';
                    $i++;
                    while (self::rakam($at($i))) {
                        $s .= $c[$i++];
                    }
                }
                if (($at($i) === 'e' || $at($i) === 'E')
                    && (self::rakam($at($i + 1)) || (($at($i + 1) === '+' || $at($i + 1) === '-') && self::rakam($at($i + 2))))) {
                    $s .= 'e';
                    $i++;
                    if ($at($i) === '+' || $at($i) === '-') {
                        $s .= $c[$i++];
                    }
                    while (self::rakam($at($i))) {
                        $s .= $c[$i++];
                    }
                }
                if (self::harf($at($i)) || self::rakam($at($i))) {
                    throw new Hata('Konum ' . $p . ': Geçersiz sayı.');
                }
                if (strlen($s) > 40) {
                    throw new Hata('Konum ' . $p . ': Sayı çok uzun.');
                }
                $v = (float) $s;
                if (!is_finite($v) || abs($v) > self::SAYI_SINIRI) {
                    throw new Hata('Konum ' . $p . ': Sayı çok büyük.');
                }
                $out[] = ['t' => 'sayi', 'v' => $v, 'r' => implode('', array_slice($c, $p - 1, $i - $p + 1)), 'p' => $p];
                continue;
            }
            if (self::harf($ch)) {
                $s = '';
                while (self::harf($at($i)) || self::rakam($at($i)) || ($at($i) === '.' && self::harf($at($i + 1)))) {
                    $s .= $c[$i++];
                }
                if (mb_strlen($s) > 64) {
                    throw new Hata('Konum ' . $p . ': Ad çok uzun.');
                }
                $k = self::katla($s);
                if ($k === 've' || $k === 'veya' || $k === 'degil') {
                    $out[] = ['t' => 'op', 'v' => $k, 'r' => $s, 'p' => $p];
                } elseif ($k === 'dogru' || $k === 'yanlis') {
                    $out[] = ['t' => 'mantik', 'v' => $k === 'dogru', 'r' => $s, 'p' => $p];
                } else {
                    $out[] = ['t' => 'ad', 'v' => $s, 'r' => $s, 'p' => $p];
                }
                continue;
            }
            if ($ch === '"' || $ch === "'") {
                $s = '';
                $i++;
                while ($i < $n && $c[$i] !== $ch && $c[$i] !== "\n") {
                    $s .= $c[$i++];
                }
                if ($at($i) !== $ch) {
                    throw new Hata('Konum ' . $p . ': Kapanmamış metin.');
                }
                $i++;
                if (mb_strlen($s) > 200) {
                    throw new Hata('Konum ' . $p . ': Metin çok uzun.');
                }
                $out[] = ['t' => 'metin', 'v' => $s, 'r' => $ch . $s . $ch, 'p' => $p];
                continue;
            }
            $iki = $ch . $at($i + 1);
            if (in_array($iki, ['<=', '>=', '<>', '==', '!='], true)) {
                $out[] = ['t' => 'op', 'v' => ['==' => '=', '!=' => '<>'][$iki] ?? $iki, 'r' => $iki, 'p' => $p];
                $i += 2;
                continue;
            }
            $tek = ['+' => '+', '-' => '-', '−' => '-', '*' => '*', '×' => '*', '/' => '/', '÷' => '/', '^' => '^', '=' => '=', '<' => '<', '>' => '>'];
            if (isset($tek[$ch])) {
                $out[] = ['t' => 'op', 'v' => $tek[$ch], 'r' => $ch, 'p' => $p];
                $i++;
                continue;
            }
            if ($ch === '(' || $ch === ')' || $ch === ';') {
                $out[] = ['t' => $ch, 'v' => $ch, 'r' => $ch, 'p' => $p];
                $i++;
                continue;
            }
            if ($ch === ',') {
                throw new Hata('Konum ' . $p . ": Beklenmeyen karakter ','. Bağımsız değişkenleri ';' ile ayırın.");
            }
            throw new Hata('Konum ' . $p . ": Beklenmeyen karakter '" . $ch . "'.");
        }
        $out[] = ['t' => 'son', 'v' => null, 'r' => 'formül sonu', 'p' => $n + 1];
        return $out;
    }

    private function ifade(int $min, int $derinlik): array
    {
        $t = $this->oge[$this->i];
        if ($derinlik > self::MAKS_DERINLIK) {
            throw new Hata('Konum ' . $t['p'] . ': Formül çok derin iç içe (en çok ' . self::MAKS_DERINLIK . ' düzey).');
        }
        $this->i++;
        switch ($t['t']) {
            case 'sayi':
                $sol = ['k' => 'n', 'v' => $t['v'], 'p' => $t['p']];
                break;
            case 'metin':
                $sol = ['k' => 's', 'v' => $t['v'], 'p' => $t['p']];
                break;
            case 'mantik':
                $sol = ['k' => 'b', 'v' => $t['v'], 'p' => $t['p']];
                break;
            case 'ad':
                if ($this->oge[$this->i]['t'] === '(') {
                    $sol = $this->cagri($t, $derinlik);
                } else {
                    $sol = ['k' => 'v', 'v' => $t['v'], 'p' => $t['p']];
                }
                break;
            case '(':
                $sol = $this->ifade(0, $derinlik + 1);
                $k = $this->oge[$this->i];
                if ($k['t'] !== ')') {
                    throw new Hata('Konum ' . $k['p'] . ": ')' bekleniyordu.");
                }
                $this->i++;
                $sol['par'] = true; // parantezli: karşılaştırma zinciri sayılmaz
                break;
            case 'op':
                if ($t['v'] === '-' || $t['v'] === '+') {
                    $sol = ['k' => 'u', 'o' => $t['v'], 'a' => $this->ifade(7, $derinlik + 1), 'p' => $t['p']];
                    break;
                }
                if ($t['v'] === 'degil') {
                    $sol = ['k' => 'u', 'o' => 'degil', 'a' => $this->ifade(3, $derinlik + 1), 'p' => $t['p']];
                    break;
                }
                throw new Hata('Konum ' . $t['p'] . ": Beklenmeyen '" . $t['r'] . "'.");
            case 'son':
                throw new Hata('Konum ' . $t['p'] . ': İfade beklenirken formül bitti.');
            default:
                throw new Hata('Konum ' . $t['p'] . ": Beklenmeyen '" . $t['r'] . "'.");
        }
        while (true) {
            $o = $this->oge[$this->i];
            if ($o['t'] !== 'op' || !isset(self::GUC[$o['v']])) {
                break;
            }
            $g = self::GUC[$o['v']];
            if ($g <= $min) {
                break;
            }
            if (isset(self::KARSILASTIRMA[$o['v']]) && $sol['k'] === 'i' && isset(self::KARSILASTIRMA[$sol['o']]) && empty($sol['par'])) {
                throw new Hata('Konum ' . $o['p'] . ": Karşılaştırmalar zincirlenemez; 've' ile birleştirin.");
            }
            $this->i++;
            $sag = $this->ifade($o['v'] === '^' ? $g - 1 : $g, $derinlik + 1);
            $sol = ['k' => 'i', 'o' => $o['v'], 'a' => $sol, 'b' => $sag, 'p' => $o['p']];
        }
        return $sol;
    }

    private function cagri(array $t, int $derinlik): array
    {
        $ad = self::katla($t['v']);
        $kul = !isset(self::ISLEVLER[$ad]) && array_key_exists($t['v'], $this->kullanici);
        if (!isset(self::ISLEVLER[$ad]) && !$kul) {
            throw new Hata('Konum ' . $t['p'] . ": Bilinmeyen işlev '" . $t['v'] . "'.");
        }
        $this->i++; // (
        $args = [];
        if ($this->oge[$this->i]['t'] === ')') {
            $this->i++;
        } else {
            while (true) {
                $args[] = $this->ifade(0, $derinlik + 1);
                $k = $this->oge[$this->i];
                if ($k['t'] === ';') {
                    $this->i++;
                    continue;
                }
                if ($k['t'] === ')') {
                    $this->i++;
                    break;
                }
                throw new Hata('Konum ' . $k['p'] . ": ';' ya da ')' bekleniyordu.");
            }
        }
        [$en, $cok] = $kul ? [$this->kullanici[$t['v']], $this->kullanici[$t['v']]] : self::ISLEVLER[$ad];
        if (count($args) < $en || count($args) > $cok) {
            throw new Hata('Konum ' . $t['p'] . ": '" . $t['v'] . "' işlevi " . ($en === $cok ? (string) $en : $en . '–' . $cok)
                . ' bağımsız değişken alır.');
        }
        if ($kul) {
            return ['k' => 'f', 'f' => $t['v'], 'ad' => $t['v'], 'a' => $args, 'p' => $t['p'], 'u' => true];
        }
        if (isset(self::AD_ARGUMAN[$ad])) {
            $j = self::AD_ARGUMAN[$ad];
            $x = $args[$j];
            if ($x['k'] !== 'v' || !empty($x['par']) || str_contains($x['v'], '.')) {
                throw new Hata('Konum ' . $x['p'] . ": '" . $t['v'] . "' işlevinin " . ($j + 1) . '. bağımsız değişkeni bir ad olmalıdır.');
            }
            $args[$j] = ['k' => 'r', 'v' => $x['v'], 'p' => $x['p']];
        }
        return ['k' => 'f', 'f' => $ad, 'ad' => $t['v'], 'a' => $args, 'p' => $t['p']];
    }

    /**
     * AST'nin kullandığı adlar (değişken, param.x, tablo.x) ve konumları.
     * @return array<int, array{0:string,1:int}>
     */
    public static function adlar(array $d): array
    {
        $out = [];
        $gez = static function (array $d) use (&$gez, &$out): void {
            if ($d['k'] === 'v') {
                $out[] = [$d['v'], $d['p']];
            }
            if (isset($d['a']) && $d['k'] === 'f') {
                foreach ($d['a'] as $x) {
                    $gez($x);
                }
            } elseif (isset($d['a'])) {
                $gez($d['a']);
            }
            if (isset($d['b']) && is_array($d['b'])) {
                $gez($d['b']);
            }
        };
        $gez($d);
        return $out;
    }

    /**
     * AST'deki işlev çağrıları (derleme denetimleri: satır()/önceki() yeri, ad bağımsız değişkenleri, işlev sayıları).
     * @return array<int, array> 'f' düğümleri
     */
    public static function cagrilar(array $d): array
    {
        $out = [];
        $gez = static function (array $d) use (&$gez, &$out): void {
            if ($d['k'] === 'f') {
                $out[] = $d;
                foreach ($d['a'] as $x) {
                    $gez($x);
                }
                return;
            }
            if (isset($d['a']) && is_array($d['a'])) {
                $gez($d['a']);
            }
            if (isset($d['b']) && is_array($d['b'])) {
                $gez($d['b']);
            }
        };
        $gez($d);
        return $out;
    }
}
