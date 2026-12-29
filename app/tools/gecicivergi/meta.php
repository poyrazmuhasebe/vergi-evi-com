<?php
declare(strict_types=1);

return [
    'slug' => 'gecici-vergi-hesaplama',
    'name' => 'Geçici Vergi Hesaplama',
    'menu_label' => 'Geçici Vergi',
    'short_desc' => 'Kümülatif dönem kârından gerçek kişi (%15) ve kurumlar (%25/%30) için geçici vergiyi bulur; asgari kurumlar vergisi kontrolünü ve son ödeme günlerini ekler.',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'calendar',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Yıl içinde dönem dönem yıl başından biriken kâr üzerinden ödenen geçici vergi, yıllık vergiye mahsup edilmek üzere peşin ödenir; her dönemde önceki dönemlerde ödenen tutar düşülür. 2025 ve 2026 yılları seçilebilir.',
    'content' => <<<'HTML'
<h2>Geçici vergi nedir?</h2>
<p>Geçici vergi, ticari kazanç veya serbest meslek kazancı elde eden gelir vergisi mükelleflerinin ve kurumlar vergisi mükelleflerinin, yıllık vergiye mahsup edilmek üzere yıl içinde peşin ödediği vergidir. Gelir vergisi yönünden dayanağı 193 sayılı Gelir Vergisi Kanunu'nun (GVK) mükerrer 120. maddesi, kurumlar vergisi yönünden 5520 sayılı Kurumlar Vergisi Kanunu'nun (KVK) 32. maddesidir. Basit usulde vergilendirilenler, zirai kazanç sahipleri ve yalnızca ücret, kira veya menkul sermaye iradı elde edenler geçici vergi ödemez.</p>
<p>Geçici vergi üçer aylık dönemler hâlinde ve <strong>kümülatif</strong> olarak hesaplanır: 1. dönem Ocak–Mart, 2. dönem Ocak–Haziran, 3. dönem Ocak–Eylül, 4. dönem Ocak–Aralık kazancını kapsar. 7338 sayılı Kanun 2022–2024 yıllarında 4. dönem geçici vergiyi kaldırmıştı; 7566 sayılı Kanun (RG 19.12.2025) ile 01.01.2025 tarihinden itibaren başlayan dönemlerden geçerli olmak üzere dört dönemli uygulamaya dönüldü. Bu yüzden 2025 yılının 4. dönemi için de beyanname verilir.</p>

<h2>Geçici vergi nasıl hesaplanır?</h2>
<ol>
<li>Yıl başından dönem sonuna kadarki ticari bilanço kârına (veya zararına) kanunen kabul edilmeyen giderler (KKEG) eklenir.</li>
<li>İstisna ve indirimler, ardından mahsup edilecek geçmiş yıl zararları düşülür. Kalan tutar geçici vergi matrahıdır; sonuç negatifse matrah sıfırdır.</li>
<li>Matraha oran uygulanır. Gerçek kişilerde oran, GVK md. 103 tarifesinin ilk gelir dilimine uygulanan orandır (2025 ve 2026 için %15); artan oranlı tarife uygulanmaz. Kurumlarda o dönemin kurumlar vergisi oranı uygulanır.</li>
<li>Kurumlarda hesaplanan vergi, aynı dönemin asgari kurumlar vergisiyle karşılaştırılır; büyük olan esas alınır (KVK md. 32/C-4).</li>
<li>Bulunan kümülatif vergiden önceki dönemlerde ödenen geçici vergi ve dönem başından itibaren kesilen stopajlar düşülür. Sonuç pozitifse ödenir; negatifse bu dönem ödeme çıkmaz ve fark iade edilmez.</li>
</ol>

<h2>Oranlar</h2>
<table>
<thead><tr><th>Mükellef</th><th>Geçici vergi oranı</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Gerçek kişi (ticari kazanç, serbest meslek kazancı)</td><td>%15 (tarifenin ilk dilim oranı)</td><td>GVK mük. md. 120, md. 103</td></tr>
<tr><td>Kurum (genel oran)</td><td>%25</td><td>KVK md. 32/1-2</td></tr>
<tr><td>Finansal kurumlar, tasarruf finansman şirketleri, YİD/KÖİ sözleşme tarafı şirketler</td><td>%30</td><td>KVK md. 32/1-2</td></tr>
<tr><td>İhracat kazancı / sanayi sicil belgeli üretim kazancı / ilk kez halka arz</td><td>5 / 1 / 2 puan indirimli (2025–2026)</td><td>KVK md. 32/6, 32/7, 32/8</td></tr>
<tr><td>Sanayi sicil belgeli ve zirai üretim kazancı (2027 ve sonrası; ihraç edilen ürünlerin kazancı dahil, ayrıca ihracat indirimi yok; kıymetli maden rafinerileri, petrol rafinerileri, tütün mamulleri ve alkollü içki üreticileri hariç)</td><td>12,5 puan indirimli: %12,5 (halka arz indirimiyle %10,5)</td><td>KVK md. 32/8 (7582 sayılı Kanun; istisna sektörler 7599 sayılı Kanun md. 11); 26 Seri No.lu KVK Genel Tebliği</td></tr>
<tr><td>Yurt içi asgari kurumlar vergisi</td><td>%10</td><td>KVK md. 32/C</td></tr>
</tbody>
</table>
<p>Gerçek kişilerin yıllık beyannamesinde artan oranlı tarife uygulanır; yıl içinde ödenen geçici vergi hesaplanan gelir vergisinden mahsup edilir.</p>

<h2>Örnek hesaplama</h2>
<p>Genel orana (%25) tabi bir şirketin 2026 yılında kümülatif geçici vergi matrahları sırasıyla 1.000.000 TL, 2.500.000 TL, 2.000.000 TL ve 4.000.000 TL olsun. KKEG, istisna, geçmiş yıl zararı ve stopaj yoktur; asgari kurumlar vergisi (%10) her dönem hesaplanan verginin altında kalır.</p>
<table>
<thead><tr><th>Dönem</th><th>Kümülatif matrah</th><th>Hesaplanan (%25)</th><th>Önceki dönemlerde ödenen</th><th>Ödenecek</th><th>Ödeme son günü</th></tr></thead>
<tbody>
<tr><td>1. dönem (Ocak–Mart)</td><td>1.000.000,00 TL</td><td>250.000,00 TL</td><td>0,00 TL</td><td>250.000,00 TL</td><td>18.05.2026</td></tr>
<tr><td>2. dönem (Ocak–Haziran)</td><td>2.500.000,00 TL</td><td>625.000,00 TL</td><td>250.000,00 TL</td><td>375.000,00 TL</td><td>17.08.2026</td></tr>
<tr><td>3. dönem (Ocak–Eylül)</td><td>2.000.000,00 TL</td><td>500.000,00 TL</td><td>625.000,00 TL</td><td>0,00 TL</td><td>17.11.2026</td></tr>
<tr><td>4. dönem (Ocak–Aralık)</td><td>4.000.000,00 TL</td><td>1.000.000,00 TL</td><td>625.000,00 TL</td><td>375.000,00 TL</td><td>17.02.2027</td></tr>
</tbody>
</table>
<p>3. dönemde kümülatif kâr azaldığı için hesaplanan vergi önceki ödemelerin altında kalır; ödeme çıkmaz ve fazla ödenen 125.000 TL geri alınmaz, yıl sonunda yıllık beyannameden mahsup edilir. 17 Mayıs 2026 pazar gününe denk geldiği için 1. dönemin son günü 18 Mayıs 2026'ya kayar (VUK md. 18).</p>
<p>Gerçek kişi örneği: ilk üç ayın ticari kazancı 600.000 TL olan bir esnafın 1. dönem geçici vergisi 600.000 × %15 = 90.000 TL'dir. Altı aylık kümülatif kazanç 1.400.000 TL olursa hesaplanan vergi 210.000 TL, önceki dönemde ödenen 90.000 TL düşüldükten sonra 2. dönemde ödenecek tutar 120.000 TL'dir. Aynı kişiden 1. dönemde 30.000 TL, altı ay sonunda toplam 50.000 TL stopaj kesilmişse ödemeler 60.000 TL ve 100.000 TL olur.</p>
<p>Asgari vergi örneği: 1. dönem ticari kârı 3.000.000 TL olan ve 2.000.000 TL asgari matrahtan düşülemeyen istisnası bulunan bir şirkette matrah 1.000.000 TL, hesaplanan vergi 250.000 TL'dir. Asgari vergi 3.000.000 × %10 = 300.000 TL olduğundan geçici vergi 300.000 TL tahakkuk eder; 50.000 TL fark asgari vergiden kaynaklanır.</p>

<h2>Beyan ve ödeme günleri</h2>
<p>Geçici vergi, dönemi izleyen ikinci ayın 17'sine kadar ödenir; 4. dönemin ödemesi izleyen yılın Şubat ayında yapılır. Kanunda beyan ayın 14'ü, ödeme 17'sidir; GİB uygulamasında beyan da 17'sine kadar verilir (GVK mük. md. 120). Son gün hafta sonuna veya resmî tatile denk gelirse süre izleyen ilk iş gününe uzar (VUK md. 18). 2025 yılı için ödeme son günleri 20.05.2025, 18.08.2025, 17.11.2025 ve 17.02.2026; 2026 yılı için 18.05.2026, 17.08.2026, 17.11.2026 ve 17.02.2027'dir. Süre uzatımı duyurularını ayrıca takip edin.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Yanılma payı: geçici vergi %10'u aşan oranda eksik beyan edilirse eksik beyan edilen kısım için vergi ziyaı cezası ve gecikme faizi uygulanır; %10'a kadar eksiklik için ceza yoktur. Uygulamada oran beyan edilmesi gereken matrah üzerinden değerlendirilir. 4. dönem matrahı ile yıllık beyan arasındaki farkları da bu açıdan kontrol edin.</li>
<li>Hasılatının tamamını elektronik ücret toplama sistemiyle elde eden şehir içi yolcu taşımacıları ve taksi mali cihazla belgeleyen taksiciler talep ederse vergiye tabi kazanç gayrisafi hasılatın %10'udur, gider düşülmez; hasılat, KDV'de de hasılat esasını seçende KDV dahil, ötekilerde KDV hariç alınır (GVK md. 113; 336 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261218-7.htm">RG 18.12.2026, sayı 33464</a>)). Bu usul araçta yoktur.</li>
<li>Dönem zararı ayrıca devretmez; kümülatif hesapta sonraki dönemin kazancında kendiliğinden yer alır. Geçmiş yıl zararları geçici vergi matrahından indirilebilir.</li>
<li>Asgari kurumlar vergisinde geçmiş yıl zararının asgari matrahtan düşülmemesine ilişkin tebliğ hükümleri Danıştay 3. Dairesinin 25.11.2025 tarihli, E.2024/5700 K.2025/4831 sayılı kararıyla iptal edildi. Araç varsayılan olarak o dönem mahsup edilen zararı asgari matrahtan da düşer; tebliğ görüşüyle hesap için seçenek kaldırılabilir.</li>
<li>Faaliyete başlanan ilk üç hesap dönemi ve hasılat esaslı kazanç tespiti gibi istisnalarda asgari vergi uygulanmaz; araçta bu durum ayrıca seçilir.</li>
<li>İndirimli oranların (ihracat, üretim, halka arz) geçici vergi dönemlerinde uygulanması tebliğ ve idari görüşlerle şekillenmiştir; uygulamayı beyan öncesi teyit edin.</li>
<li>Geçici vergi beyannamesinde mahsup edilemeyen stopaj ve geçici vergi iade edilmez; yıllık gelir veya kurumlar vergisi beyannamesinde mahsup edilir, kalan tutar talep üzerine iade edilir. Mahsup süresi geçmiş geçici vergi kesinleşirse terkin edilir.</li>
<li>Yatırım teşvik belgeli indirimli vergi, yurt dışı vergi mahsubu, özel hesap dönemi ve gerçek kişilerde istisnalı kazançlar ayrıca değerlendirilmelidir. Sonuç tahminidir.</li>
</ul>

<p>Yıl sonundaki vergi ve ödenen geçici verginin mahsubu için <a href="/araclar/kurumlar-vergisi-hesaplama">kurumlar vergisi hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 103 ve mükerrer md. 120.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 32 ve 32/C (asgari kurumlar vergisi, geçici vergi dönemlerinde de uygulanır: 32/C-4).</li>
<li>7566 sayılı Kanun md. 2 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251219.htm">RG 19.12.2025, sayı 33112</a>): 4. geçici vergi döneminin yeniden uygulanması.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 18 (sürenin tatil gününe rastlaması).</li>
<li>Gelir İdaresi Başkanlığı, Kurumlar Vergisi rehberi (asgari kurumlar vergisinin geçici vergide uygulanması).</li>
</ul>
<p>Son kontrol tarihi 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Geçici vergi oranı 2026\'da kaç?', 'a' => 'Gerçek kişiler (ticari ve serbest meslek kazancı) için %15\'tir; bu oran gelir vergisi tarifesinin ilk dilim oranıdır ve matrah ne kadar yüksek olursa olsun değişmez. Kurumlarda genel oran %25, finansal kurumlar, tasarruf finansman şirketleri ve YİD/KÖİ sözleşme tarafı şirketlerde %30\'dur.'],
        ['q' => 'Geçici vergi kaç dönem? 4. dönem geçici vergi var mı?', 'a' => 'Evet. 7566 sayılı Kanunla 01.01.2025 tarihinden itibaren başlayan dönemlerden geçerli olmak üzere geçici vergi yeniden dört dönem olarak uygulanıyor. 2022–2024 yıllarında 4. dönem beyannamesi verilmiyordu. 2025 yılının 4. dönemi için son gün 17.02.2026, 2026 yılının 4. dönemi için 17.02.2027\'dir.'],
        ['q' => 'Geçici vergi ne zaman ödenir?', 'a' => 'Geçici vergi dönemi izleyen ikinci ayın 17\'sine kadar ödenir. Kanunda beyan ayın 14\'ü, ödeme 17\'sidir; GİB uygulamasında beyan da 17\'sine kadar verilir. Son gün hafta sonuna veya resmî tatile denk gelirse ilk iş gününe kayar. 2026 için ödeme son günleri 18.05.2026, 17.08.2026, 17.11.2026 ve 17.02.2027\'dir.'],
        ['q' => 'Asgari kurumlar vergisi geçici vergide uygulanır mı?', 'a' => 'Evet. KVK md. 32/C-4 uyarınca asgari kurumlar vergisi geçici vergi dönemlerinde de uygulanır. Her dönem kümülatif kurum kazancının %10\'u hesaplanır; geçici vergi bu tutarın altındaysa asgari vergi ödenir. Asgari vergiden muaf olanlar (ör. faaliyete başlanan ilk üç hesap dönemi) için uygulanmaz.'],
        ['q' => 'Önceki dönemde ödenen geçici vergi fazla çıkarsa ne olur?', 'a' => 'Kümülatif kazanç azaldığında hesaplanan vergi önceki ödemelerin altında kalabilir. Bu durumda o dönem ödeme çıkmaz, fark geçici vergi beyannamesinde iade edilmez. Yıl içinde ödenen geçici vergiler yıllık beyannamede hesaplanan vergiden mahsup edilir; mahsup edilemeyen kısım süresinde talep edilirse iade edilir.'],
        ['q' => 'Geçici vergide %10 yanılma payı nedir?', 'a' => 'Geçici vergi %10\'u aşan oranda eksik beyan edilirse eksik kısım için vergi ziyaı cezası ve gecikme faizi uygulanır. %10\'a kadar eksik beyan için ceza söz konusu olmaz. Uygulamada oran, beyan edilmesi gereken matrah üzerinden değerlendirilir.'],
    ],
    'settings' => [],
];
