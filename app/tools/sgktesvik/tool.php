<?php
declare(strict_types=1);

/**
 * SGK işveren teşvikleri hesaplama aracı: hazine prim indirimi (5510 md. 81/1-ı) ve asgari ücret desteği (5510 geçici 112).
 * Tüm oranlar Tax::get / Tax::float ile (dönemli parametreler): ortak sgk_isveren_orani, issizlik_isveren_orani,
 * asgari_ucret_brut, sgk_tavan_katsayi, sgk_tesvik_imalat, sgk_tesvik_diger; araca özgü sgktesvik_asgari_destek ve
 * sgktesvik_destek_bitis (desteğin son geçerli günü). Hesap tarihi Tax::date() (seçili dönem) bitişten sonraysa destek 0.
 * JS kapalıyken form POST ile gönderilir; geçersiz girdi Türkçe hata verir.
 */

use App\Core\Request;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Sgktesvik\Calculator;

return [
    'module' => 'sgktesvik',
    'render' => static function (Request $req, array $tool, array $data): void {
        $p = [
            'asgari' => Tax::float('asgari_ucret_brut'),
            'katsayi' => Tax::float('sgk_tavan_katsayi'),
            'isveren' => Tax::float('sgk_isveren_orani'),
            'issizlik' => Tax::float('issizlik_isveren_orani'),
            'puanImalat' => Tax::float('sgk_tesvik_imalat'),
            'puanDiger' => Tax::float('sgk_tesvik_diger'),
            'destek' => (float) str_replace(',', '.', Tax::get('sgktesvik_asgari_destek', '1269.90')),
            'destek_donem' => Tax::get('sgktesvik_asgari_destek_donem', '2026'),
            'destek_bitis' => Tax::get('sgktesvik_destek_bitis', '2026-12-31'),
            'yil' => (string) \App\Core\BaslikYili::aracYili($tool['slug']),
        ];
        $p['destek_bitti'] = Calculator::destekSonaErdi(Tax::date(), $p['destek_bitis']);
        $q = [];
        foreach (['kisi', 'brut', 'gun', 'sektor', 'puan', 'destek', 'dtutar'] as $k) {
            $v = $req->query($k);
            if ($v !== null) {
                $q[$k] = is_string($v) ? trim($v) : '';
            }
        }
        $in = [
            'kisi' => $q['kisi'] ?? '1',
            'brut' => $q['brut'] ?? '',
            'gun' => $q['gun'] ?? '30',
            'sektor' => ($q['sektor'] ?? '') === 'imalat' ? 'imalat' : 'diger',
            'puan' => $q['puan'] ?? '',
            'destek' => ($q['destek'] ?? '') === '1',
            'dtutar' => $q['dtutar'] ?? str_replace('.', ',', (string) $p['destek']),
        ];
        $sonuc = null;
        $hata = null;
        if (isset($q['brut'])) {
            try {
                $g = Calculator::formdan($q, $p['puanImalat'], $p['puanDiger'], $p['destek']);
                // Destek süresi dolduysa girilen tutar ne olursa olsun destek uygulanmaz (görünüm betiğiyle aynı kural).
                $destek = $p['destek_bitti'] ? 0.0 : $g['destek'];
                $sonuc = Calculator::hesapla($g['kisi'], $g['brut'], $g['gun'], $g['puan'], $destek, $p['asgari'], $p['katsayi'], $p['isveren'], $p['issizlik']);
                $sonuc['puan'] = $g['puan'];
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:sgktesvik/index', $data + compact('p', 'in', 'sonuc', 'hata'));
    },
];
