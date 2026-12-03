<?php
declare(strict_types=1);

namespace App\Core\Formul;

/**
 * AST değerlendiricisi. Yalnız beyaz listedeki düğüm türleri (n, s, b, v, u, i, f) ve Ayristirici::ISLEVLER'deki
 * işlevler çalışır; PHP işlevi/sınıfı çağrılmaz, dinamik ad çözümü yoktur. Dil döngüsüzdür; ek güvence olarak
 * her çalıştırmada işlem sayısı sınırlıdır.
 *
 * Değer türleri: sayı (float, IEEE 754 çift duyarlık — JS Number ile aynı), metin (string), mantıksal (bool),
 * tablo (satır listesi; hücre sayı|metin|null). Her aritmetik sonuç sonlu ve |x| ≤ 1e18 olmalıdır; −0 → 0.
 * İstemci karşılığı assets/js/formul.js (işlem sırası ve yuvarlama kuralları birebir aynı).
 */
final class Degerlendirici
{
    public const MAKS_ISLEM = 20000;
    /** Plan, işlev ya da liste girdisi içeren tanımlarda çalıştırma başına işlem bütçesi (Tanim::derle → 'butce'). */
    public const MAKS_ISLEM_DONGU = 500000;
    public const MAKS_PLAN_SATIR = 10000;
    public const MAKS_HUCRE = 300000;
    /** üs() maliyeti (işlem birimi; ölçüm: ≈ 170 basit işlem). */
    public const US_MALIYET = 150;
    /** Tarih işlevlerinin (ay_ekle, ay_farkı, gün_ekle, tarih, ay_sonu, haftanın_günü) ek maliyeti (metin ayrıştırma/biçimleme). */
    public const TARIH_MALIYET = 5;
    private const TARIH_ISLEV = ['ay_ekle' => 1, 'ay_farki' => 1, 'gun_ekle' => 1, 'tarih' => 1, 'ay_sonu' => 1, 'haftanin_gunu' => 1];
    /** Duvar saati bekçisi: çalıştırma başına süre (s); aşılırsa SinirHatasi → sessizce koddaki hesap. */
    public const SURE_SINIRI = 0.5;
    /** ikili_ara sınırı: |alt|, |üst| ≤ 2^52 (alt + üst tam kalır) */
    private const IKILI_SINIR = 4503599627370496.0;
    /** 10^n tablosu (pow yerine; iki dilde aynı sabitler). */
    private const ON = [1.0, 10.0, 100.0, 1000.0, 10000.0, 100000.0, 1000000.0, 10000000.0, 100000000.0, 1000000000.0, 10000000000.0];

    public int $islem = 0;
    /** Çalıştırma başına işlem sınırı (döngüsüz tanımlar 20 000; döngülü 500 000). */
    public int $butce = self::MAKS_ISLEM;
    /** Üretilen plan hücresi sayısı (bellek sınırı). */
    public int $hucre = 0;
    /** @var array<string, mixed> */
    private array $paramOnbellek = [];
    /** @var array<string, mixed> işlev çağrılarında görünen girdiler */
    private array $girdiDegerleri = [];
    /** @var array<string, array> derlenmiş işlevler (ad => [parametreler, adimlar, sonuc]) */
    private array $islevler = [];
    /** @var array{no:int, onceki:?array}|null plan satırı bağlamı (satır(), önceki()) */
    private ?array $baglam = null;
    /**
     * Yerel kapsam çerçeveleri (plan satırı, işlev çağrısı): ad önce en üstteki çerçevede, sonra alttakilerde, en son $degiskenler'de aranır.
     * Kapsam kopyalanmaz (maliyet işlem sayısıyla orantılı kalır; JS ikizinde aynı yapı).
     * @var array<int, array<string, mixed>>
     */
    private array $yigin = [];
    /** Süre bekçisi: başlangıç (ns), sınır (s), son denetimdeki işlem sayısı. */
    private int $basNs;
    public float $sureSiniri = self::SURE_SINIRI;
    private int $sonDenetim = 0;
    /** tablo_tam dizinleri: Plan nesnesi (WeakMap) ya da sabit tablo adı (tablo.x / param.x) → [ilk sütun anahtarı => ilk satır sırası] */
    private ?\WeakMap $dizinPlan = null;
    /** @var array<string, array<string, int>> */
    private array $dizinAd = [];

    /**
     * @param array<string, mixed> $degiskenler girdiler ve ara sonuçlar
     * @param array<string, array> $tablolar tanımdaki tablolar (tablo.ad)
     * @param callable(string):mixed $param ham parametre değeri (Tax::get / tarife dizisi); yoksa null ya da ''
     */
    public function __construct(public array $degiskenler, private array $tablolar, private $param)
    {
        $this->basNs = hrtime(true);
    }

    /**
     * Tanımın işlevlerini ve (işlevlerin gördüğü) girdileri bağlar.
     * @param array<string, array> $islevler
     * @param array<string, mixed> $girdiler
     */
    public function ortam(array $islevler, array $girdiler): void
    {
        $this->islevler = $islevler;
        $this->girdiDegerleri = $girdiler;
    }

    public static function tur(mixed $v): string
    {
        return match (true) {
            is_float($v), is_int($v) => 'sayı',
            is_string($v) => 'metin',
            is_bool($v) => 'mantıksal',
            is_array($v) => 'tablo',
            $v instanceof Plan => 'plan',
            $v instanceof Kayit => 'kayıt',
            default => 'boş',
        };
    }

    private static function hata(int $p, string $m): Hata
    {
        return new Hata('Konum ' . $p . ': ' . $m);
    }

    /** Sonuç denetimi: sonlu, sınır içinde; −0 → 0. */
    private static function chk(float $x, int $p): float
    {
        if (!is_finite($x) || abs($x) > Ayristirici::SAYI_SINIRI) {
            throw new SinirHatasi('Konum ' . $p . ': Sayı çok büyük ya da tanımsız.');
        }
        return $x == 0.0 ? 0.0 : $x;
    }

    private static function sayi(mixed $v, int $p): float
    {
        if (!is_float($v)) {
            throw self::hata($p, 'Sayı bekleniyordu, ' . self::tur($v) . ' geldi.');
        }
        return $v;
    }

    private static function mantik(mixed $v, int $p): bool
    {
        if (!is_bool($v)) {
            throw self::hata($p, 'Doğru/yanlış değer bekleniyordu, ' . self::tur($v) . ' geldi.');
        }
        return $v;
    }

