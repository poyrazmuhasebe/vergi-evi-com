<?php
declare(strict_types=1);

return [
    'slug' => 'deger-artis-kazanci-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Konut ya da arsa alış tarihinden itibaren 5 yıl dolmadan satılırsa elde edilen kazanç değer artış kazancıdır ve beyan edilerek vergilenir. Hesapta Yİ-ÜFE endekslemesi ve yıllık istisna uygulanır.',
    'content' => <<<'HTML'
<h2>Değer artış kazancı nasıl hesaplanır?</h2>
<p>Satın alınan bir gayrimenkulün (konut, işyeri, arsa) alış tarihinden itibaren beş yıl dolmadan satılması hâlinde elde edilen kazanç, Gelir Vergisi Kanunu'na göre değer artış kazancıdır ve beyan edilerek vergilendirilir. Hesap şu adımlarla yapılır:</p>
<ol>
<li><strong>Süre kontrolü:</strong> Alış (tapu) tarihine 5 yıl eklenir. Satış bu yıldönümünden sonra (ertesi gün veya daha geç) yapıldıysa kazanç vergiye tabi değildir. VUK md. 18 yorumuna göre yıldönümü günü süre içinde sayılır; araç da yıldönümü gününde yapılan satışı vergiye tabi gösterir ve uyarı verir. Bu konuda GİB açıklaması veya özelge yoktur: GİB'in broşürü (Şubat 2026) yalnızca "takvim günü esas alınır" ve "beş tam yıl" ifadelerini kullanır. Satış yıldönümü gününe denk geliyorsa sonucu vergi dairesinden teyit edin. 29 Şubat'ta alınan gayrimenkulde süre, yıldönümü yılında 28 Şubat'ta biter. 01.01.2007'den önce edinilen gayrimenkullerde süre 4 yıldır.</li>
<li><strong>Maliyet:</strong> Alış bedeline alış sırasında ödenen tapu harcı gibi giderler eklenir.</li>
<li><strong>Endeksleme:</strong> Satış ayından önceki ayın Yİ-ÜFE değeri, alış ayından önceki ayın değerine göre en az %10 artmışsa maliyet bu artış oranında yükseltilir.</li>
<li><strong>Kazanç:</strong> Satış bedelinden endekslenmiş maliyet ve satışta satıcının ödediği giderler düşülür.</li>
<li><strong>İstisna ve vergi:</strong> Kazancın yıllık istisna tutarı (2026 için 150.000 TL) kadarlık kısmı vergiden müstesnadır. Kalan tutar ücret dışı gelir vergisi tarifesiyle vergilenir.</li>
</ol>

<h2>Formül</h2>
<ul>
<li><code>Endekslenmiş maliyet = (Alış bedeli + Alış giderleri) × Satış ayından önceki ay Yİ-ÜFE / Alış ayından önceki ay Yİ-ÜFE</code></li>
<li><code>Değer artış kazancı = Satış bedeli − Endekslenmiş maliyet − Satış giderleri</code></li>
<li><code>Vergiye tabi kazanç = Değer artış kazancı − İstisna</code></li>
<li><code>Vergi = Gelir vergisi tarifesi (ücret dışı) uygulanmış tutar</code></li>
</ul>
<p>Aynı yıl beyan edilecek başka gelirleriniz varsa (kira, serbest meslek vb.) vergi, bu gelirlerin matrahının üzerine eklenerek hesaplanır; araçta "diğer gelir matrahı" alanı bu amaçla bulunur.</p>

<h2>Örnek hesaplama</h2>
<p>15.03.2023'te 2.000.000 TL'ye alınan bir daire 10.06.2026'da 6.000.000 TL'ye satılıyor. Alışta 40.000 TL tapu harcı, satışta 90.000 TL tapu harcı ve komisyon ödeniyor. İşlem aylarından önceki ayların Yİ-ÜFE değerleri Şubat 2023 için 2.138,04, Mayıs 2026 için 5.454,58'dir; araç bu değerleri tarihlere göre kendisi doldurur.</p>
<table>
<thead><tr><th>Adım</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>5 yıllık sürenin dolumu</td><td>15.03.2028 (satış öncesinde, vergiye tabi)</td></tr>
<tr><td>Maliyet: 2.000.000 + 40.000</td><td>2.040.000,00 TL</td></tr>
<tr><td>Yİ-ÜFE artışı: 5.454,58 / 2.138,04 − 1</td><td>%155,12 (%10'un üzerinde, endekslenir)</td></tr>
<tr><td>Endekslenmiş maliyet: 2.040.000 × 5.454,58 / 2.138,04</td><td>5.204.459,79 TL</td></tr>
<tr><td>Kazanç: 6.000.000 − 5.204.459,79 − 90.000</td><td>705.540,21 TL</td></tr>
<tr><td>İstisna</td><td>150.000,00 TL</td></tr>
<tr><td>Vergiye tabi kazanç</td><td>555.540,21 TL</td></tr>
<tr><td><strong>Gelir vergisi</strong>: 70.500 + 155.540,21 × %27</td><td><strong>112.495,86 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı daire 16.03.2028 veya sonrasında satılsaydı vergi doğmazdı. Endeks artışı %10'un altında kalsaydı maliyet endekslenmez, 2.040.000 TL olarak dikkate alınırdı.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Süre tapudaki alış ve satış tarihlerine göre hesaplanır; satış vaadi sözleşmesi tarihi esas alınmaz.</li>
<li>Endeks olarak TÜİK'in yayımladığı Yİ-ÜFE (2003=100) kullanılır ve her iki tarafta da işlem ayından önceki ayın değeri alınır. Araç bu değerleri <a href="/oranlar/yi-ufe-endeksi">Yİ-ÜFE endeks tablosundan</a> alış ve satış tarihine göre kendisi doldurur; alana farklı bir değer yazarsanız o kullanılır. Tabloda olmayan aylar (2006 öncesi ve henüz yayımlanmamış ay) için araç uyarı verir; değeri TÜİK'ten elle girin. TÜİK her ayın verisini izleyen ayın 3'ünde yayımlar.</li>
<li>Miras veya bağış gibi ivazsız yollarla edinilen gayrimenkullerin satışı ve ticari işletmeye kayıtlı gayrimenkuller bu hesabın kapsamında değildir.</li>
<li>Araç, satış yılından bağımsız olarak güncel yılın tarifesini ve istisna tutarını kullanır. Geçmiş bir yıldaki satış için o yılın tarifesini ve istisnasını ayrıca kontrol edin.</li>
<li>Tapuda bedelin gerçek değerin altında gösterilmesi, kazancın eksik hesaplanmasına ve cezalı tarhiyata yol açabilir.</li>
<li>Kazanç, satışın yapıldığı yılı izleyen Mart ayında yıllık gelir vergisi beyannamesiyle beyan edilir. Kazanç istisna tutarının altında kalıyorsa beyan gerekmez.</li>
</ul>

<p>Aynı yıl kira geliri de elde ettiyseniz vergisini <a href="/araclar/kira-geliri-vergisi-hesaplama">kira geliri vergisi hesaplama</a> aracıyla, taşınmazın mirasla intikalinde ödenen vergiyi <a href="/araclar/veraset-ve-intikal-vergisi-hesaplama">veraset ve intikal vergisi hesaplama</a> aracıyla hesaplayabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> mükerrer md. 80 (değer artışı kazançları ve istisna), mükerrer md. 81 (kazancın tespiti ve endeksleme) ve md. 103 (tarife). 2026 istisna tutarı (150.000 TL), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">31.12.2025 tarihli ve 33124 (5. mükerrer) sayılı Resmî Gazete</a>'de yayımlanan 332 Seri No.lu Gelir Vergisi Genel Tebliği'nin 3/2-h maddesinde belirlenmiştir. Endeksleme kuralları (işlem aylarından önceki ayların Yİ-ÜFE'si, %10 veya üzeri artış) ve istisnanın gayrimenkul satışlarına uygulanması GİB'in "Gayrimenkullerin 5 Yıl İçinde Elden Çıkarılmasında Gelir Vergisi Beyanı" broşürüne dayanır. Kaynak ve son kontrol tarihi: 23.11.2026. İstisna tutarı her yıl yayımlanan Gelir Vergisi Genel Tebliği ile güncellenir.</p>
HTML,
    'faq' => [
        ['q' => 'Ev satışında 5 yıl kuralı nedir?', 'a' => 'Gayrimenkul alış tarihinden itibaren 5 yıl dolduktan sonra satılırsa elde edilen kazanç değer artış kazancı vergisine tabi değildir. VUK md. 18 yorumuna göre 5. yıldönümü günü süre içinde sayılır; bu yoruma göre vergisiz satış en erken yıldönümünün ertesi günü yapılabilir. Bu konuda GİB açıklaması veya özelge yoktur (GİB broşürü, Şubat 2026, yalnızca "takvim günü esas alınır" ve "beş tam yıl" der); yıldönümü günündeki satış için vergi dairesinden teyit alın. 01.01.2007\'den önce edinilenlerde bu süre 4 yıldır.'],
        ['q' => 'Yİ-ÜFE endekslemesi ne zaman yapılır?', 'a' => 'Satış ayından önceki ayın Yİ-ÜFE değeri, alış ayından önceki ayın değerine göre %10 veya daha fazla artmışsa maliyet bu oranda endekslenir. Artış %10\'un altındaysa maliyet olduğu gibi alınır.'],
        ['q' => '2026 yılında değer artış kazancı istisnası ne kadar?', 'a' => '2026 yılı için 150.000 TL\'dir (332 Seri No.lu Gelir Vergisi Genel Tebliği). Tutar her yıl yeniden değerleme oranıyla güncellenir; beyan öncesinde satış yılının tebliğini kontrol edin.'],
        ['q' => 'Satış masrafları kazançtan düşülür mü?', 'a' => 'Evet. Satış sırasında satıcının ödediği tapu harcı, emlak komisyonu gibi giderler satış bedelinden düşülür. Alışta ödenen giderler ise maliyete eklenir.'],
        ['q' => 'Değer artış kazancı hangi tarifeyle vergilenir?', 'a' => 'Ücret dışı gelirler için gelir vergisi tarifesiyle vergilenir. Başka beyan edilecek gelirleriniz varsa kazanç bunlarla birleştirilir ve vergi toplam matrah üzerinden hesaplanır.'],
        ['q' => 'Değer artış kazancı ne zaman beyan edilir?', 'a' => 'Satışın yapıldığı yılı izleyen Mart ayında yıllık gelir vergisi beyannamesiyle beyan edilir (GVK md. 92). Örneğin 2026\'da yapılan bir satış Mart 2027\'de beyan edilir.'],
    ],
    'settings' => [
        ['degerartis_istisna', '150000', 'Değer artışı kazancı istisnası (TL, GVK mük. 80)', 70],
        // Ortak Yİ-ÜFE tablosu (App\Core\Yiufe): değer artış endekslemesi, /oranlar/yi-ufe-endeksi, yeniden değerleme oranı. Migration 0019.
        ['yiufe_tablosu', require dirname(__DIR__, 3) . '/database/content/yiufe.php', 'Yİ-ÜFE (2003=100) aylık endeksler (JSON): "YYYY-AA": endeks — her ayın 3\'ünde TÜİK yeni ayı yayımlar', 71],
    ],
];
