<?php
declare(strict_types=1);

namespace App\Tools\Kisacalisma;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Kısa çalışma ödeneği (4447 s.K. ek md. 2; Kısa Çalışma ve Kısa Çalışma Ödeneği Yönetmeliği).
 *
 *   Günlük ortalama brüt kazanç = son 12 ayın prime esas kazanç toplamı / prim gün sayısı
 *   Günlük ödenek              = min(ortalama × %60 ; brüt asgari ücret × %150 / 30), kuruşa yuvarlanır
 *   Azalma oranı               = (normal haftalık süre − kısa çalışmadaki haftalık süre) / normal haftalık süre
 *                                (en az 1/3 olmalı; 0 saat = faaliyetin tamamen durması)
 *   Aylık brüt ödenek          = günlük ödenek × 30 × azalma oranı (kuruşa yuvarlanır)
 *   Damga vergisi              = aylık brüt × binde 7,59 (başka kesinti yok; asgari ücret istisnası uygulanmaz)
 *   Hak şartı                  = son 120 gün hizmet akdi + son 3 yılda en az 450 gün işsizlik sigortası primi
 *   Süre                       = en çok 3 ay; Cumhurbaşkanı kararıyla 6 aya kadar
 * JS karşılığı: assets/js/tools/kisacalisma.js (birebir aynı).
 *
 * Formül sistemi: yayında bir sürüm varsa tutarlar onunla hesaplanır (ilk tanım app/tools/kisacalisma/formul.json;
 * hak şartı nedenlerinin metni burada, nedenler()); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class KisaCalisma
{
    /** @return array{asgari: float, oran: float, tavanOrani: float, primGun: int, hizmetGun: int, azamiAy: int, uzatmaAy: int, damgaBinde: float} */
    public static function params(): array
    {
        $n = static fn (string $k, string $d): float => (float) str_replace(',', '.', Tax::get($k, $d));
        return [
            'asgari' => Tax::float('asgari_ucret_brut'),
            'oran' => $n('kisacalisma_oran', '60'),
            'tavanOrani' => $n('kisacalisma_tavan_orani', '150'),
            'primGun' => (int) $n('kisacalisma_prim_gun', '450'),
            'hizmetGun' => (int) $n('kisacalisma_hizmet_gun', '120'),
            'azamiAy' => (int) $n('kisacalisma_azami_ay', '3'),
            'uzatmaAy' => (int) $n('kisacalisma_uzatma_ay', '6'),
            'damgaBinde' => Tax::float('damga_ucret_binde'),
        ];
    }

    /**
     * @param float $normal normal haftalık çalışma süresi (saat)
     * @param float $kisa kısa çalışma döneminde haftalık çalışma süresi (saat; 0 = faaliyet durdu)
     * @param int $ay kısa çalışma süresi (ay)
     * @param int|null $prim3 son 3 yıldaki işsizlik sigortası prim günü (null: kontrol edilmez)
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $kazanc, int $primGun, float $normal, float $kisa, int $ay, ?int $prim3, bool $hizmet120, array $p): array
    {
        $f = Arac::sayilar('kisacalisma', [
            'kazanc' => $kazanc, 'primGun' => (float) $primGun, 'normal' => $normal, 'kisa' => $kisa, 'ay' => (float) $ay,
            'prim3' => (float) ($prim3 ?? 0), 'prim3Var' => $prim3 === null ? 0.0 : 1.0, 'hizmet120' => $hizmet120 ? 1.0 : 0.0,
            'asgari' => (float) $p['asgari'], 'oran' => (float) $p['oran'], 'tavanOrani' => (float) $p['tavanOrani'], 'esikPrimGun' => (float) $p['primGun'],
            'azamiAy' => (float) $p['azamiAy'], 'uzatmaAy' => (float) $p['uzatmaAy'], 'damgaBinde' => (float) $p['damgaBinde'],
        ], ['hak', 'azalmaYetersiz', 'hizmetYok', 'primYetersiz', 'ortalama', 'ham', 'tavan', 'tavanUygulandi', 'gunluk', 'azalma', 'odenekGun',
            'aylikBrut', 'aylikDamga', 'aylikNet', 'uzatma', 'toplamBrut', 'toplamDamga', 'toplamNet']);
        if ($f !== null) {
            return [
                'hak' => $f['hak'] === 1.0,
                'nedenler' => self::nedenler($f['azalmaYetersiz'] === 1.0, $f['azalma'], $f['hizmetYok'] === 1.0, $f['primYetersiz'] === 1.0, $prim3, $p),
                'ortalama' => $f['ortalama'],
                'ham' => $f['ham'],
                'tavan' => $f['tavan'],
                'tavanUygulandi' => $f['tavanUygulandi'] === 1.0,
                'gunluk' => $f['gunluk'],
                'azalma' => $f['azalma'],
                'odenekGun' => $f['odenekGun'],
                'aylikBrut' => $f['aylikBrut'],
                'aylikDamga' => $f['aylikDamga'],
                'aylikNet' => $f['aylikNet'],
                'ay' => $ay,
                'uzatma' => $f['uzatma'] === 1.0,
                'toplamBrut' => $f['toplamBrut'],
                'toplamDamga' => $f['toplamDamga'],
                'toplamNet' => $f['toplamNet'],
            ];
        }
        if (!is_finite($kazanc) || $kazanc <= 0 || $kazanc > 1e9) {
            throw new \InvalidArgumentException('Son 12 ayın prime esas kazanç toplamını girin (0\'dan büyük olmalı).');
        }
        if ($primGun < 1 || $primGun > 360) {
            throw new \InvalidArgumentException('Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.');
        }
        if (!is_finite($normal) || $normal <= 0 || $normal > 45) {
            throw new \InvalidArgumentException('Normal haftalık çalışma süresi 0\'dan büyük ve en çok 45 saat olmalıdır.');
        }
        if (!is_finite($kisa) || $kisa < 0 || $kisa >= $normal) {
            throw new \InvalidArgumentException('Kısa çalışmadaki haftalık süre 0 ile normal süre arasında olmalıdır (0 = faaliyet durdu).');
        }
        if ($ay < 1 || $ay > $p['uzatmaAy']) {
            throw new \InvalidArgumentException('Kısa çalışma süresi 1 ile ' . $p['uzatmaAy'] . ' ay arasında olmalıdır.');
        }
        if ($prim3 !== null && ($prim3 < 0 || $prim3 > 1080)) {
            throw new \InvalidArgumentException('Son 3 yıldaki prim gün sayısı 0 ile 1.080 arasında olmalıdır.');
        }
        $ortalama = $kazanc / $primGun;
        $ham = $ortalama * $p['oran'] / 100;
        $tavan = $p['asgari'] * $p['tavanOrani'] / 100 / 30;
        $gunluk = Num::round2(min($ham, $tavan));
        $azalma = ($normal - $kisa) / $normal;

        $nedenler = self::nedenler($azalma < 1 / 3 - 1e-9, $azalma, !$hizmet120, $prim3 !== null && $prim3 < $p['primGun'], $prim3, $p);
        $hak = $nedenler === [];
        $aylikBrut = Num::round2($gunluk * 30 * $azalma);
        $aylikDamga = Num::round2($aylikBrut * $p['damgaBinde'] / 1000);
        $aylikNet = Num::round2($aylikBrut - $aylikDamga);
        return [
            'hak' => $hak,
            'nedenler' => $nedenler,
            'ortalama' => Num::round2($ortalama),
            'ham' => Num::round2($ham),
            'tavan' => Num::round2($tavan),
            'tavanUygulandi' => $ham > $tavan,
            'gunluk' => $gunluk,
            'azalma' => $azalma,
            'odenekGun' => Num::round2(30 * $azalma),
            'aylikBrut' => $aylikBrut,
            'aylikDamga' => $aylikDamga,
            'aylikNet' => $aylikNet,
            'ay' => $ay,
            'uzatma' => $ay > $p['azamiAy'],
            'toplamBrut' => $hak ? Num::round2($aylikBrut * $ay) : 0.0,
            'toplamDamga' => $hak ? Num::round2($aylikDamga * $ay) : 0.0,
            'toplamNet' => $hak ? Num::round2($aylikNet * $ay) : 0.0,
        ];
    }

    /**
     * Hak şartı sağlanmayan nedenlerin metni (kod ve formül yolu ortak).
     * @return string[]
     */
    private static function nedenler(bool $azalmaYetersiz, float $azalma, bool $hizmetYok, bool $primYetersiz, ?int $prim3, array $p): array
    {
        $nedenler = [];
        if ($azalmaYetersiz) {
            $nedenler[] = 'Haftalık çalışma süresi en az üçte bir oranında azalmalıdır (girilen azalma: %' . Num::format($azalma * 100) . ').';
        }
        if ($hizmetYok) {
            $nedenler[] = 'Kısa çalışma başlangıcından önceki son ' . $p['hizmetGun'] . ' gün hizmet akdine tabi çalışmış olmak gerekir.';
        }
        if ($primYetersiz) {
            $nedenler[] = 'Son 3 yılda en az ' . $p['primGun'] . ' gün işsizlik sigortası primi ödenmiş olmalıdır (girilen: ' . $prim3 . ' gün).';
        }
        return $nedenler;
    }
}
