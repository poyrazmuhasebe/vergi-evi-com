<?php
declare(strict_types=1);

return [
    'slug' => 'emekli-ikramiyesi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Memur (4/c) Emekli İkramiyesi Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'users',
    'short_desc' => 'Derece, kademe, ek gösterge ve hizmet yılından 2026 katsayılarıyla memur emekli ikramiyesini bulur; beş unsurun dökümünü ve yıllık tutarı verir.',
    'intro' => 'Memur emekli ikramiyesi, her tam fiili hizmet yılı için emekli aylığına esas tutarın bir aylığı olarak ödenir. Tutar emeklilik tarihindeki katsayılara bağlıdır.',
    'content' => <<<'HTML'
<h2>Memur emekli ikramiyesi nasıl hesaplanır?</h2>
<p>Emekli ikramiyesi, 5434 sayılı T.C. Emekli Sandığı Kanunu'nun 89. maddesine göre emekli aylığı bağlanan ya da toptan ödeme yapılan iştirakçiye, <strong>her tam fiili hizmet yılı için</strong> emekli aylığına esas tutarın bir aylığı olarak ödenir. 1 Ekim 2008'den sonra ilk kez kamu görevine başlayan 4/1-c'liler için de aynı yöntem 5434 ek madde 82 ile uygulanır.</p>
<ol>
<li><strong>Katsayılar:</strong> Emeklilik tarihinin düştüğü yarıyılın memur aylık katsayısı ve taban aylık katsayısı alınır.</li>
<li><strong>Göstergeler:</strong> Derece ve kademeden 657 sayılı Kanun'un 43. maddesindeki I sayılı cetvelle aylık gösterge bulunur (ör. 1. derece 4. kademe 1500). Ek gösterge kadroya göre eklenir. Kıdem aylığı göstergesi her hizmet yılı için 20, en çok 25 yıl için 500'dür.</li>
<li><strong>Ek madde 70/b tutarı:</strong> En yüksek devlet memuru aylığı (gösterge 1500 + ek gösterge 8000) × aylık katsayı × memurun ek göstergesine göre oran.</li>
<li><strong>Tam yıl:</strong> Tam yıla ulaşmayan ay ve gün ikramiyeye girmez; daha önce ikramiyesi ödenmiş yıllar düşülür.</li>
</ol>

<h2>Formül</h2>
<table>
<thead><tr><th>Unsur</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>1. Aylık gösterge tutarı</td><td>gösterge × aylık katsayı</td></tr>
<tr><td>2. Ek gösterge tutarı</td><td>ek gösterge × aylık katsayı</td></tr>
<tr><td>3. Kıdem aylığı</td><td>min(kıdem yılı, 25) × 20 × aylık katsayı</td></tr>
<tr><td>4. Taban aylık</td><td>1000 × taban aylık katsayısı</td></tr>
<tr><td>5. Ek md. 70/b tutarı</td><td>(1500 + 8000) × aylık katsayı × oran</td></tr>
<tr><td>Bir yıllık tutar</td><td>1 + 2 + 3 + 4 + 5 (kuruşa yuvarlanır)</td></tr>
<tr><td>Brüt ikramiye</td><td>bir yıllık tutar × (tam hizmet yılı − daha önce ikramiye alınan yıl)</td></tr>
</tbody>
</table>
<p>Ek md. 70/b oranları (7417 sayılı Kanunla 15.01.2023'ten itibaren): ek gösterge 8400 ve üzeri %255; 7800–8399 %215; 7000–7799 %195; 5400–6999 %165; 3600–5399 %145; 2800–3599 %85; diğerleri %55. 2026 katsayıları: 01.01–30.06.2026 aylık 1,387871, taban 22,722793; 01.07–31.12.2026 aylık 1,575512, taban 25,794915. Katsayılar her ocak ve temmuzda yayımlanan genelgeyle, oranlar kanun değiştiğinde güncellenir.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Örnek 1 (en yüksek devlet memuru, Temmuz 2026):</strong> gösterge 1500, ek gösterge 8000, kıdem 500, oran %215. Bir yıllık tutar 2.363,27 + 12.604,10 + 787,76 + 25.794,92 + 32.179,83 = <strong>73.729,87 TL</strong>. Bu tutar Temmuz–Aralık 2026 kıdem tazminatı tavanıyla aynıdır. 30 tam yılda ikramiye 73.729,87 × 30 = <strong>2.211.896,10 TL</strong>.</p>
<p><strong>Örnek 2 (öğretmen, 1/4, ek gösterge 3600, 30 yıl, Temmuz 2026):</strong> oran %145; bir yıllık tutar <strong>56.320,46 TL</strong>, ikramiye <strong>1.689.613,80 TL</strong>.</p>
<p><strong>Örnek 3 (3/5, ek göstergesiz, 22 yıl, Ocak 2026):</strong> gösterge 1210, kıdem göstergesi 440, oran %55; bir yıllık tutar <strong>32.264,41 TL</strong>, ikramiye <strong>709.817,02 TL</strong>.</p>
<p><strong>Örnek 4 (1/1, ek gösterge 2200, 24 yıl 8 ay, Temmuz 2026):</strong> 8 ay hesaba girmez, 24 yıl esas alınır; bir yıllık tutar 40.329,01 TL, ikramiye <strong>967.896,24 TL</strong>.</p>
<p>Örnek 5 (30 yılı aşan hizmet; öğretmen 1/4, ek gösterge 3600, 35 tam yıl, Temmuz 2026): bir yıllık tutar Örnek 2'deki gibi 56.320,46 TL'dir. 35 yılın tamamı hesaba girer: 56.320,46 × 35 = 1.971.216,10 TL. Eski 30 yıl sınırıyla 1.689.613,80 TL ödenirdi; aradaki 281.602,30 TL, iptal kararından sonra ödenen beş yılın karşılığıdır.</p>

<h2>SSK ve Bağ-Kur emeklisine ikramiye ödenir mi?</h2>
<p>Hayır. Emekli ikramiyesi (5434 sayılı Kanun md. 89) yalnız emekli aylığı 4/1-c (memur) statüsünden bağlananlara ödenir; 5510 sayılı Kanun 4/1-a (eski SSK) ve 4/1-b (Bağ-Kur) sigortalılarına ikramiye öngörmez. İşçinin karşılığı kıdem tazminatıdır: emekli aylığı almak amacıyla işten ayrılan ve en az bir yıl kıdemi olan işçiye işveren kıdem tazminatı öder (1475 sayılı İş Kanunu md. 14/1-4). Kıdem tazminatının bir yıllık üst sınırı da yukarıdaki en yüksek devlet memuru tutarına bağlıdır. Bağ-Kur'dan emekli olan kendi adına çalışanın işvereni olmadığı için ikisi de doğmaz.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>30 yıl sınırı uygulamak:</strong> Anayasa Mahkemesinin 25.12.2014 tarihli E.2013/111, K.2014/195 sayılı kararıyla (RG 07.01.2015) 30 yılı aşan süreler için ikramiye ödenmemesini öngören ibare iptal edildi. Tüm tam yıllar hesaba girer.</li>
<li><strong>Küsurat ayları tam yıl saymak:</strong> Kanun "her tam fiili hizmet yılı" der; altı aydan fazla küsuratın tam yıl sayıldığına ilişkin resmî bir düzenleme bulunamadı.</li>
<li><strong>Yan ödeme katsayısını kullanmak:</strong> İkramiye hesabında yalnız aylık ve taban aylık katsayıları kullanılır.</li>
<li><strong>İtibari hizmeti eklemek:</strong> 5510 md. 49'daki itibari hizmet süresi ikramiye hesabında dikkate alınmaz. Fiili hizmet süresi zammının durumu için SGK'ya danışın.</li>
<li><strong>Yanlış dönemi seçmek:</strong> Temmuz katsayı artışı yalnız 1 Temmuz ve sonrasında ilişiği kesilenlere uygulanır.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5434&amp;MevzuatTur=1&amp;MevzuatTertip=3">5434 sayılı T.C. Emekli Sandığı Kanunu</a> md. 89 (emekli ikramiyesi), ek md. 70 (ek ödeme oranları; 7417 s.K. md. 2), ek md. 82 (4/1-c'liler), geç. md. 226 (6770 s.K., <a href="https://www.resmigazete.gov.tr/eskiler/2017/01/20170127.htm">RG 27.01.2017</a>).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> geçici md. 4 ve md. 49 (itibari hizmet ikramiyede dikkate alınmaz).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 43 (gösterge cetveli).</li>
<li>Anayasa Mahkemesi 25.12.2014 tarihli E.2013/111, K.2014/195 sayılı kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2015/01/20150107.htm">RG 07.01.2015</a>).</li>
<li>Hazine ve Maliye Bakanlığı mali ve sosyal haklar genelgeleri (2026 Ocak Sıra No 1, Temmuz Sıra No 5) ve ÇSGB kıdem tazminatı tavanı hesap belgeleri.</li>
</ul>
<p>Hesaplama bilgilendirme amaçlıdır; kesin tutar SGK'nın ikramiye ödeme yazısıyla belirlenir. Makam, görev ve temsil tazminatı alanlar, özel kanunlu kadrolar (hakim, savcı, TSK, emniyet, öğretim üyesi), ek md. 73'teki altı ay kesenek şartı ve katsayı farkı ödemesi (yaş haddi, malullük, ölüm) bu hesabın kapsamı dışındadır. Gelir ve damga vergisi kesintisi gösterilmez. 2027 katsayıları yayımlanmadan 2027 tarihli emeklilik için hesap yapılmaz. Son kontrol: 01.12.2026.</p>
<p>İlgili araçlar: <a href="/araclar/kidem-tazminati-hesaplama">Kıdem Tazminatı Hesaplama</a> (tavan bu tutara bağlıdır), <a href="/araclar/emekli-maasi-hesaplama">Emekli Maaşı Hesaplama</a>, <a href="/araclar/emeklilik-hesaplama">Emeklilik Hesaplama</a>, <a href="/araclar/memur-maas-zammi-hesaplama">Memur Maaş Zammı Hesaplama</a>, <a href="/araclar/memur-maasi-hesaplama">Memur Maaşı Hesaplama</a>.</p>
HTML,
    'faq' => [
        ['q' => 'Memur emekli ikramiyesi kaç yıl üzerinden ödenir?', 'a' => 'Her tam fiili hizmet yılı için bir yıllık tutar ödenir. Anayasa Mahkemesinin 2014 tarihli iptal kararından sonra 30 yıl sınırı yoktur; örneğin 34 tam yıl hizmeti olan memura 34 yıl üzerinden ödenir.'],
        ['q' => 'Küsurat aylar ikramiyeye girer mi?', 'a' => 'Kanun her tam fiili hizmet yılından söz eder; tam yıla ulaşmayan ay ve günler hesaba girmez. Araç bu nedenle yalnız tam yılı kullanır.'],
        ['q' => 'Ek gösterge ikramiyeyi nasıl etkiler?', 'a' => 'Ek gösterge hem aylık katsayıyla çarpılarak doğrudan eklenir hem de ek madde 70/b oranını belirler. Örneğin 3600 ek göstergede oran %145, ek göstergesiz kadroda %55 olur.'],
        ['q' => 'Ocak ya da Temmuz\'da emekli olmak ikramiyeyi değiştirir mi?', 'a' => 'Evet. Katsayılar her yarıyıl değişir; ilişik kesme tarihi hangi yarıyıla düşüyorsa o dönemin katsayısı uygulanır. 2026 Temmuz katsayısı Ocak\'a göre yaklaşık %13,5 yüksektir.'],
        ['q' => 'Kıdem tazminatı tavanı ile emekli ikramiyesi arasında ne ilişki var?', 'a' => 'Kıdem tazminatı tavanı, en yüksek devlet memuruna bir hizmet yılı için ödenecek azami emekli ikramiyesidir. Gösterge 1500, ek gösterge 8000 ve 25 yıl kıdemle hesaplanan bir yıllık tutar tavana eşittir.'],
        ['q' => 'Daha önce ikramiye aldıysam yeniden ikramiye alır mıyım?', 'a' => 'Emekli ikramiyesini aldıktan sonra yeniden göreve dönenlere, tekrar emekliye ayrıldıklarında yalnız sonradan geçen hizmetleri için ikramiye ödenir. Daha önce ödenmiş yılları gelişmiş ayarlardaki alana girin.'],
        ['q' => 'Emekli ikramiyesinden vergi kesilir mi?', 'a' => 'Emekli ikramiyesinin gelir vergisinden istisna olduğu kabul edilir ve uygulamada brüt tutar ödenir. Araç brüt tutarı gösterir; kesin ödemeyi SGK belirler.'],
        ['q' => 'SSK ya da Bağ-Kur\'dan emekli olana emekli ikramiyesi ödenir mi?', 'a' => 'Hayır. Emekli ikramiyesi 5434 sayılı Kanun md. 89\'a dayanır ve emekli aylığı memur (4/1-c) statüsünden bağlananlara ödenir. 4/1-a\'dan emekli olan işçinin karşılık gelen hakkı, emeklilik için işten ayrılırken işverenden aldığı kıdem tazminatıdır (1475 sayılı Kanun md. 14/1-4). Bağ-Kur emeklisine ikramiye ödenmez.'],
        ['q' => 'Emekli maaşı ile emekli ikramiyesi arasındaki fark nedir?', 'a' => 'İkramiye, emeklilikte bir kez ödenen toplu paradır: bir yıllık tutar tam hizmet yılı sayısıyla çarpılır. Emekli aylığı ise her ay ödenir ve hizmet süresine, aylık bağlama oranına ve hizmetin 2008 öncesine ya da sonrasına düşmesine göre ayrı kurallarla hesaplanır. Aylık tahmini için Emekli Maaşı Hesaplama aracı kullanılabilir.'],
        ['q' => 'Fiili hizmet süresi zammı ikramiyeye eklenir mi?', 'a' => 'İtibari hizmet süresi kanunen hariçtir; fiili hizmet süresi zammının ikramiyeye etkisi kişinin durumuna göre değişir. Araç girdiğiniz süreyi kullanır, zammı kendiliğinden eklemez.'],
    ],
    'settings' => [
        ['emekliikramiye_katsayilar', '[["2026-01-01",1.387871,22.722793],["2026-07-01",1.575512,25.794915]]', 'Emekli ikramiyesi: memur aylık ve taban aylık katsayıları (JSON: [yürürlük tarihi, aylık katsayı, taban katsayı]; son dönemden 6 ay sonrası hesaplanmaz)', 64],
        ['emekliikramiye_ek70_oranlari', '[[8400,255],[7800,215],[7000,195],[5400,165],[3600,145],[2800,85],[0,55]]', 'Emekli ikramiyesi: 5434 ek md. 70/b oranları (JSON: [en az ek gösterge, oran %], azalan sıra)', 64],
        ['emekliikramiye_eym_gosterge', '1500', 'Emekli ikramiyesi: en yüksek devlet memuru göstergesi', 64],
        ['emekliikramiye_eym_ek_gosterge', '8000', 'Emekli ikramiyesi: en yüksek devlet memuru ek göstergesi', 64],
        ['emekliikramiye_taban_gosterge', '1000', 'Emekli ikramiyesi: taban aylık göstergesi', 64],
        ['emekliikramiye_kidem_gosterge', '20', 'Emekli ikramiyesi: hizmet yılı başına kıdem aylığı göstergesi', 64],
        ['emekliikramiye_kidem_azami_yil', '25', 'Emekli ikramiyesi: kıdem aylığında en çok dikkate alınan yıl', 64],
    ],
];
