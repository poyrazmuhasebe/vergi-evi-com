<?php
declare(strict_types=1);

/** Memur maaş zammı testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err kullanılır). */

use App\Tools\Memurzam\Calculator as Mz;

$mzT = Mz::topluSozlesme(Mz::TOPLU_SOZLESME);
$eq('memurzam takvim', $mzT, ['2026-01' => 11.0, '2026-07' => 7.0, '2027-01' => 5.0, '2027-07' => 4.0]);
$eq('memurzam dönemler', Mz::donemler($mzT), ['2026-07', '2027-01', '2027-07']);
$eq('memurzam önceki/yarı yıl', [Mz::oncekiDonem('2027-01'), Mz::oncekiDonem('2027-07'), Mz::yariYil('2027-01'), Mz::yariYil('2027-07')], ['2026-07', '2027-01', '2026_2', '2027_1']);
// İçerik örneği: Temmuz 2026, 60.000 TL, enflasyon %17,76 → fark %6,09, toplam %13,52, 68.109,78 TL
$r = Mz::hesapla(60000, '2026-07', 17.76, $mzT);
$eq('memurzam içerik örneği', [$r['onceki'], $r['yeniOran'], $r['fark'], $r['toplamArtis'], $r['yeniMaas'], $r['artisTutari']], [11.0, 7.0, 6.09, 13.52, 68109.78, 8109.78]);
// Katsayı tutarlılığı: 1,387871 × (1,0609 × 1,07) ≈ 1,575512 (kuruş değil oran düzeyinde)
$near('memurzam katsayı uyumu', 1.387871 * 1.0609 * 1.07, 1.575512, 0.0001);
// Enflasyon farkı 0: Ocak 2027, enflasyon %7 (eşit) ve %3 (altında) → yalnızca %5
$eq('memurzam fark sıfır (eşit)', [Mz::hesapla(60000, '2027-01', 7, $mzT)['fark'], Mz::hesapla(60000, '2027-01', 7, $mzT)['yeniMaas']], [0.0, 63000.0]);
$eq('memurzam fark sıfır (altında)', Mz::hesapla(60000, '2027-01', 3, $mzT)['yeniMaas'], 63000.0);
// Negatif enflasyon maaşı düşürmez
$eq('memurzam negatif enflasyon', Mz::hesapla(60000, '2027-07', -2, $mzT)['yeniMaas'], 62400.0);
// Temmuz 2027: Ocak–Haziran 2027 enflasyonu %5 ile oranlanır; %5 → fark 0, %4 artış
$eq('memurzam temmuz 2027', Mz::hesapla(50000, '2027-07', 5, $mzT)['yeniMaas'], 52000.0);
// Hatalar
$eq('memurzam sıfır maaş', $err(fn () => Mz::hesapla(0, '2027-01', 10, $mzT)), 'Mevcut maaşı girin (0\'dan büyük olmalı).');
$eq('memurzam bilinmeyen dönem', $err(fn () => Mz::hesapla(60000, '2026-01', 10, $mzT)), 'Zam dönemi toplu sözleşme takviminde yok; listeden bir dönem seçin.');
$eq('memurzam enflasyon aralığı', $err(fn () => Mz::hesapla(60000, '2027-01', 250, $mzT)), '6 aylık enflasyon oranı -50 ile 200 arasında bir yüzde olmalıdır (ör. 12,5).');
// Bozuk JSON parametresi varsayılan takvime döner
$eq('memurzam bozuk JSON', Mz::topluSozlesme('bozuk'), $mzT);
