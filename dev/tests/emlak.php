<?php
declare(strict_types=1);

/** Emlak vergisi testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Emlak\Calculator as Emlak;

$ep = Emlak::VARSAYILAN;
$ev = static fn (array $r): array => [$r['uygulanan'], $r['payDeger'], $r['oran'], $r['vergi'], $r['taksit1'], $r['taksit2']];

// İçerikteki örnekler
$near('emlak büyükşehir konut', $ev(Emlak::hesapla('konut', true, 3250000, 100, false, null, $ep)), [3250000, 3250000, 2, 6500, 3250, 3250]);
$near('emlak konut yarı hisse', $ev(Emlak::hesapla('konut', true, 3250000, 50, false, null, $ep)), [3250000, 1625000, 2, 3250, 1625, 1625]);
$near('emlak işyeri büyükşehir dışı', $ev(Emlak::hesapla('isyeri', false, 1800000, 100, false, null, $ep)), [1800000, 1800000, 2, 3600, 1800, 1800]);
$r = Emlak::hesapla('arsa', true, null, 100, false, null, $ep, 600, 4250);
$near('emlak arsa birim değer', [$r['hesaplanan'], $r['oran'], $r['vergi']], [2550000, 6, 15300]);
// 89 Seri No.lu Tebliğ Örnek 1: 1.500 m² × 4.000 = 6.000.000; 2025 değeri 900.000 → sınır 2.700.000
$r = Emlak::hesapla('arsa', false, null, 100, false, 900000, $ep, 1500, 4000);
$eq('emlak sınır uygulandı', [$r['sinirli'], $r['sinir'], $r['uygulanan'], $r['vergi']], [true, 2700000.0, 2700000.0, 8100.0]);
// Tebliğ Örnek 7: hesaplanan 1.429.000, sınır 2.964.000 → sınır aşılmadı
$r = Emlak::hesapla('konut', true, 1429000, 100, false, 988000, $ep);
$eq('emlak sınır aşılmadı', [$r['sinirli'], $r['sinir'], $r['uygulanan']], [false, 2964000.0, 1429000.0]);

// Kenar durumlar
$near('emlak muaf konut', $ev(Emlak::hesapla('konut', true, 2000000, 100, true, null, $ep)), [2000000, 2000000, 0, 0, 0, 0]);
$near('emlak muaf arsaya uygulanmaz', Emlak::hesapla('arsa', false, 1000000, 100, true, null, $ep)['vergi'], 3000);
// Lira kesri atılır, tek lira vergide taksitler 0,50
$near('emlak lira kesri', $ev(Emlak::hesapla('konut', false, 1999, 100, false, null, $ep)), [1999, 1999, 1, 1, 0.5, 0.5]);
// m² × birim değerde bin liraya kadar kesir atılır: 123,4 × 1.000 = 123.400 → 123.000
$near('emlak bin lira kesri', Emlak::hesapla('arazi', false, null, 100, false, null, $ep, 123.4, 1000)['hesaplanan'], 123000);

// Hatalar
$eq('emlak hata değer', $err(fn () => Emlak::hesapla('konut', true, 0, 100, false, null, $ep)), Emlak::DEGER_HATA);
$eq('emlak hata hisse', $err(fn () => Emlak::hesapla('konut', true, 1000000, 120, false, null, $ep)), Emlak::HISSE_HATA);
$eq('emlak hata tür', $err(fn () => Emlak::hesapla('villa', true, 1000000, 100, false, null, $ep)), Emlak::TUR_HATA);

// Form (JS kapalı yol)
$fm = static fn (array $q): array => Emlak::form($q, $ep);
$eq('emlak form boş', [$fm([])['girdi'], $fm([])['sonuc']], [false, null]);
$eq('emlak form biçim', $fm(['deger' => '2.5x'])['hata'], Emlak::BICIM_HATA);
$eq('emlak form m2 eksik', $fm(['tur' => 'arsa', 'yontem' => 'birim', 'birim' => '1000'])['hata'], Emlak::M2_HATA);
$r = $fm(['tur' => 'konut', 'bs' => '1', 'deger' => '3.250.000', 'hisse' => '50']);
$near('emlak form sonuç', [$r['sonuc']['vergi'] ?? null, $r['sonuc']['taksit1'] ?? null], [3250, 1625]);
$eq('emlak form büyükşehir hayır', $fm(['tur' => 'isyeri', 'bs' => '0', 'deger' => '1800000'])['sonuc']['oran'] ?? null, 2.0);
$eq('emlak parametre', Emlak::parametreler(static fn (string $k, string $d): string => $k === 'emlak_oran_konut' ? '1,5' : $d)['konut'], 1.5);

// Denetim düzeltmeleri: JS kapalıyken yöntem seçilmeden yalnız m² + birim doldurulursa sessiz 0 yerine hata
$r = $fm(['tur' => 'arsa', 'bs' => '1', 'yontem' => 'deger', 'deger' => '', 'm2' => '600', 'birim' => '4250']);
$eq('emlak form yöntem hatası', [$r['girdi'], $r['hata'], $r['sonuc']], [true, Emlak::YONTEM_HATA, null]);
$near('emlak form birim arsa', $fm(['tur' => 'arsa', 'bs' => '1', 'yontem' => 'birim', 'm2' => '600', 'birim' => '4250'])['sonuc']['vergi'] ?? null, 15300);
// Binada m² × birim değer yöntemi yok
$eq('emlak bina birim formu', $fm(['tur' => 'konut', 'yontem' => 'birim', 'm2' => '100', 'birim' => '5000'])['hata'], Emlak::BINA_HATA);
$eq('emlak bina birim hesapla', $err(fn () => Emlak::hesapla('isyeri', true, null, 100, false, null, $ep, 100, 5000)), Emlak::BINA_HATA);
// Sınır katsayısı boş/0 → sınır uygulanmaz, önceki değer yok sayılır
$ep0 = Emlak::parametreler(static fn (string $k, string $d): string => $k === 'emlak_sinir_kat' ? '' : $d);
$eq('emlak sınır kapalı param', $ep0['sinirKat'], 0.0);
$r = Emlak::form(['tur' => 'arsa', 'bs' => '0', 'yontem' => 'birim', 'm2' => '1500', 'birim' => '4000', 'onceki' => '900000'], $ep0);
$eq('emlak sınır kapalı', [$r['sonuc']['sinir'], $r['sonuc']['uygulanan']], [null, 6000000.0]);

// 2027: geçici md. 23'teki üç kat sınırı yalnız 2026 vergi değerleri içindir. 2027-01-01 dönemi (kurulumda taslak) emlak_sinir_kat = 0
// getirir; dönem yayına alınınca 2027 hesabında önceki yıl değeri girilse de sınır uygulanmaz, 2026 hesabı aynı kalır.
$emDonem = array_values(array_filter((array) require dirname(__DIR__, 2) . '/database/content/param-donemleri.php',
    static fn (array $p): bool => $p[1] === '2027-01-01'));
$emDeger = array_column($emDonem, 2, 0);
// İmalattaki 5 puan 31.12.2027'ye uzatıldığı için (12145 sayılı Cumhurbaşkanı Kararı) dönemde sgk_tesvik_imalat satırı yoktur.
$eq('emlak 2027 taslak dönemi', [$emDeger['emlak_sinir_kat'] ?? null, $emDeger['sgk_tesvik_imalat'] ?? null, $emDeger['asgari_ucret_brut'] ?? null, $emDeger['parametre_yili'] ?? null,
    array_values(array_unique(array_column($emDonem, 3)))], ['0', null, '42966.00', '2027', ['taslak']]);
$emDb = App\Core\Database::instance();
$emOku = static fn (): array => Emlak::parametreler(static fn (string $k, string $d): string => App\Core\Tax::get($k, $d));
$emSinirli = static function (array $p): array {
    $s = Emlak::form(['tur' => 'arsa', 'bs' => '0', 'yontem' => 'birim', 'm2' => '1500', 'birim' => '4000', 'onceki' => '900000'], $p)['sonuc'];
    return [$s['sinir'], $s['uygulanan']];
};
$emDb->pdo()->beginTransaction();
try {
    $emDb->delete('param_values', "valid_from = '2027-01-01'");
    foreach ($emDonem as $p) {
        $emDb->insert('param_values', ['skey' => $p[0], 'valid_from' => $p[1], 'svalue' => $p[2], 'status' => 'taslak', 'note' => '', 'updated_at' => App\Core\Database::now()]);
    }
    App\Core\Tax::flush();
    App\Core\Tax::setDate(new DateTimeImmutable('2027-03-01'));
    $eq('emlak 2027 taslakken sınır katsayısı temel değer', $emOku()['sinirKat'], 3.0);
    $emDb->query("UPDATE param_values SET status = 'yayinda' WHERE valid_from = '2027-01-01'");
    App\Core\Tax::flush();
    App\Core\Tax::setDate(new DateTimeImmutable('2027-03-01'));
    $eq('emlak 2027 yayında: sınır yok', [$emOku()['sinirKat'], $emSinirli($emOku())], [0.0, [null, 6000000.0]]);
    $eq('emlak 2027 yayında: imalat teşviki 5 puan sürer', (float) App\Core\Tax::get('sgk_tesvik_imalat'), 5.0);
    App\Core\Tax::setDate(new DateTimeImmutable('2026-06-01'));
    $eq('emlak 2026 hesabı: sınır sürer', [$emOku()['sinirKat'], $emSinirli($emOku())], [3.0, [2700000.0, 2700000.0]]);
    $eq('emlak 2026 hesabı: imalat teşviki 5 puan', (float) App\Core\Tax::get('sgk_tesvik_imalat'), 5.0);
} finally {
    $emDb->pdo()->rollBack();
    App\Core\Tax::flush();
    App\Core\Tax::setPeriod(null);
}
