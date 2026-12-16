<?php
declare(strict_types=1);

return [
    'slug' => 'yeniden-degerleme-hesaplama',
    'name' => 'Yeniden Değerleme Hesaplama (VUK mük. 298/Ç)',
    'menu_label' => 'Yeniden Değerleme',
    'short_desc' => 'Amortismana tabi kıymetlerin VUK mük. 298/Ç yeniden değerlemesinde yeni brüt değer, birikmiş amortisman, özel fona alınacak değer artışı ve yeni amortisman tutarı.',
    'category' => 'donem-sonu-ve-degerleme',
    'icon' => 'layers',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Enflasyon düzeltmesi yapılmayan dönemlerde amortismana tabi kıymetler ve birikmiş amortismanları ilan edilen oranla güncellenebilir; yeniden değerleme isteğe bağlıdır ve değer artışı 522 hesaba alınır. Aynı yıl önceki geçici dönemde değerleme yaptıysanız yalnız kaydedilecek fark çıkar.',
    'content' => <<<'HTML'
<h2>Yeniden değerlemeyi kimler yapabilir?</h2>
<p>Vergi Usul Kanunu'nun mükerrer 298. maddesinin (Ç) fıkrası, enflasyon düzeltmesi şartlarının oluşmadığı dönemlerde, amortismana tabi iktisadi kıymetlerin ve bunlara ait birikmiş amortismanların ilan edilen yeniden değerleme oranıyla güncellenmesine imkân verir. Düzenleme 7338 sayılı Kanunla getirilmiş, uygulama esasları 537 Sıra No.lu VUK Genel Tebliği ile belirlenmiştir (Resmî Gazete 14.05.2022). Değerleme isteğe bağlıdır ve vergi ödemesi doğurmaz; asıl etkisi, kıymetin yeni değeri üzerinden daha yüksek amortisman ayrılması ve satışta kazancın daha gerçekçi hesaplanmasıdır.</p>
<p>Yeniden değerleme yapabilecek olanlar <strong>tam mükellef ve bilanço esasına göre defter tutan</strong> gelir ve kurumlar vergisi mükellefleridir; kollektif, adi komandit ve adi şirketler de buna dahildir. Dar mükellefler, işletme hesabı esasına göre defter tutanlar, serbest meslek kazanç defteri tutanlar, münhasıran altın ve gümüş alım satımı veya imalatı ile uğraşanlar ve defterlerini Türk parası dışında bir para birimiyle tutanlar kapsam dışıdır.</p>

<h2>Hangi kıymetler değerlenir?</h2>
<p>Değerleme yapılan dönem sonunda bilançoda kayıtlı, amortismana tabi maddi ve maddi olmayan duran varlıklar (binalar, makineler, taşıtlar, demirbaşlar, özel maliyetler, haklar) ile bunların birikmiş amortismanları değerlenir. Aşağıdakiler değerlenemez; hesaplayıcıda bu türlerden biri seçilirse hata verilir:</p>
<ul>
<li>Arsa ve araziler (amortismana tabi olmadıkları için),</li>
<li>Stoklar ve alım satım ya da inşa işiyle uğraşanların emtia niteliğindeki kıymetleri,</li>
<li>Sat-kirala-geri al işlemine veya kira sertifikası ihracına konu kıymetler,</li>
<li>Değerlemenin yapıldığı hesap döneminde aktife giren kıymetler (izleyen dönemden itibaren değerlenebilir),</li>
<li>Yapılmakta olan yatırımlar (aktifleştirildikleri dönemden sonra değerlenebilir).</li>
</ul>
<p>Değerlemede yasal defter kayıtları esas alınır. Maliyete eklenen kur farkları ve kredi faizleri aktifleştirildikleri dönem dışında değerlemeye konu edilmez. Önceki yıllarda hiç ya da eksik amortisman ayrılmışsa, ayrılmayan amortisman <strong>ayrılmış sayılır</strong>. Hesaplayıcıda kıymetin aktife giriş yılını ve normal amortisman oranını girerseniz birikmiş amortisman, ayrılması gereken tutarın altındaysa bu tutara tamamlanır (normal yöntem ve tam yıl varsayımıyla; azalan bakiyeler veya kıst amortisman uyguladıysanız birikmiş amortismanı kendiniz girin).</p>

<h2>Yeniden değerleme oranı nasıl belirlenir?</h2>
<p>Hesap dönemi sonunda yapılan değerlemede, VUK mük. 298/B uyarınca Bakanlıkça ilan edilen <strong>yeniden değerleme oranı</strong> kullanılır. Bu oran Yİ-ÜFE'nin Ekim ayı itibarıyla önceki yılın aynı dönemine göre ortalama değişimidir. Geçici vergi dönemlerinde değerleme yapılacaksa Yİ-ÜFE'nin 3, 6 ve 9 aylık değişimiyle bulunan ve Kurumlar Vergisi Kanunu sirküleriyle duyurulan oranlar uygulanır. Kıymetin hangi ay alındığına göre ayrı endeks ya da kıst oran uygulanmaz; yıl içinde alınan bir kıymet de (aktife giriş yılı değerleme yılı değilse) tam oranla değerlenir.</p>
<table>
<thead><tr><th>Dönem</th><th>2025</th><th>2026</th></tr></thead>
<tbody>
<tr><td>1. geçici dönem</td><td>%3,30 (KVK Sirküleri 68)</td><td>%4,19 (KVK Sirküleri 72)</td></tr>
<tr><td>2. geçici dönem</td><td>%9,23 (KVK Sirküleri 69)</td><td>%11,51 (KVK Sirküleri 73)</td></tr>
<tr><td>3. geçici dönem</td><td>%16,60 (KVK Sirküleri 70)</td><td>%19,64 (KVK Sirküleri 74)</td></tr>
<tr><td>Hesap dönemi sonu</td><td>%25,49 (585 Sıra No. VUK GT; 4. dönem KVK Sirküleri 71)</td><td>%27,83 (599 Sıra No. VUK GT; 4. dönem için de uygulanır)</td></tr>
</tbody>
</table>
<p>2026 yıl sonu oranı 599 Sıra No.lu VUK Genel Tebliğiyle (RG 24.11.2026, 33440) %27,83 olarak ilan edilmiştir; tebliğe göre bu oran 2026 yılının son geçici vergi dönemi için de uygulanır. 31.12.2023 ve 31.12.2024 tarihli bilançolarda enflasyon düzeltmesi zorunlu olduğundan bu yıl sonlarında mük. 298/Ç değerlemesi yapılamamıştır; bu nedenle hesaplayıcı 2025 ve sonraki yılları içerir (2024 için ilan edilen %43,93 oran, 574 Sıra No. VUK GT, parasal hadlerin güncellenmesinde kullanılmıştır). 7571 sayılı Kanunla eklenen VUK geçici 37. madde uyarınca 2025, 2026 ve 2027 hesap dönemlerinde (geçici vergi dönemleri dahil) enflasyon düzeltmesi yapılmaz ve bu dönemler 298/Ç bakımından düzeltme şartlarının oluşmadığı dönem sayılır. Madde metnine göre bu hükümler geçici 33. maddenin dördüncü fıkrası kapsamındaki mükellefler (bankalar, 6361 sayılı Kanun kapsamındaki finansal kiralama, faktoring ve finansman şirketleri ile benzeri finans kuruluşları) hakkında da uygulanır; ilk iki fıkra ise mük. 298/A-9 kapsamındaki mükellefler (münhasıran altın ve gümüş alım satımı ve imalatıyla uğraşanlar) için geçerli değildir. Bu gruplarda bulunan mükellefler, yeniden değerleme imkânını ve uygulanacak dönemi kendi özel hükümleri, ilgili tebliğ ve sirkülerler ışığında ayrıca kontrol etmelidir.</p>

<h2>Brüt değer, birikmiş amortisman ve özel fon nasıl güncellenir?</h2>
<ul>
<li>Yeniden değerlenmiş brüt değer = brüt değer × (1 + oran)</li>
<li>Yeniden değerlenmiş birikmiş amortisman = birikmiş amortisman × (1 + oran)</li>
<li>Değer artışı (özel fon) = net defter değeri × oran = yeni net değer − eski net değer</li>
<li>Yıllık amortisman = yeniden değerlenmiş brüt değer × normal amortisman oranı</li>
</ul>
<p>Esas alınan değerler, değerlemenin yapıldığı dönemin başındaki kayıtlı değerlerdir; cari dönem amortismanı değerlemeden sonra, yeni değer üzerinden ayrılır. Aynı yıl içinde bir geçici dönemde değerleme yaptıysanız sonraki dönemde yeni oran yine <strong>yıl başı değerine</strong> uygulanır ve yalnızca önceki dönemde kaydedilen artışı aşan fark kaydedilir. Geçici dönemlerde amortisman kıst hesaplanır: 1. dönemde yıllık tutarın 1/4'ü, 2. dönemde 2/4'ünden 1. dönemde ayrılan tutar düşülerek kalan kısım ayrılır.</p>

<h2>537 Sıra No.lu Tebliğdeki makine örneği</h2>
<p>537 Sıra No.lu Tebliğdeki örnekte maliyeti 200.000 TL olan bir makinenin birikmiş amortismanı 70.000 TL'dir (bir yıl ayrılmayan amortisman ayrılmış sayılmıştır), oran %15'tir:</p>
<table>
<thead><tr><th>Kalem</th><th>Değerleme öncesi</th><th>Değerleme sonrası</th></tr></thead>
<tbody>
<tr><td>Makine (brüt)</td><td>200.000,00 TL</td><td>230.000,00 TL</td></tr>
<tr><td>Birikmiş amortisman</td><td>70.000,00 TL</td><td>80.500,00 TL</td></tr>
<tr><td>Net değer</td><td>130.000,00 TL</td><td>149.500,00 TL</td></tr>
</tbody>
</table>
<p>Değer artışı 130.000 × %15 = <strong>19.500 TL</strong>'dir. Makinenin normal amortisman oranı %5 olduğundan izleyen yılın amortismanı 230.000 × %5 = 11.500 TL'dir. Yevmiye kaydı:</p>
<table>
<thead><tr><th>Hesap</th><th>Borç</th><th>Alacak</th></tr></thead>
<tbody>
<tr><td>253 Tesis, Makine ve Cihazlar</td><td>30.000,00</td><td></td></tr>
<tr><td>257 Birikmiş Amortismanlar (-)</td><td></td><td>10.500,00</td></tr>
<tr><td>522 MDV Yeniden Değerleme Artışları</td><td></td><td>19.500,00</td></tr>
</tbody>
</table>
<p>Tebliğin geçici dönem örneğinde yıl başı brüt değeri 2.265.070 TL, birikmiş amortismanı 679.521 TL olan makine 1. geçici dönemde %5 ile değerlenmiş ve 79.277,45 TL artış kaydedilmiştir. 2. geçici dönemde %9 oranı yine yıl başı değerine uygulanır: 2.265.070 × 1,09 = 2.468.926,30 TL; toplam artış 142.699,41 TL'dir ve 1. dönemde kaydedilen tutar düşülerek <strong>63.421,96 TL</strong> fark kaydedilir. Faydalı ömrü 10 yıl olan makinenin 2. dönem amortismanı 2.468.926,30 × %10 × 2/4 = 123.446,32 TL kümülatif tutardan 1. dönemde ayrılan 59.458,09 TL düşülerek 63.988,23 TL bulunur.</p>

<h2>Özel fon ne zaman kazanca eklenir?</h2>
<p>Değer artışı pasifte özel fon hesabında (uygulamada 522 MDV Yeniden Değerleme Artışları) gösterilir. Fon sermayeye eklenebilir. Fon, sermayeye ilave dışında başka bir hesaba aktarılır veya işletmeden çekilirse aktarıldığı ya da çekildiği dönemin kazancı sayılır. Kıymet satılır veya başka şekilde elden çıkarılırsa fondaki tutar, birikmiş amortisman gibi işlem görür ve kazanca eklenir: Tebliğdeki örnekte kayıtlı değeri 500.000 TL, birikmiş amortismanı 275.000 TL ve fonu 35.000 TL olan kıymet 600.000 TL'ye satıldığında satış kazancı 375.000 + 35.000 = 410.000 TL'dir.</p>

<h2>Değerleme yapılmayan yıl sonradan telafi edilebilir mi?</h2>
<ul>
<li>Değerleme her yıl ayrı bir tercihtir; bir yıl yapılmayan değerleme sonraki yıllarda geriye dönük telafi edilemez.</li>
<li>Geçici dönemde değerleme yapmak, yıl sonunda da yapma zorunluluğu getirmez; ancak yapılırsa yıl sonu oranı yıl başı değerine uygulanır.</li>
<li>Değerlenen kıymetler ve fon tutarları envanter defterinde ayrıntılı olarak gösterilmelidir.</li>
<li>Hesaplayıcı tahmini sonuç verir; yasal kayıtlarınızı ve oranın ilan edilen değerini beyanname öncesi kontrol edin.</li>
</ul>

<p>Değerleme öncesi birikmiş amortisman, <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> tablosunda yer alır.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> mük. 298/B ve 298/Ç, geçici 37. madde (7571 sayılı Kanun, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251225.htm">RG 25.12.2025</a>)</li>
<li><a href="https://www.alomaliye.com/2022/05/12/vergi-usul-kanunu-genel-tebligi-sira-no-537/" rel="noopener">537 Sıra No.lu VUK Genel Tebliği</a> (<a href="https://www.resmigazete.gov.tr/eskiler/2022/05/20220514.htm">RG 14.05.2022, 31835</a>)</li>
<li>585 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/11/20251127.htm">RG 27.11.2025, 33090</a>): 2025 yeniden değerleme oranı %25,49</li>
<li><a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124-3.htm" rel="noopener">599 Sıra No.lu VUK Genel Tebliği</a> (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">RG 24.11.2026, 33440</a>): 2026 yeniden değerleme oranı %27,83</li>
<li>5520 sayılı KVK Sirküleri 68–74: geçici vergi dönemi yeniden değerleme oranları</li>
</ul>
<p>Son kontrol tarihi: 01.12.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Yeniden değerleme zorunlu mu?', 'a' => 'Hayır. VUK mük. 298/Ç kapsamındaki yeniden değerleme isteğe bağlıdır ve vergi ödemesi doğurmaz. Yapılmayan yılın değerlemesi sonradan telafi edilemez.'],
        ['q' => 'Yıl içinde alınan kıymete kıst oran uygulanır mı?', 'a' => 'Hayır. İktisap ayına göre endeks ya da kıst oran yoktur; ilan edilen oran tamamen uygulanır. Ancak değerlemenin yapıldığı hesap döneminde aktife giren kıymetler o dönemde değerlenemez.'],
        ['q' => 'Geçici dönemde değerleme yaptım, yıl sonunda ne olur?', 'a' => 'Yıl sonu oranı yine yıl başı değerlerine uygulanır ve geçici dönemde kaydedilen artış düşülerek yalnız fark kaydedilir. Hesaplayıcıda "Bu yıl daha önce değerleme yapıldı mı" sorusunda ilgili dönemi seçin.'],
        ['q' => 'Değer artışı hangi hesaba kaydedilir?', 'a' => 'Kıymet hesabına (ör. 253) borç, 257 Birikmiş Amortismanlar hesabına alacak, net artış özel fon olarak 522 MDV Yeniden Değerleme Artışları hesabına alacak kaydedilir.'],
        ['q' => 'Kıymet satılırsa fon ne olur?', 'a' => 'Fondaki tutar birikmiş amortisman gibi işlem görür ve satış kazancına eklenir. Tebliğe göre sermayeye eklenmiş değer artışı satış kazancının hesabında dikkate alınmaz; sermaye dışında başka bir hesaba aktarılan veya işletmeden çekilen tutar ise o dönemin kazancı sayılır.'],
        ['q' => '2026 yılı yeniden değerleme oranı kaç?', 'a' => '599 Sıra No.lu VUK Genel Tebliğiyle (RG 24.11.2026, 33440) 2026 yılı için %27,83 olarak tespit edilmiştir. Bu oran 2026 yılının son geçici vergi dönemi için de uygulanır.'],
    ],
    'settings' => [
        ['yeniden_degerleme_oranlari', '{"2025": {"g1": 3.30, "g2": 9.23, "g3": 16.60, "yil": 25.49}, "2026": {"g1": 4.19, "g2": 11.51, "g3": 19.64, "yil": 27.83}}',
            'Yeniden değerleme oranları (JSON, %, VUK mük. 298/Ç): yıl → g1, g2, g3 geçici dönem, yil yıl sonu; "yilDurum": "bekleniyor" ise tebliğ bekleniyor etiketi gösterilir (tebliğ çıkınca silin).', 45],
    ],
];
