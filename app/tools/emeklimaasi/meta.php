<?php
declare(strict_types=1);

return [
    'slug' => 'emekli-maasi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => '2008 sonrası hizmetlerde emekli aylığı, güncellenmiş ortalama aylık kazancın prim gününe bağlı aylık bağlama oranıyla çarpılmasıyla bulunur; sonuç bu formüle dayanan tahmini bir aylıktır.',
    'content' => <<<'HTML'
<h2>Emekli maaşı nasıl hesaplanır?</h2>
<p>Yaşlılık aylığı iki bileşenle hesaplanır: sigortalının çalışma hayatı boyunca elde ettiği kazançların ortalaması ve prim gün sayısına bağlı bir yüzde olan aylık bağlama oranı. 5510 sayılı Kanun'un 29. maddesine göre 2008 sonrası hizmetler için aylık, ortalama aylık kazancın aylık bağlama oranıyla çarpılmasıyla bulunur. Bu araç, yalnızca bu formülü uygular ve sonucu kanunla belirlenen en düşük emekli aylığıyla karşılaştırır.</p>
<h2>Formül</h2>
<ul>
<li><code>Aylık bağlama oranı = prim günü / 360 × %2</code> (üst sınır %90)</li>
<li><code>Hesaplanan aylık = ortalama aylık kazanç × aylık bağlama oranı</code></li>
<li><code>Ödenecek aylık = en yüksek(hesaplanan aylık, en düşük aylık)</code></li>
</ul>
<p><strong>Ortalama aylık kazanç</strong>, her yılın prime esas kazancının o yılın TÜFE değişimi ve gayrisafi yurt içi hasıla büyümesinin %30'u ile aylığın bağlanacağı tarihe kadar güncellenmesiyle bulunur. Bu güncelleme yıllık resmî endekslere bağlı olduğundan araç, güncellenmiş ortalamayı sizden ister. Bilmiyorsanız son yıllardaki brüt maaşınızın ortalaması kaba bir başlangıç değeri olabilir, ancak sonuç bu varsayım kadar güvenilirdir.</p>
<h2>Prim gününe göre bağlama oranı</h2>
<p>Her 360 gün için %2 oranıyla sık karşılaşılan prim günlerinde aylık bağlama oranı şöyledir. Oran gün sayısıyla doğru orantılı arttığı için ara değerler de aynı yöntemle bulunur.</p>
<table>
<thead><tr><th>Prim günü</th><th>Yıl karşılığı</th><th>Aylık bağlama oranı</th></tr></thead>
<tbody>
<tr><td>3.600</td><td>10 yıl</td><td>%20</td></tr>
<tr><td>5.400</td><td>15 yıl</td><td>%30</td></tr>
<tr><td>7.200</td><td>20 yıl</td><td>%40</td></tr>
<tr><td>9.000</td><td>25 yıl</td><td>%50</td></tr>
<tr><td>10.800</td><td>30 yıl</td><td>%60</td></tr>
</tbody>
</table>
<h2>Örnek hesaplama</h2>
<table>
<tbody>
<tr><td>Prim günü</td><td>7.200 gün (20 yıl)</td></tr>
<tr><td>Aylık bağlama oranı</td><td>7.200 / 360 × %2 = %40</td></tr>
<tr><td>Ortalama aylık kazanç</td><td>65.000,00 TL</td></tr>
<tr><td>Hesaplanan aylık</td><td>65.000,00 × %40 = <strong>26.000,00 TL</strong></td></tr>
</tbody>
</table>
<p>Hesaplanan tutar en düşük aylığın (Temmuz 2026 ödeme döneminden itibaren 23.552,00 TL; 7590 sayılı Kanun, Resmî Gazete 31.07.2026) üzerinde olduğundan tamamlama yapılmaz. Aynı kişinin ortalama kazancı 30.000,00 TL olsaydı aylık 12.000,00 TL çıkar, en düşük aylıkla arasındaki 11.552,00 TL fark tamamlanarak 23.552,00 TL ödenirdi.</p>
<h2>Prim gününe göre aylık karşılaştırması</h2>
<p>Ortalama aylık kazancı 65.000,00 TL olan bir sigortalının aylığı, prim gününe göre şöyle değişir (en düşük aylık 23.552,00 TL):</p>
<table>
<thead><tr><th>Prim günü</th><th>Bağlama oranı</th><th>Hesaplanan aylık</th><th>Ödenecek aylık</th></tr></thead>
<tbody>
<tr><td>5.400</td><td>%30</td><td>19.500,00 TL</td><td>23.552,00 TL (4.052,00 TL tamamlama)</td></tr>
<tr><td>7.200</td><td>%40</td><td>26.000,00 TL</td><td>26.000,00 TL</td></tr>
<tr><td>9.000</td><td>%50</td><td>32.500,00 TL</td><td>32.500,00 TL</td></tr>
<tr><td>16.200</td><td>%90</td><td>58.500,00 TL</td><td>58.500,00 TL</td></tr>
<tr><td>18.000</td><td>%90 (sınır)</td><td>58.500,00 TL</td><td>58.500,00 TL</td></tr>
</tbody>
</table>
<p>Tablodan iki sonuç çıkar. Birincisi, hesaplanan aylık en düşük aylığın altında kaldığında ek prim günü ödenecek tutarı değiştirmez; bu örnekte hesaplanan aylık ancak yaklaşık 6.520 günde (bağlama oranı %36,2) en düşük aylığı geçer, o güne kadar ödenen tutar aynı kalır. İkincisi, 16.200 günden sonra bağlama oranı %90'da sabitlendiği için fazladan çalışılan günler aylığı artırmaz. Ek her 360 prim günü aylığı ortalama kazancın %2'si kadar, bu örnekte 1.300,00 TL artırır.</p>
<p>Eksik prim günü <a href="/araclar/borclanma-hesaplama">doğum veya askerlik borçlanmasıyla</a> tamamlanabilir; emeklilik için gereken yaş ve gün şartlarını <a href="/araclar/emeklilik-hesaplama">Emeklilik Hesaplama</a> aracıyla kontrol edebilirsiniz. Bağlandıktan sonra aylığın Ocak ve Temmuz artışlarını <a href="/araclar/emekli-zammi-hesaplama">Emekli Zammı Hesaplama</a> aracıyla izleyebilirsiniz.</p>
<h2>4/b (Bağ-Kur) emekli maaşı nasıl hesaplanır?</h2>
<p>Esnaf, şirket ortağı, serbest meslek sahibi gibi kendi adına çalışanlar (5510 md. 4/1-b) için 2008 sonrası hizmetlerde aylık, 4/a ile <strong>aynı formülle</strong> hesaplanır: her 360 gün için %2 bağlama oranı (en çok %90), güncellenmiş ortalama aylık kazanç ve en düşük aylığa tamamlama (md. 29). 4/b'de prime esas kazanç sigortalının beyan ettiği kazançtır; çoğu sigortalı alt sınırdan prim ödediği için hesaplanan aylık sıklıkla en düşük aylığa tamamlanır. Araçta "4/b (Bağ-Kur)" seçildiğinde hesap aynı kalır, yalnız aşağıdaki farklar gösterilir.</p>
<table>
<thead><tr><th>Örnek (4/b)</th><th>Hesap</th><th>Ödenecek aylık</th></tr></thead>
<tbody>
<tr><td>9.000 gün, ortalama 40.000 TL</td><td>%50 × 40.000 = 20.000,00 TL; en düşük aylığa 3.552,00 TL tamamlama</td><td>23.552,00 TL</td></tr>
<tr><td>10.800 gün, ortalama 60.000 TL</td><td>%60 × 60.000</td><td>36.000,00 TL</td></tr>
<tr><td>7.200 gün, ortalama 65.000 TL</td><td>%40 × 65.000 = 26.000,00 TL; gün şartı uyarısı</td><td>26.000,00 TL (şart sağlanınca)</td></tr>
</tbody>
</table>
<ul>
<li><strong>Gün şartı:</strong> 2008 sonrası ilk kez sigortalı olanlarda 4/b yaşlılık aylığı için genel şart 9.000 prim günüdür (4/a'da 7.200; 5510 md. 28). Gün bunun altındaysa araç tutarı yine hesaplar ve uyarı verir; ilk sigortalılık tarihine göre geçiş hükümleri farklı gün öngörebilir.</li>
<li><strong>Borçsuzluk:</strong> Aylık bağlanması için yazılı talep tarihinde genel sağlık sigortası dahil kendi sigortalılığından prim borcu bulunmamalıdır (md. 28).</li>
<li><strong>2008 öncesi Bağ-Kur hizmeti:</strong> Aylık, 2008 öncesi süre için 1479 sayılı Kanun kurallarıyla, sonrası için md. 29 ile ayrı hesaplanıp gün oranında birleştirilir (geçici md. 2). 2008 öncesi kısım iki parçadır: 2000 öncesi süre için 31.12.1999'daki gelir basamağının gösterge değeri × %70 esaslı bağlama oranı, 2000–Eylül 2008 arası için basamakların ağırlıklı ortalaması × (ilk 10 yıl %3,5, sonraki 15 yıl %2, sonrası %1,5) bağlama oranı; bulunan tutar 2008'e ve sonra her yılın güncelleme katsayısıyla talep yılına taşınır (SGK 2011/58 sayılı Genelge). Bu hesap kişisel basamak geçmişine dayandığı için araç 2008 öncesi kısmı <strong>hesaplamaz</strong>; bu durumda sonuç eksiktir. e-Devlet'ten 4/b hizmet dökümünüzü alıp SGK'dan bu dökümle ön hesap isteyin.</li>
<li>Malullük aylığında bağlama oranı tavanı 4/b'de %50'dir (4/a'da %40; md. 29); bu araç yaşlılık aylığını hesaplar.</li>
<li>Yurt dışı borçlanmasıyla eklenen süreler 4/b sayılır; borçlanma tutarı için <a href="/araclar/borclanma-hesaplama">Borçlanma Hesaplama</a> aracına bakabilirsiniz.</li>
</ul>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>2008 öncesi hizmetiniz varsa aylık, 2008 öncesi ve sonrası süreler için ayrı ayrı hesaplanıp prim günü oranında birleştirilir. Eski dönem formülleri (506 sayılı Kanun ve 2000–2008 arası hükümler) farklı bağlama oranları kullanır; bu araç onları hesaplamaz.</li>
<li>Araç tüm prim günlerine 5510 md. 29'daki her 360 gün için %2 oranını uygular; bu, ilk kez 2008 sonrası sigortalı olanlar için geçerlidir. 2008 öncesinde sigortalı olup o tarihte 3600 prim gününü doldurmamış olanlarda, 2008 sonrası günlerin toplamı 3600 güne tamamlayan kısmına her 360 gün için %3 uygulanır (5510 geçici md. 2); bu durumda gerçek aylık daha yüksek çıkabilir.</li>
<li>En düşük aylık tutarı kanunla belirlenir ve genellikle Ocak ve Temmuz'da güncellenir. Güncel tutarı gelişmiş ayarlardan girebilirsiniz.</li>
<li>Emekli aylıkları her yıl Ocak ve Temmuz'da enflasyon farkıyla artırılır. Hesaplanan tutar bağlanma anındaki tahmindir.</li>
<li>Kısmi (yaştan) emeklilikte prim günü daha az olduğundan bağlama oranı da düşer. Örneğin 5.400 günde oran %30'dur.</li>
<li>Aylıktan gelir vergisi kesilmez; çalışmaya devam eden emeklilerde sosyal güvenlik destek primi ayrıca hesaplanır.</li>
</ul>
<p>Bireysel emeklilik sistemindeki devlet katkısı SGK aylığından ayrıdır; tutarı için <a href="/araclar/bes-devlet-katkisi-hesaplama">BES devlet katkısı hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 3 (güncelleme katsayısı tanımları), md. 29 (yaşlılık aylığının hesaplanması, aylık bağlama oranı ve %90 sınırı) ve md. 55 (aylıkların artırılması). En düşük aylık tutarı 5510 ek md. 19 ile belirlenir; 7590 sayılı Kanunun 16. maddesiyle (<a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731.htm">Resmî Gazete 31.07.2026, sayı 33326</a>) 20.000 TL'den 23.552 TL'ye çıkarılmış ve Temmuz 2026 ödeme döneminden itibaren uygulanmıştır. Geçici md. 2, 2008 öncesi sigortalılığı olanların aylığının dönemlere bölünerek hesaplanmasını düzenler. 4/b için gün şartı ve borçsuzluk şartı md. 28'dedir (kontrol tarihi 02.12.2026). Kaynak: mevzuat.gov.tr 5510 sayılı Kanun güncel metni (md. 29: her 360 gün için %2, en çok %90) ve 7590 sayılı Kanun; kaynak ve kontrol tarihi 22.11.2026. Kesin tutar için SGK'nın tahsis yazısı esas alınmalıdır.</p>
HTML,
    'faq' => [
        ['q' => '7200 günle emekli maaşı ne kadar olur?', 'a' => '7.200 gün için aylık bağlama oranı %40\'tır. Aylık, güncellenmiş ortalama kazancınızın %40\'ı kadardır; bu tutar en düşük aylığın altında kalırsa aradaki fark tamamlanır.'],
        ['q' => 'Aylık bağlama oranı en fazla ne kadar olabilir?', 'a' => '5510 sayılı Kanun md. 29\'a göre aylık bağlama oranı %90\'ı geçemez. Her 360 gün için %2 oranıyla bu sınıra 16.200 günde ulaşılır.'],
        ['q' => 'Ortalama aylık kazancı nereden öğrenebilirim?', 'a' => 'e-Devlet\'teki SGK hizmet dökümünde yıllara göre prime esas kazançlarınız yer alır. Güncellenmiş ortalama, bu kazançların TÜFE ve büyüme oranıyla bugüne taşınmasıyla bulunur; kesin hesabı SGK yapar.'],
        ['q' => '5400 günle emekli maaşı ne kadar olur?', 'a' => '5.400 gün için aylık bağlama oranı %30\'dur. Ortalama kazanç 65.000 TL ise hesaplanan aylık 19.500 TL\'dir; bu tutar en düşük aylığın (23.552 TL) altında kaldığından 4.052 TL tamamlama yapılır ve 23.552 TL ödenir.'],
        ['q' => 'Fazla prim günü emekli maaşını artırır mı?', 'a' => 'Her 360 prim günü bağlama oranını 2 puan artırır. Oran 16.200 günde %90 sınırına ulaşır; bu sınırdan sonra çalışılan günler aylığı artırmaz. Hesaplanan aylık en düşük aylığın altındaysa ek günler ödenen tutarı değiştirmeyebilir.'],
        ['q' => 'En düşük emekli aylığı nedir?', 'a' => 'Hesaplanan aylığı belirli bir tutarın altında kalan emeklilere aradaki fark devlet tarafından tamamlanır. Tutar kanunla belirlenir; araçtaki varsayılan değer yeni düzenleme yayımlandığında güncellenir; isterseniz gelişmiş ayarlardan değiştirebilirsiniz.'],
        ['q' => 'Kesin emekli aylığı nereden öğrenilir?', 'a' => 'Kesin tutar emeklilik başvurusundan sonra SGK kayıtlarına göre hesaplanır. Prim günleri ve kazançlar e-Devlet\'teki SGK Tescil ve Hizmet Dökümü ile kontrol edilebilir; bu araç tahmini sonuç verir.'],
        ['q' => 'Bağ-Kur (4/b) emekli maaşı nasıl hesaplanır?', 'a' => '2008 sonrası hizmetlerde 4/a ile aynı formül kullanılır: her 360 gün için %2 bağlama oranı ve güncellenmiş ortalama kazanç. 9.000 gün ve 40.000 TL ortalama kazançla hesaplanan aylık 20.000 TL\'dir; en düşük aylığa tamamlanarak 23.552 TL ödenir.'],
        ['q' => '4/b emekliliği için kaç gün gerekir?', 'a' => '2008 sonrası ilk kez sigortalı olanlarda 4/b yaşlılık aylığı için genel şart 9.000 prim günüdür (4/a\'da 7.200). Daha önce sigortalı olanlarda geçiş hükümleri farklı gün öngörebilir; araç 9.000\'in altındaki günlerde uyarı verir.'],
        ['q' => '2008 öncesi Bağ-Kur hizmetim varsa sonuç doğru mu?', 'a' => 'Hayır, eksik olur. 2008 öncesi süre için eski Bağ-Kur kurallarıyla ayrı bir aylık hesaplanıp gün oranında birleştirilir (5510 geçici md. 2). Bu kısım 31.12.1999\'daki gelir basamağınıza ve 2000–2008 arası basamak geçmişinize göre hesaplandığından araç hesaplamaz; e-Devlet\'ten 4/b hizmet dökümünüzü alıp SGK\'dan bu dökümle ön hesap isteyin.'],
    ],
    'settings' => [
        ['emeklimaasi_abo_360', '2', 'Emekli maaşı: her 360 prim günü için aylık bağlama oranı (%) — 5510 md. 29', 70],
        ['emeklimaasi_abo_ust', '90', 'Emekli maaşı: aylık bağlama oranı üst sınırı (%)', 71],
        ['emeklimaasi_en_dusuk_aylik', '23552', 'Emekli maaşı: en düşük aylık tutarı (TL)', 72],
        ['emeklimaasi_en_dusuk_donem', 'Temmuz 2026', 'Emekli maaşı: en düşük aylığın geçerli olduğu dönem', 73],
        ['emeklimaasi_gun_sarti_4b', '9000', 'Emekli maaşı: 4/b (Bağ-Kur) yaşlılık aylığı genel prim günü şartı (gün) — 5510 md. 28/2-a', 74],
    ],
];
