<?php
declare(strict_types=1);

return [
    'slug' => 'dogum-izni-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Doğum İzni Hesaplama (8 + 16 Hafta)',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'users',
    'short_desc' => 'Doğum izni ne zaman başlar, ne zaman biter, işe hangi gün dönülür (8+16 hafta; erken doğum ve çoğul gebelik dahil)?',
    'intro' => 'Analık izni 7578 sayılı Kanunla 24 haftaya çıktı: doğumdan önce 8, sonra 16 hafta. İşe dönüş günü ve yarım çalışma süresi tahmini doğum tarihinden çıkar; SGK analık ödeneği (doğum parası) istenirse ayrıca eklenir.',
    'content' => <<<'HTML'
<h2>Doğum izni kaç hafta?</h2>
<p>4857 sayılı İş Kanunu'nun 74. maddesi, 7578 sayılı Kanunla (RG 01.05.2026/33240, yayımı tarihinde yürürlükte) değiştirildi. Kadın işçinin analık izni artık <strong>doğumdan önce 8, doğumdan sonra 16 hafta, toplam 24 hafta</strong>dır. Çoğul gebelikte doğum öncesine 2 hafta eklenir ve toplam 26 hafta olur. Doktor onayıyla doğuma <strong>2 hafta</strong> kalana kadar çalışılabilir; çalışılan süre doğum sonrasına eklenir. Eşin babalık izni 10 güne çıktı. Aynı süreler 657 sayılı Kanuna tabi memurlar için de uygulanır.</p>

<h2>Doğum izni nasıl hesaplanır?</h2>
<ol>
<li><strong>Başlangıç:</strong> tahmini doğum tarihinden 56 gün (çoğulda 70 gün) önce. Doktor onayıyla daha geç başlanabilir, ancak doğuma en az 14 gün kalmalıdır.</li>
<li><strong>Doğum öncesi kullanılan gün:</strong> izin başlangıcından gerçek doğum gününe kadar geçen gün.</li>
<li><strong>Aktarılan gün:</strong> 56 (çoğulda 70) gün ile kullanılan gün arasındaki fark. Erken doğumda ve doktor onayıyla geç çıkışta bu günler doğum sonrasına eklenir; toplam süre değişmez.</li>
<li><strong>Bitiş:</strong> doğum günü doğum sonrası iznin ilk günü sayılır. Bitiş = doğum + (112 + aktarılan) − 1 gün; ertesi gün işe dönüş günüdür.</li>
<li><strong>Geç doğum:</strong> doğum tahminden sonra olursa doğum öncesi süre uzar; doğum sonrası 16 hafta kısalmaz.</li>
</ol>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Doğum öncesi süre (P)</td><td>8 hafta = 56 gün (çoğul 10 hafta = 70 gün)</td></tr>
<tr><td>İzin başlangıcı</td><td>tahmini doğum − P (ya da doktor onaylı başlama tarihi)</td></tr>
<tr><td>Aktarılan gün</td><td>max(0, P − doğumdan önce kullanılan gün)</td></tr>
<tr><td>İzin bitişi</td><td>doğum + 112 + aktarılan − 1</td></tr>
<tr><td>Yarım çalışma</td><td>1. doğum 60, 2. doğum 120, sonrakiler 180 gün; çoğulda +30; engelli çocukta 360 gün</td></tr>
<tr><td>Analık ödeneği</td><td>günlük kazanç × 2/3 × 168 gün (çoğul 182)</td></tr>
<tr><td>Yarım çalışma ödeneği</td><td>(yarım çalışma günü ÷ 2) × günlük brüt asgari ücret − damga vergisi</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Örnek 1 (tekil, standart):</strong> Tahmini ve gerçek doğum 15.03.2027. İzin 18.01.2027'de başlar, 04.07.2027'de biter; işe dönüş 05.07.2027. Toplam 168 gün. İlk doğumda 05.07.2027'den itibaren 60 gün yarım çalışma hakkı vardır.</p>
<p><strong>Örnek 2 (erken doğum):</strong> Tahmini 15.03.2027, izin 18.01.2027'de başladı, doğum 01.03.2027. Doğumdan önce 42 gün kullanıldı; kalan 14 gün doğum sonrasına eklenir: 112 + 14 = 126 gün, bitiş yine 04.07.2027.</p>
<p><strong>Örnek 3 (doğuma 2 hafta kalana kadar çalışma):</strong> İzne 01.03.2027'de çıkılırsa 42 gün aktarılır; doğum sonrası 154 gün, bitiş 15.08.2027, işe dönüş 16.08.2027.</p>
<p><strong>Örnek 4 (çoğul gebelik):</strong> Doğum 15.03.2027 ise izin 04.01.2027'de başlar, 04.07.2027'de biter (182 gün); ilk doğumda yarım çalışma 90 gün.</p>
<p><strong>Örnek 5 (analık ödeneği):</strong> Son 12 ayda 360 gün, toplam 396.360 TL prime esas kazanç: günlük kazanç 1.101,00 TL, günlük ödenek 734,00 TL, 168 gün için <strong>123.312,00 TL</strong> (çoğulda 133.588,00 TL). İlk doğumda yarım çalışma ödeneği 30 gün × 1.101,00 = 33.030,00 TL, damga vergisi düşülünce <strong>32.779,30 TL</strong>.</p>
<p>Örnek 6 (asgari ücretin üzerinde kazanç): Son 12 ayda her ay 60.000 TL prime esas kazanç ve 360 prim günü varsa toplam 720.000 TL'dir. Günlük kazanç 720.000 / 360 = 2.000,00 TL, günlük ödenek 1.333,33 TL, 168 günlük analık ödeneği 223.999,44 TL olur.</p>
<p>Örnek 7 (üst sınır): Günlük kazanç, 2026 üst sınırı olan 9.909,00 TL'yi aşamaz. Bu sınırdaki bir çalışana günlük 6.606,00 TL, 168 gün için 1.109.808,00 TL ödenir; ücret bundan yüksek olsa da ödenek artmaz.</p>
<p>2027 sınırları: Günlük kazanç alt sınırı 1.432,20 TL, üst sınırı 12.889,80 TL olur (asgari ücret {{yeniyil:kayit-asgari-ucret-2027}}). Günlük ödenek böylece en az 954,80 TL, en çok 8.593,20 TL; 168 gün için 160.406,40 TL ile 1.443.657,60 TL arasındadır.</p>

<h2>Doğum izninde maaşı kim öder?</h2>
<p>İş Kanunu md. 74, analık izni süresi için işverene ücret ödeme yükümlülüğü yüklemez; ücretli izin olarak yalnız hamilelikteki periyodik kontrolleri sayar. Bu dönemde kadın işçinin geliri SGK'nın analık ödeneğidir: 5510 sayılı Kanun md. 18/1-c ödeneği doğumdan önceki 8 ve sonraki 16 haftada çalışmadığı her gün için verir. İş sözleşmesi ya da toplu sözleşme ücretin işverence de ödenmesini öngörebilir.</p>
<p>Bağ-Kur (4/1-b) sigortalısı kadın da analık ödeneği alır. Md. 18'in ikinci fıkrasına göre genel sağlık sigortası primi dahil tüm prim borçlarının ödenmiş olması gerekir. En az 90 gün kısa vadeli prim şartı 4/1-b için de geçerlidir.</p>

<h2>Devletin doğum yardımı ne kadar?</h2>
<p>Analık ödeneğinden ayrı olarak, 1 Ocak 2025 ve sonrasında doğan çocuklar için başvuran ve Türkiye'de ikamet eden Türk vatandaşlarına doğum yardımı yapılır. Muhtaçlık şartı aranmaz, yardımdan vergi kesilmez.</p>
<table>
<thead><tr><th>Çocuk</th><th>Tutar</th><th>Ödeme</th></tr></thead>
<tbody>
<tr><td>Birinci</td><td>5.000 TL</td><td>Bir kez</td></tr>
<tr><td>İkinci</td><td>Aralık 2026 için 1.880 TL, Ocak 2027'den itibaren 2.000 TL</td><td>Başvurulan aydan 5 yaşın dolduğu aya kadar her ay (60. ay dahil)</td></tr>
<tr><td>Üçüncü ve sonrası</td><td>5.000 TL</td><td>Başvurulan aydan 5 yaşın dolduğu aya kadar her ay (60. ay dahil)</td></tr>
</tbody>
</table>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Eski süreleri kullanmak:</strong> 01.05.2026'dan önce doğum sonrası izin 8 haftaydı (toplam 16 hafta). Bu tarihten sonraki doğumlarda 16 hafta uygulanır.</li>
<li><strong>Erken doğumda günleri kaybetmek:</strong> Doğumdan önce kullanılamayan günler kaybolmaz, doğum sonrasına eklenir.</li>
<li><strong>Yarım çalışmayı ücretli sanmak:</strong> Yarım çalışma ücretsizdir; koşulları sağlayana İŞKUR yarım çalışma ödeneği öder (doğumdan önceki 3 yılda en az 600 gün işsizlik primi, izin bitiminden itibaren 30 gün içinde başvuru).</li>
<li><strong>Ödenek için prim şartını atlamak:</strong> Analık ödeneği için doğumdan önceki 1 yılda en az 90 gün kısa vadeli sigorta primi gerekir.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 74 (analık izni, yarım çalışma, ücretsiz izin) ve ek md. 2 (babalık izni) — 7578 sayılı Kanunla değişik (<a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260501.htm">RG 01.05.2026/33240</a>).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 17 (günlük kazanç) ve md. 18 (analık ödeneği: doğum öncesi 8, sonrası 16 hafta).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> ek md. 5 (yarım çalışma ödeneği).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 104 (memurlarda analık izni).</li>
<li>Doğum yardımı: 633 sayılı KHK ek md. 4 (7546 sayılı Kanunla değişik) ve 12143 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261224-15.pdf">RG 24.12.2026, sayı 33470</a>).</li>
</ul>
<p>Hesaplama bilgilendirme amaçlıdır; tarihler hekim raporuna, ödenek tutarı SGK ve İŞKUR kayıtlarına göre kesinleşir. Hekim raporuyla süre uzatılması, kısmi süreli çalışma, toplu sözleşmeyle işverence ödenen ücret ve memurlara özgü ek haklar kapsam dışıdır. Son kontrol: 28.12.2026.</p>
<p>İlgili araçlar: <a href="/araclar/rapor-parasi-hesaplama">Rapor Parası Hesaplama</a> (aynı ödenek kuralı), <a href="/araclar/asgari-ucret-hesaplama">Asgari Ücret Hesaplama</a>, <a href="/araclar/is-gunu-hesaplama">İş Günü Hesaplama</a>, <a href="/araclar/gun-hesaplama">Gün Hesaplama</a>, <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a>. Babalık, evlilik ve ölüm izninin kaç gün olduğunu ve işe dönüş tarihini <a href="/araclar/mazeret-izni-hesaplama">Mazeret İzni Hesaplama</a> aracıyla bulabilirsiniz.</p>
HTML,
    'faq' => [
        ['q' => '2026\'da doğum izni kaç hafta?', 'a' => '7578 sayılı Kanunla 01.05.2026\'dan itibaren doğumdan önce 8, doğumdan sonra 16 hafta olmak üzere toplam 24 haftadır. Çoğul gebelikte doğum öncesine 2 hafta eklenir.'],
        ['q' => 'Doğuma kadar çalışabilir miyim?', 'a' => 'Sağlık durumu uygunsa doktor onayıyla doğuma 2 hafta kalana kadar çalışılabilir. Bu durumda çalışılan süre doğum sonrası izne eklenir.'],
        ['q' => 'Erken doğumda izin kısalır mı?', 'a' => 'Hayır. Doğumdan önce kullanılamayan günler doğum sonrası süreye eklenir; toplam izin 24 hafta (çoğulda 26 hafta) olarak kalır.'],
        ['q' => 'Doğum parası (analık ödeneği) nasıl hesaplanır?', 'a' => 'Son 12 aydaki prime esas kazançlar toplamı prim gün sayısına bölünerek günlük kazanç bulunur; alt ve üst sınır uygulanır. Günlük ödenek, günlük kazancın üçte ikisidir ve tekil gebelikte 168 gün için ödenir. Doğumdan önceki 1 yılda en az 90 gün prim gerekir.'],
        ['q' => 'Doğum izninde işveren maaş öder mi?', 'a' => 'İş Kanunu md. 74 analık izni süresi için işverene ücret ödeme yükümlülüğü getirmez. Bu sürede SGK, doğumdan önceki 8 ve sonraki 16 haftada çalışılmayan her gün için analık ödeneği öder. İş sözleşmesi ya da toplu sözleşmede ücretin ödenmesi kararlaştırılmışsa sözleşme uygulanır.'],
        ['q' => 'Bağ-Kur\'lu kadın doğum parası alabilir mi?', 'a' => 'Evet. 5510 sayılı Kanun md. 18/1-c 4/1-b sigortalısı kadınları da kapsar; doğumdan önceki bir yılda en az 90 gün prim ve genel sağlık sigortası primi dahil tüm prim borçlarının ödenmiş olması gerekir.'],
        ['q' => 'Doğum parası en fazla ne kadar olur?', 'a' => 'Günlük kazanç üst sınırı aşamaz; 2026\'da sınır 9.909,00 TL olduğundan günlük ödenek en çok 6.606,00 TL, tekil gebelikte 168 gün için 1.109.808,00 TL\'dir. 2027 üst sınırıyla günlük ödenek en çok 8.593,20 TL olur. Çoğul gebelikte 182 gün üzerinden hesaplanır.'],
        ['q' => 'Yarım çalışma ne kadar sürer?', 'a' => 'İzin bitiminden itibaren birinci doğumda 60, ikinci doğumda 120, sonraki doğumlarda 180 gün; çoğul doğumda bu sürelere 30 gün eklenir, engelli doğumda 360 gündür. Bu sürede haftalık çalışma süresinin yarısı kadar ücretsiz izin kullanılır.'],
        ['q' => 'Babalık izni kaç gün?', 'a' => '7578 sayılı Kanunla eşi doğum yapan işçiye 10 gün ücretli izin verilir (önceki süre 5 gündü).'],
        ['q' => 'Doğum izninden sonra ücretsiz izin alınabilir mi?', 'a' => 'İsteyen kadın işçiye analık izninin bitiminden sonra 6 aya kadar ücretsiz izin verilir. Bu sürede yıllık izin hakkı hesabında dikkate alınmaz.'],
        ['q' => 'Memurlar için doğum izni farklı mı?', 'a' => 'Doğum öncesi ve sonrası süreler memurlar için de aynıdır. Memurlara özgü yarım gün çalışma ve 24 aya kadar aylıksız izin gibi haklar 657 sayılı Kanunda ayrıca düzenlenir.'],
    ],
    'settings' => [
        ['dogumizni_oncesi_hafta', '8', 'Doğum izni: doğum öncesi süre (hafta; 4857 md. 74/1)', 66],
        ['dogumizni_cogul_ek_hafta', '2', 'Doğum izni: çoğul gebelikte doğum öncesine eklenen süre (hafta)', 66],
        ['dogumizni_sonrasi_hafta', '16', 'Doğum izni: doğum sonrası süre (hafta; 7578 s.K. ile 8 → 16)', 66],
        ['dogumizni_calisma_sinir_hafta', '2', 'Doğum izni: doktor onayıyla doğuma kalan en kısa çalışma sınırı (hafta)', 66],
        ['dogumizni_yarim_calisma', '[[1,60],[2,120],[null,180]]', 'Doğum izni: yarım çalışma süresi (JSON: [doğum sırası en çok, gün]; son satır sonraki doğumlar)', 66],
        ['dogumizni_yarim_cogul_ek_gun', '30', 'Doğum izni: çoğul doğumda yarım çalışmaya eklenen gün', 66],
        ['dogumizni_yarim_engelli_gun', '360', 'Doğum izni: engelli doğumda yarım çalışma süresi (gün)', 66],
        ['dogumizni_ucretsiz_ay', '6', 'Doğum izni: analık izni sonrası ücretsiz izin üst sınırı (ay; md. 74/6)', 66],
        ['dogumizni_babalik_gun', '10', 'Doğum izni: babalık izni (gün; 4857 ek md. 2)', 66],
        ['dogumizni_gecis_tarihi', '2026-05-01', 'Doğum izni: 7578 sayılı Kanunun yürürlük tarihi (öncesindeki doğumlarda uyarı)', 66],
    ],
];
