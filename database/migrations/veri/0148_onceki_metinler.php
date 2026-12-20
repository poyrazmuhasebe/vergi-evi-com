<?php
declare(strict_types=1);

// Migration 0148 öncesi varsayılan metinler (dondurulmuş): sadeleştirmenin sayı, bağlantı, formül ve SSS kaybetmediğini test denetler
// (dev/tests/_sayfa_fotograflari_bordro_dogrulama.php); 0148 özetleri bu metinlerin sha256 değeridir. Elle değiştirilmez.
return [
    'isten-cikis-hesaplama' => '<h2>İşten çıkışta hangi ödemeler yapılır?</h2>
<p>İş sözleşmesi sona erdiğinde işçiye çıkış nedenine göre dört kalem ödenebilir: <strong>kıdem tazminatı</strong> (1475 sayılı Kanun md. 14), <strong>ihbar tazminatı</strong> (4857 md. 17), <strong>kullanılmamış yıllık izin ücreti</strong> (4857 md. 59) ve çıkış ayında çalışılan günlerin <strong>kıst ücreti</strong>. Bu araç dördünü aynı anda hesaplar. Kıdem tazminatından yalnız damga vergisi kesilir; diğer üç kalem ücret sayılır ve çıkış ayının bordrosunda birlikte vergilendirilir.</p>
<table>
<thead><tr><th>Çıkış nedeni</th><th>Kıdem</th><th>İhbar</th><th>İzin ücreti ve son maaş</th></tr></thead>
<tbody>
<tr><td>İşveren bildirim süresi vermeden feshetti</td><td>Var (1 yıl şartıyla)</td><td>Var</td><td>Var</td></tr>
<tr><td>İşveren bildirim süresini kullandırdı; emeklilik, askerlik, evlilik, işçinin haklı feshi, ölüm</td><td>Var (1 yıl şartıyla)</td><td>Yok</td><td>Var</td></tr>
<tr><td>İstifa ya da işverenin 25/II (ahlak ve iyi niyet) feshi</td><td>Yok</td><td>Yok</td><td>Var</td></tr>
</tbody>
</table>

<h2>Tazminat hesaplama adım adım: kıdem, ihbar, izin ve son maaş</h2>
<ol>
<li>Hizmet süresi giriş ve çıkış günü dahil yıl, ay, gün olarak bulunur.</li>
<li>Kıdem tazminatı min(giydirilmiş ücret, çıkış tarihindeki tavan) × (yıl + ay/12 + gün/365) olarak hesaplanır; brüt tutardan binde 7,59 damga vergisi düşülür.</li>
<li>İhbar tazminatında giydirilmiş ücretin 30\'da biri bildirim süresinin gün sayısıyla çarpılır: giydirilmiş ücret / 30 × bildirim süresi (hizmet 6 aydan az 2 hafta, 1,5 yıla kadar 4, 3 yıla kadar 6, daha fazlası 8 hafta) × 7.</li>
<li>Kullanılmamış izin ücreti giydirilmiş değil çıplak ücretle bulunur: çıplak brüt ücret / 30 × kullanılmamış izin günü.</li>
<li>Çıkış ayında çalışılan günlerin ücreti de aynı günlük ücretle hesaplanır: çıplak brüt ücret / 30 × çalışılan gün (ay 30 gün kabul edilir).</li>
<li>Son maaş, izin ücreti ve ihbar çıkış ayının tek bordrosunda toplanır. SGK primi yalnız son maaş ve izin ücretinden kesilir; prime esas kazanç üst sınırı <strong>günlük üst sınır × çalışılan gün</strong> olarak uygulanır (5510 md. 82; 2026\'da 9.909 TL × gün). Gelir vergisi kümülatif matrahla ücret tarifesinden bulunur; çıkış ayının asgari ücret gelir ve damga vergisi istisnası bir kez düşülür.</li>
</ol>

<h2>Hangi kalemden hangi kesinti yapılır?</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Kesinti</th></tr></thead>
<tbody>
<tr><td>Kıdem</td><td>min(ücret + ekler, tavan) × (yıl + ay/12 + gün/365)</td><td>Damga vergisi</td></tr>
<tr><td>İhbar</td><td>(ücret + ekler) / 30 × hafta × 7</td><td>GV + damga (SGK yok)</td></tr>
<tr><td>İzin ücreti</td><td>ücret / 30 × gün</td><td>SGK + işsizlik + GV + damga</td></tr>
<tr><td>Son maaş</td><td>ücret / 30 × çalışılan gün</td><td>SGK + işsizlik + GV + damga</td></tr>
<tr><td>SGK matrahı</td><td colspan="2">min(son maaş + izin, günlük üst sınır × çalışılan gün)</td></tr>
</tbody>
</table>

<h2>Üç çıkış örneği: bildirimsiz fesih, istifa, yüksek ücret</h2>
<p>Birinci örnekte işveren sözleşmeyi bildirimsiz feshediyor. Giriş 15.03.2018, çıkış 20.09.2026, brüt 45.000 TL, düzenli ek 3.000 TL, Eylül\'de 20 gün çalışma, 12 gün kullanılmamış izin, önceki kümülatif matrah 306.000 TL. Hizmet 8 yıl 6 ay 6 gün; kıdem 408.789,04 TL (net 405.686,33 TL). Son maaş 30.000 TL, izin 18.000 TL, ihbar 89.600 TL. SGK matrahı 48.000 TL (sınır 9.909 × 20 = 198.180 TL); SGK ve işsizlik 7.200 TL. Gelir vergisi 28.628,00 − 5.615,10 istisna = 23.012,90 TL; damga 1.044,38 − 250,70 = 793,68 TL. Ücret kalemlerinin neti 106.593,42 TL; <strong>toplam net 512.279,75 TL</strong>.</p>
<p>İkinci örnek, asgari ücretle çalışan işçinin istifası: çıkış 15.04.2026, 15 gün, 10 gün izin. Kıdem ve ihbar yoktur. Son maaş 16.515 TL, izin 11.010 TL; kesintiler sonrası gelir ve damga vergisi istisnayla sıfırlanır, <strong>net 23.396,25 TL</strong>.</p>
<p>Üçüncü örnekte ücret yüksek ve çıkış ayın başında, ay kısmi: giriş 01.07.2023, çıkış 10.07.2026, brüt 250.000 TL, 20 gün izin. Kıdem tavanla 223.209,61 TL; SGK\'ya tabi ücret ve izin ücreti toplamı 250.000 TL\'dir, ama SGK matrahı 99.090 TL ile sınırlanır (9.909 × 10 gün). Aylık tavan (297.270 TL) kullanılsaydı matrah 250.000 TL olur, SGK ve işsizlik kesintisi (250.000 − 99.090) × %15 = 22.636,50 TL fazla çıkardı. <strong>Toplam net 695.036,46 TL</strong>.</p>

<h2>İşten çıkış tazminatında sık yapılan beş hata</h2>
<table>
<thead><tr><th>Yanlış uygulama</th><th>Doğrusu</th></tr></thead>
<tbody>
<tr><td>İhbar tazminatından SGK primi kesmek</td><td>İhbar tazminatı prime esas kazanca girmez (5510 md. 80); yalnız gelir ve damga vergisi kesilir.</td></tr>
<tr><td>İzin ücretini giydirilmiş ücretle hesaplamak</td><td>Kullanılmamış izin ücreti çıplak ücretle hesaplanır.</td></tr>
<tr><td>Kısmi ayda aylık SGK tavanını kullanmak</td><td>Üst sınır günlüktür; ayın bir kısmında çalışılmışsa sınır gün sayısıyla orantılı düşer.</td></tr>
<tr><td>Asgari ücret istisnasını her kaleme ayrı uygulamak</td><td>İstisna aynı ayda ödenen tüm ücretlerin toplamına bir kez uygulanır (319 Seri No.lu GVK Genel Tebliği md. 4/5).</td></tr>
<tr><td>Kümülatif matrahı unutmak</td><td>Yıl içinde yüksek dilime geçildiyse vergi artar; boş bırakırsanız önceki ayların aynı ücretle geçtiği varsayılır.</td></tr>
</tbody>
</table>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1475&amp;MevzuatTur=1&amp;MevzuatTertip=5">1475 sayılı İş Kanunu</a> md. 14 (kıdem tazminatı; 4857 geçici md. 6 ile yürürlükte).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 17 (bildirim süreleri), md. 59 (kullanılmamış izin ücreti).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80 (prime esas kazanç), md. 82 (alt ve üst sınır; 7566 s.K. ile üst sınır 9 kat).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 23/18 (asgari ücret istisnası), md. 25/7 (kıdem tazminatı istisnası), md. 61 ve 103; 319 Seri No.lu GVK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2022/01/20220127.htm">RG 27.01.2022</a>).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (1) sayılı tablo IV/1-b.</li>
</ul>
<p>Hesaplama bilgilendirme amaçlıdır; kesin tutar bordro ve iş sözleşmesine göre işverence belirlenir. Fazla mesai, hafta tatili ve bayram alacakları, iş arama izni ücreti, kötü niyet ve işe iade tazminatı, engelli indirimi, teşvikler ve emekli çalışanların SGDP kesintisi hesaba girmez. İşçinin bildirim süresine uymadan istifasında işçinin işverene ihbar tazminatı borcu doğabilir; araç bunu hesaplamaz. Son kontrol: 01.12.2026.</p>
<p>İlgili araçlar: <a href="/araclar/kidem-tazminati-hesaplama">Kıdem Tazminatı Hesaplama</a>, <a href="/araclar/ihbar-tazminati-hesaplama">İhbar Tazminatı Hesaplama</a>, <a href="/araclar/yillik-izin-hesaplama">Yıllık İzin Hesaplama</a>, <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a>, <a href="/araclar/sgk-isten-cikis-kodlari">SGK İşten Çıkış Kodları</a>, <a href="/araclar/issizlik-maasi-hesaplama">İşsizlik Maaşı Hesaplama</a> (işveren feshinde ödenek hakkı), <a href="/araclar/asgari-ucret-hesaplama">Asgari Ücret Hesaplama</a>.</p>',
    'ihbar-tazminati-hesaplama' => '<h2>İhbar tazminatı nasıl hesaplanır?</h2>
<p>Belirsiz süreli iş sözleşmesini feshetmek isteyen taraf, karşı tarafa önceden bildirimde bulunmak zorundadır. Bildirim süresine uymadan sözleşmeyi sona erdiren taraf, bu sürenin ücreti tutarında <strong>ihbar tazminatı</strong> öder. Uygulamada en sık karşılaşılan durum, işverenin işçiyi bildirim süresi tanımadan ya da bu sürenin ücretini peşin ödemeden işten çıkarmasıdır.</p>
<p>Hesap için önce işçinin aynı işverendeki hizmet süresi bulunur, bu süreye karşılık gelen bildirim haftası belirlenir ve haftalar gün sayısına çevrilerek günlük giydirilmiş ücretle çarpılır.</p>

<h2>İhbar süresi kaç hafta?</h2>
<table>
<tr><th>Hizmet süresi</th><th>Bildirim süresi</th><th>Gün</th></tr>
<tr><td>6 aydan az</td><td>2 hafta</td><td>14</td></tr>
<tr><td>6 ay – 1,5 yıl</td><td>4 hafta</td><td>28</td></tr>
<tr><td>1,5 yıl – 3 yıl</td><td>6 hafta</td><td>42</td></tr>
<tr><td>3 yıldan fazla</td><td>8 hafta</td><td>56</td></tr>
</table>
<p>Bu süreler asgaridir; iş sözleşmesi veya toplu iş sözleşmesiyle artırılabilir, azaltılamaz. Sözleşmenizde daha uzun bir süre yazıyorsa onu hesaplayıcının gelişmiş ayarlarına hafta olarak girin. Hizmet süresi, işe giriş ve çıkış günleri dahil sayılır.</p>

<h2>Brüt ve net tutar formülü</h2>
<p><code>Brüt ihbar tazminatı = giydirilmiş aylık brüt ücret / 30 × bildirim haftası × 7</code></p>
<p><code>Net ihbar tazminatı = brüt − gelir vergisi − damga vergisi</code></p>
<p>Giydirilmiş ücret; son brüt ücrete yemek, yol, düzenli prim ve ikramiyenin aylık karşılığı gibi süreklilik gösteren ödemelerin eklenmesiyle bulunur. Kıdem tazminatından farklı olarak ihbar tazminatında tavan yoktur. İhbar tazminatı ücret niteliğinde sayıldığı için gelir vergisine ve binde 7,59 damga vergisine tabidir; SGK primi kesilmez. Gelir vergisi, çalışanın yıl içinde oluşan kümülatif matrahına eklenerek ücret tarifesinden hesaplanır; bu yüzden aynı tutar, yılın başında ödendiğinde %15, yılın sonunda %27 veya daha yüksek dilimden vergilendirilebilir.</p>

<h2>2 yıl 9 ay çalışan işçinin ihbar tazminatı</h2>
<p>01.02.2024\'te işe başlayan ve 31.10.2026\'da bildirimsiz olarak işten çıkarılan bir çalışanın brüt ücreti 40.000 TL, düzenli ek ödemeleri aylık 2.000 TL olsun. Ocak–Ekim bordrolarından oluşan kümülatif gelir vergisi matrahı 340.000 TL\'dir.</p>
<ol>
<li>Hizmet süresi 2 yıl 9 ay 0 gündür; 1,5 ile 3 yıl arasında olduğu için bildirim süresi <strong>6 hafta (42 gün)</strong>.</li>
<li>Giydirilmiş ücret 42.000 TL, günlük ücret 42.000 / 30 = 1.400 TL.</li>
<li>Brüt ihbar tazminatı: 1.400 × 42 = <strong>58.800,00 TL</strong>.</li>
<li>Gelir vergisi: 340.000 TL matrah ikinci dilimde (%20) olduğundan ve 58.800 TL eklendiğinde 400.000 TL sınırı aşılmadığından 58.800 × %20 = 11.760,00 TL.</li>
<li>Damga vergisi: 58.800 × 0,00759 = 446,29 TL.</li>
<li>Net ihbar tazminatı: 58.800 − 11.760 − 446,29 = <strong>46.593,71 TL</strong>.</li>
</ol>

<h2>İhbar tazminatı hangi fesihte doğmaz?</h2>
<ul>
<li>İşçi bildirim süresine uymadan istifa ederse ihbar tazminatını işverene öder; hesap aynı formülle yapılır.</li>
<li>Haklı nedenle fesihlerde (İş Kanunu md. 24 ve 25) bildirim süresi aranmaz, ihbar tazminatı doğmaz. Belirli süreli sözleşmenin süresinin bitmesiyle sona ermesinde de ihbar tazminatı yoktur.</li>
<li>Bildirim süresi boyunca çalıştırılan işçiye tazminat ödenmez; işçiye bu sürede günde en az iki saat iş arama izni verilmelidir.</li>
<li>Kümülatif matraha çıkış ayının normal ücretini de ekleyin. Asgari ücret gelir ve damga vergisi istisnasının o ayın normal ücretinde tamamen kullanıldığı varsayılır. GİB özelgesine göre o ayın istisnasından artan kısım ihbar tazminatına uygulanabilir; artan istisna varsa gerçek vergi daha düşük olur.</li>
<li>Hizmet süresi tam 6 ay olan işçide 4 hafta, tam 3 yıl olanda 6 hafta, 3 yılı bir gün bile aşanda 8 hafta uygulanır. Kanun metni 1,5 yıl sınırında hem 4 hem 6 haftalık okumaya elverişlidir; araç tam 1,5 yılda 6 hafta uygular, 4 hafta da savunulabilir. Sınırı çözen bir Yargıtay kararı ya da resmî açıklama bulunmadığından bu durumda sözleşmenizi de kontrol edin.</li>
<li>Deneme süresi içinde (İş Kanunu md. 15) taraflar sözleşmeyi bildirim süresine gerek olmadan feshedebilir; bu nedenle deneme süresinde ihbar tazminatı doğmaz.</li>
<li>Kıdem tazminatına da hak kazanıldıysa ihbar ve kullanılmamış izin ücretiyle birlikte <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı hesaplama</a> sayfasında tek sonuçta görünür; tavan yalnız kıdem tutarına uygulanır.</li>
</ul>

<p>Fesih türünün SGK\'ya hangi kodla bildirildiği <a href="/araclar/sgk-isten-cikis-kodlari">SGK işten çıkış kodları</a> listesinde yazılı. Kıdem ve ihbar tazminatı, kullanılmamış izin ücreti ve son ay maaşı ise <a href="/araclar/isten-cikis-hesaplama">işten çıkış hesaplama</a> sayfasında tek hesapta çıkar.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 17 (süreli fesih ve bildirim süreleri), md. 24 ve 25 (haklı nedenle fesih), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">Gelir Vergisi Kanunu</a> md. 61 ve 103 (ücret ve tarife), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>\'na ekli (1) sayılı tablo. 2026 gelir vergisi tarifesi, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">31.12.2025 tarihli ve 33124 (5. Mükerrer) sayılı Resmî Gazete</a>\'de yayımlanan 332 Seri No.lu Gelir Vergisi Genel Tebliği ile belirlenmiştir. Ücret makbuzlarında damga vergisi oranı binde 7,59\'dur (488 sayılı Kanun\'a ekli (1) sayılı tablo, IV/1-b). Kaynak ve kontrol tarihi 22.11.2026: KPMG Türkiye 2026 gelir vergisi dilimleri bülteni ve damga vergisi oranları tablosu, mevzuat.gov.tr\'deki 4857 sayılı Kanun metni.</p>',
    'issizlik-maasi-hesaplama' => '<h2>İşsizlik maaşını kimler alabilir?</h2>
<p>Halk arasında işsizlik maaşı denen ödeme, 4447 sayılı İşsizlik Sigortası Kanunu\'ndaki <strong>işsizlik ödeneğidir</strong>. İş sözleşmesi kendi isteği ve kusuru dışında sona eren sigortalıya, yeni bir iş bulana kadar belirli bir süre İŞKUR tarafından ödenir. Kaynağı, çalışırken brüt ücretten kesilen işsizlik sigortası primidir; bu nedenle ödenek bir sosyal yardım değil, sigorta hakkıdır.</p>
<p>Kanunun 51. maddesine göre ödeneğe hak kazanmak için şu şartların birlikte sağlanması gerekir:</p>
<ol>
<li>İş sözleşmesi işçinin isteği ve kusuru dışında sona ermiş olmalıdır. İşverenin bildirimli veya bildirimsiz feshi (ahlak ve iyiniyet kurallarına aykırılık hariç), işçinin 4857 sayılı Kanun md. 24\'e göre haklı nedenle feshi, belirli süreli sözleşmenin süresinin bitmesi, işyerinin kapanması, el değiştirmesi ve özelleştirme bu kapsamdadır.</li>
<li>Fesihten önceki son 120 gün boyunca kesintisiz hizmet akdine tabi çalışılmış olmalıdır.</li>
<li>Fesihten önceki son 3 yılda en az 600 gün işsizlik sigortası primi ödenmiş olmalıdır.</li>
<li>Fesihten itibaren 30 gün içinde İŞKUR\'a başvurulmalıdır (e-Devlet, İŞKUR internet sitesi, İŞKUR Mobil veya hizmet merkezi).</li>
</ol>
<p>Haklı bir neden olmadan istifa eden ya da sözleşmesi 4857 sayılı Kanun md. 25/II kapsamında ahlak ve iyiniyet kurallarına aykırılık nedeniyle feshedilen kişi ödenek alamaz. Araç bu iki durumda "hak yok" sonucunu ve gerekçesini gösterir.</p>

<h2>Prim gününe göre kaç ay ödenir?</h2>
<p>Ödenek süresi, son 3 yıldaki prim gün sayısına göre belirlenir (md. 50/1):</p>
<table>
<thead><tr><th>Son 3 yıldaki prim günü</th><th>Ödenek süresi</th></tr></thead>
<tbody>
<tr><td>600 – 899 gün</td><td>180 gün (6 ay)</td></tr>
<tr><td>900 – 1.079 gün</td><td>240 gün (8 ay)</td></tr>
<tr><td>1.080 gün</td><td>300 gün (10 ay)</td></tr>
</tbody>
</table>
<p>Eşikler kesindir: 899 gün prim 180 günlük, 900 gün prim 240 günlük hak doğurur. 599 gün primde hak oluşmaz. Son 3 yıl içinde ayda en fazla 30 gün sayıldığı için girilebilecek en yüksek değer 1.080 gündür.</p>

<h2>İşsizlik maaşı nasıl hesaplanır?</h2>
<ol>
<li>Fesihten önceki son 4 ayın prime esas brüt kazançları toplanır ve 4\'e bölünerek aylık ortalama bulunur. Bu tutarlar hizmet dökümündeki (SGK aylık prim ve hizmet belgesi) prime esas kazançlardır; ikramiye ve fazla mesai o ayın prime esas kazancına girmişse hesaba katılır.</li>
<li>Aylık ortalamanın <strong>%40\'ı</strong> brüt aylık ödenektir. Günlük ödenek bu tutarın 30\'da biridir.</li>
<li>Brüt aylık ödenek, aylık brüt asgari ücretin <strong>%80\'ini</strong> aşamaz. 2026 yılında brüt asgari ücret 33.030,00 TL olduğundan üst sınır 26.424,00 TL\'dir. Araç üst sınırı her ödemenin tarihindeki asgari ücretten hesaplar; tutarı ayrıca saklamaz.</li>
<li>Ödenekten yalnızca <strong>damga vergisi</strong> (binde 7,59) kesilir. Gelir vergisi ve SGK primi kesilmez; ücretlerdeki asgari ücret damga vergisi istisnası ödenekte uygulanmaz.</li>
</ol>
<p><code>Aylık brüt ödenek = min(Son 4 ay brüt toplamı / 4 × %40 ; Brüt asgari ücret × %80)</code><br><code>Net ödenek = Brüt ödenek − Brüt ödenek × 7,59 / 1.000</code></p>

<h2>750 gün primi olan çalışanın ödeneği (aylık kazanç 55.000 TL)</h2>
<p>Son 4 ayda her ay 55.000 TL brüt kazancı olan, işveren tarafından işten çıkarılan ve son 3 yılda 750 gün primi bulunan bir çalışan için:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Son 4 ay brüt kazanç toplamı</td><td>220.000,00 TL</td></tr>
<tr><td>Aylık ortalama brüt kazanç</td><td>55.000,00 TL</td></tr>
<tr><td>Brüt aylık ödenek (%40)</td><td>22.000,00 TL</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>166,98 TL</td></tr>
<tr><td>Net aylık ödenek</td><td>21.833,02 TL</td></tr>
<tr><td>Ödenek süresi (750 gün prim)</td><td>180 gün (6 ay)</td></tr>
<tr><td>Toplam net ödenek</td><td>130.998,12 TL</td></tr>
</tbody>
</table>
<p>Aylık ortalama kazanç asgari ücret (33.030 TL) olan kişinin ödeneği 13.212,00 TL brüt, 13.111,72 TL nettir. Ortalama kazancı 80.000 TL olan kişide %40 oranı 32.000 TL eder; bu tutar üst sınırı aştığı için ödenek 26.424,00 TL brüt, 26.223,44 TL net olarak ödenir. Bu üç tutar İŞKUR\'un 2026 örnekleriyle aynıdır.</p>

<h2>Geç başvuru ve ödeme günleri</h2>
<p>Başvuru, iş sözleşmesinin sona erdiği günden itibaren 30 gün içinde yapılmalıdır. Mücbir sebep olmadan geç kalınan her gün toplam hak süresinden düşülür (md. 48). Örneğin 02.11.2026\'da işten çıkarılan ve 180 günlük hakkı olan kişi 12.12.2026\'da başvurursa son başvuru günü olan 02.12.2026\'dan sonra 10 gün gecikmiş olur ve 170 gün ödenek alır. Aynı örnekte aylık brüt ödenek 22.000 TL ise son ödeme 20 günlük, yani 14.666,67 TL brüt olur.</p>
<p>İşsizlik ödeneği her ayın 5\'inde aylık olarak hak sahibinin kendisine ödenir. İŞKUR başvuruları izleyen ayın sonuna kadar sonuçlandırır; araç ilk ödemenin başvurunun izleyen ayının 5\'inde yapılacağını varsayarak takvimi tahmini gösterir. Başvurunun sonuçlanma tarihine ve ilk ayın kısmi ödenmesine göre gerçek takvim bir ay kayabilir. Kesin ödeme günü ve tutarı İŞKUR\'un hak sahipliği bildiriminde yer alır.</p>

<h2>Ödenek hangi durumlarda kesilir?</h2>
<ul>
<li>Brüt kazanç olarak işverenin bordroda gösterdiği prime esas kazancı girin. Kazancı bilmiyorsanız son 4 ayın tutarları e-Devlet\'teki SGK hizmet dökümünde yer alır.</li>
<li>Ödenek alırken yeni bir işe girmek, kendi adına çalışmaya başlamak, yaşlılık aylığı bağlanması veya İŞKUR\'un önerdiği uygun işi haklı neden olmadan reddetmek gibi durumlarda ödeme kesilir.</li>
<li>Ödenek alınan süre boyunca genel sağlık sigortası primleri İşsizlik Sigortası Fonu\'ndan ödenir; ödenek alınan süre emeklilik için prim günü sayılmaz.</li>
<li>Asgari ücret yıl içinde değişirse üst sınır da değişir. Araç, ödeme tarihinde yürürlükte olan asgari ücreti kullanır; henüz açıklanmamış bir artışı hesaba katamaz.</li>
<li>Kıdem ve ihbar tazminatı işsizlik ödeneğine engel değildir. İkisinin tutarı <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı</a> ve <a href="/araclar/ihbar-tazminati-hesaplama">ihbar tazminatı</a> sayfalarında hesaplanır.</li>
<li>Sonuç bilgi amaçlıdır; hak sahipliği ve tutar İŞKUR\'un SGK kayıtları üzerinden yaptığı incelemeyle kesinleşir.</li>
</ul>

<p>İş sözleşmesi sürerken çalışma süresi azaltıldıysa ilgili hesap ayrı: <a href="/araclar/kisa-calisma-odenegi-hesaplama">kısa çalışma ödeneği hesaplama</a>.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 48 (başvuru ve gecikme), md. 50 (ödenek süresi, tutarı, üst sınır, damga vergisi dışında kesinti yapılmaması, ödeme günü) ve md. 51 (hak kazanma şartları); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 17, 24 ve 25. Üst sınırın bağlı olduğu 2026 brüt asgari ücreti: Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>). Tutar örnekleri ve 2026 üst sınırı: İŞKUR, <a href="https://www.iskur.gov.tr/is-arayan/issizlik-sigortasi/issizlik-odenegi/">İşsizlik Ödeneği</a> sayfası. Oran, üst sınır oranı, süre tablosu ve başvuru süresi mevzuat değiştiğinde güncellenir. Son kontrol tarihi: 23.11.2026.</p>',
    'emekli-maasi-hesaplama' => '<h2>Emekli maaşı nasıl hesaplanır?</h2>
