<?php
declare(strict_types=1);

/**
 * Şahıs mı Limited mi? Vergi yükü karşılaştırma (GVK 103 tarifesi, KV, kâr payı stopajı ve GVK 22/3, Bağ-Kur).
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/sahislimited.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Sahislimited\Calculator;

return [
    'module' => 'sahislimited',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['kar', 'ortak', 'dagitim', 'bagkur'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($q['kar'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:sahislimited/index', $data + $r + ['params' => Calculator::params()]);
    },
];
