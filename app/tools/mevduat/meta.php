<?php
declare(strict_types=1);

return [
    'slug' => 'mevduat-faizi-hesaplama',
    'name' => 'Mevduat Faizi Hesaplama',
    'menu_label' => 'Mevduat Faizi',
    'short_desc' => 'Vadeli mevduatın brüt faizinden vadeye göre stopajı keser; net faizi, vade sonu tutarını ve yıllık net getiriyi verir.',
    'category' => 'faiz-ve-gecikme',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Bankalar vadeli mevduat faizini basit faizle, ilan ettikleri yıllık brüt oran üzerinden hesaplar; vade sonunda bu faizden hesap türüne ve vadeye göre stopaj kesilir.',
    'content' => <<<'HTML'
<h2>Mevduat faizi nasıl hesaplanır?</h2>
<p>Bankalar vadeli mevduatın faizini basit faizle ve 365 gün esasıyla hesaplar. İlan edilen oran yıllık brüt orandır; vade sonunda bu faizden gelir vergisi tevkifatı (stopaj) kesilir ve kalan net faiz anaparaya eklenir.</p>
<ol>
<li><code>Brüt faiz = Anapara × Yıllık oran × Gün / 36.500</code></li>
<li><code>Stopaj = Brüt faiz × Stopaj oranı / 100</code></li>
<li><code>Net faiz = Brüt faiz − Stopaj</code>; <code>Vade sonu tutarı = Anapara + Net faiz</code></li>
</ol>
<p>Araç ayrıca iki karşılaştırma oranı verir. <strong>Yıllık net getiri (basit)</strong>, net faizin bir yıla oranlanmış halidir: <code>Net faiz / Anapara × 36.500 / Gün</code>. <strong>Vade yenilenirse yıllık getiri</strong> ise mevduatın yıl boyunca aynı oran ve vadeyle, faiziyle birlikte yenilendiği varsayımıyla hesaplanan bileşik getiridir: <code>(1 + Net faiz / Anapara)<sup>365 / Gün</sup> − 1</code>.</p>

<h2>Mevduat stopaj oranları</h2>
<p>Mevduat faizinden yapılacak tevkifat Gelir Vergisi Kanunu'nun geçici 67. maddesine dayanır; oranlar 2006/10731 sayılı Bakanlar Kurulu Kararı ve onu değiştiren Cumhurbaşkanı kararlarıyla belirlenir. 10041 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 09.07.2025, sayı 32951) ile Türk lirası cinsinden hesaplarda oranlar artırılmıştır. 10041 sayılı Karar, Bakanlar Kurulu Kararının kalıcı hükmünü (md. 1/d) değiştirmiştir; geçmişteki indirimli oranlardan farklı olarak bir bitiş tarihi yoktur. 11444 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 20.06.2026, sayı 33286) ise yalnızca Devlet tahvili, Hazine bonosu ve kamu kira sertifikalarına ilişkin geçici 4. maddedeki süreyi 31.12.2026'ya uzatmıştır; mevduat oranlarını kapsamaz. Buna göre 09.07.2025 tarihinden itibaren açılan veya vadesi yenilenen hesaplarda uygulanan oranlar şunlardır (son kontrol: 23.11.2026; yeni bir Cumhurbaşkanı Kararı çıkana kadar geçerlidir):</p>
<table>
<thead><tr><th>Hesap türü ve vade</th><th>Stopaj oranı</th></tr></thead>
<tbody>
<tr><td>TL mevduat, katılma hesabı ve kur korumalı hesap: vadesiz, ihbarlı ve 6 aya kadar vadeli</td><td>%17,5</td></tr>
<tr><td>TL: 6 aydan uzun, 1 yıla kadar vadeli</td><td>%15</td></tr>
<tr><td>TL: 1 yıldan uzun vadeli</td><td>%10</td></tr>
<tr><td>Döviz tevdiat hesapları (28.06.2023'ten itibaren açılan veya yenilenen, tüm vadeler)</td><td>%25</td></tr>
</tbody>
</table>
<p>Oran, hesabın açıldığı veya vadesinin yenilendiği tarihte yürürlükte olan karara göre belirlenir ve vade boyunca değişmez. Araç vadeyi gün olarak aldığı için dilimi gün sayısına göre seçer: 182 güne kadar "6 aya kadar", 365 güne kadar "1 yıla kadar", daha uzunsa "1 yıldan uzun". Ay olarak açılan hesaplarda banka dilimi takvim ayına göre belirler; sınırdaki vadelerde dilimi "Stopaj ayarları" bölümünden seçebilir veya bankanın uyguladığı oranı elle girebilirsiniz.</p>

<h2>Örnek hesaplama</h2>
<p><strong>32 günlük TL mevduat:</strong> 500.000 TL, yıllık %40 brüt oranla 32 gün vadeye yatırılsın.</p>
<ul>
<li>Brüt faiz: 500.000 × 40 × 32 / 36.500 = <strong>17.534,25 TL</strong></li>
<li>Stopaj (%17,5, vade 6 aya kadar): 17.534,25 × 17,5 / 100 = 3.068,49 TL</li>
<li>Net faiz: 17.534,25 − 3.068,49 = <strong>14.465,76 TL</strong>; vade sonu tutarı 514.465,76 TL</li>
<li>Yıllık net getiri (basit): 14.465,76 / 500.000 × 36.500 / 32 = %33; aynı koşullarla bir yıl boyunca yenilenirse yaklaşık %38,45</li>
</ul>
<p><strong>Uzun vadeler:</strong> Aynı tutar %36 oranla 365 gün vadeye yatırılırsa brüt faiz 180.000 TL, stopaj (%15) 27.000 TL, net faiz 153.000 TL olur. %30 oranla 400 günlük vadede brüt faiz 164.383,56 TL, stopaj (%10) 16.438,36 TL, net faiz 147.945,20 TL'dir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Stopaj gerçek kişiler için nihai vergidir; mevduat faizi için ayrıca beyanname verilmez. Ticari işletmeye kayıtlı mevduatta faiz ticari kazanca girer, kesilen stopaj beyan edilen vergiden mahsup edilir.</li>
<li>Vadesiz hesaplarda faiz genellikle çok düşüktür veya hiç ödenmez; stopaj oranı vadesiz hesaplarda da 6 aya kadar vadeli hesaplarla aynıdır.</li>
<li>Bankaların ilan ettiği "net getiri" veya "hesaba geçecek tutar" bilgisi kuruş düzeyinde farklı çıkabilir; bazı bankalar faizi farklı yuvarlar veya hafta sonuna denk gelen vadeyi uzatır.</li>
<li>Kesirli dönem, kapitalizasyon sıklığı veya stopajsız bileşik faiz senaryoları için <a href="/araclar/faiz-hesaplama">basit ve bileşik faiz hesaplama</a> aracını kullanın.</li>
<li>Repo, hazine bonosu, tahvil ve yatırım fonu getirisinin stopajı mevduattan farklı oranlara tabidir; bunlar için <a href="/araclar/menkul-kiymet-getiri-hesaplama">menkul kıymet getirisi ve stopaj hesaplama</a> aracını kullanın.</li>
<li>Oranlar Cumhurbaşkanı Kararı ile sık değiştirilir. Hesabınızı açmadan önce bankanın dekontundaki stopaj oranını kontrol edin; farklıysa oranı elle girin.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> geçici 67. madde; 2006/10731 sayılı Bakanlar Kurulu Kararı eki Karar md. 1 (d) bendi; döviz tevdiat hesapları için 7332 sayılı Cumhurbaşkanı Kararı (27.06.2023, vade ayrımı olmaksızın %25); 10041 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/07/20250709.htm">RG 09.07.2025/32951</a>) — TL mevduat ve katılma hesaplarında 6 aya kadar vadede %15'ten %17,5'e, 1 yıla kadar vadede %12'den %15'e artış; 1 yıldan uzun vadede %10 değişmedi. 11444 sayılı Karar (<a href="https://www.resmigazete.gov.tr/eskiler/2026/06/20260620.htm">RG 20.06.2026/33286</a>) yalnızca 1.7.2026'dan itibaren iktisap edilen Devlet tahvili, Hazine bonosu ve kamu kira sertifikası gelirlerine ilişkin süreyi uzatmış, mevduat oranlarını değiştirmemiştir.</p>
HTML,
    'faq' => [
        ['q' => 'Mevduat faizinden ne kadar stopaj kesilir?', 'a' => '09.07.2025 tarihinden itibaren açılan veya vadesi yenilenen TL hesaplarda vadesiz ve 6 aya kadar vadede %17,5, 1 yıla kadar vadede %15, 1 yıldan uzun vadede %10 kesilir. Döviz mevduatında oran tüm vadelerde %25\'tir. Bu oranlar süreli değildir; yeni bir Cumhurbaşkanı Kararıyla değişene kadar uygulanır.'],
        ['q' => '500.000 TL\'nin 32 günlük net faizi ne kadar?', 'a' => 'Yıllık %40 brüt oranla brüt faiz 500.000 × 40 × 32 / 36.500 = 17.534,25 TL\'dir. %17,5 stopaj (3.068,49 TL) düşülünce net faiz 14.465,76 TL, vade sonu tutarı 514.465,76 TL olur.'],
        ['q' => 'Mevduat faizi için beyanname verilir mi?', 'a' => 'Gerçek kişilerin bankadan elde ettiği mevduat faizinde stopaj nihai vergidir; tutarı ne olursa olsun ayrıca yıllık beyanname verilmez. Faiz ticari işletmeye dahil bir hesaptan elde ediliyorsa ticari kazanca eklenir.'],
        ['q' => 'Kur korumalı mevduatta stopaj var mı?', 'a' => '10041 sayılı Kararla değişen oranlar TL mevduat ve katılma hesaplarıyla birlikte kur korumalı hesapları da kapsar. Bu nedenle araçta kur korumalı hesaplar için TL seçeneği kullanılır.'],
        ['q' => 'Vade dilimi nasıl belirleniyor?', 'a' => 'Araç gün sayısına bakar: 182 güne kadar "6 aya kadar", 183–365 gün "1 yıla kadar", 366 gün ve üstü "1 yıldan uzun". Hesap ay olarak açıldıysa banka dilimi takvim ayına göre belirleyebilir; sınırdaki vadelerde dilimi elle seçebilirsiniz.'],
        ['q' => 'Brüt mevduat faizi nasıl hesaplanır?', 'a' => 'TL mevduatta brüt faiz = anapara × yıllık faiz oranı × gün sayısı / 36.500 formülüyle bulunur; net getiri için brüt faizden vade ve hesap türüne göre stopaj düşülür.'],
    ],
    'settings' => [
        ['mevduat_stopaj_tl_6ay', '17.5', 'Mevduat stopajı – TL vadesiz ve 6 aya kadar vadeli (%, GVK geç. 67, 10041 s. CK)', 85],
        ['mevduat_stopaj_tl_1yil', '15', 'Mevduat stopajı – TL 1 yıla kadar vadeli (%, 10041 s. CK)', 85],
        ['mevduat_stopaj_tl_uzun', '10', 'Mevduat stopajı – TL 1 yıldan uzun vadeli (%)', 85],
        ['mevduat_stopaj_doviz', '25', 'Mevduat stopajı – döviz tevdiat hesapları, tüm vadeler (%)', 85],
    ],
];
