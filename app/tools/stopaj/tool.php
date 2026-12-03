<?php
declare(strict_types=1);

/**
 * Stopaj Hesaplama aracı (GVK 94 genel). JS kapalıyken form POST ile gönderilir ve Calculator::form ile sunucuda hesaplanır;
 * JS açıkken aynı kural assets/js/tools/stopaj.js içinde anında çalışır.
 * SMM ve kira oranları ortak parametrelerden (stopaj_smm, stopaj_kira), diğerleri stopaj_oranlar JSON'undan okunur.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Stopaj\Calculator;

return [
    'module' => 'stopaj',
    'render' => static function (Request $req, array $tool, array $data): void {
        $oranlar = Calculator::oranlar(Tax::get('stopaj_oranlar', ''), Tax::float('stopaj_smm'), Tax::float('stopaj_kira'));
        $kdvSecenek = array_merge(array_reverse(Tax::kdvOranlari()), [0]);
        $q = [];
        foreach (['tur', 'yon', 'tutar', 'oran', 'kdvli', 'kdv'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::form($q, $oranlar, $kdvSecenek);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:stopaj/index', $data + compact('oranlar', 'kdvSecenek', 'in', 'sonuc', 'hata'));
    },
];
