<?php
declare(strict_types=1);

return [
    'slug' => 'stopaj-hesaplama',
    'name' => 'Stopaj Hesaplama',
    'menu_label' => 'Stopaj (GVK 94)',
    'short_desc' => 'Serbest meslek, kira, telif, inşaat hakedişi, kâr payı ve internet reklam ödemelerinde gelir vergisi stopajı; brütten nete ve netten brüte.',
    'keywords' => 'stopaj, gelir vergisi stopajı, vergi kesintisi, tevkifat, serbest meslek stopajı, smm stopaj, kira stopajı, telif stopajı, hakediş stopajı, kâr payı stopajı, gvk 94, brütten nete stopaj',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Ödemeyi yapan taraf brüt tutardan gelir vergisi stopajını kesip alıcı adına vergi dairesine yatırır (GVK 94); serbest meslek, kira, telif, yıllara yaygın inşaat hakedişi, kâr payı ve internet reklam ödemelerinde brütten nete ya da netten brüte çevrilir.',
    'content' => <<<'HTML'
<h2>Stopaj nedir, nasıl hesaplanır?</h2>
<p>Gelir Vergisi Kanunu'nun 94. maddesinde sayılan kurumlar, şirketler, gerçek usulde vergilendirilen tüccarlar ve serbest meslek erbabı, belirli ödemeleri yaparken alıcının vergisini kaynakta keser. Bu kesintiye <strong>stopaj</strong> ya da tevkifat denir. Ödemeyi yapan, brüt tutardan stopajı düşer, kalan neti alıcıya öder ve kestiği vergiyi ödemeyi izleyen ayın 26'sına kadar muhtasar ve prim hizmet beyannamesiyle beyan edip öder.</p>
<ol>
<li>Ödemenin türünü belirleyin; oran türe göre değişir.</li>
<li>Bildiğiniz tutarın brüt mü (stopaj dahil) net mi (ele geçen) olduğunu seçin.</li>
<li>Brüt tutarı stopaj oranıyla çarparak stopajı, brütten stopajı düşerek neti bulun.</li>
<li>Serbest meslek makbuzu veya KDV'li kira faturasında KDV ayrıca brüt üzerinden hesaplanır; stopaj matrahına girmez.</li>
</ol>

<h2>Ödeme türlerine göre oranlar</h2>
<table>
<thead><tr><th>Ödeme türü</th><th>Oran</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Serbest meslek ödemeleri</td><td>%20</td><td>GVK 94/2-b</td></tr>
<tr><td>GVK 18 kapsamındaki telif ödemeleri (yazar, çevirmen, besteci vb.)</td><td>%17</td><td>GVK 94/2-a</td></tr>
<tr><td>İşyeri kirası ve GVK 70'teki diğer mal ve hak kiraları</td><td>%20</td><td>GVK 94/5-a</td></tr>
<tr><td>Yıllara yaygın inşaat ve onarım hakedişleri</td><td>%5</td><td>GVK 94/3; 3491 sayılı CBK</td></tr>
<tr><td>Yıllara yaygın raylı sistem, gemi ve nükleer santral inşaatı</td><td>%1</td><td>9707 ve 11344 sayılı CBK</td></tr>
<tr><td>Kâr payı (gerçek kişi ve dar mükellef ortağa)</td><td>%15</td><td>GVK 94/6-b-i; 9286 sayılı CBK</td></tr>
<tr><td>İnternet reklam hizmeti (gerçek kişiye)</td><td>%15</td><td>476 sayılı CBK</td></tr>
</tbody>
</table>
<p>Ücret ödemelerinde stopaj sabit oranla değil gelir vergisi tarifesiyle hesaplanır; bunun için <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracını kullanın. Mevduat faizi, repo, tahvil ve bono gibi menkul sermaye iratlarında oran vadeye ve araca göre değişir: <a href="/araclar/mevduat-faizi-hesaplama">Mevduat Faizi Hesaplama</a>. Esnaf muaflığındaki kişilerden ve çiftçilerden alımlarda <a href="/araclar/gider-pusulasi-hesaplama">Gider Pusulası Hesaplama</a> ve <a href="/araclar/mustahsil-makbuzu-hesaplama">Müstahsil Makbuzu Hesaplama</a> araçları türe göre %1 ile %10 arasındaki oranları uygular.</p>

<h2>Formül</h2>
<ul>
<li>Brütten nete: <code>stopaj = brüt × oran</code>, <code>net = brüt − stopaj</code></li>
<li>Netten brüte: <code>brüt = net ÷ (1 − oran)</code></li>
<li>KDV'li ödemede: <code>KDV = brüt × KDV oranı</code>, <code>ödenecek = net + KDV</code> (gerçek kişiden işyeri kiralamasında aşağıdaki nota bakın)</li>
</ul>
<p>Netten brüte hesapta net tutara oran eklenmez. Net 8.000 TL'ye %20 eklenirse 9.600 TL bulunur; doğru brüt 8.000 ÷ 0,80 = 10.000 TL'dir.</p>

<h2>Örnek hesaplamalar</h2>
<table>
<thead><tr><th>Ödeme</th><th>Brüt</th><th>Stopaj</th><th>Net</th></tr></thead>
<tbody>
<tr><td>Avukatlık ücreti, %20 (KDV %20: 2.000 TL; ödenecek 10.000 TL)</td><td>10.000,00 TL</td><td>2.000,00 TL</td><td>8.000,00 TL</td></tr>
<tr><td>Telif, netten brüte, %17</td><td>10.000,00 TL</td><td>1.700,00 TL</td><td>8.300,00 TL</td></tr>
<tr><td>Yıllara yaygın inşaat hakedişi, %5</td><td>1.000.000,00 TL</td><td>50.000,00 TL</td><td>950.000,00 TL</td></tr>
<tr><td>Kâr payı, netten brüte, %15</td><td>100.000,00 TL</td><td>15.000,00 TL</td><td>85.000,00 TL</td></tr>
</tbody>
</table>
<p>İlk örnekte müşteri avukata 8.000 TL net ücret ile 2.000 TL KDV'yi, toplam 10.000 TL'yi öder; 2.000 TL stopajı muhtasar beyannameyle yatırır. Ayrıntılı makbuz için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">Serbest Meslek Makbuzu Hesaplama</a>, aylık kira dökümü için <a href="/araclar/kira-stopaji-hesaplama">Kira Stopajı Hesaplama</a>, kâr dağıtım tablosu için <a href="/araclar/kar-dagitimi-hesaplama">Kâr Dağıtımı Hesaplama</a> araçlarını kullanabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Stopaj, alıcı gerçek kişi olduğunda uygulanır. Tam mükellef kuruma yapılan serbest meslek, kira ve internet reklam ödemelerinde GVK 94 stopajı yoktur; yıllara yaygın inşaat ve kâr payında kurumlar için KVK 15'teki oranlar ayrıca incelenmelidir.</li>
<li>Stopaj yükümlülüğü ödemenin nakden veya hesaben yapıldığı anda doğar. Avans olarak ödenen hakedişler de kesintiye tabidir.</li>
<li><strong>Gerçek kişiden işyeri kiralama:</strong> Kiraya veren gerçek kişi olup kira geliri gayrimenkul sermaye iradı (GMSİ) ise işyeri kirasının KDV'si, KDV mükellefi kiracı tarafından sorumlu sıfatıyla tamamen (10/10) tevkif edilir ve 2 No.lu KDV beyannamesiyle ödenir. Bu durumda aracın gösterdiği "Ödenecek toplam (net + KDV)" kiraya verene ödenmez: kiraya verene yalnız net kira ödenir, stopaj muhtasar beyannameyle, KDV ise 2 No.lu KDV beyannamesiyle vergi dairesine yatırılır. Kiraya veren KDV mükellefi bir işletme ise KDV fatura ile kiraya verene ödenir.</li>
<li>Bazı hizmetlerde KDV'nin bir kısmı da alıcı tarafından tevkif edilir (ör. yapım işleri); bunun için <a href="/araclar/kdv-tevkifat-hesaplama">KDV Tevkifat Hesaplama</a> aracına bakın. Bu araç KDV tevkifatı yapmaz.</li>
<li>Kesilen stopaj, alıcının yıllık beyannamesinde hesaplanan vergiden mahsup edilir; beyan sınırlarının altında kalan bazı gelirlerde stopaj nihai vergi olur.</li>
<li><strong>Bahamalar ve Curaçao'ya ödemeler:</strong> 1 Ocak 2027'den itibaren bu ülkelerde yerleşik ya da faal olanlara yapılan ödemelerden, ödemenin türüne bakılmaksızın %30 vergi kesilir (GVK md. 94, ikinci fıkra; KVK md. 30/7). Emsaline uygun fiyatla alınan mal ve iştirak hissesinde oran %0'dır; yurt dışı finans kuruluşlarından borçlanmanın ana para, faiz ve kâr payı ödemeleri ile sigorta ve reasürans ödemelerinden bu Karara göre kesinti yapılmaz.</li>
<li>Listede olmayan bir ödeme için "Diğer" seçeneğinde oranı kendiniz girin.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 18, 42, 70, 94 ve 98.</li>
<li>2009/14592 sayılı Bakanlar Kurulu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2009/02/20090203.htm">Resmî Gazete 03.02.2009, sayı 27130</a>) ve değişiklikleri: 476 sayılı CBK (<a href="https://www.resmigazete.gov.tr/eskiler/2018/12/20181219.htm">RG 19.12.2018</a>; internet reklam, 01.01.2019'dan itibaren), 3491 sayılı CBK (<a href="https://www.resmigazete.gov.tr/eskiler/2021/02/20210204.htm">RG 04.02.2021</a>; yıllara yaygın inşaat %5, 01.03.2021), 9286 sayılı CBK (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241222.htm">RG 22.12.2024</a>; kâr payı %15), 9707 sayılı CBK (<a href="https://www.resmigazete.gov.tr/eskiler/2025/03/20250330.htm">RG 30.03.2025</a>; raylı sistem ve gemi inşaatı %1, 01.04.2025), 11344 sayılı CBK (<a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260519.htm">RG 19.05.2026, sayı 33258</a>; nükleer santral inşaatı %1, 01.06.2026'dan itibaren yapılan ödemeler).</li>
<li>12107 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261210-3.pdf">RG 10.12.2026, sayı 33456</a>): vergi kesintisi yapılacak ülkeler, 01.01.2027'den itibaren.</li>
</ul>
<p>Son kontrol tarihi: 28.12.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Stopaj oranları kaç?', 'a' => 'Ödeme türüne göre değişir: serbest meslek ve işyeri kirası %20, GVK 18 kapsamındaki telif %17, kâr payı ve internet reklam %15, yıllara yaygın inşaat hakedişi %5 (raylı sistem, gemi ve nükleer santral inşaatında %1).'],
        ['q' => 'Netten brüte stopaj nasıl hesaplanır?', 'a' => 'Net tutar (1 − oran) değerine bölünür. %20 stopajlı 8.000 TL net ücretin brütü 8.000 ÷ 0,80 = 10.000 TL, stopajı 2.000 TL\'dir.'],
        ['q' => 'KDV stopaj matrahına dahil mi?', 'a' => 'Hayır. Stopaj KDV hariç brüt tutar üzerinden hesaplanır; KDV ayrıca brüt üzerinden bulunur ve alıcıya ödenecek net tutara eklenir.'],
        ['q' => 'Şirkete yapılan ödemelerde stopaj var mı?', 'a' => 'Tam mükellef bir kuruma yapılan serbest meslek, kira ve internet reklam ödemelerinde GVK 94 stopajı uygulanmaz; kurum fatura düzenler. Yıllara yaygın inşaat ve kâr payında kurumlar vergisi kanununun 15. maddesine bakılır.'],
        ['q' => 'Mevduat faizinde stopaj oranı neden listede yok?', 'a' => 'Mevduat, repo ve menkul kıymet getirilerinde oran vadeye, para birimine ve dönemine göre değişir. Bu oranlar Mevduat Faizi Hesaplama aracında güncel tabloyla uygulanır.'],
        ['q' => 'Stopaj ile KDV tevkifatı aynı şey mi?', 'a' => 'Hayır. Stopaj, ödemeyi yapanın gelir veya kurumlar vergisi adına yaptığı kesintidir (GVK md. 94). KDV tevkifatı ise katma değer vergisinin bir kısmının alıcı tarafından beyan edilmesidir. Aynı faturada ikisi birlikte görülebilir.'],
    ],
    'settings' => [
        ['stopaj_oranlar', '{"telif":17,"yillara_yaygin":5,"yillara_yaygin_ozel":1,"kar_payi":15,"internet_reklam":15}', 'Stopaj Hesaplama oranları (JSON, %; GVK 94, 2009/14592 BKK ve CBK değişiklikleri). SMM ve kira ortak parametrelerdendir. Yalnız değerleri değiştirin.', 86],
    ],
];
