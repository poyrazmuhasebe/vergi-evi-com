<?php
declare(strict_types=1);

return [
    'slug' => 'yuzde-hesaplama',
    'name' => 'Yüzde Hesaplama',
    'menu_label' => 'Yüzde',
    'short_desc' => 'Bir sayının yüzdesi, iki sayının oranı, yüzde artış ve azalış, yüzde ekleme ve çıkarma, indirim öncesi asıl değer.',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Günlük işlerdeki yüzde soruları beş kalıba iner: bir sayının yüzdesi, bir sayının diğerinin yüzde kaçı olduğu, iki değer arasındaki yüzde değişim, yüzde ekleme veya çıkarma ve sonraki değerden asıl değeri bulma. Her kalıp ayrı bir modda, iki sayıyla çözülür.',
    'content' => <<<'HTML'
<h2>Yüzde nasıl hesaplanır?</h2>
<p>Yüzde, bir miktarın 100 birim üzerinden ifadesidir: %18, her 100 birimin 18 birimi demektir. Günlük işlerde yüzde soruları birkaç kalıba indirgenir. Aracın her modu bu kalıplardan birini çözer; iki sayıyı girmeniz yeterlidir. Eksi sayılar ve ondalıklı değerler (virgülle) girilebilir.</p>

<h2>Formüller</h2>
<table>
<thead><tr><th>Soru</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>X sayısının %Y'si kaçtır?</td><td>X × Y / 100</td></tr>
<tr><td>X, Y'nin yüzde kaçıdır?</td><td>X / Y × 100</td></tr>
<tr><td>X'ten Y'ye yüzde değişim nedir?</td><td>(Y − X) / X × 100</td></tr>
<tr><td>X'e %Y eklenince / çıkarılınca ne olur?</td><td>X × (1 + Y / 100) · X × (1 − Y / 100)</td></tr>
<tr><td>%Y artıştan / indirimden sonra X olan değerin aslı nedir?</td><td>X / (1 + Y / 100) · X / (1 − Y / 100)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<ul>
<li><strong>Bir sayının yüzdesi:</strong> 2.500 TL'nin %18'i 2.500 × 18 / 100 = <strong>450 TL</strong>'dir.</li>
<li><strong>Yüzde kaçı:</strong> 450 TL, 2.500 TL'nin 450 / 2.500 × 100 = <strong>%18</strong>'idir. Bir giderin toplam bütçedeki payı veya bir ürünün cirodaki ağırlığı bu şekilde bulunur.</li>
<li><strong>Yüzde değişim:</strong> Aylık satış 40.000 TL'den 46.000 TL'ye çıktıysa artış (46.000 − 40.000) / 40.000 × 100 = <strong>%15</strong>'tir. Satış ertesi ay yeniden 40.000 TL'ye düşerse azalış (40.000 − 46.000) / 46.000 × 100 = <strong>%13,04</strong> olur. Aynı tutardaki artış ve azalışın yüzdesi farklıdır, çünkü taban değişir.</li>
<li><strong>Yüzde ekleme ve çıkarma:</strong> 1.000 TL'ye %20 eklenince 1.200 TL, %20 çıkarılınca 800 TL bulunur.</li>
<li><strong>Asıl değer:</strong> %20 artışla 1.200 TL'ye ulaşmış bir fiyatın aslı 1.200 / 1,20 = <strong>1.000 TL</strong>'dir. %25 indirimle 750 TL'ye satılan ürünün indirimsiz fiyatı 750 / 0,75 = 1.000 TL'dir.</li>
</ul>

<h2>Sık yapılan hatalar</h2>
<p><strong>Yüzdeyi geri çıkarmak:</strong> 1.200 TL'lik fiyattan %20 düşülerek eski fiyata dönülemez; 1.200 × 0,80 = 960 TL eder. %20 artmış bir değerin aslını bulmak için 1,20'ye bölmek gerekir. KDV dahil tutardan KDV hariç tutarı bulurken de aynı kural geçerlidir.</p>
<p><strong>Ardışık yüzdeleri toplamak:</strong> Bir fiyat önce %10, sonra %10 artarsa toplam artış %20 değil, 1,10 × 1,10 = 1,21 yani %21'dir. Üst üste uygulanan indirimler için <a href="/araclar/iskonto-hesaplama">İskonto Hesaplama</a> aracı her adımı ayrı gösterir.</p>
<p><strong>Yüzde ile yüzde puanı karıştırmak:</strong> Bir oran %40'tan %45'e çıktığında artış <strong>5 yüzde puanıdır</strong>; yüzde olarak ifade edildiğinde (45 − 40) / 40 × 100 = %12,5 artış demektir. Faiz, enflasyon ve vergi oranlarındaki değişimler konuşulurken hangisinin kastedildiği belirtilmelidir.</p>

<h2>Muhasebede yüzde kullanımı</h2>
<p>Yüzde hesapları KDV, stopaj, iskonto, kâr marjı, zam ve kira artışı gibi pek çok işlemin temelidir. Bu işlemlerin her biri için ayrı araçlar vardır: KDV ayrıştırma için <a href="/araclar/kdv-hesaplama">KDV Hesaplama</a>, satış fiyatı ve marj için <a href="/araclar/kar-marji-hesaplama">Kâr Marjı Hesaplama</a>. Bu araç ise oranı belli olmayan genel yüzde sorularına yöneliktir ve yasal bir parametre kullanmaz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>"Yüzde kaçı" modunda bütün (Y) 0 olamaz; "yüzde değişim" modunda başlangıç değeri 0 olamaz.</li>
<li>Başlangıç değeri eksiyse yüzde değişim, başlangıcın mutlak değerine göre hesaplanır; böylece zarardan daha düşük zarara geçiş artış olarak görünür.</li>
<li>Sonuçlar en fazla dört ondalık basamakla gösterilir; para tutarlarında kuruşa yuvarlamayı kendiniz yapın.</li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Bir sayının yüzdesi nasıl hesaplanır?', 'a' => 'Sayıyı yüzde oranıyla çarpıp 100\'e bölün. 2.500\'ün %18\'i: 2.500 × 18 / 100 = 450.'],
        ['q' => 'İki sayı arasındaki yüzde artış nasıl bulunur?', 'a' => 'Farkı eski değere bölüp 100 ile çarpın. 40.000\'den 46.000\'e artış: 6.000 / 40.000 × 100 = %15.'],
        ['q' => '%20 artmış bir fiyatın eski hâli nasıl bulunur?', 'a' => 'Yeni fiyatı 1,20\'ye bölün. 1.200 TL / 1,20 = 1.000 TL. Yeni fiyattan %20 düşmek 960 TL verir ve yanlıştır.'],
        ['q' => 'Yüzde ile yüzde puanı arasındaki fark nedir?', 'a' => '%40\'tan %45\'e çıkış 5 yüzde puanlık artıştır; oransal olarak ise %12,5 artış demektir.'],
        ['q' => 'Üst üste iki kez %10 artış toplam yüzde kaç eder?', 'a' => '%21 eder: 1,10 × 1,10 = 1,21. Ardışık yüzdeler toplanmaz, çarpılır.'],
        ['q' => 'Bir sayı diğerinin yüzde kaçıdır?', 'a' => 'Parça bütüne bölünüp 100 ile çarpılır: (A / B) × 100. Örneğin 45, 180\'in (45 / 180) × 100 = %25\'idir.'],
    ],
];
