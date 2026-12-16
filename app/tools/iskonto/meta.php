<?php
declare(strict_types=1);

return [
    'slug' => 'iskonto-hesaplama',
    'name' => 'İskonto Hesaplama',
    'menu_label' => 'İskonto',
    'short_desc' => 'Liste fiyatına tek veya zincir iskonto uygulayın; etkin iskonto oranını, KDV dahil tutarı ve hedef fiyat için gereken iskontoyu bulun.',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Zincir iskontoda oranlar toplanmaz; her iskonto bir öncekinden kalan tutara uygulanır, bu yüzden %10+%5+%2 gibi bir zincirin etkin oranı oranların toplamından düşüktür. KDV iskonto sonrası tutar üzerinden eklenir.',
    'content' => <<<'HTML'
<h2>İskonto nasıl hesaplanır?</h2>
<p>İskonto, satıcının liste fiyatından yaptığı indirimdir. Toptan ticarette aynı ürün için birden fazla iskonto üst üste verilebilir: bayi iskontosu, peşin ödeme iskontosu, kampanya iskontosu gibi. Bu durumda oranlar <strong>toplanmaz</strong>; her iskonto, bir önceki iskontodan sonra kalan tutara uygulanır. Fiyat listelerinde "%10+%5+%2" biçiminde yazılan bu uygulamaya zincir (kademeli) iskonto denir.</p>
<p>Araç iki soruyu yanıtlar: liste fiyatına belirli oranlar uygulandığında net fiyat ve toplam etkin iskonto oranı nedir; liste fiyatından belirli bir net fiyata inmek için yüzde kaç iskonto gerekir. İkinci soruda daha önce uygulanmış iskontolar girilirse araç, hedefe ulaşmak için gereken <strong>ek</strong> iskonto oranını verir.</p>

<h2>Formül</h2>
<ul>
<li>Her adımda kalan tutar = önceki kalan tutar × (1 − iskonto oranı / 100)</li>
<li>Net fiyat = liste fiyatı × (1 − r<sub>1</sub>) × (1 − r<sub>2</sub>) × … (oranlar ondalık olarak)</li>
<li>Toplam etkin iskonto oranı = (1 − net fiyat / liste fiyatı) × 100</li>
<li>Hedef fiyat için gereken oran = (1 − hedef net fiyat / iskonto öncesi tutar) × 100</li>
<li>KDV = iskonto sonrası tutar × KDV oranı / 100</li>
</ul>
<p>Zincir iskontonun sırası sonucu değiştirmez: %10+%5 ile %5+%10 aynı net fiyatı verir, çünkü çarpma işleminde sıra önemli değildir. Değişen yalnızca adım adım gösterilen iskonto tutarlarıdır.</p>

<h2>Örnek hesaplama</h2>
<p>KDV hariç liste fiyatı 10.000 TL olan bir ürüne %10+%5+%2 zincir iskonto uygulanıyor:</p>
<table>
<thead><tr><th>Adım</th><th>Oran</th><th>İskonto tutarı</th><th>Kalan tutar</th></tr></thead>
<tbody>
<tr><td>1</td><td>%10</td><td>1.000,00 TL</td><td>9.000,00 TL</td></tr>
<tr><td>2</td><td>%5</td><td>450,00 TL</td><td>8.550,00 TL</td></tr>
<tr><td>3</td><td>%2</td><td>171,00 TL</td><td>8.379,00 TL</td></tr>
</tbody>
</table>
<p>Toplam iskonto 1.621 TL, toplam etkin iskonto oranı 1.621 / 10.000 = <strong>%16,21</strong> olur. Oranlar toplanıp %17 iskonto uygulansaydı net fiyat 8.300 TL çıkardı; aradaki 79 TL fark, zincir iskontonun basit toplamdan her zaman daha az indirim sağlamasından kaynaklanır. Ürün %20 KDV'ye tabiyse KDV 8.379 × 0,20 = <strong>1.675,80 TL</strong>, faturanın KDV dahil toplamı <strong>10.054,80 TL</strong> olur.</p>

<h2>Hedef fiyattan iskonto oranı</h2>
<p>Müşteri aynı ürünü KDV hariç 8.000 TL'ye almak istiyorsa liste fiyatı üzerinden gereken tek iskonto (1 − 8.000 / 10.000) × 100 = <strong>%20</strong>'dir. Faturada %10+%5 iskonto zaten yer alıyorsa fiyat 8.550 TL'ye inmiştir; hedefe ulaşmak için bu tutara uygulanacak ek iskonto (1 − 8.000 / 8.550) × 100 = <strong>%6,43</strong> olur. Üç adımın toplam etkin oranı yine %20'dir.</p>

<h2>İskonto ve KDV matrahı</h2>
<p>Fatura üzerinde gösterilen ve ticari teamüllere uygun iskontolar KDV matrahına dahil edilmez. Bu yüzden KDV, liste fiyatı üzerinden değil, iskontolar düşüldükten sonraki tutar üzerinden hesaplanır. Satıştan sonra verilen iskontolar (ciro primi, yıl sonu iskontosu gibi) için ayrıca fatura düzenlenir ve KDV düzeltmesi ilgili döneme göre yapılır; bu durum aracın kapsamı dışındadır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Araç liste fiyatını KDV hariç kabul eder. Elinizde KDV dahil fiyat varsa önce KDV'yi ayrıştırın; <a href="/araclar/kdv-hesaplama">KDV Hesaplama</a> aracı bunu yapar.</li>
<li>Etkin iskonto oranı, liste fiyatının yüzde kaçının indirildiğini gösterir; tedarikçi tekliflerini karşılaştırırken tek tek oranlara değil bu orana bakın.</li>
<li>%100 iskonto fiyatı sıfırlar. Bedelsiz teslimlerde KDV matrahı emsal bedel üzerinden ayrıca değerlendirilir.</li>
<li>İskontolu satış fiyatının kârlılığını görmek için net fiyatı <a href="/araclar/kar-marji-hesaplama">Kâr Marjı Hesaplama</a> aracına girebilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 25/a uyarınca fatura ve benzeri vesikalarda gösterilmek şartıyla ticari teamüllere uygun olarak yapılan iskontolar matraha dahil edilmez. KDV oranları md. 28 ve ilgili Cumhurbaşkanı Kararı ile belirlenen %1, %10 ve %20 oranlarıdır. İskonto oranı ve hesap yöntemi taraflar arasındaki ticari anlaşmaya bağlıdır; yasal bir oranı yoktur.</p>
HTML,
    'faq' => [
        ['q' => '%10+%5 iskonto toplam yüzde kaç eder?', 'a' => '%15 değil, %14,5 eder. İkinci iskonto ilkinden kalan tutara uygulanır: 100 × 0,90 × 0,95 = 85,50; toplam indirim %14,5\'tir.'],
        ['q' => 'Zincir iskontoda oranların sırası önemli mi?', 'a' => 'Net fiyat açısından önemli değildir; %10+%5 ile %5+%10 aynı sonucu verir. Yalnızca her adımdaki iskonto tutarı değişir.'],
        ['q' => 'KDV iskontodan önce mi sonra mı hesaplanır?', 'a' => 'Faturada gösterilen iskontolar KDV matrahından düşülür (KDV Kanunu md. 25/a). KDV, iskonto sonrası tutar üzerinden hesaplanır.'],
        ['q' => 'Liste fiyatı 10.000 TL olan ürünü 8.000 TL\'ye vermek için yüzde kaç iskonto gerekir?', 'a' => '(1 − 8.000 / 10.000) × 100 = %20. Faturada %10+%5 zaten varsa fiyat 8.550 TL\'dir ve ek olarak %6,43 iskonto gerekir.'],
        ['q' => 'Ondalıklı iskonto oranı nasıl girilir?', 'a' => 'Ondalık için virgül kullanın, oranları artı işaretiyle ayırın: 10+2,5+1 gibi. En fazla 10 oran girilebilir.'],
    ],
];