<p>Yaşlılık aylığı iki bileşenle hesaplanır: sigortalının çalışma hayatı boyunca elde ettiği kazançların ortalaması ve prim gün sayısına bağlı bir yüzde olan aylık bağlama oranı. 5510 sayılı Kanun\'un 29. maddesine göre 2008 sonrası hizmetler için aylık, ortalama aylık kazancın aylık bağlama oranıyla çarpılmasıyla bulunur. Bu araç, yalnızca bu formülü uygular ve sonucu kanunla belirlenen en düşük emekli aylığıyla karşılaştırır.</p>
<h2>Aylık bağlama oranı ve ortalama aylık kazanç</h2>
<ul>
<li><code>Aylık bağlama oranı = prim günü / 360 × %2</code> (üst sınır %90)</li>
<li><code>Hesaplanan aylık = ortalama aylık kazanç × aylık bağlama oranı</code></li>
<li><code>Ödenecek aylık = en yüksek(hesaplanan aylık, en düşük aylık)</code></li>
</ul>
<p><strong>Ortalama aylık kazanç</strong>, her yılın prime esas kazancının o yılın TÜFE değişimi ve gayrisafi yurt içi hasıla büyümesinin %30\'u ile aylığın bağlanacağı tarihe kadar güncellenmesiyle bulunur. Bu güncelleme yıllık resmî endekslere bağlı olduğundan araç, güncellenmiş ortalamayı sizden ister. Bilmiyorsanız son yıllardaki brüt maaşınızın ortalaması kaba bir başlangıç değeri olabilir, ancak sonuç bu varsayım kadar güvenilirdir.</p>
<h2>Prim gününe göre bağlama oranı</h2>
<p>Her 360 gün için %2 oranıyla sık karşılaşılan prim günlerinde aylık bağlama oranı şöyledir. Oran gün sayısıyla doğru orantılı arttığı için ara değerler de aynı yöntemle bulunur.</p>
<table>
<thead><tr><th>Prim günü</th><th>Yıl karşılığı</th><th>Aylık bağlama oranı</th></tr></thead>
<tbody>
<tr><td>3.600</td><td>10 yıl</td><td>%20</td></tr>
<tr><td>5.400</td><td>15 yıl</td><td>%30</td></tr>
<tr><td>7.200</td><td>20 yıl</td><td>%40</td></tr>
<tr><td>9.000</td><td>25 yıl</td><td>%50</td></tr>
<tr><td>10.800</td><td>30 yıl</td><td>%60</td></tr>
</tbody>
</table>
<h2>7.200 prim günüyle emekli maaşı (ortalama kazanç 65.000 TL)</h2>
<table>
<tbody>
<tr><td>Prim günü</td><td>7.200 gün (20 yıl)</td></tr>
<tr><td>Aylık bağlama oranı</td><td>7.200 / 360 × %2 = %40</td></tr>
<tr><td>Ortalama aylık kazanç</td><td>65.000,00 TL</td></tr>
<tr><td>Hesaplanan aylık</td><td>65.000,00 × %40 = <strong>26.000,00 TL</strong></td></tr>
</tbody>
</table>
<p>Hesaplanan tutar en düşük aylığın (Temmuz 2026 ödeme döneminden itibaren 23.552,00 TL; 7590 sayılı Kanun, Resmî Gazete 31.07.2026) üzerinde olduğundan tamamlama yapılmaz. Aynı kişinin ortalama kazancı 30.000,00 TL olsaydı aylık 12.000,00 TL çıkar, en düşük aylıkla arasındaki 11.552,00 TL fark tamamlanarak 23.552,00 TL ödenirdi.</p>
<h2>Prim günü arttıkça aylık ne kadar artar?</h2>
<p>Ortalama aylık kazancı 65.000,00 TL olan bir sigortalının aylığı, prim gününe göre şöyle değişir (en düşük aylık 23.552,00 TL):</p>
<table>
<thead><tr><th>Prim günü</th><th>Bağlama oranı</th><th>Hesaplanan aylık</th><th>Ödenecek aylık</th></tr></thead>
<tbody>
<tr><td>5.400</td><td>%30</td><td>19.500,00 TL</td><td>23.552,00 TL (4.052,00 TL tamamlama)</td></tr>
<tr><td>7.200</td><td>%40</td><td>26.000,00 TL</td><td>26.000,00 TL</td></tr>
<tr><td>9.000</td><td>%50</td><td>32.500,00 TL</td><td>32.500,00 TL</td></tr>
<tr><td>16.200</td><td>%90</td><td>58.500,00 TL</td><td>58.500,00 TL</td></tr>
<tr><td>18.000</td><td>%90 (sınır)</td><td>58.500,00 TL</td><td>58.500,00 TL</td></tr>
</tbody>
</table>
<p>Tablodan iki sonuç çıkar. Birincisi, hesaplanan aylık en düşük aylığın altında kaldığında ek prim günü ödenecek tutarı değiştirmez; bu örnekte hesaplanan aylık ancak yaklaşık 6.520 günde (bağlama oranı %36,2) en düşük aylığı geçer, o güne kadar ödenen tutar aynı kalır. İkincisi, 16.200 günden sonra bağlama oranı %90\'da sabitlendiği için fazladan çalışılan günler aylığı artırmaz. Ek her 360 prim günü aylığı ortalama kazancın %2\'si kadar, bu örnekte 1.300,00 TL artırır.</p>
<p>Eksik prim günü <a href="/araclar/borclanma-hesaplama">doğum veya askerlik borçlanmasıyla</a> tamamlanabilir; emeklilik için gereken yaş ve gün şartları <a href="/araclar/emeklilik-hesaplama">Emeklilik Hesaplama</a> sayfasındadır. Aylık bağlandıktan sonraki Ocak ve Temmuz artışları ise <a href="/araclar/emekli-zammi-hesaplama">Emekli Zammı Hesaplama</a> ile izlenir.</p>
<h2>4/b (Bağ-Kur) emekli maaşı nasıl hesaplanır?</h2>
<p>Esnaf, şirket ortağı, serbest meslek sahibi gibi kendi adına çalışanlar (5510 md. 4/1-b) için 2008 sonrası hizmetlerde aylık, 4/a ile <strong>aynı formülle</strong> hesaplanır: her 360 gün için %2 bağlama oranı (en çok %90), güncellenmiş ortalama aylık kazanç ve en düşük aylığa tamamlama (md. 29). 4/b\'de prime esas kazanç sigortalının beyan ettiği kazançtır; çoğu sigortalı alt sınırdan prim ödediği için hesaplanan aylık sıklıkla en düşük aylığa tamamlanır. Araçta "4/b (Bağ-Kur)" seçildiğinde hesap aynı kalır, yalnız aşağıdaki farklar gösterilir.</p>
<table>
<thead><tr><th>Örnek (4/b)</th><th>Hesap</th><th>Ödenecek aylık</th></tr></thead>
<tbody>
<tr><td>9.000 gün, ortalama 40.000 TL</td><td>%50 × 40.000 = 20.000,00 TL; en düşük aylığa 3.552,00 TL tamamlama</td><td>23.552,00 TL</td></tr>
<tr><td>10.800 gün, ortalama 60.000 TL</td><td>%60 × 60.000</td><td>36.000,00 TL</td></tr>
<tr><td>7.200 gün, ortalama 65.000 TL</td><td>%40 × 65.000 = 26.000,00 TL; gün şartı uyarısı</td><td>26.000,00 TL (şart sağlanınca)</td></tr>
</tbody>
</table>
<ul>
<li>2008 sonrası ilk kez sigortalı olanlarda 4/b yaşlılık aylığı için genel gün şartı 9.000 prim günüdür (4/a\'da 7.200; 5510 md. 28). Gün bunun altındaysa araç tutarı yine hesaplar ve uyarı verir; ilk sigortalılık tarihine göre geçiş hükümleri farklı gün öngörebilir.</li>
<li>Aylık bağlanması için yazılı talep tarihinde genel sağlık sigortası dahil kendi sigortalılığından prim borcu bulunmamalıdır (md. 28).</li>
<li>2008 öncesi Bağ-Kur hizmeti varsa aylık, 2008 öncesi süre için 1479 sayılı Kanun kurallarıyla, sonrası için md. 29 ile ayrı hesaplanıp gün oranında birleştirilir (geçici md. 2). 2008 öncesi kısım iki parçadır: 2000 öncesi süre için 31.12.1999\'daki gelir basamağının gösterge değeri × %70 esaslı bağlama oranı, 2000–Eylül 2008 arası için basamakların ağırlıklı ortalaması × (ilk 10 yıl %3,5, sonraki 15 yıl %2, sonrası %1,5) bağlama oranı; bulunan tutar 2008\'e ve sonra her yılın güncelleme katsayısıyla talep yılına taşınır (SGK 2011/58 sayılı Genelge). Bu hesap kişisel basamak geçmişine dayandığı için araç 2008 öncesi kısmı <strong>hesaplamaz</strong>; bu durumda sonuç eksiktir. e-Devlet\'ten 4/b hizmet dökümünüzü alıp SGK\'dan bu dökümle ön hesap isteyin.</li>
<li>Malullük aylığında bağlama oranı tavanı 4/b\'de %50\'dir (4/a\'da %40; md. 29); bu araç yaşlılık aylığını hesaplar.</li>
<li>Yurt dışı borçlanmasıyla eklenen süreler 4/b sayılır; borçlanma tutarını <a href="/araclar/borclanma-hesaplama">Borçlanma Hesaplama</a> verir.</li>
</ul>
<h2>Hesaplanan aylık neden tahmindir?</h2>
<ul>
<li>2008 öncesi hizmetin aylığı eski kurallarla (4/a\'da 506 sayılı Kanun, 4/b\'de 1479 sayılı Kanun) ayrı hesaplanıp prim günü oranında birleştirilir; 4/b ayrıntısı yukarıda. Bu kısım hesaba girmez, sonuç eksik kalır.</li>
<li>Araç tüm prim günlerine 5510 md. 29\'daki her 360 gün için %2 oranını uygular; bu, ilk kez 2008 sonrası sigortalı olanlar için geçerlidir. 2008 öncesinde sigortalı olup o tarihte 3600 prim gününü doldurmamış olanlarda, 2008 sonrası günlerin toplamı 3600 güne tamamlayan kısmına her 360 gün için %3 uygulanır (5510 geçici md. 2); bu durumda gerçek aylık daha yüksek çıkabilir.</li>
<li>En düşük aylık tutarı kanunla belirlenir ve genellikle Ocak ve Temmuz\'da güncellenir. Tutar değiştiyse güncelini gelişmiş ayarlara girin.</li>
<li>Emekli aylıkları her yıl Ocak ve Temmuz\'da enflasyon farkıyla artırılır. Hesaplanan tutar bağlanma anındaki tahmindir.</li>
<li>Kısmi (yaştan) emeklilikte prim günü daha az olduğundan bağlama oranı da düşer. Örneğin 5.400 günde oran %30\'dur.</li>
<li>Aylıktan gelir vergisi kesilmez; çalışmaya devam eden emeklilerde sosyal güvenlik destek primi ayrıca hesaplanır.</li>
</ul>
<p>Bireysel emeklilik sistemindeki devlet katkısı SGK aylığından ayrıdır ve <a href="/araclar/bes-devlet-katkisi-hesaplama">BES devlet katkısı hesaplama</a> ile ayrıca bulunur.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 3 (güncelleme katsayısı tanımları), md. 29 (yaşlılık aylığının hesaplanması, aylık bağlama oranı ve %90 sınırı) ve md. 55 (aylıkların artırılması). En düşük aylık tutarı 5510 ek md. 19 ile belirlenir; 7590 sayılı Kanunun 16. maddesiyle (<a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731.htm">Resmî Gazete 31.07.2026, sayı 33326</a>) 20.000 TL\'den 23.552 TL\'ye çıkarılmış ve Temmuz 2026 ödeme döneminden itibaren uygulanmıştır. Geçici md. 2, 2008 öncesi sigortalılığı olanların aylığının dönemlere bölünerek hesaplanmasını düzenler. 4/b için gün şartı ve borçsuzluk şartı md. 28\'dedir. Kaynak: mevzuat.gov.tr 5510 sayılı Kanun güncel metni (md. 29: her 360 gün için %2, en çok %90) ve 7590 sayılı Kanun; kaynak ve kontrol tarihi 02.12.2026. Kesin tutar için SGK\'nın tahsis yazısı esas alınmalıdır.</p>',
    'netten-brute-maas-hesaplama' => '<h2>Netten brüte maaş nasıl hesaplanır?</h2>
<p>İş ilanlarında ve pazarlıklarda çoğu zaman net ücret konuşulur; ancak bordro, SGK bildirgesi ve iş sözleşmesi brüt ücret üzerinden düzenlenir. Brüt ücretten net ücrete giden yol tek yönlü bir formüldür; tersine çevirmek için kapalı bir denklem yoktur, çünkü gelir vergisi dilimli ve kümülatiftir, SGK primi tavanla sınırlıdır, asgari ücret istisnası da ayın sırasına göre değişir. Bu araç her ay için brüt ücreti deneme yoluyla, kuruş hassasiyetinde bulur.</p>
<ol>
<li>Ocak ayı için brüt ücretin alt sınırı net ücret, üst sınırı ise netin 2,2 katı kabul edilir.</li>
<li>Aralığın ortasındaki brüt ücretle bordro hesaplanır (SGK %14, işsizlik %1, kümülatif gelir vergisi, asgari ücret istisnası, damga vergisi).</li>
<li>Bulunan net hedefin altındaysa aralığın üst yarısı, üzerindeyse alt yarısı seçilir; işlem net ücreti hedefe ulaştıran en küçük kuruş bulunana kadar sürer (ikili arama).</li>
<li>Bulunan ayın gelir vergisi matrahı kümülatife eklenir ve Şubat için aynı arama tekrarlanır.</li>
</ol>

<h2>Brüt maaş hangi eşitlikle aranır?</h2>
<p>Aranan brüt ücret, şu eşitliği sağlayan en küçük tutardır:</p>
<p><code>Brüt − SGK işçi − İşsizlik işçi − max(0, Hesaplanan GV − GV istisnası) − max(0, Brüt × 0,00759 − Asgari ücret × 0,00759) ≥ Hedef net</code></p>
<p>Kuruş yuvarlamaları nedeniyle bulunan net, hedefi 1–2 kuruş aşabilir. Tabloda her ayın ulaşılan net tutarı ayrıca gösterilir.</p>

<h2>50.000 TL ve 250.000 TL net için gereken brüt ücret</h2>
<p>Bir işveren çalışanına 2026 boyunca her ay 50.000 TL net ödemek istiyor. Ocak ayı için gereken brüt ücret <strong>63.697,48 TL</strong>\'dir:</p>
<table>
<tr><th>Kalem</th><th>Tutar (TL)</th></tr>
<tr><td>Brüt ücret</td><td>63.697,48</td></tr>
<tr><td>SGK işçi payı (%14)</td><td>8.917,65</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>636,97</td></tr>
<tr><td>Gelir vergisi (8.121,43 − 4.211,33 istisna)</td><td>3.910,10</td></tr>
<tr><td>Damga vergisi (483,46 − 250,70 istisna)</td><td>232,76</td></tr>
<tr><td><strong>Net ücret</strong></td><td><strong>50.000,00</strong></td></tr>
<tr><td>İşveren maliyeti (imalat, 5 puan teşvikle)</td><td>75.640,76</td></tr>
<tr><td>İşveren maliyeti (imalat dışı, 2 puan teşvikle)</td><td>77.551,68</td></tr>
<tr><td>İşveren maliyeti (teşviksiz)</td><td>78.825,63</td></tr>
</table>
<p>Kümülatif matrah yıl içinde vergi dilimlerini aştıkça aynı net için gereken brüt yükselir: Aralık ayında 50.000 TL net için 72.007,64 TL brüt gerekir. Yıllık toplam brüt 818.407,85 TL; 5 puan teşvikle toplam işveren maliyeti 971.859,33 TL, 2 puan teşvikle 996.411,56 TL\'dir. İşveren maliyeti 2026 işveren SGK payı %21,75 ve işsizlik işveren payı %2 ile hesaplanmıştır.</p>
<p>Net ücret yüksekse SGK tavanı da devreye girer. Her ay 250.000 TL net isteyen bir yönetici için Ocak ayında gereken brüt <strong>342.891,14 TL</strong>\'dir. Bu brüt, 297.270,00 TL\'lik SGK tavanını aştığı için SGK işçi payı 41.617,80 TL ve işsizlik işçi payı 2.972,70 TL ile sabitlenir; tavanı aşan 45.621,14 TL\'den prim kesilmez. Gelir vergisi matrahı 298.300,64 TL, hesaplanan vergi 50.160,13 TL, istisna sonrası gelir vergisi 45.948,80 TL, damga vergisi 2.351,84 TL olur. Kümülatif matrah hızla üst dilimlere çıktığından aynı net için gereken brüt Haziran\'da 427.331,13 TL\'ye yükselir ve yılın geri kalanında 425.000 TL civarında kalır.</p>

<h2>Sözleşmede net ücret yazılırsa brüt neden her ay değişir?</h2>
<ul>
<li>Sözleşmede "net ücret" yazılması hâlinde yıl içindeki vergi artışını işveren üstlenir; brüt ücret her ay farklı olur. Sabit brüt kararlaştırıldığında ise net ücret yılın ikinci yarısında düşer.</li>
<li>Hedef net, asgari ücretin netinden (28.075,50 TL) düşükse bulunan brüt asgari ücretin altında kalır; tam ay çalışan biri için bu yasal değildir, kısmi süreli çalışma için anlamlıdır.</li>
<li>Hesap yıl başından itibaren aynı işyerinde çalışıldığını varsayar. Yemek, yol, prim, ikramiye ve engellilik indirimi dâhil değildir.</li>
<li>İşveren SGK teşvik puanı brüt ücreti değiştirmez, yalnızca işveren maliyetini etkiler. 2026\'da hazine indirimi imalat sektöründe 5 puan, imalat dışı sektörlerde 2 puandır; araç varsayılan olarak imalat dışı (2 puan) hesaplar, işyeri türünü (imalat, imalat dışı ya da teşviksiz) formdan seçin.</li>
</ul>

<p>Ters yön, yani bilinen bir brüt ücretin neti: <a href="/araclar/maas-hesaplama">brütten nete maaş hesaplama</a>.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 ve 82, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18, 61 ve 103, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> md. 9 ve (2) sayılı tablo. 2026 ücret tarifesi 332 Seri No.lu GV Genel Tebliği ile belirlenmiştir.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): işveren prim oranları için 7566 sayılı Kanun md. 23 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>); hazine indirimi puanları için SGK 2026/1 sayılı Genelge; ücret damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği; asgari ücret istisnası için 319 Seri No.lu GV Genel Tebliği ve GİB Ücret Gelirleri Rehberi.</p>',
    'asgari-ucret-hesaplama' => '<h2>Asgari ücret nasıl hesaplanır?</h2>
<p>Asgari ücret, Asgari Ücret Tespit Komisyonu tarafından brüt olarak belirlenir ve Resmî Gazete\'de yayımlanır. 2026 yılı için aylık brüt asgari ücret <strong>33.030,00 TL</strong>\'dir ve yıl boyunca geçerlidir. Çalışanın eline geçen net tutar, brütten yalnızca SGK ve işsizlik sigortası işçi paylarının düşülmesiyle bulunur; çünkü asgari ücretin gelir vergisi ve damga vergisi 2022\'den bu yana istisna kapsamındadır.</p>
<table>
<thead><tr><th>Brütten nete adım</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>SGK işçi payı</td><td>33.030,00 × %14 = 4.624,20 TL</td></tr>
<tr><td>İşsizlik sigortası işçi payı</td><td>33.030,00 × %1 = 330,30 TL</td></tr>
<tr><td>Gelir vergisi matrahı</td><td>33.030,00 − 4.624,20 − 330,30 = 28.075,50 TL</td></tr>
<tr><td>Gelir vergisi</td><td>Hesaplanır (Ocak\'ta 4.211,33 TL) ancak tamamı istisna edilir.</td></tr>
<tr><td>Damga vergisi</td><td>33.030,00 × binde 7,59 = 250,70 TL; tamamı istisnadır.</td></tr>
<tr><td>Net asgari ücret</td><td>28.075,50 TL</td></tr>
</tbody>
</table>

<h2>Net, günlük ve saatlik asgari ücret formülü</h2>
<p><code>Net = Brüt × (1 − 0,14 − 0,01)</code> · <code>Günlük = Aylık / 30</code> · <code>Saatlik = Aylık / 225</code></p>
<p>İşveren maliyeti: <code>Brüt + Brüt × (%21,75 − teşvik puanı) + Brüt × %2</code>. 2026\'da işveren SGK payı %21,75\'tir (MYÖ %12, GSS %7,5, kısa vadeli sigorta kolları %2,25); 7566 sayılı Kanunla MYÖ işveren payı 1 Ocak 2026\'dan itibaren 1 puan artırılmıştır.</p>

<h2>Asgari ücretlinin işverene maliyeti</h2>
<table>
<tr><th>Kalem</th><th>İmalat (5 puan)</th><th>İmalat dışı (2 puan)</th><th>Teşviksiz</th></tr>
<tr><td>Brüt ücret</td><td>33.030,00</td><td>33.030,00</td><td>33.030,00</td></tr>
<tr><td>İşveren SGK payı</td><td>5.532,53 (%16,75)</td><td>6.523,43 (%19,75)</td><td>7.184,03 (%21,75)</td></tr>
<tr><td>İşveren işsizlik payı (%2)</td><td>660,60</td><td>660,60</td><td>660,60</td></tr>
<tr><td><strong>Toplam maliyet</strong></td><td><strong>39.223,13</strong></td><td><strong>40.214,03</strong></td><td><strong>40.874,63</strong></td></tr>
</table>
<p>Günlük brüt asgari ücret 1.101,00 TL, saatlik brüt 146,80 TL\'dir. Net karşılıkları günlük 935,85 TL, saatlik 124,78 TL olur. Saatlik ücret, haftalık 45 saatlik çalışmanın aylık karşılığı olan 225 saate bölünerek bulunur. Yıllık işveren maliyeti imalat sektöründe 470.677,56 TL, imalat dışı sektörlerde 482.568,36 TL\'dir.</p>
<p>Ay ortasında işe girilirse ücret çalışılan gün sayısıyla orantılanır. Ayın 16\'sında işe başlayan ve Ocak ayında 15 gün çalışan bir asgari ücretlinin brüt ücreti 33.030,00 / 30 × 15 = 16.515,00 TL\'dir. SGK işçi payı 2.312,10 TL, işsizlik işçi payı 165,15 TL kesilir; hesaplanan 2.105,66 TL gelir vergisi ve 125,35 TL damga vergisi istisnayla silinir, net ücret 14.037,75 TL olur. Kıst ücretlerde istisna tam uygulanır, ancak o ay hesaplanan vergiyi aşamaz. İmalat dışı bir işyerinde (2 puan) işveren SGK payı 3.261,71 TL, işsizlik işveren payı 330,30 TL, toplam maliyet 20.107,01 TL\'dir.</p>

<h2>Asgari ücret istisnası neden her ay farklı?</h2>
<p>Asgari ücretin vergisi, asgari ücretin kendi kümülatif matrahı üzerinden hesaplanır. 28.075,50 TL\'lik aylık matrah altı ay sonunda 168.453 TL\'ye ulaşır; Temmuz\'da 190.000 TL\'lik ilk dilim sınırı aşıldığı için istisna tutarı artar. Bu yüzden asgari ücretin üzerinde ücret alan çalışanların vergisinden düşülen istisna Ocak–Haziran 4.211,33 TL, Temmuz 4.537,75 TL, Ağustos–Aralık 5.615,10 TL\'dir. Damga vergisi istisnası her ay 250,70 TL\'dir. Aylık tablo aracın altında yer alır.</p>

<h2>Hesaba girmeyen teşvikler</h2>
<ul>
<li>SGK prime esas kazancın alt sınırı (taban) da brüt asgari ücrettir. Tam ay çalışan bir sigortalı için daha düşük kazanç bildirilemez.</li>
<li>Asgari ücret desteği, genç ve kadın istihdamı gibi diğer teşvikler bu hesaba dâhil değildir; işveren maliyeti yalnızca 5510 sayılı Kanun md. 81/ı kapsamındaki hazine indirimini dikkate alır.</li>
<li>Teşvik puanı borçsuzluk ve bildirgelerin süresinde verilmesi gibi şartlara bağlıdır. 2026\'da hazine indirimi imalat sektöründe 5 puan, imalat dışı sektörlerde 2 puandır; araç varsayılan olarak imalat dışı (2 puan) hesaplar, işyeri türünü (imalat, imalat dışı ya da teşviksiz) formdan seçin.</li>
<li>Kısmi süreli ya da eksik günlü çalışmalarda brüt ücret çalışılan güne göre orantılanır; bu araç tam ay çalışmayı esas alır.</li>
</ul>

<p>Asgari ücretle çalışırken işten ayrılanların alabileceği ödeneği <a href="/araclar/issizlik-maasi-hesaplama">işsizlik maaşı hesaplama</a> gösterir.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 39 (asgari ücret), Asgari Ücret Tespit Komisyonu kararı (Aralık 2025, Resmî Gazete), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 ve 82, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> md. 49, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo (ücretlere ilişkin kâğıtlarda asgari ücret istisnası). Kaynak: Çalışma ve Sosyal Güvenlik Bakanlığı asgari ücret sayfası.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): işveren prim oranları için 7566 sayılı Kanun md. 23 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>); hazine indirimi puanları için SGK 2026/1 sayılı Genelge; damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği; aylık istisna tutarları ve kıst ücret uygulaması için 319 Seri No.lu GV Genel Tebliği ve GİB Ücret Gelirleri Rehberi.</p>',
    'yillik-izin-hesaplama' => '<h2>Yıllık izin nasıl hesaplanır?</h2>
<p>4857 sayılı İş Kanunu\'na göre işyerinde deneme süresi dahil en az bir yıl çalışan işçi yıllık ücretli izne hak kazanır ve bu haktan vazgeçemez. Süre <strong>iş günü</strong> olarak, aynı işverendeki hizmet süresine göre belirlenir. Aynı işverenin farklı işyerlerinde geçen süreler birleştirilir; giriş tarihi olarak o işverendeki ilk girişi kullanın.</p>
<table>
<thead><tr><th>Hizmet süresi</th><th>En az izin</th><th>Yer altı işlerinde</th></tr></thead>
<tbody>
<tr><td>1 yıldan 5 yıla kadar (5 yıl dahil)</td><td>14 iş günü</td><td>18 iş günü</td></tr>
<tr><td>5 yıldan fazla, 15 yıldan az</td><td>20 iş günü</td><td>24 iş günü</td></tr>
<tr><td>15 yıl ve üstü</td><td>26 iş günü</td><td>30 iş günü</td></tr>
</tbody>
</table>
<p>18 yaş ve altındaki işçilerle 50 yaş ve üstündeki işçilere verilecek izin 20 günden az olamaz. Yer altı işlerinde çalışanların izin süreleri 4\'er gün artırılarak uygulanır. Bu süreler sözleşmeyle artırılabilir, azaltılamaz.</p>

<h2>Kaç gün izin hakkım var?</h2>
<ol>
<li>Hizmet yılı sayılırken giriş günü ve hesap günü dahil edilir (kıdem tazminatı aracıyla aynı). 15.03.2020\'de işe giren işçinin 1. hizmet yılı 14.03.2021 günü sonunda dolar ve izin hakkı bu tarihte doğar. 29 Şubat\'ta işe girenlerde yıldönümü artık olmayan yıllarda 28 Şubat\'a çekilir; 29.02.2024 girişli işçinin 1. hizmet yılı 27.02.2025\'te dolar.</li>
<li>İzin hakkı her hizmet yılı için ayrı doğar: 1–5. hizmet yıllarının her biri için 14, 6–14. yıllar için 20, 15. yıl ve sonrası için 26 gün izin hakkı doğar. Tam 5 yıl dolduğunda kıdeme göre izin süresi 14 gündür; 5 yılı bir gün geçen işçinin işlemekte olan 6. hizmet yılı için süre 20 gündür. Tam 15 yıl dolduğunda 26 gün uygulanır.</li>
<li>Yaş kuralında her hizmet yılı için o yılın dolduğu tarihteki yaşa bakılır; işçi 18 yaş veya altında ya da 50 yaş veya üstündeyse o yılın izni en az 20 gündür. Kanun yaşın hangi tarihe göre belirleneceğini açıkça söylemez; bu konuda farklı görüşler vardır.</li>
<li>Yer altı işi seçilirse yaş kuralından sonra her yıla 4 gün eklenir. Tamamlanan yılların izni toplanır; kullanılan gün girilirse kalan bulunur.</li>
</ol>

<h2>İzin planında işe dönüş günü</h2>
<p>İzin süresine denk gelen hafta tatili, ulusal bayram ve genel tatil günleri izin süresinden sayılmaz (md. 56). Araç günleri sırayla sayar, Pazar ve tam gün resmî tatilleri atlar; son izin gününü ve ardından gelen ilk çalışma gününü gösterir. Ramazan ve Kurban Bayramı arifeleri ile 28 Ekim öğleden sonra tatil olduğu için sabahı çalışma günüdür; araç bu günleri izin günü sayar.</p>
<p>Haftada 5 gün çalışılan işyerlerinde Cumartesinin izinden sayılıp sayılmayacağı tartışmalıdır: kanun yalnızca hafta tatili ile bayram ve genel tatillerin sayılmayacağını söyler; çalışılmayan bir günün izin günü sayılmaması gerektiğini kabul eden görüş de vardır. Araç 5 günlük çalışmada varsayılan olarak Cumartesiyi saymaz; işyerinizde Cumartesi izinden sayılıyorsa "Cumartesi izin gününden sayılsın" seçeneğini işaretleyin.</p>

<h2>Örnek: 250 gün hak, 50 yaş sınırı, bayrama denk gelen izin</h2>
<p>15.03.2012\'de işe giren, 10.06.1977 doğumlu işçi için 23.11.2026 itibarıyla hizmet süresi 14 yıl 8 ay 9 gündür. 1–5. yıllar için 5 × 14 = 70 gün, 6–14. yıllar için 9 × 20 = 180 gün olmak üzere toplam <strong>250 gün</strong> izin hakkı doğmuştur. İşlemekte olan 15. hizmet yılı 14.03.2027\'de dolar ve bu yılın izni 26 gündür. İşçi bugüne kadar 180 gün kullandıysa kalan izin <strong>70 gündür</strong>.</p>
<p>Yaşa bakılan gün, hizmet yılının dolduğu gündür. 01.02.2023\'te işe giren, 20.01.1975 doğumlu işçinin 1. hizmet yılı 31.01.2024\'te dolar; o gün 49 yaşında olduğu için izni 14 gündür. 2. yıl 31.01.2025\'te dolduğunda 50 yaşındadır ve izni 20 gün olur; 3. yıl da 20 gündür. 23.11.2026 itibarıyla toplam hak <strong>54 gündür</strong>.</p>
<p>İzin bayrama denk gelirse bitiş günü ileri kayar. 5 günlük çalışılan bir işyerinde 25.05.2026 Pazartesi başlayan 10 günlük izinde 26 Mayıs arifesi izin günü sayılır; 27, 28 ve 29 Mayıs Kurban Bayramı günleri izinden sayılmaz, 30 Mayıs Cumartesi ve 31 Mayıs Pazar da atlanır. Son izin günü <strong>10.06.2026 Çarşamba</strong>, işe dönüş <strong>11.06.2026 Perşembe</strong> olur. Aynı izin 6 günlük çalışmada 09.06.2026\'da biter ve işçi 10.06.2026\'da işe döner.</p>
<p>Sözleşme bittiğinde kullanılmamış izin varsa ücreti ödenir. Aylık brüt ücreti 45.000 TL olan işçinin sözleşmesi 12 gün kullanılmamış izinle sona eriyor; yıl içi kümülatif gelir vergisi matrahı 344.250 TL. Brüt izin ücreti 45.000 / 30 × 12 = 18.000 TL\'dir. SGK işçi payı ve işsizlik sigortası işçi payı (%15) 2.700 TL, gelir vergisi matrahı 15.300 TL\'dir. Matrah %20 dilimine girdiğinden gelir vergisi 3.060 TL, damga vergisi (binde 7,59) 136,62 TL\'dir. Net izin ücreti <strong>12.103,38 TL</strong> olur.</p>

<h2>Kullanılmayan izin ücreti</h2>
<p>Sözleşme herhangi bir nedenle sona erdiğinde kullanılmayan izin sürelerinin ücreti, sona erme tarihindeki ücret üzerinden ödenir (md. 59). Günlük ücret, çıplak aylık brüt ücretin 30\'da biridir. İzin ücreti prime esas kazanç olarak sona erme ayının kazancına eklenir; SGK kesintisi o ayın üst sınırını aşamaz ve bu sınır günlüktür (5510 md. 82: prim günü × günlük üst sınır; ayın ortasında ayrılışta yalnız çalışılan günler kadar). Prim günü girilmezse tam ay (30 gün) kabul edilir; gelir ve damga vergisine tabidir. Hesap kıdem tazminatı aracıyla aynıdır; asgari ücret istisnalarının çıkış ayının normal ücretinde kullanıldığı varsayılır.</p>

<h2>İzni bölme ve izin ücretinde zamanaşımı</h2>
<ul>
<li>İzin işveren tarafından bölünemez; tarafların anlaşmasıyla bir bölümü 10 günden aşağı olmamak üzere bölümler hâlinde kullanılabilir.</li>
<li>İznini işyerinin bulunduğu yerden başka yerde geçirecek işçiye, belgelemesi kaydıyla toplam 4 güne kadar ücretsiz yol izni verilir; araç bu günleri hesaba katmaz.</li>
<li>Yıllık izin hakkı çalışma sürerken düşmez; kullanılmayan izin ücreti alacağı için zamanaşımı, iş sözleşmesinin sona erdiği tarihten başlayarak 5 yıldır (Ek md. 3).</li>
<li>Gazetecilere 5953 sayılı Kanun md. 21 uyarınca 4 hafta, meslekte 10 yılı aşanlara 6 hafta izin verilir; gemiadamlarının süreleri 854 sayılı Deniz İş Kanunu md. 40\'ta ayrıca düzenlenmiştir. Bu araç yalnızca 4857 sayılı İş Kanunu sürelerini hesaplar.</li>
</ul>

<p>Sözleşme sona erdiğinde ödenecek izin ücreti, <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı</a>, <a href="/araclar/ihbar-tazminati-hesaplama">ihbar tazminatı</a> ve son ay maaşı <a href="/araclar/isten-cikis-hesaplama">işten çıkış hesaplama</a> sayfasında bir arada hesaplanır. İki tarih arasındaki iş günlerini <a href="/araclar/is-gunu-hesaplama">iş günü hesaplama</a> sayar.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 53 (izin hakkı ve süreleri, yaş ve yer altı kuralı), md. 54 (hizmet sürelerinin birleştirilmesi), md. 56 (bölme, yol izni, tatillerin izinden sayılmaması), md. 57 (izin ücreti), md. 59 (sözleşme sona erdiğinde izin ücreti), Ek md. 3 (zamanaşımı); Yıllık Ücretli İzin Yönetmeliği (<a href="https://www.resmigazete.gov.tr/eskiler/2004/03/20040303.htm">Resmî Gazete 03.03.2004, sayı 25391</a>); Sosyal Sigorta İşlemleri Yönetmeliği md. 97 (izin ücretinin bildirileceği ay); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun</a>. Kanun metni kaynağı: mevzuat.gov.tr 4857 sayılı Kanun güncel metni. Son kontrol tarihi: 23.11.2026.</p>',
    'fazla-mesai-hesaplama' => '<h2>Fazla mesai nasıl hesaplanır?</h2>
