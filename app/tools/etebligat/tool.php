<?php
declare(strict_types=1);

/**
 * e-Tebligat Tebliğ Tarihi ve Süre Hesaplama aracı (bilgilendirme amaçlı).
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/etebligat.js aynı hesabı yapar.
 * Girdi okuma, doğrulama ve hesap App\Tools\Etebligat\Calculator'dadır (dev/tests/etebligat.php).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Etebligat\Calculator;

return [
    'module' => 'etebligat',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['iletim', 'belge', 'cumartesi', 'mali_yok'] as $k) {
            $q[$k] = $req->query($k);
        }
        $bugun = (new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
        $r = Calculator::sorgu($q, $bugun);
        if ($q['iletim'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:etebligat/index', $data + $r + ['params' => Calculator::params(), 'bayramlar' => Calculator::bayramlar()]);
    },
];
