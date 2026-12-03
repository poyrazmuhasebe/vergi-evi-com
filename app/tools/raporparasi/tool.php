<?php
declare(strict_types=1);

/**
 * Rapor parası (geçici iş göremezlik ödeneği; 5510 md. 17, 18). JS kapalıyken form POST ile gönderilir ve sonuç sunucuda
 * hesaplanır; JS açıkken aynı formül assets/js/tools/raporparasi.js ile anında çalışır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Raporparasi\RaporParasi;

return [
    'module' => 'raporparasi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static function (string $k, string $d = '') use ($req): string {
            $v = $req->query($k);
            return is_string($v) ? mb_substr(trim($v), 0, 40) : $d;
        };
        $tur = $q('tur', 'hastalik');
        $in = [
            'tur' => isset(RaporParasi::TURLER[$tur]) ? $tur : 'hastalik',
            'kazanc' => $q('kazanc'), 'prim' => $q('prim'), 'yatarak' => $q('yatarak'), 'ayakta' => $q('ayakta'),
            'baslangic' => $q('baslangic') === 'yatarak' ? 'yatarak' : 'ayakta',
            'gebelik' => $q('gebelik') === 'cogul' ? 'cogul' : 'tekil',
        ];
        $p = RaporParasi::params();
        $sonuc = null;
        $hata = null;
        $hataAlan = null;
        if ($in['kazanc'] !== '' || $in['prim'] !== '') {
            try {
                $sayi = static function (string $k, string $mesaj) use ($in, &$hataAlan): ?float {
                    $x = Num::parse($in[$k]);
                    if ($x !== null && is_nan($x)) {
                        $hataAlan = $k;
                        throw new InvalidArgumentException($mesaj);
                    }
                    return $x;
                };
                $kazanc = $sayi('kazanc', 'Kazancı yalnızca rakam ve ondalık için virgülle girin (ör. 540.000,00).');
                if ($kazanc === null) {
                    $hataAlan = 'kazanc';
                    throw new InvalidArgumentException('Son 12 ayın prime esas kazanç toplamını girin (0\'dan büyük olmalı).');
                }
                $tam = static function (string $k, string $mesaj) use ($sayi, &$hataAlan): int {
                    $x = $sayi($k, $mesaj) ?? 0.0;
                    if (floor($x) !== $x || $x < 0 || $x > 999) {
                        $hataAlan = $k;
                        throw new InvalidArgumentException($mesaj);
                    }
                    return (int) $x;
                };
                $prim = $tam('prim', 'Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.');
                $yat = $in['tur'] === 'analik' ? 0 : $tam('yatarak', 'Rapor gün sayıları 0 ile 999 arasında tam sayı olmalıdır.');
                $aya = $in['tur'] === 'analik' ? 0 : $tam('ayakta', 'Rapor gün sayıları 0 ile 999 arasında tam sayı olmalıdır.');
                $sonuc = RaporParasi::hesapla($in['tur'], $kazanc, $prim, $yat, $aya, $in['baslangic'], $in['gebelik'] === 'cogul', $p);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                $hataAlan ??= match (true) {
                    str_starts_with($hata, 'Son 12 ayın') => 'kazanc',
                    str_starts_with($hata, 'Son 12 aydaki') => 'prim',
                    str_starts_with($hata, 'Yatarak ya da'), str_starts_with($hata, 'Rapor gün') => ['yatarak', 'ayakta'],
                    default => null,
                };
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:raporparasi/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
