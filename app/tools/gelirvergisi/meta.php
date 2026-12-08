<?php
declare(strict_types=1);

return [
    'slug' => 'gelir-vergisi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Gelir vergisi, yıllık matraha artan oranlı tarife uygulanarak bulunur: matrah dilimlere bölünür ve her dilim kendi oranıyla vergilenir. Hesap 2026 tarifesiyle yapılır, gelir türü ayrıca seçilir.',
    'content' => <<<'HTML'
<h2>Gelir vergisi nasıl hesaplanır?</h2>
<p>Gelir vergisi, yıllık vergi matrahına Gelir Vergisi Kanunu'nun 103. maddesindeki artan oranlı tarife uygulanarak hesaplanır. Artan oranlı tarifede matrahın tamamına tek bir oran uygulanmaz; matrah dilimlere bölünür ve her dilime kendi oranı uygulanır. Bu nedenle bir üst dilime geçmek, yalnızca o dilimi aşan kısmın daha yüksek oranla vergilenmesi anlamına gelir.</p>
<ol>
<li>Gelirin türüne göre tarife seçilir: yalnızca ücret geliri için ücret tarifesi, ücret dışı gelirler (serbest meslek, ticari kazanç, kira, değer artışı vb.) için genel tarife.</li>
<li>Yıllık vergi matrahı belirlenir. Matrah; brüt gelirden giderler, indirimler ve istisnalar düşüldükten sonra kalan tutardır.</li>
<li>Matrah dilimlere ayrılır ve her dilimdeki tutar o dilimin oranıyla çarpılır.</li>
<li>Dilim vergileri toplanarak hesaplanan gelir vergisi bulunur.</li>
</ol>

<h2>Formül</h2>
<p><code>Gelir vergisi = Σ (dilimdeki tutar × dilim oranı)</code></p>
<p><code>Efektif oran = Gelir vergisi / Matrah × 100</code></p>
<p>2026 yılında ücret ve ücret dışı tarifeler ilk iki dilimde aynıdır (190.000 TL'ye kadar %15, 400.000 TL'ye kadar %20). Fark üçüncü dilimdedir: %27 oranı ücretlerde 1.500.000 TL'ye, ücret dışı gelirlerde 1.000.000 TL'ye kadar uygulanır. 5.300.000 TL'yi aşan kısım her iki tarifede %40 ile vergilenir.</p>

<h2>Örnek hesaplama</h2>
<p>Yıllık vergi matrahı 1.200.000 TL olan iki mükellefi karşılaştıralım: biri yalnızca ücret geliri elde ediyor, diğeri serbest meslek kazancı beyan ediyor.</p>
<table>
<thead><tr><th>Dilim</th><th>Ücret tarifesi</th><th>Ücret dışı tarife</th></tr></thead>
<tbody>
<tr><td>İlk 190.000 TL × %15</td><td>28.500,00 TL</td><td>28.500,00 TL</td></tr>
<tr><td>Sonraki 210.000 TL × %20</td><td>42.000,00 TL</td><td>42.000,00 TL</td></tr>
<tr><td>%27 dilimi</td><td>800.000 TL × %27 = 216.000,00 TL</td><td>600.000 TL × %27 = 162.000,00 TL</td></tr>
<tr><td>%35 dilimi</td><td>—</td><td>200.000 TL × %35 = 70.000,00 TL</td></tr>
<tr><td><strong>Toplam vergi</strong></td><td><strong>286.500,00 TL</strong></td><td><strong>302.500,00 TL</strong></td></tr>
<tr><td>Efektif oran</td><td>%23,88</td><td>%25,21</td></tr>
</tbody>
</table>
<p>Aynı matrahta ücret dışı gelir beyan eden mükellef, üçüncü dilimin daha erken bitmesi nedeniyle 16.000 TL daha fazla vergi öder. Her iki mükellefin marjinal oranı farklıdır: ücretlide %27, ücret dışında %35.</p>

<h2>Ek gelirin vergisi: marjinal oranla hesap</h2>
<p>Yıl içinde ek bir iş, kira ya da danışmanlık geliri planlanıyorsa, bu gelirin ne kadar vergi doğuracağını bulmak için toplam vergiyi baştan hesaplamak gerekmez. Ek tutar, mevcut matrahın bulunduğu dilimin oranıyla vergilenir; dilim sınırı aşılıyorsa aşan kısım bir üst oranla hesaplanır.</p>
<p>Örnekteki serbest meslek erbabının matrahı 100.000 TL artarak 1.300.000 TL'ye çıksın. Matrah zaten %35 dilimindedir ve 5.300.000 TL sınırına uzaktır; ek vergi 100.000 × %35 = 35.000 TL olur. Toplam vergi 302.500 TL'den 337.500 TL'ye yükselir, efektif oran %25,21'den %25,96'ya çıkar. Ek gelirin yaklaşık üçte biri vergiye giderken toplam gelirin dörtte birinden biraz fazlası vergiye gider; marjinal ve efektif oran arasındaki fark budur.</p>

<h2>Hesaplanan vergiden ödenecek vergiye</h2>
<p>Aracın verdiği tutar <strong>hesaplanan</strong> gelir vergisidir. Beyannamede ödenecek tutar, yıl içinde peşin ödenmiş vergiler düşüldükten sonra bulunur. Serbest meslek erbabı örneğinde müşterilerin kestiği stopaj toplamı 180.000 TL, yıl içinde ödenen geçici vergi 70.000 TL olsun:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Hesaplanan gelir vergisi (1.200.000 TL, ücret dışı)</td><td>302.500,00 TL</td></tr>
<tr><td>Mahsup edilecek stopaj</td><td>−180.000,00 TL</td></tr>
<tr><td>Mahsup edilecek geçici vergi</td><td>−70.000,00 TL</td></tr>
<tr><td><strong>Ödenecek gelir vergisi</strong></td><td><strong>52.500,00 TL</strong></td></tr>
</tbody>
</table>
<p>Mahsup edilecek tutarlar hesaplanan vergiyi aşarsa fark ödenmez; mükellefin talebine göre iade edilir ya da diğer vergi borçlarına mahsup edilir. Serbest meslek makbuzlarındaki stopajı ayrıştırmak için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">Serbest Meslek Makbuzu Hesaplama</a>, işyeri kirasındaki stopaj için <a href="/araclar/kira-stopaji-hesaplama">Kira Stopajı Hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Araç yıllık matrah üzerinden çalışır. Aylık bordroda gelir vergisi kümülatif matrahla hesaplanır ve asgari ücrete isabet eden vergi istisna edilir; bunun için <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracını kullanın.</li>
<li>Matrahınızın hangi dilime düştüğünü ve dilim başı birikimli vergiyi tablo hâlinde görmek için <a href="/araclar/gelir-vergisi-dilimleri">Gelir Vergisi Dilimleri</a> sayfasına, sonraki yılın tarifesi için <a href="/oranlar/gelir-vergisi-dilimleri">gelir vergisi dilimleri oran sayfasına</a> bakabilirsiniz.</li>
<li>Ücret tarifesi, yalnızca ücret gelirinin vergilendirilmesinde kullanılır. Beyannamede ücret dışı gelirler de varsa genel tarife esas alınır.</li>
<li>Hesaplanan vergiden yıl içinde kesilen stopajlar ve ödenen geçici vergiler mahsup edilir; ödenecek vergi bu mahsuptan sonra kalan tutardır.</li>
<li>Beyan sırası şöyledir: önce yıl içindeki tüm beyana tabi gelirler toplanır, indirimler (bağış, sağlık, eğitim harcamaları, sigorta primleri vb.) düşülerek matrah bulunur. Bu araçla matrahın vergisi hesaplanır. Ardından kaynakta kesilen vergiler ve geçici vergiler düşülür. Mahsup sonrası kalan tutar ödenir, fazla kesilen tutar ise iade veya mahsup yoluyla geri alınır.</li>
<li>Efektif oran, matrahın ne kadarının vergiye gittiğini gösterir; marjinal oran ise ek bir liralık gelirin hangi oranla vergileneceğini gösterir.</li>
<li>Beyanname üzerinden ayrıca damga vergisi hesaplanır; bu araca dahil değildir.</li>
</ul>

<p>Birden fazla işverenden ücret alanların beyan zorunluluğu için <a href="/araclar/ucret-geliri-beyan-kontrolu">ücret geliri beyan kontrolü</a> aracına bakın.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 103 (tarife) ve md. 104 (tarifenin yıllık güncellenmesi); 2026 tarifesi 31.12.2025 tarihli Resmî Gazete'de yayımlanan 332 Seri No.lu Gelir Vergisi Genel Tebliği ile belirlenmiştir. Tarife her yıl yayımlanan Gelir Vergisi Genel Tebliği ile güncellenir.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında gelir vergisi dilimleri nedir?', 'a' => 'Ücret gelirlerinde: 190.000 TL\'ye kadar %15, 400.000 TL\'ye kadar %20, 1.500.000 TL\'ye kadar %27, 5.300.000 TL\'ye kadar %35, aşan kısım %40. Ücret dışı gelirlerde %27 dilimi 1.000.000 TL\'de biter.'],
        ['q' => 'Üst dilime geçince tüm gelirim yüksek oranla mı vergilenir?', 'a' => 'Hayır. Yalnızca dilim sınırını aşan kısım yüksek oranla vergilenir. Örneğin 400.001 TL matrahta yalnızca 1 TL %27 ile vergilenir.'],
        ['q' => 'Efektif vergi oranı ile marjinal oran arasındaki fark nedir?', 'a' => 'Efektif oran toplam verginin matraha oranıdır (1.200.000 TL ücrette %23,88). Marjinal oran ise son dilimin oranıdır ve ek gelirin hangi oranla vergileneceğini gösterir (aynı örnekte %27).'],
        ['q' => 'Ek 100.000 TL gelir ne kadar vergi doğurur?', 'a' => 'Ek gelir, mevcut matrahın bulunduğu dilimin oranıyla vergilenir. 1.200.000 TL ücret dışı matrahı olan bir mükellefte ek 100.000 TL için vergi %35 oranıyla 35.000 TL\'dir; toplam vergi 337.500 TL olur.'],
        ['q' => 'Hesaplanan vergi ile ödenecek vergi neden farklı?', 'a' => 'Hesaplanan vergiden yıl içinde kaynakta kesilen stopajlar ve ödenen geçici vergiler düşülür. Örneğin 302.500 TL hesaplanan vergiden 180.000 TL stopaj ve 70.000 TL geçici vergi mahsup edilirse ödenecek tutar 52.500 TL\'dir.'],
        ['q' => 'Hangi tarifeyi seçmeliyim?', 'a' => 'Yalnızca ücret gelirinizin vergisini hesaplıyorsanız ücret tarifesini; serbest meslek, ticari kazanç, kira veya değer artışı gibi gelirleriniz için ücret dışı tarifeyi seçin.'],
        ['q' => 'Yıllık gelir vergisi beyannamesi ne zaman verilir?', 'a' => 'GVK md. 92\'ye göre yıllık beyanname gelirin elde edildiği yılı izleyen Mart ayının 1–25\'i arasında verilir; Gelir İdaresi Başkanlığı uygulamada süreyi Mart ayı sonuna kadar duyurmaktadır (2025 gelirleri için 1–31 Mart 2026). Vergi Mart ve Temmuz aylarında iki eşit taksitte ödenir (GVK md. 117).'],
    ],
];
