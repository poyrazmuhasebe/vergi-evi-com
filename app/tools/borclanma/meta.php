<?php
declare(strict_types=1);

return [
    'slug' => 'borclanma-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Borçlanma, çalışılmayan doğum ya da askerlik süresinin primini sonradan ödeyip bu süreyi hizmete ekletmektir. Ödenecek tutar üç bilgiye dayanır: borçlanılan gün sayısı, seçtiğiniz günlük kazanç ve prim oranı.',
    'content' => <<<'HTML'
<h2>Doğum ve askerlik borçlanması nasıl hesaplanır?</h2>
<p>Borçlanma, çalışmadığınız bazı sürelerin primini sonradan ödeyip bunları hizmet sürenize eklemektir. 5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu'nun 41. maddesi, doğum ve askerlik dahil borçlanılabilecek süreleri sayar. Tutar üç bilgiye dayanır: gün sayısı, seçtiğiniz günlük kazanç ve kanundaki prim oranı.</p>
<p>Günlük kazancı başvuru sahibi seçer; tutar, başvuru tarihindeki prime esas günlük kazancın alt ve üst sınırı arasında olmalıdır. Alt sınır brüt asgari ücretin 30'da biridir; üst sınır alt sınırın tavan katsayısı kadar katıdır. 2026 için alt sınır 1.101,00 TL, üst sınır (9 kat) 9.909,00 TL'dir. Yüksek günlük kazanç tutarı artırır, aylık hesabındaki kazancı da yükseltir.</p>
<h2>Formül</h2>
<p><code>Borçlanma tutarı = borçlanılan gün × seçilen günlük kazanç × prim oranı</code></p>
<ul>
<li><strong>Doğum borçlanması:</strong> her doğum için doğum tarihinden itibaren en fazla 2 yıl (720 gün), en fazla 3 doğum için yapılabilir. Toplam üst sınır 2.160 gündür. Talep edilen gün, 720'den az olabilir.</li>
<li><strong>Askerlik borçlanması:</strong> er veya erbaş olarak silah altında ya da yedek subay okulunda geçen süre kadar gün borçlanılır. Süre terhis belgesi veya askerlik şubesinden alınan yazıdaki fiilî süredir.</li>
<li><strong>Prim oranı:</strong> 5510 sayılı Kanun md. 41'e göre doğum borçlanmasında (41/1-a) günlük kazancın <strong>%32</strong>'si, askerlik (41/1-b) ve diğer borçlanmalarda <strong>%45</strong>'idir. %45 oranı 7566 sayılı Kanunla getirildi ve 01.01.2026 ve sonrasında yapılan başvurulara uygulanır; 31.12.2025'e kadar yapılan askerlik borçlanması başvurularında oran %32'dir.</li>
</ul>
<h2>Örnek hesaplama</h2>
<p>Bir doğum için 720 günün alt sınırdan borçlanıldığını varsayalım:</p>
<table>
<tbody>
<tr><td>Günlük kazanç (alt sınır)</td><td>33.030,00 / 30 = 1.101,00 TL</td></tr>
<tr><td>Günlük prim (%32)</td><td>1.101,00 × 0,32 = 352,32 TL</td></tr>
<tr><td>Borçlanma tutarı</td><td>720 × 352,32 = <strong>253.670,40 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı örnekte iki doğum için toplam 1.440 gün borçlanılırsa tutar 507.340,80 TL olur. Altı aylık (180 gün) bir askerlik süresi 2026'da alt sınırdan borçlanıldığında günlük prim 1.101,00 × 0,45 = 495,45 TL, tutar 180 × 495,45 = 89.181,00 TL'dir. Üst sınırdan (9.909,00 TL, günlük prim 4.459,05 TL) 180 gün için tutar 802.629,00 TL'ye çıkar.</p>
<p>Başvuru 2027'ye kalırsa günlük kazanç alt sınırı 1.432,20 TL, üst sınırı 12.889,80 TL olur (asgari ücret {{yeniyil:kayit-asgari-ucret-2027}}). Alt sınırdan 720 günlük doğum borçlanması 720 × 458,30 = 329.978,88 TL'ye, 180 günlük askerlik borçlanması 180 × 644,49 = 116.008,20 TL'ye çıkar. İlk çarpımda günlük prim iki haneli yazılmıştır; sonuç yuvarlanmamış primle (458,304 TL) bulunur.</p>
<h2>Yurt dışı borçlanması nasıl hesaplanır?</h2>
<p>18 yaşından sonra yurt dışında geçen ve belgelenen sigortalılık süreleri, bu sürelerin arasında ya da sonunda kalan işsizlik süreleri (her biri en çok 1 yıl) ve yurt dışında ev kadını olarak geçen süreler 3201 sayılı Kanunla borçlanılabilir. Tutar aynı formülle bulunur: <code>gün × seçilen günlük kazanç × %45</code>. Yurt dışı borçlanmasında 4/a–4/b ayrımı olmadan tek oran (%45) uygulanır ve tutar, borcun tebliğinden itibaren <strong>3 ay</strong> içinde ödenir (3201 s.K. md. 4). Kanunda toplam gün sınırı yoktur; araç teknik olarak 18.000 günle sınırlar.</p>
<table>
<thead><tr><th>Örnek (yıl yazmıyorsa 2026)</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>720 gün, alt sınır</td><td>720 × 1.101,00 × 0,45 = 720 × 495,45</td><td>356.724,00 TL</td></tr>
<tr><td>720 gün, üst sınır</td><td>720 × 9.909,00 × 0,45 = 720 × 4.459,05</td><td>3.210.516,00 TL</td></tr>
<tr><td>1.800 gün, günlük 2.000,00 TL</td><td>1.800 × 900,00</td><td>1.620.000,00 TL</td></tr>
<tr><td>2027'de 720 gün, alt sınır</td><td>720 × 644,49</td><td>464.032,80 TL</td></tr>
<tr><td>2027'de 720 gün, üst sınır</td><td>720 × 5.800,41</td><td>4.176.295,20 TL</td></tr>
</tbody>
</table>
<p>Borçlanılan yurt dışı süreleri 4/b (Bağ-Kur) kapsamında sayılır; aylık bağlanması için Türkiye'ye kesin dönüş ve yazılı talep gerekir (3201 s.K. md. 5–6). Vazgeçen ya da aylık şartlarını sağlayamayan kişiye ödenen tutar talep hâlinde faizsiz iade edilir. İkili sosyal güvenlik sözleşmeleriyle hizmet birleştirme kapsam dışıdır. Bağ-Kur aylığının tahmini için <a href="/araclar/emekli-maasi-hesaplama">Emekli Maaşı Hesaplama</a> aracında 4/b seçeneğini kullanabilirsiniz.</p>
<h2>5510 md. 41'deki diğer borçlanma türleri</h2>
<table>
<thead><tr><th>Tür</th><th>Dayanak</th><th>Oran</th><th>Araçtaki gün sınırı</th></tr></thead>
<tbody>
<tr><td>Doktora / tıpta uzmanlık (sigortasız, normal öğrenim süresi)</td><td>md. 41/1-d</td><td>%45</td><td>2.520 (teknik sınır; kabul edilecek süreyi SGK belirler)</td></tr>
<tr><td>Avukatlık stajı (sigortasız)</td><td>md. 41/1-e</td><td>%45</td><td>360 (staj süresi 1 yıl)</td></tr>
<tr><td>Kısmi süreli çalışmada eksik süreler</td><td>md. 41/1-i</td><td>%45; genel sağlık sigortası primi ödenmiş süreler için %39</td><td>18.000</td></tr>
<tr><td>Aylıksız izin, beraatle sonuçlanan tutukluluk, grev ve lokavt, fahrî asistanlık, seçim için istifa, resmî öğrencilik</td><td>md. 41/1-c, f, g, h, ı, j</td><td>%45</td><td>18.000</td></tr>
</tbody>
</table>
<p>Örnekler: 1.440 günlük doktora süresi alt sınırdan 1.440 × 495,45 = 713.448,00 TL; 360 günlük avukatlık stajı 178.362,00 TL; genel sağlık sigortası primi ödenmiş 100 günlük kısmi süre 100 × 429,39 = 42.939,00 TL'dir (primi ödenmemişse %45 ile 49.545,00 TL). Bu türlerde ödeme süresi tebliğden 1 aydır. Araç yalnızca tutarı hesaplar; sürenin borçlanılabilir olup olmadığına SGK karar verir.</p>
<h2>Eksik gün kadar borçlanma ve günlük kazanç seçimi</h2>
<p>Borçlanmanın amacı çoğunlukla emeklilik için eksik kalan prim gününü tamamlamaktır. Bu durumda yalnız eksik gün kadar borçlanmak maliyeti düşürür. Örneğin 540 günlük askerlik süresi olan ve emekliliğe 400 günü eksik kalan bir sigortalı, 2026'da alt sınırdan yalnızca 400 gün borçlanırsa 400 × 495,45 = <strong>198.180,00 TL</strong> öder. Sürenin tamamını alt sınırdan borçlanması 267.543,00 TL tutardı.</p>
<p>Günlük kazanç seçimi tutarı doğrudan etkiler. Aynı 540 gün, günlük 2.000,00 TL kazanç üzerinden borçlanılırsa günlük prim 900,00 TL, toplam 486.000,00 TL olur. Yüksek kazanç seçmek yalnızca borçlanılan günlerin ortalama kazanca katkısını artırır; bağlanacak aylığa etkisi toplam prim gününüz içindeki payla sınırlıdır. Karar verirken eksik gün sayısını ve aylığa etkisini birlikte değerlendirin. Eksik gün sayısını <a href="/araclar/emeklilik-hesaplama">Emeklilik Hesaplama</a>, aylığa etkisini <a href="/araclar/emekli-maasi-hesaplama">Emekli Maaşı Hesaplama</a> aracıyla tahmin edebilirsiniz.</p>
<h2>Başvuru ve ödeme adımları</h2>
<ol>
<li>Borçlanılacak süreyi belgeleyin: askerlikte terhis belgesi veya askerlik şubesi yazısı, doğumda nüfus kayıtları esas alınır.</li>
<li>Başvuruyu e-Devlet'teki SGK borçlanma hizmetinden ya da SGK il veya sosyal güvenlik merkezine dilekçeyle yapın; borçlanılacak gün sayısını ve günlük kazancı belirtin.</li>
<li>SGK borç tutarını hesaplayıp tebliğ eder. Tebliğden itibaren bir ay içinde tutarın tamamı ödenmelidir.</li>
<li>Ödeme sonrası borçlanılan günler hizmet dökümüne işlenir; dökümü e-Devlet'ten kontrol edin.</li>
</ol>
<p>Alt sınır her yıl brüt asgari ücretle birlikte değiştiği için, başvuru yılını ertelemek tutarı artırabilir. Güncel değerler için <a href="/oranlar/asgari-ucret">asgari ücret</a> ve <a href="/oranlar/sgk-taban-tavan">SGK taban ve tavan</a> sayfalarına bakabilirsiniz.</p>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Borçlanma tutarı, başvurunun yapıldığı tarihteki asgari ücrete ve prim oranına göre hesaplanır. Asgari ücret arttığında aynı gün için ödenecek tutar da artar.</li>
<li>SGK'nın tebliğ ettiği tutar, tebliğ tarihinden itibaren bir ay içinde ödenmelidir (5510 md. 41). Süresinde ödenmeyen borçlanma için yeniden başvuru gerekir; bu durumda yeni başvuru tarihindeki sınırlar ve oran uygulanır.</li>
<li>Talep edilen günün tamamını değil, yalnızca bir kısmını borçlanmak mümkündür. Emeklilik için eksik gününüz kadar borçlanmak maliyeti düşürür.</li>
<li>Borçlanılan süre ilk sigortalılık başlangıcından önceyse (örneğin işe başlamadan önce yapılan askerlik), ödeme sonrasında sigortalılık başlangıç tarihi borçlanılan gün sayısı kadar geriye götürülür (5510 md. 41). Bu, emeklilik şartlarınızı değiştirebilir; durumunuzu SGK kayıtlarıyla kontrol edin.</li>
<li>Doğum borçlanmasında çocuğun yaşıyor olması ve borçlanılan sürede sigortalı olarak çalışılmamış olması gibi şartlar aranır. Ayrıntılı şartlar ve gerekli belgeler için SGK'ya başvurun.</li>
<li>Aynı süre için iki ayrı borçlanma yapılamaz; çalışılan ve prim ödenen günlerle çakışan süreler borçlanılmaz.</li>
</ul>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3201&amp;MevzuatTur=1&amp;MevzuatTertip=5">3201 sayılı Yurt Dışında Bulunan Türk Vatandaşlarının Yurt Dışında Geçen Sürelerinin Sosyal Güvenlikleri Bakımından Değerlendirilmesi Hakkında Kanun</a> md. 1, 4, 5 ve 6 (yurt dışı borçlanması: kapsam, %45 oran, 3 aylık ödeme süresi, 4/b sayılma); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 41 (borçlanılabilen süreler, oran, bir aylık ödeme süresi ve sigortalılık başlangıcının geriye götürülmesi; oran ibaresi 7566 sayılı Kanunun 21. maddesiyle değişti, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>, yürürlük 01.01.2026) ve md. 82 (prime esas kazanç alt ve üst sınırı). Kaynak: mevzuat.gov.tr 5510 sayılı Kanun güncel metni ve 7566 sayılı Kanun; kaynak ve kontrol tarihi 22.11.2026 (yurt dışı ve diğer türler 02.12.2026). Kesin tutar için e-Devlet'teki SGK borçlanma hizmeti veya SGK il müdürlüğünün tebliğ yazısı esas alınmalıdır.</p>
HTML,
    'faq' => [
        ['q' => 'Doğum borçlanmasında en fazla kaç gün borçlanabilirim?', 'a' => 'Her doğum için en fazla 720 gün (2 yıl), en fazla 3 doğum için toplam 2.160 gün borçlanılabilir. İsterseniz daha az gün için başvurabilirsiniz.'],
        ['q' => 'Borçlanma tutarı hangi asgari ücrete göre hesaplanır?', 'a' => 'Başvurunun yapıldığı tarihte geçerli prime esas kazanç alt ve üst sınırına göre hesaplanır. 2026 için alt sınır günlük 1.101,00 TL, üst sınır 9.909,00 TL\'dir.'],
        ['q' => 'Borçlanma prim oranı %32 mi, %45 mi?', 'a' => 'Doğum borçlanmasında %32, askerlik, yurt dışı ve diğer borçlanmalarda %45\'tir (kısmi süreli çalışmada GSS primi ödenmiş süreler için %39) (5510 md. 41, 7566 sayılı Kanunla 01.01.2026\'dan itibaren). 31.12.2025\'e kadar yapılmış askerlik başvurularında %32 uygulanır. Oranı gelişmiş ayarlardan değiştirebilirsiniz.'],
        ['q' => 'Askerlik süremin tamamını borçlanmak zorunda mıyım?', 'a' => 'Hayır. Sürenin yalnızca bir kısmı için başvurabilirsiniz. 2026\'da alt sınırdan 400 günlük askerlik borçlanması 198.180,00 TL\'dir; 540 günün tamamı ise 267.543,00 TL tutar.'],
        ['q' => 'Borçlanma tutarını ne kadar sürede ödemem gerekir?', 'a' => 'SGK\'nın borç tutarını tebliğ ettiği tarihten itibaren bir ay içinde ödenmesi gerekir. Süresinde ödenmezse yeniden başvuru yapılması gerekir.'],
        ['q' => 'Askerlik borçlanması emeklilik tarihimi öne çeker mi?', 'a' => 'Borçlanılan günler prim gün sayısına eklenir. Askerlik ilk işe girişten önce yapılmışsa sigortalılık başlangıç tarihi de borçlanılan gün sayısı kadar geriye götürülür. Etkisini emeklilik hesaplama aracıyla ve SGK hizmet dökümünüzle kontrol edin.'],
        ['q' => 'Yurt dışı borçlanması 2026\'da ne kadar?', 'a' => 'Günlük kazancın %45\'i kadardır. 2026\'da alt sınırdan bir günün primi 1.101,00 × 0,45 = 495,45 TL\'dir; 720 gün için 356.724,00 TL, üst sınırdan 3.210.516,00 TL ödenir.'],
        ['q' => 'Yurt dışı borçlanma tutarı ne kadar sürede ödenir?', 'a' => 'SGK\'nın borcu tebliğ ettiği tarihten itibaren 3 ay içinde ödenir (3201 sayılı Kanun md. 4). Doğum, askerlik ve diğer md. 41 borçlanmalarında bu süre 1 aydır.'],
        ['q' => 'Kısmi süreli çalışma borçlanmasında oran neden %39?', 'a' => 'Kısmi süreli çalışılan aylarda eksik kalan günler için genel sağlık sigortası primi ödenmişse 5510 md. 41/1-i\'ye göre oran %39, ödenmemişse %45\'tir. Araçta "Genel sağlık sigortası primi ödendi" seçeneğiyle oran otomatik seçilir.'],
    ],
    'settings' => [
        ['borclanma_prim_orani', '32', 'Doğum borçlanması prim oranı (%) — 5510 md. 41/1-a', 60],
        ['borclanma_prim_orani_askerlik', '45', 'Askerlik ve diğer md. 41 borçlanmaları prim oranı (%) — 5510 md. 41/1, 01.01.2026 sonrası başvuru', 61],
        ['borclanma_prim_orani_yurtdisi', '45', 'Yurt dışı borçlanması prim oranı (%) — 3201 s.K. md. 4', 62],
        ['borclanma_prim_orani_kismi_gss', '39', 'Kısmi süreli çalışma borçlanması, GSS primi ödenmiş süreler prim oranı (%) — 5510 md. 41/1-i', 63],
        ['borclanma_odeme_suresi_ay', '1', 'Borçlanma tutarının tebliğden itibaren ödeme süresi (ay) — 5510 md. 41', 64],
        ['borclanma_odeme_suresi_yurtdisi_ay', '3', 'Yurt dışı borçlanmasında tebliğden itibaren ödeme süresi (ay) — 3201 s.K. md. 4', 65],
    ],
];
