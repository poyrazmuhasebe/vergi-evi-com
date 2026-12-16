<?php
declare(strict_types=1);

return [
    'slug' => 'kredi-hesaplama',
    'name' => 'Kredi Hesaplama ve Ödeme Planı',
    'menu_label' => 'Kredi Hesaplama',
    'short_desc' => 'Eşit taksitli, eşit anaparalı ya da balon ödemeli kredinin taksitlerini, KKDF ve BSMV dahil toplam geri ödemesini ve ay ay ödeme planını çıkarın.',
    'category' => 'faiz-ve-gecikme',
    'icon' => 'bank',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Eşit taksitli kredide her ay aynı tutar ödenir; ilk taksitlerde faiz payı yüksek, anapara payı düşüktür. KKDF ve BSMV faize eklenir, ödeme planında her taksitin faiz, vergi ve anapara payı ayrı görünür.',
    'content' => <<<'HTML'
<h2>Kredi taksiti nasıl hesaplanır?</h2>
<p>Bankaların ihtiyaç, taşıt, konut ve çoğu ticari kredide kullandığı yöntem eşit taksitli (anüite) ödeme planıdır. Her ay aynı tutar ödenir; ilk taksitlerde faiz payı yüksek, anapara payı düşüktür, vade ilerledikçe bu oran tersine döner.</p>
<p>Krediden alınan vergiler, Kaynak Kullanımını Destekleme Fonu (KKDF) kesintisi ve Banka ve Sigorta Muameleleri Vergisi (BSMV), faiz tutarı üzerinden hesaplanır. Bu nedenle bankalar taksiti, akdi faiz oranını vergi oranlarıyla büyüterek bulur:</p>
<ol>
<li><code>Vergili aylık oran i = Aylık faiz × (1 + KKDF oranı + BSMV oranı)</code></li>
<li><code>Taksit = Kredi tutarı × i / (1 − (1 + i)<sup>−n</sup>)</code>, n ay sayısı</li>
<li>Her ay: <code>Faiz = Kalan anapara × aylık faiz</code>, <code>KKDF = Faiz × KKDF oranı</code>, <code>BSMV = Faiz × BSMV oranı</code>, <code>Anapara = Taksit − Faiz − KKDF − BSMV</code></li>
</ol>
<p>Tutarlar her ay kuruşa yuvarlandığı için oluşan küçük fark son taksitte kapatılır; son taksit diğerlerinden birkaç kuruş farklı olabilir.</p>

<h2>Kredi türüne göre KKDF ve BSMV</h2>
<table>
<thead><tr><th>Kredi türü</th><th>KKDF</th><th>BSMV</th></tr></thead>
<tbody>
<tr><td>Tüketici kredisi (ihtiyaç, taşıt; gerçek kişiye ticari olmayan amaçla)</td><td>%15</td><td>%15</td></tr>
<tr><td>Konut kredisi (kullanım tarihinde adınıza kayıtlı başka konut yoksa)</td><td>Yok</td><td>Yok</td></tr>
<tr><td>Ticari TL kredi</td><td>%0</td><td>%5</td></tr>
</tbody>
</table>
<p>Tüketici kredilerinde BSMV oranı 7345 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 07.07.2023, sayı 32241) ile %10'dan %15'e çıkarılmıştır. Konut finansmanı kapsamındaki kredilerde KKDF alınmaz; BSMV istisnası ise 7491 sayılı Kanunla (RG 28.12.2023) değişik 6802 sayılı Kanun md. 29/1-(y) uyarınca, konut finansmanı kuruluşlarının (6362 sayılı Kanun md. 57/2) kredinin kullanıldığı tarih itibarıyla üzerine kayıtlı konutu olmayan tüketicilere kullandırdığı konut kredileriyle sınırlıdır. İstisna faizle birlikte tahsis ve dosya ücreti gibi lehe alınan paraların tamamını kapsar. Üzerine kayıtlı konutu olan tüketicide istisna yoktur; konut kredisi bir tüketici kredisi olduğundan faize ve tahsis ücretine %15 BSMV uygulanır (98/11591 sayılı BKK eki Karar md. 1/1-ğ). Araçta konut kredisi seçildiğinde "Üzerime kayıtlı bir konut var" kutusunu işaretlerseniz BSMV %15 ile hesaplanır. Döviz ve altın cinsinden kredilerde KKDF farklı (anapara üzerinden) uygulandığından bu araçla hesaplanmaz.</p>

