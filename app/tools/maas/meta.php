<?php
declare(strict_types=1);

return [
    'slug' => 'maas-hesaplama',
    'name' => 'Brütten Nete Maaş Hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Aynı brüt ücretle net maaş yılın ikinci yarısında genellikle azalır, çünkü gelir vergisi yıl başından biriken matraha göre hesaplanır. Bu yüzden SGK ve vergi kesintileri tek ay için değil 12 ay için izlenir; işveren maliyeti teşvikli ve teşviksiz ayrıca verilir.',
    'content' => <<<'HTML'
<h2>Brütten nete maaş nasıl hesaplanır?</h2>
<p>Net ücret, iş sözleşmesindeki brüt ücretten yasal kesintiler düşülerek bulunur. Gelir vergisi yıl başından biriken (kümülatif) matraha göre hesaplandığı için aynı brüt ücretle net maaş yılın ikinci yarısında genellikle azalır; bu yüzden Ocak–Aralık 12 ayın bordrosu birlikte gösterilir.</p>
<table>
<thead><tr><th>Bordro kalemi</th><th>Nasıl bulunur?</th></tr></thead>
<tbody>
<tr><td>SGK primi işçi payı</td><td>SGK matrahının %14'ü. Matrah brüt ücrettir; ancak SGK tavanını (brüt asgari ücretin 9 katı) aşan kısım prime tabi değildir.</td></tr>
<tr><td>İşsizlik sigortası işçi payı</td><td>SGK matrahının %1'i.</td></tr>
<tr><td>Gelir vergisi matrahı</td><td>Brüt ücret − SGK işçi payı − işsizlik işçi payı.</td></tr>
<tr><td>Hesaplanan gelir vergisi</td><td>Ücret gelirleri tarifesi kümülatif matraha uygulanır; o ayın vergisi, tarifenin (önceki kümülatif + bu ay) ile önceki kümülatif üzerindeki farkıdır.</td></tr>
<tr><td>Asgari ücret istisnası</td><td>Asgari ücretin o aya düşen gelir vergisi ve damga vergisi kadar tutar, her çalışanın vergisinden düşülür.</td></tr>
<tr><td>Damga vergisi</td><td>Brüt ücretin binde 7,59'u; asgari ücretin damga vergisi kadarı istisnadır.</td></tr>
</tbody>
</table>

<h2>Net ücret ve işveren maliyeti formülü</h2>
<p><code>Net = Brüt − SGK işçi − İşsizlik işçi − (Hesaplanan GV − GV istisnası) − (Brüt × 0,00759 − Asgari ücret × 0,00759)</code></p>
<p>İşveren maliyeti: <code>Brüt + SGK matrahı × (%21,75 − teşvik puanı) + SGK matrahı × %2</code>. 2026'da işveren SGK payı %21,75'tir (MYÖ %12, GSS %7,5, kısa vadeli sigorta kolları %2,25); 7566 sayılı Kanunla MYÖ işveren payı 1 Ocak 2026'dan itibaren 1 puan artırılmıştır. Her kesinti kuruşa yuvarlanır.</p>

<h2>Asgari ücretten 60.000 TL brüte net maaş örnekleri</h2>
<p>2026 brüt asgari ücreti 33.030,00 TL'dir. SGK işçi payı 4.624,20 TL, işsizlik işçi payı 330,30 TL'dir; gelir vergisi matrahı 28.075,50 TL olur. Ocak ayında hesaplanan gelir vergisi 4.211,33 TL, damga vergisi 250,70 TL'dir ve ikisi de asgari ücret istisnasıyla tamamen silinir. Net ücret <strong>28.075,50 TL</strong> olur.</p>
<p>60.000 TL brüt ücretin Ocak bordrosu:</p>
<table>
<tr><th>Kalem</th><th>Tutar (TL)</th></tr>
<tr><td>SGK işçi payı (%14)</td><td>8.400,00</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>600,00</td></tr>
<tr><td>Gelir vergisi matrahı</td><td>51.000,00</td></tr>
<tr><td>Hesaplanan gelir vergisi (%15)</td><td>7.650,00</td></tr>
<tr><td>Asgari ücret GV istisnası</td><td>4.211,33</td></tr>
<tr><td>Ödenecek gelir vergisi</td><td>3.438,67</td></tr>
<tr><td>Damga vergisi (455,40 − 250,70)</td><td>204,70</td></tr>
<tr><td><strong>Net ücret</strong></td><td><strong>47.356,63</strong></td></tr>
<tr><td>İşveren maliyeti (imalat, 5 puan teşvikle)</td><td>71.250,00</td></tr>
<tr><td>İşveren maliyeti (imalat dışı, 2 puan teşvikle)</td><td>73.050,00</td></tr>
<tr><td>İşveren maliyeti (teşviksiz)</td><td>74.250,00</td></tr>
</table>
<p>Aynı brüt ücretle kümülatif matrah Nisan ayında 190.000 TL'yi aşar ve vergi %20 dilimine geçer; net ücret Nisan'da 46.656,63 TL'ye, Eylül'den itibaren (%27 dilimi) 42.640,40 TL'ye iner.</p>
<p>2027 brüt asgari ücreti 42.966,00 TL, neti 36.521,10 TL'dir ({{yeniyil:kayit-asgari-ucret-2027}}). Ocak 2027'de her çalışanın vergisinden düşülecek istisna gelir vergisinde 5.478,17 TL, damga vergisinde 326,11 TL olur; toplam 5.804,28 TL. Prim kesilen brüt ücretin üst sınırı 386.694,00 TL'ye çıkar. Asgari ücretin üzerindeki maaşların 2027 neti, yeni gelir vergisi dilimleri yayımlanınca hesaplanabilir.</p>

<h2>Maaş zammı hesaplama: brüt zam netinize ne kadar yansır?</h2>
<p>Brüt zam nete aynı oranda yansımaz: zamlı kısımdan SGK ve işsizlik primi, gelir ve damga vergisi kesilir; kümülatif matrah yüzünden zamlı kısım daha yüksek dilime de girebilir. "Maaş zammı" bölümünde zammı oran (%), tutar (TL) ya da zamlı brüt olarak girip ayını seçin; zamsız ve zamlı iki bordro hesaplanır, zam ayındaki net fark, net zam oranı, işveren maliyeti farkı ve yıllık fark gösterilir. Yeni brüt <code>brüt × (1 + oran / 100)</code> ile bulunup kuruşa yuvarlanır.</p>
<table>
<thead><tr><th>Örnek (2026, teşviksiz)</th><th>Zamsız net</th><th>Zamlı net</th><th>Net fark</th></tr></thead>
<tbody>
<tr><td>50.000 TL brüt, %10 zam, Ocak</td><td>40.207,53 TL</td><td>43.782,08 TL</td><td>3.574,55 TL (net %8,89)</td></tr>
<tr><td>50.000 TL brüt, %10 zam, Temmuz</td><td>38.408,95 TL</td><td>41.771,00 TL</td><td>3.362,05 TL (net %8,75)</td></tr>
<tr><td>33.030 TL (asgari ücret), %20 zam, Ocak</td><td>28.075,50 TL</td><td>32.798,20 TL</td><td>4.722,70 TL (net %16,82)</td></tr>
<tr><td>100.000 TL brüt, %25 zam, Ocak</td><td>—</td><td>—</td><td>Ocak 17.872,75 TL; Aralık 15.322,75 TL</td></tr>
</tbody>
</table>
<p>Ocak'taki %10 zamda 5.000 TL'lik brüt artışın 3.574,55 TL'si nete, 1.425,45 TL'si kesintilere gider; yıllık net fark 36.774,60 TL, işverenin aylık maliyet farkı 6.187,50 TL'dir. Temmuz'da yapılan aynı zamda net fark daha küçüktür, çünkü kümülatif matrah daha yüksek dilimdedir; bu yüzden aylık fark tablosu da verilir. Asgari ücretli çalışanın zammında asgari ücret kadar kısım vergiden istisna kalır, yalnız zamlı kısım vergilenir. Fiyat ve tutarlara genel yüzde zam <a href="/araclar/zam-hesaplama">Zam Hesaplama</a> ile, hedeflenen netin brütü <a href="/araclar/netten-brute-maas-hesaplama">netten brüte</a> hesabıyla bulunur.</p>
<h2>Hesap hangi varsayımlarla yapılır?</h2>
<ul>
<li>Hesap, yıl başından itibaren aynı işyerinde tam ay çalışmayı varsayar. Yıl içinde işe girenlerde önceki işverendeki matrah bilinmiyorsa kümülatif sıfırdan başlar.</li>
<li>Asgari ücret istisnası ayın sırasına göre değişir: asgari ücretin kendi kümülatif matrahı Temmuz'da %20 dilimine geçtiği için istisna Ocak–Haziran 4.211,33 TL, Temmuz 4.537,75 TL, Ağustos–Aralık 5.615,10 TL'dir.</li>
<li>Eksik gün, fazla mesai, prim, yemek ve yol yardımı, engellilik indirimi ve bireysel emeklilik kesintisi bu hesaba dâhil değildir.</li>
<li>İşveren SGK payındaki hazine indirimi (5510 md. 81/ı) borçsuzluk gibi şartlara bağlıdır; 2026'da imalat işyerlerinde 5, imalat dışında 2 puandır. Varsayılan imalat dışıdır (2 puan); işyeri türünü (imalat, imalat dışı ya da teşviksiz) formdan seçin.</li>
<li>Brüt ücret asgari ücretin altındaysa hesap kısmi ay (eksik gün ya da kısmi süreli çalışma) sayılır ve uyarı gösterilir: tam ay çalışan sigortalının prime esas kazancı tabandan, yani brüt asgari ücretten (33.030,00 TL) aşağı olamaz.</li>
</ul>

<p>Net ücret belliyse brütü <a href="/araclar/netten-brute-maas-hesaplama">netten brüte maaş hesaplama</a> verir. Engellilik indiriminden yararlanan çalışanın vergisi <a href="/araclar/engellilik-indirimi-hesaplama">engelli vergi indirimi hesaplama</a> sayfasında ayrıca düşülür.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 81 ve 82 (prim oranları, teşvik, taban ve tavan), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18 (asgari ücret istisnası), md. 61 ve md. 103 (ücret ve tarife), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> md. 9 ve (2) sayılı tablo. 2026 tarifesi 332 Seri No.lu GV Genel Tebliği ile ilan edilmiştir.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): işveren prim oranları için 7566 sayılı Kanun (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025</a>) ve KPMG Türkiye SGK prim oranları tablosu; hazine indirimi puanları için SGK 2026/1 sayılı Genelge; ücret damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği; asgari ücret istisnasının ödeme ayına göre uygulanması için 319 Seri No.lu GV Genel Tebliği ve GİB Ücret Gelirleri Rehberi.</p>
HTML,
    'faq' => [
        ['q' => 'Aynı brüt maaşı aldığım hâlde net maaşım neden yılın ortasında düşüyor?', 'a' => 'Gelir vergisi yıl başından itibaren biriken matraha uygulanır. Kümülatif matrah 190.000 TL, 400.000 TL gibi dilim sınırlarını aştığında o aydan sonraki kazanç daha yüksek oranla vergilenir; net ücret bu yüzden azalır.'],
        ['q' => 'Asgari ücret istisnası her çalışana uygulanır mı?', 'a' => 'Evet. 2022 başından bu yana asgari ücretin gelir vergisi ve damga vergisi, ücreti asgari ücretin üzerinde olan çalışanların vergisinden de düşülür. İstisna, o ay hesaplanan vergiyi aşamaz.'],
        ['q' => 'SGK tavanı nedir, net maaşı nasıl etkiler?', 'a' => '2026 için SGK prime esas kazanç üst sınırı brüt asgari ücretin 9 katı olan 297.270 TL\'dir. Bu tutarı aşan brüt ücret kısmından SGK ve işsizlik primi kesilmez; buna karşılık gelir vergisi matrahı büyür.'],
        ['q' => 'İşveren maliyetinde hangi Hazine teşviki uygulanıyor?', 'a' => 'Şartları sağlayan işverenler malullük, yaşlılık ve ölüm sigortası işveren hissesinde hazine indirimi kullanabilir. 2026\'da indirim imalat sektöründe 5, imalat dışı sektörlerde 2 puandır. Araç varsayılan olarak imalat dışı (2 puan) hesaplar; işyeri türünden imalatı ya da teşviksizi seçebilirsiniz. Uygulanan teşvik sonuçta yazılır; teşvik net maaşı değiştirmez, yalnız işveren maliyetini etkiler.'],
        ['q' => 'Yıl içinde zam aldıysam nasıl hesaplarım?', 'a' => 'Gelişmiş ayarlardan zam ayını ve zamlı brüt ücreti girin. Zam ayından itibaren yeni brüt kullanılır ve kümülatif matrah önceki aylardan devam eder.'],
        ['q' => 'Brüt maaştan hangi kesintiler yapılır?', 'a' => 'SGK işçi payı %14 (%9 malullük-yaşlılık-ölüm, %5 genel sağlık sigortası; 5510 sayılı Kanun md. 81), işsizlik sigortası işçi payı %1 (4447 sayılı Kanun md. 49), kümülatif matraha göre gelir vergisi (2026 tarifesi: 332 Seri No. GV Genel Tebliği, RG 31.12.2025) ve binde 7,59 damga vergisi. Asgari ücrete isabet eden gelir ve damga vergisi istisnadır.'],
        ['q' => '%10 maaş zammı nete ne kadar yansır?', 'a' => 'Brüt 50.000 TL\'ye Ocak\'ta %10 zam yapılırsa net ücret 40.207,53 TL\'den 43.782,08 TL\'ye çıkar; net artış 3.574,55 TL, yani yaklaşık %8,89\'dur. Fark, zamlı kısımdan kesilen prim ve vergilerdir.'],
        ['q' => 'Zamdan sonra net fark neden aydan aya azalıyor?', 'a' => 'Gelir vergisi yıl başından biriken matraha uygulanır. Zamlı maaşla matrah daha hızlı büyür ve üst dilime daha erken geçilir; bu aylarda zamlı netin artışı küçülür. Araç aylık fark tablosunu bu yüzden ayrıca gösterir.'],
    ],
];
