<?php
declare(strict_types=1);

/** Pişmanlık zammı (VUK 371) ve gecikme faizi (VUK 112/3) testleri. dev/test-araclar.php içinden yüklenir: $eq, $near, $err, $d. */

use App\Tools\Gecikmezammi\Calculator as Gz;
use App\Tools\Pismanlik\Calculator as Pz;

$pzR = Gz::rates();
$pzRows = static fn (array $s): array => array_map(static fn ($r) => [$r['baslangic'], $r['bitis'], $r['oran'], $r['zam']], $s['rows']);

// GİB Pişmanlıkla Beyan Rehberi (Ağustos 2024) Örnek 2: vade 26.08.2024, beyan 15.10.2024 → son gün 30.10.2024, 3 ay × %4,5 = %13,5
$pz = Pz::pismanlik(100000, $d('2024-08-26'), $d('2024-10-15'), null, $pzR);
$eq('pz GİB örnek 2 son gün', [$pz['sonGun'], $pz['kaydi'], $pz['bitis']], ['30.10.2024', false, '30.10.2024']);
$eq('pz GİB örnek 2 dönemler', $pzRows($pz), [
    ['27.08.2024', '26.09.2024', 4.5, 4500.0],
    ['27.09.2024', '26.10.2024', 4.5, 4500.0],
    ['27.10.2024', '26.11.2024', 4.5, 4500.0],
]);
$eq('pz GİB örnek 2 toplam', [$pz['ay'], $pz['toplamOran'], $pz['zam']], [3, 13.5, 13500.0]);
$eq('pz GİB örnek 2 erken ödeme bilgisi', $pz['erken'], ['tarih' => '26.10.2024', 'ay' => 2, 'oran' => 9.0, 'zam' => 9000.0]);
$pz = Pz::pismanlik(100000, $d('2024-08-26'), $d('2024-10-15'), $d('2024-10-24'), $pzR);
$eq('pz GİB örnek 2 — 24.10.2024 ödeme %9', [$pz['ay'], $pz['toplamOran'], $pz['zam'], $pz['odemeGirildi']], [2, 9.0, 9000.0, true]);

// İçerikteki örnek: 100.000 TL, vade 28.10.2025, beyan 20.01.2026 → son gün 04.02.2026, %4,5 + 3 × %3,7 = %15,6
$pz = Pz::pismanlik(100000, $d('2025-10-28'), $d('2026-01-20'), null, $pzR);
$eq('pz örnek son gün', $pz['sonGun'], '04.02.2026');
$eq('pz örnek dönemler', $pzRows($pz), [
    ['29.10.2025', '28.11.2025', 4.5, 4500.0],
    ['29.11.2025', '28.12.2025', 3.7, 3700.0],
    ['29.12.2025', '28.01.2026', 3.7, 3700.0],
    ['29.01.2026', '28.02.2026', 3.7, 3700.0],
]);
$eq('pz örnek toplam', [$pz['toplamOran'], $pz['zam'], $pz['odenecek'], $pz['tamAy'], $pz['kesirGun']], [15.6, 15600.0, 115600.0, 3, 7]);
$eq('pz örnek erken', $pz['erken'], ['tarih' => '28.01.2026', 'ay' => 3, 'oran' => 11.9, 'zam' => 11900.0]);
$pz = Pz::pismanlik(100000, $d('2025-10-28'), $d('2026-01-20'), $d('2026-01-27'), $pzR);
$eq('pz örnek 27.01.2026 ödeme', [$pz['ay'], $pz['toplamOran'], $pz['zam']], [3, 11.9, 11900.0]);
$eq('pz örnek süre metni', Pz::sureMetni(Pz::pismanlik(100000, $d('2025-10-28'), $d('2026-01-20'), null, $pzR)), '4 ay (3 ay 7 gün; ay kesri tam ay sayılır)');

