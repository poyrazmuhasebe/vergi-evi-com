<?php
declare(strict_types=1);

return [
    'slug' => 'mustahsil-makbuzu-hesaplama',
    'name' => 'Müstahsil Makbuzu Hesaplama',
    'category' => 'fatura-ve-belge',
    'icon' => 'receipt',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Müstahsil makbuzunu, vergiden muaf çiftçiden zirai ürün ya da hizmet alan tüccar, kooperatif ya da kamu idaresi düzenler; ödemeden GVK 94/11 stopajı, prim borcu olan çiftçide %2 SGK kesintisi ve borsa tescil ücreti düşülür.',
    'content' => <<<'HTML'
<h2>Müstahsil makbuzu hangi kesintileri içerir?</h2>
<p>Müstahsil makbuzu, Vergi Usul Kanunu'nun 235. maddesine göre birinci sınıf tüccarlar, kooperatifler, defter tutan çiftçiler ve kamu idareleri gibi alıcıların, <strong>vergiden muaf çiftçilerden</strong> satın aldıkları zirai ürünler ve aldıkları zirai hizmetler için düzenlediği belgedir. Makbuz iki nüsha düzenlenir, bir nüshası çiftçiye verilir; bugün büyük ölçüde e-Müstahsil Makbuzu olarak elektronik ortamda düzenlenmektedir. Çiftçi KDV mükellefi olmadığından makbuzda KDV gösterilmez.</p>
<p>Makbuzun toplamı ürün bedelidir (brüt). Çiftçiye ödenecek tutara ulaşmak için bu bedelden en fazla üç kalem düşülebilir:</p>
<ol>
<li><strong>Gelir vergisi stopajı</strong> (GVK md. 94/11): ürünün türüne ve ticaret borsasında tescil edilip edilmediğine göre %1 ile %4 arası.</li>
<li><strong>SGK prim kesintisi</strong>: 5510 sayılı Kanun'un 4/1-b kapsamında tarımsal faaliyet nedeniyle sigortalı olan çiftçinin prim borcu varsa, alıcı brüt satış tutarının <strong>%2'sini</strong>, borç tutarını geçmemek üzere keser.</li>
<li><strong>Borsa tescil ücreti</strong> (5174 sayılı Kanun): ürün ticaret borsasında tescil ettiriliyorsa borsanın tarifesindeki ücret; oran borsaya ve ürüne göre değiştiği için araçta binde olarak siz girersiniz.</li>
</ol>

<h2>Stopaj oranları</h2>
<table>
<thead><tr><th>Ürün veya hizmet</th><th>Borsada tescilli</th><th>Borsa dışı</th></tr></thead>
<tbody>
<tr><td>Hayvan ve hayvansal ürünler</td><td>%1</td><td>%2</td></tr>
<tr><td>Diğer zirai ürünler (hububat, sebze, meyve vb.)</td><td>%2</td><td>%4</td></tr>
<tr><td>Zirai hizmetler (orman idaresine yönelik / diğer)</td><td colspan="2">%2 / %4</td></tr>
</tbody>
</table>
<p>Oranlar 2009/14592 sayılı Bakanlar Kurulu Kararı'ndan gelir ve <a href="/araclar/gider-pusulasi-hesaplama">gider pusulası hesaplama</a> aracıyla aynı parametreden okunur. Ürünü borsada tescil ettirmek stopajı yarıya indirir; buna karşılık tescil ücreti doğar. Bu araç iki etkiyi birlikte gösterir.</p>

<h2>SGK kesintisi ne zaman yapılır?</h2>
<p>Kesinti, "Tarımsal Faaliyette Bulunanların Prim Borçlarının Sattıkları Tarımsal Ürün Bedellerinden Kesinti Yapılmak Suretiyle Tahsil Edilmesine Dair Tebliğ" ile düzenlenmiştir (Resmî Gazete 01.03.2013, 28574). Buna göre:</p>
<ul>
<li>Kesinti yalnızca <strong>prim borcu bulunan</strong> çiftçiden yapılır ve borç tutarını aşamaz. Borcu olmayan, borcunu yapılandırmış ya da SGK'dan aldığı Kesinti Muafiyet Belgesi'ni ibraz eden çiftçiden kesinti yapılmaz.</li>
<li>Matrah, ürünün <strong>brüt satış tutarıdır</strong>; stopaj düşülmeden hesaplanır.</li>
<li>Avans ve mahsuben yapılan ödemelerde kesinti yapılmaz; hesap kapatılırken ürün bedelinin tamamı üzerinden kesilir.</li>
<li>Kesinti, kesinti bildirim listesiyle bildirilir ve kesintinin yapıldığı ayı izleyen ayın sonuna kadar SGK hesabına yatırılır.</li>
<li>Lisanslı depo ürün senedi satışlarında, tebliğin geçici 3. maddesi uyarınca 31.12.2028'e kadar kesinti uygulanmaz.</li>
</ul>

<h2>Formül</h2>
<ul>
<li>Brütten nete: <code>net = brüt − brüt × stopaj − min(brüt × %2, prim borcu) − brüt × borsa binde</code> (tescil ücreti çiftçiden kesiliyorsa)</li>
<li>Netten brüte: <code>brüt = net ÷ (1 − stopaj − %2 − borsa)</code>; SGK kesintisi borçla sınırlanıyorsa <code>brüt = (net + borç) ÷ (1 − stopaj − borsa)</code></li>
</ul>

<h2>Örnek hesaplamalar</h2>
<ol>
<li><strong>Borsada tescilli buğday:</strong> Ürün bedeli 250.000 TL, çiftçinin prim borcu var, tescil ücreti binde 2 ve çiftçiden kesiliyor. Stopaj 250.000 × %2 = 5.000 TL, SGK kesintisi 250.000 × %2 = 5.000 TL, tescil ücreti 500 TL; çiftçiye ödenecek 239.500 TL.</li>
<li><strong>Aynı ürün borsa dışında:</strong> Stopaj %4 ile 10.000 TL, SGK 5.000 TL, tescil ücreti yok; net 235.000 TL. Tescil, çiftçinin eline 4.500 TL fazla geçmesini sağlıyor.</li>
<li><strong>Borçla sınırlı SGK kesintisi:</strong> Borsa dışı canlı hayvan, 80.000 TL. Stopaj %2 ile 1.600 TL. %2 SGK kesintisi 1.600 TL ederdi, ancak prim borcu 1.000 TL olduğundan 1.000 TL kesilir; net 77.400 TL.</li>
<li><strong>Netten brüte:</strong> Borsa dışı üründe çiftçinin eline 96.000 TL geçmesi isteniyor. SGK kesintisi yoksa brüt 96.000 ÷ 0,96 = 100.000 TL; prim borcu varsa brüt 96.000 ÷ 0,94 = 102.127,66 TL (stopaj 4.085,11 TL, SGK 2.042,55 TL).</li>
</ol>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Müstahsil makbuzu vergiden muaf çiftçiden yapılan alımlar içindir; zirai kazancı nedeniyle defter tutan çiftçi kendi faturasını düzenler. Stopaj ve SGK kesintisinin bu durumda nasıl uygulanacağını faturanın içeriğine göre ayrıca değerlendirin.</li>
<li>Esnaf muafından veya mükellef olmayan kişiden yapılan zirai olmayan alımlar müstahsil makbuzuyla değil, gider pusulasıyla belgelendirilir.</li>
<li>Müstahsil makbuzunun çiftçiye verilen nüshası damga vergisinden istisnadır (488 sayılı Kanun (2) sayılı tablo IV-13).</li>
<li>Borsa tescil ücretinin oranı ve kimin ödeyeceği borsanın tarifesine ve taraflar arasındaki anlaşmaya bağlıdır; ilgili borsanın güncel tarifesini kontrol edin.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 235; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 94/11; 2009/14592 sayılı Bakanlar Kurulu Kararı; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 4/1-b ve 88; Tarımsal Ürün Bedellerinden Kesinti Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2013/03/20130301.htm">RG 01.03.2013, 28574</a>; geçici 3. madde <a href="https://www.resmigazete.gov.tr/eskiler/2024/04/20240405.htm">RG 05.04.2024, 32511</a> ile değişik); 5174 sayılı Türkiye Odalar ve Borsalar Birliği ile Odalar ve Borsalar Kanunu. Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Müstahsil makbuzunda stopaj oranı kaç?', 'a' => 'Borsa dışı zirai ürünlerde %4, borsada tescilli ürünlerde %2; hayvan ve hayvansal ürünlerde borsa dışı %2, borsada tescilli %1. 100.000 TL\'lik borsa dışı buğdayda stopaj 4.000 TL\'dir.'],
        ['q' => 'Her çiftçiden %2 SGK kesintisi yapılır mı?', 'a' => 'Hayır. Kesinti yalnızca 4/1-b kapsamında tarımsal faaliyet nedeniyle sigortalı olup prim borcu bulunan çiftçiden, borç tutarını geçmemek üzere yapılır. Kesinti Muafiyet Belgesi ibraz eden çiftçiden kesinti yapılmaz.'],
        ['q' => 'SGK kesintisi stopaj düşüldükten sonra mı hesaplanır?', 'a' => 'Hayır. Tebliğe göre kesinti matrahı ürünün brüt satış tutarıdır. 250.000 TL\'lik üründe stopaj ne olursa olsun SGK kesintisi 5.000 TL\'dir.'],
        ['q' => 'Borsa tescil ücreti ne kadar?', 'a' => 'Ücret, 5174 sayılı Kanun çerçevesinde her ticaret borsasının tarifesiyle belirlenir ve ürüne göre değişir. Araçta oranı binde olarak girin; örneğin binde 2 ile 250.000 TL\'lik üründe tescil ücreti 500 TL olur.'],
        ['q' => 'Çiftçiye belirli bir net tutar ödemek istiyorum, brüt ne olmalı?', 'a' => '"Net" seçeneğini işaretleyin. Kesinti oranlarının toplamı 1\'den çıkarılır ve net bu değere bölünür: borsa dışı ürün ve SGK kesintisiyle 96.000 TL net için brüt 96.000 ÷ 0,94 = 102.127,66 TL\'dir.'],
    ],
    'settings' => [
        ['mustahsil_sgk_kesinti_orani', '2', 'Müstahsil makbuzu: prim borcu olan 4/1-b tarım sigortalısının ürün bedelinden yapılan SGK kesintisi oranı (%; Tarımsal Ürün Bedellerinden Kesinti Tebliği md. 5)', 86],
    ],
];
