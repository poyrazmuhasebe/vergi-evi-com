<?php
declare(strict_types=1);

namespace App\Tools\Emekliikramiye;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Num;
use App\Core\Tax;

/**
 * Memur (4/c) emekli ikramiyesi — 5434 md. 89, ek md. 82 (5510 geç. md. 4).
 *
 *   Bir yıllık tutar A = (gösterge + ek gösterge + kıdem göstergesi) × aylık katsayı + taban gösterge (1000) × taban katsayı
 *                        + (en yüksek devlet memuru göstergesi 1500 + ek göstergesi 8000) × aylık katsayı × ek md. 70/b oranı
 *   Kıdem göstergesi  = min(kıdem yılı, 25) × 20
 *   İkramiye          = kuruş(A) × (tam hizmet yılı − daha önce ikramiye alınan yıl); küsurat ay/gün girmez, 30 yıl sınırı yok
 *                       (AYM 25.12.2014 E.2013/111 K.2014/195, RG 07.01.2015).
 * Katsayılar emeklilik tarihinin yarıyılına göre `emekliikramiye_katsayilar` tablosundan seçilir; tablonun son döneminden 6 ay
 * sonrası "henüz yayımlanmadı" hatası verir (tahmin üretilmez). Ek md. 70/b oranı `emekliikramiye_ek70_oranlari` eşik tablosundan.
 *
 * Formül sistemi: yayında bir sürüm varsa doğrulama ve tüm sayılar onunla (ilk tanım formul.json); yoksa / bozuksa aşağıdaki kod
 * (yedek) çalışır. JS karşılığı: assets/js/tools/emekliikramiye.js (yalnız formül; formül yoksa form sunucuda hesaplanır).
 */
final class Calculator
{
    /** 657 md. 43 I sayılı cetvel: derece => [kademe 1…9 göstergesi] (formul.json tablo.gosterge ile aynı). */
    public const CETVEL = [
        1 => [1320, 1380, 1440, 1500],
        2 => [1155, 1210, 1265, 1320, 1380, 1440],
        3 => [1020, 1065, 1110, 1155, 1210, 1265, 1320, 1380],
        4 => [915, 950, 985, 1020, 1065, 1110, 1155, 1210, 1265],
        5 => [835, 865, 895, 915, 950, 985, 1020, 1065, 1110],
        6 => [760, 785, 810, 835, 865, 895, 915, 950, 985],
        7 => [705, 720, 740, 760, 785, 810, 835, 865, 895],
        8 => [660, 675, 690, 705, 720, 740, 760, 785, 810],
        9 => [620, 630, 645, 660, 675, 690, 705, 720, 740],
        10 => [590, 600, 610, 620, 630, 645, 660, 675, 690],
        11 => [560, 570, 580, 590, 600, 610, 620, 630, 645],
        12 => [545, 550, 555, 560, 570, 580, 590, 600, 610],
        13 => [530, 535, 540, 545, 550, 555, 560, 570, 580],
        14 => [515, 520, 525, 530, 535, 540, 545, 550, 555],
        15 => [500, 505, 510, 515, 520, 525, 530, 535, 540],
    ];

    public const VARSAYILAN_KATSAYILAR = '[["2026-01-01",1.387871,22.722793],["2026-07-01",1.575512,25.794915]]';
    public const VARSAYILAN_EK70 = '[[8400,255],[7800,215],[7000,195],[5400,165],[3600,145],[2800,85],[0,55]]';

    /** Formül sayısal çıktıları (donemBaslangic metindir). */
    private const CIKTILAR = ['aylikKatsayi', 'tabanKatsayi', 'gosterge', 'kidemGosterge', 'ek70Orani', 'unsurGosterge', 'unsurEk', 'unsurKidem',
        'unsurTaban', 'unsurEk70', 'yillikHam', 'yillik', 'yilSayisi', 'ikramiye'];

    /** Form alanları (sorgu adları). */
    public const ALANLAR = ['tarih', 'derece', 'kademe', 'ek', 'yil', 'ay', 'onceki', 'kidem'];

