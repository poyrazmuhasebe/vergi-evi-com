<?php
declare(strict_types=1);

// Migration 0150 öncesi varsayılan rehber ve oran metinleri (dondurulmuş): sadeleştirmenin sayı, bağlantı, tablo, yer tutucu ve SSS
// kaybetmediğini test denetler (dev/tests/_sayfa_fotograflari_rehber_oran_dogrulama.php); 0150 özetleri bu metinlerin sha256 değeridir.
// Elle değiştirilmez.
return [
    'kagit-fatura-kalkiyor-2027' => '<p>Kâğıt fatura işletme ve basit usul mükellefleri için de kalkıyor: 1 Ocak 2027 ve sonrası tarihli faturaların tamamı, tutarı ne olursa olsun e-Arşiv olarak düzenlenir.</p>
<h2>Kısa cevap</h2>
<p>Evet. 573 Sıra No.lu Vergi Usul Kanunu Genel Tebliği ile e-Arşiv Fatura uygulamasına dahil olmayan mükelleflerin kâğıt fatura düzenleme imkânı kademeli olarak kaldırılmış, 589 Sıra No.lu Tebliğ ile işletme hesabı ve basit usul mükellefleri için süre uzatılmıştır. Bilanço esasına göre defter tutanlar için kâğıt fatura 1 Ocak 2026\'dan beri yoktur. İşletme hesabı esasına göre defter tutanlar ve basit usulde vergilendirilenler için son tarih 31 Aralık 2026\'dır.</p>
<table>
<thead><tr><th>Mükellef grubu</th><th>1.1.2026–31.12.2026</th><th>1.1.2027\'den itibaren</th></tr></thead>
<tbody>
<tr><td>Bilanço esası</td><td>Tüm faturalar e-Arşiv (1.1.2026\'dan beri)</td><td>Tüm faturalar e-Arşiv</td></tr>
<tr><td>İşletme hesabı esası</td><td>Vergiler dahil 3.000 TL\'yi aşan faturalar e-Arşiv; 3.000 TL\'ye kadar kâğıt fatura düzenlenebilir</td><td>Tutara bakılmaksızın tüm faturalar e-Arşiv</td></tr>
<tr><td>Basit usul</td><td>Vergiler dahil 3.000 TL\'yi aşan faturalar e-Arşiv; 3.000 TL\'ye kadar kâğıt fatura düzenlenebilir</td><td>Tutara bakılmaksızın tüm faturalar e-Arşiv</td></tr>
</tbody>
</table>
<h2>Düzenlemenin dayanağı</h2>
<p>e-Arşiv Fatura uygulamasının kapsamı 509 Sıra No.lu VUK Genel Tebliği\'nin IV.2.4.3 bölümünde düzenlenir. Bu bölüm, 31.12.2025 tarihli ve 33124 sayılı (5. mükerrer) Resmî Gazete\'de yayımlanan 589 Sıra No.lu VUK Genel Tebliği ile değiştirilmiştir. Değişiklikten sonraki kural şöyledir:</p>
<ul>
<li>e-Arşiv uygulamasına dahil olmayan mükellefler, 1.1.2025–31.12.2025 döneminde vergiler dahil 3.000 TL\'yi aşan faturalarını e-Arşiv Fatura olarak düzenlemek zorundaydı. 1.1.2026\'dan itibaren tutara bakılmaksızın tüm faturalar e-Arşiv olarak düzenlenir.</li>
<li>Basit usulde vergilendirilen ve işletme hesabı esasına göre defter tutan mükellefler için bu geçiş dönemi 1.1.2025–31.12.2026 olarak uzatılmıştır. Bu mükellefler 31.12.2026 dahil bu tarihe kadar düzenlenen, vergiler dahil 3.000 TL\'ye kadar olan faturaları kâğıt olarak düzenleyebilir; 1.1.2027 ve sonrası tarihli faturaların tamamını e-Arşiv olarak düzenler.</li>
</ul>
<h2>Eski 5.000 TL ve 30.000 TL eşikleri</h2>
<p>İnternette hâlâ "vergi mükellefi olmayana 5.000 TL, mükellefe 30.000 TL\'yi aşan faturalar e-Arşiv olur" bilgisi dolaşmaktadır. Bu eşikler eski dönemlere aittir ve <strong>güncel değildir</strong>. 2025 yılı için eşik vergiler dahil 3.000 TL\'ye indirilmiş, sonrasında yukarıdaki tarihlerle tamamen kaldırılmıştır. Alıcının vergi mükellefi olup olmaması artık e-Arşiv zorunluluğunu değiştirmez.</p>
<h2>Kimleri kapsar?</h2>
<p>Kural, e-Fatura ya da e-Arşiv uygulamasına başka bir nedenle (hasılat eşiği, internet satışı, sektörel zorunluluk gibi) zaten dahil olmamış tüm fatura düzenleyen mükellefleri kapsar. Bu mükelleflerin kendi durumlarına göre e-Fatura\'ya da geçmeleri gerekip gerekmediği ayrıca kontrol edilmelidir; ayrıntılar <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> rehberindedir. Yeni işe başlayacak gerçek kişilerin açılış adımları <a href="/rehber/sahis-sirketi-nasil-kurulur">şahıs şirketi nasıl kurulur</a> rehberinde yer alır.</p>
<p>Serbest meslek erbabı ise fatura yerine serbest meslek makbuzu düzenler; vergiden muaf olmayan serbest meslek erbabı için ayrı bir düzenleme olan e-Serbest Meslek Makbuzu (e-SMM) zorunluluğu uygulanır.</p>
<h2>1 Ocak 2027\'den önce ne yapılmalı?</h2>
<ol>
<li><strong>Durumunuzu kontrol edin.</strong> Defter türünüzü ve hasılatınızı kullanarak <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a> aracıyla hangi belgeye geçmeniz gerektiğini görebilirsiniz.</li>
<li><strong>Düzenleme yöntemini seçin.</strong> e-Arşiv Fatura, Gelir İdaresi Başkanlığı\'nın ücretsiz e-Belge Portalı (e-Arşiv Portal) üzerinden ya da GİB\'den izin almış bir özel entegratör aracılığıyla düzenlenebilir. Fatura sayısı az olan işletmeler için portal yeterli olabilir; yüksek hacim ya da muhasebe programıyla entegrasyon gerekiyorsa özel entegratör tercih edilebilir.</li>
<li><strong>Portal başvurusunu tamamlayın.</strong> Adımlar için <a href="/rehber/e-arsiv-portal-basvurusu">e-Arşiv Portal başvurusu</a> rehberine bakabilirsiniz.</li>
<li><strong>Kâğıt fatura stokunuzu değerlendirin.</strong> 1 Ocak 2027\'den sonra elinizde kalan basılı fatura koçanları fatura düzenlemek için kullanılamaz.</li>
<li><strong>Alıcı bilgilerini hazırlayın.</strong> e-Arşiv faturada alıcının adı soyadı ya da unvanı, adresi ve kimlik ya da vergi kimlik numarası gibi bilgiler girilir.</li>
</ol>
<p>e-Arşiv Portal\'da düzenlenen faturalar önce taslak olarak oluşur ve onaylandıktan sonra geçerlilik kazanır. Bu sitedeki <a href="/araclar/e-arsiv-fatura">e-Arşiv fatura</a> aracı da portala bağlanarak taslak oluşturma ve onaylama işlemlerini yapar; GİB kullanıcı kodunuz ve şifreniz kaydedilmez.</p>
<h2>Kâğıt fatura düzenlenirse ceza</h2>
<p>e-Arşiv olarak düzenlenmesi gereken bir faturanın kâğıt olarak düzenlenmesi, fatura hiç düzenlenmemiş sayılabileceği için Vergi Usul Kanunu\'nun 353. maddesindeki özel usulsüzlük cezası kapsamında değerlendirilir. 2026 yılında uygulanan tutarlar (588 Sıra No.lu VUK Genel Tebliği):</p>
<ul>
<li>İlk tespit: 17.000 TL,</li>
<li>Sonraki tespitler sırasıyla: 35.000 TL, 53.000 TL, 70.000 TL ve 87.000 TL,</li>
<li>Altıncı ve sonraki tespitler: 170.000 TL,</li>
<li>Bir takvim yılı içinde kesilecek cezanın üst sınırı: 17.000.000 TL.</li>
</ul>
<p>Vergi mükellefi olmayan bir alıcının belge almaması halinde ise 8.700 TL ceza uygulanır (yıllık üst sınır 87.000 TL). 2027 tutarları, 2026 yılı yeniden değerleme oranına göre belirlenip ilan edildiğinde değişecektir.</p>
<h2>Netleşmemiş konular</h2>
<p>598 Sıra No.lu VUK Genel Tebliği ile 1 Ocak 2027\'den itibaren e-Belge mevzuatındaki "bilgi fişi" tanımı ve bilgi fişinin e-Arşiv fatura çıktısı ya da sevk irsaliyesi yerine kullanılabildiği haller kaldırılmıştır. Perakende satışlarda verilen yazar kasa (ÖKC) fişi ve perakende satış fişi ise kaldırılmamıştır. Ayrıntılar <a href="/rehber/bilgi-fisi-kalkiyor-2027">bilgi fişi 2027</a> rehberindedir. Fatura düzenleme sınırının e-Arşiv zorunluluğuyla birlikte nasıl yorumlanacağı da bu rehberin kapsamında kesin bilgi olarak verilmemiştir.</p>
<h2>Kaynaklar</h2>
<ul>
<li>589 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>)</li>
<li>509 Sıra No.lu Vergi Usul Kanunu Genel Tebliği, bölüm IV.2.4.3 (güncel metin, mevzuat.gov.tr)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 353</li>
<li>588 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (2026 ceza tutarları)</li>
<li>TÜRMOB sirküleri, 02.01.2026, sayı 16-1</li>
</ul>
<p>Son kontrol: 22.11.2026</p>',
    'e-fatura-e-arsiv-zorunlulugu' => '<p>e-Fatura ve e-Arşiv zorunluluğu 2026: genel hasılat eşiği 3 milyon TL, sektörel eşik 500 bin TL. Geçiş tarihi, eşiksiz gruplar ve e-SMM kuralları.</p>
<h2>Zorunluluğun dayanağı</h2>
<p>e-Fatura ve e-Arşiv Fatura uygulamalarına kimlerin geçmek zorunda olduğu 509 Sıra No.lu Vergi Usul Kanunu Genel Tebliği\'nde düzenlenir. e-Fatura için hasılat eşikleri tebliğin IV.1.4 ve IV.1.5 bölümlerinde, e-Arşiv için kurallar IV.2.4 bölümündedir. Zorunluluk dört yoldan doğabilir: hasılat eşiği, sektörel faaliyet, eşikten bağımsız özel gruplar ve kâğıt fatura kaldırma düzenlemesi.</p>
<h2>Hasılat eşikleri</h2>
<p>Brüt satış hasılatı belirli bir yılda aşağıdaki eşiğe ulaşan ya da eşiği aşan (eşik "ve üzeri" olarak uygulanır) mükellefler e-Fatura\'ya geçmek zorundadır.</p>
<table>
<thead><tr><th>Hesap dönemi brüt satış hasılatı</th><th>Genel eşik</th><th>Sektörel eşik</th></tr></thead>
<tbody>
<tr><td>2018, 2019, 2020</td><td>5 milyon TL</td><td>2020 için 1 milyon TL</td></tr>
<tr><td>2021</td><td>4 milyon TL</td><td>1 milyon TL</td></tr>
<tr><td>2022 ve sonrası</td><td>3 milyon TL</td><td>500 bin TL</td></tr>
</tbody>
</table>
<p>Sektörel eşik, aşağıdaki faaliyetleri yürütenlerin <strong>toplam brüt satış hasılatına</strong> uygulanır (yalnızca internet satışlarına değil):</p>
<ul>
<li>İnternet üzerinden mal ve hizmet satışı yapanlar,</li>
<li>Gayrimenkul ve motorlu taşıt alım-satımı, kiralaması ve bunlara aracılık edenler.</li>
</ul>
<p>E-ticaret aracı hizmet sağlayıcıları (pazaryeri işletmecileri), internette gayrimenkul ve motorlu taşıt ilanı yayımlayan sitelerin işleticileri ve internet reklamcılığı aracıları için ise <strong>hasılat şartı yoktur</strong>; bu mükellefler yeni işe başlamışsa işe başlamadan itibaren 3 ay içinde e-Fatura ve e-Arşiv\'e geçer. Bazı kaynaklarda geçen 2 milyon TL eşiği tebliğin resmî metninde yer almamaktadır.</p>
<h2>Geçiş tarihi kuralı</h2>
<p>Eşiğe ulaşan mükellef, ilgili hesap dönemini izleyen yılın <strong>1 Temmuz</strong> tarihine kadar e-Fatura uygulamasına geçer (2020 sektörel eşiği için geçiş tarihi istisnai olarak 1.7.2022 idi). Örnekler:</p>
<ul>
<li>2025 yılı hasılatı eşiğe ulaşanlar: 1 Temmuz 2026,</li>
<li>2026 yılı hasılatı eşiğe ulaşanlar: 1 Temmuz 2027.</li>
</ul>

<h2>Hasılat şartı aranmayan gruplar</h2>
<p>Bazı mükellefler için hasılat eşiği aranmaz:</p>
<ul>
<li><strong>Belgeli oteller:</strong> hasılattan bağımsız olarak e-Fatura ve e-Arşiv\'e geçer; yeni başlayanlar, işe başladıkları ayı izleyen 4. ayın başına kadar.</li>
<li><strong>EPDK\'dan lisans almış mükellefler</strong> ile <strong>ÖTV (I) ve (III) sayılı listelerdeki mallarla ilgili mükellefler:</strong> ilgili işlem ayını izleyen 4. ay.</li>
<li><strong>5957 sayılı Kanun kapsamında sebze ve meyve ticareti yapanlar:</strong> yeni başlayanlar için 3 ay.</li>
<li><strong>SGK ile sözleşmeli sağlık hizmeti sunucuları:</strong> Kurum\'a fatura düzenlemeden önce.</li>
<li><strong>EPDK lisanslı şarj ağı işletmecileri:</strong> faaliyete başladıkları tarihte.</li>
</ul>
<h2>e-Arşiv Fatura zorunluluğu</h2>
<p>e-Fatura uygulamasına geçen mükellefler, e-Fatura mükellefi olmayan alıcılara düzenledikleri faturalar için e-Arşiv Fatura uygulamasına da dahil olur. Ayrıca:</p>
<ul>
<li><strong>İnternet satışı:</strong> internet üzerinden satış yapan ve brüt satış hasılatı 2022 ve sonrası için 500 bin TL ve üzeri olanlar, izleyen yılın 1 Temmuz\'undan itibaren e-Arşiv\'e geçer. Bu faturalarda internet sitesinin adresi, ödeme şekli ve tarihi ile "Bu satış internet üzerinden yapılmıştır" ibaresi yer alır.</li>
<li><strong>Diğer tüm mükellefler:</strong> hiçbir eşiğe girmeyenler için de kâğıt fatura kaldırılmaktadır. Bilanço esasında 1.1.2026\'dan, işletme hesabı ve basit usulde 1.1.2027\'den itibaren tüm faturalar e-Arşiv olarak düzenlenir. Ayrıntılar <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura</a> rehberindedir.</li>
</ul>
<h2>Serbest meslek erbabı: e-SMM</h2>
<p>Vergiden muaf olmayan serbest meslek erbabı, serbest meslek makbuzlarını elektronik ortamda e-Serbest Meslek Makbuzu (e-SMM) olarak düzenler. Yeni işe başlayanlar, işe başladıkları ayı izleyen 3. ayın sonuna kadar e-SMM uygulamasına geçer. Serbest meslek erbabının ayrıca e-Fatura\'ya geçmesinin gerekip gerekmediği konusu bu rehberde kesin bilgi olarak verilmemiştir.</p>
<h2>Örnek durumlar</h2>
<table>
<thead><tr><th>Mükellef</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>İşletme defteri tutan, 2025 brüt satış hasılatı 3.250.000 TL</td><td>Genel eşik aşıldığı için 1.7.2026\'dan itibaren e-Fatura ve e-Arşiv</td></tr>
<tr><td>İşletme defteri tutan, 2025 hasılatı 2.800.000 TL, internet satışı yok</td><td>e-Fatura zorunluluğu yok; 1.1.2025\'ten itibaren vergiler dahil 3.000 TL\'yi aşan faturalar, 1.1.2027\'den itibaren tüm faturalar e-Arşiv</td></tr>
<tr><td>İnternetten de satış yapan, 2026 toplam brüt satış hasılatı 600.000 TL</td><td>Sektörel eşik (500 bin TL) toplam hasılata uygulandığı için 1.7.2027\'den itibaren e-Fatura ve e-Arşiv</td></tr>
<tr><td>2026 hasılatı tam 3.000.000 TL olan mükellef</td><td>Eşik "ve üzeri" olduğu için 1.7.2027\'den itibaren e-Fatura; 2.999.999 TL hasılat zorunluluk doğurmaz</td></tr>
</tbody>
</table>
<h2>Sık yapılan hatalar ve özel durumlar</h2>
<ul>
<li><strong>Hasılat düşünce çıkılabileceğini düşünmek:</strong> Uygulamaya bir kez dahil olduktan sonra sonraki yıllarda hasılatın eşiğin altına düşmesi çıkış nedeni değildir.</li>
<li><strong>Sektörel eşiği yalnızca internet satışına uygulamak:</strong> 500 bin TL eşiği internet satış tutarına değil, mükellefin toplam brüt satış hasılatına uygulanır.</li>
<li><strong>Yazılı bildirimi gözden kaçırmak:</strong> Gelir İdaresi, riskli bulduğu mükelleflere yazılı bildirimle ciro ve sektörden bağımsız zorunluluk getirebilir.</li>
<li><strong>Şirket dönüşümlerinde süreyi kaçırmak:</strong> Bölünme, birleşme, nev\'i değişikliği ya da ferdi işletmenin sermaye şirketine dönüşmesinde yeni şirket, tescili izleyen ayın başından itibaren en geç 3 ay içinde geçer. İşi bırakıp yeniden başlayan gerçek kişiler işe başladıkları tarihte geçer. Şirket kuruluşunun diğer adımları <a href="/rehber/limited-sirket-nasil-kurulur">limited şirket nasıl kurulur</a> rehberindedir.</li>
<li><strong>Eski sınırları kullanmak:</strong> Geçmişte uygulanan 5.000 TL ve 30.000 TL e-Arşiv sınırları artık geçerli değildir.</li>
</ul>
<p>e-Belge olarak düzenlenmesi gerekirken kâğıt düzenlenen faturalar için VUK 353. maddesindeki özel usulsüzlük cezası uygulanır; 2026 tutarları <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura</a> rehberinde yer alır.</p>
<h2>Durumunuzu kontrol edin</h2>
<p><a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a> aracı, defter türünüzü, faaliyetlerinizi ve yıllara göre hasılatınızı girerek hangi uygulamaya hangi tarihte geçmeniz gerektiğini gösterir. Fatura düzenlemek için GİB e-Arşiv Portal\'ı kullanacaksanız <a href="/araclar/e-arsiv-fatura">e-Arşiv fatura</a> aracından da yararlanabilirsiniz. Sonuçlar bilgilendirme amaçlıdır; özel durumlarda tebliğin güncel metni esas alınmalıdır.</p>
<h2>Kaynaklar</h2>
<ul>
<li>509 Sıra No.lu Vergi Usul Kanunu Genel Tebliği, bölüm IV.1.4, IV.1.5, IV.2.4 (güncel metin, mevzuat.gov.tr)</li>
<li>589 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>)</li>
<li>5957 sayılı Sebze ve Meyveler ile Yeterli Arz ve Talep Derinliği Bulunan Diğer Malların Ticaretinin Düzenlenmesi Hakkında Kanun</li>
</ul>
<p>Son kontrol: 22.11.2026</p>',
    'e-arsiv-portal-basvurusu' => '<p>e-Arşiv Portal başvurusu 2026 rehberi: GİB e-Belge Portalı\'na kimlerin, hangi bilgilerle girebileceği ve ilk e-Arşiv faturanın nasıl onaylanacağı.</p>
<h2>e-Arşiv Portal nedir?</h2>
<p>e-Arşiv Portal, Gelir İdaresi Başkanlığı\'nın (GİB) e-Arşiv Fatura düzenlemek için sunduğu ücretsiz e-Belge Portalı\'dır. Özel entegratör hizmeti almadan fatura düzenlemek isteyen mükellefler bu portalı kullanabilir. Portalın kullanımı ve başvuru şartları 509 Sıra No.lu Vergi Usul Kanunu Genel Tebliği\'nin V.1.1 bölümünde düzenlenir.</p>
<p>Kâğıt faturanın kalkmasıyla birlikte portal, özellikle fatura sayısı az olan işletme hesabı ve basit usul mükellefleri için daha sık kullanılır hale gelmiştir (bkz. <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura 2027</a>).</p>
<h2>Başlamadan önce</h2>
<ul>
<li>e-Arşiv\'e geçme zorunluluğunuz olup olmadığını ve hangi tarihte başladığını <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">zorunluluk kontrolü</a> aracıyla görebilirsiniz.</li>
<li>e-Fatura mükellefi olmanız gerekiyorsa, portal kullanımı için ayrıca e-Fatura kurallarını da değerlendirmeniz gerekir (bkz. <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a>).</li>
<li>İnteraktif Vergi Dairesi (Dijital Vergi Dairesi) kullanıcı kodunuzun ve şifrenizin çalıştığından emin olun.</li>
<li>GİB\'e kayıtlı cep telefonu numaranızın güncel olduğunu kontrol edin; fatura onayında bu numaraya SMS gönderilir.</li>
</ul>
<h2>Adım adım</h2>
<ol>
<li><strong>Başvuru kılavuzunu inceleyin.</strong> Başvuru yöntemleri ve güncel şartlar GİB\'in e-Belge sitesindeki (ebelge.gib.gov.tr) "Başvuru Kılavuzları" bölümünde yer alır. Başvuru şekli mükellef türüne göre farklılık gösterebileceğinden işlem öncesinde güncel kılavuz esas alınmalıdır.</li>
<li><strong>Kullanıcı hesabınızın tanımlanmasını sağlayın.</strong> Portal kullanıcı hesabı GİB tarafından tanımlanır. Hesap tanımlanmadan portal üzerinden fatura düzenlenemez.</li>
<li><strong>Portala giriş yapın.</strong> Gerçek kişi mükellefler, İnteraktif ya da Dijital Vergi Dairesi kullanıcı kodu ve şifreleriyle portala giriş yapabilir. Bu giriş için mali mühür ya da elektronik imza gerekmez.</li>
<li><strong>Kullanıcı bilgilerinizi kontrol edin.</strong> Unvan, adres, vergi dairesi ve iletişim bilgilerinizin faturada doğru görünmesi için portaldaki kullanıcı bilgilerini ilk girişte gözden geçirin.</li>
<li><strong>Fatura taslağını oluşturun.</strong> Alıcı bilgilerini, mal veya hizmet satırlarını, miktar, birim fiyat ve KDV oranını girerek faturayı hazırlayın. Kaydedilen fatura önce <em>taslak</em> olarak oluşur; taslak henüz hukuken düzenlenmiş bir fatura değildir.</li>
<li><strong>Taslağı SMS ile onaylayın.</strong> Taslak faturalar, GİB\'e kayıtlı cep telefonunuza gelen SMS doğrulama koduyla onaylanır. Onaydan sonra fatura düzenlenmiş sayılır.</li>
<li><strong>Faturayı alıcıya iletin.</strong> Onaylanan faturanın görüntüsü alınarak alıcıya elektronik ortamda iletilebilir ya da kâğıda basılarak verilebilir.</li>
</ol>
<h2>Tüzel kişiler</h2>
<p>Yukarıdaki kullanıcı kodu ve şifreyle, mali mühür veya e-imza olmadan giriş imkânı gerçek kişi mükellefler için geçerlidir. Tüzel kişilerin (şirketlerin) portala hangi yöntemle başvuracağı ve giriş yapacağı bu rehberin hazırlandığı tarih itibarıyla doğrulanmamış, netleşmemiştir. Tüzel kişiler için GİB\'in güncel başvuru kılavuzu esas alınmalıdır.</p>
<h2>Portala bu sitedeki araç üzerinden giriş</h2>
<p>Bu sitedeki <a href="/araclar/e-arsiv-fatura">e-Arşiv fatura</a> aracı, GİB e-Arşiv Portal\'a sizin kullanıcı bilgilerinizle bağlanır ve şu işlemleri yapar: fatura taslağı oluşturma, taslakları görüntüleme ve SMS ile onaylama. Fatura doğrudan GİB sisteminde oluşturulur ve orada saklanır.</p>
<ul>
<li>GİB kullanıcı kodunuz ve şifreniz yalnızca portala giriş isteğini iletmek için kullanılır; veritabanına, dosyaya, günlük kayıtlarına veya çerezlere yazılmaz.</li>
<li>GİB oturumu, çıkış yaptığınızda ya da belirli bir süre işlem yapmadığınızda kapatılır ve oturum bilgileri silinir.</li>
<li>Araç, portal hesabınızın GİB tarafından tanımlanmış olmasını gerektirir; başvuru işleminin yerine geçmez.</li>
</ul>
<p>Ayrıntılı bilgi için <a href="/gizlilik-politikasi">Gizlilik Politikası</a> sayfasının e-Arşiv bölümüne bakabilirsiniz.</p>
<h2>İlk faturayı düzenlerken dikkat edilecekler</h2>
<ul>
<li><strong>Alıcı türü:</strong> e-Fatura mükellefi bir alıcıya e-Arşiv değil e-Fatura düzenlenir. e-Arşiv fatura, e-Fatura sistemine kayıtlı olmayan alıcılar (nihai tüketiciler ve e-Fatura mükellefi olmayan işletmeler) içindir.</li>
<li><strong>Süre:</strong> Fatura, malın teslimi veya hizmetin yapıldığı tarihten itibaren en geç 7 gün içinde düzenlenmelidir (VUK md. 231/5). Taslak oluşturmak bu süreyi korumaz; faturanın süresi içinde onaylanması gerekir.</li>
<li><strong>Onaylanmış fatura silinemez:</strong> Hatalı bir fatura onaylandıysa alıcıya iptal talebi gönderilir ya da düzeltme için yeni belge düzenlenir. Bu yüzden alıcının kimlik veya vergi kimlik numarasını ve KDV oranını onaydan önce kontrol edin.</li>
<li><strong>Tevkifatlı işlemler:</strong> Tevkifat kodu ve oranı faturaya doğru girilmelidir; tutarları önceden <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifat hesaplama</a> aracıyla kontrol edebilirsiniz.</li>
</ul>
<h3>Örnek fatura</h3>
<p>e-Fatura mükellefi olmayan bir müşteriye 3 adet × 1.500,00 TL mal ve 2.000,00 TL montaj hizmeti satılıyor; iki kalem de %20 KDV\'ye tabi. Matrah 4.500,00 + 2.000,00 = 6.500,00 TL, KDV 900,00 + 400,00 = 1.300,00 TL, ödenecek tutar 7.800,00 TL\'dir. Vergiler dahil tutar 3.000 TL\'yi aştığı için bu fatura defter türü ne olursa olsun bugün de e-Arşiv olarak düzenlenmelidir. Kalem bazında KDV\'yi <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracıyla önceden kontrol edebilirsiniz.</p>
<h2>Portal mı, özel entegratör mü?</h2>
<p>Portal ücretsizdir ve az sayıda fatura düzenleyen işletmeler için çoğu zaman yeterlidir. Faturalar tek tek elle girilir ve her biri SMS ile onaylanır; muhasebe veya satış programına otomatik aktarım yoktur. Günlük fatura sayısı yüksekse, faturaların bir yazılımdan toplu oluşturulması gerekiyorsa ya da e-Fatura ve e-Arşiv birlikte kullanılacaksa GİB\'den izinli bir özel entegratörün hizmeti daha uygun olabilir. Seçim, işlem hacmi ve mevcut yazılım altyapısına göre yapılmalıdır.</p>
<h2>Sık karşılaşılan durumlar</h2>
<ul>
<li><strong>Taslak oluşturdum ama alıcı faturayı görmüyor:</strong> Taslak onaylanmadan fatura düzenlenmiş sayılmaz. Belgeler listesinden taslağı bulup SMS ile onaylayın.</li>
<li><strong>SMS gelmiyor:</strong> GİB\'e kayıtlı cep telefonu numaranızı kontrol edin.</li>
<li><strong>Hangi tarihten itibaren zorunlu:</strong> Defter türünüze göre değişir; bilanço esasında 1.1.2026\'dan, işletme hesabı ve basit usulde 1.1.2027\'den itibaren tüm faturalar e-Arşiv\'dir.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li>509 Sıra No.lu Vergi Usul Kanunu Genel Tebliği, bölüm V.1.1 (güncel metin, mevzuat.gov.tr)</li>
<li>Gelir İdaresi Başkanlığı, e-Belge sitesi "Başvuru Kılavuzları"</li>
<li>589 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>)</li>
</ul>
<p>Son kontrol: 22.11.2026</p>',
    'sahis-sirketi-nasil-kurulur' => '<p>Şahıs şirketi (şahıs işletmesi) kurmak için işe başladığınız tarihten itibaren 10 gün içinde vergi dairesine işe başlama bildiriminde bulunursunuz. Bildirimi Dijital Vergi Dairesi, e-Devlet ya da vergi dairesi üzerinden kendiniz veya bir mali müşavir aracılığıyla yapabilirsiniz. Ardından faaliyetinize göre esnaf siciline ya da ticaret siciline kaydolur, gerekiyorsa belediyeden işyeri ruhsatı alırsınız. Bağ-Kur sigortalılığı vergi mükellefiyetiyle birlikte kendiliğinden başlar.</p>
<h2>Kısa cevap</h2>
<ol>
<li><strong>Faaliyeti ve adresi netleştirin:</strong> ne iş yapacağınızı, nerede çalışacağınızı ve işyeri kirası ödeyip ödemeyeceğinizi belirleyin.</li>
<li><strong>Vergilendirme türünü seçin:</strong> basit usul, işletme defteri ya da bilanço esası. Büyükşehirlerde bazı işlerde basit usul artık seçilemiyor.</li>
<li><strong>İşe başlama bildirimini 10 gün içinde yapın</strong> (VUK md. 168). Vergi dairesi yoklama yapabilir; mükellefiyet açılınca vergi levhanız düzenlenir.</li>
<li><strong>Sicile ve odaya kaydolun:</strong> esnafsanız 30 gün içinde esnaf siciline ve esnaf odasına, tacirseniz 15 gün içinde ticaret siciline ve ticaret ya da sanayi odasına.</li>
<li><strong>Belediyeden işyeri açma ve çalışma ruhsatı alın</strong> (faaliyetiniz ruhsata tabiyse).</li>
<li><strong>Bağ-Kur, e-Tebligat ve fatura düzenini kurun:</strong> Bağ-Kur primini aylık ödeyin; gerçek usuldeyseniz 15 gün içinde e-Tebligat sistemine dahil olun. 1 Ocak 2027\'den itibaren tüm faturalarınızı e-Arşiv olarak düzenlersiniz.</li>
</ol>
<h2>Şahıs şirketi (şahıs işletmesi) nedir?</h2>
<p>Günlük dilde "şahıs şirketi" denen yapı, hukuken bir gerçek kişinin kendi adına işlettiği <strong>şahıs işletmesidir</strong> (ferdi işletme). Ayrı bir tüzel kişiliği yoktur: işletmenin borçlarından sahibi bütün malvarlığıyla sorumludur, vergiyi de işletme değil sahibi gelir vergisi mükellefi olarak öder. Ticaret siciline kaydolan gerçek kişi tacirin ticaret unvanı, kısaltılmadan yazılan adı ve soyadıdır (TTK md. 41); işin türünü gösteren ekler bu ada eklenebilir.</p>
<p>Türk Ticaret Kanunu\'nda "şahıs şirketi" terimi ayrıca kollektif ve komandit şirketleri ifade eder. Bu rehber, tek bir gerçek kişinin açtığı işletmeyi anlatır. Birden fazla kişiyle ortak iş yapacaksanız adi ortaklık ya da bir sermaye şirketi gündeme gelir. Limited şirket için <a href="/rehber/limited-sirket-nasil-kurulur">limited şirket nasıl kurulur</a> rehberine bakabilirsiniz.</p>
<h2>Önce karar verin: esnaf mısınız, tacir mi?</h2>
<p>Hangi sicile ve hangi odaya kaydolacağınızı bu ayrım belirler. İnternette sık görülen "her işletme ticaret odasına kaydolmak zorundadır" bilgisi doğru değildir.</p>
<h3>Esnaf ve sanatkâr</h3>
<p>Ekonomik faaliyeti sermayesinden çok bedenî çalışmasına dayanan ve geliri kararnamedeki sınırı aşmayan kişi esnaftır (TTK md. 15; 5362 sayılı Kanun md. 3). Uygulamada basit usulde vergilendirilenler, hadleri aşmayan işletme defteri mükellefleri ve kazançtan muaf esnaf bu gruba girer. Esnaf, çalışmaya başladığı tarihten itibaren <strong>30 gün</strong> içinde esnaf siciline tescil ettirilir ve kayıt Sicil Gazetesinde ilan edilir (5362 md. 68). Sicil kaydı olmadan odaya kayıt yapılmaz.</p>
<h3>Tacir</h3>
<p>Esnaf işletmesi sınırını aşan, gelir sağlamayı hedefleyen, devamlı ve bağımsız faaliyet ticari işletmedir; bunu işleten gerçek kişi tacirdir (TTK md. 11–12). Tacir, işletmenin açıldığı günden itibaren <strong>15 gün</strong> içinde işletme merkezinin bulunduğu ticaret siciline tescil ve ilan ettirir (TTK md. 40/1). 2007/12362 sayılı Karara göre bilanço esasına göre defter tutanlar tacir sayılır.</p>
<h3>İkisine birden kaydolunmaz</h3>
<p>Esnaf odasına kayıtlı olan kişi ticaret veya sanayi odasına, ticaret veya sanayi odasına kayıtlı olan kişi esnaf odasına kaydedilemez (5362 md. 6). Esnaf ile tacirin ayrımında Bakanlar Kurulu\'nun 2007/12362 sayılı Kararı esas alınır. Bu Karar, meslek kolu listesini ve VUK\'taki defter tutma hadlerine bağlı ölçüleri birlikte kullanır. Sınırda kalan işlerde hangi odaya kaydolacağınızı ilgili odadan teyit edin.</p>
<h2>Vergilendirme türü: basit usul, işletme defteri, bilanço</h2>
<p>Şahıs işletmesinin kazancı üç yoldan biriyle vergilendirilir. Seçim yalnız vergi tutarını değil; KDV, kira stopajı, e-Tebligat ve defter yükümlülüklerini de değiştirir.</p>
<table>
<thead><tr><th>Usul</th><th>2026 sınırları</th><th>Temel sonuç</th></tr></thead>
<tbody>
<tr><td>Basit usul</td><td>Yıllık alım 1.200.000 TL veya satış 1.900.000 TL; diğer işlerde hasılat 600.000 TL; ikisi birlikte 1.200.000 TL. Yıllık kira büyükşehirde 99.000 TL, diğer yerlerde 60.000 TL\'yi aşmamalı</td><td>Kazanç gelir vergisinden müstesna (GVK mük. md. 20/A); teslim ve hizmetler KDV\'den müstesna (KDVK md. 17/4-a)</td></tr>
<tr><td>İşletme defteri (2. sınıf)</td><td>Bilanço hadlerinin altında kalanlar</td><td>Kazanç gelir vergisi tarifesiyle vergilenir; KDV, geçici vergi, kira stopajı</td></tr>
<tr><td>Bilanço (1. sınıf)</td><td>Yıllık alım 2.500.000 TL veya satış 3.500.000 TL; diğer işlerde hasılat 1.200.000 TL; birlikte hesapta 2.500.000 TL (VUK md. 177)</td><td>Bilanço esasında defter; kâğıt fatura 1.1.2026\'dan beri yok</td></tr>
</tbody>
</table>
<p>Yeni işe başlayan, birinci veya ikinci sınıfa ayrılıncaya kadar işletme hesabı esasında defter tutabilir (VUK md. 178). Basit usul şartlarını taşıyan biri yazılı talepte bulunarak gerçek usulü seçebilir. Basit usulden yazılı talebiyle çıkan mükellef gerçek usulde vergilendirilir. Basit usule dönebilmek için arka arkaya iki yılın iş hacminin basit usul hadlerinin altında kalması ve yazılı talepte bulunması gerekir. Basit usul şartını yıl içinde kaybeden mükellef, izleyen yılın başından itibaren gerçek usule geçer (GVK md. 46). Yıllık alış, satış ya da hasılatınıza göre işletme hesabında mı bilanço esasında mı kalacağınızı <a href="/araclar/defter-tutma-usulu-tespiti">defter tutma usulü tespiti</a> aracıyla kontrol edebilirsiniz.</p>
<h3>Basit usulün genel şartları</h3>
<ul>
<li>İşte bilfiil (bizzat) çalışmak,</li>
<li>Kira sınırını aşmamak (kira ödenmiyorsa emsal kira bedeli dikkate alınır),</li>
<li>Ticari, zirai veya mesleki faaliyet nedeniyle gerçek usulde gelir vergisi mükellefi olmamak; yeni başlayanlarda işe başlama tarihindeki durum esas alınır (GVK md. 47–48).</li>
</ul>
<h3>Basit usulden yararlanamayan işler</h3>
<p>GVK md. 51\'e göre kollektif şirket ortakları, komandite ortaklar, ikrazatçılar, sarraf ve kuyumcular, inşaat taahhüdü işleri, sigorta prodüktörleri, ilan ve reklam işleri, gayrimenkul ve gemi alım-satımı, tavassut (aracılık), maden ve taş ocağı işletmeciliği ile şehirlerarası taşımacılık yapanlar basit usulden yararlanamaz. Cumhurbaşkanı da iş gruplarını ve yerleri belirleyerek kapsamı daraltabilir.</p>
<h3>Büyükşehirlerde yeni kural (1 Ocak 2026)</h3>
<p>10380 sayılı Cumhurbaşkanı Kararı (RG 9.9.2025) ve 10679 sayılı Karar (RG 11.12.2025) ile basit usulün kapsamı büyükşehirlerde daraltıldı. Gelir İdaresi\'nin 100 No.lu Gelir Vergisi Sirküleri ve uzman kuruluşların özetlerine göre, 1.1.2026\'dan itibaren büyükşehir belediyesi bulunan illerde <strong>nüfusu 30.000\'i aşan ilçelerde</strong> şu işler basit usulde vergilendirilmez:</p>
<ul>
<li>emtia (mal) imalatı,</li>
<li>emtia alım-satımı (işyeri açmadan gezici olarak ya da pazarda yapılan perakende satış hariç),</li>
<li>inşaat işleri,</li>
<li>motorlu taşıt bakım ve onarımı,</li>
<li>lokanta ve benzeri yerler, eğlence ve dinlenme yerleri,</li>
<li>şehir içi yolcu taşımacılığı.</li>
</ul>
<p>Kural yeni işe başlayanlara da uygulanır. Bu ilçelerde mahalleye dönüşen ve nüfusu 2.000\'i geçmeyen eski köy ve beldeler (şehir içi yolcu taşımacılığı hariç) kapsam dışında bırakılmıştır. Nüfus, önceki yılın son günü itibarıyla TÜİK\'in yayımladığı son veriye göre belirlenir. İlçenizin ve faaliyetinizin durumunu <a href="/araclar/esnaf-muafiyeti-kontrol">esnaf muafiyeti ve basit usul kontrolü</a> aracıyla görebilir, kesin sonucu vergi dairenizden teyit edebilirsiniz.</p>
<h3>Kazançtan muaf esnaf</h3>
<p>Gezici satış, evde üretim ve 50 kW\'a kadar çatı tipi güneş enerjisi gibi GVK md. 9\'da sayılan işler gelir vergisinden muaf tutulabilir; muafiyet belgesini vergi dairesinden alabilirsiniz. Evden internet üzerinden satışta (md. 9/10) vergi dairesinden Esnaf Vergi Muafiyeti Belgesi almak ve bir bankada ticari hesap açmak zorunludur. Banka tahsilatlardan %4 (işçi çalıştırılıyorsa %2) gelir vergisi keser; 2026 hasılat sınırı 1.900.000 TL\'dir. Esnaf siciline kayıtlı muaf esnaf kural olarak Bağ-Kur\'lu olur; aylık net geliri asgari ücretin altında kaldığını belgeleyen muaf esnaf ise sigortalı sayılmaz (5510 md. 4/1-b, 6/1-k).</p>
<h2>Adım adım açılış</h2>
<ol>
<li><strong>İşyeri ve kira sözleşmesi.</strong> İşyerini kiralayacaksanız sözleşmeyi işletme adına değil kendi adınıza yaparsınız. Gerçek usulde (işletme defteri veya bilanço) şahıs işletmesi, ödediği işyeri kirasından %20 stopaj keser ve muhtasar beyannameyle öder (GVK md. 94). Basit usulde stopaj yapılmaz; kirayı mal sahibi kendisi beyan eder. Stopajlı kira tutarlarını <a href="/araclar/kira-stopaji-hesaplama">kira stopajı hesaplama</a> aracıyla bulabilirsiniz. Yalnız yer kiralamak veya tesisat yapmak tek başına "işe başlama" sayılmaz (VUK md. 154).</li>
<li><strong>İşe başlama bildirimi.</strong> İşyeri açtığınız, sicile ya da meslek odasına kaydolduğunuz veya basit usulde işle fiilen uğraşmaya başladığınız tarih işe başlama sayılır. Bu tarihten itibaren <strong>10 gün</strong> içinde bildirimi yapın (VUK md. 153, 154, 168). Kanallar: Dijital Vergi Dairesi, e-Devlet\'teki "Gerçek Kişiler İçin Vergi Dairelerince Mükellefiyet Tesis Edilmesi (İşe Başlama Bildirim Talebi)" hizmeti, vergi dairesine şahsen başvuru ya da posta. Bildirimi kendiniz, avukatınız veya 3568 sayılı Kanun kapsamındaki bir meslek mensubu (mali müşavir) yapabilir. Bağlı olacağınız vergi dairesinin kodunu <a href="/araclar/vergi-dairesi-kodlari">vergi dairesi kodları</a> sayfasında bulabilirsiniz.</li>
<li><strong>Yoklama ve vergi levhası.</strong> Vergi dairesi yoklamayı her zaman, önceden haber vermeden yapabilir; sonuç yoklama fişine yazılır (VUK md. 127–131). İşyerinizin bildirdiğiniz adreste gerçekten faaliyete hazır olması bu yüzden önemlidir. Mükellefiyet açıldıktan sonra işe başlama tarihinizi gösteren vergi levhası düzenlenir.</li>
<li><strong>Sicil ve oda kaydı.</strong> Esnaf 30 gün içinde esnaf siciline ve esnaf odasına, tacir 15 gün içinde ticaret siciline ve ticaret ya da sanayi odasına kaydolur. Gerçek kişi tacirin imzası kamu kurumlarının veri tabanlarından elektronik olarak alınır (TTK md. 40/2). Bu nedenle ticaret sicili için notere imza beyannamesi yaptırmak kural olarak gerekmez. Ticaret sicili harçları tüm Türkiye\'de aynıdır: 2026\'da gerçek kişi tescil harcı 5.466,10 TL, sicil tasdiknamesi harcı 895,80 TL\'dir (Harçlar Kanunu (1) sayılı tarife C). İlan ve oda ücretleriyle tahmini toplamı <a href="/araclar/sirket-kurulus-masrafi-hesaplama">şirket kuruluş masrafı hesaplama</a> aracıyla bulabilirsiniz. Esnaf sicili ücretleri ile oda aidatı odaya göre değişir; güncel tutarı ilgili odadan öğrenin.</li>
<li><strong>İşyeri açma ve çalışma ruhsatı.</strong> Sıhhi işyerleri için belediyeye (yetkili idareye) başvuru ve beyan formuyla başvurulur; işyeri kriterlere uygunsa ruhsat <strong>aynı gün</strong> verilir. İdare, ruhsat tarihinden itibaren en geç 1 ay içinde işyerini kontrol eder. Eksiklik varsa bir defaya mahsus 15 gün süre verilir; giderilmezse ruhsat iptal edilir. Yönetmelikte sayılanlar dışında belge istenemez ve ruhsat işyerinde asılı tutulur (İşyeri Açma ve Çalışma Ruhsatlarına İlişkin Yönetmelik md. 11–13). Harç ve ek şartları belediyenizden öğrenin.</li>
<li><strong>Bağ-Kur.</strong> Ticari kazanç nedeniyle basit veya gerçek usulde gelir vergisi mükellefi olan herkes 4/b (Bağ-Kur) sigortalısıdır. Sigortalılık vergi mükellefiyetinin başladığı tarihte kendiliğinden başlar; vergi dairesi bilgiyi SGK\'ya iletir, ayrıca başvurmanız gerekmez (5510 md. 4, 7, 8). Prim tutarı aşağıda.</li>
<li><strong>e-Tebligat.</strong> Gerçek usulde vergilendirilen ticari kazanç mükellefleri, işe başlamayı izleyen <strong>15 gün</strong> içinde e-Tebligat sistemine dahil olmak zorundadır. Başvuru Dijital Vergi Dairesi\'nden ya da vergi dairesine form vererek yapılır. Sisteme gelen tebligat, ulaştığı günü izleyen 5. günün sonunda yapılmış sayılır (VUK md. 107/A; 596 Sıra No.lu VUK Genel Tebliği). Basit usul ve muaf esnaf için zorunluluk yoktur, isterlerse katılabilirler.</li>
<li><strong>Defter ve fatura.</strong> Kanuna göre tasdike tabi defterler işe başlamadan önce tasdik ettirilir (VUK md. 221). Defterinizi hangi sistemde tutacağınızı ve tasdik işlemini işe başlarken vergi dairenizle ya da mali müşavirinizle netleştirin. Basit usul dahil tüm şahıs işletmeleri fatura düzenlemek ve almak zorundadır (VUK md. 232). 1 Ocak 2027\'den itibaren işletme defteri ve basit usulde de faturaların tamamı e-Arşiv olur; ücretsiz GİB e-Arşiv Portal başvurusu için <a href="/rehber/e-arsiv-portal-basvurusu">e-Arşiv Portal başvurusu</a> rehberine bakın. Perakende satış yapacaksanız ödeme kaydedici cihaz yükümlülüğünüzü vergi dairesinden öğrenin.</li>
</ol>
<h2>Gerekli belgeler ve bilgiler</h2>
<ul>
<li>T.C. kimlik numarası ve e-Devlet ya da Dijital Vergi Dairesi şifresi,</li>
<li>İşyeri adresi ve kullanım hakkını gösteren belge (kira sözleşmesi ya da tapu bilgisi istenebilir),</li>
<li>Faaliyet konusunun açık tanımı (vergi dairesi buna göre faaliyet kodu belirler),</li>
<li>Basit usul seçilecekse yıllık kira tutarı ve işyerinin bulunduğu ilçe,</li>
<li>Esnaf sicili ve oda kaydı için odanın istediği belgeler; bazı meslek kollarında ustalık belgesi gibi mesleki yeterlilik belgesi aranabilir,</li>
<li>Ruhsata tabi işlerde belediyenin başvuru ve beyan formu.</li>
</ul>
<h2>Bağ-Kur primi 2026</h2>
<p>Bağ-Kur primi, prime esas kazancın %35,75\'idir: malullük, yaşlılık ve ölüm sigortası %21, kısa vadeli sigorta kolları %2,25, genel sağlık sigortası %12,5. Primini süresinde ödeyen ve prim borcu bulunmayan sigortalı için oranın 5 puanı Hazine\'den karşılanır ve oran %30,75\'e iner (5510 md. 81). Prime esas kazanç en az asgari ücret, en çok bunun 9 katıdır (md. 82).</p>
<table>
<thead><tr><th>2026 (asgari ücret 33.030 TL üzerinden)</th><th>Aylık prim</th></tr></thead>
<tbody>
<tr><td>Tam oran (%35,75)</td><td>11.808,23 TL</td></tr>
<tr><td>İndirimli oran (%30,75)</td><td>10.156,73 TL</td></tr>
<tr><td>Prime esas kazanç üst sınırı</td><td>297.270 TL</td></tr>
</tbody>
</table>
<p>2027 tutarları yeni asgari ücretle birlikte değişecektir. Seçtiğiniz kazanca göre primi <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a> aracıyla hesaplayabilirsiniz. Birikmiş prim borcu için <a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme</a> aracı kullanılabilir.</p>
<h3>Genç girişimcinin Bağ-Kur desteği kaldırıldı</h3>
<p>İlk kez işe başlayan genç girişimcinin Bağ-Kur primini bir yıl süreyle Hazine\'nin karşıladığı düzenleme (5510 md. 81/1-k), 19.12.2025 tarihli Resmî Gazete\'de yayımlanan 7566 sayılı Kanunun 23. maddesiyle yürürlükten kaldırıldı. Bu nedenle bugün işe başlayan genç girişimci Bağ-Kur primini ilk aydan itibaren kendisi öder. İnternette hâlâ "Bağ-Kur\'u 1 yıl devlet öder" yazan içerikler eskimiştir. Kaldırılmadan önce desteğe hak kazanmış olanların kalan süresine ilişkin uygulamayı SGK\'dan teyit edin. Aşağıdaki gelir vergisi istisnası ise devam etmektedir.</p>
<h3>Sigortalı (4/a) çalışırken şahıs şirketi açmak</h3>
<p>Bir işverene bağlı çalışırken aynı anda vergi mükellefi olursanız hem 4/a hem 4/b şartları oluşur. Bu durumda <strong>4/a sigortalılığı esas alınır</strong> ve kural olarak ayrıca Bağ-Kur primi ödenmez (5510 md. 53). Yazılı talep halinde 4/b primi de ödenebilir. Vergi mükellefiyeti ise her durumda doğar; beyanname yükümlülükleri aynen devam eder.</p>
<h2>Genç girişimci kazanç istisnası</h2>
<p>GVK mükerrer md. 20 kapsamında genç girişimciler, faaliyete başladıkları takvim yılından itibaren <strong>3 vergilendirme dönemi</strong> boyunca ticari kazançlarının gelir vergisi tarifesinin ikinci dilimindeki tutara kadar olan kısmı için vergi ödemez. Bu tutar 2026 için <strong>400.000 TL</strong>\'dir; 2027 tutarı 2027 gelir vergisi tarifesi yayımlandığında belli olacaktır. Şartlar:</p>
<ul>
<li>Ticari, zirai veya mesleki faaliyet nedeniyle ilk kez mükellef olmak,</li>
<li>Mükellefiyet başladığında 29 yaşını doldurmamış tam mükellef gerçek kişi olmak,</li>
<li>İşe başlamayı <strong>kanuni süresinde</strong> (10 gün) bildirmek,</li>
<li>İşte bizzat çalışmak ya da işi sevk ve idare etmek,</li>
<li>Adi ortaklık veya şahıs şirketinde ortakların tamamının şartları taşıması,</li>
<li>İşletmeyi eşinden ya da üçüncü dereceye kadar hısımından devralmamış, mevcut bir işletmeye sonradan ortak olmamış olmak.</li>
</ul>
<p>İstisna kapsamında kalsanız da yıllık gelir vergisi beyannamesi verirsiniz. İstisna, GVK 94. madde kapsamında sizin yapacağınız tevkifatları (ör. kira stopajı) kaldırmaz. Gelir vergisi dilimlerini <a href="/araclar/gelir-vergisi-dilimleri">gelir vergisi dilimleri</a>, istisnayı aşan kazancın vergisini <a href="/araclar/gelir-vergisi-hesaplama">gelir vergisi hesaplama</a> aracında görebilirsiniz.</p>
<h2>Hangi vergiler ve beyannameler?</h2>
<table>
<thead><tr><th>Yükümlülük</th><th>Basit usul</th><th>Gerçek usul (işletme / bilanço)</th></tr></thead>
<tbody>
<tr><td>Gelir vergisi</td><td>Kazanç gelir vergisinden müstesna (GVK mük. md. 20/A)</td><td>Yıllık beyanname izleyen yılın Mart ayında (GVK md. 92); tarife %15–40</td></tr>
<tr><td>Geçici vergi</td><td>—</td><td>Üçer aylık dönemlerde, tarifenin ilk dilim oranında (%15); yılda 4 dönem (GVK mük. md. 120)</td></tr>
<tr><td>KDV</td><td>Teslim ve hizmetler KDV\'den müstesna</td><td>KDV beyannamesi</td></tr>
<tr><td>Muhtasar</td><td>Kira stopajı yapılmaz</td><td>Kira stopajı ve ücret ödemeleri için; 10 ve daha az işçi çalıştıranlar bildirimle üçer aylık verebilir (GVK md. 98); ücret ödenen aylarda beyannamenin nasıl verileceğini vergi dairenizden teyit edin</td></tr>
<tr><td>e-Tebligat</td><td>Zorunlu değil</td><td>Zorunlu (işe başlamayı izleyen 15 gün)</td></tr>
<tr><td>Fatura</td><td colspan="2">1.1.2027\'den itibaren tüm faturalar e-Arşiv; hasılat eşiğini aşanlar e-Fatura</td></tr>
</tbody>
</table>
<p>Beyanname ve ödeme son günleri tatiller ve idari düzenlemelerle kanundaki tarihten farklılaşabilir. Kesin son günler için <a href="/beyanname-takvimi">beyanname ve ödeme takvimine</a> bakın. Hesaplamalarda <a href="/araclar/gecici-vergi-hesaplama">geçici vergi hesaplama</a> ve <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> araçları, aylık beyannamede ödenecek ya da devreden KDV için <a href="/araclar/kdv-beyannamesi-hesaplama">KDV beyannamesi hesaplama</a> aracı yardımcı olur.</p>
<h2>2027\'de neler değişiyor?</h2>
<ul>
<li><strong>Kâğıt fatura bitiyor:</strong> İşletme defteri ve basit usulde 1.1.2026–31.12.2026 tarihli faturalarda vergiler dahil 3.000 TL\'ye kadar kâğıt fatura kullanılabilir. <strong>1.1.2027 ve sonrası</strong> tarihli faturaların tamamı tutarı ne olursa olsun e-Arşiv olarak düzenlenir (509 ve 589 Sıra No.lu VUK Genel Tebliğleri). Ayrıntılar <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura 2027</a> rehberinde.</li>
<li><strong>YN ÖKC ile e-Arşiv:</strong> 598 Sıra No.lu VUK Genel Tebliği\'ne göre e-Arşiv uygulamasına dahil olmayanlar 1.1.2027\'den itibaren faturalarını e-Belge düzenleme izni olan yeni nesil ödeme kaydedici cihaz (YN ÖKC), güvenli mobil ödeme ve elektronik belge yönetim sistemi ya da taksi mali cihazı üzerinden e-Arşiv olarak düzenleyebilecek; "bilgi fişi" tanımı ve bilgi fişinin e-Belge yerine kullanılabildiği haller kaldırıldı. Yazar kasa fişi kalkmıyor; ayrıntılar <a href="/rehber/bilgi-fisi-kalkiyor-2027">bilgi fişi 2027</a> rehberinde.</li>
<li><strong>Hadler artacak:</strong> 2027\'de uygulanacak yeniden değerleme oranı (2026 yılı için) %27,83 olarak belirlendi. Basit usul ve bilanço hadleri, 2027 için Aralık sonunda yayımlanacak tebliğlerle güncellenecek. Bu rehberdeki tutarlar 2026 tutarlarıdır.</li>
<li><strong>Bağ-Kur ve genç girişimci tutarı:</strong> Bağ-Kur primi 2027 asgari ücretine, genç girişimci istisnası 2027 gelir vergisi tarifesinin ikinci dilimine göre değişecek.</li>
</ul>
<h2>İlk yıl masrafları</h2>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th><th>Not</th></tr></thead>
<tbody>
<tr><td>Bağ-Kur primi</td><td>2026\'da en az 10.156,73 TL/ay (indirimli)</td><td>4/a sigortalıysanız kural olarak ödenmez</td></tr>
<tr><td>Muhasebe hizmeti</td><td>Sözleşmeye göre</td><td>Asgari ücret tarifesi için <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a></td></tr>
<tr><td>Ticaret siciline kayıt (tacir)</td><td>5.466,10 TL tescil harcı + 895,80 TL sicil tasdiknamesi harcı</td><td>Harçlar Kanunu (1) sayılı tarife C, 2026; tüm Türkiye\'de aynı</td></tr>
<tr><td>TTSG ticarete başlama ilanı</td><td>708 TL</td><td>İstanbul Ticaret Odası 2026 tablosuna göre; işi bırakma (terk) ilanı ücretsizdir (5174 sayılı Kanun md. 10)</td></tr>
<tr><td>Oda kayıt ücreti ve aidat</td><td>Odaya göre değişir</td><td>Ticaret odasında kayıt ücreti brüt asgari ücretin %10\'u ile %50\'si arasındadır (5174 sayılı Kanun md. 24/2; 2026\'da 3.303–16.515 TL). İstanbul Ticaret Odası 2026 tablosuna göre ilan gideri 250 TL. Esnaf sicili ve esnaf odası ücretlerini odanızdan öğrenin</td></tr>
<tr><td>İşyeri ruhsatı</td><td>Belediyeye göre değişir</td><td>Ruhsata tabi işlerde</td></tr>
<tr><td>e-Arşiv fatura</td><td>GİB portalı ücretsiz</td><td>Özel entegratör tercih edilirse ücretli</td></tr>
<tr><td>Ödeme kaydedici cihaz</td><td>Sağlayıcıya göre</td><td>Perakende satış yapanlarda</td></tr>
</tbody>
</table>
<p>Sermaye koyma zorunluluğu yoktur. İşyeri kirası, demirbaş ve araç giderleri ayrıca planlanmalıdır; demirbaşlar için <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a>, gelir-gider dengesi için <a href="/araclar/basabas-noktasi-hesaplama">başabaş noktası hesaplama</a> araçlarından yararlanabilirsiniz. İşçi çalıştıracaksanız toplam maliyeti <a href="/araclar/isveren-maliyeti-hesaplama">işveren maliyeti hesaplama</a> aracıyla görebilirsiniz.</p>
<h2>KOSGEB desteği</h2>
<p>KOSGEB Girişimci Destek Programı Yönergesi\'ne (Rev. 16, 06.11.2026) göre iş kurma desteğine başvurmak için önce Geleneksel Girişimci Eğitimi tamamlanır ve başvuru işletmenin kuruluşundan itibaren 1 yıl içinde yapılır. Şahıs işletmesinde kuruluş tarihi, vergi levhasındaki işe başlama tarihidir. Son 3 yılda başka bir işletmeye sahip olmamak ya da bir şirkette %25 veya daha fazla ortaklık bulunmamak gibi şartlar da aranır. 5 Ekim 2026\'dan itibaren sabit tutarlı kuruluş desteği ve personel gideri desteği kaldırılmıştır. Girişimcisi genç, kadın, engelli, gazi ya da birinci derece şehit yakını olan işletmeler, 24 aylık destek süresince satış şartıyla toplam 8 brüt asgari ücrete kadar geri ödemesiz performans desteği alabilir. Güncel şartları başvurudan önce KOSGEB\'den kontrol edin.</p>
<h2>Şahıs işletmesi mi, limited şirket mi?</h2>
<table>
<thead><tr><th></th><th>Şahıs işletmesi</th><th>Limited şirket</th></tr></thead>
<tbody>
<tr><td>Tüzel kişilik ve sorumluluk</td><td>Yok; sahibi tüm malvarlığıyla sorumlu</td><td>Var; ortak kural olarak sermaye payıyla sınırlı sorumlu (kamu borçları hariç)</td></tr>
<tr><td>Vergi</td><td>Gelir vergisi, artan oranlı tarife (%15–40)</td><td>Kurumlar vergisi %25; dağıtılan kâr payında ayrıca stopaj</td></tr>
<tr><td>Basit usul ve genç girişimci istisnası</td><td>Şartlarla mümkün</td><td>Mümkün değil</td></tr>
<tr><td>Kuruluş</td><td>Vergi dairesine bildirim ve sicil kaydı</td><td>MERSİS ve ticaret sicili tescili; en az 50.000 TL sermaye</td></tr>
<tr><td>Defter</td><td>Basit usul, işletme defteri veya bilanço</td><td>Her zaman bilanço esası ve e-Defter</td></tr>
</tbody>
</table>
<p>Kâr arttıkça gelir vergisinin üst dilimleri devreye girer ve şirketleşme değerlendirilebilir. Ayrıntılar <a href="/rehber/limited-sirket-nasil-kurulur">limited şirket nasıl kurulur</a> rehberinde; kurumlar vergisi tarafını <a href="/araclar/kurumlar-vergisi-hesaplama">kurumlar vergisi hesaplama</a> aracıyla karşılaştırabilirsiniz. İki yapının toplam vergi yükünü aynı kâr, ortak sayısı ve dağıtım oranıyla yan yana görmek için <a href="/araclar/sahis-limited-karsilastirma">şahıs mı limited mi vergi yükü karşılaştırma</a> aracını kullanın.</p>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Bildirimi geciktirmek:</strong> 10 günlük süre kaçarsa vergi cezası riski doğar ve genç girişimci istisnası için gereken "kanuni süresinde bildirim" şartı kaybedilir. Ceza tutarları için <a href="/araclar/vergi-cezasi-hesaplama">vergi cezası hesaplama</a> aracına bakabilirsiniz.</li>
<li><strong>Büyükşehirde basit usule güvenmek:</strong> Nüfusu 30.000\'i aşan ilçelerde imalat, alım-satım ve lokanta gibi işler 2026\'dan beri gerçek usulde. Kira sözleşmesini imzalamadan önce kontrol edin.</li>
<li><strong>Eski genç girişimci bilgisi:</strong> Bağ-Kur desteği kaldırıldı; gelir vergisi istisna tutarı da artık sabit değil, tarifenin ikinci dilimine bağlı (2026: 400.000 TL).</li>
<li><strong>Her işletmenin ticaret odasına kaydolduğunu sanmak:</strong> Esnaf esnaf odasına kaydolur; iki odaya birden kayıt yapılamaz.</li>
<li><strong>2027\'de kâğıt fatura koçanıyla devam etmek:</strong> 1.1.2027\'den sonra kâğıt fatura düzenlenemez; e-Arşiv\'e geçişi önceden tamamlayın.</li>
<li><strong>Gerçek usulde kira stopajını unutmak:</strong> İşletme defteri veya bilanço esasındaysanız işyeri kirasından stopaj kesip muhtasarla ödemek sizin sorumluluğunuzdadır.</li>
<li><strong>e-Tebligat\'ı geciktirmek:</strong> Gerçek usulde 15 günlük süre vardır. Sisteme gelen tebligat okunmasa da 5. günün sonunda yapılmış sayılır.</li>
</ul>
<h2>İşi bırakma (kapanış)</h2>
<p>İşi bıraktığınızda bunu olay tarihinden itibaren <strong>1 ay</strong> içinde vergi dairesine bildirirsiniz; adres veya faaliyet değişiklikleri için de aynı süre geçerlidir (VUK md. 160, 168). Bağ-Kur sigortalılığı faaliyetin sona erdiği tarihte, muaf esnafta ise esnaf sicil kaydının silindiği tarihte biter (5510 md. 9). Esnaf sicilindeki değişiklikler de 30 gün içinde bildirilir (5362 md. 68). Ticaret siciline kayıtlıysanız kayıt silme (terkin) harcı 2026\'da 1.053,00 TL\'dir; işin bırakılmasına ilişkin ilan TTSG\'de ücretsiz yayımlanır (5174 md. 10). Kapanıştan önce ödenmemiş prim ve vergi borçlarını kontrol edin; gecikmiş borçlar için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> aracı kullanılabilir.</p>
<h2>Sık sorulan sorular</h2>
<h3>İşe başlama bildirimi kaç gün içinde yapılır?</h3>
<p>İşe başlama tarihinden itibaren 10 gün içinde (VUK md. 168). İşyeri açmak, sicile ya da meslek odasına kaydolmak veya basit usulde işle fiilen uğraşmaya başlamak işe başlama sayılır.</p>
<h3>Şahıs şirketi açmak için mali müşavir şart mı?</h3>
<p>Bildirimi kişi kendisi de yapabilir; kanun avukat ve mali müşavirlere de bu yetkiyi tanır. Ancak gerçek usulde defter tutma, KDV, muhtasar ve geçici vergi beyannameleri düzenli takip gerektirdiğinden çoğu işletme bir mali müşavirle çalışır.</p>
<h3>SGK\'lı çalışırken şahıs şirketi açarsam Bağ-Kur primi öder miyim?</h3>
<p>Aynı anda 4/a ve 4/b kapsamına girerseniz 4/a sigortalılığı esas alınır ve kural olarak Bağ-Kur primi ödemezsiniz (5510 md. 53). Vergi mükellefiyetiniz ve beyanname yükümlülükleriniz ise devam eder.</p>
<h3>Bağ-Kur ne zaman başlar, ayrıca başvuru gerekir mi?</h3>
<p>Bağ-Kur, vergi mükellefiyetinin başladığı tarihte kendiliğinden başlar; ayrıca başvuru gerekmez. Muaf esnafta başlangıç tarihi esnaf siciline kayıt tarihidir.</p>
<h3>Genç girişimci desteği devam ediyor mu?</h3>
<p>Gelir vergisi istisnası devam ediyor: 29 yaşını doldurmamış ve ilk kez mükellef olan girişimci, 3 yıl boyunca kazancının 2026 için 400.000 TL\'lik kısmı için vergi ödemez. Bir yıllık Bağ-Kur prim desteği ise 7566 sayılı Kanunla kaldırıldı.</p>
<h3>Basit usulden kimler yararlanamaz?</h3>
<p>GVK md. 51\'de sayılan iş kolları (kuyumculuk, inşaat taahhüdü, aracılık, şehirlerarası taşımacılık vb.) ve 1.1.2026\'dan itibaren büyükşehirlerde nüfusu 30.000\'i aşan ilçelerde imalat, alım-satım, inşaat, taşıt bakım-onarım, lokanta, eğlence yeri ve şehir içi yolcu taşımacılığı yapanlar. Kira ve hasılat sınırlarını aşanlar da yararlanamaz.</p>
<h3>Esnaf odasına mı ticaret odasına mı kaydolmalıyım?</h3>
<p>Basit usulde vergilendirilenler, hadleri aşmayan işletme defteri mükellefleri ve muaf esnaf esnaf odasına; bilanço esasındakiler ve esnaf ölçülerini aşanlar ticaret veya sanayi odasına kaydolur. İki odaya birden kayıt yapılamaz.</p>
<h3>Şahıs şirketi 2027\'de kâğıt fatura kesebilir mi?</h3>
<p>Hayır. İşletme defteri ve basit usulde vergiler dahil 3.000 TL\'ye kadar kâğıt fatura yalnız 1.1.2026–31.12.2026 tarihli faturalarda kullanılabilir; 1.1.2027 ve sonrası tarihli faturaların tamamı e-Arşiv olarak düzenlenir.</p>
<h3>Şahıs şirketi e-Fatura\'ya geçmek zorunda mı?</h3>
<p>Brüt satış hasılatı bir yılda 3 milyon TL\'ye (internet satışı ve gayrimenkul ya da taşıt alım-satımı ve kiralamasında 500 bin TL\'ye) ulaşırsa izleyen yılın 1 Temmuz\'undan itibaren zorunludur. Durumunuzu <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a> aracıyla görebilirsiniz.</p>
<h3>Memur şahıs şirketi açabilir mi?</h3>
<p>Hayır. 657 sayılı Devlet Memurları Kanunu\'nun 28. maddesine göre memurlar, Türk Ticaret Kanunu\'na göre tacir veya esnaf sayılmalarını gerektirecek bir faaliyette bulunamaz. Eşi bu tür bir faaliyette bulunan memur, durumu 15 gün içinde bağlı olduğu kuruma bildirir.</p>
<h3>Şahıs şirketi ev adresine açılabilir mi?</h3>
<p>Kat mülkiyetine tabi bir binada tapuda mesken olarak görünen bağımsız bölümde eğlence yeri, lokanta, fırın, imalathane, dükkân gibi yerler ancak kat malikleri kurulunun oybirliğiyle açılabilir; hastane ve klinik gibi müesseseler hiç kurulamaz (634 sayılı Kat Mülkiyeti Kanunu md. 24). Vergi dairesi bildirilen adreste yoklama yapabileceği için faaliyetin o adreste gerçekten yürütülebilir olması gerekir; ruhsata tabi işlerde belediyenin şartları da aranır.</p>
<h3>Şahıs şirketi nasıl kapatılır?</h3>
<p>İşi bırakma, olay tarihinden itibaren 1 ay içinde vergi dairesine bildirilir. Bağ-Kur faaliyetin sona erdiği tarihte biter. Sicil kaydınızın silinmesi için de esnaf ya da ticaret siciline başvurursunuz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 107/A, 127–131, 153, 154, 160, 168, 177, 178, 221, 232</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a>, md. 9, 46, 47, 48, 51, 92, 94, 98; mük. md. 20, 20/A, 120; 332 Seri No.lu GV Genel Tebliği (2026 tutarları)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a>, md. 17/4-a</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a>, md. 11, 12, 15, 40, 41</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a>, (1) sayılı tarife C; Harçlar Kanunu Genel Tebliği (Seri No: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025, sayı 33124</a> (5. mük.); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5174&amp;MevzuatTur=1&amp;MevzuatTertip=5">5174 sayılı Kanun</a>, md. 10, 24</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a>, md. 28; 634 sayılı Kat Mülkiyeti Kanunu, md. 24</li>
<li>5362 sayılı Esnaf ve Sanatkârlar Meslek Kuruluşları Kanunu, md. 3, 6, 68; Bakanlar Kurulu Kararı 2007/12362</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a>, md. 4, 6, 7, 8, 9, 53, 81, 82; 7566 sayılı Kanun md. 23 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">RG 19.12.2025</a>)</li>
<li>10380 sayılı Cumhurbaşkanı Kararı (RG 9.9.2025) ve 10679 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251211.htm">RG 11.12.2025</a>); 100 No.lu Gelir Vergisi Sirküleri</li>
<li>İşyeri Açma ve Çalışma Ruhsatlarına İlişkin Yönetmelik, md. 11–13</li>
<li>509, 589, 596 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/10/20261011.htm">RG 11.10.2026</a>) ve 598 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">RG 24.11.2026</a>) Sıra No.lu VUK Genel Tebliğleri; 588 Sıra No.lu VUK Genel Tebliği (2026 hadleri)</li>
<li>KOSGEB Girişimci Destek Programı Yönergesi, Rev. 16 (06.11.2026)</li>
</ul>
<p>Son kontrol: 01.12.2026. Tutarlar 2026 yılına aittir; 2027 tutarları resmî olarak yayımlandığında güncellenecektir.</p>',
    'limited-sirket-nasil-kurulur' => '<p>Limited şirket, bir veya daha fazla ortakla ve en az 50.000 TL esas sermayeyle kurulur. Şirket sözleşmesi MERSİS\'te hazırlanır ve kurucular sözleşmeyi ticaret sicili müdürlüğünde yetkili personel huzurunda imzalar. Şirket, ticaret siciline tescil edildiği anda tüzel kişilik kazanır. Sermayenin kuruluşta bankaya yatırılması gerekmez; tescilden itibaren 24 ay içinde ödenir. Sicil müdürlüğü tescili vergi dairesine bildirdiği için ayrıca işe başlama bildirimi yapılmaz.</p>
<h2>Kısa cevap: limited şirket kurmak için ne gerekir?</h2>
<ul>
<li><strong>Ortak:</strong> en az 1, en fazla 50 gerçek veya tüzel kişi (TTK md. 573–574).</li>
<li><strong>Sermaye:</strong> en az 50.000 TL; paylar en az 25 TL ve 25 TL\'nin katları. Kuruluşta ödeme şartı yok, 24 ay içinde ödenir.</li>
<li><strong>Unvan, işletme konusu ve merkez adresi:</strong> sözleşmede yer alması zorunlu.</li>
<li><strong>Müdür:</strong> şirketi yönetecek ve temsil edecek kişi; en az bir ortağın yönetim ve temsil yetkisi olmalı.</li>
<li><strong>Başvuru:</strong> MERSİS\'te kuruluş başvurusu, ardından sicil müdürlüğünde imza ve tescil (imzadan itibaren 30 gün içinde).</li>
<li><strong>Kuruluş sonrası:</strong> e-Defter, e-Arşiv fatura, 15 gün içinde e-Tebligat, ortakların Bağ-Kur kaydı ve beyanname takvimi. Bu yükümlülükler için çoğu şirket bir mali müşavirle çalışır.</li>
</ul>
<h2>Limited şirketin temel kuralları</h2>
<h3>En az sermaye: 50.000 TL</h3>
<p>Türk Ticaret Kanunu\'nda 10.000 TL olarak yazan en az esas sermaye, 7887 sayılı Cumhurbaşkanı Kararı ile <strong>50.000 TL</strong>\'ye çıkarılmıştır (TTK md. 580). Bazı internet sayfalarında geçen "2026\'da 100.000 TL\'ye çıkarıldı" bilgisinin resmî bir dayanağı yoktur. Karşılaştırma için anonim şirkette en az sermaye 250.000 TL, kayıtlı sermaye sisteminde başlangıç sermayesi 500.000 TL\'dir.</p>
<p>Sermaye bir masraf değildir; şirketin varlığıdır ve şirketin faaliyetinde kullanılır. Nakit dışında; üzerinde haciz, tedbir ya da sınırlı ayni hak bulunmayan ve devredilebilen varlıklar da ayni sermaye olarak konabilir. Hizmet, emek, ticari itibar ve vadesi gelmemiş alacaklar sermaye olamaz (TTK md. 581).</p>
<h3>Mevcut şirketler için uyum süresi: 31.12.2027</h3>
<p>Sermayesi 50.000 TL\'nin altında kalan eski limited şirketlerin sermayelerini yükseltmesi gerekir. Kanunda 31.12.2026 olan son tarih, 17.10.2026 tarihli Resmî Gazete\'de yayımlanan Ticaret Bakanlığı tebliğiyle <strong>31.12.2027</strong>\'ye uzatıldı. Bu tarihe kadar sermayesini yükseltmeyen şirket infisah etmiş (kendiliğinden sona ermiş) sayılır (TTK geçici md. 15). Bakanlık süreyi bir kez daha uzatabilir; "son tarih 31.12.2026" diyen kaynaklar eskimiştir.</p>
<h3>Sermaye ne zaman ödenir?</h3>
<p>Anonim şirkette nakdi payların %25\'i tescilden önce ödenir. Limited şirkette bu şart <strong>2018\'den beri uygulanmaz</strong> (TTK md. 585/1). Kuruluş için bankada bloke hesap açmanız gerekmez. Taahhüt edilen sermaye, tescili izleyen <strong>24 ay</strong> içinde ödenir (TTK md. 585 ve 344).</p>
<h3>Tek ortaklı limited şirket</h3>
<p>Limited şirket tek ortakla kurulabilir. Tek ortaklı olma durumu, kuruluşta da müdürlerce tescil ve ilan ettirilir (TTK md. 574/2). Ortak sayısı 50\'yi aşamaz.</p>
<h3>Müdür</h3>
<p>Şirketin yönetimi ve temsili, sözleşmeyle bir veya birden fazla ortağa ya da ortak olmayan üçüncü kişilere verilebilir. Ancak <strong>en az bir ortağın</strong> yönetim hakkı ve temsil yetkisi bulunmalıdır. Müdür tüzel kişi ise onun adına görev yapacak bir gerçek kişi belirlenir (TTK md. 623).</p>
<h2>Adım adım kuruluş</h2>
<ol>
<li><strong>Unvan, işletme konusu ve adres.</strong> Unvanda "limited şirket" ibaresi bulunur. Sözleşmede şunlar zorunludur: unvan ve merkez, işletme konusu, esas sermaye ile pay sayısı ve itibari değerleri, müdürlerin adı ve vatandaşlığı, ilanların nasıl yapılacağı (TTK md. 576). Merkez adresi için kira sözleşmesi şirket adına düzenlenecekse, şirket kiracı olarak işyeri kirasından %20 stopaj keser. Tutarları <a href="/araclar/kira-stopaji-hesaplama">kira stopajı hesaplama</a> aracıyla bulabilirsiniz.</li>
<li><strong>MERSİS\'te başvuru.</strong> Ticaret Bakanlığı\'nın Merkezi Sicil Kayıt Sistemi\'nde (MERSİS) şirket sözleşmesi ve kuruluş başvurusu hazırlanır. Ortakların, müdürlerin ve sermaye paylarının bilgileri bu aşamada girilir.</li>
<li><strong>Sicil müdürlüğünde imza.</strong> Sözleşme, kurucular tarafından <strong>ticaret sicili müdürlüğünde yetkili personel huzurunda</strong> imzalanır. Noterde imza seçeneği 2018\'de kaldırıldı (TTK md. 575). Sözleşme kâğıtlarından değerli kâğıt bedeli alınmaz. Müdürlerin imzaları kamu kurumlarının veri tabanlarından elektronik olarak alınır; kayıt bulunmazsa imza beyanı sicil müdürlüğüne verilir (TTK md. 40/2). Bu nedenle kuruluş için notere imza beyannamesi yaptırmak gerekmez.</li>
<li><strong>Tescil ve ilan.</strong> Şirket, sözleşmenin imzalandığı tarihten itibaren <strong>30 gün</strong> içinde merkezinin bulunduğu ticaret siciline tescil ettirilir ve Türkiye Ticaret Sicili Gazetesi\'nde ilan edilir (TTK md. 586–587). Tescil başvurusunu müdürlerin tümü imzalar. Kâğıt ortamda tutulacak defterlerin açılış onayı da tescil sırasında sicil müdürlüğünce yapılır; elektronik defterlerde açılış onayı aranmaz (TTK md. 64/3). Kuruluşun kaç günde tamamlanacağı kanunda belirlenmemiştir; randevu ve belge durumuna göre odadan odaya değişir.</li>
<li><strong>Oda kaydı.</strong> Şirket, ticaret sicili müdürlüğünün bağlı olduğu ticaret veya ticaret ve sanayi odasına kaydolur. Kayıt ücreti ve yıllık aidat odaya ve sermayeye göre değişir; güncel tutarı ilgili odadan öğrenin.</li>
<li><strong>Vergi dairesi.</strong> Sicil müdürlüğü tescil evrakının suretini vergi dairesine elektronik olarak gönderir ve şirketin işe başlama bildirimi yapılmış sayılır (VUK md. 153). Vergi dairesi yoklama yapabilir; mükellefiyet açılınca vergi levhası düzenlenir. Şirketin bağlı olduğu vergi dairesini <a href="/araclar/vergi-dairesi-kodlari">vergi dairesi kodları</a> sayfasında bulabilirsiniz.</li>
<li><strong>İlk ay yapılacaklar.</strong> e-Defter ve e-Arşiv için mali mühür veya elektronik imza temin edilir; e-Arşiv düzeni kurulur; şirket banka hesabı açılır. İşçi çalıştırılacaksa SGK işyeri kaydı yapılır. Şirket kurumlar vergisi mükellefi olduğu için e-Tebligat sistemine dahil olmak zorundadır; başvuru, işe başlama tarihini izleyen 15 gün içinde Dijital Vergi Dairesi\'nden yapılır (VUK md. 107/A; 596 Sıra No.lu VUK Genel Tebliği). Sisteme gelen tebligat, ulaştığı günü izleyen 5. günün sonunda yapılmış sayılır.</li>
</ol>
<p>Tescilden önce şirket adına işlem yapanlar bu işlemlerden şahsen ve müteselsilen sorumludur. İşlemlerin kurulacak şirket adına yapıldığı karşı tarafa açıkça bildirilmiş ve şirket tescilden itibaren 3 ay içinde bunları kabul etmişse yalnız şirket sorumlu olur (TTK md. 588). Bu yüzden kira, alım ve satış sözleşmelerini mümkünse tescilden sonra imzalayın.</p>
<h2>Gerekli belgeler ve bilgiler</h2>
<table>
<thead><tr><th>Belge / bilgi</th><th>Ne zaman gerekir</th></tr></thead>
<tbody>
<tr><td>Ortakların ve müdürlerin kimlik bilgileri</td><td>Her kuruluşta</td></tr>
<tr><td>MERSİS\'te hazırlanan şirket sözleşmesi</td><td>Her kuruluşta</td></tr>
<tr><td>Müdürlerin tümünün imzaladığı tescil başvurusu</td><td>Her kuruluşta</td></tr>
<tr><td>Rekabet Kurumu payının yatırıldığını gösteren dekont</td><td>Her kuruluşta</td></tr>
<tr><td>İmza beyanı</td><td>İmzası kamu veri tabanında bulunmayan müdür için; sicil müdürlüğüne verilir</td></tr>
<tr><td>Ayni sermayeye ilişkin belgeler</td><td>Sermaye olarak nakit dışı varlık konuyorsa</td></tr>
<tr><td>Tüzel kişi ortağın yetkili organ kararı, vekâletname</td><td>Ortak bir şirketse ya da işlem vekille yapılıyorsa</td></tr>
</tbody>
</table>
<p>Odalar başvuru sırasında ek belge isteyebilir; listenin güncel hâlini işlemi yapacağınız sicil müdürlüğünden kontrol edin. Vekâletname gibi noter işlemlerinin ücretini <a href="/araclar/noter-ucreti-hesaplama">noter ücreti hesaplama</a> aracıyla tahmin edebilirsiniz.</p>
<h2>Kuruluş masrafları</h2>
<p>İnternetteki içeriklerde en sık yapılan hata, sermayeyi ve kirayı "kuruluş maliyeti"ne katmaktır. Kanuni kuruluş giderleri aslında düşüktür:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th><th>Dayanak / not</th></tr></thead>
<tbody>
<tr><td>Esas sermaye</td><td>En az 50.000 TL</td><td>Masraf değildir; tescilden itibaren 24 ay içinde ödenir</td></tr>
<tr><td>Ticaret sicili harcı (kuruluş)</td><td>Alınmaz</td><td>Limited şirketlerin kuruluş işlemleri Harçlar Kanunu\'ndaki harçlardan müstesna (HK md. 123/2)</td></tr>
<tr><td>Damga vergisi</td><td>Alınmaz</td><td>Kuruluşa ilişkin kâğıtlar istisna (DVK 2 sayılı tablo IV-16)</td></tr>
<tr><td>Rekabet Kurumu payı</td><td>Sermayenin on binde 4\'ü</td><td>50.000 TL sermayede 20 TL (4054 sayılı Kanun md. 39)</td></tr>
<tr><td>Sözleşme kâğıdı bedeli</td><td>Alınmaz</td><td>TTK md. 575</td></tr>
<tr><td>TTSG kuruluş ilanı</td><td>Kelime başına 2,48 TL</td><td>İstanbul Ticaret Odası 2026 tablosuna göre; ilan tarifesi ülke genelinde tektir (5174 sayılı Kanun md. 71)</td></tr>
<tr><td>Oda hizmet ücretleri</td><td>Odaya göre değişir</td><td>İstanbul Ticaret Odası 2026 tablosuna göre kuruluş tasdik 2.160 TL, defter tasdik 2.760 TL, ilan gideri 250 TL</td></tr>
<tr><td>Oda kayıt ücreti</td><td>2026\'da 3.303–16.515 TL arası</td><td>Brüt asgari ücretin %10\'u ile %50\'si arası (5174 sayılı Kanun md. 24/2); tutarı oda, sermayeye göre belirlediği dereceye göre hesaplar</td></tr>
<tr><td>Noter</td><td>Kuruluşta zorunlu değil</td><td>Vekâletname, pay devri gibi işlemlerde ücret doğar</td></tr>
<tr><td>Mali mühür, e-imza</td><td>Sağlayıcıya göre</td><td>e-Defter ve e-Belge için</td></tr>
<tr><td>Muhasebe hizmeti</td><td>Sözleşmeye göre</td><td>Asgari tarife için <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a></td></tr>
</tbody>
</table>
<p>Kuruluşta ticaret sicili harcı alınmaz (HK md. 123/2); İstanbul Ticaret Odası 2026 tablosuna göre kuruluşta müdür tescili için de ayrıca harç alınmaz. Ödenen tutarlar TTSG ilan bedeli ile odanın kuruluş tasdik, defter tasdik ve ilan gideri ücretleridir: İstanbul\'da 50.000 TL sermaye ve 1.500 kelimelik ilanla Rekabet Kurumu payı dahil toplam 8.910 TL eder (oda kayıt ücreti hariç). Diğer odaların hizmet ücretleri farklıdır; kendi tutarlarınızla <a href="/araclar/sirket-kurulus-masrafi-hesaplama">şirket kuruluş masrafı hesaplama</a> aracını kullanabilirsiniz. Harç tutarları her yıl Aralık sonunda, oda tarifeleri Ocak ayında güncellenir.</p>
<h2>Limited şirketin vergileri ve beyannameleri</h2>
<h3>Kurumlar vergisi ve asgari kurumlar vergisi</h3>
<p>Limited şirketin kazancı <strong>%25</strong> oranında kurumlar vergisine tabidir. Bankalar, finans ve sigorta şirketleri gibi bazı kurumlar için oran %30\'dur (KVK md. 32). Hesaplanan vergi, indirim ve istisnalardan önceki kazancın <strong>%10\'undan</strong> az olamaz; bu asgari kurumlar vergisi geçici vergi dönemlerinde de uygulanır (KVK md. 32/C).</p>
<p>Yeni kurulan şirket için önemli bir istisna vardır: asgari kurumlar vergisi, ilk kez faaliyete başlayan kurumlarda faaliyete başlanılan hesap döneminden itibaren <strong>3 hesap dönemi</strong> uygulanmaz (KVK md. 32/C-5). 2026\'da kurulan bir şirket için 2026, 2027 ve 2028 hesap dönemleri bu kapsamdadır. Birleşme, devir, tür (nev\'i) değişikliği ya da bölünme yoluyla kurulan şirketler, örneğin bir şahıs işletmesinin devralınmasıyla kurulan limited şirket, ilk kez faaliyete başlamış sayılmaz; bunlar asgari kurumlar vergisine ilk yıldan itibaren tabidir. Hesaplar için <a href="/araclar/kurumlar-vergisi-hesaplama">kurumlar vergisi hesaplama</a> ve <a href="/araclar/asgari-kurumlar-vergisi-hesaplama">asgari kurumlar vergisi hesaplama</a> araçlarını kullanabilirsiniz. İlk yıllarda zarar doğarsa sonraki yıllarda <a href="/araclar/gecmis-yil-zarari-mahsubu">geçmiş yıl zararı mahsubu</a> yapılabilir.</p>
<h3>Beyanname takvimi</h3>
<table>
<thead><tr><th>Beyanname</th><th>Dönem</th><th>Not</th></tr></thead>
<tbody>
<tr><td>Kurumlar vergisi</td><td>Yıllık</td><td>Hesap dönemini izleyen 4. ayda (takvim yılında Nisan)</td></tr>
<tr><td>Geçici vergi</td><td>Üç aylık</td><td>Kurumlar vergisi oranında; dönemi izleyen 2. ayda beyan ve ödeme</td></tr>
<tr><td>KDV</td><td>Dönemsel</td><td>Satışlarda hesaplanan KDV\'den indirilecek KDV düşülerek</td></tr>
<tr><td>Muhtasar ve prim hizmet</td><td>Aylık</td><td>Ücret, kira ve kâr payı stopajları ile SGK bildirimleri; 10 ve daha az hizmet erbabı çalıştıranlar muhtasarı kanuna göre üçer aylık verebilir (GVK md. 98); ücret ödenen aylarda beyannamenin nasıl verileceğini vergi dairenizden teyit edin</td></tr>
<tr><td>e-Defter beratları</td><td>Aylık / geçici vergi dönemi</td><td>Aylık ya da geçici vergi dönemi bazında yüklenir; yükleme süreleri için beyanname takvimine bakın</td></tr>
</tbody>
</table>
<p>Kanundaki son günler ile uygulamadaki son günler, tatiller ve idari düzenlemeler nedeniyle farklılaşabilir. Kesin tarihler için <a href="/beyanname-takvimi">beyanname ve ödeme takvimine</a> bakın. Geçici vergiyi <a href="/araclar/gecici-vergi-hesaplama">geçici vergi hesaplama</a>, KDV\'yi <a href="/araclar/kdv-hesaplama">KDV hesaplama</a>, beyannamede ödenecek ya da devreden KDV\'yi <a href="/araclar/kdv-beyannamesi-hesaplama">KDV beyannamesi hesaplama</a> aracıyla kontrol edebilirsiniz.</p>
<h3>Bilanço esası, e-Defter ve e-Arşiv</h3>
<p>Her ticaret şirketi birinci sınıf tüccardır ve defterini bilanço esasına göre tutar (VUK md. 177). 1.1.2025\'ten sonra işe başlayan bilanço esası mükellefleri <strong>işe başlama tarihinden itibaren e-Defter</strong> tutar (e-Defter Genel Tebliği, Sıra No: 5). Bilanço esasında kâğıt fatura 1.1.2026\'dan beri yoktur. Bu yüzden yeni limited şirket, e-Fatura mükellefi olmayan alıcılara tüm faturalarını e-Arşiv olarak düzenler (509 ve 589 Sıra No.lu VUK Genel Tebliğleri).</p>
<p>e-Fatura zorunluluğu ise ayrıca değerlendirilir. Brüt satış hasılatı bir yılda 3 milyon TL\'ye ulaşırsa izleyen yılın 1 Temmuz\'undan itibaren zorunluluk başlar. İnternet satışı ile gayrimenkul ve taşıt alım-satımı ve kiralaması yapanlarda eşik 500 bin TL\'dir. Pazaryeri işletmecileri, ilan siteleri, belgeli oteller, EPDK lisanslıları gibi bazı gruplarda ise hasılat şartı aranmaz. e-Fatura kapsamındaki bir şahıs işletmesi sermaye şirketine dönüşürse yeni şirket de e-Fatura\'ya geçer. Ayrıntılar için <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> rehberine, kendi durumunuz için <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a> aracına bakın.</p>
<h2>Ortak ve müdürün SGK durumu</h2>
<p>Limited şirketin <strong>tüm ortakları</strong>, yönetimde görev alsın ya da almasın, 4/b (Bağ-Kur) kapsamında sigortalıdır (5510 md. 4/1-b). Sigortalılık şirketin ticaret siciline tescil edildiği tarihte başlar. Hisselerinin tamamını devreden ortağın sigortalılığı, devrin ortaklar kurulunca karara bağlandığı tarihte sona erer (md. 7, 9). Bağ-Kur primi 2026\'da asgari ücret üzerinden aylık 11.808,23 TL, süresinde ödeyenler için indirimli 10.156,73 TL\'dir. Seçilen kazanca göre <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a> aracıyla hesaplayabilirsiniz.</p>
<p>Ortak aynı anda başka bir işverenin yanında 4/a kapsamında çalışıyorsa <strong>4/a sigortalılığı esas alınır</strong>; yazılı talep halinde diğer statüde de prim ödenebilir (5510 md. 53). Ortak olmayan ve hizmet sözleşmesiyle çalışan ücretli müdür ise 4/a sigortalısıdır. Ücretinin net ve işveren maliyetini <a href="/araclar/maas-hesaplama">maaş hesaplama</a> ve <a href="/araclar/isveren-maliyeti-hesaplama">işveren maliyeti hesaplama</a> araçlarıyla görebilirsiniz.</p>
<h2>Ortak ve müdürün vergi borcundan sorumluluğu</h2>
<p>Ticaret hukukunda limited şirket ortağı şirket borçlarından sorumlu değildir; yalnız taahhüt ettiği sermaye payını, sözleşmede varsa ek ödeme ve yan edim yükümlülüklerini yerine getirir (TTK md. 573). Kamu borçlarında ise iki ayrı kural vardır:</p>
<ul>
<li><strong>Ortak (6183 sayılı Kanun md. 35):</strong> Şirketten tahsil edilemeyen vergi ve SGK gibi kamu alacaklarından ortak, <strong>sermaye payı oranında</strong> doğrudan sorumludur. Payı devreden ve devralan, devirden önceki borçlardan birlikte (müteselsilen) sorumludur.</li>
<li><strong>Müdür (6183 md. 35 mükerrer, VUK md. 10):</strong> Tüzel kişiden alınamayan kamu alacağı, kanuni temsilci olarak müdürün şahsi malvarlığından alınabilir. Şirketin tasfiye edilmesi bu sorumluluğu kaldırmaz.</li>
</ul>
<p>Pay devri yazılı yapılır ve imzalar <strong>noterce onaylanır</strong>; sözleşmede aksi yoksa genel kurulun onayı gerekir (TTK md. 595). Bir şirkete ortak olmadan önce birikmiş borçları sorgulamak bu nedenle önemlidir.</p>
<h2>Şirketten para çekmek: kâr dağıtımı ve stopaj</h2>
<p>Kâr payı yalnız net dönem kârından ve bu amaçla ayrılmış yedeklerden dağıtılabilir; önce kanuni yedek akçeler ayrılır (TTK md. 608, 610). Genel kanuni yedek akçe, yıllık kârın %5\'i olarak ve ödenmiş sermayenin %20\'sine ulaşıncaya kadar ayrılır (TTK md. 519).</p>
<p>Gerçek kişi ortağa dağıtılan kâr paylarından <strong>%15</strong> stopaj yapılır. Kârın sermayeye eklenmesi dağıtım sayılmaz (GVK md. 94/6-b-i). Ortağın elde ettiği kâr payının <strong>yarısı</strong> gelir vergisinden istisnadır (GVK md. 22/3). Kalan yarı, diğer stopajlı gelirlerle birlikte gelir vergisi tarifesinin ikinci dilimini aşarsa yıllık beyannameyle beyan edilir. 2026 için bu sınır 400.000 TL\'dir; yalnız kâr payı geliri olan ortak için bu, 800.000 TL brüt kâr payına denk gelir.</p>
<p><strong>Basit örnek:</strong> Şirketin 100.000 TL vergi öncesi kârı olsun. %25 kurumlar vergisi 25.000 TL\'dir; dağıtılabilir 75.000 TL\'den %15 stopaj 11.250 TL kesilir ve ortağın eline 63.750 TL geçer. Toplam vergi yükü %36,25\'tir (beyan sınırı altında, indirim ve istisnalar yok sayılarak). Kendi rakamlarınızla <a href="/araclar/kar-dagitimi-hesaplama">kâr dağıtımı hesaplama</a> aracını kullanabilirsiniz.</p>
<p>Kâr dağıtımı yerine "ortaklar cari hesabı" üzerinden şirketten para çekmek vergi açısından ayrı sonuçlar doğurabilir; örneğin bu hesaba faiz (adat) hesaplanması gündeme gelebilir. Bu tür işlemleri bir mali müşavirle birlikte değerlendirin; hesap için <a href="/araclar/adat-hesaplama">adat hesaplama</a> aracı kullanılabilir.</p>
<h2>Şahıs işletmesi mi, limited şirket mi?</h2>
<table>
<thead><tr><th></th><th>Şahıs işletmesi</th><th>Limited şirket</th></tr></thead>
<tbody>
<tr><td>Tüzel kişilik</td><td>Yok; sahibi tüm malvarlığıyla sorumlu</td><td>Var; ortak kural olarak sermaye payıyla sınırlı (kamu borçlarında 6183 md. 35)</td></tr>
<tr><td>Kazancın vergisi</td><td>Gelir vergisi, artan oranlı tarife (%15–40)</td><td>Kurumlar vergisi %25; dağıtımda ayrıca %15 stopaj</td></tr>
<tr><td>Basit usul ve genç girişimci istisnası</td><td>Şartlarla mümkün</td><td>Mümkün değil</td></tr>
<tr><td>Defter ve fatura</td><td>Basit usul, işletme defteri veya bilanço</td><td>Her zaman bilanço esası, e-Defter ve e-Arşiv</td></tr>
<tr><td>Bağ-Kur</td><td>Vergi mükellefiyetiyle başlar</td><td>Tüm ortaklar için tescil tarihinden başlar</td></tr>
<tr><td>Kuruluş</td><td>Vergi dairesine bildirim ve sicil kaydı</td><td>MERSİS, sicilde imza ve tescil, en az 50.000 TL sermaye</td></tr>
</tbody>
</table>
<p>Tek bir geçiş eşiği yoktur. Aynı kâr için gelir vergisi yükünü <a href="/araclar/gelir-vergisi-hesaplama">gelir vergisi hesaplama</a>, şirket tarafını yukarıdaki kurumlar vergisi ve kâr dağıtımı araçlarıyla karşılaştırarak karar verebilirsiniz; iki yapının toplam yükünü tek hesapta görmek için <a href="/araclar/sahis-limited-karsilastirma">şahıs mı limited mi vergi yükü karşılaştırma</a> aracı kullanılabilir. Şahıs işletmesinin kuruluş adımları için <a href="/rehber/sahis-sirketi-nasil-kurulur">şahıs şirketi nasıl kurulur</a> rehberine bakın.</p>
<h2>Limited mi, anonim mi?</h2>
<table>
<thead><tr><th></th><th>Limited şirket</th><th>Anonim şirket</th></tr></thead>
<tbody>
<tr><td>En az sermaye</td><td>50.000 TL</td><td>250.000 TL (kayıtlı sermayede 500.000 TL)</td></tr>
<tr><td>Tescilden önce ödeme</td><td>Şart yok; 24 ay içinde</td><td>Nakdi payların %25\'i tescilden önce, kalanı 24 ay içinde</td></tr>
<tr><td>Ortakların SGK durumu</td><td>Tüm ortaklar 4/b</td><td>Yalnız yönetim kurulu üyesi olan ortaklar 4/b</td></tr>
<tr><td>Ortağın kamu borcu sorumluluğu</td><td>Sermaye payı oranında (6183 md. 35)</td><td>Pay sahibi için bu hüküm yok; kanuni temsilci sorumlu</td></tr>
</tbody>
</table>
<h2>Limited şirket nasıl kapatılır?</h2>
<p>Şirket; sözleşmedeki sona erme sebebiyle, genel kurul kararıyla, iflasla ya da kanundaki diğer hallerde sona erer (TTK md. 636). Kararla birlikte tasfiye başlar:</p>
<ol>
<li>Tasfiyeye giriş tescil ve ilan edilir. Bu tarihten itibaren hesap dönemi yerine <strong>tasfiye dönemi</strong> esas alınır ve tasfiye sonu kararının tesciline kadar sürer (KVK md. 17).</li>
<li>Alacaklılar, Türkiye Ticaret Sicili Gazetesi\'nde, şirketin internet sitesinde ve sözleşmede öngörülen şekilde <strong>birer hafta arayla 3 kez</strong> çağrılır (TTK md. 541).</li>
<li>Üçüncü ilandan itibaren <strong>3 ay</strong> geçmeden kalan varlık ortaklara dağıtılamaz (TTK md. 543; 7341 sayılı Kanunla 6 aydan 3 aya indirildi).</li>
<li>Borçlar ödendikten sonra tasfiye sonu kararı alınır ve şirket sicilden silinir.</li>
</ol>
<p>Tasfiye, müdürün kamu borçlarından sorumluluğunu kaldırmaz. Sicilden silinme (terkin) harcı 2026\'da 2.707,50 TL\'dir (Harçlar Kanunu (1) sayılı tarife C); TTSG ilanı ve oda ücretleri ayrıca ödenir. Tasfiye ve terkin masrafını <a href="/araclar/sirket-kurulus-masrafi-hesaplama">şirket kuruluş masrafı hesaplama</a> aracıyla tahmin edebilirsiniz.</p>
<h2>2027\'de neler değişiyor?</h2>
<ul>
<li><strong>Sermaye uyum süresi:</strong> 50.000 TL\'nin altındaki mevcut şirketler için son tarih 31.12.2027.</li>
<li><strong>Harç ve oda tarifeleri:</strong> 2027\'de uygulanacak yeniden değerleme oranı (2026 yılı için) %27,83 olarak belirlendi. 2027 harç tutarları ve oda tarifeleri Aralık sonu ile Ocak 2027\'de yeniden belirlenecek.</li>
<li><strong>Kâr payı beyan sınırı ve Bağ-Kur:</strong> 2027 gelir vergisi tarifesinin ikinci dilimine ve 2027 asgari ücretine göre değişecek.</li>
<li><strong>e-Arşiv düzenleme yöntemleri:</strong> 598 Sıra No.lu VUK Genel Tebliği ile 1.1.2027\'den itibaren e-Belge düzenleme izni olan yeni nesil ödeme kaydedici cihazlarla e-Arşiv fatura düzenlenebilecek; "bilgi fişi" tanımı ve bilgi fişinin e-Belge yerine kullanılabildiği haller kaldırılıyor, yazar kasa fişi ise sürüyor (<a href="/rehber/bilgi-fisi-kalkiyor-2027">bilgi fişi 2027</a>). Bilanço esasındaki şirketler için e-Arşiv zorunluluğu zaten 2026\'dan beri yürürlükte.</li>
</ul>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Sermayeyi masraf sanmak:</strong> 50.000 TL şirketin varlığıdır ve kuruluşta ödenmesi gerekmez.</li>
<li><strong>Kuruluş için notere gitmek:</strong> Sözleşme sicil müdürlüğünde imzalanır; imza beyannamesi de noterden alınmaz.</li>
<li><strong>Sermaye blokesi yaptırmak:</strong> %25 ön ödeme şartı yalnız anonim şirket içindir.</li>
<li><strong>Tescilden önce sözleşme imzalamak:</strong> Şirket 3 ay içinde kabul etmezse imzalayanlar şahsen sorumlu olur.</li>
<li><strong>Ortağın Bağ-Kur\'unu gözden kaçırmak:</strong> Müdür olmayan ortak da tescil tarihinden itibaren 4/b sigortalıdır.</li>
<li><strong>Kâğıt fatura düzenlemek:</strong> Bilanço esasında 2026\'dan beri tüm faturalar elektronik. Kâğıt fatura VUK md. 353\'teki özel usulsüzlük cezasına yol açabilir; 2026 tutarları <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura</a> rehberinde.</li>
<li><strong>Asgari kurumlar vergisini ilk yıl hesaplamak:</strong> Yeni şirket ilk 3 hesap döneminde asgari kurumlar vergisine tabi değildir; ancak birleşme, devir, nev\'i değişikliği ya da bölünmeyle kurulan şirket için bu istisna uygulanmaz.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>Limited şirket kurmak için en az ne kadar sermaye gerekir?</h3>
<p>En az 50.000 TL. Sermayenin kuruluşta ödenmesi şart değildir; tescili izleyen 24 ay içinde ödenir.</p>
<h3>Tek kişi limited şirket kurabilir mi?</h3>
<p>Evet. Limited şirket tek ortakla kurulabilir; tek ortaklı olma durumu tescil ve ilan edilir (TTK md. 574).</p>
<h3>Limited şirket kuruluşu kaç günde tamamlanır?</h3>
<p>Kanunda bir süre belirlenmemiştir. MERSİS başvurusu, sicil randevusu ve belgelerin eksiksiz olmasına göre değişir. Sözleşmenin imzasından itibaren tescil için 30 günlük kanuni süre vardır.</p>
<h3>Kuruluşta bankaya sermaye yatırmak zorunlu mu?</h3>
<p>Hayır. Limited şirkette nakdi payların %25\'inin tescilden önce ödenmesi şartı uygulanmaz (TTK md. 585). Yalnız sermayenin on binde 4\'ü oranındaki Rekabet Kurumu payı yatırılır.</p>
<h3>Limited şirket ortağı Bağ-Kur\'lu olur mu?</h3>
<p>Evet. Tüm ortaklar 4/b kapsamındadır ve sigortalılık şirketin tescil tarihinde başlar. Ortak başka bir işte 4/a sigortalıysa 4/a esas alınır.</p>
<h3>Limited şirketin vergi oranı yüzde kaç?</h3>
<p>Kurumlar vergisi %25\'tir (finans ve sigorta gibi bazı kurumlar için %30). Gerçek kişi ortağa dağıtılan kârdan ayrıca %15 stopaj kesilir.</p>
<h3>Yeni kurulan limited şirket asgari kurumlar vergisi öder mi?</h3>
<p>İlk kez faaliyete başlayan şirkette asgari kurumlar vergisi, faaliyete başlanılan hesap döneminden itibaren 3 hesap dönemi uygulanmaz (KVK md. 32/C-5). Birleşme, devir, nev\'i değişikliği ya da bölünmeyle kurulan şirketler bu istisnadan yararlanamaz. Sonrasında kazancın %10\'undan az olmamak üzere hesaplanır.</p>
<h3>Yeni kurulan limited şirket e-Fatura\'ya geçmek zorunda mı?</h3>
<p>Hasılat eşiği (3 milyon TL; bazı sektörlerde 500 bin TL) aşılmadıkça ya da hasılat şartı aranmayan bir grupta değilse e-Fatura zorunlu değildir. e-Defter ve e-Arşiv ise kuruluştan itibaren zorunludur.</p>
<h3>Limited şirket e-Tebligat\'a ne zaman başvurur?</h3>
<p>Kurumlar vergisi mükellefi olduğu için e-Tebligat zorunludur; başvuru işe başlama tarihini izleyen 15 gün içinde Dijital Vergi Dairesi\'nden yapılır (VUK md. 107/A; 596 Sıra No.lu VUK Genel Tebliği).</p>
<h3>Şirketin vergi borcundan ortak sorumlu mu?</h3>
<p>Şirketten tahsil edilemeyen kamu alacağından ortak, sermaye payı oranında sorumludur (6183 md. 35). Müdür ise kanuni temsilci sıfatıyla sorumludur (6183 md. 35 mükerrer, VUK md. 10).</p>
<h3>İmza beyannamesi için notere gitmek gerekir mi?</h3>
<p>Hayır. İmza kamu veri tabanlarından elektronik olarak alınır; kayıt yoksa imza beyanı ticaret sicili müdürlüğüne verilir (TTK md. 40/2).</p>
<h3>Sermayesi 50.000 TL\'nin altında olan eski şirket ne yapmalı?</h3>
<p>Sermayesini 31.12.2027\'ye kadar en az 50.000 TL\'ye yükseltmelidir. Yükseltmeyen şirket infisah etmiş sayılır (TTK geçici md. 15; süre 17.10.2026 tarihli tebliğle uzatıldı).</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a>, md. 40, 64, 332, 344, 519, 541, 543, 573–576, 580, 581, 583, 585–588, 595, 608, 610, 623, 636, geçici md. 15</li>
<li>7887 sayılı Cumhurbaşkanı Kararı (asgari sermaye); Anonim ve Limited Şirketlerin Sermayelerinin Yeni Asgari Tutarlara Yükseltme Süresinin Uzatılmasına İlişkin Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2026/10/20261017.htm">RG 17.10.2026, sayı 33403</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a>, md. 123 ve (1) sayılı tarife C; Harçlar Kanunu Genel Tebliği (Seri No: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025, sayı 33124</a> (5. mük.); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>, (2) sayılı tablo IV-16; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4054&amp;MevzuatTur=1&amp;MevzuatTertip=5">4054 sayılı Kanun</a>, md. 39; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5174&amp;MevzuatTur=1&amp;MevzuatTertip=5">5174 sayılı Kanun</a>, md. 24, 26, 71</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 10, 107/A, 153, 177, 353; 509, 589 ve 596 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/10/20261011.htm">RG 11.10.2026</a>) Sıra No.lu VUK Genel Tebliğleri; e-Defter Genel Tebliği (Sıra No: 1 ve 5)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a>, md. 14, 17, 21, 32, 32/C</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a>, md. 22/3, 86, 94, 98, 103; mük. md. 120</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a>, md. 4, 7, 9, 53; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Kanun</a>, md. 35 ve 35 mükerrer</li>
</ul>
<p>Son kontrol: 01.12.2026. Tutarlar 2026 yılına aittir; 2027 tutarları resmî olarak yayımlandığında güncellenecektir.</p>',
    'resmi-tatiller-2027' => '<p>2027\'de izin planı, vardiya çizelgesi ya da bordrodaki tatil mesaisi için hangi günlerin resmî tatil olduğunu aşağıdaki tablo gösterir. Sabit günler 2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun\'dan, Ramazan ve Kurban Bayramı tarihleri Diyanet İşleri Başkanlığının 2027 takviminden alındı.</p>
<h2>2027 resmî tatil günleri</h2>
{{tablo:resmi-tatiller-2027}}
<h2>Ramazan ve Kurban Bayramı 2027</h2>
<ul>
<li><strong>Ramazan Bayramı:</strong> 9, 10 ve 11 Mart 2027 (Salı, Çarşamba, Perşembe). Arife 8 Mart 2027 Pazartesi; tatil saat 13.00\'te başlar.</li>
<li><strong>Kurban Bayramı:</strong> 16, 17, 18 ve 19 Mayıs 2027 (Pazar–Çarşamba). Arife 15 Mayıs 2027 Cumartesi; tatil saat 13.00\'te başlar.</li>
</ul>
<p>Tarihler Diyanet İşleri Başkanlığının <a href="https://vakithesaplama.diyanet.gov.tr/icerik.php?icerik=154">2027 Yılı Dini Günler</a> ve <a href="https://vakithesaplama.diyanet.gov.tr/icerik.php?icerik=159">2027 Yılı Resmi Tatiller</a> listeleriyle karşılaştırıldı (08.12.2026).</p>
<h2>Hafta sonuna denk gelen tatiller</h2>
<ul>
<li>1 Mayıs Emek ve Dayanışma Günü Cumartesi\'ye denk geliyor.</li>
<li>Kurban Bayramı arifesi Cumartesi, bayramın ilk günü Pazar\'a denk geliyor; hafta içine düşen bayram günleri 17, 18 ve 19 Mayıs.</li>
<li>19 Mayıs Atatürk\'ü Anma, Gençlik ve Spor Bayramı, Kurban Bayramı\'nın 4. günüyle aynı gün. Aynı gün iki kez tatil sayılmaz; tabloda tek satırdır.</li>
</ul>
<p>Hafta sonuna denk gelen resmî tatil başka bir güne kaydırılmaz.</p>
<h2>Köprü gün (idari izin)</h2>
<p>2027 için idari izin kararı henüz yayımlanmadı. Bayramla hafta sonu arasında kalan günlerin izinli sayılması kamu kurumlarında Cumhurbaşkanlığı genelgesiyle belirlenir ve yalnız kamu personelini bağlar; bu günler resmî tatil sayılmaz. Özel sektörde işverenin kararına bağlıdır. Karar yayımlanırsa bu bölüme eklenir.</p>
<h2>Resmî tatilde çalışma ve ücret</h2>
<p>4857 sayılı İş Kanunu\'nun 47. maddesine göre resmî tatilde çalışmayan işçiye o günün ücreti tam ödenir; çalışan işçiye ayrıca çalıştığı her gün için bir günlük ücret daha ödenir. Tatil günlerinde çalışılıp çalışılmayacağı toplu ya da bireysel iş sözleşmesiyle kararlaştırılır (md. 44). Arife günlerinde tatil 13.00\'te başladığından öğleden sonraki çalışma yarım gün olarak değerlendirilir.</p>
<ul>
<li><a href="/araclar/resmi-tatil-mesaisi-hesaplama">Resmî tatil mesaisi hesaplama</a>: bayramda ve genel tatilde çalışılan günün ek ücreti.</li>
<li><a href="/araclar/fazla-mesai-hesaplama">Fazla mesai hesaplama</a>: haftalık 45 saati aşan çalışmanın ücreti.</li>
<li><a href="/araclar/is-gunu-hesaplama">İş günü hesaplama</a>: iki tarih arasındaki iş günü; resmî tatiller ve arifeler düşülür.</li>
<li><a href="/araclar/yillik-izin-hesaplama">Yıllık izin hesaplama</a>: izin süresine denk gelen resmî tatiller izinden sayılmaz.</li>
</ul>
<h2>Vergi ve SGK son günlerine etkisi</h2>
<p>Bir beyanname ya da ödemenin son günü resmî tatile ya da hafta sonuna denk gelirse süre izleyen ilk iş gününe uzar (VUK md. 18). Yarım gün tatil olan arife günü süreyi uzatmaz. 2027\'deki kaymış son günler <a href="/beyanname-takvimi">beyanname ve ödeme takviminde</a> görülür. Asgari ücret, emekli zammı ve diğer yeni yıl tutarları için <a href="/oranlar/zam-ve-oran-tablosu">2027 zam ve oran tablosu</a>.</p>
<h2>Sık sorulan sorular</h2>
<h3>2027\'de kaç gün resmî tatil var?</h3>
<p>13 tam gün ve 3 yarım gün (Ramazan Bayramı arifesi, Kurban Bayramı arifesi ve 28 Ekim). 19 Mayıs, Kurban Bayramı\'nın 4. günüyle çakıştığı için tam gün sayısı 14 değil 13\'tür. Tam günlerden 11\'i, yarım günlerden 2\'si hafta içine denk geliyor.</p>
<h3>2027 Ramazan Bayramı ne zaman?</h3>
<p>9–11 Mart 2027, Salı\'dan Perşembe\'ye. Arife 8 Mart Pazartesi, saat 13.00\'ten itibaren tatildir.</p>
<h3>2027 Kurban Bayramı ne zaman?</h3>
<p>16–19 Mayıs 2027, Pazar\'dan Çarşamba\'ya. Arife 15 Mayıs Cumartesi, saat 13.00\'ten itibaren tatildir.</p>
<h3>Arife günü tam gün tatil mi?</h3>
<p>Hayır. Ramazan ve Kurban Bayramı arifesi ile 28 Ekim\'de tatil saat 13.00\'te başlar; sabah iş günüdür.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun</a>, md. 1 ve 2</li>
<li>Diyanet İşleri Başkanlığı, 2027 Yılı Dini Günler ve 2027 Yılı Resmi Tatiller listeleri (vakithesaplama.diyanet.gov.tr)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a>, md. 44 ve 47</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 18</li>
</ul>
<p>Son kontrol: 08.12.2026</p>',
    'bilanco-esasina-gecis-2027' => '<p>İşletme defteri tutan bir tüccarın 2026 iş hacmi bilanço hadlerini aştıysa, 1 Ocak 2027\'den itibaren defterini bilanço esasına göre tutması gerekebilir. Haddi bir kez aşmak her zaman yetmez: geçiş, aşımın oranına ve bir önceki yıla bağlıdır (VUK md. 180).</p>
<h2>Kısa cevap</h2>
<p>İşletme hesabı esasındaki tüccar, aşağıdaki iki durumdan biri gerçekleşirse 1.1.2027\'den itibaren bilanço esasına geçer:</p>
<ul>
<li>2026 iş hacmi, 2026 hadlerini <strong>%20\'den fazla</strong> aştıysa (tek yıl yeterli),</li>
<li>2026 iş hacmi 2026 hadlerini en çok %20 aştıysa ve 2025 iş hacmi de 2025 hadlerini aştıysa (arka arkaya iki yıl).</li>
</ul>
<p>2026\'da hadleri %20\'ye kadar aşan, 2025\'te ise aşmayan tüccar 2027\'de işletme defterine devam eder. 2027 iş hacmi de 2027 hadlerini aşarsa geçiş 1.1.2028\'de olur.</p>
<table>
<thead><tr><th>İş hacmi ölçüsü (VUK md. 177)</th><th>2025 haddi</th><th>2026 haddi</th><th>2026\'da %20 aşım sınırı</th></tr></thead>
<tbody>
<tr><td>Yıllık alışlar (alım satım, imalat)</td><td>2.000.000 TL</td><td>2.500.000 TL</td><td>3.000.000 TL</td></tr>
<tr><td>Yıllık satışlar (alım satım, imalat)</td><td>2.800.000 TL</td><td>3.500.000 TL</td><td>4.200.000 TL</td></tr>
<tr><td>Gayrisafi iş hasılatı (hizmet ve diğer işler)</td><td>990.000 TL</td><td>1.200.000 TL</td><td>1.440.000 TL</td></tr>
<tr><td>Karma: iş hasılatının 5 katı + yıllık satışlar</td><td>2.000.000 TL</td><td>2.500.000 TL</td><td>3.000.000 TL</td></tr>
</tbody>
</table>
<p>2026 hadleri 588 Sıra No.lu VUK Genel Tebliği (Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer), 2025 hadleri 577 Sıra No.lu VUK Genel Tebliği (Resmî Gazete 30.12.2024, sayı 32768, 2. mükerrer) ile belirlendi. "%20 aşım sınırı" sütunu kanundaki oranın 2026 hadlerine uygulanmasıdır; tebliğde ayrıca yazmaz. Önceki yıllar <a href="/oranlar/defter-tutma-hadleri">defter tutma hadleri</a> tablosunda.</p>
<h2>Hangi işte hangi tutara bakılır?</h2>
<ul>
<li><strong>Alım satım ve imalat (177/1):</strong> malları olduğu gibi ya da işledikten sonra satanlarda yıllık alışlar veya yıllık satışlar ölçülür. İkisinden birinin haddi aşması yeter.</li>
<li><strong>Hizmet ve diğer işler (177/2):</strong> bir yılda elde edilen gayrisafi iş hasılatına bakılır.</li>
<li><strong>İkisi birlikte (177/3):</strong> iş hasılatının beş katı ile yıllık satışlar toplanır, toplam karma hadle karşılaştırılır.</li>
</ul>
<p>Kanun "aşanlar" der; hadde eşit tutar haddi aşmış sayılmaz. Aynı şekilde tam %20 fazlalık "%20\'yi aşan" sayılmaz: 2026 satışları tam 4.200.000 TL olan tüccar için tek yıl kuralı işlemez, iki yıl kuralına bakılır. Her yılın iş hacmi o yılın hadleriyle karşılaştırılır; 2025 tutarları 2025 hadleriyle, 2026 tutarları 2026 hadleriyle.</p>
<h2>Hadlere bakılmadan bilanço esasında olanlar</h2>
<p>Her türlü ticaret şirketi (limited, anonim, kollektif, komandit) ve kurumlar vergisine tabi diğer tüzel kişiler iş hacminden bağımsız olarak birinci sınıf tüccardır (VUK md. 177/4 ve 177/5). Bu nedenle şirketler için "hadleri aştım mı?" sorusu doğmaz; işletme hesabına da geçemezler. Kurumlar vergisine tabi diğer tüzel kişilerden işin gereği bilanço tutması gerekmeyenlere Bakanlık izniyle işletme hesabı tutturulabilir; bu izin istisnadır. Adi ortaklıklar ise yaptıkları işe göre 177/1, 177/2 ya da 177/3\'teki hadlere tabidir.</p>
<p>Basit usulde vergilendirilenler ve serbest meslek erbabı bu sınıflandırmanın dışındadır. Basit usul şartları için <a href="/araclar/esnaf-muafiyeti-kontrol">esnaf muaflığı ve basit usul kontrolü</a> aracına bakılabilir.</p>
<h2>Örnek hesaplar</h2>
<h3>Alım satım: tek yılda %20\'den fazla aşım</h3>
<p>Bir hırdavatçının 2026 alışları 3.000.000 TL, satışları 4.400.000 TL. Alışlar haddin tam 1,20 katı, yani %20\'yi aşmıyor. Satışlar ise 4.400.000 / 3.500.000 = 1,257; had %25,7 aşılmış. Tek yıl kuralı işler: <strong>1.1.2027\'den bilanço esası</strong>, 2025\'e bakılmaz.</p>
<p>Aynı işletmenin 2026 satışları 3.900.000 TL (aşım %11,4), alışları 3.000.000 TL (aşım tam %20) olsaydı tek yıl kuralı işlemezdi. Bu durumda 2025\'e bakılır: 2025 alışları 1.900.000 TL (had 2.000.000 TL) ve satışları 2.600.000 TL (had 2.800.000 TL) ise 2025\'te aşım yoktur ve 2027\'de işletme defteri devam eder. 2025\'te alış ya da satıştan biri haddi aşmış olsaydı 1.1.2027\'den bilanço esasına geçilirdi.</p>
<h3>Hizmet: arka arkaya iki yıl aşım</h3>
<p>Bir oto tamircisinin gayrisafi iş hasılatı 2025\'te 1.050.000 TL (990.000 TL\'lik haddi %6,1 aşıyor), 2026\'da 1.300.000 TL (1.200.000 TL\'lik haddi %8,3 aşıyor). İki yıl üst üste aşım var, ikisi de %20\'nin altında. Sonuç: <strong>1.1.2027\'den bilanço esası</strong>.</p>
<h3>Karma faaliyet</h3>
<p>Hem parça satan hem montaj hizmeti veren bir işletme düşünün. 2026\'da iş hasılatı 400.000 TL, satışlar 800.000 TL: 400.000 × 5 + 800.000 = 2.800.000 TL. Karma had 2.500.000 TL, aşım %12. 2025\'te iş hasılatı 330.000 TL, satışlar 500.000 TL: 330.000 × 5 + 500.000 = 2.150.000 TL; 2025 karma haddi 2.000.000 TL, aşım %7,5. İki yıl üst üste aşım olduğu için 1.1.2027\'den bilanço esasına geçilir. 2025 toplamı 2.000.000 TL\'yi aşmasaydı 2027\'de işletme defteri sürerdi.</p>
<p>Kendi rakamlarınızı <a href="/araclar/defter-tutma-usulu-tespiti">defter tutma usulü ve sınıf tespiti</a> aracına girerek aynı karşılaştırmayı yıl yıl görebilirsiniz.</p>
<h2>Kendi isteğiyle bilanço esasına geçmek</h2>
<p>Hadleri aşmayan ikinci sınıf tüccar da dilerse bilanço esasına göre defter tutabilir (VUK md. 177/6 ve 181). Madde 181\'e göre bu yolla birinci sınıfa geçenler hakkında "evvelki maddenin hükümleri" uygulanır; kanunda isteğe bağlı geçişten sonra dilendiği yıl işletme defterine dönmeye izin veren ayrı bir hüküm yoktur. Uygulamada dönüş, hadlere göre birinci sınıfta olanlar için konan md. 179 şartlarına (bir yılda hadlerin %20\'sinden fazla altında kalmak ya da arka arkaya üç yıl altında kalmak) bağlı tutulur. Kanun bunu isteğe bağlı geçenler için açıkça yazmadığından karar vermeden önce vergi dairesine sorulmalıdır. İsteğe bağlı geçen de e-Defter tutmak zorundadır (aşağıya bakın).</p>
<h2>Geçişle birlikte ne değişir?</h2>
<ul>
<li>Defterler: işletme defteri yerine yevmiye defteri, defterikebir ve envanter defteri tutulur (VUK md. 182).</li>
<li>e-Defter: 1.1.2025\'ten itibaren bilanço esasına göre defter tutan herkes (zorunlu ya da isteğe bağlı) e-Defter tutar; sınıf değiştirerek geçenler sınıf değiştirme tarihinden itibaren (Elektronik Defter Genel Tebliği Sıra No: 1, 3.2.1/3 ve 3.2.6/3; Sıra No: 5 ile eklendi). 2027\'de geçen tüccar için bu tarih 1.1.2027\'dir. Yevmiye ve defterikebir elektronik tutulur; envanter defterinin e-Defter olarak tutulması isteğe bağlıdır; isteyen, Dijital Vergi Dairesi\'ndeki "Envanter Defteri Başvuru Dilekçesi" ile başvurur. Başvurmayan mükellefin e-Defter hesabı Gelir İdaresi tarafından zorunluluk tarihinden itibaren re\'sen açılır ve bu tarihten sonra kâğıda tutulan defterler hiç tutulmamış sayılır.</li>
<li>Açılış envanteri ve bilançosu: bilanço esasında ticari kazanç, dönem sonu ve dönem başı özsermayesi arasındaki farktan bulunur. Bu yüzden 1.1.2027 itibarıyla işletmedeki mallar, alacaklar ve borçlar sayılıp ölçülerek değerlenir (envanter, VUK md. 186) ve açılış bilançosu çıkarılır. Envanter ve bilançolar envanter defterine kaydedilir (VUK md. 185).</li>
<li>e-Fatura: bilanço esasına geçmek tek başına e-Fatura zorunluluğu doğurmaz. Zorunluluk brüt satış hasılatına bağlıdır: 2026 hasılatı 3 milyon TL ve üzerindeyse 1 Temmuz 2027\'ye kadar e-Fatura\'ya geçilir. Ayrıntılar <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> rehberinde. Kâğıt fatura ise 1.1.2027\'den itibaren işletme defteri tutanlar için de kalkıyor (<a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura 2027</a>).</li>
</ul>
<h2>31 Aralık\'tan önce ne yapılmalı?</h2>
<ol>
<li><strong>2026 iş hacmini yıl sonu tahminiyle hesaplayın.</strong> Kesin rakam 31 Aralık\'ta belli olur, ama defter işlemleri yeni yıldan önce bitmelidir. 1 Ocak–15 Aralık arasındaki alış, satış ve hasılata yılın kalan günleri için tahmininizi ekleyin.</li>
<li><strong>2025 iş hacmini de 2025 hadleriyle karşılaştırın.</strong> 2026 aşımı %20\'yi geçmiyorsa sonucu 2025 belirler.</li>
<li><strong>Geçiş gerekiyorsa e-Defter düzenini kurun.</strong> e-Defter başvurusu edefter.gov.tr üzerinden yapılır; başvuruda nitelikli elektronik sertifika (e-imza), mali mühür ya da Dijital Vergi Dairesi / e-Devlet şifresi kullanılabilir. Defter ve berat dosyaları e-imza ya da mali mühürle imzalanır ve Gelir İdaresinden uyumluluk onayı almış bir yazılım gerekir. Mükellef muvafakatname verirse defter ve berat dosyalarını yetkili meslek mensubu kendi mali mührü ya da e-imzasıyla da onaylayabilir.</li>
<li><strong>Envanter defterine karar verin.</strong> Envanter defterini e-Defter olarak tutmayacaksanız kâğıt envanter defterini sınıf değiştirme tarihinden, yani 1.1.2027\'den önce notere tasdik ettirin (VUK md. 220 ve 221/3).</li>
<li><strong>Açılış envanterine hazırlanın.</strong> 31.12.2026 akşamı ya da 1.1.2027 sabahı stok sayımı yapın; cari hesap bakiyelerini, banka, kasa ve borç dökümlerini mutabakatla hazırlayın.</li>
<li><strong>Muhasebe ücretini yeniden konuşun.</strong> Bilanço esasında defter yükü artar; mesleki ücret tarifesindeki fark için <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a> aracına bakılabilir.</li>
</ol>
<h2>2027 hadleri ne olacak?</h2>
<p>2027 hadleri 15.12.2026 itibarıyla yayımlanmadı. Hadler her yıl, önceki yılın yeniden değerleme oranında artırılarak VUK genel tebliğiyle ilan edilir (VUK mük. md. 414; 2026 için oran %27,83, 599 Sıra No.lu VUK Genel Tebliği). Hesaplanan tutarın %5\'ini aşmayan kesirler dikkate alınmadığı için 2027 tutarları basit çarpımla kesin olarak bulunamaz; bu sayfada tahmin verilmez. 2027 hadleri 1.1.2028 geçişini belirler: 2027 iş hacmi 2027 hadleriyle karşılaştırılır. Tebliğ yayımlandığında <a href="/oranlar/defter-tutma-hadleri">defter tutma hadleri</a> tablosuna eklenir.</p>
<h2>Sık sorulan sorular</h2>
<h3>2026\'da hadleri aştım, 2027\'de bilanço esasına geçmek zorunda mıyım?</h3>
<p>Aşım %20\'yi geçtiyse evet. Geçmediyse 2025 iş hacmine bakılır: 2025\'te de 2025 hadleri aşıldıysa evet, aşılmadıysa 2027\'de işletme defteri sürer.</p>
<h3>Satışlarım hadde tam eşit; haddi aşmış sayılır mıyım?</h3>
<p>Hayır. VUK md. 177 "aşanlar" der; eşit tutar haddi aşmaz.</p>
<h3>Limited şirketim var, cirom düşük; işletme defteri tutabilir miyim?</h3>
<p>Hayır. Ticaret şirketleri iş hacminden bağımsız olarak bilanço esasına göre defter tutar (VUK md. 177/4).</p>
<h3>Geçiş yıl ortasında olabilir mi?</h3>
<p>Hadleri aşma nedeniyle geçişte hayır. Sınıf değiştirme, şartların gerçekleştiği hesap dönemini izleyen dönemin başından itibaren hüküm doğurur (VUK md. 180). Takvim yılını hesap dönemi olarak kullanan tüccar için bu tarih 1 Ocak\'tır.</p>
<h3>Yeni işe başladım; hangi defteri tutarım?</h3>
<p>Yeni işe başlayan tüccar, yıllık iş hacmine göre sınıflandırılıncaya kadar ikinci sınıf tüccar gibi hareket edebilir (VUK md. 178). Şirket kurduysanız bu kural uygulanmaz; şirket kuruluştan itibaren bilanço esasındadır.</p>
<h3>Bilanço esasına geçince e-Defter zorunlu mu?</h3>
<p>Evet. 1.1.2025\'ten itibaren sınıf değiştirerek bilanço esasına geçen mükellefler sınıf değiştirme tarihinden itibaren e-Defter tutar. İsteğe bağlı olarak bilanço esasına geçenler için de aynı kural geçerlidir. Envanter defterinin elektronik tutulması ise isteğe bağlıdır.</p>
<h2>Netleşmemiş konular</h2>
<p>Alış, satış ve hasılat tutarlarının KDV dahil mi hariç mi ölçüleceği VUK md. 177\'nin metninde açıkça yazmaz; bu sayfa bu konuda kesin bilgi vermez. Yıl içinde işe başlayanların ilk yıl iş hacminin yıllığa çevrilip çevrilmeyeceği de kanun metninden çıkmaz. Bu iki durumda karar vermeden önce muhasebecinizle ya da vergi dairesiyle teyit edin; gerekirse Gelir İdaresinden özelge istenebilir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 176–182, 185, 186, 220, 221 ve mük. 414</li>
<li>588 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>): 2026 hadleri</li>
<li>577 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241230M2.htm">Resmî Gazete 30.12.2024, sayı 32768, 2. mükerrer</a>): 2025 hadleri</li>
<li>599 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">Resmî Gazete 24.11.2026, sayı 33440</a>): 2026 yeniden değerleme oranı</li>
<li>Elektronik Defter Genel Tebliği (Sıra No: 1)\'nde Değişiklik Yapılmasına Dair Tebliğ (Sıra No: 5), <a href="https://www.resmigazete.gov.tr/eskiler/2024/11/20241108.htm">Resmî Gazete 08.11.2024, sayı 32716</a></li>
<li>Gelir İdaresi Başkanlığı, "Bilanço hesabı esasına göre defter tutma hadleri" (588 Sıra No.lu Tebliğ) ve "e-Defter Geçiş Zorunluluğu" bilgi notları (gib.gov.tr)</li>
<li>Gelir İdaresi Başkanlığı, Ticari Kazancın Gerçek Usulde Vergilendirilmesi Rehberi (2013 baskısı), "Sınıf Değiştirme" bölümü (kurallar için; tutarlar eskidir)</li>
</ul>
<p>Son kontrol: 15.12.2026</p>',
    'mali-musavir-e-donusum-bedeli' => '<p>Mali müşavirlerin yılda bir kez istediği "e-dönüşüm bedeli", e-Defter ve e-Belge düzeninin getirdiği yazılım, sertifika, entegratör ve takip işlerinin karşılığıdır. Resmî asgari ücret tarifesinde bu adla ayrı bir kalem yoktur; bedel, taraflar arasındaki sözleşmeye dayanır.</p>
<figure><img src="/assets/img/rehber/mali-musavir-e-donusum-bedeli-foto-1.webp" alt="Muhasebe bürosunda dizüstü bilgisayara takılı e-imza ya da mali mühür USB cihazı; kenarda ciltli kâğıt defter, arkada yazıcı ve klasörler" width="1200" height="675"></figure>
<h2>Kısa cevap</h2>
<p>e-Defter tutan bir firmada yevmiye ve kebir defteri için notere ya da ticaret siciline açılış ve kapanış onayı yaptırılmaz. Kâğıt dönemin bu masrafı kalkmış, yerine başka kalemler gelmiştir: GİB\'e uyumlu e-Defter yazılımı, defter ve beratları imzalamak için mali mühür ya da e-imza, çoğu firmada e-Fatura ve e-Arşiv için özel entegratör paketi ve bunların süresinde yürümesini sağlayan takip işi. 2026 yılı Serbest Muhasebeci Mali Müşavirlik Asgari Ücret Tarifesi\'nde e-Defter ya da e-dönüşüm için ayrı bir satır bulunmaz. Bazı meslek odalarının tavsiye niteliğindeki tarifeleri ise e-Defter mükellefleri için aylık ücrete yüzde ilave öngörür.</p>
<h2>Kâğıt tasdik neden kalktı?</h2>
<p>Türk Ticaret Kanunu\'nun 64. maddesinin 3. fıkrasına göre ticari defterler elektronik ortamda tutulduğunda açılışta, yevmiye ve yönetim kurulu karar defterinin kapanışında noter ya da ticaret sicili onayı aranmaz. Elektronik Defter Genel Tebliği\'ne göre hesap döneminin ilk ayına ait berat açılış onayı, son ayına ait berat kapanış onayı yerine geçer. Berat, defterin özetini içeren ve Gelir İdaresi Başkanlığı\'nın mali mührüyle onaylanan elektronik dosyadır.</p>
<p>Bu, tasdik işinin ortadan kalktığı anlamına gelmez. Tasdikin yerini her ay ya da her geçici vergi döneminde tekrarlanan bir onay süreci almıştır. Kâğıt dönemde yılda bir iki kez notere gidilirken e-Defter\'de yılda 4 ila 12 kez berat alınır.</p>
<h2>e-Dönüşümün getirdiği maliyet kalemleri</h2>
<table>
<thead><tr><th>Kalem</th><th>Zorunlu mu?</th><th>Kimden alınır?</th><th>Ne sıklıkla?</th></tr></thead>
<tbody>
<tr><td>e-Defter oluşturma yazılımı</td><td>e-Defter\'e tabi firmada GİB uyumlu bir yazılım gerekir; hangi yazılımın kullanılacağı tercihe bağlıdır</td><td>Yazılım firması, entegratör ya da mali müşavirin kullandığı muhasebe programı</td><td>Genellikle yıllık lisans veya abonelik</td></tr>
<tr><td>Berat alma ve yükleme</td><td>Evet, belirlenen sürelerde</td><td>GİB e-Defter uygulaması ya da entegratör</td><td>Aylık veya geçici vergi dönemi bazında</td></tr>
<tr><td>GİB sisteminde kopya saklama</td><td>Evet; berat ile birlikte yapılır</td><td>GİB (berat ile birlikte yüklenir)</td><td>Her yüklemede</td></tr>
<tr><td>Ek saklama ve arşiv hizmeti</td><td>Hayır, tercihe bağlı</td><td>Entegratör veya veri merkezi</td><td>Aylık ya da yıllık</td></tr>
<tr><td>Mali mühür</td><td>Tüzel kişide imza için gerekir; muvafakatname varsa mali müşavir kendi mührüyle de imzalayabilir</td><td>TÜBİTAK Kamu SM</td><td>3 yılda bir</td></tr>
<tr><td>Nitelikli elektronik sertifika (e-imza)</td><td>Gerçek kişi mükellefler mali mühür yerine kullanabilir</td><td>Elektronik sertifika hizmet sağlayıcıları</td><td>1 ila 3 yılda bir</td></tr>
<tr><td>e-Fatura, e-Arşiv, e-İrsaliye paketi</td><td>Belge düzenleme zorunluluğu kapsama göre doğar; entegratör kullanmak tercihe bağlıdır, GİB portalı ücretsiz bir seçenektir</td><td>Özel entegratör</td><td>Genellikle yıllık kontör paketi</td></tr>
<tr><td>Kâğıt tutulan defterlerin onayı</td><td>Kâğıt tutulan envanter, pay, genel kurul ve karar defterleri için sürer</td><td>Noter veya ticaret sicili</td><td>Defter türüne göre</td></tr>
</tbody>
</table>
<p>Fiyat için resmî bir referans mali mühürdür: TÜBİTAK Kamu SM\'nin sitesinde 3 yıllık mali mühür sertifikası ve kart okuyucu 2.040 TL (KDV dahil) olarak yer alıyor. Aynı kurumun e-imza fiyatı 1 yıllık için 1.680 TL, 3 yıllık için 2.340 TL\'dir (KDV dahil, Aralık 2026). Entegratör ücretleri ise firmadan firmaya çok değişir. Aralık 2026\'da yayımlanmış bazı liste fiyatlarında 1.000 kontörlük yıllık e-Fatura paketi için birkaç bin TL görülüyor; bir entegratörün e-Defter paketleri de defter boyutuna göre yaklaşık 900 TL ile 8.000 TL arasında (KDV hariç) fiyatlanıyor. Bu rakamlar yalnızca fikir vermek içindir; güncel teklif alınmadan bütçe yapılmamalıdır.</p>
<h2>Mali müşavirin üstlendiği ek işler</h2>
<p>Bedelin bir kısmı satın alınan yazılım ve sertifikaya, bir kısmı da işin kendisine karşılık gelir. e-Defter düzeninde mali müşavirin yaptığı ek işler genellikle şunlardır:</p>
<ul>
<li><strong>Yükleme tercihi ve süre takibi:</strong> Berat yükleme aylık ya da geçici vergi dönemi bazında seçilir. Aylık yüklemede süre, ilgili ayı izleyen dördüncü ayın 10\'una kadardır. Süresinde yüklenmeyen beratların sonuçları tebliğde ayrıca düzenlenmiştir.</li>
<li><strong>Defterin hatasız oluşturulması:</strong> Yevmiye sıra numaraları, fiş ve belge bilgileri GİB\'in kontrolünden geçmezse berat alınamaz; hatanın bulunup düzeltilmesi zaman alır.</li>
<li><strong>İmza ve muvafakat:</strong> Firma muvafakatname verirse mali müşavir defteri kendi mali mührü ya da e-imzasıyla imzalayıp yükleyebilir. Bu, imza sorumluluğunun da bir kısmını üstlenmek demektir.</li>
<li><strong>Saklama kontrolü:</strong> Dosyaların GİB\'e yüklenmesi, firmanın kendi sisteminde saklama ve istendiğinde ibraz etme yükümlülüğünü kaldırmaz. Yedeklerin tutulup tutulmadığı izlenir.</li>
<li><strong>Entegratör ve sertifika takibi:</strong> Kontör bakiyesi, paket yenileme, mali mühür ve e-imza bitiş tarihleri izlenir; süresi dolan bir sertifika berat ve fatura akışını durdurabilir.</li>
</ul>
<h2>Bedel neden ayrı ve yılda bir kez isteniyor?</h2>
<figure><img src="/assets/img/rehber/mali-musavir-e-donusum-bedeli-foto-2.webp" alt="İşletme sahibi ile mali müşavir çay eşliğinde yıllık giderleri konuşuyor; masada tablet, dosyalar ve not defteri" width="1200" height="675" loading="lazy"></figure>
<p>Mali müşavirlik ücretlerinin alt sınırı her yıl Resmî Gazete\'de yayımlanan tarifeyle belirlenir. 2026 tarifesi 17.12.2025 tarihli Resmî Gazete\'de yayımlanmıştır; defter tutma ücretleri aylık ve KDV dahildir. Tarifede e-Defter ya da e-dönüşüm için ayrı bir satır ya da ilave oranı yoktur. Kendi durumunuza göre asgari defter tutma ücretini <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a> aracıyla görebilirsiniz.</p>
<p>Ayrı bir bedelin dayanağı sözleşme serbestisidir. Serbest Muhasebeci Mali Müşavir Ücretlerinin Esasları Hakkında Yönetmelik\'e göre ücret sözleşmesi yazılı yapılır ve hangi iş için ne kadar ücret alınacağı açıkça belirtilir. Sözleşmede aksine hüküm yoksa sonradan ortaya çıkan işler ayrıca ücrete tabidir; iş sahibine ait harç ve giderler de iş sahibinin sorumluluğundadır. Sözleşmeye giderlerin sonradan iş sahibinden tahsil edileceğine dair hüküm konulabilir.</p>
<p>Odaların tavsiye tarifeleri de konuya değinir. Örneğin Tekirdağ SMMM Odası\'nın 2026 tarifesi e-Defter\'e tabi gelir ve kurumlar vergisi mükelleflerine tarifenin yüzde 20 artırılarak uygulanmasını önerir. İstanbul SMMM Odası\'nın 2024 için önerdiği tarifede de e-Defter uygulamalarında yüzde 20 ilave yer alır. Bu tarifeler bağlayıcı değildir ve ilaveyi aylık ücrete ekler. "Yılda bir kez" ödeme ise uygulamada tercih edilen bir yöntemdir. Lisanslar ve kontör paketleri genellikle yıllık satıldığı ve e-Defter hesap dönemiyle açılıp kapandığı için bu yöntem iki taraf için de hesap kolaylığı sağlar.</p>
<p>Bedel konuşulurken iki ayrım yapmak işi kolaylaştırır. Birincisi, mali müşavirin hizmet ücreti ile firma adına satın alınan yazılım, kontör ve sertifika gibi masrafların ayrı yazılmasıdır. İkincisi, firma adına alınan ürünün faturasının mümkünse doğrudan firma adına düzenlenmesidir.</p>
<h2>Kâğıt ve kırtasiye masrafları sürüyor</h2>
<p>e-Defter, büronun kâğıt giderini sıfırlamaz:</p>
<ul>
<li>Envanter defterinin e-Defter olarak tutulması isteğe bağlıdır; kâğıt tutuluyorsa noter onayı devam eder. Pay defteri, genel kurul ve karar defterleri de kâğıt tutulabilir.</li>
<li>Türk Ticaret Kanunu açılış bilançosu ve finansal tabloları, görüntü veya veri taşıyıcıda saklanabilecek belgelerin dışında tutar; bunlar imzalı asıl olarak saklanır. Defter ve belgeler ticaret hukukuna göre 10 yıl, vergi hukukuna göre 5 yıl saklanır.</li>
<li>e-Belge kapsamı dışından gelen faturalar, fişler, banka dekontları, sözleşmeler ve personel evrakı kâğıt olarak gelmeye devam eder.</li>
<li>Muhasebe fişleri kâğıtta da tutulabilir. Beyanname ve tahakkuk çıktıları ile firma dosyaları birçok büroda hâlâ basılı arşivlenir.</li>
</ul>
<p>Yazıcı, toner, kâğıt, klasör ve arşiv alanı bu yüzden büronun sabit giderleri arasında kalır.</p>
<h2>Firma sahibi ve mali müşavir için kontrol listesi</h2>
<ol>
<li>Firmanın e-Defter ve e-Fatura kapsamında olup olmadığını netleştirin; geçiş şartları <a href="/rehber/bilanco-esasina-gecis-2027">bilanço esasına geçiş</a> ve <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> rehberlerinde anlatılıyor.</li>
<li>Yazılım, entegratör, mali mühür ve saklama kalemlerinden hangisinin firmaya, hangisinin büroya ait olduğunu yazın.</li>
<li>Hizmet ücreti ile masraf yansıtmasını sözleşmede ayrı satırlarda gösterin.</li>
<li>Mali mühür ve e-imza bitiş tarihlerini ve kontör bakiyesini düzenli kontrol edin.</li>
</ol>
<h2>Netleşmemiş konular</h2>
<p>2027 yılı asgari ücret tarifesi bu yazının hazırlandığı 17.12.2026 tarihinde henüz yayımlanmamıştı; yeni tarifede e-Defter ile ilgili bir kalem olup olmayacağı bilinmiyor. e-Defter dosyalarının GİB dışında saklanması için izinli kuruluş listesinin güncel durumu ve hesap döneminin son ayına ait beratların yükleme süresi resmî kaynaktan ayrıca kontrol edilmelidir. Entegratör fiyatları ticari olduğu için sık değişir.</p>
<h2>Kaynaklar</h2>
<ul>
<li>2026 Yılı SM, SMMM ve YMM Asgari Ücret Tarifesi (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251217-2-1.pdf">Resmî Gazete 17.12.2025, sayı 33110</a>)</li>
<li>Serbest Muhasebeci, Serbest Muhasebeci Mali Müşavir ve Yeminli Mali Müşavir Ücretlerinin Esasları Hakkında Yönetmelik, md. 13, 14, 15, 20 (<a href="https://www.turmob.org.tr/Arsiv/FCKEditor/userfiles/file/Yonetmelik_MMKarari_Yasa_10_4_2018/1-Ucretlerin%20Esas_Hak_Yonetmelik.pdf">TÜRMOB metni</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.5.6102.pdf">6102 sayılı Türk Ticaret Kanunu</a>, md. 64 ve 82</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.4.213.pdf">213 sayılı Vergi Usul Kanunu</a>, mükerrer md. 242 ve md. 253</li>
<li>Elektronik Defter Genel Tebliği (Sıra No: 1)\'nde Değişiklik Yapılmasına Dair Tebliğ (Sıra No: 4), Resmî Gazete 21.05.2024, sayı 32552</li>
<li><a href="https://www.turmob.org.tr/e-donusum/edefter/ibrazi">TÜRMOB e-Dönüşüm: e-Defter dosyalarının muhafaza ve ibrazı</a></li>
<li><a href="https://www.tekirdagsmmmo.org.tr/upload2019/files/AUT/2026/2026_AUT_TDGx.pdf">Tekirdağ SMMM Odası 2026 tavsiye ücret tarifesi</a>; <a href="https://ismmmo.org.tr/dosya/4592/Uye-Dosya/08012024-tavsiye-edilen-asgari-ucret-tarifesi-2024.pdf">İSMMMO 2024 önerilen asgari ücret tarifesi</a></li>
<li><a href="https://mm.kamusm.gov.tr/fiyatlandirma.jsp">TÜBİTAK Kamu SM mali mühür fiyatları</a> ve <a href="https://kamusm.bilgem.tubitak.gov.tr/urunler/nitelikli_elektronik_sertifika/fiyatlandirma.jsp">e-imza fiyatları</a></li>
</ul>
<p>Son kontrol: 17.12.2026</p>',
    'zam-ve-oran-tablosu' => '<p>Ocak 2027 bordrosu, emekli aylığı ya da MTV ödemesi için hangi tutarın kesinleştiğini bilmek gerekiyorsa tek tek kurum duyurusu aramak yerine aşağıdaki tabloya bakın. Her kalem ayrı bir kararla belli olur; açıklanan kalemde 2027 değeri, açıklanmayanda şu an geçerli 2026 değeri yazar.</p>
<h2>2027\'de açıklananlar ve bekleyenler</h2>
{{tablo:zam-tablosu-2027}}
<h2>Hangi tutar ne zaman belli olur?</h2>
<ul>
<li><strong>Asgari ücret, SGK taban ve tavanı:</strong> Asgari Ücret Tespit Komisyonu kararıyla belirlenir; 2026 tutarı 23 Aralık 2025\'te açıklanmıştı. SGK tabanı brüt asgari ücrete, tavanı bunun 9 katına eşit olduğundan üçü aynı gün kesinleşir.</li>
<li><strong>SSK ve Bağ-Kur emekli zammı:</strong> Temmuz–Aralık 2026 TÜFE değişimi kadardır. TÜİK Aralık verisini Ocak başında açıklar (beklenen tarih {{tufe:yayim-2026-12}}).</li>
<li><strong>Memur ve memur emeklisi zammı:</strong> toplu sözleşmedeki Ocak 2027 artışı %5\'tir; Temmuz–Aralık 2026 enflasyonu %7\'yi aşarsa aşan kısım enflasyon farkı olarak eklenir. Katsayılar Hazine ve Maliye Bakanlığı genelgesiyle ilan edilir.</li>
<li><strong>Kıdem tazminatı tavanı:</strong> memur katsayılarından hesaplandığı için Ocak tavanı katsayı genelgesiyle aynı gün belli olur.</li>
<li><strong>Gelir vergisi dilimleri, MTV ve harçlar:</strong> yeniden değerleme oranı esas alınarak güncellenir; 2026 oranı %27,83\'tür (599 Sıra No.lu VUK Genel Tebliği). Geçerli olan tebliğde ilan edilen tutardır. 2026\'da MTV ve harçlarda Cumhurbaşkanı Kararıyla %18,95 artış uygulanmış, tutarlar 31.12.2025 tarihli Resmî Gazete\'nin 5. mükerreriyle yayımlanmıştı.</li>
</ul>
<h2>Değişiklik günlüğü</h2>
<p>Bir 2027 değeri resmî kaynakta yayımlanıp siteye işlendiğinde tarih ve saatiyle aşağıya eklenir; bağlı oran sayfaları ve hesaplama araçları aynı anda yeni değeri kullanmaya başlar. Sonradan yapılan düzeltme ayrı satır olarak görünür.</p>
{{tablo:zam-gunlugu-2027}}
<h2>Tablo nasıl dolduruluyor?</h2>
<p>Bir değer ancak resmî metin yayımlandıktan sonra girilir: Resmî Gazete, TÜİK bülteni ya da Hazine ve Maliye Bakanlığı genelgesi. Haberlerde dolaşan beklenti ve senaryo rakamları kullanılmaz; açıklanmamış bir yıl için tahmini tutar yazılmaz. Süreç <a href="/editoryal-ilkeler#oranlar-nasil-guncellenir">Editoryal İlkeler</a> sayfasında anlatılıyor.</p>
<h2>Kalemlerin ayrıntılı sayfaları</h2>
<ul>
<li><a href="/oranlar/asgari-ucret">Asgari ücret</a>, <a href="/oranlar/sgk-taban-tavan">SGK taban ve tavan</a>, <a href="/oranlar/gelir-vergisi-dilimleri">gelir vergisi dilimleri</a></li>
<li><a href="/oranlar/memur-ve-emekli-zam-oranlari">Memur ve emekli zam oranları</a>, <a href="/oranlar/memur-maas-katsayilari">memur maaş katsayıları</a>, <a href="/oranlar/kidem-tazminati-tavani">kıdem tazminatı tavanı</a></li>
<li><a href="/oranlar/mtv-tutarlari">MTV tutarları</a>, <a href="/oranlar/harc-tutarlari">harç tutarları</a>, <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a></li>
<li>Bayram ve tatil günleri: <a href="/rehber/resmi-tatiller-2027">2027 resmî tatiller</a></li>
</ul>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/maas-hesaplama">Maaş hesaplama</a> ve <a href="/araclar/asgari-ucret-hesaplama">asgari ücret hesaplama</a>: yeni asgari ücret ve dilimler işlenince 2027 dönemi seçilebilir.</li>
<li><a href="/araclar/emekli-zammi-hesaplama">Emekli zammı hesaplama</a> ve <a href="/araclar/memur-maas-zammi-hesaplama">memur maaş zammı hesaplama</a>: kendi aylığınız üzerinde artışı gösterir.</li>
<li><a href="/araclar/mtv-hesaplama">MTV hesaplama</a> ve <a href="/araclar/harc-hesaplama">harç hesaplama</a>: taşıt ve belge türüne göre tutar.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li>Resmî Gazete (asgari ücret kararı; gelir vergisi, motorlu taşıtlar vergisi ve harçlar genel tebliğleri)</li>
<li>Türkiye İstatistik Kurumu, Tüketici Fiyat Endeksi bültenleri</li>
<li>Hazine ve Maliye Bakanlığı, "Mali ve Sosyal Haklar" genelgeleri</li>
<li>Kamu Görevlileri Hakem Kurulunun 2025/1 sayılı Kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Gazete 27.08.2025, sayı 32999</a></li>
<li>599 Sıra No.lu Vergi Usul Kanunu Genel Tebliği, <a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">Resmî Gazete 24.11.2026, sayı 33440</a></li>
</ul>',
    'asgari-ucret' => '<p>{{yeniyil:ozet-asgari-ucret-2027}} Brütten nete yalnız SGK ve işsizlik sigortası işçi payları düşülür; asgari ücrete isabet eden gelir ve damga vergisi istisnadır.</p>
<h2>Güncel asgari ücret tablosu</h2>
<p>Aşağıdaki tablo, bordro hesaplama araçlarının kullandığı güncel değerlerden üretilir. 2026 değerleri yürürlüktedir; 2027 sütunu, yeni asgari ücret Resmî Gazete\'de yayımlanıp siteye eklenene kadar "Bekleniyor" olarak görünür. Tablo bekâr, tam ay çalışan ve herhangi bir teşvikten yararlanmayan bir işçi için hazırlanmıştır.</p>
{{tablo:asgari-ucret}}
<p>2026 yılında brüt asgari ücret aylık 33.030,00 TL, net asgari ücret 28.075,50 TL\'dir. Bu tutarlar 1 Ocak 2026 ile 31 Aralık 2026 arasında geçerlidir. Brüt ile net arasındaki fark yalnızca SGK işçi payı ve işsizlik sigortası işçi payından oluşur; asgari ücrete isabet eden gelir vergisi ve damga vergisi istisna kapsamında olduğu için kesilmez.</p>
<h2>2027 asgari ücreti ne zaman belli olur?</h2>
<p>Asgari ücret, işçi, işveren ve hükümet temsilcilerinden oluşan Asgari Ücret Tespit Komisyonu tarafından belirlenir. Son yıllarda yeni yıl tutarı Aralık ayında açıklanmaktadır; 2026 asgari ücreti 23 Aralık 2025\'te açıklanmıştır. 2027 tutarı bu sayfanın son kontrol tarihi itibarıyla açıklanmamıştır. Komisyon kararı Resmî Gazete\'de yayımlandığında tablo 2027 değerleriyle dolar.</p>
<p>Asgari ücretin belirlenmesi yalnızca bordroyu etkilemez. Birçok tutar asgari ücrete bağlıdır:</p>
<ul>
<li><strong>SGK prime esas kazanç alt sınırı</strong> brüt asgari ücrete eşittir; üst sınır bunun 9 katıdır (bkz. <a href="/oranlar/sgk-taban-tavan">SGK taban ve tavan</a>).</li>
<li><strong>Bağ-Kur primleri</strong> aynı kazanç sınırları üzerinden hesaplanır.</li>
<li><strong>Asgari ücret gelir vergisi ve damga vergisi istisnası</strong> her ay asgari ücret tutarına göre hesaplanır; asgari ücret değişince istisna tutarı da değişir.</li>
</ul>
<h2>Asgari ücret istisnası nasıl işler?</h2>
<p>Gelir Vergisi Kanunu\'nun 23. maddesinin 18 numaralı bendi uyarınca ücretlilerin, asgari ücrete isabet eden kazançları gelir vergisinden istisnadır. Aynı şekilde asgari ücrete isabet eden tutar damga vergisinden de istisnadır. Bu istisna yalnızca asgari ücretle çalışanlara değil, asgari ücretin üzerinde ücret alan herkese uygulanır.</p>
<p>Uygulamada hesap şöyle yapılır:</p>
<ol>
<li>Çalışanın brüt ücretinden SGK ve işsizlik sigortası işçi payları düşülerek gelir vergisi matrahı bulunur.</li>
<li>Bu matrah, yılbaşından itibaren biriken (kümülatif) matraha eklenir ve gelir vergisi tarifesine göre vergi hesaplanır.</li>
<li>Aynı ay için asgari ücretin matrahı üzerinden hesaplanan gelir vergisi, istisna olarak bu vergiden düşülür.</li>
<li>Damga vergisinde de brüt ücret üzerinden hesaplanan vergiden, brüt asgari ücret üzerinden hesaplanan damga vergisi düşülür.</li>
</ol>
<p>Asgari ücretlinin kümülatif matrahı yıl içinde bir üst dilime geçtiğinde, istisna tutarı da aynı dilim oranıyla hesaplandığından asgari ücretlinin neti yıl boyunca değişmez. Asgari ücretin üzerinde ücret alanlarda ise yıl ilerledikçe kümülatif matrah üst dilimlere geçer ve net ücret azalabilir; istisna bu düşüşün yalnızca asgari ücrete karşılık gelen kısmını karşılar.</p>
<h2>İşveren maliyeti</h2>
<p>İşverenin asgari ücretli bir çalışan için katlandığı maliyet, brüt ücrete işveren SGK payı ve işveren işsizlik sigortası payının eklenmesiyle bulunur. 7566 sayılı Kanun ile 2026\'dan itibaren işveren SGK payı %21,75\'tir. Yukarıdaki tabloda gösterilen maliyet teşviksiz tutardır.</p>
<p>Hazine teşvikinden yararlanan işverenlerde işveren payı imalat sanayiinde 5 puan, diğer sektörlerde 2 puan indirimli uygulanır. Bu nedenle aynı brüt ücret için işveren maliyeti, işyerinin imalat sanayiinde olup olmamasına göre farklılaşır. Diğer istihdam teşvikleri maliyeti ayrıca etkileyebilir; teşvik koşulları her işyeri için ayrı değerlendirilmelidir.</p>
<h2>Örnek: istisnanın bordroya etkisi (2026)</h2>
<p>Tablodaki sıfır tutarlar, verginin hiç hesaplanmadığı anlamına gelmez; vergi hesaplanır ve aynı tutarda istisna düşülür. Asgari ücretlide gelir vergisi matrahı 33.030,00 − 4.624,20 − 330,30 = 28.075,50 TL\'dir. Bu matrahın %15\'i olan 4.211,33 TL hesaplanan vergidir ve tamamı istisna olarak düşülür. Damga vergisinde de 33.030,00 × binde 7,59 = 250,70 TL hesaplanır ve tamamı istisnadır.</p>
<p>Brüt ücreti 50.000 TL olan bir çalışanda ise Ocak ayında hesap şöyledir:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>SGK ve işsizlik işçi payı (%14 + %1)</td><td>7.500,00 TL</td></tr>
<tr><td>Gelir vergisi: 42.500,00 × %15 = 6.375,00; istisna 4.211,33</td><td>2.163,67 TL</td></tr>
<tr><td>Damga vergisi: 379,50; istisna 250,70</td><td>128,80 TL</td></tr>
<tr><td><strong>Net ücret</strong></td><td><strong>40.207,53 TL</strong></td></tr>
</tbody>
</table>
<p>Görüldüğü gibi istisna, ücret ne olursa olsun asgari ücrete isabet eden vergi kadardır; asgari ücretin üzerindeki kısım normal tarifeyle vergilendirilir. Aynı çalışan için teşviksiz işveren maliyeti 50.000,00 + 10.875,00 (SGK %21,75) + 1.000,00 (işsizlik %2) = 61.875,00 TL\'dir.</p>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Net ile brütü karıştırmak:</strong> İş sözleşmesinde ücretin brüt mü net mi olduğu açıkça yazılmalıdır. Asgari ücret değiştiğinde "net asgari ücret" üzerinden anlaşılmış ücretlerde brüt tutar ve işveren maliyeti de değişir.</li>
<li><strong>Teşvikli maliyeti her işyeri için geçerli saymak:</strong> Hazine teşviki prim borcu olmayan ve bildirgelerini süresinde veren işverenlere uygulanır. Teşvik, brüt ücret × indirim puanı kadar maliyeti azaltır; asgari ücrette bu tutar 5 puan için 1.651,50 TL, 2 puan için 660,60 TL\'dir.</li>
<li><strong>Yeni yıl tutarını erken uygulamak:</strong> Ocak bordrosunda yeni asgari ücret, kararın Resmî Gazete\'de yayımlanmasından sonra kullanılmalıdır; tahmini tutarla hazırlanan bordro sonradan düzeltme gerektirir.</li>
</ul>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/asgari-ucret-hesaplama">Asgari ücret hesaplama</a>: brütten nete kesintileri ve istisna tutarlarını gösterir.</li>
<li><a href="/araclar/maas-hesaplama">Maaş hesaplama</a>: asgari ücretin üzerindeki ücretlerde istisnanın etkisini ay ay hesaplar.</li>
<li><a href="/araclar/isveren-maliyeti-hesaplama">İşveren maliyeti hesaplama</a>: imalat ve imalat dışı teşvik seçimiyle toplam maliyeti verir.</li>
</ul>
<p>Hesaplamalar bilgilendirme amaçlıdır. Kısmi çalışma, eksik gün, engellilik indirimi ya da teşvik içeren bordrolarda sonuç farklı olabilir.</p>
<h2>Kaynaklar</h2>
<ul>
<li>Asgari Ücret Tespit Komisyonu Kararı, 2026 yılı tutarları (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a>, md. 23/18 ve md. 103</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a></li>
<li>7566 sayılı Kanun (işveren SGK payı)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a></li>
</ul>
<p>Son kontrol: 22.11.2026</p>',
    'gelir-vergisi-dilimleri' => '<p>{{yeniyil:ozet-gelir-vergisi-2027}} 2026 tarifesi %15\'ten %40\'a beş dilimlidir: matrah dilimlere bölünür ve her dilim kendi oranıyla vergilenir; üçüncü dilimin sınırı ücretlerde ve ücret dışı gelirlerde farklıdır.</p>
<h2>Gelir vergisi tarifesi</h2>
<p>Gelir Vergisi Kanunu\'nun 103. maddesindeki tarife, ücret gelirleri ve ücret dışı gelirler için iki ayrı tablo halinde gösterilir. Tablolar, gelir vergisi hesaplama araçlarının kullandığı güncel tarifeden üretilir. 2027 tarifesi yayımlanana kadar 2027 sütunu "Bekleniyor" görünür.</p>
<h3>Ücret gelirleri</h3>
{{tablo:gv-ucret}}
<h3>Ücret dışı gelirler</h3>
{{tablo:gv-diger}}
<p>2026 yılında ücret gelirleri için dilim sınırları 190.000 TL, 400.000 TL, 1.500.000 TL ve 5.300.000 TL\'dir; oranlar sırasıyla %15, %20, %27, %35 ve %40\'tır. Ücret dışı gelirlerde (kira, serbest meslek, ticari kazanç beyanı gibi) üçüncü dilimin üst sınırı 1.000.000 TL\'dir; diğer sınırlar ve oranlar aynıdır. 2026 tarifesi 332 Seri No.lu Gelir Vergisi Genel Tebliği ile ilan edilmiştir.</p>
<h2>Ücret ve ücret dışı tarife farkı</h2>
<p>İki tarife arasındaki tek fark üçüncü dilimdedir. Ücret gelirinde %27 oranı 1.500.000 TL\'ye kadar uygulanırken, ücret dışı gelirlerde 1.000.000 TL\'yi aşan kısım %35 oranıyla vergilendirilir. Bu ayrım, ücretlilerin yıl içinde stopaj yoluyla ödediği vergi yükünü sınırlamak için yapılmıştır.</p>
<p>Ücret tarifesi şu durumlarda uygulanır:</p>
<ul>
<li>Bordroda aylık gelir vergisi kesintisinin hesaplanmasında,</li>
<li>Yalnızca ücret gelirinin beyan edildiği yıllık beyannamelerde (örneğin birden fazla işverenden ücret alıp beyan sınırını aşanlar).</li>
</ul>
<h3>Örnek: 1.200.000 TL matrah (2026)</h3>
<table>
<thead><tr><th>Dilim</th><th>Ücret tarifesi</th><th>Ücret dışı tarife</th></tr></thead>
<tbody>
<tr><td>İlk 190.000 TL (%15)</td><td>28.500 TL</td><td>28.500 TL</td></tr>
<tr><td>190.000 – 400.000 TL (%20)</td><td>42.000 TL</td><td>42.000 TL</td></tr>
<tr><td>400.000 TL üzeri, 3. dilim (%27)</td><td>800.000 × %27 = 216.000 TL</td><td>600.000 × %27 = 162.000 TL</td></tr>
<tr><td>1.000.000 TL üzeri (%35)</td><td>—</td><td>200.000 × %35 = 70.000 TL</td></tr>
<tr><td><strong>Toplam vergi</strong></td><td><strong>286.500 TL</strong></td><td><strong>302.500 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı matrahta ücret dışı gelirin vergisi 16.000 TL daha yüksektir; fark yalnızca 1.000.000 TL ile 1.500.000 TL arasındaki tutarlardan doğar.</p>
<p>Beyannamede ücretle birlikte başka gelir de beyan ediliyorsa, toplam gelir ücret dışı tarifeye göre vergilendirilir. Bu durumda ücret dışı gelirin eklenmesiyle oluşan vergi farkı yalnızca eklenen gelirden kaynaklanmaz; tarife farkı da hesaba girer. Beyan edilecek tutar her mükellefin durumuna göre ayrıca hesaplanmalıdır.</p>
<h2>Kümülatif matrah ve dilim geçişi</h2>
<p>Ücretlerde gelir vergisi her ay ayrı ayrı değil, yılbaşından itibaren biriken matrah üzerinden hesaplanır. Ocak ayında matrah ilk dilimde kalırken yıl ilerledikçe toplam matrah 190.000 TL\'yi aştığında o ayın ücretinin aşan kısmı %20 oranıyla vergilendirilir. Bu nedenle brüt ücret yıl boyunca aynı kalsa bile net ücret yılın ikinci yarısında genellikle düşer.</p>
<p>Dilim geçişi yalnızca dilim sınırını aşan kısmı etkiler. Matrahın tamamı üst orana göre yeniden vergilendirilmez; yani "bir üst dilime geçtim, tüm maaşım daha çok vergilendirilecek" düşüncesi doğru değildir. Asgari ücret istisnası da aylık hesapta ayrıca düşülür (bkz. <a href="/oranlar/asgari-ucret">asgari ücret</a>).</p>
<h3>Örnek: aylık bordroda dilim geçişi (2026)</h3>
<p>Brüt ücreti her ay 60.000 TL olan bir çalışanın aylık gelir vergisi matrahı, %15\'lik SGK ve işsizlik işçi payları düşüldükten sonra 51.000 TL\'dir. Kümülatif matrah Mart sonunda 153.000 TL\'ye, Nisan sonunda 204.000 TL\'ye ulaşır.</p>
<table>
<thead><tr><th>Ay</th><th>Kümülatif matrah</th><th>Hesaplanan vergi</th><th>İstisna sonrası vergi</th></tr></thead>
<tbody>
<tr><td>Mart</td><td>153.000 TL</td><td>51.000 × %15 = 7.650,00 TL</td><td>3.438,67 TL</td></tr>
<tr><td>Nisan</td><td>204.000 TL</td><td>37.000 × %15 + 14.000 × %20 = 8.350,00 TL</td><td>4.138,67 TL</td></tr>
<tr><td>Mayıs</td><td>255.000 TL</td><td>51.000 × %20 = 10.200,00 TL</td><td>5.988,67 TL</td></tr>
</tbody>
</table>
<p>Her ay 4.211,33 TL asgari ücret istisnası düşülür. Brüt ücret değişmediği hâlde net ücret Nisan\'da 700 TL, Mayıs\'ta 2.550 TL azalır. Bu düşüş bordro hatası değil, kümülatif matrahın ikinci dilime geçmesinin sonucudur.</p>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Kira veya serbest meslek kazancına ücret tarifesini uygulamak:</strong> Ücret dışı gelirlerde üçüncü dilimin üst sınırı 1.000.000 TL\'dir; matrah bu tutarı aştığında ücret tarifesiyle yapılan hesap vergiyi düşük gösterir.</li>
<li><strong>Birden fazla işverenden alınan ücreti gözden kaçırmak:</strong> Kümülatif matrah her işverenin bordrosunda ayrı izlenir. Bu durum yıllık beyanname verilmesini gerektirebilir; işverenlerin kestiği vergiler beyannamede hesaplanan vergiden mahsup edilir.</li>
<li><strong>Dilim sınırını aylık tutar sanmak:</strong> 190.000 TL gibi sınırlar yıllık matraha göredir; aylık ücret bu sınırlarla doğrudan karşılaştırılmaz.</li>
</ul>
<h2>Dilimler her yıl nasıl güncellenir?</h2>
<p>Gelir Vergisi Kanunu\'nun 123. maddesine göre 103. maddedeki dilim tutarları her yıl, Vergi Usul Kanunu hükümlerine göre belirlenen yeniden değerleme oranında artırılır. Yeni tarife, Gelir Vergisi Genel Tebliği ile Resmî Gazete\'de yayımlanır. Geçerli olan, tebliğde ilan edilen tutarlardır; tebliğden önce yeniden değerleme oranıyla yapılan hesaplar yalnızca kanunun genel kuralını yansıtır. 2027 tarifesinin bu yöntemle Aralık sonunda ilan edilmesi beklenmektedir.</p>
<p>2026 yılı için yeniden değerleme oranı 599 Sıra No.lu VUK Genel Tebliği (Resmî Gazete 24.11.2026) ile %27,83 olarak ilan edilmiştir. 2027 dilim tutarları ise ancak tebliğ yayımlandığında belli olur; bu sayfada tahmini tutar verilmez. Ayrıntılar için <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a> sayfasına bakabilirsiniz.</p>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/gelir-vergisi-hesaplama">Gelir vergisi hesaplama</a>: matrah ve gelir türüne göre tarifeden vergiyi hesaplar.</li>
<li><a href="/araclar/gelir-vergisi-dilimleri">Gelir vergisi dilimleri</a>: yürürlükteki dilim sınırlarını ve oranlarını gösterir.</li>
<li><a href="/araclar/maas-hesaplama">Maaş hesaplama</a>: kümülatif matrahın aylara göre etkisini gösterir.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a>, md. 103 ve md. 123</li>
<li>332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, mükerrer md. 298</li>
</ul>
<p>Son kontrol: 02.12.2026</p>',
    'kidem-tazminati-tavani' => '<p>{{yeniyil:ozet-kidem-2027}} Tavan yılda iki kez, Ocak ve Temmuz\'da memur maaş katsayılarıyla değişir; 2026\'da Ocak\'ta 64.948,77 TL, Temmuz\'da 73.729,87 TL oldu.</p>
<h2>Kıdem tazminatı tavanı tablosu</h2>
<p>Tablo, kıdem tazminatı hesaplama aracının kullandığı güncel değerlerden üretilir. 2027 Ocak dönemi tavanı açıklanıp siteye eklenene kadar ilgili sütun "Bekleniyor" görünür.</p>
{{tablo:kidem-tavani}}
<p>2026 yılının ilk yarısında (1 Ocak – 30 Haziran) kıdem tazminatı tavanı 64.948,77 TL, ikinci yarısında (1 Temmuz – 31 Aralık) 73.729,87 TL\'dir.</p>
<h2>Çıkış tarihine göre tavan: 2024\'ten bugüne</h2>
<p>Eski bir fesih için hesap yapıyorsanız sözleşmenin sona erdiği günü içeren satırdaki tavanı kullanın.</p>
{{tablo:kidem-tavan-donem}}
<h2>Tavan neden vardır, nasıl belirlenir?</h2>
<p>1475 sayılı İş Kanunu\'nun yürürlükte kalan 14. maddesine göre işçiye her tam hizmet yılı için 30 günlük giydirilmiş brüt ücreti tutarında kıdem tazminatı ödenir. Ancak bir yıl için ödenecek tutar, en yüksek devlet memuruna 5434 sayılı Kanun hükümlerine göre bir hizmet yılı için ödenecek emeklilik ikramiyesini geçemez. Bu üst sınıra kıdem tazminatı tavanı denir.</p>
<p>Emeklilik ikramiyesi memur maaş katsayıları üzerinden hesaplandığı için tavan da bu katsayılara bağlıdır. Katsayılar yılda iki kez, Ocak ve Temmuz\'da yeniden belirlenir; bu nedenle tavan da yılda iki kez değişir. Yeni katsayılar Hazine ve Maliye Bakanlığı genelgesiyle duyurulur.</p>
<p>2026 yılında aylık katsayı ilk yarıda 1,387871, ikinci yarıda 1,575512; taban aylık katsayısı ilk yarıda 22,722793, ikinci yarıda 25,794915 olarak uygulanmıştır.</p>
<h2>2027 Ocak tavanı ne zaman belli olur?</h2>
<p>2027 yılının ilk yarısına ait katsayıların Ocak başında yayımlanacak genelgeyle belirlenmesi beklenmektedir. Kamu görevlileri toplu sözleşmesine göre (Hakem Kurulu kararı, Resmî Gazete 27.08.2025) memur maaşlarına 2027\'nin ilk yarısında %5, ikinci yarısında %4 artış yapılacaktır. Buna 2026\'nın ikinci yarısına ait enflasyon farkı eklenir; enflasyon farkı, altı aylık TÜFE değişiminin %7\'yi aşan kısmıdır ve Aralık enflasyonu açıklandıktan sonra belli olur.</p>
<p>Bu nedenle 2027 Ocak tavanı için kesin tutar Ocak başından önce bilinemez. Bu sayfada tahmini tutar verilmez; genelge yayımlandığında tablo güncellenir.</p>
<h2>Tavan hesapta nasıl uygulanır?</h2>
<ol>
<li>İşçinin son brüt ücretine düzenli ödenen yol, yemek, ikramiye gibi para ve parayla ölçülebilen menfaatler eklenerek giydirilmiş ücret bulunur.</li>
<li>Giydirilmiş ücret, iş sözleşmesinin sona erdiği tarihte geçerli tavanla karşılaştırılır; yüksek olan değil, düşük olan esas alınır.</li>
<li>Bu tutar hizmet süresiyle (yıl, ay ve gün oranlanarak) çarpılır.</li>
<li>Kıdem tazminatından yalnızca damga vergisi kesilir; kanuni sınırlar içinde kalan kıdem tazminatı gelir vergisinden istisnadır.</li>
</ol>
<p>Hangi tavanın uygulanacağını sözleşmenin sona erme tarihi belirler. Örneğin 2026 Haziran\'da sona eren bir sözleşmede 64.948,77 TL, 2026 Temmuz\'da sona eren bir sözleşmede 73.729,87 TL tavanı esas alınır.</p>
<h3>Örnek</h3>
<p>Giydirilmiş brüt ücreti aylık 90.000 TL olan ve 5 tam yıl çalışan bir işçinin iş sözleşmesi Ağustos 2026\'da sona ererse, ücret tavanı aştığı için hesapta 73.729,87 TL esas alınır. Brüt kıdem tazminatı 73.729,87 × 5 = 368.649,35 TL olur. Bu tutardan binde 7,59 oranında 2.798,05 TL damga vergisi kesilir ve işçiye 365.851,30 TL ödenir. Aynı sözleşme Mayıs 2026\'da sona erseydi tavan 64.948,77 TL olacağından brüt tazminat 324.743,85 TL\'ye düşerdi.</p>
<h3>Kısmi yıl içeren örnek</h3>
<p>Kıdem tazminatı yalnızca tam yıllar için değil, artan ay ve günler için de oranlanarak ödenir. Formül: <code>brüt tazminat = min(giydirilmiş ücret, tavan) × (yıl + ay / 12 + gün / 365)</code>. Giydirilmiş brüt ücreti 60.000 TL olan ve 3 yıl 4 ay 10 gün çalışan bir işçinin sözleşmesi Eylül 2026\'da sona ererse ücret tavanın altında kaldığı için doğrudan kullanılır:</p>
<ul>
<li>3 yıl: 60.000 × 3 = 180.000,00 TL</li>
<li>4 ay: 60.000 × 4 / 12 = 20.000,00 TL</li>
<li>10 gün: 60.000 × 10 / 365 = 1.643,84 TL</li>
<li>Brüt tazminat 201.643,84 TL; damga vergisi (binde 7,59) 1.530,48 TL; net ödeme 200.113,36 TL</li>
</ul>
<h3>Yıl sonu ve Ocak geçişinde dikkat</h3>
<p>Yargıtay uygulamasına göre işveren sözleşmeyi bildirim süresi vermeden feshetmişse, işçi bildirim süresi içinde yürürlüğe giren tavan ve ücret artışından yararlanır (Yargıtay 9. HD 1998/4280 E., 1998/6443 K.; 9. HD 2025/1599 E., 2025/5178 K.). Aralık 2026\'da bildirimsiz feshedilen ve bildirim süresi Ocak 2027\'ye taşan bir sözleşmede bu nedenle 2027 Ocak tavanı gündeme gelebilir. Bu tavan açıklanmadan yapılan hesap kesin kabul edilmemeli, genelge yayımlandıktan sonra kontrol edilmelidir.</p>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Tavanı net ücretle karşılaştırmak:</strong> Karşılaştırma giydirilmiş brüt ücretle yapılır.</li>
<li><strong>Tavanı işe giriş tarihine göre seçmek:</strong> Esas olan sözleşmenin sona erdiği tarihteki tavandır.</li>
<li><strong>Düzenli ek ödemeleri unutmak:</strong> Süreklilik gösteren yol, yemek ve benzeri ödemeler giydirilmiş ücrete eklenmezse tazminat eksik hesaplanır; tavanın altında kalan ücretlerde bu fark doğrudan ödemeye yansır.</li>
</ul>
<p>İhbar tazminatında tavan uygulanmaz; ihbar süresine karşılık gelen ücret, giydirilmiş brüt ücret üzerinden hesaplanır ve gelir vergisi ile damga vergisine tabidir.</p>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/kidem-tazminati-hesaplama">Kıdem tazminatı hesaplama</a>: hizmet süresi ve giydirilmiş brüt ücretle, tavan kontrolü yaparak hesaplar.</li>
<li><a href="/araclar/ihbar-tazminati-hesaplama">İhbar tazminatı hesaplama</a>: hizmet süresine göre ihbar süresini ve vergileri hesaplar.</li>
</ul>
<p>Hesaplamalar bilgilendirme amaçlıdır; toplu iş sözleşmesi veya iş sözleşmesindeki özel hükümler sonucu değiştirebilir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1475&amp;MevzuatTur=1&amp;MevzuatTertip=5">1475 sayılı İş Kanunu</a>, md. 14</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5434&amp;MevzuatTur=1&amp;MevzuatTertip=3">5434 sayılı T.C. Emekli Sandığı Kanunu</a> (emeklilik ikramiyesi)</li>
<li>Çalışma ve Sosyal Güvenlik Bakanlığı, 2026 yılı kıdem tazminatı tavanı duyuruları</li>
<li>Kamu Görevlileri Hakem Kurulu kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Gazete 27.08.2025</a>)</li>
</ul>
<p>Son kontrol: 22.11.2026</p>',
    'yeniden-degerleme-orani' => '<p>2026 yeniden değerleme oranı %27,83\'tür; 599 Sıra No.lu VUK Genel Tebliği ile 24.11.2026\'da ilan edildi ve 2027\'de uygulanacak harç, ceza ve hadleri belirler.</p>
<h2>Yeniden değerleme oranı nedir?</h2>
<p>Yeniden değerleme oranı, vergi mevzuatındaki maktu tutarların enflasyon karşısında aşınmasını önlemek için kullanılan orandır. 213 sayılı Vergi Usul Kanunu\'nun mükerrer 298. maddesine göre oran, Türkiye İstatistik Kurumu\'nun yayımladığı yurt içi üretici fiyat endeksinde (Yİ-ÜFE) Ekim ayı itibarıyla on iki aylık ortalamalara göre meydana gelen artış oranıdır. Oran, Hazine ve Maliye Bakanlığı\'nın Vergi Usul Kanunu Genel Tebliği ile Resmî Gazete\'de ilan edilir.</p>
<p>Oran her yıl Kasım ayında belli olur ve belirlendiği yılı izleyen yılda uygulanacak tutarların hesaplanmasında kullanılır. Yani "2025 yılı için yeniden değerleme oranı" 2026\'da geçerli tutarları, "2026 yılı için yeniden değerleme oranı" 2027\'de geçerli tutarları belirler.</p>
<h2>2025 ve 2026 oranları</h2>
<table>
<thead><tr><th>Yıl</th><th>Oran</th><th>Durum</th></tr></thead>
<tbody>
<tr><td>2025</td><td>%25,49</td><td>585 Sıra No.lu VUK Genel Tebliği (Resmî Gazete 27.11.2025, sayı 33090); 2026 tutarlarında uygulandı</td></tr>
<tr><td>2026</td><td>%27,83</td><td>599 Sıra No.lu VUK Genel Tebliği (Resmî Gazete 24.11.2026, sayı 33440); 2027 tutarlarında uygulanır</td></tr>
</tbody>
</table>
<p>599 Sıra No.lu Tebliğ\'e göre %27,83 oranı, 2026 yılına ait son geçici vergi döneminde de uygulanır. Oranın ilan edilmesi 2027 tutarlarının da ilan edildiği anlamına gelmez: yeni maktu tutarlar ayrı tebliğlerle (VUK hadleri ve cezalar, harçlar, damga vergisi, MTV gibi) genellikle Aralık sonunda yayımlanır. Bu sayfanın son kontrol tarihi itibarıyla bu tebliğler yayımlanmamıştır. Hangi tutarın açıklandığını <a href="/oranlar/zam-ve-oran-tablosu">2027 zam ve oran tablosu</a> gösterir.</p>
<h2>Hangi tutarları etkiler?</h2>
<p>Yeniden değerleme oranı tek başına bir vergi değildir; başka kanunlardaki tutarların artırılmasında ölçü olarak kullanılır. Başlıca etkilediği alanlar:</p>
<ul>
<li><strong>Vergi Usul Kanunu\'ndaki maktu had ve tutarlar:</strong> fatura düzenleme sınırı, amortismana tabi olmayacak demirbaş tutarı, defter tutma hadleri gibi tutarlar.</li>
<li><strong>Vergi cezaları:</strong> özel usulsüzlük (VUK md. 353) ve usulsüzlük cezalarındaki maktu tutarlar. 2026\'da uygulanan ceza tutarları 588 Sıra No.lu VUK Genel Tebliği ile ilan edilmiştir.</li>
<li><strong>Harçlar:</strong> 492 sayılı Harçlar Kanunu\'na bağlı tarifelerdeki maktu harç tutarları. Pasaport, sürücü belgesi, IMEI ve dava harçlarının 2026 tutarları ve 2027 durumu: <a href="/oranlar/harc-tutarlari">harç tutarları</a>.</li>
<li><strong>Motorlu taşıtlar vergisi:</strong> MTV tarifesindeki tutarlar yeniden değerleme oranında artar; ancak Cumhurbaşkanı artışı farklı belirleyebilir. Örneğin 2026 yılında MTV tutarları, 2025 tutarlarının 1,1895 katı olarak uygulanmıştır; yani artış %25,49 değil %18,95 olmuştur. Motor hacmine göre tarife: <a href="/oranlar/mtv-tutarlari">MTV tutarları</a>.</li>
<li><strong>Damga vergisi maktu tutarları ve üst sınırı:</strong> 2026\'da Cumhurbaşkanı Kararı (10783) ile 2025 tutarlarının 1,1895 katı olarak belirlenmiştir.</li>
<li><strong>Gelir vergisi kanunundaki istisna ve hadler:</strong> çeşitli istisna tutarları ve beyan sınırları.</li>
</ul>
<h2>Gelir vergisi dilimleri ile ilişkisi</h2>
<p>Gelir vergisi tarifesindeki dilim tutarları da her yıl artırılır; ancak bu artışın dayanağı Vergi Usul Kanunu değil, Gelir Vergisi Kanunu\'nun 123. maddesidir. Bu madde, 103. maddedeki dilim tutarlarının her yıl, bir önceki yıl için belirlenen yeniden değerleme oranında artırılacağını düzenler. Yeni tarife ayrıca bir Gelir Vergisi Genel Tebliği ile ilan edilir (2026 tarifesi için 332 Seri No.).</p>
<p>Dolayısıyla yeniden değerleme oranının ilan edilmesi, 2027 gelir vergisi dilimlerinin aynı gün yürürlüğe girdiği anlamına gelmez. Dilimler Aralık sonunda yayımlanması beklenen tebliğle kesinleşir. Ayrıntı için <a href="/oranlar/gelir-vergisi-dilimleri">gelir vergisi dilimleri</a> sayfasına bakabilirsiniz.</p>
<h2>Oran ilan edildiğinde muhasebe tarafında yapılacaklar</h2>
<p>Yeniden değerleme oranına bağlı yeni hadler yılbaşından itibaren uygulandığı için Aralık ayında aşağıdaki kontrollerin yapılması yerinde olur:</p>
<ol>
<li><strong>Fatura düzenleme sınırı:</strong> VUK 232. maddedeki sınır 2026\'da 12.000 TL\'dir (588 Sıra No.lu Tebliğ). Yeni yıl tutarı ilan edildiğinde fatura ve gider pusulası uygulamalarında esas alınacak sınır güncellenmelidir.</li>
<li><strong>Doğrudan gider yazılabilecek demirbaş tutarı:</strong> Amortismana tabi tutulmadan gider yazılabilecek alım sınırı da yeniden değerleme oranıyla artar; yeni tutar ilan edildikten sonra yapılan alımlarda bu tutar esas alınır.</li>
<li><strong>Ceza tutarları:</strong> Usulsüzlük ve özel usulsüzlük cezalarının maktu tutarları yeni yılda değişir. Bir cezanın hangi yılın tutarıyla kesileceği, fiilin işlendiği tarihe göre belirlenir.</li>
<li><strong>Harç ve maktu damga vergisi:</strong> Yıl başında düzenlenecek sözleşme, ruhsat ve başvurularda yeni tarifelerin yayımlanıp yayımlanmadığı kontrol edilmelidir.</li>
</ol>
<h2>Sık karıştırılan konular</h2>
<ul>
<li><strong>Yeniden değerleme oranı enflasyon oranı değildir:</strong> Oran Yİ-ÜFE\'ye göre belirlenir; TÜFE\'ye bağlı emekli ve memur artışlarıyla aynı değildir.</li>
<li><strong>Yıl adlandırması:</strong> "2026 yılı için" ilan edilen oran 2026 tutarlarını değil, 2027\'de uygulanacak tutarları belirler.</li>
<li><strong>İşletme varlıklarının yeniden değerlemesi:</strong> Aynı maddenin (Ç) fıkrasındaki amortismana tabi iktisadi kıymetlerin yeniden değerlemesi ayrı bir uygulamadır; orada Yİ-ÜFE endeks oranları kullanılır ve bu sayfadaki oranla karıştırılmamalıdır.</li>
</ul>
<h2>Neleri etkilemez?</h2>
<ul>
<li>Asgari ücret, SGK taban ve tavanı: asgari ücret komisyonu kararına bağlıdır.</li>
<li>Kıdem tazminatı tavanı: memur maaş katsayılarına bağlıdır.</li>
<li>Gecikme zammı ve tecil faizi: Cumhurbaşkanı Kararı ile belirlenir.</li>
<li>Oranla belirlenen vergiler (KDV, stopaj oranları gibi): oranlar değişmez, yalnızca maktu tutarlar etkilenir.</li>
</ul>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/mtv-hesaplama">MTV hesaplama</a>: araç türü, yaşı ve değerine göre yıllık ve taksit tutarını gösterir.</li>
<li><a href="/araclar/gelir-vergisi-dilimleri">Gelir vergisi dilimleri</a>: yürürlükteki tarifeyi gösterir.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, mükerrer md. 298</li>
<li>585 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/11/20251127.htm">Resmî Gazete 27.11.2025, sayı 33090</a>)</li>
<li>599 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">Resmî Gazete 24.11.2026, sayı 33440</a>; 2026 yeniden değerleme oranı)</li>
<li>588 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (2026 ceza ve had tutarları)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a>, md. 123</li>
<li>Cumhurbaşkanı Kararı 10783 (2026 damga vergisi tutarları)</li>
<li>Türkiye İstatistik Kurumu, Yurt İçi Üretici Fiyat Endeksi, Ekim 2026</li>
</ul>
<p>Son kontrol: 02.12.2026</p>',
    'kira-artis-orani' => '<p>{{kira:uygulama-ay}} ayında yenilenen kira sözleşmelerinde uygulanacak en yüksek artış oranı: <strong>%{{kira:oran}}</strong> ({{kira:veri-ay}} TÜFE 12 aylık ortalama değişimi, TÜİK açıklama tarihi {{kira:ilan}}). Aşağıdaki tablo her ayın oranını, dayandığı veri ayını ve açıklanma tarihini gösterir.</p>
<h2>Aylık kira artış oranları</h2>
<p>Tablo, kira artış hesaplama aracının kullandığı verilerden üretilir ve TÜİK yeni ayın verisini açıkladığında güncellenir. Henüz açıklanmamış ay "Açıklanacak" olarak, beklenen tarihle birlikte görünür; bu satır için tahmin yapılmaz.</p>
{{tablo:kira-artis}}
<h2>Kira artış oranı nedir?</h2>
<p>Konut ve çatılı işyeri kiralarında yenilenen kira yılında kiraya yapılacak artış, 6098 sayılı Türk Borçlar Kanunu\'nun 344. maddesine göre bir önceki kira yılında tüketici fiyat endeksindeki on iki aylık ortalamalara göre değişim oranını geçemez. Taraflar sözleşmede daha yüksek bir oran yazmış olsa bile sınırı aşan kısım geçersizdir. Sözleşmede artış oranı yazmıyorsa da bu sınır, kiraya verenin isteyebileceği en yüksek artışı belirler.</p>
<p>Bu oran TÜİK\'in her ay yayımladığı Tüketici Fiyat Endeksi bülteninde "12 aylık ortalamalara göre değişim" olarak yer alır. Oran son on iki ayın endeks ortalamasını bir önceki on iki ayın ortalamasıyla karşılaştırdığı için aylık dalgalanmalardan daha az etkilenir ve yavaş değişir: 2025 başında %58,51 olan oran, {{kira:uygulama-ay}} yenilemeleri için %{{kira:oran}} düzeyindedir.</p>
<h2>Hangi ayın oranı uygulanır?</h2>
<p>Kira yılının yenilendiği ayda açıklanmış en son veri kullanılır. TÜİK bir ayın verisini izleyen ayın başında açıkladığı için uygulanan oran her zaman bir önceki ayın verisidir:</p>
<ul>
<li>Son açıklanan veri: {{kira:veri-ay}} verisi {{kira:ilan}} tarihinde açıklandı, oran %{{kira:oran}}; {{kira:uygulama-ay}} ayında yenilenen sözleşmelere uygulanır.</li>
<li>Sıradaki veri: {{kira:sonraki-veri-ay}} verisinin açıklanması beklenen tarih {{kira:sonraki-tarih}}; bu oran {{kira:sonraki-uygulama-ay}} yenilemelerine uygulanacaktır.</li>
<li>Geçmiş bir örnek: Eylül 2026 verisi 05.10.2026\'da açıklandı ve %31,49 oldu; Ekim 2026 yenilemelerine uygulandı.</li>
</ul>
<p>TÜİK verileri genellikle ayın 3\'ünde saat 10.00\'da yayımlar; bu gün hafta sonuna denk gelirse izleyen iş günü yayımlanır. Bayram gibi resmî tatillerde tarih kayabilir; örneğin Mayıs 2026 verisi 05.06.2026\'da açıklanmıştır. Kesin tarih TÜİK\'in Ulusal Veri Yayımlama Takvimi\'ndedir.</p>
<h2>Örnek hesaplama</h2>
<p>Kasım 2026 yenilemesi örneği (Ekim 2026 verisiyle hazırlanmış sabit örnektir; güncel oran yukarıdaki tablodadır): Aylık kirası 20.000 TL olan bir dairenin kira yılı Kasım 2026\'da yenilenmiş olsun. Uygulanan oran %31,23\'tür:</p>
<ul>
<li>Artış tutarı: 20.000 × %31,23 = 6.246,00 TL</li>
<li>Yeni aylık kira: 20.000 + 6.246 = 26.246,00 TL</li>
<li>Yıllık fark: 6.246 × 12 = 74.952,00 TL</li>
</ul>
<p>Aynı sözleşme Haziran 2026\'da yenilenmiş olsaydı oran %32,24, yeni kira 26.448,00 TL olurdu. Bu yüzden hesapta önce yenileme ayının doğru belirlenmesi gerekir.</p>
<h2>Özel kapsamlı göstergeler ve yıllık enflasyon kullanılmaz</h2>
<p>TÜİK bülteninde genel TÜFE\'nin yanında enerji, gıda gibi kalemleri dışarıda bırakan özel kapsamlı TÜFE göstergeleri de yer alır ve bunların da 12 aylık ortalama değişimi açıklanır. Bazı haberlerde bu değerler kira artış oranı gibi verilebilir. Kira artışında bu değerler kullanılmaz; yalnız genel TÜFE\'nin 12 aylık ortalamalara göre değişimi esas alınır. Aynı şekilde yıllık enflasyon (bir önceki yılın aynı ayına göre değişim) ve aylık değişim de kira artış oranı değildir.</p>
<h2>%25 sınırı ve beş yıl kuralı</h2>
<p>Konut kiralarında 11.06.2022 ile 01.07.2024 arasında geçici olarak %25 artış sınırı uygulanmıştı (7409 ve 7456 sayılı Kanunlar). Bu süre uzatılmadı; çatılı işyerlerinde ise bu sınır hiç uygulanmadı. Bugün konutta ve çatılı işyerinde aynı TÜFE sınırı geçerlidir.</p>
<p>Beş yıldan uzun süreli veya beş yıldan sonra yenilenen sözleşmelerde, yeni kira yılının bedeli dava açılırsa hâkim tarafından TÜFE değişimi, kiralananın durumu ve emsal kira bedelleri dikkate alınarak hakkaniyete göre belirlenir (TBK md. 344/3). Bu tutar bir oranla hesaplanamaz.</p>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Yenileme ayının verisini beklemek:</strong> Kasım yenilemesinde Kasım verisi değil, Kasım başında açıklanan Ekim verisi kullanılır.</li>
<li><strong>Yıllık enflasyonu kullanmak:</strong> Bültendeki yıllık değişim oranı farklı bir göstergedir; kira artışında 12 aylık ortalama değişim esas alınır.</li>
<li><strong>Özel kapsamlı göstergeyi kullanmak:</strong> Haberlerde geçen özel kapsamlı gösterge değerleri genel TÜFE\'den farklıdır ve kira artışında kullanılmaz.</li>
<li><strong>Sözleşmedeki yüksek oranı uygulamak:</strong> Sözleşmede yazan oran yasal sınırı aşıyorsa yalnız sınıra kadar olan kısım geçerlidir.</li>
<li><strong>Artışı yanlış tutara uygulamak:</strong> Oran, bir önceki kira yılında ödenen aylık kiraya uygulanır; yıl içinde yapılan ek ödemeler veya aidat gibi yan giderler kira bedeline eklenmez.</li>
</ul>
<h2>Hesaplama aracı</h2>
<p><a href="/araclar/kira-artis-orani-hesaplama">Kira artış oranı hesaplama</a> aracında mevcut kirayı ve yenileme ayını seçerek yeni kira bedelini, artış tutarını ve yıllık farkı hesaplayabilirsiniz. Sözleşmedeki oranı girerseniz yasal sınırla karşılaştırılır; oran henüz açıklanmamışsa beklenen açıklanma tarihi gösterilir. İşyeri kiralarında kiracının yapacağı vergi kesintisi için <a href="/araclar/kira-stopaji-hesaplama">kira stopajı hesaplama</a> aracı kullanılabilir.</p>
<p>Hesaplamalar bilgilendirme amaçlıdır; uyuşmazlık durumunda sözleşme hükümleri ve yargı kararları ayrıca değerlendirilmelidir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6098&amp;MevzuatTur=1&amp;MevzuatTertip=5">6098 sayılı Türk Borçlar Kanunu</a>, md. 339 ve md. 344</li>
<li>Türkiye İstatistik Kurumu, Tüketici Fiyat Endeksi aylık bültenleri (12 aylık ortalamalara göre değişim)</li>
<li>7409 ve 7456 sayılı Kanunlar (konut kiralarında geçici %25 sınırı, 11.06.2022–01.07.2024)</li>
</ul>
<p>Tablodaki son veri ayı: {{kira:veri-ay}} (TÜİK açıklama tarihi {{kira:ilan}}).</p>',
    'yi-ufe-endeksi' => '<p>Yurt içi üretici fiyat endeksi (Yİ-ÜFE, 2003=100) tablodaki son veriye göre {{yiufe:son-ay}} itibarıyla {{yiufe:son-deger}} düzeyindedir. Aşağıdaki tablo Ocak 2006\'dan bu yana her ayın endeks düzeyini gösterir; değer artış kazancı endekslemesi, yeniden değerleme ve enflasyon düzeltmesi hesaplarında doğrudan kullanılabilir.</p>
<h2>Aylık Yİ-ÜFE endeks tablosu</h2>
<p>Tablo, hesaplama araçlarının kullandığı Yİ-ÜFE verilerinden üretilir ve TÜİK yeni ayın verisini açıkladığında güncellenir. TÜİK bir ayın verisini izleyen ayın 3\'ünde (hafta sonuysa ilk iş günü) yayımlar; {{yiufe:sonraki-ay}} verisinin açıklanması beklenen tarih: {{yiufe:sonraki-tarih}}.</p>
{{tablo:yiufe}}
<h2>Yİ-ÜFE endeksi ne işe yarar?</h2>
<ul>
<li><strong>Değer artış kazancı (GVK mük. md. 81):</strong> Gayrimenkul gibi mallar beş yıl dolmadan satıldığında maliyet bedeli, satış ayından önceki ayın endeksinin alış ayından önceki ayın endeksine oranıyla artırılabilir. Bunun için artışın %10 veya üzerinde olması gerekir. Örneğin Mart 2023\'te alınıp Haziran 2026\'da satılan bir dairede Şubat 2023 (2.138,04) ve Mayıs 2026 (5.454,58) değerleri kullanılır; artış %155,12\'dir.</li>
<li><strong>Yeniden değerleme oranı (VUK mük. md. 298):</strong> Vergi kanunlarındaki maktu tutarları güncelleyen oran, Yİ-ÜFE\'nin Ekim ayı itibarıyla on iki aylık ortalamalara göre değişimidir. Bu tablodan 2025 için %25,49, 2026 için %27,83 sonucu çıkar.</li>
<li><strong>Enflasyon düzeltmesi ve amortismana tabi varlıkların yeniden değerlemesi (VUK mük. md. 298/A ve 298/Ç):</strong> Düzeltme katsayıları dönem sonu endeksinin işlem ayı endeksine bölünmesiyle bulunur. 7571 sayılı Kanunla eklenen VUK geçici md. 37 uyarınca 2025, 2026 ve 2027 hesap dönemlerinde enflasyon düzeltmesi yapılmaz; mük. md. 298/Ç kapsamındaki yeniden değerleme ise uygulanabilir.</li>
</ul>
<h2>Baz yılı: 2003=100 sürüyor</h2>
<p>TÜİK 2026\'dan itibaren tüketici fiyat endeksinde (TÜFE) baz yılını 2025=100\'e taşıdı. Yİ-ÜFE\'de böyle bir değişiklik yapılmadı; endeks 2003=100 bazıyla yayımlanmaya devam ediyor. Bu yüzden eski yıllara ait değerler bugünkü değerlerle doğrudan karşılaştırılabilir ve vergi hesaplarında bir dönüşüm katsayısı gerekmez.</p>
<h2>Hesaplamalarda dikkat edilecekler</h2>
<ul>
<li><strong>Doğru ay:</strong> Değer artış kazancında işlem ayının kendisi değil, bir önceki ayın endeksi kullanılır. Haziran 2026 satışında Mayıs 2026 değeri alınır.</li>
<li><strong>Endeks düzeyi ile değişim oranı farklıdır:</strong> Tablodaki sayılar endeks düzeyidir. Haberlerde verilen aylık veya yıllık "ÜFE enflasyonu" bu düzeylerden hesaplanan değişim oranıdır.</li>
<li><strong>Henüz yayımlanmamış ay:</strong> Bir işlemin önceki ayının verisi açıklanmamışsa hesap için verinin yayımlanmasını beklemek gerekir; tahmini değer kullanılmaz.</li>
<li><strong>2006 öncesi:</strong> Tablo Ocak 2006\'dan başlar. Daha eski aylar için değerleri TÜİK veri portalından alın.</li>
</ul>
<h2>Hesaplama aracı</h2>
<p><a href="/araclar/deger-artis-kazanci-hesaplama">Değer artış kazancı hesaplama</a> aracı, alış ve satış tarihine göre gerekli endeksleri bu tablodan kendisi doldurur. Yeniden değerleme oranının etkilediği tutarlar için <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a> sayfasına bakabilirsiniz.</p>
<h2>Kaynaklar</h2>
<ul>
<li>Türkiye İstatistik Kurumu, Üretici Fiyat Endeksleri aylık bültenleri (Yİ-ÜFE, 2003=100)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a>, mükerrer md. 81</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, mükerrer md. 298</li>
</ul>
<p>Ekim 2026\'ya kadarki endeks değerleri TCMB üretici fiyatları tablosundaki aylık ve yıllık değişimlerle karşılaştırılarak kontrol edilmiştir (son kontrol: 23.11.2026); sonraki aylar resmî kaynaktan eklenir. Tablodaki son veri ayı: {{yiufe:son-ay}}.</p>',
    'gecikme-zammi-ve-tecil-faizi-orani' => '<p>Bugün yürürlükteki gecikme zammı oranı aylık %{{deger:gecikme_zammi_aylik}}, vergi dairesi alacaklarında tecil faizi oranı yıllık %{{deger:vergi_tecil_faizi}}. Gecikme zammı, gecikme faizi ve tecil faizi arasındaki farklar ve ay kesri hesabı.</p>
<h2>Güncel gecikme zammı</h2>
<p>Tablo, hesaplama araçlarının kullandığı güncel oranlardan üretilir. Oran bir Cumhurbaşkanı Kararı ile değiştiğinde tablo yeni oranla güncellenir.</p>
{{tablo:gecikme-zammi}}
<p>Gecikme zammı oranı 27 Kasım 2026\'dan itibaren aylık %3,2 olarak belirlenmiştir (Cumhurbaşkanı Kararı 12028, Resmî Gazete 27.11.2026, sayı 33443; kararda ayrı bir yürürlük tarihi olmadığından yayım günü esas alınır). 13 Kasım 2025–26 Kasım 2026 arasında aylık %3,7 uygulanmıştır (Cumhurbaşkanı Kararı 10556). Bugün yürürlükteki oran: aylık %{{deger:gecikme_zammi_aylik}} ({{gecikme:baslangic}} tarihinden beri).</p>
<p>Vergi dairesi alacaklarında tecil faizi oranı, Tahsilat Genel Tebliği (Seri: C Sıra No: 10, Resmî Gazete 27.11.2026) ile 27 Kasım 2026\'dan itibaren yıllık %29\'dur; önceki oran yıllık %39\'du (Seri: C Sıra No: 9, 13.11.2025\'ten itibaren). 27.11.2026\'dan önce başvurulup sonra tecil edilen borçlarda başvuru tarihinden 26.11.2026\'ya kadar %39, sonrasında %29 uygulanır; tecil kararı 27.11.2026\'dan önce verilmiş ve ödenmekte olan borçlarda ise 27.11.2026\'ya kadar vadesi gelen taksitlere %39, sonra vadesi gelen taksitlere %29 uygulanır (Seri: A Sıra No: 1, A/11-a). SGK alacaklarında da 5510 sayılı Kanun md. 88 gereği 6183 sayılı Kanun uygulandığından (tecil bu maddedeki istisnalar arasında değildir) Kurum aynı oranı uygular: SGK tecil faizi de 27.11.2026\'dan itibaren yıllık %29\'dur. Bugün yürürlükteki tecil faizi: vergi dairesi alacaklarında yıllık %{{deger:vergi_tecil_faizi}}, SGK alacaklarında yıllık %{{deger:sgk_tecil_faizi}}. Bu genel orandan ayrı olarak, 30.11.2026 dahil vadesi gelmiş vergi dairesi alacakları için 05.02.2027\'ye kadar başvurulan tecillerde yıllık %18 uygulanır (Seri: B Sıra No: 21, Resmî Gazete 03.12.2026, sayı 33449). SGK\'da %18, Kasım 2026 dahil önceki aylara ait prim borçları için başvurusu ve ilk taksiti 01.02.2027\'ye kadar yapılan tecillerde uygulanır (SGK 2026/24 sayılı Genelge).</p>
<h2>Gecikme zammı, gecikme faizi ve tecil faizi farkı</h2>
<p>Üçü de vadesinde ödenmeyen kamu alacakları için hesaplanır, ancak dayanakları ve uygulandıkları durumlar farklıdır.</p>
<table>
<thead><tr><th></th><th>Gecikme zammı</th><th>Gecikme faizi</th><th>Tecil faizi</th></tr></thead>
<tbody>
<tr><td>Dayanak</td><td>6183 sayılı Kanun md. 51</td><td>213 sayılı VUK md. 112</td><td>6183 sayılı Kanun md. 48</td></tr>
<tr><td>Ne zaman uygulanır</td><td>Vadesinde ödenmeyen vergi ve diğer amme alacakları için vade tarihinden itibaren</td><td>İkmalen, re\'sen veya idarece tarh edilen vergilerde, normal vadeden tahakkuk tarihine (dava açılmışsa yargı kararının tebliğine) kadar; ay kesirleri dikkate alınmaz</td><td>Borcun taksitlendirilmesi (tecil) halinde, tecil süresince</td></tr>
<tr><td>Oran</td><td>Aylık %{{deger:gecikme_zammi_aylik}}</td><td>Gecikme zammı oranında</td><td>Yıllık %{{deger:vergi_tecil_faizi}} (vergi dairesi)</td></tr>
</tbody>
</table>
<h3>Gecikme zammı</h3>
<p>Vadesinde ödenmeyen bir vergi borcu için vade tarihinden ödeme tarihine kadar her ay için aylık oranda gecikme zammı hesaplanır. Gecikme zammı asıl borca eklenir ve borçla birlikte ödenir.</p>
<h3>Gecikme faizi</h3>
<p>İkmalen, re\'sen veya idarece tarh edilen vergilerde, verginin normal vade tarihinden tarhiyatın tahakkuk tarihine (dava açılmışsa yargı kararının tebliğine, davadan vazgeçilmişse vazgeçme dilekçesinin verildiği tarihe) kadar gecikme faizi hesaplanır; ay kesirleri dikkate alınmaz. Oran olarak 6183 sayılı Kanun\'daki gecikme zammı oranı kullanılır. Tahakkuktan sonra borç vadesinde ödenmezse bu kez gecikme zammı işler. Hesap için <a href="/araclar/pismanlik-zammi-hesaplama">Pişmanlık Zammı ve Gecikme Faizi Hesaplama</a> aracını kullanabilirsiniz.</p>
<h3>Tecil faizi</h3>
<p>Borcunu vadesinde ödeyemeyen mükellef, vergi dairesinden tecil ve taksitlendirme isteyebilir. Tecil kabul edilirse borç için gecikme zammı yerine yıllık oran üzerinden tecil faizi hesaplanır. 27.11.2026\'dan itibaren geçerli yıllık %29 oranı, aylık %3,2 gecikme zammının basit yıllık karşılığından (%38,4) düşüktür; bu nedenle ödeme güçlüğü çeken mükellefler için tecil maliyeti daha sınırlı kalabilir. Tecilin teminat gibi koşulları ve taksitlerin aksatılmasının sonuçları ayrıca değerlendirilmelidir.</p>
<h2>Ay kesri nasıl hesaplanır?</h2>
<p>Gecikme zammı tam aylar için aylık oranla hesaplanır. Bir aydan kısa kalan süre (ay kesri) için ise günlük hesap yapılır: aylık oran 30\'a bölünerek günlük oran bulunur; oran kesir olarak virgülden sonra 6 haneye yukarı yuvarlanır (%3,2 için 0,032 / 30 = 0,0010666… → 0,001067, yani günlük %0,1067; önceki %3,7 için %0,1234) ve kalan gün sayısıyla çarpılır. Yukarıdaki tabloda günlük oran bu yöntemle gösterilmiştir.</p>
<p>Örneğin 10.000 TL\'lik bir vergi borcu vadesinden 2 ay 15 gün sonra ödenirse (sürenin tamamında aylık %3,2 oranı geçerli varsayılmıştır):</p>
<ul>
<li>Tam aylar için: 10.000 × %3,2 × 2 = 640,00 TL</li>
<li>Ay kesri için: 10.000 × %0,1067 × 15 = 160,05 TL</li>
<li>Toplam gecikme zammı: 800,05 TL</li>
</ul>
<p>Süre boyunca oran değişmişse, her dönem kendi oranıyla ayrı hesaplanır. Bu nedenle eski tarihli borçlarda tek oranla yapılan hesap yanıltıcı olabilir.</p>
<h2>Tecil faizi için basit örnek</h2>
<p>Aynı 10.000 TL\'lik borç tecil edilir ve 6 ay sonra tek seferde ödenirse, basitleştirilmiş hesapla tecil faizi 10.000 × %29 × 6 / 12 = 1.450,00 TL olur. Aynı süre için gecikme zammı 10.000 × %3,2 × 6 = 1.920,00 TL\'dir. Taksitli ödemelerde faiz her taksitin kendi vadesine göre ayrı hesaplanır; bu nedenle gerçek tutar taksit planına bağlıdır.</p>
<p>Hangi tutarın tecile konu olacağı ve taksit planı vergi dairesinin yapacağı hesaba göre belli olur. Taksitlerden birinin süresinde ödenmemesinin sonuçları da tecil kararında ve ilgili mevzuatta yer alır; bu nedenle tecil talebinden önce koşullar dikkatle incelenmelidir.</p>
<h2>2026\'da tecil ile ilgili değişiklikler</h2>
<ul>
<li><strong>Tecil süresi:</strong> 6183 sayılı Kanun\'un 48. maddesindeki en fazla 36 aylık tecil süresi, 7582 sayılı Kanun (Resmî Gazete 04.06.2026) ile 72 aya çıkarılmıştır. Vergi dairesi borçlunun mali durumuna göre daha kısa süre belirleyebilir.</li>
<li><strong>Teminat sınırı:</strong> Tahsil dairesi bazında tecil edilen borçların toplamı 10.000.000 TL\'yi (dahil) aşmıyorsa teminat aranmaz; uygulanan sınır 11414 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 13.06.2026) ile belirlenmiştir.</li>
<li><strong>Vergi dairesi alacaklarında geçici %29:</strong> Tahsilat Genel Tebliği (Seri: B Sıra No: 20, Resmî Gazete 16.06.2026) kapsamında, 05.06.2026 dahil vadesi geldiği hâlde ödenmemiş vergi dairesi alacakları için 31.08.2026 tarihine kadar yapılan ve tebliğ şartlarına uyan tecil başvurularında yıllık %29 tecil faizi uygulandı. Tebliğde taksit sayısı likidite oranına göre 36, 48 veya 72; KDV ve BSMV borçlarında en fazla 12 olarak belirlenmişti. Başvuru süresi 31.08.2026\'da doldu.</li>
<li><strong>Genel tecil faizi %29:</strong> Tahsilat Genel Tebliği (Seri: C Sıra No: 10, Resmî Gazete 27.11.2026, sayı 33443) ile vergi dairesi alacaklarında genel tecil faizi 27.11.2026\'dan itibaren yıllık %39\'dan %29\'a indirilmiştir (Tebliğ yayımı tarihinde yürürlüğe girmiştir).</li>
<li><strong>Yıllık %18 özel tecil:</strong> Tahsilat Genel Tebliği (Seri: B Sıra No: 21, Resmî Gazete 03.12.2026, sayı 33449) 30.11.2026 dahil vadesi gelmiş vergi dairesi alacakları için 05.02.2027\'ye kadar yapılan başvurularda yıllık %18 tecil faizi getirdi; ilk taksit Şubat 2027\'de, taksit sayısı likidite oranına göre 48, 60 ya da 72, KDV\'de 36\'dır. ÖTV, BSMV ve 2026 geçici vergisi kapsam dışıdır. O tarihte ödenmekte olan tecillerin kalan taksitlerine de 03.12.2026\'dan itibaren %18 uygulanır. SGK aynı oranı 2026/24 sayılı Genelgeyle uygular. Başvuru adımları ve örnek hesap <a href="/rehber/vergi-sgk-borcu-yuzde-18-tecil">%18 tecil faiziyle taksitlendirme</a> rehberindedir.</li>
<li><strong>Gecikme zammı %3,2:</strong> 12028 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 27.11.2026) ile 6183 md. 51 gecikme zammı oranı aylık %3,7\'den %3,2\'ye indirilmiştir.</li>
</ul>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Zamma zam uygulamak:</strong> Gecikme zammının kendisine yeniden zam hesaplanmaz. Cezalarda ayrım vardır (6183 md. 51/3): vergi ziyaı cezasına tam oranda, mahkemelerin verdiği ceza niteliğindeki amme alacaklarına oranın yarısıyla gecikme zammı uygulanır; usulsüzlük cezası ve idari para cezası gibi diğer ceza niteliğindeki alacaklara uygulanmaz.</li>
<li><strong>Tecil tarihine kadar işleyen zammı unutmak:</strong> Tecil edilen borca, tecil tarihine kadar hesaplanan gecikme zammı da eklenir; tecil faizi bu tarihten sonra işler.</li>
<li><strong>Tatil gününe denk gelen vadeyi dikkate almamak:</strong> Son ödeme günü resmî tatile rastlarsa süre izleyen ilk iş günü sona erer; zam bu tarihten sonra başlar.</li>
<li><strong>SGK borcunu vergi borcu gibi hesaplamak:</strong> SGK prim borçlarında 5510 sayılı Kanun\'un 89. maddesine göre gecikme cezası ayrıca uygulanır. Tecilde 6183 md. 48 ve aynı tecil faizi oranı geçerlidir, ancak başvuru, süre ve teminat şartlarını SGK genelgeleri belirler (2026/15 ve 2026/24); bu borçlar için <a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme hesaplama</a> aracı kullanılmalıdır.</li>
</ul>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/gecikme-zammi-hesaplama">Gecikme zammı hesaplama</a>: vade ve ödeme tarihine göre, dönem dönem değişen oranları dikkate alarak hesaplar.</li>
<li><a href="/araclar/tecil-faizi-hesaplama">Tecil faizi hesaplama</a>: tecil süresi ve taksit sayısına göre faizi gösterir.</li>
</ul>
<p>Hesaplamalar bilgilendirme amaçlıdır; kesin borç tutarı vergi dairesi kayıtlarına göre belirlenir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun</a>, md. 48 ve md. 51</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 112</li>
<li>Cumhurbaşkanı Kararı 10556 (gecikme zammı oranı, 13.11.2025\'ten itibaren)</li>
<li>Cumhurbaşkanı Kararı 12028 (gecikme zammı oranı aylık %3,2; <a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261127.htm">Resmî Gazete 27.11.2026, sayı 33443</a>)</li>
<li>Tahsilat Genel Tebliği Seri: C Sıra No: 10 (tecil faizi yıllık %29; Resmî Gazete 27.11.2026, sayı 33443)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a>, md. 88 ve md. 89 (SGK alacaklarında 6183\'ün uygulanması, gecikme cezası ve gecikme zammı)</li>
</ul>
<p>Son kontrol: 01.12.2026</p>',
    'amortisman-oranlari-faydali-omur' => '<p>Amortisman oranları, 333 Sıra No.lu VUK Genel Tebliği ekindeki listede her iktisadi kıymet için belirlenen faydalı ömre göre bulunur: normal oran 100 ÷ faydalı ömürdür (ör. 5 yıl → %20, 50 yıl → %2). Aşağıdaki tabloda listenin değişiklikler işlenmiş 744 satırı yer alır.</p>
<h2>Amortisman oranları tablosu</h2>
<p>Tablo, <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> aracının kullandığı listenin aynısıdır. Kıymet adıyla ya da sıra numarasıyla arayabilirsiniz (ör. "bilgisayar", "6.1"). Kalın satırlar grup başlığıdır; ömrü bu başlığın altındaki satırlardan seçilir.</p>
{{tablo:amortisman}}
<h2>Oranlar nasıl okunur?</h2>
<ul>
<li><strong>Normal oran:</strong> 100\'ün faydalı ömre bölünmesiyle bulunur ve listede iki ondalığa <em>kesilerek</em> yazılır. Örneğin 7 yıl için 100 ÷ 7 = 14,2857 olduğundan oran %14,28\'dir (yuvarlama yapılsaydı %14,29 olurdu); 15 yıl için %6,66\'dır.</li>
<li><strong>Azalan bakiyeler oranı:</strong> normal oranın iki katıdır ve %50\'yi aşamaz (VUK md. 315 ve mük. md. 315). 2 yıllık ömürde normal oran %50 olduğundan azalan bakiyeler oranı da %50\'dir.</li>
<li><strong>Özel oranlı satırlar:</strong> 44.9 grubundaki film ve kasetler eşit oranla değil, yıllara göre belirlenen oranlarla itfa edilir (örneğin 1. yıl %60, 2. yıl %40).</li>
<li><strong>Tebliğ sütunu:</strong> satırı son belirleyen ya da değiştiren tebliğin Sıra No\'sunu gösterir.</li>
</ul>
<h2>Örnekler</h2>
<table>
<thead><tr><th>Kıymet (liste sıra no)</th><th>Faydalı ömür</th><th>Normal oran</th><th>Azalan bakiyeler</th></tr></thead>
<tbody>
<tr><td>Beton, kârgir, demir, çelik bina (1.1.1)</td><td>50 yıl</td><td>%2</td><td>%4</td></tr>
<tr><td>Plaka ve taşıt tanıma sistemleri (3.49.11; 576 Sıra No.)</td><td>2 yıl</td><td>%50</td><td>%50</td></tr>
<tr><td>Uçaklar ve uçak simülatörleri (6.12.1; 506 Sıra No.)</td><td>25 yıl</td><td>%4</td><td>%8</td></tr>
<tr><td>Gaz türbinleri (45.1.6; 458 Sıra No.)</td><td>15 yıl</td><td>%6,66</td><td>%13,32</td></tr>
</tbody>
</table>
<p>Gaz türbinleri satırı 458 Sıra No.lu Tebliğ ile 15 yıl olarak değiştirilmiştir; bazı eski derlemelerde bu satır 5 yıl %20 olarak geçmektedir.</p>
<h2>Sık aranan kıymetlerin süreleri</h2>
<table>
<thead><tr><th>Kıymet (liste sıra no)</th><th>Faydalı ömür</th><th>Normal oran</th></tr></thead>
<tbody>
<tr><td>Fabrika, atölye, garaj binası; beton, kârgir (1.2.1)</td><td>40 yıl</td><td>%2,5</td></tr>
<tr><td>İşyerinde kullanılan mobilya, masa, dolap ve diğer demirbaşlar (3.1)</td><td>5 yıl</td><td>%20</td></tr>
<tr><td>Televizyonlar (3.2)</td><td>5 yıl</td><td>%20</td></tr>
<tr><td>Cep telefonu (3.3)</td><td>3 yıl</td><td>%33,33</td></tr>
<tr><td>Buzdolabı, derin dondurucu; merkezi mutfak (3.10.4)</td><td>10 yıl</td><td>%10</td></tr>
<tr><td>Kuzine ve yer ocakları (3.10.7)</td><td>15 yıl</td><td>%6,66</td></tr>
<tr><td>Çamaşır yıkama ve sıkma makineleri; merkezi çamaşırhane (3.11.1)</td><td>10 yıl</td><td>%10</td></tr>
<tr><td>Kişisel bilgisayar, sunucu (4.1)</td><td>4 yıl</td><td>%25</td></tr>
<tr><td>Bilgisayar yazılımları (4.3)</td><td>3 yıl</td><td>%33,33</td></tr>
<tr><td>Otomobiller ve taksiler (6.1)</td><td>5 yıl</td><td>%20</td></tr>
<tr><td>Haklar: imtiyaz, patent, lisans, kullanım hakkı ve benzerleri (55)</td><td>15 yıl</td><td>%6,66</td></tr>
<tr><td>Özel maliyetler, kira süresi belli olmayan (56)</td><td>5 yıl</td><td>%20</td></tr>
<tr><td>Araştırma-geliştirme harcamaları (57)</td><td>5 yıl</td><td>%20</td></tr>
</tbody>
</table>
<p>Tablet, kahve makinesi gibi bazı kıymetler listede adıyla geçmez; bunlar için kıymetin kullanıldığı faaliyet grubundaki satır ya da grubun "diğer" satırı seçilir. Azalan bakiyeler oranı her satırda normal oranın iki katıdır, ancak %50\'yi aşamaz.</p>
<h2>Doğrudan gider yazma sınırı</h2>
<p>VUK md. 313\'e göre işletmede kullanılan ve değeri sınırı aşmayan alet, edevat, mefruşat ve demirbaşlar amortismana tabi tutulmadan doğrudan gider yazılabilir. Sınır 2026 için 12.000 TL\'dir (2025\'te 9.900 TL); her yıl yeniden değerleme oranıyla güncellenir, tarihçesi <a href="/oranlar/defter-tutma-hadleri">defter tutma hadleri</a> sayfasındaki tabloda yer alır. İktisadi ve teknik bakımdan bütünlük gösteren kıymetlerde sınır tek tek değil topluca uygulanır.</p>
<p>Örnek: 2026\'da 11.500 TL\'ye alınan yazıcı doğrudan gider yazılabilir. 100.000 TL\'ye alınan bilgisayar ise sınırı aştığı için 4 yıllık ömürle amortismana tabidir: normal yöntemde her yıl 25.000 TL; azalan bakiyeler yönteminde %50 oranla 2026\'da 50.000 TL, 2027\'de 25.000 TL, 2028\'de 12.500 TL ve son yıl kalan 12.500 TL ayrılır. Yıl yıl tablo için <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> aracı kullanılabilir.</p>
<h2>Liste nasıl güncellenir?</h2>
<p>Vergi Usul Kanunu\'nun 315. maddesine göre amortisman oranları, iktisadi kıymetlerin faydalı ömürleri dikkate alınarak Hazine ve Maliye Bakanlığı tarafından ilan edilir. Liste ilk kez 333 Sıra No.lu Tebliğ (Resmî Gazete 28.04.2004, sayı 25446) ile yayımlanmış; 339, 365, 389, 399, 406, 418, 439, 458, 506 ve 576 Sıra No.lu tebliğlerle değiştirilmiştir. Son değişiklik 576 Sıra No.lu Tebliğ\'dir (Resmî Gazete 07.12.2024, sayı 32745). Bu sayfanın son kontrol tarihine kadar listeyi değiştiren yeni bir tebliğ yayımlanmamıştır.</p>
<h2>Dikkat edilecekler</h2>
<ul>
<li>Listede adı geçmeyen kıymetler için ilgili grubun "diğer" satırları kullanılır; uygun satırın seçimi mükellefin sorumluluğundadır.</li>
<li>Binek otomobillerde gider kısıtlaması ve amortisman sınırı ayrı kurallara bağlıdır (GVK md. 40/1-5); bkz. <a href="/araclar/binek-oto-gider-kisitlamasi-hesaplama">binek oto gider kısıtlaması hesaplama</a>.</li>
<li>Kira süresi belli olan özel maliyetlerde faydalı ömür kira süresidir (VUK md. 327).</li>
<li>Tablo bilgilendirme amaçlıdır; hesap döneminde yürürlükteki tebliğ metni esas alınır.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>Yıl ortasında alınan kıymete tam yıl amortisman ayrılır mı?</h3>
<p>Evet. VUK md. 320\'ye göre amortisman kıymetin aktife girdiği yıldan başlar ve o yıl için tam ayrılır. İstisna binek otomobillerdir: aktife girdiği yıl için kalan ay kadar (ay kesri tam ay sayılır) amortisman ayrılır, ayrılmayan tutar son yılda gider yazılır. 7338 sayılı Kanunla eklenen fıkraya göre dileyen mükellef, binek otomobiller dışındaki yeni kıymetlerde kullanıma hazır olduğu günden başlayarak gün esasıyla da amortisman ayırabilir; bu yöntem seçildikten sonra vazgeçilemez.</p>
<h3>Listedeki süreden daha uzun sürede amortisman ayrılabilir mi?</h3>
<p>Evet. VUK md. 320\'nin dördüncü fıkrası, listedeki faydalı ömürden kısa olmamak, bu sürenin iki katını ve 50 yılı aşmamak şartıyla süreyi mükellefin belirlemesine izin verir; her yıl aynı oran uygulanır. Tercih kıymetin envantere alındığı geçici vergi dönemi sonunda yapılır ve sonradan değiştirilemez. Örneğin 4 yıllık bilgisayar en çok 8 yılda (%12,5) itfa edilebilir.</p>
<h3>Bina amortisman oranı kaçtır?</h3>
<p>İdare binası, dükkân, yazıhane gibi beton ya da kârgir binalarda 50 yıl, %2\'dir (1.1.1). Fabrika, atölye ve garaj gibi binalarda beton ve kârgir yapı için 40 yıl, %2,5\'tir (1.2.1). Yarı kârgir ve ahşap binaların süreleri daha kısadır; tabloda "1." ile başlayan satırlar binaları kapsar. Arsa ve arazi amortismana tabi değildir (VUK md. 314).</p>
<h3>Kiralık işyerine yapılan tadilat hangi oranla amortismana tabi?</h3>
<p>Kiracının kiralanan binaya yaptığı harcamalar özel maliyet bedelidir. Kira süresi belliyse faydalı ömür kira süresidir (VUK md. 327); süre belli değilse listedeki 56. satıra göre 5 yıl, %20 uygulanır.</p>
<h2>İlgili araçlar</h2>
<ul>
<li><a href="/araclar/amortisman-hesaplama">Amortisman hesaplama</a>: listeden tür seçerek normal veya azalan bakiyeler yöntemiyle yıl yıl amortisman tablosu.</li>
<li><a href="/araclar/yeniden-degerleme-hesaplama">Yeniden değerleme hesaplama</a>: amortismana tabi kıymetlerin VUK mük. md. 298/Ç kapsamında yeniden değerlemesi.</li>
<li><a href="/oranlar/tek-duzen-hesap-plani">Tek Düzen Hesap Planı</a>: 257 ve 268 birikmiş amortismanlar hesapları.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 313 (doğrudan gider yazma sınırı), md. 315 ve mük. md. 315, md. 320 (amortisman süresinin başlangıcı, gün esası ve süre seçimi; 7338 sayılı Kanunla değişik), md. 327 (özel maliyet bedelleri)</li>
<li>333 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2004/04/20040428.htm">Resmî Gazete 28.04.2004, sayı 25446</a>) ve ekli liste</li>
<li>439 (<a href="https://www.resmigazete.gov.tr/eskiler/2014/08/20140807.htm">RG 07.08.2014, sayı 29081</a>), 458 (<a href="https://www.resmigazete.gov.tr/eskiler/2015/12/20151225.htm">RG 25.12.2015, sayı 29573</a>), 506 (<a href="https://www.resmigazete.gov.tr/eskiler/2019/03/20190309.htm">RG 09.03.2019, sayı 30709</a>) ve 576 (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241207.htm">RG 07.12.2024, sayı 32745</a>) Sıra No.lu VUK Genel Tebliğleri</li>
</ul>
<p>389, 439, 458, 506 ve 576 Sıra No.lu tebliğlerle değişen satırlar Resmî Gazete metniyle karşılaştırılmıştır. VUK md. 313 ve 320 metni mevzuat.gov.tr\'deki güncel metinden okunmuştur. Son kontrol: 19.12.2026</p>',
    'yasal-faiz-orani' => '<p>Bugün yürürlükteki kanuni (yasal) faiz oranı yıllık %{{yasalfaiz:oran}} ({{yasalfaiz:baslangic}} tarihinden beri), ticari işlerde istenebilecek temerrüt (avans) faizi yıllık %{{yasalfaiz:ticari}}. Oranlar 3095 sayılı Kanun\'a göre TCMB reeskont ve avans oranlarından belirlenir; aşağıda tüm dönemler ve hesap örneği yer alır.</p>
<h2>Güncel yasal faiz oranı</h2>
<p>Sözleşmede faiz oranı kararlaştırılmamış para borçlarında uygulanan kanuni faiz bugün yıllık <strong>%{{yasalfaiz:oran}}</strong>; bir önceki oran yıllık %{{yasalfaiz:onceki-oran}} idi. Ticari iş niteliğindeki borçlarda alacaklı, TCMB avans oranına bağlı ticari temerrüt faizini isteyebilir; bu yarıyıl için oran yıllık <strong>%{{yasalfaiz:ticari}}</strong>. Bir sonraki oranı belirleyecek gün {{yasalfaiz:sonraki-gun}} tarihidir; o günkü TCMB oranı belli olmadan yeni oran tabloya yazılmaz.</p>
<h2>Kanuni faiz oranları tablosu</h2>
<p>Tablo sitedeki kanuni faiz tarihçesinden ve TCMB reeskont tarihçesinden üretilir. TCMB oranı değiştiğinde ya da kanun kuralına göre yeni yarıyıl başladığında kendiliğinden güncellenir.</p>
{{tablo:yasal-faiz}}
<h2>Ticari temerrüt (avans) faizi tablosu</h2>
{{tablo:ticari-faiz}}
<h2>Dayanak: 3095 sayılı Kanun</h2>
<p>3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun\'un 1. maddesi, 7589 sayılı Kanun ile değiştirilmiştir (yürürlük 31.07.2026). Buna göre Türk Borçlar Kanunu ve Türk Ticaret Kanunu\'na göre faiz ödenmesi gereken hallerde oran sözleşmeyle belirlenmemişse faiz, TCMB\'nin önceki yılın 31 Aralık günü uyguladığı reeskont oranının yüzde sekseni üzerinden ödenir. 30 Haziran günkü reeskont oranı 31 Aralık oranından beş puan veya daha çok farklıysa yılın ikinci yarısında 30 Haziran oranının yüzde sekseni uygulanır. Bu değişiklikten önce oran Bakanlar Kurulu ve Cumhurbaşkanı kararlarıyla belirleniyordu.</p>
<p>Kanunun 2. maddesine göre temerrüde düşen borçlu, sözleşmede aksi kararlaştırılmadıkça kanuni faiz oranında temerrüt faizi öder. TCMB\'nin önceki yılın 31 Aralık günü kısa vadeli avanslar için uyguladığı faiz oranı kanuni faizden yüksekse, ticari işlerde temerrüt faizi bu oran üzerinden istenebilir; 30 Haziran avans oranı beş puan veya daha çok farklıysa yılın ikinci yarısında o oran geçerlidir. 3. madde gereği kanuni faiz ve temerrüt faizinde mürekkep (bileşik) faiz yürütülmez. Güncel TCMB oranları için <a href="/oranlar/reeskont-ve-avans-faiz-orani">reeskont ve avans faiz oranı</a> sayfasına bakabilirsiniz.</p>
<h2>Nasıl uygulanır?</h2>
<ol>
<li>Borcun adi mi ticari mi olduğunu belirleyin: ticari işte alacaklı avans faizini, adi işte kanuni faizi isteyebilir.</li>
<li>Faiz başlangıç gününü (temerrüt tarihi; kesin vadeli borçlarda vade günü, diğerlerinde ihtarın ulaştığı gün) ve bitiş gününü belirleyin.</li>
<li>Süreyi oranın değiştiği tarihlere göre dönemlere bölün; her dönemin faizini o dönemin oranıyla basit faiz olarak hesaplayın: <code>Faiz = Anapara × Oran × Gün / 36.500</code>.</li>
<li>Dönemlerin faizlerini toplayın; işlemiş faiz anaparaya eklenip yeniden faize konu edilmez.</li>
</ol>
<h3>2026 ikinci yarı ticari alacak örneği</h3>
<p>Bu örnek, 2026\'nın ikinci yarısında yürürlükte olan oranlarla hazırlanmış sabit bir örnektir. 50.000 TL\'lik alacakta temerrüt tarihi 01.09.2026, ödeme tarihi 30.11.2026 olsun (başlangıç günü hariç, bitiş günü dahil 90 gün; 365 gün esası):</p>
<table>
<thead><tr><th>Faiz türü</th><th>Hesap</th><th>Faiz</th></tr></thead>
<tbody>
<tr><td>Kanuni faiz (%31)</td><td>50.000 × 31 × 90 / 36.500</td><td>3.821,92 TL</td></tr>
<tr><td>Ticari temerrüt faizi (%39,75)</td><td>50.000 × 39,75 × 90 / 36.500</td><td>4.900,68 TL</td></tr>
</tbody>
</table>
<p>Aynı borç adi bir borçsa alacaklı 3.821,92 TL kanuni faiz, ticari bir borçsa 4.900,68 TL temerrüt faizi isteyebilir. Süre oran değişikliği içeriyorsa (ör. 2026\'da 31.07.2026\'dan önceki günler için %24) dönemler ayrı hesaplanır.</p>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/yasal-faiz-hesaplama">Yasal faiz ve ticari temerrüt faizi hesaplama</a>: değişen oranlarla dönem dönem kanuni faiz, avans faizi ve TTK 1530 geç ödeme faizini hesaplar.</li>
<li><a href="/araclar/reeskont-hesaplama">Reeskont hesaplama</a>: senetlerin değerlemesinde TCMB iskonto oranını kullanır.</li>
<li><a href="/araclar/gecikme-zammi-hesaplama">Gecikme zammı hesaplama</a>: vergi ve SGK borçlarında kanuni faiz değil gecikme zammı uygulanır.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>Yasal faiz oranı şu an yüzde kaç?</h3>
<p>Kanuni faiz {{yasalfaiz:baslangic}} tarihinden beri yıllık %{{yasalfaiz:oran}}. Ticari işlerde temerrüt faizi bu yarıyıl için yıllık %{{yasalfaiz:ticari}}.</p>
<h3>2027 yasal faiz oranı ne zaman belli olur?</h3>
<p>2027\'nin ilk yarısı için oran, TCMB\'nin 31.12.2026 günü uyguladığı reeskont oranının yüzde sekseni olacaktır; bu nedenle 31 Aralık 2026 geçmeden kesin oran yoktur. 30 Haziran 2027 oranı beş puan veya daha çok farklıysa ikinci yarı için oran yeniden belirlenir.</p>
<h3>Yasal faiz ile ticari faiz arasındaki fark nedir?</h3>
<p>Kanuni faiz her türlü para borcunda, sözleşmede oran yoksa uygulanır. Ticari temerrüt faizi yalnız ticari işlerde istenebilir ve TCMB avans oranına bağlıdır; avans oranı kanuni faizden düşükse kanuni faiz uygulanır.</p>
<h3>Vergi borçlarına yasal faiz uygulanır mı?</h3>
<p>Hayır. Vadesinde ödenmeyen vergi ve SGK prim borçlarına 6183 sayılı Kanun\'a göre gecikme zammı uygulanır; oran için <a href="/oranlar/gecikme-zammi-ve-tecil-faizi-orani">gecikme zammı ve tecil faizi</a> sayfasına bakabilirsiniz.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3095&amp;MevzuatTur=1&amp;MevzuatTertip=5">3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun</a> (md. 1, 2 ve 3; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7589&amp;MevzuatTur=1&amp;MevzuatTertip=5">7589 sayılı Kanun</a> ile değişik md. 1, <a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731.htm">RG 31.07.2026</a>)</li>
<li><a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Temel+Faaliyetler/Para+Politikasi/Reeskont+ve+Avans+Faiz+Oranlari">TCMB, Reeskont ve Avans Faiz Oranları</a></li>
<li>Cumhurbaşkanı Kararı 8485 (01.06.2024\'ten itibaren yıllık %24)</li>
</ul>
<p>Oranlar TCMB tablosu ve mevzuat.gov.tr\'deki kanun metniyle karşılaştırılmıştır. Bilgilendirme amaçlıdır; uyuşmazlıkta faiz türü ve başlangıç tarihi mahkeme ya da icra dairesince belirlenir. Son kontrol: 02.12.2026</p>',
    'tek-duzen-hesap-plani' => '<p>Tek Düzen Hesap Planı, Muhasebe Sistemi Uygulama Genel Tebliği (Sıra No 1) ile belirlenen 8 sınıf, 58 grup ve 285 büyük defter hesabından oluşur; örneğin 100 Kasa, 191 İndirilecek KDV, 770 Genel Yönetim Giderleri. Tablonun tamamı aşağıdadır.</p>
<h2>Hesap planı tablosu</h2>
<p>Kod ya da hesap adıyla arayabilirsiniz (ör. "191", "kasa"). Bir grup kodu yazıldığında (ör. "19") o grubun bütün hesapları listelenir. Dayanak sütunu hesabı açan ya da değiştiren MSUGT Sıra No\'sunu gösterir.</p>
{{tablo:hesap-plani}}
<h2>Planın yapısı</h2>
<ul>
<li><strong>Sınıf (1 basamak):</strong> 1 Dönen Varlıklar, 2 Duran Varlıklar, 3 Kısa Vadeli Yabancı Kaynaklar, 4 Uzun Vadeli Yabancı Kaynaklar, 5 Öz Kaynaklar, 6 Gelir Tablosu Hesapları, 7 Maliyet Hesapları, 9 Nazım Hesaplar.</li>
<li><strong>Grup (2 basamak):</strong> ör. 10 Hazır Değerler, 12 Ticari Alacaklar.</li>
<li><strong>Büyük defter hesabı (3 basamak):</strong> ör. 100 Kasa, 120 Alıcılar. Alt hesaplar (ör. 100.01) işletmeye bırakılmıştır ve tabloda yer almaz.</li>
</ul>
<p>Adı verilmemiş kodlar listelenmez: 8. sınıf ve 0 sınıfı ile 14, 16, 20, 21, 31, 41, 45, 46, 51, 53, 55 ve 56 grupları planda boştur. 9. sınıf nazım hesaplar için grup ve hesap adı verilmemiştir. 170–177 ve 350–357 kodları yıllara yaygın inşaat işlerinde her proje için ayrı açılan aynı adlı hesaplardır; tabloda tek satırda gösterilir. 7. sınıfta işletme 7/A (70–78 grupları) ya da 7/B (79 grubu) seçeneklerinden birini kullanır.</p>
<h2>Hesap planını değiştiren tebliğler</h2>
<table>
<thead><tr><th>Tebliğ</th><th>Resmî Gazete</th><th>Değişiklik</th></tr></thead>
<tbody>
<tr><td>MSUGT Sıra No 1</td><td>26.12.1992, sayı 21447 (mük.); yürürlük 01.01.1994</td><td>Hesap planı ve hesap çerçevesi</td></tr>
<tr><td>MSUGT Sıra No 2</td><td>16.12.1993, sayı 21790</td><td>Yeni hesaplar (ör. 127, 190, 195, 295, 393, 645–647, 655, 656) ve kod düzeltmeleri</td></tr>
<tr><td>MSUGT Sıra No 4</td><td>18.03.1995, sayı 22231</td><td>524 hesabına atıf</td></tr>
<tr><td>MSUGT Sıra No 11</td><td>31.07.2003, sayı 25185</td><td>Finansal kiralama hesapları (124, 224, 301, 302, 401, 402)</td></tr>
<tr><td>MSUGT Sıra No 12</td><td>05.05.2004, sayı 25453</td><td>Enflasyon düzeltmesi hesapları (178, 358, 502, 503, 648, 658, 697, 698)</td></tr>
</tbody>
</table>
<p>555 Sıra No.lu VUK Genel Tebliği (Resmî Gazete 30.12.2023, sayı 32415, 2. mük.) 2023 sonu enflasyon düzeltmesinde bu hesaplara atıf yapar, yeni hesap açmaz.</p>
<h2>Dikkat edilecekler</h2>
<ul>
<li>Hesap planı, bilanço esasına göre defter tutanlar için zorunludur; KGK\'nın BOBİ FRS ya da TFRS standartlarını uygulayan işletmeler de yasal defterlerinde bu planı kullanır. BOBİ FRS ve TFRS\'ye özgü raporlama sınıflandırmaları bu tabloda yoktur.</li>
<li>"Teyit bekliyor" notlu satırlarda (524 ve 350–357) adın ya da kod aralığının resmî metindeki karşılığı ayrıca doğrulanmaktadır.</li>
<li>Bazı hesapların adı kaynaklarda farklı yazılır (ör. 69 grubu "Dönem Net Kârı (Zararı)" ve "Dönem Net Kârı ve Zararı" olarak geçer; 66 grubu "Finansman Giderleri"); tabloda değişiklik tebliğindeki son ad esas alınmıştır.</li>
</ul>
<h2>İlgili araçlar</h2>
<ul>
<li><a href="/oranlar/amortisman-oranlari-faydali-omur">Amortisman oranları</a> ve <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a>: 257 ve 268 birikmiş amortisman hesaplarının tutarı.</li>
<li><a href="/araclar/kidem-tazminati-karsiligi-hesaplama">Kıdem tazminatı karşılığı hesaplama</a>: 372 ve 472 hesapları.</li>
<li><a href="/araclar/reeskont-hesaplama">Reeskont hesaplama</a>: 122, 322, 647 ve 657 hesapları.</li>
<li><a href="/araclar/doviz-degerleme-hesaplama">Döviz değerleme hesaplama</a>: 646 kambiyo kârları ve 656 kambiyo zararları.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 175 ve mük. md. 257</li>
<li>Muhasebe Sistemi Uygulama Genel Tebliği Sıra No 1, 2, 4, 11 ve 12</li>
<li>Gelir İdaresi Başkanlığı mevzuat sistemi, MSUGT metinleri</li>
</ul>
<p>Liste Resmî Gazete\'deki 1992 tebliği metni ve değişiklik tebliğlerinden çıkarılmıştır. Son kontrol: 02.12.2026</p>',
    'reeskont-ve-avans-faiz-orani' => '<p>TCMB reeskont (iskonto) oranı bugün yıllık %{{reeskont:oran}}, avans faiz oranı yıllık %{{reeskont:avans}} ({{reeskont:baslangic}} tarihinden beri). Senet reeskontu, kanuni faiz ve ticari temerrüt faizi bu oranlara bağlıdır; aşağıda 2019\'dan bu yana tüm değişiklikler yer alır.</p>
<h2>Güncel reeskont ve avans faiz oranı</h2>
<p>Türkiye Cumhuriyet Merkez Bankası\'nın reeskont işlemlerinde uyguladığı iskonto oranı yıllık <strong>%{{reeskont:oran}}</strong>, avans işlemlerinde uyguladığı faiz oranı yıllık <strong>%{{reeskont:avans}}</strong>; oranlar {{reeskont:baslangic}} tarihinden beri geçerlidir. Bir önceki dönemde ({{reeskont:onceki-baslangic}} tarihinden itibaren) reeskont oranı %{{reeskont:onceki-oran}}, avans oranı %{{reeskont:onceki-avans}} idi.</p>
<h2>Reeskont ve avans faiz oranları tarihçesi</h2>
<p>Tablo, hesaplama araçlarının kullandığı güncel orandan üretilir. TCMB yeni oran ilan ettiğinde tabloya yeni satır eklenir ve bu sayfadaki güncel oran cümleleri de kendiliğinden değişir.</p>
{{tablo:reeskont-tarihce}}
<h2>Dayanak ve kullanıldığı yerler</h2>
<p>Reeskont ve avans faiz oranlarını TCMB belirler ve "Reeskont ve Avans Faiz Oranları" sayfasında yürürlük tarihiyle ilan eder. Reeskont oranı vadesine en çok 3 ay kalan senetler karşılığında uygulanan iskonto oranıdır. Oranlar şu hesaplarda kullanılır:</p>
<ul>
<li><strong>Senet reeskontu (VUK md. 281 ve 285):</strong> Faiz oranı yazılı olmayan senetler değerleme gününün kıymetine indirilirken TCMB\'nin resmî iskonto haddi, yani reeskont oranı kullanılır.</li>
<li><strong>Kanuni faiz (3095 md. 1):</strong> 7589 sayılı Kanun\'dan sonra kanuni faiz, önceki yılın 31 Aralık reeskont oranının yüzde sekseninedir (bkz. <a href="/oranlar/yasal-faiz-orani">yasal faiz oranı</a>).</li>
<li><strong>Ticari temerrüt faizi (3095 md. 2):</strong> Ticari işlerde temerrüt faizi önceki yılın 31 Aralık avans oranı üzerinden istenebilir.</li>
</ul>
<h2>Nasıl uygulanır?</h2>
<p>Değerleme ya da faiz başlangıç gününde yürürlükte olan oran kullanılır. TCMB oranı bir yıl içinde birkaç kez değiştirebilir; bu nedenle tarihçede değerleme gününden önceki son satırın oranı esas alınır. Reeskontta dış iskonto formülü <code>Reeskont = Nominal × Oran × Gün / 36.000</code>, iç iskonto formülü <code>Nominal × Oran × Gün / (36.000 + Oran × Gün)</code> şeklindedir.</p>
<h3>30.06.2026 geçici dönem değerlemesi örneği</h3>
<p>Bu örnek, 30.06.2026\'da yürürlükte olan %38,75 reeskont oranıyla hazırlanmış sabit bir örnektir. İşletmenin 30.09.2026 vadeli, 100.000 TL nominal değerli, faiz oranı yazılı olmayan bir alacak senedi olsun. Değerleme günü ile vade arasında 92 gün vardır:</p>
<ul>
<li>Dış iskontoyla reeskont: 100.000 × 38,75 × 92 / 36.000 = <strong>9.902,78 TL</strong></li>
<li>Senedin değerlenmiş tutarı: 100.000 − 9.902,78 = 90.097,22 TL</li>
</ul>
<p>Değerleme günü farklıysa önce tarihçeden o gün yürürlükte olan oran bulunur; ör. 17.09.2025–19.12.2025 arasındaki bir değerlemede oran %41,25\'tir.</p>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/reeskont-hesaplama">Reeskont hesaplama</a>: alacak ve borç senetlerini değerleme gününe göre iç veya dış iskontoyla reeskont eder, oranı tarihçeden seçer.</li>
<li><a href="/araclar/yasal-faiz-hesaplama">Yasal faiz hesaplama</a>: kanuni ve ticari temerrüt faizini bu tarihçeden türetilen oranlarla hesaplar.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>TCMB reeskont oranı şu an kaç?</h3>
<p>{{reeskont:baslangic}} tarihinden beri reeskont (iskonto) oranı yıllık %{{reeskont:oran}}, avans faiz oranı yıllık %{{reeskont:avans}}.</p>
<h3>Reeskont oranı ile politika faizi aynı mı?</h3>
<p>Hayır. Politika faizi TCMB\'nin bir hafta vadeli repo ihale faiz oranıdır ve Para Politikası Kurulu kararıyla açıklanır. Reeskont ve avans oranları ayrı ilan edilir; değişiklikleri çoğu zaman politika faizinden sonra ve farklı tarihlerde yürürlüğe girer.</p>
<h3>Yıl sonu reeskontunda hangi oran kullanılır?</h3>
<p>Değerleme gününde (31 Aralık) yürürlükte olan oran kullanılır. Senette faiz oranı yazılıysa o oran esas alınır; yazılı değilse TCMB reeskont oranı uygulanır.</p>
<h3>Avans faiz oranı nerede kullanılır?</h3>
<p>Uygulamada en çok ticari temerrüt faizinde kullanılır: 3095 sayılı Kanun\'un 2. maddesine göre ticari işlerde, avans oranı kanuni faizden yüksekse temerrüt faizi bu oran üzerinden istenebilir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Temel+Faaliyetler/Para+Politikasi/Reeskont+ve+Avans+Faiz+Oranlari">TCMB, Reeskont ve Avans Faiz Oranları</a> (1990\'dan bu yana yürürlük tarihli tablo)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 281 ve md. 285</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3095&amp;MevzuatTur=1&amp;MevzuatTertip=5">3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun</a>, md. 1 ve md. 2</li>
</ul>
<p>Tarihçe TCMB tablosuyla satır satır karşılaştırılmıştır. Son kontrol: 02.12.2026</p>',
    'tufe-endeksi-tablosu' => '<p>Tüketici fiyat endeksi (TÜFE, 2025=100) tablodaki son veriye göre {{tufe:son-ay}} itibarıyla {{tufe:son-deger}} düzeyindedir; aylık değişim {{tufe:aylik}}, yıllık değişim {{tufe:yillik}}. Aşağıdaki tablo 2003\'ten bu yana her ayın endeks düzeyini gösterir.</p>
<h2>Aylık TÜFE endeks tablosu</h2>
<p>Tablo, TÜİK\'in açıkladığı TÜFE verilerinden üretilir; <a href="/araclar/enflasyon-hesaplama">enflasyon hesaplama</a> aracı da aynı veriyi kullanır. TÜİK bir ayın verisini izleyen ayın 3\'ünde (hafta sonuysa ilk iş günü) yayımlar; {{tufe:sonraki-ay}} verisinin açıklanması beklenen tarih: {{tufe:sonraki-tarih}}.</p>
{{tablo:tufe}}
<h2>Baz yılı: 2025=100</h2>
<p>TÜİK, Ocak 2026 verisiyle TÜFE\'nin baz yılını 2003=100\'den 2025=100\'e taşıdı ve seriyi Ocak 2005\'e kadar geriye bağladı; 2025 yılının ortalaması 100\'dür. Bu yüzden tablodaki değerler eski 2003=100 bazlı değerlerle doğrudan karşılaştırılamaz: iki ay arasındaki değişim her zaman aynı serinin iki değerinden hesaplanmalıdır. 2003 ve 2004 satırları resmî seride yoktur; 2003=100 serisinden zincirleme yöntemle türetilmiştir ve tabloda işaretlidir.</p>
<p>Üretici fiyatlarında (Yİ-ÜFE) baz yılı değişmedi; o seri için <a href="/oranlar/yi-ufe-endeksi">Yİ-ÜFE endeksi</a> sayfasına bakabilirsiniz.</p>
<h2>Endeksten değişim oranı nasıl hesaplanır?</h2>
<p>İki ay arasındaki değişim = (sonraki ayın endeksi ÷ önceki ayın endeksi − 1) × 100.</p>
<table>
<thead><tr><th>Hesap</th><th>İşlem</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Ekim 2026 yıllık enflasyon</td><td>140,77 ÷ 108,477581 − 1</td><td>%29,77</td></tr>
<tr><td>Ocak–Haziran 2026 altı aylık değişim</td><td>129,99 ÷ 110,386963 − 1</td><td>%17,76</td></tr>
<tr><td>Aralık 2024\'teki 10.000 TL\'nin Ekim 2026 karşılığı</td><td>10.000 × 140,77 ÷ 84,334173</td><td>16.691,94 TL</td></tr>
</tbody>
</table>
<p>Altı aylık değişim memur ve emekli aylık artışlarında kullanılan enflasyon farkının girdisidir. Kira artışında ise endeks düzeyi değil, TÜİK\'in açıkladığı 12 aylık ortalama değişim kullanılır (bkz. <a href="/oranlar/kira-artis-orani">kira artış oranı</a>).</p>
<h2>Dikkat edilecekler</h2>
<ul>
<li>Tablodaki sayılar endeks düzeyidir; haberlerde verilen aylık ve yıllık enflasyon bu düzeylerden hesaplanan değişim oranlarıdır.</li>
<li>2005 öncesi tutarlarda 1.000.000 TL = 1 YTL dönüşümü (altı sıfır) ayrıca hesaba katılmalıdır.</li>
<li>Henüz yayımlanmamış ay için tahmini değer kullanılmaz. TÜFE geçmişe dönük revize edilmeyen bir endekstir.</li>
<li>Sözleşme ve yargı hesaplarında TÜİK bülteni esas alınır; tablo bilgilendirme amaçlıdır.</li>
</ul>
<h2>İlgili araçlar</h2>
<ul>
<li><a href="/araclar/enflasyon-hesaplama">Enflasyon hesaplama</a>: iki tarih arasında paranın bugünkü değeri.</li>
<li><a href="/araclar/kira-artis-orani-hesaplama">Kira artış oranı hesaplama</a>: yenileme ayına göre yasal artış sınırı.</li>
<li><a href="/araclar/memur-maas-zammi-hesaplama">Memur maaş zammı hesaplama</a> ve <a href="/araclar/emekli-zammi-hesaplama">emekli zammı hesaplama</a>: altı aylık enflasyon farkı.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li>Türkiye İstatistik Kurumu, Tüketici Fiyat Endeksi aylık bültenleri (2025=100)</li>
<li>TCMB Elektronik Veri Dağıtım Sistemi (EVDS), seri TP.TUKFIY2025.GENEL</li>
</ul>
<p>Tablodan hesaplanan Ekim 2026 aylık (%2,58) ve yıllık (%29,77) değişimler TÜİK bülteniyle karşılaştırılmıştır (son kontrol: 02.12.2026); sonraki aylar resmî kaynaktan eklenir. Tablodaki son veri ayı: {{tufe:son-ay}}.</p>',
    'kredi-karti-azami-faiz-oranlari' => '<p>{{kredikarti:baslangic}} tarihinden itibaren TCMB azami kredi kartı faiz oranları aylık: dönem borcu {{kredikarti:sinir-1}} TL altındaki kartlarda akdi %{{kredikarti:akdi-1}}, gecikme %{{kredikarti:gecikme-1}}; {{kredikarti:sinir-2}} TL üzerinde akdi %{{kredikarti:akdi-3}}, gecikme %{{kredikarti:gecikme-3}}. Üç dilimin tamamı, önceki dönemler ve hesap örneği aşağıdadır.</p>
<h2>Güncel azami faiz oranları</h2>
<p>Bankalar kredi kartı borçlarında TCMB\'nin ilan ettiği azami oranların üzerinde faiz uygulayamaz. Oran ekstredeki dönem borcuna göre üç dilimde belirlenir: {{kredikarti:sinir-1}} TL altı, {{kredikarti:sinir-1}}–{{kredikarti:sinir-2}} TL arası ve {{kredikarti:sinir-2}} TL üzeri. Kurumsal kartlarda borç tutarına bakılmaksızın en üst dilim uygulanır.</p>
{{tablo:kredikarti}}
<h2>Azami faiz oranları tarihçesi</h2>
<p>TCMB oranları her ay ilan eder (genellikle ayın son haftasında, izleyen ayın ilk gününden geçerli). Aşağıdaki tabloda yalnız oranların değiştiği aylar ayrı satırdır; oran değişmeyen aylar önceki satırın süresi içindedir.</p>
{{tablo:kredikarti-tarihce}}
<h2>Dayanak</h2>
<p>5464 sayılı Banka Kartları ve Kredi Kartları Kanunu\'nun 26. maddesi, kredi kartı işlemlerinde uygulanacak azami akdi ve gecikme faiz oranlarının TCMB tarafından belirlenmesini öngörür ve kart borçlarında bileşik faizi yasaklar. TCMB, Kredi Kartı İşlemlerinde Uygulanacak Azami Faiz Oranlarına İlişkin Tebliğ (Sayı: 2020/16) çerçevesinde oranları aylık olarak ilan eder. TCMB tablosunda ayrıca nakit çekim ve kredili mevduat hesabı ile yabancı para kartlar için ayrı oranlar yer alır; bu sayfadaki tablolar Türk lirası alışveriş borcuna ilişkindir. Asgari ödeme oranları ise BDDK kararıyla kart limitine göre belirlenir.</p>
<h2>Nasıl uygulanır?</h2>
<ul>
<li><strong>Akdi faiz:</strong> Dönem borcunun ödenmeyen kısmına, hesap kesim tarihinden son ödeme tarihine kadar; son ödeme tarihinden sonra ise asgari ödeme tutarını aşan ödenmeyen kısma işler.</li>
<li><strong>Gecikme faizi:</strong> Asgari ödeme tutarının ödenmeyen kısmına, son ödeme tarihinden sonraki hesap kesim tarihine kadar işler.</li>
<li>Oran, ekstrenin hesap kesim tarihinde yürürlükte olan TCMB oranıdır; faiz tutarı üzerinden KKDF ve BSMV ayrıca alınır.</li>
</ul>
<h3>Aralık 2026 ekstresi örneği</h3>
<p>Bu örnek, 01.12.2026\'dan itibaren geçerli oranlarla hazırlanmış sabit bir örnektir: hesap kesim tarihi 05.12.2026, dönem borcu 20.000 TL (birinci dilim: akdi %3,08, gecikme %3,38), kart limiti 40.000 TL (asgari ödeme %20), son ödeme tarihine kadar ödenen 1.000 TL; kesim ile son ödeme arası 10 gün, son ödeme ile sonraki kesim arası 20 gün.</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Asgari ödeme</td><td>20.000 × %20</td><td>4.000,00 TL</td></tr>
<tr><td>Akdi faiz (kesim → son ödeme)</td><td>19.000 × %3,08 × 10 ÷ 30</td><td>195,07 TL</td></tr>
<tr><td>Akdi faiz (son ödeme → sonraki kesim)</td><td>16.000 × %3,08 × 20 ÷ 30</td><td>328,53 TL</td></tr>
<tr><td>Gecikme faizi</td><td>3.000 × %3,38 × 20 ÷ 30</td><td>67,60 TL</td></tr>
<tr><td>KKDF ve BSMV (%15 + %15)</td><td>591,20 × %30</td><td>177,36 TL</td></tr>
<tr><td><strong>Toplam faiz maliyeti</strong></td><td>591,20 + 177,36</td><td><strong>768,56 TL</strong></td></tr>
</tbody>
</table>
<p>Asgari ödemenin tamamı ödenseydi gecikme faizi çıkmazdı; dönem borcunun tamamı ödenseydi hiç faiz işlemezdi.</p>
<h2>Hesaplama aracı</h2>
<p><a href="/araclar/kredi-karti-gecikme-faizi-hesaplama">Kredi kartı gecikme faizi hesaplama</a> aracı, ekstre bilgileriyle asgari ödemeyi, akdi ve gecikme faizini, KKDF ve BSMV\'yi hesap kesim tarihindeki TCMB oranıyla hesaplar; bankanızın daha düşük oranını da girebilirsiniz. Taksitli krediler için <a href="/araclar/kredi-hesaplama">kredi hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Sık sorulan sorular</h2>
<h3>Kredi kartı gecikme faizi şu an yüzde kaç?</h3>
<p>{{kredikarti:baslangic}} tarihinden itibaren azami aylık gecikme faizi dönem borcu {{kredikarti:sinir-1}} TL altında %{{kredikarti:gecikme-1}}, {{kredikarti:sinir-1}}–{{kredikarti:sinir-2}} TL arasında %{{kredikarti:gecikme-2}}, {{kredikarti:sinir-2}} TL üzerinde %{{kredikarti:gecikme-3}}.</p>
<h3>Bankam TCMB oranından düşük faiz uygulayabilir mi?</h3>
<p>Evet. TCMB oranları azami sınırdır; bankalar daha düşük oran uygulayabilir. Uygulanan oran ekstrede yazar.</p>
<h3>Yeni oranlar hangi ekstreye uygulanır?</h3>
<p>Hesap kesim tarihi yeni oranların yürürlük gününde veya sonrasında olan ekstrelere uygulanır. Kesim tarihi önceki aydaysa o ayın oranları geçerlidir.</p>
<h3>Faiz tutarına vergi eklenir mi?</h3>
<p>Evet. Kredi kartı faizleri üzerinden Kaynak Kullanımını Destekleme Fonu (KKDF) ve Banka ve Sigorta Muameleleri Vergisi (BSMV) alınır; örnekte ikisi için toplam %30 kullanılmıştır.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Istatistikler/Bankacilik+Verileri/Kredi_Karti_Islemlerinde_Uygulanacak_Azami_Faiz_Oranlari">TCMB, Kredi Kartı İşlemlerinde Uygulanacak Azami Faiz Oranları</a> (aylık tablo)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5464&amp;MevzuatTur=1&amp;MevzuatTertip=5">5464 sayılı Banka Kartları ve Kredi Kartları Kanunu</a>, md. 26</li>
<li>TCMB Kredi Kartı İşlemlerinde Uygulanacak Azami Faiz Oranlarına İlişkin Tebliğ (Sayı: 2020/16)</li>
</ul>
<p>Oranlar TCMB tablosuyla karşılaştırılmıştır (Ocak–Aralık 2026 ilanları). Son kontrol: 02.12.2026</p>',
    'defter-tutma-hadleri' => '<p>2026 yılında bilanço esasına göre defter tutma hadleri yıllık alışlarda 2.500.000 TL, satışlarda 3.500.000 TL, hizmet işlerinde gayrisafi iş hasılatında 1.200.000 TL\'dir (VUK md. 177; 588 Sıra No.lu VUK Genel Tebliği). 2027 hadleri henüz yayımlanmamıştır.</p>
<h2>Defter tutma hadleri tablosu</h2>
<p>Tablo, <a href="/araclar/defter-tutma-usulu-tespiti">defter tutma usulü tespiti</a> aracının kullandığı güncel hadlerden üretilir. Yeni yılın hadleri VUK genel tebliği Resmî Gazete\'de yayımlandığında tabloya eklenir.</p>
{{tablo:defter-hadleri}}
<h2>Hadler nasıl uygulanır?</h2>
<ul>
<li><strong>Alım satım ve imalat (177/1):</strong> yıllık alışlar ya da yıllık satışlar haddi aşarsa iş hacmi haddi aşmış olur; ikisinden birinin aşması yeterlidir.</li>
<li><strong>Hizmet işleri (177/2):</strong> yıllık gayrisafi iş hasılatına bakılır.</li>
<li><strong>Karma faaliyet (177/3):</strong> gayrisafi iş hasılatının 5 katı ile yıllık satışların toplamı karşılaştırılır.</li>
<li><strong>Eşitlik:</strong> kanun "aşanlar" dediği için hadde eşit iş hacmi haddi aşmış sayılmaz.</li>
</ul>
<p>Hadler iş hacmine göre sınıf tespitine yarar. İşletme hesabındaki tüccar, bir yılda hadleri %20\'den fazla aşarsa ya da arka arkaya iki yıl aşarsa izleyen yılın başından bilanço esasına geçer (VUK md. 180). Bilanço esasındaki tüccar, bir yılda hadlerin %20\'sinden fazla altında kalırsa ya da arka arkaya üç yıl altında kalırsa izleyen yıldan işletme hesabına geçebilir (VUK md. 179). Ayrıntı ve örnekler: <a href="/rehber/bilanco-esasina-gecis-2027">2027\'de bilanço esasına geçiş</a>. Ticaret şirketleri (md. 177/4) ile kooperatifler dahil kurumlar vergisine tabi diğer tüzel kişiler (md. 177/5) iş hacminden bağımsız olarak birinci sınıf tüccardır.</p>
<h2>Örnekler (2026 hadleri)</h2>
<table>
<thead><tr><th>Durum</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Alış 2.400.000 TL, satış 3.600.000 TL</td><td>Satış 3.500.000 TL\'yi aşıyor</td><td>Had aşıldı</td></tr>
<tr><td>Hizmet, iş hasılatı 1.200.000 TL</td><td>Hadde eşit</td><td>Had aşılmadı</td></tr>
<tr><td>Karma: iş hasılatı 300.000 TL, satış 1.200.000 TL</td><td>300.000 × 5 + 1.200.000 = 2.700.000 TL</td><td>2.500.000 TL aşıldı</td></tr>
</tbody>
</table>
<h3>Haddi aşan işletme 2027\'de bilanço esasına geçer mi?</h3>
<p>Had aşımı tek başına geçiş sebebi değildir; VUK md. 180\'deki iki durumdan biri gerekir. <a href="/araclar/defter-tutma-usulu-tespiti">Defter tutma usulü tespiti</a> aracının iki örnek için sonucu:</p>
<table>
<thead><tr><th>İşletme hesabındaki tüccar</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>2026 satışı 4.300.000 TL</td><td>4.300.000 / 3.500.000 = 1,229; haddi %20\'den fazla aştı</td><td>1.1.2027\'de bilanço esası</td></tr>
<tr><td>2026 satışı 3.800.000 TL, 2025 satışı 3.000.000 TL</td><td>2026\'da 3.500.000, 2025\'te 2.800.000 TL\'lik had iki yıl üst üste aşıldı (%8,6 ve %7,1)</td><td>1.1.2027\'de bilanço esası</td></tr>
<tr><td>2026 satışı 3.800.000 TL, 2025 satışı 2.700.000 TL</td><td>Yalnız 2026\'da, %20\'nin altında aşım</td><td>İşletme hesabı devam eder</td></tr>
</tbody>
</table>
<h2>Aynı tebliğle belirlenen diğer tutarlar</h2>
<table>
<thead><tr><th>VUK maddesi</th><th>Konu</th><th>2025</th><th>2026</th></tr></thead>
<tbody>
<tr><td>232</td><td>Fatura kullanma mecburiyeti</td><td>9.900 TL</td><td>12.000 TL</td></tr>
<tr><td>313</td><td>Doğrudan gider yazılabilecek demirbaş</td><td>9.900 TL</td><td>12.000 TL</td></tr>
<tr><td>323</td><td>Şüpheli alacak tutarı</td><td>20.000 TL</td><td>25.000 TL</td></tr>
<tr><td>153/A</td><td>Teminat alt / üst sınırı</td><td>990.000 / 14.000.000 TL</td><td>1.200.000 / 17.000.000 TL</td></tr>
<tr><td>mük. 115</td><td>Tahakkuktan vazgeçme</td><td>280 TL</td><td>350 TL</td></tr>
</tbody>
</table>
<p>Fatura sınırının yıllara göre tablosu <a href="/oranlar/fatura-duzenleme-siniri">fatura düzenleme sınırı</a> sayfasındadır. 2027 tutarları 2026 yeniden değerleme oranına (%27,83) göre belirlenir ve tebliğle ilan edilir; bkz. <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a>.</p>
<h2>Sık sorulan sorular</h2>
<h3>2023 yılında defter tutma hadleri neydi?</h3>
<p>2023 için alışlarda 890.000 TL, satışlarda 1.270.000 TL, hizmet işlerinde 440.000 TL\'dir (544 Sıra No.lu VUK Genel Tebliği, <a href="https://www.resmigazete.gov.tr/eskiler/2022/12/20221230M2.htm">Resmî Gazete 30.12.2022, sayı 32059, 2. mük.</a>). 2022\'den bugüne her yılın hadleri yukarıdaki tabloda; 2022 öncesindeki yıllar bu sayfada yer almaz.</p>
<h3>e-Defter için ayrı bir had var mı?</h3>
<p>Bilanço esasına göre defter tutanlar 2025\'ten itibaren e-Defter tutar; hadleri aşıp sınıf değiştirerek geçen tüccar için zorunluluk geçiş tarihinde başlar (Elektronik Defter Genel Tebliği Sıra No: 1, 3.2.1/3 ve 3.2.6/3; Sıra No: 5 ile eklendi). Bu yüzden 2027\'de bilanço esasına geçen tüccarın e-Defter başlangıcı da 1.1.2027\'dir. Ayrıntı: <a href="/rehber/bilanco-esasina-gecis-2027">2027\'de bilanço esasına geçiş</a>.</p>
<h3>Hadde eşit iş hacmi bilanço esasını gerektirir mi?</h3>
<p>Hayır. Kanun hadleri "aşanlar" der; satışı tam 3.500.000 TL olan tüccar 2026 için haddi aşmış sayılmaz.</p>
<h2>İlgili araçlar</h2>
<ul>
<li><a href="/araclar/defter-tutma-usulu-tespiti">Defter tutma usulü tespiti</a>: üç yıllık iş hacmiyle sınıf geçişini kontrol eder.</li>
<li><a href="/araclar/esnaf-muafiyeti-kontrol">Esnaf muafiyeti kontrolü</a>: basit usul ve esnaf muaflığı sınırları (GVK md. 47–48, ayrı hadler).</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 176–181, mük. md. 298 ve mük. md. 414</li>
<li>588 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, sayı 33124</a>, 5. mük.)</li>
<li>577 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241230.htm">Resmî Gazete 30.12.2024, sayı 32768</a>, 2. mük.)</li>
<li>534, 544 ve 556 Sıra No.lu VUK Genel Tebliğleri (2022–2024 hadleri)</li>
</ul>
<p>2025 ve 2026 tutarları Resmî Gazete ekinden okunmuştur. Son kontrol: 15.12.2026</p>',
    'tcmb-doviz-kurlari' => '<p>TCMB\'nin bugün ilan ettiği gösterge niteliğindeki döviz kurları: ABD doları, euro, sterlin ve diğer para birimleri için döviz alış, döviz satış, efektif alış ve efektif satış kurları. Kurlar her iş günü saat 15.30 civarında ilan edilir; ilan saatinden önce ve tatil günlerinde son iş gününün kurları gösterilir.</p>
<h2>Bugünkü TCMB kurları</h2>
<p>Tablo, TCMB\'nin günlük kur dosyasından alınır ve sitede önbelleğe alınır; sayfa her açıldığında TCMB\'ye istek gönderilmez. TCMB\'ye ulaşılamazsa son başarılı tablo, tarihiyle ve uyarıyla gösterilir; kur hiçbir zaman tahmin edilmez.</p>
{{tablo:doviz-kurlari}}
<h2>Döviz ve efektif kur farkı</h2>
<ul>
<li><strong>Döviz kuru:</strong> Hesaplar arası (kaydi) işlemlerde, havale ve döviz cinsinden borç-alacak çevriminde kullanılır.</li>
<li><strong>Efektif kuru:</strong> Nakit (banknot) yabancı para alım satımında kullanılır.</li>
<li><strong>Alış ve satış:</strong> Alış kuru TCMB\'nin yabancı parayı aldığı, satış kuru sattığı kurdur. Bankalar ve döviz büroları kendi kurlarını belirler; TCMB kurları gösterge niteliğindedir.</li>
</ul>
<h2>Dayanak: vergide hangi kur kullanılır?</h2>
<p>213 sayılı Vergi Usul Kanunu\'nun 280. maddesine göre yabancı paralar borsa rayici ile değerlenir; rayici olmayan paralar için Hazine ve Maliye Bakanlığı kur belirler. Bakanlığın yıl sonu değerleme tebliğlerinde kur ilan edilmeyen durumlarda TCMB kurlarının esas alınacağı; döviz cinsi yabancı paralarda döviz alış, efektif yabancı paralarda efektif alış (yoksa döviz alış) kurunun kullanılacağı belirtilir. Faturadaki yabancı para tutarı ise uygulamada fatura tarihindeki TCMB döviz satış kuruyla TL\'ye çevrilir. Bir günün "geçerli" kuru, bir önceki iş günü TCMB\'nin ilan ettiği ve o gün Resmî Gazete\'de yayımlanan kurdur.</p>
<h2>Nasıl uygulanır?</h2>
<p>Yabancı para tutarı, ilgili kurla çarpılarak TL\'ye çevrilir. Birimi 100 olan para birimlerinde (ör. Japon yeni) kur 100 birim içindir; tutar önce 100\'e bölünür.</p>
<h3>02.12.2026 kurları örneği</h3>
<p>Bu örnek, TCMB\'nin 02.12.2026 tarihli (bülten 2026/227) kurlarıyla hazırlanmış sabit bir örnektir:</p>
<ul>
<li>1.000 ABD doları alacak, döviz alış kuruyla: 1.000 × 50,7677 = <strong>50.767,70 TL</strong></li>
<li>2.500 euro tutarlı fatura, döviz satış kuruyla: 2.500 × 55,2432 = <strong>138.108,00 TL</strong></li>
<li>Kasadaki 1.000 ABD doları nakit, efektif alış kuruyla: 1.000 × 50,7322 = <strong>50.732,20 TL</strong></li>
</ul>
<h2>Geçmiş tarihli kurlar ve hesaplama araçları</h2>
<ul>
<li><a href="/araclar/doviz-cevirici">Döviz çevirici</a>: 1996\'dan bu yana herhangi bir günün TCMB kurlarıyla tutar çevirir; ilan edilen ve geçerli kur esasını seçebilirsiniz.</li>
<li><a href="/araclar/doviz-degerleme-hesaplama">Döviz değerleme hesaplama</a>: dönem sonu yabancı para kalemlerini değerleme günü kuruyla değerler ve kur farkını gösterir.</li>
<li><a href="/araclar/kur-farki-hesaplama">Kur farkı hesaplama</a>: fatura ve ödeme tarihleri arasındaki kur farkını ve KDV\'sini hesaplar.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>TCMB kurları saat kaçta açıklanır?</h3>
<p>TCMB gösterge niteliğindeki kurları her iş günü saat 15.30 civarında ilan eder. Kurlar ertesi iş günü Resmî Gazete\'de yayımlanır.</p>
<h3>Hafta sonu hangi kur kullanılır?</h3>
<p>Hafta sonu ve resmî tatillerde TCMB kur ilan etmez; son iş gününün kurları kullanılır. Bu sayfa da o günlerde son iş gününün tablosunu gösterir.</p>
<h3>Geçmiş bir günün kurunu nasıl bulurum?</h3>
<p><a href="/araclar/doviz-cevirici">Döviz çevirici</a> aracında tarihi seçin; araç TCMB arşivinden o günün kurlarını getirir. Hafta sonu seçilirse önceki iş gününün kuru kullanılır.</p>
<h3>Bankadaki kur neden farklı?</h3>
<p>TCMB kurları gösterge niteliğindedir; bankalar ve döviz büroları alım satım kurlarını kendileri belirler ve gün içinde değiştirebilir. Vergi ve muhasebe kayıtlarında ise TCMB kurları esas alınır.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.tcmb.gov.tr/kurlar/kurlar_tr.html">TCMB, Gösterge Niteliğindeki Merkez Bankası Kurları</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 280</li>
</ul>
<p>Kurlar TCMB\'nin günlük XML dosyasından alınır. Bilgilendirme amaçlıdır. Son kontrol: 02.12.2026</p>',
    'fatura-duzenleme-siniri' => '<p>Bugün yürürlükteki fatura düzenleme sınırı {{deger:kdvtevkifat_alt_sinir}} TL\'dir: bedeli bu tutarı aşan satış ve hizmetlerde fatura vermek ve almak zorunludur (VUK md. 232). Sınırın altında da alıcı isterse fatura verilmesi mecburidir. Önceki yılların tutarları aşağıdaki tablodadır.</p>
<h2>Yıllara göre fatura düzenleme sınırı</h2>
{{tablo:fatura-siniri}}
<p>Tutar her yıl yeniden değerleme oranıyla güncellenir ve VUK genel tebliğiyle ilan edilir. 2026 tutarı 588 Sıra No.lu Tebliğ ile belirlenmiştir. 2026 yeniden değerleme oranı %27,83 olarak ilan edildi (599 Sıra No.lu Tebliğ); 2027 fatura sınırı ise ayrı tebliğle ilan edildiğinde tabloya eklenir.</p>
<h2>Kimler fatura vermek zorundadır?</h2>
<p>VUK md. 232\'ye göre birinci ve ikinci sınıf tüccarlar, kazancı basit usulde tespit edilenler, defter tutmakla yükümlü çiftçiler ve serbest meslek erbabı, sattıkları mal ya da yaptıkları işler için fatura vermek; alıcı da fatura istemek ve almak zorundadır.</p>
<h2>Örnekler (2026)</h2>
<table>
<thead><tr><th>İşlem</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>11.500 TL satış</td><td>Sınırı aşmıyor: fatura zorunlu değil, alıcı isterse verilir; perakende satış fişi düzenlenebilir.</td></tr>
<tr><td>12.000,00 TL satış</td><td>Sınıra eşit, aşmıyor.</td></tr>
<tr><td>12.000,01 TL satış</td><td>Sınırı aşıyor: fatura zorunlu.</td></tr>
</tbody>
</table>
<h2>Sık karıştırılan konular</h2>
<ul>
<li><strong>KDV tevkifatı alt sınırı:</strong> kısmi tevkifata tabi işlemlerde KDV dahil bedel fatura sınırını aşmıyorsa tevkifat uygulanmaz (KDV Genel Uygulama Tebliği I/C-2.1.3.4.1). Örneğin 2026\'da KDV dahil 11.800 TL\'lik hizmette tevkifat yapılmaz. Bkz. <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifat hesaplama</a>.</li>
<li><strong>e-Arşiv zorunluluğu:</strong> faturanın kâğıt mı elektronik mi düzenleneceği ayrı bir kuraldır (509 Sıra No.lu VUK Genel Tebliği). Bkz. <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura kalkıyor mu?</a> ve <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a>.</li>
<li><strong>Bölme:</strong> sınırın üzerindeki bir işlem kısımlara bölünerek faturasız bırakılamaz.</li>
<li><strong>Ceza:</strong> fatura vermeme ve almama VUK md. 353/1 kapsamında özel usulsüzlük cezası gerektirir; bkz. <a href="/araclar/vergi-cezasi-hesaplama">vergi cezası hesaplama</a>.</li>
</ul>
<h2>İlgili araçlar</h2>
<ul>
<li><a href="/araclar/e-arsiv-fatura">e-Arşiv fatura</a> ve <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a></li>
<li><a href="/oranlar/defter-tutma-hadleri">Defter tutma hadleri</a>: aynı tebliğle belirlenen diğer VUK tutarları.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 232, 233 ve 353</li>
<li>588 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, sayı 33124</a>, 5. mük.)</li>
<li>577 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241230.htm">Resmî Gazete 30.12.2024, sayı 32768</a>, 2. mük.)</li>
<li>KDV Genel Uygulama Tebliği, bölüm I/C-2.1.3.4.1</li>
</ul>
<p>Tablodaki 2025 ve 2026 tutarları Resmî Gazete\'de yayımlanan 577 ve 588 Sıra No.lu tebliğlerden alınmıştır. Bilgilendirme amaçlıdır. Son kontrol: 15.12.2026</p>',
    'damga-vergisi-oranlari' => '<p>Bugün yürürlükteki damga vergisi oranı sözleşmelerde binde {{deger:damga_sozlesme_binde}}, kira sözleşmelerinde binde {{deger:damga_kira_binde}}, ücret ödemelerinde binde {{deger:damga_ucret_binde}} olarak uygulanır. Beyannamelerdeki maktu tutar 2026\'da KDV beyannamesinde 791,00 TL, kurumlar vergisi beyannamesinde 1.605,80 TL\'dir. 488 sayılı Kanuna ekli (1) sayılı tablonun tamamı aşağıdadır.</p>
<h2>(1) sayılı tablo: oran ve tutarlar</h2>
<p>Binde oranlı (nispi) satırlar kâğıttaki para tutarına uygulanır; TL yazan (maktu) satırlar kâğıt başına ödenir. Sözleşme, kira, kefalet, ihale ve ücret oranları <a href="/araclar/damga-vergisi-hesaplama">damga vergisi hesaplama</a> aracının kullandığı güncel oranlardan gelir.</p>
{{tablo:damga-1}}
<h2>Hesaplama örnekleri (2026)</h2>
<table>
<thead><tr><th>Kâğıt</th><th>Hesap</th><th>Vergi</th></tr></thead>
<tbody>
<tr><td>Aylık 20.000 TL, 12 ay kira sözleşmesi</td><td>240.000 × binde 1,89</td><td>453,60 TL</td></tr>
<tr><td>1.000.000 TL hizmet sözleşmesi</td><td>1.000.000 × binde 9,48</td><td>9.480,00 TL</td></tr>
<tr><td>4.000.000.000 TL sözleşme</td><td>37.920.000 TL hesaplanır, üst sınır uygulanır</td><td>29.115.961,10 TL</td></tr>
<tr><td>Bankaya verilen bilanço ve gelir tablosu</td><td>616,30 + 294,20</td><td>910,50 TL</td></tr>
</tbody>
</table>
<h2>Kurallar</h2>
<ul>
<li><strong>Kira sözleşmesi:</strong> vergi sözleşme süresine ait toplam kira bedeli üzerinden hesaplanır; süre belirsizse bir yıllık bedel esas alınır.</li>
<li><strong>Üst sınır:</strong> bir kâğıt için hesaplanan nispi vergi 2026\'da 29.115.961,10 TL\'yi aşamaz (DVK md. 14/1).</li>
<li><strong>Ücretler:</strong> asgari ücrete isabet eden kısım damga vergisinden istisnadır; bordrodaki tutar için <a href="/araclar/maas-hesaplama">maaş hesaplama</a> aracını kullanın.</li>
<li><strong>Elektronik kâğıtlar:</strong> elektronik ortamda düzenlenen sözleşmeler de vergiye tabidir (DVK md. 1).</li>
<li><strong>İstisnalar:</strong> damga vergisinden istisna kâğıtlar (2) sayılı tabloda yer alır ve bu sayfada listelenmez.</li>
</ul>
<h2>2026 tutarları nasıl belirlendi, 2027 ne zaman?</h2>
<p>2026 maktu tutarları ve üst sınır, 2025 tutarlarının %18,95 artırılmasıyla belirlenmiştir: 2025 yeniden değerleme oranı %25,49 iken Cumhurbaşkanı Kararı (10783) ile daha düşük artış uygulanmıştır. Tutarlar Damga Vergisi Kanunu Genel Tebliği (Seri No: 71) ile ilan edilmiştir. 2027 tutarları henüz yayımlanmamıştır; 2026 yeniden değerleme oranı %27,83\'tür ve Cumhurbaşkanı daha düşük bir oran belirleyebilir.</p>
<h2>İlgili araçlar</h2>
<ul>
<li><a href="/araclar/damga-vergisi-hesaplama">Damga vergisi hesaplama</a>: nispi oranlarla üst sınır dahil hesap.</li>
<li><a href="/araclar/kira-stopaji-hesaplama">Kira stopajı hesaplama</a>: kira ödemelerindeki gelir vergisi kesintisi (damga vergisinden ayrıdır).</li>
<li><a href="/araclar/gumruk-vergisi-hesaplama">Gümrük vergisi hesaplama</a>: gümrük beyannamesi damga vergisi.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>, md. 1, 14 ve ekli (1) sayılı tablo</li>
<li>Damga Vergisi Kanunu Genel Tebliği (Seri No: 71), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, sayı 33124</a> (5. mük.)</li>
<li>Cumhurbaşkanı Kararı 10783 (2026 artış oranı)</li>
</ul>
<p>Tablo Resmî Gazete\'deki tebliğ ekinden satır satır okunmuştur. Bilgilendirme amaçlıdır. Son kontrol: 02.12.2026</p>',
    'parametre-merkezi' => '<p>Bu sayfa, sitedeki hesaplama araçlarının bugün kullandığı vergi, SGK, harç ve faiz parametrelerini değer, birim, yürürlük ve dayanakla tek tabloda listeler; örneğin aylık gecikme zammı %{{deger:gecikme_zammi_aylik}}, brüt asgari ücret {{deger:asgari_ucret_brut}} TL.</p>
<h2>Parametre tablosu</h2>
<p>Tablo, araçların hesapta kullandığı değerlerden her açılışta yeniden üretilir. Bir oran yıl içinde değiştiyse (ör. gecikme zammı) yeni değer yürürlük tarihiyle gösterilir. Parametre adına tıklayarak onu kullanan araca ya da oran sayfasına geçebilirsiniz; tablo biçimindeki değerlerin ayrıntısı o sayfalardadır.</p>
{{tablo:parametreler}}
<h2>Sütunlar</h2>
<ul>
<li><strong>Yürürlük:</strong> "… yılı" yıllık güncellenen tutarlarda o yılın değeri; "… itibarıyla" yıl içinde değişen oranın yürürlük tarihi; "Güncel" kanun ya da karar değişene kadar geçerli değer.</li>
<li><strong>Dayanak:</strong> değerin dayandığı kanun maddesi, karar ya da tebliğ; altında resmî kaynak.</li>
<li><strong>Güncelleme:</strong> değerin hangi sıklıkla değiştiği (yıllık, altı aylık, olay bazlı, kanun değişikliğinde).</li>
</ul>
<h2>2027 tutarları</h2>
<p>2026 yeniden değerleme oranı %27,83 olarak ilan edildi (599 Sıra No.lu VUK Genel Tebliği, Resmî Gazete 24.11.2026). 2027\'de geçerli olacak maktu tutarlar (VUK hadleri, harçlar, damga vergisi, MTV, gelir vergisi tarifesi gibi) ayrı tebliğlerle genellikle Aralık sonunda yayımlanır; yayımlandıkları gün bu tabloya işlenir. Tahmini tutar gösterilmez.</p>
<h2>Konuya göre oran sayfaları</h2>
<ul>
<li><a href="/oranlar/asgari-ucret">Asgari ücret</a>, <a href="/oranlar/sgk-taban-tavan">SGK taban ve tavan</a>, <a href="/oranlar/kidem-tazminati-tavani">kıdem tazminatı tavanı</a></li>
<li><a href="/oranlar/memur-maas-katsayilari">Memur maaş katsayıları</a>, <a href="/oranlar/memur-ve-emekli-zam-oranlari">memur ve emekli zam oranları</a></li>
<li><a href="/oranlar/gelir-vergisi-dilimleri">Gelir vergisi dilimleri</a>, <a href="/oranlar/damga-vergisi-oranlari">damga vergisi oranları</a>, <a href="/oranlar/fatura-duzenleme-siniri">fatura düzenleme sınırı</a>, <a href="/oranlar/defter-tutma-hadleri">defter tutma hadleri</a></li>
<li><a href="/oranlar/gecikme-zammi-ve-tecil-faizi-orani">Gecikme zammı ve tecil faizi</a>, <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a></li>
<li><a href="/oranlar/yasal-faiz-orani">Yasal faiz</a>, <a href="/oranlar/reeskont-ve-avans-faiz-orani">reeskont ve avans faiz oranı</a>, <a href="/oranlar/kredi-karti-azami-faiz-oranlari">kredi kartı azami faiz oranları</a>, <a href="/oranlar/tcmb-doviz-kurlari">TCMB döviz kurları</a></li>
<li><a href="/oranlar/tufe-endeksi-tablosu">TÜFE endeksi</a>, <a href="/oranlar/yi-ufe-endeksi">Yİ-ÜFE endeksi</a>, <a href="/oranlar/kira-artis-orani">kira artış oranı</a></li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li>Resmî Gazete (kanun, Cumhurbaşkanı kararı ve genel tebliğler)</li>
<li>Gelir İdaresi Başkanlığı, Sosyal Güvenlik Kurumu, Hazine ve Maliye Bakanlığı ve TÜİK duyuruları</li>
</ul>
<p>Tutarlar resmî kaynakta yayımlandıktan sonra güncellenir. Bilgilendirme amaçlıdır; kesin değer için ilgili mevzuat metni esas alınır. Dayanak eşlemesi son kontrol: 02.12.2026</p>',
    'ticaret-sicili-harclari' => '<p>Şirket kuruluşunda, adres ve unvan değişikliğinde, şube açılışında ve kapanışta ticaret siciline ödenen harçlar tüm Türkiye\'de aynıdır: 492 sayılı Harçlar Kanunu\'na ekli (1) sayılı tarifenin C bölümünde yer alır ve 2026 tutarları Harçlar Kanunu Genel Tebliği (Seri No: 98) ile ilan edilmiştir. Türkiye Ticaret Sicili Gazetesi (TTSG) ilan ücreti kelime sayısına göre hesaplanır; oda hizmet ücretleri ise her odanın kendi tarifesine göre değişir. Aşağıdaki tablolar <a href="/araclar/sirket-kurulus-masrafi-hesaplama">şirket kuruluş masrafı hesaplama</a> aracının kullandığı güncel tutarlardan üretilir.</p>
<h2>Tescil harçları</h2>
<p>Anonim, limited şirket ve kooperatiflerin kuruluşu, sermaye artırımı, pay devri, birleşme, bölünme ve tür değişikliği işlemleri harçtan müstesnadır (HK md. 123/2). Kollektif ve adi komandit şirketin kuruluşu ise harca tabidir. Temsilci harcı tescil edilen her kişi için ayrı alınır; şube açılışında şube müdürü için de ödenir.</p>
{{tablo:ts-harclar}}
<h2>Belge harçları</h2>
{{tablo:ts-belge}}
<p>Sicil tasdiknamesi harcı İstanbul Ticaret Odası uygulamasında gerçek kişi, kollektif ve komandit kuruluşunda, her şube açılışında ve merkez naklinde tescil harcına eklenir.</p>
<h2>TTSG ilan ücretleri</h2>
<p>TTSG ilan ücretleri 5174 sayılı Kanun md. 71\'e göre Türkiye Ticaret Sicili Gazetesi Komitesinin teklifi ve Ticaret Bakanlığının onayıyla belirlenen tarifeyle alınır ve ülke genelinde tektir. Aşağıdaki birim fiyatlar İstanbul Ticaret Odası 2026 tablosundan (1 Ocak 2026 itibarıyla) alınmıştır; Gazete\'nin kendi yayımladığı tarifeden ayrıca doğrulanamamıştır. İlan ücreti bir kez alınır, ilan üç kez yayımlanır. İşin bırakılması ve re\'sen silme ilanları ücretsizdir (5174 md. 10).</p>
{{tablo:ts-ttsg}}
<h2>Oda hizmet ücretleri (İstanbul)</h2>
<p>Odaların ticaret sicili hizmetleri karşılığında aldığı ücretler, oda meclisinin onayladığı tarifeyle belirlenir (5174 md. 26). Aşağıdaki tutarlar yalnız İstanbul Ticaret Odası için geçerlidir; başka odalarda farklıdır. Oda kayıt ücreti her odada brüt asgari ücretin %10\'u ile %50\'si arasındadır ve oda, sermayeye göre belirlediği dereceye göre hesaplar.</p>
{{tablo:ts-oda}}
<h2>Örnek: İstanbul\'da hangi işlem ne kadar tutar?</h2>
<table>
<thead><tr><th>İşlem</th><th>Kalemler</th><th>Toplam</th></tr></thead>
<tbody>
<tr><td>Limited şirket kuruluşu, 50.000 TL sermaye, 1.500 kelime ilan</td><td>defter tasdik 2.760 + kuruluş tasdik 2.160 + TTSG 3.720 + ilan gideri 250 + Rekabet Kurumu payı 20</td><td>8.910,00 TL</td></tr>
<tr><td>Şahıs işletmesinin ticaret siciline kaydı</td><td>tescil 5.466,10 + tasdikname 895,80 + TTSG 708 + ilan gideri 250</td><td>7.319,90 TL</td></tr>
<tr><td>Limited şirket adres değişikliği, 200 kelime</td><td>değişiklik 8.598,80 + TTSG 1.106 + ilan gideri 250</td><td>9.954,80 TL</td></tr>
<tr><td>Limited şirket şube açılışı, 1 şube müdürü, 300 kelime</td><td>şube 35.354,50 + temsilci 8.598,80 + tasdikname 895,80 + TTSG 1.659 + ilan gideri 250</td><td>46.758,10 TL</td></tr>
<tr><td>Limited şirket terkini, 150 kelime</td><td>terkin 2.707,50 + TTSG 829,50 + ilan gideri 250</td><td>3.787,00 TL</td></tr>
</tbody>
</table>
<h2>2027 tutarları ne zaman belli olur?</h2>
<p>2026 harç tutarları, 2025 tutarlarının Cumhurbaşkanı Kararı (10783) ile %18,95 artırılmasıyla belirlenmiştir. 2027 harç tutarları henüz yayımlanmamıştır; Harçlar Kanunu Genel Tebliği ile Aralık sonunda ilan edilmesi beklenir. 2026 yeniden değerleme oranı %27,83\'tür ve Cumhurbaşkanı daha düşük bir oran belirleyebilir. TTSG ve oda tarifeleri Ocak 2027\'de yenilenir.</p>
<h2>İlgili sayfalar</h2>
<ul>
<li><a href="/araclar/sirket-kurulus-masrafi-hesaplama">Şirket kuruluş ve ticaret sicili masrafı hesaplama</a></li>
<li><a href="/araclar/sermaye-artirimi-hesaplama">Sermaye artırımı masrafı hesaplama</a></li>
<li><a href="/rehber/limited-sirket-nasil-kurulur">Limited şirket nasıl kurulur?</a></li>
<li><a href="/rehber/sahis-sirketi-nasil-kurulur">Şahıs şirketi nasıl kurulur?</a></li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 123 ve (1) sayılı tarife C</li>
<li>Harçlar Kanunu Genel Tebliği (Seri No: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, sayı 33124</a> (5. mük.)</li>
<li>5174 sayılı Türkiye Odalar ve Borsalar Birliği ile Odalar ve Borsalar Kanunu md. 10, 24, 26, 71</li>
<li>İstanbul Ticaret Odası, 2026 Yılı Ticaret Sicili Harçları – TTSG İlan Ücretleri – Hizmet Bedelleri tablosu</li>
</ul>
<p>Harç ve belge harcı tutarları Resmî Gazete\'deki tebliğ ekinden okunmuştur. TTSG ve oda tutarları İstanbul Ticaret Odası 2026 tablosuna dayanır. Bilgilendirme amaçlıdır. Son kontrol: 02.12.2026</p>',
    'memur-maas-katsayilari' => '<p>1 Temmuz – 31 Aralık 2026 döneminde memur aylık katsayısı 1,575512, taban aylık katsayısı 25,794915, yan ödeme katsayısı 0,499649\'dur. Katsayılar Hazine ve Maliye Bakanlığının 02.07.2026 tarihli ve 5 Sıra No.lu "Mali ve Sosyal Haklar" Genelgesi ile belirlenmiştir. Ocak 2027 katsayıları henüz açıklanmamıştır.</p>
<h2>Memur maaş katsayıları tablosu</h2>
<p>Tablo, 2024\'ten bu yana her altı aylık dönemde uygulanan katsayıları, aylık katsayının bir önceki döneme göre artışını ve katsayıyı belirleyen genelgenin künyesini gösterir. Yeni dönemin katsayıları genelge yayımlandığında tabloya eklenir; tahmini katsayı gösterilmez.</p>
{{tablo:memur-katsayi}}
<h2>Katsayılar ne işe yarar?</h2>
<p>Devlet memurunun aylığı TL olarak değil, gösterge puanlarıyla tanımlanır. 657 sayılı Devlet Memurları Kanunu\'nun 154. maddesine göre bu puanlar katsayılarla çarpılarak TL\'ye çevrilir. Üç ayrı katsayı vardır:</p>
<ul>
<li><strong>Aylık katsayı:</strong> aylık gösterge tablosundaki rakamlara (derece ve kademeye göre gösterge), ek göstergeye ve kıdem aylığı göstergesine uygulanır.</li>
<li><strong>Taban aylık katsayısı:</strong> bütün memurlar için aynı olan memuriyet taban aylığı göstergesine (1.000) uygulanır.</li>
<li><strong>Yan ödeme katsayısı:</strong> iş güçlüğü, iş riski, temininde güçlük ve mali sorumluluk zamlarının puanlarına uygulanır; bu puanlar kadro ve unvana göre değişir.</li>
</ul>
<p>Kanuna göre katsayılardaki değişiklik aylıklarda artış veya eksiliş sayılmaz; yani memur maaş zammı, katsayıların yükseltilmesiyle yapılır.</p>
<h2>Katsayılar ne zaman ve nasıl belirlenir?</h2>
<p>Katsayılar her yıl Ocak ve Temmuz\'da, altı aylık dönemler için belirlenir. 2026 ve 2027 yıllarının artış oranları, Kamu Görevlileri Hakem Kurulunun 2025/1 sayılı Kararı ile belirlenmiştir (Resmî Gazete 27.08.2025, sayı 32999): 1 Ocak 2026 %11, 1 Temmuz 2026 %7, 1 Ocak 2027 %5, 1 Temmuz 2027 %4. Önceki altı ayda enflasyon bu oranı aşarsa aradaki fark (enflasyon farkı) da eklenir. Hazine ve Maliye Bakanlığı bu iki unsuru birleştirerek katsayıları genelgeyle ilan eder; genelge Resmî Gazete\'de değil, Bakanlığın internet sitesinde yayımlanır.</p>
<p>Örneğin Temmuz 2026\'da toplu sözleşme artışı %7, Ocak–Haziran 2026 enflasyon farkı yaklaşık %6,09 idi; ikisinin birleşimiyle aylık katsayı 1,387871\'den 1,575512\'ye, yani %13,52 yükseldi. Ocak 2026 döneminde ise Hakem Kurulu kararı gereği taban aylık katsayısına ayrıca "1" eklendiği için taban aylık katsayısı diğer katsayılardan daha fazla arttı.</p>
<h2>Nasıl hesaplanır?</h2>
<p>Her kalemin TL karşılığı, gösterge ya da puanın ilgili katsayıyla çarpılmasıyla bulunur. Aşağıdaki örnekler 1 Temmuz – 31 Aralık 2026 katsayılarıyla hesaplanmıştır:</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Aylık tutar</th></tr></thead>
<tbody>
<tr><td>Taban aylığı</td><td>1.000 × 25,794915</td><td>25.794,92 TL</td></tr>
<tr><td>Gösterge aylığı, 1. derece 4. kademe (gösterge 1.500)</td><td>1.500 × 1,575512</td><td>2.363,27 TL</td></tr>
<tr><td>Gösterge aylığı, 15. derece 1. kademe (gösterge 500)</td><td>500 × 1,575512</td><td>787,76 TL</td></tr>
<tr><td>Ek gösterge 3.600</td><td>3.600 × 1,575512</td><td>5.671,84 TL</td></tr>
<tr><td>Kıdem aylığı, 10 hizmet yılı (yıl başına 20 gösterge)</td><td>200 × 1,575512</td><td>315,10 TL</td></tr>
<tr><td>Yan ödeme, örnek 800 puan</td><td>800 × 0,499649</td><td>399,72 TL</td></tr>
</tbody>
</table>
<p>Gösterge rakamları 657 sayılı Kanun\'un 43. maddesindeki aylık gösterge tablosundan alınır (1. derecede kademeler 1.320–1.500, 15. derecede 500–540). Kıdem aylığında en çok 25 yıl dikkate alınır. Yan ödeme puanı unvana göre değiştiğinden tablodaki 800 puan yalnızca örnektir.</p>
<h3>Örnek: kıdem tazminatı tavanı da bu katsayılardan çıkar</h3>
<p>İşçilere ödenecek kıdem tazminatının yıllık tavanı, en yüksek devlet memurunun bir hizmet yılı için alacağı emekli ikramiyesidir ve aynı genelgede ilan edilir. Temmuz 2026 katsayılarıyla: (1.500 gösterge + 8.000 ek gösterge + 500 kıdem göstergesi) × 1,575512 = 15.755,12 TL; taban aylığı 25.794,92 TL; ek gösterge ve göstergenin aylık katsayıyla çarpımının %215\'i 32.179,83 TL. Toplam 73.729,87 TL, genelgede ilan edilen tavanla aynıdır (bkz. <a href="/oranlar/kidem-tazminati-tavani">kıdem tazminatı tavanı</a>).</p>
<h2>Katsayı artışı maaş artışına eşit mi?</h2>
<p>Aylık, taban aylık ve yan ödeme katsayıları aynı oranda arttığında, katsayıya bağlı brüt kalemler de aynı oranda artar. Net maaştaki artış ise farklı olabilir: gelir vergisi dilimi yıl içinde yükselir, toplu sözleşme ikramiyesi ve aile yardımı ayrı tutarlarla belirlenir, 375 sayılı KHK\'ye göre yapılan ek ödemeler kendi kurallarına tabidir. Bu nedenle katsayı artışı brüt maaş artışını gösterir, net artışı göstermez.</p>
<h2>Ocak 2027 katsayıları ne zaman belli olur?</h2>
<p>Ocak 2027 katsayıları, TÜİK\'in Aralık 2026 enflasyonunu açıklamasından (beklenen tarih {{tufe:yayim-2026-12}}; TÜİK yayım takvimi yayımlanınca kesinleşir) sonra yayımlanacak genelgeyle belirlenecektir. Toplu sözleşmedeki artış %5\'tir; Temmuz–Aralık 2026 enflasyonu %7\'yi aşarsa aşan kısım enflasyon farkı olarak eklenir. Bu sayfanın son kontrol tarihi itibarıyla genelge yayımlanmamıştır; tahmini katsayı verilmez. Artış oranını kendi maaşınız üzerinde denemek için <a href="/araclar/memur-maas-zammi-hesaplama">memur maaş zammı hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Sık sorulan sorular</h2>
<h3>2026 Temmuz memur maaş katsayısı kaç?</h3>
<p>1 Temmuz – 31 Aralık 2026 döneminde aylık katsayı 1,575512, taban aylık katsayısı 25,794915, yan ödeme katsayısı 0,499649\'dur (Hazine ve Maliye Bakanlığı Genelgesi, 02.07.2026, Sıra No: 5).</p>
<h3>2026 Ocak memur maaş katsayısı kaç?</h3>
<p>1 Ocak – 30 Haziran 2026 döneminde aylık katsayı 1,387871, taban aylık katsayısı 22,722793, yan ödeme katsayısı 0,440141\'dir (Genelge, 06.01.2026, Sıra No: 1).</p>
<h3>Taban aylık katsayısı neden diğerlerinden farklı arttı?</h3>
<p>Kamu Görevlileri Hakem Kurulunun 2025/1 sayılı Kararı, 1 Ocak – 30 Haziran 2026 dönemi taban aylık katsayısına "1" eklenmesini öngördü. Bu nedenle Ocak 2026\'da aylık katsayı %18,60 artarken taban aylık katsayısı yaklaşık %24,06 arttı. Temmuz 2026\'da üç katsayı da aynı oranda (%13,52) arttı.</p>
<h3>Katsayılar Resmî Gazete\'de yayımlanır mı?</h3>
<p>Hayır. Katsayılar Hazine ve Maliye Bakanlığı Kamu Mali Yönetim ve Dönüşüm Genel Müdürlüğünün "Mali ve Sosyal Haklar" konulu genelgesiyle duyurulur. Artış oranlarının dayanağı olan Hakem Kurulu kararı ise Resmî Gazete\'de yayımlanmıştır.</p>
<h3>Memur emeklisinin aylığı da bu katsayılarla mı değişir?</h3>
<p>5434 sayılı Kanun kapsamındaki memur emeklilerinin aylıkları memur katsayılarına bağlıdır; bu nedenle memur emeklisi de çalışan memurla aynı oranda artış alır. Emekli ikramiyesi de emeklilik tarihindeki katsayılarla hesaplanır.</p>
<h3>Ocak\'ta mı Temmuz\'da mı emekli olmak ikramiyeyi artırır?</h3>
<p>Emekli ikramiyesi, ilişiğin kesildiği tarihte yürürlükte olan katsayılarla hesaplanır. Temmuz 2026 katsayıları Ocak 2026\'ya göre %13,52 yüksek olduğundan, aynı hizmet süresiyle Temmuz\'dan sonra ayrılanın ikramiyesi daha yüksektir.</p>
<h2>İlgili araçlar ve sayfalar</h2>
<ul>
<li><a href="/araclar/memur-maas-zammi-hesaplama">Memur maaş zammı hesaplama</a></li>
<li><a href="/araclar/emekli-ikramiyesi-hesaplama">Memur (4/c) emekli ikramiyesi hesaplama</a></li>
<li><a href="/araclar/emekli-zammi-hesaplama">Emekli zammı hesaplama</a></li>
<li><a href="/araclar/harcirah-hesaplama">Harcırah hesaplama</a></li>
<li><a href="/oranlar/kidem-tazminati-tavani">Kıdem tazminatı tavanı</a></li>
<li><a href="/oranlar/memur-ve-emekli-zam-oranlari">Memur ve emekli zam oranları</a></li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 43 (aylık gösterge tablosu) ve md. 154 (katsayı)</li>
<li>Kamu Görevlileri Hakem Kurulunun 26.08.2025 tarihli ve 2025/1 sayılı Kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Gazete 27.08.2025, sayı 32999</a></li>
<li>Hazine ve Maliye Bakanlığı, Kamu Mali Yönetim ve Dönüşüm Genel Müdürlüğü, "Mali ve Sosyal Haklar" konulu genelgeler: 05.01.2024 (Sıra No: 1), 05.07.2024 (Sıra No: 5), 06.01.2025 (Sıra No: 1), 07.07.2025 (Sıra No: 5), 06.01.2026 (Sıra No: 1), 02.07.2026 (Sıra No: 5)</li>
</ul>
<p>2024/1–2026/2 katsayıları Bakanlığın yayımladığı genelge metinleriyle karşılaştırılmıştır; 07.07.2025 tarihli genelgenin değerleri genelge metninin aktarımından alınmış ve bir önceki ile bir sonraki genelgedeki artış oranlarıyla doğrulanmıştır. Bilgilendirme amaçlıdır; bordroda kurumunuzun uyguladığı genelge esastır. Son kontrol: 02.12.2026</p>',
    'memur-ve-emekli-zam-oranlari' => '<p>{{zam:son-donem}} döneminde SSK ve Bağ-Kur emeklileri %{{zam:ssk-oran}}, memurlar ve memur emeklileri %{{zam:memur-oran}} zam aldı. Sıradaki artış {{zam:sonraki-donem}} döneminde; {{zam:sonraki-veri-ay}} enflasyonu açıklanınca belli olur. 2024\'ten bu yana tüm dönemler, hesap yöntemi ve örnek aşağıdadır.</p>
<h2>Son zam oranları</h2>
<p>{{zam:son-donem}} artışı: SSK (4/a) ve Bağ-Kur (4/b) emeklilerinin aylıkları önceki altı ayın TÜFE değişimi kadar, yani <strong>%{{zam:ssk-oran}}</strong> artırıldı. Memur aylıkları ve memur emeklilerinin aylıkları, %{{zam:memur-tsz}} toplu sözleşme artışı ve %{{zam:memur-fark}} enflasyon farkıyla toplam <strong>%{{zam:memur-oran}}</strong> arttı. En düşük emekli aylığı {{zam:en-dusuk-donem}} döneminden itibaren {{zam:en-dusuk}} TL\'dir.</p>
<p>Sıradaki dönem: {{zam:sonraki-donem}}. SSK ve Bağ-Kur emeklisinin artışı, {{zam:sonraki-veri-ay}} TÜFE verisiyle (beklenen açıklama tarihi {{zam:sonraki-tarih}}) belli olacak altı aylık enflasyon kadardır. Memurlar için toplu sözleşme artışı %{{zam:sonraki-tsz}}; önceki altı ayın enflasyonu %{{zam:sonraki-esik}} toplu sözleşme oranını aşarsa aşan kısım enflasyon farkı olarak eklenir. Oran açıklanmadan tahmin yazılmaz.</p>
<h2>Zam oranları tablosu</h2>
<p>Tablo, hesaplama araçlarının kullandığı güncel değerlerden üretilir: altı aylık TÜFE değişimi (TÜİK), memur toplu sözleşme oranları ve memur aylık katsayıları (Hazine ve Maliye Bakanlığı genelgeleri). TÜİK yeni veriyi açıkladığında tablo ve bu sayfadaki cümleler kendiliğinden güncellenir.</p>
{{tablo:zam-tarihce}}
<h2>Dayanak</h2>
<ul>
<li><strong>SSK ve Bağ-Kur emeklileri:</strong> 5510 sayılı Kanun\'un 55. maddesinin ikinci fıkrasına göre gelir ve aylıklar her yıl Ocak ve Temmuz ödeme dönemlerinde, önceki altı aylık dönemdeki TÜFE değişimi oranında artırılır. Değişim negatifse aylık düşürülmez.</li>
<li><strong>Memurlar:</strong> 657 sayılı Devlet Memurları Kanunu\'nun 154. maddesine göre aylıklar katsayılarla belirlenir; artış oranları toplu sözleşmeyle (2026–2027 için Kamu Görevlileri Hakem Kurulunun 2025/1 sayılı Kararı) belirlenir ve enflasyon toplu sözleşme oranını aşarsa fark eklenir.</li>
<li><strong>Memur emeklileri:</strong> 5434 sayılı Kanun kapsamındaki emeklilerin aylıkları memur katsayılarına bağlı olduğundan çalışan memurla aynı oranda artar.</li>
<li><strong>En düşük emekli aylığı:</strong> TÜFE ile kendiliğinden artmaz; her dönem için kanunla belirlenir.</li>
</ul>
<h2>Nasıl hesaplanır?</h2>
<ul>
<li>SSK ve Bağ-Kur: <code>Yeni aylık = Bağlanmış aylık × (1 + 6 aylık TÜFE)</code>; sonuç en düşük aylığın altındaysa ödeme en düşük aylığa tamamlanır.</li>
<li>Memur ve memur emeklisi: <code>Enflasyon farkı = (1 + 6 aylık TÜFE) / (1 + önceki dönem toplu sözleşme oranı) − 1</code> (negatifse 0); <code>Yeni aylık = Mevcut aylık × (1 + enflasyon farkı) × (1 + yeni dönem toplu sözleşme oranı)</code>.</li>
</ul>
<h3>Temmuz 2026 zammı örneği</h3>
<p>Bu örnek, Temmuz 2026 oranlarıyla hazırlanmış sabit bir örnektir (Ocak–Haziran 2026 TÜFE değişimi %17,76; toplu sözleşme %7, enflasyon farkı %6,09):</p>
<table>
<thead><tr><th>Durum</th><th>Hesap</th><th>Yeni aylık</th></tr></thead>
<tbody>
<tr><td>SSK emeklisi, bağlanmış aylık 18.000 TL</td><td>18.000 × 1,1776 = 21.196,80; en düşük aylığa tamamlanır (+2.355,20)</td><td>23.552,00 TL</td></tr>
<tr><td>Memur emeklisi, aylık 50.000 TL</td><td>50.000 × 1,0609 × 1,07</td><td>56.758,15 TL</td></tr>
</tbody>
</table>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/emekli-zammi-hesaplama">Emekli zammı hesaplama</a>: SSK, Bağ-Kur ve memur emeklisi için zamlı aylığı ve en düşük aylık tamamlamasını hesaplar.</li>
<li><a href="/araclar/memur-maas-zammi-hesaplama">Memur maaş zammı hesaplama</a>: toplu sözleşme ve enflasyon farkıyla zamlı maaşı hesaplar.</li>
<li><a href="/oranlar/memur-maas-katsayilari">Memur maaş katsayıları</a>: dönem dönem aylık, taban aylık ve yan ödeme katsayıları.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>{{zam:sonraki-donem}} emekli zammı ne zaman belli olur?</h3>
<p>SSK ve Bağ-Kur emeklilerinin artışı {{zam:sonraki-veri-ay}} enflasyonunun açıklanmasıyla (beklenen tarih {{zam:sonraki-tarih}}) kesinleşir. TÜİK verisi açıklanmadan kesin oran yoktur.</p>
<h3>{{zam:son-donem}} emekli zammı kaç oldu?</h3>
<p>SSK ve Bağ-Kur emeklileri için %{{zam:ssk-oran}}; memur emeklileri için toplam %{{zam:memur-oran}} (toplu sözleşme %{{zam:memur-tsz}}, enflasyon farkı %{{zam:memur-fark}}).</p>
<h3>Memur emeklisi zammı neden SSK ve Bağ-Kur\'dan farklı?</h3>
<p>SSK ve Bağ-Kur aylıkları doğrudan altı aylık enflasyon kadar artar. Memur emeklisinin aylığı memur katsayısına bağlıdır; artış toplu sözleşme oranı ile enflasyon farkından oluşur. Enflasyon toplu sözleşme oranından yüksekse iki artış birbirine yaklaşır ama genellikle aynı değildir.</p>
<h3>En düşük emekli aylığı ne kadar?</h3>
<p>{{zam:en-dusuk-donem}} döneminden itibaren {{zam:en-dusuk}} TL\'dir. Bu tutar TÜFE ile kendiliğinden artmaz; yeni dönem için kanunla belirlenir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a>, md. 55</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a>, md. 154</li>
<li>Kamu Görevlileri Hakem Kurulunun 2025/1 sayılı Kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Gazete 27.08.2025, sayı 32999</a> (8. Dönem Toplu Sözleşme)</li>
<li>Türkiye İstatistik Kurumu, Tüketici Fiyat Endeksi aylık bültenleri; Hazine ve Maliye Bakanlığı "Mali ve Sosyal Haklar" genelgeleri</li>
</ul>
<p>Oranlar TÜİK endeksleri ve memur katsayı genelgeleriyle karşılaştırılmıştır. Bilgilendirme amaçlıdır; kesin aylık SGK ve kurumun hesabıyla belli olur. Son kontrol: 02.12.2026</p>',
    'mtv-tutarlari' => '<p>{{yeniyil:ozet-mtv-2027}} Aracınızın Ocak 2027 MTV taksiti 2027 tarifesiyle ödenir; tarife Aralık sonunda Motorlu Taşıtlar Vergisi Genel Tebliği ile ilan edilir. Tebliğ yayımlanana kadar aşağıdaki tabloda 2026 tutarları ve 2027 sütununda "Bekleniyor" görünür. Kendi taşıtınızın vergisini ve taksitlerini <a href="/araclar/mtv-hesaplama">MTV hesaplama</a> aracı bulur.</p>
<h2>Otomobil MTV tutarları</h2>
{{tablo:mtv-2027}}
<h2>MTV tutarı neye göre değişir?</h2>
<ul>
<li><strong>Taşıtın cinsi:</strong> otomobil, arazi taşıtı ve motosiklet (I) sayılı tarifeye; panelvan, minibüs, otobüs, kamyonet ve kamyon (II) sayılı tarifeye tabidir.</li>
<li><strong>Motor silindir hacmi:</strong> sadece elektrik motorlu taşıtlarda bunun yerine motor gücü (kW) kullanılır.</li>
<li><strong>Yaş:</strong> taşıt, model yılında 1 yaşındadır; 2025 model bir otomobil 2027\'de 3 yaşındadır.</li>
<li><strong>Taşıt değeri:</strong> 2018 ve sonrasında ilk kez tescil edilen otomobillerde satır, ilk tescil yılının değer sınırlarıyla seçilir ve sonraki yıllarda değişmez. 2017 ve öncesinde tescil edilenlere değer dilimi olmayan (I/A) sayılı tarife uygulanır.</li>
<li><strong>Elektrikli taşıt:</strong> sadece elektrik motorlu taşıtta MTV, tarife tutarının %25\'idir.</li>
</ul>
<h2>2027 tarifesi nasıl belirlenir?</h2>
<p>MTV tarifesindeki tutarlar her yıl yeniden değerleme oranında artar; Cumhurbaşkanı artışı farklı belirleyebilir. 2026 tutarları, 10783 sayılı Cumhurbaşkanı Kararı ile belirlenen %18,95 artışa göre Motorlu Taşıtlar Vergisi Genel Tebliği (Seri No: 58) ile ilan edildi (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>). 2026 yeniden değerleme oranı %27,83\'tür; 2027 tutarları tebliğ yayımlanınca kesinleşir ve bu sayfada tahmini tutar gösterilmez.</p>
<h2>2027\'de ödeme günleri</h2>
<p>Yıllık vergi Ocak ve Temmuz\'da iki eşit taksitle ödenir. 31 Ocak 2027 Pazar\'a denk geldiği için ilk taksitin son günü 1 Şubat 2027 Pazartesi, 31 Temmuz 2027 Cumartesi olduğu için ikinci taksitin son günü 2 Ağustos 2027 Pazartesi\'dir (VUK md. 18). Diğer son günler <a href="/beyanname-takvimi">beyanname ve ödeme takviminde</a>.</p>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/mtv-hesaplama">MTV hesaplama</a>: taşıt türü, yaş, motor hacmi ve değerle yıllık vergi ve taksitler; tüm tarife satırları.</li>
<li><a href="/araclar/otv-hesaplama">ÖTV hesaplama</a>: taşıt değerini oluşturan ÖTV matrahı ve tutarı.</li>
<li><a href="/araclar/binek-oto-gider-kisitlamasi-hesaplama">Binek oto gider kısıtlaması</a>: şirket aracında MTV\'nin gider yazılabilecek kısmı.</li>
</ul>
<h2>İlgili sayfalar</h2>
<ul>
<li><a href="/oranlar/zam-ve-oran-tablosu">2027 zam ve oran tablosu</a>: asgari ücret, emekli zammı, dilimler ve harçlarla birlikte durum.</li>
<li><a href="/oranlar/harc-tutarlari">Harç tutarları</a> ve <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a></li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=197&amp;MevzuatTur=1&amp;MevzuatTertip=5">197 sayılı Motorlu Taşıtlar Vergisi Kanunu</a>, (I), (I/A) ve (II) sayılı tarifeler, md. 10</li>
<li>Motorlu Taşıtlar Vergisi Genel Tebliği (Seri No: 58), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a></li>
<li><a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">599 Sıra No.lu Vergi Usul Kanunu Genel Tebliği</a>, Resmî Gazete 24.11.2026 (2026 yeniden değerleme oranı)</li>
</ul>',
    'harc-tutarlari' => '<p>{{yeniyil:ozet-harc-2027}} Ocak 2027\'de pasaport ya da ehliyet başvurusu yapacak, yurt dışından telefon getirecek ya da dava açacaksanız ödenecek harç, Aralık sonunda yayımlanan Harçlar Kanunu Genel Tebliği\'ndeki 2027 tutarıdır. Tebliğ yayımlanana kadar tabloda 2026 tutarları geçerlidir. Defter ve kart bedeli dahil toplam ödemeyi <a href="/araclar/harc-hesaplama">harç hesaplama</a> aracı bulur.</p>
<h2>Sık ödenen harçlar</h2>
{{tablo:harc-2027}}
<h2>2027 harçları nasıl belirlenir?</h2>
<p>492 sayılı Harçlar Kanunu\'na bağlı tarifelerdeki maktu tutarlar her yıl yeniden değerleme oranında artar; Cumhurbaşkanı farklı bir oran belirleyebilir. 2026 tutarları, 2025 tutarlarının 10783 sayılı Cumhurbaşkanı Kararı ile %18,95 artırılmasıyla bulundu ve Harçlar Kanunu Genel Tebliği (Seri No: 98) ile ilan edildi (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>). 2026 yeniden değerleme oranı %27,83\'tür; 2027 tutarları tebliğle kesinleşir, burada tahmini tutar yazılmaz.</p>
<h2>Harç olmayan bedeller</h2>
<p>Pasaport defteri, sürücü belgesi kartı ve kimlik kartı bedelleri Hazine\'nin değerli kâğıt bedelleridir; harç değildir ve ayrı ödenir. Sürücü belgesinde ayrıca vakıf hizmet bedeli alınır. Bu kalemler <a href="/araclar/harc-hesaplama">harç hesaplama</a> aracında harçtan ayrı gösterilir.</p>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/harc-hesaplama">Harç hesaplama</a>: pasaport, sürücü belgesi, kimlik kartı ve IMEI kaydı için toplam ödeme.</li>
<li><a href="/araclar/dava-harci-hesaplama">Dava harcı hesaplama</a>: başvurma, peşin karar ve ilam harcı ile gider avansı.</li>
<li><a href="/araclar/tapu-harci-hesaplama">Tapu harcı hesaplama</a>: alım satımda alıcı ve satıcının ödeyeceği harç.</li>
</ul>
<h2>İlgili sayfalar</h2>
<ul>
<li><a href="/oranlar/zam-ve-oran-tablosu">2027 zam ve oran tablosu</a>: hangi 2027 tutarının açıklandığı.</li>
<li><a href="/oranlar/ticaret-sicili-harclari">Ticaret sicili harçları</a>, <a href="/oranlar/mtv-tutarlari">MTV tutarları</a>, <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a></li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a>, (1), (6) ve (8) sayılı tarifeler</li>
<li>Harçlar Kanunu Genel Tebliği (Seri No: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a></li>
<li><a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">599 Sıra No.lu Vergi Usul Kanunu Genel Tebliği</a>, Resmî Gazete 24.11.2026 (2026 yeniden değerleme oranı)</li>
</ul>',
];
