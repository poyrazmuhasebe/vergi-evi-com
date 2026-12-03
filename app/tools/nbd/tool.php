<?php
declare(strict_types=1);

/**
 * Net Bugünkü Değer ve İç Verim Oranı Hesaplama aracı. JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır)
 * ve Calculator::form ile sunucuda hesaplanır; JS açıkken aynı hesap assets/js/tools/nbd.js içinde anında çalışır.
 * Yasal parametre kullanmaz.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Nbd\Calculator;

return [
    'module' => 'nbd',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (Calculator::ALANLAR as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::form($q);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:nbd/index', $data + compact('in', 'sonuc', 'hata'));
    },
];
