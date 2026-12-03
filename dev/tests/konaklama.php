<?php
declare(strict_types=1);

/**
 * Konaklama Vergisi Hesaplama (app/tools/konaklama): mevzuat dosyasındaki çözülmüş örnekler (docs/arastirma/yeni-araclar/konaklama-vergisi-hesaplama.md §4),
 * kenar durumlar ve hatalar. dev/test-araclar.php yükler.
 */

use App\Tools\Konaklama\Calculator as Kn;

$eq('konaklama tarihçesi (varsayılan)', Kn::tarihce(), [['2023-01-01', 2.0], ['2026-05-01', 1.0], ['2028-01-01', 2.0]]);
$eq('konaklama bozuk tarihçe → varsayılan', [Kn::tarihce('x'), Kn::tarihce('[["2026-1-1",1]]'), Kn::tarihce('[]')], array_fill(0, 3, Kn::VARSAYILAN_TARIHCE));
$knS = static fn (array $q): array => Kn::sorgu($q + ['kip' => 'tek', 'kdv' => '10'], '2026-12-02');
$knR = static fn (array $q): ?array => $knS($q)['sonuc'];

$r = $knR(['tarih' => '2026-04-15', 'tutar' => '5.000']);
$near('kn örnek 1 (%2)', [$r['oran'], $r['konaklama_vergisi'], $r['kdv'], $r['toplam']], [2, 100, 500, 5600]);
$r = $knR(['tarih' => '2026-12-01', 'tutar' => '5.000']);
$near('kn örnek 2 (%1)', [$r['oran'], $r['konaklama_vergisi'], $r['kdv'], $r['toplam']], [1, 50, 500, 5550]);
$r = $knR(['tarih' => '2027-03-15', 'tutar' => '20.000']);
$near('kn örnek 3 (2027 %1)', [$r['konaklama_vergisi'], $r['kdv'], $r['toplam']], [200, 2000, 22200]);
$r = $knR(['tarih' => '2026-12-01', 'tutar' => '11.100', 'tur' => 'dahil']);
$near('kn örnek 4 ters', [$r['matrah'], $r['kdv'], $r['konaklama_vergisi'], $r['toplam'], $r['kurus_farki']], [10000, 1000, 100, 11100, 0]);
$r = $knR(['tarih' => '2025-07-01', 'tutar' => '200.000']);
$near('kn örnek 5 GVK GT 330', [$r['konaklama_vergisi'], $r['kdv'], $r['toplam']], [4000, 20000, 224000]);
$r = $knR(['tarih' => '2026-12-01', 'tutar' => '8.000', 'muaf' => '1']);
$near('kn örnek 6 öğrenci yurdu', [$r['oran'], $r['konaklama_vergisi'], $r['toplam']], [0, 0, 8800]);
$s = $knS(['kip' => 'gece', 'giris' => '2026-04-30', 'cikis' => '2026-05-02', 'tutar' => '3.000']);
$near('kn örnek 7 gece gece', [$s['sonuc']['gece_sayisi'], $s['sonuc']['matrah'], $s['sonuc']['konaklama_vergisi'], $s['sonuc']['kdv'], $s['sonuc']['toplam']], [2, 6000, 90, 600, 6690]);
$eq('kn örnek 7 döküm notu', str_starts_with($s['notlar'][0] ?? '', 'Gece gece döküm: 1 gece %2, 1 gece %1.'), true);
// Kenar: geçiş günü (01.05.2026 %1, 30.04.2026 %2), 31.12.2027 %1, 01.01.2028 %2 + not
$near('kn 30.04.2026 / 01.05.2026', [$knR(['tarih' => '2026-04-30', 'tutar' => '100'])['oran'], $knR(['tarih' => '2026-05-01', 'tutar' => '100'])['oran']], [2, 1]);
$near('kn 31.12.2027 / 01.01.2028', [$knR(['tarih' => '2027-12-31', 'tutar' => '100'])['oran'], $knR(['tarih' => '2028-01-01', 'tutar' => '100'])['oran']], [1, 2]);
$eq('kn 2028 notu', count($knS(['tarih' => '2028-01-01', 'tutar' => '100'])['notlar']), 1);
$near('kn ilk gün 01.01.2023', $knR(['tarih' => '2023-01-01', 'tutar' => '100'])['konaklama_vergisi'], 2);
// Ters hesap: KDV ve KV düzeltilmiş matrahtan (KDVK md. 28); toplam girilen tutardan en çok 1 kuruş sapar ve bu toplam_farki'de
$bozuk = 0;
for ($i = 1; $i <= 2000; $i++) {
    $t = $i * 7.31;
    $k = [0, 1, 10, 20][$i % 4];
    $r = $knR(['tarih' => '2026-12-01', 'tutar' => (string) $t, 'tur' => 'dahil', 'kdv' => (string) $k]);
    $bozuk += abs($r['toplam'] - round($t, 2)) > 0.0100001 || abs($r['kdv'] - round($r['matrah'] * $k / 100 + 1e-9, 2)) > 1e-9
        || abs($r['konaklama_vergisi'] - round($r['matrah'] / 100 + 1e-9, 2)) > 1e-9 || abs(round($t, 2) - $r['toplam'] - $r['toplam_farki']) > 1e-6 || $r['toplam_farki'] < -1e-9 && abs($r['toplam_farki']) > 0.0100001 ? 1 : 0;
}
$eq('kn ters: 2.000 tutarda vergi = matrah × oran, toplam farkı ≤ 1 kuruş', $bozuk, 0);
// Denetim M5 (C10, C10b)
$s = $knS(['tarih' => '2026-12-01', 'tutar' => '1.000,05', 'tur' => 'dahil']);
$near('kn denetim C10', [$s['sonuc']['matrah'], $s['sonuc']['konaklama_vergisi'], $s['sonuc']['kdv'], $s['sonuc']['toplam'], $s['sonuc']['toplam_farki']], [900.94, 9.01, 90.09, 1000.04, 0.01]);
$eq('kn denetim C10 notları', count($s['notlar']), 2);
$r = $knR(['tarih' => '2026-12-01', 'tutar' => '10.000,08', 'tur' => 'dahil', 'kdv' => '20']);
$near('kn denetim C10b', [$r['matrah'], $r['konaklama_vergisi'], $r['kdv'], $r['toplam']], [8264.52, 82.65, 1652.90, 10000.07]);
// Denetim m10: gönderilmiş boş tarih ve geçersiz kip hata verir
$eq('kn boş tarih gönderildi', [$knS(['tarih' => '', 'tutar' => '100'])['hata'], $knS(['kip' => 'gece', 'giris' => '2026-12-01', 'cikis' => '', 'tutar' => '100'])['hataAlan']], [Kn::HATA_TARIH, 'cikis']);
$eq('kn geçersiz kip', $knS(['kip' => 'x', 'tarih' => '2026-12-01', 'tutar' => '100'])['hata'], 'Hesap türünü seçin (tek tarih ya da gece gece).');
// Gece gece: 366 gece sınırı, %20 KDV
$near('kn 366 gece', $knR(['kip' => 'gece', 'giris' => '2027-01-01', 'cikis' => '2028-01-02', 'tutar' => '100'])['konaklama_vergisi'], 366 + 1);
// Hatalar
$eq('kn hata: 2023 öncesi', [$knS(['tarih' => '2022-12-31', 'tutar' => '100'])['hata'], $knS(['tarih' => '2022-12-31', 'tutar' => '100'])['hataAlan']], [Kn::HATA_ONCE, 'tarih']);
$eq('kn hata: gece kipinde 2023 öncesi giriş', $knS(['kip' => 'gece', 'giris' => '2022-12-31', 'cikis' => '2023-01-02', 'tutar' => '100'])['hataAlan'], 'giris');
$eq('kn hata: çıkış = giriş', $knS(['kip' => 'gece', 'giris' => '2026-12-01', 'cikis' => '2026-12-01', 'tutar' => '100'])['hata'], 'Çıkış tarihi giriş tarihinden sonra olmalı.');
$eq('kn hata: 367 gece', $knS(['kip' => 'gece', 'giris' => '2027-01-01', 'cikis' => '2028-01-03', 'tutar' => '100'])['hataAlan'], 'cikis');
$eq('kn hata: tutar 0', $knS(['tarih' => '2026-12-01', 'tutar' => '0'])['hata'], 'Tutarı girin; 0\'dan büyük olmalı.');
$eq('kn hata: tutar metin', $knS(['tarih' => '2026-12-01', 'tutar' => 'abc'])['hataAlan'], 'tutar');
$eq('kn hata: KDV 18', $knS(['tarih' => '2026-12-01', 'tutar' => '100', 'kdv' => '18'])['hata'], 'KDV oranını listeden seçin.');
$eq('kn hata: geçersiz tarih', [$knS(['tarih' => '2026-02-30', 'tutar' => '100'])['hata'], $knS(['tarih' => '2026-02-30', 'tutar' => '100'])['hataAlan']], [Kn::HATA_TARIH, 'tarih']);
$eq('kn girdisiz açılış', [$knS([])['sonuc'], $knS([])['hata'], $knS([])['in']['tarih'], $knS([])['in']['cikis']], [null, null, '2026-12-02', '2026-12-03']);
// Koddaki yedek hesap doğrudan, farklı tarihçeyle
$near('kn kod() tarihçe parametresi', Kn::kod(['kip' => 'tek', 'tur' => 'haric', 'tarih' => '2026-06-01', 'giris' => '2026-06-01', 'cikis' => '2026-06-01', 'tutar' => 1000.0, 'kdv_orani' => 10.0, 'muaf' => 'hayir'],
    [['2023-01-01', 2.0], ['2026-05-01', 1.5]])['konaklama_vergisi'], 15);
