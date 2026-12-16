<?php
declare(strict_types=1);

return [
    'slug' => 'finansman-gider-kisitlamasi-hesaplama',
    'name' => 'Finansman Gider Kısıtlaması Hesaplama',
    'category' => 'donem-sonu-ve-degerleme',
    'icon' => 'layers',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Yabancı kaynakları öz kaynağını aşan işletme, aşan kısma isabet eden finansman giderinin %10\'unu matrahtan indiremez; bu tutar kanunen kabul edilmeyen gider olur.',
    'content' => <<<'HTML'
<h2>Finansman gider kısıtlaması nedir?</h2>
<p>Yabancı kaynakları öz kaynaklarını aşan işletmeler, işletmede kullandıkları yabancı kaynaklara ait faiz, komisyon, vade farkı, kâr payı, kur farkı ve benzeri giderlerin, aşan kısma isabet eden tutarının belli bir oranını vergi matrahından indiremez. Kurumlar için dayanak 5520 sayılı Kurumlar Vergisi Kanunu md. 11/1-i, ticari kazanç sahibi gerçek kişiler için 193 sayılı Gelir Vergisi Kanunu md. 41/9'dur. Kanun oranın yabancı kaynak giderlerinin %10'unu aşmamak üzere Cumhurbaşkanınca belirlenmesini öngörür; 3490 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 04.02.2021, sayı 31385) oranı <strong>%10</strong> olarak belirlemiş ve 01.01.2021'den itibaren başlayan dönemlerde uygulanmasını sağlamıştır. Oran bu karardan sonra değiştirilmemiştir.</p>
<p>Kısıtlama yalnızca aşan kısma uygulanır: yabancı kaynak öz kaynaktan az veya ona eşitse hiçbir gider kısıtlanmaz. Kısıtlanan tutar muhasebede gider olarak kalır, beyannamede kanunen kabul edilmeyen gider (KKEG) olarak kâra eklenir.</p>

<h2>Kimler kapsam dışında?</h2>
<p>Kredi kuruluşları, finansal kuruluşlar, finansal kiralama, faktoring ve finansman şirketleri kısıtlamaya tabi değildir. Ayrıca yatırımın maliyetine eklenen finansman giderleri kısıtlamaya konu olmaz; yatırım tamamlandıktan sonra gider yazılan faiz ve kur farkları ise kapsamdadır. Araçta finansman giderlerinin yatırım maliyetine eklenen kısmını ayrıca girerseniz hesaptan düşülür.</p>

<h2>Formül</h2>
<ul>
<li>Aşan yabancı kaynak = Yabancı kaynaklar − Öz kaynaklar (öz kaynak sıfır veya negatifse yabancı kaynağın tamamı)</li>
<li>Aşım oranı = Aşan yabancı kaynak ÷ Yabancı kaynaklar</li>
<li>Kısıtlamaya konu gider = (Finansman giderleri − yatırım maliyetine eklenenler) × Aşım oranı</li>
<li>KKEG = Kısıtlamaya konu gider × %10</li>
</ul>
<p>Karşılaştırma dönem sonu bilançosuyla yapılır. İdare görüşüne göre öz kaynak, Vergi Usul Kanunu'na göre düzenlenen bilançoda dönem kâr veya zararı dahil, vergi ve diğer yasal yükümlülük karşılıkları ayrılmadan önceki tutardır. Hesap geçici vergi dönemlerinde de yapılır: her dönem sonunun bilançosu ve o döneme kadar (kümülatif) oluşan finansman giderleri kullanılır.</p>

<h2>Örnek hesaplama</h2>
<p>Bir şirketin dönem sonu bilançosunda yabancı kaynaklar 85.000.000 TL, öz kaynaklar 34.000.000 TL'dir. Dönemde 12.600.000 TL finansman gideri oluşmuş, bunun 1.600.000 TL'si devam eden bir yatırımın maliyetine eklenmiştir.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Aşan yabancı kaynak (85.000.000 − 34.000.000)</td><td>51.000.000,00 TL</td></tr>
<tr><td>Aşım oranı (51.000.000 ÷ 85.000.000)</td><td>%60</td></tr>
<tr><td>Kısıtlamaya esas gider (12.600.000 − 1.600.000)</td><td>11.000.000,00 TL</td></tr>
<tr><td>Aşan kısma isabet eden gider (11.000.000 × %60)</td><td>6.600.000,00 TL</td></tr>
<tr><td><strong>KKEG (6.600.000 × %10)</strong></td><td><strong>660.000,00 TL</strong></td></tr>
</tbody>
</table>
<p>Öz kaynağı negatif olan işletmede yabancı kaynağın tamamı aşan kısım sayılır. Yabancı kaynakları 20.000.000 TL, öz kaynakları −2.000.000 TL ve finansman giderleri 3.000.000 TL olan bir işletmede aşım oranı %100, KKEG 3.000.000 × %10 = 300.000 TL'dir.</p>