<h2>Örnek hesaplama</h2>
<p><strong>İhtiyaç kredisi:</strong> 100.000 TL, aylık %3,50 faiz, 12 ay vade ve 500 TL tahsis ücreti.</p>
<ul>
<li>Vergili aylık oran: 3,50 × (1 + 0,15 + 0,15) = %4,55</li>
<li>Aylık taksit: 100.000 × 0,0455 / (1 − 1,0455<sup>−12</sup>) = <strong>10.998,01 TL</strong></li>
<li>1. taksitin dağılımı: faiz 3.500,00 TL, KKDF 525,00 TL, BSMV 525,00 TL, anapara 6.448,01 TL; kalan anapara 93.551,99 TL</li>
<li>12 ayda toplam faiz 24.596,99 TL, KKDF 3.689,55 TL, BSMV 3.689,55 TL; son taksit 10.997,98 TL</li>
<li>Toplam geri ödeme <strong>131.976,09 TL</strong>; tahsis ücretiyle birlikte toplam maliyet 32.476,09 TL, yıllık bileşik maliyet oranı yaklaşık %72,29</li>
</ul>
<p><strong>Konut kredisi:</strong> 2.000.000 TL, aylık %2,79, 120 ay; KKDF ve BSMV yoksa taksit 57.932,14 TL, toplam geri ödeme 6.951.856,20 TL olur.</p>
<p><strong>Ticari kredi:</strong> 500.000 TL, aylık %3, 24 ay; yalnızca %5 BSMV ile vergili oran %3,15, taksit 30.002,80 TL, toplam BSMV 10.479,40 TL ve toplam geri ödeme 720.067,25 TL'dir.</p>

<h2>Eşit anaparalı ve balon ödemeli plan</h2>
<p>Araçta eşit taksitli plana ek olarak iki ödeme planı türü seçilebilir. Her ikisinde de faiz kalan anapara üzerinden işler, KKDF ve BSMV yine <strong>faiz tutarı üzerinden</strong> alınır; yalnız anaparanın vadeye dağılımı değişir.</p>
<table>
<thead><tr><th>Plan türü</th><th>Anapara</th><th>Taksit</th></tr></thead>
<tbody>
<tr><td>Eşit taksit (anüite)</td><td>Taksit − faiz − KKDF − BSMV</td><td>Her ay aynı: tutar × i / (1 − (1 + i)<sup>−n</sup>)</td></tr>
<tr><td>Eşit anapara (azalan taksit)</td><td>Her ay tutar / n (kuruş farkı son ayda)</td><td>Anapara + faiz + KKDF + BSMV; ilk ay en yüksek, her ay azalır</td></tr>
<tr><td>Balon ödemeli</td><td>Taksit − faiz − KKDF − BSMV; son ayda kalanın tamamı</td><td>(tutar − B / (1 + i)<sup>n</sup>) × i / (1 − (1 + i)<sup>−n</sup>); son taksit ≈ taksit + B</td></tr>
</tbody>
</table>
<p><strong>Eşit anapara örneği:</strong> 100.000 TL, aylık %3, 12 ay, tüketici kredisi (KKDF ve BSMV %15). Her ay 8.333,33 TL anapara ödenir. 1. ay faiz 3.000,00 TL, KKDF 450,00 TL, BSMV 450,00 TL olduğundan ilk taksit <strong>12.233,33 TL</strong>; 2. taksit 11.908,33 TL; son ay anapara 8.333,37 TL, faiz 250,00 TL ve son taksit <strong>8.658,37 TL</strong>. Toplam faiz 100.000 × 0,03 × 13 / 2 = 19.500 TL, vergiler 5.850 TL, toplam geri ödeme <strong>125.350,00 TL</strong>. Aynı kredi eşit taksitle daha fazla faiz öder, çünkü anapara daha yavaş azalır.</p>
<p><strong>Balon örneği:</strong> 100.000 TL, aylık %3, 12 ay, tüketici kredisi, son taksite 40.000 TL balon. Vergili oran %3,9; aylık taksit <strong>7.916,09 TL</strong>, son taksit balon dahil <strong>47.916,13 TL</strong>, toplam geri ödeme 134.993,12 TL. Taksit düşer, ancak balon tutarı vade boyunca faiz yürüttüğü için toplam maliyet eşit taksitli plandan yüksektir; araç farkı "toplam ödeme farkı" satırında gösterir.</p>
<p>Balon tutarı 0 ile kredi tutarı arasında olmalı ve vade en az 2 ay olmalıdır; 0 girilirse plan eşit taksitliyle aynıdır. Balon ödemeli yapı mevzuatta tanımlanmış bir yöntem değil, piyasa uygulamasıdır. Her banka ve her tüketici kredisi bu yapıyı sunmaz; taşıt kredilerinde vade ve kredi/değer sınırları BDDK düzenlemeleriyle belirlenir. Ticari kredilerde ödeme planı bankayla serbestçe kararlaştırılır. Muhasebe kaydında her taksitteki faiz, KKDF ve BSMV ayrı ayrı gider yazılır; ödeme planı tablosu bu ayrımı ay ay verir.</p>

