<?php
declare(strict_types=1);

/**
 * BES Devlet Katkısı Hesaplama. JS kapalıyken form POST ile gönderilir (çekirdek gövdeyi sorguya aktarır) ve sonuç sunucuda
 * hesaplanır; JS açıkken aynı formül (assets/js/tools/besdevlet.js) anında çalışır.
 * Yıl kendi alanıyla (`yil`) seçilir; ay ay oran ve brüt asgari ücret Calculator::params() ile dönemli parametrelerden okunur.
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Besdevlet\Calculator;

return [
    'module' => 'besdevlet',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static function (string $k) use ($req): string {
            $v = $req->query($k);
            return is_string($v) ? mb_substr(trim($v), 0, 40) : '';
        };
        $yillar = Calculator::yillar();
        $yil = (int) $q('yil');
        if (!in_array($yil, $yillar, true)) {
            $yil = Calculator::varsayilanYil();
        }
        $in = ['yil' => $yil, 'katki' => $q('katki'), 'ay' => $q('ay') !== '' ? $q('ay') : '1', 'sure' => $q('sure'), 'devir' => $q('devir')];
        $paramlar = [];
        foreach ($yillar as $y) {
            $paramlar[(string) $y] = Calculator::params($y);
        }
        $p = $paramlar[(string) $yil];
        $sonuc = null;
        $hata = null;
        $hataAlan = [];
        if ($in['katki'] !== '') {
            ['sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::form($in, $p);
        }
        if ($req->query('katki') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:besdevlet/index', $data + compact('in', 'yillar', 'paramlar', 'p', 'sonuc', 'hata', 'hataAlan'));
    },
];
