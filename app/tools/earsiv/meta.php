<?php
declare(strict_types=1);

return [
    'slug' => 'e-arsiv-fatura',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'e-Arşiv fatura, GİB e-Arşiv Portal\'da kendi kullanıcı kodunuzla taslak olarak açılır ve GİB\'de kayıtlı telefonunuza gelen SMS şifresiyle onaylanınca kesinleşir; onaylanmamış taslak hukuki sonuç doğurmaz. Kullanıcı kodu ve şifre yalnız bu oturumda kullanılır, kaydedilmez.',
    'content' => <<<'HTML'
<h2>e-Arşiv fatura bu araçla nasıl kesilir?</h2>
<ol>
<li>GİB e-Arşiv Portal kullanıcı kodunuz ve şifrenizle giriş yapın. Bilgileriniz yalnızca bu oturumda kullanılır, kaydedilmez.</li>
<li>"Fatura oluştur" ekranında alıcının VKN veya TCKN'sini yazın; unvan ve vergi dairesi GİB kayıtlarından otomatik gelir.</li>
<li>Mal/hizmet kalemlerini, KDV oranını ve gerekiyorsa tevkifat kodunu girin. Toplamlar anında hesaplanır.</li>
<li>"Oluştur" dediğinizde fatura GİB'de <strong>taslak</strong> olarak açılır. Taslak imzalanmadıkça hukuki sonuç doğurmaz; düzenleyebilir veya silebilirsiniz.</li>
<li>"Belgeler" listesinde taslağı seçip <strong>SMS ile onaylayın</strong>. GİB'de kayıtlı cep telefonunuza gelen şifreyle fatura kesinleşir.</li>
</ol>
<p>Fatura kesinleştikten sonra "Görüntüle" ekranından yazdırabilir ya da PDF olarak kaydedebilirsiniz. Alıcıların düzenlediğiniz faturalar için gönderdiği iptal ve itiraz talepleri "Gelen talepler" bölümünde, başka mükelleflerin sizin adınıza düzenlediği e-Arşiv faturaları "Adıma düzenlenen" bölümünde listelenir.</p>

<p>Kesinleşen fatura alıcıya PDF olarak e-postayla iletilebilir; alıcı isterse kâğıt çıktısı da verilebilir. Kâğıda basılması, faturanın e-Arşiv fatura niteliğini değiştirmez ve aynı fatura ayrıca kâğıt fatura olarak düzenlenmez.</p>

<h2>Örnek fatura</h2>
<p>Bir işletme, e-Fatura mükellefi olmayan bir müşterisine 3 adet × 1.500,00 TL mal ve 2.000,00 TL montaj hizmeti satıyor; iki kalem de %20 KDV'ye tabi.</p>
<table>
<thead><tr><th>Kalem</th><th>Matrah</th><th>KDV (%20)</th></tr></thead>
<tbody>
<tr><td>Mal: 3 × 1.500,00 TL</td><td>4.500,00 TL</td><td>900,00 TL</td></tr>
<tr><td>Montaj hizmeti</td><td>2.000,00 TL</td><td>400,00 TL</td></tr>
<tr><td><strong>Toplam</strong></td><td>6.500,00 TL</td><td>1.300,00 TL</td></tr>
</tbody>
</table>
<p>Ödenecek tutar 7.800,00 TL'dir. Vergiler dahil tutar 3.000 TL'yi aştığı için bu fatura, defter türü ne olursa olsun bugün de e-Arşiv olarak düzenlenmek zorundadır. Kalem bazında KDV'yi önceden kontrol etmek için <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Kimler e-Arşiv fatura düzenler?</h2>
<p>e-Fatura sistemine kayıtlı olmayan alıcılara (nihai tüketiciler ve e-Fatura mükellefi olmayan işletmeler) düzenlenen faturalar e-Arşiv fatura olarak düzenlenir. e-Fatura mükellefi bir alıcıya ise e-Fatura düzenlenir. Portal üzerinden fatura kesebilmek için GİB'den e-Arşiv Portal kullanıcısı olmanız gerekir; başvuru adımları <a href="/rehber/e-arsiv-portal-basvurusu">e-Arşiv Portal başvurusu</a> sayfasında anlatılmıştır.</p>
<p>e-Fatura ve e-Arşiv sistemine dahil olmak zorunda olmayan mükellefler için kâğıt fatura dönemi 589 Sıra No.lu VUK Genel Tebliği ile sona erdirildi:</p>
<table>
<thead><tr><th>Mükellef</th><th>1.1.2026–31.12.2026</th><th>1.1.2027'den itibaren</th></tr></thead>
<tbody>
<tr><td>Bilanço esasına göre defter tutanlar</td><td colspan="2">1.1.2026'dan beri tutara bakılmaksızın tüm faturalar e-Arşiv</td></tr>
<tr><td>İşletme hesabı esasına göre defter tutanlar ve basit usul mükellefleri</td><td>Vergiler dahil 3.000 TL'yi aşan faturalar e-Arşiv; 3.000 TL'ye kadar olanlar kâğıt olabilir</td><td>Tutara bakılmaksızın tüm faturalar e-Arşiv</td></tr>
</tbody>
</table>
<p>Örneğin işletme hesabı esasına göre defter tutan bir esnafın vergiler dahil 2.900 TL'lik satışında fatura tarihi 15.12.2026 ise kâğıt fatura kullanılabilir; aynı satışın fatura tarihi 5.1.2027 ise e-Arşiv fatura gerekir. Geçiş takvimi <a href="/rehber/kagit-fatura-kalkiyor-2027">Kâğıt fatura kalkıyor: 2027</a> sayfasında, kendi durumunuz ise hasılat ve faaliyet bilgilerinizle <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a> aracında değerlendirilebilir.</p>

<h2>Güvenlik</h2>
<p>Tarayıcılar GİB portalına doğrudan bağlanamadığı için istekler sunucumuz üzerinden iletilir. <strong>GİB kullanıcı kodunuz ve şifreniz veritabanına, dosyaya, çereze veya kayıtlara yazılmaz</strong>; yalnızca giriş isteğini GİB'e iletmek için kullanılır. GİB'in verdiği oturum anahtarı yalnızca şifrelenmiş olarak oturumunuzda tutulur ve çıkış yaptığınızda ya da {{earsiv_dakika}} dakika işlem yapmadığınızda silinir. Fatura içerikleri sunucuda saklanmaz; alıcı ve mal/hizmet defterleri yalnızca kendi tarayıcınızda tutulur. Ayrıntılar <a href="/gizlilik-politikasi">gizlilik politikasında</a> yer alır.</p>
<p>Ortak kullanılan bir bilgisayarda işiniz bitince "GİB oturumunu kapat" düğmesini kullanın ve tarayıcıya şifre kaydettirmeyin. SMS onay şifresini kimseyle paylaşmayın; bu şifre faturayı sizin adınıza kesinleştirir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Fatura, malın teslimi veya hizmetin yapıldığı tarihten itibaren en geç 7 gün içinde düzenlenmelidir (VUK md. 231/5).</li>
<li>Onaylanmış fatura silinemez; hatalı faturada alıcıya iptal talebi gönderilir ya da düzeltme için yeni belge düzenlenir.</li>
<li>Tevkifatlı işlemlerde tevkifat kodunu ve oranını faturaya doğru girin; tutarları önceden <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplamasıyla</a> kontrol edebilirsiniz.</li>
<li>Belge listesinde tek sorguda en fazla 7 günlük ve aynı ay içindeki aralık sorgulanabilir. Daha eski bir faturayı bulmak için tarih aralığını o faturanın düzenlendiği haftaya göre seçin; portalda kesilen faturalar bu araçta değil GİB sisteminde tutulur.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 231, 232 ve 242; 509 Sıra No.lu VUK Genel Tebliği (e-Belge düzenlemeleri); 589 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>) ile değişik 509 Sıra No.lu Tebliğ IV.2.4.3 bölümü.</p>
HTML,
    'faq' => [
        ['q' => 'GİB şifrem kaydediliyor mu?', 'a' => 'Hayır. Şifreniz yalnızca giriş isteğini GİB\'e iletmek için kullanılır ve veritabanına, dosyaya, çereze veya kayıtlara yazılmaz. GİB\'in verdiği oturum anahtarı şifrelenmiş olarak yalnızca oturumunuz süresince tutulur.'],
        ['q' => 'Oluşturduğum fatura hemen geçerli olur mu?', 'a' => 'Hayır. Oluşturulan fatura GİB\'de taslak olarak durur. Belgeler listesinden SMS ile onayladığınızda kesinleşir.'],
        ['q' => 'Onaylanmış faturayı silebilir miyim?', 'a' => 'Onaylanmış fatura silinemez. Alıcıya iptal talebi gönderebilirsiniz; alıcı kabul ederse fatura iptal edilir.'],
        ['q' => '2027\'de kâğıt fatura kesmeye devam edebilir miyim?', 'a' => 'Hayır. 589 Sıra No.lu VUK Genel Tebliği\'ne göre işletme hesabı esasına göre defter tutanlar ve basit usul mükellefleri 1.1.2026–31.12.2026 tarihli faturalarda vergiler dahil 3.000 TL\'ye kadar kâğıt fatura kullanabiliyordu; 1.1.2027 ve sonrası tarihli faturaların tamamı e-Arşiv olarak düzenlenir. Bilanço esasında kâğıt fatura 1.1.2026\'dan beri kullanılamaz.'],
        ['q' => 'Faturayı PDF olarak nasıl indiririm?', 'a' => 'Belgeler listesinde "Görüntüle"yi açın ve "Yazdır / PDF" düğmesine basın. Tarayıcının yazdırma penceresinde "PDF olarak kaydet"i seçin.'],
        ['q' => 'Belge listesinde neden en fazla 7 gün sorgulanabiliyor?', 'a' => 'GİB portalı tek sorguda bir haftadan uzun aralığa izin vermiyor; aralık ayrıca aynı ay içinde olmalı.'],
    ],
];
