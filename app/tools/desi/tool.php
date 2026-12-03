<?php
declare(strict_types=1);

/**
 * Desi (kargo hacim ağırlığı) hesaplama aracı. Resmî standart yoktur: bölen ve yuvarlama kullanıcı seçimidir (yaygın bölenler
 * Yıllık Parametreler → desi_bolen_secenekleri). Kişisel veri yok (gömülebilir). JS kapalıyken form POST ile gönderilir ve sonuç
 * sunucuda hesaplanır; JS açıkken yayındaki formül (assets/js/tools/desi.js) anında hesaplar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Desi\Calculator;

return [
    'module' => 'desi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (Calculator::ALANLAR as $k) {
            $q[$k] = $req->query($k);
        }
        $secenekler = Calculator::secenekler();
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $secenekler);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:desi/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan', 'secenekler'));
    },
];