    private static function metin(mixed $v, int $p): string
    {
        if (!is_string($v)) {
            throw self::hata($p, 'Metin bekleniyordu, ' . self::tur($v) . ' geldi.');
        }
        return $v;
    }

    /** @return array<int, array<int, float|string|null>> */
    private static function tablo(mixed $v, int $p): array
    {
        if (!is_array($v)) {
            throw self::hata($p, 'Tablo bekleniyordu, ' . self::tur($v) . ' geldi.');
        }
        return $v;
    }

    /**
     * Ham tabloyu doğrular ve hücre sayılarını float'a çevirir; geçersizse null.
     * @return array<int, array<int, float|string|null>>|null
     */
    public static function tabloHazirla(mixed $t): ?array
    {
        if (!is_array($t) || $t === [] || count($t) > 500 || !array_is_list($t)) {
            return null;
        }
        $out = [];
        foreach ($t as $r) {
            if (!is_array($r) || $r === [] || count($r) > 10 || !array_is_list($r)) {
                return null;
            }
            $row = [];
            foreach ($r as $h) {
                if (is_int($h) || is_float($h)) {
                    $h = (float) $h;
                    if (!is_finite($h) || abs($h) > Ayristirici::SAYI_SINIRI) {
                        return null;
                    }
                } elseif ($h !== null && (!is_string($h) || mb_strlen($h) > 200)) {
                    return null;
                }
                $row[] = $h;
            }
            $out[] = $row;
        }
        return $out;
    }

    /** Ham parametre değerini dil değerine çevirir: dizi/JSON → tablo, sayı metni → sayı, YYYY-AA-GG → metin. */
    public static function paramDeger(mixed $raw, string $ad, int $p): float|string|array
    {
        if (is_int($raw) || is_float($raw)) {
            return self::chk((float) $raw, $p);
        }
        if (is_array($raw)) {
            return self::tabloHazirla($raw) ?? throw self::hata($p, "Parametre '" . $ad . "' geçersiz tablo.");
        }
        $s = is_string($raw) ? trim($raw) : '';
        if ($s === '') {
            throw self::hata($p, "Parametre bulunamadı: '" . $ad . "'.");
        }
        if ($s[0] === '[') {
            $j = json_decode($s, true);
            return self::tabloHazirla($j) ?? throw self::hata($p, "Parametre '" . $ad . "' geçersiz tablo.");
        }
        if (preg_match('/^-?\d{1,18}([.,]\d{1,12})?$/D', $s)) {
            return self::chk((float) str_replace(',', '.', $s), $p);
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/D', $s)) {
            return $s;
        }
        throw self::hata($p, "Parametre '" . $ad . "' sayı değil.");
    }

