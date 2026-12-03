<?php
declare(strict_types=1);

/**
 * Kur Farkı Hesaplama aracı (VUK md. 280; KDV Kanunu md. 24/c; KDV GUT III/A-5.3).
 * Kurlar kullanıcı tarafından girilir (canlı kur çekilmez). Varsayılan KDV oranı ortak "kdv_genel" parametresidir.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/kurfarki.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Kurfarki\Calculator;

return [
    'module' => 'kurfarki',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['pozisyon', 'islem', 'doviz', 'tutar', 'kapsam', 'kdv', 'eskiKur', 'yeniKur'] as $k) {
            $q[$k] = $req->query($k);
        }
        $kdvGenel = str_replace('.', ',', Tax::get('kdv_genel', '20'));
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::sorgu($q, $kdvGenel);
        if ($q['tutar'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kurfarki/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan', 'kdvGenel'));
    },
];
