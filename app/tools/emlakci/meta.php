<?php
declare(strict_types=1);

return [
    'slug' => 'emlakci-komisyonu-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Emlakçı Komisyonu Hesaplama (Satış ve Kira, KDV)',
    'menu_label' => 'Emlakçı Komisyonu',
    'category' => 'ticari-hesaplamalar',
    'short_desc' => 'Emlakçı komisyonu: satışta bedelin %4\'ü, kiralamada bir aylık kira sınırıyla hizmet bedeli, KDV\'si ve taraflara düşen pay.',
    'intro' => 'Emlakçının alabileceği hizmet bedeli Taşınmaz Ticareti Hakkında Yönetmelik\'le sınırlıdır; alıcı ve satıcı için ayrı sözleşme yapılsa da tek bedel alınır. Daha düşük bir oran anlaşıldıysa o girilir, sınırı aşan tutar azamiye çekilir.',
    'content' => <<<'HTML'
<h2>Emlakçı komisyonu nasıl hesaplanır?</h2>
<p>Emlakçının (yetki belgeli taşınmaz ticareti işletmesinin) alabileceği hizmet bedeli Taşınmaz Ticareti Hakkında Yönetmelik'in 20. maddesinde sınırlanmıştır. Alım satımda hizmet bedeli, satış bedelinin KDV hariç <strong>%4'ünü</strong>; kiralamada KDV hariç <strong>bir aylık kira</strong> bedelini geçemez. Bu tutarlar toplam sınırdır: alıcı ve satıcı (kiracı ve kiraya veren) için ayrı yetki sözleşmesi yapılsa da tek hizmet bedeli alınır ve aksi kararlaştırılmadıkça taraflarca eşit ödenir. Satışta yaygın olarak söylenen "alıcıdan %2, satıcıdan %2" bu eşit paylaşımın sonucudur.</p>
<p>Hizmet bedeline %20 KDV eklenir. Sınırlar azamidir; taraflar daha düşük bir oran ya da tutar üzerinde anlaşabilir. Araç anlaşılan bedel sınırı aşıyorsa uyarır ve hesabı yasal azamiyle yapar.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Azami bedel (satış)</td><td>satış bedeli (KDV hariç) × %4</td></tr>
<tr><td>Azami bedel (kira)</td><td>aylık kira (KDV hariç) × 1</td></tr>
<tr><td>Uygulanan bedel</td><td>en küçük (anlaşılan bedel; azami bedel)</td></tr>
<tr><td>KDV</td><td>uygulanan bedel × %20</td></tr>
<tr><td>Alıcı (kiracı) payı</td><td>uygulanan bedel × alıcı payı (aksi kararlaştırılmadıkça %50)</td></tr>
<tr><td>Satıcı (kiraya veren) payı</td><td>uygulanan bedel − alıcı payı</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Satış:</strong> 5.000.000 TL'ye satılan bir dairede azami hizmet bedeli 5.000.000 × %4 = <strong>200.000,00 TL</strong>, KDV 40.000,00 TL, toplam 240.000,00 TL'dir. Eşit paylaşımda alıcı ve satıcı ayrı ayrı 100.000,00 TL + 20.000,00 TL KDV = 120.000,00 TL öder.</p>
<p><strong>Kiralama:</strong> Aylık kirası 25.000 TL olan konutta azami hizmet bedeli <strong>25.000,00 TL</strong>, KDV 5.000,00 TL, toplam 30.000,00 TL'dir; eşit paylaşımda taraf başına 12.500,00 TL + 2.500,00 TL KDV.</p>
<p><strong>Düşük oran:</strong> 3.250.000 TL'lik satışta %2 anlaşılır ve bedeli yalnız alıcı öderse hizmet bedeli 65.000,00 TL, KDV 13.000,00 TL, alıcının ödeyeceği toplam 78.000,00 TL olur. 2.000.000 TL'lik satışta %5 istenirse bedel yasal sınır olan 80.000,00 TL'ye çekilir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>%4 sınırını her iki taraf için ayrı ayrı uygulamak; sınır işlemin toplam hizmet bedelidir.</li>
<li>Sınırı KDV dahil bedel üzerinden hesaplamak; hem bedel hem sınır KDV hariçtir, KDV hizmet bedelinin üzerine eklenir.</li>
<li>İşyeri kirasında KDV dahil kirayı esas almak; 40.000 TL + KDV kirada sınır 40.000 TL'dir.</li>
<li>Satışla birlikte verilen ek hizmetler (ekspertiz, tapu takibi) için ayrıca bedel istemek; yönetmelik tek hizmet bedeli öngörür.</li>
<li>Komisyonu tapu harcıyla karıştırmak; tapu harcı ayrı bir yükümlülüktür.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li>Taşınmaz Ticareti Hakkında Yönetmelik (<a href="https://www.resmigazete.gov.tr/eskiler/2018/06/20180605.htm">RG 05.06.2018, sayı 30442</a>) md. 20 "Hizmet bedeli" (madde 14.10.2020 tarihli ve 31274 sayılı RG'de yayımlanan değişiklik yönetmeliğiyle yeniden düzenlenmiştir)</li>
<li>Yönetmeliğin son değişiklikleri (<a href="https://www.resmigazete.gov.tr/eskiler/2026/04/20260429.htm">RG 29.04.2026/33238</a> ve 01.10.2026/33387) güvenli ödeme sistemiyle ilgilidir; hizmet bedeli maddesini değiştirmemiştir.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 1 ve 28 (aracılık hizmetinde genel oran)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Yönetmelik yetki belgeli işletmelere uygulanır; güvenli ödeme sistemi kullanım bedeli ve emlakçının gelir vergisi hesaba katılmaz. Son kontrol: 15.12.2026.</p>

<h2>Alım satım ve kirada öbür masraflar</h2>
<ul>
<li><a href="/araclar/tapu-harci-hesaplama">Tapu harcı hesaplama</a></li>
<li><a href="/araclar/kira-artis-orani-hesaplama">Kira artış oranı hesaplama</a></li>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
<li><a href="/araclar/deger-artis-kazanci-hesaplama">Değer artış kazancı vergisi hesaplama</a> (konut satışında vergi)</li>
<li><a href="/araclar/degerli-konut-vergisi-hesaplama">Değerli konut vergisi hesaplama</a></li>
<li><a href="/araclar/kira-stopaji-hesaplama">Kira stopajı hesaplama</a></li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Emlakçı komisyonu 2026\'da yüzde kaç?', 'a' => 'Taşınmaz Ticareti Hakkında Yönetmelik md. 20\'ye göre satışta hizmet bedeli KDV hariç satış bedelinin %4\'ünü, kiralamada KDV hariç bir aylık kirayı geçemez. Bu sınırlara %20 KDV eklenir.'],
        ['q' => 'Komisyonu alıcı mı satıcı mı öder?', 'a' => 'Aksi kararlaştırılmadıkça hizmet bedeli taraflarca eşit ödenir. Satışta bu, alıcı ve satıcının her birinin satış bedelinin %2\'si + KDV ödemesi anlamına gelir. Taraflar farklı bir paylaşım kararlaştırabilir; araçta alıcı payını değiştirebilirsiniz.'],
        ['q' => '%4 sınırı her taraf için ayrı mı?', 'a' => 'Hayır. %4 işlemin toplam hizmet bedeli sınırıdır. Alıcı ve satıcı için ayrı yetki sözleşmesi yapılsa da tek hizmet bedeli alınır.'],
        ['q' => 'Kiralık evde emlakçı komisyonu ne kadar?', 'a' => 'En fazla KDV hariç bir aylık kira bedeli kadar alınabilir; üzerine %20 KDV eklenir. Aksi kararlaştırılmadıkça kiracı ve kiraya veren yarı yarıya öder.'],
        ['q' => 'Emlakçı komisyonuna KDV eklenir mi?', 'a' => 'Evet. Emlakçının verdiği aracılık hizmeti KDV\'ye tabidir ve genel oran (%20) uygulanır. Konut kirasının KDV\'den istisna olması hizmet bedelinin KDV\'sini kaldırmaz.'],
        ['q' => 'Emlakçı %4\'ten fazla isteyebilir mi?', 'a' => 'Yönetmelik sınırı azamidir; ek hizmet verildiği gerekçesiyle de aşılamaz. Daha düşük bir bedel serbestçe kararlaştırılabilir.'],
        ['q' => 'Komisyona hangi bedel esas alınır?', 'a' => 'Satışta KDV hariç satış bedeli, kiralamada KDV hariç aylık kira esas alınır. Tapuda gösterilen bedel ile gerçek satış bedeli farklıysa sözleşmedeki gerçek bedel dikkate alınır.'],
    ],
    'settings' => [
        ['emlak_komisyon_satis_azami', '4', 'Emlakçı hizmet bedeli üst sınırı, satış (KDV hariç satış bedelinin %\'si; Taşınmaz Ticareti Yön. md. 20/1)', 98],
        ['emlak_komisyon_kira_azami_ay', '1', 'Emlakçı hizmet bedeli üst sınırı, kiralama (KDV hariç aylık kira sayısı; Taşınmaz Ticareti Yön. md. 20/2)', 98],
    ],
];
