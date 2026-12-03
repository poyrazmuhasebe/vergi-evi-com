<?php
declare(strict_types=1);

/**
 * Formül dili maliyet regresyonu (dalga 3a denetimi, docs/panel/formul-dil-ekleri-denetimi.md) — dev/test-araclar.php yükler ($eq).
 * Kötü niyetli/hatalı tanımlar (büyük liste üzerinde tekrarlı arama, kapsam kopyası, üs/tarih yoğun, iç içe işlev, sıralama, kayıt belleği)
 * işlem bütçesine, hücre sınırına ya da süre bekçisine takılmalı; PHP ve JS'te en kötü süre gevşek üst sınırın (1,5 s; hedef ≤ 0,5 s) altında
 * kalmalı. Ayrıca dalga 3 araçlarının gerçek ihtiyacı (480 aylık plan + kök arama, 7 400 günlük iş günü planı) bütçe içinde tamamlanmalı.
 */

use App\Core\Formul\Degerlendirici;
use App\Core\Formul\Hata;
use App\Core\Formul\Tanim;

$fmKos = static function (array $t, array $g): array {
    $d = Tanim::derle($t);
    $t0 = hrtime(true);
    try {
        $s = 'tamam:' . Tanim::calistir($d, $g, static fn () => null)['islem'];
    } catch (Hata $e) {
        $s = $e->getMessage();
    }
    return ['sure_ms' => (hrtime(true) - $t0) / 1e6, 'sonuc' => $s];
};
$c20 = [];
for ($j = 0; $j < 20; $j++) {
    $c20[] = ['ad' => 'c' . $j, 'tur' => 'sayi'];
}
$L20 = [];
for ($i = 0; $i < 5000; $i++) {
    $r = [];
    for ($j = 0; $j < 20; $j++) {
        $r['c' . $j] = (float) ($j === 0 ? 5000 - $i : $i * 1.5 + $j);
    }
    $L20[] = $r;
}
$fmP = static fn (string $satir, array $adimlar): array => ['plan' => ['satir' => $satir, 'adimlar' => $adimlar]];
$fmCok = static fn (int $n, string $formul): array => array_map(static fn (int $k): array => ['ad' => 'x' . $k, 'formul' => $formul], range(1, $n));
$fmL = ['bicim' => 1, 'girdiler' => [['ad' => 'L', 'tur' => 'liste', 'kaynak' => 'kod', 'sutunlar' => $c20]], 'ciktilar' => [['ad' => 'y', 'formul' => 'satır_sayısı(p)']]];
$fmA = ['bicim' => 1, 'girdiler' => [['ad' => 'a', 'tur' => 'sayi']], 'ciktilar' => [['ad' => 'y', 'formul' => 'satır_sayısı(p)']]];
$fmSet = [];
$fmSet['B_tablo_tam_liste'] = [['adimlar' => [['ad' => 'p'] + $fmP('10000', $fmCok(30, 'tablo_tam(5000; L; 2)'))]] + $fmL, ['L' => $L20]];
$fmSet['B2_tablo_bul_alt_liste'] = [['adimlar' => [['ad' => 'p'] + $fmP('10000', $fmCok(30, 'tablo_bul_alt(9999; L; 2)'))]] + $fmL, ['L' => $L20]];
$fmSet['B3_tablo_tam_uretilen_plan'] = [['adimlar' => [['ad' => 'P'] + $fmP('5000', array_map(static fn ($k) => ['ad' => 'c' . $k, 'formul' => 'satır() + ' . $k], range(1, 40))),
    ['ad' => 'p'] + $fmP('10000', [['ad' => 'x', 'formul' => 'tablo_tam(2; P; "c2")']])]] + $fmA, ['a' => 1.0]];
