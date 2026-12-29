<?php
declare(strict_types=1);

/**
 * 2027 tutarları eklenmeden (0156) önceki varsayılan metinler. Sadeleştirme testleri, sonradan bilgi eklenen bu sayfalarda
 * güncel metni değil sadeleştirilmiş metnin kendisini karşılaştırır. Dönüş: slug => içerik.
 */
return [
    'asgari-ucret' => <<<'HTML'
<p>{{yeniyil:ozet-asgari-ucret-2027}} Brütten nete yalnız SGK ve işsizlik sigortası işçi payları düşülür; asgari ücrete isabet eden gelir ve damga vergisi istisnadır.</p>
<h2>Güncel asgari ücret tablosu</h2>
<p>Aşağıdaki tablo, bordro hesaplama araçlarının kullandığı güncel değerlerden üretilir. 2026 değerleri yürürlüktedir; 2027 sütunu, yeni asgari ücret Resmî Gazete'de yayımlanıp siteye eklenene kadar "Bekleniyor" olarak görünür. Tablo bekâr, tam ay çalışan ve herhangi bir teşvikten yararlanmayan bir işçi için hazırlanmıştır.</p>
{{tablo:asgari-ucret}}
<p>2026 yılında brüt asgari ücret aylık 33.030,00 TL, net asgari ücret 28.075,50 TL'dir. Bu tutarlar 1 Ocak 2026 ile 31 Aralık 2026 arasında geçerlidir. Brüt ile net arasındaki fark SGK işçi payı ve işsizlik sigortası işçi payından oluşur.</p>
<h2>2027 asgari ücreti ne kadar oldu?</h2>
<p>Asgari ücret, işçi, işveren ve hükümet temsilcilerinden oluşan Asgari Ücret Tespit Komisyonu tarafından belirlenir. 2026 tutarı 23 Aralık 2025'te, 2027 tutarı 22 Aralık 2026'da açıklandı: brüt 42.966,00 TL, net 36.521,10 TL. Komisyon kararı Resmî Gazete'de yayımlandığında tablo 2027 değerleriyle dolar. İşveren maliyeti, 2.270 TL'lik destek ve asgari ücrete bağlı diğer tutarlar <a href="/rehber/asgari-ucret-2027-degisen-tutarlar">2027 asgari ücret rehberinde</a>.</p>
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
<p>Hazine teşvikinden yararlanan işverenlerde işveren payı imalat sanayiinde 5 puan, diğer sektörlerde 2 puan indirimli uygulanır. Diğer istihdam teşvikleri maliyeti ayrıca etkileyebilir; teşvik koşulları her işyeri için ayrı değerlendirilmelidir.</p>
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
<li><strong>Teşvikli maliyeti her işyeri için geçerli saymak:</strong> Hazine teşviki prim borcu olmayan ve bildirgelerini süresinde veren işverenlere uygulanır. Teşvik, brüt ücret × indirim puanı kadar maliyeti azaltır; asgari ücrette bu tutar 5 puan için 1.651,50 TL, 2 puan için 660,60 TL'dir.</li>
<li><strong>Yeni yıl tutarını erken uygulamak:</strong> Ocak bordrosunda yeni asgari ücret, kararın Resmî Gazete'de yayımlanmasından sonra kullanılmalıdır; tahmini tutarla hazırlanan bordro sonradan düzeltme gerektirir.</li>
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
<p>Son kontrol: 22.11.2026</p>
HTML,
    'asgari-ucret-hesaplama' => <<<'HTML'
<h2>Asgari ücret nasıl hesaplanır?</h2>
<p>Asgari ücret, Asgari Ücret Tespit Komisyonu tarafından brüt olarak belirlenir ve Resmî Gazete'de yayımlanır. 2026 yılı için aylık brüt asgari ücret <strong>33.030,00 TL</strong>'dir ve yıl boyunca geçerlidir. Net tutar, brütten yalnız SGK ve işsizlik sigortası işçi payları düşülerek bulunur; asgari ücretin gelir ve damga vergisi 2022'den bu yana istisnadır.</p>
<table>
<thead><tr><th>Brütten nete adım</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>SGK işçi payı</td><td>33.030,00 × %14 = 4.624,20 TL</td></tr>
<tr><td>İşsizlik sigortası işçi payı</td><td>33.030,00 × %1 = 330,30 TL</td></tr>
<tr><td>Gelir vergisi matrahı</td><td>33.030,00 − 4.624,20 − 330,30 = 28.075,50 TL</td></tr>
<tr><td>Gelir vergisi</td><td>Hesaplanır (Ocak'ta 4.211,33 TL) ancak tamamı istisna edilir.</td></tr>
<tr><td>Damga vergisi</td><td>33.030,00 × binde 7,59 = 250,70 TL; tamamı istisnadır.</td></tr>
<tr><td>Net asgari ücret</td><td>28.075,50 TL</td></tr>
</tbody>
</table>

<h2>Net, günlük ve saatlik asgari ücret formülü</h2>
<p><code>Net = Brüt × (1 − 0,14 − 0,01)</code> · <code>Günlük = Aylık / 30</code> · <code>Saatlik = Aylık / 225</code></p>
<p>İşveren maliyeti: <code>Brüt + Brüt × (%21,75 − teşvik puanı) + Brüt × %2</code>. 2026'da işveren SGK payı %21,75'tir (MYÖ %12, GSS %7,5, kısa vadeli sigorta kolları %2,25); 7566 sayılı Kanunla MYÖ işveren payı 1 Ocak 2026'dan itibaren 1 puan artırılmıştır.</p>

<h2>Asgari ücretlinin işverene maliyeti</h2>
<table>
<tr><th>Kalem</th><th>İmalat (5 puan)</th><th>İmalat dışı (2 puan)</th><th>Teşviksiz</th></tr>
<tr><td>Brüt ücret</td><td>33.030,00</td><td>33.030,00</td><td>33.030,00</td></tr>
<tr><td>İşveren SGK payı</td><td>5.532,53 (%16,75)</td><td>6.523,43 (%19,75)</td><td>7.184,03 (%21,75)</td></tr>
<tr><td>İşveren işsizlik payı (%2)</td><td>660,60</td><td>660,60</td><td>660,60</td></tr>
<tr><td><strong>Toplam maliyet</strong></td><td><strong>39.223,13</strong></td><td><strong>40.214,03</strong></td><td><strong>40.874,63</strong></td></tr>
</table>
<p>Günlük brüt asgari ücret 1.101,00 TL, saatlik brüt 146,80 TL'dir. Net karşılıkları günlük 935,85 TL, saatlik 124,78 TL olur. Saatlik ücret, haftalık 45 saatlik çalışmanın aylık karşılığı olan 225 saate bölünerek bulunur. Yıllık işveren maliyeti imalat sektöründe 470.677,56 TL, imalat dışı sektörlerde 482.568,36 TL'dir.</p>
<p>Ay ortasında işe girişte ücret çalışılan günle orantılanır. Ayın 16'sında işe başlayan ve Ocak ayında 15 gün çalışan bir asgari ücretlinin brüt ücreti 33.030,00 / 30 × 15 = 16.515,00 TL'dir. SGK işçi payı 2.312,10 TL, işsizlik işçi payı 165,15 TL kesilir; hesaplanan 2.105,66 TL gelir vergisi ve 125,35 TL damga vergisi istisnayla silinir, net ücret 14.037,75 TL olur. Kıst ücretlerde istisna tam uygulanır, ancak o ay hesaplanan vergiyi aşamaz. İmalat dışı bir işyerinde (2 puan) işveren SGK payı 3.261,71 TL, işsizlik işveren payı 330,30 TL, toplam maliyet 20.107,01 TL'dir.</p>

<h2>Asgari ücret istisnası neden her ay farklı?</h2>
<p>Asgari ücretin vergisi kendi kümülatif matrahı üzerinden hesaplanır. 28.075,50 TL'lik aylık matrah altı ay sonunda 168.453 TL'ye ulaşır; Temmuz'da 190.000 TL'lik ilk dilim sınırı aşıldığı için istisna tutarı artar. Bu yüzden asgari ücretin üzerinde kazananların vergisinden düşülen istisna Ocak–Haziran 4.211,33 TL, Temmuz 4.537,75 TL, Ağustos–Aralık 5.615,10 TL'dir. Damga vergisi istisnası her ay 250,70 TL'dir. Aylık tablo aracın altında yer alır.</p>

<h2>Hesaba girmeyen teşvikler</h2>
<ul>
<li>SGK prime esas kazancın alt sınırı (taban) da brüt asgari ücrettir. Tam ay çalışan bir sigortalı için daha düşük kazanç bildirilemez.</li>
<li>Asgari ücret desteği, genç ve kadın istihdamı gibi diğer teşvikler bu hesaba dâhil değildir; işveren maliyeti yalnızca 5510 sayılı Kanun md. 81/ı kapsamındaki hazine indirimini dikkate alır.</li>
<li>Teşvik puanı borçsuzluk ve bildirgelerin süresinde verilmesi gibi şartlara bağlıdır. 2026'da hazine indirimi imalat sektöründe 5 puan, imalat dışı sektörlerde 2 puandır; araç varsayılan olarak imalat dışı (2 puan) hesaplar, işyeri türünü (imalat, imalat dışı ya da teşviksiz) formdan seçin.</li>
<li>Kısmi süreli ya da eksik günlü çalışmalarda brüt ücret çalışılan güne göre orantılanır; bu araç tam ay çalışmayı esas alır.</li>
</ul>

<p>Asgari ücretle çalışırken işten ayrılanların alabileceği ödeneği <a href="/araclar/issizlik-maasi-hesaplama">işsizlik maaşı hesaplama</a> gösterir.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 39 (asgari ücret), Asgari Ücret Tespit Komisyonu kararı (Aralık 2025, Resmî Gazete), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 ve 82, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> md. 49, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo (ücretlere ilişkin kâğıtlarda asgari ücret istisnası). Kaynak: Çalışma ve Sosyal Güvenlik Bakanlığı asgari ücret sayfası.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): işveren prim oranları için 7566 sayılı Kanun md. 23 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>); hazine indirimi puanları için SGK 2026/1 sayılı Genelge; damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği; aylık istisna tutarları ve kıst ücret uygulaması için 319 Seri No.lu GV Genel Tebliği ve GİB Ücret Gelirleri Rehberi.</p>
HTML,
    'bag-kur-primi-hesaplama' => <<<'HTML'
<h2>Bağ-Kur primi nasıl hesaplanır?</h2>
<p>Kendi adına ve hesabına bağımsız çalışanlar (şahıs işletmesi sahipleri, şirket ortakları, serbest meslek erbabı, esnaf ve sanatkârlar) 5510 sayılı Kanun'un 4/1-b maddesi kapsamında sigortalıdır ve halk arasında bu sigortalılık Bağ-Kur olarak bilinir. Bağ-Kur primi, sigortalının kendi belirlediği aylık prime esas kazanç üzerinden hesaplanır. Kazanç alt ve üst sınır arasında serbestçe seçilir; kazanç arttıkça prim ve ileride bağlanacak aylık da artar.</p>
<p>Hesap üç adımdır:</p>
<ol>
<li>Prime esas kazanç belirlenir. Alt sınırın altındaki beyan alt sınıra, üst sınırın üzerindeki beyan üst sınıra çekilir.</li>
<li>Kazanç, sigorta kollarının oranlarıyla çarpılır: malullük, yaşlılık ve ölüm (MYÖ) %21, genel sağlık sigortası (GSS) %12,5, kısa vadeli sigorta kolları %2,25. Toplam oran %35,75'tir.</li>
<li>Vadesi geçmiş prim borcu bulunmayan ve primini süresinde ödeyen sigortalının MYÖ priminin 5 puanlık kısmı Hazine tarafından karşılanır. Bu durumda ödenecek oran %30,75'e iner.</li>
</ol>

<h2>Formül</h2>
<ul>
<li><code>Prime esas kazanç = en az taban, en çok tavan</code></li>
<li><code>Toplam prim = Prime esas kazanç × %35,75</code></li>
<li><code>Hazine indirimi = Prime esas kazanç × %5</code></li>
<li><code>Aylık ödenecek = Toplam prim − Hazine indirimi</code></li>
<li><code>Dönem toplamı = Aylık ödenecek × Ay sayısı</code></li>
</ul>
<p>İsteğe bağlı sigortada oran %33'tür (%21 MYÖ, %12 GSS); kısa vadeli sigorta primi ve 5 puanlık indirim yoktur. Araç her kalemi ayrı kuruşa yuvarlar; toplam prim kazanç ile toplam oranın çarpımından bulunur.</p>

<h2>2026 sınırları</h2>
<p>Prime esas kazancın alt sınırı asgari ücretin brüt tutarı, üst sınırı alt sınırın 9 katıdır. 2026 yılında taban 33.030,00 TL, tavan 297.270,00 TL'dir. Bu sınırlar asgari ücret değiştiğinde yeniden belirlenir; 2027 tutarları asgari ücret açıklandıktan sonra geçerli olur.</p>
<table>
<thead><tr><th>Kazanç</th><th>Toplam prim (%35,75)</th><th>İndirimli prim (%30,75)</th><th>İsteğe bağlı (%33)</th></tr></thead>
<tbody>
<tr><td>Taban 33.030,00 TL</td><td>11.808,23 TL</td><td>10.156,73 TL</td><td>10.899,90 TL</td></tr>
<tr><td>Tavan 297.270,00 TL</td><td>106.274,03 TL</td><td>91.410,53 TL</td><td>98.099,10 TL</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p>Bir şahıs işletmesi sahibi 2026'da taban kazanç (33.030 TL) üzerinden Bağ-Kur sigortalısıdır, prim borcu yoktur ve primlerini süresinde öder.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Prime esas kazanç</td><td>33.030,00 TL</td></tr>
<tr><td>Malullük, yaşlılık, ölüm (%21)</td><td>6.936,30 TL</td></tr>
<tr><td>Genel sağlık sigortası (%12,5)</td><td>4.128,75 TL</td></tr>
<tr><td>Kısa vadeli sigorta (%2,25)</td><td>743,18 TL</td></tr>
<tr><td>Toplam prim (%35,75)</td><td>11.808,23 TL</td></tr>
<tr><td>Hazine indirimi (%5)</td><td>1.651,50 TL</td></tr>
<tr><td>Aylık ödenecek</td><td>10.156,73 TL</td></tr>
<tr><td>12 aylık toplam</td><td>121.880,76 TL</td></tr>
</tbody>
</table>
<p>Aynı kişinin prim borcu bulunsaydı indirimden yararlanamaz, aylık 11.808,23 TL, yıllık 141.698,76 TL öderdi. Kazancını 50.000 TL olarak belirleyen bir sigortalı indirimle aylık 15.375,00 TL öder (50.000 × %30,75).</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>5 puanlık indirim için sigortalının kendi 4/b sigortalılığından doğan vadesi geçmiş prim, idari para cezası ve gecikme borcu bulunmamalı, indirim sonrası kalan prim ait olduğu ayı izleyen ayın son gününe kadar ödenmelidir. Yapılandırma ya da taksitlendirme ödemeleri düzenli sürüyorsa borç engel sayılmaz.</li>
<li>İndirim isteğe bağlı sigortalılara, muhtarlara, borçlanma ve ihya primlerine uygulanmaz.</li>
<li>Bağ-Kur primi izleyen ayın sonuna kadar ödenir; geç ödenen prime gecikme cezası ve zammı uygulanır, o ayın indirimi kaybedilir.</li>
<li>Kazanç değişikliği SGK'ya bildirilerek yapılır.</li>
<li>Asgari ücret yıl içinde değişirse taban ve tavan da değişir; araç seçilen dönemin parametrelerini kullanır.</li>
</ul>

<p>Faaliyetinizin vergiden muaf esnaf kapsamında olup olmadığını <a href="/araclar/esnaf-muafiyeti-kontrol">esnaf muafiyeti kontrolü</a> aracıyla inceleyebilirsiniz. Bağ-Kur primindeki %12'lik GSS payından ayrı olarak, yalnız genel sağlık sigortalısı olanların ödediği primi <a href="/araclar/gss-primi-hesaplama">GSS primi hesaplama</a> aracıyla bulabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 4/1-b (sigortalılık), md. 52 (isteğe bağlı sigorta primi %33: %21 MYÖ, %12 GSS), md. 80 ve 82 (prime esas kazanç, alt sınır asgari ücret, üst sınır alt sınırın 9 katı), md. 81/1-a (MYÖ %21), 81/1-c (kısa vadeli sigorta %2,25), 81/1-f (GSS %12,5), 81/1-g (4/b sigortalıların bu oranların toplamı üzerinden prim ödemesi), 81/1-j (MYÖ priminin 5 puanının Hazinece karşılanması). MYÖ ve isteğe bağlı sigorta oranlarındaki 1 puanlık artış 7566 sayılı Kanun ile 1 Ocak 2026'dan itibaren uygulanmaktadır. Oranlar mevzuat.gov.tr'deki güncel kanun metninden, sınırlar 2026 asgari ücretinden alınmıştır; asgari ücretin dayanağı Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>). Son kontrol tarihi: 22.11.2026.</p>
HTML,
    'bes-devlet-katkisi-hesaplama' => <<<'HTML'
<h2>BES devlet katkısı nasıl hesaplanır?</h2>
<p>Bireysel emeklilik sistemine (BES) kendi adına katkı payı ödeyen katılımcının hesabına, ödediği tutarın belirli bir oranında <strong>devlet katkısı</strong> yatırılır. 1 Ocak 2026'dan itibaren ödenen katkı payları için oran <strong>%20</strong>'dir; 2025 yılında oran %30 idi. Devlet katkısı her ödeme için ayrı hesaplanır, ancak bir takvim yılında yatırılabilecek toplam tutar, o yıl uygulanan brüt asgari ücretin yıllık toplamının aynı oranıyla sınırlıdır.</p>
<p>Araç seçtiğiniz yılın her ayı için oranı ve brüt asgari ücreti parametrelerden okur, katkı payını ay ay işler ve yıllık sınıra ulaşılan aydan sonra o yıl devlet katkısı yatırmaz; sınırı aşan payların sonraki yıla devri aşağıdadır.</p>

<h2>Formül</h2>
<p><code>Aylık devlet katkısı = ödenen katkı payı × devlet katkısı oranı</code></p>
<p><code>Yıllık üst sınır = aylık brüt asgari ücret × 12 × devlet katkısı oranı</code></p>
<p>2026 için brüt asgari ücret 33.030 TL olduğundan yıllık üst sınır 33.030 × 12 × %20 = <strong>79.272 TL</strong>'dir. Bu sınıra ulaşmak için yıl içinde ödenmesi gereken katkı payı 33.030 × 12 = <strong>396.360 TL</strong>, yani her ay ödeme yapan biri için aylık 33.030 TL'dir. Bu tutarın üzerindeki katkı payları birikime eklenir ve o yıl devlet katkısı doğurmaz. Ancak sözleşme yürürlükte kaldığı sürece sınırı aşan katkı payları <strong>devreden katkı payı</strong> olarak izleyen yılın ilk günü ödenmiş sayılır ve o yılın oranı ve sınırı içinde devlet katkısına konu olur. Sözleşme sona ererse devreden katkı payı için devlet katkısı hesaplanmaz. Asgari ücret veya oran yıl içinde değişirse sınır ay ay toplanarak bulunur.</p>

<h2>Örnek hesaplama</h2>
<ol>
<li><strong>Sınırın altında:</strong> 2026'da Ocak'tan Aralık'a her ay 5.000 TL katkı payı ödeyen katılımcının yıllık katkısı 60.000 TL, devlet katkısı 5.000 × %20 × 12 = <strong>12.000 TL</strong>'dir. Sınıra ulaşılmadığı için yıl içinde 67.272 TL daha devlet katkısı hakkı kalır.</li>
<li><strong>Sınırın üstünde:</strong> Her ay 40.000 TL ödeyen katılımcı için hesaplanan aylık devlet katkısı 8.000 TL'dir. Ocak–Eylül döneminde 72.000 TL yatar; Ekim'de sınıra kalan 7.272 TL yatırılır ve toplam <strong>79.272 TL</strong>'ye ulaşılır. Kasım ve Aralık ödemeleri için bu yıl devlet katkısı yatmaz; sınır nedeniyle 2026'da yatmayan tutar 16.728 TL'dir. Sınırı aşan 83.640 TL katkı payı, sözleşme sürüyorsa 1 Ocak 2027'de ödenmiş sayılır ve 2027 yılının oranı ve sınırı içinde devlet katkısına konu olur (oran değişmezse yine 16.728 TL). Sözleşme yıl sonundan önce sona ererse bu tutar devretmez.</li>
<li><strong>Yıl ortası başlangıç:</strong> Temmuz'da sözleşme açıp yıl sonuna kadar 6 ay boyunca aylık 70.000 TL ödeyen katılımcı, ilk 5 ayda 14.000'er TL (70.000 TL), Aralık'ta kalan 9.272 TL olmak üzere yine 79.272 TL alır. Sınır yıllıktır; yıl ortasında başlayan sözleşmede azaltılmaz.</li>
</ol>

<h2>Hak ediş kuralları</h2>
<p>Devlet katkısı hesabınıza yatırılır, ancak tamamının size ait olması sistemde kalma süresine ve yaşa bağlıdır. Sistemden ayrılırken devlet katkısı ve getirisinin hak edilen bölümü ödenir, kalan bölüm devlete iade edilir:</p>
<table>
<tr><th>Sistemde kalma süresi</th><th>Hak edilen pay</th></tr>
<tr><td>3 yıldan az</td><td>%0</td></tr>
<tr><td>3 yıl – 6 yıldan az</td><td>%15</td></tr>
<tr><td>6 yıl – 10 yıldan az</td><td>%35</td></tr>
<tr><td>10 yıl ve üzeri (56 yaş doldurulmadan)</td><td>%60</td></tr>
<tr><td>En az 10 yıl ve 56 yaş (emekliliğe hak kazanma), vefat veya maluliyet</td><td>%100</td></tr>
</table>
<p>Tablo bilgi amaçlıdır; araç hak ediş hesaplamaz. Güncel durumunuzu emeklilik şirketinizden ya da e-Devlet'ten kontrol edin.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Devlet katkısına yalnız katılımcının kendi adına ödediği katkı payı esas alınır. <strong>İşveren katkısı</strong> (işverenin çalışan adına ödediği tutar) devlet katkısı doğurmaz ve bu araçta hesaplanmaz.</li>
<li><strong>Önceki yıldan devreden katkı payı:</strong> Geçmiş yıllarda sınırı aştığı için devlet katkısı alamamış katkı payları 1 Ocak'ta ödenmiş sayılır ve yıllık sınırı önce onlar kullanır; yıl içinde ödediğiniz katkı paylarına kalan sınır üzerinden devlet katkısı hesaplanır. Araç devreden tutarı, yalnız "Önceki yıldan devreden katkı payı" alanına girerseniz hesaba katar; alan boşsa devreden tutar yok varsayılır.</li>
<li>Yıllık sınır kişi başınadır: birden fazla bireysel emeklilik sözleşmeniz varsa tüm sözleşmelerdeki katkı payları birlikte değerlendirilir.</li>
<li>Devlet katkısı, katkı payının tahsil edildiği tarihi izleyen dönemde hesaba aktarılır; aracın ay ay dökümü ödemenin ait olduğu aya göre gösterir.</li>
<li>Otomatik katılım sistemine (OKS) özgü kurallar bu hesapta yer almaz.</li>
<li>Yıl seçimi, oran ve asgari ücret değerleri yayımlanmış olan yıllarla sınırlıdır.</li>
</ul>

<p>BES birikimi SGK'dan bağlanan aylıktan ayrıdır; SGK aylığının tahmini için <a href="/araclar/emekli-maasi-hesaplama">emekli maaşı hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4632&amp;MevzuatTur=1&amp;MevzuatTertip=5">4632 sayılı Bireysel Emeklilik Tasarruf ve Yatırım Sistemi Kanunu</a> ek madde 1 (devlet katkısı ve yıllık sınır) ile Bireysel Emeklilik Sisteminde Devlet Katkısı Hakkında Yönetmelik (<a href="https://www.resmigazete.gov.tr/eskiler/2022/12/20221231M5.htm">RG 31.12.2022, 5. mükerrer</a>, sayı 32060; md. 3/1-ğ ve 7 devreden katkı payı, md. 8 limit; hak ediş süreleri). Oranın %30'dan %20'ye indirilmesine ilişkin 10811 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/01/20260107.htm">RG 07.01.2026, sayı 33130</a>) 1 Ocak 2026'dan itibaren uygulanmaktadır. Son kontrol tarihi: 01.12.2026.</p>
HTML,
    'bilgi-fisi-kalkiyor-2027' => <<<'HTML'
<p>Kısmen kalkıyor: 1 Ocak 2027'den itibaren e-Belge mevzuatındaki "bilgi fişi" tanımı ve bilgi fişinin e-Arşiv fatura, e-Serbest Meslek Makbuzu, e-Müstahsil Makbuzu, e-Gider Pusulası ve e-Bilet yerine kullanılabildiği haller kalkıyor; ancak perakende satışlarda verilen yazar kasa (ÖKC) fişi ve perakende satış fişi kaldırılmadı.</p>
<figure><img src="/assets/img/rehber/bilgi-fisi-kalkiyor-2027-foto-1.webp" alt="Mahalle bakkalında esnaf, tezgâhın arkasından müşteriye yazar kasa fişini uzatıyor; tezgâhta yazar kasa ve akıllı telefon" width="1200" height="675"></figure>
<h2>Kısa cevap</h2>
<p>598 Sıra No.lu Vergi Usul Kanunu Genel Tebliği gerçekten var. 24 Kasım 2026 tarihli ve 33440 sayılı Resmî Gazete'de yayımlandı ve 1 Ocak 2027'de yürürlüğe giriyor. Tebliğ, e-Belge kurallarını toplayan 509 Sıra No.lu Tebliğ'i değiştiriyor. "Bilgi fişi esaslı yapı sona eriyor" ifadesi tebliğin metninde geçmez; TÜRMOB ve İSMMMO sirkülerlerindeki bir özettir. Doğru yöne işaret eder ama "yazar kasa fişi kalkıyor" ya da "kâğıt fiş devri bitiyor" diye okunmamalıdır.</p>
<table>
<thead><tr><th>Konu</th><th>31.12.2026'ya kadar</th><th>1.1.2027'den itibaren</th></tr></thead>
<tbody>
<tr><td>509 Sıra No.lu Tebliğ'deki "Bilgi Fişi" tanımı</td><td>Var</td><td>Yürürlükten kaldırıldı</td></tr>
<tr><td>e-Arşiv faturalı satışta malın yanında taşınan belge</td><td>e-Arşiv fatura çıktısı ya da ÖKC'den alınan fatura bilgi fişi</td><td>Yalnız e-Arşiv fatura çıktısı</td></tr>
<tr><td>e-SMM, e-Müstahsil, e-Gider Pusulası yerine YN ÖKC bilgi fişi</td><td>Belirli şartlarla kâğıt nüsha yerine geçebiliyordu</td><td>Bu imkân kaldırıldı</td></tr>
<tr><td>Sinemalar</td><td>e-Bilet ve YN ÖKC'den e-Bilet bilgi fişi, aylık satış raporu</td><td>Yalnız e-Bilet</td></tr>
<tr><td>Perakende satışta yazar kasa (ÖKC) fişi</td><td>Veriliyor</td><td>598 Sıra No.lu Tebliğ ile değişmedi</td></tr>
</tbody>
</table>
<h2>Bilgi fişi neydi?</h2>
<p>509 Sıra No.lu Tebliğ, bilgi fişini ödeme kaydedici cihazlardan (yeni nesil olanlar dahil) 426 Sıra No.lu VUK Genel Tebliği'ne uygun olarak düzenlenen fiş diye tanımlıyordu. Uygulamada satış e-Arşiv fatura ya da başka bir e-Belge ile belgelendirildiğinde kasadan da kayıt alınmasını sağlıyor, bazı durumlarda e-Belgenin kâğıt çıktısının yerini tutuyordu. Örneğin e-Arşiv faturalı bir satışta, satış anında düzenlenip satıcı tarafından imzalanan bilgi fişi sevk irsaliyesi yerine geçebiliyordu.</p>
<p>Bilgi fişi fatura değildi; faturanın yanında düzenlenen bir kasa kaydıydı. Kalkması faturanın kalktığı anlamına gelmez.</p>
<h2>598 Sıra No.lu Tebliğ neleri değiştiriyor?</h2>
<ol>
<li><strong>Tanım kaldırıldı.</strong> 509 Sıra No.lu Tebliğ'in tanımlar bölümündeki "Bilgi Fişi" tanımı yürürlükten kalktı.</li>
<li><strong>İnternet satışları.</strong> e-Arşiv faturalı internet satışlarına ilişkin hükümlerden "ÖKC fatura bilgi fişi" ibareleri çıkarıldı.</li>
<li><strong>Sevk sırasında belge.</strong> Malın yanında bulunması gereken belge olarak yalnız e-Arşiv fatura kâğıt çıktısı kaldı. ÖKC bilgi fişinin sevk irsaliyesi yerine geçtiği fıkra kaldırıldı.</li>
<li><strong>e-SMM, e-Müstahsil Makbuzu, e-Gider Pusulası.</strong> YN ÖKC'den alınan bilgi fişinin bu belgelerin kâğıt nüshası yerine geçtiği fıkralar kaldırıldı.</li>
<li><strong>Sinemalar.</strong> Giriş biletlerini e-Bilet olarak düzenleme zorunluluğu sürüyor; e-Bilet bilgi fişi ve aylık satış raporu uygulaması bitti.</li>
<li><strong>Cihazdan doğrudan e-Belge.</strong> 593 Sıra No.lu Tebliğ ile izin verilen YN ÖKC'lerden e-Belge düzenlenebiliyordu. 598 Sıra No.lu Tebliğ bu cihazlarla düzenlenen belgelerin cihazın mali sertifikasıyla imzalanacağını, cihaz arızalanır veya çalınırsa kâğıt belge düzenlenebileceğini hükme bağladı.</li>
<li><strong>Hekimler.</strong> e-SMM düzenleyen ve e-SMM düzenleyebilen YN ÖKC'yi işyerinde bulunduran hekimler, diş hekimleri ve veteriner hekimler ayrıca POS cihazı bulundurmak zorunda değil.</li>
</ol>
<h2>e-Arşiv'e dahil olmayanlar ne yapacak?</h2>
<p>598 Sıra No.lu Tebliğ, e-Arşiv uygulamasına dahil olmayan mükelleflerin 1 Ocak 2027'den itibaren faturalarını şu kanallardan da e-Arşiv olarak düzenleyebileceğini söylüyor:</p>
<ul>
<li>Güvenli Mobil Ödeme ve Elektronik Belge Yönetim Sistemi (507 Sıra No.lu Tebliğ),</li>
<li>Taksi mali cihazları (591 Sıra No.lu Tebliğ),</li>
<li>e-Belge düzenlemesine izin verilen YN ÖKC'ler (593 Sıra No.lu Tebliğ).</li>
</ul>
<p>Bu zorunluluk değil, ek bir yol. Zorunluluk başka kuraldan geliyor: işletme hesabı esasına göre defter tutanlar ile basit usul mükellefleri için 1 Ocak 2027'den itibaren tutara bakılmaksızın tüm faturalar e-Arşiv olacak. Ayrıntılar <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura 2027</a> rehberinde. Kasanız e-Belge izni olan bir YN ÖKC değilse fatura e-Arşiv Portal ya da özel entegratörden düzenlenmeye devam eder; portal adımları <a href="/rehber/e-arsiv-portal-basvurusu">e-Arşiv Portal başvurusu</a> rehberinde.</p>
<h2>Yazar kasa fişi kalkıyor mu?</h2>
<figure><img src="/assets/img/rehber/bilgi-fisi-kalkiyor-2027-foto-2.webp" alt="Dükkân tezgâhında müşteri telefonundaki dijital belgeye bakıyor, yanında kartlı ödeme cihazı; esnafın önünde iple bağlanmış eski kâğıt fiş destesi" width="1200" height="675" loading="lazy"></figure>
<p>Hayır. 598 Sıra No.lu Tebliğ, perakende satışlarda verilen ÖKC fişini ya da perakende satış fişini kaldırmıyor. Fatura düzenleme sınırının altındaki perakende satışlarda fiş vermeye devam edilir. 2026 yılı için bu sınır vergiler dahil 12.000 TL'dir (<a href="/oranlar/fatura-duzenleme-siniri">fatura düzenleme sınırı</a>); 2027 tutarı henüz ilan edilmedi. Sınırın altındaki satışlarda e-Arşiv fatura, müşteri adı yerine "NİHAİ TÜKETİCİ" yazılarak da düzenlenebilir ve bu durumda fiş yerine kabul edilir. 598 Sıra No.lu Tebliğ bu imkâna taksi mali cihazı kullananları da ekledi.</p>
<h2>Satıcılar için yapılacaklar</h2>
<ol>
<li><strong>Kasanızı kontrol edin.</strong> Yetkili servisinize cihazınızın e-Belge düzenleme izni olan bir YN ÖKC olup olmadığını ve hangi belge türlerini düzenleyebildiğini sorun.</li>
<li><strong>Sevkiyat akışını değiştirin.</strong> e-Arşiv faturalı satışta malın yanına bilgi fişi koyuyorsanız, 1 Ocak 2027'den itibaren e-Arşiv faturanın kâğıt çıktısını koyun ya da sevk irsaliyesi veya e-İrsaliye düzenleyin.</li>
<li><strong>e-SMM, e-Müstahsil ve e-Gider Pusulası çıktısını hazırlayın.</strong> Bilgi fişini bu belgelerin kâğıt nüshası yerine veriyorsanız, belgenin kendi çıktısına ya da elektronik iletimine geçin. Tutarlar için <a href="/araclar/gider-pusulasi-hesaplama">gider pusulası hesaplama</a>.</li>
<li><strong>Zorunluluğunuzu doğrulayın.</strong> Hangi e-Belgeye tabi olduğunuzu <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a> gösterir. Genel çerçeve <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> rehberinde.</li>
</ol>
<h2>Alıcılar için ne değişiyor?</h2>
<p>Gider yazmak ve KDV indirmek için temel belge faturadır; bilgi fişi zaten faturanın yerine geçmiyordu. İşletme adına alımlarda e-Arşiv faturayı isteyin; e-postayla ya da kâğıt çıktı olarak teslim alınabilir.</p>
<h2>Ceza riski</h2>
<p>Düzenlenmesi gereken fatura, e-Arşiv fatura ya da diğer belgelerin düzenlenmemesi Vergi Usul Kanunu'nun 353. maddesine göre özel usulsüzlük cezasına yol açabilir. 1 Ocak 2027'den sonra bilgi fişini e-Arşiv faturanın, e-SMM'nin ya da sevk belgesinin yerine kullanmak, belgenin hiç düzenlenmemiş sayılması riskini doğurur. 2026 yılında fatura düzenlenmemesinde ilk tespit için 17.000 TL uygulanıyor; tutarların tamamı <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura 2027</a> rehberinde. 2027 tutarları henüz ilan edilmedi. Tahmini hesap: <a href="/araclar/vergi-cezasi-hesaplama">vergi cezası hesaplama</a>.</p>
<h2>Netleşmemiş konular</h2>
<ul>
<li>598 Sıra No.lu Tebliğ yalnız 509 Sıra No.lu Tebliğ'i değiştiriyor. Yazar kasa kullanımını düzenleyen 426 Sıra No.lu Tebliğ'de ve cihaz teknik kılavuzlarında, faturalı satışlarda kasadan alınan fiş, yemek kartı veya otopark gibi özel fiş türleri için ayrı bir değişiklik yapılıp yapılmadığı resmî bir kaynakla doğrulanamamıştır.</li>
<li>Hangi YN ÖKC marka ve modellerinin hangi e-Belgeleri düzenleyebileceği Gelir İdaresi Başkanlığı'nın yayımlayacağı listelere ve kılavuzlara bağlıdır.</li>
<li>Tebliğde geçiş hükmü yok; 31 Aralık 2026 – 1 Ocak 2027 geçişindeki işlemler için açıklama yapılıp yapılmayacağı belli değil.</li>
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
<p>Son kontrol: 17.12.2026</p>
HTML,
    'borclanma-hesaplama' => <<<'HTML'
