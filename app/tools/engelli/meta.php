<?php
declare(strict_types=1);

return [
    'slug' => 'engellilik-indirimi-hesaplama',
    'name' => 'Engellilik İndirimi Hesaplama',
    'menu_label' => 'Engellilik İndirimi',
    'short_desc' => 'Engellilik indiriminin (GVK 31) 1., 2. ya da 3. derecede maaşın gelir vergisini ayda ve yılda azalttığı tutar.',
    'keywords' => 'engelli indirimi, engellilik indirimi, özürlü indirimi, sakatlık indirimi, engelli maaş vergisi, engelli vergi indirimi, 1. derece, 2. derece, 3. derece, gvk 31',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Engellilik indirimi vergiden değil matrahtan düşülür; bu yüzden sağladığı avantaj ücretin bulunduğu dilime göre değişir. GVK md. 31 indiriminin etkisi asgari ücret istisnası ve kümülatif dilimlerle birlikte ay ay izlenir.',
    'content' => <<<'HTML'
<h2>Engellilik indirimi nedir?</h2>
<p>Gelir Vergisi Kanunu'nun 31. maddesine göre çalışma gücünün en az %40'ını kaybetmiş ücretliler, engellilik derecelerine göre belirlenen aylık bir tutarı gelir vergisi matrahından indirir. İndirim vergiden değil <strong>matrahtan</strong> düşülür; bu yüzden sağladığı vergi avantajı, ücretin bulunduğu vergi dilimine göre değişir. Tutarlar her yıl yeniden değerleme oranında güncellenir; 2026 tutarları 332 Seri No.lu Gelir Vergisi Genel Tebliği ile ilan edilmiştir.</p>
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
<p><code>Avantaj = GV(matrah) − GV(matrah − indirim)</code>. Matrah %15 dilimindeyken aylık avantaj indirim tutarının %15'idir: 1. derecede 12.000 × %15 = 1.800 TL, 2. derecede 1.050 TL, 3. derecede 450 TL. Kümülatif matrah üst dilimlere geçtikçe avantaj da artar.</p>

<h2>Örnek hesaplama</h2>
<p>Ocak–Aralık boyunca aylık 50.000 TL brüt ücret alan, 1. derece engelli bir çalışan için (2026 parametreleri): SGK işçi payı 7.000 TL, işsizlik payı 500 TL, aylık GV matrahı 42.500 TL'dir. İndirimden sonra matrah 30.500 TL'ye iner.</p>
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
<p>Ocak–Nisan döneminde iki senaryo da %15 dilimindedir ve fark her ay 1.800 TL'dir. İndirimsiz matrah Mayıs'ta 190.000 TL'yi aşıp %20 dilimine girer; indirimli matrah ise bu sınırı ancak Temmuz'da aşar. Yıllık toplam matrah indirimsiz 510.000 TL, indirimli 366.000 TL'dir; yıllık vergi avantajı 36.500 TL, aylık ortalaması 3.041,67 TL olur.</p>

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
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 31 (engellilik indirimi), md. 23/18 (asgari ücret istisnası), md. 103 (tarife); 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>, sayı 33124; 2026 tutarları). Son kontrol tarihi: 01.12.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Engellilik indirimi vergiden mi düşülür, matrahtan mı?', 'a' => 'Matrahtan düşülür. 1. derece için 12.000 TL\'lik indirim, %15 dilimindeki bir çalışanın vergisini 1.800 TL, %20 dilimindekinin 2.400 TL, %27 dilimindekinin 3.240 TL azaltır.'],
        ['q' => 'Asgari ücretli bir engelli çalışan indirimden yararlanır mı?', 'a' => 'Hak sahibidir, ancak asgari ücretin vergisi asgari ücret istisnasıyla zaten sıfırlandığından ödenecek vergide ek bir azalma olmaz. Avantaj, ücret asgari ücretin belirgin biçimde üzerine çıktığında oluşur.'],
        ['q' => 'Matrahım indirim tutarından düşükse kalan kısım sonraki aya devreder mi?', 'a' => 'Hayır. İndirim o ayın matrahı kadar uygulanır, matrah sıfırın altına düşmez ve kullanılamayan kısım sonraki aylara aktarılmaz.'],
        ['q' => 'Rapor yıl ortasında alındıysa ne olur?', 'a' => 'İndirim, belgelerin işverene ulaştığı aydan itibaren uygulanır. Araçta "İndirimin başladığı ay" alanını bu aya göre seçin; önceki aylarda iki senaryo aynı kalır.'],
        ['q' => 'Serbest meslek erbabı bu indirimi nasıl kullanır?', 'a' => 'Yıllık gelir vergisi beyannamesinde, aylık tutarın 12 katını beyan edilen kazançtan indirerek kullanır. Bu araç bordrodaki aylık uygulamayı gösterir.'],
    ],
    'settings' => [
        ['engelli_indirim_tutarlari', '{"1":12000,"2":7000,"3":3000}', 'Engellilik indirimi aylık tutarları (JSON, TL; derece => tutar; GVK 31, 332 Seri No. GVGT)', 40],
    ],
];