<h2>Hangi giderler finansman gideridir?</h2>
<ul>
<li>Kredi faizleri, komisyonlar, kefalet ve teminat mektubu komisyonları gibi kredi kullanımına bağlı giderler.</li>
<li>Yabancı kaynaklardan doğan kur farkı giderleri; kredilerin dönem sonu değerlemesinden doğan kur farkları da dahildir. Ticari borç ve alınan avanslardan doğan kur farkları idare tarafından da kapsamda değerlendirilebilmektedir.</li>
<li>Vade farkları ve katılım bankalarına ödenen kâr payları.</li>
<li>Yabancı kaynağın kullanımıyla ilgili olmayan giderler (ör. genel banka masrafları) kapsam dışıdır; uygulamada POS komisyonları da kural olarak finansman gideri sayılmamaktadır.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kısıtlanan tutar kalıcı farktır; sonraki dönemlere devretmez ve geri alınmaz.</li>
<li>Yabancı kaynak ve öz kaynak, işletmede kullanılan kaynakların tamamını kapsar; ilişkili kişilerden borçlanmada örtülü sermaye hükümleri (KVK md. 12) ayrıca incelenmelidir. Örtülü sermaye sayılan borca ait faiz, kısıtlama hesabında tekrar dikkate alınmaz.</li>
<li>Kur farkı gelirleri ile giderlerinin netleştirilip netleştirilemeyeceği konusunda idarenin görüşlerini ve güncel özelgeleri kontrol edin.</li>
</ul>

<p>Kanunen kabul edilmeyen gider olarak eklenen tutarın vergiye etkisini <a href="/araclar/kurumlar-vergisi-hesaplama">kurumlar vergisi hesaplama</a> aracında görebilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 11/1-i (6322 sayılı Kanunla eklendi).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 41/9.</li>
<li>3490 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2021/02/20210204.htm">Resmî Gazete 04.02.2021, sayı 31385</a>): oran %10, 01.01.2021'den itibaren.</li>
<li>Kurumlar Vergisi Genel Tebliği (Seri No: 1) ve Gelir Vergisi Genel Tebliğlerinin finansman gider kısıtlamasına ilişkin bölümleri.</li>
</ul>
<p>Son kontrol tarihi 24.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Finansman gider kısıtlaması oranı 2026\'da kaç?', 'a' => '%10. Oran 3490 sayılı Cumhurbaşkanı Kararıyla 01.01.2021\'den itibaren uygulanmaktadır ve sonradan değiştirilmemiştir. Kanundaki üst sınır da %10\'dur.'],
        ['q' => 'Öz kaynak yabancı kaynaktan fazlaysa kısıtlama uygulanır mı?', 'a' => 'Hayır. Kısıtlama yalnızca yabancı kaynakların öz kaynakları aşan kısmına isabet eden finansman giderlerine uygulanır; aşım yoksa KKEG doğmaz.'],
        ['q' => 'Kur farkları finansman gideri sayılır mı?', 'a' => 'Yabancı kaynakların kullanımına bağlı kur farkı giderleri, dönem sonu değerlemesinden doğanlar dahil, kısıtlamaya konu edilir. Yatırımın maliyetine eklenen kur farkları ise kapsam dışıdır.'],
        ['q' => 'Geçici vergi dönemlerinde de hesaplanır mı?', 'a' => 'Evet. Her geçici vergi döneminin sonundaki bilançoya göre yabancı kaynak ve öz kaynak karşılaştırılır ve o döneme kadar oluşan finansman giderlerine aşım oranı uygulanır.'],
        ['q' => 'Kısıtlanan tutar muhasebeleştirilir mi?', 'a' => 'Gider muhasebede olduğu gibi kalır. Kısıtlanan tutar beyannamede kanunen kabul edilmeyen gider olarak kâra eklenir; uygulamada nazım hesaplarda ya da KKEG hesabında izlenir.'],
    ],
    'settings' => [
        ['fgk_oran', '10', 'Finansman gider kısıtlaması oranı (%, KVK 11/1-i, GVK 41/9; 3490 s. CBK)', 68],
    ],
];