<h2>Doğum ve askerlik borçlanması nasıl hesaplanır?</h2>
<p>Borçlanma, çalışmadığınız bazı sürelerin primini sonradan ödeyip bunları hizmet sürenize eklemektir. 5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu'nun 41. maddesi, doğum ve askerlik dahil borçlanılabilecek süreleri sayar. Tutar üç bilgiye dayanır: gün sayısı, seçtiğiniz günlük kazanç ve kanundaki prim oranı.</p>
<p>Günlük kazancı başvuru sahibi seçer; tutar, başvuru tarihindeki prime esas günlük kazancın alt ve üst sınırı arasında olmalıdır. Alt sınır brüt asgari ücretin 30'da biridir; üst sınır alt sınırın tavan katsayısı kadar katıdır. 2026 için alt sınır 1.101,00 TL, üst sınır (9 kat) 9.909,00 TL'dir. Yüksek günlük kazanç tutarı artırır, aylık hesabındaki kazancı da yükseltir.</p>
<h2>Formül</h2>
<p><code>Borçlanma tutarı = borçlanılan gün × seçilen günlük kazanç × prim oranı</code></p>
<ul>
<li><strong>Doğum borçlanması:</strong> her doğum için doğum tarihinden itibaren en fazla 2 yıl (720 gün), en fazla 3 doğum için yapılabilir. Toplam üst sınır 2.160 gündür. Talep edilen gün, 720'den az olabilir.</li>
<li><strong>Askerlik borçlanması:</strong> er veya erbaş olarak silah altında ya da yedek subay okulunda geçen süre kadar gün borçlanılır. Süre terhis belgesi veya askerlik şubesinden alınan yazıdaki fiilî süredir.</li>
<li><strong>Prim oranı:</strong> 5510 sayılı Kanun md. 41'e göre doğum borçlanmasında (41/1-a) günlük kazancın <strong>%32</strong>'si, askerlik (41/1-b) ve diğer borçlanmalarda <strong>%45</strong>'idir. %45 oranı 7566 sayılı Kanunla getirildi ve 01.01.2026 ve sonrasında yapılan başvurulara uygulanır; 31.12.2025'e kadar yapılan askerlik borçlanması başvurularında oran %32'dir.</li>
</ul>
<h2>Örnek hesaplama</h2>
<p>Bir doğum için 720 günün alt sınırdan borçlanıldığını varsayalım:</p>
<table>
<tbody>
<tr><td>Günlük kazanç (alt sınır)</td><td>33.030,00 / 30 = 1.101,00 TL</td></tr>
<tr><td>Günlük prim (%32)</td><td>1.101,00 × 0,32 = 352,32 TL</td></tr>
<tr><td>Borçlanma tutarı</td><td>720 × 352,32 = <strong>253.670,40 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı örnekte iki doğum için toplam 1.440 gün borçlanılırsa tutar 507.340,80 TL olur. Altı aylık (180 gün) bir askerlik süresi 2026'da alt sınırdan borçlanıldığında günlük prim 1.101,00 × 0,45 = 495,45 TL, tutar 180 × 495,45 = 89.181,00 TL'dir. Üst sınırdan (9.909,00 TL, günlük prim 4.459,05 TL) 180 gün için tutar 802.629,00 TL'ye çıkar.</p>
<h2>Yurt dışı borçlanması nasıl hesaplanır?</h2>
<p>18 yaşından sonra yurt dışında geçen ve belgelenen sigortalılık süreleri, bu sürelerin arasında ya da sonunda kalan işsizlik süreleri (her biri en çok 1 yıl) ve yurt dışında ev kadını olarak geçen süreler 3201 sayılı Kanunla borçlanılabilir. Tutar aynı formülle bulunur: <code>gün × seçilen günlük kazanç × %45</code>. Yurt dışı borçlanmasında 4/a–4/b ayrımı olmadan tek oran (%45) uygulanır ve tutar, borcun tebliğinden itibaren <strong>3 ay</strong> içinde ödenir (3201 s.K. md. 4). Kanunda toplam gün sınırı yoktur; araç teknik olarak 18.000 günle sınırlar.</p>
<table>
<thead><tr><th>Örnek (2026)</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>720 gün, alt sınır</td><td>720 × 1.101,00 × 0,45 = 720 × 495,45</td><td>356.724,00 TL</td></tr>
<tr><td>720 gün, üst sınır</td><td>720 × 9.909,00 × 0,45 = 720 × 4.459,05</td><td>3.210.516,00 TL</td></tr>
<tr><td>1.800 gün, günlük 2.000,00 TL</td><td>1.800 × 900,00</td><td>1.620.000,00 TL</td></tr>
</tbody>
</table>
<p>Borçlanılan yurt dışı süreleri 4/b (Bağ-Kur) kapsamında sayılır; aylık bağlanması için Türkiye'ye kesin dönüş ve yazılı talep gerekir (3201 s.K. md. 5–6). Vazgeçen ya da aylık şartlarını sağlayamayan kişiye ödenen tutar talep hâlinde faizsiz iade edilir. İkili sosyal güvenlik sözleşmeleriyle hizmet birleştirme kapsam dışıdır. Bağ-Kur aylığının tahmini için <a href="/araclar/emekli-maasi-hesaplama">Emekli Maaşı Hesaplama</a> aracında 4/b seçeneğini kullanabilirsiniz.</p>
<h2>5510 md. 41'deki diğer borçlanma türleri</h2>
<table>
<thead><tr><th>Tür</th><th>Dayanak</th><th>Oran</th><th>Araçtaki gün sınırı</th></tr></thead>
<tbody>
<tr><td>Doktora / tıpta uzmanlık (sigortasız, normal öğrenim süresi)</td><td>md. 41/1-d</td><td>%45</td><td>2.520 (teknik sınır; kabul edilecek süreyi SGK belirler)</td></tr>
<tr><td>Avukatlık stajı (sigortasız)</td><td>md. 41/1-e</td><td>%45</td><td>360 (staj süresi 1 yıl)</td></tr>
<tr><td>Kısmi süreli çalışmada eksik süreler</td><td>md. 41/1-i</td><td>%45; genel sağlık sigortası primi ödenmiş süreler için %39</td><td>18.000</td></tr>
<tr><td>Aylıksız izin, beraatle sonuçlanan tutukluluk, grev ve lokavt, fahrî asistanlık, seçim için istifa, resmî öğrencilik</td><td>md. 41/1-c, f, g, h, ı, j</td><td>%45</td><td>18.000</td></tr>
</tbody>
</table>
<p>Örnekler: 1.440 günlük doktora süresi alt sınırdan 1.440 × 495,45 = 713.448,00 TL; 360 günlük avukatlık stajı 178.362,00 TL; genel sağlık sigortası primi ödenmiş 100 günlük kısmi süre 100 × 429,39 = 42.939,00 TL'dir (primi ödenmemişse %45 ile 49.545,00 TL). Bu türlerde ödeme süresi tebliğden 1 aydır. Araç yalnızca tutarı hesaplar; sürenin borçlanılabilir olup olmadığına SGK karar verir.</p>
<h2>Eksik gün kadar borçlanma ve günlük kazanç seçimi</h2>
<p>Borçlanmanın amacı çoğunlukla emeklilik için eksik kalan prim gününü tamamlamaktır. Bu durumda yalnız eksik gün kadar borçlanmak maliyeti düşürür. Örneğin 540 günlük askerlik süresi olan ve emekliliğe 400 günü eksik kalan bir sigortalı, 2026'da alt sınırdan yalnızca 400 gün borçlanırsa 400 × 495,45 = <strong>198.180,00 TL</strong> öder. Sürenin tamamını alt sınırdan borçlanması 267.543,00 TL tutardı.</p>
<p>Günlük kazanç seçimi tutarı doğrudan etkiler. Aynı 540 gün, günlük 2.000,00 TL kazanç üzerinden borçlanılırsa günlük prim 900,00 TL, toplam 486.000,00 TL olur. Yüksek kazanç seçmek yalnızca borçlanılan günlerin ortalama kazanca katkısını artırır; bağlanacak aylığa etkisi toplam prim gününüz içindeki payla sınırlıdır. Karar verirken eksik gün sayısını ve aylığa etkisini birlikte değerlendirin. Eksik gün sayısını <a href="/araclar/emeklilik-hesaplama">Emeklilik Hesaplama</a>, aylığa etkisini <a href="/araclar/emekli-maasi-hesaplama">Emekli Maaşı Hesaplama</a> aracıyla tahmin edebilirsiniz.</p>
<h2>Başvuru ve ödeme adımları</h2>
<ol>
<li>Borçlanılacak süreyi belgeleyin: askerlikte terhis belgesi veya askerlik şubesi yazısı, doğumda nüfus kayıtları esas alınır.</li>
<li>Başvuruyu e-Devlet'teki SGK borçlanma hizmetinden ya da SGK il veya sosyal güvenlik merkezine dilekçeyle yapın; borçlanılacak gün sayısını ve günlük kazancı belirtin.</li>
<li>SGK borç tutarını hesaplayıp tebliğ eder. Tebliğden itibaren bir ay içinde tutarın tamamı ödenmelidir.</li>
<li>Ödeme sonrası borçlanılan günler hizmet dökümüne işlenir; dökümü e-Devlet'ten kontrol edin.</li>
</ol>
<p>Alt sınır her yıl brüt asgari ücretle birlikte değiştiği için, başvuru yılını ertelemek tutarı artırabilir. Güncel değerler için <a href="/oranlar/asgari-ucret">asgari ücret</a> ve <a href="/oranlar/sgk-taban-tavan">SGK taban ve tavan</a> sayfalarına bakabilirsiniz.</p>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Borçlanma tutarı, başvurunun yapıldığı tarihteki asgari ücrete ve prim oranına göre hesaplanır. Asgari ücret arttığında aynı gün için ödenecek tutar da artar.</li>
<li>SGK'nın tebliğ ettiği tutar, tebliğ tarihinden itibaren bir ay içinde ödenmelidir (5510 md. 41). Süresinde ödenmeyen borçlanma için yeniden başvuru gerekir; bu durumda yeni başvuru tarihindeki sınırlar ve oran uygulanır.</li>
<li>Talep edilen günün tamamını değil, yalnızca bir kısmını borçlanmak mümkündür. Emeklilik için eksik gününüz kadar borçlanmak maliyeti düşürür.</li>
<li>Borçlanılan süre ilk sigortalılık başlangıcından önceyse (örneğin işe başlamadan önce yapılan askerlik), ödeme sonrasında sigortalılık başlangıç tarihi borçlanılan gün sayısı kadar geriye götürülür (5510 md. 41). Bu, emeklilik şartlarınızı değiştirebilir; durumunuzu SGK kayıtlarıyla kontrol edin.</li>
<li>Doğum borçlanmasında çocuğun yaşıyor olması ve borçlanılan sürede sigortalı olarak çalışılmamış olması gibi şartlar aranır. Ayrıntılı şartlar ve gerekli belgeler için SGK'ya başvurun.</li>
<li>Aynı süre için iki ayrı borçlanma yapılamaz; çalışılan ve prim ödenen günlerle çakışan süreler borçlanılmaz.</li>
</ul>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3201&amp;MevzuatTur=1&amp;MevzuatTertip=5">3201 sayılı Yurt Dışında Bulunan Türk Vatandaşlarının Yurt Dışında Geçen Sürelerinin Sosyal Güvenlikleri Bakımından Değerlendirilmesi Hakkında Kanun</a> md. 1, 4, 5 ve 6 (yurt dışı borçlanması: kapsam, %45 oran, 3 aylık ödeme süresi, 4/b sayılma); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 41 (borçlanılabilen süreler, oran, bir aylık ödeme süresi ve sigortalılık başlangıcının geriye götürülmesi; oran ibaresi 7566 sayılı Kanunun 21. maddesiyle değişti, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>, yürürlük 01.01.2026) ve md. 82 (prime esas kazanç alt ve üst sınırı). Kaynak: mevzuat.gov.tr 5510 sayılı Kanun güncel metni ve 7566 sayılı Kanun; kaynak ve kontrol tarihi 22.11.2026 (yurt dışı ve diğer türler 02.12.2026). Kesin tutar için e-Devlet'teki SGK borçlanma hizmeti veya SGK il müdürlüğünün tebliğ yazısı esas alınmalıdır.</p>
HTML,
    'damga-vergisi-hesaplama' => <<<'HTML'
<h2>Damga vergisi nasıl hesaplanır?</h2>
<p>Damga vergisi, 488 sayılı Damga Vergisi Kanunu'na ekli (1) sayılı tabloda sayılan kâğıtlar üzerinden alınır. Belli bir parayı içeren kâğıtlarda vergi <strong>nispi</strong>dir: kâğıtta yazılı tutar, belge türüne göre belirlenen binde oranla çarpılır. Belli bir para içermeyen kâğıtlar (beyannameler, bazı tutanaklar gibi) ise <strong>maktu</strong> tutarla vergilendirilir; bu araç nispi vergiyi hesaplar.</p>
<ol>
<li>Belge türünü seçin. Oran, belgenin adına değil niteliğine göre belirlenir.</li>
<li>Matrahı belirleyin. Sözleşmede yazılı bedel, taahhüt ya da teminat tutarı veya brüt ücret matrahtır. Kira sözleşmesinde matrah, aylık kira ile sözleşme süresinin çarpımıdır.</li>
<li>Matrahı binde oranla çarpın: <code>vergi = matrah × oran ÷ 1.000</code>.</li>
<li>Bulunan tutar kağıt başına üst sınırı aşıyorsa üst sınır uygulanır.</li>
<li>Kâğıt birden fazla asıl nüsha olarak imzalansa da nispi vergi yalnızca bir nüsha için ödenir. Her nüshanın ayrı vergilendirilmesi kuralı maktu vergili kâğıtlar için geçerlidir.</li>
</ol>

<h2>2026 nispi damga vergisi oranları</h2>
<table>
<thead><tr><th>Belge türü</th><th>Oran</th></tr></thead>
<tbody>
<tr><td>Belli parayı içeren mukavelenameler (sözleşmeler), taahhütnameler ve temliknameler</td><td>Binde 9,48</td></tr>
<tr><td>Kefalet, teminat ve rehin senetleri</td><td>Binde 9,48</td></tr>
<tr><td>Kira sözleşmeleri (sözleşme süresine göre kira bedeli üzerinden)</td><td>Binde 1,89</td></tr>
<tr><td>Fesihnameler (belli parayı içeren bir kâğıda ilişkin olanlar dahil)</td><td>Binde 1,89</td></tr>
<tr><td>Kamu kurumlarınca yapılan ihalelere ilişkin ihale kararları</td><td>Binde 5,69</td></tr>
<tr><td>Maaş, ücret, gündelik ve benzeri ödemeler</td><td>Binde 7,59</td></tr>
</tbody>
</table>
<p>Fesihname gibi listede ayrıca seçilemeyen kâğıtlar için formda "Diğer" türünü seçip oranı girin. Kağıt başına üst sınır 2026 yılı için <strong>29.115.961,10 TL</strong>'dir. Bu tutar kural olarak yeniden değerleme oranıyla güncellenir; 2026 tutarlarında 2025 yılı yeniden değerleme oranı (%25,49) yerine Cumhurbaşkanı Kararı (10783) ile %18,95 uygulanmıştır (Damga Vergisi Kanunu Genel Tebliği Seri No: 71, Resmî Gazete 31.12.2025). Kaynak ve son kontrol tarihi 23.11.2026: oranlar ve üst sınır, Damga Vergisi Kanunu Genel Tebliği Seri No: 71'in (Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer) metni ve ekindeki (1) sayılı tabloyla karşılaştırılmıştır.</p>

<h2>Sözleşme türüne göre damga vergisi tutarı</h2>
<table>
<thead><tr><th>Belge</th><th>Hesap</th><th>Vergi</th></tr></thead>
<tbody>
<tr><td>1.000.000 TL bedelli hizmet sözleşmesi, 2 asıl nüsha</td><td>1.000.000 × 9,48 ÷ 1.000 (tek nüsha)</td><td>9.480,00 TL</td></tr>
<tr><td>Aylık 25.000 TL, 12 ay süreli kira sözleşmesi</td><td>300.000 × 1,89 ÷ 1.000</td><td>567,00 TL</td></tr>
<tr><td>Aylık 40.000 TL, 36 ay süreli kira sözleşmesi</td><td>1.440.000 × 1,89 ÷ 1.000</td><td>2.721,60 TL</td></tr>
<tr><td>2.000.000 TL tutarlı teminat senedi</td><td>2.000.000 × 9,48 ÷ 1.000</td><td>18.960,00 TL</td></tr>
<tr><td>5.000.000 TL bedelli kamu ihale kararı</td><td>5.000.000 × 5,69 ÷ 1.000</td><td>28.450,00 TL</td></tr>
<tr><td>50.000 TL brüt ücret ödemesi</td><td>50.000 × 7,59 ÷ 1.000</td><td>379,50 TL</td></tr>
<tr><td>4.000.000.000 TL bedelli sözleşme</td><td>Hesaplanan 37.920.000 TL &gt; üst sınır</td><td>29.115.961,10 TL</td></tr>
</tbody>
</table>
<p>İlk örnekte taraflar sözleşmeyi iki asıl nüsha olarak imzalamıştır. 488 sayılı Kanun'un 5. maddesi (6728 sayılı Kanunla yapılan değişiklik, 09.08.2016'dan itibaren) uyarınca nispi vergiye tabi kâğıtlarda yalnızca bir nüsha vergilendirildiği için ödenecek vergi 9.480 TL'dir. Damga Vergisi Kanunu Genel Tebliği Seri No: 60'taki örnek de aynı sonuca varır.</p>

<h2>Matrah, istisna ve ödeme</h2>
<ul>
<li>Sözleşme bedeline KDV dahil edilmez; KDV ayrıca gösteriliyorsa matrah KDV hariç tutardır.</li>
<li>Kanuna ekli (1) sayılı tablonun I/A-2 bendi, kira sözleşmelerinde matrahı "mukavele süresine göre kira bedeli" olarak belirler. Süresi belirsiz kira sözleşmelerinde matrahın nasıl hesaplanacağına ilişkin Kanunda ve tebliğlerde açık bir kural yoktur. Araç yalnızca formda girdiğiniz süreyle hesap yapar; süresiz bir sözleşmede esas alınacak matrahı vergi dairesinden veya özelge yoluyla teyit edin.</li>
<li>Ücretlerde asgari ücrete isabet eden kısım damga vergisinden istisnadır. 2026'da brüt asgari ücret 33.030,00 TL olduğundan istisna tutarı aylık 33.030,00 × 7,59 ÷ 1.000 = 250,70 TL'dir; 50.000 TL brüt ücretli bir çalışanın bordrosunda kesilecek damga vergisi 379,50 − 250,70 = 128,80 TL olur. Bordrodaki damga vergisini bu araçla değil, <a href="/araclar/maas-hesaplama">maaş hesaplama</a> aracıyla hesaplayın; asgari ücret tutarları <a href="/oranlar/asgari-ucret">asgari ücret</a> sayfasındadır.</li>
<li>Kira sözleşmesinin damga vergisi, kira ödemelerindeki gelir vergisi stopajından ayrıdır. İşyeri kirasında stopaj tutarı için <a href="/araclar/kira-stopaji-hesaplama">kira stopajı hesaplama</a> aracını kullanın.</li>
<li>Vergiyi kim öder: kâğıdı imzalayanlar müteselsilen sorumludur; taraflar vergiyi aralarında paylaştırabilir.</li>
<li>Resmî dairelerle yapılan işlemlerde vergi genellikle ödeme sırasında kesilerek tahsil edilir. Diğer durumlarda vergi, kâğıdın düzenlendiği ayı izleyen ayın muhtasar beyannamesiyle ya da damga vergisi beyannamesiyle beyan edilir.</li>
<li>Kanuna ekli (2) sayılı tabloda sayılan kâğıtlar (örneğin bazı kredi ve ihracat işlemleri) istisnadır.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> md. 1 (konu), md. 5 (nüshalar: nispi vergide yalnızca bir nüsha), md. 14 (her bir kâğıt için üst sınır) ve ekli (1) sayılı tablo.</li>
<li>Damga Vergisi Kanunu Genel Tebliği Seri No: 60: 6728 sayılı Kanunla yapılan nüsha değişikliğinin uygulanması.</li>
<li>Damga Vergisi Kanunu Genel Tebliği Seri No: 71: 2026 yılı maktu tutarlar ve üst sınır.</li>
</ul>
HTML,
    // 0159 öncesi (2027 gider avansı eklenmeden)
    'dava-harci-hesaplama' => <<<'HTML'
<h2>Dava harcı nasıl hesaplanır?</h2>
<p>Hukuk davalarında harç tek seferde ödenmez. Dava açılırken <strong>başvurma harcı</strong> ve <strong>peşin karar ve ilam harcı</strong> yatırılır, avukatla açılan davada vekâletname suret harcı eklenir; ayrıca HMK md. 120'ye göre <strong>gider avansı</strong> istenir. Dava değeri sonradan artırılırsa ıslah (tamamlama) harcı, karar verildiğinde ise karar ve ilam harcının kalan kısmı ödenir.</p>
<ol>
<li><strong>Nispi harç:</strong> dava değeri × binde 68,31, en az 732,00 TL.</li>
<li><strong>Peşin harç:</strong> nispi harcın dörtte biri. Ölüm ve cismani zarar nedeniyle açılan tazminat davalarında yirmide biridir (Harçlar Kanunu md. 28/a).</li>
<li><strong>Başvurma harcı:</strong> mahkemeye göre maktu tutardır.</li>
<li><strong>Gider avansı:</strong> 5 × taraf sayısı × tebligat ücreti + 530 TL (HMK Gider Avansı Tarifesi md. 4).</li>
<li><strong>Karar harcı:</strong> hükmedilen tutarın nispi harcından ödenen peşin harç düşülür, kalan bakiyedir.</li>
</ol>

