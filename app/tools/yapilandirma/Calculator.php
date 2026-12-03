<?php
declare(strict_types=1);

namespace App\Tools\Yapilandirma;

use App\Core\Formul\Arac;

/**
 * Vergi / SGK borcu yapılandırma senaryo hesabı.
 *
 * Geçmiş yapılandırma kanunlarındaki yöntem (7326 ve 7440 sayılı Kanunlar md. 9):
 *   - Fer'i alacaklar (gecikme zammı / faizi) yerine asıl borç × Yİ-ÜFE güncelleme oranı hesaplanır.
 *   - Yapılandırılmış tutar = asıl borç + güncelleme tutarı.
 *   - Peşin ödemede katsayı uygulanmaz; seçilen tabandan (Yİ-ÜFE tutarı ya da yapılandırılmış toplam) indirim yapılır.
 *   - 7326'da ilk taksit süresinde ödenip kalanın tamamı ikinci taksit süresinde ödenirse Yİ-ÜFE tutarından ayrıca %50
 *     indirim yapılır (isteğe bağlı oran); bu tutara katsayı uygulanmaz (7326 s.K. md. 9/3-b).
 *   - Taksitli ödemede yapılandırılmış tutar, taksit sayısına ait katsayıyla çarpılır ve taksit sayısına bölünür.
 * Hazır senaryoların katsayıları "yapilandirma_senaryolar" parametresinde (JSON) tutulur. Aynı formül görünüm betiğinde
 * birebir tekrarlanır (app/tools/yapilandirma/views/index.php).
 *
 * Formül sistemi: yayında bir sürüm varsa hesap onunla yapılır (ilk tanım app/tools/yapilandirma/formul.json; en çok SATIR
 * taksit seçeneği); yoksa ya da formül hata verirse aşağıdaki kod (yedek) çalışır.
 */
final class Calculator
{
    /** meta.php'deki "yapilandirma_senaryolar" varsayılanıyla aynı (parametre okunamazsa kullanılır). */
    public const SENARYOLAR = '{"7440":{"ad":"7440 sayılı Kanun md. 9 (2023)","aralik":"aylık","pesin":90,"baz":"guncelleme","iki":0,"taksit":[[12,1.09],[18,1.135],[24,1.18],[36,1.27],[48,1.36]]},'
        . '"7326":{"ad":"7326 sayılı Kanun md. 9 (2021)","aralik":"iki ayda bir","pesin":90,"baz":"guncelleme","iki":50,"taksit":[[6,1.09],[9,1.135],[12,1.18],[18,1.27]]}}';

    public const SATIR = 5;

    /**
     * Senaryo JSON'unu doğrular; geçersiz kayıtlar atlanır. Hiç geçerli kayıt yoksa varsayılan kullanılır.
     *
     * @return array<string, array{ad:string, aralik:string, pesin:float, baz:string, iki:float, taksit: array<int, array{0:int,1:float}>}>
     */
    public static function senaryolar(string $json): array
    {
        $parse = static function (string $j): array {
            $raw = json_decode($j, true);
            $out = [];
            foreach (is_array($raw) ? $raw : [] as $k => $s) {
                $k = (string) $k;
                if (!preg_match('/^[a-z0-9]{1,12}$/', $k) || $k === 'ozel' || !is_array($s) || !is_string($s['ad'] ?? null) || !is_array($s['taksit'] ?? null)) {
                    continue;
                }
                $taksit = [];
                foreach (array_slice($s['taksit'], 0, self::SATIR) as $t) {
                    if (is_array($t) && is_int($t[0] ?? null) && is_numeric($t[1] ?? null) && $t[0] >= 2 && $t[0] <= 120 && $t[1] >= 1 && $t[1] <= 10) {
                        $taksit[] = [$t[0], (float) $t[1]];
                    }
                }
                $pesin = is_numeric($s['pesin'] ?? null) ? (float) $s['pesin'] : -1;
                $iki = is_numeric($s['iki'] ?? 0) ? (float) ($s['iki'] ?? 0) : -1;
                if ($taksit === [] || $pesin < 0 || $pesin > 100 || $iki < 0 || $iki > 100) {
                    continue;
                }
                $out[$k] = [
                    'ad' => $s['ad'],
                    'aralik' => is_string($s['aralik'] ?? null) ? $s['aralik'] : '',
                    'pesin' => $pesin,
                    'baz' => ($s['baz'] ?? '') === 'toplam' ? 'toplam' : 'guncelleme',
                    'iki' => $iki,
                    'taksit' => $taksit,
                ];
            }
            return $out;
        };
        return $parse($json) ?: $parse(self::SENARYOLAR);
    }

