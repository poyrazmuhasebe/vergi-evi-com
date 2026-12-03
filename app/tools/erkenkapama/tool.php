<?php
declare(strict_types=1);

/**
 * Kredi Erken Kapama Hesaplama aracı (6502 s.K. md. 27, 37; Tüketici Kredisi Sözleşmeleri Yönetmeliği md. 15–17).
 * JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve Calculator::form ile sunucuda hesaplanır;
 * JS açıkken aynı hesap assets/js/tools/erkenkapama.js içinde anında çalışır. KKDF ve BSMV oranları ortak kredi parametreleridir
 * (kkdf_tuketici, bsmv_tuketici; Tax::kreditVergileri). Eski erkenkapama_kkdf / erkenkapama_bsmv anahtarları bunlara eşlenir.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Erkenkapama\Calculator;

return [
    'module' => 'erkenkapama',
    'render' => static function (Request $req, array $tool, array $data): void {
        ['kkdf' => $kkdf, 'bsmv' => $bsmv] = Tax::kreditVergileri('tuketici');
        $q = [];
        foreach (Calculator::ALANLAR as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->str($k);
            }
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::form($q, $kkdf, $bsmv);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:erkenkapama/index', $data + compact('kkdf', 'bsmv', 'in', 'sonuc', 'hata'));
    },
];
