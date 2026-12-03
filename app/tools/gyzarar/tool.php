<?php
declare(strict_types=1);

/**
 * Geçmiş Yıl Zararı Mahsubu (KVK md. 9, GVK md. 88). Parametre yok: beş yıllık süre kanunla sabittir.
 * JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve sonuç sunucuda hesaplanır;
 * JS açıkken assets/js/tools/gyzarar.js aynı hesabı yapar.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Gyzarar\Calculator;

return [
    'module' => 'gyzarar',
    'render' => static function (Request $req, array $tool, array $data): void {
        $bugun = new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul'));
        // Ocak–Nisan beyan dönemi: önceki yıl önerilir.
        $yil = (int) $bugun->format('Y') - ((int) $bugun->format('n') <= 4 ? 1 : 0);
        $q = [];
        foreach (['cari_yil', 'sonuc_turu', 'sonuc', 'yil', 'zarar', 'kullanilan'] as $k) {
            $q[$k] = $req->query($k);
        }
        $r = Calculator::sorgu($q, $yil);
        if ($q['sonuc'] !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:gyzarar/index', $data + $r);
    },
];