$fmSet['C_topla_tekrar'] = [['adimlar' => [['ad' => 'p'] + $fmP('10000', [['ad' => 'x', 'formul' => 'topla(L; "c3") + bugünkü_değer(0,01; L; "c4")']])]] + $fmL, ['L' => $L20]];
$fmSet['D_sirala_grupla_tekrar'] = [['adimlar' => [['ad' => 'p'] + $fmP('10000', [['ad' => 'x', 'formul' => 'satır_sayısı(sırala(L; "c0")) + satır_sayısı(grupla(L; "c0"; "c1"))']])]] + $fmL, ['L' => $L20]];
$fmSet['E_hucre_40_sutun'] = [['adimlar' => [['ad' => 'p'] + $fmP('7500', $fmCok(40, 'satır() * a'))]] + $fmA, ['a' => 1.5]];
$fmIsl = [['ad' => 'f1', 'parametreler' => ['u'], 'adimlar' => [['ad' => 'q'] + $fmP('10000', [['ad' => 'z', 'formul' => 'u + satır()']])], 'sonuc' => 'son(q; "z") > 0']];
for ($k = 2; $k <= 10; $k++) {
    $fmIsl[] = ['ad' => 'f' . $k, 'parametreler' => ['u'], 'adimlar' => [['ad' => 'q'] + $fmP('10000', [['ad' => 'z', 'formul' => 'f' . ($k - 1) . '(u)']])], 'sonuc' => 'son(q; "z")'];
}
$fmSet['F_ic_ice_islev'] = [['islevler' => $fmIsl, 'adimlar' => [['ad' => 'r', 'formul' => 'ikili_ara(0; 1000000; f10)']], 'ciktilar' => [['ad' => 'r']]] + $fmA, ['a' => 1.0]];
$fmGir = [];
$fmG = [];
for ($i = 1; $i <= 30; $i++) {
    $fmGir[] = ['ad' => 'g' . $i, 'tur' => 'sayi'];
    $fmG['g' . $i] = (float) $i;
}
$fmAna = array_map(static fn ($k) => ['ad' => 's' . $k, 'formul' => 'g1 + ' . $k], range(1, 59));
$fmAna[] = ['ad' => 'p'] + $fmP('10000', $fmCok(30, 'f(1)'));
$fmSet['L_kapsam_kopyasi'] = [['bicim' => 1, 'girdiler' => $fmGir, 'islevler' => [['ad' => 'f', 'parametreler' => ['u'], 'adimlar' => [], 'sonuc' => 'u']],
    'adimlar' => $fmAna, 'ciktilar' => [['ad' => 'y', 'formul' => 'satır_sayısı(p)']]], $fmG];
$fmSet['H_us_yogun'] = [['adimlar' => [['ad' => 'p'] + $fmP('10000', $fmCok(40, 'üs(1,0001 * satır(); 0,37)'))]] + $fmA, ['a' => 1.0]];
$fmSet['I_tarih_yogun'] = [['girdiler' => [['ad' => 't', 'tur' => 'tarih']], 'adimlar' => [['ad' => 'p'] + $fmP('10000', $fmCok(40, 'ay_farkı(t; ay_ekle(t; satır()))'))]] + $fmA, ['t' => '1990-01-31']];
$fmSet['K_kok_bul_plan'] = [['islevler' => [['ad' => 'g', 'parametreler' => ['m'], 'adimlar' => [['ad' => 'q'] + $fmP('10000', [['ad' => 'z', 'formul' => 'önceki(z; 0) + m']])], 'sonuc' => 'son(q; "z") < a']],
    'adimlar' => [['ad' => 'r', 'formul' => 'kök_bul(0; 1; 200; g)']], 'ciktilar' => [['ad' => 'r']]] + $fmA, ['a' => 5000.0]];
$fmSet['M_kayit_bellek'] = [['islevler' => [['ad' => 'f', 'parametreler' => ['u', 'v', 'w', 'x', 'y', 'z', 'q', 'r', 's', 'o'], 'adimlar' => array_map(static fn ($k) => ['ad' => 'a' . $k, 'formul' => 'u'], range(1, 30))]],
    'adimlar' => [['ad' => 'p'] + $fmP('10000', $fmCok(30, 'f(1;2;3;4;5;6;7;8;9;0)'))]] + $fmA, ['a' => 1.0]];
