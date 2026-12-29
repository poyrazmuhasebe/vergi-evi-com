<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Ana sayfadaki "Güncel temel değerler" bandının dört kutusu: brüt asgari ücret, aylık gecikme zammı, kıdem tazminatı tavanı,
 * SGK prime esas kazanç üst sınırı.
 *
 * Varsayılan kaynak yürürlükteki parametrelerdir (Tax; bugünün tarihiyle). Böylece yeni yılın asgari ücreti, tavanı ya da yeni
 * gecikme zammı dönemi yayına alındığı istekte bant da değişir ve elle güncellenmesi unutulan eski tutar "güncel" diye kalmaz.
 * Etiketteki yıl değerin ait olduğu yıldır (BaslikYili::degerYili): yeni yılın tutarı girilmeden yıl ilerlemez.
 *
 * Elle girilen ayarlar (fact_N_value / fact_N_label) iki durumda kullanılır:
 *  - Site Ayarları'nda home_facts_elle = 1 ise dört kutunun hepsi ayarlardan gelir (otomatik değerler devre dışı);
 *  - otomatik değer üretilemeyen kutu (parametre boş/bozuk ya da okuma hatası) o kutunun ayarına düşer.
 * Ayar metninde oran kartı yer tutucuları ({{asgari:brut}} vb., CardValue::fill) kullanılabilir; çözülemezse kod varsayılanı basılır
 * (sayfada çiğ yer tutucu görünmez).
 */
final class TemelDegerler
{
    /** Ayar satırı yoksa kullanılan metinler (dev/seed-data.php ile aynı). */
    private const AYAR_VARSAYILAN = [
        1 => ['33.030,00 TL', '2026 brüt asgari ücret'],
        2 => ['%3,2', 'Aylık gecikme zammı oranı'],
        3 => ['73.729,87 TL', 'Kıdem tazminatı tavanı (Temmuz–Aralık 2026)'],
        4 => ['297.270,00 TL', 'SGK prime esas kazanç üst sınırı'],
    ];

    /** @return list<array{deger: string, etiket: string, kaynak: string}> kaynak: 'parametre' ya da 'ayar' */
    public static function liste(): array
    {
        $oto = Settings::get('home_facts_elle') === '1' ? [] : self::otomatik();
        $out = [];
        foreach (self::AYAR_VARSAYILAN as $i => [$deger, $etiket]) {
            $out[] = $oto[$i] ?? ['deger' => self::ayar('fact_' . $i . '_value', $deger), 'etiket' => self::ayar('fact_' . $i . '_label', $etiket), 'kaynak' => 'ayar'];
        }
        return $out;
    }

    /** @return array<int, array{deger: string, etiket: string, kaynak: string}> üretilebilen kutular (sıra no => kutu) */
    public static function otomatik(): array
    {
        $out = [];
        $kutu = static function (int $i, callable $fn) use (&$out): void {
            try {
                $r = $fn();
            } catch (\Throwable) {
                $r = null;
            }
            if (is_array($r)) {
                $out[$i] = ['deger' => $r[0], 'etiket' => $r[1], 'kaynak' => 'parametre'];
            }
        };
        $bugun = Saat::bugun();
        $asgariYili = static fn (): int => BaslikYili::degerYili(['asgari-ucret']);
        $kutu(1, static function () use ($asgariYili): ?array {
            $a = Tax::float('asgari_ucret_brut');
            return $a > 0 ? [Num::tl($a) . ' TL', $asgariYili() . ' brüt asgari ücret' . self::yeniYil(static fn (): float => Tax::float('asgari_ucret_brut'))] : null;
        });
        $kutu(2, static function (): ?array {
            $g = Tax::float('gecikme_zammi_aylik');
            return $g > 0 ? ['%' . Num::format($g), 'Aylık gecikme zammı oranı'] : null;
        });
        $kutu(3, static function () use ($bugun): ?array {
            $t = Tax::severanceCeiling($bugun);
            if ($t <= 0) {
                return null;
            }
            // Tavanın yürürlüğe girdiği gün: tablonun bugüne kadarki son satırı (yalnız temel değer varsa temel yılın 1 Ocak'ı)
            $bas = sprintf('%04d-01-01', Tax::baseYear());
            foreach (Tax::severanceTable() as [$from]) {
                if ($from !== '1900-01-01' && $from <= $bugun->format('Y-m-d')) {
                    $bas = $from;
                }
            }
            $yari = (int) substr($bas, 5, 2) >= 7 ? 'Temmuz–Aralık' : 'Ocak–Haziran';
            return [Num::tl($t) . ' TL', 'Kıdem tazminatı tavanı (' . $yari . ' ' . substr($bas, 0, 4) . ')'];
        });
        $kutu(4, static function () use ($asgariYili): ?array {
            $s = Tax::sgkCeiling();
            return $s > 0 ? [Num::tl($s) . ' TL', $asgariYili() . ' SGK prime esas kazanç üst sınırı' . self::yeniYil(static fn (): float => Tax::sgkCeiling())] : null;
        });
        return $out;
    }

    /** Yeni yılın asgari ücreti açıklanmış ama dönemi yayına alınmamışsa etikete eklenen tutar ("; 2027 (açıklandı): 42.966,00 TL"); yoksa boş. */
    private static function yeniYil(callable $tutar): string
    {
        $yil = YeniYil::bekleyenYil('asgari_ucret_brut');
        return $yil === null ? '' : '; ' . $yil . ' (açıklandı): ' . Num::tl((float) YeniYil::bekleyenle($yil, $tutar)) . ' TL';
    }

    private static function ayar(string $key, string $varsayilan): string
    {
        $v = (string) Settings::get($key, $varsayilan);
        return str_contains($v, '{{') ? (CardValue::fill($v) ?? $varsayilan) : $v;
    }
}
