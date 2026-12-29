<?php
declare(strict_types=1);

/**
 * Defter Tasdik Ücreti Hesaplama aracı. Harç ve onaylama ücreti defter_* parametrelerinden, noter ve yazı ücreti noter aracının
 * noter_ucret_tarifesi parametresinden, KDV kdv_genel'den okunur. Üç tarife de aynı yıldan gelir (BaslikYili::aracOkuyucu). JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır;
 * JS açıkken assets/js/tools/deftertasdik.js aynı hesabı anında yapar. Sayfa basamağı tabloları App\Core\TutarTablolari'dadır.
 */

use App\Core\BaslikYili;
use App\Core\Request;
use App\Core\View;
use App\Tools\Deftertasdik\Calculator;

return [
    'module' => 'deftertasdik',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(BaslikYili::aracOkuyucu((string) $tool['slug']));
        $q = [];
        foreach (['tur', 'tasdik', 'sayfa', 'adet', 'ekle'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['satirlar' => $satirlar, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $p);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:deftertasdik/index', $data + compact('p', 'satirlar', 'sonuc', 'hata', 'hataAlan'));
    },
];
