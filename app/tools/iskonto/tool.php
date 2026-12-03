<?php
declare(strict_types=1);

/**
 * İskonto Hesaplama aracı: tek / zincir iskonto, etkin iskonto oranı, isteğe bağlı KDV, hedef fiyattan gereken iskonto.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken aynı formül
 * assets/js/tools/iskonto.js ile anında çalışır. Girdi okuma ve doğrulama Calculator::sorgu'dadır.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Iskonto\Calculator;

return [
    'module' => 'iskonto',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['mod', 'liste', 'oranlar', 'hedef', 'kdv', 'oran'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'dolu' => $dolu] = Calculator::sorgu($q);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:iskonto/index', $data + compact('in', 'sonuc', 'hata'));
    },
];
