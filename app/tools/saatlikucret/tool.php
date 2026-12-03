<?php
declare(strict_types=1);

/**
 * Saatlik ve Günlük Ücret Hesaplama. Aylık çalışma saati Yıllık Parametreler → fazlamesai_aylik_saat (225); net karşılık maaş aracının
 * bordro motoruyla (Maas\Bordro, seçili dönem). JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken
 * assets/js/tools/saatlikucret.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Maas\Bordro;
use App\Tools\Saatlikucret\Calculator;

return [
    'module' => 'saatlikucret',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Bordro::params();
        $aylikSaat = Calculator::aylikSaat();
        $q = [];
        foreach (['yon', 'tur', 'tutar', 'hafta'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $p, $aylikSaat);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:saatlikucret/index', $data + compact('p', 'aylikSaat', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