<h2>Tahsis ücreti ve maliyet oranı</h2>
<p>Bankalar kredi kullandırımında tahsis ücreti alabilir. Tüketici ve konut kredilerinde bu ücret, Finansal Tüketicilerden Alınacak Ücretlere İlişkin Usul ve Esaslar Hakkında Tebliğ (Sayı: 2020/7) md. 10/1 uyarınca kullandırılan kredi anaparasının <strong>binde 5'ini (BSMV hariç)</strong> geçemez. TCMB'nin 13.01.2026 tarihli Uygulama Talimatı md. 3(e) de sınırlanan ücretlere BSMV'nin dahil olmadığını belirtir; banka ücrete ayrıca BSMV ekler. BSMV oranı tüketici kredisinde <strong>%15</strong>'tir (98/11591 sayılı BKK eki Karar md. 1/1-ğ, 7345 sayılı CK: tüketici kredisi kapsamında lehe alınan paraların tamamı; tahsis ücreti de buna dahildir), ticari kredide %5'tir; üzerine kayıtlı konutu olmayan tüketicinin konut kredisinde ise tahsis ücretine de BSMV eklenmez (md. 29/1-y). Örneğin 100.000 TL'lik ihtiyaç kredisinde 500 TL ücret ve 75 TL BSMV, toplam 575 TL ödeme sınır içindedir. Araçta tahsis ücretini BSMV dahil (ödediğiniz tutar) ya da BSMV hariç girebilirsiniz; sınır kontrolü her durumda BSMV hariç tutarla yapılır ve aşım varsa uyarı verilir. Toplam maliyete BSMV dahil ödenen tutar girer. Tahsis ücreti peşin ödendiği için elinize geçen tutar azalır; araçtaki <strong>yıllık maliyet oranı</strong> bu net tutar ile taksitler arasındaki iç verim oranının yıllık bileşik karşılığıdır ve faiz, vergiler ile tahsis ücretinin toplam etkisini gösterir. Bankanın sözleşme öncesi bilgi formundaki yıllık maliyet oranı; sigorta, ekspertiz ve ipotek gibi ek masrafları da içerebileceği için farklı çıkabilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Bankaların ilan ettiği oran genellikle vergiler hariç aylık akdi faizdir; araca bu oranı girin. Vergiler dahil oranı girerseniz vergiler iki kez sayılır.</li>
<li>Tüketici kredilerinde vade üst sınırları BDDK düzenlemeleriyle tutara göre belirlenir; araç bu sınırları denetlemez.</li>
<li>Erken kapamada kalan anapara ve o güne kadar işleyen faiz ödenir; tüketici kredilerinde erken ödeme indirimi 6502 sayılı Kanun md. 27'ye göre hesaplanır (konut finansmanında md. 37).</li>
<li>Araç her ayı eşit dönem sayar; bankanın gün sayısına göre faiz hesabı ve ilk taksit tarihindeki kaymalar plana yansımaz. Sonuçlar bilgilendirme amaçlıdır; bankanın ödeme planı esastır.</li>
<li>Taksit dışında hayat ve konut sigortası, ekspertiz, ipotek tesis ücreti gibi masraflar olabilir; bunlar plana dahil değildir.</li>
<li>Faiz oranının tek başına etkisini görmek için <a href="/araclar/faiz-hesaplama">basit ve bileşik faiz</a> aracını kullanabilirsiniz.</li>
</ul>

