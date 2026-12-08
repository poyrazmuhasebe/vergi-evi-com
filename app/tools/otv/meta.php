<?php
declare(strict_types=1);

return [
    'slug' => 'otv-hesaplama',
    'name' => 'ÖTV Hesaplama (Binek Araç)',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'calc',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Otomobilde ÖTV oranını motor hacmi, elektrikli ve hibrit araçlarda motor gücü ve vergisiz fiyatın matrah dilimi belirler; KDV ise ÖTV dahil tutar üzerinden hesaplanır. Motosikletler 87.11 oranlarıyla (%8, %37, elektrikli %3) ayrı bir seçenektir.',
    'content' => <<<'HTML'
<h2>Otomobilde ÖTV nasıl hesaplanır?</h2>
<p>Binek otomobiller 4760 sayılı Özel Tüketim Vergisi Kanununa ekli (II) sayılı listenin 87.03 G.T.İ.P. numarasında yer alır. ÖTV, aracın ilk iktisabında <strong>vergisiz satış bedeli</strong> (ÖTV matrahı) üzerinden alınır; oran motor silindir hacmine, hibrit ve elektrikli araçlarda ayrıca motor gücüne ve matrahın hangi dilimde kaldığına göre belirlenir. KDV ise ÖTV dahil tutar üzerinden hesaplanır:</p>
<p><code>ÖTV = vergisiz fiyat × ÖTV oranı</code><br><code>KDV = (vergisiz fiyat + ÖTV) × %20</code><br><code>Anahtar teslim fiyat = vergisiz fiyat + ÖTV + KDV</code></p>
<p>Oran, matrahın tamamına uygulanır; gelir vergisindeki gibi dilim dilim hesaplanmaz. Bu nedenle matrah bir sınırı birkaç lira aştığında ÖTV oranı ve fiyat sıçrar.</p>

<h2>2026'da uygulanan oranlar</h2>
<p>Oran ve matrah sınırları 23 Temmuz 2025 tarihli ve 10115 sayılı Cumhurbaşkanı Kararıyla belirlenmiştir (Resmî Gazete 24.07.2025). Sınırlar "aşmayanlar" ifadesiyle yazıldığından sınır tutarı alt dilime dahildir.</p>
<table>
<thead><tr><th>Araç</th><th>ÖTV matrahı</th><th>Oran</th></tr></thead>
<tbody>
<tr><td rowspan="4">1.400 cm³'e kadar</td><td>650.000 TL'ye kadar</td><td>%70</td></tr>
<tr><td>650.000 – 900.000 TL</td><td>%75</td></tr>
<tr><td>900.000 – 1.100.000 TL</td><td>%80</td></tr>
<tr><td>1.100.000 TL üzeri</td><td>%90</td></tr>
<tr><td rowspan="4">1.400 – 1.600 cm³</td><td>850.000 TL'ye kadar</td><td>%75</td></tr>
<tr><td>850.000 – 1.100.000 TL</td><td>%80</td></tr>
<tr><td>1.100.000 – 1.650.000 TL</td><td>%90</td></tr>
<tr><td>1.650.000 TL üzeri</td><td>%100</td></tr>
<tr><td rowspan="2">1.600 – 2.000 cm³</td><td>1.650.000 TL'ye kadar</td><td>%150</td></tr>
<tr><td>1.650.000 TL üzeri</td><td>%170</td></tr>
<tr><td>1.600 – 1.800 cm³ hibrit, elektrik motoru 50 kW'tan güçlü</td><td>1.250.000 TL'ye kadar / üzeri</td><td>%70 / %80</td></tr>
<tr><td>2.000 cm³ üzeri</td><td>Tüm matrahlar</td><td>%220</td></tr>
<tr><td>2.000 – 2.500 cm³ hibrit, elektrik motoru 100 kW'tan güçlü</td><td>1.650.000 TL'ye kadar / üzeri</td><td>%150 / %170</td></tr>
<tr><td>Şarj edilebilir hibrit, 1.600 cm³'e kadar</td><td>1.350.000 TL'ye kadar / üzeri</td><td>%45 / %75</td></tr>
<tr><td>Şarj edilebilir hibrit, 1.600 – 1.800 cm³</td><td>1.350.000 TL'ye kadar</td><td>%85</td></tr>
<tr><td>Elektrikli, 160 kW'a kadar</td><td>1.650.000 TL'ye kadar / üzeri</td><td>%25 / %55</td></tr>
<tr><td>Elektrikli, 160 kW üzeri</td><td>1.650.000 TL'ye kadar / üzeri</td><td>%65 / %75</td></tr>
</tbody>
</table>
<p>Şarj edilebilir hibrit satırları; ağırlıklı birleşik CO₂ emisyonu 25 g/km'nin altında ve eşdeğer elektrikli menzili en az 70 km olan araçlar içindir. Karar, 1.600–1.800 cm³ şarj edilebilir hibritlerde 1.350.000 TL'yi aşan matrah ile 1.800 cm³'ü aşanlar için ayrı satır içermez. Bu durumlarda araç tahmini bir oran uygulamaz, sonuç yerine "Kararda satır yok" uyarısı gösterir.</p>

<h2>Asgari ÖTV tutarı</h2>
<p>7590 sayılı Kanunun 14. maddesiyle (Resmî Gazete 31.07.2026, 33326) ÖTV Kanununun 12. maddesine eklenen hükme göre 31 Temmuz 2026'dan itibaren 87.03'teki otomobillerde oranla hesaplanan ÖTV <strong>100.000 TL'den az olamaz</strong> (L sınıfı araçlarda 30.000 TL). Bu taban, düşük oranlı ve düşük fiyatlı elektrikli araçlarda etkilidir: vergisiz fiyatı 400.000 TL'nin altındaki %25 oranlı bir elektrikli araçta ÖTV 100.000 TL'ye tamamlanır (2026 tutarıyla).</p>
<p>Asgari tutarlar her yıl bir önceki yıl için Vergi Usul Kanununa göre belirlenen yeniden değerleme oranında artırılır ve 100 TL'yi aşmayan kesirler dikkate alınmaz. 2026 yılı yeniden değerleme oranı %27,83 olarak ilan edildiğinden (599 Sıra No. VUK Genel Tebliği, Resmî Gazete 24.11.2026, 33440) asgari tutar <strong>01.01.2027'den itibaren 127.800 TL</strong>'dir (100.000 × 1,2783 = 127.830 TL; kesir atılarak). L sınıfı araçlarda aynı hesapla 38.300 TL olur. Cumhurbaşkanı, aynı maddeye eklenen (ç) bendiyle bu tutarları 10 katına kadar artırmaya veya sıfıra indirmeye yetkilidir. Araç, hesap tarihinde (seçili dönem; seçim yoksa bugün) yürürlükte olan tutarı uygular.</p>

<h2>Örnek hesaplamalar</h2>
<ol>
<li><strong>1.4 litre benzinli:</strong> Vergisiz fiyat 600.000 TL ise oran %70, ÖTV 420.000 TL, KDV (600.000 + 420.000) × %20 = 204.000 TL ve anahtar teslim fiyat <strong>1.224.000 TL</strong>'dir.</li>
<li><strong>1.6 litre dizel:</strong> Vergisiz fiyat 1.000.000 TL ise oran %80, ÖTV 800.000 TL, KDV 360.000 TL, anahtar teslim fiyat <strong>2.160.000 TL</strong>'dir. Ters hesapta 2.160.000 TL girildiğinde vergisiz fiyat yine 1.000.000 TL bulunur.</li>
<li><strong>150 kW elektrikli:</strong> Vergisiz fiyat 1.200.000 TL ise ÖTV %25 ile 300.000 TL, KDV 300.000 TL, anahtar teslim fiyat 1.800.000 TL'dir. Vergisiz fiyat 350.000 TL olsaydı oranla bulunan 87.500 TL yerine 100.000 TL ÖTV alınır ve fiyat 540.000 TL olurdu; 01.01.2027'den itibaren ÖTV 127.800 TL, anahtar teslim fiyat 573.360 TL olur.</li>
</ol>

<h2>Anahtar teslim fiyattan geri hesap</h2>
<p>Ters hesapta araç, fiyatı önce KDV'den arındırır, sonra her dilim için "vergisiz fiyat × (1 + oran)" eşitliğini çözer ve sonucu o dilimin sınırları içinde olan oranı seçer. Dilim geçişlerinde fiyat sıçradığından bazı anahtar teslim fiyatlara karşılık gelen bir vergisiz fiyat yoktur. Örneğin 1.400 cm³'e kadar bir araçta vergisiz fiyat 650.000 TL iken anahtar teslim fiyat 1.326.000 TL'dir; matrah bu sınırı aştığında oran %75'e çıkar ve fiyat 1.365.000 TL'nin üzerine geçer. Aradaki bir tutar girildiğinde araç sınırdaki iki fiyatı gösterir.</p>

<h2>Motosiklette ÖTV</h2>
<p>Motosikletler (mopedler dahil) (II) sayılı listenin 87.11 G.T.İ.P. numarasında yer alır. Otomobilden farklı olarak <strong>matrah dilimi yoktur</strong>: oran yalnız motor silindir hacmine, sadece elektrik motorlu motosikletlerde ise motor gücüne göre belirlenir ve fiyat ne olursa olsun değişmez. Asgari ÖTV tutarı (100.000 TL) yalnız 87.03'teki otomobiller için öngörüldüğünden motosiklette uygulanmaz. Araçta "Motosiklet" seçeneğini işaretleyin.</p>
<table>
<thead><tr><th>Motosiklet</th><th>G.T.İ.P.</th><th>Oran</th></tr></thead>
<tbody>
<tr><td>Benzinli / hibrit, silindir hacmi 250 cm³'e kadar (250 dahil)</td><td>87.11</td><td>%8</td></tr>
<tr><td>Benzinli / hibrit, silindir hacmi 250 cm³'ü geçen</td><td>87.11</td><td>%37</td></tr>
<tr><td>Sadece elektrik motorlu, motor gücü 20 kW'a kadar</td><td>8711.60.90.00.12</td><td>%3</td></tr>
<tr><td>Sadece elektrik motorlu, motor gücü 20 kW'ı geçen</td><td>8711.60.90.00.11</td><td>%37</td></tr>
<tr><td>Pedal yardımlı, yardımcı elektrik motorunun sürekli nominal gücü 250 W'a kadar</td><td>8711.60.10.00.00</td><td>%3</td></tr>
</tbody>
</table>
<p>Hesap otomobildeki gibidir: <code>ÖTV = vergisiz fiyat × oran</code>, <code>KDV = (vergisiz fiyat + ÖTV) × %20</code>. Ters hesapta tek oran olduğundan <code>vergisiz fiyat = anahtar teslim fiyat ÷ ((1 + oran) × 1,20)</code> eşitliği her fiyat için çözülür; otomobildeki sıçrama aralığı oluşmaz.</p>
<ol>
<li><strong>125 cm³ benzinli:</strong> Vergisiz fiyat 100.000 TL ise ÖTV %8 ile 8.000 TL, KDV (108.000 × %20) 21.600 TL, anahtar teslim fiyat <strong>129.600 TL</strong>'dir.</li>
<li><strong>251 cm³ benzinli:</strong> Vergisiz fiyat 400.000 TL ise oran %37, ÖTV 148.000 TL, KDV 109.600 TL, anahtar teslim fiyat <strong>657.600 TL</strong>'dir. Silindir hacmi tam 250 cm³ olsaydı oran %8 olurdu.</li>
<li><strong>Elektrikli, 15 kW:</strong> Vergisiz fiyat 80.000 TL ise ÖTV %3 ile 2.400 TL, KDV 16.480 TL, anahtar teslim fiyat <strong>98.880 TL</strong>'dir. Aynı modelin 25 kW'lık sürümünde oran %37'dir.</li>
<li><strong>Ters hesap:</strong> 250 cm³'lük bir motosikletin anahtar teslim fiyatı 194.400 TL ise vergisiz fiyat 194.400 ÷ (1,08 × 1,20) = <strong>150.000 TL</strong>, ÖTV 12.000 TL ve KDV 32.400 TL'dir.</li>
</ol>
<p>Motosiklette sık yapılan hatalar: silindir hacmini litre olarak girmek (1,2 litre yerine 1.200 cm³ yazın), hibrit motosikleti elektrikli saymak (hibritler silindir hacmine göre vergilenir) ve 250 cm³ sınırını "250'nin altı" sanmak (250 cm³ dahil %8'dir). ATV ve UTV gibi arazi taşıtları 87.11'de değil, (II) sayılı listede ayrı satırdadır ve bu seçenekle hesaplanmaz. Motosikletin yıllık vergisi için <a href="/araclar/mtv-hesaplama">MTV hesaplama</a> aracına bakabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Cumhurbaşkanı oranları ve matrah sınırlarını kararla değiştirebilir. Satın alma öncesi güncel oranı satıcıdan veya Gelir İdaresinin ÖTV (II) sayılı liste sayfasından kontrol edin.</li>
<li>Engelli bireylere yönelik ÖTV istisnası, ticari taşıt ve ikinci el araç işlemleri bu hesaplamanın kapsamı dışındadır.</li>
<li>Noter, tescil ve plaka harçları, trafik sigortası ve motorlu taşıtlar vergisi anahtar teslim fiyata dahil değildir. Yıllık vergiyi <a href="/araclar/mtv-hesaplama">MTV hesaplama</a> aracıyla görebilirsiniz.</li>
</ul>

<h2>Kapsam ve yorum notları</h2>
<ul>
<li>Şarj edilebilir hibritlerde Kararda satırı bulunmayan durumlar (1.600–1.800 cm³ ve matrahı 1.350.000 TL'yi aşanlar ile 1.800 cm³'ü aşanlar) için araç hesap yapmaz. Bu araçlara genel veya hibrit satırların mı uygulanacağı konusunda Gelir İdaresinin yayımlanmış bir özelgesi ya da duyurusu bulunamamıştır; oranı satıcıdan veya özelge yoluyla Gelir İdaresinden teyit edin.</li>
<li>Araç yalnız L sınıfı dışındaki binek otomobiller için asgari tutarı (2026'da 100.000 TL, 2027'de 127.800 TL) uygular. L sınıfı araçlardaki 30.000 TL asgari tutar ile asgari tutarın uygulanmadığı araçlar (içten yanmalı motorlu ve elektrik motor gücü 4 kW'ın altındaki L sınıfı araçlar, T sınıfı araçlar) kapsam dışıdır.</li>
<li>Asgari tutar her yıl bir önceki yılın yeniden değerleme oranında artırılır: 31.07.2026–31.12.2026 arasında 100.000 TL, 01.01.2027'den itibaren 127.800 TL uygulanır (2026 yeniden değerleme oranı %27,83). Cumhurbaşkanı farklı bir tutar belirlerse araç o tutarla güncellenir.</li>
<li>Motosiklet oranları Gelir İdaresinin yayımladığı güncel (II) sayılı listeden (31.07.2026 sürümü) alınmıştır; 02.12.2026 itibarıyla 87.11 oranlarını değiştiren yeni bir karar bulunamamıştır. Engelli bireylere yönelik istisna ve ikinci el motosiklet satışları kapsam dışıdır.</li>
<li>10115 sayılı Cumhurbaşkanı Kararından sonra 87.03 oranlarını veya matrah sınırlarını değiştiren bir karar bulunamamıştır (son tarama: 02.12.2026).</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4760&amp;MevzuatTur=1&amp;MevzuatTertip=5">4760 sayılı Özel Tüketim Vergisi Kanunu</a> md. 11, 12 ve ekli (II) sayılı liste (motosikletler için 87.11, 8711.60.10 ve 8711.60.90 satırları; oranlar Gelir İdaresi Başkanlığının yayımladığı güncel (II) sayılı listeden, 31.07.2026 sürümü, gib.gov.tr — mevzuat.gov.tr'deki konsolide kanun metni bu satırlarda güncellenmemiştir ve oranı 0 gösterir); 23/7/2025 tarihli ve 10115 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/07/20250724.htm">Resmî Gazete 24.07.2025, 32965</a>); 7590 sayılı Kanun md. 14 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731.htm">Resmî Gazete 31.07.2026, 33326</a>; ÖTV Kanunu md. 12/1 ve 12/2-ç); 599 Sıra No. Vergi Usul Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261124.htm">Resmî Gazete 24.11.2026, 33440</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 24. Son kontrol tarihi: 02.12.2026.</p>
HTML,
    'faq' => [
        ['q' => 'ÖTV vergisiz fiyatın tamamına mı uygulanır?', 'a' => 'Evet. Gelir vergisinden farklı olarak oran matrahın tamamına uygulanır. Matrah dilim sınırını aştığında aracın bütün fiyatı daha yüksek oranla vergilenir.'],
        ['q' => 'KDV, ÖTV dahil tutar üzerinden mi hesaplanır?', 'a' => 'Evet. KDV matrahına ÖTV dahildir: KDV = (vergisiz fiyat + ÖTV) × %20. 1.000.000 TL vergisiz fiyatlı ve %80 ÖTV\'li araçta KDV 360.000 TL\'dir.'],
        ['q' => 'Elektrikli otomobilde ÖTV oranı nedir?', 'a' => 'Sadece elektrik motorlu araçlarda motor gücü 160 kW\'a kadar olanlarda 1.650.000 TL\'ye kadar matrah için %25, aşanlar için %55; 160 kW\'tan güçlülerde %65 ve %75\'tir. 31.07.2026\'dan itibaren ÖTV 100.000 TL\'den, 01.01.2027\'den itibaren 127.800 TL\'den az olamaz.'],
        ['q' => 'Hibrit araçlar hangi orana tabidir?', 'a' => '1.600 cm³\'e kadar hibritler benzinli araçlarla aynı dilimlere tabidir. 1.600–1.800 cm³ arası ve elektrik motoru 50 kW\'tan güçlü hibritlerde oran %70 veya %80, 2.000–2.500 cm³ arası ve elektrik motoru 100 kW\'tan güçlülerde %150 veya %170\'tir.'],
        ['q' => 'Motosiklette ÖTV oranı nedir?', 'a' => 'Benzinli ve hibrit motosikletlerde silindir hacmi 250 cm³\'e kadar (250 dahil) olanlarda %8, 250 cm³\'ü geçenlerde %37\'dir. Fiyata göre dilim yoktur; oran vergisiz fiyatın tamamına uygulanır ve KDV ÖTV dahil tutar üzerinden hesaplanır.'],
        ['q' => 'Elektrikli motosiklet ve scooterda ÖTV ne kadar?', 'a' => 'Sadece elektrik motorlu motosikletlerde motor gücü 20 kW\'a kadar olanlarda %3, 20 kW\'ı geçenlerde %37\'dir. Yardımcı elektrik motorunun sürekli nominal gücü 250 W\'ı geçmeyen pedal yardımlı taşıtlarda oran %3\'tür.'],
        ['q' => 'Asgari ÖTV tutarı motosiklete de uygulanır mı?', 'a' => 'Hayır. 7590 sayılı Kanunla getirilen asgari maktu ÖTV (2026\'da 100.000 TL, 2027\'de 127.800 TL) yalnız 87.03\'teki otomobiller içindir. Motosiklette ÖTV her zaman vergisiz fiyat × oran olarak hesaplanır.'],
        ['q' => 'Anahtar teslim fiyattan vergisiz fiyat neden bazen bulunamıyor?', 'a' => 'Dilim sınırında oran yükseldiği için fiyat sıçrar. Örneğin 1.400 cm³\'e kadar bir araçta 1.326.000 TL ile 1.365.000 TL arasındaki anahtar teslim fiyatlara karşılık gelen vergisiz fiyat yoktur.'],
    ],
    'settings' => [
        ['otv_tarife', '{"icten":[{"cc":1400,"d":[[650000,70],[900000,75],[1100000,80],[null,90]]},{"cc":1600,"d":[[850000,75],[1100000,80],[1650000,90],[null,100]]},{"cc":2000,"d":[[1650000,150],[null,170]],"h":{"kw":50,"cc":1800,"d":[[1250000,70],[null,80]]}},{"cc":null,"d":[[null,220]],"h":{"kw":100,"cc":2500,"d":[[1650000,150],[null,170]]}}],"phev":[{"cc":1600,"d":[[1350000,45],[null,75]]},{"cc":1800,"d":[[1350000,85]]}],"ev":[{"kw":160,"d":[[1650000,25],[null,55]]},{"kw":null,"d":[[1650000,65],[null,75]]}]}', 'ÖTV (II) 87.03 tarifesi (JSON: icten[cc üst, d[[matrah üst, %]], h hibrit], phev[cc, d], ev[kw, d]; CBK 10115)', 130],
        ['otv_tarife_motosiklet', '{"icten":[[250,8],[null,37]],"ev":[[20,3],[null,37]],"pedal":3}', 'ÖTV (II) 87.11 motosiklet tarifesi (JSON: icten [[cm³ üst (dahil)|null, %]], ev [[kW üst|null, %]], pedal %; matrah dilimi yok; GİB (II) liste 31.07.2026: ≤250 cm³ %8, üstü %37; elektrik ≤20 kW %3, üstü %37; pedal %3)', 133],
        ['otv_asgari_maktu', '100000', 'ÖTV 87.03 asgari maktu vergi (TL; 4760 s.K. md. 12/1, 7590 s.K. md. 14; 31.07.2026 tutarı; 0 = uygulanmaz)', 131],
        ['otv_asgari_maktu_tarihcesi', '[["2027-01-01",127800]]', 'ÖTV 87.03 asgari maktu tarihçesi — JSON [["YYYY-AA-GG", TL]]; yürürlükten itibaren otv_asgari_maktu yerine geçer. Her yıl VUK yeniden değerleme oranıyla artar, 100 TL altı kesir atılır (2027: 127.800; 599 VUK GT).', 132],
    ],
];
