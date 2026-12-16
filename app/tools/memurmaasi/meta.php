<?php
declare(strict_types=1);

return [
    'slug' => 'memur-maasi-hesaplama',
    'status' => 'beta',
    'is_active' => 1,
    'name' => 'Memur Maaşı Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'users',
    'short_desc' => 'Derece, kademe, ek gösterge, yan ödeme ve tazminat oranlarından 2026 katsayılarıyla memur maaşı; kalem kalem brüt, vergi, SGK ve net.',
    'intro' => 'Memur maaşı, göstergelerin Ocak ve Temmuz\'da açıklanan maaş katsayılarıyla çarpılmasından oluşan kalemlerin toplamıdır; derece/kademe, ek gösterge, yan ödeme puanı, özel hizmet tazminatı ve ek ödeme oranları bordrodan okunur. Net maaş, gelir ve damga vergisi ile SGK primi ya da emekli keseneği düşüldükten sonra kalır.',
    'keywords' => ['memur maaşı hesaplama', 'memur maaşı', 'memur net maaş', 'memur bordro hesaplama', 'memur maaş hesaplama 2026', 'devlet memuru maaşı',
        'memur maaşı nasıl hesaplanır', 'derece kademe maaş', 'ek gösterge maaş', 'memur aile yardımı', 'özel hizmet tazminatı', 'ek ödeme', 'memur emekli keseneği',
        'toplu sözleşme ikramiyesi', 'memur maaş katsayısı'],
    'content' => <<<'HTML'
<h2>Memur maaşı nasıl hesaplanır?</h2>
<p>657 sayılı Devlet Memurları Kanununa tabi kadrolu memurun maaşı, göstergelerin <strong>memur maaş katsayılarıyla</strong> çarpılmasıyla bulunan kalemlerden oluşur. Katsayılar (aylık, taban aylık ve yan ödeme) Hazine ve Maliye Bakanlığının Ocak ve Temmuz'da yayımladığı mali ve sosyal haklar genelgesiyle belirlenir. Bu araç unvan cetveli kullanmaz: derece/kademe, ek gösterge, yan ödeme puanı, özel hizmet tazminatı (ÖHT) ve ek ödeme oranını bordronuzdan siz girersiniz; katsayılar, toplu sözleşme göstergeleri, vergi ve kesinti oranları sitenin parametrelerinden gelir.</p>
<ol>
<li><strong>Katsayılar:</strong> Seçilen ayın yarıyılındaki aylık, taban aylık ve yan ödeme katsayısı alınır (2026 Temmuz: 1,575512; 25,794915; 0,499649).</li>
<li><strong>Brüt kalemler:</strong> Her kalem ayrı ayrı hesaplanıp kuruşa yuvarlanır (tablo aşağıda).</li>
<li><strong>Sosyal güvenlik:</strong> 2008 sonrası başlayanlarda (5510, 4/c) prime esas kazancın %9'u emeklilik, %5'i genel sağlık sigortası primi; 2008 öncesi başlayanlarda (5434) keseneğe esas aylığın %16'sı emekli keseneği kesilir.</li>
<li><strong>Gelir vergisi:</strong> Vergiye tabi kalemlerden sosyal güvenlik kesintisi, sendika aidatı ve engellilik indirimi düşülür; yıl başından beri biriken (kümülatif) matrahla ücret tarifesi uygulanır, asgari ücret gelir vergisi istisnası düşülür.</li>
<li><strong>Damga vergisi:</strong> Aile yardımı dışındaki tüm ödemeler binde 7,59 ile vergilenir, asgari ücretin damga vergisi kadar istisna uygulanır.</li>
<li><strong>Net maaş:</strong> Toplam brütten sosyal güvenlik kesintisi, gelir vergisi, damga vergisi, sendika aidatı ve varsa BES katkısı düşülür.</li>
</ol>

<h2>Memur maaşı kalemleri ve kesintilere tabi olma durumu</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Gelir v.</th><th>Damga v.</th><th>SGK (5510)</th><th>Kesenek (5434)</th></tr></thead>
<tbody>
<tr><td>Aylık</td><td>gösterge (derece/kademe) × aylık katsayı</td><td>var</td><td>var</td><td>var</td><td>var</td></tr>
<tr><td>Ek gösterge aylığı</td><td>ek gösterge × aylık katsayı</td><td>var</td><td>var</td><td>var</td><td>var</td></tr>
<tr><td>Taban aylığı</td><td>1.000 × taban aylık katsayısı</td><td>var</td><td>var</td><td>var</td><td>var</td></tr>
<tr><td>Kıdem aylığı</td><td>hizmet yılı × 20 (25 yıl ve üzeri 500) × aylık katsayı</td><td>var</td><td>var</td><td>var</td><td>var</td></tr>
<tr><td>Yan ödeme</td><td>puan × yan ödeme katsayısı</td><td>var</td><td>var</td><td>yok</td><td>yok</td></tr>
<tr><td>Özel hizmet tazminatı</td><td>en yüksek devlet memuru aylığı × oran</td><td>var</td><td>var</td><td>var (asıl oran)</td><td>yok</td></tr>
<tr><td>Ek ödeme</td><td>en yüksek devlet memuru aylığı × oran</td><td>yok</td><td>var</td><td>yok</td><td>yok</td></tr>
<tr><td>İlave ödeme</td><td>15.965 × aylık katsayı</td><td>yok</td><td>var</td><td>yok</td><td>yok</td></tr>
<tr><td>Toplu sözleşme ikramiyesi</td><td>707 × aylık katsayı (sendika üyesine, her ay)</td><td>yok</td><td>var</td><td>yok</td><td>yok</td></tr>
<tr><td>Aile yardımı — eş</td><td>2.273 × aylık katsayı</td><td>yok</td><td>yok</td><td>yok</td><td>yok</td></tr>
<tr><td>Aile yardımı — çocuk</td><td>250 × aylık katsayı (0–6 yaş iki katı; engelli çocukta %60 fazlası)</td><td>yok</td><td>yok</td><td>yok</td><td>yok</td></tr>
</tbody>
</table>
<p><strong>En yüksek devlet memuru aylığı</strong> (ek gösterge dahil) = (1.500 + 8.000) × aylık katsayı = 2026 Temmuz için 14.967,36 TL. 5434'e tabi memurlarda keseneğe esas aylığa ayrıca "yansıma" eklenir: en yüksek devlet memuru aylığının ek göstergeye göre %55 ile %255 arasındaki oranı (5434 ek md. 70/b; ek gösterge 3600–5399 için %145). Toplu sözleşme göstergeleri (eş 2.273, ikramiye 707, engelli çocuk %60) 8. Dönem Kamu Görevlileri Hakem Kurulu kararından gelir ve 2026–2027 için geçerlidir; bu değerler, katsayılar ve kesinti oranları yeni genelge ve kararlar yayımlandığında güncellenir.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Örnek 1 (9/1, 1 yıl, yan ödeme 800 puan, ÖHT %40, ek ödeme %85, bekâr, 2008 sonrası, Temmuz 2026):</strong> aylık 976,82 + taban 25.794,92 + kıdem 31,51 + yan ödeme 399,72 + ÖHT 5.986,95 + ek ödeme 12.722,26 + ilave ödeme 25.153,05 = toplam brüt <strong>71.065,23 TL</strong>. Prime esas kazanç 32.790,20 TL; SGK primi 2.951,12 + GSS 1.639,51. Gelir vergisi matrahı 28.599,29 TL; kümülatif matrah girilmezse araç Ocak–Haziran aylarını aynı kadroyla, o ayların (2026/1) katsayılarıyla hesaplar: 6 × 25.193,16 = 151.158,96 TL (tahmini). Gelir vergisi 4.289,89 − istisna 4.289,89 = 0 TL; damga vergisi 539,39 − 250,70 = 288,69 TL. <strong>Net maaş 66.185,91 TL</strong>. Yıl içinde kadro, kademe ya da puanlarınız değiştiyse bordrodaki gerçek kümülatifi girin.</p>
<p><strong>Örnek 2 (5/3, 12 yıl, evli, eşi çalışmıyor, 4 ve 9 yaşında iki çocuk, sendika üyesi, aidat 350 TL, Ağustos 2026):</strong> eş yardımı 3.581,14 TL, çocuk yardımı 787,76 + 393,88 TL, toplu sözleşme ikramiyesi 1.113,89 TL dahil toplam brüt 80.765,20 TL; <strong>net maaş 74.746,94 TL</strong> (kümülatif tahmini).</p>
<p><strong>Örnek 3 (rejim farkı, 1/4, ek gösterge 3600, 26 yıl, Aralık 2026):</strong> aynı kadroda 2008 öncesi (5434) memurun emekli keseneği 9.011,28 TL (keseneğe esas aylık 56.320,47 TL, yansıma dahil), net <strong>79.618,87 TL</strong>; 2008 sonrası (5510) memurun SGK primi 6.103,75 TL, net <strong>80.411,53 TL</strong>.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Yan ödemeyi TL olarak girmek:</strong> Yan ödeme alanına puan girilir (bordrodaki TL ÷ yan ödeme katsayısı = puan). ÖHT ve ek ödeme alanlarına yüzde oran girilir.</li>
<li><strong>İlave ÖHT puanını prime esas kazanca katmak:</strong> Toplu sözleşmeyle eklenen ilave puanlar (şube müdürü +40, şef +22 gibi) asıl tazminata ilavedir; 5510'da prime esas kazanca girmez. Bu puanları "İlave ÖHT" alanına ayrı girin.</li>
<li><strong>Ek ödemenin vergisini aramak:</strong> Ek ödeme, ilave ödeme ve toplu sözleşme ikramiyesi yalnız damga vergisine tabidir; bu yüzden net maaş, gelir vergisine tabi tutarın üzerinde çıkar.</li>
<li><strong>Kümülatif matrahı atlamak:</strong> Gelir vergisi yıl içinde dilim değiştikçe artar. Alanı boş bırakırsanız araç önceki ayları sizin bugünkü kadro ve puanlarınızla, her ayın kendi katsayısıyla hesaplayıp toplar (tahmini). Yıl içinde terfi, kademe ilerlemesi, ücretsiz izin ya da ek ödeme değişikliği olduysa bir önceki ay bordrosundaki kümülatif matrahı girin.</li>
<li><strong>Toplu sözleşme ikramiyesini üç ayda bir sanmak:</strong> 7524 sayılı Kanunla (2024) ikramiye her ay ödenir; yalnız sendika ödentisi kesilen üyeler alır.</li>
</ul>

<h2>Kapsam ve varsayımlar</h2>
<p>Vekâlet ücreti, fazla çalışma, nöbet, ek ders, döner sermaye, icap, ikinci görev, yurt dışı aylığı, fark tazminatı, kıst aylık (göreve başlama/ayrılma ayı), giyim ve yiyecek yardımı, doğum ve ölüm yardımı, nafaka ve icra kesintileri hesaplanmaz. Sözleşmeli personel (4/B), işçiler ve kendi kanunu olan hâkim, savcı, öğretim üyesi, asker ve emniyet mensupları kapsam dışıdır. 5434'e tabi memurlarda BES esası kanunda ayrıca tanımlanmadığından BES tutarını bordrodan girin; makam, görev ve temsil tazminatının keseneğe etkisi doğrulanmadığından keseneğe katılmaz. İlave ödeme (15.965 gösterge) kısmi zamanlı ve bir yıldan kısa sözleşmelilere ödenmez; araç kadrolu memur varsayar.</p>
<p><strong>Beta notu:</strong> Hazine ve Maliye Bakanlığının 02.07.2026 tarihli genelgesindeki şube müdürü (1/1) örneğinde resmî net 102.085,23 TL'dir; aynı girdilerle araç 102.087,31 TL hesaplıyor. 2,08 TL'lik farkın nedeni (genelgenin hesap varsayımları yayımlanmıyor) belirlenemedi. Diğer örnekler kalem kalem resmî formüllerle çözülmüş sentetik vakalardır.</p>

<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 43 (gösterge tablosu), md. 152 (yan ödeme ve tazminatlar), md. 154, md. 202–206 (aile yardımı) — <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.5.657.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li>375 sayılı KHK md. 1/A (taban ve kıdem aylığı), ek md. 4 (toplu sözleşme ikramiyesi), ek md. 9 (ek ödeme), ek md. 40 (ilave ödeme) — <a href="https://www.mevzuat.gov.tr/mevzuatmetin/4.5.375.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80–81 (prime esas kazanç, prim oranları; 7566 s.K.), geçici md. 4 (5434'lüler) — <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.5.5510.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5434&amp;MevzuatTur=1&amp;MevzuatTertip=3">5434 sayılı T.C. Emekli Sandığı Kanunu</a> md. 14 (kesenek %16, kurum karşılığı %20), ek md. 70/b (yansıma oranları) — <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.3.5434.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">Gelir Vergisi Kanunu</a> md. 23/18 (asgari ücret istisnası), md. 31 (engellilik indirimi), md. 63 (matrahtan indirimler), md. 103 (tarife) — <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.4.193.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li>Kamu Görevlileri Hakem Kurulu 26.08.2025 tarihli, 2025/1 sayılı Kararı (8. Dönem Toplu Sözleşme; md. 22, 39, 45) — <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827-18.pdf" rel="noopener">Resmî Gazete 27.08.2025</a></li>
<li>Hazine ve Maliye Bakanlığı Mali ve Sosyal Haklar Genelgeleri (2026 Ocak Sıra No 1, Temmuz Sıra No 5) — <a href="https://ms.hmb.gov.tr/" rel="noopener">ms.hmb.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4632&amp;MevzuatTur=1&amp;MevzuatTertip=5">4632 sayılı Bireysel Emeklilik Kanunu</a> ek md. 2 (otomatik katılım, %3)</li>
</ul>
<p>Hesaplama bilgilendirme amaçlıdır; kesin tutar kurumunuzun bordrosu ve e-Devlet'teki e-Bordro'dur. Son kontrol: 02.12.2026.</p>
<p>İlgili sayfalar: <a href="/oranlar/memur-maas-katsayilari">Memur maaş katsayıları</a>, <a href="/araclar/memur-maas-zammi-hesaplama">Memur Maaş Zammı Hesaplama</a>, <a href="/araclar/emekli-ikramiyesi-hesaplama">Memur Emekli İkramiyesi Hesaplama</a>, <a href="/araclar/maas-hesaplama">Maaş Hesaplama (özel sektör)</a>, <a href="/araclar/engellilik-indirimi-hesaplama">Engellilik İndirimi Hesaplama</a>, <a href="/oranlar/gelir-vergisi-dilimleri">Gelir vergisi dilimleri</a>.</p>
HTML,
    'faq' => [
        ['q' => 'Memur maaşı nasıl hesaplanır?', 'a' => 'Derece ve kademenin göstergesi, ek gösterge, taban ve kıdem göstergeleri aylık ve taban katsayılarıyla; yan ödeme puanı yan ödeme katsayısıyla çarpılır. Özel hizmet tazminatı ve ek ödeme, en yüksek devlet memuru aylığının oranı olarak eklenir. Brütten SGK primi ya da emekli keseneği, gelir ve damga vergisi düşülerek net bulunur.'],
        ['q' => 'Yan ödeme puanımı ve tazminat oranlarımı nereden öğrenirim?', 'a' => 'e-Devlet\'teki e-Bordro ya da kurumunuzun maaş bordrosunda yazılıdır. Bordroda yalnız TL görünüyorsa yan ödeme puanı = yan ödeme tutarı ÷ yan ödeme katsayısı, ÖHT oranı = ÖHT tutarı ÷ en yüksek devlet memuru aylığı × 100 ile bulunur.'],
        ['q' => '2008 öncesi ve sonrası memurun maaşı neden farklı?', 'a' => '1 Ekim 2008\'den önce başlayanlar 5434 sayılı Kanuna tabidir ve keseneğe esas aylığın %16\'sı emekli keseneği olarak kesilir; bu aylığa yansıma da eklenir. Sonra başlayanlarda prime esas kazancın %9\'u emeklilik, %5\'i GSS primi kesilir. Matrahlar farklı olduğu için net maaş birkaç yüz lira değişebilir.'],
        ['q' => 'Ek ödeme ve ilave ödemeden vergi kesilir mi?', 'a' => 'Hayır, yalnız damga vergisi kesilir. 375 sayılı KHK ek 9. madde ek ödemeyi, ek 40. madde ilave ödemeyi (15.965 gösterge) gelir vergisinden ve sigorta priminden muaf tutar. Toplu sözleşme ikramiyesi de yalnız damga vergisine tabidir.'],
        ['q' => 'Memur aile yardımı ne kadar?', 'a' => 'Eşi çalışmayan ve aylık almayan memura eş için 2.273 gösterge, her çocuk için 250 gösterge (0–6 yaş arası 500) aylık katsayıyla çarpılarak ödenir. En az %40 engelli çocukta tutar %60 artırımlıdır. Aile yardımından hiçbir vergi ve kesinti yapılmaz.'],
        ['q' => 'Kümülatif vergi matrahı nedir, girmezsem ne olur?', 'a' => 'Ocak\'tan bu aya kadar biriken gelir vergisi matrahıdır ve vergi dilimini belirler. Girmezseniz araç önceki ayları aynı kadro ve puanlarla, her ayın kendi katsayısıyla hesaplayıp toplar ve sonucu "tahmini" olarak işaretler. Yıl içinde kadronuz ya da ek ödemeniz değiştiyse tahmin bordrodan farklı olabilir; kesin sonuç için bordrodaki kümülatifi girin.'],
        ['q' => 'Toplu sözleşme ikramiyesini kimler alır?', 'a' => 'Sendika ödentisi kesilen kamu görevlileri her ay 707 gösterge × aylık katsayı tutarında ikramiye alır (2026 Temmuz: 1.113,89 TL). Sendika üyesi değilseniz bu kalem hesaplanmaz.'],
        ['q' => 'Sözleşmeli personel, öğretmen ya da polis bu aracı kullanabilir mi?', 'a' => 'Araç 657 sayılı Kanuna tabi kadrolu memur için kurgulanmıştır. Öğretmen ve teknik personel kadrolu memurdur ve bordrodaki puan ve oranlarla hesaplayabilir; ek ders, nöbet gibi ödemeler dahil edilmez. Sözleşmeli personel (4/B), hâkim, savcı, öğretim üyesi, asker ve emniyet mensuplarının kendi mevzuatı vardır.'],
        ['q' => 'Ocak 2027 maaşını hesaplayabilir miyim?', 'a' => 'Ocak 2027 katsayıları Hazine ve Maliye Bakanlığı genelgesiyle yayımlanınca parametrelere eklenir ve araç o aydan itibaren hesaplar. Yayımlanmadan tahmin üretilmez; şimdilik Memur Maaş Zammı Hesaplama aracıyla zam oranını tahmin edebilirsiniz.'],
    ],
    'settings' => [
        ['memur_taban_gostergesi', '1000', 'Memur maaşı: taban aylık göstergesi (375 KHK md. 1/A)', 65],
        ['memur_kidem_gostergesi_yil', '20', 'Memur maaşı: hizmet yılı başına kıdem aylığı göstergesi (375 KHK md. 1/A)', 65],
        ['memur_kidem_gostergesi_azami', '500', 'Memur maaşı: 25 ve daha fazla hizmet yılında kıdem aylığı göstergesi (375 KHK md. 1/A)', 65],
        ['memur_kidem_azami_yil', '25', 'Memur maaşı: kıdem aylığı göstergesinin azami değere ulaştığı hizmet yılı', 65],
        ['memur_eydma_gostergesi', '9500', 'Memur maaşı: en yüksek devlet memuru aylığı göstergesi (1/4: 1500 + ek gösterge 8000; ÖHT, ek ödeme, yansıma esası)', 65],
        ['memur_es_gostergesi', '2273', 'Memur maaşı: eş için aile yardımı göstergesi (Hakem K. 2025/1 md. 45; 8. Dönem 2026–2027)', 65],
        ['memur_cocuk_gostergesi', '250', 'Memur maaşı: çocuk başına aile yardımı göstergesi (657 md. 202)', 65],
        ['memur_cocuk_0_6_kati', '2', 'Memur maaşı: 0–6 yaş çocuk için aile yardımı katı (657 md. 202)', 65],
        ['memur_engelli_cocuk_artis_orani', '60', 'Memur maaşı: engelli çocuk aile yardımı artırım oranı, % (Hakem K. 2025/1 md. 39)', 65],
        ['memur_ts_ikramiyesi_gostergesi', '707', 'Memur maaşı: aylık toplu sözleşme ikramiyesi göstergesi (375 KHK ek md. 4; Hakem K. 2025/1 md. 22)', 65],
        ['memur_ilave_odeme_gostergesi', '15965', 'Memur maaşı: ilave ödeme göstergesi (375 KHK ek md. 40)', 65],
        ['memur_5510_myo_personel', '9', 'Memur maaşı (5510 4/c): malullük, yaşlılık ve ölüm sigortası personel payı, %', 65],
        ['memur_5510_myo_isveren', '12', 'Memur maaşı (5510 4/c): malullük, yaşlılık ve ölüm sigortası kurum payı, % (7566 s.K., 1.1.2026)', 65],
        ['memur_5510_gss_personel', '5', 'Memur maaşı (5510 4/c): genel sağlık sigortası personel payı, %', 65],
        ['memur_5510_gss_isveren', '7.5', 'Memur maaşı (5510 4/c): genel sağlık sigortası kurum payı, %', 65],
        ['memur_5434_kesenek', '16', 'Memur maaşı (5434): emekli keseneği kişi payı, % (5434 md. 14/a; 5510 geç. md. 4)', 65],
        ['memur_5434_kurum', '20', 'Memur maaşı (5434): kurum karşılığı, % (5434 md. 14/d)', 65],
        ['memur_5434_gss_kurum', '12', 'Memur maaşı (5434): kurum genel sağlık sigortası payı, % (5510 geç. md. 4)', 65],
        ['memur_bes_orani', '3', 'Memur maaşı: BES otomatik katılım katkı payı, prime esas kazancın %’si (4632 ek md. 2)', 65],
        ['memur_5434_yansima', '[[8400,255],[7800,215],[7000,195],[5400,165],[3600,145],[2800,85],[0,55]]', 'Memur maaşı (5434): ek md. 70/b yansıma oranları (JSON: [en az ek gösterge, oran %], azalan; emekliikramiye_ek70_oranlari ile aynı tutulmalı)', 65],
    ],
];