<h2>Formüller</h2>
<table>
<thead><tr><th>Kalem</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Peşin harç</td><td>dava değeri × 68,31 / 1000 / 4 (ölüm ve cismani zararda / 20)</td></tr>
<tr><td>Islah harcı</td><td>(yeni değer − eski değer) × 68,31 / 1000 / 4</td></tr>
<tr><td>Karar harcı (kabul)</td><td>kabul edilen tutar × 68,31 / 1000, en az 732,00 TL</td></tr>
<tr><td>Karar harcı (ret, değeri belli olmayan dava)</td><td>maktu 732,00 TL</td></tr>
<tr><td>Feragat, kabul, sulh</td><td>nispi harcın ilk celsede 1/3'ü, sonraki celselerde 2/3'ü</td></tr>
<tr><td>Bakiye</td><td>karar harcı − ödenen peşin ve ıslah harçları (eksi çıkarsa iade)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Açılış:</strong> 100.000 TL'lik alacak davası, asliye hukuk mahkemesi, iki taraf, avukatlı, tebligat ücreti 265 TL.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Başvurma harcı</td><td>Asliye mahkemesi</td><td>732,00 TL</td></tr>
<tr><td>Peşin harç</td><td>100.000 × 0,06831 = 6.831,00; / 4</td><td>1.707,75 TL</td></tr>
<tr><td>Vekâletname suret harcı</td><td>1 vekâletname</td><td>104,00 TL</td></tr>
<tr><td>Gider avansı</td><td>5 × 2 × 265 + 530</td><td>3.180,00 TL</td></tr>
<tr><td>Baro vekâlet pulu</td><td>1 vekâletname (harç değil)</td><td>164,00 TL</td></tr>
<tr><td><strong>Toplam</strong></td><td></td><td><strong>5.887,75 TL</strong></td></tr>
</tbody>
</table>
<p><strong>Karar:</strong> dava tamamen kabul edilirse karar harcı 6.831,00 TL olur. Peşin ödenen 1.707,75 TL düşülünce davalıdan alınacak bakiye 5.123,25 TL'dir. Dava 60.000 TL üzerinden kısmen kabul edilirse karar harcı 4.098,60 TL, bakiye 2.390,85 TL olur. Dava reddedilirse maktu 732,00 TL karar harcı alınır ve fazla ödenen 975,75 TL istek üzerine iade edilir.</p>
<p><strong>Islah:</strong> bilirkişi raporundan sonra talep 100.000 TL'den 250.000 TL'ye çıkarılırsa ıslah harcı 150.000 × 0,06831 / 4 = 2.561,63 TL'dir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Harcın tamamını peşin ödemek:</strong> açılışta nispi harcın yalnız dörtte biri ödenir; kalanı karar sonrasında istenir.</li>
<li><strong>Islah harcını yeni değerin tamamı üzerinden hesaplamak:</strong> yalnız artırılan kısım harca tabidir.</li>
<li><strong>Baro pulunu harç saymak:</strong> vekâlet pulu baroya ödenir; açılış toplamına girer, harç toplamına girmez.</li>
<li><strong>Yılı karıştırmak:</strong> harç, ödendiği yılın tarifesiyle alınır; ertesi yıla kalan ıslah ya da kararda yeni yılın tutarları uygulanır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 16, 22, 27, 28, 30 ve 31 ile kanuna bağlı (1) sayılı tarifenin (A) bölümü; tutarlar Harçlar Kanunu Genel Tebliği (Seri No: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, sayı 33124</a> (5. mükerrer). Gider avansı: 6100 sayılı HMK md. 120 ve HMK Gider Avansı Tarifesi md. 4 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/10/20251028.htm">Resmî Gazete 28.10.2025, sayı 33061</a>; 2026'da yeni tarife yayımlanmadı). Son kontrol: 02.12.2026.</p>
<p>Sonuçlar bilgilendirme amaçlıdır. Kesin tutarı mahkeme veznesi ve UYAP belirler. Harç muafiyetleri, adli yardım, idari ve ceza yargısı harçları hesaplanmaz. Avukatlık ücreti için <a href="/araclar/vekalet-ucreti-hesaplama">vekalet ücreti hesaplama</a>, icra takibi giderleri için <a href="/araclar/icra-masrafi-hesaplama">icra masrafı hesaplama</a>, dava öncesi faiz için <a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a> aracını kullanabilirsiniz.</p>
HTML,
    'dogum-izni-hesaplama' => <<<'HTML'
<h2>Doğum izni kaç hafta?</h2>
<p>4857 sayılı İş Kanunu'nun 74. maddesi, 7578 sayılı Kanunla (RG 01.05.2026/33240, yayımı tarihinde yürürlükte) değiştirildi. Kadın işçinin analık izni artık <strong>doğumdan önce 8, doğumdan sonra 16 hafta, toplam 24 hafta</strong>dır. Çoğul gebelikte doğum öncesine 2 hafta eklenir ve toplam 26 hafta olur. Doktor onayıyla doğuma <strong>2 hafta</strong> kalana kadar çalışılabilir; çalışılan süre doğum sonrasına eklenir. Eşin babalık izni 10 güne çıktı. Aynı süreler 657 sayılı Kanuna tabi memurlar için de uygulanır.</p>

<h2>Doğum izni nasıl hesaplanır?</h2>
<ol>
<li><strong>Başlangıç:</strong> tahmini doğum tarihinden 56 gün (çoğulda 70 gün) önce. Doktor onayıyla daha geç başlanabilir, ancak doğuma en az 14 gün kalmalıdır.</li>
<li><strong>Doğum öncesi kullanılan gün:</strong> izin başlangıcından gerçek doğum gününe kadar geçen gün.</li>
<li><strong>Aktarılan gün:</strong> 56 (çoğulda 70) gün ile kullanılan gün arasındaki fark. Erken doğumda ve doktor onayıyla geç çıkışta bu günler doğum sonrasına eklenir; toplam süre değişmez.</li>
<li><strong>Bitiş:</strong> doğum günü doğum sonrası iznin ilk günü sayılır. Bitiş = doğum + (112 + aktarılan) − 1 gün; ertesi gün işe dönüş günüdür.</li>
<li><strong>Geç doğum:</strong> doğum tahminden sonra olursa doğum öncesi süre uzar; doğum sonrası 16 hafta kısalmaz.</li>
</ol>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Doğum öncesi süre (P)</td><td>8 hafta = 56 gün (çoğul 10 hafta = 70 gün)</td></tr>
<tr><td>İzin başlangıcı</td><td>tahmini doğum − P (ya da doktor onaylı başlama tarihi)</td></tr>
<tr><td>Aktarılan gün</td><td>max(0, P − doğumdan önce kullanılan gün)</td></tr>
<tr><td>İzin bitişi</td><td>doğum + 112 + aktarılan − 1</td></tr>
<tr><td>Yarım çalışma</td><td>1. doğum 60, 2. doğum 120, sonrakiler 180 gün; çoğulda +30; engelli çocukta 360 gün</td></tr>
<tr><td>Analık ödeneği</td><td>günlük kazanç × 2/3 × 168 gün (çoğul 182)</td></tr>
<tr><td>Yarım çalışma ödeneği</td><td>(yarım çalışma günü ÷ 2) × günlük brüt asgari ücret − damga vergisi</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Örnek 1 (tekil, standart):</strong> Tahmini ve gerçek doğum 15.03.2027. İzin 18.01.2027'de başlar, 04.07.2027'de biter; işe dönüş 05.07.2027. Toplam 168 gün. İlk doğumda 05.07.2027'den itibaren 60 gün yarım çalışma hakkı vardır.</p>
<p><strong>Örnek 2 (erken doğum):</strong> Tahmini 15.03.2027, izin 18.01.2027'de başladı, doğum 01.03.2027. Doğumdan önce 42 gün kullanıldı; kalan 14 gün doğum sonrasına eklenir: 112 + 14 = 126 gün, bitiş yine 04.07.2027.</p>
<p><strong>Örnek 3 (doğuma 2 hafta kalana kadar çalışma):</strong> İzne 01.03.2027'de çıkılırsa 42 gün aktarılır; doğum sonrası 154 gün, bitiş 15.08.2027, işe dönüş 16.08.2027.</p>
<p><strong>Örnek 4 (çoğul gebelik):</strong> Doğum 15.03.2027 ise izin 04.01.2027'de başlar, 04.07.2027'de biter (182 gün); ilk doğumda yarım çalışma 90 gün.</p>
<p><strong>Örnek 5 (analık ödeneği):</strong> Son 12 ayda 360 gün, toplam 396.360 TL prime esas kazanç: günlük kazanç 1.101,00 TL, günlük ödenek 734,00 TL, 168 gün için <strong>123.312,00 TL</strong> (çoğulda 133.588,00 TL). İlk doğumda yarım çalışma ödeneği 30 gün × 1.101,00 = 33.030,00 TL, damga vergisi düşülünce <strong>32.779,30 TL</strong>.</p>
<p>Örnek 6 (asgari ücretin üzerinde kazanç): Son 12 ayda her ay 60.000 TL prime esas kazanç ve 360 prim günü varsa toplam 720.000 TL'dir. Günlük kazanç 720.000 / 360 = 2.000,00 TL, günlük ödenek 1.333,33 TL, 168 günlük analık ödeneği 223.999,44 TL olur.</p>
<p>Örnek 7 (üst sınır): Günlük kazanç, 2026 üst sınırı olan 9.909,00 TL'yi aşamaz. Bu sınırdaki bir çalışana günlük 6.606,00 TL, 168 gün için 1.109.808,00 TL ödenir; ücret bundan yüksek olsa da ödenek artmaz.</p>

<h2>Doğum izninde maaşı kim öder?</h2>
<p>İş Kanunu md. 74, analık izni süresi için işverene ücret ödeme yükümlülüğü yüklemez; ücretli izin olarak yalnız hamilelikteki periyodik kontrolleri sayar. Bu dönemde kadın işçinin geliri SGK'nın analık ödeneğidir: 5510 sayılı Kanun md. 18/1-c ödeneği doğumdan önceki 8 ve sonraki 16 haftada çalışmadığı her gün için verir. İş sözleşmesi ya da toplu sözleşme ücretin işverence de ödenmesini öngörebilir.</p>
<p>Bağ-Kur (4/1-b) sigortalısı kadın da analık ödeneği alır. Md. 18'in ikinci fıkrasına göre genel sağlık sigortası primi dahil tüm prim borçlarının ödenmiş olması gerekir. En az 90 gün kısa vadeli prim şartı 4/1-b için de geçerlidir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Eski süreleri kullanmak:</strong> 01.05.2026'dan önce doğum sonrası izin 8 haftaydı (toplam 16 hafta). Bu tarihten sonraki doğumlarda 16 hafta uygulanır.</li>
<li><strong>Erken doğumda günleri kaybetmek:</strong> Doğumdan önce kullanılamayan günler kaybolmaz, doğum sonrasına eklenir.</li>
<li><strong>Yarım çalışmayı ücretli sanmak:</strong> Yarım çalışma ücretsizdir; koşulları sağlayana İŞKUR yarım çalışma ödeneği öder (doğumdan önceki 3 yılda en az 600 gün işsizlik primi, izin bitiminden itibaren 30 gün içinde başvuru).</li>
<li><strong>Ödenek için prim şartını atlamak:</strong> Analık ödeneği için doğumdan önceki 1 yılda en az 90 gün kısa vadeli sigorta primi gerekir.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 74 (analık izni, yarım çalışma, ücretsiz izin) ve ek md. 2 (babalık izni) — 7578 sayılı Kanunla değişik (<a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260501.htm">RG 01.05.2026/33240</a>).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 17 (günlük kazanç) ve md. 18 (analık ödeneği: doğum öncesi 8, sonrası 16 hafta).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> ek md. 5 (yarım çalışma ödeneği).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 104 (memurlarda analık izni).</li>
</ul>
<p>Hesaplama bilgilendirme amaçlıdır; tarihler hekim raporuna, ödenek tutarı SGK ve İŞKUR kayıtlarına göre kesinleşir. Hekim raporuyla süre uzatılması, kısmi süreli çalışma, toplu sözleşmeyle işverence ödenen ücret ve memurlara özgü ek haklar kapsam dışıdır. Son kontrol: 01.12.2026.</p>
<p>İlgili araçlar: <a href="/araclar/rapor-parasi-hesaplama">Rapor Parası Hesaplama</a> (aynı ödenek kuralı), <a href="/araclar/asgari-ucret-hesaplama">Asgari Ücret Hesaplama</a>, <a href="/araclar/is-gunu-hesaplama">İş Günü Hesaplama</a>, <a href="/araclar/gun-hesaplama">Gün Hesaplama</a>, <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a>. Babalık, evlilik ve ölüm izninin kaç gün olduğunu ve işe dönüş tarihini <a href="/araclar/mazeret-izni-hesaplama">Mazeret İzni Hesaplama</a> aracıyla bulabilirsiniz.</p>
HTML,
    'engellilik-indirimi-hesaplama' => <<<'HTML'
<h2>Engellilik indirimi nedir?</h2>
<p>Gelir Vergisi Kanunu'nun 31. maddesine göre çalışma gücünün en az %40'ını kaybetmiş ücretliler, engellilik derecelerine göre belirlenen aylık bir tutarı gelir vergisi matrahından indirir. İndirim vergiden değil <strong>matrahtan</strong> düşülür; bu yüzden sağladığı vergi avantajı, ücretin bulunduğu vergi dilimine göre değişir. Tutarlar her yıl yeniden değerleme oranında güncellenir; 2026 tutarları 332 Seri No.lu Gelir Vergisi Genel Tebliği ile ilan edilmiştir.</p>
<table>
<thead><tr><th>Derece</th><th>Çalışma gücü kaybı</th><th>2026 aylık indirim</th></tr></thead>
<tbody>
<tr><td>1. derece</td><td>%80 ve üzeri</td><td>12.000 TL</td></tr>
<tr><td>2. derece</td><td>%60–%79</td><td>7.000 TL</td></tr>
<tr><td>3. derece</td><td>%40–%59</td><td>3.000 TL</td></tr>
</tbody>
</table>

<h2>Hesaplama nasıl yapılır?</h2>
<ol>
<li>Her ay brüt ücretten SGK işçi payı (%14) ve işsizlik sigortası işçi payı (%1) düşülerek gelir vergisi matrahı bulunur. SGK kesintisi tavan ücret üzerinden sınırlanır.</li>
<li>İndirimin başladığı aydan itibaren matrahtan derece tutarı düşülür. Matrah indirim tutarından küçükse indirim matrah kadar uygulanır; matrah sıfırın altına inmez ve kullanılamayan kısım sonraki aya devretmez.</li>
<li>İndirimsiz ve indirimli matrah için yıl başından itibaren iki ayrı kümülatif tutulur; her ayın vergisi ücret tarifesine göre <code>tarife(önceki kümülatif + bu ay) − tarife(önceki kümülatif)</code> olarak bulunur.</li>
<li>Her iki senaryoda da asgari ücret gelir vergisi istisnası (GVK md. 23/18) hesaplanan vergiden düşülür; istisna o ayın vergisini aşamaz.</li>
<li>İki senaryonun ödenecek vergileri arasındaki fark, engellilik indiriminin o aydaki vergi avantajıdır.</li>
</ol>
<p><code>Avantaj = GV(matrah) − GV(matrah − indirim)</code>. Matrah %15 dilimindeyken aylık avantaj indirim tutarının %15'idir: 1. derecede 12.000 × %15 = 1.800 TL, 2. derecede 1.050 TL, 3. derecede 450 TL. Kümülatif matrah üst dilimlere geçtikçe avantaj da artar.</p>

<h2>Örnek hesaplama</h2>
<p>Ocak–Aralık boyunca aylık 50.000 TL brüt ücret alan, 1. derece engelli bir çalışan için (2026 parametreleri): SGK işçi payı 7.000 TL, işsizlik payı 500 TL, aylık GV matrahı 42.500 TL'dir. İndirimden sonra matrah 30.500 TL'ye iner.</p>
<table>
<thead><tr><th>Ay</th><th>GV (indirimsiz)</th><th>GV (indirimli)</th><th>Avantaj</th></tr></thead>
<tbody>
<tr><td>Ocak</td><td>2.163,67 TL</td><td>363,67 TL</td><td>1.800,00 TL</td></tr>
<tr><td>Mayıs</td><td>3.288,67 TL</td><td>363,67 TL</td><td>2.925,00 TL</td></tr>
<tr><td>Haziran</td><td>4.288,67 TL</td><td>363,67 TL</td><td>3.925,00 TL</td></tr>
<tr><td>Aralık</td><td>5.859,90 TL</td><td>484,90 TL</td><td>5.375,00 TL</td></tr>
<tr><td>Yıl toplamı</td><td>42.318,77 TL</td><td>5.818,77 TL</td><td>36.500,00 TL</td></tr>
</tbody>
</table>
<p>Ocak–Nisan döneminde iki senaryo da %15 dilimindedir ve fark her ay 1.800 TL'dir. İndirimsiz matrah Mayıs'ta 190.000 TL'yi aşıp %20 dilimine girer; indirimli matrah ise bu sınırı ancak Temmuz'da aşar. Yıllık toplam matrah indirimsiz 510.000 TL, indirimli 366.000 TL'dir; yıllık vergi avantajı 36.500 TL, aylık ortalaması 3.041,67 TL olur.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li><strong>Asgari ücret istisnası:</strong> Ücreti asgari ücrete yakın olanlarda vergi istisnayla zaten sıfırlanabilir; indirim ek avantaj sağlamaz. Örneğin aylık 33.030 TL brüt asgari ücret alan çalışanın vergisi indirim olmadan da sıfırdır.</li>
<li><strong>Başlangıç ayı:</strong> İndirim, engellilik derecesinin belgelendiği ve işverene bildirildiği aydan itibaren uygulanır. Önceki aylar iki senaryoda da aynı kalır, ancak kümülatif matraha dahildir. Aylık ortalama avantaj, indirimin fiilen uygulandığı (indirim tutarı sıfırdan büyük olan) aylara bölünerek bulunur; başlangıçtan önceki aylar ile ücret ödenmeyen (0 yazılan) aylar ortalamaya katılmaz. Yıl içinde değişen ücretler için "12 ay ayrı" seçeneğini kullanın; çalışılmayan aylara 0 yazın.</li>
<li><strong>Belge:</strong> Ücretliler, engellilik derecesini gösteren sağlık kurulu raporuyla vergi dairesine başvurur; vergi dairesinin verdiği yazı işverene teslim edilir ve indirim bordroda uygulanır.</li>
<li><strong>Engelli yakına bakanlar:</strong> Bakmakla yükümlü olduğu engelli kişi bulunan ücretliler de bu indirimden yararlanabilir. Kendisi de engelli olan bir çalışan, kendi indirimi ile bakmakla yükümlü olduğu kişinin indirimini birlikte uygulayabilir.</li>
<li><strong>Serbest meslek erbabı:</strong> Serbest meslek kazancı elde eden engelliler indirimi bordroda değil, yıllık gelir vergisi beyannamesinde uygular. Bu durumda indirilecek tutar aylık tutarın 12 katıdır (2026 için 1. derecede 144.000 TL). Araç ücretliler için aylık bordro hesabı yapar.</li>
<li>Damga vergisi ve SGK primleri engellilik indiriminden etkilenmez. Net ücretteki artış, yalnızca gelir vergisindeki azalış kadardır.</li>
<li>Ücretin tamamını görmek için <a href="/araclar/maas-hesaplama">maaş hesaplama</a>, dilim geçişlerini incelemek için <a href="/araclar/gelir-vergisi-dilimleri">gelir vergisi dilimleri</a> araçlarını kullanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 31 (engellilik indirimi), md. 23/18 (asgari ücret istisnası), md. 103 (tarife); 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>, sayı 33124; 2026 tutarları). Son kontrol tarihi: 01.12.2026.</p>
HTML,
    'esnaf-muafiyeti-kontrol' => <<<'HTML'
<h2>Üç vergilendirme durumu</h2>
<p>Ticari faaliyette bulunan gerçek kişiler üç gruptan birine girer. <strong>Esnaf muaflığında</strong> (GVK md. 9) gelir vergisi mükellefiyeti doğmaz; defter tutulmaz, beyanname verilmez. <strong>Basit usulde</strong> (GVK md. 46–48) mükellefiyet vardır ama defter tutulmaz ve kazanç 2021'den beri GVK mükerrer md. 20/A ile gelir vergisinden istisnadır. Bu ikisine girmeyenler <strong>gerçek usulde</strong> defter tutar, gelir, geçici vergi ve KDV beyannamesi verir.</p>

<h2>Esnaf muaflığı kimleri kapsar?</h2>
<ul>
<li><strong>Evde üretim (md. 9/6):</strong> Dışarıdan işçi almadan, ev tipi aletler dışında muharrik kuvvet kullanmadan evde üretilen örgü, dikiş, nakış, tarhana, mantı gibi ürünleri işyeri açmadan satanlar. İnternetten yıllık satış, o yılın yıllık brüt asgari ücretini aşmamalıdır; 2026 için 33.030 × 12 = <strong>396.360 TL</strong>. Sınır aşılırsa izleyen yıl başından mükellefiyet tesis edilir; izleyen yılın Ocak ayı sonuna kadar md. 9/10 şartları sağlanırsa o yıl 9/10 kapsamında muaf kalınabilir. İki bentten aynı takvim yılında birlikte yararlanılamaz.</li>
<li><strong>Evde üretilen malların internetten satışı (md. 9/10):</strong> Satışların tamamının internet ve benzeri elektronik ortamlardan yapılması, sanayi tipi veya seri üretim yapabilen makine kullanılmaması, Esnaf Vergi Muafiyeti Belgesi alınması ve tüm hasılatın bankada açılan ticari hesaptan tahsil edilmesi şarttır. Banka aktarılan tutardan %4 (işçi çalıştırılıyorsa %2) gelir vergisi keser. 2026 hasılat sınırı <strong>1.900.000 TL</strong>'dir; aşılırsa izleyen yıldan itibaren gerçek usul uygulanır ve muafiyete dönülemez.</li>
<li><strong>Gezici çalışanlar (md. 9/1–2):</strong> Motorlu taşıt kullanmadan gezici ya da işyeri açmadan perakende satış yapanlar ve ayakkabı tamircisi, bileyici gibi küçük sanat erbabı. Giyim, süs eşyası ve değerli ev eşyası satanlar ile pazar takibiyle gıda satanlar kapsam dışıdır.</li>
<li><strong>Diğerleri:</strong> Kapı kapı dolaşarak hurda toplayanlar (md. 9/7), md. 47 şartlarını taşıyan geleneksel el sanatı ustaları (md. 9/8) ve konut çatısında 50 kW'a kadar tek tesisle ürettiği elektriğin fazlasını satanlar (md. 9/9).</li>
</ul>
<p>Başka bir faaliyeti nedeniyle gerçek usulde mükellef olanlar veya işi bir firmaya bağlı olarak yapanlar muaflıktan yararlanamaz. Muaf esnaftan mal veya hizmet alan işletmeler gider pusulası düzenler ve GVK md. 94/13 uyarınca kesinti yapar (ayrıntı için <a href="/araclar/gider-pusulasi-hesaplama">Gider Pusulası</a> aracı).</p>

<h2>Basit usul şartları ve 2026 hadleri</h2>
<table>
<thead><tr><th>Şart</th><th>2026 sınırı</th></tr></thead>
<tbody>
<tr><td>Yıllık kira bedeli (md. 47/2) — büyükşehir belediye sınırları içinde</td><td>99.000 TL</td></tr>
<tr><td>Yıllık kira bedeli — diğer yerler</td><td>60.000 TL</td></tr>
<tr><td>Satın aldığı malı satanlarda yıllık alım / yıllık satış (md. 48/1)</td><td>1.200.000 TL / 1.900.000 TL</td></tr>
<tr><td>Hizmet işlerinde yıllık gayrisafi iş hasılatı (md. 48/2)</td><td>600.000 TL</td></tr>
<tr><td>Satış ve hizmetin birlikte yapılması (md. 48/3)</td><td>1.200.000 TL</td></tr>
</tbody>
</table>
<p>Ayrıca kendi işinde bilfiil çalışmak ve başka bir faaliyetten gerçek usulde mükellef olmamak gerekir. Kuyumcular, sarraflar, ilan-reklam işi yapanlar, gayrimenkul alım-satımı yapanlar, komisyoncular ve şehirlerarası taşımacılar gibi md. 51'de sayılanlar basit usulden yararlanamaz. Şart yıl içinde kaybedilirse izleyen yıl gerçek usule geçilir. Milli piyango bileti, akaryakıt, şeker, çay, sigara ve alkollü içki gibi kâr haddi düşük mallarda md. 48/1 hadleri yerine Gelir Vergisi Genel Tebliği ile belirlenen özel ve daha yüksek alım-satım hadleri uygulanır; araç bu özel hadleri hesaba katmaz.</p>

<h2>2026'da büyükşehirlerdeki değişiklik</h2>
<p>9 Eylül 2025 tarihli Resmî Gazete'de yayımlanan <strong>10380 sayılı Cumhurbaşkanı Kararı</strong> ile 1 Ocak 2026'dan itibaren büyükşehir belediyesi olan 30 ilde, nüfusu 30.000'i aşan ilçelerde şu faaliyetler basit usulden çıkarıldı: emtia imalatı, emtia alım-satımı (işyeri açmadan gezici veya pazar takibiyle perakende satış hariç), inşaat işleri, motorlu taşıt bakım-onarımı, lokanta ve benzeri işletmeler, eğlence ve istirahat yerleri, şehir içi yolcu taşımacılığı. 10 Aralık 2025 tarihli ve 10679 sayılı Karar (RG 11.12.2025), mahalleye dönüşen ve nüfusu 2.000'i geçmeyen eski köy ve beldeleri şehir içi yolcu taşımacılığı dışındaki faaliyetler için kapsam dışında bıraktı. Nüfus, önceki yılın son günü itibarıyla TÜİK'in yayımladığı son veriye göre belirlenir. Listede olmayan berber, kuaför, terzi gibi hizmetler şartları sağlıyorsa basit usulde kalabilir.</p>

<h2>Örnekler</h2>
<ul>
<li>Evde ördüğü ürünleri internetten yılda 250.000 TL'ye satan, işçi çalıştırmayan kişi 396.360 TL sınırının altında kaldığı için <strong>esnaf muaflığındadır</strong>; ürün aldığı işletme gider pusulası düzenleyip %2 kesinti yapar.</li>
<li>İstanbul'da nüfusu 30.000'i aşan bir ilçede bakkal işleten mükellef, kirası ve cirosu hadlerin altında olsa da 10380 sayılı Karar nedeniyle 2026'dan itibaren <strong>gerçek usuldedir</strong>.</li>
<li>Büyükşehir olmayan bir ilde yıllık 48.000 TL kirayla berber dükkânı işleten ve 520.000 TL hasılat elde eden kişi <strong>basit usuldedir</strong>. Hasılat 640.000 TL'ye çıkarsa 600.000 TL sınırı aşıldığından 2026 sonuna kadar basit usulde kalır, 2027'den itibaren gerçek usule geçer.</li>
</ul>

<p>Basit usul ya da işletme defteri için muhasebe hizmetinin asgari ücretini <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a> aracında görebilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 9, mükerrer md. 20/A, md. 46, 47, 48, 51 ve 94/13; 332 Seri No.lu Gelir Vergisi Genel Tebliği (2026 hadleri, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">RG 31.12.2025, 33124 5. mükerrer</a>); 10380 sayılı Cumhurbaşkanı Kararı (RG 9.9.2025, 33012); 10679 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251211.htm">RG 11.12.2025, 33104</a>); GVK-100/2025-1 sayılı Gelir Vergisi Sirküleri; GİB Evlerde Üretilen Ürünlerin İnternet Üzerinden Satışında Esnaf Muaflığı Rehberi. Son kontrol: 01.12.2026.</p>
HTML,
    'fazla-mesai-hesaplama' => <<<'HTML'
<h2>Fazla mesai nasıl hesaplanır?</h2>
<p>4857 sayılı İş Kanunu'na göre haftalık çalışma süresi en çok 45 saattir. Bu sürenin üstü <strong>fazla çalışma</strong>dır; her saatine normal saat ücretinin <strong>%50</strong> fazlası ödenir. Sözleşmede haftalık süre 45 saatin altında belirlenmişse (örneğin 40 saat), sözleşme süresini aşan ama 45 saati geçmeyen çalışmalar <strong>fazla sürelerle çalışma</strong>dır ve saat ücretinin <strong>%25</strong> fazlasıyla ödenir.</p>
<ol>
<li><strong>Saatlik ücret:</strong> aylık brüt ücret 225 saate bölünür. 225, ayın 30 gün ve günlük ortalama 7,5 saat (haftalık 45 saat / 6 gün) kabul edilmesinden gelir.</li>
<li><strong>Zamlı saat ücreti:</strong> fazla çalışmada saatlik × 1,50; fazla sürelerle çalışmada saatlik × 1,25.</li>
<li><strong>Brüt fazla mesai:</strong> zamlı saat ücreti × saat sayısı.</li>
<li><strong>Kesintiler:</strong> fazla mesai ücreti ücretin parçasıdır; SGK (%14) ve işsizlik (%1) primine, gelir vergisine ve damga vergisine tabidir.</li>
</ol>

<h2>Formül</h2>
<p><code>Fazla çalışma ücreti = Aylık brüt / 225 × 1,5 × saat</code></p>
<p><code>Fazla sürelerle çalışma ücreti = Aylık brüt / 225 × 1,25 × saat</code></p>
<p>Gelir vergisi, fazla mesai ödenen aydaki kümülatif matraha göre bulunur: <code>tarife(K + FM matrahı) − tarife(K)</code>. K, aynı ayın maaşı dâhil yıl başından beri biriken matrahtır. Asgari ücret istisnası maaşta kullanıldığı için fazla mesaiye ayrıca uygulanmaz. SGK primi, maaş ve fazla mesai toplamının SGK tavanını (2026'da 297.270 TL) aşmayan kısmından kesilir.</p>

<h2>Örnek hesaplama</h2>
<p>Aylık brüt ücreti 45.000 TL olan bir çalışan Ocak ayında 10 saat fazla çalışma ve 4 saat fazla sürelerle çalışma yapmıştır.</p>
<table>
<tr><th>Kalem</th><th>Tutar (TL)</th></tr>
<tr><td>Saatlik ücret (45.000 / 225)</td><td>200,00</td></tr>
<tr><td>Fazla çalışma (200 × 1,5 × 10)</td><td>3.000,00</td></tr>
<tr><td>Fazla sürelerle çalışma (200 × 1,25 × 4)</td><td>1.000,00</td></tr>
<tr><td><strong>Toplam brüt</strong></td><td><strong>4.000,00</strong></td></tr>
<tr><td>SGK işçi payı (%14)</td><td>560,00</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>40,00</td></tr>
<tr><td>Gelir vergisi (3.400 × %15; kümülatif 38.250 TL)</td><td>510,00</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>30,36</td></tr>
<tr><td><strong>Yaklaşık net</strong></td><td><strong>2.859,64</strong></td></tr>
</table>
<p>Aynı ödeme, kümülatif matrahın 398.000 TL olduğu bir ayda yapılsaydı 3.400 TL'lik matrahın 2.000 TL'si %20, 1.400 TL'si %27 oranıyla vergilenir; gelir vergisi 778,00 TL, net tutar 2.591,64 TL olurdu.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Fazla çalışmanın toplamı bir yılda <strong>270 saati</strong> aşamaz ve işçinin yazılı onayı gerekir (4857 md. 41/8 ve Fazla Çalışma Yönetmeliği).</li>
<li>İşçi isterse fazla çalışma ücreti yerine her fazla saat için 1 saat 30 dakika, fazla sürelerle çalışmada 1 saat 15 dakika serbest zaman kullanabilir; bu durumda ücret ödenmez.</li>
<li>Denkleştirme uygulanan işyerlerinde haftalık ortalama 45 saati aşmayan çalışmalar fazla çalışma sayılmaz.</li>
<li>Hafta tatili, ulusal bayram ve genel tatil günlerinde yapılan çalışmalar farklı kurallara tabidir; bu araç yalnızca haftalık süreyi aşan çalışmayı hesaplar.</li>
<li>Bazı toplu ve bireysel sözleşmelerde saatlik ücret 30 × 7,5 yerine farklı bir aylık saat ile bulunabilir; sözleşmeniz daha lehe ise onu esas alın.</li>
</ul>

<p>Ulusal bayram ve genel tatil günlerindeki çalışma için <a href="/araclar/resmi-tatil-mesaisi-hesaplama">resmî tatil mesaisi hesaplama</a>, izin hakkı ve kullanılmayan izin ücreti için <a href="/araclar/yillik-izin-hesaplama">yıllık izin hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 41 (fazla çalışma ve fazla sürelerle çalışma), md. 63 (çalışma süresi), İş Kanununa İlişkin Fazla Çalışma ve Fazla Sürelerle Çalışma Yönetmeliği; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80 ve 82; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 61 ve 103; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (1) sayılı tablo IV-1-b.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): %50 ve %25 zam oranları, serbest zaman karşılıkları ve yıllık 270 saat sınırı için 4857 sayılı İş Kanunu md. 41 (mevzuat.gov.tr güncel metni); 225 saatlik bölen için Yargıtay'ın aylık ücretlilerde 30 gün × 7,5 saat kabulü; ücret damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>). Yer altı maden işlerinde haftalık 37,5 saati aşan çalışma için zam en az %100'dür (md. 41, 6552 sayılı Kanunla eklenen fıkra); araç bu durumu hesaplamaz.</p>
HTML,
    'gss-primi-hesaplama' => <<<'HTML'
<h2>GSS primi kimleri kapsar?</h2>
<p>Genel sağlık sigortası (GSS) primini kendisi ödeyenler, 5510 sayılı Kanun'un 60. maddesinin birinci fıkrasının (g) bendindeki kişilerdir: çalışmayan, emekli olmayan, başka bir kapsamda sigortalı olmayan, eşinin ya da anne-babasının <strong>bakmakla yükümlü olduğu kişi</strong> sayılmayan ve başka bir ülkede sağlık sigortası hakkı bulunmayan Türk vatandaşları. Çalışan eşin üzerinden sağlık hizmeti alabilen ya da 4/a, 4/b veya 4/c kapsamında sigortalı olan kişi bu primi ayrıca ödemez.</p>

<h2>GSS primi nasıl hesaplanır?</h2>
<ol>
<li><strong>Prime esas kazanç:</strong> 5510 md. 80 uyarınca 60/1-g kapsamındakiler için prime esas günlük kazanç alt sınırının 30 katıdır; bu da o ayın <strong>brüt asgari ücreti</strong>ne eşittir (2026: 33.030 TL).</li>
<li><strong>Prim oranı:</strong> md. 81/1-f'ye göre %3 olan oran, 10602 sayılı Cumhurbaşkanı Kararı ile <strong>01.12.2025'ten itibaren %6</strong>'dır. Kasım 2025 ve öncesindeki aylar için %3 uygulanır.</li>
<li><strong>Aylık prim</strong> = brüt asgari ücret × oran; birden çok ay için her ay ayrı hesaplanıp toplanır.</li>
</ol>
<p>6824 sayılı Kanun ile 23.02.2017'den itibaren eski "gelir testi basamakları" (asgari ücretin 1/3'ü, 1 katı, 2 katı üzerinden prim) kaldırılmıştır. Bugün tek bir ayrım vardır: aile içi kişi başı geliri asgari ücretin üçte birinden az olanların primi devletçe ödenir; diğerleri asgari ücret üzerinden primi kendisi öder.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Sonuç</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Aylık GSS primi</td><td>Brüt asgari ücret × %6 (Kasım 2025 ve öncesi %3)</td></tr>
<tr><td>Dönem toplamı</td><td>Aylık primlerin toplamı</td></tr>
<tr><td>Kişi başı gelir</td><td>Hanenin aylık toplam geliri ÷ hanedeki kişi sayısı</td></tr>
<tr><td>Gelir testi eşiği</td><td>Brüt asgari ücret ÷ 3</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Aralık 2026:</strong> 33.030 × %6 = <strong>1.981,80 TL</strong> aylık prim. 2026 yılının tamamı için 12 × 1.981,80 = <strong>23.781,60 TL</strong>.</p>
<p><strong>Geçmiş dönem:</strong> 2025 yılında brüt asgari ücret 26.005,50 TL'dir. Kasım 2025 primi 26.005,50 × %3 = <strong>780,17 TL</strong>, Aralık 2025 primi 26.005,50 × %6 = <strong>1.560,33 TL</strong>'dir.</p>
<p><strong>Gelir testi:</strong> Hanenin aylık toplam geliri 30.000 TL ve hanede 3 kişi varsa kişi başı gelir 10.000 TL'dir. 2026 eşiği 33.030 ÷ 3 = 11.010 TL olduğundan prim devletçe ödenir. Gelir 45.000 TL, hane 4 kişi olsaydı kişi başı 11.250 TL eşiği aşar, aylık prim 1.981,80 TL olurdu.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Eski basamakları kullanmak:</strong> asgari ücretin 2 katı üzerinden prim gibi hesaplar 2017'de kaldırıldı.</li>
<li><strong>Gelir testini kendi hesabıyla kesin saymak:</strong> testi Sosyal Güvenlik Kurumu yapar ve hanedeki taşınır, taşınmaz ve harcamaları da değerlendirir. Araçtaki hane geliri girişi yalnız ön değerlendirmedir; gelir testi başvurusu yapılmadan devlet ödemesi başlamaz.</li>
<li><strong>Bağ-Kur'daki GSS payıyla karıştırmak:</strong> isteğe bağlı sigortalıların ödediği %12 genel sağlık sigortası payı farklı bir statüdür.</li>
<li><strong>Gecikme zammını unutmak:</strong> vadesinde ödenmeyen primlere gecikme cezası ve zammı eklenir; araç yalnız asıl primi hesaplar.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 60/1-g (kapsam), 60/1-c-1 (gelir testi: kişi başı geliri asgari ücretin üçte birinden az olanlar), 80 (prime esas kazanç; 6824 sayılı Kanunla 23.02.2017'de değişik), 81/1-f (prim oranı) ve 10602 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/11/20251121.htm">RG 21.11.2025, 33084</a>; %6, yürürlük 01.12.2025); geçici md. 114 (7599 sayılı Kanun md. 10, <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261210.htm">RG 10.12.2026</a>; 01.01.2017 öncesi ödenmemiş primlerin tahsilinden vazgeçilmesi). Oran tarihçesi, gelir testi paydası ve geçmiş yılların asgari ücretleri mevzuat değiştikçe güncellenir; henüz yayımlanmamış yılların asgari ücreti hesaplanmaz. Son kontrol: 15.12.2026. Hesaplama bilgilendirme amaçlıdır.</p>
<p>Bağ-Kur primleri için <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a>, işçi ve işveren primleri için <a href="/araclar/sgk-primi-hesaplama">SGK primi hesaplama</a>, birikmiş prim borcunu taksitlendirmek için <a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme</a> araçlarına; güncel tutarlar için <a href="/oranlar/asgari-ucret">asgari ücret</a> sayfasına bakabilirsiniz.</p>
HTML,
    'huzur-hakki-hesaplama' => <<<'HTML'
<h2>Huzur hakkı nasıl vergilendirilir?</h2>
<p>Anonim şirketlerde yönetim kurulu üyelerine, tutarı esas sözleşmede veya genel kurul kararında belirlenmek şartıyla huzur hakkı ödenebilir (TTK md. 394). Gelir Vergisi Kanunu'nun 61. maddesi (fıkra 3, bent 4) yönetim ve denetim kurulu başkan ve üyelerine bu sıfatları nedeniyle ödenen para, ayın ve menfaatleri açıkça <strong>ücret</strong> sayar; ödemenin "huzur hakkı" adıyla yapılması bu niteliği değiştirmez. Bu nedenle huzur hakkı, ödeyen şirket tarafından GVK md. 94/1 uyarınca ücret tarifesiyle (GVK md. 103) kümülatif olarak gelir vergisi kesintisine ve 488 sayılı Damga Vergisi Kanunu'na ekli (1) sayılı tablonun IV-1-b fıkrası uyarınca binde 7,59 damga vergisine tabi tutulur; muhtasar ve prim hizmet beyannamesiyle beyan edilir.</p>
<p>Huzur hakkına GVK md. 23/18'deki <strong>asgari ücret gelir vergisi istisnası</strong> ve DVK'ya ekli (2) sayılı tablodaki <strong>asgari ücret damga vergisi istisnası</strong> da uygulanır. Bunu kurul üyelerinin huzur hakkı için doğrudan söyleyen özelge Bolu Defterdarlığı Gelir Müdürlüğü'nün 18.05.2023 tarihli, E-68509125-120.03[2022/18]-10124 sayılı özelgesidir (oda yönetim ve denetim kurulu üyeleri; anonim şirket yönetim kurulu üyelerine ödenen huzur hakkı da aynı hükümle ücret sayılır). Limited şirket ortaklarına ödenen huzur hakkı için de aynı sonuçta bir özelge vardır (İstanbul VDB, 22.05.2023, E-62030549-125-562790). GVK md. 23/18'e göre istisna nedeniyle alınmayan vergi, aylık asgari ücret üzerinden hesaplanan vergiyi aşamaz; birden fazla işverenden ücret alanlarda istisna yalnız en yüksek ücrete uygulanır. Bu durumda araçtaki istisna işaretini kaldırın.</p>

<h2>Hesaplama adımları</h2>
<ol>
<li>SGK primine tabiyse: SGK işçi payı = prime esas kazanç × %14, işsizlik işçi payı = × %1 (tavan dahilinde).</li>
<li>GV matrahı = brüt huzur hakkı − SGK ve işsizlik işçi payları.</li>
<li>Hesaplanan GV = tarife(önceki kümülatif matrah + bu ödeme) − tarife(önceki kümülatif matrah).</li>
<li>GV istisnası = asgari ücretin ödeme ayındaki vergisi; damga istisnası = brüt asgari ücret × binde 7,59. İstisna, hesaplanan vergiyi aşamaz.</li>
<li>Net = brüt − SGK ve işsizlik payları − gelir vergisi − damga vergisi.</li>
</ol>
<p>Netten brüte hesapta araç, istenen nete kuruşu kuruşuna ulaşan en küçük brütü bulur. Hesap, sitedeki <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracıyla aynı bordro motorunu kullanır.</p>

<h2>Örnek hesaplama</h2>
<p>Ocak 2026'da yıl içindeki ilk ödeme olarak 50.000 TL brüt huzur hakkı alan, şirkette hizmet akdiyle çalışmayan bir yönetim kurulu üyesi:</p>
<table>
<tbody>
<tr><td>Gelir vergisi matrahı</td><td>50.000,00 TL</td></tr>
<tr><td>Hesaplanan gelir vergisi (%15)</td><td>7.500,00 TL</td></tr>
<tr><td>Asgari ücret GV istisnası (Ocak)</td><td>4.211,33 TL</td></tr>
<tr><td>Gelir vergisi kesintisi</td><td>3.288,67 TL</td></tr>
<tr><td>Damga vergisi (379,50 − 250,70)</td><td>128,80 TL</td></tr>
<tr><td><strong>Net ödenecek</strong></td><td><strong>46.582,53 TL</strong></td></tr>
</tbody>
</table>
<p>İstisna uygulanmasaydı gelir vergisi 7.500,00 TL, damga vergisi 379,50 TL ve net 42.120,50 TL olurdu. Aynı üye şirkette hizmet akdiyle çalışıyor ve huzur hakkı prime tabi tutuluyorsa SGK işçi payı 7.000,00 TL ve işsizlik payı 500,00 TL düşülür, net 40.207,53 TL olur; işveren payları (imalat sanayiinde 5 puanlık teşvikle %16,75 ve %2) eklendiğinde şirket maliyeti 59.375,00 TL'dir. İmalat dışı sektörlerde 2026 teşviki 2 puandır; araçta "İmalat dışı — 2 puan" seçildiğinde işveren SGK payı %19,75 olur ve maliyet 60.875,00 TL'ye çıkar.</p>
<p>Netten brüte örnek: Mart ayında, öncesinde 100.000 TL kümülatif matrahı bulunan üyeye 40.000 TL net ödenmek istenirse brüt 42.186,07 TL olur; gelir vergisi 2.116,58 TL ve damga vergisi 69,49 TL kesilir.</p>

<h2>SGK primi kesilir mi?</h2>
<p>Huzur hakkının prime tabi olup olmadığı üyenin sigortalılık durumuna bağlıdır.</p>
<ul>
<li><strong>Şirket ortağı olmayan ve şirkette hizmet akdiyle çalışmayan üye:</strong> prim kesilmez (araçta varsayılan). 5510 sayılı Kanun md. 4/1-a yalnız hizmet akdiyle çalışanları, md. 4/1-b-3 ise anonim şirketlerin yönetim kurulu üyesi olan <strong>ortaklarını</strong> sigortalı sayar; ortak olmayan, hizmet akdi bulunmayan üye bu sıfatla sigortalı değildir. SGK'nın 2013/11 sayılı Sigortalılık İşlemleri Genelgesi (§1.21 ve §1.24) seçimle gelen dernek ve kooperatif yönetim ve denetim kurulu üyelerinin, aralarındaki ilişki vekâlet akdine dayandığı için sigortalı sayılmayacağını ve "huzur hakkı veya sair bir ad altında ücret almaları akdin niteliğini değiştirmeyecektir" der. Genel kurulca seçilen anonim şirket yönetim kurulu üyesi için aynı gerekçe kıyas yoluyla uygulanır; SGK'nın anonim şirketlere özgü bir yazısı yoktur.</li>
<li><strong>Ortak olan üye:</strong> 5510 md. 4/1-b-3 kapsamında kendi primini öder; md. 53/2'ye göre ortağı olduğu işyerinden 4/1-a kapsamında bildirilemez. Huzur hakkından ayrıca prim kesilmez.</li>
<li><strong>Şirkette 4/1-a kapsamında hizmet akdiyle çalışan üye:</strong> SGK'nın bu durumdaki huzur hakkına ilişkin yayımlanmış bir görüşü yoktur. Uygulamada, 5510 md. 80/1-a-2'deki "prim, ikramiye ve bu nitelikteki her çeşit istihkak" ifadesine dayanılarak prime esas kazanca katıldığı görüşü yaygındır; 2013/11 Genelgesi'nin vekâlet gerekçesi ise tersini düşündürür. Araç bu hesabı yalnız siz "Kesilir" seçeneğini işaretlerseniz yapar; bu bir kullanıcı tercihidir, işvereninizin ve SGK'nın uygulamasıyla teyit edin. Hesap yapılırsa aynı ayın ücretiyle birlikte SGK tavanını aşan kısım prime tabi tutulmaz.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Huzur hakkı her ay ödeniyorsa kümülatif matrah her ay artar ve vergi dilimi yükselebilir. Araç, sonraki ödemede kullanmanız için yeni kümülatif matrahı gösterir.</li>
<li>Aynı şirket üyeye ücret de ödüyorsa huzur hakkı o ayın ücretiyle birlikte bordrolanır; istisna o ay ücrette kullanıldıysa huzur hakkında tekrar uygulanmaz.</li>
<li>Prim kesildiğinde işveren SGK payına 5510 md. 81/1-ı'daki Hazine teşviki uygulanabilir: araçta "İmalat dışı — 2 puan" ya da "İmalat sanayii — 5 puan" seçin (2026 değerleri; teşvik şartlarını, ör. prim borcu bulunmaması, işvereniniz sağlamalıdır).</li>
<li>Birden fazla işverenden ücret alanlarda yıllık beyanname yükümlülüğü doğabilir (GVK md. 86/1-b).</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li>6102 sayılı TTK md. 394 (huzur hakkı).</li>
<li>2026 tutarları: asgari ücret istisnası için Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>), gelir vergisi tarifesi için 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 23/18 (asgari ücret istisnası), 61/2 ve 61/3-4 (huzur hakkı ücrettir), 94/1, 103: <a href="https://www.mevzuat.gov.tr/MevzuatMetin/1.4.193.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li>488 sayılı DVK ekli (1) sayılı tablo IV-1-b (huzur hakkı, binde 7,59) ve (2) sayılı tablo (asgari ücret istisnası): <a href="https://www.turmob.org.tr/arsiv/mbs/pratikBilgiler/damga_vergisi-2023.pdf" rel="noopener">TÜRMOB damga vergisi tablosu</a></li>
<li>Bolu Defterdarlığı Gelir Müdürlüğü özelgesi, 18.05.2023, E-68509125-120.03[2022/18]-10124 (yönetim ve denetim kurulu üyelerinin huzur hakkına asgari ücret istisnaları): <a href="https://www.alomaliye.com/2023/05/18/huzur-hakki-olarak-odenen-ucretlerden-yapilan-gelir-vergisi-kesintisi/" rel="noopener">özelge metni</a>; limited şirket ortakları için İstanbul VDB özelgesi, 22.05.2023, E-62030549-125-562790.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 4/1-a, 4/1-b-3, 53/2, 80, 81/1-ı ve 82: <a href="https://www.mevzuat.gov.tr/MevzuatMetin/1.5.5510.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li>SGK 2013/11 sayılı Sigortalılık İşlemleri Genelgesi (güncel metin) §1.21 ve §1.24: <a href="https://www.alomaliye.com/wp-content/uploads/2025/10/sgk-genelgesi-2013-11-guncel-2025.pdf" rel="noopener">genelge metni (PDF)</a></li>
</ul>
<p>Son kontrol: 02.12.2026.</p>
HTML,
    'issizlik-maasi-hesaplama' => <<<'HTML'
<h2>İşsizlik maaşını kimler alabilir?</h2>
<p>Halk arasında işsizlik maaşı denen ödeme, 4447 sayılı İşsizlik Sigortası Kanunu'ndaki <strong>işsizlik ödeneğidir</strong>. İş sözleşmesi kendi isteği ve kusuru dışında sona eren sigortalıya, yeni bir iş bulana kadar belirli bir süre İŞKUR tarafından ödenir. Kaynağı brüt ücretten kesilen işsizlik sigortası primidir; ödenek sosyal yardım değil, sigorta hakkıdır.</p>
<p>Kanunun 51. maddesine göre şu şartlar birlikte aranır:</p>
<ol>
<li>İş sözleşmesi işçinin isteği ve kusuru dışında sona ermiş olmalıdır. İşverenin bildirimli veya bildirimsiz feshi (ahlak ve iyiniyet kurallarına aykırılık hariç), işçinin 4857 sayılı Kanun md. 24'e göre haklı nedenle feshi, belirli süreli sözleşmenin süresinin bitmesi, işyerinin kapanması, el değiştirmesi ve özelleştirme bu kapsamdadır.</li>
<li>Fesihten önceki son 120 gün boyunca kesintisiz hizmet akdine tabi çalışılmış olmalıdır.</li>
<li>Fesihten önceki son 3 yılda en az 600 gün işsizlik sigortası primi ödenmiş olmalıdır.</li>
<li>Fesihten itibaren 30 gün içinde İŞKUR'a başvurulmalıdır (e-Devlet, İŞKUR internet sitesi, İŞKUR Mobil veya hizmet merkezi).</li>
</ol>
<p>Haklı bir neden olmadan istifa eden ya da sözleşmesi 4857 sayılı Kanun md. 25/II kapsamında ahlak ve iyiniyet kurallarına aykırılık nedeniyle feshedilen kişi ödenek alamaz. Araç bu iki durumda "hak yok" sonucunu ve gerekçesini gösterir.</p>

<h2>Prim gününe göre kaç ay ödenir?</h2>
<p>Ödenek süresi, son 3 yıldaki prim gün sayısına göre belirlenir (md. 50/1):</p>
<table>
<thead><tr><th>Son 3 yıldaki prim günü</th><th>Ödenek süresi</th></tr></thead>
<tbody>
<tr><td>600 – 899 gün</td><td>180 gün (6 ay)</td></tr>
<tr><td>900 – 1.079 gün</td><td>240 gün (8 ay)</td></tr>
<tr><td>1.080 gün</td><td>300 gün (10 ay)</td></tr>
</tbody>
</table>
<p>Eşikler kesindir: 899 gün prim 180 günlük, 900 gün prim 240 günlük hak doğurur. 599 gün primde hak oluşmaz. Son 3 yıl içinde ayda en fazla 30 gün sayıldığı için girilebilecek en yüksek değer 1.080 gündür.</p>

<h2>İşsizlik maaşı nasıl hesaplanır?</h2>
<ol>
<li>Fesihten önceki son 4 ayın prime esas brüt kazançları toplanır ve 4'e bölünerek aylık ortalama bulunur. Bu tutarlar hizmet dökümündeki (SGK aylık prim ve hizmet belgesi) prime esas kazançlardır; ikramiye ve fazla mesai o ayın prime esas kazancına girmişse hesaba katılır.</li>
<li>Aylık ortalamanın <strong>%40'ı</strong> brüt aylık ödenektir. Günlük ödenek bu tutarın 30'da biridir.</li>
<li>Brüt aylık ödenek, aylık brüt asgari ücretin <strong>%80'ini</strong> aşamaz. 2026 yılında brüt asgari ücret 33.030,00 TL olduğundan üst sınır 26.424,00 TL'dir. Araç üst sınırı her ödemenin tarihindeki asgari ücretten hesaplar.</li>
<li>Ödenekten yalnızca <strong>damga vergisi</strong> (binde 7,59) kesilir. Gelir vergisi ve SGK primi kesilmez; ücretlerdeki asgari ücret damga vergisi istisnası ödenekte uygulanmaz.</li>
</ol>
<p><code>Aylık brüt ödenek = min(Son 4 ay brüt toplamı / 4 × %40 ; Brüt asgari ücret × %80)</code><br><code>Net ödenek = Brüt ödenek − Brüt ödenek × 7,59 / 1.000</code></p>

<h2>750 gün primi olan çalışanın ödeneği (aylık kazanç 55.000 TL)</h2>
<p>Son 4 ayda her ay 55.000 TL brüt kazancı olan, işveren tarafından işten çıkarılan ve son 3 yılda 750 gün primi bulunan bir çalışan için:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Son 4 ay brüt kazanç toplamı</td><td>220.000,00 TL</td></tr>
<tr><td>Aylık ortalama brüt kazanç</td><td>55.000,00 TL</td></tr>
<tr><td>Brüt aylık ödenek (%40)</td><td>22.000,00 TL</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>166,98 TL</td></tr>
<tr><td>Net aylık ödenek</td><td>21.833,02 TL</td></tr>
<tr><td>Ödenek süresi (750 gün prim)</td><td>180 gün (6 ay)</td></tr>
<tr><td>Toplam net ödenek</td><td>130.998,12 TL</td></tr>
</tbody>
</table>
<p>Aylık ortalama kazanç asgari ücret (33.030 TL) olan kişinin ödeneği 13.212,00 TL brüt, 13.111,72 TL nettir. Ortalama kazancı 80.000 TL olan kişide %40 oranı 32.000 TL eder; bu tutar üst sınırı aştığı için ödenek 26.424,00 TL brüt, 26.223,44 TL net olarak ödenir. Bu üç tutar İŞKUR'un 2026 örnekleriyle aynıdır.</p>

<h2>Geç başvuru ve ödeme günleri</h2>
<p>Başvuru, iş sözleşmesinin sona erdiği günden itibaren 30 gün içinde yapılmalıdır. Mücbir sebep olmadan geç kalınan her gün toplam hak süresinden düşülür (md. 48). Örneğin 02.11.2026'da işten çıkarılan ve 180 günlük hakkı olan kişi 12.12.2026'da başvurursa son başvuru günü olan 02.12.2026'dan sonra 10 gün gecikmiş olur ve 170 gün ödenek alır. Aynı örnekte aylık brüt ödenek 22.000 TL ise son ödeme 20 günlük, yani 14.666,67 TL brüt olur.</p>
<p>İşsizlik ödeneği her ayın 5'inde aylık olarak hak sahibinin kendisine ödenir. İŞKUR başvuruları izleyen ayın sonuna kadar sonuçlandırır; araç ilk ödemeyi başvuruyu izleyen ayın 5'inde varsayar. Gerçek takvim bir ay kayabilir. Kesin ödeme günü ve tutarı İŞKUR'un hak sahipliği bildiriminde yer alır.</p>

<h2>Ödenek hangi durumlarda kesilir?</h2>
<ul>
<li>Brüt kazanç olarak işverenin bordroda gösterdiği prime esas kazancı girin. Kazancı bilmiyorsanız son 4 ayın tutarları e-Devlet'teki SGK hizmet dökümünde yer alır.</li>
<li>Ödenek alırken yeni bir işe girmek, kendi adına çalışmaya başlamak, yaşlılık aylığı bağlanması veya İŞKUR'un önerdiği uygun işi haklı neden olmadan reddetmek gibi durumlarda ödeme kesilir.</li>
<li>Ödenek alınan süre boyunca genel sağlık sigortası primleri İşsizlik Sigortası Fonu'ndan ödenir; ödenek alınan süre emeklilik için prim günü sayılmaz.</li>
<li>Asgari ücret yıl içinde değişirse üst sınır da değişir. Araç, ödeme tarihinde yürürlükte olan asgari ücreti kullanır; henüz açıklanmamış bir artışı hesaba katamaz.</li>
<li>Kıdem ve ihbar tazminatı işsizlik ödeneğine engel değildir. İkisinin tutarı <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı</a> ve <a href="/araclar/ihbar-tazminati-hesaplama">ihbar tazminatı</a> sayfalarında hesaplanır.</li>
<li>Sonuç bilgi amaçlıdır; hak sahipliği ve tutar İŞKUR'un SGK kayıtları üzerinden yaptığı incelemeyle kesinleşir.</li>
</ul>

