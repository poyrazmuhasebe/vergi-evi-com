<?php
declare(strict_types=1);

return [
    'slug' => 'menkul-kiymet-getiri-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Repo, Bono, Fon Getirisi ve Stopaj Hesaplama',
    'menu_label' => 'Menkul Kıymet Getirisi',
    'category' => 'faiz-ve-gecikme',
    'short_desc' => 'Repo, hazine bonosu, tahvil, yatırım fonu ve eurobond getirisinde iktisap tarihine göre stopaj oranı, kesinti ve net getiri.',
    'intro' => 'Repo, bono, tahvil ve fon getirisinden banka ya da aracı kurum GVK geçici 67. madde kapsamında stopaj keser; kesilen vergi nihaidir, ayrıca beyan gerekmez. Oran türe ve alış tarihine göre önerilir; aracı kurumunuz farklı uyguluyorsa onu girebilirsiniz.',
    'content' => <<<'HTML'
<h2>Menkul kıymet getirisi ve stopajı nasıl hesaplanır?</h2>
<p>Gerçek kişilerin repo, hazine bonosu, devlet tahvili, özel sektör tahvili, yatırım fonu gibi menkul kıymetlerden elde ettiği getiri, Gelir Vergisi Kanunu'nun geçici 67. maddesine göre banka ya da aracı kurum tarafından kaynakta vergilendirilir (stopaj). Kesilen vergi nihai vergidir; bu gelirler için ayrıca yıllık beyanname verilmez. Oran, menkul kıymetin türüne ve <strong>iktisap (alış) tarihine</strong> göre Cumhurbaşkanı kararlarıyla belirlenir ve son yıllarda sık değişmiştir.</p>
<p>Repoda getiri anapara, yıllık oran ve gün sayısından; diğer kıymetlerde satış ya da itfa bedeli ile alış bedeli arasındaki farktan bulunur. Stopaj bu getiri üzerinden hesaplanır, zararda stopaj çıkmaz. Döviz cinsi ve dövize endeksli kıymetlerde matrah, alış ve satış bedellerinin TL karşılıkları arasındaki farktır; araçta TL tutarları girin.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Repo getirisi</td><td>anapara × yıllık oran × gün / 365 (ya da 360)</td></tr>
<tr><td>Alım satım / itfa getirisi</td><td>satış (itfa) bedeli − alış bedeli</td></tr>
<tr><td>Stopaj</td><td>getiri × stopaj oranı (getiri sıfır ya da negatifse 0)</td></tr>
<tr><td>Net getiri</td><td>getiri − stopaj</td></tr>
</tbody>
</table>

<h2>2026 stopaj oranları (gerçek kişi, tam mükellef)</h2>
<table>
<thead><tr><th>Menkul kıymet</th><th>Oran</th></tr></thead>
<tbody>
<tr><td>Repo</td><td>%15</td></tr>
<tr><td>Hazine bonosu, devlet tahvili, kamu kira sertifikası (22.12.2021–31.12.2026 arası iktisap)</td><td>%0</td></tr>
<tr><td>Aynı kıymetler, 22.12.2021 öncesi ya da 01.01.2027 ve sonrasında iktisap (süreyi uzatan karar yoksa)</td><td>%10</td></tr>
<tr><td>Özel sektör ve banka tahvili, VDMK, özel kira sertifikası (01.02.2025'ten itibaren)</td><td>%10</td></tr>
<tr><td>Finansman bonosu (24.05.2020'den itibaren iktisap; öncesi %10)</td><td>%15</td></tr>
<tr><td>Yatırım fonları (para piyasası, borçlanma, değişken, serbest vb.; 09.07.2025'ten itibaren)</td><td>%17,5</td></tr>
<tr><td>Aynı fonlar, 01.02.2025–08.07.2025 arası iktisap</td><td>%15</td></tr>
<tr><td>Hisse senedi yoğun fon (TEFAS'ta) ve BİST hisse senedi</td><td>%0</td></tr>
<tr><td>TEFAS dışı serbest hisse yoğun fon (27.03.2026'dan itibaren iktisap)</td><td>%17,5</td></tr>
<tr><td>Eurobond (yurt dışı ihraç)</td><td>stopaj yok, beyan</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Repo:</strong> 1.000.000 TL, yıllık %38 oranla 32 günlük repo: brüt getiri 1.000.000 × 0,38 × 32 / 365 = <strong>33.315,07 TL</strong>, %15 stopaj 4.997,26 TL, net getiri <strong>28.317,81 TL</strong>.</p>
<p><strong>Para piyasası fonu:</strong> 10.10.2025'te 200.000 TL'ye alınan fon payları 220.000 TL'ye satıldığında getiri 20.000 TL, %17,5 stopaj <strong>3.500,00 TL</strong>, net getiri 16.500,00 TL olur. Aynı fon 15.03.2025'te alınmışsa oran %15, stopaj 3.000,00 TL'dir.</p>
<p><strong>Hazine bonosu:</strong> 15.09.2026'da 900.000 TL'ye alınıp 1.000.000 TL'den itfa edilen bononun 100.000 TL getirisinde stopaj %0'dır. Bono 05.01.2027'de alınırsa ve yeni karar çıkmazsa %10 oranla 10.000,00 TL stopaj kesilir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Oranı satış tarihine göre belirlemek; geçici 67'de oran iktisap (alış) tarihine göre belirlenir.</li>
<li>DİBS'teki %0 oranı her alıma uygulamak; oran yalnız 22.12.2021–31.12.2026 arasında iktisap edilenlere uygulanır, önceki alımlarda %10'dur. 01.01.2027 ve sonrasındaki alımlarda %0 ancak süreyi uzatan yeni bir Cumhurbaşkanı Kararıyla uygulanır; karar yoksa oran %10'dur.</li>
<li>Repo getirisini aylık oranla hesaplamak; repo oranları yıllık basit faiz olarak verilir.</li>
<li>Eurobond kupon gelirini stopajlı sanmak; Türkiye'de stopaj yapılmaz, beyan yükümlülüğü ayrıca değerlendirilir.</li>
<li>Kurumlar vergisi mükelleflerinin oranlarını gerçek kişiye uygulamak; bu araç tam mükellef gerçek kişi içindir.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> geçici 67. madde; 2006/10731 sayılı BKK</li>
<li>2382 sayılı CK (finansman bonosu %15, <a href="https://www.resmigazete.gov.tr/eskiler/2020/05/20200524.htm">RG 24.05.2020</a>); 10041 sayılı CK (yatırım fonları %17,5; <a href="https://www.resmigazete.gov.tr/eskiler/2025/07/20250709.htm">RG 09.07.2025</a>), 9487 sayılı CK (01.02.2025), 11107 sayılı CK (<a href="https://www.resmigazete.gov.tr/eskiler/2026/03/20260327.htm">RG 27.03.2026/33206</a>; TEFAS dışı serbest hisse yoğun fonlar)</li>
<li>4936 sayılı CK (DİBS %0, 22.12.2021'den itibaren iktisap); 11444 sayılı CK (<a href="https://www.resmigazete.gov.tr/eskiler/2026/06/20260620.htm">RG 20.06.2026/33286</a>; DİBS ve kamu kira sertifikalarında %0 oranın 31.12.2026'ya uzatılması)</li>
<li>GİB, GVK Geçici 67. Madde Uygulaması Gerçek Kişilere Yönelik Vergi Rehberi (Şubat 2026, Yayın No 598)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır; yatırım tavsiyesi değildir.</strong> Önerilen oranlar yürürlükteki stopaj oranlarıdır; aracı kurumun uyguladığı oran esastır. Son kontrol: 15.12.2026.</p>

<h2>Faiz getirisi ve kâr payında vergi</h2>
<ul>
<li><a href="/araclar/mevduat-faizi-hesaplama">Mevduat faizi hesaplama</a> (mevduat stopajı)</li>
<li><a href="/araclar/faiz-hesaplama">Basit ve bileşik faiz hesaplama</a></li>
<li><a href="/araclar/gelir-vergisi-hesaplama">Gelir vergisi hesaplama</a> (eurobond ve beyan edilen gelirler)</li>
<li><a href="/araclar/kar-dagitimi-hesaplama">Kâr dağıtımı ve temettü stopajı hesaplama</a></li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Repo stopaj oranı 2026\'da yüzde kaç?', 'a' => 'Repo gelirlerinde stopaj oranı %15\'tir (GVK geçici 67/4). Oran, geliri elde edenin niteliğinden bağımsız olarak uygulanır.'],
        ['q' => 'Hazine bonosu ve devlet tahvilinde stopaj var mı?', 'a' => '22.12.2021 ile 31.12.2026 arasında iktisap edilen DİBS ve kamu kira sertifikalarında oran %0\'dır (11444 s. CK ile uzatıldı); 22.12.2021 öncesi iktisap edilenlerde %10\'dur. 01.01.2027 ve sonrasında iktisap edilenlerde süreyi uzatan bir karar yayımlanmadıkça oran %10\'dur.'],
        ['q' => 'Fon stopaj oranı 2026\'da kaç?', 'a' => '09.07.2025\'ten itibaren iktisap edilen para piyasası, borçlanma araçları, değişken ve serbest fon gibi fonlarda %17,5\'tir. Hisse senedi yoğun fonlarda %0, TEFAS\'ta işlem görmeyen serbest hisse yoğun fonlarda 27.03.2026\'dan itibaren %17,5\'tir.'],
        ['q' => 'Stopaj oranı neye göre belirlenir?', 'a' => 'Menkul kıymetin türüne ve iktisap (alış) tarihine göre. Satış tarihindeki oran değil, alış tarihinde yürürlükte olan oran uygulanır.'],
        ['q' => 'Eurobond gelirinde vergi var mı?', 'a' => 'Yurt dışında ihraç edilen eurobondların faiz ve alım satım kazancından Türkiye\'de stopaj yapılmaz. Gelir, tutarına ve diğer gelirlerinize göre yıllık beyannameyle beyan edilebilir; durumunuzu bir uzmana danışarak değerlendirin.'],
        ['q' => 'Menkul kıymet getirisi için beyanname verilir mi?', 'a' => 'Geçici 67 kapsamında tevkifata tabi tutulan getiriler için yıllık beyanname verilmez; kesilen vergi nihai vergidir.'],
        ['q' => 'Zarar ettiğimde stopaj kesilir mi?', 'a' => 'Getiri yoksa stopaj da yoktur. Aynı türden menkul kıymetlerin alım satımında doğan zararlar, aracı kurum tarafından aynı yıl içindeki kazançlardan mahsup edilir.'],
    ],
    'settings' => [
        ['menkul_stopaj_repo', '15', 'Menkul kıymet aracı: repo stopaj oranı (%, GVK geç. 67/4)', 100],
        ['menkul_stopaj_dibs_indirimli', '0', 'Menkul kıymet aracı: DİBS ve kamu kira sertifikası indirimli oran (%, 4937/10706/11444 s. CK)', 100],
        ['menkul_dibs_indirim_bas', '2021-12-22', 'Menkul kıymet aracı: DİBS indirimli oranın uygulandığı ilk iktisap tarihi (YYYY-AA-GG; 4936 s. CK)', 100],
        ['menkul_dibs_indirim_son', '2026-12-31', 'Menkul kıymet aracı: DİBS indirimli oranın uygulandığı son iktisap tarihi (YYYY-AA-GG; 11444 s. CK)', 100],
        ['menkul_stopaj_dibs', '10', 'Menkul kıymet aracı: DİBS genel oran, indirim süresinden sonra iktisap (%, 2010/926 BKK)', 100],
        ['menkul_stopaj_ozel_tahvil', '10', 'Menkul kıymet aracı: özel sektör/banka tahvili, VDMK, özel kira sertifikası (%, 9487 s. CK; 01.02.2025 sonrası)', 100],
        ['menkul_stopaj_finansman_bonosu', '15', 'Menkul kıymet aracı: finansman bonosu (%, 2569 ve 9487 s. CK)', 100],
        ['menkul_finansman_bonosu_bas', '2020-05-24', 'Menkul kıymet aracı: finansman bonosu %15 oranının başladığı iktisap tarihi (YYYY-AA-GG; 2382 s. CK)', 100],
        ['menkul_stopaj_finansman_bonosu_eski', '10', 'Menkul kıymet aracı: finansman bonosu, 24.05.2020 öncesi iktisap (%)', 100],
        ['menkul_stopaj_fon_tarihce', '[["2006-01-01",10],["2020-12-23",0],["2024-05-01",7.5],["2024-11-01",10],["2025-02-01",15],["2025-07-09",17.5]]', 'Menkul kıymet aracı: yatırım fonu oranları, iktisap tarihinden itibaren (JSON [başlangıç, %]; 3321, 8434, 9075, 9487, 10041 s. CK)', 100],
        ['menkul_stopaj_hisse_fon', '0', 'Menkul kıymet aracı: hisse senedi yoğun fon (%, 2012/3141 BKK)', 100],
        ['menkul_stopaj_serbest_hisse_fon', '17.5', 'Menkul kıymet aracı: TEFAS dışı serbest hisse yoğun fon (%, 11107 s. CK)', 100],
        ['menkul_serbest_hisse_fon_baslangic', '2026-03-27', 'Menkul kıymet aracı: TEFAS dışı serbest hisse yoğun fon oranının başladığı iktisap tarihi (YYYY-AA-GG)', 100],
        ['menkul_stopaj_hisse', '0', 'Menkul kıymet aracı: BİST hisse senedi alım satımı, MKYO hariç (%, 2006/10731 BKK)', 100],
    ],
];
