<?php
declare(strict_types=1);

/**
 * Finansal Oran Analizi (app/tools/finansaloran): mevzuat dosyasındaki çözülmüş örnekler (docs/arastirma/yeni-araclar/finansal-oran-analizi.md §4:
 * Ö1–Ö4 KİK, Ö7–Ö9 tecil, Ö10 genel oranlar), kenar durumlar ve hatalar. dev/test-araclar.php yükler.
 */

use App\Tools\Finansaloran\Calculator as Fo;

$foS = static fn (array $q): array => Fo::sorgu($q);
$foK = static fn (array $q): array => Fo::hesapla(Fo::girdi($q + ['kip' => 'kik', 'ihale_tarihi' => '2027-06-10']));
$foP = Fo::params();
$eq('fo parametreler (2026)', [$foP['fo_kik_cari_oran_min'], $foP['fo_kik_ozkaynak_oran_min'], $foP['fo_kik_kvbb_ozkaynak_max'], $foP['fo_tecil_sgk_red_alt'],
    $foP['fo_tecil_sgk_orta_ay'], $foP['fo_tecil_sgk_dusuk_ay'], count($foP['fo_kik_hizmet_carpan'])], [0.75, 0.15, 0.5, 1.01, 36.0, 72.0, 4]);

// Ö1: yapım, tek yıl, YYİ düzeltmeli → yeterli
$r = $foK(['k1_dv' => '10.000.000', 'k1_yyi_maliyet' => '2.000.000', 'k1_kvyk' => '9.000.000', 'k1_yyi_hakedis' => '1.500.000', 'k1_ta' => '20.000.000',
    'k1_ok' => '4.000.000', 'k1_kvbb' => '1.800.000'])['kik'];
