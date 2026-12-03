<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * İçerik SEO (Departman B, 2026-12-01; docs/seo/SEO_PLANI.md). Panelden değiştirilmiş değerlere dokunulmaz: her alan yalnız
 * önceki varsayılanla BİREBİR aynıysa (ya da kayıt/alan hiç yoksa/boşsa) güncellenir (0009/0029/0030 deseni). İdempotent.
 *  - seo_meta tool:*, category:* ve page:kira-artis-orani (database/content/seo.php; kira artış aracı ile oran sayfası ayrıştırıldı):
 *    kaydı olmayan araç/kategori rotası eklenir; başlık ve açıklama ayrı ayrı, yalnız aşağıdaki eski varsayılanlardan birine
 *    eşitse ya da boşsa yeni değere geçer.
 *  - tool_categories.content: boşsa database/content/kategori-icerikleri.php'deki giriş içeriği.
 *  - pages hakkimizda: metin 0030 ile gelen varsayılansa (sha256) "Hazırlayan" bölümlü ve iki ek SSS'li yeni metin.
 *  - settings home_tanim, home_facts_not, home_trust_html (dev/seed-data.php ile aynı): yalnız eksikse eklenir.
 *  - tools.name: maas-hesaplama ve emeklilik-hesaplama yalnız eski adla aynıysa yeni H1 adına (meta.php 'name').
 * Araç içerikleri ve SSS (meta.php content/faq) bu migration'ın işi değildir; panelde "Kod ile eşitle" ile aktarılır.
 */
