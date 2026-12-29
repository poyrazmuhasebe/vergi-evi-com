<?php
declare(strict_types=1);

return [
    'slug' => 'esnaf-muafiyeti-kontrol',
    'name' => 'Esnaf Muaflığı ve Basit Usul Kontrolü',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'shield',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Ticari faaliyette bulunan gerçek kişi üç durumdan birine girer: esnaf muaflığı (GVK md. 9), basit usul (GVK md. 46–48) ya da gerçek usul. Hangisinin geçerli olduğu, 2026\'da yürürlüğe giren 10380 sayılı Cumhurbaşkanı Kararı kurallarıyla birkaç soruda belli olur.',
    'content' => <<<'HTML'
<h2>Üç vergilendirme durumu</h2>
<p>Ticari faaliyette bulunan gerçek kişiler üç gruptan birine girer. <strong>Esnaf muaflığında</strong> (GVK md. 9) gelir vergisi mükellefiyeti doğmaz; defter tutulmaz, beyanname verilmez. <strong>Basit usulde</strong> (GVK md. 46–48) mükellefiyet vardır ama defter tutulmaz ve kazanç 2021'den beri GVK mükerrer md. 20/A ile gelir vergisinden istisnadır. Bu ikisine girmeyenler <strong>gerçek usulde</strong> defter tutar, gelir, geçici vergi ve KDV beyannamesi verir.</p>

<h2>Esnaf muaflığı kimleri kapsar?</h2>
<ul>
<li><strong>Evde üretim (md. 9/6):</strong> Dışarıdan işçi almadan, ev tipi aletler dışında muharrik kuvvet kullanmadan evde üretilen örgü, dikiş, nakış, tarhana, mantı gibi ürünleri işyeri açmadan satanlar. İnternetten yıllık satış, o yılın yıllık brüt asgari ücretini aşmamalıdır; 2026 için 33.030 × 12 = <strong>396.360 TL</strong>, 2027 için 42.966 × 12 = 515.592 TL ({{yeniyil:kayit-asgari-ucret-2027}}). Sınır aşılırsa izleyen yıl başından mükellefiyet tesis edilir; izleyen yılın Ocak ayı sonuna kadar md. 9/10 şartları sağlanırsa o yıl 9/10 kapsamında muaf kalınabilir. İki bentten aynı takvim yılında birlikte yararlanılamaz.</li>
<li><strong>Evde üretilen malların internetten satışı (md. 9/10):</strong> Satışların tamamının internet ve benzeri elektronik ortamlardan yapılması, sanayi tipi veya seri üretim yapabilen makine kullanılmaması, Esnaf Vergi Muafiyeti Belgesi alınması ve tüm hasılatın bankada açılan ticari hesaptan tahsil edilmesi şarttır. Banka aktarılan tutardan %4 (işçi çalıştırılıyorsa %2) gelir vergisi keser. 2026 hasılat sınırı <strong>1.900.000 TL</strong>'dir; aşılırsa izleyen yıldan itibaren gerçek usul uygulanır ve muafiyete dönülemez.</li>
<li><strong>Gezici çalışanlar (md. 9/1–2):</strong> Motorlu taşıt kullanmadan gezici ya da işyeri açmadan perakende satış yapanlar ve ayakkabı tamircisi, bileyici gibi küçük sanat erbabı. Giyim, süs eşyası ve değerli ev eşyası satanlar ile pazar takibiyle gıda satanlar kapsam dışıdır.</li>
<li><strong>Diğerleri:</strong> Kapı kapı dolaşarak hurda toplayanlar (md. 9/7), md. 47 şartlarını taşıyan geleneksel el sanatı ustaları (md. 9/8) ve konut çatısında 50 kW'a kadar tek tesisle ürettiği elektriğin fazlasını satanlar (md. 9/9).</li>
</ul>
<p>Başka bir faaliyeti nedeniyle gerçek usulde mükellef olanlar veya işi bir firmaya bağlı olarak yapanlar muaflıktan yararlanamaz. Muaf esnaftan mal veya hizmet alan işletmeler gider pusulası düzenler ve GVK md. 94/13 uyarınca kesinti yapar (ayrıntı için <a href="/araclar/gider-pusulasi-hesaplama">Gider Pusulası</a> aracı).</p>

<h2>Basit usul şartları ve 2026 hadleri</h2>
<table>
<thead><tr><th>Şart</th><th>2026 sınırı</th></tr></thead>
<tbody>
<tr><td>Yıllık kira bedeli (md. 47/2) — büyükşehir belediye sınırları içinde</td><td>99.000 TL</td></tr>
<tr><td>Yıllık kira bedeli — diğer yerler</td><td>60.000 TL</td></tr>
<tr><td>Satın aldığı malı satanlarda yıllık alım / yıllık satış (md. 48/1)</td><td>1.200.000 TL / 1.900.000 TL</td></tr>
<tr><td>Hizmet işlerinde yıllık gayrisafi iş hasılatı (md. 48/2)</td><td>600.000 TL</td></tr>
<tr><td>Satış ve hizmetin birlikte yapılması (md. 48/3)</td><td>1.200.000 TL</td></tr>
</tbody>
</table>
<p>Ayrıca kendi işinde bilfiil çalışmak ve başka bir faaliyetten gerçek usulde mükellef olmamak gerekir. Kuyumcular, sarraflar, ilan-reklam işi yapanlar, gayrimenkul alım-satımı yapanlar, komisyoncular ve şehirlerarası taşımacılar gibi md. 51'de sayılanlar basit usulden yararlanamaz. Şart yıl içinde kaybedilirse izleyen yıl gerçek usule geçilir. Milli piyango bileti, akaryakıt, şeker, çay, sigara ve alkollü içki gibi kâr haddi düşük mallarda md. 48/1 hadleri yerine Gelir Vergisi Genel Tebliği ile belirlenen özel ve daha yüksek alım-satım hadleri uygulanır; araç bu özel hadleri hesaba katmaz.</p>

<h2>2026'da büyükşehirlerdeki değişiklik</h2>
<p>9 Eylül 2025 tarihli Resmî Gazete'de yayımlanan <strong>10380 sayılı Cumhurbaşkanı Kararı</strong> ile 1 Ocak 2026'dan itibaren büyükşehir belediyesi olan 30 ilde, nüfusu 30.000'i aşan ilçelerde şu faaliyetler basit usulden çıkarıldı: emtia imalatı, emtia alım-satımı (işyeri açmadan gezici veya pazar takibiyle perakende satış hariç), inşaat işleri, motorlu taşıt bakım-onarımı, lokanta ve benzeri işletmeler, eğlence ve istirahat yerleri, şehir içi yolcu taşımacılığı. 10 Aralık 2025 tarihli ve 10679 sayılı Karar (RG 11.12.2025), mahalleye dönüşen ve nüfusu 2.000'i geçmeyen eski köy ve beldeleri şehir içi yolcu taşımacılığı dışındaki faaliyetler için kapsam dışında bıraktı. Nüfus, önceki yılın son günü itibarıyla TÜİK'in yayımladığı son veriye göre belirlenir. Listede olmayan berber, kuaför, terzi gibi hizmetler şartları sağlıyorsa basit usulde kalabilir.</p>

<h2>Taksiciler için hasılat esaslı vergilendirme (2027)</h2>
<p>Hasılatının tamamını taksi mali cihazla belgeleyen taksi işletmeleri, vergi dairesine yazılı başvurarak hasılat esaslı usulü seçebilir (GVK md. 113). Vergiye tabi kazanç gayrisafi hasılatın %10'udur; KDV'de de hasılat esasını seçenlerde bu hesap KDV dahil tutardan, ötekilerde KDV hariç hasılattan yapılır. Bu işin giderleri ayrıca düşülmez, kazanca indirim ya da istisna uygulanmaz. Usul, talebi izleyen yılın başında başlar: 2027'de yararlanmak için 31 Aralık 2026'ya kadar başvurmak gerekir. En çok üç yıl sürer ve iki yıl geçmeden bırakılamaz.</p>
<p>KDV'deki hasılat esası ayrı bir taleptir (KDVK md. 38). Yalnız kapsamdaki yolcu taşımacılığı işlerini yapan taksi işletmesi 1 Ocak 2027'den itibaren KDV dahil bedele %1,5 uygular ve alışlarındaki KDV'yi indirmez; başka faaliyeti olan yararlanamaz.</p>

<h2>Örnekler</h2>
<ul>
<li>Evde ördüğü ürünleri internetten yılda 250.000 TL'ye satan, işçi çalıştırmayan kişi 396.360 TL sınırının altında kaldığı için <strong>esnaf muaflığındadır</strong>; ürün aldığı işletme gider pusulası düzenleyip %2 kesinti yapar.</li>
<li>İstanbul'da nüfusu 30.000'i aşan bir ilçede bakkal işleten mükellef, kirası ve cirosu hadlerin altında olsa da 10380 sayılı Karar nedeniyle 2026'dan itibaren <strong>gerçek usuldedir</strong>.</li>
<li>Büyükşehir olmayan bir ilde yıllık 48.000 TL kirayla berber dükkânı işleten ve 520.000 TL hasılat elde eden kişi <strong>basit usuldedir</strong>. Hasılat 640.000 TL'ye çıkarsa 600.000 TL sınırı aşıldığından 2026 sonuna kadar basit usulde kalır, 2027'den itibaren gerçek usule geçer.</li>
</ul>

<p>Basit usul ya da işletme defteri için muhasebe hizmetinin asgari ücretini <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a> aracında görebilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 9, mükerrer md. 20/A, md. 46, 47, 48, 51 ve 94/13; 332 Seri No.lu Gelir Vergisi Genel Tebliği (2026 hadleri, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">RG 31.12.2025, 33124 5. mükerrer</a>); 10380 sayılı Cumhurbaşkanı Kararı (RG 9.9.2025, 33012); 10679 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251211.htm">RG 11.12.2025, 33104</a>); GVK-100/2025-1 sayılı Gelir Vergisi Sirküleri; GİB Evlerde Üretilen Ürünlerin İnternet Üzerinden Satışında Esnaf Muaflığı Rehberi; GVK md. 113, 336 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261218-7.htm">RG 18.12.2026, sayı 33464</a>) ve 12144 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261224-16.pdf">RG 24.12.2026, sayı 33470</a>). Son kontrol: 28.12.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Evde ürettiğim ürünleri Instagram\'dan satıyorum, vergi mükellefi olur muyum?', 'a' => 'İşçi çalıştırmıyor, ev tipi aletler dışında makine kullanmıyorsanız ve yıllık internet satışınız brüt asgari ücretin yıllık tutarını (2026 için 396.360 TL, 2027 için 515.592 TL) aşmıyorsa GVK md. 9/6 kapsamında esnaf muaflığındasınız. Sınırı aşarsanız bu yıl muaf kalırsınız, ancak izleyen yıl başından itibaren gelir vergisi mükellefi olursunuz. İzleyen yılın Ocak ayı sonuna kadar md. 9/10 şartlarını (yalnız internetten satış, Esnaf Vergi Muafiyeti Belgesi, banka ticari hesabı) sağlarsanız o yıl 1.900.000 TL\'ye kadar hasılatla muaf olabilirsiniz; 9/6 ve 9/10 aynı yılda birlikte kullanılamaz.'],
        ['q' => 'Basit usul 2026\'da kaldırıldı mı?', 'a' => 'Tamamen kaldırılmadı. 10380 sayılı Cumhurbaşkanı Kararı ile 1.1.2026\'dan itibaren büyükşehir illerinde nüfusu 30.000\'i aşan ilçelerde imalat, alım-satım, inşaat, oto bakım-onarım, lokanta, eğlence yeri ve şehir içi yolcu taşımacılığı basit usulden çıkarıldı. Diğer yerlerde ve listede olmayan faaliyetlerde şartlar sağlanıyorsa basit usul devam eder.'],
        ['q' => 'Basit usulde hadler hangi yılın tutarına göre kontrol edilir?', 'a' => 'İş hacmi o yılın alım, satış veya hasılat tutarına göre izlenir; yıl içinde had aşılırsa izleyen yıl başından itibaren gerçek usule geçilir. Kira şartı ise öteden beri çalışanlarda takvim yılı başındaki, yeni başlayanlarda işe başlama tarihindeki duruma göre değerlendirilir.'],
        ['q' => 'Esnaf muafına ödeme yapan işletme ne kadar kesinti yapar?', 'a' => 'Gider pusulası düzenlenir ve GVK md. 94/13 uyarınca kesinti yapılır: evde üretilen ürünlerde ve hurda alımlarında %2, diğer mal alımlarında %5, hizmet alımlarında %10.'],
        ['q' => 'Basit usulde olan biri yıllık beyanname verir mi?', 'a' => 'Basit usulde tespit edilen kazanç GVK mükerrer md. 20/A ile gelir vergisinden istisnadır. Başka beyana tabi geliriniz varsa onlar için ayrıca beyanname gerekebilir; basit usul kazancı bu beyana eklenmez.'],
    ],
    'settings' => [
        ['esnafmuaf_kira_bsb', '99000', 'Basit usul yıllık kira sınırı, büyükşehir belediye sınırları içinde (TL, GVK md. 47/2; 2026: 332 Seri No.lu GVGT)', 300],
        ['esnafmuaf_kira_diger', '60000', 'Basit usul yıllık kira sınırı, diğer yerler (TL, GVK md. 47/2)', 301],
        ['esnafmuaf_alim', '1200000', 'Basit usul yıllık alım sınırı (TL, GVK md. 48/1)', 302],
        ['esnafmuaf_satis', '1900000', 'Basit usul yıllık satış sınırı (TL, GVK md. 48/1)', 303],
        ['esnafmuaf_hizmet', '600000', 'Basit usul yıllık gayrisafi iş hasılatı sınırı (TL, GVK md. 48/2)', 304],
        ['esnafmuaf_birlikte', '1200000', 'Basit usul satış ve hizmet birlikte yapılırken toplam sınır (TL, GVK md. 48/3)', 305],
        ['esnafmuaf_internet', '1900000', 'Evde üretilen malların internetten satışında esnaf muaflığı hasılat sınırı (TL, GVK md. 9/10)', 306],
    ],
];