    /**
     * @param array<int, array{0:int,1:float}> $secenekler [taksit sayısı, katsayı]
     * @param float $ikiOrani ilk iki taksit süresinde tamamı ödenirse indirim oranı (%; 0 = uygulanmaz)
     * @return array{mevcut: float, guncelleme: float, yapilandirilmis: float, pesinIndirim: float, pesin: float, pesinFark: float,
     *               iki: ?float, ikiFark: ?float,
     *               secenekler: array<int, array{n:int, katsayi:float, toplam:float, taksit:float, fark:float}>}
     * @throws \InvalidArgumentException
     */
    public static function hesapla(float $asil, float $fer, float $guncellemeOrani, float $pesinOrani, string $pesinBaz, array $secenekler, float $ikiOrani = 0.0): array
    {
        $f = self::formul($asil, $fer, $guncellemeOrani, $pesinOrani, $pesinBaz, $secenekler, $ikiOrani);
        if ($f !== null) {
            return $f;
        }
        if (!is_finite($asil) || $asil <= 0 || $asil > 1e13) {
            throw new \InvalidArgumentException('Asıl borç tutarını girin (0\'dan büyük olmalı).');
        }
        if (!is_finite($fer) || $fer < 0 || $fer > 1e13) {
            throw new \InvalidArgumentException('Mevcut gecikme zammı / faizi tutarı 0 veya daha büyük olmalıdır.');
        }
        if (!is_finite($guncellemeOrani) || $guncellemeOrani < 0 || $guncellemeOrani > 1000) {
            throw new \InvalidArgumentException('Yİ-ÜFE güncelleme oranı 0 ile 1000 arasında olmalıdır.');
        }
        if (!is_finite($pesinOrani) || $pesinOrani < 0 || $pesinOrani > 100) {
            throw new \InvalidArgumentException('Peşin indirim oranı 0 ile 100 arasında olmalıdır.');
        }
        $mevcut = $asil + $fer;
        $guncelleme = $asil * $guncellemeOrani / 100;
        $yap = $asil + $guncelleme;
        $indirim = ($pesinBaz === 'toplam' ? $yap : $guncelleme) * $pesinOrani / 100;
        $pesin = $yap - $indirim;
        // 7326: ilk taksit süresinde ödenip kalanın tamamı ikinci taksit süresinde ödenirse Yİ-ÜFE tutarından ayrıca %50
        // indirim. Bu tutara taksit katsayısı uygulanmaz (7326 s.K. md. 9/3-b: tamamının ilk iki taksit süresinde ödenmesi
        // hâlinde katsayı uygulanmaz; sonuçta data-iki-note notu gösterilir).
        $iki = $ikiOrani > 0 ? $yap - $guncelleme * $ikiOrani / 100 : null;
        $out = [];
        foreach ($secenekler as [$n, $k]) {
            if ($n < 2 || $n > 120) {
                throw new \InvalidArgumentException('Taksit sayısı 2 ile 120 arasında olmalıdır.');
            }
            if (!is_finite($k) || $k < 1 || $k > 10) {
                throw new \InvalidArgumentException('Taksit katsayısı 1 ile 10 arasında olmalıdır (ör. 1,09).');
            }
            $toplam = $yap * $k;
            $out[] = [
                'n' => $n,
                'katsayi' => $k,
                'toplam' => round($toplam, 2),
                'taksit' => round($toplam / $n, 2),
                'fark' => round($mevcut - $toplam, 2),
            ];
        }
        return [
            'mevcut' => round($mevcut, 2),
            'guncelleme' => round($guncelleme, 2),
            'yapilandirilmis' => round($yap, 2),
            'pesinIndirim' => round($indirim, 2),
            'pesin' => round($pesin, 2),
            'pesinFark' => round($mevcut - $pesin, 2),
            'iki' => $iki === null ? null : round($iki, 2),
            'ikiFark' => $iki === null ? null : round($mevcut - $iki, 2),
            'secenekler' => $out,
        ];
    }

