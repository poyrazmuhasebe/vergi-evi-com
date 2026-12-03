<?php
declare(strict_types=1);

/**
 * Kira artış oranı hesaplama aracı (TBK md. 344). JS kapalıyken form POST edilir ve sunucuda hesaplanır
 * (Calculator::form); JS açıkken views/index.php içindeki aynı formül ve aynı hata metinleri anında çalışır.
 * Aylık oranlar tek parametreden gelir: kira_artis_tablosu (Site Ayarları → Yıllık Parametreler).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Kiraartis\Calculator;

return [
    'module' => 'kiraartis',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['kira', 'ay', 'yil', 'tur', 'oran', 'baslangic'] as $k) {
            if (is_string($req->query($k))) {
                $q[$k] = (string) $req->query($k);
            }
        }
        $today = (new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
        $form = Calculator::form($q, $today);
        if ($form['in']['kira'] !== '') {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kiraartis/index', $data + $form + ['bugun' => $today]);
    },
];
