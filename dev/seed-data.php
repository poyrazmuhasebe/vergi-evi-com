<?php
declare(strict_types=1);

/**
 * Başlangıç verisi. dev/setup.php bu dosyadan database/seed.sql üretir.
 * Kaynaklar ve kararlar.
 */
$now = '2026-11-22 00:00:00';

$settings = [
    // [anahtar, değer, grup, etiket, tür, sıra]
    ['site_name', 'Site Adı', 'genel', 'Site adı', 'text', 1],
    ['org_name', 'Site Adı', 'genel', 'Kurum / işletme adı (telif ve şema)', 'text', 2],
    ['kaynak_kodu_url', '', 'genel', 'Kaynak kodu adresi (AGPL-3.0: sitenin açık kaynak deposu, ör. https://github.com/kullanici/depo; boşsa altbilgide gösterilmez)', 'text', 2],
    ['org_same_as', '', 'genel', 'Kurumsal profil adresleri (Organization sameAs; satır başına bir https:// adres; boşsa basılmaz)', 'textarea', 2],
    ['home_title', 'Site Adı – Ücretsiz Vergi, Muhasebe ve Maaş Hesaplama Araçları', 'genel', 'Ana sayfa başlığı (title)', 'text', 3],
    ['home_description', 'Site Adı (alanadi.com): ücretsiz vergi, muhasebe ve bordro hesaplama araçları, e-Arşiv yardımcısı ve beyanname takvimi. Resmî kurum değildir.', 'genel', 'Ana sayfa açıklaması (meta description)', 'textarea', 4],
    ['home_h1', 'KDV, kıdem tazminatı ve maaş hesaplama, formülü ve dayanağıyla', 'genel', 'Ana sayfa ana başlık (H1)', 'text', 5],
    // Giriş metni ve hızlı bağlantılar: mevcut kurulumlara migration 0142 ile ortak liste
    ...(require dirname(__DIR__) . '/database/migrations/0142_ana_sayfa_fotograflari_ve_hizli_baglantilar.php')['ayarlar'](),
    // İçerik SEO 2026-12 (migration 0036 mevcut kurulumlara yalnız eksikse ekler)
    ['home_tanim', 'Site Adı (alanadi.com), vergi, muhasebe, bordro ve SGK hesapları için ücretsiz hesaplama araçları sunan bağımsız bir sitedir. Resmî bir kurum ya da vergi dairesi değildir; Gelir İdaresi Başkanlığı, Sosyal Güvenlik Kurumu (SGK) ya da e-Devlet ile bir bağlantısı yoktur.', 'genel', 'Ana sayfa "Site Adı nedir" paragrafı (düz metin; Hakkımızda ilk paragrafıyla aynı tanım)', 'textarea', 7],
    ['home_facts_not', 'Resmî kaynakta yayımlandıktan sonra güncellenir', 'genel', 'Ana sayfa "Güncel temel değerler" kutusunun notu', 'text', 9],
    ['home_trust_html', '<p>Her araç ilgili kanun ve tebliğdeki formülle hesap yapar; kullanılan oran ve tutarlar sayfada açıkça yazılır. Oranlar Resmî Gazete\'de ya da ilgili kurumun sitesinde yayımlandıktan sonra güncellenir; her sayfada son kontrol tarihi görünür.</p><p>Hesaplamalar tarayıcınızda yapılır, girdiğiniz tutarlar kaydedilmez. e-Arşiv aracında GİB şifreniz sunucuda saklanmaz; yalnızca oturum süresince kullanılır.</p>', 'genel', 'Ana sayfa "Hesaplar nasıl hazırlanıyor?" metni (HTML)', 'textarea', 8],
    ['home_facts_elle', '0', 'genel', 'Ana sayfa "Güncel temel değerler" kutularını aşağıdaki bilgi 1–4 alanlarından göster (kapalıyken değerler yürürlükteki parametrelerden otomatik gelir; alanlar yalnız otomatik değer üretilemeyen kutu için kullanılır)', 'bool', 9],
    ['fact_1_value', '33.030,00 TL', 'genel', 'Ana sayfa bilgi 1 — değer', 'text', 10],
    ['fact_1_label', '2026 brüt asgari ücret', 'genel', 'Ana sayfa bilgi 1 — açıklama', 'text', 11],
    ['fact_2_value', '%3,2', 'genel', 'Ana sayfa bilgi 2 — değer', 'text', 12],
    ['fact_2_label', 'Aylık gecikme zammı oranı', 'genel', 'Ana sayfa bilgi 2 — açıklama', 'text', 13],
    ['fact_3_value', '73.729,87 TL', 'genel', 'Ana sayfa bilgi 3 — değer', 'text', 14],
    ['fact_3_label', 'Kıdem tazminatı tavanı (Temmuz–Aralık 2026)', 'genel', 'Ana sayfa bilgi 3 — açıklama', 'text', 15],
    ['fact_4_value', '297.270,00 TL', 'genel', 'Ana sayfa bilgi 4 — değer', 'text', 16],
    ['fact_4_label', 'SGK prime esas kazanç üst sınırı', 'genel', 'Ana sayfa bilgi 4 — açıklama', 'text', 17],
    ['tool_disclaimer', 'Hesaplamalar bilgilendirme amaçlıdır. Beyanname ve bordro işlemlerinde son kontrolü mali müşavirinizle yapın.', 'genel', 'Araç sayfası alt notu', 'textarea', 20],
    ['footer_disclaimer', 'Bu sitedeki hesaplamalar 213 sayılı VUK, 193 sayılı GVK, 3065 sayılı KDVK, 5510 ve 4857 sayılı Kanunlar ile ilgili tebliğlere göre hazırlanmıştır. Sonuçlar bilgilendirme amaçlıdır; resmî beyanlarda mali müşavirinize danışın.', 'genel', 'Alt bilgi feragat metni', 'textarea', 21],

    // Gömülebilir araçlar (/gom/{slug}; App\Core\Embed)
    ['embed_aktif', '1', 'genel', 'Araçların başka sitelere gömülmesine izin ver (/gom adresleri ve araç sayfasındaki "Bu aracı sitenize ekleyin" bölümü)', 'bool', 30],
    ['embed_izinli_alanlar', '', 'genel', 'Gömmeye izin verilen alan adları (virgül ya da satırla ayırın, ör. ornekmusavirlik.com.tr, *.ornek.com). Boşsa tüm siteler gömebilir.', 'textarea', 31],

    // İşlem kaydı saklama süresi (gün; 0 = süresiz). Yönetim → İşlem kaydı ekranından değişir (etiket boş: Site Ayarları'nda görünmez; migration 0043)
    ['audit_saklama_gun', '730', 'guvenlik', '', 'text', 1],
    // E-posta gönderici (migration 0042; Yönetim → E-posta; etiket boş: Site Ayarları'nda görünmez)
    ['mail_from', 'noreply@alanadi.com', 'eposta', '', 'text', 1],
    ['mail_from_name', 'Site Adı', 'eposta', '', 'text', 2],
    // Otomatik güncelleme (migration 0059 + OG adaptör-b; Yönetim → Otomatik güncelleme; etiket boş: Site Ayarları'nda görünmez).
    // evds_api_anahtari şifreli saklanır (App\Core\Guncelleme\GizliAyar); başlangıçta boş.
    ['otomatik_guncelleme_aktif', '0', 'guncelleme', '', 'text', 1],
    ['otomatik_guncelleme_son_calisma', '', 'guncelleme', '', 'text', 1],
    ['evds_api_anahtari', '', 'guncelleme', '', 'text', 1],

    ['contact_email', 'ornek@alanadi.com', 'iletisim', 'İletişim e-postası', 'email', 1],
    ['contact_phone', '', 'iletisim', 'Telefon', 'text', 2],
    ['contact_address', '', 'iletisim', 'Adres', 'textarea', 3],
    // Sohbet asistanı "Site Adı Yardım" (App\Core\Asistan; migration 0114). Kapalıyken yerine WhatsApp düğmesi basılır.
    ['asistan_aktif', '1', 'iletisim', 'Sayfaların sağ altında "Site Adı Yardım" sohbet penceresini göster (kapalıyken yerine WhatsApp düğmesi basılır; WhatsApp seçenekleri aşağıdaki WhatsApp ayarlarını kullanır)', 'bool', 8],
    ['asistan_baslik', 'Site Adı Yardım', 'iletisim', 'Sohbet penceresinin başlığı', 'text', 9],
    // Sabit WhatsApp düğmesi (App\Core\WhatsApp; migration 0032)
    ['whatsapp_aktif', '1', 'iletisim', 'Sayfaların sağ altında sabit WhatsApp iletişim düğmesini göster (gömme sayfaları ve yönetim panelinde görünmez)', 'bool', 10],
    ['whatsapp_numara', '', 'iletisim', 'WhatsApp numarası — ülke koduyla, yalnız rakam (ör. 905xxxxxxxxx; boşluk, + ve tire kaydederken temizlenir). Geçersizse düğme gösterilmez.', 'text', 11],
    ['whatsapp_metin', 'Mali müşavire WhatsApp ile danışın', 'iletisim', 'WhatsApp düğmesinin yazısı (dar ekranda yalnız simge görünür; yazı ekran okuyucuya okunur)', 'text', 12],
    ['whatsapp_mesaj', '', 'iletisim', 'WhatsApp hazır mesajı (isteğe bağlı; sohbet açılınca yazı alanına gelir)', 'textarea', 13],
    ['whatsapp_yanitlayan', '', 'iletisim', 'WhatsApp mesajlarını yanıtlayan mali müşavir / ofis adı (isteğe bağlı; İletişim ve KVKK sayfalarında ve düğmenin ekran okuyucu etiketinde kullanılır, boşsa "bir mali müşavir" yazılır — işletenin adı yazılmaz)', 'text', 14],

    // KVKK veri sorumlusu (yasal sayfalardaki {{yer_tutucu}} ifadelerini doldurur; App\Core\LegalText)
    ['vs_ad_soyad', '', 'yasal', 'Veri sorumlusu ad soyad (KVKK, iletişim ve kullanım koşulları sayfalarında görünür)', 'text', 1],
    ['vs_unvan', '', 'yasal', 'Unvan (isteğe bağlı; işleten için meslek unvanı yalnız gerçekten varsa yazılır)', 'text', 2],
    ['vs_oda', '', 'yasal', 'Bağlı olduğu oda ve sicil numarası (isteğe bağlı)', 'text', 3],
    ['vs_kep', '', 'yasal', 'KEP adresi (isteğe bağlı)', 'text', 4],

    // Tasarım B (2026-12): varsayılanlar App\Core\Theme::COLORS ve main.css :root ile aynı; eski değerleri migration 0034 taşır.
    ['color_primary', '#1F3B61', 'tasarim', 'Ana renk (yalnız açık tema; varsayılan #1F3B61 gece mavisi)', 'color', 1],
    ['color_primary_hover', '#182F4E', 'tasarim', 'Ana renk — üzerine gelince (varsayılan #182F4E)', 'color', 2],
    ['color_primary_dark', '#14243A', 'tasarim', 'Koyu ana renk — alt bilgi zemini (varsayılan #14243A)', 'color', 3],
    ['color_accent', '#B0442A', 'tasarim', 'Vurgu rengi — mercan (varsayılan #B0442A; metin olarak kullanıldığından açık zeminde ≥ 4,5:1 olmalı)', 'color', 4],
    ['font_family', 'onest', 'tasarim', 'Yazı tipi (onest: sitenin yazı tipi, assets/fonts/onest; sistem: cihazın kendi yazı tipi)', 'select:onest,sistem', 5],
    // Hava durumuna göre arka plan (App\Core\Hava, partials/arka-plan.php; migration 0104). yok: sayfaya hiçbir şey eklenmez, dış istek yok.
    ['arka_plan', 'tum', 'tasarim', 'Hava durumuna göre arka plan (İstanbul, saatte bir güncellenir; yok: kapalı, ana: yalnız ana sayfa, tum: tüm sayfalar)', 'select:yok,ana,tum', 10],
    ['arka_plan_hava', 'otomatik', 'tasarim', 'Arka plan havası: otomatik (güncel hava) ya da önizleme için sabit bir hava; sabit seçim tüm ziyaretçilere görünür', 'select:otomatik,acik,parcali,kapali,sis,yagmur,kar,firtina,notr', 11],
    ['arka_plan_vakit', 'otomatik', 'tasarim', 'Arka plan vakti: otomatik (İstanbul gün doğumu/batımı) ya da önizleme için sabit gündüz/gece', 'select:otomatik,gunduz,gece', 12],

    ['gsc_verification', '', 'analitik', 'Google Search Console doğrulama kodu (yalnızca content değeri)', 'text', 1],
    ['bing_verification', '', 'analitik', 'Bing Webmaster doğrulama kodu', 'text', 2],
    ['yandex_verification', '', 'analitik', 'Yandex doğrulama kodu', 'text', 3],
    ['ga_id', '', 'analitik', 'Google Analytics 4 ölçüm kimliği (G-XXXXXXX) — doluysa çerez onay bandı gösterilir, GA4 yalnızca onaydan sonra yüklenir', 'text', 4],
    ['head_code', '', 'analitik', '<head> içine eklenecek ek kod (yalnızca güvendiğiniz kod; çerez kullanan izleme kodu eklemeyin, onay bandı bunları yönetmez)', 'code', 5],
    ['body_end_code', '', 'analitik', '</body> öncesine eklenecek ek kod', 'code', 6],
    // Çerezsiz ziyaretçi kaydı (App\Core\Ziyaretci; migration 0074)
    ['ziyaretci_kaydi', '1', 'analitik', 'Çerezsiz ziyaretçi kaydı (Yönetim → Ziyaretçiler): tam IP ve tarayıcı bilgisi 7 gün sonra kısaltılır, ayrıntı kayıtları 30 gün sonra silinir; kapalıyken hiçbir istek kaydedilmez', 'bool', 7],

    // Ortak yıllık parametreler (app/core/Tax.php varsayılanlarıyla aynı).
    ['parametre_yili', '2026', 'parametreler', 'Parametrelerin geçerli olduğu yıl (sayfalarda gösterilir)', 'text', 1],
    ['gv_tarife_ucret', '[[190000,15],[400000,20],[1500000,27],[5300000,35],[null,40]]', 'parametreler', 'Gelir vergisi tarifesi — ücret gelirleri (JSON: [[dilim üst sınırı, %], …, [null, %]])', 'code', 2],
    ['gv_tarife_diger', '[[190000,15],[400000,20],[1000000,27],[5300000,35],[null,40]]', 'parametreler', 'Gelir vergisi tarifesi — ücret dışı gelirler (JSON)', 'code', 3],
    ['asgari_ucret_brut', '33030', 'parametreler', 'Aylık brüt asgari ücret (TL)', 'text', 4],
    ['sgk_isci_orani', '14', 'parametreler', 'SGK işçi payı (%)', 'text', 5],
    ['issizlik_isci_orani', '1', 'parametreler', 'İşsizlik sigortası işçi payı (%)', 'text', 6],
    ['sgk_isveren_orani', '21.75', 'parametreler', 'SGK işveren payı (%) — teşviksiz (2026: MYÖ 12 + GSS 7,5 + KVSK 2,25; 7566 s.K. md. 23)', 'text', 7],
    ['sgk_isveren_tesvik_puani', '5', 'parametreler', 'KULLANILMIYOR (Aralık 2026): bordro araçları Hazine teşvikini açık üç seçenekle sgk_tesvik_imalat / sgk_tesvik_diger\'den okur', 'text', 8],
    ['sgk_tesvik_imalat', '5', 'parametreler', 'Hazine teşviki — imalat sektörü (puan; 5510 md. 81/1-ı ve geçici md. 108: 5 puan 31.12.2027\'ye kadar, 12145 sayılı Cumhurbaşkanı Kararı; 2028 döneminde imalat dışı puanını girin)', 'text', 8],
    ['sgk_tesvik_diger', '2', 'parametreler', 'Hazine teşviki — imalat dışı sektörler (puan; 5510 md. 81/1-ı, 7566 s.K. md. 23; 2026: 2) — bordro araçlarında varsayılan seçim', 'text', 8],
    ['issizlik_isveren_orani', '2', 'parametreler', 'İşsizlik sigortası işveren payı (%)', 'text', 9],
    ['sgk_tavan_katsayi', '9', 'parametreler', 'SGK tavanı = brüt asgari ücret × katsayı', 'text', 10],
    ['damga_ucret_binde', '7.59', 'parametreler', 'Ücretlerde damga vergisi (binde)', 'text', 11],
    ['kidem_tavani_1', '64948.77', 'parametreler', 'Kıdem tazminatı tavanı — 1. dönem (TL)', 'text', 12],
    ['kidem_tavani_2', '73729.87', 'parametreler', 'Kıdem tazminatı tavanı — 2. dönem (TL)', 'text', 13],
    ['kidem_tavani_2_baslangic', '2026-07-01', 'parametreler', '2. dönem tavanının başlangıç tarihi (YYYY-AA-GG)', 'text', 14],
    ['memur_katsayi_tarihcesi', '[["2024-01-01",0.760871,11.909083,0.241297,"05.01.2024 tarihli, Sıra No 1, sayı 27998389-010.06.02-2774790"],["2024-07-01",0.907796,14.208727,0.287892,"05.07.2024 tarihli, Sıra No 5, sayı 27998389-010.06.02-3248709"],["2025-01-01",1.012556,15.848415,0.321115,"06.01.2025 tarihli, Sıra No 1, sayı 27998389-010.06.02-3676469"],["2025-07-01",1.170211,18.316014,0.371113,"07.07.2025 tarihli, Sıra No 5, sayı 27998389-010.06.02-4098345 (ikincil kaynak; artış oranlarıyla doğrulandı)"],["2026-01-01",1.387871,22.722793,0.440141,"06.01.2026 tarihli, Sıra No 1, sayı 27998389-010.06.02-4481518"],["2026-07-01",1.575512,25.794915,0.499649,"02.07.2026 tarihli, Sıra No 5, sayı 27998389-010.06.02-4870801"]]', 'parametreler', 'Memur maaş katsayıları (JSON: [yürürlük, aylık, taban aylık, yan ödeme, HMB genelge künyesi]; 657 s.K. md. 154; her Ocak/Temmuz satır ekleyin, emekliikramiye_katsayilar ile birlikte)', 'text', 64],
    ['gecikme_zammi_aylik', '3.7', 'parametreler', 'Gecikme zammı — aylık % (6183 md. 51; temel değer, 27.11.2026\'dan itibaren %3,2 Parametre dönemlerinde — 12028 s. CK)', 'text', 15],
    ['stopaj_smm', '20', 'parametreler', 'Serbest meslek kazancı stopajı (%)', 'text', 16],
    ['stopaj_kira', '20', 'parametreler', 'İşyeri kira stopajı (%)', 'text', 17],
    ['kdv_genel', '20', 'parametreler', 'Genel KDV oranı (%)', 'text', 18],
    ['kdv_oranlari', '1,10,20', 'parametreler', 'Geçerli KDV oranları (%, virgülle ayrılmış; araçlardaki oran seçimleri)', 'text', 18],
    // Kredi vergileri — ortak (kredi, erken kapama, kredi kartı araçları; Tax::kreditVergileri). Migration 0024 eski kredi_* / erkenkapama_* değerlerini taşır.
    ['kkdf_tuketici', '15', 'parametreler', 'KKDF — tüketici kredisi (ihtiyaç, taşıt; %, faiz üzerinden)', 'text', 19],
    ['bsmv_tuketici', '15', 'parametreler', 'BSMV — tüketici kredisi (%, faiz üzerinden; 7345 s. CK)', 'text', 19],
    ['kkdf_konut', '0', 'parametreler', 'KKDF — konut kredisi (%; konut finansmanında alınmaz)', 'text', 19],
    ['bsmv_konut', '0', 'parametreler', 'BSMV — konut kredisi (%; başka konutu olmayan tüketicide istisna, 6802 md. 29/1-i)', 'text', 19],
    ['kkdf_ticari', '0', 'parametreler', 'KKDF — ticari TL kredi (%)', 'text', 19],
    ['bsmv_ticari', '5', 'parametreler', 'BSMV — ticari kredi (%)', 'text', 19],

    // Yıllık parametreler: mevzuat değişince yönetim panelinden güncellenir (Site Ayarları → Yıllık Parametreler).
    ['sgk_tecil_faizi', '39', 'parametreler', 'SGK tecil faizi — yıllık % (6183 s.K. md. 48, 5510 md. 88; temel değer, 27.11.2026\'dan itibaren %29 Parametre dönemlerinde — Seri: C Sıra No: 10)', 'text', 10],
    ['sgk_tecil_azami_taksit', '72', 'parametreler', 'SGK tecil — azami taksit sayısı (ay)', 'text', 11],
    ['sgk_teminatsiz_sinir', '10000000', 'parametreler', 'SGK tecil — teminatsız tecil sınırı (TL)', 'text', 12],
    ['sgk_teminat_orani', '50', 'parametreler', 'SGK tecil — sınırı aşan kısım için teminat oranı (%)', 'text', 13],
    ['sgk_tecil_kaynak', '6183 s.K. md. 48 (7582 s.K.), 11414 s. CK, SGK 2026/15 ve 2026/24 Genelgeleri', 'parametreler', 'SGK tecil parametrelerinin kaynağı (sayfada gösterilir)', 'text', 14],

    ['earsiv_test_mode', '0', 'earsiv', 'e-Arşiv test portalını kullan (earsivportaltest.efatura.gov.tr)', 'bool', 1],
    ['earsiv_mock', '0', 'earsiv', 'Deneme modu: GİB\'e istek atmadan örnek verilerle çalış', 'bool', 2],
    ['earsiv_notice', '', 'earsiv', 'e-Arşiv giriş ekranı duyurusu (boşsa gösterilmez)', 'textarea', 3],
    ['earsiv_idle_minutes', '20', 'earsiv', 'GİB oturumu hareketsizlik süresi (dakika)', 'text', 4],

    ['robots_txt', '', 'gizli', '', 'code', 0],
    ['site_indexing', '1', 'gizli', '', 'bool', 0],
    // Sınıflama sürümü (migration 0082; App\Core\Ziyaretci\Depo::SINIFLAMA_SURUM): yeni kurulumda yeniden hesaplanacak geçmiş yok → güncel.
    ['ziyaretci_siniflama_surum', '1', 'gizli', '', 'text', 99],
];
// Nöbetçi ayarları (App\Core\Nobetci; migration 0107 mevcut kurulumlara aynı dosyadan ekler)
foreach (require dirname(__DIR__) . '/database/content/nobetci-ayarlari.php' as [$__k, $__v, $__l, $__t, $__s]) {
    $settings[] = [$__k, $__v, 'izleme', $__l, $__t, $__s];
}
unset($__k, $__v, $__l, $__t, $__s);