$near('fo Ö1 oranlar', [$r['cari_oran'], $r['ozkaynak_orani'], $r['kvbb_orani']], [1.0667, 0.2222, 0.45], 0.0001);
$eq('fo Ö1 yeterli', [$r['cari_saglar'], $r['ozkaynak_saglar'], $r['kvbb_saglar'], $r['yeterli'], $r['bilanco_yili']], [true, true, true, true, 2026.0]);
// Ö2: mal, iki yıl parasal ortalama (oranların ortalaması değil): cari 0,8462
$q2 = ['is_turu' => 'mal', 'ihale_tarihi' => '2027-09-15', 'k1_dv' => '5.000.000', 'k1_kvyk' => '7.000.000', 'k1_ta' => '12.000.000', 'k1_ok' => '2.400.000', 'k1_kvbb' => '1.000.000'];
$r = $foK($q2)['kik'];
$eq('fo Ö2 tek yılda yetersiz', [$r['cari_saglar'], $r['yeterli']], [false, false]);
$r = $foK($q2 + ['k2_dv' => '6.000.000', 'k2_kvyk' => '6.000.000', 'k2_ta' => '11.000.000', 'k2_ok' => '2.200.000', 'k2_kvbb' => '900.000'])['kik'];
$near('fo Ö2 ortalama', [$r['yil_sayisi'], $r['cari_oran'], $r['ozkaynak_orani'], $r['kvbb_orani']], [2, 0.8462, 0.20, 0.4130], 0.0001);
$eq('fo Ö2 yeterli', $r['yeterli'], true);
// Ö3: sınırlar
$r = $foK(['k1_dv' => '2.000.000', 'k1_kvyk' => '1.000.000', 'k1_ta' => '5.000.000', 'k1_ok' => '2.000.000', 'k1_kvbb' => '1.000.000'])['kik'];
$eq('fo Ö3a KVBB/ÖK = 0,50 sağlamaz', [$r['kvbb_orani'], $r['kvbb_saglar']], [0.5, false]);
$r = $foK(['k1_dv' => '7.499', 'k1_kvyk' => '10.000', 'k1_ta' => '50.000', 'k1_ok' => '20.000'])['kik'];
$eq('fo Ö3b cari 0,7499 sağlamaz', $r['cari_saglar'], false);
$bilYil = static fn (string $t, string $is = 'yapim'): float => $foK(['ihale_tarihi' => $t, 'is_turu' => $is, 'k1_dv' => '1', 'k1_kvyk' => '1', 'k1_ta' => '1', 'k1_ok' => '1'])['kik']['bilanco_yili'];
$eq('fo Ö3c/d/e bilanço yılı', [$bilYil('2027-03-20'), $bilYil('2027-03-20', 'hizmet'), $bilYil('2027-05-05'), $bilYil('2027-04-30')], [2025.0, 2025.0, 2026.0, 2025.0]);
$r = $foK(['k1_dv' => '10', 'k1_kvyk' => '10', 'k1_ta' => '10', 'k1_ok' => '-500.000'])['kik'];
$eq('fo Ö3f negatif özkaynak', [$r['ozkaynak_saglar'], $r['kvbb_orani'], $r['yeterli']], [false, null, false]);
// Düzeltilmiş KVYK ≤ 0: cari oran tanımsız, kriter sağlanmış sayılır
$r = $foK(['k1_dv' => '100', 'k1_kvyk' => '50', 'k1_yyi_hakedis' => '50', 'k1_ta' => '200', 'k1_ok' => '100'])['kik'];
$eq('fo düzeltilmiş KVYK 0', [$r['cari_oran'], $r['cari_saglar']], [null, true]);
// Ö4: iş hacmi, yapım, açık ihale
$isq = ['k1_dv' => '1', 'k1_kvyk' => '1', 'k1_ta' => '1', 'k1_ok' => '1', 'teklif' => '40.000.000', 'toplam_ciro' => '9.000.000'];
$r = $foK($isq + ['is_ciro' => '6.500.000'])['is_hacmi'];
$eq('fo Ö4 iş hacmi', [$r['asgari_toplam'], $r['asgari_is'], $r['toplam_saglar'], $r['is_saglar'], $r['is_hacmi_yeterli']], [10000000.0, 6000000.0, false, true, true]);
$r = $foK($isq + ['is_ciro' => '3.500.000', 'yalniz_b' => '1'])['is_hacmi'];
$eq('fo Ö4 yalnız (b) belgesi', [$r['yalniz_b_uygula'], $r['b_toplam_asgari'], $r['is_hacmi_yeterli']], [true, 16000000.0, false]);
$r = $foK(['is_turu' => 'hizmet', 'yaygin_yil' => '3', 'teklif' => '1.000.000', 'toplam_ciro' => '100.000'] + array_slice($isq, 0, 4))['is_hacmi'];
$eq('fo hizmet üç yıldan uzun: 2/5', [$r['carpan'], $r['asgari_toplam'], $r['asgari_is'], $r['is_hacmi_yeterli']], [0.4, 100000.0, 60000.0, true]);
$r = $foK(['usul' => 'belli', 'asgari_toplam_idare' => '500.000', 'asgari_is_idare' => '300.000', 'toplam_ciro' => '400.000', 'is_ciro' => '300.000'] + array_slice($isq, 0, 4))['is_hacmi'];
$eq('fo belli istekliler', [$r['is_hacmi_var'], $r['toplam_saglar'], $r['is_saglar'], $r['is_hacmi_yeterli']], [true, false, true, true]);
// Ö7: tecil bilanço 0,75 → SGK 36, GİB 18
$r = $foS(['kip' => 'tecil', 'dv' => '3.000.000', 'stok' => '1.200.000', 'kvyk' => '2.400.000'])['sonuc']['tecil'];
$eq('fo Ö7 tecil', [$r['likidite'], $r['likidite_kesik'], $r['sgk_ay'], $r['gib_ay']], [0.75, 0.75, 36.0, 18.0]);
// Ö8: işletme 500.000 / 1.050.000 → 0,47 → SGK 72, GİB 36
$r = $foS(['kip' => 'tecil', 'defter' => 'isletme', 'hazir' => '200.000', 'alacak' => '300.000', 'kvyk' => '1.050.000'])['sonuc']['tecil'];
$eq('fo Ö8 tecil işletme', [$r['likidite_kesik'], $r['sgk_ay'], $r['gib_ay']], [0.47, 72.0, 36.0]);
// Ö9: kesme sınırları
$t = static fn (string $dv, string $kv): array => $foS(['kip' => 'tecil', 'dv' => $dv, 'kvyk' => $kv])['sonuc']['tecil'];
$eq('fo Ö9a 1,0095', [$t('10.095', '10.000')['likidite_kesik'], $t('10.095', '10.000')['sgk_ay'], $t('10.095', '10.000')['gib_ret']], [1.0, 36.0, true]);
$eq('fo Ö9b 0,5099', [$t('5.099', '10.000')['likidite_kesik'], $t('5.099', '10.000')['sgk_ay']], [0.5, 72.0]);
$eq('fo Ö9c 1,01 ret', [$t('101', '100')['sgk_ret'], $t('101', '100')['sgk_ay']], [true, 0.0]);
$eq('fo kesme 0,29 (kayan nokta)', $t('0,29', '1')['likidite_kesik'], 0.29);
// GİB eşikleri kullanıcı girdisi
$r = $foS(['kip' => 'tecil', 'dv' => '3.000.000', 'stok' => '1.200.000', 'kvyk' => '2.400.000', 'gib_orta_ay' => '36', 'gib_dusuk_ay' => '72'])['sonuc']['tecil'];
$eq('fo GİB eşikleri kullanıcıdan', $r['gib_ay'], 36.0);
// Ö10: genel oranlar
$g = ['kip' => 'genel', 'dv' => '2.550.000', 'stok' => '900.000', 'hazir' => '500.000', 'menkul' => '100.000', 'alacak' => '1.000.000', 'gaag' => '50.000',
    'ta' => '5.000.000', 'kvyk' => '1.500.000', 'uvyk' => '1.000.000', 'ok' => '2.500.000', 'satis' => '6.000.000', 'smm' => '4.200.000', 'faaliyet_gider' => '900.000',
    'amortisman' => '300.000', 'net_kar' => '525.000', 'stok_bas' => '700.000', 'alacak_bas' => '800.000', 'ok_bas' => '2.100.000'];
