<?php
declare(strict_types=1);

/**
 * Mevduat Faizi Hesaplama aracı. Stopaj oranları Yıllık Parametreler'den (mevduat_stopaj_*) okunur.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/mevduat.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Mevduat\Calculator;

return [
    'module' => 'mevduat',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $q = [];
        foreach (['tutar', 'oran', 'gun', 'tur', 'dilim', 'stopaj'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $p);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:mevduat/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