$categories = [
    // [id, slug, ad, açıklama, ikon, sıra]
    [1, 'vergi-hesaplamalari', 'Vergi Hesaplamaları', 'KDV, tevkifat, gelir vergisi, stopaj ve damga vergisi hesapları.', 'percent', 10],
    [2, 'bordro-sgk-tazminat', 'Bordro, SGK ve Tazminat', 'Maaş, asgari ücret, kıdem ve ihbar tazminatı, fazla mesai.', 'users', 20],
    [3, 'faiz-ve-gecikme', 'Faiz ve Gecikme', 'Gecikme zammı, gecikme faizi, pişmanlık zammı ve yasal faiz.', 'clock', 30],
    [4, 'donem-sonu-ve-degerleme', 'Dönem Sonu ve Değerleme', 'Amortisman, reeskont, kur farkı ve yeniden değerleme.', 'layers', 40],
    [5, 'ticari-hesaplamalar', 'Ticari Hesaplamalar', 'Kâr marjı, ortalama vade, iş günü ve iskonto hesapları.', 'briefcase', 50],
    [6, 'fatura-ve-belge', 'Fatura ve Belge', 'e-Arşiv fatura kesme ve belge düzenlemeye yardımcı araçlar.', 'invoice', 60],
    [7, 'dogrulama-araclari', 'Doğrulama Araçları', 'VKN, TCKN ve IBAN numaralarının biçimsel kontrolü.', 'shield', 70],
    [8, 'harc-ve-yargi-giderleri', 'Harç ve Yargı Giderleri', 'Dava ve icra harçları, vekalet ücreti ve icra takip masrafları.', 'scale', 35],
];

