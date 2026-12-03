<?php
declare(strict_types=1);

/**
 * İşten çıkış hakları hesaplama aracı (kıdem, ihbar, kullanılmamış izin ücreti, son ay ücreti). Kişisel veri yok (gömülebilir).
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken yayındaki formül anında hesaplar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Istencikis\Calculator;

return [
    'module' => 'istencikis',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (Calculator::ALANLAR as $k) {
            $q[$k] = $req->query($k);
        }
        $bugun = (new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $bugun);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:istencikis/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan'));
    },
];
