<?php
declare(strict_types=1);

return [
    'slug' => 'gumruk-vergisi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Gümrük Vergisi ve İthalat Maliyeti Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'short_desc' => 'İthalatta CIF kıymetten başlayarak gümrük vergisi, İGV, KKDF, ÖTV ve KDV matrahı kalem kalem; posta, hızlı kargo ve reçeteli ilaç gönderileri dahil.',
    'intro' => 'İthalatta vergiler zincir hâlinde hesaplanır ve ilk halka gümrük kıymetidir: fatura bedeline navlun ve sigorta eklenir, döviz tutar kurla TL\'ye çevrilir. Sonraki halkalar gümrük vergisi, ilave gümrük vergisi, KKDF, damga vergisi, ÖTV ve ithalat KDV\'sidir.',
    'content' => <<<'HTML'
<h2>Gümrük vergisi nasıl hesaplanır?</h2>
<p>İthalatta vergiler zincir hâlinde hesaplanır. Önce eşyanın gümrük kıymeti bulunur: fatura bedeline giriş yerine kadar olan navlun, sigorta ve yükleme giderleri ile alıcının üstlendiği komisyon, ambalaj, royalti gibi unsurlar eklenir (Gümrük Kanunu md. 24 ve 27). Döviz tutar, beyannamenin tescil edildiği gündeki TCMB döviz satış kuruyla Türk lirasına çevrilir (md. 30). Gümrük vergisi (GV) ve ilave gümrük vergisi (İGV) bu kıymet üzerinden alınır. Vadeli ödemelerde KKDF eklenir. ÖTV ve KDV ise önceki vergileri de içeren matrah üzerinden hesaplanır.</p>
<p>GV ve İGV oranları eşyanın GTİP'ine ve menşeine göre değişir. Araç tarife sorgulamaz; oranları Ticaret Bakanlığının tarife sorgulamasından alıp kendiniz girersiniz.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Gümrük kıymeti</td><td>(bedel + navlun + sigorta + diğer ilaveler) × kur</td><td>GK md. 24, 27, 30</td></tr>
<tr><td>Gümrük vergisi</td><td>kıymet × GV oranı</td><td>GK md. 15, İthalat Rejimi Kararı</td></tr>
<tr><td>İlave gümrük vergisi</td><td>kıymet × İGV oranı</td><td>İGV Kararı (Karar 3351)</td></tr>
<tr><td>KKDF</td><td>kıymet × %6 (yalnız mal mukabili, kabul kredili, vadeli akreditif)</td><td>88/12944 s. Karar, 2011/2304 s. BKK</td></tr>
<tr><td>Damga vergisi</td><td>beyanname başına maktu (2026: 1.605,80 TL)</td><td>DVK (1) s. tablo IV-2</td></tr>
<tr><td>ÖTV matrahı</td><td>kıymet + GV + İGV + KKDF + damga + diğer giderler</td><td>ÖTVK md. 11/3</td></tr>
<tr><td>KDV matrahı</td><td>ÖTV matrahı + ÖTV</td><td>KDVK md. 21</td></tr>
<tr><td>İthalat KDV'si</td><td>KDV matrahı × KDV oranı</td><td>KDVK md. 28</td></tr>
</tbody>
</table>
<p>Her vergi kuruşa yuvarlanır. Gümrüklenmiş maliyet (KDV hariç), KDV matrahına eşittir. KDV indirim hakkı olan işletme için ithalat KDV'si maliyete girmez; nihai tüketici için girer.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Ticari ithalat (Çin, mal mukabili):</strong> FOB 10.000 USD, navlun 800 USD, sigorta 50 USD, örnek kur 40,00; GV %10, İGV %20, KDV %20.</p>
<ul>
<li>Kıymet = 10.850 × 40 = <strong>434.000,00 TL</strong></li>
<li>GV = 43.400,00 TL; İGV = 86.800,00 TL; KKDF (%6) = 26.040,00 TL; damga vergisi 1.605,80 TL</li>
<li>KDV matrahı = 591.845,80 TL; KDV = <strong>118.369,16 TL</strong></li>
<li>Toplam vergi = <strong>276.214,96 TL</strong>; gümrüklenmiş maliyet (KDV hariç) 591.845,80 TL</li>
</ul>
<p><strong>ÖTV'li eşya (peşin ödeme):</strong> CIF 2.000 USD, örnek kur 40,00; GV %5, ÖTV %25, KDV %20. Kıymet 80.000 TL, GV 4.000 TL, damga 1.605,80 TL. ÖTV matrahı 85.605,80 TL, ÖTV 21.401,45 TL; KDV matrahı 107.007,25 TL, KDV 21.401,45 TL. Toplam vergi <strong>48.408,70 TL</strong>. Peşin ödemede KKDF alınmaz.</p>

<h2>Posta, hızlı kargo ve reçeteli ilaç</h2>
<p>6 Ocak 2026 tarihli ve 10813 sayılı Cumhurbaşkanı Kararı (RG 07.01.2026/33130) 06.02.2026'da yürürlüğe girdi. Gerçek kişiye gelen ve kıymeti 1.500 avroyu geçmeyen e-ticaret gönderileri artık ilk avrodan itibaren normal usulde beyan edilir; 30 avroluk muafiyet kalktı. Örneğin Çin'den 25 € ürün ve 5 € kargo (kur 45,00; GV %20, İGV %20) için kıymet 1.350 TL, GV ve İGV 270'er TL olur. KDV matrahına gümrük beyannamesi damga vergisi (1.605,80 TL) de girer: (1.350 + 270 + 270 + 1.605,80) × %20 = 699,16 TL KDV. Gönderi posta liste beyannamesiyle beyan edilirse (araçta damga vergisi seçimi "Posta liste beyanı") damga vergisi 8,30 TL'dir ve KDV (1.350 + 270 + 270 + 8,30) × %20 = 379,66 TL olur.</p>
<p>%30 (AB'den doğrudan) ve %60 (diğer ülkeler) oranlı tek ve maktu vergi artık yalnız rapor veya reçeteyle gelen, 1.500 avroyu geçmeyen ilaç ve takviye edici gıdaya uygulanır; ÖTV (IV) listesindeki eşyada oran 20 puan artar. 200 € ilaç ve 20 € kargo, kur 45,00: ABD'den 5.940,00 TL, AB'den 2.970,00 TL.</p>
<p>Ticaret Bakanlığının posta ve hızlı kargo sıkça sorulan sorularına (05.03.2026) göre navlun gönderide ayrı gösterilmemişse eşya bedeline 3 € emsal navlun eklenir; kişisel kullanım için gelen kitap ve basılı yayında tek ve maktu vergi oranı %0'dır. Araç navlun alanı boş bırakıldığında emsal navlunu ekler ve kitap seçeneğinde vergiyi sıfır hesaplar.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>CIF faturada navlun ve sigortayı ayrıca eklemek (çift sayım). FOB veya EXW teslimde ise bu kalemleri eklemeyi unutmak.</li>
<li>Peşin, akreditif ya da vesaik mukabili ödemede KKDF hesaplamak.</li>
<li>Gümrük müşavirliği ücreti ve ardiye gibi KDV'li hizmetleri KDV matrahına katmak; bunlar ayrı faturayla gelir.</li>
<li>Beyanname tescil tarihi yerine fatura tarihindeki kuru kullanmak.</li>
<li>Menşe belgesi olmayan eşyaya tercihli (sıfır) İGV oranı uygulamak.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4458&amp;MevzuatTur=1&amp;MevzuatTertip=5">4458 sayılı Gümrük Kanunu</a> md. 15, 24, 27, 28 ve 30</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 21 ve 28; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4760&amp;MevzuatTur=1&amp;MevzuatTertip=5">4760 sayılı ÖTV Kanunu</a> md. 11/3</li>
<li>88/12944 sayılı KKDF Kararı ve 2011/2304 sayılı BKK (<a href="https://www.resmigazete.gov.tr/eskiler/2011/10/20111013.htm">RG 13.10.2011/28083</a>)</li>
<li>Damga Vergisi Genel Tebliği Seri No: 71 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025/33124</a> 5. Mük.)</li>
<li>2009/15481 sayılı Karar md. 62 ve 126; 10813 sayılı CK (<a href="https://www.resmigazete.gov.tr/eskiler/2026/01/20260107.htm">RG 07.01.2026/33130</a>); Ticaret Bakanlığı Genelgesi 2026/4</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Ödenecek tutar gümrük beyannamesindeki tahakkuktur. Gözetim kıymeti, damping, ek mali yükümlülük, dahilde işleme ve teşvik belgesi gibi özel durumlar kapsam dışıdır. Son kontrol: 01.12.2026.</p>

<h2>İthal malın vergisi ve satış kârı</h2>
<ul>
<li><a href="/araclar/otv-hesaplama">ÖTV hesaplama (binek araç)</a></li>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
<li><a href="/araclar/kur-farki-hesaplama">Kur farkı hesaplama</a></li>
<li><a href="/araclar/damga-vergisi-hesaplama">Damga vergisi hesaplama</a></li>
<li><a href="/araclar/harc-hesaplama">Harç hesaplama</a></li>
<li><a href="/araclar/pazaryeri-kar-hesaplama">Pazaryeri kâr hesaplama</a> (gümrüklenmiş maliyetle satış kârı)</li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Gümrük vergisi hangi tutar üzerinden hesaplanır?', 'a' => 'Gümrük kıymeti üzerinden. Kıymet, fatura bedeline giriş yerine kadar olan navlun, sigorta ve yükleme giderleri ile komisyon, ambalaj ve royalti gibi unsurların eklenmesiyle bulunur ve tescil tarihindeki TCMB döviz satış kuruyla Türk lirasına çevrilir.'],
        ['q' => 'KKDF hangi ithalatta alınır?', 'a' => 'Mal mukabili, kabul kredili ve vadeli akreditif ödeme şekillerinde, kıymetin %6\'sı oranında alınır. Peşin ödeme, akreditif ve vesaik mukabili ithalatta KKDF yoktur. Bazı eşya KKDF\'den istisnadır.'],
        ['q' => 'İthalatta KDV matrahına neler girer?', 'a' => 'Gümrük kıymeti, gümrük vergisi, İGV, KKDF, ÖTV, damga vergisi ve beyanname tescil tarihine kadar yapılan, KDV\'ye tabi olmayan diğer giderler ile kur farkları (KDVK md. 21). Gümrük müşavirliği ücreti gibi KDV\'li hizmetler matraha girmez.'],
        ['q' => 'Yurt dışından alışverişte 30 euro muafiyeti var mı?', 'a' => 'Hayır. 06.02.2026\'dan itibaren gerçek kişiye gelen ve 1.500 avroyu geçmeyen gönderiler ilk avrodan itibaren normal usulde beyan edilir; gümrük vergisi, İGV, ÖTV ve KDV GTİP\'e göre hesaplanır.'],
        ['q' => 'Yüzde 30 ve yüzde 60 tek vergi hâlâ uygulanıyor mu?', 'a' => 'Bireysel e-ticaret gönderilerinde hayır. Bu oranlar 06.02.2026\'dan itibaren yalnız rapor veya reçeteyle gerçek kişiye gelen, 1.500 avroyu geçmeyen ilaç ve takviye edici gıdada uygulanır: AB\'den doğrudan gelirse %30, diğer ülkelerden %60; ÖTV (IV) listesindeyse 20 puan eklenir.'],
        ['q' => 'GV ve İGV oranlarını nereden bulurum?', 'a' => 'Eşyanın 12 haneli GTİP numarasıyla Ticaret Bakanlığının tarife sorgulamasından. İGV oranı menşe ülkeye göre değişir; AB ve serbest ticaret anlaşması olan ülkelerden geçerli menşe belgesiyle gelen eşyada genellikle uygulanmaz.'],
        ['q' => 'Gümrük beyannamesi damga vergisi ne kadar?', 'a' => '2026 yılında gümrük beyannamesi başına maktu 1.605,80 TL\'dir (Damga Vergisi Genel Tebliği Seri No: 71). Posta liste beyannamesinde gönderi başına 8,30 TL\'dir.'],
        ['q' => 'İthalatta ödenen KDV indirilebilir mi?', 'a' => 'KDV mükellefi işletme, ithalatta ödediği KDV\'yi KDVK md. 29 uyarınca indirim konusu yapabilir; bu durumda KDV maliyete girmez. Nihai tüketici için ithalat KDV\'si maliyettir.'],
    ],
    'settings' => [
        ['gumruk_kkdf_vadeli_ithalat', '6', 'Gümrük: vadeli ithalatta KKDF oranı (%, kıymet üzerinden; mal mukabili, kabul kredili, vadeli akreditif)', 90],
        ['gumruk_damga_beyanname', '1605.80', 'Gümrük: beyanname başına damga vergisi (TL, 2026)', 91],
        ['gumruk_damga_posta_liste', '8.30', 'Gümrük: posta liste beyannamesi damga vergisi (TL/gönderi, 2026)', 92],
        ['gumruk_posta_ilac_ab_oran', '30', 'Gümrük: reçeteli ilaç tek ve maktu vergi, AB\'den doğrudan (%)', 93],
        ['gumruk_posta_ilac_diger_oran', '60', 'Gümrük: reçeteli ilaç tek ve maktu vergi, diğer ülkeler (%)', 94],
        ['gumruk_posta_otv4_ilave', '20', 'Gümrük: ÖTV (IV) listesindeki ilaçta tek vergiye ilave (puan)', 95],
        ['gumruk_posta_limit_eur', '1500', 'Gümrük: posta/hızlı kargo bireysel gönderi kıymet sınırı (€)', 96],
        ['gumruk_posta_emsal_navlun_eur', '3', 'Gümrük: posta/hızlı kargoda navlun ayrı gösterilmemişse eklenen emsal navlun (€; Ticaret Bakanlığı SSS)', 97],
        ['gumruk_posta_kitap_oran', '0', 'Gümrük: posta/hızlı kargoda kişisel kullanım için kitap ve basılı yayın tek ve maktu vergi oranı (%)', 98],
    ],
];
