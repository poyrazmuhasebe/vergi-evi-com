<?php
declare(strict_types=1);

/**
 * Mazeret izni hesaplama aracı (4857 ek md. 2; 657 md. 104). Kişisel veri yok (gömülebilir). Resmî tatiller İş Günü aracının
 * tatil motoruyla (App\Tools\Isgunu\Calculator::tatiller, dinî bayramlar isgunu_dini_bayramlar) üretilir. JS kapalıyken form POST ile
 * gönderilir ve sonuç sunucuda hesaplanır; JS açıkken yayındaki formül (assets/js/tools/mazeretizni.js) anında hesaplar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Mazeretizni\Calculator;

return [
    'module' => 'mazeretizni',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (Calculator::ALANLAR as $k) {
            $q[$k] = $req->query($k);
        }
        $bayramlar = Calculator::bayramlar();
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $bayramlar);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:mazeretizni/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan', 'bayramlar'));
    },
];
