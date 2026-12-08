<?php
declare(strict_types=1);

return [
    'slug' => 'tapu-harci-hesaplama',
    'name' => 'Tapu Harcı Hesaplama',
    'menu_label' => 'Tapu Harcı',
    'short_desc' => 'Satış bedeli ve emlak vergisi değerine göre alıcı ve satıcının tapu harcını, döner sermaye ücretini ve toplam tapu masrafını hesaplayın.',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'bank',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Satışta tapu harcı alıcı ve satıcı için ayrı ayrı binde 20 oranında alınır; harca tapu müdürlüğünün yöresel katsayısıyla belirlenen döner sermaye ücreti eklenince toplam tapu masrafı ortaya çıkar.',
    'content' => <<<'HTML'
<h2>Tapu harcı nasıl hesaplanır?</h2>
<p>Gayrimenkul satışında tapu harcı, 492 sayılı Harçlar Kanunu'na bağlı (4) sayılı tarifenin "I-Tapu işlemleri" bölümünün 20/a maddesine göre alınır. Satışta hem devreden (satıcı) hem devralan (alıcı) için ayrı ayrı <strong>binde 20</strong> oranında harç hesaplanır; toplam yük satış bedelinin yüzde 4'üdür. Her taraf kendi payından sorumludur; taraflar harcın tamamını birinin ödemesini aralarında kararlaştırabilir.</p>
<p><code>Alıcı harcı = Satıcı harcı = Matrah × 20 / 1.000</code></p>

<h2>Harç matrahı: beyan edilen bedel ve emlak vergisi değeri</h2>
<p>Harç, tarafların beyan ettiği gerçek devir bedeli üzerinden alınır; ancak bu bedel taşınmazın emlak vergisi değerinden az olamaz (Harçlar Kanunu md. 63). 7566 sayılı Kanun (Resmî Gazete 19.12.2025, sayı 33112) ile tarifedeki ifade "emlak vergisi değerinden az olmamak üzere beyan edilen devir ve iktisap bedeli" olarak kanunun 63. maddesiyle uyumlu hale getirilmiştir. Beyan edilen bedel emlak vergisi değerinden düşükse araç harcı emlak vergisi değeri üzerinden hesaplar.</p>
<p>Gerçek bedelin altında beyan yapıldığı sonradan tespit edilirse aradaki farka isabet eden harç ikmalen veya re'sen tarh edilir. 7566 sayılı Kanunla Harçlar Kanunu md. 63'ün dördüncü fıkrasındaki vergi ziyaı cezası "yüzde 25 nispetinde" olmaktan çıkarılıp "bir kat" olarak düzenlenmiştir; ayrıca gecikme faizi uygulanır. Bu nedenle düşük bedel beyanı, kısa vadeli bir tasarruf gibi görünse de sonradan harç farkının yanında farkın bir katı kadar ceza doğurabilir.</p>
<p>2026 yılı emlak vergisi değerleri, 7566 sayılı Kanunla değiştirilen Emlak Vergisi Kanunu geçici 23. madde uyarınca 2025 yılı vergi değerlerinin iki kat fazlasını (yani üç katını) geçemez; bu değer harç matrahının alt sınırı olarak da kullanılır. Değeri <a href="/araclar/emlak-vergisi-hesaplama">emlak vergisi hesaplama</a> aracındaki açıklamalardan veya belediyeden öğrenebilirsiniz.</p>

<h2>Döner sermaye ücreti</h2>
<p>Tapu harcından ayrı olarak, Tapu ve Kadastro Genel Müdürlüğü döner sermaye işletmesi adına işlem başına ücret alınır. Ücret, yıllık tarife cetvelindeki gösterge tutarı ile işlemin yapıldığı tapu müdürlüğünün <strong>yöresel katsayısının</strong> çarpımıdır. Araç 2026 göstergesini 2.227 TL olarak kullanır; katsayı il ve ilçeye göre değişir ve yayımlanmış resmî bir katsayı listesi bulunmadığından katsayıyı işlemi yapacağınız tapu müdürlüğünden öğrenip girmeniz gerekir. Tarife cetvelindeki ifadeye göre döner sermaye ücretine KDV dahildir (2023 cetvelinde de aynı ifade yer alır). Aynı işlemde birden fazla taşınmaz varsa her ilave taşınmaz için ilave işlem ücreti (2026 tarifesinde 307 TL'lik ilave gösterge) uygulanabilir. TKGM 2026 yılı (I) sayılı tarife cetveline göre yetki alanı dışındaki müdürlükte yapılan işlemde ücretin iki katı tahsil edilir; yurt dışında yapılan işlemlerde ücret 4 kat alınır; tarafın yabancı olduğu işlemlerde ise taşınmaz veya bağımsız bölüm başına 20.868 TL sabit ek ücret uygulanır. Bu ek kalemler araçta hesaplanmaz; araç tek taşınmazın, Türk vatandaşları arasında ve kendi müdürlüğünde devrini esas alır.</p>

<h2>Örnek hesaplama</h2>
<p>Bir daire 3.000.000 TL'ye satılıyor; emlak vergisi değeri 2.400.000 TL, tapu müdürlüğünün yöresel katsayısı 1,50.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Harç matrahı</td><td>3.000.000 ≥ 2.400.000, beyan edilen bedel esas</td><td>3.000.000,00 TL</td></tr>
<tr><td>Alıcı tapu harcı</td><td>3.000.000 × 20 / 1.000</td><td>60.000,00 TL</td></tr>
<tr><td>Satıcı tapu harcı</td><td>3.000.000 × 20 / 1.000</td><td>60.000,00 TL</td></tr>
<tr><td>Döner sermaye ücreti</td><td>2.227 × 1,50</td><td>3.340,50 TL</td></tr>
<tr><td>Toplam tapu masrafı</td><td></td><td>123.340,50 TL</td></tr>
</tbody>
</table>
<p>Döner sermayeyi alıcı öderse alıcının toplam ödemesi 63.340,50 TL olur. Aynı taşınmaz için 1.500.000 TL beyan edilir ve emlak vergisi değeri 1.800.000 TL ise harç 1.800.000 TL üzerinden hesaplanır: tarafların her biri 36.000 TL, toplam 72.000 TL harç öder.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Hisseli satışta matrah, satılan payın bedeli ve o payın emlak vergisi değeridir.</li>
<li>2026 yılında ilk konut alımına özel indirimli bir tapu harcı oranı yoktur. Harçlar Kanunu md. 59 ve özel kanunlardaki istisnalar (ör. bazı kamu kurumları, kentsel dönüşüm kapsamındaki işlemler) ayrıca değerlendirilmelidir.</li>
<li>Tapu harcı alıcı için taşınmazın maliyetine eklenir; satışta değer artış kazancı hesabında da maliyet unsuru sayılır. Konutun satış kazancı için <a href="/araclar/deger-artis-kazanci-hesaplama">değer artış kazancı hesaplama</a> aracını kullanabilirsiniz.</li>
<li>Alım satımda emlakçıya ödenecek hizmet bedelini ve KDV'sini <a href="/araclar/emlakci-komisyonu-hesaplama">emlakçı komisyonu hesaplama</a> aracıyla bulabilirsiniz; bu bedel tapu harcından ayrıdır ve harç matrahına girmez.</li>
<li>Harç ve döner sermaye, randevu sırasında Web Tapu veya banka aracılığıyla işlemden önce ödenir; tutarlar tapu müdürlüğünün hesapladığı tahakkukla kesinleşir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 57, 63 ve (4) sayılı tarife I-20/a (7566 sayılı Kanun md. 6 ve 8 ile değişik, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">RG 19.12.2025/33112</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1319&amp;MevzuatTur=1&amp;MevzuatTertip=5">1319 sayılı Emlak Vergisi Kanunu</a> geçici 23. madde; Tapu ve Kadastro Genel Müdürlüğü Döner Sermaye İşletmesi 2026 yılı (I) sayılı tarife cetveli. Son kontrol: 23.11.2026. Kesin tutar, tapu müdürlüğünün işlem sırasında düzenlediği tahakkukla belirlenir.</p>
HTML,
    'faq' => [
        ['q' => 'Tapu harcı 2026\'da yüzde kaç?', 'a' => 'Alım-satımda alıcı ve satıcı için ayrı ayrı binde 20, toplamda yüzde 4\'tür. 3.000.000 TL\'lik satışta her taraf 60.000 TL, toplam 120.000 TL harç öder.'],
        ['q' => 'Tapu harcını kim öder?', 'a' => 'Harçlar Kanunu\'na göre alıcı ve satıcı kendi paylarını (binde 20) öder. Taraflar harcın tamamını birinin ödemesini kararlaştırabilir; döner sermaye ücretini uygulamada genellikle alıcı öder.'],
        ['q' => 'Satış bedeli emlak vergi değerinden düşük gösterilebilir mi?', 'a' => 'Hayır. Harç matrahı emlak vergisi değerinden az olamaz; düşük beyan edilirse harç emlak vergisi değeri üzerinden alınır. Gerçek bedelin altında beyan tespit edilirse farkın harcı, 7566 sayılı Kanunla bir kata çıkarılan vergi ziyaı cezası ve gecikme faiziyle birlikte alınır.'],
        ['q' => 'Döner sermaye ücreti ne kadar?', 'a' => '2026 tarifesinde gösterge 2.227 TL\'dir ve tapu müdürlüğünün yöresel katsayısıyla çarpılır. Katsayısı 1,50 olan bir müdürlükte ücret 3.340,50 TL olur. Katsayıyı tapu müdürlüğünden öğrenin.'],
        ['q' => 'İlk evini alanlara tapu harcı indirimi var mı?', 'a' => '2026 yılı için ilk konut alımına özel genel bir tapu harcı indirimi veya istisnası yoktur; alıcı ve satıcı binde 20 öder. Kanunlarda sayılan özel durumlar (bazı kamu kurumları, kentsel dönüşüm işlemleri gibi) ayrıca değerlendirilir.'],
    ],
    'settings' => [
        ['tapuharci_binde', '20', 'Tapu harcı – alım-satımda alıcı ve satıcı için ayrı ayrı (binde, 492 s. HK 4 s. tarife I-20/a)', 87],
        ['tapuharci_doner_gosterge', '2227', 'Tapu döner sermaye işlem ücreti göstergesi (TL; yöresel katsayı ile çarpılır, TKGM 2026 tarifesi)', 87],
    ],
];
