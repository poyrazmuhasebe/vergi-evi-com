<?php
declare(strict_types=1);

/**
 * Enflasyon Hesaplama (app/tools/enflasyon). Resmî kontrol noktaları: docs/arastirma/yeni-araclar/enflasyon-hesaplama.md §3–4
 * (TÜİK / TCMB: Aralık 2025 → Ekim 2026 %27,52; Ekim 2025 → Ekim 2026 %29,77; Yİ-ÜFE yıllık %27,41).
 */

use App\Core\Yiufe;
use App\Tools\Enflasyon\Calculator as Enf;

$enfT = Enf::tufe(Enf::tufeVarsayilan());
$enfY = Yiufe::all(Yiufe::defaultJson());
$enfH = static fn (float $t, string $b, string $s, ?float $g = null, ?array $tab = null): array => Enf::hesapla($t, $b, $s, 'tufe', $g, $tab ?? $enfT);

// Tablo: 2003-01'den başlar, 2025 ortalaması 100, kontrol noktaları
$eq('enflasyon: tablo ilk ay', array_key_first($enfT), '2003-01');
$near('enflasyon: 2025 ortalaması = 100', array_sum(array_map(static fn (int $m) => $enfT[sprintf('2025-%02d', $m)], range(1, 12))) / 12, 100.0, 0.000001);
$eq('enflasyon: Aralık 2025 ve Ekim 2026 düzeyi', [round($enfT['2025-12'], 2), $enfT['2026-10']], [110.39, 140.77]);
// TCMB aylık oranları 2026 (Oca–Eki) tablodan birebir
$enfAylik = [];
foreach (range(1, 10) as $m) {
    $enfAylik[] = round(($enfT[sprintf('2026-%02d', $m)] / $enfT[Yiufe::addMonths(sprintf('2026-%02d', $m), -1)] - 1) * 100, 2);
}
$eq('enflasyon: 2026 aylık oranlar = TCMB', $enfAylik, [4.84, 2.96, 1.94, 4.18, 1.71, 0.99, 1.78, 1.84, 1.84, 2.58]);

// Örnek 1: Aralık 2025 → Ekim 2026, 100.000 TL — resmî %27,52
$r = $enfH(100000.0, '2025-12', '2026-10');
$eq('enflasyon ö1: dönem enflasyonu %27,52', round($r['enflasyon'], 2), 27.52);
$eq('enflasyon ö1: güncel tutar', $r['guncel'], 127524.12);
$eq('enflasyon ö1: alım gücü kaybı %21,58', round($r['alimGucuKaybi'], 2), 21.58);
$eq('enflasyon ö1: 10 ay, yıllık ortalama yok', [$r['aySayisi'], $r['yillik']], [10, null]);
// Örnek 2: Ekim 2025 → Ekim 2026, 10.000 TL — yıllık %29,77
$r = $enfH(10000.0, '2025-10', '2026-10');
$eq('enflasyon ö2: yıllık %29,77', round($r['enflasyon'], 2), 29.77);
$eq('enflasyon ö2: güncel tutar', $r['guncel'], 12976.87);
$near('enflasyon ö2: 12 ayda yıllık ortalama = dönem', $r['yillik'], $r['enflasyon'], 1e-9);
// Örnek 3: reel getiri %40 → %7,88 (Fisher)
$eq('enflasyon ö3: reel getiri %7,88', round($enfH(10000.0, '2025-10', '2026-10', 40.0)['reel'], 2), 7.88);
// Örnek 4: zincir hatası — aylık oranlar çarpılırsa %27,51; endeks düzeyleri %27,52
$enfZincir = 1.0;
foreach ([4.84, 2.96, 1.94, 4.18, 1.71, 0.99, 1.78, 1.84, 1.84, 2.58] as $o) {
    $enfZincir *= 1 + $o / 100;
}
$eq('enflasyon ö4: zincir %27,51 ≠ endeks %27,52', [round(($enfZincir - 1) * 100, 2), round($enfH(1.0, '2025-12', '2026-10')['enflasyon'], 2)], [27.51, 27.52]);
// Örnek 5: Yİ-ÜFE Ekim 2025 → Ekim 2026, 1.000 TL — yıllık %27,41
$r = Enf::hesapla(1000.0, '2025-10', '2026-10', 'yiufe', null, $enfY);
$eq('enflasyon ö5: Yİ-ÜFE', [$r['guncel'], round($r['enflasyon'], 2)], [1274.06, 27.41]);
// Örnek 6: Kasım 2026 henüz yok (01.12.2026) → hata + beklenen yayım bilgisi
$s = Enf::sorgu(['tutar' => '1.000', 'bas_ay' => '10', 'bas_yil' => '2025', 'bit_ay' => '11', 'bit_yil' => '2026'], ['tufe' => $enfT, 'yiufe' => $enfY]);
$eq('enflasyon ö6: yayımlanmamış ay', [$s['hata'], $s['hataAlan'], $s['bilgi']],
    ['Bitiş ayının endeksi tabloda yok (henüz yayımlanmamış olabilir); yayımlanmış bir ay seçin.', ['bit_ay'], 'Tablodaki son veri Ekim 2026. Kasım 2026 verisi 03.12.2026 tarihinde (beklenen) yayımlanır.']);