$r = $foS($g)['sonuc']['genel'];
$near('fo Ö10 oranlar', [$r['cari_oran'], $r['asit_test'], $r['asit_test_gaag'], $r['nakit_orani'], $r['borc_ozkaynak'], $r['kaldirac'], $r['ozkaynak_aktif']],
    [1.70, 1.10, 1.07, 0.40, 1.00, 50, 50]);
$near('fo Ö10 devir', [$r['stok_devir_hizi'], $r['stok_devir_suresi'], $r['alacak_devir_hizi'], $r['alacak_tahsil_suresi']], [5.25, 69.52, 6.67, 54.75]);
$near('fo Ö10 kârlılık', [$r['brut_kar_marji'], $r['favok'], $r['favok_marji'], $r['net_kar_marji'], $r['roe'], $r['roa']], [30, 1200000, 20, 8.75, 22.83, 10.5]);
$r = $foS(array_diff_key($g, ['ok_bas' => 1]))['sonuc']['genel'];
$near('fo Ö10 dönem sonu ÖK ile ROE', $r['roe'], 21.0);
$r = $foS(['kip' => 'genel', 'dv' => '100', 'kvyk' => '50', 'gun' => '360', 'stok' => '10', 'smm' => '100'])['sonuc']['genel'];
$eq('fo 360 gün, satış yok', [$r['stok_devir_suresi'], $r['brut_kar_marji'], $r['roa']], [36.0, null, null]);
// Hatalar
$eq('fo hata: mal alımında üç yıl', $foS(['kip' => 'kik', 'is_turu' => 'mal'] + array_fill_keys(['k1_dv', 'k1_kvyk', 'k1_ta', 'k1_ok', 'k3_dv'], '1'))['hata'],
    'Mal ve hizmet alımında en çok iki, yapım işlerinde en çok üç yılın tutarları girilir.');
