<?php
declare(strict_types=1);

/**
 * Esnaf Muaflığı ve Basit Usul Kontrolü. JS kapalıyken form POST ile gönderilir ve sonuç sunucuda üretilir (Calculator::kontrol);
 * JS açıkken aynı karar ağacı assets/js/tools/esnafmuaf.js ile anında çalışır. Hadler meta.php 'settings' (esnafmuaf_*) parametreleridir.
 */

use App\Core\Num;
use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Esnafmuaf\Calculator;

return [
    'module' => 'esnafmuaf',
    'render' => static function (Request $req, array $tool, array $data): void {
        $q = static fn (string $k): string => is_string($req->query($k)) ? trim((string) $req->query($k)) : '';
        $p = [];
        foreach (Calculator::VARSAYILAN as $k => $v) {
            $p[$k] = (float) str_replace(',', '.', Tax::get('esnafmuaf_' . $k, (string) $v));
        }
        $p['asgari'] = Tax::float('asgari_ucret_brut');
        $stopaj = json_decode(Tax::get('giderpusulasi_oranlar', '{}'), true);
        $p['stopaj'] = is_array($stopaj) ? array_intersect_key($stopaj, array_flip(['esnaf_9_6', 'esnaf_hurda', 'esnaf_mal', 'esnaf_hizmet'])) : [];
        $yil = \App\Core\BaslikYili::aracYili($tool['slug']);

        $bayrak = ['gercek', 'bagli', 'isci', 'motor', 'pazar', 'makine', 'ayri', 'motorlu', 'istisnamal', 'atik', 'mahalle', 'md51', 'bilfiil_degil', 'pazarci'];
        $tutar = array_keys(Calculator::ALAN_ADLARI);
        $raw = ['faaliyet' => $q('faaliyet'), 'bsb' => $q('bsb'), 'nufus' => $q('nufus'), 'grup' => $q('grup')];
        foreach ($bayrak as $k) {
            $raw[$k] = $q($k) === '1';
        }
        foreach ($tutar as $k) {
            $raw[$k] = $q($k);
        }
        $gonderildi = $req->query('faaliyet') !== null;
        $sonuc = null;
        $hata = null;
        $alan = null;
        if ($gonderildi) {
            $in = $raw;
            try {
                foreach ($tutar as $k) {
                    $v = Num::parse($raw[$k]);
                    if ($v !== null && is_nan($v)) {
                        $alan = $k;
                        throw new InvalidArgumentException(Calculator::ALAN_ADLARI[$k] . ' için 0 veya daha büyük bir tutar girin (ör. 250.000).');
                    }
                    $in[$k] = $v;
                }
                $sonuc = Calculator::kontrol($in, $p, $yil);
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                $alan ??= Calculator::hataAlani($hata);
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:esnafmuaf/index', $data + compact('p', 'yil', 'raw', 'sonuc', 'hata', 'alan'));
    },
];
