<?php
declare(strict_types=1);

/*
 * MTV tarifeleri araca özgü parametrelerdir (settings, sgroup = parametreler) ve App\Core\Tax::get() ile okunur.
 * Yeni yıl tarifesi yayımlandığında Yönetim → Parametre dönemleri ekranında her anahtar için yeni JSON girilir
 * (yürürlük 1 Ocak). Biçimler:
 *
 *  mtv_tarife_1_2018_sonrasi  {"gruplar":[{"cc":1300,"kw":70,"satirlar":[[1-3,4-6,7-11,12-15,16+ yaş tutarları], …]}, …]}
 *                             cc/kw = grubun üst sınırı (dahil; son grupta null). Satırlar değer dilimi sırasıyla (alt → üst);
 *                             satır numarası gruplar boyunca 1'den 20'ye sayılır.
 *  mtv_tarife_1_2018_oncesi   {"gruplar":[{"cc":1300,"kw":70,"tutar":[5 yaş grubu]}, …]}            (I/A, geçici md. 8)
 *  mtv_tarife_motosiklet      {"gruplar":[{"cc_alt":100,"cc":250,"kw_alt":6,"kw":15,"tutar":[5 yaş grubu]}, …]}
 *  mtv_tarife_2               {"minibus":[1-6,7-15,16+], "panelvan":[{"cc":1900,"kw":115,"tutar":[3]}, …],
 *                              "otobus":[{"koltuk":25,"tutar":[3]}, …], "kamyonet":[{"kg":1500,"tutar":[3]}, …]}
 *  mtv_deger_sinirlari        {"2018":[[40000,70000],[40000,70000],[100000], …], …} — İLK TESCİL YILINA göre, (I) sayılı
 *                             tarifenin her motor grubu için değer dilimi üst sınırları ("aşmayanlar" dahil). Yeni yıl
 *                             eklenirken önceki yıllar silinmez; yalnızca yeni yılın anahtarı eklenir.
 *  mtv_elektrikli_orani       Sadece elektrik motorlu taşıtlarda uygulanan oran (%).
 */

