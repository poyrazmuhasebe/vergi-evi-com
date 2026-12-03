<?php
declare(strict_types=1);

/**
 * İş Günü Hesaplama aracı. Dinî bayram tarihleri Site Ayarları → Yıllık Parametreler'deki
 * isgunu_dini_bayramlar (JSON) parametresinden gelir; sabit tatiller kodda üretilir.
 * JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken aynı kurallar anında çalışır.
 * Girdi okuma ve doğrulama Calculator::sorgu'dadır (dev/tests/isgunu.php ile test edilir).
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Isgunu\Calculator;

return [
    'module' => 'isgunu',
    'render' => static function (Request $req, array $tool, array $data): void {
        $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        $bayramlar = Calculator::bayramlar(Tax::get('isgunu_dini_bayramlar', Calculator::VARSAYILAN_BAYRAMLAR));
        if ($bayramlar === []) {
            $bayramlar = Calculator::bayramlar(Calculator::VARSAYILAN_BAYRAMLAR);
        }
        $q = [];
        foreach (['bas', 'bit', 'cumartesi', 'tatil', 'arife'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::sorgu($q, $today, $bayramlar);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:isgunu/index', $data + compact('in', 'sonuc', 'hata', 'bayramlar'));
    },
];
