<?php
declare(strict_types=1);

return [
    'slug' => 'degerli-konut-vergisi-hesaplama',
    'name' => 'Değerli Konut Vergisi Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'bank',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Değerli konut vergisi, bina vergi değeri 2026 için 17.711.000 TL\'yi aşan konutlardan alınır ve belediye değil vergi dairesi tarafından tarh edilir. Vergi binde 3, 6 ve 10 dilimleriyle işler; tek konut ve en düşük değerli konut muafiyetleri ayrıca değerlendirilir.',
    'content' => <<<'HTML'
<h2>Değerli konut vergisi nedir?</h2>
<p>Değerli konut vergisi, 1319 sayılı Emlak Vergisi Kanununa 7194 sayılı Kanunla eklenen Dördüncü Kısımda (md. 42–49) düzenlenmiştir. Türkiye'de bulunan mesken nitelikli taşınmazlardan, Kanunun 29. maddesine göre belirlenen <strong>bina vergi değeri</strong> eşiği aşanlar bu vergiye tabidir. Eşik 2026 yılı için <strong>17.711.000 TL</strong>'dir. Vergi belediye yerine Gelir İdaresine bağlı vergi dairesince tarh edilir ve genel bütçeye gelir kaydedilir. Emlak vergisinin ödenmiş olması bu vergiyi ortadan kaldırmaz; iki vergi ayrı ayrı ödenir.</p>
<p>Taşınmazın mesken niteliği tapudaki kayıtla birlikte fiilî kullanım durumuna göre belirlenir. Birden fazla bağımsız bölümü olan binalarda her bağımsız bölüm ayrı değerlendirilir.</p>

<h2>2026 tarifesi ve hesaplama</h2>
<p>Matrah, bina vergi değerinin 17.711.000 TL'yi aşan kısmıdır (md. 44). Oranlar artan oranlı dilimler hâlinde uygulanır:</p>
<table>
<thead><tr><th>Bina vergi değeri</th><th>Hesaplama</th></tr></thead>
<tbody>
<tr><td>17.711.000 – 26.567.000 TL (dahil)</td><td>17.711.000 TL'yi aşan kısım × binde 3</td></tr>
<tr><td>26.567.000 – 35.425.000 TL (dahil)</td><td>26.568 TL + 26.567.000 TL'yi aşan kısım × binde 6</td></tr>
<tr><td>35.425.000 TL'den fazla</td><td>79.716 TL + 35.425.000 TL'yi aşan kısım × binde 10</td></tr>
</tbody>
</table>
<p>Eşik ve dilim sınırları her yıl bir önceki yılın yeniden değerleme oranının yarısı kadar artırılır. 2025 için yeniden değerleme oranı %25,49 olduğundan 2026 tutarları %12,745 artırılarak Emlak Vergisi Kanunu Genel Tebliği (Seri No: 88) ile ilan edilmiştir.</p>

<h2>Örnek hesaplamalar</h2>
<ol>
<li><strong>Tek dilim aşımı:</strong> Bina vergi değeri 30.000.000 TL olan konutta vergi 26.568 + (30.000.000 − 26.567.000) × 0,006 = 26.568 + 20.598 = <strong>47.166 TL</strong>'dir.</li>
<li><strong>Dört konut:</strong> Gelir İdaresinin rehberindeki örnekte mükellefin 2026 bina vergi değerleri 26.352.000, 26.352.000, 26.980.000 ve 37.647.000 TL olan dört konutu vardır. Vergiye tabi konutlardan değeri en düşük olanlardan biri muaf tutulur. Kalan üç konutun vergisi sırasıyla 25.923 TL, 29.046 TL ve 101.936 TL, toplam <strong>156.905 TL</strong>'dir. Bu tutar Şubat ve Ağustos sonuna kadar 78.452,50 TL'lik iki taksitte ödenir.</li>
<li><strong>Hisseli konut:</strong> 2026 bina vergi değeri 28.862.000 TL olan konut üç kişiye 1/3 oranında aittir. Vergi konutun toplam değeri üzerinden 26.568 + (28.862.000 − 26.567.000) × 0,006 = 40.338 TL hesaplanır ve her paydaşa 13.446 TL düşer. Paydaşlardan biri için bu, vergiye tabi tek konutsa onun payı muaftır. Değeri daha düşük ve vergiye tabi başka bir konutu olan paydaş ise 13.446 TL öder.</li>
</ol>

<h2>Muafiyetler</h2>
<p>Kanunun 46. maddesinin (b) bendine göre Türkiye'de tek meskeni olanların bu meskeni vergiden muaftır. Birden fazla meskeni olanlarda ise vergiye tabi meskenlerden <strong>değeri en düşük olan tek mesken</strong> muaftır. Muafiyet intifa hakkı ile sahip olunan konutlara ve hisseli konutlarda hisseye düşen kısma da uygulanır. Bu nedenle değerli konut vergisi fiilen, vergiye tabi en az iki konutu olanlardan alınır. Kamu idarelerine, TOKİ'ye ve yabancı devletlerin temsilciliklerine ait konutlar ile müteahhit işletmelerinde kayıtlı ve henüz ilk satışı yapılmamış yeni konutlar da muaftır.</p>
<p>Araç, girdiğiniz konutlar arasında vergiye tabi olup değeri en düşük olanı muaf sayar. Muafiyeti listede olmayan başka bir konutunuzda kullanıyorsanız "Uygulama" seçeneğini işaretleyin.</p>

<h2>Beyan ve ödeme</h2>
<ul>
<li>Mükellefiyet, bina vergi değerinin eşiği aştığı yılı <strong>izleyen yıl</strong> başlar (md. 45). 2026'da vergi ödenmesi için konutun 2025 bina vergi değerinin 2025 eşiği olan <strong>15.709.000 TL</strong>'yi aşmış olması gerekir. Gelir İdaresinin rehberindeki örnekte 2025 değerleri 15.000.000, 20.000.000 ve 20.500.000 TL, 2026 değerleri 17.000.000, 25.098.000 ve 25.725.000 TL olan üç konuttan ilki vergi dışında kalır, ikincisi en düşük değerli vergiye tabi konut olarak muaf olur ve yalnız üçüncüsü için (25.725.000 − 17.711.000) × 0,003 = <strong>24.042 TL</strong> ödenir. Araçta her konutun 2025 değerini girebilirsiniz; boş bırakılırsa eşiğin aşıldığı varsayılır.</li>
<li>Beyanname, konutun bulunduğu yerdeki yetkili vergi dairesine ilgili yılın <strong>20 Şubat</strong> günü sonuna kadar verilir. Belediyeden alınan, beyan edilen yıl ile bir önceki yılın bina vergi değerlerini gösteren belge eklenir.</li>
<li>Vergi <strong>Şubat ve Ağustos</strong> aylarının sonuna kadar iki eşit taksitte ödenir. Süresinde ödenmeyen taksite gecikme zammı uygulanır.</li>
<li>Paylı mülkiyette her paydaş kendi payı için ayrı beyanname verir. Elbirliği mülkiyetinde malikler müteselsilen sorumludur.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Hesaplamada belediyenin bildirdiği bina vergi değeri kullanılır; piyasa (satış) değeri dikkate alınmaz. 2026 bina vergi değerini <a href="/araclar/emlak-vergisi-hesaplama">emlak vergisi hesaplama</a> aracındaki artış sınırıyla da karşılaştırabilirsiniz.</li>
<li>Hisseli konutta vergiye tabi olup olmama ve dilim, hissenize değil konutun toplam değerine göre belirlenir.</li>
<li>Muafiyet şartlarını taşımadığı hâlde muafiyetten yararlananlardan vergi, ceza ve gecikme faiziyle alınır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1319&amp;MevzuatTur=1&amp;MevzuatTertip=5">1319 sayılı Emlak Vergisi Kanunu</a> md. 42, 44, 45, 46 ve 47; Emlak Vergisi Kanunu Genel Tebliği (Seri No: 88) md. 3 (2025 tutarı 15.709.000 TL'nin %12,745 artırımı); Emlak Vergisi Kanunu Genel Tebliği (Seri No: 88), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, 33124</a> (5. mükerrer); Gelir İdaresi Başkanlığı Değerli Konut Vergisi Rehberi (Şubat 2026). Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Tek evim var ve değeri 17.711.000 TL\'yi aşıyor; değerli konut vergisi öder miyim?', 'a' => 'Hayır. Türkiye\'de mesken nitelikli tek taşınmazı olanların bu taşınmazı değerli konut vergisinden muaftır (1319 s.K. md. 46/b). Hisseyle sahip olunan tek konutta da muafiyet hisseye düşen kısma uygulanır.'],
        ['q' => 'Birden fazla konutum varsa hangisi muaf olur?', 'a' => 'Vergiye tabi konutlarınızdan bina vergi değeri en düşük olanı muaftır; diğerleri için vergi ödenir. Muaf konutu beyanname süresi içinde vergi dairesine bildirmeniz gerekir. Değeri eşiğin altında kalan konutlar zaten vergi dışındadır.'],
        ['q' => 'Hisseli konutta vergi nasıl hesaplanır?', 'a' => 'Vergi, konutun toplam bina vergi değeri üzerinden hesaplanır ve paydaşlar hisseleri oranında öder. 28.862.000 TL değerindeki konutta vergi 40.338 TL\'dir; 1/3 paydaşa 13.446 TL düşer.'],
        ['q' => 'Değerli konut vergisi ne zaman ödenir?', 'a' => 'Mükellefiyet, bina vergi değerinin eşiği aştığı yılı izleyen yıl başlar; 2026 için konutun 2025 değerinin 15.709.000 TL\'yi aşmış olması gerekir. Beyanname 20 Şubat\'a kadar verilir; vergi Şubat ve Ağustos aylarının sonuna kadar iki eşit taksitte ödenir.'],
        ['q' => 'Hangi değer esas alınır: piyasa değeri mi, emlak vergi değeri mi?', 'a' => 'Belediyece Emlak Vergisi Kanununun 29. maddesine göre belirlenen bina vergi değeri esas alınır. Tapu satış bedeli veya piyasa değeri kullanılmaz.'],
    ],
    'settings' => [
        ['degerlikonut_alt_sinir', '17711000', 'Değerli konut vergisi alt sınırı (TL; 1319 s.K. md. 42, EVK GT Seri No: 88)', 90],
        ['degerlikonut_sinir_2', '26567000', 'Değerli konut vergisi binde 6 diliminin başladığı değer (TL; md. 44)', 91],
        ['degerlikonut_sinir_3', '35425000', 'Değerli konut vergisi binde 10 diliminin başladığı değer (TL; md. 44)', 92],
        ['degerlikonut_oran_1', '3', 'Değerli konut vergisi oranı – 1. dilim (binde)', 93],
        ['degerlikonut_oran_2', '6', 'Değerli konut vergisi oranı – 2. dilim (binde)', 94],
        ['degerlikonut_oran_3', '10', 'Değerli konut vergisi oranı – 3. dilim (binde)', 95],
        ['degerlikonut_onceki_alt_sinir', '15709000', 'Değerli konut vergisi önceki yıl alt sınırı (TL; mükellefiyet başlangıcı md. 45, 2025 tutarı – GİB DKV Rehberi)', 96],
    ],
];
