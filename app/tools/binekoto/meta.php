<?php
declare(strict_types=1);

return [
    'slug' => 'binek-oto-gider-kisitlamasi-hesaplama',
    'name' => 'Binek Oto Gider Kısıtlaması Hesaplama',
    'menu_label' => 'Binek Oto Gider Kısıtlaması',
    'short_desc' => 'Şirket aracı binek otomobilse kira, ÖTV-KDV, amortisman ve cari giderlerde gider yazılabilen tutar ve KKEG, 2020–2026 sınırlarıyla.',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'calc',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'İşte kullanılan binek otomobilin giderleri kazançtan tamamen indirilemez: kira, ÖTV ve KDV, amortisman ve cari giderlerde yıllık sınırlar ve %70 kuralı uygulanır, aşan kısım kanunen kabul edilmeyen gider (KKEG) olur.',
    'content' => <<<'HTML'
<h2>Binek otomobil gider kısıtlaması nedir?</h2>
<p>Ticari kazanç ve serbest meslek kazancı sahipleri ile kurumlar, işte kullandıkları binek otomobillerin giderlerini kazançlarından tamamen indiremez. Gelir Vergisi Kanunu'nun 40. maddesinin birinci fıkrasının (1), (5) ve (7) numaralı bentleri ile 68. maddesinin birinci fıkrasının (4) ve (5) numaralı bentleri 1 Ocak 2020'den itibaren dört ayrı sınır getirir: kiralanan araçta aylık kira sınırı, satın almada ödenen ÖTV ve KDV için gider yazma sınırı, amortismana esas tutar sınırı ve cari giderlerde %70 kuralı. Kurumlar vergisi mükellefleri de aynı hükümlere tabidir.</p>
<p>Binek otomobil, Gümrük Tarife Cetvelinin 87.03 pozisyonundaki taşıtlardır; esas olarak insan taşımak için üretilmiş, hem insan hem eşya taşıyabilen çok amaçlı araçlar da kapsama girer. Ambulans, cenaze arabası, para arabası gibi özel amaçlı taşıtlar kapsam dışıdır. Kamyonet ve hafif ticari araçlar (87.04) bu kısıtlamaya tabi değildir.</p>

<h2>Yıllara göre sınırlar</h2>
<table>
<thead><tr><th>Sınır</th><th>2020</th><th>2021</th><th>2022</th><th>2023</th><th>2024</th><th>2025</th><th>2026</th></tr></thead>
<tbody>
<tr><td>Aylık kira (KDV hariç, araç başına)</td><td>5.500</td><td>6.000</td><td>8.000</td><td>17.000</td><td>26.000</td><td>37.000</td><td>46.000</td></tr>
<tr><td>ÖTV + KDV gider yazma sınırı</td><td>140.000</td><td>150.000</td><td>200.000</td><td>440.000</td><td>690.000</td><td>990.000</td><td>1.200.000</td></tr>
<tr><td>Amortisman sınırı (ÖTV ve KDV hariç bedel)</td><td>160.000</td><td>170.000</td><td>230.000</td><td>500.000</td><td>790.000</td><td>1.100.000</td><td>1.380.000</td></tr>
<tr><td>Amortisman sınırı (vergiler maliyete eklenmiş ya da ikinci el)</td><td>300.000</td><td>320.000</td><td>430.000</td><td>950.000</td><td>1.500.000</td><td>2.100.000</td><td>2.600.000</td></tr>
</tbody>
</table>
<p>Tutarlar TL'dir; her yıl yeniden değerleme oranında artırılarak Gelir Vergisi Genel Tebliğiyle ilan edilir (2020: 310, 2021: 313, 2022: 317, 2023: 323, 2024: 324, 2025: 329, 2026: 332 Seri No.lu tebliğler; 2020 kira sınırı doğrudan Kanun metnindeki 5.500 TL'dir). Kira sınırında kiranın ait olduğu yılın tutarı, ÖTV-KDV ve amortisman sınırında ise aracın <strong>edinildiği yılın</strong> tutarı uygulanır. 2025'te alınan bir aracın amortismanı sonraki yıllarda da 2025 sınırıyla hesaplanır; bu yüzden araçta hesap dönemi, faydalı ömrün sonuna kadar sonraki yıllar için de seçilebilir. Sınırı henüz ilan edilmemiş bir yılda yalnız amortisman ve cari giderler hesaplanır.</p>

