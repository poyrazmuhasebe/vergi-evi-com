<?php
declare(strict_types=1);

/**
 * Toplu KDV Hesaplama (fiyat listesi). JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır;
 * JS açıkken assets/js/tools/toplukdv.js aynı hesabı anında yapar.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Toplukdv\Calculator;

return [
    'module' => 'toplukdv',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k, string $d = ''): string => is_string($req->query($k)) ? (string) $req->query($k) : $d;
        $genel = Num::parse(Tax::get('kdv_genel', '20'));
        $genel = $genel !== null && is_finite($genel) && $genel >= 0 && $genel <= 100 ? $genel : 20.0;
        $ham = $req->isPost() ? $req->input('satirlar') : $req->query('satirlar');
        $satirlarHam = is_string($ham) ? $ham : '';
        $in = [
            // Ortak POST → sorgu aktarımı değerleri 20.000 karaktere kısaltır; uzun liste için ham POST gövdesi okunur
            // (Request::input önce $_POST'a bakar). Karakter sınırı ve yarım satır ayıklaması Calculator::hesapla'dadır.
            'satirlar' => mb_substr($satirlarHam, 0, Calculator::AZAMI_KARAKTER * 2),
            'yon' => $q('yon') === 'dahil' ? 'dahil' : 'haric',
            'oran' => trim($q('oran', Num::format($genel))),
            'sutun' => $q('sutun') === 'oran' ? 'oran' : 'otomatik',
        ];
        $sonuc = null;
        $hata = null;
        $hataAlan = null;
        if ($ham !== null) {
            $data['seo']->robots = 'noindex,follow';
            $oran = Calculator::rate($in['oran']);
            try {
                if ($oran === null) {
                    $hataAlan = 'oran';
                    throw new InvalidArgumentException('Varsayılan KDV oranı 0 ile 100 arasında olmalı.');
                }
                $sonuc = Calculator::hesapla($in['satirlar'], $in['yon'], $oran, $in['sutun'] === 'oran');
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                $hataAlan ??= 'satirlar';
            }
        }
        View::display('tool:toplukdv/index', $data + compact('in', 'sonuc', 'hata', 'hataAlan', 'genel'));
    },
];
