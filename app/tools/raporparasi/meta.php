<?php
declare(strict_types=1);

return [
    'slug' => 'rapor-parasi-hesaplama',
    'name' => 'Rapor Parası Hesaplama (Geçici İş Göremezlik)',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'users',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'İstirahat raporlu günler için SGK doğrudan çalışana geçici iş göremezlik ödeneği, yani rapor parası öder. Tutar son 12 ayın prime esas kazancına, yatarak ya da ayakta tedaviye ve 2026 alt ve üst sınırlarına bağlıdır.',
    'content' => <<<'HTML'
<h2>Rapor parası nedir?</h2>
<p>Sigortalı çalışan hastalık, iş kazası, meslek hastalığı ya da doğum nedeniyle istirahat raporu aldığında çalışamadığı günler için SGK'dan <strong>geçici iş göremezlik ödeneği</strong> alır. Halk arasında bu ödemeye rapor parası denir. Ödenek 5510 sayılı Kanun'un 18. maddesine dayanır ve SGK doğrudan çalışana öder. İşveren rapor günleri için ücret ödemek zorunda değildir; toplu iş sözleşmesi ya da iş sözleşmesi aksini öngörebilir.</p>

<h2>Hangi durumda kaçıncı günden ödenir?</h2>
<ul>
<li><strong>İş kazası ve meslek hastalığı:</strong> prim gün şartı yoktur. Raporun ilk gününden itibaren her gün için ödenir.</li>
<li><strong>Hastalık:</strong> iş göremezliğin başladığı tarihten önceki 1 yılda en az <strong>90 gün</strong> kısa vadeli sigorta primi bildirilmiş olmalıdır. Ödenek raporun <strong>3. gününden</strong> başlar.</li>
<li><strong>Analık:</strong> doğumdan önceki 1 yılda en az 90 gün prim şartıyla ödenir. Süre doğumdan önce 8 hafta, doğumdan sonra 16 hafta olmak üzere toplam 24 haftadır (168 gün). Çoğul gebelikte doğum öncesine 2 hafta eklenir (182 gün). Hekim onayıyla doğuma daha yakın bir tarihe kadar çalışılırsa çalışılan süre doğum sonrasına eklenir; toplam gün değişmez.</li>
</ul>

<h2>Nasıl hesaplanır?</h2>
<ol>
<li><strong>Günlük kazanç:</strong> raporun başladığı tarihten önceki 12 aydaki prime esas kazançların toplamı, bu kazançlara ait prim gün sayısına bölünür. 7537 sayılı Kanun ile 21.12.2024'ten itibaren son 3 ay yerine son 12 ay esas alınır.</li>
<li><strong>Sınırlar:</strong> günlük kazanç, günlük prime esas kazanç alt sınırından (2026'da 33.030 / 30 = 1.101,00 TL) az, üst sınırından (297.270 / 30 = 9.909,00 TL) fazla olamaz. Son 12 ayda 180 günden az prim bildirilmişse günlük kazanç alt sınırın iki katını (2.202,00 TL) geçemez.</li>
<li><strong>Oran:</strong> yatarak tedavide günlük kazancın yarısı, ayakta tedavide ve analıkta üçte ikisi ödenir.</li>
</ol>
<p><code>Rapor parası = günlük kazanç × 1/2 × yatarak gün + günlük kazanç × 2/3 × ayakta gün</code></p>
<p>2026'da günlük ödenek ayakta tedavide en az 734,00 TL, en çok 6.606,00 TL; yatarak tedavide en az 550,50 TL, en çok 4.954,50 TL'dir.</p>
<p>2027 için günlük kazanç sınırları 1.432,20 TL ile 12.889,80 TL'dir (asgari ücret {{yeniyil:kayit-asgari-ucret-2027}}). Ödenek ayakta tedavide 954,80–8.593,20 TL, yatarak tedavide 716,10–6.444,90 TL aralığına çıkar; 180 günden az primi olanlarda günlük kazanç 2.864,40 TL ile sınırlanır.</p>

<h2>Örnek hesaplama</h2>
<p>Son 12 ayda 360 gün çalışmış ve toplam 540.000 TL prime esas kazancı olan bir çalışanın günlük kazancı 540.000 / 360 = 1.500,00 TL'dir.</p>
<table>
<thead><tr><th>Durum</th><th>Hesap</th><th>Rapor parası</th></tr></thead>
<tbody>
<tr><td>Hastalık, 10 gün ayakta</td><td>(10 − 2) × 1.000,00</td><td>8.000,00 TL</td></tr>
<tr><td>Hastalık, 5 gün yatarak + 10 gün ayakta (rapor yatarakla başlıyor)</td><td>3 × 750,00 + 10 × 1.000,00</td><td>12.250,00 TL</td></tr>
<tr><td>İş kazası, 10 gün ayakta</td><td>10 × 1.000,00</td><td>10.000,00 TL</td></tr>
<tr><td>Analık, tekil gebelik</td><td>168 × 1.000,00</td><td>168.000,00 TL</td></tr>
</tbody>
</table>
<p>Aynı kazanç 150 prim gününe ait olsaydı (450.000 TL / 150 gün = 3.000 TL) 180 gün kuralı nedeniyle günlük kazanç 2.202,00 TL ile sınırlanır ve ayakta tedavide günlük ödenek 1.468,00 TL olurdu.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kazanç olarak SGK hizmet dökümündeki prime esas kazançları girin. Prim, ikramiye gibi ödemeler hesaba girmişse günlük kazanç, ücretin ücret alınan güne bölünmesiyle bulunan tutarın %50 fazlasını aşamaz (md. 17). Araç bu sınırı ayrıca kontrol etmez.</li>
<li>Kesintisiz uzatma raporunda ilk 2 gün yeniden düşülmez, uzatma günlerinin tamamı ödenir. Araç her hesapta ilk 2 günü düştüğünden uzatma raporunu ayrı hesaplıyorsanız sonuca 2 günlük ödeneği ekleyin.</li>
<li>Rapor süresince işyerinde çalışılmamış olmalıdır. İşveren, raporlu günleri e-Bildirge'de "çalışılmadığına dair bildirim" ile onaylar. Onay verilmeden ödeme yapılmaz.</li>
<li>Ödenek GVK md. 25/6 uyarınca gelir vergisinden istisnadır. Araç kesinti hesaplamaz ve brüt tutarı gösterir.</li>
<li>İşveren rapor süresinde ücret ödüyorsa SGK ödeneği ile ücret arasındaki fark toplu iş sözleşmesindeki hükme göre belirlenir. Bazı sözleşmelerde ilk 2 günün ücretinin işverence ödenmesi öngörülür.</li>
</ul>

<p>Çalışılan günlerin ücretinden yapılan kesintiler için <a href="/araclar/maas-hesaplama">brütten nete maaş hesaplama</a> aracına bakabilirsiniz. Analık izninin tarihleri ve doğum parası için <a href="/araclar/dogum-izni-hesaplama">doğum izni hesaplama</a> aracı kullanılabilir.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 15, 16, 17 (7537 sayılı Kanun md. 25 ile değişik birinci fıkra, yürürlük 21.12.2024), md. 18 (doğum sonrası 16 hafta) ve md. 82; SGK 2025/3 sayılı Genelge; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 25/6. Alt ve üst sınırlar sitenin ortak 2026 parametrelerinden (brüt asgari ücret 33.030 TL, tavan katsayısı 9) türetilir; asgari ücretin dayanağı Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>; 2027 için <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>). Kaynak: mevzuat.gov.tr güncel 5510 sayılı Kanun metni. Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında rapor parası günlük ne kadar?', 'a' => 'Ödenek günlük kazancınıza göre değişir. Ayakta tedavide günlük kazancın üçte ikisi, yatarak tedavide yarısı ödenir. 2026\'da ayakta tedavide günlük en az 734,00 TL, en çok 6.606,00 TL ödenir. 2027\'de bu sınırlar 954,80 TL ve 8.593,20 TL olur.'],
        ['q' => 'Hastalık raporunun ilk iki günü ödenir mi?', 'a' => 'SGK hastalık halinde ödeneği iş göremezliğin 3. gününden itibaren öder. İlk 2 gün için SGK ödemesi yoktur. Bu günlerin ücretinin işverence ödenmesi ancak toplu iş sözleşmesi ya da iş sözleşmesinde öngörülmüşse zorunludur. İş kazası ve meslek hastalığında ilk günden ödenir.'],
        ['q' => 'Rapor parası için kaç gün prim gerekir?', 'a' => 'Hastalık ve analık ödeneği için rapordan (analıkta doğumdan) önceki 1 yılda en az 90 gün kısa vadeli sigorta primi bildirilmiş olmalıdır. İş kazası ve meslek hastalığında prim gün şartı aranmaz.'],
        ['q' => 'Doğum izni rapor parası kaç gün ödenir?', 'a' => 'Analık ödeneği doğumdan önce 8, sonra 16 hafta olmak üzere 168 gün için ödenir. Çoğul gebelikte doğum öncesi süre 2 hafta uzar ve toplam 182 gün olur. Günlük tutar, günlük kazancın üçte ikisidir.'],
        ['q' => 'Rapor parasından vergi kesilir mi?', 'a' => 'SGK\'nın ödediği geçici iş göremezlik ödeneği GVK md. 25/6 kapsamında gelir vergisinden istisnadır. SGK primi de kesilmez. Araç bu nedenle brüt ödenek tutarını gösterir.'],
    ],
    'settings' => [
        ['raporparasi_prim_sarti', '90', 'Rapor parası: hastalık ve analıkta son 1 yıldaki asgari kısa vadeli prim günü (5510 md. 18)', 63],
        ['raporparasi_sinir_gun', '180', 'Rapor parası: bu günden az primde günlük kazanç alt sınırın 2 katıyla sınırlı (5510 md. 17/1)', 63],
        ['raporparasi_bekleme_gun', '2', 'Rapor parası: hastalıkta ödenmeyen ilk gün sayısı (ödenek 3. günden başlar)', 63],
        ['raporparasi_analik_gun', '168', 'Rapor parası: analık ödeneği gün sayısı, tekil gebelik (8 + 16 hafta)', 63],
        ['raporparasi_analik_cogul_gun', '182', 'Rapor parası: analık ödeneği gün sayısı, çoğul gebelik (10 + 16 hafta)', 63],
    ],
];
