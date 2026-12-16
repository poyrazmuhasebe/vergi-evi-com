<?php
declare(strict_types=1);

return [
    'slug' => 'emlak-vergisi-hesaplama',
    'name' => 'Emlak Vergisi Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'bank',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Emlak vergisinin matrahı taşınmazın emlak vergi değeridir ve vergi her yıl malik adına belediyece tahakkuk ettirilir. Büyükşehir artırımı, hisse oranı, 2026 artış sınırı ve tek konut muafiyeti uygulandıktan sonra vergi iki taksite bölünür.',
    'content' => <<<'HTML'
<h2>Emlak vergisi nasıl hesaplanır?</h2>
<p>Emlak vergisi, 1319 sayılı Emlak Vergisi Kanunu'na göre Türkiye sınırları içindeki bina, arsa ve araziler için her yıl malik adına belediyece tahakkuk ettirilir. Matrah, taşınmazın <strong>emlak vergi değeridir</strong>. Arsa ve arazide bu değer, takdir komisyonlarının belirlediği asgari metrekare birim değeri ile yüzölçümünün çarpımıdır; binada ise bina metrekare normal inşaat maliyeti ile arsa payı değerinin toplamıdır. Vergi değerinin hesabında bin liraya, verginin hesabında bir liraya kadar kesirler dikkate alınmaz (md. 29).</p>
<p>Formül kısaca şöyledir:</p>
<p><code>Emlak vergisi = vergi değeri × hisse oranı × vergi oranı (binde)</code></p>

<h2>2026 emlak vergisi oranları</h2>
<table>
<thead><tr><th>Taşınmaz</th><th>Genel oran</th><th>Büyükşehir sınırları içinde</th></tr></thead>
<tbody>
<tr><td>Konut (mesken)</td><td>Binde 1</td><td>Binde 2</td></tr>
<tr><td>İşyeri ve diğer binalar</td><td>Binde 2</td><td>Binde 4</td></tr>
<tr><td>Arsa</td><td>Binde 3</td><td>Binde 6</td></tr>
<tr><td>Arazi</td><td>Binde 1</td><td>Binde 2</td></tr>
</tbody>
</table>
<p>Bina oranları Kanunun 8., arsa ve arazi oranları 18. maddesinde yer alır. Bu oranlar, 5216 sayılı Kanunun uygulandığı büyükşehir belediye sınırları ve mücavir alanlar içinde %100 artırımlı uygulanır. Taşınmazınız büyükşehir olan bir ilin herhangi bir ilçesindeyse "Büyükşehir: Evet" seçeneğini kullanın.</p>

<h2>Konut, dükkân ve arsa: yıllık vergi ne kadar tutar?</h2>
<table>
<thead><tr><th>Taşınmaz</th><th>Hesap</th><th>Yıllık vergi</th></tr></thead>
<tbody>
<tr><td>Büyükşehirde konut, vergi değeri 3.250.000 TL, tek malik</td><td>3.250.000 × binde 2</td><td>6.500 TL</td></tr>
<tr><td>Büyükşehir dışında işyeri (dükkân), vergi değeri 1.800.000 TL</td><td>1.800.000 × binde 2</td><td>3.600 TL</td></tr>
<tr><td>Büyükşehirde 600 m² arsa, birim değeri 4.250 TL</td><td>vergi değeri 600 × 4.250 = 2.550.000 TL; 2.550.000 × binde 6</td><td>15.300 TL</td></tr>
</tbody>
</table>
<p>Konuttaki 6.500 TL iki taksitte ödenir: birinci taksit 3.250 TL Mart–Mayıs döneminde, ikinci taksit 3.250 TL Kasım ayında. Konut iki eş adına yarı yarıya kayıtlıysa her biri 1.625.000 × binde 2 = 3.250 TL vergi öder.</p>

<h2>2026 yılı artış sınırı</h2>
<p>2026, takdir komisyonlarının arsa ve arazi birim değerlerini yeniden belirlediği genel takdir yılıdır. 7566 sayılı Kanunla değiştirilen geçici 23. madde uyarınca 2026 yılı için hesaplanan bina ve arazi vergi değerleri, 2025 yılı vergi değerlerinin <strong>iki kat fazlasını</strong>, yani üç katını geçemez. 89 Seri No.lu Emlak Vergisi Kanunu Genel Tebliği'ndeki örnekte 2025 vergi değeri 900.000 TL olan 1.500 m² arsanın 2026 birim değeri 4.000 TL'dir; hesaplanan 6.000.000 TL yerine 900.000 × 3 = 2.700.000 TL esas alınır. Büyükşehir dışında bu arsanın vergisi 2.700.000 × binde 3 = 8.100 TL olur. Araçta "Önceki yıl (2025) vergi değeri" alanını doldurduğunuzda bu sınır kendiliğinden uygulanır.</p>
<p>Aynı kanunla Kanunun 29. maddesindeki "yeniden değerleme oranının yarısı" ifadesi "yeniden değerleme oranı" olarak değiştirildi. 2027, 2028 ve 2029 yıllarında vergi değerleri, bir önceki yılın vergi değerinin yeniden değerleme oranının tamamı kadar artırılmasıyla bulunur; geçici 23. maddedeki üç kat sınırı bu yıllarda uygulanmaz. 2026 yeniden değerleme oranı %27,83'tür (VUK Genel Tebliği Sıra No: 599, Resmî Gazete 24.11.2026). Örneğin 2026 vergi değeri 3.250.000 TL olan konutun 2027 değeri 3.250.000 × 1,2783 = 4.154.475 TL, bin liraya kadar kesirler atılınca 4.154.000 TL'dir; büyükşehirde 2027 vergisi 4.154.000 × binde 2 = 8.308 TL olur.</p>

<h2>Tek konut muafiyeti</h2>
<p>Kanunun 8. maddesinin ikinci fıkrası; hiçbir geliri olmadığını belgeleyenler, geliri yalnızca sosyal güvenlik kurumundan aldığı aylıktan ibaret olanlar (emekliler), gaziler, engelliler ile şehitlerin dul ve yetimleri için Türkiye'deki <strong>brüt 200 m²'yi geçmeyen tek konutlarında</strong> vergi oranının sıfıra indirilmesine imkân tanır. Hisseli sahiplikte hisseye düşen kısım için de uygulanır; yazlık gibi dönemsel dinlenme amaçlı konutlar kapsam dışındadır. Muafiyet kendiliğinden uygulanmaz; belgelerle belediyeye başvurmak gerekir. Kira veya faiz gibi ek geliri olan emekli bu muafiyetten yararlanamaz.</p>

<h2>Kesin vergi değeri nereden öğrenilir?</h2>
<ul>
<li>Vergi değeri, tapu harcı ve değer artış kazancı gibi başka hesaplarda da kullanılır. Kesin değer için belediyenin e-belediye ekranına veya e-Devlet'teki emlak vergisi bilgilerine bakın.</li>
<li>Yeni inşa edilen binaların vergisi, inşaatın bittiği yılı izleyen dört yıl boyunca arsasının vergisinden az olamaz.</li>
<li>Değeri 2026 için 17.711.000 TL'yi aşan konutlarda ayrıca değerli konut vergisi doğabilir; bu araç onu hesaplamaz, <a href="/araclar/degerli-konut-vergisi-hesaplama">değerli konut vergisi hesaplama</a> aracını kullanın.</li>
<li>Taksitler süresinde ödenmezse 6183 sayılı Kanuna göre gecikme zammı işler; tutarı <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> oran dönemlerine bölerek bulur.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1319&amp;MevzuatTur=1&amp;MevzuatTertip=5">1319 sayılı Emlak Vergisi Kanunu</a> md. 8, 18, 29, 30 ve geçici md. 23 (7566 sayılı Kanunla değişik, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">Resmî Gazete 19.12.2025</a>); Emlak Vergisi Kanunu Genel Tebliği Seri No: 89 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 33124 5. mükerrer</a>). Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Emlak vergisi ne zaman ödenir?', 'a' => 'Yıllık vergi iki eşit taksitte ödenir: birinci taksit Mart, Nisan ve Mayıs aylarında, ikinci taksit Kasım ayında. 6.500 TL vergide her taksit 3.250 TL\'dir.'],
        ['q' => 'Büyükşehirde oran neden iki katı?', 'a' => 'Kanun, 5216 sayılı Kanunun uygulandığı büyükşehir belediye sınırları ve mücavir alanlar içinde oranların %100 artırımlı uygulanmasını öngörür. Bu nedenle büyükşehirde konut binde 2, işyeri binde 4, arsa binde 6, arazi binde 2 oranıyla vergilenir.'],
        ['q' => '2026\'da emlak vergim neden bu kadar arttı?', 'a' => '2026 genel takdir yılıdır ve birim değerler yeniden belirlendi. Ancak geçici 23. madde uyarınca 2026 vergi değeri, 2025 vergi değerinin üç katını aşamaz. 2025 değeri 1.000.000 TL olan bir konutun 2026 vergi değeri en fazla 3.000.000 TL olabilir.'],
        ['q' => '2027\'de emlak vergisi ne kadar artar?', 'a' => '1319 sayılı Kanun md. 29\'a göre 2027 vergi değeri, 2026 vergi değerinin 2026 yeniden değerleme oranı (%27,83) kadar artırılmasıyla bulunur; oranlar değişmediği için vergi de yaklaşık %27,83 artar. Örneğin 2026 vergi değeri 3.250.000 TL olan büyükşehirdeki konutun 2027 değeri 4.154.000 TL, vergisi 8.308 TL olur (2026\'da 6.500 TL). 2026\'daki üç kat sınırı 2027\'de uygulanmaz.'],
        ['q' => 'Emekliyim, emlak vergisi öder miyim?', 'a' => 'Geliriniz yalnızca emekli aylığından ibaretse ve Türkiye\'de brüt 200 m²\'yi geçmeyen tek konutunuz varsa bu konut için oran sıfırdır. İkinci bir konut, arsa ya da kira geliri gibi ek bir gelir varsa muafiyet uygulanmaz.'],
        ['q' => 'Hisseli taşınmazda vergi nasıl paylaşılır?', 'a' => 'Paydaşların her biri kendi hissesi oranında mükelleftir. Araçta hisse oranınızı yazdığınızda yalnızca size düşen vergi hesaplanır.'],
        ['q' => 'Emlak vergisi oranları nedir?', 'a' => 'Meskenlerde binde 1, diğer binalarda (işyeri) binde 2, arsalarda binde 3, arazilerde binde 1\'dir; büyükşehir belediye sınırları ve mücavir alanlarda bu oranlar %100 artırımlı uygulanır (1319 sayılı Emlak Vergisi Kanunu md. 8 ve 18).'],
    ],
    'settings' => [
        ['emlak_oran_konut', '1', 'Emlak vergisi oranı – konut (binde, 1319 s.K. md. 8)', 80],
        ['emlak_oran_isyeri', '2', 'Emlak vergisi oranı – işyeri ve diğer binalar (binde, md. 8)', 80],
        ['emlak_oran_arsa', '3', 'Emlak vergisi oranı – arsa (binde, md. 18)', 80],
        ['emlak_oran_arazi', '1', 'Emlak vergisi oranı – arazi (binde, md. 18)', 80],
        ['emlak_buyuksehir_artirim', '100', 'Emlak vergisi büyükşehir artırımı (%)', 80],
        ['emlak_sinir_kat', '3', '2026 vergi değeri sınırı: 2025 vergi değerinin en fazla kaç katı (1319 s.K. geçici md. 23)', 80],
    ],
];
