<?php
declare(strict_types=1);

/**
 * Engellilik İndirimi Hesaplama aracı (GVK md. 31). JS kapalıyken form POST ile gönderilir ve Calculator::form ile sunucuda
 * hesaplanır; JS açıkken aynı hesap assets/js/tools/engelli.js içinde anında çalışır.
 * Derece tutarları Yıllık Parametreler'deki engelli_indirim_tutarlari JSON'undan okunur.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Engelli\Calculator;

return [
    'module' => 'engelli',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::params();
        $q = [];
        foreach (array_merge(['mod', 'brut', 'derece', 'baslangic'], array_map(static fn (int $i): string => 'b' . $i, range(1, 12))) as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::form($q, $p);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:engelli/index', $data + compact('p', 'in', 'sonuc', 'hata'));
    },
];