<p>İş sözleşmesi sürerken çalışma süresi azaltıldıysa ilgili hesap ayrı: <a href="/araclar/kisa-calisma-odenegi-hesaplama">kısa çalışma ödeneği hesaplama</a>.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 48 (başvuru ve gecikme), md. 50 (ödenek süresi, tutarı, üst sınır, damga vergisi dışında kesinti yapılmaması, ödeme günü) ve md. 51 (hak kazanma şartları); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 17, 24 ve 25. Üst sınırın bağlı olduğu 2026 brüt asgari ücreti: Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>). Tutar örnekleri ve 2026 üst sınırı: İŞKUR, <a href="https://www.iskur.gov.tr/is-arayan/issizlik-sigortasi/issizlik-odenegi/">İşsizlik Ödeneği</a> sayfası. Oran, üst sınır oranı, süre tablosu ve başvuru süresi mevzuat değiştiğinde güncellenir. Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'isten-cikis-hesaplama' => <<<'HTML'
<h2>İşten çıkışta hangi ödemeler yapılır?</h2>
<p>İş sözleşmesi sona erdiğinde işçiye çıkış nedenine göre dört kalem ödenebilir: <strong>kıdem tazminatı</strong> (1475 sayılı Kanun md. 14), <strong>ihbar tazminatı</strong> (4857 md. 17), <strong>kullanılmamış yıllık izin ücreti</strong> (4857 md. 59) ve çıkış ayında çalışılan günlerin <strong>kıst ücreti</strong>. Araç dördünü birlikte hesaplar. Kıdem tazminatından yalnız damga vergisi kesilir; diğer üç kalem ücret sayılır ve çıkış ayının bordrosunda vergilendirilir.</p>
<table>
<thead><tr><th>Çıkış nedeni</th><th>Kıdem</th><th>İhbar</th><th>İzin ücreti ve son maaş</th></tr></thead>
<tbody>
<tr><td>İşveren bildirim süresi vermeden feshetti</td><td>Var (1 yıl şartıyla)</td><td>Var</td><td>Var</td></tr>
<tr><td>İşveren bildirim süresini kullandırdı; emeklilik, askerlik, evlilik, işçinin haklı feshi, ölüm</td><td>Var (1 yıl şartıyla)</td><td>Yok</td><td>Var</td></tr>
<tr><td>İstifa ya da işverenin 25/II (ahlak ve iyi niyet) feshi</td><td>Yok</td><td>Yok</td><td>Var</td></tr>
</tbody>
</table>

<h2>Tazminat hesaplama adım adım: kıdem, ihbar, izin ve son maaş</h2>
<ol>
<li>Hizmet süresi giriş ve çıkış günü dahil yıl, ay, gün olarak bulunur.</li>
<li>Kıdem tazminatı min(giydirilmiş ücret, çıkış tarihindeki tavan) × (yıl + ay/12 + gün/365) olarak hesaplanır; brüt tutardan binde 7,59 damga vergisi düşülür.</li>
<li>İhbar tazminatında giydirilmiş ücretin 30'da biri bildirim süresinin gün sayısıyla çarpılır: giydirilmiş ücret / 30 × bildirim süresi (hizmet 6 aydan az 2 hafta, 1,5 yıla kadar 4, 3 yıla kadar 6, daha fazlası 8 hafta) × 7.</li>
<li>Kullanılmamış izin ücreti giydirilmiş değil çıplak ücretle bulunur: çıplak brüt ücret / 30 × kullanılmamış izin günü.</li>
<li>Çıkış ayının ücreti aynı günlük ücretle bulunur: çıplak brüt ücret / 30 × çalışılan gün (ay 30 gün kabul edilir).</li>
<li>Son maaş, izin ücreti ve ihbar çıkış ayının tek bordrosunda toplanır. SGK primi yalnız son maaş ve izin ücretinden kesilir; prime esas kazanç üst sınırı <strong>günlük üst sınır × çalışılan gün</strong> olarak uygulanır (5510 md. 82; 2026'da 9.909 TL × gün). Gelir vergisi kümülatif matrahla ücret tarifesinden bulunur; çıkış ayının asgari ücret gelir ve damga vergisi istisnası bir kez düşülür.</li>
</ol>

<h2>Hangi kalemden hangi kesinti yapılır?</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Kesinti</th></tr></thead>
<tbody>
<tr><td>Kıdem</td><td>min(ücret + ekler, tavan) × (yıl + ay/12 + gün/365)</td><td>Damga vergisi</td></tr>
<tr><td>İhbar</td><td>(ücret + ekler) / 30 × hafta × 7</td><td>GV + damga (SGK yok)</td></tr>
<tr><td>İzin ücreti</td><td>ücret / 30 × gün</td><td>SGK + işsizlik + GV + damga</td></tr>
<tr><td>Son maaş</td><td>ücret / 30 × çalışılan gün</td><td>SGK + işsizlik + GV + damga</td></tr>
<tr><td>SGK matrahı</td><td colspan="2">min(son maaş + izin, günlük üst sınır × çalışılan gün)</td></tr>
</tbody>
</table>

<h2>Üç çıkış örneği: bildirimsiz fesih, istifa, yüksek ücret</h2>
<p>Birinci örnekte işveren sözleşmeyi bildirimsiz feshediyor. Giriş 15.03.2018, çıkış 20.09.2026, brüt 45.000 TL, düzenli ek 3.000 TL, Eylül'de 20 gün çalışma, 12 gün kullanılmamış izin, önceki kümülatif matrah 306.000 TL. Hizmet 8 yıl 6 ay 6 gün; kıdem 408.789,04 TL (net 405.686,33 TL). Son maaş 30.000 TL, izin 18.000 TL, ihbar 89.600 TL. SGK matrahı 48.000 TL (sınır 9.909 × 20 = 198.180 TL); SGK ve işsizlik 7.200 TL. Gelir vergisi 28.628,00 − 5.615,10 istisna = 23.012,90 TL; damga 1.044,38 − 250,70 = 793,68 TL. Ücret kalemlerinin neti 106.593,42 TL; <strong>toplam net 512.279,75 TL</strong>.</p>
<p>İkinci örnek, asgari ücretle çalışan işçinin istifası: çıkış 15.04.2026, 15 gün, 10 gün izin. Kıdem ve ihbar yoktur. Son maaş 16.515 TL, izin 11.010 TL; gelir ve damga vergisi istisnayla sıfırlanır, <strong>net 23.396,25 TL</strong>.</p>
<p>Üçüncü örnekte ücret yüksek, çıkış ayın başında: giriş 01.07.2023, çıkış 10.07.2026, brüt 250.000 TL, 20 gün izin. Kıdem tavanla 223.209,61 TL; SGK'ya tabi ücret ve izin ücreti toplamı 250.000 TL'dir, ama SGK matrahı 99.090 TL ile sınırlanır (9.909 × 10 gün). Aylık tavan (297.270 TL) kullanılsaydı kesinti (250.000 − 99.090) × %15 = 22.636,50 TL fazla çıkardı. <strong>Toplam net 695.036,46 TL</strong>.</p>

<h2>İşten çıkış tazminatında sık yapılan beş hata</h2>
<table>
<thead><tr><th>Yanlış uygulama</th><th>Doğrusu</th></tr></thead>
<tbody>
<tr><td>İhbar tazminatından SGK primi kesmek</td><td>İhbar tazminatı prime esas kazanca girmez (5510 md. 80); yalnız gelir ve damga vergisi kesilir.</td></tr>
<tr><td>İzin ücretini giydirilmiş ücretle hesaplamak</td><td>Kullanılmamış izin ücreti çıplak ücretle hesaplanır.</td></tr>
<tr><td>Kısmi ayda aylık SGK tavanını kullanmak</td><td>Üst sınır günlüktür; ayın bir kısmında çalışılmışsa sınır gün sayısıyla orantılı düşer.</td></tr>
<tr><td>Asgari ücret istisnasını her kaleme ayrı uygulamak</td><td>İstisna aynı ayda ödenen tüm ücretlerin toplamına bir kez uygulanır (319 Seri No.lu GVK Genel Tebliği md. 4/5).</td></tr>
<tr><td>Kümülatif matrahı unutmak</td><td>Yıl içinde yüksek dilime geçildiyse vergi artar; boş bırakırsanız önceki ayların aynı ücretle geçtiği varsayılır.</td></tr>
</tbody>
</table>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1475&amp;MevzuatTur=1&amp;MevzuatTertip=5">1475 sayılı İş Kanunu</a> md. 14 (kıdem tazminatı; 4857 geçici md. 6 ile yürürlükte).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 17 (bildirim süreleri), md. 59 (kullanılmamış izin ücreti).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80 (prime esas kazanç), md. 82 (alt ve üst sınır; 7566 s.K. ile üst sınır 9 kat).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 23/18 (asgari ücret istisnası), md. 25/7 (kıdem tazminatı istisnası), md. 61 ve 103; 319 Seri No.lu GVK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2022/01/20220127.htm">RG 27.01.2022</a>).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (1) sayılı tablo IV/1-b.</li>
</ul>
<p>Sonuç bilgi amaçlıdır; kesin tutarı işveren bordroda belirler. Fazla mesai, hafta tatili ve bayram alacakları, iş arama izni ücreti, kötü niyet ve işe iade tazminatı, engelli indirimi, teşvikler ve emekli çalışanların SGDP kesintisi hesaba girmez. Bildirim süresine uymadan istifa eden işçinin işverene ihbar borcu doğabilir; araç bunu hesaplamaz. Son kontrol: 01.12.2026.</p>
<p>İlgili araçlar: <a href="/araclar/kidem-tazminati-hesaplama">Kıdem Tazminatı Hesaplama</a>, <a href="/araclar/ihbar-tazminati-hesaplama">İhbar Tazminatı Hesaplama</a>, <a href="/araclar/yillik-izin-hesaplama">Yıllık İzin Hesaplama</a>, <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a>, <a href="/araclar/sgk-isten-cikis-kodlari">SGK İşten Çıkış Kodları</a>, <a href="/araclar/issizlik-maasi-hesaplama">İşsizlik Maaşı Hesaplama</a> (işveren feshinde ödenek hakkı), <a href="/araclar/asgari-ucret-hesaplama">Asgari Ücret Hesaplama</a>.</p>
HTML,
    'isveren-maliyeti-hesaplama' => <<<'HTML'
<h2>İşveren maliyeti nasıl hesaplanır?</h2>
<p>Bir çalışanın işverene aylık maliyeti, bordrodaki brüt ücretten fazladır. Brüt ücretin üzerine işveren, prime esas kazanç üzerinden SGK işveren payını ve işsizlik sigortası işveren payını öder. Çalışanın SGK ve işsizlik işçi payları, gelir vergisi ve damga vergisi ise brütten kesilir; işverene ek yük değildir, yalnız net ücreti belirler. Toplam işveren maliyeti şöyle bulunur:</p>
<p><code>Toplam işveren maliyeti = Brüt ücret + İşveren SGK payı (teşvik sonrası) + İşsizlik sigortası işveren payı</code></p>
<ol>
<li><strong>SGK matrahı:</strong> brüt ücret; SGK prime esas kazanç üst sınırını (2026'da 297.270,00 TL) aşan kısım prime tabi değildir.</li>
<li><strong>İşveren SGK payı:</strong> SGK matrahının %21,75'i (malullük, yaşlılık ve ölüm %12, genel sağlık %7,5, kısa vadeli sigorta kolları %2,25).</li>
<li><strong>Hazine teşviki:</strong> şartları taşıyan özel sektör işverenlerinde işveren payından imalat sektöründe 5 puan, diğer sektörlerde 2 puan düşülür. İmalat sektöründeki 5 puan 5510 sayılı Kanun geçici md. 108 uyarınca 31.12.2026'ya kadar uygulanır; Cumhurbaşkanı 31.12.2027'ye kadar uzatabilir. Uzatma kararı yayımlanmazsa 01.01.2027'den itibaren imalatta da 2 puan düşülür.</li>
<li><strong>İşsizlik sigortası işveren payı:</strong> SGK matrahının %2'si.</li>
</ol>
<p>Net ücretten başlarsanız araç o nete ulaşan en küçük brüt ücreti kuruş hassasiyetinde arar, sonra işveren maliyetini hesaplar. Teşvik puanı net ücreti değiştirmez, yalnızca işveren maliyetini etkiler.</p>

<h2>Ay seçimi ve kümülatif matrah</h2>
<p>Gelir vergisi yıl başından itibaren biriken matraha göre artan oranlı tarifeyle hesaplanır. Aynı brüt ücrette yılın ilerleyen aylarında vergi dilimi yükseldikçe net ücret azalır; işveren maliyeti ise değişmez. Araç varsayılan olarak Ocak ayını hesaplar. Başka bir ay seçtiğinizde Ocak'tan o aya kadar her ay aynı ücretin ödendiği kabul edilir. Ücret değiştiyse ya da çalışan yıl ortasında başladıysa bordrodaki kümülatif matrahı gelişmiş alana yazın. Asgari ücret gelir vergisi istisnası seçilen takvim ayına göre uygulanır.</p>

<h2>Örnek hesaplama: 2026 asgari ücret</h2>
<p>Brüt asgari ücret 33.030,00 TL, Ocak ayı, imalat dışı işyeri (2 puan):</p>
<ul>
<li>SGK işçi payı 4.624,20 TL, işsizlik işçi payı 330,30 TL. Gelir vergisi ve damga vergisi asgari ücret istisnası nedeniyle sıfırdır; net ücret 28.075,50 TL.</li>
<li>İşveren SGK payı teşvik öncesi 7.184,03 TL; 2 puanlık Hazine teşviki 660,60 TL; teşvik sonrası 6.523,43 TL.</li>
<li>İşsizlik sigortası işveren payı 660,60 TL.</li>
<li><strong>Toplam işveren maliyeti: 33.030,00 + 6.523,43 + 660,60 = 40.214,03 TL.</strong></li>
</ul>
<p>Aynı ücret imalat sektöründe (5 puan, teşvik 1.651,50 TL) 39.223,13 TL, teşviksiz 40.874,63 TL maliyet çıkarır.</p>

<h2>Örnek hesaplama: 50.000 TL brüt ücret</h2>
<table>
<thead><tr><th>Kalem</th><th>İmalat dışı (2 puan)</th><th>İmalat (5 puan)</th><th>Teşviksiz</th></tr></thead>
<tbody>
<tr><td>SGK işçi payı (%14)</td><td>7.000,00</td><td>7.000,00</td><td>7.000,00</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>500,00</td><td>500,00</td><td>500,00</td></tr>
<tr><td>Gelir vergisi (6.375,00 − 4.211,33 istisna)</td><td>2.163,67</td><td>2.163,67</td><td>2.163,67</td></tr>
<tr><td>Damga vergisi (379,50 − 250,70 istisna)</td><td>128,80</td><td>128,80</td><td>128,80</td></tr>
<tr><td>Net ücret</td><td>40.207,53</td><td>40.207,53</td><td>40.207,53</td></tr>
<tr><td>İşveren SGK payı (teşvik öncesi 10.875,00)</td><td>9.875,00</td><td>8.375,00</td><td>10.875,00</td></tr>
<tr><td>İşsizlik işveren payı (%2)</td><td>1.000,00</td><td>1.000,00</td><td>1.000,00</td></tr>
<tr><td><strong>Toplam işveren maliyeti</strong></td><td><strong>60.875,00</strong></td><td><strong>59.375,00</strong></td><td><strong>61.875,00</strong></td></tr>
</tbody>
</table>
<p>Ocak ayında gelir vergisi matrahı 42.500,00 TL'dir (50.000 − 7.000 − 500). Aynı ücretle Eylül ayında önceki aylar kümülatif matrahı 340.000,00 TL olur; bu ayın matrahı %20 dilimine düştüğü için hesaplanan vergi 8.500,00 TL, istisna 5.615,10 TL, gelir vergisi 2.884,90 TL ve net ücret 39.486,30 TL'ye iner. İşveren maliyeti 60.875,00 TL'de kalır. Net 40.000,00 TL hedeflendiğinde Ocak için gereken brüt 49.709,72 TL, imalat dışı işyerinde toplam maliyet 60.521,58 TL'dir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Hazine teşvikinden yararlanmak için işyerinin muaccel prim, idari para cezası ve gecikme zammı borcunun bulunmaması, bildirgelerin süresinde verilmesi ve primlerin süresinde ödenmesi gibi şartlar aranır. Kamu işyerleri bu indirimden yararlanamaz.</li>
<li>Asgari ücret desteği (5510 geçici md. 112) bu hesapta yok sayılmıştır. Destek ve diğer teşvikler için SGK teşvik hesaplama aracını kullanabilirsiniz.</li>
<li>6111 sayılı teşvik, engelli istihdamı veya Ar-Ge teşviki gibi işveren payının tamamını ya da yarısını karşılayan destekler ayrı şartlara bağlıdır ve hesaba katılmaz.</li>
<li>Brüt ücret SGK tavanını aşarsa tavan üzerindeki kısım için işçi ve işveren primi hesaplanmaz; gelir vergisi ve damga vergisi brütün tamamından alınır. Araç bu durumda uyarı gösterir.</li>
<li>Brüt ücret asgari ücretin altındaysa hesap kısmi ay (eksik gün ya da kısmi süreli çalışma) varsayımıyla yapılır. Eksik günlü bir ayın primini gün sayısına göre görmek için SGK primi hesaplama aracını kullanın.</li>
<li>Yemek, yol, prim ve ikramiye gibi ek ödemeler brüt ücrete eklenmelidir; istisna kapsamındaki tutarlar ayrıca değerlendirilir.</li>
</ul>

<p>5 puan dışındaki işveren teşviklerinin aylık tutarı için <a href="/araclar/sgk-tesvik-hesaplama">SGK teşvik hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 81 (prim oranları ve 81/1-ı Hazine indirimi) ve md. 82 (prime esas kazanç alt ve üst sınırları).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49 (işsizlik sigortası primi: işçi %1, işveren %2, devlet %1).</li>
<li>7566 sayılı Kanun: 1 Ocak 2026'dan itibaren malullük, yaşlılık ve ölüm sigortası işveren payında 1 puan artış, prime esas kazanç üst sınırının asgari ücretin 9 katı olması ve imalat dışı sektörlerde Hazine indiriminin 2 puan olarak uygulanması (SGK 2026/1 sayılı Genelge).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18 ve md. 103; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> ekli (1) ve (2) sayılı tablolar.</li>
</ul>
<p>2026 tutarlarının dayanağı: asgari ücret için Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>), gelir vergisi tarifesi için 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>).</p>
<p>Oranlar 2026 yılı için 22.11.2026 tarihinde kontrol edilmiştir. Sonuçlar bilgilendirme amaçlıdır; bordro ve teşvik uygulamasında işyerinizin SGK kayıtlarını esas alın.</p>
HTML,
    'kisa-calisma-odenegi-hesaplama' => <<<'HTML'
<h2>Kısa çalışma ödeneği nedir?</h2>
<p>Genel ekonomik, sektörel ya da bölgesel kriz veya zorlayıcı sebeplerle işyerinde haftalık çalışma süresi geçici olarak önemli ölçüde azaltılabilir ya da faaliyet tamamen veya kısmen durdurulabilir. İşçinin çalışamadığı süre için İşsizlik Sigortası Fonu'ndan ödenen gelir desteği <strong>kısa çalışma ödeneğidir</strong> (4447 sayılı Kanun ek md. 2). Kısa çalışma talebini işveren İŞKUR'a yapar. Uygunluk tespitinden sonra ödenek her ayın 5'inde doğrudan işçiye ödenir.</p>

<h2>Şartlar</h2>
<ul>
<li><strong>İşyeri şartı:</strong> Yönetmeliğe göre haftalık çalışma süresi en az üçte bir oranında azaltılmalı ya da faaliyet en az 4 hafta süreyle tamamen veya kısmen durdurulmalıdır. Uygunluk İŞKUR tarafından tespit edilir.</li>
<li><strong>Hizmet şartı:</strong> işçi kısa çalışmanın başladığı tarihten önceki son <strong>120 gün</strong> hizmet akdine tabi çalışmış olmalıdır.</li>
<li><strong>Prim şartı:</strong> son 3 yılda en az <strong>450 gün</strong> işsizlik sigortası primi ödenmiş olmalıdır.</li>
<li><strong>Süre:</strong> kısa çalışma en çok 3 ay sürer. Cumhurbaşkanı bu süreyi 6 aya kadar uzatabilir.</li>
</ul>

<h2>Nasıl hesaplanır?</h2>
<ol>
<li>Son 12 ayın prime esas kazançları toplanır ve prim gün sayısına bölünerek <strong>günlük ortalama brüt kazanç</strong> bulunur.</li>
<li>Günlük ödenek bu tutarın <strong>%60'ıdır</strong>.</li>
<li>Aylık ödenek, brüt asgari ücretin <strong>%150'sini</strong> geçemez. 2026'da üst sınır 33.030 × 1,5 = 49.545,00 TL, günlük karşılığı 1.651,50 TL'dir.</li>
<li>Ödenek yalnızca çalışılmayan süre için verilir. Faaliyet tamamen durmuşsa ayın 30 günü, süre kısaltılmışsa çalışılmayan kısım kadar ödenir. Araç bunu normal haftalık süreden azalan saatlerin oranıyla hesaplar.</li>
<li>Ödenekten yalnızca <strong>damga vergisi</strong> (binde 7,59) kesilir. Gelir vergisi ve SGK primi kesilmez.</li>
</ol>
<p><code>Aylık brüt ödenek = min(günlük ortalama × %60 ; asgari ücret × %150 / 30) × 30 × (azalan saat / normal saat)</code></p>

<h2>Örnek hesaplama</h2>
<p>Son 12 ayda 360 gün çalışmış ve toplam 480.000 TL prime esas kazancı olan bir işçinin işyerinde faaliyet 3 ay boyunca tamamen durmuştur.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Günlük ortalama brüt kazanç (480.000 / 360)</td><td>1.333,33 TL</td></tr>
<tr><td>Günlük ödenek (%60)</td><td>800,00 TL</td></tr>
<tr><td>Aylık brüt ödenek (800 × 30)</td><td>24.000,00 TL</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>182,16 TL</td></tr>
<tr><td>Aylık net ödenek</td><td>23.817,84 TL</td></tr>
<tr><td><strong>3 aylık toplam net</strong></td><td><strong>71.453,52 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı işçinin haftalık çalışması 45 saatten 30 saate indirilseydi azalma üçte bir olur. Aylık 10 günlük ödenek, yani 8.000,00 TL brüt, 7.939,28 TL net ödenirdi. Son 12 ayda günlük ortalama kazancı 3.333,33 TL olan bir işçide %60 oranı 2.000 TL eder. Bu tutar 1.651,50 TL'lik günlük üst sınırı aştığı için faaliyetin durduğu ayda ödenek 49.545,00 TL brüt, 49.168,95 TL net olur.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>İşveren, kısa çalışma süresince çalışılan saatlerin ücretini ödemeye devam eder. Ödenek yalnızca çalışılmayan saatleri karşılar.</li>
<li>Kısa çalışma ödeneği alınan süre, kısa çalışmanın başladığı tarihten itibaren 3 yıl içinde iş sözleşmesi sona ererse işsizlik ödeneği hak süresinden düşülür.</li>
<li>Ödenek alınan günlerde işçi bu süre için işverenden ücret almaz. Bu günler SGK'ya eksik gün olarak bildirilir.</li>
<li>Gerçek ödeme, işverenin SGK'ya bildirdiği eksik gün ve kazanç bilgisine göre İŞKUR tarafından yapılır. Araçtaki saat oranı yöntemi tahminidir.</li>
<li>Araç 3 ayı aşan süreler için uyarı verir.</li>
</ul>

<p>İş sözleşmesi sona ererse alınabilecek ödenek için <a href="/araclar/issizlik-maasi-hesaplama">işsizlik maaşı hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> ek md. 2 (hak kazanma cümleleri 7495 sayılı Kanun md. 1 ile değişik, 25.1.2024); Kısa Çalışma ve Kısa Çalışma Ödeneği Yönetmeliği; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>. Kaynak: mevzuat.gov.tr güncel 4447 sayılı Kanun metni. %60 oranı, %150 üst sınır oranı, 450 ve 120 gün şartları ile 3 ve 6 aylık süreler mevzuat değiştiğinde güncellenir. Asgari ücret ve damga oranı diğer bordro araçlarıyla aynı 2026 değerleridir; asgari ücret Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>) ile belirlenmiştir. Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'kredi-karti-azami-faiz-oranlari' => <<<'HTML'
<p>{{kredikarti:baslangic}} tarihinden itibaren TCMB azami kredi kartı faiz oranları aylık: dönem borcu {{kredikarti:sinir-1}} TL altındaki kartlarda akdi %{{kredikarti:akdi-1}}, gecikme %{{kredikarti:gecikme-1}}; {{kredikarti:sinir-2}} TL üzerinde akdi %{{kredikarti:akdi-3}}, gecikme %{{kredikarti:gecikme-3}}. Üç dilimin tamamı, önceki dönemler ve hesap örneği aşağıdadır.</p>
<h2>Güncel azami faiz oranları</h2>
<p>Bankalar kredi kartı borçlarında TCMB'nin ilan ettiği azami oranların üzerinde faiz uygulayamaz. Oran ekstredeki dönem borcuna göre üç dilimde belirlenir: {{kredikarti:sinir-1}} TL altı, {{kredikarti:sinir-1}}–{{kredikarti:sinir-2}} TL arası ve {{kredikarti:sinir-2}} TL üzeri. Kurumsal kartlarda borç tutarına bakılmaksızın en üst dilim uygulanır.</p>
{{tablo:kredikarti}}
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
<li>TCMB Kredi Kartı İşlemlerinde Uygulanacak Azami Faiz Oranlarına İlişkin Tebliğ (Sayı: 2020/16)</li>
</ul>
<p>Oranlar TCMB tablosuyla karşılaştırılmıştır (Ocak–Aralık 2026 ilanları). Son kontrol: 02.12.2026</p>
HTML,
    'kredi-karti-gecikme-faizi-hesaplama' => <<<'HTML'
<h2>Kredi kartında faiz ne zaman işler?</h2>
<p>Ekstredeki dönem borcunun tamamı son ödeme tarihine kadar ödenirse faiz işlemez. Borcun bir kısmı ödenmezse iki tür faiz söz konusudur:</p>
<ul>
<li><strong>Akdi faiz:</strong> Ödenmeyen borcun tamamına, hesap kesim tarihinden son ödeme tarihine kadar; son ödeme tarihinden sonra ise asgari ödeme tutarını aşan ödenmeyen kısma işler.</li>
<li><strong>Gecikme faizi:</strong> Asgari ödeme tutarının ödenmeyen kısmına, son ödeme tarihinden sonraki hesap kesim tarihine kadar işler. Asgari tutar ödendiyse gecikme faizi çıkmaz.</li>
</ul>
<p>Faiz basit faizdir; 5464 sayılı Kanun md. 26 uyarınca kart borçlarında bileşik faiz uygulanamaz. Faiz tutarları üzerinden tüketici kredilerindeki gibi KKDF ve BSMV alınır.</p>

<h2>Formül</h2>
<ol>
<li><code>Asgari ödeme = Dönem borcu × asgari ödeme oranı</code></li>
<li><code>Ödenmeyen = Dönem borcu − Ödeme</code>, <code>Ödenmeyen asgari = Asgari ödeme − Ödeme</code> (negatifse 0)</li>
<li><code>Akdi faiz (1) = Ödenmeyen × akdi oran × gün₁ ÷ 30</code> (hesap kesim → son ödeme)</li>
<li><code>Akdi faiz (2) = (Ödenmeyen − Ödenmeyen asgari) × akdi oran × gün₂ ÷ 30</code> (son ödeme → sonraki hesap kesim)</li>
<li><code>Gecikme faizi = Ödenmeyen asgari × gecikme oranı × gün₂ ÷ 30</code></li>
<li><code>KKDF = Faiz × %15</code>, <code>BSMV = Faiz × %15</code></li>
</ol>

<h2>TCMB azami oranları ve asgari ödeme</h2>
<p>Bankaların uygulayabileceği en yüksek aylık akdi ve gecikme faiz oranlarını TCMB her ay ilan eder (genellikle ayın son haftasında, izleyen ayın ilk gününden geçerli); araç tablosu buna göre güncellenir. Aşağıdaki tablo bugün yürürlükteki oranları ({{kredikarti:baslangic}} tarihinden itibaren) ve bir önceki dönemi gösterir. Oran, ekstredeki dönem borcunun tutarına göre üç dilimde belirlenir: {{kredikarti:sinir-1}} TL altı, {{kredikarti:sinir-1}}–{{kredikarti:sinir-2}} TL ve {{kredikarti:sinir-2}} TL üzeri. Kurumsal kartlarda borç tutarına bakılmaksızın en üst dilim uygulanır.</p>
{{tablo:kredikarti}}
<p>Asgari ödeme oranı kartın toplam limitine göre BDDK kararıyla belirlenir. 19.11.2026 tarihli ve 11605 sayılı Kurul Kararına göre limiti 100.000 TL ve altındaki kartlarda dönem borcunun %20'si, 100.000 TL'nin üzerinde olup 200.000 TL'yi aşmayan kartlarda %30'u, 200.000 TL'nin üzerindeki kartlarda %40'ı asgari ödeme tutarıdır. Kararda yürürlük tarihi olmadığından bankalar geçişi farklı tarihlerde yapabilir. Bu karardan önce 01.10.2026 tarihli ve 11581 sayılı Kararla 100.000 TL'ye kadar %20, üzerinde %40 uygulanıyordu. Araç hesap kesim tarihindeki oranı seçer; ekstrenizde farklıysa elle yazın.</p>

<h2>Örnek hesaplama</h2>
<p>Kasım 2026 ekstresi örneği (01.01–30.11.2026 oranlarıyla hazırlanmış sabit örnektir): hesap kesim tarihi 25.11.2026, dönem borcu <strong>45.000,00 TL</strong>, kart limiti 120.000 TL, son ödeme tarihine kadar ödenen 10.000,00 TL; kesim ile son ödeme arası 10 gün, son ödeme ile sonraki kesim arası 20 gün.</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Asgari ödeme (%30)</td><td>45.000,00 × %30</td><td>13.500,00 TL</td></tr>
<tr><td>Ödenmeyen borç</td><td>45.000,00 − 10.000,00</td><td>35.000,00 TL</td></tr>
<tr><td>Ödenmeyen asgari</td><td>13.500,00 − 10.000,00</td><td>3.500,00 TL</td></tr>
<tr><td>Akdi faiz (1), %3,75</td><td>35.000,00 × %3,75 × 10 ÷ 30</td><td>437,50 TL</td></tr>
<tr><td>Akdi faiz (2), %3,75</td><td>31.500,00 × %3,75 × 20 ÷ 30</td><td>787,50 TL</td></tr>
<tr><td>Gecikme faizi, %4,05</td><td>3.500,00 × %4,05 × 20 ÷ 30</td><td>94,50 TL</td></tr>
<tr><td>KKDF + BSMV</td><td>1.319,50 × (%15 + %15)</td><td>197,93 + 197,93 TL</td></tr>
<tr><td>Toplam maliyet</td><td>1.319,50 + 395,86</td><td>1.715,36 TL</td></tr>
</tbody>
</table>
<p>Sonraki ekstreye 35.000,00 + 1.715,36 = <strong>36.715,36 TL</strong> devreder. Dönem borcu 45.000 TL olduğu için ikinci dilim oranları kullanılmıştır. Aynı ekstrenin hesap kesim tarihi 05.12.2026 olsaydı yeni oranlarla (%3,58 / %3,88) toplam faiz 1.260,00 TL olurdu.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>TCMB oranları azami sınırdır; bankanız daha düşük uyguluyorsa "Bankamın oranları" seçeneğini kullanın.</li>
<li>Bankalar günleri takvimden sayar; gün sayılarını ekstrenizdeki tarihlere göre girin.</li>
<li>Nakit avans, taksitli nakit avans ve kredili mevduat hesabı için TCMB tablosunda ayrı bir sütun vardır; bugün yürürlükteki dönemde (başlangıç {{kredikarti:baslangic}}) bu oran en yüksek dilimle aynıdır: akdi %{{kredikarti:akdi-3}}, gecikme %{{kredikarti:gecikme-3}}. Bu araç alışveriş borcunu hesaplar. Yabancı para kartlarda oranlar farklıdır.</li>
<li>Devreden faiz ve vergiler yeni dönem borcuna girer; araç tek ekstre dönemini hesaplar.</li>
<li>KKDF ve BSMV oranları <a href="/araclar/kredi-hesaplama">kredi hesaplama</a> aracıyla aynı ortak parametreden okunur.</li>
<li>Önceki aylarda geçerli azami oranlar için <a href="/oranlar/kredi-karti-azami-faiz-oranlari">kredi kartı azami faiz oranları</a> sayfasına bakabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5464&amp;MevzuatTur=1&amp;MevzuatTertip=5">5464 sayılı Banka Kartları ve Kredi Kartları Kanunu</a> md. 26 (faiz, bileşik faiz yasağı, azami oranların TCMB'ce belirlenmesi); TCMB'nin Kredi Kartı İşlemlerinde Uygulanacak Azami Faiz Oranlarına İlişkin Tebliği (Sayı: 2020/16, 2025/28 sayılı Tebliğle değişik) ve aylık ilan edilen oranlar; Banka Kartları ve Kredi Kartları Hakkında Yönetmelik md. 22/7 ve BDDK'nın 11581 ve 11605 sayılı kararları (asgari ödeme); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 28 (BSMV) ve KKDF kararları. Oranlar son kontrol tarihi 01.12.2026 itibarıyla yazılmıştır; TCMB oranları her ay yeniden ilan edildiğinden tablo aylık güncellenir.</p>
HTML,
    'limited-sirket-nasil-kurulur' => <<<'HTML'
