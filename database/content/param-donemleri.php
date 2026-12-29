<?php
declare(strict_types=1);

/*
 * Başlangıçtaki dönemli parametre değerleri (param_values). Satır: [skey, valid_from, svalue, status, note].
 *  - Taze kurulum: dev/setup.php bu dosyadan seed.sql / database.sql'e INSERT üretir.
 *  - Mevcut kurulum: migration 0015 (yalnız kaydı olmayan anahtar + tarih çiftleri eklenir).
 * Temel yıldan önceki yılların kayıtları (ör. 2025) Tax::getAt kuralı gereği yalnız o yılların tarihleri için kullanılır;
 * temel yıl (Site Ayarları → parametre_yili) değerleri için koruyucu kayıt gerekmez.
 *
 * 2025 gelir yılı: ücret ve ücret dışı gelir vergisi tarifeleri (329 Seri No. GVGT), konut kira geliri istisnası 47.000 TL,
 * stopajsız kira beyan sınırı 18.000 TL (GİB Kira Geliri Rehberi, Şubat 2026). Kira geliri aracı 2025'i bu kayıtlarla hesaplar.
 *
 * Kıdem tazminatı tavanı 2024 ve 2025 (ÇSGB "Kıdem Tazminatı Tavan Miktarları 1980–2026" tablosu, kontrol 24.11.2026; mevcut kurulumlara
 * migration 0025): 2024 Ocak–Haziran 35.058,58, Temmuz–Aralık 41.828,42; 2025 Ocak–Haziran 46.655,43, Temmuz–Aralık 53.919,68 TL.
 * Tax::severanceCeiling çıkış / değerleme tarihindeki değeri bu kayıtlardan okur (kidem_tavani_2_baslangic o yılın 1 Temmuz'u).
 *
 * 27.11.2026 oran değişiklikleri (Resmî Gazete 27.11.2026, sayı 33443; mevcut kurulumlara migration 0049):
 *  - gecikme_zammi_aylik 3,7 → 3,2 (12028 sayılı Cumhurbaşkanı Kararı, 6183 md. 51). Gün gün hesap ayrıca
 *    gecikmezammi_oran_tarihcesi'nden yapılır (["2026-11-27", 3.2] satırı).
 *  - vergi_tecil_faizi 39 → 29 (Tahsilat Genel Tebliği Seri: C Sıra No: 10, 6183 md. 48; yayım tarihinde yürürlükte).
 *  - sgk_tecil_faizi 39 → 29 (aynı Tebliğ; 5510 md. 88 gereği SGK alacaklarında 6183 uygulanır, md. 48 istisna değildir — mevcut
 *    kurulumlara migration 0062; 0049'daki "SGK oranı değişmez" varsayımı yanlıştı).
 * Her yürürlük tarihinin bir parametre_yili (dönem) satırı vardır: Parametre dönemleri ekranı dönemi bu satırla tanır (migration 0062).
 *
 * 2027-01-01 dönemi TASLAK açılır (mevcut kurulumlara migration 0110). Taslak sitede kullanılmaz; yönetici yeni yılın açıklanan
 * değerlerini bu döneme girip hepsini birlikte yayına alır (güncelleme: migration 0156). Şimdiden belli olan değerler:
 *  - asgari_ucret_brut 42.966,00: Asgari Ücret Tespit Komisyonu Kararı 2026/1 (RG 25.12.2026, sayı 33471; günlük 1.432,20 TL). Dönem, gelir
 *    vergisi tarifesi girilmeden yayına alınmaz: 2027 asgari ücreti 2026 vergi dilimleriyle karışır. Göç: 0159. SGK tabanı ve tavanı (9 kat) bundan türer.
 *  - noter_ucret_tarifesi: 2027 Yılı Noterlik Ücret Tarifesi (RG 23.12.2026, sayı 33469). Noter harçları Harçlar Kanunu Genel
 *    Tebliği'yle belli olur; ikisi birlikte yayına alınır. Taşınmaz satışının alt ve üst sınırı tarifede tutar olarak yazmaz (1512 md. 61/A);
 *    satırda 2026 tarifesinin 500 ve 4.000 TL'si durur, araç bunu sayfada belirtir. Resmî 2027 tutarı bulununca değiştirilir (not: göç 0160).
 *  - defter_onaylama_ucreti: aynı tarifenin 9. maddesi (migration 0158). Defter tasdik harcı (defter_tasdik_harci) harçlar tebliğiyle
 *    belli olur; satırı yoktur, tebliğ çıkınca döneme girilir ve hepsi birlikte yayına alınır.
 *  - İmalattaki Hazine teşviki 2027'de de 5 puandır (5510 geçici md. 108; 12145 sayılı Cumhurbaşkanı Kararı, RG 24.12.2026, sayı
 *    33470), bu yüzden dönemde sgk_tesvik_imalat satırı yoktur.
 *  - emlak_sinir_kat 3 → 0: 1319 sayılı Kanun geçici md. 23'teki "iki kat fazlası" sınırı yalnız 2026 vergi değerleri içindir;
 *    2027–2029'da değer md. 29'a göre önceki yıl değerinin yeniden değerleme oranı kadar artırılmasıyla bulunur (0 → sınır yok).
 */
