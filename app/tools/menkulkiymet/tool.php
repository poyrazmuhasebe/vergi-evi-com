<?php
declare(strict_types=1);

/**
 * Menkul Kıymet Getirisi ve Stopaj Hesaplama (GVK geçici 67). Stopaj oranı kullanıcı girdisidir; türe ve iktisap tarihine göre
 * Yıllık Parametreler'deki menkul_stopaj_* değerleriyle ön doldurulur. JS kapalıyken form POST ile gönderilir, sonuç sunucuda hesaplanır;
 * JS açıkken assets/js/tools/menkulkiymet.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Menkulkiymet\Calculator;

return [
    'module' => 'menkulkiymet',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['tur', 'iktisap', 'anapara', 'faiz', 'gun', 'esas', 'alis', 'satis', 'oran', 'oran_onceki'] as $k) {
            $q[$k] = $req->query($k);
        }
        $p = Calculator::params();
        $r = Calculator::sorgu($q, $p);
        if ($q['anapara'] !== null || $q['alis'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:menkulkiymet/index', $data + $r + ['params' => $p]);
    },
];