return [
    'description' => 'İçerik SEO: araç ve kategori başlık/açıklamaları, kategori içerikleri, Hakkımızda "Hazırlayan", ana sayfa metin ayarları (yalnız eski varsayılanlar)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        // rota => [[eski başlıklar], [eski açıklamalar]]: üretimdeki önceki varsayılan ve (yalnız geliştirmede görülen) 0036'nın ilk taslağı
        $eski = [
            'category:vergi-hesaplamalari' => [['Vergi Hesaplama Araçları {Yıl}: KDV, Gelir Vergisi, Stopaj'], ['KDV, KDV tevkifatı, gelir vergisi, serbest meslek makbuzu, kira stopajı, damga vergisi, MTV ve değer artış kazancı hesapları; {Yıl} oran ve tarifeleriyle.']],
            'category:bordro-sgk-tazminat' => [['Bordro, SGK ve Tazminat Hesaplama Araçları {Yıl}'], ['Brütten nete maaş, asgari ücret, işveren maliyeti, SGK ve Bağ-Kur primi, kıdem ve ihbar tazminatı, fazla mesai, emeklilik ve emekli maaşı hesapları bir arada.']],
            'category:faiz-ve-gecikme' => [['Gecikme Zammı, Tecil Faizi ve Borç Yapılandırma Araçları'], ['Vergi ve SGK borçları için gecikme zammı, tecil faizi, taksitlendirme ve yapılandırma hesapları; dönemsel oranlar ve tarihçeyle ödenecek tutarı gösterir.']],
            'category:donem-sonu-ve-degerleme' => [['Dönem Sonu ve Değerleme Araçları: Amortisman Hesabı'], ['Dönem sonu işlemleri için amortisman hesabı: normal ve azalan bakiyeler yöntemiyle yıllık tablo, faydalı ömür seçimi, net defter değeri ve VUK dayanakları.']],
            'category:ticari-hesaplamalar' => [['Ticari Hesaplama Araçları: Kâr Marjı, Ortalama Vade, İş Günü'], ['Kâr marjı ve kâr oranı, çek ve senetlerde ortalama vade, iki tarih arasındaki iş günü hesapları; işletmelerin günlük ticari hesapları formül ve örnekleriyle.']],
            'category:fatura-ve-belge' => [['Fatura ve Belge Araçları: e-Arşiv ve Tutarı Yazıya Çevirme'], ['GİB e-Arşiv Portal üzerinden fatura düzenleme yardımcısı, e-Fatura ve e-Arşiv zorunluluk kontrolü ve fatura tutarını yazıya çevirme; belge düzenleme araçları.']],
            'category:dogrulama-araclari' => [[], ['Vergi kimlik numarası, TC kimlik numarası ve TR IBAN için algoritma kontrolü; kontrol basamağı hesabıyla hatalı yazılan numaralar ödeme öncesi bulunur.']],
            'tool:kdv-hesaplama' => [['KDV Hesaplama {Yıl}: KDV Dahil ve Hariç Tutar'], ['KDV dahil tutardan matrahı, KDV hariç tutardan genel toplamı bulun; %1, %10 ve %20 oranlarıyla KDV tutarı, formül, örnek hesaplama ve {Yıl} KDV oranları tablosu.']],
            'tool:iki-bilinmeyenli-kdv-matrah-hesaplama' => [[], ['Genel toplamı ve toplam KDV tutarı bilinen, farklı KDV oranlı satışların oran bazında matrahını bulun; Z raporu ve mali hafıza kontrolü için üç oranlı hesap.']],
            'tool:kdv-tevkifat-hesaplama' => [['KDV Tevkifatı Hesaplama {Yıl}: Oranlar ve İş Türleri'], ['İş türüne göre tevkifat oranını seçin; tevkif edilen KDV, satıcıya ödenecek KDV ve fatura toplamı hesaplanır. {Yıl} KDV tevkifat oranları tablosu ve örnek.']],
            'tool:gelir-vergisi-hesaplama' => [['Gelir Vergisi Hesaplama {Yıl}: Ücret ve Ücret Dışı Gelir'], ['{Yıl} gelir vergisi tarifesiyle ücret ve ücret dışı gelirlerin vergisini hesaplayın; matrahın dilimlere dağılımı, formül, örnek hesaplama ve sık sorulan sorular.']],
            'tool:gelir-vergisi-dilimleri' => [['Gelir Vergisi Dilimleri {Yıl}: Oranlar ve Tarife Tablosu'], ['{Yıl} gelir vergisi dilimleri ve %15 ile %40 arasındaki oranlar; ücret ve ücret dışı gelir tarifeleri ayrı tablolarda, dilimlerin okunuşu örnekle anlatılır.']],
            'tool:serbest-meslek-makbuzu-hesaplama' => [['Serbest Meslek Makbuzu Hesaplama: Brütten Nete SMM'], ['Serbest meslek makbuzunda brütten nete veya netten brüte tutarı bulun; %20 gelir vergisi stopajı, KDV ve tahsil edilecek toplam formül ve örnekle gösterilir.']],
            'tool:kira-stopaji-hesaplama' => [['Kira Stopajı Hesaplama {Yıl}: Brüt ve Net İşyeri Kirası'], ['İşyeri kirasında brüt kira, %20 gelir vergisi stopajı ve mülk sahibine ödenecek net tutarı aylık dökümle hesaplayın; konut kirasında stopaj durumu açıklanır.', 'İşyeri kirasında brüt kiradan stopajı ve net kirayı, net kiradan brüt kirayı hesaplayın; muhtasar beyan ve KDV notlarıyla. Formül ve örnek sayfada.']],
            'tool:kira-geliri-vergisi-hesaplama' => [['Kira Geliri Vergisi Hesaplama {Yıl}: İstisna ve Beyan'], ['Konut kira istisnası, götürü veya gerçek gider, beyan sınırları ve stopaj mahsubuyla kira gelirinin vergisini 2025 ve 2026 gelirleri için hesaplayın.']],
            'tool:kurumlar-vergisi-hesaplama' => [['Kurumlar Vergisi Hesaplama {Yıl}: %25 Oran ve Asgari KV'], ['Ticari kârdan KKEG, istisna ve geçmiş yıl zararlarıyla matrahı bulun; %25 veya %30 vergi, ihracat indirimi, %10 asgari kurumlar vergisi ve mahsubu hesaplayın.']],
            'tool:damga-vergisi-hesaplama' => [['Damga Vergisi Hesaplama {Yıl}: Sözleşme, Kira ve Ücret'], ['Sözleşme, kira kontratı ve ücret ödemelerinde damga vergisini {Yıl} nispi oranlarıyla hesaplayın; belge türüne göre oran tablosu, örnek ve dikkat notları.', 'Sözleşme, kira sözleşmesi, taahhütname ve ücret ödemelerinde damga vergisini güncel binde oranlar ve üst sınırla hesaplayın. Formül ve örnek sayfada.']],
            'tool:deger-artis-kazanci-hesaplama' => [['Değer Artış Kazancı Vergisi Hesaplama {Yıl}: Gayrimenkul'], ['Konut ve arsa satışında 5 yıl şartı, Yİ-ÜFE endekslemesi, {Yıl} istisna tutarı ve gelir vergisi tarifesiyle kazancı ve ödenecek vergiyi hesaplayın.']],
            'tool:mtv-hesaplama' => [['MTV Hesaplama {Yıl}: Motorlu Taşıtlar Vergisi Tutarı'], ['Aracın türü, motor hacmi, yaşı ve taşıt değerine göre {Yıl} motorlu taşıtlar vergisini yıllık ve taksit bazında hesaplayın; elektrikli ve hibrit araç kuralları.']],
            'tool:maas-hesaplama' => [['Maaş Hesaplama {Yıl}: Brütten Nete Net Maaş'], ['Brüt ücretten SGK işçi payı, işsizlik sigortası, gelir vergisi ve damga vergisi kesintileriyle net maaşı bulun; 12 aylık bordro ve asgari ücret istisnası.']],
            'tool:netten-brute-maas-hesaplama' => [['Netten Brüte Maaş Hesaplama {Yıl}: Brüt Ücret Bulma'], ['Elde edilmek istenen net ücretin brüt karşılığını ve işveren maliyetini ay ay hesaplayın; kümülatif vergi matrahı ve dilim geçişleri 12 aylık tabloda.']],
            'tool:asgari-ucret-hesaplama' => [['Asgari Ücret Hesaplama {Yıl}: Kesintiler ve İşveren Payı'], ['{Yıl} asgari ücretin brüt, net ve işveren maliyeti dökümünü kesinti kesinti görün; aylara göre asgari ücret gelir ve damga vergisi istisnası tablosu ve örnek.']],
            'tool:kidem-tazminati-hesaplama' => [['Kıdem Tazminatı Hesaplama {Yıl}: Tavan ve Net Tutar'], ['İşe giriş ve çıkış tarihi ile giydirilmiş brüt ücrete göre kıdem tazminatını hesaplayın; çıkış tarihindeki tavan uygulanır, damga vergisi ve net tutar görünür.']],
            'tool:ihbar-tazminati-hesaplama' => [['İhbar Tazminatı Hesaplama {Yıl}: İhbar Süresi ve Net Tutar'], ['Kıdeme göre 2 ile 8 hafta arasındaki ihbar süresini ve brüt ihbar tazminatından gelir vergisi ile damga vergisi düşülmüş net tutarı örnek hesaplamayla bulun.']],
            'tool:fazla-mesai-hesaplama' => [['Fazla Mesai Hesaplama {Yıl}: Saatlik Ücret ve Net Tutar'], ['Aylık brüt ücretten saatlik ücreti bulun, %50 zamlı fazla çalışma ücretinin brüt ve net tutarını hesaplayın; haftalık 45 saat sınırı ve yıllık 270 saat kuralı.']],
            'tool:borclanma-hesaplama' => [[], ['Askerlik ve doğum borçlanmasında ödenecek tutarı borçlanılacak gün sayısı, günlük prime esas kazanç ve prim oranına göre hesaplayın; formül ve örnek.', 'Askerlik ve doğum borçlanması tutarını gün sayısı ve prim oranıyla hesaplayın; emeklilik tarihine etkisi ve ödeme süresi. Formül ve örnek sayfada.']],
            'tool:emeklilik-hesaplama' => [['Emeklilik Hesaplama: Emeklilik Yaşı ve Prim Günü'], ['İşe giriş tarihi, cinsiyet ve prim gününe göre emeklilik yaşını, gereken prim gününü ve eksik günleri hesaplayın; 4/a, 4/b ve 4/c için dönemsel şartlar tablosu.']],
            'tool:sgk-tesvik-hesaplama' => [['SGK Teşvik Hesaplama {Yıl}: 5 Puan, 6111 ve Diğerleri'], ['İşveren SGK prim teşviklerinin aylık tutarını hesaplayın; 5 puanlık indirim, 6111 sayılı Kanun teşviki ve diğer işveren destekleri için şartlar ve örnekler.', 'Çalışan başına 5 puan ve diğer SGK teşviklerinin aylık prim indirimini ve asgari ücret desteğini hesaplayın. Formül, örnek ve yasal dayanak sayfada.']],
            'tool:emekli-maasi-hesaplama' => [['Emekli Maaşı Hesaplama {Yıl}: Tahmini Emekli Aylığı'], ['Prim günü ve kazançlara göre tahmini emekli aylığını hesaplayın; prim gününe göre bağlama oranı, güncelleme katsayıları ve en düşük emekli aylığı açıklamaları.']],
            'tool:isveren-maliyeti-hesaplama' => [['İşveren Maliyeti Hesaplama {Yıl}: SGK Payı ve Teşvik'], ['Brüt veya net ücretten SGK ve işsizlik işveren paylarını, Hazine teşvikini ve toplam işveren maliyetini ay bazında hesaplayın; asgari ücret örneği.', 'Brüt ya da net ücretten işverenin SGK ve işsizlik payını, 5 puanlık teşviki ve personelin aylık toplam maliyetini hesaplayın. Formül ve örnek sayfada.']],
            'tool:sgk-primi-hesaplama' => [[], ['Brüt ücret ve gün sayısına göre işçi ve işveren SGK primlerini, işsizlik sigortasını ve prime esas kazanç taban ve tavan kontrolünü {Yıl} oranlarıyla hesaplayın.', 'Prime esas kazançtan SGK işçi ve işveren paylarını, işsizlik sigortasını ve taban-tavan kontrolünü hesaplayın; eksik gün dahil. Formül ve örnek sayfada.']],
            'tool:bag-kur-primi-hesaplama' => [['Bağ-Kur Primi Hesaplama {Yıl}: Aylık 4/b Prim Tutarı'], ['Seçtiğiniz prime esas kazanca göre aylık Bağ-Kur primini hesaplayın; 5 puanlık indirimli ve indirimsiz tutar, {Yıl} taban ve tavan sınırları ile örnek hesaplama.', 'Seçtiğiniz prime esas kazançla aylık Bağ-Kur (4/b) primini, 5 puan indirimli tutarı ve isteğe bağlı sigorta primini hesaplayın. Formül ve örnek sayfada.']],
            'tool:memur-maas-zammi-hesaplama' => [['Memur Maaş Zammı Hesaplama {Yıl}: Toplu Sözleşme'], ['Toplu sözleşme zam oranı ve enflasyon farkıyla memur maaşının yeni dönemdeki tutarını hesaplayın; Ocak ve Temmuz artışları, formül ve örnek hesaplama.']],
            'tool:emekli-zammi-hesaplama' => [['Emekli Zammı Hesaplama {Yıl}: SSK ve Bağ-Kur Aylığı'], ['SSK ve Bağ-Kur emekli aylığının Ocak ve Temmuz enflasyon artışından sonraki tutarını hesaplayın; en düşük emekli aylığı uygulaması, formül ve örnek hesaplama.']],
            'tool:sgk-borcu-taksitlendirme-hesaplama' => [[], ['SGK ve Bağ-Kur prim borcunun 72 aya kadar tecil ve taksit planını çıkarın; tecil faizi, aylık taksit tutarı, teminat şartı ve ödeme tablosu birlikte gösterilir.', 'SGK ve Bağ-Kur prim borcunuzun 72 aya kadar taksit planını, tecil faizini ve teminat tutarını hesaplayın. Formül, örnek ve yasal dayanak sayfada.']],
            'tool:tecil-faizi-hesaplama' => [['Vergi Borcu Tecil Faizi Hesaplama ve Taksit Planı'], ['Vergi borcunun 6183 sayılı Kanun md. 48 kapsamında taksit planını çıkarın; her taksitin tecil faizi, güncel yıllık oran ve toplam ödenecek tutar tabloda.', 'Vergi borcunuzun taksit planını ve her taksitin tecil faizini 6183 s.K. md. 48 kurallarıyla hesaplayın; teminat ve süre koşulları. Formül ve örnek sayfada.']],
            'tool:gecikme-zammi-hesaplama' => [['Gecikme Zammı Hesaplama {Yıl}: Vergi ve SGK Borcu'], ['Vadesinde ödenmeyen vergi ve SGK borçları için gecikme zammını dönemsel oranlar ve ay kesri dikkate alınarak hesaplayın; oran tarihçesi ve dönem dönem döküm.']],
            'tool:yapilandirma-hesaplama' => [[], ['7440 ve 7326 sayılı Kanunların katsayılarıyla vergi ve SGK borcunun peşin ve taksitli yapılandırma tutarlarını karşılaştırın; hazır senaryolar, formül ve örnek.', 'Vergi ve SGK borcunuzun yapılandırma kapsamında peşin ve taksitli ödeme tutarlarını, silinen gecikme zammını hesaplayın. Formül ve örnek sayfada.']],
            'tool:amortisman-hesaplama' => [[], ['Normal ve azalan bakiyeler yöntemiyle yıllık amortisman tablosu çıkarın; faydalı ömür ve amortisman oranı, birikmiş amortisman ve net defter değeri gösterilir.']],
            'tool:kar-marji-hesaplama' => [[], ['Maliyet ve satış fiyatından kâr marjını ve maliyet üzerinden kâr oranını (markup) hesaplayın; marj ile markup farkı, hedef marja göre satış fiyatı ve örnekler.']],
            'tool:ortalama-vade-hesaplama' => [['Ortalama Vade Hesaplama: Çek ve Senet Vade Tarihi'], ['Farklı tarih ve tutardaki çek ve senetlerin tutar ağırlıklı ortalama vade tarihini ve ortalama gün sayısını bulun; evrak dökümü, formül ve örnek hesaplama.', 'Farklı vade ve tutarlardaki çek ve senetlerin ağırlıklı ortalama vade tarihini ve gün sayısını hesaplayın. Formül, örnek ve yasal dayanak sayfada.']],
            'tool:kira-artis-orani-hesaplama' => [['Kira Artış Oranı Hesaplama {Yıl}: Yeni Kira'], ['Mevcut kira ve yenileme ayına göre TÜFE 12 aylık ortalama sınırıyla yeni kira bedelini, artış tutarını ve yıllık farkı hesaplayın; aylık oran tablosu ve örnek.', 'Mevcut kiranız ve yenileme ayınızla TÜFE 12 aylık ortalamasına göre yasal kira artış oranını, yeni kira bedelini ve artış tutarını hesaplayın.']],
            'tool:is-gunu-hesaplama' => [['İş Günü Hesaplama {Yıl}: Resmî Tatiller Hariç Gün Sayısı'], ['İki tarih arasındaki iş günü sayısını hafta sonları ve resmî tatilleri düşerek hesaplayın; arife yarım günleri, dini bayramlar ve aralıktaki tatillerin listesi.', 'İki tarih arasındaki iş günü sayısını hafta sonları, resmî tatiller ve arife yarım günleriyle hesaplayın; tatil listesi dahil. Formül ve örnek sayfada.']],
            'tool:e-arsiv-fatura' => [['e-Arşiv Fatura Kesme: GİB Portal ile Fatura Oluşturma'], ['GİB e-Arşiv Portal kullanıcı bilgilerinizle fatura taslağı oluşturun, SMS ile onaylayın ve iptal taleplerini yönetin; kullanıcı kodu ve şifre kaydedilmez.']],
            'tool:tutari-yaziya-cevirme' => [['Rakamı Yazıya Çevirme: Fatura ve Çek Tutarı Yazıyla'], ['Fatura, çek ve senet tutarını Türkçe yazıya çevirin; Yalnız ile başlayan, kuruşlu ve Türk lirası ifadeli yazım kuralları, bitişik ve ayrı yazım örnekleriyle.']],
            'tool:e-fatura-e-arsiv-zorunluluk-kontrolu' => [[], ['Hasılat, defter türü ve faaliyet alanına göre e-Fatura, e-Arşiv ve e-SMM sistemine hangi tarihte geçmeniz gerektiğini öğrenin; eşikler, istisnalar ve cezalar.']],
            'tool:vkn-dogrulama' => [['Vergi Numarası Doğrulama: VKN Kontrol Basamağı'], ['10 haneli vergi kimlik numarasının kontrol basamağı algoritmasına uygunluğunu denetleyin; toplu kontrol, hesaplama adımları ve örnek. Kayıt sorgusu yapılmaz.', '10 haneli vergi kimlik numarasının kontrol basamağını algoritmayla doğrulayın; toplu kontrol desteği, veriler kaydedilmez. Kontrol adımları örnekli.']],
            'tool:tckn-dogrulama' => [['TC Kimlik Numarası Doğrulama: Algoritma Kontrolü'], ['11 haneli TC kimlik numarasının algoritma kurallarına uygunluğunu tarayıcıda kontrol edin; numara sunucuya gönderilmez, kontrol kuralları örnekle anlatılır.', '11 haneli TC kimlik numarasının algoritmaya uygunluğunu kontrol edin; kişi bilgisi sorgulanmaz, numara kaydedilmez. Kontrol kuralları örnekle anlatılır.']],
            'tool:iban-dogrulama' => [['IBAN Doğrulama: TR IBAN Kontrolü ve Banka Kodu'], ['TR IBAN numarasının 26 hane uzunluğunu ve ISO 13616 mod-97 kontrol basamağını denetleyin, banka kodundan bankayı görün; yazım hataları ödeme öncesi bulunur.', 'TR IBAN\'ın kontrol basamaklarını doğrulayın ve banka kodundan bankayı bulun; ödeme öncesi yazım hatalarını yakalayın. Kontrol kuralları örnekle anlatılır.']],
            'page:kira-artis-orani' => [['Kira Artış Oranı {Yıl}: Aylık TÜFE Ortalaması Tablosu'], ['Konut ve işyeri kira artış oranı ay ay: TÜFE 12 aylık ortalama değişimi, uygulandığı kira ayı ve bülten tarihi; örnek hesap, beş yıl kuralı ve sık hatalar.']],
            'tool:yillik-izin-hesaplama' => [['Yıllık İzin Hesaplama {Yıl}: İzin Günü ve İzin Ücreti'], ['Kıdeme ve yaşa göre 14, 20 veya 26 günlük izin hakkını, resmî tatilleri atlayarak işe dönüş tarihini ve kullanılmayan izin ücretinin net tutarını hesaplayın.']],
            'tool:issizlik-maasi-hesaplama' => [['İşsizlik Maaşı Hesaplama {Yıl}: Tutar, Süre ve Şartlar'], ['Son 4 ayın brüt kazancı ve prim gününe göre işsizlik ödeneği hakkını, 180–300 günlük süresini, aylık net tutarı ve asgari ücretin %80 tavanını hesaplayın.']],
            'tool:gecici-vergi-hesaplama' => [['Geçici Vergi Hesaplama {Yıl}: 4 Dönem, Kümülatif Hesap'], ['Gerçek kişi %15 ve kurum %25/%30 oranlarıyla kümülatif geçici vergiyi, önceki ödemelerin mahsubunu, asgari kurumlar vergisini ve son ödeme günlerini hesaplayın.', 'Kümülatif dönem kazancından geçici vergiyi ve önceki dönemlerin mahsubunu hesaplayın; gelir ve kurumlar vergisi mükellefleri için. Formül ve örnek sayfada.']],
            'tool:kar-dagitimi-hesaplama' => [['Kâr Dağıtımı Hesaplama {Yıl}: Temettü Stopajı %15'], ['Dağıtılabilir kârı, birinci ve ikinci tertip yedek akçeyi, ortak türüne göre %15 kâr payı stopajını ve gerçek kişi ortağın yarım istisnalı beyanını hesaplayın.', 'Dağıtılacak kârdan temettü stopajını, ortaklara net kâr payını ve gerçek kişi ortağın beyan durumunu hesaplayın. Formül, örnek ve yasal dayanak sayfada.']],
            'tool:binek-oto-gider-kisitlamasi-hesaplama' => [['Binek Oto Gider Kısıtlaması {Yıl}: Kira, Amortisman'], ['Binek otomobilde aylık kira sınırını, ÖTV-KDV ve amortisman sınırlarını, %70 gider kuralını ve kanunen kabul edilmeyen gideri GİB örnekleriyle hesaplayın.']],
            'tool:yeniden-degerleme-hesaplama' => [['Yeniden Değerleme Hesaplama {Yıl}: VUK Mük. 298/Ç'], ['Amortismana tabi kıymetlerde yeniden değerleme oranıyla yeni brüt değeri, birikmiş amortismanı, 522 hesaba alınan değer artışını ve yeni amortismanı bulun.']],
            'tool:pismanlik-zammi-hesaplama' => [['Pişmanlık Zammı Hesaplama {Yıl}: Gecikme Faizi Dahil'], ['Pişmanlıkla beyanda VUK 371 pişmanlık zammını ve ikmalen tarhiyatta VUK 112 gecikme faizini, ay ay değişen oranlarla ve son ödeme gününe göre hesaplayın.', 'Pişmanlıkla beyanda pişmanlık zammını ve ikmalen tarhiyatta gecikme faizini aylık dönem oranlarıyla hesaplayın. Formül, örnek ve yasal dayanak sayfada.']],
            'tool:yasal-faiz-hesaplama' => [['Yasal Faiz Hesaplama {Yıl}: Kanuni ve Ticari Faiz'], ['Kanuni faizi (%31), ticari temerrüt avans faizini ve TTK 1530 geç ödeme faizini değişen oranlarla dönem dönem, başlangıç ve bitiş tarihine göre hesaplayın.', 'Alacağınıza dönemsel oranlarla yasal faiz ve ticari temerrüt (avans) faizini gün gün hesaplayın; oran tarihçesi tablosuyla. Formül ve örnek sayfada.']],
            'tool:toplu-kdv-hesaplama' => [[], ['Excel\'den yapıştırdığınız fiyat listesinin KDV dahil ve hariç tutarlarını satır satır, farklı oranlarla tek seferde hesaplayın. Formül ve örnek sayfada.']],
            'tool:tevkifat-kodu-bul' => [[], ['İş türüne göre KDV tevkifat kodunu ve oranını bulun; e-Fatura\'da kullanılan kısmi ve tam tevkifat kodlarının aranabilir listesi. Dayanak tebliğ sayfada.']],
            'tool:degerli-konut-vergisi-hesaplama' => [[], ['Emlak vergi değerine göre değerli konut vergisini dilimli oranlarla hesaplayın; alt sınır, istisnalar ve ödeme taksitleri. Formül ve örnek sayfada.']],
            'tool:veraset-ve-intikal-vergisi-hesaplama' => [[], ['Miras ve bağış yoluyla intikallerde istisna tutarları ve dilimli tarifeyle veraset ve intikal vergisini mirasçı başına hesaplayın. Formül ve örnek sayfada.']],
            'tool:vergi-cezasi-hesaplama' => [[], ['Vergi ziyaı, usulsüzlük ve özel usulsüzlük cezalarını güncel tutarlarla hesaplayın; uzlaşma ve indirim senaryoları dahil. Formül ve örnek sayfada.']],
            'tool:ucret-geliri-beyan-kontrolu' => [[], ['Birden fazla işverenden ücret alanlar için beyanname verme zorunluluğunu ve beyanla doğacak ek vergiyi hesaplayın. Formül, örnek ve yasal dayanak sayfada.']],
            'tool:engellilik-indirimi-hesaplama' => [[], ['Engellilik derecesine göre aylık indirim tutarını ve ücretteki gelir vergisi avantajını ay ay hesaplayın; 1., 2. ve 3. derece. Formül ve örnek sayfada.']],
            'tool:resmi-tatil-mesaisi-hesaplama' => [[], ['Ulusal bayram ve genel tatilde çalışılan günler için ek ücreti, saatlik ve günlük esasla brüt ve net olarak hesaplayın. Formül ve örnek sayfada.']],
            'tool:rapor-parasi-hesaplama' => [[], ['Hastalık, iş kazası ve analık raporunda SGK geçici iş göremezlik ödeneğini gün sayısı ve kazancınıza göre hesaplayın. Formül ve örnek sayfada.']],
            'tool:kisa-calisma-odenegi-hesaplama' => [[], ['Son 12 aylık kazancınıza göre kısa çalışma ödeneğinin günlük ve aylık tutarını, üst sınırını ve şartlarını hesaplayın. Formül ve örnek sayfada.']],
            'tool:huzur-hakki-hesaplama' => [[], ['Yönetim kurulu üyelerine ödenen huzur hakkında gelir vergisi, damga vergisi ve SGK kesintilerini brütten nete hesaplayın. Formül ve örnek sayfada.']],
            'tool:bes-devlet-katkisi-hesaplama' => [[], ['Aylık katkı payınıza göre BES devlet katkısını, yıllık üst sınırı ve hak ediş sürelerini hesaplayın. Formül, örnek ve yasal dayanak sayfada.']],
            'tool:kredi-hesaplama' => [[], ['Kredi tutarı, faiz oranı ve vadeye göre aylık taksiti, KKDF ve BSMV dahil toplam geri ödemeyi ve ay ay ödeme planını hesaplayın. Formül ve örnek sayfada.']],
            'tool:kredi-erken-kapama-hesaplama' => [[], ['Kalan anapara, işlemiş faiz ve erken ödeme ücretiyle krediyi bugün kapatmak için ödenecek tutarı ve faiz kazancını hesaplayın. Formül ve örnek sayfada.']],
            'tool:kredi-karti-gecikme-faizi-hesaplama' => [[], ['Kredi kartı borcunuzda asgari ödeme tutarını, akdi ve gecikme faizini TCMB azami oranları, KKDF ve BSMV ile hesaplayın. Formül ve örnek sayfada.']],
            'tool:doviz-degerleme-hesaplama' => [[], ['Yabancı para varlık ve borçlarınızı dönem sonu TCMB döviz alış kuruyla değerleyin; kur farkı geliri, gideri ve yevmiye önerisi. Formül ve örnek sayfada.']],
            'tool:enflasyon-duzeltmesi-katsayisi' => [[], ['İşlem ayı ve düzeltme ayının Yİ-ÜFE endekslerinden enflasyon düzeltmesi katsayısını ve düzeltilmiş tutarı hesaplayın. Formül ve örnek sayfada.']],
            'tool:finansman-gider-kisitlamasi-hesaplama' => [[], ['Yabancı kaynak öz kaynağı aşan işletmelerde finansman giderinin kanunen kabul edilmeyen kısmını hesaplayın. Formül, örnek ve yasal dayanak sayfada.']],
            'tool:kidem-tazminati-karsiligi-hesaplama' => [[], ['Çalışanlarınız için bilanço tarihindeki kıdem tazminatı karşılığını tavan kontrolüyle hesaplayın; dönem gideri ve kayıt önerisi. Formül ve örnek sayfada.']],
            'tool:kur-farki-hesaplama' => [[], ['Dövizli faturada tahsilat ya da ödeme tarihindeki kur farkını, kur farkı faturasının KDV\'sini ve toplamını hesaplayın. Formül ve örnek sayfada.']],
            'tool:pesin-gider-dagitimi-hesaplama' => [[], ['Peşin ödenen sigorta, kira ve benzeri giderleri aylara dağıtın; 180-280 (gelirde 380-480) ayrımı ve yevmiye kayıt önerisi. Formül ve örnek sayfada.']],
            'tool:reeskont-hesaplama' => [[], ['Alacak ve borç senetlerinin dönem sonu reeskont tutarını iç ve dış iskonto yöntemleriyle, TCMB oranlarıyla hesaplayın. Formül ve örnek sayfada.']],
            'tool:basabas-noktasi-hesaplama' => [[], ['Sabit gider, birim satış fiyatı ve değişken maliyetle başabaş satış miktarını ve tutarını, katkı payı oranıyla hesaplayın. Formül ve örnek sayfada.']],
            'tool:noter-ucreti-hesaplama' => [[], ['Araç satışı, vekâletname ve sözleşmelerde noter harcı, değerli kâğıt bedeli ve noter ücretini {Yıl} tarifesiyle hesaplayın. Formül ve örnek sayfada.']],
            'tool:net-bugunku-deger-hesaplama' => [[], ['Nakit akışları ve iskonto oranıyla net bugünkü değeri, iç verim oranını ve geri ödeme süresini dönem tablosuyla hesaplayın. Formül ve örnek sayfada.']],
            'tool:vade-farki-hesaplama' => [[], ['Geciken ödemeler için vade farkını gün ve oranla hesaplayın; KDV dahil vade farkı faturası tutarını görün. Formül, örnek ve yasal dayanak sayfada.']],
            'tool:iskonto-hesaplama' => [[], ['Liste fiyatına tek ya da zincir iskonto uygulayın; toplam iskonto oranını, net fiyatı ve KDV dahil tutarı hesaplayın. Formül ve örnek sayfada.']],
            'tool:mustahsil-makbuzu-hesaplama' => [[], ['Çiftçiden alınan zirai ürünlerde müstahsil makbuzu stopajını, SGK kesintisini ve çiftçiye ödenecek net tutarı hesaplayın. Formül ve örnek sayfada.']],
            'tool:proforma-fatura' => [[], ['Kalemleri, KDV oranlarını ve ödeme koşullarını girerek proforma faturayı tarayıcıda hazırlayın, yazdırın ya da PDF kaydedin; kullanım adımları sayfada.']],
            'tool:fatura-iptal-suresi' => [[], ['Faturanın tebliğ tarihinden itiraz için son günü ve e-Fatura, e-Arşiv iptal sürelerini hesaplayın; TTK ve VUK dayanakları. Formül ve örnek sayfada.']],
            'tool:vergi-dairesi-kodlari' => [[], ['İl ve ilçeye göre vergi dairesi adları ve kodlarının aranabilir listesi; e-Beyanname ve fatura için doğru vergi dairesi kodu. Kaynak sayfada belirtilir.']],
        ];
        $seo = require dirname(__DIR__) . '/content/seo.php';
        foreach ($seo as $key => [$title, $desc]) {
            $own = str_starts_with($key, 'tool:') || str_starts_with($key, 'category:');
            if (!$own && !isset($eski[$key])) {
                continue;
            }
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                if (!$own) {
                    continue;
                }
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $title, 'description' => $desc, 'updated_at' => $now]);
                continue;
            }
            $upd = [];
            $curT = (string) ($row['title'] ?? '');
            $curD = (string) ($row['description'] ?? '');
            if ($curT !== $title && ($curT === '' || in_array($curT, $eski[$key][0] ?? [], true))) {
                $upd['title'] = $title;
            }
            if ($curD !== $desc && ($curD === '' || in_array($curD, $eski[$key][1] ?? [], true))) {
                $upd['description'] = $desc;
            }
            if ($upd) {
                $db->update('seo_meta', $upd + ['updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        foreach (require dirname(__DIR__) . '/content/kategori-icerikleri.php' as $slug => $html) {
            $db->query("UPDATE tool_categories SET content = ?, updated_at = ? WHERE slug = ? AND (content IS NULL OR content = '')", [$html, $now, $slug]);
        }

        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $kurumsal = require dirname(__DIR__) . '/content/kurumsal-sayfalar.php';
        $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', ['hakkimizda']);
        if ($row && isset($kurumsal['hakkimizda'])
            && hash('sha256', $norm($row['content'])) === '7dfe8a1c79442399e5b477d332aeafed5d3a1ec7e6d1f1afa54140dd7c6d02bc') { // 0030 metni
            $db->update('pages', ['content' => $kurumsal['hakkimizda'][1], 'updated_at' => $now], 'slug = :s', ['s' => 'hakkimizda']);
        }

        $ayarlar = [
            ['home_tanim', 'Site Adı (alanadi.com), vergi, muhasebe, bordro ve SGK hesaplarını kolaylaştırmak için hazırlanmış ücretsiz, bağımsız bir çevrimiçi platformdur. Resmî bir kurum ya da vergi dairesi değildir; Gelir İdaresi Başkanlığı, Sosyal Güvenlik Kurumu (SGK) ya da e-Devlet ile bir bağlantısı yoktur.', 'genel', 'Ana sayfa "Site Adı nedir" paragrafı (düz metin; Hakkımızda ilk paragrafıyla aynı tanım)', 'textarea', 7],
            ['home_facts_not', 'Resmî kaynakta yayımlandıktan sonra güncellenir', 'genel', 'Ana sayfa "Güncel temel değerler" kutusunun notu', 'text', 9],
            ['home_trust_html', '<p>Her araç ilgili kanun ve tebliğdeki formülle hesap yapar; kullanılan oran ve tutarlar sayfada açıkça yazılır. Oranlar Resmî Gazete\'de ya da ilgili kurumun sitesinde yayımlandıktan sonra güncellenir; her sayfada son kontrol tarihi görünür.</p><p>Hesaplamalar tarayıcınızda yapılır, girdiğiniz tutarlar kaydedilmez. e-Arşiv aracında GİB şifreniz sunucuda saklanmaz; yalnızca oturum süresince kullanılır.</p>', 'genel', 'Ana sayfa "Hesaplar nasıl hazırlanıyor?" metni (HTML)', 'textarea', 8],
        ];
        foreach ($ayarlar as [$k, $v, $g, $label, $type, $sort]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$k])) {
                $db->insert('settings', ['skey' => $k, 'svalue' => $v, 'sgroup' => $g, 'label' => $label, 'stype' => $type, 'sort_order' => $sort, 'updated_at' => $now]);
            }
        }

        $adlar = [
            'maas-hesaplama' => ['Maaş Hesaplama (Brütten Nete)', 'Brütten Nete Maaş Hesaplama'],
            'emeklilik-hesaplama' => ['Emeklilik Yaşı ve Prim Günü Hesaplama', 'Emeklilik Hesaplama: Ne Zaman Emekli Olurum?'],
        ];
        foreach ($adlar as $slug => [$old, $new]) {
            $db->query('UPDATE tools SET name = ?, updated_at = ? WHERE slug = ? AND name = ?', [$new, $now, $slug, $old]);
        }
        Cache::clear();
        if (class_exists(App\Core\Tools::class)) {
            App\Core\Tools::flush();
        }
    },
];
