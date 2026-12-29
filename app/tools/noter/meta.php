<?php
declare(strict_types=1);

return [
    'slug' => 'noter-ucreti-hesaplama',
    'name' => 'Noter Ücreti Hesaplama',
    'menu_label' => 'Noter Ücreti',
    'short_desc' => 'Satış vaadi, araç satışı, vekâletname ya da onay için noterde ödenecek ücret, 2026 ücret tarifesiyle.',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'book',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Noterde ödenen tutar tek bir ücret değildir; makbuzda harç, noter ücreti, yazı ücreti ve KDV ayrı kalemlerdir. Ücretler 2026 Noterlik Ücret Tarifesine, harç Harçlar Kanunu\'na dayanır; bedelli sözleşmelerde damga vergisi de eklenir.',
    'content' => <<<'HTML'
<h2>Noter masrafı hangi kalemlerden oluşur?</h2>
<p>Noterde ödenen tutar tek bir "noter ücreti" değildir. Makbuzda genellikle şu kalemler yer alır:</p>
<ul>
<li><strong>Harç:</strong> 492 sayılı Harçlar Kanunu'na bağlı (2) sayılı tarifeye göre devlet adına alınır. Bedelli işlemlerde nispi (binde), diğerlerinde maktu tutardır.</li>
<li><strong>Noter ücreti:</strong> Noterlik Ücret Tarifesine göre harcın %30'udur; bir işlemde 58,82 TL'den az olamaz.</li>
<li><strong>Yazı ücreti:</strong> Noterin yazdığı kâğıtların asıl, dairede kalan nüsha ve örneklerinin her sayfası için 80,68 TL. Dışarıda yazılıp onaya getirilen kâğıtlarda aynı tutar karşılaştırma ücreti olarak alınır.</li>
<li><strong>Tescil ücreti:</strong> Araç satışı gibi tescili gereken işlemlerde işlem başına 25,21 TL.</li>
<li><strong>KDV:</strong> Noter ücreti, yazı ve tescil ücreti üzerinden %20. Harç ve damga vergisine KDV eklenmez.</li>
<li><strong>Damga vergisi:</strong> Bedel içeren sözleşmelerde (ör. satış vaadi) bedel üzerinden binde 9,48.</li>
</ul>

<h2>2026 tutarları</h2>
<table>
<thead><tr><th>İşlem</th><th>Harç</th></tr></thead>
<tbody>
<tr><td>Araç satışı ve devri</td><td>Satış bedelinin binde 2'si, en az 1.000 TL</td></tr>
<tr><td>Bedel içeren sözleşme (satış vaadi vb.)</td><td>Her imza için binde 1,13; toplam 1.526,20 TL ile 786.596,80 TL arasında</td></tr>
<tr><td>Vekâletname</td><td>İmza başına 307,90 TL</td></tr>
<tr><td>Bedel içermeyen belgede imza onayı</td><td>İmza başına 233,80 TL</td></tr>
<tr><td>Onaylı suret</td><td>Sayfa başına 37,80 TL</td></tr>
<tr><td>İhtarname, ihbarname</td><td>Tebliğ edilecek nüsha başına 411,60 TL*</td></tr>
</tbody>
</table>
<p>* İhtarname harcı: Harçlar Kanunu Genel Tebliği (Seri No: 98, Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer) ekindeki (2) sayılı tarifenin II-2 sırası, "her nevi tebliğ … ihbar, ihtar ve protestolardan muhataba tebliğ edilecek beher nüsha" için 2026 tutarı 411,60 TL'dir.</p>
<p>Taşınmaz satış sözleşmesini noter düzenlediğinde ücret farklıdır: satış değerinin binde 1'i, 2026 tarifesinde en az 500 TL en çok 4.000 TL. Başka noter ücreti alınmaz; tapu harcı ve döner sermaye ücreti ayrıca ödenir.</p>

<h2>2027 noter ücretleri</h2>
<p>2027 Yılı Noterlik Ücret Tarifesi yayımlandı (<a href="https://www.resmigazete.gov.tr/ilanlar/eskiilanlar/2026/12/20261223-4-1.pdf">Resmî Gazete 23.12.2026, sayı 33469</a>) ve 1 Ocak 2027'de başlar. Noter harçları ayrı bir tebliğle ilan edilir. {{yeniyil:noter-ucreti-2027}}</p>
<table>
<thead><tr><th>Ücret</th><th>2026</th><th>2027</th></tr></thead>
<tbody>
<tr><td>Harca bağlı noter ücreti</td><td>Harcın %30'u, en az 58,82 TL</td><td>Harcın %30'u, en az 77,64 TL</td></tr>
<tr><td>Yazı ve karşılaştırma, sayfa başına</td><td>80,68 TL</td><td>106,50 TL</td></tr>
<tr><td>Tescil, işlem başına</td><td>25,21 TL</td><td>33,28 TL</td></tr>
<tr><td>Çevirme, sayfa başına</td><td>667,67 TL</td><td>881,32 TL</td></tr>
<tr><td>Yol ödeneği, günlük</td><td>319,60 TL</td><td>421,87 TL</td></tr>
<tr><td>Evrak aslının teslimi için yol masrafı</td><td>en çok 750 TL</td><td>en çok 1.000 TL</td></tr>
<tr><td>Taşınmaz satış sözleşmesi</td><td>Satış değerinin binde 1'i, 500 TL ile 4.000 TL arasında</td><td>Satış değerinin binde 1'i; alt ve üst sınırın tutarı tarifede yazmıyor</td></tr>
</tbody>
</table>
<p>2027 tarifesi taşınmaz satışındaki alt ve üst sınırın Noterlik Kanunu md. 61/A uyarınca her yıl yeniden değerleme oranında artırılarak belirlendiğini söyler, TL tutarı vermez. Resmî tutar duyurulana kadar bu sayfada 2026 sınırları (500 TL ve 4.000 TL) yer alır; noterde satış yapacaksanız 2027 sınırını noterlikten öğrenin.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Araç satışı:</strong> 750.000 TL'lik bir otomobil, satış sözleşmesi tek sayfa.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Harç</td><td>750.000 × binde 2</td><td>1.500,00 TL</td></tr>
<tr><td>Noter ücreti</td><td>1.500,00 × %30</td><td>450,00 TL</td></tr>
<tr><td>Yazı ücreti</td><td>1 sayfa × 80,68</td><td>80,68 TL</td></tr>
<tr><td>Tescil ücreti</td><td>İşlem başına</td><td>25,21 TL</td></tr>
<tr><td>KDV</td><td>(450,00 + 80,68 + 25,21) × %20</td><td>111,18 TL</td></tr>
<tr><td><strong>Toplam</strong></td><td></td><td><strong>2.167,07 TL</strong></td></tr>
</tbody>
</table>
<p><strong>Vekâletname:</strong> tek kişinin verdiği, tek sayfalık vekâletnamede harç 307,90 TL, noter ücreti 92,37 TL, yazı ücreti 80,68 TL ve KDV 34,61 TL'dir; toplam 515,56 TL olur.</p>
<p><strong>Satış vaadi sözleşmesi:</strong> 3.000.000 TL bedelli, iki imzalı ve dört sayfalık bir sözleşmede harç 3.000.000 × binde 1,13 × 2 = 6.780,00 TL, noter ücreti 2.034,00 TL, yazı ücreti 322,72 TL, KDV 471,34 TL ve damga vergisi 3.000.000 × binde 9,48 = 28.440,00 TL'dir. Toplam 38.048,06 TL.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sayfa sayısı, noterin yazdığı belgenin tüm nüshalarındaki sayfaların toplamıdır (asıl, dairede kalan, taraflara verilen örnekler). Kesin sayıyı noterlik söyler.</li>
<li>Vekâletnamede ve araç satışında damga vergisi ayrıca alınabilir; araç bu işlemlerde damga vergisini hesaplamaz.</li>
<li>Noterlik dairesi dışında yapılan işlemlerde gerekli yol giderleri ve yol ödeneği (2026'da her iş için günlük 319,60 TL); mahkeme, sulh ceza hâkimliği veya Cumhuriyet başsavcılığının istediği evrak aslının fiziken teslimi gerektiğinde ise 26.08.2026 tarihli değişiklikle her bir teslim görevi için en çok 750 TL yol masrafı; çeviri gereken belgelerde çevirme ücreti (sayfa başına 667,67 TL) eklenir.</li>
<li>Tarife tutarları her yıl yeniden belirlenir. 2026 harç tutarları Harçlar Kanunu Genel Tebliği (Seri No: 98) ile %18,95 artırılmıştır. 2027 noter ücretleri yukarıdaki tablodadır; harçlar her yıl Harçlar Kanunu Genel Tebliği ile ilan edilir.</li>
<li>Yevmiye, envanter ya da işletme defterinin noter tasdiki bu araçta yoktur; tutar defter türüne ve sayfa sayısına göre değişir, <a href="/araclar/defter-tasdik-ucreti-hesaplama">defter tasdik ücreti hesaplama</a> aracıyla bulunur.</li>
<li>Gayrimenkul satışındaki tapu harcı için <a href="/araclar/tapu-harci-hesaplama">tapu harcı hesaplamasını</a>, sözleşmelerdeki damga vergisi için <a href="/araclar/damga-vergisi-hesaplama">damga vergisi hesaplamasını</a> kullanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1512&amp;MevzuatTur=1&amp;MevzuatTertip=5">1512 sayılı Noterlik Kanunu</a> md. 61/A ve 112; 2026 Yılı Noterlik Ücret Tarifesi (Adalet Bakanlığı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251230.htm">RG 30.12.2025/33123</a>; md. 11 değişikliği <a href="https://www.resmigazete.gov.tr/eskiler/2026/08/20260826.htm">RG 26.08.2026/33352</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a>'na bağlı (2) sayılı tarife (araç satışı harcı 7566 sayılı Kanunla yeniden düzenlenmiştir) ve Harçlar Kanunu Genel Tebliği (Seri No: 98, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025/33124</a> 5. mük.); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>'na ekli (1) sayılı tablo; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a>. Tutarlar son kontrol tarihi 28.12.2026 itibarıyla 2026 tarifelerine göre yazılmıştır; 2027 tarifeleri 01.01.2027'de yürürlüğe girdiğinde güncelleme gerekir. Kesin tutar noterliğin düzenlediği makbuzdadır.</p>
HTML,
    'faq' => [
        ['q' => '2026\'da araç satışında noter masrafı ne kadar?', 'a' => 'Harç satış bedelinin binde 2\'sidir, en az 1.000 TL. Üzerine harcın %30\'u noter ücreti, sayfa başına 80,68 TL yazı ücreti, 25,21 TL tescil ücreti ve bu ücretlerin %20 KDV\'si eklenir. 750.000 TL\'lik araçta toplam yaklaşık 2.167,07 TL\'dir.'],
        ['q' => '2027 noter ücretleri ne kadar?', 'a' => '1 Ocak 2027\'den itibaren yazı ücreti sayfa başına 106,50 TL, tescil ücreti 33,28 TL, harca bağlı noter ücretinin alt sınırı 77,64 TL\'dir. Vekâletname ya da araç satışında ödenecek toplam harca da bağlıdır. {{yeniyil:noter-ucreti-2027}} Ücretlere KDV eklenir.'],
        ['q' => 'Vekâletname ücreti nasıl hesaplanır?', 'a' => 'Harç imza başına 307,90 TL\'dir. Noter ücreti harcın %30\'u (92,37 TL), yazı ücreti sayfa başına 80,68 TL\'dir; ücretlere %20 KDV eklenir. Tek imzalı, tek sayfalık vekâletname yaklaşık 515,56 TL tutar.'],
        ['q' => 'Satış vaadi sözleşmesinde harç ve damga vergisi nasıl alınır?', 'a' => 'Harç, sözleşme bedeli üzerinden her imza için binde 1,13 oranında alınır; toplam harç 1.526,20 TL ile 786.596,80 TL arasında kalır. Ayrıca bedel üzerinden binde 9,48 damga vergisi ödenir.'],
        ['q' => 'Noter ücretine KDV ekleniyor mu?', 'a' => 'Evet. Noter ücreti, yazı ve tescil ücreti üzerinden %20 KDV hesaplanır. Harç ve damga vergisi KDV\'ye tabi değildir.'],
        ['q' => 'Noterde taşınmaz satışında ne kadar ücret ödenir?', 'a' => 'Noterin düzenlediği taşınmaz satış sözleşmesinde noter ücreti satış değerinin binde 1\'idir; 2026 tarifesinde en az 500 TL, en çok 4.000 TL. 2027 tarifesi alt ve üst sınırın yeniden değerleme oranında artırılarak belirlendiğini yazar ama tutarı göstermez. Noter bu işlemde başka ücret alamaz. Tapu harcı ve döner sermaye ayrıca ödenir.'],
    ],
    'settings' => [
        ['noter_ucret_tarifesi', '{"oran":30,"asgari":58.82,"yazi":80.68,"tescil":25.21,"tasinmaz_binde":1,"tasinmaz_min":500,"tasinmaz_max":4000}', 'Noterlik Ücret Tarifesi — JSON: ücret oranı (% harç), en az ücret, yazı ücreti/sayfa, tescil ücreti, taşınmaz satışı binde ve alt/üst sınır (TL; Adalet Bakanlığı, her yıl RG).', 89],
        ['noter_harc_tarifesi', '{"sozlesme_binde":1.13,"sozlesme_min":1526.20,"sozlesme_max":786596.80,"arac_binde":2,"arac_min":1000,"vekalet":307.90,"imza":233.80,"suret":37.80,"ihtar":411.60}', 'Noter harçları — JSON (492 s. HK (2) s. tarife): bedelli sözleşme binde/alt/üst, araç satışı binde/alt, vekâletname ve imza (imza başına), suret (sayfa), ihtar (nüsha) TL.', 89],
    ],
];
