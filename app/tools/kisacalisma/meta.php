<?php
declare(strict_types=1);

return [
    'slug' => 'kisa-calisma-odenegi-hesaplama',
    'name' => 'Kısa Çalışma Ödeneği Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'users',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'İşyerinde çalışma süresi kriz ya da zorlayıcı sebeple geçici olarak azaltıldığında, işçinin çalışamadığı süre için İşsizlik Sigortası Fonu\'ndan kısa çalışma ödeneği ödenir. Hak kazanma şartları ayrıca kontrol edilir; tutar son 12 ayın kazancına ve 2026 üst sınırına bağlıdır.',
    'content' => <<<'HTML'
<h2>Kısa çalışma ödeneği nedir?</h2>
<p>Genel ekonomik, sektörel ya da bölgesel kriz veya zorlayıcı sebeplerle işyerinde haftalık çalışma süresi geçici olarak önemli ölçüde azaltılabilir ya da faaliyet tamamen veya kısmen durdurulabilir. İşçinin çalışamadığı süre için İşsizlik Sigortası Fonu'ndan ödenen gelir desteği <strong>kısa çalışma ödeneğidir</strong> (4447 sayılı Kanun ek md. 2). Kısa çalışma talebini işveren İŞKUR'a yapar. Uygunluk tespitinden sonra ödenek her ayın 5'inde doğrudan işçiye ödenir.</p>

<h2>Şartlar</h2>
<ul>
<li><strong>İşyeri şartı:</strong> Yönetmeliğe göre haftalık çalışma süresi en az üçte bir oranında azaltılmalı ya da faaliyet en az 4 hafta süreyle tamamen veya kısmen durdurulmalıdır. Uygunluk İŞKUR tarafından tespit edilir.</li>
<li><strong>Hizmet şartı:</strong> işçi kısa çalışmanın başladığı tarihten önceki son <strong>120 gün</strong> hizmet akdine tabi çalışmış olmalıdır.</li>
<li><strong>Prim şartı:</strong> son 3 yılda en az <strong>450 gün</strong> işsizlik sigortası primi ödenmiş olmalıdır.</li>
<li><strong>Süre:</strong> kısa çalışma en çok 3 ay sürer. Cumhurbaşkanı bu süreyi 6 aya kadar uzatabilir.</li>
</ul>

<h2>Nasıl hesaplanır?</h2>
<ol>
<li>Son 12 ayın prime esas kazançları toplanır ve prim gün sayısına bölünerek <strong>günlük ortalama brüt kazanç</strong> bulunur.</li>
<li>Günlük ödenek bu tutarın <strong>%60'ıdır</strong>.</li>
<li>Aylık ödenek, brüt asgari ücretin <strong>%150'sini</strong> geçemez. 2026'da üst sınır 33.030 × 1,5 = 49.545,00 TL, günlük karşılığı 1.651,50 TL'dir.</li>
<li>Ödenek yalnızca çalışılmayan süre için verilir. Faaliyet tamamen durmuşsa ayın 30 günü, süre kısaltılmışsa çalışılmayan kısım kadar ödenir. Araç bunu normal haftalık süreden azalan saatlerin oranıyla hesaplar.</li>
<li>Ödenekten yalnızca <strong>damga vergisi</strong> (binde 7,59) kesilir. Gelir vergisi ve SGK primi kesilmez.</li>
</ol>
<p><code>Aylık brüt ödenek = min(günlük ortalama × %60 ; asgari ücret × %150 / 30) × 30 × (azalan saat / normal saat)</code></p>

<h2>Örnek hesaplama</h2>
<p>Son 12 ayda 360 gün çalışmış ve toplam 480.000 TL prime esas kazancı olan bir işçinin işyerinde faaliyet 3 ay boyunca tamamen durmuştur.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Günlük ortalama brüt kazanç (480.000 / 360)</td><td>1.333,33 TL</td></tr>
<tr><td>Günlük ödenek (%60)</td><td>800,00 TL</td></tr>
<tr><td>Aylık brüt ödenek (800 × 30)</td><td>24.000,00 TL</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>182,16 TL</td></tr>
<tr><td>Aylık net ödenek</td><td>23.817,84 TL</td></tr>
<tr><td><strong>3 aylık toplam net</strong></td><td><strong>71.453,52 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı işçinin haftalık çalışması 45 saatten 30 saate indirilseydi azalma üçte bir olur. Aylık 10 günlük ödenek, yani 8.000,00 TL brüt, 7.939,28 TL net ödenirdi. Son 12 ayda günlük ortalama kazancı 3.333,33 TL olan bir işçide %60 oranı 2.000 TL eder. Bu tutar 1.651,50 TL'lik günlük üst sınırı aştığı için faaliyetin durduğu ayda ödenek 49.545,00 TL brüt, 49.168,95 TL net olur.</p>
<p>2027'de aylık sınır 42.966 × 1,5 = 64.449,00 TL, günlük karşılığı 2.148,30 TL'dir (asgari ücret {{yeniyil:kayit-asgari-ucret-2027}}). Bu sınırdan ödenek alan işçinin eline damga vergisi düşülünce ayda 63.959,83 TL geçer.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>İşveren, kısa çalışma süresince çalışılan saatlerin ücretini ödemeye devam eder. Ödenek yalnızca çalışılmayan saatleri karşılar.</li>
<li>Kısa çalışma ödeneği alınan süre, kısa çalışmanın başladığı tarihten itibaren 3 yıl içinde iş sözleşmesi sona ererse işsizlik ödeneği hak süresinden düşülür.</li>
<li>Ödenek alınan günlerde işçi bu süre için işverenden ücret almaz. Bu günler SGK'ya eksik gün olarak bildirilir.</li>
<li>Gerçek ödeme, işverenin SGK'ya bildirdiği eksik gün ve kazanç bilgisine göre İŞKUR tarafından yapılır. Araçtaki saat oranı yöntemi tahminidir.</li>
<li>Araç 3 ayı aşan süreler için uyarı verir.</li>
</ul>

<p>İş sözleşmesi sona ererse alınabilecek ödenek için <a href="/araclar/issizlik-maasi-hesaplama">işsizlik maaşı hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> ek md. 2 (hak kazanma cümleleri 7495 sayılı Kanun md. 1 ile değişik, 25.1.2024); Kısa Çalışma ve Kısa Çalışma Ödeneği Yönetmeliği; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>. Kaynak: mevzuat.gov.tr güncel 4447 sayılı Kanun metni. %60 oranı, %150 üst sınır oranı, 450 ve 120 gün şartları ile 3 ve 6 aylık süreler mevzuat değiştiğinde güncellenir. Asgari ücret ve damga oranı diğer bordro araçlarıyla aynı 2026 değerleridir; asgari ücret Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>; 2027 için <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>) ile belirlenmiştir. Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında en yüksek kısa çalışma ödeneği ne kadar?', 'a' => 'Aylık ödenek brüt asgari ücretin %150\'sini geçemez. 2026\'da üst sınır 49.545,00 TL brüt, binde 7,59 damga vergisi düşüldükten sonra 49.168,95 TL nettir. 2027 sınırı 64.449,00 TL brüt, 63.959,83 TL nettir.'],
        ['q' => 'Kısa çalışma ödeneğine kimler hak kazanır?', 'a' => 'Kısa çalışmanın başladığı tarihten önceki son 120 gün hizmet akdine tabi çalışmış ve son 3 yılda en az 450 gün işsizlik sigortası primi ödemiş işçiler hak kazanır. İşyerinin kısa çalışmaya uygunluğu da İŞKUR tarafından tespit edilmelidir.'],
        ['q' => 'Kısa çalışma ödeneği kaç ay ödenir?', 'a' => 'Kısa çalışma en çok 3 ay sürer ve ödenek bu süre için ödenir. Cumhurbaşkanı süreyi 6 aya kadar uzatabilir.'],
        ['q' => 'Kısa çalışma ödeneğinden hangi kesintiler yapılır?', 'a' => 'Yalnızca damga vergisi (binde 7,59) kesilir. 24.000 TL brüt ödenekten 182,16 TL damga vergisi kesilir ve 23.817,84 TL ödenir.'],
        ['q' => 'Kısa çalışma ödeneği işsizlik maaşını etkiler mi?', 'a' => 'Evet. Kısa çalışmanın başladığı tarihten itibaren 3 yıl içinde iş sözleşmesi sona ererse kısa çalışma ödeneği alınan süre işsizlik ödeneği hak süresinden düşülür.'],
    ],
    'settings' => [
        ['kisacalisma_oran', '60', 'Kısa çalışma ödeneği: günlük ortalama brüt kazancın yüzdesi (%, 4447 ek md. 2)', 76],
        ['kisacalisma_tavan_orani', '150', 'Kısa çalışma ödeneği: üst sınır, aylık brüt asgari ücretin yüzdesi (%, 4447 ek md. 2)', 76],
        ['kisacalisma_prim_gun', '450', 'Kısa çalışma ödeneği: son 3 yılda asgari işsizlik sigortası prim günü (4447 ek md. 2)', 76],
        ['kisacalisma_hizmet_gun', '120', 'Kısa çalışma ödeneği: başlangıçtan önce hizmet akdi şartı (gün, 4447 ek md. 2)', 76],
        ['kisacalisma_azami_ay', '3', 'Kısa çalışma: azami süre (ay, 4447 ek md. 2)', 76],
        ['kisacalisma_uzatma_ay', '6', 'Kısa çalışma: Cumhurbaşkanı kararıyla uzatılabilecek azami süre (ay)', 76],
    ],
];
