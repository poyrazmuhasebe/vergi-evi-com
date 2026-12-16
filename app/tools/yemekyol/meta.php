<?php
declare(strict_types=1);

return [
    'slug' => 'yemek-ve-yol-istisnasi-hesaplama',
    'name' => 'Yemek ve Yol İstisnası Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'wallet',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Yemek ve yol yardımı kural olarak ücrettir; yalnız belli bir günlük tutara kadar olan kısmı istisnadır, aşan kısım brüt ücrete eklenir. Kartla, nakit ya da işyerinde sağlanan yardımın gelir vergisi ve SGK istisnası 2026 günlük tutarlarıyla ayrı ayrı izlenir.',
    'content' => <<<'HTML'
<h2>Yemek ve yol istisnası nedir?</h2>
<p>İşverenin çalışana sağladığı yemek ve işe gidiş-geliş (yol) menfaatleri kural olarak ücrettir. Gelir Vergisi Kanunu'nun 23. maddesi bu menfaatlerin belirli bir günlük tutara kadar olan kısmını gelir vergisinden, 5510 sayılı Kanunun 80. maddesi de yemek bedelini belirli tutara kadar SGK priminden istisna tutar. İstisnayı aşan kısım bordroda brüt ücrete eklenir; gelir vergisi, damga vergisi ve (SGK sınırını aşıyorsa) prim hesaplanır.</p>

<h2>2026 günlük tutarları</h2>
<table>
<thead><tr><th>Ödeme şekli</th><th>Gelir vergisi istisnası</th><th>SGK prim istisnası</th></tr></thead>
<tbody>
<tr><td>İşyerinde verilen yemek</td><td>Tutar sınırı yok</td><td>Tutar sınırı yok</td></tr>
<tr><td>Yemek kartı, kupon, çek</td><td>300 TL (KDV hariç; KDV dahil 330 TL)**</td><td>300 TL</td></tr>
<tr><td>Nakit yemek bedeli</td><td>300 TL</td><td>300 TL</td></tr>
<tr><td>İşverenin servis hizmeti</td><td>Tutar sınırı yok</td><td>Prime tabi değil</td></tr>
<tr><td>Toplu taşıma kartı, bilet</td><td>158 TL</td><td>Tartışmalı: araçta varsayılan prime tabi, isteğe bağlı prim dışı*</td></tr>
<tr><td>Nakit yol parası</td><td>İstisna yok</td><td>Prime tabi (5510 md. 80/1-c; SGK 2020/20 Genelgesi)</td></tr>
</tbody>
</table>
<p>Gelir vergisi tutarları 332 Seri No.lu Gelir Vergisi Genel Tebliği ile belirlenmiştir (GVK md. 23/1-8 yemek, 23/1-10 işyerine gidiş-geliş). SGK yemek istisnası, 7577 sayılı Kanunla 5510 sayılı Kanunun 80. maddesine eklenen hükümle 17.04.2026'dan itibaren günlük 300 TL'dir; SGK 2026/12 sayılı Genelge uygulamanın ayrıntılarını açıklar. 16.04.2026'ya kadar olan günlerde ise SGK 2024/17 sayılı Genelge uygulanır: yalnız yemekte kullanılabilen kart, kupon ve çeke yüklenen tutarın tamamı prim dışıdır; nakit ödemede ve başka amaçla da harcanabilen kartlarda günlük 158 TL'ye kadar kısım prim dışıdır. Nisan 2026 gibi iki dönemi kapsayan bir ayda 1–16 Nisan ve 17–30 Nisan günlerini ayırıp aracı iki kez çalıştırın. İstisnalar yalnızca <strong>fiilen çalışılan günler</strong> için geçerlidir; yıllık izin ve raporlu günler sayılmaz.</p>
<p>* Nakit olarak ödenen yol parası, 5510 sayılı Kanunun 80. maddesinin birinci fıkrasının (c) bendi ve SGK 2020/20 sayılı Genelge uyarınca prime esas kazanca dahildir. Toplu taşıma kartının veya biletinin SGK karşısındaki durumu ise açık bir kanun hükmüne değil, ayni yardım yorumuna dayanır; bazı yorumlar kartı tamamen prim dışı, bazıları günlük 158 TL'yi aşan kısmı ya da tamamını prime tabi saymaktadır. Bu yüzden araç tutucu yaklaşımla kart ve bilet tutarını varsayılan olarak prime tabi sayar; "Toplu taşıma kartını/biletini SGK'da prim dışı say" seçeneğini işaretlerseniz ayni yardım görüşüne göre tamamı prim dışı tutulur. Uygulamada farklı görüşler bulunduğundan sonucu bu yönüyle kontrol edin.</p>
<p>** Kartta 330 TL karşılaştırması, karta yüklenen tutarın restoran harcamasının KDV'sini içerdiği yorumuna dayanır. Araçta yüklemeyi KDV dahil mi KDV hariç mi girdiğinizi seçersiniz: KDV dahil tutar 300 × 1,10 = 330 TL ile, KDV hariç tutar 300 TL ile karşılaştırılır.</p>

<h2>Hesaplama formülü</h2>
<ul>
<li><code>Günlük istisna = en düşük (günlük ödeme, günlük sınır)</code></li>
<li><code>Aylık istisna = günlük istisna × çalışılan gün</code></li>
<li><code>Ücrete eklenen = aylık ödeme − aylık istisna</code></li>
<li><code>Damga vergisi = ücrete eklenen × binde 7,59</code></li>
</ul>
<p>Damga vergisi hesabı, çalışanın ücretinin asgari ücret veya üzerinde olduğunu ve asgari ücret istisnasının başka kalemlerle kullanıldığını varsayar; kısmi süreli çalışanda asgari ücret damga istisnası nedeniyle gerçek tutar daha düşük çıkabilir.</p>
<p>Kartlı yemek ödemesinde yükleme tutarı KDV dahil girildiyse gelir vergisi sınırı 300 × 1,10 = 330 TL olarak, KDV hariç girildiyse 300 TL olarak karşılaştırılır.</p>

<h2>Örnek hesaplama</h2>
<p>Ay içinde 22 gün çalışan bir personelin kartına günlük 400 TL (KDV dahil) yemek bedeli ve toplu taşıma kartına günlük 200 TL yükleniyor. Toplu taşıma kartı SGK'da varsayılan olarak prime tabi sayılmıştır.</p>
<table>
<thead><tr><th></th><th>Yemek</th><th>Yol</th><th>Toplam</th></tr></thead>
<tbody>
<tr><td>Aylık ödeme</td><td>8.800,00</td><td>4.400,00</td><td>13.200,00</td></tr>
<tr><td>Gelir vergisi istisnası</td><td>7.260,00</td><td>3.476,00</td><td>10.736,00</td></tr>
<tr><td>Ücrete eklenen</td><td>1.540,00</td><td>924,00</td><td>2.464,00</td></tr>
<tr><td>SGK istisnası</td><td>6.600,00</td><td>0,00</td><td>6.600,00</td></tr>
<tr><td>SGK primine tabi</td><td>2.200,00</td><td>4.400,00</td><td>6.600,00</td></tr>
</tbody>
</table>
<p>Yemekte gelir vergisi istisnası 330 × 22 = 7.260 TL, SGK istisnası 300 × 22 = 6.600 TL'dir. Yolda gelir vergisi istisnası 158 × 22 = 3.476 TL'dir; kartı SGK'da prim dışı sayma seçeneği işaretlenirse yolun 4.400 TL'si de prim dışı olur ve SGK primine tabi toplam 2.200 TL'ye iner. Yükleme KDV hariç girilseydi yemekte gelir vergisi istisnası 300 × 22 = 6.600 TL, ücrete eklenen 2.200 TL olurdu. Ücrete eklenen 2.464 TL için damga vergisi 2.464 × binde 7,59 = 18,70 TL olur. Aynı personele yemek bedeli nakit olarak günlük 350 TL ödenseydi istisna her iki açıdan 300 × 22 = 6.600 TL, ücrete eklenen 1.100 TL olurdu.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>İşyerinde yemek verilen günler için ayrıca ödenen yemek bedelinin tamamı ücrettir. SGK Genelgesindeki örnekte 12 gün işyerinde yemek yiyen ve kalan 10 gün için 4.000 TL nakit alan işçide 10 × 300 = 3.000 TL istisna, 1.000 TL prime tabidir.</li>
<li>Yemek bedeli asgari ücrete ek olarak ödenir; brüt asgari ücretin içinde gösterilemez.</li>
<li>Yol istisnası, işveren servis sağlamıyorsa ve ödeme toplu taşıma kartı, bileti veya benzeri ödeme araçlarıyla yapılıyorsa uygulanır. Nakit yol parası tutarı ne olursa olsun ücrettir ve prime tabidir (5510 md. 80/1-c; SGK 2020/20 Genelgesi).</li>
<li>Ücrete eklenen tutarın gelir vergisi, çalışanın kümülatif matrahına göre bordroda hesaplanır. Toplam etkiyi görmek için <a href="/araclar/maas-hesaplama">maaş hesaplama</a> aracını kullanabilirsiniz.</li>
<li>Tutarlar her yıl yeniden değerleme oranıyla güncellenir; 2027 tutarları açıklandığında parametreler güncellenecektir.</li>
</ul>

<p>Geçici görev yolluklarında ödenen gündelikler için <a href="/araclar/harcirah-hesaplama">harcırah hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 23/1-8 ve 23/1-10; Gelir Vergisi Genel Tebliği Seri No: 332 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 33124 5. mükerrer</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80/1-b-9 (7577 sayılı Kanunla eklendi, <a href="https://www.resmigazete.gov.tr/eskiler/2026/04/20260417.htm">Resmî Gazete 17.04.2026, 33227</a>); 5510 sayılı Kanun md. 80/1-c ve SGK 2020/20 sayılı Genelge (nakit yol parası); SGK 2026/12 sayılı Genelge (07.05.2026) ve 2024/17 sayılı Genelge; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo (GVK 23. maddedeki ücretlere ilişkin kâğıtlar). Son kontrol tarihi: 24.11.2026.</p>
HTML,
    'faq' => [
        ['q' => '2026 yemek istisnası ne kadar?', 'a' => 'Gelir vergisi açısından günlük 300 TL\'dir (KDV hariç); yemek kartında bu tutar KDV dahil 330 TL\'ye karşılık gelir. SGK açısından 17.04.2026\'dan itibaren günlük 300 TL\'dir; öncesinde yalnız yemekte kullanılabilen kartın tamamı prim dışı, nakitte günlük 158 TL idi.'],
        ['q' => 'Nakit ödenen yemek parası istisnadan yararlanır mı?', 'a' => 'Evet. 7420 sayılı Kanunla 1 Aralık 2022\'den itibaren ödemenin yemek hizmeti verenlere yapılması şartı kaldırıldı; günlük 300 TL\'ye kadar kısım gelir vergisinden istisnadır. SGK da 2026/12 sayılı Genelgede nakit ödemeyi istisna kapsamında saymıştır.'],
        ['q' => 'Nakit yol parası vergiden istisna mı?', 'a' => 'Hayır. Yol istisnası yalnızca toplu taşıma kartı, bilet veya benzeri ödeme araçlarıyla sağlanan tutarın günlük 158 TL\'ye kadar kısmına ya da işverenin servis hizmeti satın almasına uygulanır. Nakit yol parasının tamamı ücrettir ve SGK primine de tabidir (5510 md. 80/1-c; SGK 2020/20 Genelgesi).'],
        ['q' => 'İzinli olduğum günlerde yemek istisnası uygulanır mı?', 'a' => 'Hayır. İstisna fiilen çalışılan günler için hesaplanır. 22 iş gününün 3\'ünde yıllık izinde olan çalışan için yemek istisnası 19 gün üzerinden hesaplanır.'],
        ['q' => 'Aşan kısımdan damga vergisi kesilir mi?', 'a' => 'Evet. İstisna içinde kalan tutar damga vergisinden de istisnadır, aşan kısım ücrete eklendiği için binde 7,59 oranında damga vergisine tabidir. 2.464 TL aşan tutarda damga vergisi 18,70 TL\'dir.'],
    ],
    'settings' => [
        ['yemekyol_yemek_gunluk', '300', 'Günlük yemek bedeli GV istisnası (TL, KDV hariç; GVK 23/1-8, 332 Seri GVGT)', 85],
        ['yemekyol_yemek_kdv', '10', 'Yemek kartı yüklemesinde dikkate alınan KDV oranı (%)', 85],
        ['yemekyol_sgk_yemek', '300', 'SGK günlük yemek bedeli istisnası (TL; 5510 md. 80/1-b-9, 17.04.2026 sonrası)', 85],
        ['yemekyol_sgk_yemek_eski', '158', 'SGK günlük yemek bedeli istisnası 01.01–16.04.2026, nakit ve çok amaçlı kart (TL; SGK 2024/17 Genelgesi)', 85],
        ['yemekyol_yol_gunluk', '158', 'Günlük toplu taşıma (işe gidiş-geliş) GV istisnası (TL; GVK 23/1-10, 332 Seri GVGT)', 85],
    ],
];
