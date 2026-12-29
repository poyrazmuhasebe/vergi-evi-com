<?php
declare(strict_types=1);

/**
 * Noter Ücreti Hesaplama aracı. Tarife tutarları Yıllık Parametreler'den (noter_*), KDV ve damga vergisi ortak/damga
 * parametrelerinden okunur. Harç ve ücret tarifesi aynı yıldan gelir (BaslikYili::aracOkuyucu). JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken
 * assets/js/tools/noter.js aynı hesabı anında yapar.
 */

use App\Core\BaslikYili;
use App\Core\Request;
use App\Core\View;
use App\Tools\Noter\Calculator;

return [
    'module' => 'noter',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(BaslikYili::aracOkuyucu((string) $tool['slug']));
        $q = [];
        foreach (['islem', 'bedel', 'imza', 'sayfa', 'nusha'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $p);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:noter/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
