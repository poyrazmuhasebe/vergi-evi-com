<?php
declare(strict_types=1);

namespace App\Tools\Kirastopaji;

use App\Core\Formul\Arac;

/**
 * İşyeri kirası stopajı (GVK md. 94/5-a): brüt kira, stopaj ve kiralayana ödenecek net kira.
 *
 * Hesap kuruş düzeyinde yapılır:
 *   brüt   = girilen brüt | net / (1 − s)   → kuruşa yuvarlanır
 *   stopaj = brüt × s                      → kuruşa yuvarlanır
 *   net    = brüt − stopaj
 * Dönem toplamları aylık tutarların ay sayısıyla çarpımıdır (her ay aynı kira).
 * Aynı formül app/tools/kirastopaji/views/index.php içindeki betikte birebir tekrarlanır.
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır
 * (tanımın ilk hâli app/tools/kirastopaji/formul.json); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    public const YONLER = ['brut', 'net'];
    public const BICIM_HATA = 'Tutarı ve oranı yalnızca rakam ve ondalık için virgülle girin (ör. 25.000,00).';
    public const AY_HATA = 'Ay sayısı 1 ile 12 arasında olmalıdır.';

    /**
     * JS kapalıyken gelen form (GET) değerlerini çözer ve hesaplar. Geçersiz yön veya ay sayısı varsayılana
     * döndürülmez, Türkçe hata verilir (views/index.php betiğiyle aynı metinler).
     *
     * @param array<string, mixed> $q yon, tutar, ay, oran
     * @return array{in: array{yon:string, tutar:string, ay:int, ayGirdi:string, oran:string}, sonuc: ?array, hata: ?string}
     */
    public static function form(array $q, float $oranVars): array
    {
        $yonQ = isset($q['yon']) ? (string) $q['yon'] : 'brut';
        $ayQ = trim((string) ($q['ay'] ?? '12'));
        $ayOk = preg_match('/^\d{1,2}$/', $ayQ) === 1 && (int) $ayQ >= 1 && (int) $ayQ <= 12;
        $in = [
            'yon' => in_array($yonQ, self::YONLER, true) ? $yonQ : 'brut',
            'tutar' => trim((string) ($q['tutar'] ?? '')),
            'ay' => $ayOk ? (int) $ayQ : 12,
            'ayGirdi' => $ayQ,
            'oran' => trim((string) ($q['oran'] ?? str_replace('.', ',', (string) $oranVars))),
        ];
        $sonuc = null;
        $hata = null;
        if ($in['tutar'] !== '') {
            $tutar = \App\Core\Num::parse($in['tutar']);
            $oran = \App\Core\Num::parse($in['oran']);
            if ($tutar === null || is_nan($tutar) || $oran === null || is_nan($oran)) {
                $hata = self::BICIM_HATA;
            } else {
                try {
                    // Geçersiz ay 0 olarak verilir; hesapla() JS ile aynı sırada (tutar, oran, ay) hata verir.
                    $sonuc = self::hesapla($yonQ, $tutar, $oran, $ayOk ? $in['ay'] : 0);
                } catch (\InvalidArgumentException $e) {
                    $hata = $e->getMessage();
                }
            }
        }
        return ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata];
    }

    /**
     * @return array{brut: float, stopaj: float, net: float, ay: int,
     *               yillikBrut: float, yillikStopaj: float, yillikNet: float,
     *               rows: array<int, array{ay:int, brut:float, stopaj:float, net:float}>}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(string $yon, float $tutar, float $oran, int $ay = 12): array
    {
        $f = Arac::sayilar('kirastopaji', ['yon' => $yon, 'tutar' => $tutar, 'oran' => $oran, 'ay' => $ay],
            ['brut', 'stopaj', 'net', 'yillikBrut', 'yillikStopaj', 'yillikNet']);
        if ($f !== null) {
            $rows = [];
            for ($i = 1; $i <= $ay; $i++) {
                $rows[] = ['ay' => $i, 'brut' => $f['brut'], 'stopaj' => $f['stopaj'], 'net' => $f['net']];
            }
            return ['brut' => $f['brut'], 'stopaj' => $f['stopaj'], 'net' => $f['net'], 'ay' => $ay, 'yillikBrut' => $f['yillikBrut'],
                'yillikStopaj' => $f['yillikStopaj'], 'yillikNet' => $f['yillikNet'], 'rows' => $rows];
        }
        if (!in_array($yon, self::YONLER, true)) {
            throw new \InvalidArgumentException('Hesap yönü brüt veya net kira olmalıdır.');
        }
        if (!is_finite($tutar) || $tutar <= 0 || $tutar > 1e11) {
            throw new \InvalidArgumentException('Aylık kira tutarını girin (0\'dan büyük olmalı).');
        }
        if (!is_finite($oran) || $oran < 0 || $oran >= 100) {
            throw new \InvalidArgumentException('Stopaj oranı 0 ile 99 arasında olmalıdır.');
        }
        if ($ay < 1 || $ay > 12) {
            throw new \InvalidArgumentException('Ay sayısı 1 ile 12 arasında olmalıdır.');
        }
        $s = $oran / 100;
        $x = $tutar * 100;
        $brut = self::rk($yon === 'brut' ? $x : $x / (1 - $s));
        $stopaj = self::rk($brut * $s);
        $net = $brut - $stopaj;
        $rows = [];
        for ($i = 1; $i <= $ay; $i++) {
            $rows[] = ['ay' => $i, 'brut' => $brut / 100.0, 'stopaj' => $stopaj / 100.0, 'net' => $net / 100.0];
        }
        return [
            'brut' => $brut / 100.0,
            'stopaj' => $stopaj / 100.0,
            'net' => $net / 100.0,
            'ay' => $ay,
            'yillikBrut' => $brut * $ay / 100.0,
            'yillikStopaj' => $stopaj * $ay / 100.0,
            'yillikNet' => $net * $ay / 100.0,
            'rows' => $rows,
        ];
    }

    /** Kuruş cinsinden değeri tam kuruşa yuvarlar (JS: Math.floor(x + 0.5 + 1e-6)). */
    private static function rk(float $x): int
    {
        return (int) floor($x + 0.5 + 1e-6);
    }
}
