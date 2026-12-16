<?php
declare(strict_types=1);

return [
    'slug' => 'kdv-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'KDV hariç tutarda KDV, tutar × oran / 100\'dür; KDV dahil tutarda ise önce matrah ayrılır: tutar 1 + oran / 100\'e bölünür (%20\'de 1,20), aradaki fark KDV\'dir. Oranlar %1, %10 ve %20\'dir (KDV Kanunu md. 28).',
    'content' => <<<'HTML'
<h2>KDV nasıl hesaplanır?</h2>
<p>Katma değer vergisi, mal ve hizmet bedeline (matraha) oran uygulanarak bulunur. Elinizdeki tutarın KDV hariç mi dahil mi olduğuna göre iki farklı formül kullanılır. KDV hariç tutarda vergi doğrudan matrahın yüzdesidir. KDV dahil tutarda ise vergi zaten fiyatın içindedir; önce matrah ayrıştırılır, KDV aradaki farktır.</p>
<ol>
<li>Tutarın KDV hariç mi dahil mi olduğunu seçin. Teklif ve sözleşmelerde genellikle "+ KDV" yazan tutar KDV hariçtir; perakende etiket fiyatı ise KDV dahildir.</li>
<li>Mal ya da hizmetin tabi olduğu oranı (%1, %10 veya %20) seçin.</li>
<li>Araç matrahı, KDV tutarını ve genel toplamı kuruşa yuvarlanmış olarak gösterir.</li>
</ol>

<h2>KDV dahil ve KDV hariç tutarda formül</h2>
<table>
<thead><tr><th>Girdiğiniz tutar</th><th>Matrah</th><th>KDV</th></tr></thead>
<tbody>
<tr><td>KDV hariç</td><td>Tutar</td><td>Tutar × Oran / 100</td></tr>
<tr><td>KDV dahil</td><td>Tutar / (1 + Oran / 100)</td><td>Tutar − Matrah</td></tr>
</tbody>
</table>
<p>Genel toplam her iki durumda da <code>Matrah + KDV</code> olarak bulunur. %20 oranda KDV dahil tutar 1,20'ye, %10 oranda 1,10'a, %1 oranda 1,01'e bölünür.</p>

<h2>KDV oranlarına göre örnek tutarlar</h2>
<p>KDV hariç 10.000,00 TL'ye %20 KDV eklenirken KDV = 10.000,00 × 20 / 100 = <strong>2.000,00 TL</strong>; genel toplam 12.000,00 TL.</p>
<p>KDV dahil 12.000,00 TL'nin içindeki %20 KDV ayrılırken Matrah = 12.000,00 / 1,20 = <strong>10.000,00 TL</strong>; KDV = 2.000,00 TL.</p>
<p>Aynı 25.000,00 TL tutarın üç oranda KDV hariç ve KDV dahil kabul edilmesi durumundaki sonuçlar:</p>
<table>
<thead><tr><th>Oran</th><th>KDV hariç 25.000 TL: KDV / toplam</th><th>KDV dahil 25.000 TL: matrah / KDV</th></tr></thead>
<tbody>
<tr><td>%1</td><td>250,00 TL / 25.250,00 TL</td><td>24.752,48 TL / 247,52 TL</td></tr>
<tr><td>%10</td><td>2.500,00 TL / 27.500,00 TL</td><td>22.727,27 TL / 2.272,73 TL</td></tr>
<tr><td>%20</td><td>5.000,00 TL / 30.000,00 TL</td><td>20.833,33 TL / 4.166,67 TL</td></tr>
</tbody>
</table>
<p>İskontolu satışta liste fiyatı 40.000,00 TL olan bir malda faturada %10 iskonto gösterilirse matrah 36.000,00 TL olur. KDV 36.000,00 × 20 / 100 = 7.200,00 TL, genel toplam 43.200,00 TL'dir. KDV, iskonto düşülmeden önceki 40.000 TL üzerinden hesaplanmaz.</p>

<h2>Güncel KDV oranları</h2>
<table>
<thead><tr><th>Oran</th><th>Kapsam</th></tr></thead>
<tbody>
<tr><td>%20</td><td>Genel oran (çoğu mal ve hizmet)</td></tr>
<tr><td>%10</td><td>Bazı gıda ürünleri, tekstil, lokanta hizmetleri gibi (II) sayılı listedekiler</td></tr>
<tr><td>%1</td><td>Temel gıda maddeleri, bazı tarım ürünleri gibi (I) sayılı listedekiler</td></tr>
</tbody>
</table>
<p>Oranlar 3065 sayılı KDV Kanunu'nun 28. maddesine dayanarak Cumhurbaşkanı Kararı ile belirlenir. Faturanızda kullanacağınız oranı ürün veya hizmetin listesine göre kontrol edin. Aynı faturada farklı oranlı kalemler varsa her kalemin KDV'si ayrı hesaplanır ve faturada oranlara göre ayrı gösterilir. Örneğin lokantada verilen yemek hizmeti %10, ekmek ve un gibi temel gıdalar %1, danışmanlık ve yazılım hizmetleri %20 oranına tabidir. KDV dahil satış fiyatı kâr oranıyla birlikte <a href="/araclar/kar-marji-hesaplama">kâr marjı hesaplama</a> sayfasında belirlenir.</p>

<h2>Ödenecek KDV nasıl bulunur?</h2>
<p>Satış faturasında gösterilen KDV satıcı için <strong>hesaplanan KDV</strong>, alış faturasındaki KDV ise alıcı için <strong>indirilecek KDV</strong>dir. Mükellef, dönem içinde hesapladığı KDV'den, belgelendirdiği alışlarındaki KDV'yi indirir (KDV Kanunu md. 29); fark pozitifse ödenecek, negatifse devreden KDV olur. Örneğin ay içinde 2.000,00 TL hesaplanan, 1.250,00 TL indirilecek KDV'si olan bir işletme 750,00 TL KDV öder. Beyan, vergilendirme dönemini izleyen ayın 28. günü akşamına kadar 1 No.lu KDV Beyannamesi ile yapılır.</p>

<h2>İskontolu ya da çok kalemli faturada KDV</h2>
<ul>
<li>İskonto varsa KDV, iskonto düşüldükten sonraki tutar üzerinden hesaplanır.</li>
<li>Tevkifatlı işlemlerde KDV'nin bir kısmını alıcı beyan eder; bunun için <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplamasını</a> kullanın.</li>
<li>Yalnızca genel toplamı ve toplam KDV'si bilinen, iki farklı oranlı satışlarda (ör. Z raporu) her oranın matrahı <a href="/araclar/iki-bilinmeyenli-kdv-matrah-hesaplama">iki bilinmeyenli KDV matrah hesaplamasıyla</a> ayrılır.</li>
<li>Kuruş farklarında faturadaki satır bazlı yuvarlama esas alınır. Çok kalemli faturada her satırın KDV'si ayrı yuvarlandığı için toplam, tek seferde hesaplanan tutardan birkaç kuruş farklı olabilir.</li>
<li>Fatura tutarının yazıyla karşılığını <a href="/araclar/tutari-yaziya-cevirme">tutarı yazıya çevirme</a> verir.</li>
<li>Faturayı kâğıt mı, e-Arşiv mi, e-Fatura mı düzenlemeniz gerektiği ayrı bir konudur; güncel kurallar için <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> sayfasına bakın.</li>
</ul>

<p>Fiyat listesindeki bütün kalemlerin KDV'si tek seferde <a href="/araclar/toplu-kdv-hesaplama">toplu KDV hesaplama</a> ile çıkar.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 20 (matrah), md. 24 (matraha dahil olan unsurlar), md. 25 (matraha dahil olmayan unsurlar, iskontolar), md. 28 (oranlar), md. 29 (indirim) ve md. 41 (beyan süresi).</p>
HTML,
    'faq' => [
        ['q' => 'KDV dahil tutardan KDV nasıl ayrılır?', 'a' => 'KDV dahil tutar (1 + oran/100) değerine bölünerek matrah bulunur. %20 için 1,20\'ye bölün; aradaki fark KDV tutarıdır.'],
        ['q' => 'KDV dahil fiyatı %20 ile çarpıp çıkarmak doğru mu?', 'a' => 'Hayır. 12.000 TL\'nin %20\'si 2.400 TL eder; ancak KDV dahil 12.000 TL içindeki KDV 2.000 TL\'dir. Doğru yöntem 1,20\'ye bölmektir.'],
        ['q' => 'Hangi ürüne hangi KDV oranı uygulanır?', 'a' => 'Ürün ve hizmetler KDV Kanunu\'na ekli (I) ve (II) sayılı listelerde belirtilir. Listelerde olmayanlara genel oran (%20) uygulanır.'],
        ['q' => 'İskonto KDV matrahından düşülür mü?', 'a' => 'Evet. Faturada gösterilen ve teslimle birlikte uygulanan iskonto matraha dahil edilmez (KDV Kanunu md. 25). 40.000 TL liste fiyatlı malda %10 iskontoyla matrah 36.000 TL, %20 KDV 7.200 TL olur.'],
        ['q' => 'KDV beyannamesi ne zaman verilir?', 'a' => 'Aylık dönemde KDV beyannamesi, vergilendirme dönemini izleyen ayın 28. günü akşamına kadar verilir ve aynı süre içinde ödenir. Ekim ayının beyannamesi 28 Kasım\'a kadar verilir.'],
        ['q' => 'Ödenecek KDV nasıl bulunur?', 'a' => 'Dönemdeki satışlarda hesaplanan KDV\'den, belgeli alışlardaki indirilecek KDV düşülür. Hesaplanan 2.000 TL, indirilecek 1.250 TL ise ödenecek KDV 750 TL\'dir; indirilecek KDV fazlaysa fark sonraki aya devreder.'],
        ['q' => 'KDV hariç fiyattan KDV dahil fiyat nasıl bulunur?', 'a' => 'KDV hariç tutar (1 + oran/100) ile çarpılır: %20 için 1,20, %10 için 1,10, %1 için 1,01. Örneğin KDV hariç 5.000 TL, %20 KDV ile 6.000 TL olur.'],
    ],
];