// Kenar: ay sınırında ödeme (vade + tam 1 ay) kesir yok; bir gün sonrası 2. ay
$pz = Pz::pismanlik(1000, $d('2026-01-28'), $d('2026-02-20'), $d('2026-02-28'), $pzR);
$eq('pz ay sınırı', [$pz['ay'], $pz['kesirGun'], $pz['zam'], $pz['erken']], [1, 0, 37.0, null]);
$pz = Pz::pismanlik(1000, $d('2026-01-28'), $d('2026-02-20'), $d('2026-03-01'), $pzR);
$eq('pz ay sınırı + 1 gün', [$pz['ay'], $pz['zam'], $pz['erken']['tarih'] ?? null], [2, 74.0, '28.02.2026']);
// Kenar: ay sonu kırpma (vade 31.01 → 28.02 → 31.03)
$pz = Pz::pismanlik(1000, $d('2026-01-31'), $d('2026-03-20'), $d('2026-03-25'), $pzR);
$eq('pz ay sonu kırpma', array_map(static fn ($r) => [$r['baslangic'], $r['bitis']], $pz['rows']), [['01.02.2026', '28.02.2026'], ['01.03.2026', '31.03.2026']]);
// Kenar: son gün tatil → VUK 18 kaydırma (beyan 06.03.2026 + 15 = 21.03.2026 Cumartesi, Ramazan Bayramı 2. gün → 23.03.2026 Pazartesi)
$pz = Pz::pismanlik(1000, $d('2026-02-26'), $d('2026-03-06'), null, $pzR);
$eq('pz son gün kaydırma', [$pz['sonGunAsil'], $pz['sonGun'], $pz['kaydi'], $pz['bayramYok']], ['21.03.2026', '23.03.2026', true, false]);
$eq('pz kaydırma notu', Pz::notlar($pz)[1][1] ?? '', 'Beyanı izleyen 15. gün (21.03.2026) hafta sonu ya da resmî tatile denk geldiği için süre ilk iş günü olan 23.03.2026 tarihine uzar (VUK md. 18).');
// Bayram tablosu olmayan yıl uyarısı
$pz = Pz::pismanlik(100000, $d('2023-08-28'), $d('2023-10-16'), null, $pzR); // 2023: bayram tablosunda yok (Takvim::BAYRAMLAR 2024'ten başlar)
$eq('pz bayram tablosu yok uyarısı', array_column(Pz::notlar($pz), 0), ['info', 'info', 'warning']);
// Yuvarlama farkı son satıra: 333,33 × 3 dönem
$pz = Pz::pismanlik(333.33, $d('2025-10-28'), $d('2026-01-20'), null, $pzR);
$eq('pz yuvarlama', [$pz['zam'], round(array_sum(array_column($pz['rows'], 'zam')), 2)], [52.0, 52.0]);

// Gecikme faizi: 100.000, vade 28.04.2025, tahakkuk 10.02.2026 → 7 × 4,5 + 2 × 3,7 = %38,9 (13 gün kesir atılır)
$gf = Pz::gecikmeFaizi(100000, $d('2025-04-28'), $d('2026-02-10'), 'tahakkuk', $pzR);
$eq('gf örnek', [$gf['ay'], $gf['kesirGun'], $gf['toplamOran'], $gf['zam'], $gf['odenecek']], [9, 13, 38.9, 38900.0, 138900.0]);
$eq('gf örnek oranlar', array_column($gf['rows'], 'oran'), [4.5, 4.5, 4.5, 4.5, 4.5, 4.5, 4.5, 3.7, 3.7]);
$eq('gf 7. dönem (ay içi değişim → eski oran)', [$gf['rows'][6]['baslangic'], $gf['rows'][6]['bitis'], $gf['rows'][6]['oran']], ['29.10.2025', '28.11.2025', 4.5]);
$eq('gf süre metni', Pz::sureMetni($gf), '9 ay (13 günlük ay kesri dikkate alınmaz)');
// Kenar: bir aydan kısa süre → faiz 0 ve not
$gf = Pz::gecikmeFaizi(1000, $d('2026-01-28'), $d('2026-02-27'), 'yargi', $pzR);
$eq('gf bir aydan kısa', [$gf['ay'], $gf['zam'], $gf['rows'], $gf['bitisTur']], [0, 0.0, [], 'yargi']);
$eq('gf bir aydan kısa notu', Pz::notlar($gf), [['info', 'Süre bir aydan kısa; gecikme faizinde ay kesirleri dikkate alınmadığından faiz hesaplanmaz.']]);

// Hatalar
$eq('pz beyan vadeden önce', $err(fn () => Pz::pismanlik(1000, $d('2026-01-28'), $d('2026-01-28'), null, $pzR)), 'Pişmanlık beyan tarihi normal vade tarihinden sonra olmalıdır; vadesinde ödenen vergiye pişmanlık zammı uygulanmaz.');
$eq('pz ödeme son günden sonra', str_starts_with((string) $err(fn () => Pz::pismanlik(1000, $d('2025-10-28'), $d('2026-01-20'), $d('2026-02-05'), $pzR)), 'Ödeme tarihi pişmanlık süresinin son gününden (04.02.2026) sonra olamaz.'), true);
$eq('pz ödeme beyandan önce', $err(fn () => Pz::pismanlik(1000, $d('2025-10-28'), $d('2026-01-20'), $d('2026-01-19'), $pzR)), 'Ödeme tarihi pişmanlık beyan tarihinden önce olamaz.');
$eq('pz eski vade', $err(fn () => Pz::pismanlik(1000, $d('2005-01-01'), $d('2005-02-01'), null, $pzR)), 'Oran tablosu 19.11.2009 tarihinden başlıyor; daha eski vadeler için hesap yapılamaz.');
$eq('gf bitiş vadeden önce', $err(fn () => Pz::gecikmeFaizi(1000, $d('2026-01-28'), $d('2026-01-20'), 'tahakkuk', $pzR)), 'Bitiş tarihi normal vade tarihinden sonra olmalıdır.');
$eq('pz sıfır tutar', $err(fn () => Pz::pismanlik(0, $d('2026-01-28'), $d('2026-02-20'), null, $pzR)), 'Vergi tutarını girin (0\'dan büyük olmalı).');