$tools = [
    // [kategori, slug, modül, ad, menü etiketi, kısa açıklama, ikon, durum, aktif, öne çıkan, sıra]
    [6, 'e-arsiv-fatura', 'earsiv', 'e-Arşiv Fatura', 'e-Arşiv Fatura', 'GİB e-Arşiv Portal hesabınızla fatura oluşturun, taslakları SMS ile onaylayın, iptal taleplerini yönetin.', 'invoice', 'live', 1, 1, 10],
    [6, 'tutari-yaziya-cevirme', '', 'Tutarı Yazıya Çevirme', 'Tutarı Yazıya Çevir', 'Fatura ve çek için tutarı Türkçe yazıyla yazın: "Yalnız bin iki yüz Türk lirası…"', 'text', 'planned', 0, 0, 20],

    [1, 'kdv-hesaplama', 'kdv', 'KDV Hesaplama', 'KDV Hesaplama', 'KDV dahil tutardan matrahı ayırır, KDV hariç tutara %1, %10 ya da %20 KDV ekler.', 'percent', 'live', 1, 1, 10],
    [1, 'kdv-tevkifat-hesaplama', '', 'KDV Tevkifatı Hesaplama', 'KDV Tevkifatı', 'Tevkifatlı faturada iş türüne göre alıcının tevkif edeceği KDV, satıcıya ödenecek tutar ve fatura toplamı.', 'percent', 'planned', 0, 1, 20],
    [1, 'iki-bilinmeyenli-kdv-matrah-hesaplama', 'kdvmatrah', 'İki Bilinmeyenli KDV Matrah Hesaplama', 'İki Bilinmeyenli KDV Matrahı', 'Z raporu ya da mali hafıza raporunda yalnız toplamı ve KDV\'si bilinen satışlarda iki (veya üç) farklı KDV oranının matrahı ayrı ayrı bulunur.', 'percent', 'live', 1, 0, 15],
    [1, 'gelir-vergisi-hesaplama', '', 'Gelir Vergisi Hesaplama', 'Gelir Vergisi', '2026 gelir vergisi tarifesiyle ücret ve ücret dışı gelirler için vergi tutarını hesaplayın.', 'receipt', 'planned', 0, 1, 30],
    [1, 'gelir-vergisi-dilimleri', '', 'Gelir Vergisi Dilimleri', 'Vergi Dilimleri', '2026 gelir vergisi dilimleri ve oranları; ücret ve ücret dışı gelir tarifeleri.', 'chart', 'planned', 0, 0, 40],
    [1, 'serbest-meslek-makbuzu-hesaplama', '', 'Serbest Meslek Makbuzu Hesaplama', 'Serbest Meslek Makbuzu', 'Brütten nete veya netten brüte SMM tutarı, %20 stopaj ve KDV hesaplaması.', 'receipt', 'planned', 0, 1, 50],
    [1, 'kira-stopaji-hesaplama', '', 'Kira Stopajı Hesaplama', 'Kira Stopajı', 'İşyeri kirasında brüt kiradan %20 stopajı ayırır, kiracının ödeyeceği neti bulur; netten brüte de çevirir.', 'bank', 'planned', 0, 0, 60],
    [1, 'damga-vergisi-hesaplama', '', 'Damga Vergisi Hesaplama', 'Damga Vergisi', 'Sözleşme, kira ve ücret ödemelerinde damga vergisini güncel oranlarla hesaplayın.', 'file', 'planned', 0, 0, 70],

    [2, 'maas-hesaplama', '', 'Maaş Hesaplama (Brütten Nete)', 'Brütten Nete Maaş', 'Brüt ücretten SGK, işsizlik sigortası, gelir ve damga vergisi kesintileri düşülmüş net maaş, ay ay.', 'wallet', 'planned', 0, 1, 10],
    [2, 'netten-brute-maas-hesaplama', '', 'Netten Brüte Maaş Hesaplama', 'Netten Brüte Maaş', 'İş görüşmesinde net ücret konuşulduysa bordroya yazılacak brüt karşılık ve işveren maliyeti.', 'wallet', 'planned', 0, 0, 29],
    [2, 'asgari-ucret-hesaplama', '', 'Asgari Ücret Hesaplama', 'Asgari Ücret', '2026 asgari ücret net, brüt ve işveren maliyeti dökümü.', 'users', 'planned', 0, 0, 30],
    [2, 'kidem-tazminati-hesaplama', '', 'Kıdem Tazminatı Hesaplama', 'Kıdem Tazminatı', 'Çalışma süresi ve giydirilmiş brüt ücretle, tavan kontrolü yapılarak kıdem tazminatı hesabı.', 'briefcase', 'planned', 0, 1, 20],
    [2, 'ihbar-tazminati-hesaplama', '', 'İhbar Tazminatı Hesaplama', 'İhbar Tazminatı', 'Kıdeme göre ihbar süresi ve brüt/net ihbar tazminatı.', 'calendar', 'planned', 0, 0, 26],
    [2, 'fazla-mesai-hesaplama', '', 'Fazla Mesai Hesaplama', 'Fazla Mesai', 'Saatlik ücret ve %50 zamlı fazla çalışma ücretinin brüt ve net tutarı.', 'clock', 'planned', 0, 0, 60],

    [3, 'sgk-borcu-taksitlendirme-hesaplama', 'sgktecil', 'SGK ve Bağ-Kur Borcu Taksitlendirme Hesaplama', 'SGK / Bağ-Kur Taksitlendirme', 'SGK ve Bağ-Kur prim borcunda 72 aya kadar tecil ve taksit planı, tecil faizi ve teminat tutarı.', 'calendar', 'live', 1, 1, 5],
    [3, 'gecikme-zammi-hesaplama', '', 'Gecikme Zammı Hesaplama', 'Gecikme Zammı', 'Vadesinde ödenmeyen vergi ve SGK borçları için dönemsel oranlarla gecikme zammı.', 'clock', 'planned', 0, 1, 10],

    [4, 'amortisman-hesaplama', '', 'Amortisman Hesaplama', 'Amortisman', 'Normal ve azalan bakiyeler yöntemiyle yıllık amortisman tablosu.', 'layers', 'planned', 0, 0, 10],

    [5, 'kar-marji-hesaplama', '', 'Kâr Marjı Hesaplama', 'Kâr Marjı', 'Maliyet ve satış fiyatından kâr marjı ile kâr oranını (markup) hesaplayın.', 'chart', 'planned', 0, 0, 10],
    [5, 'ortalama-vade-hesaplama', '', 'Ortalama Vade Hesaplama', 'Ortalama Vade', 'Farklı tarih ve tutardaki çek ve senetlerin ortalama vade tarihini tutarla ağırlıklandırarak bulur.', 'calendar', 'planned', 0, 0, 60],
    [5, 'is-gunu-hesaplama', '', 'İş Günü Hesaplama', 'İş Günü', 'İki tarih arasında hafta sonları ve resmî tatiller düşülünce kaç iş günü kalır?', 'calendar', 'planned', 0, 0, 30],

    [7, 'vkn-dogrulama', '', 'Vergi Kimlik Numarası Doğrulama', 'VKN Doğrulama', '10 haneli vergi kimlik numarasının kontrol basamağı algoritmasına uyup uymadığını denetler.', 'shield', 'planned', 0, 0, 10],
    [7, 'tckn-dogrulama', '', 'TC Kimlik Numarası Doğrulama', 'TCKN Doğrulama', '11 haneli TC kimlik numarasının 10. ve 11. hane kurallarını denetler; numara tarayıcıdan çıkmaz.', 'shield', 'planned', 0, 0, 20],
    [7, 'iban-dogrulama', '', 'IBAN Doğrulama', 'IBAN Doğrulama', 'Ödeme göndermeden önce TR IBAN\'ın uzunluğu, kontrol basamakları ve banka kodundan banka.', 'bank', 'planned', 0, 0, 30],

    // Rakip incelemesiyle eklenenler
    [3, 'tecil-faizi-hesaplama', '', 'Vergi Borcu Tecil Faizi Hesaplama', 'Vergi Borcu Tecil Faizi', 'Vergi borcunun 6183 sayılı Kanun md. 48 kapsamında taksit planını ve her taksitin tecil faizini hesaplayın.', 'clock', 'planned', 0, 0, 36],
    [3, 'yapilandirma-hesaplama', '', 'Vergi ve SGK Borcu Yapılandırma Hesaplama', 'Borç Yapılandırma', '7440 ve 7326 sayılı Kanunların katsayılarıyla vergi borcu yapılandırma senaryosu: peşin ve taksitli ödeme tutarları.', 'layers', 'planned', 0, 0, 30],
    [2, 'borclanma-hesaplama', '', 'Doğum ve Askerlik Borçlanması Hesaplama', 'Doğum / Askerlik Borçlanması', 'Doğum ve askerlik borçlanmasında ödenecek tutarı gün sayısı ve prim oranına göre hesaplayın.', 'calendar', 'planned', 0, 0, 70],
    [2, 'emeklilik-hesaplama', '', 'Emeklilik Yaşı ve Prim Günü Hesaplama', 'Ne Zaman Emekli Olurum', 'İşe giriş tarihinize ve prim gününüze göre ne zaman emekli olursunuz, kaç gün priminiz eksik?', 'user', 'planned', 0, 0, 80],
    [2, 'sgk-tesvik-hesaplama', '', 'SGK Teşvik Hesaplama', 'SGK Teşvikleri', 'İşveren SGK prim teşviklerinin (5 puan, 6111 vb.) aylık tutarı.', 'percent', 'planned', 0, 0, 90],
    [2, 'emekli-maasi-hesaplama', '', 'Emekli Maaşı Hesaplama', 'Emekli Maaşı', 'Prim gününe ve kazançlara göre emekli olunca bağlanacak aylık maaş tutarı.', 'wallet', 'planned', 0, 0, 28],
    [1, 'deger-artis-kazanci-hesaplama', '', 'Değer Artış Kazancı Vergisi Hesaplama', 'Değer Artış Kazancı', 'Gayrimenkulü beş yıl dolmadan satanlar için Yİ-ÜFE endekslemeli değer artış kazancı ve vergisi.', 'chart', 'planned', 0, 0, 80],
    // Modüller app/tools/<modül>/ altında; durum ve aktiflik meta.php'den gelir.
    [6, 'e-fatura-e-arsiv-zorunluluk-kontrolu', 'efaturazorunluluk', 'e-Fatura ve e-Arşiv Zorunluluk Kontrolü', 'e-Fatura Zorunluluğu', 'Hasılatınıza, defter türünüze ve faaliyetinize göre e-Fatura, e-Arşiv ya da e-SMM\'ye ne zaman geçmeniz gerekir?', 'invoice', 'planned', 0, 0, 30],
    [2, 'isveren-maliyeti-hesaplama', 'isverenmaliyeti', 'İşveren Maliyeti Hesaplama', 'İşveren Maliyeti', 'Brüt ya da net ücretten SGK ve işsizlik işveren payları, Hazine teşviki ve bir çalışanın toplam işveren maliyeti.', 'users', 'planned', 0, 0, 110],
    [2, 'sgk-primi-hesaplama', 'sgkprimi', 'SGK Primi Hesaplama', 'SGK Primi', 'Brüt ücret ve gün sayısına göre işçi ve işveren SGK primlerini, prime esas kazanç sınırlarıyla hesaplayın.', 'users', 'planned', 0, 0, 120],
    [2, 'bag-kur-primi-hesaplama', 'bagkurprimi', 'Bağ-Kur Primi Hesaplama', 'Bağ-Kur Primi', 'Seçtiğiniz prime esas kazanca göre aylık Bağ-Kur (4/b) primini, 5 puanlık indirimle birlikte hesaplayın.', 'wallet', 'planned', 0, 0, 130],
    [2, 'memur-maas-zammi-hesaplama', 'memurzam', 'Memur Maaş Zammı Hesaplama', 'Memur Zammı', 'Toplu sözleşme zammı ve enflasyon farkından sonra memur maaşının yeni dönemdeki tutarı.', 'wallet', 'planned', 0, 0, 140],
    [2, 'emekli-zammi-hesaplama', 'emeklizam', 'Emekli Zammı Hesaplama', 'Emekli Zammı', 'SSK ve Bağ-Kur emekli aylığınızın Ocak ve Temmuz artışından sonraki tutarını hesaplayın.', 'wallet', 'planned', 0, 0, 150],
    [5, 'kira-artis-orani-hesaplama', 'kiraartis', 'Kira Artış Oranı Hesaplama', 'Kira Artış Oranı', 'TÜFE 12 aylık ortalamaya göre yasal kira artış sınırını ve yeni kira bedelini ay ay hesaplayın.', 'home', 'beta', 1, 1, 15],
    [1, 'kira-geliri-vergisi-hesaplama', 'kirageliri', 'Kira Geliri Vergisi Hesaplama', 'Kira Geliri Vergisi', 'Konut ve işyeri kira gelirinde istisna ve gider düşüldükten sonra çıkan gelir vergisi.', 'home', 'beta', 1, 0, 65],
    [1, 'kurumlar-vergisi-hesaplama', 'kurumlarvergisi', 'Kurumlar Vergisi Hesaplama', 'Kurumlar Vergisi', 'Ticari kârdan matrahı, %25 kurumlar vergisini, asgari kurumlar vergisini ve ödenecek tutarı hesaplayın.', 'chart', 'beta', 1, 0, 68],
    [2, 'yillik-izin-hesaplama', 'yillikizin', 'Yıllık İzin Hesaplama', 'Yıllık İzin', 'Kaç gün yıllık izin hakkınız var, izin bitince hangi gün işe dönülür, kullanılmayan iznin ücreti ne kadar?', 'calendar', 'live', 1, 0, 45],
    [2, 'issizlik-maasi-hesaplama', 'issizlik', 'İşsizlik Maaşı Hesaplama', 'İşsizlik Maaşı', 'Son 4 ayın brüt kazancı ve son 3 yıldaki prim gününe göre işsizlik maaşı hakkı var mı, kaç gün sürer, ayda ne kadar yatar?', 'wallet', 'live', 1, 0, 27],
    [1, 'gecici-vergi-hesaplama', 'gecicivergi', 'Geçici Vergi Hesaplama', 'Geçici Vergi', 'Kümülatif dönem kârından gerçek kişi (%15) ve kurumlar (%25/%30) için geçici vergiyi bulur; asgari kurumlar vergisi kontrolünü ve son ödeme günlerini ekler.', 'calendar', 'beta', 1, 0, 69],
    [1, 'kar-dagitimi-hesaplama', 'kardagitimi', 'Kâr Dağıtımı ve Temettü Stopajı Hesaplama', 'Kâr Dağıtımı / Temettü', 'Temettü dağıtımında dağıtılabilir kâr, birinci ve ikinci tertip yedek akçe, %15 kâr payı stopajı ve gerçek kişi ortağın yıllık beyanı.', 'chart', 'beta', 1, 0, 999],
    [1, 'binek-oto-gider-kisitlamasi-hesaplama', 'binekoto', 'Binek Oto Gider Kısıtlaması Hesaplama', 'Binek Oto Gider Kısıtlaması', 'Şirket aracı binek otomobilse kira, ÖTV-KDV, amortisman ve cari giderlerde gider yazılabilen tutar ve KKEG, 2020–2026 sınırlarıyla.', 'calc', 'live', 1, 0, 999],
    [4, 'yeniden-degerleme-hesaplama', 'yenidendegerleme', 'Yeniden Değerleme Hesaplama (VUK mük. 298/Ç)', 'Yeniden Değerleme', 'Amortismana tabi kıymetlerin VUK mük. 298/Ç yeniden değerlemesinde yeni brüt değer, birikmiş amortisman, özel fona alınacak değer artışı ve yeni amortisman tutarı.', 'layers', 'live', 1, 0, 999],
    [3, 'pismanlik-zammi-hesaplama', 'pismanlik', 'Pişmanlık Zammı ve Gecikme Faizi Hesaplama', 'Pişmanlık Zammı / Gecikme Faizi', 'Pişmanlıkla verilen beyannamede pişmanlık zammı (VUK md. 371), ikmalen ya da re\'sen tarhiyatta gecikme faizi (VUK md. 112); her ay kendi oranıyla.', 'clock', 'live', 1, 0, 999],
    [3, 'yasal-faiz-hesaplama', 'yasalfaiz', 'Yasal Faiz ve Ticari Temerrüt Faizi Hesaplama', 'Yasal ve Ticari Faiz', 'Yasal (kanuni) faiz, ticari temerrüt (avans) faizi ve TTK 1530 geç ödeme faizi; oran değiştikçe dönem dönem.', 'percent', 'live', 1, 0, 20],
    [1, 'mtv-hesaplama', 'mtv', 'MTV Hesaplama (Motorlu Taşıtlar Vergisi)', 'MTV Hesaplama', 'Taşıtın türü, motor hacmi, yaşı ve değerine göre motorlu taşıtlar vergisi (MTV): yıllık tutar ve taksit başına ödeme.', 'calc', 'planned', 0, 0, 12],
    [3, 'faiz-hesaplama', 'faiz', 'Basit ve Bileşik Faiz Hesaplama', 'Basit / Bileşik Faiz', 'Anapara, yıllık oran ve süreden basit faizi (365 veya 360 gün esası) ve aylık, üç aylık ya da yıllık kapitalizasyonlu bileşik faizi bulur, istenirse stopajı düşer.', 'percent', 'live', 1, 0, 999],
    [4, 'reeskont-hesaplama', 'reeskont', 'Reeskont Hesaplama (İç ve Dış İskonto)', 'Reeskont', 'Vadesi gelmemiş alacak ve borç senetlerinin reeskontunu VUK 281 ve 285\'e göre iç ya da dış iskontoyla yapar; TCMB oranını ve kaydı gösterir.', 'layers', 'live', 1, 0, 999],
    [4, 'kur-farki-hesaplama', 'kurfarki', 'Kur Farkı Hesaplama (Kur Farkı Faturası ve KDV)', 'Kur Farkı', 'Dövizli alacak tahsil edildiğinde ya da borç ödendiğinde lehte/aleyhte kur farkı, kur farkı faturasının matrahı ve KDV\'si; dönem sonu değerleme farkı ve 646/656 kayıtları.', 'bank', 'live', 1, 0, 999],
    [5, 'iskonto-hesaplama', 'iskonto', 'İskonto Hesaplama', 'İskonto', 'Liste fiyatına tek veya zincir iskonto uygulayın; etkin iskonto oranını, KDV dahil tutarı ve hedef fiyat için gereken iskontoyu bulun.', 'percent', 'live', 1, 0, 999],
    [5, 'yuzde-hesaplama', 'yuzde', 'Yüzde Hesaplama', 'Yüzde', 'Bir sayının yüzdesi, iki sayının oranı, yüzde artış ve azalış, yüzde ekleme ve çıkarma, indirim öncesi asıl değer.', 'percent', 'live', 1, 0, 999],
    [5, 'vade-farki-hesaplama', 'vadefarki', 'Vade Farkı Hesaplama', 'Vade Farkı', 'Geç ödenen fatura veya vadeli satış için gün sayısına göre vade farkını, KDV\'sini ve vade farkı faturası tutarlarını hesaplayın.', 'clock', 'live', 1, 0, 999],
    [5, 'smmm-ucret-tarifesi-hesaplama', 'smmmucret', 'SMMM Ücret Tarifesi Hesaplama', 'SMMM Ücret Tarifesi', '2026 asgari ücret tarifesine göre il grubu, mükellef türü ve işçi sayısından aylık asgari defter tutma ücretini, KDV ve stopajıyla hesaplayın.', 'book', 'beta', 1, 0, 999],
    [1, 'emlak-vergisi-hesaplama', 'emlak', 'Emlak Vergisi Hesaplama', 'Emlak Vergisi', 'Konut, işyeri, arsa ve arazinin yıllık emlak vergisi; büyükşehir oranı, hisse, 2026 artış sınırı ve tek konut muafiyeti dahil.', 'bank', 'live', 1, 0, 75],
    [2, 'yemek-ve-yol-istisnasi-hesaplama', 'yemekyol', 'Yemek ve Yol İstisnası Hesaplama', 'Yemek ve Yol İstisnası', 'Yemek kartı, nakit yemek ve yol yardımında 2026 gelir vergisi ve SGK istisnası, ücrete eklenecek tutar ve damga vergisi.', 'wallet', 'beta', 1, 0, 95],
    // Ad/açıklama/durum araç meta.php'sinden --sync ile güncellenir
    [1, 'asgari-kurumlar-vergisi-hesaplama', 'asgarikv', 'Asgari Kurumlar Vergisi Hesaplama', 'Asgari Kurumlar Vergisi', 'Ticari bilanço kârı, KKEG ve indirilemeyen istisnalara göre asgari kurumlar vergisini kurumlar vergisiyle karşılaştırın.', 'percent', 'beta', 1, 0, 27],
    [4, 'finansman-gider-kisitlamasi-hesaplama', 'fgk', 'Finansman Gider Kısıtlaması Hesaplama', 'Finansman Gider Kısıtlaması', 'Yabancı kaynağın öz kaynağı aşan kısmına isabet eden finansman giderlerinin KKEG tutarını hesaplayın.', 'layers', 'beta', 1, 0, 45],
    [4, 'gecmis-yil-zarari-mahsubu', 'gyzarar', 'Geçmiş Yıl Zararı Mahsubu Hesaplama', 'Geçmiş Yıl Zararı Mahsubu', 'Beş yıllık süre içindeki geçmiş yıl zararlarını kâra mahsup eder, kalan devreden zararı yıl yıl gösterir.', 'layers', 'beta', 1, 0, 50],
    [4, 'kidem-tazminati-karsiligi-hesaplama', 'kidemkarsilik', 'Kıdem Tazminatı Karşılığı Hesaplama', 'Kıdem Tazminatı Karşılığı', 'Çalışanlar için dönem sonu kıdem tazminatı karşılığını tavan, kıdem ve basit iskonto varsayımıyla hesaplayın.', 'users', 'beta', 1, 0, 55],
    [4, 'doviz-degerleme-hesaplama', 'dovizdegerleme', 'Döviz Değerleme Hesaplama (Dönem Sonu)', 'Döviz Değerleme', 'Dövizli hesapların dönem sonu değerlemesinde kur farkını hesap hesap bulun ve 646/656 kayıtlarını çıkarın.', 'bank', 'beta', 1, 0, 32],
    [1, 'toplu-kdv-hesaplama', 'toplukdv', 'Toplu KDV Hesaplama (Fiyat Listesi)', 'Toplu KDV', 'Fiyat listesini Excel\'den yapıştırdığınızda her satırın KDV hariç, KDV ve KDV dahil tutarı tek seferde çıkar.', 'percent', 'beta', 1, 0, 16],
    [5, 'noter-ucreti-hesaplama', 'noter', 'Noter Ücreti Hesaplama', 'Noter Ücreti', 'Satış vaadi, araç satışı, vekâletname ya da onay için noterde ödenecek ücret, 2026 ücret tarifesiyle.', 'book', 'beta', 1, 0, 70],
    [1, 'harc-hesaplama', 'harc', 'Harç Hesaplama (Pasaport, Ehliyet, Kimlik)', 'Harç Hesaplama', 'Pasaport, ehliyet ve kimlik kartı bedelleri, yurt dışından getirilen telefonun IMEI kayıt harcı ve yurt dışı çıkış harcı; 2026 tutarları.', 'receipt', 'beta', 1, 0, 82],
    [3, 'kredi-karti-gecikme-faizi-hesaplama', 'kredikarti', 'Kredi Kartı Gecikme Faizi Hesaplama', 'Kredi Kartı Gecikme Faizi', 'Kredi kartı borcunda asgari ödeme, akdi ve gecikme faizini TCMB azami oranları ve vergilerle hesaplayın.', 'clock', 'beta', 1, 0, 45],
    [6, 'proforma-fatura', 'proforma', 'Proforma Fatura Hazırlama', 'Proforma Fatura', 'Kalemleri, KDV ve iskontoyu girerek yazdırılabilir proforma fatura hazırlayın; bilgiler sunucuya gönderilmez.', 'invoice', 'beta', 1, 0, 50],
    [6, 'fatura-iptal-suresi', 'faturaiptal', 'Fatura İptal ve İtiraz Süresi Hesaplama', 'Fatura İptal Süresi', 'Hatalı fatura geldiğinde e-Arşiv iptali, e-Fatura itirazı ve TTK 21 itirazı için son gün, fatura tarihine göre.', 'calendar', 'beta', 1, 0, 55],
    [1, 'esnaf-muafiyeti-kontrol', 'esnafmuaf', 'Esnaf Muaflığı ve Basit Usul Kontrolü', 'Esnaf Muaflığı Kontrolü', 'Faaliyetinize ve hasılatınıza göre esnaf muaflığından mı, basit usulden mi yararlanırsınız, yoksa gerçek usule mi girersiniz?', 'shield', 'beta', 1, 0, 97],
    [2, 'huzur-hakki-hesaplama', 'huzurhakki', 'Huzur Hakkı Hesaplama', 'Huzur Hakkı', 'Yönetim kurulu üyesine ödenen huzur hakkından kesilen vergiler, SGK primi ve kalan net tutar.', 'users', 'live', 1, 0, 120],
    [7, 'vergi-dairesi-kodlari', 'vergidairesi', 'Vergi Dairesi Kodları', 'Vergi Dairesi Kodları', 'İl, ad veya kod ile arayarak vergi dairesi kodlarını GİB resmî listesinden bulun.', 'search', 'beta', 1, 0, 80],
    [2, 'sgk-isten-cikis-kodlari', 'sgkcikis', 'SGK İşten Çıkış Kodları', 'SGK Çıkış Kodları', 'SGK işten ayrılış (çıkış) kodlarını, anlamlarını ve kıdem, ihbar, işsizlik maaşı haklarına etkisini arayın.', 'search', 'beta', 1, 0, 125],
    // Ad/açıklama/durum araç meta.php'sinden --sync ile güncellenir
    [1, 'tapu-harci-hesaplama', 'tapuharci', 'Tapu Harcı Hesaplama', 'Tapu Harcı', 'Satış bedeli ve emlak vergisi değerine göre alıcı ve satıcının tapu harcını, döner sermaye ücretini ve toplam tapu masrafını hesaplayın.', 'bank', 'beta', 1, 0, 80],
    [5, 'gun-hesaplama', 'gunfarki', 'Tarih ve Gün Farkı Hesaplama', 'Gün Farkı', 'İki tarih arasındaki gün, hafta, ay ve yıl farkını bulun; bir tarihe gün, hafta, ay veya yıl ekleyip çıkarın.', 'calendar', 'beta', 1, 0, 50],
    [5, 'zam-hesaplama', 'zam', 'Zam ve İndirim Hesaplama', 'Zam / İndirim', 'Fiyat veya maaşa bir ya da birden çok ardışık zam veya indirim uygulayın, iki fiyat arasındaki zam oranını ve zamlı fiyattan eski fiyatı bulun.', 'percent', 'beta', 1, 0, 55],
    [3, 'mevduat-faizi-hesaplama', 'mevduat', 'Mevduat Faizi Hesaplama', 'Mevduat Faizi', 'Vadeli mevduatın brüt faizinden vadeye göre stopajı keser; net faizi, vade sonu tutarını ve yıllık net getiriyi verir.', 'percent', 'beta', 1, 0, 30],
    [3, 'kredi-hesaplama', 'kredi', 'Kredi Hesaplama ve Ödeme Planı', 'Kredi Hesaplama', 'Eşit taksitli, eşit anaparalı ya da balon ödemeli kredinin taksitlerini, KKDF ve BSMV dahil toplam geri ödemesini ve ay ay ödeme planını çıkarın.', 'bank', 'beta', 1, 0, 35],
    [1, 'degerli-konut-vergisi-hesaplama', 'degerlikonut', 'Değerli Konut Vergisi Hesaplama', 'Değerli Konut Vergisi', 'Konutunuz emlak vergi değerine göre değerli konut vergisine giriyor mu, giriyorsa dilim dilim ne kadar?', 'bank', 'beta', 1, 0, 76],
    [1, 'veraset-ve-intikal-vergisi-hesaplama', 'veraset', 'Veraset ve İntikal Vergisi Hesaplama', 'Veraset ve İntikal', 'Miras ve bağışta istisnaları düşer, kalan tutara veraset ve intikal vergisi tarifesini uygular.', 'users', 'beta', 1, 0, 85],
    [1, 'vergi-cezasi-hesaplama', 'vergicezasi', 'Vergi Cezası Hesaplama', 'Vergi Cezası', 'Vergi ziyaı cezası ile usulsüzlük ve özel usulsüzlük cezalarını, indirim ve uzlaşma seçenekleriyle hesaplayın.', 'shield', 'beta', 1, 0, 90],
    [1, 'otv-hesaplama', 'otv', 'ÖTV Hesaplama (Binek Araç)', 'ÖTV Hesaplama', 'Vergisiz fiyatı belli bir binek otomobilin ÖTV\'si, KDV\'si ve anahtar teslim fiyatı.', 'calc', 'live', 1, 0, 95],
    [2, 'resmi-tatil-mesaisi-hesaplama', 'tatilmesai', 'Resmî Tatil ve Bayram Mesaisi Hesaplama', 'Bayram Mesaisi', 'Bayramda ya da resmî tatilde çalıştıysanız her gün için ödenecek ek ücretin brüt ve net tutarı.', 'calendar', 'beta', 1, 0, 100],
    [2, 'rapor-parasi-hesaplama', 'raporparasi', 'Rapor Parası Hesaplama (Geçici İş Göremezlik)', 'Rapor Parası', 'Hastalık, iş kazası ya da analık raporunda SGK\'nın ödeyeceği rapor parası (geçici iş göremezlik ödeneği) tutarı.', 'users', 'beta', 1, 0, 105],
    [2, 'harcirah-hesaplama', 'harcirah', 'Harcırah Hesaplama', 'Harcırah', 'Yurt içi geçici görevde gündelik, yol ve konaklama giderlerini 2026 tutarlarıyla hesaplayın.', 'briefcase', 'beta', 1, 0, 110],
    [2, 'kisa-calisma-odenegi-hesaplama', 'kisacalisma', 'Kısa Çalışma Ödeneği Hesaplama', 'Kısa Çalışma Ödeneği', 'Kısa çalışma döneminde işçiye ödenecek ödeneği günlük brüt kazanç ve tavan sınırıyla bulur.', 'users', 'beta', 1, 0, 115],
    [6, 'mustahsil-makbuzu-hesaplama', 'mustahsil', 'Müstahsil Makbuzu Hesaplama', 'Müstahsil Makbuzu', 'Çiftçiden yapılan alımlarda müstahsil makbuzu stopajı, SGK kesintisi ve borsa tescil ücreti.', 'receipt', 'beta', 1, 0, 45],
    [1, 'tevkifat-kodu-bul', 'tevkifatkodu', 'KDV Tevkifat Kodu Bulma', 'Tevkifat Kodu Bul', 'İş veya hizmet türüne göre e-faturada kullanılacak KDV tevkifat kodunu ve oranını bulun.', 'search', 'beta', 1, 0, 26],
    [4, 'enflasyon-duzeltmesi-katsayisi', 'enflasyonkatsayi', 'Enflasyon Düzeltmesi Katsayısı Hesaplama', 'Enflasyon Katsayısı', 'Parasal olmayan kıymetlerin enflasyon düzeltme katsayısını Yİ-ÜFE endekslerinden bulur, düzeltilmiş tutarı verir.', 'layers', 'beta', 1, 0, 35],
    [5, 'basabas-noktasi-hesaplama', 'basabas', 'Başabaş Noktası Hesaplama', 'Başabaş Noktası', 'Sabit gider, birim satış fiyatı ve değişken maliyete göre başabaş satış miktarını ve tutarını hesaplayın.', 'briefcase', 'beta', 1, 0, 65],
    [3, 'kredi-erken-kapama-hesaplama', 'erkenkapama', 'Kredi Erken Kapama Hesaplama', 'Erken Kapama', 'Tüketici ya da konut kredisinde erken kapama tutarı ve faizden yapılacak indirim.', 'bank', 'beta', 1, 0, 40],
    [6, 'gider-pusulasi-hesaplama', 'giderpusulasi', 'Gider Pusulası Hesaplama', 'Gider Pusulası', 'Esnaf muafından, mükellef olmayandan ya da çiftçiden alım yaptığınızda gider pusulasındaki GVK 94 stopajı, brütten nete ve netten brüte.', 'receipt', 'live', 1, 0, 40],
    // İkinci araç paketi: ad, etiket, açıklama ve durum meta.php'den ezilir
    [1, 'engellilik-indirimi-hesaplama', 'engelli', 'Engellilik İndirimi Hesaplama', 'Engellilik İndirimi', 'Engellilik indiriminin (GVK 31) 1., 2. ya da 3. derecede maaşın gelir vergisini ayda ve yılda azalttığı tutar.', 'percent', 'live', 1, 0, 999],
    [1, 'ucret-geliri-beyan-kontrolu', 'ucretbeyan', 'Ücret Geliri Beyan Kontrolü', 'Ücret Beyan Kontrolü', 'Birden fazla işverenden ücret aldıysanız GVK 86/1-b sınırlarına göre yıllık beyanname vermeniz gerekir mi?', 'briefcase', 'live', 1, 0, 999],
    [1, 'stopaj-hesaplama', 'stopaj', 'Stopaj Hesaplama', 'Stopaj (GVK 94)', 'Serbest meslek, kira, telif, inşaat hakedişi, kâr payı ve internet reklam ödemelerinde gelir vergisi stopajı; brütten nete ve netten brüte.', 'percent', 'live', 1, 0, 13],
    [2, 'bes-devlet-katkisi-hesaplama', 'besdevlet', 'BES Devlet Katkısı Hesaplama', 'BES Devlet Katkısı', 'Bireysel emeklilikte ödenen katkı payından yıllık devlet katkısını bulur; asgari ücrete bağlı üst sınırı ve devreden tutarı ay ay gösterir.', 'calculator', 'live', 1, 0, 999],
    [3, 'adat-hesaplama', 'adat', 'Adat Hesaplama', 'Adat (Cari Hesap Faizi)', 'Cari hesaba faiz yürütülecekse yapıştırılan hareketlerden borç ve alacak adatları, net faiz, adat cetveli ve KDV\'li faiz faturası.', 'clock', 'live', 1, 0, 999],
    [4, 'stok-maliyeti-hesaplama', 'stokmaliyet', 'Stok Maliyeti Hesaplama (Ortalama Maliyet / FIFO)', 'Stok Maliyeti (FIFO)', 'Stok hareketlerinden FIFO, hareketli ortalama ve dönem sonu ortalama yöntemleriyle satılan malın maliyetini ve dönem sonu stok değerini çıkarır.', 'layers', 'live', 1, 0, 999],
    [4, 'pesin-gider-dagitimi-hesaplama', 'pesingider', 'Peşin Gider Dağıtımı Hesaplama', 'Peşin Gider Dağıtımı', 'Peşin ödenen giderlerin ve peşin tahsil edilen gelirlerin aylara dağılımı; 180/280 (380/480) ayrımı ve yevmiye kayıtları.', 'calendar', 'live', 1, 0, 999],
    [5, 'net-bugunku-deger-hesaplama', 'nbd', 'Net Bugünkü Değer ve İç Verim Oranı Hesaplama', 'NBD ve İVO', 'Yatırım projelerinin net bugünkü değerini, iç verim oranını, geri ödeme sürelerini ve kârlılık endeksini nakit akışlarından hesaplayın.', 'briefcase', 'live', 1, 0, 999],
    // Yeni araçlar Y1 — beta
    [5, 'enflasyon-hesaplama', 'enflasyon', 'Enflasyon Hesaplama (TÜFE ile Paranın Bugünkü Değeri)', 'Enflasyon Hesaplama', 'Geçmişteki bir tutarın bugünkü değerini TÜFE ya da Yİ-ÜFE endeksiyle bulun; dönem enflasyonu, alım gücü kaybı ve zam ya da getirinin reel karşılığı.', 'percent', 'live', 1, 0, 70],
    [1, 'kdv-beyannamesi-hesaplama', 'kdvbeyan', 'KDV Beyannamesi Hesaplama (Ödenecek ve Devreden KDV)', 'KDV Beyannamesi', 'Satış matrahları, tevkifatlı satışlar ve indirilecek KDV\'ye göre 1 No.lu KDV beyannamesinde ödenecek mi, devreden KDV mi çıkıyor?', 'percent', 'live', 1, 0, 15],
    [1, 'defter-tutma-usulu-tespiti', 'defterusulu', 'Defter Tutma Usulü ve Sınıf Tespiti', 'Defter Tutma Usulü', 'Yıllık alış, satış ve hasılata göre VUK 177 hadleri aşıldı mı, bilanço esasına geçiş ya da işletme hesabına dönüş ne zaman?', 'book', 'live', 1, 0, 95],
    [2, 'saatlik-ucret-hesaplama', 'saatlikucret', 'Saatlik ve Günlük Ücret Hesaplama', 'Saatlik Ücret', 'Aylık brüt ya da net maaşı 225 saate bölerek saatlik, günlük ve haftalık ücreti bulur; saat ücretinden aylığa da çevirir.', 'clock', 'live', 1, 0, 90],
    [4, 'finansal-oran-analizi', 'finansaloran', 'Finansal Oran Analizi (Cari Oran, Özkaynak, İhale Yeterliği)', 'Finansal Oran Analizi', 'Bilançodan KİK ihale yeterlik kriterleri, vergi ve SGK tecilinde likidite oranı; cari oran, asit-test, devir hızı ve kârlılık oranları.', 'layers', 'live', 1, 0, 80],
    [5, 'pazaryeri-kar-hesaplama', 'pazaryeri', 'Pazaryeri Komisyon ve E-ticaret Kâr Hesaplama', 'Pazaryeri Kâr', 'Pazaryerinde satarken komisyon, kargo, KDV ve %1 e-ticaret stopajından sonra kalan birim kâr ve hesaba geçen tutar; hedef kârdan satış fiyatı.', 'briefcase', 'live', 1, 0, 75],
    [1, 'gumruk-vergisi-hesaplama', 'gumruk', 'Gümrük Vergisi ve İthalat Maliyeti Hesaplama', 'Gümrük Vergisi', 'İthalatta CIF kıymetten başlayarak gümrük vergisi, İGV, KKDF, ÖTV ve KDV matrahı kalem kalem; posta, hızlı kargo ve reçeteli ilaç gönderileri dahil.', 'percent', 'live', 1, 0, 96],
    [2, 'isten-cikis-hesaplama', 'istencikis', 'İşten Çıkış Hesaplama (Kıdem, İhbar, İzin, Son Maaş)', 'İşten Çıkış Hakları', 'İşten ayrılırken ödenecek kıdem ve ihbar tazminatı, kullanılmamış izin ücreti ve son ay maaşı tek hesapta; brüt, net ve SGK ile vergi kesintileriyle.', 'users', 'live', 1, 0, 25],
    [2, 'dogum-izni-hesaplama', 'dogumizni', 'Doğum İzni Hesaplama', 'Doğum İzni', 'Doğum izni ne zaman başlar, ne zaman biter, işe hangi gün dönülür (8+16 hafta; erken doğum ve çoğul gebelik dahil)?', 'users', 'live', 1, 0, 92],
    [2, 'emekli-ikramiyesi-hesaplama', 'emekliikramiye', 'Memur (4/c) Emekli İkramiyesi Hesaplama', 'Emekli İkramiyesi', 'Derece, kademe, ek gösterge ve hizmet yılından 2026 katsayılarıyla memur emekli ikramiyesini bulur; beş unsurun dökümünü ve yıllık tutarı verir.', 'users', 'live', 1, 0, 94],
    [2, 'memur-maasi-hesaplama', 'memurmaasi', 'Memur Maaşı Hesaplama', 'Memur Maaşı', 'Derece, kademe, ek gösterge, yan ödeme ve tazminat oranlarından 2026 katsayılarıyla memur maaşı; kalem kalem brüt, vergi, SGK ve net.', 'users', 'beta', 1, 0, 93],
    [2, 'asgari-iscilik-hesaplama', 'asgariiscilik', 'SGK Asgari İşçilik Hesaplama (İnşaat)', 'Asgari İşçilik', 'Özel bina inşaatı ve ihale işlerinde SGK asgari işçilik tutarını, eksik işçilik farkını ve fark primini 2026 ÇŞB birim maliyetleriyle hesaplayın.', 'users', 'live', 1, 0, 96],
    [8, 'dava-harci-hesaplama', 'davaharci', 'Dava Harcı Hesaplama (Peşin, Karar, Islah, İstinaf, Temyiz)', 'Dava Harcı', 'Dava değerinden başvurma ve peşin harç, gider avansı, ıslah harcı, karar sonrası bakiye ile istinaf ve temyiz harçları; 2026 tarifesi.', 'scale', 'live', 1, 0, 10],
    [8, 'vekalet-ucreti-hesaplama', 'vekalet', 'Vekalet Ücreti Hesaplama (Avukatlık Asgari Ücret Tarifesi)', 'Vekalet Ücreti', 'Avukatlık Asgari Ücret Tarifesi ile dava, kira, tahliye ve icra takibinde nispi ve maktu vekalet ücretini karar tarihindeki tarifeye göre hesaplayın.', 'scale', 'live', 1, 0, 20],
    [8, 'icra-masrafi-hesaplama', 'icramasrafi', 'İcra Takibi Masraf ve Harç Hesaplama', 'İcra Masrafı', 'İcra takibi açarken ve tahsilde ödenecek başvurma ve peşin harç, vekalet suret harcı, tebligat, tahsil ve cezaevi harcı ile icra vekalet ücreti; 2026 tarifesi.', 'scale', 'live', 1, 0, 30],
    // Yeni araçlar Y2 — beta (denetimden sonra live)
    [1, 'kambiyo-vergisi-hesaplama', 'kambiyo', 'Kambiyo Vergisi Hesaplama (Döviz ve Altın Alımı BSMV)', 'Kambiyo Vergisi', 'Bankadan döviz alırken kesilen binde 2 kambiyo vergisi (BSMV), ödenecek toplam ve TL bütçeyle alınabilecek döviz miktarı.', 'percent', 'live', 1, 0, 97],
    [1, 'konaklama-vergisi-hesaplama', 'konaklama', 'Konaklama Vergisi Hesaplama', 'Konaklama Vergisi', 'Otel ve pansiyon faturasında hizmet tarihindeki oranla (%1 veya %2) konaklama vergisi, KDV ve fatura toplamı; KDV dahil tutardan ayrıştırma.', 'percent', 'live', 1, 0, 98],
    [1, 'kdv2-sorumlu-sifatiyla-hesaplama', 'kdv2', 'Sorumlu Sıfatıyla KDV (KDV-2) ve Yurt Dışı Hizmet Stopajı Hesaplama', 'KDV-2 Hesaplama', 'Yurt dışındaki bir firmadan hizmet aldığınızda sorumlu sıfatıyla ödenecek KDV-2 ve dar mükellef stopajı; net ödeme sözleşmesinde brüte çevirme.', 'percent', 'live', 1, 0, 16],
    [1, 'e-tebligat-sure-hesaplama', 'etebligat', 'e-Tebligat Tebliğ Tarihi ve Süre Hesaplama', 'e-Tebligat Süresi', 'e-Tebligat hangi gün tebliğ edilmiş sayılır (iletimi izleyen 5. gün), dava, uzlaşma, ceza indirimi ve ödeme emri süreleri ne zaman biter?', 'calendar', 'live', 1, 0, 99],
    [3, 'menkul-kiymet-getiri-hesaplama', 'menkulkiymet', 'Menkul Kıymet Getirisi ve Stopaj Hesaplama (Repo, Bono, Eurobond, Fon)', 'Menkul Kıymet Getirisi', 'Repo, hazine bonosu, tahvil, yatırım fonu ve eurobond getirisinde iktisap tarihine göre stopaj oranı, kesinti ve net getiri.', 'chart', 'live', 1, 0, 45],
    [1, 'sahis-limited-karsilastirma', 'sahislimited', 'Şahıs mı Limited mi? Vergi Yükü Karşılaştırma', 'Şahıs mı Limited mi', 'Aynı yıllık kârda şahıs işletmesinin gelir vergisi ile limited şirketin kurumlar vergisi, kâr payı stopajı ve ortak beyanı yan yana; Bağ-Kur dahil.', 'briefcase', 'live', 1, 0, 100],
    [5, 'emlakci-komisyonu-hesaplama', 'emlakci', 'Emlakçı Komisyonu Hesaplama', 'Emlakçı Komisyonu', 'Emlakçı komisyonu: satışta bedelin %4\'ü, kiralamada bir aylık kira sınırıyla hizmet bedeli, KDV\'si ve taraflara düşen pay.', 'home', 'live', 1, 0, 80],
    [5, 'sermaye-artirimi-hesaplama', 'sermayeartirimi', 'Sermaye Artırımı Masrafı Hesaplama', 'Sermaye Artırımı', 'Limited ve anonim şirkette sermaye artırımının Rekabet Kurumu payını, harç ve damga istisnasını, oda ve ilan ücretleriyle toplam masrafı hesaplayın.', 'briefcase', 'live', 1, 0, 85],
    [5, 'desi-hesaplama', 'desi', 'Desi Hesaplama (Kargo Hacim Ağırlığı)', 'Desi Hesaplama', 'Koli ölçülerinden desi ve hacimsel ağırlığı çıkarır, gerçek ağırlıkla karşılaştırıp kargo ücretine esas değeri gösterir.', 'calc', 'live', 1, 0, 90],
    [3, 'leasing-kredi-karsilastirma', 'leasing', 'Leasing mi Kredi mi? Maliyet Karşılaştırma', 'Leasing mi Kredi mi', 'KDV, BSMV, KKDF ve paranın zaman değeri hesaba katılarak leasing ile banka kredisinin maliyet karşılaştırması.', 'bank', 'live', 1, 0, 46],
    [2, 'gss-primi-hesaplama', 'gssprimi', 'GSS Primi Hesaplama (Genel Sağlık Sigortası)', 'GSS Primi', 'Başka bir sigortası olmayıp GSS primini kendisi ödeyenler (5510 md. 60/1-g) için asgari ücret ve %6 oranla aylık ve dönemlik prim; gelir testi ön değerlendirmesi.', 'users', 'live', 1, 0, 97],
    [2, 'mazeret-izni-hesaplama', 'mazeretizni', 'Mazeret İzni Hesaplama', 'Mazeret İzni', 'Evlilik, ölüm, babalık ya da engelli çocuk izni işçide (4857) ve memurda (657) kaç gün, işe hangi gün dönülür?', 'calendar', 'live', 1, 0, 98],
    [5, 'ymm-tasdik-ucreti-hesaplama', 'ymmtasdik', 'YMM Tasdik Ücreti Hesaplama (Tam Tasdik ve KDV İadesi)', 'YMM Tasdik Ücreti', '2026 YMM asgari ücret tarifesine göre tam tasdik ve KDV iade tasdik ücreti; dilim dilim, asgari tutar, il grubu indirimi ve KDV ile.', 'receipt', 'live', 1, 0, 101],
    [5, 'defter-tasdik-ucreti-hesaplama', 'deftertasdik', 'Defter Tasdik Ücreti Hesaplama', 'Defter Tasdik Ücreti', 'Noterde açılış, ara ve kapanış tasdikinin ücreti: defter türü ve sayfa sayısına göre harç, noter ücreti, yazı, onaylama ve KDV.', 'book', 'live', 1, 0, 71],
    [5, 'sirket-kurulus-masrafi-hesaplama', 'sirketkurulus', 'Şirket Kuruluş ve Ticaret Sicili Masrafı Hesaplama', 'Şirket Kuruluş Masrafı', 'Şirket kuruluşunda (limited, anonim, şahıs, kollektif, komandit, kooperatif) ve sonraki tescillerde ticaret sicili harcı, TTSG ilanı ve oda ücretleri.', 'briefcase', 'live', 1, 0, 84],
    [5, 'doviz-cevirici', 'dovizcevirici', 'Döviz Çevirici (TCMB Kuru ile, Tarihe Göre)', 'Döviz Çevirici', 'Tutarı TCMB gösterge kurlarıyla TL\'ye ya da başka bir dövize çevirin; geçmiş bir tarihi, döviz veya efektif alış-satış kurunu seçin.', 'bank', 'live', 1, 0, 20],
];

