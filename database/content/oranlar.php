<?php
declare(strict_types=1);

/**
 * Oran ve tutar sayfaları (/oranlar/{slug}).
 * Bölüm A (2026 değerleri ve 2027 yayım durumu). Son kontrol: 22.11.2026.
 * {{tablo:ad}} yer tutucuları sayfa gösterilirken App\Core\RateWidgets ile parametre dönemlerinden üretilen
 * canlı tablolara dönüşür; 2027 değerleri yayına alınana kadar ilgili sütun "Bekleniyor" görünür. Açıklanmış ama dönemi yayına
 * alınmamış tutar (asgari ücret) sütunda notuyla gösterilir (App\Core\YeniYil::RG_BEKLEYEN).
 * Metinde geçen sayılar 2026 değerleridir; 2027 için tahmin yazılmaz. Değerler değiştiğinde metin de güncellenmelidir.
 * "Güncel/son değer" cümleleri sabit sayı değil yer tutucu kullanır ({{kira:oran}}, {{yiufe:son-ay}}, {{deger:…}} vb.; liste
 * RateWidgets::METIN): otomatik güncelleme parametreyi değiştirince metin de değişir. Tarihli örnek hesaplar sabit kalır. Migration 0064.
 * Dönüş: slug => [başlık, içerik, sıra]
 */