$t1 = ['gruplar' => [
    ['cc' => 1300, 'kw' => 70, 'satirlar' => [[5750, 4010, 2238, 1689, 593], [6319, 4409, 2459, 1861, 655], [6902, 4807, 2693, 2032, 706]]],
    ['cc' => 1600, 'kw' => 85, 'satirlar' => [[10016, 7510, 4354, 3077, 1181], [11023, 8264, 4794, 3375, 1290], [12028, 9012, 5220, 3685, 1408]]],
    ['cc' => 1800, 'kw' => 105, 'satirlar' => [[19472, 15226, 8948, 5458, 2113], [21251, 16600, 9775, 5964, 2307]]],
    ['cc' => 2000, 'kw' => 120, 'satirlar' => [[30679, 23625, 13886, 8264, 3248], [33474, 25784, 15147, 9012, 3547]]],
    ['cc' => 2500, 'kw' => 150, 'satirlar' => [[46027, 33413, 20874, 12465, 4930], [50217, 36448, 22768, 13606, 5378]]],
    ['cc' => 3000, 'kw' => 180, 'satirlar' => [[64175, 55837, 34878, 18758, 6875], [70018, 60905, 38053, 20466, 7503]]],
    ['cc' => 3500, 'kw' => 210, 'satirlar' => [[97744, 87954, 52976, 26443, 9684], [106641, 95940, 57791, 28839, 10578]]],
    ['cc' => 4000, 'kw' => 240, 'satirlar' => [[153684, 132712, 78152, 34878, 13886], [167671, 144770, 85271, 38053, 15147]]],
    ['cc' => null, 'kw' => null, 'satirlar' => [[251554, 188627, 111714, 50206, 19472], [274415, 205781, 121873, 54769, 21251]]],
]];
$t1a = ['gruplar' => [
    ['cc' => 1300, 'kw' => 70, 'tutar' => [5750, 4010, 2238, 1689, 593]],
    ['cc' => 1600, 'kw' => 85, 'tutar' => [10016, 7510, 4354, 3077, 1181]],
    ['cc' => 1800, 'kw' => 105, 'tutar' => [17705, 13829, 8145, 4957, 1917]],
    ['cc' => 2000, 'kw' => 120, 'tutar' => [27898, 21478, 12624, 7510, 2958]],
    ['cc' => 2500, 'kw' => 150, 'tutar' => [41840, 30372, 18977, 11333, 4479]],
    ['cc' => 3000, 'kw' => 180, 'tutar' => [58347, 50754, 31704, 17044, 6255]],
    ['cc' => 3500, 'kw' => 210, 'tutar' => [88859, 79955, 48158, 24031, 8813]],
    ['cc' => 4000, 'kw' => 240, 'tutar' => [139721, 120647, 71048, 31704, 12624]],
    ['cc' => null, 'kw' => null, 'tutar' => [228681, 171485, 101555, 45632, 17705]],
]];
$moto = ['gruplar' => [
    ['cc_alt' => 100, 'cc' => 250, 'kw_alt' => 6, 'kw' => 15, 'tutar' => [1069, 799, 589, 362, 136]],
    ['cc_alt' => 100, 'cc' => 650, 'kw_alt' => 6, 'kw' => 40, 'tutar' => [2214, 1676, 1069, 589, 362]],
    ['cc_alt' => 100, 'cc' => 1200, 'kw_alt' => 6, 'kw' => 60, 'tutar' => [5719, 3398, 1676, 1069, 589]],
    ['cc_alt' => 100, 'cc' => null, 'kw_alt' => 6, 'kw' => null, 'tutar' => [13876, 9167, 5719, 4540, 2214]],
]];
$t2 = [
    'minibus' => [6875, 4540, 2214],
    'panelvan' => [
        ['cc' => 1900, 'kw' => 115, 'tutar' => [9167, 5719, 3398]],
        ['cc' => null, 'kw' => null, 'tutar' => [13876, 9167, 5719]],
    ],
    'otobus' => [
        ['koltuk' => 25, 'tutar' => [17370, 10372, 4540]],
        ['koltuk' => 35, 'tutar' => [20831, 17370, 6875]],
        ['koltuk' => 45, 'tutar' => [23182, 19662, 9167]],
        ['koltuk' => null, 'tutar' => [27811, 23182, 13876]],
    ],
    'kamyonet' => [
        ['kg' => 1500, 'tutar' => [6163, 4094, 2004]],
        ['kg' => 3500, 'tutar' => [12488, 7234, 4094]],
        ['kg' => 5000, 'tutar' => [18763, 15616, 6163]],
        ['kg' => 10000, 'tutar' => [20831, 17690, 8292]],
        ['kg' => 20000, 'tutar' => [25036, 20831, 12488]],
        ['kg' => null, 'tutar' => [31315, 25036, 14548]],
    ],
];
// Değer dilimi sınırları (ilk tescil yılı → 9 motor grubu). 2018: 7061 s.K. ile kanun metni; sonraki yıllar her yılın MTV
// genel tebliğinde ilan edilen tutarlar (2019 %15,9 · 2020 %12 · 2021 %9,11 · 2022 %25 · 2023 %61,5 · 2024 %58,46 ·
// 2025 %43,93 · 2026 %18,95; yüz liraya kadar kesirler atılır).
$sinir = static fn (int $a, int $b, int $c, int $d, int $e, int $f, int $g): array => [[$a, $b], [$a, $b], [$c], [$c], [$d], [$e], [$e], [$f], [$g]];
$sinirlar = [
    '2018' => $sinir(40000, 70000, 100000, 125000, 250000, 400000, 475000),
    '2019' => $sinir(46300, 81100, 115900, 144800, 289700, 463600, 550500),
    '2020' => $sinir(51800, 90800, 129800, 162100, 324400, 519200, 616500),
    '2021' => $sinir(56500, 99000, 141600, 176800, 353900, 566400, 672600),
    '2022' => $sinir(70600, 123700, 177000, 221000, 442300, 708000, 840700),
    '2023' => $sinir(114000, 199700, 285800, 356900, 714300, 1143400, 1357700),
    '2024' => $sinir(180600, 316400, 452800, 565500, 1131800, 1811800, 2151400),
    '2025' => $sinir(259900, 455300, 651700, 813900, 1628900, 2607700, 3096500),
    '2026' => $sinir(309100, 541500, 775100, 968100, 1937500, 3101800, 3683200),
];
$j = static fn (array $v): string => json_encode($v, JSON_UNESCAPED_UNICODE);

