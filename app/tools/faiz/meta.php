<?php
declare(strict_types=1);

return [
    'slug' => 'faiz-hesaplama',
    'name' => 'Basit ve Bileşik Faiz Hesaplama',
    'menu_label' => 'Basit / Bileşik Faiz',
    'short_desc' => 'Anapara, yıllık oran ve süreden basit faizi (365 veya 360 gün esası) ve aylık, üç aylık ya da yıllık kapitalizasyonlu bileşik faizi bulur, istenirse stopajı düşer.',
    'category' => 'faiz-ve-gecikme',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Basit faizde faiz yalnız başlangıçtaki anaparaya işler; bileşik faizde dönem sonunda tahakkuk eden faiz anaparaya eklenir ve sonraki dönemin faizi büyümüş tutar üzerinden hesaplanır.',
    'content' => <<<'HTML'
<h2>Basit faiz ile bileşik faiz arasındaki fark</h2>
<p>Basit faizde faiz yalnızca başlangıçtaki anaparaya işler; süre uzasa da her günün faizi aynı tutar üzerinden hesaplanır. Bileşik faizde ise belirli aralıklarla (ayda bir, üç ayda bir veya yılda bir) tahakkuk eden faiz anaparaya eklenir ve sonraki dönemin faizi bu büyümüş tutar üzerinden hesaplanır. Bu eklemeye <strong>kapitalizasyon</strong> denir. Aynı yıllık oranda kapitalizasyon sıklaştıkça vade sonunda elde edilen tutar artar.</p>
<p>Uygulamada vadesi dolduğunda faiziyle birlikte yenilenen mevduat bileşik faiz mantığıyla büyür. Tek vadeli bir mevduatın, gecikmiş bir alacağın veya kısa vadeli bir borcun faizi ise genellikle basit faizle hesaplanır. Kanuni faiz ve temerrüt faizinde faizin faizi yürütülmez (3095 sayılı Kanun md. 3); bu tür alacaklar için değişen yasal oranları dönem dönem uygulayan <a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a> aracını kullanın.</p>

<h2>Formüller</h2>
<table>
<thead><tr><th>Yöntem</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Basit faiz (süre gün)</td><td><code>Faiz = Anapara × Oran × Gün / (100 × 365)</code> veya 360 gün esasıyla <code>/ 36.000</code></td></tr>
<tr><td>Basit faiz (süre ay)</td><td><code>Faiz = Anapara × Oran × Ay / 1.200</code></td></tr>
<tr><td>Bileşik faiz</td><td><code>Vade sonu = Anapara × (1 + Oran / (100 × m))<sup>n</sup></code>; m yıldaki dönem sayısı (aylık 12, üç aylık 4, yıllık 1), n toplam dönem sayısı</td></tr>
<tr><td>Efektif yıllık oran</td><td><code>(1 + Oran / (100 × m))<sup>m</sup> − 1</code></td></tr>
</tbody>
</table>
<p>Süre bileşik faizde tam dönemlere bölünmüyorsa (ör. 100 gün ve aylık kapitalizasyon), araç tam dönemleri bileşik işletir, artan kesirli dönemin faizini son bakiye üzerinden basit faizle ekler ve bunu tabloda "kıst" olarak gösterir.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Basit faiz:</strong> 100.000 TL, yıllık %45 brüt oranla 92 gün değerlendirilsin. 365 gün esasıyla faiz 100.000 × 45 × 92 / 36.500 = <strong>11.342,47 TL</strong> olur. Aynı hesap 360 gün esasıyla yapılırsa 100.000 × 45 × 92 / 36.000 = 11.500,00 TL bulunur; gün esası seçimi sonucu yaklaşık %1,4 değiştirir.</p>
<p><strong>Stopajlı net faiz:</strong> Yukarıdaki brüt faize %17,5 stopaj uygulanırsa kesinti 11.342,47 × 17,5 / 100 = 1.984,93 TL, net faiz 9.357,54 TL ve vade sonunda hesaba geçen tutar 109.357,54 TL olur.</p>
<p><strong>Bileşik faiz:</strong> 100.000 TL, yıllık %45 ile 1 yıl boyunca değerlendirildiğinde kapitalizasyon sıklığına göre sonuçlar şöyledir (stopajsız):</p>
<table>
<thead><tr><th>Kapitalizasyon</th><th>Faiz</th><th>Vade sonu</th><th>Efektif yıllık oran</th></tr></thead>
<tbody>
<tr><td>Yıllık</td><td>45.000,00 TL</td><td>145.000,00 TL</td><td>%45,00</td></tr>
<tr><td>Üç aylık</td><td>53.179,30 TL</td><td>153.179,30 TL</td><td>%53,18</td></tr>
<tr><td>Aylık</td><td>55.545,42 TL</td><td>155.545,42 TL</td><td>%55,55</td></tr>
</tbody>
</table>
<p>Aylık kapitalizasyonda her ay %17,5 stopaj kesilip yalnız net faiz anaparaya eklenirse yıl sonundaki net faiz 44.141,20 TL'ye düşer. Araç bileşik hesapta stopajı her dönemin brüt faizinden keser; dönem tablosunda brüt faiz, stopaj ve net faiz ayrı sütunlarda görünür.</p>

<h2>Mevduat stopajı</h2>
<p>Bankaların mevduat hesaplarına ödediği faizden, Gelir Vergisi Kanunu'nun geçici 67. maddesi uyarınca gelir vergisi tevkifatı (stopaj) yapılır. Oranlar Cumhurbaşkanı Kararı ile belirlenir ve vadeye ve hesabın türüne (TL, döviz, katılım hesabı) göre farklıdır. 10041 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 09.07.2025, sayı 32951) ile Türk lirası cinsinden vadesiz ve 6 aya kadar vadeli hesaplarda %17,5, 1 yıla kadar vadeli hesaplarda %15, 1 yıldan uzun vadeli hesaplarda %10 oranı belirlenmiştir. Bu oranlar 09.07.2025'ten itibaren açılan veya vadesi yenilenen TL hesaplara uygulanır; kararda bir bitiş tarihi yoktur, yeni bir kararla değiştirilene kadar geçerlidir. Döviz tevdiat hesaplarında oran %25'tir (7332 sayılı Cumhurbaşkanı Kararı). 11444 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 20.06.2026, sayı 33286) yalnızca Devlet tahvili, Hazine bonosu ve kamu kira sertifikalarına ilişkin oranların uygulama süresini 31.12.2026'ya uzatmıştır; mevduat oranlarını değiştirmez. Bu araçta varsayılan stopaj oranı yoktur; hesabınıza uygulanan oranı banka dekontundan kontrol ederek girin. Vadeye ve hesap türüne göre stopajı kendiliğinden uygulayan hesap için <a href="/araclar/mevduat-faizi-hesaplama">mevduat faizi hesaplama</a> aracını kullanın (son kontrol: 24.11.2026).</p>
<p>Mevduat faizinden yapılan tevkifat, gerçek kişiler için kural olarak nihai vergidir; bu gelir için ayrıca yıllık beyanname verilmez. Ticari işletmeye kayıtlı mevduatta ise faiz ticari kazanca dahil edilir ve kesilen stopaj beyan edilen vergiden mahsup edilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Bankaların ilan ettiği oran çoğunlukla brüt yıllık orandır. Net getiri, stopaj düşüldükten sonra kalan tutardır.</li>
<li>Bankalar mevduat faizini genellikle 365 gün esasıyla, gün gün hesaplar. Vade gün sayısını banka ekstresindeki değerle girin.</li>
<li>Kredi faizinde ayrıca BSMV ve KKDF gibi yükler bulunur; bu araç yalnızca faiz tutarını hesaplar.</li>
<li>Araç, bankalarda olduğu gibi her faiz tahakkukunda brüt faizi ve stopajı kuruşa yuvarlar. Bu yüzden bileşik faiz sonucu, formülün tek seferde verdiği tutardan birkaç kuruş farklı olabilir (örnekte aylık kapitalizasyonda 55.545,43 yerine 55.545,42 TL).</li>
<li>Vadesi gelmemiş senetlerin dönem sonu değerlemesi için <a href="/araclar/reeskont-hesaplama">reeskont hesaplama</a> aracını kullanın.</li>
</ul>

<p>Farklı tarihlerdeki nakit akışlarını bugüne indirgemek için <a href="/araclar/net-bugunku-deger-hesaplama">net bugünkü değer hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> geçici 67. madde (mevduat faizinde tevkifat) ve bu maddeye dayanan Cumhurbaşkanı kararları (TL mevduat: 10041 sayılı Karar, <a href="https://www.resmigazete.gov.tr/eskiler/2025/07/20250709.htm">RG 09.07.2025/32951</a>; döviz tevdiat: 7332 sayılı Karar; 11444 sayılı Karar, <a href="https://www.resmigazete.gov.tr/eskiler/2026/06/20260620.htm">RG 20.06.2026/33286</a>, yalnız Devlet tahvili, Hazine bonosu ve kamu kira sertifikası); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3095&amp;MevzuatTur=1&amp;MevzuatTertip=5">3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun</a> md. 3 (kanuni ve temerrüt faizinde mürekkep faiz yasağı). Basit ve bileşik faiz formülleri finans matematiğinin genel kurallarıdır.</p>
HTML,
    'faq' => [
        ['q' => 'Basit faiz nasıl hesaplanır?', 'a' => 'Anapara, yıllık oran ve gün sayısı çarpılıp 36.500\'e (365 gün esası) bölünür. 100.000 TL\'nin %45 oranla 92 günlük basit faizi 100.000 × 45 × 92 / 36.500 = 11.342,47 TL\'dir.'],
        ['q' => 'Bileşik faiz basit faizden ne kadar fazla getirir?', 'a' => 'Fark oran, süre ve kapitalizasyon sıklığına bağlıdır. 100.000 TL, %45 yıllık oran ve 1 yıl için basit faiz 45.000 TL iken aylık kapitalizasyonlu bileşik faiz 55.545,42 TL olur; efektif yıllık oran %55,55\'e çıkar.'],
        ['q' => '360 gün esası ile 365 gün esası arasındaki fark nedir?', 'a' => '360 gün esasında yıllık oran 360\'a bölündüğü için günlük faiz yaklaşık %1,4 daha yüksek çıkar. Mevduat ve kredilerde genellikle 365, ticari senet ve reeskont hesaplarında çoğu zaman 360 gün kullanılır.'],
        ['q' => 'Mevduat faizinden ne kadar stopaj kesilir?', 'a' => 'Oran vadeye ve hesap türüne göre Cumhurbaşkanı Kararı ile belirlenir. 10041 sayılı Kararla (RG 09.07.2025) 09.07.2025\'ten itibaren açılan veya vadesi yenilenen TL hesaplarda vadesiz ve 6 aya kadar vadede %17,5, 1 yıla kadar vadede %15, 1 yıldan uzun vadede %10 uygulanır; döviz mevduatında oran %25\'tir. Bu oranların bitiş tarihi yoktur, yeni bir kararla değişene kadar geçerlidir.'],
        ['q' => 'Yasal faiz bu araçla hesaplanabilir mi?', 'a' => 'Sabit bir oran için basit faiz seçeneğiyle hesaplanabilir. Ancak kanuni ve ticari temerrüt faizi oranları dönem içinde değiştiği için oranları tarih aralıklarına bölen yasal faiz hesaplama aracını kullanmanız daha doğru olur; bu faizlerde faizin faizi yürütülmez.'],
        ['q' => 'Bileşik faiz formülü nedir?', 'a' => 'Vade sonu tutar = Anapara × (1 + r / n)^(n × t); r yıllık faiz oranı, n yıl içindeki faiz dönemi sayısı, t yıl sayısıdır. Faiz tutarı, vade sonu tutardan anaparanın çıkarılmasıyla bulunur.'],
    ],
];
