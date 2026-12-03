<?php
declare(strict_types=1);

namespace App\Tools\Vadefarki;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Vade farkı (basit faiz) ve vade farkı faturası hesabı.
 *
 *   vade farkı = tutar × oran / 100 × gün / B      (B: aylık oranda 30, yıllık oranda 365)
 *   gün        = girilen gün | ödeme tarihi − vade tarihi
 *   KDV (KDVK md. 24/c — vade farkı matraha dahildir; oran asıl teslimin oranıdır):
 *     'ekle'  : hesaplanan vade farkı KDV hariç bedeldir → KDV = vf × k / 100, fatura = vf + KDV
 *     'dahil' : hesaplanan vade farkı KDV dahildir     → matrah = vf / (1 + k / 100), KDV = vf − matrah
 * Yuvarlama yalnızca gösterimde yapılır. Aynı formül assets/js/tools/vadefarki.js içinde birebir tekrarlanır.
 *
 * Formül sistemi: yayında bir sürüm varsa ilk beş doğrulama ve hesap onunla yapılır (ilk tanım app/tools/vadefarki/formul.json);
 * yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır. KDV oranı listesi denetimi (mesajı yürürlükteki genel orana
 * göre değişir) formül doğrulamalarından sonra kodda yapılır; sıra koddaki hesapla aynıdır.
 */
final class Calculator
{
    public const TIPLER = ['aylik', 'yillik'];
    public const SURELER = ['gun', 'tarih'];
    public const KDV_MOD = ['ekle', 'dahil'];
    /** %8 ve %18: 10.07.2023 öncesi teslimlere ait vade farkları için (vade farkı teslim tarihindeki oranla vergilenir). */
    public const INDIRIMLI_KDV = [0, 1, 8, 10, 18];
    public const AZAMI_GUN = 36500;

    /** @return int[] */
    public static function kdvOranlari(): array
    {
        $o = array_values(array_unique([...self::INDIRIMLI_KDV, self::genelOran()]));
        sort($o);
        return $o;
    }

    public static function genelOran(): int
    {
        $g = Tax::float('kdv_genel');
        return is_finite($g) && $g >= 1 && $g < 100 && floor($g) === $g ? (int) $g : (int) Tax::DEFAULTS['kdv_genel'];
    }

    private static function oranMetni(): string
    {
        $p = array_map(static fn (int $o): string => '%' . $o, self::kdvOranlari());
        $son = array_pop($p);
        return ($p ? implode(', ', $p) . ' veya ' : '') . $son;
    }

