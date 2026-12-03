<?php
declare(strict_types=1);

/**
 * Basit ve Bileşik Faiz Hesaplama aracı. Yasal parametre kullanmaz; stopaj oranı kullanıcı girdisidir.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/faiz.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Faiz\Calculator;

return [
    'module' => 'faiz',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['anapara', 'oran', 'sure', 'birim', 'yontem', 'esas', 'kap', 'stopaj'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::sorgu($q);
        if ($q['anapara'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:faiz/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan'));
    },
];
