<?php
declare(strict_types=1);

return [
    'slug' => 'kdv-beyannamesi-hesaplama',
    'name' => 'KDV Beyannamesi Hesaplama (Ödenecek ve Devreden KDV)',
    'menu_label' => 'KDV Beyannamesi',
    'short_desc' => 'Satış matrahları, tevkifatlı satışlar ve indirilecek KDV\'ye göre 1 No.lu KDV beyannamesinde ödenecek mi, devreden KDV mi çıkıyor?',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Ödenecek KDV, dönemin satışları üzerinden hesaplanan KDV\'den indirilecek KDV düşülerek bulunur; fark eksiye düşerse ödeme çıkmaz, tutar sonraki döneme devreder. Kısmi tevkifatlı satışlar da beyannamedeki sırayla hesaba katılır.',
    'content' => <<<'HTML'
<h2>Ödenecek KDV nasıl hesaplanır?</h2>
<p>1 No.lu KDV beyannamesinde önce dönemin satışları üzerinden hesaplanan KDV bulunur, ardından aynı dönemde indirilebilecek KDV toplamı düşülür (3065 sayılı KDV Kanunu md. 29). Fark pozitifse o ay ödenir; negatifse ödeme çıkmaz, fark <strong>sonraki döneme devreden KDV</strong> olur.</p>
<ol>
<li>Tevkifat uygulanmayan satışlarda her oran için KDV = matrah × oran ÷ 100 bulunur ve satır bazında kuruşa yuvarlanır.</li>
<li>Kısmi tevkifatlı satışlarda KDV hesaplanır, alıcının tevkif edeceği kısım (KDV × pay ÷ 10) düşülür; satıcı yalnız kalan kısmı beyan eder.</li>
<li>Hesaplanan KDV'ye varsa ilave edilecek KDV eklenir.</li>
<li>İndirimler toplanır: önceki dönemden devreden KDV, bu döneme ait indirilecek KDV, 2 No.lu beyannameyle ödenen KDV, ithalatta ödenen KDV ve diğer indirimler.</li>
<li>Toplam KDV − indirimler toplamı = ödenecek KDV (pozitifse) ya da devreden KDV (negatifse).</li>
</ol>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Hesaplanan KDV</td><td>Σ yuvarla(matrah × oran ÷ 100) + Σ (tevkifatlı KDV − tevkif edilen)</td></tr>
<tr><td>Toplam KDV</td><td>Hesaplanan KDV + ilave edilecek KDV</td></tr>
<tr><td>İndirimler</td><td>Devreden + indirilecek + sorumlu sıfatıyla ödenen + ithalat + diğer</td></tr>
<tr><td>Ödenecek KDV</td><td>Toplam KDV − indirimler (sonuç pozitifse)</td></tr>
<tr><td>Sonraki döneme devreden</td><td>İndirimler − toplam KDV (sonuç pozitifse)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Ödenecek KDV:</strong> %20 oranlı satış matrahı 500.000 TL (KDV 100.000 TL), %10 oranlı satış matrahı 100.000 TL (KDV 10.000 TL); hesaplanan KDV 110.000 TL. Önceki dönemden devreden 15.000 TL ve bu döneme ait indirilecek 70.000 TL ile indirimler 85.000 TL olur. Ödenecek KDV = 110.000 − 85.000 = <strong>25.000,00 TL</strong>.</p>
<p><strong>Devreden KDV:</strong> %20 oranlı satış matrahı 200.000 TL (KDV 40.000 TL); devreden 25.000 TL, indirilecek 30.000 TL. İndirimler (55.000 TL) KDV'yi aştığından ödeme çıkmaz; <strong>15.000,00 TL</strong> sonraki döneme devreder.</p>
<p><strong>Kısmi tevkifatlı satış:</strong> 200.000 TL matrahlı yapım işinde (%20, 4/10 tevkifat) KDV 40.000 TL, alıcının tevkif edeceği 16.000 TL, satıcının beyan edeceği 24.000 TL'dir. Ayrıca 50.000 TL tevkifatsız satış (KDV 10.000 TL) ve 20.000 TL indirilecek KDV varsa ödenecek KDV 34.000 − 20.000 = <strong>14.000,00 TL</strong> olur.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Tevkifatlı alımda KDV'nin tamamını indirilecek KDV'ye yazmak:</strong> satıcıya ödenen kısım indirilecek KDV'ye, 2 No.lu beyannameyle ödenen kısım "sorumlu sıfatıyla ödenen KDV" satırına girer.</li>
<li><strong>İthalat KDV'sini iki kez indirmek:</strong> gümrükte ödenen KDV ya indirilecek KDV içinde ya da ayrı satırda gösterilir.</li>
<li><strong>Toplam üzerinden yuvarlamak:</strong> beyannamede her satır kuruşla gösterilir; satır bazında yuvarlama toplamdan farklı sonuç verebilir.</li>
<li><strong>Alt sınırı atlamak:</strong> KDV dahil tutarı 12.000 TL'yi aşmayan işlemlerde kısmi tevkifat uygulanmaz (KDVGUT I/C-2.1.3.1); araç bu satırlar için uyarır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 1 (vergiyi doğuran olay), 20–28 (matrah ve oranlar), 29 (indirim), 30 (indirilemeyecek KDV), 9 (sorumluluk) ve 41 (beyan); KDV Genel Uygulama Tebliği I/C-2.1 (tevkifat) ve III/A (indirim). KDV oranları %1, %10 ve %20'dir (KDVK md. 28; genel oran 10.07.2023'ten beri %20). İş türüne göre tevkifat oranını <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplama</a> aracında bulun; tek bir tutarın KDV'si için <a href="/araclar/kdv-hesaplama">KDV hesaplama</a>, fiyat listesi için <a href="/araclar/toplu-kdv-hesaplama">toplu KDV hesaplama</a> aracını kullanın.</p>
<p>Basit usulde ya da esnaf muaflığında vergilendirilenler KDV beyannamesi vermez; durumunuzu <a href="/araclar/esnaf-muafiyeti-kontrol">esnaf muafiyeti kontrolü</a> ile, işletme hesabı ya da bilanço esasını <a href="/araclar/defter-tutma-usulu-tespiti">defter tutma usulü tespiti</a> ile görebilirsiniz. Süresinde ödenmeyen KDV için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> aracına bakın.</p>
<p>Hasılatının tamamını taksi mali cihazla belgeleyen, yalnız kapsamdaki yolcu taşımacılığı işlerini yapan ve hasılat esaslı vergilendirmeyi (KDVK md. 38) seçen taksi işletmeleri 1 Ocak 2027'den itibaren KDV dahil bedele %1,5 oranını uygular, alışlarındaki KDV'yi indirmez (12144 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261224-16.pdf">RG 24.12.2026, sayı 33470</a>)). Bu usul araçta yoktur.</p>
<p>Beyanname e-Beyanname sisteminde düzenlenir; iade, kısmi istisna oranlaması, indirimli oran mahsubu ve indirim hakkının koşulları (belge, süre, KDVK 30) bu araçta denetlenmez.</p>
HTML,
    'faq' => [
        ['q' => 'Ödenecek KDV nasıl hesaplanır?', 'a' => 'Dönemin satışları üzerinden hesaplanan KDV\'ye varsa ilave edilecek KDV eklenir, toplamdan devreden ve indirilecek KDV gibi indirimler düşülür. Sonuç pozitifse ödenecek KDV\'dir, negatifse ödeme çıkmaz ve fark sonraki döneme devreder.'],
        ['q' => 'Devreden KDV ne demek?', 'a' => 'İndirilecek KDV toplamı hesaplanan KDV\'den fazlaysa o dönem ödeme çıkmaz. Aradaki fark "sonraki döneme devreden KDV" olarak bir sonraki ayın beyannamesinde "önceki dönemden devreden KDV" satırına aktarılır.'],
        ['q' => 'Devreden KDV iade alınabilir mi?', 'a' => 'Genel kural olarak hayır; devreden KDV sonraki dönemlerin hesaplanan KDV\'sinden indirilir. İhracat, indirimli oranlı teslimler ve tevkifatlı işlemler gibi kanunda sayılan hallerde iade mümkündür; iade hesabı bu araçta yoktur.'],
        ['q' => 'Tevkifatlı satışta KDV beyannamesine ne yazılır?', 'a' => 'Satıcı, hesaplanan KDV\'nin tevkif edilmeyen kısmını 1 No.lu beyannamede beyan eder. 4/10 tevkifatlı 40.000 TL KDV\'de satıcı 24.000 TL beyan eder; 16.000 TL\'yi alıcı 2 No.lu beyannameyle öder.'],
        ['q' => '2 No.lu beyannamede ödenen KDV indirilebilir mi?', 'a' => 'Evet. Alıcı, sorumlu sıfatıyla beyan edip ödediği KDV\'yi 1 No.lu beyannamede indirim olarak gösterir. Bunun için 2 No.lu beyannamedeki verginin 1 No.lu beyanname verilmeden önce ödenmiş olması gerekir.'],
        ['q' => 'İndirilecek KDV hangi sürede indirilebilir?', 'a' => 'KDVK md. 29/3\'e göre indirim hakkı, vergiyi doğuran olayın meydana geldiği takvim yılını izleyen takvim yılı sonuna kadar kullanılabilir. Bu süreden sonra yapılan indirim reddedilir.'],
        ['q' => 'KDV hesaplamasında kuruş farkı neden oluşur?', 'a' => 'Beyannamede her oran satırının KDV\'si ayrı ayrı kuruşa yuvarlanır. Bu yüzden satırların toplamı, toplam matrah üzerinden tek seferde hesaplanan KDV\'den birkaç kuruş farklı olabilir; araç satır bazında yuvarlar.'],
        ['q' => 'Basit usul mükellefi KDV beyannamesi verir mi?', 'a' => 'Hayır. Basit usulde vergilendirilen ve esnaf muaflığından yararlanan mükellefler KDV beyannamesi vermez; satışlarında KDV hesaplamazlar. Yalnız gerçek usulde vergilendirilenler aylık 1 No.lu beyanname verir.'],
    ],
];
