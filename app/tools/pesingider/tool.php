<?php
declare(strict_types=1);

/**
 * Peşin Gider Dağıtımı (180/280, 380/480). Yasal parametre kullanmaz. JS kapalıyken form POST ile gönderilir ve sonuç
 * sunucuda hesaplanır; JS açıkken assets/js/tools/pesingider.js aynı hesabı anında yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Pesingider\Calculator;

return [
    'module' => 'pesingider',
    'render' => static function (Request $req, array $tool, array $data): void {
        $bugun = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        // Dönem sonu işlemleri izleyen yılın ilk aylarında da yapılır: Ocak–Mart'ta önceki yıl sonu önerilir.
        $yil = (int) $bugun->format('Y') - ((int) $bugun->format('n') <= 3 ? 1 : 0);
        $q = [];
        foreach (['tutar', 'bas', 'bit', 'bilanco', 'esas', 'tur'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q, $yil . '-12-31');
        if ($r['dolu']) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:pesingider/index', $data + $r);
    },
];
