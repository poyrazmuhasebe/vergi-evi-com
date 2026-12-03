<?php
declare(strict_types=1);

/**
 * Gümrük Vergisi ve İthalat Maliyeti Hesaplama aracı (bilgilendirme amaçlı).
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/gumruk.js aynı hesabı yapar.
 * Girdi okuma, doğrulama ve hesap App\Tools\Gumruk\Calculator'dadır (dev/tests/gumruk.php).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Gumruk\Calculator;

return [
    'module' => 'gumruk',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['kip', 'bedel', 'navlun', 'sigorta', 'ilave', 'kur', 'gv', 'igv', 'odeme', 'kkdf_istisna', 'otv', 'kdv', 'damga', 'diger', 'mense', 'otv4', 'kitap'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($q['bedel'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:gumruk/index', $data + $r + ['params' => Calculator::params()]);
    },
];
