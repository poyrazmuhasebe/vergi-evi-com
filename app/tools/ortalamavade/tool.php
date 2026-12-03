<?php
declare(strict_types=1);

/**
 * Ortalama Vade Hesaplama aracı (çek / senet listesi).
 * JS kapalıyken form GET ile gönderilir (tutar[] / vade[]) ve sonuç sunucuda hesaplanır;
 * JS açıkken satır eklenip silinebilir ve aynı formül anında çalışır.
 * Girdi okuma ve doğrulama Calculator::sorgu'dadır (dev/tests/ortalamavade.php ile test edilir).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Ortalamavade\Calculator;

return [
    'module' => 'ortalamavade',
    'render' => static function (Request $req, array $tool, array $data): void {
        $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        $q = [];
        foreach (['baz', 'tutar', 'vade'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['baz' => $baz, 'satirlar' => $satirlar, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::sorgu($q, $today);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:ortalamavade/index', $data + compact('baz', 'satirlar', 'sonuc', 'hata'));
    },
];
