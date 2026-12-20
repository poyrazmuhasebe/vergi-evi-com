<?php
declare(strict_types=1);

// Migration 0149 öncesi varsayılan metinler (dondurulmuş): sadeleştirmenin sayı, bağlantı, formül ve SSS kaybetmediğini test denetler
// (dev/tests/_sayfa_fotograflari_vergi_dogrulama.php); 0149 özetleri bu metinlerin sha256 değeridir. Elle değiştirilmez.
return [
    'mtv-hesaplama' => '<h2>MTV nasıl hesaplanır?</h2>
<p>Motorlu taşıtlar vergisi (MTV), trafik siciline kayıtlı taşıtın sahibinden her yıl alınan maktu bir vergidir. Tutar bir oranla değil, 197 sayılı Kanun\'a ekli tarifelerden okunur. Hangi satırın uygulanacağını taşıtın cinsi, motor silindir hacmi (elektrikli taşıtlarda motor gücü), yaşı ve 2018\'den sonra tescil edilen otomobillerde taşıt değeri belirler. Hesap şu sırayla yapılır:</p>
<ol>
<li>Önce tarife seçilir. Otomobil, arazi taşıtı ve motosikletler (I) sayılı tarifeye; panelvan, minibüs, otobüs, kamyonet ve kamyonlar (II) sayılı tarifeye tabidir. 31.12.2017 veya öncesinde ilk kez tescil edilen otomobiller için değer dilimi içermeyen (I/A) sayılı tarife uygulanır.</li>
<li>Sonra yaş bulunur. Kanuna göre yaş, model yılına göre geçen süredir ve takvim yılı itibarıyla tespit edilir; taşıt, tescil belgesindeki model yılında 1 yaşındadır. Yani <code>yaş = vergi yılı − model yılı + 1</code>. 2024 model bir otomobil 2026\'da 3 yaşındadır. Satın alma ya da tescil tarihi yaşı değiştirmez.</li>
<li>Satır, (I) sayılı tarifede motor grubu ile değer diliminden birlikte bulunur. Değer dilimi, taşıtın <strong>ilk tescil edildiği yılın</strong> sınırlarıyla belirlenir ve sonraki yıllarda değişmez. Taşıt değeri, teslim veya ithalde KDV matrahını oluşturan bedeldir; KDV dahil değildir, ÖTV ise dahildir (vade farkına hesaplanan ÖTV hariç).</li>
<li>Yıllık vergi Ocak ve Temmuz aylarında iki eşit taksitte ödenir; son gün 31 Ocak ve 31 Temmuz\'dur.</li>
</ol>

<h2>Yıllık MTV formülü</h2>
<ul>
<li><code>Yıllık MTV = Tarife tutarı (satır × yaş sütunu)</code></li>
<li><code>Sadece elektrik motorlu taşıtta Yıllık MTV = Tarife tutarı × %25</code></li>
<li><code>Ocak taksiti = Temmuz taksiti = Yıllık MTV / 2</code></li>
</ul>
<p>(I) sayılı tarifenin yaş sütunları 1–3, 4–6, 7–11, 12–15 ve 16 ve üzeri; (II) sayılı tarifenin sütunları 1–6, 7–15 ve 16 ve üzeridir.</p>

<h2>MTV hesaplama örnekleri: benzinli, dizel ve elektrikli otomobil</h2>
<p>1.598 cm³ benzinli, 2024 model bir otomobil 10.05.2024\'te ilk kez tescil edilmiş, KDV hariç taşıt değeri 450.000 TL olsun. 2026 için hesap:</p>
<table>
<thead><tr><th>Adım</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Tarife</td><td>(I) sayılı tarife, 1301–1600 cm³ grubu</td></tr>
<tr><td>2024 değer sınırları (1301–1600 cm³)</td><td>180.600 TL ve 316.400 TL</td></tr>
<tr><td>Değer dilimi</td><td>450.000 TL &gt; 316.400 TL, 6. satır</td></tr>
<tr><td>Yaş</td><td>2026 − 2024 + 1 = 3, 1–3 yaş sütunu</td></tr>
<tr><td>Yıllık MTV</td><td>12.028,00 TL</td></tr>
<tr><td>Ocak ve Temmuz taksiti</td><td>6.014,00 TL + 6.014,00 TL</td></tr>
</tbody>
</table>
<p>Aynı değer 2026 sınırlarıyla değerlendirilseydi 309.100–541.500 TL aralığına, yani 5. satıra (11.023 TL) düşerdi. Satırın ilk tescil yılına göre sabitlenmesi bu nedenle sonucu değiştirir.</p>
<p>İkinci örnek: 2015 model, 2015\'te tescil edilmiş 1.461 cm³ dizel otomobil 2026\'da 12 yaşındadır. (I/A) tarifesinde 1301–1600 cm³ satırının 12–15 yaş sütunu 3.077 TL\'dir; taksitler 1.538,50 TL\'dir.</p>
<p>Üçüncü örnek: 160 kW gücünde, 2025 model, 2025\'te tescil edilmiş ve değeri 1.500.000 TL olan elektrikli otomobil 150–180 kW grubundadır (13–14. satırlar). 2025 sınırı 1.628.900 TL\'yi aşmadığı için 13. satır uygulanır: 64.175 TL × %25 = 16.043,75 TL.</p>

<h2>Elektrikli taşıtta motor gücü, hibritte silindir hacmi</h2>
<p>Sadece elektrik motoru olan otomobillerde silindir hacmi yerine motor gücü esas alınır: 70 kW\'a kadar 1300 cm³, 70–85 kW 1301–1600 cm³, 85–105 kW 1601–1800 cm³, 105–120 kW 1801–2000 cm³, 120–150 kW 2001–2500 cm³, 150–180 kW 2501–3000 cm³, 180–210 kW 3001–3500 cm³, 210–240 kW 3501–4000 cm³ ve 240 kW üzeri 4001 cm³ ve üzeri satırlarına karşılık gelir. Bulunan tutarın %25\'i ödenir. Elektrikli motosikletlerde 6–15, 15–40, 40–60 ve 60 kW üzeri; elektrikli panelvanlarda 115 kW sınırı kullanılır. Hibrit taşıtlar için ayrı bir MTV kuralı yoktur; benzinli veya dizel gibi motor silindir hacmine göre vergilendirilir.</p>

<h2>Yıl içinde tescil ya da devirde araç vergisi</h2>
<ul>
<li>Yıl içinde ilk kez tescil edilen taşıtta ilk altı ayda tescil yapılırsa yıllık verginin tamamı tahakkuk eder; süresi geçmiş taksit tescilden itibaren bir ay içinde ödenir. Temmuz veya sonrasında tescilde yalnızca ikinci yarıya ait vergi tahakkuk eder.</li>
<li>İkinci el alımda vergi yeniden hesaplanmaz; Ocak ve Temmuz aylarında yapılan devirlerde o dönemin vergisi devirden önce ödenir.</li>
<li>(I/A) tarifesindeki otomobillerde vergi, Türkiye Sigorta Birliği\'nin Ocak ayında ilan ettiği kasko değerinin %5\'ini aşarsa bir önceki satırın aynı yaş tutarı uygulanır (197 sayılı Kanun geçici md. 8). Hesap formuna kasko değerini girerseniz bu kontrol yapılır.</li>
<li>100 cm³ altındaki motosikletler tarifede yer almaz. Engelli, diplomatik ve benzeri istisnalar araçta hesaplanmaz.</li>
<li>Son ödeme günü hafta sonuna denk gelirse süre izleyen ilk iş günü biter. Süresinde ödenmeyen vergiye gecikme zammı uygulanır.</li>
</ul>

<p>Araç alımında ödenen özel tüketim vergisini <a href="/araclar/otv-hesaplama">ÖTV hesaplama</a>, sürücü belgesi harcını <a href="/araclar/harc-hesaplama">harç hesaplama</a> gösterir.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=197&amp;MevzuatTur=1&amp;MevzuatTertip=5">197 sayılı Motorlu Taşıtlar Vergisi Kanunu</a> md. 2 (yaş ve taşıt değeri tanımları), md. 5 ((I) sayılı tarife ve elektrikli otomobil, motosiklet kuralları), md. 6 ((II) sayılı tarife), md. 9 (Ocak ve Temmuz taksitleri), md. 10 (yeniden değerleme ve kesir kuralı), md. 11 (yaşın model yılına göre belirlenmesi) ve geçici md. 8 ((I/A) sayılı tarife). 2026 tutarları, 30.12.2025 tarihli ve 10783 sayılı Cumhurbaşkanı Kararı ile %18,95 olarak belirlenen artış oranına göre hazırlanan Motorlu Taşıtlar Vergisi Genel Tebliği (Seri No: 58) ile ilan edilmiştir (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>). 2027 tutarları Aralık sonunda yayımlandığında güncellenecektir. Kaynak ve kontrol tarihi: 22.11.2026.</p>',
    'stopaj-hesaplama' => '<h2>Stopaj nedir, nasıl hesaplanır?</h2>
<p>Gelir Vergisi Kanunu\'nun 94. maddesinde sayılan kurumlar, şirketler, gerçek usulde vergilendirilen tüccarlar ve serbest meslek erbabı, belirli ödemeleri yaparken alıcının vergisini kaynakta keser. Bu kesintiye <strong>stopaj</strong> ya da tevkifat denir. Ödemeyi yapan, brüt tutardan stopajı düşer, kalan neti alıcıya öder ve kestiği vergiyi ödemeyi izleyen ayın 26\'sına kadar muhtasar ve prim hizmet beyannamesiyle beyan edip öder.</p>
<ol>
<li>Ödemenin türünü belirleyin; oran türe göre değişir.</li>
<li>Bildiğiniz tutarın brüt mü (stopaj dahil) net mi (ele geçen) olduğunu seçin.</li>
<li>Brüt tutarı stopaj oranıyla çarparak stopajı, brütten stopajı düşerek neti bulun.</li>
<li>Serbest meslek makbuzu veya KDV\'li kira faturasında KDV ayrıca brüt üzerinden hesaplanır; stopaj matrahına girmez.</li>
</ol>

<h2>Ödeme türlerine göre oranlar</h2>
<table>
<thead><tr><th>Ödeme türü</th><th>Oran</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Serbest meslek ödemeleri</td><td>%20</td><td>GVK 94/2-b</td></tr>
<tr><td>GVK 18 kapsamındaki telif ödemeleri (yazar, çevirmen, besteci vb.)</td><td>%17</td><td>GVK 94/2-a</td></tr>
<tr><td>İşyeri kirası ve GVK 70\'teki diğer mal ve hak kiraları</td><td>%20</td><td>GVK 94/5-a</td></tr>
<tr><td>Yıllara yaygın inşaat ve onarım hakedişleri</td><td>%5</td><td>GVK 94/3; 3491 sayılı CBK</td></tr>
<tr><td>Yıllara yaygın raylı sistem, gemi ve nükleer santral inşaatı</td><td>%1</td><td>9707 ve 11344 sayılı CBK</td></tr>
<tr><td>Kâr payı (gerçek kişi ve dar mükellef ortağa)</td><td>%15</td><td>GVK 94/6-b-i; 9286 sayılı CBK</td></tr>
<tr><td>İnternet reklam hizmeti (gerçek kişiye)</td><td>%15</td><td>476 sayılı CBK</td></tr>
</tbody>
</table>
<p>Ücret ödemelerinde stopaj sabit oranla değil gelir vergisi tarifesiyle hesaplanır; bunun için <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracını kullanın. Mevduat faizi, repo, tahvil ve bono gibi menkul sermaye iratlarında oran vadeye ve araca göre değişir: <a href="/araclar/mevduat-faizi-hesaplama">Mevduat Faizi Hesaplama</a>. Esnaf muaflığındaki kişilerden ve çiftçilerden alımlarda <a href="/araclar/gider-pusulasi-hesaplama">Gider Pusulası Hesaplama</a> ve <a href="/araclar/mustahsil-makbuzu-hesaplama">Müstahsil Makbuzu Hesaplama</a> araçları türe göre %1 ile %10 arasındaki oranları uygular.</p>

<h2>Formül</h2>
<ul>
<li>Brütten nete: <code>stopaj = brüt × oran</code>, <code>net = brüt − stopaj</code></li>
<li>Netten brüte: <code>brüt = net ÷ (1 − oran)</code></li>
<li>KDV\'li ödemede: <code>KDV = brüt × KDV oranı</code>, <code>ödenecek = net + KDV</code> (gerçek kişiden GMSİ kapsamındaki işyeri kiralamasında KDV kiracıca tevkif edildiğinden kiraya verene yalnız net ödenir)</li>
</ul>
<p>Netten brüte hesapta net tutara oran eklenmez. Net 8.000 TL\'ye %20 eklenirse 9.600 TL bulunur; doğru brüt 8.000 ÷ 0,80 = 10.000 TL\'dir.</p>

<h2>Örnek hesaplamalar</h2>
<table>
<thead><tr><th>Ödeme</th><th>Brüt</th><th>Stopaj</th><th>Net</th></tr></thead>
<tbody>
<tr><td>Avukatlık ücreti, %20 (KDV %20: 2.000 TL; ödenecek 10.000 TL)</td><td>10.000,00 TL</td><td>2.000,00 TL</td><td>8.000,00 TL</td></tr>
<tr><td>Telif, netten brüte, %17</td><td>10.000,00 TL</td><td>1.700,00 TL</td><td>8.300,00 TL</td></tr>
<tr><td>Yıllara yaygın inşaat hakedişi, %5</td><td>1.000.000,00 TL</td><td>50.000,00 TL</td><td>950.000,00 TL</td></tr>
<tr><td>Kâr payı, netten brüte, %15</td><td>100.000,00 TL</td><td>15.000,00 TL</td><td>85.000,00 TL</td></tr>
</tbody>
</table>
<p>İlk örnekte KDV\'li serbest meslek makbuzunda müşteri avukata 8.000 TL net ücret ile 2.000 TL KDV\'yi, toplam 10.000 TL\'yi öder; 2.000 TL stopajı muhtasar beyannameyle vergi dairesine yatırır. Ayrıntılı makbuz için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">Serbest Meslek Makbuzu Hesaplama</a>, aylık kira dökümü için <a href="/araclar/kira-stopaji-hesaplama">Kira Stopajı Hesaplama</a>, kâr dağıtım tablosu için <a href="/araclar/kar-dagitimi-hesaplama">Kâr Dağıtımı Hesaplama</a> araçlarını kullanabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Stopaj, alıcı gerçek kişi olduğunda uygulanır. Tam mükellef kuruma yapılan serbest meslek, kira ve internet reklam ödemelerinde GVK 94 stopajı yoktur; yıllara yaygın inşaat ve kâr payında kurumlar için KVK 15\'teki oranlar ayrıca incelenmelidir.</li>
<li>Stopaj yükümlülüğü ödemenin nakden veya hesaben yapıldığı anda doğar. Avans olarak ödenen hakedişler de kesintiye tabidir.</li>
<li><strong>Gerçek kişiden işyeri kiralama:</strong> Kiraya veren gerçek kişi olup kira geliri gayrimenkul sermaye iradı (GMSİ) ise işyeri kirasının KDV\'si, KDV mükellefi kiracı tarafından sorumlu sıfatıyla tamamen (10/10) tevkif edilir ve 2 No.lu KDV beyannamesiyle ödenir. Bu durumda aracın gösterdiği "Ödenecek toplam (net + KDV)" kiraya verene ödenmez: kiraya verene yalnız net kira ödenir, stopaj muhtasar beyannameyle, KDV ise 2 No.lu KDV beyannamesiyle vergi dairesine yatırılır. Kiraya veren KDV mükellefi bir işletme ise KDV fatura ile kiraya verene ödenir.</li>
<li>Bazı hizmetlerde KDV\'nin bir kısmı da alıcı tarafından tevkif edilir (ör. yapım işleri); bunun için <a href="/araclar/kdv-tevkifat-hesaplama">KDV Tevkifat Hesaplama</a> aracına bakın. Bu araç KDV tevkifatı yapmaz.</li>
<li>Kesilen stopaj, alıcının yıllık beyannamesinde hesaplanan vergiden mahsup edilir; beyan sınırlarının altında kalan bazı gelirlerde stopaj nihai vergi olur.</li>
<li>Listede olmayan bir ödeme için "Diğer" seçeneğinde oranı kendiniz girin.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 18, 42, 70, 94 ve 98.</li>
<li>2009/14592 sayılı Bakanlar Kurulu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2009/02/20090203.htm">Resmî Gazete 03.02.2009, sayı 27130</a>) ve değişiklikleri: 476 sayılı CBK (<a href="https://www.resmigazete.gov.tr/eskiler/2018/12/20181219.htm">RG 19.12.2018</a>; internet reklam, 01.01.2019\'dan itibaren), 3491 sayılı CBK (<a href="https://www.resmigazete.gov.tr/eskiler/2021/02/20210204.htm">RG 04.02.2021</a>; yıllara yaygın inşaat %5, 01.03.2021), 9286 sayılı CBK (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241222.htm">RG 22.12.2024</a>; kâr payı %15), 9707 sayılı CBK (<a href="https://www.resmigazete.gov.tr/eskiler/2025/03/20250330.htm">RG 30.03.2025</a>; raylı sistem ve gemi inşaatı %1, 01.04.2025), 11344 sayılı CBK (<a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260519.htm">RG 19.05.2026, sayı 33258</a>; nükleer santral inşaatı %1, 01.06.2026\'dan itibaren yapılan ödemeler).</li>
</ul>
<p>Son kontrol tarihi: 01.12.2026.</p>',
    'iki-bilinmeyenli-kdv-matrah-hesaplama' => '<h2>Bu hesaplama ne işe yarar?</h2>
<p>Yazar kasa (ÖKC) kullanan işletmelerde Z raporları eksik geldiğinde, aylık <strong>mali hafıza raporundan</strong> yalnızca dönemin toplam satışı ve toplam KDV\'si görülebilir. Satışlar iki farklı oranda (ör. %10 ve %20) yapılmışsa, beyannamede her oranın matrahını ayrı göstermek gerekir. İki bilinmeyenli denklemle bu matrahlar toplamdan geriye doğru bulunur.</p>
<h2>Nasıl hesaplanır?</h2>
<ol>
<li>KDV dahil genel toplamdan toplam KDV düşülerek toplam matrah bulunur: <code>M = Genel toplam − KDV</code>.</li>
<li>İki bilinmeyen (1. ve 2. oranın matrahı) için iki denklem kurulur: <code>m1 + m2 = M</code> ve <code>m1 × r1 + m2 × r2 = KDV</code>.</li>
<li>Çözüm: <code>m1 = (KDV − r2 × M) / (r1 − r2)</code>, <code>m2 = M − m1</code>.</li>
<li>1. oranın KDV\'si <code>m1 × r1</code> olarak yuvarlanır; 2. oranın KDV\'si kuruş farkı kalmasın diye <code>toplam KDV − 1. oranın KDV\'si</code> alınır. Böylece sağlama her zaman sıfırdır.</li>
</ol>
<h2>Örnek hesaplama</h2>
<p>Mali hafıza raporunda genel toplam <strong>20.000,00 TL</strong>, toplam KDV <strong>2.658,51 TL</strong>; satışlar %8 ve %18 oranlı olsun.</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Toplam matrah</td><td>20.000,00 − 2.658,51</td><td>17.341,49 TL</td></tr>
<tr><td>%18 matrahı</td><td>(2.658,51 − 0,08 × 17.341,49) / (0,18 − 0,08)</td><td>12.711,91 TL</td></tr>
<tr><td>%8 matrahı</td><td>17.341,49 − 12.711,91</td><td>4.629,58 TL</td></tr>
<tr><td>%18 KDV</td><td>12.711,91 × 0,18</td><td>2.288,14 TL</td></tr>
<tr><td>%8 KDV</td><td>2.658,51 − 2.288,14</td><td>370,37 TL</td></tr>
</tbody>
</table>
<p>Kontrol: 12.711,91 + 2.288,14 + 4.629,58 + 370,37 = 20.000,00 TL.</p>
<p>%8 ve %18 oranları 10.07.2023 öncesi dönemlere aittir; geçmiş yıl kayıtlarının kontrolünde bu oranlarla çalışılır. Güncel oranlarla bir örnek: bir lokantanın aylık mali hafıza raporunda genel toplam <strong>86.420,00 TL</strong>, toplam KDV <strong>12.318,18 TL</strong>; satışlar %10 (yemek) ve %20 (alkollü içecek gibi) oranlı.</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Toplam matrah</td><td>86.420,00 − 12.318,18</td><td>74.101,82 TL</td></tr>
<tr><td>%10 matrahı</td><td>(12.318,18 − 0,20 × 74.101,82) / (0,10 − 0,20)</td><td>25.021,84 TL</td></tr>
<tr><td>%20 matrahı</td><td>74.101,82 − 25.021,84</td><td>49.079,98 TL</td></tr>
<tr><td>%10 KDV</td><td>25.021,84 × 0,10</td><td>2.502,18 TL</td></tr>
<tr><td>%20 KDV</td><td>12.318,18 − 2.502,18</td><td>9.816,00 TL</td></tr>
</tbody>
</table>
<p>Kontrol: 25.021,84 + 2.502,18 + 49.079,98 + 9.816,00 = 86.420,00 TL. %20 grubunun KDV\'si "matrah × oran" ile de 9.816,00 TL çıktığı için kuruş farkı yoktur.</p>
<h2>Toplu hesap</h2>
<p>Günlük Z raporlarını tek tek çözmek için "Toplu" seçeneğini kullanın: Excel\'de tutar ve KDV sütunlarını seçip kopyalayın, kutuya yapıştırın. Her satır ayrı çözülür, alt satırda toplamlar verilir. Sonuç tablosunu kopyalayıp yeniden Excel\'e yapıştırabilir ya da CSV olarak indirebilirsiniz.</p>
<h2>Üç farklı KDV oranı varsa</h2>
<p>Üç oranda üç bilinmeyen, ama yalnızca iki denklem vardır (toplam matrah ve toplam KDV). Bu yüzden yalnızca toplam ve KDV ile <strong>tek bir doğru sonuç bulunamaz</strong>; aynı toplamı veren sonsuz sayıda dağılım vardır. İki yol sunuyoruz:</p>
<ul>
<li><strong>Bir grubun değeri biliniyorsa</strong> (ör. %1\'lik satışların matrahı, KDV\'si ya da KDV dahil tutarı fişlerden veya başka bir kayıttan biliniyorsa), o grup düşülür ve kalan iki oran kesin çözülür. Örneğin genel toplam 125.000,00 TL, toplam KDV 16.842,50 TL ve %1\'lik satışların KDV dahil tutarı 15.150,00 TL ise %1 grubunun matrahı 15.000,00 TL (KDV 150,00 TL), %10 grubunun matrahı 19.390,00 TL (KDV 1.939,00 TL), %20 grubunun matrahı 73.767,50 TL (KDV 14.753,50 TL) olarak bulunur.</li>
<li><strong>Hiçbir grup bilinmiyorsa</strong> her oranın matrahının alabileceği en düşük ve en yüksek değer gösterilir. Bu aralık, hangi dağılımların matematiksel olarak mümkün olduğunu görmenizi sağlar ama beyan için tek başına yeterli değildir. Aynı örnekte %1 grubu bilinmeseydi %20 matrahının 60.267,50 TL ile 82.952,24 TL arasında olabileceği görülürdü.</li>
</ul>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Toplam KDV, matrahın düşük oranla ve yüksek oranla hesaplanan KDV\'si arasında olmalıdır. Değilse girilen oranlar yanlıştır ya da toplamlarda hata vardır; araç bu durumda uyarır.</li>
<li>Kasada %0 (istisna) satış varsa o grubun oranını 0 girin.</li>
<li>Sonuç, toplamlardan geriye yapılan bir hesaplamadır. Mümkünse ÖKC\'den alınacak KDV gruplarına göre döküm (EKÜ raporu) ile karşılaştırın.</li>
<li>Tek bir tutarın içindeki KDV\'yi ayırmak için iki bilinmeyenli denkleme gerek yoktur; <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracında "KDV dahil" seçeneğini kullanın.</li>
<li>Bulunan matrahlar 1 No.lu KDV Beyannamesinde ilgili oran satırlarına yazılır. Tevkifatlı satışlar bu hesaba katılmamalıdır; onlar için <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplamasını</a> kullanın.</li>
</ul>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 20 (matrah) ve md. 28 (oranlar); ÖKC kullanımı için 426 Sıra No.lu VUK Genel Tebliği.</p>',
    'kdv-beyannamesi-hesaplama' => '<h2>Ödenecek KDV nasıl hesaplanır?</h2>
<p>1 No.lu KDV beyannamesinde önce dönemin satışları üzerinden hesaplanan KDV bulunur, ardından aynı dönemde indirilebilecek KDV toplamı düşülür (3065 sayılı KDV Kanunu md. 29). Fark pozitifse o ay ödenir; negatifse ödeme çıkmaz ve fark <strong>sonraki döneme devreden KDV</strong> olarak bir sonraki beyannameye taşınır.</p>
<ol>
<li>Tevkifat uygulanmayan satışlarda her oran için KDV = matrah × oran ÷ 100 bulunur ve satır bazında kuruşa yuvarlanır.</li>
<li>Kısmi tevkifatlı satışlarda KDV hesaplanır, alıcının tevkif edeceği kısım (KDV × pay ÷ 10) düşülür; satıcı yalnız kalan kısmı beyan eder.</li>
<li>Hesaplanan KDV\'ye varsa ilave edilecek KDV eklenir.</li>
<li>İndirimler toplanır: önceki dönemden devreden KDV, bu döneme ait indirilecek KDV, 2 No.lu beyannameyle ödenen KDV, ithalatta ödenen KDV ve diğer indirimler.</li>
<li>Toplam KDV − indirimler toplamı = ödenecek KDV (pozitifse) ya da devreden KDV (negatifse).</li>
</ol>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Hesaplanan KDV</td><td>Σ yuvarla(matrah × oran ÷ 100) + Σ (tevkifatlı KDV − tevkif edilen)</td></tr>
<tr><td>Toplam KDV</td><td>Hesaplanan KDV + ilave edilecek KDV</td></tr>
<tr><td>İndirimler</td><td>Devreden + indirilecek + sorumlu sıfatıyla ödenen + ithalat + diğer</td></tr>
<tr><td>Ödenecek KDV</td><td>Toplam KDV − indirimler (sonuç pozitifse)</td></tr>
<tr><td>Sonraki döneme devreden</td><td>İndirimler − toplam KDV (sonuç pozitifse)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Ödenecek KDV:</strong> %20 oranlı satış matrahı 500.000 TL (KDV 100.000 TL), %10 oranlı satış matrahı 100.000 TL (KDV 10.000 TL); hesaplanan KDV 110.000 TL. Önceki dönemden devreden 15.000 TL ve bu döneme ait indirilecek 70.000 TL ile indirimler 85.000 TL olur. Ödenecek KDV = 110.000 − 85.000 = <strong>25.000,00 TL</strong>.</p>
<p><strong>Devreden KDV:</strong> %20 oranlı satış matrahı 200.000 TL (KDV 40.000 TL); devreden 25.000 TL, indirilecek 30.000 TL. İndirimler 55.000 TL hesaplanan KDV\'yi aştığı için ödeme çıkmaz; <strong>15.000,00 TL</strong> sonraki döneme devreder.</p>
<p><strong>Kısmi tevkifatlı satış:</strong> 200.000 TL matrahlı yapım işinde (%20, 4/10 tevkifat) KDV 40.000 TL, alıcının tevkif edeceği 16.000 TL, satıcının beyan edeceği 24.000 TL\'dir. Ayrıca 50.000 TL tevkifatsız satış (KDV 10.000 TL) ve 20.000 TL indirilecek KDV varsa ödenecek KDV 34.000 − 20.000 = <strong>14.000,00 TL</strong> olur.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Tevkifatlı alımda KDV\'nin tamamını indirilecek KDV\'ye yazmak:</strong> satıcıya ödenen kısım indirilecek KDV\'ye, 2 No.lu beyannameyle ödenen kısım "sorumlu sıfatıyla ödenen KDV" satırına girer.</li>
<li><strong>İthalat KDV\'sini iki kez indirmek:</strong> gümrükte ödenen KDV ya indirilecek KDV içinde ya da ayrı satırda gösterilir.</li>
<li><strong>Toplam üzerinden yuvarlamak:</strong> beyannamede her satır kuruşla gösterilir; satır bazında yuvarlama toplamdan farklı sonuç verebilir.</li>
<li><strong>Alt sınırı atlamak:</strong> KDV dahil tutarı 12.000 TL\'yi aşmayan işlemlerde kısmi tevkifat uygulanmaz (KDVGUT I/C-2.1.3.1); araç bu satırlar için uyarır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 1 (vergiyi doğuran olay), 20–28 (matrah ve oranlar), 29 (indirim), 30 (indirilemeyecek KDV), 9 (sorumluluk) ve 41 (beyan); KDV Genel Uygulama Tebliği I/C-2.1 (tevkifat) ve III/A (indirim). KDV oranları %1, %10 ve %20\'dir (KDVK md. 28; genel oran 10.07.2023\'ten beri %20). Tevkifat oranlarını iş türüne göre <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplama</a> aracında bulabilirsiniz; tek bir tutarın KDV\'si için <a href="/araclar/kdv-hesaplama">KDV hesaplama</a>, fiyat listesi için <a href="/araclar/toplu-kdv-hesaplama">toplu KDV hesaplama</a> aracını kullanın.</p>
<p>Basit usulde ya da esnaf muaflığında vergilendirilenler KDV beyannamesi vermez; durumunuzu <a href="/araclar/esnaf-muafiyeti-kontrol">esnaf muafiyeti kontrolü</a> ile, işletme hesabı ya da bilanço esasını <a href="/araclar/defter-tutma-usulu-tespiti">defter tutma usulü tespiti</a> ile görebilirsiniz. Süresinde ödenmeyen KDV için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> aracına bakın.</p>
<p>Hesaplama bilgilendirme amaçlıdır. Beyanname e-Beyanname sisteminde düzenlenir; iade, kısmi istisna oranlaması, indirimli oran mahsubu ve indirim hakkının koşulları (belge, süre, KDVK 30) bu araçta denetlenmez.</p>',
    'toplu-kdv-hesaplama' => '<h2>Toplu KDV hesaplama ne işe yarar?</h2>
<p>Fiyat listesi hazırlarken, tedarikçiden gelen KDV dahil listeyi muhasebe kaydına uygun hâle getirirken ya da bir teklifin KDV\'li toplamını kontrol ederken onlarca satırı tek tek hesaplamak hem zaman alır hem de hataya açıktır. Bu araç, Excel\'den ya da bir metin dosyasından yapıştırdığınız listenin her satırı için KDV hariç tutarı, KDV\'yi ve KDV dahil tutarı hesaplar; altta oranlara göre ara toplamları verir. Satırlar tarayıcınızda hesaplanır, hiçbir yere kaydedilmez.</p>

<h2>Liste nasıl yapıştırılır?</h2>
<ol>
<li>Excel\'de ürün adı ve tutar sütunlarını birlikte seçip kopyalayın. Ürünlerin oranı farklıysa yanındaki oran sütununu da seçin.</li>
<li>Kopyaladığınız alanı kutuya yapıştırın. Excel hücreleri sekme ile ayırdığı için sütunlar kendiliğinden tanınır; elle yazıyorsanız noktalı virgül kullanabilirsiniz (<code>Kalem 1;1.250,00;%10</code>).</li>
<li>Listedeki tutarların KDV hariç mi, KDV dahil mi olduğunu seçin ve oran sütunu olmayan satırlar için varsayılan oranı belirleyin.</li>
</ol>
<p>Tutarlar Türkçe biçimde (<code>1.250,50</code>) ya da ondalık noktayla (<code>1250.50</code>) yazılabilir; "TL" ve "₺" ekleri yok sayılır. Oran sütunu "%20", "20%" ya da yalnızca "20" olabilir. Rakam içermeyen ilk satır başlık kabul edilip atlanır. Okunamayan satırlar tabloda nedeniyle birlikte gösterilir ve toplamlara katılmaz. Tek seferde en fazla 1.000 satır işlenir.</p>

<h2>Formül</h2>
<ul>
<li><strong>KDV hariç tutardan:</strong> <code>KDV = Tutar × Oran</code>, <code>KDV dahil = Tutar + KDV</code></li>
<li><strong>KDV dahil tutardan:</strong> <code>KDV hariç = Tutar ÷ (1 + Oran)</code>, <code>KDV = Tutar − KDV hariç</code></li>
</ul>
<p>Her satır ayrı ayrı kuruşa yuvarlanır; toplamlar yuvarlanmış satırların toplamıdır. KDV dahil listede önce KDV hariç tutar yuvarlanır, KDV ise farkla bulunur. Böylece satırın KDV dahil tutarı listede yazdığı gibi kalır ve toplam hiçbir zaman kuruş kaymaz.</p>

<h2>Örnek hesaplama</h2>
<p>KDV hariç fiyatlarla hazırlanmış üç satırlık bir liste; ilk satırda oran yok (varsayılan %20 kullanılır):</p>
<table>
<thead><tr><th>Satır</th><th>Oran</th><th>KDV hariç</th><th>KDV</th><th>KDV dahil</th></tr></thead>
<tbody>
<tr><td>Ofis koltuğu</td><td>%20</td><td>4.250,00</td><td>850,00</td><td>5.100,00</td></tr>
<tr><td>Ekmek</td><td>%1</td><td>12,50</td><td>0,13</td><td>12,63</td></tr>
<tr><td>Lokanta hizmeti</td><td>%10</td><td>1.840,00</td><td>184,00</td><td>2.024,00</td></tr>
<tr><td><strong>Toplam</strong></td><td></td><td>6.102,50</td><td>1.034,13</td><td>7.136,63</td></tr>
</tbody>
</table>
<p>Ekmek satırında 12,50 × %1 = 0,125 TL çıkar ve kuruşa yuvarlanarak 0,13 TL olur. Oranlara göre özet tablosunda %1, %10 ve %20 gruplarının KDV hariç tutarları (12,50 TL, 1.840,00 TL ve 4.250,00 TL) ayrı ayrı görünür.</p>
<p>Ters yönde: KDV dahil 1.199,90 TL\'lik bir ürünün %20 oranla KDV hariç tutarı 1.199,90 ÷ 1,20 = 999,9167 → <strong>999,92 TL</strong>, KDV\'si 1.199,90 − 999,92 = <strong>199,98 TL</strong>\'dir.</p>

<h2>Sonucu kullanma</h2>
<p>"Tabloyu kopyala" düğmesi satır satır sonucu panoya alır; Excel\'e yapıştırdığınızda sütunlar korunur. "CSV indir" dosyası Türkçe Excel ile doğrudan açılır (noktalı virgül ayraçlı, UTF-8). Oranlara göre özet, aynı listedeki farklı oranlı satışların matrahını görmek için kullanılabilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>2026\'da yürürlükteki KDV oranları genel oran %20 ile indirimli %10 ve %1\'dir. Bir mal veya hizmetin hangi orana tabi olduğu KDV Kanunu ve oranları belirleyen Cumhurbaşkanı kararı eki listelerden belirlenir; araç oranı sizin seçiminize ya da satırdaki orana göre uygular.</li>
<li>%8 ve %18 oranları 10.07.2023 öncesine aittir. Eski bir listeyi kontrol ediyorsanız oran sütununa bu değerleri yazabilirsiniz.</li>
<li>Faturada KDV, fatura toplamı üzerinden değil satır satır hesaplanmış olabilir ya da tersi; fatura programınızın yöntemine göre birkaç kuruşluk farklar oluşabilir.</li>
<li>Tevkifatlı işlemlerde satıcının tahsil edeceği KDV\'yi bulmak için <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplamasını</a>, tek bir tutar için <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracını kullanın.</li>
<li>Toplam satış ve toplam KDV\'den oranlara göre matrah ayırmak (ör. Z raporu) için <a href="/araclar/iki-bilinmeyenli-kdv-matrah-hesaplama">iki bilinmeyenli KDV matrah hesaplaması</a> daha uygundur.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 20 (matrah), md. 24 (matraha dahil olan unsurlar) ve md. 28 (oranlar); oranlar 2007/13033 sayılı BKK eki listeler ve 7346 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2023/07/20230710.htm">RG 10.07.2023</a>) ile belirlenmiştir.</p>',
    'kdv2-sorumlu-sifatiyla-hesaplama' => '<h2>KDV-2 nedir?</h2>
<p>Türkiye\'de ikametgâhı, işyeri, kanuni merkezi ve iş merkezi bulunmayan bir yabancı firmadan hizmet aldığınızda ve hizmetten Türkiye\'de yararlandığınızda, KDV\'yi yabancı firma değil hizmeti alan siz ödersiniz (KDVK md. 9/1). Bu "sorumlu sıfatıyla" ödenen KDV, <strong>2 No.lu KDV beyannamesiyle</strong> beyan edilir; ödendikten sonra aynı tutar 1 No.lu beyannamede indirilecek KDV olarak dikkate alınır. Tevkifat tamdır: KDV\'nin tamamı alıcıca beyan edilir.</p>
<p>Ödeme dar mükellef bir kuruma ya da kişiye yapılıyorsa ve ödemenin niteliği vergi kesintisine konuysa (serbest meslek kazancı, gayrimaddi hak bedeli, internet reklam hizmeti, gayrimenkul kirası gibi) ayrıca stopaj yapılır ve muhtasar beyannameyle beyan edilir.</p>

<h2>Nasıl hesaplanır?</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Brüt bedel (fatura bedeli girildiyse)</td><td>tutar × kur</td></tr>
<tr><td>Brüt bedel (net ödeme girildiyse)</td><td>net ÷ (1 − stopaj oranı)</td></tr>
<tr><td>Stopaj</td><td>brüt × stopaj oranı (net ödemede brüt − net)</td></tr>
<tr><td>Karşı tarafa ödenen</td><td>brüt − stopaj</td></tr>
<tr><td>KDV-2</td><td>brüt × KDV oranı</td></tr>
</tbody>
</table>
<p>KDV matrahına, işlem dolayısıyla alınan vergiler de girer (KDVK md. 24/b). Bu nedenle KDV-2, stopaj düşülmeden önceki brüt bedel üzerinden hesaplanır.</p>
<table>
<thead><tr><th>Ödeme türü (dar mükellefe)</th><th>İç mevzuat oranı</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Serbest meslek kazancı (kurum)</td><td>%20</td><td>2009/14593 s. BKK</td></tr>
<tr><td>Gayrimaddi hak: lisans, telif, marka, know-how (kurum)</td><td>%20</td><td>2009/14593 s. BKK</td></tr>
<tr><td>İnternet reklam hizmeti (kurum)</td><td>%15</td><td>2009/14593 s. BKK (476 s. CK ile)</td></tr>
<tr><td>Gayrimenkul kirası (kurum)</td><td>%20</td><td>2009/14593 s. BKK</td></tr>
<tr><td>Serbest meslek kazancı (gerçek kişi)</td><td>%20</td><td>GVK md. 94, 2009/14592 s. BKK</td></tr>
</tbody>
</table>
<p>Çifte vergilendirmeyi önleme anlaşması (ÇVÖA) daha düşük oran öngörüyorsa ve karşı taraf mukimlik belgesi verdiyse anlaşma oranı uygulanır; bu oranı stopaj alanına yazın.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Yazılım lisansı, brüt 10.000 USD, kur 42,50:</strong> Brüt bedel 425.000,00 TL. Stopaj %20 = 85.000,00 TL; yabancı firmaya 340.000,00 TL ödenir. KDV-2 %20 = <strong>85.000,00 TL</strong>; bu tutar ödendiği dönemde indirilir.</p>
<p><strong>İnternet reklamı, net 50.000 TL (stopaj sizde):</strong> Brüt 50.000 ÷ 0,85 = 58.823,53 TL; stopaj 8.823,53 TL; KDV-2 58.823,53 × %20 = <strong>11.764,71 TL</strong>. Toplam nakit çıkışı 70.588,24 TL.</p>
<p><strong>Anlaşma oranıyla:</strong> Aynı lisans için anlaşma oranı %10 ise stopaj 42.500,00 TL olur; KDV-2 değişmez (85.000,00 TL), çünkü KDV anlaşmalardan etkilenmez.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Net ödemede KDV-2\'yi net tutar üzerinden hesaplamak: matrah stopaj dahil brüt bedeldir.</li>
<li>Her yurt dışı ödemesinde stopaj yapmak: bulut barındırma, kargo gibi ticari kazanç niteliğindeki hizmetler genellikle kesintiye konu olmaz.</li>
<li>Mukimlik belgesi olmadan anlaşma oranını uygulamak.</li>
<li>Hizmetten tamamen yurt dışında yararlanıldığı hâlde KDV-2 beyan etmek (KDVK md. 6/b).</li>
<li>KDV-2\'yi ödemeden 1 No.lu beyannamede indirim konusu yapmak.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 6/b, 9/1, 24/b ve 29; KDV Genel Uygulama Tebliği I/C-2.1.2</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 30 ve 2009/14593 sayılı BKK</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 94 ve 2009/14592 sayılı BKK</li>
<li>11344 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260519.htm">RG 19.05.2026/33258</a>; yalnız nükleer santral istihkakına %1 bendi ekledi)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Ödemenin niteliği ve anlaşma hükümleri her işlemde ayrıca değerlendirilmelidir. Stopaj oranları son olarak 02.12.2026\'da kontrol edildi; döviz cinsinden bedelde esas alınacak kur tarihini ayrıca kontrol edin.</p>

<h2>Yurt dışı hizmet alımında öbür vergiler</h2>
<ul>
<li><a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplama</a> (yurt içi kısmi tevkifat)</li>
<li><a href="/araclar/stopaj-hesaplama">Stopaj hesaplama</a></li>
<li><a href="/araclar/kdv-beyannamesi-hesaplama">KDV beyannamesi hesaplama</a></li>
<li><a href="/araclar/kur-farki-hesaplama">Kur farkı hesaplama</a></li>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
</ul>',
    'kdv-tevkifat-hesaplama' => '<h2>KDV tevkifatı nasıl hesaplanır?</h2>
<p>KDV tevkifatı, faturada hesaplanan katma değer vergisinin bir kısmının ya da tamamının satıcı yerine alıcı tarafından vergi dairesine ödenmesidir. Satıcı faturada KDV\'nin tamamını gösterir, ancak tevkif edilen kısmı tahsil etmez. Alıcı bu kısmı kendi adına 2 No.lu KDV Beyannamesi ile beyan eder ve öder. Hesap şu sırayla yapılır:</p>
<ol>
<li>İşlemin matrahı (KDV hariç bedel) belirlenir. Tutar KDV dahil biliniyorsa önce KDV ayrıştırılır.</li>
<li>Matraha işlemin KDV oranı (%1, %10 veya %20) uygulanarak hesaplanan KDV bulunur.</li>
<li>İş türüne göre tevkifat oranı (örneğin temizlik hizmetinde 9/10) seçilir ve hesaplanan KDV bu oranla çarpılır.</li>
<li>Hesaplanan KDV\'den tevkif edilen kısım düşülerek satıcının tahsil edeceği KDV bulunur.</li>
<li>Fatura toplamından tevkif edilen KDV düşülerek alıcının satıcıya ödeyeceği tutar bulunur.</li>
</ol>

<h2>Satıcıya ödenecek tutar formülü</h2>
<ul>
<li><code>Hesaplanan KDV = Matrah × KDV oranı</code></li>
<li><code>Tevkif edilen KDV = Hesaplanan KDV × Tevkifat oranı (ör. 9/10)</code></li>
<li><code>Satıcının tahsil edeceği KDV = Hesaplanan KDV − Tevkif edilen KDV</code></li>
<li><code>Fatura toplamı = Matrah + Hesaplanan KDV</code></li>
<li><code>Satıcıya ödenecek = Fatura toplamı − Tevkif edilen KDV</code></li>
</ul>
<p>KDV dahil girişte matrah <code>Tutar / (1 + KDV oranı)</code> ile bulunur. Araç her tutarı kuruşa yuvarlar; toplamlar yuvarlanmış tutarlardan oluşur.</p>

<h2>Tevkifatlı fatura örneği: 9/10 temizlik ve 2/10 yük taşımacılığı</h2>
<p>Bir şirket, aylık temizlik hizmeti için 50.000 TL + KDV tutarında fatura alıyor. Temizlik hizmetinde tevkifat oranı 9/10, KDV oranı %20\'dir (kod 612).</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Matrah</td><td>50.000,00 TL</td></tr>
<tr><td>Hesaplanan KDV (%20)</td><td>10.000,00 TL</td></tr>
<tr><td>Tevkif edilen KDV (9/10)</td><td>9.000,00 TL</td></tr>
<tr><td>Satıcının tahsil edeceği KDV</td><td>1.000,00 TL</td></tr>
<tr><td>Fatura toplamı</td><td>60.000,00 TL</td></tr>
<tr><td>Alıcının satıcıya ödeyeceği</td><td>51.000,00 TL</td></tr>
</tbody>
</table>
<p>Alıcı 9.000 TL\'yi 2 No.lu KDV Beyannamesi ile öder; aynı tutarı genel şartlar sağlanıyorsa 1 No.lu beyannamede indirim konusu yapabilir. Satıcı ise 1.000 TL\'yi kendi beyannamesinde hesaplanan KDV olarak gösterir.</p>
<p>İkinci örnek: 8.000 TL + %20 KDV tutarında yük taşımacılığı hizmeti (kod 624, 2/10). KDV dahil tutar 9.600 TL olduğundan alt sınırın altında kalır; kısmi tevkifat uygulanmaz ve satıcıya 9.600 TL ödenir.</p>

<h2>2026 KDV tevkifat oranları</h2>
<p>Sık karşılaşılan iş türleri ve oranları şöyledir: yapım işleri 4/10; etüt, plan-proje, danışmanlık ve denetim 9/10; makine ve teçhizat bakım-onarımı 7/10; yemek servisi ve organizasyon 5/10; işgücü temini, özel güvenlik, temizlik, çevre ve bahçe bakımı 9/10; servis taşımacılığı 5/10; baskı ve basım 7/10; ticari reklam 3/10; yük taşımacılığı ve diğer teslimler 2/10; demir-çelik ürünleri teslimi 5/10. Tam tevkifatta (10/10) KDV\'nin tamamını alıcı öder. Araçtaki liste, e-Arşiv fatura modülünde kullanılan tevkifat kodlarıyla aynıdır.</p>

<h2>Tevkifatı kim uygular?</h2>
<ul>
<li>Kısmi tevkifat yalnızca tebliğde sayılan alıcılar (KDV mükellefleri, kamu idareleri ve benzeri belirlenmiş alıcılar) tarafından uygulanır. Nihai tüketiciye yapılan işlemlerde tevkifat yoktur.</li>
<li>Kısmi tevkifata tabi işlemlerde KDV dahil bedel, VUK 232. maddedeki fatura düzenleme sınırını aşmıyorsa tevkifat uygulanmaz. Bu sınır yıllık güncellenir; araçta parametre olarak tutulur, kontrol formda kapatılabilir. Bedelin sınırın altına düşürülmesi için işlemler kısımlara bölünemez.</li>
<li>Tevkifat oranı işin türüne göre belirlenir; faturadaki açıklama ile seçilen kod uyumlu olmalıdır.</li>
<li>Satıcı, tevkif edilen KDV nedeniyle yüklendiği ve indiremediği KDV\'yi iade olarak talep edebilir.</li>
</ul>

<p>Faturaya yazılacak tevkifat kodu <a href="/araclar/tevkifat-kodu-bul">tevkifat kodu bulma</a> listesinde. Gelir vergisi kesintisi olan stopaj KDV tevkifatından farklıdır; onun için <a href="/araclar/stopaj-hesaplama">stopaj hesaplama</a> aracını kullanın. Yurt dışından alınan hizmetlerde KDV\'yi alıcı sorumlu sıfatıyla tam olarak öder; bu durum için <a href="/araclar/kdv2-sorumlu-sifatiyla-hesaplama">KDV-2 sorumlu sıfatıyla KDV hesaplama</a> aracına bakın.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 9 (vergi sorumluluğu), KDV Genel Uygulama Tebliği I/C-2.1.2 (tam tevkifat) ve I/C-2.1.3 (kısmi tevkifat), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> md. 232 (fatura düzenleme sınırı). Alt sınır kuralı KDV Genel Uygulama Tebliği I/C-2.1.3.4.1 bölümündedir ve yalnızca kısmi tevkifata uygulanır (Seri No: 50 Tebliğ, <a href="https://www.resmigazete.gov.tr/eskiler/2024/02/20240210.htm">RG 10.02.2024/32456</a>). Listedeki 801–825 kodlu "Tam Tevkifat" işlemleri I/C-2.1.2.5 isteğe bağlı tam tevkifat uygulamasıdır; bu uygulamada alıcı, tevkifat sorumluluğu bulunup bulunmadığına bakılmaksızın KDV\'nin tamamını beyan eder (Seri No: 41 Tebliğ, <a href="https://www.resmigazete.gov.tr/eskiler/2022/04/20220421.htm">RG 21.04.2022/31816</a>), bu nedenle alt sınır uygulanmaz. 2026 alt sınır tutarı (12.000 TL), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">31.12.2025 tarihli ve 33124 (5. mükerrer) sayılı Resmî Gazete</a>\'de yayımlanan 588 Sıra No.lu VUK Genel Tebliği ile belirlenen fatura düzenleme sınırıdır. Kaynak ve kontrol tarihi: 22.11.2026.</p>',
    'tevkifat-kodu-bul' => '<h2>Tevkifat kodu nedir, nerede kullanılır?</h2>
<p>Tevkifatlı bir satışta e-fatura ya da e-arşiv fatura düzenlenirken fatura tipi "TEVKİFAT" seçilir ve faturaya işlemin hangi tevkifat kapsamına girdiğini gösteren üç haneli bir kod yazılır. Kodlar Gelir İdaresi Başkanlığı\'nın UBL-TR kod listesinde yer alır ve her biri KDV Genel Uygulama Tebliği\'nin (KDV GUT) bir bölümüne karşılık gelir. Kod, tevkifat oranını da belirler: örneğin <strong>612 Temizlik Hizmeti</strong> seçildiğinde hesaplanan KDV\'nin 9/10\'u alıcı tarafından tevkif edilir.</p>
<p>Yanlış kod seçmek tevkif edilecek KDV\'yi, satıcıya ödenecek tutarı ve iki tarafın KDV beyannamesini birlikte bozar. Bu araç kod listesini iş türüne göre aramanızı ve sonucu doğrudan <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplama</a> aracına taşımanızı sağlar.</p>

<h2>Kodlar nasıl okunur?</h2>
<ul>
<li><strong>6xx kodları (601–627):</strong> Kısmi tevkifat. KDV GUT I/C-2.1.3.2 bölümündeki hizmetler (yapım işleri, danışmanlık, bakım-onarım, yemek, işgücü, güvenlik, temizlik, taşımacılık, baskı, reklam vb.) ve I/C-2.1.3.3 bölümündeki teslimler (külçe metal, hurda, hammadde, pamuk-yün, orman ürünleri, demir-çelik vb.).</li>
<li><strong>8xx kodları (801–825):</strong> Aynı iş türlerinin tam (10/10) tevkifatlı karşılıkları; isteğe bağlı tam tevkifatta kullanılır (KDV GUT I/C-2.1.2.5). Bu uygulama için alıcı ile satıcı arasında yazılı sözleşme yapılır, sözleşme en az 1 yıl süreyle uygulanır ve süre dolmadan vazgeçilemez; alıcı durumu kendi vergi dairesine bildirir. I/C-2.1.3.2.13 (kamuya verilen diğer hizmetler) ve I/C-2.1.3.3.7 (DMO\'ya diğer teslimler) bu uygulamanın kapsamı dışındadır; 31.10.2024\'ten itibaren I/C-2.1.3.2.2 (etüt, plan-proje, danışmanlık, denetim) de kapsam dışıdır. Bu yüzden 616 ve 626\'nın 8xx karşılığı yoktur; 802 yalnız 31.10.2024 öncesi işlemler için listede tutulur.</li>
<li><strong>Oran:</strong> Hesaplanan KDV\'nin kaçta kaçının alıcı tarafından beyan edileceğini gösterir. KDV %20 iken 4/10 tevkifat, matrahın %8\'ine karşılık gelir.</li>
</ul>
<p>Önceki listelerde yer alan <strong>650 (Diğerleri)</strong> kodu, 25.11.2021 tarihli UBL-TR kod listesi güncellemesiyle listeden çıkarılmıştır; bu yüzden aramada görünmez.</p>

<h2>Sık aranan kodlar</h2>
<table>
<thead><tr><th>Kod</th><th>İş türü</th><th>Oran</th><th>KDV GUT</th></tr></thead>
<tbody>
<tr><td>601</td><td>Yapım işleri ve birlikte verilen mühendislik-mimarlık hizmetleri</td><td>4/10</td><td>I/C-2.1.3.2.1</td></tr>
<tr><td>602</td><td>Etüt, plan-proje, danışmanlık, denetim</td><td>9/10</td><td>I/C-2.1.3.2.2</td></tr>
<tr><td>603</td><td>Makine, teçhizat, demirbaş ve taşıt bakım-onarımı</td><td>7/10</td><td>I/C-2.1.3.2.3</td></tr>
<tr><td>604</td><td>Yemek servis hizmeti</td><td>5/10</td><td>I/C-2.1.3.2.4</td></tr>
<tr><td>606 / 607</td><td>İşgücü temini / özel güvenlik</td><td>9/10</td><td>I/C-2.1.3.2.5</td></tr>
<tr><td>612</td><td>Temizlik hizmeti</td><td>9/10</td><td>I/C-2.1.3.2.10</td></tr>
<tr><td>614</td><td>Servis taşımacılığı</td><td>5/10</td><td>I/C-2.1.3.2.11</td></tr>
<tr><td>624</td><td>Yük taşımacılığı</td><td>2/10</td><td>I/C-2.1.3.2.11</td></tr>
<tr><td>625</td><td>Ticari reklam hizmetleri</td><td>3/10</td><td>I/C-2.1.3.2.15</td></tr>
<tr><td>627</td><td>Demir-çelik ürünlerinin teslimi</td><td>5/10</td><td>I/C-2.1.3.3.8</td></tr>
</tbody>
</table>

<h2>Örnek</h2>
<p>Bir anonim şirket, ofis temizliği için aylık 50.000 TL + KDV bedelle temizlik firmasıyla anlaşıyor. Arama kutusuna "temizlik" yazıldığında <strong>612 – Temizlik Hizmeti, 9/10, KDV GUT I/C-2.1.3.2.10</strong> çıkar. Hesap şöyledir:</p>
<ul>
<li>Hesaplanan KDV: 50.000 × %20 = 10.000 TL</li>
<li>Alıcının tevkif edeceği KDV: 10.000 × 9/10 = 9.000 TL (2 No.lu KDV Beyannamesi ile alıcı öder)</li>
<li>Satıcının tahsil edeceği KDV: 1.000 TL; alıcının satıcıya ödeyeceği toplam 51.000 TL</li>
</ul>
<p>"Bu kodla hesapla" bağlantısı, seçtiğiniz kodu KDV tevkifatı hesaplama aracına ön seçili olarak aktarır; tutarı girmeniz yeterlidir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kısmi tevkifatı her alıcı yapmaz. Tevkifat yapacak alıcılar KDV GUT I/C-2.1.3.1 bölümünde sayılır: KDV mükellefleri ile kamu idareleri, bankalar, belirli büyüklüğü aşan işletmeler gibi "belirlenmiş alıcılar". Bazı iş türlerinde (ör. temizlik, yemek, bakım-onarım) yalnız belirlenmiş alıcılar tevkifat yapar.</li>
<li>Kısmi tevkifatta işlemin KDV dahil tutarı VUK 232. maddedeki fatura düzenleme sınırını (güncel tutar araçta gösterilir) aşmıyorsa tevkifat uygulanmaz; bedel tevkifattan kaçınmak için parçalara bölünemez.</li>
<li>Bir iş birden çok tanıma uyuyor gibi görünüyorsa tebliğdeki kapsam açıklamasına bakın. Örneğin güvenlik sistemi kurulumu güvenlik hizmeti değil, yapım işi niteliği taşıyorsa 601 kapsamındadır.</li>
<li>Yurt dışından alınan hizmetlerde KDV Kanunu md. 9/1 uyarınca yapılan sorumlu sıfatıyla beyan, yurt içi faturalardaki tevkifat kodlarıyla karıştırılmamalıdır; bu durumda satıcı Türkiye\'de fatura düzenlemez, KDV\'yi alıcı kendisi hesaplayıp beyan eder.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 9; KDV Genel Uygulama Tebliği I/C-2.1.2.5 (isteğe bağlı tam tevkifat) ve I/C-2.1.3 (kısmi tevkifat); 35 Seri No.lu KDV GUT\'ta Değişiklik Yapılmasına Dair Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2021/02/20210216.htm">Resmî Gazete 16.02.2021, 31397</a>); 52 Seri No.lu KDV GUT\'ta Değişiklik Yapılmasına Dair Tebliğ md. 2 (<a href="https://www.resmigazete.gov.tr/eskiler/2024/10/20241031.htm">Resmî Gazete 31.10.2024, 32708</a>); GİB UBL-TR Kod Listeleri V1.43 (yürürlük 14.09.2026; 6xx ve 8xx tevkifat kodlarında değişiklik yoktur). Son kontrol tarihi: 24.11.2026.</p>',
    'asgari-kurumlar-vergisi-hesaplama' => '<h2>Asgari kurumlar vergisi nedir?</h2>
<p>7524 sayılı Kanunla 5520 sayılı Kurumlar Vergisi Kanunu\'na eklenen 32/C maddesine göre, 2025 ve sonraki hesap dönemlerinde hesaplanan kurumlar vergisi, <strong>indirim ve istisnalar düşülmeden önceki kurum kazancının %10\'undan</strong> az olamaz. İndirim ve istisnalar düşülmeden önceki kurum kazancı, dönem sonu ticari bilanço kârına kanunen kabul edilmeyen giderlerin (KKEG) eklenmesiyle bulunur (md. 32/C-6). Hesaplanan vergi bu tutarın altında kalırsa aradaki fark eklenir ve asgari vergi tahakkuk eder. Hüküm geçici vergi dönemlerinde de uygulanır (md. 32/C-4).</p>
<p>Bu araç, beyannamenin tamamını değil, yalnızca karşılaştırmayı yapar: asgari vergi devrede mi, fark ne kadar ve matrah hangi tutarın altına inerse asgari vergi uygulanır. Oranlar, sitedeki kurumlar vergisi hesaplama aracının kullandığı güncel oranlardır.</p>

<h2>Asgari matrahtan düşülebilen ve düşülemeyen kalemler</h2>
<p>Asgari matrah hesabında kurum kazancından yalnızca 32/C-2\'de sayılan istisna ve indirimler düşülür:</p>
<ul>
<li>Yurt içi iştirak kazançları ve emisyon primi gibi KVK md. 5/1\'deki bazı istisnalar (fonların ve ortaklıkların taşınmaz kazançları hariç).</li>
<li>KVK md. 10/1-(g), (h), (i) ve (j) bentlerindeki indirimler (girişim sermayesi fonu ve korumalı işyeri indirimleri gibi).</li>
<li>Türk Uluslararası Gemi Sicili (4490 sayılı Kanun) ve serbest bölge (3218 sayılı Kanun) kazanç istisnaları.</li>
<li>Teknoloji geliştirme bölgesi kazanç istisnası (4691 sayılı Kanun) ile Ar-Ge ve tasarım indirimleri.</li>
<li>7582 sayılı Kanunla eklenen, 7412 sayılı Kanun md. 6/1-a kapsamındaki kazanç indirimi.</li>
</ul>
<p>Bağış ve yardımlar, sponsorluk harcamaları, yatırım indirimi, nakdi sermaye artışı faiz indirimi, yurt dışı şube ve yurt dışı inşaat kazançları gibi kalemler normal matrahı azaltır ama asgari matrahtan düşülemez. Yurt dışı iştirak kazançlarında tebliğ, yurt dışında ödenen vergi yüküne bağlı ayrı bir uygulama öngörür; bu kalemleri hangi alana gireceğinizi tebliğe göre belirleyin. İndirimli oran (ihracat 5 puan; üretim 2026\'ya kadar 1 puan, 2027\'den itibaren 12,5 puan) nedeniyle alınmayan vergi ise asgari vergiden düşülür (md. 32/C-3). 2027\'den itibaren kıymetli maden rafinerileri, petrol rafinerileri, tütün mamulleri ve alkollü içki üreticileri üretim indiriminden yararlanamaz (7599 sayılı Kanun md. 11).</p>

<h2>Formül</h2>
<ul>
<li>Kurum kazancı = Ticari bilanço kârı + KKEG</li>
<li>Matrah = Kurum kazancı − asgari matrahtan da düşülen istisnalar − geçmiş yıl zararı − asgari matrahtan düşülemeyen istisna ve indirimler</li>
<li>Hesaplanan vergi = Matrah × %25 (veya %30) − indirimli oran nedeniyle alınmayan vergi</li>
<li>Asgari vergi = (Kurum kazancı − asgari matrahtan düşülen istisnalar − mahsup edilen geçmiş yıl zararı) × %10 − alınmayan vergi</li>
<li>Fark = max(0, Asgari vergi − Hesaplanan vergi); Eşik matrah = Asgari matrah × %10 ÷ %25</li>
</ul>
<p>Eşik matrah, asgari matrahı değiştirmeyen ek indirimlerle normal matrahın inebileceği en düşük tutardır. Matrah eşiğin altındaysa asgari vergi devrededir; eşiğin üstündeki kısım, asgari vergiye takılmadan kullanılabilecek ek indirim payını gösterir.</p>

<h2>Örnek hesaplama</h2>
<p>2026 hesap döneminde ticari bilanço kârı 20.000.000 TL, KKEG 1.000.000 TL olan genel orana tabi bir şirketin 3.000.000 TL yurt içi iştirak kazancı, 4.000.000 TL geçmiş yıl zararı ve 9.000.000 TL asgari matrahtan düşülemeyen indirimi (yatırım indirimi ve bağışlar) vardır.</p>
<table>
<thead><tr><th>Kalem</th><th>Zarar düşülür</th><th>Zarar düşülmez</th></tr></thead>
<tbody>
<tr><td>Kurum kazancı (20.000.000 + 1.000.000)</td><td>21.000.000,00 TL</td><td>21.000.000,00 TL</td></tr>
<tr><td>Matrah (21.000.000 − 3.000.000 − 4.000.000 − 9.000.000)</td><td>5.000.000,00 TL</td><td>5.000.000,00 TL</td></tr>
<tr><td>Hesaplanan kurumlar vergisi (%25)</td><td>1.250.000,00 TL</td><td>1.250.000,00 TL</td></tr>
<tr><td>Asgari matrah</td><td>14.000.000,00 TL</td><td>18.000.000,00 TL</td></tr>
<tr><td>Asgari kurumlar vergisi (%10)</td><td>1.400.000,00 TL</td><td>1.800.000,00 TL</td></tr>
<tr><td><strong>Fark (asgari vergi nedeniyle eklenen)</strong></td><td><strong>150.000,00 TL</strong></td><td><strong>550.000,00 TL</strong></td></tr>
<tr><td>Eşik matrah (asgari vergi ÷ %25)</td><td>5.600.000,00 TL</td><td>7.200.000,00 TL</td></tr>
</tbody>
</table>
<p>Zarar düşüldüğünde tahakkuk 1.400.000 TL\'dir; efektif oran kurum kazancına göre %6,67\'dir. Matrah eşiğin 600.000 TL altında kaldığı için, yatırım indirimi 600.000 TL daha az olsaydı asgari vergi devreye girmezdi. Düşülemeyen indirim 9.000.000 TL yerine 5.000.000 TL olsaydı matrah 9.000.000 TL, hesaplanan vergi 2.250.000 TL olur ve asgari vergiyi (1.400.000 TL) aştığı için fark çıkmazdı.</p>
<p>Geçici vergi örneği: 1. dönem kümülatif ticari kârı 3.000.000 TL ve asgari matrahtan düşülemeyen istisnası 2.000.000 TL olan şirkette hesaplanan geçici vergi 250.000 TL, asgari vergi 300.000 TL\'dir; 50.000 TL fark eklenir.</p>

<h2>Geçmiş yıl zararı tartışması</h2>
<p>23 Seri No.lu Kurumlar Vergisi Genel Tebliği geçmiş yıl zararının asgari matrahtan düşülemeyeceğini öngörüyordu. Danıştay 3. Dairesi 25.11.2025 tarihli, E.2024/5700 K.2025/4831 sayılı kararla tebliğin bu kısımlarını iptal etti; GİB\'in 2025 kurumlar vergisi beyanname programı da mahsup edilen zararı asgari matrahtan düşmektedir (01.04.2026 ek duyurusu). Araç bu nedenle varsayılan olarak zararı düşer; tebliğ görüşüyle karşılaştırmak için seçenek kaldırılabilir.</p>

<h2>Asgari vergi kimlere uygulanmaz?</h2>
<ul>
<li>Kanun (md. 32/C-5) yalnız ilk defa faaliyete başlayan kurumları sayar: faaliyete başlanan hesap döneminden itibaren üç hesap dönemi asgari vergi uygulanmaz.</li>
<li>Birleşme, devir, bölünme veya tür değişikliği yoluyla kurulan kurumların bu istisnadan yararlanamayacağı ile kazancı hasılat esasına göre belirlenen ve vergiden muaf kurumlara ilişkin açıklamalar Kurumlar Vergisi Genel Tebliği\'nde (Seri No: 1; 23 Seri No.lu Tebliğ ile eklenen 32/C bölümü) yer alır.</li>
</ul>
<p>Araçta muafiyet seçeneği yoktur; muaf durumdaysanız sonuç yalnız karşılaştırma amaçlıdır. Payları ilk kez halka arz edilen kurumların 2 puanlık indirimi (md. 32/6) ve bundan doğan alınmayan verginin asgari vergiden düşülmesi bu araçta hesaplanmaz; bu durumda kurumlar vergisi aracını kullanın.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Eski teşvik belgelerinden kaynaklanan ve asgari vergiden düşülen indirimli vergi (32/C-3) araçta hesaplanmaz.</li>
<li>Asgari vergi kontrolü her geçici vergi döneminde kümülatif tutarlarla yeniden yapılır; bir dönemde devrede olması yıl sonunda da devrede olacağı anlamına gelmez.</li>
<li>Geçici vergi ve stopaj mahsubuyla ödenecek tutarı kurumlar vergisi ve geçici vergi araçlarında hesaplayın.</li>
</ul>

<p>Yıl içinde ödenen ve yıllık vergiden mahsup edilen tutarlar için <a href="/araclar/gecici-vergi-hesaplama">geçici vergi hesaplama</a>, hesaplanan kurumlar vergisinin bulunmasında önceki yıl zararlarının nasıl düşüldüğü için <a href="/araclar/gecmis-yil-zarari-mahsubu">geçmiş yıl zararı mahsubu</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 32 ve 32/C (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7524&amp;MevzuatTur=1&amp;MevzuatTertip=5">7524 sayılı Kanun</a> md. 36, <a href="https://www.resmigazete.gov.tr/eskiler/2024/08/20240802.htm">Resmî Gazete 02.08.2024</a>; 7582 sayılı Kanun değişiklikleri).</li>
<li>Kurumlar Vergisi Genel Tebliği (Seri No: 1) ile 23 Seri No.lu değişiklik tebliği; Danıştay 3. Daire 25.11.2025, E.2024/5700 K.2025/4831.</li>
</ul>
<p>Son kontrol tarihi 24.11.2026.</p>',
    'gelir-vergisi-hesaplama' => '<h2>Gelir vergisi nasıl hesaplanır?</h2>
<p>Gelir vergisi, yıllık vergi matrahına Gelir Vergisi Kanunu\'nun 103. maddesindeki artan oranlı tarife uygulanarak hesaplanır. Artan oranlı tarifede matrahın tamamına tek bir oran uygulanmaz; matrah dilimlere bölünür ve her dilime kendi oranı uygulanır. Bu nedenle bir üst dilime geçmek, yalnızca o dilimi aşan kısmın daha yüksek oranla vergilenmesi anlamına gelir.</p>
<ol>
<li>Gelirin türüne göre tarife seçilir: yalnızca ücret geliri için ücret tarifesi, ücret dışı gelirler (serbest meslek, ticari kazanç, kira, değer artışı vb.) için genel tarife.</li>
<li>Yıllık vergi matrahı belirlenir. Matrah; brüt gelirden giderler, indirimler ve istisnalar düşüldükten sonra kalan tutardır.</li>
<li>Matrah dilimlere ayrılır ve her dilimdeki tutar o dilimin oranıyla çarpılır.</li>
<li>Dilim vergileri toplanarak hesaplanan gelir vergisi bulunur.</li>
</ol>

<h2>Formül</h2>
<p><code>Gelir vergisi = Σ (dilimdeki tutar × dilim oranı)</code></p>
<p><code>Efektif oran = Gelir vergisi / Matrah × 100</code></p>
<p>2026 yılında ücret ve ücret dışı tarifeler ilk iki dilimde aynıdır (190.000 TL\'ye kadar %15, 400.000 TL\'ye kadar %20). Fark üçüncü dilimdedir: %27 oranı ücretlerde 1.500.000 TL\'ye, ücret dışı gelirlerde 1.000.000 TL\'ye kadar uygulanır. 5.300.000 TL\'yi aşan kısım her iki tarifede %40 ile vergilenir.</p>

<h2>Örnek hesaplama</h2>
<p>Yıllık vergi matrahı 1.200.000 TL olan iki mükellefi karşılaştıralım: biri yalnızca ücret geliri elde ediyor, diğeri serbest meslek kazancı beyan ediyor.</p>
<table>
<thead><tr><th>Dilim</th><th>Ücret tarifesi</th><th>Ücret dışı tarife</th></tr></thead>
<tbody>
<tr><td>İlk 190.000 TL × %15</td><td>28.500,00 TL</td><td>28.500,00 TL</td></tr>
<tr><td>Sonraki 210.000 TL × %20</td><td>42.000,00 TL</td><td>42.000,00 TL</td></tr>
<tr><td>%27 dilimi</td><td>800.000 TL × %27 = 216.000,00 TL</td><td>600.000 TL × %27 = 162.000,00 TL</td></tr>
<tr><td>%35 dilimi</td><td>—</td><td>200.000 TL × %35 = 70.000,00 TL</td></tr>
<tr><td><strong>Toplam vergi</strong></td><td><strong>286.500,00 TL</strong></td><td><strong>302.500,00 TL</strong></td></tr>
<tr><td>Efektif oran</td><td>%23,88</td><td>%25,21</td></tr>
</tbody>
</table>
<p>Aynı matrahta ücret dışı gelir beyan eden mükellef, üçüncü dilimin daha erken bitmesi nedeniyle 16.000 TL daha fazla vergi öder. Her iki mükellefin marjinal oranı farklıdır: ücretlide %27, ücret dışında %35.</p>

<h2>Ek gelirin vergisi: marjinal oranla hesap</h2>
<p>Yıl içinde ek bir iş, kira ya da danışmanlık geliri planlanıyorsa, bu gelirin ne kadar vergi doğuracağını bulmak için toplam vergiyi baştan hesaplamak gerekmez. Ek tutar, mevcut matrahın bulunduğu dilimin oranıyla vergilenir; dilim sınırı aşılıyorsa aşan kısım bir üst oranla hesaplanır.</p>
<p>Örnekteki serbest meslek erbabının matrahı 100.000 TL artarak 1.300.000 TL\'ye çıksın. Matrah zaten %35 dilimindedir ve 5.300.000 TL sınırına uzaktır; ek vergi 100.000 × %35 = 35.000 TL olur. Toplam vergi 302.500 TL\'den 337.500 TL\'ye yükselir, efektif oran %25,21\'den %25,96\'ya çıkar. Ek gelirin yaklaşık üçte biri vergiye giderken toplam gelirin dörtte birinden biraz fazlası vergiye gider; marjinal ve efektif oran arasındaki fark budur.</p>

<h2>Hesaplanan vergiden ödenecek vergiye</h2>
<p>Aracın verdiği tutar <strong>hesaplanan</strong> gelir vergisidir. Beyannamede ödenecek tutar, yıl içinde peşin ödenmiş vergiler düşüldükten sonra bulunur. Serbest meslek erbabı örneğinde müşterilerin kestiği stopaj toplamı 180.000 TL, yıl içinde ödenen geçici vergi 70.000 TL olsun:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Hesaplanan gelir vergisi (1.200.000 TL, ücret dışı)</td><td>302.500,00 TL</td></tr>
<tr><td>Mahsup edilecek stopaj</td><td>−180.000,00 TL</td></tr>
<tr><td>Mahsup edilecek geçici vergi</td><td>−70.000,00 TL</td></tr>
<tr><td><strong>Ödenecek gelir vergisi</strong></td><td><strong>52.500,00 TL</strong></td></tr>
</tbody>
</table>
<p>Mahsup edilecek tutarlar hesaplanan vergiyi aşarsa fark ödenmez; mükellefin talebine göre iade edilir ya da diğer vergi borçlarına mahsup edilir. Serbest meslek makbuzlarındaki stopajı ayrıştırmak için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">Serbest Meslek Makbuzu Hesaplama</a>, işyeri kirasındaki stopaj için <a href="/araclar/kira-stopaji-hesaplama">Kira Stopajı Hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Araç yıllık matrah üzerinden çalışır. Aylık bordroda gelir vergisi kümülatif matrahla hesaplanır ve asgari ücrete isabet eden vergi istisna edilir; bunun için <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracını kullanın.</li>
<li>Matrahınızın hangi dilime düştüğünü ve dilim başı birikimli vergiyi tablo hâlinde görmek için <a href="/araclar/gelir-vergisi-dilimleri">Gelir Vergisi Dilimleri</a> sayfasına, sonraki yılın tarifesi için <a href="/oranlar/gelir-vergisi-dilimleri">gelir vergisi dilimleri oran sayfasına</a> bakabilirsiniz.</li>
<li>Ücret tarifesi, yalnızca ücret gelirinin vergilendirilmesinde kullanılır. Beyannamede ücret dışı gelirler de varsa genel tarife esas alınır.</li>
<li>Hesaplanan vergiden yıl içinde kesilen stopajlar ve ödenen geçici vergiler mahsup edilir; ödenecek vergi bu mahsuptan sonra kalan tutardır.</li>
<li>Beyan sırası şöyledir: önce yıl içindeki tüm beyana tabi gelirler toplanır, indirimler (bağış, sağlık, eğitim harcamaları, sigorta primleri vb.) düşülerek matrah bulunur. Bu araçla matrahın vergisi hesaplanır. Ardından kaynakta kesilen vergiler ve geçici vergiler düşülür. Mahsup sonrası kalan tutar ödenir, fazla kesilen tutar ise iade veya mahsup yoluyla geri alınır.</li>
<li>Efektif oran, matrahın ne kadarının vergiye gittiğini gösterir; marjinal oran ise ek bir liralık gelirin hangi oranla vergileneceğini gösterir.</li>
<li>Beyanname üzerinden ayrıca damga vergisi hesaplanır; bu araca dahil değildir.</li>
</ul>

<p>Birden fazla işverenden ücret alanların beyan zorunluluğu için <a href="/araclar/ucret-geliri-beyan-kontrolu">ücret geliri beyan kontrolü</a> aracına bakın.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 103 (tarife) ve md. 104 (tarifenin yıllık güncellenmesi); 2026 tarifesi 31.12.2025 tarihli Resmî Gazete\'de yayımlanan 332 Seri No.lu Gelir Vergisi Genel Tebliği ile belirlenmiştir. Tarife her yıl yayımlanan Gelir Vergisi Genel Tebliği ile güncellenir.</p>',
    'gelir-vergisi-dilimleri' => '<h2>Gelir vergisi dilimleri nasıl okunur?</h2>
<p>Gelir vergisi tarifesi, yıllık matrahı belirli tutar aralıklarına (dilimlere) ayırır ve her aralığa farklı bir oran uygular. Tablodaki "dilim başı birikimli vergi" sütunu, matrahın o dilimin başlangıç tutarına kadar olan kısmı için ödenecek toplam vergiyi gösterir. Böylece vergi, her dilimi ayrı ayrı toplamadan tek adımda bulunabilir:</p>
<ol>
<li>Matrahın hangi dilim aralığına düştüğünü bulun.</li>
<li>O dilimin birikimli vergi tutarını alın.</li>
<li>Matrahın dilim başlangıcını aşan kısmını dilim oranıyla çarpın.</li>
<li>İki tutarı toplayın.</li>
</ol>

<h2>Dilim başı birikimli vergiyle tek adımda hesap</h2>
<p><code>Gelir vergisi = Dilim başı birikimli vergi + (Matrah − Dilim alt sınırı) × Dilim oranı</code></p>
<p>Birikimli vergi tutarları tarifeden türetilir. Örneğin ücret tarifesinde 3. dilimin başındaki 70.500 TL, ilk iki dilimin vergisinin toplamıdır: 190.000 × %15 = 28.500 TL ve 210.000 × %20 = 42.000 TL.</p>

<h2>Hangi vergi dilimindeyim? 450.000 TL matrah örneği</h2>
<p>Yıllık ücret matrahı 450.000 TL olan bir çalışan için:</p>
<table>
<thead><tr><th>Adım</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Düştüğü dilim</td><td>3. dilim (400.000 – 1.500.000 TL, %27)</td></tr>
<tr><td>Dilim başı birikimli vergi</td><td>70.500,00 TL</td></tr>
<tr><td>Aşan kısım: 50.000 TL × %27</td><td>13.500,00 TL</td></tr>
<tr><td><strong>Toplam gelir vergisi</strong></td><td><strong>84.000,00 TL</strong></td></tr>
<tr><td>Efektif oran</td><td>%18,67</td></tr>
</tbody>
</table>
<p>Bu çalışanın matrahı 1.050.000 TL daha artmadıkça %35 dilimine geçmez. Aynı matrah ücret dışı gelir olsaydı da sonuç değişmezdi; iki tarife arasındaki fark 1.000.000 TL\'yi aşan matrahlarda ortaya çıkar.</p>

<h2>Ücret ve ücret dışı tarife farkı</h2>
<p>2026\'da iki tarifenin ilk iki dilimi ve en üst dilimi aynıdır. Ücret tarifesinde %27 oranı 1.500.000 TL\'ye kadar uygulanırken ücret dışı gelirlerde 1.000.000 TL\'de biter ve aradaki tutar %35 ile vergilenir. Bu nedenle dilim başı birikimli vergi de 4. dilimden itibaren farklılaşır: ücrette 367.500 TL, ücret dışında 232.500 TL. 5.300.000 TL\'nin üzerinde ise ücret tarifesinde birikimli vergi 1.697.500 TL, ücret dışında 1.737.500 TL\'dir.</p>
<p>Farkı bir örnekle görmek için 1.200.000 TL matrahı ele alalım. Ücret tarifesinde matrah 3. dilimde kalır: 70.500 + 800.000 × %27 = 286.500 TL. Ücret dışı tarifede ise 4. dilime geçer: 232.500 + 200.000 × %35 = 302.500 TL. Aynı matrah için aradaki fark 16.000 TL\'dir.</p>
<p>Ücret tarifesi yalnızca ücret gelirinin tek başına vergilendirildiği durumlar için geçerlidir. Ücret, kira veya serbest meslek kazancı gibi başka gelirlerle birlikte yıllık beyannameye girerse GVK md. 103\'teki düzenleme gereği toplam matraha ücret dışı tarife uygulanır. Bu durumda tablonun ücret dışı sütununu esas alın ve kaynakta kesilen vergiyi hesaplanan vergiden mahsup edin.</p>

<h2>En üst dilim: 5.300.000 TL\'yi aşan matrah</h2>
<p>5.300.000 TL\'yi aşan matrahlarda tablonun son satırı kullanılır. Yıllık matrahı 6.000.000 TL olan iki mükellefte aşan kısım 700.000 TL\'dir ve her iki tarifede %40 ile 280.000 TL vergi doğurur:</p>
<table>
<thead><tr><th>Kalem</th><th>Ücret tarifesi</th><th>Ücret dışı tarife</th></tr></thead>
<tbody>
<tr><td>5. dilim başı birikimli vergi</td><td>1.697.500,00 TL</td><td>1.737.500,00 TL</td></tr>
<tr><td>Aşan kısım: 700.000 TL × %40</td><td>280.000,00 TL</td><td>280.000,00 TL</td></tr>
<tr><td><strong>Toplam gelir vergisi</strong></td><td><strong>1.977.500,00 TL</strong></td><td><strong>2.017.500,00 TL</strong></td></tr>
<tr><td>Efektif oran</td><td>%32,96</td><td>%33,63</td></tr>
</tbody>
</table>
<p>Matrah ne kadar yükselirse yükselsin efektif oran %40\'a ulaşmaz; çünkü alt dilimlerdeki tutarlar her zaman düşük oranlarla vergilenmeye devam eder. İki tarife arasındaki 40.000 TL fark da sabit kalır: bu fark, ücret dışı tarifede 1.000.000 – 1.500.000 TL arasındaki 500.000 TL\'nin %27 yerine %35 ile vergilenmesinden doğar (500.000 × %8).</p>

<h2>Tarife her yıl nasıl güncellenir?</h2>
<p>GVK md. 104\'e göre dilim tutarları her yıl, önceki yıl için Vergi Usul Kanunu uyarınca ilan edilen yeniden değerleme oranında artırılır; oranlar ise kanunla değiştirilmedikçe aynı kalır. Güncel tutarlar her yıl sonunda yayımlanan Gelir Vergisi Genel Tebliği ile ilan edilir. Bir yılın gelirleri için her zaman o yılın tarifesi kullanılır: 2026 yılında elde edilen gelirler 2027 Mart ayında beyan edilse de 2026 tarifesiyle vergilenir. Yeniden değerleme oranının seyri için <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a>, sonraki yılın tarifesi için <a href="/oranlar/gelir-vergisi-dilimleri">gelir vergisi dilimleri oran sayfasına</a> gidin.</p>
<p>Dilim dilim döküm, efektif ve marjinal oran <a href="/araclar/gelir-vergisi-hesaplama">Gelir Vergisi Hesaplama</a> aracında; aylık bordrodaki kümülatif matrah ve asgari ücret istisnasıyla birlikte hesap <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracında.</p>

<h2>Kümülatif matrahla üst dilime geçiş</h2>
<ul>
<li>Dilimler yıllık matraha uygulanır. Aylık bordroda yıl başından itibaren kümülatif matrah izlenir; çalışan yıl içinde üst dilime geçtikçe kesinti artar.</li>
<li>Bir üst dilime geçmek tüm gelirin yüksek oranla vergilenmesi demek değildir; yalnızca sınırı aşan kısım yüksek oranla vergilenir.</li>
<li>Asgari ücrete isabet eden gelir vergisi ücretlerde istisnadır; bu tablo istisna uygulanmadan önceki tarifeyi gösterir.</li>
<li>Tarife her yıl yeniden değerleme oranına göre güncellenir. Geçmiş yılların beyanında o yılın tarifesi kullanılır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 103 ve md. 104; 2026 tutarları 31.12.2025 tarihli Resmî Gazete\'de yayımlanan 332 Seri No.lu Gelir Vergisi Genel Tebliği ile belirlenmiştir. Sayfadaki tablolar, hesaplama araçlarının kullandığı güncel tarifeden otomatik üretilir.</p>',
    'serbest-meslek-makbuzu-hesaplama' => '<h2>Serbest meslek makbuzu nasıl hesaplanır?</h2>
<p>Avukat, mali müşavir, mimar, mühendis, doktor, danışman gibi serbest meslek erbabı her tahsilat için serbest meslek makbuzu (SMM) ya da elektronik ortamda e-SMM düzenler. Makbuzun merkezinde <strong>brüt ücret</strong> bulunur. Gelir vergisi stopajı ve KDV bu brüt tutar üzerinden ayrı ayrı hesaplanır:</p>
<ol>
<li><strong>Brüt ücret</strong> belirlenir. Anlaşma net tutar üzerinden yapıldıysa brüt tutar nette geriye doğru bulunur.</li>
<li><strong>Gelir vergisi stopajı</strong> brüt ücretin %20\'sidir. Ödemeyi yapan şirket veya vergi sorumlusu bu tutarı keser ve muhtasar beyanname ile vergi dairesine yatırır.</li>
<li><strong>Net ücret</strong>, brüt ücretten stopaj düşülerek bulunur.</li>
<li><strong>KDV</strong> brüt ücret üzerinden hesaplanır; genel oran %20\'dir.</li>
<li><strong>Tahsil edilecek toplam</strong>, net ücrete KDV eklenerek bulunur. Serbest meslek erbabının hesabına giren tutar budur.</li>
</ol>
<p>Araç üç yönden çalışır: brüt ücreti biliyorsanız brütten nete, eline geçecek tutarı biliyorsanız netten brüte, müşteriden alınacak toplamı biliyorsanız tahsil edilecek tutardan geriye hesap yapar.</p>

<h2>Formül</h2>
<p>Stopaj oranı <code>s</code>, KDV oranı <code>k</code> olmak üzere:</p>
<ul>
<li>Stopaj = Brüt × s, KDV = Brüt × k</li>
<li>Net = Brüt × (1 − s)</li>
<li>Tahsil edilecek = Brüt × (1 − s + k)</li>
<li>Netten brüte: Brüt = Net ÷ (1 − s)</li>
<li>Tahsil edilecekten brüte: Brüt = Tahsil ÷ (1 − s + k)</li>
</ul>
<p>Stopaj ve KDV oranlarının ikisi de %20 olduğunda <code>1 − s + k = 1</code> olur; yani tahsil edilecek toplam brüt ücrete eşittir. Bu, uygulamada en çok karıştırılan noktadır: müşteri brüt ücret kadar öder, ancak bunun bir kısmını stopaj olarak vergi dairesine, kalanını serbest meslek erbabına öder. Araç her tutarı kuruşa yuvarlar; net ücret, yuvarlanmış brüt ile yuvarlanmış stopaj farkı olarak bulunduğu için makbuz satırları her zaman birbirini tutar.</p>

<h2>Örnek hesaplama</h2>
<p>Bir mali müşavir, anonim şirket müşterisine aylık danışmanlık hizmeti veriyor ve brüt ücret 10.000 TL.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Brüt ücret</td><td>—</td><td>10.000,00 TL</td></tr>
<tr><td>Gelir vergisi stopajı</td><td>10.000 × %20</td><td>2.000,00 TL</td></tr>
<tr><td>Net ücret</td><td>10.000 − 2.000</td><td>8.000,00 TL</td></tr>
<tr><td>KDV</td><td>10.000 × %20</td><td>2.000,00 TL</td></tr>
<tr><td>Tahsil edilecek toplam</td><td>8.000 + 2.000</td><td>10.000,00 TL</td></tr>
</tbody>
</table>
<p>Netten brüte örnek: avukat, elinde 15.000 TL kalacak şekilde anlaştıysa brüt ücret 15.000 ÷ 0,80 = 18.750,00 TL olur. Stopaj 3.750,00 TL, KDV 3.750,00 TL, tahsil edilecek toplam 18.750,00 TL\'dir.</p>
<p>Müşteri vergi sorumlusu değilse (örneğin ticari faaliyeti olmayan bir gerçek kişi) stopaj yapılmaz. Brüt ücret 10.000 TL ise KDV 2.000 TL eklenir ve tahsil edilecek toplam 12.000 TL olur. Bu durum için formdaki "Stopaj yapılmayacak" kutusunu işaretleyin.</p>

<h2>Tahsil edilecek tutardan geriye hesap</h2>
<p>Müşteriyle "toplam şu kadar ödenecek" şeklinde anlaşıldığında makbuzdaki brüt ücret, tahsil edilecek tutarın <code>1 − s + k</code> katsayısına bölünmesiyle bulunur. Katsayı stopaj ve KDV durumuna göre değiştiği için aynı tahsilat farklı brüt ücretlere karşılık gelir:</p>
<table>
<thead><tr><th>Durum</th><th>Katsayı</th><th>Tahsil edilecek</th><th>Brüt ücret</th></tr></thead>
<tbody>
<tr><td>Stopaj %20, KDV %20</td><td>1,00</td><td>10.000,00 TL</td><td>10.000,00 TL</td></tr>
<tr><td>Stopaj yok, KDV %20</td><td>1,20</td><td>12.000,00 TL</td><td>10.000,00 TL</td></tr>
<tr><td>Stopaj %20, KDV yok</td><td>0,80</td><td>8.000,00 TL</td><td>10.000,00 TL</td></tr>
</tbody>
</table>
<p>Tablodaki üç durumda da brüt ücret 10.000 TL\'dir; değişen, müşterinin serbest meslek erbabına ödediği tutardır. Bu yüzden teklif verirken tutarın brüt mü, net mi, yoksa KDV dahil tahsilat mı olduğunu açıkça yazmak sonradan çıkacak farkları önler.</p>

<h2>Stopajın beyanı ve yıllık beyannamede mahsubu</h2>
<p>Stopajı kesen müşteri, kesintiyi ödemenin yapıldığı dönemin muhtasar ve prim hizmet beyannamesiyle beyan eder. Serbest meslek erbabı da yıl sonunda tüm serbest meslek kazancını yıllık gelir vergisi beyannamesiyle beyan eder ve yıl içinde adına kesilen stopajları hesaplanan vergiden düşer. Geçici vergi dönemlerinde de o döneme kadar kesilen stopaj, hesaplanan geçici vergiden mahsup edilir.</p>
<p>Örnekteki mali müşavir aynı müşteriye yıl boyunca her ay 10.000 TL brüt ücretle makbuz keserse yıllık brüt hasılat 120.000 TL, kesilen stopaj 24.000 TL, tahsil ettiği net ücret 96.000 TL ve beyan edeceği KDV 24.000 TL olur. Yıllık beyannamede hasılattan giderler düşülerek kazanç bulunur, bu kazanca gelir vergisi tarifesi uygulanır ve 24.000 TL stopaj mahsup edilir. Tarifeye göre vergiyi görmek için <a href="/araclar/gelir-vergisi-hesaplama">Gelir Vergisi Hesaplama</a> aracını kullanabilirsiniz. Makbuza tutarı yazıyla yazmak için <a href="/araclar/tutari-yaziya-cevirme">Tutarı Yazıya Çevirme</a> aracı kullanılabilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Stopaj yalnızca ödemeyi yapan taraf vergi kesintisi yapmakla yükümlüyse (şirketler, ticari kazanç sahipleri, kamu idareleri, diğer serbest meslek erbabı gibi) uygulanır. Son tüketiciye kesilen makbuzda stopaj satırı boş kalır.</li>
<li>KDV mükellefi olmayan ya da KDV\'den istisna bir hizmet sunanlar için KDV oranını %0 seçin.</li>
<li>Bazı alıcılara verilen bazı hizmetlerde KDV tevkifatı da uygulanabilir. Bu araç KDV tevkifatını hesaba katmaz; tevkifat söz konusuysa <a href="/araclar/kdv-tevkifat-hesaplama">KDV Tevkifatı Hesaplama</a> aracıyla ayrıca kontrol edin.</li>
<li>Kesilen stopaj, serbest meslek erbabının yıllık gelir vergisi beyannamesinde hesaplanan vergiden mahsup edilir; kaybolan bir tutar değildir.</li>
<li>e-SMM kapsamındaysanız makbuz kâğıt yerine elektronik ortamda düzenlenmelidir. Hesap kuralları aynıdır.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 94/2-b: serbest meslek işleri dolayısıyla yapılan ödemelerde %20 tevkifat.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 236: serbest meslek makbuzu düzenleme zorunluluğu.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 1 ve md. 28: serbest meslek faaliyetlerinin KDV\'ye tabi olması ve oranlar.</li>
</ul>',
    'kira-stopaji-hesaplama' => '<h2>Kira stopajı nasıl hesaplanır?</h2>
<p>Bir şirket, esnaf, serbest meslek erbabı ya da kamu idaresi gibi vergi sorumlusu, gerçek kişiden işyeri kiraladığında kira bedelinin tamamını ev sahibine ödemez. Kira sözleşmesindeki <strong>brüt kira</strong> üzerinden %20 gelir vergisi kesintisi (stopaj) yapar, kalan <strong>net kirayı</strong> kiralayana öder ve kestiği vergiyi muhtasar beyanname ile vergi dairesine yatırır.</p>
<ol>
<li>Sözleşmedeki kiranın brüt mü net mi yazıldığını belirleyin. Sözleşmede "net" yazıyorsa vergi brüte tamamlanarak hesaplanır.</li>
<li>Brüt kirayı stopaj oranıyla çarparak stopaj tutarını bulun.</li>
<li>Brüt kiradan stopajı düşerek kiralayana ödenecek net tutarı bulun.</li>
<li>Yıllık ya da dönemlik tutarlar için aylık değerleri ay sayısıyla çarpın.</li>
</ol>

<h2>Formül</h2>
<ul>
<li>Stopaj = Brüt kira × %20</li>
<li>Net kira = Brüt kira − Stopaj = Brüt kira × 0,80</li>
<li>Netten brüte: Brüt kira = Net kira ÷ 0,80</li>
</ul>
<p>Netten brüte hesapta sık yapılan hata, net tutara %20 eklemektir. 20.000 TL net kiraya %20 eklenirse 24.000 TL bulunur; oysa doğru brüt kira 20.000 ÷ 0,80 = 25.000 TL\'dir. 24.000 TL üzerinden kesilen 4.800 TL stopaj sonrası ev sahibine yalnızca 19.200 TL kalır. Araç tutarları kuruşa yuvarlar ve net kirayı brüt ile stopaj farkı olarak bulur.</p>

<h2>Örnek hesaplama</h2>
<p>Bir limited şirket, gerçek kişiden aylık brüt 25.000 TL\'ye ofis kiralıyor.</p>
<table>
<thead><tr><th>Kalem</th><th>Aylık</th><th>12 ay</th></tr></thead>
<tbody>
<tr><td>Brüt kira</td><td>25.000,00 TL</td><td>300.000,00 TL</td></tr>
<tr><td>Stopaj (%20)</td><td>5.000,00 TL</td><td>60.000,00 TL</td></tr>
<tr><td>Kiralayana ödenecek net</td><td>20.000,00 TL</td><td>240.000,00 TL</td></tr>
</tbody>
</table>
<p>Şirket her ay ev sahibine 20.000 TL öder, 5.000 TL stopajı ertesi ayın muhtasar ve prim hizmet beyannamesiyle beyan edip öder. Ev sahibinin başka geliri yoksa yıllık 300.000 TL brüt kira, 2026 için geçerli 400.000 TL\'lik beyan sınırının altında kaldığından beyanname vermesi gerekmez; kesilen 60.000 TL stopaj nihai vergi olur. Netten brüte örnek: sözleşmede aylık net 18.000 TL yazıyorsa brüt kira 22.500 TL, stopaj 4.500 TL olur.</p>

<h2>Kiralayan kira gelirini ne zaman beyan eder?</h2>
<p>Stopaja tabi işyeri kira gelirleri, yıllık brüt toplamı GVK md. 103\'teki ikinci gelir dilimi tutarını (2026 gelirleri için 400.000 TL) aşmıyorsa beyan edilmez (GVK md. 86/1-c). Sınır brüt kira üzerinden kontrol edilir; ev sahibine ödenen net tutar değil. Sınır aşılırsa gelirin tamamı ertesi yılın Mart ayında yıllık beyannameyle beyan edilir ve yıl içinde kesilen stopaj hesaplanan vergiden düşülür. Konut kirası, stopajsız kira gelirleri veya başka beyana tabi gelirler de varsa birlikte değerlendirme gerekir; bu durumda GİB\'in kira geliri rehberini esas alın.</p>
<p>Örnek: Aylık brüt kira 40.000 TL ise yıllık brüt kira 480.000 TL, stopaj 96.000 TL ve ödenen net kira 384.000 TL\'dir. Sınır aşıldığından beyan gerekir. Götürü gider yöntemi seçilirse (GVK md. 74) hasılatın %15\'i gider sayılır:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Yıllık brüt kira</td><td>480.000,00 TL</td></tr>
<tr><td>Götürü gider (%15)</td><td>−72.000,00 TL</td></tr>
<tr><td>Vergi matrahı</td><td>408.000,00 TL</td></tr>
<tr><td>Hesaplanan gelir vergisi (ücret dışı tarife)</td><td>72.660,00 TL</td></tr>
<tr><td>Mahsup edilecek stopaj</td><td>−96.000,00 TL</td></tr>
<tr><td><strong>İade edilebilecek fark</strong></td><td><strong>23.340,00 TL</strong></td></tr>
</tbody>
</table>
<p>Bu örnekte yıl içinde kesilen stopaj hesaplanan vergiyi aştığı için fark iade veya mahsup yoluyla geri alınabilir. Kiralayanın başka gelirleri varsa matrah yükselir ve sonuç değişir. Matrahın vergisini dilim dilim görmek için <a href="/araclar/gelir-vergisi-hesaplama">Gelir Vergisi Hesaplama</a> aracını, kira sözleşmesinin damga vergisi için <a href="/araclar/damga-vergisi-hesaplama">Damga Vergisi Hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Konut kirasında stopaj var mı?</h2>
<p>Konut kiralarında kiracı çoğunlukla bir gerçek kişidir ve vergi kesintisi yapmakla yükümlü değildir; bu yüzden stopaj yapılmaz. Ev sahibi kira gelirini yıllık gelir vergisi beyannamesiyle beyan eder ve konut kira istisnasından yararlanabilir. Buna karşılık bir şirket, çalışanına lojman olarak konut kiralıyorsa kiracı vergi sorumlusu olduğu için stopaj uygulanır. Belirleyici olan taşınmazın türünden çok, kirayı ödeyenin vergi sorumlusu olup olmadığıdır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kiralayan bir şirketse (kurumlar vergisi mükellefi) stopaj yapılmaz; şirket KDV\'li fatura keser. Bu araç gerçek kişiden yapılan kiralamalar içindir.</li>
<li>Stopaj yükümlülüğü kiranın nakden ya da hesaben ödendiği ayda doğar. Peşin ödenen yıllık kirada stopajın tamamı ödeme ayında beyan edilir.</li>
<li>Kira ödemelerinin banka veya PTT aracılığıyla yapılması, belgelendirme açısından önemlidir.</li>
<li>Kira artışlarında yeni brüt tutar üzerinden hesap yeniden yapılmalıdır; artış ayından sonraki aylar için aracı yeni tutarla çalıştırın.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 70: gayrimenkul sermaye iradı sayılan kira gelirleri.</li>
<li>193 sayılı Gelir Vergisi Kanunu md. 94/5-a ve 2009/14592 sayılı Bakanlar Kurulu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2009/02/20090203.htm">Resmî Gazete 03.02.2009, sayı 27130</a>; md. 1/5-a): GVK md. 70\'te yazılı mal ve hakların kiralanması karşılığı yapılan ödemelerde %20 tevkifat. Karar sonradan birçok kez değiştirilmiştir; kira ödemelerine ilişkin %20 oranı yürürlüktedir.</li>
<li>193 sayılı Gelir Vergisi Kanunu md. 98: kesilen vergilerin muhtasar beyanname ile beyanı.</li>
</ul>
<p>Kaynak ve kontrol tarihi 22.11.2026: 2009/14592 sayılı Kararın Resmî Gazete metni (md. 1/5-a, %20). 2026\'da yayımlanan tevkifat kararları (11344, 11444 ve 11734 sayılı Cumhurbaşkanı Kararları) başka ödeme türlerine ilişkindir.</p>',
    'kira-geliri-vergisi-hesaplama' => '<h2>Kira geliri vergisi nasıl hesaplanır?</h2>
<p>Konut ya da işyeri kiraya verilerek elde edilen gelir, Gelir Vergisi Kanunu\'na göre gayrimenkul sermaye iradıdır (GVK md. 70) ve tahsil esasına göre vergilendirilir: bir yılın geliri, o yıl içinde fiilen tahsil edilen kiralardır (GVK md. 72). Hesap dört adımda yapılır.</p>
<ol>
<li><strong>Konut istisnası:</strong> Konut kira gelirinin yıllık istisna tutarı kadarı vergiden istisnadır (GVK md. 21). İstisna yalnız konuta uygulanır, işyeri kirasına uygulanmaz ve birden fazla konut varsa toplam gelire bir kez uygulanır.</li>
<li><strong>Beyan kontrolü:</strong> İstisnayı aşan konut kirası her zaman beyan edilir. Stopaj kesilmeyen işyeri kirası, tevkifata ve istisnaya konu olmayan diğer menkul ve gayrimenkul sermaye iratlarıyla (ör. yurt dışından elde edilen faiz veya kâr payı) birlikte toplamı stopajsız gelirler için belirlenen sınırı aşmıyorsa beyan edilmez; başka bir gelir nedeniyle beyanname verilse bile beyannameye katılmaz (GVK md. 86/1-d). Toplam sınırı aşarsa bu gelirlerin tamamı beyana girer. Kiracının %20 stopaj kestiği işyeri kirası, brüt tutarı ile beyana dahil edilen diğer gelirlerin toplamı ücret dışı tarifenin ikinci dilim tutarını aşmıyorsa beyana katılmaz; stopaj nihai vergi olur (GVK md. 86/1-c).</li>
<li><strong>Gider indirimi:</strong> Götürü gider yönteminde istisna düşüldükten sonra kalan hasılatın %15\'i, gerçek gider yönteminde belgeli giderlerin vergiye tabi hasılata isabet eden kısmı indirilir (GVK md. 74).</li>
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
<p>2026 gelirleri için 1.500.000 TL\'lik istisna sınırı, kanundaki "ücret tarifesinin üçüncü dilim tutarı" ifadesinden türetilmiştir; araç bu sınırı ve beyan sınırlarını sabit yazmaz, seçilen yılın gelir vergisi tarifesinden okur. 31 Temmuz 2027 cumartesiye denk geldiği için ikinci taksit 2 Ağustos 2027 pazartesiye kayar.</p>

<h2>Formül</h2>
<ul>
<li>Vergiye tabi hasılat = Konut kirası − konut istisnası + beyana dahil işyeri kirası</li>
<li>Götürü gider = Vergiye tabi hasılat × %15</li>
<li>Gerçek gider (indirilebilir) = Toplam gider × Vergiye tabi hasılat ÷ Toplam hasılat</li>
<li>Matrah = Vergiye tabi hasılat − gider (+ beyana giren stopajsız menkul sermaye iradı ve diğer gelirler)</li>
<li>Ödenecek vergi = Tarifeye göre vergi − mahsup edilecek stopaj; iki eşit taksit</li>
</ul>

<h2>Örnek hesaplama (GİB rehberi)</h2>
<p>GİB\'in 2025 gelirleri için hazırladığı kira geliri rehberindeki örnekte mükellef 432.000 TL konut ve 720.000 TL brüt işyeri kira geliri elde etmiş, işyeri kirasından 144.000 TL stopaj kesilmiştir. Başka geliri yoktur ve götürü gideri seçmiştir. Gelir toplamı 1.152.000 TL ile 1.200.000 TL\'lik sınırın altında kaldığından konut istisnası uygulanır. İstisnayı aşan 385.000 TL konut kirası ile işyeri kirasının toplamı 330.000 TL\'yi aştığından işyeri kirası da beyana girer.</p>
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
<p>Birlikte gelir örneği (2025 gelirleri): 96.000 TL konut, 120.000 TL stopajlı ve 12.000 TL stopajsız işyeri kirası, götürü gider. İstisnayı aşan 49.000 TL konut kirası beyan edilir; götürü gider sonrası matrah 41.650 TL\'dir. Stopaj kesilmeyen başka sermaye iradı olmadığından 12.000 TL\'lik stopajsız kira 18.000 TL\'yi aşmaz, beyana girmez ve stopajlı kira kontrolüne de eklenmez. Kontrol toplamı 120.000 + 49.000 = 169.000 TL, 330.000 TL\'nin altında kaldığından stopajlı işyeri kirası da beyan dışında kalır.</p>
<p>2026 gelirleri için bir örnek: 300.000 TL konut ve 480.000 TL brüt işyeri kirası (96.000 TL stopaj), götürü gider. İstisna 58.000 TL, vergiye tabi hasılat 722.000 TL, götürü gider 108.300 TL, matrah 613.700 TL, hesaplanan vergi 128.199 TL; stopaj düşüldükten sonra 32.199 TL ödenir, taksitler 16.099,50 TL\'dir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Ticari, zirai veya mesleki kazancını beyan etmek zorunda olanlar ile ücret, faiz, kâr payı ve kira gibi gelirlerinin gayrisafi toplamı ücret tarifesinin üçüncü dilimini aşanlar konut istisnasından yararlanamaz. Toplama beyan edilmeyen gelirler de girer.</li>
<li>Konut kirasını hiç ya da eksik beyan edenler istisnadan yararlanamaz; istisna için beyanın süresinde yapılması gerekir.</li>
<li>Gider yöntemi tüm taşınmazlar için birlikte seçilir. Götürü gideri seçen, iki yıl geçmeden gerçek gidere dönemez; hak kiralayanlar götürü gider kullanamaz.</li>
<li>7566 sayılı Kanun\'la 2025 gelirlerinden itibaren konutlarda iktisapla ilgili borç faizi gerçek gider olarak indirilemez; işyerinde faiz indirimi sürer. Konutun iktisap bedelinin %5\'ini beş yıl süreyle indirme imkânı ise bu değişiklikten önce de GVK md. 74/1-4\'te bulunuyordu ve devam eder.</li>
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
<p>Son kontrol tarihi 23.11.2026.</p>',
    'kurumlar-vergisi-hesaplama' => '<h2>Kurumlar vergisi nasıl hesaplanır?</h2>
<p>Kurumlar vergisi, sermaye şirketleri, kooperatifler ve diğer kurumların bir hesap döneminde elde ettiği kurum kazancı üzerinden alınır (5520 sayılı Kurumlar Vergisi Kanunu, KVK). Hesap, ticari bilanço kâr ya da zararından başlar ve beyannamedeki sırayla matraha ulaşılır.</p>
<ol>
<li>Ticari bilanço kârına (veya zararına) kanunen kabul edilmeyen giderler (KKEG) eklenir. Bu tutar, indirim ve istisnalar düşülmeden önceki kurum kazancıdır.</li>
<li>Zarar olsa dahi indirilecek istisna ve indirimler düşülür (ör. yurt içi iştirak kazançları, emisyon primi, taşınmaz ve iştirak hissesi satış kazancı istisnası).</li>
<li>Sonuç pozitifse son beş yılın geçmiş yıl zararları, ardından yalnız kazanç varsa indirilebilen istisna ve indirimler (Ar-Ge, bağış ve yardımlar, yatırım indirimi vb.) düşülür. Kalan tutar kurumlar vergisi matrahıdır.</li>
<li>Matraha kurumun oranı uygulanır; indirimli oranlar yalnız ilgili kazanç payına uygulanır.</li>
<li>Hesaplanan vergi, yurt içi asgari kurumlar vergisiyle karşılaştırılır ve büyük olan tahakkuk eder. Yıl içinde ödenen geçici vergi ve kesilen stopajlar mahsup edilir; kalan ödenir, fazlası iade edilir.</li>
</ol>

<h2>Oranlar (2025–2027 hesap dönemleri)</h2>
<table>
<thead><tr><th>Uygulama</th><th>Oran</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Genel oran</td><td>%25</td><td>KVK md. 32/1</td></tr>
<tr><td>Finansal kurumlar: bankalar, finansal kiralama, faktoring ve finansman şirketleri, ödeme ve elektronik para kuruluşları, yetkili döviz müesseseleri, varlık yönetim şirketleri, sermaye piyasası kurumları, sigorta, reasürans ve emeklilik şirketleri</td><td>%30</td><td>KVK md. 32/1</td></tr>
<tr><td>6361 sayılı Kanun kapsamındaki tasarruf finansman şirketleri</td><td>%30</td><td>KVK md. 32/1</td></tr>
<tr><td>3996 sayılı Kanun kapsamında yap-işlet-devret ve 6428 sayılı Kanun kapsamında kamu özel iş birliği modeliyle gerçekleştirilen projelerde sözleşmenin tarafı olan şirketler (2025 ve sonraki dönem kazançları)</td><td>%30</td><td>KVK md. 32/1 (7524 sayılı Kanun md. 35, RG 02.08.2024)</td></tr>
<tr><td>İhracat kazancı</td><td>5 puan indirimli</td><td>KVK md. 32/7</td></tr>
<tr><td>Sanayi sicil belgeli üretim kazancı, 2025 ve 2026 (ihracata isabet eden kısım hariç)</td><td>1 puan indirimli</td><td>KVK md. 32/8 (7351 sayılı Kanun)</td></tr>
<tr><td>Sanayi sicil belgeli ve fiilen üretim yapan kurumların münhasıran üretimden, zirai üretim yapan kurumların münhasıran zirai üretimden elde ettikleri kazanç, 2027 ve sonrası (ihraç edilen ürünlerin kazancı dahil; bu kazanca ayrıca ihracat indirimi uygulanmaz). Kıymetli maden rafinerileri, petrol rafinerileri, tütün mamulleri ve alkollü içki üreticileri hariç</td><td>12,5 puan indirimli: %12,5 (halka arz indirimiyle %10,5)</td><td>KVK md. 32/8 (7582 sayılı Kanun md. 8, RG 04.06.2026; istisna sektörler 7599 sayılı Kanun md. 11, RG 10.12.2026); 26 Seri No.lu KVK Genel Tebliği (RG 04.07.2026)</td></tr>
<tr><td>Payları ilk kez halka arz edilen kurumlar (5 hesap dönemi; finansal kurumlar hariç; tasarruf finansman şirketleri ile YİD/KÖİ şirketleri hariç listesinde yer almaz)</td><td>2 puan indirimli</td><td>KVK md. 32/6</td></tr>
<tr><td>Yurt içi asgari kurumlar vergisi</td><td>%10</td><td>KVK md. 32/C</td></tr>
</tbody>
</table>

<h2>Formül</h2>
<ul>
<li>Matrah = Ticari kâr + KKEG − zarar olsa dahi indirilecekler − geçmiş yıl zararları − diğer istisna ve indirimler</li>
<li>Hesaplanan vergi = Matrah × oran − (matrahtaki ihracat payı × 5 puan + matrahtaki üretim payı × üretim puanı (2026\'ya kadar 1, 2027\'den itibaren 12,5) + halka arz için matrah × 2 puan)</li>
<li>Matrahtaki ihracat (üretim) payı = Matrah × (ihracat (üretim) kazancı ÷ ticari bilanço kârı); pay ilgili kazancı aşamaz</li>
<li>Asgari vergi = (Ticari kâr + KKEG − asgari matrahtan düşülebilen istisnalar − mahsup edilen geçmiş yıl zararı) × %10 − indirimli oran nedeniyle alınmayan vergi</li>
<li>Tahakkuk eden vergi = Hesaplanan vergi ile asgari verginin büyüğü</li>
<li>Ödenecek = Tahakkuk eden vergi − geçici vergi − stopajlar</li>
</ul>
<p>İndirimli oranlar en fazla matrah kadar uygulanır: geçmiş yıl zararları matrahı küçülttüyse ihracat kazancının matrahı aşan kısmına indirim uygulanmaz. Asgari vergiden düşülen "alınmayan vergi" de bu sınırla hesaplanan tutardır.</p>
<p>İhracat ve üretim alanlarına kazancın kendisi değil, <strong>matrah içindeki payı</strong> yazılır. Bu pay uygulamada oranlamayla bulunur: İndirimli orana tabi matrah = Kurumlar vergisi matrahı × (İhracat kazancı ÷ Ticari bilanço kârı); üretim kazancı için de aynı oranlama yapılır. Örneğin ticari bilanço kârı 10.000.000 TL, bunun 4.000.000 TL\'si ihracat kazancı ve matrahı 7.500.000 TL olan şirkette ihracat alanına 7.500.000 × (4.000.000 ÷ 10.000.000) = 3.000.000 TL yazılır.</p>

<h2>Örnek hesaplama</h2>
<p>2026 hesap döneminde ticari bilanço kârı 10.000.000 TL, KKEG 500.000 TL, geçmiş yıl zararı 2.000.000 TL ve asgari matrahtan düşülemeyen istisna ve indirimleri 6.000.000 TL olan, genel orana tabi bir şirket yıl içinde 600.000 TL geçici vergi ödemiştir. Tabloda geçmiş yıl zararının asgari matrahtan düşüldüğü (Danıştay iptal kararı) ve düşülmediği (tebliğ görüşü) iki hesap yan yanadır.</p>
<table>
<thead><tr><th>Kalem</th><th>Zarar düşülür</th><th>Zarar düşülmez</th></tr></thead>
<tbody>
<tr><td>Kurum kazancı (10.000.000 + 500.000)</td><td>10.500.000,00 TL</td><td>10.500.000,00 TL</td></tr>
<tr><td>Geçmiş yıl zararı</td><td>−2.000.000,00 TL</td><td>−2.000.000,00 TL</td></tr>
<tr><td>Diğer istisna ve indirimler</td><td>−6.000.000,00 TL</td><td>−6.000.000,00 TL</td></tr>
<tr><td>Kurumlar vergisi matrahı</td><td>2.500.000,00 TL</td><td>2.500.000,00 TL</td></tr>
<tr><td>Hesaplanan kurumlar vergisi (%25)</td><td>625.000,00 TL</td><td>625.000,00 TL</td></tr>
<tr><td>Asgari vergi matrahı</td><td>8.500.000,00 TL</td><td>10.500.000,00 TL</td></tr>
<tr><td>Asgari kurumlar vergisi (%10)</td><td>850.000,00 TL</td><td>1.050.000,00 TL</td></tr>
<tr><td>Tahakkuk eden vergi (büyük olan)</td><td>850.000,00 TL</td><td>1.050.000,00 TL</td></tr>
<tr><td>Mahsup edilen geçici vergi</td><td>−600.000,00 TL</td><td>−600.000,00 TL</td></tr>
<tr><td><strong>Ödenecek kurumlar vergisi</strong></td><td><strong>250.000,00 TL</strong></td><td><strong>450.000,00 TL</strong></td></tr>
</tbody>
</table>
<p>Asgari matrahtan düşülemeyen indirimler matrahı küçülttüğü için iki yöntemde de asgari vergi devreye girer; eklenen fark zarar düşüldüğünde 225.000 TL, düşülmediğinde 425.000 TL\'dir. Aynı şirketin indirimleri olmasaydı ve geçmiş yıl zararı 8.000.000 TL olsaydı matrah yine 2.500.000 TL ve hesaplanan vergi 625.000 TL olurdu: zarar düşüldüğünde asgari vergi 2.500.000 × %10 = 250.000 TL\'de kaldığından fark çıkmaz, düşülmediğinde ise asgari vergi 1.050.000 TL\'ye ulaşır ve 425.000 TL fark eklenir.</p>
<p>2027 üretim örneği (26 Seri No.lu tebliğdeki örnek): ticari bilanço kârı 2.000.000 TL (1.400.000 TL\'si sanayi sicil belgeli üretimden), KKEG 500.000 TL, geçmiş yıl zararı 1.200.000 TL ise matrah 1.300.000 TL, üretim payı 1.300.000 × (1.400.000 ÷ 2.000.000) = 910.000 TL olur. Vergi 910.000 × %12,5 + 390.000 × %25 = 113.750 + 97.500 = 211.250 TL\'dir; araçta %25 ile 325.000 TL hesaplanır, 910.000 × 12,5 puan = 113.750 TL alınmayan vergi düşülür. Asgari vergi (zarar düşüldüğünde) 130.000 − 113.750 = 16.250 TL\'de kaldığından 211.250 TL tahakkuk eder. Aynı şirket ilk kez halka arz edilmiş olsaydı üretim payı %10,5, kalan matrah %23 ile vergilenirdi.</p>
<p>Geçmiş yıl zararı olmayan ihracatçı örneği: kâr 8.000.000 TL, KKEG 200.000 TL ve matrah içindeki ihracat kazancı payı 5.000.000 TL ise matrah 8.200.000 TL, %25 vergi 2.050.000 TL, ihracat indirimi 250.000 TL, hesaplanan vergi 1.800.000 TL olur; asgari vergi 820.000 − 250.000 = 570.000 TL\'de kaldığından 1.800.000 TL tahakkuk eder.</p>

<h2>Asgari kurumlar vergisi kimlere uygulanmaz?</h2>
<p>Faaliyete başlanan hesap döneminden itibaren ilk üç hesap dönemi (birleşme, devir, bölünme veya tür değişikliğiyle kurulanlar hariç), kazancı GVK md. 113 kapsamında hasılat esasına göre belirlenen kurumlar ve vergiden muaf kurumlar asgari vergiye tabi değildir. Asgari matrahtan düşülebilen istisna ve indirimler kanunda sayılıdır (yurt içi iştirak kazançları, emisyon primi, teknoloji geliştirme bölgesi ve Ar-Ge kazançları, yurt dışı kaynaklı istisnalar (KVK 5/1-b, c, h vb.) gibi; 7582 sayılı Kanunla eklemeler yapılmıştır). Bu tutarları araçta ayrı alana girin.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Geçmiş yıl zararının asgari matrahtan düşülemeyeceğine ilişkin 23 Seri No.lu Kurumlar Vergisi Genel Tebliği hükümleri (32.5.4 ve 32.5.6 bölümleri), Danıştay 3. Dairesinin 25.11.2025 tarihli, E.2024/5700 K.2025/4831 sayılı kararıyla iptal edilmiştir (öncesinde 10.02.2025 tarihli yürütmeyi durdurma kararı ve VDDK\'nin 09.04.2025 tarihli itiraz reddi). Araç bu nedenle normal hesapta mahsup edilen zararı asgari matrahtan da düşer; tebliğ henüz düzeltilmediği için tebliğ görüşüyle hesap da seçilebilir. GİB 2025 kurumlar vergisi beyanname programı da geçmiş yıl zararını asgari matrahtan düşmektedir (01.04.2026 ek duyurusu).</li>
<li>Eski teşvik belgelerinde yatırıma katkı tutarı kullanımından kaynaklanan ve asgari kurumlar vergisinden düşülen vergi (KVK md. 32/C-3) araçta hesaplanmaz.</li>
<li>2027 ve sonraki dönemlerde sanayi sicil belgeli ve fiilen üretim yapan kurumların münhasıran üretim faaliyetinden (zirai üretim yapan kurumların münhasıran zirai üretimden) elde ettikleri kazançlara %12,5 oran uygulanır ve bu kazanca ihracat indirimi ayrıca uygulanmaz (KVK md. 32/8, 7582 sayılı Kanun). 26 Seri No.lu tebliğ bunu genel orandan 12,5 puan indirim olarak uygular; halka arz indirimi önce uygulandığından halka arz edilen kurumda oran %10,5\'tir. Ticari kârın yalnız bir kısmı üretimden geliyorsa indirim, matrahın üretim kazancı ÷ ticari bilanço kârı oranındaki kısmına uygulanır; birden fazla üretim faaliyetinin kâr ve zararları birlikte değerlendirilir, toplamı zararsa indirim yoktur.</li>
<li>7599 sayılı Kanunun 11. maddesi (Resmî Gazete 10.12.2026, sayı 33456) kıymetli maden rafinerileri, petrol rafinerileri, tütün mamulleri ve alkollü içki üreticilerini md. 32/8\'deki %12,5 oranın kapsamı dışına çıkardı. Değişiklik 2027 ve sonraki dönem kazançlarına uygulanır (özel hesap döneminde 2027\'de başlayan dönem). Araç sektör ayrımı yapmaz; bu kurumlarda üretim kazancı alanını boş bırakın.</li>
<li>%30 oranlı kurumların (finansal kurumlar, tasarruf finansman ve YİD/KÖİ şirketleri) 2027 ve sonrası üretim kazancına uygulanacak oran netleşmemiştir: kanun oranı %12,5 olarak belirlerken tebliğ 12,5 puan indirimden söz eder ve yalnız %25 oranlı örnek verir. Araç bu durumda hesap yapmaz.</li>
<li>Yatırım teşvik belgeli indirimli vergi (KVK md. 32/A), yurt dışı vergi mahsubu ve özel hesap dönemleri hesaba katılmaz; sonuç tahminidir. Beyanname öncesi sonucu mali müşavirinizle kontrol edin.</li>
<li>Beyanname, hesap dönemini izleyen dördüncü ayın sonuna kadar verilir ve vergi aynı süre içinde ödenir; takvim yılında son gün 30 Nisan\'dır.</li>
</ul>

<p>Asgari vergi karşılaştırmasının ayrıntısı <a href="/araclar/asgari-kurumlar-vergisi-hesaplama">asgari kurumlar vergisi hesaplama</a>, yabancı kaynak giderlerinin kanunen kabul edilmeyen kısmı <a href="/araclar/finansman-gider-kisitlamasi-hesaplama">finansman gider kısıtlaması hesaplama</a> aracındadır.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 6, 9, 10, 11, 32, 32/C, 34; 7456, 7524 ve 7582 sayılı Kanunlar.</li>
<li>Kurumlar Vergisi Genel Tebliği (Seri No: 1) ile 23 ve 26 Seri No.lu değişiklik tebliğleri.</li>
</ul>
<p>Son kontrol tarihi 05.12.2026.</p>',
    'gecici-vergi-hesaplama' => '<h2>Geçici vergi nedir?</h2>
<p>Geçici vergi, ticari kazanç veya serbest meslek kazancı elde eden gelir vergisi mükelleflerinin ve kurumlar vergisi mükelleflerinin, yıllık vergiye mahsup edilmek üzere yıl içinde peşin ödediği vergidir. Gelir vergisi yönünden dayanağı 193 sayılı Gelir Vergisi Kanunu\'nun (GVK) mükerrer 120. maddesi, kurumlar vergisi yönünden 5520 sayılı Kurumlar Vergisi Kanunu\'nun (KVK) 32. maddesidir. Basit usulde vergilendirilenler, zirai kazanç sahipleri ve yalnızca ücret, kira veya menkul sermaye iradı elde edenler geçici vergi ödemez.</p>
<p>Geçici vergi üçer aylık dönemler hâlinde ve <strong>kümülatif</strong> olarak hesaplanır: 1. dönem Ocak–Mart, 2. dönem Ocak–Haziran, 3. dönem Ocak–Eylül, 4. dönem Ocak–Aralık kazancını kapsar. 7338 sayılı Kanun 2022–2024 yıllarında 4. dönem geçici vergiyi kaldırmıştı; 7566 sayılı Kanun (RG 19.12.2025) ile 01.01.2025 tarihinden itibaren başlayan dönemlerden geçerli olmak üzere dört dönemli uygulamaya dönüldü. Bu yüzden 2025 yılının 4. dönemi için de beyanname verilir.</p>

<h2>Geçici vergi nasıl hesaplanır?</h2>
<ol>
<li>Yıl başından dönem sonuna kadarki ticari bilanço kârına (veya zararına) kanunen kabul edilmeyen giderler (KKEG) eklenir.</li>
<li>İstisna ve indirimler, ardından mahsup edilecek geçmiş yıl zararları düşülür. Kalan tutar geçici vergi matrahıdır; sonuç negatifse matrah sıfırdır.</li>
<li>Matraha oran uygulanır. Gerçek kişilerde oran, GVK md. 103 tarifesinin ilk gelir dilimine uygulanan orandır (2025 ve 2026 için %15); artan oranlı tarife uygulanmaz. Kurumlarda o dönemin kurumlar vergisi oranı uygulanır.</li>
<li>Kurumlarda hesaplanan vergi, aynı dönemin asgari kurumlar vergisiyle karşılaştırılır; büyük olan esas alınır (KVK md. 32/C-4).</li>
<li>Bulunan kümülatif vergiden önceki dönemlerde ödenen geçici vergi ve dönem başından itibaren kesilen stopajlar düşülür. Sonuç pozitifse ödenir; negatifse bu dönem ödeme çıkmaz ve fark iade edilmez.</li>
</ol>

<h2>Oranlar</h2>
<table>
<thead><tr><th>Mükellef</th><th>Geçici vergi oranı</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Gerçek kişi (ticari kazanç, serbest meslek kazancı)</td><td>%15 (tarifenin ilk dilim oranı)</td><td>GVK mük. md. 120, md. 103</td></tr>
<tr><td>Kurum (genel oran)</td><td>%25</td><td>KVK md. 32/1-2</td></tr>
<tr><td>Finansal kurumlar, tasarruf finansman şirketleri, YİD/KÖİ sözleşme tarafı şirketler</td><td>%30</td><td>KVK md. 32/1-2</td></tr>
<tr><td>İhracat kazancı / sanayi sicil belgeli üretim kazancı / ilk kez halka arz</td><td>5 / 1 / 2 puan indirimli (2025–2026)</td><td>KVK md. 32/6, 32/7, 32/8</td></tr>
<tr><td>Sanayi sicil belgeli ve zirai üretim kazancı (2027 ve sonrası; ihraç edilen ürünlerin kazancı dahil, ayrıca ihracat indirimi yok; kıymetli maden rafinerileri, petrol rafinerileri, tütün mamulleri ve alkollü içki üreticileri hariç)</td><td>12,5 puan indirimli: %12,5 (halka arz indirimiyle %10,5)</td><td>KVK md. 32/8 (7582 sayılı Kanun; istisna sektörler 7599 sayılı Kanun md. 11); 26 Seri No.lu KVK Genel Tebliği</td></tr>
<tr><td>Yurt içi asgari kurumlar vergisi</td><td>%10</td><td>KVK md. 32/C</td></tr>
</tbody>
</table>
<p>Gerçek kişilerin geçici vergi matrahı ne kadar yüksek olursa olsun oran %15\'tir. Yıllık beyannamede ise artan oranlı tarife uygulanır ve yıl içinde ödenen geçici vergi hesaplanan gelir vergisinden mahsup edilir.</p>

<h2>Örnek hesaplama</h2>
<p>Genel orana (%25) tabi bir şirketin 2026 yılında kümülatif geçici vergi matrahları sırasıyla 1.000.000 TL, 2.500.000 TL, 2.000.000 TL ve 4.000.000 TL olsun. KKEG, istisna, geçmiş yıl zararı ve stopaj yoktur; asgari kurumlar vergisi (%10) her dönem hesaplanan verginin altında kalır.</p>
<table>
<thead><tr><th>Dönem</th><th>Kümülatif matrah</th><th>Hesaplanan (%25)</th><th>Önceki dönemlerde ödenen</th><th>Ödenecek</th><th>Ödeme son günü</th></tr></thead>
<tbody>
<tr><td>1. dönem (Ocak–Mart)</td><td>1.000.000,00 TL</td><td>250.000,00 TL</td><td>0,00 TL</td><td>250.000,00 TL</td><td>18.05.2026</td></tr>
<tr><td>2. dönem (Ocak–Haziran)</td><td>2.500.000,00 TL</td><td>625.000,00 TL</td><td>250.000,00 TL</td><td>375.000,00 TL</td><td>17.08.2026</td></tr>
<tr><td>3. dönem (Ocak–Eylül)</td><td>2.000.000,00 TL</td><td>500.000,00 TL</td><td>625.000,00 TL</td><td>0,00 TL</td><td>17.11.2026</td></tr>
<tr><td>4. dönem (Ocak–Aralık)</td><td>4.000.000,00 TL</td><td>1.000.000,00 TL</td><td>625.000,00 TL</td><td>375.000,00 TL</td><td>17.02.2027</td></tr>
</tbody>
</table>
<p>3. dönemde kümülatif kâr azaldığı için hesaplanan vergi önceki ödemelerin altında kalır; ödeme çıkmaz ve fazla ödenen 125.000 TL geri alınmaz, yıl sonunda yıllık beyannameden mahsup edilir. 17 Mayıs 2026 pazar gününe denk geldiği için 1. dönemin son günü 18 Mayıs 2026\'ya kayar (VUK md. 18).</p>
<p>Gerçek kişi örneği: ilk üç ayın ticari kazancı 600.000 TL olan bir esnafın 1. dönem geçici vergisi 600.000 × %15 = 90.000 TL\'dir. Altı aylık kümülatif kazanç 1.400.000 TL olursa hesaplanan vergi 210.000 TL, önceki dönemde ödenen 90.000 TL düşüldükten sonra 2. dönemde ödenecek tutar 120.000 TL\'dir. Aynı kişiden 1. dönemde 30.000 TL, altı ay sonunda toplam 50.000 TL stopaj kesilmişse ödemeler 60.000 TL ve 100.000 TL olur.</p>
<p>Asgari vergi örneği: 1. dönem ticari kârı 3.000.000 TL olan ve 2.000.000 TL asgari matrahtan düşülemeyen istisnası bulunan bir şirkette matrah 1.000.000 TL, hesaplanan vergi 250.000 TL\'dir. Asgari vergi 3.000.000 × %10 = 300.000 TL olduğundan geçici vergi 300.000 TL tahakkuk eder; 50.000 TL fark asgari vergiden kaynaklanır.</p>

<h2>Beyan ve ödeme günleri</h2>
<p>Geçici vergi, dönemi izleyen ikinci ayın 17\'sine kadar ödenir; 4. dönemin ödemesi izleyen yılın Şubat ayında yapılır. Kanunda beyan ayın 14\'ü, ödeme 17\'sidir; GİB uygulamasında beyan da 17\'sine kadar verilir (GVK mük. md. 120). Son gün hafta sonuna veya resmî tatile denk gelirse süre izleyen ilk iş gününe uzar (VUK md. 18). 2025 yılı için ödeme son günleri 20.05.2025, 18.08.2025, 17.11.2025 ve 17.02.2026; 2026 yılı için 18.05.2026, 17.08.2026, 17.11.2026 ve 17.02.2027\'dir. Süre uzatımı duyurularını ayrıca takip edin.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Yanılma payı: geçici vergi %10\'u aşan oranda eksik beyan edilirse eksik beyan edilen kısım için vergi ziyaı cezası ve gecikme faizi uygulanır; %10\'a kadar eksiklik için ceza yoktur. Uygulamada oran beyan edilmesi gereken matrah üzerinden değerlendirilir. 4. dönem matrahı ile yıllık beyan arasındaki farkları da bu açıdan kontrol edin.</li>
<li>Dönem zararı geçici vergide bir sonraki döneme devretmez; dönemler kümülatif olduğu için zarar sonraki dönemin kümülatif kazancında kendiliğinden yer alır. Geçmiş yıl zararları geçici vergi matrahından indirilebilir.</li>
<li>Asgari kurumlar vergisinde geçmiş yıl zararının asgari matrahtan düşülmemesine ilişkin tebliğ hükümleri Danıştay 3. Dairesinin 25.11.2025 tarihli, E.2024/5700 K.2025/4831 sayılı kararıyla iptal edildi. Araç varsayılan olarak o dönem mahsup edilen zararı asgari matrahtan da düşer; tebliğ görüşüyle hesap için seçenek kaldırılabilir.</li>
<li>Faaliyete başlanan ilk üç hesap dönemi ve hasılat esaslı kazanç tespiti gibi istisnalarda asgari vergi uygulanmaz; araçta bu durum ayrıca seçilir.</li>
<li>İndirimli oranların (ihracat, üretim, halka arz) geçici vergi dönemlerinde uygulanması tebliğ ve idari görüşlerle şekillenmiştir; uygulamayı beyan öncesi teyit edin.</li>
<li>Geçici vergi beyannamesinde mahsup edilemeyen stopaj ve geçici vergi iade edilmez; yıllık gelir veya kurumlar vergisi beyannamesinde mahsup edilir, kalan tutar talep üzerine iade edilir. Mahsup süresi geçmiş geçici vergi kesinleşirse terkin edilir.</li>
<li>Yatırım teşvik belgeli indirimli vergi, yurt dışı vergi mahsubu, özel hesap dönemi ve gerçek kişilerde istisnalı kazançlar ayrıca değerlendirilmelidir. Sonuç tahminidir; beyan öncesi mali müşavirinizle kontrol edin.</li>
</ul>

<p>Yıl sonundaki vergi ve ödenen geçici verginin mahsubu için <a href="/araclar/kurumlar-vergisi-hesaplama">kurumlar vergisi hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 103 ve mükerrer md. 120.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 32 ve 32/C (asgari kurumlar vergisi, geçici vergi dönemlerinde de uygulanır: 32/C-4).</li>
<li>7566 sayılı Kanun md. 2 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">RG 19.12.2025, sayı 33112</a>): 4. geçici vergi döneminin yeniden uygulanması.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 18 (sürenin tatil gününe rastlaması).</li>
<li>Gelir İdaresi Başkanlığı, Kurumlar Vergisi rehberi (asgari kurumlar vergisinin geçici vergide uygulanması).</li>
</ul>
<p>Son kontrol tarihi 23.11.2026.</p>',
    'damga-vergisi-hesaplama' => '<h2>Damga vergisi nasıl hesaplanır?</h2>
<p>Damga vergisi, 488 sayılı Damga Vergisi Kanunu\'na ekli (1) sayılı tabloda sayılan kâğıtlar üzerinden alınır. Belli bir parayı içeren kâğıtlarda vergi <strong>nispi</strong>dir: kâğıtta yazılı tutar, belge türüne göre belirlenen binde oranla çarpılır. Belli bir para içermeyen kâğıtlar (beyannameler, bazı tutanaklar gibi) ise <strong>maktu</strong> tutarla vergilendirilir; bu araç nispi vergiyi hesaplar.</p>
<ol>
<li>Belge türünü seçin. Oran, belgenin adına değil niteliğine göre belirlenir.</li>
<li>Matrahı belirleyin. Sözleşmede yazılı bedel, taahhüt ya da teminat tutarı veya brüt ücret matrahtır. Kira sözleşmesinde matrah, aylık kira ile sözleşme süresinin çarpımıdır.</li>
<li>Matrahı binde oranla çarpın: <code>vergi = matrah × oran ÷ 1.000</code>.</li>
<li>Bulunan tutar kağıt başına üst sınırı aşıyorsa üst sınır uygulanır.</li>
<li>Kâğıt birden fazla asıl nüsha olarak imzalansa da nispi vergi yalnızca bir nüsha için ödenir. Her nüshanın ayrı vergilendirilmesi kuralı maktu vergili kâğıtlar için geçerlidir.</li>
</ol>

<h2>2026 nispi damga vergisi oranları</h2>
<table>
<thead><tr><th>Belge türü</th><th>Oran</th></tr></thead>
<tbody>
<tr><td>Belli parayı içeren mukavelenameler (sözleşmeler), taahhütnameler ve temliknameler</td><td>Binde 9,48</td></tr>
<tr><td>Kefalet, teminat ve rehin senetleri</td><td>Binde 9,48</td></tr>
<tr><td>Kira sözleşmeleri (sözleşme süresine göre kira bedeli üzerinden)</td><td>Binde 1,89</td></tr>
<tr><td>Fesihnameler (belli parayı içeren bir kâğıda ilişkin olanlar dahil)</td><td>Binde 1,89</td></tr>
<tr><td>Kamu kurumlarınca yapılan ihalelere ilişkin ihale kararları</td><td>Binde 5,69</td></tr>
<tr><td>Maaş, ücret, gündelik ve benzeri ödemeler</td><td>Binde 7,59</td></tr>
</tbody>
</table>
<p>Fesihname gibi listede ayrıca seçilemeyen kâğıtlar için formda "Diğer" türünü seçip oranı girin. Kağıt başına üst sınır 2026 yılı için <strong>29.115.961,10 TL</strong>\'dir. Bu tutar kural olarak yeniden değerleme oranıyla güncellenir; 2026 tutarlarında 2025 yılı yeniden değerleme oranı (%25,49) yerine Cumhurbaşkanı Kararı (10783) ile %18,95 uygulanmıştır (üst sınır 29.115.961,10 TL, Damga Vergisi Kanunu Genel Tebliği Seri No: 71, Resmî Gazete 31.12.2025). Kaynak ve son kontrol tarihi 23.11.2026: oranlar ve üst sınır, Damga Vergisi Kanunu Genel Tebliği Seri No: 71\'in (Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer) metni ve ekindeki (1) sayılı tabloyla karşılaştırılmıştır.</p>

<h2>Sözleşme türüne göre damga vergisi tutarı</h2>
<table>
<thead><tr><th>Belge</th><th>Hesap</th><th>Vergi</th></tr></thead>
<tbody>
<tr><td>1.000.000 TL bedelli hizmet sözleşmesi, 2 asıl nüsha</td><td>1.000.000 × 9,48 ÷ 1.000 (tek nüsha)</td><td>9.480,00 TL</td></tr>
<tr><td>Aylık 25.000 TL, 12 ay süreli kira sözleşmesi</td><td>300.000 × 1,89 ÷ 1.000</td><td>567,00 TL</td></tr>
<tr><td>Aylık 40.000 TL, 36 ay süreli kira sözleşmesi</td><td>1.440.000 × 1,89 ÷ 1.000</td><td>2.721,60 TL</td></tr>
<tr><td>2.000.000 TL tutarlı teminat senedi</td><td>2.000.000 × 9,48 ÷ 1.000</td><td>18.960,00 TL</td></tr>
<tr><td>5.000.000 TL bedelli kamu ihale kararı</td><td>5.000.000 × 5,69 ÷ 1.000</td><td>28.450,00 TL</td></tr>
<tr><td>50.000 TL brüt ücret ödemesi</td><td>50.000 × 7,59 ÷ 1.000</td><td>379,50 TL</td></tr>
<tr><td>4.000.000.000 TL bedelli sözleşme</td><td>Hesaplanan 37.920.000 TL &gt; üst sınır</td><td>29.115.961,10 TL</td></tr>
</tbody>
</table>
<p>İlk örnekte taraflar sözleşmeyi iki asıl nüsha olarak imzalamıştır. 488 sayılı Kanun\'un 5. maddesi (6728 sayılı Kanunla yapılan değişiklik, 09.08.2016\'dan itibaren) uyarınca nispi vergiye tabi kâğıtlarda yalnızca bir nüsha vergilendirildiği için ödenecek vergi 9.480 TL\'dir. Damga Vergisi Kanunu Genel Tebliği Seri No: 60\'taki örnek de aynı sonuca varır.</p>

<h2>Matrah, istisna ve ödeme</h2>
<ul>
<li>Sözleşme bedeline KDV dahil edilmez; KDV ayrıca gösteriliyorsa matrah KDV hariç tutardır.</li>
<li>Kanuna ekli (1) sayılı tablonun I/A-2 bendi, kira sözleşmelerinde matrahı "mukavele süresine göre kira bedeli" olarak belirler. Süresi belirsiz kira sözleşmelerinde matrahın nasıl hesaplanacağına ilişkin Kanunda ve tebliğlerde açık bir kural yoktur. Araç yalnızca formda girdiğiniz süreyle hesap yapar; süresiz bir sözleşmede esas alınacak matrahı vergi dairesinden veya özelge yoluyla teyit edin.</li>
<li>Ücretlerde asgari ücrete isabet eden kısım damga vergisinden istisnadır. 2026\'da brüt asgari ücret 33.030,00 TL olduğundan istisna tutarı aylık 33.030,00 × 7,59 ÷ 1.000 = 250,70 TL\'dir; 50.000 TL brüt ücretli bir çalışanın bordrosunda kesilecek damga vergisi 379,50 − 250,70 = 128,80 TL olur. Bordrodaki damga vergisini bu araçla değil, <a href="/araclar/maas-hesaplama">maaş hesaplama</a> aracıyla hesaplayın; asgari ücret tutarları <a href="/oranlar/asgari-ucret">asgari ücret</a> sayfasındadır.</li>
<li>Kira sözleşmesinin damga vergisi, kira ödemelerindeki gelir vergisi stopajından ayrıdır. İşyeri kirasında stopaj tutarı için <a href="/araclar/kira-stopaji-hesaplama">kira stopajı hesaplama</a> aracını kullanın.</li>
<li>Vergiyi kim öder: kâğıdı imzalayanlar müteselsilen sorumludur. Taraflar aralarında paylaştırabilir, ancak vergi dairesine karşı sorumluluk ortaktır.</li>
<li>Resmî dairelerle yapılan işlemlerde vergi genellikle ödeme sırasında kesilerek tahsil edilir. Diğer durumlarda vergi, kâğıdın düzenlendiği ayı izleyen ayın muhtasar beyannamesiyle ya da damga vergisi beyannamesiyle beyan edilir.</li>
<li>Kanuna ekli (2) sayılı tabloda sayılan kâğıtlar (örneğin bazı kredi ve ihracat işlemleri) istisnadır. İstisna kapsamındaki bir belge için hesap yapmayın.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> md. 1 (konu), md. 5 (nüshalar: nispi vergide yalnızca bir nüsha), md. 14 (her bir kâğıt için üst sınır) ve ekli (1) sayılı tablo.</li>
<li>Damga Vergisi Kanunu Genel Tebliği Seri No: 60: 6728 sayılı Kanunla yapılan nüsha değişikliğinin uygulanması.</li>
<li>Damga Vergisi Kanunu Genel Tebliği Seri No: 71: 2026 yılı maktu tutarlar ve üst sınır.</li>
</ul>',
    'emlak-vergisi-hesaplama' => '<h2>Emlak vergisi nasıl hesaplanır?</h2>
<p>Emlak vergisi, 1319 sayılı Emlak Vergisi Kanunu\'na göre Türkiye sınırları içindeki bina, arsa ve araziler için her yıl malik adına belediyece tahakkuk ettirilir. Matrah, taşınmazın <strong>emlak vergi değeridir</strong>. Arsa ve arazide bu değer, takdir komisyonlarının belirlediği asgari metrekare birim değeri ile yüzölçümünün çarpımıdır; binada ise bina metrekare normal inşaat maliyeti ile arsa payı değerinin toplamıdır. Vergi değerinin hesabında bin liraya, verginin hesabında bir liraya kadar kesirler dikkate alınmaz (md. 29).</p>
<p>Formül kısaca şöyledir:</p>
<p><code>Emlak vergisi = vergi değeri × hisse oranı × vergi oranı (binde)</code></p>

<h2>2026 emlak vergisi oranları</h2>
<table>
<thead><tr><th>Taşınmaz</th><th>Genel oran</th><th>Büyükşehir sınırları içinde</th></tr></thead>
<tbody>
<tr><td>Konut (mesken)</td><td>Binde 1</td><td>Binde 2</td></tr>
<tr><td>İşyeri ve diğer binalar</td><td>Binde 2</td><td>Binde 4</td></tr>
<tr><td>Arsa</td><td>Binde 3</td><td>Binde 6</td></tr>
<tr><td>Arazi</td><td>Binde 1</td><td>Binde 2</td></tr>
</tbody>
</table>
<p>Bina oranları Kanunun 8., arsa ve arazi oranları 18. maddesinde yer alır. Bu oranlar, 5216 sayılı Kanunun uygulandığı büyükşehir belediye sınırları ve mücavir alanlar içinde %100 artırımlı uygulanır. Taşınmazınız büyükşehir olan bir ilin herhangi bir ilçesindeyse "Büyükşehir: Evet" seçeneğini kullanın.</p>

<h2>Konut, dükkân ve arsa: yıllık vergi ne kadar tutar?</h2>
<table>
<thead><tr><th>Taşınmaz</th><th>Hesap</th><th>Yıllık vergi</th></tr></thead>
<tbody>
<tr><td>Büyükşehirde konut, vergi değeri 3.250.000 TL, tek malik</td><td>3.250.000 × binde 2</td><td>6.500 TL</td></tr>
<tr><td>Büyükşehir dışında işyeri (dükkân), vergi değeri 1.800.000 TL</td><td>1.800.000 × binde 2</td><td>3.600 TL</td></tr>
<tr><td>Büyükşehirde 600 m² arsa, birim değeri 4.250 TL</td><td>vergi değeri 600 × 4.250 = 2.550.000 TL; 2.550.000 × binde 6</td><td>15.300 TL</td></tr>
</tbody>
</table>
<p>Konuttaki 6.500 TL iki taksitte ödenir: birinci taksit 3.250 TL Mart–Mayıs döneminde, ikinci taksit 3.250 TL Kasım ayında. Konut iki eş adına yarı yarıya kayıtlıysa her biri 1.625.000 × binde 2 = 3.250 TL vergi öder.</p>

<h2>2026 yılı artış sınırı</h2>
<p>2026, takdir komisyonlarının arsa ve arazi birim değerlerini yeniden belirlediği genel takdir yılıdır. 7566 sayılı Kanunla değiştirilen geçici 23. madde uyarınca 2026 yılı için hesaplanan bina ve arazi vergi değerleri, 2025 yılı vergi değerlerinin <strong>iki kat fazlasını</strong>, yani üç katını geçemez. 89 Seri No.lu Emlak Vergisi Kanunu Genel Tebliği\'ndeki örnekte 2025 vergi değeri 900.000 TL olan 1.500 m² arsanın 2026 birim değeri 4.000 TL\'dir; hesaplanan 6.000.000 TL yerine 900.000 × 3 = 2.700.000 TL esas alınır. Büyükşehir dışında bu arsanın vergisi 2.700.000 × binde 3 = 8.100 TL olur. Araçta "Önceki yıl (2025) vergi değeri" alanını doldurduğunuzda bu sınır kendiliğinden uygulanır.</p>
<p>Aynı kanunla Kanunun 29. maddesindeki "yeniden değerleme oranının yarısı" ifadesi "yeniden değerleme oranı" olarak değiştirildi. 2027, 2028 ve 2029 yıllarında vergi değerleri, bir önceki yılın vergi değerinin yeniden değerleme oranının tamamı kadar artırılmasıyla bulunur; geçici 23. maddedeki üç kat sınırı bu yıllarda uygulanmaz. 2026 yeniden değerleme oranı %27,83\'tür (VUK Genel Tebliği Sıra No: 599, Resmî Gazete 24.11.2026). Örneğin 2026 vergi değeri 3.250.000 TL olan konutun 2027 değeri 3.250.000 × 1,2783 = 4.154.475 TL, bin liraya kadar kesirler atılınca 4.154.000 TL\'dir; büyükşehirde 2027 vergisi 4.154.000 × binde 2 = 8.308 TL olur.</p>

<h2>Tek konut muafiyeti</h2>
<p>Kanunun 8. maddesinin ikinci fıkrası; hiçbir geliri olmadığını belgeleyenler, geliri yalnızca sosyal güvenlik kurumundan aldığı aylıktan ibaret olanlar (emekliler), gaziler, engelliler ile şehitlerin dul ve yetimleri için Türkiye\'deki <strong>brüt 200 m²\'yi geçmeyen tek konutlarında</strong> vergi oranının sıfıra indirilmesine imkân tanır. Hisseli sahiplikte hisseye düşen kısım için de uygulanır; yazlık gibi dönemsel dinlenme amaçlı konutlar kapsam dışındadır. Muafiyet kendiliğinden uygulanmaz; belgelerle belediyeye başvurmak gerekir. Kira veya faiz gibi ek geliri olan emekli bu muafiyetten yararlanamaz.</p>

<h2>Kesin vergi değeri nereden öğrenilir?</h2>
<ul>
<li>Vergi değeri, tapu harcı ve değer artış kazancı gibi başka hesaplarda da kullanılır. Kesin değer için belediyenin e-belediye ekranına veya e-Devlet\'teki emlak vergisi bilgilerine bakın.</li>
<li>Yeni inşa edilen binaların vergisi, inşaatın bittiği yılı izleyen dört yıl boyunca arsasının vergisinden az olamaz.</li>
<li>Değeri 2026 için 17.711.000 TL\'yi aşan konutlarda ayrıca değerli konut vergisi doğabilir; bu araç onu hesaplamaz, <a href="/araclar/degerli-konut-vergisi-hesaplama">değerli konut vergisi hesaplama</a> aracını kullanın.</li>
<li>Taksitler süresinde ödenmezse 6183 sayılı Kanuna göre gecikme zammı işler; tutarı <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> oran dönemlerine bölerek bulur.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1319&amp;MevzuatTur=1&amp;MevzuatTertip=5">1319 sayılı Emlak Vergisi Kanunu</a> md. 8, 18, 29, 30 ve geçici md. 23 (7566 sayılı Kanunla değişik, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025</a>); Emlak Vergisi Kanunu Genel Tebliği Seri No: 89 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 33124 5. mükerrer</a>). Son kontrol tarihi: 23.11.2026.</p>',
    'degerli-konut-vergisi-hesaplama' => '<h2>Değerli konut vergisi nedir?</h2>
<p>Değerli konut vergisi, 1319 sayılı Emlak Vergisi Kanununa 7194 sayılı Kanunla eklenen Dördüncü Kısımda (md. 42–49) düzenlenmiştir. Türkiye\'de bulunan mesken nitelikli taşınmazlardan, Kanunun 29. maddesine göre belirlenen <strong>bina vergi değeri</strong> eşiği aşanlar bu vergiye tabidir. Eşik 2026 yılı için <strong>17.711.000 TL</strong>\'dir. Vergi belediye yerine Gelir İdaresine bağlı vergi dairesince tarh edilir ve genel bütçeye gelir kaydedilir. Emlak vergisinin ödenmiş olması bu vergiyi ortadan kaldırmaz; iki vergi ayrı ayrı ödenir.</p>
<p>Taşınmazın mesken niteliği tapudaki kayıtla birlikte fiilî kullanım durumuna göre belirlenir. Birden fazla bağımsız bölümü olan binalarda her bağımsız bölüm ayrı değerlendirilir.</p>

<h2>2026 tarifesi ve hesaplama</h2>
<p>Matrah, bina vergi değerinin 17.711.000 TL\'yi aşan kısmıdır (md. 44). Oranlar artan oranlı dilimler hâlinde uygulanır:</p>
<table>
<thead><tr><th>Bina vergi değeri</th><th>Hesaplama</th></tr></thead>
<tbody>
<tr><td>17.711.000 – 26.567.000 TL (dahil)</td><td>17.711.000 TL\'yi aşan kısım × binde 3</td></tr>
<tr><td>26.567.000 – 35.425.000 TL (dahil)</td><td>26.568 TL + 26.567.000 TL\'yi aşan kısım × binde 6</td></tr>
<tr><td>35.425.000 TL\'den fazla</td><td>79.716 TL + 35.425.000 TL\'yi aşan kısım × binde 10</td></tr>
</tbody>
</table>
<p>Eşik ve dilim sınırları her yıl bir önceki yılın yeniden değerleme oranının yarısı kadar artırılır. 2025 için yeniden değerleme oranı %25,49 olduğundan 2026 tutarları %12,745 artırılarak Emlak Vergisi Kanunu Genel Tebliği (Seri No: 88) ile ilan edilmiştir.</p>

<h2>Örnek hesaplamalar</h2>
<ol>
<li><strong>Tek dilim aşımı:</strong> Bina vergi değeri 30.000.000 TL olan konutta vergi 26.568 + (30.000.000 − 26.567.000) × 0,006 = 26.568 + 20.598 = <strong>47.166 TL</strong>\'dir.</li>
<li><strong>Dört konut:</strong> Gelir İdaresinin rehberindeki örnekte mükellefin 2026 bina vergi değerleri 26.352.000, 26.352.000, 26.980.000 ve 37.647.000 TL olan dört konutu vardır. Vergiye tabi konutlardan değeri en düşük olanlardan biri muaf tutulur. Kalan üç konutun vergisi sırasıyla 25.923 TL, 29.046 TL ve 101.936 TL, toplam <strong>156.905 TL</strong>\'dir. Bu tutar Şubat ve Ağustos sonuna kadar 78.452,50 TL\'lik iki taksitte ödenir.</li>
<li><strong>Hisseli konut:</strong> 2026 bina vergi değeri 28.862.000 TL olan konut üç kişiye 1/3 oranında aittir. Vergi konutun toplam değeri üzerinden 26.568 + (28.862.000 − 26.567.000) × 0,006 = 40.338 TL hesaplanır ve her paydaşa 13.446 TL düşer. Paydaşlardan biri için bu, vergiye tabi tek konutsa onun payı muaftır. Değeri daha düşük ve vergiye tabi başka bir konutu olan paydaş ise 13.446 TL öder.</li>
</ol>

<h2>Muafiyetler</h2>
<p>Kanunun 46. maddesinin (b) bendine göre Türkiye\'de tek meskeni olanların bu meskeni vergiden muaftır. Birden fazla meskeni olanlarda ise vergiye tabi meskenlerden <strong>değeri en düşük olan tek mesken</strong> muaftır. Muafiyet intifa hakkı ile sahip olunan konutlara ve hisseli konutlarda hisseye düşen kısma da uygulanır. Bu nedenle değerli konut vergisi fiilen, vergiye tabi en az iki konutu olanlardan alınır. Kamu idarelerine, TOKİ\'ye ve yabancı devletlerin temsilciliklerine ait konutlar ile müteahhit işletmelerinde kayıtlı ve henüz ilk satışı yapılmamış yeni konutlar da muaftır.</p>
<p>Araç, girdiğiniz konutlar arasında vergiye tabi olup değeri en düşük olanı muaf sayar. Muafiyeti listede olmayan başka bir konutunuzda kullanıyorsanız "Uygulama" seçeneğini işaretleyin.</p>

<h2>Beyan ve ödeme</h2>
<ul>
<li>Mükellefiyet, bina vergi değerinin eşiği aştığı yılı <strong>izleyen yıl</strong> başlar (md. 45). 2026\'da vergi ödenmesi için konutun 2025 bina vergi değerinin 2025 eşiği olan <strong>15.709.000 TL</strong>\'yi aşmış olması gerekir. Gelir İdaresinin rehberindeki örnekte 2025 değerleri 15.000.000, 20.000.000 ve 20.500.000 TL, 2026 değerleri 17.000.000, 25.098.000 ve 25.725.000 TL olan üç konuttan ilki vergi dışında kalır, ikincisi en düşük değerli vergiye tabi konut olarak muaf olur ve yalnız üçüncüsü için (25.725.000 − 17.711.000) × 0,003 = <strong>24.042 TL</strong> ödenir. Araçta her konutun 2025 değerini girebilirsiniz; boş bırakılırsa eşiğin aşıldığı varsayılır.</li>
<li>Beyanname, konutun bulunduğu yerdeki yetkili vergi dairesine ilgili yılın <strong>20 Şubat</strong> günü sonuna kadar verilir. Belediyeden alınan, beyan edilen yıl ile bir önceki yılın bina vergi değerlerini gösteren belge eklenir.</li>
<li>Vergi <strong>Şubat ve Ağustos</strong> aylarının sonuna kadar iki eşit taksitte ödenir. Süresinde ödenmeyen taksite gecikme zammı uygulanır.</li>
<li>Paylı mülkiyette her paydaş kendi payı için ayrı beyanname verir. Elbirliği mülkiyetinde malikler müteselsilen sorumludur.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Hesaplamada belediyenin bildirdiği bina vergi değeri kullanılır; piyasa (satış) değeri dikkate alınmaz. 2026 bina vergi değerini <a href="/araclar/emlak-vergisi-hesaplama">emlak vergisi hesaplama</a> aracındaki artış sınırıyla da karşılaştırabilirsiniz.</li>
<li>Hisseli konutta vergiye tabi olup olmama ve dilim, hissenize değil konutun toplam değerine göre belirlenir.</li>
<li>Muafiyet şartlarını taşımadığı hâlde muafiyetten yararlananlardan vergi, ceza ve gecikme faiziyle alınır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1319&amp;MevzuatTur=1&amp;MevzuatTertip=5">1319 sayılı Emlak Vergisi Kanunu</a> md. 42, 44, 45, 46 ve 47; Emlak Vergisi Kanunu Genel Tebliği (Seri No: 88) md. 3 (2025 tutarı 15.709.000 TL\'nin %12,745 artırımı); Emlak Vergisi Kanunu Genel Tebliği (Seri No: 88), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, 33124</a> (5. mükerrer); Gelir İdaresi Başkanlığı Değerli Konut Vergisi Rehberi (Şubat 2026). Son kontrol tarihi: 23.11.2026.</p>',
    'deger-artis-kazanci-hesaplama' => '<h2>Değer artış kazancı nasıl hesaplanır?</h2>
<p>Satın alınan bir gayrimenkulün (konut, işyeri, arsa) alış tarihinden itibaren beş yıl dolmadan satılması hâlinde elde edilen kazanç, Gelir Vergisi Kanunu\'na göre değer artış kazancıdır ve beyan edilerek vergilendirilir. Hesap şu adımlarla yapılır:</p>
<ol>
<li><strong>Süre kontrolü:</strong> Alış (tapu) tarihine 5 yıl eklenir. Satış bu yıldönümünden sonra (ertesi gün veya daha geç) yapıldıysa kazanç vergiye tabi değildir. VUK md. 18 yorumuna göre yıldönümü günü süre içinde sayılır; araç da yıldönümü gününde yapılan satışı vergiye tabi gösterir ve uyarı verir. Bu konuda GİB açıklaması veya özelge yoktur: GİB\'in broşürü (Şubat 2026) yalnızca "takvim günü esas alınır" ve "beş tam yıl" ifadelerini kullanır. Satış yıldönümü gününe denk geliyorsa sonucu vergi dairesinden teyit edin. 29 Şubat\'ta alınan gayrimenkulde süre, yıldönümü yılında 28 Şubat\'ta biter. 01.01.2007\'den önce edinilen gayrimenkullerde süre 4 yıldır.</li>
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
<p>15.03.2023\'te 2.000.000 TL\'ye alınan bir daire 10.06.2026\'da 6.000.000 TL\'ye satılıyor. Alışta 40.000 TL tapu harcı, satışta 90.000 TL tapu harcı ve komisyon ödeniyor. İşlem aylarından önceki ayların Yİ-ÜFE değerleri Şubat 2023 için 2.138,04, Mayıs 2026 için 5.454,58\'dir; araç bu değerleri tarihlere göre kendisi doldurur.</p>
<table>
<thead><tr><th>Adım</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>5 yıllık sürenin dolumu</td><td>15.03.2028 (satış öncesinde, vergiye tabi)</td></tr>
<tr><td>Maliyet: 2.000.000 + 40.000</td><td>2.040.000,00 TL</td></tr>
<tr><td>Yİ-ÜFE artışı: 5.454,58 / 2.138,04 − 1</td><td>%155,12 (%10\'un üzerinde, endekslenir)</td></tr>
<tr><td>Endekslenmiş maliyet: 2.040.000 × 5.454,58 / 2.138,04</td><td>5.204.459,79 TL</td></tr>
<tr><td>Kazanç: 6.000.000 − 5.204.459,79 − 90.000</td><td>705.540,21 TL</td></tr>
<tr><td>İstisna</td><td>150.000,00 TL</td></tr>
<tr><td>Vergiye tabi kazanç</td><td>555.540,21 TL</td></tr>
<tr><td><strong>Gelir vergisi</strong>: 70.500 + 155.540,21 × %27</td><td><strong>112.495,86 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı daire 16.03.2028 veya sonrasında satılsaydı vergi doğmazdı. Endeks artışı %10\'un altında kalsaydı maliyet endekslenmez, 2.040.000 TL olarak dikkate alınırdı.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Süre tapudaki alış ve satış tarihlerine göre hesaplanır; satış vaadi sözleşmesi tarihi esas alınmaz.</li>
<li>Endeks olarak TÜİK\'in yayımladığı Yİ-ÜFE (2003=100) kullanılır ve her iki tarafta da işlem ayından önceki ayın değeri alınır. Araç bu değerleri <a href="/oranlar/yi-ufe-endeksi">Yİ-ÜFE endeks tablosundan</a> alış ve satış tarihine göre kendisi doldurur; alana farklı bir değer yazarsanız o kullanılır. Tabloda olmayan aylar (2006 öncesi ve henüz yayımlanmamış ay) için araç uyarı verir; değeri TÜİK\'ten elle girin. TÜİK her ayın verisini izleyen ayın 3\'ünde yayımlar.</li>
<li>Miras veya bağış gibi ivazsız yollarla edinilen gayrimenkullerin satışı ve ticari işletmeye kayıtlı gayrimenkuller bu hesabın kapsamında değildir.</li>
<li>Araç, satış yılından bağımsız olarak güncel yılın tarifesini ve istisna tutarını kullanır. Geçmiş bir yıldaki satış için o yılın tarifesini ve istisnasını ayrıca kontrol edin.</li>
<li>Tapuda bedelin gerçek değerin altında gösterilmesi, kazancın eksik hesaplanmasına ve cezalı tarhiyata yol açabilir.</li>
<li>Kazanç, satışın yapıldığı yılı izleyen Mart ayında yıllık gelir vergisi beyannamesiyle beyan edilir. Kazanç istisna tutarının altında kalıyorsa beyan gerekmez.</li>
</ul>

<p>Aynı yıl kira geliri de elde ettiyseniz vergisini <a href="/araclar/kira-geliri-vergisi-hesaplama">kira geliri vergisi hesaplama</a> aracıyla, taşınmazın mirasla intikalinde ödenen vergiyi <a href="/araclar/veraset-ve-intikal-vergisi-hesaplama">veraset ve intikal vergisi hesaplama</a> aracıyla hesaplayabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> mükerrer md. 80 (değer artışı kazançları ve istisna), mükerrer md. 81 (kazancın tespiti ve endeksleme) ve md. 103 (tarife). 2026 istisna tutarı (150.000 TL), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">31.12.2025 tarihli ve 33124 (5. mükerrer) sayılı Resmî Gazete</a>\'de yayımlanan 332 Seri No.lu Gelir Vergisi Genel Tebliği\'nin 3/2-h maddesinde belirlenmiştir. Endeksleme kuralları (işlem aylarından önceki ayların Yİ-ÜFE\'si, %10 veya üzeri artış) ve istisnanın gayrimenkul satışlarına uygulanması GİB\'in "Gayrimenkullerin 5 Yıl İçinde Elden Çıkarılmasında Gelir Vergisi Beyanı" broşürüne dayanır. Kaynak ve son kontrol tarihi: 23.11.2026. İstisna tutarı her yıl yayımlanan Gelir Vergisi Genel Tebliği ile güncellenir.</p>',
    'tapu-harci-hesaplama' => '<h2>Tapu harcı nasıl hesaplanır?</h2>
<p>Gayrimenkul satışında tapu harcı, 492 sayılı Harçlar Kanunu\'na bağlı (4) sayılı tarifenin "I-Tapu işlemleri" bölümünün 20/a maddesine göre alınır. Satışta hem devreden (satıcı) hem devralan (alıcı) için ayrı ayrı <strong>binde 20</strong> oranında harç hesaplanır; toplam yük satış bedelinin yüzde 4\'üdür. Her taraf kendi payından sorumludur; taraflar harcın tamamını birinin ödemesini aralarında kararlaştırabilir.</p>
<p><code>Alıcı harcı = Satıcı harcı = Matrah × 20 / 1.000</code></p>

<h2>Harç matrahı: beyan edilen bedel ve emlak vergisi değeri</h2>
<p>Harç, tarafların beyan ettiği gerçek devir bedeli üzerinden alınır; ancak bu bedel taşınmazın emlak vergisi değerinden az olamaz (Harçlar Kanunu md. 63). 7566 sayılı Kanun (Resmî Gazete 19.12.2025, sayı 33112) ile tarifedeki ifade "emlak vergisi değerinden az olmamak üzere beyan edilen devir ve iktisap bedeli" olarak kanunun 63. maddesiyle uyumlu hale getirilmiştir. Beyan edilen bedel emlak vergisi değerinden düşükse araç harcı emlak vergisi değeri üzerinden hesaplar.</p>
<p>Gerçek bedelin altında beyan yapıldığı sonradan tespit edilirse aradaki farka isabet eden harç ikmalen veya re\'sen tarh edilir. 7566 sayılı Kanunla Harçlar Kanunu md. 63\'ün dördüncü fıkrasındaki vergi ziyaı cezası "yüzde 25 nispetinde" olmaktan çıkarılıp "bir kat" olarak düzenlenmiştir; ayrıca gecikme faizi uygulanır. Bu nedenle düşük bedel beyanı, kısa vadeli bir tasarruf gibi görünse de sonradan harç farkının yanında farkın bir katı kadar ceza doğurabilir.</p>
<p>2026 yılı emlak vergisi değerleri, 7566 sayılı Kanunla değiştirilen Emlak Vergisi Kanunu geçici 23. madde uyarınca 2025 yılı vergi değerlerinin iki kat fazlasını (yani üç katını) geçemez; bu değer harç matrahının alt sınırı olarak da kullanılır. Değeri <a href="/araclar/emlak-vergisi-hesaplama">emlak vergisi hesaplama</a> aracındaki açıklamalardan veya belediyeden öğrenebilirsiniz.</p>

<h2>Döner sermaye ücreti</h2>
<p>Tapu harcından ayrı olarak, Tapu ve Kadastro Genel Müdürlüğü döner sermaye işletmesi adına işlem başına ücret alınır. Ücret, yıllık tarife cetvelindeki gösterge tutarı ile işlemin yapıldığı tapu müdürlüğünün <strong>yöresel katsayısının</strong> çarpımıdır. Araç 2026 göstergesini 2.227 TL olarak kullanır; katsayı il ve ilçeye göre değişir ve yayımlanmış resmî bir katsayı listesi bulunmadığından katsayıyı işlemi yapacağınız tapu müdürlüğünden öğrenip girmeniz gerekir. Tarife cetvelindeki ifadeye göre döner sermaye ücretine KDV dahildir (2023 cetvelinde de aynı ifade yer alır). Aynı işlemde birden fazla taşınmaz varsa her ilave taşınmaz için ilave işlem ücreti (2026 tarifesinde 307 TL\'lik ilave gösterge) uygulanabilir. TKGM 2026 yılı (I) sayılı tarife cetveline göre yetki alanı dışındaki müdürlükte yapılan işlemde ücretin iki katı tahsil edilir; yurt dışında yapılan işlemlerde ücret 4 kat alınır; tarafın yabancı olduğu işlemlerde ise taşınmaz veya bağımsız bölüm başına 20.868 TL sabit ek ücret uygulanır. Bu ek kalemler araçta hesaplanmaz; araç tek taşınmazın, Türk vatandaşları arasında ve kendi müdürlüğünde devrini esas alır.</p>

<h2>Örnek hesaplama</h2>
<p>Bir daire 3.000.000 TL\'ye satılıyor; emlak vergisi değeri 2.400.000 TL, tapu müdürlüğünün yöresel katsayısı 1,50.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Harç matrahı</td><td>3.000.000 ≥ 2.400.000, beyan edilen bedel esas</td><td>3.000.000,00 TL</td></tr>
<tr><td>Alıcı tapu harcı</td><td>3.000.000 × 20 / 1.000</td><td>60.000,00 TL</td></tr>
<tr><td>Satıcı tapu harcı</td><td>3.000.000 × 20 / 1.000</td><td>60.000,00 TL</td></tr>
<tr><td>Döner sermaye ücreti</td><td>2.227 × 1,50</td><td>3.340,50 TL</td></tr>
<tr><td>Toplam tapu masrafı</td><td></td><td>123.340,50 TL</td></tr>
</tbody>
</table>
<p>Döner sermayeyi alıcı öderse alıcının toplam ödemesi 63.340,50 TL olur. Aynı taşınmaz için 1.500.000 TL beyan edilir ve emlak vergisi değeri 1.800.000 TL ise harç 1.800.000 TL üzerinden hesaplanır: tarafların her biri 36.000 TL, toplam 72.000 TL harç öder.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Hisseli satışta matrah, satılan payın bedeli ve o payın emlak vergisi değeridir.</li>
<li>2026 yılında ilk konut alımına özel indirimli bir tapu harcı oranı yoktur. Harçlar Kanunu md. 59 ve özel kanunlardaki istisnalar (ör. bazı kamu kurumları, kentsel dönüşüm kapsamındaki işlemler) ayrıca değerlendirilmelidir.</li>
<li>Tapu harcı alıcı için taşınmazın maliyetine eklenir; satışta değer artış kazancı hesabında da maliyet unsuru sayılır. Konutun satış kazancı için <a href="/araclar/deger-artis-kazanci-hesaplama">değer artış kazancı hesaplama</a> aracını kullanabilirsiniz.</li>
<li>Alım satımda emlakçıya ödenecek hizmet bedelini ve KDV\'sini <a href="/araclar/emlakci-komisyonu-hesaplama">emlakçı komisyonu hesaplama</a> aracıyla bulabilirsiniz; bu bedel tapu harcından ayrıdır ve harç matrahına girmez.</li>
<li>Harç ve döner sermaye, randevu sırasında Web Tapu veya banka aracılığıyla işlemden önce ödenir; tutarlar tapu müdürlüğünün hesapladığı tahakkukla kesinleşir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 57, 63 ve (4) sayılı tarife I-20/a (7566 sayılı Kanun md. 6 ve 8 ile değişik, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">RG 19.12.2025/33112</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1319&amp;MevzuatTur=1&amp;MevzuatTertip=5">1319 sayılı Emlak Vergisi Kanunu</a> geçici 23. madde; Tapu ve Kadastro Genel Müdürlüğü Döner Sermaye İşletmesi 2026 yılı (I) sayılı tarife cetveli. Son kontrol: 23.11.2026. Kesin tutar, tapu müdürlüğünün işlem sırasında düzenlediği tahakkukla belirlenir.</p>',
    'harc-hesaplama' => '<h2>Harç ve değerli kâğıt bedeli farkı</h2>
<p>Pasaport, sürücü belgesi ve kimlik kartı başvurusunda ödenen tutarın tamamı harç değildir. <strong>Harç</strong>, 492 sayılı Harçlar Kanunu\'na bağlı tarifelerde gösterilen ve her yıl yeniden değerlemeyle güncellenen kamu alacağıdır. Pasaport defteri, sürücü belgesi kartı ve kimlik kartı ise Hazine\'nin bastırdığı <strong>değerli kâğıtlardır</strong>; bunların bedeli harç sayılmaz, ayrı kalem olarak ödenir. Sürücü belgesinde ayrıca vakıf hizmet bedeli alınır. Araç, ödemenin bu üç parçasını ayrı gösterir.</p>

<h2>2026 tutarları</h2>
<h3>Pasaport ((6) sayılı tarife)</h3>
<table>
<thead><tr><th>Süre</th><th>Harç</th><th>Defter bedeli</th><th>Toplam</th></tr></thead>
<tbody>
<tr><td>6 ay</td><td>2.806,50 TL</td><td>1.351,00 TL</td><td>4.157,50 TL</td></tr>
<tr><td>1 yıl</td><td>4.103,00 TL</td><td>1.351,00 TL</td><td>5.454,00 TL</td></tr>
<tr><td>2 yıl</td><td>6.698,50 TL</td><td>1.351,00 TL</td><td>8.049,50 TL</td></tr>
<tr><td>3 yıl</td><td>9.516,00 TL</td><td>1.351,00 TL</td><td>10.867,00 TL</td></tr>
<tr><td>3 yıldan fazla (10 yıl)</td><td>13.410,40 TL</td><td>1.351,00 TL</td><td>14.761,40 TL</td></tr>
</tbody>
</table>
<p>Tarifede 3 yıldan uzun süreli pasaportlar için tek tutar vardır; 4, 5 ya da 10 yıllık pasaportun harcı aynıdır. Hususi (yeşil) pasaport harçtan müstesnadır, yalnızca defter bedeli ödenir.</p>
<h3>Sürücü belgesi ((8) sayılı tarife)</h3>
<table>
<thead><tr><th>Sınıf</th><th>Harç</th><th>Kart bedeli</th><th>Vakıf hizmet bedeli</th><th>Toplam</th></tr></thead>
<tbody>
<tr><td>A, A1, A2, F, H</td><td>2.239,90 TL</td><td>1.690,00 TL</td><td>425,00 TL</td><td>4.354,90 TL</td></tr>
<tr><td>B</td><td>6.754,60 TL</td><td>1.690,00 TL</td><td>425,00 TL</td><td>8.869,60 TL</td></tr>
<tr><td>B1, BE, C, C1, C1E, CE, D, D1, D1E, DE, G, M</td><td>11.271,20 TL</td><td>1.690,00 TL</td><td>425,00 TL</td><td>13.386,20 TL</td></tr>
</tbody>
</table>
<p>Sürücü belgesi harcı bir defaya mahsus alınır: ilk kez belge alırken, yeni sınıf eklerken ve eski tip (kâğıt) belgeyi yenisiyle değiştirirken ödenir. Yeni tip belgenin süresi dolduğunda, kaybolduğunda ya da yıprandığında harç ödenmez; yalnızca kart ve hizmet bedeli (toplam 2.115,00 TL) ödenir.</p>
<h3>Kimlik kartı</h3>
<p>Kimlik kartı için harç alınmaz, kart bedeli ödenir: değiştirme (bilgi değişikliği, süre dolumu, yıpranma), nüfus cüzdanının kaybı ya da doğumun kanuni bildirim süresi (1 ay) dışında bildirilmesi hâlinde 220,00 TL; yeni tip kimlik kartının kaybında 440,00 TL.</p>

<h2>Cep telefonu IMEI kayıt harcı</h2>
<p>Yurt dışından yolcu beraberinde getirilen ya da yurt dışında alınıp getirilen cep telefonunun Türkiye\'deki hatlarla kullanılabilmesi için IMEI numarasının kimlik bilgileriyle kaydedilmesi gerekir. Kayıttan önce <strong>kullanım izni harcı</strong> ödenir. Harç 492 sayılı Harçlar Kanunu\'na bağlı (8) sayılı tarifenin VIII/1 sırasındadır (6322 sayılı Kanun md. 20 ile eklenmiştir) ve <strong>cihaz başına maktu</strong> alınır; ayrıca değerli kâğıt ya da hizmet bedeli yoktur.</p>
<ul>
<li>2026 tutarı: <strong>54.258,00 TL</strong> (2025\'te 45.614,00 TL; Seri No: 98 Harçlar Kanunu Genel Tebliği, artış %18,95).</li>
<li>İki cihaz için: 2 × 54.258,00 = <strong>108.516,00 TL</strong>.</li>
<li>Harç ödenmeden kaydı yapılan ya da kaydı yapılmayan cihaz, Bilgi Teknolojileri ve İletişim Kurumu (BTK) tarafından hatlarla kullanıma kapatılır. Tarife dipnotuna göre süresinde ödenmeyen harcın fazlasıyla ve gecikme zammıyla tahsil edileceği ikincil kaynaklarda aktarılmaktadır; bu oran araçta hesaplanmaz, kesin tutarı vergi dairesinden öğrenin. Geç ödemenin gecikme zammı için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı</a> aracını kullanabilirsiniz.</li>
<li>Kayıt için tanınan süre ve pasaport başına cihaz sınırı BTK ve gümrük düzenlemeleriyle belirlenir; başvurudan önce güncel koşulları kontrol edin. Ticari amaçla getirilen cihazlar bu harca değil gümrük vergilerine tabidir.</li>
</ul>

<h2>Yurt dışı çıkış harcı</h2>
<p>Yurt dışına çıkış harcı Harçlar Kanunu tarifelerinde değil, <strong>5597 sayılı Kanun md. 1</strong>\'de düzenlenir. Türkiye\'de ikamet eden Türk vatandaşları her çıkışta, çıkıştan önce öder; tutar kişi başınadır. 2026 tutarı <strong>1.250,00 TL</strong>\'dir (7524 sayılı Kanunla belirlenen tutar, her yıl yeniden değerleme oranıyla artar; 10 TL\'nin altındaki kesirler dikkate alınmaz).</p>
<ul>
<li>Dört kişilik aile, muafiyeti olmayan dört kişi için: 4 × 1.250,00 = <strong>5.000,00 TL</strong>. Araçta "Kişi / belge sayısı" alanına yalnız harç ödeyecek kişileri yazın.</li>
<li>Kanunda sayılan muafiyetler: çıkış tarihinde yurt dışında oturma izni bulunanlar, 7 yaşını doldurmamış olanlar, pasavan ve benzeri belgelerle çıkanlar, ticari sefer yapan taşıtların mürettebatı ve Kuzey Kıbrıs Türk Cumhuriyeti\'ne kimlikle çıkanlar (bu muafiyetin kapsamını çıkıştan önce teyit edin). Kanunda öğrenci muafiyeti yoktur.</li>
<li>Yıl başında tutar değişir; 10 Ocak\'a kadar yapılan çıkışlarda önceki yılın tutarıyla ödenmiş harç için fark alınmaz.</li>
<li>Tutar Cumhurbaşkanı kararıyla yıl içinde de değiştirilebilir (2025\'te 710 TL\'den 1.000 TL\'ye çıkarıldı). Kesin tutar ödeme ekranında görünür.</li>
</ul>

<h2>Örnek hesaplama</h2>
<ul>
<li><strong>10 yıllık pasaport:</strong> harç 13.410,40 TL + defter bedeli 1.351,00 TL = <strong>14.761,40 TL</strong>. Aynı başvuruyu üç kişi yapıyorsa 3 × 14.761,40 = 44.284,20 TL.</li>
<li><strong>B sınıfı ilk ehliyet:</strong> harç 6.754,60 TL + kart bedeli 1.690,00 TL + vakıf hizmet bedeli 425,00 TL = <strong>8.869,60 TL</strong>.</li>
<li><strong>Yurt dışından getirilen telefon:</strong> 1 cihaz için IMEI kayıt harcı <strong>54.258,00 TL</strong>; değerli kâğıt ya da hizmet bedeli eklenmez.</li>
<li><strong>Öğrenci pasaportu:</strong> öğrenim gören ve 25 yaşını doldurmamış kişiye verilen pasaport harçtan müstesnadır; yalnızca 1.351,00 TL defter bedeli ödenir.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Harçtan müstesna pasaportlar Harçlar Kanunu md. 85\'te sayılmıştır (ör. diplomatik, hususi ve hizmet pasaportları, yurt dışında öğrenim görecekler, tahsilde olup 25 yaşını doldurmamış olanlar). Muafiyet yalnız harç içindir; defter bedeli ödenir.</li>
<li>Pasaport süresi uzatımı da aynı tutarda harca tabidir.</li>
<li>Sürücü belgesinin vize işlemlerinde sınıf harcının dörtte biri alınır; uluslararası sürücü belgesi harcı ayrıdır. Bu işlemler araçta yer almaz.</li>
<li>Ödeme randevudan önce yapılmalı ve dekont başvuruda yanınızda bulunmalıdır. Tutarlar her yıl ocak ayında değişir; ödeme tarihindeki tutar geçerlidir.</li>
<li>Kalan süreler, kişi sayıları ve muafiyetler beyana dayanır; araç, girdiğiniz bilgilere göre bilgilendirme amaçlı hesap yapar. Kesin tutar ödeme kanalında (vergi dairesi, banka, e-Devlet ya da Dijital Vergi Dairesi) görünür.</li>
<li>Diğer harç ve vergiler için <a href="/araclar/tapu-harci-hesaplama">tapu harcı</a> ve <a href="/araclar/noter-ucreti-hesaplama">noter ücreti</a> araçlarını kullanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 83–94 ve (6) sayılı tarife I (pasaport harçları), md. 85 (istisnalar), (8) sayılı tarife II ve IV (sürücü belgesi ve vize harçları), VIII/1 (yolcu beraberinde getirilen cep telefonu kullanım izni harcı; 6322 sayılı Kanun md. 20); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5597&amp;MevzuatTur=1&amp;MevzuatTertip=5">5597 sayılı Yurt Dışına Çıkış Harcı Hakkında Kanun</a> md. 1 (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7524&amp;MevzuatTur=1&amp;MevzuatTertip=5">7524 sayılı Kanun</a> md. 51 ile değişik, <a href="https://www.resmigazete.gov.tr/eskiler/2024/08/20240802.htm">RG 02.08.2024</a>) ve Yurt Dışına Çıkış Harcı Uygulama Genel Tebliğinde Değişiklik Yapılmasına Dair Tebliğ (Seri No: 1, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">RG 31.12.2025, 5. mükerrer</a>); 2026 tutarları Harçlar Kanunu Genel Tebliği (Seri No: 98, RG 31.12.2025, 5. mükerrer) ile %18,95 artırılmıştır. Değerli kâğıt ve hizmet bedelleri Nüfus ve Vatandaşlık İşleri Genel Müdürlüğünün 01.01.2026 tarihli bedel tablosundan alınmıştır. Son kontrol tarihi 02.12.2026. 2027 tutarları yayımlandığında güncellenecektir.</p>',
    'veraset-ve-intikal-vergisi-hesaplama' => '<h2>Veraset ve intikal vergisi nasıl hesaplanır?</h2>
<p>Veraset ve intikal vergisi, 7338 sayılı Kanuna göre ölüm yoluyla (veraset) ya da bağış gibi karşılıksız bir şekilde (ivazsız intikal) mal edinen kişiden alınır. Mükellef mirası veya bağışı alan kişidir; her mirasçı kendi hissesi için ayrı hesap yapar. Hesap dört adımda ilerler:</p>
<ol>
<li>Size geçen malların değeri bulunur (md. 10). Taşınmazlar emlak vergi değeriyle, araç ve diğer menkuller rayiç bedelle, mevduat ve alacaklar kayıtlı değeriyle, borsada işlem gören hisseler son işlem değeriyle değerlenir.</li>
<li>Belgeli miras borçları, murisin vergi borçları ve cenaze masrafları düşülür (md. 12).</li>
<li>Yakınlık derecesine göre istisna düşülür (md. 4).</li>
<li>Kalan matraha artan oranlı tarife uygulanır (md. 16).</li>
</ol>

<h2>2026 istisna tutarları</h2>
<ul>
<li>Evlatlıklar dahil füruğ (çocuk, torun) ve eşten her birine isabet eden miras hissesi: <strong>2.907.136 TL</strong></li>
<li>Füruğ bulunmaması hâlinde eşe isabet eden miras hissesi: <strong>5.817.845 TL</strong></li>
<li>İvazsız intikaller (bağış, hibe): <strong>66.935 TL</strong></li>
<li>Yarışma, çekiliş ve şans oyunlarında kazanılan ikramiyeler: 66.935 TL (bu ikramiyelerden vergi, düzenleyen kurumca %20 oranında kesilir)</li>
</ul>
<p>Anne, baba, kardeş ve diğer mirasçılar için miras istisnası yoktur. Ev eşyası, murise ait kişisel eşya ve aile hatırası eşya ise değerinden bağımsız olarak vergi dışıdır.</p>

<h2>2026 vergi tarifesi</h2>
<table>
<thead><tr><th>Matrah dilimi</th><th>Veraset</th><th>İvazsız intikal</th></tr></thead>
<tbody>
<tr><td>İlk 3.000.000 TL</td><td>%1</td><td>%10</td></tr>
<tr><td>Sonra gelen 7.000.000 TL</td><td>%3</td><td>%15</td></tr>
<tr><td>Sonra gelen 15.000.000 TL</td><td>%5</td><td>%20</td></tr>
<tr><td>Sonra gelen 30.000.000 TL</td><td>%7</td><td>%25</td></tr>
<tr><td>55.000.000 TL\'yi aşan kısım</td><td>%10</td><td>%30</td></tr>
</tbody>
</table>
<p>Ana, baba, eş ve çocuklardan yapılan ivazsız intikallerde ivazsız tarifenin oranları <strong>yarısı</strong> uygulanarak hesaplanır (%5, %7,5, %10, %12,5, %15). Bu indirim evlatlıktan evlat edinene yapılan bağışlarda uygulanmaz ve veraset tarifesine ayrıca bir indirim yoktur. 7582 sayılı Kanunla eklenen hükme göre, Türkiye\'ye yerleşen ve Gelir Vergisi Kanununun mükerrer 20/D maddesindeki yurt dışı kazanç istisnasından yararlanan kişinin (miras bırakanın) 20 yıllık istisna süresi içinde ölümü hâlinde, bu kişiden veraset yoluyla gerçekleşen intikallerde oran tek ve %1 olarak uygulanır. Belirleyici olan mirasçının değil, ölen kişinin istisna kapsamında olmasıdır.</p>

<h2>Örnek hesaplamalar</h2>
<ol>
<li><strong>Çocuğa miras:</strong> Hissenize 12.000.000 TL düşüyorsa matrah 12.000.000 − 2.907.136 = 9.092.864 TL\'dir. Vergi: 3.000.000 × %1 = 30.000 TL ve 6.092.864 × %3 = 182.785,92 TL, toplam <strong>212.785,92 TL</strong>. Altı taksitte her biri 35.464,32 TL ödenir.</li>
<li><strong>Füruğ yokken eşe miras:</strong> 8.000.000 TL hissede matrah 8.000.000 − 5.817.845 = 2.182.155 TL, vergi %1 ile <strong>21.821,55 TL</strong>\'dir.</li>
<li><strong>Babadan çocuğa bağış:</strong> 5.000.000 TL bağışta matrah 5.000.000 − 66.935 = 4.933.065 TL\'dir. Yarı oranlarla 3.000.000 × %5 = 150.000 TL ve 1.933.065 × %7,5 = 144.979,88 TL, toplam <strong>294.979,88 TL</strong>. Aynı bağış bir arkadaştan gelseydi tam oranlarla vergi 589.959,75 TL olurdu.</li>
</ol>

<h2>Beyan ve ödeme süreleri</h2>
<ul>
<li>Ölüm Türkiye\'de gerçekleşmiş ve mirasçılar Türkiye\'de ise beyanname ölüm tarihini izleyen <strong>4 ay</strong> içinde verilir; yurt dışında bulunan mirasçılar için süre 6 aydır, ölüm yurt dışında ise 4, 6 veya 8 aydır (md. 9).</li>
<li>Bağış gibi ivazsız intikallerde beyanname, malın hukuken edinildiği tarihi izleyen <strong>1 ay</strong> içinde verilir.</li>
<li>Vergi, tahakkuktan itibaren <strong>3 yılda</strong> ve her yıl Mayıs ve Kasım aylarında olmak üzere iki eşit taksitte, toplam 6 taksitte ödenir (md. 19).</li>
<li>Mirasa konu taşınmaz mirasçılar adına vergi beklenmeden tescil edilir; ancak bu taşınmaza düşen vergi tamamen ödenmeden satılamaz ve üzerinde ayni hak kurulamaz.</li>
<li>Beyanname süresinde verilmezse vergi dairesince 15 gün beklenir ve tebliğ yoluyla 15 günlük ek süre daha verilir; bu sürelerde verilen beyanname için vergi ziyaı doğmamış sayılır, ikinci ek sürede verilmesi birinci derece usulsüzlüktür (VUK md. 342, 352).</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Miras istisnası her mirasçının kendi hissesine ayrı ayrı uygulanır; toplam tereke üzerinden tek istisna düşülmez.</li>
<li>Değeri istisna altında kalan mirasta vergi çıkmasa da beyanname verilmesi gerekir.</li>
<li>Hayat sigortası ödemeleri, kamu kurumlarınca bağlanan dul ve yetim aylıkları ve kuru mülkiyet hâlinde geçen mallar gibi özel istisnalar bu araçta ayrıca dikkate alınmaz; ilgili tutarları değere eklemeyin.</li>
</ul>

<p>Mirasla edinilen taşınmaz daha sonra satılırsa alıcı ve satıcının ödeyeceği harcı <a href="/araclar/tapu-harci-hesaplama">tapu harcı hesaplama</a> aracıyla bulabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7338&amp;MevzuatTur=1&amp;MevzuatTertip=3">7338 sayılı Veraset ve İntikal Vergisi Kanunu</a> md. 4, 9, 10, 12, 16 ve 19 (7582 sayılı Kanunla değişik); Veraset ve İntikal Vergisi Kanunu Genel Tebliği (Seri No: 57), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, 33124</a> (5. mükerrer). Son kontrol tarihi: 23.11.2026.</p>',
    'vergi-cezasi-hesaplama' => '<h2>Vergi cezası nasıl hesaplanır?</h2>
<p>213 sayılı Vergi Usul Kanunu (VUK) vergi cezalarını iki ana gruba ayırır. <strong>Vergi ziyaı cezası</strong>, verginin zamanında veya eksiksiz tahakkuk ettirilmemesi hâlinde ziyaa uğratılan vergi üzerinden oranla hesaplanır. <strong>Usulsüzlük</strong> ve <strong>özel usulsüzlük cezaları</strong> ise şekil ve usul kurallarına uyulmamasının karşılığıdır; tutarları kanuna bağlı cetvellerde maktu olarak yer alır ve her yıl yeniden değerleme oranında artırılır. 2026 tutarları, 2025 yeniden değerleme oranı %25,49 uygulanarak VUK Genel Tebliği (Sıra No: 588) ile belirlenmiştir.</p>

<h2>Vergi ziyaı cezası (VUK md. 344)</h2>
<ul>
<li>Ziyaa uğratılan verginin <strong>1 katı</strong> kesilir.</li>
<li>Ziya, 359. maddedeki kaçakçılık fiilleriyle (sahte veya yanıltıcı belge, defter ve kayıtlarda hile) yapılmışsa <strong>3 kat</strong>, bu fiillere iştirak edenlere 1 kat uygulanır.</li>
<li>Kanuni süresi geçtikten sonra, inceleme başlamadan ve takdire sevk edilmeden kendiliğinden verilen beyannamelerde ceza <strong>%50</strong> oranında uygulanır. Pişmanlık şartlarına uyulursa (VUK md. 371) ceza hiç kesilmez; bunun yerine pişmanlık zammı ödenir.</li>
<li>Mükellefiyet tesis ettirmeden ticari, zirai veya mesleki faaliyette bulunularak ziyaa sebebiyet verilmişse ceza <strong>%50 artırılır</strong>.</li>
<li>Diğer vergilerde 300 TL\'ye ulaşmayan ceza kesilmez; damga vergisinde ise kesilecek ceza her kâğıt için 150 TL\'den az olamaz (md. 343). Araç damga vergisinde tek kâğıt varsayar.</li>
</ul>

<h2>2026 usulsüzlük cezaları (VUK md. 352)</h2>
<table>
<thead><tr><th>Mükellef grubu</th><th>I. derece</th><th>II. derece</th></tr></thead>
<tbody>
<tr><td>Sermaye şirketleri</td><td>35.000 TL</td><td>17.000 TL</td></tr>
<tr><td>Birinci sınıf tüccar ve serbest meslek erbabı</td><td>17.000 TL</td><td>8.700 TL</td></tr>
<tr><td>İkinci sınıf tüccarlar</td><td>8.700 TL</td><td>6.000 TL</td></tr>
<tr><td>Beyanname usulüyle gelir vergisine tabi diğerleri</td><td>6.000 TL</td><td>4.000 TL</td></tr>
<tr><td>Kazancı basit usulde tespit edilenler</td><td>4.000 TL</td><td>2.600 TL</td></tr>
<tr><td>Gelir vergisinden muaf esnaf</td><td>2.600 TL</td><td>1.700 TL</td></tr>
</tbody>
</table>
<p>Usulsüzlük re\'sen takdiri gerektirirse ceza iki kat kesilir. Aynı takvim yılında aynı nevi usulsüzlük birden fazla yapılırsa ilki için tam ceza, sonrakilerin her biri için ilk cezanın dörtte biri kesilir (md. 337).</p>

<h2>Özel usulsüzlük cezaları (VUK md. 353)</h2>
<ul>
<li><strong>Fatura, gider pusulası, müstahsil ve serbest meslek makbuzu</strong> verilmemesi veya alınmaması: her belge için belgeye yazılması gereken tutarın %10\'u; ilk tespitte 17.000 TL\'den, sonraki tespitlerde 2 sayılı cetveldeki tutarlardan (35.000, 53.000, 70.000, 87.000 ve altıncı tespitten itibaren 170.000 TL) az olamaz. Her belge türü için yıllık üst sınır 17.000.000 TL\'dir.</li>
<li><strong>Perakende satış fişi, ödeme kaydedici cihaz fişi, sevk irsaliyesi</strong> ve benzerleri: her belge için ilk tespitte 17.000 TL, sonraki tespitlerde aynı cetvel tutarları; tespit başına 1.700.000 TL, yıllık 17.000.000 TL üst sınır.</li>
<li>Vergi mükellefi olmayan kişilerin belge almaması: belge başına 8.700 TL, yıllık en fazla 87.000 TL.</li>
<li>Defterlerin işyerinde bulundurulmaması, günü gününe kayıt yapılmaması, levha asılmaması: her tespit için 3.000 TL.</li>
</ul>
<p>Belgeyi alması gereken kişi, belgenin düzenlenmediğini idarenin bilgisine girmeden önce 5 iş günü içinde bildirirse alıcıya ceza kesilmez, düzenleyene ceza 3 kat uygulanır. VUK kapsamı dışında bir belge düzenlenmişse ceza 2 kat, bu durum da bildirilmişse 6 kat olur. Kanun, katlanmış cezaya tespit başı ve yıllık üst sınırların nasıl uygulanacağını açıkça düzenlemez; araç üst sınırı kat uygulandıktan sonraki tutara uygular (yorum).</p>

<h2>Tekerrür, indirim ve uzlaşma</h2>
<ul>
<li><strong>Tekerrür (md. 339):</strong> Vergi ziyaı cezası kesinleştikten sonra 5 yıl, usulsüzlük cezası kesinleştikten sonra 2 yıl içinde (sürelerin bittiği takvim yılı sonuna kadar) yeniden ceza kesilirse vergi ziyaı cezası %50, usulsüzlük cezası %25 artırılır. Artırım, kesinleşen önceki cezayı aşamaz.</li>
<li><strong>İndirim (md. 376):</strong> İhbarnamenin tebliğinden itibaren 30 gün içinde başvurup vergiyi ve cezanın kalan kısmını vadesinde öderseniz cezanın <strong>yarısı</strong> indirilir. Fiil bazında toplamı 40.000 TL\'yi aşmayan usulsüzlük ve özel usulsüzlük cezalarında indirim oranı %50 artırımlı uygulanır, yani cezanın <strong>%75</strong>\'i indirilir.</li>
<li><strong>Uzlaşma (ek md. 1 ve 11):</strong> Vergi ziyaı cezaları (359. madde fiilleri hariç) ile 40.000 TL\'yi aşan usulsüzlük ve özel usulsüzlük cezaları için tarhiyat öncesi veya sonrası uzlaşma istenebilir. Uzlaşma talep edilen tarhiyatta 376. madde indiriminden yararlanılamaz.</li>
</ul>

<h2>Örnek hesaplamalar</h2>
<ol>
<li>İncelemede 100.000 TL KDV farkı bulunursa vergi ziyaı cezası 100.000 TL\'dir. 30 gün içinde indirim talep edilip ödeme yapılırsa ceza <strong>50.000 TL</strong>\'ye iner; vergiyle birlikte 150.000 TL ve vergi aslına gecikme faizi ödenir. Aynı fark sahte belge kullanımından doğduysa ceza 300.000 TL, indirimli tutar 150.000 TL olur.</li>
<li>KDV beyannamesini süresinde vermeyen sermaye şirketine 35.000 TL birinci derece usulsüzlük cezası kesilir. Tutar 40.000 TL\'yi aşmadığı için indirimli ödeme <strong>8.750 TL</strong>\'dir. Aynı yıl üç beyanname geç verilmişse ceza 35.000 + 2 × 8.750 = 52.500 TL olur; indirimli tutar 26.250 TL\'dir ve uzlaşma istenebilir.</li>
<li>250.000 TL\'lik fatura ilk tespitte düzenlenmemişse ceza 250.000 × %10 = 25.000 TL\'dir (17.000 TL\'nin üzerinde). İndirimle <strong>6.250 TL</strong> ödenir.</li>
</ol>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Aynı fiille hem vergi ziyaı hem usulsüzlük oluşursa yalnız miktarca ağır olan ceza kesilir (md. 336); özel usulsüzlükte bu kural uygulanmaz.</li>
<li>Vergi aslı için ayrıca gecikme faizi hesaplanır; tutarını <a href="/araclar/pismanlik-zammi-hesaplama">pişmanlık zammı ve gecikme faizi hesaplama</a> aracıyla bulabilirsiniz.</li>
<li>Ceza ihbarnamesine karşı dava açma, uzlaşma ve indirim başvurusu süreleri tebliğ tarihinden başlar; e-Tebligatla gelen ihbarnamede tebliğ tarihini ve son günleri <a href="/araclar/e-tebligat-sure-hesaplama">e-Tebligat süre hesaplama</a> aracıyla bulabilirsiniz.</li>
<li>İzaha davet (md. 370) ve pişmanlık (md. 371) kapsamındaki durumlarda ceza kesilmez veya indirimli kesilir; bu araç o hesapları yapmaz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 336, 337, 339, 343, 344, 352, 353, 359, 376, ek md. 1 ve ek md. 11 (7524 sayılı Kanunla değişik); VUK Genel Tebliği (Sıra No: 588), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, 33124</a> (5. mükerrer); VUK Genel Tebliği (Sıra No: 592, uzlaşma komisyonları), <a href="https://www.resmigazete.gov.tr/eskiler/2026/03/20260328.htm">Resmî Gazete 28.03.2026, 33207</a>; Gelir İdaresi Başkanlığı Vergi Cezalarında İndirim Uygulaması Broşürü (Ağustos 2026). Son kontrol tarihi: 23.11.2026.</p>',
    'otv-hesaplama' => '<h2>Otomobilde ÖTV nasıl hesaplanır?</h2>
<p>Binek otomobiller 4760 sayılı Özel Tüketim Vergisi Kanununa ekli (II) sayılı listenin 87.03 G.T.İ.P. numarasında yer alır. ÖTV, aracın ilk iktisabında <strong>vergisiz satış bedeli</strong> (ÖTV matrahı) üzerinden alınır; oran motor silindir hacmine, hibrit ve elektrikli araçlarda ayrıca motor gücüne ve matrahın hangi dilimde kaldığına göre belirlenir. KDV ise ÖTV dahil tutar üzerinden hesaplanır:</p>
<p><code>ÖTV = vergisiz fiyat × ÖTV oranı</code><br><code>KDV = (vergisiz fiyat + ÖTV) × %20</code><br><code>Anahtar teslim fiyat = vergisiz fiyat + ÖTV + KDV</code></p>
<p>Oran, matrahın tamamına uygulanır; gelir vergisindeki gibi dilim dilim hesaplanmaz. Bu nedenle matrah bir sınırı birkaç lira aştığında ÖTV oranı ve fiyat sıçrar.</p>

<h2>2026\'da uygulanan oranlar</h2>
<p>Oran ve matrah sınırları 23 Temmuz 2025 tarihli ve 10115 sayılı Cumhurbaşkanı Kararıyla belirlenmiştir (Resmî Gazete 24.07.2025). Sınırlar "aşmayanlar" ifadesiyle yazıldığından sınır tutarı alt dilime dahildir.</p>
<table>
<thead><tr><th>Araç</th><th>ÖTV matrahı</th><th>Oran</th></tr></thead>
<tbody>
<tr><td rowspan="4">1.400 cm³\'e kadar</td><td>650.000 TL\'ye kadar</td><td>%70</td></tr>
<tr><td>650.000 – 900.000 TL</td><td>%75</td></tr>
<tr><td>900.000 – 1.100.000 TL</td><td>%80</td></tr>
<tr><td>1.100.000 TL üzeri</td><td>%90</td></tr>
<tr><td rowspan="4">1.400 – 1.600 cm³</td><td>850.000 TL\'ye kadar</td><td>%75</td></tr>
<tr><td>850.000 – 1.100.000 TL</td><td>%80</td></tr>
<tr><td>1.100.000 – 1.650.000 TL</td><td>%90</td></tr>
<tr><td>1.650.000 TL üzeri</td><td>%100</td></tr>
<tr><td rowspan="2">1.600 – 2.000 cm³</td><td>1.650.000 TL\'ye kadar</td><td>%150</td></tr>
<tr><td>1.650.000 TL üzeri</td><td>%170</td></tr>
<tr><td>1.600 – 1.800 cm³ hibrit, elektrik motoru 50 kW\'tan güçlü</td><td>1.250.000 TL\'ye kadar / üzeri</td><td>%70 / %80</td></tr>
<tr><td>2.000 cm³ üzeri</td><td>Tüm matrahlar</td><td>%220</td></tr>
<tr><td>2.000 – 2.500 cm³ hibrit, elektrik motoru 100 kW\'tan güçlü</td><td>1.650.000 TL\'ye kadar / üzeri</td><td>%150 / %170</td></tr>
<tr><td>Şarj edilebilir hibrit, 1.600 cm³\'e kadar</td><td>1.350.000 TL\'ye kadar / üzeri</td><td>%45 / %75</td></tr>
<tr><td>Şarj edilebilir hibrit, 1.600 – 1.800 cm³</td><td>1.350.000 TL\'ye kadar</td><td>%85</td></tr>
<tr><td>Elektrikli, 160 kW\'a kadar</td><td>1.650.000 TL\'ye kadar / üzeri</td><td>%25 / %55</td></tr>
<tr><td>Elektrikli, 160 kW üzeri</td><td>1.650.000 TL\'ye kadar / üzeri</td><td>%65 / %75</td></tr>
</tbody>
</table>
<p>Şarj edilebilir hibrit satırları; ağırlıklı birleşik CO₂ emisyonu 25 g/km\'nin altında ve eşdeğer elektrikli menzili en az 70 km olan araçlar içindir. Karar, 1.600–1.800 cm³ şarj edilebilir hibritlerde 1.350.000 TL\'yi aşan matrah ile 1.800 cm³\'ü aşanlar için ayrı satır içermez. Bu durumlarda araç tahmini bir oran uygulamaz, sonuç yerine "Kararda satır yok" uyarısı gösterir.</p>

<h2>Asgari ÖTV tutarı</h2>
<p>7590 sayılı Kanunun 14. maddesiyle (Resmî Gazete 31.07.2026, 33326) ÖTV Kanununun 12. maddesine eklenen hükme göre 31 Temmuz 2026\'dan itibaren 87.03\'teki otomobillerde oranla hesaplanan ÖTV <strong>100.000 TL\'den az olamaz</strong> (L sınıfı araçlarda 30.000 TL). Bu taban, düşük oranlı ve düşük fiyatlı elektrikli araçlarda etkilidir: vergisiz fiyatı 400.000 TL\'nin altındaki %25 oranlı bir elektrikli araçta ÖTV 100.000 TL\'ye tamamlanır (2026 tutarıyla).</p>
<p>Asgari tutarlar her yıl bir önceki yıl için Vergi Usul Kanununa göre belirlenen yeniden değerleme oranında artırılır ve 100 TL\'yi aşmayan kesirler dikkate alınmaz. 2026 yılı yeniden değerleme oranı %27,83 olarak ilan edildiğinden (599 Sıra No. VUK Genel Tebliği, Resmî Gazete 24.11.2026, 33440) asgari tutar <strong>01.01.2027\'den itibaren 127.800 TL</strong>\'dir (100.000 × 1,2783 = 127.830 TL; kesir atılarak). L sınıfı araçlarda aynı hesapla 38.300 TL olur. Cumhurbaşkanı, aynı maddeye eklenen (ç) bendiyle bu tutarları 10 katına kadar artırmaya veya sıfıra indirmeye yetkilidir. Araç, hesap tarihinde (seçili dönem; seçim yoksa bugün) yürürlükte olan tutarı uygular.</p>

<h2>Örnek hesaplamalar</h2>
<ol>
<li><strong>1.4 litre benzinli:</strong> Vergisiz fiyat 600.000 TL ise oran %70, ÖTV 420.000 TL, KDV (600.000 + 420.000) × %20 = 204.000 TL ve anahtar teslim fiyat <strong>1.224.000 TL</strong>\'dir.</li>
<li><strong>1.6 litre dizel:</strong> Vergisiz fiyat 1.000.000 TL ise oran %80, ÖTV 800.000 TL, KDV 360.000 TL, anahtar teslim fiyat <strong>2.160.000 TL</strong>\'dir. Ters hesapta 2.160.000 TL girildiğinde vergisiz fiyat yine 1.000.000 TL bulunur.</li>
<li><strong>150 kW elektrikli:</strong> Vergisiz fiyat 1.200.000 TL ise ÖTV %25 ile 300.000 TL, KDV 300.000 TL, anahtar teslim fiyat 1.800.000 TL\'dir. Vergisiz fiyat 350.000 TL olsaydı oranla bulunan 87.500 TL yerine 100.000 TL ÖTV alınır ve fiyat 540.000 TL olurdu; 01.01.2027\'den itibaren ÖTV 127.800 TL, anahtar teslim fiyat 573.360 TL olur.</li>
</ol>

<h2>Anahtar teslim fiyattan geri hesap</h2>
<p>Ters hesapta araç, fiyatı önce KDV\'den arındırır, sonra her dilim için "vergisiz fiyat × (1 + oran)" eşitliğini çözer ve sonucu o dilimin sınırları içinde olan oranı seçer. Dilim geçişlerinde fiyat sıçradığından bazı anahtar teslim fiyatlara karşılık gelen bir vergisiz fiyat yoktur. Örneğin 1.400 cm³\'e kadar bir araçta vergisiz fiyat 650.000 TL iken anahtar teslim fiyat 1.326.000 TL\'dir; matrah bu sınırı aştığında oran %75\'e çıkar ve fiyat 1.365.000 TL\'nin üzerine geçer. Aradaki bir tutar girildiğinde araç sınırdaki iki fiyatı gösterir.</p>

<h2>Motosiklette ÖTV</h2>
<p>Motosikletler (mopedler dahil) (II) sayılı listenin 87.11 G.T.İ.P. numarasında yer alır. Otomobilden farklı olarak <strong>matrah dilimi yoktur</strong>: oran yalnız motor silindir hacmine, sadece elektrik motorlu motosikletlerde ise motor gücüne göre belirlenir ve fiyat ne olursa olsun değişmez. Asgari ÖTV tutarı (100.000 TL) yalnız 87.03\'teki otomobiller için öngörüldüğünden motosiklette uygulanmaz. Araçta "Motosiklet" seçeneğini işaretleyin.</p>
<table>
<thead><tr><th>Motosiklet</th><th>G.T.İ.P.</th><th>Oran</th></tr></thead>
<tbody>
<tr><td>Benzinli / hibrit, silindir hacmi 250 cm³\'e kadar (250 dahil)</td><td>87.11</td><td>%8</td></tr>
<tr><td>Benzinli / hibrit, silindir hacmi 250 cm³\'ü geçen</td><td>87.11</td><td>%37</td></tr>
<tr><td>Sadece elektrik motorlu, motor gücü 20 kW\'a kadar</td><td>8711.60.90.00.12</td><td>%3</td></tr>
<tr><td>Sadece elektrik motorlu, motor gücü 20 kW\'ı geçen</td><td>8711.60.90.00.11</td><td>%37</td></tr>
<tr><td>Pedal yardımlı, yardımcı elektrik motorunun sürekli nominal gücü 250 W\'a kadar</td><td>8711.60.10.00.00</td><td>%3</td></tr>
</tbody>
</table>
<p>Hesap otomobildeki gibidir: <code>ÖTV = vergisiz fiyat × oran</code>, <code>KDV = (vergisiz fiyat + ÖTV) × %20</code>. Ters hesapta tek oran olduğundan <code>vergisiz fiyat = anahtar teslim fiyat ÷ ((1 + oran) × 1,20)</code> eşitliği her fiyat için çözülür; otomobildeki sıçrama aralığı oluşmaz.</p>
<ol>
<li><strong>125 cm³ benzinli:</strong> Vergisiz fiyat 100.000 TL ise ÖTV %8 ile 8.000 TL, KDV (108.000 × %20) 21.600 TL, anahtar teslim fiyat <strong>129.600 TL</strong>\'dir.</li>
<li><strong>251 cm³ benzinli:</strong> Vergisiz fiyat 400.000 TL ise oran %37, ÖTV 148.000 TL, KDV 109.600 TL, anahtar teslim fiyat <strong>657.600 TL</strong>\'dir. Silindir hacmi tam 250 cm³ olsaydı oran %8 olurdu.</li>
<li><strong>Elektrikli, 15 kW:</strong> Vergisiz fiyat 80.000 TL ise ÖTV %3 ile 2.400 TL, KDV 16.480 TL, anahtar teslim fiyat <strong>98.880 TL</strong>\'dir. Aynı modelin 25 kW\'lık sürümünde oran %37\'dir.</li>
<li><strong>Ters hesap:</strong> 250 cm³\'lük bir motosikletin anahtar teslim fiyatı 194.400 TL ise vergisiz fiyat 194.400 ÷ (1,08 × 1,20) = <strong>150.000 TL</strong>, ÖTV 12.000 TL ve KDV 32.400 TL\'dir.</li>
</ol>
<p>Motosiklette sık yapılan hatalar: silindir hacmini litre olarak girmek (1,2 litre yerine 1.200 cm³ yazın), hibrit motosikleti elektrikli saymak (hibritler silindir hacmine göre vergilenir) ve 250 cm³ sınırını "250\'nin altı" sanmak (250 cm³ dahil %8\'dir). ATV ve UTV gibi arazi taşıtları 87.11\'de değil, (II) sayılı listede ayrı satırdadır ve bu seçenekle hesaplanmaz. Motosikletin yıllık vergisi için <a href="/araclar/mtv-hesaplama">MTV hesaplama</a> aracına bakabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Cumhurbaşkanı oranları ve matrah sınırlarını kararla değiştirebilir. Satın alma öncesi güncel oranı satıcıdan veya Gelir İdaresinin ÖTV (II) sayılı liste sayfasından kontrol edin.</li>
<li>Engelli bireylere yönelik ÖTV istisnası, ticari taşıt ve ikinci el araç işlemleri bu hesaplamanın kapsamı dışındadır.</li>
<li>Noter, tescil ve plaka harçları, trafik sigortası ve motorlu taşıtlar vergisi anahtar teslim fiyata dahil değildir. Yıllık vergiyi <a href="/araclar/mtv-hesaplama">MTV hesaplama</a> aracıyla görebilirsiniz.</li>
</ul>

<h2>Kapsam ve yorum notları</h2>
<ul>
<li>Şarj edilebilir hibritlerde Kararda satırı bulunmayan durumlar (1.600–1.800 cm³ ve matrahı 1.350.000 TL\'yi aşanlar ile 1.800 cm³\'ü aşanlar) için araç hesap yapmaz. Bu araçlara genel veya hibrit satırların mı uygulanacağı konusunda Gelir İdaresinin yayımlanmış bir özelgesi ya da duyurusu bulunamamıştır; oranı satıcıdan veya özelge yoluyla Gelir İdaresinden teyit edin.</li>
<li>Araç yalnız L sınıfı dışındaki binek otomobiller için asgari tutarı (2026\'da 100.000 TL, 2027\'de 127.800 TL) uygular. L sınıfı araçlardaki 30.000 TL asgari tutar ile asgari tutarın uygulanmadığı araçlar (içten yanmalı motorlu ve elektrik motor gücü 4 kW\'ın altındaki L sınıfı araçlar, T sınıfı araçlar) kapsam dışıdır.</li>
<li>Asgari tutar her yıl bir önceki yılın yeniden değerleme oranında artırılır: 31.07.2026–31.12.2026 arasında 100.000 TL, 01.01.2027\'den itibaren 127.800 TL uygulanır (2026 yeniden değerleme oranı %27,83). Cumhurbaşkanı farklı bir tutar belirlerse araç o tutarla güncellenir.</li>
<li>Motosiklet oranları Gelir İdaresinin yayımladığı güncel (II) sayılı listeden (31.07.2026 sürümü) alınmıştır; 02.12.2026 itibarıyla 87.11 oranlarını değiştiren yeni bir karar bulunamamıştır. Engelli bireylere yönelik istisna ve ikinci el motosiklet satışları kapsam dışıdır.</li>
<li>10115 sayılı Cumhurbaşkanı Kararından sonra 87.03 oranlarını veya matrah sınırlarını değiştiren bir karar bulunamamıştır (son tarama: 02.12.2026).</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4760&amp;MevzuatTur=1&amp;MevzuatTertip=5">4760 sayılı Özel Tüketim Vergisi Kanunu</a> md. 11, 12 ve ekli (II) sayılı liste (motosikletler için 87.11, 8711.60.10 ve 8711.60.90 satırları; oranlar Gelir İdaresi Başkanlığının yayımladığı güncel (II) sayılı listeden, 31.07.2026 sürümü, gib.gov.tr — mevzuat.gov.tr\'deki konsolide kanun metni bu satırlarda güncellenmemiştir ve oranı 0 gösterir); 23/7/2025 tarihli ve 10115 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/07/20250724.htm">Resmî Gazete 24.07.2025, 32965</a>); 7590 sayılı Kanun md. 14 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731.htm">Resmî Gazete 31.07.2026, 33326</a>; ÖTV Kanunu md. 12/1 ve 12/2-ç); 599 Sıra No. Vergi Usul Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">Resmî Gazete 24.11.2026, 33440</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 24. Son kontrol tarihi: 02.12.2026.</p>',
    'defter-tutma-usulu-tespiti' => '<h2>Defter tutma usulü nasıl belirlenir?</h2>
<p>Vergi Usul Kanunu tüccarları iki sınıfa ayırır (VUK md. 176). <strong>Birinci sınıf tüccarlar</strong> bilanço esasına, <strong>ikinci sınıf tüccarlar</strong> işletme hesabı esasına göre defter tutar. Ticaret şirketleri (kollektif, komandit, limited, anonim) ve kurumlar vergisi mükellefleri iş hacminden bağımsız olarak birinci sınıftır (md. 177/4–5). Gerçek kişi tüccarlar ve adi ortaklıklar ise yıllık iş hacmine göre sınıflandırılır.</p>
<p>İş hacmi faaliyetin türüne göre ölçülür ve o yılın hadleriyle karşılaştırılır:</p>
<ul>
<li><strong>Alım satım ve imalat (177/1):</strong> yıllık alış ya da satış tutarı haddi aşarsa.</li>
<li><strong>Hizmet ve diğer işler (177/2):</strong> yıllık gayrisafi iş hasılatı haddi aşarsa.</li>
<li><strong>Karma faaliyet (177/3):</strong> iş hasılatının beş katı ile yıllık satış tutarının toplamı haddi aşarsa.</li>
</ul>

<h2>2026 yılı hadleri</h2>
<table>
<thead><tr><th>Ölçüt</th><th>Had (TL)</th></tr></thead>
<tbody>
<tr><td>Yıllık alış tutarı (177/1)</td><td>2.500.000</td></tr>
<tr><td>Yıllık satış tutarı (177/1)</td><td>3.500.000</td></tr>
<tr><td>Gayrisafi iş hasılatı (177/2)</td><td>1.200.000</td></tr>
<tr><td>5 × hasılat + satış (177/3)</td><td>2.500.000</td></tr>
</tbody>
</table>
<p>Hadler 588 Sıra No.lu VUK Genel Tebliği ile 1.1.2026\'dan geçerlidir (VUK mük. 298 yeniden değerleme). 2027 hadleri tebliğ yayımlanınca eklenir; tahmini tutar kullanılmaz.</p>

<h2>Sınıf değiştirme kuralları</h2>
<table>
<thead><tr><th>Durum</th><th>Sonuç</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>İşletme hesabında, bir yılda hadler %20\'yi aşan oranda aşıldı (oran &gt; 1,20)</td><td>İzleyen yıldan bilanço esası (zorunlu)</td><td>VUK 180/1</td></tr>
<tr><td>İşletme hesabında, arka arkaya iki yıl hadler aşıldı</td><td>İkinci yılı izleyen yıldan bilanço esası (zorunlu)</td><td>VUK 180/2</td></tr>
<tr><td>Bilanço esasında, bir yılda iş hacmi hadlerin %20\'sinden fazla altında (oran &lt; 0,80)</td><td>İzleyen yıldan işletme hesabına geçebilir (isteğe bağlı)</td><td>VUK 179/1</td></tr>
<tr><td>Bilanço esasında, arka arkaya üç yıl hadlerin altında</td><td>Üçüncü yılı izleyen yıldan işletme hesabına geçebilir</td><td>VUK 179/2</td></tr>
</tbody>
</table>
<p>Her yıl kendi hadleriyle karşılaştırılır. Kanun "aşanlar" dediği için hadde tam eşit tutar aşım sayılmaz.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Tek yılda %20 üzeri aşım:</strong> İşletme hesabı tutan bir gerçek kişinin 2026 satışı 4.300.000 TL, alışı 2.400.000 TL\'dir. Satış oranı 4.300.000 ÷ 3.500.000 = 1,2286, alış oranı 0,96; büyük olan 1,2286, 1,20\'yi aştığı için <strong>2027\'den itibaren bilanço esası</strong> zorunludur.</p>
<p><strong>İki yıl üst üste aşım:</strong> Hizmet işletmesinin hasılatı 2025\'te 1.100.000 TL (had 990.000 TL, oran 1,11), 2026\'da 1.300.000 TL\'dir (had 1.200.000 TL, oran 1,08). İki yıl da hadler aşıldığından 2027\'den bilanço esasına geçilir. Yalnız 2026\'da aşılsaydı işletme hesabı devam ederdi.</p>
<p><strong>Bilançodan işletmeye:</strong> Bilanço esasındaki gerçek kişinin 2026 alışı 1.800.000 TL (0,72), satışı 2.700.000 TL\'dir (0,77). İki oranın büyüğü 0,80\'in altında olduğu için 2027\'den işletme hesabına geçebilir. Aynı tutarlarla bir limited şirket bilanço esasında kalır.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Tutarlara KDV\'yi dahil etmek:</strong> alış, satış ve hasılat KDV hariç alınır.</li>
<li><strong>Eski yılı yeni hadle karşılaştırmak:</strong> her yılın iş hacmi o yılın hadleriyle değerlendirilir.</li>
<li><strong>Şirketlerde işletme hesabı beklemek:</strong> ticaret şirketleri iş hacmi düşük olsa da bilanço esasında defter tutar.</li>
<li><strong>Serbest meslek kazancını bu kurallara tabi tutmak:</strong> serbest meslek erbabı serbest meslek kazanç defteri tutar.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 176 (tüccar sınıfları), 177 (birinci sınıf), 178 (ikinci sınıf), 179 (birinciden ikinciye geçiş), 180 (ikinciden birinciye geçiş), 181 (isteğe bağlı bilanço) ve mükerrer 298 (yeniden değerleme); 588 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025, 33124</a> 5. Mük.). Yeni işe başlayanlar yıllık iş hacmine göre sınıflandırılıncaya kadar ikinci sınıf tüccar gibi hareket edebilir (md. 178).</p>
<p>Basit usul ve esnaf muaflığı için <a href="/araclar/esnaf-muafiyeti-kontrol">esnaf muafiyeti kontrolü</a>, aylık KDV beyannamesi için <a href="/araclar/kdv-beyannamesi-hesaplama">KDV beyannamesi hesaplama</a>, e-Defter ve e-Fatura yükümlülüğü için <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura ve e-Arşiv zorunluluk kontrolü</a>, yeniden değerleme oranı için <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a> sayfasına bakabilirsiniz.</p>
<p>Sonuç ön değerlendirmedir ve bilgilendirme amaçlıdır. Karma faaliyet, ortaklıklar ve kıst yıl gibi özel durumlarda Gelir İdaresi özelgelerine bakılmalıdır.</p>',
    'gumruk-vergisi-hesaplama' => '<h2>Gümrük vergisi nasıl hesaplanır?</h2>
<p>İthalatta vergiler zincir hâlinde hesaplanır. Önce eşyanın gümrük kıymeti bulunur: fatura bedeline giriş yerine kadar olan navlun, sigorta ve yükleme giderleri ile alıcının üstlendiği komisyon, ambalaj, royalti gibi unsurlar eklenir (Gümrük Kanunu md. 24 ve 27). Döviz tutar, beyannamenin tescil edildiği gündeki TCMB döviz satış kuruyla Türk lirasına çevrilir (md. 30). Gümrük vergisi (GV) ve ilave gümrük vergisi (İGV) bu kıymet üzerinden alınır. Vadeli ödemelerde KKDF eklenir. ÖTV ve KDV ise önceki vergileri de içeren matrah üzerinden hesaplanır.</p>
<p>GV ve İGV oranları eşyanın GTİP\'ine ve menşeine göre değişir. Araç tarife sorgulamaz; oranları Ticaret Bakanlığının tarife sorgulamasından alıp kendiniz girersiniz.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Gümrük kıymeti</td><td>(bedel + navlun + sigorta + diğer ilaveler) × kur</td><td>GK md. 24, 27, 30</td></tr>
<tr><td>Gümrük vergisi</td><td>kıymet × GV oranı</td><td>GK md. 15, İthalat Rejimi Kararı</td></tr>
<tr><td>İlave gümrük vergisi</td><td>kıymet × İGV oranı</td><td>İGV Kararı (Karar 3351)</td></tr>
<tr><td>KKDF</td><td>kıymet × %6 (yalnız mal mukabili, kabul kredili, vadeli akreditif)</td><td>88/12944 s. Karar, 2011/2304 s. BKK</td></tr>
<tr><td>Damga vergisi</td><td>beyanname başına maktu (2026: 1.605,80 TL)</td><td>DVK (1) s. tablo IV-2</td></tr>
<tr><td>ÖTV matrahı</td><td>kıymet + GV + İGV + KKDF + damga + diğer giderler</td><td>ÖTVK md. 11/3</td></tr>
<tr><td>KDV matrahı</td><td>ÖTV matrahı + ÖTV</td><td>KDVK md. 21</td></tr>
<tr><td>İthalat KDV\'si</td><td>KDV matrahı × KDV oranı</td><td>KDVK md. 28</td></tr>
</tbody>
</table>
<p>Her vergi kuruşa yuvarlanır. Gümrüklenmiş maliyet (KDV hariç), KDV matrahına eşittir. KDV indirim hakkı olan işletme için ithalat KDV\'si maliyete girmez; nihai tüketici için girer.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Ticari ithalat (Çin, mal mukabili):</strong> FOB 10.000 USD, navlun 800 USD, sigorta 50 USD, örnek kur 40,00; GV %10, İGV %20, KDV %20.</p>
<ul>
<li>Kıymet = 10.850 × 40 = <strong>434.000,00 TL</strong></li>
<li>GV = 43.400,00 TL; İGV = 86.800,00 TL; KKDF (%6) = 26.040,00 TL; damga vergisi 1.605,80 TL</li>
<li>KDV matrahı = 591.845,80 TL; KDV = <strong>118.369,16 TL</strong></li>
<li>Toplam vergi = <strong>276.214,96 TL</strong>; gümrüklenmiş maliyet (KDV hariç) 591.845,80 TL</li>
</ul>
<p><strong>ÖTV\'li eşya (peşin ödeme):</strong> CIF 2.000 USD, örnek kur 40,00; GV %5, ÖTV %25, KDV %20. Kıymet 80.000 TL, GV 4.000 TL, damga 1.605,80 TL. ÖTV matrahı 85.605,80 TL, ÖTV 21.401,45 TL; KDV matrahı 107.007,25 TL, KDV 21.401,45 TL. Toplam vergi <strong>48.408,70 TL</strong>. Peşin ödemede KKDF alınmaz.</p>

<h2>Posta, hızlı kargo ve reçeteli ilaç</h2>
<p>6 Ocak 2026 tarihli ve 10813 sayılı Cumhurbaşkanı Kararı (RG 07.01.2026/33130) 06.02.2026\'da yürürlüğe girdi. Gerçek kişiye gelen ve kıymeti 1.500 avroyu geçmeyen e-ticaret gönderileri artık ilk avrodan itibaren normal usulde beyan edilir; 30 avroluk muafiyet kalktı. Örneğin Çin\'den 25 € ürün ve 5 € kargo (kur 45,00; GV %20, İGV %20) için kıymet 1.350 TL, GV ve İGV 270\'er TL olur. KDV matrahına gümrük beyannamesi damga vergisi (1.605,80 TL) de girer: (1.350 + 270 + 270 + 1.605,80) × %20 = 699,16 TL KDV. Gönderi posta liste beyannamesiyle beyan edilirse (araçta damga vergisi seçimi "Posta liste beyanı") damga vergisi 8,30 TL\'dir ve KDV (1.350 + 270 + 270 + 8,30) × %20 = 379,66 TL olur.</p>
<p>%30 (AB\'den doğrudan) ve %60 (diğer ülkeler) oranlı tek ve maktu vergi artık yalnız rapor veya reçeteyle gelen, 1.500 avroyu geçmeyen ilaç ve takviye edici gıdaya uygulanır; ÖTV (IV) listesindeki eşyada oran 20 puan artar. 200 € ilaç ve 20 € kargo, kur 45,00: ABD\'den 5.940,00 TL, AB\'den 2.970,00 TL.</p>
<p>Ticaret Bakanlığının posta ve hızlı kargo sıkça sorulan sorularına (05.03.2026) göre navlun gönderide ayrı gösterilmemişse eşya bedeline 3 € emsal navlun eklenir; kişisel kullanım için gelen kitap ve basılı yayında tek ve maktu vergi oranı %0\'dır. Araç navlun alanı boş bırakıldığında emsal navlunu ekler ve kitap seçeneğinde vergiyi sıfır hesaplar.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>CIF faturada navlun ve sigortayı ayrıca eklemek (çift sayım). FOB veya EXW teslimde ise bu kalemleri eklemeyi unutmak.</li>
<li>Peşin, akreditif ya da vesaik mukabili ödemede KKDF hesaplamak.</li>
<li>Gümrük müşavirliği ücreti ve ardiye gibi KDV\'li hizmetleri KDV matrahına katmak; bunlar ayrı faturayla gelir.</li>
<li>Beyanname tescil tarihi yerine fatura tarihindeki kuru kullanmak.</li>
<li>Menşe belgesi olmayan eşyaya tercihli (sıfır) İGV oranı uygulamak.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4458&amp;MevzuatTur=1&amp;MevzuatTertip=5">4458 sayılı Gümrük Kanunu</a> md. 15, 24, 27, 28 ve 30</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 21 ve 28; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4760&amp;MevzuatTur=1&amp;MevzuatTertip=5">4760 sayılı ÖTV Kanunu</a> md. 11/3</li>
<li>88/12944 sayılı KKDF Kararı ve 2011/2304 sayılı BKK (<a href="https://www.resmigazete.gov.tr/eskiler/2011/10/20111013.htm">RG 13.10.2011/28083</a>)</li>
<li>Damga Vergisi Genel Tebliği Seri No: 71 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025/33124</a> 5. Mük.)</li>
<li>2009/15481 sayılı Karar md. 62 ve 126; 10813 sayılı CK (<a href="https://www.resmigazete.gov.tr/eskiler/2026/01/20260107.htm">RG 07.01.2026/33130</a>); Ticaret Bakanlığı Genelgesi 2026/4</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Ödenecek tutar gümrük beyannamesindeki tahakkuktur. Gözetim kıymeti, damping, ek mali yükümlülük, dahilde işleme ve teşvik belgesi gibi özel durumlar kapsam dışıdır. Son kontrol: 01.12.2026.</p>

<h2>İthal malın vergisi ve satış kârı</h2>
<ul>
<li><a href="/araclar/otv-hesaplama">ÖTV hesaplama (binek araç)</a></li>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
<li><a href="/araclar/kur-farki-hesaplama">Kur farkı hesaplama</a></li>
<li><a href="/araclar/damga-vergisi-hesaplama">Damga vergisi hesaplama</a></li>
<li><a href="/araclar/harc-hesaplama">Harç hesaplama</a></li>
<li><a href="/araclar/pazaryeri-kar-hesaplama">Pazaryeri kâr hesaplama</a> (gümrüklenmiş maliyetle satış kârı)</li>
</ul>',
    'esnaf-muafiyeti-kontrol' => '<h2>Üç vergilendirme durumu</h2>
<p>Ticari faaliyette bulunan gerçek kişiler üç gruptan birine girer. <strong>Esnaf muaflığında</strong> (GVK md. 9) gelir vergisi mükellefiyeti doğmaz; defter tutulmaz, beyanname verilmez. <strong>Basit usulde</strong> (GVK md. 46–48) mükellefiyet vardır ama defter tutulmaz ve kazanç 2021\'den beri GVK mükerrer md. 20/A ile gelir vergisinden istisnadır. Bu ikisine girmeyenler <strong>gerçek usulde</strong> defter tutar, gelir, geçici vergi ve KDV beyannamesi verir.</p>

<h2>Esnaf muaflığı kimleri kapsar?</h2>
<ul>
<li><strong>Evde üretim (md. 9/6):</strong> Dışarıdan işçi almadan, ev tipi aletler dışında muharrik kuvvet kullanmadan evde üretilen örgü, dikiş, nakış, tarhana, mantı gibi ürünleri işyeri açmadan satanlar. İnternetten satışta yıllık satış tutarı o yılın brüt asgari ücretinin yıllık tutarını aşmamalıdır; 2026 için 33.030 × 12 = <strong>396.360 TL</strong>. Sınır aşılırsa muafiyet kaybedilir ve izleyen takvim yılı başından itibaren gelir vergisi mükellefiyeti tesis edilir; izleyen yılın Ocak ayı sonuna kadar md. 9/10 şartları sağlanırsa o yıl 9/10 kapsamında muaf kalınabilir. İki bentten aynı takvim yılında birlikte yararlanılamaz.</li>
<li><strong>Evde üretilen malların internetten satışı (md. 9/10):</strong> Satışların tamamının internet ve benzeri elektronik ortamlardan yapılması, sanayi tipi veya seri üretim yapabilen makine kullanılmaması, Esnaf Vergi Muafiyeti Belgesi alınması ve tüm hasılatın bankada açılan ticari hesaptan tahsil edilmesi şarttır. Banka aktarılan tutardan %4 (işçi çalıştırılıyorsa %2) gelir vergisi keser. 2026 hasılat sınırı <strong>1.900.000 TL</strong>\'dir; aşılırsa izleyen yıldan itibaren gerçek usul uygulanır ve muafiyete dönülemez.</li>
<li><strong>Gezici çalışanlar (md. 9/1–2):</strong> Motorlu taşıt kullanmadan gezici ya da işyeri açmadan perakende satış yapanlar ve ayakkabı tamircisi, bileyici gibi küçük sanat erbabı. Giyim, süs eşyası ve değerli ev eşyası satanlar ile pazar takibiyle gıda satanlar kapsam dışıdır.</li>
<li><strong>Diğerleri:</strong> Kapı kapı dolaşarak hurda toplayanlar (md. 9/7), md. 47 şartlarını taşıyan geleneksel el sanatı ustaları (md. 9/8) ve konut çatısında 50 kW\'a kadar tek tesisle ürettiği elektriğin fazlasını satanlar (md. 9/9).</li>
</ul>
<p>Başka bir faaliyeti nedeniyle gerçek usulde mükellef olanlar veya işi bir firmaya bağlı olarak yapanlar muaflıktan yararlanamaz. Muaf esnaftan mal veya hizmet alan işletmeler gider pusulası düzenler ve GVK md. 94/13 uyarınca kesinti yapar (ayrıntı için <a href="/araclar/gider-pusulasi-hesaplama">Gider Pusulası</a> aracı).</p>

<h2>Basit usul şartları ve 2026 hadleri</h2>
<table>
<thead><tr><th>Şart</th><th>2026 sınırı</th></tr></thead>
<tbody>
<tr><td>Yıllık kira bedeli (md. 47/2) — büyükşehir belediye sınırları içinde</td><td>99.000 TL</td></tr>
<tr><td>Yıllık kira bedeli — diğer yerler</td><td>60.000 TL</td></tr>
<tr><td>Satın aldığı malı satanlarda yıllık alım / yıllık satış (md. 48/1)</td><td>1.200.000 TL / 1.900.000 TL</td></tr>
<tr><td>Hizmet işlerinde yıllık gayrisafi iş hasılatı (md. 48/2)</td><td>600.000 TL</td></tr>
<tr><td>Satış ve hizmetin birlikte yapılması (md. 48/3)</td><td>1.200.000 TL</td></tr>
</tbody>
</table>
<p>Ayrıca kendi işinde bilfiil çalışmak ve başka bir faaliyetten gerçek usulde mükellef olmamak gerekir. Kuyumcular, sarraflar, ilan-reklam işi yapanlar, gayrimenkul alım-satımı yapanlar, komisyoncular ve şehirlerarası taşımacılar gibi md. 51\'de sayılanlar basit usulden yararlanamaz. Şartlardan biri yıl içinde kaybedilirse izleyen yıl başından itibaren gerçek usule geçilir. Milli piyango bileti, akaryakıt, şeker, çay, sigara ve alkollü içki gibi kâr haddi düşük mallarda md. 48/1 hadleri yerine Gelir Vergisi Genel Tebliği ile belirlenen özel ve daha yüksek alım-satım hadleri uygulanır; araç bu özel hadleri hesaba katmaz.</p>

<h2>2026\'da büyükşehirlerdeki değişiklik</h2>
<p>9 Eylül 2025 tarihli Resmî Gazete\'de yayımlanan <strong>10380 sayılı Cumhurbaşkanı Kararı</strong> ile 1 Ocak 2026\'dan itibaren büyükşehir belediyesi olan 30 ilde, nüfusu 30.000\'i aşan ilçelerde şu faaliyetler basit usulden çıkarıldı: emtia imalatı, emtia alım-satımı (işyeri açmadan gezici veya pazar takibiyle perakende satış hariç), inşaat işleri, motorlu taşıt bakım-onarımı, lokanta ve benzeri işletmeler, eğlence ve istirahat yerleri, şehir içi yolcu taşımacılığı. 10 Aralık 2025 tarihli ve 10679 sayılı Karar (RG 11.12.2025), mahalleye dönüşen ve nüfusu 2.000\'i geçmeyen eski köy ve beldeleri şehir içi yolcu taşımacılığı dışındaki faaliyetler için kapsam dışında bıraktı. Nüfus, önceki yılın son günü itibarıyla TÜİK\'in yayımladığı son veriye göre belirlenir. Berber, kuaför, terzi gibi listede olmayan hizmetler, diğer şartları sağlıyorsa basit usulde kalabilir.</p>

<h2>Örnekler</h2>
<ul>
<li>Evde ördüğü ürünleri internetten yılda 250.000 TL\'ye satan, işçi çalıştırmayan kişi 396.360 TL sınırının altında kaldığı için <strong>esnaf muaflığındadır</strong>; ürün aldığı işletme gider pusulası düzenleyip %2 kesinti yapar.</li>
<li>İstanbul\'da nüfusu 30.000\'i aşan bir ilçede bakkal işleten mükellef, kirası ve cirosu hadlerin altında olsa da 10380 sayılı Karar nedeniyle 2026\'dan itibaren <strong>gerçek usuldedir</strong>.</li>
<li>Büyükşehir olmayan bir ilde yıllık 48.000 TL kirayla berber dükkânı işleten ve 520.000 TL hasılat elde eden kişi <strong>basit usuldedir</strong>. Hasılat 640.000 TL\'ye çıkarsa 600.000 TL sınırı aşıldığından 2026 sonuna kadar basit usulde kalır, 2027\'den itibaren gerçek usule geçer.</li>
</ul>

<p>Basit usul ya da işletme defteri için muhasebe hizmetinin asgari ücretini <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a> aracında görebilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 9, mükerrer md. 20/A, md. 46, 47, 48, 51 ve 94/13; 332 Seri No.lu Gelir Vergisi Genel Tebliği (2026 hadleri, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">RG 31.12.2025, 33124 5. mükerrer</a>); 10380 sayılı Cumhurbaşkanı Kararı (RG 9.9.2025, 33012); 10679 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251211.htm">RG 11.12.2025, 33104</a>); GVK-100/2025-1 sayılı Gelir Vergisi Sirküleri; GİB Evlerde Üretilen Ürünlerin İnternet Üzerinden Satışında Esnaf Muaflığı Rehberi. Son kontrol: 01.12.2026.</p>',
    'kambiyo-vergisi-hesaplama' => '<h2>Kambiyo vergisi nedir?</h2>
<p>Halk arasında "kambiyo vergisi" denen kesinti, bankaların ve yetkili müesseselerin döviz satışı üzerinden aldığı banka ve sigorta muameleleri vergisidir (BSMV). 6802 sayılı Gider Vergileri Kanununun 33. maddesi kambiyo muamelelerinde oranı belirleme yetkisini Cumhurbaşkanına verir. 3031 sayılı Cumhurbaşkanı Kararı (RG 30.09.2020/31260) ile oran <strong>binde 2</strong> (%0,2) olarak belirlenmiştir ve Kasım 2026 sonu itibarıyla değişmemiştir.</p>
<p>Vergi, bankanın size döviz <strong>sattığı</strong> tutar üzerinden alınır. Döviz bozdurduğunuzda, yani bankaya döviz sattığınızda kambiyo vergisi yoktur. Vergiyi banka hesaplar, tahsil eder ve beyan eder.</p>

<h2>Nasıl hesaplanır?</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Döviz tutarı (TL)</td><td>döviz miktarı × bankanın satış kuru</td></tr>
<tr><td>Kambiyo vergisi</td><td>döviz tutarı × binde 2</td></tr>
<tr><td>Ödenecek toplam</td><td>döviz tutarı + kambiyo vergisi</td></tr>
<tr><td>Ters hesap: döviz tutarı</td><td>TL bütçe ÷ 1,002</td></tr>
<tr><td>Ters hesap: alınabilecek döviz</td><td>döviz tutarı ÷ kur (aşağı yuvarlanır)</td></tr>
</tbody>
</table>
<p>Her tutar kuruşa yuvarlanır. Ters hesapta yuvarlama nedeniyle toplam bütçeyi bir kuruş aşarsa fark döviz tutarından düşülür.</p>

<h2>Örnek hesaplama</h2>
<p><strong>1.000 USD alımı:</strong> Bankanın satış kuru 42,50 TL olsun (örnek kur). Döviz tutarı 1.000 × 42,50 = 42.500,00 TL. Kambiyo vergisi 42.500 × 0,002 = <strong>85,00 TL</strong>. Ödenecek toplam <strong>42.585,00 TL</strong>.</p>
<p><strong>5.000 EUR alımı:</strong> Örnek kur 49,80 TL. Döviz tutarı 249.000,00 TL, vergi <strong>498,00 TL</strong>, toplam 249.498,00 TL. Alıcı sanayi sicil belgeli bir işletmeyse oran sıfırdır; toplam 249.000,00 TL olur.</p>
<p><strong>Bütçeden hesap:</strong> 100.000 TL ile kuru 42,50 TL olan dolardan ne kadar alınır? Döviz tutarı 100.000 ÷ 1,002 = 99.800,40 TL, vergi 199,60 TL, toplam 100.000,00 TL. Alınabilecek döviz 99.800,40 ÷ 42,50 = 2.348,24 USD.</p>

<h2>Sıfır oranlı işlemler</h2>
<p>98/11591 sayılı Kararın eki 1/1-(e) maddesine göre bazı döviz satışlarında oran sıfırdır: bankalar ve yetkili müesseselerin kendi aralarındaki satışlar, Hazine ve Maliye Bakanlığına satışlar, döviz kredisinin ödenmesi için krediyi kullandıran bankanın borçluya satışı, sanayi sicil belgeli işletmelere ve ihracatçı birliklerine üye ihracatçılara satışlar, yurt dışında yerleşik finansal kuruluşlara satışlar ile kur korumalı mevduattan dönüşen hesapların vade sonu satışları. Belge şartını banka arar.</p>

<h2>Altın alımı</h2>
<p>9595 sayılı Cumhurbaşkanı Kararı (RG 15.03.2025) ile kıymetli maden depo hesaplarında fiziki teslimat olmadan yapılan alım satımlar da kambiyo işlemi sayılmıştır. Banka altın hesabına alım yapıyorsanız miktar alanına gramı, kur alanına bankanın gram satış fiyatını yazabilirsiniz. Kuyumcudan fiziki altın alımı bu aracın kapsamında değildir; kapsamı bankanızdan teyit edin.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Vergiyi TCMB kuru üzerinden hesaplamak: matrah bankanın size uyguladığı satış tutarıdır.</li>
<li>Döviz bozdururken de vergi kesileceğini düşünmek: bankaya döviz satışında kambiyo vergisi yoktur.</li>
<li>Oranı yüzde 1 sanmak: yüzde 1 oran yalnız 24.05.2020–29.09.2020 arasında uygulandı; bugün oran binde 2\'dir.</li>
<li>Bankanın kur makasını vergiyle karıştırmak: alış-satış kuru farkı vergi değil, bankanın gelirdir.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 28 ve 33</li>
<li>98/11591 sayılı Bakanlar Kurulu Kararı eki md. 1/1-(e)</li>
<li>3031 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2020/09/20200930.htm">RG 30.09.2020/31260</a>): oran binde 2</li>
<li>9595 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/03/20250315.htm">RG 15.03.2025/32842</a>): kıymetli maden depo hesapları</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Kesin tutar bankanın dekontundaki tutardır; kur makası ve masraflar hesaba katılmaz. Son kontrol: 02.12.2026.</p>

<h2>Döviz işlemlerinde diğer kalemler</h2>
<ul>
<li><a href="/araclar/kur-farki-hesaplama">Kur farkı hesaplama</a></li>
<li><a href="/araclar/doviz-degerleme-hesaplama">Döviz değerleme hesaplama</a></li>
<li><a href="/araclar/gumruk-vergisi-hesaplama">Gümrük vergisi hesaplama</a></li>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
<li><a href="/araclar/kdv2-sorumlu-sifatiyla-hesaplama">KDV-2 ve yurt dışı hizmet stopajı hesaplama</a> (döviz cinsinden hizmet ödemeleri)</li>
</ul>',
    'konaklama-vergisi-hesaplama' => '<h2>Konaklama vergisi nedir?</h2>
<p>Konaklama vergisi, 6802 sayılı Gider Vergileri Kanununun 34. maddesiyle getirilen ve otel, motel, tatil köyü, pansiyon, apart otel, misafirhane, kamping, dağ evi ve yayla evi gibi tesislerdeki <strong>geceleme hizmetinden</strong> alınan bir vergidir. Gecelemeyle birlikte satılıp tesiste sunulan yeme, içme, havuz, spor ve termal gibi hizmetler de vergiye dahildir. Mükellef hizmeti sunan işletmedir; vergi faturada ayrıca gösterilir.</p>

<h2>Nasıl hesaplanır?</h2>
<p>Matrah, KDV hariç olmak üzere alınan veya borçlanılan bedeldir. Konaklama vergisi <strong>KDV matrahına girmez</strong>: KDV ve konaklama vergisi aynı matrah üzerinden ayrı ayrı hesaplanır.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Konaklama vergisi</td><td>KDV hariç bedel × oran</td></tr>
<tr><td>KDV</td><td>KDV hariç bedel × KDV oranı (genellikle %10)</td></tr>
<tr><td>Fatura toplamı</td><td>bedel + KDV + konaklama vergisi</td></tr>
<tr><td>Dahil tutardan matrah</td><td>toplam ÷ (1 + KDV oranı + konaklama vergisi oranı)</td></tr>
</tbody>
</table>
<p>Faturada konaklama vergisi ayrı bir satırda gösterilir ve herhangi bir ad altında indirim yapılamaz. Acente ya da çevrim içi platform üzerinden yapılan satışta da matrah, müşteriden alınan bedelin tamamıdır; aracının komisyonu matrahı küçültmez.</p>
<p>Vergiyi doğuran olay hizmetin sunulmasıdır; oran geceleme tarihine göre belirlenir:</p>
<table>
<thead><tr><th>Dönem</th><th>Oran</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>01.01.2023 – 30.04.2026</td><td>%2</td><td>6802 md. 34 (kanuni oran)</td></tr>
<tr><td>01.05.2026 – 31.12.2027</td><td>%1</td><td>11263 s. CK (RG 01.05.2026), 12059 s. CK (RG 28.11.2026)</td></tr>
<tr><td>01.01.2028\'den itibaren</td><td>%2</td><td>Yeni karar çıkmazsa kanuni oran</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Aralık 2026, KDV hariç 5.000 TL:</strong> Konaklama vergisi 5.000 × %1 = <strong>50,00 TL</strong>, KDV 5.000 × %10 = 500,00 TL, fatura toplamı <strong>5.550,00 TL</strong>. Aynı konaklama Nisan 2026\'da olsaydı vergi %2 ile 100,00 TL, toplam 5.600,00 TL olurdu.</p>
<p><strong>Her şey dahil fiyattan:</strong> Müşteriye 11.100 TL fiyat söylendi, tarih 01.12.2026. Matrah 11.100 ÷ 1,11 = 10.000,00 TL; KDV 1.000,00 TL; konaklama vergisi 100,00 TL.</p>
<p><strong>Oran değişimine yayılan konaklama:</strong> 30.04.2026 girişli, 02.05.2026 çıkışlı, gecesi 3.000 TL iki gece. 30 Nisan gecesi %2 ile 60 TL, 1 Mayıs gecesi %1 ile 30 TL; konaklama vergisi 90,00 TL. Tek faturada gece bazlı ayrımın uygulaması Gelir İdaresince ayrıca açıklanmadığından araç bu kipi uyarıyla sunar.</p>

<h2>İstisnalar</h2>
<ul>
<li>Öğrenci yurtları, pansiyonları ve kamplarında öğrencilere verilen hizmetler.</li>
<li>Karşılıklılık şartıyla diplomatik temsilcilik, konsolosluk ve uluslararası kuruluşlar ile mensuplarına verilen hizmetler.</li>
</ul>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Konaklama vergisini KDV matrahına eklemek: KDV, vergi eklenmeden önceki bedel üzerinden hesaplanır.</li>
<li>Fatura tarihindeki oranı kullanmak: esas olan hizmetin sunulduğu tarihtir.</li>
<li>Konaklamadan ayrı satılan hizmetleri (yalnız restoran müşterisi gibi) vergiye dahil etmek.</li>
<li>Aracı platform komisyonunu matrahtan düşmek: matrah müşteriden alınan bedelin tamamıdır.</li>
<li>Vergiyi faturada ayrı göstermemek ya da "indirim" adı altında müşteriden almamak.</li>
</ul>

<h2>Beyan ve ödeme</h2>
<p>Konaklama vergisi aylık dönemler hâlinde beyan edilir; beyanname izleyen ayın 26. günü akşamına kadar verilir ve vergi aynı sürede ödenir. Turizm payı (7183 sayılı Kanun) ayrı bir yükümlülüktür ve bu aracın kapsamında değildir.</p>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 34 (7194 sayılı Kanunla eklendi)</li>
<li>11263 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260501.htm">RG 01.05.2026/33240</a>)</li>
<li>12059 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261128.htm">RG 28.11.2026/33444</a>)</li>
<li>Gelir Vergisi Kanunu Genel Tebliği Seri No: 330, örnek 3</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Kesin tutar faturadaki ve beyannamedeki tutardır. Son kontrol: 02.12.2026.</p>

<h2>Otel faturası ve seyahat giderleri</h2>
<ul>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
<li><a href="/araclar/pazaryeri-kar-hesaplama">Pazaryeri kâr hesaplama</a></li>
<li><a href="/araclar/harcirah-hesaplama">Harcırah hesaplama</a></li>
<li><a href="/araclar/kambiyo-vergisi-hesaplama">Kambiyo vergisi hesaplama</a></li>
</ul>',
    'e-tebligat-sure-hesaplama' => '<h2>e-Tebligat ne zaman tebliğ edilmiş sayılır?</h2>
<p>Vergi Usul Kanununun 107/A maddesine göre elektronik ortamda tebligat, muhataba <strong>iletildiği tarihi izleyen beşinci günün sonunda</strong> yapılmış sayılır. Madde 7587 sayılı Kanunun 9. maddesiyle değişti ve 01.07.2026\'dan itibaren "elektronik adrese ulaştığı" yerine "sistem ile muhatabına iletildiği" ifadesini kullanıyor; hesap kuralı aynı kaldı. Tebligatı beşinci günden önce açmanız tebliğ tarihini öne çekmez.</p>
<p>Örneğin 03.12.2026 Perşembe günü iletilen ihbarname 08.12.2026 Salı günü tebliğ edilmiş sayılır.</p>

<h2>Süreler nasıl hesaplanır?</h2>
<p>Gün olarak belirlenen sürelerde tebliğ günü sayılmaz; süre ertesi gün başlar ve son günün mesai saati bitiminde sona erer. Aradaki tatiller süreye dahildir. Son gün hafta sonuna ya da resmî tatile rastlarsa süre izleyen ilk iş gününün bitimine kadar uzar (VUK md. 18, İYUK md. 8).</p>
<table>
<thead><tr><th>Belge</th><th>Süre</th><th>Uzunluk</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Vergi / ceza ihbarnamesi</td><td>Vergi mahkemesinde dava</td><td>30 gün</td><td>İYUK md. 7</td></tr>
<tr><td>Vergi / ceza ihbarnamesi</td><td>Cezada indirim başvurusu</td><td>30 gün</td><td>VUK md. 376</td></tr>
<tr><td>Vergi / ceza ihbarnamesi</td><td>Tarhiyat sonrası uzlaşma başvurusu</td><td>30 gün</td><td>VUK ek md. 1, Uzlaşma Yönetmeliği md. 9</td></tr>
<tr><td>Ödeme emri</td><td>Dava (itiraz)</td><td>15 gün</td><td>6183 s. K. md. 58</td></tr>
<tr><td>Ödeme emri</td><td>Ödeme veya mal bildirimi</td><td>15 gün</td><td>6183 s. K. md. 55</td></tr>
<tr><td>Diğer idari işlem</td><td>İdare mahkemesinde dava</td><td>60 gün</td><td>İYUK md. 7</td></tr>
</tbody>
</table>

<h2>Mali tatil</h2>
<p>Her yıl 1–20 Temmuz arası mali tatildir (5604 sayılı Kanun md. 1). Araç mali tatili şu kurallarla uygular:</p>
<ul>
<li>Tebliğ mali tatil içindeyse süre tatilin son gününden itibaren işlemeye başlar (md. 1/5).</li>
<li>Vergiyle ilgili işlemlere karşı dava açma süresi mali tatil boyunca işlemez; tatil bitince kaldığı yerden devam eder (md. 1/3).</li>
<li>Uzlaşma ve cezada indirim başvurusunun son günü mali tatile rastlarsa süre tatilin bitiminden itibaren 7 gün uzar (md. 1/2-c).</li>
<li>Mali tatilin bitimini izleyen 5 gün içinde biten süreler 5. günün mesai bitiminde sona erer (md. 1/6).</li>
<li>ÖTV, BSMV, ÖİV, şans oyunları vergisi ile gümrük idareleri, il özel idareleri ve belediyelerin vergi, resim ve harçlarında mali tatil uygulanmaz (md. 1/7); bu durumda formdaki kutuyu işaretleyin.</li>
</ul>
<p>Haziranın son günü tatile rastlarsa mali tatil temmuzun ilk iş gününü izleyen gün başlar. 6183 sayılı Kanundaki ödeme emri sürelerine mali tatilin uygulanıp uygulanmayacağı tartışmalı olduğundan araç bu süreleri uzatmaz.</p>

<h2>Adli ara verme</h2>
<p>İdare ve vergi mahkemeleri her yıl 20 Temmuz – 31 Ağustos arasında çalışmaya ara verir (İYUK md. 61). İYUK\'taki dava açma süresinin son günü bu döneme rastlarsa süre, ara vermenin bittiği günü izleyen günden itibaren 7 gün uzar (İYUK md. 8/3); son gün böylece 7 Eylül olur, o gün tatilse izleyen iş günü. Bu uzama cezada indirim, uzlaşma ve 6183 sayılı Kanundaki süreler için uygulanmaz.</p>

<h2>Örnek hesaplama</h2>
<ul>
<li><strong>İhbarname, iletim 03.12.2026:</strong> tebliğ 08.12.2026; dava ve cezada indirim başvurusu için son gün <strong>07.01.2027 Perşembe</strong>.</li>
<li><strong>Ödeme emri, iletim 25.12.2026:</strong> tebliğ 30.12.2026; 15 günlük süre <strong>14.01.2027 Perşembe</strong> sona erer.</li>
<li><strong>İhbarname, iletim 11.04.2027:</strong> tebliğ 16.04.2027. Otuzuncu gün 16.05.2027 Pazar ve Kurban Bayramının ilk günü; bayram ve 19 Mayıs nedeniyle dava için son gün <strong>20.05.2027 Perşembe</strong>.</li>
<li><strong>İhbarname, iletim 02.07.2027:</strong> tebliğ 07.07.2027 mali tatil içinde olduğundan süreler 20.07.2027\'den itibaren işler. Cezada indirim ve uzlaşma başvurusu <strong>19.08.2027 Perşembe</strong> günü biter; dava süresinin son günü adli ara vermeye rastladığından dava için son gün <strong>07.09.2027 Salı</strong>.</li>
<li><strong>İhbarname, iletim 08.06.2026:</strong> tebliğ 13.06.2026. Cezada indirim ve uzlaşma başvurusunun otuzuncu günü (13.07.2026) mali tatile rastladığından süre <strong>27.07.2026 Pazartesi</strong> günü biter. Dava süresi mali tatilde işlemez: 02.08.2026\'ya uzar, bu da adli ara vermeye rastladığından son gün <strong>07.09.2026 Pazartesi</strong> olur.</li>
</ul>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Süreyi tebligatı açtığınız günden başlatmak: esas olan iletimi izleyen beşinci gündür.</li>
<li>Tebliğ gününü de süreye saymak: süre ertesi gün başlar.</li>
<li>Adli ara vermeyi uzlaşma ya da cezada indirim başvurusuna da uygulamak; bu başvurular adli ara vermeden değil mali tatilden yararlanır.</li>
<li>ÖTV, BSMV ya da belediye vergisi ihbarnamesinde mali tatil uzaması beklemek.</li>
<li>Arife gününü tam gün tatil saymak: araç arife ve 28 Ekim\'i iş günü kabul eder; bu günlerde süre mesai bitiminde sona erebilir.</li>
<li>Beşinci gün tatile denk geldiğinde tebliğ tarihini kendiliğinden ertelemek: kanun metni bu günü uzatmaz; tartışmalı durumda erken davranın.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 18, 107/A (7587 sayılı Kanunla değişik), 376 ve ek md. 1</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2577&amp;MevzuatTur=1&amp;MevzuatTertip=5">2577 sayılı İdari Yargılama Usulü Kanunu</a> md. 7, 8 ve 61</li>
<li>5604 sayılı Mali Tatil İhdas Edilmesi Hakkında Kanun md. 1 (<a href="https://www.resmigazete.gov.tr/eskiler/2007/03/20070328.htm">RG 28.03.2007/26476</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun</a> md. 55 ve 58</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun</a></li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Tebligattaki açıklama ve süreler esastır; hak kaybına uğramamak için süreyi son güne bırakmayın. Vergi dışı UETS ve UYAP tebligatları ayrı düzenlemelere tabidir. Son kontrol: 02.12.2026.</p>

<h2>Tebliğden sonra işleyen süre ve cezalar</h2>
<ul>
<li><a href="/araclar/is-gunu-hesaplama">İş günü hesaplama</a></li>
<li><a href="/araclar/gun-hesaplama">Tarih ve gün farkı hesaplama</a></li>
<li><a href="/araclar/vergi-cezasi-hesaplama">Vergi cezası hesaplama</a></li>
<li><a href="/araclar/gecikme-zammi-hesaplama">Gecikme zammı hesaplama</a></li>
<li><a href="/araclar/pismanlik-zammi-hesaplama">Pişmanlık zammı hesaplama</a></li>
</ul>',
    'sahis-limited-karsilastirma' => '<h2>Şahıs mı limited mi: vergi yükü nasıl karşılaştırılır?</h2>
<p>Şahıs işletmesinde ticari kazanç, sahibinin gelir vergisi beyannamesinde Gelir Vergisi Kanunu\'nun 103. maddesindeki artan oranlı tarifeyle (%15–%40) vergilendirilir. Limited şirkette ise kazanç önce %25 kurumlar vergisine tabidir; vergi sonrası kâr ortaklara dağıtıldığında şirket %15 kâr payı stopajı keser. Gerçek kişi ortak, aldığı kâr payının yarısını istisna olarak düşer (GVK md. 22/3); kalan tutar tarifenin ikinci dilim tutarını (2026\'da 400.000 TL) aşarsa beyan eder ve kesilen stopajın tamamını beyannamede hesaplanan vergiden mahsup eder.</p>
<p>Bu yüzden iki yapı arasında tek bir "geçiş eşiği" yoktur: sonuç kârın büyüklüğüne, ne kadarının dağıtıldığına ve ortak sayısına bağlıdır. Araç bu üç değişkeni girdi olarak alır. Bağ-Kur primi şahıs işletmesinin sahibi ve limited şirketin her ortağı için ödenir; vergi hesabını değiştirmez, ayrı satırda gösterilir.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Şahıs gelir vergisi</td><td>GVK 103 tarifesi (ücret dışı) × kâr</td></tr>
<tr><td>Kurumlar vergisi</td><td>kâr × %25</td></tr>
<tr><td>Dağıtılan kâr payı</td><td>(kâr − kurumlar vergisi) × dağıtım oranı</td></tr>
<tr><td>Kâr payı stopajı</td><td>dağıtılan × %15</td></tr>
<tr><td>Ortağın beyana konu tutarı</td><td>ortak başına kâr payı × %50</td></tr>
<tr><td>Ortağın nihai vergisi</td><td>beyan sınırı aşılırsa tarife vergisi (stopaj mahsup edilir), aşılmazsa stopaj</td></tr>
<tr><td>Limited toplam yük</td><td>kurumlar vergisi + ortakların nihai vergisi</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama (2026, tek ortak, kârın tamamı dağıtılır)</h2>
<table>
<thead><tr><th>Yıllık kâr</th><th>Şahıs vergisi</th><th>Limited toplam vergi</th></tr></thead>
<tbody>
<tr><td>1.000.000 TL</td><td>232.500,00 TL (%23,25)</td><td>362.500,00 TL (%36,25)</td></tr>
<tr><td>5.000.000 TL</td><td>1.632.500,00 TL (%32,65)</td><td>1.788.750,00 TL (%35,78)</td></tr>
<tr><td>10.000.000 TL</td><td>3.617.500,00 TL (%36,18)</td><td>3.695.000,00 TL (%36,95)</td></tr>
</tbody>
</table>
<p>1.000.000 TL kârda limited şirket 250.000 TL kurumlar vergisi öder, 750.000 TL kâr payından 112.500 TL stopaj keser. Ortağın beyana konu tutarı 375.000 TL, 400.000 TL sınırın altında kaldığı için stopaj nihai vergidir; toplam yük 362.500 TL olur. 5.000.000 TL kârda ortağın beyana konu tutarı 1.875.000 TL\'dir; beyannamede 538.750 TL vergi çıkar, 562.500 TL stopaj mahsup edilir ve 23.750 TL fazla stopaj iade ya da mahsup konusu olur.</p>
<p>Kâr dağıtılmazsa limited yapının yükü yalnız %25 kurumlar vergisidir (5.000.000 TL kârda 1.250.000 TL). Aynı kâr iki ortağa eşit dağıtılırsa her ortağın beyanı daha düşük dilimde kalır ve toplam yük 1.681.250 TL\'ye iner.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Yalnız %25 kurumlar vergisini şahıs tarifesiyle karşılaştırmak; dağıtılan kâr ayrıca stopaj ve beyanla vergilenir.</li>
<li>Kâr payının tamamını beyana eklemek; gerçek kişi ortak yarısını istisna olarak düşer (GVK 22/3).</li>
<li>Beyanda kesilen stopajı mahsup etmemek; stopajın tamamı beyannamedeki vergiden düşülür.</li>
<li>Limited şirkette Bağ-Kur\'un kalktığını düşünmek; şirketin her ortağı 4/b sigortalısıdır.</li>
<li>Kararı yalnız vergiye göre vermek; hukuki sorumluluk, muhasebe maliyetleri ve kâr payı ihtiyacı da belirleyicidir.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 103 (tarife; 2026 tutarları GVK Genel Tebliği Seri No: 332, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025</a>), md. 22/3, md. 86/1-c, md. 94/6-b-i</li>
<li>9286 sayılı Cumhurbaşkanı Kararı (kâr payı stopajı %15, 22.12.2024\'ten)</li>
<li>5520 sayılı KVK md. 32/1 (%25) ve md. 32/C (asgari kurumlar vergisi; bu sade modelde %25\'in altında kalmaz)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 4/1-b (şahıs işletmesi sahibi ve limited şirket ortaklarının sigortalılığı)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Model sadedir: genç girişimci istisnası, ihracat ve üretim indirimleri, Ar-Ge, geçmiş yıl zararları, ortağa ödenen ücret veya huzur hakkı, örtülü kazanç ve ortakların başka gelirleri hesaba katılmaz; TTK\'ya göre ayrılması gereken yedek akçeler düşülmeden dağıtım varsayılır. Şirketleşme kararı için bir uzmana danışın. Son kontrol: 02.12.2026.</p>

<h2>İlgili sayfalar</h2>
<ul>
<li><a href="/rehber/sahis-sirketi-nasil-kurulur">Şahıs şirketi nasıl kurulur?</a></li>
<li><a href="/rehber/limited-sirket-nasil-kurulur">Limited şirket nasıl kurulur?</a></li>
<li><a href="/araclar/gelir-vergisi-hesaplama">Gelir vergisi hesaplama</a></li>
<li><a href="/araclar/kurumlar-vergisi-hesaplama">Kurumlar vergisi hesaplama</a></li>
<li><a href="/araclar/kar-dagitimi-hesaplama">Kâr dağıtımı ve temettü stopajı hesaplama</a> (yedek akçe dahil)</li>
<li><a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a></li>
<li><a href="/araclar/sermaye-artirimi-hesaplama">Sermaye artırımı masrafı hesaplama</a></li>
</ul>',
    'kar-dagitimi-hesaplama' => '<h2>Kâr dağıtımı nasıl hesaplanır?</h2>
<p>Bir sermaye şirketinin ortaklarına kâr payı (temettü) dağıtabilmesi için önce dönem kârından vergiler ve kanuni yedek akçeler ayrılır. Araç bu sırayı izler ve iki bölümden oluşur: şirket tarafında dağıtılabilir kâr ile ortak başına stopaj, gerçek kişi ortak tarafında ise yıllık gelir vergisi beyanı.</p>
<ol>
<li><strong>Vergi sonrası kâr:</strong> Ticari bilanço kârından o yılın kurumlar vergisi düşülür. Vergiyi biliyorsanız tutarı girin; bilmiyorsanız araç ticari kâr üzerinden %25 genel oranla tahmini bir tutar kullanır. Kanunen kabul edilmeyen giderler, istisnalar ve mali zararlar matrahı değiştirdiği için kesin tutarı <a href="/araclar/kurumlar-vergisi-hesaplama">Kurumlar Vergisi Hesaplama</a> aracıyla bulabilirsiniz.</li>
<li><strong>Geçmiş yıl zararları:</strong> Bilançoda kapatılmamış zararlar varsa önce bunlar kârdan karşılanır; kalan tutar yedek akçe ve dağıtım için esas alınır.</li>
<li><strong>1. tertip yedek akçe:</strong> Esas kârın %5\'i, genel kanuni yedek akçe ödenmiş sermayenin %20\'sine ulaşıncaya kadar ayrılır (TTK md. 519/1). Mevcut yedek akçeyi girerseniz araç kalan sınırı dikkate alır.</li>
<li><strong>Kâr payı ve 2. tertip yedek akçe:</strong> Pay sahiplerine ödenmiş sermayenin %5\'i oranında kâr payı ödendikten sonra, kârdan pay alacak kişilere dağıtılacak tutarın %10\'u da genel kanuni yedek akçeye eklenir (TTK md. 519/2-c). "Tamamı" seçeneğinde araç brüt kâr payını, kâr payı ile 2. tertip yedek akçenin toplamı dağıtılabilir kâra eşit olacak şekilde bulur. Araç yaygın uygulamayı izler ve %10\'u sermayenin %5\'ini aşan kâr payı üzerinden hesaplar; öğretide azınlıkta kalan bir görüş ise %10\'un, birinci kâr payı dahil dağıtılacak toplam tutar üzerinden hesaplanması gerektiğini savunur. Başlıca amacı başka işletmelere katılmak olan holding şirketlerinde 2. tertip yedek akçe ayrılmaz (TTK md. 519/4); bu şirketlerde 2. tertip satırını dikkate almayın.</li>
<li><strong>Stopaj:</strong> Brüt kâr payı ortakların pay oranına göre bölünür; gerçek kişi ve dar mükellef ortaklarda dağıtım tarihindeki oranla stopaj hesaplanır, tam mükellef kurum ortakta stopaj yapılmaz.</li>
</ol>

<h2>Kâr payı stopaj oranları</h2>
<table>
<thead><tr><th>Ortak türü</th><th>22.12.2021 – 21.12.2024</th><th>22.12.2024 ve sonrası</th></tr></thead>
<tbody>
<tr><td>Tam mükellef gerçek kişi</td><td>%10</td><td>%15</td></tr>
<tr><td>Dar mükellef gerçek kişi veya kurum (Türkiye\'de iş yeri ya da daimi temsilcisi aracılığıyla elde etmeyen)</td><td>%10</td><td>%15</td></tr>
<tr><td>Tam mükellef kurum</td><td>Stopaj yok</td><td>Stopaj yok</td></tr>
</tbody>
</table>
<p>Oran, kârın elde edildiği yıla göre değil kâr payının nakden veya hesaben ödendiği (dağıtıldığı) tarihe göre belirlenir. %15 oranı 9286 sayılı Cumhurbaşkanı Kararı ile Resmî Gazete\'de yayımlandığı 22.12.2024 tarihinden itibaren dağıtılan kâr paylarına uygulanır; önceki %10 oranı 4936 sayılı Karar ile 22.12.2021\'den itibaren geçerliydi. Kârın sermayeye eklenmesi kâr dağıtımı sayılmaz ve stopaja tabi değildir. Dar mükelleflerde çifte vergilendirmeyi önleme anlaşmasında daha düşük bir oran varsa mukimlik belgesiyle anlaşma oranı uygulanır. Stopajsız dağıtım yalnız tam mükellef kurum ortaklar içindir: gelir ve kurumlar vergisinden muaf olanlara dağıtılan kâr payından da aynı oranda stopaj yapılır (GVK md. 94/6-b-i, KVK md. 15/2). Araçta böyle bir ortağı, aynı oranda stopaj hesaplandığı için "Gerçek kişi" türüyle girebilirsiniz.</p>

<h2>Gerçek kişi ortak kâr payını beyan eder mi?</h2>
<p>Tam mükellef kurumlardan elde edilen kâr paylarının yarısı gelir vergisinden istisnadır (GVK md. 22/3). Beyan sınırı (GVK md. 86/1-c) "vergiye tâbi gelir toplamına" uygulanır: kâr payının kalan yarısı, tevkif suretiyle vergilendirilmiş diğer menkul ve gayrimenkul sermaye iratları (ör. stopajı kesilmiş işyeri kirası, brüt tutarıyla) ve beyana tabi diğer gelirler (serbest meslek kazancı, ticari kazanç vb.) birlikte toplanır. Bu toplam ücret dışı gelirler tarifesinin ikinci dilim tutarını aşıyorsa kâr payı ve bu iratlar diğer gelirlerle birlikte yıllık beyannameyle beyan edilir; aşmıyorsa kâr payı beyana girmez ve kesilen stopaj nihai vergi olur. Gelir İdaresi Başkanlığının kira geliri ve menkul sermaye iradı rehberlerindeki örnekler de bu toplamı esas alır. Araç ücreti bu toplama katmaz; ücret ayrı tarifeye tabidir ve birden fazla işverenden alınan, beyanı gereken ücret varsa sonucu ayrıca değerlendirmek gerekir. Beyan edildiğinde stopajın yalnızca beyana giren yarıya isabet eden kısmı değil, brüt kâr payı üzerinden kesilen tamamı hesaplanan vergiden mahsup edilir.</p>
<table>
<thead><tr><th>Gelir yılı</th><th>Beyan sınırı (istisna sonrası kalan)</th><th>Bu sınıra karşılık gelen brüt kâr payı</th></tr></thead>
<tbody>
<tr><td>2025</td><td>330.000 TL</td><td>660.000 TL</td></tr>
<tr><td>2026</td><td>400.000 TL</td><td>800.000 TL</td></tr>
</tbody>
</table>
<p>Araç sınırı sabit yazmaz; seçilen yılın gelir vergisi tarifesinden okur. Stopajı kesilmiş diğer kira veya menkul sermaye iratlarınızı ayrı alana brüt tutarıyla yazın; sınır kontrolüne brüt tutar katılır. Beyana girdiğinde kira geliri gider düşüldükten sonra safi tutarıyla matraha eklenir: araç varsayılan olarak %15 götürü gideri uygular (brüt kiranın %85\'i matraha girer); gerçek gider yöntemini seçtiyseniz safi tutarı ayrı alana yazabilir, menkul sermaye iradı için "gider yok" seçeneğini kullanabilirsiniz. Mevduat faizi, repo ve yatırım fonu gelirleri gibi stopajla nihai olarak vergilendirilen ve beyan edilmeyen gelirler bu alana yazılmaz. Ücret dışındaki diğer gelirleri (serbest meslek, ticari kazanç vb.) "beyana tabi diğer gelirler" alanına safi tutarıyla yazın; bunlar sınır kontrolüne katılır, sınır aşılırsa matraha eklenir ve vergi toplam matrah üzerinden artan oranlı tarifeyle hesaplanır.</p>
<p>Örneğin 2026\'da 600.000 TL brüt kâr payı (istisna sonrası 300.000 TL, stopaj 90.000 TL) ve 200.000 TL serbest meslek kazancı (kesilen stopaj 20.000 TL) olan ortakta toplam 500.000 TL, 400.000 TL sınırını aştığı için kâr payı da beyan edilir. Matrah 500.000 TL, hesaplanan vergi 190.000 × %15 + 210.000 × %20 + 100.000 × %27 = 97.500 TL\'dir; 90.000 + 20.000 = 110.000 TL kesinti mahsup edilince 12.500 TL alacak doğar. Aynı ortağın kâr payı 200.000 TL, serbest meslek kazancı 100.000 TL olsaydı toplam 200.000 TL sınırın altında kalır ve kâr payı beyannameye eklenmezdi.</p>
<p>Stopajlı kira örneği (2026): 1.000.000 TL brüt kâr payı (stopaj 150.000 TL) ve 200.000 TL stopajlı işyeri kirası (stopaj 40.000 TL) olan ortakta sınır kontrolü 500.000 + 200.000 = 700.000 TL\'dir. Götürü giderle kira matraha 170.000 TL olarak girer; matrah 670.000 TL, hesaplanan vergi 28.500 + 42.000 + 270.000 × %27 = 143.400 TL\'dir. Kesilen 190.000 TL stopaj mahsup edilince 46.600 TL iade veya mahsup alacağı doğar.</p>

<h2>Formül</h2>
<ul>
<li>Net kâr = Ticari bilanço kârı − Kurumlar vergisi</li>
<li>1. tertip yedek akçe = (Net kâr − Geçmiş yıl zararı) × %5, en çok (Ödenmiş sermaye × %20 − Mevcut yedek akçe)</li>
<li>Dağıtılabilir kâr = Net kâr − Geçmiş yıl zararı − 1. tertip yedek akçe</li>
<li>2. tertip yedek akçe = (Brüt kâr payı − Ödenmiş sermaye × %5) × %10</li>
<li>Stopaj = Ortağın brüt kâr payı × Stopaj oranı; Net kâr payı = Brüt − Stopaj</li>
<li>Ortak tarafında: Sınır kontrolü = Brüt kâr payı × %50 + Stopajı kesilmiş diğer kira/menkul sermaye iratları (brüt) + Beyana tabi diğer gelirler (ücret hariç)</li>
<li>Sınır aşılırsa: Matrah = Brüt kâr payı × %50 + İratların safi tutarı (götürü giderde brüt × %85) + Diğer gelirler; Ödenecek = Tarifeye göre vergi − Kesilen stopajların ve kesintilerin tamamı</li>
</ul>

<h2>Örnek hesaplama</h2>
<p><strong>Şirket tarafı:</strong> Ticari bilanço kârı 1.000.000 TL, kurumlar vergisi 250.000 TL, geçmiş yıl zararı yok, ödenmiş sermaye 1.000.000 TL ve mevcut yedek akçe yok. Vergi sonrası kâr 750.000 TL\'dir.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Vergi sonrası net kâr</td><td>750.000,00 TL</td></tr>
<tr><td>1. tertip yedek akçe (750.000 × %5)</td><td>−37.500,00 TL</td></tr>
<tr><td>Dağıtılabilir kâr</td><td>712.500,00 TL</td></tr>
<tr><td>Brüt kâr payı (tamamı dağıtılırsa)</td><td>652.272,73 TL</td></tr>
<tr><td>2. tertip yedek akçe ((652.272,73 − 50.000) × %10)</td><td>60.227,27 TL</td></tr>
</tbody>
</table>
<p>Şirketin biri gerçek kişi, diğeri tam mükellef kurum olan %50\'şer paylı iki ortağı varsa her birine 326.136,36 TL brüt kâr payı düşer. Gerçek kişi ortaktan %15 oranında 48.920,45 TL stopaj kesilir ve ortağa 277.215,91 TL net ödenir; kurum ortağa stopajsız 326.136,36 TL ödenir. Bu gerçek kişi ortağın 2026 için istisna sonrası kalan tutarı 163.068,18 TL olup 400.000 TL\'yi aşmadığından kâr payını beyan etmesi gerekmez.</p>
<p><strong>Ortak tarafı (2026):</strong> Gerçek kişi ortak 1.000.000 TL brüt kâr payı almıştır. Kesilen stopaj 150.000 TL, eline geçen net tutar 850.000 TL\'dir. Yarısı istisna olduğundan beyana tabi kısım 500.000 TL\'dir; 400.000 TL\'yi aştığı için beyan edilir. Ücret dışı tarifeye göre vergi 190.000 × %15 + 210.000 × %20 + 100.000 × %27 = 97.500 TL\'dir. Kesilen 150.000 TL stopajın tamamı mahsup edildiğinde 52.500 TL iade veya mahsup alacağı doğar.</p>
<p>2025 gelirleri için 700.000 TL brüt kâr payında beyana tabi kısım 350.000 TL, 330.000 TL sınırını aşar; hesaplanan vergi 63.500 TL, kesilen 105.000 TL stopaj düşüldükten sonra alacak 41.500 TL olur.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kâr payı stopajı, dağıtımı yapan şirket tarafından ödeme ya da ortak cari hesabına kayıt ayını izleyen ayda muhtasar ve prim hizmet beyannamesiyle beyan edilir. Hesaben ödeme de stopajı doğurur.</li>
<li>Geçmiş yıl kârları sonradan dağıtılırsa oran dağıtım tarihine göre belirlenir; bu nedenle dağıtım tarihi alanını doldurun.</li>
<li>Limited şirketlerde yedek akçe kuralları TTK md. 610 atfıyla anonim şirketlerle aynıdır. Esas sözleşmede öngörülen ek yedek akçeler, yönetim kurulu üyelerine ve çalışanlara verilecek paylar ile kâr payı avansı araçta hesaba katılmaz.</li>
<li>Beyan sınırı aşıldığında hesaplanan vergiyi aşan stopaj iade veya mahsup yoluyla geri istenebilir; iade usulü ve istenen belgeler için başvurudan önce güncel Gelir İdaresi düzenlemesini kontrol edin.</li>
<li>Aynı yıl birden fazla şirketten kâr payı alan ortak, tüm tam mükellef kurum kâr paylarının toplamını tek tutar olarak girmelidir.</li>
<li>Sonuçlar bilgilendirme amaçlıdır; genel kurul kararından ve beyannameden önce mali müşavirinizle kontrol edin.</li>
</ul>

<p>Yönetim kurulu üyelerine ödenen huzur hakkının kesintileri için <a href="/araclar/huzur-hakki-hesaplama">huzur hakkı hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 519 (yedek akçeler), 523 (esas sözleşmedeki yedek akçeler), 610 (limited şirketlere uygulanması): <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.5.6102.pdf">mevzuat.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 22/3 (kâr payı istisnası), 86/1-c (beyan sınırı), 94/6-b-i (tevkifat), 103 (tarife): <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.4.193.pdf">mevzuat.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 5/1-a (iştirak kazancı istisnası), 15/2 ve 30/3 (kâr dağıtımında tevkifat), 32 (oran).</li>
<li>9286 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241222.htm">RG 22.12.2024, sayı 32760</a>): <a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241222-15.pdf">resmigazete.gov.tr</a>; GİB açıklayıcı notu: <a href="https://cdn.gib.gov.tr/api/gibportal-file/file/getFileResources?objectKey=arsiv%2Ffileadmin%2Fmevzuatek%2Fck9286not.pdf">gib.gov.tr</a>; 4936 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2021/12/20211222.htm">RG 22.12.2021</a>).</li>
<li>329 ve 332 Seri No.lu Gelir Vergisi Genel Tebliğleri (2025 ve 2026 tarifeleri).</li>
</ul>
<p>Son kontrol tarihi 23.11.2026.</p>',
    'binek-oto-gider-kisitlamasi-hesaplama' => '<h2>Binek otomobil gider kısıtlaması nedir?</h2>
<p>Ticari kazanç ve serbest meslek kazancı sahipleri ile kurumlar, işte kullandıkları binek otomobillerin giderlerini kazançlarından tamamen indiremez. Gelir Vergisi Kanunu\'nun 40. maddesinin birinci fıkrasının (1), (5) ve (7) numaralı bentleri ile 68. maddesinin birinci fıkrasının (4) ve (5) numaralı bentleri 1 Ocak 2020\'den itibaren dört ayrı sınır getirir: kiralanan araçta aylık kira sınırı, satın almada ödenen ÖTV ve KDV için gider yazma sınırı, amortismana esas tutar sınırı ve cari giderlerde %70 kuralı. Kurumlar vergisi mükellefleri de aynı hükümlere tabidir.</p>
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
<p>Tutarlar TL\'dir; her yıl yeniden değerleme oranında artırılarak Gelir Vergisi Genel Tebliğiyle ilan edilir (2020: 310, 2021: 313, 2022: 317, 2023: 323, 2024: 324, 2025: 329, 2026: 332 Seri No.lu tebliğler; 2020 kira sınırı doğrudan Kanun metnindeki 5.500 TL\'dir). Kira sınırında kiranın ait olduğu yılın tutarı, ÖTV-KDV ve amortisman sınırında ise aracın <strong>edinildiği yılın</strong> tutarı uygulanır. 2025\'te alınan bir aracın amortismanı sonraki yıllarda da 2025 sınırıyla hesaplanır; bu yüzden araçta hesap dönemi, faydalı ömrün sonuna kadar sonraki yıllar için de seçilebilir. Sınırı henüz ilan edilmemiş bir yılda yalnız amortisman ve cari giderler hesaplanır.</p>

<h2>Kiralama gideri</h2>
<p>Gider yazılabilir kira = en fazla aylık sınır × ay sayısı. Sınırı aşan kira kanunen kabul edilmeyen gider (KKEG) olur; aşan kısma ait KDV hesaplanan KDV\'den indirilemez ve o da KKEG\'e eklenir. %70 kuralı kira bedeline uygulanmaz.</p>
<p><strong>Örnek (GİB rehberi, Örnek 1):</strong> Temmuz 2025\'te aylık KDV hariç 42.000 TL\'ye kiralanan araç için gider yazılabilir kira 37.000 TL, indirilebilir KDV 7.400 TL\'dir (37.000 × %20). Aşan 5.000 TL\'nin 1.000 TL\'lik KDV\'si indirilemez; KKEG 5.000 + 1.000 = <strong>6.000 TL</strong> olur.</p>
<p><strong>2026 örneği:</strong> Aylık 55.000 TL\'ye 12 ay kiralanan araçta gider yazılabilir kira 46.000 × 12 = 552.000 TL, sınırı aşan kira 108.000 TL, indirilemeyen KDV 21.600 TL ve KKEG 129.600 TL\'dir.</p>
<p><strong>Günlük kiralama:</strong> Sınır, aylık tutarın kiralamanın yapıldığı ayın gün sayısına bölünmesiyle bulunur. Nisan 2025\'te günlüğü 10.000 TL\'den 20 gün kiralanan araçta günlük sınır 37.000 ÷ 30 = 1.233,33 TL, gider yazılabilir tutar 24.666,66 TL, KKEG 175.333,34 TL\'dir (rehber Örnek 5). Araç bu tutarı kuruşa aşağı yuvarlar.</p>
<p>Banka ve sigorta şirketi gibi KDV\'yi indiremeyen işletmelerde sınır KDV dahil bedele uygulanır: KDV dahil aylık 60.000 TL kiranın 37.000 TL\'si gider, 23.000 TL\'si KKEG\'dir (Örnek 2). Bunun için "KDV\'yi indiremiyorum" seçeneğini işaretleyin.</p>

<h2>ÖTV ve KDV</h2>
<p>Binek otomobil alımında ödenen KDV indirilemez (KDV Kanunu md. 30/b). Mükellef ÖTV ve KDV\'yi araç maliyetine ekleyebilir ya da gider yazabilir. Gider yazarsa edinim yılı sınırına kadar olan kısım gider, aşan kısım KKEG\'dir. Örnek 7\'de 1.000.000 TL\'lik araç için 800.000 TL ÖTV ve 360.000 TL KDV ödenmiş, toplam 1.160.000 TL\'nin 990.000 TL\'si gider, 170.000 TL\'si KKEG olmuştur.</p>

<h2>Amortisman</h2>
<p>Binek otomobilin faydalı ömrü 5 yıldır (normal oran %20). Gider yazılabilir amortisman, sınır tutar üzerinden ayrılan amortismandır; %70 kuralı amortismana uygulanmaz. Ayrılan amortisman ile gider yazılabilir amortisman arasındaki fark KKEG\'dir. Binek otomobillerde ilk yıl kıst amortisman zorunludur (VUK md. 320): edinim ayı dahil kalan ay kadar amortisman ayrılır, ilk yıl ayrılamayan kısım faydalı ömrün son yılında gider yazılır.</p>
<p><strong>Örnek (rehber Örnek 9):</strong> 14.06.2025\'te vergiler dahil 2.600.000 TL\'ye alınan, ÖTV ve KDV\'si maliyete eklenen araçta sınır 2.100.000 TL\'dir.</p>
<table>
<thead><tr><th>Yıl</th><th>Ayrılan amortisman</th><th>Gider yazılabilir</th><th>KKEG</th></tr></thead>
<tbody>
<tr><td>2025 (7 ay)</td><td>303.333,33</td><td>245.000,00</td><td>58.333,33</td></tr>
<tr><td>2026–2028 (her yıl)</td><td>520.000,00</td><td>420.000,00</td><td>100.000,00</td></tr>
<tr><td>2029</td><td>736.666,67</td><td>595.000,00</td><td>141.666,67</td></tr>
</tbody>
</table>
<p>2029\'daki 595.000 TL, o yılın 420.000 TL\'si ile ilk yıl ayrılamayan 175.000 TL\'nin toplamıdır.</p>
<p><strong>2026 örneği:</strong> Mart 2026\'da ÖTV ve KDV hariç 1.800.000 TL\'ye alınan, vergileri gider yazılan araçta amortisman sınırı 1.380.000 TL\'dir. 10 aylık ilk yıl amortismanı 300.000 TL, bunun 230.000 TL\'si gider, 70.000 TL\'si KKEG\'dir.</p>

<h2>Cari giderler</h2>
<p>Yakıt, bakım-onarım, sigorta ve kasko, otopark, köprü ve otoyol geçişleri ve gider yazılan kredi faizi gibi giderlerin en fazla %70\'i indirilebilir; %30\'u KKEG\'dir. Motorlu taşıtlar vergisi binek otomobillerde hiç gider yazılamaz (197 sayılı Kanun md. 14). Rehberin Örnek 8\'inde iki aracın 716.000 TL\'lik giderinden 30.000 TL MTV tamamen, kalan 686.000 TL\'nin %30\'u olan 205.800 TL KKEG\'e alınmış; 480.200 TL gider, 235.800 TL KKEG bulunmuştur.</p>
<p><strong>KDV:</strong> Gelir ve kurumlar vergisi matrahının tespitinde indirimi kabul edilmeyen giderlere ait KDV indirilemez (KDV Kanunu md. 30/d). Cari giderlerin KKEG olan %30\'una isabet eden KDV de bu nedenle indirim konusu yapılamaz ve gider olarak da yazılamaz. Örneğin KDV hariç 10.000 TL\'lik yakıtın 3.000 TL\'si KKEG ise, 600 TL\'lik KDV\'si (%20) indirilemez. Araç cari giderleri KDV hariç tutarlarla hesaplar.</p>

<h2>Kısıtlama uygulanmayanlar</h2>
<p>Faaliyeti kısmen veya tamamen binek otomobil kiralamak ya da çeşitli şekillerde işletmek olanların bu amaçla kullandıkları araçlarda (rent a car, taksi, sürücü kursu gibi) Gelir Vergisi Kanunu\'ndaki kira, ÖTV-KDV, amortisman ve %70 kısıtlamaları uygulanmaz; kıst amortisman da yoktur. Bu durumda araçtaki ilgili seçeneği işaretleyin. Bu araçlarda alışta ödenen KDV indirilebileceği için KDV alanını boş bırakın.</p>
<p>Motorlu taşıtlar vergisi bu istisnanın dışındadır. 197 sayılı Kanun\'un 14. maddesine göre MTV gider yazılamaz; tek istisna, taşıt kiralama işiyle uğraşan işletmelerin kiraya verdikleri araçlardır. Taksi, sürücü kursu gibi kısıtlama dışı faaliyetlerde MTV yine KKEG\'dir. Kiraya verilen araç için "Araç kiralama işinde kiraya veriliyor (rent a car)" seçeneğini işaretleyin; araç yalnız bu durumda MTV\'yi gider yazar.</p>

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
<p>Son kontrol: 23.11.2026. Sınırlar Site Ayarları\'ndaki yıllık tablodan okunur; yeni yıl tutarı ilan edildiğinde tabloya eklenir.</p>',
    'engellilik-indirimi-hesaplama' => '<h2>Engellilik indirimi nedir?</h2>
<p>Gelir Vergisi Kanunu\'nun 31. maddesine göre çalışma gücünün en az %40\'ını kaybetmiş ücretliler, engellilik derecelerine göre belirlenen aylık bir tutarı gelir vergisi matrahından indirir. İndirim vergiden değil <strong>matrahtan</strong> düşülür; bu yüzden sağladığı vergi avantajı, ücretin bulunduğu vergi dilimine göre değişir. Tutarlar her yıl yeniden değerleme oranında güncellenir; 2026 tutarları 332 Seri No.lu Gelir Vergisi Genel Tebliği ile ilan edilmiştir.</p>
<table>
<thead><tr><th>Derece</th><th>Çalışma gücü kaybı</th><th>2026 aylık indirim</th></tr></thead>
<tbody>
<tr><td>1. derece</td><td>%80 ve üzeri</td><td>12.000 TL</td></tr>
<tr><td>2. derece</td><td>%60–%79</td><td>7.000 TL</td></tr>
<tr><td>3. derece</td><td>%40–%59</td><td>3.000 TL</td></tr>
</tbody>
</table>

<h2>Hesaplama nasıl yapılır?</h2>
<ol>
<li>Her ay brüt ücretten SGK işçi payı (%14) ve işsizlik sigortası işçi payı (%1) düşülerek gelir vergisi matrahı bulunur. SGK kesintisi tavan ücret üzerinden sınırlanır.</li>
<li>İndirimin başladığı aydan itibaren matrahtan derece tutarı düşülür. Matrah indirim tutarından küçükse indirim matrah kadar uygulanır; matrah sıfırın altına inmez ve kullanılamayan kısım sonraki aya devretmez.</li>
<li>İndirimsiz ve indirimli matrah için yıl başından itibaren iki ayrı kümülatif tutulur; her ayın vergisi ücret tarifesine göre <code>tarife(önceki kümülatif + bu ay) − tarife(önceki kümülatif)</code> olarak bulunur.</li>
<li>Her iki senaryoda da asgari ücret gelir vergisi istisnası (GVK md. 23/18) hesaplanan vergiden düşülür; istisna o ayın vergisini aşamaz.</li>
<li>İki senaryonun ödenecek vergileri arasındaki fark, engellilik indiriminin o aydaki vergi avantajıdır.</li>
</ol>
<p><code>Avantaj = GV(matrah) − GV(matrah − indirim)</code>. Matrah %15 dilimindeyken aylık avantaj indirim tutarının %15\'idir: 1. derecede 12.000 × %15 = 1.800 TL, 2. derecede 1.050 TL, 3. derecede 450 TL. Kümülatif matrah üst dilimlere geçtikçe avantaj da artar.</p>

<h2>Örnek hesaplama</h2>
<p>Ocak–Aralık boyunca aylık 50.000 TL brüt ücret alan, 1. derece engelli bir çalışan için (2026 parametreleri): SGK işçi payı 7.000 TL, işsizlik payı 500 TL, aylık GV matrahı 42.500 TL\'dir. İndirimden sonra matrah 30.500 TL\'ye iner.</p>
<table>
<thead><tr><th>Ay</th><th>GV (indirimsiz)</th><th>GV (indirimli)</th><th>Avantaj</th></tr></thead>
<tbody>
<tr><td>Ocak</td><td>2.163,67 TL</td><td>363,67 TL</td><td>1.800,00 TL</td></tr>
<tr><td>Mayıs</td><td>3.288,67 TL</td><td>363,67 TL</td><td>2.925,00 TL</td></tr>
<tr><td>Haziran</td><td>4.288,67 TL</td><td>363,67 TL</td><td>3.925,00 TL</td></tr>
<tr><td>Aralık</td><td>5.859,90 TL</td><td>484,90 TL</td><td>5.375,00 TL</td></tr>
<tr><td>Yıl toplamı</td><td>42.318,77 TL</td><td>5.818,77 TL</td><td>36.500,00 TL</td></tr>
</tbody>
</table>
<p>Ocak–Nisan döneminde iki senaryo da %15 dilimindedir ve fark her ay 1.800 TL\'dir. İndirimsiz matrah Mayıs\'ta 190.000 TL\'yi aşıp %20 dilimine girer; indirimli matrah ise bu sınırı ancak Temmuz\'da aşar. Yıllık toplam matrah indirimsiz 510.000 TL, indirimli 366.000 TL\'dir; yıllık vergi avantajı 36.500 TL, aylık ortalaması 3.041,67 TL olur.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li><strong>Asgari ücret istisnası:</strong> Ücreti asgari ücrete yakın olanlarda hesaplanan verginin tamamı istisnayla zaten sıfırlanabilir. Bu durumda engellilik indirimi ek bir avantaj sağlamaz. Örneğin aylık 33.030 TL brüt asgari ücret alan çalışanın vergisi indirim olmadan da sıfırdır.</li>
<li><strong>Başlangıç ayı:</strong> İndirim, engellilik derecesinin belgelendiği ve işverene bildirildiği aydan itibaren uygulanır. Önceki aylar iki senaryoda da aynı kalır, ancak kümülatif matraha dahildir. Aylık ortalama avantaj, indirimin fiilen uygulandığı (indirim tutarı sıfırdan büyük olan) aylara bölünerek bulunur; başlangıçtan önceki aylar ile ücret ödenmeyen (0 yazılan) aylar ortalamaya katılmaz. Yıl içinde değişen ücretler için "12 ay ayrı" seçeneğini kullanın; çalışılmayan aylara 0 yazın.</li>
<li><strong>Belge:</strong> Ücretliler, engellilik derecesini gösteren sağlık kurulu raporuyla vergi dairesine başvurur; vergi dairesinin verdiği yazı işverene teslim edilir ve indirim bordroda uygulanır.</li>
<li><strong>Engelli yakına bakanlar:</strong> Bakmakla yükümlü olduğu engelli kişi bulunan ücretliler de bu indirimden yararlanabilir. Kendisi de engelli olan bir çalışan, kendi indirimi ile bakmakla yükümlü olduğu kişinin indirimini birlikte uygulayabilir.</li>
<li><strong>Serbest meslek erbabı:</strong> Serbest meslek kazancı elde eden engelliler indirimi bordroda değil, yıllık gelir vergisi beyannamesinde uygular. Bu durumda indirilecek tutar aylık tutarın 12 katıdır (2026 için 1. derecede 144.000 TL). Bu araç ücretliler için aylık bordro hesabı yapar; beyannamede indirim, beyan edilen kazanç üzerinden tek seferde düşülür.</li>
<li>Damga vergisi ve SGK primleri engellilik indiriminden etkilenmez. Net ücretteki artış, yalnızca gelir vergisindeki azalış kadardır.</li>
<li>Ücretin tamamını görmek için <a href="/araclar/maas-hesaplama">maaş hesaplama</a>, dilim geçişlerini incelemek için <a href="/araclar/gelir-vergisi-dilimleri">gelir vergisi dilimleri</a> araçlarını kullanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 31 (engellilik indirimi), md. 23/18 (asgari ücret istisnası), md. 103 (tarife); 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>, sayı 33124; 2026 tutarları). Son kontrol tarihi: 01.12.2026.</p>',
    'ucret-geliri-beyan-kontrolu' => '<h2>Ücret geliri ne zaman beyan edilir?</h2>
<p>Ücretler kural olarak işveren tarafından her ay kesinti (tevkifat) yoluyla vergilendirilir ve ücretli ayrıca beyanname vermez. 193 sayılı Gelir Vergisi Kanunu\'nun (GVK) 86. maddesinin birinci fıkrasının (b) bendi bu kuralın sınırlarını çizer. Tamamı kesinti yoluyla vergilendirilmiş ücretlerde yıllık beyanname şu durumlarda gerekir:</p>
<ul>
<li><strong>Tek işveren:</strong> yıllık ücret, GVK 103. maddedeki tarifenin dördüncü gelir dilimindeki tutarı (2026 için 5.300.000 TL) aşarsa.</li>
<li><strong>Birden fazla işveren:</strong> birinci işveren dışındaki işverenlerden alınan ücretlerin toplamı tarifenin ikinci gelir dilimindeki tutarı (2026 için 400.000 TL) aşarsa.</li>
<li><strong>Birden fazla işveren, toplam sınır:</strong> birinci işveren dahil tüm ücretlerin toplamı dördüncü gelir dilimindeki tutarı (2026 için 5.300.000 TL) aşarsa.</li>
</ul>
<p>Sınırlardan biri aşıldığında ücretin yalnız aşan kısmı değil, birinci işverenden alınan dahil <strong>tamamı</strong> beyan edilir. Hangi işverenin "birinci" sayılacağını ücretli serbestçe seçer. Diğerlerinin toplamını en düşük tutan seçim, en yüksek ücretin alındığı işverenin birinci kabul edilmesidir; araç varsayılan olarak bunu yapar.</p>

<h2>Sınırla hangi tutar karşılaştırılır?</h2>
<p>Karşılaştırma brüt ücretle değil, <strong>vergi matrahıyla</strong> yapılır. Gelir İdaresi Başkanlığının ücret gelirleri rehberine göre brüt ücretten GVK 63. maddedeki indirimler (SGK primi %14 ve işsizlik sigortası primi %1 işçi payı, şahıs sigorta primleri, sendika aidatı vb.) ve varsa engellilik indirimi düşülür; kalan tutar sınırla karşılaştırılır. Bordrodaki "gelir vergisi matrahı" satırının yıllık toplamı bu tutardır. Araçta sınırlar sitedeki yürürlükteki ücret tarifesinden okunur; tarife güncellendiğinde sınırlar da kendiliğinden güncellenir.</p>

<h2>Beyannamede vergi nasıl hesaplanır?</h2>
<ol>
<li>Tüm işverenlerden alınan yıllık matrahlar toplanır.</li>
<li>Toplam matraha ücret gelirleri tarifesi (GVK md. 103) uygulanır.</li>
<li>Yıl içinde her işverenin bordroda hesapladığı gelir vergisi bu tutardan mahsup edilir. 319 Seri No.lu Gelir Vergisi Genel Tebliği (md. 9/1) ve GİB rehberine göre asgari ücret istisnası beyannamede ayrıca uygulanmaz; bu nedenle mahsup edilecek tutar istisna <strong>öncesi</strong> hesaplanan vergidir.</li>
<li>Sonuç pozitifse ödenecek, negatifse iade edilecek vergidir.</li>
</ol>
<p>Fark genellikle ödenecek vergi çıkar: her işveren kendi ödediği ücrete tarifeyi en alt dilimden başlatarak uygular, oysa beyannamede tüm ücretler tek matrahta toplanır ve üst dilimlere girer.</p>

<h2>Örnek hesaplama (2026)</h2>
<p>Bir ücretli 2026 yılında üç işverenden ücret almış olsun. Her işveren vergiyi kendi bordrosunda sıfırdan başlayan kümülatif matrahla hesaplamıştır.</p>
<table>
<thead><tr><th>İşveren</th><th>Yıllık GV matrahı</th><th>Hesaplanan GV (istisna öncesi)</th></tr></thead>
<tbody>
<tr><td>A (birinci, en yüksek)</td><td>900.000 TL</td><td>205.500 TL</td></tr>
<tr><td>B</td><td>250.000 TL</td><td>40.500 TL</td></tr>
<tr><td>C</td><td>160.000 TL</td><td>24.000 TL</td></tr>
<tr><td><strong>Toplam</strong></td><td><strong>1.310.000 TL</strong></td><td><strong>270.000 TL</strong></td></tr>
</tbody>
</table>
<ul>
<li>Birinci dışındaki toplam: 250.000 + 160.000 = <strong>410.000 TL</strong>; 400.000 TL sınırını aştığı için beyan gerekir.</li>
<li>Toplam matrah üzerinden vergi: 190.000 × %15 = 28.500; 210.000 × %20 = 42.000; (1.310.000 − 400.000) × %27 = 245.700; toplam <strong>316.200 TL</strong>.</li>
<li>Mahsup: 270.000 TL. Tahmini ödenecek gelir vergisi: 316.200 − 270.000 = <strong>46.200 TL</strong>.</li>
</ul>
<p>C işvereninden alınan matrah 150.000 TL olsaydı birinci dışındaki toplam tam 400.000 TL olur, sınır aşılmamış sayılır ve beyan gerekmezdi; kesilen vergiler nihai vergi olarak kalırdı.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Beyanname, ücretin elde edildiği yılı izleyen yılın mart ayında Hazır Beyan Sistemi üzerinden verilir (2026 gelirleri için 1–31 Mart 2027). Ödeme mart ve temmuz aylarında iki eşit taksitle yapılabilir.</li>
<li>Beyannamede eğitim ve sağlık harcamaları, bağışlar, şahıs sigorta primleri gibi indirimler matrahı azaltabilir; araç bunları dikkate almaz. Beyanname ayrıca maktu damga vergisine tabidir.</li>
<li>Kesintiye tabi tutulmamış ücretler (ör. yabancı ülkedeki işverenden doğrudan alınan ücret), sporcu ücretleri ve kamuda nakil gibi tek işveren sayılan durumlar ayrı kurallara tabidir. Kamu idareleri arasında nakil veya aynı yıl içinde birden çok kamu kurumundan ücret alınması tek işveren sayılabilir.</li>
<li>Ücret dışında beyana tabi başka geliriniz varsa (serbest meslek, kira vb.) ücretin beyana dahil edilip edilmeyeceği yine bu sınırlara göre ayrıca değerlendirilir; tarife hesabı da değişir.</li>
<li>Sonuç tahminidir. Bordro ve muhtasar kayıtlarınızla, beyan öncesinde mali müşavirinizle kontrol edin.</li>
</ul>

<p>Matrahın hangi gelir vergisi dilimine düştüğünü <a href="/araclar/gelir-vergisi-dilimleri">vergi dilimi hesaplama</a> aracında görebilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 86/1-b (beyan sınırları), md. 103 (tarife), md. 63 (ücretin safi tutarı), md. 23/18 (asgari ücret istisnası).</li>
<li>Gelir Vergisi Genel Tebliği (Seri No: 319), md. 9/1 (<a href="https://www.resmigazete.gov.tr/eskiler/2022/01/20220127.htm">Resmî Gazete 27.01.2022, sayı 31732</a>): beyan gerektiğinde asgari ücret istisnası yıllık beyannamede uygulanmaz, yıl içinde istisna öncesi hesaplanan vergiler mahsup edilir.</li>
<li>Gelir İdaresi Başkanlığı, Ücret Geliri Elde Edenler İçin Vergi Rehberi (Şubat 2026, yayın no 586), bölüm 4.2.2 "Ücretin Yıllık Beyanname ile Beyan Edilmesi" ve 4.3.4 "Yıllık Beyanname Verilmesi Halinde İstisna Uygulaması".</li>
</ul>
<p>Son kontrol tarihi 01.12.2026.</p>',
];
