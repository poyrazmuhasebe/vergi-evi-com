<?php
declare(strict_types=1);

/**
 * Kısa çalışma ödeneği (4447 ek md. 2). JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır;
 * JS açıkken assets/js/tools/kisacalisma.js aynı formülle anında çalışır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Kisacalisma\KisaCalisma;

return [
    'module' => 'kisacalisma',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static function (string $k, string $d = '') use ($req): string {
            $v = $req->query($k);
            return is_string($v) ? mb_substr(trim($v), 0, 40) : $d;
        };
        $in = [
            'kazanc' => $q('kazanc'), 'prim' => $q('prim'), 'normal' => $q('normal', '45'), 'kisa' => $q('kisa', '0'),
            'ay' => $q('ay', '3'), 'prim3' => $q('prim3'), 'hizmet' => $q('hizmet') === 'hayir' ? 'hayir' : 'evet',
        ];
        $p = KisaCalisma::params();
        $sonuc = null;
        $hata = null;
        $hataAlan = null;
        if ($in['kazanc'] !== '' || $in['prim'] !== '') {
            try {
                $sayi = static function (string $k) use ($in, &$hataAlan): ?float {
                    $x = Num::parse($in[$k]);
                    if ($x !== null && is_nan($x)) {
                        $hataAlan = $k;
                        throw new InvalidArgumentException('Tutar, gün ve saatleri yalnızca rakam ve ondalık için virgülle girin (ör. 480.000,00).');
                    }
                    return $x;
                };
                $tam = static function (string $k, string $m) use ($sayi, &$hataAlan): ?int {
                    $x = $sayi($k);
                    if ($x !== null && (floor($x) !== $x || $x < 0 || $x > 10000)) {
                        $hataAlan = $k;
                        throw new InvalidArgumentException($m);
                    }
                    return $x === null ? null : (int) $x;
                };
                $kazanc = $sayi('kazanc');
                if ($kazanc === null) {
                    $hataAlan = 'kazanc';
                    throw new InvalidArgumentException('Son 12 ayın prime esas kazanç toplamını girin (0\'dan büyük olmalı).');
                }
                $prim = $tam('prim', 'Son 12 aydaki prim gün sayısı 1 ile 360 arasında tam sayı olmalıdır.') ?? 0;
                $normal = $sayi('normal') ?? 0.0;
                $kisa = $sayi('kisa') ?? 0.0;
                $ay = $tam('ay', 'Kısa çalışma süresi 1 ile ' . $p['uzatmaAy'] . ' ay arasında olmalıdır.') ?? 0;
                $prim3 = $tam('prim3', 'Son 3 yıldaki prim gün sayısı 0 ile 1.080 arasında olmalıdır.');
                $sonuc = KisaCalisma::hesapla($kazanc, $prim, $normal, $kisa, $ay, $prim3, $in['hizmet'] === 'evet', $p);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                $hataAlan ??= match (true) {
                    str_starts_with($hata, 'Son 12 ayın') => 'kazanc',
                    str_starts_with($hata, 'Son 12 aydaki') => 'prim',
                    str_starts_with($hata, 'Normal haftalık') => 'normal',
                    str_starts_with($hata, 'Kısa çalışmadaki') => 'kisa',
                    str_starts_with($hata, 'Kısa çalışma süresi') => 'ay',
                    str_starts_with($hata, 'Son 3 yıldaki') => 'prim3',
                    default => null,
                };
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kisacalisma/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