$s = $foS(['kip' => 'kik', 'k1_dv' => '100', 'k1_kvyk' => '100', 'k1_ta' => '100', 'k1_ok' => '', 'k1_kvbb' => '1']);
$eq('fo hata: özkaynak boş', [$s['hata'], $s['hataAlan']], ['Her yıl için özkaynak tutarını girin (negatifse eksi işaretiyle).', 'k1_ok']);
$eq('fo hata: 2. yıl eksik', $foS(['kip' => 'kik', 'k1_dv' => '100', 'k1_kvyk' => '100', 'k1_ta' => '100', 'k1_ok' => '5', 'k2_dv' => '100'])['hataAlan'], 'k1_kvyk');
$eq('fo hata: YYİ büyük', $foS(['kip' => 'kik', 'k1_dv' => '100', 'k1_yyi_maliyet' => '200', 'k1_kvyk' => '10', 'k1_ta' => '1000', 'k1_ok' => '5'])['hataAlan'], 'k1_yyi_maliyet');
$eq('fo hata: tecil stok > DV', $foS(['kip' => 'tecil', 'dv' => '100', 'stok' => '200', 'kvyk' => '50'])['hataAlan'], 'stok');
$eq('fo hata: tecil KV borç boş', $foS(['kip' => 'tecil', 'dv' => '100', 'kvyk' => ''])['hata'], 'Kısa vadeli borçları girin; kısa vadeli borç olmadan likidite oranı hesaplanamaz.');
$eq('fo hata: GİB eşiği ters', $foS(['kip' => 'tecil', 'dv' => '100', 'kvyk' => '50', 'gib_dusuk_ust' => '2'])['hataAlan'], 'gib_red_ust');
$eq('fo hata: genel negatif SMM', $foS(['kip' => 'genel', 'dv' => '100', 'kvyk' => '50', 'smm' => '-1'])['hataAlan'], 'stok');
$eq('fo hata: genel dönem başı negatif', $foS(['kip' => 'genel', 'dv' => '100', 'kvyk' => '50', 'stok_bas' => '-1'])['hataAlan'], 'stok_bas');
$eq('fo girdisiz açılış', [$foS([])['sonuc'], $foS([])['hata']], [null, null]);
$eq('fo bilanço yılı metni', Fo::yilMetni(Fo::girdi(['ihale_tarihi' => '2027-03-20']), ['bilanco_yili' => 2025.0]),
    'İhale tarihi 20.03.2027: 2025 yılı bilançosu sunulur. Kriterler sağlanamazsa 2025 ile 2024 ve 2023 yıllarının tutar ortalaması kullanılabilir.');

// Denetim A (elle1/sonuc.md §5) vakaları
$r = Fo::hesapla(Fo::girdi(['kip' => 'kik', 'ihale_tarihi' => '2026-06-10', 'k1_dv' => '1.000.000', 'k1_yyi_maliyet' => '200.000', 'k1_kvyk' => '1.200.000',
    'k1_yyi_hakedis' => '150.000', 'k1_ta' => '3.000.000', 'k1_ok' => '500.000', 'k1_kvbb' => '240.000', 'teklif' => '4.000.000', 'toplam_ciro' => '900.000', 'is_ciro' => '650.000']));
$near('fo denetim yapım 1 yıl', [$r['kik']['cari_oran'], $r['kik']['ozkaynak_orani'], $r['kik']['kvbb_orani']], [0.7619, 0.1786, 0.48], 0.0001);
$eq('fo denetim yapım 1 yıl sonuç', [$r['kik']['yeterli'], $r['kik']['bilanco_yili'], $r['is_hacmi']['asgari_toplam'], $r['is_hacmi']['asgari_is'], $r['is_hacmi']['is_hacmi_yeterli']],
    [true, 2025.0, 1000000.0, 600000.0, true]);
