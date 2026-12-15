<?php
declare(strict_types=1);

/**
 * Defter Tutma Usulü ve Sınıf Tespiti (VUK 176–181). Hadler Yıllık Parametreler → defterusulu_hadleri.
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/defterusulu.js aynı kararı verir.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Defterusulu\Calculator;

return [
    'module' => 'defterusulu',
    'render' => static function (Request $req, array $tool, array $data): void {
        $hadler = Calculator::hadler();
        $q = [];
        foreach (['tur', 'sinif', 'faaliyet', 'yil'] as $k) {
            $q[$k] = $req->query($k);
        }
        for ($i = 0; $i < 3; $i++) {
            foreach (['alis', 'satis', 'hasilat'] as $k) {
                $q[$k . '_' . $i] = $req->query($k . '_' . $i);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $hadler);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        $bugun = \App\Core\Saat::bugun()->format('Y-m-d');
        View::display('tool:defterusulu/index', $data + compact('hadler', 'in', 'sonuc', 'hata', 'hataAlan', 'bugun'));
    },
];
