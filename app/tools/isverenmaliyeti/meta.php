<?php
declare(strict_types=1);

return [
    'slug' => 'isveren-maliyeti-hesaplama',
    'name' => 'İşveren Maliyeti Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Bir çalışanın işverene maliyeti brüt ücretten fazladır: üstüne SGK ve işsizlik sigortası işveren payları eklenir, işyeri türüne göre Hazine teşviki düşülür; çalışanın kesintileri ise brütün içinden çıkar.',
    'content' => <<<'HTML'
<h2>İşveren maliyeti nasıl hesaplanır?</h2>
<p>Bir çalışanın işverene aylık maliyeti, bordrodaki brüt ücretten fazladır. Brüt ücretin üzerine işveren, prime esas kazanç üzerinden SGK işveren payını ve işsizlik sigortası işveren payını öder. Çalışanın SGK ve işsizlik işçi payları, gelir vergisi ve damga vergisi ise brütten kesilir; işverene ek yük değildir, yalnız net ücreti belirler. Toplam işveren maliyeti şöyle bulunur:</p>
<p><code>Toplam işveren maliyeti = Brüt ücret + İşveren SGK payı (teşvik sonrası) + İşsizlik sigortası işveren payı</code></p>
<ol>
<li><strong>SGK matrahı:</strong> brüt ücret; SGK prime esas kazanç üst sınırını (2026'da 297.270,00 TL) aşan kısım prime tabi değildir.</li>
<li><strong>İşveren SGK payı:</strong> SGK matrahının %21,75'i (malullük, yaşlılık ve ölüm %12, genel sağlık %7,5, kısa vadeli sigorta kolları %2,25).</li>
<li><strong>Hazine teşviki:</strong> şartları taşıyan özel sektör işverenlerinde işveren payından imalat sektöründe 5 puan, diğer sektörlerde 2 puan düşülür. İmalat sektöründeki 5 puan 5510 sayılı Kanun geçici md. 108'e dayanır; süresi 12145 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261224-17.pdf">Resmî Gazete 24.12.2026, sayı 33470</a>) ile 31.12.2027'ye uzatıldı.</li>
<li><strong>İşsizlik sigortası işveren payı:</strong> SGK matrahının %2'si.</li>
</ol>
<p>Net ücretten başlarsanız araç o nete ulaşan en küçük brüt ücreti kuruş hassasiyetinde arar, sonra işveren maliyetini hesaplar. Teşvik puanı net ücreti değiştirmez, yalnızca işveren maliyetini etkiler.</p>

<h2>Ay seçimi ve kümülatif matrah</h2>
<p>Gelir vergisi yıl başından itibaren biriken matraha göre artan oranlı tarifeyle hesaplanır. Aynı brüt ücrette yılın ilerleyen aylarında vergi dilimi yükseldikçe net ücret azalır; işveren maliyeti ise değişmez. Araç varsayılan olarak Ocak ayını hesaplar. Başka bir ay seçtiğinizde Ocak'tan o aya kadar her ay aynı ücretin ödendiği kabul edilir. Ücret değiştiyse ya da çalışan yıl ortasında başladıysa bordrodaki kümülatif matrahı gelişmiş alana yazın. Asgari ücret gelir vergisi istisnası seçilen takvim ayına göre uygulanır.</p>

<h2>Örnek hesaplama: 2026 asgari ücret</h2>
<p>Brüt asgari ücret 33.030,00 TL, Ocak ayı, imalat dışı işyeri (2 puan):</p>
<ul>
<li>SGK işçi payı 4.624,20 TL, işsizlik işçi payı 330,30 TL. Gelir vergisi ve damga vergisi asgari ücret istisnası nedeniyle sıfırdır; net ücret 28.075,50 TL.</li>
<li>İşveren SGK payı teşvik öncesi 7.184,03 TL; 2 puanlık Hazine teşviki 660,60 TL; teşvik sonrası 6.523,43 TL.</li>
<li>İşsizlik sigortası işveren payı 660,60 TL.</li>
<li><strong>Toplam işveren maliyeti: 33.030,00 + 6.523,43 + 660,60 = 40.214,03 TL.</strong></li>
</ul>
<p>Aynı ücret imalat sektöründe (5 puan, teşvik 1.651,50 TL) 39.223,13 TL, teşviksiz 40.874,63 TL maliyet çıkarır.</p>
<p>2027'de 42.966,00 TL brüt asgari ücretin ({{yeniyil:kayit-asgari-ucret-2027}}) aylık maliyeti, prim oranları aynı kaldığında imalat dışında 52.311,11 TL, imalatta 51.022,13 TL, teşviksiz 53.170,43 TL'dir. İki teşvik arasındaki fark çalışan başına 1.288,98 TL'yi bulur. Prim hesabındaki üst sınır da 386.694,00 TL olur.</p>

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
<p>Ocak ayında gelir vergisi matrahı 42.500,00 TL'dir (50.000 − 7.000 − 500). Aynı ücretle Eylül ayında önceki aylar kümülatif matrahı 340.000,00 TL olur; bu ayın matrahı %20 dilimine düştüğü için hesaplanan vergi 8.500,00 TL, istisna 5.615,10 TL, gelir vergisi 2.884,90 TL ve net ücret 39.486,30 TL'ye iner. İşveren maliyeti 60.875,00 TL'de kalır. Net 40.000,00 TL hedeflendiğinde Ocak için gereken brüt 49.709,72 TL, imalat dışı işyerinde toplam maliyet 60.521,58 TL'dir.</p>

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
<li>7566 sayılı Kanun: 1 Ocak 2026'dan itibaren malullük, yaşlılık ve ölüm sigortası işveren payında 1 puan artış, prime esas kazanç üst sınırının asgari ücretin 9 katı olması ve imalat dışı sektörlerde Hazine indiriminin 2 puan olarak uygulanması (SGK 2026/1 sayılı Genelge).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/18 ve md. 103; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> ekli (1) ve (2) sayılı tablolar.</li>
</ul>
<p>2026 tutarlarının dayanağı: asgari ücret için Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>; 2027 için <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>), gelir vergisi tarifesi için 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>).</p>
<p>Oranlar 2026 yılı için 22.11.2026 tarihinde kontrol edilmiştir. Sonuçlar bilgilendirme amaçlıdır; bordro ve teşvik uygulamasında işyerinizin SGK kayıtlarını esas alın.</p>
HTML,
    'faq' => [
        ['q' => 'İşveren maliyetine hangi kalemler girer?', 'a' => 'Brüt ücret, işveren SGK payı (2026\'da %21,75, Hazine teşviki düşüldükten sonra) ve işsizlik sigortası işveren payı (%2). Çalışanın SGK ve işsizlik payları, gelir vergisi ve damga vergisi brütten kesildiği için işverene ek maliyet oluşturmaz.'],
        ['q' => 'İmalat ve imalat dışı işyerinde teşvik farkı ne kadar?', 'a' => '2026\'da Hazine indirimi imalat sektöründe 5 puan, diğer sektörlerde 2 puandır. 50.000 TL brüt ücrette teşvik imalatta 2.500,00 TL, imalat dışında 1.000,00 TL olur; toplam maliyet sırasıyla 59.375,00 TL ve 60.875,00 TL\'dir.'],
        ['q' => 'Netten hesaplamada brüt ücret nasıl bulunuyor?', 'a' => 'Araç, seçilen ay ve kümülatif matrahla net ücreti hedef nete ulaştıran en küçük brüt ücreti kuruş hassasiyetinde arar. Yuvarlama nedeniyle bulunan net, hedeften bir iki kuruş fazla olabilir.'],
        ['q' => 'Aynı brütte neden yılın sonuna doğru net ücret düşüyor?', 'a' => 'Gelir vergisi kümülatif matraha uygulanır. Matrah 190.000 TL\'yi aşınca %20, 400.000 TL\'yi aşınca %27 dilimine geçilir. İşveren maliyeti bundan etkilenmez; yalnızca çalışanın net ücreti azalır.'],
        ['q' => 'Asgari ücret desteği hesaba dahil mi?', 'a' => 'Hayır. Asgari ücret desteği işyerinin önceki yıl bildirimlerine bağlı olduğu için bu araçta yok sayılır. Destek tutarını SGK teşvik hesaplama aracında ayrıca görebilirsiniz.'],
        ['q' => 'SGK tavanını aşan ücrette maliyet nasıl hesaplanır?', 'a' => 'SGK ve işsizlik primleri tavan (2026\'da 297.270,00 TL) üzerinden hesaplanır; tavanı aşan kısım için işveren primi ödenmez. Toplam maliyet = brüt ücret + tavan üzerinden işveren primleri.'],
    ],
    'settings' => [
    ],
];
