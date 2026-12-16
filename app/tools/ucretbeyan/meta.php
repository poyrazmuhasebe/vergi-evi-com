<?php
declare(strict_types=1);

return [
    'slug' => 'ucret-geliri-beyan-kontrolu',
    'name' => 'Ücret Geliri Beyan Kontrolü',
    'menu_label' => 'Ücret Beyan Kontrolü',
    'short_desc' => 'Birden fazla işverenden ücret aldıysanız GVK 86/1-b sınırlarına göre yıllık beyanname vermeniz gerekir mi?',
    'keywords' => 'ücret beyannamesi, iki işveren, birden fazla işveren, ikinci işveren, maaş beyanı, yıllık gelir vergisi beyannamesi, beyan sınırı, gvk 86',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'briefcase',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Ücret kural olarak işverenin her ay kestiği vergiyle vergilenir ve ayrıca beyan edilmez; birden fazla işverenden ücret alınınca bu kuralın sınırları devreye girer. Beyan gerekiyorsa ödenecek tahmini ek vergi de aynı ekranda.',
    'content' => <<<'HTML'
<h2>Ücret geliri ne zaman beyan edilir?</h2>
<p>Ücretler kural olarak işveren tarafından her ay kesinti (tevkifat) yoluyla vergilendirilir ve ücretli ayrıca beyanname vermez. 193 sayılı Gelir Vergisi Kanunu'nun (GVK) 86. maddesinin birinci fıkrasının (b) bendi bu kuralın sınırlarını çizer. Tamamı kesinti yoluyla vergilendirilmiş ücretlerde yıllık beyanname şu durumlarda gerekir:</p>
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
<p>Son kontrol tarihi 01.12.2026.</p>
HTML,
    'faq' => [
        ['q' => 'İki işverenden maaş alan beyanname verir mi?', 'a' => 'Birinci işveren dışındaki işverenden alınan ücretlerin yıllık matrahı 2026 için 400.000 TL\'yi aşarsa ya da tüm ücretlerin toplamı 5.300.000 TL\'yi aşarsa beyanname verilir. İki sınır da aşılmıyorsa işverenlerin kestiği vergi nihai vergidir.'],
        ['q' => 'Yıl içinde iş değiştirdim, beyanname vermem gerekir mi?', 'a' => 'Yıl içinde işveren değiştirmek de birden fazla işverenden ücret almak sayılır. Yeni ve eski işverenden alınan ücretlerden en yükseğini birinci seçin; diğerlerinin toplam matrahı 400.000 TL\'yi (2026) aşıyorsa beyan gerekir. Kamuda kurumlar arası nakil tek işveren sayılabilir.'],
        ['q' => 'Sınır brüt ücrete mi, matraha mı göre kontrol edilir?', 'a' => 'Vergi matrahına göre. Brüt ücretten SGK ve işsizlik sigortası işçi payı ile varsa engellilik indirimi düşülmüş tutar sınırla karşılaştırılır. Bordrodaki gelir vergisi matrahının yıllık toplamını kullanabilirsiniz.'],
        ['q' => 'Tek işverenden yüksek maaş alan beyanname verir mi?', 'a' => 'Evet, tek işverenden alınan ücretin yıllık matrahı tarifenin dördüncü gelir dilimindeki tutarı (2026 için 5.300.000 TL) aşarsa yıllık beyanname verilir ve yıl içinde kesilen vergiler mahsup edilir.'],
        ['q' => 'Asgari ücret istisnası beyannamede nasıl dikkate alınır?', 'a' => '319 Seri No.lu Gelir Vergisi Genel Tebliğine (md. 9/1) ve GİB rehberine göre beyannamede istisna ayrıca uygulanmaz; ücret toplamı üzerinden hesaplanan vergiden yıl içinde istisna öncesi hesaplanan vergiler mahsup edilir. Bu yüzden araçta her işveren için bordrodaki istisna öncesi hesaplanan gelir vergisi girilir.'],
    ],
    'settings' => [],
];
