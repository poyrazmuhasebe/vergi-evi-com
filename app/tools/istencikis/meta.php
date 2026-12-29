<?php
declare(strict_types=1);

return [
    'slug' => 'isten-cikis-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Tazminat Hesaplama: Kıdem, İhbar, İzin ve Son Maaş',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'users',
    'short_desc' => 'İşten ayrılırken ödenecek kıdem ve ihbar tazminatı, kullanılmamış izin ücreti ve son ay maaşı tek hesapta; brüt, net ve SGK ile vergi kesintileriyle.',
    'intro' => 'İş sözleşmesi bittiğinde çıkış nedenine göre dört kalem ödenebilir: kıdem tazminatı, ihbar tazminatı, kullanılmamış yıllık izin ücreti ve çıkış ayının kıst maaşı; dördü kesintileriyle birlikte tek tabloda toplanır.',
    'content' => <<<'HTML'
<h2>İşten çıkışta hangi ödemeler yapılır?</h2>
<p>İş sözleşmesi sona erdiğinde işçiye çıkış nedenine göre dört kalem ödenebilir: <strong>kıdem tazminatı</strong> (1475 sayılı Kanun md. 14), <strong>ihbar tazminatı</strong> (4857 md. 17), <strong>kullanılmamış yıllık izin ücreti</strong> (4857 md. 59) ve çıkış ayında çalışılan günlerin <strong>kıst ücreti</strong>. Araç dördünü birlikte hesaplar. Kıdem tazminatından yalnız damga vergisi kesilir; diğer üç kalem ücret sayılır ve çıkış ayının bordrosunda vergilendirilir.</p>
<table>
<thead><tr><th>Çıkış nedeni</th><th>Kıdem</th><th>İhbar</th><th>İzin ücreti ve son maaş</th></tr></thead>
<tbody>
<tr><td>İşveren bildirim süresi vermeden feshetti</td><td>Var (1 yıl şartıyla)</td><td>Var</td><td>Var</td></tr>
<tr><td>İşveren bildirim süresini kullandırdı; emeklilik, askerlik, evlilik, işçinin haklı feshi, ölüm</td><td>Var (1 yıl şartıyla)</td><td>Yok</td><td>Var</td></tr>
<tr><td>İstifa ya da işverenin 25/II (ahlak ve iyi niyet) feshi</td><td>Yok</td><td>Yok</td><td>Var</td></tr>
</tbody>
</table>

<h2>Tazminat hesaplama adım adım: kıdem, ihbar, izin ve son maaş</h2>
<ol>
<li>Hizmet süresi giriş ve çıkış günü dahil yıl, ay, gün olarak bulunur.</li>
<li>Kıdem tazminatı min(giydirilmiş ücret, çıkış tarihindeki tavan) × (yıl + ay/12 + gün/365) olarak hesaplanır; brüt tutardan binde 7,59 damga vergisi düşülür.</li>
<li>İhbar tazminatında giydirilmiş ücretin 30'da biri bildirim süresinin gün sayısıyla çarpılır: giydirilmiş ücret / 30 × bildirim süresi (hizmet 6 aydan az 2 hafta, 1,5 yıla kadar 4, 3 yıla kadar 6, daha fazlası 8 hafta) × 7.</li>
<li>Kullanılmamış izin ücreti giydirilmiş değil çıplak ücretle bulunur: çıplak brüt ücret / 30 × kullanılmamış izin günü.</li>
<li>Çıkış ayının ücreti aynı günlük ücretle bulunur: çıplak brüt ücret / 30 × çalışılan gün (ay 30 gün kabul edilir).</li>
<li>Son maaş, izin ücreti ve ihbar çıkış ayının tek bordrosunda toplanır. SGK primi yalnız son maaş ve izin ücretinden kesilir; prime esas kazanç üst sınırı <strong>günlük üst sınır × çalışılan gün</strong> olarak uygulanır (5510 md. 82; 2026'da 9.909 TL × gün). Gelir vergisi kümülatif matrahla ücret tarifesinden bulunur; çıkış ayının asgari ücret gelir ve damga vergisi istisnası bir kez düşülür.</li>
</ol>

<h2>Hangi kalemden hangi kesinti yapılır?</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Kesinti</th></tr></thead>
<tbody>
<tr><td>Kıdem</td><td>min(ücret + ekler, tavan) × (yıl + ay/12 + gün/365)</td><td>Damga vergisi</td></tr>
<tr><td>İhbar</td><td>(ücret + ekler) / 30 × hafta × 7</td><td>GV + damga (SGK yok)</td></tr>
<tr><td>İzin ücreti</td><td>ücret / 30 × gün</td><td>SGK + işsizlik + GV + damga</td></tr>
<tr><td>Son maaş</td><td>ücret / 30 × çalışılan gün</td><td>SGK + işsizlik + GV + damga</td></tr>
<tr><td>SGK matrahı</td><td colspan="2">min(son maaş + izin, günlük üst sınır × çalışılan gün)</td></tr>
</tbody>
</table>

<h2>Üç çıkış örneği: bildirimsiz fesih, istifa, yüksek ücret</h2>
<p>Birinci örnekte işveren sözleşmeyi bildirimsiz feshediyor. Giriş 15.03.2018, çıkış 20.09.2026, brüt 45.000 TL, düzenli ek 3.000 TL, Eylül'de 20 gün çalışma, 12 gün kullanılmamış izin, önceki kümülatif matrah 306.000 TL. Hizmet 8 yıl 6 ay 6 gün; kıdem 408.789,04 TL (net 405.686,33 TL). Son maaş 30.000 TL, izin 18.000 TL, ihbar 89.600 TL. SGK matrahı 48.000 TL (sınır 9.909 × 20 = 198.180 TL); SGK ve işsizlik 7.200 TL. Gelir vergisi 28.628,00 − 5.615,10 istisna = 23.012,90 TL; damga 1.044,38 − 250,70 = 793,68 TL. Ücret kalemlerinin neti 106.593,42 TL; <strong>toplam net 512.279,75 TL</strong>.</p>
<p>İkinci örnek, asgari ücretle çalışan işçinin istifası: çıkış 15.04.2026, 15 gün, 10 gün izin. Kıdem ve ihbar yoktur. Son maaş 16.515 TL, izin 11.010 TL; gelir ve damga vergisi istisnayla sıfırlanır, <strong>net 23.396,25 TL</strong>.</p>
<p>Üçüncü örnekte ücret yüksek, çıkış ayın başında: giriş 01.07.2023, çıkış 10.07.2026, brüt 250.000 TL, 20 gün izin. Kıdem tavanla 223.209,61 TL; SGK'ya tabi ücret ve izin ücreti toplamı 250.000 TL'dir, ama SGK matrahı 99.090 TL ile sınırlanır (9.909 × 10 gün). Aylık tavan (297.270 TL) kullanılsaydı kesinti (250.000 − 99.090) × %15 = 22.636,50 TL fazla çıkardı. <strong>Toplam net 695.036,46 TL</strong>. Çıkış 2027'deyse günlük sınır 12.889,80 TL'dir (asgari ücret {{yeniyil:kayit-asgari-ucret-2027}}); 10 günlük çalışmada SGK matrahı en çok 128.898 TL olur.</p>

<h2>İşten çıkış tazminatında sık yapılan beş hata</h2>
<table>
<thead><tr><th>Yanlış uygulama</th><th>Doğrusu</th></tr></thead>
<tbody>
<tr><td>İhbar tazminatından SGK primi kesmek</td><td>İhbar tazminatı prime esas kazanca girmez (5510 md. 80); yalnız gelir ve damga vergisi kesilir.</td></tr>
<tr><td>İzin ücretini giydirilmiş ücretle hesaplamak</td><td>Kullanılmamış izin ücreti çıplak ücretle hesaplanır.</td></tr>
<tr><td>Kısmi ayda aylık SGK tavanını kullanmak</td><td>Üst sınır günlüktür; ayın bir kısmında çalışılmışsa sınır gün sayısıyla orantılı düşer.</td></tr>
<tr><td>Asgari ücret istisnasını her kaleme ayrı uygulamak</td><td>İstisna aynı ayda ödenen tüm ücretlerin toplamına bir kez uygulanır (319 Seri No.lu GVK Genel Tebliği md. 4/5).</td></tr>
<tr><td>Kümülatif matrahı unutmak</td><td>Yıl içinde yüksek dilime geçildiyse vergi artar; boş bırakırsanız önceki ayların aynı ücretle geçtiği varsayılır.</td></tr>
</tbody>
</table>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1475&amp;MevzuatTur=1&amp;MevzuatTertip=5">1475 sayılı İş Kanunu</a> md. 14 (kıdem tazminatı; 4857 geçici md. 6 ile yürürlükte).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 17 (bildirim süreleri), md. 59 (kullanılmamış izin ücreti).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80 (prime esas kazanç), md. 82 (alt ve üst sınır; 7566 s.K. ile üst sınır 9 kat).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 23/18 (asgari ücret istisnası), md. 25/7 (kıdem tazminatı istisnası), md. 61 ve 103; 319 Seri No.lu GVK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2022/01/20220127.htm">RG 27.01.2022</a>).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (1) sayılı tablo IV/1-b.</li>
</ul>
<p>Sonuç bilgi amaçlıdır; kesin tutarı işveren bordroda belirler. Fazla mesai, hafta tatili ve bayram alacakları, iş arama izni ücreti, kötü niyet ve işe iade tazminatı, engelli indirimi, teşvikler ve emekli çalışanların SGDP kesintisi hesaba girmez. Bildirim süresine uymadan istifa eden işçinin işverene ihbar borcu doğabilir; araç bunu hesaplamaz. Son kontrol: 01.12.2026.</p>
<p>İlgili araçlar: <a href="/araclar/kidem-tazminati-hesaplama">Kıdem Tazminatı Hesaplama</a>, <a href="/araclar/ihbar-tazminati-hesaplama">İhbar Tazminatı Hesaplama</a>, <a href="/araclar/yillik-izin-hesaplama">Yıllık İzin Hesaplama</a>, <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a>, <a href="/araclar/sgk-isten-cikis-kodlari">SGK İşten Çıkış Kodları</a>, <a href="/araclar/issizlik-maasi-hesaplama">İşsizlik Maaşı Hesaplama</a> (işveren feshinde ödenek hakkı), <a href="/araclar/asgari-ucret-hesaplama">Asgari Ücret Hesaplama</a>.</p>
HTML,
    'faq' => [
        ['q' => 'İstifa eden işçi hangi hakları alır?', 'a' => 'Haklı bir neden olmadan istifa eden işçi kıdem ve ihbar tazminatı alamaz; çalıştığı günlerin ücretini ve kullanmadığı yıllık izinlerin ücretini alır. Emeklilik, askerlik, evlilik (kadın işçi, 1 yıl içinde) ve haklı nedenle fesihte kıdem tazminatı da ödenir.'],
        ['q' => 'Yıllık izin ücreti net mi brüt mü hesaplanır?', 'a' => 'Brüt hesaplanır: çıplak brüt ücret / 30 × izin günü. Bu tutardan SGK işçi payı, işsizlik sigortası primi, gelir vergisi ve damga vergisi kesilir.'],
        ['q' => 'İhbar tazminatından hangi kesintiler yapılır?', 'a' => 'Gelir vergisi ve damga vergisi kesilir; SGK primi kesilmez. Gelir vergisi, yıl içi kümülatif matraha eklenerek ücret tarifesinden bulunur.'],
        ['q' => 'Kıdem tazminatından vergi kesilir mi?', 'a' => 'Kıdem tazminatı gelir vergisinden istisnadır ve SGK primine tabi değildir; yalnız binde 7,59 damga vergisi kesilir.'],
        ['q' => 'Ay ortasında çıkışta SGK tavanı nasıl uygulanır?', 'a' => 'Prime esas kazanç üst sınırı günlüktür. 2026 için günlük 9.909 TL; ayın 10 günü çalışılmışsa izin ücreti ve son maaşın SGK matrahı en çok 99.090 TL olur. 2027\'de aynı hesap 12.889,80 × 10 = 128.898 TL sonucunu verir.'],
        ['q' => 'Asgari ücret istisnası çıkış ayında uygulanır mı?', 'a' => 'Evet. Kıst çalışılan ayda da istisna tam uygulanır ve o ay ödenen tüm ücret kalemlerinin toplam vergisine bir kez mahsup edilir; vergiyi aşamaz.'],
        ['q' => 'Kümülatif matrahı bilmiyorsam ne olur?', 'a' => 'Alan boş bırakılırsa yılın önceki aylarında aynı çıplak ücretin ödendiği varsayılır. Ücretiniz yıl içinde değiştiyse son bordronuzdaki kümülatif matrahı girin.'],
        ['q' => 'İhbar süresi ne kadardır?', 'a' => 'Hizmeti 6 aydan az olana 2 hafta, 6 ay–1,5 yıl arası 4 hafta, 1,5–3 yıl arası 6 hafta, 3 yıldan fazla olana 8 haftadır. İşveren bu süreyi kullandırmadan feshederse süreye ait ücreti ihbar tazminatı olarak öder.'],
    ],
    'settings' => [],
];
