<?php
declare(strict_types=1);

/**
 * Kıdem Tazminatı Karşılığı (dönem sonu). Kıdem tavanı ortak parametrelerden Tax::severanceCeiling(değerleme günü) ile,
 * hizmet süresi kıdem/ihbar araçlarının ortak hesabıyla (App\Tools\Ihbar\Calculator::sure) bulunur.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/kidemkarsilik.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Kidemkarsilik\Calculator;

return [
    'module' => 'kidemkarsilik',
    'render' => static function (Request $req, array $tool, array $data): void {
        $bugun = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        // Dönem sonu işlemleri izleyen yılın ilk aylarında yapılır: Ocak–Mart'ta önceki yıl sonu önerilir.
        $yil = (int) $bugun->format('Y') - ((int) $bugun->format('n') <= 3 ? 1 : 0);
        $q = [];
        foreach (['degerleme', 'tavan', 'mevcut', 'yildan_az', 'tms', 'iskonto', 'artis', 'sure', 'olasilik', 'giris', 'brut', 'ek'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q, $yil . '-12-31');
        if ($q['brut'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kidemkarsilik/index', $data + $r);
    },
];
