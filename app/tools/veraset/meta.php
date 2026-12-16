<?php
declare(strict_types=1);

return [
    'slug' => 'veraset-ve-intikal-vergisi-hesaplama',
    'name' => 'Veraset ve İntikal Vergisi Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'users',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Veraset ve intikal vergisini mirası ya da bağışı alan kişi öder ve her mirasçı kendi hissesi için ayrı hesap yapar. 2026\'da eş ve çocuklara 2.907.136 TL, bağışta 66.935 TL istisna düşüldükten sonra artan oranlı tarife uygulanır; vergi 6 taksitte ödenebilir.',
    'content' => <<<'HTML'
<h2>Veraset ve intikal vergisi nasıl hesaplanır?</h2>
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
<tr><td>55.000.000 TL'yi aşan kısım</td><td>%10</td><td>%30</td></tr>
</tbody>
</table>
<p>Ana, baba, eş ve çocuklardan yapılan ivazsız intikallerde ivazsız tarifenin oranları <strong>yarısı</strong> uygulanarak hesaplanır (%5, %7,5, %10, %12,5, %15). Bu indirim evlatlıktan evlat edinene yapılan bağışlarda uygulanmaz ve veraset tarifesine ayrıca bir indirim yoktur. 7582 sayılı Kanunla eklenen hükme göre, Türkiye'ye yerleşen ve Gelir Vergisi Kanununun mükerrer 20/D maddesindeki yurt dışı kazanç istisnasından yararlanan kişinin (miras bırakanın) 20 yıllık istisna süresi içinde ölümü hâlinde, bu kişiden veraset yoluyla gerçekleşen intikallerde oran tek ve %1 olarak uygulanır. Belirleyici olan mirasçının değil, ölen kişinin istisna kapsamında olmasıdır.</p>

<h2>Örnek hesaplamalar</h2>
<ol>
<li><strong>Çocuğa miras:</strong> Hissenize 12.000.000 TL düşüyorsa matrah 12.000.000 − 2.907.136 = 9.092.864 TL'dir. Vergi: 3.000.000 × %1 = 30.000 TL ve 6.092.864 × %3 = 182.785,92 TL, toplam <strong>212.785,92 TL</strong>. Altı taksitte her biri 35.464,32 TL ödenir.</li>
<li><strong>Füruğ yokken eşe miras:</strong> 8.000.000 TL hissede matrah 8.000.000 − 5.817.845 = 2.182.155 TL, vergi %1 ile <strong>21.821,55 TL</strong>'dir.</li>
<li><strong>Babadan çocuğa bağış:</strong> 5.000.000 TL bağışta matrah 5.000.000 − 66.935 = 4.933.065 TL'dir. Yarı oranlarla 3.000.000 × %5 = 150.000 TL ve 1.933.065 × %7,5 = 144.979,88 TL, toplam <strong>294.979,88 TL</strong>. Aynı bağış bir arkadaştan gelseydi tam oranlarla vergi 589.959,75 TL olurdu.</li>
</ol>

<h2>Beyan ve ödeme süreleri</h2>
<ul>
<li>Ölüm Türkiye'de gerçekleşmiş ve mirasçılar Türkiye'de ise beyanname ölüm tarihini izleyen <strong>4 ay</strong> içinde verilir; yurt dışında bulunan mirasçılar için süre 6 aydır, ölüm yurt dışında ise 4, 6 veya 8 aydır (md. 9).</li>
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
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7338&amp;MevzuatTur=1&amp;MevzuatTertip=3">7338 sayılı Veraset ve İntikal Vergisi Kanunu</a> md. 4, 9, 10, 12, 16 ve 19 (7582 sayılı Kanunla değişik); Veraset ve İntikal Vergisi Kanunu Genel Tebliği (Seri No: 57), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, 33124</a> (5. mükerrer). Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Annemden kalan mirasta ne kadar vergi öderim?', 'a' => 'Çocuk olarak hissenize düşen değerin 2.907.136 TL\'si istisnadır; aşan kısma %1\'den başlayan veraset tarifesi uygulanır. 4.000.000 TL hisse için matrah 1.092.864 TL, vergi 10.928,64 TL\'dir.'],
        ['q' => 'Miras istisnası mirasçı başına mı uygulanır?', 'a' => 'Evet. İstisna, füruğ ve eşten her birine isabet eden miras hissesine ayrı ayrı uygulanır. Üç çocuklu bir ailede her çocuk kendi hissesinden 2.907.136 TL düşer.'],
        ['q' => 'Babamın bana para göndermesi bağış sayılır mı?', 'a' => 'Karşılıksız para veya mal aktarımı ivazsız intikaldir. 2026\'da 66.935 TL\'yi aşan kısım vergiye tabidir; anne, baba, eş ve çocuktan gelen bağışlarda ivazsız tarifenin oranları yarı uygulanır. Beyanname bağışı izleyen 1 ay içinde verilir.'],
        ['q' => 'Veraset ve intikal vergisi taksitle ödenebilir mi?', 'a' => 'Evet. Vergi tahakkuktan itibaren 3 yılda, her yıl Mayıs ve Kasım aylarında olmak üzere 6 eşit taksitte ödenir. Taşınmazı satmak için ise ona isabet eden verginin tamamının ödenmesi gerekir.'],
        ['q' => 'Kardeşimden kalan mirasta istisna var mı?', 'a' => 'Hayır. Miras istisnası yalnız füruğ (çocuk, torun, evlatlık) ve eş için tanınmıştır. Kardeşe kalan 2.000.000 TL\'lik hissede vergi 2.000.000 × %1 = 20.000 TL\'dir.'],
    ],
    'settings' => [
        ['veraset_istisna_fer', '2907136', 'Veraset istisnası – füruğ ve eşten her birinin miras hissesi (TL; 7338 s.K. md. 4/b, VİV GT Seri No: 57)', 100],
        ['veraset_istisna_es', '5817845', 'Veraset istisnası – füruğ yokken eşin miras hissesi (TL; md. 4/b)', 101],
        ['veraset_istisna_ivazsiz', '66935', 'İvazsız intikal istisnası (TL; md. 4/d)', 102],
        ['veraset_tarife', '[[3000000,1,10],[7000000,3,15],[15000000,5,20],[30000000,7,25],[null,10,30]]', 'VİV tarifesi md. 16 (JSON: [[dilim genişliği TL, veraset %, ivazsız %], …, [null, %, %]])', 103],
        ['veraset_sabit_oran', '1', 'Veraset: muris GVK mük. 20/D istisnasından yararlanıyorsa uygulanan sabit oran (%, VİVK md. 16)', 103],
        ['veraset_taksit_sayisi', '6', 'Veraset ve intikal vergisi taksit sayısı (md. 19: 3 yılda Mayıs ve Kasım)', 104],
    ],
];
