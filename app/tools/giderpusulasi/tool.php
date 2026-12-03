<?php
declare(strict_types=1);

/**
 * Gider Pusulası Hesaplama aracı (VUK 234, GVK 94). JS kapalıyken form POST ile gönderilir ve Calculator::form ile sunucuda
 * hesaplanır; JS açıkken aynı kural assets/js/tools/giderpusulasi.js içinde anında çalışır.
 * Oranlar Yıllık Parametreler'deki giderpusulasi_oranlar JSON'undan (yoksa 2009/14592 BKK varsayılanları) okunur.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Giderpusulasi\Calculator;

return [
    'module' => 'giderpusulasi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $oranlar = Calculator::oranlar(Tax::get('giderpusulasi_oranlar', ''));
        $q = [];
        foreach (['tur', 'yon', 'tutar', 'oran'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::form($q, $oranlar);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:giderpusulasi/index', $data + compact('oranlar', 'in', 'sonuc', 'hata'));
    },
];
