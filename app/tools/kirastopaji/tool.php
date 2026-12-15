<?php
declare(strict_types=1);

/**
 * Kira stopajı hesaplama aracı (işyeri kirası, GVK 94/5-a). JS kapalıyken GET ile sunucuda hesaplanır
 * (Calculator::form); JS açıkken aynı formül ve aynı hata metinleri (views/index.php) anında çalışır.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Kirastopaji\Calculator;

return [
    'module' => 'kirastopaji',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = ['stopaj' => Tax::float('stopaj_kira'), 'yil' => (string) \App\Core\BaslikYili::aracYili($tool['slug'])];
        $q = [];
        foreach (['yon', 'tutar', 'ay', 'oran'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata] = Calculator::form($q, (float) $p['stopaj']);
        if ($in['tutar'] !== '') {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kirastopaji/index', $data + compact('p', 'in', 'sonuc', 'hata'));
    },
];
