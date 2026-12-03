<?php
declare(strict_types=1);

/**
 * KDV Tevkifatı Hesaplama aracı. JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır;
 * JS açıkken aynı formül görünüm betiğinde anında çalışır.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Kdvtevkifat\Calculator;

return [
    'module' => 'kdvtevkifat',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k, string $d = ''): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : $d;
        $kodlar = Calculator::kodlar();
        $altSinir = (float) str_replace(',', '.', Tax::get('kdvtevkifat_alt_sinir', '12000'));

        // Geçersiz kod/oran/pay sessizce varsayılana çevrilmez; form gönderildiyse Türkçe hata gösterilir.
        $girdiHata = null;
        $kod = $q('kod');
        if ($kod !== '' && !isset($kodlar[$kod])) {
            $girdiHata = 'Seçilen tevkifat kodu listede yok; listeden bir iş türü seçin.';
            $kod = '';
        }
        $payRaw = $q('pay', '5');
        $pay = preg_match('/^\d{1,2}$/', $payRaw) ? (int) $payRaw : 0;
        if ($kod !== '') {
            $pay = (int) $kodlar[$kod]['oran'];
        }
        $oranRaw = $q('oran', '20');
        $oran = preg_match('/^\d{1,2}$/', $oranRaw) ? (int) $oranRaw : 0;
        $in = [
            'tutar' => $q('tutar'),
            'tip' => $q('tip') === 'dahil' ? 'dahil' : 'haric',
            'oran' => $oran,
            'kod' => $kod,
            'pay' => $pay,
            // Sorgu yoksa varsayılan işaretli; form gönderildiyse kutunun durumu geçerli.
            'sinir' => $req->query('tutar') === null ? true : $q('sinir') === '1',
        ];
        $sonuc = null;
        $hata = null;
        if ($in['tutar'] !== '') {
            $t = Num::parse($in['tutar']);
            try {
                if ($girdiHata !== null) {
                    throw new InvalidArgumentException($girdiHata);
                }
                if ($t === null || is_nan($t)) {
                    throw new InvalidArgumentException('Tutarı yalnızca rakam ve ondalık için virgülle girin (ör. 50.000,00).');
                }
                $sonuc = Calculator::hesapla($t, $in['tip'] === 'dahil', $in['oran'], $in['pay'], $altSinir, $in['sinir']);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
        }
        if ($req->query('tutar') !== null) {
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:kdvtevkifat/index', $data + compact('kodlar', 'altSinir', 'in', 'sonuc', 'hata'));
    },
];
