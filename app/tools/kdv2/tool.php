<?php
declare(strict_types=1);

/**
 * KDV-2 (sorumlu sıfatıyla KDV) ve yurt dışı hizmet stopajı aracı (bilgilendirme amaçlı).
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/kdv2.js aynı hesabı yapar.
 * Girdi okuma, doğrulama ve hesap App\Tools\Kdv2\Calculator'dadır (dev/tests/kdv2.php).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Kdv2\Calculator;

return [
    'module' => 'kdv2',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['tur', 'tutar_turu', 'tutar', 'stopaj', 'kur', 'kdv', 'faydalanma'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($q['tutar'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kdv2/index', $data + $r + ['params' => Calculator::params()]);
    },
];
