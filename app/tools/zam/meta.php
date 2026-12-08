<?php
declare(strict_types=1);

return [
    'slug' => 'zam-hesaplama',
    'name' => 'Zam ve İndirim Hesaplama',
    'menu_label' => 'Zam / İndirim',
    'short_desc' => 'Fiyat veya maaşa bir ya da birden çok ardışık zam veya indirim uygulayın, iki fiyat arasındaki zam oranını ve zamlı fiyattan eski fiyatı bulun.',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Zamlı tutar, eski tutara zam oranı kadar eklenerek bulunur; art arda yapılan zamlar toplanmaz, her biri bir öncekinin sonucuna uygulanır. Zamlı ya da indirimli fiyattan eski fiyata geri dönmek de mümkündür.',
    'content' => <<<'HTML'
<h2>Zam nasıl hesaplanır?</h2>
<p>Zamlı tutar, eski tutarın zam oranı kadar artırılmasıyla bulunur: <code>Zamlı tutar = Eski tutar × (1 + Oran / 100)</code>. 45.000 TL'lik bir maaşa %10 zam yapıldığında yeni maaş 45.000 × 1,10 = 49.500 TL olur. İndirimde aynı hesap ters yönde yapılır: <code>İndirimli tutar = Tutar × (1 − Oran / 100)</code>.</p>
<p>Bu araç zam ve indirim senaryolarına odaklanır: ardışık zamlar, zam oranının bulunması ve zamlı fiyattan geriye gidilmesi. Bir sayının yüzdesini almak veya iki sayının birbirine oranını bulmak gibi genel yüzde işlemleri için <a href="/araclar/yuzde-hesaplama">yüzde hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Ardışık zamlar neden toplanmaz?</h2>
<p>Yılda iki kez zam alan bir çalışanın veya iki ayrı fiyat artışı yapılan bir ürünün toplam artışı, oranların toplamından büyüktür. Çünkü ikinci zam, ilk zamla büyümüş tutarın üzerine uygulanır. Toplam oran şu formülle bulunur:</p>
<p><code>Toplam oran = [(1 + z₁/100) × (1 + z₂/100) × … − 1] × 100</code></p>
<p>Ardışık indirimlerde ise toplam indirim oranı, oranların toplamından küçüktür. %20 ve ardından %10 indirim %30 değil, %28 indirim eder. Ticari faturada liste fiyatına uygulanan zincir iskontolar ve KDV etkisi için <a href="/araclar/iskonto-hesaplama">iskonto hesaplama</a> aracı daha uygundur.</p>

<h2>Zam oranı ve eski fiyat nasıl bulunur?</h2>
<p>İki fiyat arasındaki zam oranı, farkın eski fiyata bölünmesiyle bulunur: <code>Zam oranı = (Yeni − Eski) / Eski × 100</code>. Oran her zaman eski fiyata göre hesaplanır; yeni fiyata bölmek hatalı sonuç verir.</p>
<p>Zamlı fiyattan eski fiyatı bulmak için zamlı fiyat <code>(1 + Oran / 100)</code> değerine bölünür. Sık yapılan hata, zamlı fiyattan zam oranı kadar indirim yapmaktır: 1.380 TL'den %15 düşmek 1.173 TL verir, oysa doğru eski fiyat 1.200 TL'dir.</p>

<h2>Örnek hesaplamalar</h2>
<table>
<thead><tr><th>Senaryo</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>45.000 TL maaşa önce %10, sonra %5 zam</td><td>45.000 × 1,10 × 1,05</td><td>51.975,00 TL (toplam %15,5)</td></tr>
<tr><td>38.000 TL maaşa iki kez %12,5 zam</td><td>38.000 × 1,125 × 1,125</td><td>48.093,75 TL (toplam %26,5625)</td></tr>
<tr><td>2.000 TL ürüne önce %20, sonra %10 indirim</td><td>2.000 × 0,80 × 0,90</td><td>1.440,00 TL (toplam %28 indirim)</td></tr>
<tr><td>Fiyat 1.250 TL'den 1.400 TL'ye çıktı</td><td>(1.400 − 1.250) / 1.250 × 100</td><td>%12 zam</td></tr>
<tr><td>%15 zamlı fiyat 1.380 TL</td><td>1.380 / 1,15</td><td>Eski fiyat 1.200,00 TL</td></tr>
<tr><td>%28 indirimli fiyat 1.440 TL</td><td>1.440 / 0,72</td><td>Eski fiyat 2.000,00 TL</td></tr>
</tbody>
</table>
<p>Simetri yanılgısına dikkat edin: 100 TL'ye %50 zam yapılırsa fiyat 150 TL olur, ardından %50 indirim yapılırsa 75 TL'ye düşer. Fiyatı eski düzeyine döndürmek için gereken indirim %50 değil, yaklaşık %33,33'tür.</p>

<h2>Maaş zammında dikkat edilmesi gerekenler</h2>
<ul>
<li>Zam oranı genellikle brüt ücrete uygulanır. Net ücretteki artış, gelir vergisi dilimi ve kümülatif matrah nedeniyle yıl içinde farklı çıkabilir. Brüt zammın nete etkisini görmek için <a href="/araclar/maas-hesaplama">maaş hesaplama</a> aracını kullanın.</li>
<li>Toplu iş sözleşmelerinde ve kamu personeli zamlarında dönemsel zam oranına enflasyon farkı eklenebilir; iki oran da ardışık olarak uygulanır. Memur maaş artışları için <a href="/araclar/memur-maas-zammi-hesaplama">memur maaş zammı hesaplama</a> aracı ayrıca bulunur.</li>
<li>Kira artışında yasal sınır (TÜFE on iki aylık ortalaması) vardır; konut ve işyeri kiraları için <a href="/araclar/kira-artis-orani-hesaplama">kira artış oranı hesaplama</a> aracını kullanın.</li>
<li>Araç ara adımlarda yuvarlama yapmaz; sonuçlar yalnızca gösterimde kuruşa yuvarlanır. Her adımda kuruşa yuvarlayan bordro veya fatura hesaplarıyla birkaç kuruşluk fark oluşabilir.</li>
</ul>

<p>Maaş zammının brüt değil net maaşa etkisini (prim ve vergi kesintileri sonrası net fark, net zam oranı, işveren maliyeti) görmek için <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracının "Maaş zammı" bölümünü kullanabilirsiniz.</p>
<h2>Dayanak</h2>
<p>Zam ve indirim hesabı yüzde aritmetiğinin genel kurallarına dayanır; yasal bir oran veya parametre kullanılmaz. Ücret artışlarında iş sözleşmesi veya toplu iş sözleşmesindeki zam maddesi, kira artışlarında 6098 sayılı Türk Borçlar Kanunu md. 344 esas alınır.</p>
HTML,
    'faq' => [
        ['q' => 'Maaşa yüzde zam nasıl hesaplanır?', 'a' => 'Maaş, 1 + zam oranı/100 ile çarpılır. 45.000 TL maaşa %10 zam: 45.000 × 1,10 = 49.500 TL. Ardından %5 zam daha yapılırsa 49.500 × 1,05 = 51.975 TL olur; toplam artış %15 değil %15,5\'tir.'],
        ['q' => 'İki fiyat arasındaki zam oranı nasıl bulunur?', 'a' => 'Fark eski fiyata bölünüp 100 ile çarpılır. 1.250 TL\'den 1.400 TL\'ye çıkan fiyatta zam oranı (1.400 − 1.250) / 1.250 × 100 = %12\'dir.'],
        ['q' => 'Zamlı fiyattan eski fiyat nasıl hesaplanır?', 'a' => 'Zamlı fiyat 1 + oran/100 değerine bölünür. %15 zamlı 1.380 TL\'lik ürünün eski fiyatı 1.380 / 1,15 = 1.200 TL\'dir. Zamlı fiyattan %15 düşmek (1.173 TL) yanlış sonuç verir.'],
        ['q' => '%20 ve %10 indirim toplam yüzde kaç eder?', 'a' => 'Ardışık uygulandığında %28 eder: 2.000 TL × 0,80 × 0,90 = 1.440 TL. İkinci indirim, ilk indirimle düşmüş fiyata uygulandığı için toplam %30\'dan azdır.'],
        ['q' => '%50 zamdan sonra %50 indirim eski fiyatı verir mi?', 'a' => 'Hayır. 100 TL %50 zamla 150 TL olur, %50 indirimle 75 TL\'ye düşer. 150 TL\'yi 100 TL\'ye indirmek için gereken indirim yaklaşık %33,33\'tür.'],
    ],
];
