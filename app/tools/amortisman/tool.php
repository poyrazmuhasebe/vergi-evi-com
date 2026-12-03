<?php
declare(strict_types=1);

/**
 * Amortisman Hesaplama aracı (normal / azalan bakiyeler / kıst amortisman).
 * JS kapalıyken form POST ile gönderilir ve tablo sunucuda hesaplanır; JS açıkken aynı formül anında çalışır.
 * İsteğe bağlı amortisman türü (tur = VUK 333 listesi sıra no, Liste sınıfı) seçilirse faydalı ömür listeden alınır.
 * Girdi okuma ve doğrulama Calculator::sorgu'dadır (dev/tests/amortisman.php ile test edilir).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Amortisman\Calculator;

return [
    'module' => 'amortisman',
    'render' => static function (Request $req, array $tool, array $data): void {
        $buYil = (int) (new DateTimeImmutable('now', new DateTimeZone('Europe/Istanbul')))->format('Y');
        $q = [];
        foreach (['maliyet', 'omur', 'yontem', 'yil', 'kist', 'ay', 'tur'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['in' => $in, 'tablo' => $tablo, 'hata' => $hata, 'dolu' => $dolu, 'tur' => $tur] = Calculator::sorgu($q, $buYil);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:amortisman/index', $data + compact('in', 'tablo', 'hata', 'tur'));
    },
];
