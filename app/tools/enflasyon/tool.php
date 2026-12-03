<?php
declare(strict_types=1);

/**
 * Enflasyon Hesaplama (paranın bugünkü değeri). TÜFE (enflasyon_tufe_tablosu) ve Yİ-ÜFE (yiufe_tablosu) aylık endeks tablolarıyla
 * çalışır. JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/enflasyon.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Enflasyon\Calculator;

return [
    'module' => 'enflasyon',
    'render' => static function (Request $req, array $tool, array $data): void {
        $tablolar = Calculator::tablolar();
        $q = [];
        foreach (['tutar', 'endeks', 'bas_ay', 'bas_yil', 'bit_ay', 'bit_yil', 'getiri'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu, 'bilgi' => $bilgi] = Calculator::sorgu($q, $tablolar);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:enflasyon/index', $data + compact('tablolar', 'in', 'sonuc', 'hata', 'hataAlan', 'bilgi'));
    },
];
