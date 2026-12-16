<?php
declare(strict_types=1);

return [
    'slug' => 'kidem-tazminati-karsiligi-hesaplama',
    'name' => 'Kıdem Tazminatı Karşılığı Hesaplama',
    'category' => 'donem-sonu-ve-degerleme',
    'icon' => 'users',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Dönem sonu kapanışında ayrılan kıdem tazminatı karşılığı, işletmenin çalışanlarına ileride ödeyebileceği kıdem tazminatının o günkü tutarıdır; değerleme günündeki tavan esas alınır, istenirse basit bir TMS 19 tahmini de yapılır.',
    'content' => <<<'HTML'
<h2>Kıdem tazminatı karşılığı nedir?</h2>
<p>Kıdem tazminatı karşılığı, işletmenin çalışanlarına ileride ödeyebileceği kıdem tazminatı yükümlülüğünün dönem sonundaki tutarıdır. 1475 sayılı İş Kanunu md. 14'e göre en az bir yıl çalışmış ve kanunda sayılan nedenlerle ayrılan işçiye her tam yıl için 30 günlük giydirilmiş brüt ücret tutarında tazminat ödenir; bir yıldan artan süreler oranlanır ve ücret, ayrılma tarihindeki kıdem tazminatı tavanını aşamaz. Karşılık, bu hesabın değerleme gününde bütün çalışanlar için yapılmasıyla bulunur. Ayrılan tek bir işçiye ödenecek tutar için <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı hesaplama</a> sayfasını kullanın.</p>
<p>Araç iki tutar hesaplar:</p>
<ul>
<li><strong>Kanuni tutar:</strong> Çalışanların tamamı değerleme gününde tazminat hakkı doğuracak şekilde ayrılsaydı ödenecek toplam tutar. Tek düzen hesap planında karşılık genellikle bu tutarla ayrılır.</li>
<li><strong>TMS 19 basit tahmin:</strong> Türkiye Muhasebe Standardı 19 (Çalışanlara Sağlanan Faydalar) yükümlülüğün bugünkü değerle ölçülmesini ister. Araç, tüm çalışanlara aynı ücret artışı, iskonto oranı, kalan süre ve tazminat alarak ayrılma olasılığını uygulayan basit bir tahmin yapar. Bu tahmin aktüeryal değerleme değildir; finansal raporlamada aktüerya hesabı kullanılmalıdır.</li>
</ul>

<h2>Formül</h2>
<ul>
<li>Hizmet süresi = İşe giriş günü ile değerleme günü (ikisi dahil) arası yıl, ay, gün</li>
<li>Esas ücret = min(aylık brüt ücret + düzenli ek ödemeler, değerleme günündeki kıdem tavanı)</li>
<li>Kanuni tutar = Esas ücret × (yıl + ay ÷ 12 + gün ÷ 365); bir yılı doldurmayanlar seçilmedikçe sıfır</li>
<li>TMS 19 tahmini = Kanuni tutar × ((1 + ücret artışı) ÷ (1 + iskonto oranı))<sup>kalan süre</sup> × ayrılma olasılığı</li>
<li>Bu dönem ayrılacak = Toplam karşılık − önceki dönemden devreden karşılık</li>
</ul>
<p>Kıdem tavanı sitenin ortak parametrelerinden değerleme gününe göre alınır; 2026 yılında 1 Ocak–30 Haziran için 64.948,77 TL, 1 Temmuz'dan itibaren 73.729,87 TL'dir. Tavanı elle de girebilirsiniz.</p>

<h2>Örnek hesaplama</h2>
<p>31.12.2026 değerlemesinde (tavan 73.729,87 TL) üç çalışanı olan bir işletmenin önceki dönemden devreden karşılığı 1.000.000 TL'dir.</p>
<table>
<thead><tr><th>Çalışan (giriş, giydirilmiş ücret)</th><th>Kıdem</th><th>Kanuni tutar</th></tr></thead>
<tbody>
<tr><td>1 (01.03.2015, 68.000,00)</td><td>11 yıl 10 ay 0 gün</td><td>804.666,67</td></tr>
<tr><td>2 (15.06.2020, 100.000,00; tavan 73.729,87)</td><td>6 yıl 6 ay 17 gün</td><td>482.678,15</td></tr>
<tr><td>3 (01.04.2026, 40.000,00)</td><td>0 yıl 9 ay 0 gün</td><td>0,00</td></tr>
<tr><td colspan="2"><strong>Toplam</strong></td><td><strong>1.287.344,82</strong></td></tr>
</tbody>
</table>
<p>Birinci çalışan için 68.000 × (11 + 10 ÷ 12) = 804.666,67 TL; ikinci çalışanın ücreti tavanı aştığı için 73.729,87 × (6 + 6 ÷ 12 + 17 ÷ 365) = 482.678,15 TL bulunur. Üçüncü çalışan bir yılı doldurmadığı için dahil edilmez. Devreden karşılık 1.000.000 TL olduğundan bu dönem 287.344,82 TL ek karşılık ayrılır: 654 Karşılık Giderleri (veya maliyet hesaplarını 7/A seçeneğiyle izleyenlerde ilgili gider hesabı, ör. 770 Genel Yönetim Giderleri) borç, 472 Kıdem Tazminatı Karşılığı alacak. Bu tutar beyannamede KKEG olarak kâra eklenir.</p>
<p>Aynı çalışanlar için iskonto oranı %28, ücret artışı %24, ayrılmaya kadar beklenen süre 8 yıl ve tazminat alarak ayrılma olasılığı %60 varsayılırsa katsayı (1,24 ÷ 1,28)<sup>8</sup> × 0,60 = 0,4654 olur ve TMS 19 tahmini 599.155,93 TL'ye iner. Bu durumda devreden bakiyenin 400.844,07 TL'si iptal edilir: 472 borç, 644 Konusu Kalmayan Karşılıklar alacak.</p>

<h2>Vergi karşısındaki durum</h2>
<p>Vergi mevzuatında kıdem tazminatı karşılığının gider yazılmasına izin veren bir hüküm yoktur; Gelir Vergisi Kanunu md. 40 ve Kurumlar Vergisi Kanunu md. 8 ile Vergi Usul Kanunu'nun değerleme hükümleri bu karşılığı indirilecek giderler arasında saymaz. Bu nedenle ayrılan karşılık ticari kârı azaltır ama beyannamede kanunen kabul edilmeyen gider olarak kâra eklenir. Tazminat fiilen ödendiği dönemde gider yazılır; ödeme daha önce KKEG yapılan karşılıktan karşılanıyorsa, uygulamada ödenen tutar o dönemin beyannamesinde indirim olarak dikkate alınır. Karşılık iptali (644) de daha önce vergilendirildiği için beyannamede indirim konusu yapılır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Giydirilmiş ücrete yol, yemek, ikramiyelerin aylık payı gibi süreklilik arz eden ödemeler dahildir; arızi ödemeler dahil edilmez.</li>
<li>Bir yıl içinde ödenmesi beklenen kısım kısa vadeli (372) hesapta izlenebilir; araç toplamı 472 hesabına kaydeder.</li>
<li>İstifa gibi tazminat hakkı doğurmayan ayrılmalar kanuni tutarda dikkate alınmaz; olasılık varsayımı yalnız TMS 19 tahmininde kullanılır.</li>
<li>TMS 19'da aktüeryal kazanç ve kayıplar diğer kapsamlı gelirde gösterilir; araç bu ayrımı yapmaz.</li>
</ul>

<p>Gelecek dönemlere ait peşin ödenmiş giderlerin aylara dağıtımı için <a href="/araclar/pesin-gider-dagitimi-hesaplama">peşin gider dağıtımı</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1475&amp;MevzuatTur=1&amp;MevzuatTertip=5">1475 sayılı İş Kanunu</a> md. 14 (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı Kanun</a> geçici md. 6 ile yürürlükte).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 40; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 8 ve 11.</li>
<li>TMS 19 Çalışanlara Sağlanan Faydalar; Muhasebe Sistemi Uygulama Genel Tebliği (372, 472, 644, 654 ve 7/A gider hesapları).</li>
</ul>
<p>Son kontrol tarihi 24.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Kıdem tazminatı karşılığı gider yazılabilir mi?', 'a' => 'Muhasebede gider yazılır, ancak vergi matrahının tespitinde gider kabul edilmez. Ayrılan tutar beyannamede KKEG olarak kâra eklenir; tazminat fiilen ödendiğinde gider olur.'],
        ['q' => 'Karşılık hesabında hangi kıdem tavanı kullanılır?', 'a' => 'Değerleme gününde yürürlükteki tavan kullanılır. 31.12.2026 değerlemesinde tavan 73.729,87 TL\'dir. Tavanı aşan giydirilmiş ücretler tavanla sınırlanır.'],
        ['q' => 'Bir yılını doldurmayan çalışanlar için karşılık ayrılır mı?', 'a' => 'Kanuni tutarda bir yılını doldurmayan çalışanın tazminat hakkı olmadığından karşılık ayrılmaz. TMS 19 uygulamasında bu çalışanlar da yükümlülüğe dahil edilebilir; araçta seçenekle dahil edebilirsiniz.'],
        ['q' => 'TMS 19 tahmini neden kanuni tutardan düşük çıkıyor?', 'a' => 'TMS 19 yükümlülüğü bugünkü değerle ölçer: gelecekteki ödeme ücret artışıyla büyütülür, iskonto oranıyla bugüne indirgenir ve tazminat alarak ayrılma olasılığıyla çarpılır. İskonto oranı ücret artışından yüksekse ve olasılık %100\'ün altındaysa tahmin kanuni tutardan düşük olur.'],
        ['q' => 'Karşılık fazla ayrılmışsa ne yapılır?', 'a' => 'Toplam karşılık devreden bakiyeden azsa fark iptal edilir: 472 Kıdem Tazminatı Karşılığı borç, 644 Konusu Kalmayan Karşılıklar alacak. Daha önce KKEG yapılan karşılığın iptali beyannamede indirim konusu yapılır.'],
    ],
];
