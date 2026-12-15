<?php
declare(strict_types=1);

/**
 * Vekalet Ücreti Hesaplama aracı (AAÜT). Tarifeler Yıllık Parametreler'deki vekalet_aaut_tarifeleri (yürürlük tarihli liste) ve
 * vekalet_katsayilar'dan okunur; karar tarihine göre seçilir (md. 21/1). JS kapalıyken form POST ile gönderilir ve sonuç sunucuda
 * Calculator::sorgu ile hesaplanır; JS açıkken assets/js/tools/vekalet.js aynı hesabı anında yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Vekalet\Calculator;

return [
    'module' => 'vekalet',
    'render' => static function (Request $req, array $tool, array $data): void {
        $tarifeler = Calculator::tarifeler();
        $kat = Calculator::katsayilar();
        $bugun = \App\Core\Saat::bugun()->format('Y-m-d');
        $q = [];
        foreach (['tur', 'mahkeme', 'kira_tur', 'tarih', 'kabul', 'red', 'aylik', 'eski_kira', 'takip', 'kesinlesen', 'odeme', 'tahliye', 'erken', 'maddi'] as $k) {
            $q[$k] = $req->query($k);
        }
        $f = Calculator::sorgu($q, $tarifeler, $kat, $bugun);
        if ($f['dolu']) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:vekalet/index', $data + $f + compact('tarifeler', 'kat', 'bugun'));
    },
];
