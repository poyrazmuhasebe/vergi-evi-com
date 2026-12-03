<?php
declare(strict_types=1);

/**
 * Sermaye Artırımı Masrafı Hesaplama (4054 md. 39/1-c Rekabet Kurumu payı; harç ve damga istisnası; kullanıcı girdili ücretler).
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/sermayeartirimi.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Sermayeartirimi\Calculator;

return [
    'module' => 'sermayeartirimi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['sirket', 'mevcut', 'yeni', 'artirim', 'nakdi', 'oda', 'ilan', 'noter', 'diger'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($q['yeni'] !== null || $q['mevcut'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:sermayeartirimi/index', $data + $r + ['params' => Calculator::params()]);
    },
];
