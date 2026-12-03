<?php
declare(strict_types=1);

/**
 * Adat Hesaplama (cari hesap faizi): yapıştırılan hareket listesinden adat cetveli, net faiz ve faiz faturası özeti.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/adat.js aynı hesabı
 * anında yapar. Girdi okuma ve doğrulama Calculator::sorgu'dadır (dev/tests/adat.php).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Adat\Calculator;

return [
    'module' => 'adat',
    'render' => static function (Request $req, array $tool, array $data): void {
        $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        $q = [];
        foreach (['oran', 'kapanis', 'esas', 'kdv', 'kdvoran'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        // Ortak POST → sorgu aktarımı uzun değerleri kısaltır; liste için ham POST gövdesi okunur (Request::input önce $_POST'a bakar).
        $ham = $req->isPost() ? $req->input('hareketler') : $req->query('hareketler');
        if (is_string($ham)) {
            $q['hareketler'] = mb_substr($ham, 0, Calculator::AZAMI_KARAKTER + 1);
        }
        $r = Calculator::sorgu($q, $today);
        if ($r['dolu']) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:adat/index', $data + ['in' => $r['in'], 'sonuc' => $r['sonuc'], 'hata' => $r['hata'], 'hataAlan' => $r['alan'], 'baslik' => $r['baslik']]);
    },
];
