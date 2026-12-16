<?php
declare(strict_types=1);

return [
    'slug' => 'asgari-kurumlar-vergisi-hesaplama',
    'name' => 'Asgari Kurumlar Vergisi Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Hesaplanan kurumlar vergisi, indirim ve istisnalar düşülmeden önceki kurum kazancının %10\'undan az olamaz; yurt içi asgari kurumlar vergisi bu alt sınırdır ve yıllık beyanda ya da geçici vergi döneminde devreye girip girmediği eşik matrahla birlikte görünür.',
    'content' => <<<'HTML'
<h2>Asgari kurumlar vergisi nedir?</h2>
<p>7524 sayılı Kanunla 5520 sayılı Kurumlar Vergisi Kanunu'na eklenen 32/C maddesine göre, 2025 ve sonraki hesap dönemlerinde hesaplanan kurumlar vergisi, <strong>indirim ve istisnalar düşülmeden önceki kurum kazancının %10'undan</strong> az olamaz. İndirim ve istisnalar düşülmeden önceki kurum kazancı, dönem sonu ticari bilanço kârına kanunen kabul edilmeyen giderlerin (KKEG) eklenmesiyle bulunur (md. 32/C-6). Hesaplanan vergi bu tutarın altında kalırsa aradaki fark eklenir ve asgari vergi tahakkuk eder. Hüküm geçici vergi dönemlerinde de uygulanır (md. 32/C-4).</p>
<p>Bu araç, beyannamenin tamamını değil, yalnızca karşılaştırmayı yapar: asgari vergi devrede mi, fark ne kadar ve matrah hangi tutarın altına inerse asgari vergi uygulanır. Oranlar, sitedeki kurumlar vergisi hesaplama aracının kullandığı güncel oranlardır.</p>

<h2>Asgari matrahtan düşülebilen ve düşülemeyen kalemler</h2>
<p>Asgari matrah hesabında kurum kazancından yalnızca 32/C-2'de sayılan istisna ve indirimler düşülür:</p>
<ul>
<li>Yurt içi iştirak kazançları ve emisyon primi gibi KVK md. 5/1'deki bazı istisnalar (fonların ve ortaklıkların taşınmaz kazançları hariç).</li>
<li>KVK md. 10/1-(g), (h), (i) ve (j) bentlerindeki indirimler (girişim sermayesi fonu ve korumalı işyeri indirimleri gibi).</li>
<li>Türk Uluslararası Gemi Sicili (4490 sayılı Kanun) ve serbest bölge (3218 sayılı Kanun) kazanç istisnaları.</li>
<li>Teknoloji geliştirme bölgesi kazanç istisnası (4691 sayılı Kanun) ile Ar-Ge ve tasarım indirimleri.</li>
<li>7582 sayılı Kanunla eklenen, 7412 sayılı Kanun md. 6/1-a kapsamındaki kazanç indirimi.</li>
</ul>
<p>Bağış ve yardımlar, sponsorluk harcamaları, yatırım indirimi, nakdi sermaye artışı faiz indirimi, yurt dışı şube ve yurt dışı inşaat kazançları gibi kalemler normal matrahı azaltır ama asgari matrahtan düşülemez. Yurt dışı iştirak kazançlarında tebliğ, yurt dışında ödenen vergi yüküne bağlı ayrı bir uygulama öngörür; bu kalemleri hangi alana gireceğinizi tebliğe göre belirleyin. İndirimli oran (ihracat 5 puan; üretim 2026'ya kadar 1 puan, 2027'den itibaren 12,5 puan) nedeniyle alınmayan vergi ise asgari vergiden düşülür (md. 32/C-3). 2027'den itibaren kıymetli maden rafinerileri, petrol rafinerileri, tütün mamulleri ve alkollü içki üreticileri üretim indiriminden yararlanamaz (7599 sayılı Kanun md. 11).</p>

<h2>Formül</h2>
<ul>
<li>Kurum kazancı = Ticari bilanço kârı + KKEG</li>
<li>Matrah = Kurum kazancı − asgari matrahtan da düşülen istisnalar − geçmiş yıl zararı − asgari matrahtan düşülemeyen istisna ve indirimler</li>
<li>Hesaplanan vergi = Matrah × %25 (veya %30) − indirimli oran nedeniyle alınmayan vergi</li>
<li>Asgari vergi = (Kurum kazancı − asgari matrahtan düşülen istisnalar − mahsup edilen geçmiş yıl zararı) × %10 − alınmayan vergi</li>
<li>Fark = max(0, Asgari vergi − Hesaplanan vergi); Eşik matrah = Asgari matrah × %10 ÷ %25</li>
</ul>
<p>Eşik matrah, asgari matrahı değiştirmeyen ek indirimlerle normal matrahın inebileceği en düşük tutardır. Matrah eşiğin altındaysa asgari vergi devrededir; eşiğin üstündeki kısım, asgari vergiye takılmadan kullanılabilecek ek indirim payını gösterir.</p>

<h2>Örnek hesaplama</h2>
<p>2026 hesap döneminde ticari bilanço kârı 20.000.000 TL, KKEG 1.000.000 TL olan genel orana tabi bir şirketin 3.000.000 TL yurt içi iştirak kazancı, 4.000.000 TL geçmiş yıl zararı ve 9.000.000 TL asgari matrahtan düşülemeyen indirimi (yatırım indirimi ve bağışlar) vardır.</p>
<table>
<thead><tr><th>Kalem</th><th>Zarar düşülür</th><th>Zarar düşülmez</th></tr></thead>
<tbody>
<tr><td>Kurum kazancı (20.000.000 + 1.000.000)</td><td>21.000.000,00 TL</td><td>21.000.000,00 TL</td></tr>
<tr><td>Matrah (21.000.000 − 3.000.000 − 4.000.000 − 9.000.000)</td><td>5.000.000,00 TL</td><td>5.000.000,00 TL</td></tr>
<tr><td>Hesaplanan kurumlar vergisi (%25)</td><td>1.250.000,00 TL</td><td>1.250.000,00 TL</td></tr>
<tr><td>Asgari matrah</td><td>14.000.000,00 TL</td><td>18.000.000,00 TL</td></tr>
<tr><td>Asgari kurumlar vergisi (%10)</td><td>1.400.000,00 TL</td><td>1.800.000,00 TL</td></tr>
<tr><td><strong>Fark (asgari vergi nedeniyle eklenen)</strong></td><td><strong>150.000,00 TL</strong></td><td><strong>550.000,00 TL</strong></td></tr>
<tr><td>Eşik matrah (asgari vergi ÷ %25)</td><td>5.600.000,00 TL</td><td>7.200.000,00 TL</td></tr>
</tbody>
</table>
<p>Zarar düşüldüğünde tahakkuk 1.400.000 TL'dir; efektif oran kurum kazancına göre %6,67'dir. Matrah eşiğin 600.000 TL altında kaldığı için, yatırım indirimi 600.000 TL daha az olsaydı asgari vergi devreye girmezdi. Düşülemeyen indirim 9.000.000 TL yerine 5.000.000 TL olsaydı matrah 9.000.000 TL, hesaplanan vergi 2.250.000 TL olur ve asgari vergiyi (1.400.000 TL) aştığı için fark çıkmazdı.</p>
<p>Geçici vergi örneği: 1. dönem kümülatif ticari kârı 3.000.000 TL ve asgari matrahtan düşülemeyen istisnası 2.000.000 TL olan şirkette hesaplanan geçici vergi 250.000 TL, asgari vergi 300.000 TL'dir; 50.000 TL fark eklenir.</p>

<h2>Geçmiş yıl zararı tartışması</h2>
<p>23 Seri No.lu Kurumlar Vergisi Genel Tebliği geçmiş yıl zararının asgari matrahtan düşülemeyeceğini öngörüyordu. Danıştay 3. Dairesi 25.11.2025 tarihli, E.2024/5700 K.2025/4831 sayılı kararla tebliğin bu kısımlarını iptal etti; GİB'in 2025 kurumlar vergisi beyanname programı da mahsup edilen zararı asgari matrahtan düşmektedir (01.04.2026 ek duyurusu). Araç bu nedenle varsayılan olarak zararı düşer; tebliğ görüşüyle karşılaştırmak için seçenek kaldırılabilir.</p>

<h2>Asgari vergi kimlere uygulanmaz?</h2>
<ul>
<li>Kanun (md. 32/C-5) yalnız ilk defa faaliyete başlayan kurumları sayar: faaliyete başlanan hesap döneminden itibaren üç hesap dönemi asgari vergi uygulanmaz.</li>
<li>Birleşme, devir, bölünme veya tür değişikliği yoluyla kurulan kurumların bu istisnadan yararlanamayacağı ile kazancı hasılat esasına göre belirlenen ve vergiden muaf kurumlara ilişkin açıklamalar Kurumlar Vergisi Genel Tebliği'nde (Seri No: 1; 23 Seri No.lu Tebliğ ile eklenen 32/C bölümü) yer alır.</li>
</ul>
<p>Araçta muafiyet seçeneği yoktur; muaf durumdaysanız sonuç yalnız karşılaştırma amaçlıdır. Payları ilk kez halka arz edilen kurumların 2 puanlık indirimi (md. 32/6) ve bundan doğan alınmayan verginin asgari vergiden düşülmesi bu araçta hesaplanmaz; bu durumda kurumlar vergisi aracını kullanın.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Eski teşvik belgelerinden kaynaklanan ve asgari vergiden düşülen indirimli vergi (32/C-3) araçta hesaplanmaz.</li>
<li>Asgari vergi kontrolü her geçici vergi döneminde kümülatif tutarlarla yeniden yapılır; bir dönemde devrede olması yıl sonunda da devrede olacağı anlamına gelmez.</li>
<li>Geçici vergi ve stopaj mahsubuyla ödenecek tutarı kurumlar vergisi ve geçici vergi araçlarında hesaplayın.</li>
</ul>

<p>Yıl içinde ödenen ve yıllık vergiden mahsup edilen tutarlar için <a href="/araclar/gecici-vergi-hesaplama">geçici vergi hesaplama</a>, hesaplanan kurumlar vergisinin bulunmasında önceki yıl zararlarının nasıl düşüldüğü için <a href="/araclar/gecmis-yil-zarari-mahsubu">geçmiş yıl zararı mahsubu</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 32 ve 32/C (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7524&amp;MevzuatTur=1&amp;MevzuatTertip=5">7524 sayılı Kanun</a> md. 36, <a href="https://www.resmigazete.gov.tr/eskiler/2024/08/20240802.htm">Resmî Gazete 02.08.2024</a>; 7582 sayılı Kanun değişiklikleri).</li>
<li>Kurumlar Vergisi Genel Tebliği (Seri No: 1) ile 23 Seri No.lu değişiklik tebliği; Danıştay 3. Daire 25.11.2025, E.2024/5700 K.2025/4831.</li>
</ul>
<p>Son kontrol tarihi 24.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Asgari kurumlar vergisi oranı kaç?', 'a' => '%10. İndirim ve istisnalar düşülmeden önceki kurum kazancının (ticari bilanço kârı + KKEG) %10\'u hesaplanır; 32/C-2\'de sayılan istisnalar bu matrahtan düşülebilir. Cumhurbaşkanı oranı sektör veya faaliyet bazında sıfıra kadar indirmeye ya da iki katına kadar artırmaya yetkilidir.'],
        ['q' => 'Asgari kurumlar vergisi devreye girip girmediğini nasıl anlarım?', 'a' => 'Hesaplanan kurumlar vergisini asgari vergiyle karşılaştırın. Pratik kontrol: normal matrah, asgari vergi tutarının %25\'e bölünmesiyle bulunan eşik matrahtan küçükse asgari vergi devrededir (genel orana tabi, indirimli oran kullanmayan kurumlar için).'],
        ['q' => 'Bağış ve sponsorluk indirimi asgari matrahtan düşülür mü?', 'a' => 'Hayır. Bağış ve yardımlar ile sponsorluk harcamaları normal matrahtan düşülür, asgari matrahtan düşülemez. Bu indirimler büyüdükçe asgari verginin devreye girme olasılığı artar.'],
        ['q' => 'Geçmiş yıl zararı asgari kurumlar vergisinden düşülür mü?', 'a' => 'Tebliğ düşülmeyeceğini öngörüyordu; Danıştay 3. Dairesi 25.11.2025 tarihli kararla bu hükmü iptal etti ve GİB 2025 beyanname programı mahsup edilen zararı asgari matrahtan düşmektedir. Araçta iki yöntem de seçilebilir.'],
        ['q' => 'Asgari kurumlar vergisi geçici vergide uygulanır mı?', 'a' => 'Evet, KVK md. 32/C-4 uyarınca her geçici vergi döneminde kümülatif kurum kazancının %10\'u ile hesaplanan geçici vergi karşılaştırılır.'],
    ],
];
