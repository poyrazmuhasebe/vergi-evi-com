<?php
declare(strict_types=1);

/**
 * Döviz Çevirici (TCMB kurlarıyla, tarihe göre) — bilgilendirme amaçlı.
 * JS kapalıyken form POST ile gönderilir; kur sunucuda TCMB'den alınır (App\Tools\Dovizcevirici\TcmbKur) ve sonuç SSR basılır.
 * JS açıkken assets/js/tools/dovizcevirici.js kurları aracın kendi adresinden (/araclar/{slug}/kur, JSON) alır ve aynı hesabı yapar;
 * tarayıcı TCMB'ye istek atmaz (CSP). Girdisiz sayfa açılışında TCMB'ye gidilmez.
 */

use App\Core\Request;
use App\Core\Router;
use App\Core\View;
use App\Tools\Dovizcevirici\Calculator;
use App\Tools\Dovizcevirici\TcmbKur;

return [
    'module' => 'dovizcevirici',
    'routes' => static function (Router $r, array $tool): void {
        $r->get('/kur', static fn (Request $q) => TcmbKur::jsonYanit($q));
    },
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['tarih', 'esas', 'tutar', 'kaynak', 'hedef', 'tur'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($q['tutar'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:dovizcevirici/index', $data + $r + ['bugun' => TcmbKur::bugun()]);
    },
];
