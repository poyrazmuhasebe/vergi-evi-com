<?php
declare(strict_types=1);

/**
 * Finansman Gider Kısıtlaması (GVK 41/9, KVK 11/1-i). Oran parametresi `fgk_oran` (Tax::get, dönemli).
 * JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır; JS açıkken assets/js/tools/fgk.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Fgk\Calculator;

return [
    'module' => 'fgk',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? mb_substr(trim((string) $req->query($k)), 0, 40) : '';
        $in = [];
        foreach (['yabanci', 'ozkaynak', 'gider', 'yatirim'] as $k) {
            $in[$k] = $q($k);
        }
        $in['kapsam'] = $q('kapsam') === 'finans' ? 'finans' : 'genel';
        $oran = Calculator::oran();
        $sonuc = null;
        $hata = null;
        $hataAlan = [];
        if ($in['yabanci'] !== '' || $in['gider'] !== '') {
            ['sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::form($in, $oran);
        }
        if ($req->query('yabanci') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:fgk/index', $data + compact('in', 'oran', 'sonuc', 'hata', 'hataAlan'));
    },
];