$earsivContent = <<<'HTML'
<h2>e-Arşiv fatura bu araçla nasıl kesilir?</h2>
<ol>
<li>GİB e-Arşiv Portal kullanıcı kodunuz ve şifrenizle giriş yapın. Bilgileriniz yalnızca bu oturumda kullanılır, kaydedilmez.</li>
<li>"Fatura oluştur" ekranında alıcının VKN veya TCKN'sini yazın; unvan ve vergi dairesi GİB kayıtlarından otomatik gelir.</li>
<li>Mal/hizmet kalemlerini, KDV oranını ve gerekiyorsa tevkifat kodunu girin. Toplamlar anında hesaplanır.</li>
<li>"Oluştur" dediğinizde fatura GİB'de <strong>taslak</strong> olarak açılır. Taslak imzalanmadıkça hukuki sonuç doğurmaz; düzenleyebilir veya silebilirsiniz.</li>
<li>"Belgeler" listesinde taslağı seçip <strong>SMS ile onaylayın</strong>. GİB'de kayıtlı cep telefonunuza gelen şifreyle fatura kesinleşir.</li>
</ol>
<h2>Kimler e-Arşiv fatura düzenler?</h2>
<p>e-Fatura sistemine kayıtlı olmayan alıcılara (nihai tüketiciler ve e-Fatura mükellefi olmayan işletmeler) düzenlenen faturalar e-Arşiv fatura olarak düzenlenir. Portal üzerinden fatura kesebilmek için GİB'den e-Arşiv Portal kullanıcısı olmanız gerekir.</p>
<h2>Güvenlik</h2>
<p>Tarayıcılar GİB portalına doğrudan bağlanamadığı için istekler sunucumuz üzerinden iletilir. Kullanıcı kodunuz ve şifreniz veritabanına, dosyaya veya kayıtlara yazılmaz; GİB'in verdiği oturum anahtarı yalnızca şifrelenmiş olarak oturumunuzda tutulur ve çıkış yaptığınızda ya da 20 dakika işlem yapmadığınızda silinir.</p>
<h2>Yasal dayanak</h2>
<p>213 sayılı Vergi Usul Kanunu md. 242 ve 509 Sıra No.lu VUK Genel Tebliği.</p>
HTML;