    /**
     * Yayındaki formülle hesap (hesapla() ile aynı dönüş); formül yoksa/bozuksa ya da girdi formüle uygun değilse
     * (SATIR'dan çok seçenek, tam sayı olmayan taksit sayısı, sonlu olmayan "ilk iki taksit" oranı) null. Sonlu olmayan tutar/oranlar formüle −1 olarak
     * verilir (koddaki denetimle aynı hata metni ve sırası). Doğrulama hatası InvalidArgumentException olarak fırlar.
     * @param array<int, array{0:int,1:float}> $secenekler
     */
    private static function formul(float $asil, float $fer, float $guncellemeOrani, float $pesinOrani, string $pesinBaz, array $secenekler, float $ikiOrani): ?array
    {
        $secenekler = array_values($secenekler);
        if (count($secenekler) > self::SATIR || !is_finite($ikiOrani)
            || array_filter($secenekler, static fn ($s): bool => !is_array($s) || !is_int($s[0] ?? null) || !is_numeric($s[1] ?? null)) !== []) {
            return null;
        }
        $sn = static fn (int|float $x): float => is_finite((float) $x) ? (float) $x : -1.0;
        $girdi = ['asil_borc' => $sn($asil), 'gecikme_tutari' => $sn($fer), 'guncelleme_orani' => $sn($guncellemeOrani), 'pesin_orani' => $sn($pesinOrani),
            'pesin_baz' => $pesinBaz, 'iki_taksit_orani' => $ikiOrani, 'secenek_sayisi' => (float) count($secenekler)];
        $anahtar = ['mevcut', 'guncelleme', 'yapilandirilmis', 'pesinIndirim', 'pesin', 'pesinFark', 'iki', 'ikiFark'];
        for ($i = 1; $i <= self::SATIR; $i++) {
            $s = $secenekler[$i - 1] ?? [0, 0.0];
            $girdi["taksit_sayisi_{$i}"] = $sn($s[0]);
            $girdi["katsayi_{$i}"] = $sn($s[1]);
            if ($i <= count($secenekler)) {
                array_push($anahtar, "toplam_{$i}", "taksit_{$i}", "fark_{$i}");
            }
        }
        $f = Arac::sayilar('yapilandirma', $girdi, $anahtar);
        if ($f === null) {
            return null;
        }
        $out = [];
        foreach ($secenekler as $j => [$n, $k]) {
            $i = $j + 1;
            $out[] = ['n' => $n, 'katsayi' => $k, 'toplam' => $f["toplam_{$i}"], 'taksit' => $f["taksit_{$i}"], 'fark' => $f["fark_{$i}"]];
        }
        $iki = $ikiOrani > 0;
        return [
            'mevcut' => $f['mevcut'],
            'guncelleme' => $f['guncelleme'],
            'yapilandirilmis' => $f['yapilandirilmis'],
            'pesinIndirim' => $f['pesinIndirim'],
            'pesin' => $f['pesin'],
            'pesinFark' => $f['pesinFark'],
            'iki' => $iki ? $f['iki'] : null,
            'ikiFark' => $iki ? $f['ikiFark'] : null,
            'secenekler' => $out,
        ];
    }
}