// Dalga 3 gerçek ihtiyacı: bütçe İÇİNDE tamamlanmalı
$fmOrnek = json_decode((string) file_get_contents(__DIR__ . '/formul-dil-ornekler.json'), true);
$fmSet['ihtiyac_annuite_480'] = [$fmOrnek[0]['tanim'], ['tutar' => 2000000.0, 'oran' => 2.5, 'vade' => 480.0, 'masraf' => 15000.0]];
$fmTatil = array_map(static fn (int $i): array => [sprintf('2026-%02d-%02d', 1 + $i % 12, 1 + $i % 27), 1], range(0, 39));
$fmSet['ihtiyac_isgunu_7400'] = [['bicim' => 1, 'girdiler' => [['ad' => 'bas', 'tur' => 'tarih'], ['ad' => 'n', 'tur' => 'sayi']], 'tablolar' => ['tatil' => $fmTatil],
    'adimlar' => [['ad' => 'p'] + $fmP('n', [['ad' => 't', 'formul' => 'gün_ekle(bas; satır() - 1)'], ['ad' => 'hg', 'formul' => 'haftanın_günü(t)'],
        ['ad' => 'is', 'formul' => 'eğer(hg <= 5 ve tablo_tam(t; tablo.tatil; 2; 0) = 0; 1; 0)']])],
    'ciktilar' => [['ad' => 'y', 'formul' => 'topla(p; "is")']]], ['bas' => '2010-01-01', 'n' => 7400.0]];

$fmSinir = static fn (string $s): bool => str_contains($s, 'İşlem sınırı aşıldı.') || str_contains($s, 'Plan çok büyük') || str_contains($s, 'Süre sınırı aşıldı.');
$fmPhp = [];
foreach ($fmSet as $ad => [$t, $g]) {
    $fmPhp[$ad] = $fmKos($t, $g);
}
$fmKotu = array_filter($fmPhp, static fn ($r, $ad) => !str_starts_with((string) $ad, 'ihtiyac_'), ARRAY_FILTER_USE_BOTH);
$eq('formül maliyet: kötü durum tanımları sınıra takılır (PHP)', array_keys(array_filter($fmKotu, static fn ($r) => !$fmSinir($r['sonuc']))), []);
$eq('formül maliyet: PHP en kötü süre < 1,5 s (hedef ≤ 0,5 s)', array_keys(array_filter($fmPhp, static fn ($r) => $r['sure_ms'] > 1500)), []);
$eq('formül maliyet: dalga 3 ihtiyacı bütçe içinde (PHP)', [str_starts_with($fmPhp['ihtiyac_annuite_480']['sonuc'], 'tamam:'), str_starts_with($fmPhp['ihtiyac_isgunu_7400']['sonuc'], 'tamam:'),
    (int) substr($fmPhp['ihtiyac_isgunu_7400']['sonuc'], 6) < Degerlendirici::MAKS_ISLEM_DONGU / 2], [true, true, true]);
$fmEnKotu = max(array_column($fmPhp, 'sure_ms'));
$pr = @proc_open(['node', dirname(__DIR__) . '/formul-maliyet-js.js'], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pp);
if (is_resource($pr)) {
    fwrite($pp[0], (string) json_encode($fmSet, JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION));
    fclose($pp[0]);
    $fmJs = json_decode((string) stream_get_contents($pp[1]), true);
    fclose($pp[1]);
    fclose($pp[2]);
    proc_close($pr);
    $eq('formül maliyet: JS en kötü süre < 1,5 s ve sınır/sonuç PHP ile aynı (süre bekçisi dışında)', [
        array_keys(array_filter((array) $fmJs, static fn ($r) => $r['sure_ms'] > 1500)),
        array_keys(array_filter($fmPhp, static fn ($r, $ad) => !str_contains($r['sonuc'], 'Süre sınırı') && !str_contains($fmJs[$ad]['sonuc'] ?? '', 'Süre sınırı')
            && ($fmJs[$ad]['sonuc'] ?? null) !== $r['sonuc'], ARRAY_FILTER_USE_BOTH)),
    ], [[], []]);
    $fmEnKotuJs = max(array_column((array) $fmJs, 'sure_ms'));
    if (getenv('FORMUL_MALIYET_RAPOR')) {
        foreach ($fmPhp as $ad => $r) {
            printf("%-30s PHP %7.1f ms  JS %7.1f ms  %s\n", $ad, $r['sure_ms'], $fmJs[$ad]['sure_ms'] ?? -1, mb_substr($r['sonuc'], -60));
        }
        printf("en kötü: PHP %.1f ms, JS %.1f ms\n", $fmEnKotu, $fmEnKotuJs);
    }
}

