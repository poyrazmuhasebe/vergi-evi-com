<?php
declare(strict_types=1);

return [
    'slug' => 'stok-maliyeti-hesaplama',
    'name' => 'Stok Maliyeti Hesaplama (Ortalama Maliyet / FIFO)',
    'menu_label' => 'Stok Maliyeti (FIFO)',
    'short_desc' => 'Stok hareketlerinden FIFO, hareketli ortalama ve dönem sonu ortalama yöntemleriyle satılan malın maliyetini ve dönem sonu stok değerini çıkarır.',
    'keywords' => 'stok maliyeti, fifo, ilk giren ilk çıkar, ortalama maliyet, ağırlıklı ortalama, satılan malın maliyeti, smm, envanter değerleme, stok değerleme',
    'category' => 'donem-sonu-ve-degerleme',
    'icon' => 'layers',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Aynı mal farklı fiyatlarla alındıysa satılan birimlere hangi alış fiyatının yükleneceğini seçilen yöntem belirler: toplam giriş değişmez, yalnız satılan malın maliyeti ile kalan stok arasındaki bölüşüm değişir. FIFO ve iki ağırlıklı ortalama yöntemi yan yana durur.',
    'content' => <<<'HTML'
<h2>Stok maliyeti neden önemlidir?</h2>
<p>Ticari işletmede dönem kârı, satış hasılatından <strong>satılan malın maliyetinin (SMM)</strong> düşülmesiyle bulunur. Aynı mal dönem içinde farklı fiyatlarla alınmışsa, satılan birimlere hangi alış fiyatının yükleneceği bir yöntem seçimi gerektirir. Seçilen yöntem hem SMM'yi hem de bilançodaki dönem sonu stok değerini belirler. Toplam giriş tutarı değişmez; yöntem yalnızca bu tutarın SMM ile kalan stok arasında nasıl bölüneceğini belirler: <code>SMM + dönem sonu stok = dönem başı stok + dönem içi alışlar</code>.</p>

<h2>Yöntemler</h2>
<ul>
<li><strong>Hareketli ağırlıklı ortalama:</strong> Her girişten sonra yeni ortalama birim maliyet hesaplanır (<code>stok tutarı / stok miktarı</code>). Çıkışlar, çıkış anındaki ortalama ile maliyetlenir. Sürekli envanter tutan işletmelerde yaygındır.</li>
<li><strong>Dönem sonu ağırlıklı ortalama:</strong> Dönem başı stok ile dönem içindeki tüm girişlerin toplam tutarı toplam miktara bölünür; dönemin bütün çıkışları bu tek ortalama ile maliyetlenir. Aralıklı envanter yönteminde kullanılır.</li>
<li><strong>FIFO (ilk giren ilk çıkar):</strong> Çıkan malın en eski girişten geldiği varsayılır. Dönem sonu stok en son alışların fiyatlarıyla kalır.</li>
</ul>

<h2>Örnek hesaplama</h2>
<p>Bir ticari mala ait ocak ayı hareketleri şöyle olsun:</p>
<table>
<thead><tr><th>Tarih</th><th>Hareket</th><th>Miktar</th><th>Birim maliyet</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>02.01</td><td>Dönem başı stok (giriş)</td><td>100</td><td>10,00</td><td>1.000,00</td></tr>
<tr><td>10.01</td><td>Alış</td><td>200</td><td>12,00</td><td>2.400,00</td></tr>
<tr><td>15.01</td><td>Satış (çıkış)</td><td>150</td><td>—</td><td>—</td></tr>
<tr><td>20.01</td><td>Alış</td><td>150</td><td>13,00</td><td>1.950,00</td></tr>
<tr><td>25.01</td><td>Satış (çıkış)</td><td>200</td><td>—</td><td>—</td></tr>
</tbody>
</table>
<p>Toplam giriş 450 birim ve 5.350,00 TL, toplam çıkış 350 birim, kalan 100 birimdir.</p>
<ul>
<li><strong>Hareketli ortalama:</strong> 10.01'den sonra ortalama 3.400 / 300 = 11,3333 TL; ilk satışın maliyeti 150 × 11,3333 = 1.700,00 TL. Kalan 150 birim 1.700,00 TL; 20.01 alışıyla 300 birim 3.650,00 TL, ortalama 12,1667 TL. İkinci satış 200 × 12,1667 = 2.433,33 TL. SMM <strong>4.133,33 TL</strong>, kalan stok <strong>1.216,67 TL</strong>.</li>
<li><strong>Dönem sonu ortalama:</strong> 5.350 / 450 = 11,8889 TL. SMM = 350 × 11,8889 = <strong>4.161,11 TL</strong>, kalan stok = 5.350,00 − 4.161,11 = <strong>1.188,89 TL</strong>.</li>
<li><strong>FIFO:</strong> İlk satış 100 × 10 + 50 × 12 = 1.600,00 TL; ikinci satış 150 × 12 + 50 × 13 = 2.450,00 TL. SMM <strong>4.050,00 TL</strong>, kalan stok 100 × 13 = <strong>1.300,00 TL</strong>.</li>
</ul>
<p>Fiyatların yükseldiği dönemde FIFO en düşük SMM'yi (dolayısıyla en yüksek kârı ve en yüksek stok değerini) verir; ortalama yöntemler arada kalır. Üç yöntemde de SMM + kalan stok 5.350,00 TL'dir.</p>

<h2>Kuruş yuvarlama kuralı</h2>
<p>Giriş tutarı <code>miktar × birim maliyet</code> kuruşa yuvarlanarak bulunur. Her çıkışın maliyeti de kuruşa yuvarlanır (yarım kuruş yukarı). Ortalama birim maliyet yuvarlanmadan kullanılır; tabloda dört haneyle gösterilir. Kalan stok değeri, girişlerden çıkış maliyetleri düşülerek bulunur. Stoğun tamamen çıktığı hareket ya da biten bir FIFO katmanı, kalan kuruş artığını üzerine alır; dönem sonu ortalamada artık son çıkışa yazılır. Bu sayede her yöntemde SMM ile kalan stok toplamı, toplam giriş tutarına kuruşu kuruşuna eşittir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Hareketleri tarih sırasıyla girin. Bir çıkış, o ana kadar girilen stoktan fazlaysa araç hata verir: stok eksiye düşemez. Genellikle eksik bir alış kaydına ya da sıralama hatasına işaret eder.</li>
<li>Alıştan iade ve satıştan iade bu araçta ayrı hareket türü değildir. Alış iadesini ilgili alışın miktarından düşerek, satış iadesini çıkış miktarından düşerek girebilirsiniz.</li>
<li>Birim maliyete, malın alış bedeline ek olarak taşıma, sigorta, gümrük gibi edinme giderleri dahil edilir; indirilecek KDV maliyete eklenmez.</li>
<li>Seçilen yöntem dönemler arasında tutarlı uygulanmalıdır (tutarlılık ilkesi). Yöntem değişikliği öncesinde vergi idaresinden görüş alınması uygulamada yaygındır.</li>
<li>Sonuç, değerleme günündeki satış fiyatlarının maliyetin en az %10 altına düştüğü durumdaki emsal bedel değerlemesini içermez.</li>
</ul>

<p>Satılan malın maliyetini bulduktan sonra satış fiyatı için <a href="/araclar/kar-marji-hesaplama">kâr marjı hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">Vergi Usul Kanunu</a> md. 274'e göre <strong>emtia maliyet bedeliyle değerlenir</strong>; satış bedelleri maliyete göre %10 ve daha fazla düşmüşse mükellef emsal bedeli uygulayabilir. Maliyet bedelinin unsurları md. 262'de, imal edilen emtianınki md. 275'te sayılır; md. 275'e göre mükellefler bu unsurları içermek şartıyla maliyeti diledikleri usulde tayin edebilir. Kanun belirli bir hesaplama yöntemi saymaz; uygulamada ortalama maliyet ve FIFO yöntemleri kabul görmektedir.</p>
<p><strong>LIFO (son giren ilk çıkar) Türkiye'de vergi değerlemesinde kullanılamaz.</strong> Güncel VUK md. 274'te LIFO yer almaz; madde emtianın maliyet bedeliyle değerlenmesini öngörür. TFRS'ye tabi işletmeler için TMS 2 Stoklar standardı da LIFO'ya izin vermez: birbirinin yerine kullanılamayan ya da belirli projeler için ayrılmış stoklarda <strong>özel tanımlama</strong> yöntemini, diğer stoklarda FIFO veya ağırlıklı ortalama maliyet yöntemini öngörür. Son kontrol: 01.12.2026, mevzuat.gov.tr 213 sayılı Kanun metni.</p>
HTML,
    'faq' => [
        ['q' => 'Hangi stok maliyeti yöntemini seçmeliyim?', 'a' => 'Vergi mevzuatı ortalama maliyet ve FIFO yöntemlerine izin verir. Sürekli envanter tutuluyorsa hareketli ağırlıklı ortalama, dönem sonunda sayımla çalışılıyorsa dönem sonu ağırlıklı ortalama pratik olur. Önemli olan, seçilen yöntemin her dönem tutarlı uygulanmasıdır.'],
        ['q' => 'LIFO yöntemi neden kullanılamıyor?', 'a' => 'Güncel VUK md. 274\'te LIFO yer almaz; emtia maliyet bedeliyle değerlenir. TFRS uygulayan işletmeler için TMS 2 de LIFO\'ya izin vermez (yalnız FIFO, ağırlıklı ortalama ve birbirinin yerine kullanılamayan stoklar için özel tanımlama). Bu yüzden araç LIFO hesabı yapmaz.'],
        ['q' => 'Çıkış satırına neden birim maliyet girilmiyor?', 'a' => 'Çıkışın maliyeti seçilen yönteme göre girişlerden hesaplanır: ortalama yöntemlerde ortalama birim maliyetle, FIFO\'da en eski katmanlardan. Satış fiyatı maliyet hesabına girmez.'],
        ['q' => '"Stok eksiye düşemez" hatası ne anlama gelir?', 'a' => 'Bir çıkışın miktarı, o satıra kadar girilen girişlerden kalan stoktan fazladır. Eksik bir alış, dönem başı stokun girilmemesi ya da hareketlerin tarih sırasına göre girilmemesi bu hatanın en sık nedenleridir.'],
        ['q' => 'Yöntemler arasındaki fark kârı nasıl etkiler?', 'a' => 'Toplam giriş tutarı aynıdır; fark yalnızca SMM ile dönem sonu stok arasındaki dağılımdadır. Fiyatlar yükselirken FIFO daha düşük SMM ve daha yüksek kâr, düşerken tersini verir. Ortalama yöntemler dalgalanmayı yumuşatır.'],
    ],
];
