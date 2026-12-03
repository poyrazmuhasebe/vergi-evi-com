<?php
declare(strict_types=1);

namespace App\Tools\Ihbar;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * 4857 sayılı İş Kanunu md. 17 kapsamında ihbar tazminatı hesabı.
 *
 * - Hizmet süresi giriş ve çıkış günü dahil sayılır: süre = giriş → (çıkış + 1 gün).
 *   Tam ay sayısı, giriş tarihine ay eklenerek bulunur (ay sonunu aşan gün o ayın son gününe çekilir),
 *   kalan günler ayrıca sayılır. Aynı yöntem kıdem tazminatı aracında da kullanılır.
 * - Bildirim süresi: 6 aydan az 2 hafta · 6 ay – 1,5 yıl 4 hafta · 1,5 – 3 yıl 6 hafta · 3 yıldan fazla 8 hafta.
 * - İhbar tazminatı (brüt) = giydirilmiş aylık brüt ücret / 30 × hafta × 7.
 * - Gelir vergisi: yıl içi kümülatif matraha eklenerek ücret tarifesinden (Tax::incomeTaxCumulative).
 *   Damga vergisi: brüt × binde 7,59. SGK primi kesilmez.
 * - Brüt, vergi ve damga kuruşa yuvarlanır; net = brüt − GV − damga.
 * Aynı formül görünüm betiğinde birebir tekrarlanır (app/tools/ihbar/views/index.php).
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa doğrulamalar, bildirim süresi ve tutarlar onunla
 * hesaplanır (ilk hâli app/tools/ihbar/formul.json); hizmet süresi (takvim ayı sayımı) burada bulunup girdi olarak verilir.
 * Yayında sürüm yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /**
     * Giriş ve çıkış günü dahil hizmet süresi.
     *
     * @return array{yil:int, ay:int, gun:int, aylar:int, gunToplam:int}
     * @throws \InvalidArgumentException
     */
    public static function sure(\DateTimeImmutable $giris, \DateTimeImmutable $cikis): array
    {
        $giris = $giris->setTime(0, 0);
        $cikis = $cikis->setTime(0, 0);
        if ($cikis < $giris) {
            throw new \InvalidArgumentException('Çıkış tarihi giriş tarihinden önce olamaz.');
        }
        $son = $cikis->modify('+1 day');
        $k = ((int) $son->format('Y') - (int) $giris->format('Y')) * 12 + (int) $son->format('n') - (int) $giris->format('n');
        while ($k > 0 && self::addMonths($giris, $k) > $son) {
            $k--;
        }
        $kalan = (int) self::addMonths($giris, $k)->diff($son)->days;
        return [
            'yil' => intdiv($k, 12),
            'ay' => $k % 12,
            'gun' => $kalan,
            'aylar' => $k,
            'gunToplam' => (int) $giris->diff($son)->days,
        ];
    }

    /**
     * Tarihe $n ay ekler; gün, hedef ayın gün sayısına kırpılır (31.01 + 1 ay = 28/29.02).
     * YALNIZ $n ≥ 0 içindir: "+-N months" PHP'de +N ay olur (kodda negatif çağrı yok; formüldeki ay_ekle negatifte doğrudur — dalga 3a denetimi m4).
     */
    public static function addMonths(\DateTimeImmutable $d, int $n): \DateTimeImmutable
    {
        $base = $d->modify('first day of this month')->modify("+{$n} months");
        return $base->setDate((int) $base->format('Y'), (int) $base->format('n'), min((int) $d->format('j'), (int) $base->format('t')));
    }

    /**
     * 4857/17'ye göre yasal bildirim süresi (hafta).
     *
     * @param array{aylar:int, gun:int} $sure
     */
    public static function hafta(array $sure): int
    {
        $ay = $sure['aylar'];
        if ($ay < 6) {
            return 2;
        }
        if ($ay < 18) {
            return 4;
        }
        if ($ay < 36 || ($ay === 36 && $sure['gun'] === 0)) {
            return 6;
        }
        return 8;
    }

    /**
     * Ücret niteliğindeki bir ödemenin (ihbar tazminatı, izin ücreti) vergileri.
     *
     * @return array{gv: float, damga: float}
     */
    public static function vergi(float $brut, float $gvMatrahi, float $kumulatif): array
    {
        return [
            'gv' => Num::round2(Tax::incomeTaxCumulative($kumulatif, max(0.0, $gvMatrahi), 'ucret')),
            'damga' => Num::round2(Tax::stampOnWage($brut)),
        ];
    }

    /**
     * @return array{sure: array, hafta:int, yasalHafta:int, gun:int, giydirilmis:float, gunluk:float, brut:float,
     *               gv:float, damga:float, net:float, kumulatifSonra:float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(
        \DateTimeImmutable $giris,
        \DateTimeImmutable $cikis,
        float $brutUcret,
        float $ekler = 0.0,
        float $kumulatif = 0.0,
        ?int $haftaElle = null,
    ): array {
        $f = self::formul($giris, $cikis, $brutUcret, $ekler, $kumulatif, $haftaElle);
        if ($f !== null) {
            return $f;
        }
        if (!($brutUcret > 0) || $brutUcret > 1e9) {
            throw new \InvalidArgumentException('Aylık brüt ücreti girin (0\'dan büyük olmalı).');
        }
        if ($ekler < 0 || $ekler > 1e9) {
            throw new \InvalidArgumentException('Düzenli ek ödemeler 0 veya pozitif olmalıdır.');
        }
        if ($kumulatif < 0 || $kumulatif > 1e11) {
            throw new \InvalidArgumentException('Kümülatif gelir vergisi matrahı 0 veya pozitif olmalıdır.');
        }
        if ($haftaElle !== null && ($haftaElle < 1 || $haftaElle > 52)) {
            throw new \InvalidArgumentException('Bildirim süresi 1 ile 52 hafta arasında olmalıdır.');
        }
        $sure = self::sure($giris, $cikis);
        $yasal = self::hafta($sure);
        // Sözleşmeyle süre yalnızca artırılabilir (md. 17/son); yasal sürenin altındaki giriş dikkate alınmaz.
        $hafta = $haftaElle !== null ? max($yasal, $haftaElle) : $yasal;
        $giydirilmis = $brutUcret + $ekler;
        $gun = $hafta * 7;
        $brut = Num::round2($giydirilmis / 30 * $gun);
        $v = self::vergi($brut, $brut, $kumulatif);
        return [
            'sure' => $sure,
            'hafta' => $hafta,
            'yasalHafta' => $yasal,
            'gun' => $gun,
            'giydirilmis' => Num::round2($giydirilmis),
            'gunluk' => Num::round2($giydirilmis / 30),
            'brut' => $brut,
            'gv' => $v['gv'],
            'damga' => $v['damga'],
            'net' => Num::round2($brut - $v['gv'] - $v['damga']),
            'kumulatifSonra' => Num::round2($kumulatif + $brut),
        ];
    }

    /**
     * Yayındaki formülle hesap (yoksa null). Hizmet süresi çıkış ≥ giriş ise sure() ile bulunur; değilse formülün
     * tarih doğrulaması hatayı verir (koddaki sırayla: önce tutar ve hafta denetimleri).
     */
    private static function formul(\DateTimeImmutable $giris, \DateTimeImmutable $cikis, float $brutUcret, float $ekler, float $kumulatif, ?int $haftaElle): ?array
    {
        $g = $giris->setTime(0, 0);
        $c = $cikis->setTime(0, 0);
        $sure = $c >= $g ? self::sure($g, $c) : null;
        // Sonsuz / aşırı büyük tutarlar formüle aralık dışı bir değer (−1e6) olarak verilir: koddaki denetimle aynı hata ve sıra.
        // NaN olduğu gibi kalır (formül girdiyi reddeder → yedek hesap; kod NaN'ı bazı denetimlerde geçirir).
        $sn = static fn (float $x): float => is_nan($x) || (is_finite($x) && abs($x) <= 1e15) ? $x : -1e6;
        // Ücret (ve elle tavan) denetimi NaN'ı da reddeder: bunlarda NaN da aralık dışı değere çevrilir.
        $snK = static fn (float $x): float => is_finite($x) && abs($x) <= 1e15 ? $x : -1e6;
        $f = Arac::sayilar('ihbar', [
            'giris' => $g->format('Y-m-d'), 'cikis' => $c->format('Y-m-d'), 'hizmet_ay' => (float) ($sure['aylar'] ?? 0), 'kalan_gun' => (float) ($sure['gun'] ?? 0),
            'brut_ucret' => $snK($brutUcret), 'ekler' => $sn($ekler), 'kumulatif_matrah' => $sn($kumulatif),
            'hafta_elle_var' => $haftaElle === null ? 0.0 : 1.0, 'hafta_elle' => (float) ($haftaElle ?? 0),
        ], ['hafta', 'yasalHafta', 'gun', 'giydirilmis', 'gunluk', 'brut', 'gv', 'damga', 'net', 'kumulatifSonra']);
        if ($f === null) {
            return null;
        }
        return [
            'sure' => $sure,
            'hafta' => (int) $f['hafta'],
            'yasalHafta' => (int) $f['yasalHafta'],
            'gun' => (int) $f['gun'],
            'giydirilmis' => $f['giydirilmis'],
            'gunluk' => $f['gunluk'],
            'brut' => $f['brut'],
            'gv' => $f['gv'],
            'damga' => $f['damga'],
            'net' => $f['net'],
            'kumulatifSonra' => $f['kumulatifSonra'],
        ];
    }
}
