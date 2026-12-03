<?php
declare(strict_types=1);

/**
 * Kâr Marjı Hesaplama aracı: maliyet ↔ satış fiyatı, kâr marjı ↔ kâr oranı (markup), KDV dahil/hariç.
 * JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken aynı formül anında çalışır.
 * Girdi okuma ve doğrulama Calculator::sorgu'dadır (dev/tests/karmarji.php ile test edilir).
 * Genel KDV oranı ortak parametreden (kdv_genel) gelir.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Karmarji\Calculator;

return [
    'module' => 'karmarji',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['mod', 'maliyet', 'satis', 'yuzde', 'kdv', 'oran'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu] = Calculator::sorgu($q);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:karmarji/index', $data + compact('in', 'sonuc', 'hata'));
    },
];
