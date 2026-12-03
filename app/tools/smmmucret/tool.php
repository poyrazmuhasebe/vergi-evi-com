<?php
declare(strict_types=1);

/**
 * SMMM Ücret Tarifesi Hesaplama aracı: 2026 asgari ücret tarifesine göre aylık defter tutma ücreti, ilaveler, indirimler,
 * KDV ve serbest meslek stopajı. Tarife tablosu dönemli parametre 'smmmucret_tarife' (JSON), KDV ve stopaj ortak parametrelerden.
 * JS kapalıyken form POST ile gönderilir; JS açıkken aynı formül assets/js/tools/smmmucret.js ile anında çalışır.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Smmmucret\Calculator;

return [
    'module' => 'smmmucret',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['il', 'satir', 'isci', 'sube', 'nufus', 'uye', 'ilave', 'indirim', 'stopaj', 'kip', 'kalem', 'miktar', 'matrah', 'matrah2', 'isci100', 'ayni', 'iind'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        // Kip: "defter" (defter tutma, mevcut hesap) ya da "islem" (beyanname ve işlem ücretleri: Tablo II, III, Ek-2)
        $kip = ($q['kip'] ?? '') === 'islem' ? 'islem' : 'defter';
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu] = Calculator::sorgu($q);
        ['in' => $iin, 'sonuc' => $isonuc, 'hata' => $ihata] = Calculator::islemSorgu($q, $dolu);
        if ($kip === 'islem') {
            $hata = null; // defter alanlarının hatası işlem kipinde gösterilmez
        }
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:smmmucret/index', $data + compact('in', 'sonuc', 'hata', 'kip', 'iin', 'isonuc', 'ihata'));
    },
];