$earsivFaq = [
    ['q' => 'GİB şifrem kaydediliyor mu?', 'a' => 'Hayır. Şifreniz yalnızca giriş isteğini GİB\'e iletmek için kullanılır ve hiçbir yere yazılmaz. GİB\'in verdiği oturum anahtarı şifrelenmiş olarak yalnızca tarayıcı oturumunuz süresince tutulur.'],
    ['q' => 'Oluşturduğum fatura hemen geçerli olur mu?', 'a' => 'Hayır. Oluşturulan fatura GİB\'de taslak olarak durur. Belgeler listesinden SMS ile onayladığınızda kesinleşir.'],
    ['q' => 'Onaylanmış faturayı silebilir miyim?', 'a' => 'Onaylanmış fatura silinemez. Alıcıya iptal talebi gönderebilirsiniz; alıcı kabul ederse fatura iptal edilir.'],
    ['q' => 'Faturayı PDF olarak nasıl indiririm?', 'a' => 'Belgeler listesinde "Görüntüle"yi açın ve "Yazdır / PDF" düğmesine basın. Tarayıcının yazdırma penceresinde "PDF olarak kaydet"i seçin.'],
    ['q' => 'Belge listesinde neden en fazla 7 gün sorgulanabiliyor?', 'a' => 'GİB portalı tek sorguda bir haftadan uzun aralığa izin vermiyor; aralık ayrıca aynı ay içinde olmalı.'],
];

