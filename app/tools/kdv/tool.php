<?php
declare(strict_types=1);

/**
 * KDV Hesaplama aracı. JS kapalıyken de çalışır: form GET ile gönderilir, sonuç sunucuda hesaplanır.
 * JS açıkken earsiv dışındaki araçlar gibi assets/js/calc.js anlık hesaplar.
 */

use App\Core\Request;
use App\Core\View;

return [
    'module' => 'kdv',
    'render' => static function (Request $req, array $tool, array $data): void {
        $oranlar = [1, 10, 20];
        $tutarRaw = $req->str('tutar');
        $oran = (int) $req->query('oran', 20);
        $oran = in_array($oran, [0, 1, 10, 20], true) ? $oran : 20;
        $tip = $req->query('tip') === 'dahil' ? 'dahil' : 'haric';
        $sonuc = null;
        $hata = null;
        if ($tutarRaw !== '') {
            // "1.250,50" → 1250.50 · "10.000" → 10000 · "1250.5" → 1250.5
            if (str_contains($tutarRaw, ',')) {
                $norm = str_replace(',', '.', str_replace('.', '', $tutarRaw));
            } elseif (preg_match('/^\d{1,3}(\.\d{3})+$/', $tutarRaw)) {
                $norm = str_replace('.', '', $tutarRaw);
            } else {
                $norm = $tutarRaw;
            }
            if (preg_match('/^\d+(\.\d+)?$/', $norm) && (float) $norm <= 1e13) {
                // Hesap: App\Tools\Kdv\Calculator (formül sistemi yayındaysa onunla, değilse koddaki yedek formül)
                try {
                    $sonuc = App\Tools\Kdv\Calculator::hesapla((float) $norm, $oran, $tip);
                } catch (InvalidArgumentException $e) {
                    $hata = $e->getMessage(); // formül sistemindeki doğrulama kuralı
                }
            } else {
                $hata = 'Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 1.250,50).';
            }
        }
        if ($sonuc !== null || $tutarRaw !== '') {
            // Girdili adresler canonical'a işaret eder; ayrıca indekslenmez.
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kdv/index', $data + compact('oranlar', 'tutarRaw', 'oran', 'tip', 'sonuc', 'hata'));
    },
];
