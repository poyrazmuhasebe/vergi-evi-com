<?php
declare(strict_types=1);

/**
 * GSS primi hesaplama aracı (5510 md. 60/1-g, 80, 81/1-f; 10602 s. CK). Kişisel veri yok (gömülebilir). JS kapalıyken form POST ile
 * gönderilir ve sonuç sunucuda hesaplanır; JS açıkken yayındaki formül (assets/js/tools/gssprimi.js) anında hesaplar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Gssprimi\Calculator;

return [
    'module' => 'gssprimi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (Calculator::ALANLAR as $k) {
            $q[$k] = $req->query($k);
        }
        $tablo = Calculator::asgariTablosu();
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $tablo);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:gssprimi/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan', 'tablo'));
    },
];
