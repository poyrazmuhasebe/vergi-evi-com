<?php
declare(strict_types=1);

return [
    'slug' => 'dava-harci-hesaplama',
    'name' => 'Dava Harcı Hesaplama (Peşin, Islah, Karar, İstinaf)',
    'menu_label' => 'Dava Harcı',
    'short_desc' => 'Dava değerinden başvurma ve peşin harç, gider avansı, ıslah harcı, karar sonrası bakiye ile istinaf ve temyiz harçları; 2026 tarifesi.',
    'category' => 'harc-ve-yargi-giderleri',
    'icon' => 'scale',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Hukuk davasında harç tek seferde ödenmez: açılışta başvurma ve peşin harç, değer artırılırsa ıslah harcı, kararda kalan harç, kanun yolunda ayrıca istinaf ya da temyiz harcı yatırılır. Tutarlar 492 sayılı Harçlar Kanunu\'na bağlı (1) sayılı tarifenin 2026 değerleridir.',
    'content' => <<<'HTML'
<h2>Dava harcı nasıl hesaplanır?</h2>
<p>Hukuk davalarında harç tek seferde ödenmez. Dava açılırken <strong>başvurma harcı</strong> ve <strong>peşin karar ve ilam harcı</strong> yatırılır, avukatla açılan davada vekâletname suret harcı eklenir; ayrıca HMK md. 120'ye göre <strong>gider avansı</strong> istenir. Dava değeri sonradan artırılırsa ıslah (tamamlama) harcı, karar verildiğinde ise karar ve ilam harcının kalan kısmı ödenir.</p>
<ol>
<li><strong>Nispi harç:</strong> dava değeri × binde 68,31, en az 732,00 TL.</li>
<li><strong>Peşin harç:</strong> nispi harcın dörtte biri. Ölüm ve cismani zarar nedeniyle açılan tazminat davalarında yirmide biridir (Harçlar Kanunu md. 28/a).</li>
<li><strong>Başvurma harcı:</strong> mahkemeye göre maktu tutardır.</li>
<li><strong>Gider avansı:</strong> 5 × taraf sayısı × tebligat ücreti + 530 TL (HMK Gider Avansı Tarifesi md. 4). 1 Ocak 2027'den itibaren 530 TL yerine 700 TL eklenir; araç 2027 harçları yayımlanana kadar 2026 tarifesiyle hesap yapar.</li>
<li><strong>Karar harcı:</strong> hükmedilen tutarın nispi harcından ödenen peşin harç düşülür, kalan bakiyedir.</li>
</ol>
<p>Bilirkişi ve tanık ücretleri harca ve gider avansına dahil değildir, delil avansı olarak ayrıca istenir. 1 Ocak 2027'den itibaren bilirkişiye sulh hukuk ve tüketici mahkemelerinde 3.000 TL, aile, iş ve kadastro mahkemelerinde 3.600 TL, asliye hukuk mahkemelerinde 4.600 TL, asliye ticaret mahkemelerinde 5.300 TL ödenir; mahkeme bu tutarları artırabilir ya da indirebilir. Tanığa, kaybettiği zamana göre 170 TL ile 260 TL arasında ücret verilir.</p>

<h2>Formüller</h2>
<table>
<thead><tr><th>Kalem</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Peşin harç</td><td>dava değeri × 68,31 / 1000 / 4 (ölüm ve cismani zararda / 20)</td></tr>
<tr><td>Islah harcı</td><td>(yeni değer − eski değer) × 68,31 / 1000 / 4</td></tr>
<tr><td>Karar harcı (kabul)</td><td>kabul edilen tutar × 68,31 / 1000, en az 732,00 TL</td></tr>
<tr><td>Karar harcı (ret, değeri belli olmayan dava)</td><td>maktu 732,00 TL</td></tr>
<tr><td>Feragat, kabul, sulh</td><td>nispi harcın ilk celsede 1/3'ü, sonraki celselerde 2/3'ü</td></tr>
<tr><td>Bakiye</td><td>karar harcı − ödenen peşin ve ıslah harçları (eksi çıkarsa iade)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Açılış:</strong> 100.000 TL'lik alacak davası, asliye hukuk mahkemesi, iki taraf, avukatlı, tebligat ücreti 265 TL.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Başvurma harcı</td><td>Asliye mahkemesi</td><td>732,00 TL</td></tr>
<tr><td>Peşin harç</td><td>100.000 × 0,06831 = 6.831,00; / 4</td><td>1.707,75 TL</td></tr>
<tr><td>Vekâletname suret harcı</td><td>1 vekâletname</td><td>104,00 TL</td></tr>
<tr><td>Gider avansı</td><td>5 × 2 × 265 + 530</td><td>3.180,00 TL</td></tr>
<tr><td>Baro vekâlet pulu</td><td>1 vekâletname (harç değil)</td><td>164,00 TL</td></tr>
<tr><td><strong>Toplam</strong></td><td></td><td><strong>5.887,75 TL</strong></td></tr>
</tbody>
</table>
<p><strong>Karar:</strong> dava tamamen kabul edilirse karar harcı 6.831,00 TL olur. Peşin ödenen 1.707,75 TL düşülünce davalıdan alınacak bakiye 5.123,25 TL'dir. Dava 60.000 TL üzerinden kısmen kabul edilirse karar harcı 4.098,60 TL, bakiye 2.390,85 TL olur. Dava reddedilirse maktu 732,00 TL karar harcı alınır ve fazla ödenen 975,75 TL istek üzerine iade edilir.</p>
<p><strong>Islah:</strong> bilirkişi raporundan sonra talep 100.000 TL'den 250.000 TL'ye çıkarılırsa ıslah harcı 150.000 × 0,06831 / 4 = 2.561,63 TL'dir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Harcın tamamını peşin ödemek:</strong> açılışta nispi harcın yalnız dörtte biri ödenir; kalanı karar sonrasında istenir.</li>
<li><strong>Islah harcını yeni değerin tamamı üzerinden hesaplamak:</strong> yalnız artırılan kısım harca tabidir.</li>
<li><strong>Baro pulunu harç saymak:</strong> vekâlet pulu baroya ödenir; açılış toplamına girer, harç toplamına girmez.</li>
<li><strong>Yılı karıştırmak:</strong> harç, ödendiği yılın tarifesiyle alınır; ertesi yıla kalan ıslah ya da kararda yeni yılın tutarları uygulanır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 16, 22, 27, 28, 30 ve 31 ile kanuna bağlı (1) sayılı tarifenin (A) bölümü; tutarlar Harçlar Kanunu Genel Tebliği (Seri No: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, sayı 33124</a> (5. mükerrer). Gider avansı: 6100 sayılı HMK md. 120 ve HMK Gider Avansı Tarifesi md. 4 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/10/20251028.htm">Resmî Gazete 28.10.2025, sayı 33061</a>; 1 Ocak 2027'den itibaren <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261226-7.htm">Resmî Gazete 26.12.2026, sayı 33472</a>). Aynı sayıda <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261226-6.htm">2027 Yılı Bilirkişilik Asgari Ücret Tarifesi</a> md. 6 ve <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261226-8.htm">HMK Tanık Ücret Tarifesi</a> md. 3. Son kontrol: 28.12.2026.</p>
<p>Sonuçlar bilgilendirme amaçlıdır. Kesin tutarı mahkeme veznesi ve UYAP belirler. Harç muafiyetleri, adli yardım, idari ve ceza yargısı harçları hesaplanmaz. Avukatlık ücreti için <a href="/araclar/vekalet-ucreti-hesaplama">vekalet ücreti hesaplama</a>, icra takibi giderleri için <a href="/araclar/icra-masrafi-hesaplama">icra masrafı hesaplama</a>, dava öncesi faiz için <a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a> aracını kullanabilirsiniz.</p>
HTML,
    'faq' => [
        ['q' => 'Dava açarken ne kadar harç yatırılır?', 'a' => 'Başvurma harcı, nispi harcın dörtte biri olan peşin harç ve avukatlı davada vekâletname suret harcı yatırılır. Bunlara gider avansı eklenir. 100.000 TL\'lik bir alacak davasında asliye mahkemesinde toplam yaklaşık 5.887,75 TL\'dir (baro vekâlet pulu dahil).'],
        ['q' => 'Peşin harç nasıl hesaplanır?', 'a' => 'Dava değeri binde 68,31 ile çarpılır ve bulunan nispi harcın dörtte biri alınır. Ölüm ve cismani zarar tazminatı davalarında oran yirmide birdir.'],
        ['q' => 'Islah harcı nasıl hesaplanır?', 'a' => 'Islahla artırılan tutar binde 68,31 ile çarpılır ve dörtte biri peşin olarak ödenir. Örneğin 150.000 TL artırımda ıslah harcı 2.561,63 TL\'dir.'],
        ['q' => 'Dava reddedilirse harç iade edilir mi?', 'a' => 'Retde maktu karar harcı (2026\'da 732,00 TL) alınır. Peşin ödenen harç bundan fazlaysa fark, karar kesinleştikten sonra istek üzerine iade edilir (Harçlar Kanunu md. 31).'],
        ['q' => 'Davadan feragat edilirse harç ne olur?', 'a' => 'Feragat, kabul ve sulhte karar ve ilam harcının ilk celsede üçte biri, sonraki celselerde üçte ikisi alınır. Ödenen peşin harç düşülür.'],
        ['q' => 'Nispi harç alt sınırı nedir?', 'a' => 'Tarifeye göre nispi harçlar 2026\'da 732,00 TL\'den aşağı olamaz. Küçük değerli davada peşin harcın bu sınıra göre nasıl alındığı mahkemeye göre değişebilir; araç sınırı uygular ve uyarı gösterir.'],
        ['q' => 'İstinaf ve temyiz harcı ne kadar?', 'a' => '2026\'da istinaf başvurma harcı 2.002,00 TL, temyiz başvurma harcı 3.608,50 TL\'dir. Başvuruda ayrıca maktu karar harcı ve tebligat giderleri istenir.'],
        ['q' => 'Gider avansı harca dahil mi?', 'a' => 'Hayır. Gider avansı tebligat ve dosya giderleri içindir; harç değildir ve kullanılmayan kısmı dava sonunda iade edilir.'],
    ],
    'settings' => [
        ['davaharci_tarife', '{"basvurma_sulh":335.20,"basvurma_asliye":732,"basvurma_ust":1124.50,"basvurma_aym":6024.10,"nispi_binde":68.31,"nispi_alt":732,"maktu_karar":732,"pesin_bolen":4,"pesin_bolen_olum":20,"feragat_ilk_pay":1,"feragat_sonra_pay":2,"feragat_payda":3,"istinaf_basvuru":2002,"temyiz_basvuru":3608.50,"vekalet_suret":104,"vekalet_pulu":164,"avans_sabit":530,"avans_tebligat_kat":5,"tebligat":265}', 'Yargı harçları — JSON (492 s. HK (1) s. tarife A; Seri 98): başvurma, nispi binde/alt sınır, maktu karar, peşin/feragat payları, istinaf/temyiz, vekalet suret ve pulu, gider avansı, tebligat (TL).', 90],
    ],
];