$kdvContent = <<<'HTML'
<h2>KDV nasıl hesaplanır?</h2>
<p>Katma değer vergisi, mal ve hizmet bedeline (matraha) oran uygulanarak bulunur. Elinizdeki tutarın KDV hariç mi dahil mi olduğuna göre iki farklı formül kullanılır.</p>
<h2>Formül</h2>
<table>
<thead><tr><th>Girdiğiniz tutar</th><th>Matrah</th><th>KDV</th></tr></thead>
<tbody>
<tr><td>KDV hariç</td><td>Tutar</td><td>Tutar × Oran / 100</td></tr>
<tr><td>KDV dahil</td><td>Tutar / (1 + Oran / 100)</td><td>Tutar − Matrah</td></tr>
</tbody>
</table>
<h2>Örnek hesaplama</h2>
<p><strong>KDV hariç 10.000,00 TL, %20 KDV:</strong> KDV = 10.000,00 × 20 / 100 = <strong>2.000,00 TL</strong>; genel toplam 12.000,00 TL.</p>
<p><strong>KDV dahil 12.000,00 TL, %20 KDV:</strong> Matrah = 12.000,00 / 1,20 = <strong>10.000,00 TL</strong>; KDV = 2.000,00 TL.</p>
<h2>Güncel KDV oranları</h2>
<ul>
<li><strong>%20</strong> — genel oran (çoğu mal ve hizmet).</li>
<li><strong>%10</strong> — bazı gıda ürünleri, tekstil, lokanta hizmetleri gibi (II) sayılı listedekiler.</li>
<li><strong>%1</strong> — temel gıda maddeleri, bazı tarım ürünleri gibi (I) sayılı listedekiler.</li>
</ul>
<p>Oranlar 3065 sayılı KDV Kanunu'nun 28. maddesine dayanarak Cumhurbaşkanı Kararı ile belirlenir. Faturanızda kullanacağınız oranı ürün veya hizmetin listesine göre kontrol edin.</p>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>İskonto varsa KDV, iskonto düşüldükten sonraki tutar üzerinden hesaplanır.</li>
<li>Tevkifatlı işlemlerde KDV'nin bir kısmını alıcı beyan eder; bunun için KDV tevkifatı hesaplamasını kullanın.</li>
<li>Kuruş farklarında faturadaki satır bazlı yuvarlama esas alınır.</li>
</ul>
<h2>Yasal dayanak</h2>
<p>3065 sayılı Katma Değer Vergisi Kanunu md. 20 (matrah) ve md. 28 (oranlar).</p>
HTML;

