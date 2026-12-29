<?php
declare(strict_types=1);

return [
    'slug' => 'resmi-tatil-mesaisi-hesaplama',
    'name' => 'Resmî Tatil ve Bayram Mesaisi Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'calendar',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Resmî tatil ya da bayram gününde çalışan işçiye, aylık ücretine ek olarak çalıştığı her gün için bir günlük ücret daha ödenir; 2026\'da çalışılan günler işaretlenince bu ilave ücretin brüt ve yaklaşık net tutarı ortaya çıkar.',
    'content' => <<<'HTML'
<h2>Resmî tatilde çalışınca ne ödenir?</h2>
<p>Ulusal bayram ve genel tatil günleri 2429 sayılı Kanun'da sayılır: 1 Ocak, 23 Nisan, 1 Mayıs, 19 Mayıs, 15 Temmuz, 30 Ağustos, 29 Ekim (28 Ekim öğleden sonra), Ramazan Bayramı ile Kurban Bayramı ve bunların arifeleri (öğleden sonra). İş Kanunu'nun 47. maddesine göre işçi bu günlerde çalışmazsa o günün ücreti hiçbir iş karşılığı olmadan ödenir. Tatil yapmayıp çalışırsa, aylık ücretine ek olarak <strong>çalıştığı her gün için bir günlük ücret daha</strong> alır. Uygulamada bu ödemeye "bayram mesaisi" ya da "genel tatil ücreti" denir.</p>
<p>Aylık ücretlide tatil günü ücreti maaşın içinde ödendiği için bordroya yalnız bu ilave günlük ücret eklenir; çalışılan tatil günü için toplam iki günlük ücret alınmış olur. Araç bu ek kalemi hesaplar.</p>

<h2>Formül</h2>
<ol>
<li><strong>Günlük ücret:</strong> aylık brüt ücret / 30.</li>
<li><strong>Gün değeri:</strong> tam gün tatil için 1. Arife günleri ve 28 Ekim saat 13.00'ten sonra tatil olduğundan bu günlerde öğleden sonra çalışılması yarım gün (0,5) sayılır.</li>
<li><strong>Kısmi çalışma:</strong> tatil gününde yalnızca birkaç saat çalışıldıysa saat ücreti (günlük ücret / 7,5) × çalışılan saat esas alınır.</li>
<li><strong>Brüt ek ücret:</strong> <code>günlük ücret × gün sayısı + saat ücreti × kısmi saat</code>.</li>
</ol>
<p>Ek ücret, ödendiği ayın ücretine eklenir. SGK işçi payı (%14) ve işsizlik sigortası işçi payı (%1) kesilir. Gelir vergisi o ayın kümülatif matrahına göre bulunur. Damga vergisi binde 7,59'dur. Asgari ücret istisnası ayda bir kez uygulanır. Araç bu yüzden o ayın bordrosunu ek ücretli ve ek ücretsiz iki kez hesaplar; fark, ek ücretin kesintisidir.</p>

<h2>Örnek hesaplama</h2>
<p>Aylık brüt ücreti 45.000 TL olan bir çalışan Mayıs 2026'da 1 Mayıs, 19 Mayıs, Kurban Bayramı arifesinin öğleden sonrası (26 Mayıs) ve bayramın 1. ve 2. günlerinde (27–28 Mayıs) çalışmıştır. Yıl başından beri her ay aynı ücreti almıştır.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Günlük ücret (45.000 / 30)</td><td>1.500,00 TL</td></tr>
<tr><td>Gün sayısı (4 tam gün + 1 arife yarım gün)</td><td>4,5 gün</td></tr>
<tr><td><strong>Brüt ek ücret</strong> (1.500 × 4,5)</td><td><strong>6.750,00 TL</strong></td></tr>
<tr><td>SGK işçi payı (%14)</td><td>945,00 TL</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>67,50 TL</td></tr>
<tr><td>Gelir vergisi (5.737,50 × %20; Nisan sonu kümülatif matrah 153.000 TL, Mayıs maaşıyla 191.250 TL)</td><td>1.147,50 TL</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>51,23 TL</td></tr>
<tr><td><strong>Yaklaşık net ek ücret</strong></td><td><strong>4.538,77 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı çalışan 29 Ekim'de yalnızca 4 saat çalışmış olsaydı ek ücret 200 TL saat ücreti × 4 = 800,00 TL brüt olurdu.</p>

<h2>2026 yılı resmî tatilleri</h2>
<p>Araçtaki gün listesi sitenin beyanname takviminde ve iş günü hesabında kullanılan tatil verisinden gelir. Dinî bayram tarihleri Diyanet İşleri Başkanlığı takvimine dayanır. 2026'da Ramazan Bayramı 20–22 Mart (arife 19 Mart), Kurban Bayramı 27–30 Mayıs (arife 26 Mayıs) tarihlerindedir. Hafta sonuna denk gelen tatiller de listededir (ör. 30 Ağustos 2026 Pazar).</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tatil gününde çalışma yapılıp yapılmayacağı toplu iş sözleşmesi ya da iş sözleşmesiyle kararlaştırılır. Sözleşmede hüküm yoksa işçinin onayı gerekir (4857 md. 44).</li>
<li>Tatil günü haftalık 45 saati aşan çalışma ayrıca fazla çalışma ücretine konu olabilir. Bunu <a href="/araclar/fazla-mesai-hesaplama">fazla mesai hesaplama</a> aracıyla ayrıca hesaplayın.</li>
<li>Genel tatil Pazar gününe, yani hafta tatiline denk geldiğinde hangi ücretin ödeneceği uyuşmazlık konusu olabilir. Toplu iş sözleşmesinde daha yüksek ödeme (örneğin iki ya da üç günlük ücret) öngörülmüşse lehe olan hüküm uygulanır. Bu durumda brüt tutarı sözleşmeye göre ayarlayın.</li>
<li>Kısmi çalışmanın saat esasıyla ödenmesi yaygın uygulamadır. Sözleşmede yarım gün ya da tam gün ödeme öngörülmüşse ona göre gün olarak işaretleyin.</li>
<li>Net tutar yaklaşıktır. Gerçek kesinti, bordrodaki diğer ödemelere (ikramiye, fazla mesai, yan haklar) ve ayın kümülatif matrahına göre değişir. Kümülatif matrahı biliyorsanız gelişmiş ayarlara girin.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 44 (genel tatillerde çalışma) ve md. 47 (genel tatil ücreti); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun</a> md. 1 ve 2; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80 ve 82; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> md. 49; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18, 61 ve 103; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (1) sayılı tablo IV-1-b. Kesinti oranları ve tarifeler diğer bordro araçlarıyla aynı güncel değerlerdir (2026: brüt asgari ücret 33.030 TL, SGK tavanı 297.270 TL; 2027: 42.966 TL ve 386.694 TL, asgari ücret {{yeniyil:kayit-asgari-ucret-2027}}). Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Resmî tatilde çalışana kaç yevmiye ödenir?', 'a' => 'Aylık ücretli işçiye tatil günü ücreti maaşın içinde zaten ödenir. Çalışılan her tatil günü için 4857 sayılı Kanun md. 47 uyarınca ayrıca bir günlük ücret eklenir. Toplamda o gün için iki yevmiye alınmış olur. Toplu iş sözleşmesinde daha yüksek bir oran varsa o uygulanır.'],
        ['q' => 'Arife günü çalışınca ne kadar ödenir?', 'a' => 'Bayram arifeleri ve 28 Ekim saat 13.00\'ten itibaren tatildir. Öğleden sonra çalışılırsa yarım günlük ek ücret ödenir. 45.000 TL brüt ücretle bu tutar 750 TL brüttür. Asgari ücretlinin tam günlük ek ücreti 2026\'da 1.101,00 TL, 2027\'de 1.432,20 TL brüttür.'],
        ['q' => 'Bayram mesaisinden vergi kesilir mi?', 'a' => 'Evet. Ek ücret ödendiği ayın ücretine eklenir. SGK ve işsizlik primi, kümülatif matraha göre gelir vergisi ve damga vergisi kesilir. Asgari ücret istisnası ayda bir kez uygulandığı için ek ücrete ayrıca istisna gelmez.'],
        ['q' => 'Tatil gününde birkaç saat çalışırsam tam gün ücret alır mıyım?', 'a' => 'Uygulamada kısmi çalışmada saat esasıyla ödeme yapılır. Saat ücreti günlük ücretin 7,5\'e bölünmesiyle bulunur. Sözleşmeniz kısmi çalışmada tam gün ödeme öngörüyorsa günü tam gün olarak işaretleyin.'],
        ['q' => 'Hafta sonuna denk gelen bayram günü için de ek ücret ödenir mi?', 'a' => 'Cumartesi iş günü olan bir işyerinde Cumartesiye denk gelen bayram günü için genel tatil kuralları uygulanır. Pazar, yani hafta tatili ile çakışmada ödeme konusu tartışmalıdır ve sözleşme hükümlerine bakılmalıdır. Araç işaretlenen her günü ek ücrete konu sayar.'],
    ],
    'settings' => [
        ['tatilmesai_gunluk_saat', '7.5', 'Bayram mesaisi: kısmi çalışmada saat ücreti için günlük saat (45 / 6)', 62],
    ],
];
