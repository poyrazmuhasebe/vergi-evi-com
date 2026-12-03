<?php
declare(strict_types=1);

namespace App\Tools\Kidem;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Ihbar\Calculator as Ihbar;

/**
 * 1475 sayılı İş Kanunu md. 14 kapsamında kıdem tazminatı hesabı.
 *
 * - Hizmet süresi giriş ve çıkış günü dahil yıl/ay/gün olarak bulunur (Ihbar\Calculator::sure).
 * - Esas ücret = min(giydirilmiş aylık brüt ücret, çıkış tarihindeki kıdem tavanı).
 * - Kıdem tazminatı = esas ücret × (yıl + ay / 12 + gün / 365). Gelir vergisinden istisnadır (GVK 25/7),
 *   yalnızca damga vergisi (binde 7,59) kesilir.
 * - Hak kazanma: en az 1 yıl hizmet ve kıdem hakkı doğuran bir çıkış nedeni.
 * - İsteğe bağlı: ihbar tazminatı (yalnızca işverenin bildirimsiz feshinde; giydirilmiş ücretle, 4857/17)
 *   ve kullanılmamış yıllık izin ücreti (çıplak brüt ücretle, 4857/59; SGK işçi + işsizlik payı kesilir).
 *   İzin ücretinin SGK matrahı, 5510 md. 82'ye göre çıkış ayının prim günü × günlük üst sınır (asgari ücret × tavan katsayısı / 30)
 *   tutarından o ayın diğer prime esas kazancı düşülerek kalan tutarla sınırlanır. Prim günü girilmezse çıkış tarihinden bulunur
 *   (primGunu: ayın günü, en çok 30; ay sonunda 30; giriş aynı aydaysa giriş gününden itibaren).
 *   Bu iki kalem kümülatif GV matrahına sırayla eklenerek ücret tarifesinden vergilendirilir.
 * Tutarlar kuruşa yuvarlanır. Aynı formül görünüm betiğinde birebir tekrarlanır (app/tools/kidem/views/index.php).
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa doğrulamalar ve tutarlar onunla hesaplanır
 * (ilk hâli app/tools/kidem/formul.json); hizmet süresi (takvim ayı sayımı) ve çıkış tarihindeki kıdem tavanı burada bulunup
 * girdi olarak verilir. Yayında sürüm yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /** neden => [etiket, kıdem hakkı, ihbar hakkı] */
    public const NEDENLER = [
        'isveren' => ['İşveren bildirim süresi vermeden feshetti (md. 17)', true, true],
        'isveren_bildirimli' => ['İşveren bildirim süresini çalıştırarak kullandırıp feshetti', true, false],
        'isveren_25' => ['İşveren 25/I, 25/III veya 25/IV ile derhal feshetti (sağlık, zorlayıcı neden, gözaltı)', true, false],
        'isci_hakli' => ['İşçi haklı nedenle feshetti (md. 24)', true, false],
        'emeklilik' => ['Emeklilik veya emeklilik için prim/süre şartını doldurma', true, false],
        'askerlik' => ['Muvazzaf askerlik', true, false],
        'evlilik' => ['Kadın işçi, evlilikten itibaren 1 yıl içinde', true, false],
        'olum' => ['İşçinin ölümü', true, false],
        'istifa' => ['İstifa (haklı neden olmadan)', false, false],
        'isveren_hakli' => ['İşveren 25/II (ahlak ve iyi niyet) ile feshetti', false, false],
    ];

    /**
     * Kayıtlı kıdem tavanlarının başladığı ilk tarih (YYYY-AA-GG): Tax::severanceTable()'ın 1900 sonrası ilk satırı, en geç temel
     * yılın 1 Ocak'ı. Bu tarihten önceki günler için tavan kaydı yoktur (Tax temel yıl tavanını döndürür); araçlar uyarır.
     * İstemci karşılığı: kidem.js / kidemkarsilik.js ilkTavanKaydi() (Calc.params._kidemTavan).
     */
    public static function ilkTavanKaydi(): string
    {
        $t = Tax::severanceTable();
        $temel = sprintf('%04d-01-01', Tax::baseYear());
        return isset($t[1]) ? min($t[1][0], $temel) : $temel;
    }

    /** Sınırlama uyarısı (kıdem ve yıllık izin görünümleri; istemci karşılığı kidem.js / yillikizin.js aynı metni üretir). */
    public static function sgkSinirMesaji(array $iz): string
    {
        return 'İzin ücretinin SGK matrahı çıkış ayının prim günü sınırıyla (' . (int) $iz['sgkGun'] . " gün × günlük üst sınır = " . tl($iz['sgkSinir'])
            . "\u{00a0}TL; ayın diğer SGK matrahı düşülür) sınırlandı; SGK kesintisi " . tl($iz['sgkMatrah']) . "\u{00a0}TL üzerinden hesaplandı.";
    }

    /**
     * Çıkış ayının varsayılan prim günü (kısmi ayda takvim günü, en çok 30; ay sonunda çıkışta 30). Giriş aynı aydaysa giriş
     * gününden itibaren sayılır (istencikis aracındaki çalışılan gün kuralıyla aynı). İstemci karşılığı: kidem.js primGunu().
     */
    public static function primGunu(\DateTimeInterface $giris, \DateTimeInterface $cikis): int
    {
        $j = (int) $cikis->format('j');
        $ayniAy = $cikis->format('Y-m-d') >= $giris->format('Y-m-d') && $giris->format('Y-m') === $cikis->format('Y-m');
        if ($j === (int) $cikis->format('t') && (!$ayniAy || $giris->format('j') === '1')) {
            return 30;
        }
        return min(30, $j - ($ayniAy ? (int) $giris->format('j') - 1 : 0));
    }

    /**
     * @param array{giris: \DateTimeImmutable, cikis: \DateTimeImmutable, brut: float, ekler?: float, neden?: string,
     *              ek?: bool, izin?: float, kum?: float, tavan?: ?float, sgkAy?: float, sgkGun?: ?float} $in
     * @throws \InvalidArgumentException
     */
    public static function hesapla(array $in): array
    {
        $brut = (float) $in['brut'];
        $ekler = (float) ($in['ekler'] ?? 0);
        $neden = (string) ($in['neden'] ?? 'isveren');
        $izin = (float) ($in['izin'] ?? 0);
        $kum = (float) ($in['kum'] ?? 0);
        $tavanElle = $in['tavan'] ?? null;
        $sgkAy = (float) ($in['sgkAy'] ?? 0);
        $sgkGun = isset($in['sgkGun']) ? (float) $in['sgkGun'] : (float) self::primGunu($in['giris'], $in['cikis']);
        $f = self::formul($in, $brut, $ekler, $neden, $izin, $kum, $tavanElle === null ? null : (float) $tavanElle, $sgkAy, $sgkGun);
        if ($f !== null) {
            return $f;
        }
        if (!($brut > 0) || $brut > 1e9) {
            throw new \InvalidArgumentException('Aylık brüt ücreti girin (0\'dan büyük olmalı).');
        }
        if ($ekler < 0 || $ekler > 1e9) {
            throw new \InvalidArgumentException('Düzenli ek ödemeler 0 veya pozitif olmalıdır.');
        }
        if (!isset(self::NEDENLER[$neden])) {
            throw new \InvalidArgumentException('Geçerli bir çıkış nedeni seçin.');
        }
        if ($izin < 0 || $izin > 365) {
            throw new \InvalidArgumentException('Kullanılmamış izin günü 0 ile 365 arasında olmalıdır.');
        }
        if ($kum < 0 || $kum > 1e11) {
            throw new \InvalidArgumentException('Kümülatif gelir vergisi matrahı 0 veya pozitif olmalıdır.');
        }
        if ($tavanElle !== null && (!($tavanElle > 0) || $tavanElle > 1e9)) {
            throw new \InvalidArgumentException('Kıdem tavanı 0\'dan büyük olmalıdır.');
        }
        if ($sgkAy < 0 || $sgkAy > 1e9) {
            throw new \InvalidArgumentException('Çıkış ayının SGK matrahı 0 veya pozitif olmalıdır.');
        }
        if (!($sgkGun >= 0 && $sgkGun <= 30) || floor($sgkGun) !== $sgkGun) {
            throw new \InvalidArgumentException('Çıkış ayının prim günü 0 ile 30 arasında tam sayı olmalıdır.');
        }

        $sure = Ihbar::sure($in['giris'], $in['cikis']);
        [, $kidemHak, $ihbarHak] = self::NEDENLER[$neden];
        $yilSarti = $sure['aylar'] >= 12;
        $hak = $kidemHak && $yilSarti;
        $giydirilmis = $brut + $ekler;
        $tavan = $tavanElle !== null ? (float) $tavanElle : Tax::severanceCeiling($in['cikis']);
        $esas = min($giydirilmis, $tavan);
        $carpan = $sure['yil'] + $sure['ay'] / 12 + $sure['gun'] / 365;
        $kidemBrut = $hak ? Num::round2($esas * $carpan) : 0.0;
        $kidemDamga = Num::round2(Tax::stampOnWage($kidemBrut));

        $r = [
            'sure' => $sure,
            'hak' => $hak,
            'yilSarti' => $yilSarti,
            'nedenHak' => $kidemHak,
            'giydirilmis' => Num::round2($giydirilmis),
            'tavan' => $tavan,
            'tavanUygulandi' => $giydirilmis > $tavan,
            'esas' => Num::round2($esas),
            'carpan' => $carpan,
            'kidemBrut' => $kidemBrut,
            'kidemDamga' => $kidemDamga,
            'kidemNet' => Num::round2($kidemBrut - $kidemDamga),
            'ek' => !empty($in['ek']),
            'ihbarHak' => $ihbarHak,
            'ihbar' => null,
            'izin' => null,
        ];
        $r['toplamBrut'] = $kidemBrut;
        $r['toplamNet'] = $r['kidemNet'];
        if (!$r['ek']) {
            return $r;
        }

        // İhbar tazminatı: ücret niteliğinde, SGK primi yok, GV + damga.
        $ihbarHafta = Ihbar::hafta($sure);
        $ihbarBrut = $ihbarHak ? Num::round2($giydirilmis / 30 * $ihbarHafta * 7) : 0.0;
        $iv = Ihbar::vergi($ihbarBrut, $ihbarBrut, $kum);
        $r['ihbar'] = [
            'hafta' => $ihbarHafta,
            'brut' => $ihbarBrut,
            'gv' => $iv['gv'],
            'damga' => $iv['damga'],
            'net' => Num::round2($ihbarBrut - $iv['gv'] - $iv['damga']),
        ];

        // Kullanılmamış izin ücreti: çıplak ücret / 30 × gün; SGK işçi + işsizlik payı düşülerek GV matrahı bulunur.
        // SGK matrahı (5510 md. 82, günlük esas): prim günü × günlük üst sınır, o ayın diğer prime esas kazancı düşülerek kalan kısımla sınırlı.
        $izinBrut = Num::round2($brut / 30 * $izin);
        $sgkTavan = Tax::sgkCeiling();
        $sgkSinir = Num::round2($sgkTavan / 30 * $sgkGun);
        $izinSgkMatrah = Num::round2(min($izinBrut, max(0.0, $sgkSinir - $sgkAy)));
        $sgkOran = Tax::float('sgk_isci_orani') + Tax::float('issizlik_isci_orani');
        $izinSgk = Num::round2($izinSgkMatrah * $sgkOran / 100);
        $izinMatrah = Num::round2($izinBrut - $izinSgk);
        $zv = Ihbar::vergi($izinBrut, $izinMatrah, $kum + $ihbarBrut);
        $r['izin'] = [
            'gun' => $izin,
            'brut' => $izinBrut,
            'sgkTavan' => Num::round2($sgkTavan),
            'sgkGun' => $sgkGun,
            'sgkSinir' => $sgkSinir,
            'sgkMatrah' => $izinSgkMatrah,
            'sgkTavanUygulandi' => $izinSgkMatrah < $izinBrut,
            'sgk' => $izinSgk,
            'matrah' => $izinMatrah,
            'gv' => $zv['gv'],
            'damga' => $zv['damga'],
            'net' => Num::round2($izinBrut - $izinSgk - $zv['gv'] - $zv['damga']),
        ];
        $r['toplamBrut'] = Num::round2($kidemBrut + $ihbarBrut + $izinBrut);
        $r['toplamNet'] = Num::round2($r['kidemNet'] + $r['ihbar']['net'] + $r['izin']['net']);
        return $r;
    }

    private const FORMUL_CIKTILARI = ['hak', 'yilSarti', 'nedenHak', 'giydirilmis', 'tavan', 'tavanUygulandi', 'esas', 'carpan', 'kidemBrut',
        'kidemDamga', 'kidemNet', 'ihbarHak', 'ihbarHafta', 'ihbarBrut', 'ihbarGv', 'ihbarDamga', 'ihbarNet', 'izinBrut', 'sgkTavan',
        'sgkGun', 'sgkSinir', 'izinSgkMatrah', 'izinSgkTavanUygulandi', 'izinSgk', 'izinMatrah', 'izinGv', 'izinDamga', 'izinNet', 'toplamBrut', 'toplamNet'];

    /**
     * Yayındaki formülle hesap (yoksa null). Hizmet süresi çıkış ≥ giriş ise Ihbar::sure() ile bulunur; değilse formülün
     * tarih doğrulaması hatayı verir (koddaki sırayla). Dönüş dizisi koddaki hesabınkiyle aynı biçimdedir.
     */
    private static function formul(array $in, float $brut, float $ekler, string $neden, float $izin, float $kum, ?float $tavanElle, float $sgkAy, float $sgkGun): ?array
    {
        $g = $in['giris']->setTime(0, 0);
        $c = $in['cikis']->setTime(0, 0);
        $sure = $c >= $g ? Ihbar::sure($g, $c) : null;
        // Sonsuz / aşırı büyük tutarlar formüle aralık dışı bir değer (−1e6) olarak verilir: koddaki denetimle aynı hata ve sıra.
        // NaN olduğu gibi kalır (formül girdiyi reddeder → yedek hesap; kod NaN'ı bazı denetimlerde geçirir).
        $sn = static fn (float $x): float => is_nan($x) || (is_finite($x) && abs($x) <= 1e15) ? $x : -1e6;
        // Ücret (ve elle tavan) denetimi NaN'ı da reddeder: bunlarda NaN da aralık dışı değere çevrilir.
        $snK = static fn (float $x): float => is_finite($x) && abs($x) <= 1e15 ? $x : -1e6;
        $f = Arac::sayilar('kidem', [
            'giris' => $g->format('Y-m-d'), 'cikis' => $c->format('Y-m-d'), 'hizmet_ay' => (float) ($sure['aylar'] ?? 0), 'kalan_gun' => (float) ($sure['gun'] ?? 0),
            'brut_ucret' => $snK($brut), 'ekler' => $sn($ekler), 'neden' => $neden, 'ek_kalemler' => empty($in['ek']) ? 0.0 : 1.0, 'izin_gun' => $sn($izin),
            'kumulatif_matrah' => $sn($kum), 'tavan_elle_var' => $tavanElle === null ? 0.0 : 1.0, 'tavan_elle' => $tavanElle === null ? 0.0 : $snK($tavanElle),
            'cikis_tavani' => $tavanElle === null ? Tax::severanceCeiling($in['cikis']) : 0.0, 'sgk_ay_matrahi' => $sn($sgkAy),
            'sgk_gun' => $snK($sgkGun),
        ], self::FORMUL_CIKTILARI);
        if ($f === null) {
            return null;
        }
        $r = [
            'sure' => $sure,
            'hak' => $f['hak'] !== 0.0,
            'yilSarti' => $f['yilSarti'] !== 0.0,
            'nedenHak' => $f['nedenHak'] !== 0.0,
            'giydirilmis' => $f['giydirilmis'],
            'tavan' => $f['tavan'],
            'tavanUygulandi' => $f['tavanUygulandi'] !== 0.0,
            'esas' => $f['esas'],
            // Kod tam yıl hizmette (ay = gün = 0) tam sayı çarpan üretir; tür aynı kalsın
            'carpan' => $sure !== null && $sure['ay'] === 0 && $sure['gun'] === 0 ? (int) $f['carpan'] : $f['carpan'],
            'kidemBrut' => $f['kidemBrut'],
            'kidemDamga' => $f['kidemDamga'],
            'kidemNet' => $f['kidemNet'],
            'ek' => !empty($in['ek']),
            'ihbarHak' => $f['ihbarHak'] !== 0.0,
            'ihbar' => null,
            'izin' => null,
            'toplamBrut' => $f['toplamBrut'],
            'toplamNet' => $f['toplamNet'],
        ];
        if (!$r['ek']) {
            return $r;
        }
        $r['ihbar'] = ['hafta' => (int) $f['ihbarHafta'], 'brut' => $f['ihbarBrut'], 'gv' => $f['ihbarGv'], 'damga' => $f['ihbarDamga'], 'net' => $f['ihbarNet']];
        $r['izin'] = [
            'gun' => $izin,
            'brut' => $f['izinBrut'],
            'sgkTavan' => $f['sgkTavan'],
            'sgkGun' => $f['sgkGun'],
            'sgkSinir' => $f['sgkSinir'],
            'sgkMatrah' => $f['izinSgkMatrah'],
            'sgkTavanUygulandi' => $f['izinSgkTavanUygulandi'] !== 0.0,
            'sgk' => $f['izinSgk'],
            'matrah' => $f['izinMatrah'],
            'gv' => $f['izinGv'],
            'damga' => $f['izinDamga'],
            'net' => $f['izinNet'],
        ];
        return $r;
    }
}