<p>Limited şirket, bir veya daha fazla ortakla ve en az 50.000 TL esas sermayeyle kurulur. Şirket sözleşmesi MERSİS'te hazırlanır ve kurucular sözleşmeyi ticaret sicili müdürlüğünde yetkili personel huzurunda imzalar. Şirket, ticaret siciline tescil edildiği anda tüzel kişilik kazanır. Sermayenin kuruluşta bankaya yatırılması gerekmez; tescilden itibaren 24 ay içinde ödenir. Sicil müdürlüğü tescili vergi dairesine bildirdiği için ayrıca işe başlama bildirimi yapılmaz.</p>
<h2>Kısa cevap: limited şirket kurmak için ne gerekir?</h2>
<ul>
<li><strong>Ortak:</strong> en az 1, en fazla 50 gerçek veya tüzel kişi (TTK md. 573–574).</li>
<li><strong>Sermaye:</strong> en az 50.000 TL; paylar en az 25 TL ve 25 TL'nin katları. Kuruluşta ödeme şartı yok, 24 ay içinde ödenir.</li>
<li><strong>Unvan, işletme konusu ve merkez adresi:</strong> sözleşmede yer alması zorunlu.</li>
<li><strong>Müdür:</strong> şirketi yönetecek ve temsil edecek kişi; en az bir ortağın yönetim ve temsil yetkisi olmalı.</li>
<li><strong>Başvuru:</strong> MERSİS'te kuruluş başvurusu, ardından sicil müdürlüğünde imza ve tescil (imzadan itibaren 30 gün içinde).</li>
<li><strong>Kuruluş sonrası:</strong> e-Defter, e-Arşiv fatura, 15 gün içinde e-Tebligat, ortakların Bağ-Kur kaydı ve beyanname takvimi. Bu yükümlülükler için çoğu şirket bir mali müşavirle çalışır.</li>
</ul>
<h2>Limited şirketin temel kuralları</h2>
<h3>En az sermaye: 50.000 TL</h3>
<p>Türk Ticaret Kanunu'nda 10.000 TL olarak yazan en az esas sermaye, 7887 sayılı Cumhurbaşkanı Kararı ile <strong>50.000 TL</strong>'ye çıkarılmıştır (TTK md. 580). Bazı internet sayfalarında geçen "2026'da 100.000 TL'ye çıkarıldı" bilgisinin resmî bir dayanağı yoktur. Karşılaştırma için anonim şirkette en az sermaye 250.000 TL, kayıtlı sermaye sisteminde başlangıç sermayesi 500.000 TL'dir.</p>
<p>Sermaye masraf değil, şirketin faaliyetinde kullanılan varlığıdır. Nakit dışında; üzerinde haciz, tedbir ya da sınırlı ayni hak bulunmayan ve devredilebilen varlıklar da ayni sermaye olarak konabilir. Hizmet, emek, ticari itibar ve vadesi gelmemiş alacaklar sermaye olamaz (TTK md. 581).</p>
<h3>Mevcut şirketler için uyum süresi: 31.12.2027</h3>
<p>Sermayesi 50.000 TL'nin altında kalan eski limited şirketlerin sermayelerini yükseltmesi gerekir. Kanunda 31.12.2026 olan son tarih, 17.10.2026 tarihli Resmî Gazete'de yayımlanan Ticaret Bakanlığı tebliğiyle <strong>31.12.2027</strong>'ye uzatıldı. Bu tarihe kadar sermayesini yükseltmeyen şirket infisah etmiş (kendiliğinden sona ermiş) sayılır (TTK geçici md. 15). Bakanlık süreyi bir kez daha uzatabilir; "son tarih 31.12.2026" diyen kaynaklar eskimiştir.</p>
<h3>Sermaye ne zaman ödenir?</h3>
<p>Anonim şirkette nakdi payların %25'i tescilden önce ödenir. Limited şirkette bu şart <strong>2018'den beri uygulanmaz</strong> (TTK md. 585/1); bloke hesap gerekmez. Taahhüt edilen sermaye, tescili izleyen <strong>24 ay</strong> içinde ödenir (TTK md. 585 ve 344).</p>
<h3>Tek ortaklı limited şirket</h3>
<p>Limited şirket tek ortakla kurulabilir. Tek ortaklı olma durumu, kuruluşta da müdürlerce tescil ve ilan ettirilir (TTK md. 574/2).</p>
<h3>Müdür</h3>
<p>Şirketin yönetimi ve temsili, sözleşmeyle bir veya birden fazla ortağa ya da ortak olmayan üçüncü kişilere verilebilir. Ancak <strong>en az bir ortağın</strong> yönetim hakkı ve temsil yetkisi bulunmalıdır. Müdür tüzel kişi ise onun adına görev yapacak bir gerçek kişi belirlenir (TTK md. 623).</p>
<h2>Adım adım kuruluş</h2>
<ol>
<li><strong>Unvan, işletme konusu ve adres.</strong> Unvanda "limited şirket" ibaresi bulunur. Sözleşmede şunlar zorunludur: unvan ve merkez, işletme konusu, esas sermaye ile pay sayısı ve itibari değerleri, müdürlerin adı ve vatandaşlığı, ilanların nasıl yapılacağı (TTK md. 576). Merkez adresi için kira sözleşmesi şirket adına düzenlenecekse, şirket kiracı olarak işyeri kirasından %20 stopaj keser. Tutarları <a href="/araclar/kira-stopaji-hesaplama">kira stopajı hesaplama</a> aracıyla bulabilirsiniz.</li>
<li><strong>MERSİS'te başvuru.</strong> Ticaret Bakanlığı'nın Merkezi Sicil Kayıt Sistemi'nde (MERSİS) şirket sözleşmesi ve kuruluş başvurusu hazırlanır. Ortakların, müdürlerin ve sermaye paylarının bilgileri bu aşamada girilir.</li>
<li><strong>Sicil müdürlüğünde imza.</strong> Sözleşme, kurucular tarafından <strong>ticaret sicili müdürlüğünde yetkili personel huzurunda</strong> imzalanır. Noterde imza seçeneği 2018'de kaldırıldı (TTK md. 575). Sözleşme kâğıtlarından değerli kâğıt bedeli alınmaz. Müdürlerin imzaları kamu kurumlarının veri tabanlarından elektronik olarak alınır; kayıt bulunmazsa imza beyanı sicil müdürlüğüne verilir (TTK md. 40/2). Bu nedenle kuruluş için notere imza beyannamesi yaptırmak gerekmez.</li>
<li><strong>Tescil ve ilan.</strong> Şirket, sözleşmenin imzalandığı tarihten itibaren <strong>30 gün</strong> içinde merkezinin bulunduğu ticaret siciline tescil ettirilir ve Türkiye Ticaret Sicili Gazetesi'nde ilan edilir (TTK md. 586–587). Tescil başvurusunu müdürlerin tümü imzalar. Pay defteri ile genel kurul toplantı ve müzakere defteri tescille birlikte Ticaret Bakanlığı'nın sisteminde <a href="/rehber/elektronik-pay-ve-karar-defteri-etds">elektronik olarak açılır</a>; bu defterlerde işlem yapacak kullanıcı kuruluş başvurusunda MERSİS'te ya da formla belirlenir. Kâğıt tutulacak defterlerin açılış onayını sicil müdürlüğü yapar, elektronik defterlerde onay aranmaz (TTK md. 64/3). Kuruluşun kaç günde tamamlanacağı kanunda belirlenmemiştir; randevu ve belge durumuna göre odadan odaya değişir.</li>
<li><strong>Oda kaydı.</strong> Şirket, ticaret sicili müdürlüğünün bağlı olduğu ticaret veya ticaret ve sanayi odasına kaydolur. Kayıt ücreti ve yıllık aidat odaya ve sermayeye göre değişir; güncel tutarı ilgili odadan öğrenin.</li>
<li><strong>Vergi dairesi.</strong> Sicil müdürlüğü tescil evrakının suretini vergi dairesine elektronik olarak gönderir ve şirketin işe başlama bildirimi yapılmış sayılır (VUK md. 153). Vergi dairesi yoklama yapabilir; mükellefiyet açılınca vergi levhası düzenlenir. Şirketin bağlı olduğu vergi dairesini <a href="/araclar/vergi-dairesi-kodlari">vergi dairesi kodları</a> sayfasında bulabilirsiniz.</li>
<li><strong>İlk ay yapılacaklar.</strong> e-Defter ve e-Arşiv için mali mühür veya elektronik imza temin edilir; e-Arşiv düzeni kurulur; şirket banka hesabı açılır. İşçi çalıştırılacaksa SGK işyeri kaydı yapılır. Şirket kurumlar vergisi mükellefi olduğu için e-Tebligat sistemine dahil olmak zorundadır; başvuru, işe başlama tarihini izleyen 15 gün içinde Dijital Vergi Dairesi'nden yapılır (VUK md. 107/A; 596 Sıra No.lu VUK Genel Tebliği). Sisteme gelen tebligat, ulaştığı günü izleyen 5. günün sonunda yapılmış sayılır.</li>
</ol>
<p>Tescilden önce şirket adına işlem yapanlar bu işlemlerden şahsen ve müteselsilen sorumludur. İşlemlerin kurulacak şirket adına yapıldığı karşı tarafa açıkça bildirilmiş ve şirket tescilden itibaren 3 ay içinde bunları kabul etmişse yalnız şirket sorumlu olur (TTK md. 588). Bu yüzden kira, alım ve satış sözleşmelerini mümkünse tescilden sonra imzalayın.</p>
<h2>Gerekli belgeler ve bilgiler</h2>
<table>
<thead><tr><th>Belge / bilgi</th><th>Ne zaman gerekir</th></tr></thead>
<tbody>
<tr><td>Ortakların ve müdürlerin kimlik bilgileri</td><td>Her kuruluşta</td></tr>
<tr><td>MERSİS'te hazırlanan şirket sözleşmesi</td><td>Her kuruluşta</td></tr>
<tr><td>Müdürlerin tümünün imzaladığı tescil başvurusu</td><td>Her kuruluşta</td></tr>
<tr><td>Rekabet Kurumu payının yatırıldığını gösteren dekont</td><td>Her kuruluşta</td></tr>
<tr><td>İmza beyanı</td><td>İmzası kamu veri tabanında bulunmayan müdür için; sicil müdürlüğüne verilir</td></tr>
<tr><td>Ayni sermayeye ilişkin belgeler</td><td>Sermaye olarak nakit dışı varlık konuyorsa</td></tr>
<tr><td>Tüzel kişi ortağın yetkili organ kararı, vekâletname</td><td>Ortak bir şirketse ya da işlem vekille yapılıyorsa</td></tr>
</tbody>
</table>
<p>Odalar ek belge isteyebilir; güncel listeyi sicil müdürlüğünden kontrol edin. Vekâletname gibi noter işlemlerinin ücretini <a href="/araclar/noter-ucreti-hesaplama">noter ücreti hesaplama</a> aracıyla tahmin edebilirsiniz.</p>
<h2>Kuruluş masrafları</h2>
<p>İnternetteki içeriklerde en sık yapılan hata, sermayeyi ve kirayı "kuruluş maliyeti"ne katmaktır. Kanuni kuruluş giderleri aslında düşüktür:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th><th>Dayanak / not</th></tr></thead>
<tbody>
<tr><td>Esas sermaye</td><td>En az 50.000 TL</td><td>Masraf değildir; tescilden itibaren 24 ay içinde ödenir</td></tr>
<tr><td>Ticaret sicili harcı (kuruluş)</td><td>Alınmaz</td><td>Limited şirketlerin kuruluş işlemleri Harçlar Kanunu'ndaki harçlardan müstesna (HK md. 123/2)</td></tr>
<tr><td>Damga vergisi</td><td>Alınmaz</td><td>Kuruluşa ilişkin kâğıtlar istisna (DVK 2 sayılı tablo IV-16)</td></tr>
<tr><td>Rekabet Kurumu payı</td><td>Sermayenin on binde 4'ü</td><td>50.000 TL sermayede 20 TL (4054 sayılı Kanun md. 39)</td></tr>
<tr><td>Sözleşme kâğıdı bedeli</td><td>Alınmaz</td><td>TTK md. 575</td></tr>
<tr><td>TTSG kuruluş ilanı</td><td>Kelime başına 2,48 TL</td><td>İstanbul Ticaret Odası 2026 tablosuna göre; ilan tarifesi ülke genelinde tektir (5174 sayılı Kanun md. 71)</td></tr>
<tr><td>Oda hizmet ücretleri</td><td>Odaya göre değişir</td><td>İstanbul Ticaret Odası 2026 tablosuna göre kuruluş tasdik 2.160 TL, defter tasdik 2.760 TL, ilan gideri 250 TL</td></tr>
<tr><td>Oda kayıt ücreti</td><td>2026'da 3.303–16.515 TL arası</td><td>Brüt asgari ücretin %10'u ile %50'si arası (5174 sayılı Kanun md. 24/2); tutarı oda, sermayeye göre belirlediği dereceye göre hesaplar</td></tr>
<tr><td>Noter</td><td>Kuruluşta zorunlu değil</td><td>Vekâletname, pay devri gibi işlemlerde ücret doğar</td></tr>
<tr><td>Mali mühür, e-imza</td><td>Sağlayıcıya göre</td><td>e-Defter ve e-Belge için</td></tr>
<tr><td>Muhasebe hizmeti</td><td>Sözleşmeye göre</td><td>Asgari tarife için <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a></td></tr>
</tbody>
</table>
<p>Kuruluşta ticaret sicili harcı alınmaz (HK md. 123/2); İstanbul Ticaret Odası 2026 tablosuna göre kuruluşta müdür tescili için de ayrıca harç alınmaz. Ödenen tutarlar TTSG ilan bedeli ile odanın kuruluş tasdik, defter tasdik ve ilan gideri ücretleridir: İstanbul'da 50.000 TL sermaye ve 1.500 kelimelik ilanla Rekabet Kurumu payı dahil toplam 8.910 TL eder (oda kayıt ücreti hariç). Elektronik açılan defterler için onay ücreti alınmaz; hiç kâğıt defter tutmayacaksanız defter tasdik kalemini odaya sorun. Diğer odaların hizmet ücretleri farklıdır; kendi tutarlarınızla <a href="/araclar/sirket-kurulus-masrafi-hesaplama">şirket kuruluş masrafı hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Limited şirketin vergileri ve beyannameleri</h2>
<h3>Kurumlar vergisi ve asgari kurumlar vergisi</h3>
<p>Limited şirketin kazancı <strong>%25</strong> oranında kurumlar vergisine tabidir. Bankalar, finans ve sigorta şirketleri gibi bazı kurumlar için oran %30'dur (KVK md. 32). Hesaplanan vergi, indirim ve istisnalardan önceki kazancın <strong>%10'undan</strong> az olamaz; bu asgari kurumlar vergisi geçici vergi dönemlerinde de uygulanır (KVK md. 32/C).</p>
<p>Yeni kurulan şirket için önemli bir istisna vardır: asgari kurumlar vergisi, ilk kez faaliyete başlayan kurumlarda faaliyete başlanılan hesap döneminden itibaren <strong>3 hesap dönemi</strong> uygulanmaz (KVK md. 32/C-5). 2026'da kurulan bir şirket için 2026, 2027 ve 2028 hesap dönemleri bu kapsamdadır. Birleşme, devir, tür (nev'i) değişikliği ya da bölünme yoluyla kurulan şirketler, örneğin bir şahıs işletmesinin devralınmasıyla kurulan limited şirket, ilk kez faaliyete başlamış sayılmaz; bunlar asgari kurumlar vergisine ilk yıldan itibaren tabidir. Hesaplar için <a href="/araclar/kurumlar-vergisi-hesaplama">kurumlar vergisi hesaplama</a> ve <a href="/araclar/asgari-kurumlar-vergisi-hesaplama">asgari kurumlar vergisi hesaplama</a> araçlarını kullanabilirsiniz. İlk yıllarda zarar doğarsa sonraki yıllarda <a href="/araclar/gecmis-yil-zarari-mahsubu">geçmiş yıl zararı mahsubu</a> yapılabilir.</p>
<h3>Beyanname takvimi</h3>
<table>
<thead><tr><th>Beyanname</th><th>Dönem</th><th>Not</th></tr></thead>
<tbody>
<tr><td>Kurumlar vergisi</td><td>Yıllık</td><td>Hesap dönemini izleyen 4. ayda (takvim yılında Nisan)</td></tr>
<tr><td>Geçici vergi</td><td>Üç aylık</td><td>Kurumlar vergisi oranında; dönemi izleyen 2. ayda beyan ve ödeme</td></tr>
<tr><td>KDV</td><td>Dönemsel</td><td>Satışlarda hesaplanan KDV'den indirilecek KDV düşülerek</td></tr>
<tr><td>Muhtasar ve prim hizmet</td><td>Aylık</td><td>Ücret, kira ve kâr payı stopajları ile SGK bildirimleri; 10 ve daha az hizmet erbabı çalıştıranlar muhtasarı kanuna göre üçer aylık verebilir (GVK md. 98); ücret ödenen aylarda beyannamenin nasıl verileceğini vergi dairenizden teyit edin</td></tr>
<tr><td>e-Defter beratları</td><td>Aylık / geçici vergi dönemi</td><td>Aylık ya da geçici vergi dönemi bazında yüklenir; yükleme süreleri için beyanname takvimine bakın</td></tr>
</tbody>
</table>
<p>Son günler tatil ve idari uzatmalarla kayabileceğinden kesin tarihler için <a href="/beyanname-takvimi">beyanname ve ödeme takvimine</a> bakın. Geçici vergiyi <a href="/araclar/gecici-vergi-hesaplama">geçici vergi hesaplama</a>, KDV'yi <a href="/araclar/kdv-hesaplama">KDV hesaplama</a>, beyannamede ödenecek ya da devreden KDV'yi <a href="/araclar/kdv-beyannamesi-hesaplama">KDV beyannamesi hesaplama</a> aracıyla kontrol edebilirsiniz.</p>
<h3>Bilanço esası, e-Defter ve e-Arşiv</h3>
<p>Her ticaret şirketi birinci sınıf tüccardır ve defterini bilanço esasına göre tutar (VUK md. 177). 1.1.2025'ten sonra işe başlayan bilanço esası mükellefleri <strong>işe başlama tarihinden itibaren e-Defter</strong> tutar (e-Defter Genel Tebliği, Sıra No: 5). Bilanço esasında kâğıt fatura 1.1.2026'dan beri olmadığından yeni limited şirket, e-Fatura mükellefi olmayan alıcılara tüm faturalarını e-Arşiv olarak düzenler (509 ve 589 Sıra No.lu VUK Genel Tebliğleri).</p>
<p>e-Fatura zorunluluğu ise ayrıca değerlendirilir. Brüt satış hasılatı bir yılda 3 milyon TL'ye ulaşırsa izleyen yılın 1 Temmuz'undan itibaren zorunluluk başlar. İnternet satışı ile gayrimenkul ve taşıt alım-satımı ve kiralaması yapanlarda eşik 500 bin TL'dir. Pazaryeri işletmecileri, ilan siteleri, belgeli oteller, EPDK lisanslıları gibi bazı gruplarda ise hasılat şartı aranmaz. e-Fatura kapsamındaki bir şahıs işletmesi sermaye şirketine dönüşürse yeni şirket de e-Fatura'ya geçer. Ayrıntılar için <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> rehberine, kendi durumunuz için <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a> aracına bakın.</p>
<h2>Ortak ve müdürün SGK durumu</h2>
<p>Limited şirketin <strong>tüm ortakları</strong>, yönetimde görev alsın ya da almasın, 4/b (Bağ-Kur) kapsamında sigortalıdır (5510 md. 4/1-b). Sigortalılık şirketin ticaret siciline tescil edildiği tarihte başlar. Hisselerinin tamamını devreden ortağın sigortalılığı, devrin ortaklar kurulunca karara bağlandığı tarihte sona erer (md. 7, 9). Bağ-Kur primi 2026'da asgari ücret üzerinden aylık 11.808,23 TL, süresinde ödeyenler için indirimli 10.156,73 TL'dir. Seçilen kazanca göre <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a> aracıyla hesaplayabilirsiniz.</p>
<p>Ortak aynı anda başka bir işverenin yanında 4/a kapsamında çalışıyorsa <strong>4/a sigortalılığı esas alınır</strong>; yazılı talep halinde diğer statüde de prim ödenebilir (5510 md. 53). Ortak olmayan ve hizmet sözleşmesiyle çalışan ücretli müdür ise 4/a sigortalısıdır. Ücretinin net ve işveren maliyetini <a href="/araclar/maas-hesaplama">maaş hesaplama</a> ve <a href="/araclar/isveren-maliyeti-hesaplama">işveren maliyeti hesaplama</a> araçlarıyla görebilirsiniz.</p>
<h2>Ortak ve müdürün vergi borcundan sorumluluğu</h2>
<p>Ticaret hukukunda limited şirket ortağı şirket borçlarından sorumlu değildir; yalnız taahhüt ettiği sermaye payını, sözleşmede varsa ek ödeme ve yan edim yükümlülüklerini yerine getirir (TTK md. 573). Kamu borçlarında ise iki ayrı kural vardır:</p>
<ul>
<li><strong>Ortak (6183 sayılı Kanun md. 35):</strong> Şirketten tahsil edilemeyen vergi ve SGK gibi kamu alacaklarından ortak, <strong>sermaye payı oranında</strong> doğrudan sorumludur. Payı devreden ve devralan, devirden önceki borçlardan birlikte (müteselsilen) sorumludur.</li>
<li><strong>Müdür (6183 md. 35 mükerrer, VUK md. 10):</strong> Tüzel kişiden alınamayan kamu alacağı, kanuni temsilci olarak müdürün şahsi malvarlığından alınabilir. Şirketin tasfiye edilmesi bu sorumluluğu kaldırmaz.</li>
</ul>
<p>Pay devri yazılı yapılır ve imzalar <strong>noterce onaylanır</strong>; sözleşmede aksi yoksa genel kurulun onayı gerekir (TTK md. 595). Bu yüzden ortak olmadan önce birikmiş borçları sorgulayın.</p>
<h2>Şirketten para çekmek: kâr dağıtımı ve stopaj</h2>
<p>Kâr payı yalnız net dönem kârından ve bu amaçla ayrılmış yedeklerden dağıtılabilir; önce kanuni yedek akçeler ayrılır (TTK md. 608, 610). Genel kanuni yedek akçe, yıllık kârın %5'i olarak ve ödenmiş sermayenin %20'sine ulaşıncaya kadar ayrılır (TTK md. 519).</p>
<p>Gerçek kişi ortağa dağıtılan kâr paylarından <strong>%15</strong> stopaj yapılır. Kârın sermayeye eklenmesi dağıtım sayılmaz (GVK md. 94/6-b-i). Ortağın elde ettiği kâr payının <strong>yarısı</strong> gelir vergisinden istisnadır (GVK md. 22/3). Kalan yarı, diğer stopajlı gelirlerle birlikte gelir vergisi tarifesinin ikinci dilimini aşarsa yıllık beyannameyle beyan edilir. 2026 için bu sınır 400.000 TL'dir; yalnız kâr payı geliri olan ortak için bu, 800.000 TL brüt kâr payına denk gelir.</p>
<p><strong>Basit örnek:</strong> Şirketin 100.000 TL vergi öncesi kârı olsun. %25 kurumlar vergisi 25.000 TL'dir; dağıtılabilir 75.000 TL'den %15 stopaj 11.250 TL kesilir ve ortağın eline 63.750 TL geçer. Toplam vergi yükü %36,25'tir (beyan sınırı altında, indirim ve istisnalar yok sayılarak). Kendi rakamlarınızla <a href="/araclar/kar-dagitimi-hesaplama">kâr dağıtımı hesaplama</a> aracını kullanabilirsiniz.</p>
<p>Kâr dağıtımı yerine "ortaklar cari hesabı" üzerinden şirketten para çekmek vergi açısından ayrı sonuçlar doğurabilir; örneğin bu hesaba faiz (adat) hesaplanması gündeme gelebilir. Bu işlemleri bir mali müşavirle değerlendirin; hesap için <a href="/araclar/adat-hesaplama">adat hesaplama</a> aracı kullanılabilir.</p>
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
<p>Tek bir geçiş eşiği yoktur. Aynı kâr için gelir vergisi yükünü <a href="/araclar/gelir-vergisi-hesaplama">gelir vergisi hesaplama</a>, şirket tarafını yukarıdaki kurumlar vergisi ve kâr dağıtımı araçlarıyla karşılaştırabilirsiniz; iki yapının toplam yükünü tek hesapta görmek için <a href="/araclar/sahis-limited-karsilastirma">şahıs mı limited mi vergi yükü karşılaştırma</a> aracı kullanılabilir. Şahıs işletmesinin kuruluş adımları için <a href="/rehber/sahis-sirketi-nasil-kurulur">şahıs şirketi nasıl kurulur</a> rehberine bakın.</p>
<h2>Limited mi, anonim mi?</h2>
<table>
<thead><tr><th></th><th>Limited şirket</th><th>Anonim şirket</th></tr></thead>
<tbody>
<tr><td>En az sermaye</td><td>50.000 TL</td><td>250.000 TL (kayıtlı sermayede 500.000 TL)</td></tr>
<tr><td>Tescilden önce ödeme</td><td>Şart yok; 24 ay içinde</td><td>Nakdi payların %25'i tescilden önce, kalanı 24 ay içinde</td></tr>
<tr><td>Ortakların SGK durumu</td><td>Tüm ortaklar 4/b</td><td>Yalnız yönetim kurulu üyesi olan ortaklar 4/b</td></tr>
<tr><td>Ortağın kamu borcu sorumluluğu</td><td>Sermaye payı oranında (6183 md. 35)</td><td>Pay sahibi için bu hüküm yok; kanuni temsilci sorumlu</td></tr>
</tbody>
</table>
<h2>Limited şirket nasıl kapatılır?</h2>
<p>Şirket; sözleşmedeki sona erme sebebiyle, genel kurul kararıyla, iflasla ya da kanundaki diğer hallerde sona erer (TTK md. 636). Kararla birlikte tasfiye başlar:</p>
<ol>
<li>Tasfiyeye giriş tescil ve ilan edilir. Bu tarihten itibaren hesap dönemi yerine <strong>tasfiye dönemi</strong> esas alınır ve tasfiye sonu kararının tesciline kadar sürer (KVK md. 17).</li>
<li>Alacaklılar, Türkiye Ticaret Sicili Gazetesi'nde, şirketin internet sitesinde ve sözleşmede öngörülen şekilde <strong>birer hafta arayla 3 kez</strong> çağrılır (TTK md. 541).</li>
<li>Üçüncü ilandan itibaren <strong>3 ay</strong> geçmeden kalan varlık ortaklara dağıtılamaz (TTK md. 543; 7341 sayılı Kanunla 6 aydan 3 aya indirildi).</li>
<li>Borçlar ödendikten sonra tasfiye sonu kararı alınır ve şirket sicilden silinir.</li>
</ol>
<p>Tasfiye, müdürün kamu borçlarından sorumluluğunu kaldırmaz. Sicilden silinme (terkin) harcı 2026'da 2.707,50 TL'dir (Harçlar Kanunu (1) sayılı tarife C); TTSG ilanı ve oda ücretleri ayrıca ödenir. Tasfiye ve terkin masrafını <a href="/araclar/sirket-kurulus-masrafi-hesaplama">şirket kuruluş masrafı hesaplama</a> aracıyla tahmin edebilirsiniz.</p>
<h2>2027'de neler değişiyor?</h2>
<ul>
<li><strong>Sermaye uyum süresi:</strong> 50.000 TL'nin altındaki mevcut şirketler için son tarih 31.12.2027.</li>
<li><strong>Harç ve oda tarifeleri:</strong> 2027'de uygulanacak yeniden değerleme oranı (2026 yılı için) %27,83 olarak belirlendi. 2027 harç tutarları ve oda tarifeleri Aralık sonu ile Ocak 2027'de yeniden belirlenecek.</li>
<li><strong>Kâr payı beyan sınırı ve Bağ-Kur:</strong> 2027 gelir vergisi tarifesinin ikinci dilimine ve 2027 asgari ücretine göre değişecek.</li>
<li><strong>e-Arşiv düzenleme yöntemleri:</strong> 598 Sıra No.lu VUK Genel Tebliği ile 1.1.2027'den itibaren e-Belge düzenleme izni olan yeni nesil ödeme kaydedici cihazlarla e-Arşiv fatura düzenlenebilecek; "bilgi fişi" tanımı ve bilgi fişinin e-Belge yerine kullanılabildiği haller kaldırılıyor, yazar kasa fişi ise sürüyor (<a href="/rehber/bilgi-fisi-kalkiyor-2027">bilgi fişi 2027</a>).</li>
</ul>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Sermayeyi masraf sanmak:</strong> 50.000 TL şirketin varlığıdır ve kuruluşta ödenmesi gerekmez.</li>
<li><strong>Kuruluş için notere gitmek:</strong> Sözleşme sicil müdürlüğünde imzalanır; imza beyannamesi de noterden alınmaz.</li>
<li><strong>Sermaye blokesi yaptırmak:</strong> %25 ön ödeme şartı yalnız anonim şirket içindir.</li>
<li><strong>Tescilden önce sözleşme imzalamak:</strong> Şirket 3 ay içinde kabul etmezse imzalayanlar şahsen sorumlu olur.</li>
<li><strong>Ortağın Bağ-Kur'unu gözden kaçırmak:</strong> Müdür olmayan ortak da tescil tarihinden itibaren 4/b sigortalıdır.</li>
<li><strong>Kâğıt fatura düzenlemek:</strong> Kâğıt fatura VUK md. 353'teki özel usulsüzlük cezasına yol açabilir; 2026 tutarları <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura</a> rehberinde.</li>
<li><strong>Asgari kurumlar vergisini ilk yıl hesaplamak:</strong> Yeni şirket ilk 3 hesap döneminde asgari kurumlar vergisine tabi değildir; birleşme, devir, nev'i değişikliği ya da bölünmeyle kurulan şirket ise tabidir.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>Limited şirket kurmak için en az ne kadar sermaye gerekir?</h3>
<p>En az 50.000 TL. Sermayenin kuruluşta ödenmesi şart değildir; tescili izleyen 24 ay içinde ödenir.</p>
<h3>Tek kişi limited şirket kurabilir mi?</h3>
<p>Evet. Limited şirket tek ortakla kurulabilir; tek ortaklı olma durumu tescil ve ilan edilir (TTK md. 574).</p>
<h3>Limited şirket kuruluşu kaç günde tamamlanır?</h3>
<p>Kanunda bir süre belirlenmemiştir. MERSİS başvurusu, sicil randevusu ve belgelerin eksiksiz olmasına göre değişir. Sözleşmenin imzasından itibaren tescil için 30 günlük kanuni süre vardır.</p>
<h3>Kuruluşta bankaya sermaye yatırmak zorunlu mu?</h3>
<p>Hayır. Limited şirkette nakdi payların %25'inin tescilden önce ödenmesi şartı uygulanmaz (TTK md. 585). Yalnız sermayenin on binde 4'ü oranındaki Rekabet Kurumu payı yatırılır.</p>
<h3>Limited şirket ortağı Bağ-Kur'lu olur mu?</h3>
<p>Evet. Tüm ortaklar 4/b kapsamındadır ve sigortalılık şirketin tescil tarihinde başlar. Ortak başka bir işte 4/a sigortalıysa 4/a esas alınır.</p>
<h3>Limited şirketin vergi oranı yüzde kaç?</h3>
<p>Kurumlar vergisi %25'tir (finans ve sigorta gibi bazı kurumlar için %30). Gerçek kişi ortağa dağıtılan kârdan ayrıca %15 stopaj kesilir.</p>
<h3>Yeni kurulan limited şirket asgari kurumlar vergisi öder mi?</h3>
<p>İlk kez faaliyete başlayan şirkette asgari kurumlar vergisi, faaliyete başlanılan hesap döneminden itibaren 3 hesap dönemi uygulanmaz (KVK md. 32/C-5). Birleşme, devir, nev'i değişikliği ya da bölünmeyle kurulan şirketler bu istisnadan yararlanamaz. Sonrasında kazancın %10'undan az olmamak üzere hesaplanır.</p>
<h3>Yeni kurulan limited şirket e-Fatura'ya geçmek zorunda mı?</h3>
<p>Hasılat eşiği (3 milyon TL; bazı sektörlerde 500 bin TL) aşılmadıkça ya da hasılat şartı aranmayan bir grupta değilse e-Fatura zorunlu değildir. e-Defter ve e-Arşiv ise kuruluştan itibaren zorunludur.</p>
<h3>Limited şirket e-Tebligat'a ne zaman başvurur?</h3>
<p>Kurumlar vergisi mükellefi olduğu için e-Tebligat zorunludur; başvuru işe başlama tarihini izleyen 15 gün içinde Dijital Vergi Dairesi'nden yapılır (VUK md. 107/A; 596 Sıra No.lu VUK Genel Tebliği).</p>
<h3>Şirketin vergi borcundan ortak sorumlu mu?</h3>
<p>Şirketten tahsil edilemeyen kamu alacağından ortak, sermaye payı oranında sorumludur (6183 md. 35). Müdür ise kanuni temsilci sıfatıyla sorumludur (6183 md. 35 mükerrer, VUK md. 10).</p>
<h3>İmza beyannamesi için notere gitmek gerekir mi?</h3>
<p>Hayır. İmza kamu veri tabanlarından elektronik olarak alınır; kayıt yoksa imza beyanı ticaret sicili müdürlüğüne verilir (TTK md. 40/2).</p>
<h3>Sermayesi 50.000 TL'nin altında olan eski şirket ne yapmalı?</h3>
<p>Sermayesini 31.12.2027'ye kadar en az 50.000 TL'ye yükseltmelidir. Yükseltmeyen şirket infisah etmiş sayılır (TTK geçici md. 15; süre 17.10.2026 tarihli tebliğle uzatıldı).</p>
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
<p>Son kontrol: 01.12.2026. Tutarlar 2026 yılına aittir; 2027 tutarları resmî olarak yayımlandığında güncellenecektir.</p>
HTML,
    'maas-hesaplama' => <<<'HTML'
<h2>Brütten nete maaş nasıl hesaplanır?</h2>
<p>Net ücret, iş sözleşmesindeki brüt ücretten yasal kesintiler düşülerek bulunur. Gelir vergisi yıl başından biriken (kümülatif) matraha göre hesaplandığı için aynı brüt ücretle net maaş yılın ikinci yarısında genellikle azalır; bu yüzden Ocak–Aralık 12 ayın bordrosu birlikte gösterilir.</p>
<table>
<thead><tr><th>Bordro kalemi</th><th>Nasıl bulunur?</th></tr></thead>
<tbody>
<tr><td>SGK primi işçi payı</td><td>SGK matrahının %14'ü. Matrah brüt ücrettir; ancak SGK tavanını (brüt asgari ücretin 9 katı) aşan kısım prime tabi değildir.</td></tr>
<tr><td>İşsizlik sigortası işçi payı</td><td>SGK matrahının %1'i.</td></tr>
<tr><td>Gelir vergisi matrahı</td><td>Brüt ücret − SGK işçi payı − işsizlik işçi payı.</td></tr>
<tr><td>Hesaplanan gelir vergisi</td><td>Ücret gelirleri tarifesi kümülatif matraha uygulanır; o ayın vergisi, tarifenin (önceki kümülatif + bu ay) ile önceki kümülatif üzerindeki farkıdır.</td></tr>
<tr><td>Asgari ücret istisnası</td><td>Asgari ücretin o aya düşen gelir vergisi ve damga vergisi kadar tutar, her çalışanın vergisinden düşülür.</td></tr>
<tr><td>Damga vergisi</td><td>Brüt ücretin binde 7,59'u; asgari ücretin damga vergisi kadarı istisnadır.</td></tr>
</tbody>
</table>

<h2>Net ücret ve işveren maliyeti formülü</h2>
<p><code>Net = Brüt − SGK işçi − İşsizlik işçi − (Hesaplanan GV − GV istisnası) − (Brüt × 0,00759 − Asgari ücret × 0,00759)</code></p>
<p>İşveren maliyeti: <code>Brüt + SGK matrahı × (%21,75 − teşvik puanı) + SGK matrahı × %2</code>. 2026'da işveren SGK payı %21,75'tir (MYÖ %12, GSS %7,5, kısa vadeli sigorta kolları %2,25); 7566 sayılı Kanunla MYÖ işveren payı 1 Ocak 2026'dan itibaren 1 puan artırılmıştır. Her kesinti kuruşa yuvarlanır.</p>

<h2>Asgari ücretten 60.000 TL brüte net maaş örnekleri</h2>
<p>2026 brüt asgari ücreti 33.030,00 TL'dir. SGK işçi payı 4.624,20 TL, işsizlik işçi payı 330,30 TL'dir; gelir vergisi matrahı 28.075,50 TL olur. Ocak ayında hesaplanan gelir vergisi 4.211,33 TL, damga vergisi 250,70 TL'dir ve ikisi de asgari ücret istisnasıyla tamamen silinir. Net ücret <strong>28.075,50 TL</strong> olur.</p>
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
<p>Aynı brüt ücretle kümülatif matrah Nisan ayında 190.000 TL'yi aşar ve vergi %20 dilimine geçer; net ücret Nisan'da 46.656,63 TL'ye, Eylül'den itibaren (%27 dilimi) 42.640,40 TL'ye iner.</p>

<h2>Maaş zammı hesaplama: brüt zam netinize ne kadar yansır?</h2>
<p>Brüt zam nete aynı oranda yansımaz: zamlı kısımdan SGK ve işsizlik primi, gelir ve damga vergisi kesilir; kümülatif matrah yüzünden zamlı kısım daha yüksek dilime de girebilir. "Maaş zammı" bölümünde zammı oran (%), tutar (TL) ya da zamlı brüt olarak girip ayını seçin; zamsız ve zamlı iki bordro hesaplanır, zam ayındaki net fark, net zam oranı, işveren maliyeti farkı ve yıllık fark gösterilir. Yeni brüt <code>brüt × (1 + oran / 100)</code> ile bulunup kuruşa yuvarlanır.</p>
<table>
<thead><tr><th>Örnek (2026, teşviksiz)</th><th>Zamsız net</th><th>Zamlı net</th><th>Net fark</th></tr></thead>
<tbody>
<tr><td>50.000 TL brüt, %10 zam, Ocak</td><td>40.207,53 TL</td><td>43.782,08 TL</td><td>3.574,55 TL (net %8,89)</td></tr>
<tr><td>50.000 TL brüt, %10 zam, Temmuz</td><td>38.408,95 TL</td><td>41.771,00 TL</td><td>3.362,05 TL (net %8,75)</td></tr>
<tr><td>33.030 TL (asgari ücret), %20 zam, Ocak</td><td>28.075,50 TL</td><td>32.798,20 TL</td><td>4.722,70 TL (net %16,82)</td></tr>
<tr><td>100.000 TL brüt, %25 zam, Ocak</td><td>—</td><td>—</td><td>Ocak 17.872,75 TL; Aralık 15.322,75 TL</td></tr>
</tbody>
</table>
<p>Ocak'taki %10 zamda 5.000 TL'lik brüt artışın 3.574,55 TL'si nete, 1.425,45 TL'si kesintilere gider; yıllık net fark 36.774,60 TL, işverenin aylık maliyet farkı 6.187,50 TL'dir. Temmuz'da yapılan aynı zamda net fark daha küçüktür, çünkü kümülatif matrah daha yüksek dilimdedir; bu yüzden aylık fark tablosu da verilir. Asgari ücretli çalışanın zammında asgari ücret kadar kısım vergiden istisna kalır, yalnız zamlı kısım vergilenir. Fiyat ve tutarlara genel yüzde zam <a href="/araclar/zam-hesaplama">Zam Hesaplama</a> ile, hedeflenen netin brütü <a href="/araclar/netten-brute-maas-hesaplama">netten brüte</a> hesabıyla bulunur.</p>
<h2>Hesap hangi varsayımlarla yapılır?</h2>
<ul>
<li>Hesap, yıl başından itibaren aynı işyerinde tam ay çalışmayı varsayar. Yıl içinde işe girenlerde önceki işverendeki matrah bilinmiyorsa kümülatif sıfırdan başlar.</li>
<li>Asgari ücret istisnası ayın sırasına göre değişir: asgari ücretin kendi kümülatif matrahı Temmuz'da %20 dilimine geçtiği için istisna Ocak–Haziran 4.211,33 TL, Temmuz 4.537,75 TL, Ağustos–Aralık 5.615,10 TL'dir.</li>
<li>Eksik gün, fazla mesai, prim, yemek ve yol yardımı, engellilik indirimi ve bireysel emeklilik kesintisi bu hesaba dâhil değildir.</li>
<li>İşveren SGK payındaki hazine indirimi (5510 md. 81/ı) borçsuzluk gibi şartlara bağlıdır; 2026'da imalat işyerlerinde 5, imalat dışında 2 puandır. Varsayılan imalat dışıdır (2 puan); işyeri türünü (imalat, imalat dışı ya da teşviksiz) formdan seçin.</li>
<li>Brüt ücret asgari ücretin altındaysa hesap kısmi ay (eksik gün ya da kısmi süreli çalışma) sayılır ve uyarı gösterilir: tam ay çalışan sigortalının prime esas kazancı tabandan, yani brüt asgari ücretten (33.030,00 TL) aşağı olamaz.</li>
</ul>

<p>Net ücret belliyse brütü <a href="/araclar/netten-brute-maas-hesaplama">netten brüte maaş hesaplama</a> verir. Engellilik indiriminden yararlanan çalışanın vergisi <a href="/araclar/engellilik-indirimi-hesaplama">engelli vergi indirimi hesaplama</a> sayfasında ayrıca düşülür.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 81 ve 82 (prim oranları, teşvik, taban ve tavan), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18 (asgari ücret istisnası), md. 61 ve md. 103 (ücret ve tarife), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> md. 9 ve (2) sayılı tablo. 2026 tarifesi 332 Seri No.lu GV Genel Tebliği ile ilan edilmiştir.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): işveren prim oranları için 7566 sayılı Kanun (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025</a>) ve KPMG Türkiye SGK prim oranları tablosu; hazine indirimi puanları için SGK 2026/1 sayılı Genelge; ücret damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği; asgari ücret istisnasının ödeme ayına göre uygulanması için 319 Seri No.lu GV Genel Tebliği ve GİB Ücret Gelirleri Rehberi.</p>
HTML,
    'netten-brute-maas-hesaplama' => <<<'HTML'
<h2>Netten brüte maaş nasıl hesaplanır?</h2>
<p>İş ilanlarında ve pazarlıkta çoğu zaman net ücret konuşulur; bordro, SGK bildirgesi ve iş sözleşmesi ise brüt üzerinden düzenlenir. Brütten nete giden formül tek yönlüdür; tersi için kapalı bir denklem yoktur, çünkü gelir vergisi dilimli ve kümülatiftir, SGK primi tavanla sınırlıdır, asgari ücret istisnası da ayın sırasına göre değişir. Araç her ayın brüt ücretini deneme yoluyla, kuruş hassasiyetinde bulur.</p>
<ol>
<li>Ocak ayı için brüt ücretin alt sınırı net ücret, üst sınırı ise netin 2,2 katı kabul edilir.</li>
<li>Aralığın ortasındaki brüt ücretle bordro hesaplanır (SGK %14, işsizlik %1, kümülatif gelir vergisi, asgari ücret istisnası, damga vergisi).</li>
<li>Bulunan net hedefin altındaysa aralığın üst yarısı, üzerindeyse alt yarısı seçilir; işlem net ücreti hedefe ulaştıran en küçük kuruş bulunana kadar sürer (ikili arama).</li>
<li>Bulunan ayın gelir vergisi matrahı kümülatife eklenir ve Şubat için aynı arama tekrarlanır.</li>
</ol>

<h2>Brüt maaş hangi eşitlikle aranır?</h2>
<p>Aranan brüt ücret, şu eşitliği sağlayan en küçük tutardır:</p>
<p><code>Brüt − SGK işçi − İşsizlik işçi − max(0, Hesaplanan GV − GV istisnası) − max(0, Brüt × 0,00759 − Asgari ücret × 0,00759) ≥ Hedef net</code></p>
<p>Kuruş yuvarlamaları nedeniyle bulunan net, hedefi 1–2 kuruş aşabilir. Tabloda her ayın ulaşılan net tutarı ayrıca gösterilir.</p>

