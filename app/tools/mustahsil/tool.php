<?php
declare(strict_types=1);

/**
 * Müstahsil Makbuzu Hesaplama aracı (VUK 235, GVK 94/11, 5510 md. 88/12, 5174 s.K.). JS kapalıyken form POST ile gönderilir
 * (çekirdek gövdeyi sorguya aktarır) ve Calculator::form ile sunucuda hesaplanır; JS açıkken aynı kural
 * assets/js/tools/mustahsil.js içinde anında çalışır. Stopaj oranları gider pusulası aracının parametresinden
 * (giderpusulasi_oranlar), SGK kesinti oranı mustahsil_sgk_kesinti_orani parametresinden okunur.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Mustahsil\Calculator;

return [
    'module' => 'mustahsil',
    'render' => static function (Request $req, array $tool, array $data): void {
        $oranlar = Calculator::oranlar(Tax::get('giderpusulasi_oranlar', ''));
        $sgkOran = Calculator::sgkOrani(Tax::get('mustahsil_sgk_kesinti_orani', '2'));
        $q = [];
        foreach (['tur', 'yon', 'tutar', 'sgk', 'borc', 'borsa', 'odeyen'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::form($q, $oranlar, $sgkOran);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:mustahsil/index', $data + compact('oranlar', 'sgkOran', 'in', 'sonuc', 'hata'));
    },
];
