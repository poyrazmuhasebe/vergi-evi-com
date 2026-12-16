<?php
declare(strict_types=1);

return [
    'slug' => 'kidem-tazminati-hesaplama',
    'menu_label' => 'Kıdem Tazminatı Hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Kıdem tazminatı, aynı işverende en az bir yıl çalışmış ve sözleşmesi kanunda sayılan bir nedenle sona eren işçiye her tam yıl için 30 günlük giydirilmiş brüt ücret tutarında ödenir; ücret, çıkış tarihindeki tavanı aşamaz.',
    'content' => <<<'HTML'
<h2>Kıdem tazminatı nasıl hesaplanır?</h2>
<p>Kıdem tazminatı, aynı işverene bağlı olarak en az bir yıl çalışmış işçiye, iş sözleşmesi kanunda sayılan nedenlerden biriyle sona erdiğinde her tam hizmet yılı için ödenen <strong>30 günlük ücret</strong> tutarıdır. Bir yıldan artan aylar ve günler için de oranlı ödeme yapılır. Hesap üç adımdan oluşur: hizmet süresinin bulunması, hesaba esas ücretin belirlenmesi ve damga vergisinin düşülmesi.</p>
<ol>
<li>Hizmet süresi, işe giriş gününden işten çıkış gününe kadar (iki gün de dahil) geçen süre olarak yıl, ay ve gün cinsinden bulunur.</li>
<li>Giydirilmiş ücret için son aylık brüt ücrete; yemek, yol, düzenli prim, ikramiyenin aylık karşılığı gibi sürekli ve düzenli ödenen para veya para ile ölçülebilen menfaatler eklenir. Fazla mesai gibi arızi ödemeler eklenmez. Yalnız net maaşınızı biliyorsanız brütü <a href="/araclar/netten-brute-maas-hesaplama">netten brüte maaş hesaplama</a> ile bulun.</li>
<li>Giydirilmiş ücret, çıkış tarihinde geçerli kıdem tazminatı tavanını aşıyorsa hesapta tavan kullanılır.</li>
</ol>

<h2>Kıdem tazminatı formülü ve 2026 tavanı</h2>
<p><code>Brüt kıdem tazminatı = min(giydirilmiş ücret, tavan) × (yıl + ay / 12 + gün / 365)</code></p>
<p><code>Net kıdem tazminatı = brüt − brüt × binde 7,59 (damga vergisi)</code></p>
<p>Kıdem tazminatı gelir vergisinden istisnadır ve SGK primine tabi değildir; bu nedenle yalnızca damga vergisi kesilir. 2026 yılında tavan 01.01–30.06.2026 arasındaki çıkışlarda <strong>64.948,77 TL</strong>, 01.07–31.12.2026 arasındaki çıkışlarda <strong>73.729,87 TL</strong>'dir. Tavan, çıkış tarihine göre seçilir; işe giriş tarihi önemli değildir. 2024'ten bu yana bütün dönemlerin tutarı <a href="/oranlar/kidem-tazminati-tavani">kıdem tazminatı tavanı tarihçesi</a> sayfasındadır. İstisna: Yargıtay'a göre işveren bildirim süresi vermeden feshetmişse (ihbar tazminatı ödenmemiş olsa da) işçi, bildirim süresi içinde yürürlüğe giren tavandan ve ücret artışından yararlanır (Yargıtay 9. HD 1998/4280 E., 1998/6443 K.; 9. HD 2025/1599 E., 2025/5178 K.); bu durumda tavanı gelişmiş ayarlardan elle girin.</p>

<h2>Hak kazanma koşulları</h2>
<ul>
<li>İşverenin, ahlak ve iyi niyet kurallarına aykırılık (İş Kanunu 25/II) dışındaki bir nedenle sözleşmeyi feshetmesi,</li>
<li>İşçinin haklı nedenle (İş Kanunu md. 24) sözleşmeyi feshetmesi,</li>
<li>Muvazzaf askerlik, emeklilik ya da emeklilik için gereken sigortalılık süresi ve prim gün şartını doldurup SGK'dan alınan yazıyla ayrılma,</li>
<li>Kadın işçinin evlendiği tarihten itibaren bir yıl içinde kendi isteğiyle ayrılması,</li>
<li>İşçinin ölümü (tazminat yasal mirasçılara ödenir).</li>
</ul>
<p>Haklı bir neden olmadan istifa eden ya da 25/II kapsamında işten çıkarılan işçi kıdem tazminatı alamaz. Hesaplayıcı, seçtiğiniz çıkış nedenine ve bir yıl şartına göre hak kazanılıp kazanılmadığını ayrıca gösterir. Çıkış nedeninin SGK bildirgesindeki karşılığı <a href="/araclar/sgk-isten-cikis-kodlari">SGK işten çıkış kodları</a> listesindedir.</p>

<h2>Örnek: 48.000 TL giydirilmiş ücret, 8 yıl 6 ay hizmet</h2>
<p>15.03.2018'de işe başlayan, 20.09.2026'da işveren tarafından çıkarılan bir çalışanın son brüt ücreti 45.000 TL, düzenli ek ödemeleri aylık 3.000 TL olsun. Hizmet süresi 8 yıl 6 ay 6 gündür; giydirilmiş ücret 48.000 TL, tavanın (73.729,87 TL) altında kaldığı için doğrudan kullanılır.</p>
<table>
<tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr>
<tr><td>Çarpan</td><td>8 + 6/12 + 6/365</td><td>8,516438</td></tr>
<tr><td>Brüt kıdem tazminatı</td><td>48.000 × 8,516438</td><td>408.789,04 TL</td></tr>
<tr><td>Damga vergisi</td><td>408.789,04 × 0,00759</td><td>3.102,71 TL</td></tr>
<tr><td>Net kıdem tazminatı</td><td>408.789,04 − 3.102,71</td><td>405.686,33 TL</td></tr>
</table>
<p>Aynı çalışana 12 gün kullanılmamış izin ücreti ödendiğini ve yıl içi kümülatif gelir vergisi matrahının 344.250 TL olduğunu varsayalım. Sekiz haftalık <a href="/araclar/ihbar-tazminati-hesaplama">ihbar tazminatı</a> 48.000 / 30 × 56 = 89.600 TL brüt; gelir vergisi 20.289,50 TL, damga vergisi 680,06 TL kesilerek net 68.630,44 TL olur. İzin ücreti 45.000 / 30 × 12 = 18.000 TL brüttür. İhbar tazminatı kümülatif matraha önce eklendiği için izin ücreti %27 dilimine düşer; 2.700 TL SGK işçi ve işsizlik payı, 4.131 TL gelir vergisi ve 136,62 TL damga vergisi düşülünce net 11.032,38 TL kalır. Üç kalemin toplam neti 485.349,15 TL'dir.</p>
<p>Çıkış ayının kıst maaşı da eklenince işçinin bütün alacakları kesintileriyle birlikte <a href="/araclar/isten-cikis-hesaplama">işten çıkış hesaplama</a> sayfasında tek tabloda toplanır.</p>

<h2>Sonucu değiştiren ayrıntılar: izin ücreti, ihbar, eski tavan</h2>
<ul>
<li>Kullanılmamış <a href="/araclar/yillik-izin-hesaplama">yıllık izin</a> ücreti giydirilmiş değil çıplak brüt ücretle hesaplanır ve SGK primine tabidir; ihbar tazminatından SGK primi kesilmez.</li>
<li>İzin ücreti fesih ayının kazancı sayılır ve SGK kesintisi o ayın prime esas kazanç üst sınırını aşamaz. Üst sınır günlüktür (5510 sayılı Kanun md. 82): çıkış ayının prim günü × günlük üst sınır (asgari ücretin 30'da birinin 9 katı; güncel tutar formdaki prim günü alanının altında gösterilir). Ayın 10'unda ayrılan işçide sınır 10 günlüktür, aylık tavan değil. Prim günü alanı boşsa çıkış tarihindeki ayın günü (ay sonunda 30) alınır. Çıkış ayında izin ücreti dışında bildirilen prime esas kazancı (ör. son ayın kıst ücreti) ilgili alana girerseniz hesaplayıcı izin ücretinin SGK matrahını bu sınırın kalan kısmıyla sınırlar.</li>
<li>İhbar tazminatı yalnızca işveren bildirim süresi vermeden ve bu sürenin ücretini peşin ödemeden feshettiğinde işçiye ödenir. Bildirim süresi çalıştırılarak kullandırıldıysa ya da fesih 25/I, 25/III veya 25/IV'e (sağlık, zorlayıcı neden, gözaltı) dayanıyorsa kıdem tazminatı doğar, ihbar tazminatı doğmaz; hesaplayıcı bu nedenlerde ihbar tutarını sıfır alır.</li>
<li>Kanun metni 1,5 yıl sınırında hem 4 hem 6 haftalık okumaya elverişlidir; araç hizmet süresi tam 1,5 yıl olan işçide ihbar süresini 6 hafta uygular, 4 hafta da savunulabilir.</li>
<li>Kümülatif matraha çıkış ayının normal ücretini de ekleyin. Asgari ücret gelir ve damga vergisi istisnasının çıkış ayındaki normal ücrette tamamen kullanıldığı varsayılır. GİB özelgesine göre o ayın istisnasından artan kısım ihbar tazminatına uygulanabilir; artan istisna varsa gerçek vergi daha düşük olur.</li>
<li>01.01.2024 ve sonrasındaki çıkışlarda tavan çıkış tarihine göre kendiliğinden seçilir. 2024'ten önceki bir çıkış için o dönemin tavanını gelişmiş ayarlardan elle girin; girilmezse sitede geçerli yılın Ocak tavanı kullanılır ve uyarı gösterilir. Yeni dönemin tavanı henüz açıklanmamışsa son açıklanan tavan kullanılır; yeni tutar açıklanınca sonuç değişebilir.</li>
<li>Kısmi süreli çalışma, aynı işverenin farklı işyerlerindeki hizmetler ve önceki kıdem ödemeleri hesabı değiştirebilir.</li>
</ul>

<p>İşverenler bilanço tarihindeki kıdem yükümlülüğünü <a href="/araclar/kidem-tazminati-karsiligi-hesaplama">kıdem tazminatı karşılığı hesaplama</a> aracıyla hesaplayabilir.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1475&amp;MevzuatTur=1&amp;MevzuatTertip=5">1475 sayılı İş Kanunu</a> md. 14 (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı Kanun</a>'un geçici 6. maddesiyle yürürlükte), 4857 sayılı İş Kanunu md. 17, 24, 25 ve 59, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">Gelir Vergisi Kanunu</a> md. 25/7 ve <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>'na ekli (1) sayılı tablo. İzin ücretinin kesintilerinde kullanılan 2026 tutarları: asgari ücret Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>), gelir vergisi tarifesi 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>). 2026 tavanları Hazine ve Maliye Bakanlığı'nın 06.01.2026 tarihli (Sıra No: 1) ve 02.07.2026 tarihli (Sıra No: 5) mali ve sosyal haklar genelgeleriyle ilan edilmiştir. Ücret makbuzlarında damga vergisi oranı binde 7,59'dur (488 sayılı Kanun'a ekli (1) sayılı tablo, IV/1-b). İzin ücretinde SGK işçi payı %14 ve işsizlik sigortası işçi payı %1 uygulanır; prime esas kazanç üst sınırı <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 82'ye göre günlük olarak (prim günü × günlük üst sınır) uygulanır. Kaynak ve kontrol tarihi 22.11.2026: alomaliye.com'da yayımlanan genelge metinleri, PwC Türkiye Vergi Bülteni 2026/05, KPMG damga vergisi oranları tablosu, mevzuat.gov.tr'deki 1475 ve 4857 sayılı Kanun metinleri.</p>
HTML,
    'faq' => [
        ['q' => 'Kıdem tazminatından gelir vergisi kesilir mi?', 'a' => 'Hayır. Kanuni sınırlar içinde ödenen kıdem tazminatı Gelir Vergisi Kanunu md. 25/7 uyarınca gelir vergisinden istisnadır ve SGK primine tabi değildir. Yalnızca binde 7,59 oranında damga vergisi kesilir.'],
        ['q' => 'Kıdem tazminatı tavanı hangi tarihe göre uygulanır?', 'a' => 'İşten çıkış tarihine göre. 2026 yılında 30.06.2026 dahil bu tarihe kadar olan çıkışlarda 64.948,77 TL, 01.07.2026 ve sonrasındaki çıkışlarda 73.729,87 TL tavan uygulanır. İstisna: Yargıtay\'a göre işveren bildirim süresi vermeden feshetmişse (ihbar tazminatı ödenmemiş olsa da) işçi, bildirim süresi içinde yürürlüğe giren tavandan ve ücret artışından yararlanır (9. HD 1998/4280 E., 1998/6443 K.; 9. HD 2025/1599 E., 2025/5178 K.); bu durumda tavanı gelişmiş ayarlardan elle girin.'],
        ['q' => 'Bir yıldan az çalışan işçi kıdem tazminatı alabilir mi?', 'a' => 'Hayır. Kıdem tazminatı için aynı işverene bağlı olarak en az bir yıl çalışmış olmak gerekir. Bir yıl dolduktan sonra artan ay ve günler için de oranlı ödeme yapılır.'],
        ['q' => 'İstifa eden işçi kıdem tazminatı alır mı?', 'a' => 'Haklı bir neden olmadan istifa eden işçi kıdem tazminatı alamaz. Ancak emeklilik, muvazzaf askerlik, kadın işçinin evlilikten sonraki bir yıl içinde ayrılması veya md. 24 kapsamında haklı nedenle fesih durumlarında, işçi kendisi ayrılsa da kıdem tazminatına hak kazanır.'],
        ['q' => 'Giydirilmiş ücrete hangi ödemeler dahil edilir?', 'a' => 'Sürekli ve düzenli ödenen yemek, yol, servis, yakacak yardımı, düzenli prim ve ikramiyenin aylık karşılığı gibi ödemeler dahil edilir. Fazla mesai, bir kez ödenen ikramiye gibi arızi ödemeler dahil edilmez.'],
        ['q' => 'Kıdem tazminatı nasıl hesaplanır?', 'a' => 'Her tam hizmet yılı için 30 günlük giydirilmiş brüt ücret ödenir; artan süre için oranlı hesap yapılır (1475 sayılı İş Kanunu md. 14). Yıllık tutar kıdem tazminatı tavanını aşamaz; tazminattan yalnız damga vergisi kesilir.'],
        ['q' => '2027 kıdem tazminatı tavanı ne zaman belli olur?', 'a' => 'Tavan, en yüksek devlet memuruna ödenen emeklilik ikramiyesine bağlıdır ve memur maaş katsayılarıyla birlikte yılda iki kez belirlenir. Ocak 2027 tavanı, 2027\'nin ilk yarısına ait katsayılar yayımlandığında kesinleşir; tutar yayımlanınca araç ve kıdem tazminatı tavanı sayfası güncellenir.'],
    ],
    'settings' => [],
];
