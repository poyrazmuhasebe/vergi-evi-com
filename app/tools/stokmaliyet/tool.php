<?php
declare(strict_types=1);

/**
 * Stok Maliyeti Hesaplama (VUK md. 274–275): hareketli ağırlıklı ortalama, dönem sonu ağırlıklı ortalama, FIFO. Parametresiz.
 * JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve sonuç sunucuda hesaplanır;
 * JS açıkken assets/js/tools/stokmaliyet.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Stokmaliyet\Calculator;

return [
    'module' => 'stokmaliyet',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['yontem', 'tarih', 'tur', 'miktar', 'birim'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        $r = Calculator::sorgu($q);
        if ($r['girdi']) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:stokmaliyet/index', $data + $r);
    },
];
