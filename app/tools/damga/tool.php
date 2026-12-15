<?php
declare(strict_types=1);

/**
 * Damga vergisi hesaplama aracı (nispi oranlar + kağıt başına üst sınır).
 * Oranlar ve üst sınır Site Ayarları → Yıllık Parametreler'den gelir (meta.php settings; ücret oranı ortak parametre).
 * JS kapalıyken GET ile sunucuda hesaplanır (Calculator::form); JS açıkken aynı formül (views/index.php) anında çalışır.
 */

use App\Core\Request;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Damga\Calculator;

return [
    'module' => 'damga',
    'render' => static function (Request $req, array $tool, array $data): void {
        $flt = static fn (string $v): float => (float) str_replace(',', '.', $v);
        $turler = [];
        foreach (Calculator::TURLER as $k => [$etiket, $anahtar, $vars]) {
            $binde = null;
            if ($k === 'ucret') {
                $binde = Tax::float('damga_ucret_binde');
            } elseif ($anahtar !== '') {
                $binde = $flt(Settings::get($anahtar, $vars));
            }
            $turler[$k] = ['etiket' => $etiket, 'binde' => $binde];
        }
        $p = [
            'ust' => $flt(Settings::get(Calculator::UST_SINIR_ANAHTAR, Calculator::UST_SINIR_VARSAYILAN)),
            'yil' => (string) \App\Core\BaslikYili::degerYili(['damga_ust_sinir']),
        ];
        $q = [];
        foreach (['tur', 'tutar', 'aylik', 'sure', 'oran'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        $oranlar = array_map(static fn (array $t): ?float => $t['binde'], $turler);
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata] = Calculator::form($q, $oranlar, $p['ust']);
        if ($in['tutar'] !== '' || $in['aylik'] !== '' || $hata !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:damga/index', $data + compact('p', 'turler', 'in', 'sonuc', 'hata'));
    },
];
