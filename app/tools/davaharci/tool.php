<?php
declare(strict_types=1);

/**
 * Dava Harcı Hesaplama aracı. Tarife tutarları Yıllık Parametreler'den (davaharci_tarife, dönemli) okunur. JS kapalıyken form
 * POST ile gönderilir ve sonuç sunucuda Calculator::sorgu ile hesaplanır; JS açıkken assets/js/tools/davaharci.js aynı hesabı
 * anında yapar.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Davaharci\Calculator;

return [
    'module' => 'davaharci',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $q = [];
        foreach (['asama', 'mahkeme', 'tur', 'sonuc', 'yol', 'deger', 'yeni_deger', 'taraf', 'vekalet', 'tebligat', 'kabul', 'odenen'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $p);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        $yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
        View::display('tool:davaharci/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan', 'yil'));
    },
];