// JS kapalıyken sorgu (Calculator::sorgu)
$pzQ = static fn (array $q) => Pz::sorgu($q + ['mod' => 'pismanlik', 'tutar' => '100.000,00', 'vade' => '2025-10-28', 'beyan' => '2026-01-20', 'odeme' => '', 'bitis' => '', 'bitistur' => 'tahakkuk'], $pzR);
$eq('pz sorgu pişmanlık', $pzQ([])['sonuc']['zam'] ?? null, 15600.0);
$eq('pz sorgu ödeme', $pzQ(['odeme' => '2026-01-27'])['sonuc']['zam'] ?? null, 11900.0);
$eq('pz sorgu faiz', $pzQ(['mod' => 'faiz', 'vade' => '2025-04-28', 'bitis' => '2026-02-10'])['sonuc']['zam'] ?? null, 38900.0);
$eq('pz sorgu ödeme geçersiz', $pzQ(['odeme' => '2026-02-30'])['hata'], 'Ödeme tarihi geçerli bir tarih değil; boş bırakırsanız son ödeme günü kullanılır.');
$eq('pz sorgu mod geçersiz', [$pzQ(['mod' => 'x'])['hata'], Pz::hataAlan($pzQ(['mod' => 'x'])['hata'])], ['Hesaplama türünü seçin: pişmanlık zammı veya gecikme faizi.', ['mod']]);
$eq('pz sorgu bitiş türü geçersiz', Pz::hataAlan($pzQ(['mod' => 'faiz', 'bitistur' => 'x'])['hata']), ['bitistur']);
$eq('pz sorgu bitiş boş', Pz::hataAlan($pzQ(['mod' => 'faiz'])['hata']), ['bitis']);
$eq('pz sorgu tutar harf', Pz::hataAlan($pzQ(['tutar' => 'abc'])['hata']), ['tutar']);
$eq('pz hata alanı iki tarih', Pz::hataAlan('Pişmanlık beyan tarihi normal vade tarihinden sonra olmalıdır; vadesinde ödenen vergiye pişmanlık zammı uygulanmaz.'), ['vade', 'beyan']);
$pzS = Pz::sorgu(['mod' => null, 'tutar' => null], $pzR);
$eq('pz sorgu ilk açılış', [$pzS['in']['mod'], $pzS['in']['bitistur'], $pzS['sonuc'], $pzS['hata']], ['pismanlik', 'tahakkuk', null, null]);

// Görünüm: PHP ve JS aynı kurallar (metin denetimi)
$pzV = (string) file_get_contents(dirname(__DIR__, 2) . '/app/tools/pismanlik/views/index.php')
    . (string) file_get_contents(dirname(__DIR__, 2) . '/assets/js/tools/pismanlik.js'); // görünüm + araç betiği (satır içi betik yok, CSP)
foreach (['Pişmanlık zammını hesapla', 'Gecikme faizini hesapla', 'role="radiogroup"', 'data-ssr-err', "action=\"<?= e(path('/araclar/' . \$tool['slug'])) ?>\"",
    'ay kesri tam ay sayılır)', 'günlük ay kesri dikkate alınmaz)', 'Süre bir aydan kısa; gecikme faizinde ay kesirleri dikkate alınmadığından faiz hesaplanmaz.'] as $pzK) {
    $eq('pz görünüm: ' . $pzK, str_contains($pzV, $pzK), true);
}
// İçerik en az 700 kelime ve kaynak / son kontrol tarihi
$pzM = require dirname(__DIR__, 2) . '/app/tools/pismanlik/meta.php';
$eq('pz içerik ≥ 700 kelime', count(preg_split('/\s+/u', trim(strip_tags($pzM['content'])))) >= 700, true);
$eq('pz içerik kaynak + tarih + Danıştay', [str_contains($pzM['content'], 'son kontrol tarihi: 01.12.2026'), str_contains($pzM['content'], 'E.2013/5168, K.2017/7036'), str_contains($pzM['content'], '15.600,00 TL'), str_contains($pzM['content'], '38.900,00 TL')], [true, true, true, true]);
$eq('pz süre metni bir aydan kısa', Pz::sureMetni(Pz::pismanlik(1000, $d('2026-02-26'), $d('2026-03-06'), null, $pzR)), '1 ay (25 gün; ay kesri tam ay sayılır)');
