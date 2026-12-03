<?php
declare(strict_types=1);

/**
 * Tapu Harcı Hesaplama aracı (492 s. HK (4) sayılı tarife I-20/a). Harç oranı ve döner sermaye göstergesi Yıllık
 * Parametreler'den (tapuharci_*) okunur. JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır;
 * JS açıkken assets/js/tools/tapuharci.js aynı hesabı anında yapar.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Tapuharci\Calculator;

return [
    'module' => 'tapuharci',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $q = [];
        foreach (['bedel', 'evd', 'katsayi'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $p);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:tapuharci/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
