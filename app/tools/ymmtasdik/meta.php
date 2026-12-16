<?php
declare(strict_types=1);

$ymmVeri = require __DIR__ . '/tarife.php';

return [
    'slug' => 'ymm-tasdik-ucreti-hesaplama',
    'name' => 'YMM Tasdik Ücreti Hesaplama (Tam Tasdik ve KDV İadesi)',
    'menu_label' => 'YMM Tasdik Ücreti',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'receipt',
    'status' => 'live',
    'is_active' => 1,
    'short_desc' => '2026 YMM asgari ücret tarifesine göre tam tasdik ve KDV iade tasdik ücreti; dilim dilim, asgari tutar, il grubu indirimi ve KDV ile.',
    'intro' => 'YMM tasdik ücretlerinin alt sınırı, her yıl yayımlanan asgari ücret tarifesinin Ek-3 bölümündedir; 2026 tarifesinde tam tasdik ve KDV/ÖTV iade tasdik ücreti net satış ya da iade tutarından dilim dilim bulunur. Tarifenin belirsiz cümlelerinde hangi okumanın uygulandığı sonuçta ayrıca yazılır.',
    'content' => <<<'HTML'
<h2>YMM asgari ücret tarifesi nedir?</h2>
<p>3568 sayılı Kanun'un 46. maddesi uyarınca serbest muhasebeci mali müşavirler ve yeminli mali müşavirler (YMM) için her yıl bir asgari ücret tarifesi yayımlanır. 2026 tarifesi Hazine ve Maliye Bakanlığı (Gelir İdaresi Başkanlığı) tebliği olarak <strong>17.12.2025 tarihli ve 33110 sayılı Resmî Gazete</strong>'de yayımlanmış, 01.01.2026'da yürürlüğe girmiştir. YMM tasdik ücretleri tarifenin <strong>Ek-3</strong> bölümündedir.</p>
<p>Bu bir <strong>asgari ücret tarifesidir</strong>: taraflar işin niteliğine göre daha yüksek ücret kararlaştırabilir, ancak tarifenin notlarında sayılan indirimler dışında altına inilemez. Ek-3 Not 4'e göre tarifedeki ücretler <strong>KDV dahildir</strong>; araç sonucu KDV dahil verir, KDV hariç tutarı ve KDV'yi ayrıca gösterir.</p>

<h2>Tam tasdik ücreti nasıl hesaplanır?</h2>
<p>Yıllık gelir ve kurumlar vergisi beyannamesi tasdik ücreti, işletmenin önceki yıl gelir tablosundaki "C- Net Satışlar" tutarına artan oranlı dilimler uygulanarak bulunur (Ek-3 I-1, Not 3).</p>
<table>
<thead><tr><th>Net satış dilimi</th><th>Oran</th></tr></thead>
<tbody>
<tr><td>143.103.449 TL'ye kadar</td><td>%0,2 (binde 2)</td></tr>
<tr><td>Sonraki 143.103.449 TL</td><td>%0,175</td></tr>
<tr><td>Sonraki 214.655.173 TL</td><td>%0,125</td></tr>
<tr><td>Sonraki 214.655.173 TL</td><td>%0,075</td></tr>
<tr><td>Sonraki 572.413.795 TL</td><td>%0,0375</td></tr>
<tr><td>Sonraki 3.005.172.426 TL</td><td>%0,002</td></tr>
<tr><td>4.293.103.466 TL'yi aşan kısım</td><td>%0,0015</td></tr>
</tbody>
</table>
<ul>
<li>Bulunan ücret kurumlar vergisi mükelleflerinde <strong>186.036 TL</strong>'den, gelir vergisi mükelleflerinde <strong>168.878 TL</strong>'den az olamaz.</li>
<li>Gelir vergisi beyanname tasdiklerinde nispi ücrete %10 indirim uygulanır.</li>
<li>İnşaat ve sanayi işletmelerinde "bu rakamlar" %20 artırılır (yorum aşağıda).</li>
<li>Yıl içinde işe başlayanlarda ücret, ay kesirleri tam sayılarak kıst uygulanır (Not 11).</li>
</ul>

<h2>KDV iade tasdik ücreti nasıl hesaplanır?</h2>
<p>KDV ve ÖTV iade ve mahsup işlemlerinin tasdikinde ücret iade tutarına uygulanır (Ek-3 II-1): ilk 772.755 TL için %7, sonraki 1.522.608 TL için %5,5, sonraki 2.261.036 TL için %3,5, sonraki 3.068.136 TL için %1,5, sonraki 3.852.342 TL için %0,55, 11.476.897 TL'yi aşan kısım için %0,25. Ücret <strong>17.005 TL</strong>'den az olamaz. Yıllık denetleme ve tasdik sözleşmesi olmayan kuruluşlarda ücret %20 artırılır; rapor tanzimi gerektirmeyen iade taleplerinde ücretin %25'i alınır. Aynı sözleşme ve raporda yer alan iadeler tek dönem sayılır (Not 5).</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Adım</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Ücrete esas tutar</td><td>Net satış ya da iade tutarı; Not 12-A kapsamındaki sektörlerde ve gayrifaal kurumlarda × %50</td></tr>
<tr><td>Nispi ücret</td><td>Σ dilim tutarı × dilim oranı; gelir vergisi tam tasdikinde × 0,90</td></tr>
<tr><td>Asgari ücret</td><td>KV 186.036 / GV 168.878 / KDV iadesi 17.005 TL; tam tasdikte inşaat-sanayi × 1,20</td></tr>
<tr><td>İndirimler (isteğe bağlı)</td><td>İl grubu indirimi nispi ve asgari ücrete; ardından (a) %20, (b) %35 ya da (c) %35 yalnız nispi ücrete</td></tr>
<tr><td>Tarife ücreti</td><td>max(indirimli nispi ücret; indirimli asgari ücret) — gayrifaal kurumda taban asgarinin %50'si</td></tr>
<tr><td>KDV iadesine özgü</td><td>sözleşmesizlikte × 1,20; rapor tanzimi gerektirmeyen iadede × 0,25</td></tr>
<tr><td>Kıst (tam tasdik)</td><td>× faaliyet ay sayısı / 12</td></tr>
<tr><td>KDV hariç</td><td>ücret / 1,20; stopaj = KDV hariç × %20 (müşteri tevkifat yapıyorsa)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Tam tasdik, kurumlar vergisi mükellefi, net satış 500.000.000 TL:</strong> 143.103.449 × %0,2 = 286.206,90 TL; sonraki 143.103.449 × %0,175 = 250.431,04 TL; kalan 213.793.102 × %0,125 = 267.241,38 TL. Toplam <strong>803.879,31 TL</strong> (KDV dahil). Asgari 186.036 TL'nin üzerinde olduğu için nispi ücret uygulanır.</p>
<p><strong>Tam tasdik, inşaat şirketi, net satış 60.000.000 TL:</strong> nispi ücret 60.000.000 × %0,2 = 120.000 TL; asgari 186.036 × 1,20 = 223.243,20 TL. Ücret <strong>223.243,20 TL</strong>.</p>
<p><strong>KDV iadesi 2.000.000 TL:</strong> 772.755 × %7 = 54.092,85 TL; 1.227.245 × %5,5 = 67.498,48 TL; toplam <strong>121.591,33 TL</strong>. Yıllık tasdik sözleşmesi yoksa × 1,20 = 145.909,60 TL; rapor tanzimi gerektirmeyen iadede 121.591,33 × %25 = 30.397,83 TL.</p>

<h2>Tarifenin yorum gerektiren cümleleri ve araçta uygulanan okuma</h2>
<ul>
<li><strong>İnşaat ve sanayi artırımı:</strong> Tarifede "Bu suretle hesaplanacak ücret, Kurumlar Vergisi mükellefleri için 186.036 TL'den, Gelir Vergisi mükellefleri için 168.878 TL'den az olamaz. İnşaat ve sanayi işletmelerinde bu rakamlar %20 arttırılarak uygulanır." denir. Araç metnin lafzını uygular: "bu rakamlar" hemen önceki cümlede sayılan iki asgari tutardır; artış asgariye uygulanır (223.243,20 / 202.653,60 TL), nispi ücret artırılmaz.</li>
<li><strong>KDV iadesinde sıra:</strong> Tarife önce "bu suretle hesaplanacak ücret 17.005 TL'den az olamaz" der, sözleşmesizlik artışını ve %25'i ise "bu tarifeye göre bulunacak ücret" üzerinden tanımlar. Araç önce dilimli ücreti ve asgariyi, sonra %20 artışı, en son %25'i uygular. Bunun sonucu olarak rapor tanzimi gerektirmeyen iadede ücret 17.005 TL'lik asgarinin altına inebilir: 100.000 TL'lik iadede dilimli ücret 7.000 TL, asgari 17.005 TL, bunun %25'i <strong>4.251,25 TL</strong>'dir. Not 12'deki "indirimle bulunan ücret maktu ücretin altına inemez" kuralı "aksi belirtilmedikçe" diye başlar; %25 kuralı bu kayda giren özel hüküm olarak okunmuştur.</li>
<li><strong>Dilim eşiklerindeki küçük farklar:</strong> Tarifede dilim genişlikleri toplamı ile "… TL'yi aşan kısım" eşiği tam tasdikte 1 TL (4.293.103.465 / 4.293.103.466), KDV iadesinde 20 TL (11.476.877 / 11.476.897) farklıdır. Araç tarifenin yazılı eşiğini esas alır: son dilimden önceki oran yazılı eşiğe kadar uygulanır. Ücrete etkisi 1 TL'nin altındadır.</li>
<li><strong>İndirimlerin birlikte uygulanması:</strong> Not 12-B'deki il grubu indirimi asgari maktu ücretler dahil tüm ücrete, (a)/(b)/(c) indirimleri yalnız nispi ücrete uygulanır; sonuç Not 12'deki tabanın altına inmez.</li>
</ul>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Cari yılın satışlarını kullanmak: tam tasdikte matrah <strong>önceki yılın</strong> net satışlarıdır. Bankalar, sigorta ve aracı kurumlar gibi finans kurumlarında Not 3'teki özel tanım, yıllara yaygın inşaatta yıl içinde tahakkuk eden hakedişler esas alınır.</li>
<li>Tutarlara ayrıca KDV eklemek: tarifedeki ücretler KDV dahildir.</li>
<li>Not 12-B il grubu indirimini Ankara, İstanbul ve İzmir'de uygulamak ya da (b) indirimini gelir ve kurumlar vergisi beyanname tasdikine uygulamak.</li>
<li>SMMM defter tutma tarifesindeki il grubu ücretlerini YMM tasdik ücretiyle karıştırmak. SMMM ücretleri için <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM Ücret Tarifesi Hesaplama</a> aracına bakın.</li>
</ul>

<h2>KDV ve stopaj</h2>
<p>Tasdik hizmeti serbest meslek faaliyetidir: ücret %20 KDV'ye tabidir ve müşteri Gelir Vergisi Kanunu md. 94 kapsamında tevkifat yükümlüsüyse KDV hariç ücret üzerinden %20 stopaj keser. Makbuz dökümü için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">Serbest Meslek Makbuzu Hesaplama</a>, KDV ayrıştırması için <a href="/araclar/kdv-hesaplama">KDV Hesaplama</a> araçları kullanılabilir.</p>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3568&amp;MevzuatTur=1&amp;MevzuatTertip=5">3568 sayılı Serbest Muhasebeci Mali Müşavirlik ve Yeminli Mali Müşavirlik Kanunu</a> md. 46; Serbest Muhasebeci, Serbest Muhasebeci Mali Müşavir ve Yeminli Mali Müşavir Ücretlerinin Esasları Hakkında Yönetmelik (RG 02.01.1990/20390); 2026 Yılı Serbest Muhasebecilik, Serbest Muhasebeci Mali Müşavirlik ve Yeminli Mali Müşavirlik Asgari Ücret Tarifesi (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251217.htm">RG 17.12.2025/33110</a>), Ek-3 ve "Ücret tespitinde dikkate alınacak hususlar" notları. Tutarlar Resmî Gazete'deki ek tablodan alınmıştır; son kontrol tarihi 02.12.2026.</p>
<p>Bu sayfa bilgilendirme amaçlıdır; tarifenin uygulanmasında Resmî Gazete'deki metin ve meslek odalarının ücret soru belgesi esastır.</p>
HTML,
    'faq' => [
        ['q' => 'YMM tam tasdik ücreti nasıl hesaplanır?', 'a' => 'Önceki yılın net satışlarına Ek-3 I-1\'deki artan oranlı dilimler uygulanır (ilk 143.103.449 TL için binde 2 ile başlar). Sonuç kurumlar vergisi mükellefinde 186.036 TL\'den, gelir vergisi mükellefinde 168.878 TL\'den az olamaz. Gelir vergisi tasdikinde nispi ücrete %10 indirim uygulanır.'],
        ['q' => 'KDV iadesinde YMM ücreti ne kadar?', 'a' => 'İade tutarına %7\'den başlayıp %0,25\'e inen dilimler uygulanır; ücret 17.005 TL\'den az olamaz. 2.000.000 TL\'lik iadede ücret 121.591,33 TL\'dir. Yıllık tasdik sözleşmesi yoksa %20 artırılır, rapor tanzimi gerektirmeyen iadede ücretin %25\'i alınır.'],
        ['q' => 'İnşaat ve sanayi işletmelerindeki %20 artış neye uygulanır?', 'a' => 'Tarifede bu cümle asgari tutarların sayıldığı cümleden hemen sonra gelir: "bu rakamlar %20 arttırılarak uygulanır". Araç metnin lafzına göre artışı asgari tutarlara uygular (KV 223.243,20 TL, GV 202.653,60 TL); nispi ücret artırılmaz. Farklı bir yorum benimseyen taraflar daha yüksek ücret kararlaştırabilir.'],
        ['q' => 'KDV iadesinde asgari ücret, %20 artış ve %25 hangi sırayla uygulanır?', 'a' => 'Tarife asgari tutarı "bu suretle hesaplanacak ücret" için, %20 artışı ve %25\'i "bu tarifeye göre bulunacak ücret" için yazar. Araç bu lafza göre önce dilimli ücreti ve 17.005 TL asgariyi, sonra sözleşmesizlik artışını, en son %25\'i uygular. Rapor tanzimi gerektirmeyen iadede ücret bu yüzden asgarinin altına inebilir: 100.000 TL\'lik iadede 17.005 × %25 = 4.251,25 TL.'],
        ['q' => 'YMM ücret tarifesindeki tutarlar KDV dahil mi?', 'a' => 'Evet. Ek-3 Not 4\'e göre tarifedeki ücretler KDV dahildir. Araç KDV hariç tutarı (ücret / 1,20) ve KDV\'yi ayrıca gösterir.'],
        ['q' => 'İl grubu indirimi nasıl uygulanır?', 'a' => 'Not 12-B\'ye göre asgari maktu ücretler dahil olmak üzere 1. grup illerde (Ankara, İstanbul ve İzmir hariç) %10\'a, 2. grupta %15\'e, 3. grupta %20\'ye, 4. grupta %25\'e kadar indirim yapılabilir. Oran bu sınırlar içinde isteğe bağlıdır; araçta siz girersiniz.'],
        ['q' => 'Muhasebesi SMMM tarafından tutulan şirkette indirim var mı?', 'a' => 'Var. İl grubu indiriminden sonra yalnız nispi tasdik ücretine (a) %20 indirim uygulanabilir. Aynı kuruluşa birden fazla tasdik hizmeti verilmesinde (b) %35 (GV/KV beyanname tasdiki hariç), grup şirketlerinde (c) %35 indirim vardır; (a) ile (b)\'den biri seçilir, (c) uygulanırsa diğerleri uygulanmaz.'],
        ['q' => 'Yıl içinde kurulan şirkette tam tasdik ücreti tam mı alınır?', 'a' => 'Hayır. Not 11\'e göre yıl içinde işe başlayan mükelleflerde gelir ve kurumlar vergisi beyannamesi tasdik ücretine, ay kesirleri tam sayılarak kıst uygulanır. 8 ay faaliyet gösteren şirkette ücret 8/12 oranında alınır.'],
    ],
    'settings' => [
        ['ymm_tam_tasdik_dilimleri', $ymmVeri['tam_tasdik'], 'YMM tam tasdik (Ek-3 I-1) dilimleri: JSON [[kümülatif üst sınır TL, oran %], …, [null, oran]]; net satışlara uygulanır. RG 17.12.2025/33110', 120],
        ['ymm_tam_tasdik_asgari_kv', '186036', 'YMM tam tasdik asgari ücreti, kurumlar vergisi mükellefi (TL, KDV dahil; Ek-3 I-1)', 121],
        ['ymm_tam_tasdik_asgari_gv', '168878', 'YMM tam tasdik asgari ücreti, gelir vergisi mükellefi (TL, KDV dahil; Ek-3 I-1)', 122],
        ['ymm_insaat_sanayi_artis_orani', '20', 'YMM tam tasdik: inşaat ve sanayi işletmelerinde asgari tutarlara artış (%, Ek-3 I-1)', 123],
        ['ymm_gv_nispi_indirim_orani', '10', 'YMM tam tasdik: gelir vergisi beyanname tasdikinde nispi ücret indirimi (%, Ek-3 I-1)', 124],
        ['ymm_kdv_iade_dilimleri', $ymmVeri['kdv_iade'], 'YMM KDV/ÖTV iade tasdiki (Ek-3 II-1) dilimleri: JSON [[kümülatif üst sınır TL, oran %], …, [null, oran]]; iade tutarına uygulanır', 125],
        ['ymm_kdv_iade_asgari', '17005', 'YMM KDV/ÖTV iade tasdiki asgari ücreti (TL, KDV dahil; Ek-3 II-1)', 126],
        ['ymm_kdv_sozlesmesiz_artis_orani', '20', 'YMM KDV iade tasdiki: yıllık denetleme ve tasdik sözleşmesi olmayanlarda artış (%, Ek-3 II-1)', 127],
        ['ymm_kdv_raporsuz_orani', '25', 'YMM KDV iade tasdiki: rapor tanzimi gerektirmeyen iadede alınacak oran (%, Ek-3 II-1)', 128],
        ['ymm_il_indirim_azami', '[[1,10],[2,15],[3,20],[4,25]]', 'YMM il grubu indirimi üst sınırları: JSON [[il grubu, en çok %], …] (Ek-3 Not 12-B; Ankara, İstanbul, İzmir hariç)', 129],
        ['ymm_nispi_indirim_oranlari', '[["a",20],["b",35],["c",35]]', 'YMM nispi tasdik ücreti indirimleri: JSON [[bent, %], …] (Ek-3 Not 12-B a, b, c)', 130],
        ['ymm_hasilat_esasi_orani', '50', 'YMM hasılat esasında indirim: hasılatın dikkate alınan oranı (%, Ek-3 Not 12-A)', 131],
        ['ymm_gayrifaal_asgari_orani', '50', 'YMM gayrifaal kurumlarda indirimli ücretin tabanı: asgari maktu ücretin %\'si (Ek-3 Not 12)', 132],
        ['ymm_maktu_kalemler', $ymmVeri['maktu'], 'YMM maktu ücretleri: JSON [[Ek-3 kodu, TL], …] (KDV dahil; etiketler app/tools/ymmtasdik/tarife.php)', 133],
    ],
];
