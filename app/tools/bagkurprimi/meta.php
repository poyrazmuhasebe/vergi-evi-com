<?php
declare(strict_types=1);

return [
    'slug' => 'bag-kur-primi-hesaplama',
    'name' => 'Bağ-Kur Primi Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Bağ-Kur primi, sigortalının alt ve üst sınır arasında kendi seçtiği prime esas kazanç üzerinden hesaplanır; zorunlu Bağ-Kur (4/b) ya da isteğe bağlı sigorta primi kalem kalem, 5 puanlık Hazine indirimiyle birlikte dökülür.',
    'content' => <<<'HTML'
<h2>Bağ-Kur primi nasıl hesaplanır?</h2>
<p>Kendi adına ve hesabına bağımsız çalışanlar (şahıs işletmesi sahipleri, şirket ortakları, serbest meslek erbabı, esnaf ve sanatkârlar) 5510 sayılı Kanun'un 4/1-b maddesi kapsamında sigortalıdır ve halk arasında bu sigortalılık Bağ-Kur olarak bilinir. Bağ-Kur primi, sigortalının kendi belirlediği aylık prime esas kazanç üzerinden hesaplanır. Kazanç alt ve üst sınır arasında serbestçe seçilir; kazanç arttıkça prim ve ileride bağlanacak aylık da artar.</p>
<p>Hesap üç adımdır:</p>
<ol>
<li>Prime esas kazanç belirlenir. Alt sınırın altındaki beyan alt sınıra, üst sınırın üzerindeki beyan üst sınıra çekilir.</li>
<li>Kazanç, sigorta kollarının oranlarıyla çarpılır: malullük, yaşlılık ve ölüm (MYÖ) %21, genel sağlık sigortası (GSS) %12,5, kısa vadeli sigorta kolları %2,25. Toplam oran %35,75'tir.</li>
<li>Vadesi geçmiş prim borcu bulunmayan ve primini süresinde ödeyen sigortalının MYÖ priminin 5 puanlık kısmı Hazine tarafından karşılanır. Bu durumda ödenecek oran %30,75'e iner.</li>
</ol>

<h2>Formül</h2>
<ul>
<li><code>Prime esas kazanç = en az taban, en çok tavan</code></li>
<li><code>Toplam prim = Prime esas kazanç × %35,75</code></li>
<li><code>Hazine indirimi = Prime esas kazanç × %5</code></li>
<li><code>Aylık ödenecek = Toplam prim − Hazine indirimi</code></li>
<li><code>Dönem toplamı = Aylık ödenecek × Ay sayısı</code></li>
</ul>
<p>İsteğe bağlı sigortada oran %33'tür (%21 MYÖ, %12 GSS); kısa vadeli sigorta primi ve 5 puanlık indirim yoktur. Araç her kalemi ayrı kuruşa yuvarlar; toplam prim kazanç ile toplam oranın çarpımından bulunur.</p>

<h2>2026 ve 2027 sınırları</h2>
<p>Prime esas kazancın alt sınırı asgari ücretin brüt tutarı, üst sınırı alt sınırın 9 katıdır. 2026 yılında taban 33.030,00 TL, tavan 297.270,00 TL'dir. Bu sınırlar asgari ücret değiştiğinde yeniden belirlenir. 2027 tabanı 42.966,00 TL, tavanı 386.694,00 TL'dir ({{yeniyil:kayit-asgari-ucret-2027}}).</p>
<table>
<thead><tr><th>Kazanç</th><th>Toplam prim (%35,75)</th><th>İndirimli prim (%30,75)</th><th>İsteğe bağlı (%33)</th></tr></thead>
<tbody>
<tr><td>2026 tabanı 33.030,00 TL</td><td>11.808,23 TL</td><td>10.156,73 TL</td><td>10.899,90 TL</td></tr>
<tr><td>2026 tavanı 297.270,00 TL</td><td>106.274,03 TL</td><td>91.410,53 TL</td><td>98.099,10 TL</td></tr>
<tr><td>2027 tabanı 42.966,00 TL</td><td>15.360,35 TL</td><td>13.212,05 TL</td><td>14.178,78 TL</td></tr>
<tr><td>2027 tavanı 386.694,00 TL</td><td>138.243,11 TL</td><td>118.908,41 TL</td><td>127.609,02 TL</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p>Bir şahıs işletmesi sahibi 2026'da taban kazanç (33.030 TL) üzerinden Bağ-Kur sigortalısıdır, prim borcu yoktur ve primlerini süresinde öder.</p>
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
<li>Bağ-Kur primi izleyen ayın sonuna kadar ödenir; geç ödenen prime gecikme cezası ve zammı uygulanır, o ayın indirimi kaybedilir.</li>
<li>Kazanç değişikliği SGK'ya bildirilerek yapılır.</li>
<li>Asgari ücret yıl içinde değişirse taban ve tavan da değişir; araç seçilen dönemin parametrelerini kullanır.</li>
</ul>

<p>Faaliyetinizin vergiden muaf esnaf kapsamında olup olmadığını <a href="/araclar/esnaf-muafiyeti-kontrol">esnaf muafiyeti kontrolü</a> aracıyla inceleyebilirsiniz. Bağ-Kur primindeki %12'lik GSS payından ayrı olarak, yalnız genel sağlık sigortalısı olanların ödediği primi <a href="/araclar/gss-primi-hesaplama">GSS primi hesaplama</a> aracıyla bulabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 4/1-b (sigortalılık), md. 52 (isteğe bağlı sigorta primi %33: %21 MYÖ, %12 GSS), md. 80 ve 82 (prime esas kazanç, alt sınır asgari ücret, üst sınır alt sınırın 9 katı), md. 81/1-a (MYÖ %21), 81/1-c (kısa vadeli sigorta %2,25), 81/1-f (GSS %12,5), 81/1-g (4/b sigortalıların bu oranların toplamı üzerinden prim ödemesi), 81/1-j (MYÖ priminin 5 puanının Hazinece karşılanması). MYÖ ve isteğe bağlı sigorta oranlarındaki 1 puanlık artış 7566 sayılı Kanun ile 1 Ocak 2026'dan itibaren uygulanmaktadır. Oranlar mevzuat.gov.tr'deki güncel kanun metninden, sınırlar 2026 asgari ücretinden alınmıştır; asgari ücretin dayanağı Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>; 2027 için <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>). Son kontrol tarihi: 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => '2026\'da en düşük Bağ-Kur primi ne kadar?', 'a' => 'Taban kazanç 33.030 TL üzerinden toplam prim 11.808,23 TL\'dir (%35,75). Prim borcu yoksa 5 puanlık indirimle aylık 10.156,73 TL ödenir. 2027 tabanı 42.966 TL ile bu tutarlar 15.360,35 TL ve 13.212,05 TL olur.'],
        ['q' => 'Bağ-Kur 5 puan indiriminden kimler yararlanır?', 'a' => 'Zorunlu 4/b sigortalılardan kendi sigortalılığından doğan vadesi geçmiş prim, idari para cezası ve gecikme borcu olmayan ve primini süresinde ödeyenler yararlanır. İsteğe bağlı sigortalılar ve muhtarlar kapsam dışındadır.'],
        ['q' => 'Bağ-Kur prim oranı neden %35,75?', 'a' => '4/b sigortalılar malullük, yaşlılık ve ölüm (%21), kısa vadeli sigorta (%2,25) ve genel sağlık sigortası (%12,5) primlerinin toplamını öder (5510 md. 81/1-g). MYÖ oranı 2026\'da 7566 sayılı Kanun ile %20\'den %21\'e çıkmıştır.'],
        ['q' => 'İsteğe bağlı sigorta primi nasıl hesaplanır?', 'a' => 'Seçilen kazancın %33\'ü ödenir (%21 MYÖ, %12 GSS). 2026\'da en düşük isteğe bağlı prim 33.030 × %33 = 10.899,90 TL\'dir; kısa vadeli sigorta primi ve 5 puanlık indirim yoktur.'],
        ['q' => 'Tavandan Bağ-Kur primi ödemek ne kadar?', 'a' => '2026 tavanı 297.270 TL\'dir. Bu kazanç üzerinden toplam prim 106.274,03 TL, indirimle 91.410,53 TL olur. Tavanı aşan beyan tavana çekilir.'],
    ],
    'settings' => [
        ['bagkur_myo_orani', '21', 'Bağ-Kur (4/b): malullük, yaşlılık ve ölüm prim oranı (%) — 5510 md. 81/1-a', 80],
        ['bagkur_gss_orani', '12.5', 'Bağ-Kur (4/b): genel sağlık sigortası prim oranı (%) — 5510 md. 81/1-f', 81],
        ['bagkur_kisa_vade_orani', '2.25', 'Bağ-Kur (4/b): kısa vadeli sigorta kolları prim oranı (%) — 5510 md. 81/1-c', 82],
        ['bagkur_indirim_puani', '5', 'Bağ-Kur (4/b): Hazinece karşılanan indirim puanı — 5510 md. 81/1-j', 83],
        ['bagkur_istege_orani', '33', 'İsteğe bağlı sigorta: toplam prim oranı (%) — 5510 md. 52', 84],
        ['bagkur_istege_gss_orani', '12', 'İsteğe bağlı sigorta: oranın GSS payı (%) — 5510 md. 52', 85],
    ],
];