<h2>50.000 TL ve 250.000 TL net için gereken brüt ücret</h2>
<p>Bir işveren çalışanına 2026 boyunca her ay 50.000 TL net ödemek istiyor. Ocak ayı için gereken brüt ücret <strong>63.697,48 TL</strong>'dir:</p>
<table>
<tr><th>Kalem</th><th>Tutar (TL)</th></tr>
<tr><td>Brüt ücret</td><td>63.697,48</td></tr>
<tr><td>SGK işçi payı (%14)</td><td>8.917,65</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>636,97</td></tr>
<tr><td>Gelir vergisi (8.121,43 − 4.211,33 istisna)</td><td>3.910,10</td></tr>
<tr><td>Damga vergisi (483,46 − 250,70 istisna)</td><td>232,76</td></tr>
<tr><td><strong>Net ücret</strong></td><td><strong>50.000,00</strong></td></tr>
<tr><td>İşveren maliyeti (imalat, 5 puan teşvikle)</td><td>75.640,76</td></tr>
<tr><td>İşveren maliyeti (imalat dışı, 2 puan teşvikle)</td><td>77.551,68</td></tr>
<tr><td>İşveren maliyeti (teşviksiz)</td><td>78.825,63</td></tr>
</table>
<p>Kümülatif matrah yıl içinde vergi dilimlerini aştıkça aynı net için gereken brüt yükselir: Aralık ayında 50.000 TL net için 72.007,64 TL brüt gerekir. Yıllık toplam brüt 818.407,85 TL; 5 puan teşvikle toplam işveren maliyeti 971.859,33 TL, 2 puan teşvikle 996.411,56 TL'dir. İşveren maliyetinde 2026 işveren SGK payı %21,75, işsizlik işveren payı %2'dir.</p>
<p>Net ücret yüksekse SGK tavanı da devreye girer. Her ay 250.000 TL net isteyen bir yönetici için Ocak ayında gereken brüt <strong>342.891,14 TL</strong>'dir. Bu brüt, 297.270,00 TL'lik SGK tavanını aştığı için SGK işçi payı 41.617,80 TL ve işsizlik işçi payı 2.972,70 TL ile sabitlenir; tavanı aşan 45.621,14 TL'den prim kesilmez. Gelir vergisi matrahı 298.300,64 TL, hesaplanan vergi 50.160,13 TL, istisna sonrası gelir vergisi 45.948,80 TL, damga vergisi 2.351,84 TL olur. Matrah hızla üst dilimlere çıktığından gereken brüt Haziran'da 427.331,13 TL'ye yükselir ve yılın geri kalanında 425.000 TL civarında kalır.</p>

<h2>Sözleşmede net ücret yazılırsa brüt neden her ay değişir?</h2>
<ul>
<li>Sözleşmede "net ücret" yazılması hâlinde yıl içindeki vergi artışını işveren üstlenir; brüt ücret her ay farklı olur. Sabit brüt kararlaştırıldığında ise net ücret yılın ikinci yarısında düşer.</li>
<li>Hedef net, asgari ücretin netinden (28.075,50 TL) düşükse bulunan brüt asgari ücretin altında kalır; tam ay çalışan biri için bu yasal değildir, kısmi süreli çalışma için anlamlıdır.</li>
<li>Hesap yıl başından itibaren aynı işyerinde çalışıldığını varsayar. Yemek, yol, prim, ikramiye ve engellilik indirimi dâhil değildir.</li>
<li>İşveren SGK teşvik puanı brüt ücreti değiştirmez, yalnızca işveren maliyetini etkiler. 2026'da hazine indirimi imalat sektöründe 5 puan, imalat dışı sektörlerde 2 puandır; araç varsayılan olarak imalat dışı (2 puan) hesaplar, işyeri türünü (imalat, imalat dışı ya da teşviksiz) formdan seçin.</li>
</ul>

<p>Ters yön, yani bilinen bir brüt ücretin neti: <a href="/araclar/maas-hesaplama">brütten nete maaş hesaplama</a>.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 ve 82, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18, 61 ve 103, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> md. 9 ve (2) sayılı tablo. 2026 ücret tarifesi 332 Seri No.lu GV Genel Tebliği ile belirlenmiştir.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): işveren prim oranları için 7566 sayılı Kanun md. 23 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>); hazine indirimi puanları için SGK 2026/1 sayılı Genelge; ücret damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği; asgari ücret istisnası için 319 Seri No.lu GV Genel Tebliği ve GİB Ücret Gelirleri Rehberi.</p>
HTML,
    'noter-ucreti-hesaplama' => <<<'HTML'
<h2>Noter masrafı hangi kalemlerden oluşur?</h2>
<p>Noterde ödenen tutar tek bir "noter ücreti" değildir. Makbuzda genellikle şu kalemler yer alır:</p>
<ul>
<li><strong>Harç:</strong> 492 sayılı Harçlar Kanunu'na bağlı (2) sayılı tarifeye göre devlet adına alınır. Bedelli işlemlerde nispi (binde), diğerlerinde maktu tutardır.</li>
<li><strong>Noter ücreti:</strong> Noterlik Ücret Tarifesine göre harcın %30'udur; bir işlemde 58,82 TL'den az olamaz.</li>
<li><strong>Yazı ücreti:</strong> Noterin yazdığı kâğıtların asıl, dairede kalan nüsha ve örneklerinin her sayfası için 80,68 TL. Dışarıda yazılıp onaya getirilen kâğıtlarda aynı tutar karşılaştırma ücreti olarak alınır.</li>
<li><strong>Tescil ücreti:</strong> Araç satışı gibi tescili gereken işlemlerde işlem başına 25,21 TL.</li>
<li><strong>KDV:</strong> Noter ücreti, yazı ve tescil ücreti üzerinden %20. Harç ve damga vergisine KDV eklenmez.</li>
<li><strong>Damga vergisi:</strong> Bedel içeren sözleşmelerde (ör. satış vaadi) bedel üzerinden binde 9,48.</li>
</ul>

<h2>2026 tutarları</h2>
<table>
<thead><tr><th>İşlem</th><th>Harç</th></tr></thead>
<tbody>
<tr><td>Araç satışı ve devri</td><td>Satış bedelinin binde 2'si, en az 1.000 TL</td></tr>
<tr><td>Bedel içeren sözleşme (satış vaadi vb.)</td><td>Her imza için binde 1,13; toplam 1.526,20 TL ile 786.596,80 TL arasında</td></tr>
<tr><td>Vekâletname</td><td>İmza başına 307,90 TL</td></tr>
<tr><td>Bedel içermeyen belgede imza onayı</td><td>İmza başına 233,80 TL</td></tr>
<tr><td>Onaylı suret</td><td>Sayfa başına 37,80 TL</td></tr>
<tr><td>İhtarname, ihbarname</td><td>Tebliğ edilecek nüsha başına 411,60 TL*</td></tr>
</tbody>
</table>
<p>* İhtarname harcı: Harçlar Kanunu Genel Tebliği (Seri No: 98, Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer) ekindeki (2) sayılı tarifenin II-2 sırası, "her nevi tebliğ … ihbar, ihtar ve protestolardan muhataba tebliğ edilecek beher nüsha" için 2026 tutarı 411,60 TL'dir.</p>
<p>Taşınmaz satış sözleşmesini noter düzenlediğinde ücret farklıdır: satış değerinin binde 1'i, en az 500 TL en çok 4.000 TL. Başka noter ücreti alınmaz; tapu harcı ve döner sermaye ücreti ayrıca ödenir.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Araç satışı:</strong> 750.000 TL'lik bir otomobil, satış sözleşmesi tek sayfa.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Harç</td><td>750.000 × binde 2</td><td>1.500,00 TL</td></tr>
<tr><td>Noter ücreti</td><td>1.500,00 × %30</td><td>450,00 TL</td></tr>
<tr><td>Yazı ücreti</td><td>1 sayfa × 80,68</td><td>80,68 TL</td></tr>
<tr><td>Tescil ücreti</td><td>İşlem başına</td><td>25,21 TL</td></tr>
<tr><td>KDV</td><td>(450,00 + 80,68 + 25,21) × %20</td><td>111,18 TL</td></tr>
<tr><td><strong>Toplam</strong></td><td></td><td><strong>2.167,07 TL</strong></td></tr>
</tbody>
</table>
<p><strong>Vekâletname:</strong> tek kişinin verdiği, tek sayfalık vekâletnamede harç 307,90 TL, noter ücreti 92,37 TL, yazı ücreti 80,68 TL ve KDV 34,61 TL'dir; toplam 515,56 TL olur.</p>
<p><strong>Satış vaadi sözleşmesi:</strong> 3.000.000 TL bedelli, iki imzalı ve dört sayfalık bir sözleşmede harç 3.000.000 × binde 1,13 × 2 = 6.780,00 TL, noter ücreti 2.034,00 TL, yazı ücreti 322,72 TL, KDV 471,34 TL ve damga vergisi 3.000.000 × binde 9,48 = 28.440,00 TL'dir. Toplam 38.048,06 TL.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sayfa sayısı, noterin yazdığı belgenin tüm nüshalarındaki sayfaların toplamıdır (asıl, dairede kalan, taraflara verilen örnekler). Kesin sayıyı noterlik söyler.</li>
<li>Vekâletnamede ve araç satışında damga vergisi ayrıca alınabilir; araç bu işlemlerde damga vergisini hesaplamaz.</li>
<li>Noterlik dairesi dışında yapılan işlemlerde gerekli yol giderleri ve yol ödeneği (2026'da her iş için günlük 319,60 TL); mahkeme, sulh ceza hâkimliği veya Cumhuriyet başsavcılığının istediği evrak aslının fiziken teslimi gerektiğinde ise 26.08.2026 tarihli değişiklikle her bir teslim görevi için en çok 750 TL yol masrafı; çeviri gereken belgelerde çevirme ücreti (sayfa başına 667,67 TL) eklenir.</li>
<li>Tarife tutarları her yıl yeniden belirlenir. 2026 harç tutarları Harçlar Kanunu Genel Tebliği (Seri No: 98) ile %18,95 artırılmıştır. 01.01.2027'den itibaren 2027 tarifeleri uygulanır; yayımlanana kadar sayfa 2026 tutarlarını gösterir.</li>
<li>Gayrimenkul satışındaki tapu harcı için <a href="/araclar/tapu-harci-hesaplama">tapu harcı hesaplamasını</a>, sözleşmelerdeki damga vergisi için <a href="/araclar/damga-vergisi-hesaplama">damga vergisi hesaplamasını</a> kullanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1512&amp;MevzuatTur=1&amp;MevzuatTertip=5">1512 sayılı Noterlik Kanunu</a> md. 112 ve 2026 Yılı Noterlik Ücret Tarifesi (Adalet Bakanlığı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251230.htm">RG 30.12.2025/33123</a>; md. 11 değişikliği <a href="https://www.resmigazete.gov.tr/eskiler/2026/08/20260826.htm">RG 26.08.2026/33352</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a>'na bağlı (2) sayılı tarife (araç satışı harcı 7566 sayılı Kanunla yeniden düzenlenmiştir) ve Harçlar Kanunu Genel Tebliği (Seri No: 98, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025/33124</a> 5. mük.); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>'na ekli (1) sayılı tablo; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a>. Tutarlar son kontrol tarihi 01.12.2026 itibarıyla 2026 tarifelerine göre yazılmıştır; 2027 tarifeleri 01.01.2027'de yürürlüğe girdiğinde güncelleme gerekir. Kesin tutar noterliğin düzenlediği makbuzdadır.</p>
HTML,
    'rapor-parasi-hesaplama' => <<<'HTML'
<h2>Rapor parası nedir?</h2>
<p>Sigortalı çalışan hastalık, iş kazası, meslek hastalığı ya da doğum nedeniyle istirahat raporu aldığında çalışamadığı günler için SGK'dan <strong>geçici iş göremezlik ödeneği</strong> alır. Halk arasında bu ödemeye rapor parası denir. Ödenek 5510 sayılı Kanun'un 18. maddesine dayanır ve SGK doğrudan çalışana öder. İşveren rapor günleri için ücret ödemek zorunda değildir; toplu iş sözleşmesi ya da iş sözleşmesi aksini öngörebilir.</p>

<h2>Hangi durumda kaçıncı günden ödenir?</h2>
<ul>
<li><strong>İş kazası ve meslek hastalığı:</strong> prim gün şartı yoktur. Raporun ilk gününden itibaren her gün için ödenir.</li>
<li><strong>Hastalık:</strong> iş göremezliğin başladığı tarihten önceki 1 yılda en az <strong>90 gün</strong> kısa vadeli sigorta primi bildirilmiş olmalıdır. Ödenek raporun <strong>3. gününden</strong> başlar.</li>
<li><strong>Analık:</strong> doğumdan önceki 1 yılda en az 90 gün prim şartıyla ödenir. Süre doğumdan önce 8 hafta, doğumdan sonra 16 hafta olmak üzere toplam 24 haftadır (168 gün). Çoğul gebelikte doğum öncesine 2 hafta eklenir (182 gün). Hekim onayıyla doğuma daha yakın bir tarihe kadar çalışılırsa çalışılan süre doğum sonrasına eklenir; toplam gün değişmez.</li>
</ul>

<h2>Nasıl hesaplanır?</h2>
<ol>
<li><strong>Günlük kazanç:</strong> raporun başladığı tarihten önceki 12 aydaki prime esas kazançların toplamı, bu kazançlara ait prim gün sayısına bölünür. 7537 sayılı Kanun ile 21.12.2024'ten itibaren son 3 ay yerine son 12 ay esas alınır.</li>
<li><strong>Sınırlar:</strong> günlük kazanç, günlük prime esas kazanç alt sınırından (2026'da 33.030 / 30 = 1.101,00 TL) az, üst sınırından (297.270 / 30 = 9.909,00 TL) fazla olamaz. Son 12 ayda 180 günden az prim bildirilmişse günlük kazanç alt sınırın iki katını (2.202,00 TL) geçemez.</li>
<li><strong>Oran:</strong> yatarak tedavide günlük kazancın yarısı, ayakta tedavide ve analıkta üçte ikisi ödenir.</li>
</ol>
<p><code>Rapor parası = günlük kazanç × 1/2 × yatarak gün + günlük kazanç × 2/3 × ayakta gün</code></p>
<p>2026'da günlük ödenek ayakta tedavide en az 734,00 TL, en çok 6.606,00 TL; yatarak tedavide en az 550,50 TL, en çok 4.954,50 TL'dir.</p>

<h2>Örnek hesaplama</h2>
<p>Son 12 ayda 360 gün çalışmış ve toplam 540.000 TL prime esas kazancı olan bir çalışanın günlük kazancı 540.000 / 360 = 1.500,00 TL'dir.</p>
<table>
<thead><tr><th>Durum</th><th>Hesap</th><th>Rapor parası</th></tr></thead>
<tbody>
<tr><td>Hastalık, 10 gün ayakta</td><td>(10 − 2) × 1.000,00</td><td>8.000,00 TL</td></tr>
<tr><td>Hastalık, 5 gün yatarak + 10 gün ayakta (rapor yatarakla başlıyor)</td><td>3 × 750,00 + 10 × 1.000,00</td><td>12.250,00 TL</td></tr>
<tr><td>İş kazası, 10 gün ayakta</td><td>10 × 1.000,00</td><td>10.000,00 TL</td></tr>
<tr><td>Analık, tekil gebelik</td><td>168 × 1.000,00</td><td>168.000,00 TL</td></tr>
</tbody>
</table>
<p>Aynı kazanç 150 prim gününe ait olsaydı (450.000 TL / 150 gün = 3.000 TL) 180 gün kuralı nedeniyle günlük kazanç 2.202,00 TL ile sınırlanır ve ayakta tedavide günlük ödenek 1.468,00 TL olurdu.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kazanç olarak SGK hizmet dökümündeki prime esas kazançları girin. Prim, ikramiye gibi ödemeler hesaba girmişse günlük kazanç, ücretin ücret alınan güne bölünmesiyle bulunan tutarın %50 fazlasını aşamaz (md. 17). Araç bu sınırı ayrıca kontrol etmez.</li>
<li>Kesintisiz uzatma raporunda ilk 2 gün yeniden düşülmez, uzatma günlerinin tamamı ödenir. Araç her hesapta ilk 2 günü düştüğünden uzatma raporunu ayrı hesaplıyorsanız sonuca 2 günlük ödeneği ekleyin.</li>
<li>Rapor süresince işyerinde çalışılmamış olmalıdır. İşveren, raporlu günleri e-Bildirge'de "çalışılmadığına dair bildirim" ile onaylar. Onay verilmeden ödeme yapılmaz.</li>
<li>Ödenek GVK md. 25/6 uyarınca gelir vergisinden istisnadır. Araç kesinti hesaplamaz ve brüt tutarı gösterir.</li>
<li>İşveren rapor süresinde ücret ödüyorsa SGK ödeneği ile ücret arasındaki fark toplu iş sözleşmesindeki hükme göre belirlenir. Bazı sözleşmelerde ilk 2 günün ücretinin işverence ödenmesi öngörülür.</li>
</ul>

<p>Çalışılan günlerin ücretinden yapılan kesintiler için <a href="/araclar/maas-hesaplama">brütten nete maaş hesaplama</a> aracına bakabilirsiniz. Analık izninin tarihleri ve doğum parası için <a href="/araclar/dogum-izni-hesaplama">doğum izni hesaplama</a> aracı kullanılabilir.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 15, 16, 17 (7537 sayılı Kanun md. 25 ile değişik birinci fıkra, yürürlük 21.12.2024), md. 18 (doğum sonrası 16 hafta) ve md. 82; SGK 2025/3 sayılı Genelge; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 25/6. Alt ve üst sınırlar sitenin ortak 2026 parametrelerinden (brüt asgari ücret 33.030 TL, tavan katsayısı 9) türetilir; asgari ücretin dayanağı Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>). Kaynak: mevzuat.gov.tr güncel 5510 sayılı Kanun metni. Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'reeskont-hesaplama' => <<<'HTML'
<h2>Reeskont nedir?</h2>
<p>Vadesi bilanço gününden sonra olan bir senedin nominal değeri, vade tarihine kadar işleyecek faizi de içerir. Reeskont, bu faizi ayırıp senedi değerleme gününün değerine indirmektir. Vergi Usul Kanunu'na göre vadesi gelmemiş alacak senetleri (md. 281) ve borç senetleri (md. 285) değerleme gününün kıymetine irca edilebilir. Reeskont isteğe bağlıdır; ancak alacak senetlerini reeskonta tabi tutan mükellef borç senetlerini de aynı şekilde değerlemek zorundadır (md. 285 son fıkra).</p>
<p>Senette faiz oranı açıkça yazılıysa bu oran, yazılı değilse Türkiye Cumhuriyet Merkez Bankası'nın resmî iskonto haddi uygulanır. Uygulamada bu, TCMB'nin "reeskont işlemlerinde uygulanan iskonto oranı"dır. Araçta avans faiz oranı da seçilebilir; ancak vergide kanundaki oran iskonto haddidir.</p>

<h2>Formüller</h2>
<table>
<thead><tr><th>Yöntem</th><th>Formül</th><th>Kullanım</th></tr></thead>
<tbody>
<tr><td>Dış iskonto</td><td><code>R = A × n × t / 36.000</code></td><td>Faiz nominal değer üzerinden hesaplanır; uygulamada en yaygın yöntemdir.</td></tr>
<tr><td>İç iskonto</td><td><code>R = A × n × t / (36.000 + n × t)</code></td><td>Faiz senedin peşin değeri üzerinden hesaplanır; sonuç dış iskontodan düşüktür.</td></tr>
</tbody>
</table>
<p>A senedin nominal değeri, n yıllık iskonto oranı (%), t değerleme günü ile vade tarihi arasındaki gün sayısıdır. 365 gün esası seçilirse 36.000 yerine 36.500 kullanılır. Gün sayısı vade tarihinden değerleme günü çıkarılarak bulunur; 31.12.2026 değerlemesinde 15.03.2027 vadeli senet için t = 74 gündür.</p>

<h2>Örnek hesaplama</h2>
<p>Portföyde 15.03.2027 vadeli, 250.000 TL nominal değerli, faiz oranı yazılı olmayan bir alacak senedi var; değerleme günü 31.12.2026. Örnekte, hazırlandığı sırada yürürlükte olan %38,75 TCMB reeskont oranı (20.12.2025'ten itibaren) kullanılmıştır; bugün yürürlükteki oran: %{{reeskont:oran}} ({{reeskont:baslangic}} tarihinden beri).</p>
<ul>
<li><strong>Dış iskonto:</strong> 250.000 × 38,75 × 74 / 36.000 = <strong>19.913,19 TL</strong>; senedin değerlenmiş değeri 230.086,81 TL.</li>
<li><strong>İç iskonto:</strong> 250.000 × 38,75 × 74 / (36.000 + 38,75 × 74) = 716.875.000 / 38.867,5 = <strong>18.444,07 TL</strong>; değerlenmiş değer 231.555,93 TL.</li>
<li>Aynı senet 365 gün esasıyla dış iskontoya tabi tutulursa reeskont 19.640,41 TL olur.</li>
</ul>
<p>İşletmenin 28.02.2027 vadeli 180.000 TL'lik bir borç senedi de varsa (t = 59 gün), dış iskontoyla borç senedi reeskontu 180.000 × 38,75 × 59 / 36.000 = 11.431,25 TL'dir. Alacak senetlerini reeskont eden işletme bunu da kaydetmek zorundadır.</p>

<h2>Muhasebe kaydı</h2>
<table>
<thead><tr><th>Senet türü</th><th>Değerleme günü</th><th>İzleyen dönem başı (ters kayıt)</th></tr></thead>
<tbody>
<tr><td>Alacak senedi</td><td>657 Reeskont Faiz Giderleri (B) / 122 Alacak Senetleri Reeskontu (A)</td><td>122 Alacak Senetleri Reeskontu (B) / 647 Reeskont Faiz Gelirleri (A)</td></tr>
<tr><td>Borç senedi</td><td>322 Borç Senetleri Reeskontu (B) / 647 Reeskont Faiz Gelirleri (A)</td><td>657 Reeskont Faiz Giderleri (B) / 322 Borç Senetleri Reeskontu (A)</td></tr>
</tbody>
</table>
<p>122 ve 322 düzenleyici (bilançoda senet hesabını azaltan) hesaplardır. Örnekte 19.913,19 TL'lik alacak reeskontu 657 hesaba gider, 11.431,25 TL'lik borç reeskontu 647 hesaba gelir yazılır; dönem sonucuna net etki 8.481,94 TL gider olur. Değerleme gününü izleyen gün (31 Aralık değerlemesinde 1 Ocak, geçici dönemde ör. 30 Haziran değerlemesinde 1 Temmuz) yapılan ters kayıtla, faiz unsuru senedin tahsil veya ödendiği döneme aktarılır. Vadesi değerleme gününden itibaren bir yılı aşan senetlerin reeskontu uzun vadeli düzenleyici hesaplarda (222 ve 422) izlenir; araç bu kısmı sonuçta ayrıca belirtir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Reeskont yalnızca <strong>senede bağlı</strong> alacak ve borçlara uygulanır; senetsiz cari hesap alacakları VUK'a göre reeskonta konu olmaz.</li>
<li>Vadesi değerleme gününde veya daha önce dolmuş senetler reeskont edilmez; araç bu durumda uyarı verir.</li>
<li>Değerleme gününde yürürlükteki oran kullanılır; araç girdiğiniz tarihte geçerli oranı tablodan seçer, tablonun güncelliğini sonuç notundaki tarihten kontrol edin.</li>
<li>Döviz cinsinden senetler önce değerleme günü kuruyla TL'ye çevrilir (VUK md. 280); kur farkı için <a href="/araclar/kur-farki-hesaplama">kur farkı hesaplama</a> aracını kullanabilirsiniz. Faiz oranı yazılı olmayan döviz senetlerinde VUK md. 280/3 değerleme gününde geçerli Londra Bankalar Arası Faiz Oranının (LIBOR) esas alınacağını belirtir; LIBOR'un yayımı sona erdiğinden yerine kullanılacak referans oranı ayrıca değerlendirin.</li>
<li>Reeskont geçici vergi dönem sonlarında da aynı hesapla uygulanabilir.</li>
<li>Tek bir senedin faizini farklı oranlarla görmek için <a href="/araclar/faiz-hesaplama">basit ve bileşik faiz hesaplama</a> aracından yararlanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 281 (alacakların değerlemesi, alacak senetlerinin değerleme gününün kıymetine ircası), md. 285 (borçların değerlemesi, borç senetlerinde zorunlu reeskont) ve md. 280 (yabancı paralar); Muhasebe Sistemi Uygulama Genel Tebliği tek düzen hesap planı (122, 322, 647, 657 hesaplar). Oranlar: TCMB "Reeskont ve Avans Faiz Oranları" tablosu; güncel oran ve 2019'dan bu yana tüm değişiklikler <a href="/oranlar/reeskont-ve-avans-faiz-orani">reeskont ve avans faiz oranı</a> sayfasındadır.</p>
HTML,
    'resmi-tatil-mesaisi-hesaplama' => <<<'HTML'
<h2>Resmî tatilde çalışınca ne ödenir?</h2>
<p>Ulusal bayram ve genel tatil günleri 2429 sayılı Kanun'da sayılır: 1 Ocak, 23 Nisan, 1 Mayıs, 19 Mayıs, 15 Temmuz, 30 Ağustos, 29 Ekim (28 Ekim öğleden sonra), Ramazan Bayramı ile Kurban Bayramı ve bunların arifeleri (öğleden sonra). İş Kanunu'nun 47. maddesine göre işçi bu günlerde çalışmazsa o günün ücreti hiçbir iş karşılığı olmadan ödenir. Tatil yapmayıp çalışırsa, aylık ücretine ek olarak <strong>çalıştığı her gün için bir günlük ücret daha</strong> alır. Uygulamada bu ödemeye "bayram mesaisi" ya da "genel tatil ücreti" denir.</p>
<p>Aylık ücretlide tatil günü ücreti maaşın içinde ödendiği için bordroya yalnız bu ilave günlük ücret eklenir; çalışılan tatil günü için toplam iki günlük ücret alınmış olur. Araç bu ek kalemi hesaplar.</p>

<h2>Formül</h2>
<ol>
<li><strong>Günlük ücret:</strong> aylık brüt ücret / 30.</li>
<li><strong>Gün değeri:</strong> tam gün tatil için 1. Arife günleri ve 28 Ekim saat 13.00'ten sonra tatil olduğundan bu günlerde öğleden sonra çalışılması yarım gün (0,5) sayılır.</li>
<li><strong>Kısmi çalışma:</strong> tatil gününde yalnızca birkaç saat çalışıldıysa saat ücreti (günlük ücret / 7,5) × çalışılan saat esas alınır.</li>
<li><strong>Brüt ek ücret:</strong> <code>günlük ücret × gün sayısı + saat ücreti × kısmi saat</code>.</li>
</ol>
<p>Ek ücret, ödendiği ayın ücretine eklenir. SGK işçi payı (%14) ve işsizlik sigortası işçi payı (%1) kesilir. Gelir vergisi o ayın kümülatif matrahına göre bulunur. Damga vergisi binde 7,59'dur. Asgari ücret istisnası ayda bir kez uygulanır. Araç bu yüzden o ayın bordrosunu ek ücretli ve ek ücretsiz iki kez hesaplar; fark, ek ücretin kesintisidir.</p>

<h2>Örnek hesaplama</h2>
<p>Aylık brüt ücreti 45.000 TL olan bir çalışan Mayıs 2026'da 1 Mayıs, 19 Mayıs, Kurban Bayramı arifesinin öğleden sonrası (26 Mayıs) ve bayramın 1. ve 2. günlerinde (27–28 Mayıs) çalışmıştır. Yıl başından beri her ay aynı ücreti almıştır.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Günlük ücret (45.000 / 30)</td><td>1.500,00 TL</td></tr>
<tr><td>Gün sayısı (4 tam gün + 1 arife yarım gün)</td><td>4,5 gün</td></tr>
<tr><td><strong>Brüt ek ücret</strong> (1.500 × 4,5)</td><td><strong>6.750,00 TL</strong></td></tr>
<tr><td>SGK işçi payı (%14)</td><td>945,00 TL</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>67,50 TL</td></tr>
<tr><td>Gelir vergisi (5.737,50 × %20; Nisan sonu kümülatif matrah 153.000 TL, Mayıs maaşıyla 191.250 TL)</td><td>1.147,50 TL</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>51,23 TL</td></tr>
<tr><td><strong>Yaklaşık net ek ücret</strong></td><td><strong>4.538,77 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı çalışan 29 Ekim'de yalnızca 4 saat çalışmış olsaydı ek ücret 200 TL saat ücreti × 4 = 800,00 TL brüt olurdu.</p>

<h2>2026 yılı resmî tatilleri</h2>
<p>Araçtaki gün listesi sitenin beyanname takviminde ve iş günü hesabında kullanılan tatil verisinden gelir. Dinî bayram tarihleri Diyanet İşleri Başkanlığı takvimine dayanır. 2026'da Ramazan Bayramı 20–22 Mart (arife 19 Mart), Kurban Bayramı 27–30 Mayıs (arife 26 Mayıs) tarihlerindedir. Hafta sonuna denk gelen tatiller de listededir (ör. 30 Ağustos 2026 Pazar).</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tatil gününde çalışma yapılıp yapılmayacağı toplu iş sözleşmesi ya da iş sözleşmesiyle kararlaştırılır. Sözleşmede hüküm yoksa işçinin onayı gerekir (4857 md. 44).</li>
<li>Tatil günü haftalık 45 saati aşan çalışma ayrıca fazla çalışma ücretine konu olabilir. Bunu <a href="/araclar/fazla-mesai-hesaplama">fazla mesai hesaplama</a> aracıyla ayrıca hesaplayın.</li>
<li>Genel tatil Pazar gününe, yani hafta tatiline denk geldiğinde hangi ücretin ödeneceği uyuşmazlık konusu olabilir. Toplu iş sözleşmesinde daha yüksek ödeme (örneğin iki ya da üç günlük ücret) öngörülmüşse lehe olan hüküm uygulanır. Bu durumda brüt tutarı sözleşmeye göre ayarlayın.</li>
<li>Kısmi çalışmanın saat esasıyla ödenmesi yaygın uygulamadır. Sözleşmede yarım gün ya da tam gün ödeme öngörülmüşse ona göre gün olarak işaretleyin.</li>
<li>Net tutar yaklaşıktır. Gerçek kesinti, bordrodaki diğer ödemelere (ikramiye, fazla mesai, yan haklar) ve ayın kümülatif matrahına göre değişir. Kümülatif matrahı biliyorsanız gelişmiş ayarlara girin.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 44 (genel tatillerde çalışma) ve md. 47 (genel tatil ücreti); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun</a> md. 1 ve 2; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80 ve 82; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> md. 49; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18, 61 ve 103; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (1) sayılı tablo IV-1-b. Kesinti oranları ve tarifeler diğer bordro araçlarıyla aynı güncel değerlerdir (2026: brüt asgari ücret 33.030 TL, SGK tavanı 297.270 TL). Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'saatlik-ucret-hesaplama' => <<<'HTML'
<h2>Saatlik ücret nasıl hesaplanır?</h2>
<p>Aylık ücret, hafta tatili dahil ayın 30 gününü karşılar (4857 sayılı İş Kanunu md. 46, 49). Haftalık en çok 45 saatlik normal çalışma (md. 63) haftanın 6 iş gününe bölündüğünde günlük çalışma 7,5 saat olur. Bu yüzden aylık ücret <strong>30 × 7,5 = 225</strong> saate bölünür.</p>
<p>225 sayısı kanunda yazmaz; Yargıtay 9. Hukuk Dairesi kararlarında aylık ücretin 225'e, günlük ücretin 7,5'e bölünmesi yerleşik uygulamadır. Saat ücretiyle çalışan işçinin hafta tatili ücreti de saat ücretinin 7,5 katıdır (md. 49/3).</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Sonuç</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Günlük ücret</td><td>Aylık ücret ÷ 30</td></tr>
<tr><td>Saatlik ücret</td><td>Aylık ücret ÷ 225 (haftalık 45 saat)</td></tr>
<tr><td>Haftalık ücret</td><td>Günlük ücret × 7</td></tr>
<tr><td>Aylık bölen (farklı haftalık süre)</td><td>225 × haftalık saat ÷ 45 (37,5 saatte 187,5; 30 saatte 150)</td></tr>
<tr><td>Saat ücretinden aylık</td><td>Saatlik ücret × aylık bölen</td></tr>
</tbody>
</table>
<p>Ara bölmeler yuvarlanmaz; sonuçlar kuruşa yuvarlanır.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Asgari ücret (2026):</strong> 33.030 TL brüt ücretin günlük karşılığı 33.030 ÷ 30 = <strong>1.101,00 TL</strong>, saatlik karşılığı 33.030 ÷ 225 = <strong>146,80 TL</strong>'dir. Net asgari ücret 28.075,50 TL'nin saatlik karşılığı 124,78 TL'dir.</p>
<p><strong>Brüt 45.000 TL:</strong> Günlük 1.500,00 TL, saatlik 200,00 TL, haftalık 10.500,00 TL. Ocak ayında kesintiler sonrası net ücret 36.632,98 TL olduğundan net saatlik ücret 36.632,98 ÷ 225 = <strong>162,81 TL</strong> olur.</p>
<p><strong>Yer altı maden işçisi:</strong> Haftalık süre 37,5 saat, günlük 6,25 saattir; bölen 6,25 × 30 = 187,5. Brüt 60.000 TL ücretin saatlik karşılığı 320,00 TL, günlük karşılığı 2.000,00 TL'dir.</p>
<p><strong>Ters yön:</strong> Saat ücreti 250 TL olan tam süreli işçinin aylık karşılığı 250 × 225 = 56.250,00 TL'dir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Ayı 4 haftaya bölmek:</strong> aylık ücret 4 × 45 = 180 saate bölünürse saatlik ücret olduğundan yüksek çıkar; aylık ücret hafta tatillerini de karşılar.</li>
<li><strong>Net saatlik ücreti sabit sanmak:</strong> gelir vergisi kümülatif matrahla ilerlediği için net ücret ve net saatlik ücret yıl içinde aydan aya değişir. Araç Ocak ayı netini ve yıllık ortalamayı ayrı gösterir.</li>
<li><strong>Fazla çalışmayı haftalık süreye eklemek:</strong> haftalık 45 saati aşan süre fazla çalışmadır ve %50 zamlı ödenir; bunun için <a href="/araclar/fazla-mesai-hesaplama">fazla mesai hesaplama</a> aracını kullanın.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 46 (hafta tatili ücreti), 49 (ücretin ödenmesi; saat ücretlide tatil ücreti saat ücretinin 7,5 katı) ve 63 (haftalık en çok 45 saat; yer altı maden işlerinde 37,5 saat); Yargıtay 9. HD 2025/3595 E., 2025/4600 K. Net saatlik ücretteki kesintiler 2026 asgari ücretiyle (Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>)) ve 2026 gelir vergisi tarifesiyle (332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>)) hesaplanır. Sözleşme ya da toplu iş sözleşmesi farklı bir bölen öngörebilir. Kısmi süreli çalışmada bölen haftalık süreye göre orantılanır; SGK prim günü toplam saatin 7,5'e bölünmesiyle bulunur.</p>
<p>Brütten nete ayrıntılı bordro için <a href="/araclar/maas-hesaplama">maaş hesaplama</a>, netten brüte için <a href="/araclar/netten-brute-maas-hesaplama">netten brüte maaş hesaplama</a>, asgari ücret tutarları için <a href="/araclar/asgari-ucret-hesaplama">asgari ücret hesaplama</a>, bayram çalışması için <a href="/araclar/resmi-tatil-mesaisi-hesaplama">resmî tatil mesaisi hesaplama</a>, zammın enflasyon karşısındaki reel değişimi için <a href="/araclar/enflasyon-hesaplama">enflasyon hesaplama</a> araçlarına bakabilirsiniz.</p>
<p>Hesaplama bilgilendirme amaçlıdır.</p>
HTML,
    'sahis-sirketi-nasil-kurulur' => <<<'HTML'