<p>4857 sayılı İş Kanunu\'na göre haftalık çalışma süresi en çok 45 saattir. Bu sürenin üzerindeki çalışmalar <strong>fazla çalışma</strong> sayılır ve her saati için normal saat ücretinin <strong>%50</strong> fazlası ödenir. Sözleşmede haftalık süre 45 saatin altında belirlenmişse (örneğin 40 saat), sözleşme süresini aşan ama 45 saati geçmeyen çalışmalar <strong>fazla sürelerle çalışma</strong>dır ve saat ücretinin <strong>%25</strong> fazlasıyla ödenir.</p>
<ol>
<li><strong>Saatlik ücret:</strong> aylık brüt ücret 225 saate bölünür. 225, ayın 30 gün ve günlük ortalama 7,5 saat (haftalık 45 saat / 6 gün) kabul edilmesinden gelir.</li>
<li><strong>Zamlı saat ücreti:</strong> fazla çalışmada saatlik × 1,50; fazla sürelerle çalışmada saatlik × 1,25.</li>
<li><strong>Brüt fazla mesai:</strong> zamlı saat ücreti × saat sayısı.</li>
<li><strong>Kesintiler:</strong> fazla mesai ücreti ücretin parçasıdır; SGK (%14) ve işsizlik (%1) primine, gelir vergisine ve damga vergisine tabidir.</li>
</ol>

<h2>Formül</h2>
<p><code>Fazla çalışma ücreti = Aylık brüt / 225 × 1,5 × saat</code></p>
<p><code>Fazla sürelerle çalışma ücreti = Aylık brüt / 225 × 1,25 × saat</code></p>
<p>Gelir vergisi, fazla mesai ödenen aydaki kümülatif matraha göre bulunur: <code>tarife(K + FM matrahı) − tarife(K)</code>. Burada K, aynı ayın maaşı dâhil yıl başından bu yana biriken gelir vergisi matrahıdır. Asgari ücret istisnası maaşta kullanıldığı için fazla mesaiye ayrıca uygulanmaz. SGK primi, aylık maaş ile fazla mesainin toplamı SGK tavanını (2026\'da 297.270 TL) aşmayan kısım için kesilir.</p>

<h2>Örnek hesaplama</h2>
<p>Aylık brüt ücreti 45.000 TL olan bir çalışan Ocak ayında 10 saat fazla çalışma ve 4 saat fazla sürelerle çalışma yapmıştır.</p>
<table>
<tr><th>Kalem</th><th>Tutar (TL)</th></tr>
<tr><td>Saatlik ücret (45.000 / 225)</td><td>200,00</td></tr>
<tr><td>Fazla çalışma (200 × 1,5 × 10)</td><td>3.000,00</td></tr>
<tr><td>Fazla sürelerle çalışma (200 × 1,25 × 4)</td><td>1.000,00</td></tr>
<tr><td><strong>Toplam brüt</strong></td><td><strong>4.000,00</strong></td></tr>
<tr><td>SGK işçi payı (%14)</td><td>560,00</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>40,00</td></tr>
<tr><td>Gelir vergisi (3.400 × %15; kümülatif 38.250 TL)</td><td>510,00</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>30,36</td></tr>
<tr><td><strong>Yaklaşık net</strong></td><td><strong>2.859,64</strong></td></tr>
</table>
<p>Aynı ödeme, kümülatif matrahın 398.000 TL olduğu bir ayda yapılsaydı 3.400 TL\'lik matrahın 2.000 TL\'si %20, 1.400 TL\'si %27 oranıyla vergilenir; gelir vergisi 778,00 TL, net tutar 2.591,64 TL olurdu.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Fazla çalışmanın toplamı bir yılda <strong>270 saati</strong> aşamaz ve işçinin yazılı onayı gerekir (4857 md. 41/8 ve Fazla Çalışma Yönetmeliği).</li>
<li>İşçi isterse fazla çalışma ücreti yerine her fazla saat için 1 saat 30 dakika, fazla sürelerle çalışmada 1 saat 15 dakika serbest zaman kullanabilir; bu durumda ücret ödenmez.</li>
<li>Denkleştirme uygulanan işyerlerinde haftalık ortalama 45 saati aşmayan çalışmalar fazla çalışma sayılmaz.</li>
<li>Hafta tatili, ulusal bayram ve genel tatil günlerinde yapılan çalışmalar farklı kurallara tabidir; bu araç yalnızca haftalık süreyi aşan çalışmayı hesaplar.</li>
<li>Bazı toplu ve bireysel sözleşmelerde saatlik ücret 30 × 7,5 yerine farklı bir aylık saat ile bulunabilir; sözleşmeniz daha lehe ise onu esas alın.</li>
</ul>

<p>Ulusal bayram ve genel tatil günlerindeki çalışma için <a href="/araclar/resmi-tatil-mesaisi-hesaplama">resmî tatil mesaisi hesaplama</a>, izin hakkı ve kullanılmayan izin ücreti için <a href="/araclar/yillik-izin-hesaplama">yıllık izin hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 41 (fazla çalışma ve fazla sürelerle çalışma), md. 63 (çalışma süresi), İş Kanununa İlişkin Fazla Çalışma ve Fazla Sürelerle Çalışma Yönetmeliği; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80 ve 82; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 61 ve 103; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (1) sayılı tablo IV-1-b.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): %50 ve %25 zam oranları, serbest zaman karşılıkları ve yıllık 270 saat sınırı için 4857 sayılı İş Kanunu md. 41 (mevzuat.gov.tr güncel metni); 225 saatlik bölen için Yargıtay\'ın aylık ücretlilerde 30 gün × 7,5 saat kabulü; ücret damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>). Yer altı maden işlerinde haftalık 37,5 saati aşan çalışma için zam en az %100\'dür (md. 41, 6552 sayılı Kanunla eklenen fıkra); araç bu durumu hesaplamaz.</p>',
    'borclanma-hesaplama' => '<h2>Doğum ve askerlik borçlanması nasıl hesaplanır?</h2>
<p>Borçlanma, çalışmadığınız bazı sürelerin primini sonradan ödeyerek bu süreleri hizmet sürenize ekletmenizi sağlar. 5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu\'nun 41. maddesi, doğum ve askerlik dahil borçlanılabilecek süreleri sayar. Ödenecek tutar üç bilgiye dayanır: borçlanılan gün sayısı, bu günler için sizin seçtiğiniz günlük kazanç ve kanundaki prim oranı.</p>
<p>Günlük kazancı başvuru sahibi belirler; ancak seçilen tutar, başvuru tarihinde geçerli prime esas günlük kazancın alt ve üst sınırı arasında olmalıdır. Alt sınır brüt asgari ücretin 30\'da biridir; üst sınır alt sınırın tavan katsayısı kadar katıdır. 2026 için alt sınır 1.101,00 TL, üst sınır (9 kat) 9.909,00 TL\'dir. Daha yüksek günlük kazanç seçmek borçlanma tutarını artırır, buna karşılık ileride aylık hesabında kullanılan kazancı da yükseltir.</p>
<h2>Formül</h2>
<p><code>Borçlanma tutarı = borçlanılan gün × seçilen günlük kazanç × prim oranı</code></p>
<ul>
<li><strong>Doğum borçlanması:</strong> her doğum için doğum tarihinden itibaren en fazla 2 yıl (720 gün), en fazla 3 doğum için yapılabilir. Toplam üst sınır 2.160 gündür. Talep edilen gün, 720\'den az olabilir.</li>
<li><strong>Askerlik borçlanması:</strong> er veya erbaş olarak silah altında ya da yedek subay okulunda geçen süre kadar gün borçlanılır. Süre terhis belgesi veya askerlik şubesinden alınan yazıdaki fiilî süredir.</li>
<li><strong>Prim oranı:</strong> 5510 sayılı Kanun md. 41\'e göre doğum borçlanmasında (41/1-a) günlük kazancın <strong>%32</strong>\'si, askerlik (41/1-b) ve diğer borçlanmalarda <strong>%45</strong>\'idir. %45 oranı 7566 sayılı Kanunla getirildi ve 01.01.2026 ve sonrasında yapılan başvurulara uygulanır; 31.12.2025\'e kadar yapılan askerlik borçlanması başvurularında oran %32\'dir.</li>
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
<p>Aynı örnekte iki doğum için toplam 1.440 gün borçlanılırsa tutar 507.340,80 TL olur. Altı aylık (180 gün) bir askerlik süresi 2026\'da alt sınırdan borçlanıldığında günlük prim 1.101,00 × 0,45 = 495,45 TL, tutar 180 × 495,45 = 89.181,00 TL\'dir. Üst sınırdan (9.909,00 TL, günlük prim 4.459,05 TL) 180 gün için tutar 802.629,00 TL\'ye çıkar.</p>
<h2>Yurt dışı borçlanması nasıl hesaplanır?</h2>
<p>18 yaşından sonra yurt dışında geçen ve belgelenen sigortalılık süreleri, bu sürelerin arasında ya da sonunda kalan işsizlik süreleri (her biri en çok 1 yıl) ve yurt dışında ev kadını olarak geçen süreler 3201 sayılı Kanunla borçlanılabilir. Tutar aynı formülle bulunur: <code>gün × seçilen günlük kazanç × %45</code>. Yurt dışı borçlanmasında 4/a–4/b ayrımı olmadan tek oran (%45) uygulanır ve tutar, borcun tebliğinden itibaren <strong>3 ay</strong> içinde ödenir (3201 s.K. md. 4). Kanunda toplam gün sınırı yoktur; araç teknik olarak 18.000 günle sınırlar.</p>
<table>
<thead><tr><th>Örnek (2026)</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>720 gün, alt sınır</td><td>720 × 1.101,00 × 0,45 = 720 × 495,45</td><td>356.724,00 TL</td></tr>
<tr><td>720 gün, üst sınır</td><td>720 × 9.909,00 × 0,45 = 720 × 4.459,05</td><td>3.210.516,00 TL</td></tr>
<tr><td>1.800 gün, günlük 2.000,00 TL</td><td>1.800 × 900,00</td><td>1.620.000,00 TL</td></tr>
</tbody>
</table>
<p>Borçlanılan yurt dışı süreleri 4/b (Bağ-Kur) kapsamında sayılır; aylık bağlanması için Türkiye\'ye kesin dönüş ve yazılı talep gerekir (3201 s.K. md. 5–6). Vazgeçen ya da aylık şartlarını sağlayamayan kişiye ödenen tutar talep hâlinde faizsiz iade edilir. İkili sosyal güvenlik sözleşmeleriyle hizmet birleştirme bu aracın kapsamı dışındadır. Bağ-Kur aylığının tahmini için <a href="/araclar/emekli-maasi-hesaplama">Emekli Maaşı Hesaplama</a> aracında 4/b seçeneğini kullanabilirsiniz.</p>
<h2>5510 md. 41\'deki diğer borçlanma türleri</h2>
<table>
<thead><tr><th>Tür</th><th>Dayanak</th><th>Oran</th><th>Araçtaki gün sınırı</th></tr></thead>
<tbody>
<tr><td>Doktora / tıpta uzmanlık (sigortasız, normal öğrenim süresi)</td><td>md. 41/1-d</td><td>%45</td><td>2.520 (teknik sınır; kabul edilecek süreyi SGK belirler)</td></tr>
<tr><td>Avukatlık stajı (sigortasız)</td><td>md. 41/1-e</td><td>%45</td><td>360 (staj süresi 1 yıl)</td></tr>
<tr><td>Kısmi süreli çalışmada eksik süreler</td><td>md. 41/1-i</td><td>%45; genel sağlık sigortası primi ödenmiş süreler için %39</td><td>18.000</td></tr>
<tr><td>Aylıksız izin, beraatle sonuçlanan tutukluluk, grev ve lokavt, fahrî asistanlık, seçim için istifa, resmî öğrencilik</td><td>md. 41/1-c, f, g, h, ı, j</td><td>%45</td><td>18.000</td></tr>
</tbody>
</table>
<p>Örnekler: 1.440 günlük doktora süresi alt sınırdan 1.440 × 495,45 = 713.448,00 TL; 360 günlük avukatlık stajı 178.362,00 TL; genel sağlık sigortası primi ödenmiş 100 günlük kısmi süre 100 × 429,39 = 42.939,00 TL\'dir (primi ödenmemişse %45 ile 49.545,00 TL). Bu türlerde ödeme süresi tebliğden 1 aydır. Araç yalnızca tutarı hesaplar; sürenin borçlanılabilir olup olmadığına SGK karar verir.</p>
<h2>Eksik gün kadar borçlanma ve günlük kazanç seçimi</h2>
<p>Borçlanmanın amacı çoğunlukla emeklilik için eksik kalan prim gününü tamamlamaktır. Bu durumda borçlanılabilir sürenin tamamı yerine yalnızca eksik gün kadar başvuru yapmak maliyeti düşürür. Örneğin 540 günlük askerlik süresi olan ve emekliliğe 400 günü eksik kalan bir sigortalı, 2026\'da alt sınırdan yalnızca 400 gün borçlanırsa 400 × 495,45 = <strong>198.180,00 TL</strong> öder. Sürenin tamamını alt sınırdan borçlanması 267.543,00 TL tutardı.</p>
<p>Günlük kazanç seçimi tutarı doğrudan etkiler. Aynı 540 gün, günlük 2.000,00 TL kazanç üzerinden borçlanılırsa günlük prim 900,00 TL, toplam 486.000,00 TL olur. Yüksek kazanç seçmek yalnızca borçlanılan günlerin ortalama kazanca katkısını artırır; bağlanacak aylığa etkisi toplam prim gününüz içindeki payla sınırlıdır. Bu nedenle karar verirken eksik gün sayısını ve aylığa olası etkisini birlikte değerlendirin. Eksik gün sayısını <a href="/araclar/emeklilik-hesaplama">Emeklilik Hesaplama</a>, aylığa etkisini <a href="/araclar/emekli-maasi-hesaplama">Emekli Maaşı Hesaplama</a> aracıyla tahmin edebilirsiniz.</p>
<h2>Başvuru ve ödeme adımları</h2>
<ol>
<li>Borçlanılacak süreyi belgeleyin: askerlikte terhis belgesi veya askerlik şubesi yazısı, doğumda nüfus kayıtları esas alınır.</li>
<li>Başvuruyu e-Devlet\'teki SGK borçlanma hizmetinden ya da SGK il veya sosyal güvenlik merkezine dilekçeyle yapın; borçlanılacak gün sayısını ve günlük kazancı belirtin.</li>
<li>SGK borç tutarını hesaplayıp tebliğ eder. Tebliğden itibaren bir ay içinde tutarın tamamı ödenmelidir.</li>
<li>Ödeme sonrası borçlanılan günler hizmet dökümüne işlenir; dökümü e-Devlet\'ten kontrol edin.</li>
</ol>
<p>Alt sınır her yıl brüt asgari ücretle birlikte değiştiği için, başvuru yılını ertelemek tutarı artırabilir. Güncel değerler için <a href="/oranlar/asgari-ucret">asgari ücret</a> ve <a href="/oranlar/sgk-taban-tavan">SGK taban ve tavan</a> sayfalarına bakabilirsiniz.</p>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Borçlanma tutarı, başvurunun yapıldığı tarihteki asgari ücrete ve prim oranına göre hesaplanır. Asgari ücret arttığında aynı gün için ödenecek tutar da artar.</li>
<li>SGK\'nın tebliğ ettiği tutar, tebliğ tarihinden itibaren bir ay içinde ödenmelidir (5510 md. 41). Süresinde ödenmeyen borçlanma için yeniden başvuru gerekir; bu durumda yeni başvuru tarihindeki sınırlar ve oran uygulanır.</li>
<li>Talep edilen günün tamamını değil, yalnızca bir kısmını borçlanmak mümkündür. Emeklilik için eksik gününüz kadar borçlanmak maliyeti düşürür.</li>
<li>Borçlanılan süre ilk sigortalılık başlangıcından önceyse (örneğin işe başlamadan önce yapılan askerlik), ödeme sonrasında sigortalılık başlangıç tarihi borçlanılan gün sayısı kadar geriye götürülür (5510 md. 41). Bu, emeklilik şartlarınızı değiştirebilir; durumunuzu SGK kayıtlarıyla kontrol edin.</li>
<li>Doğum borçlanmasında çocuğun yaşıyor olması ve borçlanılan sürede sigortalı olarak çalışılmamış olması gibi şartlar aranır. Ayrıntılı şartlar ve gerekli belgeler için SGK\'ya başvurun.</li>
<li>Aynı süre için iki ayrı borçlanma yapılamaz; çalışılan ve prim ödenen günlerle çakışan süreler borçlanılmaz.</li>
</ul>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3201&amp;MevzuatTur=1&amp;MevzuatTertip=5">3201 sayılı Yurt Dışında Bulunan Türk Vatandaşlarının Yurt Dışında Geçen Sürelerinin Sosyal Güvenlikleri Bakımından Değerlendirilmesi Hakkında Kanun</a> md. 1, 4, 5 ve 6 (yurt dışı borçlanması: kapsam, %45 oran, 3 aylık ödeme süresi, 4/b sayılma); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 41 (borçlanılabilen süreler, oran, bir aylık ödeme süresi ve sigortalılık başlangıcının geriye götürülmesi; oran ibaresi 7566 sayılı Kanunun 21. maddesiyle değişti, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>, yürürlük 01.01.2026) ve md. 82 (prime esas kazanç alt ve üst sınırı). Kaynak: mevzuat.gov.tr 5510 sayılı Kanun güncel metni ve 7566 sayılı Kanun; kaynak ve kontrol tarihi 22.11.2026 (yurt dışı ve diğer türler 02.12.2026). Kesin tutar için e-Devlet\'teki SGK borçlanma hizmeti veya SGK il müdürlüğünün tebliğ yazısı esas alınmalıdır.</p>',
    'emeklilik-hesaplama' => '<h2>Emeklilik tarihi nasıl hesaplanır?</h2>
<p>Yaşlılık aylığı için üç şart birlikte aranır: yaş, sigortalılık süresi ve prim ödeme gün sayısı. Hangi şartın ne kadar olduğunu belirleyen bilgi, ilk kez sigortalı olduğunuz tarihtir. Türkiye\'de bu tarih üç döneme ayrılır: 08.09.1999 ve öncesi, 09.09.1999 ile 30.04.2008 arası ve 01.05.2008 sonrası. Sınırlar 5510 sayılı Kanun geçici md. 9\'da 4/a (SSK), 4/b (Bağ-Kur) ve 4/c (Emekli Sandığı) için aynı tarihlerle yazılıdır. Araç, girdiğiniz başlangıç tarihine göre dönemi bulur, her emeklilik seçeneği için şartların hangi tarihte tamamlanacağını hesaplar ve en erken tarihi gösterir.</p>
<h2>Dönemlere göre şartlar (4/a)</h2>
<table>
<thead><tr><th>İlk sigortalılık</th><th>Tam emeklilik</th><th>Yaştan (kısmi) emeklilik / alternatif şart</th></tr></thead>
<tbody>
<tr><td>08.09.1999 ve öncesi</td><td>Kadın 20, erkek 25 yıl sigortalılık; 5000–5975 gün; yaş şartı yok (EYT)</td><td>15 yıl sigortalılık; 3600 gün; yaş, şartların tamamlandığı tarihe göre (24.05.2014 sonrası kadın 58, erkek 60)</td></tr>
<tr><td>09.09.1999 – 30.04.2008</td><td>Kadın 58, erkek 60 yaş; 7000 gün</td><td>Alternatif şart (5510 geçici md. 9): kadın 58, erkek 60 yaş; 25 yıl sigortalılık; 4500 gün</td></tr>
<tr><td>01.05.2008 ve sonrası</td><td>Kadın 58, erkek 60 yaş; 7200 gün</td><td>Tam emeklilik yaşının 3 fazlası; 5400 gün (4/a\'da 2008 girişlilerde 4600\'den başlayan kademe); sigortalılık süresi şartı yok</td></tr>
</tbody>
</table>
<h2>4/b (Bağ-Kur) ve 4/c (Emekli Sandığı) şartları</h2>
<table>
<thead><tr><th>İlk sigortalılık</th><th>4/b</th><th>4/c</th></tr></thead>
<tbody>
<tr><td>08.09.1999 ve öncesi</td><td>Yaş aranmadan kadın 20, erkek 25 tam yıl prim (1479 geçici md. 10, 7438 s.K.)</td><td>Yaş aranmadan kadın 20, erkek 25 fiilî hizmet yılı (5434 geçici md. 205, 7438 s.K.)</td></tr>
<tr><td>09.09.1999 – 30.04.2008</td><td>Kadın 58, erkek 60 yaş + 25 tam yıl; kısmi: kadın 60, erkek 62 yaş + 15 tam yıl</td><td>Kadın 58, erkek 60 yaş + 25 tam yıl; kısmi: kadın ve erkek 61 yaş + 15 tam yıl</td></tr>
<tr><td>01.05.2008 ve sonrası</td><td colspan="2">Kadın 58, erkek 60 yaş + 9000 gün; yaştan aylık: yaşın 3 fazlası + 5400 gün (5510 md. 28; 4/c için Tahsis Tebliği md. 8)</td></tr>
</tbody>
</table>
<p>Araç 4/b ve 4/c için 2008 sonrası başlangıçlarda tarih hesaplar; 2008 öncesi başlangıçlarda şartlar hizmet yılı üzerinden tanımlandığından sonucu tarih olarak değil, yukarıdaki şartları gösteren bilgi notu olarak verir. 01.05.2008 – 30.09.2008 arasında 4/c kapsamında başlayanlarda şartlar 5510 md. 28\'e göredir; aylık tutarı 5434 sayılı Kanuna göre hesaplanabilir.</p>
<h3>1999 öncesi girişlerde prim günü tablosu</h3>
<p>Tam emeklilikte gereken gün, 506 sayılı Kanun geçici md. 81/B\'ye göre 23.05.2002 tarihindeki sigortalılık sürenize ve cinsiyetinize bağlıdır. Tablo ilk giriş tarihine çevrildiğinde:</p>
<table>
<thead><tr><th>Prim günü</th><th>Kadın: ilk giriş</th><th>Erkek: ilk giriş</th></tr></thead>
<tbody>
<tr><td>5000</td><td>23.05.1985 ve öncesi</td><td>23.11.1980 ve öncesi</td></tr>
<tr><td>5075</td><td>24.05.1985 – 23.05.1986</td><td>24.11.1980 – 23.05.1982</td></tr>
<tr><td>5150</td><td>24.05.1986 – 23.05.1987</td><td>24.05.1982 – 23.11.1983</td></tr>
<tr><td>5225</td><td>24.05.1987 – 23.05.1988</td><td>24.11.1983 – 23.05.1985</td></tr>
<tr><td>5300</td><td>24.05.1988 – 23.05.1989</td><td>24.05.1985 – 23.11.1986</td></tr>
<tr><td>5375</td><td>24.05.1989 – 23.05.1990</td><td>24.11.1986 – 23.05.1988</td></tr>
<tr><td>5450</td><td>24.05.1990 – 23.05.1991</td><td>24.05.1988 – 23.11.1989</td></tr>
<tr><td>5525</td><td>24.05.1991 – 23.05.1992</td><td>24.11.1989 – 23.05.1991</td></tr>
<tr><td>5600</td><td>24.05.1992 – 23.05.1993</td><td>24.05.1991 – 23.11.1992</td></tr>
<tr><td>5675</td><td>24.05.1993 – 23.05.1994</td><td>24.11.1992 – 23.05.1994</td></tr>
<tr><td>5750</td><td>24.05.1994 – 23.05.1995</td><td>24.05.1994 – 23.11.1995</td></tr>
<tr><td>5825</td><td>24.05.1995 – 23.05.1996</td><td>24.11.1995 – 23.05.1997</td></tr>
<tr><td>5900</td><td>24.05.1996 – 23.05.1997</td><td>24.05.1997 – 23.11.1998</td></tr>
<tr><td>5975</td><td>24.05.1997 – 08.09.1999</td><td>24.11.1998 – 08.09.1999</td></tr>
</tbody>
</table>
<p>Yaştan (kısmi) emeklilikte 15 yıl ve 3600 gün aranır; yaş, bu şartların yerine getirildiği tarihe göre belirlenir (506 geçici md. 81/C): 23.05.2002\'ye kadar kadın 50, erkek 55; 24.05.2002–23.05.2005 arasında 52/56; 24.05.2005–23.05.2008 arasında 54/57; 24.05.2008–23.05.2011 arasında 56/58; 24.05.2011–23.05.2014 arasında kadın 58, erkek 59; 24.05.2014\'ten sonra kadın 58, erkek 60.</p>
<p>2008 sonrası girişlerde yaş şartı 2036\'dan itibaren kademeli artar: prim günü şartını 2036–2037\'de dolduranlar için kadın 59, erkek 61; 2038–2039\'da 60/62; her iki yılda bir yaş artarak 2048 ve sonrasında 65 olur (erkekte 2044\'ten itibaren 65). Yaş, 5510 md. 28/2 uyarınca prim günü şartının doldurulduğu tarihte geçerli olan yaş haddidir. Yaştan emeklilik (md. 28/3) tüm statülerde vardır: tam emeklilik yaşının 3 fazlası ve 5400 gün; yaş, 5400 gün şartının yerine getirildiği tarihe göre 2035\'e kadar kadın 61, erkek 63; 2036–2037\'de 62/64; 2038–2039\'da 63/65; 2040–2041\'de kadın 64, erkek 65; 2042 ve sonrasında 65\'tir. 4/a\'da 5400 gün, geçici md. 6\'ya göre 2008\'de sigortalı olanlar için 4600 gündür ve her takvim yılı 100 gün artarak 2016 ve sonrası girişlerde 5400 güne ulaşır. Bu kademe yalnızca 4/a için geçerlidir; 4/b ve 4/c\'de 5400 gün aranır.</p>
<h2>Eksik gün nasıl tahmin edilir?</h2>
<p>Eksik prim günü <code>şart − mevcut gün</code> olarak bulunur. Tamamlanma tarihi, yılda kaç gün prim ödeneceği varsayımına göre <code>bugün + eksik gün × 365 / yıllık gün</code> formülüyle tahmin edilir. Kesintisiz çalışan biri için yıllık gün 360\'tır.</p>
<h2>Örnek hesaplama</h2>
<p>10.05.1977 doğumlu, ilk girişi 15.03.1995 olan ve 22.11.2026 itibarıyla 5.200 prim günü bulunan bir kadın 4/a sigortalı düşünelim. 23.05.2002\'de sigortalılık süresi 7 yıl 2 ay olduğundan (24.05.1994 – 23.05.1995 girişliler) tam emeklilikte 20 yıl ve 5.750 gün aranır. 20 yıl 15.03.2015\'te dolmuştur; eksik 550 gün, kesintisiz çalışmayla 558 takvim gününde, yani 02.06.2028\'de tamamlanır. Yaştan emeklilikte 15 yıl ve 3.600 gün şartı sağlanmıştır; şartlar 24.05.2014\'ten sonra tamamlandığı için yaş 58\'dir ve 10.05.2035\'te dolar. Bu sigortalı en erken 02.06.2028\'de tam aylıkla emekli olabilir.</p>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sonuç bir tahmindir. Kesin emeklilik tarihinizi SGK hizmet dökümünüzle ve SGK\'dan alacağınız emeklilik ön değerlendirmesiyle doğrulayın.</li>
<li>Birden fazla statüde (4/a, 4/b, 4/c) çalıştıysanız, son 7 yıldaki fiilî hizmetin çoğunun geçtiği statünün şartları uygulanır. Araç tek statü için hesap yapar.</li>
<li>4/b ve 4/c sigortalılarında 2008 öncesi başlangıçlarda şartlar tam yıl / fiilî hizmet yılı olarak tanımlandığından araç tarih hesaplamaz, şartları bilgi olarak gösterir. 4/b\'de 1999 öncesi başlangıçta 15 tam yıl ile kısmi aylığın yaş tablosu gösterilmez.</li>
<li>1999 öncesi yaştan emeklilikte prim günü zaten tamamlanmışsa araç şartın bugün tamamlandığını varsayar. Şartları geçmişte (ör. 24.05.2014\'ten önce) tamamladıysanız gereken yaş daha düşük olabilir.</li>
<li>Askerlik borçlanması ilk girişten önceki bir süreye aitse sigortalılık başlangıcı geriye çekilebilir ve dönem değişebilir. Başlangıç tarihi olarak borçlanma sonrası tarihi girin.</li>
<li>Girdiğiniz tarihler sitede kaydedilmez ve adres çubuğuna yazılmaz; yalnızca "Bağlantıyı paylaş" düğmesini kullanırsanız girdileri içeren bir bağlantı üretilir.</li>
<li>Ağır ve tehlikeli işler, malulen emeklilik, yıpranma payı ve engellilik indirimi bu hesapta dikkate alınmaz.</li>
</ul>
<p>Sigorta başlangıcından bugüne geçen takvim süresini gün olarak görmek için <a href="/araclar/gun-hesaplama">gün hesaplama</a> aracından yararlanabilirsiniz. 4/c kapsamındaki memurların emeklilikte alacağı ikramiye için <a href="/araclar/emekli-ikramiyesi-hesaplama">memur emekli ikramiyesi hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=506&amp;MevzuatTur=1&amp;MevzuatTertip=5">506 sayılı Kanun</a> geçici md. 81/B ve 81/C (4759 sayılı Kanunla 23.05.2002\'de yeniden düzenlenmiş hâli), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 28, geçici md. 6 ve geçici md. 9, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1479&amp;MevzuatTur=1&amp;MevzuatTertip=5">1479 sayılı Kanun</a> geçici md. 10, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5434&amp;MevzuatTur=1&amp;MevzuatTertip=3">5434 sayılı Kanun</a> geçici md. 205, 7438 sayılı Kanun (<a href="https://www.resmigazete.gov.tr/eskiler/2023/03/20230303.htm">RG 03.03.2023/32121</a>, yaşa takılanlar düzenlemesi), Kamu Görevlilerinin Tahsis Yardımlarına İlişkin Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2008/10/20081009.htm">RG 09.10.2008/27019</a>) md. 8. Kaynak: mevzuat.gov.tr\'deki 506, 1479, 5434 ve 5510 sayılı Kanun metinleri ile SGK 4/a, 4/b ve 4/c bilgi sayfaları; son kontrol tarihi 22.11.2026.</p>',
    'saatlik-ucret-hesaplama' => '<h2>Saatlik ücret nasıl hesaplanır?</h2>
<p>Aylık ücret, hafta tatili dahil ayın 30 gününü karşılar (4857 sayılı İş Kanunu md. 46, 49). Haftalık en çok 45 saatlik normal çalışma (md. 63) haftanın 6 iş gününe bölündüğünde günlük çalışma 7,5 saat olur. Aylık ücret bu yüzden <strong>30 × 7,5 = 225</strong> saate bölünerek saatlik ücrete çevrilir.</p>
<p>225 sayısı kanunda yazmaz; Yargıtay 9. Hukuk Dairesi kararlarında aylık ücretin 225\'e, günlük ücretin 7,5\'e bölünmesi yerleşik uygulamadır. Saat ücretiyle çalışan işçinin hafta tatili ücreti de saat ücretinin 7,5 katıdır (md. 49/3).</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Sonuç</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Günlük ücret</td><td>Aylık ücret ÷ 30</td></tr>
<tr><td>Saatlik ücret</td><td>Aylık ücret ÷ 225 (haftalık 45 saat)</td></tr>
<tr><td>Haftalık ücret</td><td>Günlük ücret × 7</td></tr>
<tr><td>Aylık bölen (farklı haftalık süre)</td><td>225 × haftalık saat ÷ 45 (37,5 saatte 187,5; 30 saatte 150)</td></tr>
<tr><td>Saat ücretinden aylık</td><td>Saatlik ücret × aylık bölen</td></tr>
</tbody>
</table>
<p>Ara bölmeler yuvarlanmaz; sonuçlar kuruşa yuvarlanır.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Asgari ücret (2026):</strong> 33.030 TL brüt ücretin günlük karşılığı 33.030 ÷ 30 = <strong>1.101,00 TL</strong>, saatlik karşılığı 33.030 ÷ 225 = <strong>146,80 TL</strong>\'dir. Net asgari ücret 28.075,50 TL\'nin saatlik karşılığı 124,78 TL\'dir.</p>
<p><strong>Brüt 45.000 TL:</strong> Günlük 1.500,00 TL, saatlik 200,00 TL, haftalık 10.500,00 TL. Ocak ayında SGK ve işsizlik primi, gelir vergisi ve damga vergisi düşüldükten sonra net ücret 36.632,98 TL olduğundan net saatlik ücret 36.632,98 ÷ 225 = <strong>162,81 TL</strong> olur.</p>
<p><strong>Yer altı maden işçisi:</strong> Haftalık süre 37,5 saat, günlük 6,25 saattir; bölen 6,25 × 30 = 187,5. Brüt 60.000 TL ücretin saatlik karşılığı 320,00 TL, günlük karşılığı 2.000,00 TL\'dir.</p>
<p><strong>Ters yön:</strong> Saat ücreti 250 TL olan tam süreli işçinin aylık karşılığı 250 × 225 = 56.250,00 TL\'dir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Ayı 4 haftaya bölmek:</strong> aylık ücret 4 × 45 = 180 saate bölünürse saatlik ücret olduğundan yüksek çıkar; aylık ücret hafta tatillerini de karşılar.</li>
<li><strong>Net saatlik ücreti sabit sanmak:</strong> gelir vergisi kümülatif matrahla ilerlediği için net ücret ve net saatlik ücret yıl içinde aydan aya değişir. Araç Ocak ayı netini ve yıllık ortalamayı ayrı gösterir.</li>
<li><strong>Fazla çalışmayı haftalık süreye eklemek:</strong> haftalık 45 saati aşan süre fazla çalışmadır ve %50 zamlı ödenir; bunun için <a href="/araclar/fazla-mesai-hesaplama">fazla mesai hesaplama</a> aracını kullanın.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 46 (hafta tatili ücreti), 49 (ücretin ödenmesi; saat ücretlide tatil ücreti saat ücretinin 7,5 katı) ve 63 (haftalık en çok 45 saat; yer altı maden işlerinde 37,5 saat); Yargıtay 9. HD 2025/3595 E., 2025/4600 K. Net saatlik ücretteki kesintiler 2026 asgari ücretiyle (Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>)) ve 2026 gelir vergisi tarifesiyle (332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>)) hesaplanır. Sözleşme ya da toplu iş sözleşmesi farklı bir bölen öngörebilir. Kısmi süreli çalışmada bölen haftalık süreye göre orantılanır; SGK prim günü toplam saatin 7,5\'e bölünmesiyle bulunur.</p>
<p>Brütten nete ayrıntılı bordro için <a href="/araclar/maas-hesaplama">maaş hesaplama</a>, netten brüte için <a href="/araclar/netten-brute-maas-hesaplama">netten brüte maaş hesaplama</a>, asgari ücret tutarları için <a href="/araclar/asgari-ucret-hesaplama">asgari ücret hesaplama</a>, bayram çalışması için <a href="/araclar/resmi-tatil-mesaisi-hesaplama">resmî tatil mesaisi hesaplama</a>, zammın enflasyon karşısındaki reel değişimi için <a href="/araclar/enflasyon-hesaplama">enflasyon hesaplama</a> araçlarına bakabilirsiniz.</p>
<p>Hesaplama bilgilendirme amaçlıdır.</p>',
    'sgk-tesvik-hesaplama' => '<h2>SGK teşviki nasıl hesaplanır?</h2>
