<?php
declare(strict_types=1);

// Migration 0143 öncesi varsayılan metinler (dondurulmuş): sadeleştirmenin sayı, bağlantı, formül ve SSS kaybetmediğini test denetler
// (dev/tests/_sayfa_fotograflari.php); 0143 özetleri bu metinlerin sha256 değeridir. Elle değiştirilmez.
return [
    'kdv-hesaplama' => '<h2>KDV nasıl hesaplanır?</h2>
<p>Katma değer vergisi, mal ve hizmet bedeline (matraha) oran uygulanarak bulunur. Elinizdeki tutarın KDV hariç mi dahil mi olduğuna göre iki farklı formül kullanılır. KDV hariç tutarda vergi doğrudan matrahın yüzdesidir. KDV dahil tutarda ise vergi zaten fiyatın içindedir; önce matrah ayrıştırılır, KDV aradaki farktır.</p>
<ol>
<li>Tutarın KDV hariç mi dahil mi olduğunu seçin. Teklif ve sözleşmelerde genellikle "+ KDV" yazan tutar KDV hariçtir; perakende etiket fiyatı ise KDV dahildir.</li>
<li>Mal ya da hizmetin tabi olduğu oranı (%1, %10 veya %20) seçin.</li>
<li>Araç matrahı, KDV tutarını ve genel toplamı kuruşa yuvarlanmış olarak gösterir.</li>
</ol>

<h2>KDV dahil ve KDV hariç tutarda formül</h2>
<table>
<thead><tr><th>Girdiğiniz tutar</th><th>Matrah</th><th>KDV</th></tr></thead>
<tbody>
<tr><td>KDV hariç</td><td>Tutar</td><td>Tutar × Oran / 100</td></tr>
<tr><td>KDV dahil</td><td>Tutar / (1 + Oran / 100)</td><td>Tutar − Matrah</td></tr>
</tbody>
</table>
<p>Genel toplam her iki durumda da <code>Matrah + KDV</code> olarak bulunur. %20 oranda KDV dahil tutar 1,20\'ye, %10 oranda 1,10\'a, %1 oranda 1,01\'e bölünür.</p>

<h2>KDV oranlarına göre örnek tutarlar</h2>
<p>KDV hariç 10.000,00 TL\'ye %20 KDV eklenirken KDV = 10.000,00 × 20 / 100 = <strong>2.000,00 TL</strong>; genel toplam 12.000,00 TL.</p>
<p>KDV dahil 12.000,00 TL\'nin içindeki %20 KDV ayrılırken Matrah = 12.000,00 / 1,20 = <strong>10.000,00 TL</strong>; KDV = 2.000,00 TL.</p>
<p>Aynı 25.000,00 TL tutarın üç oranda KDV hariç ve KDV dahil kabul edilmesi durumundaki sonuçlar:</p>
<table>
<thead><tr><th>Oran</th><th>KDV hariç 25.000 TL: KDV / toplam</th><th>KDV dahil 25.000 TL: matrah / KDV</th></tr></thead>
<tbody>
<tr><td>%1</td><td>250,00 TL / 25.250,00 TL</td><td>24.752,48 TL / 247,52 TL</td></tr>
<tr><td>%10</td><td>2.500,00 TL / 27.500,00 TL</td><td>22.727,27 TL / 2.272,73 TL</td></tr>
<tr><td>%20</td><td>5.000,00 TL / 30.000,00 TL</td><td>20.833,33 TL / 4.166,67 TL</td></tr>
</tbody>
</table>
<p>İskontolu satışta liste fiyatı 40.000,00 TL olan bir malda faturada %10 iskonto gösterilirse matrah 36.000,00 TL olur. KDV 36.000,00 × 20 / 100 = 7.200,00 TL, genel toplam 43.200,00 TL\'dir. KDV, iskonto düşülmeden önceki 40.000 TL üzerinden hesaplanmaz.</p>

<h2>Güncel KDV oranları</h2>
<table>
<thead><tr><th>Oran</th><th>Kapsam</th></tr></thead>
<tbody>
<tr><td>%20</td><td>Genel oran (çoğu mal ve hizmet)</td></tr>
<tr><td>%10</td><td>Bazı gıda ürünleri, tekstil, lokanta hizmetleri gibi (II) sayılı listedekiler</td></tr>
<tr><td>%1</td><td>Temel gıda maddeleri, bazı tarım ürünleri gibi (I) sayılı listedekiler</td></tr>
</tbody>
</table>
<p>Oranlar 3065 sayılı KDV Kanunu\'nun 28. maddesine dayanarak Cumhurbaşkanı Kararı ile belirlenir. Faturanızda kullanacağınız oranı ürün veya hizmetin listesine göre kontrol edin. Aynı faturada farklı oranlı kalemler varsa her kalemin KDV\'si ayrı hesaplanır ve faturada oranlara göre ayrı gösterilir. Örneğin lokantada verilen yemek hizmeti %10, ekmek ve un gibi temel gıdalar %1, danışmanlık ve yazılım hizmetleri %20 oranına tabidir. KDV dahil satış fiyatı kâr oranıyla birlikte <a href="/araclar/kar-marji-hesaplama">kâr marjı hesaplama</a> sayfasında belirlenir.</p>

<h2>Ödenecek KDV nasıl bulunur?</h2>
<p>Satış faturasında gösterilen KDV satıcı için <strong>hesaplanan KDV</strong>, alış faturasındaki KDV ise alıcı için <strong>indirilecek KDV</strong>dir. Mükellef, dönem içinde hesapladığı KDV\'den, belgelendirdiği alışlarındaki KDV\'yi indirir (KDV Kanunu md. 29); fark pozitifse ödenecek, negatifse devreden KDV olur. Örneğin ay içinde 2.000,00 TL hesaplanan, 1.250,00 TL indirilecek KDV\'si olan bir işletme 750,00 TL KDV öder. Beyan, vergilendirme dönemini izleyen ayın 28. günü akşamına kadar 1 No.lu KDV Beyannamesi ile yapılır.</p>

<h2>İskontolu ya da çok kalemli faturada KDV</h2>
<ul>
<li>İskonto varsa KDV, iskonto düşüldükten sonraki tutar üzerinden hesaplanır.</li>
<li>Tevkifatlı işlemlerde KDV\'nin bir kısmını alıcı beyan eder; bunun için <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplamasını</a> kullanın.</li>
<li>Yalnızca genel toplamı ve toplam KDV\'si bilinen, iki farklı oranlı satışlarda (ör. Z raporu) her oranın matrahı <a href="/araclar/iki-bilinmeyenli-kdv-matrah-hesaplama">iki bilinmeyenli KDV matrah hesaplamasıyla</a> ayrılır.</li>
<li>Kuruş farklarında faturadaki satır bazlı yuvarlama esas alınır. Çok kalemli faturada her satırın KDV\'si ayrı yuvarlandığı için toplam, tek seferde hesaplanan tutardan birkaç kuruş farklı olabilir.</li>
<li>Fatura tutarının yazıyla karşılığını <a href="/araclar/tutari-yaziya-cevirme">tutarı yazıya çevirme</a> verir.</li>
<li>Faturayı kâğıt mı, e-Arşiv mi, e-Fatura mı düzenlemeniz gerektiği ayrı bir konudur; güncel kurallar için <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> sayfasına bakın.</li>
</ul>

<p>Fiyat listesindeki bütün kalemlerin KDV\'si tek seferde <a href="/araclar/toplu-kdv-hesaplama">toplu KDV hesaplama</a> ile çıkar.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 20 (matrah), md. 24 (matraha dahil olan unsurlar), md. 25 (matraha dahil olmayan unsurlar, iskontolar), md. 28 (oranlar), md. 29 (indirim) ve md. 41 (beyan süresi).</p>',
    'kidem-tazminati-hesaplama' => '<h2>Kıdem tazminatı nasıl hesaplanır?</h2>
<p>Kıdem tazminatı, aynı işverene bağlı olarak en az bir yıl çalışmış işçiye, iş sözleşmesi kanunda sayılan nedenlerden biriyle sona erdiğinde her tam hizmet yılı için ödenen <strong>30 günlük ücret</strong> tutarıdır. Bir yıldan artan aylar ve günler için de oranlı ödeme yapılır. Hesap üç adımdan oluşur: hizmet süresinin bulunması, hesaba esas ücretin belirlenmesi ve damga vergisinin düşülmesi.</p>
<ol>
<li>Hizmet süresi, işe giriş gününden işten çıkış gününe kadar (iki gün de dahil) geçen süre olarak yıl, ay ve gün cinsinden bulunur.</li>
<li>Giydirilmiş ücret için son aylık brüt ücrete; yemek, yol, düzenli prim, ikramiyenin aylık karşılığı gibi sürekli ve düzenli ödenen para veya para ile ölçülebilen menfaatler eklenir. Fazla mesai gibi arızi ödemeler eklenmez. Yalnız net maaşınızı biliyorsanız brütü <a href="/araclar/netten-brute-maas-hesaplama">netten brüte maaş hesaplama</a> ile bulun.</li>
<li>Giydirilmiş ücret, çıkış tarihinde geçerli kıdem tazminatı tavanını aşıyorsa hesapta tavan kullanılır.</li>
</ol>

<h2>Kıdem tazminatı formülü ve 2026 tavanı</h2>
<p><code>Brüt kıdem tazminatı = min(giydirilmiş ücret, tavan) × (yıl + ay / 12 + gün / 365)</code></p>
<p><code>Net kıdem tazminatı = brüt − brüt × binde 7,59 (damga vergisi)</code></p>
<p>Kıdem tazminatı gelir vergisinden istisnadır ve SGK primine tabi değildir; bu nedenle yalnızca damga vergisi kesilir. 2026 yılında tavan 01.01–30.06.2026 arasındaki çıkışlarda <strong>64.948,77 TL</strong>, 01.07–31.12.2026 arasındaki çıkışlarda <strong>73.729,87 TL</strong>\'dir. Tavan, çıkış tarihine göre seçilir; işe giriş tarihi önemli değildir. 2024\'ten bu yana bütün dönemlerin tutarı <a href="/oranlar/kidem-tazminati-tavani">kıdem tazminatı tavanı tarihçesi</a> sayfasındadır. İstisna: Yargıtay\'a göre işveren bildirim süresi vermeden feshetmişse (ihbar tazminatı ödenmemiş olsa da) işçi, bildirim süresi içinde yürürlüğe giren tavandan ve ücret artışından yararlanır (Yargıtay 9. HD 1998/4280 E., 1998/6443 K.; 9. HD 2025/1599 E., 2025/5178 K.); bu durumda tavanı gelişmiş ayarlardan elle girin.</p>

<h2>Hak kazanma koşulları</h2>
<ul>
<li>İşverenin, ahlak ve iyi niyet kurallarına aykırılık (İş Kanunu 25/II) dışındaki bir nedenle sözleşmeyi feshetmesi,</li>
<li>İşçinin haklı nedenle (İş Kanunu md. 24) sözleşmeyi feshetmesi,</li>
<li>Muvazzaf askerlik, emeklilik ya da emeklilik için gereken sigortalılık süresi ve prim gün şartını doldurup SGK\'dan alınan yazıyla ayrılma,</li>
<li>Kadın işçinin evlendiği tarihten itibaren bir yıl içinde kendi isteğiyle ayrılması,</li>
<li>İşçinin ölümü (tazminat yasal mirasçılara ödenir).</li>
</ul>
<p>Haklı bir neden olmadan istifa eden ya da 25/II kapsamında işten çıkarılan işçi kıdem tazminatı alamaz. Hesaplayıcı, seçtiğiniz çıkış nedenine ve bir yıl şartına göre hak kazanılıp kazanılmadığını ayrıca gösterir. Çıkış nedeninin SGK bildirgesindeki karşılığı <a href="/araclar/sgk-isten-cikis-kodlari">SGK işten çıkış kodları</a> listesindedir.</p>

<h2>Örnek: 48.000 TL giydirilmiş ücret, 8 yıl 6 ay hizmet</h2>
<p>15.03.2018\'de işe başlayan, 20.09.2026\'da işveren tarafından çıkarılan bir çalışanın son brüt ücreti 45.000 TL, düzenli ek ödemeleri aylık 3.000 TL olsun. Hizmet süresi 8 yıl 6 ay 6 gündür; giydirilmiş ücret 48.000 TL, tavanın (73.729,87 TL) altında kaldığı için doğrudan kullanılır.</p>
<table>
<tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr>
<tr><td>Çarpan</td><td>8 + 6/12 + 6/365</td><td>8,516438</td></tr>
<tr><td>Brüt kıdem tazminatı</td><td>48.000 × 8,516438</td><td>408.789,04 TL</td></tr>
<tr><td>Damga vergisi</td><td>408.789,04 × 0,00759</td><td>3.102,71 TL</td></tr>
<tr><td>Net kıdem tazminatı</td><td>408.789,04 − 3.102,71</td><td>405.686,33 TL</td></tr>
</table>
<p>Aynı çalışana 12 gün kullanılmamış izin ücreti ödendiğini ve yıl içi kümülatif gelir vergisi matrahının 344.250 TL olduğunu varsayalım. Sekiz haftalık <a href="/araclar/ihbar-tazminati-hesaplama">ihbar tazminatı</a> 48.000 / 30 × 56 = 89.600 TL brüt; gelir vergisi 20.289,50 TL, damga vergisi 680,06 TL kesilerek net 68.630,44 TL olur. İzin ücreti 45.000 / 30 × 12 = 18.000 TL brüttür. İhbar tazminatı kümülatif matraha önce eklendiği için izin ücreti %27 dilimine düşer; 2.700 TL SGK işçi ve işsizlik payı, 4.131 TL gelir vergisi ve 136,62 TL damga vergisi düşülünce net 11.032,38 TL kalır. Üç kalemin toplam neti 485.349,15 TL\'dir.</p>
<p>Çıkış ayının kıst maaşı da eklenince işçinin bütün alacakları kesintileriyle birlikte <a href="/araclar/isten-cikis-hesaplama">işten çıkış hesaplama</a> sayfasında tek tabloda toplanır.</p>

<h2>Sonucu değiştiren ayrıntılar: izin ücreti, ihbar, eski tavan</h2>
<ul>
<li>Kullanılmamış <a href="/araclar/yillik-izin-hesaplama">yıllık izin</a> ücreti giydirilmiş değil çıplak brüt ücretle hesaplanır ve SGK primine tabidir; ihbar tazminatından SGK primi kesilmez.</li>
<li>İzin ücreti fesih ayının kazancı sayılır ve SGK kesintisi o ayın prime esas kazanç üst sınırını aşamaz. Üst sınır günlüktür (5510 sayılı Kanun md. 82): çıkış ayının prim günü × günlük üst sınır (asgari ücretin 30\'da birinin 9 katı; güncel tutar formdaki prim günü alanının altında gösterilir). Ayın 10\'unda ayrılan işçide sınır 10 günlüktür, aylık tavan değil. Prim günü alanı boşsa çıkış tarihindeki ayın günü (ay sonunda 30) alınır. Çıkış ayında izin ücreti dışında bildirilen prime esas kazancı (ör. son ayın kıst ücreti) ilgili alana girerseniz hesaplayıcı izin ücretinin SGK matrahını bu sınırın kalan kısmıyla sınırlar.</li>
<li>İhbar tazminatı yalnızca işveren bildirim süresi vermeden ve bu sürenin ücretini peşin ödemeden feshettiğinde işçiye ödenir. Bildirim süresi çalıştırılarak kullandırıldıysa ya da fesih 25/I, 25/III veya 25/IV\'e (sağlık, zorlayıcı neden, gözaltı) dayanıyorsa kıdem tazminatı doğar, ihbar tazminatı doğmaz; hesaplayıcı bu nedenlerde ihbar tutarını sıfır alır.</li>
<li>Kanun metni 1,5 yıl sınırında hem 4 hem 6 haftalık okumaya elverişlidir; araç hizmet süresi tam 1,5 yıl olan işçide ihbar süresini 6 hafta uygular, 4 hafta da savunulabilir.</li>
<li>Kümülatif matraha çıkış ayının normal ücretini de ekleyin. Asgari ücret gelir ve damga vergisi istisnasının çıkış ayındaki normal ücrette tamamen kullanıldığı varsayılır. GİB özelgesine göre o ayın istisnasından artan kısım ihbar tazminatına uygulanabilir; artan istisna varsa gerçek vergi daha düşük olur.</li>
<li>01.01.2024 ve sonrasındaki çıkışlarda tavan çıkış tarihine göre kendiliğinden seçilir. 2024\'ten önceki bir çıkış için o dönemin tavanını gelişmiş ayarlardan elle girin; girilmezse sitede geçerli yılın Ocak tavanı kullanılır ve uyarı gösterilir. Yeni dönemin tavanı henüz açıklanmamışsa son açıklanan tavan kullanılır; yeni tutar açıklanınca sonuç değişebilir.</li>
<li>Kısmi süreli çalışma, aynı işverenin farklı işyerlerindeki hizmetler ve önceki kıdem ödemeleri hesabı değiştirebilir.</li>
</ul>

<p>İşverenler bilanço tarihindeki kıdem yükümlülüğünü <a href="/araclar/kidem-tazminati-karsiligi-hesaplama">kıdem tazminatı karşılığı hesaplama</a> aracıyla hesaplayabilir.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1475&amp;MevzuatTur=1&amp;MevzuatTertip=5">1475 sayılı İş Kanunu</a> md. 14 (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı Kanun</a>\'un geçici 6. maddesiyle yürürlükte), 4857 sayılı İş Kanunu md. 17, 24, 25 ve 59, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">Gelir Vergisi Kanunu</a> md. 25/7 ve <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>\'na ekli (1) sayılı tablo. İzin ücretinin kesintilerinde kullanılan 2026 tutarları: asgari ücret Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>), gelir vergisi tarifesi 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>). 2026 tavanları Hazine ve Maliye Bakanlığı\'nın 06.01.2026 tarihli (Sıra No: 1) ve 02.07.2026 tarihli (Sıra No: 5) mali ve sosyal haklar genelgeleriyle ilan edilmiştir. Ücret makbuzlarında damga vergisi oranı binde 7,59\'dur (488 sayılı Kanun\'a ekli (1) sayılı tablo, IV/1-b). İzin ücretinde SGK işçi payı %14 ve işsizlik sigortası işçi payı %1 uygulanır; prime esas kazanç üst sınırı <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 82\'ye göre günlük olarak (prim günü × günlük üst sınır) uygulanır. Kaynak ve kontrol tarihi 22.11.2026: alomaliye.com\'da yayımlanan genelge metinleri, PwC Türkiye Vergi Bülteni 2026/05, KPMG damga vergisi oranları tablosu, mevzuat.gov.tr\'deki 1475 ve 4857 sayılı Kanun metinleri.</p>',
    'maas-hesaplama' => '<h2>Brütten nete maaş nasıl hesaplanır?</h2>
<p>Net ücret, iş sözleşmesindeki brüt ücretten yasal kesintiler düşülerek bulunur. Kesintilerin bir kısmı her ay aynı kalırken gelir vergisi yıl başından itibaren biriken (kümülatif) matraha göre hesaplandığı için aynı brüt ücrete rağmen net maaş yılın ikinci yarısında genellikle azalır. Bu nedenle araç tek bir ay yerine Ocak–Aralık arasındaki 12 ayın bordrosunu birlikte gösterir.</p>
<table>
<thead><tr><th>Bordro kalemi</th><th>Nasıl bulunur?</th></tr></thead>
<tbody>
<tr><td>SGK primi işçi payı</td><td>SGK matrahının %14\'ü. Matrah brüt ücrettir; ancak SGK tavanını (brüt asgari ücretin 9 katı) aşan kısım prime tabi değildir.</td></tr>
<tr><td>İşsizlik sigortası işçi payı</td><td>SGK matrahının %1\'i.</td></tr>
<tr><td>Gelir vergisi matrahı</td><td>Brüt ücret − SGK işçi payı − işsizlik işçi payı.</td></tr>
<tr><td>Hesaplanan gelir vergisi</td><td>Ücret gelirleri tarifesi kümülatif matraha uygulanır; o ayın vergisi, tarifenin (önceki kümülatif + bu ay) ile önceki kümülatif üzerindeki farkıdır.</td></tr>
<tr><td>Asgari ücret istisnası</td><td>Asgari ücretin o aya düşen gelir vergisi ve damga vergisi kadar tutar, her çalışanın vergisinden düşülür.</td></tr>
<tr><td>Damga vergisi</td><td>Brüt ücretin binde 7,59\'u; asgari ücretin damga vergisi kadarı istisnadır.</td></tr>
</tbody>
</table>

<h2>Net ücret ve işveren maliyeti formülü</h2>
<p><code>Net = Brüt − SGK işçi − İşsizlik işçi − (Hesaplanan GV − GV istisnası) − (Brüt × 0,00759 − Asgari ücret × 0,00759)</code></p>
<p>İşveren maliyeti: <code>Brüt + SGK matrahı × (%21,75 − teşvik puanı) + SGK matrahı × %2</code>. 2026\'da işveren SGK payı %21,75\'tir (MYÖ %12, GSS %7,5, kısa vadeli sigorta kolları %2,25); 7566 sayılı Kanunla MYÖ işveren payı 1 Ocak 2026\'dan itibaren 1 puan artırılmıştır. Her kesinti bordro uygulamasına uygun olarak kuruşa yuvarlanır.</p>

<h2>Asgari ücretten 60.000 TL brüte net maaş örnekleri</h2>
<p>2026 brüt asgari ücreti 33.030,00 TL\'dir. SGK işçi payı 4.624,20 TL, işsizlik işçi payı 330,30 TL\'dir; gelir vergisi matrahı 28.075,50 TL olur. Ocak ayında hesaplanan gelir vergisi 4.211,33 TL, damga vergisi 250,70 TL\'dir ve ikisi de asgari ücret istisnasıyla tamamen silinir. Net ücret <strong>28.075,50 TL</strong> olur.</p>
<p>60.000 TL brüt ücretin Ocak bordrosu:</p>
<table>
<tr><th>Kalem</th><th>Tutar (TL)</th></tr>
<tr><td>SGK işçi payı (%14)</td><td>8.400,00</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>600,00</td></tr>
<tr><td>Gelir vergisi matrahı</td><td>51.000,00</td></tr>
<tr><td>Hesaplanan gelir vergisi (%15)</td><td>7.650,00</td></tr>
<tr><td>Asgari ücret GV istisnası</td><td>4.211,33</td></tr>
<tr><td>Ödenecek gelir vergisi</td><td>3.438,67</td></tr>
<tr><td>Damga vergisi (455,40 − 250,70)</td><td>204,70</td></tr>
<tr><td><strong>Net ücret</strong></td><td><strong>47.356,63</strong></td></tr>
<tr><td>İşveren maliyeti (imalat, 5 puan teşvikle)</td><td>71.250,00</td></tr>
<tr><td>İşveren maliyeti (imalat dışı, 2 puan teşvikle)</td><td>73.050,00</td></tr>
<tr><td>İşveren maliyeti (teşviksiz)</td><td>74.250,00</td></tr>
</table>
<p>Aynı brüt ücretle kümülatif matrah Nisan ayında 190.000 TL\'yi aşar ve vergi %20 dilimine geçer; net ücret Nisan\'da 46.656,63 TL\'ye, Eylül\'den itibaren (%27 dilimi) 42.640,40 TL\'ye iner.</p>

<h2>Maaş zammı hesaplama: brüt zam netinize ne kadar yansır?</h2>
<p>Brüt maaşa yapılan zam nete aynı oranda yansımaz: zamlı kısımdan SGK ve işsizlik primi, gelir vergisi ve damga vergisi kesilir ve gelir vergisi yıl başından biriken matraha uygulandığı için zamlı kısım daha yüksek dilime girebilir. "Maaş zammı" bölümünde zammı oran (%), tutar (TL) ya da zamlı brüt olarak girin ve zammın geçerli olduğu ayı seçin; araç aynı yıl için zamsız ve zamlı iki bordro hesaplayıp zam ayındaki net farkı, net zam oranını, işveren maliyeti farkını ve yıllık farkı gösterir. Yeni brüt <code>brüt × (1 + oran / 100)</code> ile bulunup kuruşa yuvarlanır.</p>
<table>
<thead><tr><th>Örnek (2026, teşviksiz)</th><th>Zamsız net</th><th>Zamlı net</th><th>Net fark</th></tr></thead>
<tbody>
<tr><td>50.000 TL brüt, %10 zam, Ocak</td><td>40.207,53 TL</td><td>43.782,08 TL</td><td>3.574,55 TL (net %8,89)</td></tr>
<tr><td>50.000 TL brüt, %10 zam, Temmuz</td><td>38.408,95 TL</td><td>41.771,00 TL</td><td>3.362,05 TL (net %8,75)</td></tr>
<tr><td>33.030 TL (asgari ücret), %20 zam, Ocak</td><td>28.075,50 TL</td><td>32.798,20 TL</td><td>4.722,70 TL (net %16,82)</td></tr>
<tr><td>100.000 TL brüt, %25 zam, Ocak</td><td>—</td><td>—</td><td>Ocak 17.872,75 TL; Aralık 15.322,75 TL</td></tr>
</tbody>
</table>
<p>Ocak\'taki %10 zamda 5.000 TL\'lik brüt artışın 3.574,55 TL\'si nete, 1.425,45 TL\'si kesintilere gider; yıllık net fark 36.774,60 TL, işverenin aylık maliyet farkı 6.187,50 TL\'dir. Aynı zam Temmuz\'da yapılırsa net fark daha küçüktür, çünkü yıl ortasında kümülatif matrah daha yüksek dilimdedir. Bu yüzden araç tek bir sayı yerine aylık fark tablosu da verir. Asgari ücretli çalışanın zammında asgari ücret kadar kısım vergiden istisna kalır, yalnız zamlı kısım vergilenir. Fiyat ve tutarlara genel yüzde zam <a href="/araclar/zam-hesaplama">Zam Hesaplama</a> ile, hedeflenen netin brütü <a href="/araclar/netten-brute-maas-hesaplama">netten brüte</a> hesabıyla bulunur.</p>
<h2>Hesap hangi varsayımlarla yapılır?</h2>
<ul>
<li>Hesap, çalışanın yıl başından itibaren aynı işyerinde tam ay çalıştığını varsayar. Yıl içinde işe girenlerde önceki işverendeki matrah bilinmiyorsa kümülatif sıfırdan başlar.</li>
<li>Asgari ücret istisnası ayın sırasına göre değişir: asgari ücretin kendi kümülatif matrahı Temmuz\'da %20 dilimine geçtiği için istisna Ocak–Haziran 4.211,33 TL, Temmuz 4.537,75 TL, Ağustos–Aralık 5.615,10 TL\'dir.</li>
<li>Eksik gün, fazla mesai, prim, yemek ve yol yardımı, engellilik indirimi ve bireysel emeklilik kesintisi bu hesaba dâhil değildir.</li>
<li>İşveren SGK payındaki hazine indirimi (5510 md. 81/ı) borçsuzluk gibi şartlara bağlıdır ve 2026\'da sektöre göre ayrılır: imalat sektöründeki işyerlerinde 5 puan, imalat dışı sektörlerde 2 puan. Araç varsayılan olarak imalat dışı (2 puan) hesaplar; işyeri türünü (imalat, imalat dışı ya da teşviksiz) formdan seçin.</li>
<li>Brüt ücret asgari ücretin altındaysa hesap kısmi ay (eksik gün ya da kısmi süreli çalışma) varsayımıyla yapılır. Tam ay çalışan bir sigortalı için SGK prime esas kazanç tabandan, yani brüt asgari ücretten (33.030,00 TL) aşağı olamaz; araç bu durumda uyarı gösterir.</li>
</ul>

<p>Net ücret belliyse brütü <a href="/araclar/netten-brute-maas-hesaplama">netten brüte maaş hesaplama</a> verir. Engellilik indiriminden yararlanan çalışanın vergisi <a href="/araclar/engellilik-indirimi-hesaplama">engelli vergi indirimi hesaplama</a> sayfasında ayrıca düşülür.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 81 ve 82 (prim oranları, teşvik, taban ve tavan), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18 (asgari ücret istisnası), md. 61 ve md. 103 (ücret ve tarife), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> md. 9 ve (2) sayılı tablo. 2026 tarifesi 332 Seri No.lu GV Genel Tebliği ile ilan edilmiştir.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): işveren prim oranları için 7566 sayılı Kanun (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025</a>) ve KPMG Türkiye SGK prim oranları tablosu; hazine indirimi puanları için SGK 2026/1 sayılı Genelge; ücret damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği; asgari ücret istisnasının ödeme ayına göre uygulanması için 319 Seri No.lu GV Genel Tebliği ve GİB Ücret Gelirleri Rehberi.</p>',
    'gecikme-zammi-hesaplama' => '<h2>Gecikme zammı nedir?</h2>
<p>Gecikme zammı, 6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun\'un 51. maddesine göre, amme alacağının ödeme süresi içinde ödenmemesi halinde vadenin bittiği tarihten itibaren uygulanan bir fer\'i alacaktır. Vergi dairesince takip edilen vergi ve harçlarda, belediyelerin vergi, harç ve katılma paylarında bu oran kullanılır; ceza nitelikli alacaklarda kural farklıdır (aşağıda). SGK prim alacaklarında ise 5510 sayılı Kanun md. 88, 6183\'ün 51. maddesini uygulama dışında bırakır; gecikme cezası ve gecikme zammı 5510 md. 89\'a göre hesaplanır. Oranı Cumhurbaşkanı belirler ve zaman içinde değişir; bu nedenle eski bir borcun zammı tek bir oranla değil, her dönemde geçerli olan oranla ayrı ayrı hesaplanır.</p>
<p>Vergi Usul Kanunu\'nun 112. maddesindeki gecikme faizi (ikmalen, re\'sen veya idarece tarh edilen vergilerde) ve VUK md. 371\'deki pişmanlık zammı da aynı aylık oranla hesaplanır. Oran aynı olsa da süre ve ay kesri kuralları farklıdır: örneğin pişmanlık zammında ay kesirleri tam ay sayılır, gecikme faizi ise normal vadeden tarhiyatın tahakkuk tarihine (dava açılmışsa yargı kararının tebliğine) kadar hesaplanır ve ay kesirleri dikkate alınmaz. Bu araç yalnızca 6183 md. 51 gecikme zammını, ay kesrini günlük oranla hesaplayarak bulur; pişmanlık zammı ve gecikme faizi için sitedeki <a href="/araclar/pismanlik-zammi-hesaplama">Pişmanlık Zammı ve Gecikme Faizi Hesaplama</a> aracını kullanın.</p>

<h2>Gecikme zammı nasıl hesaplanır?</h2>
<ol>
<li>Vade tarihini (son ödeme gününü) ve ödemenin yapılacağı tarihi belirleyin. Zam, vadenin ertesi gününden ödeme gününe kadar işler.</li>
<li>Bu süre, oranın değiştiği tarihlerde dönemlere bölünür.</li>
<li>Her dönemde tam aylar aylık oranla, ay kesri olan günler ise günlük oranla çarpılır. Günlük oran, aylık oranın 30\'a bölünmesiyle bulunur ve kesir olarak virgülden sonra 6 haneye yukarı yuvarlanır: aylık %3,2 için 0,032 / 30 = 0,0010666… → 0,001067, yani günlük %0,1067; aylık %3,7 için 0,0012333… → %0,1234; aylık %4,5 için tam olarak %0,15.</li>
<li>Dönem oranları asıl borca uygulanır ve dönem tutarları toplanır.</li>
</ol>

<h2>Kalan günlere günlük oran: aylık oranın 30\'da biri</h2>
<p><code>Dönem zammı = Asıl borç × (tam ay × aylık oran + kalan gün × günlük oran) / 100</code></p>
<p><code>Günlük oran = aylık oran / 30 (kesir olarak virgülden sonra 6 haneye yukarı yuvarlanır)</code></p>
<p>Toplam gecikme zammı, tüm dönem zamlarının toplamıdır. Ay sayımında vade gününden itibaren takvim ayı ilerletilir; 31\'inde başlayan bir süre, 30 çeken aylarda ayın son gününde tamamlanmış sayılır. Araç her dönemin zammını kuruşa yuvarlar ve toplamı bu tutarlardan oluşturur. Günlük oranın yuvarlama kuralı TÜRMOB\'un "Gecikme zammı" pratik bilgi notundaki uygulamaya dayanır.</p>

<h2>Örnek: 10.000 TL vergi borcu iki oran döneminde</h2>
<p>Vadesi 26.03.2025 olan 10.000,00 TL vergi borcunun 15.01.2026 tarihinde ödendiğini varsayalım. Bu süre iki oran dönemine düşer:</p>
<table>
<thead><tr><th>Dönem</th><th>Süre</th><th>Aylık oran</th><th>Uygulanan oran</th><th>Gecikme zammı</th></tr></thead>
<tbody>
<tr><td>27.03.2025 – 12.11.2025</td><td>7 ay 17 gün</td><td>%4,5</td><td>7 × 4,5 + 17 × 0,15 = %34,05</td><td>3.405,00 TL</td></tr>
<tr><td>13.11.2025 – 15.01.2026</td><td>2 ay 3 gün</td><td>%3,7</td><td>2 × 3,7 + 3 × 0,1234 = %7,7702</td><td>777,02 TL</td></tr>
<tr><td colspan="4"><strong>Toplam</strong></td><td><strong>4.182,02 TL</strong></td></tr>
</tbody>
</table>
<p>Borçlunun ödemesi gereken toplam tutar 10.000,00 + 4.182,02 = <strong>14.182,02 TL</strong> olur. Aynı borca tek oranla (%3,7) hesap yapılsaydı zam belirgin biçimde düşük çıkardı; dönemsel ayrım bu yüzden önemlidir.</p>
<h3>27.11.2026 oran değişikliğini içeren örnek</h3>
<p>Vadesi 15.10.2026 olan 10.000,00 TL borç 15.12.2026\'da ödensin. 26.11.2026\'ya kadar %3,7, 27.11.2026\'dan itibaren %3,2 uygulanır:</p>
<table>
<thead><tr><th>Dönem</th><th>Süre</th><th>Aylık oran</th><th>Uygulanan oran</th><th>Gecikme zammı</th></tr></thead>
<tbody>
<tr><td>16.10.2026 – 26.11.2026</td><td>1 ay 11 gün</td><td>%3,7</td><td>3,7 + 11 × 0,1234 = %5,0574</td><td>505,74 TL</td></tr>
<tr><td>27.11.2026 – 15.12.2026</td><td>19 gün</td><td>%3,2</td><td>19 × 0,1067 = %2,0273</td><td>202,73 TL</td></tr>
<tr><td colspan="4"><strong>Toplam</strong></td><td><strong>708,47 TL</strong></td></tr>
</tbody>
</table>
<p>Oran değişmeseydi aynı süre (2 ay) için zam 2 × 3,7 = %7,4, yani 740,00 TL olurdu.</p>

<h2>Alacak türüne göre gecikme zammı</h2>
<p>2464 sayılı Belediye Gelirleri Kanunu md. 98 uyarınca belediyelerin vergi, harç ve katılma paylarının tahsilinde Vergi Usul Kanunu ve 6183 sayılı Kanun uygulanır. Bu yüzden emlak vergisi, çevre temizlik vergisi, ilan ve reklam vergisi ile belediye harçlarında gecikme zammı, vergi dairesi alacaklarıyla aynı oran ve aynı dönem kuralıyla hesaplanır. Araçtaki "Alacak türü" seçimi oran tarihçesini değiştirmez; yalnız 6183 md. 51/3 ve md. 53\'teki farklı kuralları uygular:</p>
<table>
<thead><tr><th>Alacak türü</th><th>Uygulanan kural</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Vergi dairesi alacağı, belediye alacağı</td><td>Tam oran</td><td>6183 md. 51; 2464 md. 98</td></tr>
<tr><td>Vergi ziyaı cezası</td><td>Tam oran</td><td>6183 md. 51/3</td></tr>
<tr><td>Mahkemelerce verilen ceza nitelikli alacak</td><td>Oranın yarısı (günlük oran yarıya indirilmiş aylık orandan)</td><td>6183 md. 51/3</td></tr>
<tr><td>Diğer para cezaları (usulsüzlük, idari para cezası)</td><td>Gecikme zammı uygulanmaz</td><td>6183 md. 51/3</td></tr>
<tr><td>Ecrimisil</td><td>Rızaen ödenmezse 6183\'e göre takip edilir; tam oran</td><td>2886 sayılı Kanun md. 75</td></tr>
<tr><td>Belediye sınırları dışındaki köylerde tahsildarca toplanan alacak</td><td>Süreye bağlı olmayan, tek seferlik %10</td><td>6183 md. 53</td></tr>
</tbody>
</table>
<p>Belediyenin 10.000,00 TL\'lik emlak vergisi birinci taksitinin son günü 31.05.2026 Pazar olduğundan süre 01.06.2026 Pazartesi biter; borç 15.12.2026\'da ödensin. 02.06–26.11.2026 arasındaki 5 ay 25 gün %3,7 oranıyla (5 × 3,7 + 25 × 0,1234 = %21,585) 2.158,50 TL; 27.11–15.12.2026 arasındaki 19 gün %3,2 oranıyla (19 × 0,1067 = %2,0273) 202,73 TL; toplam <strong>2.361,23 TL</strong>. Bu sonuç "ilk iş gününe kaydır" kutusu işaretliyken çıkar; kutu boşsa vade 31.05.2026 sayılır ve zam 2.373,57 TL olur. Vadesi 30.11.2026 Pazartesi olan 2.500,00 TL\'lik ikinci taksit 30.01.2027\'de ödenirse 2 tam ay × %3,2 = %6,4, yani <strong>160,00 TL</strong> zam çıkar.</p>
<p>Aynı 10.000,00 TL ve aynı tarihler mahkemelerce verilen ceza nitelikli bir alacağa aitse oran yarıya iner: günlük oranlar %0,0617 ve %0,0534 olur, zam 1.079,25 + 101,46 = <strong>1.180,71 TL</strong>. Yarım oranda günlük oranın yarıya indirilmiş aylık orandan bulunması uygulamaya dayanır; tutarı ilgili tahsil dairesinden teyit edin.</p>
<p>Köylerde tahsildarca toplanan 1.000,00 TL\'lik alacakta ise süre ne olursa olsun zam tek seferlik %10, yani <strong>100,00 TL</strong>\'dir.</p>
<p>Kapsam dışı kalanlar: belediyenin kira alacağı özel hukuk alacağıdır, sözleşmedeki ya da kanuni faiz uygulanır (<a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a>). SGK prim borçlarında 5510 md. 89 rejimi geçerlidir. Su ücreti gecikmesi belediye ya da su idaresinin tarifesine bağlıdır. Trafik idari para cezalarında gecikme zammı yerine 5326 sayılı Kanun md. 17\'deki artırım kuralı uygulanır. Emlak vergisi taksitlerinin tutarı <a href="/araclar/emlak-vergisi-hesaplama">emlak vergisi hesaplama</a> sayfasında. Vade olarak girdiğiniz tarih, "ilk iş gününe kaydır" kutusu işaretlenmedikçe olduğu gibi kullanılır.</p>

<h2>Güncel oran ve tarihçe</h2>
<p>Bugün yürürlükteki gecikme zammı oranı: her ay için <strong>%{{deger:gecikme_zammi_aylik}}</strong> ({{gecikme:baslangic}} tarihinden beri). Son değişiklik: 27.11.2026 tarihinden itibaren oran aylık %3,2 olarak belirlenmiştir (12028 sayılı Cumhurbaşkanı Kararı, Resmî Gazete 27.11.2026, sayı 33443). Önceki oranlar: 13.11.2025\'ten itibaren %3,7; 21.05.2024\'ten itibaren %4,5; 14.11.2023\'ten itibaren %3,5; 21.07.2022\'den itibaren %2,5; 30.12.2019\'dan itibaren %1,6; 02.10.2019\'dan itibaren %2; 01.07.2019\'dan itibaren %2,5; 05.09.2018\'den itibaren %2; 19.10.2010\'dan itibaren %1,4; 19.11.2009\'dan itibaren %1,95. Araçtaki oran tablosu 19.11.2009 öncesi vadeleri kapsamaz.</p>

<h2>Vade tatile denk gelirse ya da borç tecil edilirse</h2>
<ul>
<li>Gecikme zammı asıl alacağa uygulanır. Ceza nitelikli alacaklarda 6183 md. 51/3 kuralı geçerlidir: vergi ziyaı cezasına tam oran, mahkemelerce verilen ceza nitelikli alacaklara oranın yarısı uygulanır, diğer para cezalarına gecikme zammı uygulanmaz. Gecikme zammına yeniden gecikme zammı hesaplanmaması yerleşik uygulamadır; araç zammı yalnız girdiğiniz asıl tutara uygular.</li>
<li>Son ödeme günü hafta sonuna ya da tam gün resmî tatile denk gelirse süre izleyen ilk iş gününün mesai bitiminde sona erer (213 sayılı VUK md. 18/4; 6183 sayılı Kanun md. 8 gereği amme alacaklarındaki sürelerde de uygulanır). Araçta "ilk iş gününe kaydır" kutusunu işaretlerseniz vade bu güne kaydırılır ve zam ertesi günden işler; örneğin 31 Mayıs 2026 Pazar günü biten emlak vergisi taksitinin son günü 1 Haziran 2026\'dır. Arife gibi yarım gün tatiller süreyi uzatmaz. Belediyenin tahsilat sistemindeki tarih esastır.</li>
<li>Kısmi ödemelerde, ödenen kısım önce ilgili dönemin asıl borcuna mahsup edilir; her kısım için ayrı hesap gerekir.</li>
<li>Tecil edilen borçta gecikme zammı tecil tarihine kadar hesaplanır, sonrasında tecil faizi işler.</li>
<li>SGK prim borçlarında gecikme cezası ve gecikme zammı 5510 md. 89\'a göre hesaplanır (5510 md. 88, 6183 md. 51\'i SGK alacaklarında uygulamaz); bu araç 6183 md. 51 oranlarını kullanır, SGK borcunun kesin tutarını SGK hesaplar.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Kanun</a> md. 51 (gecikme zammı) ve md. 53 (köylerde tahsildarca toplanan alacaklar), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2464&amp;MevzuatTur=1&amp;MevzuatTertip=5">2464 sayılı Belediye Gelirleri Kanunu</a> md. 98, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> md. 112 (gecikme faizi), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 89 ve ilgili Cumhurbaşkanı kararları. Oranlar Hazine ve Maliye Bakanlığı yayımlı "tecil faizi ve gecikme zammı oranları" tablosundan ve ilgili Cumhurbaşkanı kararlarından (62, 1266, 1592, 1947, 10556 ve 12028 sayılı) alınmıştır. 12028 sayılı Karar yürürlük tarihi belirtmediğinden Resmî Gazete\'de yayımlandığı 27.11.2026\'dan itibaren uygulanır. Günlük oranın 6 haneye yukarı yuvarlanması: TÜRMOB pratik bilgiler, "Gecikme zammı" (<a href="https://www.turmob.org.tr/arsiv/mbs/pratikBilgiler/Gecikmezamm%C4%B1.pdf" rel="noopener">TÜRMOB gecikme zammı pratik bilgi notu</a>). Kaynak ve kontrol tarihi 02.12.2026. Sonuç bilgilendirme amaçlıdır; kesin tutarı ilgili vergi dairesi veya SGK hesaplar.</p>',
    'emekli-ikramiyesi-hesaplama' => '<h2>Memur emekli ikramiyesi nasıl hesaplanır?</h2>
<p>Emekli ikramiyesi, 5434 sayılı T.C. Emekli Sandığı Kanunu\'nun 89. maddesine göre emekli aylığı bağlanan ya da toptan ödeme yapılan iştirakçiye, <strong>her tam fiili hizmet yılı için</strong> emekli aylığına esas tutarın bir aylığı olarak ödenir. 1 Ekim 2008\'den sonra ilk kez kamu görevine başlayan 4/1-c\'liler için de aynı yöntem 5434 ek madde 82 ile uygulanır. Hesap iki adımdan oluşur: bir yıllık tutarın bulunması ve tam yıl sayısıyla çarpılması.</p>
<ol>
<li><strong>Katsayılar:</strong> Emeklilik tarihinin düştüğü yarıyılın memur aylık katsayısı ve taban aylık katsayısı alınır. Yan ödeme katsayısı ikramiyede kullanılmaz.</li>
<li><strong>Göstergeler:</strong> Derece ve kademeden 657 sayılı Kanun\'un 43. maddesindeki I sayılı cetvelle aylık gösterge bulunur (ör. 1. derece 4. kademe 1500). Ek gösterge kadroya göre eklenir. Kıdem aylığı göstergesi her hizmet yılı için 20, en çok 25 yıl için 500\'dür.</li>
<li><strong>Ek madde 70/b tutarı:</strong> En yüksek devlet memuru aylığının (gösterge 1500 + ek gösterge 8000) aylık katsayıyla çarpımı, memurun kendi ek göstergesine göre belirlenen oranla çarpılır.</li>
<li><strong>Tam yıl:</strong> Tam yıla ulaşmayan ay ve gün ikramiyeye girmez; daha önce ikramiyesi ödenmiş yıllar düşülür.</li>
</ol>

<h2>Formül</h2>
<table>
<thead><tr><th>Unsur</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>1. Aylık gösterge tutarı</td><td>gösterge × aylık katsayı</td></tr>
<tr><td>2. Ek gösterge tutarı</td><td>ek gösterge × aylık katsayı</td></tr>
<tr><td>3. Kıdem aylığı</td><td>min(kıdem yılı, 25) × 20 × aylık katsayı</td></tr>
<tr><td>4. Taban aylık</td><td>1000 × taban aylık katsayısı</td></tr>
<tr><td>5. Ek md. 70/b tutarı</td><td>(1500 + 8000) × aylık katsayı × oran</td></tr>
<tr><td>Bir yıllık tutar</td><td>1 + 2 + 3 + 4 + 5 (kuruşa yuvarlanır)</td></tr>
<tr><td>Brüt ikramiye</td><td>bir yıllık tutar × (tam hizmet yılı − daha önce ikramiye alınan yıl)</td></tr>
</tbody>
</table>
<p>Ek md. 70/b oranları (7417 sayılı Kanunla 15.01.2023\'ten itibaren): ek gösterge 8400 ve üzeri %255; 7800–8399 %215; 7000–7799 %195; 5400–6999 %165; 3600–5399 %145; 2800–3599 %85; diğerleri %55. 2026 katsayıları: 01.01–30.06.2026 aylık 1,387871, taban 22,722793; 01.07–31.12.2026 aylık 1,575512, taban 25,794915. Katsayılar her ocak ve temmuzda yayımlanan genelgeyle, oranlar kanun değiştiğinde güncellenir.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Örnek 1 (en yüksek devlet memuru, Temmuz 2026):</strong> gösterge 1500, ek gösterge 8000, kıdem 500, oran %215. Bir yıllık tutar 2.363,27 + 12.604,10 + 787,76 + 25.794,92 + 32.179,83 = <strong>73.729,87 TL</strong>. Bu tutar Temmuz–Aralık 2026 kıdem tazminatı tavanıyla aynıdır. 30 tam yılda ikramiye 73.729,87 × 30 = <strong>2.211.896,10 TL</strong>.</p>
<p><strong>Örnek 2 (öğretmen, 1/4, ek gösterge 3600, 30 yıl, Temmuz 2026):</strong> oran %145; bir yıllık tutar <strong>56.320,46 TL</strong>, ikramiye <strong>1.689.613,80 TL</strong>.</p>
<p><strong>Örnek 3 (3/5, ek göstergesiz, 22 yıl, Ocak 2026):</strong> gösterge 1210, kıdem göstergesi 440, oran %55; bir yıllık tutar <strong>32.264,41 TL</strong>, ikramiye <strong>709.817,02 TL</strong>.</p>
<p><strong>Örnek 4 (1/1, ek gösterge 2200, 24 yıl 8 ay, Temmuz 2026):</strong> 8 ay hesaba girmez, 24 yıl esas alınır; bir yıllık tutar 40.329,01 TL, ikramiye <strong>967.896,24 TL</strong>.</p>
<p>Örnek 5 (30 yılı aşan hizmet; öğretmen 1/4, ek gösterge 3600, 35 tam yıl, Temmuz 2026): bir yıllık tutar Örnek 2\'deki gibi 56.320,46 TL\'dir. 35 yılın tamamı hesaba girer: 56.320,46 × 35 = 1.971.216,10 TL. Eski 30 yıl sınırıyla 1.689.613,80 TL ödenirdi; aradaki 281.602,30 TL, iptal kararından sonra ödenen beş yılın karşılığıdır.</p>

<h2>SSK ve Bağ-Kur emeklisine ikramiye ödenir mi?</h2>
<p>Emekli ikramiyesi 5434 sayılı Kanun\'un 89. maddesinden gelir ve emekli aylığı 4/1-c (memur) statüsünden bağlananlara ödenir. 5510 sayılı Kanun 4/1-a (eski SSK) ve 4/1-b (Bağ-Kur) sigortalıları için emekli ikramiyesi öngörmez. İşçinin bu boşluğu dolduran hakkı kıdem tazminatıdır: emekli aylığı almak amacıyla işten ayrılan ve en az bir yıl kıdemi olan işçiye işveren kıdem tazminatı öder (1475 sayılı İş Kanunu md. 14/1-4). Kıdem tazminatının bir yıllık üst sınırı da yukarıdaki en yüksek devlet memuru tutarına bağlıdır. Kendi adına çalışırken Bağ-Kur\'dan emekli olan kişinin işvereni olmadığı için bu iki ödemeden hiçbiri doğmaz.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>30 yıl sınırı uygulamak:</strong> Anayasa Mahkemesinin 25.12.2014 tarihli E.2013/111, K.2014/195 sayılı kararıyla (RG 07.01.2015) 30 yılı aşan süreler için ikramiye ödenmemesini öngören ibare iptal edildi. Tüm tam yıllar hesaba girer.</li>
<li><strong>Küsurat ayları tam yıl saymak:</strong> Kanun "her tam fiili hizmet yılı" der; altı aydan fazla küsuratın tam yıl sayıldığına ilişkin resmî bir düzenleme bulunamadı.</li>
<li><strong>Yan ödeme katsayısını kullanmak:</strong> İkramiye hesabında yalnız aylık ve taban aylık katsayıları kullanılır.</li>
<li><strong>İtibari hizmeti eklemek:</strong> 5510 md. 49\'daki itibari hizmet süresi ikramiye hesabında dikkate alınmaz. Fiili hizmet süresi zammının durumu için SGK\'ya danışın.</li>
<li><strong>Yanlış dönemi seçmek:</strong> Temmuz\'da yapılan katsayı artışı yalnız 1 Temmuz ve sonrasında ilişiği kesilenlere uygulanır.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5434&amp;MevzuatTur=1&amp;MevzuatTertip=3">5434 sayılı T.C. Emekli Sandığı Kanunu</a> md. 89 (emekli ikramiyesi), ek md. 70 (ek ödeme oranları; 7417 s.K. md. 2), ek md. 82 (4/1-c\'liler), geç. md. 226 (6770 s.K., <a href="https://www.resmigazete.gov.tr/eskiler/2017/01/20170127.htm">RG 27.01.2017</a>).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> geçici md. 4 ve md. 49 (itibari hizmet ikramiyede dikkate alınmaz).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 43 (gösterge cetveli).</li>
<li>Anayasa Mahkemesi 25.12.2014 tarihli E.2013/111, K.2014/195 sayılı kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2015/01/20150107.htm">RG 07.01.2015</a>).</li>
<li>Hazine ve Maliye Bakanlığı mali ve sosyal haklar genelgeleri (2026 Ocak Sıra No 1, Temmuz Sıra No 5) ve ÇSGB kıdem tazminatı tavanı hesap belgeleri.</li>
</ul>
<p>Hesaplama bilgilendirme amaçlıdır; kesin tutar SGK\'nın ikramiye ödeme yazısıyla belirlenir. Makam, görev ve temsil tazminatı alanlar, özel kanunlu kadrolar (hakim, savcı, TSK, emniyet, öğretim üyesi), ek md. 73\'teki altı ay kesenek şartı ve katsayı farkı ödemesi (yaş haddi, malullük, ölüm) bu hesabın kapsamı dışındadır. Gelir ve damga vergisi kesintisi gösterilmez. 2027 katsayıları yayımlanmadan 2027 tarihli emeklilik için hesap yapılmaz. Son kontrol: 01.12.2026.</p>
<p>İlgili araçlar: <a href="/araclar/kidem-tazminati-hesaplama">Kıdem Tazminatı Hesaplama</a> (tavan bu tutara bağlıdır), <a href="/araclar/emekli-maasi-hesaplama">Emekli Maaşı Hesaplama</a>, <a href="/araclar/emeklilik-hesaplama">Emeklilik Hesaplama</a>, <a href="/araclar/memur-maas-zammi-hesaplama">Memur Maaş Zammı Hesaplama</a>, <a href="/araclar/memur-maasi-hesaplama">Memur Maaşı Hesaplama</a>.</p>',
    'sgk-taban-tavan' => '<p>{{yeniyil:ozet-sgk-2027}} Prime esas kazancın tabanı brüt asgari ücrete, tavanı tabanın 9 katına eşittir; bu yüzden yeni sınırlar asgari ücretle aynı gün belli olur.</p>
<h2>Prime esas kazanç sınırları</h2>
<p>Tablo, SGK ve bordro hesaplama araçlarının kullandığı güncel değerlerden üretilir. 2027 sınırları, 2027 asgari ücreti yayımlanıp siteye eklenene kadar "Bekleniyor" olarak görünür.</p>
{{tablo:sgk-sinirlar}}
<p>2026 yılında 4/a kapsamındaki sigortalılar için prime esas kazanç alt sınırı (taban) aylık 33.030 TL, üst sınırı (tavan) 297.270 TL\'dir. Taban brüt asgari ücrete eşittir; tavan ise tabanın 9 katıdır.</p>
<h2>Taban ve tavan ne anlama gelir?</h2>
<p>Prime esas kazanç, sigortalının o ay aldığı brüt ücret ve prime tabi diğer ödemelerin toplamıdır. Bu tutar iki sınır arasında tutulur:</p>
<ul>
<li><strong>Taban:</strong> Kazanç asgari ücretten düşük bildirilemez. Kısmi süreli çalışmalarda ve eksik günlerde sınır, gün sayısına göre (günlük taban × gün) uygulanır.</li>
<li><strong>Tavan:</strong> Tavanı aşan kısım için prim hesaplanmaz. Yüksek ücretlilerde SGK kesintisi tavan tutarı üzerinden yapılır; aşan kısım yalnızca gelir vergisi ve damga vergisine tabi olur.</li>
</ul>
<p>Tavanın asgari ücretin 9 katı olarak belirlenmesi 7566 sayılı Kanun ile getirilen düzenlemedir. Bu nedenle 2027 tavanı ayrıca ilan edilmez; 2027 asgari ücreti açıklandığında taban ve tavan birlikte belli olur. Asgari ücretin açıklanma takvimi için <a href="/oranlar/asgari-ucret">asgari ücret</a> sayfasına bakabilirsiniz.</p>
<h2>Prim oranları</h2>
<p>4/a sigortalıları için prim, işçi payı ve işveren payı olarak ikiye ayrılır; işsizlik sigortası primi de ayrıca işçi ve işveren payı olarak hesaplanır. Güncel oranlar yukarıdaki tablodadır. 7566 sayılı Kanun ile 2026\'dan itibaren teşviksiz işveren SGK payı %21,75\'tir.</p>
<h3>Hazine teşviki</h3>
<p>Prim borcu bulunmayan ve bildirgelerini süresinde veren işverenler, Hazine\'nin karşıladığı prim indiriminden yararlanabilir. 2026\'dan itibaren bu indirim imalat sanayiinde 5 puan, imalat sanayii dışındaki sektörlerde 2 puandır. Bu yüzden işveren maliyeti hesabında işyerinin imalat sanayiinde olup olmadığının seçilmesi gerekir. Teşvikten yararlanma koşulları ayrıca kontrol edilmelidir.</p>
<h2>Örnekler (2026)</h2>
<ul>
<li><strong>Tavanı aşan ücret:</strong> Aylık brüt ücreti 350.000 TL olan bir çalışanda SGK ve işsizlik sigortası kesintileri 297.270 TL üzerinden yapılır. Aradaki 52.730 TL için prim hesaplanmaz; bu tutar gelir vergisi ve damga vergisi matrahına dahil olmaya devam eder.</li>
<li><strong>Eksik günlü çalışma:</strong> Günlük alt sınır 33.030 / 30 = 1.101,00 TL, günlük üst sınır 297.270 / 30 = 9.909,00 TL\'dir. Ay içinde 20 gün çalışan bir sigortalı için prime esas kazanç 22.020,00 TL\'den az bildirilemez.</li>
</ul>
<h3>Tavanı aşan ücretin bordro dökümü</h3>
<p>Brüt ücreti 350.000 TL olan çalışanın Ocak 2026 bordrosu, tavanın kesintilere ve vergiye etkisini gösterir:</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>SGK işçi payı</td><td>297.270 × %14</td><td>41.617,80 TL</td></tr>
<tr><td>İşsizlik sigortası işçi payı</td><td>297.270 × %1</td><td>2.972,70 TL</td></tr>
<tr><td>Gelir vergisi matrahı</td><td>350.000 − 44.590,50</td><td>305.409,50 TL</td></tr>
<tr><td>İşveren SGK payı (teşviksiz)</td><td>297.270 × %21,75</td><td>64.656,23 TL</td></tr>
<tr><td>İşsizlik sigortası işveren payı</td><td>297.270 × %2</td><td>5.945,40 TL</td></tr>
<tr><td><strong>İşverene toplam maliyet</strong></td><td>350.000 + 70.601,63</td><td><strong>420.601,63 TL</strong></td></tr>
</tbody>
</table>
<p>İşveren payları da tavan üzerinden hesaplanır. Bu nedenle tavanın üzerindeki her ücret artışı işveren maliyetini yalnızca artış tutarı kadar yükseltir; çalışanın eline geçen tutar ise artışın gelir vergisi ve damga vergisi düşülmüş kısmı kadar artar.</p>
<h3>Ay ortasında işe giriş</h3>
<p>Ayın 19\'unda işe giren ve o ay 12 gün çalışan bir sigortalıda alt sınır 1.101,00 × 12 = 13.212,00 TL, üst sınır 9.909,00 × 12 = 118.908,00 TL\'dir. Bildirilen kazanç bu iki tutar arasında kalmalıdır; aylık 33.030 TL\'lik tabanın tamamı aranmaz.</p>
<h3>Tavanı aşan ikramiye sonraki aylara aktarılır</h3>
<p>Ücret hak edildiği aya yazılır; ikramiye, prim gibi ücret dışı ödemeler ise ödendiği ayın kazancına eklenir. Bu ödeme yüzünden tavanı aşan kısım kaybolmaz: 5510 sayılı Kanun md. 80/1-d gereği izleyen en çok iki ayın, tavanın altında kalan kazancına eklenir. Aylık brüt ücreti 250.000 TL olan çalışana Ocak 2026\'da 100.000 TL ikramiye ödenirse:</p>
<table>
<thead><tr><th>Ay</th><th>Ücret + aktarılan</th><th>Prime esas kazanç</th><th>Sonraki aya kalan</th></tr></thead>
<tbody>
<tr><td>Ocak</td><td>250.000 + 100.000 = 350.000 TL</td><td>297.270 TL</td><td>52.730 TL</td></tr>
<tr><td>Şubat</td><td>250.000 + 52.730 = 302.730 TL</td><td>297.270 TL</td><td>5.460 TL</td></tr>
<tr><td>Mart</td><td>250.000 + 5.460 = 255.460 TL</td><td>255.460 TL</td><td>0 TL</td></tr>
</tbody>
</table>
<p>İkinci ayın sonunda hâlâ aktarılamayan tutar olursa o kısım için prim hesaplanmaz.</p>
<h2>Sık yapılan hatalar</h2>
<ul>
<li>Eksik günlü aylarda tabanı ve tavanı gün sayısıyla oranlamamak,</li>
<li>Tavanı aşan kısmı gelir vergisi matrahından da çıkarmak,</li>
<li>Yeni yılın Ocak bordrosunda, 2027 asgari ücreti yayımlanmadan önceki yılın tavanıyla kesin hesap yapmak.</li>
</ul>
<h2>Bağ-Kur (4/b) sigortalıları</h2>
<p>Kendi adına çalışan 4/b sigortalıları da aynı alt ve üst sınırlar arasında, kendi seçtikleri bir kazanç üzerinden prim öder. 2026 yılında 4/b prim oranı %35,75\'tir; 5 puanlık indirimden yararlananlar için %30,75 olarak uygulanır. Asgari ücret değiştiğinde ödenebilecek en düşük ve en yüksek Bağ-Kur primi de değişir.</p>
<h2>Sınırların etkilediği hesaplar</h2>
<ul>
<li>Aylık bordroda SGK ve işsizlik sigortası kesintileri,</li>
<li>Yüksek ücretlerde tavanın aşıldığı aylar ve net ücretin hesabı,</li>
<li>İşveren maliyeti ve teşvik tutarları,</li>
<li>Bağ-Kur primi seçenekleri.</li>
</ul>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/sgk-primi-hesaplama">SGK primi hesaplama</a>: brüt ücrete göre işçi ve işveren paylarını, taban ve tavan kontrolüyle hesaplar.</li>
<li><a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a>: seçilen kazanca göre aylık 4/b primini verir.</li>
<li><a href="/araclar/isveren-maliyeti-hesaplama">İşveren maliyeti hesaplama</a>: Hazine teşviki seçimiyle toplam maliyeti gösterir.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>2027 SGK tavanı ne zaman belli olur?</h3>
<p>2027 brüt asgari ücreti Resmî Gazete\'de yayımlandığı gün. Günlük taban brüt asgari ücretin otuzda biri, günlük tavan bunun 9 katı, aylık tavan günlük tavanın 30 katıdır. 2026\'da hesap 33.030 / 30 = 1.101,00 TL; 1.101,00 × 9 = 9.909,00 TL; 9.909,00 × 30 = 297.270,00 TL şeklindeydi. 2027 için aynı üç adım yeni asgari ücretle tekrarlanır; ayrıca bir tavan kararı yayımlanmaz.</p>
<h3>SSK tavanı ile SGK tavanı aynı şey mi?</h3>
<p>Evet. 5510 sayılı Kanunla SSK, Bağ-Kur ve Emekli Sandığı sigortalıları tek kanunda toplandı; eski SSK\'lılar bugün 4/1-a sigortalısıdır ve "SSK tavanı" diye aranan tutar bu sayfadaki prime esas kazanç üst sınırıdır.</p>
<h3>Tavan ne zamandan beri asgari ücretin 9 katı?</h3>
<p>01.01.2026\'dan beri. 7566 sayılı Kanunun 24. maddesi 5510 sayılı Kanun md. 82\'deki "7,5" katı "9" olarak değiştirdi ve bu madde 01.01.2026\'da yürürlüğe girdi (7566 s.K. md. 38/b). 2017–2025 arasında tavan 7,5 kattı (6761 sayılı Kanun).</p>
<h3>Ay içinde eksik gün varsa tavan nasıl uygulanır?</h3>
<p>Kanun sınırı günlük kazanç üzerinden koyar; ayın tavanı günlük tavanın prim gün sayısıyla çarpımıdır. 2026\'da 20 gün çalışılan ayda tavan 9.909,00 × 20 = 198.180,00 TL\'dir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a>, md. 80/1-d (ücret dışı ödemelerin aktarılması) ve md. 82 (prime esas kazanç sınırları)</li>
<li>7566 sayılı Kanun md. 23 (işveren payı), md. 24 (tavanın 9 kat olması) ve md. 38 (yürürlük) (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>)</li>
<li>Asgari Ücret Tespit Komisyonu Kararı, 2026 yılı tutarları (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>)</li>
</ul>
<p>Son kontrol: 19.12.2026</p>',
    'vergi-sgk-borcu-yuzde-18-tecil' => '<p>Evet: 30 Kasım 2026 ve öncesinde vadesi gelmiş vergi borçları ile Kasım 2026 ve öncesine ait SGK prim borçları, yıllık %18 tecil faiziyle 72 aya kadar taksitlendirilebilir. Vergi dairesinde son başvuru günü 5 Şubat 2027, SGK\'da ise başvuru ve ilk taksit ödemesi için son gün 1 Şubat 2027\'dir.</p>
<figure><img src="/assets/img/rehber/vergi-sgk-borcu-yuzde-18-tecil-foto-1.webp" alt="Marangoz atölyesinde orta yaşlı usta, gözlüğü elinde, tezgâhtaki kâğıtlara rahatlamış bir ifadeyle bakıyor" width="1200" height="675"></figure>
<h2>Kısa cevap</h2>
<p>Genel tecil faizi 27 Kasım 2026\'dan beri yıllık %29\'dur. Bu orandan ayrı olarak Hazine ve Maliye Bakanlığı, 3 Aralık 2026 tarihli Resmî Gazete\'de yayımlanan Tahsilat Genel Tebliği (Seri: B Sıra No: 21) ile eski vergi borçları için süreli bir %18 dönemi açtı. Sosyal Güvenlik Kurumu da aynı gün yayımladığı 2026/24 sayılı Genelge ile prim borçlarına aynı oranı uyguladı. İki düzenleme aynı oranı kullanır ama süreleri, taksit sayıları ve şartları farklıdır:</p>
<table>
<thead><tr><th>Konu</th><th>Vergi dairesi (Seri: B Sıra No: 21)</th><th>SGK (2026/24 sayılı Genelge)</th></tr></thead>
<tbody>
<tr><td>Kapsam</td><td>30.11.2026 dahil vadesi gelmiş, 03.12.2026\'ya kadar ödenmemiş vergi dairesi alacakları</td><td>Kasım 2026 dahil önceki aylara ait sigorta ve işsizlik sigortası primleri, 01.02.2027\'ye kadar tebliğ edilip kesinleşmiş idari para cezaları, bunların gecikme cezası ve zamları</td></tr>
<tr><td>Kapsam dışı</td><td>ÖTV, BSMV, 2026 geçici vergisi, bunlara bağlı ceza, faiz ve zamlar, bu vergilerin beyanname damga vergileri; özel kanunla yapılandırılıp devam eden taksitler</td><td>Aralık 2026 ve sonrasına ait primler, özel kanunla yapılandırılmış ve devam eden borçlar</td></tr>
<tr><td>Son başvuru</td><td>05.02.2027</td><td>01.02.2027 (31 Ocak pazar gününe denk geliyor)</td></tr>
<tr><td>İlk taksit</td><td>Şubat 2027</td><td>İlk taksitin tamamı en geç 01.02.2027\'de ödenir; tecil bu ödemeyle başlar</td></tr>
<tr><td>Azami taksit</td><td>Likidite oranı 0,50 ve üzeri 48, 0,30 ile 0,50 arası 60, 0,30 ve altı 72; bu sınıfa girmeyenler 60; KDV 36; belediyeler ve şirketleri 72</td><td>Likidite oranı 0,50\'nin üzerinde 48 ay, 0,50 ve altında 72 ay; çok zor durum belgesi sunulmazsa 48 ay</td></tr>
<tr><td>Faiz</td><td>Yıllık %18</td><td>Yıllık %18</td></tr>
<tr><td>Teminat</td><td>10 milyon TL\'ye kadar yok; aşan kısmın yarısı kadar</td><td>Genelgede ayrı tutar yok; genel kurallar geçerli</td></tr>
<tr><td>Mevcut teciller</td><td>Kalan taksitlere 03.12.2026\'dan itibaren başvurusuz %18; yeni taksit süresi için 05.02.2027\'ye kadar başvuru</td><td>03.12.2026\'dan itibaren başvurusuz %18; 01.02.2027\'ye kadar talep edilirse en fazla 12 ek taksit</td></tr>
</tbody>
</table>
<h2>Kimler yararlanabilir?</h2>
<ul>
<li><strong>Vergi borcu olanlar:</strong> Faal olsun olmasın, vergi dairesine kapsamdaki borcu bulunan herkes başvurabilir. Taksit sayısı defter türüne ve likidite oranına bağlıdır: bilanço ya da işletme esasına göre defter tutan ve faal mükellefiyeti olanlar oranlarına göre 48, 60 veya 72 taksit alır; defter tutmayanlar ve terk etmiş mükellefler 60 taksit alır. KDV ve KDV\'ye bağlı ceza, faiz ve zamlar her durumda en fazla 36 taksittir. Mirasçılar, kefiller, ortaklar ve kanuni temsilciler sorumlu oldukları tutar için başvurabilir.</li>
<li><strong>SGK borcu olan işverenler:</strong> Sigortalı çalıştıran işverenlerin (4/1-a) Kasım 2026 dahil önceki prim borçları kapsamdadır.</li>
<li><strong>Bağ-Kur\'lular:</strong> 4/1-b kapsamındaki sigortalılar da yararlanır. Başvuru sigortalı tescil ve hizmet servisine yapılır. Kişi hem Bağ-Kur\'lu hem işverense iki borç ayrı değerlendirilir.</li>
</ul>
<p>Likidite oranınızı bilançonuzdan <a href="/araclar/finansal-oran-analizi">finansal oran analizi</a> aracıyla hesaplayabilirsiniz. Tebliğ ve genelge daha az taksit istenmesine de izin verir.</p>
<h2>Başvuru adımları</h2>
<figure><img src="/assets/img/rehber/vergi-sgk-borcu-yuzde-18-tecil-foto-2.webp" alt="Mali müşavir ile önlüklü atölye sahibi dizüstü bilgisayarda ödeme planına bakıyor; masada takvim, klasörler ve çay" width="1200" height="675" loading="lazy"></figure>
<ol>
<li><strong>Borç dökümünü alın.</strong> Vergi borçlarını dijital vergi dairesinden, SGK borçlarını e-Devlet veya işveren sisteminden görün. Hangi kalemin kapsamda olduğunu ayırın.</li>
<li><strong>Taksit sayısını belirleyin.</strong> Defter tutuyorsanız likidite oranını hesaplayın. SGK\'da 48 ayın üzerinde taksit isteyenler Çok Zor Durum Raporu ya da Mali Durum Bildirim Formu da verir.</li>
<li><strong>Vergi dairesine başvurun.</strong> 5 Şubat 2027\'ye kadar dijital.gib.gov.tr, e-Devlet ya da borçlu olunan vergi dairesine dilekçeyle başvurulur. Talep, o dairedeki tüm borçlar için yapılmalıdır. Birden fazla vergi dairesine borç varsa her birine ayrı başvurulur.</li>
<li><strong>SGK\'ya başvurun.</strong> 1 Şubat 2027\'ye kadar borcu takip eden üniteye 2024/12 sayılı Genelge ekindeki Tecil Talep Formu ile başvurulur. Postayla gönderimde taahhütlü, APS veya PTT Kargo ile postaya verilen tarih başvuru tarihi sayılır.</li>
<li><strong>SGK\'da ilk taksiti aynı süre içinde ödeyin.</strong> Başvuru yapıp ilk taksiti 1 Şubat 2027\'ye kadar tam ödemeyen borçlu %18\'den yararlanamaz.</li>
<li><strong>Ödeme planını alın.</strong> Plan taksit tutarlarını, tecil faizini ve vadeleri gösterir. Vergi dairesinde 10 milyon TL\'ye kadar olan talepler sistem üzerinden sonuçlanabilir.</li>
</ol>
<h2>Mevcut taksitlendirmesi olanlar</h2>
<p>3 Aralık 2026\'da devam eden ve düzenli ödenen vergi tecillerinde, o tarihten sonraki taksitlere başvuru beklenmeden %18 uygulanır. Daha önce ödenen taksitlerin faizi değişmez. Kalan borcu yeni taksit sayılarına yaymak isteyen 5 Şubat 2027\'ye kadar başvurur; yeni plan Şubat 2027\'de başlar ama toplam süre ilk başvurudan itibaren kanundaki azami süreyi aşamaz. Tecilli BSMV borçları bu imkândan yararlanamaz.</p>
<p>SGK\'da da devam eden tecillere 03.12.2026\'dan itibaren başvurusuz %18 hesaplanır; daha önce yüksek oranla ödenen faiz iade veya mahsup edilmez. Likidite oranı 0,50\'nin üzerinde olanlar ile çok zor durum raporu vermeden 36 aya kadar tecil alanlar, 1 Şubat 2027\'ye kadar isterse kalan taksitlerine en fazla 12 taksit eklenebilir.</p>
<h2>Taksit aksarsa</h2>
<p>Vergi dairesinde bir taksitin vadesinde hiç ya da eksik ödenmemesi tecili bozar. Ancak bir takvim yılında en fazla iki taksit, bir sonraki taksitin süresi içinde ödenirse ihlal sayılmaz; son taksitte bu süre izleyen ayın sonudur. Tecil bozulursa kalan borç için takip başlar.</p>
<p>SGK\'da ilk taksitin ödenmesiyle icra takibi, haciz ve satış işlemleri durur, araçlardaki yakalama şerhleri kalkar; mevcut hacizler ise teminat sayıldığı için kendiliğinden kalkmaz. Vergi dairesinde tecil edilen borcun (faiz hariç) en az %10\'u ödenirse borç, borç durumu belgesinde gösterilmez.</p>
<h2>Örnek hesap: 100.000 TL vergi borcu, 24 taksit</h2>
<p>Vadesi geçmiş 100.000 TL vergi borcu için 15 Ocak 2027\'de başvurulsun ve borç, 28 Şubat 2027\'den başlayarak her ayın son günü ödenecek 24 eşit taksite bölünsün. Lira kesirleri ilk taksite eklendiği için ilk taksit 4.182 TL, diğerleri 4.166 TL\'dir. Her taksitin faizi ayrı hesaplanır:</p>
<p><strong>Tecil faizi = taksit × yıllık oran × gün / 36.000</strong></p>
<p>Gün sayısına başvuru günü ve ödeme günü dahildir. İlk taksit 45 gün, son taksit (31 Ocak 2029) 748 gün faiz yükü taşır.</p>
<table>
<thead><tr><th>Yöntem</th><th>İlk taksitin faizi</th><th>Son taksitin faizi</th><th>Toplam faiz veya zam</th></tr></thead>
<tbody>
<tr><td>%18 tecil faizi</td><td>94,10 TL</td><td>1.558,08 TL</td><td>19.813,88 TL</td></tr>
<tr><td>%29 genel tecil faizi</td><td>151,60 TL</td><td>2.510,25 TL</td><td>31.922,33 TL</td></tr>
<tr><td>Tecilsiz, aylık %3,2 gecikme zammı (yaklaşık)</td><td>191,83 TL</td><td>3.270,61 TL</td><td>yaklaşık 41.643 TL</td></tr>
</tbody>
</table>
<p>Son satır, aynı tutarlar aynı günlerde tecilsiz ödenseydi işleyecek gecikme zammını gösterir; tecil yoksa vergi dairesi takip ve haciz yoluna gidebileceği için yalnız karşılaştırma amaçlıdır. Başvurudan önce işlemiş gecikme zammı borca eklenir ve örneğe dahil değildir. Kesin tutarı vergi dairesinin ödeme planı belirler. Kendi rakamlarınız için <a href="/araclar/tecil-faizi-hesaplama">tecil faizi hesaplama</a> ve <a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme hesaplama</a> araçlarında oranı 18 yazabilirsiniz. Güncel oranlar <a href="/oranlar/gecikme-zammi-ve-tecil-faizi-orani">gecikme zammı ve tecil faizi oranı</a> sayfasındadır.</p>
<h2>Netleşmemiş konular</h2>
<ul>
<li><strong>GSS primi:</strong> Genelge kapsamı sigorta ve işsizlik sigortası primi olarak sayıyor. Bağ-Kur\'luların veya isteğe bağlı sigortalıların genel sağlık sigortası primlerinin kapsamda olup olmadığı açık değildir; SGK ünitesine sorulmalıdır.</li>
<li><strong>SGK\'da teminat ve gecikme toleransı:</strong> Genelge bu konularda yeni hüküm koymuyor ve 2024/12 sayılı Genelgeye atıf yapıyor. Hangi tutardan sonra teminat isteneceği ve kaç taksit gecikmesinin tecili bozacağı için ünitenin uygulaması esas alınmalıdır.</li>
<li><strong>Süre uzatımı:</strong> İki düzenlemenin son başvuru tarihlerinin uzatılacağına dair bir karar bulunmuyor.</li>
<li><strong>Aralık 2026 ve sonrası:</strong> Bu dönemlere ait vergi ve prim borçları için genel oran (%29) geçerlidir; ayrıca tecil istenebilir.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li>Tahsilat Genel Tebliği (Seri: B Sıra No: 21) (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261203-4.htm">Resmî Gazete 03.12.2026, sayı 33449</a>)</li>
<li>SGK 2026/24 sayılı Genelge, "%18 Tecil Faiz Oranıyla Uygulanacak Tecil İşlemleri", 03.12.2026 (e-imzalı metin, <a href="https://www.turmob.org.tr/arsiv/mbs/resmigazete/-2026-24.pdf">TÜRMOB arşivi</a>)</li>
<li>Tahsilat Genel Tebliği (Seri: C Sıra No: 10) (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261127-22.htm">Resmî Gazete 27.11.2026, sayı 33443</a>)</li>
<li>Cumhurbaşkanı Kararı 12028 (gecikme zammı aylık %3,2, Resmî Gazete 27.11.2026, sayı 33443)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun</a>, md. 48 ve 51</li>
<li>Tahsilat Genel Tebliği (Seri: A Sıra No: 1), tecil faizi hesabı</li>
</ul>
<p>Son kontrol: 17.12.2026</p>',
    'bilgi-fisi-kalkiyor-2027' => '<p>Kısmen kalkıyor: 1 Ocak 2027\'den itibaren e-Belge mevzuatındaki "bilgi fişi" tanımı ve bilgi fişinin e-Arşiv fatura, e-Serbest Meslek Makbuzu, e-Müstahsil Makbuzu, e-Gider Pusulası ve e-Bilet yerine kullanılabildiği haller kalkıyor; ancak perakende satışlarda verilen yazar kasa (ÖKC) fişi ve perakende satış fişi kaldırılmadı.</p>
<figure><img src="/assets/img/rehber/bilgi-fisi-kalkiyor-2027-foto-1.webp" alt="Mahalle bakkalında esnaf, tezgâhın arkasından müşteriye yazar kasa fişini uzatıyor; tezgâhta yazar kasa ve akıllı telefon" width="1200" height="675"></figure>
<h2>Kısa cevap</h2>
<p>598 Sıra No.lu Vergi Usul Kanunu Genel Tebliği gerçekten var. 24 Kasım 2026 tarihli ve 33440 sayılı Resmî Gazete\'de yayımlandı ve 1 Ocak 2027\'de yürürlüğe giriyor. Tebliğ, e-Belge kurallarını toplayan 509 Sıra No.lu Tebliğ\'i değiştiriyor. "Bilgi fişi esaslı yapı sona eriyor" ifadesi tebliğin kendi metninde geçmez; TÜRMOB ve İSMMMO\'nun tebliği özetleyen sirkülerlerinde kullanılan bir özettir. Özet doğru bir yöne işaret eder, fakat "yazar kasa fişi kalkıyor" ya da "kâğıt fiş devri bitiyor" şeklinde okunmamalıdır.</p>
<table>
<thead><tr><th>Konu</th><th>31.12.2026\'ya kadar</th><th>1.1.2027\'den itibaren</th></tr></thead>
<tbody>
<tr><td>509 Sıra No.lu Tebliğ\'deki "Bilgi Fişi" tanımı</td><td>Var</td><td>Yürürlükten kaldırıldı</td></tr>
<tr><td>e-Arşiv faturalı satışta malın yanında taşınan belge</td><td>e-Arşiv fatura çıktısı ya da ÖKC\'den alınan fatura bilgi fişi</td><td>Yalnız e-Arşiv fatura çıktısı</td></tr>
<tr><td>e-SMM, e-Müstahsil, e-Gider Pusulası yerine YN ÖKC bilgi fişi</td><td>Belirli şartlarla kâğıt nüsha yerine geçebiliyordu</td><td>Bu imkân kaldırıldı</td></tr>
<tr><td>Sinemalar</td><td>e-Bilet ve YN ÖKC\'den e-Bilet bilgi fişi, aylık satış raporu</td><td>Yalnız e-Bilet</td></tr>
<tr><td>Perakende satışta yazar kasa (ÖKC) fişi</td><td>Veriliyor</td><td>598 Sıra No.lu Tebliğ ile değişmedi</td></tr>
</tbody>
</table>
<h2>Bilgi fişi neydi?</h2>
<p>509 Sıra No.lu Tebliğ, bilgi fişini ödeme kaydedici cihazlardan (yeni nesil olanlar dahil) 426 Sıra No.lu VUK Genel Tebliği\'ne uygun olarak düzenlenen fiş diye tanımlıyordu. Uygulamada bu fiş, satış e-Arşiv fatura ya da başka bir e-Belge ile belgelendirildiğinde kasadan da kayıt alınmasını sağlıyor ve bazı durumlarda e-Belgenin kâğıt çıktısının yerini tutuyordu. Örneğin e-Arşiv faturalı bir satışta, satış anında düzenlenip satıcı tarafından imzalanan bilgi fişi sevk irsaliyesi yerine geçebiliyordu.</p>
<p>Bilgi fişi tek başına bir fatura değildi. Faturanın yerine değil, faturanın yanında düzenlenen bir kasa kaydıydı. Bu nedenle kalkması, faturanın kalktığı anlamına gelmez.</p>
<h2>598 Sıra No.lu Tebliğ neleri değiştiriyor?</h2>
<ol>
<li><strong>Tanım kaldırıldı.</strong> 509 Sıra No.lu Tebliğ\'in tanımlar bölümündeki "Bilgi Fişi" tanımı yürürlükten kalktı.</li>
<li><strong>İnternet satışları.</strong> e-Arşiv faturalı internet satışlarına ilişkin hükümlerden "ÖKC fatura bilgi fişi" ibareleri çıkarıldı.</li>
<li><strong>Sevk sırasında belge.</strong> Malın yanında bulunması gereken belge olarak yalnız e-Arşiv fatura kâğıt çıktısı kaldı. ÖKC bilgi fişinin sevk irsaliyesi yerine geçtiği fıkra kaldırıldı.</li>
<li><strong>e-SMM, e-Müstahsil Makbuzu, e-Gider Pusulası.</strong> YN ÖKC\'den alınan bilgi fişinin bu belgelerin kâğıt nüshası yerine geçtiği fıkralar kaldırıldı.</li>
<li><strong>Sinemalar.</strong> Giriş biletlerini e-Bilet olarak düzenleme zorunluluğu sürüyor; e-Bilet bilgi fişi ve aylık satış raporu uygulaması bitti.</li>
<li><strong>Cihazdan doğrudan e-Belge.</strong> 593 Sıra No.lu Tebliğ ile izin verilen YN ÖKC\'lerden e-Belge düzenlenebiliyordu. 598 Sıra No.lu Tebliğ bu cihazlarla düzenlenen belgelerin cihazın mali sertifikasıyla imzalanacağını, cihaz arızalanır veya çalınırsa kâğıt belge düzenlenebileceğini hükme bağladı.</li>
<li><strong>Hekimler.</strong> e-SMM düzenleyen ve e-SMM düzenleyebilen YN ÖKC\'yi işyerinde bulunduran hekimler, diş hekimleri ve veteriner hekimler ayrıca POS cihazı bulundurmak zorunda değil.</li>
</ol>
<h2>e-Arşiv\'e dahil olmayanlar ne yapacak?</h2>
<p>598 Sıra No.lu Tebliğ, e-Arşiv uygulamasına dahil olmayan mükelleflerin 1 Ocak 2027\'den itibaren faturalarını şu kanallardan da e-Arşiv olarak düzenleyebileceğini söylüyor:</p>
<ul>
<li>Güvenli Mobil Ödeme ve Elektronik Belge Yönetim Sistemi (507 Sıra No.lu Tebliğ),</li>
<li>Taksi mali cihazları (591 Sıra No.lu Tebliğ),</li>
<li>e-Belge düzenlemesine izin verilen YN ÖKC\'ler (593 Sıra No.lu Tebliğ).</li>
</ul>
<p>Bu bir zorunluluk değil, ek bir yol. Asıl zorunluluk başka bir kuraldan geliyor: işletme hesabı esasına göre defter tutanlar ile basit usul mükellefleri için 1 Ocak 2027\'den itibaren tutara bakılmaksızın tüm faturalar e-Arşiv olacak. Ayrıntılar <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura 2027</a> rehberinde. Kasanız e-Belge izni olan bir YN ÖKC değilse, faturayı e-Arşiv Portal ya da özel entegratör üzerinden düzenlemeye devam edersiniz; portal adımları <a href="/rehber/e-arsiv-portal-basvurusu">e-Arşiv Portal başvurusu</a> rehberinde.</p>
<h2>Yazar kasa fişi kalkıyor mu?</h2>
<figure><img src="/assets/img/rehber/bilgi-fisi-kalkiyor-2027-foto-2.webp" alt="Dükkân tezgâhında müşteri telefonundaki dijital belgeye bakıyor, yanında kartlı ödeme cihazı; esnafın önünde iple bağlanmış eski kâğıt fiş destesi" width="1200" height="675" loading="lazy"></figure>
<p>Hayır. 598 Sıra No.lu Tebliğ, perakende satışlarda verilen ÖKC fişini ya da perakende satış fişini kaldırmıyor. Fatura düzenleme sınırının altındaki perakende satışlarda fiş vermeye devam edilir. 2026 yılı için bu sınır vergiler dahil 12.000 TL\'dir (<a href="/oranlar/fatura-duzenleme-siniri">fatura düzenleme sınırı</a>); 2027 tutarı henüz ilan edilmedi. Sınırın altındaki satışlarda e-Arşiv fatura, müşteri adı yerine "NİHAİ TÜKETİCİ" yazılarak da düzenlenebilir ve bu durumda fiş yerine kabul edilir. 598 Sıra No.lu Tebliğ bu imkâna taksi mali cihazı kullananları da ekledi.</p>
<h2>Satıcılar için yapılacaklar</h2>
<ol>
<li><strong>Kasanızı kontrol edin.</strong> Yetkili servisinize cihazınızın e-Belge düzenleme izni olan bir YN ÖKC olup olmadığını ve hangi belge türlerini düzenleyebildiğini sorun.</li>
<li><strong>Sevkiyat akışını değiştirin.</strong> e-Arşiv faturalı satışta malın yanına bilgi fişi koyuyorsanız, 1 Ocak 2027\'den itibaren e-Arşiv faturanın kâğıt çıktısını koyun ya da sevk irsaliyesi veya e-İrsaliye düzenleyin.</li>
<li><strong>e-SMM, e-Müstahsil ve e-Gider Pusulası çıktısını hazırlayın.</strong> Bilgi fişini bu belgelerin kâğıt nüshası yerine veriyorsanız, belgenin kendi çıktısına ya da elektronik iletimine geçin. Gider pusulası tutarları için <a href="/araclar/gider-pusulasi-hesaplama">gider pusulası hesaplama</a> aracını kullanabilirsiniz.</li>
<li><strong>Zorunluluğunuzu doğrulayın.</strong> Hangi e-Belgeye tabi olduğunuzu <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a> aracıyla görebilirsiniz. Genel çerçeve <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> rehberinde.</li>
</ol>
<h2>Alıcılar için ne değişiyor?</h2>
<p>Gider yazmak ve KDV indirmek isteyen alıcı için temel belge faturadır. Bilgi fişi zaten faturanın yerine geçmiyordu; bu nedenle işletme adına yapılan alımlarda e-Arşiv faturayı istemeye devam edin. e-Arşiv faturanın e-posta ile ya da kâğıt çıktı olarak teslim edilmesi mümkündür; muhasebecinize hangi yolu kullanacağınızı bildirmeniz yeterlidir.</p>
<h2>Ceza riski</h2>
<p>Düzenlenmesi gereken fatura, e-Arşiv fatura ya da diğer belgelerin düzenlenmemesi Vergi Usul Kanunu\'nun 353. maddesine göre özel usulsüzlük cezasına yol açabilir. 1 Ocak 2027\'den sonra bilgi fişini e-Arşiv faturanın, e-SMM\'nin ya da sevk belgesinin yerine kullanmaya devam etmek, belgenin hiç düzenlenmemiş sayılması riskini doğurur. 2026 yılında fatura düzenlenmemesinde ilk tespit için 17.000 TL uygulanıyor; tutarların tamamı <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura 2027</a> rehberinde. 2027 tutarları henüz ilan edilmedi. Tahmini hesap için <a href="/araclar/vergi-cezasi-hesaplama">vergi cezası hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Netleşmemiş konular</h2>
<ul>
<li>598 Sıra No.lu Tebliğ yalnız 509 Sıra No.lu Tebliğ\'i değiştiriyor. Yazar kasa kullanımını düzenleyen 426 Sıra No.lu Tebliğ\'de ve cihaz teknik kılavuzlarında, faturalı satışlarda kasadan alınan fiş, yemek kartı veya otopark gibi özel fiş türleri için ayrı bir değişiklik yapılıp yapılmadığı resmî bir kaynakla doğrulanamamıştır.</li>
<li>Hangi YN ÖKC marka ve modellerinin hangi e-Belgeleri düzenleyebileceği Gelir İdaresi Başkanlığı\'nın yayımlayacağı listelere ve kılavuzlara bağlıdır.</li>
<li>Tebliğde ayrı bir geçiş hükmü bulunmamaktadır; 31 Aralık 2026 ile 1 Ocak 2027 arasındaki işlemler için ayrıca açıklama yapılıp yapılmayacağı belli değildir.</li>
</ul>
<h2>Kaynaklar</h2>
<ul>
<li>598 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124-2.htm">Resmî Gazete 24.11.2026, sayı 33440</a>)</li>
<li>593 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (Resmî Gazete 08.05.2026, sayı 33247)</li>
<li>509 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (Resmî Gazete 19.10.2019, sayı 30923, değişiklikleriyle)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 232 ve 353</li>
<li>588 Sıra No.lu Vergi Usul Kanunu Genel Tebliği (2026 tutarları)</li>
<li>TÜRMOB sirküleri, 25.11.2026, sayı 127</li>
<li><a href="https://ismmmo.org.tr/MevzuatSirkulerleri/25112026_mevzuat_sirkuleri_88-1.pdf">İSMMMO mevzuat sirküleri 2026/88-1</a>, 25.11.2026</li>
</ul>
<p>Son kontrol: 17.12.2026</p>',
];