<p>Şahıs şirketi (şahıs işletmesi) kurmak için işe başladığınız tarihten itibaren 10 gün içinde vergi dairesine işe başlama bildiriminde bulunursunuz. Bildirimi Dijital Vergi Dairesi, e-Devlet ya da vergi dairesinden kendiniz veya mali müşaviriniz yapabilir. Ardından faaliyetinize göre esnaf siciline ya da ticaret siciline kaydolur, gerekiyorsa belediyeden işyeri ruhsatı alırsınız. Bağ-Kur sigortalılığı vergi mükellefiyetiyle birlikte kendiliğinden başlar.</p>
<h2>Kısa cevap</h2>
<ol>
<li><strong>Faaliyeti ve adresi netleştirin:</strong> ne iş yapacağınızı, nerede çalışacağınızı ve işyeri kirası ödeyip ödemeyeceğinizi belirleyin.</li>
<li><strong>Vergilendirme türünü seçin:</strong> basit usul, işletme defteri ya da bilanço esası. Büyükşehirlerde bazı işlerde basit usul artık seçilemiyor.</li>
<li><strong>İşe başlama bildirimini 10 gün içinde yapın</strong> (VUK md. 168). Vergi dairesi yoklama yapabilir; mükellefiyet açılınca vergi levhanız düzenlenir.</li>
<li><strong>Sicile ve odaya kaydolun:</strong> esnafsanız 30 gün içinde esnaf siciline ve esnaf odasına, tacirseniz 15 gün içinde ticaret siciline ve ticaret ya da sanayi odasına.</li>
<li><strong>Belediyeden işyeri açma ve çalışma ruhsatı alın</strong> (faaliyetiniz ruhsata tabiyse).</li>
<li><strong>Bağ-Kur, e-Tebligat ve fatura düzenini kurun:</strong> Bağ-Kur primini aylık ödeyin; gerçek usuldeyseniz 15 gün içinde e-Tebligat sistemine dahil olun. 1 Ocak 2027'den itibaren tüm faturalarınızı e-Arşiv olarak düzenlersiniz.</li>
</ol>
<h2>Şahıs şirketi (şahıs işletmesi) nedir?</h2>
<p>Günlük dilde "şahıs şirketi" denen yapı, hukuken bir gerçek kişinin kendi adına işlettiği <strong>şahıs işletmesidir</strong> (ferdi işletme). Ayrı bir tüzel kişiliği yoktur: işletmenin borçlarından sahibi bütün malvarlığıyla sorumludur, vergiyi de işletme değil sahibi gelir vergisi mükellefi olarak öder. Ticaret siciline kaydolan gerçek kişi tacirin ticaret unvanı, kısaltılmadan yazılan adı ve soyadıdır (TTK md. 41); işin türünü gösteren ekler bu ada eklenebilir.</p>
<p>Türk Ticaret Kanunu'nda "şahıs şirketi" terimi ayrıca kollektif ve komandit şirketleri ifade eder. Bu rehber, tek bir gerçek kişinin açtığı işletmeyi anlatır. Ortaklı işte adi ortaklık ya da sermaye şirketi gündeme gelir. Limited şirket için <a href="/rehber/limited-sirket-nasil-kurulur">limited şirket nasıl kurulur</a> rehberine bakabilirsiniz.</p>
<h2>Önce karar verin: esnaf mısınız, tacir mi?</h2>
<p>Hangi sicile ve hangi odaya kaydolacağınızı bu ayrım belirler. İnternette sık görülen "her işletme ticaret odasına kaydolmak zorundadır" bilgisi doğru değildir.</p>
<h3>Esnaf ve sanatkâr</h3>
<p>Ekonomik faaliyeti sermayesinden çok bedenî çalışmasına dayanan ve geliri kararnamedeki sınırı aşmayan kişi esnaftır (TTK md. 15; 5362 sayılı Kanun md. 3). Uygulamada basit usulde vergilendirilenler, hadleri aşmayan işletme defteri mükellefleri ve kazançtan muaf esnaf bu gruba girer. Esnaf, çalışmaya başladığı tarihten itibaren <strong>30 gün</strong> içinde esnaf siciline tescil ettirilir ve kayıt Sicil Gazetesinde ilan edilir (5362 md. 68). Sicil kaydı olmadan odaya kayıt yapılmaz.</p>
<h3>Tacir</h3>
<p>Esnaf işletmesi sınırını aşan, gelir sağlamayı hedefleyen, devamlı ve bağımsız faaliyet ticari işletmedir; bunu işleten gerçek kişi tacirdir (TTK md. 11–12). Tacir, işletmenin açıldığı günden itibaren <strong>15 gün</strong> içinde işletme merkezinin bulunduğu ticaret siciline tescil ve ilan ettirir (TTK md. 40/1). 2007/12362 sayılı Karara göre bilanço esasına göre defter tutanlar tacir sayılır.</p>
<h3>İkisine birden kaydolunmaz</h3>
<p>Esnaf odasına kayıtlı olan kişi ticaret veya sanayi odasına, ticaret veya sanayi odasına kayıtlı olan kişi esnaf odasına kaydedilemez (5362 md. 6). Ayrımda esas alınan Bakanlar Kurulu'nun 2007/12362 sayılı Kararı, meslek kolu listesini ve VUK'taki defter tutma hadlerine bağlı ölçüleri birlikte kullanır. Sınırda kalan işlerde odayı ilgili odadan teyit edin.</p>
<h2>Vergilendirme türü: basit usul, işletme defteri, bilanço</h2>
<p>Şahıs işletmesinin kazancı üç yoldan biriyle vergilendirilir. Seçim yalnız vergi tutarını değil; KDV, kira stopajı, e-Tebligat ve defter yükümlülüklerini de değiştirir.</p>
<table>
<thead><tr><th>Usul</th><th>2026 sınırları</th><th>Temel sonuç</th></tr></thead>
<tbody>
<tr><td>Basit usul</td><td>Yıllık alım 1.200.000 TL veya satış 1.900.000 TL; diğer işlerde hasılat 600.000 TL; ikisi birlikte 1.200.000 TL. Yıllık kira büyükşehirde 99.000 TL, diğer yerlerde 60.000 TL'yi aşmamalı</td><td>Kazanç gelir vergisinden müstesna (GVK mük. md. 20/A); teslim ve hizmetler KDV'den müstesna (KDVK md. 17/4-a)</td></tr>
<tr><td>İşletme defteri (2. sınıf)</td><td>Bilanço hadlerinin altında kalanlar</td><td>Kazanç gelir vergisi tarifesiyle vergilenir; KDV, geçici vergi, kira stopajı</td></tr>
<tr><td>Bilanço (1. sınıf)</td><td>Yıllık alım 2.500.000 TL veya satış 3.500.000 TL; diğer işlerde hasılat 1.200.000 TL; birlikte hesapta 2.500.000 TL (VUK md. 177)</td><td>Bilanço esasında defter; kâğıt fatura 1.1.2026'dan beri yok</td></tr>
</tbody>
</table>
<p>Yeni işe başlayan, birinci veya ikinci sınıfa ayrılıncaya kadar işletme hesabı esasında defter tutabilir (VUK md. 178). Basit usul şartlarını taşıyan biri yazılı talepte bulunarak gerçek usulü seçebilir. Basit usule dönebilmek için arka arkaya iki yılın iş hacminin basit usul hadlerinin altında kalması ve yazılı talepte bulunması gerekir. Basit usul şartını yıl içinde kaybeden mükellef, izleyen yılın başından itibaren gerçek usule geçer (GVK md. 46). Yıllık alış, satış ya da hasılatınıza göre işletme hesabında mı bilanço esasında mı kalacağınızı <a href="/araclar/defter-tutma-usulu-tespiti">defter tutma usulü tespiti</a> aracıyla kontrol edebilirsiniz.</p>
<h3>Basit usulün genel şartları</h3>
<ul>
<li>İşte bilfiil (bizzat) çalışmak,</li>
<li>Kira sınırını aşmamak (kira ödenmiyorsa emsal kira bedeli dikkate alınır),</li>
<li>Ticari, zirai veya mesleki faaliyet nedeniyle gerçek usulde gelir vergisi mükellefi olmamak; yeni başlayanlarda işe başlama tarihindeki durum esas alınır (GVK md. 47–48).</li>
</ul>
<h3>Basit usulden yararlanamayan işler</h3>
<p>GVK md. 51'e göre kollektif şirket ortakları, komandite ortaklar, ikrazatçılar, sarraf ve kuyumcular, inşaat taahhüdü işleri, sigorta prodüktörleri, ilan ve reklam işleri, gayrimenkul ve gemi alım-satımı, tavassut (aracılık), maden ve taş ocağı işletmeciliği ile şehirlerarası taşımacılık yapanlar basit usulden yararlanamaz. Cumhurbaşkanı da iş gruplarını ve yerleri belirleyerek kapsamı daraltabilir.</p>
<h3>Büyükşehirlerde yeni kural (1 Ocak 2026)</h3>
<p>10380 sayılı Cumhurbaşkanı Kararı (RG 9.9.2025) ve 10679 sayılı Karar (RG 11.12.2025) ile basit usulün kapsamı büyükşehirlerde daraltıldı. Gelir İdaresi'nin 100 No.lu Gelir Vergisi Sirküleri ve uzman kuruluşların özetlerine göre, 1.1.2026'dan itibaren büyükşehir belediyesi bulunan illerde <strong>nüfusu 30.000'i aşan ilçelerde</strong> şu işler basit usulde vergilendirilmez:</p>
<ul>
<li>emtia (mal) imalatı,</li>
<li>emtia alım-satımı (işyeri açmadan gezici olarak ya da pazarda yapılan perakende satış hariç),</li>
<li>inşaat işleri,</li>
<li>motorlu taşıt bakım ve onarımı,</li>
<li>lokanta ve benzeri yerler, eğlence ve dinlenme yerleri,</li>
<li>şehir içi yolcu taşımacılığı.</li>
</ul>
<p>Kural yeni işe başlayanlara da uygulanır; bu ilçelerde mahalleye dönüşen ve nüfusu 2.000'i geçmeyen eski köy ve beldeler (şehir içi yolcu taşımacılığı hariç) kapsam dışında bırakılmıştır. Nüfus, önceki yılın son günü itibarıyla TÜİK'in yayımladığı son veriye göre belirlenir. İlçenizin ve faaliyetinizin durumunu <a href="/araclar/esnaf-muafiyeti-kontrol">esnaf muafiyeti ve basit usul kontrolü</a> aracıyla görebilir, kesin sonucu vergi dairenizden teyit edebilirsiniz.</p>
<h3>Kazançtan muaf esnaf</h3>
<p>Gezici satış, evde üretim ve 50 kW'a kadar çatı tipi güneş enerjisi gibi GVK md. 9'da sayılan işler gelir vergisinden muaf tutulabilir; muafiyet belgesini vergi dairesinden alabilirsiniz. Evden internet üzerinden satışta (md. 9/10) vergi dairesinden Esnaf Vergi Muafiyeti Belgesi almak ve bir bankada ticari hesap açmak zorunludur. Banka tahsilatlardan %4 (işçi çalıştırılıyorsa %2) gelir vergisi keser; 2026 hasılat sınırı 1.900.000 TL'dir. Esnaf siciline kayıtlı muaf esnaf kural olarak Bağ-Kur'lu olur; aylık net geliri asgari ücretin altında kaldığını belgeleyen muaf esnaf ise sigortalı sayılmaz (5510 md. 4/1-b, 6/1-k).</p>
<h2>Adım adım açılış</h2>
<ol>
<li><strong>İşyeri ve kira sözleşmesi.</strong> İşyerini kiralayacaksanız sözleşmeyi işletme adına değil kendi adınıza yaparsınız. Gerçek usulde (işletme defteri veya bilanço) şahıs işletmesi, ödediği işyeri kirasından %20 stopaj keser ve muhtasar beyannameyle öder (GVK md. 94). Basit usulde stopaj yapılmaz; kirayı mal sahibi kendisi beyan eder. Stopajlı kira tutarlarını <a href="/araclar/kira-stopaji-hesaplama">kira stopajı hesaplama</a> aracıyla bulabilirsiniz. Yalnız yer kiralamak veya tesisat yapmak tek başına "işe başlama" sayılmaz (VUK md. 154).</li>
<li><strong>İşe başlama bildirimi.</strong> İşyeri açtığınız, sicile ya da meslek odasına kaydolduğunuz veya basit usulde işle fiilen uğraşmaya başladığınız tarih işe başlama sayılır. Bu tarihten itibaren <strong>10 gün</strong> içinde bildirimi yapın (VUK md. 153, 154, 168). Kanallar: Dijital Vergi Dairesi, e-Devlet'teki "Gerçek Kişiler İçin Vergi Dairelerince Mükellefiyet Tesis Edilmesi (İşe Başlama Bildirim Talebi)" hizmeti, vergi dairesine şahsen başvuru ya da posta. Bildirimi kendiniz, avukatınız veya 3568 sayılı Kanun kapsamındaki bir meslek mensubu (mali müşavir) yapabilir. Bağlı olacağınız vergi dairesinin kodunu <a href="/araclar/vergi-dairesi-kodlari">vergi dairesi kodları</a> sayfasında bulabilirsiniz.</li>
<li><strong>Yoklama ve vergi levhası.</strong> Vergi dairesi yoklamayı her zaman, önceden haber vermeden yapabilir; sonuç yoklama fişine yazılır (VUK md. 127–131). Bu yüzden işyeri bildirilen adreste faaliyete hazır olmalıdır. Mükellefiyet açıldıktan sonra işe başlama tarihinizi gösteren vergi levhası düzenlenir.</li>
<li><strong>Sicil ve oda kaydı.</strong> Esnaf siciline 30, ticaret siciline 15 gün içinde kaydolunur. Gerçek kişi tacirin imzası kamu kurumlarının veri tabanlarından elektronik olarak alınır (TTK md. 40/2). Bu nedenle ticaret sicili için notere imza beyannamesi yaptırmak kural olarak gerekmez. Ticaret sicili harçları tüm Türkiye'de aynıdır: 2026'da gerçek kişi tescil harcı 5.466,10 TL, sicil tasdiknamesi harcı 895,80 TL'dir (Harçlar Kanunu (1) sayılı tarife C). İlan ve oda ücretleriyle tahmini toplamı <a href="/araclar/sirket-kurulus-masrafi-hesaplama">şirket kuruluş masrafı hesaplama</a> aracıyla bulabilirsiniz. Esnaf sicili ücretleri ile oda aidatı odaya göre değişir; güncel tutarı ilgili odadan öğrenin.</li>
<li><strong>İşyeri açma ve çalışma ruhsatı.</strong> Sıhhi işyerleri için belediyeye (yetkili idareye) başvuru ve beyan formuyla başvurulur; işyeri kriterlere uygunsa ruhsat <strong>aynı gün</strong> verilir. İdare, ruhsat tarihinden itibaren en geç 1 ay içinde işyerini kontrol eder. Eksiklik varsa bir defaya mahsus 15 gün süre verilir; giderilmezse ruhsat iptal edilir. Yönetmelikteki belgeler dışında belge istenemez, ruhsat işyerinde asılı tutulur (İşyeri Açma ve Çalışma Ruhsatlarına İlişkin Yönetmelik md. 11–13). Harç ve ek şartları belediyenizden öğrenin.</li>
<li><strong>Bağ-Kur.</strong> Ticari kazanç nedeniyle basit veya gerçek usulde gelir vergisi mükellefi olan herkes 4/b (Bağ-Kur) sigortalısıdır. Sigortalılık vergi mükellefiyetinin başladığı tarihte kendiliğinden başlar; vergi dairesi bilgiyi SGK'ya iletir, ayrıca başvurmanız gerekmez (5510 md. 4, 7, 8).</li>
<li><strong>e-Tebligat.</strong> Gerçek usulde vergilendirilen ticari kazanç mükellefleri, işe başlamayı izleyen <strong>15 gün</strong> içinde e-Tebligat sistemine dahil olmak zorundadır. Başvuru Dijital Vergi Dairesi'nden ya da vergi dairesine form vererek yapılır. Sisteme gelen tebligat, ulaştığı günü izleyen 5. günün sonunda yapılmış sayılır (VUK md. 107/A; 596 Sıra No.lu VUK Genel Tebliği). Basit usul ve muaf esnaf için zorunluluk yoktur, isterlerse katılabilirler.</li>
<li><strong>Defter ve fatura.</strong> Kanuna göre tasdike tabi defterler işe başlamadan önce tasdik ettirilir (VUK md. 221). Defter sistemini ve tasdiki işe başlarken vergi dairenizle ya da mali müşavirinizle netleştirin. Basit usul dahil tüm şahıs işletmeleri fatura düzenlemek ve almak zorundadır (VUK md. 232). 2027'den itibaren faturaların tamamı e-Arşiv olacağından ücretsiz GİB e-Arşiv Portal başvurusu için <a href="/rehber/e-arsiv-portal-basvurusu">e-Arşiv Portal başvurusu</a> rehberine bakın. Perakende satış yapacaksanız ödeme kaydedici cihaz yükümlülüğünüzü vergi dairesinden öğrenin.</li>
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
<p>Bağ-Kur primi, prime esas kazancın %35,75'idir: malullük, yaşlılık ve ölüm sigortası %21, kısa vadeli sigorta kolları %2,25, genel sağlık sigortası %12,5. Primini süresinde ödeyen ve prim borcu bulunmayan sigortalı için oranın 5 puanı Hazine'den karşılanır ve oran %30,75'e iner (5510 md. 81). Prime esas kazanç en az asgari ücret, en çok bunun 9 katıdır (md. 82).</p>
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
<p>İlk kez işe başlayan genç girişimcinin Bağ-Kur primini bir yıl süreyle Hazine'nin karşıladığı düzenleme (5510 md. 81/1-k), 19.12.2025 tarihli Resmî Gazete'de yayımlanan 7566 sayılı Kanunun 23. maddesiyle yürürlükten kaldırıldı. Bugün işe başlayan genç girişimci Bağ-Kur primini ilk aydan itibaren kendisi öder; internette hâlâ "Bağ-Kur'u 1 yıl devlet öder" yazan içerikler eskimiştir. Kaldırılmadan önce desteğe hak kazanmış olanların kalan süresine ilişkin uygulamayı SGK'dan teyit edin. Aşağıdaki gelir vergisi istisnası ise sürüyor.</p>
<h3>Sigortalı (4/a) çalışırken şahıs şirketi açmak</h3>
<p>Bir işverene bağlı çalışırken aynı anda vergi mükellefi olursanız hem 4/a hem 4/b şartları oluşur. Bu durumda <strong>4/a sigortalılığı esas alınır</strong> ve kural olarak ayrıca Bağ-Kur primi ödenmez (5510 md. 53). Yazılı talep halinde 4/b primi de ödenebilir. Vergi mükellefiyeti ise her durumda doğar; beyanname yükümlülükleri aynen devam eder.</p>
<h2>Genç girişimci kazanç istisnası</h2>
<p>GVK mükerrer md. 20 kapsamında genç girişimciler, faaliyete başladıkları takvim yılından itibaren <strong>3 vergilendirme dönemi</strong> boyunca ticari kazançlarının gelir vergisi tarifesinin ikinci dilimindeki tutara kadar olan kısmı için vergi ödemez. Bu tutar 2026 için <strong>400.000 TL</strong>'dir; 2027 tutarı 2027 gelir vergisi tarifesi yayımlandığında belli olacaktır. Şartlar:</p>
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
<tr><td>KDV</td><td>Teslim ve hizmetler KDV'den müstesna</td><td>KDV beyannamesi</td></tr>
<tr><td>Muhtasar</td><td>Kira stopajı yapılmaz</td><td>Kira stopajı ve ücret ödemeleri için; 10 ve daha az işçi çalıştıranlar bildirimle üçer aylık verebilir (GVK md. 98); ücret ödenen aylarda beyannamenin nasıl verileceğini vergi dairenizden teyit edin</td></tr>
<tr><td>e-Tebligat</td><td>Zorunlu değil</td><td>Zorunlu (işe başlamayı izleyen 15 gün)</td></tr>
<tr><td>Fatura</td><td colspan="2">1.1.2027'den itibaren tüm faturalar e-Arşiv; hasılat eşiğini aşanlar e-Fatura</td></tr>
</tbody>
</table>
<p>Son günler tatil ve idari uzatmalarla kayabileceğinden kesin tarihler için <a href="/beyanname-takvimi">beyanname ve ödeme takvimine</a> bakın. Hesaplamalarda <a href="/araclar/gecici-vergi-hesaplama">geçici vergi hesaplama</a> ve <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> araçları, aylık beyannamede ödenecek ya da devreden KDV için <a href="/araclar/kdv-beyannamesi-hesaplama">KDV beyannamesi hesaplama</a> aracı yardımcı olur.</p>
<h2>2027'de neler değişiyor?</h2>
<ul>
<li><strong>Kâğıt fatura bitiyor:</strong> İşletme defteri ve basit usulde 1.1.2026–31.12.2026 tarihli faturalarda vergiler dahil 3.000 TL'ye kadar kâğıt fatura kullanılabilir. <strong>1.1.2027 ve sonrası</strong> tarihli faturaların tamamı tutarı ne olursa olsun e-Arşiv olarak düzenlenir (509 ve 589 Sıra No.lu VUK Genel Tebliğleri). Ayrıntılar <a href="/rehber/kagit-fatura-kalkiyor-2027">kâğıt fatura 2027</a> rehberinde.</li>
<li><strong>YN ÖKC ile e-Arşiv:</strong> 598 Sıra No.lu VUK Genel Tebliği'ne göre e-Arşiv uygulamasına dahil olmayanlar 1.1.2027'den itibaren faturalarını e-Belge düzenleme izni olan yeni nesil ödeme kaydedici cihaz (YN ÖKC), güvenli mobil ödeme ve elektronik belge yönetim sistemi ya da taksi mali cihazı üzerinden e-Arşiv olarak düzenleyebilecek; "bilgi fişi" tanımı ve bilgi fişinin e-Belge yerine kullanılabildiği haller kaldırıldı. Yazar kasa fişi kalkmıyor; ayrıntılar <a href="/rehber/bilgi-fisi-kalkiyor-2027">bilgi fişi 2027</a> rehberinde.</li>
<li><strong>Hadler artacak:</strong> 2027'de uygulanacak yeniden değerleme oranı (2026 yılı için) %27,83 olarak belirlendi. Basit usul ve bilanço hadleri, 2027 için Aralık sonunda yayımlanacak tebliğlerle güncellenecek. Bu rehberdeki tutarlar 2026 tutarlarıdır.</li>
<li><strong>Bağ-Kur ve genç girişimci tutarı:</strong> Bağ-Kur primi 2027 asgari ücretine, genç girişimci istisnası 2027 gelir vergisi tarifesinin ikinci dilimine göre değişecek.</li>
</ul>
<h2>İlk yıl masrafları</h2>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th><th>Not</th></tr></thead>
<tbody>
<tr><td>Bağ-Kur primi</td><td>2026'da en az 10.156,73 TL/ay (indirimli)</td><td>4/a sigortalıysanız kural olarak ödenmez</td></tr>
<tr><td>Muhasebe hizmeti</td><td>Sözleşmeye göre</td><td>Asgari ücret tarifesi için <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a></td></tr>
<tr><td>Ticaret siciline kayıt (tacir)</td><td>5.466,10 TL tescil harcı + 895,80 TL sicil tasdiknamesi harcı</td><td>Harçlar Kanunu (1) sayılı tarife C, 2026; tüm Türkiye'de aynı</td></tr>
<tr><td>TTSG ticarete başlama ilanı</td><td>708 TL</td><td>İstanbul Ticaret Odası 2026 tablosuna göre; işi bırakma (terk) ilanı ücretsizdir (5174 sayılı Kanun md. 10)</td></tr>
<tr><td>Oda kayıt ücreti ve aidat</td><td>Odaya göre değişir</td><td>Ticaret odasında kayıt ücreti brüt asgari ücretin %10'u ile %50'si arasındadır (5174 sayılı Kanun md. 24/2; 2026'da 3.303–16.515 TL). İstanbul Ticaret Odası 2026 tablosuna göre ilan gideri 250 TL. Esnaf sicili ve esnaf odası ücretlerini odanızdan öğrenin</td></tr>
<tr><td>İşyeri ruhsatı</td><td>Belediyeye göre değişir</td><td>Ruhsata tabi işlerde</td></tr>
<tr><td>e-Arşiv fatura</td><td>GİB portalı ücretsiz</td><td>Özel entegratör tercih edilirse ücretli</td></tr>
<tr><td>Ödeme kaydedici cihaz</td><td>Sağlayıcıya göre</td><td>Perakende satış yapanlarda</td></tr>
</tbody>
</table>
<p>Sermaye koyma zorunluluğu yoktur. İşyeri kirası, demirbaş ve araç giderleri ayrıca planlanmalıdır; demirbaşlar için <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a>, gelir-gider dengesi için <a href="/araclar/basabas-noktasi-hesaplama">başabaş noktası hesaplama</a> araçlarından yararlanabilirsiniz. İşçi çalıştıracaksanız toplam maliyeti <a href="/araclar/isveren-maliyeti-hesaplama">işveren maliyeti hesaplama</a> aracıyla görebilirsiniz.</p>
<h2>KOSGEB desteği</h2>
<p>KOSGEB Girişimci Destek Programı Yönergesi'ne (Rev. 16, 06.11.2026) göre iş kurma desteğine başvurmak için önce Geleneksel Girişimci Eğitimi tamamlanır ve başvuru işletmenin kuruluşundan itibaren 1 yıl içinde yapılır. Şahıs işletmesinde kuruluş tarihi, vergi levhasındaki işe başlama tarihidir. Son 3 yılda başka bir işletmeye sahip olmamak ya da bir şirkette %25 veya daha fazla ortaklık bulunmamak gibi şartlar da aranır. 5 Ekim 2026'dan itibaren sabit tutarlı kuruluş desteği ve personel gideri desteği kaldırılmıştır. Girişimcisi genç, kadın, engelli, gazi ya da birinci derece şehit yakını olan işletmeler, 24 aylık destek süresince satış şartıyla toplam 8 brüt asgari ücrete kadar geri ödemesiz performans desteği alabilir. Güncel şartları başvurudan önce KOSGEB'den kontrol edin.</p>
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
<p>Kâr arttıkça gelir vergisinin üst dilimleri devreye girer ve şirketleşme değerlendirilebilir. Ayrıntılar <a href="/rehber/limited-sirket-nasil-kurulur">limited şirket nasıl kurulur</a> rehberinde; kurumlar vergisi tarafını <a href="/araclar/kurumlar-vergisi-hesaplama">kurumlar vergisi hesaplama</a> aracıyla karşılaştırabilirsiniz. İki yapının toplam vergi yükünü yan yana görmek için <a href="/araclar/sahis-limited-karsilastirma">şahıs mı limited mi vergi yükü karşılaştırma</a> aracını kullanın.</p>
<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Bildirimi geciktirmek:</strong> 10 günlük süre kaçarsa vergi cezası riski doğar ve genç girişimci istisnası için gereken "kanuni süresinde bildirim" şartı kaybedilir. Ceza tutarları için <a href="/araclar/vergi-cezasi-hesaplama">vergi cezası hesaplama</a> aracına bakabilirsiniz.</li>
<li><strong>Büyükşehirde basit usule güvenmek:</strong> Nüfusu 30.000'i aşan ilçelerde imalat, alım-satım ve lokanta gibi işler 2026'dan beri gerçek usulde. Kira sözleşmesini imzalamadan önce kontrol edin.</li>
<li><strong>Eski genç girişimci bilgisi:</strong> Bağ-Kur desteği kaldırıldı; gelir vergisi istisna tutarı da artık sabit değil, tarifenin ikinci dilimine bağlı (2026: 400.000 TL).</li>
<li><strong>Her işletmenin ticaret odasına kaydolduğunu sanmak:</strong> Esnaf esnaf odasına kaydolur; iki odaya birden kayıt yapılamaz.</li>
<li><strong>2027'de kâğıt fatura koçanıyla devam etmek:</strong> 1.1.2027'den sonra kâğıt fatura düzenlenemez; e-Arşiv'e geçişi önceden tamamlayın.</li>
<li><strong>Gerçek usulde kira stopajını unutmak:</strong> İşletme defteri veya bilanço esasındaysanız işyeri kirasından stopaj kesip muhtasarla ödemek sizin sorumluluğunuzdadır.</li>
<li><strong>e-Tebligat'ı geciktirmek:</strong> Gerçek usulde 15 günlük süre vardır. Sisteme gelen tebligat okunmasa da 5. günün sonunda yapılmış sayılır.</li>
</ul>
<h2>İşi bırakma (kapanış)</h2>
<p>İşi bıraktığınızda bunu olay tarihinden itibaren <strong>1 ay</strong> içinde vergi dairesine bildirirsiniz; adres veya faaliyet değişiklikleri için de aynı süre geçerlidir (VUK md. 160, 168). Bağ-Kur sigortalılığı faaliyetin sona erdiği tarihte, muaf esnafta ise esnaf sicil kaydının silindiği tarihte biter (5510 md. 9). Esnaf sicilindeki değişiklikler de 30 gün içinde bildirilir (5362 md. 68). Ticaret siciline kayıtlıysanız kayıt silme (terkin) harcı 2026'da 1.053,00 TL'dir; işin bırakılmasına ilişkin ilan TTSG'de ücretsiz yayımlanır (5174 md. 10). Kapanıştan önce prim ve vergi borçlarını kontrol edin; gecikmiş borçlar için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> aracı kullanılabilir.</p>
<h2>Sık sorulan sorular</h2>
<h3>İşe başlama bildirimi kaç gün içinde yapılır?</h3>
<p>İşe başlama tarihinden itibaren 10 gün içinde (VUK md. 168). İşyeri açmak, sicile ya da meslek odasına kaydolmak veya basit usulde işle fiilen uğraşmaya başlamak işe başlama sayılır.</p>
<h3>Şahıs şirketi açmak için mali müşavir şart mı?</h3>
<p>Bildirimi kişi kendisi de yapabilir; kanun avukat ve mali müşavirlere de bu yetkiyi tanır. Ancak gerçek usulde defter tutma, KDV, muhtasar ve geçici vergi beyannameleri düzenli takip gerektirdiğinden çoğu işletme bir mali müşavirle çalışır.</p>
<h3>SGK'lı çalışırken şahıs şirketi açarsam Bağ-Kur primi öder miyim?</h3>
<p>Aynı anda 4/a ve 4/b kapsamına girerseniz 4/a sigortalılığı esas alınır ve kural olarak Bağ-Kur primi ödemezsiniz (5510 md. 53). Vergi mükellefiyetiniz ve beyanname yükümlülükleriniz ise devam eder.</p>
<h3>Bağ-Kur ne zaman başlar, ayrıca başvuru gerekir mi?</h3>
<p>Bağ-Kur, vergi mükellefiyetinin başladığı tarihte kendiliğinden başlar; ayrıca başvuru gerekmez. Muaf esnafta başlangıç tarihi esnaf siciline kayıt tarihidir.</p>
<h3>Genç girişimci desteği devam ediyor mu?</h3>
<p>Gelir vergisi istisnası devam ediyor: 29 yaşını doldurmamış ve ilk kez mükellef olan girişimci, 3 yıl boyunca kazancının 2026 için 400.000 TL'lik kısmı için vergi ödemez. Bir yıllık Bağ-Kur prim desteği ise 7566 sayılı Kanunla kaldırıldı.</p>
<h3>Basit usulden kimler yararlanamaz?</h3>
<p>GVK md. 51'de sayılan iş kolları (kuyumculuk, inşaat taahhüdü, aracılık, şehirlerarası taşımacılık vb.) ve 1.1.2026'dan itibaren büyükşehirlerde nüfusu 30.000'i aşan ilçelerde imalat, alım-satım, inşaat, taşıt bakım-onarım, lokanta, eğlence yeri ve şehir içi yolcu taşımacılığı yapanlar. Kira ve hasılat sınırlarını aşanlar da yararlanamaz.</p>
<h3>Esnaf odasına mı ticaret odasına mı kaydolmalıyım?</h3>
<p>Basit usulde vergilendirilenler, hadleri aşmayan işletme defteri mükellefleri ve muaf esnaf esnaf odasına; bilanço esasındakiler ve esnaf ölçülerini aşanlar ticaret veya sanayi odasına kaydolur. İki odaya birden kayıt yapılamaz.</p>
<h3>Şahıs şirketi 2027'de kâğıt fatura kesebilir mi?</h3>
<p>Hayır. İşletme defteri ve basit usulde vergiler dahil 3.000 TL'ye kadar kâğıt fatura yalnız 1.1.2026–31.12.2026 tarihli faturalarda kullanılabilir; 1.1.2027 ve sonrası tarihli faturaların tamamı e-Arşiv olarak düzenlenir.</p>
<h3>Şahıs şirketi e-Fatura'ya geçmek zorunda mı?</h3>
<p>Brüt satış hasılatı bir yılda 3 milyon TL'ye (internet satışı ve gayrimenkul ya da taşıt alım-satımı ve kiralamasında 500 bin TL'ye) ulaşırsa izleyen yılın 1 Temmuz'undan itibaren zorunludur. Durumunuzu <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a> aracıyla görebilirsiniz.</p>
<h3>Memur şahıs şirketi açabilir mi?</h3>
<p>Hayır. 657 sayılı Devlet Memurları Kanunu'nun 28. maddesine göre memurlar, Türk Ticaret Kanunu'na göre tacir veya esnaf sayılmalarını gerektirecek bir faaliyette bulunamaz. Eşi bu tür bir faaliyette bulunan memur, durumu 15 gün içinde bağlı olduğu kuruma bildirir.</p>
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
<p>Son kontrol: 01.12.2026. Tutarlar 2026 yılına aittir; 2027 tutarları resmî olarak yayımlandığında güncellenecektir.</p>
HTML,
    'sgk-primi-hesaplama' => <<<'HTML'
<h2>SGK primi nasıl hesaplanır?</h2>
<p>SGK primi, sigortalının o ay için bildirilen prime esas kazancı (PEK) üzerinden hesaplanır. PEK; ücret, prim, ikramiye ve benzeri prime tabi tüm kazançların toplamıdır. Bu tutar, gün sayısıyla orantılı bir alt sınırın altında ve üst sınırın üstünde olamaz. Prim tutarı, PEK'e sigorta kollarının işçi ve işveren oranları uygulanarak bulunur. Araç 4/a kapsamındaki, yani hizmet akdiyle çalışan sigortalılar içindir.</p>
<table>
<thead><tr><th>Adım</th><th>Kural</th></tr></thead>
<tbody>
<tr><td>PEK alt sınırı</td><td><code>brüt asgari ücret / 30 × prim günü</code>. 2026'da günlük 1.101,00 TL, 30 gün için 33.030,00 TL.</td></tr>
<tr><td>PEK üst sınırı</td><td>Alt sınırın 9 katı. 2026'da günlük 9.909,00 TL, 30 gün için 297.270,00 TL.</td></tr>
<tr><td>PEK</td><td>Brüt kazanç alt sınırın altındaysa alt sınır, üst sınırın üstündeyse üst sınır, aradaysa brüt kazancın kendisi.</td></tr>
<tr><td>Primler</td><td>PEK × oran. Her kalem kuruşa yuvarlanır.</td></tr>
</tbody>
</table>

<h2>2026 SGK prim oranları: işçi ve işveren payı (4/a)</h2>
<table>
<thead><tr><th>Sigorta kolu</th><th>İşçi</th><th>İşveren</th><th>Toplam</th></tr></thead>
<tbody>
<tr><td>Malullük, yaşlılık ve ölüm</td><td>%9</td><td>%12</td><td>%21</td></tr>
<tr><td>Genel sağlık sigortası</td><td>%5</td><td>%7,5</td><td>%12,5</td></tr>
<tr><td>Kısa vadeli sigorta kolları</td><td>—</td><td>%2,25</td><td>%2,25</td></tr>
<tr><td>İşsizlik sigortası</td><td>%1</td><td>%2</td><td>%3</td></tr>
<tr><td><strong>Toplam</strong></td><td><strong>%15</strong></td><td><strong>%23,75</strong></td><td><strong>%38,75</strong></td></tr>
</tbody>
</table>
<p>Şartları taşıyan özel sektör işverenlerinde işveren payından Hazine indirimi düşülür: 2026'da imalat sektöründe 5 puan, diğer sektörlerde 2 puan. İşsizlik sigortasında ayrıca PEK'in %1'i kadar devlet payı vardır; işçi ve işveren ödemediği için tabloda yoktur.</p>

<h2>Asgari ücretlinin 30 günlük primi</h2>
<p>PEK 33.030,00 TL. İşçi payı: malullük-yaşlılık-ölüm 2.972,70 TL, genel sağlık 1.651,50 TL, işsizlik 330,30 TL; toplam 4.954,50 TL. İşveren payı teşvik öncesi: malullük-yaşlılık-ölüm 3.963,60 TL, genel sağlık 2.477,25 TL, kısa vadeli sigorta kolları 743,18 TL, işsizlik 660,60 TL; toplam 7.844,63 TL. İmalat dışı işyerinde 2 puanlık Hazine teşviki 660,60 TL düşülünce işverenin ödeyeceği prim 7.184,03 TL, SGK'ya ödenecek toplam prim 12.138,53 TL olur.</p>

<h2>Örnek: 30 gün, 50.000 TL brüt; kim ne kadar prim öder?</h2>
<table>
<thead><tr><th>Kalem</th><th>İşçi</th><th>İşveren</th></tr></thead>
<tbody>
<tr><td>Malullük, yaşlılık ve ölüm (%9 / %12)</td><td>4.500,00</td><td>6.000,00</td></tr>
<tr><td>Genel sağlık (%5 / %7,5)</td><td>2.500,00</td><td>3.750,00</td></tr>
<tr><td>Kısa vadeli sigorta kolları (— / %2,25)</td><td>—</td><td>1.125,00</td></tr>
<tr><td>İşsizlik (%1 / %2)</td><td>500,00</td><td>1.000,00</td></tr>
<tr><td>Toplam (teşvik öncesi)</td><td>7.500,00</td><td>11.875,00</td></tr>
<tr><td>Hazine teşviki: imalat dışı 2 puan / imalat 5 puan</td><td>—</td><td>−1.000,00 / −2.500,00</td></tr>
<tr><td><strong>Ödenecek: imalat dışı / imalat</strong></td><td><strong>7.500,00</strong></td><td><strong>10.875,00 / 9.375,00</strong></td></tr>
</tbody>
</table>
<p>SGK'ya ödenecek toplam prim imalat dışı işyerinde 18.375,00 TL, imalat işyerinde 16.875,00 TL, teşviksiz 19.375,00 TL'dir.</p>

<h2>Eksik günlü ayda prim sınırları</h2>
<p>Alt ve üst sınır gün sayısıyla orantılıdır. 20 gün çalışılan ve 20.000,00 TL brüt ücret ödenen bir ayda alt sınır 1.101,00 × 20 = 22.020,00 TL'dir. Ücret alt sınırın altında kaldığı için primler 22.020,00 TL üzerinden hesaplanır: işçi payı 3.303,00 TL, imalat dışı işyerinde işveren payı 4.789,35 TL. 10 gün için 200.000,00 TL ödenen bir ayda ise üst sınır 99.090,00 TL'dir; aşan 100.910,00 TL için prim alınmaz.</p>
<p>Eksik gün; ücretsiz izin, rapor, devamsızlık ya da ay içinde giriş-çıkıştan doğar ve aylık prim ve hizmet belgesinde nedeniyle birlikte bildirilir. Kısmi süreli çalışanlarda prim günü, ay içinde çalışılan toplam saatin 7,5'e bölünmesiyle bulunur.</p>

<h2>Teşvikten yararlanma şartları</h2>
<ul>
<li>Hazine teşviki; muaccel prim borcu bulunmaması, bildirgelerin ve primlerin süresinde verilmesi ve ödenmesi gibi şartlara bağlıdır. Kamu işyerleri yararlanamaz.</li>
<li>Asgari ücret desteği ve 6111, engelli istihdamı gibi diğer teşvikler bu hesapta yer almaz.</li>
<li>Sosyal güvenlik destek primine tabi çalışan emekliler, çıraklar, stajyerler ve yabancı uyruklu bazı sigortalılar için farklı oranlar uygulanır.</li>
<li>Kendi adına bağımsız çalışanların (4/b, Bağ-Kur) primi farklı kurallara tabidir; bunun için Bağ-Kur primi hesaplama aracını kullanın.</li>
<li>Gelir vergisi, damga vergisi ve net ücret dahil tam bordroyu maaş hesaplama ya da işveren maliyeti hesaplama aracı çıkarır.</li>
</ul>

