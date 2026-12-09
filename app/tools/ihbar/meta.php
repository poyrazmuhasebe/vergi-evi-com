<?php
declare(strict_types=1);

return [
    'slug' => 'ihbar-tazminati-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Belirsiz süreli iş sözleşmesini bildirim süresine uymadan bitiren taraf, bu sürenin ücreti kadar ihbar tazminatı öder; süre hizmet süresine göre belirlenir ve tazminattan gelir vergisi ile damga vergisi kesilir.',
    'content' => <<<'HTML'
<h2>İhbar tazminatı nasıl hesaplanır?</h2>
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
<p>01.02.2024'te işe başlayan ve 31.10.2026'da bildirimsiz olarak işten çıkarılan bir çalışanın brüt ücreti 40.000 TL, düzenli ek ödemeleri aylık 2.000 TL olsun. Ocak–Ekim bordrolarından oluşan kümülatif gelir vergisi matrahı 340.000 TL'dir.</p>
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

<p>Fesih türünün SGK'ya hangi kodla bildirildiği <a href="/araclar/sgk-isten-cikis-kodlari">SGK işten çıkış kodları</a> listesinde yazılı. Kıdem ve ihbar tazminatı, kullanılmamış izin ücreti ve son ay maaşı ise <a href="/araclar/isten-cikis-hesaplama">işten çıkış hesaplama</a> sayfasında tek hesapta çıkar.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 17 (süreli fesih ve bildirim süreleri), md. 24 ve 25 (haklı nedenle fesih), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">Gelir Vergisi Kanunu</a> md. 61 ve 103 (ücret ve tarife), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>'na ekli (1) sayılı tablo. 2026 gelir vergisi tarifesi, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">31.12.2025 tarihli ve 33124 (5. Mükerrer) sayılı Resmî Gazete</a>'de yayımlanan 332 Seri No.lu Gelir Vergisi Genel Tebliği ile belirlenmiştir. Ücret makbuzlarında damga vergisi oranı binde 7,59'dur (488 sayılı Kanun'a ekli (1) sayılı tablo, IV/1-b). Kaynak ve kontrol tarihi 22.11.2026: KPMG Türkiye 2026 gelir vergisi dilimleri bülteni ve damga vergisi oranları tablosu, mevzuat.gov.tr'deki 4857 sayılı Kanun metni.</p>
HTML,
    'faq' => [
        ['q' => 'İhbar tazminatından hangi kesintiler yapılır?', 'a' => 'Gelir vergisi (kümülatif matraha göre ücret tarifesinden) ve binde 7,59 damga vergisi kesilir. İhbar tazminatı SGK primine ve işsizlik sigortası primine tabi değildir.'],
        ['q' => 'İhbar tazminatında tavan var mı?', 'a' => 'Hayır. Kıdem tazminatındaki tavan ihbar tazminatına uygulanmaz; hesap işçinin gerçek giydirilmiş ücretiyle yapılır.'],
        ['q' => 'İstifa eden işçi ihbar tazminatı alır mı?', 'a' => 'Kural olarak hayır. Bildirim süresine uymadan istifa eden işçi, ihbar tazminatını işverene ödemekle yükümlü olur. Haklı nedenle (md. 24) fesihte ise iki taraf için de ihbar tazminatı doğmaz.'],
        ['q' => 'Bildirim süresi sözleşmeyle değiştirilebilir mi?', 'a' => 'Kanundaki 2, 4, 6 ve 8 haftalık süreler asgaridir. İş sözleşmesi veya toplu iş sözleşmesiyle artırılabilir, ancak azaltılamaz.'],
        ['q' => 'Hizmet süresi tam 1,5 yıl olan işçinin bildirim süresi kaç haftadır?', 'a' => 'Kanun metni 1,5 yıl sınırında hem 4 hem 6 haftalık okumaya elverişlidir; araç 6 hafta uygular, 4 hafta da savunulabilir. Tam 6 ayda 4 hafta, tam 3 yılda 6 hafta, 3 yılı bir gün bile aşan sürede 8 hafta uygulanır. Sözleşmede daha uzun bir süre varsa gelişmiş ayarlardan hafta olarak girebilirsiniz.'],
        ['q' => 'Kümülatif gelir vergisi matrahını nereden bulurum?', 'a' => 'Çıkış ayı dahil son bordronuzdaki "kümülatif vergi matrahı" satırında yer alır. Bilinmiyorsa alanı boş bırakabilirsiniz; bu durumda hesap yılın ilk ödemesi gibi yapılır ve vergi düşük görünebilir.'],
        ['q' => 'İhbar süreleri kaç haftadır?', 'a' => '4857 sayılı İş Kanunu md. 17\'ye göre işi 6 aydan az sürmüş işçi için 2 hafta, 6 ay ile 1,5 yıl arası için 4 hafta, 1,5 ile 3 yıl arası için 6 hafta, 3 yıldan fazla için 8 haftadır. Süreler sözleşmeyle artırılabilir.'],
        ['q' => 'İhbar ve kıdem tazminatı birlikte alınabilir mi?', 'a' => 'Evet. İşveren bildirim süresine uymadan sözleşmeyi feshederse ihbar tazminatı, işçi kıdem şartlarını da sağlıyorsa (en az bir yıl çalışma ve kanuni fesih nedeni) ayrıca kıdem tazminatı ödenir.'],
    ],
    'settings' => [],
];
