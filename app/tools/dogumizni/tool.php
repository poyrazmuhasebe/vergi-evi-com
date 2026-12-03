<?php
declare(strict_types=1);

/**
 * Doğum (analık) izni hesaplama aracı (4857 md. 74; 5510 md. 18; 7578 s.K.). Kişisel veri yok (gömülebilir).
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken yayındaki formül anında hesaplar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Dogumizni\Calculator;

return [
    'module' => 'dogumizni',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (Calculator::ALANLAR as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:dogumizni/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan'));
    },
];
