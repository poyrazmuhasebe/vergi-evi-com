<?php
declare(strict_types=1);

/*
 * 2027 beyanname ve ödeme takvimi — başlangıç verisi (takvim tablosu; dev/setup.php seed'i ve migration 0012 kullanır).
 * Kurulumdan sonra kayıtlar Yönetim → Beyanname takvimi ekranından düzenlenir; bu dosya yalnız boş tabloya yüklenir.
 *
 * Tarihler kanuni sürelerden App\Core\Takvim ile hesaplanır: son gün hafta sonu ya da tam gün resmî tatile denk gelirse
 * izleyen ilk iş günü (VUK md. 18). 2027 resmî tatilleri: 2429 sayılı Kanun; Ramazan Bayramı 9–11 Mart (arife 8 Mart),
 * Kurban Bayramı 16–19 Mayıs (arife 15 Mayıs) — Diyanet İşleri Başkanlığı Dinî Günler takvimi. Yalnız son günü 2027'ye
 * düşen yükümlülükler listelenir (ör. Aralık 2027 KDV'si 2028'dedir).
 *
 * Kaynak ve kontrol (23.11.2026):
 *  - KDV: KDVK md. 41/46 (izleyen ayın 28'i, 7338 sayılı Kanun); 2 No.lu KDV izleyen ayın 25'i (KDV Genel Uygulama Tebliği; GİB 2026 takvimi)
 *  - Muhtasar ve prim hizmet: GVK md. 98/119, 5510 md. 86 (izleyen ayın 26'sı); damga vergisi DVK md. 22 (muhtasarla birlikte)
 *  - Geçici vergi: GVK mük. md. 120, KVK md. 32 — 7566 sayılı Kanun (RG 19.12.2025) 4. dönemi 2025'ten itibaren yeniden getirdi
 *  - Yıllık gelir vergisi: GVK md. 92 (1–31 Mart), md. 117 (Mart ve Temmuz taksitleri); kurumlar vergisi KVK md. 14/21 (Nisan sonu)
 *  - SGK: 5510 md. 88 (4/a primleri izleyen ayın sonu)
 *  - e-Defter: 1 Sıra No.lu Elektronik Defter Genel Tebliği 4.3.4 — 5 Sıra No.lu Değişiklik Tebliğiyle değişik (RG 8.11.2024, sayı 32716):
 *    aylık ya da (bildirimle) geçici vergi dönemi bazında yükleme; gelir vergisi mükellefleri ayın 10'u, diğerleri 14'ü
 *  - Mali tatil: 5604 sayılı Kanun md. 1 (1–20 Temmuz; son günü tatile rastlayan beyan/ödeme süreleri tatilin son gününü izleyen
 *    günden itibaren 7 gün uzar; KDV, muhtasar, damga ve SGK bildirimleri uygulamada kapsam dışı) — Haziran 2 No.lu KDV'ye teyit notu
 *  - MTV: 197 sayılı Kanun md. 10 (Ocak ve Temmuz sonu); emlak vergisi: 1319 sayılı Kanun md. 30 (Mayıs ve Kasım sonu)
 *  - Ba-Bs: 565 Sıra No.lu VUK Genel Tebliği ile Eylül 2024 döneminden itibaren kaldırıldı — kayıt yok, sayfada not var
 * 7582 sayılı Kanun (RG 4.6.2026) beyan sürelerini değiştirmez (varlık barışı, tecil süresi vb.).
 *
 * Ek türler (02.12.2026; kitle süzgeci Takvim::KITLELER; mevcut kurulumlara migration 0076 — yalnız eksikleri ekler):
 *  - Süreler GİB "Beyanname Verme ve Ödeme Süreleri" tablosu (15.01.2026,
 *    https://cdn.gib.gov.tr/api/gibportal-file/file/getFileResources?objectKey=arsiv%2Fyardim-kaynaklar%2Fyararli-bilgiler%2FBeyannameVermeveOdemeSureleri.pdf)
 *    ve EY Türkiye vergi takvimi (https://www.ey.com/tr_tr/services/tax/vergi-takvimi) ile çapraz kontrol edildi.
 *  - ÖTV: 4760 s.K. md. 14–15 — (I) sayılı liste 1–15 dönemi aynı ayın 25'i, 16–son günü izleyen ayın 10'u; (II) tescile tabi
 *    olmayanlar, (III), (IV) izleyen ayın 15'i. BSMV (6802 md. 28–33), KKDF (88/12944 BKK), ÖİV (6802 md. 39): izleyen ayın 15'i.
 *    Şans oyunları vergisi (5602 s.K.): izleyen ayın 20'si. Konaklama vergisi (6802 md. 34): 26'sı. Dijital hizmet vergisi
 *    (7194 md. 6) ve turizm payı (7183 md. 6; kurumlar aylık, diğerleri üç aylık): izleyen ayın son günü. Geri kazanım katılım payı
 *    (2872 Çevre K. ek md. 11): üç aylık dönemi izleyen ayın son günü. Değerli konut vergisi (1319 s.K. mük. md. 42–49): beyan
 *    20 Şubat, taksitler Şubat ve Ağustos sonu. Veraset ve intikal vergisi taksitleri (7338 s.K. md. 18): Mayıs ve Kasım sonu.
 *    Defter açılış tasdiki (VUK md. 220–221, TTK md. 64/3): kullanılacağı yıldan önceki Aralık'ın son günü.
 *  - Mali tatil ÖTV, BSMV, ÖİV, şans oyunları vergisi ve KKDF'ye uygulanmaz (Maliye sirküleri); diğer ek türlerin son günü 1–20
 *    Temmuz'a düşmez. 7566 ve 7582 sayılı Kanunlar bu sürelerin hiçbirini değiştirmez.
 *  - GVK geçici 67 tevkifatı, noter makbuz beyannamesi, ilan-reklam/çevre temizlik vergisi (belediye) kapsam dışı.
 *
 * Kapsam ekleme (06.12.2026; mevcut kurulumlara migration 0088 — yalnız bu iki türün eksik kayıtlarını ekler):
 *  - Haberleşme vergisi: 2464 sayılı Belediye Gelirleri Kanunu md. 29–33 (https://www.mevzuat.gov.tr/mevzuatmetin/1.5.2464.pdf):
 *    bir ayda tahsil edilen telefon, teleks, faks ve data ücretlerine isabet eden vergi tahsilatı izleyen ayın sonuna kadar ilgili
 *    belediyeye beyan edilip ödenir; mükellef PTT İdaresi (md. 30). VUK md. 1 gereği belediye vergilerinde de VUK md. 18 kaydırması
 *    uygulanır. GİB vergi takvimi her ay "Haberleşme Vergisi Beyan ve Ödemesi" kaydını yayımlıyor (ör. Ocak 2026 dönemi 02.03.2026 =
 *    28 Şubat Cumartesi kaydırması, Kasım 2026 dönemi 31.12.2026). Önceki "GİB tablosunda yok" gerekçesi geçersizdi (H4).
 *  - Yerel asgari tamamlayıcı kurumlar vergisi (YAKV): 5520 sayılı KVK ek md. 1, 9, 10 (7524 s.K., RG 2.8.2024;
 *    https://www.mevzuat.gov.tr/mevzuatmetin/1.5.5520.pdf). Ek md. 10/3: hesap döneminin kapandığı ayı izleyen on ikinci ayın
 *    birinci gününden son gününe kadar beyan ve ödeme (takvim yılında izleyen yılın 1–31 Aralık'ı). Geçici md. 17/1-b'deki 18 aylık ilk
 *    yıl süresi yalnız küresel vergi (ek md. 8) içindir. 2026 hesap dönemi → 31.12.2027 (Cuma); 2025 hesap dönemi → 31.12.2026 (GİB
 *    kaydıyla aynı). Yalnız konsolide hasılatı 750 milyon avroyu aşan çok uluslu grupları ilgilendirir (kitle "cokuluslu").
 *
 * Kapsam ekleme (06.12.2026; mevcut kurulumlara migration 0089 — yalnız bu türün eksik kayıtlarını ekler):
 *  - Küresel asgari tamamlayıcı kurumlar vergisi (tür "kakv", kitle "cokuluslu"): KVK ek md. 8/4 — hesap döneminin kapandığı ayı
 *    izleyen on beşinci ayın son günü beyan ve ödeme; geçici md. 17/1-b — 2024 hesap dönemi ve ilk kez beyanname verecek mükellefler
 *    için on sekizinci ayın son günü. Yerel ve Küresel Asgari Tamamlayıcı Kurumlar Vergisi Uygulama Genel Tebliği (RG 26.12.2025, sayı
 *    33119; https://www.resmigazete.gov.tr/eskiler/2025/12/20251226-9.pdf) bölüm 10.1.4 ve 12.2 aynı süreleri tekrarlar (saat 23.59).
 *    Bilgi beyannamesi beyannamenin ekidir (ek md. 8/5, Tebliğ 10.1.2–10.1.3), ayrı süresi yok; GİB 2024 dönemi için ayrı "Bilgi
 *    Beyannamesi" satırı yayımladı ama tarihi beyannameyle aynıydı (31.07.2026, 203 Sayılı VUK Sirküleri). 2025 hesap dönemi →
 *    31.03.2027 (genel süre) ve 30.06.2027 (ilk kez beyanname verenler); 2026 dönemi 2028'e düşer. 2024 dönemi (30.06.2026, sirkülerle
 *    31.07.2026) geçmişte kaldığı için eklenmedi.
 *
 * Kapsam ekleme (06.12.2026; mevcut kurulumlara migration 0090 — yalnız bu türün eksik kayıtlarını ekler):
 *  - 7440 sayılı Kanun yapılandırma taksitleri (tür "yapilandirma", kitle "genel"): md. 9/1-b
 *    (https://www.mevzuat.gov.tr/mevzuatmetin/1.5.7440.pdf) — ilk taksit 30.6.2023, diğerleri bu tarihi izleyen aylık dönemlerde, en
 *    çok 48 eşit taksit; Cumhurbaşkanı Kararı 7300 (RG 26.5.2023, https://www.resmigazete.gov.tr/eskiler/2023/05/20230526-1.pdf)
 *    yalnız ilk taksiti 31.7.2023'e uzattı. n. taksit = Haziran 2023 + (n − 1). ayın son günü → 43. taksit 31.12.2026, 44. 01.02.2027
 *    (31 Ocak Pazar), 45. 01.03.2027 (28 Şubat Pazar), 46. 31.03.2027, 47. 30.04.2027, 48. (son) 31.05.2027. Kaydırma md. 9/2 (son gün
 *    resmî tatile rastlarsa izleyen ilk iş günü). GİB vergi takvimi 20.–43. taksitleri (Ocak 2025 – Aralık 2026) aynı numara ve
 *    tarihlerle yayımlıyor (sorgu 06.12.2026). İhlal kuralı md. 9/6. Deprem bölgesi (md. 9/19; 7440 Genel Tebliğleri Seri No. 7–9) ve
 *    120 taksitli planlar (md. 9/3-ç, d) ayrı takvimdedir; takvimde yer almaz.
 */

use App\Core\TakvimUretici;

if (!class_exists(TakvimUretici::class)) {
    require_once dirname(__DIR__, 2) . '/app/core/Takvim.php';
    require_once dirname(__DIR__, 2) . '/app/core/TakvimUretici.php';
}

// Kurallar ve metinler App\Core\TakvimUretici'de (bu dosyanın eski satır içi hesabıyla birebir aynı; dev/tests/takvim-v1.json
// ilk 94 kaydın değişmediğini denetler). Yalnız son günü 2027'ye düşen yükümlülükler.
return TakvimUretici::uret('2027-01-01', '2027-12-31');
