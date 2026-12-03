<?php
declare(strict_types=1);

/**
 * Enflasyon Düzeltmesi Katsayısı Hesaplama (VUK mük. 298/A, 555 Sıra No.lu VUK GT). JS kapalıyken form POST ile gönderilir
 * (çekirdek gövdeyi sorguya aktarır) ve sonuç sunucuda hesaplanır; JS açıkken aynı formül ve hata metinleri
 * assets/js/tools/enflasyonkatsayi.js içinde anında çalışır. Endeksler ortak Yİ-ÜFE tablosundan (App\Core\Yiufe).
 */

use App\Core\Request;
use App\Core\View;
use App\Tools\Enflasyonkatsayi\Calculator;

return [
    'module' => 'enflasyonkatsayi',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? mb_substr(trim((string) $req->query($k)), 0, 80) : '';
        $tablo = Calculator::tablo();
        $in = ['bilanco' => $q('bilanco') !== '' ? $q('bilanco') : Calculator::varsayilanBilanco($tablo)];
        $dolu = false;
        for ($i = 1; $i <= Calculator::SATIR_MAX; $i++) {
            foreach (['ad', 'tutar', 'ay', 'endeks'] as $k) {
                $in[$k . $i] = $q($k . $i);
                if ($k !== 'ad' && $in[$k . $i] !== '') {
                    $dolu = true;
                }
            }
        }
        $sonuc = null;
        $hata = null;
        $hataAlan = [];
        if ($dolu || $req->query('bilanco') !== null) {
            ['sonuc' => $sonuc, 'hata' => $hata, 'hataAlan' => $hataAlan] = Calculator::form($in, $tablo);
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:enflasyonkatsayi/index', $data + compact('in', 'tablo', 'sonuc', 'hata', 'hataAlan'));
    },
];
