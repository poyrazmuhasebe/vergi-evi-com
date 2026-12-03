<?php
declare(strict_types=1);

/**
 * Başabaş Noktası Hesaplama aracı. JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve
 * Calculator::form ile sunucuda hesaplanır; JS açıkken aynı formül assets/js/tools/basabas.js içinde anında çalışır.
 * Yasal parametre kullanmaz.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Basabas\Calculator;

return [
    'module' => 'basabas',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (Calculator::ALANLAR as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::form($q);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:basabas/index', $data + compact('in', 'sonuc', 'hata'));
    },
];
