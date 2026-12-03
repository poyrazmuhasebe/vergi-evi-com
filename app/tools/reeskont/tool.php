<?php
declare(strict_types=1);

/**
 * Reeskont Hesaplama aracı (VUK md. 281 ve 285; iç ve dış iskonto).
 * Oran tarihçesi yeniden tanımlanmaz: ortak "tcmb_reeskont_avans_tarihcesi" parametresi App\Core\Tcmb::oranlar() ile okunur
 * ve ayrıştırılır (yasal faiz aracıyla aynı kaynak).
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/reeskont.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\Tcmb;
use App\Core\View;
use App\Tools\Reeskont\Calculator;

return [
    'module' => 'reeskont',
    'render' => static function (Request $req, array $tool, array $data): void {
        $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        // Dönem sonu işlemleri çoğunlukla izleyen yılın ilk aylarında yapılır: Ocak–Mart'ta önceki yıl sonu önerilir.
        $yil = (int) $today->format('Y') - ((int) $today->format('n') <= 3 ? 1 : 0);
        $tarihce = Tcmb::oranlar();
        $q = [];
        foreach (['tur', 'yontem', 'oranTuru', 'oran', 'degerleme', 'esas', 'tutar', 'vade'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q, $tarihce, $yil . '-12-31');
        if ($q['tutar'] !== null || $q['degerleme'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:reeskont/index', $data + $r + ['tarihce' => $tarihce]);
    },
];
