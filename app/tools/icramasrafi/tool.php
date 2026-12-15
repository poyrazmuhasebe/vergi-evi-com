<?php
declare(strict_types=1);

/**
 * İcra Masrafı Hesaplama aracı. Harç tutarları Yıllık Parametreler'den (icramasrafi_tarife; vekâlet suret harcı, vekâlet pulu ve tebligat
 * dava harcı aracının davaharci_tarife'sinden), icra vekâlet ücreti vekalet aracının ortak motorundan (AAÜT, bugünkü tarife).
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda Calculator::sorgu ile hesaplanır; JS açıkken assets/js/tools/icramasrafi.js.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Icramasrafi\Calculator;
use App\Tools\Vekalet\Calculator as Vekalet;

return [
    'module' => 'icramasrafi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $bugun = \App\Core\Saat::bugun()->format('Y-m-d');
        $q = [];
        foreach (['takip_turu', 'asama', 'tutar', 'borclu', 'vekaletname', 'tebligat', 'avans', 'tahsil', 'odeme'] as $k) {
            $q[$k] = $req->query($k);
        }
        $f = Calculator::sorgu($q, $p, $bugun);
        if ($f['dolu']) {
            $data['seo']->robots = 'noindex,follow';
        }
        $tarifeler = Vekalet::tarifeler();
        $kat = Vekalet::katsayilar();
        View::display('tool:icramasrafi/index', $data + $f + compact('p', 'bugun', 'tarifeler', 'kat'));
    },
];