$yb = ['kip' => 'kik', 'k1_dv' => '1', 'k1_kvyk' => '1', 'k1_ta' => '1', 'k1_ok' => '1', 'teklif' => '10.000.000', 'is_ciro' => '750.000', 'yalniz_b' => '1'];
$eq('fo denetim yalnız (b): %40 sınırı', [Fo::hesapla(Fo::girdi($yb + ['toplam_ciro' => '4.000.000']))['is_hacmi']['is_hacmi_yeterli'],
    Fo::hesapla(Fo::girdi($yb + ['toplam_ciro' => '3.990.000']))['is_hacmi']['is_hacmi_yeterli']], [true, false]);
$r = Fo::hesapla(Fo::girdi(['kip' => 'kik', 'is_turu' => 'hizmet', 'yaygin_yil' => '2', 'k1_dv' => '1', 'k1_kvyk' => '1', 'k1_ta' => '1', 'k1_ok' => '1', 'teklif' => '10.000.000', 'toplam_ciro' => '1.500.000']))['is_hacmi'];
$eq('fo denetim hizmet 3/5', [$r['carpan'], $r['asgari_toplam'], $r['asgari_is'], $r['is_hacmi_yeterli']], [0.6, 1500000.0, 900000.0, true]);
$eq('fo denetim tecil 0,505', [$t('5.050', '10.000')['sgk_ay'], $t('5.050', '10.000')['gib_ay']], [72.0, 18.0]);
// M3: iş hacmi Yİ-ÜFE güncellemesi (YİİUY 37, MAİUY 35, HAİUY 37) — endeksler yiufe_tablosu'ndan
$yi = App\Core\Yiufe::all();
$m3 = ['kip' => 'kik', 'ihale_tarihi' => '2026-12-15', 'ilan_tarihi' => '2026-11-20', 'k1_dv' => '1', 'k1_kvyk' => '1', 'k1_ta' => '1', 'k1_ok' => '1', 'teklif' => '40.000.000'];
$r = Fo::hesapla(Fo::girdi($m3 + ['toplam_ciro' => '8.000.000', 'ciro_yili' => '2025']))['is_hacmi'];
$k = $yi['2026-10'] / $yi['2025-06'];
$eq('fo M3 toplam ciro katsayısı (2026-10 / 2025-06)', [$r['toplam_katsayi'], $r['guncel_toplam_ciro'], $r['toplam_saglar'], $r['is_hacmi_yeterli']],
    [$k, App\Core\Num::round2(8000000 * $k), true, true]);
$eq('fo M3 güncellemesiz aynı ciro yetersiz', Fo::hesapla(Fo::girdi($m3 + ['toplam_ciro' => '8.000.000']))['is_hacmi']['is_hacmi_yeterli'], false);
$r = Fo::hesapla(Fo::girdi($m3 + ['is_ciro' => '5.000.000', 'fatura_tarihi' => '2025-12-05']))['is_hacmi'];
$eq('fo M3 işle ilgili ciro fatura ayına göre (2026-10 / 2025-11)', [$r['is_katsayi'], $r['guncel_is_ciro'], $r['is_saglar']],
    [$yi['2026-10'] / $yi['2025-11'], App\Core\Num::round2(5000000 * ($yi['2026-10'] / $yi['2025-11'])), true]);
$s = Fo::sorgu(['ilan_tarihi' => '2026-12-20', 'toplam_ciro' => '8.000.000', 'ciro_yili' => '2025'] + $m3);
$eq('fo M3 endeks yok (2026-11 tabloda değil)', [$s['hataAlan'], str_starts_with((string) $s['hata'], 'Toplam ciro güncellemesi')], ['ciro_yili', true]);
$eq('fo M3 geçersiz yıl', Fo::sorgu($m3 + ['ciro_yili' => '25'])['hataAlan'], 'ciro_yili');
// m2: 09.05.2026 öncesi ilan uyarısı
$g2 = Fo::girdi(['ihale_tarihi' => '2026-03-10']);
$eq('fo m2 eski ilan uyarısı', str_contains(Fo::yilMetni($g2, ['bilanco_yili' => 2024.0]), 'geçici md. 35'), true);
