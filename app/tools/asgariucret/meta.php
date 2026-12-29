<?php
declare(strict_types=1);

return [
    'slug' => 'asgari-ucret-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Asgari ücretin netini bulmak için brütten yalnız SGK ve işsizlik sigortası işçi payları düşülür; gelir ve damga vergisi istisnadır. 2026 tutarları günlük ve saatlik karşılıklarıyla, işveren maliyeti de teşvikli ve teşviksiz olarak verilir.',
    'content' => <<<'HTML'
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

<h2>2027 asgari ücret tutarları</h2>
<p>2027 brüt asgari ücreti 42.966,00 TL'dir ({{yeniyil:kayit-asgari-ucret-2027}}). Artış brütte 9.936,00 TL, nette 8.445,60 TL'dir. Aşağıdaki işveren maliyetleri yürürlükteki prim oranlarıyla hesaplanmıştır; imalattaki 5 puanın süresi 31.12.2027'ye uzatıldığı için 2027 sütununda da yer alır.</p>
<table>
<thead><tr><th>Kalem</th><th>2026</th><th>2027</th></tr></thead>
<tbody>
<tr><td>Brüt asgari ücret</td><td>33.030,00 TL</td><td>42.966,00 TL</td></tr>
<tr><td>SGK işçi payı (%14)</td><td>4.624,20 TL</td><td>6.015,24 TL</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>330,30 TL</td><td>429,66 TL</td></tr>
<tr><td>Net asgari ücret</td><td>28.075,50 TL</td><td>36.521,10 TL</td></tr>
<tr><td>Günlük brüt</td><td>1.101,00 TL</td><td>1.432,20 TL</td></tr>
<tr><td>Saatlik brüt / net</td><td>146,80 / 124,78 TL</td><td>190,96 / 162,32 TL</td></tr>
<tr><td>İşveren maliyeti, teşviksiz</td><td>40.874,63 TL</td><td>53.170,43 TL</td></tr>
<tr><td>İşveren maliyeti, imalat dışı (2 puan)</td><td>40.214,03 TL</td><td>52.311,11 TL</td></tr>
<tr><td>İşveren maliyeti, imalat (5 puan)</td><td>39.223,13 TL</td><td>51.022,13 TL</td></tr>
</tbody>
</table>
<p>Prim tabanı, işsizlik ödeneği ve GSS gibi bağlı tutarlar <a href="/rehber/asgari-ucret-2027-degisen-tutarlar">2027'de asgari ücretle değişen tutarlar</a> rehberindedir.</p>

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
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 39 (asgari ücret), Asgari Ücret Tespit Komisyonu kararları (2026 için <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>; 2027 için <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 ve 82, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> md. 49, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo (ücretlere ilişkin kâğıtlarda asgari ücret istisnası). Kaynak: Çalışma ve Sosyal Güvenlik Bakanlığı asgari ücret sayfası.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): işveren prim oranları için 7566 sayılı Kanun md. 23 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>); hazine indirimi puanları için SGK 2026/1 sayılı Genelge; damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği; aylık istisna tutarları ve kıst ücret uygulaması için 319 Seri No.lu GV Genel Tebliği ve GİB Ücret Gelirleri Rehberi.</p>
HTML,
    'faq' => [
        ['q' => '2026 net asgari ücret ne kadar?', 'a' => '2026 yılında brüt asgari ücret 33.030,00 TL, net asgari ücret 28.075,50 TL\'dir. Yıl ortasında ara zam yapılmamıştır.'],
        ['q' => 'Asgari ücretten gelir vergisi kesilir mi?', 'a' => 'Hayır. Asgari ücretin gelir vergisi ve damga vergisi istisna kapsamındadır; bordroda hesaplanır ama aynı tutar istisna olarak düşüldüğü için ödenecek vergi sıfırdır.'],
        ['q' => 'Asgari ücretin işverene maliyeti nedir?', 'a' => '2026\'da 5 puanlık hazine indiriminden yararlanan imalat sektörü işvereni için aylık 39.223,13 TL, 2 puan indirim kullanan imalat dışı işveren için 40.214,03 TL, teşviksiz 40.874,63 TL\'dir. Bu tutara işveren SGK payı ve işsizlik sigortası işveren payı dâhildir.'],
        ['q' => 'Saatlik asgari ücret nasıl bulunur?', 'a' => 'Aylık brüt asgari ücret 225 saate bölünür: 33.030,00 / 225 = 146,80 TL brüt. Net saatlik tutar 28.075,50 / 225 = 124,78 TL\'dir.'],
        ['q' => '2027 asgari ücret ne kadar?', 'a' => '2027 asgari ücreti brüt 42.966,00 TL, net 36.521,10 TL\'dir. Karar 25.12.2026 tarihli ve 33471 sayılı Resmî Gazete\'de yayımlandı. {{yeniyil:arac-asgari-ucret-2027}} 2027 tutarı 31 Aralık 2027\'ye kadar geçerlidir.'],
    ],
];
