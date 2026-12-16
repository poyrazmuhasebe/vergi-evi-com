<?php
declare(strict_types=1);

return [
    'slug' => 'amortisman-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Bir yıldan uzun kullanılan iktisadi kıymetin maliyeti tek seferde değil, amortismanla faydalı ömrü boyunca gidere dönüşür; süre VUK amortisman listesinden gelir, normal ya da azalan bakiyeler yöntemi seçilebilir. Binek otomobiller için kıst amortisman seçeneği vardır.',
    'content' => <<<'HTML'
<h2>Amortisman nasıl hesaplanır?</h2>
<p>Amortisman, işletmede bir yıldan fazla kullanılan ve yıpranmaya, aşınmaya ya da değer kaybına uğrayan iktisadi kıymetlerin maliyetinin, faydalı ömrü boyunca gidere dönüştürülmesidir. Vergi Usul Kanunu'na göre amortisman süresi kıymetin aktife girdiği yıldan başlar ve her yıl için ayrılacak tutar, Hazine ve Maliye Bakanlığınca ilan edilen amortisman listesindeki faydalı ömre göre belirlenir. Hesaplama için üç bilgi yeterlidir: <strong>maliyet bedeli</strong>, <strong>faydalı ömür</strong> ve <strong>yöntem</strong>.</p>
<p>Maliyet bedeline alış bedeli ile birlikte nakliye, montaj ve kurulum gibi kıymetin kullanıma hazır hale gelmesi için katlanılan giderler dahildir. İndirim konusu yapılan KDV maliyete eklenmez.</p>

<h2>Faydalı ömür nasıl belirlenir?</h2>
<p>Faydalı ömür ve normal amortisman oranı, VUK md. 315'in verdiği yetkiyle Hazine ve Maliye Bakanlığınca ilan edilen <strong>Amortismana Tabi İktisadi Kıymetler Listesi</strong>nden alınır. Liste 333 Sıra No.lu VUK Genel Tebliği ekindedir ve sonraki tebliğlerle (339, 365, 389, 399, 406, 418, 439, 458, 506 ve 576 Sıra No.) değiştirilmiştir. Listede genel sınıflar (1–6: binalar, tesisler, demirbaşlar, bilgi sistemleri, büro makineleri, taşıtlar) her mükellefe uygulanır; 7 ve sonraki sınıflar belirli sektörlerde kullanılan kıymetlere aittir. Sektöre özgü bir satır varsa önce o dikkate alınır.</p>
<p>Süreyi bilmiyorsanız hesaplayıcıdaki <strong>Amortisman türü</strong> alanına kıymetin adını yazın (ör. "otomobil", "bilgisayar", "bina") ve listeden seçin. Seçtiğiniz satırdaki faydalı ömür yıl alanına yazılır ve değiştirilemez hale gelir; "Türü temizle" ile süreyi yeniden kendiniz girebilirsiniz. Bazı örnekler:</p>
<table>
<thead><tr><th>Sıra no</th><th>Kıymet</th><th>Faydalı ömür</th><th>Oran</th></tr></thead>
<tbody>
<tr><td>1.1.1</td><td>İdare, ticaret ve konut binaları (beton, kargir, demir, çelik)</td><td>50 yıl</td><td>%2</td></tr>
<tr><td>3.1</td><td>İşyerinde kullanılan mobilya ve demirbaşlar</td><td>5 yıl</td><td>%20</td></tr>
<tr><td>3.3</td><td>Cep telefonu</td><td>3 yıl</td><td>%33,33</td></tr>
<tr><td>4.1</td><td>Kişisel bilgisayarlar, sunucular</td><td>4 yıl</td><td>%25</td></tr>
<tr><td>4.3</td><td>Bilgisayar yazılımları</td><td>3 yıl</td><td>%33,33</td></tr>
<tr><td>6.1</td><td>Otomobiller ve taksiler (jip ve arazi taşıtları dahil)</td><td>5 yıl</td><td>%20</td></tr>
<tr><td>6.3</td><td>Hafif kamyonlar (yüksüz ağırlığı 6 tona kadar) ve kamyonetler</td><td>4 yıl</td><td>%25</td></tr>
<tr><td>55</td><td>Haklar (imtiyaz, patent, lisans, know-how vb.)</td><td>15 yıl</td><td>%6,66</td></tr>
<tr><td>56</td><td>Özel maliyetler (kira süresi belli olmayanlar)</td><td>5 yıl</td><td>%20</td></tr>
</tbody>
</table>
<p>Listede oranlar 100 / faydalı ömür olarak iki ondalığa kesilerek yazılır (15 yıl için %6,66). Araç yıllık tutarı 1 / faydalı ömür ile hesaplar; toplam her durumda maliyet bedeline eşittir. Kira süresi belli olan özel maliyetlerde süre kira süresidir (VUK md. 327); bu durumda türü seçmeden süreyi yazın. Film ve kasetler (44.9) gibi yıllara göre farklı oranla itfa edilen satırlar eşit oranlı hesaba uymadığı için seçilemez. Listede bulunmayan kıymetler için oran, mükellefin başvurusu üzerine Bakanlıkça belirlenir. Listenin kaynağı ve son kontrol tarihi: Gelir İdaresi Başkanlığının değişiklikler işlenmiş amortisman listesi ve Resmî Gazete'de yayımlanan değişiklik tebliğleri, 22.11.2026.</p>

<h2>Formül</h2>
<ul>
<li><strong>Normal amortisman oranı</strong> = 1 / faydalı ömür. Yıllık amortisman = maliyet bedeli × oran. Her yıl aynı tutar ayrılır.</li>
<li><strong>Azalan bakiyeler oranı</strong> = normal oranın 2 katı, ancak en fazla <code>%50</code>. Yıllık amortisman = önceki yıllarda ayrılan amortisman düşüldükten sonra kalan değer × oran. Faydalı ömrün son yılında kalan değerin tamamı amortisman olarak ayrılır.</li>
<li><strong>Kıst amortisman (binek otomobil)</strong>: İlk yıl amortismanı = o yöntemle bulunan yıllık tutar × (kalan ay / 12). Kalan ay, edinim ayı dahil yıl sonuna kadar olan ay sayısıdır; ay kesri tam ay sayılır. İlk yıl ayrılamayan kısım, VUK md. 320 uyarınca itfa süresinin son yılında, yani faydalı ömrün son yılında o yılın amortismanına eklenerek gider yazılır; tablo uzamaz. Araç kıstı normal ve azalan bakiyeler yöntemlerinin ikisinde de uygular.</li>
</ul>
<p>Araç her yılın tutarını kuruşa yuvarlar; yuvarlamadan doğan fark son yıla eklenir. Böylece toplam amortisman her zaman maliyet bedeline eşit olur ve son yılın net değeri sıfırdır.</p>

<h2>Örnek hesaplama</h2>
<p>2026 yılında 500.000 TL'ye alınan ve faydalı ömrü 5 yıl olan bir makine için normal oran %20, azalan bakiyeler oranı %40'tır.</p>
<table>
<thead><tr><th>Yıl</th><th>Normal yöntem</th><th>Azalan bakiyeler</th><th>Azalan bakiyelerde net değer</th></tr></thead>
<tbody>
<tr><td>2026</td><td>100.000,00</td><td>200.000,00</td><td>300.000,00</td></tr>
<tr><td>2027</td><td>100.000,00</td><td>120.000,00</td><td>180.000,00</td></tr>
<tr><td>2028</td><td>100.000,00</td><td>72.000,00</td><td>108.000,00</td></tr>
<tr><td>2029</td><td>100.000,00</td><td>43.200,00</td><td>64.800,00</td></tr>
<tr><td>2030</td><td>100.000,00</td><td>64.800,00</td><td>0,00</td></tr>
</tbody>
</table>
<p>Azalan bakiyelerde 2030 yılında oran uygulanmaz; kalan 64.800 TL'nin tamamı amortisman olarak ayrılır.</p>
<p><strong>Kıst amortisman örneği:</strong> Eylül 2026'da 1.200.000 TL'ye alınan, faydalı ömrü 5 yıl olan binek otomobilin yıllık normal amortismanı 240.000 TL'dir. Eylül dahil yıl sonuna 4 ay kaldığından 2026'da 240.000 × 4 / 12 = <strong>80.000 TL</strong> ayrılır. 2027–2029 yıllarında her yıl 240.000 TL ayrılır. Faydalı ömrün son yılı olan 2030'da o yılın 240.000 TL'sine ilk yıl ayrılamayan 160.000 TL eklenir ve <strong>400.000 TL</strong> gider yazılır. Toplam 1.200.000 TL'dir. Gelir İdaresinin binek otomobil rehberindeki örnek de aynı yöntemi izler (kaynak ve kontrol tarihi 22.11.2026: GİB, Binek Otomobillerin Giderleri ve Amortismanlarının Vergi Matrahından İndirilmesi, Temmuz 2025, Örnek 9).</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Normal amortisman usulüyle başlanan bir kıymette azalan bakiyeler usulüne dönülemez; azalan bakiyelerden normal usule ise geçilebilir ve bu durum beyannamede ya da eki bilançoda belirtilir (VUK mükerrer md. 320). Azalan bakiyeler yöntemini yalnızca bilanço esasına göre defter tutan mükellefler kullanabilir (VUK mükerrer md. 315).</li>
<li>Faydalı ömür kıymetin türüne göre amortisman listesinden alınır. Mükellef, listedeki süreden kısa olmamak, listedeki sürenin iki katını ve 50 yılı aşmamak üzere daha uzun bir süre seçebilir; bu tercih kıymetin envantere alındığı geçici vergi dönemi sonunda yapılır ve sonra değiştirilemez (VUK md. 320/4). Yanlış ömür, her yılın gider tutarını değiştirir.</li>
<li>Binek otomobiller dışındaki kıymetlerde yıllık esasta ay kesri yoktur: yılın hangi ayında aktife girerse girsin o yıl için tam yıllık amortisman ayrılır. Dileyen mükellefler yeni aktife alınan kıymetler için kullanıma hazır oldukları tarihten başlayarak gün esasına göre amortisman ayırabilir (VUK md. 320/3); bu araç gün esasını hesaplamaz.</li>
<li>Binek otomobillerde ayrıca gider kısıtlaması vardır: 2026 yılında edinilen binek otomobillerde ÖTV ve KDV hariç ilk edinim bedelinin 1.380.000 TL'yi, bu vergiler maliyete eklenmişse ya da araç ikinci el alınmışsa amortismana tabi tutarın 2.600.000 TL'yi aşan kısmına ait amortisman gider yazılamaz (332 Seri No.lu Gelir Vergisi Genel Tebliği; kaynak ve kontrol tarihi 22.11.2026: GİB e-Defter binek araç amortisman kılavuzu). Bu araç kısıtlamayı uygulamaz; sınırı aşan bedellerde maliyet olarak kabul edilen tutarı girin.</li>
<li>2026 yılında değeri 12.000 TL'yi aşmayan peştamallıklar ile alet, edevat, mefruşat ve demirbaşlar amortismana tabi tutulmadan doğrudan gider yazılabilir; iktisadi ve teknik bütünlük arz edenlerde sınır topluca dikkate alınır (VUK md. 313, 588 Sıra No.lu VUK Genel Tebliği; kaynak ve kontrol tarihi 22.11.2026: mevzuat.gov.tr). Sınır her yıl yeniden değerleme oranıyla güncellenir.</li>
<li>Amortismanda süre, aktifleştirme yılından itibaren işler. Her yılın amortismanı ancak o yılın değerlemesinde dikkate alınabilir; bir yıl ayrılmayan amortisman sonraki yıllarda telafi edilemez ve bu nedenle amortisman süresi uzatılamaz (VUK md. 320).</li>
</ul>

<p>Binek otomobillerde gider yazılabilecek amortisman sınırı için <a href="/araclar/binek-oto-gider-kisitlamasi-hesaplama">binek oto gider kısıtlaması hesaplama</a>, enflasyon düzeltmesinde kullanılan katsayı için <a href="/araclar/enflasyon-duzeltmesi-katsayisi">enflasyon düzeltmesi katsayısı</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 313 (amortisman mevzuu ve doğrudan gider yazma), md. 315 (normal amortisman ve oranların ilanı), mükerrer md. 315 (azalan bakiyeler usulü), md. 318 (amortisman nispetlerinin itibar tarihi), md. 320 (amortisman süresi, binek otomobillerinde kıst amortisman, gün esası ve faydalı ömür tercihi), mükerrer md. 320 (amortisman usulünü seçme ve değiştirme); 333 Sıra No.lu VUK Genel Tebliği ve onu değiştiren 339, 365, 389, 399, 406, 418, 439, 458, 506 ve 576 Sıra No.lu VUK Genel Tebliğleri (amortisman listesi ve faydalı ömürler); md. 327 (özel maliyetlerde kira süresi); 588 Sıra No.lu VUK Genel Tebliği (2026 doğrudan gider yazma sınırı); 332 Seri No.lu Gelir Vergisi Genel Tebliği (2026 binek otomobil sınırları). Kanun metni kaynağı: mevzuat.gov.tr, son kontrol 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Faydalı ömrü bilmiyorsam ne yapmalıyım?', 'a' => 'Amortisman türü alanına kıymetin adını yazın (ör. otomobil, bilgisayar, bina) ve 333 Sıra No.lu VUK Genel Tebliği ekindeki listeden uygun satırı seçin. Faydalı ömür seçtiğiniz satırdan otomatik alınır. Örneğin otomobiller (6.1) 5 yıl, kişisel bilgisayarlar (4.1) 4 yıl, beton veya kargir idare binaları (1.1.1) 50 yıldır. Tür seçimi zorunlu değildir; süreyi biliyorsanız doğrudan yazabilirsiniz.'],
        ['q' => 'Normal amortisman oranı nasıl bulunur?', 'a' => 'Oran, 1 bölü faydalı ömürdür. Faydalı ömrü 5 yıl olan bir kıymet için oran %20, 10 yıl için %10, 50 yıl için %2\'dir. Faydalı ömür VUK genel tebliğleriyle ilan edilen amortisman listesinden alınır.'],
        ['q' => 'Azalan bakiyeler yönteminde oran %50\'yi geçebilir mi?', 'a' => 'Hayır. Azalan bakiyeler oranı normal oranın iki katıdır ancak %50 ile sınırlıdır. Örneğin faydalı ömrü 3 yıl olan bir kıymette normal oran %33,33 olduğu halde azalan bakiyeler oranı %66,67 değil %50 uygulanır.'],
        ['q' => 'Kıst amortisman hangi kıymetlerde uygulanır?', 'a' => 'VUK md. 320\'ye göre binek otomobillerinde (faaliyeti binek otomobili kiralamak veya işletmek olanların bu amaçla kullandıkları hariç). İlk yıl yalnızca aktife girilen ay dahil yıl sonuna kalan aylar için amortisman ayrılır; ilk yıl ayrılmayan kısım itfa süresinin son yılında, o yılın amortismanına eklenerek gider yazılır.'],
        ['q' => 'Yıl ortasında alınan bir makine için tam yıl amortisman ayrılır mı?', 'a' => 'Yıllık esasta evet. Binek otomobiller dışındaki kıymetlerde ay kesirleri dikkate alınmaz; kıymet aralık ayında aktife girse bile o yıl için tam yıllık amortisman ayrılabilir. Dileyen mükellef ise yeni kıymetler için VUK md. 320/3 uyarınca gün esasına göre amortisman ayırabilir; bu araç yıllık esasla hesaplar.'],
        ['q' => 'Amortisman yöntemi sonradan değiştirilebilir mi?', 'a' => 'VUK mükerrer md. 320\'ye göre azalan bakiyeler yöntemini seçen mükellef normal yönteme geçebilir; henüz yok edilmemiş değer kalan amortisman süresine bölünerek eşit tutarlarla ayrılır. Normal yöntemle başlanan bir kıymet için azalan bakiyeler yöntemine geçilemez.'],
    ],
    // VUK mükerrer md. 315: azalan bakiyeler oranı normal oranın 2 katı, en fazla %50 (formül param.amortisman_azalan_azami_oran ile okur).
    'settings' => [
        ['amortisman_azalan_azami_oran', '50', 'Azalan bakiyeler amortisman oranının üst sınırı (%, VUK mük. 315)', 60],
    ],
];
