<?php
declare(strict_types=1);

/**
 * Serbest Meslek Makbuzu hesaplama aracı. JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır
 * (Calculator::form); JS açıkken aynı formül ve aynı hata metinleri (views/index.php) anında çalışır.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Smm\Calculator;

return [
    'module' => 'smm',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = [
            'stopaj' => Tax::float('stopaj_smm'),
            'kdv' => Tax::float('kdv_genel'),
            'yil' => (string) \App\Core\BaslikYili::aracYili($tool['slug']),
        ];
        $kdvSecenek = Calculator::KDV_SECENEK;
        $q = [];
        foreach (['yon', 'tutar', 'kdv', 'stopajsiz', 'oran'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata] = Calculator::form($q, (float) $p['stopaj'], (int) $p['kdv']);
        if ($in['tutar'] !== '') {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:smm/index', $data + compact('p', 'in', 'kdvSecenek', 'sonuc', 'hata'));
    },
];
