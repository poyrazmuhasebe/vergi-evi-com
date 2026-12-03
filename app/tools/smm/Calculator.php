<?php
declare(strict_types=1);

namespace App\Tools\Smm;

use App\Core\Formul\Arac;

/**
 * Serbest meslek makbuzu (SMM) hesabı: brüt ücret, gelir vergisi stopajı (GVK 94/2-b), KDV ve tahsil edilecek tutar.
 *
 * Hesap kuruş düzeyinde yapılır (makbuz tutarları kuruşa yuvarlanır):
 *   brüt   = girilen brüt | net / (1 − s) | tahsil / (1 − s + k)      → kuruşa yuvarlanır
 *   stopaj = brüt × s   (kuruşa yuvarlanır)
 *   KDV    = brüt × k   (kuruşa yuvarlanır)
 *   net    = brüt − stopaj
 *   tahsil = net + KDV
 * Aynı formül app/tools/smm/views/index.php içindeki betikte birebir tekrarlanır.
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır
 * (tanımın ilk hâli app/tools/smm/formul.json); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const YONLER = ['brut', 'net', 'tahsil'];
    public const KDV_SECENEK = [20, 10, 1, 0];
    public const BICIM_HATA = 'Tutarı ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 12.500,00).';

    /**
     * JS kapalıyken gelen form (GET) değerlerini çözer ve hesaplar. Geçersiz girdi varsayılana döndürülmez,
     * Türkçe hata verilir; hata metinleri views/index.php betiğindekiyle aynıdır.
     *
     * @param array<string, mixed> $q yon, tutar, kdv, stopajsiz, oran
     * @return array{in: array{yon:string, tutar:string, kdv:int, stopajsiz:bool, oran:string}, sonuc: ?array, hata: ?string}
     */
    public static function form(array $q, float $stopajVars, int $kdvVars): array
    {
        $yonQ = isset($q['yon']) ? (string) $q['yon'] : 'brut';
        $kdvQ = isset($q['kdv']) ? trim((string) $q['kdv']) : (string) $kdvVars;
        $in = [
            'yon' => in_array($yonQ, self::YONLER, true) ? $yonQ : 'brut',
            'tutar' => trim((string) ($q['tutar'] ?? '')),
            'kdv' => in_array((int) $kdvQ, self::KDV_SECENEK, true) ? (int) $kdvQ : $kdvVars,
            'stopajsiz' => ($q['stopajsiz'] ?? null) === '1',
            'oran' => trim((string) ($q['oran'] ?? str_replace('.', ',', (string) $stopajVars))),
        ];
        $sonuc = null;
        $hata = null;
        if ($in['tutar'] !== '') {
            $tutar = \App\Core\Num::parse($in['tutar']);
            $oran = $in['stopajsiz'] ? 0.0 : \App\Core\Num::parse($in['oran']);
            if ($tutar === null || is_nan($tutar) || $oran === null || is_nan($oran)) {
                $hata = self::BICIM_HATA;
            } elseif (!preg_match('/^\d+$/', $kdvQ) || !in_array((int) $kdvQ, self::KDV_SECENEK, true)) {
                $hata = 'KDV oranı %20, %10, %1 veya %0 olmalıdır.';
            } else {
                try {
                    $sonuc = self::hesapla($yonQ, $tutar, $oran, (float) $in['kdv']);
                } catch (\InvalidArgumentException $e) {
                    $hata = $e->getMessage();
                }
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata];
    }

    /**
     * @return array{brut: float, stopaj: float, net: float, kdv: float, tahsil: float, stopajOrani: float, kdvOrani: float}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $yon, float $tutar, float $stopajOrani, float $kdvOrani): array
    {
        // Sonlu olmayan sayılar formüle −1 olarak verilir (koddaki denetimle aynı hata metni ve sırası).
        $sn = static fn (float $x): float => is_finite($x) ? $x : -1.0;
        $f = Arac::sayilar('smm', ['yon' => $yon, 'tutar' => $sn($tutar), 'stopaj_orani' => $sn($stopajOrani), 'kdv_orani' => $sn($kdvOrani)],
            ['brut', 'stopaj', 'net', 'kdv', 'tahsil']);
        if ($f !== null) {
            return $f + ['stopajOrani' => $stopajOrani, 'kdvOrani' => $kdvOrani];
        }
        if (!in_array($yon, self::YONLER, true)) {
            throw new \InvalidArgumentException('Hesap yönü brüt, net veya tahsil edilecek tutar olmalıdır.');
        }
        if (!is_finite($tutar) || $tutar <= 0 || $tutar > 1e12) {
            throw new \InvalidArgumentException('Tutarı girin (0\'dan büyük, en fazla 1 trilyon TL).');
        }
        if (!is_finite($stopajOrani) || $stopajOrani < 0 || $stopajOrani >= 100) {
            throw new \InvalidArgumentException('Stopaj oranı 0 ile 99 arasında olmalıdır.');
        }
        if (!is_finite($kdvOrani) || $kdvOrani < 0 || $kdvOrani > 100) {
            throw new \InvalidArgumentException('KDV oranı 0 ile 100 arasında olmalıdır.');
        }
        $s = $stopajOrani / 100;
        $k = $kdvOrani / 100;
        $t = $tutar * 100;
        $brut = self::rk(match ($yon) {
            'brut' => $t,
            'net' => $t / (1 - $s),
            'tahsil' => $t / (1 - $s + $k),
        });
        $stopaj = self::rk($brut * $s);
        $kdv = self::rk($brut * $k);
        $net = $brut - $stopaj;
        return [
            'brut' => $brut / 100.0,
            'stopaj' => $stopaj / 100.0,
            'net' => $net / 100.0,
            'kdv' => $kdv / 100.0,
            'tahsil' => ($net + $kdv) / 100.0,
            'stopajOrani' => $stopajOrani,
            'kdvOrani' => $kdvOrani,
        ];
    }

    /** Kuruş cinsinden değeri tam kuruşa yuvarlar (kayan nokta payıyla; JS: Math.floor(x + 0.5 + 1e-6)). */
    private static function rk(float $x): int
    {
        return (int) floor($x + 0.5 + 1e-6);
    }
}
