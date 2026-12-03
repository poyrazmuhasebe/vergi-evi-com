<?php
declare(strict_types=1);

/**
 * Fazla mesai hesaplama (%50 fazla çalışma, %25 fazla sürelerle çalışma; 4857 md. 41).
 * JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır (App\Tools\Fazlamesai\FazlaMesai).
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Fazlamesai\FazlaMesai;
use App\Tools\Maas\Bordro;

return [
    'module' => 'fazlamesai',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static function (string $k, string $d = '') use ($req): string {
            $v = $req->query($k);
            return is_string($v) ? trim($v) : $d;
        };
        $p = Bordro::params();
        $fm = [
            'aylikSaat' => max(1.0, (float) str_replace(',', '.', Tax::get('fazlamesai_aylik_saat', '225'))),
            'yillikSinir' => (int) Tax::get('fazlamesai_yillik_sinir', '270'),
        ];
        $in = ['brut' => $q('brut'), 'saat50' => $q('saat50'), 'saat25' => $q('saat25'), 'kum' => $q('kum')];
        $sonuc = null;
        $hata = null;
        if ($in['brut'] !== '') {
            try {
                $brut = Num::parse($in['brut']);
                $s50 = Num::parse($in['saat50']) ?? 0.0;
                $s25 = Num::parse($in['saat25']) ?? 0.0;
                $kum = Num::parse($in['kum']);
                if ($brut === null || is_nan($brut) || is_nan($s50) || is_nan($s25) || ($kum !== null && is_nan($kum))) {
                    throw new InvalidArgumentException('Tutar ve saatleri yalnızca rakam ve ondalık için virgülle girin (ör. 45.000,00 ya da 7,5).');
                }
                $sonuc = FazlaMesai::hesapla($brut, $s50, $s25, $kum, $p, $fm['aylikSaat']);
                $sonuc['saatToplam'] = $s50 + $s25;
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:fazlamesai/index', $data + compact('p', 'fm', 'in', 'sonuc', 'hata'));
    },
];
