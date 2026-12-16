<?php
declare(strict_types=1);

return [
    'slug' => 'toplu-kdv-hesaplama',
    'name' => 'Toplu KDV Hesaplama (Fiyat Listesi)',
    'menu_label' => 'Toplu KDV',
    'short_desc' => 'Fiyat listesini Excel\'den yapıştırdığınızda her satırın KDV hariç, KDV ve KDV dahil tutarı tek seferde çıkar.',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Her satırda KDV hariç tutara oran kadar KDV eklenir, KDV dahil tutardan ise matrah 1 + oran / 100\'e bölünerek ayrılır. Excel\'den yapıştırılan ürün listesi satır satır bu kuralla hesaplanır, kuruş yuvarlaması satırda yapılır ve oranlara göre ayrı ara toplam çıkar.',
    'content' => <<<'HTML'
<h2>Toplu KDV hesaplama ne işe yarar?</h2>
<p>Fiyat listesi hazırlarken, tedarikçiden gelen KDV dahil listeyi muhasebe kaydına uygun hâle getirirken ya da bir teklifin KDV'li toplamını kontrol ederken onlarca satırı tek tek hesaplamak hem zaman alır hem de hataya açıktır. Bu araç, Excel'den ya da bir metin dosyasından yapıştırdığınız listenin her satırı için KDV hariç tutarı, KDV'yi ve KDV dahil tutarı hesaplar; altta oranlara göre ara toplamları verir. Satırlar tarayıcınızda hesaplanır, hiçbir yere kaydedilmez.</p>

<h2>Liste nasıl yapıştırılır?</h2>
<ol>
<li>Excel'de ürün adı ve tutar sütunlarını birlikte seçip kopyalayın. Ürünlerin oranı farklıysa yanındaki oran sütununu da seçin.</li>
<li>Kopyaladığınız alanı kutuya yapıştırın. Excel hücreleri sekme ile ayırdığı için sütunlar kendiliğinden tanınır; elle yazıyorsanız noktalı virgül kullanabilirsiniz (<code>Kalem 1;1.250,00;%10</code>).</li>
<li>Listedeki tutarların KDV hariç mi, KDV dahil mi olduğunu seçin ve oran sütunu olmayan satırlar için varsayılan oranı belirleyin.</li>
</ol>
<p>Tutarlar Türkçe biçimde (<code>1.250,50</code>) ya da ondalık noktayla (<code>1250.50</code>) yazılabilir; "TL" ve "₺" ekleri yok sayılır. Oran sütunu "%20", "20%" ya da yalnızca "20" olabilir. Rakam içermeyen ilk satır başlık kabul edilip atlanır. Okunamayan satırlar tabloda nedeniyle birlikte gösterilir ve toplamlara katılmaz. Tek seferde en fazla 1.000 satır işlenir.</p>

<h2>Formül</h2>
<ul>
<li><strong>KDV hariç tutardan:</strong> <code>KDV = Tutar × Oran</code>, <code>KDV dahil = Tutar + KDV</code></li>
<li><strong>KDV dahil tutardan:</strong> <code>KDV hariç = Tutar ÷ (1 + Oran)</code>, <code>KDV = Tutar − KDV hariç</code></li>
</ul>
<p>Her satır ayrı ayrı kuruşa yuvarlanır; toplamlar yuvarlanmış satırların toplamıdır. KDV dahil listede önce KDV hariç tutar yuvarlanır, KDV ise farkla bulunur. Böylece satırın KDV dahil tutarı listede yazdığı gibi kalır ve toplam hiçbir zaman kuruş kaymaz.</p>

<h2>Örnek hesaplama</h2>
<p>KDV hariç fiyatlarla hazırlanmış üç satırlık bir liste; ilk satırda oran yok (varsayılan %20 kullanılır):</p>
<table>
<thead><tr><th>Satır</th><th>Oran</th><th>KDV hariç</th><th>KDV</th><th>KDV dahil</th></tr></thead>
<tbody>
<tr><td>Ofis koltuğu</td><td>%20</td><td>4.250,00</td><td>850,00</td><td>5.100,00</td></tr>
<tr><td>Ekmek</td><td>%1</td><td>12,50</td><td>0,13</td><td>12,63</td></tr>
<tr><td>Lokanta hizmeti</td><td>%10</td><td>1.840,00</td><td>184,00</td><td>2.024,00</td></tr>
<tr><td><strong>Toplam</strong></td><td></td><td>6.102,50</td><td>1.034,13</td><td>7.136,63</td></tr>
</tbody>
</table>
<p>Ekmek satırında 12,50 × %1 = 0,125 TL çıkar ve kuruşa yuvarlanarak 0,13 TL olur. Oranlara göre özet tablosunda %1, %10 ve %20 gruplarının KDV hariç tutarları (12,50 TL, 1.840,00 TL ve 4.250,00 TL) ayrı ayrı görünür.</p>
<p>Ters yönde: KDV dahil 1.199,90 TL'lik bir ürünün %20 oranla KDV hariç tutarı 1.199,90 ÷ 1,20 = 999,9167 → <strong>999,92 TL</strong>, KDV'si 1.199,90 − 999,92 = <strong>199,98 TL</strong>'dir.</p>

<h2>Sonucu kullanma</h2>
<p>"Tabloyu kopyala" düğmesi satır satır sonucu panoya alır; Excel'e yapıştırdığınızda sütunlar korunur. "CSV indir" dosyası Türkçe Excel ile doğrudan açılır (noktalı virgül ayraçlı, UTF-8). Oranlara göre özet, aynı listedeki farklı oranlı satışların matrahını görmek için kullanılabilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>2026'da yürürlükteki KDV oranları genel oran %20 ile indirimli %10 ve %1'dir. Bir mal veya hizmetin hangi orana tabi olduğu KDV Kanunu ve oranları belirleyen Cumhurbaşkanı kararı eki listelerden belirlenir; araç oranı sizin seçiminize ya da satırdaki orana göre uygular.</li>
<li>%8 ve %18 oranları 10.07.2023 öncesine aittir. Eski bir listeyi kontrol ediyorsanız oran sütununa bu değerleri yazabilirsiniz.</li>
<li>Faturada KDV, fatura toplamı üzerinden değil satır satır hesaplanmış olabilir ya da tersi; fatura programınızın yöntemine göre birkaç kuruşluk farklar oluşabilir.</li>
<li>Tevkifatlı işlemlerde satıcının tahsil edeceği KDV'yi bulmak için <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplamasını</a>, tek bir tutar için <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracını kullanın.</li>
<li>Toplam satış ve toplam KDV'den oranlara göre matrah ayırmak (ör. Z raporu) için <a href="/araclar/iki-bilinmeyenli-kdv-matrah-hesaplama">iki bilinmeyenli KDV matrah hesaplaması</a> daha uygundur.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 20 (matrah), md. 24 (matraha dahil olan unsurlar) ve md. 28 (oranlar); oranlar 2007/13033 sayılı BKK eki listeler ve 7346 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2023/07/20230710.htm">RG 10.07.2023</a>) ile belirlenmiştir.</p>
HTML,
    'faq' => [
        ['q' => 'Excel\'den kopyaladığım liste neden tanınmıyor?', 'a' => 'Her satırda en az bir tutar olmalı ve tutar son sütunda (oran sütunu varsa sondan bir önceki sütunda) bulunmalıdır. Ürün adı, tutar ve oran sütunlarını bu sırayla seçip kopyalayın. Okunamayan satırlar tabloda nedeniyle birlikte gösterilir.'],
        ['q' => 'KDV dahil fiyattan KDV hariç fiyat nasıl bulunur?', 'a' => 'KDV dahil tutar 1 + oran ile bölünür. %20 oranda 1.199,90 TL ÷ 1,20 = 999,92 TL KDV hariç tutardır; KDV 199,98 TL\'dir. Listede "KDV dahil" seçeneğini işaretlemeniz yeterlidir.'],
        ['q' => 'Farklı KDV oranlı ürünler aynı listede olabilir mi?', 'a' => 'Evet. Tutarın yanına oran sütunu ekleyin (ör. %1, %10, %20). Oranı olmayan satırlarda varsayılan oran kullanılır; sonuçta her oranın toplamı ayrı gösterilir.'],
        ['q' => 'Toplam KDV neden toplam tutar × oran ile birkaç kuruş farklı?', 'a' => 'KDV her satırda ayrı kuruşa yuvarlanır ve toplam bu yuvarlanmış değerlerin toplamıdır. Faturalarda da çoğunlukla satır bazında yuvarlama yapıldığından bu yöntem fatura toplamıyla uyumludur.'],
        ['q' => 'Yapıştırdığım liste bir yere kaydediliyor mu?', 'a' => 'Hayır. JavaScript açıkken hesap tarayıcınızda yapılır; kapalıyken liste yalnızca hesaplama için sunucuya gönderilir, kaydedilmez ve adres satırına yazılmaz.'],
    ],
];
