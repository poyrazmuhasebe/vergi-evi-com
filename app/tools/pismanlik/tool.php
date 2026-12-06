<?php
declare(strict_types=1);

/**
 * Pişmanlık zammı (VUK md. 371) ve gecikme faizi (VUK md. 112/3) hesaplama aracı. Oran tarihçesi gecikme zammı aracıyla ortaktır:
 * Site Ayarları → Yıllık Parametreler "gecikmezammi_oran_tarihcesi" (JSON). JS kapalıyken form POST edilir ve sonuç sunucuda
 * hesaplanır (Calculator::sorgu); JS açıkken views/index.php içindeki aynı hesap anında çalışır.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Gecikmezammi\Calculator as Gz;
use App\Tools\Pismanlik\Calculator;

return [
    'module' => 'pismanlik',
    'render' => static function (Request $req, array $tool, array $data): void {
        $rates = Gz::rates(Tax::get('gecikmezammi_oran_tarihcesi', Gz::DEFAULT_TARIHCE));
        $ortakOran = Tax::float('gecikme_zammi_aylik');
        $uyumlu = Gz::uyumlu($rates, $ortakOran);
        $q = [];
        foreach (['mod', 'tutar', 'vade', 'beyan', 'odeme', 'bitis', 'bitistur'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata] = Calculator::sorgu($q, $rates);
        if ($in['tutar'] !== '') {
            $data['seo']->robots = 'noindex,follow';
        }
        $buYil = (int) (new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul')))->format('Y');
        $tatiller = Calculator::tatilListesi((int) substr($rates[0][0] ?? '2009', 0, 4), $buYil + 3);
        // Kısmi kayıt (yalnız ramazan ya da kurban) "tanımlı" sayılmaz: Takvim::bayramTanimli ile aynı kural (OG v2 denetim M7)
        $bayramYillari = array_values(array_filter(array_keys(App\Core\Takvim::bayramlar()), static fn ($y): bool => App\Core\Takvim::bayramTanimli((int) $y)));
        View::display('tool:pismanlik/index', $data + compact('rates', 'in', 'sonuc', 'hata', 'uyumlu', 'ortakOran', 'tatiller', 'bayramYillari'));
    },
];