$kdvFaq = [
    ['q' => 'KDV dahil tutardan KDV nasıl ayrılır?', 'a' => 'KDV dahil tutar (1 + oran/100) değerine bölünerek matrah bulunur. %20 için 1,20\'ye bölün; aradaki fark KDV tutarıdır.'],
    ['q' => 'KDV dahil fiyatı %20 ile çarpıp çıkarmak doğru mu?', 'a' => 'Hayır. 12.000 TL\'nin %20\'si 2.400 TL eder; ancak KDV dahil 12.000 TL içindeki KDV 2.000 TL\'dir. Doğru yöntem 1,20\'ye bölmektir.'],
    ['q' => 'Hangi ürüne hangi KDV oranı uygulanır?', 'a' => 'Ürün ve hizmetler KDV Kanunu\'na ekli (I) ve (II) sayılı listelerde belirtilir. Listelerde olmayanlara genel oran (%20) uygulanır.'],
];

$sgkContent = <<<'HTML'
<h2>SGK borcu tecil ve taksitlendirme nedir?</h2>
<p>Vadesinde ödenemeyen SGK prim borçları (4/a işveren primleri ve 4/b Bağ-Kur primleri dahil), 6183 sayılı Kanun'un 48. maddesine göre borçlunun başvurusu üzerine tecil edilip taksitle ödenebilir. Borç silinmez, gecikme zammı da kaldırılmaz; tecil edilen tutara, tecil tarihinden her taksitin ödeneceği güne kadar <strong>tecil faizi</strong> eklenir.</p>
<p>Bu işlem bir af ya da yapılandırma kanunu değildir; başvuru SGK il/merkez müdürlüğüne yapılır ve ödeme planını SGK onaylar.</p>
<h2>Hesaplama nasıl yapılır?</h2>
<ol>
<li>Toplam borç taksit sayısına bölünür; kuruş farkı son taksite eklenir.</li>
<li>Her taksit için başvuru tarihinden o taksitin ödeme tarihine kadar geçen gün sayısı bulunur.</li>
<li>Her taksitin faizi ayrı ayrı hesaplanır ve ana taksitle birlikte ödenir.</li>
</ol>
<p><code>Tecil faizi = Ana taksit × Yıllık tecil faizi oranı × Gün sayısı / 36.000</code></p>
<h2>Örnek</h2>
<p>50.000 TL borç, 12 taksit, %39 yıllık faiz, başvuru 30.06.2026, ilk taksit 31.07.2026 için aylık ana taksit 4.166,67 TL'dir. İlk taksitin 31 günlük faizi 4.166,67 × 39 × 31 / 36.000 = 139,93 TL'dir; sonraki taksitlerde gün sayısı arttığı için faiz de artar.</p>
<h2>Güncel tecil şartları</h2>
<ul>
<li><strong>Süre:</strong> 7582 sayılı Kanun ile azami tecil süresi 36 aydan 72 aya çıkarıldı. SGK, 2026/15 sayılı Genelge ile likidite oranı 0,51–1,00 olan borçlulara en fazla 36 ay, 0,50 ve altında olanlara en fazla 72 ay süre tanır.</li>
<li><strong>Teminat:</strong> Teminatsız tecil sınırı 10.000.000 TL'dir (11414 sayılı Cumhurbaşkanı Kararı); sınırı aşan kısmın yarısı kadar teminat istenir.</li>
<li><strong>Faiz:</strong> Genel tecil faizi yıllık %39'dur. SGK, 2026/15 sayılı Genelge ile başvurusu ve ilk taksiti 31.08.2026'ya kadar yapılan tecillerde geçici olarak %29 uyguladı.</li>
<li>Taksitlerin ve cari dönem primlerinin aksatılmadan ödenmesi gerekir; aksi halde tecil bozulabilir.</li>
</ul>
<h2>Yasal dayanak</h2>
<p>6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun md. 48 (7582 sayılı Kanunla değişik); 5510 sayılı Kanun md. 88; 11414 sayılı Cumhurbaşkanı Kararı; SGK 2026/15 sayılı Genelge.</p>
HTML;

$sgkFaq = [
    ['q' => 'Tecil ve yapılandırma aynı şey mi?', 'a' => 'Hayır. Yapılandırma özel bir kanunla getirilen ve faiz/zam indirimi içeren bir düzenlemedir. Tecil ise 6183 sayılı Kanun\'a göre her zaman başvurulabilen, borcun tecil faiziyle taksitlendirilmesidir; borç ve gecikme zammı silinmez.'],
    ['q' => 'Bağ-Kur borcum da taksitlendirilebilir mi?', 'a' => '4/b (Bağ-Kur) prim borçları da SGK alacağıdır ve şartlar sağlanırsa tecil ve taksitlendirmeye konu edilebilir.'],
    ['q' => 'Gün sayısına başvuru günü dahil mi?', 'a' => 'Uygulamada farklı hesaplamalar görülebildiği için araçta "Başvuru gününü de gün sayısına kat" seçeneği bulunur. Kesin gün sayısı ve faiz SGK\'nın ödeme planında yer alır.'],
    ['q' => 'Ne zaman teminat istenir?', 'a' => 'Borç, teminatsız tecil sınırını aşıyorsa aşan kısmın yarısı kadar teminat istenir. Sınır ve oran yönetim panelindeki parametrelerden gelir.'],
    ['q' => 'Tecil edilen borç için "borcu yoktur" yazısı alınabilir mi?', 'a' => 'Taksitler ve cari primler düzenli ödendiği sürece tecil edilmiş borç, borç yoktur yazısı ve teşviklerden yararlanma açısından borç sayılmayabilir. Kesin durum SGK kayıtlarına göre belirlenir.'],
];

$toolContent = [
    'e-arsiv-fatura' => [$earsivContent, $earsivFaq],
    'kdv-hesaplama' => [$kdvContent, $kdvFaq],
    'sgk-borcu-taksitlendirme-hesaplama' => [$sgkContent, $sgkFaq],
];

$pages = [
    // hakkimizda: database/content/kurumsal-sayfalar.php (aşağıda yasal metinlerle birlikte eklenir)
    ['editoryal-ilkeler', 'Editoryal İlkeler', '<p>Araçlarımızdaki hesaplamalar şu ilkelerle hazırlanır:</p><ul><li>Her formülün mevzuat dayanağı sayfada belirtilir.</li><li>Oran ve tutarlar resmî kaynaklardan alınır, değişiklik tarihleri gösterilir.</li><li>Her araçta en az bir gerçek sayısal örnek bulunur.</li><li>Hata bildirimleri incelenir ve düzeltmeler sayfanın güncelleme tarihine yansıtılır.</li></ul>', 20],
    ['iletisim', 'İletişim', '<p>Öneri, hata bildirimi ve sorularınız için bize e-posta ile ulaşabilirsiniz. İletişim bilgileri yönetim panelindeki Site Ayarları bölümünden güncellenir.</p>', 30],
    ['gizlilik-politikasi', 'Gizlilik Politikası', '<p>Hesaplama araçlarına girdiğiniz tutarlar tarayıcınızda işlenir ve sunucumuzda saklanmaz.</p><h2>e-Arşiv Fatura aracı</h2><p>e-Arşiv aracında GİB kullanıcı kodunuz ve şifreniz yalnızca GİB\'e giriş isteğini iletmek için kullanılır; veritabanına, dosyaya veya kayıtlara yazılmaz. GİB\'in verdiği oturum anahtarı şifrelenmiş olarak yalnızca oturumunuz süresince tutulur. Fatura içerikleri sunucumuzda saklanmaz. Alıcı ve mal/hizmet defterleri yalnızca kendi tarayıcınızda tutulur.</p><h2>Çerezler</h2><p>Sitede oturum yönetimi için zorunlu çerezler kullanılır. Analitik çerezler yalnızca yönetim panelinde etkinleştirildiğinde kullanılır.</p>', 40],
    ['kvkk-aydinlatma-metni', 'KVKK Aydınlatma Metni', '<p>6698 sayılı Kişisel Verilerin Korunması Kanunu kapsamında veri sorumlusu sıfatıyla, kişisel verilerinizin hangi amaçla işlendiğini bu metinle bildiririz.</p><p>e-Arşiv aracında fatura düzenlemek için girdiğiniz alıcı bilgileri yalnızca GİB e-Arşiv Portal\'a iletilmek amacıyla işlenir ve sunucumuzda saklanmaz. İletişim formu veya e-posta ile bize ilettiğiniz bilgiler yalnızca talebinizi yanıtlamak için kullanılır.</p><p>Kanunun 11. maddesindeki haklarınız için iletişim adresimizden bize ulaşabilirsiniz.</p>', 50],
    ['kullanim-kosullari', 'Kullanım Koşulları', '<p>Bu sitedeki hesaplamalar bilgilendirme amaçlıdır ve mali müşavirlik hizmeti yerine geçmez. Sonuçların resmî işlemlerde kullanılmadan önce kontrol edilmesi kullanıcının sorumluluğundadır.</p><p>e-Arşiv aracıyla GİB portalında yapılan işlemler (fatura oluşturma, onaylama, iptal) kullanıcının kendi GİB hesabıyla ve kendi sorumluluğunda yapılır.</p>', 60],
];

