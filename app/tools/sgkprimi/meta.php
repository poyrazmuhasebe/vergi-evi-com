<?php
declare(strict_types=1);

return [
    'slug' => 'sgk-primi-hesaplama',
    'name' => 'SGK Primi Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'SGK primi, o ay bildirilen prime esas kazanca sigorta kollarının işçi ve işveren oranları uygulanarak bulunur; kazanç, gün sayısıyla orantılı alt ve üst sınırın dışına çıkamaz. Hesap hizmet akdiyle çalışanlar (4/a) içindir.',
    'content' => <<<'HTML'
<h2>SGK primi nasıl hesaplanır?</h2>
<p>SGK primi, sigortalının o ay için bildirilen prime esas kazancı (PEK) üzerinden hesaplanır. PEK; ücret, prim, ikramiye ve benzeri prime tabi tüm kazançların toplamıdır. Bu tutar, gün sayısıyla orantılı bir alt sınırın altında ve üst sınırın üstünde olamaz. Prim tutarı, PEK'e sigorta kollarının işçi ve işveren oranları uygulanarak bulunur. Araç 4/a kapsamındaki, yani hizmet akdiyle çalışan sigortalılar içindir.</p>
<table>
<thead><tr><th>Adım</th><th>Kural</th></tr></thead>
<tbody>
<tr><td>PEK alt sınırı</td><td><code>brüt asgari ücret / 30 × prim günü</code>. 2026'da günlük 1.101,00 TL, 30 gün için 33.030,00 TL.</td></tr>
<tr><td>PEK üst sınırı</td><td>Alt sınırın 9 katı. 2026'da günlük 9.909,00 TL, 30 gün için 297.270,00 TL.</td></tr>
<tr><td>PEK</td><td>Brüt kazanç alt sınırın altındaysa alt sınır, üst sınırın üstündeyse üst sınır, aradaysa brüt kazancın kendisi.</td></tr>
<tr><td>Primler</td><td>PEK × oran. Her kalem kuruşa yuvarlanır.</td></tr>
</tbody>
</table>

<h2>2026 SGK prim oranları: işçi ve işveren payı (4/a)</h2>
<table>
<thead><tr><th>Sigorta kolu</th><th>İşçi</th><th>İşveren</th><th>Toplam</th></tr></thead>
<tbody>
<tr><td>Malullük, yaşlılık ve ölüm</td><td>%9</td><td>%12</td><td>%21</td></tr>
<tr><td>Genel sağlık sigortası</td><td>%5</td><td>%7,5</td><td>%12,5</td></tr>
<tr><td>Kısa vadeli sigorta kolları</td><td>—</td><td>%2,25</td><td>%2,25</td></tr>
<tr><td>İşsizlik sigortası</td><td>%1</td><td>%2</td><td>%3</td></tr>
<tr><td><strong>Toplam</strong></td><td><strong>%15</strong></td><td><strong>%23,75</strong></td><td><strong>%38,75</strong></td></tr>
</tbody>
</table>
<p>Şartları taşıyan özel sektör işverenlerinde işveren payından Hazine indirimi düşülür: 2026'da imalat sektöründe 5 puan, diğer sektörlerde 2 puan. İşsizlik sigortasında ayrıca PEK'in %1'i kadar devlet payı vardır; işçi ve işveren ödemediği için tabloda yoktur.</p>

<h2>Asgari ücretlinin 30 günlük primi</h2>
<p>PEK 33.030,00 TL. İşçi payı: malullük-yaşlılık-ölüm 2.972,70 TL, genel sağlık 1.651,50 TL, işsizlik 330,30 TL; toplam 4.954,50 TL. İşveren payı teşvik öncesi: malullük-yaşlılık-ölüm 3.963,60 TL, genel sağlık 2.477,25 TL, kısa vadeli sigorta kolları 743,18 TL, işsizlik 660,60 TL; toplam 7.844,63 TL. İmalat dışı işyerinde 2 puanlık Hazine teşviki 660,60 TL düşülünce işverenin ödeyeceği prim 7.184,03 TL, SGK'ya ödenecek toplam prim 12.138,53 TL olur.</p>
<p>2027 tabanı 42.966,00 TL'dir (günlük 1.432,20 TL; {{yeniyil:kayit-asgari-ucret-2027}}). Aynı oranlarla işçi payı 6.444,90 TL, imalat dışı işyerinde teşvikten sonra kalan işveren payı 9.345,11 TL, toplam prim 15.790,01 TL eder. Üst sınır ayda 386.694,00 TL, günde 12.889,80 TL'dir.</p>

<h2>Örnek: 30 gün, 50.000 TL brüt; kim ne kadar prim öder?</h2>
<table>
<thead><tr><th>Kalem</th><th>İşçi</th><th>İşveren</th></tr></thead>
<tbody>
<tr><td>Malullük, yaşlılık ve ölüm (%9 / %12)</td><td>4.500,00</td><td>6.000,00</td></tr>
<tr><td>Genel sağlık (%5 / %7,5)</td><td>2.500,00</td><td>3.750,00</td></tr>
<tr><td>Kısa vadeli sigorta kolları (— / %2,25)</td><td>—</td><td>1.125,00</td></tr>
<tr><td>İşsizlik (%1 / %2)</td><td>500,00</td><td>1.000,00</td></tr>
<tr><td>Toplam (teşvik öncesi)</td><td>7.500,00</td><td>11.875,00</td></tr>
<tr><td>Hazine teşviki: imalat dışı 2 puan / imalat 5 puan</td><td>—</td><td>−1.000,00 / −2.500,00</td></tr>
<tr><td><strong>Ödenecek: imalat dışı / imalat</strong></td><td><strong>7.500,00</strong></td><td><strong>10.875,00 / 9.375,00</strong></td></tr>
</tbody>
</table>
<p>SGK'ya ödenecek toplam prim imalat dışı işyerinde 18.375,00 TL, imalat işyerinde 16.875,00 TL, teşviksiz 19.375,00 TL'dir.</p>

<h2>Eksik günlü ayda prim sınırları</h2>
<p>Alt ve üst sınır gün sayısıyla orantılıdır. 20 gün çalışılan ve 20.000,00 TL brüt ücret ödenen bir ayda alt sınır 1.101,00 × 20 = 22.020,00 TL'dir. Ücret alt sınırın altında kaldığı için primler 22.020,00 TL üzerinden hesaplanır: işçi payı 3.303,00 TL, imalat dışı işyerinde işveren payı 4.789,35 TL. 10 gün için 200.000,00 TL ödenen bir ayda ise üst sınır 99.090,00 TL'dir; aşan 100.910,00 TL için prim alınmaz.</p>
<p>Eksik gün; ücretsiz izin, rapor, devamsızlık ya da ay içinde giriş-çıkıştan doğar ve aylık prim ve hizmet belgesinde nedeniyle birlikte bildirilir. Kısmi süreli çalışanlarda prim günü, ay içinde çalışılan toplam saatin 7,5'e bölünmesiyle bulunur.</p>

<h2>Teşvikten yararlanma şartları</h2>
<ul>
<li>Hazine teşviki; muaccel prim borcu bulunmaması, bildirgelerin ve primlerin süresinde verilmesi ve ödenmesi gibi şartlara bağlıdır. Kamu işyerleri yararlanamaz.</li>
<li>Asgari ücret desteği ve 6111, engelli istihdamı gibi diğer teşvikler bu hesapta yer almaz.</li>
<li>Sosyal güvenlik destek primine tabi çalışan emekliler, çıraklar, stajyerler ve yabancı uyruklu bazı sigortalılar için farklı oranlar uygulanır.</li>
<li>Kendi adına bağımsız çalışanların (4/b, Bağ-Kur) primi farklı kurallara tabidir; bunun için Bağ-Kur primi hesaplama aracını kullanın.</li>
<li>Gelir vergisi, damga vergisi ve net ücret dahil tam bordroyu maaş hesaplama ya da işveren maliyeti hesaplama aracı çıkarır.</li>
</ul>

<p>Kendi adına çalışanların primini <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a>, raporlu günlerde SGK'nın ödediği ödeneği <a href="/araclar/rapor-parasi-hesaplama">rapor parası hesaplama</a> gösterir. Özel bina inşaatı ve ihale işlerinde bildirilmesi gereken en az işçilik tutarı ayrı bir hesaptır: <a href="/araclar/asgari-iscilik-hesaplama">SGK asgari işçilik hesaplama</a>.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81 (sigorta kollarına göre prim oranları ve 81/1-ı Hazine indirimi) ve md. 82 (prime esas kazancın alt ve üst sınırları).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 49 (işsizlik sigortası primi oranları).</li>
<li>7566 sayılı Kanun: 1 Ocak 2026'dan itibaren malullük, yaşlılık ve ölüm sigortası işveren payının %12'ye çıkması, üst sınırın asgari ücretin 9 katı olması ve imalat dışı sektörlerde Hazine indiriminin 2 puan uygulanması (SGK 2026/1 sayılı Genelge).</li>
</ul>
<p>Alt ve üst sınırı belirleyen 2026 brüt asgari ücreti: Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>; 2027 için <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>).</p>
<p>Oranlar 2026 yılı için 22.11.2026 tarihinde kontrol edilmiştir. Sonuçlar bilgilendirme amaçlıdır; bildirimde işyerinizin SGK kayıtlarını esas alın.</p>
HTML,
    'faq' => [
        ['q' => '2026\'da SGK primi işçi ve işveren payı yüzde kaç?', 'a' => 'İşsizlik sigortası dahil işçi payı %15 (SGK %14 + işsizlik %1), işveren payı %23,75\'tir (SGK %21,75 + işsizlik %2). İşveren payından şartları taşıyanlar için imalatta 5, diğer sektörlerde 2 puan Hazine indirimi düşülür.'],
        ['q' => 'Asgari ücretli bir çalışanın aylık SGK primi ne kadar?', 'a' => '30 gün çalışan asgari ücretli için işçi payı 4.954,50 TL\'dir. İşveren payı teşvik öncesi 7.844,63 TL, imalat dışı işyerinde 2 puanlık teşvikten sonra 7.184,03 TL\'dir.'],
        ['q' => 'Ücret asgari ücretin altındaysa prim neden üzerinden hesaplanır?', 'a' => 'Prime esas kazanç, gün sayısına göre belirlenen alt sınırdan (2026\'da günlük 1.101,00 TL) az olamaz. Tam ay çalışmada daha düşük ücret ödense bile prim 33.030,00 TL üzerinden alınır.'],
        ['q' => 'Eksik günde taban ve tavan nasıl değişir?', 'a' => 'İkisi de gün sayısıyla orantılıdır: alt sınır günlük 1.101,00 TL × gün, üst sınır günlük 9.909,00 TL × gün. Örneğin 15 günlük ayda alt sınır 16.515,00 TL, üst sınır 148.635,00 TL olur. 2027\'de günlük sınırlar 1.432,20 TL ve 12.889,80 TL\'dir.'],
        ['q' => 'Bağ-Kur primi de bu araçla hesaplanabilir mi?', 'a' => 'Hayır. Bu araç 4/a (hizmet akdiyle çalışan) sigortalılar içindir. Kendi adına bağımsız çalışanların (4/b) primi için Bağ-Kur primi hesaplama aracını kullanın.'],
    ],
    'settings' => [
        ['sgkprimi_myo_isci', '9', 'SGK primi: malullük, yaşlılık ve ölüm sigortası işçi payı (%) — 5510 md. 81/1-a', 92],
        ['sgkprimi_myo_isveren', '12', 'SGK primi: malullük, yaşlılık ve ölüm sigortası işveren payı (%) — 7566 s.K. ile 2026', 93],
        ['sgkprimi_gss_isveren', '7.5', 'SGK primi: genel sağlık sigortası işveren payı (%) — 5510 md. 81/1-f (işçi payı = SGK işçi oranı − MYÖ işçi)', 94],
    ],
];
