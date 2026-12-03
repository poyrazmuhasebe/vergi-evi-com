<?php
declare(strict_types=1);

/**
 * Harç Hesaplama (pasaport, sürücü belgesi, kimlik kartı, cep telefonu IMEI kaydı, yurt dışı çıkış harcı). Tutarlar Yıllık Parametreler'den (harc_*) okunur.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/harc.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Harc\Calculator;

return [
    'module' => 'harc',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $q = [];
        foreach (['belge', 'sure', 'muaf', 'cmuaf', 'islem', 'sinif', 'neden', 'adet'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu] = Calculator::sorgu($q, $p);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:harc/index', $data + compact('p', 'in', 'sonuc', 'hata'));
    },
];
