<?php
declare(strict_types=1);

return [
    'slug' => 'kdv2-sorumlu-sifatiyla-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Sorumlu Sıfatıyla KDV (KDV-2) ve Yurt Dışı Hizmet Stopajı Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'short_desc' => 'Yurt dışındaki bir firmadan hizmet aldığınızda sorumlu sıfatıyla ödenecek KDV-2 ve dar mükellef stopajı; net ödeme sözleşmesinde brüte çevirme.',
    'intro' => 'Yurt dışındaki bir firmadan alınıp Türkiye\'de yararlanılan hizmetin KDV\'sini yabancı firma değil alıcı öder ve sorumlu sıfatıyla (KDV-2) beyan eder. Çifte vergilendirmeyi önleme anlaşmasındaki stopaj oranını kendiniz girebilirsiniz.',
    'content' => <<<'HTML'
<h2>KDV-2 nedir?</h2>
<p>Türkiye'de ikametgâhı, işyeri, kanuni merkezi ve iş merkezi bulunmayan bir yabancı firmadan hizmet aldığınızda ve hizmetten Türkiye'de yararlandığınızda, KDV'yi yabancı firma değil hizmeti alan siz ödersiniz (KDVK md. 9/1). Bu "sorumlu sıfatıyla" ödenen KDV, <strong>2 No.lu KDV beyannamesiyle</strong> beyan edilir; ödendikten sonra 1 No.lu beyannamede indirilir. Tevkifat tamdır: KDV'nin tamamı alıcıca beyan edilir.</p>
<p>Ödeme dar mükellef bir kuruma ya da kişiye yapılıyorsa ve ödemenin niteliği vergi kesintisine konuysa (serbest meslek kazancı, gayrimaddi hak bedeli, internet reklam hizmeti, gayrimenkul kirası gibi) ayrıca stopaj yapılır ve muhtasar beyannameyle beyan edilir.</p>

<h2>Nasıl hesaplanır?</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Brüt bedel (fatura bedeli girildiyse)</td><td>tutar × kur</td></tr>
<tr><td>Brüt bedel (net ödeme girildiyse)</td><td>net ÷ (1 − stopaj oranı)</td></tr>
<tr><td>Stopaj</td><td>brüt × stopaj oranı (net ödemede brüt − net)</td></tr>
<tr><td>Karşı tarafa ödenen</td><td>brüt − stopaj</td></tr>
<tr><td>KDV-2</td><td>brüt × KDV oranı</td></tr>
</tbody>
</table>
<p>KDV matrahına, işlem dolayısıyla alınan vergiler de girer (KDVK md. 24/b). Bu nedenle KDV-2, stopaj düşülmeden önceki brüt bedel üzerinden hesaplanır.</p>
<table>
<thead><tr><th>Ödeme türü (dar mükellefe)</th><th>İç mevzuat oranı</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Serbest meslek kazancı (kurum)</td><td>%20</td><td>2009/14593 s. BKK</td></tr>
<tr><td>Gayrimaddi hak: lisans, telif, marka, know-how (kurum)</td><td>%20</td><td>2009/14593 s. BKK</td></tr>
<tr><td>İnternet reklam hizmeti (kurum)</td><td>%15</td><td>2009/14593 s. BKK (476 s. CK ile)</td></tr>
<tr><td>Gayrimenkul kirası (kurum)</td><td>%20</td><td>2009/14593 s. BKK</td></tr>
<tr><td>Serbest meslek kazancı (gerçek kişi)</td><td>%20</td><td>GVK md. 94, 2009/14592 s. BKK</td></tr>
</tbody>
</table>
<p>Çifte vergilendirmeyi önleme anlaşması (ÇVÖA) daha düşük oran öngörüyorsa ve karşı taraf mukimlik belgesi verdiyse anlaşma oranı uygulanır; bu oranı stopaj alanına yazın.</p>
<p>1 Ocak 2027'den itibaren Bahamalar ve Curaçao'da yerleşik ya da faal olanlara yapılan ödemelerden, hizmetin türüne bakılmaksızın %30 vergi kesilir (KVK md. 30/7, GVK md. 94, ikinci fıkra). Emsaline uygun fiyatla alınan mal ve iştirak hissesinde oran %0'dır; yurt dışı finans kuruluşlarından borçlanmanın ana para, faiz ve kâr payı ödemeleri ile sigorta ve reasürans ödemelerinden bu Karara göre kesinti yapılmaz. Bu istisnalara girmeyen bir hizmet alıyorsanız stopaj alanına 30 yazın.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Yazılım lisansı, brüt 10.000 USD, kur 42,50:</strong> Brüt bedel 425.000,00 TL. Stopaj %20 = 85.000,00 TL; yabancı firmaya 340.000,00 TL ödenir. KDV-2 %20 = <strong>85.000,00 TL</strong>; bu tutar ödendiği dönemde indirilir.</p>
<p><strong>İnternet reklamı, net 50.000 TL (stopaj sizde):</strong> Brüt 50.000 ÷ 0,85 = 58.823,53 TL; stopaj 8.823,53 TL; KDV-2 58.823,53 × %20 = <strong>11.764,71 TL</strong>. Toplam nakit çıkışı 70.588,24 TL.</p>
<p><strong>Anlaşma oranıyla:</strong> Aynı lisans için anlaşma oranı %10 ise stopaj 42.500,00 TL olur; KDV-2 değişmez (85.000,00 TL), çünkü KDV anlaşmalardan etkilenmez.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Net ödemede KDV-2'yi net tutar üzerinden hesaplamak: matrah stopaj dahil brüt bedeldir.</li>
<li>Her yurt dışı ödemesinde stopaj yapmak: bulut barındırma, kargo gibi ticari kazanç niteliğindeki hizmetler genellikle kesintiye konu olmaz.</li>
<li>Mukimlik belgesi olmadan anlaşma oranını uygulamak.</li>
<li>Hizmetten tamamen yurt dışında yararlanıldığı hâlde KDV-2 beyan etmek (KDVK md. 6/b).</li>
<li>KDV-2'yi ödemeden 1 No.lu beyannamede indirim konusu yapmak.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 6/b, 9/1, 24/b ve 29; KDV Genel Uygulama Tebliği I/C-2.1.2</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 30 ve 2009/14593 sayılı BKK</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 94 ve 2009/14592 sayılı BKK</li>
<li>11344 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260519.htm">RG 19.05.2026/33258</a>; yalnız nükleer santral istihkakına %1 bendi ekledi)</li>
<li>12107 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261210-3.pdf">RG 10.12.2026, sayı 33456</a>): vergi kesintisi yapılacak ülkeler, 01.01.2027'den itibaren</li>
</ul>
<p>Stopaj oranları son olarak 28.12.2026'da kontrol edildi; döviz cinsinden bedelde esas alınacak kur tarihini ayrıca kontrol edin.</p>

<h2>Yurt dışı hizmet alımında öbür vergiler</h2>
<ul>
<li><a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplama</a> (yurt içi kısmi tevkifat)</li>
<li><a href="/araclar/stopaj-hesaplama">Stopaj hesaplama</a></li>
<li><a href="/araclar/kdv-beyannamesi-hesaplama">KDV beyannamesi hesaplama</a></li>
<li><a href="/araclar/kur-farki-hesaplama">Kur farkı hesaplama</a></li>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
</ul>
HTML,
    'faq' => [
        ['q' => 'KDV-2 ne zaman verilir?', 'a' => '2 No.lu KDV beyannamesi, hizmet bedelinin ödendiği ya da tahakkuk ettiği ayı izleyen ayda verilir; beyan ve ödeme günü için güncel tebliğ düzenlemesini ve vergi takvimini kontrol edin.'],
        ['q' => 'KDV-2 olarak ödenen KDV indirilebilir mi?', 'a' => 'Evet. Sorumlu sıfatıyla beyan edilip ödenen KDV, ödendiği dönemin 1 No.lu KDV beyannamesinde indirilecek KDV olarak dikkate alınabilir; bu nedenle KDV indirimi yapabilen işletme için net maliyet çoğunlukla yalnız stopajdır.'],
        ['q' => 'KDV-2 matrahına stopaj dahil mi?', 'a' => 'Evet. KDVK md. 24/b\'ye göre işlem dolayısıyla alınan vergiler KDV matrahına girer; KDV-2, stopaj düşülmeden önceki brüt bedel üzerinden hesaplanır.'],
        ['q' => 'Net ödemede brüt bedel nasıl bulunur?', 'a' => 'Net tutar (1 − stopaj oranı) değerine bölünür. %15 stopajlı 50.000 TL net reklam ödemesinin brütü 58.823,53 TL, stopajı 8.823,53 TL\'dir.'],
        ['q' => 'Google veya Meta reklam ödemelerinde stopaj oranı nedir?', 'a' => 'Dar mükellef kurumlara internet reklam hizmeti karşılığı yapılan ödemelerde iç mevzuat oranı %15\'tir. Hizmetten Türkiye\'de yararlanıldığı için KDV-2 de beyan edilir.'],
        ['q' => 'Yurt dışından yazılım lisansı alırken stopaj var mı?', 'a' => 'Yazılım lisansı gibi gayrimaddi hak bedellerinde dar mükellef kuruma ödemede iç mevzuat oranı %20\'dir; anlaşma daha düşük oran öngörüyorsa ve mukimlik belgesi varsa anlaşma oranı uygulanır.'],
        ['q' => 'Çifte vergilendirmeyi önleme anlaşması KDV\'yi etkiler mi?', 'a' => 'Hayır. Anlaşmalar gelir ve kurumlar vergisini kapsar; KDV-2 tutarı anlaşma oranından etkilenmez.'],
        ['q' => 'Her yurt dışı hizmet alımında stopaj yapılır mı?', 'a' => 'Hayır. Kesinti yalnız kanunda sayılan ödemelerde yapılır. Ticari kazanç niteliğindeki hizmetlerde (ör. bulut barındırma, kargo) dar mükellef kurumdan genellikle kesinti yapılmaz; ödeme türünü "diğer hizmet" seçin.'],
    ],
    'settings' => [
        ['kdv2_stopaj_serbest_meslek_kurum', '20', 'KDV-2: dar mükellef kuruma serbest meslek ödemesinde vergi kesintisi (%; 2009/14593 s. BKK)', 102],
        ['kdv2_stopaj_gayrimaddi_kurum', '20', 'KDV-2: dar mükellef kuruma gayrimaddi hak (lisans, telif, marka) ödemesinde kesinti (%; 2009/14593 s. BKK md. 1/11)', 103],
        ['kdv2_stopaj_reklam_kurum', '15', 'KDV-2: dar mükellef kuruma internet reklam hizmeti ödemesinde kesinti (%; 2009/14593 s. BKK, 476 s. CK)', 104],
        ['kdv2_stopaj_kira_kurum', '20', 'KDV-2: dar mükellef kuruma gayrimenkul kirası ödemesinde kesinti (%; 2009/14593 s. BKK md. 1/3)', 105],
        ['kdv2_stopaj_serbest_meslek_gercek', '20', 'KDV-2: dar mükellef gerçek kişiye serbest meslek ödemesinde kesinti (%; GVK md. 94, 2009/14592 s. BKK)', 106],
    ],
];
