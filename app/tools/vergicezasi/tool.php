<?php
declare(strict_types=1);

/**
 * Vergi Cezası Hesaplama (VUK md. 339, 343, 344, 352, 353, 376, ek md. 1). JS kapalıyken form POST ile gönderilir (girdiler adres
 * satırına yazılmaz) ve sonuç sunucuda Calculator::form ile hesaplanır; JS açıkken aynı hesap assets/js/tools/vergicezasi.js
 * içinde anında çalışır. Ceza tutarları Yıllık Parametreler'den (vergicezasi_*) okunur.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Vergicezasi\Calculator;

return [
    'module' => 'vergicezasi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::params();
        $q = [];
        foreach (['mod', 'vergi', 'fiil', 'gec', 'kayitdisi', 'damga', 'tekerrur', 'onceki', 'grup', 'derece', 'adet', 'resen', 'bent', 'oadet', 'meblag', 'tespit', 'katsayi'] as $k) {
            $q[$k] = $req->str($k);
        }
        $q = array_filter($q, static fn (string $v): bool => $v !== '');
        $f = Calculator::form($q, $p);
        if ($f['girdi']) {
            $data['seo']->robots = 'noindex,follow';
        }
        $yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
        View::display('tool:vergicezasi/index', $data + $f + compact('p', 'yil'));
    },
];
