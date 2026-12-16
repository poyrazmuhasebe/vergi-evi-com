<?php
declare(strict_types=1);

return [
    'slug' => 'kira-geliri-vergisi-hesaplama',
    'name' => 'Kira Geliri Vergisi Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Kira geliri, yıl içinde fiilen tahsil edilen kiralar üzerinden vergilenir; konut istisnası, götürü ya da gerçek gider ve stopaj mahsubundan sonra kalan vergi iki taksitte ödenir. 2025 ve 2026 gelirleri ayrı ayrı seçilebilir.',
    'content' => <<<'HTML'
<h2>Kira geliri vergisi nasıl hesaplanır?</h2>
<p>Konut ya da işyeri kiraya verilerek elde edilen gelir, Gelir Vergisi Kanunu'na göre gayrimenkul sermaye iradıdır (GVK md. 70) ve tahsil esasına göre vergilendirilir: bir yılın geliri, o yıl içinde fiilen tahsil edilen kiralardır (GVK md. 72). Hesap dört adımda yapılır.</p>
<ol>
<li><strong>Konut istisnası:</strong> Konut kira gelirinin yıllık istisna tutarı kadarı vergiden istisnadır (GVK md. 21). İstisna yalnız konuta uygulanır, işyeri kirasına uygulanmaz ve birden fazla konut varsa toplam gelire bir kez uygulanır.</li>
<li><strong>Beyan kontrolü:</strong> İstisnayı aşan konut kirası her zaman beyan edilir. Stopaj kesilmeyen işyeri kirası, tevkifata ve istisnaya konu olmayan diğer menkul ve gayrimenkul sermaye iratlarıyla (ör. yurt dışından elde edilen faiz veya kâr payı) birlikte toplamı stopajsız gelirler için belirlenen sınırı aşmıyorsa beyan edilmez; başka bir gelir nedeniyle beyanname verilse bile beyannameye katılmaz (GVK md. 86/1-d). Toplam sınırı aşarsa bu gelirlerin tamamı beyana girer. Kiracının %20 stopaj kestiği işyeri kirası, brüt tutarı ile beyana dahil edilen diğer gelirlerin toplamı ücret dışı tarifenin ikinci dilim tutarını aşmıyorsa beyana katılmaz; stopaj nihai vergi olur (GVK md. 86/1-c).</li>
<li><strong>Gider indirimi:</strong> Götürü gider yönteminde istisna düşüldükten sonra kalan hasılatın %15'i, gerçek gider yönteminde belgeli giderlerin vergiye tabi hasılata isabet eden kısmı indirilir (GVK md. 74).</li>
<li><strong>Vergi ve mahsup:</strong> Safi irada ücret dışı gelirler tarifesi uygulanır (GVK md. 103); yıl içinde kesilen stopaj hesaplanan vergiden düşülür. Ödenecek vergi Mart ve Temmuz aylarında iki eşit taksitle ödenir.</li>
</ol>

<h2>2025 ve 2026 tutarları</h2>
<table>
<thead><tr><th>Tutar</th><th>2025 gelirleri</th><th>2026 gelirleri</th></tr></thead>
<tbody>
<tr><td>Konut kira istisnası</td><td>47.000 TL</td><td>58.000 TL</td></tr>
<tr><td>İstisnanın kalktığı gelir toplamı (ücret tarifesi 3. dilim)</td><td>1.200.000 TL</td><td>1.500.000 TL</td></tr>
<tr><td>Stopajlı işyeri kirası beyan sınırı (ücret dışı tarife 2. dilim)</td><td>330.000 TL</td><td>400.000 TL</td></tr>
<tr><td>Stopaj kesilmeyen kira gelirleri beyan sınırı</td><td>18.000 TL</td><td>22.000 TL</td></tr>
<tr><td>Taksit son günleri</td><td>31.03.2026 ve 31.07.2026</td><td>31.03.2027 ve 02.08.2027</td></tr>
</tbody>
</table>
<p>2026 gelirleri için 1.500.000 TL'lik istisna sınırı, kanundaki "ücret tarifesinin üçüncü dilim tutarı" ifadesinden türetilmiştir; araç bu sınırı ve beyan sınırlarını sabit yazmaz, seçilen yılın gelir vergisi tarifesinden okur. 31 Temmuz 2027 cumartesiye denk geldiği için ikinci taksit 2 Ağustos 2027 pazartesiye kayar.</p>

<h2>Formül</h2>
<ul>
<li>Vergiye tabi hasılat = Konut kirası − konut istisnası + beyana dahil işyeri kirası</li>
<li>Götürü gider = Vergiye tabi hasılat × %15</li>
<li>Gerçek gider (indirilebilir) = Toplam gider × Vergiye tabi hasılat ÷ Toplam hasılat</li>
<li>Matrah = Vergiye tabi hasılat − gider (+ beyana giren stopajsız menkul sermaye iradı ve diğer gelirler)</li>
<li>Ödenecek vergi = Tarifeye göre vergi − mahsup edilecek stopaj; iki eşit taksit</li>
</ul>

<h2>Örnek hesaplama (GİB rehberi)</h2>
<p>GİB'in 2025 gelirleri için hazırladığı kira geliri rehberindeki örnekte mükellef 432.000 TL konut ve 720.000 TL brüt işyeri kira geliri elde etmiş, işyeri kirasından 144.000 TL stopaj kesilmiştir. Başka geliri yoktur ve götürü gideri seçmiştir. Gelir toplamı 1.152.000 TL ile 1.200.000 TL'lik sınırın altında kaldığından konut istisnası uygulanır. İstisnayı aşan 385.000 TL konut kirası ile işyeri kirasının toplamı 330.000 TL'yi aştığından işyeri kirası da beyana girer.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Gayrisafi hasılat (720.000 + 432.000)</td><td>1.152.000,00 TL</td></tr>
<tr><td>Konut istisnası</td><td>−47.000,00 TL</td></tr>
<tr><td>Götürü gider (1.105.000 × %15)</td><td>−165.750,00 TL</td></tr>
<tr><td>Vergi matrahı</td><td>939.250,00 TL</td></tr>
<tr><td>Hesaplanan gelir vergisi</td><td>233.737,50 TL</td></tr>
<tr><td>Mahsup edilen stopaj</td><td>−144.000,00 TL</td></tr>
<tr><td><strong>Ödenecek gelir vergisi</strong></td><td><strong>89.737,50 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı rehberdeki gerçek gider örneğinde 420.000 TL konut kirası için 330.000 TL gider yapılmıştır. İstisnaya isabet eden kısım indirilemediğinden indirilebilir gider 330.000 × 373.000 ÷ 420.000 = 293.071,43 TL, matrah 79.928,57 TL ve vergi 11.989,29 TL olur. Araç her iki örneği de bu sonuçlarla hesaplar.</p>
<p>Birlikte gelir örneği (2025 gelirleri): 96.000 TL konut, 120.000 TL stopajlı ve 12.000 TL stopajsız işyeri kirası, götürü gider. İstisnayı aşan 49.000 TL konut kirası beyan edilir; götürü gider sonrası matrah 41.650 TL'dir. Stopaj kesilmeyen başka sermaye iradı olmadığından 12.000 TL'lik stopajsız kira 18.000 TL'yi aşmaz, beyana girmez ve stopajlı kira kontrolüne de eklenmez. Kontrol toplamı 120.000 + 49.000 = 169.000 TL, 330.000 TL'nin altında kaldığından stopajlı işyeri kirası da beyan dışında kalır.</p>
<p>2026 gelirleri için bir örnek: 300.000 TL konut ve 480.000 TL brüt işyeri kirası (96.000 TL stopaj), götürü gider. İstisna 58.000 TL, vergiye tabi hasılat 722.000 TL, götürü gider 108.300 TL, matrah 613.700 TL, hesaplanan vergi 128.199 TL; stopaj düşüldükten sonra 32.199 TL ödenir, taksitler 16.099,50 TL'dir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Ticari, zirai veya mesleki kazancını beyan etmek zorunda olanlar ile ücret, faiz, kâr payı ve kira gibi gelirlerinin gayrisafi toplamı ücret tarifesinin üçüncü dilimini aşanlar konut istisnasından yararlanamaz. Toplama beyan edilmeyen gelirler de girer.</li>
<li>Konut kirasını hiç ya da eksik beyan edenler istisnadan yararlanamaz; istisna için beyanın süresinde yapılması gerekir.</li>
<li>Gider yöntemi tüm taşınmazlar için birlikte seçilir. Götürü gideri seçen, iki yıl geçmeden gerçek gidere dönemez; hak kiralayanlar götürü gider kullanamaz.</li>
<li>7566 sayılı Kanun'la 2025 gelirlerinden itibaren konutlarda iktisapla ilgili borç faizi gerçek gider olarak indirilemez; işyerinde faiz indirimi sürer. Konutun iktisap bedelinin %5'ini beş yıl süreyle indirme imkânı ise bu değişiklikten önce de GVK md. 74/1-4'te bulunuyordu ve devam eder.</li>
<li>Konut ve işyeri kirası birlikte beyan edilip gerçek gider seçildiğinde araç giderleri toplam hasılata göre oranlar; işyerine özgü giderler de oranlamaya girdiğinden indirilebilir gider düşük çıkabilir. Ticari kazancı olan ve istisnadan yararlanamayan kişide küçük tutarlı konut kirasının beyan sınırı uygulaması tartışmalıdır; araç bu durumda konut kirasını beyana dahil eder ve not gösterir.</li>
<li>Beyana tabi diğer gelirlerin dahil edilmesi ve stopajsız gelirlerde beyan sınırı uygulaması kişisel duruma göre değişir. Araç bağış, eğitim, sağlık ve sigorta primi indirimlerini hesaplamaz. Beyanname öncesi sonucu mali müşavirinizle kontrol edin.</li>
</ul>
<p>İşyeri kirasının aylık stopajı için <a href="/araclar/kira-stopaji-hesaplama">Kira Stopajı Hesaplama</a>, matrahın dilim dilim vergisi için <a href="/araclar/gelir-vergisi-hesaplama">Gelir Vergisi Hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 21 (konut istisnası), 70 ve 72 (gayrimenkul sermaye iradı, tahsil esası), 74 (giderler), 86 (beyan sınırları), 94/5-a (%20 stopaj), 103 (tarife), 117 (taksitler).</li>
<li>329 ve 332 Seri No.lu Gelir Vergisi Genel Tebliğleri (2025 ve 2026 tutarları); 7566 sayılı Kanun md. 1 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">RG 19.12.2025</a>; konutlarda faizin gider olarak indirilmemesi, 2025 gelirlerinden itibaren).</li>
<li>Gelir İdaresi Başkanlığı, Kira Geliri Elde Eden Mükellefler İçin Vergi Rehberi (Şubat 2026).</li>
</ul>
<p>Son kontrol tarihi 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında konut kira istisnası ne kadar?', 'a' => '2026 yılında elde edilen konut kira gelirleri için istisna 58.000 TL, 2025 gelirleri için 47.000 TL\'dir. Yıllık konut kirası bu tutarı aşmıyorsa ve başka bir beyan zorunluluğu yoksa beyanname verilmez.'],
        ['q' => 'İşyeri kira gelirini beyan etmem gerekir mi?', 'a' => 'Kiracı %20 stopaj kesiyorsa ve işyeri kirasının brüt tutarı ile beyana tabi diğer gelirlerinizin toplamı 2026 için 400.000 TL\'yi (2025 için 330.000 TL) aşmıyorsa beyan gerekmez; stopaj nihai vergi olur. Sınır aşılırsa işyeri kirasının tamamı beyan edilir ve stopaj mahsup edilir. Stopaj kesilmeyen işyeri kirası ise stopaj kesilmeyen menkul sermaye iratlarıyla toplamı 2026 için 22.000 TL\'yi (2025 için 18.000 TL) aşmıyorsa, başka geliriniz için beyanname verseniz bile beyan edilmez.'],
        ['q' => 'Götürü gider mi gerçek gider mi daha avantajlı?', 'a' => 'Belgeli giderleriniz vergiye tabi hasılatın %15\'inden fazlaysa gerçek gider daha az vergi çıkarır. Gerçek giderde istisnaya isabet eden kısım indirilemez. Götürü gideri seçen iki yıl geçmeden gerçek gidere dönemez.'],
        ['q' => 'Maaşım varsa konut istisnasından yararlanabilir miyim?', 'a' => 'Ücret, faiz, kâr payı ve kira gelirlerinizin gayrisafi toplamı ücret tarifesinin üçüncü dilim tutarını (2025 için 1.200.000 TL, 2026 için 1.500.000 TL) aşmıyorsa yararlanabilirsiniz. Toplama beyan edilmeyen gelirler de dahildir.'],
        ['q' => 'Kira geliri vergisi ne zaman ödenir?', 'a' => 'Beyanname izleyen yılın Mart ayında verilir; vergi Mart ve Temmuz sonuna kadar iki eşit taksitte ödenir. 2026 gelirleri için son günler 31.03.2027 ve 02.08.2027\'dir.'],
        ['q' => 'Kesilen stopaj hesaplanan vergiden fazlaysa ne olur?', 'a' => 'İşyeri kirası beyana dahil edildiğinde kesilen stopajın hesaplanan vergiyi aşan kısmı, vergi dairesine başvurularak iade alınabilir veya diğer vergi borçlarına mahsup edilebilir.'],
    ],
    'settings' => [
        ['kirageliri_konut_istisna', '58000', 'Konut kira geliri istisnası (TL, GVK md. 21; gelir yılı)', 66],
        ['kirageliri_stopajsiz_sinir', '22000', 'Stopajsız kira geliri beyan sınırı (TL, GVK md. 86/1-d; gelir yılı)', 67],
        ['kira_goturu_gider_orani', '15', 'Kira gelirinde götürü gider oranı (%, GVK md. 74 son fıkra; kira geliri ve kâr dağıtımı araçları)', 68],
    ],
];
