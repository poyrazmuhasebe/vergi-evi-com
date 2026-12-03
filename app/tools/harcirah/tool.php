<?php
declare(strict_types=1);

/**
 * Harcırah (yurt içi geçici görev yolluğu; 6245 s.K.) ve özel sektör gündelik istisnası (GVK md. 24).
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/harcirah.js aynı formülle çalışır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\View;
use App\Tools\Harcirah\Harcirah;

return [
    'module' => 'harcirah',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static function (string $k, string $d = '') use ($req): string {
            $v = $req->query($k);
            return is_string($v) ? mb_substr(trim($v), 0, 40) : $d;
        };
        $grup = $q('grup', 'b5');
        $in = [
            'mod' => $q('mod') === 'ozel' ? 'ozel' : 'kamu',
            'grup' => isset(Harcirah::GRUPLAR[$grup]) ? $grup : 'b5',
            'gun' => $q('gun'), 'gece' => $q('gece'), 'otel' => $q('otel'), 'yol' => $q('yol'),
            'brut' => $q('brut'), 'odenen' => $q('odenen'),
        ];
        $p = Harcirah::params();
        $sonuc = null;
        $hata = null;
        $hataAlan = null;
        if ($in['gun'] !== '') {
            try {
                $sayi = static function (string $k) use ($in, &$hataAlan): float {
                    $x = Num::parse($in[$k]) ?? 0.0;
                    if (is_nan($x)) {
                        $hataAlan = $k;
                        throw new InvalidArgumentException('Tutar ve gün sayılarını yalnızca rakam ve ondalık için virgülle girin (ör. 1.500,00).');
                    }
                    return $x;
                };
                $tam = static function (string $k, string $m) use ($sayi, &$hataAlan): int {
                    $x = $sayi($k);
                    if (floor($x) !== $x || $x < 0 || $x > 1000) {
                        $hataAlan = $k;
                        throw new InvalidArgumentException($m);
                    }
                    return (int) $x;
                };
                if ($in['mod'] === 'kamu') {
                    $gun = $tam('gun', 'Görev gün sayısı 1 ile 180 arasında tam sayı olmalıdır.');
                    $gece = $tam('gece', 'Konaklama gecesi 0 ile görev gün sayısı arasında olmalıdır.');
                    $sonuc = Harcirah::kamu($in['grup'], $gun, $gece, $sayi('otel'), $sayi('yol'), $p);
                } else {
                    $gun = $tam('gun', 'Gündelik ödenen gün sayısı 1 ile 366 arasında tam sayı olmalıdır.');
                    $sonuc = Harcirah::ozel($sayi('brut'), $sayi('odenen'), $gun, $p);
                }
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                $hataAlan ??= match (true) {
                    str_starts_with($hata, 'Görev gün'), str_starts_with($hata, 'Gündelik ödenen') => 'gun',
                    str_starts_with($hata, 'Konaklama gecesi') => 'gece',
                    str_starts_with($hata, 'Gecelik') => 'otel',
                    str_starts_with($hata, 'Yol gideri') => 'yol',
                    str_starts_with($hata, 'Çalışanın brüt') => 'brut',
                    str_starts_with($hata, 'İşverenin ödediği') => 'odenen',
                    default => null,
                };
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:harcirah/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
