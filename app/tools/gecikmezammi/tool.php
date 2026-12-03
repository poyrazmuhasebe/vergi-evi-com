<?php
declare(strict_types=1);

/**
 * Gecikme zammı hesaplama aracı (6183 md. 51). Oran tarihçesi Site Ayarları → Yıllık Parametreler'deki
 * "gecikmezammi_oran_tarihcesi" (JSON) değerinden okunur. Tarihçenin son satırı ortak "gecikme_zammi_aylik" parametresiyle
 * aynı tutulmalıdır; uyuşmazsa sayfada uyarı gösterilir. JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Gecikmezammi\Calculator;

return [
    'module' => 'gecikmezammi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $tz = new DateTimeZone('Europe/Istanbul');
        $rates = Calculator::rates(Tax::get('gecikmezammi_oran_tarihcesi', Calculator::DEFAULT_TARIHCE));
        $ortakOran = Tax::float('gecikme_zammi_aylik');
        $uyumlu = Calculator::uyumlu($rates, $ortakOran);
        // Alacak türü katsayıları (kip): mahkeme cezalarında oranın yarısı, köylerde tek seferlik oran — Yıllık Parametreler
        $ayarlar = Calculator::turAyarlari(Tax::sayiParam('gecikmezammi_mahkeme_ceza_katsayi', Calculator::VARSAYILAN_MAHKEME_KATSAYI),
            Tax::sayiParam('gecikmezammi_koy_orani', Calculator::VARSAYILAN_KOY_ORANI));
        $q = [];
        foreach (['tutar', 'vade', 'odeme', 'tur', 'kaydir'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'kayma' => $kayma] = Calculator::sorgu($q, new DateTimeImmutable('today', $tz), $rates, $ayarlar);
        if ($in['tutar'] !== '') {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:gecikmezammi/index', $data + compact('rates', 'in', 'sonuc', 'hata', 'kayma', 'uyumlu', 'ortakOran', 'ayarlar'));
    },
];