<h2>Kiralama gideri</h2>
<p>Gider yazılabilir kira = en fazla aylık sınır × ay sayısı. Sınırı aşan kira kanunen kabul edilmeyen gider (KKEG) olur; aşan kısma ait KDV hesaplanan KDV'den indirilemez ve o da KKEG'e eklenir. %70 kuralı kira bedeline uygulanmaz.</p>
<p><strong>Örnek (GİB rehberi, Örnek 1):</strong> Temmuz 2025'te aylık KDV hariç 42.000 TL'ye kiralanan araç için gider yazılabilir kira 37.000 TL, indirilebilir KDV 7.400 TL'dir (37.000 × %20). Aşan 5.000 TL'nin 1.000 TL'lik KDV'si indirilemez; KKEG 5.000 + 1.000 = <strong>6.000 TL</strong> olur.</p>
<p><strong>2026 örneği:</strong> Aylık 55.000 TL'ye 12 ay kiralanan araçta gider yazılabilir kira 46.000 × 12 = 552.000 TL, sınırı aşan kira 108.000 TL, indirilemeyen KDV 21.600 TL ve KKEG 129.600 TL'dir.</p>
<p><strong>Günlük kiralama:</strong> Sınır, aylık tutarın kiralamanın yapıldığı ayın gün sayısına bölünmesiyle bulunur. Nisan 2025'te günlüğü 10.000 TL'den 20 gün kiralanan araçta günlük sınır 37.000 ÷ 30 = 1.233,33 TL, gider yazılabilir tutar 24.666,66 TL, KKEG 175.333,34 TL'dir (rehber Örnek 5). Araç bu tutarı kuruşa aşağı yuvarlar.</p>
<p>Banka ve sigorta şirketi gibi KDV'yi indiremeyen işletmelerde sınır KDV dahil bedele uygulanır: KDV dahil aylık 60.000 TL kiranın 37.000 TL'si gider, 23.000 TL'si KKEG'dir (Örnek 2). Bunun için "KDV'yi indiremiyorum" seçeneğini işaretleyin.</p>

<h2>ÖTV ve KDV</h2>
<p>Binek otomobil alımında ödenen KDV indirilemez (KDV Kanunu md. 30/b). Mükellef ÖTV ve KDV'yi araç maliyetine ekleyebilir ya da gider yazabilir. Gider yazarsa edinim yılı sınırına kadar olan kısım gider, aşan kısım KKEG'dir. Örnek 7'de 1.000.000 TL'lik araç için 800.000 TL ÖTV ve 360.000 TL KDV ödenmiş, toplam 1.160.000 TL'nin 990.000 TL'si gider, 170.000 TL'si KKEG olmuştur.</p>

<h2>Amortisman</h2>
<p>Binek otomobilin faydalı ömrü 5 yıldır (normal oran %20). Gider yazılabilir amortisman, sınır tutar üzerinden ayrılan amortismandır; %70 kuralı amortismana uygulanmaz. Ayrılan amortisman ile gider yazılabilir amortisman arasındaki fark KKEG'dir. Binek otomobillerde ilk yıl kıst amortisman zorunludur (VUK md. 320): edinim ayı dahil kalan ay kadar amortisman ayrılır, ilk yıl ayrılamayan kısım faydalı ömrün son yılında gider yazılır.</p>
<p><strong>Örnek (rehber Örnek 9):</strong> 14.06.2025'te vergiler dahil 2.600.000 TL'ye alınan, ÖTV ve KDV'si maliyete eklenen araçta sınır 2.100.000 TL'dir.</p>
<table>
<thead><tr><th>Yıl</th><th>Ayrılan amortisman</th><th>Gider yazılabilir</th><th>KKEG</th></tr></thead>
<tbody>
<tr><td>2025 (7 ay)</td><td>303.333,33</td><td>245.000,00</td><td>58.333,33</td></tr>
<tr><td>2026–2028 (her yıl)</td><td>520.000,00</td><td>420.000,00</td><td>100.000,00</td></tr>
<tr><td>2029</td><td>736.666,67</td><td>595.000,00</td><td>141.666,67</td></tr>
</tbody>
</table>
<p>2029'daki 595.000 TL, o yılın 420.000 TL'si ile ilk yıl ayrılamayan 175.000 TL'nin toplamıdır.</p>
<p><strong>2026 örneği:</strong> Mart 2026'da ÖTV ve KDV hariç 1.800.000 TL'ye alınan, vergileri gider yazılan araçta amortisman sınırı 1.380.000 TL'dir. 10 aylık ilk yıl amortismanı 300.000 TL, bunun 230.000 TL'si gider, 70.000 TL'si KKEG'dir.</p>