// Plan hücreleri sayfaya kaçışlı basılır (ortak görünüm yardımcısı); araç POST'larında hız sınırı (CSRF istisnası korunur)
$fmHtml = App\Core\Formul\Arac::planTablosu(new App\Core\Formul\Plan(['ad', 'tutar'], [['ad' => '<script>x</script>', 'tutar' => 1.5], ['ad' => '"a"&b', 'tutar' => null]]),
    ['ad' => 'Ad <b>', 'tutar' => 'Tutar']);
$eq('formül maliyet: planTablosu kaçışlar', [str_contains($fmHtml, '<script>'), str_contains($fmHtml, '&lt;script&gt;x&lt;/script&gt;'), str_contains($fmHtml, 'Ad &lt;b&gt;'),
    str_contains($fmHtml, '&quot;a&quot;&amp;b'), str_contains($fmHtml, '<td>1,5</td>')], [false, true, true, true, true]);
$fmCtl = (string) file_get_contents(dirname(__DIR__, 2) . '/app/controllers/ToolController.php');
$eq('formül maliyet: araç hesap isteği hız sınırı (POST + hesaplı GET, IPv6 /64, gc)', [str_contains($fmCtl, "RateLimit::hit('arac-hesap:' . self::istemciAnahtari(Request::clientIp()), self::POST_SINIRI, 60)"),
    str_contains($fmCtl, 'RateLimit::gc();'), App\Controllers\ToolController::POST_SINIRI, is_file(dirname(__DIR__, 2) . '/app/views/pages/429.php'),
    App\Controllers\ToolController::istemciAnahtari('2001:db8:1:2:aaaa::1') === App\Controllers\ToolController::istemciAnahtari('2001:db8:1:2:bbbb::9'),
    App\Controllers\ToolController::istemciAnahtari('2001:db8:1:3::1') !== App\Controllers\ToolController::istemciAnahtari('2001:db8:1:2::1'),
    App\Controllers\ToolController::istemciAnahtari('203.0.113.5')], [true, true, 60, true, true, true, '203.0.113.5']);
// Süre bekçisi: sınır düşürülünce sınır dışı (SinirHatasi → Arac null → koddaki hesap)
$fmEv = new Degerlendirici(['a' => 1.0], [], static fn () => null);
$fmEv->butce = Degerlendirici::MAKS_ISLEM_DONGU;
$fmEv->sureSiniri = 0.0;
$eq('formül maliyet: süre bekçisi SinirHatasi', (static function () use ($fmEv): string {
    try {
        $fmEv->deger(App\Core\Formul\Ayristirici::ayristir(str_repeat('a + ', 200) . 'a'));
        $fmEv->deger(App\Core\Formul\Ayristirici::ayristir(str_repeat('a + ', 200) . 'a'));
        for ($i = 0; $i < 20; $i++) {
            $fmEv->deger(App\Core\Formul\Ayristirici::ayristir(str_repeat('a + ', 200) . 'a'));
        }
        return 'yok';
    } catch (App\Core\Formul\SinirHatasi $e) {
        return str_ends_with($e->getMessage(), ': Süre sınırı aşıldı.') ? 'süre' : $e->getMessage();
    }
})(), 'süre');
