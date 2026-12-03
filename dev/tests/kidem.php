<?php
declare(strict_types=1);

/** Kıdem tazminatı testleri — dev/test-araclar.php tarafından yüklenir ($eq, $err, $d). */

use App\Tools\Kidem\Calculator as Kidem;

// İçerikteki örnek: 15.03.2018 → 20.09.2026, 45.000 + 3.000 TL, ihbar + 12 gün izin, kümülatif 344.250 TL
$k = Kidem::hesapla(['giris' => $d('2018-03-15'), 'cikis' => $d('2026-09-20'), 'brut' => 45000, 'ekler' => 3000,
    'neden' => 'isveren', 'ek' => true, 'izin' => 12, 'kum' => 344250]);
$eq('kıdem örnek süre', [$k['sure']['yil'], $k['sure']['ay'], $k['sure']['gun']], [8, 6, 6]);
$eq('kıdem örnek', [$k['hak'], $k['tavan'], $k['esas'], $k['kidemBrut'], $k['kidemDamga'], $k['kidemNet']], [true, 73729.87, 48000.0, 408789.04, 3102.71, 405686.33]);
$eq('kıdem örnek ihbar', $k['ihbar'], ['hafta' => 8, 'brut' => 89600.0, 'gv' => 20289.5, 'damga' => 680.06, 'net' => 68630.44]);
$eq('kıdem örnek izin', [$k['izin']['brut'], $k['izin']['sgk'], $k['izin']['gv'], $k['izin']['damga'], $k['izin']['net']], [18000.0, 2700.0, 4131.0, 136.62, 11032.38]);
$eq('kıdem örnek toplam', [$k['toplamBrut'], $k['toplamNet']], [516389.04, 485349.15]);

// Tavan: çıkış tarihine göre iki dönem; giydirilmiş ücret tavanı aşınca tavan kullanılır
$t = static fn (string $c): array => Kidem::hesapla(['giris' => $d('2021-01-01'), 'cikis' => $d($c), 'brut' => 100000]);
$a = $t('2026-06-30');
$eq('kıdem tavan 1. dönem', [$a['tavan'], $a['tavanUygulandi'], $a['sure']['yil'], $a['sure']['ay'], $a['sure']['gun'], $a['kidemBrut']], [64948.77, true, 5, 6, 0, 357218.24]);
$eq('kıdem tavan 2. dönem', $t('2026-07-01')['tavan'], 73729.87);
$eq('kıdem tavan elle', Kidem::hesapla(['giris' => $d('2020-01-01'), 'cikis' => $d('2024-12-31'), 'brut' => 100000, 'tavan' => 41828.42])['kidemBrut'], 209142.1);

// Hak kazanma: 1 yıl şartı ve çıkış nedeni
$h = static fn (string $g, string $c, string $n): bool => Kidem::hesapla(['giris' => $d($g), 'cikis' => $d($c), 'brut' => 30000, 'neden' => $n])['hak'];
$eq('kıdem 1 yıl tam', $h('2025-01-01', '2025-12-31', 'isveren'), true);
$eq('kıdem 1 yıl eksik', $h('2025-01-02', '2025-12-31', 'isveren'), false);
$eq('kıdem istifa', $h('2020-01-01', '2025-12-31', 'istifa'), false);
$eq('kıdem 25/II', $h('2020-01-01', '2025-12-31', 'isveren_hakli'), false);
$eq('kıdem emeklilik', $h('2020-01-01', '2025-12-31', 'emeklilik'), true);
$z = Kidem::hesapla(['giris' => $d('2025-06-01'), 'cikis' => $d('2026-03-31'), 'brut' => 30000, 'neden' => 'istifa']);
$eq('kıdem hak yok tutar', [$z['kidemBrut'], $z['kidemDamga'], $z['kidemNet']], [0.0, 0.0, 0.0]);

// İşçinin haklı feshinde ihbar ödenmez, izin ücreti hesaplanır
$x = Kidem::hesapla(['giris' => $d('2020-01-01'), 'cikis' => $d('2026-03-31'), 'brut' => 30000, 'neden' => 'isci_hakli', 'ek' => true, 'izin' => 10]);
$eq('kıdem işçi haklı ihbar', [$x['ihbar']['brut'], $x['ihbar']['net']], [0.0, 0.0]);
$eq('kıdem işçi haklı izin', [$x['izin']['brut'], $x['izin']['sgk'], $x['izin']['gv'], $x['izin']['damga'], $x['izin']['net']], [10000.0, 1500.0, 1275.0, 75.9, 7149.1]);

