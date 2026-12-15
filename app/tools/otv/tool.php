<?php
declare(strict_types=1);

/**
 * ÖTV Hesaplama (Binek Araç) — 4760 s.K. (II) sayılı liste 87.03; motosiklet kipi (arac=motosiklet, mtip) 87.11 (otv_tarife_motosiklet). JS kapalıyken form POST ile gönderilir (girdiler adres
 * satırına yazılmaz) ve sonuç sunucuda Calculator::form ile hesaplanır; JS açıkken aynı hesap assets/js/tools/otv.js içinde
 * anında çalışır. Tarife (otv_tarife), asgari maktu ÖTV (otv_asgari_maktu + yıllık otv_asgari_maktu_tarihcesi; hesap tarihi = seçili dönem / bugün)
 * ve genel KDV oranı (kdv_genel) parametrelerden okunur.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Otv\Calculator;

return [
    'module' => 'otv',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::params();
        $q = [];
        foreach (['yon', 'arac', 'tip', 'mtip', 'cc', 'kw', 'fiyat'] as $k) {
            $q[$k] = $req->str($k);
        }
        $q = array_filter($q, static fn (string $v): bool => $v !== '');
        $f = Calculator::form($q, $p);
        if ($f['girdi']) {
            $data['seo']->robots = 'noindex,follow';
        }
        $yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
        View::display('tool:otv/index', $data + $f + compact('p', 'yil'));
    },
];
