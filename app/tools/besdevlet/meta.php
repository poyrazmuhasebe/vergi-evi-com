<?php
declare(strict_types=1);

return [
    'slug' => 'bes-devlet-katkisi-hesaplama',
    'name' => 'BES Devlet Katkısı Hesaplama',
    'menu_label' => 'BES Devlet Katkısı',
    'short_desc' => 'Bireysel emeklilikte ödenen katkı payından yıllık devlet katkısını bulur; asgari ücrete bağlı üst sınırı ve devreden tutarı ay ay gösterir.',
    'keywords' => 'bes, bireysel emeklilik, devlet katkısı, devlet desteği, %20 devlet katkısı, bes hak ediş, bes üst sınır, emeklilik katkısı',
    'category' => 'bordro-sgk-tazminat',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'BES\'e ödediğiniz katkı payının belli bir oranı devlet katkısı olarak hesaba yatar; bir yılda yatabilecek toplam ise asgari ücrete bağlı bir üst sınırla sınırlıdır ve ay ay izlenir.',
    'content' => <<<'HTML'
<h2>BES devlet katkısı nasıl hesaplanır?</h2>
<p>Bireysel emeklilik sistemine (BES) kendi adına katkı payı ödeyen katılımcının hesabına, ödediği tutarın belirli bir oranında <strong>devlet katkısı</strong> yatırılır. 1 Ocak 2026'dan itibaren ödenen katkı payları için oran <strong>%20</strong>'dir; 2025 yılında oran %30 idi. Devlet katkısı her ödeme için ayrı hesaplanır, ancak bir takvim yılında yatırılabilecek toplam tutar, o yıl uygulanan brüt asgari ücretin yıllık toplamının aynı oranıyla sınırlıdır.</p>
<p>Araç seçtiğiniz yılın her ayı için oranı ve brüt asgari ücreti parametrelerden okur, katkı payını ay ay işler ve yıllık sınıra ulaşılan aydan sonra o yıl devlet katkısı yatırmaz; sınırı aşan payların sonraki yıla devri aşağıdadır.</p>

<h2>Formül</h2>
<p><code>Aylık devlet katkısı = ödenen katkı payı × devlet katkısı oranı</code></p>
<p><code>Yıllık üst sınır = aylık brüt asgari ücret × 12 × devlet katkısı oranı</code></p>
<p>2026 için brüt asgari ücret 33.030 TL olduğundan yıllık üst sınır 33.030 × 12 × %20 = <strong>79.272 TL</strong>'dir. Bu sınıra ulaşmak için yıl içinde ödenmesi gereken katkı payı 33.030 × 12 = <strong>396.360 TL</strong>, yani her ay ödeme yapan biri için aylık 33.030 TL'dir. Bu tutarın üzerindeki katkı payları birikime eklenir ve o yıl devlet katkısı doğurmaz. Ancak sözleşme yürürlükte kaldığı sürece sınırı aşan katkı payları <strong>devreden katkı payı</strong> olarak izleyen yılın ilk günü ödenmiş sayılır ve o yılın oranı ve sınırı içinde devlet katkısına konu olur. Sözleşme sona ererse devreden katkı payı için devlet katkısı hesaplanmaz. Asgari ücret veya oran yıl içinde değişirse sınır ay ay toplanarak bulunur.</p>
<p>2027'de brüt asgari ücret 42.966 TL'dir ({{yeniyil:kayit-asgari-ucret-2027}}). Oran %20 kalırsa yıllık devlet katkısı sınırı 103.118,40 TL'ye, bu sınıra ulaştıran katkı payı 515.592 TL'ye yükselir.</p>

<h2>Örnek hesaplama</h2>
<ol>
<li><strong>Sınırın altında:</strong> 2026'da Ocak'tan Aralık'a her ay 5.000 TL katkı payı ödeyen katılımcının yıllık katkısı 60.000 TL, devlet katkısı 5.000 × %20 × 12 = <strong>12.000 TL</strong>'dir. Sınıra ulaşılmadığı için yıl içinde 67.272 TL daha devlet katkısı hakkı kalır.</li>
<li><strong>Sınırın üstünde:</strong> Her ay 40.000 TL ödeyen katılımcı için hesaplanan aylık devlet katkısı 8.000 TL'dir. Ocak–Eylül döneminde 72.000 TL yatar; Ekim'de sınıra kalan 7.272 TL yatırılır ve toplam <strong>79.272 TL</strong>'ye ulaşılır. Kasım ve Aralık ödemeleri için bu yıl devlet katkısı yatmaz; sınır nedeniyle 2026'da yatmayan tutar 16.728 TL'dir. Sınırı aşan 83.640 TL katkı payı, sözleşme sürüyorsa 1 Ocak 2027'de ödenmiş sayılır ve 2027 yılının oranı ve sınırı içinde devlet katkısına konu olur (oran değişmezse yine 16.728 TL). Sözleşme yıl sonundan önce sona ererse bu tutar devretmez.</li>
<li><strong>Yıl ortası başlangıç:</strong> Temmuz'da sözleşme açıp yıl sonuna kadar 6 ay boyunca aylık 70.000 TL ödeyen katılımcı, ilk 5 ayda 14.000'er TL (70.000 TL), Aralık'ta kalan 9.272 TL olmak üzere yine 79.272 TL alır. Sınır yıllıktır; yıl ortasında başlayan sözleşmede azaltılmaz.</li>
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
<p>Tablo bilgi amaçlıdır; araç hak ediş hesaplamaz. Güncel durumunuzu emeklilik şirketinizden ya da e-Devlet'ten kontrol edin.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Devlet katkısına yalnız katılımcının kendi adına ödediği katkı payı esas alınır. <strong>İşveren katkısı</strong> (işverenin çalışan adına ödediği tutar) devlet katkısı doğurmaz ve bu araçta hesaplanmaz.</li>
<li><strong>Önceki yıldan devreden katkı payı:</strong> Geçmiş yıllarda sınırı aştığı için devlet katkısı alamamış katkı payları 1 Ocak'ta ödenmiş sayılır ve yıllık sınırı önce onlar kullanır; yıl içinde ödediğiniz katkı paylarına kalan sınır üzerinden devlet katkısı hesaplanır. Araç devreden tutarı, yalnız "Önceki yıldan devreden katkı payı" alanına girerseniz hesaba katar; alan boşsa devreden tutar yok varsayılır.</li>
<li>Yıllık sınır kişi başınadır: birden fazla bireysel emeklilik sözleşmeniz varsa tüm sözleşmelerdeki katkı payları birlikte değerlendirilir.</li>
<li>Devlet katkısı, katkı payının tahsil edildiği tarihi izleyen dönemde hesaba aktarılır; aracın ay ay dökümü ödemenin ait olduğu aya göre gösterir.</li>
<li>Otomatik katılım sistemine (OKS) özgü kurallar bu hesapta yer almaz.</li>
<li>Yıl seçimi, oran ve asgari ücret değerleri yayımlanmış olan yıllarla sınırlıdır.</li>
</ul>

<p>BES birikimi SGK'dan bağlanan aylıktan ayrıdır; SGK aylığının tahmini için <a href="/araclar/emekli-maasi-hesaplama">emekli maaşı hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4632&amp;MevzuatTur=1&amp;MevzuatTertip=5">4632 sayılı Bireysel Emeklilik Tasarruf ve Yatırım Sistemi Kanunu</a> ek madde 1 (devlet katkısı ve yıllık sınır) ile Bireysel Emeklilik Sisteminde Devlet Katkısı Hakkında Yönetmelik (<a href="https://www.resmigazete.gov.tr/eskiler/2022/12/20221231M5.htm">RG 31.12.2022, 5. mükerrer</a>, sayı 32060; md. 3/1-ğ ve 7 devreden katkı payı, md. 8 limit; hak ediş süreleri). Oranın %30'dan %20'ye indirilmesine ilişkin 10811 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/01/20260107.htm">RG 07.01.2026, sayı 33130</a>) 1 Ocak 2026'dan itibaren uygulanmaktadır. Son kontrol tarihi: 01.12.2026.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında alınabilecek en yüksek devlet katkısı ne kadar?', 'a' => 'Brüt asgari ücret 33.030 TL ve oran %20 olduğundan yıllık üst sınır 33.030 × 12 × %20 = 79.272 TL\'dir. Bu tutara yıl içinde toplam 396.360 TL katkı payı ödeyerek ulaşılır. 2027\'de oran değişmezse sınır 103.118,40 TL olur.'],
        ['q' => 'Sınırı aşan katkı payı ne olur?', 'a' => 'Birikiminize eklenir ve fonlarda değerlendirilir; o yıl için devlet katkısı yatmaz. Sözleşmeniz sürüyorsa sınırı aşan katkı payları izleyen yılın ilk günü ödenmiş sayılır ve o yılın oranı ve sınırı içinde devlet katkısına konu olur. Sözleşme sona ererse devreden tutar için devlet katkısı hesaplanmaz.'],
        ['q' => 'İşverenimin ödediği katkı payına devlet katkısı verilir mi?', 'a' => 'Hayır. Devlet katkısı yalnız katılımcının kendi ödediği katkı payı üzerinden hesaplanır; işveren katkısı bu hesaba girmez.'],
        ['q' => 'Yıl ortasında başlayan sözleşmede sınır düşer mi?', 'a' => 'Hayır. Sınır takvim yılı için belirlenir; Temmuz\'da başlayan bir sözleşmede de aynı yıllık tutara kadar devlet katkısı alınabilir.'],
        ['q' => 'Sistemden erken ayrılırsam devlet katkısı ne olur?', 'a' => '3 yıldan önce ayrılan katılımcı devlet katkısından pay alamaz. 3 yılda %15, 6 yılda %35, 10 yılda %60 hak edilir; 10 yıl ve 56 yaş şartları birlikte sağlandığında, vefat veya maluliyette tamamı ödenir.'],
    ],
    'settings' => [
        ['bes_devlet_katki_orani', '20', 'BES devlet katkısı oranı (%, katılımcı katkı payı üzerinden; 4632 s.K. ek md. 1)', 90],
    ],
];
