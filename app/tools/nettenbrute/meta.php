<?php
declare(strict_types=1);

return [
    'slug' => 'netten-brute-maas-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Net ücretten brüte giden kapalı bir formül yoktur; gelir vergisi dilimli ve kümülatif olduğu için istenen netin brüt karşılığı ve işveren maliyeti 12 aylık kümülatif bordroda her ay ayrı bulunur.',
    'content' => <<<'HTML'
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
<li>Hedef net, asgari ücretin netinden (28.075,50 TL) düşükse bulunan brüt asgari ücretin altında kalır; tam ay çalışan biri için bu yasal değildir, kısmi süreli çalışma için anlamlıdır. 2027'de bu eşik 36.521,10 TL nettir.</li>
<li>Hesap yıl başından itibaren aynı işyerinde çalışıldığını varsayar. Yemek, yol, prim, ikramiye ve engellilik indirimi dâhil değildir.</li>
<li>İşveren SGK teşvik puanı brüt ücreti değiştirmez, yalnızca işveren maliyetini etkiler. 2026'da hazine indirimi imalat sektöründe 5 puan, imalat dışı sektörlerde 2 puandır; araç varsayılan olarak imalat dışı (2 puan) hesaplar, işyeri türünü (imalat, imalat dışı ya da teşviksiz) formdan seçin.</li>
</ul>

<p>Ters yön, yani bilinen bir brüt ücretin neti: <a href="/araclar/maas-hesaplama">brütten nete maaş hesaplama</a>.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 ve 82, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18, 61 ve 103, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> md. 9 ve (2) sayılı tablo. 2026 ücret tarifesi 332 Seri No.lu GV Genel Tebliği ile belirlenmiştir.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): işveren prim oranları için 7566 sayılı Kanun md. 23 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>); hazine indirimi puanları için SGK 2026/1 sayılı Genelge; ücret damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği; asgari ücret istisnası için 319 Seri No.lu GV Genel Tebliği ve GİB Ücret Gelirleri Rehberi.</p>
HTML,
    'faq' => [
        ['q' => 'Aynı net maaş için neden her ay farklı brüt çıkıyor?', 'a' => 'Gelir vergisi yıl başından itibaren biriken matraha uygulanır. Matrah 190.000 TL, 400.000 TL gibi sınırları aştıkça oran yükselir; aynı neti korumak için brüt ücretin artırılması gerekir.'],
        ['q' => 'Asgari ücretin brütü kaç TL?', 'a' => '2026 için brüt asgari ücret 33.030,00 TL, net karşılığı 28.075,50 TL\'dir. Araca 28.075,50 TL net girdiğinizde her ay için 33.030,00 TL brüt bulunur. 2027\'de brüt 42.966,00 TL, net 36.521,10 TL\'dir ({{yeniyil:kayit-asgari-ucret-2027}}).'],
        ['q' => 'Bulunan net neden hedeften bir kuruş fazla?', 'a' => 'SGK, işsizlik, gelir ve damga vergisi ayrı ayrı kuruşa yuvarlandığı için her net tutara tam karşılık gelen bir brüt olmayabilir. Araç hedefin altına düşmeyen en küçük brütü seçer.'],
        ['q' => 'İşveren maliyetine neler dâhildir?', 'a' => 'Brüt ücret, işveren SGK payı (2026\'da %21,75; teşvikle imalatta 5, imalat dışında 2 puan indirimli) ve işveren işsizlik sigortası payı (%2). Kıdem tazminatı karşılığı, yemek ve yol gibi yan haklar dâhil değildir.'],
    ],
];
