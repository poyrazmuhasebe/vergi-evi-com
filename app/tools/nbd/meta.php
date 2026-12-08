<?php
declare(strict_types=1);

return [
    'slug' => 'net-bugunku-deger-hesaplama',
    'name' => 'Net Bugünkü Değer ve İç Verim Oranı Hesaplama',
    'menu_label' => 'NBD ve İVO',
    'short_desc' => 'Yatırım projelerinin net bugünkü değerini, iç verim oranını, geri ödeme sürelerini ve kârlılık endeksini nakit akışlarından hesaplayın.',
    'keywords' => 'net bugünkü değer, nbd, npv, iç verim oranı, ivo, irr, geri ödeme süresi, yatırım analizi, proje değerlendirme, iskonto oranı',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'briefcase',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Bir yatırımın gelecekteki nakit akışları iskonto oranıyla bugüne indirilip başlangıç yatırımı düşülünce net bugünkü değer (NBD) çıkar; sonuç pozitifse yatırım beklenen getirinin üzerinde değer yaratır. İç verim oranı (İVO) ve geri ödeme süresi de aynı tabloda.',
    'content' => <<<'HTML'
<h2>Net bugünkü değer ve iç verim oranı nedir?</h2>
<p>Bir yatırımın getirisi, bugün harcanan paraya karşılık ileride elde edilecek nakit akışlarından oluşur. Bugünkü 1 TL ile beş yıl sonraki 1 TL aynı değerde değildir; aradaki fark, paranın başka bir yerde değerlendirilseydi kazanacağı getiridir. <strong>Net bugünkü değer (NBD)</strong>, gelecekteki nakit akışlarını bu getiri oranıyla (iskonto oranı) bugüne indirger ve başlangıç yatırımını düşer. Sonuç pozitifse yatırım, beklenen getirinin üzerinde değer yaratır.</p>
<p><strong>İç verim oranı (İVO)</strong> ise NBD'yi tam olarak sıfıra eşitleyen iskonto oranıdır; yatırımın kendi içsel getirisini gösterir. İVO, sermaye maliyetinden ya da beklenen getiriden yüksekse yatırım genellikle cazip kabul edilir. Bu araç ayrıca geri ödeme süresini, iskontolu geri ödeme süresini ve kârlılık endeksini hesaplar.</p>

<h2>Formül</h2>
<ul>
<li><code>NBD = Σ CF<sub>t</sub> ÷ (1 + r)<sup>t</sup> − I<sub>0</sub></code> (t = 1 … n; CF<sub>t</sub> t. dönem sonu nakit akışı, r dönem iskonto oranı, I<sub>0</sub> başlangıç yatırımı)</li>
<li><code>İVO: Σ CF<sub>t</sub> ÷ (1 + İVO)<sup>t</sup> − I<sub>0</sub> = 0</code> eşitliğini sağlayan oran</li>
<li><code>Kârlılık endeksi = gelecek akışların bugünkü değeri ÷ I<sub>0</sub></code></li>
<li><code>Geri ödeme süresi = kümülatif akışın sıfıra ulaştığı dönem</code> (son dönem içinde akışın eşit dağıldığı varsayımıyla kesirli)</li>
</ul>
<p>Excel karşılıkları: NBD için <code>=NPV(oran; 1. dönem:son dönem) − yatırım</code> (Türkçe Excel'de <code>NBD</code>), İVO için <code>=IRR(−yatırım; akışlar)</code> (Türkçe Excel'de <code>İÇ_VERİM_ORANI</code>). Excel'in NPV işlevi ilk değeri de bir dönem iskonto eder; bu yüzden başlangıç yatırımı işlevin dışında düşülür.</p>
<p>İVO kapalı bir formülle bulunamaz; araç −%99 ile %10.000 arasındaki oranları tarar, NBD'nin işaret değiştirdiği her aralığı ikiye bölme yöntemiyle daraltır, tarama sonuç vermezse Newton yöntemini dener. Aylık dönemde yıllık iskonto oranı aylık bileşik eşdeğerine çevrilir: <code>(1 + yıllık oran)<sup>1/12</sup> − 1</code>; bulunan aylık İVO da aynı yolla yıllığa çevrilerek gösterilir.</p>

<h2>Örnek hesaplama</h2>
<p>Bir işletme 40.000 TL'lik bir makine almayı düşünüyor. Makinenin beş yıl boyunca yıl sonlarında sırasıyla 8.000, 9.200, 10.000, 12.000 ve 14.500 TL net nakit girişi sağlaması bekleniyor. İşletmenin beklediği getiri yıllık %8'dir.</p>
<table>
<thead><tr><th>Yıl</th><th>Nakit akışı</th><th>İskonto çarpanı</th><th>Bugünkü değer</th><th>Kümülatif bugünkü değer</th></tr></thead>
<tbody>
<tr><td>0</td><td>−40.000,00</td><td>1,000000</td><td>−40.000,00</td><td>−40.000,00</td></tr>
<tr><td>1</td><td>8.000,00</td><td>0,925926</td><td>7.407,41</td><td>−32.592,59</td></tr>
<tr><td>2</td><td>9.200,00</td><td>0,857339</td><td>7.887,52</td><td>−24.705,08</td></tr>
<tr><td>3</td><td>10.000,00</td><td>0,793832</td><td>7.938,32</td><td>−16.766,75</td></tr>
<tr><td>4</td><td>12.000,00</td><td>0,735030</td><td>8.820,36</td><td>−7.946,39</td></tr>
<tr><td>5</td><td>14.500,00</td><td>0,680583</td><td>9.868,46</td><td>1.922,06</td></tr>
</tbody>
</table>
<ul>
<li><strong>NBD:</strong> 41.922,06 − 40.000 = <strong>1.922,06 TL</strong>. Pozitif olduğu için yatırım %8'lik getirinin üzerinde değer yaratıyor.</li>
<li><strong>İVO:</strong> yaklaşık <strong>%9,63</strong>; beklenen %8'den yüksek.</li>
<li><strong>Kârlılık endeksi:</strong> 41.922,06 ÷ 40.000 = <strong>1,0481</strong>.</li>
<li><strong>Geri ödeme süresi:</strong> dördüncü yıl sonunda kümülatif akış −800 TL'dir; 800 ÷ 14.500 = 0,06 yıl eklenerek <strong>4,06 yıl</strong>.</li>
<li><strong>İskontolu geri ödeme süresi:</strong> 4 + 7.946,39 ÷ 9.868,46 = <strong>4,81 yıl</strong>.</li>
</ul>
<p>Aynı projede altıncı yıl 9.000 TL'lik bir yenileme gideri (−9.000) eklenirse NBD −3.749,47 TL'ye düşer ve yatırım %8 getiri beklentisini karşılamaz hâle gelir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li><strong>Birden fazla İVO:</strong> Nakit akışlarının işareti birden fazla kez değişiyorsa (ör. yatırım, gelirler, sonra büyük bir söküm ya da yenileme gideri) NBD'yi sıfırlayan birden çok oran olabilir. Örneğin −100, +230, −132 akışlarının hem %10 hem %20 İVO'su vardır. Bu durumda araç bulduğu tüm oranları gösterir ve uyarı verir; karar NBD'ye göre verilmelidir.</li>
<li><strong>Çözümsüz durum:</strong> Bazı akışlarda NBD hiçbir oranda sıfır olmaz (ör. −100, +300, −250). Tüm akışlar aynı işaretteyse de İVO tanımsızdır.</li>
<li>Nakit akışları kâr değil, nakittir: amortisman gibi nakit çıkışı olmayan giderleri eklemeyin, vergi ödemelerini ve işletme sermayesi değişimlerini akışa katın. Tutarları KDV hariç girin.</li>
<li>İskonto oranı akışlarla tutarlı olmalıdır: akışlar enflasyon dahil (nominal) tahmin edildiyse nominal oran, sabit fiyatlarla tahmin edildiyse reel oran kullanılır.</li>
<li>Farklı büyüklükteki projeleri karşılaştırırken İVO yanıltıcı olabilir; daha yüksek NBD, işletmeye daha fazla değer katan seçenektir. Kârlılık endeksi sınırlı bütçede projeleri sıralamaya yardım eder.</li>
<li>Geri ödeme süresi riskin ve likiditenin kaba bir göstergesidir; geri ödeme sonrasındaki akışları dikkate almaz.</li>
</ul>
<p>Vadeli bir alacağın bugünkü değerini bulmak için <a href="/araclar/iskonto-hesaplama">iskonto hesaplama</a>, satış hedefini belirlemek için <a href="/araclar/basabas-noktasi-hesaplama">başabaş noktası hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Dayanak</h2>
<p>NBD ve İVO, yatırım projelerinin değerlendirilmesinde kullanılan finansal yönetim yöntemleridir; yasal bir oran veya parametre içermez. Sonuçlar girilen tahminlere dayanır ve yatırım tavsiyesi niteliği taşımaz.</p>
HTML,
    'faq' => [
        ['q' => 'Net bugünkü değer nasıl hesaplanır?', 'a' => 'Her dönemin nakit akışı (1 + iskonto oranı) üzeri dönem sayısına bölünerek bugüne indirgenir, bu değerler toplanır ve başlangıç yatırımı düşülür. 40.000 TL yatırım, 8.000–14.500 TL arası beş yıllık akış ve %8 oranla NBD 1.922,06 TL çıkar.'],
        ['q' => 'NBD pozitifse ne anlama gelir?', 'a' => 'Yatırımın, iskonto oranı kadar getiriyi sağladıktan sonra bugünkü değerle ek değer yarattığı anlamına gelir. NBD sıfırsa getiri tam olarak iskonto oranına eşittir, negatifse beklenen getiri karşılanmaz.'],
        ['q' => 'İç verim oranı ile NBD farklı sonuç verirse hangisi esas alınır?', 'a' => 'Birbirini dışlayan projelerde ya da akışların işareti birden fazla kez değiştiğinde NBD esas alınır. İVO, proje büyüklüğünü dikkate almaz ve birden çok değer alabilir.'],
        ['q' => 'Neden birden fazla İVO çıkabiliyor?', 'a' => 'Nakit akışlarının işareti birden fazla kez değiştiğinde NBD eğrisi sıfır çizgisini birden çok noktada kesebilir. Örneğin −100, +230, −132 akışında hem %10 hem %20 oranında NBD sıfırdır.'],
        ['q' => 'Excel\'deki NPV sonucu bu araçtan neden farklı çıkıyor?', 'a' => 'Excel\'in NPV (NBD) işlevi listedeki ilk tutarı da bir dönem iskonto eder. Başlangıç yatırımını listeye katarsanız sonuç bir dönem fazla iskonto edilmiş olur; doğru kullanım =NPV(oran; 1. dönem:son dönem) − yatırımdır.'],
        ['q' => 'Aylık nakit akışlarında oran nasıl kullanılır?', 'a' => 'Dönem tipini aylık seçin ve yıllık iskonto oranını girin. Araç oranı aylık bileşik eşdeğere çevirir (yıllık %12 için aylık yaklaşık %0,9489) ve İVO\'yu hem aylık hem yıllık eşdeğer olarak gösterir.'],
    ],
];
