<?php
declare(strict_types=1);

/**
 * Kambiyo Vergisi Hesaplama aracı (bilgilendirme amaçlı).
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/kambiyo.js aynı hesabı yapar.
 * Girdi okuma, doğrulama ve hesap App\Tools\Kambiyo\Calculator'dadır (dev/tests/kambiyo.php).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Kambiyo\Calculator;

return [
    'module' => 'kambiyo',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['kip', 'yon', 'alici', 'miktar', 'butce', 'kur'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($q['miktar'] !== null || $q['butce'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kambiyo/index', $data + $r + ['params' => Calculator::params()]);
    },
];
