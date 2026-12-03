<?php
declare(strict_types=1);

/**
 * Zam ve İndirim Hesaplama aracı. Yasal parametre kullanmaz. JS kapalıyken form POST ile gönderilir ve sonuç
 * sunucuda hesaplanır; JS açıkken assets/js/tools/zam.js aynı hesabı anında yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Zam\Calculator;

return [
    'module' => 'zam',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['mod', 'tutar', 'o1', 'o2', 'o3', 'o4', 'o5', 'eski', 'yeni', 'son', 'oran', 'yon'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:zam/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan'));
    },
];
