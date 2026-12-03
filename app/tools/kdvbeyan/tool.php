<?php
declare(strict_types=1);

/**
 * KDV Beyannamesi Hesaplama (ödenecek ve devreden KDV). KDV oranları Yıllık Parametreler → kdv_oranlari, tevkifat alt sınırı
 * kdvtevkifat_alt_sinir. JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/kdvbeyan.js
 * aynı hesabı yapar.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Kdvbeyan\Calculator;

return [
    'module' => 'kdvbeyan',
    'render' => static function (Request $req, array $tool, array $data): void {
        $oranlar = Tax::kdvOranlari();
        $alt = Num::parse(Tax::get('kdvtevkifat_alt_sinir', '12000'));
        $altSinir = $alt !== null && is_finite($alt) && $alt >= 0 ? $alt : 12000.0;
        $q = [];
        foreach ($oranlar as $o) {
            $q[Calculator::alanAdi($o)] = $req->query(Calculator::alanAdi($o));
        }
        foreach (['tm', 'to', 'tp', ...array_keys(Calculator::ALANLAR)] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $oranlar, $altSinir);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kdvbeyan/index', $data + compact('oranlar', 'altSinir', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
