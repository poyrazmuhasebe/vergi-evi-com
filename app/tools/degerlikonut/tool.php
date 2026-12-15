<?php
declare(strict_types=1);

/**
 * Değerli Konut Vergisi Hesaplama (1319 s.K. md. 42–47). JS kapalıyken form POST ile gönderilir (girdiler adres satırına
 * yazılmaz) ve sonuç sunucuda Calculator::form ile hesaplanır; JS açıkken aynı hesap assets/js/tools/degerlikonut.js içinde
 * anında çalışır. Alt sınır, dilim sınırları ve oranlar Yıllık Parametreler'den (degerlikonut_*) okunur.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Degerlikonut\Calculator;

return [
    'module' => 'degerlikonut',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::params();
        $q = ['muafiyet' => $req->str('muafiyet', '1')];
        for ($i = 1; $i <= Calculator::SATIR; $i++) {
            $q['deger_' . $i] = $req->str('deger_' . $i);
            $q['hisse_' . $i] = $req->str('hisse_' . $i);
            $q['onceki_' . $i] = $req->str('onceki_' . $i);
        }
        $f = Calculator::form($q, $p);
        if ($f['girdi']) {
            $data['seo']->robots = 'noindex,follow';
        }
        $yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
        View::display('tool:degerlikonut/index', $data + $f + compact('p', 'yil'));
    },
];
