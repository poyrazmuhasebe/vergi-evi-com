<?php
declare(strict_types=1);

/**
 * Konaklama Vergisi Hesaplama aracı (bilgilendirme amaçlı).
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/konaklama.js aynı hesabı yapar.
 * Girdi okuma, doğrulama ve hesap App\Tools\Konaklama\Calculator'dadır (dev/tests/konaklama.php).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Konaklama\Calculator;

return [
    'module' => 'konaklama',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['kip', 'tur', 'tarih', 'giris', 'cikis', 'tutar', 'kdv', 'muaf'] as $k) {
            $q[$k] = $req->query($k);
        }
        $bugun = (new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
        $r = Calculator::sorgu($q, $bugun);
        if ($q['tutar'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:konaklama/index', $data + $r + ['tarihce' => Calculator::tarihce()]);
    },
];
