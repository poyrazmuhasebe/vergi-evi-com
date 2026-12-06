<?php
declare(strict_types=1);

/**
 * Fatura İptal ve İtiraz Süresi. JS kapalıyken form POST ile gönderilir, son günler sunucuda hesaplanır (Calculator::sorgu);
 * JS açıkken aynı kurallar assets/js/tools/faturaiptal.js ile anında çalışır. Tatiller App\Core\Takvim'den gelir.
 */

use App\Core\Request;
use App\Core\Takvim;
use App\Core\View;
use App\Tools\Faturaiptal\Calculator;

return [
    'module' => 'faturaiptal',
    'render' => static function (Request $req, array $tool, array $data): void {
        $bugun = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        $bugun = new DateTimeImmutable($bugun->format('Y-m-d'));
        $in = [];
        foreach (['tur', 'iletim', 'ftarih', 'teslim'] as $k) {
            $v = $req->query($k);
            $in[$k] = is_string($v) ? trim($v) : '';
        }
        $girdi = $req->query('iletim') !== null;
        $sonuc = null;
        $hata = null;
        $alan = null;
        if ($girdi) {
            ['sonuc' => $sonuc, 'hata' => $hata, 'alan' => $alan] = Calculator::sorgu($in, $bugun);
            $data['seo']->robots = 'noindex,follow';
        }
        if (!isset(Calculator::TURLER[$in['tur']])) {
            $in['tur'] = 'earsiv';
        }
        $bayramlar = Takvim::bayramlar();
        View::display('tool:faturaiptal/index', $data + compact('in', 'sonuc', 'hata', 'alan', 'bugun', 'bayramlar'));
    },
];
