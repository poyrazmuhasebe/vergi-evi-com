<?php
declare(strict_types=1);

/**
 * Kredi Kartı Gecikme Faizi aracı. Oran ve asgari ödeme tabloları Yıllık Parametreler'den (kredikarti_*), KKDF/BSMV ortak
 * kredi parametrelerinden (Tax::kreditVergileri('tuketici')) okunur. JS kapalıyken form POST ile gönderilir ve sonuç sunucuda
 * hesaplanır; JS açıkken assets/js/tools/kredikarti.js aynı hesabı anında yapar.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Kredikarti\Calculator;

return [
    'module' => 'kredikarti',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = Calculator::parametreler(static fn (string $k, string $d): string => Tax::get($k, $d));
        $vergi = Tax::kreditVergileri('tuketici');
        $bugun = (new DateTimeImmutable('today'))->format('Y-m-d');
        $q = [];
        foreach (['borc', 'limit', 'odeme', 'kesim', 'gun1', 'gun2', 'mod', 'akdi', 'gecikme', 'asgari'] as $k) {
            $q[$k] = $req->query($k);
        }
        ['in' => $in, 'sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan, 'dolu' => $dolu] = Calculator::sorgu($q, $p, $vergi, $bugun);
        if ($dolu) {
            $data['seo']->robots = 'noindex,follow';
        }
        $guncel = Calculator::yururlukte($p['oran'], $bugun) ?? $p['oran'][0];
        $guncelAsgari = Calculator::yururlukte($p['asgari'], $bugun) ?? $p['asgari'][0];
        View::display('tool:kredikarti/index', $data + compact('p', 'vergi', 'in', 'sonuc', 'hata', 'hataAlan', 'guncel', 'guncelAsgari'));
    },
];
