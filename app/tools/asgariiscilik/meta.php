<?php
declare(strict_types=1);

return [
    'slug' => 'asgari-iscilik-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'SGK Asgari İşçilik Hesaplama (İnşaat)',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'users',
    'short_desc' => 'Özel bina inşaatı ve ihale işlerinde SGK asgari işçilik tutarını, eksik işçilik farkını ve fark primini 2026 ÇŞB birim maliyetleriyle hesaplayın.',
    'intro' => 'Asgari işçilik, bir inşaat ya da ihale işinin yapılabilmesi için SGK\'ya bildirilmesi gereken en az işçilik tutarıdır; bildirilen kazanç bunun altında kalırsa fark için prim istenir. İnşaat maliyeti ÇŞB yapı yaklaşık birim maliyetinden, ihale işlerinde hakediş tutarından yola çıkar.',
    'content' => <<<'HTML'
<h2>Asgari işçilik nedir?</h2>
<p>Asgari işçilik, bir inşaat ya da ihale işinin yapılabilmesi için gereken en az işçilik tutarıdır. 5510 sayılı Kanun'un 85. maddesine göre özel nitelikteki inşaatlarda ve kamu ihalesiyle yaptırılan işlerde SGK, yeterli işçilik bildirilip bildirilmediğini araştırır. Bildirilen prime esas kazançlar asgari işçilikten azsa aradaki fark için prim, gecikme cezası ve gecikme zammıyla birlikte tahakkuk ettirilir. İlişiksizlik belgesi de bu araştırmanın sonucuna bağlıdır.</p>

<h2>Asgari işçilik nasıl hesaplanır?</h2>
<ol>
<li><strong>Birim maliyet:</strong> Çevre, Şehircilik ve İklim Değişikliği Bakanlığının yıllık "Yapı Yaklaşık Birim Maliyetleri" tebliğinden yapı sınıfının metrekare bedeli alınır. Aynı yıl içinde başlayıp biten işte bitiş yılının bedeli kullanılır. Birden fazla yıla yayılan işte bitiş yılı hariç, başlangıç yılından itibaren yılların bedellerinin aritmetik ortalaması alınır (SSİY md. 111/6, 16.05.2026 değişikliği).</li>
<li><strong>İnşaat maliyeti:</strong> ruhsattaki yapı alanı × birim maliyet.</li>
<li><strong>Oran:</strong> Oran yapı sınıfına göre değil, SGK Asgari İşçilik Tespit Komisyonu tebliğinin ekindeki iş türü listesine göre belirlenir (betonarme karkas %9, yığma %12, prefabrik %7 gibi). Ünite araştırmasında oranın %25 eksiği uygulanır; %9 için %6,75. Tescil edilmemiş ya da hiç işçilik bildirilmemiş işte eksiltme yapılmaz.</li>
<li><strong>Fark:</strong> bildirilmesi gereken işçilik − bildirilen prime esas kazanç. Sonuç sıfırın altındaysa yeterli işçilik bildirilmiştir.</li>
<li><strong>Fark prim:</strong> fark × (SGK işçi %14 + işsizlik işçi %1 + SGK işveren %21,75 + işsizlik işveren %2) = fark × %38,75 (2026). Gecikme cezası ve gecikme zammı ayrıca hesaplanır.</li>
</ol>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>İnşaat maliyeti</td><td>alan (m²) × birim maliyet (TL/m²)</td></tr>
<tr><td>Uygulanan oran</td><td>iş türü oranı × 0,75 (tescilsiz işte × 1)</td></tr>
<tr><td>Gereken işçilik (özel inşaat)</td><td>Σ ruhsat maliyeti × uygulanan oran</td></tr>
<tr><td>Gereken işçilik (ihale)</td><td>KDV hariç hakediş × uygulanan oran</td></tr>
<tr><td>Fark işçilik</td><td>max(0, gereken − bildirilen)</td></tr>
<tr><td>Fark prim</td><td>fark × %38,75</td></tr>
</tbody>
</table>
<p>2026 birim maliyetlerinden bazıları (RG 03.02.2026/33157): II-A 8.100 TL, III-A 19.800 TL, III-B 21.050 TL, III-C 23.400 TL, IV-A 26.450 TL, IV-C 40.500 TL, V-E 103.500 TL/m². Araçtaki tablo 2021–2026 tebliğlerinin tüm sınıflarını içerir; bir yılda birden çok tebliğ yayımlandıysa yılın son tebliği alınır: 2025 (RG 31.01.2025/32799), 2024 (RG 20.02.2024/32466), 2023/2 (RG 12.08.2023/32277), 2022/3 (RG 13.09.2022/31952), 2021 (RG 24.03.2021/31433). 2024 ve önceki tebliğlerde I-C, I-D, III-C ve V-E grupları yoktur; bu sınıflarla 2025'ten önce başlayan işlerde ve 2021'den önceki yıllarda birim maliyeti satırda elle girin. 2022 ya da 2023 içinde başlayıp 1 Temmuz'dan önce biten işlerde o yılın ilk tebliği geçerlidir; bu durumda da birim maliyeti elle girin. Tablo, iş türü oranları ve eksiltme oranı yeni tebliğ ve genelgeler yayımlandığında güncellenir.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Örnek 1 (SGK Genelgesi 2026/16, iki ruhsat):</strong> 500 m² II-A iksa ruhsatı (oran %6 → %4,5): 500 × 8.100 = 4.050.000 TL × %4,5 = 182.250 TL. 4.000 m² III-C ruhsatı (%9 → %6,75): 93.600.000 × %6,75 = 6.318.000 TL. Gereken toplam 6.500.250 TL; bildirilen 6.000.000 TL olduğundan <strong>fark işçilik 500.250 TL</strong>, fark prim 500.250 × %38,75 = 193.846,88 TL. İş 2026'da başlayıp 22.04.2027'de bittiği için yalnız 2026 bedeli kullanılır.</p>
<p><strong>Örnek 2 (çok yıllı iş):</strong> 9.000 m² III-B konut, başlangıç 01.12.2023, bitiş 20.05.2026. Birim maliyet (9.000 + 14.400 + 18.200) / 3 = 13.866,66 TL; gereken 9.000 × 13.866,66 × %6,75 = <strong>8.423.995,95 TL</strong>. Bildirilen 12.000.000 TL olduğu için fark yoktur.</p>
<p><strong>Örnek 3 (müstakil ev):</strong> 180 m² III-B, yığma (%12 → %9), 2026 içinde başlayıp bitti, bildirilen 250.000 TL. Maliyet 3.789.000 TL, gereken 341.010 TL, <strong>fark 91.010 TL</strong>, fark prim 35.266,38 TL. Tescilsiz işte eksiltme olmadığından gereken 454.680 TL olurdu.</p>
<p><strong>Örnek 4 (ihale):</strong> %9 oranlı işte 10.000.000 TL hakediş için bildirilmesi gereken işçilik 675.000 TL.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Oranı yapı sınıfından seçmek:</strong> Yapı sınıfı yalnız birim maliyeti belirler; oran iş türünden gelir.</li>
<li><strong>Emlak vergisi m² bedelini kullanmak:</strong> Emlak vergisindeki bina metrekare normal inşaat maliyetleri ayrı bir tablodur; asgari işçilikte ÇŞB yapı yaklaşık birim maliyetleri kullanılır.</li>
<li><strong>Çok yıllı işte bitiş yılını ortalamaya katmak:</strong> Ortalamaya başlangıç yılından bitişten önceki yıla kadar olan yıllar girer.</li>
<li><strong>Tescilsiz işte eksiltme uygulamak:</strong> 16.05.2026'dan itibaren tescilsiz ya da işçilik bildirilmemiş işlerde %25 eksiltme yapılmaz.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 (prim oranları), md. 85 (asgari işçilik), md. 89 (gecikme cezası ve zammı).</li>
<li>Sosyal Sigorta İşlemleri Yönetmeliği md. 110, 111, 112 (<a href="https://www.resmigazete.gov.tr/eskiler/2010/05/20100512.htm">RG 12.05.2010/27579</a>; değişiklik <a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260516.htm">RG 16.05.2026/33255</a>).</li>
<li>Asgari İşçilik Oranlarını Gösterir Tebliğ ve Ek-1 listesi (son değişiklik <a href="https://www.resmigazete.gov.tr/eskiler/2023/03/20230322.htm">RG 22.03.2023/32140</a>).</li>
<li>2026 Yılı Yapı Yaklaşık Birim Maliyetleri Hakkında Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2026/02/20260203.htm">RG 03.02.2026/33157</a>).</li>
<li>SGK Genelgesi 2011/13 ve değişiklikleri (2026/3, 2026/16).</li>
</ul>
<p>Hesaplama bilgilendirme amaçlıdır; kesin tutarı SGK ünitesi ya da inceleme raporu belirler. Kısmi ilişiksizlik, safha araştırması, tadilat ve yıkım işleri, faturalı işçilik mahsubu, gecikme cezası ve zammı, idari para cezası bu hesabın kapsamı dışındadır. 2027 birim maliyetleri yayımlanmadan 2027 içinde başlayıp biten iş için tablo değeri yoktur. Sınıf tanımları 2025 tebliğinde yeniden düzenlendi; çok yıllı ortalamada her yılın aynı adlı grubu kullanılır (tebliğ md. 2/2). Son kontrol: 01.12.2026.</p>
<p>İlgili araçlar: <a href="/araclar/sgk-primi-hesaplama">SGK Primi Hesaplama</a>, <a href="/araclar/gecikme-zammi-hesaplama">Gecikme Zammı Hesaplama</a>, <a href="/araclar/isveren-maliyeti-hesaplama">İşveren Maliyeti Hesaplama</a>, <a href="/araclar/emlak-vergisi-hesaplama">Emlak Vergisi Hesaplama</a>.</p>
HTML,
    'faq' => [
        ['q' => 'Asgari işçilik oranı nasıl belirlenir?', 'a' => 'SGK Asgari İşçilik Tespit Komisyonunun tebliğ ekindeki listede iş türüne göre belirlenir. Betonarme karkas bina inşaatında %9, yığma inşaatta %12, prefabrik binada %7\'dir. Listede olmayan işin oranını komisyon belirler.'],
        ['q' => 'Neden %9 yerine %6,75 uygulanıyor?', 'a' => 'Sosyal Sigorta İşlemleri Yönetmeliği md. 111/1\'e göre ünite araştırmasında liste oranının %25 eksiği uygulanır. Tescil edilmemiş ya da hiç işçilik bildirilmemiş işlerde bu eksiltme yapılmaz.'],
        ['q' => 'Birden fazla yıla yayılan inşaatta hangi birim maliyet kullanılır?', 'a' => '16.05.2026\'dan itibaren bitiş yılı hariç olmak üzere başlangıç yılından itibaren yılların birim maliyetlerinin aritmetik ortalaması alınır. Aynı yıl içinde biten işte bitiş yılının birim maliyeti kullanılır.'],
        ['q' => 'Fark prim oranı neden %38,75?', 'a' => '2026 oranlarıyla SGK işçi payı %14, işsizlik işçi payı %1, SGK işveren payı %21,75 ve işsizlik işveren payı %2\'nin toplamıdır. Fark işçilik priminde Hazine teşviki uygulanmaz.'],
        ['q' => 'İnşaat maliyeti çıktısı gerçek maliyet midir?', 'a' => 'Hayır. ÇŞB birim maliyetleri KDV hariç, arsa, peyzaj ve altyapı hariç yaklaşık bedellerdir; piyasa maliyetinden farklı olabilir.'],
        ['q' => 'Eksik işçilik primi ne zamana mal edilir?', 'a' => 'Yönetmelik md. 112\'ye göre prim iş bitim tarihinin bulunduğu aya mal edilir ve gecikme cezası ile gecikme zammıyla birlikte tebliğ edilir. Gecikme tutarı için gecikme zammı aracını kullanabilirsiniz.'],
        ['q' => 'İhale işlerinde asgari işçilik nasıl hesaplanır?', 'a' => 'KDV hariç hakediş tutarı, iş türünün oranının %25 eksiğiyle çarpılır. %9 oranlı işte 10.000.000 TL hakediş için 675.000 TL işçilik bildirilmesi gerekir.'],
    ],
    'settings' => [
        ['asgariiscilik_birim_maliyet', '[[2026,"I-A",2600],[2026,"I-B",3900],[2026,"I-C",4200],[2026,"I-D",4800],[2026,"II-A",8100],[2026,"II-B",12500],[2026,"II-C",15100],[2026,"III-A",19800],[2026,"III-B",21050],[2026,"III-C",23400],[2026,"IV-A",26450],[2026,"IV-B",33900],[2026,"IV-C",40500],[2026,"V-A",42350],[2026,"V-B",43850],[2026,"V-C",48750],[2026,"V-D",53500],[2026,"V-E",103500],[2025,"I-A",2100],[2025,"I-B",3050],[2025,"I-C",3300],[2025,"I-D",3900],[2025,"II-A",6600],[2025,"II-B",10200],[2025,"II-C",12400],[2025,"III-A",17100],[2025,"III-B",18200],[2025,"III-C",19150],[2025,"IV-A",21500],[2025,"IV-B",27500],[2025,"IV-C",32600],[2025,"V-A",34400],[2025,"V-B",35600],[2025,"V-C",39500],[2025,"V-D",43400],[2025,"V-E",86250],[2024,"I-A",1450],[2024,"I-B",2100],[2024,"II-A",3500],[2024,"II-B",5250],[2024,"II-C",7750],[2024,"III-A",12250],[2024,"III-B",14400],[2024,"IV-A",15300],[2024,"IV-B",17400],[2024,"IV-C",18700],[2024,"V-A",21300],[2024,"V-B",22250],[2024,"V-C",24300],[2024,"V-D",26800],[2023,"I-A",1050],[2023,"I-B",1550],[2023,"II-A",2600],[2023,"II-B",3800],[2023,"II-C",5350],[2023,"III-A",7500],[2023,"III-B",9000],[2023,"IV-A",10200],[2023,"IV-B",12050],[2023,"IV-C",12450],[2023,"V-A",13800],[2023,"V-B",16250],[2023,"V-C",18100],[2023,"V-D",21400],[2022,"I-A",650],[2022,"I-B",990],[2022,"II-A",1650],[2022,"II-B",2400],[2022,"II-C",2685],[2022,"III-A",3450],[2022,"III-B",4650],[2022,"IV-A",4950],[2022,"IV-B",5900],[2022,"IV-C",6400],[2022,"V-A",7700],[2022,"V-B",9350],[2022,"V-C",10300],[2022,"V-D",12150],[2021,"I-A",255],[2021,"I-B",390],[2021,"II-A",640],[2021,"II-B",940],[2021,"II-C",1030],[2021,"III-A",1360],[2021,"III-B",1800],[2021,"IV-A",1920],[2021,"IV-B",2300],[2021,"IV-C",2480],[2021,"V-A",2970],[2021,"V-B",3600],[2021,"V-C",4000],[2021,"V-D",4700]]', 'Asgari işçilik: ÇŞB yapı yaklaşık birim maliyetleri (JSON: [yıl, sınıf, TL/m²]; yeni yılın tebliği yayımlanınca satır ekleyin)', 65],
        ['asgariiscilik_is_turleri', '[["Betonarme karkas inşaat (inşaat, mekanik, elektrik komple)",9],["Binanın kaba inşaatı (karkas, çatı, duvarlar)",7],["Çelik konstrüksiyon bina, hangar, fabrika",9],["İksa: ahşap veya çelik",8],["İksa: fore kazıklı veya palplanşlı",6],["İnce inşaat (kabası biten inşaatın tamamlanması)",10],["Kat karşılığı inşaat: konvansiyonel",9],["Kat karşılığı inşaat: tünel kalıp",7.3],["Prefabrik bina inşaatı (komple)",7],["Tünel kalıp sistemiyle inşaat (komple)",7],["Tünel kalıp, çevre düzenleme dahil",7.3],["Yığma inşaat (komple)",12],["Cami inşaatı",10],["Kapalı garaj inşaatı",9]]', 'Asgari işçilik: iş türleri ve oranları (JSON: [ad, oran %]; tebliğ Ek-1 listesinden seçme)', 65],
        ['asgariiscilik_eksiltme', '25', 'Asgari işçilik: ünite araştırmasında oran eksiltmesi (%; SSİY md. 111/1)', 65],
    ],
];
