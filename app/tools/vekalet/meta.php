<?php
declare(strict_types=1);

return [
    'slug' => 'vekalet-ucreti-hesaplama',
    'name' => 'Vekalet Ücreti Hesaplama (AAÜT 2026 ve 2027 Tarifesi)',
    'menu_label' => 'Vekalet Ücreti',
    'short_desc' => 'Avukatlık Asgari Ücret Tarifesi ile dava, kira, tahliye ve icra takibinde nispi ve maktu vekalet ücretini karar tarihindeki tarifeye göre hesaplayın.',
    'category' => 'harc-ve-yargi-giderleri',
    'icon' => 'scale',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Karşı tarafa yükletilecek vekalet ücreti, hükmün verildiği tarihte yürürlükte olan Avukatlık Asgari Ücret Tarifesi\'ne göre belirlenir; 03.11.2026\'da yürürlüğe giren yeni tarife ile önceki tarife bu tarihe göre seçilir.',
    'content' => <<<'HTML'
<h2>Vekalet ücreti nasıl hesaplanır?</h2>
<p>Avukatlık Asgari Ücret Tarifesi (AAÜT), Türkiye Barolar Birliği tarafından her yıl hazırlanır ve Resmî Gazete'de yayımlandığı gün yürürlüğe girer. Tarife iki tür ücret içerir: konusu para olan işlerde <strong>nispi ücret</strong> (Üçüncü Kısım), konusu para olmayan işlerde ve mahkemelere göre <strong>maktu ücret</strong> (İkinci Kısım). Karşı tarafa yükletilecek vekalet ücreti, hükmün verildiği tarihte yürürlükte olan tarifeye göre belirlenir (md. 21/1); davanın açıldığı tarih esas alınmaz.</p>
<ol>
<li><strong>Nispi ücret:</strong> tutar dilimlere bölünür ve her dilim kendi oranıyla çarpılır. 03.11.2026'da yürürlüğe giren 2027 tarifesinde ilk 800.000 TL için %16, sonraki 800.000 TL için %15 uygulanır; oran kademeli olarak %1'e iner.</li>
<li><strong>Maktu taban:</strong> nispi ücret, davanın görüldüğü mahkemenin maktu ücretinden az olamaz (md. 13/1). Asliye mahkemelerinde bu tutar 62.000 TL'dir.</li>
<li><strong>Tutar sınırı:</strong> hükmedilen ücret kabul ya da reddedilen miktarı geçemez (md. 13/2).</li>
<li><strong>Kısmen kabul:</strong> davacı vekili için kabul edilen, davalı vekili için reddedilen kısım üzerinden ayrı ücret hesaplanır.</li>
<li><strong>Erken sona erme:</strong> dava ön inceleme tutanağı imzalanmadan sulh, feragat, kabul ya da konusuz kalma ile biterse ücretin yarısı alınır (md. 6).</li>
</ol>

<h2>İcra takibinde vekalet ücreti</h2>
<p>Takip tutarı 78.125 TL'ye kadarsa maktu icra ücreti (12.500 TL) uygulanır; bu ücret takipte kesinleşen miktarı geçemez. Takip tutarı bu eşiği aşarsa nispi ücret hesaplanır. Borçlu ödeme süresi içinde öderse ücretin dörtte üçü alınır (md. 11/4). Tahliyeye ilişkin icra takiplerinde maktu ücret 26.000 TL'dir. 2026 tarifesinde eşik 56.250 TL, maktu icra ücreti 9.000 TL idi ve ücret asıl alacağı geçemezdi.</p>

<h2>Formül tablosu</h2>
<table>
<thead><tr><th>Durum</th><th>Ücret</th></tr></thead>
<tbody>
<tr><td>Konusu para olan dava</td><td>min(max(nispi ücret, mahkemenin maktu ücreti), hükmedilen miktar)</td></tr>
<tr><td>Kira tespiti</td><td>max(nispi ücret, mahkemenin maktu ücreti); nispi ücret (yeni kira − eski kira) × 12 üzerinden</td></tr>
<tr><td>Tahliye, nafaka</td><td>max(nispi ücret, mahkemenin maktu ücreti); nispi ücret aylık kira veya nafaka × 12 üzerinden (tutar sınırı yok)</td></tr>
<tr><td>Konusu para olmayan iş</td><td>maktu ücret</td></tr>
<tr><td>İcra takibi, eşiğe kadar</td><td>min(maktu icra ücreti, kesinleşen miktar)</td></tr>
<tr><td>İcra takibi, eşik üstü</td><td>nispi ücret</td></tr>
<tr><td>Erken sona erme / ödeme süresinde ödeme</td><td>× 1/2 / × 3/4</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Alacak davası:</strong> asliye ticaret mahkemesi, 1.000.000 TL tamamen kabul, karar tarihi 15.11.2026. İlk 800.000 TL × %16 = 128.000 TL, kalan 200.000 TL × %15 = 30.000 TL; nispi ücret 158.000 TL. Maktu taban 62.000 TL olduğundan ücret 158.000 TL'dir. Aynı karar 20.10.2026'da verilseydi önceki tarifeyle 156.000 TL olurdu.</p>
<p><strong>Kısmen kabul:</strong> 1.000.000 TL'lik davada 950.000 TL kabul, 50.000 TL ret. Davacı vekili için 150.500 TL; davalı vekili için nispi ücret 8.000 TL, maktu taban 62.000 TL, ancak ücret reddedilen 50.000 TL'yi geçemeyeceği için 50.000 TL.</p>
<p><strong>Tahliye davası:</strong> aylık kira 30.000 TL. Yıllık 360.000 TL × %16 = 57.600 TL; sulh hukuk maktu ücreti 40.000 TL'nin üstünde olduğundan ücret 57.600 TL. Kira, tahliye ve nafaka davalarında ücret mahkemenin maktu ücretinden az olamaz ve yıllık tutarla sınırlanmaz (md. 9/1): aylık 1.000 TL'lik kira tespiti farkında yıllık tutar 12.000 TL olsa da ücret 40.000 TL'dir.</p>
<p><strong>İcra takibi:</strong> 300.000 TL'lik takipte nispi ücret 48.000 TL; borçlu ödeme süresinde öderse 36.000 TL.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Tutarın tamamına tek oran uygulamak:</strong> oranlar dilim dilim uygulanır; 1.000.000 TL'nin ücreti %16 ile 160.000 TL değil, 158.000 TL'dir.</li>
<li><strong>Dava açılış tarihinin tarifesini kullanmak:</strong> karar tarihindeki tarife uygulanır.</li>
<li><strong>Tarifeyi ocak ayında değişiyor sanmak:</strong> yeni tarife Kasım başında Resmî Gazete'de yayımlandığı gün yürürlüğe girer.</li>
<li><strong>Kira ve nafaka davasında ücreti yıllık tutarla sınırlamak:</strong> md. 9/1'e göre ücret mahkemenin maktu ücretinden az olamaz; "hükmedilen miktarı geçemez" kuralı bu davalarda uygulanmaz.</li>
<li><strong>Asgari ücreti tavan sanmak:</strong> tarife alt sınırdır; mahkeme üç katına kadar takdir edebilir, taraflar daha yüksek ücret kararlaştırabilir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1136&amp;MevzuatTur=1&amp;MevzuatTertip=5">1136 sayılı Avukatlık Kanunu</a> md. 164 ve 168; Avukatlık Asgari Ücret Tarifesi md. 3, 6, 7, 9, 10, 11, 13, 15, 21. 2027 tarifesi: <a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261103.htm">Resmî Gazete 03.11.2026, sayı 33419</a>. Önceki tarife: <a href="https://www.resmigazete.gov.tr/eskiler/2025/11/20251104.htm">Resmî Gazete 04.11.2025, sayı 33067</a>. Son kontrol: 01.12.2026.</p>
<p>Sonuçlar bilgilendirme amaçlıdır. Somut dosyada hangi tutarın ve hangi mahkeme tabanının esas alınacağı içtihada bağlı olabilir. Avukatlık ücretinin makbuz karşılığı (stopaj ve KDV) için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">serbest meslek makbuzu hesaplama</a>, dava açılış harçları için <a href="/araclar/dava-harci-hesaplama">dava harcı hesaplama</a>, icra açılış ve tahsil harçları için <a href="/araclar/icra-masrafi-hesaplama">icra masrafı hesaplama</a> aracını kullanabilirsiniz.</p>
HTML,
    'faq' => [
        ['q' => 'AAÜT 2027 yürürlüğe girdi mi?', 'a' => 'Evet. 2027 tarifesi 03.11.2026 tarihli ve 33419 sayılı Resmî Gazete\'de yayımlandı ve aynı gün yürürlüğe girdi. Bu tarihten sonra verilen kararlarda yeni tarife uygulanır.'],
        ['q' => 'Vekalet ücreti hangi tarihe göre hesaplanır?', 'a' => 'Hükmün verildiği ya da hukuki yardımın tamamlandığı tarihte yürürlükte olan tarifeye göre (md. 21/1). Davanın açıldığı tarih esas alınmaz.'],
        ['q' => 'Nispi vekalet ücreti nasıl hesaplanır?', 'a' => 'Tutar tarifedeki dilimlere bölünür ve her dilim kendi oranıyla çarpılır. 2027 tarifesinde ilk 800.000 TL %16, sonraki 800.000 TL %15 oranındadır. Bulunan tutar mahkemenin maktu ücretinden az olamaz.'],
        ['q' => 'Asliye hukuk mahkemesinde maktu vekalet ücreti ne kadar?', 'a' => '2027 tarifesinde asliye mahkemeleri için 62.000 TL, sulh hukuk mahkemeleri için 40.000 TL, tüketici mahkemeleri için 30.000 TL\'dir.'],
        ['q' => 'İcra takibinde vekalet ücreti ne kadar?', 'a' => 'Takip tutarı 78.125 TL\'ye kadarsa 12.500 TL maktu ücret uygulanır ve kesinleşen miktarı geçemez. Üzerindeki takiplerde nispi ücret hesaplanır. Borçlu ödeme süresinde öderse ücretin dörtte üçü alınır.'],
        ['q' => 'Dava kısmen kabul edilirse vekalet ücreti nasıl hesaplanır?', 'a' => 'Davacı vekili için kabul edilen, davalı vekili için reddedilen kısım üzerinden ayrı ayrı hesaplanır. Her ücret mahkemenin maktu ücretinden az olamaz, ancak ilgili miktarı da geçemez.'],
        ['q' => 'Dava sulhle biterse ücret ne olur?', 'a' => 'Ön inceleme tutanağı imzalanmadan sulh, feragat, kabul ya da konusuz kalma ile biterse ücretin yarısı, sonrasında tamamı alınır (md. 6).'],
        ['q' => 'Vekalet ücretine KDV ve stopaj eklenir mi?', 'a' => 'Tarife bu konuda hüküm içermez; uygulamada tarife tutarları KDV hariç kabul edilir. Makbuz karşılığını serbest meslek makbuzu aracıyla hesaplayabilirsiniz.'],
    ],
    'settings' => [
        ['vekalet_aaut_tarifeleri', file_get_contents(__DIR__ . '/tarifeler.json') ?: '', 'AAÜT tarifeleri — JSON liste: her satır yürürlük (RG tarihi), rg, nispi [dilim genişliği, %], icra_esik, icra_sinir, maktu {iş: TL}. Yeni tarife yeni satır olarak eklenir.', 91],
        ['vekalet_katsayilar', '{"erken":0.5,"odeme_suresi":0.75,"ust_kat":3}', 'AAÜT katsayıları — JSON: erken sona erme (md. 6), ödeme süresinde ödeme (md. 11/4), mahkemenin takdir üst katı (md. 3/1).', 91],
    ],
];
