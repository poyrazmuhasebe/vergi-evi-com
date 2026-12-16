<?php
declare(strict_types=1);

return [
    'slug' => 'pazaryeri-kar-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Pazaryeri Komisyon ve E-ticaret Kâr Hesaplama',
    'category' => 'ticari-hesaplamalar',
    'short_desc' => 'Pazaryerinde satarken komisyon, kargo, KDV ve %1 e-ticaret stopajından sonra kalan birim kâr ve hesaba geçen tutar; hedef kârdan satış fiyatı.',
    'intro' => 'Pazaryeri kârı KDV hariç tutarlarla hesaplanır: KDV işletmenin geliri değildir, satışta tahsil edilen KDV\'den alış, komisyon ve kargo KDV\'si indirilip kalanı ödenir. Komisyon oranlarını platformun güncel tarifesinden kendiniz girersiniz.',
    'content' => <<<'HTML'
<h2>Pazaryeri kârı nasıl hesaplanır?</h2>
<p>Pazaryerinde satılan bir ürünün kârı, KDV hariç satış tutarından alış maliyeti, komisyon, kargo, platform hizmet bedeli ve diğer giderler düşülerek bulunur. KDV işletmenin geliri değildir: satışta tahsil edilen KDV'den alış, komisyon ve kargo faturalarındaki KDV indirilir, kalan fark devlete ödenir. Bu yüzden kâr KDV hariç tutarlarla hesaplanır. Komisyon oranları platforma, kategoriye ve sözleşmeye göre değiştiği için araç bir oran önermez; oranı satıcı panelinizdeki tarifeden girersiniz.</p>
<p>1 Ocak 2025'ten beri aracı hizmet sağlayıcılar, gerçek usulde vergilendirilen satıcılara yaptıkları ödemelerden KDV hariç satış tutarının %1'i oranında e-ticaret stopajı keser. Bu stopaj gider değildir; geçici vergi ve yıllık beyannamede hesaplanan vergiden mahsup edilir. Bu nedenle kârı azaltmaz, yalnız hesaba geçen nakdi azaltır.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>KDV hariç satış</td><td>satış fiyatı / (1 + KDV oranı)</td></tr>
<tr><td>Komisyon</td><td>KDV dahil satış fiyatı × komisyon oranı (seçenek: KDV hariç tutar üzerinden)</td></tr>
<tr><td>Komisyon KDV'si</td><td>komisyon × %20</td></tr>
<tr><td>Birim kâr</td><td>KDV hariç satış − alış − komisyon − kargo − hizmet bedeli − diğer giderler</td></tr>
<tr><td>Ödenecek KDV payı</td><td>satış KDV'si − (alış + komisyon + kargo + hizmet + diğer gider KDV'leri)</td></tr>
<tr><td>E-ticaret stopajı</td><td>KDV hariç satış × %1 (yalnız gerçek usul ve şirketler)</td></tr>
<tr><td>Hesaba geçen</td><td>satış fiyatı − komisyon ve KDV'si − kargo ve hizmet (KDV dahil) − stopaj</td></tr>
<tr><td>Hedef kârdan fiyat</td><td>(hedef kâr + giderler) / (1 / (1 + KDV oranı) − komisyon oranı)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p>KDV dahil 1.200 TL'ye (%20 KDV) satılan, KDV hariç 600 TL'ye alınmış bir ürün; komisyon %15, kargo 50 TL + KDV, hizmet bedeli 10 TL + KDV, satıcı gerçek usulde:</p>
<ul>
<li>KDV hariç satış 1.000,00 TL; satış KDV'si 200,00 TL</li>
<li>Komisyon 1.200 × %15 = 180,00 TL; KDV'si 36,00 TL</li>
<li>Birim kâr = 1.000 − 600 − 180 − 50 − 10 = <strong>160,00 TL</strong>; kâr marjı %16, maliyet üzerine kâr %26,67</li>
<li>Ödenecek KDV payı = 200 − (120 + 36 + 10 + 2) = <strong>32,00 TL</strong></li>
<li>E-ticaret stopajı = 1.000 × %1 = <strong>10,00 TL</strong> (mahsup edilir)</li>
<li>Hesaba geçen = 1.200 − 216 − 60 − 12 − 10 = <strong>902,00 TL</strong></li>
</ul>
<p>Aynı ürünü basit usuldeki bir satıcı satarsa stopaj kesilmez ve hesaba 912,00 TL geçer; kâr yine 160 TL'dir. Ters yönde, 160 TL birim kâr hedefi için gereken fiyat 820 / (1/1,20 − 0,15) = <strong>1.200,00 TL</strong> olarak bulunur.</p>
<p>Gelir Vergisi Genel Tebliği (Seri No: 330) örneğinde %10 KDV'li, KDV dahil 440.000 TL'lik satışta stopaj matrahı 400.000 TL, stopaj 4.000 TL'dir; komisyon mahsubu matrahı değiştirmez.</p>

