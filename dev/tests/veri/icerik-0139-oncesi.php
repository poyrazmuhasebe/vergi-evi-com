<?php
declare(strict_types=1);

/**
 * 0139 öncesi oran sayfası metinleri: database/content/oranlar.php'deki güncel metne uygulanınca (önüne ve sonuna "\n" eklenip
 * strtr ile) 0139'un eklediği bölümler geri alınır. Eski varsayılan özetlerini (sha256) metinden yeniden kuran testler kullanır.
 * Dönüş: slug => [yeni parça => eski parça]
 */
return array (
  'sgk-taban-tavan' => 
  array (
    '<p>Ayın 19\'unda işe giren ve o ay 12 gün çalışan bir sigortalıda alt sınır 1.101,00 × 12 = 13.212,00 TL, üst sınır 9.909,00 × 12 = 118.908,00 TL\'dir. Bildirilen kazanç bu iki tutar arasında kalmalıdır; aylık 33.030 TL\'lik tabanın tamamı aranmaz.</p>
<h3>Tavanı aşan ikramiye sonraki aylara aktarılır</h3>
<p>Ücret hak edildiği aya yazılır; ikramiye, prim gibi ücret dışı ödemeler ise ödendiği ayın kazancına eklenir. Bu ödeme yüzünden tavanı aşan kısım kaybolmaz: 5510 sayılı Kanun md. 80/1-d gereği izleyen en çok iki ayın, tavanın altında kalan kazancına eklenir. Aylık brüt ücreti 250.000 TL olan çalışana Ocak 2026\'da 100.000 TL ikramiye ödenirse:</p>
<table>
<thead><tr><th>Ay</th><th>Ücret + aktarılan</th><th>Prime esas kazanç</th><th>Sonraki aya kalan</th></tr></thead>
<tbody>
<tr><td>Ocak</td><td>250.000 + 100.000 = 350.000 TL</td><td>297.270 TL</td><td>52.730 TL</td></tr>
<tr><td>Şubat</td><td>250.000 + 52.730 = 302.730 TL</td><td>297.270 TL</td><td>5.460 TL</td></tr>
<tr><td>Mart</td><td>250.000 + 5.460 = 255.460 TL</td><td>255.460 TL</td><td>0 TL</td></tr>
</tbody>
</table>
<p>İkinci ayın sonunda hâlâ aktarılamayan tutar olursa o kısım için prim hesaplanmaz.</p>
' => '<p>Ayın 19\'unda işe giren ve o ay 12 gün çalışan bir sigortalıda alt sınır 1.101,00 × 12 = 13.212,00 TL, üst sınır 9.909,00 × 12 = 118.908,00 TL\'dir. Bildirilen kazanç bu iki tutar arasında kalmalıdır; aylık 33.030 TL\'lik tabanın tamamı aranmaz.</p>
',
    '</ul>
<h2>Sık sorulan sorular</h2>
<h3>2027 SGK tavanı ne zaman belli olur?</h3>
<p>2027 brüt asgari ücreti Resmî Gazete\'de yayımlandığı gün. Günlük taban brüt asgari ücretin otuzda biri, günlük tavan bunun 9 katı, aylık tavan günlük tavanın 30 katıdır. 2026\'da hesap 33.030 / 30 = 1.101,00 TL; 1.101,00 × 9 = 9.909,00 TL; 9.909,00 × 30 = 297.270,00 TL şeklindeydi. 2027 için aynı üç adım yeni asgari ücretle tekrarlanır; ayrıca bir tavan kararı yayımlanmaz.</p>
<h3>SSK tavanı ile SGK tavanı aynı şey mi?</h3>
<p>Evet. 5510 sayılı Kanunla SSK, Bağ-Kur ve Emekli Sandığı sigortalıları tek kanunda toplandı; eski SSK\'lılar bugün 4/1-a sigortalısıdır ve "SSK tavanı" diye aranan tutar bu sayfadaki prime esas kazanç üst sınırıdır.</p>
<h3>Tavan ne zamandan beri asgari ücretin 9 katı?</h3>
<p>01.01.2026\'dan beri. 7566 sayılı Kanunun 24. maddesi 5510 sayılı Kanun md. 82\'deki "7,5" katı "9" olarak değiştirdi ve bu madde 01.01.2026\'da yürürlüğe girdi (7566 s.K. md. 38/b). 2017–2025 arasında tavan 7,5 kattı (6761 sayılı Kanun).</p>
<h3>Ay içinde eksik gün varsa tavan nasıl uygulanır?</h3>
<p>Kanun sınırı günlük kazanç üzerinden koyar; ayın tavanı günlük tavanın prim gün sayısıyla çarpımıdır. 2026\'da 20 gün çalışılan ayda tavan 9.909,00 × 20 = 198.180,00 TL\'dir.</p>
' => '</ul>
',
    '<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a>, md. 80/1-d (ücret dışı ödemelerin aktarılması) ve md. 82 (prime esas kazanç sınırları)</li>
<li>7566 sayılı Kanun md. 23 (işveren payı), md. 24 (tavanın 9 kat olması) ve md. 38 (yürürlük) (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025, sayı 33112</a>)</li>
' => '<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a>, md. 82 (prime esas kazanç sınırları)</li>
<li>7566 sayılı Kanun (tavanın asgari ücretin 9 katı olması, işveren payı)</li>
',
    '</ul>
<p>Son kontrol: 19.12.2026</p>
' => '</ul>
<p>Son kontrol: 22.11.2026</p>
',
  ),
  'amortisman-oranlari-faydali-omur' => 
  array (
    '<p>Gaz türbinleri satırı 458 Sıra No.lu Tebliğ ile 15 yıl olarak değiştirilmiştir; bazı eski derlemelerde bu satır 5 yıl %20 olarak geçmektedir.</p>
<h2>Sık aranan kıymetlerin süreleri</h2>
<table>
<thead><tr><th>Kıymet (liste sıra no)</th><th>Faydalı ömür</th><th>Normal oran</th></tr></thead>
<tbody>
<tr><td>Fabrika, atölye, garaj binası; beton, kârgir (1.2.1)</td><td>40 yıl</td><td>%2,5</td></tr>
<tr><td>İşyerinde kullanılan mobilya, masa, dolap ve diğer demirbaşlar (3.1)</td><td>5 yıl</td><td>%20</td></tr>
<tr><td>Televizyonlar (3.2)</td><td>5 yıl</td><td>%20</td></tr>
<tr><td>Cep telefonu (3.3)</td><td>3 yıl</td><td>%33,33</td></tr>
<tr><td>Buzdolabı, derin dondurucu; merkezi mutfak (3.10.4)</td><td>10 yıl</td><td>%10</td></tr>
<tr><td>Kuzine ve yer ocakları (3.10.7)</td><td>15 yıl</td><td>%6,66</td></tr>
<tr><td>Çamaşır yıkama ve sıkma makineleri; merkezi çamaşırhane (3.11.1)</td><td>10 yıl</td><td>%10</td></tr>
<tr><td>Kişisel bilgisayar, sunucu (4.1)</td><td>4 yıl</td><td>%25</td></tr>
<tr><td>Bilgisayar yazılımları (4.3)</td><td>3 yıl</td><td>%33,33</td></tr>
<tr><td>Otomobiller ve taksiler (6.1)</td><td>5 yıl</td><td>%20</td></tr>
<tr><td>Haklar: imtiyaz, patent, lisans, kullanım hakkı ve benzerleri (55)</td><td>15 yıl</td><td>%6,66</td></tr>
<tr><td>Özel maliyetler, kira süresi belli olmayan (56)</td><td>5 yıl</td><td>%20</td></tr>
<tr><td>Araştırma-geliştirme harcamaları (57)</td><td>5 yıl</td><td>%20</td></tr>
</tbody>
</table>
<p>Tablet, kahve makinesi gibi bazı kıymetler listede adıyla geçmez; bunlar için kıymetin kullanıldığı faaliyet grubundaki satır ya da grubun "diğer" satırı seçilir. Azalan bakiyeler oranı her satırda normal oranın iki katıdır, ancak %50\'yi aşamaz.</p>
<h2>Doğrudan gider yazma sınırı</h2>
<p>VUK md. 313\'e göre işletmede kullanılan ve değeri sınırı aşmayan alet, edevat, mefruşat ve demirbaşlar amortismana tabi tutulmadan doğrudan gider yazılabilir. Sınır 2026 için 12.000 TL\'dir (2025\'te 9.900 TL); her yıl yeniden değerleme oranıyla güncellenir, tarihçesi <a href="/oranlar/defter-tutma-hadleri">defter tutma hadleri</a> sayfasındaki tabloda yer alır. İktisadi ve teknik bakımdan bütünlük gösteren kıymetlerde sınır tek tek değil topluca uygulanır.</p>
<p>Örnek: 2026\'da 11.500 TL\'ye alınan yazıcı doğrudan gider yazılabilir. 100.000 TL\'ye alınan bilgisayar ise sınırı aştığı için 4 yıllık ömürle amortismana tabidir: normal yöntemde her yıl 25.000 TL; azalan bakiyeler yönteminde %50 oranla 2026\'da 50.000 TL, 2027\'de 25.000 TL, 2028\'de 12.500 TL ve son yıl kalan 12.500 TL ayrılır. Yıl yıl tablo için <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> aracı kullanılabilir.</p>
' => '<p>Gaz türbinleri satırı 458 Sıra No.lu Tebliğ ile 15 yıl olarak değiştirilmiştir; bazı eski derlemelerde bu satır 5 yıl %20 olarak geçmektedir.</p>
',
    '</ul>
<h2>Sık sorulan sorular</h2>
<h3>Yıl ortasında alınan kıymete tam yıl amortisman ayrılır mı?</h3>
<p>Evet. VUK md. 320\'ye göre amortisman kıymetin aktife girdiği yıldan başlar ve o yıl için tam ayrılır. İstisna binek otomobillerdir: aktife girdiği yıl için kalan ay kadar (ay kesri tam ay sayılır) amortisman ayrılır, ayrılmayan tutar son yılda gider yazılır. 7338 sayılı Kanunla eklenen fıkraya göre dileyen mükellef, binek otomobiller dışındaki yeni kıymetlerde kullanıma hazır olduğu günden başlayarak gün esasıyla da amortisman ayırabilir; bu yöntem seçildikten sonra vazgeçilemez.</p>
<h3>Listedeki süreden daha uzun sürede amortisman ayrılabilir mi?</h3>
<p>Evet. VUK md. 320\'nin dördüncü fıkrası, listedeki faydalı ömürden kısa olmamak, bu sürenin iki katını ve 50 yılı aşmamak şartıyla süreyi mükellefin belirlemesine izin verir; her yıl aynı oran uygulanır. Tercih kıymetin envantere alındığı geçici vergi dönemi sonunda yapılır ve sonradan değiştirilemez. Örneğin 4 yıllık bilgisayar en çok 8 yılda (%12,5) itfa edilebilir.</p>
<h3>Bina amortisman oranı kaçtır?</h3>
<p>İdare binası, dükkân, yazıhane gibi beton ya da kârgir binalarda 50 yıl, %2\'dir (1.1.1). Fabrika, atölye ve garaj gibi binalarda beton ve kârgir yapı için 40 yıl, %2,5\'tir (1.2.1). Yarı kârgir ve ahşap binaların süreleri daha kısadır; tabloda "1." ile başlayan satırlar binaları kapsar. Arsa ve arazi amortismana tabi değildir (VUK md. 314).</p>
<h3>Kiralık işyerine yapılan tadilat hangi oranla amortismana tabi?</h3>
<p>Kiracının kiralanan binaya yaptığı harcamalar özel maliyet bedelidir. Kira süresi belliyse faydalı ömür kira süresidir (VUK md. 327); süre belli değilse listedeki 56. satıra göre 5 yıl, %20 uygulanır.</p>
' => '</ul>
',
    '<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 313 (doğrudan gider yazma sınırı), md. 315 ve mük. md. 315, md. 320 (amortisman süresinin başlangıcı, gün esası ve süre seçimi; 7338 sayılı Kanunla değişik), md. 327 (özel maliyet bedelleri)</li>
' => '<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>, md. 315 ve mük. md. 315</li>
',
    '</ul>
<p>389, 439, 458, 506 ve 576 Sıra No.lu tebliğlerle değişen satırlar Resmî Gazete metniyle karşılaştırılmıştır. VUK md. 313 ve 320 metni mevzuat.gov.tr\'deki güncel metinden okunmuştur. Son kontrol: 19.12.2026</p>
' => '</ul>
<p>389, 439, 458, 506 ve 576 Sıra No.lu tebliğlerle değişen satırlar Resmî Gazete metniyle karşılaştırılmıştır. Son kontrol: 02.12.2026</p>
',
  ),
  'defter-tutma-hadleri' => 
  array (
    '</table>
<h3>Haddi aşan işletme 2027\'de bilanço esasına geçer mi?</h3>
<p>Had aşımı tek başına geçiş sebebi değildir; VUK md. 180\'deki iki durumdan biri gerekir. <a href="/araclar/defter-tutma-usulu-tespiti">Defter tutma usulü tespiti</a> aracının iki örnek için sonucu:</p>
<table>
<thead><tr><th>İşletme hesabındaki tüccar</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>2026 satışı 4.300.000 TL</td><td>4.300.000 / 3.500.000 = 1,229; haddi %20\'den fazla aştı</td><td>1.1.2027\'de bilanço esası</td></tr>
<tr><td>2026 satışı 3.800.000 TL, 2025 satışı 3.000.000 TL</td><td>2026\'da 3.500.000, 2025\'te 2.800.000 TL\'lik had iki yıl üst üste aşıldı (%8,6 ve %7,1)</td><td>1.1.2027\'de bilanço esası</td></tr>
<tr><td>2026 satışı 3.800.000 TL, 2025 satışı 2.700.000 TL</td><td>Yalnız 2026\'da, %20\'nin altında aşım</td><td>İşletme hesabı devam eder</td></tr>
</tbody>
</table>
' => '</table>
',
    '<p>Fatura sınırının yıllara göre tablosu <a href="/oranlar/fatura-duzenleme-siniri">fatura düzenleme sınırı</a> sayfasındadır. 2027 tutarları 2026 yeniden değerleme oranına (%27,83) göre belirlenir ve tebliğle ilan edilir; bkz. <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a>.</p>
<h2>Sık sorulan sorular</h2>
<h3>2023 yılında defter tutma hadleri neydi?</h3>
<p>2023 için alışlarda 890.000 TL, satışlarda 1.270.000 TL, hizmet işlerinde 440.000 TL\'dir (544 Sıra No.lu VUK Genel Tebliği, <a href="https://www.resmigazete.gov.tr/eskiler/2022/12/20221230M2.htm">Resmî Gazete 30.12.2022, sayı 32059, 2. mük.</a>). 2022\'den bugüne her yılın hadleri yukarıdaki tabloda; 2022 öncesindeki yıllar bu sayfada yer almaz.</p>
<h3>e-Defter için ayrı bir had var mı?</h3>
<p>Bilanço esasına göre defter tutanlar 2025\'ten itibaren e-Defter tutar; hadleri aşıp sınıf değiştirerek geçen tüccar için zorunluluk geçiş tarihinde başlar (Elektronik Defter Genel Tebliği Sıra No: 1, 3.2.1/3 ve 3.2.6/3; Sıra No: 5 ile eklendi). Bu yüzden 2027\'de bilanço esasına geçen tüccarın e-Defter başlangıcı da 1.1.2027\'dir. Ayrıntı: <a href="/rehber/bilanco-esasina-gecis-2027">2027\'de bilanço esasına geçiş</a>.</p>
<h3>Hadde eşit iş hacmi bilanço esasını gerektirir mi?</h3>
<p>Hayır. Kanun hadleri "aşanlar" der; satışı tam 3.500.000 TL olan tüccar 2026 için haddi aşmış sayılmaz.</p>
' => '<p>Fatura sınırının yıllara göre tablosu <a href="/oranlar/fatura-duzenleme-siniri">fatura düzenleme sınırı</a> sayfasındadır. 2027 tutarları 2026 yeniden değerleme oranına (%27,83) göre belirlenir ve tebliğle ilan edilir; bkz. <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a>.</p>
',
  ),
);