$menu = [
    // [id, konum, üst, etiket, url, tür, sıra] — tür: link | tools | section | button (App\Core\Menu::TYPES; mevcut kurulumlara migration 0018)
    [1, 'header', 0, 'Araçlar', '/araclar', 'tools', 10],
    [4, 'header', 0, 'Oranlar', '/oranlar', 'section', 20],
    [7, 'header', 0, 'Beyanname Takvimi', '/beyanname-takvimi', 'link', 30],
    [8, 'header', 0, 'Kaynaklar', '/rehber', 'link', 40],
    [5, 'header', 8, 'Rehberler', '/rehber', 'link', 10],
    [6, 'header', 8, 'Kurum Numaraları', '/kurum-numaralari', 'link', 20],
    [2, 'header', 0, 'e-Arşiv Fatura', '/araclar/e-arsiv-fatura', 'button', 90],
    [30, 'footer', 0, 'Araç kategorileri', '/araclar', 'tools', 2],
    [31, 'footer', 0, 'Kaynaklar', '', 'link', 5],
    [32, 'footer', 31, 'Oranlar', '/oranlar', 'link', 10],
    [33, 'footer', 31, 'Beyanname Takvimi', '/beyanname-takvimi', 'link', 20],
    [34, 'footer', 31, 'Rehberler', '/rehber', 'link', 30],
    [35, 'footer', 31, 'Kurum Numaraları', '/kurum-numaralari', 'link', 40],
    [36, 'footer', 31, 'e-Arşiv Fatura', '/araclar/e-arsiv-fatura', 'link', 50],
    [10, 'footer', 0, 'Kurumsal', '', 'link', 10],
    [11, 'footer', 10, 'Hakkımızda', '/hakkimizda', 'link', 10],
    [12, 'footer', 10, 'Editoryal ilkeler', '/editoryal-ilkeler', 'link', 20],
    [14, 'footer', 10, 'Hesaplama yöntemi ve kaynaklar', '/hesaplama-yontemi-ve-kaynaklar', 'link', 24],
    [15, 'footer', 10, 'Değişiklik günlüğü', '/degisiklik-gunlugu', 'link', 26],
    [37, 'footer', 10, 'Site Adı Portal (mali müşavirler için)', 'https://portal.alanadi.com/', 'link', 28],
    [13, 'footer', 10, 'İletişim', '/iletisim', 'link', 30],
    [20, 'footer', 0, 'Yasal', '', 'link', 20],
    [21, 'footer', 20, 'Gizlilik politikası', '/gizlilik-politikasi', 'link', 10],
    [22, 'footer', 20, 'KVKK aydınlatma metni', '/kvkk-aydinlatma-metni', 'link', 20],
    [23, 'footer', 20, 'Kullanım koşulları', '/kullanim-kosullari', 'link', 30],
    [24, 'footer', 20, 'Çerez politikası', '/cerez-politikasi', 'link', 40],
    [25, 'footer', 20, 'Çerez tercihleri', '/cerez-politikasi#cerez-tercihleri', 'link', 50],
];

$media = [
    // [anahtar, başlık, grup, varsayılan yol, alt, genişlik, yükseklik, not, sıra]
    ['logo', 'Logo', 'marka', 'assets/img/brand/logo.svg', 'Site Adı', 220, 44, 'Üst bilgi ve yönetim girişi', 10],
    ['logo_koyu', 'Logo (koyu tema)', 'marka', 'assets/img/brand/logo-dark.svg', 'Site Adı', 220, 44, 'Koyu temada üst bilgi; açık logo değiştirilip bu değiştirilmezse gösterilmez', 15],
    ['favicon', 'Favicon', 'marka', 'assets/img/brand/favicon.svg', '', 32, 32, 'Tarayıcı sekmesi ikonu', 20],
    ['og-default', 'Varsayılan paylaşım görseli', 'marka', 'assets/img/og/og-default.png', 'Site Adı', 1200, 630, 'Sosyal medya için 1200×630 PNG (dev/og-gorselleri.php üretir); sayfaya özel görseller assets/img/og/', 30],
    ['hero-home', 'Ana sayfa illüstrasyonu', 'illustrasyon', 'assets/img/illus/hero-home.svg', 'Fatura, hesap makinesi ve onay damgası çizimi', 560, 420, 'Ana sayfa üst bölüm', 10],
    ['illus-trust', 'Güven bölümü illüstrasyonu', 'illustrasyon', 'assets/img/illus/trust.svg', 'Mevzuat kitapları ve formül kartı', 480, 320, 'Ana sayfa alt bölüm', 20],
    ['illus-coming', 'Hazırlanıyor görseli', 'illustrasyon', 'assets/img/illus/coming.svg', '', 260, 180, 'Henüz yayında olmayan araç sayfası', 30],
    ['illus-404', 'Sayfa bulunamadı görseli', 'illustrasyon', 'assets/img/illus/not-found.svg', '', 280, 200, '404 sayfası', 40],
    ['earsiv-hero', 'e-Arşiv giriş illüstrasyonu', 'arac', 'assets/img/illus/earsiv-login.svg', 'e-Arşiv fatura ve SMS onay çizimi', 420, 320, 'e-Arşiv giriş ekranı', 10],
    ['earsiv-steps', 'e-Arşiv adımlar şeması', 'arac', 'assets/img/illus/earsiv-steps.svg', 'Giriş, taslak oluşturma ve SMS ile onay adımları', 640, 384, 'e-Arşiv rehber içeriği', 20],
    // Koyu tema varyantları (App\Core\Theme::img; açık görsel değiştirilip koyu değiştirilmezse gösterilmez). Mevcut kurulumlara 0034 ekler.
    ['hero-home_koyu', 'Ana sayfa illüstrasyonu (koyu tema)', 'illustrasyon', 'assets/img/illus/hero-home-dark.svg', '', 560, 420, 'Koyu temada ana sayfa üst bölüm', 11],
    ['illus-trust_koyu', 'Güven bölümü illüstrasyonu (koyu tema)', 'illustrasyon', 'assets/img/illus/trust-dark.svg', '', 480, 320, 'Koyu temada ana sayfa alt bölüm', 21],
    ['illus-coming_koyu', 'Hazırlanıyor görseli (koyu tema)', 'illustrasyon', 'assets/img/illus/coming-dark.svg', '', 260, 180, 'Koyu temada hazırlanıyor sayfası', 31],
    ['illus-404_koyu', 'Sayfa bulunamadı görseli (koyu tema)', 'illustrasyon', 'assets/img/illus/not-found-dark.svg', '', 280, 200, 'Koyu temada 404 sayfası', 41],
    ['earsiv-hero_koyu', 'e-Arşiv giriş illüstrasyonu (koyu tema)', 'arac', 'assets/img/illus/earsiv-login-dark.svg', '', 420, 320, 'Koyu temada e-Arşiv giriş ekranı', 11],
    ['earsiv-steps_koyu', 'e-Arşiv adımlar şeması (koyu tema)', 'arac', 'assets/img/illus/earsiv-steps-dark.svg', '', 640, 384, 'Koyu temada e-Arşiv rehber içeriği', 21],
    // Hava durumuna göre arka plan katmanları (partials/arka-plan.php; mevcut kurulumlara migration 0104 ekler)
    ['arka-plan-gunes', 'Arka plan: güneş', 'illustrasyon', 'assets/img/arka-plan/gunes.svg', '', 120, 120, 'Açık havada gündüz, sağ üstte. Maske olarak kullanılır: yalnız şekil (saydam zemin üstünde dolu alan) önemli, renk temaya göre CSS\'ten gelir.', 50],
    ['arka-plan-ay', 'Arka plan: ay', 'illustrasyon', 'assets/img/arka-plan/ay.svg', '', 120, 120, 'Açık ve parçalı havada gece, sağ üstte. Maske olarak kullanılır: yalnız şekil (saydam zemin üstünde dolu alan) önemli, renk temaya göre CSS\'ten gelir.', 51],
    ['arka-plan-yildiz', 'Arka plan: yıldızlar', 'illustrasyon', 'assets/img/arka-plan/yildiz.svg', '', 600, 200, 'Gece, üst bantta yatay tekrarlanır. Maske olarak kullanılır: yalnız şekil (saydam zemin üstünde dolu alan) önemli, renk temaya göre CSS\'ten gelir.', 52],
    ['arka-plan-bulut', 'Arka plan: bulut', 'illustrasyon', 'assets/img/arka-plan/bulut.svg', '', 480, 160, 'Parçalı, kapalı, yağmur, kar ve fırtınada; üç boyda kullanılır. Maske olarak kullanılır: yalnız şekil (saydam zemin üstünde dolu alan) önemli, renk temaya göre CSS\'ten gelir.', 53],
    ['arka-plan-yagmur', 'Arka plan: yağmur', 'illustrasyon', 'assets/img/arka-plan/yagmur.svg', '', 48, 48, 'Yağmur ve fırtınada; döşeme olarak tekrarlanır. Maske olarak kullanılır: yalnız şekil (saydam zemin üstünde dolu alan) önemli, renk temaya göre CSS\'ten gelir.', 54],
    ['arka-plan-kar', 'Arka plan: kar', 'illustrasyon', 'assets/img/arka-plan/kar.svg', '', 80, 80, 'Karda; döşeme olarak tekrarlanır. Maske olarak kullanılır: yalnız şekil (saydam zemin üstünde dolu alan) önemli, renk temaya göre CSS\'ten gelir.', 55],
    ['arka-plan-sis', 'Arka plan: sis bantları', 'illustrasyon', 'assets/img/arka-plan/sis.svg', '', 600, 200, 'Siste; bandın genişliğine uzatılır. Maske olarak kullanılır: yalnız şekil (saydam zemin üstünde dolu alan) önemli, renk temaya göre CSS\'ten gelir.', 56],
    ['arka-plan-simsek', 'Arka plan: şimşek', 'illustrasyon', 'assets/img/arka-plan/simsek.svg', '', 60, 120, 'Fırtınada, sağ üstte. Maske olarak kullanılır: yalnız şekil (saydam zemin üstünde dolu alan) önemli, renk temaya göre CSS\'ten gelir.', 57],
    ['duyuru-kandil', 'Duyuru: kandil simgesi', 'illustrasyon', 'assets/img/duyuru/kandil.svg', '', 96, 96, 'Kandil temalı duyuru şeridinin solunda. Renkli SVG (koyu zemin üstünde).', 70],
    ['duyuru-bayram', 'Duyuru: hilal ve yıldız', 'illustrasyon', 'assets/img/duyuru/bayram.svg', '', 96, 96, 'Bayram temalı duyuru şeridinin solunda. Renkli SVG (koyu zemin üstünde).', 71],
    ['duyuru-desen', 'Duyuru: zemin deseni', 'illustrasyon', 'assets/img/duyuru/desen.svg', '', 48, 48, 'Kandil ve bayram şeridinin zemininde döşeme olarak tekrarlanır. Maske olarak kullanılır: yalnız şekil önemli, renk CSS\'ten gelir.', 72],
    ['duyuru-asgari-ucret-2027', 'Duyuru: 2027 asgari ücret', 'illustrasyon', 'assets/img/duyuru/asgari-ucret-2027.webp', '', 2172, 258, 'Asgari ücret duyurusunun panoramik arka planı.', 73],
    ['duyuru-2027-guncelleme', 'Duyuru: 2027 güncellemesi', 'illustrasyon', 'assets/img/duyuru/2027-guncelleme.webp', '', 2172, 258, '2027 tutarları duyurusunun panoramik arka planı.', 74],
];
// Ana sayfa fotoğrafları: liste mevcut kurulumlara giden migration ile ortak.
array_push($media, ...(require dirname(__DIR__) . '/database/migrations/0142_ana_sayfa_fotograflari_ve_hizli_baglantilar.php')['kayitlar']());
// Sayfa fotoğrafları (başlık bandı, içerik figürleri, kapanış): liste dev/sayfa-gorselleri.php ile üretilir, mevcut kurulumlara migration ile gider.
array_push($media, ...(require dirname(__DIR__) . '/database/content/sayfa-gorselleri.php'));

// Yasal sayfalar ortak dosyadan (database/content/yasal-metinler.php; mevcut kurulumlara migration 0002 ile gider).
foreach ((require dirname(__DIR__) . '/database/content/yasal-metinler.php') + (require dirname(__DIR__) . '/database/content/kurumsal-sayfalar.php') as $slug => [$title, $html, $order]) {
    $pages = array_values(array_filter($pages, static fn ($p) => $p[0] !== $slug));
    $pages[] = [$slug, $title, $html, $order];
}
// Bölüm sayfaları (/oranlar, /rehber): database/content/*.php; mevcut kurulumlara migration 0006 ekler.
foreach (['oranlar' => 'oranlar.php', 'rehber' => 'rehberler.php'] as $sec => $file) {
    $path = dirname(__DIR__) . '/database/content/' . $file;
    foreach (is_file($path) ? require $path : [] as $slug => [$title, $html, $order]) {
        // Yılsız kalıcı adres (App\Core\Seo::MOVED_PAGES; içerik dosyasında eski anahtar kalmışsa çevrilir, mevcut kurulumlara 0035)
        if (!class_exists(App\Core\Seo::class, false)) {
            require_once dirname(__DIR__) . '/app/core/Seo.php'; // setup.php bu dosyayı otomatik yükleyiciden önce okur
        }
        $slug = App\Core\Seo::MOVED_PAGES[$sec][$slug] ?? $slug;
        $pages[] = [$slug, $title, $html, $order, $sec];
    }
}
usort($pages, static fn ($a, $b) => $a[3] <=> $b[3]);

// Bölüm sayfası kategorileri ve varsayılan atamalar (database/content/oran-kategorileri.php; mevcut kurulumlara migration 0067).
// dev/setup.php kategori satırlarını sıralı id ile yazar, sayfa satırına category_id ve show_in_menu ekler.
$pageCategories = require dirname(__DIR__) . '/database/content/oran-kategorileri.php';

// Dönemli parametre değerleri (param_values): database/content/param-donemleri.php — [skey, valid_from, svalue, status, note].
// Mevcut kurulumlara migration 0015 aynı dosyadan ekler.
$paramValues = require dirname(__DIR__) . '/database/content/param-donemleri.php';

return compact('now', 'settings', 'categories', 'tools', 'toolContent', 'pages', 'menu', 'media', 'paramValues', 'pageCategories');