return [
    'asgari-ucret' => ['2027 Asgari Ücret: Brüt, Net ve İşveren Maliyeti', <<<'HTML'
<p>{{yeniyil:ozet-asgari-ucret-2027}} Brütten nete yalnız SGK ve işsizlik sigortası işçi payları düşülür; asgari ücrete isabet eden gelir ve damga vergisi istisnadır.</p>
<h2>Güncel asgari ücret tablosu</h2>
<p>Aşağıdaki tablo, bordro hesaplama araçlarının kullandığı güncel değerlerden üretilir. Tablo bekâr, tam ay çalışan ve herhangi bir teşvikten yararlanmayan bir işçi için hazırlanmıştır.</p>
{{tablo:asgari-ucret}}
<p>2026 yılında brüt asgari ücret aylık 33.030,00 TL, net asgari ücret 28.075,50 TL'dir. Bu tutarlar 1 Ocak 2026 ile 31 Aralık 2026 arasında geçerlidir. Brüt ile net arasındaki fark SGK işçi payı ve işsizlik sigortası işçi payından oluşur.</p>
<h2>2027 asgari ücreti ne kadar oldu?</h2>
<p>Asgari ücret, işçi, işveren ve hükümet temsilcilerinden oluşan Asgari Ücret Tespit Komisyonu tarafından belirlenir. 2026 tutarı 23 Aralık 2025'te, 2027 tutarı 22 Aralık 2026'da açıklandı; 2027 kararı 25 Aralık 2026 tarihli Resmî Gazete'de yayımlandı. Net ücret 28.075,50 TL'den 36.521,10 TL'ye çıkar; artış %30,08'dir. 225 saate bölünen saatlik brüt 190,96 TL olur.</p>
<p>{{yeniyil:arac-asgari-ucret-2027}} Asgari ücrete bağlı ödenekler ve Komisyonun 2.270 TL olarak önerdiği işveren desteği <a href="/rehber/asgari-ucret-2027-degisen-tutarlar">2027 asgari ücret rehberinde</a>.</p>
<p>Bordro dışında birçok tutar da asgari ücrete bağlıdır:</p>
<ul>
<li><strong>SGK prime esas kazanç alt sınırı</strong> brüt asgari ücrete eşittir; üst sınır bunun 9 katıdır (bkz. <a href="/oranlar/sgk-taban-tavan">SGK taban ve tavan</a>).</li>
<li><strong>Bağ-Kur primleri</strong> aynı kazanç sınırları üzerinden hesaplanır.</li>
<li><strong>Asgari ücret gelir vergisi ve damga vergisi istisnası</strong> her ay asgari ücret tutarına göre hesaplanır; asgari ücret değişince istisna tutarı da değişir.</li>
</ul>
<h2>Asgari ücret istisnası nasıl işler?</h2>
<p>Gelir Vergisi Kanunu'nun 23. maddesinin 18 numaralı bendi uyarınca ücretlilerin, asgari ücrete isabet eden kazançları gelir vergisinden istisnadır. Aynı şekilde asgari ücrete isabet eden tutar damga vergisinden de istisnadır. Bu istisna yalnızca asgari ücretle çalışanlara değil, asgari ücretin üzerinde ücret alan herkese uygulanır.</p>
<p>Uygulamada hesap şöyle yapılır:</p>
<ol>
<li>Çalışanın brüt ücretinden SGK ve işsizlik sigortası işçi payları düşülerek gelir vergisi matrahı bulunur.</li>
<li>Bu matrah, yılbaşından itibaren biriken (kümülatif) matraha eklenir ve gelir vergisi tarifesine göre vergi hesaplanır.</li>
<li>Aynı ay için asgari ücretin matrahı üzerinden hesaplanan gelir vergisi, istisna olarak bu vergiden düşülür.</li>
<li>Damga vergisinde de brüt ücret üzerinden hesaplanan vergiden, brüt asgari ücret üzerinden hesaplanan damga vergisi düşülür.</li>
</ol>
<p>Asgari ücretlinin kümülatif matrahı yıl içinde bir üst dilime geçtiğinde, istisna tutarı da aynı dilim oranıyla hesaplandığından asgari ücretlinin neti yıl boyunca değişmez. Asgari ücretin üzerinde ücret alanlarda ise yıl ilerledikçe kümülatif matrah üst dilimlere geçer ve net ücret azalabilir; istisna bu düşüşün yalnızca asgari ücrete karşılık gelen kısmını karşılar.</p>
<h2>İşveren maliyeti</h2>
<p>İşverenin asgari ücretli bir çalışan için katlandığı maliyet, brüt ücrete işveren SGK payı ve işveren işsizlik sigortası payının eklenmesiyle bulunur. 7566 sayılı Kanun ile 2026'dan itibaren işveren SGK payı %21,75'tir. Yukarıdaki tabloda gösterilen maliyet teşviksiz tutardır.</p>
<p>Hazine teşvikinden yararlanan işverenlerde işveren payı imalat sanayiinde 5 puan, diğer sektörlerde 2 puan indirimli uygulanır. İmalattaki 5 puanın süresi 12145 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261224-17.pdf">Resmî Gazete 24.12.2026, sayı 33470</a>) ile 31.12.2027'ye uzatıldı. 2027'de asgari ücretlinin maliyeti teşviksiz 53.170,43 TL, imalat dışında 52.311,11 TL, imalatta 51.022,13 TL'dir. Diğer istihdam teşvikleri maliyeti ayrıca etkileyebilir; teşvik koşulları her işyeri için ayrı değerlendirilmelidir.</p>
<h2>Örnek: istisnanın bordroya etkisi (2026)</h2>
<p>Tablodaki sıfır tutarlar, verginin hiç hesaplanmadığı anlamına gelmez; vergi hesaplanır ve aynı tutarda istisna düşülür. Asgari ücretlide gelir vergisi matrahı 33.030,00 − 4.624,20 − 330,30 = 28.075,50 TL'dir. Bu matrahın %15'i olan 4.211,33 TL hesaplanan vergidir ve tamamı istisna olarak düşülür. Damga vergisinde de 33.030,00 × binde 7,59 = 250,70 TL hesaplanır ve tamamı istisnadır.</p>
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
<p>Görüldüğü gibi istisna, ücret ne olursa olsun asgari ücrete isabet eden vergi kadardır; asgari ücretin üzerindeki kısım normal tarifeyle vergilendirilir. Aynı çalışan için teşviksiz işveren maliyeti 50.000,00 + 10.875,00 (SGK %21,75) + 1.000,00 (işsizlik %2) = 61.875,00 TL'dir.</p>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Net ile brütü karıştırmak:</strong> İş sözleşmesinde ücretin brüt mü net mi olduğu açıkça yazılmalıdır. Asgari ücret değiştiğinde "net asgari ücret" üzerinden anlaşılmış ücretlerde brüt tutar ve işveren maliyeti de değişir.</li>
<li><strong>Teşvikli maliyeti her işyeri için geçerli saymak:</strong> Hazine teşviki prim borcu olmayan ve bildirgelerini süresinde veren işverenlere uygulanır. Teşvik, brüt ücret × indirim puanı kadar maliyeti azaltır; asgari ücrette bu tutar 2026'da 5 puan için 1.651,50 TL, 2 puan için 660,60 TL; 2027'de 2.148,30 TL ve 859,32 TL'dir.</li>
<li><strong>Yeni yıl tutarını erken uygulamak:</strong> 42.966,00 TL 1 Ocak 2027'den itibaren yapılan çalışmalar için geçerlidir. Aralık 2026 bordrosu, ücret ocakta ödense bile 33.030,00 TL üzerinden hazırlanır.</li>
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
<li>Asgari Ücret Tespit Komisyonu Kararı, 22.12.2026 tarihli ve 2026/1 sayılı, 2027 yılı tutarları (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>)</li>
<li>Asgari Ücret Tespit Komisyonu Kararı, 2026 yılı tutarları (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a>, md. 23/18 ve md. 103</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a></li>
<li>Çalışma ve Sosyal Güvenlik Bakanlığı, <a href="https://www.csgb.gov.tr/poco-pages/asgari-ucret/">2027 asgari ücretinin net hesabı ve işverene maliyeti</a></li>
<li>7566 sayılı Kanun (işveren SGK payı)</li>
<li>12145 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261224-17.pdf">Resmî Gazete 24.12.2026, sayı 33470</a>): imalattaki 5 puanlık prim indiriminin 31.12.2027'ye uzatılması</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a></li>
</ul>
<p>Son kontrol: 26.12.2026</p>
HTML, 10],

    'gelir-vergisi-dilimleri' => ['2027 Gelir Vergisi Dilimleri: Ücret ve Ücret Dışı Gelirler', <<<'HTML'
<p>{{yeniyil:ozet-gelir-vergisi-2027}} 2026 tarifesi %15'ten %40'a beş dilimlidir: matrah dilimlere bölünür ve her dilim kendi oranıyla vergilenir; üçüncü dilimin sınırı ücretlerde ve ücret dışı gelirlerde farklıdır.</p>
<h2>Gelir vergisi tarifesi</h2>
<p>Gelir Vergisi Kanunu'nun 103. maddesindeki tarife, ücret gelirleri ve ücret dışı gelirler için iki ayrı tablo halinde gösterilir. Tablolar, gelir vergisi hesaplama araçlarının kullandığı güncel tarifeden üretilir. 2027 tarifesi yayımlanana kadar 2027 sütunu "Bekleniyor" görünür.</p>
<h3>Ücret gelirleri</h3>
{{tablo:gv-ucret}}
<h3>Ücret dışı gelirler</h3>
{{tablo:gv-diger}}
<p>2026 yılında ücret gelirleri için dilim sınırları 190.000 TL, 400.000 TL, 1.500.000 TL ve 5.300.000 TL'dir; oranlar sırasıyla %15, %20, %27, %35 ve %40'tır. Ücret dışı gelirlerde (kira, serbest meslek, ticari kazanç beyanı gibi) üçüncü dilimin üst sınırı 1.000.000 TL'dir; diğer sınırlar ve oranlar aynıdır. 2026 tarifesi 332 Seri No.lu Gelir Vergisi Genel Tebliği ile ilan edilmiştir.</p>
<h2>Ücret ve ücret dışı tarife farkı</h2>
<p>İki tarife arasındaki tek fark üçüncü dilimdedir. Ücret gelirinde %27 oranı 1.500.000 TL'ye kadar uygulanırken, ücret dışı gelirlerde 1.000.000 TL'yi aşan kısım %35 oranıyla vergilendirilir. Bu ayrım, ücretlilerin yıl içinde stopaj yoluyla ödediği vergi yükünü sınırlamak için yapılmıştır.</p>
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
<p>Ücretlerde gelir vergisi her ay ayrı ayrı değil, yılbaşından itibaren biriken matrah üzerinden hesaplanır. Ocak ayında matrah ilk dilimde kalırken yıl ilerledikçe toplam matrah 190.000 TL'yi aştığında o ayın ücretinin aşan kısmı %20 oranıyla vergilendirilir. Bu nedenle brüt ücret yıl boyunca aynı kalsa bile net ücret yılın ikinci yarısında genellikle düşer.</p>
<p>Dilim geçişi yalnızca dilim sınırını aşan kısmı etkiler; matrahın tamamı üst orana göre yeniden vergilendirilmez. Asgari ücret istisnası da aylık hesapta ayrıca düşülür (bkz. <a href="/oranlar/asgari-ucret">asgari ücret</a>).</p>
<h3>Örnek: aylık bordroda dilim geçişi (2026)</h3>
<p>Brüt ücreti her ay 60.000 TL olan bir çalışanın aylık gelir vergisi matrahı, %15'lik SGK ve işsizlik işçi payları düşüldükten sonra 51.000 TL'dir. Kümülatif matrah Mart sonunda 153.000 TL'ye, Nisan sonunda 204.000 TL'ye ulaşır.</p>
<table>
<thead><tr><th>Ay</th><th>Kümülatif matrah</th><th>Hesaplanan vergi</th><th>İstisna sonrası vergi</th></tr></thead>
<tbody>
<tr><td>Mart</td><td>153.000 TL</td><td>51.000 × %15 = 7.650,00 TL</td><td>3.438,67 TL</td></tr>
<tr><td>Nisan</td><td>204.000 TL</td><td>37.000 × %15 + 14.000 × %20 = 8.350,00 TL</td><td>4.138,67 TL</td></tr>
<tr><td>Mayıs</td><td>255.000 TL</td><td>51.000 × %20 = 10.200,00 TL</td><td>5.988,67 TL</td></tr>
</tbody>
</table>
<p>Her ay 4.211,33 TL asgari ücret istisnası düşülür. Brüt ücret değişmediği hâlde net ücret Nisan'da 700 TL, Mayıs'ta 2.550 TL azalır. Bu düşüş bordro hatası değil, kümülatif matrahın ikinci dilime geçmesinin sonucudur.</p>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Kira veya serbest meslek kazancına ücret tarifesini uygulamak:</strong> Ücret dışı gelirlerde üçüncü dilimin üst sınırı 1.000.000 TL'dir; matrah bu tutarı aştığında ücret tarifesiyle yapılan hesap vergiyi düşük gösterir.</li>
<li><strong>Birden fazla işverenden alınan ücreti gözden kaçırmak:</strong> Kümülatif matrah her işverenin bordrosunda ayrı izlenir. Bu durum yıllık beyanname verilmesini gerektirebilir; işverenlerin kestiği vergiler beyannamede hesaplanan vergiden mahsup edilir.</li>
<li><strong>Dilim sınırını aylık tutar sanmak:</strong> 190.000 TL gibi sınırlar yıllık matraha göredir; aylık ücret bu sınırlarla doğrudan karşılaştırılmaz.</li>
</ul>
<h2>Dilimler her yıl nasıl güncellenir?</h2>
<p>Gelir Vergisi Kanunu'nun 123. maddesine göre 103. maddedeki dilim tutarları her yıl, Vergi Usul Kanunu hükümlerine göre belirlenen yeniden değerleme oranında artırılır. Yeni tarife, Gelir Vergisi Genel Tebliği ile Resmî Gazete'de yayımlanır. Geçerli olan, tebliğde ilan edilen tutarlardır; tebliğden önce yeniden değerleme oranıyla yapılan hesaplar yalnızca kanunun genel kuralını yansıtır. 2027 tarifesinin bu yöntemle Aralık sonunda ilan edilmesi beklenmektedir.</p>
<p>2026 yılı için yeniden değerleme oranı 599 Sıra No.lu VUK Genel Tebliği (Resmî Gazete 24.11.2026) ile %27,83 olarak ilan edilmiştir. Ayrıntılar için <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a> sayfasına bakabilirsiniz.</p>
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
<p>Son kontrol: 02.12.2026</p>
HTML, 20],

    'sgk-taban-tavan' => ['2027 SGK Taban ve Tavan: Prime Esas Kazanç Sınırları', <<<'HTML'
<p>{{yeniyil:ozet-sgk-2027}} Prime esas kazancın tabanı brüt asgari ücrete, tavanı tabanın 9 katına eşittir; bu yüzden yeni sınırlar asgari ücretle aynı gün belli olur.</p>
<h2>Prime esas kazanç sınırları</h2>
<p>Tablo, hesaplama araçlarının kullandığı değerlerden üretilir; 2027 sütunu yeni asgari ücretten bulunur.</p>
{{tablo:sgk-sinirlar}}
<p>2026 yılında 4/a kapsamındaki sigortalılar için prime esas kazanç alt sınırı (taban) aylık 33.030 TL, üst sınırı (tavan) 297.270 TL'dir.</p>
<h2>Taban ve tavan ne anlama gelir?</h2>
<p>Prime esas kazanç, sigortalının o ay aldığı brüt ücret ve prime tabi diğer ödemelerin toplamıdır ve iki sınır arasında tutulur:</p>
<ul>
<li><strong>Taban:</strong> Kazanç asgari ücretten düşük bildirilemez. Kısmi süreli çalışmalarda ve eksik günlerde sınır, gün sayısına göre (günlük taban × gün) uygulanır.</li>
<li><strong>Tavan:</strong> Tavanı aşan kısım için prim hesaplanmaz. Yüksek ücretlilerde SGK kesintisi tavan tutarı üzerinden yapılır; aşan kısım yalnızca gelir vergisi ve damga vergisine tabi olur.</li>
</ul>
<p>9 kat kuralı 7566 sayılı Kanunla geldi. Tabanın dayandığı tutar <a href="/oranlar/asgari-ucret">asgari ücret</a> sayfasındadır.</p>
<h2>Prim oranları</h2>
<p>4/a sigortalılarında SGK ve işsizlik sigortası primi işçi ve işveren payı olarak hesaplanır; oranlar yukarıdaki tablodadır. 7566 sayılı Kanunla 2026'dan itibaren teşviksiz işveren SGK payı %21,75'tir.</p>
<h3>Hazine teşviki</h3>
<p>Prim borcu olmayan ve bildirgelerini süresinde veren işverenler, Hazine'nin karşıladığı prim indiriminden yararlanabilir: 2026'dan itibaren imalat sanayiinde 5 puan, diğer sektörlerde 2 puan. İmalattaki 5 puan 31.12.2027'ye kadar sürer; süreyi 12145 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261224-17.pdf">Resmî Gazete 24.12.2026, sayı 33470</a>) uzattı. İşveren maliyeti hesabında bu yüzden işyerinin imalat sanayiinde olup olmadığı seçilir; yararlanma koşulları ayrıca kontrol edilmelidir.</p>
<h2>Örnekler (2026)</h2>
<ul>
<li><strong>Tavanı aşan ücret:</strong> Aylık brüt ücreti 350.000 TL olan bir çalışanda SGK ve işsizlik sigortası kesintileri 297.270 TL üzerinden yapılır. Aradaki 52.730 TL için prim hesaplanmaz; bu tutar gelir vergisi ve damga vergisi matrahına dahil olmaya devam eder.</li>
<li><strong>Eksik günlü çalışma:</strong> Günlük alt sınır 33.030 / 30 = 1.101,00 TL, günlük üst sınır 297.270 / 30 = 9.909,00 TL'dir. Ay içinde 20 gün çalışan bir sigortalı için prime esas kazanç 22.020,00 TL'den az bildirilemez.</li>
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
<p>İşveren payları da tavan üzerinden hesaplanır: tavanın üzerindeki ücret artışı işveren maliyetini yalnız artış kadar yükseltir, net ücret ise artışın gelir ve damga vergisi düşülmüş kısmı kadar artar.</p>
<h3>Ay ortasında işe giriş</h3>
<p>Ayın 19'unda işe giren ve o ay 12 gün çalışan bir sigortalıda alt sınır 1.101,00 × 12 = 13.212,00 TL, üst sınır 9.909,00 × 12 = 118.908,00 TL'dir. Bildirilen kazanç bu iki tutar arasında kalmalıdır; aylık 33.030 TL'lik tabanın tamamı aranmaz.</p>
<h3>Tavanı aşan ikramiye sonraki aylara aktarılır</h3>
<p>Ücret hak edildiği aya yazılır; ikramiye, prim gibi ücret dışı ödemeler ise ödendiği ayın kazancına eklenir. Bu ödeme yüzünden tavanı aşan kısım kaybolmaz: 5510 sayılı Kanun md. 80/1-d gereği izleyen en çok iki ayın, tavanın altında kalan kazancına eklenir. Aylık brüt ücreti 250.000 TL olan çalışana Ocak 2026'da 100.000 TL ikramiye ödenirse:</p>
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
<li>Ocak 2027 bordrosunda 2026 tavanını (297.270 TL) kullanmak; Ocak kazancında sınır 386.694 TL'dir.</li>
</ul>
<h2>Bağ-Kur (4/b) sigortalıları</h2>
<p>Kendi adına çalışan 4/b sigortalıları da aynı alt ve üst sınırlar arasında, kendi seçtikleri bir kazanç üzerinden prim öder. 2026 yılında 4/b prim oranı %35,75'tir; 5 puanlık indirimden yararlananlar için %30,75 olarak uygulanır. En düşük prim 2026'da 11.808,23 TL (indirimli 10.156,73 TL), 2027'de 15.360,35 TL'dir (indirimli 13.212,05 TL). Tavandan ödenen prim 2027'de 138.243,11 TL'ye çıkar.</p>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/sgk-primi-hesaplama">SGK primi hesaplama</a>: brüt ücrete göre işçi ve işveren paylarını, taban ve tavan kontrolüyle hesaplar.</li>
<li><a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a>: seçilen kazanca göre aylık 4/b primini verir.</li>
<li><a href="/araclar/isveren-maliyeti-hesaplama">İşveren maliyeti hesaplama</a>: Hazine teşviki seçimiyle toplam maliyeti gösterir.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>2027 SGK tavanı ne kadar?</h3>
<p>Aylık 386.694,00 TL, günlük 12.889,80 TL. Günlük taban brüt asgari ücretin otuzda biri, günlük tavan bunun 9 katı, aylık tavan günlük tavanın 30 katıdır. 2027 hesabı: 42.966 / 30 = 1.432,20 TL; 1.432,20 × 9 = 12.889,80 TL; 12.889,80 × 30 = 386.694,00 TL. 2026'da aynı adımlar 1.101,00, 9.909,00 ve 297.270,00 TL veriyordu. Ayrıca bir tavan kararı yayımlanmaz.</p>
<h3>SSK tavanı ile SGK tavanı aynı şey mi?</h3>
<p>Evet. 5510 sayılı Kanunla SSK, Bağ-Kur ve Emekli Sandığı sigortalıları tek kanunda toplandı; eski SSK'lılar bugün 4/1-a sigortalısıdır ve "SSK tavanı" diye aranan tutar bu sayfadaki prime esas kazanç üst sınırıdır.</p>
<h3>Tavan ne zamandan beri asgari ücretin 9 katı?</h3>
<p>01.01.2026'dan beri. 7566 sayılı Kanunun 24. maddesi 5510 sayılı Kanun md. 82'deki "7,5" katı "9" olarak değiştirdi ve bu madde 01.01.2026'da yürürlüğe girdi (7566 s.K. md. 38/b). 2017–2025 arasında tavan 7,5 kattı (6761 sayılı Kanun).</p>
<h3>Ay içinde eksik gün varsa tavan nasıl uygulanır?</h3>
<p>Kanun sınırı günlük kazanç üzerinden koyar; ayın tavanı günlük tavanın prim gün sayısıyla çarpımıdır. 20 gün çalışılan ayda tavan 2026'da 9.909,00 × 20 = 198.180,00 TL, 2027'de 12.889,80 × 20 = 257.796,00 TL'dir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a>, md. 80/1-d (ücret dışı ödemelerin aktarılması) ve md. 82 (prime esas kazanç sınırları)</li>
<li>7566 sayılı Kanun md. 23 (işveren payı), md. 24 (tavanın 9 kat olması) ve md. 38 (yürürlük) (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>)</li>
<li>Asgari Ücret Tespit Komisyonu Kararı, 22.12.2026 tarihli ve 2026/1 sayılı, 2027 yılı tutarları (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>)</li>
<li>Asgari Ücret Tespit Komisyonu Kararı, 2026 yılı tutarları (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>)</li>
</ul>
<p>Son kontrol: 26.12.2026</p>
HTML, 30],

    'kidem-tazminati-tavani' => ['2027 Kıdem Tazminatı Tavanı', <<<'HTML'
<p>{{yeniyil:ozet-kidem-2027}} Tavan yılda iki kez, Ocak ve Temmuz'da memur maaş katsayılarıyla değişir; 2026'da Ocak'ta 64.948,77 TL, Temmuz'da 73.729,87 TL oldu.</p>
<h2>Kıdem tazminatı tavanı tablosu</h2>
<p>Tablo, kıdem tazminatı hesaplama aracının kullandığı güncel değerlerden üretilir. 2027 Ocak dönemi tavanı açıklanıp siteye eklenene kadar ilgili sütun "Bekleniyor" görünür.</p>
{{tablo:kidem-tavani}}
<p>2026 yılının ilk yarısında (1 Ocak – 30 Haziran) kıdem tazminatı tavanı 64.948,77 TL, ikinci yarısında (1 Temmuz – 31 Aralık) 73.729,87 TL'dir.</p>
<h2>Çıkış tarihine göre tavan: 2024'ten bugüne</h2>
<p>Eski bir fesih için hesap yapıyorsanız sözleşmenin sona erdiği günü içeren satırdaki tavanı kullanın.</p>
{{tablo:kidem-tavan-donem}}
<h2>Tavan neden vardır, nasıl belirlenir?</h2>
<p>1475 sayılı İş Kanunu'nun yürürlükte kalan 14. maddesine göre işçiye her tam hizmet yılı için 30 günlük giydirilmiş brüt ücreti tutarında kıdem tazminatı ödenir. Ancak bir yıl için ödenecek tutar, en yüksek devlet memuruna 5434 sayılı Kanun hükümlerine göre bir hizmet yılı için ödenecek emeklilik ikramiyesini geçemez. Bu üst sınıra kıdem tazminatı tavanı denir.</p>
<p>Emeklilik ikramiyesi memur maaş katsayıları üzerinden hesaplandığı için tavan da Ocak ve Temmuz'da katsayılarla birlikte değişir. Yeni katsayılar Hazine ve Maliye Bakanlığı genelgesiyle duyurulur.</p>
<p>2026 yılında aylık katsayı ilk yarıda 1,387871, ikinci yarıda 1,575512; taban aylık katsayısı ilk yarıda 22,722793, ikinci yarıda 25,794915 olarak uygulanmıştır.</p>
<h2>2027 Ocak tavanı ne zaman belli olur?</h2>
<p>2027 yılının ilk yarısına ait katsayıların Ocak başında yayımlanacak genelgeyle belirlenmesi beklenmektedir. Kamu görevlileri toplu sözleşmesine göre (Hakem Kurulu kararı, Resmî Gazete 27.08.2025) memur maaşlarına 2027'nin ilk yarısında %5, ikinci yarısında %4 artış yapılacaktır. Buna 2026'nın ikinci yarısına ait enflasyon farkı eklenir; enflasyon farkı, altı aylık TÜFE değişiminin %7'yi aşan kısmıdır ve Aralık enflasyonu açıklandıktan sonra belli olur.</p>
<p>Bu nedenle 2027 Ocak tavanı Ocak başından önce kesinleşmez; genelge yayımlandığında tablo güncellenir.</p>
<h2>Tavan hesapta nasıl uygulanır?</h2>
<ol>
<li>İşçinin son brüt ücretine düzenli ödenen yol, yemek, ikramiye gibi para ve parayla ölçülebilen menfaatler eklenerek giydirilmiş ücret bulunur.</li>
<li>Giydirilmiş ücret, iş sözleşmesinin sona erdiği tarihte geçerli tavanla karşılaştırılır; yüksek olan değil, düşük olan esas alınır.</li>
<li>Bu tutar hizmet süresiyle (yıl, ay ve gün oranlanarak) çarpılır.</li>
<li>Kıdem tazminatından yalnızca damga vergisi kesilir; kanuni sınırlar içinde kalan kıdem tazminatı gelir vergisinden istisnadır.</li>
</ol>
<p>Örneğin 2026 Haziran'da sona eren bir sözleşmede 64.948,77 TL, 2026 Temmuz'da sona eren bir sözleşmede 73.729,87 TL tavanı esas alınır.</p>
<h3>Örnek</h3>
<p>Giydirilmiş brüt ücreti aylık 90.000 TL olan ve 5 tam yıl çalışan bir işçinin iş sözleşmesi Ağustos 2026'da sona ererse, ücret tavanı aştığı için hesapta 73.729,87 TL esas alınır. Brüt kıdem tazminatı 73.729,87 × 5 = 368.649,35 TL olur. Bu tutardan binde 7,59 oranında 2.798,05 TL damga vergisi kesilir ve işçiye 365.851,30 TL ödenir. Aynı sözleşme Mayıs 2026'da sona erseydi tavan 64.948,77 TL olacağından brüt tazminat 324.743,85 TL'ye düşerdi.</p>
<h3>Kısmi yıl içeren örnek</h3>
<p>Kıdem tazminatı yalnızca tam yıllar için değil, artan ay ve günler için de oranlanarak ödenir. Formül: <code>brüt tazminat = min(giydirilmiş ücret, tavan) × (yıl + ay / 12 + gün / 365)</code>. Giydirilmiş brüt ücreti 60.000 TL olan ve 3 yıl 4 ay 10 gün çalışan bir işçinin sözleşmesi Eylül 2026'da sona ererse ücret tavanın altında kaldığı için doğrudan kullanılır:</p>
<ul>
<li>3 yıl: 60.000 × 3 = 180.000,00 TL</li>
<li>4 ay: 60.000 × 4 / 12 = 20.000,00 TL</li>
<li>10 gün: 60.000 × 10 / 365 = 1.643,84 TL</li>
<li>Brüt tazminat 201.643,84 TL; damga vergisi (binde 7,59) 1.530,48 TL; net ödeme 200.113,36 TL</li>
</ul>
<h3>Yıl sonu ve Ocak geçişinde dikkat</h3>
<p>Yargıtay uygulamasına göre işveren sözleşmeyi bildirim süresi vermeden feshetmişse, işçi bildirim süresi içinde yürürlüğe giren tavan ve ücret artışından yararlanır (Yargıtay 9. HD 1998/4280 E., 1998/6443 K.; 9. HD 2025/1599 E., 2025/5178 K.). Aralık 2026'da bildirimsiz feshedilen ve bildirim süresi Ocak 2027'ye taşan bir sözleşmede bu nedenle 2027 Ocak tavanı gündeme gelebilir. Bu tavan açıklanmadan yapılan hesap kesin kabul edilmemeli, genelge yayımlandıktan sonra kontrol edilmelidir.</p>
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
<p>Son kontrol: 22.11.2026</p>
HTML, 40],

    'yeniden-degerleme-orani' => ['Yeniden Değerleme Oranı 2026: 2027 Tutarlarını Belirleyen Oran', <<<'HTML'
<p>2026 yeniden değerleme oranı %27,83'tür; 599 Sıra No.lu VUK Genel Tebliği ile 24.11.2026'da ilan edildi ve 2027'de uygulanacak harç, ceza ve hadleri belirler.</p>
<h2>Yeniden değerleme oranı nedir?</h2>
<p>Yeniden değerleme oranı, vergi mevzuatındaki maktu tutarların enflasyon karşısında aşınmasını önlemek için kullanılan orandır. 213 sayılı Vergi Usul Kanunu'nun mükerrer 298. maddesine göre oran, Türkiye İstatistik Kurumu'nun yayımladığı yurt içi üretici fiyat endeksinde (Yİ-ÜFE) Ekim ayı itibarıyla on iki aylık ortalamalara göre meydana gelen artış oranıdır. Oran, Hazine ve Maliye Bakanlığı'nın Vergi Usul Kanunu Genel Tebliği ile Resmî Gazete'de ilan edilir.</p>
<p>Oran her yıl Kasım ayında belli olur ve belirlendiği yılı izleyen yılda uygulanacak tutarların hesaplanmasında kullanılır. Yani "2025 yılı için yeniden değerleme oranı" 2026'da geçerli tutarları, "2026 yılı için yeniden değerleme oranı" 2027'de geçerli tutarları belirler.</p>
<h2>2025 ve 2026 oranları</h2>
<table>
<thead><tr><th>Yıl</th><th>Oran</th><th>Durum</th></tr></thead>
<tbody>
<tr><td>2025</td><td>%25,49</td><td>585 Sıra No.lu VUK Genel Tebliği (Resmî Gazete 27.11.2025, sayı 33090); 2026 tutarlarında uygulandı</td></tr>
<tr><td>2026</td><td>%27,83</td><td>599 Sıra No.lu VUK Genel Tebliği (Resmî Gazete 24.11.2026, sayı 33440); 2027 tutarlarında uygulanır</td></tr>
</tbody>
</table>
<p>599 Sıra No.lu Tebliğ'e göre %27,83 oranı, 2026 yılına ait son geçici vergi döneminde de uygulanır. Oranın ilan edilmesi 2027 tutarlarının da ilan edildiği anlamına gelmez: yeni maktu tutarlar ayrı tebliğlerle (VUK hadleri ve cezalar, harçlar, damga vergisi, MTV gibi) genellikle Aralık sonunda yayımlanır. Bu sayfanın son kontrol tarihi itibarıyla bu tebliğler yayımlanmamıştır. Hangi tutarın açıklandığını <a href="/oranlar/zam-ve-oran-tablosu">2027 zam ve oran tablosu</a> gösterir.</p>
<h2>Hangi tutarları etkiler?</h2>
<p>Oran, başka kanunlardaki tutarların artırılmasında ölçü olarak kullanılır. Başlıca etkilediği alanlar:</p>
<ul>
<li><strong>Vergi Usul Kanunu'ndaki maktu had ve tutarlar:</strong> fatura düzenleme sınırı, amortismana tabi olmayacak demirbaş tutarı, defter tutma hadleri gibi tutarlar.</li>
<li><strong>Vergi cezaları:</strong> özel usulsüzlük (VUK md. 353) ve usulsüzlük cezalarındaki maktu tutarlar. 2026'da uygulanan ceza tutarları 588 Sıra No.lu VUK Genel Tebliği ile ilan edilmiştir.</li>
<li><strong>Harçlar:</strong> 492 sayılı Harçlar Kanunu'na bağlı tarifelerdeki maktu harç tutarları. Pasaport, sürücü belgesi, IMEI ve dava harçlarının 2026 tutarları ve 2027 durumu: <a href="/oranlar/harc-tutarlari">harç tutarları</a>.</li>
<li><strong>Motorlu taşıtlar vergisi:</strong> MTV tarifesindeki tutarlar yeniden değerleme oranında artar; ancak Cumhurbaşkanı artışı farklı belirleyebilir. Örneğin 2026 yılında MTV tutarları, 2025 tutarlarının 1,1895 katı olarak uygulanmıştır; yani artış %25,49 değil %18,95 olmuştur. Motor hacmine göre tarife: <a href="/oranlar/mtv-tutarlari">MTV tutarları</a>.</li>
<li><strong>Damga vergisi maktu tutarları ve üst sınırı:</strong> 2026'da Cumhurbaşkanı Kararı (10783) ile 2025 tutarlarının 1,1895 katı olarak belirlenmiştir.</li>
<li><strong>Gelir vergisi kanunundaki istisna ve hadler:</strong> çeşitli istisna tutarları ve beyan sınırları.</li>
</ul>
<h2>Gelir vergisi dilimleri ile ilişkisi</h2>
<p>Gelir vergisi tarifesindeki dilim tutarları da her yıl artırılır; ancak bu artışın dayanağı Vergi Usul Kanunu değil, Gelir Vergisi Kanunu'nun 123. maddesidir. Bu madde, 103. maddedeki dilim tutarlarının her yıl, bir önceki yıl için belirlenen yeniden değerleme oranında artırılacağını düzenler. Yeni tarife ayrıca bir Gelir Vergisi Genel Tebliği ile ilan edilir (2026 tarifesi için 332 Seri No.).</p>
<p>Dolayısıyla 2027 gelir vergisi dilimleri oranın ilanıyla değil, Aralık sonunda yayımlanması beklenen tebliğle kesinleşir. Ayrıntı için <a href="/oranlar/gelir-vergisi-dilimleri">gelir vergisi dilimleri</a> sayfasına bakabilirsiniz.</p>
<h2>Oran ilan edildiğinde muhasebe tarafında yapılacaklar</h2>
<p>Yeni hadler yılbaşından itibaren uygulandığı için Aralık ayında şu kontroller yapılmalıdır:</p>
<ol>
<li><strong>Fatura düzenleme sınırı:</strong> VUK 232. maddedeki sınır 2026'da 12.000 TL'dir (588 Sıra No.lu Tebliğ). Yeni yıl tutarı ilan edildiğinde fatura ve gider pusulası uygulamalarında esas alınacak sınır güncellenmelidir.</li>
<li><strong>Doğrudan gider yazılabilecek demirbaş tutarı:</strong> Amortismana tabi tutulmadan gider yazılabilecek alım sınırı da yeniden değerleme oranıyla artar; yeni tutar ilan edildikten sonra yapılan alımlarda bu tutar esas alınır.</li>
<li><strong>Ceza tutarları:</strong> Usulsüzlük ve özel usulsüzlük cezalarının maktu tutarları yeni yılda değişir. Bir cezanın hangi yılın tutarıyla kesileceği, fiilin işlendiği tarihe göre belirlenir.</li>
<li><strong>Harç ve maktu damga vergisi:</strong> Yıl başında düzenlenecek sözleşme, ruhsat ve başvurularda yeni tarifelerin yayımlanıp yayımlanmadığı kontrol edilmelidir.</li>
</ol>
<h2>Sık karıştırılan konular</h2>
<ul>
<li><strong>Yeniden değerleme oranı enflasyon oranı değildir:</strong> Oran Yİ-ÜFE'ye göre belirlenir; TÜFE'ye bağlı emekli ve memur artışlarıyla aynı değildir.</li>
<li><strong>Yıl adlandırması:</strong> "2026 yılı için" ilan edilen oran 2026 tutarlarını değil, 2027'de uygulanacak tutarları belirler.</li>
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
<p>Son kontrol: 02.12.2026</p>
HTML, 50],

    'gecikme-zammi-ve-tecil-faizi-orani' => ['Gecikme Zammı ve Tecil Faizi Oranı', <<<'HTML'
<p>Bugün yürürlükteki gecikme zammı oranı aylık %{{deger:gecikme_zammi_aylik}}, vergi dairesi alacaklarında tecil faizi oranı yıllık %{{deger:vergi_tecil_faizi}}. Gecikme zammı, gecikme faizi ve tecil faizi arasındaki farklar ve ay kesri hesabı.</p>
<h2>Güncel gecikme zammı</h2>
<p>Tablo, hesaplama araçlarının kullandığı güncel oranlardan üretilir. Oran bir Cumhurbaşkanı Kararı ile değiştiğinde tablo yeni oranla güncellenir.</p>
{{tablo:gecikme-zammi}}
<p>Gecikme zammı oranı 27 Kasım 2026'dan itibaren aylık %3,2 olarak belirlenmiştir (Cumhurbaşkanı Kararı 12028, Resmî Gazete 27.11.2026, sayı 33443; kararda ayrı bir yürürlük tarihi olmadığından yayım günü esas alınır). 13 Kasım 2025–26 Kasım 2026 arasında aylık %3,7 uygulanmıştır (Cumhurbaşkanı Kararı 10556). Bugün yürürlükteki oran: aylık %{{deger:gecikme_zammi_aylik}} ({{gecikme:baslangic}} tarihinden beri).</p>
<p>Vergi dairesi alacaklarında tecil faizi oranı, Tahsilat Genel Tebliği (Seri: C Sıra No: 10, Resmî Gazete 27.11.2026) ile 27 Kasım 2026'dan itibaren yıllık %29'dur; önceki oran yıllık %39'du (Seri: C Sıra No: 9, 13.11.2025'ten itibaren). 27.11.2026'dan önce başvurulup sonra tecil edilen borçlarda başvuru tarihinden 26.11.2026'ya kadar %39, sonrasında %29 uygulanır; tecil kararı 27.11.2026'dan önce verilmiş ve ödenmekte olan borçlarda ise 27.11.2026'ya kadar vadesi gelen taksitlere %39, sonra vadesi gelen taksitlere %29 uygulanır (Seri: A Sıra No: 1, A/11-a). SGK alacaklarında da 5510 sayılı Kanun md. 88 gereği 6183 sayılı Kanun uygulandığından (tecil bu maddedeki istisnalar arasında değildir) Kurum aynı oranı uygular: SGK tecil faizi de 27.11.2026'dan itibaren yıllık %29'dur. Bugün yürürlükteki tecil faizi: vergi dairesi alacaklarında yıllık %{{deger:vergi_tecil_faizi}}, SGK alacaklarında yıllık %{{deger:sgk_tecil_faizi}}. Bu genel orandan ayrı olarak, 30.11.2026 dahil vadesi gelmiş vergi dairesi alacakları için 05.02.2027'ye kadar başvurulan tecillerde yıllık %18 uygulanır (Seri: B Sıra No: 21, Resmî Gazete 03.12.2026, sayı 33449). SGK'da %18, Kasım 2026 dahil önceki aylara ait prim borçları için başvurusu ve ilk taksiti 01.02.2027'ye kadar yapılan tecillerde uygulanır (SGK 2026/24 sayılı Genelge).</p>
<h2>Gecikme zammı, gecikme faizi ve tecil faizi farkı</h2>
<p>Üçü de vadesinde ödenmeyen kamu alacakları için hesaplanır, ancak dayanakları ve uygulandıkları durumlar farklıdır.</p>
<table>
<thead><tr><th></th><th>Gecikme zammı</th><th>Gecikme faizi</th><th>Tecil faizi</th></tr></thead>
<tbody>
<tr><td>Dayanak</td><td>6183 sayılı Kanun md. 51</td><td>213 sayılı VUK md. 112</td><td>6183 sayılı Kanun md. 48</td></tr>
<tr><td>Ne zaman uygulanır</td><td>Vadesinde ödenmeyen vergi ve diğer amme alacakları için vade tarihinden itibaren</td><td>İkmalen, re'sen veya idarece tarh edilen vergilerde, normal vadeden tahakkuk tarihine (dava açılmışsa yargı kararının tebliğine) kadar; ay kesirleri dikkate alınmaz</td><td>Borcun taksitlendirilmesi (tecil) halinde, tecil süresince</td></tr>
<tr><td>Oran</td><td>Aylık %{{deger:gecikme_zammi_aylik}}</td><td>Gecikme zammı oranında</td><td>Yıllık %{{deger:vergi_tecil_faizi}} (vergi dairesi)</td></tr>
</tbody>
</table>
<h3>Gecikme zammı</h3>
<p>Vadesinde ödenmeyen vergi borcu için vade tarihinden ödeme tarihine kadar aylık oranda gecikme zammı hesaplanır. Gecikme zammı asıl borca eklenir ve borçla birlikte ödenir.</p>
<h3>Gecikme faizi</h3>
<p>İkmalen, re'sen veya idarece tarh edilen vergilerde, verginin normal vade tarihinden tarhiyatın tahakkuk tarihine (dava açılmışsa yargı kararının tebliğine, davadan vazgeçilmişse vazgeçme dilekçesinin verildiği tarihe) kadar gecikme faizi hesaplanır; ay kesirleri dikkate alınmaz. Oran olarak 6183 sayılı Kanun'daki gecikme zammı oranı kullanılır. Tahakkuktan sonra borç vadesinde ödenmezse bu kez gecikme zammı işler. Hesap için <a href="/araclar/pismanlik-zammi-hesaplama">Pişmanlık Zammı ve Gecikme Faizi Hesaplama</a> aracını kullanabilirsiniz.</p>
<h3>Tecil faizi</h3>
<p>Borcunu vadesinde ödeyemeyen mükellef, vergi dairesinden tecil ve taksitlendirme isteyebilir. Tecil kabul edilirse borç için gecikme zammı yerine yıllık oran üzerinden tecil faizi hesaplanır. 27.11.2026'dan itibaren geçerli yıllık %29 oranı, aylık %3,2 gecikme zammının basit yıllık karşılığından (%38,4) düşüktür; bu nedenle tecil maliyeti daha sınırlı kalabilir.</p>
<h2>Ay kesri nasıl hesaplanır?</h2>
<p>Gecikme zammı tam aylar için aylık oranla hesaplanır. Bir aydan kısa kalan süre (ay kesri) için ise günlük hesap yapılır: aylık oran 30'a bölünerek günlük oran bulunur; oran kesir olarak virgülden sonra 6 haneye yukarı yuvarlanır (%3,2 için 0,032 / 30 = 0,0010666… → 0,001067, yani günlük %0,1067; önceki %3,7 için %0,1234) ve kalan gün sayısıyla çarpılır. Yukarıdaki tabloda günlük oran bu yöntemle gösterilmiştir.</p>
<p>Örneğin 10.000 TL'lik bir vergi borcu vadesinden 2 ay 15 gün sonra ödenirse (sürenin tamamında aylık %3,2 oranı geçerli varsayılmıştır):</p>
<ul>
<li>Tam aylar için: 10.000 × %3,2 × 2 = 640,00 TL</li>
<li>Ay kesri için: 10.000 × %0,1067 × 15 = 160,05 TL</li>
<li>Toplam gecikme zammı: 800,05 TL</li>
</ul>
<p>Süre boyunca oran değişmişse her dönem kendi oranıyla ayrı hesaplanır; eski tarihli borçlarda tek oranlı hesap yanıltıcı olabilir.</p>
<h2>Tecil faizi için basit örnek</h2>
<p>Aynı 10.000 TL'lik borç tecil edilir ve 6 ay sonra tek seferde ödenirse, basitleştirilmiş hesapla tecil faizi 10.000 × %29 × 6 / 12 = 1.450,00 TL olur. Aynı süre için gecikme zammı 10.000 × %3,2 × 6 = 1.920,00 TL'dir. Taksitli ödemelerde faiz her taksitin kendi vadesine göre ayrı hesaplanır; gerçek tutar taksit planına bağlıdır.</p>
<p>Tecile konu tutar ve taksit planı vergi dairesinin hesabıyla belli olur; teminat ve taksitlerin aksatılmasının sonuçları dahil koşullar tecil talebinden önce incelenmelidir.</p>
<h2>2026'da tecil ile ilgili değişiklikler</h2>
<ul>
<li><strong>Tecil süresi:</strong> 6183 sayılı Kanun'un 48. maddesindeki en fazla 36 aylık tecil süresi, 7582 sayılı Kanun (Resmî Gazete 04.06.2026) ile 72 aya çıkarılmıştır. Vergi dairesi borçlunun mali durumuna göre daha kısa süre belirleyebilir.</li>
<li><strong>Teminat sınırı:</strong> Tahsil dairesi bazında tecil edilen borçların toplamı 10.000.000 TL'yi (dahil) aşmıyorsa teminat aranmaz; uygulanan sınır 11414 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 13.06.2026) ile belirlenmiştir.</li>
<li><strong>Vergi dairesi alacaklarında geçici %29:</strong> Tahsilat Genel Tebliği (Seri: B Sıra No: 20, Resmî Gazete 16.06.2026) kapsamında, 05.06.2026 dahil vadesi geldiği hâlde ödenmemiş vergi dairesi alacakları için 31.08.2026 tarihine kadar yapılan ve tebliğ şartlarına uyan tecil başvurularında yıllık %29 tecil faizi uygulandı. Tebliğde taksit sayısı likidite oranına göre 36, 48 veya 72; KDV ve BSMV borçlarında en fazla 12 olarak belirlenmişti. Başvuru süresi 31.08.2026'da doldu.</li>
<li><strong>Genel tecil faizi %29:</strong> Tahsilat Genel Tebliği (Seri: C Sıra No: 10, Resmî Gazete 27.11.2026, sayı 33443) ile vergi dairesi alacaklarında genel tecil faizi 27.11.2026'dan itibaren yıllık %39'dan %29'a indirilmiştir (Tebliğ yayımı tarihinde yürürlüğe girmiştir).</li>
<li><strong>Yıllık %18 özel tecil:</strong> Tahsilat Genel Tebliği (Seri: B Sıra No: 21, Resmî Gazete 03.12.2026, sayı 33449) 30.11.2026 dahil vadesi gelmiş vergi dairesi alacakları için 05.02.2027'ye kadar yapılan başvurularda yıllık %18 tecil faizi getirdi; ilk taksit Şubat 2027'de, taksit sayısı likidite oranına göre 48, 60 ya da 72, KDV'de 36'dır. ÖTV, BSMV ve 2026 geçici vergisi kapsam dışıdır. O tarihte ödenmekte olan tecillerin kalan taksitlerine de 03.12.2026'dan itibaren %18 uygulanır. SGK aynı oranı 2026/24 sayılı Genelgeyle uygular. Başvuru adımları ve örnek hesap <a href="/rehber/vergi-sgk-borcu-yuzde-18-tecil">%18 tecil faiziyle taksitlendirme</a> rehberindedir.</li>
<li><strong>Gecikme zammı %3,2:</strong> 12028 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 27.11.2026) ile 6183 md. 51 gecikme zammı oranı aylık %3,7'den %3,2'ye indirilmiştir.</li>
</ul>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Zamma zam uygulamak:</strong> Gecikme zammının kendisine yeniden zam hesaplanmaz. Cezalarda ayrım vardır (6183 md. 51/3): vergi ziyaı cezasına tam oranda, mahkemelerin verdiği ceza niteliğindeki amme alacaklarına oranın yarısıyla gecikme zammı uygulanır; usulsüzlük cezası ve idari para cezası gibi diğer ceza niteliğindeki alacaklara uygulanmaz.</li>
<li><strong>Tecil tarihine kadar işleyen zammı unutmak:</strong> Tecil edilen borca, tecil tarihine kadar hesaplanan gecikme zammı da eklenir; tecil faizi bu tarihten sonra işler.</li>
<li><strong>Tatil gününe denk gelen vadeyi dikkate almamak:</strong> Son ödeme günü resmî tatile rastlarsa süre izleyen ilk iş günü sona erer; zam bu tarihten sonra başlar.</li>
<li><strong>SGK borcunu vergi borcu gibi hesaplamak:</strong> SGK prim borçlarında 5510 sayılı Kanun'un 89. maddesine göre gecikme cezası ayrıca uygulanır. Tecilde 6183 md. 48 ve aynı tecil faizi oranı geçerlidir, ancak başvuru, süre ve teminat şartlarını SGK genelgeleri belirler (2026/15 ve 2026/24); bu borçlar için <a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme hesaplama</a> aracı kullanılmalıdır.</li>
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
<li>Cumhurbaşkanı Kararı 10556 (gecikme zammı oranı, 13.11.2025'ten itibaren)</li>
<li>Cumhurbaşkanı Kararı 12028 (gecikme zammı oranı aylık %3,2; <a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261127.htm">Resmî Gazete 27.11.2026, sayı 33443</a>)</li>
<li>Tahsilat Genel Tebliği Seri: C Sıra No: 10 (tecil faizi yıllık %29; Resmî Gazete 27.11.2026, sayı 33443)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a>, md. 88 ve md. 89 (SGK alacaklarında 6183'ün uygulanması, gecikme cezası ve gecikme zammı)</li>
</ul>
<p>Son kontrol: 01.12.2026</p>
HTML, 60],

    // Kira artış oranı: aylık tablo {{tablo:kira-artis}} → App\Tools\Kiraartis\Calculator::widget (kira_artis_tablosu parametresi). Migration 0014.
    'kira-artis-orani' => ['Kira Artış Oranı: Aylık TÜFE 12 Aylık Ortalama Tablosu', <<<'HTML'
<p>{{kira:uygulama-ay}} ayında yenilenen kira sözleşmelerinde uygulanacak en yüksek artış oranı: <strong>%{{kira:oran}}</strong> ({{kira:veri-ay}} TÜFE 12 aylık ortalama değişimi, TÜİK açıklama tarihi {{kira:ilan}}). Aşağıdaki tablo her ayın oranını, dayandığı veri ayını ve açıklanma tarihini gösterir.</p>
<h2>Aylık kira artış oranları</h2>
<p>Tablo, kira artış hesaplama aracının kullandığı verilerden üretilir ve TÜİK yeni ayın verisini açıkladığında güncellenir. Henüz açıklanmamış ay "Açıklanacak" olarak, beklenen tarihle birlikte görünür.</p>
{{tablo:kira-artis}}
<h2>Kira artış oranı nedir?</h2>
<p>Konut ve çatılı işyeri kiralarında yenilenen kira yılında kiraya yapılacak artış, 6098 sayılı Türk Borçlar Kanunu'nun 344. maddesine göre bir önceki kira yılında tüketici fiyat endeksindeki on iki aylık ortalamalara göre değişim oranını geçemez. Taraflar sözleşmede daha yüksek bir oran yazmış olsa bile sınırı aşan kısım geçersizdir. Sözleşmede artış oranı yazmıyorsa da bu sınır, kiraya verenin isteyebileceği en yüksek artışı belirler.</p>
<p>Bu oran TÜİK'in her ay yayımladığı Tüketici Fiyat Endeksi bülteninde "12 aylık ortalamalara göre değişim" olarak yer alır. Oran son on iki ayın endeks ortalamasını bir önceki on iki ayın ortalamasıyla karşılaştırdığı için aylık dalgalanmalardan daha az etkilenir ve yavaş değişir: 2025 başında %58,51 olan oran, {{kira:uygulama-ay}} yenilemeleri için %{{kira:oran}} düzeyindedir.</p>
<h2>Hangi ayın oranı uygulanır?</h2>
<p>Kira yılının yenilendiği ayda açıklanmış en son veri kullanılır. TÜİK bir ayın verisini izleyen ayın başında açıkladığı için uygulanan oran her zaman bir önceki ayın verisidir:</p>
<ul>
<li>Son açıklanan veri: {{kira:veri-ay}} verisi {{kira:ilan}} tarihinde açıklandı, oran %{{kira:oran}}; {{kira:uygulama-ay}} ayında yenilenen sözleşmelere uygulanır.</li>
<li>Sıradaki veri: {{kira:sonraki-veri-ay}} verisinin açıklanması beklenen tarih {{kira:sonraki-tarih}}; bu oran {{kira:sonraki-uygulama-ay}} yenilemelerine uygulanacaktır.</li>
<li>Geçmiş bir örnek: Eylül 2026 verisi 05.10.2026'da açıklandı ve %31,49 oldu; Ekim 2026 yenilemelerine uygulandı.</li>
</ul>
<p>TÜİK verileri genellikle ayın 3'ünde saat 10.00'da yayımlar; bu gün hafta sonuna denk gelirse izleyen iş günü yayımlanır. Bayram gibi resmî tatillerde tarih kayabilir; örneğin Mayıs 2026 verisi 05.06.2026'da açıklanmıştır. Kesin tarih TÜİK'in Ulusal Veri Yayımlama Takvimi'ndedir.</p>
<h2>Örnek hesaplama</h2>
<p>Kasım 2026 yenilemesi örneği (Ekim 2026 verisiyle hazırlanmış sabit örnektir; güncel oran yukarıdaki tablodadır): Aylık kirası 20.000 TL olan bir dairenin kira yılı Kasım 2026'da yenilenmiş olsun. Uygulanan oran %31,23'tür:</p>
<ul>
<li>Artış tutarı: 20.000 × %31,23 = 6.246,00 TL</li>
<li>Yeni aylık kira: 20.000 + 6.246 = 26.246,00 TL</li>
<li>Yıllık fark: 6.246 × 12 = 74.952,00 TL</li>
</ul>
<p>Aynı sözleşme Haziran 2026'da yenilenmiş olsaydı oran %32,24, yeni kira 26.448,00 TL olurdu. Bu yüzden hesapta önce yenileme ayının doğru belirlenmesi gerekir.</p>
<h2>Özel kapsamlı göstergeler ve yıllık enflasyon kullanılmaz</h2>
<p>TÜİK bülteninde genel TÜFE'nin yanında enerji, gıda gibi kalemleri dışarıda bırakan özel kapsamlı TÜFE göstergeleri de yer alır ve bunların da 12 aylık ortalama değişimi açıklanır. Bazı haberlerde bu değerler kira artış oranı gibi verilebilir. Kira artışında bu değerler kullanılmaz; yalnız genel TÜFE'nin 12 aylık ortalamalara göre değişimi esas alınır. Aynı şekilde yıllık enflasyon (bir önceki yılın aynı ayına göre değişim) ve aylık değişim de kira artış oranı değildir.</p>
<h2>%25 sınırı ve beş yıl kuralı</h2>
<p>Konut kiralarında 11.06.2022 ile 01.07.2024 arasında geçici olarak %25 artış sınırı uygulanmıştı (7409 ve 7456 sayılı Kanunlar). Bu süre uzatılmadı; çatılı işyerlerinde ise bu sınır hiç uygulanmadı. Bugün konutta ve çatılı işyerinde aynı TÜFE sınırı geçerlidir.</p>
<p>Beş yıldan uzun süreli veya beş yıldan sonra yenilenen sözleşmelerde, yeni kira yılının bedeli dava açılırsa hâkim tarafından TÜFE değişimi, kiralananın durumu ve emsal kira bedelleri dikkate alınarak hakkaniyete göre belirlenir (TBK md. 344/3). Bu tutar bir oranla hesaplanamaz.</p>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Yenileme ayının verisini beklemek:</strong> Kasım yenilemesinde Kasım verisi değil, Kasım başında açıklanan Ekim verisi kullanılır.</li>
<li><strong>Yıllık enflasyonu kullanmak:</strong> Bültendeki yıllık değişim oranı farklı bir göstergedir; kira artışında 12 aylık ortalama değişim esas alınır.</li>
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
<p>Tablodaki son veri ayı: {{kira:veri-ay}} (TÜİK açıklama tarihi {{kira:ilan}}).</p>
HTML, 55],

    // Yİ-ÜFE aylık endeks tablosu: {{tablo:yiufe}} → App\Core\Yiufe::widget (yiufe_tablosu parametresi). Migration 0019.
    'yi-ufe-endeksi' => ['Yİ-ÜFE Endeksi (2003=100) Aylık Tablo', <<<'HTML'
<p>Yurt içi üretici fiyat endeksi (Yİ-ÜFE, 2003=100) tablodaki son veriye göre {{yiufe:son-ay}} itibarıyla {{yiufe:son-deger}} düzeyindedir. Aşağıdaki tablo Ocak 2006'dan bu yana her ayın endeks düzeyini gösterir; değer artış kazancı endekslemesi, yeniden değerleme ve enflasyon düzeltmesi hesaplarında doğrudan kullanılabilir.</p>
<h2>Aylık Yİ-ÜFE endeks tablosu</h2>
<p>Tablo, hesaplama araçlarının kullandığı Yİ-ÜFE verilerinden üretilir ve TÜİK yeni ayın verisini açıkladığında güncellenir. TÜİK bir ayın verisini izleyen ayın 3'ünde (hafta sonuysa ilk iş günü) yayımlar; {{yiufe:sonraki-ay}} verisinin açıklanması beklenen tarih: {{yiufe:sonraki-tarih}}.</p>
{{tablo:yiufe}}
<h2>Yİ-ÜFE endeksi ne işe yarar?</h2>
<ul>
<li><strong>Değer artış kazancı (GVK mük. md. 81):</strong> Gayrimenkul gibi mallar beş yıl dolmadan satıldığında maliyet bedeli, satış ayından önceki ayın endeksinin alış ayından önceki ayın endeksine oranıyla artırılabilir. Bunun için artışın %10 veya üzerinde olması gerekir. Örneğin Mart 2023'te alınıp Haziran 2026'da satılan bir dairede Şubat 2023 (2.138,04) ve Mayıs 2026 (5.454,58) değerleri kullanılır; artış %155,12'dir.</li>
<li><strong>Yeniden değerleme oranı (VUK mük. md. 298):</strong> Vergi kanunlarındaki maktu tutarları güncelleyen oran, Yİ-ÜFE'nin Ekim ayı itibarıyla on iki aylık ortalamalara göre değişimidir. Bu tablodan 2025 için %25,49, 2026 için %27,83 sonucu çıkar.</li>
<li><strong>Enflasyon düzeltmesi ve amortismana tabi varlıkların yeniden değerlemesi (VUK mük. md. 298/A ve 298/Ç):</strong> Düzeltme katsayıları dönem sonu endeksinin işlem ayı endeksine bölünmesiyle bulunur. 7571 sayılı Kanunla eklenen VUK geçici md. 37 uyarınca 2025, 2026 ve 2027 hesap dönemlerinde enflasyon düzeltmesi yapılmaz; mük. md. 298/Ç kapsamındaki yeniden değerleme ise uygulanabilir.</li>
</ul>
<h2>Baz yılı: 2003=100 sürüyor</h2>
<p>TÜİK 2026'dan itibaren tüketici fiyat endeksinde (TÜFE) baz yılını 2025=100'e taşıdı. Yİ-ÜFE'de böyle bir değişiklik yapılmadı; endeks 2003=100 bazıyla yayımlanmaya devam ediyor. Bu yüzden eski ve yeni değerler doğrudan karşılaştırılabilir; dönüşüm katsayısı gerekmez.</p>
<h2>Hesaplamalarda dikkat edilecekler</h2>
<ul>
<li><strong>Doğru ay:</strong> Değer artış kazancında işlem ayının kendisi değil, bir önceki ayın endeksi kullanılır. Haziran 2026 satışında Mayıs 2026 değeri alınır.</li>
<li><strong>Endeks düzeyi ile değişim oranı farklıdır:</strong> Tablodaki sayılar endeks düzeyidir. Haberlerde verilen aylık veya yıllık "ÜFE enflasyonu" bu düzeylerden hesaplanan değişim oranıdır.</li>
<li><strong>Henüz yayımlanmamış ay:</strong> Önceki ayın verisi açıklanmamışsa yayımlanması beklenir; tahmini değer kullanılmaz.</li>
<li><strong>2006 öncesi:</strong> Tablo Ocak 2006'dan başlar. Daha eski aylar için değerleri TÜİK veri portalından alın.</li>
</ul>
<h2>Hesaplama aracı</h2>
<p><a href="/araclar/deger-artis-kazanci-hesaplama">Değer artış kazancı hesaplama</a> aracı, alış ve satış tarihine göre gerekli endeksleri bu tablodan kendisi doldurur. Yeniden değerleme oranının etkilediği tutarlar için <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a> sayfasına bakabilirsiniz.</p>
<h2>Kaynaklar</h2>
<ul>
<li>Türkiye İstatistik Kurumu, Üretici Fiyat Endeksleri aylık bültenleri (Yİ-ÜFE, 2003=100)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a>, mükerrer md. 81</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, mükerrer md. 298</li>
</ul>
<p>Ekim 2026'ya kadarki endeks değerleri TCMB üretici fiyatları tablosundaki aylık ve yıllık değişimlerle karşılaştırılarak kontrol edilmiştir (son kontrol: 23.11.2026); sonraki aylar resmî kaynaktan eklenir. Tablodaki son veri ayı: {{yiufe:son-ay}}.</p>
HTML, 57],
    // ---- Başvuru tabloları (02.12.2026): {{tablo:…}} → App\Core\OranTablolari (RateWidgets).
    // Mevcut kurulumlara migration 0054 ekler (yalnız yoksa).
    'amortisman-oranlari-faydali-omur' => ['Amortisman Oranları ve Faydalı Ömür Listesi (VUK 333)', <<<'HTML'
<p>Amortisman oranları, 333 Sıra No.lu VUK Genel Tebliği ekindeki listede her iktisadi kıymet için belirlenen faydalı ömre göre bulunur: normal oran 100 ÷ faydalı ömürdür (ör. 5 yıl → %20, 50 yıl → %2). Aşağıdaki tabloda listenin değişiklikler işlenmiş 744 satırı yer alır.</p>
<h2>Amortisman oranları tablosu</h2>
<p>Tablo, <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> aracının kullandığı listenin aynısıdır. Kıymet adıyla ya da sıra numarasıyla arayabilirsiniz (ör. "bilgisayar", "6.1"). Kalın satırlar grup başlığıdır; ömrü bu başlığın altındaki satırlardan seçilir.</p>
{{tablo:amortisman}}
<h2>Oranlar nasıl okunur?</h2>
<ul>
<li><strong>Normal oran:</strong> 100'ün faydalı ömre bölünmesiyle bulunur ve listede iki ondalığa <em>kesilerek</em> yazılır. Örneğin 7 yıl için 100 ÷ 7 = 14,2857 olduğundan oran %14,28'dir (yuvarlama yapılsaydı %14,29 olurdu); 15 yıl için %6,66'dır.</li>
<li><strong>Azalan bakiyeler oranı:</strong> normal oranın iki katıdır ve %50'yi aşamaz (VUK md. 315 ve mük. md. 315). 2 yıllık ömürde normal oran %50 olduğundan azalan bakiyeler oranı da %50'dir.</li>
<li><strong>Özel oranlı satırlar:</strong> 44.9 grubundaki film ve kasetler eşit oranla değil, yıllara göre belirlenen oranlarla itfa edilir (örneğin 1. yıl %60, 2. yıl %40).</li>
<li><strong>Tebliğ sütunu:</strong> satırı son belirleyen ya da değiştiren tebliğin Sıra No'sunu gösterir.</li>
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
<p>Tablet, kahve makinesi gibi bazı kıymetler listede adıyla geçmez; bunlar için kıymetin kullanıldığı faaliyet grubundaki satır ya da grubun "diğer" satırı seçilir.</p>
<h2>Doğrudan gider yazma sınırı</h2>
<p>VUK md. 313'e göre işletmede kullanılan ve değeri sınırı aşmayan alet, edevat, mefruşat ve demirbaşlar amortismana tabi tutulmadan doğrudan gider yazılabilir. Sınır 2026 için 12.000 TL'dir (2025'te 9.900 TL); her yıl yeniden değerleme oranıyla güncellenir (tarihçe: <a href="/oranlar/defter-tutma-hadleri">defter tutma hadleri</a>). İktisadi ve teknik bakımdan bütünlük gösteren kıymetlerde sınır tek tek değil topluca uygulanır.</p>
<p>Örnek: 2026'da 11.500 TL'ye alınan yazıcı doğrudan gider yazılabilir. 100.000 TL'ye alınan bilgisayar ise sınırı aştığı için 4 yıllık ömürle amortismana tabidir: normal yöntemde her yıl 25.000 TL; azalan bakiyeler yönteminde %50 oranla 2026'da 50.000 TL, 2027'de 25.000 TL, 2028'de 12.500 TL ve son yıl kalan 12.500 TL ayrılır. Yıl yıl tablo için <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> aracı kullanılabilir.</p>
<h2>Liste nasıl güncellenir?</h2>
<p>Vergi Usul Kanunu'nun 315. maddesine göre amortisman oranları, iktisadi kıymetlerin faydalı ömürleri dikkate alınarak Hazine ve Maliye Bakanlığı tarafından ilan edilir. Liste ilk kez 333 Sıra No.lu Tebliğ (Resmî Gazete 28.04.2004, sayı 25446) ile yayımlanmış; 339, 365, 389, 399, 406, 418, 439, 458, 506 ve 576 Sıra No.lu tebliğlerle değiştirilmiştir. Son değişiklik 576 Sıra No.lu Tebliğ'dir (Resmî Gazete 07.12.2024, sayı 32745). Bu sayfanın son kontrol tarihine kadar listeyi değiştiren yeni bir tebliğ yayımlanmamıştır.</p>
<h2>Dikkat edilecekler</h2>
<ul>
<li>Listede adı geçmeyen kıymetlerde uygun satırın seçimi mükellefin sorumluluğundadır.</li>
<li>Binek otomobillerde gider kısıtlaması ve amortisman sınırı ayrı kurallara bağlıdır (GVK md. 40/1-5); bkz. <a href="/araclar/binek-oto-gider-kisitlamasi-hesaplama">binek oto gider kısıtlaması hesaplama</a>.</li>
<li>Kira süresi belli olan özel maliyetlerde faydalı ömür kira süresidir (VUK md. 327).</li>
<li>Hesap döneminde yürürlükteki tebliğ metni esas alınır.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>Yıl ortasında alınan kıymete tam yıl amortisman ayrılır mı?</h3>
<p>Evet. VUK md. 320'ye göre amortisman kıymetin aktife girdiği yıldan başlar ve o yıl için tam ayrılır. İstisna binek otomobillerdir: aktife girdiği yıl için kalan ay kadar (ay kesri tam ay sayılır) amortisman ayrılır, ayrılmayan tutar son yılda gider yazılır. 7338 sayılı Kanunla eklenen fıkraya göre dileyen mükellef, binek otomobiller dışındaki yeni kıymetlerde kullanıma hazır olduğu günden başlayarak gün esasıyla da amortisman ayırabilir; bu yöntem seçildikten sonra vazgeçilemez.</p>
<h3>Listedeki süreden daha uzun sürede amortisman ayrılabilir mi?</h3>
<p>Evet. VUK md. 320'nin dördüncü fıkrası, listedeki faydalı ömürden kısa olmamak, bu sürenin iki katını ve 50 yılı aşmamak şartıyla süreyi mükellefin belirlemesine izin verir; her yıl aynı oran uygulanır. Tercih kıymetin envantere alındığı geçici vergi dönemi sonunda yapılır ve sonradan değiştirilemez. Örneğin 4 yıllık bilgisayar en çok 8 yılda (%12,5) itfa edilebilir.</p>
<h3>Bina amortisman oranı kaçtır?</h3>
<p>İdare binası, dükkân, yazıhane gibi beton ya da kârgir binalarda 50 yıl, %2'dir (1.1.1). Fabrika, atölye ve garaj gibi binalarda beton ve kârgir yapı için 40 yıl, %2,5'tir (1.2.1). Yarı kârgir ve ahşap binaların süreleri daha kısadır; tabloda "1." ile başlayan satırlar binaları kapsar. Arsa ve arazi amortismana tabi değildir (VUK md. 314).</p>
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
<p>389, 439, 458, 506 ve 576 Sıra No.lu tebliğlerle değişen satırlar Resmî Gazete metniyle karşılaştırılmıştır. VUK md. 313 ve 320 metni mevzuat.gov.tr'deki güncel metinden okunmuştur. Son kontrol: 19.12.2026</p>
HTML, 60],

    'tek-duzen-hesap-plani' => ['Tek Düzen Hesap Planı: Tüm Hesap Kodları ve Adları', <<<'HTML'
<p>Tek Düzen Hesap Planı, Muhasebe Sistemi Uygulama Genel Tebliği (Sıra No 1) ile belirlenen 8 sınıf, 58 grup ve 285 büyük defter hesabından oluşur; örneğin 100 Kasa, 191 İndirilecek KDV, 770 Genel Yönetim Giderleri.</p>
<h2>Hesap planı tablosu</h2>
<p>Kod ya da hesap adıyla arayabilirsiniz (ör. "191", "kasa"). Grup kodu (ör. "19") o grubun bütün hesaplarını listeler. Dayanak sütunu hesabı açan ya da değiştiren MSUGT Sıra No'sunu gösterir.</p>
{{tablo:hesap-plani}}
<h2>Planın yapısı</h2>
<ul>
<li><strong>Sınıf (1 basamak):</strong> 1 Dönen Varlıklar, 2 Duran Varlıklar, 3 Kısa Vadeli Yabancı Kaynaklar, 4 Uzun Vadeli Yabancı Kaynaklar, 5 Öz Kaynaklar, 6 Gelir Tablosu Hesapları, 7 Maliyet Hesapları, 9 Nazım Hesaplar.</li>
<li><strong>Grup (2 basamak):</strong> ör. 10 Hazır Değerler, 12 Ticari Alacaklar.</li>
<li><strong>Büyük defter hesabı (3 basamak):</strong> ör. 100 Kasa, 120 Alıcılar. Alt hesaplar (ör. 100.01) işletmeye bırakılmıştır, tabloda yoktur.</li>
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
<li>Hesap planı, bilanço esasına göre defter tutanlar için zorunludur; KGK'nın BOBİ FRS ya da TFRS standartlarını uygulayan işletmeler de yasal defterlerinde bu planı kullanır; bu standartlara özgü raporlama sınıflandırmaları tabloda yoktur.</li>
<li>"Teyit bekliyor" notlu satırlarda (524 ve 350–357) adın ya da kod aralığının resmî metindeki karşılığı doğrulanmaktadır.</li>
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
<p>Liste Resmî Gazete'deki 1992 tebliği metni ve değişiklik tebliğlerinden çıkarılmıştır. Son kontrol: 02.12.2026</p>
HTML, 62],

    'tufe-endeksi-tablosu' => ['TÜFE Endeksi (2025=100) Aylık Tablo', <<<'HTML'
<p>Tüketici fiyat endeksi (TÜFE, 2025=100) tablodaki son veriye göre {{tufe:son-ay}} itibarıyla {{tufe:son-deger}} düzeyindedir; aylık değişim {{tufe:aylik}}, yıllık değişim {{tufe:yillik}}. Aşağıdaki tablo 2003'ten bu yana her ayın endeks düzeyini gösterir.</p>
<h2>Aylık TÜFE endeks tablosu</h2>
<p>Tablo, TÜİK'in açıkladığı TÜFE verilerinden üretilir; <a href="/araclar/enflasyon-hesaplama">enflasyon hesaplama</a> aracı da aynı veriyi kullanır. TÜİK bir ayın verisini izleyen ayın 3'ünde (hafta sonuysa ilk iş günü) yayımlar; {{tufe:sonraki-ay}} verisinin açıklanması beklenen tarih: {{tufe:sonraki-tarih}}.</p>
{{tablo:tufe}}
<h2>Baz yılı: 2025=100</h2>
<p>TÜİK, Ocak 2026 verisiyle TÜFE'nin baz yılını 2003=100'den 2025=100'e taşıdı ve seriyi Ocak 2005'e kadar geriye bağladı; 2025 yılının ortalaması 100'dür. Bu yüzden tablodaki değerler eski 2003=100 bazlı değerlerle doğrudan karşılaştırılamaz: iki ay arasındaki değişim aynı serinin iki değerinden hesaplanmalıdır. 2003 ve 2004 satırları resmî seride yoktur; 2003=100 serisinden zincirleme yöntemle türetilmiştir ve tabloda işaretlidir.</p>
<p>Üretici fiyatlarında (Yİ-ÜFE) baz yılı değişmedi; bkz. <a href="/oranlar/yi-ufe-endeksi">Yİ-ÜFE endeksi</a>.</p>
<h2>Endeksten değişim oranı nasıl hesaplanır?</h2>
<p>İki ay arasındaki değişim = (sonraki ayın endeksi ÷ önceki ayın endeksi − 1) × 100.</p>
<table>
<thead><tr><th>Hesap</th><th>İşlem</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Ekim 2026 yıllık enflasyon</td><td>140,77 ÷ 108,477581 − 1</td><td>%29,77</td></tr>
<tr><td>Ocak–Haziran 2026 altı aylık değişim</td><td>129,99 ÷ 110,386963 − 1</td><td>%17,76</td></tr>
<tr><td>Aralık 2024'teki 10.000 TL'nin Ekim 2026 karşılığı</td><td>10.000 × 140,77 ÷ 84,334173</td><td>16.691,94 TL</td></tr>
</tbody>
</table>
<p>Altı aylık değişim memur ve emekli aylık artışlarında kullanılan enflasyon farkının girdisidir. Kira artışında ise endeks düzeyi değil, TÜİK'in açıkladığı 12 aylık ortalama değişim kullanılır (bkz. <a href="/oranlar/kira-artis-orani">kira artış oranı</a>).</p>
<h2>Dikkat edilecekler</h2>
<ul>
<li>Tablodaki sayılar endeks düzeyidir; haberlerde verilen aylık ve yıllık enflasyon bu düzeylerden hesaplanan değişim oranlarıdır.</li>
<li>2005 öncesi tutarlarda 1.000.000 TL = 1 YTL dönüşümü (altı sıfır) ayrıca hesaba katılmalıdır.</li>
<li>Henüz yayımlanmamış ay için tahmini değer kullanılmaz. TÜFE geçmişe dönük revize edilmeyen bir endekstir.</li>
<li>Sözleşme ve yargı hesaplarında TÜİK bülteni esas alınır.</li>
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
<p>Tablodan hesaplanan Ekim 2026 aylık (%2,58) ve yıllık (%29,77) değişimler TÜİK bülteniyle karşılaştırılmıştır (son kontrol: 02.12.2026); sonraki aylar resmî kaynaktan eklenir. Tablodaki son veri ayı: {{tufe:son-ay}}.</p>
HTML, 64],

    'defter-tutma-hadleri' => ['Defter Tutma Hadleri: Bilanço Esasına Geçiş Sınırları', <<<'HTML'
<p>2026 yılında bilanço esasına göre defter tutma hadleri yıllık alışlarda 2.500.000 TL, satışlarda 3.500.000 TL, hizmet işlerinde gayrisafi iş hasılatında 1.200.000 TL'dir (VUK md. 177; 588 Sıra No.lu VUK Genel Tebliği). 2027 hadleri henüz yayımlanmamıştır.</p>
<h2>Defter tutma hadleri tablosu</h2>
<p>Tablo, <a href="/araclar/defter-tutma-usulu-tespiti">defter tutma usulü tespiti</a> aracının kullandığı güncel hadlerden üretilir. Yeni yılın hadleri VUK genel tebliği yayımlandığında eklenir.</p>
{{tablo:defter-hadleri}}
<h2>Hadler nasıl uygulanır?</h2>
<ul>
<li><strong>Alım satım ve imalat (177/1):</strong> yıllık alışlar ya da yıllık satışlardan birinin haddi aşması yeterlidir.</li>
<li><strong>Hizmet işleri (177/2):</strong> yıllık gayrisafi iş hasılatına bakılır.</li>
<li><strong>Karma faaliyet (177/3):</strong> gayrisafi iş hasılatının 5 katı ile yıllık satışların toplamı karşılaştırılır.</li>
<li><strong>Eşitlik:</strong> kanun "aşanlar" dediği için hadde eşit iş hacmi haddi aşmış sayılmaz.</li>
</ul>
<p>İşletme hesabındaki tüccar, bir yılda hadleri %20'den fazla aşarsa ya da arka arkaya iki yıl aşarsa izleyen yılın başından bilanço esasına geçer (VUK md. 180). Bilanço esasındaki tüccar, bir yılda hadlerin %20'sinden fazla altında kalırsa ya da arka arkaya üç yıl altında kalırsa izleyen yıldan işletme hesabına geçebilir (VUK md. 179). Ayrıntı ve örnekler: <a href="/rehber/bilanco-esasina-gecis-2027">2027'de bilanço esasına geçiş</a>. Ticaret şirketleri (md. 177/4) ile kooperatifler dahil kurumlar vergisine tabi diğer tüzel kişiler (md. 177/5) iş hacminden bağımsız olarak birinci sınıf tüccardır.</p>
<h2>Örnekler (2026 hadleri)</h2>
<table>
<thead><tr><th>Durum</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Alış 2.400.000 TL, satış 3.600.000 TL</td><td>Satış 3.500.000 TL'yi aşıyor</td><td>Had aşıldı</td></tr>
<tr><td>Hizmet, iş hasılatı 1.200.000 TL</td><td>Hadde eşit</td><td>Had aşılmadı</td></tr>
<tr><td>Karma: iş hasılatı 300.000 TL, satış 1.200.000 TL</td><td>300.000 × 5 + 1.200.000 = 2.700.000 TL</td><td>2.500.000 TL aşıldı</td></tr>
</tbody>
</table>
<h3>Haddi aşan işletme 2027'de bilanço esasına geçer mi?</h3>
<p>Geçiş için had aşımı yetmez; VUK md. 180'deki iki durumdan biri gerekir. <a href="/araclar/defter-tutma-usulu-tespiti">Defter tutma usulü tespiti</a> aracının iki örnek için sonucu:</p>
<table>
<thead><tr><th>İşletme hesabındaki tüccar</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>2026 satışı 4.300.000 TL</td><td>4.300.000 / 3.500.000 = 1,229; haddi %20'den fazla aştı</td><td>1.1.2027'de bilanço esası</td></tr>
<tr><td>2026 satışı 3.800.000 TL, 2025 satışı 3.000.000 TL</td><td>2026'da 3.500.000, 2025'te 2.800.000 TL'lik had iki yıl üst üste aşıldı (%8,6 ve %7,1)</td><td>1.1.2027'de bilanço esası</td></tr>
<tr><td>2026 satışı 3.800.000 TL, 2025 satışı 2.700.000 TL</td><td>Yalnız 2026'da, %20'nin altında aşım</td><td>İşletme hesabı devam eder</td></tr>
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
<p>2023 için alışlarda 890.000 TL, satışlarda 1.270.000 TL, hizmet işlerinde 440.000 TL'dir (544 Sıra No.lu VUK Genel Tebliği, <a href="https://www.resmigazete.gov.tr/eskiler/2022/12/20221230M2.htm">Resmî Gazete 30.12.2022, sayı 32059, 2. mük.</a>). 2022'den bugüne her yılın hadleri yukarıdaki tabloda; 2022 öncesindeki yıllar bu sayfada yer almaz.</p>
<h3>e-Defter için ayrı bir had var mı?</h3>
<p>Bilanço esasına göre defter tutanlar 2025'ten itibaren e-Defter tutar; hadleri aşıp sınıf değiştirerek geçen tüccar için zorunluluk geçiş tarihinde başlar (Elektronik Defter Genel Tebliği Sıra No: 1, 3.2.1/3 ve 3.2.6/3; Sıra No: 5 ile eklendi). Bu yüzden 2027'de bilanço esasına geçen tüccarın e-Defter başlangıcı da 1.1.2027'dir. Ayrıntı: <a href="/rehber/bilanco-esasina-gecis-2027">2027'de bilanço esasına geçiş</a>.</p>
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
<p>2025 ve 2026 tutarları Resmî Gazete ekinden okunmuştur. Son kontrol: 15.12.2026</p>
HTML, 66],

    'fatura-duzenleme-siniri' => ['Fatura Düzenleme Sınırı (VUK 232)', <<<'HTML'
<p>Bugün yürürlükteki fatura düzenleme sınırı {{deger:kdvtevkifat_alt_sinir}} TL'dir: bedeli bu tutarı aşan satış ve hizmetlerde fatura vermek ve almak zorunludur (VUK md. 232). Sınırın altında da alıcı isterse fatura verilmesi mecburidir.</p>
<h2>Yıllara göre fatura düzenleme sınırı</h2>
{{tablo:fatura-siniri}}
<p>Tutar her yıl yeniden değerleme oranıyla güncellenir ve VUK genel tebliğiyle ilan edilir. 2026 tutarı 588 Sıra No.lu Tebliğ ile belirlenmiştir. 2026 yeniden değerleme oranı %27,83 olarak ilan edildi (599 Sıra No.lu Tebliğ); 2027 sınırı ayrı tebliğle ilan edildiğinde tabloya eklenir.</p>
<h2>Kimler fatura vermek zorundadır?</h2>
<p>VUK md. 232'ye göre birinci ve ikinci sınıf tüccarlar, kazancı basit usulde tespit edilenler, defter tutmakla yükümlü çiftçiler ve serbest meslek erbabı, sattıkları mal ya da yaptıkları işler için fatura vermek; alıcı da fatura istemek ve almak zorundadır.</p>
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
<li><strong>KDV tevkifatı alt sınırı:</strong> kısmi tevkifata tabi işlemlerde KDV dahil bedel fatura sınırını aşmıyorsa tevkifat uygulanmaz (KDV Genel Uygulama Tebliği I/C-2.1.3.4.1). Örneğin 2026'da KDV dahil 11.800 TL'lik hizmette tevkifat yapılmaz. Bkz. <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifat hesaplama</a>.</li>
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
<p>Tablodaki 2025 ve 2026 tutarları Resmî Gazete'de yayımlanan 577 ve 588 Sıra No.lu tebliğlerden alınmıştır. Bilgilendirme amaçlıdır. Son kontrol: 15.12.2026</p>
HTML, 68],

    'damga-vergisi-oranlari' => ['Damga Vergisi Oranları ve Tutarları: (1) Sayılı Tablo', <<<'HTML'
<p>Bugün yürürlükteki damga vergisi oranı sözleşmelerde binde {{deger:damga_sozlesme_binde}}, kira sözleşmelerinde binde {{deger:damga_kira_binde}}, ücret ödemelerinde binde {{deger:damga_ucret_binde}} olarak uygulanır. Beyannamelerdeki maktu tutar 2026'da KDV beyannamesinde 791,00 TL, kurumlar vergisi beyannamesinde 1.605,80 TL'dir. 488 sayılı Kanuna ekli (1) sayılı tablo aşağıdadır.</p>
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
<li><strong>Kira sözleşmesi:</strong> vergi sözleşme süresinin toplam kira bedelinden hesaplanır; süre belirsizse yıllık bedel esas alınır.</li>
<li><strong>Üst sınır:</strong> bir kâğıt için hesaplanan nispi vergi 2026'da 29.115.961,10 TL'yi aşamaz (DVK md. 14/1).</li>
<li><strong>Ücretler:</strong> asgari ücrete isabet eden kısım damga vergisinden istisnadır; bordrodaki tutar için <a href="/araclar/maas-hesaplama">maaş hesaplama</a> aracını kullanın.</li>
<li><strong>Elektronik kâğıtlar:</strong> elektronik sözleşmeler de vergiye tabidir (DVK md. 1).</li>
<li><strong>İstisnalar:</strong> damga vergisinden istisna kâğıtlar (2) sayılı tablodadır, bu sayfada listelenmez.</li>
</ul>
<h2>2026 tutarları nasıl belirlendi, 2027 ne zaman?</h2>
<p>2026 maktu tutarları ve üst sınır, 2025 tutarlarının %18,95 artırılmasıyla belirlenmiştir: 2025 yeniden değerleme oranı %25,49 iken Cumhurbaşkanı Kararı (10783) ile daha düşük artış uygulanmıştır. Tutarlar Damga Vergisi Kanunu Genel Tebliği (Seri No: 71) ile ilan edilmiştir. 2027 tutarları henüz yayımlanmamıştır; 2026 yeniden değerleme oranı %27,83'tür ve Cumhurbaşkanı daha düşük bir oran belirleyebilir.</p>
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
<p>Tablo Resmî Gazete'deki tebliğ ekinden satır satır okunmuştur. Bilgilendirme amaçlıdır. Son kontrol: 02.12.2026</p>
HTML, 70],

    'parametre-merkezi' => ['Parametre Merkezi: Sitede Kullanılan Oran ve Tutarlar', <<<'HTML'
<p>Bu sayfa, sitedeki hesaplama araçlarının bugün kullandığı vergi, SGK, harç ve faiz parametrelerini değer, birim, yürürlük ve dayanakla tek tabloda listeler; örneğin aylık gecikme zammı %{{deger:gecikme_zammi_aylik}}, brüt asgari ücret {{deger:asgari_ucret_brut}} TL.</p>
<h2>Parametre tablosu</h2>
<p>Tablo, araçların hesapta kullandığı değerlerden her açılışta yeniden üretilir. Bir oran yıl içinde değiştiyse (ör. gecikme zammı) yeni değer yürürlük tarihiyle gösterilir. Parametre adı, onu kullanan araca ya da oran sayfasına bağlanır; tablo biçimindeki değerlerin ayrıntısı oradadır.</p>
{{tablo:parametreler}}
<h2>Sütunlar</h2>
<ul>
<li><strong>Yürürlük:</strong> "… yılı" yıllık güncellenen tutarlarda o yılın değeri; "… itibarıyla" yıl içinde değişen oranın yürürlük tarihi; "Güncel" kanun ya da karar değişene kadar geçerli değer.</li>
<li><strong>Dayanak:</strong> değerin dayandığı kanun maddesi, karar ya da tebliğ; altında resmî kaynak.</li>
<li><strong>Güncelleme:</strong> değişme sıklığı (yıllık, altı aylık, olay bazlı, kanun değişikliğinde).</li>
</ul>
<h2>2027 tutarları</h2>
<p>2026 yeniden değerleme oranı %27,83 olarak ilan edildi (599 Sıra No.lu VUK Genel Tebliği, Resmî Gazete 24.11.2026). 2027 maktu tutarları (VUK hadleri, harçlar, damga vergisi, MTV, gelir vergisi tarifesi gibi) ayrı tebliğlerle genellikle Aralık sonunda yayımlanır; yayımlandıkları gün bu tabloya işlenir. Tahmini tutar gösterilmez.</p>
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
<p>Tutarlar resmî kaynakta yayımlandıktan sonra güncellenir. Bilgilendirme amaçlıdır; kesin değer için ilgili mevzuat metni esas alınır. Dayanak eşlemesi son kontrol: 02.12.2026</p>
HTML, 72],
    'ticaret-sicili-harclari' => ['Ticaret Sicili Harçları: Tescil Harcı, TTSG İlanı ve Oda Ücretleri', <<<'HTML'
<p>Şirket kuruluşunda, adres ve unvan değişikliğinde, şube açılışında ve kapanışta ticaret siciline ödenen harçlar tüm Türkiye'de aynıdır: 492 sayılı Harçlar Kanunu'na ekli (1) sayılı tarifenin C bölümündedir ve 2026 tutarları Harçlar Kanunu Genel Tebliği (Seri No: 98) ile ilan edilmiştir. Türkiye Ticaret Sicili Gazetesi (TTSG) ilan ücreti kelime sayısına göre hesaplanır; oda hizmet ücretleri ise her odanın kendi tarifesine göre değişir. Aşağıdaki tablolar <a href="/araclar/sirket-kurulus-masrafi-hesaplama">şirket kuruluş masrafı hesaplama</a> aracının kullandığı güncel tutarlardan üretilir.</p>
<h2>Tescil harçları</h2>
<p>Anonim, limited şirket ve kooperatiflerin kuruluşu, sermaye artırımı, pay devri, birleşme, bölünme ve tür değişikliği işlemleri harçtan müstesnadır (HK md. 123/2). Kollektif ve adi komandit şirketin kuruluşu ise harca tabidir. Temsilci harcı tescil edilen her kişi için ayrı alınır; şube açılışında şube müdürü için de ödenir.</p>
{{tablo:ts-harclar}}
<h2>Belge harçları</h2>
{{tablo:ts-belge}}
<p>Sicil tasdiknamesi harcı İstanbul Ticaret Odası uygulamasında gerçek kişi, kollektif ve komandit kuruluşunda, her şube açılışında ve merkez naklinde tescil harcına eklenir.</p>
<h2>TTSG ilan ücretleri</h2>
<p>TTSG ilan ücretleri 5174 sayılı Kanun md. 71'e göre Türkiye Ticaret Sicili Gazetesi Komitesinin teklifi ve Ticaret Bakanlığının onayıyla belirlenen tarifeyle alınır ve ülke genelinde tektir. Aşağıdaki birim fiyatlar İstanbul Ticaret Odası 2026 tablosundan (1 Ocak 2026 itibarıyla) alınmıştır; Gazete'nin kendi tarifesinden doğrulanamamıştır. İlan ücreti bir kez alınır, ilan üç kez yayımlanır. İşin bırakılması ve re'sen silme ilanları ücretsizdir (5174 md. 10).</p>
{{tablo:ts-ttsg}}
<h2>Oda hizmet ücretleri (İstanbul)</h2>
<p>Odaların ticaret sicili hizmet ücretleri oda meclisinin onayladığı tarifeyle belirlenir (5174 md. 26). Tutarlar yalnız İstanbul Ticaret Odası için geçerlidir. Oda kayıt ücreti her odada brüt asgari ücretin %10'u ile %50'si arasındadır; sermayeye göre belirlenen dereceye bağlıdır.</p>
{{tablo:ts-oda}}
<h2>Örnek: İstanbul'da hangi işlem ne kadar tutar?</h2>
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
<p>2026 harç tutarları, 2025 tutarlarının Cumhurbaşkanı Kararı (10783) ile %18,95 artırılmasıyla belirlenmiştir. 2027 harç tutarları henüz yayımlanmamıştır; Harçlar Kanunu Genel Tebliği ile Aralık sonunda ilan edilmesi beklenir. 2026 yeniden değerleme oranı %27,83'tür ve Cumhurbaşkanı daha düşük bir oran belirleyebilir. TTSG ve oda tarifeleri Ocak 2027'de yenilenir.</p>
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
<p>Harç ve belge harcı tutarları Resmî Gazete'deki tebliğ ekinden okunmuştur. TTSG ve oda tutarları İstanbul Ticaret Odası 2026 tablosuna dayanır. Bilgilendirme amaçlıdır. Son kontrol: 02.12.2026</p>
HTML, 74],
    'memur-maas-katsayilari' => ['Memur Maaş Katsayıları 2026: Aylık, Taban ve Yan Ödeme', <<<'HTML'
<p>1 Temmuz – 31 Aralık 2026 döneminde memur aylık katsayısı 1,575512, taban aylık katsayısı 25,794915, yan ödeme katsayısı 0,499649'dur. Katsayılar Hazine ve Maliye Bakanlığının 02.07.2026 tarihli ve 5 Sıra No.lu "Mali ve Sosyal Haklar" Genelgesi ile belirlenmiştir. Ocak 2027 katsayıları henüz açıklanmamıştır.</p>
<h2>Memur maaş katsayıları tablosu</h2>
<p>Tablo, 2024'ten bu yana her altı aylık dönemde uygulanan katsayıları, aylık katsayının bir önceki döneme göre artışını ve katsayıyı belirleyen genelgenin künyesini gösterir. Yeni dönemin katsayıları genelge yayımlandığında tabloya eklenir; tahmini katsayı gösterilmez.</p>
{{tablo:memur-katsayi}}
<h2>Katsayılar ne işe yarar?</h2>
<p>Devlet memurunun aylığı TL olarak değil, gösterge puanlarıyla tanımlanır. 657 sayılı Devlet Memurları Kanunu'nun 154. maddesine göre bu puanlar katsayılarla çarpılarak TL'ye çevrilir. Üç ayrı katsayı vardır:</p>
<ul>
<li><strong>Aylık katsayı:</strong> aylık gösterge tablosundaki rakamlara (derece ve kademeye göre gösterge), ek göstergeye ve kıdem aylığı göstergesine uygulanır.</li>
<li><strong>Taban aylık katsayısı:</strong> bütün memurlar için aynı olan memuriyet taban aylığı göstergesine (1.000) uygulanır.</li>
<li><strong>Yan ödeme katsayısı:</strong> iş güçlüğü, iş riski, temininde güçlük ve mali sorumluluk zamlarının puanlarına uygulanır; bu puanlar kadro ve unvana göre değişir.</li>
</ul>
<p>Kanuna göre katsayılardaki değişiklik aylıklarda artış veya eksiliş sayılmaz; yani memur maaş zammı, katsayıların yükseltilmesiyle yapılır.</p>
<h2>Katsayılar ne zaman ve nasıl belirlenir?</h2>
<p>Katsayılar her yıl Ocak ve Temmuz'da, altı aylık dönemler için belirlenir. 2026 ve 2027 yıllarının artış oranları, Kamu Görevlileri Hakem Kurulunun 2025/1 sayılı Kararı ile belirlenmiştir (Resmî Gazete 27.08.2025, sayı 32999): 1 Ocak 2026 %11, 1 Temmuz 2026 %7, 1 Ocak 2027 %5, 1 Temmuz 2027 %4. Önceki altı ayda enflasyon bu oranı aşarsa aradaki fark (enflasyon farkı) da eklenir. Hazine ve Maliye Bakanlığı bu iki unsuru birleştirerek katsayıları genelgeyle ilan eder; genelge Resmî Gazete'de değil, Bakanlığın internet sitesinde yayımlanır.</p>
<p>Örneğin Temmuz 2026'da toplu sözleşme artışı %7, Ocak–Haziran 2026 enflasyon farkı yaklaşık %6,09 idi; ikisinin birleşimiyle aylık katsayı 1,387871'den 1,575512'ye, yani %13,52 yükseldi. Ocak 2026 döneminde ise Hakem Kurulu kararı gereği taban aylık katsayısına ayrıca "1" eklendiği için taban aylık katsayısı diğer katsayılardan daha fazla arttı.</p>
<h2>Nasıl hesaplanır?</h2>
<p>Aşağıdaki örnekler 1 Temmuz – 31 Aralık 2026 katsayılarıyla hesaplanmıştır:</p>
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
<p>Gösterge rakamları 657 sayılı Kanun'un 43. maddesindeki aylık gösterge tablosundan alınır (1. derecede kademeler 1.320–1.500, 15. derecede 500–540). Kıdem aylığında en çok 25 yıl dikkate alınır. Yan ödeme puanı unvana göre değiştiğinden tablodaki 800 puan yalnızca örnektir.</p>
<h3>Örnek: kıdem tazminatı tavanı da bu katsayılardan çıkar</h3>
<p>İşçilere ödenecek kıdem tazminatının yıllık tavanı, en yüksek devlet memurunun bir hizmet yılı için alacağı emekli ikramiyesidir ve aynı genelgede ilan edilir. Temmuz 2026 katsayılarıyla: (1.500 gösterge + 8.000 ek gösterge + 500 kıdem göstergesi) × 1,575512 = 15.755,12 TL; taban aylığı 25.794,92 TL; ek gösterge ve göstergenin aylık katsayıyla çarpımının %215'i 32.179,83 TL. Toplam 73.729,87 TL, genelgede ilan edilen tavanla aynıdır (bkz. <a href="/oranlar/kidem-tazminati-tavani">kıdem tazminatı tavanı</a>).</p>
<h2>Katsayı artışı maaş artışına eşit mi?</h2>
<p>Aylık, taban aylık ve yan ödeme katsayıları aynı oranda arttığında, katsayıya bağlı brüt kalemler de aynı oranda artar. Net maaştaki artış ise farklı olabilir: gelir vergisi dilimi yıl içinde yükselir, toplu sözleşme ikramiyesi ve aile yardımı ayrı tutarlarla belirlenir, 375 sayılı KHK'ye göre yapılan ek ödemeler kendi kurallarına tabidir. Bu nedenle katsayı artışı brüt maaş artışını gösterir, net artışı göstermez.</p>
<h2>Ocak 2027 katsayıları ne zaman belli olur?</h2>
<p>Ocak 2027 katsayıları, TÜİK'in Aralık 2026 enflasyonunu açıklamasından (beklenen tarih {{tufe:yayim-2026-12}}; TÜİK yayım takvimi yayımlanınca kesinleşir) sonra yayımlanacak genelgeyle belirlenecektir. Toplu sözleşmedeki artış %5'tir; Temmuz–Aralık 2026 enflasyonu %7'yi aşarsa aşan kısım enflasyon farkı olarak eklenir. Artış oranını kendi maaşınız üzerinde denemek için <a href="/araclar/memur-maas-zammi-hesaplama">memur maaş zammı hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Sık sorulan sorular</h2>
<h3>2026 Temmuz memur maaş katsayısı kaç?</h3>
<p>1 Temmuz – 31 Aralık 2026 döneminde aylık katsayı 1,575512, taban aylık katsayısı 25,794915, yan ödeme katsayısı 0,499649'dur (Hazine ve Maliye Bakanlığı Genelgesi, 02.07.2026, Sıra No: 5).</p>
<h3>2026 Ocak memur maaş katsayısı kaç?</h3>
<p>1 Ocak – 30 Haziran 2026 döneminde aylık katsayı 1,387871, taban aylık katsayısı 22,722793, yan ödeme katsayısı 0,440141'dir (Genelge, 06.01.2026, Sıra No: 1).</p>
<h3>Taban aylık katsayısı neden diğerlerinden farklı arttı?</h3>
<p>Kamu Görevlileri Hakem Kurulunun 2025/1 sayılı Kararı, 1 Ocak – 30 Haziran 2026 dönemi taban aylık katsayısına "1" eklenmesini öngördü. Bu nedenle Ocak 2026'da aylık katsayı %18,60 artarken taban aylık katsayısı yaklaşık %24,06 arttı. Temmuz 2026'da üç katsayı da aynı oranda (%13,52) arttı.</p>
<h3>Katsayılar Resmî Gazete'de yayımlanır mı?</h3>
<p>Hayır. Katsayılar Hazine ve Maliye Bakanlığı Kamu Mali Yönetim ve Dönüşüm Genel Müdürlüğünün "Mali ve Sosyal Haklar" konulu genelgesiyle duyurulur. Artış oranlarının dayanağı olan Hakem Kurulu kararı ise Resmî Gazete'de yayımlanmıştır.</p>
<h3>Memur emeklisinin aylığı da bu katsayılarla mı değişir?</h3>
<p>5434 sayılı Kanun kapsamındaki memur emeklilerinin aylıkları memur katsayılarına bağlıdır; bu nedenle memur emeklisi de çalışan memurla aynı oranda artış alır. Emekli ikramiyesi de emeklilik tarihindeki katsayılarla hesaplanır.</p>
<h3>Ocak'ta mı Temmuz'da mı emekli olmak ikramiyeyi artırır?</h3>
<p>Emekli ikramiyesi, ilişiğin kesildiği tarihte yürürlükte olan katsayılarla hesaplanır. Temmuz 2026 katsayıları Ocak 2026'ya göre %13,52 yüksek olduğundan, aynı hizmet süresiyle Temmuz'dan sonra ayrılanın ikramiyesi daha yüksektir.</p>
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
<p>2024/1–2026/2 katsayıları Bakanlığın yayımladığı genelge metinleriyle karşılaştırılmıştır; 07.07.2025 tarihli genelgenin değerleri genelge metninin aktarımından alınmış ve bir önceki ile bir sonraki genelgedeki artış oranlarıyla doğrulanmıştır. Bilgilendirme amaçlıdır; bordroda kurumunuzun uyguladığı genelge esastır. Son kontrol: 02.12.2026</p>
HTML, 76],
    // Eksik oran sayfaları (eleştiri 3; migration 0070): güncel değer yer tutucularla, tarihçe tabloları OranTablolari'dan
    // ({{tablo:reeskont-tarihce}}, {{tablo:kredikarti-tarihce}}, {{tablo:yasal-faiz}}, {{tablo:ticari-faiz}}, {{tablo:zam-tarihce}}),
    // döviz kurları RateWidgets'tan ({{tablo:doviz-kurlari}}, TcmbKur önbelleği). Sabit sayılar yalnız "… örneği" işaretli tarihli örneklerde.
    'yasal-faiz-orani' => ['Yasal Faiz Oranı: Kanuni ve Ticari Temerrüt Faizi', <<<'HTML'
<p>Bugün yürürlükteki kanuni (yasal) faiz oranı yıllık %{{yasalfaiz:oran}} ({{yasalfaiz:baslangic}} tarihinden beri), ticari işlerde istenebilecek temerrüt (avans) faizi yıllık %{{yasalfaiz:ticari}}. Oranlar 3095 sayılı Kanun'a göre TCMB reeskont ve avans oranlarından belirlenir; aşağıda tüm dönemler ve hesap örneği yer alır.</p>
<h2>Güncel yasal faiz oranı</h2>
<p>Sözleşmede faiz oranı kararlaştırılmamış para borçlarında uygulanan kanuni faiz bugün yıllık <strong>%{{yasalfaiz:oran}}</strong>; bir önceki oran yıllık %{{yasalfaiz:onceki-oran}} idi. Ticari iş niteliğindeki borçlarda alacaklı, TCMB avans oranına bağlı ticari temerrüt faizini isteyebilir; bu yarıyıl için oran yıllık <strong>%{{yasalfaiz:ticari}}</strong>. Bir sonraki oranı belirleyecek gün {{yasalfaiz:sonraki-gun}} tarihidir; o günkü TCMB oranı belli olmadan yeni oran tabloya yazılmaz.</p>
<h2>Kanuni faiz oranları tablosu</h2>
<p>Tablo sitedeki kanuni faiz ve TCMB reeskont tarihçelerinden üretilir; TCMB oranı değiştiğinde ya da yeni yarıyıl başladığında kendiliğinden güncellenir.</p>
{{tablo:yasal-faiz}}
<h2>Ticari temerrüt (avans) faizi tablosu</h2>
{{tablo:ticari-faiz}}
<h2>Dayanak: 3095 sayılı Kanun</h2>
<p>3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun'un 1. maddesi, 7589 sayılı Kanun ile değiştirilmiştir (yürürlük 31.07.2026). Buna göre Türk Borçlar Kanunu ve Türk Ticaret Kanunu'na göre faiz ödenmesi gereken hallerde oran sözleşmeyle belirlenmemişse faiz, TCMB'nin önceki yılın 31 Aralık günü uyguladığı reeskont oranının yüzde sekseni üzerinden ödenir. 30 Haziran günkü reeskont oranı 31 Aralık oranından beş puan veya daha çok farklıysa yılın ikinci yarısında 30 Haziran oranının yüzde sekseni uygulanır. Bu değişiklikten önce oran Bakanlar Kurulu ve Cumhurbaşkanı kararlarıyla belirleniyordu.</p>
<p>Kanunun 2. maddesine göre temerrüde düşen borçlu, sözleşmede aksi kararlaştırılmadıkça kanuni faiz oranında temerrüt faizi öder. TCMB'nin önceki yılın 31 Aralık günü kısa vadeli avanslar için uyguladığı faiz oranı kanuni faizden yüksekse, ticari işlerde temerrüt faizi bu oran üzerinden istenebilir; 30 Haziran avans oranı beş puan veya daha çok farklıysa yılın ikinci yarısında o oran geçerlidir. 3. madde gereği kanuni faiz ve temerrüt faizinde mürekkep (bileşik) faiz yürütülmez. Güncel TCMB oranları için <a href="/oranlar/reeskont-ve-avans-faiz-orani">reeskont ve avans faiz oranı</a> sayfasına bakabilirsiniz.</p>
<h2>Nasıl uygulanır?</h2>
<ol>
<li>Borcun adi mi ticari mi olduğunu belirleyin: ticari işte alacaklı avans faizini, adi işte kanuni faizi isteyebilir.</li>
<li>Faiz başlangıç gününü (temerrüt tarihi; kesin vadeli borçlarda vade günü, diğerlerinde ihtarın ulaştığı gün) ve bitiş gününü belirleyin.</li>
<li>Süreyi oranın değiştiği tarihlere göre dönemlere bölün; her dönemin faizini o dönemin oranıyla basit faiz olarak hesaplayın: <code>Faiz = Anapara × Oran × Gün / 36.500</code>.</li>
<li>Dönemlerin faizlerini toplayın.</li>
</ol>
<h3>2026 ikinci yarı ticari alacak örneği</h3>
<p>Sabit örnek, 2026'nın ikinci yarısındaki oranlarla hazırlanmıştır. 50.000 TL'lik alacakta temerrüt tarihi 01.09.2026, ödeme tarihi 30.11.2026 olsun (başlangıç günü hariç, bitiş günü dahil 90 gün; 365 gün esası):</p>
<table>
<thead><tr><th>Faiz türü</th><th>Hesap</th><th>Faiz</th></tr></thead>
<tbody>
<tr><td>Kanuni faiz (%31)</td><td>50.000 × 31 × 90 / 36.500</td><td>3.821,92 TL</td></tr>
<tr><td>Ticari temerrüt faizi (%39,75)</td><td>50.000 × 39,75 × 90 / 36.500</td><td>4.900,68 TL</td></tr>
</tbody>
</table>
<p>Aynı borç adi bir borçsa alacaklı 3.821,92 TL kanuni faiz, ticari bir borçsa 4.900,68 TL temerrüt faizi isteyebilir. Süre oran değişikliği içeriyorsa (ör. 2026'da 31.07.2026'dan önceki günler için %24) dönemler ayrı hesaplanır.</p>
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
<p>2027'nin ilk yarısı için oran, TCMB'nin 31.12.2026 günü uyguladığı reeskont oranının yüzde sekseni olacaktır; bu nedenle 31 Aralık 2026 geçmeden kesin oran yoktur. TCMB reeskont oranını 17 Aralık 2026'da %36,75'e indirdi (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261217-4.pdf">Resmî Gazete 17.12.2026, sayı 33463</a>). Bu oran 31 Aralık'a kadar değişmezse 2027'nin kanuni faizi %29,40, ticari işlerdeki temerrüt faizi %37,75 olur. 30 Haziran 2027 oranı beş puan veya daha çok farklıysa ikinci yarı için oran yeniden belirlenir.</p>
<h3>Yasal faiz ile ticari faiz arasındaki fark nedir?</h3>
<p>Kanuni faiz her türlü para borcunda, sözleşmede oran yoksa uygulanır. Ticari temerrüt faizi yalnız ticari işlerde istenebilir ve TCMB avans oranına bağlıdır; avans oranı kanuni faizden düşükse kanuni faiz uygulanır.</p>
<h3>Vergi borçlarına yasal faiz uygulanır mı?</h3>
<p>Hayır. Vadesinde ödenmeyen vergi ve SGK prim borçlarına 6183 sayılı Kanun'a göre gecikme zammı uygulanır; oran için <a href="/oranlar/gecikme-zammi-ve-tecil-faizi-orani">gecikme zammı ve tecil faizi</a> sayfasına bakabilirsiniz.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3095&amp;MevzuatTur=1&amp;MevzuatTertip=5">3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun</a> (md. 1, 2 ve 3; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7589&amp;MevzuatTur=1&amp;MevzuatTertip=5">7589 sayılı Kanun</a> ile değişik md. 1, <a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731.htm">RG 31.07.2026</a>)</li>
<li><a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Temel+Faaliyetler/Para+Politikasi/Reeskont+ve+Avans+Faiz+Oranlari">TCMB, Reeskont ve Avans Faiz Oranları</a></li>
<li>Cumhurbaşkanı Kararı 8485 (01.06.2024'ten itibaren yıllık %24)</li>
</ul>
<p>Oranlar TCMB tablosu ve mevzuat.gov.tr'deki kanun metniyle karşılaştırılmıştır. Bilgilendirme amaçlıdır; uyuşmazlıkta faiz türü ve başlangıç tarihi mahkeme ya da icra dairesince belirlenir. Son kontrol: 24.12.2026</p>
HTML, 61],

    'reeskont-ve-avans-faiz-orani' => ['TCMB Reeskont ve Avans Faiz Oranı: Güncel Oran ve Tarihçe', <<<'HTML'
<p>TCMB reeskont (iskonto) oranı bugün yıllık %{{reeskont:oran}}, avans faiz oranı yıllık %{{reeskont:avans}} ({{reeskont:baslangic}} tarihinden beri). Senet reeskontu, kanuni faiz ve ticari temerrüt faizi bu oranlara bağlıdır; aşağıda 2019'dan bu yana tüm değişiklikler yer alır.</p>
<h2>Güncel reeskont ve avans faiz oranı</h2>
<p>Türkiye Cumhuriyet Merkez Bankası'nın reeskont işlemlerinde uyguladığı iskonto oranı yıllık <strong>%{{reeskont:oran}}</strong>, avans işlemlerinde uyguladığı faiz oranı yıllık <strong>%{{reeskont:avans}}</strong>; oranlar {{reeskont:baslangic}} tarihinden beri geçerlidir. Bir önceki dönemde ({{reeskont:onceki-baslangic}} tarihinden itibaren) reeskont oranı %{{reeskont:onceki-oran}}, avans oranı %{{reeskont:onceki-avans}} idi.</p>
<h2>Reeskont ve avans faiz oranları tarihçesi</h2>
<p>Tablo, hesaplama araçlarının kullandığı güncel orandan üretilir. TCMB yeni oran ilan ettiğinde tabloya yeni satır eklenir ve bu sayfadaki güncel oran cümleleri de kendiliğinden değişir.</p>
{{tablo:reeskont-tarihce}}
<h2>Dayanak ve kullanıldığı yerler</h2>
<p>Reeskont ve avans faiz oranlarını TCMB belirler ve "Reeskont ve Avans Faiz Oranları" sayfasında yürürlük tarihiyle ilan eder. Reeskont oranı vadesine en çok 3 ay kalan senetler karşılığında uygulanan iskonto oranıdır. Oranlar şu hesaplarda kullanılır:</p>
<ul>
<li><strong>Senet reeskontu (VUK md. 281 ve 285):</strong> Faiz oranı yazılı olmayan senetler değerleme gününün kıymetine indirilirken TCMB'nin resmî iskonto haddi, yani reeskont oranı kullanılır.</li>
<li><strong>Kanuni faiz (3095 md. 1):</strong> 7589 sayılı Kanun'dan sonra kanuni faiz, önceki yılın 31 Aralık reeskont oranının yüzde sekseninedir (bkz. <a href="/oranlar/yasal-faiz-orani">yasal faiz oranı</a>).</li>
<li><strong>Ticari temerrüt faizi (3095 md. 2):</strong> Ticari işlerde temerrüt faizi önceki yılın 31 Aralık avans oranı üzerinden istenebilir.</li>
</ul>
<h2>Nasıl uygulanır?</h2>
<p>Değerleme ya da faiz başlangıç gününde yürürlükte olan oran kullanılır. TCMB oranı yılda birkaç kez değiştirebildiği için tarihçede değerleme gününden önceki son satırın oranı esas alınır. Reeskontta dış iskonto formülü <code>Reeskont = Nominal × Oran × Gün / 36.000</code>, iç iskonto formülü <code>Nominal × Oran × Gün / (36.000 + Oran × Gün)</code> şeklindedir.</p>
<h3>30.06.2026 geçici dönem değerlemesi örneği</h3>
<p>Sabit örnek, 30.06.2026'da yürürlükteki %38,75 reeskont oranıyla hazırlanmıştır. İşletmenin 30.09.2026 vadeli, 100.000 TL nominal değerli, faiz oranı yazılı olmayan bir alacak senedi olsun. Değerleme günü ile vade arasında 92 gün vardır:</p>
<ul>
<li>Dış iskontoyla reeskont: 100.000 × 38,75 × 92 / 36.000 = <strong>9.902,78 TL</strong></li>
<li>Senedin değerlenmiş tutarı: 100.000 − 9.902,78 = 90.097,22 TL</li>
</ul>
<p>Örneğin 17.09.2025–19.12.2025 arasındaki bir değerlemede oran %41,25'tir.</p>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/reeskont-hesaplama">Reeskont hesaplama</a>: alacak ve borç senetlerini değerleme gününe göre iç veya dış iskontoyla reeskont eder, oranı tarihçeden seçer.</li>
<li><a href="/araclar/yasal-faiz-hesaplama">Yasal faiz hesaplama</a>: kanuni ve ticari temerrüt faizini bu tarihçeden türetilen oranlarla hesaplar.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>TCMB reeskont oranı şu an kaç?</h3>
<p>{{reeskont:baslangic}} tarihinden beri reeskont (iskonto) oranı yıllık %{{reeskont:oran}}, avans faiz oranı yıllık %{{reeskont:avans}}.</p>
<h3>Reeskont oranı ile politika faizi aynı mı?</h3>
<p>Hayır. Politika faizi TCMB'nin bir hafta vadeli repo ihale faiz oranıdır ve Para Politikası Kurulu kararıyla açıklanır. Reeskont ve avans oranları ayrı ilan edilir; değişiklikleri çoğu zaman politika faizinden sonra ve farklı tarihlerde yürürlüğe girer.</p>
<h3>Yıl sonu reeskontunda hangi oran kullanılır?</h3>
<p>Değerleme gününde (31 Aralık) yürürlükte olan oran kullanılır. Senette faiz oranı yazılıysa o oran esas alınır; yazılı değilse TCMB reeskont oranı uygulanır.</p>
<h3>Avans faiz oranı nerede kullanılır?</h3>
<p>Uygulamada en çok ticari temerrüt faizinde kullanılır: 3095 sayılı Kanun'un 2. maddesine göre ticari işlerde, avans oranı kanuni faizden yüksekse temerrüt faizi bu oran üzerinden istenebilir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Temel+Faaliyetler/Para+Politikasi/Reeskont+ve+Avans+Faiz+Oranlari">TCMB, Reeskont ve Avans Faiz Oranları</a> (1990'dan bu yana yürürlük tarihli tablo)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 281 ve md. 285</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3095&amp;MevzuatTur=1&amp;MevzuatTertip=5">3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun</a>, md. 1 ve md. 2</li>
</ul>
<p>Tarihçe TCMB tablosuyla satır satır karşılaştırılmıştır. Son kontrol: 02.12.2026</p>
HTML, 63],

    'kredi-karti-azami-faiz-oranlari' => ['Kredi Kartı Azami Faiz Oranları: TCMB Akdi ve Gecikme Faizi', <<<'HTML'
<p>{{kredikarti:baslangic}} tarihinden itibaren TCMB azami kredi kartı faiz oranları aylık: dönem borcu {{kredikarti:sinir-1}} TL altındaki kartlarda akdi %{{kredikarti:akdi-1}}, gecikme %{{kredikarti:gecikme-1}}; {{kredikarti:sinir-2}} TL üzerinde akdi %{{kredikarti:akdi-3}}, gecikme %{{kredikarti:gecikme-3}}. Üç dilimin tamamı, önceki dönemler ve hesap örneği aşağıdadır.</p>
<h2>Güncel azami faiz oranları</h2>
<p>Bankalar kredi kartı borçlarında TCMB'nin ilan ettiği azami oranların üzerinde faiz uygulayamaz. Oran ekstredeki dönem borcuna göre üç dilimde belirlenir: {{kredikarti:sinir-1}} TL altı, {{kredikarti:sinir-1}}–{{kredikarti:sinir-2}} TL arası ve {{kredikarti:sinir-2}} TL üzeri. Kurumsal kartlarda borç tutarına bakılmaksızın en üst dilim uygulanır.</p>
{{tablo:kredikarti}}
<h3>1 Ocak 2027'de dilim sınırları değişiyor</h3>
<p>18 Aralık 2026 tarihli Resmî Gazete'de çıkan 2026/14 sayılı Tebliğ birinci sınırı 30.000 TL'den 40.000 TL'ye, ikinci sınırı 180.000 TL'den 200.000 TL'ye yükseltti. Dönem borcu 40.000 TL'nin altında kalan kart en düşük orandan yararlanacak. Ocak ayının oranlarını TCMB ayrıca ilan eder.</p>
<h2>Azami faiz oranları tarihçesi</h2>
<p>TCMB oranları her ay ilan eder (genellikle ayın son haftasında, izleyen ayın ilk gününden geçerli). Tabloda yalnız oranın değiştiği aylar ayrı satırdır.</p>
{{tablo:kredikarti-tarihce}}
<h2>Dayanak</h2>
<p>5464 sayılı Banka Kartları ve Kredi Kartları Kanunu'nun 26. maddesi, kredi kartı işlemlerinde uygulanacak azami akdi ve gecikme faiz oranlarının TCMB tarafından belirlenmesini öngörür ve kart borçlarında bileşik faizi yasaklar. TCMB, Kredi Kartı İşlemlerinde Uygulanacak Azami Faiz Oranlarına İlişkin Tebliğ (Sayı: 2020/16) çerçevesinde ilan eder. TCMB tablosunda nakit çekim, kredili mevduat hesabı ve yabancı para kartlar için ayrı oranlar da vardır; bu sayfadaki tablolar Türk lirası alışveriş borcuna ilişkindir. Asgari ödeme oranları ise BDDK kararıyla kart limitine göre belirlenir.</p>
<h2>Nasıl uygulanır?</h2>
<ul>
<li><strong>Akdi faiz:</strong> Dönem borcunun ödenmeyen kısmına, hesap kesim tarihinden son ödeme tarihine kadar; son ödeme tarihinden sonra ise asgari ödeme tutarını aşan ödenmeyen kısma işler.</li>
<li><strong>Gecikme faizi:</strong> Asgari ödeme tutarının ödenmeyen kısmına, son ödeme tarihinden sonraki hesap kesim tarihine kadar işler.</li>
<li>Oran, ekstrenin hesap kesim tarihinde yürürlükte olan TCMB oranıdır; faiz tutarı üzerinden KKDF ve BSMV ayrıca alınır.</li>
</ul>
<h3>Aralık 2026 ekstresi örneği</h3>
<p>Sabit örnek, 01.12.2026'dan itibaren geçerli oranlarla: hesap kesim tarihi 05.12.2026, dönem borcu 20.000 TL (birinci dilim: akdi %3,08, gecikme %3,38), kart limiti 40.000 TL (asgari ödeme %20), son ödeme tarihine kadar ödenen 1.000 TL; kesim ile son ödeme arası 10 gün, son ödeme ile sonraki kesim arası 20 gün.</p>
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
<p><a href="/araclar/kredi-karti-gecikme-faizi-hesaplama">Kredi kartı gecikme faizi hesaplama</a> aracı, ekstre bilgileriyle asgari ödemeyi, akdi ve gecikme faizini, KKDF ve BSMV'yi hesap kesim tarihindeki TCMB oranıyla hesaplar; bankanızın daha düşük oranını da girebilirsiniz. Taksitli krediler için <a href="/araclar/kredi-hesaplama">kredi hesaplama</a> aracını kullanabilirsiniz.</p>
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
<li>TCMB Kredi Kartı İşlemlerinde Uygulanacak Azami Faiz Oranları Hakkında Tebliğ (Sayı: 2020/16) ve sınırları değiştiren <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261218-8.htm">2026/14 sayılı Tebliğ</a> (Resmî Gazete 18.12.2026, sayı 33464)</li>
</ul>
<p>Oranlar TCMB tablosuyla karşılaştırılmıştır (Ocak–Aralık 2026 ilanları). Son kontrol: 24.12.2026</p>
HTML, 65],

    'tcmb-doviz-kurlari' => ['TCMB Döviz Kurları: Bugünkü Döviz ve Efektif Kurlar', <<<'HTML'
<p>TCMB'nin bugün ilan ettiği gösterge niteliğindeki döviz kurları: ABD doları, euro, sterlin ve diğer para birimleri için döviz alış, döviz satış, efektif alış ve efektif satış kurları. Kurlar her iş günü saat 15.30 civarında ilan edilir; ilan saatinden önce ve tatil günlerinde son iş gününün kurları gösterilir.</p>
<h2>Bugünkü TCMB kurları</h2>
<p>Tablo, TCMB'nin günlük kur dosyasından alınıp sitede önbelleğe alınır. TCMB'ye ulaşılamazsa son başarılı tablo, tarihiyle ve uyarıyla gösterilir; kur hiçbir zaman tahmin edilmez.</p>
{{tablo:doviz-kurlari}}
<h2>Döviz ve efektif kur farkı</h2>
<ul>
<li><strong>Döviz kuru:</strong> Hesaplar arası (kaydi) işlemlerde, havale ve döviz cinsinden borç-alacak çevriminde kullanılır.</li>
<li><strong>Efektif kuru:</strong> Nakit (banknot) yabancı para alım satımında kullanılır.</li>
<li><strong>Alış ve satış:</strong> Alış kuru TCMB'nin yabancı parayı aldığı, satış kuru sattığı kurdur. Bankalar ve döviz büroları kendi kurlarını belirler.</li>
</ul>
<h2>Dayanak: vergide hangi kur kullanılır?</h2>
<p>213 sayılı Vergi Usul Kanunu'nun 280. maddesine göre yabancı paralar borsa rayici ile değerlenir; rayici olmayan paralar için Hazine ve Maliye Bakanlığı kur belirler. Bakanlığın yıl sonu değerleme tebliğlerinde kur ilan edilmeyen durumlarda TCMB kurlarının esas alınacağı; döviz cinsi yabancı paralarda döviz alış, efektif yabancı paralarda efektif alış (yoksa döviz alış) kurunun kullanılacağı belirtilir. Faturadaki yabancı para tutarı ise uygulamada fatura tarihindeki TCMB döviz satış kuruyla TL'ye çevrilir. Bir günün "geçerli" kuru, bir önceki iş günü TCMB'nin ilan ettiği ve o gün Resmî Gazete'de yayımlanan kurdur.</p>
<h2>Nasıl uygulanır?</h2>
<p>Yabancı para tutarı, ilgili kurla çarpılarak TL'ye çevrilir. Birimi 100 olan para birimlerinde (ör. Japon yeni) kur 100 birim içindir; tutar önce 100'e bölünür.</p>
<h3>02.12.2026 kurları örneği</h3>
<p>TCMB'nin 02.12.2026 tarihli (bülten 2026/227) kurlarıyla sabit örnek:</p>
<ul>
<li>1.000 ABD doları alacak, döviz alış kuruyla: 1.000 × 50,7677 = <strong>50.767,70 TL</strong></li>
<li>2.500 euro tutarlı fatura, döviz satış kuruyla: 2.500 × 55,2432 = <strong>138.108,00 TL</strong></li>
<li>Kasadaki 1.000 ABD doları nakit, efektif alış kuruyla: 1.000 × 50,7322 = <strong>50.732,20 TL</strong></li>
</ul>
<h2>Geçmiş tarihli kurlar ve hesaplama araçları</h2>
<ul>
<li><a href="/araclar/doviz-cevirici">Döviz çevirici</a>: 1996'dan bu yana herhangi bir günün TCMB kurlarıyla tutar çevirir; ilan edilen ve geçerli kur esasını seçebilirsiniz.</li>
<li><a href="/araclar/doviz-degerleme-hesaplama">Döviz değerleme hesaplama</a>: dönem sonu yabancı para kalemlerini değerleme günü kuruyla değerler ve kur farkını gösterir.</li>
<li><a href="/araclar/kur-farki-hesaplama">Kur farkı hesaplama</a>: fatura ve ödeme tarihleri arasındaki kur farkını ve KDV'sini hesaplar.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>TCMB kurları saat kaçta açıklanır?</h3>
<p>TCMB gösterge niteliğindeki kurları her iş günü saat 15.30 civarında ilan eder. Kurlar ertesi iş günü Resmî Gazete'de yayımlanır.</p>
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
<p>Kurlar TCMB'nin günlük XML dosyasından alınır. Bilgilendirme amaçlıdır. Son kontrol: 02.12.2026</p>
HTML, 67],

    'memur-ve-emekli-zam-oranlari' => ['Memur ve Emekli Zam Oranları: Ocak ve Temmuz Dönemleri', <<<'HTML'
<p>{{zam:son-donem}} döneminde SSK ve Bağ-Kur emeklileri %{{zam:ssk-oran}}, memurlar ve memur emeklileri %{{zam:memur-oran}} zam aldı. Sıradaki artış {{zam:sonraki-donem}} döneminde; {{zam:sonraki-veri-ay}} enflasyonu açıklanınca belli olur. 2024'ten bu yana tüm dönemler aşağıdadır.</p>
<h2>Son zam oranları</h2>
<p>{{zam:son-donem}} artışı: SSK (4/a) ve Bağ-Kur (4/b) emeklilerinin aylıkları önceki altı ayın TÜFE değişimi kadar, yani <strong>%{{zam:ssk-oran}}</strong> artırıldı. Memur aylıkları ve memur emeklilerinin aylıkları, %{{zam:memur-tsz}} toplu sözleşme artışı ve %{{zam:memur-fark}} enflasyon farkıyla toplam <strong>%{{zam:memur-oran}}</strong> arttı. En düşük emekli aylığı {{zam:en-dusuk-donem}} döneminden itibaren {{zam:en-dusuk}} TL'dir.</p>
<p>Sıradaki dönem: {{zam:sonraki-donem}}. SSK ve Bağ-Kur emeklisinin artışı, {{zam:sonraki-veri-ay}} TÜFE verisiyle (beklenen açıklama tarihi {{zam:sonraki-tarih}}) belli olacak altı aylık enflasyon kadardır. Memurlar için toplu sözleşme artışı %{{zam:sonraki-tsz}}; önceki altı ayın enflasyonu %{{zam:sonraki-esik}} toplu sözleşme oranını aşarsa aşan kısım enflasyon farkı olarak eklenir. Oran açıklanmadan tahmin yazılmaz.</p>
<h2>Zam oranları tablosu</h2>
<p>Tablo, hesaplama araçlarının kullandığı güncel değerlerden üretilir: altı aylık TÜFE değişimi (TÜİK), memur toplu sözleşme oranları ve memur aylık katsayıları (Hazine ve Maliye Bakanlığı genelgeleri). TÜİK yeni veriyi açıkladığında tablo ve bu sayfadaki cümleler kendiliğinden güncellenir.</p>
{{tablo:zam-tarihce}}
<h2>Dayanak</h2>
<ul>
<li><strong>SSK ve Bağ-Kur emeklileri:</strong> 5510 sayılı Kanun'un 55. maddesinin ikinci fıkrasına göre gelir ve aylıklar Ocak ve Temmuz ödeme dönemlerinde, önceki altı ayın TÜFE değişimi oranında artırılır. Değişim negatifse aylık düşürülmez.</li>
<li><strong>Memurlar:</strong> 657 sayılı Devlet Memurları Kanunu'nun 154. maddesine göre aylıklar katsayılarla belirlenir; artış oranları toplu sözleşmeyle (2026–2027 için Kamu Görevlileri Hakem Kurulunun 2025/1 sayılı Kararı) belirlenir, enflasyon bu oranı aşarsa fark eklenir.</li>
<li><strong>Memur emeklileri:</strong> 5434 sayılı Kanun kapsamındaki emeklilerin aylıkları memur katsayılarına bağlı olduğundan çalışan memurla aynı oranda artar.</li>
<li><strong>En düşük emekli aylığı:</strong> TÜFE ile kendiliğinden artmaz; her dönem kanunla belirlenir.</li>
</ul>
<h2>Nasıl hesaplanır?</h2>
<ul>
<li>SSK ve Bağ-Kur: <code>Yeni aylık = Bağlanmış aylık × (1 + 6 aylık TÜFE)</code>; sonuç en düşük aylığın altındaysa ödeme en düşük aylığa tamamlanır.</li>
<li>Memur ve memur emeklisi: <code>Enflasyon farkı = (1 + 6 aylık TÜFE) / (1 + önceki dönem toplu sözleşme oranı) − 1</code> (negatifse 0); <code>Yeni aylık = Mevcut aylık × (1 + enflasyon farkı) × (1 + yeni dönem toplu sözleşme oranı)</code>.</li>
</ul>
<h3>Temmuz 2026 zammı örneği</h3>
<p>Temmuz 2026 oranlarıyla sabit örnek (Ocak–Haziran 2026 TÜFE değişimi %17,76; toplu sözleşme %7, enflasyon farkı %6,09):</p>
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
<h3>Memur emeklisi zammı neden SSK ve Bağ-Kur'dan farklı?</h3>
<p>SSK ve Bağ-Kur aylıkları doğrudan altı aylık enflasyon kadar artar. Memur emeklisinin aylığı memur katsayısına bağlıdır; artış toplu sözleşme oranı ile enflasyon farkından oluşur. Enflasyon toplu sözleşme oranından yüksekse iki artış birbirine yaklaşır ama genellikle aynı değildir.</p>
<h3>En düşük emekli aylığı ne kadar?</h3>
<p>{{zam:en-dusuk-donem}} döneminden itibaren {{zam:en-dusuk}} TL'dir. Bu tutar TÜFE ile kendiliğinden artmaz; yeni dönem için kanunla belirlenir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a>, md. 55</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a>, md. 154</li>
<li>Kamu Görevlileri Hakem Kurulunun 2025/1 sayılı Kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Gazete 27.08.2025, sayı 32999</a> (8. Dönem Toplu Sözleşme)</li>
<li>Türkiye İstatistik Kurumu, Tüketici Fiyat Endeksi aylık bültenleri; Hazine ve Maliye Bakanlığı "Mali ve Sosyal Haklar" genelgeleri</li>
</ul>
<p>Oranlar TÜİK endeksleri ve memur katsayı genelgeleriyle karşılaştırılmıştır. Bilgilendirme amaçlıdır; kesin aylık SGK ve kurumun hesabıyla belli olur. Son kontrol: 02.12.2026</p>
HTML, 77],

    'zam-ve-oran-tablosu' => ['2027 Zam ve Oran Tablosu: Açıklananlar ve Bekleyenler', <<<'HTML'
<p>Ocak 2027 bordrosu, emekli aylığı ya da MTV ödemesi için hangi tutarın kesinleştiğini aşağıdaki tablo gösterir. Her kalem ayrı bir kararla belli olur; açıklanan kalemde 2027 değeri, açıklanmayanda 2026 değeri yazar.</p>
<h2>2027'de açıklananlar ve bekleyenler</h2>
{{tablo:zam-tablosu-2027}}
<h2>Hangi tutar ne zaman belli olur?</h2>
<ul>
<li><strong>Asgari ücret, SGK taban ve tavanı:</strong> Asgari Ücret Tespit Komisyonu kararıyla belirlenir; 2027 tutarı 22 Aralık 2026'da açıklandı ({{yeniyil:kayit-asgari-ucret-2027}}). SGK tabanı brüt asgari ücrete, tavanı bunun 9 katına eşit olduğundan üçü aynı kararla belli olur.</li>
<li><strong>SSK ve Bağ-Kur emekli zammı:</strong> Temmuz–Aralık 2026 TÜFE değişimi kadardır. TÜİK Aralık verisini Ocak başında açıklar (beklenen tarih {{tufe:yayim-2026-12}}).</li>
<li><strong>Memur ve memur emeklisi zammı:</strong> toplu sözleşmedeki Ocak 2027 artışı %5'tir; Temmuz–Aralık 2026 enflasyonu %7'yi aşarsa aşan kısım enflasyon farkı olarak eklenir. Katsayılar Hazine ve Maliye Bakanlığı genelgesiyle ilan edilir.</li>
<li><strong>Kıdem tazminatı tavanı:</strong> memur katsayılarından hesaplandığı için Ocak tavanı katsayı genelgesiyle aynı gün belli olur.</li>
<li><strong>Gelir vergisi dilimleri, MTV ve harçlar:</strong> yeniden değerleme oranı esas alınarak güncellenir; 2026 oranı %27,83'tür (599 Sıra No.lu VUK Genel Tebliği). Geçerli olan tebliğde ilan edilen tutardır. 2026'da MTV ve harçlarda Cumhurbaşkanı Kararıyla %18,95 artış uygulanmış, tutarlar 31.12.2025 tarihli Resmî Gazete'nin 5. mükerreriyle yayımlanmıştı.</li>
</ul>
<h2>Değişiklik günlüğü</h2>
<p>Bir 2027 değeri resmî kaynakta yayımlanıp siteye işlendiğinde tarih ve saatiyle aşağıya eklenir; bağlı oran sayfaları ve hesaplama araçları aynı anda yeni değeri kullanmaya başlar. Sonradan yapılan düzeltme ayrı satır olarak görünür.</p>
{{tablo:zam-gunlugu-2027}}
<h2>Tablo nasıl dolduruluyor?</h2>
<p>Bir değer ancak resmî metin yayımlandıktan sonra girilir: Resmî Gazete, TÜİK bülteni ya da Hazine ve Maliye Bakanlığı genelgesi. Yayımlanan bir tutar henüz yürürlüğe girmediyse tabloda görünür, araçlar ise yürürlükteki tutarla hesaplamayı sürdürür. {{yeniyil:arac-asgari-ucret-2027}} Haberlerdeki beklenti ve senaryo rakamları ya da tahmini tutar kullanılmaz. Süreç <a href="/editoryal-ilkeler#oranlar-nasil-guncellenir">Editoryal İlkeler</a> sayfasında anlatılıyor.</p>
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
<li>Asgari Ücret Tespit Komisyonu Kararı, 22.12.2026 tarihli ve 2026/1 sayılı, 2027 yılı tutarları (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>)</li>
<li>Resmî Gazete (gelir vergisi, motorlu taşıtlar vergisi ve harçlar genel tebliğleri)</li>
<li>Türkiye İstatistik Kurumu, Tüketici Fiyat Endeksi bültenleri</li>
<li>Hazine ve Maliye Bakanlığı, "Mali ve Sosyal Haklar" genelgeleri</li>
<li>Kamu Görevlileri Hakem Kurulunun 2025/1 sayılı Kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Gazete 27.08.2025, sayı 32999</a></li>
<li>599 Sıra No.lu Vergi Usul Kanunu Genel Tebliği, <a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">Resmî Gazete 24.11.2026, sayı 33440</a></li>
</ul>
HTML, 5],

    'mtv-tutarlari' => ['MTV Tarifesi 2027: Motor Hacmine Göre Tutar Tablosu', <<<'HTML'
<p>{{yeniyil:ozet-mtv-2027}} Aracınızın Ocak 2027 MTV taksiti 2027 tarifesiyle ödenir; tarife Aralık sonunda Motorlu Taşıtlar Vergisi Genel Tebliği ile ilan edilir. Tebliğ yayımlanana kadar aşağıdaki tabloda 2026 tutarları ve 2027 sütununda "Bekleniyor" görünür. Kendi taşıtınızın vergisini ve taksitlerini <a href="/araclar/mtv-hesaplama">MTV hesaplama</a> aracı bulur.</p>
<h2>Otomobil MTV tutarları</h2>
{{tablo:mtv-2027}}
<h2>MTV tutarı neye göre değişir?</h2>
<ul>
<li><strong>Taşıtın cinsi:</strong> otomobil, arazi taşıtı ve motosiklet (I) sayılı tarifeye; panelvan, minibüs, otobüs, kamyonet ve kamyon (II) sayılı tarifeye tabidir.</li>
<li><strong>Motor silindir hacmi:</strong> sadece elektrik motorlu taşıtlarda bunun yerine motor gücü (kW) kullanılır.</li>
<li><strong>Yaş:</strong> taşıt, model yılında 1 yaşındadır; 2025 model bir otomobil 2027'de 3 yaşındadır.</li>
<li><strong>Taşıt değeri:</strong> 2018 ve sonrasında ilk kez tescil edilen otomobillerde satır, ilk tescil yılının değer sınırlarıyla seçilir ve sonraki yıllarda değişmez. 2017 ve öncesinde tescil edilenlere değer dilimi olmayan (I/A) sayılı tarife uygulanır.</li>
<li><strong>Elektrikli taşıt:</strong> sadece elektrik motorlu taşıtta MTV, tarife tutarının %25'idir.</li>
</ul>
<h2>2027 tarifesi nasıl belirlenir?</h2>
<p>MTV tarifesindeki tutarlar her yıl yeniden değerleme oranında artar; Cumhurbaşkanı artışı farklı belirleyebilir. 2026 tutarları, 10783 sayılı Cumhurbaşkanı Kararı ile belirlenen %18,95 artışa göre Motorlu Taşıtlar Vergisi Genel Tebliği (Seri No: 58) ile ilan edildi (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>). 2026 yeniden değerleme oranı %27,83'tür; 2027 tutarları tebliğ yayımlanınca kesinleşir.</p>
<h2>2027'de ödeme günleri</h2>
<p>Yıllık vergi Ocak ve Temmuz'da iki eşit taksitle ödenir. 31 Ocak 2027 Pazar'a denk geldiği için ilk taksitin son günü 1 Şubat 2027 Pazartesi, 31 Temmuz 2027 Cumartesi olduğu için ikinci taksitin son günü 2 Ağustos 2027 Pazartesi'dir (VUK md. 18). Diğer son günler <a href="/beyanname-takvimi">beyanname ve ödeme takviminde</a>.</p>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/mtv-hesaplama">MTV hesaplama</a>: taşıt türü, yaş, motor hacmi ve değerle yıllık vergi ve taksitler.</li>
<li><a href="/araclar/otv-hesaplama">ÖTV hesaplama</a>: taşıt değerini oluşturan ÖTV matrahı ve tutarı.</li>
<li><a href="/araclar/binek-oto-gider-kisitlamasi-hesaplama">Binek oto gider kısıtlaması</a>: şirket aracında MTV'nin gider yazılabilecek kısmı.</li>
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
</ul>
HTML, 78],

    'harc-tutarlari' => ['Harç Tutarları Tablosu 2027: 2026 ile Karşılaştırma', <<<'HTML'
<p>{{yeniyil:ozet-harc-2027}} Ocak 2027'de pasaport ya da ehliyet başvurusu yapacak, yurt dışından telefon getirecek ya da dava açacaksanız ödenecek harç, Aralık sonunda yayımlanan Harçlar Kanunu Genel Tebliği'ndeki 2027 tutarıdır. Tebliğ yayımlanana kadar tabloda 2026 tutarları geçerlidir. Defter ve kart bedeli dahil toplam ödemeyi <a href="/araclar/harc-hesaplama">harç hesaplama</a> aracı bulur.</p>
<h2>Sık ödenen harçlar</h2>
{{tablo:harc-2027}}
<h2>2027 harçları nasıl belirlenir?</h2>
<p>492 sayılı Harçlar Kanunu'na bağlı tarifelerdeki maktu tutarlar her yıl yeniden değerleme oranında artar; Cumhurbaşkanı farklı oran belirleyebilir. 2026 tutarları, 2025 tutarlarının 10783 sayılı Cumhurbaşkanı Kararı ile %18,95 artırılmasıyla bulundu ve Harçlar Kanunu Genel Tebliği (Seri No: 98) ile ilan edildi (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>). 2026 yeniden değerleme oranı %27,83'tür; 2027 tutarları tebliğle kesinleşir.</p>
<h2>Harç olmayan bedeller</h2>
<p>Pasaport defteri, sürücü belgesi kartı ve kimlik kartı bedelleri Hazine'nin değerli kâğıt bedelleridir; harç değildir ve ayrı ödenir. Sürücü belgesinde ayrıca vakıf hizmet bedeli alınır. Bu kalemler <a href="/araclar/harc-hesaplama">harç hesaplama</a> aracında harçtan ayrı gösterilir.</p>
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
</ul>
HTML, 79],
];
