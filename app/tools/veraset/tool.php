<?php
declare(strict_types=1);

/**
 * Veraset ve İntikal Vergisi Hesaplama (7338 s.K.). JS kapalıyken form POST ile gönderilir (girdiler adres satırına yazılmaz)
 * ve sonuç sunucuda Calculator::form ile hesaplanır; JS açıkken aynı hesap assets/js/tools/veraset.js içinde anında çalışır.
 * İstisnalar ve tarife Yıllık Parametreler'den (veraset_*) okunur.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Veraset\Calculator;

return [
    'module' => 'veraset',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::params();
        $q = [];
        foreach (['tur', 'yakinlik_v', 'yakinlik_i', 'deger', 'borc', 'gvk20d'] as $k) {
            $q[$k] = $req->str($k);
        }
        $q = array_filter($q, static fn (string $v): bool => $v !== '');
        $f = Calculator::form($q, $p);
        if ($f['girdi']) {
            $data['seo']->robots = 'noindex,follow';
        }
        $yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
        View::display('tool:veraset/index', $data + $f + compact('p', 'yil'));
    },
];
