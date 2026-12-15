<?php
declare(strict_types=1);

/**
 * Emlak Vergisi Hesaplama aracı (1319 sayılı Kanun). JS kapalıyken form POST ile gönderilir (girdiler adres satırına yazılmaz)
 * ve sonuç sunucuda Calculator::form ile hesaplanır; JS açıkken aynı kural assets/js/tools/emlak.js içinde anında çalışır.
 * Oranlar ve 2026 artış sınırı katsayısı Yıllık Parametreler'den (emlak_*) okunur.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Emlak\Calculator;

return [
    'module' => 'emlak',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $q = [];
        foreach (['tur', 'bs', 'yontem', 'deger', 'm2', 'birim', 'hisse', 'onceki', 'muaf'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::form($q, $p);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        $yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
        View::display('tool:emlak/index', $data + compact('p', 'in', 'sonuc', 'hata', 'yil'));
    },
];
