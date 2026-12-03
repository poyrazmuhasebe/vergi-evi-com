<?php
declare(strict_types=1);

/**
 * YMM Tasdik Ücreti Hesaplama (2026 SM/SMMM/YMM Asgari Ücret Tarifesi, Ek-3): tam tasdik, KDV iadesi ve maktu kalemler.
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/ymmtasdik.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Ymmtasdik\Calculator;

return [
    'module' => 'ymmtasdik',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['kip', 'matrah', 'mukellef', 'insaat', 'ay', 'hasilat', 'gayrifaal', 'il', 'il_indirim', 'nispi_indirim', 'sozlesmesiz', 'raporsuz',
            'kalem', 'adet', 'stopaj'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($r['dolu']) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:ymmtasdik/index', $data + $r);
    },
];
