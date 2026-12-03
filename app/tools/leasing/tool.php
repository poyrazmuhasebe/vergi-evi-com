<?php
declare(strict_types=1);

/**
 * Leasing mi kredi mi? Net bugünkü değer karşılaştırması. Kredi taksit planı kredi aracının motoruyla (App\Tools\Kredi\Calculator::plan);
 * KKDF/BSMV ve tahsis BSMV'si Yıllık Parametreler'den. Leasing teklifi kullanıcı girdisidir. Kişisel veri yok (gömülebilir).
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken yayındaki formül anında hesaplar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Leasing\Calculator;

return [
    'module' => 'leasing',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (Calculator::ALANLAR as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:leasing/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan'));
    },
];
