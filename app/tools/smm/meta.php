<?php
declare(strict_types=1);

return [
    'slug' => 'serbest-meslek-makbuzu-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Serbest meslek makbuzunun merkezinde brüt ücret vardır: %20 gelir vergisi stopajı ve KDV bu tutar üzerinden ayrı ayrı hesaplanır, müşteriden alınacak toplam da brütten çıkar. Hesaba brüt, net ya da tahsil edilecek tutardan başlanabilir.',
    'content' => <<<'HTML'
<h2>Serbest meslek makbuzu nasıl hesaplanır?</h2>
<p>Avukat, mali müşavir, mimar, mühendis, doktor, danışman gibi serbest meslek erbabı her tahsilat için serbest meslek makbuzu (SMM) ya da elektronik ortamda e-SMM düzenler. Makbuzun merkezinde <strong>brüt ücret</strong> bulunur. Gelir vergisi stopajı ve KDV bu brüt tutar üzerinden ayrı ayrı hesaplanır:</p>
<ol>
<li><strong>Brüt ücret</strong> belirlenir. Anlaşma net tutar üzerinden yapıldıysa brüt tutar nette geriye doğru bulunur.</li>
<li><strong>Gelir vergisi stopajı</strong> brüt ücretin %20'sidir. Ödemeyi yapan şirket veya vergi sorumlusu bu tutarı keser ve muhtasar beyanname ile vergi dairesine yatırır.</li>
<li><strong>Net ücret</strong>, brüt ücretten stopaj düşülerek bulunur.</li>
<li><strong>KDV</strong> brüt ücret üzerinden hesaplanır; genel oran %20'dir.</li>
<li><strong>Tahsil edilecek toplam</strong>, net ücrete KDV eklenerek bulunur. Serbest meslek erbabının hesabına giren tutar budur.</li>
</ol>
<p>Araç üç yönden çalışır: brüt ücreti biliyorsanız brütten nete, eline geçecek tutarı biliyorsanız netten brüte, müşteriden alınacak toplamı biliyorsanız tahsil edilecek tutardan geriye hesap yapar.</p>

<h2>Formül</h2>
<p>Stopaj oranı <code>s</code>, KDV oranı <code>k</code> olmak üzere:</p>
<ul>
<li>Stopaj = Brüt × s, KDV = Brüt × k</li>
<li>Net = Brüt × (1 − s)</li>
<li>Tahsil edilecek = Brüt × (1 − s + k)</li>
<li>Netten brüte: Brüt = Net ÷ (1 − s)</li>
<li>Tahsil edilecekten brüte: Brüt = Tahsil ÷ (1 − s + k)</li>
</ul>
<p>Stopaj ve KDV oranlarının ikisi de %20 olduğunda <code>1 − s + k = 1</code> olur; yani tahsil edilecek toplam brüt ücrete eşittir. Bu, uygulamada en çok karıştırılan noktadır: müşteri brüt ücret kadar öder, ancak bunun bir kısmını stopaj olarak vergi dairesine, kalanını serbest meslek erbabına öder. Araç her tutarı kuruşa yuvarlar; net ücret, yuvarlanmış brüt ile yuvarlanmış stopaj farkı olarak bulunduğu için makbuz satırları her zaman birbirini tutar.</p>

<h2>Örnek hesaplama</h2>
<p>Bir mali müşavir, anonim şirket müşterisine aylık danışmanlık hizmeti veriyor ve brüt ücret 10.000 TL.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Brüt ücret</td><td>—</td><td>10.000,00 TL</td></tr>
<tr><td>Gelir vergisi stopajı</td><td>10.000 × %20</td><td>2.000,00 TL</td></tr>
<tr><td>Net ücret</td><td>10.000 − 2.000</td><td>8.000,00 TL</td></tr>
<tr><td>KDV</td><td>10.000 × %20</td><td>2.000,00 TL</td></tr>
<tr><td>Tahsil edilecek toplam</td><td>8.000 + 2.000</td><td>10.000,00 TL</td></tr>
</tbody>
</table>
<p>Netten brüte örnek: avukat, elinde 15.000 TL kalacak şekilde anlaştıysa brüt ücret 15.000 ÷ 0,80 = 18.750,00 TL olur. Stopaj 3.750,00 TL, KDV 3.750,00 TL, tahsil edilecek toplam 18.750,00 TL'dir.</p>
<p>Müşteri vergi sorumlusu değilse (örneğin ticari faaliyeti olmayan bir gerçek kişi) stopaj yapılmaz. Brüt ücret 10.000 TL ise KDV 2.000 TL eklenir ve tahsil edilecek toplam 12.000 TL olur. Bu durum için formdaki "Stopaj yapılmayacak" kutusunu işaretleyin.</p>

<h2>Tahsil edilecek tutardan geriye hesap</h2>
<p>Müşteriyle "toplam şu kadar ödenecek" şeklinde anlaşıldığında makbuzdaki brüt ücret, tahsil edilecek tutarın <code>1 − s + k</code> katsayısına bölünmesiyle bulunur. Katsayı stopaj ve KDV durumuna göre değiştiği için aynı tahsilat farklı brüt ücretlere karşılık gelir:</p>
<table>
<thead><tr><th>Durum</th><th>Katsayı</th><th>Tahsil edilecek</th><th>Brüt ücret</th></tr></thead>
<tbody>
<tr><td>Stopaj %20, KDV %20</td><td>1,00</td><td>10.000,00 TL</td><td>10.000,00 TL</td></tr>
<tr><td>Stopaj yok, KDV %20</td><td>1,20</td><td>12.000,00 TL</td><td>10.000,00 TL</td></tr>
<tr><td>Stopaj %20, KDV yok</td><td>0,80</td><td>8.000,00 TL</td><td>10.000,00 TL</td></tr>
</tbody>
</table>
<p>Tablodaki üç durumda da brüt ücret 10.000 TL'dir; değişen, müşterinin serbest meslek erbabına ödediği tutardır. Bu yüzden teklif verirken tutarın brüt mü, net mi, yoksa KDV dahil tahsilat mı olduğunu açıkça yazmak sonradan çıkacak farkları önler.</p>

<h2>Stopajın beyanı ve yıllık beyannamede mahsubu</h2>
<p>Stopajı kesen müşteri, kesintiyi ödemenin yapıldığı dönemin muhtasar ve prim hizmet beyannamesiyle beyan eder. Serbest meslek erbabı da yıl sonunda tüm serbest meslek kazancını yıllık gelir vergisi beyannamesiyle beyan eder ve yıl içinde adına kesilen stopajları hesaplanan vergiden düşer. Geçici vergi dönemlerinde de o döneme kadar kesilen stopaj, hesaplanan geçici vergiden mahsup edilir.</p>
<p>Örnekteki mali müşavir aynı müşteriye yıl boyunca her ay 10.000 TL brüt ücretle makbuz keserse yıllık brüt hasılat 120.000 TL, kesilen stopaj 24.000 TL, tahsil ettiği net ücret 96.000 TL ve beyan edeceği KDV 24.000 TL olur. Yıllık beyannamede hasılattan giderler düşülerek kazanç bulunur, bu kazanca gelir vergisi tarifesi uygulanır ve 24.000 TL stopaj mahsup edilir. Tarifeye göre vergiyi görmek için <a href="/araclar/gelir-vergisi-hesaplama">Gelir Vergisi Hesaplama</a> aracını kullanabilirsiniz. Makbuza tutarı yazıyla yazmak için <a href="/araclar/tutari-yaziya-cevirme">Tutarı Yazıya Çevirme</a> aracı kullanılabilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Stopaj yalnızca ödemeyi yapan taraf vergi kesintisi yapmakla yükümlüyse (şirketler, ticari kazanç sahipleri, kamu idareleri, diğer serbest meslek erbabı gibi) uygulanır. Son tüketiciye kesilen makbuzda stopaj satırı boş kalır.</li>
<li>KDV mükellefi olmayan ya da KDV'den istisna bir hizmet sunanlar için KDV oranını %0 seçin.</li>
<li>Bazı alıcılara verilen bazı hizmetlerde KDV tevkifatı da uygulanabilir. Bu araç KDV tevkifatını hesaba katmaz; tevkifat söz konusuysa <a href="/araclar/kdv-tevkifat-hesaplama">KDV Tevkifatı Hesaplama</a> aracıyla ayrıca kontrol edin.</li>
<li>Kesilen stopaj, serbest meslek erbabının yıllık gelir vergisi beyannamesinde hesaplanan vergiden mahsup edilir; kaybolan bir tutar değildir.</li>
<li>e-SMM kapsamındaysanız makbuz kâğıt yerine elektronik ortamda düzenlenmelidir. Hesap kuralları aynıdır.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 94/2-b: serbest meslek işleri dolayısıyla yapılan ödemelerde %20 tevkifat.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 236: serbest meslek makbuzu düzenleme zorunluluğu.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 1 ve md. 28: serbest meslek faaliyetlerinin KDV'ye tabi olması ve oranlar.</li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Serbest meslek makbuzunda stopaj oranı kaç?', 'a' => 'Serbest meslek kazançlarında gelir vergisi stopajı brüt ücretin %20\'sidir (GVK md. 94/2-b). Stopajı ödemeyi yapan vergi sorumlusu keser ve muhtasar beyanname ile öder.'],
        ['q' => 'KDV brüt ücret üzerinden mi, net ücret üzerinden mi hesaplanır?', 'a' => 'KDV brüt ücret üzerinden hesaplanır. Stopaj düşüldükten sonraki net tutar KDV matrahı değildir.'],
        ['q' => 'Stopaj ve KDV %20 iken müşteri neden brüt ücret kadar ödüyor?', 'a' => 'Müşteri net ücret ile KDV toplamını serbest meslek erbabına, stopajı da vergi dairesine öder. Stopaj ile KDV aynı oranda olduğundan net ücret + KDV, brüt ücrete eşit çıkar.'],
        ['q' => 'Bireysel müşteriye kesilen makbuzda stopaj olur mu?', 'a' => 'Ödemeyi yapan kişi vergi kesintisi yapmakla yükümlü değilse stopaj uygulanmaz. Bu durumda müşteri brüt ücrete KDV eklenmiş tutarı öder.'],
        ['q' => 'Kesilen stopaj serbest meslek erbabı için kayıp mıdır?', 'a' => 'Hayır. Stopaj, serbest meslek erbabı adına peşin ödenmiş vergidir. Geçici vergi ve yıllık gelir vergisi beyannamesinde hesaplanan vergiden mahsup edilir; mahsup edilemeyen kısım iade veya mahsup yoluyla geri alınabilir.'],
        ['q' => 'Netten brüte serbest meslek makbuzu nasıl hesaplanır?', 'a' => 'Brüt ücret = net ücret ÷ (1 − stopaj oranı). %20 stopajda net tutarı 0,80\'e bölün: 8.000 TL net için brüt 10.000 TL olur.'],
    ],
    'settings' => [],
];