<p>Krediyi vadesinden önce kapatmak için <a href="/araclar/kredi-erken-kapama-hesaplama">kredi erken kapama hesaplama</a>, kart borcu için <a href="/araclar/kredi-karti-gecikme-faizi-hesaplama">kredi kartı gecikme faizi hesaplama</a> aracını kullanabilirsiniz. Taşıt ya da makine alımında banka kredisini finansal kiralama teklifiyle karşılaştırmak için <a href="/araclar/leasing-kredi-karsilastirma">leasing mi kredi mi karşılaştırma</a> aracına bakın.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 28–33 (BSMV) ve md. 29/1-(y) (konut kredisi istisnası, 7491 sayılı Kanun md. 6 ile değişik; konut finansmanı kuruluşları <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6362&amp;MevzuatTur=1&amp;MevzuatTertip=5">6362 sayılı Kanun</a> md. 57/2) ve 98/11591 sayılı BKK eki Karar (7345 sayılı CK ile değişik); 88/12944 sayılı Kaynak Kullanımını Destekleme Fonu Hakkında Karar; tüketici kredilerinde %15 KKDF için 2010/974 sayılı BKK (KKDF Tebliği No: 6); ticari TL kredilerde KKDF oranını belirleyen 10094 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/07/20250718.htm">RG 18.07.2025, sayı 32959</a>; döviz ve altın kredilerinde %1); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6502&amp;MevzuatTur=1&amp;MevzuatTertip=5">6502 sayılı Tüketicinin Korunması Hakkında Kanun</a> md. 22 ve devamı (tüketici kredisi ve konut finansmanı sözleşmeleri); TCMB 2020/7 sayılı Tebliğ md. 10/1 (tahsis ücreti sınırı, BSMV hariç) ve 13.01.2026 tarihli Uygulama Talimatı md. 3(e). Oranlar son kontrol tarihi 02.12.2026 itibarıyla yazılmıştır; kredi kullanmadan önce bankanızın sözleşme öncesi bilgi formunu esas alın.</p>
HTML,
    'faq' => [
        ['q' => 'Kredi taksiti nasıl hesaplanır?', 'a' => 'Aylık faiz oranı KKDF ve BSMV ile büyütülür (ör. %3,5 × 1,30 = %4,55), ardından eşit taksit formülü uygulanır: Tutar × i / (1 − (1 + i)^−n). 100.000 TL, %3,5 aylık faiz ve 12 ay vadeli ihtiyaç kredisinde taksit 10.998,01 TL\'dir.'],
        ['q' => 'İhtiyaç kredisinde KKDF ve BSMV oranı kaç?', 'a' => 'Tüketici kredilerinde KKDF %15, BSMV %15\'tir. İkisi de her taksitteki faiz tutarı üzerinden hesaplanır; anapara üzerinden alınmaz.'],
        ['q' => 'Konut kredisinde KKDF ve BSMV var mı?', 'a' => 'Konut finansmanı kredilerinde KKDF alınmaz. Kredinin kullanıldığı tarihte adınıza kayıtlı konut yoksa faize ve tahsis ücretine BSMV de alınmaz (6802 md. 29/1-y). Adınıza kayıtlı konut varsa istisna yoktur; faize ve tahsis ücretine tüketici kredisi oranı olan %15 BSMV uygulanır (98/11591 sayılı BKK eki md. 1/1-ğ). Örneğin 2.000.000 TL\'lik ilk konut kredisinde 10.000 TL tahsis ücretine BSMV eklenmez.'],
        ['q' => 'Tahsis ücreti en fazla ne kadar olabilir?', 'a' => 'Tüketici ve konut kredilerinde tahsis ücreti kullandırılan kredi anaparasının binde 5\'ini (BSMV hariç) geçemez. 100.000 TL\'lik kredide en fazla 500 TL ücret alınabilir; tüketici kredisinde buna %15 BSMV (75 TL) eklendiği için ödenen tutar 575 TL olabilir (ticari kredide BSMV %5\'tir; adınıza kayıtlı konut yoksa konut kredisinde BSMV eklenmez).'],
        ['q' => 'Eşit anaparalı kredi nasıl hesaplanır?', 'a' => 'Anapara vadeye eşit bölünür (ör. 100.000 TL / 12 = 8.333,33 TL); her ay bu tutara kalan anaparanın faizi ile faiz üzerinden KKDF ve BSMV eklenir. 100.000 TL, aylık %3, 12 ay tüketici kredisinde ilk taksit 12.233,33 TL, son taksit 8.658,37 TL, toplam geri ödeme 125.350,00 TL\'dir.'],
        ['q' => 'Balon ödemeli kredi taksiti nasıl hesaplanır?', 'a' => 'Son taksite eklenecek balon tutarının bugünkü değeri krediden düşülür, kalan tutar için eşit taksit hesaplanır. 100.000 TL, aylık %3, 12 ay ve 40.000 TL balonla taksit 7.916,09 TL, son taksit 47.916,13 TL olur.'],
        ['q' => 'Eşit anapara mı eşit taksit mi daha az faiz öder?', 'a' => 'Aynı oran ve vadede eşit anaparalı plan daha az faiz öder, çünkü anapara her ay aynı hızla azalır. Buna karşılık ilk taksitler eşit taksitten yüksektir. Balon ödemeli plan ise taksiti düşürür ama toplam faizi artırır.'],
        ['q' => 'Son taksit neden farklı çıkıyor?', 'a' => 'Her ayın faiz, KKDF ve BSMV tutarı kuruşa yuvarlanır. Yuvarlamalardan kalan birkaç kuruşluk fark, kalan anaparanın tamamı ödenecek şekilde son taksitte kapatılır.'],
    ],
    'settings' => [
        ['kredi_tahsis_binde', '5', 'Kredi – tüketici/konut kredisi tahsis ücreti üst sınırı (binde, BSMV hariç; TCMB 2020/7 md. 10/1)', 86],
        ['kredi_tahsis_bsmv', '5', 'Kredi – tahsis ücretine eklenen BSMV oranı, ticari ve diğer krediler (%; 6802 s. K. md. 33, 98/11591 s. BKK; tüketici kredisinde bsmv_tuketici uygulanır)', 86],
    ],
];
