<?php
declare(strict_types=1);

return [
    'slug' => 'is-gunu-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'İki tarih arasındaki takvim günlerinden hafta tatili, resmî tatiller ve dinî bayramlar çıkarılınca iş günü sayısı kalır. Cumartesi çalışılan işyerleri ve yarım gün arifeler için ayrı seçenek vardır.',
    'content' => <<<'HTML'
<h2>İş günü nasıl hesaplanır?</h2>
<p>İş günü sayısı, iki tarih arasındaki takvim günlerinden hafta tatili ve resmî tatil günleri çıkarılarak bulunur. Sözleşmelerde "iş günü" olarak belirlenen teslim ve ödeme süreleri, proje planları, puantaj ve fazla mesai kontrolleri ile kurum içi işlem sürelerinin takibinde bu sayıya ihtiyaç duyulur.</p>
<p>Araç başlangıç ve bitiş gününü sayıma dahil eder ve her günü sırayla şu kurallara göre değerlendirir:</p>
<ol>
<li>Pazar her zaman tatildir. Cumartesi, "Cumartesi iş günü sayılsın" seçeneği işaretliyse iş günü, değilse tatil kabul edilir.</li>
<li>Hafta içine denk gelen tam gün resmî tatil iş gününden düşülür. Hafta sonuna denk gelen tatil ayrıca düşülmez.</li>
<li>Ramazan ve Kurban Bayramı arifeleri ile 28 Ekim, öğleden sonra tatil olduğu için yarım iş günü (0,5) sayılır. Seçenek kaldırılırsa bu günler tam iş günü sayılır.</li>
</ol>

<h2>Hangi günler resmî tatildir?</h2>
<table>
<thead><tr><th>Tatil</th><th>Tarih</th><th>Süre</th></tr></thead>
<tbody>
<tr><td>Yılbaşı</td><td>1 Ocak</td><td>1 gün</td></tr>
<tr><td>Ulusal Egemenlik ve Çocuk Bayramı</td><td>23 Nisan</td><td>1 gün</td></tr>
<tr><td>Emek ve Dayanışma Günü</td><td>1 Mayıs</td><td>1 gün</td></tr>
<tr><td>Atatürk'ü Anma, Gençlik ve Spor Bayramı</td><td>19 Mayıs</td><td>1 gün</td></tr>
<tr><td>Demokrasi ve Millî Birlik Günü</td><td>15 Temmuz</td><td>1 gün</td></tr>
<tr><td>Zafer Bayramı</td><td>30 Ağustos</td><td>1 gün</td></tr>
<tr><td>Cumhuriyet Bayramı</td><td>28 Ekim öğleden sonra, 29 Ekim</td><td>1,5 gün</td></tr>
<tr><td>Ramazan Bayramı</td><td>2026: 20–22 Mart · 2027: 9–11 Mart (arifeler 19 Mart 2026, 8 Mart 2027)</td><td>Arife yarım + 3 gün</td></tr>
<tr><td>Kurban Bayramı</td><td>2026: 27–30 Mayıs · 2027: 16–19 Mayıs (arifeler 26 Mayıs 2026, 15 Mayıs 2027)</td><td>Arife yarım + 4 gün</td></tr>
</tbody>
</table>
<p>Sabit tarihli tatiller her yıl için otomatik üretilir. Dinî bayramlar ay takvimine göre her yıl yaklaşık 11 gün öne kaydığından tarihleri yıllık parametre olarak tutulur. Bayram tarihleri tanımlı olmayan bir yıl aralığa girerse araç uyarı verir ve o yıl için yalnızca sabit tatilleri düşer. Bayram tarihleri Diyanet İşleri Başkanlığının resmî Dinî Günler takviminden (vakithesaplama.diyanet.gov.tr) alınmıştır; son kontrol tarihi 05.12.2026. Araçta {{bayram_yillari}} yıllarının bayram tarihleri tanımlıdır; sonraki yıllar Diyanet takvimi yayımlandığında eklenir.</p>

<h2>Örnek hesaplama</h2>
<p>01.05.2026 – 31.05.2026 aralığı, Cumartesi tatil, resmî tatiller düşülüyor ve arife yarım gün sayılıyor:</p>
<ul>
<li>Takvim günü 31; hafta sonu 10 gün (5 Cumartesi, 5 Pazar); hafta içi gün 21.</li>
<li>Hafta içine denk gelen tam gün tatiller: 1 Mayıs (Cuma), 19 Mayıs (Salı), Kurban Bayramı 27, 28 ve 29 Mayıs (Çarşamba–Cuma) = 5 gün. 30 Mayıs Cumartesi olduğu için ayrıca düşülmez.</li>
<li>Kurban Bayramı arifesi 26 Mayıs (Salı) yarım gün: 0,5.</li>
<li>İş günü = 21 − 5 − 0,5 = <strong>15,5 gün</strong>.</li>
</ul>
<p>Aynı ay Cumartesi çalışılan bir işyeri için 19,5 gün çıkar (30 Mayıs Cumartesi de tatil olarak düşülür). 2026 yılının tamamında Cumartesi tatil olan bir işyerinde iş günü sayısı 249,5'tir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Bayram tatillerinin hafta içi günlerle birleştirilmesi için verilen idari izinler resmî tatil değildir; kamu kurumları için Cumhurbaşkanlığı genelgesiyle ilan edilir ve özel sektörde işvereni bağlamaz. Bu günleri araç düşmez.</li>
<li>Yasal sürelerde (vergi beyannamesi, itiraz, dava açma) sürenin son günü tatile denk gelirse süre ilk iş gününe uzar; bu kural iş günü sayımından farklıdır ve ilgili mevzuatına göre ayrıca kontrol edilmelidir.</li>
<li>İşyerinizde Cumartesi yarım gün çalışılıyorsa sonucu yorumlarken bunu dikkate alın; araç Cumartesiyi ya tam iş günü ya da tatil sayar.</li>
<li>Arife günlerinin yarım gün olması resmî daireler için geçerlidir. Özel sektörde arife günü öğleden sonra çalışma iş sözleşmesine ve işyeri uygulamasına bağlıdır.</li>
</ul>

<p>Hafta sonları ve tatiller dahil takvim günü farkı için <a href="/araclar/gun-hesaplama">gün hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun</a> (md. 1 ve 2; 15 Temmuz, <a href="https://www.resmigazete.gov.tr/eskiler/2016/10/20161029.htm">29.10.2016 tarihli ve 29872 sayılı Resmî Gazete</a>'de yayımlanıp aynı gün yürürlüğe giren 6752 sayılı Kanunun 2. maddesiyle eklenmiştir; araç bu nedenle 15 Temmuz'u 2017 ve sonraki yıllarda tatil sayar. Kaynak ve kontrol tarihi 22.11.2026: Resmî Gazete / alomaliye.com kanun metni), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 44 (genel tatil ücreti) ve md. 46 (hafta tatili). Dinî bayram tarihleri: Diyanet İşleri Başkanlığı Hicrî takvimi.</p>
HTML,
    'faq' => [
        ['q' => 'Başlangıç ve bitiş günü sayıma dahil mi?', 'a' => 'Evet. 1 Mayıs ile 31 Mayıs arası sorgulandığında her iki gün de değerlendirilir; takvim günü 31 olarak sayılır.'],
        ['q' => 'Arife günü iş günü sayılır mı?', 'a' => 'Ramazan ve Kurban Bayramı arifeleri ile 28 Ekim, öğleden sonra resmî tatildir. Araç bu günleri varsayılan olarak yarım iş günü (0,5) sayar. Seçeneği kaldırırsanız tam iş günü sayılır.'],
        ['q' => 'Hafta sonuna denk gelen bayram iş gününden düşülür mü?', 'a' => 'Hayır. Zaten çalışılmayan bir güne denk gelen tatil iş günü sayısını değiştirmez. Cumartesi iş günü seçeneği açıksa Cumartesiye denk gelen tatil düşülür.'],
        ['q' => '2026 yılında kaç iş günü var?', 'a' => 'Cumartesi ve Pazar tatil olan bir işyerinde, resmî tatiller düşülüp arifeler yarım gün sayıldığında 2026 yılında 249,5 iş günü vardır. Cumartesi çalışılıyorsa bu sayı 299,5 olur.'],
        ['q' => 'Bayramlara eklenen idari izin günleri düşülüyor mu?', 'a' => 'Hayır. İdari izin resmî tatil değildir ve yalnızca kamu kurumları için ilan edilir. Bu günleri iş günü sayısından elle düşmeniz gerekir.'],
    ],
    'settings' => [
        ['isgunu_dini_bayramlar', '{"2024":{"ramazan":"2024-04-10","kurban":"2024-06-16"},"2025":{"ramazan":"2025-03-30","kurban":"2025-06-06"},"2026":{"ramazan":"2026-03-20","kurban":"2026-05-27"},"2027":{"ramazan":"2027-03-09","kurban":"2027-05-16"},"2028":{"ramazan":"2028-02-26","kurban":"2028-05-05"},"2029":{"ramazan":"2029-02-14","kurban":"2029-04-24"},"2030":{"ramazan":"2030-02-04","kurban":"2030-04-13"}}',
            'İş günü: dinî bayramların 1. günleri (JSON, yıl → ramazan/kurban; arife önceki gün, Ramazan 3, Kurban 4 gün)', 60],
    ],
];
