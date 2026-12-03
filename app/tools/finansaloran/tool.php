<?php
declare(strict_types=1);

/**
 * Finansal Oran Analizi aracı (KİK yeterlik, tecil likiditesi, genel oranlar). Bilgilendirme amaçlıdır.
 * JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/finansaloran.js aynı hesabı yapar.
 * Girdi okuma, doğrulama ve hesap App\Tools\Finansaloran\Calculator'dadır (dev/tests/finansaloran.php).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Finansaloran\Calculator;

return [
    'module' => 'finansaloran',
    'render' => static function (Request $req, array $tool, array $data): void {
        $anahtarlar = ['kip', 'is_turu', 'ihale_tarihi', 'usul', 'teklif', 'toplam_ciro', 'is_ciro', 'asgari_toplam_idare', 'asgari_is_idare', 'yaygin_yil',
            'yalniz_b', 'defter', 'gun', 'ilan_tarihi', 'fatura_tarihi', 'ciro_yili', ...array_keys(Calculator::GIB_VARSAYILAN), ...Calculator::GENEL_ALANLAR];
        foreach (Calculator::BAS_ALANLAR as $c) {
            $anahtarlar[] = $c . '_bas';
        }
        for ($y = 1; $y <= 3; $y++) {
            foreach (array_keys(Calculator::KIK_KALEMLER) as $c) {
                $anahtarlar[] = 'k' . $y . '_' . $c;
            }
        }
        $q = [];
        foreach ($anahtarlar as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q);
        if ($q['k1_dv'] !== null || $q['dv'] !== null || $q['kvyk'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:finansaloran/index', $data + $r + ['params' => Calculator::params()]);
    },
];
