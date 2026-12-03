<?php
declare(strict_types=1);

/**
 * e-Fatura ve e-Arşiv Zorunluluk Kontrolü. JS kapalıyken form POST ile gönderilir ve sonuç sunucuda hesaplanır;
 * JS açıkken aynı karar mantığı görünüm betiğinde anında çalışır. Kişisel veri (VKN vb.) istenmez.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Efaturazorunluluk\Calculator;

return [
    'module' => 'efaturazorunluluk',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
        $bugun = (new DateTimeImmutable('today', new DateTimeZone('Europe/Istanbul')))->format('Y-m-d');
        $buYil = (int) substr($bugun, 0, 4);
        $d = Calculator::DEFAULT_PARAMS;
        $num = static fn (string $k) => (float) str_replace(',', '.', Tax::get('efatura_' . $k, (string) $d[$k]));
        $str = static fn (string $k) => Tax::get('efatura_' . $k, (string) $d[$k]);
        $params = [
            'esik_2018_2020' => $num('esik_2018_2020'),
            'esik_2021' => $num('esik_2021'),
            'esik_genel' => $num('esik_genel'),
            'esik_sektorel_2020_2021' => $num('esik_sektorel_2020_2021'),
            'esik_sektorel' => $num('esik_sektorel'),
            'portal_esik' => (float) str_replace(',', '.', Tax::get('efatura_earsiv_portal_esik', (string) $d['portal_esik'])),
            'kagit_sinir_baslangic' => $str('kagit_sinir_baslangic'),
            'kagit_bitis_bilanco' => $str('kagit_bitis_bilanco'),
            'kagit_bitis_isletme' => $str('kagit_bitis_isletme'),
        ];
        // DEFAULT_PARAMS anahtarı 'portal_esik', ayar anahtarı 'efatura_earsiv_portal_esik'.

        $gonderildi = $req->query('defter') !== null;
        $in = ['defter' => $q('defter') ?: 'isletme', 'f' => [], 'hasilat' => [], 'internet' => [], 'baslama' => null];
        $raw = ['h' => [], 'i' => [], 'baslama' => $q('baslama')];
        foreach (array_keys(Calculator::FAALIYETLER) as $k) {
            $in['f'][$k] = $q('f_' . $k) === '1';
        }
        for ($y = Calculator::ILK_YIL; $y <= $buYil; $y++) {
            $raw['h'][$y] = $q('h' . $y);
            $raw['i'][$y] = $q('i' . $y);
            $in['hasilat'][$y] = Num::parse($raw['h'][$y]);
            $in['internet'][$y] = Num::parse($raw['i'][$y]);
        }
        $in['baslama'] = $raw['baslama'] === '' ? null : $raw['baslama'];

        $sonuc = null;
        $hata = null;
        if ($gonderildi) {
            try {
                $sonuc = Calculator::kontrol($in, $params, $bugun);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:efaturazorunluluk/index', $data + compact('params', 'bugun', 'buYil', 'in', 'raw', 'sonuc', 'hata'));
    },
];
