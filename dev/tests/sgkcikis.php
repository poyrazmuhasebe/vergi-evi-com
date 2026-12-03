<?php
declare(strict_types=1);

/** SGK işten çıkış kodları testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Sgkcikis\Kodlar as Sc;

$sl = Sc::liste();
$kodlar = static fn (array $r): array => array_column($r, 'kod');
$hak = static fn (string $h, string $e = 'evet'): array => array_column(Sc::ara($sl, '', $h, $e), 'kod');

// Liste yapısı: 01–05 ve 08–50 (06, 07 yok), 29 kaldırılmış, değerler yalnız evet/hayir/degisir
$eq('sc kod sayısı', count($sl), 48);
$eq('sc 06/07 yok', [in_array('06', $kodlar($sl), true), in_array('07', $kodlar($sl), true), $kodlar($sl)[0], end($sl)['kod']], [false, false, '01', '50']);
$eq('sc 29 kaldırıldı', array_column(array_filter($sl, static fn ($r) => $r['kaldirildi']), 'kod'), ['29']);
$gecersiz = [];
foreach ($sl as $r) {
    foreach (array_keys(Sc::HAKLAR) as $h) {
        if (!$r['kaldirildi'] && !in_array($r[$h], [Sc::EVET, Sc::HAYIR, Sc::DEGISIR], true)) {
            $gecersiz[] = $r['kod'] . '/' . $h;
        }
    }
}
$eq('sc hak değerleri geçerli', $gecersiz, []);

// Kanundan doğrudan çıkan kurallar
// 25/II halleri (42–50): üç hak da yok
$y = array_values(array_filter($sl, static fn ($r) => $r['no'] >= 42));
$eq('sc 42–50 hak yok', array_unique(array_merge(array_column($y, 'kidem'), array_column($y, 'ihbar'), array_column($y, 'issizlik'))), ['hayir']);
// İşçinin haklı feshi (23, 24, 25): kıdem var, ihbar yok, işsizlik var (1475 md.14; 4447 md.51)
$eq('sc işçi haklı fesih', array_map(static fn ($k) => [Sc::LISTE[$k][3], Sc::LISTE[$k][4], Sc::LISTE[$k][5]], ['23', '24', '25']), array_fill(0, 3, ['evet', 'hayir', 'evet']));
// İstifa (03): hiçbiri; 04: üçü de
$eq('sc 03 ve 04', [array_slice(Sc::LISTE['03'], 3, 3), array_slice(Sc::LISTE['04'], 3, 3)], [['hayir', 'hayir', 'hayir'], ['evet', 'evet', 'evet']]);
// İçerikteki SSS listesi: işsizlik ödeneği doğuran kodlar
$eq('sc işsizlik var', $hak('issizlik'), ['04', '05', '15', '17', '18', '23', '24', '25', '27', '28', '31', '32', '34']);
$eq('sc ihbar var', $hak('ihbar'), ['04', '15', '17']);
$eq('sc kıdem var (askerlik, evlilik, emeklilik dahil)', array_values(array_intersect(['08', '12', '13', '14'], $hak('kidem'))), ['08', '12', '13', '14']);
// Hak süzgecinde 29 hiçbir etkiyle görünmez
$eq('sc 29 süzgeçte yok', in_array('29', array_merge($hak('kidem', 'hayir'), $hak('kidem', 'degisir'), $hak('kidem')), true), false);

// Arama: kod numarası, Türkçe karakter, büyük harf, dayanak
$eq('sc "4" = 04', [$kodlar(Sc::ara($sl, '4')), $kodlar(Sc::ara($sl, '04'))], [['04'], ['04']]);
$eq('sc İSTİFA = istifa', [$kodlar(Sc::ara($sl, 'İSTİFA')), $kodlar(Sc::ara($sl, 'istifa'))], [['03', '02', '13'], ['03', '02', '13']]); // puan sırası: başlık > arama sözcüğü; 13 eş anlamlı "kendi isteğiyle ayrılma"
$eq('sc devamsızlık', [$kodlar(Sc::ara($sl, 'DEVAMSIZLIK')), $kodlar(Sc::ara($sl, 'devamsizlik'))], [['48'], ['48']]);
$eq('sc maaş ödenmedi', $kodlar(Sc::ara($sl, 'maaş ödenmedi')), ['25']);
$eq('sc askerlik', $kodlar(Sc::ara($sl, 'Askerlik')), ['12']);
$eq('sc 25/II-a', $kodlar(Sc::ara($sl, '25/II-a')), ['42']);
$eq('sc 25/ii-ı', $kodlar(Sc::ara($sl, 'md. 25/II-ı')), ['50']);
$eq('sc 1475', $kodlar(Sc::ara($sl, '1475')), ['08', '09', '10', '11', '12', '13', '14']);
$eq('sc 14/1-5 yalnız 14', $kodlar(Sc::ara($sl, '14/1-5')), ['14']);
$sirasiz = static function (array $a): array { sort($a); return $a; };
$eq('sc 1475 md. 14/1 son cümle', $sirasiz($kodlar(Sc::ara($sl, 'son cümle'))), ['10', '11', '13']);
$eq('sc 27 tutukluluk notu', str_contains(Sc::LISTE['27'][6], 'İŞKUR değerlendirmesine'), true);
$eq('sc kaldırıldı', $kodlar(Sc::ara($sl, 'kaldırıldı')), ['29']);
$eq('sc norm', Sc::norm('İŞTEN ÇIKIŞ 25/II-ı'), 'isten cikis 25 ii i');

// Arama + süzgeç birlikte
$eq('sc emekli + kıdem', $kodlar(Sc::ara($sl, 'emekli', 'kidem')), ['08', '09', '14']);
$eq('sc emekli + işsizlik', Sc::ara($sl, 'emekli', 'issizlik'), []);
$eq('sc khk duruma bağlı', $kodlar(Sc::ara($sl, 'khk', 'issizlik', 'degisir')), ['36', '37', '40']);

// Boş ve olumsuz durumlar
$eq('sc boş sorgu', count(Sc::ara($sl, '  ')), 48);
$eq('sc sonuç yok', Sc::ara($sl, 'uzay gemisi'), []);
$eq('sc olmayan kod', [Sc::ara($sl, '6'), Sc::ara($sl, '99')], [[], []]);
$eq('sc sorgu sınırı', count(Sc::parcalar(str_repeat('ab ', 100))), 27);

// Sayfa (JS kapalı POST/GET yolu): geçersiz seçimde uyarı + varsayılan, robots noindex
$sayfa = static function (array $get): string {
    $keep = $_GET;
    $_GET = $get;
    $tool = App\Core\Tools::bySlug('sgk-isten-cikis-kodlari');
    if ($tool === null) {
        $_GET = $keep;
        return '';
    }
    ob_start();
    try {
        (new App\Controllers\ToolController())->show(new App\Core\Request(), $tool);
    } finally {
        $html = (string) ob_get_clean();
        $_GET = $keep;
    }
    return $html;
};
$h = $sayfa(['q' => 'istifa', 'hak' => 'kidem', 'etki' => 'hayir']);
if ($h !== '') {
    $eq('sc sayfa süzgeç', [preg_match('#data-o="sayi">(\d+)<#', $h, $m) ? $m[1] : '', str_contains($h, 'noindex')], ['2', true]);
    $h = $sayfa(['hak' => 'maas', 'etki' => 'belki']);
    $eq('sc sayfa geçersiz seçim', [str_contains($h, Sc::HAK_HATA), str_contains($h, e(Sc::ETKI_HATA)), preg_match('#data-o="sayi">(\d+)<#', $h, $m) ? $m[1] : ''], [true, true, '48']);
    $h = $sayfa(['q' => '<script>x</script>']);
    $eq('sc sayfa kaçış + boş', [str_contains($h, '<script>x</script>'), preg_match('#data-o="bos"\s*>#', $h) === 1], [false, true]);
}

// --- Akıllı arama (App\Core\TextMatch): eş anlamlılar, sıralama, tam kod kuralı, yazım hatası, öneri, sunucu sayfası
$scTerim = [];
$scSorun = [];
foreach (Sc::esAnlam() as $gi => $g) {
    if (count($g) < 2) {
        $scSorun[] = "öbek $gi kısa";
    }
    $kayitta = false;
    foreach ($g as $t) {
        $n = \App\Core\TextMatch::fold($t);
        if ($n === '' || isset($scTerim[$n])) {
            $scSorun[] = "terim '$t' boş/tekrar";
        }
        $scTerim[$n] = true;
        $kayitta = $kayitta || \App\Core\TextMatch::filter($sl, $t, static fn (array $r): array => Sc::alanlar($r), [], Sc::secenekler($t)) !== [];
        if (Sc::ara($sl, $t) === []) {
            $scSorun[] = "terim '$t' sonuçsuz";
        }
    }
    if (!$kayitta) {
        $scSorun[] = "öbek $gi kayıtta yok";
    }
}
$eq('sc eş anlamlı listesi geçerli', $scSorun, []);
$scV = Sc::istemciVerisi($sl);
$eq('sc istemci verisi', [$scV['syn'] === Sc::esAnlam(), array_column($scV['rows'], 'k') === $kodlar($sl), $scV['rows'][3]['f'] === Sc::alanlar($sl[3])], [true, true, true]);

$scIlk = static fn (string $q, string $h = 'tumu', string $e = 'evet'): array => array_slice($kodlar(Sc::ara($sl, $q, $h, $e)), 0, 3);
$eq('sc istifa → 03 önde', $scIlk('istifa'), ['03', '02', '13']);
$eq('sc istifa 50 getirmez', in_array('50', $kodlar(Sc::ara($sl, 'istifa')), true), false);
$eq('sc emekli', $kodlar(Sc::ara($sl, 'emekli')), ['08', '09', '14']);
$eq('sc yaşlılık (eş anlamlı)', $scIlk('yaşlılık')[0] ?? '', '08');
$eq('sc askerlik / askere gitme', [$kodlar(Sc::ara($sl, 'askerlik')), $kodlar(Sc::ara($sl, 'askere gitme'))], [['12'], ['12']]);
$eq('sc kovulma → 04 önde', $scIlk('kovulma')[0] ?? '', '04');
$eq('sc mobbing → 25 önde, 45 yok', [$scIlk('mobbing')[0] ?? '', in_array('45', $kodlar(Sc::ara($sl, 'mobbing')), true)], ['25', false]);
$eq('sc iflas → 17', $kodlar(Sc::ara($sl, 'iflas')), ['17']);
$eq('sc küçülme → 15', $kodlar(Sc::ara($sl, 'küçülme')), ['15']);
$eq('sc işe gelmeme → 48', $kodlar(Sc::ara($sl, 'işe gelmeme')), ['48']);
$eq('sc vefat → 10, 11', $kodlar(Sc::ara($sl, 'vefat')), ['10', '11']);
$eq('sc 15 tam kod', $kodlar(Sc::ara($sl, '15')), ['15']);
$eq('sc 14 tam kod', $kodlar(Sc::ara($sl, '14')), ['14']);
$eq('sc 3600 gün (çok parçalı sayı metinde)', $kodlar(Sc::ara($sl, '3600 gün')), ['14']);
$eq('sc kelime sırası bağımsız', $scIlk('çıkarma toplu')[0] ?? '', '15');
$eq('sc yazım hatası', [$scIlk('istfa')[0] ?? '', $scIlk('askrelik')[0] ?? '', $scIlk('devamsizlk')[0] ?? ''], ['03', '12', '48']);
$eq('sc öneri', [Sc::oneri($sl, 'istifa'), Sc::oneri($sl, ''), Sc::oneri($sl, 'devamszlık')], [null, null, 'devamsızlık']);
$eq('sc dayanak sorgusu', [Sc::dayanakSorgusu('25/II-a'), Sc::dayanakSorgusu('istifa'), Sc::dayanakSorgusu('4')], [' 25 ii a ', null, null]);

$h = $sayfa(['q' => 'emekli']);
if ($h !== '') {
    preg_match_all('#<li class="[^"]*" data-kod="(\d+)"[^>]*?( hidden)?>#', $h, $m);
    $eq('sc sayfa sıralı + gizli', [array_slice($m[1], 0, 3), $m[2][3] ?? '?', count($m[1])], [['08', '09', '14'], ' hidden', 48]);
    $eq('sc sayfa vurgu + veri + betik', [str_contains($h, '<mark>Emeklilik</mark>'), str_contains($h, 'id="sc-veri"'), strpos($h, 'js/textmatch.js') < strpos($h, 'js/tools/sgkcikis.js')], [true, true, true]);
    $h = $sayfa(['q' => '15']);
    $eq('sc sayfa kod vurgusu', [str_contains($h, '<mark>15</mark>'), preg_match('#data-o="sayi">(\d+)<#', $h, $mm) ? $mm[1] : ''], [true, '1']);
}

// --- Doğal sorgular (genel sözcükler: kod, çıkış, işten, sgk), yeni eş anlamlılar, öneri kuralı
$scKod = static fn (string $q): array => array_column(Sc::ara($sl, $q), 'kod');
$eq('sgk çıkış doğal: "istifa çıkış kodu"', $scKod('istifa çıkış kodu')[0] ?? null, '03');
$eq('sgk çıkış doğal: "emeklilik kodu"', in_array('08', $scKod('emeklilik kodu'), true), true);
$eq('sgk çıkış doğal: "deneme süresi çıkış kodu"', array_slice($scKod('deneme süresi çıkış kodu'), 0, 2), ['01', '02']);
$eq('sgk çıkış: "işten çıkarma" eş anlamlısı korunur', $scKod('işten çıkarma')[0] ?? null, '04');
$eq('sgk çıkış: yalnız genel sözcük → tüm liste', count($scKod('sgk çıkış kodu')), count($sl));
$eq('sgk çıkış: hamile ~ doğum', in_array('38', $scKod('hamile'), true), true);
$eq('sgk çıkış: sona erdi ~ sona ermesi', in_array('05', $scKod('sona erdi'), true), true);
$eq('sgk çıkış öneri: anlamsız sorguda yok', Sc::oneri($sl, 'qqxzzv'), null);
$eq('sgk çıkış istemci seçenekleri', Sc::istemciVerisi($sl)['opts']['generic'], Sc::GENEL);
