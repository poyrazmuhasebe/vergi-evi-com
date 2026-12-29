<?php
declare(strict_types=1);

/**
 * Noter ve defter tasdik araçları bütün yıllık tarifeleri TEK yıldan okur (BaslikYili::aracOkuyucu). 5 Ocak 2027'de, 2027 dönemi yayında
 * ama tarifelerden yalnız bir kısmı girilmişken sayfa (sunucu sonucu, JS'ye giden paket, tablo, yıl etiketi, metin cümlesi) 2026'da kalır;
 * hepsi girilince 2027'ye geçer. Harç tutarları bu testin uydurma değerleridir. Sonunda dönem ve gün eski hâline döner.
 */

use App\Core\BaslikYili;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Request;
use App\Core\RateWidgets;
use App\Core\Saat;
use App\Core\Tax;
use App\Core\Tools;
use App\Core\TutarTablolari;

$nyDb = Database::instance();
$nyOnce = $nyDb->fetchAll("SELECT * FROM param_values WHERE valid_from = '2027-01-01'");
$nyTaslak = [];
foreach (require ROOT_PATH . '/database/content/param-donemleri.php' as $p) {
    if ($p[1] === '2027-01-01') {
        $nyTaslak[$p[0]] = $p[2];
    }
}
$nyHarc = [
    'defter_tasdik_harci' => '{"isletme":800,"serbest":1000,"bilanco":1000,"muhur":250}',
    'noter_harc_tarifesi' => '{"sozlesme_binde":1.13,"sozlesme_min":2000,"sozlesme_max":1000000,"arac_binde":2,"arac_min":1000,"vekalet":400,"imza":300,"suret":50,"ihtar":500}',
];
$nyKur = static function (array $degerler) use ($nyDb): void {
    $nyDb->delete('param_values', "valid_from = '2027-01-01'");
    foreach ($degerler as $k => $v) {
        $nyDb->insert('param_values', ['skey' => $k, 'valid_from' => '2027-01-01', 'svalue' => $v, 'status' => 'yayinda', 'note' => '', 'updated_at' => Database::now()]);
    }
    Tax::flush();
    Cache::clear();
};
$nySayfa = static function (string $slug): string {
    $_SERVER = ['REQUEST_METHOD' => 'GET', 'REQUEST_URI' => '/araclar/' . $slug, 'SCRIPT_NAME' => '/index.php', 'HTTP_HOST' => 'localhost'] + $_SERVER;
    ob_start();
    try {
        (new App\Controllers\ToolController())->show(new Request(), (array) Tools::bySlug($slug));
    } finally {
        $html = (string) ob_get_clean();
    }
    return $html;
};
$nyOlc = static function () use ($nySayfa): array {
    $d = $nySayfa('defter-tasdik-ucreti-hesaplama');
    preg_match('~id="deftertasdik-js">(.*?)</script>~s', $d, $m);
    $P = json_decode($m[1] ?? '', true)['P'] ?? [];
    preg_match('~data-o="toplam">([^<]+)~', $d, $t);
    preg_match('~(\d{4}) tarifesi: yazı~u', $d, $y);
    $n = $nySayfa('noter-ucreti-hesaplama');
    preg_match('~id="noter-js">(.*?)</script>~s', $n, $nm);
    $nP = json_decode($nm[1] ?? '', true)['P'] ?? [];
    preg_match('~(\d{4}) tarifesi: noter~u', $n, $ny);
    $tab = TutarTablolari::tablo('defter-acilis');
    return [
        'defter' => [trim(str_replace("\u{a0}", ' ', $t[1] ?? '')), (int) ($y[1] ?? 0), $tab['satirlar'][0]['hucreler'][1], str_contains($tab['baslik'], '(2027)') ? 2027 : 2026,
            tl(App\Tools\Deftertasdik\Calculator::hesapla('bilanco', 'acilis', 100.0, $P)['toplam']) . ' TL'],
        'noter' => [tl(App\Tools\Noter\Calculator::hesapla('vekalet', null, 1.0, 1.0, null, $nP)['toplam']) . ' TL', (int) ($ny[1] ?? 0)],
        'cumle' => [str_contains((string) RateWidgets::apply('{{yeniyil:defter-tasdik-2027}}'), '2027 harç ve ücretleriyle hesap yapar'),
            str_contains((string) RateWidgets::apply('{{yeniyil:noter-ucreti-2027}}'), '2027 harç ve ücretleriyle hesap yapar')],
    ];
};
// Beklenen: [defter yılı, noter yılı]; 2026 = 1.667,90 / 515,56
$nyTemel = ['parametre_yili' => '2027', 'asgari_ucret_brut' => $nyTaslak['asgari_ucret_brut']];
$nyUcret = ['noter_ucret_tarifesi' => $nyTaslak['noter_ucret_tarifesi']];
$nyOnay = ['defter_onaylama_ucreti' => $nyTaslak['defter_onaylama_ucreti']];
$nyDurumlar = [
    'hiçbiri (yalnız asgari ücret)' => [$nyTemel, 2026, 2026],
    'yalnız noter ücret tarifesi' => [$nyTemel + $nyUcret, 2026, 2026],
    'yalnız onaylama ücreti' => [$nyTemel + $nyOnay, 2026, 2026],
    'yalnız defter harcı' => [$nyTemel + ['defter_tasdik_harci' => $nyHarc['defter_tasdik_harci']], 2026, 2026],
    'yalnız noter harcı' => [$nyTemel + ['noter_harc_tarifesi' => $nyHarc['noter_harc_tarifesi']], 2026, 2026],
    'taslak tamam, harç yok' => [$nyTaslak, 2026, 2026],
    'hepsi' => [$nyTaslak + $nyHarc, 2027, 2027],
];
// 2027: harç 1.250 + 375 + 4 × 106,50 + 33,28 + KDV 166,86 = 2.251,14; vekâletname 400 + 120 + 106,50 + KDV 45,30 = 671,80
$nyBekle = static fn (int $d, int $n): array => [
    'defter' => $d === 2027 ? ['2.251,14 TL', 2027, '2.251,14 TL', 2027, '2.251,14 TL'] : ['1.667,90 TL', 2026, '1.667,90 TL', 2026, '1.667,90 TL'],
    'noter' => $n === 2027 ? ['671,80 TL', 2027] : ['515,56 TL', 2026],
    'cumle' => [$d === 2027, $n === 2027],
];
$nySunucu = $_SERVER;
$nyGet = $_GET;
$_GET = [];
try {
    Saat::sabitle(new DateTimeImmutable('2027-01-05'));
    foreach ($nyDurumlar as $ad => [$deger, $d1, $n1]) {
        $nyKur($deger);
        $olcum = $nyOlc();
        $karisik = tl(App\Tools\Deftertasdik\Calculator::hesapla('bilanco', 'acilis', 100.0, App\Tools\Deftertasdik\Calculator::parametreler(Tax::get(...)))['toplam']);
        $karisikN = tl(App\Tools\Noter\Calculator::hesapla('vekalet', null, 1.0, 1.0, null, App\Tools\Noter\Calculator::parametreler(Tax::get(...)))['toplam']);
        echo "BİLGİ: tek yıl | {$ad} | defter: korumasız {$karisik} → {$olcum['defter'][0]} ({$olcum['defter'][1]}) | vekâletname: korumasız {$karisikN} → {$olcum['noter'][0]} ({$olcum['noter'][1]})\n";
        $eq('tek yıl: ' . $ad, $olcum, $nyBekle($d1, $n1));
        // 2027 tarifesi taşınmaz satışı sınırını tutar olarak yazmaz: 2027'ye geçen sayfa 2026 sınırını kullandığını söyler, tablo başlığı yılı izler
        $nySyf = $nySayfa('noter-ucreti-hesaplama');
        $eq('tek yıl: noter taşınmaz notu ve tablo yılı, ' . $ad, [str_contains($nySyf, '2026 tarifesindendir'), str_contains($nySyf, "<h2>{$n1} noter harç ve ücretleri</h2>")], [$n1 === 2027, true]);
    }
    // Açıkça seçilen dönem de karışık tutar vermez
    $nyKur($nyTaslak);
    Tax::setPeriod('2027');
    $eq('tek yıl: ?donem=2027, harç yok', $nyOlc(), $nyBekle(2026, 2026));
    Tax::setPeriod(null);
    // 31 Aralık 2026'da her şey yayındayken bile 2026 tutarı
    $nyKur($nyTaslak + $nyHarc);
    Saat::sabitle(new DateTimeImmutable('2026-12-31'));
    $eq('tek yıl: 31.12.2026, 2027 yayında', array_slice($nyOlc(), 0, 2), array_slice($nyBekle(2026, 2026), 0, 2));
} finally {
    [$_SERVER, $_GET] = [$nySunucu, $nyGet];
    Saat::sabitle(null);
    Tax::setPeriod(null);
    $nyDb->delete('param_values', "valid_from = '2027-01-01'");
    foreach ($nyOnce as $r) {
        $nyDb->insert('param_values', $r);
    }
    Tax::flush();
    Cache::clear();
}
