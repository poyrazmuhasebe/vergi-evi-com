<?php
declare(strict_types=1);

/**
 * Borçlanma hesaplama aracı: doğum, askerlik, yurt dışı (3201) ve 5510 md. 41'deki diğer türler.
 * Prim oranları Site Ayarları → Yıllık Parametreler'deki borclanma_prim_orani (doğum, %32), borclanma_prim_orani_askerlik
 * (askerlik ve diğer md. 41, %45), borclanma_prim_orani_yurtdisi (%45) ve borclanma_prim_orani_kismi_gss (%39) anahtarlarından;
 * günlük kazanç alt/üst sınırı ortak asgari ücret ve SGK tavan katsayısından gelir.
 * JS kapalıyken form GET ile gönderilir ve sonuç sunucuda hesaplanır; geçersiz girdi Türkçe hata verir.
 */

use App\Core\Request;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\View;
use App\Tools\Borclanma\Calculator;

return [
    'module' => 'borclanma',
    'render' => static function (Request $req, array $tool, array $data): void {
        $alt = Tax::float('asgari_ucret_brut') / 30;
        $fl = static fn (string $k, string $def): float => (float) str_replace(',', '.', Settings::get($k, $def));
        $p = [
            'oran' => $fl('borclanma_prim_orani', '32'),
            'oranAsk' => $fl('borclanma_prim_orani_askerlik', '45'),
            'oranYd' => Tax::sayiParam('borclanma_prim_orani_yurtdisi', 45.0),
            'oranGss' => Tax::sayiParam('borclanma_prim_orani_kismi_gss', 39.0),
            'alt' => $alt,
            'ust' => $alt * Tax::float('sgk_tavan_katsayi'),
            'yil' => (string) \App\Core\BaslikYili::aracYili($tool['slug']),
        ];
        $q = [];
        foreach (['tur', 'dogum', 'gun', 'ktip', 'kazanc', 'oran', 'gss'] as $k) {
            $v = $req->query($k);
            if ($v !== null) {
                $q[$k] = is_string($v) ? trim($v) : '';
            }
        }
        $in = [
            'tur' => isset(Calculator::TURLER[$q['tur'] ?? '']) ? $q['tur'] : 'dogum',
            'dogum' => $q['dogum'] ?? '1',
            'gun' => $q['gun'] ?? ((isset(Calculator::TURLER[$q['tur'] ?? '']) && $q['tur'] !== 'dogum') ? '' : '720'),
            'gss' => ($q['gss'] ?? '') === '1' ? '1' : '',
            'ktip' => ($q['ktip'] ?? '') === 'ozel' ? 'ozel' : 'asgari',
            'kazanc' => $q['kazanc'] ?? '',
            'oran' => $q['oran'] ?? '',
        ];
        $sonuc = null;
        $hata = null;
        $hataAlan = null; // hatalı alanın adı ya da adları (görünümde aria-invalid için)
        if (isset($q['gun'])) {
            try {
                $g = Calculator::formdan($q, $p['oran'], $p['oranAsk'], $p['alt'], ['yurtdisi' => $p['oranYd'], 'kismi_gss' => $p['oranGss']]);
                $sonuc = Calculator::hesapla($g['tur'], $g['dogum'], $g['gun'], $g['kazanc'], $g['oran'], $p['alt'], $p['ust']);
                $sonuc['oran'] = $g['oran'];
            } catch (InvalidArgumentException $e) {
                $hata = $e->getMessage();
                // Calculator mesajından hatalı alan (yalnız erişilebilirlik işareti; hesap değişmez).
                $ozel = ($q['ktip'] ?? '') === 'ozel';
                $kz = $ozel ? App\Core\Num::parse((string) ($q['kazanc'] ?? '')) : 0.0;
                $hataAlan = match (true) {
                    str_starts_with($hata, 'Borçlanma türünü') => 'tur',
                    in_array($hata, array_column(Calculator::GUN_SINIRI, 1), true) => 'gun',
                    str_starts_with($hata, 'Günlük kazanç seçeneğini') => 'ktip',
                    str_starts_with($hata, 'Günlük kazanç alt ve üst sınırı') => null, // parametre hatası: forma bağlanır
                    str_starts_with($hata, 'Doğum sayısı') => 'dogum',
                    str_starts_with($hata, 'Gün sayısını'), str_starts_with($hata, 'Her doğum için'), str_starts_with($hata, 'Askerlik süresi') => 'gun',
                    str_starts_with($hata, '"Kendim belirleyeyim"') => 'kazanc',
                    // Biçim hatası iki alanı ilgilendirir: sayı olmayan her alan işaretlenir (görünüm betiğiyle aynı).
                    str_starts_with($hata, 'Günlük kazanç ve oranı') => array_keys(array_filter([
                        'kazanc' => $kz !== null && is_nan($kz),
                        'oran' => ($o = trim((string) ($q['oran'] ?? ''))) !== '' && is_nan((float) App\Core\Num::parse($o)),
                    ])),
                    str_starts_with($hata, 'Prim oranı') => 'oran',
                    str_starts_with($hata, 'Günlük kazanç') && $ozel => 'kazanc',
                    default => null,
                };
            }
            $data['seo']->robots = 'noindex,follow';
        }
        View::display('tool:borclanma/index', $data + compact('p', 'in', 'sonuc', 'hata', 'hataAlan'));
    },
];
