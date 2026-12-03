<?php
declare(strict_types=1);

/**
 * Pazaryeri Komisyon ve E-ticaret Kâr Hesaplama aracı.
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/pazaryeri.js aynı hesabı yapar.
 * Girdi okuma, doğrulama ve hesap App\Tools\Pazaryeri\Calculator'dadır (dev/tests/pazaryeri.php).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Pazaryeri\Calculator;

return [
    'module' => 'pazaryeri',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['kip', 'satici', 'satis', 'hedef_tur', 'hedef', 'satis_kdv', 'alis', 'alis_kdv_durumu', 'alis_kdv', 'komisyon', 'komisyon_baz', 'kargo', 'hizmet', 'diger', 'diger_kdv'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($q['satis'] !== null || $q['hedef'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:pazaryeri/index', $data + $r + ['params' => Calculator::params()]);
    },
];
