<?php
declare(strict_types=1);

return [
    'slug' => 'tevkifat-kodu-bul',
    'name' => 'KDV Tevkifat Kodu Bulma',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'search',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Tevkifatlı satışta e-faturaya işlemin tevkifat kapsamını gösteren üç haneli bir kod yazılır ve oranı bu kod belirler; işin, hizmetin ya da malın adıyla aranınca kod, oran ve KDV Genel Uygulama Tebliği\'ndeki bölüm listelenir.',
    'content' => <<<'HTML'
<h2>Tevkifat kodu nedir, nerede kullanılır?</h2>
<p>Tevkifatlı bir satışta e-fatura ya da e-arşiv fatura düzenlenirken fatura tipi "TEVKİFAT" seçilir ve faturaya işlemin hangi tevkifat kapsamına girdiğini gösteren üç haneli bir kod yazılır. Kodlar Gelir İdaresi Başkanlığı'nın UBL-TR kod listesinde yer alır ve her biri KDV Genel Uygulama Tebliği'nin (KDV GUT) bir bölümüne karşılık gelir. Kod, tevkifat oranını da belirler: örneğin <strong>612 Temizlik Hizmeti</strong> seçildiğinde hesaplanan KDV'nin 9/10'u alıcı tarafından tevkif edilir.</p>
<p>Yanlış kod seçmek tevkif edilecek KDV'yi, satıcıya ödenecek tutarı ve iki tarafın KDV beyannamesini birlikte bozar. Bu araç kod listesini iş türüne göre aramanızı ve sonucu doğrudan <a href="/araclar/kdv-tevkifat-hesaplama">KDV tevkifatı hesaplama</a> aracına taşımanızı sağlar.</p>

<h2>Kodlar nasıl okunur?</h2>
<ul>
<li><strong>6xx kodları (601–627):</strong> Kısmi tevkifat. KDV GUT I/C-2.1.3.2 bölümündeki hizmetler (yapım işleri, danışmanlık, bakım-onarım, yemek, işgücü, güvenlik, temizlik, taşımacılık, baskı, reklam vb.) ve I/C-2.1.3.3 bölümündeki teslimler (külçe metal, hurda, hammadde, pamuk-yün, orman ürünleri, demir-çelik vb.).</li>
<li><strong>8xx kodları (801–825):</strong> Aynı iş türlerinin tam (10/10) tevkifatlı karşılıkları; isteğe bağlı tam tevkifatta kullanılır (KDV GUT I/C-2.1.2.5). Bu uygulama için alıcı ile satıcı arasında yazılı sözleşme yapılır, sözleşme en az 1 yıl süreyle uygulanır ve süre dolmadan vazgeçilemez; alıcı durumu kendi vergi dairesine bildirir. I/C-2.1.3.2.13 (kamuya verilen diğer hizmetler) ve I/C-2.1.3.3.7 (DMO'ya diğer teslimler) bu uygulamanın kapsamı dışındadır; 31.10.2024'ten itibaren I/C-2.1.3.2.2 (etüt, plan-proje, danışmanlık, denetim) de kapsam dışıdır. Bu yüzden 616 ve 626'nın 8xx karşılığı yoktur; 802 yalnız 31.10.2024 öncesi işlemler için listede tutulur.</li>
<li><strong>Oran:</strong> Hesaplanan KDV'nin kaçta kaçının alıcı tarafından beyan edileceğini gösterir. KDV %20 iken 4/10 tevkifat, matrahın %8'ine karşılık gelir.</li>
</ul>
<p>Önceki listelerde yer alan <strong>650 (Diğerleri)</strong> kodu, 25.11.2021 tarihli UBL-TR kod listesi güncellemesiyle listeden çıkarılmıştır; bu yüzden aramada görünmez.</p>

<h2>Sık aranan kodlar</h2>
<table>
<thead><tr><th>Kod</th><th>İş türü</th><th>Oran</th><th>KDV GUT</th></tr></thead>
<tbody>
<tr><td>601</td><td>Yapım işleri ve birlikte verilen mühendislik-mimarlık hizmetleri</td><td>4/10</td><td>I/C-2.1.3.2.1</td></tr>
<tr><td>602</td><td>Etüt, plan-proje, danışmanlık, denetim</td><td>9/10</td><td>I/C-2.1.3.2.2</td></tr>
<tr><td>603</td><td>Makine, teçhizat, demirbaş ve taşıt bakım-onarımı</td><td>7/10</td><td>I/C-2.1.3.2.3</td></tr>
<tr><td>604</td><td>Yemek servis hizmeti</td><td>5/10</td><td>I/C-2.1.3.2.4</td></tr>
<tr><td>606 / 607</td><td>İşgücü temini / özel güvenlik</td><td>9/10</td><td>I/C-2.1.3.2.5</td></tr>
<tr><td>612</td><td>Temizlik hizmeti</td><td>9/10</td><td>I/C-2.1.3.2.10</td></tr>
<tr><td>614</td><td>Servis taşımacılığı</td><td>5/10</td><td>I/C-2.1.3.2.11</td></tr>
<tr><td>624</td><td>Yük taşımacılığı</td><td>2/10</td><td>I/C-2.1.3.2.11</td></tr>
<tr><td>625</td><td>Ticari reklam hizmetleri</td><td>3/10</td><td>I/C-2.1.3.2.15</td></tr>
<tr><td>627</td><td>Demir-çelik ürünlerinin teslimi</td><td>5/10</td><td>I/C-2.1.3.3.8</td></tr>
</tbody>
</table>

<h2>Örnek</h2>
<p>Bir anonim şirket, ofis temizliği için aylık 50.000 TL + KDV bedelle temizlik firmasıyla anlaşıyor. Arama kutusuna "temizlik" yazıldığında <strong>612 – Temizlik Hizmeti, 9/10, KDV GUT I/C-2.1.3.2.10</strong> çıkar. Hesap şöyledir:</p>
<ul>
<li>Hesaplanan KDV: 50.000 × %20 = 10.000 TL</li>
<li>Alıcının tevkif edeceği KDV: 10.000 × 9/10 = 9.000 TL (2 No.lu KDV Beyannamesi ile alıcı öder)</li>
<li>Satıcının tahsil edeceği KDV: 1.000 TL; alıcının satıcıya ödeyeceği toplam 51.000 TL</li>
</ul>
<p>"Bu kodla hesapla" bağlantısı, seçtiğiniz kodu KDV tevkifatı hesaplama aracına ön seçili olarak aktarır; tutarı girmeniz yeterlidir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kısmi tevkifatı her alıcı yapmaz. Tevkifat yapacak alıcılar KDV GUT I/C-2.1.3.1 bölümünde sayılır: KDV mükellefleri ile kamu idareleri, bankalar, belirli büyüklüğü aşan işletmeler gibi "belirlenmiş alıcılar". Bazı iş türlerinde (ör. temizlik, yemek, bakım-onarım) yalnız belirlenmiş alıcılar tevkifat yapar.</li>
<li>Kısmi tevkifatta işlemin KDV dahil tutarı VUK 232. maddedeki fatura düzenleme sınırını (güncel tutar araçta gösterilir) aşmıyorsa tevkifat uygulanmaz; bedel tevkifattan kaçınmak için parçalara bölünemez.</li>
<li>Bir iş birden çok tanıma uyuyor gibi görünüyorsa tebliğdeki kapsam açıklamasına bakın. Örneğin güvenlik sistemi kurulumu güvenlik hizmeti değil, yapım işi niteliği taşıyorsa 601 kapsamındadır.</li>
<li>Yurt dışından alınan hizmetlerde KDV Kanunu md. 9/1 uyarınca yapılan sorumlu sıfatıyla beyan, yurt içi faturalardaki tevkifat kodlarıyla karıştırılmamalıdır; bu durumda satıcı Türkiye'de fatura düzenlemez, KDV'yi alıcı kendisi hesaplayıp beyan eder.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 9; KDV Genel Uygulama Tebliği I/C-2.1.2.5 (isteğe bağlı tam tevkifat) ve I/C-2.1.3 (kısmi tevkifat); 35 Seri No.lu KDV GUT'ta Değişiklik Yapılmasına Dair Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2021/02/20210216.htm">Resmî Gazete 16.02.2021, 31397</a>); 52 Seri No.lu KDV GUT'ta Değişiklik Yapılmasına Dair Tebliğ md. 2 (<a href="https://www.resmigazete.gov.tr/eskiler/2024/10/20241031.htm">Resmî Gazete 31.10.2024, 32708</a>); GİB UBL-TR Kod Listeleri V1.43 (yürürlük 14.09.2026; 6xx ve 8xx tevkifat kodlarında değişiklik yoktur). Son kontrol tarihi: 24.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Temizlik hizmetinin tevkifat kodu nedir?', 'a' => '612 – Temizlik Hizmeti, oranı 9/10, KDV GUT I/C-2.1.3.2.10. Çevre ve bahçe bakımı aynı bölümde 613 koduyla, yine 9/10 oranında yer alır.'],
        ['q' => 'Nakliye faturasında hangi tevkifat kodu kullanılır?', 'a' => 'Karayoluyla yük taşımacılığında 624 – Yük Taşımacılığı Hizmeti, 2/10. Personel veya öğrenci servis taşımacılığı ise 614 koduyla 5/10 oranındadır.'],
        ['q' => '601 ile 801 arasındaki fark nedir?', 'a' => 'İkisi de yapım işlerine aittir. 601 kısmi tevkifattır (KDV\'nin 4/10\'u), 801 ise aynı işte isteğe bağlı tam tevkifat uygulandığında, yani KDV\'nin tamamı (10/10) alıcı tarafından tevkif edildiğinde kullanılır. İsteğe bağlı tam tevkifat için taraflar en az 1 yıllık yazılı sözleşme yapar, süre dolmadan vazgeçilemez ve alıcı durumu vergi dairesine bildirir (KDV GUT I/C-2.1.2.5).'],
        ['q' => '802 kodu hâlâ kullanılabilir mi?', 'a' => 'Hayır, 31.10.2024\'ten itibaren etüt, plan-proje, danışmanlık ve denetim hizmetlerinde isteğe bağlı tam tevkifat uygulanamaz (52 Seri No.lu KDV GUT Değişiklik Tebliği md. 2, RG 31.10.2024/32708). Bu hizmetlerde 602 koduyla 9/10 kısmi tevkifat uygulanır; 802 yalnız bu tarihten önceki işlemler için listede tutulur.'],
        ['q' => '650 kodu neden listede yok?', 'a' => '650 (Diğerleri) kodu 25.11.2021 tarihli UBL-TR kod listesi güncellemesiyle kaldırılmıştır. Tevkifat yalnızca tebliğde sayılan işlemlerde ve o işleme ait kodla uygulanır.'],
        ['q' => 'Tevkifat oranı KDV oranıyla aynı şey mi?', 'a' => 'Hayır. KDV oranı (%1, %10, %20) matraha uygulanır; tevkifat oranı (ör. 9/10) hesaplanan KDV\'nin alıcıca tevkif edilecek kısmıdır. 50.000 TL temizlik hizmetinde KDV 10.000 TL, tevkif edilen KDV 9.000 TL\'dir.'],
    ],
];
