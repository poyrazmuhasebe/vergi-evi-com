<?php
declare(strict_types=1);

/**
 * SGK asgari işçilik hesaplama aracı (özel nitelikteki inşaat ve ihale işleri; 5510 md. 85, SSİY md. 110–112). Kişisel veri yok.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken yayındaki formül anında hesaplar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Asgariiscilik\Calculator;

return [
    'module' => 'asgariiscilik',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (Calculator::alanlar() as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:asgariiscilik/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan'));
    },
];
