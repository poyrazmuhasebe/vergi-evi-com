<?php
declare(strict_types=1);

/**
 * Kredi Hesaplama ve Ödeme Planı aracı (eşit taksit; kip: eşit anaparalı ve balon ödemeli plan). KKDF ve BSMV ortak kredi parametrelerinden (kkdf_*, bsmv_*;
 * Tax::kreditVergileri ile aynı), tahsis ücreti sınırı kredi_tahsis_binde parametresinden okunur. JS kapalıyken form POST ile gönderilir ve plan sunucuda hesaplanır; JS açıkken
 * assets/js/tools/kredi.js aynı hesabı anında yapar.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Kredi\Calculator;

return [
    'module' => 'kredi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $q = [];
        foreach (['tutar', 'oran', 'vade', 'tur', 'kkdf', 'bsmv', 'tahsis', 'tahsis_bsmv', 'plan', 'balon', 'konut_var'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $p);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kredi/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
