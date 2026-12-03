<?php
declare(strict_types=1);

/**
 * Yıllık İzin Hesaplama aracı (4857 md. 53–59): hak edilen izin, izin planı (bitiş ve işe dönüş) ve kullanılmayan izin ücreti.
 * JS kapalıyken form POST ile gönderilir (girdiler adres satırına yazılmaz) ve sonuç sunucuda hesaplanır; JS açıkken aynı kurallar
 * görünüm betiğinde anında çalışır. Girdi okuma ve doğrulama Calculator::sorgu'dadır (dev/tests/yillikizin.php ile test edilir).
 * Dinî bayram tarihleri iş günü aracının isgunu_dini_bayramlar parametresinden, ücret parametreleri ortak Yıllık Parametreler'den gelir.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Isgunu\Calculator as Isgunu;
use App\Tools\Yillikizin\Calculator;

return [
    'module' => 'yillikizin',
    'render' => static function (Request $req, array $tool, array $data): void {
        $today = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        $bayramlar = Isgunu::bayramlar(Tax::get('isgunu_dini_bayramlar', Isgunu::VARSAYILAN_BAYRAMLAR));
        if ($bayramlar === []) {
            $bayramlar = Isgunu::bayramlar(Isgunu::VARSAYILAN_BAYRAMLAR);
        }
        $q = [];
        foreach (['islem', 'giris', 'hesap', 'dogum', 'yeralti', 'kullanilan', 'bas', 'gun', 'calisma', 'cumartesi', 'brut', 'izinGun', 'kum', 'sgkAy', 'sgkGun'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['in' => $in, 'islem' => $islem, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'girdi' => $girdi] = Calculator::sorgu($q, $today, $bayramlar);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:yillikizin/index', $data + compact('in', 'islem', 'sonuc', 'hata', 'hataAlan', 'bayramlar'));
    },
];
