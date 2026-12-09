<?php
declare(strict_types=1);

return [
    'slug' => 'kdv-tevkifat-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'KDV tevkifatında satıcı faturada KDV\'nin tamamını gösterir ama tevkif edilen kısmı tahsil etmez; o kısmı alıcı beyan edip öder, satıcıya matrahla birlikte yalnız kalan KDV ödenir.',
    'content' => <<<'HTML'
<h2>KDV tevkifatı nasıl hesaplanır?</h2>
<p>KDV tevkifatı, faturada hesaplanan katma değer vergisinin bir kısmının ya da tamamının satıcı yerine alıcı tarafından vergi dairesine ödenmesidir. Satıcı faturada KDV'nin tamamını gösterir, ancak tevkif edilen kısmı tahsil etmez. Alıcı bu kısmı kendi adına 2 No.lu KDV Beyannamesi ile beyan eder ve öder. Hesap şu sırayla yapılır:</p>
<ol>
<li>İşlemin matrahı (KDV hariç bedel) belirlenir. Tutar KDV dahil biliniyorsa önce KDV ayrıştırılır.</li>
<li>Matraha işlemin KDV oranı (%1, %10 veya %20) uygulanarak hesaplanan KDV bulunur.</li>
<li>İş türüne göre tevkifat oranı (örneğin temizlik hizmetinde 9/10) seçilir ve hesaplanan KDV bu oranla çarpılır.</li>
<li>Hesaplanan KDV'den tevkif edilen kısım düşülerek satıcının tahsil edeceği KDV bulunur.</li>
<li>Fatura toplamından tevkif edilen KDV düşülerek alıcının satıcıya ödeyeceği tutar bulunur.</li>
</ol>

<h2>Satıcıya ödenecek tutar formülü</h2>
<ul>
<li><code>Hesaplanan KDV = Matrah × KDV oranı</code></li>
<li><code>Tevkif edilen KDV = Hesaplanan KDV × Tevkifat oranı (ör. 9/10)</code></li>
<li><code>Satıcının tahsil edeceği KDV = Hesaplanan KDV − Tevkif edilen KDV</code></li>
<li><code>Fatura toplamı = Matrah + Hesaplanan KDV</code></li>
<li><code>Satıcıya ödenecek = Fatura toplamı − Tevkif edilen KDV</code></li>
</ul>
<p>KDV dahil girişte matrah <code>Tutar / (1 + KDV oranı)</code> ile bulunur. Araç her tutarı kuruşa yuvarlar; toplamlar yuvarlanmış tutarlardan oluşur.</p>

<h2>Tevkifatlı fatura örneği: 9/10 temizlik ve 2/10 yük taşımacılığı</h2>
<p>Bir şirket, aylık temizlik hizmeti için 50.000 TL + KDV tutarında fatura alıyor. Temizlik hizmetinde tevkifat oranı 9/10, KDV oranı %20'dir (kod 612).</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Matrah</td><td>50.000,00 TL</td></tr>
<tr><td>Hesaplanan KDV (%20)</td><td>10.000,00 TL</td></tr>
<tr><td>Tevkif edilen KDV (9/10)</td><td>9.000,00 TL</td></tr>
<tr><td>Satıcının tahsil edeceği KDV</td><td>1.000,00 TL</td></tr>
<tr><td>Fatura toplamı</td><td>60.000,00 TL</td></tr>
<tr><td>Alıcının satıcıya ödeyeceği</td><td>51.000,00 TL</td></tr>
</tbody>
</table>
<p>Alıcı 9.000 TL'yi 2 No.lu KDV Beyannamesi ile öder; aynı tutarı genel şartlar sağlanıyorsa 1 No.lu beyannamede indirim konusu yapabilir. Satıcı ise 1.000 TL'yi kendi beyannamesinde hesaplanan KDV olarak gösterir.</p>
<p>İkinci örnek: 8.000 TL + %20 KDV tutarında yük taşımacılığı hizmeti (kod 624, 2/10). KDV dahil tutar 9.600 TL olduğundan alt sınırın altında kalır; kısmi tevkifat uygulanmaz ve satıcıya 9.600 TL ödenir.</p>

<h2>2026 KDV tevkifat oranları</h2>
<p>Sık karşılaşılan iş türleri ve oranları şöyledir: yapım işleri 4/10; etüt, plan-proje, danışmanlık ve denetim 9/10; makine ve teçhizat bakım-onarımı 7/10; yemek servisi ve organizasyon 5/10; işgücü temini, özel güvenlik, temizlik, çevre ve bahçe bakımı 9/10; servis taşımacılığı 5/10; baskı ve basım 7/10; ticari reklam 3/10; yük taşımacılığı ve diğer teslimler 2/10; demir-çelik ürünleri teslimi 5/10. Tam tevkifatta (10/10) KDV'nin tamamını alıcı öder. Araçtaki liste, e-Arşiv fatura modülünde kullanılan tevkifat kodlarıyla aynıdır.</p>

<h2>Tevkifatı kim uygular?</h2>
<ul>
<li>Kısmi tevkifat yalnızca tebliğde sayılan alıcılar (KDV mükellefleri, kamu idareleri ve benzeri belirlenmiş alıcılar) tarafından uygulanır. Nihai tüketiciye yapılan işlemlerde tevkifat yoktur.</li>
<li>Kısmi tevkifata tabi işlemlerde KDV dahil bedel, VUK 232. maddedeki fatura düzenleme sınırını aşmıyorsa tevkifat uygulanmaz. Bu sınır yıllık güncellenir; araçta parametre olarak tutulur, kontrol formda kapatılabilir. Bedelin sınırın altına düşürülmesi için işlemler kısımlara bölünemez.</li>
<li>Tevkifat oranı işin türüne göre belirlenir; faturadaki açıklama ile seçilen kod uyumlu olmalıdır.</li>
<li>Satıcı, tevkif edilen KDV nedeniyle yüklendiği ve indiremediği KDV'yi iade olarak talep edebilir.</li>
</ul>

<p>Faturaya yazılacak tevkifat kodu <a href="/araclar/tevkifat-kodu-bul">tevkifat kodu bulma</a> listesinde. Gelir vergisi kesintisi olan stopaj KDV tevkifatından farklıdır; onun için <a href="/araclar/stopaj-hesaplama">stopaj hesaplama</a> aracını kullanın. Yurt dışından alınan hizmetlerde KDV'yi alıcı sorumlu sıfatıyla tam olarak öder; bu durum için <a href="/araclar/kdv2-sorumlu-sifatiyla-hesaplama">KDV-2 sorumlu sıfatıyla KDV hesaplama</a> aracına bakın.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 9 (vergi sorumluluğu), KDV Genel Uygulama Tebliği I/C-2.1.2 (tam tevkifat) ve I/C-2.1.3 (kısmi tevkifat), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> md. 232 (fatura düzenleme sınırı). Alt sınır kuralı KDV Genel Uygulama Tebliği I/C-2.1.3.4.1 bölümündedir ve yalnızca kısmi tevkifata uygulanır (Seri No: 50 Tebliğ, <a href="https://www.resmigazete.gov.tr/eskiler/2024/02/20240210.htm">RG 10.02.2024/32456</a>). Listedeki 801–825 kodlu "Tam Tevkifat" işlemleri I/C-2.1.2.5 isteğe bağlı tam tevkifat uygulamasıdır; bu uygulamada alıcı, tevkifat sorumluluğu bulunup bulunmadığına bakılmaksızın KDV'nin tamamını beyan eder (Seri No: 41 Tebliğ, <a href="https://www.resmigazete.gov.tr/eskiler/2022/04/20220421.htm">RG 21.04.2022/31816</a>), bu nedenle alt sınır uygulanmaz. 2026 alt sınır tutarı (12.000 TL), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">31.12.2025 tarihli ve 33124 (5. mükerrer) sayılı Resmî Gazete</a>'de yayımlanan 588 Sıra No.lu VUK Genel Tebliği ile belirlenen fatura düzenleme sınırıdır. Kaynak ve kontrol tarihi: 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Tevkif edilen KDV\'yi kim öder?', 'a' => 'Alıcı öder. Satıcı faturada KDV\'nin tamamını gösterir, tevkif edilen kısmı tahsil etmez; alıcı bu tutarı 2 No.lu KDV Beyannamesi ile beyan edip öder.'],
        ['q' => 'Temizlik hizmetinde tevkifat oranı kaçtır?', 'a' => 'Temizlik, çevre ve bahçe bakımı hizmetlerinde oran 9/10\'dur. 50.000 TL + %20 KDV\'li faturada 10.000 TL KDV\'nin 9.000 TL\'si alıcı tarafından tevkif edilir.'],
        ['q' => 'Küçük tutarlı faturada tevkifat yapılır mı?', 'a' => 'Kısmi tevkifata tabi işlemlerde KDV dahil tutar VUK 232. maddedeki fatura düzenleme sınırını (2026: 12.000 TL) aşmıyorsa tevkifat uygulanmaz (KDV Genel Uygulama Tebliği I/C-2.1.3.4.1). Bu kural kısmi tevkifata özgüdür; isteğe bağlı tam tevkifatta (I/C-2.1.2.5) alıcı, tevkifat sorumluluğu bulunup bulunmadığına bakmadan KDV\'nin tamamını beyan eder.'],
        ['q' => 'Tevkifatlı faturada satıcıya ne kadar ödenir?', 'a' => 'Fatura toplamından tevkif edilen KDV düşülür. Örnekte 60.000 TL fatura toplamından 9.000 TL düşülerek satıcıya 51.000 TL ödenir.'],
        ['q' => 'KDV dahil tutardan tevkifat nasıl hesaplanır?', 'a' => 'Önce matrah bulunur: KDV dahil tutar / (1 + KDV oranı). Örneğin 60.000 TL KDV dahil tutarda %20 oranla matrah 50.000 TL, KDV 10.000 TL olur. Tevkifat bu KDV üzerinden hesaplanır.'],
        ['q' => 'Kısmi tevkifat ile tam tevkifat arasındaki fark nedir?', 'a' => 'Kısmi tevkifatta KDV\'nin belirli bir kısmı (ör. 5/10, 9/10) alıcı tarafından sorumlu sıfatıyla beyan edilir, kalanı satıcıya ödenir. Tam tevkifatta (ör. yurt dışından hizmet alımı) KDV\'nin tamamını alıcı beyan eder.'],
    ],
    'settings' => [
        ['kdvtevkifat_alt_sinir', '12000', 'KDV tevkifatı alt sınırı: KDV dahil tutar bu değeri aşmıyorsa kısmi tevkifat uygulanmaz (TL, VUK 232)', 60],
    ],
];
