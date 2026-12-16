<?php
declare(strict_types=1);

return [
    'slug' => 'ortalama-vade-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Ortalama vade, birden çok çek ya da senedin tek bir tarihte ödenmiş sayılması hâlinde eşdeğer olan tarihtir ve basit bir tarih ortalaması değildir: büyük tutarlı evrakın vadesi sonucu daha çok etkiler.',
    'content' => <<<'HTML'
<h2>Ortalama vade nasıl hesaplanır?</h2>
<p>Ortalama vade, farklı tarihlerde ödenecek birden fazla çek, senet ya da fatura alacağının tek bir tarihte ödenmiş sayılması halinde hangi tarihin eşdeğer olacağını gösterir. Basit bir tarih ortalaması değildir; her evrakın vadesi <strong>tutarıyla ağırlıklandırılır</strong>. Büyük tutarlı bir çekin vadesi, küçük tutarlı bir senedin vadesine göre sonucu daha çok etkiler.</p>
<p>Ticari hayatta ortalama vade; müşteriden alınan çek portföyünün ne zaman nakde döneceğini görmek, tedarikçiye verilecek çeklerin ortalama vadesini pazarlıkta kullanmak, vade farkı faturası düzenlemek ve cari hesap mutabakatı yapmak için hesaplanır.</p>

<h2>Formül</h2>
<ol>
<li>Her evrak için gün sayısı bulunur: <code>gün = vade tarihi − baz tarih</code> (takvim günü).</li>
<li>Her evrakın tutarı gün sayısıyla çarpılır: <code>tutar × gün</code>.</li>
<li>Çarpımların toplamı tutarların toplamına bölünür: <code>ortalama gün = Σ (tutar × gün) / Σ tutar</code>.</li>
<li>Ortalama vade tarihi = baz tarih + ortalama gün. Araç küsuratlı günü en yakın tam güne yuvarlar; yarım gün yukarı yuvarlanır.</li>
</ol>
<p>Baz tarih olarak genellikle bugünün tarihi, çeklerin alındığı ya da ciro edildiği tarih kullanılır. Baz tarih değiştiğinde "kaç gün" sonucu değişir, ancak ortalama vade tarihi (yuvarlama farkı dışında) aynı kalır. Vadesi baz tarihten önce olan evraklar eksi gün olarak hesaba girer.</p>

<h2>Örnek hesaplama</h2>
<p>Baz tarih 01.12.2026 olan üç çek:</p>
<table>
<thead><tr><th>Evrak</th><th>Vade</th><th>Tutar</th><th>Gün</th><th>Tutar × gün</th></tr></thead>
<tbody>
<tr><td>1. çek</td><td>31.12.2026</td><td>10.000,00</td><td>30</td><td>300.000</td></tr>
<tr><td>2. çek</td><td>15.02.2027</td><td>25.000,00</td><td>76</td><td>1.900.000</td></tr>
<tr><td>3. çek</td><td>31.03.2027</td><td>15.000,00</td><td>120</td><td>1.800.000</td></tr>
<tr><td><strong>Toplam</strong></td><td></td><td><strong>50.000,00</strong></td><td></td><td><strong>4.000.000</strong></td></tr>
</tbody>
</table>
<p>Ortalama gün = 4.000.000 / 50.000 = <strong>80 gün</strong>. Ortalama vade tarihi 01.12.2026 + 80 gün = <strong>19.02.2027</strong>. Aynı çekler için baz tarih 15.11.2026 alınsaydı her çekin gün sayısı 16 gün artar, ortalama 96 gün çıkar ve tarih yine 19.02.2027 olurdu.</p>
<p>Basit tarih ortalaması alınsaydı (30 + 76 + 120) / 3 = 75,33 gün bulunurdu. Fark, 25.000 TL'lik çekin sonuca daha fazla ağırlık vermesinden kaynaklanır.</p>

<h2>Vadesi geçmiş evrak içeren örnek</h2>
<p>Baz tarih yine 01.12.2026 olsun. Portföyde vadesi 21.11.2026 olan ve henüz tahsil edilmemiş 20.000 TL'lik bir senet ile vadesi 30.01.2027 olan 30.000 TL'lik bir çek bulunuyor. Senet baz tarihten 10 gün önce vadelendiği için −10 gün olarak hesaba girer:</p>
<ul>
<li>Senet: 20.000 × (−10) = −200.000</li>
<li>Çek: 30.000 × 60 = 1.800.000</li>
<li>Ortalama gün = (−200.000 + 1.800.000) / 50.000 = <strong>32 gün</strong>, ortalama vade tarihi <strong>02.01.2027</strong></li>
</ul>
<p>Geçmiş vadeli senet listeden çıkarılsaydı ortalama vade doğrudan çekin vadesi olan 30.01.2027'ye kayardı. Bu nedenle tahsil edilmemiş ama vadesi geçmiş evrakları listede bırakmak, alacağın gerçek bekleme süresini daha doğru gösterir.</p>

<h2>Ortalama vadeden vade farkına</h2>
<p>Ortalama gün sayısı bulunduktan sonra vade farkı, taraflarca anlaşılan oranla ayrıca hesaplanır. İlk örnekteki 50.000 TL'lik çekler için aylık %3 vade farkı üzerinde anlaşıldığını varsayalım (oran örnek amaçlıdır, mevzuatla belirlenmez):</p>
<ul>
<li>Vade farkı = 50.000 × 0,03 × 80 / 30 = <strong>4.000,00 TL</strong></li>
<li>Asıl teslim %20 KDV oranına tabiyse vade farkı faturasının KDV'si = 4.000 × 0,20 = <strong>800,00 TL</strong></li>
</ul>
<p>Vade farkına, bağlı olduğu asıl teslim veya hizmetin KDV oranı uygulanır. KDV tutarını farklı oranlarla denemek için <a href="/araclar/kdv-hesaplama">KDV Hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Gün sayısı takvim günüdür; hafta sonu ve resmî tatiller düşülmez. Vadesi tatile denk gelen çekin ödemesi ilk iş gününe kayar; bu fark hesaba katılmak isteniyorsa vade tarihini ilk iş günü olarak girin.</li>
<li>Para birimleri karıştırılmamalıdır. Döviz cinsinden çekleri ya ayrı hesaplayın ya da aynı kurdan TL'ye çevirerek girin.</li>
<li>Ortalama vade, vade farkı ya da iskonto hesabının girdisidir; faizin kendisi değildir. Vade farkı için ortalama gün sayısı ile anlaşılan faiz oranı ayrıca uygulanır.</li>
<li>Kısmen tahsil edilmiş evraklarda kalan tutarı girin. Karşılıksız çıkan veya iade edilen evraklar listeden çıkarılmalıdır.</li>
<li>Bir satırda tutar veya vade eksikse araç hangi satır olduğunu belirterek uyarır; tamamen boş satırlar dikkate alınmaz.</li>
<li>Uygulamada ileri tarihli çeklerin üzerindeki düzenleme tarihi vade olarak kabul edilir. Çekin bankaya ibraz süreleri Türk Ticaret Kanunu md. 796'da düzenlenmiştir; ibraz süresini kaçırmak, cirantalara başvuru hakkını etkileyebilir.</li>
</ul>

<h2>İlgili hesaplamalar</h2>
<p>Vadeye kalan süreyi takvim günü yerine iş günü olarak görmek isterseniz <a href="/araclar/is-gunu-hesaplama">İş Günü Hesaplama</a> aracını, çek veya senet üzerine yazılacak tutarın yazıyla karşılığı için <a href="/araclar/tutari-yaziya-cevirme">Tutarı Yazıya Çevirme</a> aracını kullanabilirsiniz.</p>

<h2>Yasal dayanak</h2>
<p>Ortalama vade bir ticari hesaplama yöntemidir ve oranı mevzuatla belirlenmez. Çek ve senetlerin vade ve ibraz kuralları <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a>'nun kambiyo senetlerine ilişkin hükümlerinde (bono md. 776 vd., çek md. 780 vd., çekin ibraz süreleri md. 796) düzenlenir. Vade farkı faturası düzenlendiğinde <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 24/c uyarınca vade farkı KDV matrahına dahil edilir. Kaynak ve kontrol tarihi 22.11.2026: mevzuat.gov.tr (6102 sayılı TTK md. 776 bono unsurları, md. 780 çek unsurları, md. 796 ibraz süreleri; 3065 sayılı KDVK md. 24).</p>
HTML,
    'faq' => [
        ['q' => 'Ortalama vade ile basit tarih ortalaması arasındaki fark nedir?', 'a' => 'Basit ortalama her evrakın vadesine eşit ağırlık verir. Ortalama vade ise tutarları dikkate alır; 25.000 TL\'lik çekin vadesi 10.000 TL\'lik çekin vadesinden daha etkili olur. Ticari uygulamada kullanılan yöntem ağırlıklı ortalamadır.'],
        ['q' => 'Baz tarih neden önemli?', 'a' => 'Baz tarih, gün sayılarının hangi tarihten itibaren sayılacağını belirler ve "ortalama kaç gün vadeli" sorusunun yanıtını değiştirir. Ortalama vade tarihi ise baz tarihten bağımsızdır; yalnızca yuvarlama nedeniyle bir gün oynayabilir.'],
        ['q' => 'Vadesi geçmiş çekler hesaba nasıl girer?', 'a' => 'Vadesi baz tarihten önce olan evraklar eksi gün sayısıyla hesaba girer ve ortalama vadeyi öne çeker. Tahsil edilmiş evrakları listeden çıkarın.'],
        ['q' => 'Hafta sonu ve tatiller düşülüyor mu?', 'a' => 'Hayır. Hesap takvim günüyle yapılır. Tatile denk gelen bir vadenin ilk iş gününe kaymasını hesaba katmak istiyorsanız o evrakın vade tarihini ilk iş günü olarak girin.'],
        ['q' => 'Kaç evrak girebilirim?', 'a' => 'Tek seferde 200 satıra kadar çek veya senet girebilirsiniz. Satır ekle düğmesiyle yeni satır açabilir, çöp kutusu simgesiyle satırı silebilirsiniz.'],
        ['q' => 'Ortalama vadeden vade farkı nasıl hesaplanır?', 'a' => 'Toplam tutar, anlaşılan aylık oran ve ortalama gün sayısının 30\'a bölümü çarpılır. 50.000 TL, aylık %3 ve 80 gün için vade farkı 50.000 × 0,03 × 80 / 30 = 4.000 TL olur; buna asıl teslimin KDV oranı uygulanır.'],
    ],
];
