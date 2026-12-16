<?php
declare(strict_types=1);

return [
    'slug' => 'adat-hesaplama',
    'name' => 'Adat Hesaplama',
    'menu_label' => 'Adat (Cari Hesap Faizi)',
    'short_desc' => 'Cari hesaba faiz yürütülecekse yapıştırılan hareketlerden borç ve alacak adatları, net faiz, adat cetveli ve KDV\'li faiz faturası.',
    'keywords' => 'adat, cari hesap faizi, faiz faturası, adat cetveli, vade farkı faizi, gecikme faizi faturası, borç alacak faizi',
    'category' => 'faiz-ve-gecikme',
    'icon' => 'clock',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Cari hesaba faiz işletirken faiz doğrudan tutardan değil adattan hesaplanır: adat, cari hesaptaki bakiyenin hesapta kaldığı gün sayısıyla çarpımıdır. Hareketler Excel\'den yapıştırılabilir.',
    'content' => <<<'HTML'
<h2>Adat nedir, nasıl hesaplanır?</h2>
<p>Adat, bir cari hesapta bakiyenin tutarı ile o bakiyenin hesapta kaldığı gün sayısının çarpımıdır. Ortaklarla, grup şirketleriyle ya da vadesi belirlenmemiş ticari ilişkilerde cari hesap bakiyesine faiz yürütülecekse faiz doğrudan tutar üzerinden değil, adat üzerinden hesaplanır. Böylece her gün değişen bakiye, kaldığı süre kadar faize katılmış olur. Uygulamada bu işleme <strong>adatlandırma</strong>, hesap dökümüne de <strong>adat cetveli</strong> denir.</p>
<p>Araç hareketleri tarih sırasına dizer, her hareketten sonra oluşan bakiyeyi bulur ve bu bakiyenin bir sonraki harekete (son bakiye için kapanış tarihine) kadar kaç gün kaldığını sayar. Bakiye borç yönündeyse çarpım <strong>borç adatına</strong>, alacak yönündeyse <strong>alacak adatına</strong> yazılır. İki toplamın farkı net adattır.</p>

<h2>Gün sayımı kuralı</h2>
<p>Bir bakiyenin gün sayısı, iki tarih arasındaki takvim günü farkıdır: <strong>bakiyenin oluştuğu hareket günü sayılır, bir sonraki hareket günü sayılmaz</strong> (o gün yeni bakiyenin ilk günüdür). Son bakiye kapanış tarihine kadar, kapanış günü hariç sayılır. Örneğin 01.03 ile 31.03 arası 30 gündür. Kapanış gününü de faize katmak isterseniz kapanış tarihini bir gün ileri girin. Aynı gün birden fazla hareket varsa önceki bakiyeler 0 gün sayılır; yalnız günün son bakiyesi adat üretir.</p>

<h2>Formül</h2>
<ul>
<li><code>adat = bakiye × gün</code></li>
<li><code>net adat = Σ borç adatı − Σ alacak adatı</code></li>
<li><code>faiz = net adat × yıllık oran / (gün esası × 100)</code></li>
</ul>
<p>Gün esası 365 seçildiğinde payda 36.500, 360 seçildiğinde 36.000 olur; 365 esasında artık yıl da 365 gün sayılır. Net adat borç yönündeyse faizi hesabın borçlusu öder ve faturayı hesabı tutan taraf düzenler; alacak yönündeyse tersi geçerlidir. Fatura özetinde faiz kuruşa yuvarlanarak matrah alınır, KDV bu matrah üzerinden hesaplanır.</p>
<p>Aynı sonuç, her hareketin tutarını kapanış tarihine kalan günle çarpıp (borç artı, alacak eksi) toplayarak da bulunur. Bu yol adatı elle kontrol etmek için kullanılabilir.</p>

<h2>Örnek hesaplama</h2>
<p>Kapanış tarihi 31.03.2026, yıllık oran %36, gün esası 365 olan bir ortak cari hesabı:</p>
<table>
<thead><tr><th>Tarih</th><th>Borç</th><th>Alacak</th><th>Bakiye</th><th>Gün</th><th>Borç adatı</th><th>Alacak adatı</th></tr></thead>
<tbody>
<tr><td>01.01.2026</td><td>100.000</td><td></td><td>100.000 B</td><td>14</td><td>1.400.000</td><td></td></tr>
<tr><td>15.01.2026</td><td></td><td>40.000</td><td>60.000 B</td><td>26</td><td>1.560.000</td><td></td></tr>
<tr><td>10.02.2026</td><td>20.000</td><td></td><td>80.000 B</td><td>19</td><td>1.520.000</td><td></td></tr>
<tr><td>01.03.2026</td><td></td><td>100.000</td><td>20.000 A</td><td>30</td><td></td><td>600.000</td></tr>
<tr><td>Toplam</td><td>120.000</td><td>140.000</td><td>20.000 A</td><td>89</td><td>4.480.000</td><td>600.000</td></tr>
</tbody>
</table>
<p>Net adat 4.480.000 − 600.000 = 3.880.000 (borç). Faiz = 3.880.000 × 36 / 36.500 = <strong>3.826,85 TL</strong>. %20 KDV 765,37 TL, faiz faturası toplamı 4.592,22 TL olur. Aynı hareketler 360 gün esasıyla hesaplanırsa faiz 3.880.000 × 36 / 36.000 = 3.880,00 TL'dir.</p>

<h2>Listeyi yapıştırma</h2>
<ul>
<li>Her satırda önce tarih (GG.AA.YYYY ya da YYYY-AA-GG), sonra borç ve alacak tutarı bulunur. Excel'den kopyalanan sekmeli satırlar ve noktalı virgüllü satırlar tanınır.</li>
<li>Tek tutar sütunu kullanılıyorsa artı tutar borç, eksi tutar alacak sayılır.</li>
<li>Harf içeren hücreler açıklama olarak cetvele aktarılır. Bakiye ve yalnız rakamdan oluşan belge numarası sütunları kopyalanmamalıdır.</li>
<li>Devreden bakiye, ilk satıra devir tarihiyle borç ya da alacak olarak yazılır.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Ortaklar ve ilişkili kişilerle cari hesaplarda uygulanacak faiz oranı emsallere uygun olmalıdır (KVK md. 13, transfer fiyatlandırması; ortaklara borç verilmesinde örtülü kazanç değerlendirmesi). Araç oran önermez, girilen oranla hesaplar.</li>
<li>Faiz geliri için düzenlenen faturada KDV doğar; oran genellikle genel orandır. Faiz bir mal teslimine bağlı vade farkı niteliğindeyse teslimin oranı uygulanır (KDVK md. 24/c).</li>
<li>Bankaların kredili hesaplarındaki faiz hesabı farklı kurallara (valör günleri, BSMV, KKDF) tabi olabilir; bu araç ticari cari hesap adatı içindir.</li>
</ul>

<p>Tek bir geciken ödemeye faiz yürütülecekse cari hesap adatı yerine <a href="/araclar/vade-farki-hesaplama">vade farkı hesaplama</a> aracı daha pratiktir.</p>
<h2>Yasal dayanak</h2>
<p>Cari hesap sözleşmesi <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 89 ve devamında düzenlenir; ticari işlerde faiz oranının serbestçe kararlaştırılabileceği TTK md. 8'de yer alır. Faizin KDV matrahına dahil olması <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 24, ilişkili kişilerle işlemlerde emsal faiz <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 13 kapsamındadır.</p>
HTML,
    'faq' => [
        ['q' => 'Adat hesabında ilk gün ve son gün sayılır mı?', 'a' => 'Bu araçta bakiyenin oluştuğu gün sayılır, bir sonraki hareketin günü ve kapanış günü sayılmaz; gün sayısı iki tarih arasındaki takvim farkıdır. Kapanış gününü de katmak için kapanış tarihini bir gün ileri girebilirsiniz.'],
        ['q' => '365 ve 360 gün esası arasındaki fark nedir?', 'a' => 'Faiz, net adatın oranla çarpılıp 36.500 (365 esası) ya da 36.000 (360 esası) ile bölünmesiyle bulunur. 360 esası aynı oranda yaklaşık %1,4 daha yüksek faiz verir. Hangisinin kullanılacağı taraflar arasındaki sözleşmeye bağlıdır.'],
        ['q' => 'Borç ve alacak adatı neden ayrı toplanır?', 'a' => 'Bakiye dönem içinde borçtan alacağa geçebilir. Ayrı toplamlar hangi tarafın ne kadar süre finansman sağladığını gösterir; faiz iki toplamın farkı olan net adat üzerinden hesaplanır.'],
        ['q' => 'Faiz faturasını kim düzenler?', 'a' => 'Net adat borç yönündeyse faizi hesabın borçlusu öder ve faturayı alacaklı taraf (hesabı tutan) düzenler. Net adat alacak yönündeyse karşı taraf faiz faturası düzenler.'],
        ['q' => 'Excel listemde bakiye sütunu var, ne yapmalıyım?', 'a' => 'Yalnız tarih, borç ve alacak sütunlarını (isterseniz açıklamayı da) seçip yapıştırın. Tarihten sonra ikiden fazla tutar sütunu bulunan satırlar hata verir; bakiyeyi araç kendisi hesaplar.'],
    ],
];