    /**
     * Form/paylaşım sorgusu → girdi, sonuç, hata.
     * @param array<string, mixed> $q
     * @return array{in: array<string, string>, sonuc: ?array, hata: ?string, hataAlan: string[], dolu: bool}
     */
    public static function sorgu(array $q, string $bugun): array
    {
        $s = static fn (string $k, string $d = ''): string => is_string($q[$k] ?? null) ? mb_substr(trim($q[$k]), 0, 40) : $d;
        $in = ['tarih' => $s('tarih'), 'derece' => $s('derece'), 'kademe' => $s('kademe'), 'ek' => $s('ek'), 'yil' => $s('yil'), 'ay' => $s('ay'),
            'onceki' => $s('onceki'), 'kidem' => $s('kidem')];
        if ($in['yil'] === '') {
            // Boş form: görünür varsayılanlar. Hesap istendiğinde boş tarih/derece/kademe varsayılana dönmez, hata verir (JS ile aynı).
            $in['tarih'] = $in['tarih'] !== '' ? $in['tarih'] : $bugun;
            $in['derece'] = $in['derece'] !== '' ? $in['derece'] : '1';
            $in['kademe'] = $in['kademe'] !== '' ? $in['kademe'] : '4';
            return ['in' => $in, 'sonuc' => null, 'hata' => null, 'hataAlan' => [], 'dolu' => false];
        }
        try {
            $n = [];
            foreach (['derece', 'kademe', 'ek', 'yil', 'ay', 'onceki', 'kidem'] as $k) {
                $n[$k] = Num::parse($in[$k]);
            }
            $bozuk = array_keys(array_filter($n, static fn (?float $x): bool => $x !== null && is_nan($x)));
            if ($bozuk) {
                throw new DogrulamaHatasi('Sayıları yalnızca rakamla girin (ondalık için virgül).', implode(',', $bozuk));
            }
            if (!self::tarihGecerli($in['tarih'])) {
                throw new DogrulamaHatasi('Emeklilik tarihini seçin.', 'tarih');
            }
            $sonuc = self::hesapla(['tarih' => $in['tarih'], 'derece' => $n['derece'] ?? 0.0, 'kademe' => $n['kademe'] ?? 0.0,
                'ek' => $n['ek'] ?? 0.0, 'yil' => (float) $n['yil'], 'ay' => $n['ay'] ?? 0.0, 'onceki' => $n['onceki'] ?? 0.0, 'kidem' => $n['kidem']]);
            return ['in' => $in, 'sonuc' => $sonuc, 'hata' => null, 'hataAlan' => [], 'dolu' => true];
        } catch (\InvalidArgumentException $e) {
            $alan = $e instanceof DogrulamaHatasi && $e->alan !== null ? explode(',', $e->alan) : ['yil'];
            return ['in' => $in, 'sonuc' => null, 'hata' => self::hataMetni($e->getMessage()), 'hataAlan' => $alan, 'dolu' => true];
        }
    }

    /** Formülün ve koddaki yedeğin "katsayı yayımlanmadı" mesajının başı (ikisinde aynı). */
    public const YAYIMLANMADI = 'Bu tarih için memur maaş katsayıları henüz yayımlanmadı';

    /**
     * Katsayısı yayımlanmamış tarih için yol gösteren ek cümle: kayıtlı son katsayıların geçerli olduğu son gün. Mesajın kendisi
     * formülde durur; ek cümle hem sunucuda (hataMetni) hem tarayıcıda (data-katsayi-ipucu) aynı metinle eklenir.
     */
    public static function katsayiIpucu(): string
    {
        $kt = self::katsayilar();
        $son = new \DateTimeImmutable($kt[count($kt) - 1][0]);
        $gecerli = \App\Tools\Ihbar\Calculator::addMonths($son, 6)->modify('-1 day')->format('d.m.Y');
        return 'Kayıtlı son katsayılar (' . $son->format('d.m.Y') . ' itibarıyla) ' . $gecerli . ' tarihine kadar geçerlidir; emeklilik tarihi olarak '
            . $gecerli . ' ya da daha önceki bir günü seçerseniz bu katsayılarla hesaplanır.';
    }

    /** Hata mesajı; katsayısı yayımlanmamış tarihte katsayiIpucu eklenir. */
    public static function hataMetni(string $mesaj): string
    {
        return str_starts_with($mesaj, self::YAYIMLANMADI) ? rtrim($mesaj) . ' ' . self::katsayiIpucu() : $mesaj;
    }