// Hatalar
$eq('kıdem tarih sırası', $err(fn () => Kidem::hesapla(['giris' => $d('2026-02-01'), 'cikis' => $d('2026-01-01'), 'brut' => 30000])), 'Çıkış tarihi giriş tarihinden önce olamaz.');
$eq('kıdem neden', $err(fn () => Kidem::hesapla(['giris' => $d('2020-01-01'), 'cikis' => $d('2026-01-01'), 'brut' => 30000, 'neden' => 'x'])), 'Geçerli bir çıkış nedeni seçin.');
$eq('kıdem izin 400', $err(fn () => Kidem::hesapla(['giris' => $d('2020-01-01'), 'cikis' => $d('2026-01-01'), 'brut' => 30000, 'izin' => 400])), 'Kullanılmamış izin günü 0 ile 365 arasında olmalıdır.');

// Düzeltme turu 1: işveren feshi üçe ayrıldı. Bildirim süresi kullandırılan ve 25/I, 25/III, 25/IV fesihlerinde
// kıdem doğar, ihbar doğmaz.
foreach (['isveren_bildirimli', 'isveren_25'] as $n) {
    $y = Kidem::hesapla(['giris' => $d('2020-01-01'), 'cikis' => $d('2026-03-31'), 'brut' => 30000, 'neden' => $n, 'ek' => true, 'izin' => 10]);
    $eq("kıdem $n", [$y['hak'], $y['ihbarHak'], $y['ihbar']['hafta'], $y['ihbar']['brut'], $y['izin']['brut']], [true, false, 8, 0.0, 10000.0]);
}
$y = Kidem::hesapla(['giris' => $d('2020-01-01'), 'cikis' => $d('2026-03-31'), 'brut' => 30000, 'neden' => 'isveren', 'ek' => true]);
$eq('kıdem işveren bildirimsiz ihbar', [$y['ihbarHak'], $y['ihbar']['brut']], [true, 56000.0]);
$eq('kıdem neden etiketleri', [Kidem::NEDENLER['isveren'][0], count(Kidem::NEDENLER)], ['İşveren bildirim süresi vermeden feshetti (md. 17)', 10]);

// İzin ücretinin SGK matrahı aylık SGK tavanından (33.030 × 9 = 297.270) çıkış ayının diğer matrahı düşülerek sınırlanır.
$s = static fn (float $sgkAy): array => Kidem::hesapla(['giris' => $d('2020-01-01'), 'cikis' => $d('2026-03-31'), 'brut' => 100000,
    'neden' => 'isveren', 'ek' => true, 'izin' => 30, 'sgkAy' => $sgkAy])['izin'];
$z = $s(250000);
$eq('kıdem izin SGK tavan', [$z['brut'], $z['sgkTavan'], $z['sgkMatrah'], $z['sgkTavanUygulandi'], $z['sgk'], $z['matrah']], [100000.0, 297270.0, 47270.0, true, 7090.5, 92909.5]);
$z = $s(300000);
$eq('kıdem izin SGK tavan dolu', [$z['sgkMatrah'], $z['sgk'], $z['matrah']], [0.0, 0.0, 100000.0]);
$z = $s(0);
$eq('kıdem izin SGK tavan altı', [$z['sgkMatrah'], $z['sgkTavanUygulandi'], $z['sgk']], [100000.0, false, 15000.0]);
$eq('kıdem SGK matrahı negatif', $err(fn () => Kidem::hesapla(['giris' => $d('2020-01-01'), 'cikis' => $d('2026-01-01'), 'brut' => 30000, 'sgkAy' => -1])), 'Çıkış ayının SGK matrahı 0 veya pozitif olmalıdır.');

// Faz 2.6: içerik — bildirimsiz fesihte bildirim süresi içindeki tavan istisnası, sabit SGK tavanı yok, 1,5 yıl uyarısı, durum live
$km = require dirname(__DIR__, 2) . '/app/tools/kidem/meta.php';
$kFaq = implode(' ', array_column($km['faq'], 'a'));
$eq('kıdem meta', [
    $km['status'],
    str_contains($km['content'], '297.270'),
    str_contains($km['content'], 'bildirim süresi içinde yürürlüğe giren tavandan ve ücret artışından yararlanır') && str_contains($km['content'], 'tavanı gelişmiş ayarlardan elle girin'),
    str_contains($kFaq, '9. HD 1998/4280 E., 1998/6443 K.') && str_contains($kFaq, 'tavanı gelişmiş ayarlardan elle girin'),
    str_contains($km['content'], 'Kanun metni 1,5 yıl sınırında hem 4 hem 6 haftalık okumaya elverişlidir; araç'),
], ['live', false, true, true, true]);

