<?php
declare(strict_types=1);

return [
    'slug' => 'sahis-limited-karsilastirma',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Şahıs mı Limited mi? Vergi Yükü Karşılaştırma',
    'menu_label' => 'Şahıs mı Limited mi',
    'category' => 'vergi-hesaplamalari',
    'short_desc' => 'Aynı yıllık kârda şahıs işletmesinin gelir vergisi ile limited şirketin kurumlar vergisi, kâr payı stopajı ve ortak beyanı yan yana; Bağ-Kur dahil.',
    'intro' => 'Şahıs işletmesinde kazanç sahibinin gelir vergisine girer; limited şirkette önce kurumlar vergisi ödenir, kâr dağıtılırsa kâr payı stopajı ve ortağın beyanı eklenir. Karşılaştırma, ortakların eline geçen net tutar üzerinden yapılır.',
    'content' => <<<'HTML'
<h2>Şahıs mı limited mi: vergi yükü nasıl karşılaştırılır?</h2>
<p>Şahıs işletmesinde ticari kazanç, sahibinin gelir vergisi beyannamesinde Gelir Vergisi Kanunu'nun 103. maddesindeki artan oranlı tarifeyle (%15–%40) vergilendirilir. Limited şirkette ise kazanç önce %25 kurumlar vergisine tabidir; vergi sonrası kâr ortaklara dağıtıldığında şirket %15 kâr payı stopajı keser. Gerçek kişi ortak, aldığı kâr payının yarısını istisna olarak düşer (GVK md. 22/3); kalan tutar tarifenin ikinci dilim tutarını (2026'da 400.000 TL) aşarsa beyan eder ve kesilen stopajın tamamını beyannamede hesaplanan vergiden mahsup eder.</p>
<p>Bu yüzden iki yapı arasında tek bir "geçiş eşiği" yoktur: sonuç kârın büyüklüğüne, ne kadarının dağıtıldığına ve ortak sayısına bağlıdır. Araç bu üç değişkeni girdi olarak alır. Bağ-Kur primi şahıs işletmesinin sahibi ve limited şirketin her ortağı için ödenir; vergi hesabını değiştirmez, ayrı satırda gösterilir.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Şahıs gelir vergisi</td><td>GVK 103 tarifesi (ücret dışı) × kâr</td></tr>
<tr><td>Kurumlar vergisi</td><td>kâr × %25</td></tr>
<tr><td>Dağıtılan kâr payı</td><td>(kâr − kurumlar vergisi) × dağıtım oranı</td></tr>
<tr><td>Kâr payı stopajı</td><td>dağıtılan × %15</td></tr>
<tr><td>Ortağın beyana konu tutarı</td><td>ortak başına kâr payı × %50</td></tr>
<tr><td>Ortağın nihai vergisi</td><td>beyan sınırı aşılırsa tarife vergisi (stopaj mahsup edilir), aşılmazsa stopaj</td></tr>
<tr><td>Limited toplam yük</td><td>kurumlar vergisi + ortakların nihai vergisi</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama (2026, tek ortak, kârın tamamı dağıtılır)</h2>
<table>
<thead><tr><th>Yıllık kâr</th><th>Şahıs vergisi</th><th>Limited toplam vergi</th></tr></thead>
<tbody>
<tr><td>1.000.000 TL</td><td>232.500,00 TL (%23,25)</td><td>362.500,00 TL (%36,25)</td></tr>
<tr><td>5.000.000 TL</td><td>1.632.500,00 TL (%32,65)</td><td>1.788.750,00 TL (%35,78)</td></tr>
<tr><td>10.000.000 TL</td><td>3.617.500,00 TL (%36,18)</td><td>3.695.000,00 TL (%36,95)</td></tr>
</tbody>
</table>
<p>1.000.000 TL kârda limited şirket 250.000 TL kurumlar vergisi öder, 750.000 TL kâr payından 112.500 TL stopaj keser. Ortağın beyana konu tutarı 375.000 TL, 400.000 TL sınırın altında kaldığı için stopaj nihai vergidir; toplam yük 362.500 TL olur. 5.000.000 TL kârda ortağın beyana konu tutarı 1.875.000 TL'dir; beyannamede 538.750 TL vergi çıkar, 562.500 TL stopaj mahsup edilir ve 23.750 TL fazla stopaj iade ya da mahsup konusu olur.</p>
<p>Kâr dağıtılmazsa limited yapının yükü yalnız %25 kurumlar vergisidir (5.000.000 TL kârda 1.250.000 TL). Aynı kâr iki ortağa eşit dağıtılırsa her ortağın beyanı daha düşük dilimde kalır ve toplam yük 1.681.250 TL'ye iner.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Yalnız %25 kurumlar vergisini şahıs tarifesiyle karşılaştırmak; dağıtılan kâr ayrıca stopaj ve beyanla vergilenir.</li>
<li>Kâr payının tamamını beyana eklemek; gerçek kişi ortak yarısını istisna olarak düşer (GVK 22/3).</li>
<li>Beyanda kesilen stopajı mahsup etmemek; stopajın tamamı beyannamedeki vergiden düşülür.</li>
<li>Limited şirkette Bağ-Kur'un kalktığını düşünmek; şirketin her ortağı 4/b sigortalısıdır.</li>
<li>Kararı yalnız vergiye göre vermek; hukuki sorumluluk, muhasebe maliyetleri ve kâr payı ihtiyacı da belirleyicidir.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 103 (tarife; 2026 tutarları GVK Genel Tebliği Seri No: 332, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025</a>), md. 22/3, md. 86/1-c, md. 94/6-b-i</li>
<li>9286 sayılı Cumhurbaşkanı Kararı (kâr payı stopajı %15, 22.12.2024'ten)</li>
<li>5520 sayılı KVK md. 32/1 (%25) ve md. 32/C (asgari kurumlar vergisi; bu sade modelde %25'in altında kalmaz)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 4/1-b (şahıs işletmesi sahibi ve limited şirket ortaklarının sigortalılığı)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Model sadedir: genç girişimci istisnası, ihracat ve üretim indirimleri, Ar-Ge, geçmiş yıl zararları, ortağa ödenen ücret veya huzur hakkı, örtülü kazanç ve ortakların başka gelirleri hesaba katılmaz; TTK'ya göre ayrılması gereken yedek akçeler düşülmeden dağıtım varsayılır. Şirketleşme kararı için bir uzmana danışın. Son kontrol: 02.12.2026.</p>

<h2>İlgili sayfalar</h2>
<ul>
<li><a href="/rehber/sahis-sirketi-nasil-kurulur">Şahıs şirketi nasıl kurulur?</a></li>
<li><a href="/rehber/limited-sirket-nasil-kurulur">Limited şirket nasıl kurulur?</a></li>
<li><a href="/araclar/gelir-vergisi-hesaplama">Gelir vergisi hesaplama</a></li>
<li><a href="/araclar/kurumlar-vergisi-hesaplama">Kurumlar vergisi hesaplama</a></li>
<li><a href="/araclar/kar-dagitimi-hesaplama">Kâr dağıtımı ve temettü stopajı hesaplama</a> (yedek akçe dahil)</li>
<li><a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a></li>
<li><a href="/araclar/sermaye-artirimi-hesaplama">Sermaye artırımı masrafı hesaplama</a></li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Hangi kârda limited şirket kurmak avantajlı olur?', 'a' => 'Tek bir eşik yoktur. Tek ortakta ve kârın tamamı dağıtıldığında bu modelde limited yapı hiçbir kâr tutarında şahıs işletmesinden daha az vergi ödemez; fark kâr büyüdükçe kapanır ve yaklaşık 14,13 milyon TL\'den itibaren yükler eşitlenir. Kârın şirkette bırakılması ya da ortak sayısının artması limited yapıyı öne geçirebilir.'],
        ['q' => 'Limited şirkette kâr payı nasıl vergilendirilir?', 'a' => 'Şirket dağıttığı kâr payından %15 stopaj keser. Gerçek kişi ortak kâr payının yarısını istisna olarak düşer; kalan tutar 2026\'da 400.000 TL\'yi aşarsa beyan eder ve stopajı beyannamedeki vergiden mahsup eder.'],
        ['q' => 'Şahıs şirketi hangi oranla vergilendirilir?', 'a' => 'Ticari kazanç GVK 103\'teki artan oranlı tarifeyle vergilendirilir: 2026\'da ilk 190.000 TL için %15\'ten başlayıp 5.300.000 TL üzeri için %40\'a kadar çıkar.'],
        ['q' => 'Kâr payı stopajı beyannamede iade alınabilir mi?', 'a' => 'Beyan edilen kâr payında kesilen stopajın tamamı hesaplanan vergiden mahsup edilir. Mahsup edilemeyen fazla, GVK md. 121 kapsamında diğer vergi borçlarına mahsup edilebilir ya da iade istenebilir.'],
        ['q' => 'Limited şirket ortakları Bağ-Kur öder mi?', 'a' => 'Evet. Limited şirketin tüm ortakları 5510 sayılı Kanun\'un 4/1-b maddesine göre Bağ-Kur sigortalısıdır. Ortak sayısı arttıkça toplam Bağ-Kur primi de artar.'],
        ['q' => 'Kârı şirkette bırakmak vergiyi azaltır mı?', 'a' => 'Dağıtılmayan kâr yalnız %25 kurumlar vergisine tabi olur; stopaj ve ortak beyanı kâr dağıtıldığında doğar. Vergi ortadan kalkmaz, ertelenir.'],
        ['q' => 'Asgari kurumlar vergisi bu karşılaştırmayı etkiler mi?', 'a' => 'İndirim ve istisna kullanılmayan bu sade modelde %25 kurumlar vergisi her zaman %10 asgari kurumlar vergisinin üzerindedir; bu yüzden sonuç değişmez.'],
    ],
];
