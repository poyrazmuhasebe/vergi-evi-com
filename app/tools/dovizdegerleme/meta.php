<?php
declare(strict_types=1);

return [
    'slug' => 'doviz-degerleme-hesaplama',
    'name' => 'Döviz Değerleme Hesaplama (Dönem Sonu)',
    'category' => 'donem-sonu-ve-degerleme',
    'icon' => 'bank',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Bilanço esasına göre defter tutanlar dönem sonunda yabancı paralarını ve dövizli alacak ve borçlarını değerler; kayıtlı TL değeri ile değerleme kuru arasındaki kur farkı 646 Kambiyo Kârları ya da 656 Kambiyo Zararları hesabına gider.',
    'content' => <<<'HTML'
<h2>Dönem sonu döviz değerlemesi nasıl yapılır?</h2>
<p>Bilanço esasına göre defter tutan işletmeler, dönem sonunda (ve geçici vergi dönemlerinin sonunda) elindeki yabancı paraları ve döviz cinsinden alacak ve borçlarını Vergi Usul Kanunu md. 280'e göre değerler. Yabancı paralar borsa rayiciyle değerlenir; borsada rayiç oluşmamışsa Hazine ve Maliye Bakanlığınca belirlenen kur esas alınır. Yabancı paralarla olan borçlar da aynı esasla değerlenir (VUK md. 285). Değerleme gününde TL karşılığı ile defterdeki kayıtlı değer arasındaki fark kambiyo kârı ya da zararıdır.</p>
<p>Bakanlık, takvim yılı sonu değerlemesinde kullanılacak kurları her yıl Vergi Usul Kanunu Genel Tebliğiyle ilan eder. 31.12.2025 değerlemesi için 590 Sıra No.lu Tebliğ (Resmî Gazete 24.01.2026, sayı 33147) yayımlanmıştır. Tebliğin 3. maddesine göre yıl sonu değerlemesinde <strong>tebliğ ekindeki listede gösterilen kurlar</strong> uygulanır; listede her döviz için tek kur vardır (2025 için TCMB döviz alış kuru, ör. ABD doları 42,8623 TL) ve kasadaki nakit döviz dahil tüm kalemlere bu kur uygulanır. Bakanlıkça kur ilan edilmeyen değerleme günlerinde (ör. geçici vergi dönem sonları) tebliğin 4. maddesi uyarınca Türkiye Cumhuriyet Merkez Bankasının ilan ettiği kurlar esas alınır: <strong>efektif cinsinden yabancı paralar için efektif alış kuru</strong> (efektif alış kuru yoksa döviz alış kuru), <strong>döviz cinsinden yabancı paralar için döviz alış kuru</strong>. Kuru her satıra siz girebilir ya da aşağıdaki "TCMB kurlarını doldur" seçeneğiyle değerleme gününe göre doldurabilirsiniz.</p>

<h2>TCMB kurlarını değerleme gününe göre doldurma</h2>
<p>"TCMB kurlarını değerleme gününe göre doldur" düğmesi, tutarı ya da kayıtlı değeri girilmiş satırların değerleme kurunu Türkiye Cumhuriyet Merkez Bankasının kurlarıyla doldurur. Değerleme günü 31 Aralık ise tebliğ listesindeki tek kur (TCMB döviz alış) kasa dahil tüm satırlara yazılır. Diğer günlerde kasa (efektif) satırında efektif alış kuru (yoksa döviz alış), banka, alacak, borç ve kredi satırlarında döviz alış kuru kullanılır. "Diğer" dövizin kurunu elle girersiniz.</p>
<p>Kullanılan kur, değerleme günü <strong>geçerli</strong> olan kurdur: TCMB kurları her iş günü saat 15.30 civarında ilan edilir ve ertesi gün Resmî Gazete'de yayımlanır; bu yüzden 31 Aralık günü geçerli kur, önceki iş günü (genellikle 30 Aralık) ilan edilen kurdur. Örneğin 590 Sıra No.lu Tebliğdeki 31.12.2025 kurları (ABD doları 42,8623, avro 50,4532) TCMB'nin 30.12.2025 tarihli dosyasıyla aynıdır. Değerleme günü hafta sonu ya da tatile denk gelirse son iş günü ilan edilen kur kullanılır. Kurlar sunucumuzda TCMB'nin tarihli kur dosyasından alınır; alınamazsa satırlara dokunulmaz ve uyarı gösterilir. Bakanlık yıl sonu kurlarını tebliğle ilan ettiğinde tebliğdeki kurları esas alın; tutarsızlık görürseniz kuru elle düzeltebilirsiniz.</p>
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
<p>31.12.2025 değerlemesinde 590 Sıra No.lu Tebliğdeki döviz alış kurları ABD doları için 42,8623 TL, avro için 50,4532 TL'dir. Bir şirketin dövizli hesapları şöyledir:</p>
<table>
<thead><tr><th>Hesap</th><th>Döviz</th><th>Kayıtlı TL</th><th>Değerlenmiş TL</th><th>Kur farkı</th></tr></thead>
<tbody>
<tr><td>102 Bankalar</td><td>20.000 USD</td><td>830.000,00 (41,50)</td><td>857.246,00</td><td>+27.246,00 (646)</td></tr>
<tr><td>120 Alıcılar</td><td>15.000 EUR</td><td>735.000,00</td><td>756.798,00</td><td>+21.798,00 (646)</td></tr>
<tr><td>320 Satıcılar</td><td>30.000 USD</td><td>1.290.000,00</td><td>1.285.869,00</td><td>−4.131,00 (646)</td></tr>
<tr><td>300 Banka Kredileri</td><td>40.000 EUR</td><td>1.880.000,00</td><td>2.018.128,00</td><td>+138.128,00 (656)</td></tr>
</tbody>
</table>
<p>646 Kambiyo Kârları toplamı 27.246 + 21.798 + 4.131 = 53.175,00 TL, 656 Kambiyo Zararları 138.128,00 TL'dir; net etki 84.953,00 TL zarardır. Kayıtlar: 102 Bankalar borç / 646 alacak 27.246,00 TL; 120 Alıcılar borç / 646 alacak 21.798,00 TL; 320 Satıcılar borç / 646 alacak 4.131,00 TL; 656 borç / 300 Banka Kredileri alacak 138.128,00 TL. Satıcılar hesabında kur kayıt kurunun altına indiği için borç azalmış ve kâr doğmuştur.</p>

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
<p>Son kontrol tarihi 24.11.2026. 31.12.2026 değerleme kurları Bakanlıkça 2027 başında ilan edilecektir.</p>
HTML,
    'faq' => [
        ['q' => 'Dönem sonu değerlemesinde hangi kur kullanılır?', 'a' => 'Yıl sonunda Hazine ve Maliye Bakanlığının tebliğ ekinde ilan ettiği kurlar kullanılır (590 Sıra No.lu VUK Genel Tebliği md. 3). Listede her döviz için tek kur vardır ve kasadaki nakit döviz dahil tüm kalemlere uygulanır. Bakanlıkça kur ilan edilmeyen günlerde (ör. geçici vergi dönem sonları) TCMB kurları esas alınır: efektifler için efektif alış kuru, döviz hesapları ile döviz cinsinden alacak ve borçlar için döviz alış kuru (md. 4).'],
        ['q' => 'Döviz borçları satış kuruyla mı değerlenir?', 'a' => 'Hayır. VUK uygulamasında borçlar da Bakanlıkça ilan edilen döviz alış kuruyla değerlenir; tebliğdeki kurlar alacak ve borçların değerlemesinde birlikte kullanılır.'],
        ['q' => 'Değerleme kur farkı için fatura kesilir mi?', 'a' => 'Hayır. Dönem sonu değerlemesinden doğan fark gerçekleşmemiş bir farktır; 646 veya 656 hesaplarına kaydedilir, fatura düzenlenmez ve KDV hesaplanmaz. Fatura, tahsilat veya ödeme anında doğan kur farkı için gündeme gelir.'],
        ['q' => 'Geçici vergi dönemlerinde değerleme yapılır mı?', 'a' => 'Evet. Geçici vergi matrahı dönem sonu bilançosuna göre belirlendiğinden dövizli hesaplar her dönem sonunda değerlenir; bu günler için genellikle TCMB döviz alış kurları kullanılır.'],
        ['q' => 'TCMB kurlarını araca otomatik doldurabilir miyim?', 'a' => 'Evet. Değerleme gününü seçip satırların tutarlarını girdikten sonra "TCMB kurlarını değerleme gününe göre doldur" düğmesine basın. Değerleme günü geçerli (önceki iş günü ilan edilen) TCMB kuru yazılır: 31 Aralık değerlemesinde tebliğdeki gibi tüm satırlara döviz alış; diğer günlerde kasada efektif alış, diğer hesaplarda döviz alış. Kuru sonradan elle değiştirebilirsiniz.'],
        ['q' => '31 Aralık değerlemesinde neden 30 Aralık tarihli TCMB kuru kullanılıyor?', 'a' => 'TCMB kurları ilan edildiği günün 15.30\'unda belirlenir ve izleyen iş günü geçerli olur; Resmî Gazete\'de de o gün yayımlanır. 590 Sıra No.lu VUK Genel Tebliğindeki 31.12.2025 kurları, TCMB\'nin 30.12.2025 dosyasındaki döviz alış kurlarıyla aynıdır (ör. ABD doları 42,8623 TL). Tebliğ listesinde efektif alış kuru yer almaz.'],
        ['q' => 'Değerleme kaydı sonraki dönem başında ters çevrilir mi?', 'a' => 'Hayır. Reeskonttan farklı olarak değerleme kaydı iptal edilmez; değerlenmiş TL tutar hesabın yeni kayıtlı değeri olur ve sonraki değerleme bu tutar üzerinden yapılır.'],
    ],
];
