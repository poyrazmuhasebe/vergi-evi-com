<?php
declare(strict_types=1);

return [
    'slug' => 'finansal-oran-analizi',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Finansal Oran Analizi (Cari Oran, Özkaynak, İhale Yeterliği)',
    'category' => 'donem-sonu-ve-degerleme',
    'short_desc' => 'Bilançodan KİK ihale yeterlik kriterleri, vergi ve SGK tecilinde likidite oranı; cari oran, asit-test, devir hızı ve kârlılık oranları.',
    'intro' => 'Cari oran dönen varlıkların kısa vadeli borçlara, özkaynak oranı özkaynağın toplam aktife bölünmesidir; kamu ihalesinde ekonomik ve mali yeterlik bu oranlarla, 6183 sayılı Kanuna göre tecilde taksit sayısı likidite oranıyla belirlenir. Tutarlar bilanço ve gelir tablosundan girilir.',
    'content' => <<<'HTML'
<h2>Finansal oran analizi ne işe yarar?</h2>
<p>Bilanço ve gelir tablosundaki tutarların birbirine oranı, işletmenin kısa vadeli borçlarını ödeme gücünü, borçla mı özkaynakla mı finanse edildiğini ve ne kadar kârlı çalıştığını gösterir. Bazı oranlar mevzuatta sonuç doğurur: kamu ihalelerinde bilanço yeterliği üç orana bağlıdır, vergi ve SGK borcunun tecilinde "çok zor durum" likidite oranıyla ölçülür. Araç bu iki yasal kullanımı ve genel analiz oranlarını ayrı kiplerde hesaplar.</p>

<h2>Kamu ihalesinde bilanço yeterliği (KİK)</h2>
<p>Yapım, mal ve hizmet alımı ihalelerinde bilanço istendiğinde üç kriterin <strong>birlikte</strong> sağlanması gerekir (YİİUY md. 35, MAİUY md. 33, HAİUY md. 35):</p>
<table>
<thead><tr><th>Kriter</th><th>Formül</th><th>Eşik</th></tr></thead>
<tbody>
<tr><td>Cari oran</td><td>(Dönen varlıklar − YYİ maliyetleri) / (KVYK − YYİ hakediş gelirleri)</td><td>en az 0,75</td></tr>
<tr><td>Özkaynak oranı</td><td>Özkaynak / (Aktif toplamı − YYİ maliyetleri)</td><td>en az 0,15</td></tr>
<tr><td>KV banka borçları / özkaynak</td><td>Kısa vadeli banka kredileri / özkaynak</td><td>0,50'den küçük</td></tr>
</tbody>
</table>
<p>Son yılın bilançosu kriterleri sağlamazsa yapım işlerinde son üç yıla kadar, mal ve hizmet alımında son iki yılın belgeleri sunulur ve <strong>parasal tutarların ortalaması</strong> üzerinden yeniden hesaplanır; oranların ortalaması alınmaz. 09.05.2026'dan beri ilanı yapılan ihalelerde, yılın ilk dört ayında yapılan ihalede iki önceki yılın bilançosu esas alınır (RG 09.04.2026/33219). Oranlar yuvarlanmadan değerlendirilir: 0,7499 cari oran yeterli değildir.</p>
<p><strong>İş hacmi:</strong> açık ihalede toplam ciro teklif bedelinin %25'inden ya da işle ilgili ciro %15'inden az olmamalıdır; ikisinden biri yeter. Yıllara yaygın hizmet alımlarında oranlar iş süresine göre 4/5, 3/5 ya da 2/5 ile çarpılır.</p>
<p><strong>Ciro güncellemesi:</strong> belgelerdeki tutarlar Yİ-ÜFE ile güncellenir (YİİUY md. 37, MAİUY md. 35, HAİUY md. 37). Toplam ciro, gelirin elde edildiği yılın Haziran endeksinin ilk ilan veya davet ayından önceki ayın endeksine oranıyla; işle ilgili ciro, fatura ayından önceki ayın endeksiyle güncellenir. Örneğin 2025 cirosu Kasım 2026 ilanında Ekim 2026 / Haziran 2025 endeks oranıyla (yaklaşık 1,38) çarpılır. Araç endeksleri Yİ-ÜFE tablosundan alır; gelir yılını ve isteğe bağlı fatura tarihini girmeniz yeterlidir. Yapımda iş hacmi sağlanamazsa birbirini izleyen son altı yıla kadar cirolar ortalanabilir (md. 36/4).</p>

<h2>Tecilde likidite oranı</h2>
<p>6183 sayılı Kanunun 48. maddesine göre tecil için borçlunun "çok zor durumda" olması gerekir. Bilanço esasında likidite oranı (Dönen varlıklar − Stoklar) / Kısa vadeli yabancı kaynaklar, işletme hesabı esasında (Kasa + Banka + Kısa vadeli alacaklar) / Kısa vadeli borçlar formülüyle bulunur. Vergi dairesine ve SGK'ya olan borçlar kısa vadeli borçlara dahil edilmelidir.</p>
<ul>
<li><strong>SGK</strong> (2024/12 ve 2026/15 Genelgeleri): oran virgülden sonra iki haneye yuvarlamadan kesilir; 1,01 ve üzeri ise çok zor durum yoktur, 0,51–1,00 arasında en fazla 36 ay, 0,50 ve altında en fazla 72 ay.</li>
<li><strong>Vergi dairesi</strong> (2014/1 Tahsilat İç Genelgesi): oran 1'i aşarsa tecil yapılmaz, 0,50–1 arasında 18 aya, 0,50 ve altında 36 aya kadar. Kanundaki azami sürenin 72 aya çıkmasından (7582 sayılı Kanun) sonra bu sürelerin güncellenip güncellenmediği doğrulanamadığından eşikler araçta değiştirilebilir girdi olarak verilir.</li>
</ul>

<h2>Örnek hesaplama</h2>
<p><strong>KİK, yapım:</strong> dönen varlıklar 10.000.000, YYİ maliyetleri 2.000.000, KVYK 9.000.000, YYİ hakediş gelirleri 1.500.000, aktif 20.000.000, özkaynak 4.000.000, banka kredileri 1.800.000 TL. Cari oran 8.000.000 / 7.500.000 = <strong>1,0667</strong>; özkaynak oranı 4.000.000 / 18.000.000 = <strong>0,2222</strong>; banka borçları / özkaynak <strong>0,45</strong>. Üç kriter sağlanır.</p>
<p><strong>Tecil, işletme hesabı:</strong> kasa ve banka 200.000, kısa vadeli alacaklar 300.000, kısa vadeli borçlar 1.050.000 TL. Oran 0,4761… → SGK'da <strong>0,47</strong>; SGK'da en fazla 72 ay, vergi dairesinde 36 aya kadar.</p>
<p><strong>Genel oranlar:</strong> dönen varlıklar 2.550.000, stok 900.000, KVYK 1.500.000 TL ile cari oran 1,70, asit-test oranı 1,10. Satışların maliyeti 4.200.000 ve ortalama stok 800.000 TL ise stok devir hızı 5,25, stok devir süresi 69,52 gündür.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Çok yıllı KİK hesabında her yılın oranlarının ortalamasını almak; tutarların ortalaması alınır.</li>
<li>Yıllara yaygın inşaat maliyetlerini ve hakediş gelirlerini düşmeden cari oranı hesaplamak.</li>
<li>Özkaynak hesabında 501 Ödenmemiş sermaye, 580 Geçmiş yıllar zararları ve 591 Dönem net zararını eksi olarak almamak.</li>
<li>İş hacmi cirosunu Yİ-ÜFE ile güncellemeden teklif bedeliyle karşılaştırmak.</li>
<li>Tecil oranını yuvarlamak; SGK'da 1,0095 oranı 1,00 sayılır, yuvarlanırsa talep reddedilir.</li>
<li>Vergi ve SGK borcunu kısa vadeli borçlara eklemeden likidite oranı hesaplamak.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li>Yapım İşleri İhaleleri Uygulama Yönetmeliği md. 35–37; Mal Alımı md. 33–35; Hizmet Alımı md. 35–37 (<a href="https://www.resmigazete.gov.tr/eskiler/2009/03/20090304.htm">RG 04.03.2009/27159</a> mük.; son değişiklik <a href="https://www.resmigazete.gov.tr/eskiler/2026/04/20260409.htm">RG 09.04.2026/33219</a>); Kamu İhale Genel Tebliği md. 10</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Kanun</a> md. 48 (7582 sayılı Kanun, <a href="https://www.resmigazete.gov.tr/eskiler/2026/06/20260604.htm">RG 04.06.2026/33270</a>); 2014/1 Seri No.lu Tahsilat İç Genelgesi</li>
<li>SGK 2024/12 ve 2026/15 sayılı Genelgeler</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> KİK yeterliğini ihale komisyonu, tecil süresini vergi dairesi veya SGK belirler; çıkan süre azami süredir. İhale dokümanındaki kriterleri ve belge şartlarını ayrıca kontrol edin. Genel oranlar için verilen yorumlar sektöre göre değişir, yatırım tavsiyesi değildir. Son kontrol: 01.12.2026.</p>

<h2>Oranlara giren kalemler için hesaplar</h2>
<ul>
<li><a href="/araclar/tecil-faizi-hesaplama">Tecil faizi hesaplama</a></li>
<li><a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme</a></li>
<li><a href="/araclar/kar-marji-hesaplama">Kâr marjı hesaplama</a></li>
<li><a href="/araclar/stok-maliyeti-hesaplama">Stok maliyeti hesaplama</a></li>
<li><a href="/araclar/amortisman-hesaplama">Amortisman hesaplama</a></li>
<li><a href="/araclar/damga-vergisi-hesaplama">Damga vergisi hesaplama</a></li>
</ul>
HTML,
    'faq' => [
        ['q' => 'İhalede cari oran kaç olmalı?', 'a' => 'Yapım, mal ve hizmet alımı ihalelerinde cari oran en az 0,75 olmalıdır. Yıllara yaygın inşaat maliyetleri dönen varlıklardan, hakediş gelirleri kısa vadeli yabancı kaynaklardan düşülerek hesaplanır.'],
        ['q' => 'KİK bilanço kriterleri nelerdir?', 'a' => 'Cari oran en az 0,75, özkaynak oranı en az 0,15 ve kısa vadeli banka borçlarının özkaynağa oranı 0,50\'den küçük olmalıdır. Üç kriterin birlikte sağlanması gerekir.'],
        ['q' => 'Kriter sağlanamazsa önceki yılların bilançosu kullanılabilir mi?', 'a' => 'Evet. Yapım işlerinde son üç yıla kadar, mal ve hizmet alımında son iki yılın belgeleri sunulabilir. Bu durumda yılların parasal tutarlarının ortalaması alınarak oranlar yeniden hesaplanır.'],
        ['q' => 'Ocak–Nisan aylarındaki ihalede hangi yılın bilançosu sunulur?', 'a' => '09.04.2026 tarihli yönetmelik değişikliğiyle, yılın ilk dört ayında yapılan ihalelerde iki önceki yılın bilançosu sunulur. Örneğin 20.03.2027 tarihli ihalede 2025 bilançosu esas alınır.'],
        ['q' => 'Tecil için likidite oranı nasıl hesaplanır?', 'a' => 'Bilanço esasında (Dönen varlıklar − Stoklar) / Kısa vadeli yabancı kaynaklar, işletme hesabı esasında (Kasa + Banka + Kısa vadeli alacaklar) / Kısa vadeli borçlar. Vergi ve SGK borçları kısa vadeli borçlara dahil edilir.'],
        ['q' => 'SGK tecilinde likidite oranı yuvarlanır mı?', 'a' => 'Hayır. SGK uygulamasında virgülden sonraki ilk iki hane dikkate alınır, yuvarlama yapılmaz. 1,0095 oranı 1,00 sayılır ve 36 aya kadar tecil mümkündür; 1,01 ve üzerinde talep reddedilir.'],
        ['q' => 'Asit-test oranı ile cari oranın farkı nedir?', 'a' => 'Cari oran tüm dönen varlıkları kısa vadeli borçlara böler. Asit-test oranı stokları dışarıda bırakır; stokların hızlı paraya çevrilemeyeceği varsayımıyla daha temkinli bir ödeme gücü ölçüsüdür.'],
        ['q' => 'FAVÖK nasıl hesaplanır?', 'a' => 'Araçta FAVÖK, faaliyet kârına (net satışlar − satışların maliyeti − faaliyet giderleri) amortisman ve itfa paylarının eklenmesiyle bulunur. FAVÖK\'ün vergi mevzuatında ve TMS\'de tanımı yoktur; farklı yöntemlerle hesaplanabilir.'],
    ],
    'settings' => [
        ['fo_kik_cari_oran_min', '0.75', 'KİK: cari oran alt sınırı (≥; YİİUY 35/3-a, MAİUY 33/3-a, HAİUY 35/3-a)', 100],
        ['fo_kik_ozkaynak_oran_min', '0.15', 'KİK: özkaynak oranı alt sınırı (≥)', 101],
        ['fo_kik_kvbb_ozkaynak_max', '0.50', 'KİK: kısa vadeli banka borçları / özkaynak üst sınırı (kesin küçük)', 102],
        ['fo_kik_ort_yil_yapim', '3', 'KİK: yapımda ortalaması alınabilecek en çok yıl (bilanço)', 103],
        ['fo_kik_ort_yil_mal_hizmet', '2', 'KİK: mal ve hizmet alımında ortalaması alınabilecek en çok yıl (bilanço)', 104],
        ['fo_kik_ilk_donem_ay', '4', 'KİK: iki önceki yılın bilançosunun sunulduğu ilk dönem (ay sayısı; RG 09.04.2026)', 105],
        ['fo_kik_ciro_toplam_oran', '25', 'KİK iş hacmi: açık ihalede toplam ciro / teklif bedeli (%)', 106],
        ['fo_kik_ciro_is_oran', '15', 'KİK iş hacmi: açık ihalede işle ilgili ciro / teklif bedeli (%)', 107],
        ['fo_kik_yalniz_b_toplam_oran', '40', 'KİK iş hacmi: yapımda yalnız (b) belgesinde toplam ciro / teklif bedeli (%; YİİUY 36/5)', 108],
        ['fo_kik_hizmet_carpan', '[[0,1],[1,0.8],[2,0.6],[3,0.4]]', 'KİK iş hacmi: yıllara yaygın hizmette oran çarpanı [bir/iki/üç yıldan fazla, çarpan] (HAİUY 36/7)', 109],
        ['fo_tecil_sgk_red_alt', '1.01', 'Tecil (SGK): çok zor durum yok sayılan likidite oranı (≥)', 110],
        ['fo_tecil_sgk_dusuk_ust', '0.50', 'Tecil (SGK): en uzun süre için likidite üst sınırı (≤)', 111],
        ['fo_tecil_sgk_orta_ay', '36', 'Tecil (SGK): 0,51–1,00 likiditede azami süre (ay; 2026/15 Genelge)', 112],
        ['fo_tecil_sgk_dusuk_ay', '72', 'Tecil (SGK): 0,50 ve altı likiditede azami süre (ay; 2026/15 Genelge)', 113],
    ],
];
