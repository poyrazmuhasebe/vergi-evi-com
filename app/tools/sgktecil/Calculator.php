<?php
declare(strict_types=1);

namespace App\Tools\Sgktecil;

use App\Core\Formul\Arac;
use App\Core\Formul\DogrulamaHatasi;
use App\Core\Formul\Plan;
use App\Core\Logger;

/**
 * 6183 sayılı Kanun md. 48 kapsamında SGK / Bağ-Kur prim borcu tecil ve taksitlendirme hesabı.
 *
 * - Ana borç taksit sayısına eşit bölünür; kuruş farkı son taksite eklenir.
 * - Her taksit için tecil faizi ayrı hesaplanır:
 *       faiz = ana taksit × yıllık oran × gün / 36.000
 *   gün = tecil başvuru tarihi ile taksitin ödeme tarihi arasındaki gün sayısı
 *   (isteğe bağlı olarak başvuru günü de sayılır: +1).
 * - Taksit tarihleri ilk taksit gününe göre aylık ilerler; ay sonunu aşan gün o ayın son gününe çekilir
 *   (31.01 → 28/29.02 → 31.03).
 * - Teminat: borç teminatsız tecil sınırını aşarsa, aşan kısım × teminat oranı.
 * Aynı formül assets/js içinde değil, sayfa betiğinde birebir tekrarlanır (tools/sgktecil/views/index.php).
 * Formül sistemi (dalga 3b): yayındaki formül (app/tools/sgktecil/formul.json) varsa doğrulamalar, ödeme planı ve toplamlar onunla;
 * yoksa / bozuksa / sınır dışıysa aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /**
     * @return array{rows: array<int, array{no:int, tarih:string, gun:int, anapara:float, faiz:float, toplam:float}>,
     *               anaBorc: float, anaTaksit: float, toplamFaiz: float, toplamOdeme: float, ortalama: float,
     *               teminat: float, teminatAsan: float}
     * @throws \InvalidArgumentException
     */
    public static function plan(
        float $borc,
        int $taksit,
        float $oran,
        \DateTimeImmutable $basvuru,
        \DateTimeImmutable $ilkTaksit,
        float $teminatsizSinir,
        float $teminatOrani,
        bool $ilkGunDahil = false,
        int $azamiTaksit = 72,
    ): array {
        try {
            $c = Arac::calistir('sgktecil', ['borc' => $borc, 'taksit' => (float) $taksit, 'oran' => $oran, 'basvuru' => $basvuru->format('Y-m-d'),
                'ilk' => $ilkTaksit->format('Y-m-d'), 'dahil' => $ilkGunDahil ? 1.0 : 0.0, 'teminatsiz_sinir' => $teminatsizSinir,
                'teminat_orani' => $teminatOrani, 'azami_taksit' => (float) $azamiTaksit]);
        } catch (DogrulamaHatasi $e) {
            throw new \InvalidArgumentException(self::azamiMesaji($e, $azamiTaksit));
        }
        $f = $c === null ? null : self::formulSonucu('sgktecil', $c);
        if ($f !== null) {
            return $f;
        }
        if ($borc <= 0 || $borc > 1e12) {
            throw new \InvalidArgumentException('Borç tutarını girin (0\'dan büyük olmalı).');
        }
        if ($taksit < 1 || $taksit > $azamiTaksit) {
            throw new \InvalidArgumentException("Taksit sayısı 1 ile {$azamiTaksit} arasında olmalıdır.");
        }
        if ($oran < 0 || $oran > 200) {
            throw new \InvalidArgumentException('Tecil faizi oranı 0 ile 200 arasında olmalıdır.');
        }
        if ($ilkTaksit < $basvuru) {
            throw new \InvalidArgumentException('İlk taksit tarihi başvuru tarihinden önce olamaz.');
        }
        if ($teminatOrani < 0 || $teminatOrani > 100) {
            throw new \InvalidArgumentException('Teminat oranı 0 ile 100 arasında olmalıdır.');
        }

        $kurus = (int) round($borc * 100);
        $esit = intdiv($kurus, $taksit);
        $gun = (int) $ilkTaksit->format('j');
        $rows = [];
        $toplamFaiz = 0.0;
        for ($i = 0; $i < $taksit; $i++) {
            $tarih = self::monthDate($ilkTaksit, $i, $gun);
            $gunSay = (int) $basvuru->diff($tarih)->days + ($ilkGunDahil ? 1 : 0);
            $ana = ($i === $taksit - 1 ? $kurus - $esit * ($taksit - 1) : $esit) / 100;
            $faiz = round($ana * $oran * $gunSay / 36000, 2);
            $toplamFaiz += $faiz;
            $rows[] = [
                'no' => $i + 1,
                'tarih' => $tarih->format('d.m.Y'),
                'gun' => $gunSay,
                'anapara' => $ana,
                'faiz' => $faiz,
                'toplam' => round($ana + $faiz, 2),
            ];
        }
        $asan = max(0.0, $borc - $teminatsizSinir);
        return [
            'rows' => $rows,
            'anaBorc' => $kurus / 100,
            'anaTaksit' => $esit / 100,
            'toplamFaiz' => round($toplamFaiz, 2),
            'toplamOdeme' => round($kurus / 100 + $toplamFaiz, 2),
            'ortalama' => round(($kurus / 100 + $toplamFaiz) / $taksit, 2),
            'teminatAsan' => round($asan, 2),
            'teminat' => round($asan * $teminatOrani / 100, 2),
        ];
    }

    /** İlk taksit tarihinden $n ay sonrası; gün, ayın gün sayısına kırpılır. YALNIZ $n ≥ 0 (negatifte "+-N months" yanlış yöne gider; kodda yok). */
    public static function monthDate(\DateTimeImmutable $first, int $n, int $day): \DateTimeImmutable
    {
        $base = $first->modify('first day of this month')->modify("+{$n} months");
        $last = (int) $base->format('t');
        return $base->setDate((int) $base->format('Y'), (int) $base->format('n'), min($day, $last));
    }

    /**
     * Formül doğrulama mesajı sabit metindir; taksit sınırı parametreden geldiğinden "1 ile N" içindeki sayı kodda azami taksit sayısıyla
     * yazılır (yalnız alan = taksit). Vergitecil de kullanır.
     */
    public static function azamiMesaji(DogrulamaHatasi $e, int $azami): string
    {
        $m = $e->getMessage();
        return $e->alan === 'taksit' ? (string) preg_replace('/\b1 ile \d+\b/u', '1 ile ' . $azami, $m, 1) : $m;
    }

    /**
     * Tecil formülünün çıktısını plan() dizisine çevirir (vergitecil de kullanır); beklenen türde değilse null (yedek hesap).
     * Ana borç / ana taksit / satır anaparası kodda kuruş ÷ 100 ile üretildiğinden tam bölünen tutar PHP'de int'tir; aynı tür korunur.
     * @param array<string, mixed> $c
     */
    public static function formulSonucu(string $modul, array $c): ?array
    {
        $tip = static fn (float $v): int|float => $v === floor($v) && abs($v) < 9.0e15 ? (int) $v : $v;
        $ok = ($c['taksitler'] ?? null) instanceof Plan;
        foreach (['anaBorc', 'anaTaksit', 'toplamFaiz', 'toplamOdeme', 'ortalama', 'teminatAsan', 'teminat'] as $k) {
            $ok = $ok && is_float($c[$k] ?? null);
        }
        $rows = [];
        foreach ($ok ? $c['taksitler']->satirlar : [] as $r) {
            if (!is_string($r['tarih'] ?? null) || strlen($r['tarih']) !== 10
                || count(array_filter([$r['no'] ?? null, $r['gun'] ?? null, $r['anapara'] ?? null, $r['faiz'] ?? null, $r['toplam'] ?? null], 'is_float')) !== 5) {
                $ok = false;
                break;
            }
            $t = $r['tarih'];
            $rows[] = ['no' => (int) $r['no'], 'tarih' => substr($t, 8, 2) . '.' . substr($t, 5, 2) . '.' . substr($t, 0, 4), 'gun' => (int) $r['gun'],
                'anapara' => $tip($r['anapara']), 'faiz' => $r['faiz'], 'toplam' => $r['toplam']];
        }
        if (!$ok) {
            Logger::error('Formül beklenen çıktıyı vermedi; koddaki hesap kullanılıyor.', ['arac' => $modul]);
            return null;
        }
        return ['rows' => $rows, 'anaBorc' => $tip($c['anaBorc']), 'anaTaksit' => $tip($c['anaTaksit']), 'toplamFaiz' => $c['toplamFaiz'],
            'toplamOdeme' => $c['toplamOdeme'], 'ortalama' => $c['ortalama'], 'teminatAsan' => $c['teminatAsan'], 'teminat' => $c['teminat']];
    }
}