<h2>Cari giderler</h2>
<p>Yakıt, bakım-onarım, sigorta ve kasko, otopark, köprü ve otoyol geçişleri ve gider yazılan kredi faizi gibi giderlerin en fazla %70'i indirilebilir; %30'u KKEG'dir. Motorlu taşıtlar vergisi binek otomobillerde hiç gider yazılamaz (197 sayılı Kanun md. 14). Rehberin Örnek 8'inde iki aracın 716.000 TL'lik giderinden 30.000 TL MTV tamamen, kalan 686.000 TL'nin %30'u olan 205.800 TL KKEG'e alınmış; 480.200 TL gider, 235.800 TL KKEG bulunmuştur.</p>
<p><strong>KDV:</strong> Gelir ve kurumlar vergisi matrahının tespitinde indirimi kabul edilmeyen giderlere ait KDV indirilemez (KDV Kanunu md. 30/d). Cari giderlerin KKEG olan %30'una isabet eden KDV de bu nedenle indirim konusu yapılamaz ve gider olarak da yazılamaz. Örneğin KDV hariç 10.000 TL'lik yakıtın 3.000 TL'si KKEG ise, 600 TL'lik KDV'si (%20) indirilemez. Araç cari giderleri KDV hariç tutarlarla hesaplar.</p>

<h2>Kısıtlama uygulanmayanlar</h2>
<p>Faaliyeti kısmen veya tamamen binek otomobil kiralamak ya da çeşitli şekillerde işletmek olanların bu amaçla kullandıkları araçlarda (rent a car, taksi, sürücü kursu gibi) Gelir Vergisi Kanunu'ndaki kira, ÖTV-KDV, amortisman ve %70 kısıtlamaları uygulanmaz; kıst amortisman da yoktur. Bu durumda araçtaki ilgili seçeneği işaretleyin. Bu araçlarda alışta ödenen KDV indirilebileceği için KDV alanını boş bırakın.</p>
<p>Motorlu taşıtlar vergisi bu istisnanın dışındadır. 197 sayılı Kanun'un 14. maddesine göre MTV gider yazılamaz; tek istisna, taşıt kiralama işiyle uğraşan işletmelerin kiraya verdikleri araçlardır. Taksi, sürücü kursu gibi kısıtlama dışı faaliyetlerde MTV yine KKEG'dir. Kiraya verilen araç için "Araç kiralama işinde kiraya veriliyor (rent a car)" seçeneğini işaretleyin; araç yalnız bu durumda MTV'yi gider yazar.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Serbest meslek kazancında KKEG kavramı yoktur; sınırı aşan tutar hiç gider yazılmaz. Peşin ödenen yıllık kirada ödeme yılının sınırı uygulanır (Örnek 6: 37.000 × 12 = 444.000 TL).</li>
<li>Birden fazla yıla yayılan kiralamada her takvim yılına isabet eden kira için o yılın sınırı uygulanır (Örnek 4). Her yılı ayrı hesaplayın.</li>
<li>Finansal kiralamada aylık kira sınırı uygulanmaz; araç "Haklar" hesabında izlenir ve amortisman sınırı uygulanır.</li>
<li>Aktife alındığı yıla ait kredi faizi maliyete eklenir; sonraki yıllarda gider yazılan faiz %70 kuralına tabidir.</li>
<li>Sınırlar araç başınadır; birden fazla araçta her biri için ayrı hesaplanır.</li>
</ul>

