<?php
declare(strict_types=1);

/**
 * Emlakçı Komisyonu Hesaplama (Taşınmaz Ticareti Hakkında Yönetmelik md. 20).
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/emlakci.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Emlakci\Calculator;

return [
    'module' => 'emlakci',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['islem', 'bedel', 'yontem', 'oran', 'tutar', 'kdv', 'alici_pay'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($q['bedel'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:emlakci/index', $data + $r + ['params' => Calculator::params()]);
    },
];
