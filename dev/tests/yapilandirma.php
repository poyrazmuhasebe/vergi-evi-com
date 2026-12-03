<?php
declare(strict_types=1);

/** Yapılandırma senaryo hesabı testleri. dev/test-araclar.php içinden yüklenir: $eq, $err kullanılır. */

use App\Tools\Yapilandirma\Calculator as Yap;

// Hazır senaryolar: meta.php parametresi ile sınıf varsayılanı aynı ve 7440 / 7326 md. 9 katsayıları
$ypMeta = require dirname(__DIR__, 2) . '/app/tools/yapilandirma/meta.php';
$ypJson = '';
foreach ($ypMeta['settings'] as $ypS) {
    if ($ypS[0] === 'yapilandirma_senaryolar') {
        $ypJson = $ypS[1];
    }
}
$eq('yap senaryo parametresi = sınıf varsayılanı', $ypJson, Yap::SENARYOLAR);
$eq('yap senaryo etiketi ≤255', mb_strlen($ypMeta['settings'][3][2]) <= 255, true);
$ypSen = Yap::senaryolar($ypJson);
$eq('yap 7440 katsayıları', $ypSen['7440']['taksit'], [[12, 1.09], [18, 1.135], [24, 1.18], [36, 1.27], [48, 1.36]]);
$eq('yap 7440 peşin', [$ypSen['7440']['pesin'], $ypSen['7440']['baz'], $ypSen['7440']['iki'], $ypSen['7440']['aralik']], [90.0, 'guncelleme', 0.0, 'aylık']);
$eq('yap 7326 katsayıları', $ypSen['7326']['taksit'], [[6, 1.09], [9, 1.135], [12, 1.18], [18, 1.27]]);
$eq('yap 7326 peşin ve ilk iki taksit', [$ypSen['7326']['pesin'], $ypSen['7326']['iki'], $ypSen['7326']['aralik']], [90.0, 50.0, 'iki ayda bir']);
$eq('yap ilk senaryo 7440', (string) array_key_first($ypSen), '7440');
// Bozuk JSON → varsayılan; geçersiz satır atlanır
$eq('yap bozuk JSON', Yap::senaryolar('{bozuk'), $ypSen);
$eq('yap geçersiz satır', Yap::senaryolar('{"x":{"ad":"X","pesin":50,"taksit":[[1,1.1],[6,0.5],[6,1.05]]}}')['x']['taksit'], [[6, 1.05]]);

// İçerikteki örnek (7440): asıl 100.000, gecikme zammı 45.000, Yİ-ÜFE %30, peşin %90 (Yİ-ÜFE tutarına)
$s = $ypSen['7440'];
$yp = Yap::hesapla(100000, 45000, 30, $s['pesin'], $s['baz'], $s['taksit'], $s['iki']);
$eq('yap 7440 özet', [$yp['mevcut'], $yp['guncelleme'], $yp['yapilandirilmis'], $yp['pesinIndirim'], $yp['pesin'], $yp['pesinFark'], $yp['iki']], [145000.0, 30000.0, 130000.0, 27000.0, 103000.0, 42000.0, null]);
$eq('yap 7440 taksitler', array_map(static fn ($r) => [$r['n'], $r['toplam'], $r['taksit'], $r['fark']], $yp['secenekler']), [
    [12, 141700.0, 11808.33, 3300.0],
    [18, 147550.0, 8197.22, -2550.0],
    [24, 153400.0, 6391.67, -8400.0],
    [36, 165100.0, 4586.11, -20100.0],
    [48, 176800.0, 3683.33, -31800.0],
]);
// İçerikteki 7326 cümlesi: 6 taksit 141.700 (23.616,67), ilk iki taksitte tamamı → 115.000
$s = $ypSen['7326'];
$yp = Yap::hesapla(100000, 45000, 30, $s['pesin'], $s['baz'], $s['taksit'], $s['iki']);
$eq('yap 7326', [$yp['pesin'], $yp['iki'], $yp['ikiFark'], $yp['secenekler'][0]['toplam'], $yp['secenekler'][0]['taksit'], $yp['secenekler'][3]['taksit']], [103000.0, 115000.0, 30000.0, 141700.0, 23616.67, 9172.22]);

