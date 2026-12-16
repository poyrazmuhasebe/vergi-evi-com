<?php
declare(strict_types=1);

return [
    'slug' => 'gelir-vergisi-dilimleri',
    'name' => 'Vergi Dilimi Hesaplama: Hangi Dilimdeyim?',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Hangi dilimde olduğunuzu yıllık matrahınızın (ücrette yıl başından beri biriken matrahın) düştüğü tutar aralığı belirler; tabloda 2026 dilimleri, oranları ve dilim başı birikimli vergi tutarları yer alır.',
    'content' => <<<'HTML'
<h2>Gelir vergisi dilimleri nasıl okunur?</h2>
<p>Gelir vergisi tarifesi, yıllık matrahı belirli tutar aralıklarına (dilimlere) ayırır ve her aralığa farklı bir oran uygular. Tablodaki "dilim başı birikimli vergi" sütunu, matrahın o dilimin başlangıç tutarına kadar olan kısmı için ödenecek toplam vergiyi gösterir. Böylece vergi, her dilimi ayrı ayrı toplamadan tek adımda bulunabilir:</p>
<ol>
<li>Matrahın hangi dilim aralığına düştüğünü bulun.</li>
<li>O dilimin birikimli vergi tutarını alın.</li>
<li>Matrahın dilim başlangıcını aşan kısmını dilim oranıyla çarpın.</li>
<li>İki tutarı toplayın.</li>
</ol>

<h2>Dilim başı birikimli vergiyle tek adımda hesap</h2>
<p><code>Gelir vergisi = Dilim başı birikimli vergi + (Matrah − Dilim alt sınırı) × Dilim oranı</code></p>
<p>Birikimli vergi tutarları tarifeden türetilir. Örneğin ücret tarifesinde 3. dilimin başındaki 70.500 TL, ilk iki dilimin vergisinin toplamıdır: 190.000 × %15 = 28.500 TL ve 210.000 × %20 = 42.000 TL.</p>

<h2>Hangi vergi dilimindeyim? 450.000 TL matrah örneği</h2>
<p>Yıllık ücret matrahı 450.000 TL olan bir çalışan için:</p>
<table>
<thead><tr><th>Adım</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Düştüğü dilim</td><td>3. dilim (400.000 – 1.500.000 TL, %27)</td></tr>
<tr><td>Dilim başı birikimli vergi</td><td>70.500,00 TL</td></tr>
<tr><td>Aşan kısım: 50.000 TL × %27</td><td>13.500,00 TL</td></tr>
<tr><td><strong>Toplam gelir vergisi</strong></td><td><strong>84.000,00 TL</strong></td></tr>
<tr><td>Efektif oran</td><td>%18,67</td></tr>
</tbody>
</table>
<p>Bu çalışanın matrahı 1.050.000 TL daha artmadıkça %35 dilimine geçmez. Aynı matrah ücret dışı gelir olsaydı da sonuç değişmezdi; iki tarife arasındaki fark 1.000.000 TL'yi aşan matrahlarda ortaya çıkar.</p>

<h2>Ücret ve ücret dışı tarife farkı</h2>
<p>2026'da iki tarifenin ilk iki dilimi ve en üst dilimi aynıdır. Ücret tarifesinde %27 oranı 1.500.000 TL'ye kadar uygulanırken ücret dışı gelirlerde 1.000.000 TL'de biter ve aradaki tutar %35 ile vergilenir. Bu nedenle dilim başı birikimli vergi de 4. dilimden itibaren farklılaşır: ücrette 367.500 TL, ücret dışında 232.500 TL. 5.300.000 TL'nin üzerinde ise ücret tarifesinde birikimli vergi 1.697.500 TL, ücret dışında 1.737.500 TL'dir.</p>
<p>Farkı bir örnekle görmek için 1.200.000 TL matrahı ele alalım. Ücret tarifesinde matrah 3. dilimde kalır: 70.500 + 800.000 × %27 = 286.500 TL. Ücret dışı tarifede ise 4. dilime geçer: 232.500 + 200.000 × %35 = 302.500 TL. Aynı matrah için aradaki fark 16.000 TL'dir.</p>
<p>Ücret tarifesi yalnızca ücret gelirinin tek başına vergilendirildiği durumlar için geçerlidir. Ücret, kira veya serbest meslek kazancı gibi başka gelirlerle birlikte yıllık beyannameye girerse GVK md. 103'teki düzenleme gereği toplam matraha ücret dışı tarife uygulanır. Bu durumda tablonun ücret dışı sütununu esas alın ve kaynakta kesilen vergiyi hesaplanan vergiden mahsup edin.</p>

<h2>En üst dilim: 5.300.000 TL'yi aşan matrah</h2>
<p>5.300.000 TL'yi aşan matrahlarda tablonun son satırı kullanılır. Yıllık matrahı 6.000.000 TL olan iki mükellefte aşan kısım 700.000 TL'dir ve her iki tarifede %40 ile 280.000 TL vergi doğurur:</p>
<table>
<thead><tr><th>Kalem</th><th>Ücret tarifesi</th><th>Ücret dışı tarife</th></tr></thead>
<tbody>
<tr><td>5. dilim başı birikimli vergi</td><td>1.697.500,00 TL</td><td>1.737.500,00 TL</td></tr>
<tr><td>Aşan kısım: 700.000 TL × %40</td><td>280.000,00 TL</td><td>280.000,00 TL</td></tr>
<tr><td><strong>Toplam gelir vergisi</strong></td><td><strong>1.977.500,00 TL</strong></td><td><strong>2.017.500,00 TL</strong></td></tr>
<tr><td>Efektif oran</td><td>%32,96</td><td>%33,63</td></tr>
</tbody>
</table>
<p>Matrah ne kadar yükselirse yükselsin efektif oran %40'a ulaşmaz; çünkü alt dilimlerdeki tutarlar her zaman düşük oranlarla vergilenmeye devam eder. İki tarife arasındaki 40.000 TL fark da sabit kalır: bu fark, ücret dışı tarifede 1.000.000 – 1.500.000 TL arasındaki 500.000 TL'nin %27 yerine %35 ile vergilenmesinden doğar (500.000 × %8).</p>

<h2>Tarife her yıl nasıl güncellenir?</h2>
<p>GVK md. 104'e göre dilim tutarları her yıl, önceki yıl için Vergi Usul Kanunu uyarınca ilan edilen yeniden değerleme oranında artırılır; oranlar ise kanunla değiştirilmedikçe aynı kalır. Güncel tutarlar her yıl sonunda yayımlanan Gelir Vergisi Genel Tebliği ile ilan edilir. Bir yılın gelirleri için her zaman o yılın tarifesi kullanılır: 2026 yılında elde edilen gelirler 2027 Mart ayında beyan edilse de 2026 tarifesiyle vergilenir. Yeniden değerleme oranının seyri için <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a>, sonraki yılın tarifesi için <a href="/oranlar/gelir-vergisi-dilimleri">gelir vergisi dilimleri oran sayfasına</a> gidin.</p>
<p>Dilim dilim döküm, efektif ve marjinal oran <a href="/araclar/gelir-vergisi-hesaplama">Gelir Vergisi Hesaplama</a> aracında; aylık bordrodaki kümülatif matrah ve asgari ücret istisnasıyla birlikte hesap <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracında.</p>

<h2>Kümülatif matrahla üst dilime geçiş</h2>
<ul>
<li>Dilimler yıllık matraha uygulanır. Aylık bordroda yıl başından itibaren kümülatif matrah izlenir; çalışan yıl içinde üst dilime geçtikçe kesinti artar.</li>
<li>Bir üst dilime geçmek tüm gelirin yüksek oranla vergilenmesi demek değildir; yalnızca sınırı aşan kısım yüksek oranla vergilenir.</li>
<li>Asgari ücrete isabet eden gelir vergisi ücretlerde istisnadır; bu tablo istisna uygulanmadan önceki tarifeyi gösterir.</li>
<li>Tarife her yıl yeniden değerleme oranına göre güncellenir. Geçmiş yılların beyanında o yılın tarifesi kullanılır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 103 ve md. 104; 2026 tutarları 31.12.2025 tarihli Resmî Gazete'de yayımlanan 332 Seri No.lu Gelir Vergisi Genel Tebliği ile belirlenmiştir. Sayfadaki tablolar, hesaplama araçlarının kullandığı güncel tarifeden otomatik üretilir.</p>
HTML,
    'faq' => [
        ['q' => '2026 gelir vergisi dilimleri kaç tanedir?', 'a' => 'Beş dilim vardır: %15, %20, %27, %35 ve %40. Ücret ve ücret dışı tarifelerde yalnızca %27 diliminin üst sınırı farklıdır (1.500.000 TL ve 1.000.000 TL).'],
        ['q' => 'Dilim başı birikimli vergi ne demektir?', 'a' => 'Matrahın dilimin başlangıç tutarına kadar olan kısmı için ödenen toplam vergidir. Örneğin 400.000 TL\'ye kadar olan kısım için 70.500 TL vergi hesaplanır; 3. dilimdeki her matrah için bu tutar sabittir.'],
        ['q' => '450.000 TL matrah için gelir vergisi ne kadar?', 'a' => '70.500 TL + (450.000 − 400.000) × %27 = 84.000 TL. Efektif oran %18,67\'dir.'],
        ['q' => '6.000.000 TL matrahta efektif vergi oranı nedir?', 'a' => 'Ücret tarifesinde vergi 1.697.500 + 700.000 × %40 = 1.977.500 TL, efektif oran %32,96\'dır. Ücret dışı tarifede vergi 2.017.500 TL, efektif oran %33,63\'tür. Efektif oran hiçbir matrahta %40\'a ulaşmaz.'],
        ['q' => '2026 gelirleri hangi yılın tarifesiyle vergilenir?', 'a' => 'Gelirin elde edildiği yılın tarifesiyle. 2026 yılı gelirleri 2027 Mart ayında beyan edilse de 2026 tarifesi uygulanır.'],
        ['q' => 'Asgari ücretli hangi dilimdedir?', 'a' => 'Asgari ücrete isabet eden gelir vergisi istisna edildiği için asgari ücretli fiilen vergi ödemez. Asgari ücreti aşan ücretlerde vergi, aşan kısma isabet eden tutar kadar hesaplanır.'],
        ['q' => '2026 ücret gelirleri vergi tarifesi nedir?', 'a' => '190.000 TL\'ye kadar %15; 400.000 TL\'nin 190.000 TL\'si için 28.500 TL, fazlası %20; 1.500.000 TL\'nin 400.000 TL\'si için 70.500 TL, fazlası %27; 5.300.000 TL\'nin 1.500.000 TL\'si için 367.500 TL, fazlası %35; 5.300.000 TL\'den fazlasının 5.300.000 TL\'si için 1.697.500 TL, fazlası %40. Ücret dışı gelirlerde 3. dilim sınırı 1.000.000 TL\'dir. Kaynak: 332 Seri No. Gelir Vergisi Genel Tebliği (RG 31.12.2025, sayı 33124, 5. mükerrer); 2026 gelirlerine uygulanır.'],
        ['q' => '2027 gelir vergisi dilimleri ne zaman belli olur?', 'a' => 'Dilim tutarları her yıl, o yıl için ilan edilen yeniden değerleme oranı esas alınarak güncellenir ve gelir vergisi genel tebliğiyle Resmî Gazete\'de yayımlanır; 2026 tarifesi 31.12.2025\'te yayımlanmıştı. Tebliğ yayımlandığında araç ve 2027 gelir vergisi dilimleri sayfası güncellenir.'],
    ],
];
