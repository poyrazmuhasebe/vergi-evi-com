<?php
declare(strict_types=1);

return [
    'slug' => 'desi-hesaplama',
    'name' => 'Desi Hesaplama (Kargo Hacim Ağırlığı)',
    'menu_label' => 'Desi Hesaplama',
    'short_desc' => 'Koli ölçülerinden desi ve hacimsel ağırlığı hesaplayın; gerçek ağırlıkla karşılaştırıp kargo ücretine esas değeri ve çok kolide toplam desiyi görün.',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'calc',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Kolinin en, boy ve yüksekliğini santimetre olarak girin, kargo firmanızın kullandığı böleni seçin. Araç koli başı ve toplam desiyi, gerçek ağırlıkla karşılaştırarak ücrete esas değeri gösterir. Desi için resmî bir standart yoktur; faturanızdaki değer esastır.',
    'content' => <<<'HTML'
<h2>Desi nedir?</h2>
<p>Desi, bir gönderinin kapladığı hacmi ağırlık birimine çeviren ticari bir ölçüdür. Hafif ama büyük bir koli araçta ağır ama küçük bir paket kadar yer kapladığı için kargo şirketleri ücreti yalnız teraziye göre değil, hacme göre de hesaplar. Uluslararası taşımada aynı kavram <strong>hacimsel ağırlık</strong> (boyutsal ağırlık) adıyla kilogram cinsinden kullanılır.</p>
<p><strong>Önemli:</strong> Türkiye'de desi hesabını düzenleyen bir kanun, yönetmelik ya da resmî standart yoktur. Bölen ve yuvarlama kuralı kargo şirketinin tarifesine ve sizinle yaptığı sözleşmeye göre değişir. Bu araç yaygın uygulamayı hesaplar; kesin tutar için kargo faturanızdaki ya da anlaşmanızdaki değer esastır.</p>

<h2>Desi nasıl hesaplanır?</h2>
<ol>
<li>Kolinin en, boy ve yüksekliği santimetre olarak ölçülür ve çarpılır: hacim (cm³).</li>
<li>Hacim, kargo firmasının bölenine bölünür. Yurt içinde sık kullanılan bölen <strong>3000</strong>'dir; firmanızın tarifesini kontrol edin. Uluslararası ekspres gönderilerde genellikle 5000, hava kargoda IATA kuralı gereği 6000 kullanılır ve sonuç kilogram (hacimsel ağırlık) olarak ifade edilir.</li>
<li>Çıkan değer firmanın kuralına göre yuvarlanır. Yurt içi firmalarda yukarı tam sayıya yuvarlama yaygındır (1,2 desi → 2 desi); bazıları 0,5'lik basamak kullanır. Hava kargoda IATA kuralı ölçüleri en yakın tam santimetreye, sonucu bir üst 0,5 kg'a yuvarlar; araç "Hava kargo (IATA)" seçeneğinde bu kuralı kendiliğinden uygular.</li>
<li>Birden çok koli varsa yuvarlama koli başına yapılır ve koli desileri toplanır.</li>
<li>Toplam desi ile toplam gerçek ağırlık (kg) karşılaştırılır; ücret <strong>hangisi büyükse</strong> onun üzerinden hesaplanır.</li>
</ol>

<h2>Formül</h2>
<table>
<thead><tr><th>Sonuç</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Hacim</td><td>En × Boy × Yükseklik (cm³)</td></tr>
<tr><td>Desi (koli başı)</td><td>Hacim ÷ Bölen, sonra yuvarlama</td></tr>
<tr><td>Toplam desi</td><td>Koli başı desi × Koli adedi</td></tr>
<tr><td>Ücrete esas değer</td><td>En büyük (toplam desi; toplam gerçek ağırlık)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Tek koli:</strong> 40 × 30 × 20 cm ölçülerinde, 5 kg ağırlığında bir koli için hacim 24.000 cm³'tür. 24.000 ÷ 3000 = <strong>8 desi</strong>. Desi (8) gerçek ağırlıktan (5 kg) büyük olduğu için ücret 8 desi üzerinden hesaplanır.</p>
<p><strong>Ağır koli:</strong> 60 × 40 × 40 cm, 35 kg: hacim 96.000 cm³, desi 96.000 ÷ 3000 = 32. Gerçek ağırlık 35 kg desiden büyük olduğu için ücrete esas değer <strong>35</strong>'tir.</p>
<p><strong>Yuvarlama:</strong> 25 × 18 × 12 cm koli için 5.400 ÷ 3000 = 1,8 desi bulunur; yukarı tam sayıya yuvarlayan firmada <strong>2 desi</strong> faturalanır.</p>
<p><strong>Çok koli:</strong> 30 × 20 × 15 cm ölçülerinde 3 koli: koli başı 9.000 ÷ 3000 = 3 desi, toplam <strong>9 desi</strong>.</p>
<p><strong>Uluslararası gönderi:</strong> 40 × 30 × 20 cm koli 5000 bölenle 24.000 ÷ 5000 = <strong>4,8 kg</strong> hacimsel ağırlık eder (yuvarlamasız).</p>
<p><strong>Hava kargo (IATA):</strong> 40 × 30 × 21 cm koli için 25.200 ÷ 6000 = 4,2 bulunur; IATA kuralı bir üst 0,5 kg'a yuvarladığı için hacimsel ağırlık <strong>4,5 kg</strong>'dır. Yukarı tam sayıya yuvarlansaydı 5 çıkardı.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Ölçüyü ürüne göre almak:</strong> desi ürünün değil, ambalajlı kolinin dış ölçüsüyle hesaplanır. Köpük, karton payı ve şişkinlik ölçüyü büyütür.</li>
<li><strong>Yuvarlamayı toplamda yapmak:</strong> firmalar genellikle her koliyi ayrı yuvarlar; kolilerin hacmini toplayıp tek seferde bölmek daha düşük sonuç verebilir.</li>
<li><strong>Yanlış bölen:</strong> yurt içi tarifeyle uluslararası tarife aynı böleni kullanmaz. Pazaryeri anlaşmalı kargolarında da kendi desi tabloları uygulanır.</li>
<li><strong>Yalnız ağırlığa bakmak:</strong> hafif ama hacimli ürünlerde (yastık, oyuncak, ambalaj malzemesi) ücreti desi belirler.</li>
</ul>

<h2>Dayanak ve uyarı</h2>
<p>Desi hesabı kanunla belirlenmiş bir hesap değildir; kargo şirketlerinin tarifelerinde ve hizmet sözleşmelerinde yer alan ticari bir uygulamadır. Posta mevzuatı ücretleri ve hizmet kalitesini düzenler, hacimsel ağırlık formülünü belirlemez. Araçtaki yaygın bölenler kargo firmalarının yayımladığı tarifelere göre güncellenir; firmanız farklı bir bölen kullanıyorsa "Özel bölen" seçeneğiyle kendi değerinizi girin. Hesaplama bilgilendirme amaçlıdır.</p>
<h3>Bölen ve yuvarlama neden sizin seçiminiz?</h3>
<p>Türkiye'de desi bölenini ya da yuvarlamasını belirleyen bir kanun, yönetmelik veya resmî standart yoktur; bölen ve yuvarlama taşıyıcıya ve tarifeye göre değişir. Bu yüzden araçta ikisini de siz seçersiniz. Varsayılan bölen (3000) ve yukarı tam sayıya yuvarlama yurt içi uygulamada sık görülür; firmanızın tarifesiyle karşılaştırın. PTT'nin kargo ücret tarifesi ücreti 0,5, 1, 2 … 30 "kg/desi" basamaklarıyla verir; yani ağırlık ile desi aynı ölçekte karşılaştırılır, ancak tarife bölen belirtmez (<a href="https://medya.barobirlik.org.tr/BaroWebSite/uploads/15/SMS%2F009977%20ptt%20tarife%2FPosta_ve_Telgraf_Ucret_Tarifesi.pdf" rel="noopener">PTT Posta ve Telgraf Ücret Tarifesi, 2025</a>). Kaynağı belli olan tek kural hava kargoya ilişkindir: IATA TACT Rules 3.9.4'e göre hacimsel ağırlık 6000 cm³/kg ile bulunur, ölçüler en yakın tam santimetreye yuvarlanır ve sonuç bir üst 0,5 kg'a tamamlanır (<a href="https://asean.org/wp-content/uploads/2023/02/Air-Freight-C5.-Calculation-of-Air-Freight-PPT-Trainer-V2.pdf" rel="noopener">ASEAN Sekreteryası hava kargo eğitim belgesi</a>). Araç "Hava kargo (IATA)" seçeneğinde bu kuralı uygular. Son kontrol: 02.12.2026.</p>
<p>Kargo maliyetini satış kârınıza yansıtmak için <a href="/araclar/pazaryeri-kar-hesaplama">pazaryeri kâr hesaplama</a>, yurt dışından gelen gönderilerin vergileri için <a href="/araclar/gumruk-vergisi-hesaplama">gümrük vergisi hesaplama</a>, fiyatlamada kâr oranı için <a href="/araclar/kar-marji-hesaplama">kâr marjı hesaplama</a> araçlarına bakabilirsiniz.</p>
HTML,
    'faq' => [
        ['q' => 'Desi nasıl hesaplanır?', 'a' => 'Kolinin en, boy ve yüksekliği santimetre olarak çarpılır ve çıkan hacim kargo firmasının bölenine bölünür. Yurt içinde yaygın bölen 3000\'dir: 40 × 30 × 20 cm koli 24.000 ÷ 3000 = 8 desidir.'],
        ['q' => 'Desi mi kilogram mı esas alınır?', 'a' => 'Kargo firmaları genellikle desi ile gerçek ağırlığı karşılaştırır ve büyük olanı ücrete esas alır. 60 × 40 × 40 cm ve 35 kg bir kolide desi 32, ağırlık 35 olduğundan ücret 35 üzerinden hesaplanır.'],
        ['q' => 'Desi hesabında hangi bölen kullanılır?', 'a' => 'Resmî bir bölen yoktur; firmanın tarifesi belirler. Yurt içinde sık kullanılan bölen 3000\'dir; uluslararası ekspres gönderilerde genellikle 5000, hava kargoda IATA kuralı gereği 6000 kullanılır. Firmanızın değeri farklıysa özel bölen girebilirsiniz.'],
        ['q' => 'Desi yukarı mı yuvarlanır?', 'a' => 'Yurt içinde desiyi yukarı tam sayıya yuvarlamak yaygındır; 1,2 desi 2 desi olarak faturalanır. Bazı firmalar 0,5\'lik basamak kullanır. Araçta üç yuvarlama seçeneği vardır; firmanızın kuralını seçin. Hava kargo (IATA) seçeneğinde IATA kuralı uygulanır ve sonuç bir üst 0,5 kg\'a yuvarlanır.'],
        ['q' => 'Hava kargoda (IATA) hacimsel ağırlık nasıl yuvarlanır?', 'a' => 'IATA kuralına göre ölçüler en yakın tam santimetreye yuvarlanır, hacim 6000\'e bölünür ve sonuç bir üst 0,5 kg\'a tamamlanır. 40 × 30 × 21 cm koli için 25.200 ÷ 6000 = 4,2 bulunur ve 4,5 kg hacimsel ağırlık esas alınır.'],
        ['q' => 'Birden fazla kolide desi nasıl toplanır?', 'a' => 'Her koli ayrı hesaplanıp yuvarlanır, sonra koli desileri toplanır. Aynı ölçüde üç koli için koli adedini 3 girin; 30 × 20 × 15 cm kolilerde toplam 9 desi bulunur.'],
        ['q' => 'Hacimsel ağırlık ile desi aynı şey mi?', 'a' => 'Kavram aynıdır: hacim bir bölenle ağırlığa çevrilir. Uluslararası taşımada sonuç kilogram olarak ifade edilir ve bölen genellikle 5000 ya da 6000\'dir; yurt içinde sonuç desi olarak anılır.'],
        ['q' => 'Desi hesabı için resmî bir düzenleme var mı?', 'a' => 'Hayır. Desi, kargo şirketlerinin tarifelerinde ve sözleşmelerinde kullanılan ticari bir ölçüdür. Kesin tutar için kargo faturanızdaki ya da anlaşmanızdaki değer esastır.'],
        ['q' => 'Koli ölçüsü nasıl alınmalı?', 'a' => 'Ürünün değil, ambalajlanmış kolinin dış ölçüsü alınır ve her kenarın en geniş noktası esas alınır. Şişkin ya da düzensiz paketlerde ölçü büyüdüğü için desi de artar.'],
    ],
    'settings' => [
        ['desi_bolen_secenekleri', '[["Yurt içi kargo (yaygın)",3000],["Uluslararası ekspres",5000,"kg"],["Hava kargo (IATA)",6000,"iata"]]', 'Desi: araçtaki hazır bölen seçenekleri (JSON [ad, bölen, tür]; tür desi | kg (sonuç kg) | iata (sonuç kg + IATA TACT 3.9.4: ölçü tam cm, bir üst 0,5 kg); resmî değer değil, sektör uygulaması)', 90],
        ['desi_yuvarlama_varsayilan', 'tam', 'Desi: varsayılan yuvarlama (tam = yukarı tam sayı, yarim = yukarı 0,5, yok = yuvarlamasız)', 90],
    ],
];