<p>Kendi adına çalışanların primini <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a>, raporlu günlerde SGK'nın ödediği ödeneği <a href="/araclar/rapor-parasi-hesaplama">rapor parası hesaplama</a> gösterir. Özel bina inşaatı ve ihale işlerinde bildirilmesi gereken en az işçilik tutarı ayrı bir hesaptır: <a href="/araclar/asgari-iscilik-hesaplama">SGK asgari işçilik hesaplama</a>.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 (sigorta kollarına göre prim oranları ve 81/1-ı Hazine indirimi) ve md. 82 (prime esas kazancın alt ve üst sınırları).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49 (işsizlik sigortası primi oranları).</li>
<li>7566 sayılı Kanun: 1 Ocak 2026'dan itibaren malullük, yaşlılık ve ölüm sigortası işveren payının %12'ye çıkması, üst sınırın asgari ücretin 9 katı olması ve imalat dışı sektörlerde Hazine indiriminin 2 puan uygulanması (SGK 2026/1 sayılı Genelge).</li>
</ul>
<p>Alt ve üst sınırı belirleyen 2026 brüt asgari ücreti: Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>).</p>
<p>Oranlar 2026 yılı için 22.11.2026 tarihinde kontrol edilmiştir. Sonuçlar bilgilendirme amaçlıdır; bildirimde işyerinizin SGK kayıtlarını esas alın.</p>
HTML,
    'sgk-taban-tavan' => <<<'HTML'
<p>{{yeniyil:ozet-sgk-2027}} Prime esas kazancın tabanı brüt asgari ücrete, tavanı tabanın 9 katına eşittir; bu yüzden yeni sınırlar asgari ücretle aynı gün belli olur.</p>
<h2>Prime esas kazanç sınırları</h2>
<p>Tablo, hesaplama araçlarının kullandığı değerlerden üretilir; 2027 sınırları asgari ücret yayımlanıp eklenene kadar "Bekleniyor" görünür.</p>
{{tablo:sgk-sinirlar}}
<p>2026 yılında 4/a kapsamındaki sigortalılar için prime esas kazanç alt sınırı (taban) aylık 33.030 TL, üst sınırı (tavan) 297.270 TL'dir.</p>
<h2>Taban ve tavan ne anlama gelir?</h2>
<p>Prime esas kazanç, sigortalının o ay aldığı brüt ücret ve prime tabi diğer ödemelerin toplamıdır ve iki sınır arasında tutulur:</p>
<ul>
<li><strong>Taban:</strong> Kazanç asgari ücretten düşük bildirilemez. Kısmi süreli çalışmalarda ve eksik günlerde sınır, gün sayısına göre (günlük taban × gün) uygulanır.</li>
<li><strong>Tavan:</strong> Tavanı aşan kısım için prim hesaplanmaz. Yüksek ücretlilerde SGK kesintisi tavan tutarı üzerinden yapılır; aşan kısım yalnızca gelir vergisi ve damga vergisine tabi olur.</li>
</ul>
<p>9 kat kuralı 7566 sayılı Kanunla geldi; 2027 tavanı ayrıca ilan edilmez, asgari ücretle birlikte belli olur. Açıklanma takvimi <a href="/oranlar/asgari-ucret">asgari ücret</a> sayfasında.</p>
<h2>Prim oranları</h2>
<p>4/a sigortalılarında SGK ve işsizlik sigortası primi işçi ve işveren payı olarak hesaplanır; oranlar yukarıdaki tablodadır. 7566 sayılı Kanunla 2026'dan itibaren teşviksiz işveren SGK payı %21,75'tir.</p>
<h3>Hazine teşviki</h3>
<p>Prim borcu olmayan ve bildirgelerini süresinde veren işverenler, Hazine'nin karşıladığı prim indiriminden yararlanabilir: 2026'dan itibaren imalat sanayiinde 5 puan, diğer sektörlerde 2 puan. İşveren maliyeti hesabında bu yüzden işyerinin imalat sanayiinde olup olmadığı seçilir; yararlanma koşulları ayrıca kontrol edilmelidir.</p>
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
<li>Yeni yılın Ocak bordrosunda, 2027 asgari ücreti yayımlanmadan önceki yılın tavanıyla kesin hesap yapmak.</li>
</ul>
<h2>Bağ-Kur (4/b) sigortalıları</h2>
<p>Kendi adına çalışan 4/b sigortalıları da aynı alt ve üst sınırlar arasında, kendi seçtikleri bir kazanç üzerinden prim öder. 2026 yılında 4/b prim oranı %35,75'tir; 5 puanlık indirimden yararlananlar için %30,75 olarak uygulanır. Asgari ücret değiştiğinde ödenebilecek en düşük ve en yüksek Bağ-Kur primi de değişir.</p>
<h2>Hesaplama araçları</h2>
<ul>
<li><a href="/araclar/sgk-primi-hesaplama">SGK primi hesaplama</a>: brüt ücrete göre işçi ve işveren paylarını, taban ve tavan kontrolüyle hesaplar.</li>
<li><a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a>: seçilen kazanca göre aylık 4/b primini verir.</li>
<li><a href="/araclar/isveren-maliyeti-hesaplama">İşveren maliyeti hesaplama</a>: Hazine teşviki seçimiyle toplam maliyeti gösterir.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>2027 SGK tavanı ne zaman belli olur?</h3>
<p>2027 brüt asgari ücreti Resmî Gazete'de yayımlandığı gün. Günlük taban brüt asgari ücretin otuzda biri, günlük tavan bunun 9 katı, aylık tavan günlük tavanın 30 katıdır. 2026'da hesap 33.030 / 30 = 1.101,00 TL; 1.101,00 × 9 = 9.909,00 TL; 9.909,00 × 30 = 297.270,00 TL şeklindeydi. 2027 için aynı üç adım yeni asgari ücretle tekrarlanır; ayrıca bir tavan kararı yayımlanmaz.</p>
<h3>SSK tavanı ile SGK tavanı aynı şey mi?</h3>
<p>Evet. 5510 sayılı Kanunla SSK, Bağ-Kur ve Emekli Sandığı sigortalıları tek kanunda toplandı; eski SSK'lılar bugün 4/1-a sigortalısıdır ve "SSK tavanı" diye aranan tutar bu sayfadaki prime esas kazanç üst sınırıdır.</p>
<h3>Tavan ne zamandan beri asgari ücretin 9 katı?</h3>
<p>01.01.2026'dan beri. 7566 sayılı Kanunun 24. maddesi 5510 sayılı Kanun md. 82'deki "7,5" katı "9" olarak değiştirdi ve bu madde 01.01.2026'da yürürlüğe girdi (7566 s.K. md. 38/b). 2017–2025 arasında tavan 7,5 kattı (6761 sayılı Kanun).</p>
<h3>Ay içinde eksik gün varsa tavan nasıl uygulanır?</h3>
<p>Kanun sınırı günlük kazanç üzerinden koyar; ayın tavanı günlük tavanın prim gün sayısıyla çarpımıdır. 2026'da 20 gün çalışılan ayda tavan 9.909,00 × 20 = 198.180,00 TL'dir.</p>
<h2>Kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a>, md. 80/1-d (ücret dışı ödemelerin aktarılması) ve md. 82 (prime esas kazanç sınırları)</li>
<li>7566 sayılı Kanun md. 23 (işveren payı), md. 24 (tavanın 9 kat olması) ve md. 38 (yürürlük) (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>)</li>
<li>Asgari Ücret Tespit Komisyonu Kararı, 2026 yılı tutarları (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>)</li>
</ul>
<p>Son kontrol: 19.12.2026</p>
HTML,
    'sgk-tesvik-hesaplama' => <<<'HTML'
<h2>SGK teşviki nasıl hesaplanır?</h2>
<p>İşveren, her çalışan için prime esas kazanç (PEK) üzerinden işveren SGK payı ve işsizlik sigortası işveren payı öder. Teşvikler bu yükün bir kısmını devletin ya da İşsizlik Sigortası Fonu'nun üstlenmesi demektir. Araç kuralı açık iki desteği hesaplar: 5510 sayılı Kanun md. 81/1-ı kapsamındaki hazine prim indirimi ve 5510 geçici md. 112 kapsamındaki asgari ücret desteği. Şartları çalışana ve işyerine göre değişen diğer teşvikler aşağıda bilgi olarak listelenir.</p>
<h2>Formül</h2>
<ul>
<li><code>PEK = brüt ücret</code>; gün orantılı tabanın (asgari ücret / 30 × gün) altındaysa tabana, tavanın (taban × 9) üstündeyse tavana çekilir.</li>
<li><code>İşveren primi = PEK × işveren SGK oranı + PEK × %2</code> (işveren SGK payı ve işsizlik işveren payı; o yıl yürürlükteki oranlar)</li>
<li><code>Hazine indirimi = PEK × teşvik puanı / 100</code>. 2026'da imalat sektöründe (NACE C) 5 puan, diğer sektörlerde 2 puandır.</li>
<li><code>Asgari ücret desteği = günlük destek × prim günü</code>; 2026'da günlük 42,33 TL, 30 gün için 1.269,90 TL. İşyerinde desteklenen toplam gün, 2025'in aynı ayında günlük PEK'i 1.300 TL (toplu iş sözleşmesi kapsamındaki işyerlerinde 2.600 TL) ve altında bildirilen sigortalıların gün sayısını aşamaz.</li>
<li><code>Teşvik sonrası işveren primi = işveren primi − hazine indirimi − asgari ücret desteği</code></li>
</ul>
<h2>Örnek hesaplama</h2>
<p>Asgari ücretle (33.030,00 TL brüt, günlük PEK 1.101,00 TL), 30 gün çalışan 10 kişilik bir işyerinde 2026 için teşvik tutarları:</p>
<table>
<thead><tr><th>Kalem</th><th>İmalat dışı (2 puan)</th><th>İmalat (5 puan)</th></tr></thead>
<tbody>
<tr><td>Hazine indirimi, kişi başı</td><td>33.030,00 × %2 = 660,60 TL</td><td>33.030,00 × %5 = 1.651,50 TL</td></tr>
<tr><td>Hazine indirimi, 10 kişi</td><td>6.606,00 TL</td><td>16.515,00 TL</td></tr>
<tr><td>Asgari ücret desteği, 10 kişi</td><td>12.699,00 TL</td><td>12.699,00 TL</td></tr>
<tr><td>Aylık toplam teşvik</td><td><strong>19.305,00 TL</strong></td><td><strong>29.214,00 TL</strong></td></tr>
</tbody>
</table>
<p>Teşvik sonrası işveren primi, toplam işveren priminden teşvik düşülerek bulunur; araç işveren primini o yılın işveren SGK ve işsizlik oranlarıyla hesaplar. Örnek, işyerinin 2025'in aynı ayında da 10 kişiyi 30'ar gün günlük 1.300 TL ve altı PEK ile bildirdiğini varsayar.</p>
<h2>Bilgi olarak: diğer işveren teşvikleri</h2>
<p>Aşağıdakiler araçta hesaplanmaz; şartları çalışanın yaşına, işsizlik süresine, kayıtlı olduğu listelere ve işyerinin önceki istihdamına göre değişir.</p>
<ul>
<li><strong>4447 sayılı Kanun geçici md. 10 (6111 teşviki):</strong> genç ve kadın istihdamında, ilave istihdam şartıyla işveren SGK payının tamamı, 12 ile 54 ay arasında değişen sürelerle İşsizlik Sigortası Fonu'ndan karşılanır. Hazine indirimiyle birlikte uygulanmaz. Madde, 7599 sayılı Kanunun 3. maddesiyle (Resmî Gazete 10.12.2026, sayı 33456) 31.12.2028'e kadar uygulanır; Cumhurbaşkanı bu süreyi 31.12.2029'a kadar uzatabilir. Daha önce süre 10769 sayılı Cumhurbaşkanı Kararıyla (Resmî Gazete 25.12.2025) 31.12.2026'ya uzatılmıştı.</li>
<li><strong>Engelli çalışan teşviki (5510 md. 81 ve 4857 md. 30):</strong> kontenjan dahilinde çalıştırılan engelli sigortalıların işveren payı Hazine tarafından karşılanır.</li>
<li><strong>Ar-Ge ve tasarım merkezleri (5746 sayılı Kanun):</strong> Ar-Ge personelinin işveren payının yarısı Hazine tarafından karşılanır.</li>
<li><strong>Yatırım teşvik belgesi kapsamındaki sigorta primi desteği:</strong> belgede yazan ilave istihdam için, bölgeye ve süreye göre işveren payı desteklenir.</li>
<li><strong>İşbaşı eğitim programı ve mesleki eğitim sonrası istihdam:</strong> İŞKUR programlarından gelenler için ek süreler ve destekler söz konusu olabilir.</li>
</ul>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Teşvik için kural olarak SGK'ya vadesi geçmiş prim borcu olmamalı, aylık prim ve hizmet belgeleri süresinde verilmeli, kayıt dışı sigortalı çalıştırılmamalıdır.</li>
<li>Aynı çalışan için birden fazla teşvikin şartı sağlanıyorsa genellikle yalnız biri uygulanır; işveren en avantajlısını seçer.</li>
<li>Asgari ücret desteği özel sektör işverenlerine verilir; kamu idareleri yararlanamaz. Destekli gün sayısı 2025'in aynı ayında günlük PEK'i 1.300 TL (TİS'te 2.600 TL) ve altında bildirilenlerin prim gün sayısıyla sınırlıdır ve 2026'daki sigortalı sayısı 2025'te en az sigortalı bildirilen ayın altına düşerse destek uygulanmaz. Araç bu sınırları hesaba katmaz.</li>
<li>İmalattaki 5 puan (5510 geçici md. 108) ve asgari ücret desteği 31.12.2026'ya kadar uygulanır. Cumhurbaşkanı imalattaki 5 puanı 31.12.2027'ye kadar uzatabilir; uzatma kararı yayımlanmazsa 01.01.2027'den itibaren imalatta da 2 puan uygulanır. Asgari ücret desteğinin 2027'de sürmesi için kanun gerekir. Araç, hesap dönemi 31.12.2026'dan sonraysa asgari ücret desteğini sıfır alır.</li>
<li>Sektör puanı, SGK sisteminde işyerinin NACE koduna göre otomatik belirlenir; NACE değişikliği izleyen aydan itibaren uygulanır.</li>
</ul>
<p>Teşvik sonrası toplam personel maliyeti için <a href="/araclar/isveren-maliyeti-hesaplama">işveren maliyeti hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81/1-ı (prim indirimi; 7566 sayılı Kanunla 2026'da imalat dışı 2 puan, imalatta geçici md. 108 uyarınca 5 puan — SGK 2026/1 Genelgesi, 06.01.2026), geçici md. 112 (asgari ücret desteği; 7573 sayılı Kanun md. 8 — SGK 2026/8 Genelgesi, 05.03.2026: günlük 42,33 TL; gün sınırının hesabında 2025 aynı ayındaki günlük PEK eşiği 1.300 TL / TİS'li işyerinde 2.600 TL), md. 82 (prime esas kazanç alt ve üst sınırı) ve <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> geçici md. 10 (7599 sayılı Kanun md. 3 ile 31.12.2028'e kadar). Kaynaklar: SGK genelgeleri (alomaliye.com yayımı), mevzuat.gov.tr, Resmî Gazete; kaynak ve kontrol tarihi 15.12.2026.</p>
HTML,
    'sirket-kurulus-masrafi-hesaplama' => <<<'HTML'
<h2>Şirket kuruluş masrafı nasıl hesaplanır?</h2>
<p>Ticaret siciline yapılan her tescilde ödenen tutar üç parçadan oluşur. Birincisi <strong>ticaret sicili harçlarıdır</strong>: 492 sayılı Harçlar Kanunu'na ekli (1) sayılı tarifenin C bölümünde yer alır, tutarları her yıl Harçlar Kanunu Genel Tebliği ile ilan edilir ve tüm Türkiye'de aynıdır. İkincisi <strong>Türkiye Ticaret Sicili Gazetesi (TTSG) ilan ücretidir</strong>: ilanın kelime sayısıyla birim fiyatın çarpımıdır. Üçüncüsü <strong>odanın hizmet ücretleridir</strong>: kuruluş tasdik, defter tasdik, ilan gideri gibi kalemler her odanın kendi tarifesine göre değişir. Limited ve anonim şirket kuruluşunda ve sermaye artırımında bunlara sermayenin on binde dördü olan <strong>Rekabet Kurumu payı</strong> eklenir.</p>
<p>Anonim, limited şirket ve kooperatiflerin kuruluşu, sermaye artırımı ve pay devri işlemleri Harçlar Kanunu md. 123/2 uyarınca harçtan müstesnadır. 50.000 TL sermayeli limited şirket kuruluşunda tescil harcı ödenmez; masrafın çoğu ilan ve oda ücretidir. Şahıs işletmesi, kollektif ve adi komandit şirket ise kuruluş harcını öder.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap (2026)</th></tr></thead>
<tbody>
<tr><td>Tescil harcı (kuruluş, şube, merkez nakli)</td><td>Gerçek kişi ve kooperatif 5.466,10 TL; kollektif ve komandit 15.688,40 TL; limited ve anonim 35.354,50 TL (kuruluşta limited, anonim ve kooperatif istisna)</td></tr>
<tr><td>Değişiklik ve temsilci harcı</td><td>2.707,50 / 3.881,60 / 8.598,80 TL; temsilci harcı kişi başına</td></tr>
<tr><td>Kayıt silme (terkin) harcı</td><td>1.053,00 / 1.526,20 / 2.707,50 TL</td></tr>
<tr><td>Sicil tasdiknamesi</td><td>895,80 TL (kuruluş, şube açılışı, merkez nakli)</td></tr>
<tr><td>TTSG ilanı</td><td>kelime sayısı × birim fiyat; şirket kuruluşu 2,48 TL, diğer şirket ilanları 5,53 TL, kooperatif kuruluşu 1,78 TL, diğer kooperatif ilanları 2,85 TL; gerçek kişi ticarete başlama 708 TL maktu</td></tr>
<tr><td>Rekabet Kurumu payı</td><td>sermaye (artırımda artan kısım) × 4 / 10.000</td></tr>
<tr><td>Oda ücretleri (İstanbul)</td><td>kuruluş tasdik 2.160 TL + defter tasdik 2.760 TL (limited, anonim, kooperatif kuruluşu); sermaye artırımı ve pay devri 3.440 TL; her işlemde ilan gideri 250 TL; huzurda imza beyannamesi kişi başı 1.720 TL</td></tr>
</tbody>
</table>
<p>Harç ve belge harcı tutarları Resmî Gazete'de yayımlanan tebliğden alınmıştır. TTSG kelime ücretleri ve oda ücretleri İstanbul Ticaret Odası'nın 2026 tablosuna dayanır; TTSG tarifesi ülke genelinde tek olsa da birim fiyatlar Gazete'nin kendi tarifesinden ayrıca doğrulanamamıştır. Güncel tablonun tamamı <a href="/oranlar/ticaret-sicili-harclari">ticaret sicili harçları</a> sayfasındadır.</p>

<h2>Örnek hesaplama</h2>
<p><strong>İstanbul'da limited şirket kuruluşu:</strong> 50.000 TL sermaye, 1.500 kelimelik kuruluş ilanı. Harç alınmaz. TTSG ilanı 1.500 × 2,48 = 3.720 TL, defter tasdik 2.760 TL, kuruluş tasdik 2.160 TL, ilan gideri 250 TL, Rekabet Kurumu payı 50.000 × 4 / 10.000 = 20 TL. Toplam <strong>8.910,00 TL</strong>; oda kayıt ücreti ayrıca ödenir. Pay ve genel kurul defteri artık <a href="/rehber/elektronik-pay-ve-karar-defteri-etds">elektronik açılıyor</a>; hiç kâğıt defter tutmayacaksanız defter tasdik kalemini odaya sorun.</p>
<p><strong>Şahıs işletmesinin ticaret siciline kaydı:</strong> tescil harcı 5.466,10 TL + sicil tasdiknamesi 895,80 TL + ticarete başlama ilanı 708 TL + ilan gideri 250 TL = <strong>7.319,90 TL</strong>.</p>
<p><strong>Limited şirket şube açılışı:</strong> bir şube müdürü, 300 kelimelik ilan. Şube tescil harcı 35.354,50 TL + temsilci harcı 8.598,80 TL + tasdikname 895,80 TL + ilan 300 × 5,53 = 1.659 TL + ilan gideri 250 TL = <strong>46.758,10 TL</strong>.</p>
<p><strong>Limited şirketin kapanışı (terkin):</strong> 150 kelimelik ilanla terkin harcı 2.707,50 TL + ilan 829,50 TL + ilan gideri 250 TL = <strong>3.787,00 TL</strong>.</p>

<h2>Oda kayıt ücreti</h2>
<p>Şirket kuruluşta bağlı olduğu ticaret veya sanayi odasına kaydolur ve kayıt ücreti öder. Kayıt ücreti, 5174 sayılı Kanun md. 24/2 gereği brüt asgari ücretin %10'undan az, yarısından fazla olamaz; 2026'da 3.303 TL ile 16.515 TL arasıdır. Tutarı oda, sermayeye göre belirlediği dereceden hesaplar; bu yüzden araçta isteğe bağlı alandır.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Sermayeyi kuruluş masrafı saymak: esas sermaye masraf değildir, limited şirkette tescilden itibaren 24 ay içinde ödenir.</li>
<li>Limited şirket kuruluşunda 35.354,50 TL harç ödeneceğini varsaymak: kuruluş harçtan müstesnadır; bu tutar şube açılışında ve merkez naklinde ödenir.</li>
<li>Temsilci harcını tek seferlik sanmak: harç tescil edilen her temsilci için ayrı alınır.</li>
<li>Kuruluş ilanına diğer ilanların birim fiyatını uygulamak: şirket kuruluş ilanının kelime ücreti daha düşüktür.</li>
<li>Başka ildeki odanın ücretini İstanbul'la aynı sanmak: her odanın tarifesi farklıdır.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 123/2 ve (1) sayılı tarife C (ticaret sicili harçları); Harçlar Kanunu Genel Tebliği Seri No 98 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">RG 31.12.2025, sayı 33124, 5. mükerrer</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5174&amp;MevzuatTur=1&amp;MevzuatTertip=5">5174 sayılı Kanun</a> md. 10 (terk ilanı ücretsiz), md. 24/2 (kayıt ücreti), md. 26 (oda hizmet ücretleri), md. 71 (TTSG ilan tarifesi)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4054&amp;MevzuatTur=1&amp;MevzuatTertip=5">4054 sayılı Rekabetin Korunması Hakkında Kanun</a> md. 39/1-c ve Rekabet Kurumu Tebliği No 2017/4 md. 5 (<a href="https://www.resmigazete.gov.tr/eskiler/2017/03/20170331.htm">RG 31.03.2017, sayı 30024</a>) (Rekabet Kurumu payı)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo IV-16 (anonim, eshamlı komandit ve limited şirketin kuruluş, pay devri, sermaye artırımı kâğıtları istisnası; diğer türlerde damga vergisi bu araçta hesaplanmaz)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 40, 64, 575, 580, 586–587, 598; 7887 sayılı Cumhurbaşkanı Kararı (asgari sermaye)</li>
<li>İstanbul Ticaret Odası, 2026 Yılı Ticaret Sicili Harçları – TTSG İlan Ücretleri – Hizmet Bedelleri tablosu</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Sonuç tahminidir; kesin tutarı başvuru sırasında sicil müdürlüğü belirler. 2027 harç tutarları ve oda tarifeleri henüz yayımlanmamıştır; Aralık sonu ile Ocak 2027'de belirlenecektir. Son kontrol: 02.12.2026.</p>

<h2>İlgili sayfalar</h2>
<ul>
<li><a href="/rehber/limited-sirket-nasil-kurulur">Limited şirket nasıl kurulur?</a></li>
<li><a href="/rehber/sahis-sirketi-nasil-kurulur">Şahıs şirketi nasıl kurulur?</a></li>
<li><a href="/araclar/sermaye-artirimi-hesaplama">Sermaye artırımı masrafı hesaplama</a></li>
<li><a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a> ("Beyanname ve işlem ücretleri" kipinde şirket kuruluşu ücreti)</li>
<li><a href="/araclar/ymm-tasdik-ucreti-hesaplama">YMM tasdik ücreti hesaplama</a></li>
<li><a href="/araclar/noter-ucreti-hesaplama">Noter ücreti hesaplama</a> (vekâletname, pay devri onayı)</li>
<li><a href="/araclar/sahis-limited-karsilastirma">Şahıs mı limited mi? Vergi yükü karşılaştırma</a></li>
<li><a href="/oranlar/ticaret-sicili-harclari">Ticaret sicili harçları 2026 tablosu</a></li>
</ul>
HTML,
    'yasal-faiz-hesaplama' => <<<'HTML'
<h2>Yasal faiz ve temerrüt faizi nedir?</h2>
<p>Bir para borcunda faiz oranı sözleşmede kararlaştırılmamışsa uygulanacak oran, 3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun ile belirlenir. Kanunun 1. maddesindeki <strong>kanuni faiz</strong> (halk arasında yasal faiz), faiz ödenmesi gereken hallerde taraflar oran belirlememişse uygulanır. 2. madde ise <strong>temerrüt faizini</strong> düzenler: vadesi gelen para borcunu ödemeyen ve temerrüde düşen borçlu, sözleşmede aksi kararlaştırılmadıkça geçmiş günler için kanuni faiz oranında temerrüt faizi öder.</p>
<p>Türkiye Cumhuriyet Merkez Bankası'nın (TCMB) önceki yılın 31 Aralık günü kısa vadeli avanslar için uyguladığı faiz oranı kanuni faizden yüksekse, arada sözleşme olmasa bile ticari işlerde temerrüt faizi bu oran üzerinden istenebilir. Bu orana uygulamada <strong>avans faizi</strong> veya ticari temerrüt faizi denir. Avans oranı 30 Haziran günü önceki yılın 31 Aralık oranından beş puan veya daha çok farklıysa, yılın ikinci yarısında 30 Haziran'daki oran geçerli olur. Sözleşmedeki akdi faiz bu oranların üstündeyse temerrüt faizi akdi faizden az olamaz.</p>

<h2>7589 sayılı Kanun ile kanuni faizde yapılan değişiklik</h2>
<p>Kanuni faiz oranı uzun süre Bakanlar Kurulu ve Cumhurbaşkanı kararlarıyla belirlendi: 01.05.2005'ten itibaren yıllık %12, 01.01.2006'dan itibaren %9, 8485 sayılı Cumhurbaşkanı Kararı ile 01.06.2024'ten itibaren %24. 31.07.2026 tarihli ve 33326 sayılı Resmî Gazete'de yayımlanan 7589 sayılı Kanun ile 3095 sayılı Kanun'un 1. maddesi değiştirildi ve oran bir kurala bağlandı: kanuni faiz yıllık olarak, TCMB'nin önceki yılın 31 Aralık günü kısa vadeli kredi işlemlerinde uyguladığı <strong>reeskont oranının yüzde sekseni</strong> üzerinden hesaplanır. Reeskont oranı 30 Haziran günü önceki yılın 31 Aralık oranından beş puan veya daha çok farklıysa, yılın ikinci yarısında 30 Haziran oranının yüzde sekseni geçerli olur.</p>
<p>31.12.2025 tarihindeki reeskont oranı %38,75 olduğundan 31.07.2026'dan itibaren kanuni faiz oranı 38,75 × 0,80 = <strong>yıllık %31</strong>'dir; 30.07.2026'ya kadar olan günler için %24 uygulanır. 2027 yılının oranı 31.12.2026 tarihindeki reeskont oranına bağlıdır. Araç tabloda olmayan yılları (2027 ve sonrası) reeskont tarihçesinden kanun kuralıyla türetir; oran kesinleşmemişse satırı yıldızlayıp bilinen son oranla tahmin eder.</p>

<h2>Ticari iş nedir, hangi faiz uygulanır?</h2>
<p>Türk Ticaret Kanunu'na göre bir ticari işletmeyi ilgilendiren bütün işlem ve fiiller ticari iştir (md. 3). Bir tacirin borçlarının ticari olması asıldır; gerçek kişi tacir, işlemin ticari işletmesiyle ilgili olmadığını karşı tarafa açıkça bildirmişse veya durum bunun ticari sayılmasına imkân vermiyorsa borç adi sayılır. Taraflardan yalnız biri için ticari olan sözleşmeler, kanunda aksine hüküm yoksa diğeri için de ticari sayılır (md. 19). Ticari iş niteliği taşıyan borçta alacaklı avans faizini isteyebilir; adi işlerde (ör. iki tüketici arasındaki borç, kira alacağı gibi çoğu durumda) kanuni faiz uygulanır.</p>
<p>Ticari temerrüt faizi 6 aylık kurala göre şu oranlarla uygulanır: 2020 %13,75; 2021 %16,75; 2022 %15,75; 2023 ilk yarı %10,75, ikinci yarı %16,75; 2024 ilk yarı %44,25, ikinci yarı %51,75; 2025 ilk yarı %49,25, ikinci yarı %44,25 (30.06.2025 oranı tam 5 puan farklı olduğu için); 2026 %39,75. Bazı kurumlar ve bilirkişiler ise oranı TCMB'nin her değişiklik tarihinden itibaren uygular; araçta iki yöntem de seçilebilir, varsayılan kanun metnine uygun 6 aylık kuraldır.</p>

<h2>TTK 1530 geç ödeme faizinin farkı</h2>
<p>Türk Ticaret Kanunu'nun 1530. maddesi, ticari işlemlerde mal ve hizmet tedariki karşılığı ödenecek bedellerde geç ödemeyi ayrıca düzenler. Bu kapsamda borçlu temerrüde düştüğünde, sözleşmede faiz oranı kararlaştırılmamışsa veya kararlaştırılan oran çok düşükse, TCMB'nin her yıl Resmî Gazete'de ilan ettiği oran uygulanır. Oran takvim yılı bazında belirlenir: 2024 %48, 2025 %53,25, 2026 %43. Alacaklı ayrıca, alacağın tahsili için yaptığı masraflar karşılığında TCMB'nin ilan ettiği <strong>asgari giderim tutarını</strong> (2026 için 2.020 TL) isteyebilir. Tüketici işlemleri kapsam dışıdır. Araç bu seçenekte oranı her yıl için ayrı uygular; temerrüt yılının asgari giderim tutarını bilgi olarak gösterir, faize eklemez.</p>

<h2>Hesaplama yöntemi</h2>
<p>Kanuni faiz ve temerrüt faizi hesaplanırken mürekkep faiz yürütülmez (3095 md. 3); işlemiş faiz anaparaya eklenmez. Bu yüzden araç basit faiz uygular:</p>
<p><code>Faiz = Anapara × Yıllık oran × Gün sayısı / (100 × 365)</code></p>
<p>Süre, oranın değiştiği tarihlerde dönemlere bölünür ve her dönemin faizi o dönemin oranıyla ayrı hesaplanıp toplanır. Gün sayımında yaygın uygulama, faizin başladığı günü hariç tutup ödeme gününü dahil etmektir; araçta "her iki gün dahil" seçeneği de vardır. Artık yılda oranın 365'e mi 366'ya mı bölüneceğine dair açık kural yoktur; varsayılan, icra hesaplarında yaygın olan 365 gündür, "gerçek gün" seçeneği artık yıl günlerini 366'ya böler.</p>

<h2>Örnek hesaplama</h2>
<p>100.000 TL alacak için 01.01.2026 başlangıç, 31.12.2026 bitiş tarihiyle kanuni faiz hesaplayalım (başlangıç günü hariç, 365 gün esası):</p>
<table>
<thead><tr><th>Dönem</th><th>Gün</th><th>Oran</th><th>Faiz</th></tr></thead>
<tbody>
<tr><td>02.01.2026 – 30.07.2026</td><td>210</td><td>%24</td><td>100.000 × 24 × 210 / 36.500 = 13.808,22 TL</td></tr>
<tr><td>31.07.2026 – 31.12.2026</td><td>154</td><td>%31</td><td>100.000 × 31 × 154 / 36.500 = 13.079,45 TL</td></tr>
<tr><td colspan="3"><strong>Toplam</strong></td><td><strong>26.887,67 TL</strong></td></tr>
</tbody>
</table>
<p>Her iki gün dahil edilirse ilk dönem 211 gün olur ve toplam faiz 26.953,42 TL'ye çıkar. Aynı alacak ticari iş niteliğindeyse 364 gün × %39,75 ile ticari temerrüt faizi 39.641,10 TL'dir. 2025 yılının tamamı için (01.01.2025 – 31.12.2025) ticari temerrüt faizi 6 aylık kurala göre 46.594,52 TL (180 gün %49,25 + 184 gün %44,25), TCMB değişiklik tarihlerine göre ise 44.356,17 TL'dir.</p>

<h2>İcra takibinde kullanım</h2>
<p>İlamsız icra takibinde takip talebinde asıl alacak, takip tarihine kadar işlemiş faiz ve takipten sonra işleyecek faizin türü ile oranı ayrı ayrı gösterilir. İşlemiş faiz için bitiş tarihine takip tarihini girin. Takipten sonraki dönem için genellikle "asıl alacağa takip tarihinden itibaren değişen oranlarda kanuni (veya avans) faiz" talep edilir; işlemiş faiz asıl alacağa eklenerek faiz yürütülmez. Temerrüt tarihi; kesin vadeli borçlarda vade gününe, diğerlerinde ihtarın borçluya ulaştığı güne göre belirlenir ve sonucu doğrudan etkiler.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sözleşmede faiz oranı kararlaştırılmışsa öncelik sözleşmenindir; araçta "Sabit oran" seçeneğini kullanın.</li>
<li>Oran tabloları 01.05.2005'ten (kanuni faiz), 2020'den (ticari temerrüt faizi) ve 2019'dan (TTK 1530) başlar; daha eski başlangıç tarihleri için hesap yapılmaz.</li>
<li>Vergi ve SGK borçlarına kanuni faiz değil gecikme zammı uygulanır; bunun için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> aracını kullanın.</li>
<li>Yıldızla işaretli satırlar, hesap tarihinde henüz kesinleşmemiş oranla yapılan tahmini hesaptır.</li>
</ul>

<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3095&amp;MevzuatTur=1&amp;MevzuatTertip=5">3095 sayılı Kanun</a> md. 1, 2 ve 3 (<a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.5.3095.pdf">mevzuat.gov.tr</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7589&amp;MevzuatTur=1&amp;MevzuatTertip=5">7589 sayılı Kanun</a> md. 10, <a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731.htm">RG 31.07.2026/33326</a> (<a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731-1.htm">Resmî Gazete</a>); TCMB reeskont ve avans faiz oranları (<a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Temel+Faaliyetler/Para+Politikasi/Reeskont+ve+Avans+Faiz+Oranlari">tcmb.gov.tr</a>); TTK md. 1530 uyarınca belirlenen temerrüt faiz oranı ve asgari giderim tutarı (<a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Istatistikler/Piyasa+Verileri/TTK+Md.+1530">tcmb.gov.tr</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 3, 19 ve 1530.</p>
<p>Kanuni faiz ve ticari temerrüt faizinin tüm dönemleri için <a href="/oranlar/yasal-faiz-orani">yasal faiz oranı</a> sayfasına bakabilirsiniz.</p>
<p>Son kontrol: 23.11.2026. Oran tabloları ocak ve temmuzda, TCMB oran değişikliklerinde ve TTK 1530 tebliği yayımlandığında güncellenir. Uyuşmazlıkta faiz türü, başlangıç tarihi ve oran mahkeme veya icra dairesince belirlenir.</p>
HTML,
    'yasal-faiz-orani' => <<<'HTML'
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
<p>2027'nin ilk yarısı için oran, TCMB'nin 31.12.2026 günü uyguladığı reeskont oranının yüzde sekseni olacaktır; bu nedenle 31 Aralık 2026 geçmeden kesin oran yoktur. 30 Haziran 2027 oranı beş puan veya daha çok farklıysa ikinci yarı için oran yeniden belirlenir.</p>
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
<p>Oranlar TCMB tablosu ve mevzuat.gov.tr'deki kanun metniyle karşılaştırılmıştır. Bilgilendirme amaçlıdır; uyuşmazlıkta faiz türü ve başlangıç tarihi mahkeme ya da icra dairesince belirlenir. Son kontrol: 02.12.2026</p>
HTML,
    'zam-ve-oran-tablosu' => <<<'HTML'
<p>Ocak 2027 bordrosu, emekli aylığı ya da MTV ödemesi için hangi tutarın kesinleştiğini aşağıdaki tablo gösterir. Her kalem ayrı bir kararla belli olur; açıklanan kalemde 2027 değeri, açıklanmayanda şu an geçerli 2026 değeri yazar.</p>
<h2>2027'de açıklananlar ve bekleyenler</h2>
{{tablo:zam-tablosu-2027}}
<h2>Hangi tutar ne zaman belli olur?</h2>
<ul>
<li><strong>Asgari ücret, SGK taban ve tavanı:</strong> Asgari Ücret Tespit Komisyonu kararıyla belirlenir; 2026 tutarı 23 Aralık 2025'te açıklanmıştı. SGK tabanı brüt asgari ücrete, tavanı bunun 9 katına eşit olduğundan üçü aynı gün kesinleşir.</li>
<li><strong>SSK ve Bağ-Kur emekli zammı:</strong> Temmuz–Aralık 2026 TÜFE değişimi kadardır. TÜİK Aralık verisini Ocak başında açıklar (beklenen tarih {{tufe:yayim-2026-12}}).</li>
<li><strong>Memur ve memur emeklisi zammı:</strong> toplu sözleşmedeki Ocak 2027 artışı %5'tir; Temmuz–Aralık 2026 enflasyonu %7'yi aşarsa aşan kısım enflasyon farkı olarak eklenir. Katsayılar Hazine ve Maliye Bakanlığı genelgesiyle ilan edilir.</li>
<li><strong>Kıdem tazminatı tavanı:</strong> memur katsayılarından hesaplandığı için Ocak tavanı katsayı genelgesiyle aynı gün belli olur.</li>
<li><strong>Gelir vergisi dilimleri, MTV ve harçlar:</strong> yeniden değerleme oranı esas alınarak güncellenir; 2026 oranı %27,83'tür (599 Sıra No.lu VUK Genel Tebliği). Geçerli olan tebliğde ilan edilen tutardır. 2026'da MTV ve harçlarda Cumhurbaşkanı Kararıyla %18,95 artış uygulanmış, tutarlar 31.12.2025 tarihli Resmî Gazete'nin 5. mükerreriyle yayımlanmıştı.</li>
</ul>
<h2>Değişiklik günlüğü</h2>
<p>Bir 2027 değeri resmî kaynakta yayımlanıp siteye işlendiğinde tarih ve saatiyle aşağıya eklenir; bağlı oran sayfaları ve hesaplama araçları aynı anda yeni değeri kullanmaya başlar. Sonradan yapılan düzeltme ayrı satır olarak görünür.</p>
{{tablo:zam-gunlugu-2027}}
<h2>Tablo nasıl dolduruluyor?</h2>
<p>Bir değer ancak resmî metin yayımlandıktan sonra girilir: Resmî Gazete, TÜİK bülteni ya da Hazine ve Maliye Bakanlığı genelgesi. Haberlerdeki beklenti ve senaryo rakamları ya da tahmini tutar kullanılmaz. Süreç <a href="/editoryal-ilkeler#oranlar-nasil-guncellenir">Editoryal İlkeler</a> sayfasında anlatılıyor.</p>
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
</ul>
HTML,
];
