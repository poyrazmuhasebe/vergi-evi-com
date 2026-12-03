<?php
declare(strict_types=1);

namespace App\Tools\Bagkurprimi;

use App\Core\Formul\Arac;
use App\Core\Num;
use App\Core\Tax;

/**
 * Bağ-Kur (5510 md. 4/1-b) ve isteğe bağlı sigorta primi.
 * Zorunlu 4/b: MYÖ (md. 81/1-a) + kısa vadeli (md. 81/1-c) + GSS (md. 81/1-f), toplam md. 81/1-g;
 * prim borcu yoksa MYÖ priminin 5 puanı Hazinece karşılanır (md. 81/1-j). İsteğe bağlı: md. 52 (MYÖ + GSS).
 * Prime esas kazanç alt sınırı asgari ücret, üst sınırı alt sınırın 9 katı (md. 82); dışında kalan tutar sınıra çekilir.
 * Görünümdeki JS (views/index.php) ile birebir aynı hesap.
 *
 * Formül sistemi: Yönetim → Hesaplama formüllerinde yayında bir sürüm varsa hesap ve doğrulamalar onunla yapılır
 * (ilk tanım app/tools/bagkurprimi/formul.json; oranlar ve sınırlar $p'den girdi olarak verilir); yoksa ya da formül
 * hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /** @return array{taban: float, tavan: float, myo: float, gss: float, kv: float, indirim: float, istege: float, istegeGss: float} */
    public static function params(): array
    {
        $f = static fn (string $k, string $d): float => (float) str_replace(',', '.', Tax::get($k, $d));
        return [
            'taban' => Tax::float('asgari_ucret_brut'),
            'tavan' => Tax::sgkCeiling(),
            'myo' => $f('bagkur_myo_orani', '21'),
            'gss' => $f('bagkur_gss_orani', '12.5'),
            'kv' => $f('bagkur_kisa_vade_orani', '2.25'),
            'indirim' => $f('bagkur_indirim_puani', '5'),
            'istege' => $f('bagkur_istege_orani', '33'),
            'istegeGss' => $f('bagkur_istege_gss_orani', '12'),
        ];
    }

    /**
     * @param string $statu 'zorunlu' (4/b) | 'istege' (isteğe bağlı sigorta)
     * @param array{taban: float, tavan: float, myo: float, gss: float, kv: float, indirim: float, istege: float, istegeGss: float} $p
     * @return array<string, mixed>
     */
    public static function hesapla(float $kazanc, int $ay, string $statu, bool $indirim, array $p): array
    {
        $f = Arac::sayilar('bagkurprimi', ['kazanc' => $kazanc, 'ay' => $ay, 'statu' => $statu, 'indirimli' => $indirim ? 1 : 0,
            'taban' => $p['taban'], 'tavan' => $p['tavan'], 'myo' => $p['myo'], 'gss' => $p['gss'], 'kv' => $p['kv'],
            'indirim_puani' => $p['indirim'], 'istege' => $p['istege'], 'istege_gss' => $p['istegeGss']],
            ['pek', 'altinda', 'ustunde', 'oran', 'odemeOrani', 'myo', 'gss', 'kv', 'toplam', 'indirim', 'aylik', 'yillik', 'yillikIndirim']);
        if ($f !== null) {
            return [
                'statu' => $statu, 'pek' => $f['pek'], 'altinda' => $f['altinda'] !== 0.0, 'ustunde' => $f['ustunde'] !== 0.0,
                'oran' => $f['oran'], 'odemeOrani' => $f['odemeOrani'], 'myo' => $f['myo'], 'gss' => $f['gss'], 'kv' => $f['kv'],
                'toplam' => $f['toplam'], 'indirim' => $f['indirim'], 'aylik' => $f['aylik'], 'ay' => $ay,
                'yillik' => $f['yillik'], 'yillikIndirim' => $f['yillikIndirim'],
            ];
        }
        if (!is_finite($kazanc) || $kazanc <= 0 || $kazanc > 1e9) {
            throw new \InvalidArgumentException('Prime esas kazancı girin (0\'dan büyük olmalı).');
        }
        if ($ay < 1 || $ay > 12) {
            throw new \InvalidArgumentException('Ay sayısı 1 ile 12 arasında olmalıdır.');
        }
        if (!in_array($statu, ['zorunlu', 'istege'], true)) {
            throw new \InvalidArgumentException('Sigortalılık türünü seçin: zorunlu Bağ-Kur (4/b) ya da isteğe bağlı sigorta.');
        }
        $altinda = $kazanc < $p['taban'];
        $ustunde = $kazanc > $p['tavan'];
        $pek = min(max($kazanc, $p['taban']), $p['tavan']);
        if ($statu === 'zorunlu') {
            $oran = $p['myo'] + $p['gss'] + $p['kv'];
            $myo = Num::round2($pek * $p['myo'] / 100);
            $gss = Num::round2($pek * $p['gss'] / 100);
            $kv = Num::round2($pek * $p['kv'] / 100);
            $ind = $indirim ? Num::round2($pek * $p['indirim'] / 100) : 0.0;
        } else {
            $oran = $p['istege'];
            $myo = Num::round2($pek * ($p['istege'] - $p['istegeGss']) / 100);
            $gss = Num::round2($pek * $p['istegeGss'] / 100);
            $kv = 0.0;
            $ind = 0.0;
            $indirim = false;
        }
        $toplam = Num::round2($pek * $oran / 100);
        $aylik = Num::round2($toplam - $ind);
        return [
            'statu' => $statu,
            'pek' => Num::round2($pek),
            'altinda' => $altinda,
            'ustunde' => $ustunde,
            'oran' => $oran,
            'odemeOrani' => $indirim ? $oran - $p['indirim'] : $oran,
            'myo' => $myo,
            'gss' => $gss,
            'kv' => $kv,
            'toplam' => $toplam,
            'indirim' => $ind,
            'aylik' => $aylik,
            'ay' => $ay,
            'yillik' => Num::round2($aylik * $ay),
            'yillikIndirim' => Num::round2($ind * $ay),
        ];
    }
}
