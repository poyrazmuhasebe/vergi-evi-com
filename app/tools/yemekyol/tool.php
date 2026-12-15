<?php
declare(strict_types=1);

/**
 * Yemek ve Yol İstisnası Hesaplama aracı (GVK 23/1-8 ve 23/1-10, 5510 md. 80). JS kapalıyken form POST ile gönderilir ve
 * Calculator::form ile sunucuda hesaplanır; JS açıkken aynı kural assets/js/tools/yemekyol.js içinde anında çalışır.
 * Günlük tutarlar Yıllık Parametreler'den (yemekyol_*), ücret damga oranı ortak parametreden okunur.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Yemekyol\Calculator;

return [
    'module' => 'yemekyol',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $q = [];
        foreach (['gun', 'yemekTur', 'yemek', 'yolTur', 'yol', 'sgkDonem', 'yolSgk', 'kartKdv'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::form($q, $p);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        $yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
        View::display('tool:yemekyol/index', $data + compact('p', 'in', 'sonuc', 'hata', 'yil'));
    },
];
