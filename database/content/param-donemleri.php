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
 * değerlerini bu döneme girip hepsini birlikte yayına alır. Şimdiden kanunla belli olan iki değer:
 *  - sgk_tesvik_imalat 5 → 2: 5510 sayılı Kanun geçici md. 108 imalattaki 5 puanı 31.12.2026'ya kadar uygular; Cumhurbaşkanı
 *    31.12.2027'ye kadar uzatabilir. Uzatma kararı Resmî Gazete'de yayımlanırsa bu değer dönemden silinir.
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
    ['parametre_yili', '2027-01-01', '2027', 'taslak', '2027 dönemi. İmalat teşviki 2 puan: 5510 geç. md. 108 (uzatma kararı yoksa yayına alınır). Emlak: 1319 geç. md. 23 sınırı 2027\'de yok.'],
    ['sgk_tesvik_imalat', '2027-01-01', '2', 'taslak', '5510 geç. md. 108; uzatma kararı yoksa yayına alınır'],
    ['emlak_sinir_kat', '2027-01-01', '0', 'taslak', '1319 geç. md. 23: iki kat fazlası sınırı yalnız 2026 değerleri için; 2027\'de md. 29 uygulanır'],
];
