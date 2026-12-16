<?php
declare(strict_types=1);

return [
    'slug' => 'kar-marji-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Kâr marjı kârı satış fiyatına, kâr oranı (markup) maliyete göre ölçer; bu yüzden aynı ürün için markup her zaman marjdan büyüktür. Tutarlar KDV dahil ya da hariç girilebilir.',
    'content' => <<<'HTML'
<h2>Kâr marjı nasıl hesaplanır?</h2>
<p>Kâr marjı, satış fiyatının yüzde kaçının kâr olarak işletmede kaldığını gösterir. Kâr oranı (markup ya da maliyet üzerine kâr) ise maliyetin üzerine yüzde kaç eklendiğini ifade eder. İkisi aynı kârı farklı tabana göre ölçer: marj <strong>satışa</strong>, markup <strong>maliyete</strong> göre hesaplanır. Bu nedenle aynı ürün için markup her zaman marjdan büyüktür ve fiyatlama yaparken hangi oranın kastedildiği açıkça belirtilmelidir.</p>
<p>Araç dört farklı soruyu yanıtlar: maliyet ve satış fiyatı bilindiğinde marj ve markup nedir; maliyet ve hedef marj bilindiğinde satış fiyatı ne olmalıdır; maliyet ve markup bilindiğinde satış fiyatı nedir; satış fiyatı ve hedef marj bilindiğinde ürün en fazla kaça alınabilir.</p>

<h2>Formül</h2>
<ul>
<li>Kâr = satış fiyatı − maliyet</li>
<li>Kâr marjı (%) = kâr / satış fiyatı × 100</li>
<li>Kâr oranı / markup (%) = kâr / maliyet × 100</li>
<li>Hedef marjdan satış fiyatı = maliyet / (1 − marj / 100)</li>
<li>Markuptan satış fiyatı = maliyet × (1 + markup / 100)</li>
<li>Satış fiyatı ve marjdan azami maliyet = satış fiyatı × (1 − marj / 100)</li>
<li>Dönüşüm: markup = marj / (1 − marj) · marj = markup / (1 + markup) (oranlar ondalık olarak)</li>
</ul>
<p>Tutarları KDV dahil girdiğinizde araç önce KDV'yi ayrıştırır: KDV hariç tutar = KDV dahil tutar / (1 + KDV oranı). KDV işletme için gelir ya da gider değil, devlete aktarılan bir vergidir; bu yüzden kâr ve oranlar her zaman KDV hariç tutarlarla hesaplanır. Sonuçta satış fiyatının KDV dahil karşılığı da gösterilir.</p>

<h2>Örnek hesaplama</h2>
<p>KDV hariç 800 TL'ye alınan bir ürün KDV hariç 1.000 TL'ye satılıyor:</p>
<ul>
<li>Kâr = 1.000 − 800 = <strong>200 TL</strong></li>
<li>Kâr marjı = 200 / 1.000 × 100 = <strong>%20</strong></li>
<li>Markup = 200 / 800 × 100 = <strong>%25</strong></li>
<li>%20 KDV ile satış fiyatı = 1.000 × 1,20 = <strong>1.200 TL</strong></li>
</ul>
<p>Aynı ürün için %30 marj hedefleniyorsa satış fiyatı 800 / (1 − 0,30) = <strong>1.142,86 TL</strong> olmalıdır. Maliyetin üzerine %30 eklemek ise 800 × 1,30 = 1.040 TL eder ve bu fiyatta marj yalnızca %23,08'dir. Fiyat listelerinde sık yapılan hata, hedef marj yerine maliyete aynı yüzdeyi eklemektir.</p>
<p>Fiyatlar KDV dahil girilirse: %20 KDV dahil 960 TL alış ve 1.200 TL satış, KDV ayrıştırıldığında yine 800 TL ve 1.000 TL'ye karşılık gelir; marj %20, markup %25 olarak bulunur.</p>

<h2>Satış fiyatından azami alış maliyeti</h2>
<p>Piyasa fiyatı belli olan bir ürün için tedarikçiyle pazarlık yaparken soru tersine döner: hedef marjı korumak için ürün en fazla kaça alınabilir? KDV hariç 1.500 TL'ye satılabilen bir ürün için %25 marj hedefleniyorsa azami maliyet 1.500 × (1 − 0,25) = <strong>1.125 TL</strong> olur. Bu maliyetin %20 KDV dahil karşılığı 1.350 TL, satış fiyatınınki 1.800 TL'dir. Bu fiyatlarda kâr 375 TL, markup %33,33'tür.</p>

<h2>Komisyon ve kesintilerin marja etkisi</h2>
<p>800 TL'ye alınıp 1.000 TL'ye satılan üründe satış kanalı %3 komisyon kesiyorsa işletmeye kalan net satış tutarı 970 TL'dir. Hesap 970 TL üzerinden yapıldığında kâr 170 TL'ye, marj %20'den <strong>%17,53</strong>'e, markup %25'ten %21,25'e düşer. Pazar yeri, kart ödeme ve kargo kesintileri çoğu zaman marjı birkaç puan aşağı çeker; fiyat listesi bu net tutara göre kurulmalıdır.</p>

<h2>Marj ve markup karşılık tablosu</h2>
<table>
<thead><tr><th>Kâr marjı</th><th>Karşılık gelen markup</th><th>800 TL maliyette satış fiyatı</th></tr></thead>
<tbody>
<tr><td>%10</td><td>%11,11</td><td>888,89 TL</td></tr>
<tr><td>%20</td><td>%25,00</td><td>1.000,00 TL</td></tr>
<tr><td>%25</td><td>%33,33</td><td>1.066,67 TL</td></tr>
<tr><td>%30</td><td>%42,86</td><td>1.142,86 TL</td></tr>
<tr><td>%40</td><td>%66,67</td><td>1.333,33 TL</td></tr>
<tr><td>%50</td><td>%100,00</td><td>1.600,00 TL</td></tr>
</tbody>
</table>
<p>Tablo, marj yükseldikçe aynı marjı elde etmek için gereken markup'ın hızla arttığını gösterir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Maliyet olarak yalnızca alış fiyatını değil, ürüne yüklenebilen nakliye, gümrük ve ambalaj gibi giderleri de kullanın. Genel giderler hesaba katılmazsa brüt kâr marjı bulunur; net kârlılık daha düşüktür.</li>
<li>Kâr marjı %100'e ulaşamaz; %100 marj, maliyetin sıfır olduğu anlamına gelir. Markup için böyle bir üst sınır yoktur.</li>
<li>Alış ve satışta farklı KDV oranı uygulanıyorsa tutarları KDV hariç girin. KDV dahil seçeneğinde seçilen oran hem maliyete hem satış fiyatına uygulanır.</li>
<li>İskonto, komisyon ve kart ödeme kesintileri satış fiyatını düşürür. Hedef marjı tutturmak için bu kesintileri düştükten sonraki net satış tutarını girin.</li>
<li>Satış fiyatı maliyetin altındaysa kâr ve oranlar eksi çıkar; bu durum zararlı satışı gösterir.</li>
</ul>

<h2>İlgili hesaplamalar</h2>
<p>Tek bir tutarın KDV'sini ayırmak veya eklemek için <a href="/araclar/kdv-hesaplama">KDV Hesaplama</a> aracını kullanabilirsiniz. Personel giderini birim maliyete yansıtırken brüt ücretin işverene toplam maliyeti <a href="/araclar/isveren-maliyeti-hesaplama">İşveren Maliyeti Hesaplama</a> aracıyla bulunur. Vadeli satışlarda fiyata eklenecek vade farkının hangi gün sayısıyla hesaplanacağını <a href="/araclar/ortalama-vade-hesaplama">Ortalama Vade Hesaplama</a> aracı gösterir.</p>

<p>Satılan malın maliyeti bilinmiyorsa önce <a href="/araclar/stok-maliyeti-hesaplama">stok maliyeti hesaplama</a> aracıyla bulabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p>Kâr marjı ve markup ticari hesap yöntemleridir; doğrudan bir yasal oranı yoktur. KDV ayrıştırmasında <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 28 ve ilgili Cumhurbaşkanı Kararı ile belirlenen %1, %10 ve %20 oranları esas alınır.</p>
HTML,
    'faq' => [
        ['q' => 'Kâr marjı ile kâr oranı (markup) arasındaki fark nedir?', 'a' => 'Marj kârı satış fiyatına, markup ise maliyete böler. 800 TL\'ye alınıp 1.000 TL\'ye satılan üründe kâr 200 TL\'dir; marj %20, markup %25 olur.'],
        ['q' => '%30 kâr marjı için satış fiyatı nasıl bulunur?', 'a' => 'Maliyeti (1 − 0,30) yani 0,70\'e bölün. 800 TL maliyetli ürün için satış fiyatı 800 / 0,70 = 1.142,86 TL olur. Maliyeti 1,30 ile çarpmak %30 markup verir, marj %23,08\'de kalır.'],
        ['q' => 'Kâr marjı hesaplanırken KDV dahil edilir mi?', 'a' => 'Hayır. KDV tahsil edilip devlete ödenen bir vergidir. Araç KDV dahil girilen tutarlardan önce KDV\'yi ayrıştırır, kâr ve oranları KDV hariç tutarlarla hesaplar.'],
        ['q' => 'Markup %100 olursa marj kaç olur?', 'a' => 'Markup %100, satış fiyatının maliyetin iki katı olduğu anlamına gelir. Bu durumda marj %50\'dir. Dönüşüm formülü: marj = markup / (1 + markup).'],
        ['q' => 'Kâr marjı %100\'ü geçebilir mi?', 'a' => 'Geçemez. Kâr satış fiyatından büyük olamayacağı için marj her zaman %100\'ün altındadır. Markup ise sınırsız büyüyebilir.'],
        ['q' => 'Satış fiyatı belliyse ürünü en fazla kaça alabilirim?', 'a' => 'Satış fiyatını (1 − hedef marj) ile çarpın. KDV hariç 1.500 TL\'ye satılan ürün için %25 marj hedefleniyorsa azami maliyet 1.500 × 0,75 = 1.125 TL olur.'],
    ],
];