// JS kapalı POST: sayı olmayan brüt ("abc") tarih boş olsa da Türkçe biçim hatası verir (görünüm betiğiyle aynı sıra)
$kidemRender = static function (array $get): string {
    $keep = $_GET;
    $_GET = $get;
    $_SERVER['REQUEST_METHOD'] = 'GET';
    $_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? 'localhost';
    $_SERVER['SCRIPT_NAME'] = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
    $_SERVER['REQUEST_URI'] = '/araclar/kidem-tazminati-hesaplama';
    ob_start();
    try {
        $tool = App\Core\Tools::bySlug('kidem-tazminati-hesaplama');
        if ($tool) {
            (new App\Controllers\ToolController())->show(new App\Core\Request(), $tool);
        }
    } finally {
        $html = (string) ob_get_clean();
        $_GET = $keep;
        App\Core\Tax::setPeriod(null);
    }
    return $html;
};
$eq('kıdem abc biçim hatası', str_contains($kidemRender(['brut' => 'abc', 'giris' => '', 'cikis' => '']), 'Tutarları yalnızca rakam ve ondalık için virgülle girin'), true);

// Geçmiş yıl tavanı (ortak tablo Tax::severanceTable, 2024–2025 dönem kayıtları): 31.12.2025 çıkışında 53.919,68
$k25 = Kidem::hesapla(['giris' => $d('2015-01-01'), 'cikis' => $d('2025-12-31'), 'brut' => 120000]);
$eq('kıdem 2025 tavanı', [$k25['tavan'], $k25['sure']['yil'], $k25['sure']['ay'], $k25['sure']['gun'], $k25['kidemBrut']], [53919.68, 11, 0, 0, 593116.48]);
$eq('kıdem 2024 Mart tavanı', Kidem::hesapla(['giris' => $d('2015-01-01'), 'cikis' => $d('2024-03-31'), 'brut' => 120000])['tavan'], 35058.58);
$eq('kıdem ilk tavan kaydı', Kidem::ilkTavanKaydi(), '2024-01-01');
// 5510 md. 82: izin ücretinin SGK sınırı = çıkış ayının prim günü × günlük üst sınır (33.030 × 9 / 30 = 9.909), ayın diğer matrahı düşülür.
// Y1 araştırması (isten-cikis-hesaplama.md) örnek 3: 10 gün çalışma, son maaş 83.333,33, izin 20 gün → sınır 99.090, SGK matrahı 15.756,67.
$o3 = Kidem::hesapla(['giris' => $d('2023-07-01'), 'cikis' => $d('2026-07-10'), 'brut' => 250000, 'neden' => 'isveren', 'ek' => true, 'izin' => 20,
    'kum' => 1275000, 'sgkAy' => 83333.33]);
$eq('kıdem örnek 3 izin SGK (prim günü)', [$o3['izin']['brut'], $o3['izin']['sgkGun'], $o3['izin']['sgkSinir'], $o3['izin']['sgkMatrah'], $o3['izin']['sgkTavanUygulandi'],
    $o3['izin']['sgk'], $o3['izin']['matrah'], $o3['izin']['net']], [166666.67, 10.0, 99090.0, 15756.67, true, 2363.5, 164303.17, 105532.06]);
$eq('kıdem örnek 3 kıdem/ihbar', [$o3['kidemBrut'], $o3['kidemNet'], $o3['ihbar']['brut'], $o3['toplamNet']], [223209.61, 221515.45, 466666.67, 644838.85]);
// Prim günü elle: 30 gün → aylık tavan (eski davranış: SGK matrahı 166.666,67, kesinti 25.000); 0 gün → SGK kesintisi yok
$pg = static fn (?float $g, string $c = '2026-07-10', float $sgkAy = 83333.33, string $gi = '2023-07-01'): array => Kidem::hesapla(['giris' => $d($gi), 'cikis' => $d($c),
    'brut' => 250000, 'neden' => 'isveren', 'ek' => true, 'izin' => 20, 'kum' => 1275000, 'sgkAy' => $sgkAy, 'sgkGun' => $g])['izin'];
