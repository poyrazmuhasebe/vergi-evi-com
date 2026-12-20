<?php
declare(strict_types=1);

return [
    'slug' => 'leasing-kredi-karsilastirma',
    'name' => 'Leasing mi Kredi mi? Maliyet Karşılaştırma',
    'menu_label' => 'Leasing mi Kredi mi',
    'short_desc' => 'KDV, BSMV, KKDF ve paranın zaman değeri hesaba katılarak leasing ile banka kredisinin maliyet karşılaştırması.',
    'category' => 'faiz-ve-gecikme',
    'icon' => 'bank',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Leasing ile krediyi taksit tutarına bakarak karşılaştırmak yanıltır; KDV\'nin ödenme zamanı, BSMV ve KKDF, peşinat ve satın alma opsiyonu iki yolda farklıdır. Bu yüzden iki yolun nakit çıkışları aynı iskonto oranıyla bugüne indirgenir.',
    'content' => <<<'HTML'
<h2>Leasing mi kredi mi: neye göre karar verilir?</h2>
<p>Bir makineyi, aracı ya da ekipmanı finanse etmenin iki yaygın yolu vardır: banka kredisiyle satın almak ya da finansal kiralama (leasing) şirketinden kiralamak. Taksitleri yan yana koymak yanıltır; iki yolda <strong>KDV'nin ödenme zamanı</strong>, kredi faizine eklenen <strong>BSMV ve KKDF</strong>, peşinat, dosya masrafı ve satın alma opsiyonu farklıdır. Doğrusu, iki yolun aylık nakit çıkışlarını aynı iskonto oranıyla bugüne indirgeyip <strong>net bugünkü değerlerini</strong> (NBD) karşılaştırmaktır; düşük NBD daha ucuzdur.</p>

<h2>Hesap nasıl yapılır?</h2>
<ul>
<li><strong>Kredi:</strong> varlık bedeli kadar kredi kullanılır. Taksit, kredi aracındaki yöntemle bulunur: aylık faize BSMV ve KKDF eklenir (vergili oran = faiz × (1 + (KKDF + BSMV) / 100)) ve eşit taksit formülü uygulanır; son taksitte kuruş farkı düzeltilir. Malın KDV'si alımda peşin ödenir; tahsis ücreti BSMV'siyle ödenir (ticari kredide %5, tüketici kredisinde %15: tüketici kredilerinde lehe alınan paraların tamamına %15 uygulanır).</li>
<li><strong>Leasing:</strong> peşinat ve dosya masrafı başta (dosya masrafı kiralama bedelinin parçası sayıldığından kiranın KDV oranıyla), kira her ay, satın alma opsiyonu son ayda ödenir; her ödemeye KDV eklenir. Araca teklifteki kira tutarını girersiniz. Kiraya BSMV ya da KKDF eklenmez.</li>
<li><strong>KDV indirimi:</strong> KDV mükellefi işletme ödediği KDV'yi ertesi ay beyannamesinde indirebilir. Araç bunu ertesi ay geri gelen nakit sayar; devreden KDV'niz varsa ya da indirim yapamıyorsanız "İndirilemez" seçin, KDV maliyete eklenir.</li>
<li><strong>NBD:</strong> her ayın nakit çıkışı 1 / (1 + iskonto)<sup>ay</sup> ile çarpılıp toplanır. İskonto oranı, işletmenin parasının alternatif aylık getirisidir (ör. mevduat ya da sermaye maliyeti).</li>
</ul>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Vergili aylık oran</td><td>Faiz × (1 + (KKDF + BSMV) ÷ 100)</td></tr>
<tr><td>Kredi taksiti</td><td>Bedel × i ÷ (1 − (1 + i)<sup>−n</sup>)</td></tr>
<tr><td>Kredi nakit akışı</td><td>Ay 0: KDV + tahsis; ay 1…n: taksit; ay 1: − KDV (indirim)</td></tr>
<tr><td>Leasing nakit akışı</td><td>Ay 0: peşinat + dosya (KDV'li); ay 1…n: kira × (1 + KDV); son ay: opsiyon; ertesi ay: − KDV</td></tr>
<tr><td>NBD</td><td>Σ nakit çıkışı ÷ (1 + iskonto)<sup>ay</sup></td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p>1.000.000 TL'lik (KDV hariç, %20 KDV'li) makine için 24 ay vadeli ticari kredinin aylık faizi %3,5'tir; BSMV %5, KKDF %0. Vergili oran %3,675 ve aylık taksit <strong>63.422,77 TL</strong>'dir; taksitler toplamı 1.522.146,65 TL eder. Tahsis ücreti 5.000 TL + BSMV = 5.250 TL. Aylık iskonto oranı %3 alındığında taksitlerin bugünkü değeri, peşin ödenip ertesi ay indirilen 200.000 TL KDV'nin zaman maliyeti (5.825,24 TL) ve tahsis ücretiyle kredi yolunun NBD'si <strong>1.085.174,32 TL</strong>'dir.</p>
<p>Leasing teklifi 24 ay × 60.000 TL + %20 KDV (peşinatsız) olsun. Kiraların bugünkü değeri 1.016.132,53 TL, her ay ödenip ertesi ay indirilen KDV'nin zaman maliyeti 5.919,22 TL; leasing NBD'si <strong>1.022.051,75 TL</strong>'dir. Bu varsayımlarla leasing yaklaşık <strong>63.122,57 TL</strong> daha ucuzdur. Sonuç, kira teklifine ve iskonto oranına duyarlıdır.</p>

<h2>Leasing teklifindeki faiz oranı</h2>
<p>Teklifte genellikle yalnız kira yazar. Kiranın içerdiği aylık faiz, kiraların bugünkü değerini finanse edilen bedele eşitleyen orandır (iç verim oranı). Yukarıdaki teklifte 1.000.000 TL'lik makine için 24 ay boyunca 60.000 TL kira (KDV hariç, peşinatsız, opsiyonsuz) ödenir; bu akışın iç verim oranı aylık %3,149, yıllık bileşik yaklaşık %45,07'dir. Kredinin BSMV'li oranı aylık %3,675 olduğundan farkın çoğu buradan gelir. Kendi teklifinizin oranını <a href="/araclar/net-bugunku-deger-hesaplama">net bugünkü değer hesaplama</a> aracında yatırım tutarına finanse edilen bedeli, dönem akışlarına kiraları (aylık dönemle) yazarak bulabilirsiniz; peşinat varsa bedelden düşülür, opsiyon bedeli son aya eklenir.</p>

<h2>Leasingin muhasebe kaydı</h2>
<p>VUK mük. md. 290'a göre kiracı, kiralanan kıymeti kullanma hakkını ve sözleşmeden doğan borcu, kıymetin rayiç bedeli ile kira ödemelerinin bugünkü değerinden düşük olanıyla aktifleştirir; kıymet kiracının aktifinde amortismana tabi tutulur. Her kira ödemesi borç anaparası ve faiz gideri olarak ayrılır. Kalan borca her dönem aynı faiz oranı uygulanır. Örnekteki teklifte ilk ay kalan borç 1.000.000 TL'ye %3,149 uygulanınca 60.000 TL'lik kiranın 31.491,27 TL'si faiz gideri, 28.508,73 TL'si anapara ödemesidir. Borç azaldıkça faiz payı küçülür.</p>
<p>Vergi uygulamasında bir kiralamanın finansal kiralama sayılması için mük. md. 290/3'teki durumlardan birinin bulunması yeterlidir: süre sonunda mülkiyetin kiracıya geçmesi, kiracıya rayiç bedelden düşük bir bedelle satın alma hakkı tanınması, kira süresinin kıymetin ekonomik ömrünün %80'inden fazlasını kapsaması ya da kiraların bugünkü değerinin rayiç bedelin %90'ını aşması. Sözleşmenin tanımı 6361 sayılı Kanun md. 18'dedir; md. 22'ye göre sözleşme yazılı ya da Kurulun kabul ettiği elektronik yöntemle kurulur ve sicile tescil edilir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Yalnız taksitleri toplamak:</strong> paranın zaman değeri ve KDV'nin ödenme zamanı atlanırsa sonuç yanıltır.</li>
<li><strong>Kredi faizine BSMV'yi eklememek:</strong> ticari kredide faiz üzerinden %5 BSMV alınır; taksit buna göre yükselir.</li>
<li><strong>Teşvikli makinede genel oranı kullanmak:</strong> yatırım teşvik belgeli makine ve teçhizatın finansal kiralamasında indirimli KDV uygulanabilir; teklifinizdeki oranı seçin.</li>
<li><strong>Binek otomobilde gider kısıtını unutmak:</strong> binek otomobil kira ve amortismanında gider kısıtlaması vardır; bunun için <a href="/araclar/binek-oto-gider-kisitlamasi-hesaplama">binek oto gider kısıtlaması hesaplama</a> aracına bakın.</li>
</ul>

<h2>Yasal dayanak ve varsayımlar</h2>
<p>Finansal kiralama işlemlerinde, işleme konu malın tabi olduğu KDV oranı uygulanır (2007/13033 sayılı Kararname md. 1/2; teşvik belgeli yatırım malları için (I) sayılı listedeki istisnalar). Kredi faizine ve tahsis ücretine BSMV (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Kanun</a> md. 28; 98/11591 sayılı BKK eki md. 1/1-ğ ve 1/1-h, 7345 sayılı CK: tüketici kredilerinde lehe alınan paralar %15, diğerleri %5) ve tüketici kredilerinde KKDF eklenir; yürürlükteki BSMV ve KKDF oranları kullanılır. Finansal kiralama bedeline BSMV ve KKDF eklenmez; teklifte ayrıca bir vergi ya da masraf gösteriliyorsa kira tutarına dahil edin. Amortisman iki yolda da varlığı kullanan işletmede ayrıldığından (VUK mük. md. 290) vergi kalkanı karşılaştırmaya katılmamıştır. Hesaplama bilgilendirme amaçlıdır; finansman kararı için teklif koşullarını ve vergi durumunuzu birlikte değerlendirin.</p>
<p>Kredi taksiti ve ödeme planı için <a href="/araclar/kredi-hesaplama">kredi hesaplama</a>, farklı nakit akışlarını karşılaştırmak için <a href="/araclar/net-bugunku-deger-hesaplama">net bugünkü değer hesaplama</a>, varlığın amortismanı için <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> araçlarına bakabilirsiniz.</p>
HTML,
    'faq' => [
        ['q' => 'Leasing mi kredi mi daha avantajlı?', 'a' => 'Kesin bir cevabı yoktur; teklifin kira tutarına, kredi faizine, peşinata ve paranın alternatif getirisine bağlıdır. İki yolun aylık nakit çıkışlarını aynı iskonto oranıyla bugüne indirgeyip net bugünkü değerleri karşılaştırmak en doğru yöntemdir.'],
        ['q' => 'Leasingde KDV oranı nedir?', 'a' => 'Finansal kiralamada kiralanan malın tabi olduğu KDV oranı uygulanır; çoğu makine ve araçta %20\'dir. Yatırım teşvik belgeli makine ve teçhizat için indirimli oran uygulanabilir; teklifteki oranı esas alın.'],
        ['q' => 'Leasing kirasına BSMV ve KKDF eklenir mi?', 'a' => 'Finansal kiralama bedeli KDV\'ye tabidir; araç kiraya BSMV ya da KKDF eklemez. Banka kredisinde ise faiz üzerinden BSMV (ticari %5) ve tüketici kredilerinde KKDF alınır.'],
        ['q' => 'KDV indirimi karşılaştırmayı nasıl etkiler?', 'a' => 'Kredili alımda malın KDV\'si başta tek seferde ödenir, leasingde ise kirayla birlikte aylara yayılır. KDV ertesi ay indirilebiliyorsa fark yalnız bir aylık finansman maliyetidir; indirilemiyorsa KDV doğrudan maliyete eklenir.'],
        ['q' => 'İskonto oranı olarak ne girmeliyim?', 'a' => 'İşletmenizin parasını değerlendirebileceği aylık getiri oranını ya da sermaye maliyetini girin; ör. mevduat faizi ya da kredi faizi. İskonto oranı yükseldikçe ödemeleri ileriye yayan seçenek avantajlı hâle gelir.'],
        ['q' => 'Leasing faizi nasıl hesaplanır?', 'a' => 'Araç leasing faizini türetmez; leasing şirketinin teklif ettiği aylık kira tutarını girersiniz. Teklifteki örtük faiz, kiraların bugünkü değerini finanse edilen bedele eşitleyen orandır: 1.000.000 TL için 24 ay × 60.000 TL kirada aylık yaklaşık %3,149\'dur. Peşinat, opsiyon ve dosya masrafı da bu hesaba katılır.'],
        ['q' => 'Leasing kirasının tamamı gider yazılır mı?', 'a' => 'Hayır. VUK mük. md. 290\'a göre kiralanan kıymet kiracının aktifine alınır ve amortisman ayrılır; her kira ödemesi anapara ve faiz olarak ayrılır, yalnız faiz kısmı finansman gideridir. Anapara kısmı finansal kiralama borcunu azaltır.'],
        ['q' => 'Amortisman ve vergi avantajı hesaba katılıyor mu?', 'a' => 'Her iki yolda da varlık işletmenin aktifinde amortismana tabi tutulduğu için amortisman etkisi aynı kabul edilir. Faiz ve kira içindeki finansman giderinin vergi etkisi bu sade karşılaştırmaya dahil değildir.'],
    ],
];
