<?php
declare(strict_types=1);

/**
 * Ücret Geliri Beyan Kontrolü (birden fazla işveren, GVK md. 86/1-b).
 * JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır; matrah[], vergi[], birinci) ve sonuç sunucuda
 * hesaplanır; JS açıkken assets/js/tools/ucretbeyan.js aynı formülle anında hesaplar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Ucretbeyan\Calculator;

return [
    'module' => 'ucretbeyan',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = [];
        foreach (['matrah', 'vergi', 'birinci'] as $k) {
            if ($req->query($k) !== null) {
                $q[$k] = $req->query($k);
            }
        }
        ['satirlar' => $satirlar, 'birinci' => $birinci, 'sonuc' => $sonuc, 'hata' => $hata, 'girdi' => $girdi] = Calculator::sorgu($q);
        if ($girdi) {
            $data['seo']->robots = 'noindex,follow';
        }
        $sinir = null;
        try {
            $sinir = Calculator::sinirlar();
        } catch (InvalidArgumentException $e) {
            $hata ??= $e->getMessage();
        }
        View::display('tool:ucretbeyan/index', $data + compact('satirlar', 'birinci', 'sonuc', 'hata', 'sinir'));
    },
];
