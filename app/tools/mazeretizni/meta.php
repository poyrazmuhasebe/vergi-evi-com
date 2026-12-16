<?php
declare(strict_types=1);

return [
    'slug' => 'mazeret-izni-hesaplama',
    'name' => 'Mazeret İzni Hesaplama',
    'menu_label' => 'Mazeret İzni',
    'short_desc' => 'Evlilik, ölüm, babalık ya da engelli çocuk izni işçide (4857) ve memurda (657) kaç gün, işe hangi gün dönülür?',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'calendar',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Mazeret izni; evlilik, yakın birinin ölümü ya da eşin doğumu gibi olaylarda verilen, yıllık izinden düşülmeyen izindir ve süresi işçi ile memurda farklıdır. Son gün ve işe dönüş tarihi takvim günü ya da iş günü esasıyla belirlenir.',
    'content' => <<<'HTML'
<h2>Mazeret izni nedir?</h2>
<p>Mazeret izni; evlenme, yakın bir kişinin ölümü, eşin doğum yapması gibi olaylarda çalışana verilen ve kural olarak <strong>ücretli</strong> olan izindir (işçinin koruyucu aile izni ücretsizdir) ve yıllık izinden düşülmez. İşçiler için 4857 sayılı İş Kanunu'nun ek 2. maddesi, devlet memurları için 657 sayılı Devlet Memurları Kanunu'nun 104. maddesi uygulanır. İki kanunda süreler farklıdır.</p>

<h2>Mazeret izni kaç gün?</h2>
<table>
<thead><tr><th>Olay</th><th>İşçi (4857 ek md. 2)</th><th>Memur (657 md. 104)</th></tr></thead>
<tbody>
<tr><td>Evlenme</td><td>3 gün</td><td>7 gün (kendisinin ya da çocuğunun evlenmesi)</td></tr>
<tr><td>Yakının ölümü</td><td>3 gün (ana, baba, eş, kardeş, çocuk)</td><td>7 gün (eşi, çocuğu, kendisinin ya da eşinin ana, baba ve kardeşi)</td></tr>
<tr><td>Eşin doğum yapması (babalık)</td><td>10 gün (01.05.2026'dan; önce 5 gün)</td><td>10 gün</td></tr>
<tr><td>Evlat edinme</td><td>3 gün</td><td>Doğum izni kapsamında</td></tr>
<tr><td>Engelli ya da süreğen hastalıklı çocuğun tedavisi</td><td>Yılda 10 güne kadar</td><td>Yılda 10 güne kadar</td></tr>
<tr><td>Amir izni</td><td>—</td><td>Yılda 10 gün (zaruret hâlinde +10 gün, yıllık izinden düşülür)</td></tr>
<tr><td>Koruyucu aile (çocuğun teslimi)</td><td>10 gün ücretsiz (01.05.2026'dan)</td><td>10 gün</td></tr>
</tbody>
</table>
<p>İşçinin babalık izni 7578 sayılı Kanunla (RG 01.05.2026) 5 günden 10 güne çıkarıldı; aynı Kanunun 15. maddesi 4857 md. 74'e, koruyucu aile olan işçiye çocuğun teslim edildiği tarihten sonra isteği üzerine 10 gün <strong>ücretsiz</strong> izin hükmünü ekledi. Araç bu iki izinde süreyi olay tarihine (doğum ya da çocuğun teslimi) göre belirler; olay tarihi girilmezse izin başlangıcı esas alınır. Engelli çocuk izni, en az %70 engelli ya da süreğen hastalığı olan çocuğun tedavisi için rapora dayanır, yılda toplu ya da bölümler hâlinde kullanılır ve çalışan ebeveynlerden yalnız biri yararlanır.</p>

<h2>Nasıl hesaplanır?</h2>
<p>Kanunlar "gün" der; iş günü ya da takvim günü ayrımı yapmaz. Araç varsayılan olarak <strong>takvim günü</strong> sayar: izin başlangıç günü 1. gündür, son gün başlangıç + süre − 1'dir. "İş günü" seçilirse hafta sonu (Cumartesi seçiminize göre) ve tam gün resmî tatiller atlanır; arife günleri iş günü sayılır. İşe dönüş tarihi, son izin gününden sonraki ilk iş günüdür. İznin olay günü mü ertesi gün mü başlayacağı kanunda yazmaz; başlangıç tarihini siz girersiniz.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>İşçi, evlenme:</strong> Pazartesi 07.12.2026'da başlayan 3 günlük izin 09.12.2026 Çarşamba biter; işe dönüş <strong>10.12.2026 Perşembe</strong>. Aynı izin Cuma 11.12.2026'da başlarsa takvim günüyle 13.12.2026 Pazar biter ve dönüş 14.12.2026 Pazartesi olur; iş günü esasıyla (Cumartesi çalışılmıyorsa) 11, 14 ve 15 Aralık izinli sayılır, dönüş <strong>16.12.2026 Çarşamba</strong>dır.</p>
<p><strong>İşçi, babalık:</strong> 20.12.2026'da başlayan 10 günlük izin 29.12.2026'da biter, dönüş 30.12.2026. Doğum 15.04.2026'da olsaydı süre 5 gün olurdu; izin 01.05.2026'dan sonra başlasa da sonuç değişmez.</p>
<p><strong>Memur, anne ölümü:</strong> 07.12.2026'da başlayan 7 günlük izin 13.12.2026 Pazar biter, dönüş 14.12.2026 Pazartesi.</p>
<p><strong>Engelli çocuk izni:</strong> yıl içinde 6 gün kullanılmışsa kalan hak 10 − 6 = <strong>4 gün</strong>dür.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Memur süresini işçiye uygulamak:</strong> evlilik ve ölüm izni memurda 7, işçide 3 gündür.</li>
<li><strong>Mazeret iznini yıllık izinden düşmek:</strong> kanuni mazeret izinleri yıllık izinden düşülmez (memurda amir izninin ikinci 10 günü hariç); işçinin koruyucu aile izni dışındakiler ücretlidir.</li>
<li><strong>Babalık izninde izin başlangıcına bakmak:</strong> 5 ya da 10 gün ayrımında belirleyici olan doğum tarihidir; 01.05.2026'dan önce doğan çocuk için sonradan başlayan izin 5 gündür.</li>
<li><strong>Toplu sözleşmeyi gözden kaçırmak:</strong> iş sözleşmesi, toplu iş sözleşmesi ya da işyeri yönetmeliği daha uzun izin verebilir; araç yasal asgariyi gösterir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> ek md. 2 (6645 sayılı Kanunla eklendi, yürürlük 23.04.2015; babalık izni <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7578&amp;MevzuatTur=1&amp;MevzuatTertip=5">7578 sayılı Kanun</a> md. 16 ile 10 gün, <a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260501.htm">RG 01.05.2026, 33240</a>) 4857 md. 74 (koruyucu aile izni, 7578 sayılı Kanun md. 15) ve <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 104 (A, B, C, E). Süreler mevzuat değiştiğinde güncellenir. Gün sayımının (takvim/iş günü) yorumu ve sözleşmeli personel (4/B) için ayrı düzenlemeler bulunabileceğinden sonuç bilgilendirme amaçlıdır; kurumunuzun ya da işyerinizin uygulamasını kontrol edin. Son kontrol: 02.12.2026.</p>
<p>Analık izni, süt izni ve yarım çalışma için <a href="/araclar/dogum-izni-hesaplama">doğum izni hesaplama</a>, yıllık ücretli izin süresi için <a href="/araclar/yillik-izin-hesaplama">yıllık izin hesaplama</a>, iki tarih arasındaki iş günleri için <a href="/araclar/is-gunu-hesaplama">iş günü hesaplama</a> araçlarına bakabilirsiniz.</p>
HTML,
    'faq' => [
        ['q' => 'Evlilik izni kaç gün?', 'a' => 'İşçilerde 3 gün ücretli izindir (4857 ek md. 2). Devlet memurlarında kendisinin ya da çocuğunun evlenmesi hâlinde 7 gündür (657 md. 104). Toplu iş sözleşmesi daha uzun süre öngörebilir.'],
        ['q' => 'Babalık izni kaç gün oldu?', 'a' => 'İşçilerde 7578 sayılı Kanunla 01.05.2026\'dan itibaren 10 gündür; öncesinde 5 gündü. Belirleyici olan doğum tarihidir. Memurlarda eşinin doğum yapması hâlinde 10 gün mazeret izni verilir.'],
        ['q' => 'Ölüm izni kaç gün?', 'a' => 'İşçinin annesi, babası, eşi, kardeşi ya da çocuğu öldüğünde 3 gün ücretli izin verilir. Memurlarda eşinin, çocuğunun, kendisinin ya da eşinin anne, baba ve kardeşinin ölümünde 7 gündür.'],
        ['q' => 'Mazeret izni iş günü mü takvim günü mü sayılır?', 'a' => 'Kanunlar yalnız "gün" der. Uygulamada çoğunlukla takvim günü esas alınır; işyeri uygulaması ya da toplu sözleşme iş günü esasını öngörebilir. Araç iki seçeneği de hesaplar.'],
        ['q' => 'Mazeret izni yıllık izinden düşülür mü?', 'a' => 'Hayır. Kanuni mazeret izinleri ücretlidir ve yıllık izinden düşülmez. Memurlarda amirin zaruret hâlinde verdiği ikinci 10 günlük izin istisnadır; o süre yıllık izinden düşülür.'],
        ['q' => 'Engelli çocuğu olan çalışana kaç gün izin verilir?', 'a' => 'En az %70 engelli ya da süreğen hastalığı olan çocuğun tedavisi için rapora dayalı olarak yılda 10 güne kadar ücretli izin verilir. İzin toplu ya da bölümler hâlinde kullanılabilir; çalışan ebeveynlerden yalnız biri yararlanır.'],
        ['q' => 'Hafta sonuna denk gelen mazeret izni uzar mı?', 'a' => 'Takvim günü esasında hafta sonu ve resmî tatil izin süresinin içinde sayılır, izin uzamaz. İş günü esası uygulanan işyerlerinde hafta sonu ve tatiller sayılmadığı için izin takvimde daha uzun sürer.'],
        ['q' => 'İşçiye koruyucu aile izni ya da amir izni var mı?', 'a' => 'Koruyucu aile olan işçiye 01.05.2026\'dan itibaren çocuğun teslim edildiği tarihten sonra isteği üzerine 10 gün ücretsiz izin verilir (4857 md. 74, 7578 sayılı Kanun md. 15). Amir izni (657 md. 104/C) ise yalnız devlet memurlarına özgüdür.'],
    ],
    'settings' => [
        ['mazeretizni_isci_sureler', '[["evlenme",3],["evlat_edinme",3],["olum",3],["engelli_cocuk",10]]', 'Mazeret izni: işçi süreleri (JSON [olay, gün]; 4857 ek md. 2; babalık ayrı tarihçede)', 93],
        ['mazeretizni_isci_babalik_tarihce', '[["2015-04-23",5],["2026-05-01",10]]', 'Mazeret izni: işçi babalık izni tarihçesi (JSON [doğum tarihi, gün]; 6645 s.K. 23.04.2015; 7578 s.K. ile 01.05.2026\'dan 10 gün)', 93],
        ['mazeretizni_isci_koruyucu_tarihce', '[["2015-04-23",0],["2026-05-01",10]]', 'Mazeret izni: işçi koruyucu aile izni tarihçesi (JSON [çocuğun teslim tarihi, gün; ücretsiz]; 7578 s.K. md. 15 → 4857 md. 74)', 93],
        ['mazeretizni_memur_sureler', '[["babalik",10],["evlenme",7],["olum",7],["engelli_cocuk",10],["amir_takdiri",10],["koruyucu_aile",10]]', 'Mazeret izni: memur süreleri (JSON [olay, gün]; 657 md. 104)', 93],
    ],
];
