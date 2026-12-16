<?php
declare(strict_types=1);

return [
    'slug' => 'harc-hesaplama',
    'name' => 'Pasaport, Ehliyet, Kimlik ve IMEI Harcı Hesaplama',
    'menu_label' => 'Harç Hesaplama',
    'short_desc' => 'Pasaport, ehliyet ve kimlik kartı bedelleri, yurt dışından getirilen telefonun IMEI kayıt harcı ve yurt dışı çıkış harcı; 2026 tutarları.',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'receipt',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Pasaport, sürücü belgesi ya da kimlik kartı için ödenen paranın tamamı harç değildir; defter, kart ve hizmet bedelleri ayrı kalemlerdir. Yurt dışından getirilen telefonun IMEI kaydı ve yurt dışı çıkış harcı da 2026 tutarlarıyla aynı listede.',
    'content' => <<<'HTML'
<h2>Harç ve değerli kâğıt bedeli farkı</h2>
<p>Pasaport, sürücü belgesi ve kimlik kartı başvurusunda ödenen tutarın tamamı harç değildir. <strong>Harç</strong>, 492 sayılı Harçlar Kanunu'na bağlı tarifelerde gösterilen ve her yıl yeniden değerlemeyle güncellenen kamu alacağıdır. Pasaport defteri, sürücü belgesi kartı ve kimlik kartı ise Hazine'nin bastırdığı <strong>değerli kâğıtlardır</strong>; bunların bedeli harç sayılmaz, ayrı kalem olarak ödenir. Sürücü belgesinde ayrıca vakıf hizmet bedeli alınır. Araç, ödemenin bu üç parçasını ayrı gösterir.</p>

<h2>2026 tutarları</h2>
<h3>Pasaport ((6) sayılı tarife)</h3>
<table>
<thead><tr><th>Süre</th><th>Harç</th><th>Defter bedeli</th><th>Toplam</th></tr></thead>
<tbody>
<tr><td>6 ay</td><td>2.806,50 TL</td><td>1.351,00 TL</td><td>4.157,50 TL</td></tr>
<tr><td>1 yıl</td><td>4.103,00 TL</td><td>1.351,00 TL</td><td>5.454,00 TL</td></tr>
<tr><td>2 yıl</td><td>6.698,50 TL</td><td>1.351,00 TL</td><td>8.049,50 TL</td></tr>
<tr><td>3 yıl</td><td>9.516,00 TL</td><td>1.351,00 TL</td><td>10.867,00 TL</td></tr>
<tr><td>3 yıldan fazla (10 yıl)</td><td>13.410,40 TL</td><td>1.351,00 TL</td><td>14.761,40 TL</td></tr>
</tbody>
</table>
<p>Tarifede 3 yıldan uzun süreli pasaportlar için tek tutar vardır; 4, 5 ya da 10 yıllık pasaportun harcı aynıdır. Hususi (yeşil) pasaport harçtan müstesnadır, yalnızca defter bedeli ödenir.</p>
<h3>Sürücü belgesi ((8) sayılı tarife)</h3>
<table>
<thead><tr><th>Sınıf</th><th>Harç</th><th>Kart bedeli</th><th>Vakıf hizmet bedeli</th><th>Toplam</th></tr></thead>
<tbody>
<tr><td>A, A1, A2, F, H</td><td>2.239,90 TL</td><td>1.690,00 TL</td><td>425,00 TL</td><td>4.354,90 TL</td></tr>
<tr><td>B</td><td>6.754,60 TL</td><td>1.690,00 TL</td><td>425,00 TL</td><td>8.869,60 TL</td></tr>
<tr><td>B1, BE, C, C1, C1E, CE, D, D1, D1E, DE, G, M</td><td>11.271,20 TL</td><td>1.690,00 TL</td><td>425,00 TL</td><td>13.386,20 TL</td></tr>
</tbody>
</table>
<p>Sürücü belgesi harcı bir defaya mahsus alınır: ilk kez belge alırken, yeni sınıf eklerken ve eski tip (kâğıt) belgeyi yenisiyle değiştirirken ödenir. Yeni tip belgenin süresi dolduğunda, kaybolduğunda ya da yıprandığında harç ödenmez; yalnızca kart ve hizmet bedeli (toplam 2.115,00 TL) ödenir.</p>
<h3>Kimlik kartı</h3>
<p>Kimlik kartı için harç alınmaz, kart bedeli ödenir: değiştirme (bilgi değişikliği, süre dolumu, yıpranma), nüfus cüzdanının kaybı ya da doğumun kanuni bildirim süresi (1 ay) dışında bildirilmesi hâlinde 220,00 TL; yeni tip kimlik kartının kaybında 440,00 TL.</p>

<h2>Cep telefonu IMEI kayıt harcı</h2>
<p>Yurt dışından yolcu beraberinde getirilen ya da yurt dışında alınıp getirilen cep telefonunun Türkiye'deki hatlarla kullanılabilmesi için IMEI numarasının kimlik bilgileriyle kaydedilmesi gerekir. Kayıttan önce <strong>kullanım izni harcı</strong> ödenir. Harç 492 sayılı Harçlar Kanunu'na bağlı (8) sayılı tarifenin VIII/1 sırasındadır (6322 sayılı Kanun md. 20 ile eklenmiştir) ve <strong>cihaz başına maktu</strong> alınır; ayrıca değerli kâğıt ya da hizmet bedeli yoktur.</p>
<ul>
<li>2026 tutarı: <strong>54.258,00 TL</strong> (2025'te 45.614,00 TL; Seri No: 98 Harçlar Kanunu Genel Tebliği, artış %18,95).</li>
<li>İki cihaz için: 2 × 54.258,00 = <strong>108.516,00 TL</strong>.</li>
<li>Harç ödenmeden kaydı yapılan ya da kaydı yapılmayan cihaz, Bilgi Teknolojileri ve İletişim Kurumu (BTK) tarafından hatlarla kullanıma kapatılır. Tarife dipnotuna göre süresinde ödenmeyen harcın fazlasıyla ve gecikme zammıyla tahsil edileceği ikincil kaynaklarda aktarılmaktadır; bu oran araçta hesaplanmaz, kesin tutarı vergi dairesinden öğrenin. Geç ödemenin gecikme zammı için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı</a> aracını kullanabilirsiniz.</li>
<li>Kayıt için tanınan süre ve pasaport başına cihaz sınırı BTK ve gümrük düzenlemeleriyle belirlenir; başvurudan önce güncel koşulları kontrol edin. Ticari amaçla getirilen cihazlar bu harca değil gümrük vergilerine tabidir.</li>
</ul>

<h2>Yurt dışı çıkış harcı</h2>
<p>Yurt dışına çıkış harcı Harçlar Kanunu tarifelerinde değil, <strong>5597 sayılı Kanun md. 1</strong>'de düzenlenir. Türkiye'de ikamet eden Türk vatandaşları her çıkışta, çıkıştan önce öder; tutar kişi başınadır. 2026 tutarı <strong>1.250,00 TL</strong>'dir (7524 sayılı Kanunla belirlenen tutar, her yıl yeniden değerleme oranıyla artar; 10 TL'nin altındaki kesirler dikkate alınmaz).</p>
<ul>
<li>Dört kişilik aile, muafiyeti olmayan dört kişi için: 4 × 1.250,00 = <strong>5.000,00 TL</strong>. Araçta "Kişi / belge sayısı" alanına yalnız harç ödeyecek kişileri yazın.</li>
<li>Kanunda sayılan muafiyetler: çıkış tarihinde yurt dışında oturma izni bulunanlar, 7 yaşını doldurmamış olanlar, pasavan ve benzeri belgelerle çıkanlar, ticari sefer yapan taşıtların mürettebatı ve Kuzey Kıbrıs Türk Cumhuriyeti'ne kimlikle çıkanlar (bu muafiyetin kapsamını çıkıştan önce teyit edin). Kanunda öğrenci muafiyeti yoktur.</li>
<li>Yıl başında tutar değişir; 10 Ocak'a kadar yapılan çıkışlarda önceki yılın tutarıyla ödenmiş harç için fark alınmaz.</li>
<li>Tutar Cumhurbaşkanı kararıyla yıl içinde de değiştirilebilir (2025'te 710 TL'den 1.000 TL'ye çıkarıldı). Kesin tutar ödeme ekranında görünür.</li>
</ul>

<h2>Örnek hesaplama</h2>
<ul>
<li><strong>10 yıllık pasaport:</strong> harç 13.410,40 TL + defter bedeli 1.351,00 TL = <strong>14.761,40 TL</strong>. Aynı başvuruyu üç kişi yapıyorsa 3 × 14.761,40 = 44.284,20 TL.</li>
<li><strong>B sınıfı ilk ehliyet:</strong> harç 6.754,60 TL + kart bedeli 1.690,00 TL + vakıf hizmet bedeli 425,00 TL = <strong>8.869,60 TL</strong>.</li>
<li><strong>Yurt dışından getirilen telefon:</strong> 1 cihaz için IMEI kayıt harcı <strong>54.258,00 TL</strong>; değerli kâğıt ya da hizmet bedeli eklenmez.</li>
<li><strong>Öğrenci pasaportu:</strong> öğrenim gören ve 25 yaşını doldurmamış kişiye verilen pasaport harçtan müstesnadır; yalnızca 1.351,00 TL defter bedeli ödenir.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Harçtan müstesna pasaportlar Harçlar Kanunu md. 85'te sayılmıştır (ör. diplomatik, hususi ve hizmet pasaportları, yurt dışında öğrenim görecekler, tahsilde olup 25 yaşını doldurmamış olanlar). Muafiyet yalnız harç içindir; defter bedeli ödenir.</li>
<li>Pasaport süresi uzatımı da aynı tutarda harca tabidir.</li>
<li>Sürücü belgesinin vize işlemlerinde sınıf harcının dörtte biri alınır; uluslararası sürücü belgesi harcı ayrıdır. Bu işlemler araçta yer almaz.</li>
<li>Ödeme randevudan önce yapılmalı ve dekont başvuruda yanınızda bulunmalıdır. Tutarlar her yıl ocak ayında değişir; ödeme tarihindeki tutar geçerlidir.</li>
<li>Kalan süreler, kişi sayıları ve muafiyetler beyana dayanır; araç, girdiğiniz bilgilere göre bilgilendirme amaçlı hesap yapar. Kesin tutar ödeme kanalında (vergi dairesi, banka, e-Devlet ya da Dijital Vergi Dairesi) görünür.</li>
<li>Diğer harç ve vergiler için <a href="/araclar/tapu-harci-hesaplama">tapu harcı</a> ve <a href="/araclar/noter-ucreti-hesaplama">noter ücreti</a> araçlarını kullanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 83–94 ve (6) sayılı tarife I (pasaport harçları), md. 85 (istisnalar), (8) sayılı tarife II ve IV (sürücü belgesi ve vize harçları), VIII/1 (yolcu beraberinde getirilen cep telefonu kullanım izni harcı; 6322 sayılı Kanun md. 20); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5597&amp;MevzuatTur=1&amp;MevzuatTertip=5">5597 sayılı Yurt Dışına Çıkış Harcı Hakkında Kanun</a> md. 1 (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7524&amp;MevzuatTur=1&amp;MevzuatTertip=5">7524 sayılı Kanun</a> md. 51 ile değişik, <a href="https://www.resmigazete.gov.tr/eskiler/2024/08/20240802.htm">RG 02.08.2024</a>) ve Yurt Dışına Çıkış Harcı Uygulama Genel Tebliğinde Değişiklik Yapılmasına Dair Tebliğ (Seri No: 1, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">RG 31.12.2025, 5. mükerrer</a>); 2026 tutarları Harçlar Kanunu Genel Tebliği (Seri No: 98, RG 31.12.2025, 5. mükerrer) ile %18,95 artırılmıştır. Değerli kâğıt ve hizmet bedelleri Nüfus ve Vatandaşlık İşleri Genel Müdürlüğünün 01.01.2026 tarihli bedel tablosundan alınmıştır. Son kontrol tarihi 02.12.2026. 2027 tutarları yayımlandığında güncellenecektir.</p>
HTML,
    'faq' => [
        ['q' => '2026\'da 10 yıllık pasaport ne kadar?', 'a' => 'Harç 13.410,40 TL, defter bedeli 1.351,00 TL olmak üzere toplam 14.761,40 TL\'dir. 3 yıldan uzun süreli tüm pasaportlarda harç aynıdır.'],
        ['q' => 'B sınıfı ehliyet harcı ne kadar?', 'a' => '2026\'da B sınıfı sürücü belgesi harcı 6.754,60 TL\'dir. Buna 1.690,00 TL kart bedeli ve 425,00 TL vakıf hizmet bedeli eklenince toplam 8.869,60 TL ödenir.'],
        ['q' => 'Ehliyet yenilerken harç ödenir mi?', 'a' => 'Yeni tip sürücü belgesi yenilenirken (süre dolumu, kayıp, yıpranma) harç ödenmez; yalnızca kart bedeli ve vakıf hizmet bedeli, toplam 2.115,00 TL ödenir. Eski tip belgenin yenisiyle değiştirilmesinde ise sınıf harcı alınır.'],
        ['q' => 'Kimlik kartı kaybedilirse ne kadar ödenir?', 'a' => 'Yeni tip kimlik kartının kaybında 440,00 TL kart bedeli ödenir. Değiştirme veya nüfus cüzdanının kaybı hâlinde bedel 220,00 TL\'dir. Kimlik kartı için harç alınmaz.'],
        ['q' => '2026\'da yurt dışından getirilen telefonun IMEI kayıt harcı ne kadar?', 'a' => 'Cihaz başına 54.258,00 TL\'dir (492 sayılı Harçlar Kanunu (8) sayılı tarife VIII/1). İki telefon için 108.516,00 TL ödenir. Harç kayıttan önce vergi dairesine, bankaya ya da e-Devlet üzerinden ödenir.'],
        ['q' => 'IMEI kayıt harcı ödenmezse ne olur?', 'a' => 'Harcı ödenmeyen ve kaydı yapılmayan cihaz BTK tarafından Türkiye\'deki hatlarla kullanıma kapatılır. Süresinde ödenmeyen harcın fazlasıyla ve gecikme zammıyla tahsil edileceği aktarılmaktadır; kesin tutarı vergi dairesinden öğrenin.'],
        ['q' => '2026 yurt dışı çıkış harcı ne kadar?', 'a' => 'Kişi başına ve her çıkışta 1.250,00 TL\'dir (5597 sayılı Kanun md. 1). Muafiyeti olmayan dört kişilik bir aile 5.000,00 TL öder.'],
        ['q' => 'Yurt dışı çıkış harcından kimler muaftır?', 'a' => 'Çıkış tarihinde yurt dışında oturma izni olanlar, 7 yaşını doldurmamış çocuklar, pasavan ve benzeri belgelerle çıkanlar ve ticari sefer yapan taşıt mürettebatı muaftır. Kanunda öğrenci muafiyeti bulunmaz.'],
        ['q' => 'Pasaport defter bedeli harç mıdır?', 'a' => 'Hayır. Defter bedeli Hazine değerli kâğıt bedelidir; harçtan muaf olan kişiler de defter bedelini öder. 2026\'da 1.351,00 TL\'dir.'],
    ],
    'settings' => [
        ['harc_pasaport', '{"6ay":2806.50,"1yil":4103.00,"2yil":6698.50,"3yil":9516.00,"3yilfazla":13410.40}', 'Pasaport harçları — JSON süre: TL (492 s. HK (6) s. tarife I/1; 6 ay, 1, 2, 3 yıl, 3 yıldan fazla).', 90],
        ['harc_pasaport_defter', '1351', 'Pasaport defter bedeli (TL, Hazine değerli kâğıt bedeli; harç değildir)', 90],
        ['harc_surucu', '{"A":2239.90,"B":6754.60,"diger":11271.20}', 'Sürücü belgesi harçları — JSON (8) s. tarife II: A (A1, A2, F, H dahil), B, diğer sınıflar (TL).', 90],
        ['harc_surucu_kart', '1690', 'Sürücü belgesi kart (değerli kâğıt) bedeli (TL)', 90],
        ['harc_surucu_vakif', '425', 'Sürücü belgesi vakıf hizmet bedeli (TL)', 90],
        ['harc_imei', '54258', 'Yolcu beraberinde getirilen cep telefonu (IMEI) kayıt harcı, cihaz başına (TL; 492 s. HK (8) s. tarife VIII/1)', 90],
        ['harc_yurtdisi_cikis', '1250', 'Yurt dışı çıkış harcı, kişi başına her çıkışta (TL; 5597 s.K. md. 1)', 90],
        ['harc_kimlik', '{"degistirme":220,"kayip":440}', 'Kimlik kartı bedeli — JSON: değiştirme/nüfus cüzdanı kaybı/geç doğum ve yeni kimlik kaybı (TL; harç değildir).', 90],
    ],
];
