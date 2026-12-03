<?php
declare(strict_types=1);

/**
 * Vade Farkı Hesaplama aracı: basit faizle vade farkı, gün sayısı veya iki tarih, vade farkına KDV (KDVK md. 24/c),
 * vade farkı faturası tutarları. JS kapalıyken form POST ile gönderilir; JS açıkken aynı formül
 * assets/js/tools/vadefarki.js ile anında çalışır. Genel KDV oranı ortak parametreden (kdv_genel) gelir.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Vadefarki\Calculator;

return [
    'module' => 'vadefarki',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['tutar', 'oran', 'tip', 'sure', 'gun', 'vade', 'odeme', 'kdv', 'kdvoran'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu] = Calculator::sorgu($q);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:vadefarki/index', $data + compact('in', 'sonuc', 'hata'));
    },
];