<h2>Esnaf muafiyeti ve basit usul</h2>
<p>Basit usuldeki, GVK 9/1-10 kapsamında esnaf muafiyetindeki ve 20/B kazanç istisnasındaki satıcılardan e-ticaret stopajı kesilmez. Esnaf muafiyetindeki satıcı KDV mükellefi değildir: satış KDV'siz değerlendirilir, alış, komisyon ve kargo faturalarındaki KDV indirilemediği için maliyete eklenir. Araç bu durumu "Esnaf muafiyeti / 20/B" seçeneğiyle ayrı hesaplar.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Kârı KDV dahil satış fiyatından hesaplamak; KDV gelir değildir.</li>
<li>%1 stopajı gider gibi kârdan düşmek; stopaj beyannamede mahsup edilen peşin vergidir.</li>
<li>Komisyon faturasındaki KDV'yi unutmak; KDV mükellefi bunu indirebilir, muaf satıcı için maliyettir.</li>
<li>Hedef marjı maliyetin üzerine eklemek; komisyon fiyat üzerinden alındığından fiyat ters hesapla bulunmalıdır.</li>
<li>İndirimli oranlı (%1, %10) ürünlerde ödenecek KDV'nin negatif çıkabileceğini (devreden KDV) hesaba katmamak.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 94/1-19 ve 5520 sayılı KVK md. 15/1-(h), 30 (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7524&amp;MevzuatTur=1&amp;MevzuatTertip=5">7524 sayılı Kanun</a>, <a href="https://www.resmigazete.gov.tr/eskiler/2024/08/20240802.htm">RG 02.08.2024</a>)</li>
<li>21.12.2024 tarihli ve 9284 sayılı Cumhurbaşkanı Kararı (oran %1, yürürlük 01.01.2025)</li>
<li>Gelir Vergisi Genel Tebliği Seri No: 330 (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241230.htm">RG 30.12.2024</a>) md. 5–7</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 28 ve 29</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Gelir veya kurumlar vergisi, iade ve kampanya indirimleri hesaba katılmaz; platform adları yalnız arama terimi olarak geçer. Son kontrol: 01.12.2026.</p>

<h2>Fiyat, vergi ve maliyet tarafı</h2>
<ul>
<li><a href="/araclar/kar-marji-hesaplama">Kâr marjı hesaplama</a></li>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
<li><a href="/araclar/esnaf-muafiyeti-kontrol">Esnaf muafiyeti ve basit usul kontrolü</a></li>
<li><a href="/araclar/gecici-vergi-hesaplama">Geçici vergi hesaplama</a></li>
<li><a href="/araclar/basabas-noktasi-hesaplama">Başabaş noktası hesaplama</a></li>
<li><a href="/araclar/gumruk-vergisi-hesaplama">Gümrük vergisi hesaplama</a> (ithal ürünün alış maliyeti için)</li>
<li><a href="/araclar/desi-hesaplama">Desi hesaplama</a> (kargo desisi ve ücrete esas ağırlık)</li>
<li><a href="/araclar/finansal-oran-analizi">Finansal oran analizi</a> (brüt ve net kâr marjı, stok devir hızı)</li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Pazaryeri komisyonu KDV dahil fiyat üzerinden mi alınır?', 'a' => 'Platformların çoğu komisyonu KDV dahil satış fiyatı üzerinden hesaplar ve komisyon faturasına %20 KDV ekler. Sözleşmenizde KDV hariç tutar esas alınıyorsa araçta komisyon tabanını "KDV hariç satış" olarak seçin.'],
        ['q' => 'Yüzde 1 e-ticaret stopajı nedir?', 'a' => 'Aracı hizmet sağlayıcıların, gerçek usulde vergilendirilen satıcılara yaptığı ödemelerden KDV hariç satış tutarının %1\'i oranında kestiği gelir veya kurumlar vergisidir (GVK 94/1-19, KVK 15/1-h). 01.01.2025\'ten beri uygulanır.'],
        ['q' => 'E-ticaret stopajı gider yazılır mı?', 'a' => 'Hayır. Kesilen stopaj satıcı adına ödenmiş peşin vergidir; geçici vergi ve yıllık beyannamede hesaplanan vergiden mahsup edilir. Bu yüzden kârı değil, hesaba geçen nakdi azaltır.'],
        ['q' => 'Kimlerden e-ticaret stopajı kesilmez?', 'a' => 'Basit usuldeki mükelleflerden, esnaf muafiyetinden (GVK 9/1-10) ve 20/B kazanç istisnasından yararlananlardan, ticari faaliyet dışı zati eşya satışından ve kapıda nakit ya da satıcının kendi POS\'uyla tahsil edilen satışlardan.'],
        ['q' => 'Stopaj matrahına komisyon düşülür mü?', 'a' => 'Hayır. Matrah KDV hariç satış tutarıdır; komisyon, kargo ve hizmet bedeli matrahı düşürmez (Tebliğ Seri No: 330).'],
        ['q' => 'Hedef kâra göre satış fiyatı nasıl bulunur?', 'a' => 'Komisyon fiyat üzerinden alındığı için maliyetin üzerine yüzde eklemek yetmez. Fiyat = (hedef kâr + alış + kargo + hizmet + diğer) / (1 / (1 + KDV oranı) − komisyon oranı) formülüyle bulunur; araç bunu "Hedef kârdan fiyat" seçeneğinde yapar.'],
        ['q' => 'Ödenecek KDV neden negatif çıkıyor?', 'a' => 'İndirimli oranlı ürünlerde satış KDV\'si, %20 KDV\'li komisyon ve kargo faturalarındaki KDV\'den az kalabilir. Fark devreden KDV olarak sonraki dönemlere aktarılır; şartları varsa indirimli orana tabi işlemlerden doğan KDV iadesi istenebilir.'],
    ],
    'settings' => [
        ['eticaret_stopaj_orani', '1', 'E-ticaret stopajı oranı (%, KDV hariç satış; GVK 94/1-19, CK 9284)', 97],
    ],
];