return [
    ['parametre_yili', '2025-01-01', '2025', 'yayinda', '2025 gelir yılı (geçmiş dönem; kira geliri aracı). 329 Seri No. GVGT. Migration 0015'],
    ['gv_tarife_ucret', '2025-01-01', '[[158000,15],[330000,20],[1200000,27],[4300000,35],[null,40]]', 'yayinda', ''],
    ['gv_tarife_diger', '2025-01-01', '[[158000,15],[330000,20],[800000,27],[4300000,35],[null,40]]', 'yayinda', ''],
    ['kirageliri_konut_istisna', '2025-01-01', '47000', 'yayinda', ''],
    ['kirageliri_stopajsiz_sinir', '2025-01-01', '18000', 'yayinda', ''],
    ['parametre_yili', '2024-01-01', '2024', 'yayinda', 'Dönem satırı (0062)'],
    ['kidem_tavani_1', '2024-01-01', '35058.58', 'yayinda', 'Kıdem tavanı 01.01–30.06.2024 (ÇSGB tablosu)'],
    ['kidem_tavani_2', '2024-01-01', '41828.42', 'yayinda', 'Kıdem tavanı 01.07–31.12.2024 (ÇSGB tablosu)'],
    ['kidem_tavani_2_baslangic', '2024-01-01', '2024-07-01', 'yayinda', ''],
    ['kidem_tavani_1', '2025-01-01', '46655.43', 'yayinda', 'Kıdem tavanı 01.01–30.06.2025 (ÇSGB tablosu)'],
    ['kidem_tavani_2', '2025-01-01', '53919.68', 'yayinda', 'Kıdem tavanı 01.07–31.12.2025 (ÇSGB tablosu)'],
    ['kidem_tavani_2_baslangic', '2025-01-01', '2025-07-01', 'yayinda', ''],
    ['parametre_yili', '2026-11-27', '2026', 'yayinda', '27.11.2026 oranları (RG 33443)'],
    ['gecikme_zammi_aylik', '2026-11-27', '3.2', 'yayinda', '12028 sayılı Cumhurbaşkanı Kararı (RG 27.11.2026, sayı 33443), 6183 md. 51'],
    ['vergi_tecil_faizi', '2026-11-27', '29', 'yayinda', 'Tahsilat Genel Tebliği Seri: C Sıra No: 10 (RG 27.11.2026, sayı 33443), 6183 md. 48'],
    ['sgk_tecil_faizi', '2026-11-27', '29', 'yayinda', 'Tahsilat Genel Tebliği Seri: C Sıra No: 10 (RG 27.11.2026, sayı 33443), 6183 md. 48; 5510 md. 88'],
    ['parametre_yili', '2027-01-01', '2027', 'taslak', '2027 dönemi. En geç 01.01.2027\'de, gelir vergisi tarifesi de girilerek birlikte yayına alın. Emlak: 1319 geç. md. 23 sınırı 2027\'de yok.'],
    ['asgari_ucret_brut', '2027-01-01', '42966.00', 'taslak', 'Asgari Ücret Tespit Komisyonu Kararı 2026/1 (RG 25.12.2026, sayı 33471): günlük 1.432,20 TL × 30. Gelir vergisi tarifesiyle birlikte yayına alın'],
    ['noter_ucret_tarifesi', '2027-01-01', '{"oran":30,"asgari":77.64,"yazi":106.50,"tescil":33.28,"tasinmaz_binde":1,"tasinmaz_min":500,"tasinmaz_max":4000}', 'taslak',
        '2027 Noterlik Ücret Tarifesi (RG 23.12.2026/33469). Noter harçlarıyla birlikte yayına alın. Taşınmaz alt/üst sınırı 2026 tutarıdır; 2027 tutarı ilan edilmedi (1512 md. 61/A, yeniden değerleme), resmî tutar çıkınca değiştirin'],
    ['defter_onaylama_ucreti', '2027-01-01', '{"ilk":33.28,"ek":12.47,"ara":12.47}', 'taslak',
        '2027 Noterlik Ücret Tarifesi md. 9 (RG 23.12.2026/33469). Defter tasdik harcı (defter_tasdik_harci) girilmeden yayına almayın'],
    ['emlak_sinir_kat', '2027-01-01', '0', 'taslak', '1319 geç. md. 23: iki kat fazlası sınırı yalnız 2026 değerleri için; 2027\'de md. 29 uygulanır'],
];