    /** Takvim gün numarası (1970-01-01 = 0); geçersiz tarihte Hata. Yalnız tam sayı aritmetiği (JS ile aynı). */
    public static function gunNo(mixed $v, int $p): int
    {
        if (!is_string($v) || !preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $v, $m)) {
            throw self::hata($p, 'Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
        }
        [$y, $mo, $d] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        $art = ($y % 4 === 0 && $y % 100 !== 0) || $y % 400 === 0;
        $ayGun = [31, $art ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31];
        if ($mo < 1 || $mo > 12 || $d < 1 || $d > $ayGun[$mo - 1]) {
            throw self::hata($p, 'Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
        }
        if ($y < 1900 || $y > 2200) {
            throw new SinirHatasi('Konum ' . $p . ': Geçersiz tarih (YYYY-AA-GG bekleniyordu).'); // geçerli ama desteklenen aralık dışı
        }
        $y -= $mo <= 2 ? 1 : 0;
        $era = intdiv($y, 400);
        $yoe = $y - $era * 400;
        $doy = intdiv(153 * ($mo + ($mo > 2 ? -3 : 9)) + 2, 5) + $d - 1;
        $doe = $yoe * 365 + intdiv($yoe, 4) - intdiv($yoe, 100) + $doy;
        return $era * 146097 + $doe - 719468;
    }

    public function deger(array $d): mixed
    {
        if (++$this->islem > $this->butce) {
            throw self::hata($d['p'], 'İşlem sınırı aşıldı.');
        }
        if ($this->islem - $this->sonDenetim >= 4096) {
            $this->sonDenetim = $this->islem;
            if (hrtime(true) - $this->basNs > $this->sureSiniri * 1e9) {
                throw new SinirHatasi('Konum ' . $d['p'] . ': Süre sınırı aşıldı.');
            }
        }
        $p = $d['p'];
        switch ($d['k']) {
            case 'n':
            case 's':
            case 'b':
                return $d['v'];
            case 'v':
                return $this->ad($d['v'], $p);
            case 'u':
                if ($d['o'] === 'degil') {
                    return !self::mantik($this->deger($d['a']), $d['a']['p']);
                }
                $x = self::sayi($this->deger($d['a']), $d['a']['p']);
                return $d['o'] === '-' ? self::chk(-$x, $p) : $x;
            case 'i':
                return $this->ikili($d);
            case 'f':
                return $this->islev($d);
        }
        throw self::hata($p, 'Geçersiz düğüm.');
    }

    private function ad(string $ad, int $p): mixed
    {
        if (str_starts_with($ad, 'param.')) {
            $k = substr($ad, 6);
            if (!preg_match('/^[a-z0-9_]{1,64}$/D', $k)) {
                throw self::hata($p, "Geçersiz parametre adı '" . $ad . "'.");
            }
            if (!array_key_exists($k, $this->paramOnbellek)) {
                $this->paramOnbellek[$k] = self::paramDeger(($this->param)($k), $k, $p);
            }
            return $this->paramOnbellek[$k];
        }
        if (str_starts_with($ad, 'tablo.')) {
            $k = substr($ad, 6);
            if (!isset($this->tablolar[$k])) {
                throw self::hata($p, "Tanımsız ad '" . $ad . "'.");
            }
            return $this->tablolar[$k];
        }
        for ($i = count($this->yigin) - 1; $i >= 0; $i--) {
            if (array_key_exists($ad, $this->yigin[$i])) {
                return $this->yigin[$i][$ad];
            }
        }
        if (!array_key_exists($ad, $this->degiskenler)) {
            $n = strpos($ad, '.');
            if ($n !== false && $this->var($on = substr($ad, 0, $n))) {
                // Kayıt alanı: b.net (b = işlev çağrısının kaydı)
                $k = $this->ad($on, $p);
                if (!$k instanceof Kayit) {
                    throw self::hata($p, "'" . $on . "' bir kayıt değil.");
                }
                $alan = substr($ad, $n + 1);
                if (!array_key_exists($alan, $k->alanlar)) {
                    throw self::hata($p, "Kayıtta '" . $alan . "' alanı yok.");
                }
                return $k->alanlar[$alan];
            }
            throw self::hata($p, "Tanımsız ad '" . $ad . "'.");
        }
        return $this->degiskenler[$ad];
    }

    /** Ad kapsamda (çerçeveler ya da $degiskenler) var mı? */
    private function var(string $ad): bool
    {
        foreach ($this->yigin as $c) {
            if (array_key_exists($ad, $c)) {
                return true;
            }
        }
        return array_key_exists($ad, $this->degiskenler);
    }

    private function ikili(array $d): mixed
    {
        $o = $d['o'];
        $p = $d['p'];
        if ($o === 've' || $o === 'veya') {
            $a = self::mantik($this->deger($d['a']), $d['a']['p']);
            if ($o === 've' ? !$a : $a) {
                return $a;
            }
            return self::mantik($this->deger($d['b']), $d['b']['p']);
        }
        $a = $this->deger($d['a']);
        $b = $this->deger($d['b']);
        if (in_array($o, ['=', '<>', '<', '>', '<=', '>='], true)) {
            $ta = self::tur($a);
            $tb = self::tur($b);
            if ($ta !== $tb || $ta === 'tablo' || $ta === 'plan' || $ta === 'kayıt') {
                throw self::hata($p, 'Karşılaştırılan değerlerin türleri uygun değil (' . $ta . ' ve ' . $tb . ').');
            }
            if ($ta === 'mantıksal' && $o !== '=' && $o !== '<>') {
                throw self::hata($p, 'Mantıksal değerler yalnız = ve <> ile karşılaştırılabilir.');
            }
            if ($ta === 'metin') {
                // Kod noktası sırası (geçerli UTF-8'de bayt sırası = kod noktası sırası; JS tarafı Array.from ile aynı sırayı uygular)
                $c = strcmp($a, $b);
                $a = $c;
                $b = 0;
            }
            return match ($o) {
                '=' => $a === $b,
                '<>' => $a !== $b,
                '<' => $a < $b,
                '>' => $a > $b,
                '<=' => $a <= $b,
                default => $a >= $b,
            };
        }
        $x = self::sayi($a, $d['a']['p']);
        $y = self::sayi($b, $d['b']['p']);
        switch ($o) {
            case '+':
                return self::chk($x + $y, $p);
            case '-':
                return self::chk($x - $y, $p);
            case '*':
                return self::chk($x * $y, $p);
            case '/':
                if ($y == 0.0) {
                    throw self::hata($p, 'Sıfıra bölme.');
                }
                return self::chk($x / $y, $p);
            case '^':
                if ($y !== floor($y) || abs($y) > 100) {
                    throw self::hata($p, 'Üs -100 ile 100 arasında bir tam sayı olmalıdır.');
                }
                $r = 1.0;
                $n = (int) abs($y);
                for ($k = 0; $k < $n; $k++) {
                    $r *= $x;
                    $this->islem++;
                }
                if ($y < 0) {
                    if ($r == 0.0) {
                        throw self::hata($p, 'Sıfıra bölme.');
                    }
                    $r = 1.0 / $r;
                }
                return self::chk($r, $p);
        }
        throw self::hata($p, 'Geçersiz işleç.');
    }

    private function basamak(array $d, int $i): int
    {
        if (!isset($d['a'][$i])) {
            return 0;
        }
        $n = self::sayi($this->deger($d['a'][$i]), $d['a'][$i]['p']);
        if ($n !== floor($n) || $n < 0 || $n > 10) {
            throw self::hata($d['a'][$i]['p'], 'Basamak sayısı 0 ile 10 arasında bir tam sayı olmalıdır.');
        }
        return (int) $n;
    }

    private function islev(array $d): mixed
    {
        $f = $d['f'];
        $p = $d['p'];
        $a = $d['a'];
        if (!empty($d['u'])) {
            $fn = $this->islevler[$f] ?? throw self::hata($p, "Bilinmeyen işlev '" . $f . "'.");
            $args = [];
            foreach ($a as $x) {
                $args[] = $this->deger($x);
            }
            return $this->islevCagir($f, $fn, $args, $p);
        }
        $num = fn (int $i): float => self::sayi($this->deger($a[$i]), $a[$i]['p']);
        $tam = function (int $i, float $sinir, string $ne) use ($a, $num): int {
            $x = $num($i);
            if ($x !== floor($x) || abs($x) > $sinir) {
                $m = 'Konum ' . $a[$i]['p'] . ': ' . $ne . ' en çok ' . (string) (int) $sinir . ' olan bir tam sayı olmalıdır.';
                // Tam sayı ama aralık dışı: girdinin büyüklüğü (sınır dışı → sessizce koddaki hesap); tam sayı değilse formül kusuru
                throw $x === floor($x) ? new SinirHatasi($m) : new Hata($m);
            }
            return (int) $x;
        };
        switch ($f) {
            case 'eger':
                $k = self::mantik($this->deger($a[0]), $a[0]['p']);
                return $this->deger($k ? $a[1] : $a[2]);
            case 'min':
            case 'max':
                $r = $num(0);
                for ($i = 1, $n = count($a); $i < $n; $i++) {
                    $x = $num($i);
                    if ($f === 'min' ? $x < $r : $x > $r) {
                        $r = $x;
                    }
                }
                return $r;
            case 'yuvarla':
                $x = $num(0);
                $P = self::ON[$this->basamak($d, 1)];
                $r = floor(abs($x) * $P + 0.5 + 1e-9) / $P;
                return self::chk($x < 0 ? -$r : $r, $p);
            case 'kurus':
                // Kuruşa yuvarlama: App\Core\Num::round2 ile BİREBİR (araçların kodundaki kuruş kuralı)
                return self::chk(\App\Core\Num::round2($num(0)), $p);
            case 'yuvarla_tam':
                // PHP 8.3 round(x, n) ile BİREBİR (15 anlamlı basamak ön yuvarlaması dahil); JS: formul.js phpRound
                $x = $num(0);
                return self::chk(round($x, $this->basamak($d, 1)), $p);
            case 'asagi':
                $x = $num(0);
                $P = self::ON[$this->basamak($d, 1)];
                return self::chk(floor($x * $P) / $P, $p);
            case 'yukari':
                $x = $num(0);
                $P = self::ON[$this->basamak($d, 1)];
                return self::chk(ceil($x * $P) / $P, $p);
            case 'mutlak':
                return self::chk(abs($num(0)), $p);
            case 'isaret':
                $x = $num(0);
                return $x > 0 ? 1.0 : ($x < 0 ? -1.0 : 0.0);
            case 'kok':
                $x = $num(0);
                if ($x < 0) {
                    throw self::hata($p, 'Negatif sayının karekökü alınamaz.');
                }
                return self::chk(sqrt($x), $p);
            case 'dilim':
            case 'dilim_marjinal':
                $m = $num(0);
                $t = self::tablo($this->deger($a[1]), $a[1]['p']);
                return $this->dilim($m, $t, $f === 'dilim_marjinal', $a[1]['p']);
            case 'tablo_bul':
            case 'tablo_tarih':
                $x = $this->deger($a[0]);
                $t = self::tablo($this->deger($a[1]), $a[1]['p']);
                $s = 2;
                if (isset($a[2])) {
                    $sv = self::sayi($this->deger($a[2]), $a[2]['p']);
                    if ($sv !== floor($sv) || $sv < 1 || $sv > 10) {
                        throw self::hata($a[2]['p'], 'Sütun numarası 1 ile 10 arasında bir tam sayı olmalıdır.');
                    }
                    $s = (int) $sv;
                }
                $bulunan = null;
                if ($f === 'tablo_bul') {
                    $x = self::sayi($x, $a[0]['p']);
                    foreach ($t as $r) {
                        $this->islem++;
                        if (is_string($r[0])) {
                            throw self::hata($a[1]['p'], 'Tablonun ilk sütunu sayı (ya da son satırda boş) olmalıdır.');
                        }
                        if ($r[0] === null || $x <= $r[0]) {
                            $bulunan = $r;
                            break;
                        }
                    }
                } else {
                    self::gunNo($x, $a[0]['p']);
                    foreach ($t as $r) {
                        $this->islem++;
                        if (!is_string($r[0])) {
                            throw self::hata($a[1]['p'], 'Tablonun ilk sütunu tarih (YYYY-AA-GG) olmalıdır.');
                        }
                        if (strcmp($r[0], $x) <= 0) {
                            $bulunan = $r;
                        }
                    }
                }
                if ($bulunan === null) {
                    throw self::hata($p, $f === 'tablo_bul' ? 'Tabloda değere uyan satır yok.' : 'Tabloda bu tarihte yürürlükte satır yok.');
                }
                if (!array_key_exists($s - 1, $bulunan) || $bulunan[$s - 1] === null) {
                    throw self::hata($p, 'Tabloda ' . $s . '. sütun yok.');
                }
                return $bulunan[$s - 1];
            case 'gun_farki':
                return (float) (self::gunNo($this->deger($a[1]), $a[1]['p']) - self::gunNo($this->deger($a[0]), $a[0]['p']));
            case 'yili':
            case 'ayi':
            case 'gunu':
                $t = $this->deger($a[0]);
                self::gunNo($t, $a[0]['p']);
                return (float) (int) substr($t, $f === 'yili' ? 0 : ($f === 'ayi' ? 5 : 8), $f === 'yili' ? 4 : 2);
            default:
                return $this->islev3($f, $d, $p, $a, $num, $tam);
        }
    }

    // ------------------------------------------------------------------ Dalga 3a ekleri (docs/panel/formul-dil-ekleri.md)

    /** Ayın gün sayısı. */
    private static function ayGun(int $y, int $m): int
    {
        $art = ($y % 4 === 0 && $y % 100 !== 0) || $y % 400 === 0;
        return [31, $art ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31][$m - 1];
    }

    /** Gün numarası (yıl/ay/gün aralık denetimi yapılmadan; y ≥ 0). */
    private static function gunSayisi(int $y, int $mo, int $d): int
    {
        $y -= $mo <= 2 ? 1 : 0;
        $era = intdiv($y, 400);
        $yoe = $y - $era * 400;
        $doy = intdiv(153 * ($mo + ($mo > 2 ? -3 : 9)) + 2, 5) + $d - 1;
        $doe = $yoe * 365 + intdiv($yoe, 4) - intdiv($yoe, 100) + $doy;
        return $era * 146097 + $doe - 719468;
    }

    /** Gün numarasından YYYY-AA-GG; 1900–2200 dışı sınır dışı (sessiz yedek). */
    private static function tarihMetni(int $n, int $p): string
    {
        $z = $n + 719468;
        $era = intdiv($z, 146097);
        $doe = $z - $era * 146097;
        $yoe = intdiv($doe - intdiv($doe, 1460) + intdiv($doe, 36524) - intdiv($doe, 146096), 365);
        $y = $yoe + $era * 400;
        $doy = $doe - (365 * $yoe + intdiv($yoe, 4) - intdiv($yoe, 100));
        $mp = intdiv(5 * $doy + 2, 153);
        $d = $doy - intdiv(153 * $mp + 2, 5) + 1;
        $m = $mp < 10 ? $mp + 3 : $mp - 9;
        $y += $m <= 2 ? 1 : 0;
        if ($y < 1900 || $y > 2200) {
            throw new SinirHatasi('Konum ' . $p . ': Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
        }
        return sprintf('%04d-%02d-%02d', $y, $m, $d);
    }

    /** t + n takvim ayı; gün hedef ayın gün sayısına kırpılır (Ihbar::addMonths / Sgktecil::monthDate). */
    private static function ayEkle(string $t, int $n, int $p): string
    {
        $y = (int) substr($t, 0, 4);
        $m = (int) substr($t, 5, 2);
        $g = (int) substr($t, 8, 2);
        $tm = $y * 12 + $m - 1 + $n;
        $ny = intdiv($tm, 12);
        $nm = $tm - $ny * 12 + 1;
        if ($ny < 1900 || $ny > 2200) {
            throw new SinirHatasi('Konum ' . $p . ': Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
        }
        return sprintf('%04d-%02d-%02d', $ny, $nm, min($g, self::ayGun($ny, $nm)));
    }

    /** Satır listesi (kopyasız: plan satırları ad => değer, tablo satırları konumlu). */
    private static function satirlar(Plan|array $x): array
    {
        return $x instanceof Plan ? $x->satirlar : $x;
    }

    /** Satırdaki j. sütun (0'dan; planda sütun adıyla) — kopya üretmez. */
    private static function hucreAl(Plan|array $x, array $r, int $j): mixed
    {
        if ($x instanceof Plan) {
            return isset($x->sutunlar[$j]) ? $r[$x->sutunlar[$j]] : null;
        }
        return $r[$j] ?? null;
    }

    /** Plan ya da tablo bekler. */
    private static function tabloPlan(mixed $v, int $p): Plan|array
    {
        if (!is_array($v) && !$v instanceof Plan) {
            throw self::hata($p, 'Tablo ya da plan bekleniyordu, ' . self::tur($v) . ' geldi.');
        }
        return $v;
    }

    /** Plan bekler. */
    private static function plan(mixed $v, int $p): Plan
    {
        if (!$v instanceof Plan) {
            throw self::hata($p, 'Plan bekleniyordu, ' . self::tur($v) . ' geldi.');
        }
        return $v;
    }

    /** Sütun: planda ad (metin) ya da numara, tabloda numara (1–10) → 0'dan sıra. */
    private static function sutun(Plan|array $x, mixed $s, int $p): int
    {
        if ($x instanceof Plan && is_string($s)) {
            $i = array_search($s, $x->sutunlar, true);
            if ($i === false) {
                throw self::hata($p, "Planda '" . $s . "' sütunu yok.");
            }
            return $i;
        }
        $sv = self::sayi($s, $p);
        if ($sv !== floor($sv) || $sv < 1 || $sv > 10) {
            throw self::hata($p, 'Sütun numarası 1 ile 10 arasında bir tam sayı olmalıdır.');
        }
        return (int) $sv - 1;
    }

    /** Bir sütunun değerleri (satır sırasıyla). */
    private function sutunDegerleri(Plan|array $x, mixed $s, int $p): array
    {
        $j = self::sutun($x, $s, $p);
        $out = [];
        foreach (self::satirlar($x) as $r) {
            $this->islem++;
            $out[] = self::hucreAl($x, $r, $j);
        }
        return $out;
    }

    private function islev3(string $f, array $d, int $p, array $a, callable $num, callable $tam): mixed
    {
        if (isset(self::TARIH_ISLEV[$f])) {
            $this->islem += self::TARIH_MALIYET;
        }
        switch ($f) {
            case 'ay_ekle':
                $t = $this->deger($a[0]);
                self::gunNo($t, $a[0]['p']);
                return self::ayEkle($t, $tam(1, 12000.0, 'Ay sayısı'), $p);
            case 'ay_farki':
                $t1 = $this->deger($a[0]);
                $g1 = self::gunNo($t1, $a[0]['p']);
                $t2 = $this->deger($a[1]);
                $g2 = self::gunNo($t2, $a[1]['p']);
                unset($g1);
                $n = ((int) substr($t2, 0, 4) - (int) substr($t1, 0, 4)) * 12 + (int) substr($t2, 5, 2) - (int) substr($t1, 5, 2);
                while ($n > 0 && self::gunNo(self::ayEkle($t1, $n, $p), $p) > $g2) {
                    $this->islem++;
                    $n--;
                }
                return (float) max(0, $n);
            case 'gun_ekle':
                $t = $this->deger($a[0]);
                $g = self::gunNo($t, $a[0]['p']);
                return self::tarihMetni($g + $tam(1, 200000.0, 'Gün sayısı'), $p);
            case 'tarih':
                $y = $tam(0, 3000.0, 'Yıl');
                $m = $tam(1, 12000.0, 'Ay');
                $g = $tam(2, 200000.0, 'Gün');
                if ($y < 1800 || $y > 2300) { // aralık dışı yıl
                    throw new SinirHatasi('Konum ' . $p . ': Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
                }
                $tm = $y * 12 + $m - 1;
                $ny = intdiv($tm, 12);
                $nm = $tm - $ny * 12 + 1;
                if ($ny < 1700 || $ny > 2400) {
                    throw new SinirHatasi('Konum ' . $p . ': Geçersiz tarih (YYYY-AA-GG bekleniyordu).');
                }
                return self::tarihMetni(self::gunSayisi($ny, $nm, 1) + $g - 1, $p);
            case 'ay_sonu':
                $t = $this->deger($a[0]);
                self::gunNo($t, $a[0]['p']);
                $y = (int) substr($t, 0, 4);
                $m = (int) substr($t, 5, 2);
                return sprintf('%04d-%02d-%02d', $y, $m, self::ayGun($y, $m));
            case 'haftanin_gunu':
                $n = self::gunNo($this->deger($a[0]), $a[0]['p']);
                return (float) ((($n + 3) % 7 + 7) % 7 + 1);
            case 'us':
                $x = $num(0);
                $y = $num(1);
                $this->islem += self::US_MALIYET;
                if ($x == 0.0 && $y < 0) {
                    throw self::hata($p, 'Sıfıra bölme.');
                }
                if ($x < 0 && $y !== floor($y)) {
                    throw self::hata($p, 'Negatif sayının tam sayı olmayan kuvveti alınamaz.');
                }
                return self::chk(Us::us($x, $y), $p);
            case 'bos':
                return null;
            case 'bos_mu':
                return $this->deger($a[0]) === null;
            case 'tablo_bul_alt':
            case 'tablo_tam':
                $x = $this->deger($a[0]);
                $tv = self::tabloPlan($this->deger($a[1]), $a[1]['p']);
                $j = isset($a[2]) ? self::sutun($tv, $this->deger($a[2]), $a[2]['p']) : 1;
                if ($f === 'tablo_bul_alt') {
                    $x = self::sayi($x, $a[0]['p']);
                } elseif (!is_float($x) && !is_string($x)) {
                    throw self::hata($a[0]['p'], 'Sayı ya da metin bekleniyordu, ' . self::tur($x) . ' geldi.');
                }
                $bulunan = null;
                if ($f === 'tablo_tam') {
                    // Tam eşleşme: dizin (ilk kullanımda satır sayısı kadar işlem, sonra 1) — doğrusal taramayla aynı sonuç (ilk eşleşen satır)
                    $dz = $this->dizin($tv, $a[1]);
                    $this->islem++;
                    $i = $dz[self::anahtar($x)] ?? null;
                    $bulunan = $i === null ? null : self::satirlar($tv)[$i];
                }
                foreach ($f === 'tablo_tam' ? [] : self::satirlar($tv) as $r) {
                    $this->islem++;
                    $ilk = self::hucreAl($tv, $r, 0);
                    if ($f === 'tablo_bul_alt') {
                        if ($ilk !== null && !is_float($ilk)) {
                            throw self::hata($a[1]['p'], 'Tablonun ilk sütunu sayı (ya da son satırda boş) olmalıdır.');
                        }
                        if ($ilk === null || $x >= $ilk) {
                            $bulunan = $r;
                            break;
                        }
                    } elseif ($ilk === $x) {
                        $bulunan = $r;
                        break;
                    }
                }
                if ($bulunan === null) {
                    if ($f === 'tablo_tam' && isset($a[3])) {
                        return $this->deger($a[3]);
                    }
                    throw self::hata($p, 'Tabloda değere uyan satır yok.');
                }
                $v = self::hucreAl($tv, $bulunan, $j);
                if ($v === null) {
                    throw self::hata($p, 'Tabloda ' . ($j + 1) . '. sütun yok.');
                }
                return $v;
            case 'satir':
                if ($this->baglam === null) {
                    throw self::hata($p, "'satır()' yalnız plan satırında kullanılabilir.");
                }
                return (float) $this->baglam['no'];
            case 'onceki':
                if ($this->baglam === null) {
                    throw self::hata($p, "'önceki' yalnız plan satırında kullanılabilir.");
                }
                if ($this->baglam['onceki'] === null) {
                    return $this->deger($a[1]);
                }
                if (!array_key_exists($a[0]['v'], $this->baglam['onceki'])) {
                    throw self::hata($a[0]['p'], "Tanımsız ad '" . $a[0]['v'] . "'.");
                }
                return $this->baglam['onceki'][$a[0]['v']];
            case 'hucre':
                $tv = self::tabloPlan($this->deger($a[0]), $a[0]['p']);
                $i = $num(1);
                $j = self::sutun($tv, $this->deger($a[2]), $a[2]['p']);
                $rows = $tv instanceof Plan ? $tv->satirlar : $tv;
                if ($i !== floor($i) || $i < 1 || $i > count($rows)) {
                    throw self::hata($a[1]['p'], 'Satır numarası 1 ile ' . count($rows) . ' arasında bir tam sayı olmalıdır.');
                }
                if ($tv instanceof Plan) {
                    return $rows[(int) $i - 1][$tv->sutunlar[$j]];
                }
                if (!array_key_exists($j, $rows[(int) $i - 1])) {
                    throw self::hata($p, 'Tabloda ' . ($j + 1) . '. sütun yok.');
                }
                return $rows[(int) $i - 1][$j];
            case 'bugunku_deger':
                // Σ x_k / (1+m)^k, kredi maliyetOrani ile aynı sıra: d /= 1 + m; t += x · d
                $m = $num(0);
                $tv = self::tabloPlan($this->deger($a[1]), $a[1]['p']);
                $d = 1.0;
                $t = 0.0;
                foreach ($this->sutunDegerleri($tv, $this->deger($a[2]), $a[2]['p']) as $v) {
                    $d = $d / (1 + $m);
                    $t = $t + self::sayi($v, $p) * $d;
                }
                return self::chk($t, $p);
            case 'satir_sayisi':
                $tv = self::tabloPlan($this->deger($a[0]), $a[0]['p']);
                return (float) count($tv instanceof Plan ? $tv->satirlar : $tv);
            case 'topla':
                $tv = self::tabloPlan($this->deger($a[0]), $a[0]['p']);
                $t = 0.0;
                foreach ($this->sutunDegerleri($tv, $this->deger($a[1]), $a[1]['p']) as $v) {
                    $t += self::sayi($v, $p);
                }
                return self::chk($t, $p);
            case 'son':
                $tv = self::tabloPlan($this->deger($a[0]), $a[0]['p']);
                $j = self::sutun($tv, $this->deger($a[1]), $a[1]['p']);
                $rows = $tv instanceof Plan ? $tv->satirlar : $tv;
                if ($rows === []) {
                    if (isset($a[2])) {
                        return $this->deger($a[2]);
                    }
                    throw self::hata($p, 'Plan boş.');
                }
                return $tv instanceof Plan ? $rows[count($rows) - 1][$tv->sutunlar[$j]] : ($rows[count($rows) - 1][$j] ?? null);
            case 'en_buyuk_satir':
            case 'en_kucuk_satir':
            case 'ilk_satir':
                $tv = self::tabloPlan($this->deger($a[0]), $a[0]['p']);
                $en = 0;
                $ed = 0.0;
                foreach ($this->sutunDegerleri($tv, $this->deger($a[1]), $a[1]['p']) as $i => $v) {
                    if ($f === 'ilk_satir') {
                        if (self::mantik($v, $p)) {
                            return (float) ($i + 1);
                        }
                        continue;
                    }
                    $v = self::sayi($v, $p);
                    if ($en === 0 || ($f === 'en_buyuk_satir' ? $v > $ed : $v < $ed)) {
                        $en = $i + 1;
                        $ed = $v;
                    }
                }
                return (float) $en;
            case 'sirala':
                $pl = self::plan($this->deger($a[0]), $a[0]['p']);
                $j = self::sutun($pl, $this->deger($a[1]), $a[1]['p']);
                $azalan = isset($a[2]) ? self::mantik($this->deger($a[2]), $a[2]['p']) : false;
                $ad = $pl->sutunlar[$j];
                $tur = null;
                foreach ($pl->satirlar as $r) {
                    $this->islem++;
                    $tt = self::tur($r[$ad]);
                    if (($tt !== 'sayı' && $tt !== 'metin') || ($tur !== null && $tt !== $tur)) {
                        throw self::hata($p, 'Sıralama sütunu yalnız sayı ya da yalnız metin olmalıdır.');
                    }
                    $tur = $tt;
                }
                $rows = $pl->satirlar;
                $this->islem += self::siralamaMaliyeti(count($rows));
                $this->hucreSay(count($rows) * count($pl->sutunlar), $p);
                usort($rows, static function (array $x, array $y) use ($ad, $azalan): int {
                    [$u, $v] = $azalan ? [$y[$ad], $x[$ad]] : [$x[$ad], $y[$ad]];
                    $c = is_string($u) ? strcmp($u, $v) : ($u <=> $v);
                    return $c < 0 ? -1 : ($c > 0 ? 1 : 0);
                });
                return new Plan($pl->sutunlar, $rows);
            case 'grupla':
                $pl = self::plan($this->deger($a[0]), $a[0]['p']);
                $j = self::sutun($pl, $this->deger($a[1]), $a[1]['p']);
                $anahtar = $pl->sutunlar[$j];
                if (in_array('adet', $pl->sutunlar, true)) {
                    throw self::hata($p, "Gruplanan planda 'adet' sütunu olamaz.");
                }
                $kural = [];
                for ($i = 2, $n = count($a); $i < $n; $i++) {
                    $s = self::metin($this->deger($a[$i]), $a[$i]['p']);
                    $son = str_starts_with($s, 'son:');
                    $sa = $son ? substr($s, 4) : $s;
                    if (!in_array($sa, $pl->sutunlar, true) || $sa === $anahtar) {
                        throw self::hata($a[$i]['p'], "Planda '" . $sa . "' sütunu yok (ya da anahtar sütunu).");
                    }
                    $kural[$sa] = $son ? 'son' : 'topla';
                }
                $gruplar = [];
                $tur = null;
                foreach ($pl->satirlar as $r) {
                    $this->islem += 1 + count($kural);
                    $k = $r[$anahtar];
                    $k = $k === 0.0 ? 0.0 : $k; // −0 ile 0 aynı grup
                    $tt = self::tur($k);
                    if (($tt !== 'sayı' && $tt !== 'metin') || ($tur !== null && $tt !== $tur)) {
                        throw self::hata($p, 'Grup anahtarı yalnız sayı ya da yalnız metin olmalıdır.');
                    }
                    $tur = $tt;
                    $kk = is_string($k) ? 's' . $k : 'n' . json_encode($k);
                    if (!isset($gruplar[$kk])) {
                        $g = $r;
                        foreach ($kural as $c => $kr) {
                            if ($kr === 'topla') {
                                $g[$c] = 0.0;
                            }
                        }
                        $g['adet'] = 0.0;
                        $gruplar[$kk] = $g;
                    }
                    $gruplar[$kk]['adet'] += 1.0;
                    foreach ($kural as $c => $kr) {
                        $gruplar[$kk][$c] = $kr === 'son' ? $r[$c] : self::chk($gruplar[$kk][$c] + self::sayi($r[$c], $p), $p);
                    }
                }
                $rows = array_values($gruplar);
                $this->islem += self::siralamaMaliyeti(count($rows));
                usort($rows, static function (array $x, array $y) use ($anahtar): int {
                    $c = is_string($x[$anahtar]) ? strcmp($x[$anahtar], $y[$anahtar]) : ($x[$anahtar] <=> $y[$anahtar]);
                    return $c < 0 ? -1 : ($c > 0 ? 1 : 0);
                });
                $this->hucreSay(count($rows) * (count($pl->sutunlar) + 1), $p);
                return new Plan([...$pl->sutunlar, 'adet'], $rows);
            case 'ikili_ara':
                $lo = $num(0);
                $hi = $num(1);
                foreach ([[$lo, 0], [$hi, 1]] as [$v, $i]) {
                    if ($v !== floor($v) || abs($v) > self::IKILI_SINIR) {
                        throw self::hata($a[$i]['p'], 'Arama sınırları en çok 2^52 olan tam sayılar olmalıdır.');
                    }
                }
                $fn = $this->islevler[$a[2]['v']] ?? throw self::hata($a[2]['p'], "Bilinmeyen işlev '" . $a[2]['v'] . "'.");
                $ek = [];
                for ($i = 3, $n = count($a); $i < $n; $i++) {
                    $ek[] = $this->deger($a[$i]);
                }
                while ($lo < $hi) {
                    $mid = floor(($lo + $hi) / 2);
                    if (self::mantik($this->islevCagir($a[2]['v'], $fn, [$mid, ...$ek], $p), $a[2]['p'])) {
                        $hi = $mid;
                    } else {
                        $lo = $mid + 1;
                    }
                }
                return self::chk($lo, $p);
            case 'kok_bul':
                $lo = $num(0);
                $hi = $num(1);
                $n = $num(2);
                if ($n !== floor($n) || $n < 1 || $n > 200) {
                    throw self::hata($a[2]['p'], 'Adım sayısı 1 ile 200 arasında bir tam sayı olmalıdır.');
                }
                $fn = $this->islevler[$a[3]['v']] ?? throw self::hata($a[3]['p'], "Bilinmeyen işlev '" . $a[3]['v'] . "'.");
                $ek = [];
                for ($i = 4, $c = count($a); $i < $c; $i++) {
                    $ek[] = $this->deger($a[$i]);
                }
                for ($k = 0; $k < $n; $k++) {
                    $mid = ($lo + $hi) / 2;
                    if (self::mantik($this->islevCagir($a[3]['v'], $fn, [$mid, ...$ek], $p), $a[3]['p'])) {
                        $lo = $mid;
                    } else {
                        $hi = $mid;
                    }
                }
                return self::chk(($lo + $hi) / 2, $p);
        }
        throw self::hata($p, 'Geçersiz işlev.');
    }

    /** tablo_tam dizin anahtarı (sayı/metin; diğer türler dizine girmez). */
    private static function anahtar(mixed $v): ?string
    {
        if (is_float($v)) {
            return 'n' . json_encode($v == 0.0 ? 0.0 : $v);
        }
        return is_string($v) ? 's' . $v : null;
    }

    /**
     * Tablo/plan ilk sütun dizini (ilk eşleşen satır). Plan değişmez nesnedir (WeakMap); tablo yalnız sabit adla (tablo.x, param.x)
     * önbelleğe alınır, diğer tablolar her çağrıda yeniden dizinlenir (yine satır sayısı kadar işlem).
     * @return array<string, int>
     */
    private function dizin(Plan|array $tv, array $dugum): array
    {
        $ad = $dugum['k'] === 'v' && (str_starts_with($dugum['v'], 'tablo.') || str_starts_with($dugum['v'], 'param.')) ? $dugum['v'] : null;
        if ($tv instanceof Plan) {
            $this->dizinPlan ??= new \WeakMap();
            if (isset($this->dizinPlan[$tv])) {
                return $this->dizinPlan[$tv];
            }
        } elseif ($ad !== null && isset($this->dizinAd[$ad])) {
            return $this->dizinAd[$ad];
        }
        $dz = [];
        foreach (self::satirlar($tv) as $i => $r) {
            $this->islem++;
            $k = self::anahtar(self::hucreAl($tv, $r, 0));
            if ($k !== null && !isset($dz[$k])) {
                $dz[$k] = $i;
            }
        }
        if ($tv instanceof Plan) {
            $this->dizinPlan[$tv] = $dz;
        } elseif ($ad !== null) {
            $this->dizinAd[$ad] = $dz;
        }
        return $dz;
    }

    /** Sıralama maliyeti: n · ⌈log₂ n⌉ (en az n) — iki dilde aynı tam sayı hesabı. */
    private static function siralamaMaliyeti(int $n): int
    {
        $k = 0;
        for ($q = 1; $q < $n; $q *= 2) {
            $k++;
        }
        return $n * max(1, $k);
    }

    /** Üretilen hücreyi sayar (plan satırları, kayıt alanları, sıralama/gruplama kopyaları); sınırda hata. */
    private function hucreSay(int $n, int $p): void
    {
        $this->hucre += $n;
        if ($this->hucre > self::MAKS_HUCRE) {
            throw self::hata($p, 'Plan çok büyük (en çok ' . self::MAKS_HUCRE . ' hücre).');
        }
    }

    /** Hata iletisine bağlam ekler; sınır dışı (SinirHatasi) türü korunur. */
    public static function sar(Hata $e, string $on): Hata
    {
        return $e instanceof SinirHatasi ? new SinirHatasi($on . $e->getMessage()) : new Hata($on . $e->getMessage());
    }

    /**
     * Derlenmiş adımı çalıştırır: formül adımı → değer; plan adımı → Plan.
     * @param array{ad:string, ast?:array, plan?:array} $a
     */
    public function adim(array $a): mixed
    {
        return isset($a['plan']) ? $this->planCalistir($a['plan']) : $this->deger($a['ast']);
    }

    /** Plan adımı: satır sayısı kadar (en çok 10 000; 'dur' doğruysa erken) satır adımlarını çalıştırır. Satır = yeni kapsam çerçevesi. */
    private function planCalistir(array $pl): Plan
    {
        $n = $this->deger($pl['satir']);
        if (!is_float($n) || $n !== floor($n) || $n < 0 || $n > self::MAKS_PLAN_SATIR) {
            throw self::hata($pl['satir']['p'], 'Plan satır sayısı 0 ile ' . self::MAKS_PLAN_SATIR . ' arasında bir tam sayı olmalıdır.');
        }
        $eski = $this->baglam;
        $derinlik = count($this->yigin);
        $satirlar = [];
        $onceki = null;
        try {
            for ($k = 1; $k <= $n; $k++) {
                $this->baglam = ['no' => $k, 'onceki' => $onceki];
                $this->yigin[$derinlik] = [];
                foreach ($pl['adimlar'] as $s) {
                    $this->hucreSay(1, $s['ast']['p']);
                    try {
                        $v = $this->deger($s['ast']);
                    } catch (Hata $e) {
                        throw self::sar($e, 'Satır ' . $k . ", '" . $s['ad'] . "': ");
                    }
                    $this->yigin[$derinlik][$s['ad']] = $v;
                }
                $row = $this->yigin[$derinlik];
                $satirlar[] = $row;
                $onceki = $row;
                if ($pl['dur'] !== null) {
                    try {
                        $dur = self::mantik($this->deger($pl['dur']), $pl['dur']['p']);
                    } catch (Hata $e) {
                        throw self::sar($e, 'Satır ' . $k . ', dur: ');
                    }
                    if ($dur) {
                        break;
                    }
                }
            }
        } finally {
            array_splice($this->yigin, $derinlik);
            $this->baglam = $eski;
        }
        return new Plan(array_column($pl['adimlar'], 'ad'), $satirlar);
    }

    /**
     * Tanımdaki işlevi çağırır (yeni kapsam: girdiler + parametreler + işlevin adımları; dış adımlar görünmez).
     * @param array{parametreler:string[], adimlar:array, sonuc:?array} $fn
     */
    private function islevCagir(string $ad, array $fn, array $args, int $p): mixed
    {
        $disari = $this->degiskenler;
        $eskiYigin = $this->yigin;
        $eski = $this->baglam;
        $this->islem += 1 + count($args);
        $cerceve = [];
        foreach ($fn['parametreler'] as $i => $pa) {
            $cerceve[$pa] = $args[$i];
        }
        $this->degiskenler = $this->girdiDegerleri;
        $this->yigin = [$cerceve];
        $this->baglam = null;
        try {
            foreach ($fn['adimlar'] as $s) {
                try {
                    $v = $this->adim($s);
                } catch (Hata $e) {
                    throw self::sar($e, "İşlev '" . $ad . "', adım '" . $s['ad'] . "': ");
                }
                $this->yigin[0][$s['ad']] = $v;
            }
            if ($fn['sonuc'] === null) {
                $this->hucreSay(count($this->yigin[0]), $p);
                return new Kayit($this->yigin[0]);
            }
            try {
                return $this->deger($fn['sonuc']);
            } catch (Hata $e) {
                throw self::sar($e, "İşlev '" . $ad . "', sonuç: ");
            }
        } finally {
            $this->degiskenler = $disari;
            $this->yigin = $eskiYigin;
            $this->baglam = $eski;
        }
    }

    /**
     * Artan oranlı tarife (Tax::incomeTax ile aynı işlem sırası). Satır: [üst sınır | null, oran %].
     * Marjinal: matrahın düştüğü son dilimin oranı (Gelirvergisi\Calculator ile aynı kural).
     */
    private function dilim(float $m, array $t, bool $marjinal, int $tp): float
    {
        $vergi = 0.0;
        $onceki = 0.0;
        $marj = 0.0;
        foreach ($t as $r) {
            $this->islem++;
            $limit = $r[0];
            $oran = $r[1] ?? null;
            if (($limit !== null && !is_float($limit)) || !is_float($oran)) {
                throw self::hata($tp, 'Dilim tablosu satırları [üst sınır; oran] olmalıdır.');
            }
            if ($m <= 0) {
                continue;
            }
            $ust = $limit === null ? $m : min($m, $limit);
            if ($ust > $onceki) {
                $vergi += ($ust - $onceki) * $oran / 100;
                $marj = $oran;
            }
            if ($limit === null || $m <= $limit) {
                break;
            }
            $onceki = $limit;
        }
        return self::chk($marjinal ? $marj : $vergi, $tp);
    }
}
