<?php
declare(strict_types=1);

return [
    'slug' => 'reeskont-hesaplama',
    'name' => 'Reeskont Hesaplama (İç ve Dış İskonto)',
    'menu_label' => 'Reeskont',
    'short_desc' => 'Vadesi gelmemiş alacak ve borç senetlerinin reeskontunu VUK 281 ve 285\'e göre iç ya da dış iskontoyla yapar; TCMB oranını ve kaydı gösterir.',
    'category' => 'donem-sonu-ve-degerleme',
    'icon' => 'layers',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Vadesi bilanço gününden sonra olan senedin içindeki faiz unsuru reeskontla ayrılır ve senet değerleme gününün değerine indirilir; o gün geçerli TCMB oranıyla iç ya da dış iskonto yöntemi kullanılır, kayıt 122/322 hesaplarına yapılır.',
    'content' => <<<'HTML'
<h2>Reeskont nedir?</h2>
<p>Vadesi bilanço gününden sonra olan bir senedin nominal değeri, vade tarihine kadar işleyecek faizi de içerir. Reeskont, bu faiz unsurunu senetten ayırıp senedi değerleme gününün değerine indirme işlemidir. Vergi Usul Kanunu'na göre vadesi gelmemiş alacak senetleri (md. 281) ve borç senetleri (md. 285) değerleme gününün kıymetine irca edilebilir. Reeskont isteğe bağlıdır; ancak alacak senetlerini reeskonta tabi tutan mükellef borç senetlerini de aynı şekilde değerlemek zorundadır (md. 285 son fıkra).</p>
<p>Senette faiz oranı açıkça yazılıysa bu oran, yazılı değilse Türkiye Cumhuriyet Merkez Bankası'nın resmî iskonto haddi uygulanır. Uygulamada bu oran TCMB'nin "reeskont işlemlerinde uygulanan iskonto oranı"dır. Araçta TCMB avans faiz oranı da seçilebilir; ancak vergi uygulaması bakımından kanunda sayılan oran iskonto haddidir.</p>

<h2>Formüller</h2>
<table>
<thead><tr><th>Yöntem</th><th>Formül</th><th>Kullanım</th></tr></thead>
<tbody>
<tr><td>Dış iskonto</td><td><code>R = A × n × t / 36.000</code></td><td>Faiz nominal değer üzerinden hesaplanır; uygulamada en yaygın yöntemdir.</td></tr>
<tr><td>İç iskonto</td><td><code>R = A × n × t / (36.000 + n × t)</code></td><td>Faiz senedin peşin değeri üzerinden hesaplanır; sonuç dış iskontodan düşüktür.</td></tr>
</tbody>
</table>
<p>A senedin nominal değeri, n yıllık iskonto oranı (%), t değerleme günü ile vade tarihi arasındaki gün sayısıdır. 365 gün esası seçilirse 36.000 yerine 36.500 kullanılır. Gün sayısı vade tarihinden değerleme günü çıkarılarak bulunur; 31.12.2026 değerlemesinde 15.03.2027 vadeli senet için t = 74 gündür.</p>

<h2>Örnek hesaplama</h2>
<p>Bir işletmenin portföyünde 15.03.2027 vadeli, 250.000 TL nominal değerli, faiz oranı yazılı olmayan bir alacak senedi bulunsun. Değerleme günü 31.12.2026 olsun. Örnekte, örnek hazırlanırken yürürlükte olan %38,75 TCMB reeskont oranı (20.12.2025'ten itibaren) kullanılmıştır; bugün yürürlükteki oran: %{{reeskont:oran}} ({{reeskont:baslangic}} tarihinden beri).</p>
<ul>
<li><strong>Dış iskonto:</strong> 250.000 × 38,75 × 74 / 36.000 = <strong>19.913,19 TL</strong>; senedin değerlenmiş değeri 230.086,81 TL.</li>
<li><strong>İç iskonto:</strong> 250.000 × 38,75 × 74 / (36.000 + 38,75 × 74) = 716.875.000 / 38.867,5 = <strong>18.444,07 TL</strong>; değerlenmiş değer 231.555,93 TL.</li>
<li>Aynı senet 365 gün esasıyla dış iskontoya tabi tutulursa reeskont 19.640,41 TL olur.</li>
</ul>
<p>İşletmenin 28.02.2027 vadeli 180.000 TL'lik bir borç senedi de varsa (t = 59 gün), dış iskontoyla borç senedi reeskontu 180.000 × 38,75 × 59 / 36.000 = 11.431,25 TL'dir. Alacak senetlerini reeskont eden işletme bu tutarı da kayda almak zorundadır.</p>

<h2>Muhasebe kaydı</h2>
<table>
<thead><tr><th>Senet türü</th><th>Değerleme günü</th><th>İzleyen dönem başı (ters kayıt)</th></tr></thead>
<tbody>
<tr><td>Alacak senedi</td><td>657 Reeskont Faiz Giderleri (B) / 122 Alacak Senetleri Reeskontu (A)</td><td>122 Alacak Senetleri Reeskontu (B) / 647 Reeskont Faiz Gelirleri (A)</td></tr>
<tr><td>Borç senedi</td><td>322 Borç Senetleri Reeskontu (B) / 647 Reeskont Faiz Gelirleri (A)</td><td>657 Reeskont Faiz Giderleri (B) / 322 Borç Senetleri Reeskontu (A)</td></tr>
</tbody>
</table>
<p>122 ve 322 düzenleyici (bilançoda senet hesabını azaltan) hesaplardır. Örnekte 19.913,19 TL'lik alacak reeskontu 657 hesaba gider, 11.431,25 TL'lik borç reeskontu 647 hesaba gelir yazılır; dönem sonucuna net etki 8.481,94 TL gider olur. Değerleme gününü izleyen gün (31 Aralık değerlemesinde 1 Ocak, geçici dönemde ör. 30 Haziran değerlemesinde 1 Temmuz) yapılan ters kayıtla, faiz unsuru senedin tahsil veya ödendiği döneme aktarılır. Vadesi değerleme gününden itibaren bir yılı aşan senetlerin reeskontu uzun vadeli düzenleyici hesaplarda (222 ve 422) izlenir; araç bu kısmı sonuçta ayrıca belirtir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Reeskont yalnızca <strong>senede bağlı</strong> alacak ve borçlara uygulanır; senetsiz cari hesap alacakları VUK'a göre reeskonta konu olmaz.</li>
<li>Vadesi değerleme gününde veya daha önce dolmuş senetler reeskont edilmez; araç bu durumda uyarı verir.</li>
<li>Oranın değerleme gününde yürürlükte olan oran olması gerekir. TCMB oranı yıl içinde değişebileceğinden, araç girdiğiniz tarihte geçerli oranı tablodan seçer; tablonun güncelliğini sonuç notundaki tarihten kontrol edin.</li>
<li>Döviz cinsinden senetler önce değerleme günü kuruyla TL'ye çevrilir (VUK md. 280); kur farkı için <a href="/araclar/kur-farki-hesaplama">kur farkı hesaplama</a> aracını kullanabilirsiniz. Faiz oranı yazılı olmayan döviz senetlerinde VUK md. 280/3 değerleme gününde geçerli Londra Bankalar Arası Faiz Oranının (LIBOR) esas alınacağını belirtir; LIBOR'un yayımı sona erdiğinden yerine kullanılacak referans oranı ayrıca değerlendirin.</li>
<li>Reeskont, geçici vergi dönemlerinde de uygulanabilir; dönem sonları için aynı hesap tekrarlanır.</li>
<li>Tek bir senedin faizini farklı oranlarla görmek için <a href="/araclar/faiz-hesaplama">basit ve bileşik faiz hesaplama</a> aracından yararlanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 281 (alacakların değerlemesi, alacak senetlerinin değerleme gününün kıymetine ircası), md. 285 (borçların değerlemesi, borç senetlerinde zorunlu reeskont) ve md. 280 (yabancı paralar); Muhasebe Sistemi Uygulama Genel Tebliği tek düzen hesap planı (122, 322, 647, 657 hesaplar). Oranlar: TCMB "Reeskont ve Avans Faiz Oranları" tablosu; güncel oran ve 2019'dan bu yana tüm değişiklikler <a href="/oranlar/reeskont-ve-avans-faiz-orani">reeskont ve avans faiz oranı</a> sayfasındadır.</p>
HTML,
    'faq' => [
        ['q' => 'Reeskontta hangi faiz oranı kullanılır?', 'a' => 'Senette faiz oranı yazılıysa o oran, yazılı değilse TCMB\'nin resmî iskonto haddi (reeskont oranı) kullanılır. Bugün yürürlükteki oranlar ({{reeskont:baslangic}} tarihinden beri): reeskont %{{reeskont:oran}}, avans faiz oranı %{{reeskont:avans}}.'],
        ['q' => 'İç iskonto mu dış iskonto mu kullanılmalı?', 'a' => 'Kanun yöntem belirlemez. Uygulamada dış iskonto yaygındır; iç iskonto senedin peşin değerine faiz uyguladığı için daha düşük reeskont verir. Seçilen yöntemin yıllar itibarıyla tutarlı uygulanması gerekir.'],
        ['q' => 'Reeskont yapmak zorunlu mu?', 'a' => 'Hayır, alacak senetlerinin reeskontu isteğe bağlıdır. Ancak alacak senetlerini reeskont eden mükellef, borç senetlerini de reeskont etmek zorundadır (VUK md. 285).'],
        ['q' => 'Reeskont gün sayısı nasıl bulunur?', 'a' => 'Vade tarihinden değerleme günü çıkarılır. 31.12.2026 değerlemesinde 15.03.2027 vadeli senet için gün sayısı 31 + 28 + 15 = 74\'tür.'],
        ['q' => 'Reeskont kaydı ertesi yıl nasıl kapatılır?', 'a' => 'Değerleme gününü izleyen gün (31.12.2026 değerlemesinde 01.01.2027) ters kayıt yapılır: alacak senedi reeskontunda 122 hesap borçlandırılıp 647 Reeskont Faiz Gelirleri alacaklandırılır, borç senedinde 657 Reeskont Faiz Giderleri borçlandırılıp 322 hesap alacaklandırılır.'],
    ],
];
