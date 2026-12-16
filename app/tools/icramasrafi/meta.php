<?php
declare(strict_types=1);

return [
    'slug' => 'icra-masrafi-hesaplama',
    'name' => 'İcra Masrafı Hesaplama (Harç, Tahsil, Cezaevi Harcı)',
    'menu_label' => 'İcra Masrafı',
    'short_desc' => 'İcra takibi açarken ve tahsilde ödenecek başvurma ve peşin harç, vekalet suret harcı, tebligat, tahsil ve cezaevi harcı ile icra vekalet ücreti; 2026 tarifesi.',
    'category' => 'harc-ve-yargi-giderleri',
    'icon' => 'scale',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'İcra masrafı iki aşamada doğar: takip açılırken alacaklının yatırdığı harç ve masraflar, tahsil aşamasında ise tahsil harcı, cezaevi harcı ve icra vekalet ücreti. Her kalem takip türüne, tutarına ve borçlu sayısına göre değişir.',
    'content' => <<<'HTML'
<h2>İcra masrafları nelerden oluşur?</h2>
<p>İcra ve iflas harçları 492 sayılı Harçlar Kanunu'na bağlı (1) sayılı tarifenin (B) bölümündedir. Takip açılırken alacaklı şu kalemleri öder:</p>
<ul>
<li><strong>Başvurma harcı:</strong> her takipte maktu (2026'da 732,00 TL).</li>
<li><strong>Peşin harç:</strong> yalnız ilamsız takipte takip tutarının binde 5'i (Harçlar Kanunu md. 29). İlamlı takipte alınmaz.</li>
<li><strong>Vekâletname suret harcı ve baro vekâlet pulu:</strong> avukatla açılan takipte vekâletname başına.</li>
<li><strong>Tebligat:</strong> her borçluya gönderilen ödeme emrinin PTT ücreti.</li>
<li><strong>Gider avansı:</strong> icra dairesinin dosya giderleri için istediği tutar. Ülke çapında resmî bir icra gider avansı tarifesi yoktur; araç bu tutarı sizden alır.</li>
</ul>
<p>Alacak tahsil edildiğinde <strong>tahsil harcı</strong> alınır ve peşin harç bundan düşülür. Tahsil harcı ve takip giderleri borçluya yükletilir. Ayrıca tahsil edilen paranın %2'si <strong>cezaevi harcı</strong> olarak alacaklının tahsilatından kesilir; bu harç borçluya yükletilemez (2548 sayılı Kanun md. 1).</p>

<h2>Formül tablosu</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Peşin harç</td><td>takip tutarı × binde 5 (ilamsız takip)</td></tr>
<tr><td>Tahsil harcı, hacizden önce</td><td>tahsil edilen × %4,55</td></tr>
<tr><td>Tahsil harcı, haciz sonrası satıştan önce</td><td>tahsil edilen × %9,10</td></tr>
<tr><td>Tahsil harcı, satışla</td><td>tahsil edilen × %11,38</td></tr>
<tr><td>Ödenecek tahsil harcı</td><td>tahsil harcı − peşin harç</td></tr>
<tr><td>Cezaevi harcı</td><td>tahsil edilen × %2</td></tr>
<tr><td>MTS harcı (7155 s. Kanun)</td><td>alacak × %2, en az başvurma harcı</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>İlamsız takip:</strong> 100.000 TL fatura alacağı, bir borçlu, avukatlı, fiziki tebligat 265 TL.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Başvurma harcı</td><td>Maktu</td><td>732,00 TL</td></tr>
<tr><td>Peşin harç</td><td>100.000 × 0,005</td><td>500,00 TL</td></tr>
<tr><td>Vekâletname suret harcı</td><td>1 vekâletname</td><td>104,00 TL</td></tr>
<tr><td>Baro vekâlet pulu</td><td>1 vekâletname</td><td>164,00 TL</td></tr>
<tr><td>Tebligat</td><td>1 × 265</td><td>265,00 TL</td></tr>
<tr><td><strong>Açılış toplamı</strong></td><td>gider avansı hariç</td><td><strong>1.765,00 TL</strong></td></tr>
</tbody>
</table>
<p><strong>Tahsil:</strong> borçlu hacizden önce 100.000 TL öderse tahsil harcı 4.550,00 TL olur; peşin harç 500,00 TL düşülünce borçludan 4.050,00 TL istenir. Haciz sonrası ödemede bu tutar 8.600,00 TL, satışla tahsilde 10.880,00 TL'dir. Her durumda 2.000,00 TL cezaevi harcı alacaklının tahsilatından kesilir.</p>
<p><strong>İlamlı takip:</strong> peşin harç alınmadığı için aynı takibin açılış toplamı 1.265,00 TL'dir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Takipten sonra işleyen faizi harca eklemek:</strong> tahsil harcının matrahına yalnız takip talebindeki alacak girer (Harçlar Kanunu md. 20).</li>
<li><strong>Cezaevi harcını borçludan istemek:</strong> cezaevi harcı alacaklıdan kesilir.</li>
<li><strong>İlamlı takipte peşin harç ödemek:</strong> peşin harç yalnız ilamsız takiplerde alınır.</li>
<li><strong>Baro pulunu harç saymak:</strong> vekâlet pulu baroya ödenir; harç değildir ama açılışta ödenir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 20, 23, 28/b, 29 ve 29/A ile (1) sayılı tarifenin (B) bölümü; tutarlar Harçlar Kanunu Genel Tebliği (Seri No: 98), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, sayı 33124</a> (5. mükerrer). Cezaevi harcı: 2548 sayılı Kanun md. 1. İcra vekâlet ücreti: Avukatlık Asgari Ücret Tarifesi md. 11. Son kontrol: 01.12.2026.</p>
<p>Sonuçlar bilgilendirme amaçlıdır. Kesin tutarı icra dairesi ve UYAP belirler. Tebligat ücreti PTT tarifesine, gider avansı icra dairesine göre değişir. Vekâlet ücretinin ayrıntısı için <a href="/araclar/vekalet-ucreti-hesaplama">vekalet ücreti hesaplama</a>, takip öncesi ve sonrası faiz için <a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a>, itirazın iptali davası harçları için <a href="/araclar/dava-harci-hesaplama">dava harcı hesaplama</a> aracını kullanabilirsiniz.</p>
HTML,
    'faq' => [
        ['q' => 'İcra takibi açmak ne kadar tutar?', 'a' => '100.000 TL\'lik ilamsız takipte, avukatlı ve tek borçlu için başvurma harcı, peşin harç, vekâlet suret harcı, vekâlet pulu ve tebligatla birlikte yaklaşık 1.765,00 TL yatırılır. Gider avansı icra dairesine göre eklenir.'],
        ['q' => 'Peşin harç ne kadar?', 'a' => 'İlamsız takiplerde takip tutarının binde 5\'idir. İlamlı takipte peşin harç alınmaz. Ödenen peşin harç, tahsil aşamasında tahsil harcından düşülür.'],
        ['q' => 'Tahsil harcı oranları nedir?', 'a' => 'Hacizden önce ödemede %4,55, haciz sonrası satıştan önce %9,10, satışla tahsilde %11,38, maaş haczi yoluyla tahsilde %4,55\'tir.'],
        ['q' => 'Cezaevi harcını kim öder?', 'a' => 'Cezaevi harcı tahsil edilen paranın %2\'sidir ve alacaklının tahsilatından kesilir; borçluya yükletilemez.'],
        ['q' => 'Takipten sonra işleyen faiz harca dahil mi?', 'a' => 'Hayır. Harçlar Kanunu md. 20\'ye göre takipten sonra işleyen faiz tahsil harcının matrahına girmez.'],
        ['q' => 'Merkezî Takip Sistemi harcı ne kadar?', 'a' => 'Abonelik sözleşmesinden doğan alacaklarda MTS harcı alacağın %2\'sidir ve icraya başvurma harcından az olamaz. Takip haciz aşamasına geçmeden MTS\'de sonuçlanırsa ayrıca başvurma ve tahsil harcı alınmaz.'],
        ['q' => 'İcra gider avansı ne kadar?', 'a' => 'Ülke çapında resmî bir icra gider avansı tarifesi yoktur; icra dairesi dosyanın tebligat ve işlem giderlerine göre ister. Araçta bu tutarı kendiniz girersiniz.'],
        ['q' => 'İcra vekalet ücreti nasıl hesaplanır?', 'a' => '03.11.2026\'da yürürlüğe giren 2027 tarifesine (AAÜT) göre takip tutarı 78.125 TL\'ye kadarsa 12.500 TL maktu ücret, üzerindeyse nispi ücret uygulanır. Borçlu ödeme süresinde öderse dörtte üçü alınır.'],
    ],
    'settings' => [
        ['icramasrafi_tarife', '{"basvurma":732,"pesin_binde":5,"tahsil_haciz_oncesi":4.55,"tahsil_haciz_sonrasi":9.10,"tahsil_satis":11.38,"tahsil_maas":4.55,"mts_yuzde":2,"cezaevi_yuzde":2,"etebligat":20}', 'İcra harçları — JSON (492 s. HK (1) s. tarife B; Seri 98): başvurma TL, peşin binde, tahsil harcı %, MTS %, cezaevi % (2548 s.K.), e-tebligat TL. Suret harcı/pulu/tebligat: davaharci_tarife.', 92],
    ],
];