// İndirim tabanı toplam: 130.000 × %10 = 13.000 indirim
$yp = Yap::hesapla(100000, 0, 30, 10, 'toplam', []);
$eq('yap toplam tabanı', [$yp['pesinIndirim'], $yp['pesin'], $yp['secenekler'], $yp['iki']], [13000.0, 117000.0, [], null]);
// Sıfır güncelleme, sıfır indirim: peşin = asıl
$yp = Yap::hesapla(2500.5, 0, 0, 0, 'guncelleme', [[2, 1]]);
$eq('yap sıfır oran', [$yp['pesin'], $yp['secenekler'][0]['taksit']], [2500.5, 1250.25]);
// Hatalar
$eq('yap katsayı', $err(fn () => Yap::hesapla(1000, 0, 10, 50, 'guncelleme', [[6, 0.9]])), 'Taksit katsayısı 1 ile 10 arasında olmalıdır (ör. 1,09).');
$eq('yap taksit', $err(fn () => Yap::hesapla(1000, 0, 10, 50, 'guncelleme', [[1, 1.05]])), 'Taksit sayısı 2 ile 120 arasında olmalıdır.');
$eq('yap peşin oranı', $err(fn () => Yap::hesapla(1000, 0, 10, 150, 'guncelleme', [])), 'Peşin indirim oranı 0 ile 100 arasında olmalıdır.');
$eq('yap asıl', $err(fn () => Yap::hesapla(0, 0, 10, 50, 'guncelleme', [])), 'Asıl borç tutarını girin (0\'dan büyük olmalı).');

// Sunucu tarafı (JS kapalı): hazır senaryo formdaki peşin/katsayı alanlarını geçersiz kılar; "ozel" formdakini kullanır
$ypRender = static function (array $q): string {
    $keep = $_GET;
    $_GET = $q;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = '/araclar/yapilandirma-hesaplama';
    ob_start();
    try {
        (new App\Controllers\ToolController())->show(new App\Core\Request(), App\Core\Tools::bySlug('yapilandirma-hesaplama') ?? []);
    } finally {
        $html = (string) ob_get_clean();
        $_GET = $keep;
    }
    return $html;
};
$ypH = $ypRender(['asil' => '100.000', 'fer' => '45.000', 'guncelleme' => '30', 'senaryo' => '7440', 'pesin' => '10', 't1' => '6', 'k1' => '2']);
$eq('yap SSR 7440 peşin', str_contains($ypH, 'data-o="pesin">103.000,00 TL'), true);
$eq('yap SSR 7440 48 taksit', str_contains($ypH, '<td>48</td><td class="r">1,36</td><td class="r">176.800,00</td><td class="r">3.683,33</td>'), true);
$ypH = $ypRender(['asil' => '100.000', 'fer' => '45.000', 'guncelleme' => '30', 'senaryo' => '7326']);
$eq('yap SSR 7326 ilk iki taksit', str_contains($ypH, 'data-o="iki">115.000,00 TL (30.000,00 TL daha az)'), true);
$ypH = $ypRender(['asil' => '100.000', 'fer' => '0', 'guncelleme' => '30', 'senaryo' => 'ozel', 'pesin' => '10', 'baz' => 'toplam', 't1' => '6', 'k1' => '1,05']);
$eq('yap SSR özel', str_contains($ypH, 'data-o="pesin">117.000,00 TL') && str_contains($ypH, '<td>6</td><td class="r">1,05</td><td class="r">136.500,00</td>'), true);
$ypH = $ypRender(['asil' => '100.000', 'senaryo' => 'yok']);
$eq('yap SSR bilinmeyen senaryo → 7440', str_contains($ypH, '<option value="7440" selected>'), true);

// Görünüm: JS hata verdiğinde eski sonuç ve seçenek tablosu temizlenir; senaryo alanı elle değişince "ozel"e geçer
$ypV = (string) file_get_contents(dirname(__DIR__, 2) . '/app/tools/yapilandirma/views/index.php')
    . (string) file_get_contents(dirname(__DIR__, 2) . '/assets/js/tools/yapilandirma.js'); // görünüm + araç betiği (satır içi betik yok, CSP)
$eq('yap görünüm fail temizler', str_contains($ypV, 'const fail = (m) => { reset();') && str_contains($ypV, 'body.replaceChildren(); ikiRow.hidden = true; ikiNote.hidden = true; };'), true);
$eq('yap görünüm senaryo → ozel', str_contains($ypV, "f.senaryo.value = 'ozel'; fill();"), true);
