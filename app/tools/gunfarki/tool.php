<?php
declare(strict_types=1);

/**
 * Tarih ve Gün Farkı Hesaplama aracı. Yasal parametre kullanmaz. JS kapalıyken form POST ile gönderilir ve sonuç
 * sunucuda hesaplanır; JS açıkken assets/js/tools/gunfarki.js aynı hesabı anında yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Gunfarki\Calculator;

return [
    'module' => 'gunfarki',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['mod', 'bas', 'bit', 'dahil', 'tarih', 'yon', 'miktar', 'birim'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:gunfarki/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan'));
    },
];