<p>İşveren, her çalışan için prime esas kazanç (PEK) üzerinden işveren SGK payı ve işsizlik sigortası işveren payı öder. Teşvikler bu yükün bir kısmını devletin ya da İşsizlik Sigortası Fonu\'nun üstlenmesi demektir. Bu araç, kuralı açık olan iki desteği hesaplar: 5510 sayılı Kanun md. 81/1-ı kapsamındaki hazine prim indirimi ve 5510 geçici md. 112 kapsamındaki asgari ücret desteği. Diğer teşvikler, şartları çalışana ve işyerine göre değiştiği için aşağıda bilgi olarak listelenmiştir.</p>
<h2>Formül</h2>
<ul>
<li><code>PEK = brüt ücret</code>; gün orantılı tabanın (asgari ücret / 30 × gün) altındaysa tabana, tavanın (taban × 9) üstündeyse tavana çekilir.</li>
<li><code>İşveren primi = PEK × işveren SGK oranı + PEK × %2</code> (işveren SGK payı ve işsizlik işveren payı; o yıl yürürlükteki oranlar)</li>
<li><code>Hazine indirimi = PEK × teşvik puanı / 100</code>. 2026\'da imalat sektöründe (NACE C) 5 puan, diğer sektörlerde 2 puandır.</li>
<li><code>Asgari ücret desteği = günlük destek × prim günü</code>; 2026\'da günlük 42,33 TL, 30 gün için 1.269,90 TL. İşyerinde desteklenen toplam gün, 2025\'in aynı ayında günlük PEK\'i 1.300 TL (toplu iş sözleşmesi kapsamındaki işyerlerinde 2.600 TL) ve altında bildirilen sigortalıların gün sayısını aşamaz.</li>
<li><code>Teşvik sonrası işveren primi = işveren primi − hazine indirimi − asgari ücret desteği</code></li>
</ul>
<h2>Örnek hesaplama</h2>
<p>Asgari ücretle (33.030,00 TL brüt, günlük PEK 1.101,00 TL), 30 gün çalışan 10 kişilik bir işyerinde 2026 için teşvik tutarları:</p>
<table>
<thead><tr><th>Kalem</th><th>İmalat dışı (2 puan)</th><th>İmalat (5 puan)</th></tr></thead>
<tbody>
<tr><td>Hazine indirimi, kişi başı</td><td>33.030,00 × %2 = 660,60 TL</td><td>33.030,00 × %5 = 1.651,50 TL</td></tr>
<tr><td>Hazine indirimi, 10 kişi</td><td>6.606,00 TL</td><td>16.515,00 TL</td></tr>
<tr><td>Asgari ücret desteği, 10 kişi</td><td>12.699,00 TL</td><td>12.699,00 TL</td></tr>
<tr><td>Aylık toplam teşvik</td><td><strong>19.305,00 TL</strong></td><td><strong>29.214,00 TL</strong></td></tr>
</tbody>
</table>
<p>Teşvik sonrası ödenecek işveren primi, işveren primi toplamından bu teşvik tutarı düşülerek bulunur; araç işveren primini o yıl yürürlükteki işveren SGK ve işsizlik oranlarıyla hesaplar. Örnek, işyerinin 2025\'in aynı ayında da 10 kişiyi 30\'ar gün günlük 1.300 TL ve altı PEK ile bildirdiğini varsayar.</p>
<h2>Bilgi olarak: diğer işveren teşvikleri</h2>
<p>Aşağıdaki teşvikler bu araçta hesaplanmaz; şartları çalışanın yaşına, işsizlik süresine, kayıtlı olduğu listelere ve işyerinin önceki dönem istihdamına göre değişir.</p>
<ul>
<li><strong>4447 sayılı Kanun geçici md. 10 (6111 teşviki):</strong> genç ve kadın istihdamında, ilave istihdam şartıyla işveren SGK payının tamamı, 12 ile 54 ay arasında değişen sürelerle İşsizlik Sigortası Fonu\'ndan karşılanır. Hazine indirimiyle birlikte uygulanmaz. Madde, 7599 sayılı Kanunun 3. maddesiyle (Resmî Gazete 10.12.2026, sayı 33456) 31.12.2028\'e kadar uygulanır; Cumhurbaşkanı bu süreyi 31.12.2029\'a kadar uzatabilir. Daha önce süre 10769 sayılı Cumhurbaşkanı Kararıyla (Resmî Gazete 25.12.2025) 31.12.2026\'ya uzatılmıştı.</li>
<li><strong>Engelli çalışan teşviki (5510 md. 81 ve 4857 md. 30):</strong> kontenjan dahilinde çalıştırılan engelli sigortalıların işveren payı Hazine tarafından karşılanır.</li>
<li><strong>Ar-Ge ve tasarım merkezleri (5746 sayılı Kanun):</strong> Ar-Ge personelinin işveren payının yarısı Hazine tarafından karşılanır.</li>
<li><strong>Yatırım teşvik belgesi kapsamındaki sigorta primi desteği:</strong> belgede yazan ilave istihdam için, bölgeye ve süreye göre işveren payı desteklenir.</li>
<li><strong>İşbaşı eğitim programı ve mesleki eğitim sonrası istihdam:</strong> İŞKUR programlarından gelenler için ek süreler ve destekler söz konusu olabilir.</li>
</ul>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Teşviklerden yararlanmak için kural olarak SGK\'ya vadesi geçmiş prim borcu bulunmaması, aylık prim ve hizmet belgelerinin yasal süresinde verilmesi ve kayıt dışı sigortalı çalıştırılmaması gerekir.</li>
<li>Aynı çalışan için birden fazla teşvikin şartı sağlanıyorsa genellikle yalnızca biri uygulanır; işveren en avantajlı olanı seçer.</li>
<li>Asgari ücret desteği özel sektör işverenlerine verilir; kamu idareleri yararlanamaz. Destekli gün sayısı 2025\'in aynı ayında günlük PEK\'i 1.300 TL (TİS\'te 2.600 TL) ve altında bildirilenlerin prim gün sayısıyla sınırlıdır ve 2026\'daki sigortalı sayısı 2025\'te en az sigortalı bildirilen ayın altına düşerse destek uygulanmaz. Araç bu sınırları hesaba katmaz.</li>
<li>İmalattaki 5 puan (5510 geçici md. 108) ve asgari ücret desteği 31.12.2026\'ya kadar uygulanır. Cumhurbaşkanı imalattaki 5 puanı 31.12.2027\'ye kadar uzatabilir; uzatma kararı yayımlanmazsa 01.01.2027\'den itibaren imalatta da 2 puan uygulanır. Asgari ücret desteğinin 2027\'de sürmesi için kanun gerekir. Araç, hesap dönemi 31.12.2026\'dan sonraysa asgari ücret desteğini sıfır alır.</li>
<li>Sektör puanı, SGK sisteminde işyerinin NACE koduna göre otomatik belirlenir; NACE değişikliği izleyen aydan itibaren uygulanır.</li>
</ul>
<p>Teşvik sonrası toplam personel maliyeti için <a href="/araclar/isveren-maliyeti-hesaplama">işveren maliyeti hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81/1-ı (prim indirimi; 7566 sayılı Kanunla 2026\'da imalat dışı 2 puan, imalatta geçici md. 108 uyarınca 5 puan — SGK 2026/1 Genelgesi, 06.01.2026), geçici md. 112 (asgari ücret desteği; 7573 sayılı Kanun md. 8 — SGK 2026/8 Genelgesi, 05.03.2026: günlük 42,33 TL; gün sınırının hesabında 2025 aynı ayındaki günlük PEK eşiği 1.300 TL / TİS\'li işyerinde 2.600 TL), md. 82 (prime esas kazanç alt ve üst sınırı) ve <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> geçici md. 10 (7599 sayılı Kanun md. 3 ile 31.12.2028\'e kadar). Kaynaklar: SGK genelgeleri (alomaliye.com yayımı), mevzuat.gov.tr, Resmî Gazete; kaynak ve kontrol tarihi 15.12.2026.</p>',
    'dogum-izni-hesaplama' => '<h2>Doğum izni kaç hafta?</h2>
<p>4857 sayılı İş Kanunu\'nun 74. maddesi, 7578 sayılı Kanunla (RG 01.05.2026/33240, yayımı tarihinde yürürlükte) değiştirildi. Kadın işçinin analık izni artık <strong>doğumdan önce 8, doğumdan sonra 16 hafta, toplam 24 hafta</strong>dır. Çoğul gebelikte doğum öncesine 2 hafta eklenir ve toplam 26 hafta olur. Doktor onayıyla doğuma <strong>2 hafta</strong> kalana kadar çalışılabilir; çalışılan süre doğum sonrasına eklenir. Eşin babalık izni 10 güne çıktı. Aynı süreler 657 sayılı Kanuna tabi memurlar için de uygulanır.</p>

<h2>Doğum izni nasıl hesaplanır?</h2>
<ol>
<li><strong>Başlangıç:</strong> tahmini doğum tarihinden 56 gün (çoğulda 70 gün) önce. Doktor onayıyla daha geç başlanabilir, ancak doğuma en az 14 gün kalmalıdır.</li>
<li><strong>Doğum öncesi kullanılan gün:</strong> izin başlangıcından gerçek doğum gününe kadar geçen gün.</li>
<li><strong>Aktarılan gün:</strong> 56 (çoğulda 70) gün ile kullanılan gün arasındaki fark. Erken doğumda ve doktor onayıyla geç çıkışta bu günler doğum sonrasına eklenir; böylece toplam süre değişmez.</li>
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
<p><strong>Örnek 1 (tekil, standart):</strong> Tahmini ve gerçek doğum 15.03.2027. İzin 18.01.2027\'de başlar, 04.07.2027\'de biter; işe dönüş 05.07.2027. Toplam 168 gün. İlk doğumda 05.07.2027\'den itibaren 60 gün yarım çalışma hakkı vardır.</p>
<p><strong>Örnek 2 (erken doğum):</strong> Tahmini 15.03.2027, izin 18.01.2027\'de başladı, doğum 01.03.2027. Doğumdan önce 42 gün kullanıldı; kalan 14 gün doğum sonrasına eklenir: 112 + 14 = 126 gün, bitiş yine 04.07.2027.</p>
<p><strong>Örnek 3 (doğuma 2 hafta kalana kadar çalışma):</strong> İzne 01.03.2027\'de çıkılırsa 42 gün aktarılır; doğum sonrası 154 gün, bitiş 15.08.2027, işe dönüş 16.08.2027.</p>
<p><strong>Örnek 4 (çoğul gebelik):</strong> Doğum 15.03.2027 ise izin 04.01.2027\'de başlar, 04.07.2027\'de biter (182 gün); ilk doğumda yarım çalışma 90 gün.</p>
<p><strong>Örnek 5 (analık ödeneği):</strong> Son 12 ayda 360 gün, toplam 396.360 TL prime esas kazanç: günlük kazanç 1.101,00 TL, günlük ödenek 734,00 TL, 168 gün için <strong>123.312,00 TL</strong> (çoğulda 133.588,00 TL). İlk doğumda yarım çalışma ödeneği 30 gün × 1.101,00 = 33.030,00 TL, damga vergisi düşülünce <strong>32.779,30 TL</strong>.</p>
<p>Örnek 6 (asgari ücretin üzerinde kazanç): Son 12 ayda her ay 60.000 TL prime esas kazanç ve 360 prim günü varsa toplam 720.000 TL\'dir. Günlük kazanç 720.000 / 360 = 2.000,00 TL, günlük ödenek 1.333,33 TL, 168 günlük analık ödeneği 223.999,44 TL olur.</p>
<p>Örnek 7 (üst sınır): Günlük kazanç, 2026 üst sınırı olan 9.909,00 TL\'yi aşamaz. Bu sınırdaki bir çalışana günlük 6.606,00 TL, 168 gün için 1.109.808,00 TL ödenir; ücret bundan yüksek olsa da ödenek artmaz.</p>

<h2>Doğum izninde maaşı kim öder?</h2>
<p>İş Kanunu md. 74, analık izni süresi için işverene ücret ödeme yükümlülüğü yüklemez; ücretli izin olarak yalnız hamilelikteki periyodik kontrolleri sayar. Bu dönemde kadın işçinin geliri SGK\'nın analık ödeneğidir: 5510 sayılı Kanun md. 18/1-c ödeneği doğumdan önceki 8 ve sonraki 16 haftada çalışmadığı her gün için verir. İş sözleşmesi ya da toplu sözleşme ücretin işverence de ödenmesini öngörebilir.</p>
<p>Bağ-Kur (4/1-b) sigortalısı kadın da analık ödeneği alır. Md. 18\'in ikinci fıkrası buna bir şart ekler: genel sağlık sigortası primi dahil tüm prim ve prime ilişkin borçların ödenmiş olması. Doğumdan önceki bir yılda en az 90 gün kısa vadeli sigorta primi şartı 4/1-b için de geçerlidir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Eski süreleri kullanmak:</strong> 01.05.2026\'dan önce doğum sonrası izin 8 haftaydı (toplam 16 hafta). Bu tarihten sonraki doğumlarda 16 hafta uygulanır.</li>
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
</ul>
<p>Hesaplama bilgilendirme amaçlıdır; tarihler hekim raporuna, ödenek tutarı SGK ve İŞKUR kayıtlarına göre kesinleşir. Hekim raporuyla süre uzatılması, kısmi süreli çalışma, toplu sözleşmeyle işverence ödenen ücret ve memurlara özgü ek haklar bu hesabın kapsamı dışındadır. Son kontrol: 01.12.2026.</p>
<p>İlgili araçlar: <a href="/araclar/rapor-parasi-hesaplama">Rapor Parası Hesaplama</a> (aynı ödenek kuralı), <a href="/araclar/asgari-ucret-hesaplama">Asgari Ücret Hesaplama</a>, <a href="/araclar/is-gunu-hesaplama">İş Günü Hesaplama</a>, <a href="/araclar/gun-hesaplama">Gün Hesaplama</a>, <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a>. Babalık, evlilik ve ölüm izninin kaç gün olduğunu ve işe dönüş tarihini <a href="/araclar/mazeret-izni-hesaplama">Mazeret İzni Hesaplama</a> aracıyla bulabilirsiniz.</p>',
    'memur-maasi-hesaplama' => '<h2>Memur maaşı nasıl hesaplanır?</h2>
<p>657 sayılı Devlet Memurları Kanununa tabi kadrolu memurun maaşı, göstergelerin <strong>memur maaş katsayılarıyla</strong> çarpılmasıyla bulunan kalemlerden oluşur. Katsayılar (aylık, taban aylık ve yan ödeme) Hazine ve Maliye Bakanlığının Ocak ve Temmuz\'da yayımladığı mali ve sosyal haklar genelgesiyle belirlenir. Bu araç unvan cetveli kullanmaz: derece/kademe, ek gösterge, yan ödeme puanı, özel hizmet tazminatı (ÖHT) ve ek ödeme oranını bordronuzdan siz girersiniz; katsayılar, toplu sözleşme göstergeleri, vergi ve kesinti oranları sitenin parametrelerinden gelir.</p>
<ol>
<li><strong>Katsayılar:</strong> Seçilen ayın yarıyılındaki aylık, taban aylık ve yan ödeme katsayısı alınır (2026 Temmuz: 1,575512; 25,794915; 0,499649).</li>
<li><strong>Brüt kalemler:</strong> Her kalem ayrı ayrı hesaplanıp kuruşa yuvarlanır (tablo aşağıda).</li>
<li><strong>Sosyal güvenlik:</strong> 2008 sonrası başlayanlarda (5510, 4/c) prime esas kazancın %9\'u emeklilik, %5\'i genel sağlık sigortası primi; 2008 öncesi başlayanlarda (5434) keseneğe esas aylığın %16\'sı emekli keseneği kesilir.</li>
<li><strong>Gelir vergisi:</strong> Vergiye tabi kalemlerden sosyal güvenlik kesintisi, sendika aidatı ve engellilik indirimi düşülür; yıl başından beri biriken (kümülatif) matrahla ücret tarifesi uygulanır, asgari ücret gelir vergisi istisnası düşülür.</li>
<li><strong>Damga vergisi:</strong> Aile yardımı dışındaki tüm ödemeler binde 7,59 ile vergilenir, asgari ücretin damga vergisi kadar istisna uygulanır.</li>
<li><strong>Net maaş:</strong> Toplam brütten sosyal güvenlik kesintisi, gelir vergisi, damga vergisi, sendika aidatı ve varsa BES katkısı düşülür.</li>
</ol>

<h2>Memur maaşı kalemleri ve kesintilere tabi olma durumu</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Gelir v.</th><th>Damga v.</th><th>SGK (5510)</th><th>Kesenek (5434)</th></tr></thead>
<tbody>
<tr><td>Aylık</td><td>gösterge (derece/kademe) × aylık katsayı</td><td>var</td><td>var</td><td>var</td><td>var</td></tr>
<tr><td>Ek gösterge aylığı</td><td>ek gösterge × aylık katsayı</td><td>var</td><td>var</td><td>var</td><td>var</td></tr>
<tr><td>Taban aylığı</td><td>1.000 × taban aylık katsayısı</td><td>var</td><td>var</td><td>var</td><td>var</td></tr>
<tr><td>Kıdem aylığı</td><td>hizmet yılı × 20 (25 yıl ve üzeri 500) × aylık katsayı</td><td>var</td><td>var</td><td>var</td><td>var</td></tr>
<tr><td>Yan ödeme</td><td>puan × yan ödeme katsayısı</td><td>var</td><td>var</td><td>yok</td><td>yok</td></tr>
<tr><td>Özel hizmet tazminatı</td><td>en yüksek devlet memuru aylığı × oran</td><td>var</td><td>var</td><td>var (asıl oran)</td><td>yok</td></tr>
<tr><td>Ek ödeme</td><td>en yüksek devlet memuru aylığı × oran</td><td>yok</td><td>var</td><td>yok</td><td>yok</td></tr>
<tr><td>İlave ödeme</td><td>15.965 × aylık katsayı</td><td>yok</td><td>var</td><td>yok</td><td>yok</td></tr>
<tr><td>Toplu sözleşme ikramiyesi</td><td>707 × aylık katsayı (sendika üyesine, her ay)</td><td>yok</td><td>var</td><td>yok</td><td>yok</td></tr>
<tr><td>Aile yardımı — eş</td><td>2.273 × aylık katsayı</td><td>yok</td><td>yok</td><td>yok</td><td>yok</td></tr>
<tr><td>Aile yardımı — çocuk</td><td>250 × aylık katsayı (0–6 yaş iki katı; engelli çocukta %60 fazlası)</td><td>yok</td><td>yok</td><td>yok</td><td>yok</td></tr>
</tbody>
</table>
<p><strong>En yüksek devlet memuru aylığı</strong> (ek gösterge dahil) = (1.500 + 8.000) × aylık katsayı = 2026 Temmuz için 14.967,36 TL. 5434\'e tabi memurlarda keseneğe esas aylığa ayrıca "yansıma" eklenir: en yüksek devlet memuru aylığının ek göstergeye göre %55 ile %255 arasındaki oranı (5434 ek md. 70/b; ek gösterge 3600–5399 için %145). Toplu sözleşme göstergeleri (eş 2.273, ikramiye 707, engelli çocuk %60) 8. Dönem Kamu Görevlileri Hakem Kurulu kararından gelir ve 2026–2027 için geçerlidir; bu değerler, katsayılar ve kesinti oranları yeni genelge ve kararlar yayımlandığında güncellenir.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Örnek 1 (9/1, 1 yıl, yan ödeme 800 puan, ÖHT %40, ek ödeme %85, bekâr, 2008 sonrası, Temmuz 2026):</strong> aylık 976,82 + taban 25.794,92 + kıdem 31,51 + yan ödeme 399,72 + ÖHT 5.986,95 + ek ödeme 12.722,26 + ilave ödeme 25.153,05 = toplam brüt <strong>71.065,23 TL</strong>. Prime esas kazanç 32.790,20 TL; SGK primi 2.951,12 + GSS 1.639,51. Gelir vergisi matrahı 28.599,29 TL; kümülatif matrah girilmezse araç Ocak–Haziran aylarını aynı kadroyla, o ayların (2026/1) katsayılarıyla hesaplar: 6 × 25.193,16 = 151.158,96 TL (tahmini). Gelir vergisi 4.289,89 − istisna 4.289,89 = 0 TL; damga vergisi 539,39 − 250,70 = 288,69 TL. <strong>Net maaş 66.185,91 TL</strong>. Yıl içinde kadro, kademe ya da puanlarınız değiştiyse bordrodaki gerçek kümülatifi girin.</p>
<p><strong>Örnek 2 (5/3, 12 yıl, evli, eşi çalışmıyor, 4 ve 9 yaşında iki çocuk, sendika üyesi, aidat 350 TL, Ağustos 2026):</strong> eş yardımı 3.581,14 TL, çocuk yardımı 787,76 + 393,88 TL, toplu sözleşme ikramiyesi 1.113,89 TL dahil toplam brüt 80.765,20 TL; <strong>net maaş 74.746,94 TL</strong> (kümülatif tahmini).</p>
<p><strong>Örnek 3 (rejim farkı, 1/4, ek gösterge 3600, 26 yıl, Aralık 2026):</strong> aynı kadroda 2008 öncesi (5434) memurun emekli keseneği 9.011,28 TL (keseneğe esas aylık 56.320,47 TL, yansıma dahil), net <strong>79.618,87 TL</strong>; 2008 sonrası (5510) memurun SGK primi 6.103,75 TL, net <strong>80.411,53 TL</strong>.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Yan ödemeyi TL olarak girmek:</strong> Yan ödeme alanına puan girilir (bordrodaki TL ÷ yan ödeme katsayısı = puan). ÖHT ve ek ödeme alanlarına yüzde oran girilir.</li>
<li><strong>İlave ÖHT puanını prime esas kazanca katmak:</strong> Toplu sözleşmeyle eklenen ilave puanlar (şube müdürü +40, şef +22 gibi) asıl tazminata ilavedir; 5510\'da prime esas kazanca girmez. Bu puanları "İlave ÖHT" alanına ayrı girin.</li>
<li><strong>Ek ödemenin vergisini aramak:</strong> Ek ödeme, ilave ödeme ve toplu sözleşme ikramiyesi yalnız damga vergisine tabidir; bu yüzden net maaş, gelir vergisine tabi tutarın üzerinde çıkar.</li>
<li><strong>Kümülatif matrahı atlamak:</strong> Gelir vergisi yıl içinde dilim değiştikçe artar. Alanı boş bırakırsanız araç önceki ayları sizin bugünkü kadro ve puanlarınızla, her ayın kendi katsayısıyla hesaplayıp toplar (tahmini). Yıl içinde terfi, kademe ilerlemesi, ücretsiz izin ya da ek ödeme değişikliği olduysa bir önceki ay bordrosundaki kümülatif matrahı girin.</li>
<li><strong>Toplu sözleşme ikramiyesini üç ayda bir sanmak:</strong> 7524 sayılı Kanunla (2024) ikramiye her ay ödenir; yalnız sendika ödentisi kesilen üyeler alır.</li>
</ul>

<h2>Kapsam ve varsayımlar</h2>
<p>Vekâlet ücreti, fazla çalışma, nöbet, ek ders, döner sermaye, icap, ikinci görev, yurt dışı aylığı, fark tazminatı, kıst aylık (göreve başlama/ayrılma ayı), giyim ve yiyecek yardımı, doğum ve ölüm yardımı, nafaka ve icra kesintileri hesaplanmaz. Sözleşmeli personel (4/B), işçiler ve kendi kanunu olan hâkim, savcı, öğretim üyesi, asker ve emniyet mensupları kapsam dışıdır. 5434\'e tabi memurlarda BES esası kanunda ayrıca tanımlanmadığından BES tutarını bordrodan girin; makam, görev ve temsil tazminatının keseneğe etkisi doğrulanmadığından keseneğe katılmaz. İlave ödeme (15.965 gösterge) kısmi zamanlı ve bir yıldan kısa sözleşmelilere ödenmez; araç kadrolu memur varsayar.</p>
<p><strong>Beta notu:</strong> Hazine ve Maliye Bakanlığının 02.07.2026 tarihli genelgesindeki şube müdürü (1/1) örneğinde resmî net 102.085,23 TL\'dir; aynı girdilerle araç 102.087,31 TL hesaplıyor. 2,08 TL\'lik farkın nedeni (genelgenin hesap varsayımları yayımlanmıyor) belirlenemedi. Diğer örnekler kalem kalem resmî formüllerle çözülmüş sentetik vakalardır.</p>

<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 43 (gösterge tablosu), md. 152 (yan ödeme ve tazminatlar), md. 154, md. 202–206 (aile yardımı) — <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.5.657.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li>375 sayılı KHK md. 1/A (taban ve kıdem aylığı), ek md. 4 (toplu sözleşme ikramiyesi), ek md. 9 (ek ödeme), ek md. 40 (ilave ödeme) — <a href="https://www.mevzuat.gov.tr/mevzuatmetin/4.5.375.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80–81 (prime esas kazanç, prim oranları; 7566 s.K.), geçici md. 4 (5434\'lüler) — <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.5.5510.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5434&amp;MevzuatTur=1&amp;MevzuatTertip=3">5434 sayılı T.C. Emekli Sandığı Kanunu</a> md. 14 (kesenek %16, kurum karşılığı %20), ek md. 70/b (yansıma oranları) — <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.3.5434.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">Gelir Vergisi Kanunu</a> md. 23/18 (asgari ücret istisnası), md. 31 (engellilik indirimi), md. 63 (matrahtan indirimler), md. 103 (tarife) — <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.4.193.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li>Kamu Görevlileri Hakem Kurulu 26.08.2025 tarihli, 2025/1 sayılı Kararı (8. Dönem Toplu Sözleşme; md. 22, 39, 45) — <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827-18.pdf" rel="noopener">Resmî Gazete 27.08.2025</a></li>
<li>Hazine ve Maliye Bakanlığı Mali ve Sosyal Haklar Genelgeleri (2026 Ocak Sıra No 1, Temmuz Sıra No 5) — <a href="https://ms.hmb.gov.tr/" rel="noopener">ms.hmb.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4632&amp;MevzuatTur=1&amp;MevzuatTertip=5">4632 sayılı Bireysel Emeklilik Kanunu</a> ek md. 2 (otomatik katılım, %3)</li>
</ul>
<p>Hesaplama bilgilendirme amaçlıdır; kesin tutar kurumunuzun bordrosu ve e-Devlet\'teki e-Bordro\'dur. Son kontrol: 02.12.2026.</p>
<p>İlgili sayfalar: <a href="/oranlar/memur-maas-katsayilari">Memur maaş katsayıları</a>, <a href="/araclar/memur-maas-zammi-hesaplama">Memur Maaş Zammı Hesaplama</a>, <a href="/araclar/emekli-ikramiyesi-hesaplama">Memur Emekli İkramiyesi Hesaplama</a>, <a href="/araclar/maas-hesaplama">Maaş Hesaplama (özel sektör)</a>, <a href="/araclar/engellilik-indirimi-hesaplama">Engellilik İndirimi Hesaplama</a>, <a href="/oranlar/gelir-vergisi-dilimleri">Gelir vergisi dilimleri</a>.</p>',
    'yemek-ve-yol-istisnasi-hesaplama' => '<h2>Yemek ve yol istisnası nedir?</h2>
<p>İşverenin çalışana sağladığı yemek ve işe gidiş-geliş (yol) menfaatleri kural olarak ücrettir. Gelir Vergisi Kanunu\'nun 23. maddesi bu menfaatlerin belirli bir günlük tutara kadar olan kısmını gelir vergisinden, 5510 sayılı Kanunun 80. maddesi de yemek bedelini belirli tutara kadar SGK priminden istisna tutar. İstisnayı aşan kısım bordroda brüt ücrete eklenir; gelir vergisi, damga vergisi ve (SGK sınırını aşıyorsa) prim hesaplanır.</p>

<h2>2026 günlük tutarları</h2>
<table>
<thead><tr><th>Ödeme şekli</th><th>Gelir vergisi istisnası</th><th>SGK prim istisnası</th></tr></thead>
<tbody>
<tr><td>İşyerinde verilen yemek</td><td>Tutar sınırı yok</td><td>Tutar sınırı yok</td></tr>
<tr><td>Yemek kartı, kupon, çek</td><td>300 TL (KDV hariç; KDV dahil 330 TL)**</td><td>300 TL</td></tr>
<tr><td>Nakit yemek bedeli</td><td>300 TL</td><td>300 TL</td></tr>
<tr><td>İşverenin servis hizmeti</td><td>Tutar sınırı yok</td><td>Prime tabi değil</td></tr>
<tr><td>Toplu taşıma kartı, bilet</td><td>158 TL</td><td>Tartışmalı: araçta varsayılan prime tabi, isteğe bağlı prim dışı*</td></tr>
<tr><td>Nakit yol parası</td><td>İstisna yok</td><td>Prime tabi (5510 md. 80/1-c; SGK 2020/20 Genelgesi)</td></tr>
</tbody>
</table>
<p>Gelir vergisi tutarları 332 Seri No.lu Gelir Vergisi Genel Tebliği ile belirlenmiştir (GVK md. 23/1-8 yemek, 23/1-10 işyerine gidiş-geliş). SGK yemek istisnası, 7577 sayılı Kanunla 5510 sayılı Kanunun 80. maddesine eklenen hükümle 17.04.2026\'dan itibaren günlük 300 TL\'dir; SGK 2026/12 sayılı Genelge uygulamanın ayrıntılarını açıklar. 16.04.2026\'ya kadar olan günlerde ise SGK 2024/17 sayılı Genelge uygulanır: yalnız yemekte kullanılabilen kart, kupon ve çeke yüklenen tutarın tamamı prim dışıdır; nakit ödemede ve başka amaçla da harcanabilen kartlarda günlük 158 TL\'ye kadar kısım prim dışıdır. Nisan 2026 gibi iki dönemi kapsayan bir ayda 1–16 Nisan ve 17–30 Nisan günlerini ayırıp aracı iki kez çalıştırın. İstisnalar yalnızca <strong>fiilen çalışılan günler</strong> için geçerlidir; yıllık izin ve raporlu günler sayılmaz.</p>
<p>* Nakit olarak ödenen yol parası, 5510 sayılı Kanunun 80. maddesinin birinci fıkrasının (c) bendi ve SGK 2020/20 sayılı Genelge uyarınca prime esas kazanca dahildir. Toplu taşıma kartının veya biletinin SGK karşısındaki durumu ise açık bir kanun hükmüne değil, ayni yardım yorumuna dayanır; bazı yorumlar kartı tamamen prim dışı, bazıları günlük 158 TL\'yi aşan kısmı ya da tamamını prime tabi saymaktadır. Bu yüzden araç tutucu yaklaşımla kart ve bilet tutarını varsayılan olarak prime tabi sayar; "Toplu taşıma kartını/biletini SGK\'da prim dışı say" seçeneğini işaretlerseniz ayni yardım görüşüne göre tamamı prim dışı tutulur. Uygulamada farklı görüşler bulunduğundan sonucu bu yönüyle kontrol edin.</p>
<p>** Kartta 330 TL karşılaştırması, karta yüklenen tutarın restoran harcamasının KDV\'sini içerdiği yorumuna dayanır. Araçta yüklemeyi KDV dahil mi KDV hariç mi girdiğinizi seçersiniz: KDV dahil tutar 300 × 1,10 = 330 TL ile, KDV hariç tutar 300 TL ile karşılaştırılır.</p>

<h2>Hesaplama formülü</h2>
<ul>
<li><code>Günlük istisna = en düşük (günlük ödeme, günlük sınır)</code></li>
<li><code>Aylık istisna = günlük istisna × çalışılan gün</code></li>
<li><code>Ücrete eklenen = aylık ödeme − aylık istisna</code></li>
<li><code>Damga vergisi = ücrete eklenen × binde 7,59</code></li>
</ul>
<p>Damga vergisi hesabı, çalışanın ücretinin asgari ücret veya üzerinde olduğunu ve asgari ücret istisnasının başka kalemlerle kullanıldığını varsayar; kısmi süreli çalışanda asgari ücret damga istisnası nedeniyle gerçek tutar daha düşük çıkabilir.</p>
<p>Kartlı yemek ödemesinde yükleme tutarı KDV dahil girildiyse gelir vergisi sınırı 300 × 1,10 = 330 TL olarak, KDV hariç girildiyse 300 TL olarak karşılaştırılır.</p>

<h2>Örnek hesaplama</h2>
<p>Ay içinde 22 gün çalışan bir personelin kartına günlük 400 TL (KDV dahil) yemek bedeli ve toplu taşıma kartına günlük 200 TL yükleniyor. Toplu taşıma kartı SGK\'da varsayılan olarak prime tabi sayılmıştır.</p>
<table>
<thead><tr><th></th><th>Yemek</th><th>Yol</th><th>Toplam</th></tr></thead>
<tbody>
<tr><td>Aylık ödeme</td><td>8.800,00</td><td>4.400,00</td><td>13.200,00</td></tr>
<tr><td>Gelir vergisi istisnası</td><td>7.260,00</td><td>3.476,00</td><td>10.736,00</td></tr>
<tr><td>Ücrete eklenen</td><td>1.540,00</td><td>924,00</td><td>2.464,00</td></tr>
<tr><td>SGK istisnası</td><td>6.600,00</td><td>0,00</td><td>6.600,00</td></tr>
<tr><td>SGK primine tabi</td><td>2.200,00</td><td>4.400,00</td><td>6.600,00</td></tr>
</tbody>
</table>
<p>Yemekte gelir vergisi istisnası 330 × 22 = 7.260 TL, SGK istisnası 300 × 22 = 6.600 TL\'dir. Yolda gelir vergisi istisnası 158 × 22 = 3.476 TL\'dir; kartı SGK\'da prim dışı sayma seçeneği işaretlenirse yolun 4.400 TL\'si de prim dışı olur ve SGK primine tabi toplam 2.200 TL\'ye iner. Yükleme KDV hariç girilseydi yemekte gelir vergisi istisnası 300 × 22 = 6.600 TL, ücrete eklenen 2.200 TL olurdu. Ücrete eklenen 2.464 TL için damga vergisi 2.464 × binde 7,59 = 18,70 TL olur. Aynı personele yemek bedeli nakit olarak günlük 350 TL ödenseydi istisna her iki açıdan 300 × 22 = 6.600 TL, ücrete eklenen 1.100 TL olurdu.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>İşyerinde yemek verilen günler için ayrıca ödenen yemek bedelinin tamamı ücrettir. SGK Genelgesindeki örnekte 12 gün işyerinde yemek yiyen ve kalan 10 gün için 4.000 TL nakit alan işçide 10 × 300 = 3.000 TL istisna, 1.000 TL prime tabidir.</li>
<li>Yemek bedeli asgari ücrete ek olarak ödenir; brüt asgari ücretin içinde gösterilemez.</li>
<li>Yol istisnası, işveren servis sağlamıyorsa ve ödeme toplu taşıma kartı, bileti veya benzeri ödeme araçlarıyla yapılıyorsa uygulanır. Nakit yol parası tutarı ne olursa olsun ücrettir ve prime tabidir (5510 md. 80/1-c; SGK 2020/20 Genelgesi).</li>
<li>Ücrete eklenen tutarın gelir vergisi, çalışanın kümülatif matrahına göre bordroda hesaplanır. Toplam etkiyi görmek için <a href="/araclar/maas-hesaplama">maaş hesaplama</a> aracını kullanabilirsiniz.</li>
<li>Tutarlar her yıl yeniden değerleme oranıyla güncellenir; 2027 tutarları açıklandığında parametreler güncellenecektir.</li>
</ul>

<p>Geçici görev yolluklarında ödenen gündelikler için <a href="/araclar/harcirah-hesaplama">harcırah hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/1-8 ve 23/1-10; Gelir Vergisi Genel Tebliği Seri No: 332 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 33124 5. mükerrer</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80/1-b-9 (7577 sayılı Kanunla eklendi, <a href="https://www.resmigazete.gov.tr/eskiler/2026/04/20260417.htm">Resmî Gazete 17.04.2026, 33227</a>); 5510 sayılı Kanun md. 80/1-c ve SGK 2020/20 sayılı Genelge (nakit yol parası); SGK 2026/12 sayılı Genelge (07.05.2026) ve 2024/17 sayılı Genelge; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo (GVK 23. maddedeki ücretlere ilişkin kâğıtlar). Son kontrol tarihi: 24.11.2026.</p>',
    'asgari-iscilik-hesaplama' => '<h2>Asgari işçilik nedir?</h2>
<p>Asgari işçilik, bir inşaat ya da ihale işinin yapılabilmesi için gereken en az işçilik tutarıdır. 5510 sayılı Kanun\'un 85. maddesine göre özel nitelikteki inşaatlarda ve kamu ihalesiyle yaptırılan işlerde SGK, yeterli işçilik bildirilip bildirilmediğini araştırır. Bildirilen prime esas kazançlar asgari işçilikten azsa aradaki fark için prim, gecikme cezası ve gecikme zammıyla birlikte tahakkuk ettirilir. İlişiksizlik belgesi de bu araştırmanın sonucuna bağlıdır.</p>

<h2>Asgari işçilik nasıl hesaplanır?</h2>
<ol>
<li><strong>Birim maliyet:</strong> Çevre, Şehircilik ve İklim Değişikliği Bakanlığının yıllık "Yapı Yaklaşık Birim Maliyetleri" tebliğinden yapı sınıfının metrekare bedeli alınır. Aynı yıl içinde başlayıp biten işte bitiş yılının bedeli kullanılır. Birden fazla yıla yayılan işte bitiş yılı hariç, başlangıç yılından itibaren yılların bedellerinin aritmetik ortalaması alınır (SSİY md. 111/6, 16.05.2026 değişikliği).</li>
<li><strong>İnşaat maliyeti:</strong> ruhsattaki yapı alanı × birim maliyet.</li>
<li><strong>Oran:</strong> Oran yapı sınıfına göre değil, SGK Asgari İşçilik Tespit Komisyonu tebliğinin ekindeki iş türü listesine göre belirlenir (betonarme karkas %9, yığma %12, prefabrik %7 gibi). Ünite araştırmasında oranın %25 eksiği uygulanır; %9 için %6,75. Tescil edilmemiş ya da hiç işçilik bildirilmemiş işte eksiltme yapılmaz.</li>
<li><strong>Fark:</strong> bildirilmesi gereken işçilik − bildirilen prime esas kazanç. Sonuç sıfırın altındaysa yeterli işçilik bildirilmiştir.</li>
<li><strong>Fark prim:</strong> fark × (SGK işçi %14 + işsizlik işçi %1 + SGK işveren %21,75 + işsizlik işveren %2) = fark × %38,75 (2026). Gecikme cezası ve gecikme zammı ayrıca hesaplanır.</li>
</ol>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>İnşaat maliyeti</td><td>alan (m²) × birim maliyet (TL/m²)</td></tr>
<tr><td>Uygulanan oran</td><td>iş türü oranı × 0,75 (tescilsiz işte × 1)</td></tr>
<tr><td>Gereken işçilik (özel inşaat)</td><td>Σ ruhsat maliyeti × uygulanan oran</td></tr>
<tr><td>Gereken işçilik (ihale)</td><td>KDV hariç hakediş × uygulanan oran</td></tr>
<tr><td>Fark işçilik</td><td>max(0, gereken − bildirilen)</td></tr>
<tr><td>Fark prim</td><td>fark × %38,75</td></tr>
</tbody>
</table>
<p>2026 birim maliyetlerinden bazıları (RG 03.02.2026/33157): II-A 8.100 TL, III-A 19.800 TL, III-B 21.050 TL, III-C 23.400 TL, IV-A 26.450 TL, IV-C 40.500 TL, V-E 103.500 TL/m². Araçtaki tablo 2021–2026 tebliğlerinin tüm sınıflarını içerir; bir yılda birden çok tebliğ yayımlandıysa yılın son tebliği alınır: 2025 (RG 31.01.2025/32799), 2024 (RG 20.02.2024/32466), 2023/2 (RG 12.08.2023/32277), 2022/3 (RG 13.09.2022/31952), 2021 (RG 24.03.2021/31433). 2024 ve önceki tebliğlerde I-C, I-D, III-C ve V-E grupları yoktur; bu sınıflarla 2025\'ten önce başlayan işlerde ve 2021\'den önceki yıllarda birim maliyeti satırda elle girin. 2022 ya da 2023 içinde başlayıp 1 Temmuz\'dan önce biten işlerde o yılın ilk tebliği geçerlidir; bu durumda da birim maliyeti elle girin. Tablo, iş türü oranları ve eksiltme oranı yeni tebliğ ve genelgeler yayımlandığında güncellenir.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Örnek 1 (SGK Genelgesi 2026/16, iki ruhsat):</strong> 500 m² II-A iksa ruhsatı (oran %6 → %4,5): 500 × 8.100 = 4.050.000 TL × %4,5 = 182.250 TL. 4.000 m² III-C ruhsatı (%9 → %6,75): 93.600.000 × %6,75 = 6.318.000 TL. Gereken toplam 6.500.250 TL; bildirilen 6.000.000 TL olduğundan <strong>fark işçilik 500.250 TL</strong>, fark prim 500.250 × %38,75 = 193.846,88 TL. İş 2026\'da başlayıp 22.04.2027\'de bittiği için yalnız 2026 bedeli kullanılır.</p>
<p><strong>Örnek 2 (çok yıllı iş):</strong> 9.000 m² III-B konut, başlangıç 01.12.2023, bitiş 20.05.2026. Birim maliyet (9.000 + 14.400 + 18.200) / 3 = 13.866,66 TL; gereken 9.000 × 13.866,66 × %6,75 = <strong>8.423.995,95 TL</strong>. Bildirilen 12.000.000 TL olduğu için fark yoktur.</p>
<p><strong>Örnek 3 (müstakil ev):</strong> 180 m² III-B, yığma (%12 → %9), 2026 içinde başlayıp bitti, bildirilen 250.000 TL. Maliyet 3.789.000 TL, gereken 341.010 TL, <strong>fark 91.010 TL</strong>, fark prim 35.266,38 TL. Tescilsiz işte eksiltme olmadığından gereken 454.680 TL olurdu.</p>
<p><strong>Örnek 4 (ihale):</strong> %9 oranlı işte 10.000.000 TL hakediş için bildirilmesi gereken işçilik 675.000 TL.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Oranı yapı sınıfından seçmek:</strong> Yapı sınıfı yalnız birim maliyeti belirler; oran iş türünden gelir.</li>
<li><strong>Emlak vergisi m² bedelini kullanmak:</strong> Emlak vergisindeki bina metrekare normal inşaat maliyetleri ayrı bir tablodur; asgari işçilikte ÇŞB yapı yaklaşık birim maliyetleri kullanılır.</li>
<li><strong>Çok yıllı işte bitiş yılını ortalamaya katmak:</strong> Ortalamaya başlangıç yılından bitişten önceki yıla kadar olan yıllar girer.</li>
<li><strong>Tescilsiz işte eksiltme uygulamak:</strong> 16.05.2026\'dan itibaren tescilsiz ya da işçilik bildirilmemiş işlerde %25 eksiltme yapılmaz.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 (prim oranları), md. 85 (asgari işçilik), md. 89 (gecikme cezası ve zammı).</li>
<li>Sosyal Sigorta İşlemleri Yönetmeliği md. 110, 111, 112 (<a href="https://www.resmigazete.gov.tr/eskiler/2010/05/20100512.htm">RG 12.05.2010/27579</a>; değişiklik <a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260516.htm">RG 16.05.2026/33255</a>).</li>
<li>Asgari İşçilik Oranlarını Gösterir Tebliğ ve Ek-1 listesi (son değişiklik <a href="https://www.resmigazete.gov.tr/eskiler/2023/03/20230322.htm">RG 22.03.2023/32140</a>).</li>
<li>2026 Yılı Yapı Yaklaşık Birim Maliyetleri Hakkında Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2026/02/20260203.htm">RG 03.02.2026/33157</a>).</li>
<li>SGK Genelgesi 2011/13 ve değişiklikleri (2026/3, 2026/16).</li>
</ul>
<p>Hesaplama bilgilendirme amaçlıdır; kesin tutarı SGK ünitesi ya da inceleme raporu belirler. Kısmi ilişiksizlik, safha araştırması, tadilat ve yıkım işleri, faturalı işçilik mahsubu, gecikme cezası ve zammı, idari para cezası bu hesabın kapsamı dışındadır. 2027 birim maliyetleri yayımlanmadan 2027 içinde başlayıp biten iş için tablo değeri yoktur. Sınıf tanımları 2025 tebliğinde yeniden düzenlendi; çok yıllı ortalamada her yılın aynı adlı grubu kullanılır (tebliğ md. 2/2). Son kontrol: 01.12.2026.</p>
<p>İlgili araçlar: <a href="/araclar/sgk-primi-hesaplama">SGK Primi Hesaplama</a>, <a href="/araclar/gecikme-zammi-hesaplama">Gecikme Zammı Hesaplama</a>, <a href="/araclar/isveren-maliyeti-hesaplama">İşveren Maliyeti Hesaplama</a>, <a href="/araclar/emlak-vergisi-hesaplama">Emlak Vergisi Hesaplama</a>.</p>',
    'gss-primi-hesaplama' => '<h2>GSS primi kimleri kapsar?</h2>
<p>Genel sağlık sigortası (GSS) primini kendisi ödeyenler, 5510 sayılı Kanun\'un 60. maddesinin birinci fıkrasının (g) bendindeki kişilerdir: çalışmayan, emekli olmayan, başka bir kapsamda sigortalı olmayan, eşinin ya da anne-babasının <strong>bakmakla yükümlü olduğu kişi</strong> sayılmayan ve başka bir ülkede sağlık sigortası hakkı bulunmayan Türk vatandaşları. Çalışan eşin üzerinden sağlık hizmeti alabilen ya da 4/a, 4/b veya 4/c kapsamında sigortalı olan kişi bu primi ayrıca ödemez.</p>

<h2>GSS primi nasıl hesaplanır?</h2>
<ol>
<li><strong>Prime esas kazanç:</strong> 5510 md. 80 uyarınca 60/1-g kapsamındakiler için prime esas günlük kazanç alt sınırının 30 katıdır; bu da o ayın <strong>brüt asgari ücreti</strong>ne eşittir (2026: 33.030 TL).</li>
<li><strong>Prim oranı:</strong> md. 81/1-f\'ye göre %3 olan oran, 10602 sayılı Cumhurbaşkanı Kararı ile <strong>01.12.2025\'ten itibaren %6</strong>\'dır. Kasım 2025 ve öncesindeki aylar için %3 uygulanır.</li>
<li><strong>Aylık prim</strong> = brüt asgari ücret × oran; birden çok ay için her ay ayrı hesaplanıp toplanır.</li>
</ol>
<p>6824 sayılı Kanun ile 23.02.2017\'den itibaren eski "gelir testi basamakları" (asgari ücretin 1/3\'ü, 1 katı, 2 katı üzerinden prim) kaldırılmıştır. Bugün tek bir ayrım vardır: aile içi kişi başı geliri asgari ücretin üçte birinden az olanların primi devletçe ödenir; diğerleri asgari ücret üzerinden primi kendisi öder.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Sonuç</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Aylık GSS primi</td><td>Brüt asgari ücret × %6 (Kasım 2025 ve öncesi %3)</td></tr>
<tr><td>Dönem toplamı</td><td>Aylık primlerin toplamı</td></tr>
<tr><td>Kişi başı gelir</td><td>Hanenin aylık toplam geliri ÷ hanedeki kişi sayısı</td></tr>
<tr><td>Gelir testi eşiği</td><td>Brüt asgari ücret ÷ 3</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Aralık 2026:</strong> 33.030 × %6 = <strong>1.981,80 TL</strong> aylık prim. 2026 yılının tamamı için 12 × 1.981,80 = <strong>23.781,60 TL</strong>.</p>
<p><strong>Geçmiş dönem:</strong> 2025 yılında brüt asgari ücret 26.005,50 TL\'dir. Kasım 2025 primi 26.005,50 × %3 = <strong>780,17 TL</strong>, Aralık 2025 primi 26.005,50 × %6 = <strong>1.560,33 TL</strong>\'dir.</p>
<p><strong>Gelir testi:</strong> Hanenin aylık toplam geliri 30.000 TL ve hanede 3 kişi varsa kişi başı gelir 10.000 TL\'dir. 2026 eşiği 33.030 ÷ 3 = 11.010 TL olduğundan kişi başı gelir eşiğin altında kalır ve prim devletçe ödenir. Aynı hesapta gelir 45.000 TL ve hane 4 kişi olsaydı kişi başı gelir 11.250 TL ile eşiği aştığı için aylık prim 1.981,80 TL olurdu.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Eski basamakları kullanmak:</strong> asgari ücretin 2 katı üzerinden prim gibi hesaplar 2017\'de kaldırıldı.</li>
<li><strong>Gelir testini kendi hesabıyla kesin saymak:</strong> testi Sosyal Güvenlik Kurumu yapar ve hanedeki taşınır, taşınmaz ve harcamaları da değerlendirir. Araçtaki hane geliri girişi yalnız ön değerlendirmedir; gelir testi başvurusu yapılmadan devlet ödemesi başlamaz.</li>
<li><strong>Bağ-Kur\'daki GSS payıyla karıştırmak:</strong> isteğe bağlı sigortalıların ödediği %12 genel sağlık sigortası payı farklı bir statüdür.</li>
<li><strong>Gecikme zammını unutmak:</strong> vadesinde ödenmeyen primlere gecikme cezası ve zammı eklenir; araç yalnız asıl primi hesaplar.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 60/1-g (kapsam), 60/1-c-1 (gelir testi: kişi başı geliri asgari ücretin üçte birinden az olanlar), 80 (prime esas kazanç; 6824 sayılı Kanunla 23.02.2017\'de değişik), 81/1-f (prim oranı) ve 10602 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/11/20251121.htm">RG 21.11.2025, 33084</a>; %6, yürürlük 01.12.2025); geçici md. 114 (7599 sayılı Kanun md. 10, <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261210.htm">RG 10.12.2026</a>; 01.01.2017 öncesi ödenmemiş primlerin tahsilinden vazgeçilmesi). Oran tarihçesi, gelir testi paydası ve geçmiş yılların asgari ücretleri mevzuat değiştikçe güncellenir; henüz yayımlanmamış yılların asgari ücreti hesaplanmaz. Son kontrol: 15.12.2026. Hesaplama bilgilendirme amaçlıdır.</p>
<p>Bağ-Kur primleri için <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a>, işçi ve işveren primleri için <a href="/araclar/sgk-primi-hesaplama">SGK primi hesaplama</a>, birikmiş prim borcunu taksitlendirmek için <a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme</a> araçlarına; güncel tutarlar için <a href="/oranlar/asgari-ucret">asgari ücret</a> sayfasına bakabilirsiniz.</p>',
    'mazeret-izni-hesaplama' => '<h2>Mazeret izni nedir?</h2>
<p>Mazeret izni; evlenme, yakın bir kişinin ölümü, eşin doğum yapması gibi olaylarda çalışana verilen ve kural olarak <strong>ücretli</strong> olan izindir (işçinin koruyucu aile izni ücretsizdir) ve yıllık izinden düşülmez. İşçiler için 4857 sayılı İş Kanunu\'nun ek 2. maddesi, devlet memurları için 657 sayılı Devlet Memurları Kanunu\'nun 104. maddesi uygulanır. İki kanunda süreler farklıdır.</p>

<h2>Mazeret izni kaç gün?</h2>
<table>
<thead><tr><th>Olay</th><th>İşçi (4857 ek md. 2)</th><th>Memur (657 md. 104)</th></tr></thead>
<tbody>
<tr><td>Evlenme</td><td>3 gün</td><td>7 gün (kendisinin ya da çocuğunun evlenmesi)</td></tr>
<tr><td>Yakının ölümü</td><td>3 gün (ana, baba, eş, kardeş, çocuk)</td><td>7 gün (eşi, çocuğu, kendisinin ya da eşinin ana, baba ve kardeşi)</td></tr>
<tr><td>Eşin doğum yapması (babalık)</td><td>10 gün (01.05.2026\'dan; önce 5 gün)</td><td>10 gün</td></tr>
<tr><td>Evlat edinme</td><td>3 gün</td><td>Doğum izni kapsamında</td></tr>
<tr><td>Engelli ya da süreğen hastalıklı çocuğun tedavisi</td><td>Yılda 10 güne kadar</td><td>Yılda 10 güne kadar</td></tr>
<tr><td>Amir izni</td><td>—</td><td>Yılda 10 gün (zaruret hâlinde +10 gün, yıllık izinden düşülür)</td></tr>
<tr><td>Koruyucu aile (çocuğun teslimi)</td><td>10 gün ücretsiz (01.05.2026\'dan)</td><td>10 gün</td></tr>
</tbody>
</table>
<p>İşçinin babalık izni 7578 sayılı Kanunla (RG 01.05.2026) 5 günden 10 güne çıkarıldı; aynı Kanunun 15. maddesi 4857 md. 74\'e, koruyucu aile olan işçiye çocuğun teslim edildiği tarihten sonra isteği üzerine 10 gün <strong>ücretsiz</strong> izin hükmünü ekledi. Araç bu iki izinde süreyi olay tarihine (doğum ya da çocuğun teslimi) göre belirler; olay tarihi girilmezse izin başlangıcı esas alınır. Engelli çocuk izni, en az %70 engelli ya da süreğen hastalığı olan çocuğun tedavisi için rapora dayanır, yılda toplu ya da bölümler hâlinde kullanılır ve çalışan ebeveynlerden yalnız biri yararlanır.</p>

<h2>Nasıl hesaplanır?</h2>
<p>Kanunlar "gün" der; iş günü ya da takvim günü ayrımı yapmaz. Araç varsayılan olarak <strong>takvim günü</strong> sayar: izin başlangıç günü 1. gündür, son gün başlangıç + süre − 1\'dir. "İş günü" seçilirse hafta sonu (Cumartesi seçiminize göre) ve tam gün resmî tatiller atlanır; arife günleri iş günü sayılır. İşe dönüş tarihi, son izin gününden sonraki ilk iş günüdür. İznin olay günü mü ertesi gün mü başlayacağı kanunda yazmaz; başlangıç tarihini siz girersiniz.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>İşçi, evlenme:</strong> Pazartesi 07.12.2026\'da başlayan 3 günlük izin 09.12.2026 Çarşamba biter; işe dönüş <strong>10.12.2026 Perşembe</strong>. Aynı izin Cuma 11.12.2026\'da başlarsa takvim günüyle 13.12.2026 Pazar biter ve dönüş 14.12.2026 Pazartesi olur; iş günü esasıyla (Cumartesi çalışılmıyorsa) 11, 14 ve 15 Aralık izinli sayılır, dönüş <strong>16.12.2026 Çarşamba</strong>dır.</p>
<p><strong>İşçi, babalık:</strong> 20.12.2026\'da başlayan 10 günlük izin 29.12.2026\'da biter, dönüş 30.12.2026. Doğum 15.04.2026\'da olsaydı süre 5 gün olurdu; izin 01.05.2026\'dan sonra başlasa da sonuç değişmez.</p>
<p><strong>Memur, anne ölümü:</strong> 07.12.2026\'da başlayan 7 günlük izin 13.12.2026 Pazar biter, dönüş 14.12.2026 Pazartesi.</p>
<p><strong>Engelli çocuk izni:</strong> yıl içinde 6 gün kullanılmışsa kalan hak 10 − 6 = <strong>4 gün</strong>dür.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Memur süresini işçiye uygulamak:</strong> evlilik ve ölüm izni memurda 7, işçide 3 gündür.</li>
<li><strong>Mazeret iznini yıllık izinden düşmek:</strong> kanuni mazeret izinleri yıllık izinden düşülmez (memurda amir izninin ikinci 10 günü hariç); işçinin koruyucu aile izni dışındakiler ücretlidir.</li>
<li><strong>Babalık izninde izin başlangıcına bakmak:</strong> 5 ya da 10 gün ayrımında belirleyici olan doğum tarihidir; 01.05.2026\'dan önce doğan çocuk için sonradan başlayan izin 5 gündür.</li>
<li><strong>Toplu sözleşmeyi gözden kaçırmak:</strong> iş sözleşmesi, toplu iş sözleşmesi ya da işyeri yönetmeliği daha uzun izin verebilir; araç yasal asgariyi gösterir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> ek md. 2 (6645 sayılı Kanunla eklendi, yürürlük 23.04.2015; babalık izni <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7578&amp;MevzuatTur=1&amp;MevzuatTertip=5">7578 sayılı Kanun</a> md. 16 ile 10 gün, <a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260501.htm">RG 01.05.2026, 33240</a>) 4857 md. 74 (koruyucu aile izni, 7578 sayılı Kanun md. 15) ve <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 104 (A, B, C, E). Süreler mevzuat değiştiğinde güncellenir. Gün sayımının (takvim/iş günü) yorumu ve sözleşmeli personel (4/B) için ayrı düzenlemeler bulunabileceğinden sonuç bilgilendirme amaçlıdır; kurumunuzun ya da işyerinizin uygulamasını kontrol edin. Son kontrol: 02.12.2026.</p>
<p>Analık izni, süt izni ve yarım çalışma için <a href="/araclar/dogum-izni-hesaplama">doğum izni hesaplama</a>, yıllık ücretli izin süresi için <a href="/araclar/yillik-izin-hesaplama">yıllık izin hesaplama</a>, iki tarih arasındaki iş günleri için <a href="/araclar/is-gunu-hesaplama">iş günü hesaplama</a> araçlarına bakabilirsiniz.</p>',
    'resmi-tatil-mesaisi-hesaplama' => '<h2>Resmî tatilde çalışınca ne ödenir?</h2>
<p>Ulusal bayram ve genel tatil günleri 2429 sayılı Kanun\'da sayılır: 1 Ocak, 23 Nisan, 1 Mayıs, 19 Mayıs, 15 Temmuz, 30 Ağustos, 29 Ekim (28 Ekim öğleden sonra), Ramazan Bayramı ile Kurban Bayramı ve bunların arifeleri (öğleden sonra). İş Kanunu\'nun 47. maddesine göre işçi bu günlerde çalışmazsa o günün ücreti hiçbir iş karşılığı olmadan ödenir. Tatil yapmayıp çalışırsa, aylık ücretine ek olarak <strong>çalıştığı her gün için bir günlük ücret daha</strong> alır. Uygulamada bu ödemeye "bayram mesaisi" ya da "genel tatil ücreti" denir.</p>
<p>Aylık ücretli bir çalışanın tatil günü ücreti aylık maaşın içinde zaten ödendiği için bordroya eklenen kalem yalnızca bu ilave bir günlük ücrettir. Bu yüzden tatilde çalışılan gün için toplamda iki günlük ücret alınmış olur. Araç da yalnızca bu ek kalemi hesaplar.</p>

<h2>Formül</h2>
<ol>
<li><strong>Günlük ücret:</strong> aylık brüt ücret / 30.</li>
<li><strong>Gün değeri:</strong> tam gün tatil için 1. Arife günleri ve 28 Ekim saat 13.00\'ten sonra tatil olduğundan bu günlerde öğleden sonra çalışılması yarım gün (0,5) sayılır.</li>
<li><strong>Kısmi çalışma:</strong> tatil gününde yalnızca birkaç saat çalışıldıysa saat ücreti (günlük ücret / 7,5) × çalışılan saat esas alınır.</li>
<li><strong>Brüt ek ücret:</strong> <code>günlük ücret × gün sayısı + saat ücreti × kısmi saat</code>.</li>
</ol>
<p>Ek ücret, ödendiği ayın ücretine eklenir. SGK işçi payı (%14) ve işsizlik sigortası işçi payı (%1) kesilir. Gelir vergisi o ayın kümülatif matrahına göre bulunur. Damga vergisi binde 7,59\'dur. Asgari ücret istisnası ayda bir kez uygulanır. Araç bu nedenle o ayın bordrosunu ek ücretle ve ek ücret olmadan iki kez hesaplar. İki bordro arasındaki fark, ek ücretin kesintisidir.</p>

<h2>Örnek hesaplama</h2>
<p>Aylık brüt ücreti 45.000 TL olan bir çalışan Mayıs 2026\'da 1 Mayıs, 19 Mayıs, Kurban Bayramı arifesinin öğleden sonrası (26 Mayıs) ve bayramın 1. ve 2. günlerinde (27–28 Mayıs) çalışmıştır. Yıl başından beri her ay aynı ücreti almıştır.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Günlük ücret (45.000 / 30)</td><td>1.500,00 TL</td></tr>
<tr><td>Gün sayısı (4 tam gün + 1 arife yarım gün)</td><td>4,5 gün</td></tr>
<tr><td><strong>Brüt ek ücret</strong> (1.500 × 4,5)</td><td><strong>6.750,00 TL</strong></td></tr>
<tr><td>SGK işçi payı (%14)</td><td>945,00 TL</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>67,50 TL</td></tr>
<tr><td>Gelir vergisi (5.737,50 × %20; Nisan sonu kümülatif matrah 153.000 TL, Mayıs maaşıyla 191.250 TL)</td><td>1.147,50 TL</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>51,23 TL</td></tr>
<tr><td><strong>Yaklaşık net ek ücret</strong></td><td><strong>4.538,77 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı çalışan 29 Ekim\'de yalnızca 4 saat çalışmış olsaydı ek ücret 200 TL saat ücreti × 4 = 800,00 TL brüt olurdu.</p>

<h2>2026 yılı resmî tatilleri</h2>
<p>Araçtaki gün listesi sitenin beyanname takviminde ve iş günü hesabında kullanılan tatil verisinden gelir. Dinî bayram tarihleri Diyanet İşleri Başkanlığı takvimine dayanır. 2026\'da Ramazan Bayramı 20–22 Mart (arife 19 Mart), Kurban Bayramı 27–30 Mayıs (arife 26 Mayıs) tarihlerindedir. Hafta sonuna denk gelen tatiller de listede yer alır. Örneğin 30 Ağustos 2026 Pazar gününe denk gelir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tatil gününde çalışma yapılıp yapılmayacağı toplu iş sözleşmesi ya da iş sözleşmesiyle kararlaştırılır. Sözleşmede hüküm yoksa işçinin onayı gerekir (4857 md. 44).</li>
<li>Tatil günü haftalık 45 saati aşan çalışma ayrıca fazla çalışma ücretine konu olabilir. Bunu <a href="/araclar/fazla-mesai-hesaplama">fazla mesai hesaplama</a> aracıyla ayrıca hesaplayın.</li>
<li>Genel tatil Pazar gününe, yani hafta tatiline denk geldiğinde hangi ücretin ödeneceği uyuşmazlık konusu olabilir. Toplu iş sözleşmesinde daha yüksek ödeme (örneğin iki ya da üç günlük ücret) öngörülmüşse lehe olan hüküm uygulanır. Bu durumda brüt tutarı sözleşmeye göre ayarlayın.</li>
<li>Kısmi çalışmanın saat esasıyla ödenmesi yaygın uygulamadır. Sözleşmede yarım gün ya da tam gün ödeme öngörülmüşse ona göre gün olarak işaretleyin.</li>
<li>Net tutar yaklaşıktır. Gerçek kesinti, bordrodaki diğer ödemelere (ikramiye, fazla mesai, yan haklar) ve ayın kümülatif matrahına göre değişir. Kümülatif matrahı biliyorsanız gelişmiş ayarlara girin.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 44 (genel tatillerde çalışma) ve md. 47 (genel tatil ücreti); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun</a> md. 1 ve 2; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80 ve 82; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> md. 49; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18, 61 ve 103; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (1) sayılı tablo IV-1-b. Kesinti oranları ve tarifeler diğer bordro araçlarıyla aynı güncel değerlerdir (2026: brüt asgari ücret 33.030 TL, SGK tavanı 297.270 TL). Son kontrol tarihi: 23.11.2026.</p>',
    'rapor-parasi-hesaplama' => '<h2>Rapor parası nedir?</h2>
<p>Sigortalı çalışan hastalık, iş kazası, meslek hastalığı ya da doğum nedeniyle istirahat raporu aldığında çalışamadığı günler için SGK\'dan <strong>geçici iş göremezlik ödeneği</strong> alır. Halk arasında bu ödemeye rapor parası denir. Ödenek 5510 sayılı Kanun\'un 18. maddesine dayanır ve SGK tarafından doğrudan çalışanın hesabına yatırılır. İşveren rapor günleri için ücret ödemek zorunda değildir. Toplu iş sözleşmesi ya da iş sözleşmesiyle maaşın ödenmeye devam edeceği kararlaştırılabilir.</p>

<h2>Hangi durumda kaçıncı günden ödenir?</h2>
<ul>
<li><strong>İş kazası ve meslek hastalığı:</strong> prim gün şartı yoktur. Raporun ilk gününden itibaren her gün için ödenir.</li>
<li><strong>Hastalık:</strong> iş göremezliğin başladığı tarihten önceki 1 yılda en az <strong>90 gün</strong> kısa vadeli sigorta primi bildirilmiş olmalıdır. Ödenek raporun <strong>3. gününden</strong> başlar. İlk 2 gün SGK tarafından ödenmez.</li>
<li><strong>Analık:</strong> doğumdan önceki 1 yılda en az 90 gün prim şartıyla ödenir. Süre doğumdan önce 8 hafta, doğumdan sonra 16 hafta olmak üzere toplam 24 haftadır (168 gün). Çoğul gebelikte doğum öncesine 2 hafta eklenir (182 gün). Hekim onayıyla doğuma daha yakın bir tarihe kadar çalışılırsa çalışılan süre doğum sonrasına eklenir; toplam gün değişmez.</li>
</ul>

<h2>Nasıl hesaplanır?</h2>
<ol>
<li><strong>Günlük kazanç:</strong> raporun başladığı tarihten önceki 12 aydaki prime esas kazançların toplamı, bu kazançlara ait prim gün sayısına bölünür. 7537 sayılı Kanun ile 21.12.2024\'ten itibaren son 3 ay yerine son 12 ay esas alınır.</li>
<li><strong>Sınırlar:</strong> günlük kazanç, günlük prime esas kazanç alt sınırından (2026\'da 33.030 / 30 = 1.101,00 TL) az, üst sınırından (297.270 / 30 = 9.909,00 TL) fazla olamaz. Son 12 ayda 180 günden az prim bildirilmişse günlük kazanç alt sınırın iki katını (2.202,00 TL) geçemez.</li>
<li><strong>Oran:</strong> yatarak tedavide günlük kazancın yarısı, ayakta tedavide ve analıkta üçte ikisi ödenir.</li>
</ol>
<p><code>Rapor parası = günlük kazanç × 1/2 × yatarak gün + günlük kazanç × 2/3 × ayakta gün</code></p>
<p>2026\'da günlük ödenek ayakta tedavide en az 734,00 TL, en çok 6.606,00 TL; yatarak tedavide en az 550,50 TL, en çok 4.954,50 TL\'dir.</p>

<h2>Örnek hesaplama</h2>
<p>Son 12 ayda 360 gün çalışmış ve toplam 540.000 TL prime esas kazancı olan bir çalışanın günlük kazancı 540.000 / 360 = 1.500,00 TL\'dir.</p>
<table>
<thead><tr><th>Durum</th><th>Hesap</th><th>Rapor parası</th></tr></thead>
<tbody>
<tr><td>Hastalık, 10 gün ayakta</td><td>(10 − 2) × 1.000,00</td><td>8.000,00 TL</td></tr>
<tr><td>Hastalık, 5 gün yatarak + 10 gün ayakta (rapor yatarakla başlıyor)</td><td>3 × 750,00 + 10 × 1.000,00</td><td>12.250,00 TL</td></tr>
<tr><td>İş kazası, 10 gün ayakta</td><td>10 × 1.000,00</td><td>10.000,00 TL</td></tr>
<tr><td>Analık, tekil gebelik</td><td>168 × 1.000,00</td><td>168.000,00 TL</td></tr>
</tbody>
</table>
<p>Aynı kazanç 150 prim gününe ait olsaydı (450.000 TL / 150 gün = 3.000 TL) 180 gün kuralı nedeniyle günlük kazanç 2.202,00 TL ile sınırlanır ve ayakta tedavide günlük ödenek 1.468,00 TL olurdu.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kazanç olarak SGK hizmet dökümündeki prime esas kazançları girin. Prim, ikramiye gibi ödemeler hesaba girmişse günlük kazanç, ücretin ücret alınan güne bölünmesiyle bulunan tutarın %50 fazlasını aşamaz (md. 17). Araç bu sınırı ayrıca kontrol etmez.</li>
<li>Hastalık raporunun uzatılmasında ilk 2 gün yalnızca bir kez düşülür. Kesintisiz devam eden bir uzatma raporunda uzatma günlerinin tamamı ödenir. Araç her hesapta ilk 2 günü düştüğünden uzatma raporunu ayrı hesaplıyorsanız sonuca 2 günlük ödeneği ekleyin.</li>
<li>Rapor süresince işyerinde çalışılmamış olmalıdır. İşveren, raporlu günleri e-Bildirge\'de "çalışılmadığına dair bildirim" ile onaylar. Onay verilmeden ödeme yapılmaz.</li>
<li>Ödenek GVK md. 25/6 uyarınca gelir vergisinden istisnadır. Araç kesinti hesaplamaz ve brüt tutarı gösterir.</li>
<li>İşveren rapor süresinde ücret ödüyorsa SGK ödeneği ile ücret arasındaki fark toplu iş sözleşmesindeki hükme göre belirlenir. Bazı sözleşmelerde ilk 2 günün ücretinin işverence ödenmesi öngörülür.</li>
</ul>

<p>Çalışılan günlerin ücretinden yapılan kesintiler için <a href="/araclar/maas-hesaplama">brütten nete maaş hesaplama</a> aracına bakabilirsiniz. Doğum öncesi ve sonrası analık izninin tarihleri ile doğum parası için <a href="/araclar/dogum-izni-hesaplama">doğum izni hesaplama</a> aracı kullanılabilir.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 15, 16, 17 (7537 sayılı Kanun md. 25 ile değişik birinci fıkra, yürürlük 21.12.2024), md. 18 (doğum sonrası 16 hafta) ve md. 82; SGK 2025/3 sayılı Genelge; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 25/6. Alt ve üst sınırlar sitenin ortak 2026 parametrelerinden (brüt asgari ücret 33.030 TL, tavan katsayısı 9) türetilir; asgari ücretin dayanağı Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>). Kaynak: mevzuat.gov.tr güncel 5510 sayılı Kanun metni. Son kontrol tarihi: 23.11.2026.</p>',
    'harcirah-hesaplama' => '<h2>Harcırah nedir?</h2>
<p>Harcırah, 6245 sayılı Harcırah Kanunu\'na göre görev nedeniyle bulunduğu yerin dışına giden personele ödenen yol gideri, gündelik, aile masrafı ve yer değiştirme masrafının ortak adıdır. Yurt içinde geçici görevle başka bir yere gönderilen memur ve sözleşmeli personele <strong>geçici görev yolluğu</strong> ödenir. Geçici görev yolluğu üç kalemden oluşur: gerçek yol gideri, her gün için gündelik ve belgelenen konaklama giderinin sınır içindeki kısmı.</p>

<h2>2026 yurt içi gündelik tutarları</h2>
<p>Gündelikler her yıl Merkezi Yönetim Bütçe Kanunu\'na ekli (H) cetveliyle belirlenir (Harcırah K. md. 33/a). 2026 tutarları 7567 sayılı Kanun ekindeki (H) cetvelindedir:</p>
<table>
<thead><tr><th>Kadro / görev</th><th>Günlük (TL)</th></tr></thead>
<tbody>
<tr><td>TBMM Başkanı ve Cumhurbaşkanı Yardımcıları</td><td>925</td></tr>
<tr><td>Bakanlar, milletvekilleri, yüksek yargı başkanları ve cetvelde sayılan diğer üst yöneticiler</td><td>900</td></tr>
<tr><td>Ek göstergesi 8000 ve daha yüksek</td><td>890</td></tr>
<tr><td>Ek göstergesi 6400 (dahil) – 8000 (hariç)</td><td>880</td></tr>
<tr><td>Ek göstergesi 3600 (dahil) – 6400 (hariç)</td><td>870</td></tr>
<tr><td>Aylık/kadro derecesi 1–4</td><td>860</td></tr>
<tr><td>Aylık/kadro derecesi 5–15</td><td>850</td></tr>
</tbody>
</table>

<h2>Nasıl hesaplanır?</h2>
<ol>
<li><strong>Gün sayısı:</strong> yolculuk, aracın hareket saatinden varış saatine kadar her 24 saat için bir gün sayılır. 24 saatten kısa yolculuk bir gün, 24 saati aşan kesir tam gün kabul edilir (md. 43).</li>
<li><strong>Gündelik:</strong> aynı yerde, aynı iş için ilk 90 gün tam, sonraki 90 gün üçte iki oranında ödenir. Bir yıl içinde aynı görev için 180 günden fazla gündelik verilmez (md. 42).</li>
<li><strong>Konaklama:</strong> yatacak yer için ödenen ücret belgelendirilirse, belge tutarını aşmamak üzere bütçe kanununda belirlenen sınıra kadar ayrıca ödenir (md. 33/d). 2026 (H) cetveli dipnotuna göre sınır, görevlendirmenin ilk 10 günü için gündeliğin %60 artırımlı tutarı (gündelik × 1,6), sonraki 80 gün için gündeliğin %50\'si, izleyen 90 gün için müstehak olunan gündeliğin %40\'ıdır.</li>
<li><strong>Yol gideri:</strong> otobüs, tren ya da uçak biletinin gerçek tutarı ödenir (md. 14).</li>
</ol>

<h2>Örnek hesaplama</h2>
<p>Kadro derecesi 3 olan bir memur 5 gün süren geçici göreve gitmiş, 4 gece gecelik 1.500 TL\'den otelde kalmış ve 2.400 TL yol gideri yapmıştır.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Gündelik</td><td>860 × 5 gün</td><td>4.300,00 TL</td></tr>
<tr><td>Konaklama</td><td>4 gece × min(1.500 ; 860 × 1,6 = 1.376)</td><td>5.504,00 TL</td></tr>
<tr><td>Yol gideri</td><td>belgeli tutar</td><td>2.400,00 TL</td></tr>
<tr><td><strong>Toplam geçici görev yolluğu</strong></td><td></td><td><strong>12.204,00 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı görev 30 gün sürseydi ve otel gecelik 1.000 TL olsaydı: derece 5–15 bir personel için gündelik 850 × 30 = 25.500 TL; konaklama ilk 10 gece 10 × 1.000 = 10.000 TL (sınır 1.360 TL), sonraki 20 gece 20 × 425 = 8.500 TL (sınır 850 × %50) olmak üzere 18.500 TL olurdu.</p>

<h2>Özel sektörde harcırah ve vergi istisnası</h2>
<p>Harcırah Kanunu\'na tabi olmayan işverenlerin çalışanlarına iş seyahati için ödediği gündeliğin bir kısmı gelir vergisinden istisnadır (GVK md. 24). Gerçek yol giderlerinin tamamı vergi dışıdır. Yemek ve yatma giderlerine karşılık ödenen gündelik ise <strong>aynı aylık seviyesindeki Devlet memuruna verilen gündeliği</strong> aşıyorsa aşan kısım ücret olarak vergilendirilir. Çalışanın brüt ücretinin hangi memur seviyesine denk geldiği Hazine ve Maliye Bakanlığının dönemsel katsayılarıyla bulunur. 1 Temmuz – 31 Aralık 2026 dönemi için uygulamada kullanılan basamaklar şöyledir: brüt aylık ücret 40.762,28 TL ve üzeri 900 TL; 40.478,69 – 40.762,27 TL 890 TL; 37.957,87 – 40.478,68 TL 880 TL; 33.546,43 – 37.957,86 TL 870 TL; 27.236,51 – 33.546,42 TL 860 TL; 27.236,50 TL ve altı 850 TL. 1 Ocak 2027\'den itibaren basamaklar 2027 bütçe kanununun (H) cetveli ve Ocak 2027 memur katsayılarıyla yeniden belirlenir; bu tutarlar yalnız 2026\'nın ikinci yarısındaki ödemeler içindir.</p>
<p>Örnek: brüt ücreti 45.000 TL olan çalışana 5 gün için günlük 1.200 TL gündelik ödenirse 900 × 5 = 4.500 TL istisnadır, kalan 300 × 5 = 1.500 TL o ayın ücretine eklenerek vergilendirilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Teftiş ve denetim elemanlarının gündeliği md. 33/b\'ye göre birinci derece gündeliğinin 1,3, 1,1 ya da 0,9 katıdır ve konaklama sınırları farklıdır. Araç bu durumu hesaplamaz.</li>
<li>Görevlendirme yerinde kurumca ücretsiz konaklama sağlanırsa konaklama ödenmez. Kanunda yemek ve yatacak yerin bedelsiz sağlandığı bazı haller için gündelik indirimleri de öngörülmüştür; araç bu indirimleri hesaba katmaz.</li>
<li>Yurt dışı gündelikleri ayrı bir Cumhurbaşkanı Kararıyla ülke bazında belirlenir ve bu aracın kapsamı dışındadır.</li>
<li>Özel sektör basamakları her dönem katsayı değişikliğiyle yeniden belirlenir. Ödeme dönemine ait tabloyu Hazine ve Maliye Bakanlığı genelgesiyle karşılaştırın.</li>
</ul>

<p>Görev yolluğu dışındaki yemek ve yol yardımlarının istisnası için <a href="/araclar/yemek-ve-yol-istisnasi-hesaplama">yemek ve yol istisnası hesaplama</a> aracına bakabilirsiniz. Görevde kalınan otel faturasındaki konaklama vergisini ayrıştırmak için <a href="/araclar/konaklama-vergisi-hesaplama">konaklama vergisi hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6245&amp;MevzuatTur=1&amp;MevzuatTertip=3">6245 sayılı Harcırah Kanunu</a> md. 3, 14, 33, 42 ve 43; 7567 sayılı 2026 Yılı Merkezi Yönetim Bütçe Kanunu ekli (H) cetveli ve dipnotları (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M1.htm">Resmî Gazete 31.12.2025, 33124 1. mükerrer</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 24; Hazine ve Maliye Bakanlığı 02.07.2026 tarihli ve 27998389-010.06.02-4870801 sayılı Genelge (Sıra No: 5; 1.7.2026–31.12.2026 aylık katsayısı 1,575512). Özel sektör basamak tablosu bu katsayılarla yapılan uygulama hesabıdır (ikincil kaynak). Son kontrol tarihi: 23.11.2026.</p>',
    'isveren-maliyeti-hesaplama' => '<h2>İşveren maliyeti nasıl hesaplanır?</h2>
<p>Bir çalışanın işverene aylık maliyeti, bordrodaki brüt ücretten fazladır. Brüt ücretin üzerine işveren, prime esas kazanç üzerinden SGK işveren payını ve işsizlik sigortası işveren payını öder. Çalışanın SGK ve işsizlik işçi payları, gelir vergisi ve damga vergisi ise brütten kesilir; işverene ek yük oluşturmaz, yalnızca net ücreti belirler. Bu nedenle toplam işveren maliyeti şu şekilde bulunur:</p>
<p><code>Toplam işveren maliyeti = Brüt ücret + İşveren SGK payı (teşvik sonrası) + İşsizlik sigortası işveren payı</code></p>
<ol>
<li><strong>SGK matrahı:</strong> brüt ücret; SGK prime esas kazanç üst sınırını (2026\'da 297.270,00 TL) aşan kısım prime tabi değildir.</li>
<li><strong>İşveren SGK payı:</strong> SGK matrahının %21,75\'i (malullük, yaşlılık ve ölüm %12, genel sağlık %7,5, kısa vadeli sigorta kolları %2,25).</li>
<li><strong>Hazine teşviki:</strong> şartları taşıyan özel sektör işverenlerinde işveren payından imalat sektöründe 5 puan, diğer sektörlerde 2 puan düşülür. İmalat sektöründeki 5 puan 5510 sayılı Kanun geçici md. 108 uyarınca 31.12.2026\'ya kadar uygulanır; Cumhurbaşkanı 31.12.2027\'ye kadar uzatabilir. Uzatma kararı yayımlanmazsa 01.01.2027\'den itibaren imalatta da 2 puan düşülür.</li>
<li><strong>İşsizlik sigortası işveren payı:</strong> SGK matrahının %2\'si.</li>
</ol>
<p>Net ücretten başlarsanız araç, maaş hesaplama aracındaki bordro motoruyla o nete ulaşan en küçük brüt ücreti kuruş hassasiyetinde arar; ardından aynı adımlarla işveren maliyetini hesaplar. Teşvik puanı net ücreti değiştirmez, yalnızca işveren maliyetini etkiler.</p>

<h2>Ay seçimi ve kümülatif matrah</h2>
<p>Gelir vergisi yıl başından itibaren biriken matraha göre artan oranlı tarifeyle hesaplanır. Aynı brüt ücrette yılın ilerleyen aylarında vergi dilimi yükseldikçe net ücret azalır; işveren maliyeti ise değişmez. Araç varsayılan olarak Ocak ayını hesaplar. Başka bir ay seçtiğinizde Ocak\'tan o aya kadar her ay aynı ücretin ödendiği kabul edilir. Yıl içinde ücret değiştiyse ya da çalışan yıl ortasında işe başladıysa bordrodaki kümülatif vergi matrahını gelişmiş alana yazın. Asgari ücret gelir vergisi istisnası seçilen takvim ayına göre uygulanır.</p>

<h2>Örnek hesaplama: 2026 asgari ücret</h2>
<p>Brüt asgari ücret 33.030,00 TL, Ocak ayı, imalat dışı işyeri (2 puan):</p>
<ul>
<li>SGK işçi payı 4.624,20 TL, işsizlik işçi payı 330,30 TL. Gelir vergisi ve damga vergisi asgari ücret istisnası nedeniyle sıfırdır; net ücret 28.075,50 TL.</li>
<li>İşveren SGK payı teşvik öncesi 7.184,03 TL; 2 puanlık Hazine teşviki 660,60 TL; teşvik sonrası 6.523,43 TL.</li>
<li>İşsizlik sigortası işveren payı 660,60 TL.</li>
<li><strong>Toplam işveren maliyeti: 33.030,00 + 6.523,43 + 660,60 = 40.214,03 TL.</strong></li>
</ul>
<p>Aynı ücret imalat sektöründe (5 puan, teşvik 1.651,50 TL) 39.223,13 TL, teşviksiz 40.874,63 TL maliyet çıkarır.</p>

<h2>Örnek hesaplama: 50.000 TL brüt ücret</h2>
<table>
<thead><tr><th>Kalem</th><th>İmalat dışı (2 puan)</th><th>İmalat (5 puan)</th><th>Teşviksiz</th></tr></thead>
<tbody>
<tr><td>SGK işçi payı (%14)</td><td>7.000,00</td><td>7.000,00</td><td>7.000,00</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>500,00</td><td>500,00</td><td>500,00</td></tr>
<tr><td>Gelir vergisi (6.375,00 − 4.211,33 istisna)</td><td>2.163,67</td><td>2.163,67</td><td>2.163,67</td></tr>
<tr><td>Damga vergisi (379,50 − 250,70 istisna)</td><td>128,80</td><td>128,80</td><td>128,80</td></tr>
<tr><td>Net ücret</td><td>40.207,53</td><td>40.207,53</td><td>40.207,53</td></tr>
<tr><td>İşveren SGK payı (teşvik öncesi 10.875,00)</td><td>9.875,00</td><td>8.375,00</td><td>10.875,00</td></tr>
<tr><td>İşsizlik işveren payı (%2)</td><td>1.000,00</td><td>1.000,00</td><td>1.000,00</td></tr>
<tr><td><strong>Toplam işveren maliyeti</strong></td><td><strong>60.875,00</strong></td><td><strong>59.375,00</strong></td><td><strong>61.875,00</strong></td></tr>
</tbody>
</table>
<p>Ocak ayında gelir vergisi matrahı 42.500,00 TL\'dir (50.000 − 7.000 − 500). Aynı ücretle Eylül ayında önceki aylar kümülatif matrahı 340.000,00 TL olur; bu ayın matrahı %20 dilimine düştüğü için hesaplanan vergi 8.500,00 TL, istisna 5.615,10 TL, gelir vergisi 2.884,90 TL ve net ücret 39.486,30 TL\'ye iner. İşveren maliyeti 60.875,00 TL\'de kalır. Net 40.000,00 TL hedeflendiğinde Ocak için gereken brüt 49.709,72 TL, imalat dışı işyerinde toplam maliyet 60.521,58 TL\'dir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Hazine teşvikinden yararlanmak için işyerinin muaccel prim, idari para cezası ve gecikme zammı borcunun bulunmaması, bildirgelerin süresinde verilmesi ve primlerin süresinde ödenmesi gibi şartlar aranır. Kamu işyerleri bu indirimden yararlanamaz.</li>
<li>Asgari ücret desteği (5510 geçici md. 112) bu hesapta yok sayılmıştır. Destek ve diğer teşvikler için SGK teşvik hesaplama aracını kullanabilirsiniz.</li>
<li>6111 sayılı teşvik, engelli istihdamı veya Ar-Ge teşviki gibi işveren payının tamamını ya da yarısını karşılayan destekler ayrı şartlara bağlıdır ve hesaba katılmaz.</li>
<li>Brüt ücret SGK tavanını aşarsa tavan üzerindeki kısım için işçi ve işveren primi hesaplanmaz; gelir vergisi ve damga vergisi brütün tamamından alınır. Araç bu durumda uyarı gösterir.</li>
<li>Brüt ücret asgari ücretin altındaysa hesap kısmi ay (eksik gün ya da kısmi süreli çalışma) varsayımıyla yapılır. Eksik günlü bir ayın primini gün sayısına göre görmek için SGK primi hesaplama aracını kullanın.</li>
<li>Yemek, yol, prim ve ikramiye gibi ek ödemeler brüt ücrete eklenmelidir; istisna kapsamındaki tutarlar ayrıca değerlendirilir.</li>
</ul>

<p>5 puan dışındaki işveren teşviklerinin aylık tutarı için <a href="/araclar/sgk-tesvik-hesaplama">SGK teşvik hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 81 (prim oranları ve 81/1-ı Hazine indirimi) ve md. 82 (prime esas kazanç alt ve üst sınırları).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49 (işsizlik sigortası primi: işçi %1, işveren %2, devlet %1).</li>
<li>7566 sayılı Kanun: 1 Ocak 2026\'dan itibaren malullük, yaşlılık ve ölüm sigortası işveren payında 1 puan artış, prime esas kazanç üst sınırının asgari ücretin 9 katı olması ve imalat dışı sektörlerde Hazine indiriminin 2 puan olarak uygulanması (SGK 2026/1 sayılı Genelge).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18 ve md. 103; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> ekli (1) ve (2) sayılı tablolar.</li>
</ul>
<p>2026 tutarlarının dayanağı: asgari ücret için Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>), gelir vergisi tarifesi için 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>).</p>
<p>Oranlar 2026 yılı için 22.11.2026 tarihinde kontrol edilmiştir. Sonuçlar bilgilendirme amaçlıdır; bordro ve teşvik uygulamasında işyerinizin SGK kayıtlarını esas alın.</p>',
    'kisa-calisma-odenegi-hesaplama' => '<h2>Kısa çalışma ödeneği nedir?</h2>
<p>Genel ekonomik, sektörel ya da bölgesel kriz veya zorlayıcı sebeplerle işyerinde haftalık çalışma süresi geçici olarak önemli ölçüde azaltılabilir ya da faaliyet tamamen veya kısmen durdurulabilir. Bu durumda işçinin çalışamadığı süre için İşsizlik Sigortası Fonu\'ndan gelir desteği ödenir. Bu ödemenin adı <strong>kısa çalışma ödeneğidir</strong> ve 4447 sayılı Kanun\'un ek 2. maddesinde düzenlenir. Kısa çalışma talebini işveren İŞKUR\'a yapar. Uygunluk tespitinden sonra ödenek her ayın 5\'inde doğrudan işçiye ödenir.</p>

<h2>Şartlar</h2>
<ul>
<li><strong>İşyeri şartı:</strong> Yönetmeliğe göre haftalık çalışma süresi en az üçte bir oranında azaltılmalı ya da faaliyet en az 4 hafta süreyle tamamen veya kısmen durdurulmalıdır. Uygunluk İŞKUR tarafından tespit edilir.</li>
<li><strong>Hizmet şartı:</strong> işçi kısa çalışmanın başladığı tarihten önceki son <strong>120 gün</strong> hizmet akdine tabi çalışmış olmalıdır.</li>
<li><strong>Prim şartı:</strong> son 3 yılda en az <strong>450 gün</strong> işsizlik sigortası primi ödenmiş olmalıdır.</li>
<li><strong>Süre:</strong> kısa çalışma en çok 3 ay sürer. Cumhurbaşkanı bu süreyi 6 aya kadar uzatabilir.</li>
</ul>

<h2>Nasıl hesaplanır?</h2>
<ol>
<li>Son 12 ayın prime esas kazançları toplanır ve prim gün sayısına bölünerek <strong>günlük ortalama brüt kazanç</strong> bulunur.</li>
<li>Günlük ödenek bu tutarın <strong>%60\'ıdır</strong>.</li>
<li>Aylık ödenek, brüt asgari ücretin <strong>%150\'sini</strong> geçemez. 2026\'da üst sınır 33.030 × 1,5 = 49.545,00 TL, günlük karşılığı 1.651,50 TL\'dir.</li>
<li>Ödenek yalnızca çalışılmayan süre için verilir. Faaliyet tamamen durmuşsa ayın 30 günü, süre kısaltılmışsa çalışılmayan kısım kadar ödenir. Araç bunu normal haftalık süreden azalan saatlerin oranıyla hesaplar.</li>
<li>Ödenekten yalnızca <strong>damga vergisi</strong> (binde 7,59) kesilir. Gelir vergisi ve SGK primi kesilmez.</li>
</ol>
<p><code>Aylık brüt ödenek = min(günlük ortalama × %60 ; asgari ücret × %150 / 30) × 30 × (azalan saat / normal saat)</code></p>

<h2>Örnek hesaplama</h2>
<p>Son 12 ayda 360 gün çalışmış ve toplam 480.000 TL prime esas kazancı olan bir işçinin işyerinde faaliyet 3 ay boyunca tamamen durmuştur.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Günlük ortalama brüt kazanç (480.000 / 360)</td><td>1.333,33 TL</td></tr>
<tr><td>Günlük ödenek (%60)</td><td>800,00 TL</td></tr>
<tr><td>Aylık brüt ödenek (800 × 30)</td><td>24.000,00 TL</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>182,16 TL</td></tr>
<tr><td>Aylık net ödenek</td><td>23.817,84 TL</td></tr>
<tr><td><strong>3 aylık toplam net</strong></td><td><strong>71.453,52 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı işçinin haftalık çalışması 45 saatten 30 saate indirilseydi azalma üçte bir olur. Aylık 10 günlük ödenek, yani 8.000,00 TL brüt, 7.939,28 TL net ödenirdi. Son 12 ayda günlük ortalama kazancı 3.333,33 TL olan bir işçide %60 oranı 2.000 TL eder. Bu tutar 1.651,50 TL\'lik günlük üst sınırı aştığı için faaliyetin durduğu ayda ödenek 49.545,00 TL brüt, 49.168,95 TL net olur.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>İşveren, kısa çalışma süresince çalışılan saatlerin ücretini ödemeye devam eder. Ödenek yalnızca çalışılmayan saatleri karşılar.</li>
<li>Kısa çalışma ödeneği alınan süre, kısa çalışmanın başladığı tarihten itibaren 3 yıl içinde iş sözleşmesi sona ererse işsizlik ödeneği hak süresinden düşülür.</li>
<li>Ödenek alınan günlerde işçi bu süre için işverenden ücret almaz. Bu günler SGK\'ya eksik gün olarak bildirilir.</li>
<li>Gerçek ödeme, işverenin SGK\'ya bildirdiği eksik gün ve kazanç bilgisine göre İŞKUR tarafından yapılır. Araçtaki saat oranı yöntemi tahminidir.</li>
<li>Kısa çalışmanın 3 aydan uzun sürebilmesi için Cumhurbaşkanı kararı gerekir. Araç 3 ayı aşan süreler için uyarı verir.</li>
</ul>

<p>İş sözleşmesi sona ererse alınabilecek ödenek için <a href="/araclar/issizlik-maasi-hesaplama">işsizlik maaşı hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> ek md. 2 (hak kazanma cümleleri 7495 sayılı Kanun md. 1 ile değişik, 25.1.2024); Kısa Çalışma ve Kısa Çalışma Ödeneği Yönetmeliği; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>. Kaynak: mevzuat.gov.tr güncel 4447 sayılı Kanun metni. %60 oranı, %150 üst sınır oranı, 450 ve 120 gün şartları ile 3 ve 6 aylık süreler mevzuat değiştiğinde güncellenir. Asgari ücret ve damga oranı diğer bordro araçlarıyla aynı 2026 değerleridir; asgari ücret Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>) ile belirlenmiştir. Son kontrol tarihi: 23.11.2026.</p>',
    'huzur-hakki-hesaplama' => '<h2>Huzur hakkı nasıl vergilendirilir?</h2>
<p>Anonim şirketlerde yönetim kurulu üyelerine, tutarı esas sözleşmede veya genel kurul kararında belirlenmek şartıyla huzur hakkı ödenebilir (TTK md. 394). Gelir Vergisi Kanunu\'nun 61. maddesi (fıkra 3, bent 4) yönetim ve denetim kurulu başkan ve üyelerine bu sıfatları nedeniyle ödenen para, ayın ve menfaatleri açıkça <strong>ücret</strong> sayar; ödemenin "huzur hakkı" adıyla yapılması bu niteliği değiştirmez. Bu nedenle huzur hakkı, ödeyen şirket tarafından GVK md. 94/1 uyarınca ücret tarifesiyle (GVK md. 103) kümülatif olarak gelir vergisi kesintisine ve 488 sayılı Damga Vergisi Kanunu\'na ekli (1) sayılı tablonun IV-1-b fıkrası uyarınca binde 7,59 damga vergisine tabi tutulur; muhtasar ve prim hizmet beyannamesiyle beyan edilir.</p>
<p>Huzur hakkına GVK md. 23/18\'deki <strong>asgari ücret gelir vergisi istisnası</strong> ve DVK\'ya ekli (2) sayılı tablodaki <strong>asgari ücret damga vergisi istisnası</strong> da uygulanır. Bunu yönetim ve denetim kurulu üyelerine ödenen huzur hakkı için doğrudan söyleyen özelge Bolu Defterdarlığı Gelir Müdürlüğü\'nün 18.05.2023 tarihli, E-68509125-120.03[2022/18]-10124 sayılı özelgesidir (oda yönetim ve denetim kurulu üyeleri; anonim şirket yönetim kurulu üyelerine ödenen huzur hakkı da aynı hükümle ücret sayılır). Limited şirket ortaklarına ödenen huzur hakkı için de aynı sonuçta bir özelge vardır (İstanbul VDB, 22.05.2023, E-62030549-125-562790). GVK md. 23/18\'e göre istisna nedeniyle alınmayan vergi, aylık asgari ücret üzerinden hesaplanan vergiyi aşamaz; birden fazla işverenden ücret alanlarda istisna yalnız en yüksek ücrete uygulanır. Bu durumda araçtaki istisna işaretini kaldırın.</p>

<h2>Hesaplama adımları</h2>
<ol>
<li>SGK primine tabiyse: SGK işçi payı = prime esas kazanç × %14, işsizlik işçi payı = × %1 (tavan dahilinde).</li>
<li>GV matrahı = brüt huzur hakkı − SGK ve işsizlik işçi payları.</li>
<li>Hesaplanan GV = tarife(önceki kümülatif matrah + bu ödeme) − tarife(önceki kümülatif matrah).</li>
<li>GV istisnası = asgari ücretin ödeme ayındaki vergisi; damga istisnası = brüt asgari ücret × binde 7,59. İstisna, hesaplanan vergiyi aşamaz.</li>
<li>Net = brüt − SGK ve işsizlik payları − gelir vergisi − damga vergisi.</li>
</ol>
<p>Netten brüte hesapta araç, istenen nete kuruşu kuruşuna ulaşan en küçük brütü bulur. Hesap, sitedeki <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracıyla aynı bordro motorunu kullanır.</p>

<h2>Örnek hesaplama</h2>
<p>Ocak 2026\'da yıl içindeki ilk ödeme olarak 50.000 TL brüt huzur hakkı alan, şirkette hizmet akdiyle çalışmayan bir yönetim kurulu üyesi:</p>
<table>
<tbody>
<tr><td>Gelir vergisi matrahı</td><td>50.000,00 TL</td></tr>
<tr><td>Hesaplanan gelir vergisi (%15)</td><td>7.500,00 TL</td></tr>
<tr><td>Asgari ücret GV istisnası (Ocak)</td><td>4.211,33 TL</td></tr>
<tr><td>Gelir vergisi kesintisi</td><td>3.288,67 TL</td></tr>
<tr><td>Damga vergisi (379,50 − 250,70)</td><td>128,80 TL</td></tr>
<tr><td><strong>Net ödenecek</strong></td><td><strong>46.582,53 TL</strong></td></tr>
</tbody>
</table>
<p>İstisna uygulanmasaydı gelir vergisi 7.500,00 TL, damga vergisi 379,50 TL ve net 42.120,50 TL olurdu. Aynı üye şirkette hizmet akdiyle çalışıyor ve huzur hakkı prime tabi tutuluyorsa SGK işçi payı 7.000,00 TL ve işsizlik payı 500,00 TL düşülür, net 40.207,53 TL olur; işveren payları (imalat sanayiinde 5 puanlık teşvikle %16,75 ve %2) eklendiğinde şirket maliyeti 59.375,00 TL\'dir. İmalat dışı sektörlerde 2026 teşviki 2 puandır; araçta "İmalat dışı — 2 puan" seçildiğinde işveren SGK payı %19,75 olur ve maliyet 60.875,00 TL\'ye çıkar.</p>
<p>Netten brüte örnek: Mart ayında, öncesinde 100.000 TL kümülatif matrahı bulunan üyeye 40.000 TL net ödenmek istenirse brüt 42.186,07 TL olur; gelir vergisi 2.116,58 TL ve damga vergisi 69,49 TL kesilir.</p>

<h2>SGK primi kesilir mi?</h2>
<p>Huzur hakkının prime tabi olup olmadığı üyenin sigortalılık durumuna bağlıdır.</p>
<ul>
<li><strong>Şirket ortağı olmayan ve şirkette hizmet akdiyle çalışmayan üye:</strong> prim kesilmez (araçta varsayılan). 5510 sayılı Kanun md. 4/1-a yalnız hizmet akdiyle çalışanları, md. 4/1-b-3 ise anonim şirketlerin yönetim kurulu üyesi olan <strong>ortaklarını</strong> sigortalı sayar; ortak olmayan, hizmet akdi bulunmayan üye bu sıfatla sigortalı değildir. SGK\'nın 2013/11 sayılı Sigortalılık İşlemleri Genelgesi (§1.21 ve §1.24) seçimle gelen dernek ve kooperatif yönetim ve denetim kurulu üyelerinin, aralarındaki ilişki vekâlet akdine dayandığı için sigortalı sayılmayacağını ve "huzur hakkı veya sair bir ad altında ücret almaları akdin niteliğini değiştirmeyecektir" der. Genel kurulca seçilen anonim şirket yönetim kurulu üyesi için aynı gerekçe kıyas yoluyla uygulanır; SGK\'nın anonim şirketlere özgü bir yazısı yoktur.</li>
<li><strong>Ortak olan üye:</strong> 5510 md. 4/1-b-3 kapsamında kendi primini öder; md. 53/2\'ye göre ortağı olduğu işyerinden 4/1-a kapsamında bildirilemez. Huzur hakkından ayrıca prim kesilmez.</li>
<li><strong>Şirkette 4/1-a kapsamında hizmet akdiyle çalışan üye:</strong> SGK\'nın bu durumdaki huzur hakkına ilişkin yayımlanmış bir görüşü yoktur. Uygulamada, 5510 md. 80/1-a-2\'deki "prim, ikramiye ve bu nitelikteki her çeşit istihkak" ifadesine dayanılarak prime esas kazanca katıldığı görüşü yaygındır; 2013/11 Genelgesi\'nin vekâlet gerekçesi ise tersini düşündürür. Araç bu hesabı yalnız siz "Kesilir" seçeneğini işaretlerseniz yapar; bu bir kullanıcı tercihidir, işvereninizin ve SGK\'nın uygulamasıyla teyit edin. Hesap yapılırsa aynı ayın ücretiyle birlikte SGK tavanını aşan kısım prime tabi tutulmaz.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Huzur hakkı her ay ödeniyorsa kümülatif matrah her ay artar ve vergi dilimi yükselebilir. Araç, sonraki ödemede kullanmanız için yeni kümülatif matrahı gösterir.</li>
<li>Aynı şirket üyeye ücret de ödüyorsa huzur hakkı o ayın ücretiyle birlikte bordrolanır; istisna o ay ücrette kullanıldıysa huzur hakkında tekrar uygulanmaz.</li>
<li>Prim kesildiğinde işveren SGK payına 5510 md. 81/1-ı\'daki Hazine teşviki uygulanabilir: araçta "İmalat dışı — 2 puan" ya da "İmalat sanayii — 5 puan" seçin (2026 değerleri; teşvik şartlarını, ör. prim borcu bulunmaması, işvereniniz sağlamalıdır).</li>
<li>Birden fazla işverenden ücret alanlarda yıllık beyanname yükümlülüğü doğabilir (GVK md. 86/1-b).</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li>6102 sayılı TTK md. 394 (huzur hakkı).</li>
<li>2026 tutarları: asgari ücret istisnası için Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>), gelir vergisi tarifesi için 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 23/18 (asgari ücret istisnası), 61/2 ve 61/3-4 (huzur hakkı ücrettir), 94/1, 103: <a href="https://www.mevzuat.gov.tr/MevzuatMetin/1.4.193.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li>488 sayılı DVK ekli (1) sayılı tablo IV-1-b (huzur hakkı, binde 7,59) ve (2) sayılı tablo (asgari ücret istisnası): <a href="https://www.turmob.org.tr/arsiv/mbs/pratikBilgiler/damga_vergisi-2023.pdf" rel="noopener">TÜRMOB damga vergisi tablosu</a></li>
<li>Bolu Defterdarlığı Gelir Müdürlüğü özelgesi, 18.05.2023, E-68509125-120.03[2022/18]-10124 (yönetim ve denetim kurulu üyelerinin huzur hakkına asgari ücret istisnaları): <a href="https://www.alomaliye.com/2023/05/18/huzur-hakki-olarak-odenen-ucretlerden-yapilan-gelir-vergisi-kesintisi/" rel="noopener">özelge metni</a>; limited şirket ortakları için İstanbul VDB özelgesi, 22.05.2023, E-62030549-125-562790.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 4/1-a, 4/1-b-3, 53/2, 80, 81/1-ı ve 82: <a href="https://www.mevzuat.gov.tr/MevzuatMetin/1.5.5510.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li>SGK 2013/11 sayılı Sigortalılık İşlemleri Genelgesi (güncel metin) §1.21 ve §1.24: <a href="https://www.alomaliye.com/wp-content/uploads/2025/10/sgk-genelgesi-2013-11-guncel-2025.pdf" rel="noopener">genelge metni (PDF)</a></li>
</ul>
<p><strong>SGK primi değerlendirmesi:</strong> Şirket ortağı olmayan ve şirkette hizmet akdiyle çalışmayan üye 5510 md. 4\'e göre bu sıfatla sigortalı sayılmaz. SGK 2013/11 Genelgesi seçimle gelen kurul üyelerinin huzur hakkının sigortalılık doğurmadığını dernek ve kooperatifler için açıkça söyler; anonim şirket için aynı gerekçe kıyas yoluyla uygulanır. Şirkette 4/a kapsamında çalışan üyenin huzur hakkının prime esas kazanca girip girmediğine ilişkin SGK\'nın yayımlanmış görüşü yoktur; araç bu durumu yalnız siz "Kesilir"i seçerseniz hesaplar. Son kontrol: 02.12.2026.</p>',
    'sgk-primi-hesaplama' => '<h2>SGK primi nasıl hesaplanır?</h2>
<p>SGK primi, sigortalının o ay için bildirilen prime esas kazancı (PEK) üzerinden hesaplanır. PEK; ücret, prim, ikramiye ve benzeri prime tabi tüm kazançların toplamıdır. Bu tutar, gün sayısıyla orantılı bir alt sınırın altında ve üst sınırın üstünde olamaz. Prim tutarı, PEK\'e sigorta kollarının işçi ve işveren oranları uygulanarak bulunur. Bu araç 4/a kapsamındaki, yani bir işverene hizmet akdiyle bağlı çalışan sigortalılar içindir.</p>
<table>
<thead><tr><th>Adım</th><th>Kural</th></tr></thead>
<tbody>
<tr><td>PEK alt sınırı</td><td><code>brüt asgari ücret / 30 × prim günü</code>. 2026\'da günlük 1.101,00 TL, 30 gün için 33.030,00 TL.</td></tr>
<tr><td>PEK üst sınırı</td><td>Alt sınırın 9 katı. 2026\'da günlük 9.909,00 TL, 30 gün için 297.270,00 TL.</td></tr>
<tr><td>PEK</td><td>Brüt kazanç alt sınırın altındaysa alt sınır, üst sınırın üstündeyse üst sınır, aradaysa brüt kazancın kendisi.</td></tr>
<tr><td>Primler</td><td>PEK × oran. Her kalem kuruşa yuvarlanır.</td></tr>
</tbody>
</table>

<h2>2026 SGK prim oranları: işçi ve işveren payı (4/a)</h2>
<table>
<thead><tr><th>Sigorta kolu</th><th>İşçi</th><th>İşveren</th><th>Toplam</th></tr></thead>
<tbody>
<tr><td>Malullük, yaşlılık ve ölüm</td><td>%9</td><td>%12</td><td>%21</td></tr>
<tr><td>Genel sağlık sigortası</td><td>%5</td><td>%7,5</td><td>%12,5</td></tr>
<tr><td>Kısa vadeli sigorta kolları</td><td>—</td><td>%2,25</td><td>%2,25</td></tr>
<tr><td>İşsizlik sigortası</td><td>%1</td><td>%2</td><td>%3</td></tr>
<tr><td><strong>Toplam</strong></td><td><strong>%15</strong></td><td><strong>%23,75</strong></td><td><strong>%38,75</strong></td></tr>
</tbody>
</table>
<p>Şartları taşıyan özel sektör işverenlerinde işveren payından Hazine indirimi düşülür: 2026\'da imalat sektöründe 5 puan, diğer sektörlerde 2 puan. İşsizlik sigortasında ayrıca PEK\'in %1\'i kadar devlet payı vardır; bu pay işçi ve işveren tarafından ödenmediği için tabloda yer almaz.</p>

<h2>Asgari ücretlinin 30 günlük primi</h2>
<p>PEK 33.030,00 TL. İşçi payı: malullük-yaşlılık-ölüm 2.972,70 TL, genel sağlık 1.651,50 TL, işsizlik 330,30 TL; toplam 4.954,50 TL. İşveren payı teşvik öncesi: malullük-yaşlılık-ölüm 3.963,60 TL, genel sağlık 2.477,25 TL, kısa vadeli sigorta kolları 743,18 TL, işsizlik 660,60 TL; toplam 7.844,63 TL. İmalat dışı işyerinde 2 puanlık Hazine teşviki 660,60 TL düşülünce işverenin ödeyeceği prim 7.184,03 TL, SGK\'ya ödenecek toplam prim 12.138,53 TL olur.</p>

<h2>Örnek: 30 gün, 50.000 TL brüt; kim ne kadar prim öder?</h2>
<table>
<thead><tr><th>Kalem</th><th>İşçi</th><th>İşveren</th></tr></thead>
<tbody>
<tr><td>Malullük, yaşlılık ve ölüm (%9 / %12)</td><td>4.500,00</td><td>6.000,00</td></tr>
<tr><td>Genel sağlık (%5 / %7,5)</td><td>2.500,00</td><td>3.750,00</td></tr>
<tr><td>Kısa vadeli sigorta kolları (— / %2,25)</td><td>—</td><td>1.125,00</td></tr>
<tr><td>İşsizlik (%1 / %2)</td><td>500,00</td><td>1.000,00</td></tr>
<tr><td>Toplam (teşvik öncesi)</td><td>7.500,00</td><td>11.875,00</td></tr>
<tr><td>Hazine teşviki: imalat dışı 2 puan / imalat 5 puan</td><td>—</td><td>−1.000,00 / −2.500,00</td></tr>
<tr><td><strong>Ödenecek: imalat dışı / imalat</strong></td><td><strong>7.500,00</strong></td><td><strong>10.875,00 / 9.375,00</strong></td></tr>
</tbody>
</table>
<p>SGK\'ya ödenecek toplam prim imalat dışı işyerinde 18.375,00 TL, imalat işyerinde 16.875,00 TL, teşviksiz 19.375,00 TL\'dir.</p>

<h2>Eksik günlü ayda prim sınırları</h2>
<p>Alt ve üst sınır gün sayısıyla orantılıdır. 20 gün çalışılan ve 20.000,00 TL brüt ücret ödenen bir ayda alt sınır 1.101,00 × 20 = 22.020,00 TL\'dir. Ücret alt sınırın altında kaldığı için primler 22.020,00 TL üzerinden hesaplanır: işçi payı 3.303,00 TL, imalat dışı işyerinde işveren payı 4.789,35 TL. 10 gün için 200.000,00 TL ödenen bir ayda ise üst sınır 99.090,00 TL\'dir; aşan 100.910,00 TL için prim alınmaz.</p>
<p>Eksik gün; ücretsiz izin, raporlu günler, devamsızlık veya ay içinde işe giriş ve çıkış nedeniyle oluşabilir ve aylık prim ve hizmet belgesinde eksik gün nedeniyle birlikte bildirilir. Kısmi süreli çalışanlarda prim günü, ay içinde çalışılan toplam saatin 7,5\'e bölünmesiyle bulunur.</p>

<h2>Teşvikten yararlanma şartları</h2>
<ul>
<li>Hazine teşviki; muaccel prim borcu bulunmaması, bildirgelerin ve primlerin süresinde verilmesi ve ödenmesi gibi şartlara bağlıdır. Kamu işyerleri yararlanamaz.</li>
<li>Asgari ücret desteği ve 6111, engelli istihdamı gibi diğer teşvikler bu hesapta yer almaz.</li>
<li>Sosyal güvenlik destek primine tabi çalışan emekliler, çıraklar, stajyerler ve yabancı uyruklu bazı sigortalılar için farklı oranlar uygulanır.</li>
<li>Kendi adına bağımsız çalışanların (4/b, Bağ-Kur) primi farklı kurallara tabidir; bunun için Bağ-Kur primi hesaplama aracını kullanın.</li>
<li>Gelir vergisi, damga vergisi ve net ücret dahil tam bordroyu maaş hesaplama ya da işveren maliyeti hesaplama aracı çıkarır.</li>
</ul>

<p>Kendi adına çalışanların primini <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a>, raporlu günlerde SGK\'nın ödediği ödeneği <a href="/araclar/rapor-parasi-hesaplama">rapor parası hesaplama</a> gösterir. Özel bina inşaatı ve ihale işlerinde bildirilmesi gereken en az işçilik tutarı ayrı bir hesaptır: <a href="/araclar/asgari-iscilik-hesaplama">SGK asgari işçilik hesaplama</a>.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 (sigorta kollarına göre prim oranları ve 81/1-ı Hazine indirimi) ve md. 82 (prime esas kazancın alt ve üst sınırları).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49 (işsizlik sigortası primi oranları).</li>
<li>7566 sayılı Kanun: 1 Ocak 2026\'dan itibaren malullük, yaşlılık ve ölüm sigortası işveren payının %12\'ye çıkması, üst sınırın asgari ücretin 9 katı olması ve imalat dışı sektörlerde Hazine indiriminin 2 puan uygulanması (SGK 2026/1 sayılı Genelge).</li>
</ul>
<p>Alt ve üst sınırı belirleyen 2026 brüt asgari ücreti: Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>).</p>
<p>Oranlar 2026 yılı için 22.11.2026 tarihinde kontrol edilmiştir. Sonuçlar bilgilendirme amaçlıdır; bildirimde işyerinizin SGK kayıtlarını esas alın.</p>',
    'sgk-isten-cikis-kodlari' => '<h2>İşten çıkış kodu nedir?</h2>
<p>İş sözleşmesi sona eren her sigortalı için işveren, ayrılış tarihinden itibaren 10 gün içinde SGK\'ya <strong>Sigortalı İşten Ayrılış Bildirgesi</strong> verir (e-Bildirge üzerinden). Bildirgede ayrılışın nedeni iki haneli bir kodla gösterilir. Kod listesi SGK\'nın 2013/11 sayılı Genelgesi ekindeki tabloya dayanır; 01.04.2021 tarihli 2021/9 sayılı Genelge ile eski 29 kodu ("işçinin ahlak ve iyi niyet kurallarına aykırı davranışı") kaldırılmış, yerine İş Kanunu\'nun 25/II maddesinin her bendi için ayrı kod (42–50) getirilmiştir. Listede 06 ve 07 numaralı kod yoktur.</p>
<p>Kod en çok işsizlik ödeneği başvurusunda önem taşır: İŞKUR başvuruyu öncelikle bildirgedeki koda göre değerlendirir. Kıdem ve ihbar tazminatında ise belirleyici olan kod değil, iş sözleşmesinin gerçekte hangi nedenle ve nasıl sona erdiğidir.</p>

<h2>Araç nasıl kullanılır?</h2>
<ol>
<li><strong>Arama:</strong> Kod numarasını ("4" ya da "04"), ayrılış nedenini ("istifa", "askerlik", "devamsızlık", "maaş ödenmedi") ya da kanun maddesini ("25/II-a", "24/II") yazın. Türkçe karakter ve büyük-küçük harf farkı aranmaz.</li>
<li><strong>Hak türü:</strong> Kıdem tazminatı, ihbar tazminatı veya işsizlik ödeneği seçildiğinde, altındaki seçimle o hakkı doğuran ("Hak doğurur"), olaya göre değişen ("Duruma bağlı") ya da doğurmayan ("Hak doğurmaz") kodlar listelenir.</li>
<li>Her kodda kısa açıklama, yasal dayanak ve üç hakkın genel durumu gösterilir. JavaScript kapalıysa "Kodları listele" düğmesi aynı süzmeyi sunucuda yapar.</li>
</ol>

<h2>Hakların genel kuralları</h2>
<ul>
<li><strong>Kıdem tazminatı</strong> (1475 s.K. md. 14): Aynı işverende en az 1 yıl çalışmış işçiye; işverenin 25/II dışındaki fesihlerinde, işçinin haklı nedenle feshinde (İş Kanunu md. 24), askerlik, emeklilik, kadın işçinin evlenmesi ve ölüm hallerinde ödenir. Her tam yıl için 30 günlük giydirilmiş brüt ücret, tavanla sınırlıdır.</li>
<li><strong>İhbar tazminatı</strong> (4857 s.K. md. 17): Belirsiz süreli sözleşmeyi bildirim süresine uymadan fesheden taraf öder. Süreler kıdeme göre 2, 4, 6 ve 8 haftadır. Haklı nedenle fesihte ve belirli süreli sözleşmenin bitiminde ihbar tazminatı doğmaz.</li>
<li><strong>İşsizlik ödeneği</strong> (4447 s.K. md. 51): Sözleşmenin kanunda sayılan hallerden biriyle (işveren feshi, işçinin haklı feshi, süre bitimi, işyerinin kapanması veya devri, özelleştirme vb.) sona ermesi; son 3 yılda en az 600 gün prim, son 120 gün kesintisiz çalışma ve ayrılıştan sonra 30 gün içinde İŞKUR\'a başvuru gerekir.</li>
</ul>

<h2>Örnek</h2>
<p>Üç yıl iki aydır çalışan bir işçinin sözleşmesi, işveren tarafından gerekçe gösterilmeden ve bildirim süresi verilmeden sona erdiriliyor. Doğru kod <strong>04</strong>\'tür; aramaya "4" yazıldığında kodun kıdem tazminatı, ihbar tazminatı ve işsizlik ödeneği için "Var" olduğu görülür. İşçi 3 tam yıl için kıdem tazminatı, 3 yıldan fazla kıdemi olduğu için 8 haftalık ihbar tazminatı alır; prim şartlarını sağlıyorsa 30 gün içinde İŞKUR\'a başvurarak işsizlik ödeneği de alabilir. Aynı işçi kendi isteğiyle ayrılsaydı kod <strong>03</strong> olur ve üç hakkın da genel kuralda doğmadığı görülürdü.</p>

<h2>Yanlış kod bildirilirse</h2>
<ul>
<li>İşveren hatalı kodu bildirgenin verilmesinden sonra e-Bildirge üzerinden ya da SGK\'ya başvurarak düzeltebilir; düzeltme işsizlik ödeneği başvurusunu doğrudan etkiler.</li>
<li>İşçi, gerçekte işveren tarafından çıkarıldığı halde "istifa" (03) ya da 42–50 kodlarından biriyle bildirildiğini düşünüyorsa İŞKUR\'a ve SGK\'ya başvurabilir; kıdem ve ihbar alacakları için zorunlu arabuluculuk ve iş mahkemesi yolu açıktır. Mahkemede kod değil, ispatlanan fesih nedeni esas alınır.</li>
<li>42–50 kodları (25/II halleri) kıdem, ihbar ve işsizlik ödeneği haklarının hiçbirini doğurmaz; bu nedenle işveren bu kodları kullanırken olayı tutanak ve savunma ile belgelemelidir.</li>
<li>Hukuk yayınlarında yer alan karar metnine göre Danıştay 10. Dairesi 14.10.2024 tarihli, E. 2020/2598, K. 2024/3991 sayılı kararıyla Sosyal Sigorta İşlemleri Yönetmeliği ekindeki ayrılış bildirgesinde 29 kodunu ve açıklamasını iptal etmiştir (karar Danıştay\'ın resmî yayınından ayrıca doğrulanamamıştır). Basına yansıyan bilgilere göre bu karar sonrasında, 2026 başından itibaren işverenlerin gördüğü hizmet dökümü belgesinde önceki işyerlerindeki çıkış kodu ve açıklaması gösterilmemektedir; çalışan kendi kodunu e-Devlet\'ten görmeye devam eder. Bu konuda SGK\'nın yayımlanmış bir duyurusuna ulaşılamamıştır. Kod listesi ve ayrılış bildirgesinde doğru kodu bildirme yükümlülüğü değişmemiştir.</li>
</ul>
<p>"Duruma bağlı" gösterilen kodlarda (ör. 21 statü değişikliği, 22 diğer nedenler, 26 disiplin kurulu kararı, KHK kodları) sonuç olayın ayrıntısına göre değişir; bu kodlarda tablo genel bir yön gösterir, somut durum için sözleşme, toplu sözleşme ve ilgili düzenleme birlikte incelenmelidir.</p>

<p>Kodun kıdem tazminatı hakkı verdiği durumlarda tutarı <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı hesaplama</a> aracıyla bulabilirsiniz.</p>
<h2>Yasal dayanak ve kaynak</h2>
<p>SGK 2013/11 sayılı Genelge (İşten Ayrılış Nedenleri tablosu) ve 2021/9 sayılı Genelge (01.04.2021); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1475&amp;MevzuatTur=1&amp;MevzuatTertip=5">1475 sayılı İş Kanunu</a> md. 14; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 15, 17, 24, 25, 29; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 51; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 9. Son kontrol tarihi: 01.12.2026.</p>',
    'bag-kur-primi-hesaplama' => '<h2>Bağ-Kur primi nasıl hesaplanır?</h2>
<p>Kendi adına ve hesabına bağımsız çalışanlar (şahıs işletmesi sahipleri, şirket ortakları, serbest meslek erbabı, esnaf ve sanatkârlar) 5510 sayılı Kanun\'un 4/1-b maddesi kapsamında sigortalıdır ve halk arasında bu sigortalılık Bağ-Kur olarak bilinir. Bağ-Kur primi, sigortalının kendi belirlediği aylık prime esas kazanç üzerinden hesaplanır. Kazanç, kanundaki alt ve üst sınırlar arasında serbestçe seçilir; seçilen kazanç arttıkça ödenen prim ve ileride bağlanacak aylık da artar.</p>
<p>Hesap üç adımdır:</p>
<ol>
<li>Prime esas kazanç belirlenir. Alt sınırın altındaki beyan alt sınıra, üst sınırın üzerindeki beyan üst sınıra çekilir.</li>
<li>Kazanç, sigorta kollarının oranlarıyla çarpılır: malullük, yaşlılık ve ölüm (MYÖ) %21, genel sağlık sigortası (GSS) %12,5, kısa vadeli sigorta kolları %2,25. Toplam oran %35,75\'tir.</li>
<li>Vadesi geçmiş prim borcu bulunmayan ve primini süresinde ödeyen sigortalının MYÖ priminin 5 puanlık kısmı Hazine tarafından karşılanır. Bu durumda ödenecek oran %30,75\'e iner.</li>
</ol>

<h2>Formül</h2>
<ul>
<li><code>Prime esas kazanç = en az taban, en çok tavan</code></li>
<li><code>Toplam prim = Prime esas kazanç × %35,75</code></li>
<li><code>Hazine indirimi = Prime esas kazanç × %5</code></li>
<li><code>Aylık ödenecek = Toplam prim − Hazine indirimi</code></li>
<li><code>Dönem toplamı = Aylık ödenecek × Ay sayısı</code></li>
</ul>
<p>İsteğe bağlı sigortada oran %33\'tür (%21 MYÖ, %12 GSS); kısa vadeli sigorta primi ve 5 puanlık indirim yoktur. Araç her kalemi ayrı ayrı kuruşa yuvarlar; toplam prim kazanç ile toplam oranın çarpımından bulunur.</p>

<h2>2026 sınırları</h2>
<p>Prime esas kazancın alt sınırı asgari ücretin brüt tutarı, üst sınırı alt sınırın 9 katıdır. 2026 yılında taban 33.030,00 TL, tavan 297.270,00 TL\'dir. Bu sınırlar asgari ücret değiştiğinde yeniden belirlenir; 2027 tutarları asgari ücret açıklandıktan sonra geçerli olur.</p>
<table>
<thead><tr><th>Kazanç</th><th>Toplam prim (%35,75)</th><th>İndirimli prim (%30,75)</th><th>İsteğe bağlı (%33)</th></tr></thead>
<tbody>
<tr><td>Taban 33.030,00 TL</td><td>11.808,23 TL</td><td>10.156,73 TL</td><td>10.899,90 TL</td></tr>
<tr><td>Tavan 297.270,00 TL</td><td>106.274,03 TL</td><td>91.410,53 TL</td><td>98.099,10 TL</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p>Bir şahıs işletmesi sahibi 2026\'da taban kazanç (33.030 TL) üzerinden Bağ-Kur sigortalısıdır, prim borcu yoktur ve primlerini süresinde öder.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Prime esas kazanç</td><td>33.030,00 TL</td></tr>
<tr><td>Malullük, yaşlılık, ölüm (%21)</td><td>6.936,30 TL</td></tr>
<tr><td>Genel sağlık sigortası (%12,5)</td><td>4.128,75 TL</td></tr>
<tr><td>Kısa vadeli sigorta (%2,25)</td><td>743,18 TL</td></tr>
<tr><td>Toplam prim (%35,75)</td><td>11.808,23 TL</td></tr>
<tr><td>Hazine indirimi (%5)</td><td>1.651,50 TL</td></tr>
<tr><td>Aylık ödenecek</td><td>10.156,73 TL</td></tr>
<tr><td>12 aylık toplam</td><td>121.880,76 TL</td></tr>
</tbody>
</table>
<p>Aynı kişinin prim borcu bulunsaydı indirimden yararlanamaz, aylık 11.808,23 TL, yıllık 141.698,76 TL öderdi. Kazancını 50.000 TL olarak belirleyen bir sigortalı indirimle aylık 15.375,00 TL öder (50.000 × %30,75).</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>5 puanlık indirim için sigortalının kendi 4/b sigortalılığından doğan vadesi geçmiş prim, idari para cezası ve gecikme borcu bulunmamalı, indirim sonrası kalan prim ait olduğu ayı izleyen ayın son gününe kadar ödenmelidir. Yapılandırma ya da taksitlendirme ödemeleri düzenli sürüyorsa borç engel sayılmaz.</li>
<li>İndirim isteğe bağlı sigortalılara, muhtarlara, borçlanma ve ihya primlerine uygulanmaz.</li>
<li>Bağ-Kur primi ilgili ayı izleyen ayın sonuna kadar ödenir. Süresinde ödenmeyen prime gecikme cezası ve gecikme zammı uygulanır ve indirim hakkı o ay için kaybedilir.</li>
<li>Prime esas kazanç yalnızca prim tutarını değil, emeklilikte hesaplanacak aylığı da etkiler. Kazanç değişikliği SGK\'ya bildirilerek yapılır.</li>
<li>Asgari ücret yıl içinde değişirse taban ve tavan da değişir; araç seçilen dönemin parametrelerini kullanır.</li>
</ul>

<p>Faaliyetinizin vergiden muaf esnaf kapsamında olup olmadığını <a href="/araclar/esnaf-muafiyeti-kontrol">esnaf muafiyeti kontrolü</a> aracıyla inceleyebilirsiniz. Bağ-Kur primindeki %12\'lik GSS payından ayrı olarak, yalnız genel sağlık sigortalısı olanların ödediği primi <a href="/araclar/gss-primi-hesaplama">GSS primi hesaplama</a> aracıyla bulabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 4/1-b (sigortalılık), md. 52 (isteğe bağlı sigorta primi %33: %21 MYÖ, %12 GSS), md. 80 ve 82 (prime esas kazanç, alt sınır asgari ücret, üst sınır alt sınırın 9 katı), md. 81/1-a (MYÖ %21), 81/1-c (kısa vadeli sigorta %2,25), 81/1-f (GSS %12,5), 81/1-g (4/b sigortalıların bu oranların toplamı üzerinden prim ödemesi), 81/1-j (MYÖ priminin 5 puanının Hazinece karşılanması). MYÖ ve isteğe bağlı sigorta oranlarındaki 1 puanlık artış 7566 sayılı Kanun ile 1 Ocak 2026\'dan itibaren uygulanmaktadır. Oranlar mevzuat.gov.tr\'deki güncel kanun metninden, sınırlar 2026 asgari ücretinden alınmıştır; asgari ücretin dayanağı Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>). Son kontrol tarihi: 22.11.2026.</p>',
    'memur-maas-zammi-hesaplama' => '<h2>Memur maaş zammı nasıl hesaplanır?</h2>
<p>Devlet memurlarının aylıkları yılda iki kez, Ocak ve Temmuz aylarında artırılır. Artış iki parçadan oluşur: toplu sözleşmede o yarı yıl için belirlenen artış oranı ve bir önceki yarı yılda enflasyonun toplu sözleşme artışını aşan kısmı için ödenen enflasyon farkı. 2026–2027 yıllarını kapsayan 8. Dönem Toplu Sözleşme, Kamu Görevlileri Hakem Kurulu kararıyla belirlenmiştir; artış oranları 2026\'nın ilk yarısı için %11, ikinci yarısı için %7, 2027\'nin ilk yarısı için %5, ikinci yarısı için %4\'tür.</p>
<p>Enflasyon farkı şu mantıkla hesaplanır: bir yarı yılda verilen toplu sözleşme artışı o yarı yılın 6 aylık enflasyonunu karşılamadıysa, aradaki kayıp bir sonraki dönemin başında maaşa eklenir. Kayıp, fiyat artışı ile maaş artışının birbirine oranlanmasıyla bulunur; iki oranın basit farkı alınmaz. Enflasyon toplu sözleşme artışının altında kalırsa fark sıfırdır, maaş düşürülmez.</p>

<h2>Formül</h2>
<ul>
<li><code>Enflasyon farkı = en az 0; (1 + 6 aylık enflasyon) / (1 + önceki dönem toplu sözleşme artışı) − 1</code></li>
<li><code>Toplam artış çarpanı = (1 + enflasyon farkı) × (1 + yeni dönem toplu sözleşme artışı)</code></li>
<li><code>Zamlı maaş = Mevcut maaş × Toplam artış çarpanı</code></li>
</ul>
<p>Araç enflasyon farkını resmî duyurularda olduğu gibi yüzde olarak iki haneye yuvarlar; zamlı maaşı kuruşa yuvarlar. Ocak 2027 zammı için kullanılacak enflasyon, Temmuz–Aralık 2026 dönemindeki 6 aylık TÜFE değişimidir ve Aralık 2026 enflasyonuyla birlikte TÜİK tarafından açıklanacaktır (beklenen tarih {{tufe:yayim-2026-12}}; TÜİK yayım takvimi yayımlanınca kesinleşir). Bu oran açıklanmadan Ocak 2027 zammı kesinleşmez; araç tahmin üretmez, oranı sizin girmeniz gerekir. Oran TÜİK tarafından açıklanıp siteye eklendiğinde alan otomatik dolar.</p>

<h2>8. Dönem zam takvimi</h2>
<p>Her zam döneminde enflasyon, bir önceki yarı yılın toplu sözleşme oranıyla karşılaştırılır. Bu nedenle eşik oran, o dönemde uygulanacak yeni artış oranı değil, önceki dönemin oranıdır:</p>
<table>
<thead><tr><th>Zam dönemi</th><th>Toplu sözleşme artışı</th><th>Karşılaştırılan enflasyon ve eşik</th><th>Durum</th></tr></thead>
<tbody>
<tr><td>Temmuz 2026</td><td>%7</td><td>Ocak–Haziran 2026 TÜFE (%17,76), eşik %11</td><td>Kesinleşti, toplam %13,52</td></tr>
<tr><td>Ocak 2027</td><td>%5</td><td>Temmuz–Aralık 2026 TÜFE, eşik %7</td><td>TÜİK açıklaması bekleniyor (beklenen tarih {{tufe:yayim-2026-12}})</td></tr>
<tr><td>Temmuz 2027</td><td>%4</td><td>Ocak–Haziran 2027 TÜFE, eşik %5</td><td>TÜİK açıklaması bekleniyor (Temmuz 2027 başı)</td></tr>
</tbody>
</table>
<p>Açıklanmamış dönemler için tabloda oran gösterilmez; araç bu dönemlerde enflasyon oranını sizden ister.</p>

<h2>Örnek hesaplama</h2>
<p>Gerçekleşmiş Temmuz 2026 zammı: Ocak–Haziran 2026 döneminde 6 aylık enflasyon %17,76 olmuş, bu dönemde toplu sözleşme artışı %11 uygulanmıştı. Temmuz 2026 için toplu sözleşme artışı %7\'dir. Ocak–Haziran 2026\'da net 60.000 TL maaş alan bir memur için:</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Enflasyon farkı</td><td>1,1776 / 1,11 − 1</td><td>%6,09</td></tr>
<tr><td>Toplam artış</td><td>1,0609 × 1,07 − 1</td><td>%13,52</td></tr>
<tr><td>Zamlı maaş</td><td>60.000 × 1,135163</td><td>68.109,78 TL</td></tr>
<tr><td>Artış tutarı</td><td>68.109,78 − 60.000</td><td>8.109,78 TL</td></tr>
</tbody>
</table>
<p>Aynı %13,52\'lik artış farklı maaş tutarlarına şöyle yansır:</p>
<table>
<thead><tr><th>Ocak–Haziran 2026 maaşı</th><th>Temmuz 2026 sonrası</th><th>Artış tutarı</th></tr></thead>
<tbody>
<tr><td>45.000,00 TL</td><td>51.082,34 TL</td><td>6.082,34 TL</td></tr>
<tr><td>60.000,00 TL</td><td>68.109,78 TL</td><td>8.109,78 TL</td></tr>
<tr><td>85.000,00 TL</td><td>96.488,86 TL</td><td>11.488,86 TL</td></tr>
</tbody>
</table>
<p>Bu oran, Temmuz 2026\'da memur aylık katsayısının 1,387871\'den 1,575512\'ye çıkmasıyla uyumludur (yaklaşık %13,52).</p>
<p>Ocak 2027 için kural: Temmuz–Aralık 2026 enflasyonu %7 veya altında kalırsa enflasyon farkı oluşmaz ve artış yalnızca toplu sözleşmedeki %5 olur; 60.000 TL maaş 63.000 TL\'ye çıkar. Enflasyon %7\'yi aştığında fark, yukarıdaki oranlama ile hesaplanıp %5\'e eklenir. Temmuz 2027 zammında ise Ocak–Haziran 2027 enflasyonu %5 ile karşılaştırılır ve sonuç %4 ile birleştirilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sonuç yaklaşıktır. Gerçek maaş; aylık katsayı, taban aylık katsayısı ve yan ödeme katsayısı ile gösterge, ek gösterge ve tazminat kalemleri ayrı ayrı hesaplanarak bulunur. Bazı kalemler (ör. aile yardımı, sabit ödemeler) aynı oranla artmayabilir.</li>
<li>Net maaşa uygulanan artış brüt artışla aynı çıkmayabilir: yıl içinde artan kümülatif vergi matrahı üst dilime geçtiğinde net maaş daha az artar. Ocak ayında vergi matrahı sıfırlandığı için net artış genellikle daha yüksek görünür.</li>
<li>Mevcut maaş olarak zam döneminden önceki 6 ayda aldığınız tutarı girin. Önceki dönemin enflasyon farkı zaten bu tutarın içindedir.</li>
<li>Kesin katsayılar Ocak ve Temmuz başında Hazine ve Maliye Bakanlığı genelgesiyle yayımlanır; araçtaki toplu sözleşme oranları yeni karar yayımlandığında güncellenir.</li>
<li>Geçmiş dönemlerin memur ve emekli zam oranları <a href="/oranlar/memur-ve-emekli-zam-oranlari">memur ve emekli zam oranları</a> sayfasında tablo hâlindedir.</li>
<li>SSK ve Bağ-Kur emeklilerinin aylık artışı farklı kurala bağlıdır: toplu sözleşme oranı yoktur, 6 aylık enflasyon oranında artış yapılır. Bu hesap için <a href="/araclar/emekli-zammi-hesaplama">Emekli Zammı Hesaplama</a> aracını kullanın.</li>
</ul>

<h2>İlgili hesaplamalar</h2>
<p>Zamlı tutarın nete yansımasında gelir vergisi kesintisi belirleyicidir. Kümülatif matrahınızın yıl içinde hangi dilime girdiğini <a href="/araclar/gelir-vergisi-dilimleri">Gelir Vergisi Dilimleri</a> sayfasından, belirli bir matrah için vergi tutarını <a href="/araclar/gelir-vergisi-hesaplama">Gelir Vergisi Hesaplama</a> aracından görebilirsiniz. Bu araçlar memur maaş bordrosunun tamamını hesaplamaz; yalnızca vergi dilimi etkisini anlamaya yardımcı olur.</p>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 154 (aylıkların gösterge ve katsayı ile hesaplanması); 4688 sayılı Kamu Görevlileri Sendikaları ve Toplu Sözleşme Kanunu md. 28–34 (toplu sözleşme ve Kamu Görevlileri Hakem Kurulu); Kamu Görevlilerinin Mali ve Sosyal Haklarına İlişkin 8. Dönem Toplu Sözleşme (Kamu Görevlileri Hakem Kurulu kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Gazete 27.08.2025</a>). Enflasyon farkı hükmü, her yarı yıl için 6 aylık TÜFE değişiminin toplu sözleşme artışını aşan kısmının izleyen dönemde aylıklara yansıtılmasını öngörür. 2026 katsayıları Hazine ve Maliye Bakanlığı katsayı genelgelerinden alınmıştır. Son kontrol tarihi: 22.11.2026.</p>',
    'emekli-zammi-hesaplama' => '<h2>Emekli zammı nasıl hesaplanır?</h2>
<p>SSK (4/a) ve Bağ-Kur (4/b) emeklilerinin aylıkları her yıl Ocak ve Temmuz ödeme dönemlerinde, bir önceki altı aylık dönemde TÜİK\'in açıkladığı tüketici fiyatları endeksindeki (TÜFE) değişim oranı kadar artırılır. Ocak artışında Temmuz–Aralık, Temmuz artışında Ocak–Haziran dönemindeki 6 aylık enflasyon esas alınır. Artış, kişinin bağlanmış aylığına uygulanır; en düşük aylık uygulaması nedeniyle yapılan tamamlama ödemesi bu tutara dahil değildir.</p>
<p>Memur emeklilerinin (5434 sayılı Kanun kapsamındaki emekliler) aylıkları ise memur aylık katsayısına bağlıdır. Bu nedenle memur emeklisi, çalışan memurla aynı oranda zam alır: toplu sözleşmede o dönem için belirlenen artış ve önceki dönemin enflasyon farkı. 8. Dönem Toplu Sözleşme\'ye göre artış oranları 2026 için %11 ve %7, 2027 için %5 ve %4\'tür.</p>

<h2>Formül</h2>
<ul>
<li>SSK ve Bağ-Kur: <code>Zamlı aylık = Mevcut aylık × (1 + 6 aylık TÜFE)</code></li>
<li>Memur emeklisi: <code>Enflasyon farkı = en az 0; (1 + 6 aylık TÜFE) / (1 + önceki dönem toplu sözleşme artışı) − 1</code></li>
<li>Memur emeklisi: <code>Zamlı aylık = Mevcut aylık × (1 + enflasyon farkı) × (1 + yeni dönem toplu sözleşme artışı)</code></li>
<li>En düşük aylık: <code>Ödenecek = en az en düşük aylık tutarı</code> (SSK ve Bağ-Kur)</li>
</ul>
<p>Ocak 2027 artışında kullanılacak Temmuz–Aralık 2026 TÜFE değişimi, Aralık 2026 enflasyonuyla birlikte açıklanacaktır (beklenen tarih {{tufe:yayim-2026-12}}; TÜİK yayım takvimi yayımlanınca kesinleşir). Oran açıklanmadan Ocak 2027 zammı belli olmaz; araç tahmin üretmez, oranı sizin girmeniz gerekir. Oran açıklanıp siteye eklendiğinde alan otomatik dolar.</p>

<h2>Örnek hesaplama</h2>
<p>Gerçekleşmiş Temmuz 2026 artışı: Ocak–Haziran 2026 döneminde 6 aylık TÜFE değişimi %17,76 olmuştur.</p>
<table>
<thead><tr><th>Durum</th><th>Mevcut aylık</th><th>Hesap</th><th>Ödenecek aylık</th></tr></thead>
<tbody>
<tr><td>SSK emeklisi</td><td>20.000,00 TL</td><td>20.000 × 1,1776</td><td>23.552,00 TL</td></tr>
<tr><td>Bağ-Kur emeklisi, düşük aylık</td><td>15.000,00 TL</td><td>15.000 × 1,1776 = 17.664,00; en düşük aylığa tamamlanır (+5.888,00)</td><td>23.552,00 TL</td></tr>
<tr><td>Memur emeklisi</td><td>40.000,00 TL</td><td>Fark 1,1776 / 1,11 − 1 = %6,09; 40.000 × 1,0609 × 1,07</td><td>45.406,52 TL</td></tr>
</tbody>
</table>
<p>İlk satırdaki sonuç, Temmuz 2026\'da en düşük emekli aylığının 20.000 TL\'den 23.552 TL\'ye çıkarılmasıyla aynı orandır. Memur emeklisinin toplam artışı %13,52 olup memur aylık katsayısının 1,387871\'den 1,575512\'ye çıkmasıyla uyumludur.</p>
<p>Ocak 2027 için kural: SSK ve Bağ-Kur emeklisi Temmuz–Aralık 2026 TÜFE değişimi kadar artış alır. Memur emeklisi en az toplu sözleşmedeki %5\'i alır; Temmuz–Aralık 2026 enflasyonu %7\'yi aşarsa aşan kısım enflasyon farkı olarak eklenir. Örneğin 40.000 TL aylık alan memur emeklisi, enflasyon %7\'yi aşmazsa 42.000 TL alır.</p>

<h2>En düşük emekli aylığı</h2>
<p>Hesaplanan aylığı belirli bir tutarın altında kalan SSK ve Bağ-Kur emeklilerine aradaki fark dosya bazında ayrıca ödenir. Bu tutar 31.07.2026 tarihli Resmî Gazete\'de yayımlanan kanunla Temmuz 2026 ödeme döneminden geçerli olmak üzere 23.552 TL\'ye çıkarılmıştır. En düşük aylık otomatik olarak TÜFE ile artmaz; her dönem için yeni bir kanun düzenlemesi gerekir. Araç, yürürlükteki en düşük aylık tutarını kullanır ve sonucu bu tutarla karşılaştırır. Mevcut aylık olarak tamamlama dahil ödenen tutarı değil, e-Devlet\'teki aylık bilgisinde görünen bağlanmış aylığı girin; aksi halde zam yüksek hesaplanır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Araç en düşük aylık tamamlamasını yalnızca SSK ve Bağ-Kur aylıklarında gösterir.</li>
<li>Ölüm (dul ve yetim) aylıkları da aynı oranla artırılır; ancak en düşük aylık tamamlaması dosya bazında, hak sahiplerinin toplam aylığına göre yapılır.</li>
<li>6 aylık TÜFE negatif çıkarsa aylık düşürülmez; araç artışı sıfır kabul eder.</li>
<li>Memur emeklisi sonucu yaklaşıktır; ek gösterge ve kalem bazındaki farklar dikkate alınmaz.</li>
<li>Kesin tutar SGK\'nın ödeme dönemi hesabıyla belli olur; kuruş farkları oluşabilir.</li>
</ul>

<p>Henüz emekli olmadıysanız bağlanacak ilk aylığın tahmini için <a href="/araclar/emekli-maasi-hesaplama">emekli maaşı hesaplama</a> aracını kullanabilirsiniz.</p>
<p>2024\'ten bu yana her dönemin SSK, Bağ-Kur ve memur emeklisi zam oranları <a href="/oranlar/memur-ve-emekli-zam-oranlari">memur ve emekli zam oranları</a> sayfasındadır.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 55/2 (gelir ve aylıkların Ocak ve Temmuz\'da 6 aylık TÜFE değişimi kadar artırılması); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> ile 506 ve 1479 sayılı kanunlara getirilen ve 5510 geçiş hükümleriyle sürdürülen aylık hesaplama esasları; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5434&amp;MevzuatTur=1&amp;MevzuatTertip=3">5434 sayılı T.C. Emekli Sandığı Kanunu</a> (memur emeklisi aylıklarının memur katsayısına bağlılığı); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 154; 8. Dönem Toplu Sözleşme (Kamu Görevlileri Hakem Kurulu kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Gazete 27.08.2025</a>). En düşük aylık tutarı: 31.07.2026 tarihli Resmî Gazete\'de yayımlanan Bazı Kanun ve Kanun Hükmünde Kararnamelerde Değişiklik Yapılmasına Dair Kanun. Son kontrol tarihi: 22.11.2026.</p>',
    'bes-devlet-katkisi-hesaplama' => '<h2>BES devlet katkısı nasıl hesaplanır?</h2>
<p>Bireysel emeklilik sistemine (BES) kendi adına katkı payı ödeyen katılımcının hesabına, ödediği tutarın belirli bir oranında <strong>devlet katkısı</strong> yatırılır. 1 Ocak 2026\'dan itibaren ödenen katkı payları için oran <strong>%20</strong>\'dir; 2025 yılında oran %30 idi. Devlet katkısı her ödeme için ayrı hesaplanır, ancak bir takvim yılında yatırılabilecek toplam tutar, o yıl uygulanan brüt asgari ücretin yıllık toplamının aynı oranıyla sınırlıdır.</p>
<p>Hesaplayıcı, seçtiğiniz yıl için her ayın oranını ve brüt asgari ücretini parametrelerden okur; katkı payını ay ay işler ve yıllık sınıra ulaşıldığı aydan sonra o yıl için devlet katkısı yatırmaz; sınırı aşan katkı paylarının sonraki yıla devri aşağıda açıklanmıştır.</p>

<h2>Formül</h2>
<p><code>Aylık devlet katkısı = ödenen katkı payı × devlet katkısı oranı</code></p>
<p><code>Yıllık üst sınır = aylık brüt asgari ücret × 12 × devlet katkısı oranı</code></p>
<p>2026 için brüt asgari ücret 33.030 TL olduğundan yıllık üst sınır 33.030 × 12 × %20 = <strong>79.272 TL</strong>\'dir. Bu sınıra ulaşmak için yıl içinde ödenmesi gereken katkı payı 33.030 × 12 = <strong>396.360 TL</strong>, yani her ay ödeme yapan biri için aylık 33.030 TL\'dir. Bu tutarın üzerindeki katkı payları birikime eklenir ve o yıl devlet katkısı doğurmaz. Ancak sözleşme yürürlükte kaldığı sürece sınırı aşan katkı payları <strong>devreden katkı payı</strong> olarak izleyen yılın ilk günü ödenmiş sayılır ve o yılın oranı ve sınırı içinde devlet katkısına konu olur. Sözleşme sona ererse devreden katkı payı için devlet katkısı hesaplanmaz. Asgari ücret veya oran yıl içinde değişirse sınır ay ay toplanarak bulunur.</p>

<h2>Örnek hesaplama</h2>
<ol>
<li><strong>Sınırın altında:</strong> 2026\'da Ocak\'tan Aralık\'a her ay 5.000 TL katkı payı ödeyen katılımcının yıllık katkısı 60.000 TL, devlet katkısı 5.000 × %20 × 12 = <strong>12.000 TL</strong>\'dir. Sınıra ulaşılmadığı için yıl içinde 67.272 TL daha devlet katkısı hakkı kalır.</li>
<li><strong>Sınırın üstünde:</strong> Her ay 40.000 TL ödeyen katılımcı için hesaplanan aylık devlet katkısı 8.000 TL\'dir. Ocak–Eylül döneminde 72.000 TL yatar; Ekim\'de sınıra kalan 7.272 TL yatırılır ve toplam <strong>79.272 TL</strong>\'ye ulaşılır. Kasım ve Aralık ödemeleri için bu yıl devlet katkısı yatmaz; sınır nedeniyle 2026\'da yatmayan tutar 16.728 TL\'dir. Sınırı aşan 83.640 TL katkı payı, sözleşme sürüyorsa 1 Ocak 2027\'de ödenmiş sayılır ve 2027 yılının oranı ve sınırı içinde devlet katkısına konu olur (oran değişmezse yine 16.728 TL). Sözleşme yıl sonundan önce sona ererse bu tutar devretmez.</li>
<li><strong>Yıl ortası başlangıç:</strong> Temmuz\'da sözleşme açıp yıl sonuna kadar 6 ay boyunca aylık 70.000 TL ödeyen katılımcı, ilk 5 ayda 14.000\'er TL (70.000 TL), Aralık\'ta kalan 9.272 TL olmak üzere yine 79.272 TL alır. Sınır yıllık olduğu için yıl ortasında başlayan sözleşmede de oransal olarak azaltılmaz.</li>
</ol>

<h2>Hak ediş kuralları</h2>
<p>Devlet katkısı hesabınıza yatırılır, ancak tamamının size ait olması sistemde kalma süresine ve yaşa bağlıdır. Sistemden ayrılırken devlet katkısı ve getirisinin hak edilen bölümü ödenir, kalan bölüm devlete iade edilir:</p>
<table>
<tr><th>Sistemde kalma süresi</th><th>Hak edilen pay</th></tr>
<tr><td>3 yıldan az</td><td>%0</td></tr>
<tr><td>3 yıl – 6 yıldan az</td><td>%15</td></tr>
<tr><td>6 yıl – 10 yıldan az</td><td>%35</td></tr>
<tr><td>10 yıl ve üzeri (56 yaş doldurulmadan)</td><td>%60</td></tr>
<tr><td>En az 10 yıl ve 56 yaş (emekliliğe hak kazanma), vefat veya maluliyet</td><td>%100</td></tr>
</table>
<p>Bu tablo bilgi amaçlıdır; araç hak ediş hesabı yapmaz. Sözleşmenizdeki güncel hak ediş durumunu emeklilik şirketinizden ya da e-Devlet üzerinden kontrol edin.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Devlet katkısına yalnız katılımcının kendi adına ödediği katkı payı esas alınır. <strong>İşveren katkısı</strong> (işverenin çalışan adına ödediği tutar) devlet katkısı doğurmaz ve bu araçta hesaplanmaz.</li>
<li><strong>Önceki yıldan devreden katkı payı:</strong> Geçmiş yıllarda sınırı aştığı için devlet katkısı alamamış katkı payları 1 Ocak\'ta ödenmiş sayılır ve yıllık sınırı önce onlar kullanır; yıl içinde ödediğiniz katkı paylarına kalan sınır üzerinden devlet katkısı hesaplanır. Araç devreden tutarı, yalnız "Önceki yıldan devreden katkı payı" alanına girerseniz hesaba katar; alan boşsa devreden tutar yok varsayılır.</li>
<li>Yıllık sınır kişi başınadır: birden fazla bireysel emeklilik sözleşmeniz varsa tüm sözleşmelerdeki katkı payları birlikte değerlendirilir.</li>
<li>Devlet katkısı, katkı payının tahsil edildiği tarihi izleyen dönemde hesaba aktarılır; aracın ay ay dökümü ödemenin ait olduğu aya göre gösterir.</li>
<li>Otomatik katılım sistemine (OKS) özgü kurallar bu hesapta yer almaz.</li>
<li>Yıl seçimi, oran ve asgari ücret değerleri yayımlanmış olan yıllarla sınırlıdır.</li>
</ul>

<p>BES birikimi SGK\'dan bağlanan aylıktan ayrıdır; SGK aylığının tahmini için <a href="/araclar/emekli-maasi-hesaplama">emekli maaşı hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4632&amp;MevzuatTur=1&amp;MevzuatTertip=5">4632 sayılı Bireysel Emeklilik Tasarruf ve Yatırım Sistemi Kanunu</a> ek madde 1 (devlet katkısı ve yıllık sınır) ile Bireysel Emeklilik Sisteminde Devlet Katkısı Hakkında Yönetmelik (<a href="https://www.resmigazete.gov.tr/eskiler/2022/12/20221231M5.htm">RG 31.12.2022, 5. mükerrer</a>, sayı 32060; md. 3/1-ğ ve 7 devreden katkı payı, md. 8 limit; hak ediş süreleri). Oranın %30\'dan %20\'ye indirilmesine ilişkin 10811 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/01/20260107.htm">RG 07.01.2026, sayı 33130</a>) 1 Ocak 2026\'dan itibaren uygulanmaktadır. Son kontrol tarihi: 01.12.2026.</p>',
];
