<?php
declare(strict_types=1);

return [
    'slug' => 'memur-maas-zammi-hesaplama',
    'name' => 'Memur Maaş Zammı Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Memur aylıkları Ocak ve Temmuz\'da iki parçalı artar: toplu sözleşmedeki oran ve önceki 6 aylık enflasyonun bu oranı aşan kısmı için enflasyon farkı. Sonuç yaklaşık bir tutardır.',
    'content' => <<<'HTML'
<h2>Memur maaş zammı nasıl hesaplanır?</h2>
<p>Devlet memurlarının aylıkları yılda iki kez, Ocak ve Temmuz aylarında artırılır. Artış iki parçadan oluşur: toplu sözleşmede o yarı yıl için belirlenen artış oranı ve bir önceki yarı yılda enflasyonun toplu sözleşme artışını aşan kısmı için ödenen enflasyon farkı. 2026–2027 yıllarını kapsayan 8. Dönem Toplu Sözleşme, Kamu Görevlileri Hakem Kurulu kararıyla belirlenmiştir; artış oranları 2026'nın ilk yarısı için %11, ikinci yarısı için %7, 2027'nin ilk yarısı için %5, ikinci yarısı için %4'tür.</p>
<p>Enflasyon farkı şu mantıkla hesaplanır: bir yarı yılda verilen toplu sözleşme artışı o yarı yılın 6 aylık enflasyonunu karşılamadıysa, aradaki kayıp bir sonraki dönemin başında maaşa eklenir. Kayıp, fiyat artışı ile maaş artışının birbirine oranlanmasıyla bulunur; iki oranın basit farkı alınmaz. Enflasyon toplu sözleşme artışının altında kalırsa fark sıfırdır, maaş düşürülmez.</p>

<h2>Formül</h2>
<ul>
<li><code>Enflasyon farkı = en az 0; (1 + 6 aylık enflasyon) / (1 + önceki dönem toplu sözleşme artışı) − 1</code></li>
<li><code>Toplam artış çarpanı = (1 + enflasyon farkı) × (1 + yeni dönem toplu sözleşme artışı)</code></li>
<li><code>Zamlı maaş = Mevcut maaş × Toplam artış çarpanı</code></li>
</ul>
<p>Araç enflasyon farkını resmî duyurularda olduğu gibi yüzde olarak iki haneye yuvarlar; zamlı maaşı kuruşa yuvarlar. Ocak 2027 zammı için kullanılacak enflasyon, Temmuz–Aralık 2026 dönemindeki 6 aylık TÜFE değişimidir ve Aralık 2026 enflasyonuyla birlikte TÜİK tarafından açıklanacaktır (beklenen tarih {{tufe:yayim-2026-12}}; TÜİK yayım takvimi yayımlanınca kesinleşir). Bu oran açıklanmadan Ocak 2027 zammı kesinleşmez; araç tahmin üretmez, oranı sizin girmeniz gerekir. Oran TÜİK tarafından açıklanıp siteye eklendiğinde alan otomatik dolar.</p>

<h2>8. Dönem zam takvimi</h2>
<p>Her zam döneminde enflasyon, bir önceki yarı yılın toplu sözleşme oranıyla karşılaştırılır. Bu nedenle eşik oran, o dönemde uygulanacak yeni artış oranı değil, önceki dönemin oranıdır:</p>
<table>
<thead><tr><th>Zam dönemi</th><th>Toplu sözleşme artışı</th><th>Karşılaştırılan enflasyon ve eşik</th><th>Durum</th></tr></thead>
<tbody>
<tr><td>Temmuz 2026</td><td>%7</td><td>Ocak–Haziran 2026 TÜFE (%17,76), eşik %11</td><td>Kesinleşti, toplam %13,52</td></tr>
<tr><td>Ocak 2027</td><td>%5</td><td>Temmuz–Aralık 2026 TÜFE, eşik %7</td><td>TÜİK açıklaması bekleniyor (beklenen tarih {{tufe:yayim-2026-12}})</td></tr>
<tr><td>Temmuz 2027</td><td>%4</td><td>Ocak–Haziran 2027 TÜFE, eşik %5</td><td>TÜİK açıklaması bekleniyor (Temmuz 2027 başı)</td></tr>
</tbody>
</table>
<p>Açıklanmamış dönemler için tabloda oran gösterilmez; araç bu dönemlerde enflasyon oranını sizden ister.</p>

<h2>Örnek hesaplama</h2>
<p>Gerçekleşmiş Temmuz 2026 zammı: Ocak–Haziran 2026 döneminde 6 aylık enflasyon %17,76 olmuş, bu dönemde toplu sözleşme artışı %11 uygulanmıştı. Temmuz 2026 için toplu sözleşme artışı %7'dir. Ocak–Haziran 2026'da net 60.000 TL maaş alan bir memur için:</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Enflasyon farkı</td><td>1,1776 / 1,11 − 1</td><td>%6,09</td></tr>
<tr><td>Toplam artış</td><td>1,0609 × 1,07 − 1</td><td>%13,52</td></tr>
<tr><td>Zamlı maaş</td><td>60.000 × 1,135163</td><td>68.109,78 TL</td></tr>
<tr><td>Artış tutarı</td><td>68.109,78 − 60.000</td><td>8.109,78 TL</td></tr>
</tbody>
</table>
<p>Aynı %13,52'lik artış farklı maaş tutarlarına şöyle yansır:</p>
<table>
<thead><tr><th>Ocak–Haziran 2026 maaşı</th><th>Temmuz 2026 sonrası</th><th>Artış tutarı</th></tr></thead>
<tbody>
<tr><td>45.000,00 TL</td><td>51.082,34 TL</td><td>6.082,34 TL</td></tr>
<tr><td>60.000,00 TL</td><td>68.109,78 TL</td><td>8.109,78 TL</td></tr>
<tr><td>85.000,00 TL</td><td>96.488,86 TL</td><td>11.488,86 TL</td></tr>
</tbody>
</table>
<p>Bu oran, Temmuz 2026'da memur aylık katsayısının 1,387871'den 1,575512'ye çıkmasıyla uyumludur (yaklaşık %13,52).</p>
<p>Ocak 2027 için kural: Temmuz–Aralık 2026 enflasyonu %7 veya altında kalırsa enflasyon farkı oluşmaz ve artış yalnızca toplu sözleşmedeki %5 olur; 60.000 TL maaş 63.000 TL'ye çıkar. Enflasyon %7'yi aştığında fark, yukarıdaki oranlama ile hesaplanıp %5'e eklenir. Temmuz 2027 zammında ise Ocak–Haziran 2027 enflasyonu %5 ile karşılaştırılır ve sonuç %4 ile birleştirilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sonuç yaklaşıktır. Gerçek maaş; aylık katsayı, taban aylık katsayısı ve yan ödeme katsayısı ile gösterge, ek gösterge ve tazminat kalemleri ayrı ayrı hesaplanarak bulunur. Bazı kalemler (ör. aile yardımı, sabit ödemeler) aynı oranla artmayabilir.</li>
<li>Net maaşa uygulanan artış brüt artışla aynı çıkmayabilir: yıl içinde artan kümülatif vergi matrahı üst dilime geçtiğinde net maaş daha az artar. Ocak ayında vergi matrahı sıfırlandığı için net artış genellikle daha yüksek görünür.</li>
<li>Mevcut maaş olarak zam döneminden önceki 6 ayda aldığınız tutarı girin. Önceki dönemin enflasyon farkı zaten bu tutarın içindedir.</li>
<li>Kesin katsayılar Ocak ve Temmuz başında Hazine ve Maliye Bakanlığı genelgesiyle yayımlanır; araçtaki toplu sözleşme oranları yeni karar yayımlandığında güncellenir.</li>
<li>Geçmiş dönemlerin memur ve emekli zam oranları <a href="/oranlar/memur-ve-emekli-zam-oranlari">memur ve emekli zam oranları</a> sayfasında tablo hâlindedir.</li>
<li>SSK ve Bağ-Kur emeklilerinin aylık artışı farklı kurala bağlıdır: toplu sözleşme oranı yoktur, 6 aylık enflasyon oranında artış yapılır. Bu hesap için <a href="/araclar/emekli-zammi-hesaplama">Emekli Zammı Hesaplama</a> aracını kullanın.</li>
</ul>

<h2>İlgili hesaplamalar</h2>
<p>Zamlı tutarın nete yansımasında gelir vergisi kesintisi belirleyicidir. Kümülatif matrahınızın yıl içinde hangi dilime girdiğini <a href="/araclar/gelir-vergisi-dilimleri">Gelir Vergisi Dilimleri</a> sayfasından, belirli bir matrah için vergi tutarını <a href="/araclar/gelir-vergisi-hesaplama">Gelir Vergisi Hesaplama</a> aracından görebilirsiniz. Bu araçlar memur maaş bordrosunun tamamını hesaplamaz; yalnızca vergi dilimi etkisini anlamaya yardımcı olur.</p>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 154 (aylıkların gösterge ve katsayı ile hesaplanması); 4688 sayılı Kamu Görevlileri Sendikaları ve Toplu Sözleşme Kanunu md. 28–34 (toplu sözleşme ve Kamu Görevlileri Hakem Kurulu); Kamu Görevlilerinin Mali ve Sosyal Haklarına İlişkin 8. Dönem Toplu Sözleşme (Kamu Görevlileri Hakem Kurulu kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Gazete 27.08.2025</a>). Enflasyon farkı hükmü, her yarı yıl için 6 aylık TÜFE değişiminin toplu sözleşme artışını aşan kısmının izleyen dönemde aylıklara yansıtılmasını öngörür. 2026 katsayıları Hazine ve Maliye Bakanlığı katsayı genelgelerinden alınmıştır. Son kontrol tarihi: 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Ocak 2027 memur zammı ne kadar olacak?', 'a' => 'Toplu sözleşmeye göre %5 artış kesindir. Buna Temmuz–Aralık 2026 enflasyonunun %7\'yi aşan kısmı enflasyon farkı olarak eklenir. 6 aylık enflasyon Aralık 2026 enflasyonuyla birlikte açıklanacağı için (beklenen tarih {{tufe:yayim-2026-12}}; TÜİK takvimi yayımlanınca kesinleşir) toplam oran o gün belli olur.'],
        ['q' => 'Enflasyon farkı nasıl hesaplanır?', 'a' => '(1 + 6 aylık enflasyon) / (1 + o dönemin toplu sözleşme artışı) − 1. Örneğin Ocak–Haziran 2026\'da enflasyon %17,76, artış %11 olduğundan fark 1,1776 / 1,11 − 1 = %6,09 olmuştur.'],
        ['q' => 'Enflasyon toplu sözleşme artışının altında kalırsa ne olur?', 'a' => 'Enflasyon farkı oluşmaz, maaştan bir şey düşülmez. Yeni dönemde yalnızca toplu sözleşmedeki artış oranı uygulanır; Ocak 2027 için bu oran %5\'tir.'],
        ['q' => 'Net maaşım neden hesaplanan orandan az arttı?', 'a' => 'Artış brüt kalemlere uygulanır. Yıl içinde kümülatif gelir vergisi matrahı üst dilime geçtiğinde kesinti artar ve net maaş daha az yükselir. Araç maaşın tamamına aynı oranı uyguladığı için sonuç yaklaşıktır.'],
        ['q' => 'Temmuz 2027 zammı nasıl hesaplanır?', 'a' => 'Ocak–Haziran 2027 enflasyonu %5 ile oranlanarak enflasyon farkı bulunur ve toplu sözleşmedeki %4 artışla çarpılır: (1 + fark) × 1,04.'],
        ['q' => 'SSK ve Bağ-Kur emeklilerinin zammı da aynı oranla mı yapılır?', 'a' => 'Hayır. SSK ve Bağ-Kur emeklilerinde toplu sözleşme artışı yoktur; aylıklar 6 aylık enflasyon oranında artırılır. Bu hesap için Emekli Zammı Hesaplama aracını kullanabilirsiniz.'],
    ],
    'settings' => [
        ['memurzam_toplu_sozlesme', '[["2026-01",11],["2026-07",7],["2027-01",5],["2027-07",4]]', 'Memur zammı: toplu sözleşme artış oranları (JSON: [["YYYY-AA", yüzde], …]) — 8. Dönem Toplu Sözleşme', 90],
        ['memurzam_enflasyon_2026_1', '17.76', 'Memur zammı: Ocak–Haziran 2026 6 aylık TÜFE değişimi (%)', 91],
        ['memurzam_enflasyon_2026_2', '', 'Memur zammı: Temmuz–Aralık 2026 6 aylık TÜFE değişimi (%) — TÜİK açıklayınca girin (beklenen 04.01.2027; TÜİK takvimi yayımlanınca kesinleşir)', 92],
        ['memurzam_enflasyon_2027_1', '', 'Memur zammı: Ocak–Haziran 2027 6 aylık TÜFE değişimi (%) — TÜİK açıklayınca girin', 93],
    ],
];
