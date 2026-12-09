<?php
declare(strict_types=1);

/**
 * Kurumsal sayfa metinleri (Hakkımızda, Editoryal İlkeler).
 * {{yer_tutucu}} ifadeleri sayfa gösterilirken Site Ayarları → Yasal / Veri Sorumlusu değerleriyle doldurulur (App\Core\LegalText).
 * Metinler sitenin gerçek işleyişini anlatır; işleyiş değişirse metin de güncellenmelidir.
 * Dönüş: slug => [başlık, içerik, sıra]
 */
return [
    'hakkimizda' => ['Hakkımızda', <<<'HTML'
<p>{{site_adi}} (alanadi.com), vergi, muhasebe, bordro ve SGK hesaplarını kolaylaştırmak için hazırlanmış ücretsiz, bağımsız bir çevrimiçi platformdur. Sitede 100'ü aşkın hesaplama aracı, e-Arşiv fatura yardımcısı, beyanname ve ödeme takvimi ile resmî kurumların telefon rehberi bulunur; araçlar mali müşavirler, işletmeler ve çalışanlar için hazırlanır. {{site_adi}} resmî bir kurum değildir; Gelir İdaresi Başkanlığı, Sosyal Güvenlik Kurumu (SGK) ya da e-Devlet ile bir bağlantısı yoktur.</p>
<p>Kullanmak için üyelik gerekmez; ad, e-posta ya da kimlik bilgisi istenmez.</p>
<h2>Sitede neler var</h2>
<ul>
<li><strong>Hesaplama araçları:</strong> vergi (KDV, gelir vergisi, stopaj, damga vergisi gibi), bordro ve SGK (maaş, SGK primi, kıdem ve ihbar tazminatı gibi), faiz ve gecikme zammı, dönem sonu ve değerleme (amortisman, reeskont, yeniden değerleme gibi) ve ticari hesaplar için ayrı sayfalar; vergi kimlik numarası, TC kimlik numarası ve IBAN gibi numaraların biçimsel kontrolü.</li>
<li><strong>e-Arşiv fatura yardımcısı:</strong> kendi GİB e-Arşiv Portal hesabınızla fatura düzenlemenize yardımcı olur. GİB kullanıcı kodu ve şifreniz yalnızca GİB'e giriş isteğini iletmek için kullanılır; veritabanına, dosyaya ya da çerezlere yazılmaz.</li>
<li><strong>Beyanname ve ödeme takvimi:</strong> KDV, muhtasar ve prim hizmet, damga vergisi, geçici vergi, gelir ve kurumlar vergisi ile SGK ödemelerinin son günleri.</li>
<li><strong>Resmî kurum telefon rehberi:</strong> vergi daireleri, SGK il müdürlükleri ve sosyal güvenlik merkezleri ile diğer resmî kurumların santral ve servis numaraları.</li>
<li><strong>Oran sayfaları ve rehberler:</strong> gelir vergisi dilimleri, asgari ücret, SGK taban ve tavanı, kıdem tazminatı tavanı gibi değerlerin dönemlere göre listesi; e-Fatura ve e-Arşiv gibi konularda açıklamalar.</li>
</ul>
<h2>Resmî kurum değildir</h2>
<p>{{site_adi}} bir kamu kurumu değildir ve Gelir İdaresi Başkanlığı (GİB), SGK, e-Devlet ya da başka bir resmî kurum adına hizmet vermez. Beyanname verme, vergi ve prim ödeme gibi resmî işlemler kurumların kendi sistemlerinden yapılır: vergi işlemleri için <a href="https://dijital.gib.gov.tr">dijital.gib.gov.tr</a>, e-Devlet hizmetleri için <a href="https://www.turkiye.gov.tr">turkiye.gov.tr</a>. Sitedeki e-Arşiv yardımcısı da faturayı sizin GİB hesabınız üzerinden düzenler; GİB'in yerine geçmez.</p>
<h2>Veriler nereden alınır, nasıl güncellenir</h2>
<p>Oran ve tutarlar (vergi dilimleri, asgari ücret, SGK taban ve tavanı, kıdem tazminatı tavanı, gecikme zammı oranı gibi) Resmî Gazete, Gelir İdaresi Başkanlığı ve SGK gibi resmî kaynaklardan alınır, yürürlük tarihleriyle birlikte tutulur ve yeni değerler yayımlandığında güncellenir. Her araç sayfasında hesabın formülü, kullanılan oran ve tutarlar, en az bir sayısal örnek ve mevzuat dayanağı gösterilir; böylece sonuç elle de tekrarlanabilir. İçeriklerin nasıl hazırlandığı ve denetlendiği <a href="/editoryal-ilkeler">Editoryal İlkeler</a> sayfasında açıklanır.</p>
<h2 id="hazirlayan">Hazırlayan</h2>
<p>{{isleten_cumlesi}}Araçların formülleri, kullanılan oran ve tutarlar ile açıklama metinleri Resmî Gazete'de ve ilgili kurumların sitelerinde yayımlanan metinlerle karşılaştırılarak hazırlanır; her araç sayfasında mevzuat dayanağı ve son kontrol tarihi gösterilir. Bir hata fark ederseniz araç sayfasındaki "Hata bildir" bağlantısını ya da <a href="/iletisim">İletişim</a> sayfasını kullanabilirsiniz.</p>
<h2>Sınırlar</h2>
<p>Sitedeki sonuçlar bilgilendirme amaçlıdır. Somut bir işlemde sözleşme hükümleri, özel durumlar ve sonradan yapılan mevzuat değişiklikleri sonucu değiştirebilir; resmî işlemlerde kullanmadan önce sonucun kontrol edilmesi kullanıcının sorumluluğundadır (bkz. <a href="/kullanim-kosullari">Kullanım Koşulları</a>). Hesaplamaların çoğu tarayıcınızda yapılır; girdiğiniz değerler varsayılan olarak adres satırına yazılmaz. Ayrıntılar <a href="/gizlilik-politikasi">Gizlilik Politikası</a>'nda yer alır.</p>
<h2>Sık sorulan sorular</h2>
<h3>{{site_adi}} nedir?</h3>
<p>{{site_adi}} (alanadi.com), vergi, muhasebe, bordro ve SGK hesapları için 100'ü aşkın ücretsiz hesaplama aracı, e-Arşiv fatura yardımcısı, beyanname ve ödeme takvimi ile resmî kurum telefon rehberi sunan bağımsız bir çevrimiçi platformdur.</p>
<h3>{{site_adi}} resmî bir kurum mu?</h3>
<p>Hayır. {{site_adi}} resmî bir kurum değildir; Gelir İdaresi Başkanlığı, SGK ya da e-Devlet ile bir bağlantısı yoktur. Resmî işlemler dijital.gib.gov.tr ve turkiye.gov.tr üzerinden yapılır.</p>
<h3>{{site_adi}} sitesini kim hazırlıyor?</h3>
<p>{{isleten_cumlesi}}Hesaplamaların nasıl hazırlandığı ve kontrol edildiği <a href="/editoryal-ilkeler">Editoryal İlkeler</a> sayfasında açıklanır.</p>
<h3>{{site_adi}} vergi dairesi mi?</h3>
<p>Hayır. {{site_adi}} bir vergi dairesi değildir ve vergi dairesi adına işlem yapmaz. Beyanname, ödeme ve dilekçe gibi işlemler vergi dairesinden ya da dijital.gib.gov.tr üzerinden yapılır; vergi dairelerinin telefon numaraları <a href="/kurum-numaralari">resmî kurum telefon rehberinde</a> yer alır.</p>
<h3>Hesaplamalar ücretsiz mi?</h3>
<p>Evet. Tüm araçlar ücretsizdir ve üyelik gerektirmez. Sonuçlar bilgilendirme amaçlıdır; resmî bir işlemde kullanmadan önce kontrol edilmelidir.</p>
<h3>Veriler nereden alınıyor?</h3>
<p>Oran ve tutarlar Resmî Gazete, Gelir İdaresi Başkanlığı ve SGK gibi resmî kaynaklardan alınır ve yeni değerler yayımlandığında güncellenir. Her araç sayfasında kullanılan değerler ve mevzuat dayanağı gösterilir.</p>
HTML, 10],

    'editoryal-ilkeler' => ['Editoryal İlkeler', <<<'HTML'
<p>Bu sayfa, {{site_adi}} sitesindeki hesaplama araçlarının ve bilgi sayfalarının hangi kurallarla hazırlandığını ve nasıl kontrol edildiğini açıklar.</p>
<h2>Mevzuat dayanağı ve resmî kaynak</h2>
<ul>
<li>Her hesaplamanın dayandığı kanun, yönetmelik, tebliğ veya kurul kararı aracın "Yasal dayanak" bölümünde madde numarasıyla belirtilir.</li>
<li>Oran ve tutarlar yalnızca resmî kaynaklardan alınır: Resmî Gazete, mevzuat.gov.tr, Gelir İdaresi Başkanlığı, Sosyal Güvenlik Kurumu, TÜİK ve ilgili bakanlık duyuruları. İkincil kaynaklardaki değerler resmî metinle karşılaştırılmadan kullanılmaz.</li>
<li>Her araç sayfasında kaynağın son kontrol tarihi yazılır.</li>
</ul>
<h2>Formül ve örnek</h2>
<ul>
<li>Formül sayfada açıkça yazılır; yuvarlama kuralları belirtilir.</li>
<li>Her araçta en az bir gerçek sayısal örnek bulunur. Örnekler aracın kendi hesabıyla yeniden üretilerek doğrulanır.</li>
<li>Henüz açıklanmamış bir oran için tahmin yapılmaz; araç bu değeri kullanıcıdan ister veya açıklanınca güncellenir.</li>
</ul>
<h2>Dil ve anlatım</h2>
<ul>
<li>Metinler sade Türkçe ile yazılır; mesleki terimler ilk geçtikleri yerde açıklanır.</li>
<li>Bir kuralın istisnası veya sonucu değiştirebilecek özel durumlar, konusunu adlandıran ayrı bir başlık altında belirtilir.</li>
<li>Başka sitelerin metinleri kopyalanmaz; içerik resmî metinlerden ve hesabın kendisinden hareketle yazılır.</li>
</ul>
<h2>Beta etiketi</h2>
<p>Bir aracın kullandığı oran veya kuralın resmî kaynaktan tam olarak doğrulanamadığı durumlarda araç <strong>beta</strong> olarak işaretlenir. Beta etiketi, sonucun ek kontrol gerektirdiğini gösterir; doğrulama tamamlanınca etiket kaldırılır.</p>
<h2>Yıllık güncelleme</h2>
<p>Vergi dilimleri, asgari ücret, SGK prime esas kazanç sınırları, harç ve ceza tutarları gibi parametreler her yıl ya da her dönem başında yeniden kontrol edilir. Değerler yürürlük tarihleriyle tutulur; geçmiş bir tarih için hesap yapıldığında o tarihte geçerli değer kullanılır.</p>
<h2 id="oranlar-nasil-guncellenir">Oranlar nasıl güncellenir</h2>
<p>Oran ve tutarlar iki yoldan gelir. Hangisinden gelirse gelsin değer, hesaplama araçlarının ve oran sayfalarının okuduğu aynı kayda yürürlük tarihiyle yazılır; önceki dönemin değeri silinmez.</p>
<ul>
<li><strong>Yapılandırılmış veri yayımlayan kaynaklar her gün kontrol edilir.</strong> Her sabah saat 03.00'ten sonra TÜİK bültenleri (TÜFE ve Yİ-ÜFE endeksleri, kira artış oranı, emekli ve memur zammına esas altı aylık enflasyon), TCMB tabloları (reeskont ve avans faizi, kredi kartı azami faizleri), Resmî Gazete fihristi (gecikme zammı, tecil faizi, yeniden değerleme oranı) ve GİB vergi takvimi okunur.</li>
<li><strong>Okunan değer önce denetlenir.</strong> Değer beklenen aralıkta mı, önceki dönemle tutarlı mı, ay atlanmış mı diye bakılır. Bu denetimden geçen ve doğrudan yayımlanan bir veriden okunan değer (ör. TÜİK endeksi, TCMB faizi) siteye işlenir. Resmî Gazete metninden okunan ya da başka verilerden türetilen değerler ise öneri olarak bekletilir ve resmî metinle karşılaştırılmadan yayına alınmaz. Kaynağa ulaşılamazsa ya da sayfa beklenen biçimde değilse hiçbir değer değişmez.</li>
<li><strong>Diğer değerler resmî metin yayımlanınca girilir.</strong> Asgari ücret, gelir vergisi dilimleri, memur katsayıları, MTV ve harç tutarları gibi kararla ya da tebliğle belirlenen değerler; Resmî Gazete'de, Hazine ve Maliye Bakanlığı genelgesinde ya da kurumun duyurusunda yayımlandıktan sonra girilir. Haberlerdeki beklenti ve senaryo rakamları girilmez.</li>
<li><strong>İkinci kontrol.</strong> Elle girilen değer önce taslak olarak kaydedilir ve sitede görünmez. Resmî metindeki tablo ya da örnekle yeniden karşılaştırıldıktan sonra yayına alınır; yayına alındığı anda bağlı araçlar ve sayfalar yeni değeri kullanır.</li>
</ul>
<p>Yeni yılın değerlerinden hangilerinin açıklandığı ve siteye ne zaman işlendiği <a href="/oranlar/zam-ve-oran-tablosu">2027 zam ve oran tablosunda</a> tarih ve saatiyle görünür.</p>
<h2>Hata bildirimi ve düzeltme</h2>
<p>Her araç sayfasında bir "Hata bildir" bağlantısı bulunur. Bildirilen hatalar incelenir; düzeltme yapıldığında aracın güncelleme tarihi değişir. Bildirim yaparken hangi değerleri girdiğinizi ve beklediğiniz sonucu yazmanız incelemeyi kolaylaştırır (bkz. <a href="/iletisim">İletişim</a>). Bildirime GİB kullanıcı kodu, şifre veya gerekmedikçe T.C. kimlik numarası gibi kişisel bilgiler eklemeyin. Bir hata birden fazla aracı etkiliyorsa, örneğin ortak kullanılan bir oran yanlış girilmişse, düzeltme o oranı kullanan bütün araçlara birlikte yansıtılır.</p>
<h2 id="duzeltme-gunlugu">Düzeltme günlüğü</h2>
<p>Sitedeki içerikte bulunan bilgi hataları ve yapılan düzeltmeler. Yazım, biçim ve tasarım değişiklikleri bu listeye girmez; oranların dönemsel güncellemesi düzeltme sayılmaz.</p>
<ul>
<li><strong>08.12.2026, <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplama</a>:</strong> KDV Genel Uygulama Tebliğinde değişiklik yapan Seri No: 41 tebliğin Resmî Gazete tarihi 01.04.2022 yazılmıştı; doğrusu 21.04.2022, sayı 31816. Bağlantı da bu sayıya yönlendirildi.</li>
<li><strong>08.12.2026, <a href="/araclar/fazla-mesai-hesaplama">fazla mesai hesaplama</a>:</strong> Damga Vergisi Genel Tebliği (Seri No: 71) için verilen Resmî Gazete künyesi 31.12.2025 tarihli asıl sayıyı gösteriyordu; tebliğ aynı günün 5. mükerrer sayısında yayımlandı. Künye ve bağlantı düzeltildi.</li>
<li><strong>07.12.2026, <a href="/kurum-numaralari">kurum numaraları</a>:</strong> Başakşehir Vergi Dairesinin kodu boş görünüyordu; GİB listesindeki 034299 kodu eklendi.</li>
<li><strong>07.12.2026, kurum numaraları:</strong> Tuzla Vergi Dairesinin adresinde kapı numarası "No:48/A" yazılmıştı; GİB İstanbul Defterdarlığı adres listesine göre doğrusu "No:47/A B Blok".</li>
</ul>
<h2>Dış veri kaynakları</h2>
<p>Sayfa arka planındaki hava görünümü İstanbul'un anlık hava durumunu yansıtır. Bu veri <a href="https://open-meteo.com/" rel="noopener">Open-Meteo</a> servisinden saatte en fazla bir kez sunucu tarafından alınır ve <a href="https://creativecommons.org/licenses/by/4.0/deed.tr" rel="noopener">CC BY 4.0</a> lisansıyla kullanılır. İstekte ziyaretçiye ait hiçbir bilgi gönderilmez; hava verisi hiçbir hesaplamada kullanılmaz.</p>
<h2>Sınırlar</h2>
<p>İçerikler genel bilgilendirme amacıyla hazırlanır ve kişiye özel danışmanlık yerine geçmez. Mevzuat yayımlandıktan sonra sitedeki güncellemeye kadar kısa bir süre geçebilir; bu nedenle sayfadaki son kontrol tarihine dikkat edin.</p>
HTML, 20],
];
