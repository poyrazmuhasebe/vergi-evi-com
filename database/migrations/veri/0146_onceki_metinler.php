<?php
declare(strict_types=1);

// Migration 0146 öncesi varsayılan metinler (dondurulmuş): sadeleştirmenin sayı, bağlantı, formül ve SSS kaybetmediğini test denetler
// (dev/tests/_sayfa_fotograflari_donem_fatura_harc_dogrulama.php); 0146 özetleri bu metinlerin sha256 değeridir. Elle değiştirilmez.
return [
    'dava-harci-hesaplama' => '<h2>Dava harcı nasıl hesaplanır?</h2>
<p>Hukuk davalarında harç tek seferde ödenmez. Dava açılırken <strong>başvurma harcı</strong> ve <strong>peşin karar ve ilam harcı</strong> yatırılır, avukatla açılan davada vekâletname suret harcı eklenir. Bunlara ek olarak Hukuk Muhakemeleri Kanunu\'nun 120. maddesine göre <strong>gider avansı</strong> istenir. Dava değeri sonradan artırılırsa ıslah (tamamlama) harcı, karar verildiğinde ise karar ve ilam harcının kalan kısmı ödenir.</p>
<ol>
<li><strong>Nispi harç:</strong> dava değeri × binde 68,31. Bu tutar 732,00 TL\'den az olamaz.</li>
<li><strong>Peşin harç:</strong> nispi harcın dörtte biri. Ölüm ve cismani zarar nedeniyle açılan tazminat davalarında yirmide biridir (Harçlar Kanunu md. 28/a).</li>
<li><strong>Başvurma harcı:</strong> mahkemeye göre maktu tutardır.</li>
<li><strong>Gider avansı:</strong> 5 × taraf sayısı × tebligat ücreti + 530 TL (HMK Gider Avansı Tarifesi md. 4).</li>
<li><strong>Karar harcı:</strong> hükmedilen tutar üzerinden nispi harç hesaplanır, ödenen peşin harç düşülür ve kalan bakiye bulunur.</li>
</ol>

<h2>Formüller</h2>
<table>
<thead><tr><th>Kalem</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Peşin harç</td><td>dava değeri × 68,31 / 1000 / 4 (ölüm ve cismani zararda / 20)</td></tr>
<tr><td>Islah harcı</td><td>(yeni değer − eski değer) × 68,31 / 1000 / 4</td></tr>
<tr><td>Karar harcı (kabul)</td><td>kabul edilen tutar × 68,31 / 1000, en az 732,00 TL</td></tr>
<tr><td>Karar harcı (ret, değeri belli olmayan dava)</td><td>maktu 732,00 TL</td></tr>
<tr><td>Feragat, kabul, sulh</td><td>nispi harcın ilk celsede 1/3\'ü, sonraki celselerde 2/3\'ü</td></tr>
<tr><td>Bakiye</td><td>karar harcı − ödenen peşin ve ıslah harçları (eksi çıkarsa iade)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Açılış:</strong> 100.000 TL\'lik alacak davası, asliye hukuk mahkemesi, iki taraf, avukatlı, tebligat ücreti 265 TL.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Başvurma harcı</td><td>Asliye mahkemesi</td><td>732,00 TL</td></tr>
<tr><td>Peşin harç</td><td>100.000 × 0,06831 = 6.831,00; / 4</td><td>1.707,75 TL</td></tr>
<tr><td>Vekâletname suret harcı</td><td>1 vekâletname</td><td>104,00 TL</td></tr>
<tr><td>Gider avansı</td><td>5 × 2 × 265 + 530</td><td>3.180,00 TL</td></tr>
<tr><td>Baro vekâlet pulu</td><td>1 vekâletname (harç değil)</td><td>164,00 TL</td></tr>
<tr><td><strong>Toplam</strong></td><td></td><td><strong>5.887,75 TL</strong></td></tr>
</tbody>
</table>
<p><strong>Karar:</strong> dava tamamen kabul edilirse karar harcı 6.831,00 TL olur. Peşin ödenen 1.707,75 TL düşülünce davalıdan alınacak bakiye 5.123,25 TL\'dir. Dava 60.000 TL üzerinden kısmen kabul edilirse karar harcı 4.098,60 TL, bakiye 2.390,85 TL olur. Dava reddedilirse maktu 732,00 TL karar harcı alınır ve fazla ödenen 975,75 TL istek üzerine iade edilir.</p>
<p><strong>Islah:</strong> bilirkişi raporundan sonra talep 100.000 TL\'den 250.000 TL\'ye çıkarılırsa ıslah harcı 150.000 × 0,06831 / 4 = 2.561,63 TL\'dir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Harcın tamamını peşin ödemek:</strong> açılışta nispi harcın yalnız dörtte biri ödenir; kalanı karar sonrasında istenir.</li>
<li><strong>Islah harcını yeni değerin tamamı üzerinden hesaplamak:</strong> yalnız artırılan kısım harca tabidir.</li>
<li><strong>Baro pulunu harç saymak:</strong> vekâlet pulu baroya ödenir, harç değildir; açılışta yatırılan toplama girer ama harç toplamında yer almaz.</li>
<li><strong>Yılı karıştırmak:</strong> harç, ödendiği yılın tarifesiyle alınır. Islah ya da karar ertesi yıla kalırsa yeni yılın tutarları uygulanır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 16, 22, 27, 28, 30 ve 31 ile kanuna bağlı (1) sayılı tarifenin (A) bölümü; tutarlar Harçlar Kanunu Genel Tebliği (Seri No: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, sayı 33124</a> (5. mükerrer). Gider avansı: 6100 sayılı HMK md. 120 ve HMK Gider Avansı Tarifesi md. 4 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/10/20251028.htm">Resmî Gazete 28.10.2025, sayı 33061</a>; 2026\'da yeni tarife yayımlanmadı). Son kontrol: 02.12.2026.</p>
<p>Sonuçlar bilgilendirme amaçlıdır. Kesin tutarı mahkeme veznesi ve UYAP belirler. Harç muafiyetleri, adli yardım ile idari ve ceza yargısı harçları bu araçta hesaplanmaz. Avukatlık ücreti için <a href="/araclar/vekalet-ucreti-hesaplama">vekalet ücreti hesaplama</a>, icra takibi giderleri için <a href="/araclar/icra-masrafi-hesaplama">icra masrafı hesaplama</a>, dava öncesi faiz için <a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a> aracını kullanabilirsiniz.</p>',
    'vekalet-ucreti-hesaplama' => '<h2>Vekalet ücreti nasıl hesaplanır?</h2>
<p>Avukatlık Asgari Ücret Tarifesi (AAÜT), Türkiye Barolar Birliği tarafından her yıl hazırlanır ve Resmî Gazete\'de yayımlandığı gün yürürlüğe girer. Tarife iki tür ücret içerir: konusu para olan işlerde <strong>nispi ücret</strong> (Üçüncü Kısım), konusu para olmayan işlerde ve mahkemelere göre <strong>maktu ücret</strong> (İkinci Kısım). Karşı tarafa yükletilecek vekalet ücreti, hükmün verildiği tarihte yürürlükte olan tarifeye göre belirlenir (md. 21/1); davanın açıldığı tarih esas alınmaz.</p>
<ol>
<li><strong>Nispi ücret:</strong> tutar dilimlere bölünür ve her dilim kendi oranıyla çarpılır. 03.11.2026\'da yürürlüğe giren 2027 tarifesinde ilk 800.000 TL için %16, sonraki 800.000 TL için %15 uygulanır; oran kademeli olarak %1\'e iner.</li>
<li><strong>Maktu taban:</strong> nispi ücret, davanın görüldüğü mahkemenin maktu ücretinden az olamaz (md. 13/1). Asliye mahkemelerinde bu tutar 62.000 TL\'dir.</li>
<li><strong>Tutar sınırı:</strong> hükmedilen ücret kabul ya da reddedilen miktarı geçemez (md. 13/2).</li>
<li><strong>Kısmen kabul:</strong> davacı vekili için kabul edilen, davalı vekili için reddedilen kısım üzerinden ayrı ücret hesaplanır.</li>
<li><strong>Erken sona erme:</strong> dava ön inceleme tutanağı imzalanmadan sulh, feragat, kabul ya da konusuz kalma ile biterse ücretin yarısı alınır (md. 6).</li>
</ol>

<h2>İcra takibinde vekalet ücreti</h2>
<p>Takip tutarı 78.125 TL\'ye kadarsa maktu icra ücreti (12.500 TL) uygulanır; bu ücret takipte kesinleşen miktarı geçemez. Takip tutarı bu eşiği aşarsa nispi ücret hesaplanır. Borçlu ödeme süresi içinde öderse ücretin dörtte üçü alınır (md. 11/4). Tahliyeye ilişkin icra takiplerinde maktu ücret 26.000 TL\'dir. 2026 tarifesinde eşik 56.250 TL, maktu icra ücreti 9.000 TL idi ve ücret asıl alacağı geçemezdi.</p>

<h2>Formül tablosu</h2>
<table>
<thead><tr><th>Durum</th><th>Ücret</th></tr></thead>
<tbody>
<tr><td>Konusu para olan dava</td><td>min(max(nispi ücret, mahkemenin maktu ücreti), hükmedilen miktar)</td></tr>
<tr><td>Kira tespiti</td><td>max(nispi ücret, mahkemenin maktu ücreti); nispi ücret (yeni kira − eski kira) × 12 üzerinden</td></tr>
<tr><td>Tahliye, nafaka</td><td>max(nispi ücret, mahkemenin maktu ücreti); nispi ücret aylık kira veya nafaka × 12 üzerinden (tutar sınırı yok)</td></tr>
<tr><td>Konusu para olmayan iş</td><td>maktu ücret</td></tr>
<tr><td>İcra takibi, eşiğe kadar</td><td>min(maktu icra ücreti, kesinleşen miktar)</td></tr>
<tr><td>İcra takibi, eşik üstü</td><td>nispi ücret</td></tr>
<tr><td>Erken sona erme / ödeme süresinde ödeme</td><td>× 1/2 / × 3/4</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Alacak davası:</strong> asliye ticaret mahkemesi, 1.000.000 TL tamamen kabul, karar tarihi 15.11.2026. İlk 800.000 TL × %16 = 128.000 TL, kalan 200.000 TL × %15 = 30.000 TL; nispi ücret 158.000 TL. Maktu taban 62.000 TL olduğundan ücret 158.000 TL\'dir. Aynı karar 20.10.2026\'da verilseydi önceki tarifeyle 156.000 TL olurdu.</p>
<p><strong>Kısmen kabul:</strong> 1.000.000 TL\'lik davada 950.000 TL kabul, 50.000 TL ret. Davacı vekili için 150.500 TL; davalı vekili için nispi ücret 8.000 TL, maktu taban 62.000 TL, ancak ücret reddedilen 50.000 TL\'yi geçemeyeceği için 50.000 TL.</p>
<p><strong>Tahliye davası:</strong> aylık kira 30.000 TL. Yıllık 360.000 TL × %16 = 57.600 TL; sulh hukuk maktu ücreti 40.000 TL\'nin üstünde olduğundan ücret 57.600 TL. Kira, tahliye ve nafaka davalarında ücret mahkemenin maktu ücretinden az olamaz ve yıllık tutarla sınırlanmaz (md. 9/1): aylık 1.000 TL\'lik kira tespiti farkında yıllık tutar 12.000 TL olsa da ücret 40.000 TL\'dir.</p>
<p><strong>İcra takibi:</strong> 300.000 TL\'lik takipte nispi ücret 48.000 TL; borçlu ödeme süresinde öderse 36.000 TL.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Tutarın tamamına tek oran uygulamak:</strong> oranlar dilim dilim uygulanır; 1.000.000 TL\'nin ücreti %16 ile 160.000 TL değil, 158.000 TL\'dir.</li>
<li><strong>Dava açılış tarihinin tarifesini kullanmak:</strong> karar tarihindeki tarife uygulanır.</li>
<li><strong>Tarifeyi ocak ayında değişiyor sanmak:</strong> yeni tarife Kasım başında Resmî Gazete\'de yayımlandığı gün yürürlüğe girer.</li>
<li><strong>Kira ve nafaka davasında ücreti yıllık tutarla sınırlamak:</strong> md. 9/1\'e göre ücret mahkemenin maktu ücretinden az olamaz; "hükmedilen miktarı geçemez" kuralı bu davalarda uygulanmaz.</li>
<li><strong>Asgari ücreti tavan sanmak:</strong> tarife alt sınırdır; mahkeme üç katına kadar takdir edebilir, taraflar daha yüksek ücret kararlaştırabilir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1136&amp;MevzuatTur=1&amp;MevzuatTertip=5">1136 sayılı Avukatlık Kanunu</a> md. 164 ve 168; Avukatlık Asgari Ücret Tarifesi md. 3, 6, 7, 9, 10, 11, 13, 15, 21. 2027 tarifesi: <a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261103.htm">Resmî Gazete 03.11.2026, sayı 33419</a>. Önceki tarife: <a href="https://www.resmigazete.gov.tr/eskiler/2025/11/20251104.htm">Resmî Gazete 04.11.2025, sayı 33067</a>. Son kontrol: 01.12.2026.</p>
<p>Sonuçlar bilgilendirme amaçlıdır. Somut dosyada hangi tutarın ve hangi mahkeme tabanının esas alınacağı içtihada bağlı olabilir. Avukatlık ücretinin makbuz karşılığı (stopaj ve KDV) için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">serbest meslek makbuzu hesaplama</a>, dava açılış harçları için <a href="/araclar/dava-harci-hesaplama">dava harcı hesaplama</a>, icra açılış ve tahsil harçları için <a href="/araclar/icra-masrafi-hesaplama">icra masrafı hesaplama</a> aracını kullanabilirsiniz.</p>',
    'icra-masrafi-hesaplama' => '<h2>İcra masrafları nelerden oluşur?</h2>
<p>İcra ve iflas harçları 492 sayılı Harçlar Kanunu\'na bağlı (1) sayılı tarifenin (B) bölümündedir. Takip açılırken alacaklı şu kalemleri öder:</p>
<ul>
<li><strong>Başvurma harcı:</strong> her takipte maktu (2026\'da 732,00 TL).</li>
<li><strong>Peşin harç:</strong> yalnız ilamsız takipte takip tutarının binde 5\'i (Harçlar Kanunu md. 29). İlamlı takipte alınmaz.</li>
<li><strong>Vekâletname suret harcı ve baro vekâlet pulu:</strong> avukatla açılan takipte vekâletname başına.</li>
<li><strong>Tebligat:</strong> her borçluya gönderilen ödeme emrinin PTT ücreti.</li>
<li><strong>Gider avansı:</strong> icra dairesinin dosya giderleri için istediği tutar. Ülke çapında resmî bir icra gider avansı tarifesi yoktur; araç bu tutarı sizden alır.</li>
</ul>
<p>Alacak tahsil edildiğinde <strong>tahsil harcı</strong> alınır ve peşin harç bundan düşülür. Tahsil harcı ve takip giderleri borçluya yükletilir. Ayrıca tahsil edilen paranın %2\'si <strong>cezaevi harcı</strong> olarak alacaklının tahsilatından kesilir; bu harç borçluya yükletilemez (2548 sayılı Kanun md. 1).</p>

<h2>Formül tablosu</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Peşin harç</td><td>takip tutarı × binde 5 (ilamsız takip)</td></tr>
<tr><td>Tahsil harcı, hacizden önce</td><td>tahsil edilen × %4,55</td></tr>
<tr><td>Tahsil harcı, haciz sonrası satıştan önce</td><td>tahsil edilen × %9,10</td></tr>
<tr><td>Tahsil harcı, satışla</td><td>tahsil edilen × %11,38</td></tr>
<tr><td>Ödenecek tahsil harcı</td><td>tahsil harcı − peşin harç</td></tr>
<tr><td>Cezaevi harcı</td><td>tahsil edilen × %2</td></tr>
<tr><td>MTS harcı (7155 s. Kanun)</td><td>alacak × %2, en az başvurma harcı</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>İlamsız takip:</strong> 100.000 TL fatura alacağı, bir borçlu, avukatlı, fiziki tebligat 265 TL.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Başvurma harcı</td><td>Maktu</td><td>732,00 TL</td></tr>
<tr><td>Peşin harç</td><td>100.000 × 0,005</td><td>500,00 TL</td></tr>
<tr><td>Vekâletname suret harcı</td><td>1 vekâletname</td><td>104,00 TL</td></tr>
<tr><td>Baro vekâlet pulu</td><td>1 vekâletname</td><td>164,00 TL</td></tr>
<tr><td>Tebligat</td><td>1 × 265</td><td>265,00 TL</td></tr>
<tr><td><strong>Açılış toplamı</strong></td><td>gider avansı hariç</td><td><strong>1.765,00 TL</strong></td></tr>
</tbody>
</table>
<p><strong>Tahsil:</strong> borçlu hacizden önce 100.000 TL öderse tahsil harcı 4.550,00 TL olur; peşin harç 500,00 TL düşülünce borçludan 4.050,00 TL istenir. Haciz sonrası ödemede bu tutar 8.600,00 TL, satışla tahsilde 10.880,00 TL\'dir. Her durumda 2.000,00 TL cezaevi harcı alacaklının tahsilatından kesilir.</p>
<p><strong>İlamlı takip:</strong> peşin harç alınmadığı için aynı takibin açılış toplamı 1.265,00 TL\'dir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Takipten sonra işleyen faizi harca eklemek:</strong> tahsil harcının matrahına yalnız takip talebindeki alacak girer (Harçlar Kanunu md. 20).</li>
<li><strong>Cezaevi harcını borçludan istemek:</strong> cezaevi harcı alacaklıdan kesilir.</li>
<li><strong>İlamlı takipte peşin harç ödemek:</strong> peşin harç yalnız ilamsız takiplerde alınır.</li>
<li><strong>Baro pulunu harç saymak:</strong> vekâlet pulu baroya ödenir; harç değildir ama açılışta ödenir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 20, 23, 28/b, 29 ve 29/A ile (1) sayılı tarifenin (B) bölümü; tutarlar Harçlar Kanunu Genel Tebliği (Seri No: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, sayı 33124</a> (5. mükerrer). Cezaevi harcı: 2548 sayılı Kanun md. 1. İcra vekâlet ücreti: Avukatlık Asgari Ücret Tarifesi md. 11. Son kontrol: 01.12.2026.</p>
<p>Sonuçlar bilgilendirme amaçlıdır. Kesin tutarı icra dairesi ve UYAP belirler. Tebligat ücreti PTT tarifesine, gider avansı icra dairesine göre değişir. Vekâlet ücretinin ayrıntısı için <a href="/araclar/vekalet-ucreti-hesaplama">vekalet ücreti hesaplama</a>, takip öncesi ve sonrası faiz için <a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a>, itirazın iptali davası harçları için <a href="/araclar/dava-harci-hesaplama">dava harcı hesaplama</a> aracını kullanabilirsiniz.</p>',
    'vkn-dogrulama' => '<h2>VKN doğrulama ne işe yarar?</h2>
<p>Vergi kimlik numarası (VKN), Gelir İdaresi Başkanlığı tarafından tüzel kişilere, kurumlara ve TC kimlik numarası kullanmayan mükelleflere verilen 10 haneli numaradır. Son hane, ilk dokuz haneden belirli bir algoritmayla türetilen <strong>kontrol basamağıdır</strong>. Bu sayede fatura, cari kart veya e-Fatura alıcı tanımı girilirken yapılan tek hanelik yazım hatalarının tamamı ve yer değiştirmiş rakamların büyük kısmı daha kayıt aşamasında yakalanır.</p>
<p>Araç yalnızca <strong>biçimsel doğrulama</strong> yapar: numaranın 10 haneden oluşup oluşmadığını ve son hanenin algoritmaya uyup uymadığını kontrol eder. Numaranın gerçekten verilmiş olduğunu, faal bir mükellefe ait olduğunu veya hangi vergi dairesine bağlı olduğunu göstermez. Bunun için GİB\'in İnteraktif Vergi Dairesi üzerindeki vergi kimlik numarası sorgulama ekranı ya da e-Fatura kayıtlı kullanıcı listesi kullanılmalıdır. Araç herhangi bir resmî sisteme bağlanmaz.</p>

<h2>Kontrol basamağı nasıl hesaplanır?</h2>
<p>İlk dokuz hanenin her biri soldan sağa 1\'den 9\'a kadar sıra numarası alır. Her hane için şu adımlar uygulanır:</p>
<ol>
<li><code>x = (rakam + 10 − sıra) mod 10</code> bulunur.</li>
<li><code>x</code> sıfır değilse <code>p = (x × 2<sup>10 − sıra</sup>) mod 9</code> hesaplanır; sonuç 0 çıkarsa <code>p = 9</code> alınır.</li>
<li><code>x</code> sıfırsa o hanenin katkısı <code>p = 0</code> olur.</li>
</ol>
<p>Dokuz <code>p</code> değeri toplanır. Kontrol basamağı <code>(10 − (Σp mod 10)) mod 10</code> formülüyle bulunur. Bu değer numaranın 10. hanesine eşitse numara biçimsel olarak geçerlidir.</p>

<h2>Örnek hesaplama</h2>
<p>Örnek olarak <code>9876543217</code> numarasını ele alalım. İlk dokuz hane 9, 8, 7, 6, 5, 4, 3, 2, 1\'dir.</p>
<table>
<thead><tr><th>Sıra</th><th>Rakam</th><th>x</th><th>2<sup>n</sup></th><th>x × 2<sup>n</sup></th><th>p</th></tr></thead>
<tbody>
<tr><td>1</td><td>9</td><td>8</td><td>512</td><td>4096</td><td>1</td></tr>
<tr><td>2</td><td>8</td><td>6</td><td>256</td><td>1536</td><td>6</td></tr>
<tr><td>3</td><td>7</td><td>4</td><td>128</td><td>512</td><td>8</td></tr>
<tr><td>4</td><td>6</td><td>2</td><td>64</td><td>128</td><td>2</td></tr>
<tr><td>5</td><td>5</td><td>0</td><td>32</td><td>—</td><td>0</td></tr>
<tr><td>6</td><td>4</td><td>8</td><td>16</td><td>128</td><td>2</td></tr>
<tr><td>7</td><td>3</td><td>6</td><td>8</td><td>48</td><td>3</td></tr>
<tr><td>8</td><td>2</td><td>4</td><td>4</td><td>16</td><td>7</td></tr>
<tr><td>9</td><td>1</td><td>2</td><td>2</td><td>4</td><td>4</td></tr>
</tbody>
</table>
<p>p değerlerinin toplamı 1 + 6 + 8 + 2 + 0 + 2 + 3 + 7 + 4 = <strong>33</strong>\'tür. 33 mod 10 = 3 olduğundan kontrol basamağı (10 − 3) mod 10 = <strong>7</strong> bulunur. Numaranın son hanesi de 7 olduğu için <code>9876543217</code> biçimsel olarak geçerlidir. Aynı ilk dokuz haneyle biten <code>9876543210</code> ise kontrol basamağı tutmadığından geçersiz sayılır.</p>

<h2>Yakalanan yazım hatalarına örnekler</h2>
<ul>
<li><strong>Tek hane hatası:</strong> <code>9876543217</code> yazılırken 8. hane 2 yerine 3 girilirse numara <code>9876543317</code> olur. Araç "son hane 2 olmalıydı, 7 girildi" uyarısı verir.</li>
<li><strong>Yer değiştirme:</strong> 8. ve 9. haneler yer değiştirip <code>9876543127</code> yazılırsa beklenen kontrol basamağı 9\'dur; numara geçersiz sayılır.</li>
</ul>
<p>Uyarıdaki beklenen hane, doğru numarayı tahmin etmek için kullanılmamalıdır. Hatanın hangi hanede olduğu bilinemez; numarayı belgeden yeniden okuyun veya karşı taraftan teyit isteyin.</p>

<h2>Toplu kontrol</h2>
<p>Cari hesap listesi veya müşteri aktarımı öncesinde çok sayıda numarayı tek seferde denetlemek için "Toplu kontrol" seçeneğini kullanın. Her satıra bir numara yazın ya da bir tablodan sütunu kopyalayıp yapıştırın; numaralar virgül veya noktalı virgülle de ayrılabilir. Boş satırlar atlanır, tek seferde en fazla 200 satır kontrol edilir. Sonuç tablosu kopyalanabilir veya CSV olarak indirilebilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Gerçek kişilerde TC kimlik numarası 1 Temmuz 2006\'dan itibaren vergi dairelerince vergi kimlik numarası olarak uygulanmaya başlanmış, 1 Ocak 2007\'den itibaren Türk vatandaşı gerçek kişiler için vergi kimlik numarası olarak yalnızca TC kimlik numarası kullanılmaktadır. 11 haneli bir numara VKN değildir; onu TCKN Doğrulama aracıyla kontrol edin.</li>
<li>Kontrol basamağı tek hanelik yazım hatalarını yakalar; ancak bazı yer değiştirme hatalarını ve algoritmaya tesadüfen uyan rastgele numaraları ayırt edemez. Geçerli sonuç, numaranın size verilen belgeyle tutarlı olduğunu kendiliğinden kanıtlamaz.</li>
<li>Boşluk, nokta ve tire karakterleri kontrol öncesinde kaldırılır. Harf veya başka işaret içeren girdiler geçersiz sayılır.</li>
<li>Fatura düzenlerken alıcının unvanını ve vergi dairesini mutlaka resmî kayıtlardan teyit edin; e-Fatura mükellefiyeti de ayrıca sorgulanmalıdır.</li>
</ul>

<h2>İlgili araç ve sayfalar</h2>
<p>Gerçek kişi alıcıların 11 haneli numarası için <a href="/araclar/tckn-dogrulama">TCKN Doğrulama</a>, cari karttaki banka hesabı için <a href="/araclar/iban-dogrulama">IBAN Doğrulama</a> aracını kullanabilirsiniz. Alıcının hangi belge türüne tabi olduğu <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> rehberinde, vergi dairelerinin iletişim bilgileri <a href="/kurum-numaralari">Resmî Kurum Numaraları</a> sayfasında yer alır.</p>

<p>Vergi dairesinin kodunu <a href="/araclar/vergi-dairesi-kodlari">vergi dairesi kodları</a> listesinde bulabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p>Vergi numarası <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>\'nun 8. maddesinin son fıkrasıyla Maliye Bakanlığına verilen yetkiye dayanır; kullanımının yaygınlaştırılması <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4358&amp;MevzuatTur=1&amp;MevzuatTertip=5">4358 sayılı Vergi Kimlik Numarası Kullanımının Yaygınlaştırılması Hakkında Kanun</a> ile düzenlenmiştir. Gerçek kişilerde TC kimlik numarasının vergi kimlik numarası olarak kullanılması Vergi Kimlik Numarası Genel Tebliği (Sıra No: 3; <a href="https://www.resmigazete.gov.tr/eskiler/2006/08/20060829.htm">29.08.2006 tarihli ve 26274 sayılı Resmî Gazete</a>) ile düzenlenmiştir: numara 1/7/2006\'dan itibaren vergi dairelerince fiilen uygulanmış, 1/1/2007\'den itibaren Türk vatandaşı gerçek kişiler için vergi kimlik numarası olarak yalnızca TC kimlik numarası kullanılmaktadır. Faturada müşterinin adı, ticaret unvanı, adresi, varsa vergi dairesi ve hesap numarası Vergi Usul Kanunu\'nun 230. maddesinde sayılan bilgiler arasındadır. Kontrol basamağı algoritması muhasebe ve e-Belge yazılımlarında yaygın olarak kullanılan yöntemdir. Kaynak: Resmî Gazete\'de yayımlanan kanun ve tebliğ metinleri; kaynak ve kontrol tarihi 22.11.2026.</p>',
    'tckn-dogrulama' => '<h2>TCKN doğrulama ne işe yarar?</h2>
<p>TC kimlik numarası (TCKN), Nüfus ve Vatandaşlık İşleri Genel Müdürlüğü tarafından her Türk vatandaşına verilen 11 haneli numaradır. Numaranın son iki hanesi, ilk dokuz haneden türetilen kontrol haneleridir. Bu yapı sayesinde bordro, fatura, sözleşme veya e-Arşiv faturası düzenlerken yazılan numaradaki tek hanelik hatalar ve yer değiştiren rakamlar büyük ölçüde yakalanır.</p>
<p>Araç yalnızca <strong>algoritma kontrolü</strong> yapar. Sonucun "uygun" çıkması numaranın gerçekten verilmiş olduğunu, kime ait olduğunu veya kişinin sağ olduğunu göstermez. Kimlik doğrulaması gereken işlemlerde yetkili kurumların resmî sorgulama hizmetleri kullanılmalıdır.</p>

<h2>Kişisel veri: numara sunucuya gönderilmez</h2>
<p>TC kimlik numarası 6698 sayılı Kişisel Verilerin Korunması Kanunu kapsamında kişisel veridir. Bu nedenle araçta hesap tamamen tarayıcınızda yapılır: giriş alanı form gönderiminde sunucuya iletilmez, adres satırına eklenmez, sunucu kayıtlarına ve veritabanına yazılmaz. JavaScript kapalıysa araç sonuç gösteremez; bu durumda aşağıdaki kuralları elle uygulayabilirsiniz.</p>

<h2>Kontrol kuralları</h2>
<ol>
<li>Numara tam <strong>11 haneden</strong> oluşur ve yalnızca rakam içerir.</li>
<li>İlk hane <strong>0 olamaz</strong>.</li>
<li><strong>10. hane kuralı:</strong> 1, 3, 5, 7 ve 9. hanelerin toplamı 7 ile çarpılır, bundan 2, 4, 6 ve 8. hanelerin toplamı çıkarılır. Sonucun 10\'a bölümünden kalan 10. haneye eşit olmalıdır. Fark negatif çıkarsa kalan pozitif olacak şekilde 10 eklenerek alınır.</li>
<li><strong>11. hane kuralı:</strong> ilk 10 hanenin toplamının 10\'a bölümünden kalan 11. haneye eşit olmalıdır.</li>
</ol>
<p>Formül olarak: <code>h10 = ((h1 + h3 + h5 + h7 + h9) × 7 − (h2 + h4 + h6 + h8)) mod 10</code> ve <code>h11 = (h1 + h2 + … + h10) mod 10</code>.</p>

<h2>Örnek hesaplama</h2>
<p>Yazılım testlerinde sık kullanılan, kurallara uyan örnek numara <code>10000000146</code> üzerinden adımlar şöyledir:</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Tek sıradaki haneler (1, 3, 5, 7, 9)</td><td>1 + 0 + 0 + 0 + 1</td><td>2</td></tr>
<tr><td>Çift sıradaki haneler (2, 4, 6, 8)</td><td>0 + 0 + 0 + 0</td><td>0</td></tr>
<tr><td>10. hane</td><td>(2 × 7 − 0) mod 10 = 14 mod 10</td><td>4</td></tr>
<tr><td>11. hane</td><td>(1 + 0 + 0 + 0 + 0 + 0 + 0 + 0 + 1 + 4) mod 10 = 6 mod 10</td><td>6</td></tr>
</tbody>
</table>
<p>Hesaplanan 10. hane (4) ve 11. hane (6), numaranın son iki hanesiyle aynı olduğu için numara algoritmaya uygundur. Son haneyi 7 yaparak yazılan <code>10000000147</code> ise 11. hane kuralına takılır ve araç "11. hane 6 olmalıydı, 7 girildi" uyarısını verir.</p>
<p>Son iki hane yer değiştirip <code>10000000164</code> yazılırsa bu kez 10. hane kuralı tutmaz: 10. hane 4 olmalıyken 6 girilmiştir. Araç ilk bozulan kuralı bildirir; hatanın hangi hanede olduğunu göstermez, numarayı belgeden yeniden okumak gerekir.</p>
<p>Negatif fark örneği: tek sıradaki hanelerin toplamı 3, çift sıradakilerin toplamı 30 olsun. 3 × 7 − 30 = −9 bulunur. −9\'un 10\'a bölümünden pozitif kalan 1\'dir; dolayısıyla 10. hane 1 olmalıdır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Gerçek kişilerde TCKN vergi kimlik numarası yerine de kullanılır. 10 haneli bir numara TCKN değil VKN\'dir; onu VKN Doğrulama aracıyla kontrol edin.</li>
<li>Yabancılara verilen ve 99 ile başlayan yabancı kimlik numaraları da 11 hanedir ve araç bunları da aynı kurallarla denetler. Ancak bu numaraların aynı kontrol kurallarına göre üretildiğini açıklayan resmî bir kaynak bulunamamıştır; yabancı kimlik numarasında "uygun değil" sonucu çıkarsa numarayı ikamet izni veya ilgili belgeden teyit edin.</li>
<li>Kurallar rastgele hataların çoğunu yakalar, ancak tümünü yakalamaz. Kimlik bilgisi gerektiren işlemlerde nüfus cüzdanı veya resmî sorgu ile teyit edin.</li>
<li>Başkasına ait numarayı yalnızca hukuki bir dayanakla ve amaçla sınırlı olarak işleyin; listeleri e-posta veya açık tablolarla paylaşmaktan kaçının.</li>
<li>GİB e-Arşiv Fatura Uygulaması Kılavuzu, TCKN\'sini paylaşmak istemeyen veya TCKN\'si olmayan nihai tüketiciye düzenlenen e-Arşiv faturada alıcı kimlik alanına <code>11111111111</code> yazılabileceğini belirtir. Bu gerçek bir kimlik numarası değildir ve kontrol kurallarına uymaz; araç bu numara için "uygun değil" sonucu verir.</li>
</ul>

<h2>İlgili araç ve sayfalar</h2>
<p>Şirket ve kurumların 10 haneli numarası için <a href="/araclar/vkn-dogrulama">VKN Doğrulama</a>, banka hesap numaraları için <a href="/araclar/iban-dogrulama">IBAN Doğrulama</a> aracını kullanabilirsiniz. GİB portalı üzerinden fatura düzenlerken <a href="/araclar/e-arsiv-fatura">e-Arşiv Fatura</a> aracından ve <a href="/rehber/e-arsiv-portal-basvurusu">e-Arşiv Portal başvurusu</a> rehberinden yararlanabilirsiniz.</p>

<h2>Yasal dayanak</h2>
<p>TC kimlik numarası 5490 sayılı Nüfus Hizmetleri Kanunu ile düzenlenen Merkezi Nüfus İdaresi Sistemi (MERNİS) kapsamında verilir. Gerçek kişilerde vergi kimlik numarası olarak kullanılması, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4358&amp;MevzuatTur=1&amp;MevzuatTertip=5">4358 sayılı Vergi Kimlik Numarası Kullanımının Yaygınlaştırılması Hakkında Kanun</a> ile <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>\'nun 8. maddesine dayanan Vergi Kimlik Numarası Genel Tebliği (Sıra No: 3; <a href="https://www.resmigazete.gov.tr/eskiler/2006/08/20060829.htm">29.08.2006 tarihli ve 26274 sayılı Resmî Gazete</a>) ile düzenlenmiştir; vergi dairelerince 1/7/2006\'dan itibaren uygulanmaktadır. Numaranın işlenmesi <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6698&amp;MevzuatTur=1&amp;MevzuatTertip=5">6698 sayılı Kişisel Verilerin Korunması Kanunu</a>\'na tabidir. e-Arşiv faturada alıcı kimlik alanına ilişkin uygulama GİB e-Arşiv Fatura Uygulaması Kılavuzunda açıklanmıştır. Kontrol hanesi kuralları kamu ve özel sektör yazılımlarında yaygın olarak kullanılan yöntemdir. Kaynak: Resmî Gazete\'de yayımlanan kanun ve tebliğ metinleri; kaynak ve kontrol tarihi 22.11.2026.</p>',
    'iban-dogrulama' => '<h2>IBAN doğrulama ne işe yarar?</h2>
<p>IBAN (Uluslararası Banka Hesap Numarası), hesabın ülkesini, bankasını ve hesap numarasını tek bir dizide toplayan standart numaradır. Ülke kodundan sonra gelen iki hane <strong>kontrol basamaklarıdır</strong> ve IBAN\'ın geri kalanından hesaplanır. Bu sayede ödeme talimatı, fatura veya sözleşmeye yazılan IBAN\'daki tek karakterlik hataların tamamı ve yer değiştiren rakamların neredeyse tamamı, para gönderilmeden önce fark edilir.</p>
<p>Araç IBAN\'ın <strong>biçimsel</strong> olarak doğru olup olmadığını denetler: uzunluk, karakter yapısı ve mod-97 kontrolü. Hesabın açık olduğunu, kime ait olduğunu veya alıcı adıyla eşleştiğini göstermez. Ödemeden önce alıcı adını bankanızın havale/EFT ekranında gösterilen unvanla karşılaştırın.</p>

<h2>TR IBAN yapısı</h2>
<table>
<thead><tr><th>Karakter</th><th>Alan</th><th>Açıklama</th></tr></thead>
<tbody>
<tr><td>1–2</td><td>Ülke kodu</td><td>Her zaman <code>TR</code></td></tr>
<tr><td>3–4</td><td>Kontrol basamakları</td><td>mod-97 yöntemiyle hesaplanır</td></tr>
<tr><td>5–9</td><td>Banka kodu</td><td>Bankanın 4 haneli EFT kodunun başına 0 eklenmiş hâli (ör. Ziraat Bankası 00010)</td></tr>
<tr><td>10</td><td>Rezerv alanı</td><td>Şu an için 0</td></tr>
<tr><td>11–26</td><td>Hesap numarası</td><td>Bankanın belirlediği 16 hane</td></tr>
</tbody>
</table>
<p>Toplam uzunluk 26 karakterdir. Yazılı belgelerde okunabilirlik için 4\'lü gruplar hâlinde yazılır: <code>TR33 0006 1005 1978 6457 8413 26</code>. Elektronik ortamda ise boşluksuz kullanılır.</p>

<h2>Kontrol nasıl yapılır? (ISO 13616 mod-97)</h2>
<ol>
<li>Boşluklar kaldırılır, harfler büyük harfe çevrilir.</li>
<li>İlk dört karakter (ülke kodu ve kontrol basamakları) IBAN\'ın sonuna taşınır.</li>
<li>Her harf iki haneli sayıya çevrilir: A = 10, B = 11, … , T = 29, R = 27, … , Z = 35.</li>
<li>Elde edilen uzun sayının 97\'ye bölümünden kalan hesaplanır. Kalan <strong>1</strong> ise IBAN geçerlidir.</li>
</ol>
<p>Sayı çok uzun olduğu için hesap parça parça yapılır: ilk 9 hanenin 97\'ye bölümünden kalan bulunur, kalanın önüne sıradaki haneler eklenir ve işlem sayının sonuna kadar sürdürülür.</p>

<h2>Örnek hesaplama</h2>
<p>SWIFT IBAN kayıt belgesinde Türkiye için örnek olarak verilen <code>TR33 0006 1005 1978 6457 8413 26</code> numarasını ele alalım.</p>
<ol>
<li>İlk dört karakter sona alınır: <code>0006100519786457841326TR33</code></li>
<li>T = 29 ve R = 27 yazılır: <code>0006100519786457841326292733</code></li>
<li>Parça parça bölüm: 000610051 mod 97 = 18 · 189786457 mod 97 = 40 · 408413262 mod 97 = 0 · 92733 mod 97 = <strong>1</strong></li>
</ol>
<p>Kalan 1 olduğundan IBAN geçerlidir. Son haneyi 6 yerine 7 yazdığınızda (<code>…8413 27</code>) kalan 28 çıkar ve araç IBAN\'ı geçersiz sayar. Bu örnekteki 00061 banka kodu güncel banka listesinde yer almadığından araç banka adı göstermez; bu durum IBAN\'ın geçerliliğini etkilemez.</p>

<h2>Banka kodu ve yabancı IBAN\'lar</h2>
<p>TR IBAN\'larında 5–9. karakterlerdeki banka kodu, aracın içindeki tabloyla eşleştirilerek banka adı gösterilir. Tablo TCMB\'nin "FAST Sistemi Katılımcı Listesi (2026)" belgesindeki bankalardan hazırlanmıştır (kaynak ve kontrol tarihi 22.11.2026); ödeme ve elektronik para kuruluşları ile FAST sistemine katılmayan bankalar tabloda yer almaz. Listede bulunmayan bir kod IBAN\'ı geçersiz yapmaz, yalnızca banka adı gösterilmez. Banka birleşmeleri ve unvan değişiklikleri nedeniyle eski IBAN\'larda farklı bir unvan görülebilir.</p>
<p>Yabancı IBAN\'lar da aynı mod-97 yöntemiyle kontrol edilir; uzunluk ülkeye göre değişir. Örneğin Almanya 22, Fransa 27, Birleşik Krallık 22, Hollanda 18 karakterdir. Araç, SWIFT IBAN kayıt listesindeki (IBAN Registry) 89 ülkenin uzunluklarını kullanır; Rusya (33), Umman (23), Yemen (30) ve Honduras (28) gibi son yıllarda eklenen ülkeler de dahildir (kaynak ve kontrol tarihi 22.11.2026).</p>

<h2>IBAN\'dan SWIFT/BIC kodu</h2>
<p>Yurt dışından ödeme alırken gönderen banka genellikle IBAN\'ın yanında alıcı bankanın <strong>SWIFT kodunu</strong> (BIC, ISO 9362) da ister. BIC 8 ya da 11 karakterdir: 4 harf banka, 2 harf ülke (TR), 2 karakter konum ve isteğe bağlı 3 karakter şube kodu. Araç, geçerli bir TR IBAN\'ında banka kodundan bankanın <strong>genel müdürlük BIC\'ini</strong> gösterir; 11 karakter isteyen formlar için sonuna "XXX" eklenmiş hâli de verilir. Örneğin <code>TR63 0006 2000 0000 0000 1234 56</code> IBAN\'ı Türkiye Garanti Bankası\'na aittir ve BIC <strong>TGBATRIS</strong> (11 karakter: TGBATRISXXX) olarak görünür; 00111 kodlu QNB Bank için <strong>FNNBTRIS</strong>, 00203 kodlu Albaraka Türk için <strong>BTFHTRIS</strong> gösterilir.</p>
<ul>
<li>Türkiye\'deki bankaların BIC\'leri için kamuya açık resmî bir liste yoktur: TCMB katılımcı listesi BIC vermez, SWIFT\'in kendi dizini ücretlidir. Araçtaki kodlar üçüncü taraf SWIFT kodu dizinlerinden derlenmiş ve kaynaklarda tutarlı görünenlerle sınırlandırılmıştır (kontrol tarihi 02.12.2026). Kaynakların çeliştiği ya da kodun bulunamadığı bankalarda "Listemizde yok" yazar.</li>
<li>Şube BIC\'i IBAN\'dan çıkarılamaz. Genel müdürlük koduyla (XXX) gönderilen ödemeyi banka IBAN\'a göre hesaba yönlendirir; bankanız şubeye özel kod istiyorsa onu kullanın.</li>
<li>Bazı katılım ve dijital bankalar doğrudan SWIFT üyesi olmayabilir ve muhabir banka üzerinden çalışabilir. <strong>Uluslararası transferden önce BIC\'i bankanızdan teyit edin.</strong></li>
<li>Geçersiz IBAN\'da ve yabancı IBAN\'larda BIC gösterilmez.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kontrol basamakları doğru olan bir IBAN başka bir kişiye ait olabilir. Özellikle e-postayla gelen "IBAN değişikliği" bildirimlerini telefonla teyit edin.</li>
<li>Büyük "O" harfi ile 0 rakamı, büyük "I" ile 1 rakamı karıştırılabilir. TR IBAN\'ında ülke kodundan sonra yalnızca rakam bulunur.</li>
<li>JavaScript açıkken kontrol tarayıcınızda yapılır. JavaScript kapalıysa IBAN sorgu olarak sunucuya gönderilir ve sonuç hesaplanıp gösterilir; değer kaydedilmez.</li>
</ul>

<p>Ödeme yapacağınız firmanın vergi kimlik numarasının biçimini de <a href="/araclar/vkn-dogrulama">VKN doğrulama</a> aracıyla kontrol edebilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p>IBAN yapısı ISO 13616 standardıyla, kontrol basamağı yöntemi ISO 7064 MOD 97-10 ile belirlenmiştir. Türkiye\'de IBAN kullanımı TCMB\'nin Uluslararası Banka Hesap Numarası Hakkında Tebliğ (Sayı: 2008/6; <a href="https://www.resmigazete.gov.tr/eskiler/2008/10/20081010.htm">10.10.2008 tarihli ve 27020 sayılı Resmî Gazete</a>) ile düzenlenmiştir. Tebliğ birkaç kez değiştirilmiş; son olarak 2021/5 sayılı Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2021/08/20210805.htm">05.08.2021 tarihli ve 31559 sayılı Resmî Gazete</a>) ile kapsamı bankalardan ödeme hizmeti sağlayıcılarına genişletilmiştir. Ödeme hizmetleri 6493 sayılı Ödeme ve Menkul Kıymet Mutabakat Sistemleri, Ödeme Hizmetleri ve Elektronik Para Kuruluşları Hakkında Kanun (<a href="https://www.resmigazete.gov.tr/eskiler/2013/06/20130627.htm">27.06.2013 tarihli ve 28690 sayılı Resmî Gazete</a>) kapsamındadır. Kaynak ve kontrol tarihi 22.11.2026.</p>',
    'vergi-dairesi-kodlari' => '<h2>Vergi dairesi kodu nedir?</h2>
<p>Gelir İdaresi Başkanlığı (GİB) her vergi dairesine altı haneli bir kod verir. Kodun ilk üç hanesi dairenin bulunduğu ilin plaka numarasıdır: Adana\'daki daireler <code>001</code>, Ankara\'dakiler <code>006</code>, İstanbul\'dakiler <code>034</code> ile başlar. Son üç hane aynı ildeki daireleri birbirinden ayırır. Örneğin Kadıköy Vergi Dairesinin kodu <strong>034272</strong>, Çankaya Vergi Dairesininki <strong>006257</strong>\'dir.</p>
<p>Kod; e-Beyanname\'de mükellefin bağlı olduğu dairenin seçilmesinde, muhasebe ve bordro programlarındaki mükellef kartlarında, banka veya aracı kurum aracılığıyla yapılan vergi ödemelerinde ve vergi dairesine verilen dilekçe ve bildirimlerde kullanılır. Vergi levhasında ve GİB İnteraktif Vergi Dairesi\'ndeki mükellef bilgilerinde dairenin adı ile birlikte yer alır.</p>

<h2>Araç nasıl kullanılır?</h2>
<ol>
<li><strong>Ad, kod ya da il yazın.</strong> "kadıköy", "Çankaya", "034272" ya da yalnız "272" yazabilirsiniz. Türkçe karakter ve büyük-küçük harf farkı aranmaz; "CANKAYA", "çankaya" ve "Cankaya" aynı sonucu verir. Birden çok sözcük yazarsanız hepsini içeren kayıtlar listelenir ("ihtisas izmir" gibi).</li>
<li><strong>İl seçin.</strong> İl kutusu sonuçları tek ile daraltır; arama kutusuyla birlikte kullanılabilir.</li>
<li><strong>Sonuçlar sayfa sayfa gelir.</strong> Her sayfada en fazla 50 daire gösterilir; sayfa bağlantılarıyla ilerleyebilirsiniz. Tarayıcınızda JavaScript kapalıysa "Ara" düğmesi aynı aramayı sunucuda yapar.</li>
</ol>
<p>Kodun yalnız ilk üç hanesini (ör. <code>035</code>) ya da plaka numarasını (ör. 35) yazmak, o ildeki tüm daireleri kod sırasıyla getirir. Üç haneli bir sayı kodun başında veya sonunda aranır; kodun ortasındaki rakamlar eşleşme sayılmaz. Sözcükler kelime başından eşleşir: "kadı" Kadıköy\'ü bulur, kelimenin ortasındaki harfler eşleşme sayılmaz.</p>

<h2>Liste neyi kapsar?</h2>
<p>Listede GİB\'in 859 vergi dairesi müdürlüğü (ihtisas, kurumlar, veraset ve harçlar, nakil vasıtaları gibi özel görevli daireler dahil) ile vergi dairesi ve tahsil dairesi sıfatı bulunan Eskişehir Defterdarlığı yer alır; 81 ilin tamamı listededir. Adlar kısaltılarak "… Vergi Dairesi" biçiminde yazılmıştır (resmî adı "… Vergi Dairesi Müdürlüğü"). Bazı ilçelerdeki işlemler vergi dairesi müdürlüğüne ya da Eskişehir\'de defterdarlığa bağlı şubelerce yürütülür. Şubeler ayrı kod taşımaz, bağlı oldukları müdürlüğün koduyla işlem görür; bu yüzden listede ayrıca yer almazlar.</p>
<ul>
<li><strong>Kapanmış ya da birleşmiş daireler:</strong> Kapatılan bir dairenin mükellefleri başka bir daireye devredilir ve yeni beyanlar devralan dairenin koduyla verilir. Adalar ve Kocamustafapaşa vergi daireleri GİB listesinde müdürlük olarak yer alır, ama İstanbul\'daki resmî listelerde tasfiye sürecinde görünür; tabloda bu iki satırda not vardır.</li>
<li><strong>Aynı adlı daireler:</strong> Selçuk (İzmir ve Konya) ile Ereğli (Konya ve Zonguldak) gibi aynı adı taşıyan dairelerde il sütununa ve satırdaki nota bakın.</li>
</ul>

<h2>Örnek</h2>
<p>İstanbul Kadıköy\'de faaliyet gösteren bir şirketin muhtasar ve prim hizmet beyannamesi hazırlanırken mükellef kartındaki daire kodu boş bırakılmış olsun. Arama kutusuna "kadikoy" yazıldığında <strong>034272 – Kadıköy Vergi Dairesi (İstanbul)</strong> çıkar. Şirket kurumlar vergisi mükellefi olarak Anadolu Kurumlar Vergi Dairesine kayıtlıysa doğru kod o dairenin kodudur; il kutusunda İstanbul seçilip "kurumlar" yazıldığında İstanbul\'daki kurumlar vergi daireleri ve kodları listelenir. Hangi daireye bağlı olduğunuzu kodla değil, vergi levhanızdaki daire adıyla belirleyin; kod yalnızca o adın karşılığıdır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Mükellefin bağlı olduğu daire, adresine ve mükellefiyet türüne göre belirlenir. Aynı ilçede birden çok daire bulunabilir; ilçe adını taşıyan daire her zaman sizin daireniz değildir.</li>
<li>Adres değişikliğiyle başka bir daireye nakil yapıldığında yeni beyanlar yeni dairenin koduyla verilir. Eski dönemlere ait düzeltme beyannamelerinde hangi dairenin yetkili olduğunu nakil tarihine göre kontrol edin.</li>
<li>Vergi dairesi kodu ile vergi kimlik numarası (VKN) farklı şeylerdir. VKN mükellefe, kod daireye aittir. VKN\'nin biçim kontrolü için <a href="/araclar/vkn-dogrulama">VKN doğrulama</a> aracını kullanabilirsiniz.</li>
<li>Dairelerin telefon ve servis numaraları için <a href="/kurum-numaralari">kurum numaraları</a> sayfasına bakabilirsiniz.</li>
</ul>

<h2>Kaynak ve güncellik</h2>
<p>Kaynak: Gelir İdaresi Başkanlığı, "Defterdarlık ve Vergi Daireleri Listesi" (18.06.2026), gib.gov.tr › Yardım ve Kaynaklar › Yararlı Bilgiler › Vergi Dairesi Kodları. GİB listesinde kod 5 hanelidir ("muhasebe birim kodu", ör. 34272); beyanname ve muhasebe programlarında kullanılan 6 haneli biçim başına 0 eklenerek elde edilir (034272). Bu araçtaki 860 kaydın tamamı resmî listeyle kod, il ve ad bakımından karşılaştırılmıştır. Daire açılışı, kapanışı ve birleşmeleri için GİB duyurularını takip edin. Son kontrol tarihi: 24.11.2026.</p>',
    'e-arsiv-fatura' => '<h2>e-Arşiv fatura bu araçla nasıl kesilir?</h2>
<ol>
<li>GİB e-Arşiv Portal kullanıcı kodunuz ve şifrenizle giriş yapın. Bilgileriniz yalnızca bu oturumda kullanılır, kaydedilmez.</li>
<li>"Fatura oluştur" ekranında alıcının VKN veya TCKN\'sini yazın; unvan ve vergi dairesi GİB kayıtlarından otomatik gelir.</li>
<li>Mal/hizmet kalemlerini, KDV oranını ve gerekiyorsa tevkifat kodunu girin. Toplamlar anında hesaplanır.</li>
<li>"Oluştur" dediğinizde fatura GİB\'de <strong>taslak</strong> olarak açılır. Taslak imzalanmadıkça hukuki sonuç doğurmaz; düzenleyebilir veya silebilirsiniz.</li>
<li>"Belgeler" listesinde taslağı seçip <strong>SMS ile onaylayın</strong>. GİB\'de kayıtlı cep telefonunuza gelen şifreyle fatura kesinleşir.</li>
</ol>
<p>Fatura kesinleştikten sonra "Görüntüle" ekranından yazdırabilir ya da PDF olarak kaydedebilirsiniz. Alıcıların düzenlediğiniz faturalar için gönderdiği iptal ve itiraz talepleri "Gelen talepler" bölümünde, başka mükelleflerin sizin adınıza düzenlediği e-Arşiv faturaları "Adıma düzenlenen" bölümünde listelenir.</p>

<p>Kesinleşen fatura alıcıya PDF olarak e-postayla iletilebilir; alıcı isterse kâğıt çıktısı da verilebilir. Kâğıda basılması, faturanın e-Arşiv fatura niteliğini değiştirmez ve aynı fatura ayrıca kâğıt fatura olarak düzenlenmez.</p>

<h2>Örnek fatura</h2>
<p>Bir işletme, e-Fatura mükellefi olmayan bir müşterisine 3 adet × 1.500,00 TL mal ve 2.000,00 TL montaj hizmeti satıyor; iki kalem de %20 KDV\'ye tabi.</p>
<table>
<thead><tr><th>Kalem</th><th>Matrah</th><th>KDV (%20)</th></tr></thead>
<tbody>
<tr><td>Mal: 3 × 1.500,00 TL</td><td>4.500,00 TL</td><td>900,00 TL</td></tr>
<tr><td>Montaj hizmeti</td><td>2.000,00 TL</td><td>400,00 TL</td></tr>
<tr><td><strong>Toplam</strong></td><td>6.500,00 TL</td><td>1.300,00 TL</td></tr>
</tbody>
</table>
<p>Ödenecek tutar 7.800,00 TL\'dir. Vergiler dahil tutar 3.000 TL\'yi aştığı için bu fatura, defter türü ne olursa olsun bugün de e-Arşiv olarak düzenlenmek zorundadır. Kalem bazında KDV\'yi önceden kontrol etmek için <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Kimler e-Arşiv fatura düzenler?</h2>
<p>e-Fatura sistemine kayıtlı olmayan alıcılara (nihai tüketiciler ve e-Fatura mükellefi olmayan işletmeler) düzenlenen faturalar e-Arşiv fatura olarak düzenlenir. e-Fatura mükellefi bir alıcıya ise e-Fatura düzenlenir. Portal üzerinden fatura kesebilmek için GİB\'den e-Arşiv Portal kullanıcısı olmanız gerekir; başvuru adımları <a href="/rehber/e-arsiv-portal-basvurusu">e-Arşiv Portal başvurusu</a> sayfasında anlatılmıştır.</p>
<p>e-Fatura ve e-Arşiv sistemine dahil olmak zorunda olmayan mükellefler için kâğıt fatura dönemi 589 Sıra No.lu VUK Genel Tebliği ile sona erdirildi:</p>
<table>
<thead><tr><th>Mükellef</th><th>1.1.2026–31.12.2026</th><th>1.1.2027\'den itibaren</th></tr></thead>
<tbody>
<tr><td>Bilanço esasına göre defter tutanlar</td><td colspan="2">1.1.2026\'dan beri tutara bakılmaksızın tüm faturalar e-Arşiv</td></tr>
<tr><td>İşletme hesabı esasına göre defter tutanlar ve basit usul mükellefleri</td><td>Vergiler dahil 3.000 TL\'yi aşan faturalar e-Arşiv; 3.000 TL\'ye kadar olanlar kâğıt olabilir</td><td>Tutara bakılmaksızın tüm faturalar e-Arşiv</td></tr>
</tbody>
</table>
<p>Örneğin işletme hesabı esasına göre defter tutan bir esnafın vergiler dahil 2.900 TL\'lik satışında fatura tarihi 15.12.2026 ise kâğıt fatura kullanılabilir; aynı satışın fatura tarihi 5.1.2027 ise e-Arşiv fatura gerekir. Geçiş takvimi <a href="/rehber/kagit-fatura-kalkiyor-2027">Kâğıt fatura kalkıyor: 2027</a> sayfasında, kendi durumunuz ise hasılat ve faaliyet bilgilerinizle <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura / e-Arşiv zorunluluk kontrolü</a> aracında değerlendirilebilir.</p>

<h2>Güvenlik</h2>
<p>Tarayıcılar GİB portalına doğrudan bağlanamadığı için istekler sunucumuz üzerinden iletilir. <strong>GİB kullanıcı kodunuz ve şifreniz veritabanına, dosyaya, çereze veya kayıtlara yazılmaz</strong>; yalnızca giriş isteğini GİB\'e iletmek için kullanılır. GİB\'in verdiği oturum anahtarı yalnızca şifrelenmiş olarak oturumunuzda tutulur ve çıkış yaptığınızda ya da {{earsiv_dakika}} dakika işlem yapmadığınızda silinir. Fatura içerikleri sunucuda saklanmaz; alıcı ve mal/hizmet defterleri yalnızca kendi tarayıcınızda tutulur. Ayrıntılar <a href="/gizlilik-politikasi">gizlilik politikasında</a> yer alır.</p>
<p>Ortak kullanılan bir bilgisayarda işiniz bitince "GİB oturumunu kapat" düğmesini kullanın ve tarayıcıya şifre kaydettirmeyin. SMS onay şifresini kimseyle paylaşmayın; bu şifre faturayı sizin adınıza kesinleştirir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Fatura, malın teslimi veya hizmetin yapıldığı tarihten itibaren en geç 7 gün içinde düzenlenmelidir (VUK md. 231/5).</li>
<li>Onaylanmış fatura silinemez; hatalı faturada alıcıya iptal talebi gönderilir ya da düzeltme için yeni belge düzenlenir.</li>
<li>Tevkifatlı işlemlerde tevkifat kodunu ve oranını faturaya doğru girin; tutarları önceden <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplamasıyla</a> kontrol edebilirsiniz.</li>
<li>Belge listesinde tek sorguda en fazla 7 günlük ve aynı ay içindeki aralık sorgulanabilir. Daha eski bir faturayı bulmak için tarih aralığını o faturanın düzenlendiği haftaya göre seçin; portalda kesilen faturalar bu araçta değil GİB sisteminde tutulur.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 231, 232 ve 242; 509 Sıra No.lu VUK Genel Tebliği (e-Belge düzenlemeleri); 589 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>) ile değişik 509 Sıra No.lu Tebliğ IV.2.4.3 bölümü.</p>',
    'tutari-yaziya-cevirme' => '<h2>Tutar yazıya nasıl çevrilir?</h2>
<p>Rakamla yazılan bir tutar, sağdan sola üçerli gruplara ayrılır ve her grup kendi basamak adıyla okunur: birler, bin, milyon, milyar, trilyon. Her üçlü grup önce yüzler, sonra onlar, en son birler basamağıyla yazılır. Lira kısmının ardından "Türk lirası", kuruş kısmının ardından "kuruş" eklenir ve metnin başına, sonradan ekleme yapılmasını önlemek için "Yalnız" yazılır.</p>
<ol>
<li>Tutarı lira ve kuruş olarak ayırın: 1.234,50 TL için 1.234 lira ve 50 kuruş.</li>
<li>Lira kısmını üçlü gruplara bölün: 1 | 234.</li>
<li>Grupları basamak adlarıyla okuyun: "bin" + "iki yüz otuz dört".</li>
<li>Kuruşu ayrıca yazın: "elli kuruş".</li>
<li>Birleştirin: <strong>Yalnız bin iki yüz otuz dört Türk lirası elli kuruş</strong>.</li>
</ol>

<h2>Yazım kuralları</h2>
<ul>
<li>Türk Dil Kurumu yazım kurallarına göre sayılar ayrı yazılır: "iki yüz", "otuz dört", "bin iki yüz".</li>
<li>100 "yüz", 1.000 "bin" olarak okunur; "bir yüz" ya da "bir bin" yazılmaz. Buna karşılık 1.000.000 "bir milyon", 1.000.000.000 "bir milyar" olarak yazılır.</li>
<li>Para biriminin adı "Türk lirası" biçiminde yazılır; "lirası" küçük harfle başlar.</li>
<li>Kuruş sıfırsa kuruş kısmı yazılmaz: 500,00 TL için "Yalnız beş yüz Türk lirası".</li>
<li>Lira kısmı sıfırsa yalnızca kuruş yazılır: 0,75 TL için "Yalnız yetmiş beş kuruş".</li>
<li>Kuruş iki haneye yuvarlanır. 10,999 TL girilirse tutar 11,00 TL olarak yazılır.</li>
</ul>

<h2>Örnekler</h2>
<table>
<thead><tr><th>Rakamla</th><th>Yazıyla</th></tr></thead>
<tbody>
<tr><td>1.234,50 TL</td><td>Yalnız bin iki yüz otuz dört Türk lirası elli kuruş</td></tr>
<tr><td>100,00 TL</td><td>Yalnız yüz Türk lirası</td></tr>
<tr><td>1.001.000,00 TL</td><td>Yalnız bir milyon bin Türk lirası</td></tr>
<tr><td>47.380,05 TL</td><td>Yalnız kırk yedi bin üç yüz seksen Türk lirası beş kuruş</td></tr>
<tr><td>2.500.000.000,00 TL</td><td>Yalnız iki milyar beş yüz milyon Türk lirası</td></tr>
<tr><td>0,75 TL</td><td>Yalnız yetmiş beş kuruş</td></tr>
<tr><td>19.999,99 TL</td><td>Yalnız on dokuz bin dokuz yüz doksan dokuz Türk lirası doksan dokuz kuruş</td></tr>
<tr><td>1.250.000,00 TL</td><td>Yalnız bir milyon iki yüz elli bin Türk lirası</td></tr>
</tbody>
</table>
<p>Birleşik yazımda kelimeler boşluksuz ve her biri büyük harfle başlayarak yazılır: 1.234,50 TL için <code>YalnızBinİkiYüzOtuzDörtTürkLirasıElliKuruş</code>. Büyük harf seçeneği Türkçe kurala uygun çevirir (i → İ, ı → I): <code>YALNIZ BİN İKİ YÜZ OTUZ DÖRT TÜRK LİRASI ELLİ KURUŞ</code>. Kısa birim seçeneğiyle "TL" ve "Kr." kısaltmaları kullanılır.</p>

<h2>Belgelere göre kullanım</h2>
<p>Yazıyla tutar en çok fatura, çek, bono (senet), makbuz ve tediye fişlerinde kullanılır. Faturada yazılacak tutar, KDV dahil genel toplamdır. Örneğin KDV hariç 27.525,00 TL\'lik bir hizmetin %20 KDV ile genel toplamı 33.030,00 TL olur ve faturaya "Yalnız otuz üç bin otuz Türk lirası" yazılır. Genel toplamı önce <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracıyla bulup ardından bu araçla yazıya çevirebilirsiniz. Serbest meslek makbuzunda yazılacak tutar ise stopaj ve KDV hesabından sonra kalan tahsil edilen tutardır; bunun için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">serbest meslek makbuzu hesaplama</a> aracını kullanın.</p>
<p>Senet ve çekte tutar genellikle hem rakamla hem yazıyla gösterilir. Taksitli satışlarda her senet için ayrı tutar yazıldığından, toplu satışlarda tutarları tek tek kontrol etmek hata riskini azaltır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Çek ve senette yazıyla tutar, rakamla tutardan önemlidir. İkisi arasında fark varsa yazıyla gösterilen bedel geçerli sayılır; bu yüzden iki tutarın aynı olduğunu mutlaka kontrol edin.</li>
<li>Elle doldurulan belgelerde birleşik yazım ya da metnin başına ve sonuna konan işaretler, araya kelime eklenmesini zorlaştırır.</li>
<li>e-Fatura ve e-Arşiv faturada tutarın yazıyla gösterimi genellikle yazılım tarafından otomatik üretilir. Portal üzerinden <a href="/araclar/e-arsiv-fatura">e-Arşiv fatura</a> düzenlerken bu gösterimi faturanın görüntüsünde kontrol edin. Elle düzenlenen faturalarda bu aracın çıktısını kopyalayarak kullanabilirsiniz.</li>
<li>Araç 999 trilyon TL\'ye kadar olan tutarları çevirir. Negatif tutarlar ve harf içeren girişler kabul edilmez.</li>
<li>Yabancı para cinsinden belgelerde para biriminin adını (ör. "Avro", "ABD doları") elle düzeltin; araç yalnızca Türk lirası için yazım üretir.</li>
</ul>

<p>Teklif aşamasındaki belgeleri <a href="/araclar/proforma-fatura">proforma fatura</a> aracıyla hazırlayabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 676/1: poliçe bedeli hem yazı hem rakamla gösterilip iki bedel arasında fark bulunursa yazıyla gösterilen bedel üstün tutulur. Md. 676/2: bedel yalnız yazıyla veya yalnız rakamla birden çok gösterilmiş ve aralarında fark varsa en az olan bedel geçerlidir.</li>
<li>6102 sayılı Türk Ticaret Kanunu md. 778/2-c: md. 676 bonolara da uygulanır.</li>
<li>6102 sayılı Türk Ticaret Kanunu md. 818/1-b: md. 676 çeklere de uygulanır.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5083&amp;MevzuatTur=1&amp;MevzuatTertip=5">5083 sayılı Türkiye Cumhuriyeti Devletinin Para Birimi Hakkında Kanun</a>: para biriminin adı Türk lirası, alt birimi kuruştur.</li>
</ul>
<p>Kaynak ve kontrol tarihi 22.11.2026: madde numaraları ve metinler mevzuat.gov.tr\'deki 6102 sayılı Kanun metniyle karşılaştırılmıştır.</p>',
    'e-fatura-e-arsiv-zorunluluk-kontrolu' => '<h2>Kâğıt fatura ne zaman kalkıyor?</h2>
<p>e-Arşiv fatura uygulamasına dahil olmayan mükellefler için kâğıt fatura kullanımı 509 Sıra No.lu VUK Genel Tebliğinin IV.2.4.3 bölümüyle aşamalı olarak sona erdirildi. 573 Sıra No.lu Tebliğ ile 1.1.2025–31.12.2025 arasında vergiler dahil toplam tutarı <strong>3.000 TL\'yi aşan</strong> faturaların e-Arşiv olarak düzenlenmesi, 1.1.2026\'dan itibaren ise tutarına bakılmaksızın tüm faturaların e-Arşiv olması öngörüldü. 31.12.2025 tarihli Resmî Gazete\'de yayımlanan 589 Sıra No.lu Tebliğ bu takvimi işletme hesabı esasına göre defter tutanlar ile basit usul mükellefleri için bir yıl uzattı.</p>
<table>
<thead><tr><th>Defter türü</th><th>3.000 TL\'yi aşan faturalar</th><th>Tüm faturalar</th></tr></thead>
<tbody>
<tr><td>Bilanço esası</td><td>1.1.2025\'ten itibaren e-Arşiv</td><td>1.1.2026\'dan itibaren e-Arşiv</td></tr>
<tr><td>İşletme hesabı esası</td><td>1.1.2025\'ten itibaren e-Arşiv</td><td>1.1.2027\'den itibaren e-Arşiv</td></tr>
<tr><td>Basit usul</td><td>1.1.2025\'ten itibaren e-Arşiv</td><td>1.1.2027\'den itibaren e-Arşiv</td></tr>
</tbody>
</table>
<p>Aynı gün aynı kişiye düzenlenen faturalar birlikte değerlendirilir; toplamları 3.000 TL\'yi aşıyorsa hepsi e-Arşiv olmalıdır. e-Arşiv faturayı GİB\'in ücretsiz e-Belge Portalı (e-Arşiv Portal) üzerinden ya da özel entegratör aracılığıyla düzenleyebilirsiniz. Portal üzerinden fatura hazırlamak için sitedeki <a href="/araclar/e-arsiv-fatura">e-Arşiv Fatura</a> aracını kullanabilirsiniz.</p>

<h2>e-Fatura\'ya geçiş eşikleri</h2>
<p>e-Fatura zorunluluğu hesap dönemi brüt satış hasılatına (veya satışları ile gayrisafi iş hasılatına) bağlıdır. Eşik "ve üzeri" olarak tanımlanır: tam 3.000.000 TL hasılat zorunluluğu doğurur, 2.999.999 TL doğurmaz. Şartı sağladığınız yılı izleyen yılın 1 Temmuz tarihinden itibaren e-Fatura uygulamasına geçmeniz gerekir.</p>
<table>
<thead><tr><th>Hesap dönemi</th><th>Genel eşik</th><th>İnternet satışı, gayrimenkul ve motorlu taşıt işlemleri</th><th>Geçiş tarihi</th></tr></thead>
<tbody>
<tr><td>2018–2019</td><td>5 milyon TL</td><td>—</td><td>1.7.2020</td></tr>
<tr><td>2020</td><td>5 milyon TL</td><td>1 milyon TL</td><td>Genel: 1.7.2021; sektörel: 1.7.2022</td></tr>
<tr><td>2021</td><td>4 milyon TL</td><td>1 milyon TL</td><td>1.7.2022</td></tr>
<tr><td>2022 ve sonrası</td><td>3 milyon TL</td><td>500 bin TL</td><td>İzleyen yılın 1 Temmuzu</td></tr>
</tbody>
</table>
<p>Örnek: İşletme defteri tutan bir mükellefin 2025 brüt satış hasılatı 3.250.000 TL ise 1.7.2026\'dan itibaren e-Fatura ve e-Arşiv kullanması gerekir. Aynı mükellefin hasılatı 2.800.000 TL olsaydı e-Fatura zorunluluğu doğmazdı; ancak 1.1.2025\'ten itibaren 3.000 TL\'yi aşan faturalarını e-Arşiv düzenlemesi, 1.1.2027\'den itibaren de tüm faturalarını e-Arşiv olarak düzenlemesi gerekirdi. İnternetten satış yapan bir mükellefte 500 bin TL eşiği, internet satışı tutarına değil toplam brüt satış hasılatına uygulanır.</p>

<h2>Hasılat şartı aranmayan gruplar</h2>
<ul>
<li>E-ticaret aracı hizmet sağlayıcıları (pazaryeri işletmecileri), internette gayrimenkul ve motorlu taşıt ilanı yayımlayan sitelerin işleticileri ve internet reklamcılığı aracıları: yeni işe başlayanlar işe başlamadan itibaren 3 ay içinde e-Fatura ve e-Arşiv\'e geçer.</li>
<li>Belgeli otel işletmeleri: faaliyete başlanan ayı izleyen 4. ayın başına kadar.</li>
<li>ÖTV (I) sayılı liste malları nedeniyle EPDK lisansı alanlar ve ÖTV (III) sayılı liste mallarını imal, inşa veya ithal edenler: lisans ya da işlem ayını izleyen 4. ayın başına kadar.</li>
<li>5957 sayılı Kanun kapsamında sebze-meyve komisyoncu ve tüccarları: işe başlamadan itibaren 3 ay içinde.</li>
<li>SGK ile sözleşmeli sağlık hizmeti sunucuları, ilaç ve medikal malzeme tedarikçileri: Kuruma fatura düzenlemeye başlamadan önce.</li>
<li>EPDK şarj ağı işletmecileri ve bunların sertifikalandırdığı şarj istasyonu işletmecileri: faaliyete başlanan tarihte.</li>
</ul>
<p>e-Fatura uygulamasına dahil olan mükellefler aynı süre içinde e-Arşiv uygulamasına da geçer (IV.2.4.1). Bu durumda e-Fatura kullanıcısı alıcılara e-Fatura, diğer alıcılara e-Arşiv fatura düzenlenir. Uygulamaya bir kez dahil olduktan sonra hasılatın düşmesi çıkış nedeni değildir.</p>

<h2>Serbest meslek erbabı ve e-SMM</h2>
<p>Vergiden muaf olmayan serbest meslek erbabı serbest meslek makbuzlarını e-Serbest Meslek Makbuzu (e-SMM) olarak düzenler. 1.2.2020\'den önce faaliyette olanlar için zorunluluk 1.6.2020\'de başladı; sonradan işe başlayanlar başladıkları ayı izleyen 3. ayın sonuna kadar e-SMM\'ye geçer (509 IV.4.4 ve IV.4.5). Mart 2026\'da işe başlayan bir avukat için son gün 30.6.2026\'dır.</p>

<h2>Cezalar</h2>
<p>e-Belge olarak düzenlenmesi gerekirken kâğıt düzenlenen her fatura için, faturayı düzenleyen ile nihai tüketici dışındaki vergi mükellefi alıcı hakkında ayrı ayrı VUK 353. madde özel usulsüzlük cezası uygulanır. 588 Sıra No.lu VUK Genel Tebliğine göre 2026\'da belge başına ceza ilk tespitte 17.000 TL\'dir; sonraki tespitlerde 35.000, 53.000, 70.000 ve 87.000 TL, altıncı ve sonraki tespitlerde 170.000 TL olarak uygulanır. Bir takvim yılında her belge türü için toplam ceza 17.000.000 TL\'yi aşamaz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Araç girdiğiniz bilgilere göre çalışır; Gelir İdaresi riskli bulduğu mükelleflere yazılı bildirimle ciro ve sektörden bağımsız zorunluluk getirebilir.</li>
<li>Bölünme, birleşme, nev\'i değişikliği ya da ferdi işletmenin sermaye şirketine dönüşmesinde yeni şirket, tescili izleyen ayın başından itibaren en geç 3 ay içinde geçer. İşi bırakıp yeniden başlayan gerçek kişiler işe başladıkları tarihte geçer.</li>
<li>2018 öncesi dönemlere ait eski eşikler ve geçmişteki 5.000 TL / 30.000 TL e-Arşiv sınırları artık uygulanmaz.</li>
<li>Bilanço esasına göre defter tutan mükellefler için 1.1.2026\'dan beri kâğıt fatura düzenlenemez.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 232, 242 ve mükerrer 257; 509 Sıra No.lu VUK Genel Tebliği IV.1.4 ve IV.1.5 (e-Fatura), IV.2.4.1–IV.2.4.3 (e-Arşiv), IV.4.4 ve IV.4.5 (e-SMM); 573 Sıra No.lu Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2024/11/20241112.htm">RG 12.11.2024</a>) ve 589 Sıra No.lu Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">RG 31.12.2025, 33124 5. mükerrer</a>) ile yapılan değişiklikler; ceza tutarları için VUK md. 353 ve 588 Sıra No.lu VUK Genel Tebliği. Son kontrol tarihi: 22.11.2026.</p>',
    'gider-pusulasi-hesaplama' => '<h2>Gider pusulası nedir, ne zaman düzenlenir?</h2>
<p>Gider pusulası, Vergi Usul Kanunu\'nun 234. maddesine göre birinci ve ikinci sınıf tüccarlar, serbest meslek erbabı ve defter tutan çiftçiler tarafından, <strong>vergiden muaf esnafa</strong> yaptırılan işler ve onlardan satın alınan mallar ile vergi mükellefi olmayanlardan alınan mal ve hizmetler için düzenlenir. Belge iki nüsha düzenlenir, işi yapan veya malı satan tarafından imzalanır ve bir nüshası ona verilir. Satıcı fatura düzenleyemeyen biri olduğu için gider pusulası, alıcının fatura yerine geçen gider belgesidir.</p>
<p>Gelir Vergisi Kanunu\'nun 94. maddesinde sayılan kurumlar, şirketler ve gerçek usulde vergilendirilen tüccar ve serbest meslek erbabı, bu ödemeler sırasında <strong>gelir vergisi stopajı</strong> keser. Kesilen vergi, ödemenin yapıldığı ayı izleyen ayın 26\'sına kadar muhtasar ve prim hizmet beyannamesiyle beyan edilir.</p>

<h2>Stopaj oranları</h2>
<table>
<thead><tr><th>Alım türü</th><th>Oran</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Esnaf muafından hizmet alımı (mal ve hizmet bedeli ayrılamıyorsa da)</td><td>%10</td><td>GVK 94/13-d</td></tr>
<tr><td>Esnaf muafından mal alımı</td><td>%5</td><td>GVK 94/13-c</td></tr>
<tr><td>Esnaf muafından hurda mal alımı</td><td>%2</td><td>GVK 94/13-b</td></tr>
<tr><td>GVK 9/6 kapsamında evde üretilen emtia ve imal hizmeti</td><td>%2</td><td>GVK 94/13-a</td></tr>
<tr><td>Telif ödemesi (GVK 18)</td><td>%17</td><td>GVK 94/2-a</td></tr>
<tr><td>Çiftçiden hayvan ve hayvansal ürün (borsada tescilli / borsa dışı)</td><td>%1 / %2</td><td>GVK 94/11-a</td></tr>
<tr><td>Çiftçiden diğer zirai ürün (borsada tescilli / borsa dışı)</td><td>%2 / %4</td><td>GVK 94/11-b</td></tr>
<tr><td>Çiftçiden zirai hizmet (orman idaresine yönelik / diğer)</td><td>%2 / %4</td><td>GVK 94/11-c</td></tr>
</tbody>
</table>
<p>Oranlar 2009/14592 sayılı Bakanlar Kurulu Kararı ile belirlenmiştir; 2025\'teki 9707 sayılı Cumhurbaşkanı Kararı bu bentleri değiştirmemiştir. Çiftçilerden yapılan alımlarda düzenlenecek belge gider pusulası değil müstahsil makbuzudur (VUK md. 235); stopaj hesabı aynı şekilde yapılır.</p>

<h2>Formül</h2>
<ul>
<li>Brütten nete: <code>stopaj = brüt × oran</code>, <code>net = brüt − stopaj</code></li>
<li>Netten brüte: <code>brüt = net ÷ (1 − oran)</code></li>
</ul>
<p>Gider pusulasının toplamı her zaman brüt tutardır; gider olarak bu tutar kaydedilir, satıcıya net tutar ödenir ve stopaj vergi dairesine yatırılır.</p>

<h2>Örnek hesaplamalar</h2>
<ol>
<li><strong>Esnaf muafı tamirciye hizmet:</strong> Brüt 10.000 TL; stopaj 10.000 × %10 = 1.000 TL; tamirciye ödenecek net 9.000 TL.</li>
<li><strong>Hurda alımı, netten brüte:</strong> Satıcının eline 49.000 TL geçmesi isteniyor. Brüt 49.000 ÷ 0,98 = 50.000 TL; stopaj 1.000 TL.</li>
<li><strong>Esnaf muafından mal:</strong> Brüt 8.000 TL; stopaj 8.000 × %5 = 400 TL; net 7.600 TL.</li>
<li><strong>Çiftçiden borsa dışı buğday:</strong> Brüt 100.000 TL; stopaj 100.000 × %4 = 4.000 TL; çiftçiye ödenecek 96.000 TL. Belge müstahsil makbuzudur; ürün ticaret borsasında tescil ettirilseydi oran %2 olurdu.</li>
<li><strong>Telif ödemesi, netten brüte:</strong> Yazara net 8.300 TL ödenecekse brüt 8.300 ÷ 0,83 = 10.000 TL, stopaj 1.700 TL\'dir.</li>
</ol>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Satıcı vergi mükellefiyse fatura veya serbest meslek makbuzu düzenlemesi gerekir; gider pusulası bunun yerine kullanılmaz. Serbest meslek ödemeleri için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">serbest meslek makbuzu hesaplama</a> aracını kullanın.</li>
<li>Esnaf muaflığından yararlanan kişinin muafiyet belgesinin fotokopisini gider pusulasına eklemek ve belgede kimlik bilgilerine yer vermek ispat bakımından önemlidir.</li>
<li>Mükellef olmayan bir kişiden kullanılmış kişisel eşya (zati eşya) alınmasında stopaj yapılmaz; gider pusulası yine düzenlenir. Bu durumda "Diğer" seçeneğinde oranı 0 girin.</li>
<li>Gider pusulasında KDV gösterilmez. Gider pusulasının satıcıya verilen nüshası damga vergisinden istisnadır (488 sayılı Kanun (2) sayılı tablo IV-14); müstahsil makbuzunun müstahsile verilen nüshası da IV-13 uyarınca istisnadır.</li>
<li>Ücret niteliğindeki ödemeler (işçiye yapılan ödemeler) gider pusulasıyla değil bordroyla belgelendirilir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 234 ve 235; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 9, 18 ve 94; 2009/14592 sayılı Bakanlar Kurulu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2009/02/20090203.htm">Resmî Gazete 03.02.2009, 27130</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo IV-13 ve IV-14. Son kontrol tarihi: 23.11.2026.</p>',
    'mustahsil-makbuzu-hesaplama' => '<h2>Müstahsil makbuzu hangi kesintileri içerir?</h2>
<p>Müstahsil makbuzu, Vergi Usul Kanunu\'nun 235. maddesine göre birinci sınıf tüccarlar, kooperatifler, defter tutan çiftçiler ve kamu idareleri gibi alıcıların, <strong>vergiden muaf çiftçilerden</strong> satın aldıkları zirai ürünler ve aldıkları zirai hizmetler için düzenlediği belgedir. Makbuz iki nüsha düzenlenir, bir nüshası çiftçiye verilir; bugün büyük ölçüde e-Müstahsil Makbuzu olarak elektronik ortamda düzenlenmektedir. Çiftçi KDV mükellefi olmadığından makbuzda KDV gösterilmez.</p>
<p>Makbuzun toplamı ürün bedelidir (brüt). Çiftçiye ödenecek tutara ulaşmak için bu bedelden en fazla üç kalem düşülebilir:</p>
<ol>
<li><strong>Gelir vergisi stopajı</strong> (GVK md. 94/11): ürünün türüne ve ticaret borsasında tescil edilip edilmediğine göre %1 ile %4 arası.</li>
<li><strong>SGK prim kesintisi</strong>: 5510 sayılı Kanun\'un 4/1-b kapsamında tarımsal faaliyet nedeniyle sigortalı olan çiftçinin prim borcu varsa, alıcı brüt satış tutarının <strong>%2\'sini</strong>, borç tutarını geçmemek üzere keser.</li>
<li><strong>Borsa tescil ücreti</strong> (5174 sayılı Kanun): ürün ticaret borsasında tescil ettiriliyorsa borsanın tarifesindeki ücret; oran borsaya ve ürüne göre değiştiği için araçta binde olarak siz girersiniz.</li>
</ol>

<h2>Stopaj oranları</h2>
<table>
<thead><tr><th>Ürün veya hizmet</th><th>Borsada tescilli</th><th>Borsa dışı</th></tr></thead>
<tbody>
<tr><td>Hayvan ve hayvansal ürünler</td><td>%1</td><td>%2</td></tr>
<tr><td>Diğer zirai ürünler (hububat, sebze, meyve vb.)</td><td>%2</td><td>%4</td></tr>
<tr><td>Zirai hizmetler (orman idaresine yönelik / diğer)</td><td colspan="2">%2 / %4</td></tr>
</tbody>
</table>
<p>Oranlar 2009/14592 sayılı Bakanlar Kurulu Kararı\'ndan gelir ve <a href="/araclar/gider-pusulasi-hesaplama">gider pusulası hesaplama</a> aracıyla aynı parametreden okunur. Ürünü borsada tescil ettirmek stopajı yarıya indirir; buna karşılık tescil ücreti doğar. Bu araç iki etkiyi birlikte gösterir.</p>

<h2>SGK kesintisi ne zaman yapılır?</h2>
<p>Kesinti, "Tarımsal Faaliyette Bulunanların Prim Borçlarının Sattıkları Tarımsal Ürün Bedellerinden Kesinti Yapılmak Suretiyle Tahsil Edilmesine Dair Tebliğ" ile düzenlenmiştir (Resmî Gazete 01.03.2013, 28574). Buna göre:</p>
<ul>
<li>Kesinti yalnızca <strong>prim borcu bulunan</strong> çiftçiden yapılır ve borç tutarını aşamaz. Borcu olmayan, borcunu yapılandırmış ya da SGK\'dan aldığı Kesinti Muafiyet Belgesi\'ni ibraz eden çiftçiden kesinti yapılmaz.</li>
<li>Matrah, ürünün <strong>brüt satış tutarıdır</strong>; stopaj düşülmeden hesaplanır.</li>
<li>Avans ve mahsuben yapılan ödemelerde kesinti yapılmaz; hesap kapatılırken ürün bedelinin tamamı üzerinden kesilir.</li>
<li>Kesinti, kesinti bildirim listesiyle bildirilir ve kesintinin yapıldığı ayı izleyen ayın sonuna kadar SGK hesabına yatırılır.</li>
<li>Lisanslı depo ürün senedi satışlarında, tebliğin geçici 3. maddesi uyarınca 31.12.2028\'e kadar kesinti uygulanmaz.</li>
</ul>

<h2>Formül</h2>
<ul>
<li>Brütten nete: <code>net = brüt − brüt × stopaj − min(brüt × %2, prim borcu) − brüt × borsa binde</code> (tescil ücreti çiftçiden kesiliyorsa)</li>
<li>Netten brüte: <code>brüt = net ÷ (1 − stopaj − %2 − borsa)</code>; SGK kesintisi borçla sınırlanıyorsa <code>brüt = (net + borç) ÷ (1 − stopaj − borsa)</code></li>
</ul>

<h2>Örnek hesaplamalar</h2>
<ol>
<li><strong>Borsada tescilli buğday:</strong> Ürün bedeli 250.000 TL, çiftçinin prim borcu var, tescil ücreti binde 2 ve çiftçiden kesiliyor. Stopaj 250.000 × %2 = 5.000 TL, SGK kesintisi 250.000 × %2 = 5.000 TL, tescil ücreti 500 TL; çiftçiye ödenecek 239.500 TL.</li>
<li><strong>Aynı ürün borsa dışında:</strong> Stopaj %4 ile 10.000 TL, SGK 5.000 TL, tescil ücreti yok; net 235.000 TL. Tescil, çiftçinin eline 4.500 TL fazla geçmesini sağlıyor.</li>
<li><strong>Borçla sınırlı SGK kesintisi:</strong> Borsa dışı canlı hayvan, 80.000 TL. Stopaj %2 ile 1.600 TL. %2 SGK kesintisi 1.600 TL ederdi, ancak prim borcu 1.000 TL olduğundan 1.000 TL kesilir; net 77.400 TL.</li>
<li><strong>Netten brüte:</strong> Borsa dışı üründe çiftçinin eline 96.000 TL geçmesi isteniyor. SGK kesintisi yoksa brüt 96.000 ÷ 0,96 = 100.000 TL; prim borcu varsa brüt 96.000 ÷ 0,94 = 102.127,66 TL (stopaj 4.085,11 TL, SGK 2.042,55 TL).</li>
</ol>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Müstahsil makbuzu vergiden muaf çiftçiden yapılan alımlar içindir; zirai kazancı nedeniyle defter tutan çiftçi kendi faturasını düzenler. Stopaj ve SGK kesintisinin bu durumda nasıl uygulanacağını faturanın içeriğine göre ayrıca değerlendirin.</li>
<li>Esnaf muafından veya mükellef olmayan kişiden yapılan zirai olmayan alımlar müstahsil makbuzuyla değil, gider pusulasıyla belgelendirilir.</li>
<li>Müstahsil makbuzunun çiftçiye verilen nüshası damga vergisinden istisnadır (488 sayılı Kanun (2) sayılı tablo IV-13).</li>
<li>Borsa tescil ücretinin oranı ve kimin ödeyeceği borsanın tarifesine ve taraflar arasındaki anlaşmaya bağlıdır; ilgili borsanın güncel tarifesini kontrol edin.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 235; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 94/11; 2009/14592 sayılı Bakanlar Kurulu Kararı; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 4/1-b ve 88; Tarımsal Ürün Bedellerinden Kesinti Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2013/03/20130301.htm">RG 01.03.2013, 28574</a>; geçici 3. madde <a href="https://www.resmigazete.gov.tr/eskiler/2024/04/20240405.htm">RG 05.04.2024, 32511</a> ile değişik); 5174 sayılı Türkiye Odalar ve Borsalar Birliği ile Odalar ve Borsalar Kanunu. Son kontrol tarihi: 23.11.2026.</p>',
    'proforma-fatura' => '<h2>Proforma fatura nedir, ne işe yarar?</h2>
<p>Proforma fatura, satış gerçekleşmeden önce alıcıya verilen ve malın veya hizmetin cinsini, miktarını, birim fiyatını, iskontosunu, vergisini ve teklifin geçerlilik süresini gösteren bir <strong>teklif belgesidir</strong>. Alıcı bu belgeyle bütçe onayı alır, ön ödeme ya da avans gönderir, ithalatta akreditif açtırır veya kredi başvurusuna ekler. Satıcı açısından ise fiyatın ve koşulların yazılı hâle gelmesini sağlar.</p>
<p>Proforma fatura, Vergi Usul Kanunu\'nun 229. maddesinde tanımlanan fatura değildir. Bu nedenle satışı belgelemez, alıcı bu belgeye dayanarak KDV indirimi yapamaz ve gider kaydı oluşturamaz. Mal teslim edildiğinde veya hizmet yapıldığında, VUK md. 231/5 uyarınca en geç yedi gün içinde fatura (e-Fatura ya da e-Arşiv fatura) düzenlenmesi gerekir. Kendi başına vergiyi doğuran olay da sayılmaz; KDV\'de vergiyi doğuran olay teslim, hizmetin yapılması veya bunlardan önce fatura ya da benzeri belge düzenlenmesidir (KDV Kanunu md. 10).</p>

<h2>Araç nasıl hesaplar?</h2>
<ol>
<li><strong>Satır tutarı</strong> = miktar × birim fiyat (KDV hariç)</li>
<li><strong>İskonto</strong> = satır tutarı × iskonto oranı</li>
<li><strong>Net tutar (KDV matrahı)</strong> = satır tutarı − iskonto</li>
<li><strong>KDV</strong> = net tutar × KDV oranı</li>
<li><strong>Genel toplam</strong> = tüm net tutarlar + tüm KDV tutarları</li>
</ol>
<p>Her satırdaki tutar, iskonto ve KDV kuruşa yuvarlanır; alt toplamlar yuvarlanmış satır tutarlarının toplamıdır. Böylece basılan belgede satırları toplayan kişi alt toplamla aynı sonuca ulaşır. KDV dökümü oran bazında verilir: %1, %10 ve %20 oranlı kalemlerin matrahı ve KDV\'si ayrı satırlarda görünür. KDV\'den istisna bir teslim için %0 seçilebilir; bu durumda istisna gerekçesini notlar alanına yazmanız yerinde olur.</p>

<h2>Örnek hesaplama</h2>
<table>
<thead><tr><th>Kalem</th><th>Miktar × birim fiyat</th><th>İskonto</th><th>Net</th><th>KDV</th></tr></thead>
<tbody>
<tr><td>Ofis koltuğu</td><td>4 × 3.750,00 = 15.000,00</td><td>%10 → 1.500,00</td><td>13.500,00</td><td>%20 → 2.700,00</td></tr>
<tr><td>Kurulum hizmeti</td><td>1 × 2.000,00 = 2.000,00</td><td>—</td><td>2.000,00</td><td>%20 → 400,00</td></tr>
<tr><td>Sarf malzemesi</td><td>12 × 87,45 = 1.049,40</td><td>%5 → 52,47</td><td>996,93</td><td>%10 → 99,69</td></tr>
</tbody>
</table>
<p>Ara toplam 18.049,40 TL, toplam iskonto 1.552,47 TL ve KDV matrahı 16.496,93 TL olur. KDV dökümünde %10 oranlı matrah 996,93 TL için 99,69 TL, %20 oranlı matrah 15.500,00 TL için 3.100,00 TL KDV görünür; toplam KDV 3.199,69 TL\'dir. Genel toplam 19.696,62 TL, yazıyla "Yalnız on dokuz bin altı yüz doksan altı Türk lirası altmış iki kuruş" olarak belgeye yazılır.</p>

<h2>Belgede neler yer almalı?</h2>
<ul>
<li>Satıcının ve alıcının unvanı, adresi, vergi dairesi ve vergi kimlik numarası</li>
<li>Belge numarası, düzenleme tarihi ve teklifin geçerli olduğu son gün</li>
<li>Kalemlerin açıklaması, miktarı, birimi, birim fiyatı, iskontosu ve KDV oranı</li>
<li>Ödeme şekli, teslim süresi ve yeri, döviz cinsinden tekliflerde kur ve fiyat koşulu</li>
<li>Belgenin proforma olduğu ve fatura yerine geçmediği ibaresi (araç bunu otomatik ekler)</li>
</ul>
<p>Döviz cinsinden teklif hazırlarken para birimini USD, EUR veya GBP seçebilirsiniz; tutar o para biriminin adıyla yazıya çevrilir. Satış gerçekleştiğinde düzenlenecek faturada döviz tutarının Türk lirası karşılığı da gösterilir; kur farkı doğarsa <a href="/araclar/kur-farki-hesaplama">Kur Farkı</a> aracından yararlanabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Proforma fatura üzerinden avans alınırsa bu tahsilat fatura düzenleme yükümlülüğünü ortadan kaldırmaz; teslim veya hizmet tamamlandığında fatura düzenlenir.</li>
<li>Teklifin geçerlilik süresi dolduktan sonra fiyat değişebilir; süre belgeye yazıldığında taraflar için açık bir sınır oluşur.</li>
<li>Gümrük işlemlerinde veya akreditifte istenen proforma faturada mal tanımı ve teslim şekli, sonraki ticari fatura ile tutarlı olmalıdır.</li>
<li>Girdiğiniz bilgiler kaydedilmez. Sayfayı yenilediğinizde veya kapattığınızda form temizlenir; belgeyi PDF olarak saklamak için "Yazdır / PDF" düğmesinden "PDF olarak kaydet" hedefini seçin.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 229 (fatura tanımı), md. 230 (faturada bulunması gereken bilgiler) ve md. 231 (fatura düzenleme süresi); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 10 (vergiyi doğuran olay) ve md. 28 ile ilgili Cumhurbaşkanı Kararları (KDV oranları). Proforma fatura bu düzenlemelerde tanımlı bir vergi belgesi değildir; ticari teamülde teklif belgesi olarak kullanılır. Son kontrol: 24.11.2026.</p>',
    'fatura-iptal-suresi' => '<h2>Hangi süreler hesaplanır?</h2>
<p>Hatalı bir faturayı düzeltmenin yolu, faturanın türüne ve aradan geçen süreye göre değişir. Araç dört süreyi birlikte gösterir:</p>
<table>
<thead><tr><th>Süre</th><th>Uzunluk</th><th>Başlangıç</th><th>Tatilde uzar mı?</th></tr></thead>
<tbody>
<tr><td>e-Arşiv fatura / e-SMM iptal talebi</td><td>8 gün</td><td>Alıcıya iletildiği tarih</td><td>Hayır (GİB sistemi)</td></tr>
<tr><td>e-Fatura iptal talebi (temel senaryo) veya ret yanıtı (ticari senaryo)</td><td>8 gün</td><td>Alıcıya iletildiği tarih</td><td>Hayır (GİB sistemi)</td></tr>
<tr><td>Fatura içeriğine itiraz (TTK md. 21/2)</td><td>8 gün</td><td>Faturanın alındığı tarih</td><td>TBK md. 93\'e göre uzayabilir</td></tr>
<tr><td>İtiraz talebinin kabulü (Ba-Bs etkisi)</td><td>İzleyen ayın 15\'i</td><td>Faturanın ait olduğu ay</td><td>Hayır</td></tr>
<tr><td>Fatura düzenleme (VUK md. 231/5)</td><td>7 gün</td><td>Teslim veya hizmet tarihi</td><td>Araç uzatmaz</td></tr>
</tbody>
</table>
<p>GİB\'in Ocak 2025 tarihli e-Arşiv ve e-Fatura iptal, ihtar/itiraz bildirim kılavuzlarına göre iptal işlemlerinde 8 günlük süre e-belgenin alıcıya iletilme tarihinden itibaren başlar ve iptal her durumda bu süre içinde yapılmalıdır; 8 günü aşan sürelerde sistem talep oluşturmaya ya da talebi onaylamaya izin vermez. Uygulamada sıkça dile getirilen "7 gün" ifadesi iptal süresi değil, VUK md. 231/5\'teki fatura düzenleme süresidir.</p>

<h2>Gün nasıl sayılır?</h2>
<p>Süre "aldığı tarihten itibaren sekiz gün" olarak tanımlandığından faturanın alındığı gün sayılmaz; son gün, alındığı tarihe 8 takvim günü eklenerek bulunur. VUK md. 231/5\'te de teslim günü sayılmaz: İstanbul Vergi Dairesi Başkanlığının 17.02.2020 tarihli ve 11395140-105[VUK-1-22879]-177270 sayılı özelgesinde 31 Ocak\'ta sevk edilen mal için son günün 7 Şubat olduğu belirtilmiştir. Hafta sonları ve resmî tatiller süreye dahildir.</p>
<p>TTK md. 21/2\'deki itiraz süresinin son günü resmî tatile rastlarsa Türk Borçlar Kanunu md. 93 uyarınca süre tatili izleyen ilk güne geçebilir. Araç bu durumda uzamış tarihi ayrıca gösterir, ancak ana sonuç olarak asıl son günü verir. GİB sistemindeki iptal ve ret işlemleri takvim günüyle yürür ve tatil nedeniyle uzamaz.</p>

<h2>Örnek hesaplama</h2>
<p>20 Kasım 2026 Cuma günü e-posta ile iletilen, Kasım ayına ait bir e-Arşiv faturada mal 16 Kasım 2026\'da teslim edilmiş olsun:</p>
<ul>
<li><strong>İptal talebi:</strong> 20 Kasım + 8 gün = <strong>28 Kasım 2026 Cumartesi</strong>. Sistem süresi olduğundan uzamaz. 24 Kasım\'da kontrol edildiğinde 4 gün kalmıştır.</li>
<li><strong>TTK itirazı:</strong> Asıl son gün yine 28 Kasım 2026 Cumartesidir. TBK md. 93 son günü "kanunlarda tatil olarak kabul edilen" güne rastlayan süreleri uzatır; Cumartesinin bu anlamda tatil sayılıp sayılmadığı tartışmalıdır. Cumartesi tatil sayılırsa süre 30 Kasım 2026 Pazartesi gününe geçer. Hak kaybı riskine karşı itirazı 28 Kasım\'a kadar yapmak güvenlidir.</li>
<li><strong>Ba-Bs etkisi:</strong> Fatura Kasım ayına ait olduğundan itiraz talebinin satıcı tarafından en geç <strong>15 Aralık 2026</strong> sonuna kadar kabul edilmesi gerekir.</li>
<li><strong>Düzenleme süresi:</strong> 16 Kasım + 7 gün = 23 Kasım 2026. Fatura 20 Kasım\'da düzenlendiği için süre içindedir; araç bu kalemi "Fatura süresinde düzenlenmiş" olarak gösterir.</li>
</ul>

<h2>Süre geçtiyse ne yapılır?</h2>
<ul>
<li>8 günlük iptal süresi geçen e-Arşiv faturada alıcı mükellefse genellikle iade faturası düzenler; alıcı nihai tüketiciyse satıcı iadeyi gider pusulası veya iade belgesiyle belgeleyebilir.</li>
<li>Ticari senaryoda süresinde ret yanıtı verilmeyen e-Fatura kabul edilmiş sayılır; mal iade edilecekse alıcı iade faturası düzenler.</li>
<li>Harici yollarla (noter, taahhütlü mektup, telgraf, KEP) yapılan itiraz, Ba-Bs formlarının doğru oluşması için GİB portalında ayrıca bildirilmelidir.</li>
<li>VUK md. 231/5 süresini aşan fatura düzenlenmemiş sayılır; VUK md. 353 uyarınca özel usulsüzlük cezası söz konusu olabilir. Ceza tutarını <a href="/araclar/vergi-cezasi-hesaplama">Vergi Cezası</a> aracından inceleyebilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 18/3 ve 21/2; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6098&amp;MevzuatTur=1&amp;MevzuatTertip=5">6098 sayılı Türk Borçlar Kanunu</a> md. 93; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 231/5 ve 353; 509 Sıra No.lu VUK Genel Tebliği; GİB e-Arşiv Uygulamaları İptal, İhtar/İtiraz Bildirim Kılavuzu (sürüm 1.1) ve e-Fatura Uygulaması İptal, İhtar/İtiraz Bildirim Kılavuzu (sürüm 1.2), Ocak 2025 (https://ebelge.gib.gov.tr/dosyalar/kilavuzlar/e-Arsiv_Uygulamalari_Iptal_Ihtar_Itiraz_Bildirim_Kilavuzu_V.1.1.pdf ve https://ebelge.gib.gov.tr/dosyalar/kilavuzlar/e-Fatura_Iptal_Ihtar_Itiraz_Bildirim_Kilavuzu_V_1.2.pdf). Resmî tatiller <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Kanun</a>\'a göre; dinî bayram tarihleri Diyanet takviminden alınır. Son kontrol: 24.11.2026.</p>',
    'amortisman-hesaplama' => '<h2>Amortisman nasıl hesaplanır?</h2>
<p>Amortisman, işletmede bir yıldan fazla kullanılan ve yıpranmaya, aşınmaya ya da değer kaybına uğrayan iktisadi kıymetlerin maliyetinin, faydalı ömrü boyunca gidere dönüştürülmesidir. Vergi Usul Kanunu\'na göre amortisman süresi kıymetin aktife girdiği yıldan başlar ve her yıl için ayrılacak tutar, Hazine ve Maliye Bakanlığınca ilan edilen amortisman listesindeki faydalı ömre göre belirlenir. Hesaplama için üç bilgi yeterlidir: <strong>maliyet bedeli</strong>, <strong>faydalı ömür</strong> ve <strong>yöntem</strong>.</p>
<p>Maliyet bedeline alış bedeli ile birlikte nakliye, montaj ve kurulum gibi kıymetin kullanıma hazır hale gelmesi için katlanılan giderler dahildir. İndirim konusu yapılan KDV maliyete eklenmez.</p>

<h2>Faydalı ömür nasıl belirlenir?</h2>
<p>Faydalı ömür ve normal amortisman oranı, VUK md. 315\'in verdiği yetkiyle Hazine ve Maliye Bakanlığınca ilan edilen <strong>Amortismana Tabi İktisadi Kıymetler Listesi</strong>nden alınır. Liste 333 Sıra No.lu VUK Genel Tebliği ekindedir ve sonraki tebliğlerle (339, 365, 389, 399, 406, 418, 439, 458, 506 ve 576 Sıra No.) değiştirilmiştir. Listede genel sınıflar (1–6: binalar, tesisler, demirbaşlar, bilgi sistemleri, büro makineleri, taşıtlar) her mükellefe uygulanır; 7 ve sonraki sınıflar belirli sektörlerde kullanılan kıymetlere aittir. Sektöre özgü bir satır varsa önce o dikkate alınır.</p>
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
<p>Listede oranlar 100 / faydalı ömür olarak iki ondalığa kesilerek yazılır (15 yıl için %6,66). Araç yıllık tutarı 1 / faydalı ömür ile hesaplar; toplam her durumda maliyet bedeline eşittir. Kira süresi belli olan özel maliyetlerde süre kira süresidir (VUK md. 327); bu durumda türü seçmeden süreyi yazın. Film ve kasetler (44.9) gibi yıllara göre farklı oranla itfa edilen satırlar eşit oranlı hesaba uymadığı için seçilemez. Listede bulunmayan kıymetler için oran, mükellefin başvurusu üzerine Bakanlıkça belirlenir. Listenin kaynağı ve son kontrol tarihi: Gelir İdaresi Başkanlığının değişiklikler işlenmiş amortisman listesi ve Resmî Gazete\'de yayımlanan değişiklik tebliğleri, 22.11.2026.</p>

<h2>Formül</h2>
<ul>
<li><strong>Normal amortisman oranı</strong> = 1 / faydalı ömür. Yıllık amortisman = maliyet bedeli × oran. Her yıl aynı tutar ayrılır.</li>
<li><strong>Azalan bakiyeler oranı</strong> = normal oranın 2 katı, ancak en fazla <code>%50</code>. Yıllık amortisman = önceki yıllarda ayrılan amortisman düşüldükten sonra kalan değer × oran. Faydalı ömrün son yılında kalan değerin tamamı amortisman olarak ayrılır.</li>
<li><strong>Kıst amortisman (binek otomobil)</strong>: İlk yıl amortismanı = o yöntemle bulunan yıllık tutar × (kalan ay / 12). Kalan ay, edinim ayı dahil yıl sonuna kadar olan ay sayısıdır; ay kesri tam ay sayılır. İlk yıl ayrılamayan kısım, VUK md. 320 uyarınca itfa süresinin son yılında, yani faydalı ömrün son yılında o yılın amortismanına eklenerek gider yazılır; tablo uzamaz. Araç kıstı normal ve azalan bakiyeler yöntemlerinin ikisinde de uygular.</li>
</ul>
<p>Araç her yılın tutarını kuruşa yuvarlar; yuvarlamadan doğan fark son yıla eklenir. Böylece toplam amortisman her zaman maliyet bedeline eşit olur ve son yılın net değeri sıfırdır.</p>

<h2>Örnek hesaplama</h2>
<p>2026 yılında 500.000 TL\'ye alınan ve faydalı ömrü 5 yıl olan bir makine için normal oran %20, azalan bakiyeler oranı %40\'tır.</p>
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
<p>Azalan bakiyelerde 2030 yılında oran uygulanmaz; kalan 64.800 TL\'nin tamamı amortisman olarak ayrılır.</p>
<p><strong>Kıst amortisman örneği:</strong> Eylül 2026\'da 1.200.000 TL\'ye alınan, faydalı ömrü 5 yıl olan binek otomobilin yıllık normal amortismanı 240.000 TL\'dir. Eylül dahil yıl sonuna 4 ay kaldığından 2026\'da 240.000 × 4 / 12 = <strong>80.000 TL</strong> ayrılır. 2027–2029 yıllarında her yıl 240.000 TL ayrılır. Faydalı ömrün son yılı olan 2030\'da o yılın 240.000 TL\'sine ilk yıl ayrılamayan 160.000 TL eklenir ve <strong>400.000 TL</strong> gider yazılır. Toplam 1.200.000 TL\'dir. Gelir İdaresinin binek otomobil rehberindeki örnek de aynı yöntemi izler (kaynak ve kontrol tarihi 22.11.2026: GİB, Binek Otomobillerin Giderleri ve Amortismanlarının Vergi Matrahından İndirilmesi, Temmuz 2025, Örnek 9).</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Normal amortisman usulüyle başlanan bir kıymette azalan bakiyeler usulüne dönülemez; azalan bakiyelerden normal usule ise geçilebilir ve bu durum beyannamede ya da eki bilançoda belirtilir (VUK mükerrer md. 320). Azalan bakiyeler yöntemini yalnızca bilanço esasına göre defter tutan mükellefler kullanabilir (VUK mükerrer md. 315).</li>
<li>Faydalı ömür kıymetin türüne göre amortisman listesinden alınır. Mükellef, listedeki süreden kısa olmamak, listedeki sürenin iki katını ve 50 yılı aşmamak üzere daha uzun bir süre seçebilir; bu tercih kıymetin envantere alındığı geçici vergi dönemi sonunda yapılır ve sonra değiştirilemez (VUK md. 320/4). Yanlış ömür, her yılın gider tutarını değiştirir.</li>
<li>Binek otomobiller dışındaki kıymetlerde yıllık esasta ay kesri yoktur: yılın hangi ayında aktife girerse girsin o yıl için tam yıllık amortisman ayrılır. Dileyen mükellefler yeni aktife alınan kıymetler için kullanıma hazır oldukları tarihten başlayarak gün esasına göre amortisman ayırabilir (VUK md. 320/3); bu araç gün esasını hesaplamaz.</li>
<li>Binek otomobillerde ayrıca gider kısıtlaması vardır: 2026 yılında edinilen binek otomobillerde ÖTV ve KDV hariç ilk edinim bedelinin 1.380.000 TL\'yi, bu vergiler maliyete eklenmişse ya da araç ikinci el alınmışsa amortismana tabi tutarın 2.600.000 TL\'yi aşan kısmına ait amortisman gider yazılamaz (332 Seri No.lu Gelir Vergisi Genel Tebliği; kaynak ve kontrol tarihi 22.11.2026: GİB e-Defter binek araç amortisman kılavuzu). Bu araç kısıtlamayı uygulamaz; sınırı aşan bedellerde maliyet olarak kabul edilen tutarı girin.</li>
<li>2026 yılında değeri 12.000 TL\'yi aşmayan peştamallıklar ile alet, edevat, mefruşat ve demirbaşlar amortismana tabi tutulmadan doğrudan gider yazılabilir; iktisadi ve teknik bütünlük arz edenlerde sınır topluca dikkate alınır (VUK md. 313, 588 Sıra No.lu VUK Genel Tebliği; kaynak ve kontrol tarihi 22.11.2026: mevzuat.gov.tr). Sınır her yıl yeniden değerleme oranıyla güncellenir.</li>
<li>Amortismanda süre, aktifleştirme yılından itibaren işler. Her yılın amortismanı ancak o yılın değerlemesinde dikkate alınabilir; bir yıl ayrılmayan amortisman sonraki yıllarda telafi edilemez ve bu nedenle amortisman süresi uzatılamaz (VUK md. 320).</li>
</ul>

<p>Binek otomobillerde gider yazılabilecek amortisman sınırı için <a href="/araclar/binek-oto-gider-kisitlamasi-hesaplama">binek oto gider kısıtlaması hesaplama</a>, enflasyon düzeltmesinde kullanılan katsayı için <a href="/araclar/enflasyon-duzeltmesi-katsayisi">enflasyon düzeltmesi katsayısı</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 313 (amortisman mevzuu ve doğrudan gider yazma), md. 315 (normal amortisman ve oranların ilanı), mükerrer md. 315 (azalan bakiyeler usulü), md. 318 (amortisman nispetlerinin itibar tarihi), md. 320 (amortisman süresi, binek otomobillerinde kıst amortisman, gün esası ve faydalı ömür tercihi), mükerrer md. 320 (amortisman usulünü seçme ve değiştirme); 333 Sıra No.lu VUK Genel Tebliği ve onu değiştiren 339, 365, 389, 399, 406, 418, 439, 458, 506 ve 576 Sıra No.lu VUK Genel Tebliğleri (amortisman listesi ve faydalı ömürler); md. 327 (özel maliyetlerde kira süresi); 588 Sıra No.lu VUK Genel Tebliği (2026 doğrudan gider yazma sınırı); 332 Seri No.lu Gelir Vergisi Genel Tebliği (2026 binek otomobil sınırları). Kanun metni kaynağı: mevzuat.gov.tr, son kontrol 22.11.2026.</p>',
    'doviz-degerleme-hesaplama' => '<h2>Dönem sonu döviz değerlemesi nasıl yapılır?</h2>
<p>Bilanço esasına göre defter tutan işletmeler, dönem sonunda (ve geçici vergi dönemlerinin sonunda) elindeki yabancı paraları ve döviz cinsinden alacak ve borçlarını Vergi Usul Kanunu md. 280\'e göre değerler. Yabancı paralar borsa rayiciyle değerlenir; borsada rayiç oluşmamışsa Hazine ve Maliye Bakanlığınca belirlenen kur esas alınır. Yabancı paralarla olan borçlar da aynı esasla değerlenir (VUK md. 285). Değerleme gününde TL karşılığı ile defterdeki kayıtlı değer arasındaki fark kambiyo kârı ya da zararıdır.</p>
<p>Bakanlık, takvim yılı sonu değerlemesinde kullanılacak kurları her yıl Vergi Usul Kanunu Genel Tebliğiyle ilan eder. 31.12.2025 değerlemesi için 590 Sıra No.lu Tebliğ (Resmî Gazete 24.01.2026, sayı 33147) yayımlanmıştır. Tebliğin 3. maddesine göre yıl sonu değerlemesinde <strong>tebliğ ekindeki listede gösterilen kurlar</strong> uygulanır; listede her döviz için tek kur vardır (2025 için TCMB döviz alış kuru, ör. ABD doları 42,8623 TL) ve kasadaki nakit döviz dahil tüm kalemlere bu kur uygulanır. Bakanlıkça kur ilan edilmeyen değerleme günlerinde (ör. geçici vergi dönem sonları) tebliğin 4. maddesi uyarınca Türkiye Cumhuriyet Merkez Bankasının ilan ettiği kurlar esas alınır: <strong>efektif cinsinden yabancı paralar için efektif alış kuru</strong> (efektif alış kuru yoksa döviz alış kuru), <strong>döviz cinsinden yabancı paralar için döviz alış kuru</strong>. Kuru her satıra siz girebilir ya da aşağıdaki "TCMB kurlarını doldur" seçeneğiyle değerleme gününe göre doldurabilirsiniz.</p>

<h2>TCMB kurlarını değerleme gününe göre doldurma</h2>
<p>"TCMB kurlarını değerleme gününe göre doldur" düğmesi, tutarı ya da kayıtlı değeri girilmiş satırların değerleme kurunu Türkiye Cumhuriyet Merkez Bankasının kurlarıyla doldurur. Değerleme günü 31 Aralık ise tebliğ listesindeki tek kur (TCMB döviz alış) kasa dahil tüm satırlara yazılır. Diğer günlerde kasa (efektif) satırında efektif alış kuru (yoksa döviz alış), banka, alacak, borç ve kredi satırlarında döviz alış kuru kullanılır. "Diğer" dövizin kurunu elle girersiniz.</p>
<p>Kullanılan kur, değerleme günü <strong>geçerli</strong> olan kurdur: TCMB kurları her iş günü saat 15.30 civarında ilan edilir ve ertesi gün Resmî Gazete\'de yayımlanır; bu yüzden 31 Aralık günü geçerli kur, önceki iş günü (genellikle 30 Aralık) ilan edilen kurdur. Örneğin 590 Sıra No.lu Tebliğdeki 31.12.2025 kurları (ABD doları 42,8623, avro 50,4532) TCMB\'nin 30.12.2025 tarihli dosyasıyla aynıdır. Değerleme günü hafta sonu ya da tatile denk gelirse son iş günü ilan edilen kur kullanılır. Kurlar sunucumuzda TCMB\'nin tarihli kur dosyasından alınır; alınamazsa satırlara dokunulmaz ve uyarı gösterilir. Bakanlık yıl sonu kurlarını tebliğle ilan ettiğinde tebliğdeki kurları esas alın; tutarsızlık görürseniz kuru elle düzeltebilirsiniz.</p>
<p>Belirli bir günün TCMB kurlarını görmek ya da tutarı başka bir dövize çevirmek için <a href="/araclar/doviz-cevirici">döviz çevirici</a> aracını kullanabilirsiniz.</p>

<h2>Formül ve hesap yönü</h2>
<ul>
<li>Değerlenmiş TL = Döviz tutarı × Değerleme kuru</li>
<li>Kayıtlı TL = Defterdeki TL bakiye (veya döviz tutarı × kayıt kuru)</li>
<li>Kur farkı = Değerlenmiş TL − Kayıtlı TL</li>
</ul>
<table>
<thead><tr><th>Hesap</th><th>Kur farkı pozitif</th><th>Kur farkı negatif</th></tr></thead>
<tbody>
<tr><td>Kasa, banka, alacak (varlık)</td><td>Hesap borç / 646 alacak</td><td>656 borç / hesap alacak</td></tr>
<tr><td>Satıcılar, banka kredisi (kaynak)</td><td>656 borç / hesap alacak</td><td>Hesap borç / 646 alacak</td></tr>
</tbody>
</table>
<p>Kur yükseldiğinde döviz varlığı olan işletme kâr, döviz borcu olan işletme zarar eder; kur düştüğünde sonuç tersine döner. Her satır kuruşa yuvarlanır; kayıtlar aynı hesap çifti için toplanır.</p>

<h2>Örnek hesaplama</h2>
<p>31.12.2025 değerlemesinde 590 Sıra No.lu Tebliğdeki döviz alış kurları ABD doları için 42,8623 TL, avro için 50,4532 TL\'dir. Bir şirketin dövizli hesapları şöyledir:</p>
<table>
<thead><tr><th>Hesap</th><th>Döviz</th><th>Kayıtlı TL</th><th>Değerlenmiş TL</th><th>Kur farkı</th></tr></thead>
<tbody>
<tr><td>102 Bankalar</td><td>20.000 USD</td><td>830.000,00 (41,50)</td><td>857.246,00</td><td>+27.246,00 (646)</td></tr>
<tr><td>120 Alıcılar</td><td>15.000 EUR</td><td>735.000,00</td><td>756.798,00</td><td>+21.798,00 (646)</td></tr>
<tr><td>320 Satıcılar</td><td>30.000 USD</td><td>1.290.000,00</td><td>1.285.869,00</td><td>−4.131,00 (646)</td></tr>
<tr><td>300 Banka Kredileri</td><td>40.000 EUR</td><td>1.880.000,00</td><td>2.018.128,00</td><td>+138.128,00 (656)</td></tr>
</tbody>
</table>
<p>646 Kambiyo Kârları toplamı 27.246 + 21.798 + 4.131 = 53.175,00 TL, 656 Kambiyo Zararları 138.128,00 TL\'dir; net etki 84.953,00 TL zarardır. Kayıtlar: 102 Bankalar borç / 646 alacak 27.246,00 TL; 120 Alıcılar borç / 646 alacak 21.798,00 TL; 320 Satıcılar borç / 646 alacak 4.131,00 TL; 656 borç / 300 Banka Kredileri alacak 138.128,00 TL. Satıcılar hesabında kur kayıt kurunun altına indiği için borç azalmış ve kâr doğmuştur.</p>

<h2>Değerleme farkı ile kur farkı faturası arasındaki ayrım</h2>
<p>Dönem sonu değerlemesi gerçekleşmemiş bir farktır: gelir veya gider yazılır, ancak fatura düzenlenmez ve KDV hesaplanmaz. Alacak tahsil edildiğinde ya da borç ödendiğinde, işlem tarihindeki kayıtlı değer ile tahsil/ödeme günü kuru arasındaki fark gerçekleşmiş kur farkıdır ve KDV Kanunu md. 24/c kapsamında kur farkı faturasına konu olabilir. Bunun için sitedeki kur farkı hesaplama aracını kullanın.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Değerleme sonrası yeni TL değer, sonraki dönem için kayıtlı değer olur; değerleme kaydı izleyen dönem başında ters çevrilmez.</li>
<li>Kredilerin değerlemesinden doğan kur farkı giderleri finansman gider kısıtlamasına konu olabilir; yatırım dönemindeki kredilerin kur farklarının maliyete eklenip eklenmeyeceği ayrıca değerlendirilmelidir.</li>
<li>Avans niteliğindeki alınan ve verilen sipariş avansları, para alacağı ya da borcu niteliği taşımıyorsa değerlemeye tabi tutulup tutulmayacağı ayrıca incelenmelidir.</li>
<li>TFRS uygulayan işletmelerde kur değerlemesi aynı esasla yapılsa da kur seçimi ve sunum farklı olabilir; vergi matrahı VUK değerlemesine göre belirlenir.</li>
</ul>

<p>Dövizli bir faturanın tahsil ya da ödeme gününde oluşan kur farkı için <a href="/araclar/kur-farki-hesaplama">kur farkı hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 280 (yabancı paralar) ve md. 285 (borçlar).</li>
<li>Vergi Usul Kanunu Genel Tebliği (Sıra No: 590), <a href="https://www.resmigazete.gov.tr/eskiler/2026/01/20260124.htm">Resmî Gazete 24.01.2026, sayı 33147</a>: 31.12.2025 değerleme kurları.</li>
<li>Muhasebe Sistemi Uygulama Genel Tebliği: 646 Kambiyo Kârları, 656 Kambiyo Zararları hesapları.</li>
</ul>
<p>Son kontrol tarihi 24.11.2026. 31.12.2026 değerleme kurları Bakanlıkça 2027 başında ilan edilecektir.</p>',
    'enflasyon-duzeltmesi-katsayisi' => '<h2>Enflasyon düzeltmesi katsayısı nedir?</h2>
<p>Enflasyon düzeltmesi, Vergi Usul Kanunu\'nun mükerrer 298. maddesinin (A) fıkrasına göre parasal olmayan kıymetlerin (stoklar, maddi ve maddi olmayan duran varlıklar, sermaye, yedekler, verilen sipariş avansları gibi) kayıtlı değerlerinin, mali tablonun ait olduğu tarihteki satın alma gücüne getirilmesidir. Bunun için her kalemin düzeltmeye esas tutarı bir <strong>düzeltme katsayısı</strong> ile çarpılır. Katsayı, Türkiye İstatistik Kurumu\'nun açıkladığı Yurt İçi Üretici Fiyat Endeksi\'ne (Yİ-ÜFE) göre bulunur.</p>
<p>Parasal kıymetler (kasa, banka, alacak ve borçlar, yabancı paralar) düzeltilmez. Bu araç, düzeltilecek kalemlerin katsayısını ve düzeltme farkını hesaplar; parasal–parasal olmayan ayrımını ve kalemlerin düzeltmeye esas tarihlerini sizin belirlemeniz gerekir.</p>

<h2>Formül</h2>
<ul>
<li><code>Düzeltme katsayısı = bilanço ayı Yİ-ÜFE ÷ işlem (kayıt) ayı Yİ-ÜFE</code></li>
<li><code>Düzeltilmiş tutar = düzeltmeye esas tutar × katsayı</code></li>
<li><code>Düzeltme farkı = düzeltilmiş tutar − düzeltmeye esas tutar</code></li>
</ul>
<p>555 Sıra No.lu VUK Genel Tebliği\'nin 17. maddesine göre katsayının kesirli kısmı <strong>5 hane</strong> olarak dikkate alınır (altıncı haneye bakılarak beşinci hane yuvarlanır). Katsayı Yİ-ÜFE\'deki dalgalanma nedeniyle 1\'in altında çıkabilir; bu durumda da formülle bulunan değer kullanılır. Parasal olmayan kalemlerin düzeltilmesinden doğan farklar <strong>698 Enflasyon Düzeltme Hesabı</strong>\'na kaydedilir.</p>
<p>Daha önce düzeltilmiş bir bilançoda yer alan kalemler için aynı formül <strong>taşıma katsayısını</strong> verir: işlem ayı olarak önceki düzeltilmiş bilançonun ayı girilir (555 VUK GT md. 35). Örneğin 31.12.2023 düzeltilmiş bilançosunda bulunan bir arsanın 31.12.2024\'e taşınmasında katsayı Aralık 2024 / Aralık 2023 endeksidir.</p>

<h2>Örnek hesaplama</h2>
<p>Takvim yılı hesap dönemine sahip bir şirket 31.12.2024 bilançosunu düzeltiyor. Aralık 2024 Yİ-ÜFE\'si 3.746,52\'dir.</p>
<table>
<thead><tr><th>Kalem</th><th>Kayıt ayı / endeks</th><th>Katsayı</th><th>Tutar</th><th>Düzeltilmiş</th><th>Fark</th></tr></thead>
<tbody>
<tr><td>Makine (16.03.2024\'te kaydedildi)</td><td>Mart 2024 / 3.252,79</td><td>1,15179</td><td>1.000.000,00</td><td>1.151.790,00</td><td>151.790,00</td></tr>
<tr><td>Arsa (31.12.2023 düzeltilmiş değeri)</td><td>Aralık 2023 / 2.915,02</td><td>1,28525</td><td>2.000.000,00</td><td>2.570.500,00</td><td>570.500,00</td></tr>
<tr><td>Ticari mal (Haziran 2024 alışı)</td><td>Haziran 2024 / 3.483,25</td><td>1,07558</td><td>300.000,00</td><td>322.674,00</td><td>22.674,00</td></tr>
</tbody>
</table>
<p>Makinenin katsayısı 3.746,52 ÷ 3.252,79 = 1,1517866… olup beş haneye yuvarlanınca 1,15179\'dur. Üç kalemin toplam düzeltme farkı 744.964 TL\'dir ve 698 hesabın alacağına kaydedilir. Aynı örnek, 555 VUK GT\'nin 36. maddesindeki "Mart 2024\'te deftere kaydedilen makine" açıklamasıyla aynı yöntemi izler.</p>

<h2>2025–2027 döneminde enflasyon düzeltmesi yapılmayacak</h2>
<p>25.12.2025 tarihli ve 33118 sayılı Resmî Gazete\'de yayımlanan 7571 sayılı Kanun\'un 34. maddesiyle VUK\'a eklenen <strong>geçici 37. madde</strong>ye göre 2025 hesap dönemi ile 2026 ve 2027 hesap dönemlerinde (geçici vergi dönemleri dahil; özel hesap dönemi olanlarda 2026, 2027 ve 2028\'de biten dönemlerde) mükerrer 298. maddedeki şartların oluşup oluşmadığına bakılmaksızın mali tablolar enflasyon düzeltmesine tabi tutulmaz. Cumhurbaşkanı bu süreyi üç hesap dönemine kadar uzatabilir. Hüküm, mükerrer 298. maddenin (A) fıkrasının (9) numaralı bendi kapsamındaki mükellefler için uygulanmaz.</p>
<p>Bu nedenle 2025 ve sonrasına ait bilanço ayları için araçtaki sonuç vergisel bir yükümlülük doğurmaz; bilgi, yönetim raporlaması veya TFRS/BOBİ FRS kapsamındaki ayrı hesaplamalar için kullanılabilir. Son yasal enflasyon düzeltmesi 31.12.2024 tarihli bilançoya uygulanmıştır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>İşlem ayı, kıymetin <strong>yasal deftere kaydedildiği</strong> aydır; fatura veya sözleşme tarihi farklıysa kayıt tarihi esas alınır.</li>
<li>Birikmiş amortismanlar, ait oldukları kıymetin değerindeki artış oranıyla düzeltilir (555 VUK GT md. 19); ayrı bir katsayıyla hesaplanmaz.</li>
<li>Yapılmakta olan yatırımlarda her ayın harcaması kendi ayının endeksiyle ayrı ayrı düzeltilir. Bu harcamaları ayrı satırlar halinde girebilirsiniz.</li>
<li>Stoklarda toplulaştırılmış yöntemler (basit ortalama, hareketli ağırlıklı ortalama) seçilmişse katsayı farklı hesaplanır; bu araç gerçek yöntemi uygular.</li>
<li>En eski düzeltmeye esas tarih 31.12.2004\'tür: mükerrer 298/A\'ya göre düzeltilen son bilançodaki kalemler için Aralık 2004 kullanılır (555 VUK GT md. 17/6-a); daha eski bir ay girilemez. Tablo 2006 öncesini içermediğinden Aralık 2004 gibi aylar için endeksi satırdaki alana elle girin.</li>
</ul>
<p>Amortismana tabi kıymetlerin yıllık yeniden değerlemesi için <a href="/araclar/yeniden-degerleme-hesaplama">yeniden değerleme hesaplama</a> aracını kullanın.</p>

<p>Yabancı paralı parasal kalemler bu katsayıyla değil dönem sonu kuruyla değerlenir; bunun için <a href="/araclar/doviz-degerleme-hesaplama">döviz değerleme hesaplama</a> aracını kullanın.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> mükerrer 298/A, geçici 33 ve geçici 37. maddeler (7571 sayılı Kanun md. 34, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251225.htm">RG 25.12.2025, 33118</a>); 555 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2023/12/20231230M2.htm">RG 30.12.2023, 32415 2. mükerrer</a>) md. 17, 19, 35 ve 36; 12 Sıra No.lu Muhasebe Sistemi Uygulama Genel Tebliği (698 hesap). Endeksler: TÜİK Yİ-ÜFE (2003=100). Son kontrol tarihi: 23.11.2026.</p>',
    'finansman-gider-kisitlamasi-hesaplama' => '<h2>Finansman gider kısıtlaması nedir?</h2>
<p>Yabancı kaynakları öz kaynaklarını aşan işletmeler, işletmede kullandıkları yabancı kaynaklara ait faiz, komisyon, vade farkı, kâr payı, kur farkı ve benzeri giderlerin, aşan kısma isabet eden tutarının belli bir oranını vergi matrahından indiremez. Kurumlar için dayanak 5520 sayılı Kurumlar Vergisi Kanunu md. 11/1-i, ticari kazanç sahibi gerçek kişiler için 193 sayılı Gelir Vergisi Kanunu md. 41/9\'dur. Kanun oranın yabancı kaynak giderlerinin %10\'unu aşmamak üzere Cumhurbaşkanınca belirlenmesini öngörür; 3490 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 04.02.2021, sayı 31385) oranı <strong>%10</strong> olarak belirlemiş ve 01.01.2021\'den itibaren başlayan dönemlerde uygulanmasını sağlamıştır. Oran bu karardan sonra değiştirilmemiştir.</p>
<p>Kısıtlama yalnızca aşan kısma uygulanır: yabancı kaynak öz kaynaktan az veya ona eşitse hiçbir gider kısıtlanmaz. Kısıtlanan tutar muhasebede gider olarak kalır, beyannamede kanunen kabul edilmeyen gider (KKEG) olarak kâra eklenir.</p>

<h2>Kimler kapsam dışında?</h2>
<p>Kredi kuruluşları, finansal kuruluşlar, finansal kiralama, faktoring ve finansman şirketleri kısıtlamaya tabi değildir. Ayrıca yatırımın maliyetine eklenen finansman giderleri kısıtlamaya konu olmaz; yatırım tamamlandıktan sonra gider yazılan faiz ve kur farkları ise kapsamdadır. Araçta finansman giderlerinin yatırım maliyetine eklenen kısmını ayrıca girerseniz hesaptan düşülür.</p>

<h2>Formül</h2>
<ul>
<li>Aşan yabancı kaynak = Yabancı kaynaklar − Öz kaynaklar (öz kaynak sıfır veya negatifse yabancı kaynağın tamamı)</li>
<li>Aşım oranı = Aşan yabancı kaynak ÷ Yabancı kaynaklar</li>
<li>Kısıtlamaya konu gider = (Finansman giderleri − yatırım maliyetine eklenenler) × Aşım oranı</li>
<li>KKEG = Kısıtlamaya konu gider × %10</li>
</ul>
<p>Karşılaştırma dönem sonu bilançosuyla yapılır. İdare görüşüne göre öz kaynak, Vergi Usul Kanunu\'na göre düzenlenen bilançoda dönem kâr veya zararı dahil, vergi ve diğer yasal yükümlülük karşılıkları ayrılmadan önceki tutardır. Hesap geçici vergi dönemlerinde de yapılır: her dönem sonunun bilançosu ve o döneme kadar (kümülatif) oluşan finansman giderleri kullanılır.</p>

<h2>Örnek hesaplama</h2>
<p>Bir şirketin dönem sonu bilançosunda yabancı kaynaklar 85.000.000 TL, öz kaynaklar 34.000.000 TL\'dir. Dönemde 12.600.000 TL finansman gideri oluşmuş, bunun 1.600.000 TL\'si devam eden bir yatırımın maliyetine eklenmiştir.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Aşan yabancı kaynak (85.000.000 − 34.000.000)</td><td>51.000.000,00 TL</td></tr>
<tr><td>Aşım oranı (51.000.000 ÷ 85.000.000)</td><td>%60</td></tr>
<tr><td>Kısıtlamaya esas gider (12.600.000 − 1.600.000)</td><td>11.000.000,00 TL</td></tr>
<tr><td>Aşan kısma isabet eden gider (11.000.000 × %60)</td><td>6.600.000,00 TL</td></tr>
<tr><td><strong>KKEG (6.600.000 × %10)</strong></td><td><strong>660.000,00 TL</strong></td></tr>
</tbody>
</table>
<p>Öz kaynağı negatif olan işletmede yabancı kaynağın tamamı aşan kısım sayılır. Yabancı kaynakları 20.000.000 TL, öz kaynakları −2.000.000 TL ve finansman giderleri 3.000.000 TL olan bir işletmede aşım oranı %100, KKEG 3.000.000 × %10 = 300.000 TL\'dir.</p>

<h2>Hangi giderler finansman gideridir?</h2>
<ul>
<li>Kredi faizleri, komisyonlar, kefalet ve teminat mektubu komisyonları gibi kredi kullanımına bağlı giderler.</li>
<li>Yabancı kaynaklardan doğan kur farkı giderleri; kredilerin dönem sonu değerlemesinden doğan kur farkları da dahildir. Ticari borç ve alınan avanslardan doğan kur farkları idare tarafından da kapsamda değerlendirilebilmektedir.</li>
<li>Vade farkları ve katılım bankalarına ödenen kâr payları.</li>
<li>Yabancı kaynağın kullanımıyla ilgili olmayan giderler (ör. genel banka masrafları) kapsam dışıdır; uygulamada POS komisyonları da kural olarak finansman gideri sayılmamaktadır.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kısıtlanan tutar kalıcı farktır; sonraki dönemlere devretmez ve geri alınmaz.</li>
<li>Yabancı kaynak ve öz kaynak, işletmede kullanılan kaynakların tamamını kapsar; ilişkili kişilerden borçlanmada örtülü sermaye hükümleri (KVK md. 12) ayrıca incelenmelidir. Örtülü sermaye sayılan borca ait faiz, kısıtlama hesabında tekrar dikkate alınmaz.</li>
<li>Kur farkı gelirleri ile giderlerinin netleştirilip netleştirilemeyeceği konusunda idarenin görüşlerini ve güncel özelgeleri kontrol edin.</li>
</ul>

<p>Kanunen kabul edilmeyen gider olarak eklenen tutarın vergiye etkisini <a href="/araclar/kurumlar-vergisi-hesaplama">kurumlar vergisi hesaplama</a> aracında görebilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 11/1-i (6322 sayılı Kanunla eklendi).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 41/9.</li>
<li>3490 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2021/02/20210204.htm">Resmî Gazete 04.02.2021, sayı 31385</a>): oran %10, 01.01.2021\'den itibaren.</li>
<li>Kurumlar Vergisi Genel Tebliği (Seri No: 1) ve Gelir Vergisi Genel Tebliğlerinin finansman gider kısıtlamasına ilişkin bölümleri.</li>
</ul>
<p>Son kontrol tarihi 24.11.2026.</p>',
    'gecmis-yil-zarari-mahsubu' => '<h2>Geçmiş yıl zararı nasıl mahsup edilir?</h2>
<p>Kurumlar vergisi mükellefleri, bir hesap döneminde oluşan beyan edilmiş zararı izleyen beş hesap döneminin kazancından indirebilir (5520 sayılı Kurumlar Vergisi Kanunu md. 9/1-a). Gelir vergisinde ticari, zirai ve serbest meslek kazancı zararları için de aynı beş yıllık süre geçerlidir (193 sayılı Gelir Vergisi Kanunu md. 88). Süre içinde kullanılamayan zarar kaybolur; beş yıldan fazla nakledilemez.</p>
<p>Uygulamada iki kural belirleyicidir:</p>
<ul>
<li><strong>Süre:</strong> Y yılının zararı en geç Y + 5 yılının kazancından mahsup edilebilir. 2021 zararının son mahsup yılı 2026\'dır; 2020 zararının süresi 2025 sonunda dolmuştur.</li>
<li><strong>Sıra:</strong> Birden fazla yılın zararı varsa önce en eski yılın zararı mahsup edilir. Bu, süresi önce dolacak zararın kaybolmasını önler ve beyanname eki zarar tablosunun da düzenleniş biçimidir.</li>
</ul>
<p>Mahsup, cari dönem kazancıyla sınırlıdır: kazanç zararların toplamından azsa kalan zarar, süresi dolmadıysa sonraki yıla devreder. Cari dönem de zararla kapanmışsa o yıl mahsup yapılmaz ve dönem zararı listeye eklenerek beş yıllık süresi işlemeye başlar.</p>

<h2>Formül</h2>
<ul>
<li>Açık zarar = Zarar − önceki yıllarda mahsup edilen</li>
<li>Bu yıl mahsup = min(açık zarar, kalan kazanç) (zarar yılı + 5 ≥ cari yıl ise; en eski yıldan başlayarak)</li>
<li>Devreden = açık zarar − bu yıl mahsup (zarar yılı + 5 &gt; cari yıl ise); son mahsup yılı cari yıl olan satırın kalanı yıl sonunda süresi dolan zarardır</li>
<li>Mahsup sonrası kazanç = cari dönem kazancı − bu yıl mahsup edilen zararların toplamı</li>
</ul>
<p>Kurumlarda "cari dönem kazancı" olarak, ticari bilanço kârına KKEG eklendikten ve zarar olsa dahi indirilecek istisnalar (ör. iştirak kazançları) düşüldükten sonraki tutar girilir. Kazanç şartlı indirimler (Ar-Ge, bağış, yatırım indirimi gibi) beyannamede geçmiş yıl zararından sonra düşüldüğü için bu tutara dahil edilmez.</p>

<h2>Örnek hesaplama</h2>
<p>2026 hesap döneminde zarar mahsubundan önceki kazancı 3.000.000 TL olan bir şirketin zarar kayıtları şöyledir: 2020 yılı 500.000 TL (hiç kullanılmamış), 2021 yılı 1.200.000 TL (400.000 TL\'si 2024\'te mahsup edilmiş), 2023 yılı 1.500.000 TL ve 2025 yılı 1.000.000 TL.</p>
<table>
<thead><tr><th>Zarar yılı</th><th>Açık zarar</th><th>Bu yıl mahsup</th><th>Süresi dolan</th><th>Devreden</th></tr></thead>
<tbody>
<tr><td>2020 (son yıl 2025)</td><td>500.000,00</td><td>0,00</td><td>500.000,00</td><td>0,00</td></tr>
<tr><td>2021 (son yıl 2026)</td><td>800.000,00</td><td>800.000,00</td><td>0,00</td><td>0,00</td></tr>
<tr><td>2023 (son yıl 2028)</td><td>1.500.000,00</td><td>1.500.000,00</td><td>0,00</td><td>0,00</td></tr>
<tr><td>2025 (son yıl 2030)</td><td>1.000.000,00</td><td>700.000,00</td><td>0,00</td><td>300.000,00</td></tr>
<tr><td><strong>Toplam</strong></td><td><strong>3.800.000,00</strong></td><td><strong>3.000.000,00</strong></td><td><strong>500.000,00</strong></td><td><strong>300.000,00</strong></td></tr>
</tbody>
</table>
<p>2020 zararının beş yıllık süresi 2025 sonunda dolduğu için 2026 kazancından indirilemez. Kazanç önce 2021 zararının kalan 800.000 TL\'sine, sonra 2023 zararına, en son 2025 zararına ayrılır. Mahsup sonrası kazanç sıfırdır; 2025 zararının 300.000 TL\'si 2030\'a kadar devreder. Aynı şirket 2021 zararını bu yıl kullanmasaydı 800.000 TL\'lik kısım 2026 sonunda kaybolurdu.</p>

<h2>Devir, bölünme ve yurt dışı zararlar</h2>
<ul>
<li><strong>Devir ve tam bölünme:</strong> Devralınan veya bölünen kurumun zararları, devralan kurumca yalnızca kanunda sayılan şartlarla indirilebilir (KVK md. 9/1-a): devralınan kurumun son beş yıla ait kurumlar vergisi beyannamelerinin kanuni süresinde verilmiş olması, devralınan kurumun faaliyetinin devir tarihinden itibaren en az beş yıl sürdürülmesi ve indirilecek zararın devralınan kurumun devir tarihindeki öz sermaye tutarını aşmaması. Tam bölünmede bölünen kurumun zararı, devralan kuruma geçen varlıkların bölünen kurumun öz sermayesine oranıyla sınırlı olarak indirilebilir. Zararın süresi, ilk doğduğu yıldan itibaren işlemeye devam eder.</li>
<li><strong>Yurt dışı faaliyet zararları:</strong> Yurt dışı şube ve faaliyet zararlarının indirilebilmesi için zararın ilgili ülke mevzuatına göre denetim raporuyla belgelenmesi gerekir; kazancı Türkiye\'de istisna olan faaliyetlerin zararları mahsup edilemez (KVK md. 9/1-b).</li>
</ul>
<p>Bu araç kısıtları hesaplamaz; devralınan zararları ayrı satırda, kendi yılıyla ve kısıt sonrası tutarıyla girin.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Yalnızca beyan edilmiş zarar mahsup edilir. İnceleme sonucunda azaltılan zarar varsa düzeltilmiş tutarı girin.</li>
<li>Geçici vergi dönemlerinde de geçmiş yıl zararı mahsup edilebilir; dönem kazancı yetmezse kalan zarar yıllık beyannamede kullanılır.</li>
<li>Asgari kurumlar vergisinde mahsup edilen zararın asgari matrahtan düşülüp düşülmeyeceği ayrı bir konudur; asgari kurumlar vergisi aracında iki yöntem de seçilebilir.</li>
<li>Gelir vergisinde, ticari kazanç zararı önce aynı yılın diğer beyan edilen gelirlerinden indirilir; kalan zarar izleyen yıllara devreder (GVK md. 88).</li>
</ul>

<p>Kurumlar vergisi mükellefleri mahsuptan sonra bulunan vergiyi <a href="/araclar/asgari-kurumlar-vergisi-hesaplama">asgari kurumlar vergisi hesaplama</a> aracıyla asgari vergiyle karşılaştırabilir.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 9 (zarar mahsubu), md. 19–20 (devir ve bölünme).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 88.</li>
<li>Kurumlar Vergisi Genel Tebliği (Seri No: 1), zarar mahsubuna ilişkin bölüm.</li>
</ul>
<p>Son kontrol tarihi 24.11.2026.</p>',
    'kidem-tazminati-karsiligi-hesaplama' => '<h2>Kıdem tazminatı karşılığı nedir?</h2>
<p>Kıdem tazminatı karşılığı, işletmenin çalışanlarına ileride ödeyebileceği kıdem tazminatı yükümlülüğünün dönem sonundaki tutarıdır. 1475 sayılı İş Kanunu md. 14\'e göre en az bir yıl çalışmış ve kanunda sayılan nedenlerle ayrılan işçiye her tam yıl için 30 günlük giydirilmiş brüt ücret tutarında tazminat ödenir; bir yıldan artan süreler oranlanır ve ücret, ayrılma tarihindeki kıdem tazminatı tavanını aşamaz. Karşılık, bu hesabın değerleme gününde bütün çalışanlar için yapılmasıyla bulunur. Ayrılan tek bir işçiye ödenecek tutar için <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı hesaplama</a> sayfasını kullanın.</p>
<p>Araç iki tutar hesaplar:</p>
<ul>
<li><strong>Kanuni tutar:</strong> Çalışanların tamamı değerleme gününde tazminat hakkı doğuracak şekilde ayrılsaydı ödenecek toplam tutar. Tek düzen hesap planında karşılık genellikle bu tutarla ayrılır.</li>
<li><strong>TMS 19 basit tahmin:</strong> Türkiye Muhasebe Standardı 19 (Çalışanlara Sağlanan Faydalar) yükümlülüğün bugünkü değerle ölçülmesini ister. Araç, tüm çalışanlara aynı ücret artışı, iskonto oranı, kalan süre ve tazminat alarak ayrılma olasılığını uygulayan basit bir tahmin yapar. Bu tahmin aktüeryal değerleme değildir; finansal raporlamada aktüerya hesabı kullanılmalıdır.</li>
</ul>

<h2>Formül</h2>
<ul>
<li>Hizmet süresi = İşe giriş günü ile değerleme günü (ikisi dahil) arası yıl, ay, gün</li>
<li>Esas ücret = min(aylık brüt ücret + düzenli ek ödemeler, değerleme günündeki kıdem tavanı)</li>
<li>Kanuni tutar = Esas ücret × (yıl + ay ÷ 12 + gün ÷ 365); bir yılı doldurmayanlar seçilmedikçe sıfır</li>
<li>TMS 19 tahmini = Kanuni tutar × ((1 + ücret artışı) ÷ (1 + iskonto oranı))<sup>kalan süre</sup> × ayrılma olasılığı</li>
<li>Bu dönem ayrılacak = Toplam karşılık − önceki dönemden devreden karşılık</li>
</ul>
<p>Kıdem tavanı sitenin ortak parametrelerinden değerleme gününe göre alınır; 2026 yılında 1 Ocak–30 Haziran için 64.948,77 TL, 1 Temmuz\'dan itibaren 73.729,87 TL\'dir. Tavanı elle de girebilirsiniz.</p>

<h2>Örnek hesaplama</h2>
<p>31.12.2026 değerlemesinde (tavan 73.729,87 TL) üç çalışanı olan bir işletmenin önceki dönemden devreden karşılığı 1.000.000 TL\'dir.</p>
<table>
<thead><tr><th>Çalışan (giriş, giydirilmiş ücret)</th><th>Kıdem</th><th>Kanuni tutar</th></tr></thead>
<tbody>
<tr><td>1 (01.03.2015, 68.000,00)</td><td>11 yıl 10 ay 0 gün</td><td>804.666,67</td></tr>
<tr><td>2 (15.06.2020, 100.000,00; tavan 73.729,87)</td><td>6 yıl 6 ay 17 gün</td><td>482.678,15</td></tr>
<tr><td>3 (01.04.2026, 40.000,00)</td><td>0 yıl 9 ay 0 gün</td><td>0,00</td></tr>
<tr><td colspan="2"><strong>Toplam</strong></td><td><strong>1.287.344,82</strong></td></tr>
</tbody>
</table>
<p>Birinci çalışan için 68.000 × (11 + 10 ÷ 12) = 804.666,67 TL; ikinci çalışanın ücreti tavanı aştığı için 73.729,87 × (6 + 6 ÷ 12 + 17 ÷ 365) = 482.678,15 TL bulunur. Üçüncü çalışan bir yılı doldurmadığı için dahil edilmez. Devreden karşılık 1.000.000 TL olduğundan bu dönem 287.344,82 TL ek karşılık ayrılır: 654 Karşılık Giderleri (veya maliyet hesaplarını 7/A seçeneğiyle izleyenlerde ilgili gider hesabı, ör. 770 Genel Yönetim Giderleri) borç, 472 Kıdem Tazminatı Karşılığı alacak. Bu tutar beyannamede KKEG olarak kâra eklenir.</p>
<p>Aynı çalışanlar için iskonto oranı %28, ücret artışı %24, ayrılmaya kadar beklenen süre 8 yıl ve tazminat alarak ayrılma olasılığı %60 varsayılırsa katsayı (1,24 ÷ 1,28)<sup>8</sup> × 0,60 = 0,4654 olur ve TMS 19 tahmini 599.155,93 TL\'ye iner. Bu durumda devreden bakiyenin 400.844,07 TL\'si iptal edilir: 472 borç, 644 Konusu Kalmayan Karşılıklar alacak.</p>

<h2>Vergi karşısındaki durum</h2>
<p>Vergi mevzuatında kıdem tazminatı karşılığının gider yazılmasına izin veren bir hüküm yoktur; Gelir Vergisi Kanunu md. 40 ve Kurumlar Vergisi Kanunu md. 8 ile Vergi Usul Kanunu\'nun değerleme hükümleri bu karşılığı indirilecek giderler arasında saymaz. Bu nedenle ayrılan karşılık ticari kârı azaltır ama beyannamede kanunen kabul edilmeyen gider olarak kâra eklenir. Tazminat fiilen ödendiği dönemde gider yazılır; ödeme daha önce KKEG yapılan karşılıktan karşılanıyorsa, uygulamada ödenen tutar o dönemin beyannamesinde indirim olarak dikkate alınır. Karşılık iptali (644) de daha önce vergilendirildiği için beyannamede indirim konusu yapılır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Giydirilmiş ücrete yol, yemek, ikramiyelerin aylık payı gibi süreklilik arz eden ödemeler dahildir; arızi ödemeler dahil edilmez.</li>
<li>Bir yıl içinde ödenmesi beklenen kısım kısa vadeli (372) hesapta izlenebilir; araç toplamı 472 hesabına kaydeder.</li>
<li>İstifa gibi tazminat hakkı doğurmayan ayrılmalar kanuni tutarda dikkate alınmaz; olasılık varsayımı yalnız TMS 19 tahmininde kullanılır.</li>
<li>TMS 19\'da aktüeryal kazanç ve kayıplar diğer kapsamlı gelirde gösterilir; araç bu ayrımı yapmaz.</li>
</ul>

<p>Gelecek dönemlere ait peşin ödenmiş giderlerin aylara dağıtımı için <a href="/araclar/pesin-gider-dagitimi-hesaplama">peşin gider dağıtımı</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1475&amp;MevzuatTur=1&amp;MevzuatTertip=5">1475 sayılı İş Kanunu</a> md. 14 (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı Kanun</a> geçici md. 6 ile yürürlükte).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 40; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 8 ve 11.</li>
<li>TMS 19 Çalışanlara Sağlanan Faydalar; Muhasebe Sistemi Uygulama Genel Tebliği (372, 472, 644, 654 ve 7/A gider hesapları).</li>
</ul>
<p>Son kontrol tarihi 24.11.2026.</p>',
    'finansal-oran-analizi' => '<h2>Finansal oran analizi ne işe yarar?</h2>
<p>Bilanço ve gelir tablosundaki tutarların birbirine oranı, işletmenin kısa vadeli borçlarını ödeme gücünü, borçla mı özkaynakla mı finanse edildiğini ve ne kadar kârlı çalıştığını gösterir. Bazı oranlar mevzuatta sonuç doğurur: kamu ihalelerinde bilanço yeterliği üç orana bağlıdır, vergi ve SGK borcunun tecilinde "çok zor durum" likidite oranıyla ölçülür. Araç bu iki yasal kullanımı ve genel analiz oranlarını ayrı kiplerde hesaplar.</p>

<h2>Kamu ihalesinde bilanço yeterliği (KİK)</h2>
<p>Yapım, mal ve hizmet alımı ihalelerinde bilanço istendiğinde üç kriterin <strong>birlikte</strong> sağlanması gerekir (YİİUY md. 35, MAİUY md. 33, HAİUY md. 35):</p>
<table>
<thead><tr><th>Kriter</th><th>Formül</th><th>Eşik</th></tr></thead>
<tbody>
<tr><td>Cari oran</td><td>(Dönen varlıklar − YYİ maliyetleri) / (KVYK − YYİ hakediş gelirleri)</td><td>en az 0,75</td></tr>
<tr><td>Özkaynak oranı</td><td>Özkaynak / (Aktif toplamı − YYİ maliyetleri)</td><td>en az 0,15</td></tr>
<tr><td>KV banka borçları / özkaynak</td><td>Kısa vadeli banka kredileri / özkaynak</td><td>0,50\'den küçük</td></tr>
</tbody>
</table>
<p>Son yılın bilançosu kriterleri sağlamazsa yapım işlerinde son üç yıla kadar, mal ve hizmet alımında son iki yılın belgeleri sunulur ve <strong>parasal tutarların ortalaması</strong> üzerinden yeniden hesaplanır; oranların ortalaması alınmaz. 09.05.2026\'dan beri ilanı yapılan ihalelerde, yılın ilk dört ayında yapılan ihalede iki önceki yılın bilançosu esas alınır (RG 09.04.2026/33219). Oranlar yuvarlanmadan değerlendirilir: 0,7499 cari oran yeterli değildir.</p>
<p><strong>İş hacmi:</strong> açık ihalede toplam ciro teklif bedelinin %25\'inden ya da işle ilgili ciro %15\'inden az olmamalıdır; ikisinden biri yeter. Yıllara yaygın hizmet alımlarında oranlar iş süresine göre 4/5, 3/5 ya da 2/5 ile çarpılır.</p>
<p><strong>Ciro güncellemesi:</strong> belgelerdeki tutarlar Yİ-ÜFE ile güncellenir (YİİUY md. 37, MAİUY md. 35, HAİUY md. 37). Toplam ciro, gelirin elde edildiği yılın Haziran endeksinin ilk ilan veya davet ayından önceki ayın endeksine oranıyla; işle ilgili ciro, fatura ayından önceki ayın endeksiyle güncellenir. Örneğin 2025 cirosu Kasım 2026 ilanında Ekim 2026 / Haziran 2025 endeks oranıyla (yaklaşık 1,38) çarpılır. Araç endeksleri Yİ-ÜFE tablosundan alır; gelir yılını ve isteğe bağlı fatura tarihini girmeniz yeterlidir. Yapımda iş hacmi sağlanamazsa birbirini izleyen son altı yıla kadar cirolar ortalanabilir (md. 36/4).</p>

<h2>Tecilde likidite oranı</h2>
<p>6183 sayılı Kanunun 48. maddesine göre tecil için borçlunun "çok zor durumda" olması gerekir. Bilanço esasında likidite oranı (Dönen varlıklar − Stoklar) / Kısa vadeli yabancı kaynaklar, işletme hesabı esasında (Kasa + Banka + Kısa vadeli alacaklar) / Kısa vadeli borçlar formülüyle bulunur. Vergi dairesine ve SGK\'ya olan borçlar kısa vadeli borçlara dahil edilmelidir.</p>
<ul>
<li><strong>SGK</strong> (2024/12 ve 2026/15 Genelgeleri): oran virgülden sonra iki haneye yuvarlamadan kesilir; 1,01 ve üzeri ise çok zor durum yoktur, 0,51–1,00 arasında en fazla 36 ay, 0,50 ve altında en fazla 72 ay.</li>
<li><strong>Vergi dairesi</strong> (2014/1 Tahsilat İç Genelgesi): oran 1\'i aşarsa tecil yapılmaz, 0,50–1 arasında 18 aya, 0,50 ve altında 36 aya kadar. Kanundaki azami sürenin 72 aya çıkmasından (7582 sayılı Kanun) sonra bu sürelerin güncellenip güncellenmediği doğrulanamadığından eşikler araçta değiştirilebilir girdi olarak verilir.</li>
</ul>

<h2>Örnek hesaplama</h2>
<p><strong>KİK, yapım:</strong> dönen varlıklar 10.000.000, YYİ maliyetleri 2.000.000, KVYK 9.000.000, YYİ hakediş gelirleri 1.500.000, aktif 20.000.000, özkaynak 4.000.000, banka kredileri 1.800.000 TL. Cari oran 8.000.000 / 7.500.000 = <strong>1,0667</strong>; özkaynak oranı 4.000.000 / 18.000.000 = <strong>0,2222</strong>; banka borçları / özkaynak <strong>0,45</strong>. Üç kriter sağlanır.</p>
<p><strong>Tecil, işletme hesabı:</strong> kasa ve banka 200.000, kısa vadeli alacaklar 300.000, kısa vadeli borçlar 1.050.000 TL. Oran 0,4761… → SGK\'da <strong>0,47</strong>; SGK\'da en fazla 72 ay, vergi dairesinde 36 aya kadar.</p>
<p><strong>Genel oranlar:</strong> dönen varlıklar 2.550.000, stok 900.000, KVYK 1.500.000 TL ile cari oran 1,70, asit-test oranı 1,10. Satışların maliyeti 4.200.000 ve ortalama stok 800.000 TL ise stok devir hızı 5,25, stok devir süresi 69,52 gündür.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Çok yıllı KİK hesabında her yılın oranlarının ortalamasını almak; tutarların ortalaması alınır.</li>
<li>Yıllara yaygın inşaat maliyetlerini ve hakediş gelirlerini düşmeden cari oranı hesaplamak.</li>
<li>Özkaynak hesabında 501 Ödenmemiş sermaye, 580 Geçmiş yıllar zararları ve 591 Dönem net zararını eksi olarak almamak.</li>
<li>İş hacmi cirosunu Yİ-ÜFE ile güncellemeden teklif bedeliyle karşılaştırmak.</li>
<li>Tecil oranını yuvarlamak; SGK\'da 1,0095 oranı 1,00 sayılır, yuvarlanırsa talep reddedilir.</li>
<li>Vergi ve SGK borcunu kısa vadeli borçlara eklemeden likidite oranı hesaplamak.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li>Yapım İşleri İhaleleri Uygulama Yönetmeliği md. 35–37; Mal Alımı md. 33–35; Hizmet Alımı md. 35–37 (<a href="https://www.resmigazete.gov.tr/eskiler/2009/03/20090304.htm">RG 04.03.2009/27159</a> mük.; son değişiklik <a href="https://www.resmigazete.gov.tr/eskiler/2026/04/20260409.htm">RG 09.04.2026/33219</a>); Kamu İhale Genel Tebliği md. 10</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Kanun</a> md. 48 (7582 sayılı Kanun, <a href="https://www.resmigazete.gov.tr/eskiler/2026/06/20260604.htm">RG 04.06.2026/33270</a>); 2014/1 Seri No.lu Tahsilat İç Genelgesi</li>
<li>SGK 2024/12 ve 2026/15 sayılı Genelgeler</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> KİK yeterliğini ihale komisyonu, tecil süresini vergi dairesi veya SGK belirler; çıkan süre azami süredir. İhale dokümanındaki kriterleri ve belge şartlarını ayrıca kontrol edin. Genel oranlar için verilen yorumlar sektöre göre değişir, yatırım tavsiyesi değildir. Son kontrol: 01.12.2026.</p>

<h2>Oranlara giren kalemler için hesaplar</h2>
<ul>
<li><a href="/araclar/tecil-faizi-hesaplama">Tecil faizi hesaplama</a></li>
<li><a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme</a></li>
<li><a href="/araclar/kar-marji-hesaplama">Kâr marjı hesaplama</a></li>
<li><a href="/araclar/stok-maliyeti-hesaplama">Stok maliyeti hesaplama</a></li>
<li><a href="/araclar/amortisman-hesaplama">Amortisman hesaplama</a></li>
<li><a href="/araclar/damga-vergisi-hesaplama">Damga vergisi hesaplama</a></li>
</ul>',
    'stok-maliyeti-hesaplama' => '<h2>Stok maliyeti neden önemlidir?</h2>
<p>Ticari işletmede dönem kârı, satış hasılatından <strong>satılan malın maliyetinin (SMM)</strong> düşülmesiyle bulunur. Aynı mal dönem içinde farklı fiyatlarla alınmışsa, satılan birimlere hangi alış fiyatının yükleneceği bir yöntem seçimi gerektirir. Seçilen yöntem hem SMM\'yi hem de bilançodaki dönem sonu stok değerini belirler. Toplam giriş tutarı değişmez; yöntem yalnızca bu tutarın SMM ile kalan stok arasında nasıl bölüneceğini belirler: <code>SMM + dönem sonu stok = dönem başı stok + dönem içi alışlar</code>.</p>

<h2>Yöntemler</h2>
<ul>
<li><strong>Hareketli ağırlıklı ortalama:</strong> Her girişten sonra yeni ortalama birim maliyet hesaplanır (<code>stok tutarı / stok miktarı</code>). Çıkışlar, çıkış anındaki ortalama ile maliyetlenir. Sürekli envanter tutan işletmelerde yaygındır.</li>
<li><strong>Dönem sonu ağırlıklı ortalama:</strong> Dönem başı stok ile dönem içindeki tüm girişlerin toplam tutarı toplam miktara bölünür; dönemin bütün çıkışları bu tek ortalama ile maliyetlenir. Aralıklı envanter yönteminde kullanılır.</li>
<li><strong>FIFO (ilk giren ilk çıkar):</strong> Çıkan malın en eski girişten geldiği varsayılır. Dönem sonu stok en son alışların fiyatlarıyla kalır.</li>
</ul>

<h2>Örnek hesaplama</h2>
<p>Bir ticari mala ait ocak ayı hareketleri şöyle olsun:</p>
<table>
<thead><tr><th>Tarih</th><th>Hareket</th><th>Miktar</th><th>Birim maliyet</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>02.01</td><td>Dönem başı stok (giriş)</td><td>100</td><td>10,00</td><td>1.000,00</td></tr>
<tr><td>10.01</td><td>Alış</td><td>200</td><td>12,00</td><td>2.400,00</td></tr>
<tr><td>15.01</td><td>Satış (çıkış)</td><td>150</td><td>—</td><td>—</td></tr>
<tr><td>20.01</td><td>Alış</td><td>150</td><td>13,00</td><td>1.950,00</td></tr>
<tr><td>25.01</td><td>Satış (çıkış)</td><td>200</td><td>—</td><td>—</td></tr>
</tbody>
</table>
<p>Toplam giriş 450 birim ve 5.350,00 TL, toplam çıkış 350 birim, kalan 100 birimdir.</p>
<ul>
<li><strong>Hareketli ortalama:</strong> 10.01\'den sonra ortalama 3.400 / 300 = 11,3333 TL; ilk satışın maliyeti 150 × 11,3333 = 1.700,00 TL. Kalan 150 birim 1.700,00 TL; 20.01 alışıyla 300 birim 3.650,00 TL, ortalama 12,1667 TL. İkinci satış 200 × 12,1667 = 2.433,33 TL. SMM <strong>4.133,33 TL</strong>, kalan stok <strong>1.216,67 TL</strong>.</li>
<li><strong>Dönem sonu ortalama:</strong> 5.350 / 450 = 11,8889 TL. SMM = 350 × 11,8889 = <strong>4.161,11 TL</strong>, kalan stok = 5.350,00 − 4.161,11 = <strong>1.188,89 TL</strong>.</li>
<li><strong>FIFO:</strong> İlk satış 100 × 10 + 50 × 12 = 1.600,00 TL; ikinci satış 150 × 12 + 50 × 13 = 2.450,00 TL. SMM <strong>4.050,00 TL</strong>, kalan stok 100 × 13 = <strong>1.300,00 TL</strong>.</li>
</ul>
<p>Fiyatların yükseldiği dönemde FIFO en düşük SMM\'yi (dolayısıyla en yüksek kârı ve en yüksek stok değerini) verir; ortalama yöntemler arada kalır. Üç yöntemde de SMM + kalan stok 5.350,00 TL\'dir.</p>

<h2>Kuruş yuvarlama kuralı</h2>
<p>Giriş tutarı <code>miktar × birim maliyet</code> kuruşa yuvarlanarak bulunur. Her çıkışın maliyeti de kuruşa yuvarlanır (yarım kuruş yukarı). Ortalama birim maliyet yuvarlanmadan kullanılır; tabloda dört haneyle gösterilir. Kalan stok değeri, girişlerden çıkış maliyetleri düşülerek bulunur. Stoğun tamamen çıktığı hareket ya da biten bir FIFO katmanı, kalan kuruş artığını üzerine alır; dönem sonu ortalamada artık son çıkışa yazılır. Bu sayede her yöntemde SMM ile kalan stok toplamı, toplam giriş tutarına kuruşu kuruşuna eşittir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Hareketleri tarih sırasıyla girin. Bir çıkış, o ana kadar girilen stoktan fazlaysa araç hata verir: stok eksiye düşemez. Genellikle eksik bir alış kaydına ya da sıralama hatasına işaret eder.</li>
<li>Alıştan iade ve satıştan iade bu araçta ayrı hareket türü değildir. Alış iadesini ilgili alışın miktarından düşerek, satış iadesini çıkış miktarından düşerek girebilirsiniz.</li>
<li>Birim maliyete, malın alış bedeline ek olarak taşıma, sigorta, gümrük gibi edinme giderleri dahil edilir; indirilecek KDV maliyete eklenmez.</li>
<li>Seçilen yöntem dönemler arasında tutarlı uygulanmalıdır (tutarlılık ilkesi). Yöntem değişikliği öncesinde vergi idaresinden görüş alınması uygulamada yaygındır.</li>
<li>Sonuç, değerleme günündeki satış fiyatlarının maliyetin en az %10 altına düştüğü durumdaki emsal bedel değerlemesini içermez.</li>
</ul>

<p>Satılan malın maliyetini bulduktan sonra satış fiyatı için <a href="/araclar/kar-marji-hesaplama">kâr marjı hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">Vergi Usul Kanunu</a> md. 274\'e göre <strong>emtia maliyet bedeliyle değerlenir</strong>; satış bedelleri maliyete göre %10 ve daha fazla düşmüşse mükellef emsal bedeli uygulayabilir. Maliyet bedelinin unsurları md. 262\'de, imal edilen emtianınki md. 275\'te sayılır; md. 275\'e göre mükellefler bu unsurları içermek şartıyla maliyeti diledikleri usulde tayin edebilir. Kanun belirli bir hesaplama yöntemi saymaz; uygulamada ortalama maliyet ve FIFO yöntemleri kabul görmektedir.</p>
<p><strong>LIFO (son giren ilk çıkar) Türkiye\'de vergi değerlemesinde kullanılamaz.</strong> Güncel VUK md. 274\'te LIFO yer almaz; madde emtianın maliyet bedeliyle değerlenmesini öngörür. TFRS\'ye tabi işletmeler için TMS 2 Stoklar standardı da LIFO\'ya izin vermez: birbirinin yerine kullanılamayan ya da belirli projeler için ayrılmış stoklarda <strong>özel tanımlama</strong> yöntemini, diğer stoklarda FIFO veya ağırlıklı ortalama maliyet yöntemini öngörür. Son kontrol: 01.12.2026, mevzuat.gov.tr 213 sayılı Kanun metni.</p>',
    'pesin-gider-dagitimi-hesaplama' => '<h2>Peşin ödenen gider nasıl dağıtılır?</h2>
<p>Bir yıllık sigorta poliçesi, iki yıllık kira ya da yıllık yazılım aboneliği gibi bedeli peşin ödenen hizmetlerin tamamı ödendiği ay gider yazılmaz. Dönemsellik kavramı gereği gider, hizmetten yararlanılan dönemlere dağıtılır. Tek Düzen Hesap Planında henüz döneme ait olmayan kısım bilanço gününden itibaren 12 ay içinde gidere dönüşecekse <strong>180 Gelecek Aylara Ait Giderler</strong>, daha sonraki yıllara ait kısım <strong>280 Gelecek Yıllara Ait Giderler</strong> hesabında izlenir. Peşin tahsil edilen gelirlerde aynı ayrım <strong>380 Gelecek Aylara Ait Gelirler</strong> ve <strong>480 Gelecek Yıllara Ait Gelirler</strong> hesaplarıyla yapılır.</p>
<p>Araç hizmet süresini takvim aylarına böler, her ayın payını bulur, bilanço günü itibarıyla önceki dönem, cari dönem, kısa vadeli (180/380) ve uzun vadeli (280/480) tutarları ayırır ve ödeme, ay sonu ve dönem sonu aktarım kayıtlarını hesap kodlarıyla önerir.</p>

<h2>Formül</h2>
<ul>
<li>Her ayın hizmet günü = O ay içinde hizmet süresine giren gün sayısı (başlangıç ve bitiş günü dahil)</li>
<li><strong>Gün esası:</strong> Aylık pay = Toplam tutar × aydaki hizmet günü ÷ toplam hizmet günü</li>
<li><strong>Ay esası:</strong> Ayın ağırlığı = aydaki hizmet günü ÷ ayın gün sayısı (tam ay 1); aylık pay = Toplam tutar × ayın ağırlığı ÷ ağırlıklar toplamı</li>
<li>Paylar kuruşa yuvarlanır; yuvarlama farkı son aya eklenir, böylece paylar toplamı tutara tam eşit olur</li>
<li>Cari dönem = bilanço gününde biten 12 ay; bilanço gününden sonraki 12 ay içinde biten aylar 180 (380), daha sonrakiler 280 (480)</li>
</ul>
<p>Gün esasında Şubat gibi kısa aylar daha az pay alır; artık yılda Şubat 29 gün sayılır ve yıl 366 gündür. Ay esasında her tam ay eşit pay alır (ör. yıllık tutarın 1/12\'si), yalnız kıst aylar gün oranında dağıtılır.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Sigorta poliçesi:</strong> 15.03.2026 – 14.03.2027 dönemi için 12.000 TL peşin ödenmiştir; bilanço günü 31.12.2026, gün esası. Toplam süre 365 gündür; 2026\'ya düşen 292 gün için cari dönem gideri 12.000 × 292 ÷ 365 = <strong>9.600,00 TL</strong>, 2027\'ye düşen 73 gün için 180 hesabında kalan tutar <strong>2.400,00 TL</strong>\'dir. Mart 2026 payı 17 gün için 558,90 TL, 31 günlük aylar 1.019,18 TL, 30 günlük aylar 986,30 TL\'dir. Ay esası seçilirse her tam ay 1.000,00 TL, Mart 2026 (17/31 ay) 548,39 TL olur; cari dönem gideri 9.548,39 TL, 180 bakiyesi 2.451,61 TL\'dir.</p>
<p><strong>İki yıllık kira:</strong> 01.07.2026 – 30.06.2028 dönemi için 240.000 TL peşin ödenmiştir (ay esası, aylık 10.000 TL). Ödeme gününde ilk 12 aya ait 120.000 TL 180, kalan 120.000 TL 280 hesabına alınır. 31.12.2026 bilançosunda durum şöyledir:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar (TL)</th></tr></thead>
<tbody>
<tr><td>2026 gideri (Temmuz–Aralık)</td><td>60.000,00</td></tr>
<tr><td>180 Gelecek Aylara Ait Giderler (2027)</td><td>120.000,00</td></tr>
<tr><td>280 Gelecek Yıllara Ait Giderler (Ocak–Haziran 2028)</td><td>60.000,00</td></tr>
</tbody>
</table>
<p>31.12.2026\'da 2027\'nin ikinci yarısına ait 60.000 TL 280\'den 180\'e aktarılır (180 borç, 280 alacak); 31.12.2027\'de kalan 60.000 TL için aynı kayıt tekrarlanır.</p>

<h2>Önerilen kayıtlar</h2>
<ul>
<li>Ödeme: 180 ve 280 borç, 102 Bankalar alacak (gelirde 102 borç, 380 ve 480 alacak)</li>
<li>Her ay sonu: ilgili gider hesabı (ör. 770 Genel Yönetim Giderleri) borç, 180 alacak (gelirde 380 borç, 649 veya 600 alacak)</li>
<li>Dönem sonu: izleyen 12 aya giren tutar 280\'den 180\'e (480\'den 380\'e) aktarılır</li>
</ul>
<p>Ay sonu kayıtları yapılmayan işletmelerde cari dönem payı dönem sonunda tek kayıtla gidere aktarılabilir; tutar araçtaki "cari dönem" satırıdır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tutar KDV hariç girilmelidir; KDV indirimi faturanın alındığı dönemde yapılır ve dağıtıma girmez.</li>
<li>Araç tutarın hizmet başlangıç gününde ödendiğini (tahsil edildiğini) varsayar. Bilanço günü başlangıçtan önceyse ödemenin bilanço gününe kadar yapıldığı kabul edilir ve tutarın tamamı 180/280\'de görünür. Ödeme kaydında ödeme gününden itibaren 12 ay sınırı bir ayın içine düşerse (ör. 15.03 başlangıçta 14.03 sınırı) o ayın payı gün oranında 180 ile 280 arasında bölünür.</li>
<li>Bilanço günü ayın son günü olmalıdır. Özel hesap dönemi kullanan işletmeler dönemlerinin son gününü girer; cari dönem bu günde biten 12 aydır. Geçici vergi dönemleri için ay ay tablodaki payları toplayın.</li>
<li>Karşı hesaplar örnektir: giderin niteliğine göre 740, 750, 760 veya 7/A seçeneğinde 7 grubu hesaplar kullanılabilir.</li>
</ul>

<p>Birden fazla yıl kullanılan demirbaşlar peşin gider olarak değil, amortisman yoluyla gidere dönüşür; bunun için <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> aracını kullanın.</p>
<h2>Yasal dayanak</h2>
<p>Dönemsellik kavramı ve 180/280, 380/480 hesaplarının işleyişi 1 Sıra No.lu Muhasebe Sistemi Uygulama Genel Tebliği\'ndeki muhasebenin temel kavramları ve Tek Düzen Hesap Planı açıklamalarına dayanır. Kurumlar vergisi ve gelir vergisi matrahının tespitinde de giderler ait oldukları döneme göre dikkate alınır.</p>',
    'kur-farki-hesaplama' => '<h2>Kur farkı ne zaman doğar?</h2>
<p>Bedeli döviz cinsinden veya dövize endeksli belirlenen bir satış ya da alışta, faturanın kaydedildiği gündeki kur ile alacağın tahsil edildiği veya borcun ödendiği gündeki kur farklıysa TL karşılıklar arasında fark oluşur. Kur artmışsa döviz alacağı olan işletme lehine (kambiyo kârı), döviz borcu olan işletme aleyhine (kambiyo zararı) fark doğar; kur düşmüşse durum tersine döner.</p>
<p>Kur farkı iki ayrı durumda hesaplanır ve ikisinin vergisel sonucu farklıdır:</p>
<ul>
<li><strong>Tahsilat veya ödeme anı:</strong> Gerçekleşen kur farkıdır. Satıcı lehine oluşan farkta satıcı alıcıya, alıcı lehine oluşan farkta alıcı satıcıya kur farkı faturası düzenler ve KDV hesaplanır.</li>
<li><strong>Dönem sonu değerlemesi:</strong> Vadesi gelmemiş döviz alacak ve borçları bilanço gününde VUK md. 280 uyarınca değerlenir. Bu, gerçekleşmemiş bir farktır; gelir veya gider yazılır ancak fatura düzenlenmez ve KDV hesaplanmaz.</li>
</ul>

<h2>Kur farkı faturasında KDV</h2>
<p>KDV Kanunu md. 24/c, vade farkı ve fiyat farkı gibi kur farkını da matraha dahil eder. KDV Genel Uygulama Tebliği\'nin (III/A-5.3) bölümüne göre, bedelin döviz cinsinden veya dövize endekslenerek belirlendiği işlemlerde bedel vergiyi doğuran olaydan sonra ödenirse, satıcı lehine ortaya çıkan kur farkı KDV matrahına dahildir. Matraha yalnızca <strong>mal ve hizmet bedeline isabet eden</strong> kur farkı girer; hesaplanan KDV\'ye isabet eden kur farkı matraha dahil edilmez. Kur farkı faturasında asıl teslimin tabi olduğu KDV oranı uygulanır.</p>
<p>Bu nedenle araçta döviz tutarının neyi kapsadığını seçmeniz gerekir:</p>
<table>
<thead><tr><th>Seçenek</th><th>Matrah</th><th>KDV</th></tr></thead>
<tbody>
<tr><td>Yalnız bedel dövizle, KDV TL olarak ayrıca</td><td>Kur farkının tamamı</td><td>Matrah × oran</td></tr>
<tr><td>KDV dahil tutar dövizle</td><td>Kur farkı / (1 + oran)</td><td>Kur farkı − matrah</td></tr>
<tr><td>KDV yok / istisna (ör. ihracat)</td><td>KDV hesaplanmaz</td><td>—</td></tr>
</tbody>
</table>
<p>Kur alıcı lehine değişmişse (satıcı aleyhine) bu kez <strong>alıcı</strong>, kur farkı tutarı üzerinden satıcıya fatura düzenler ve teslim ve hizmetin yapıldığı tarihteki oran üzerinden KDV hesaplar. Matrah ve KDV yukarıdaki tablodaki kuralla bulunur. Örneğin 1.000 USD bedelli ve KDV\'si TL olarak ödenmiş bir satışta kur 40,00 TL\'den 38,00 TL\'ye düşerse, alıcı satıcıya 2.000,00 TL matrah ve %20 ile 400,00 TL KDV içeren, toplam 2.400,00 TL\'lik bir kur farkı faturası düzenler. Satıcı bu faturayı 656 Kambiyo Zararları ve 191 İndirilecek KDV hesaplarına, alıcı ise 646 Kambiyo Kârları ve 391 Hesaplanan KDV hesaplarına kaydeder.</p>

<h2>Örnek hesaplama</h2>
<p><strong>KDV TL olarak ayrıca:</strong> 10.000 USD bedelli mal satılmış, KDV faturada TL olarak gösterilip ayrıca tahsil edilmiştir. Fatura günü kur 38,50, tahsil günü 41,20 TL\'dir. TL karşılıklar 385.000,00 TL ve 412.000,00 TL, kur farkı 27.000,00 TL\'dir. Kur farkı faturasında matrah 27.000,00 TL, %20 KDV 5.400,00 TL, fatura toplamı <strong>32.400,00 TL</strong> olur. Müşteri dövizle 412.000,00 TL öder; 5.400,00 TL KDV\'yi ayrıca öder.</p>
<p><strong>KDV dahil döviz:</strong> Aynı satışta KDV de dövizle belirlenmiş ve alacak 12.000 USD olsun. TL karşılıklar 462.000,00 TL ve 494.400,00 TL, kur farkı 32.400,00 TL\'dir. Bu tutar KDV dahil kabul edilir: matrah 32.400 / 1,20 = 27.000,00 TL, KDV 5.400,00 TL. Sonuç ilk örnekle aynıdır; çünkü her iki durumda da yalnız bedele isabet eden kur farkı matraha girer.</p>
<p><strong>Dönem sonu değerlemesi:</strong> 5.000 EUR\'luk bir satıcı borcu 44,00 TL kurla kayıtlıyken 31 Aralık değerleme kuru 42,10 TL olsun. Borcun TL karşılığı 220.000,00 TL\'den 210.500,00 TL\'ye iner; 9.500,00 TL lehte kur farkı 320 Satıcılar hesabının borcuna, 646 Kambiyo Kârları hesabının alacağına kaydedilir. Fatura düzenlenmez.</p>

<h2>Muhasebe kaydı</h2>
<ul>
<li>Satışta düzenlenen kur farkı faturası: 120 Alıcılar (B) / 646 Kambiyo Kârları (A) ve 391 Hesaplanan KDV (A).</li>
<li>Alışta alınan kur farkı faturası: 656 Kambiyo Zararları (B) ve 191 İndirilecek KDV (B) / 320 Satıcılar (A).</li>
<li>Alıcı lehine farkta alıcının düzenlediği fatura: satıcıda 656 (B) ve 191 (B) / 120 (A); alıcıda 320 (B) / 646 (A) ve 391 (A).</li>
<li>Faturasız kur farkı (yalnız dönem sonu değerlemesi ile KDV\'siz veya istisna işlemler): kâr 646, zarar 656 hesaba; karşılığı ilgili alacak veya borç hesabına.</li>
</ul>
<p>Önceki yıl sonunda değerleme yapılmışsa, kur farkı faturasının matrahı yine fatura günü kuru ile tahsil günü kuru arasındaki farktan bulunur. Ancak bu yılın gelir tablosuna yansıyacak kur farkı, tahsil kuru ile son değerleme kuru arasındaki farktır; önceki yıl kaydedilen kısım tekrar gelir yazılmaz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Araç kur çekmez; TCMB\'nin ilgili tarihli kurunu veya sözleşmede kararlaştırılan kuru kendiniz girin. Dönem sonu değerlemesinde borsa rayici esas alınır; uygulamada TCMB döviz alış kuru kullanılır.</li>
<li>Kısmi tahsilatta yalnız tahsil edilen döviz tutarını girin.</li>
<li>İhracat gibi KDV\'den istisna teslimlerde kur farkı da istisna kapsamında kalır.</li>
<li>Döviz cinsinden vadeli senetlerin değerlemesinde ayrıca <a href="/araclar/reeskont-hesaplama">reeskont</a> uygulanabilir.</li>
<li>Kur farkı faturasının KDV dahil/hariç toplamını kontrol etmek için <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracını kullanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 24/c (kur farkının matraha dahil olması, 7161 sayılı Kanunla eklendi); KDV Genel Uygulama Tebliği (III/A-5.3) — Seri No: 25 Değişiklik Tebliği ile değişik (<a href="https://www.resmigazete.gov.tr/eskiler/2019/03/20190323.htm">RG 23.03.2019, sayı 30723</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> md. 280 (yabancı paraların ve döviz alacak/borçlarının değerlemesi).</p>',
    'reeskont-hesaplama' => '<h2>Reeskont nedir?</h2>
<p>Vadesi bilanço gününden sonra olan bir senedin nominal değeri, vade tarihine kadar işleyecek faizi de içerir. Reeskont, bu faiz unsurunu senetten ayırıp senedi değerleme gününün değerine indirme işlemidir. Vergi Usul Kanunu\'na göre vadesi gelmemiş alacak senetleri (md. 281) ve borç senetleri (md. 285) değerleme gününün kıymetine irca edilebilir. Reeskont isteğe bağlıdır; ancak alacak senetlerini reeskonta tabi tutan mükellef borç senetlerini de aynı şekilde değerlemek zorundadır (md. 285 son fıkra).</p>
<p>Senette faiz oranı açıkça yazılıysa bu oran, yazılı değilse Türkiye Cumhuriyet Merkez Bankası\'nın resmî iskonto haddi uygulanır. Uygulamada bu oran TCMB\'nin "reeskont işlemlerinde uygulanan iskonto oranı"dır. Araçta TCMB avans faiz oranı da seçilebilir; ancak vergi uygulaması bakımından kanunda sayılan oran iskonto haddidir.</p>

<h2>Formüller</h2>
<table>
<thead><tr><th>Yöntem</th><th>Formül</th><th>Kullanım</th></tr></thead>
<tbody>
<tr><td>Dış iskonto</td><td><code>R = A × n × t / 36.000</code></td><td>Faiz nominal değer üzerinden hesaplanır; uygulamada en yaygın yöntemdir.</td></tr>
<tr><td>İç iskonto</td><td><code>R = A × n × t / (36.000 + n × t)</code></td><td>Faiz senedin peşin değeri üzerinden hesaplanır; sonuç dış iskontodan düşüktür.</td></tr>
</tbody>
</table>
<p>A senedin nominal değeri, n yıllık iskonto oranı (%), t değerleme günü ile vade tarihi arasındaki gün sayısıdır. 365 gün esası seçilirse 36.000 yerine 36.500 kullanılır. Gün sayısı vade tarihinden değerleme günü çıkarılarak bulunur; 31.12.2026 değerlemesinde 15.03.2027 vadeli senet için t = 74 gündür.</p>

<h2>Örnek hesaplama</h2>
<p>Bir işletmenin portföyünde 15.03.2027 vadeli, 250.000 TL nominal değerli, faiz oranı yazılı olmayan bir alacak senedi bulunsun. Değerleme günü 31.12.2026 olsun. Örnekte, örnek hazırlanırken yürürlükte olan %38,75 TCMB reeskont oranı (20.12.2025\'ten itibaren) kullanılmıştır; bugün yürürlükteki oran: %{{reeskont:oran}} ({{reeskont:baslangic}} tarihinden beri).</p>
<ul>
<li><strong>Dış iskonto:</strong> 250.000 × 38,75 × 74 / 36.000 = <strong>19.913,19 TL</strong>; senedin değerlenmiş değeri 230.086,81 TL.</li>
<li><strong>İç iskonto:</strong> 250.000 × 38,75 × 74 / (36.000 + 38,75 × 74) = 716.875.000 / 38.867,5 = <strong>18.444,07 TL</strong>; değerlenmiş değer 231.555,93 TL.</li>
<li>Aynı senet 365 gün esasıyla dış iskontoya tabi tutulursa reeskont 19.640,41 TL olur.</li>
</ul>
<p>İşletmenin 28.02.2027 vadeli 180.000 TL\'lik bir borç senedi de varsa (t = 59 gün), dış iskontoyla borç senedi reeskontu 180.000 × 38,75 × 59 / 36.000 = 11.431,25 TL\'dir. Alacak senetlerini reeskont eden işletme bu tutarı da kayda almak zorundadır.</p>

<h2>Muhasebe kaydı</h2>
<table>
<thead><tr><th>Senet türü</th><th>Değerleme günü</th><th>İzleyen dönem başı (ters kayıt)</th></tr></thead>
<tbody>
<tr><td>Alacak senedi</td><td>657 Reeskont Faiz Giderleri (B) / 122 Alacak Senetleri Reeskontu (A)</td><td>122 Alacak Senetleri Reeskontu (B) / 647 Reeskont Faiz Gelirleri (A)</td></tr>
<tr><td>Borç senedi</td><td>322 Borç Senetleri Reeskontu (B) / 647 Reeskont Faiz Gelirleri (A)</td><td>657 Reeskont Faiz Giderleri (B) / 322 Borç Senetleri Reeskontu (A)</td></tr>
</tbody>
</table>
<p>122 ve 322 düzenleyici (bilançoda senet hesabını azaltan) hesaplardır. Örnekte 19.913,19 TL\'lik alacak reeskontu 657 hesaba gider, 11.431,25 TL\'lik borç reeskontu 647 hesaba gelir yazılır; dönem sonucuna net etki 8.481,94 TL gider olur. Değerleme gününü izleyen gün (31 Aralık değerlemesinde 1 Ocak, geçici dönemde ör. 30 Haziran değerlemesinde 1 Temmuz) yapılan ters kayıtla, faiz unsuru senedin tahsil veya ödendiği döneme aktarılır. Vadesi değerleme gününden itibaren bir yılı aşan senetlerin reeskontu uzun vadeli düzenleyici hesaplarda (222 ve 422) izlenir; araç bu kısmı sonuçta ayrıca belirtir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Reeskont yalnızca <strong>senede bağlı</strong> alacak ve borçlara uygulanır; senetsiz cari hesap alacakları VUK\'a göre reeskonta konu olmaz.</li>
<li>Vadesi değerleme gününde veya daha önce dolmuş senetler reeskont edilmez; araç bu durumda uyarı verir.</li>
<li>Oranın değerleme gününde yürürlükte olan oran olması gerekir. TCMB oranı yıl içinde değişebileceğinden, araç girdiğiniz tarihte geçerli oranı tablodan seçer; tablonun güncelliğini sonuç notundaki tarihten kontrol edin.</li>
<li>Döviz cinsinden senetler önce değerleme günü kuruyla TL\'ye çevrilir (VUK md. 280); kur farkı için <a href="/araclar/kur-farki-hesaplama">kur farkı hesaplama</a> aracını kullanabilirsiniz. Faiz oranı yazılı olmayan döviz senetlerinde VUK md. 280/3 değerleme gününde geçerli Londra Bankalar Arası Faiz Oranının (LIBOR) esas alınacağını belirtir; LIBOR\'un yayımı sona erdiğinden yerine kullanılacak referans oranı ayrıca değerlendirin.</li>
<li>Reeskont, geçici vergi dönemlerinde de uygulanabilir; dönem sonları için aynı hesap tekrarlanır.</li>
<li>Tek bir senedin faizini farklı oranlarla görmek için <a href="/araclar/faiz-hesaplama">basit ve bileşik faiz hesaplama</a> aracından yararlanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 281 (alacakların değerlemesi, alacak senetlerinin değerleme gününün kıymetine ircası), md. 285 (borçların değerlemesi, borç senetlerinde zorunlu reeskont) ve md. 280 (yabancı paralar); Muhasebe Sistemi Uygulama Genel Tebliği tek düzen hesap planı (122, 322, 647, 657 hesaplar). Oranlar: TCMB "Reeskont ve Avans Faiz Oranları" tablosu; güncel oran ve 2019\'dan bu yana tüm değişiklikler <a href="/oranlar/reeskont-ve-avans-faiz-orani">reeskont ve avans faiz oranı</a> sayfasındadır.</p>',
    'yeniden-degerleme-hesaplama' => '<h2>Yeniden değerlemeyi kimler yapabilir?</h2>
<p>Vergi Usul Kanunu\'nun mükerrer 298. maddesinin (Ç) fıkrası, enflasyon düzeltmesi şartlarının oluşmadığı dönemlerde, amortismana tabi iktisadi kıymetlerin ve bunlara ait birikmiş amortismanların ilan edilen yeniden değerleme oranıyla güncellenmesine imkân verir. Düzenleme 7338 sayılı Kanunla getirilmiş, uygulama esasları 537 Sıra No.lu VUK Genel Tebliği ile belirlenmiştir (Resmî Gazete 14.05.2022). Değerleme isteğe bağlıdır ve vergi ödemesi doğurmaz; asıl etkisi, kıymetin yeni değeri üzerinden daha yüksek amortisman ayrılması ve satışta kazancın daha gerçekçi hesaplanmasıdır.</p>
<p>Yeniden değerleme yapabilecek olanlar <strong>tam mükellef ve bilanço esasına göre defter tutan</strong> gelir ve kurumlar vergisi mükellefleridir; kollektif, adi komandit ve adi şirketler de buna dahildir. Dar mükellefler, işletme hesabı esasına göre defter tutanlar, serbest meslek kazanç defteri tutanlar, münhasıran altın ve gümüş alım satımı veya imalatı ile uğraşanlar ve defterlerini Türk parası dışında bir para birimiyle tutanlar kapsam dışıdır.</p>

<h2>Hangi kıymetler değerlenir?</h2>
<p>Değerleme yapılan dönem sonunda bilançoda kayıtlı, amortismana tabi maddi ve maddi olmayan duran varlıklar (binalar, makineler, taşıtlar, demirbaşlar, özel maliyetler, haklar) ile bunların birikmiş amortismanları değerlenir. Aşağıdakiler değerlenemez; hesaplayıcıda bu türlerden biri seçilirse hata verilir:</p>
<ul>
<li>Arsa ve araziler (amortismana tabi olmadıkları için),</li>
<li>Stoklar ve alım satım ya da inşa işiyle uğraşanların emtia niteliğindeki kıymetleri,</li>
<li>Sat-kirala-geri al işlemine veya kira sertifikası ihracına konu kıymetler,</li>
<li>Değerlemenin yapıldığı hesap döneminde aktife giren kıymetler (izleyen dönemden itibaren değerlenebilir),</li>
<li>Yapılmakta olan yatırımlar (aktifleştirildikleri dönemden sonra değerlenebilir).</li>
</ul>
<p>Değerlemede yasal defter kayıtları esas alınır. Maliyete eklenen kur farkları ve kredi faizleri aktifleştirildikleri dönem dışında değerlemeye konu edilmez. Önceki yıllarda hiç ya da eksik amortisman ayrılmışsa, ayrılmayan amortisman <strong>ayrılmış sayılır</strong>. Hesaplayıcıda kıymetin aktife giriş yılını ve normal amortisman oranını girerseniz birikmiş amortisman, ayrılması gereken tutarın altındaysa bu tutara tamamlanır (normal yöntem ve tam yıl varsayımıyla; azalan bakiyeler veya kıst amortisman uyguladıysanız birikmiş amortismanı kendiniz girin).</p>

<h2>Yeniden değerleme oranı nasıl belirlenir?</h2>
<p>Hesap dönemi sonunda yapılan değerlemede, VUK mük. 298/B uyarınca Bakanlıkça ilan edilen <strong>yeniden değerleme oranı</strong> kullanılır. Bu oran Yİ-ÜFE\'nin Ekim ayı itibarıyla önceki yılın aynı dönemine göre ortalama değişimidir. Geçici vergi dönemlerinde değerleme yapılacaksa Yİ-ÜFE\'nin 3, 6 ve 9 aylık değişimiyle bulunan ve Kurumlar Vergisi Kanunu sirküleriyle duyurulan oranlar uygulanır. Kıymetin hangi ay alındığına göre ayrı endeks ya da kıst oran uygulanmaz; yıl içinde alınan bir kıymet de (aktife giriş yılı değerleme yılı değilse) tam oranla değerlenir.</p>
<table>
<thead><tr><th>Dönem</th><th>2025</th><th>2026</th></tr></thead>
<tbody>
<tr><td>1. geçici dönem</td><td>%3,30 (KVK Sirküleri 68)</td><td>%4,19 (KVK Sirküleri 72)</td></tr>
<tr><td>2. geçici dönem</td><td>%9,23 (KVK Sirküleri 69)</td><td>%11,51 (KVK Sirküleri 73)</td></tr>
<tr><td>3. geçici dönem</td><td>%16,60 (KVK Sirküleri 70)</td><td>%19,64 (KVK Sirküleri 74)</td></tr>
<tr><td>Hesap dönemi sonu</td><td>%25,49 (585 Sıra No. VUK GT; 4. dönem KVK Sirküleri 71)</td><td>%27,83 (599 Sıra No. VUK GT; 4. dönem için de uygulanır)</td></tr>
</tbody>
</table>
<p>2026 yıl sonu oranı 599 Sıra No.lu VUK Genel Tebliğiyle (RG 24.11.2026, 33440) %27,83 olarak ilan edilmiştir; tebliğe göre bu oran 2026 yılının son geçici vergi dönemi için de uygulanır. 31.12.2023 ve 31.12.2024 tarihli bilançolarda enflasyon düzeltmesi zorunlu olduğundan bu yıl sonlarında mük. 298/Ç değerlemesi yapılamamıştır; bu nedenle hesaplayıcı 2025 ve sonraki yılları içerir (2024 için ilan edilen %43,93 oran, 574 Sıra No. VUK GT, parasal hadlerin güncellenmesinde kullanılmıştır). 7571 sayılı Kanunla eklenen VUK geçici 37. madde uyarınca 2025, 2026 ve 2027 hesap dönemlerinde (geçici vergi dönemleri dahil) enflasyon düzeltmesi yapılmaz ve bu dönemler 298/Ç bakımından düzeltme şartlarının oluşmadığı dönem sayılır. Madde metnine göre bu hükümler geçici 33. maddenin dördüncü fıkrası kapsamındaki mükellefler (bankalar, 6361 sayılı Kanun kapsamındaki finansal kiralama, faktoring ve finansman şirketleri ile benzeri finans kuruluşları) hakkında da uygulanır; ilk iki fıkra ise mük. 298/A-9 kapsamındaki mükellefler (münhasıran altın ve gümüş alım satımı ve imalatıyla uğraşanlar) için geçerli değildir. Bu gruplarda bulunan mükellefler, yeniden değerleme imkânını ve uygulanacak dönemi kendi özel hükümleri, ilgili tebliğ ve sirkülerler ışığında ayrıca kontrol etmelidir.</p>

<h2>Brüt değer, birikmiş amortisman ve özel fon nasıl güncellenir?</h2>
<ul>
<li>Yeniden değerlenmiş brüt değer = brüt değer × (1 + oran)</li>
<li>Yeniden değerlenmiş birikmiş amortisman = birikmiş amortisman × (1 + oran)</li>
<li>Değer artışı (özel fon) = net defter değeri × oran = yeni net değer − eski net değer</li>
<li>Yıllık amortisman = yeniden değerlenmiş brüt değer × normal amortisman oranı</li>
</ul>
<p>Esas alınan değerler, değerlemenin yapıldığı dönemin başındaki kayıtlı değerlerdir; cari dönem amortismanı değerlemeden sonra, yeni değer üzerinden ayrılır. Aynı yıl içinde bir geçici dönemde değerleme yaptıysanız sonraki dönemde yeni oran yine <strong>yıl başı değerine</strong> uygulanır ve yalnızca önceki dönemde kaydedilen artışı aşan fark kaydedilir. Geçici dönemlerde amortisman kıst hesaplanır: 1. dönemde yıllık tutarın 1/4\'ü, 2. dönemde 2/4\'ünden 1. dönemde ayrılan tutar düşülerek kalan kısım ayrılır.</p>

<h2>537 Sıra No.lu Tebliğdeki makine örneği</h2>
<p>537 Sıra No.lu Tebliğdeki örnekte maliyeti 200.000 TL olan bir makinenin birikmiş amortismanı 70.000 TL\'dir (bir yıl ayrılmayan amortisman ayrılmış sayılmıştır), oran %15\'tir:</p>
<table>
<thead><tr><th>Kalem</th><th>Değerleme öncesi</th><th>Değerleme sonrası</th></tr></thead>
<tbody>
<tr><td>Makine (brüt)</td><td>200.000,00 TL</td><td>230.000,00 TL</td></tr>
<tr><td>Birikmiş amortisman</td><td>70.000,00 TL</td><td>80.500,00 TL</td></tr>
<tr><td>Net değer</td><td>130.000,00 TL</td><td>149.500,00 TL</td></tr>
</tbody>
</table>
<p>Değer artışı 130.000 × %15 = <strong>19.500 TL</strong>\'dir. Makinenin normal amortisman oranı %5 olduğundan izleyen yılın amortismanı 230.000 × %5 = 11.500 TL\'dir. Yevmiye kaydı:</p>
<table>
<thead><tr><th>Hesap</th><th>Borç</th><th>Alacak</th></tr></thead>
<tbody>
<tr><td>253 Tesis, Makine ve Cihazlar</td><td>30.000,00</td><td></td></tr>
<tr><td>257 Birikmiş Amortismanlar (-)</td><td></td><td>10.500,00</td></tr>
<tr><td>522 MDV Yeniden Değerleme Artışları</td><td></td><td>19.500,00</td></tr>
</tbody>
</table>
<p>Tebliğin geçici dönem örneğinde yıl başı brüt değeri 2.265.070 TL, birikmiş amortismanı 679.521 TL olan makine 1. geçici dönemde %5 ile değerlenmiş ve 79.277,45 TL artış kaydedilmiştir. 2. geçici dönemde %9 oranı yine yıl başı değerine uygulanır: 2.265.070 × 1,09 = 2.468.926,30 TL; toplam artış 142.699,41 TL\'dir ve 1. dönemde kaydedilen tutar düşülerek <strong>63.421,96 TL</strong> fark kaydedilir. Faydalı ömrü 10 yıl olan makinenin 2. dönem amortismanı 2.468.926,30 × %10 × 2/4 = 123.446,32 TL kümülatif tutardan 1. dönemde ayrılan 59.458,09 TL düşülerek 63.988,23 TL bulunur.</p>

<h2>Özel fon ne zaman kazanca eklenir?</h2>
<p>Değer artışı pasifte özel fon hesabında (uygulamada 522 MDV Yeniden Değerleme Artışları) gösterilir. Fon sermayeye eklenebilir. Fon, sermayeye ilave dışında başka bir hesaba aktarılır veya işletmeden çekilirse aktarıldığı ya da çekildiği dönemin kazancı sayılır. Kıymet satılır veya başka şekilde elden çıkarılırsa fondaki tutar, birikmiş amortisman gibi işlem görür ve kazanca eklenir: Tebliğdeki örnekte kayıtlı değeri 500.000 TL, birikmiş amortismanı 275.000 TL ve fonu 35.000 TL olan kıymet 600.000 TL\'ye satıldığında satış kazancı 375.000 + 35.000 = 410.000 TL\'dir.</p>

<h2>Değerleme yapılmayan yıl sonradan telafi edilebilir mi?</h2>
<ul>
<li>Değerleme her yıl ayrı bir tercihtir; bir yıl yapılmayan değerleme sonraki yıllarda geriye dönük telafi edilemez.</li>
<li>Geçici dönemde değerleme yapmak, yıl sonunda da yapma zorunluluğu getirmez; ancak yapılırsa yıl sonu oranı yıl başı değerine uygulanır.</li>
<li>Değerlenen kıymetler ve fon tutarları envanter defterinde ayrıntılı olarak gösterilmelidir.</li>
<li>Hesaplayıcı tahmini sonuç verir; yasal kayıtlarınızı ve oranın ilan edilen değerini beyanname öncesi kontrol edin.</li>
</ul>

<p>Değerleme öncesi birikmiş amortisman, <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> tablosunda yer alır.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> mük. 298/B ve 298/Ç, geçici 37. madde (7571 sayılı Kanun, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251225.htm">RG 25.12.2025</a>)</li>
<li><a href="https://www.alomaliye.com/2022/05/12/vergi-usul-kanunu-genel-tebligi-sira-no-537/" rel="noopener">537 Sıra No.lu VUK Genel Tebliği</a> (<a href="https://www.resmigazete.gov.tr/eskiler/2022/05/20220514.htm">RG 14.05.2022, 31835</a>)</li>
<li>585 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/11/20251127.htm">RG 27.11.2025, 33090</a>): 2025 yeniden değerleme oranı %25,49</li>
<li><a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124-3.htm" rel="noopener">599 Sıra No.lu VUK Genel Tebliği</a> (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">RG 24.11.2026, 33440</a>): 2026 yeniden değerleme oranı %27,83</li>
<li>5520 sayılı KVK Sirküleri 68–74: geçici vergi dönemi yeniden değerleme oranları</li>
</ul>
<p>Son kontrol tarihi: 01.12.2026.</p>',
];