    public static function tarihGecerli(string $s): bool
    {
        return (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])
            && (int) $m[1] >= 1900 && (int) $m[1] <= 2200;
    }

    /** Katsayı tarihçesi [[başlangıç, aylık, taban], …] (artan); bozuksa varsayılan. */
    public static function katsayilar(): array
    {
        $t = json_decode(Tax::get('emekliikramiye_katsayilar', self::VARSAYILAN_KATSAYILAR), true);
        $ok = is_array($t) && $t !== [] && array_reduce($t, static fn (bool $c, $r): bool => $c && is_array($r) && count($r) >= 3
            && is_string($r[0]) && self::tarihGecerli($r[0]) && is_numeric($r[1]) && is_numeric($r[2]), true);
        $t = $ok ? $t : json_decode(self::VARSAYILAN_KATSAYILAR, true);
        return array_map(static fn (array $r): array => [$r[0], (float) $r[1], (float) $r[2]], array_values($t));
    }

    /** Ek md. 70/b eşik tablosu [[en az ek gösterge, oran %], …] (azalan). */
    public static function ek70Oranlari(): array
    {
        $t = json_decode(Tax::get('emekliikramiye_ek70_oranlari', self::VARSAYILAN_EK70), true);
        $ok = is_array($t) && $t !== [] && array_reduce($t, static fn (bool $c, $r): bool => $c && is_array($r) && count($r) >= 2 && is_numeric($r[0]) && is_numeric($r[1]), true);
        $t = $ok ? $t : json_decode(self::VARSAYILAN_EK70, true);
        return array_map(static fn (array $r): array => [(float) $r[0], (float) $r[1]], array_values($t));
    }

    private static function p(string $k, string $d): float
    {
        return (float) str_replace(',', '.', Tax::get($k, $d));
    }

    /** Sayısal girdi formüle: sonlu değilse aralık dışı −1 (koddaki denetimle aynı hata). */
    private static function sn(float $x): float
    {
        return is_finite($x) ? $x : -1.0;
    }

    /**
     * @param array{tarih: string, derece: float, kademe: float, ek: float, yil: float, ay: float, onceki: float, kidem: ?float} $g
     * @throws \InvalidArgumentException (DogrulamaHatasi: alan adıyla)
     */
    public static function hesapla(array $g): array
    {
        $f = Arac::calistir('emekliikramiye', [
            'tarih' => $g['tarih'], 'derece' => self::sn($g['derece']), 'kademe' => self::sn($g['kademe']), 'ek_gosterge' => self::sn($g['ek']),
            'hizmet_yil' => self::sn($g['yil']), 'hizmet_ay' => self::sn($g['ay']), 'onceki_yil' => self::sn($g['onceki']),
            'kidem_yil_var' => $g['kidem'] === null ? 0.0 : 1.0, 'kidem_yil' => $g['kidem'] === null ? 0.0 : self::sn($g['kidem']),
        ]);
        if ($f !== null && is_string($f['donemBaslangic'] ?? null)
            && array_reduce(self::CIKTILAR, static fn (bool $c, string $k): bool => $c && is_float($f[$k] ?? null), true)) {
            $r = ['donemBaslangic' => $f['donemBaslangic']];
            foreach (self::CIKTILAR as $k) {
                $r[$k] = $f[$k];
            }
            return $r;
        }
        return self::kod($g);
    }

    /** Koddaki (yedek) hesap — formul.json ile aynı sıra, aynı mesaj. */
    private static function kod(array $g): array
    {
        $int = static fn (float $x, float $a, float $b): bool => $x >= $a && $x <= $b && floor($x) === $x;
        [$derece, $kademe, $ek, $yil, $ay, $onceki] = [$g['derece'], $g['kademe'], $g['ek'], $g['yil'], $g['ay'], $g['onceki']];
        if (!$int($derece, 1, 15)) {
            throw new DogrulamaHatasi('Dereceyi seçin (1–15).', 'derece');
        }
        if (!$int($kademe, 1, 9)) {
            throw new DogrulamaHatasi('Kademeyi seçin (1–9).', 'kademe');
        }
        $gosterge = self::CETVEL[(int) $derece][(int) $kademe - 1] ?? null;
        if ($gosterge === null) {
            throw new DogrulamaHatasi('Seçilen derecede bu kademe yok (657 sayılı Kanun md. 43, I sayılı cetvel).', 'kademe');
        }
        if (!($ek >= 0 && $ek <= 10000)) {
            throw new DogrulamaHatasi('Ek göstergeyi 0 ile 10.000 arasında girin (ek göstergesiz kadroda 0).', 'ek');
        }
        if (!$int($yil, 0, 50)) {
            throw new DogrulamaHatasi('Hizmet süresinin tam yılını 0 ile 50 arasında tam sayı olarak girin.', 'yil');
        }
        if (!$int($ay, 0, 11)) {
            throw new DogrulamaHatasi('Artan ayı 0 ile 11 arasında tam sayı olarak girin.', 'ay');
        }
        if (!($onceki >= 0 && $onceki <= $yil && floor($onceki) === $onceki)) {
            throw new DogrulamaHatasi('Daha önce ikramiye alınan yıl 0 ile hizmet yılı arasında tam sayı olmalıdır.', 'onceki');
        }
        if ($g['kidem'] !== null && !$int($g['kidem'], 0, 60)) {
            throw new DogrulamaHatasi('Kıdem aylığına esas yılı 0 ile 60 arasında tam sayı olarak girin.', 'kidem');
        }
        $kt = self::katsayilar();
        if ($g['tarih'] < $kt[0][0]) {
            throw new DogrulamaHatasi('Emeklilik tarihi kayıtlı ilk katsayı döneminden önce; bu tarih için katsayı kaydı yok.', 'tarih');
        }
        $son = $kt[count($kt) - 1][0];
        $bitis = \App\Tools\Ihbar\Calculator::addMonths(new \DateTimeImmutable($son), 6)->format('Y-m-d');
        if (!($g['tarih'] < $bitis)) {
            throw new DogrulamaHatasi('Bu tarih için memur maaş katsayıları henüz yayımlanmadı; kayıtlı son katsayı dönemi sona eriyor.', 'tarih');
        }
        if (!($yil - $onceki >= 1)) {
            throw new DogrulamaHatasi('Emekli ikramiyesi her tam fiili hizmet yılı için ödenir; 1 yıldan az hizmet için ikramiye hesaplanmaz.', 'yil');
        }
        $satir = $kt[0];
        foreach ($kt as $r) {
            if ($r[0] <= $g['tarih']) {
                $satir = $r;
            }
        }
        [$bas, $ak, $tk] = $satir;
        $kidemYili = $g['kidem'] ?? $yil;
        $kg = min($kidemYili, self::p('emekliikramiye_kidem_azami_yil', '25')) * self::p('emekliikramiye_kidem_gosterge', '20');
        $oran = 0.0;
        foreach (self::ek70Oranlari() as [$esik, $o]) {
            if ($ek >= $esik) {
                $oran = $o;
                break;
            }
        }
        $gosterge = (float) $gosterge;
        $u1 = $gosterge * $ak;
        $u2 = $ek * $ak;
        $u3 = $kg * $ak;
        $u4 = self::p('emekliikramiye_taban_gosterge', '1000') * $tk;
        $u5 = (self::p('emekliikramiye_eym_gosterge', '1500') + self::p('emekliikramiye_eym_ek_gosterge', '8000')) * $ak * $oran / 100;
        $ham = $u1 + $u2 + $u3 + $u4 + $u5;
        $yillik = Num::round2($ham);
        $n = $yil - $onceki;
        return ['donemBaslangic' => $bas, 'aylikKatsayi' => $ak, 'tabanKatsayi' => $tk, 'gosterge' => $gosterge, 'kidemGosterge' => $kg,
            'ek70Orani' => $oran, 'unsurGosterge' => $u1, 'unsurEk' => $u2, 'unsurKidem' => $u3, 'unsurTaban' => $u4, 'unsurEk70' => $u5,
            'yillikHam' => $ham, 'yillik' => $yillik, 'yilSayisi' => $n, 'ikramiye' => Num::round2($yillik * $n)];
    }
}