$z = $pg(30.0);
$eq('kıdem prim günü 30', [$z['sgkGun'], $z['sgkSinir'], $z['sgkMatrah'], $z['sgkTavanUygulandi'], $z['sgk']], [30.0, 297270.0, 166666.67, false, 25000.0]);
$z = $pg(0.0);
$eq('kıdem prim günü 0', [$z['sgkSinir'], $z['sgkMatrah'], $z['sgkTavanUygulandi'], $z['sgk'], $z['matrah']], [0.0, 0.0, true, 0.0, 166666.67]);
$z = $pg(null, '2026-07-10', 0.0);
$eq('kıdem prim günü sınırı aşmayan', [$z['sgkSinir'], $z['sgkMatrah'], $z['sgk']], [99090.0, 99090.0, 14863.5]);
$z = $pg(null, '2026-07-10', 99090.0);
$eq('kıdem prim günü sınırı dolu', [$z['sgkMatrah'], $z['sgk']], [0.0, 0.0]);
$z = Kidem::hesapla(['giris' => $d('2023-07-01'), 'cikis' => $d('2026-07-25'), 'brut' => 30000, 'neden' => 'isveren', 'ek' => true, 'izin' => 10, 'sgkAy' => 25000])['izin'];
$eq('kıdem prim günü sınırı altı', [$z['sgkGun'], $z['sgkSinir'], $z['sgkMatrah'], $z['sgkTavanUygulandi'], $z['sgk']], [25.0, 247725.0, 10000.0, false, 1500.0]);
// Varsayılan prim günü: ayın günü (en çok 30), ay sonunda 30 (31 ve 28/29 çeken aylar), giriş aynı aydaysa giriş gününden itibaren
$eq('kıdem prim günü varsayılan', [Kidem::primGunu($d('2020-01-01'), $d('2026-07-10')), Kidem::primGunu($d('2020-01-01'), $d('2026-07-31')),
    Kidem::primGunu($d('2020-01-01'), $d('2026-02-28')), Kidem::primGunu($d('2020-01-01'), $d('2024-02-29')), Kidem::primGunu($d('2020-01-01'), $d('2026-06-30')),
    Kidem::primGunu($d('2026-07-05'), $d('2026-07-20')), Kidem::primGunu($d('2026-07-05'), $d('2026-07-31')), Kidem::primGunu($d('2026-07-01'), $d('2026-07-31')),
    Kidem::primGunu($d('2026-08-05'), $d('2026-07-20'))], [10, 30, 30, 30, 30, 16, 27, 30, 20]);
$eq('kıdem ay sonu prim günü 30', $pg(null, '2026-07-31')['sgkSinir'], 297270.0);
foreach ([31.0, -1.0, 10.5, NAN, INF] as $pgH) {
    $eq('kıdem prim günü hata ' . $pgH, $err(fn () => $pg($pgH)), 'Çıkış ayının prim günü 0 ile 30 arasında tam sayı olmalıdır.');
}
// JS kapalı: prim günü formdan (sgkGun); hatalı değerde alan işaretlenir
$h = $kidemRender(['giris' => '2023-07-01', 'cikis' => '2026-07-10', 'brut' => '250.000', 'neden' => 'isveren', 'ek' => '1', 'izin' => '20', 'kum' => '1.275.000', 'sgkAy' => '83.333,33', 'sgkGun' => '']);
$eq('kıdem form prim günü varsayılan', [str_contains($h, '2.363,50'), str_contains($h, 'name="sgkGun"')], [true, true]);
$h = $kidemRender(['giris' => '2023-07-01', 'cikis' => '2026-07-10', 'brut' => '250.000', 'neden' => 'isveren', 'ek' => '1', 'izin' => '20', 'kum' => '1.275.000', 'sgkAy' => '83.333,33', 'sgkGun' => '30']);
$eq('kıdem form prim günü 30', str_contains($h, '25.000,00'), true);
$h = $kidemRender(['giris' => '2023-07-01', 'cikis' => '2026-07-10', 'brut' => '250.000', 'ek' => '1', 'sgkGun' => '31']);
$eq('kıdem form prim günü hata', (bool) preg_match('/name="sgkGun"[^>]*aria-invalid="true"/', $h) && str_contains($h, 'Çıkış ayının prim günü 0 ile 30'), true);
