<?php
declare(strict_types=1);

return [
    'slug' => 'gider-pusulasi-hesaplama',
    'name' => 'Gider Pusulası Hesaplama',
    'category' => 'fatura-ve-belge',
    'icon' => 'receipt',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Esnaf muafından ya da mükellef olmayandan mal veya hizmet alındığında belgeyi satıcı değil alıcı düzenler: gider pusulası. Alıcı ödemeden alım türüne göre GVK 94 stopajını keser.',
    'content' => <<<'HTML'
<h2>Gider pusulası nedir, ne zaman düzenlenir?</h2>
<p>Gider pusulası, Vergi Usul Kanunu'nun 234. maddesine göre birinci ve ikinci sınıf tüccarlar, serbest meslek erbabı ve defter tutan çiftçiler tarafından, <strong>vergiden muaf esnafa</strong> yaptırılan işler ve onlardan satın alınan mallar ile vergi mükellefi olmayanlardan alınan mal ve hizmetler için düzenlenir. Belge iki nüsha düzenlenir, işi yapan veya malı satan tarafından imzalanır ve bir nüshası ona verilir. Satıcı fatura düzenleyemeyen biri olduğu için gider pusulası, alıcının fatura yerine geçen gider belgesidir.</p>
<p>Gelir Vergisi Kanunu'nun 94. maddesinde sayılan kurumlar, şirketler ve gerçek usulde vergilendirilen tüccar ve serbest meslek erbabı, bu ödemeler sırasında <strong>gelir vergisi stopajı</strong> keser. Kesilen vergi, ödemenin yapıldığı ayı izleyen ayın 26'sına kadar muhtasar ve prim hizmet beyannamesiyle beyan edilir.</p>

<h2>Stopaj oranları</h2>
<table>
<thead><tr><th>Alım türü</th><th>Oran</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Esnaf muafından hizmet alımı (mal ve hizmet bedeli ayrılamıyorsa da)</td><td>%10</td><td>GVK 94/13-d</td></tr>
<tr><td>Esnaf muafından mal alımı</td><td>%5</td><td>GVK 94/13-c</td></tr>
<tr><td>Esnaf muafından hurda mal alımı</td><td>%2</td><td>GVK 94/13-b</td></tr>
<tr><td>GVK 9/6 kapsamında evde üretilen emtia ve imal hizmeti</td><td>%2</td><td>GVK 94/13-a</td></tr>
<tr><td>Telif ödemesi (GVK 18)</td><td>%17</td><td>GVK 94/2-a</td></tr>
<tr><td>Çiftçiden hayvan ve hayvansal ürün (borsada tescilli / borsa dışı)</td><td>%1 / %2</td><td>GVK 94/11-a</td></tr>
<tr><td>Çiftçiden diğer zirai ürün (borsada tescilli / borsa dışı)</td><td>%2 / %4</td><td>GVK 94/11-b</td></tr>
<tr><td>Çiftçiden zirai hizmet (orman idaresine yönelik / diğer)</td><td>%2 / %4</td><td>GVK 94/11-c</td></tr>
</tbody>
</table>
<p>Oranlar 2009/14592 sayılı Bakanlar Kurulu Kararı ile belirlenmiştir; 2025'teki 9707 sayılı Cumhurbaşkanı Kararı bu bentleri değiştirmemiştir. Çiftçilerden yapılan alımlarda düzenlenecek belge gider pusulası değil müstahsil makbuzudur (VUK md. 235); stopaj hesabı aynı şekilde yapılır.</p>

<h2>Formül</h2>
<ul>
<li>Brütten nete: <code>stopaj = brüt × oran</code>, <code>net = brüt − stopaj</code></li>
<li>Netten brüte: <code>brüt = net ÷ (1 − oran)</code></li>
</ul>
<p>Gider pusulasının toplamı her zaman brüt tutardır; gider olarak bu tutar kaydedilir, satıcıya net tutar ödenir ve stopaj vergi dairesine yatırılır.</p>

<h2>Örnek hesaplamalar</h2>
<ol>
<li><strong>Esnaf muafı tamirciye hizmet:</strong> Brüt 10.000 TL; stopaj 10.000 × %10 = 1.000 TL; tamirciye ödenecek net 9.000 TL.</li>
<li><strong>Hurda alımı, netten brüte:</strong> Satıcının eline 49.000 TL geçmesi isteniyor. Brüt 49.000 ÷ 0,98 = 50.000 TL; stopaj 1.000 TL.</li>
<li><strong>Esnaf muafından mal:</strong> Brüt 8.000 TL; stopaj 8.000 × %5 = 400 TL; net 7.600 TL.</li>
<li><strong>Çiftçiden borsa dışı buğday:</strong> Brüt 100.000 TL; stopaj 100.000 × %4 = 4.000 TL; çiftçiye ödenecek 96.000 TL. Belge müstahsil makbuzudur; ürün ticaret borsasında tescil ettirilseydi oran %2 olurdu.</li>
<li><strong>Telif ödemesi, netten brüte:</strong> Yazara net 8.300 TL ödenecekse brüt 8.300 ÷ 0,83 = 10.000 TL, stopaj 1.700 TL'dir.</li>
</ol>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Satıcı vergi mükellefiyse fatura veya serbest meslek makbuzu düzenlemesi gerekir; gider pusulası bunun yerine kullanılmaz. Serbest meslek ödemeleri için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">serbest meslek makbuzu hesaplama</a> aracını kullanın.</li>
<li>Esnaf muaflığından yararlanan kişinin muafiyet belgesinin fotokopisini gider pusulasına eklemek ve belgede kimlik bilgilerine yer vermek ispat bakımından önemlidir.</li>
<li>Mükellef olmayan bir kişiden kullanılmış kişisel eşya (zati eşya) alınmasında stopaj yapılmaz; gider pusulası yine düzenlenir. Bu durumda "Diğer" seçeneğinde oranı 0 girin.</li>
<li>Gider pusulasında KDV gösterilmez. Gider pusulasının satıcıya verilen nüshası damga vergisinden istisnadır (488 sayılı Kanun (2) sayılı tablo IV-14); müstahsil makbuzunun müstahsile verilen nüshası da IV-13 uyarınca istisnadır.</li>
<li>Ücret niteliğindeki ödemeler (işçiye yapılan ödemeler) gider pusulasıyla değil bordroyla belgelendirilir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 234 ve 235; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 9, 18 ve 94; 2009/14592 sayılı Bakanlar Kurulu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2009/02/20090203.htm">Resmî Gazete 03.02.2009, 27130</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo IV-13 ve IV-14. Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Gider pusulasında stopaj oranı kaç?', 'a' => 'Alımın türüne göre değişir. Esnaf muafından hizmet alımında %10, mal alımında %5, hurda alımında %2; çiftçiden borsa dışı zirai ürün alımında %4 uygulanır. 10.000 TL\'lik esnaf hizmetinde stopaj 1.000 TL\'dir.'],
        ['q' => 'Şahıstan alınan ikinci el eşya için stopaj gerekir mi?', 'a' => 'Ticari faaliyeti olmayan bir kişiden kendi kullandığı eşyanın alınmasında gelir vergisi stopajı yapılmaz. Alım yine gider pusulasıyla belgelendirilir.'],
        ['q' => 'Gider pusulası kimler tarafından düzenlenir?', 'a' => 'Birinci ve ikinci sınıf tüccarlar, serbest meslek erbabı ve defter tutan çiftçiler, vergiden muaf esnaftan ve mükellef olmayanlardan yaptıkları alımlarda düzenler. Basit usulde vergilendirilenler stopaj sorumlusu değildir.'],
        ['q' => 'Netten brüte nasıl hesaplanır?', 'a' => 'Net tutar (1 − stopaj oranı) değerine bölünür. Esnaf muafından mal alımında satıcıya 9.500 TL ödenecekse brüt 9.500 ÷ 0,95 = 10.000 TL, stopaj 500 TL olur.'],
        ['q' => 'Çiftçiden alımda gider pusulası mı düzenlenir?', 'a' => 'Hayır. Vergiden muaf çiftçilerden alınan zirai ürün ve hizmetler müstahsil makbuzu (e-Müstahsil) ile belgelendirilir. Stopaj oranları ürünün türüne ve ticaret borsasında tescil edilip edilmediğine göre %1 ile %4 arasındadır.'],
    ],
    'settings' => [
        ['giderpusulasi_oranlar', '{"esnaf_hizmet":10,"esnaf_mal":5,"esnaf_hurda":2,"esnaf_9_6":2,"telif":17,"zirai_hayvan_borsa":1,"zirai_hayvan":2,"zirai_urun_borsa":2,"zirai_urun":4,"zirai_orman":2,"zirai_hizmet":4}','Gider pusulası / müstahsil makbuzu stopaj oranları (JSON, %; GVK 94 ve 2009/14592 BKK). Anahtarlar araç türleridir; yalnız değerleri değiştirin.', 85],
    ],
];