<p>Aracın yıllık amortisman tutarını <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> aracıyla bulup buradaki sınırla karşılaştırabilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 40/1 bent 1, 5 ve 7; md. 68/1 bent 4 ve 5 (7194 sayılı Kanunla); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 6</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 30/b ve 30/d; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 320; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=197&amp;MevzuatTur=1&amp;MevzuatTertip=5">197 sayılı Motorlu Taşıtlar Vergisi Kanunu</a> md. 14</li>
<li>311 Seri No.lu Gelir Vergisi Genel Tebliği; yıllık tutarlar için 310 (<a href="https://www.resmigazete.gov.tr/eskiler/2019/12/20191227.htm">RG 27.12.2019/30991</a> 2. mük.), 313 (<a href="https://www.resmigazete.gov.tr/eskiler/2020/12/20201229.htm">RG 29.12.2020/31349</a> mük.), 317 (<a href="https://www.resmigazete.gov.tr/eskiler/2021/12/20211221.htm">RG 21.12.2021/31696</a>), 323, 324, 329 ve 332 Seri No.lu Gelir Vergisi Genel Tebliğleri</li>
<li>Gelir İdaresi Başkanlığı, Binek Otomobillerin Giderleri ve Amortismanlarının Vergi Matrahından İndirilmesi rehberi, Yayın No: 566, Temmuz 2025</li>
</ul>
<p>Son kontrol: 23.11.2026. Sınırlar Site Ayarları'ndaki yıllık tablodan okunur; yeni yıl tutarı ilan edildiğinde tabloya eklenir.</p>
HTML,
    'faq' => [
        ['q' => 'Binek otomobil kira sınırı 2026\'da ne kadar?', 'a' => '2026 yılında kiralanan binek otomobillerin her biri için aylık KDV hariç 46.000 TL\'ye kadar olan kira gider yazılabilir (332 Seri No.lu GV Genel Tebliği). 2025\'te bu tutar 37.000 TL idi. Aşan kısım ve bu kısmın KDV\'si kanunen kabul edilmeyen giderdir.'],
        ['q' => 'Kira bedeline %70 kuralı uygulanır mı?', 'a' => 'Hayır. Kira için yalnız aylık sınır uygulanır; sınıra kadar olan kira tamamen gider yazılır. %70 kuralı yakıt, bakım, sigorta, otopark, köprü-otoyol ve kredi faizi gibi cari giderlere uygulanır.'],
        ['q' => 'Amortismanın da yalnız %70\'i mi gider yazılır?', 'a' => 'Hayır. Amortismanda %70 kuralı uygulanmaz; sınır tutar üzerinden ayrılan amortismanın tamamı gider yazılır. GİB rehberindeki örnekte 2.100.000 TL sınır üzerinden %20 oranla yıllık 420.000 TL amortisman gider yazılmıştır.'],
        ['q' => 'Önceki yıl aldığım aracın amortismanında hangi yılın sınırı uygulanır?', 'a' => 'Aracın edinildiği yılın sınırı uygulanır ve faydalı ömür boyunca değişmez. 2025\'te alınan araç için 2026 ve sonraki yıllarda da 2025 sınırları (1.100.000 TL veya 2.100.000 TL) kullanılır.'],
        ['q' => 'Motorlu taşıtlar vergisi gider yazılabilir mi?', 'a' => 'Binek otomobiller için ödenen MTV gelir ve kurumlar vergisi matrahının tespitinde gider kabul edilmez; tamamı KKEG\'dir (197 sayılı Kanun md. 14). Tek istisna, taşıt kiralama işiyle uğraşan işletmelerin kiraya verdikleri araçlardır. Taksi veya sürücü kursu gibi diğer kısıtlama dışı faaliyetlerde kullanılan araçların MTV\'si yine KKEG\'dir.'],
        ['q' => 'Günlük araç kiralamada sınır nasıl hesaplanır?', 'a' => 'Aylık sınır, kiralamanın yapıldığı ayın gün sayısına bölünür ve kiralanan gün sayısıyla çarpılır. 2026 Nisan ayında 10 günlük kiralamada sınır 46.000 ÷ 30 × 10 = 15.333,33 TL\'dir.'],
    ],
    'settings' => [
        ['binekoto_sinirlar', require __DIR__ . '/sinirlar.php', 'Binek oto sınırları (JSON): "yıl": {"kira": aylık kira, "otvkdv": ÖTV+KDV gider sınırı, "amort": amortisman sınırı, "amortVergili": vergiler maliyette/ikinci el amortisman sınırı}. Yeni yıl: son satıra virgül koyup ekleyin.', 70],
        ['binekoto_gider_orani', '70', 'Binek otomobil cari giderlerinde gider yazılabilecek oran (%, GVK 40/1-5)', 70],
    ],
];
