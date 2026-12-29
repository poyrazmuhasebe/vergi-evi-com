<?php
declare(strict_types=1);

return [
    'slug' => 'issizlik-maasi-hesaplama',
    'name' => 'İşsizlik Maaşı Hesaplama',
    'short_desc' => 'Son 4 ayın brüt kazancı ve son 3 yıldaki prim gününe göre işsizlik maaşı hakkı var mı, kaç gün sürer, ayda ne kadar yatar?',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'wallet',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'İş sözleşmesi kendi isteği ve kusuru dışında sona eren sigortalıya İŞKUR işsizlik ödeneği, yani işsizlik maaşı öder. Hak için son 3 yıldaki prim günü, tutar için son 4 ayın brüt kazancı esas alınır.',
    'content' => <<<'HTML'
<h2>İşsizlik maaşını kimler alabilir?</h2>
<p>Halk arasında işsizlik maaşı denen ödeme, 4447 sayılı İşsizlik Sigortası Kanunu'ndaki <strong>işsizlik ödeneğidir</strong>. İş sözleşmesi kendi isteği ve kusuru dışında sona eren sigortalıya, yeni bir iş bulana kadar belirli bir süre İŞKUR tarafından ödenir. Kaynağı brüt ücretten kesilen işsizlik sigortası primidir; ödenek sosyal yardım değil, sigorta hakkıdır.</p>
<p>Kanunun 51. maddesine göre şu şartlar birlikte aranır:</p>
<ol>
<li>İş sözleşmesi işçinin isteği ve kusuru dışında sona ermiş olmalıdır. İşverenin bildirimli veya bildirimsiz feshi (ahlak ve iyiniyet kurallarına aykırılık hariç), işçinin 4857 sayılı Kanun md. 24'e göre haklı nedenle feshi, belirli süreli sözleşmenin süresinin bitmesi, işyerinin kapanması, el değiştirmesi ve özelleştirme bu kapsamdadır.</li>
<li>Fesihten önceki son 120 gün boyunca kesintisiz hizmet akdine tabi çalışılmış olmalıdır.</li>
<li>Fesihten önceki son 3 yılda en az 600 gün işsizlik sigortası primi ödenmiş olmalıdır.</li>
<li>Fesihten itibaren 30 gün içinde İŞKUR'a başvurulmalıdır (e-Devlet, İŞKUR internet sitesi, İŞKUR Mobil veya hizmet merkezi).</li>
</ol>
<p>Haklı bir neden olmadan istifa eden ya da sözleşmesi 4857 sayılı Kanun md. 25/II kapsamında ahlak ve iyiniyet kurallarına aykırılık nedeniyle feshedilen kişi ödenek alamaz. Araç bu iki durumda "hak yok" sonucunu ve gerekçesini gösterir.</p>

<h2>Prim gününe göre kaç ay ödenir?</h2>
<p>Ödenek süresi, son 3 yıldaki prim gün sayısına göre belirlenir (md. 50/1):</p>
<table>
<thead><tr><th>Son 3 yıldaki prim günü</th><th>Ödenek süresi</th></tr></thead>
<tbody>
<tr><td>600 – 899 gün</td><td>180 gün (6 ay)</td></tr>
<tr><td>900 – 1.079 gün</td><td>240 gün (8 ay)</td></tr>
<tr><td>1.080 gün</td><td>300 gün (10 ay)</td></tr>
</tbody>
</table>
<p>Eşikler kesindir: 899 gün prim 180 günlük, 900 gün prim 240 günlük hak doğurur. 599 gün primde hak oluşmaz. Son 3 yıl içinde ayda en fazla 30 gün sayıldığı için girilebilecek en yüksek değer 1.080 gündür.</p>

<h2>İşsizlik maaşı nasıl hesaplanır?</h2>
<ol>
<li>Fesihten önceki son 4 ayın prime esas brüt kazançları toplanır ve 4'e bölünerek aylık ortalama bulunur. Bu tutarlar hizmet dökümündeki (SGK aylık prim ve hizmet belgesi) prime esas kazançlardır; ikramiye ve fazla mesai o ayın prime esas kazancına girmişse hesaba katılır.</li>
<li>Aylık ortalamanın <strong>%40'ı</strong> brüt aylık ödenektir. Günlük ödenek bu tutarın 30'da biridir.</li>
<li>Brüt aylık ödenek, aylık brüt asgari ücretin <strong>%80'ini</strong> aşamaz. 2026 yılında brüt asgari ücret 33.030,00 TL olduğundan üst sınır 26.424,00 TL'dir. Araç üst sınırı her ödemenin tarihindeki asgari ücretten hesaplar.</li>
<li>Ödenekten yalnızca <strong>damga vergisi</strong> (binde 7,59) kesilir. Gelir vergisi ve SGK primi kesilmez; ücretlerdeki asgari ücret damga vergisi istisnası ödenekte uygulanmaz.</li>
</ol>
<p><code>Aylık brüt ödenek = min(Son 4 ay brüt toplamı / 4 × %40 ; Brüt asgari ücret × %80)</code><br><code>Net ödenek = Brüt ödenek − Brüt ödenek × 7,59 / 1.000</code></p>

<h2>750 gün primi olan çalışanın ödeneği (aylık kazanç 55.000 TL)</h2>
<p>Son 4 ayda her ay 55.000 TL brüt kazancı olan, işveren tarafından işten çıkarılan ve son 3 yılda 750 gün primi bulunan bir çalışan için:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Son 4 ay brüt kazanç toplamı</td><td>220.000,00 TL</td></tr>
<tr><td>Aylık ortalama brüt kazanç</td><td>55.000,00 TL</td></tr>
<tr><td>Brüt aylık ödenek (%40)</td><td>22.000,00 TL</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>166,98 TL</td></tr>
<tr><td>Net aylık ödenek</td><td>21.833,02 TL</td></tr>
<tr><td>Ödenek süresi (750 gün prim)</td><td>180 gün (6 ay)</td></tr>
<tr><td>Toplam net ödenek</td><td>130.998,12 TL</td></tr>
</tbody>
</table>
<p>Aylık ortalama kazanç asgari ücret (33.030 TL) olan kişinin ödeneği 13.212,00 TL brüt, 13.111,72 TL nettir. Ortalama kazancı 80.000 TL olan kişide %40 oranı 32.000 TL eder; bu tutar üst sınırı aştığı için ödenek 26.424,00 TL brüt, 26.223,44 TL net olarak ödenir. Bu üç tutar İŞKUR'un 2026 örnekleriyle aynıdır.</p>
<p>Üst sınır 2027 ödemelerinde 42.966 × %80 = 34.372,80 TL brüt, 34.111,91 TL net olur (asgari ücret {{yeniyil:kayit-asgari-ucret-2027}}). Son 4 ayı 2027'de geçen ve asgari ücretle çalışan kişinin ödeneği 17.186,40 TL brüt, 17.055,96 TL nettir. Aylık ortalama 2026 kazançlarından oluşuyorsa ödenek o kazançların %40'ı kadardır; yeni yılda artmaz, yalnız üst sınır yükselir.</p>

<h2>Geç başvuru ve ödeme günleri</h2>
<p>Başvuru, iş sözleşmesinin sona erdiği günden itibaren 30 gün içinde yapılmalıdır. Mücbir sebep olmadan geç kalınan her gün toplam hak süresinden düşülür (md. 48). Örneğin 02.11.2026'da işten çıkarılan ve 180 günlük hakkı olan kişi 12.12.2026'da başvurursa son başvuru günü olan 02.12.2026'dan sonra 10 gün gecikmiş olur ve 170 gün ödenek alır. Aynı örnekte aylık brüt ödenek 22.000 TL ise son ödeme 20 günlük, yani 14.666,67 TL brüt olur.</p>
<p>İşsizlik ödeneği her ayın 5'inde aylık olarak hak sahibinin kendisine ödenir. İŞKUR başvuruları izleyen ayın sonuna kadar sonuçlandırır; araç ilk ödemeyi başvuruyu izleyen ayın 5'inde varsayar. Gerçek takvim bir ay kayabilir. Kesin ödeme günü ve tutarı İŞKUR'un hak sahipliği bildiriminde yer alır.</p>

<h2>Ödenek hangi durumlarda kesilir?</h2>
<ul>
<li>Brüt kazanç olarak işverenin bordroda gösterdiği prime esas kazancı girin. Kazancı bilmiyorsanız son 4 ayın tutarları e-Devlet'teki SGK hizmet dökümünde yer alır.</li>
<li>Ödenek alırken yeni bir işe girmek, kendi adına çalışmaya başlamak, yaşlılık aylığı bağlanması veya İŞKUR'un önerdiği uygun işi haklı neden olmadan reddetmek gibi durumlarda ödeme kesilir.</li>
<li>Ödenek alınan süre boyunca genel sağlık sigortası primleri İşsizlik Sigortası Fonu'ndan ödenir; ödenek alınan süre emeklilik için prim günü sayılmaz.</li>
<li>Asgari ücret yıl içinde değişirse üst sınır da değişir. Araç, ödeme tarihinde yürürlükte olan asgari ücreti kullanır; henüz açıklanmamış bir artışı hesaba katamaz.</li>
<li>Kıdem ve ihbar tazminatı işsizlik ödeneğine engel değildir. İkisinin tutarı <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı</a> ve <a href="/araclar/ihbar-tazminati-hesaplama">ihbar tazminatı</a> sayfalarında hesaplanır.</li>
<li>Sonuç bilgi amaçlıdır; hak sahipliği ve tutar İŞKUR'un SGK kayıtları üzerinden yaptığı incelemeyle kesinleşir.</li>
</ul>

<p>İş sözleşmesi sürerken çalışma süresi azaltıldıysa ilgili hesap ayrı: <a href="/araclar/kisa-calisma-odenegi-hesaplama">kısa çalışma ödeneği hesaplama</a>.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 48 (başvuru ve gecikme), md. 50 (ödenek süresi, tutarı, üst sınır, damga vergisi dışında kesinti yapılmaması, ödeme günü) ve md. 51 (hak kazanma şartları); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 17, 24 ve 25. Üst sınırın bağlı olduğu 2026 brüt asgari ücreti: Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>; 2027 için <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>). Tutar örnekleri ve 2026 üst sınırı: İŞKUR, <a href="https://www.iskur.gov.tr/is-arayan/issizlik-sigortasi/issizlik-odenegi/">İşsizlik Ödeneği</a> sayfası. Oran, üst sınır oranı, süre tablosu ve başvuru süresi mevzuat değiştiğinde güncellenir. Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında en yüksek işsizlik maaşı ne kadar?', 'a' => 'Brüt ödenek aylık brüt asgari ücretin %80\'ini aşamaz. 2026 brüt asgari ücreti 33.030 TL olduğundan en yüksek ödenek 26.424,00 TL brüt, binde 7,59 damga vergisi düşüldükten sonra 26.223,44 TL nettir. 2027 ödemelerinde sınır 34.372,80 TL brüt, 34.111,91 TL nettir.'],
        ['q' => 'İstifa edersem işsizlik maaşı alabilir miyim?', 'a' => 'Haklı bir neden olmadan istifa edenler alamaz. Ücretin ödenmemesi, SGK primlerinin eksik yatırılması gibi 4857 sayılı Kanun md. 24\'teki haklı nedenlerle sözleşmeyi fesheden işçi ise diğer şartları sağlıyorsa ödenek alabilir.'],
        ['q' => 'Kaç gün prim gerekiyor, kaç ay alınır?', 'a' => 'Son 3 yılda en az 600 gün prim ve fesihten önceki son 120 gün kesintisiz çalışma gerekir. 600 gün primle 180 gün (6 ay), 900 gün primle 240 gün (8 ay), 1.080 gün primle 300 gün (10 ay) ödenek alınır.'],
        ['q' => 'Başvuruyu 30 günden sonra yaparsam ne olur?', 'a' => 'Hak kaybolmaz ama gecikilen gün sayısı toplam ödenek süresinden düşülür. 180 günlük hakkı olan ve 10 gün geç başvuran kişi 170 gün ödenek alır. Mücbir sebep hâlinde gecikme süreden düşülmez.'],
        ['q' => 'İşsizlik maaşından hangi kesintiler yapılır?', 'a' => 'Yalnızca binde 7,59 damga vergisi kesilir. Gelir vergisi ve SGK primi kesilmez; ücretlerdeki asgari ücret istisnası ödenekte uygulanmaz. Örneğin 22.000 TL brüt ödenekten 166,98 TL damga vergisi kesilir.'],
        ['q' => 'İşsizlik maaşı ne zaman yatar?', 'a' => 'Ödenek her ayın 5\'inde aylık olarak ödenir. İŞKUR başvuruları izleyen ayın sonuna kadar sonuçlandırdığı için ilk ödemenin hangi ay yapılacağı başvuru tarihine göre değişir; araçtaki takvim tahminidir.'],
        ['q' => 'Asgari ücretle çalışan ne kadar işsizlik maaşı alır?', 'a' => '2026\'da brüt asgari ücretle çalışan için aylık ödenek 33.030 × %40 = 13.212,00 TL brüttür; binde 7,59 damga vergisi (100,28 TL) düşülünce net 13.111,72 TL ödenir. Ödenekten damga vergisi dışında kesinti yapılmaz ve asgari ücret istisnası uygulanmaz (4447 sayılı Kanun md. 50; brüt asgari ücret 01.01.2026\'dan itibaren 33.030 TL).'],
    ],
    'settings' => [
        ['issizlikodenek_oran', '40', 'İşsizlik ödeneği — son 4 ay ortalama brüt kazancın yüzdesi (%, 4447 md. 50/2)', 75],
        ['issizlikodenek_tavan_orani', '80', 'İşsizlik ödeneği — üst sınır, brüt asgari ücretin yüzdesi (%, 4447 md. 50/2)', 75],
        ['issizlikodenek_sure_tablosu', '[[600,180],[900,240],[1080,300]]', 'İşsizlik ödeneği süre tablosu — JSON [[son 3 yıl prim günü, ödenek günü], …] (4447 md. 50/1)', 75],
        ['issizlikodenek_kesintisiz_gun', '120', 'İşsizlik ödeneği — fesih öncesi kesintisiz çalışma şartı (gün, 4447 md. 51)', 75],
        ['issizlikodenek_basvuru_gun', '30', 'İşsizlik ödeneği — fesihten itibaren başvuru süresi (gün, 4447 md. 48)', 75],
    ],
];
