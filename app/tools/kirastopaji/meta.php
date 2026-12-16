<?php
declare(strict_types=1);

return [
    'slug' => 'kira-stopaji-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Gerçek kişiden işyeri kiralayan şirket, esnaf ya da serbest meslek erbabı brüt kiradan %20 stopaj keser ve kalanı ev sahibine öder. Hesap brütten nete de netten brüte de yapılabilir; aylık tutarın yanında dönem toplamı da yer alır.',
    'content' => <<<'HTML'
<h2>Kira stopajı nasıl hesaplanır?</h2>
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
<p>Netten brüte hesapta sık yapılan hata, net tutara %20 eklemektir. 20.000 TL net kiraya %20 eklenirse 24.000 TL bulunur; oysa doğru brüt kira 20.000 ÷ 0,80 = 25.000 TL'dir. 24.000 TL üzerinden kesilen 4.800 TL stopaj sonrası ev sahibine yalnızca 19.200 TL kalır. Araç tutarları kuruşa yuvarlar ve net kirayı brüt ile stopaj farkı olarak bulur.</p>

<h2>Örnek hesaplama</h2>
<p>Bir limited şirket, gerçek kişiden aylık brüt 25.000 TL'ye ofis kiralıyor.</p>
<table>
<thead><tr><th>Kalem</th><th>Aylık</th><th>12 ay</th></tr></thead>
<tbody>
<tr><td>Brüt kira</td><td>25.000,00 TL</td><td>300.000,00 TL</td></tr>
<tr><td>Stopaj (%20)</td><td>5.000,00 TL</td><td>60.000,00 TL</td></tr>
<tr><td>Kiralayana ödenecek net</td><td>20.000,00 TL</td><td>240.000,00 TL</td></tr>
</tbody>
</table>
<p>Şirket her ay ev sahibine 20.000 TL öder, 5.000 TL stopajı ertesi ayın muhtasar ve prim hizmet beyannamesiyle beyan edip öder. Ev sahibinin başka geliri yoksa yıllık 300.000 TL brüt kira, 2026 için geçerli 400.000 TL'lik beyan sınırının altında kaldığından beyanname vermesi gerekmez; kesilen 60.000 TL stopaj nihai vergi olur. Netten brüte örnek: sözleşmede aylık net 18.000 TL yazıyorsa brüt kira 22.500 TL, stopaj 4.500 TL olur.</p>

<h2>Kiralayan kira gelirini ne zaman beyan eder?</h2>
<p>Stopaja tabi işyeri kira gelirleri, yıllık brüt toplamı GVK md. 103'teki ikinci gelir dilimi tutarını (2026 gelirleri için 400.000 TL) aşmıyorsa beyan edilmez (GVK md. 86/1-c). Sınır brüt kira üzerinden kontrol edilir; ev sahibine ödenen net tutar değil. Sınır aşılırsa gelirin tamamı ertesi yılın Mart ayında yıllık beyannameyle beyan edilir ve yıl içinde kesilen stopaj hesaplanan vergiden düşülür. Konut kirası, stopajsız kira gelirleri veya başka beyana tabi gelirler de varsa birlikte değerlendirme gerekir; bu durumda GİB'in kira geliri rehberini esas alın.</p>
<p>Örnek: Aylık brüt kira 40.000 TL ise yıllık brüt kira 480.000 TL, stopaj 96.000 TL ve ödenen net kira 384.000 TL'dir. Sınır aşıldığından beyan gerekir. Götürü gider yöntemi seçilirse (GVK md. 74) hasılatın %15'i gider sayılır:</p>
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
<li>Kiralayan bir şirketse (kurumlar vergisi mükellefi) stopaj yapılmaz; şirket KDV'li fatura keser. Bu araç gerçek kişiden yapılan kiralamalar içindir.</li>
<li>Stopaj yükümlülüğü kiranın nakden ya da hesaben ödendiği ayda doğar. Peşin ödenen yıllık kirada stopajın tamamı ödeme ayında beyan edilir.</li>
<li>Kira ödemelerinin banka veya PTT aracılığıyla yapılması, belgelendirme açısından önemlidir.</li>
<li>Kira artışlarında yeni brüt tutar üzerinden hesap yeniden yapılmalıdır; artış ayından sonraki aylar için aracı yeni tutarla çalıştırın.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 70: gayrimenkul sermaye iradı sayılan kira gelirleri.</li>
<li>193 sayılı Gelir Vergisi Kanunu md. 94/5-a ve 2009/14592 sayılı Bakanlar Kurulu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2009/02/20090203.htm">Resmî Gazete 03.02.2009, sayı 27130</a>; md. 1/5-a): GVK md. 70'te yazılı mal ve hakların kiralanması karşılığı yapılan ödemelerde %20 tevkifat. Karar sonradan birçok kez değiştirilmiştir; kira ödemelerine ilişkin %20 oranı yürürlüktedir.</li>
<li>193 sayılı Gelir Vergisi Kanunu md. 98: kesilen vergilerin muhtasar beyanname ile beyanı.</li>
</ul>
<p>Kaynak ve kontrol tarihi 22.11.2026: 2009/14592 sayılı Kararın Resmî Gazete metni (md. 1/5-a, %20). 2026'da yayımlanan tevkifat kararları (11344, 11444 ve 11734 sayılı Cumhurbaşkanı Kararları) başka ödeme türlerine ilişkindir.</p>
HTML,
    'faq' => [
        ['q' => 'Kira stopajı oranı kaç?', 'a' => 'Gerçek kişiden kiralanan işyerleri için kira stopajı brüt kiranın %20\'sidir (GVK md. 94/5-a).'],
        ['q' => 'Netten brüte kira nasıl hesaplanır?', 'a' => 'Net kirayı 0,80\'e bölün. Örneğin 20.000 TL net kiranın brütü 25.000 TL, stopajı 5.000 TL\'dir. Net tutara %20 eklemek eksik hesap verir.'],
        ['q' => 'Konut kirasında stopaj kesilir mi?', 'a' => 'Kiracı gerçek kişiyse kesilmez. Kiracı şirket gibi bir vergi sorumlusuysa, örneğin çalışanına lojman kiralıyorsa, konut kirasında da stopaj yapılır.'],
        ['q' => 'Kira stopajını kim öder?', 'a' => 'Stopajı kiracı keser ve muhtasar beyanname ile vergi dairesine öder. Vergi kiralayan adına ödenir; beyan sınırı aşıldığında kiralayan yıllık beyannamesinde bu tutarı hesaplanan vergiden mahsup eder.'],
        ['q' => 'İşyeri kira gelirimi beyan etmem gerekir mi?', 'a' => 'Stopaja tabi işyeri kira gelirinizin yıllık brüt toplamı 2026 gelirleri için 400.000 TL\'yi aşmıyorsa ve beyan edilmesi gereken başka geliriniz yoksa beyan gerekmez; kesilen stopaj nihai vergi olur. Sınır aşılırsa gelirin tamamı beyan edilir ve stopaj mahsup edilir.'],
        ['q' => 'Kiralayan şirketse stopaj olur mu?', 'a' => 'Hayır. Kiralayan kurumlar vergisi mükellefiyse stopaj yapılmaz; kira bedeli için KDV\'li fatura düzenlenir.'],
    ],
    'settings' => [],
];
