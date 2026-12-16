<?php
declare(strict_types=1);

return [
    'slug' => 'iki-bilinmeyenli-kdv-matrah-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Satışlar iki farklı KDV oranından yapılmışsa ve elde yalnız genel toplam ile toplam KDV varsa, her orana düşen matrah ve KDV iki bilinmeyenli denklemle bulunur; Z raporu ve mali hafıza raporu kontrolünde işe yarar.',
    'content' => <<<'HTML'
<h2>Bu hesaplama ne işe yarar?</h2>
<p>Yazar kasa (ÖKC) kullanan işletmelerde Z raporları eksik geldiğinde, aylık <strong>mali hafıza raporundan</strong> yalnızca dönemin toplam satışı ve toplam KDV'si görülebilir. Satışlar iki farklı oranda (ör. %10 ve %20) yapılmışsa, beyannamede her oranın matrahını ayrı göstermek gerekir. İki bilinmeyenli denklemle bu matrahlar toplamdan geriye doğru bulunur.</p>
<h2>Nasıl hesaplanır?</h2>
<ol>
<li>KDV dahil genel toplamdan toplam KDV düşülerek toplam matrah bulunur: <code>M = Genel toplam − KDV</code>.</li>
<li>İki bilinmeyen (1. ve 2. oranın matrahı) için iki denklem kurulur: <code>m1 + m2 = M</code> ve <code>m1 × r1 + m2 × r2 = KDV</code>.</li>
<li>Çözüm: <code>m1 = (KDV − r2 × M) / (r1 − r2)</code>, <code>m2 = M − m1</code>.</li>
<li>1. oranın KDV'si <code>m1 × r1</code> olarak yuvarlanır; 2. oranın KDV'si kuruş farkı kalmasın diye <code>toplam KDV − 1. oranın KDV'si</code> alınır. Böylece sağlama her zaman sıfırdır.</li>
</ol>
<h2>Örnek hesaplama</h2>
<p>Mali hafıza raporunda genel toplam <strong>20.000,00 TL</strong>, toplam KDV <strong>2.658,51 TL</strong>; satışlar %8 ve %18 oranlı olsun.</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Toplam matrah</td><td>20.000,00 − 2.658,51</td><td>17.341,49 TL</td></tr>
<tr><td>%18 matrahı</td><td>(2.658,51 − 0,08 × 17.341,49) / (0,18 − 0,08)</td><td>12.711,91 TL</td></tr>
<tr><td>%8 matrahı</td><td>17.341,49 − 12.711,91</td><td>4.629,58 TL</td></tr>
<tr><td>%18 KDV</td><td>12.711,91 × 0,18</td><td>2.288,14 TL</td></tr>
<tr><td>%8 KDV</td><td>2.658,51 − 2.288,14</td><td>370,37 TL</td></tr>
</tbody>
</table>
<p>Kontrol: 12.711,91 + 2.288,14 + 4.629,58 + 370,37 = 20.000,00 TL.</p>
<p>%8 ve %18 oranları 10.07.2023 öncesi dönemlere aittir; geçmiş yıl kayıtlarının kontrolünde bu oranlarla çalışılır. Güncel oranlarla bir örnek: bir lokantanın aylık mali hafıza raporunda genel toplam <strong>86.420,00 TL</strong>, toplam KDV <strong>12.318,18 TL</strong>; satışlar %10 (yemek) ve %20 (alkollü içecek gibi) oranlı.</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Toplam matrah</td><td>86.420,00 − 12.318,18</td><td>74.101,82 TL</td></tr>
<tr><td>%10 matrahı</td><td>(12.318,18 − 0,20 × 74.101,82) / (0,10 − 0,20)</td><td>25.021,84 TL</td></tr>
<tr><td>%20 matrahı</td><td>74.101,82 − 25.021,84</td><td>49.079,98 TL</td></tr>
<tr><td>%10 KDV</td><td>25.021,84 × 0,10</td><td>2.502,18 TL</td></tr>
<tr><td>%20 KDV</td><td>12.318,18 − 2.502,18</td><td>9.816,00 TL</td></tr>
</tbody>
</table>
<p>Kontrol: 25.021,84 + 2.502,18 + 49.079,98 + 9.816,00 = 86.420,00 TL. %20 grubunun KDV'si "matrah × oran" ile de 9.816,00 TL çıktığı için kuruş farkı yoktur.</p>
<h2>Toplu hesap</h2>
<p>Günlük Z raporlarını tek tek çözmek için "Toplu" seçeneğini kullanın: Excel'de tutar ve KDV sütunlarını seçip kopyalayın, kutuya yapıştırın. Her satır ayrı çözülür, alt satırda toplamlar verilir. Sonuç tablosunu kopyalayıp yeniden Excel'e yapıştırabilir ya da CSV olarak indirebilirsiniz.</p>
<h2>Üç farklı KDV oranı varsa</h2>
<p>Üç oranda üç bilinmeyen, ama yalnızca iki denklem vardır (toplam matrah ve toplam KDV). Bu yüzden yalnızca toplam ve KDV ile <strong>tek bir doğru sonuç bulunamaz</strong>; aynı toplamı veren sonsuz sayıda dağılım vardır. İki yol sunuyoruz:</p>
<ul>
<li><strong>Bir grubun değeri biliniyorsa</strong> (ör. %1'lik satışların matrahı, KDV'si ya da KDV dahil tutarı fişlerden veya başka bir kayıttan biliniyorsa), o grup düşülür ve kalan iki oran kesin çözülür. Örneğin genel toplam 125.000,00 TL, toplam KDV 16.842,50 TL ve %1'lik satışların KDV dahil tutarı 15.150,00 TL ise %1 grubunun matrahı 15.000,00 TL (KDV 150,00 TL), %10 grubunun matrahı 19.390,00 TL (KDV 1.939,00 TL), %20 grubunun matrahı 73.767,50 TL (KDV 14.753,50 TL) olarak bulunur.</li>
<li><strong>Hiçbir grup bilinmiyorsa</strong> her oranın matrahının alabileceği en düşük ve en yüksek değer gösterilir. Bu aralık, hangi dağılımların matematiksel olarak mümkün olduğunu görmenizi sağlar ama beyan için tek başına yeterli değildir. Aynı örnekte %1 grubu bilinmeseydi %20 matrahının 60.267,50 TL ile 82.952,24 TL arasında olabileceği görülürdü.</li>
</ul>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Toplam KDV, matrahın düşük oranla ve yüksek oranla hesaplanan KDV'si arasında olmalıdır. Değilse girilen oranlar yanlıştır ya da toplamlarda hata vardır; araç bu durumda uyarır.</li>
<li>Kasada %0 (istisna) satış varsa o grubun oranını 0 girin.</li>
<li>Sonuç, toplamlardan geriye yapılan bir hesaplamadır. Mümkünse ÖKC'den alınacak KDV gruplarına göre döküm (EKÜ raporu) ile karşılaştırın.</li>
<li>Tek bir tutarın içindeki KDV'yi ayırmak için iki bilinmeyenli denkleme gerek yoktur; <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracında "KDV dahil" seçeneğini kullanın.</li>
<li>Bulunan matrahlar 1 No.lu KDV Beyannamesinde ilgili oran satırlarına yazılır. Tevkifatlı satışlar bu hesaba katılmamalıdır; onlar için <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplamasını</a> kullanın.</li>
</ul>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 20 (matrah) ve md. 28 (oranlar); ÖKC kullanımı için 426 Sıra No.lu VUK Genel Tebliği.</p>
HTML,
    'faq' => [
        ['q' => 'Mali hafıza raporunda toplam KDV görünüyor ama oranlara göre döküm yok. Matrahları nasıl ayırırım?', 'a' => 'Genel toplamı, toplam KDV\'yi ve iki KDV oranını girin. Araç iki bilinmeyenli denklemle her oranın matrahını ve KDV\'sini hesaplar.'],
        ['q' => '%10 ve %20 oranlı satışların matrahı nasıl ayrılır?', 'a' => 'Genel toplam 86.420,00 TL ve toplam KDV 12.318,18 TL ise toplam matrah 74.101,82 TL\'dir. Denklem çözüldüğünde %10 grubunun matrahı 25.021,84 TL (KDV 2.502,18 TL), %20 grubunun matrahı 49.079,98 TL (KDV 9.816,00 TL) çıkar.'],
        ['q' => '"Bu KDV tutarı bu oranlarla oluşamaz" uyarısı ne anlama gelir?', 'a' => 'Toplam KDV, tüm satış düşük oranlı olsaydı çıkacak KDV ile tüm satış yüksek oranlı olsaydı çıkacak KDV arasında olmalıdır. Bu aralığın dışında kalıyorsa oranlardan biri yanlış girilmiştir ya da toplamlarda hata vardır.'],
        ['q' => 'Üç farklı KDV oranında matrahlar neden kesin hesaplanamıyor?', 'a' => 'Üç bilinmeyen için yalnızca iki bilgi (toplam matrah ve toplam KDV) vardır. Bir grubun matrahını, KDV\'sini ya da KDV dahil tutarını girerseniz kalan iki grup kesin hesaplanır.'],
        ['q' => 'Birden fazla günün Z raporunu aynı anda hesaplayabilir miyim?', 'a' => 'Evet. "Toplu" seçeneğinde Excel\'den kopyaladığınız tutar ve KDV sütunlarını yapıştırın; her satır ayrı çözülür ve toplamlar verilir. Veriler hiçbir yere kaydedilmez.'],
        ['q' => '2. oranın KDV\'si neden "matrah × oran" ile birkaç kuruş farklı?', 'a' => 'Kuruş yuvarlamaları sonucu toplam KDV\'yi tutturmak için 2. oranın KDV\'si toplam KDV\'den 1. oranın KDV\'si çıkarılarak bulunur. Fark 5 kuruşu aşarsa araç ayrıca uyarır.'],
    ],
];
