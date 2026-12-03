<?php
declare(strict_types=1);

/**
 * Yüzde Hesaplama aracı: bir sayının yüzdesi, oran, yüzde değişim, yüzde ekleme/çıkarma ve asıl değeri bulma.
 * JS kapalıyken form POST ile gönderilir; JS açıkken aynı formül assets/js/tools/yuzde.js ile anında çalışır.
 * Yasal parametre kullanmaz.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Yuzde\Calculator;

return [
    'module' => 'yuzde',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['mod', 'a', 'b', 'yon'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu] = Calculator::sorgu($q);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:yuzde/index', $data + compact('in', 'sonuc', 'hata'));
    },
];