// Kenar durumları: aynı ay (k = 1), ters yön (indirgeme), 2003 zincirli ay, uzun dönem yıllık ortalama
$r = $enfH(5000.0, '2026-05', '2026-05', 25.0);
$eq('enflasyon: aynı ay', [$r['katsayi'], $r['guncel'], $r['fark'], $r['reel']], [1.0, 5000.0, 0.0, 25.0]);
$r = $enfH(10000.0, '2026-10', '2020-01');
$eq('enflasyon: ters yön (geçmiş değere indirgeme)', [$r['aySayisi'], $r['guncel'], $r['katsayi'] < 1], [-81, 996.31, true]);
$r = $enfH(10000.0, '2020-01', '2026-10');
$eq('enflasyon: Ocak 2020 → Ekim 2026 (SSS örneği)', [$r['guncel'], round($r['katsayi'], 6), round($r['yillik'], 2)], [100370.29, 10.037029, 40.73]);
$eq('enflasyon: 2003 zincirli ay', $enfH(1000.0, '2003-01', '2025-12')['guncel'], 37079.31);
// Form yolu: varsayılan aylar (bitiş = tablonun son ayı, başlangıç 12 ay önce), boş tutar hesaplanmaz
$s = Enf::sorgu([], ['tufe' => $enfT, 'yiufe' => $enfY]);
$eq('enflasyon: boş form', [$s['dolu'], $s['in']['bas_yil'], $s['in']['bas_ay'], $s['in']['bit_yil'], $s['in']['bit_ay']], [false, '2025', '10', '2026', '10']);
$s = Enf::sorgu(['tutar' => '10.000', 'bas_ay' => '1', 'bas_yil' => '2020', 'bit_ay' => '10', 'bit_yil' => '2026', 'getiri' => '%'], ['tufe' => $enfT, 'yiufe' => $enfY]);
$eq('enflasyon: geçersiz getiri', [$s['hata'], $s['hataAlan']], ['Zam ya da getiri oranı -100 ile 10.000 arasında olmalıdır (%-100 hariç).', ['getiri']]);

// Hatalar
$eq('enflasyon: tutar 0', $err(fn () => $enfH(0.0, '2025-10', '2026-10')), 'Tutarı girin (0\'dan büyük, ondalık için virgül: 10.000,00).');
$eq('enflasyon: tutar NaN', $err(fn () => Enf::hesapla(NAN, '2025-10', '2026-10', 'tufe', null, $enfT)), 'Tutarı girin (0\'dan büyük, ondalık için virgül: 10.000,00).');
$eq('enflasyon: Yİ-ÜFE 2005 yok', $err(fn () => Enf::hesapla(1000.0, '2005-06', '2026-10', 'yiufe', null, $enfY)), 'Başlangıç ayının endeksi tabloda yok; yayımlanmış bir ay seçin.');
$eq('enflasyon: geçersiz ay', $err(fn () => Enf::hesapla(1000.0, Enf::ayKodu('2025', '13'), '2026-10', 'tufe', null, $enfT)), 'Başlangıç ayının endeksi tabloda yok; yayımlanmış bir ay seçin.');
$eq('enflasyon: getiri −100', $err(fn () => $enfH(1000.0, '2025-10', '2026-10', -100.0)), 'Zam ya da getiri oranı -100 ile 10.000 arasında olmalıdır (%-100 hariç).');
// Bozuk TÜFE ayarı → kod varsayılanı
$eq('enflasyon: bozuk ayar', count(Enf::tufe('bozuk')), count($enfT));
// JS kapalı elle POST: ay/yıl eksikse varsayılan aya dönülmez, JS ile aynı hata (denetim A m1)
$s = Enf::sorgu(['tutar' => '1.000', 'bit_ay' => '10', 'bit_yil' => '2026'], ['tufe' => $enfT, 'yiufe' => $enfY]);
$eq('enflasyon: eksik başlangıç ayı', [$s['hata'], $s['hataAlan'], $s['in']['bas_yil']], ['Başlangıç ayının endeksi tabloda yok; yayımlanmış bir ay seçin.', ['bas_ay'], '2025']);
$s = Enf::sorgu(['tutar' => '1.000', 'bas_ay' => '10', 'bas_yil' => '2025', 'bit_ay' => '10'], ['tufe' => $enfT, 'yiufe' => $enfY]);
$eq('enflasyon: eksik bitiş yılı', $s['hataAlan'], ['bit_ay']);
