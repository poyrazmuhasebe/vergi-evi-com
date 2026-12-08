<?php
declare(strict_types=1);

return [
    'slug' => 'basabas-noktasi-hesaplama',
    'name' => 'Başabaş Noktası Hesaplama',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'briefcase',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Hangi satış düzeyinde ne kâr ne zarar edeceğinizi başabaş noktası gösterir: toplam gelirin toplam gidere eşit olduğu nokta. Hedef kâr için gereken satış ve güvenlik marjı da aynı hesaptan çıkar.',
    'content' => <<<'HTML'
<h2>Başabaş noktası nedir?</h2>
<p>Başabaş noktası, bir işletmenin toplam gelirinin toplam giderine eşit olduğu, yani ne kâr ne zarar ettiği satış düzeyidir. Bu noktanın altındaki her satış zarar, üstündeki her satış kâr demektir. Maliyet muhasebesinde maliyet-hacim-kâr analizi olarak da anılan bu hesap; fiyat belirleme, yeni bir ürün ya da şube açma, kira veya personel artışının satış hedefine etkisini görme gibi kararlarda kullanılır.</p>
<p>Hesap, giderlerin ikiye ayrılmasına dayanır:</p>
<ul>
<li><strong>Sabit giderler:</strong> Belli bir dönemde satış miktarından bağımsız olarak katlanılan giderler. Kira, idari personel ücreti, amortisman, sigorta, muhasebe ücreti gibi.</li>
<li><strong>Değişken giderler:</strong> Satılan her birimle birlikte artan giderler. Hammadde, satış komisyonu, ambalaj, kargo, birim başına enerji tüketimi gibi.</li>
</ul>

<h2>Formül</h2>
<ul>
<li><code>Birim katkı payı = birim satış fiyatı − birim değişken maliyet</code></li>
<li><code>Katkı payı oranı = birim katkı payı ÷ birim satış fiyatı</code></li>
<li><code>Başabaş miktarı = sabit giderler ÷ birim katkı payı</code></li>
<li><code>Başabaş satış tutarı = sabit giderler ÷ katkı payı oranı</code></li>
<li><code>Hedef kâr için miktar = (sabit giderler + hedef kâr) ÷ birim katkı payı</code></li>
<li><code>Güvenlik marjı = (planlanan satış − başabaş satışı) ÷ planlanan satış</code></li>
<li><code>Faaliyet kaldıracı = toplam katkı payı ÷ faaliyet kârı</code></li>
</ul>
<p>Katkı payı, satılan her birimin sabit giderleri karşılamaya ve kâra yaptığı katkıdır. Sabit giderlerin tamamı karşılandıktan sonra her ek birimin katkı payı doğrudan kâra dönüşür.</p>

<h2>Örnek hesaplama</h2>
<p>Bir atölyenin aylık sabit giderleri 300.000 TL'dir. Ürünü KDV hariç 250 TL'ye satıyor; bir ürünün hammadde, ambalaj ve komisyon maliyeti 150 TL'dir.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Birim katkı payı</td><td>250 − 150</td><td>100 TL</td></tr>
<tr><td>Katkı payı oranı</td><td>100 ÷ 250</td><td>%40</td></tr>
<tr><td>Başabaş miktarı</td><td>300.000 ÷ 100</td><td>3.000 adet</td></tr>
<tr><td>Başabaş satış tutarı</td><td>300.000 ÷ 0,40</td><td>750.000 TL</td></tr>
<tr><td>100.000 TL kâr için miktar</td><td>(300.000 + 100.000) ÷ 100</td><td>4.000 adet (1.000.000 TL)</td></tr>
</tbody>
</table>
<p>Atölye ayda 5.000 adet satmayı planlıyorsa güvenlik marjı (5.000 − 3.000) ÷ 5.000 = <strong>%40</strong>'tır: satışlar %40'a kadar düşse bile zarar edilmez. Planlanan satışta kâr 5.000 × 100 − 300.000 = 200.000 TL, faaliyet kaldıracı 500.000 ÷ 200.000 = 2,5'tir. Bu, satışlardaki %10'luk bir artışın kârı yaklaşık %25 artıracağı anlamına gelir.</p>
<p>Sonuç tam sayı çıkmadığında başabaş miktarı yukarı yuvarlanır. Örneğin sabit gider 100.000 TL, fiyat 75 TL ve değişken maliyet 42 TL ise başabaş miktarı 100.000 ÷ 33 = 3.030,30'dur; zarar etmemek için en az <strong>3.031 adet</strong> satılmalıdır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tüm tutarları aynı dönem için girin: aylık sabit giderle aylık satış miktarı, yıllık giderle yıllık miktar karşılaştırılır.</li>
<li>Fiyat ve maliyetleri KDV hariç kullanın. Tahsil edilen KDV işletmenin geliri değildir; indirilebilen KDV de maliyete girmez.</li>
<li>Birden çok ürün satılıyorsa satış karmasına göre ağırlıklı ortalama fiyat ve değişken maliyetle hesaplayın ya da her ürünü ayrı değerlendirin.</li>
<li>Analiz, fiyatın ve birim değişken maliyetin hacimle değişmediğini, sabit giderlerin de belli bir kapasite aralığında sabit kaldığını varsayar. Kapasite artışı (yeni makine, ek vardiya) sabit giderleri basamak şeklinde yükseltir.</li>
<li>Hedef kâr vergi öncesi faaliyet kârıdır. Vergi sonrası bir hedefiniz varsa önce vergi öncesine çevirin: vergi sonrası hedef ÷ (1 − vergi oranı).</li>
</ul>
<p>Satış fiyatını maliyet üzerine kâr oranı ekleyerek belirlemek için <a href="/araclar/kar-marji-hesaplama">kâr marjı hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Dayanak</h2>
<p>Başabaş analizi bir yönetim muhasebesi tekniğidir; yasal bir oran veya parametre içermez. Gider sınıflandırması için Tekdüzen Hesap Planı'nın 7 numaralı maliyet hesapları ve işletmenin kendi maliyet kayıtları esas alınır.</p>
HTML,
    'faq' => [
        ['q' => 'Başabaş noktası nasıl hesaplanır?', 'a' => 'Sabit giderler birim katkı payına (satış fiyatı eksi birim değişken maliyet) bölünür. Sabit gider 300.000 TL, fiyat 250 TL, değişken maliyet 150 TL ise başabaş noktası 300.000 ÷ 100 = 3.000 adettir.'],
        ['q' => 'Başabaş satış tutarı nedir?', 'a' => 'Başabaş miktarında elde edilen satış hasılatıdır. Sabit giderlerin katkı payı oranına bölünmesiyle de bulunur: 300.000 ÷ 0,40 = 750.000 TL.'],
        ['q' => 'Güvenlik marjı ne anlatır?', 'a' => 'Planlanan satışların, zarara geçmeden ne kadar düşebileceğini gösterir. 5.000 adet planlanan satışta başabaş 3.000 adet ise güvenlik marjı %40\'tır.'],
        ['q' => 'Fiyat değişken maliyetin altındaysa ne olur?', 'a' => 'Katkı payı sıfır ya da negatif olur; her satış zararı büyütür ve başabaş noktası oluşmaz. Fiyatı artırmak ya da değişken maliyeti düşürmek gerekir.'],
        ['q' => 'Hesapta KDV dahil fiyat mı kullanılır?', 'a' => 'Hayır. KDV işletmenin geliri değildir; satış fiyatı ve maliyetler KDV hariç girilmelidir.'],
    ],
];