return [
    'slug' => 'mtv-hesaplama',
    'name' => 'MTV Hesaplama (Motorlu Taşıtlar Vergisi)',
    'category' => 'vergi-hesaplamalari',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Motorlu taşıtlar vergisi oranla değil, tarifedeki satırdan okunur. Satırı taşıtın türü, motor hacmi ya da elektrik motoru gücü, model yılı, ilk tescil tarihi ve gerekiyorsa taşıt değeri belirler; vergi Ocak ve Temmuz\'da iki taksitte ödenir.',
    'content' => <<<'HTML'
<h2>MTV nasıl hesaplanır?</h2>
<p>Motorlu taşıtlar vergisi (MTV), trafik siciline kayıtlı taşıtın sahibinden her yıl alınan maktu bir vergidir. Tutar bir oranla değil, 197 sayılı Kanun'a ekli tarifelerden okunur. Hangi satırın uygulanacağını taşıtın cinsi, motor silindir hacmi (elektrikli taşıtlarda motor gücü), yaşı ve 2018'den sonra tescil edilen otomobillerde taşıt değeri belirler. Hesap şu sırayla yapılır:</p>
<ol>
<li>Önce tarife seçilir. Otomobil, arazi taşıtı ve motosikletler (I) sayılı tarifeye; panelvan, minibüs, otobüs, kamyonet ve kamyonlar (II) sayılı tarifeye tabidir. 31.12.2017 veya öncesinde ilk kez tescil edilen otomobiller için değer dilimi içermeyen (I/A) sayılı tarife uygulanır.</li>
<li>Sonra yaş bulunur. Kanuna göre yaş, model yılına göre geçen süredir ve takvim yılı itibarıyla tespit edilir; taşıt, tescil belgesindeki model yılında 1 yaşındadır. Yani <code>yaş = vergi yılı − model yılı + 1</code>. 2024 model bir otomobil 2026'da 3 yaşındadır. Satın alma ya da tescil tarihi yaşı değiştirmez.</li>
<li>Satır, (I) sayılı tarifede motor grubu ile değer diliminden birlikte bulunur. Değer dilimi, taşıtın <strong>ilk tescil edildiği yılın</strong> sınırlarıyla belirlenir ve sonraki yıllarda değişmez. Taşıt değeri, teslim veya ithalde KDV matrahını oluşturan bedeldir; KDV dahil değildir, ÖTV ise dahildir (vade farkına hesaplanan ÖTV hariç).</li>
<li>Yıllık vergi Ocak ve Temmuz aylarında iki eşit taksitte ödenir; son gün 31 Ocak ve 31 Temmuz'dur.</li>
</ol>

<h2>Yıllık MTV formülü</h2>
<ul>
<li><code>Yıllık MTV = Tarife tutarı (satır × yaş sütunu)</code></li>
<li><code>Sadece elektrik motorlu taşıtta Yıllık MTV = Tarife tutarı × %25</code></li>
<li><code>Ocak taksiti = Temmuz taksiti = Yıllık MTV / 2</code></li>
</ul>
<p>(I) sayılı tarifenin yaş sütunları 1–3, 4–6, 7–11, 12–15 ve 16 ve üzeri; (II) sayılı tarifenin sütunları 1–6, 7–15 ve 16 ve üzeridir.</p>

<h2>MTV hesaplama örnekleri: benzinli, dizel ve elektrikli otomobil</h2>
<p>1.598 cm³ benzinli, 2024 model bir otomobil 10.05.2024'te ilk kez tescil edilmiş, KDV hariç taşıt değeri 450.000 TL olsun. 2026 için hesap:</p>
<table>
<thead><tr><th>Adım</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Tarife</td><td>(I) sayılı tarife, 1301–1600 cm³ grubu</td></tr>
<tr><td>2024 değer sınırları (1301–1600 cm³)</td><td>180.600 TL ve 316.400 TL</td></tr>
<tr><td>Değer dilimi</td><td>450.000 TL &gt; 316.400 TL, 6. satır</td></tr>
<tr><td>Yaş</td><td>2026 − 2024 + 1 = 3, 1–3 yaş sütunu</td></tr>
<tr><td>Yıllık MTV</td><td>12.028,00 TL</td></tr>
<tr><td>Ocak ve Temmuz taksiti</td><td>6.014,00 TL + 6.014,00 TL</td></tr>
</tbody>
</table>
<p>Aynı değer 2026 sınırlarıyla değerlendirilseydi 309.100–541.500 TL aralığına, yani 5. satıra (11.023 TL) düşerdi. Satırın ilk tescil yılına göre sabitlenmesi bu nedenle sonucu değiştirir.</p>
<p>İkinci örnek: 2015 model, 2015'te tescil edilmiş 1.461 cm³ dizel otomobil 2026'da 12 yaşındadır. (I/A) tarifesinde 1301–1600 cm³ satırının 12–15 yaş sütunu 3.077 TL'dir; taksitler 1.538,50 TL'dir.</p>
<p>Üçüncü örnek: 160 kW gücünde, 2025 model, 2025'te tescil edilmiş ve değeri 1.500.000 TL olan elektrikli otomobil 150–180 kW grubundadır (13–14. satırlar). 2025 sınırı 1.628.900 TL'yi aşmadığı için 13. satır uygulanır: 64.175 TL × %25 = 16.043,75 TL.</p>

<h2>Elektrikli taşıtta motor gücü, hibritte silindir hacmi</h2>
<p>Sadece elektrik motoru olan otomobillerde silindir hacmi yerine motor gücü esas alınır: 70 kW'a kadar 1300 cm³, 70–85 kW 1301–1600 cm³, 85–105 kW 1601–1800 cm³, 105–120 kW 1801–2000 cm³, 120–150 kW 2001–2500 cm³, 150–180 kW 2501–3000 cm³, 180–210 kW 3001–3500 cm³, 210–240 kW 3501–4000 cm³ ve 240 kW üzeri 4001 cm³ ve üzeri satırlarına karşılık gelir. Bulunan tutarın %25'i ödenir. Elektrikli motosikletlerde 6–15, 15–40, 40–60 ve 60 kW üzeri; elektrikli panelvanlarda 115 kW sınırı kullanılır. Hibrit taşıtlar için ayrı bir MTV kuralı yoktur; benzinli veya dizel gibi motor silindir hacmine göre vergilendirilir.</p>

<h2>Yıl içinde tescil ya da devirde araç vergisi</h2>
<ul>
<li>Yıl içinde ilk kez tescil edilen taşıtta ilk altı ayda tescil yapılırsa yıllık verginin tamamı tahakkuk eder; süresi geçmiş taksit tescilden itibaren bir ay içinde ödenir. Temmuz veya sonrasında tescilde yalnızca ikinci yarıya ait vergi tahakkuk eder.</li>
<li>İkinci el alımda vergi yeniden hesaplanmaz; Ocak ve Temmuz aylarında yapılan devirlerde o dönemin vergisi devirden önce ödenir.</li>
<li>(I/A) tarifesindeki otomobillerde vergi, Türkiye Sigorta Birliği'nin Ocak ayında ilan ettiği kasko değerinin %5'ini aşarsa bir önceki satırın aynı yaş tutarı uygulanır (197 sayılı Kanun geçici md. 8). Hesap formuna kasko değerini girerseniz bu kontrol yapılır.</li>
<li>100 cm³ altındaki motosikletler tarifede yer almaz. Engelli, diplomatik ve benzeri istisnalar araçta hesaplanmaz.</li>
<li>Son ödeme günü hafta sonuna denk gelirse süre izleyen ilk iş günü biter. Süresinde ödenmeyen vergiye gecikme zammı uygulanır.</li>
</ul>

<p>Araç alımında ödenen özel tüketim vergisini <a href="/araclar/otv-hesaplama">ÖTV hesaplama</a>, sürücü belgesi harcını <a href="/araclar/harc-hesaplama">harç hesaplama</a> gösterir.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=197&amp;MevzuatTur=1&amp;MevzuatTertip=5">197 sayılı Motorlu Taşıtlar Vergisi Kanunu</a> md. 2 (yaş ve taşıt değeri tanımları), md. 5 ((I) sayılı tarife ve elektrikli otomobil, motosiklet kuralları), md. 6 ((II) sayılı tarife), md. 9 (Ocak ve Temmuz taksitleri), md. 10 (yeniden değerleme ve kesir kuralı), md. 11 (yaşın model yılına göre belirlenmesi) ve geçici md. 8 ((I/A) sayılı tarife). 2026 tutarları, 30.12.2025 tarihli ve 10783 sayılı Cumhurbaşkanı Kararı ile %18,95 olarak belirlenen artış oranına göre hazırlanan Motorlu Taşıtlar Vergisi Genel Tebliği (Seri No: 58) ile ilan edilmiştir (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>). 2027 tutarları Aralık sonunda yayımlandığında güncellenecektir. Kaynak ve kontrol tarihi: 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'MTV hesabında taşıtın yaşı nasıl bulunur?', 'a' => 'Yaş model yılına göre takvim yılı esas alınarak bulunur ve taşıt model yılında 1 yaşında sayılır. 2024 model bir taşıt 2025\'te 2, 2026\'da 3 yaşındadır. Tescil veya satın alma tarihi yaşı etkilemez.'],
        ['q' => 'Taşıt değeri olarak hangi tutar dikkate alınır?', 'a' => 'Taşıtın ilk iktisabında KDV matrahını oluşturan bedel, yani KDV hariç, ÖTV dahil satış bedelidir. Bu değer yalnızca 1.1.2018 ve sonrasında ilk kez tescil edilen otomobil, arazi taşıtı ve benzerlerinde kullanılır.'],
        ['q' => 'Değer dilimi her yıl yeniden mi belirlenir?', 'a' => 'Hayır. Taşıtın ilk tescil tarihinde değerine isabet eden satır sonraki yıllarda da esas alınır. Araç, tescil yılının sınırlarıyla hangi satıra girdiyse o satırda kalır; yalnızca o satırın tutarı her yıl güncellenir.'],
        ['q' => 'Elektrikli araçlar ne kadar MTV öder?', 'a' => 'Sadece elektrik motoru olan otomobil, motosiklet ve (II) sayılı tarifedeki taşıtlar, motor gücüne karşılık gelen satırdaki tutarın %25\'i oranında vergilendirilir. Hibrit taşıtlar silindir hacmine göre tam tutar öder.'],
        ['q' => 'MTV ne zaman ödenir?', 'a' => 'Yıllık vergi iki eşit taksitle Ocak ve Temmuz ayları içinde ödenir. Yıl içinde yeni tescil edilen taşıtta süresi geçmiş taksit tescilden itibaren bir ay içinde ödenir.'],
        ['q' => '2027 MTV tutarları ne zaman belli olur?', 'a' => 'Yeni yıl tutarları genellikle Aralık sonunda Resmî Gazete\'de yayımlanan MTV genel tebliği ile ilan edilir. Tebliğ yayımlandığında araçtaki tarifeler güncellenecek ve dönem seçiminden 2027 seçilebilecektir.'],
    ],
    'settings' => [
        ['mtv_tarife_1_2018_sonrasi', $j($t1), 'MTV (I) sayılı tarife — 1.1.2018 sonrası tescilli otomobil (JSON: gruplar[cc, kw üst sınırı, satirlar[değer dilimi][5 yaş grubu]])', 120],
        ['mtv_tarife_1_2018_oncesi', $j($t1a), 'MTV (I/A) sayılı tarife — 31.12.2017 ve öncesi tescilli otomobil (JSON: gruplar[cc, kw üst sınırı, tutar[5 yaş grubu]])', 121],
        ['mtv_tarife_motosiklet', $j($moto), 'MTV (I) sayılı tarife — motosikletler (JSON: gruplar[cc_alt, cc, kw_alt, kw, tutar[5 yaş grubu]])', 122],
        ['mtv_tarife_2', $j($t2), 'MTV (II) sayılı tarife (JSON: minibus[3 yaş grubu], panelvan[cc, kw], otobus[koltuk], kamyonet[kg]; yaş 1-6, 7-15, 16+)', 123],
        ['mtv_deger_sinirlari', $j($sinirlar), 'MTV taşıt değeri dilim sınırları, ilk tescil yılına göre (JSON: {"yıl":[9 motor grubu için üst sınırlar]}); yeni yıl anahtarı eklenir', 124],
        ['mtv_elektrikli_orani', '25', 'MTV: sadece elektrik motorlu taşıtlarda tarife tutarına uygulanan oran (%) — 197 s.K. md. 5, 6', 125],
        ['mtv_kasko_payi_orani', '5', 'MTV: tarife tutarının aşamayacağı kasko değeri payı (%, 197 s.K. geçici md. 8; aşarsa bir önceki satır)', 160],
    ],
];
