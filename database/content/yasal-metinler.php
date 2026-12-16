<?php
declare(strict_types=1);

/**
 * Yasal sayfa metinleri (ilk kurulum: dev/seed-data.php; mevcut kurulum: database/migrations/0002_yasal_metinler.php).
 * {{yer_tutucu}} ifadeleri sayfa gösterilirken Site Ayarları → Yasal / Veri Sorumlusu değerleriyle doldurulur (App\Core\LegalText).
 * Metinler sitenin gerçek davranışını anlatır; davranış değişirse metin de güncellenmelidir.
 * Dönüş: slug => [başlık, içerik, sıra]
 */
return [
    'iletisim' => ['İletişim', <<<'HTML'
<p>Hesaplamalarla ilgili hata bildirimi, öneri ve kişisel verilerinize ilişkin başvurularınız için aşağıdaki iletişim bilgilerini kullanabilirsiniz.</p>
<ul>
<li><strong>Sorumlu kişi:</strong> {{veri_sorumlusu}}</li>
<li><strong>E-posta:</strong> {{eposta_baglanti}}</li>
<li><strong>Adres:</strong> {{adres}}</li>
{{kep_satiri}}
</ul>
<h2>Hata bildirirken</h2>
<p>Hangi aracı kullandığınızı, girdiğiniz değerleri ve beklediğiniz sonucu yazmanız incelemeyi hızlandırır. Bildirilen hatalar incelenir; düzeltme yapılırsa ilgili aracın sayfasındaki güncelleme tarihi değişir.</p>
<p>Lütfen e-postanıza GİB kullanıcı kodu, şifre, SMS doğrulama kodu ya da gerekmedikçe T.C. kimlik numarası gibi bilgiler eklemeyin.</p>
<h2>Kapsam</h2>
<p>Sitede genel bir iletişim formu bulunmaz; araç ve içerik hataları için her araç sayfasındaki <a href="/hata-bildir">Hata bildir</a> bağlantısını kullanabilirsiniz (e-posta adresi isteğe bağlıdır). E-posta yoluyla kişiye özel vergi, muhasebe ya da bordro danışmanlığı verilmez; araçların sonuçları bilgilendirme amaçlıdır (bkz. <a href="/kullanim-kosullari">Kullanım Koşulları</a>).</p>
<h2>WhatsApp ile mali müşavire danışma</h2>
<p>{{site_adi}} bağımsız bir bilgi sitesidir ve mali müşavirlik hizmeti vermez; WhatsApp bağlantısı siteden ayrı bir mali müşavirlik bürosuna gider.</p>
<p>Kişiye özel vergi, muhasebe ya da bordro sorularınız için sayfaların sağ altındaki WhatsApp bağlantısıyla bir mali müşavire yazabilirsiniz. Mesajlarınız WhatsApp üzerinden {{whatsapp_yanitlayan}} tarafından yanıtlanır; bu yazışma {{site_adi}} sitesinin hesaplama araçlarından ve yukarıdaki e-posta iletişiminden ayrıdır. Bağlantı sizi doğrudan WhatsApp'a yönlendirir; mesaj içerikleri {{site_adi}} sitesine iletilmez ve sitede saklanmaz.</p>
HTML, 30],

    'gizlilik-politikasi' => ['Gizlilik Politikası', <<<'HTML'
<p>Bu sayfa, {{site_adi}} sitesini kullanırken hangi bilgilerin nerede işlendiğini sade bir dille özetler. Hukuki ayrıntılar <a href="/kvkk-aydinlatma-metni">KVKK Aydınlatma Metni</a>'nde, çerezler <a href="/cerez-politikasi">Çerez Politikası</a>'nda yer alır.</p>
<h2>Kısaca</h2>
<ul>
<li>Sitede üyelik yoktur; hesaplama araçlarını kullanmak için ad, e-posta ya da kimlik bilgisi istenmez.</li>
<li>Hesaplama araçlarına girdiğiniz tutarlar veritabanına kaydedilmez.</li>
<li>e-Arşiv aracında GİB kullanıcı kodunuz ve şifreniz hiçbir yere kaydedilmez.</li>
<li>Analitik (ziyaret istatistiği) çerezleri yalnızca siz onay verirseniz kullanılır.</li>
</ul>
<h2>Hesaplama araçları</h2>
<p>Hesaplamalar tarayıcınızda yapılır. Tarayıcınızda JavaScript kapalıysa form sunucumuza gönderilir, sonuç hesaplanıp size gösterilir ve girdiler saklanmaz. Girdiler adres satırına yazılmaz; bu nedenle tarayıcı geçmişinde ve sunucu erişim kayıtlarında tutarlarınız yer almaz.</p>
<p>"Bağlantıyı paylaş" düğmesine basarsanız girdiler bağlantının içine eklenir. Bu bağlantıyı açan herkes aynı değerleri görür; paylaşmadan önce içeriğini kontrol edin. Girdi içeren sayfalar arama motorlarının dizinine kapalıdır. VKN ve IBAN doğrulama araçlarında bu düğme bulunmaz.</p>
<p>T.C. kimlik numarası doğrulama gibi bazı araçlar yalnızca tarayıcınızda çalışır ve girdiyi sunucuya hiç göndermez.</p>
<h2>e-Arşiv Fatura aracı</h2>
<ul>
<li>GİB kullanıcı kodu ve şifreniz yalnızca GİB e-Arşiv Portal'a giriş isteğini iletmek için kullanılır; veritabanına, dosyaya, günlük kayıtlarına veya çerezlere yazılmaz.</li>
<li>GİB'in verdiği oturum anahtarı tarayıcınıza özgü bir anahtarla şifrelenerek, GİB'in oturum çerezleri de aynı şekilde şifrelenerek yalnızca oturumunuz süresince sunucuda tutulur. Çıkış yaptığınızda ya da {{earsiv_dakika}} dakika işlem yapmadığınızda GİB oturumu kapatılır ve bu bilgiler silinir.</li>
<li>Fatura, alıcı ve mal/hizmet bilgileri GİB'e iletilmek üzere işlenir; sunucumuzda saklanmaz. Faturalarınız GİB sisteminde, GİB'in kurallarına göre tutulur.</li>
<li>Alıcı defteri, mal/hizmet defteri ve isterseniz "kullanıcı kodumu hatırla" bilgisi yalnızca kendi tarayıcınızda saklanır; bu verilere erişimimiz yoktur. Tarayıcı verilerini silerek kaldırabilirsiniz.</li>
<li>Kötüye kullanımı önlemek için giriş denemeleri kısa süreli sayılır; bu sayaçlarda kullanıcı kodu ve IP adresi değil, bunlardan üretilen geri döndürülemez özet kullanılır; sayaç 15 dakika sonra dikkate alınmaz ve en geç 24 saat içinde silinir.</li>
</ul>
<h2>WhatsApp ile iletişim</h2>
<p>Sayfalarda gösterilen WhatsApp düğmesi yalnızca bir bağlantıdır: sayfa açıldığında WhatsApp'a veri gönderilmez, WhatsApp betiği ya da çerezi yüklenmez ve düğmeye bastığınızda hangi sayfadan geldiğiniz bilgisi iletilmez. Düğmeye basarsanız Meta Platforms'a ait WhatsApp hizmetine yönlendirilirsiniz; orada telefon numaranız ve yazdığınız mesajlar WhatsApp'ın kendi gizlilik politikasına göre işlenir ve yurt dışındaki sunuculara aktarılabilir. Mesajlarınızda GİB şifresi, T.C. kimlik numarası gibi bilgiler paylaşmayın.</p>
<h2>Yardım penceresi</h2>
<p>Sayfaların sağ altındaki yardım penceresi hazır yanıtlarla çalışır; yazdığınız sorular yapay zekâ hizmetlerine ya da üçüncü kişilere gönderilmez. Konuşma yalnızca tarayıcınızın oturum deposunda tutulur ve sekme kapanınca silinir. Hazır yanıtla karşılanamayan sorular; rakamlar ve e-posta adresleri silinerek, IP adresi, saat ve çerez bilgisi olmadan, yalnızca hazır yanıtları geliştirmek için saklanır. Özel ad, sağlık ya da aile bilgisi içerebilecek sorular hiç saklanmaz. Saklanan sorular son sorulduğu günden 1 yıl sonra otomatik silinir; yönetim panelinden daha önce de silinebilir. Pencerenin kullanımı yalnızca günlük toplam sayılarla izlenir. Kötüye kullanıma karşı, IP adresinden üretilen geri döndürülemez bir özetle kısa süreli istek sayımı yapılır.</p>
<h2>Sunucu kayıtları</h2>
<p>Site kendi sunucusunda çalışır. Web sunucusu, güvenlik ve hataların giderilmesi için her istekte IP adresini, tarih-saati, istek türünü, istenen sayfanın yolunu (sorgu parametreleri olmadan), yanıt durumunu ve tarayıcı bilgisini erişim kayıtlarına yazar. Bir istek sunucuda hataya yol açarsa hata kayıtlarına IP adresi, isteğin tam satırı (sorgu parametreleri dahil) ve varsa geldiğiniz sayfanın adresi yazılabilir. Bu kayıtlar her gün döndürülür ve en geç 8 gün içinde otomatik silinir. Uygulama hata kayıtlarına parola, kullanıcı kodu, SMS kodu ve benzeri bilgiler yazılmaz.</p>
<p>Sitenin sunucusu Almanya'daki bir veri merkezindedir; bu sayfada anlatılan veriler yurt dışındaki bu sunucuda işlenir ve saklanır.</p>
<h2>Yedekler</h2>
<p>Veri kaybına karşı sitenin veritabanı ve yüklenen dosyalar her gece ve her yazılım güncellemesinden önce yedeklenir. Yedeklerin şifrelenmemiş kopyaları site sunucusunda 14 gün tutulur. Her yedeğin bir kopyası da sunucuda şifrelendikten sonra GitHub'ın (GitHub, Inc.) yurt dışındaki sunucularında, herkese kapalı bir depoda saklanır; şifre çözme anahtarı GitHub'a verilmez. Şifreli kopyalar her yıl yeni bir depoya yazılır ve her yılın deposu, o yıl bittikten bir yıl sonra silinir; böylece şifreli bir kopya en çok 2 yıl saklanır. Saklama süresi dolup sitenin veritabanından silinen bir kaydın yedeklerdeki kopyası, o yedeğin saklama süresi dolana kadar kalabilir.</p>
<h2>Ziyaret istatistiği (çerezsiz)</h2>
<p>Güvenlik (kötü amaçlı tarama ve aşırı isteklerin tespiti) ve ziyaret istatistiği için site, görüntülenen her sayfada IP adresinizi, tarih-saati, sayfa adresini (sorgu parametreleri olmadan), tarayıcı bilgisini, tarayıcınızın dil ayarındaki ilk dili (ör. "tr") ve IP adresinden tahmin edilen ülke/şehri kendi veritabanına yazar. Başka bir siteden geldiyseniz o sitenin yalnızca alan adı, site içinde bir sayfadan geldiyseniz o sayfanın yalnızca yolu kaydedilir. Ziyaretçilere bu amaçla çerez konmaz; tarayıcı deposu ya da parmak izi betiği de kullanılmaz. Tekil ziyaretçi sayımı; IP adresi, tarayıcı türü ve ilk dilden, her gün yenilenen ve gün bitince silinen gizli bir anahtarla üretilen tek yönlü bir özetle yapılır. Bu nedenle aynı ziyaretçi farklı günlerde eşleştirilemez. 30 dakikadan kısa aralıklarla açılan sayfalar tek ziyaret sayılır. Ağ değiştirdiğinizde (ör. Wi-Fi'dan mobil ağa geçince) IP adresiniz değişse de, site içindeki bir sayfadan açtığınız sayfa aynı tarayıcı türü ve dille son 30 dakikadaki ziyaretinize bağlanabilir. Site yöneticisinin kendi ziyaretleri, yöneticinin tarayıcısındaki bir çerezle; bu çerezin olmadığı cihazlarda ise o gün açık bir yönetim paneli oturumunun IP adresi ve tarayıcı türüyle eşleşerek ayrılır. Bu yüzden yöneticiyle aynı ağdan aynı tarayıcı türüyle gelen başka birinin ziyaretleri de yönetici ziyareti sayılabilir.</p>
<p>Tam IP adresi ve tam tarayıcı bilgisi 7 gün sonra kısaltılır: IP adresinin son bölümü silinir, tarayıcı bilgisi tarayıcı, ana sürüm, işletim sistemi ve cihaz türüne indirgenir. Ayrıntı kayıtları 30 gün sonra otomatik silinir. Sonrasında yalnızca IP adresi ve tarayıcı bilgisi içermeyen ziyaret özetleri (400 gün) ile kimliği doğrudan belirlemeyen toplam sayılar kalır; ziyaret özetlerinin başlangıç ve bitiş zamanı 30 günden sonra saat düzeyine yuvarlanır. Ziyaret ayrıntı kayıtları ve ziyaret özetleri site yedeklerine alınmaz. Ayrıntı <a href="/kvkk-aydinlatma-metni">KVKK Aydınlatma Metni</a>'ndedir.</p>
<h2>Değişiklikler</h2>
<p>Bu metin sitenin işleyişi değiştiğinde güncellenir; son güncelleme tarihi sayfanın başında yer alır.</p>
HTML, 40],

    'kvkk-aydinlatma-metni' => ['KVKK Aydınlatma Metni', <<<'HTML'
<p>Bu metin, 6698 sayılı Kişisel Verilerin Korunması Kanunu'nun ("Kanun") 10. maddesi ve Aydınlatma Yükümlülüğünün Yerine Getirilmesinde Uyulacak Usul ve Esaslar Hakkında Tebliğ uyarınca, {{site_adi}} ({{site_adresi}}) sitesinde işlenen kişisel veriler hakkında sizi bilgilendirmek amacıyla hazırlanmıştır.</p>
<h2>1. Veri sorumlusu</h2>
<ul>
<li><strong>Ad soyad / unvan:</strong> {{veri_sorumlusu}}</li>
{{oda_satiri}}
<li><strong>Adres:</strong> {{adres}}</li>
<li><strong>E-posta:</strong> {{eposta_baglanti}}</li>
{{kep_satiri}}
</ul>
<h2>2. İşlenen kişisel veriler, amaçlar ve hukuki sebepler</h2>
<table class="tbl-kvkk">
<thead><tr><th>Kullanım</th><th>Veriler</th><th>Amaç</th><th>Hukuki sebep (Kanun md. 5)</th><th>Saklama</th></tr></thead>
<tbody>
<tr><td>Siteyi ziyaret (sunucu kayıtları)</td><td>IP adresi, tarih-saat, istek türü, istenen sayfanın yolu (erişim kayıtlarında sorgu parametreleri olmadan), yanıt durumu, tarayıcı bilgisi; sunucuda hataya yol açan isteklerde ayrıca isteğin tam satırı (sorgu parametreleri dahil) ve varsa gelinen sayfanın adresi</td><td>Bilgi güvenliğinin sağlanması, hizmetin sürdürülmesi ve hataların giderilmesi, hukuki yükümlülüklerin yerine getirilmesi</td><td>Hukuki yükümlülük (5/2-ç), meşru menfaat (5/2-f)</td><td>Sitenin kendi sunucusundaki web sunucusu erişim ve hata kayıtlarında; kayıtlar her gün döndürülür ve en geç 8 gün içinde otomatik silinir</td></tr>
<tr><td>Ziyaret istatistiği ve site güvenliği (çerezsiz)</td><td>IP adresi, tarih-saat, istenen sayfa adresi (sorgu parametreleri olmadan), istek türü ve yanıt durumu, tarayıcı kimliği (cihaz türü, tarayıcı ve ana sürümü, işletim sistemi bundan çıkarılır), tarayıcının dil ayarındaki yalnızca ilk dil (ör. "tr"), IP adresinden yerel veritabanıyla tahmin edilen ülke ve şehir. Başka bir siteden gelindiyse o sitenin yalnızca alan adı (tam adres ve arama terimi kaydedilmez), site içindeki bir sayfadan gelindiyse o sayfanın yalnızca yolu (sorgu parametreleri olmadan). Ziyaretçilere çerez konmaz; tarayıcı deposu ya da parmak izi betiği kullanılmaz. Tekil ziyaretçi sayımı için IP adresi, tarayıcı türü ve ilk dilden, her gün yenilenen ve gün bitince silinen gizli bir anahtarla tek yönlü bir özet üretilir; anahtar silindikten sonra özet yeniden üretilemez ve aynı ziyaretçi farklı günlerde eşleştirilemez. Aynı özetle 30 dakikadan kısa aralıklarla açılan sayfalar tek ziyaret sayılır. IP adresi değiştiğinde (ör. Wi-Fi'dan mobil ağa geçişte) istek site içindeki bir sayfadan geliyorsa, o gün ilk kez görülen yeni özet; aynı tarayıcı türü ve ilk dille son 30 dakika içinde o sayfayı görüntülemiş bir ziyarete bağlanır ve ziyaret sürdürülmüş sayılır. Site yöneticisinin kendi ziyaretleri, yöneticinin tarayıcısına konan bir çerezle; bu çerezin bulunmadığı cihazlarda ise o gün açık bir yönetim paneli oturumunun IP adresi ve tarayıcı türüyle (tarayıcı, ana sürüm, işletim sistemi, cihaz türü) aynı olan ziyaretler olarak ayırt edilir. Bu nedenle yöneticiyle aynı ağdan aynı tarayıcı türüyle gelen başka bir kişinin ziyaretleri de yönetici ziyareti sayılabilir</td><td>Bilgi güvenliğinin sağlanması (kötü amaçlı tarama, aşırı istek ve bot trafiğinin tespiti) ve site ziyaret istatistiklerinin (ziyaret sayısı, giriş ve çıkış sayfaları, trafik kaynağı) oluşturulması. İsteklerin otomatik bir program (bot) olup olmadığı otomatik olarak puanlanır; bu puan yalnızca istatistiklerin ayrılmasında kullanılır, siteye erişiminizi etkilemez</td><td>Meşru menfaat (5/2-f)</td><td>Ayrıntı kayıtları 30 gün; ardından otomatik silinir. Tam IP adresi ve tam tarayıcı kimliği yalnızca ilk 7 gün tutulur; ardından IP adresi kısaltılır (IPv4'te son bölüm, IPv6'da ilk 48 bitten sonrası silinir) ve tarayıcı kimliği tarayıcı, ana sürüm, işletim sistemi ve cihaz türüne indirgenir. IP adresi ve tarayıcı kimliği içermeyen ziyaret özetleri (giriş ve çıkış sayfası, sayfa sayısı, süre, kaynak, cihaz türü, ülke) 400 gün tutulur; 30 günden sonra günlük ziyaretçi özetinden ayrılır, başlangıç ve bitiş zamanları saat düzeyine yuvarlanır ve sayfa görüntülemesi olmayan ziyaret özetleri silinir; kimliği doğrudan belirlemeyen günlük ve saatlik toplam sayılar süresiz tutulur. Ziyaret ayrıntı kayıtları ve ziyaret özetleri site yedeklerine alınmaz (yedeklerde yalnızca toplam sayılar bulunur); Aralık 2026'dan önce alınmış, yalnızca veri sorumlusunun açabildiği şifreli yedeklerde eski kayıtlar bulunabilir. Bu yedekler yalnızca sitenin geri yüklenmesi için tutulur</td></tr>
<tr><td>Hesaplama araçları</td><td>Girilen tutar ve tarihler; VKN veya IBAN doğrulamada girilen numara</td><td>İstenen hesaplamanın yapılması</td><td>Sözleşmenin kurulması ve ifası (5/2-c)</td><td>Saklanmaz; hesaplama tarayıcıda ya da (JavaScript kapalıysa) yalnızca yanıt üretilirken sunucuda yapılır</td></tr>
<tr><td>e-Arşiv Fatura aracı</td><td>GİB kullanıcı kodu ve şifre; GİB oturum anahtarı ve oturum çerezleri; fatura, alıcı (ad soyad/unvan, VKN/TCKN, adres) ve mal/hizmet bilgileri</td><td>Kullanıcının talebiyle GİB e-Arşiv Portal'a giriş yapılması ve fatura işlemlerinin GİB'e iletilmesi</td><td>Sözleşmenin kurulması ve ifası (5/2-c)</td><td>Kullanıcı kodu, şifre ve fatura bilgileri saklanmaz. Şifreli oturum anahtarı ve şifreli GİB oturum çerezleri yalnızca oturum süresince tutulur; çıkışta ya da {{earsiv_dakika}} dakika hareketsizlikte silinir</td></tr>
<tr><td>Kötüye kullanımın önlenmesi</td><td>IP adresi ve GİB kullanıcı kodundan üretilen geri döndürülemez özet</td><td>Kaba kuvvet girişimlerinin ve aşırı isteklerin engellenmesi</td><td>Meşru menfaat (5/2-f)</td><td>En fazla 24 saat (numara ekleme talebi formundaki IP özeti için aşağıdaki ayrı süre geçerlidir)</td></tr>
<tr><td>Yönetim paneli (yalnızca site yöneticileri ve panele giriş deneyenler)</td><td>Girilen kullanıcı adı, IP adresi, tarih-saat; yöneticilerin yaptığı işlemlerin kaydı</td><td>Yetkisiz erişimin engellenmesi ve işlemlerin denetlenebilmesi</td><td>Meşru menfaat (5/2-f)</td><td>Giriş denemeleri 30 gün, yönetici işlem kayıtları 2 yıl</td></tr>
<tr><td>Hata bildirimi formu (/hata-bildir)</td><td>Hata açıklaması, ilgili sayfa adresi; isteğe bağlı e-posta adresi (IP adresi kaydedilmez)</td><td>Araç ve içeriklerdeki hataların düzeltilmesi; e-posta verildiyse düzeltme hakkında dönüş yapılması</td><td>Meşru menfaat (5/2-f); e-posta için ilgili kişinin talebiyle sözleşmenin kurulması (5/2-c)</td><td>E-posta adresi en geç 1 yıl, bildirim kaydı 2 yıl</td></tr>
<tr><td>Numara ekleme talebi formu (/kurum-numaralari)</td><td>Talep içeriği (kurum, birim, telefon ve dahili numarası, açıklama, isteğe bağlı kaynak bilgisi); isteğe bağlı e-posta adresi; IP adresinden üretilen geri döndürülemez özet (IP adresinin kendisi ve ad soyad kaydedilmez)</td><td>Kurum numaraları rehberinin güncel tutulması için talebin incelenmesi; aynı kaynaktan aşırı ve yinelenen taleplerin engellenmesi; e-posta verildiyse talep hakkında dönüş yapılması</td><td>Meşru menfaat (5/2-f); e-posta için ilgili kişinin talebiyle sözleşmenin kurulması (5/2-c)</td><td>IP özeti 30 gün, e-posta adresi en geç 1 yıl; reddedilen talepler 90 gün sonra silinir. Onaylanan talebin numara bilgisi rehberde yayımlanır; talep kaydı bu kişisel alanlar boşaltılmış olarak tutulur</td></tr>
<tr><td>Yardım penceresi</td><td>Pencereye yazılan soru. Hazır yanıtla karşılanamayan sorularda: rakamları ve e-posta adresleri silinmiş, küçük harfe çevrilmiş metin (en çok 120 karakter), kaç kez sorulduğu, ilk ve son sorulduğu gün. Özel ad, sağlık ya da aile bilgisi içerebilecek sorular hiç kaydedilmez. IP adresi, saat, çerez ya da oturum bilgisi bu kayıtlarda yer almaz.</td><td>Sorunun yanıtlanması; hazır yanıtların geliştirilmesi</td><td>Meşru menfaat (5/2-f)</td><td>Yanıtlanan soru saklanmaz; yanıtlanamayan sorular son sorulduğu günden 1 yıl sonra otomatik silinir, yönetim panelinden daha önce silinebilir</td></tr>
<tr><td>Site araması</td><td>Arama kutusuna yazılan sorgu (küçük harfe çevrilmiş, en çok 80 karakter), sonuç sayısı, aramanın yapıldığı gün ve yüzey (öneri kutusu / arama sayfası). IP adresi, çerez ya da oturum bilgisi bu kayıtla ilişkilendirilmez; T.C. kimlik, vergi kimlik, IBAN, e-posta ve telefon numarası biçimindeki sorgular hiç kaydedilmez</td><td>Aranıp bulunamayan içeriklerin tespiti ve site aramasının iyileştirilmesi</td><td>Meşru menfaat (5/2-f)</td><td>90 gün; ardından otomatik silinir</td></tr>
<tr><td>E-posta ile iletişim</td><td>Ad soyad, e-posta adresi, mesaj içeriği</td><td>Başvuru, hata bildirimi ve önerilerin yanıtlanması</td><td>Sözleşmenin kurulması ve ifası (5/2-c), meşru menfaat (5/2-f)</td><td>Talebin sonuçlanmasından itibaren 1 yıl</td></tr>
<tr><td>Analitik çerezler (yalnızca onay verirseniz)</td><td>Çerez kimliği, görüntülenen sayfalar, cihaz ve tarayıcı bilgisi, yaklaşık konum</td><td>Ziyaret istatistiklerinin oluşturulması ve sitenin geliştirilmesi</td><td>Açık rıza (5/1)</td><td>Çerez Politikası'nda belirtilen süre; onayınızı istediğiniz an geri alabilirsiniz</td></tr>
</tbody>
</table>
<p>Hesaplama araçlarını kullanmak için kişisel veri girmeniz gerekmez. Sitede üyelik ve reklam bulunmaz; kişisel veri alanı içeren formlar hata bildirimi formu ile kurum numaraları rehberindeki numara ekleme talebi formudur. İkisinde de ad soyad istenmez ve e-posta adresi isteğe bağlıdır.</p>
<p><strong>WhatsApp ile yazışma:</strong> Sayfaların sağ altındaki WhatsApp düğmesi yalnızca bir bağlantıdır; {{site_adi}} sitesi bu bağlantı üzerinden gönderdiğiniz mesajları, telefon numaranızı ya da WhatsApp profil bilgilerinizi almaz ve saklamaz. Bu bilgiler WhatsApp (Meta Platforms) altyapısında, WhatsApp'ın kendi gizlilik politikasına göre ve yurt dışındaki sunucularda da işlenebilir; ayrıca mesajlarınızı yanıtlayan {{whatsapp_yanitlayan}} tarafından, sorunuzun yanıtlanması amacıyla kendi veri sorumluluğu altında işlenir. Bu yazışmalara ilişkin taleplerinizi mesajlaştığınız mali müşavire ya da ofise iletebilirsiniz.</p>
<p><strong>Yardım penceresi:</strong> Sayfaların sağ altındaki yardım penceresi hazır yanıtlarla çalışır; yazdığınız sorular yapay zekâ hizmetlerine ya da üçüncü kişilere gönderilmez. Konuşmanın kendisi yalnızca tarayıcınızın oturum deposunda (sessionStorage) tutulur ve sekme kapanınca silinir; sunucuya yalnızca yanıt aranan soru gider. Hangi konuların açıldığı, WhatsApp'a geçildiği ya da "çözüldü" dendiği yalnızca günlük toplam sayı olarak tutulur. Penceredeki WhatsApp seçeneğine basarsanız hazır mesaja konuşmada seçtiğiniz konular eklenir ve yukarıdaki WhatsApp yazışması açıklaması geçerli olur. Pencereye kişisel bilgi (ad, T.C. kimlik, telefon) yazmanız gerekmez.</p>
<p><strong>Yedekler:</strong> Sitenin veritabanı ve yüklenen dosyalar her gece ve her yazılım güncellemesinden önce yedeklenir. Yedeklerin şifrelenmemiş kopyaları site sunucusunda 14 gün tutulur. Şifreli kopyalar her yıl yeni bir depoya yazılır ve her yılın deposu, o yıl bittikten bir yıl sonra silinir; böylece şifreli bir kopya en çok 2 yıl saklanır. Yukarıdaki saklama süresi dolup sitenin veritabanından silinen bir kaydın yedeklerdeki kopyası, o yedeğin saklama süresi dolana kadar kalabilir; yedekler yalnızca sitenin geri yüklenmesi için kullanılır.</p>
<h2>3. Kişisel verilerin aktarılması</h2>
<ul>
<li><strong>Gelir İdaresi Başkanlığı:</strong> e-Arşiv aracında, yalnızca sizin başlattığınız işlemler için ve işlemin gerektirdiği veriler (Kanun md. 8/2-a, 5/2-c).</li>
<li><strong>Barındırma hizmeti sağlayıcısı:</strong> sitenin çalıştığı sunucunun sağlayıcısı, teknik altyapı hizmeti kapsamında. Sunucu Almanya'daki bir veri merkezindedir; bu metinde sayılan veriler yurt dışındaki bu sunucuda işlenir ve saklanır.</li>
<li><strong>Yedekleme hizmeti (GitHub, Inc.):</strong> veri kaybına karşı veritabanının ve yüklenen dosyaların yedekleri, site sunucusunda şifrelendikten sonra GitHub'ın yurt dışındaki sunucularında herkese kapalı bir depoda saklanır. Şifre çözme anahtarı GitHub'a verilmez. Ziyaret ayrıntı kayıtları ve ziyaret özetleri yedeklere alınmaz.</li>
<li><strong>Google LLC / Google Ireland Ltd.:</strong> yalnızca analitik çerezlere onay verirseniz, ziyaret istatistikleri için. Google'ın sunucuları yurt dışında bulunduğundan bu aktarım Kanun'un 9. maddesi kapsamında yurt dışına aktarımdır ve onay bandında vereceğiniz açık rızaya dayanır.</li>
<li><strong>Yetkili kamu kurum ve kuruluşları:</strong> hukuken yetkili makamların talebi hâlinde, mevzuatın gerektirdiği ölçüde.</li>
</ul>
<h2>4. Toplama yöntemi</h2>
<p>Kişisel veriler; site üzerindeki formlar, sunucu erişim kayıtları, sitenin kendi çerezsiz ziyaret kayıtları, zorunlu çerezler, onay vermeniz hâlinde analitik çerezler ve bize gönderdiğiniz e-postalar aracılığıyla elektronik ortamda toplanır.</p>
<h2>5. Haklarınız</h2>
<p>Kanun'un 11. maddesi uyarınca; kişisel verilerinizin işlenip işlenmediğini öğrenme, işlenmişse bilgi talep etme, işlenme amacını ve amacına uygun kullanılıp kullanılmadığını öğrenme, yurt içinde veya yurt dışında aktarıldığı üçüncü kişileri bilme, eksik veya yanlış işlenmişse düzeltilmesini, Kanun'un 7. maddesindeki şartlar çerçevesinde silinmesini veya yok edilmesini ve bu işlemlerin aktarıldığı üçüncü kişilere bildirilmesini isteme, münhasıran otomatik sistemlerle analiz edilmesi suretiyle aleyhinize bir sonuç ortaya çıkmasına itiraz etme ve Kanun'a aykırı işleme sebebiyle zarara uğramanız hâlinde zararın giderilmesini talep etme haklarına sahipsiniz.</p>
<h2>6. Başvuru</h2>
<p>Başvurunuzu, Veri Sorumlusuna Başvuru Usul ve Esasları Hakkında Tebliğ'e uygun olarak; yukarıdaki adrese yazılı olarak, kayıtlı elektronik posta (KEP) adresi, güvenli elektronik imza veya mobil imza ile ya da daha önce bize bildirdiğiniz ve sistemimizde kayıtlı e-posta adresinizden {{eposta}} adresine gönderebilirsiniz. Başvurunuzda ad soyad, T.C. kimlik numarası (yabancılar için uyruk ve pasaport/kimlik numarası), tebligata esas adres, varsa e-posta ve telefon bilgisi ile talep konusunun bulunması gerekir.</p>
<p>Başvurular, talebin niteliğine göre en kısa sürede ve en geç 30 gün içinde ücretsiz olarak sonuçlandırılır. İşlemin ayrıca bir maliyet gerektirmesi hâlinde Kişisel Verileri Koruma Kurulu'nca belirlenen tarifedeki ücret alınabilir.</p>
HTML, 50],

    'cerez-politikasi' => ['Çerez Politikası', <<<'HTML'
<p>Çerezler, ziyaret ettiğiniz sitenin tarayıcınıza kaydettiği küçük metin dosyalarıdır. {{site_adi}} sitesi yalnızca sitenin çalışması için zorunlu çerezleri ve onay vermeniz hâlinde analitik çerezleri kullanır. Reklam ve hedefleme çerezi kullanılmaz.</p>
<h2>Zorunlu çerezler</h2>
<p>Bu çerezler yalnızca gerektiği yerde oluşturulur: oturum çerezi hata bildirimi ve numara ekleme talebi formlarında, e-Arşiv aracında ve yönetim panelinde açılır. Sayfaları okumak ve hesaplama araçlarını kullanmak için çerez yazılmaz. Bu çerezler olmadan form güvenliği ve e-Arşiv aracı çalışmaz; bu nedenle onay gerektirmez (Kanun md. 5/2-c ve 5/2-f).</p>
<table>
<thead><tr><th>Çerez</th><th>Amaç</th><th>Süre</th></tr></thead>
<tbody>
<tr><td>MA_OTURUM</td><td>Oturumun ve form güvenliğinin (CSRF) sağlanması; e-Arşiv aracında şifreli GİB oturumunun sizinle eşleştirilmesi</td><td>Tarayıcı kapanınca silinir; oturum içeriği {{oturum_dakika}} dakika hareketsizlikte sıfırlanır</td></tr>
<tr><td>MA_K</td><td>e-Arşiv aracında GİB oturum anahtarını şifrelemek için kullanılan, tarayıcınıza özgü anahtar yarısı (yalnızca e-Arşiv'e giriş yapıldığında oluşturulur)</td><td>Tarayıcı kapanınca</td></tr>
<tr><td>MA_CEREZ</td><td>Çerez tercihinizin (kabul/ret) hatırlanması</td><td>6 ay</td></tr>
<tr><td>VE_TC</td><td>Yönetim paneli girişinin güvenliği: yöneticinin daha önce başarıyla giriş yaptığı tarayıcıyı tanır; böylece başkalarının hatalı giriş denemeleri yöneticinin bu tarayıcıdan girişini kilitleyemez (parola yine sorulur). İmzalıdır; yönetici numarası, geçerlilik süresi ve yöneticinin parolası değişince çerezi geçersiz kılan kısa bir doğrulama kodu dışında bilgi içermez; parola ya da parolanın özeti çereze yazılmaz. Yalnızca yönetim paneli adreslerine gönderilir, tarayıcıdaki betikler okuyamaz. Yalnızca yönetim paneline giriş yapan yöneticinin tarayıcısına konur; ziyaretçilere konmaz</td><td>90 gün; her başarılı girişte yenilenir, parola değişince geçersiz olur</td></tr>
</tbody>
</table>
<h2>Ziyaret istatistiği</h2>
<p>Sitenin kendi ziyaret istatistiği çerez kullanmaz; ziyaretçilerin tarayıcısına bu amaçla çerez ya da tarayıcı deposu kaydı yazılmaz. Nasıl çalıştığı <a href="/gizlilik-politikasi">Gizlilik Politikası</a>'nda anlatılır.</p>
<h2>Yalnızca site yöneticisinin tarayıcısında</h2>
<table>
<thead><tr><th>Çerez</th><th>Amaç</th><th>Süre</th></tr></thead>
<tbody>
<tr><td>VE_IC</td><td>Yönetim paneline giriş yapan yöneticinin sitedeki kendi ziyaretlerinin istatistikte ayrı tutulması. İmzalıdır; yönetici numarası, geçerlilik süresi ve yöneticinin parolası değişince çerezi geçersiz kılan kısa bir doğrulama kodu dışında bilgi içermez. Ziyaretçilere konmaz</td><td>90 gün; panelden çıkışta silinir</td></tr>
</tbody>
</table>
<h2>Analitik çerezler (isteğe bağlı)</h2>
<p>Site yöneticisi ziyaret istatistiklerini etkinleştirmişse, Google Analytics 4 yalnızca onay bandında "Kabul et"i seçmeniz hâlinde yüklenir. Reddederseniz hiçbir analitik betik ve çerez yüklenmez; sitenin tüm özellikleri yine çalışır.</p>
<table>
<thead><tr><th>Çerez</th><th>Sağlayıcı</th><th>Amaç</th><th>Süre</th></tr></thead>
<tbody>
<tr><td>_ga</td><td>Google</td><td>Ziyaretçileri ayırt ederek istatistik oluşturma</td><td>2 yıl</td></tr>
<tr><td>_ga_&lt;kimlik&gt;</td><td>Google</td><td>Oturum durumunun saklanması</td><td>2 yıl</td></tr>
</tbody>
</table>
<p>Google'ın verileri nasıl işlediği hakkında bilgi için Google'ın gizlilik politikasını inceleyebilirsiniz. Bu aktarım hakkında ayrıntı <a href="/kvkk-aydinlatma-metni">KVKK Aydınlatma Metni</a>'nde yer alır.</p>
<h2>Tarayıcı deposu (çerez değildir)</h2>
<ul>
<li><strong>ma-tema:</strong> açık/koyu tema tercihiniz.</li>
<li><strong>ve-duyuru-kapali:</strong> kapattığınız site duyurularının kısa kimlikleri; aynı duyuru size yeniden gösterilmez. Kişisel bilgi içermez.</li>
<li><strong>e-Arşiv defterleri:</strong> alıcı ve mal/hizmet defteriniz ile isterseniz kullanıcı kodunuz. Bu bilgiler yalnızca tarayıcınızda kalır, sunucuya gönderilmez.</li>
</ul>
<h2 id="cerez-tercihleri">Tercihinizi değiştirme</h2>
<p>{{cerez_tercih}} Çerezleri tarayıcınızın ayarlarından da silebilirsiniz.</p>
HTML, 55],

    'kullanim-kosullari' => ['Kullanım Koşulları', <<<'HTML'
<p>{{site_adi}} sitesini ({{site_adresi}}) kullanarak aşağıdaki koşulları kabul etmiş sayılırsınız.</p>
<h2>1. Hizmetin niteliği</h2>
<p>Sitedeki hesaplama araçları ve açıklamalar genel bilgilendirme amaçlıdır; kişiye özel vergi, muhasebe, bordro veya hukuki danışmanlık yerine geçmez. Sonuçlar girdiğiniz değerlere ve sayfada belirtilen parametrelere göre üretilir. Beyanname, bordro, ödeme ve benzeri resmî işlemlerde kullanmadan önce sonuçları ilgili mevzuat ve resmî kaynaklarla kontrol etmek kullanıcının sorumluluğundadır.</p>
<h2>2. Güncellik</h2>
<p>Oran ve tutarlar resmî kaynaklardan alınır ve her araçta hangi parametrelerin kullanıldığı gösterilir. Mevzuat değişikliklerinin siteye yansıması zaman alabilir. "Beta" olarak işaretlenen araçların parametreleri doğrulama aşamasındadır.</p>
<h2>3. e-Arşiv Fatura aracı</h2>
<p>e-Arşiv aracı, Gelir İdaresi Başkanlığı'nın e-Arşiv Portal'ına kendi kullanıcı bilgilerinizle bağlanmanızı sağlayan bir arayüzdür. Site GİB ile bağlantılı resmî bir hizmet değildir. Araçla yapılan fatura oluşturma, onaylama ve iptal işlemleri kendi GİB hesabınız üzerinden, sizin talimatınızla ve sizin sorumluluğunuzda yapılır; faturaların hukuki sonuçları ve GİB'in kullanım koşulları size aittir. GİB sistemindeki kesinti, bakım veya değişiklikler nedeniyle araç geçici olarak çalışmayabilir.</p>
<h2>4. Sorumluluğun sınırı</h2>
<p>Araçların kesintisiz ve hatasız çalışması için özen gösterilir; ancak sonuçların kullanılmasından doğabilecek doğrudan veya dolaylı zararlardan, mevzuatın emredici hükümleri saklı kalmak kaydıyla, sorumluluk kabul edilmez.</p>
<h2>5. Kullanım kuralları</h2>
<p>Siteyi hukuka aykırı amaçlarla, başkalarının hesap bilgileriyle ya da sitenin çalışmasını bozacak şekilde (otomatik toplu istekler, güvenlik açığı arama vb.) kullanamazsınız. Bu tür kullanımlar tespit edildiğinde erişim kısıtlanabilir.</p>
<h2>6. Fikri haklar</h2>
<p>Sitedeki metinler, görseller ve yazılım {{veri_sorumlusu}} adına korunmaktadır. Kaynak gösterilerek kısa alıntı yapılabilir; içeriğin tamamının veya önemli bir bölümünün izinsiz çoğaltılması ve yayımlanması yasaktır.</p>
<h2>7. Değişiklikler ve uygulanacak hukuk</h2>
<p>Bu koşullar gerektiğinde güncellenir; güncel metin bu sayfada yayımlandığı andan itibaren geçerlidir. Koşulların yorumunda Türkiye Cumhuriyeti hukuku uygulanır. Kişisel veriler hakkında bilgi için <a href="/kvkk-aydinlatma-metni">KVKK Aydınlatma Metni</a>'ne bakınız.</p>
HTML, 60],
];