    /** "YYYY-AA-GG" → gün numarası (1970'ten itibaren, UTC); geçersiz veya 1900–2200 dışı → null */
    public static function gunNo(string $iso): ?int
    {
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $iso, $m)) {
            return null;
        }
        [$y, $mo, $g] = [(int) $m[1], (int) $m[2], (int) $m[3]];
        if ($y < 1900 || $y > 2200 || !checkdate($mo, $g, $y)) {
            return null;
        }
        return (int) floor(gmmktime(0, 0, 0, $mo, $g, $y) / 86400);
    }

    /**
     * Vade ve ödeme tarihi arasındaki gün sayısı.
     * @throws \InvalidArgumentException
     */
    public static function gunFarki(string $vade, string $odeme): int
    {
        $a = self::gunNo($vade);
        if ($a === null) {
            throw new \InvalidArgumentException('Vade tarihini seçin.');
        }
        $b = self::gunNo($odeme);
        if ($b === null) {
            throw new \InvalidArgumentException('Ödeme tarihini seçin.');
        }
        if ($b <= $a) {
            throw new \InvalidArgumentException('Ödeme tarihi vade tarihinden sonra olmalıdır; erken ödemede vade farkı doğmaz.');
        }
        return $b - $a;
    }

    /** Formül çıktı adları. */
    private const CIKTILAR = ['vade_farki', 'matrah', 'kdv', 'fatura_toplami', 'genel_toplam', 'donem_orani'];

    /** Boş, sonlu olmayan ya da dilin sayı sınırını (10¹⁸) aşan sayı formüle −1 olarak verilir (koddaki denetimle aynı hata). */
    private static function sn(int|float|null $x): float
    {
        return $x !== null && is_finite((float) $x) && abs((float) $x) <= 1e18 ? (float) $x : -1.0;
    }

    /**
     * @return array{tutar:float, gun:int, vf:float, matrah:float, kdvOrani:int, kdv:float, fatura:float, toplam:float, donemOrani:float}
     * @throws \InvalidArgumentException
     */
    public static function hesap(?float $tutar, ?float $oran, string $tip, ?int $gun, string $kdvMod = 'ekle', ?int $kdvOrani = null): array
    {
        $f = Arac::sayilar('vadefarki', ['tutar' => self::sn($tutar), 'oran' => self::sn($oran), 'tip' => $tip, 'gun' => self::sn($gun),
            'kdv_mod' => $kdvMod, 'kdv_orani' => self::sn($kdvOrani ?? self::genelOran())], self::CIKTILAR);
        if ($f !== null) {
            $kdvOrani ??= self::genelOran();
            if (!in_array($kdvOrani, self::kdvOranlari(), true)) {
                throw new \InvalidArgumentException('KDV oranı ' . self::oranMetni() . ' olmalıdır.');
            }
            return [
                'tutar' => $tutar, 'gun' => $gun, 'vf' => $f['vade_farki'], 'matrah' => $f['matrah'], 'kdvOrani' => $kdvOrani, 'kdv' => $f['kdv'],
                'fatura' => $f['fatura_toplami'], 'toplam' => $f['genel_toplam'], 'donemOrani' => $f['donem_orani'],
            ];
        }
        if ($tutar === null || !is_finite($tutar) || $tutar <= 0 || $tutar > 1e13) {
            throw new \InvalidArgumentException('Tutarı girin (0\'dan büyük olmalı).');
        }
        if (!in_array($tip, self::TIPLER, true)) {
            throw new \InvalidArgumentException('Oranın aylık mı yıllık mı olduğunu seçin.');
        }
        if ($oran === null || !is_finite($oran) || $oran <= 0 || $oran > 1000) {
            throw new \InvalidArgumentException('Vade farkı oranını girin (0\'dan büyük, en fazla %1.000).');
        }
        if ($gun === null || $gun < 1 || $gun > self::AZAMI_GUN) {
            throw new \InvalidArgumentException('Gün sayısını 1 ile ' . Num::tl(self::AZAMI_GUN, 0) . ' arasında tam sayı olarak girin.');
        }
        if (!in_array($kdvMod, self::KDV_MOD, true)) {
            throw new \InvalidArgumentException('KDV uygulamasını seçin.');
        }
        $kdvOrani ??= self::genelOran();
        if (!in_array($kdvOrani, self::kdvOranlari(), true)) {
            throw new \InvalidArgumentException('KDV oranı ' . self::oranMetni() . ' olmalıdır.');
        }
        $vf = $tutar * $oran / 100 * $gun / ($tip === 'aylik' ? 30 : 365);
        if ($kdvMod === 'ekle') {
            $matrah = $vf;
            $kdv = $vf * $kdvOrani / 100;
        } else {
            $matrah = $vf / (1 + $kdvOrani / 100);
            $kdv = $vf - $matrah;
        }
        $fatura = $matrah + $kdv;
        return [
            'tutar' => $tutar, 'gun' => $gun, 'vf' => $vf, 'matrah' => $matrah, 'kdvOrani' => $kdvOrani, 'kdv' => $kdv,
            'fatura' => $fatura, 'toplam' => $tutar + $fatura, 'donemOrani' => $vf / $tutar * 100,
        ];
    }

    /**
     * @param array<string, mixed> $q tutar, oran, tip, sure, gun, vade, odeme, kdv, kdvoran
     * @return array{in: array<string, mixed>, sonuc:?array, hata:?string, dolu:bool}
     */
    public static function sorgu(array $q): array
    {
        $s = static fn (string $k, string $d = ''): string => array_key_exists($k, $q) ? (is_string($q[$k]) ? trim($q[$k]) : '') : $d;
        $tipRaw = $s('tip', 'aylik');
        $sureRaw = $s('sure', 'gun');
        $kdvRaw = $s('kdv', 'ekle');
        $koRaw = $s('kdvoran', (string) self::genelOran());
        $ko = preg_match('/^\d{1,3}$/', $koRaw) ? (int) $koRaw : -1;
        $in = [
            'tutar' => $s('tutar'), 'oran' => $s('oran'),
            'tip' => in_array($tipRaw, self::TIPLER, true) ? $tipRaw : 'aylik',
            'sure' => in_array($sureRaw, self::SURELER, true) ? $sureRaw : 'gun',
            'gun' => $s('gun'), 'vade' => $s('vade'), 'odeme' => $s('odeme'),
            'kdv' => in_array($kdvRaw, self::KDV_MOD, true) ? $kdvRaw : 'ekle',
            'kdvoran' => in_array($ko, self::kdvOranlari(), true) ? $ko : self::genelOran(),
        ];
        $tarihli = $in['sure'] === 'tarih';
        $dolu = $in['tutar'] !== '' || $in['oran'] !== '' || ($tarihli ? ($in['vade'] !== '' || $in['odeme'] !== '') : $in['gun'] !== '');
        $sonuc = null;
        $hata = null;
        if ($dolu) {
            try {
                if (!in_array($sureRaw, self::SURELER, true)) {
                    throw new \InvalidArgumentException('Süreyi gün sayısı veya tarih aralığı olarak seçin.');
                }
                $t = Num::parse($in['tutar']);
                $o = Num::parse($in['oran']);
                if (($t !== null && is_nan($t)) || ($o !== null && is_nan($o))) {
                    throw new \InvalidArgumentException('Tutar ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 1.250,50).');
                }
                if ($tarihli) {
                    $gun = self::gunFarki($in['vade'], $in['odeme']);
                } else {
                    $gun = preg_match('/^\d{1,6}$/', $in['gun']) ? (int) $in['gun'] : null;
                }
                $sonuc = self::hesap($t, $o, $tipRaw, $gun, $kdvRaw, $ko);
            } catch (\InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu];
    }
}
