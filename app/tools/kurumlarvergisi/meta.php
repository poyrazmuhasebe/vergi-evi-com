<?php
declare(strict_types=1);

return [
    'slug' => 'kurumlar-vergisi-hesaplama',
    'name' => 'Kurumlar Vergisi Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Kurumlar vergisi, ticari bilanço kârından başlayıp beyannamedeki sırayla bulunan matraha %25 ya da %30 oranla uygulanır; %10 asgari kurumlar vergisi ve mahsuplar da aynı sırada hesaba girer. 2025, 2026 ve 2027 hesap dönemleri seçilebilir.',
    'content' => <<<'HTML'
<h2>Kurumlar vergisi nasıl hesaplanır?</h2>
<p>Kurumlar vergisi, sermaye şirketleri, kooperatifler ve diğer kurumların bir hesap döneminde elde ettiği kurum kazancı üzerinden alınır (5520 sayılı Kurumlar Vergisi Kanunu, KVK). Hesap, ticari bilanço kâr ya da zararından başlar ve beyannamedeki sırayla matraha ulaşılır.</p>
<ol>
<li>Ticari bilanço kârına (veya zararına) kanunen kabul edilmeyen giderler (KKEG) eklenir. Bu tutar, indirim ve istisnalar düşülmeden önceki kurum kazancıdır.</li>
<li>Zarar olsa dahi indirilecek istisna ve indirimler düşülür (ör. yurt içi iştirak kazançları, emisyon primi, taşınmaz ve iştirak hissesi satış kazancı istisnası).</li>
<li>Sonuç pozitifse son beş yılın geçmiş yıl zararları, ardından yalnız kazanç varsa indirilebilen istisna ve indirimler (Ar-Ge, bağış ve yardımlar, yatırım indirimi vb.) düşülür. Kalan tutar kurumlar vergisi matrahıdır.</li>
<li>Matraha kurumun oranı uygulanır; indirimli oranlar yalnız ilgili kazanç payına uygulanır.</li>
<li>Hesaplanan vergi, yurt içi asgari kurumlar vergisiyle karşılaştırılır ve büyük olan tahakkuk eder. Yıl içinde ödenen geçici vergi ve kesilen stopajlar mahsup edilir; kalan ödenir, fazlası iade edilir.</li>
</ol>

<h2>Oranlar (2025–2027 hesap dönemleri)</h2>
<table>
<thead><tr><th>Uygulama</th><th>Oran</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Genel oran</td><td>%25</td><td>KVK md. 32/1</td></tr>
<tr><td>Finansal kurumlar: bankalar, finansal kiralama, faktoring ve finansman şirketleri, ödeme ve elektronik para kuruluşları, yetkili döviz müesseseleri, varlık yönetim şirketleri, sermaye piyasası kurumları, sigorta, reasürans ve emeklilik şirketleri</td><td>%30</td><td>KVK md. 32/1</td></tr>
<tr><td>6361 sayılı Kanun kapsamındaki tasarruf finansman şirketleri</td><td>%30</td><td>KVK md. 32/1</td></tr>
<tr><td>3996 sayılı Kanun kapsamında yap-işlet-devret ve 6428 sayılı Kanun kapsamında kamu özel iş birliği modeliyle gerçekleştirilen projelerde sözleşmenin tarafı olan şirketler (2025 ve sonraki dönem kazançları)</td><td>%30</td><td>KVK md. 32/1 (7524 sayılı Kanun md. 35, RG 02.08.2024)</td></tr>
<tr><td>İhracat kazancı</td><td>5 puan indirimli</td><td>KVK md. 32/7</td></tr>
<tr><td>Sanayi sicil belgeli üretim kazancı, 2025 ve 2026 (ihracata isabet eden kısım hariç)</td><td>1 puan indirimli</td><td>KVK md. 32/8 (7351 sayılı Kanun)</td></tr>
<tr><td>Sanayi sicil belgeli ve fiilen üretim yapan kurumların münhasıran üretimden, zirai üretim yapan kurumların münhasıran zirai üretimden elde ettikleri kazanç, 2027 ve sonrası (ihraç edilen ürünlerin kazancı dahil; bu kazanca ayrıca ihracat indirimi uygulanmaz). Kıymetli maden rafinerileri, petrol rafinerileri, tütün mamulleri ve alkollü içki üreticileri hariç</td><td>12,5 puan indirimli: %12,5 (halka arz indirimiyle %10,5)</td><td>KVK md. 32/8 (7582 sayılı Kanun md. 8, RG 04.06.2026; istisna sektörler 7599 sayılı Kanun md. 11, RG 10.12.2026); 26 Seri No.lu KVK Genel Tebliği (RG 04.07.2026)</td></tr>
<tr><td>Payları ilk kez halka arz edilen kurumlar (5 hesap dönemi; finansal kurumlar hariç; tasarruf finansman şirketleri ile YİD/KÖİ şirketleri hariç listesinde yer almaz)</td><td>2 puan indirimli</td><td>KVK md. 32/6</td></tr>
<tr><td>Yurt içi asgari kurumlar vergisi</td><td>%10</td><td>KVK md. 32/C</td></tr>
</tbody>
</table>

<h2>Formül</h2>
<ul>
<li>Matrah = Ticari kâr + KKEG − zarar olsa dahi indirilecekler − geçmiş yıl zararları − diğer istisna ve indirimler</li>
<li>Hesaplanan vergi = Matrah × oran − (matrahtaki ihracat payı × 5 puan + matrahtaki üretim payı × üretim puanı (2026'ya kadar 1, 2027'den itibaren 12,5) + halka arz için matrah × 2 puan)</li>
<li>Matrahtaki ihracat (üretim) payı = Matrah × (ihracat (üretim) kazancı ÷ ticari bilanço kârı); pay ilgili kazancı aşamaz</li>
<li>Asgari vergi = (Ticari kâr + KKEG − asgari matrahtan düşülebilen istisnalar − mahsup edilen geçmiş yıl zararı) × %10 − indirimli oran nedeniyle alınmayan vergi</li>
<li>Tahakkuk eden vergi = Hesaplanan vergi ile asgari verginin büyüğü</li>
<li>Ödenecek = Tahakkuk eden vergi − geçici vergi − stopajlar</li>
</ul>
<p>İndirimli oranlar en fazla matrah kadar uygulanır: geçmiş yıl zararları matrahı küçülttüyse ihracat kazancının matrahı aşan kısmına indirim uygulanmaz. Asgari vergiden düşülen "alınmayan vergi" de bu sınırla hesaplanan tutardır.</p>
<p>İhracat ve üretim alanlarına kazancın kendisi değil, <strong>matrah içindeki payı</strong> yazılır. Bu pay uygulamada oranlamayla bulunur: İndirimli orana tabi matrah = Kurumlar vergisi matrahı × (İhracat kazancı ÷ Ticari bilanço kârı); üretim kazancı için de aynı oranlama yapılır. Örneğin ticari bilanço kârı 10.000.000 TL, bunun 4.000.000 TL'si ihracat kazancı ve matrahı 7.500.000 TL olan şirkette ihracat alanına 7.500.000 × (4.000.000 ÷ 10.000.000) = 3.000.000 TL yazılır.</p>

<h2>Örnek hesaplama</h2>
<p>2026 hesap döneminde ticari bilanço kârı 10.000.000 TL, KKEG 500.000 TL, geçmiş yıl zararı 2.000.000 TL ve asgari matrahtan düşülemeyen istisna ve indirimleri 6.000.000 TL olan, genel orana tabi bir şirket yıl içinde 600.000 TL geçici vergi ödemiştir. Tabloda geçmiş yıl zararının asgari matrahtan düşüldüğü (Danıştay iptal kararı) ve düşülmediği (tebliğ görüşü) iki hesap yan yanadır.</p>
<table>
<thead><tr><th>Kalem</th><th>Zarar düşülür</th><th>Zarar düşülmez</th></tr></thead>
<tbody>
<tr><td>Kurum kazancı (10.000.000 + 500.000)</td><td>10.500.000,00 TL</td><td>10.500.000,00 TL</td></tr>
<tr><td>Geçmiş yıl zararı</td><td>−2.000.000,00 TL</td><td>−2.000.000,00 TL</td></tr>
<tr><td>Diğer istisna ve indirimler</td><td>−6.000.000,00 TL</td><td>−6.000.000,00 TL</td></tr>
<tr><td>Kurumlar vergisi matrahı</td><td>2.500.000,00 TL</td><td>2.500.000,00 TL</td></tr>
<tr><td>Hesaplanan kurumlar vergisi (%25)</td><td>625.000,00 TL</td><td>625.000,00 TL</td></tr>
<tr><td>Asgari vergi matrahı</td><td>8.500.000,00 TL</td><td>10.500.000,00 TL</td></tr>
<tr><td>Asgari kurumlar vergisi (%10)</td><td>850.000,00 TL</td><td>1.050.000,00 TL</td></tr>
<tr><td>Tahakkuk eden vergi (büyük olan)</td><td>850.000,00 TL</td><td>1.050.000,00 TL</td></tr>
<tr><td>Mahsup edilen geçici vergi</td><td>−600.000,00 TL</td><td>−600.000,00 TL</td></tr>
<tr><td><strong>Ödenecek kurumlar vergisi</strong></td><td><strong>250.000,00 TL</strong></td><td><strong>450.000,00 TL</strong></td></tr>
</tbody>
</table>
<p>Asgari matrahtan düşülemeyen indirimler matrahı küçülttüğü için iki yöntemde de asgari vergi devreye girer; eklenen fark zarar düşüldüğünde 225.000 TL, düşülmediğinde 425.000 TL'dir. Aynı şirketin indirimleri olmasaydı ve geçmiş yıl zararı 8.000.000 TL olsaydı matrah yine 2.500.000 TL ve hesaplanan vergi 625.000 TL olurdu: zarar düşüldüğünde asgari vergi 2.500.000 × %10 = 250.000 TL'de kaldığından fark çıkmaz, düşülmediğinde ise asgari vergi 1.050.000 TL'ye ulaşır ve 425.000 TL fark eklenir.</p>
<p>2027 üretim örneği (26 Seri No.lu tebliğdeki örnek): ticari bilanço kârı 2.000.000 TL (1.400.000 TL'si sanayi sicil belgeli üretimden), KKEG 500.000 TL, geçmiş yıl zararı 1.200.000 TL ise matrah 1.300.000 TL, üretim payı 1.300.000 × (1.400.000 ÷ 2.000.000) = 910.000 TL olur. Vergi 910.000 × %12,5 + 390.000 × %25 = 113.750 + 97.500 = 211.250 TL'dir; araçta %25 ile 325.000 TL hesaplanır, 910.000 × 12,5 puan = 113.750 TL alınmayan vergi düşülür. Asgari vergi (zarar düşüldüğünde) 130.000 − 113.750 = 16.250 TL'de kaldığından 211.250 TL tahakkuk eder. Aynı şirket ilk kez halka arz edilmiş olsaydı üretim payı %10,5, kalan matrah %23 ile vergilenirdi.</p>
<p>Geçmiş yıl zararı olmayan ihracatçı örneği: kâr 8.000.000 TL, KKEG 200.000 TL ve matrah içindeki ihracat kazancı payı 5.000.000 TL ise matrah 8.200.000 TL, %25 vergi 2.050.000 TL, ihracat indirimi 250.000 TL, hesaplanan vergi 1.800.000 TL olur; asgari vergi 820.000 − 250.000 = 570.000 TL'de kaldığından 1.800.000 TL tahakkuk eder.</p>

<h2>Asgari kurumlar vergisi kimlere uygulanmaz?</h2>
<p>Faaliyete başlanan hesap döneminden itibaren ilk üç hesap dönemi (birleşme, devir, bölünme veya tür değişikliğiyle kurulanlar hariç), kazancı GVK md. 113 kapsamında hasılat esasına göre belirlenen kurumlar ve vergiden muaf kurumlar asgari vergiye tabi değildir. Asgari matrahtan düşülebilen istisna ve indirimler kanunda sayılıdır (yurt içi iştirak kazançları, emisyon primi, teknoloji geliştirme bölgesi ve Ar-Ge kazançları, yurt dışı kaynaklı istisnalar (KVK 5/1-b, c, h vb.) gibi; 7582 sayılı Kanunla eklemeler yapılmıştır). Bu tutarları araçta ayrı alana girin.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Geçmiş yıl zararının asgari matrahtan düşülemeyeceğine ilişkin 23 Seri No.lu Kurumlar Vergisi Genel Tebliği hükümleri (32.5.4 ve 32.5.6 bölümleri), Danıştay 3. Dairesinin 25.11.2025 tarihli, E.2024/5700 K.2025/4831 sayılı kararıyla iptal edilmiştir (öncesinde 10.02.2025 tarihli yürütmeyi durdurma kararı ve VDDK'nin 09.04.2025 tarihli itiraz reddi). Araç bu nedenle normal hesapta mahsup edilen zararı asgari matrahtan da düşer; tebliğ henüz düzeltilmediği için tebliğ görüşüyle hesap da seçilebilir. GİB 2025 kurumlar vergisi beyanname programı da geçmiş yıl zararını asgari matrahtan düşmektedir (01.04.2026 ek duyurusu).</li>
<li>Eski teşvik belgelerinde yatırıma katkı tutarı kullanımından kaynaklanan ve asgari kurumlar vergisinden düşülen vergi (KVK md. 32/C-3) araçta hesaplanmaz.</li>
<li>2027 ve sonraki dönemlerde sanayi sicil belgeli ve fiilen üretim yapan kurumların münhasıran üretim faaliyetinden (zirai üretim yapan kurumların münhasıran zirai üretimden) elde ettikleri kazançlara %12,5 oran uygulanır ve bu kazanca ihracat indirimi ayrıca uygulanmaz (KVK md. 32/8, 7582 sayılı Kanun). 26 Seri No.lu tebliğ bunu genel orandan 12,5 puan indirim olarak uygular; halka arz indirimi önce uygulandığından halka arz edilen kurumda oran %10,5'tir. Ticari kârın yalnız bir kısmı üretimden geliyorsa indirim, matrahın üretim kazancı ÷ ticari bilanço kârı oranındaki kısmına uygulanır; birden fazla üretim faaliyetinin kâr ve zararları birlikte değerlendirilir, toplamı zararsa indirim yoktur.</li>
<li>7599 sayılı Kanunun 11. maddesi (Resmî Gazete 10.12.2026, sayı 33456) kıymetli maden rafinerileri, petrol rafinerileri, tütün mamulleri ve alkollü içki üreticilerini md. 32/8'deki %12,5 oranın kapsamı dışına çıkardı. Değişiklik 2027 ve sonraki dönem kazançlarına uygulanır (özel hesap döneminde 2027'de başlayan dönem). Araç sektör ayrımı yapmaz; bu kurumlarda üretim kazancı alanını boş bırakın.</li>
<li>%30 oranlı kurumların (finansal kurumlar, tasarruf finansman ve YİD/KÖİ şirketleri) 2027 ve sonrası üretim kazancına uygulanacak oran netleşmemiştir: kanun oranı %12,5 olarak belirlerken tebliğ 12,5 puan indirimden söz eder ve yalnız %25 oranlı örnek verir. Araç bu durumda hesap yapmaz.</li>
<li>Yatırım teşvik belgeli indirimli vergi (KVK md. 32/A), yurt dışı vergi mahsubu ve özel hesap dönemleri hesaba katılmaz; sonuç tahminidir. Beyanname öncesi sonucu mali müşavirinizle kontrol edin.</li>
<li>Beyanname, hesap dönemini izleyen dördüncü ayın sonuna kadar verilir ve vergi aynı süre içinde ödenir; takvim yılında son gün 30 Nisan'dır.</li>
</ul>

<p>Asgari vergi karşılaştırmasının ayrıntısı <a href="/araclar/asgari-kurumlar-vergisi-hesaplama">asgari kurumlar vergisi hesaplama</a>, yabancı kaynak giderlerinin kanunen kabul edilmeyen kısmı <a href="/araclar/finansman-gider-kisitlamasi-hesaplama">finansman gider kısıtlaması hesaplama</a> aracındadır.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 6, 9, 10, 11, 32, 32/C, 34; 7456, 7524 ve 7582 sayılı Kanunlar.</li>
<li>Kurumlar Vergisi Genel Tebliği (Seri No: 1) ile 23 ve 26 Seri No.lu değişiklik tebliğleri.</li>
</ul>
<p>Son kontrol tarihi 05.12.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Kurumlar vergisi oranı 2026\'da kaç?', 'a' => 'Genel oran %25\'tir. Bankalar, finansal kiralama, faktoring ve finansman şirketleri, ödeme ve elektronik para kuruluşları, yetkili döviz müesseseleri, varlık yönetim şirketleri, sermaye piyasası kurumları, sigorta, reasürans ve emeklilik şirketleri için oran %30\'dur. Tasarruf finansman şirketleri ile 3996 sayılı Kanun kapsamında yap-işlet-devret ve 6428 sayılı Kanun kapsamında kamu özel iş birliği projelerinde sözleşmenin tarafı olan şirketler de %30 orana tabidir; bu kurumlar halka arz indiriminin hariç listesinde yer almadığı için 2 puanlık indirimden yararlanabilir.'],
        ['q' => 'Asgari kurumlar vergisi nasıl hesaplanır?', 'a' => 'İndirim ve istisnalar düşülmeden önceki kurum kazancının (ticari kâr + KKEG) %10\'u hesaplanır; kanunda sayılan bazı istisnalar bu matrahtan düşülebilir. Araç varsayılan olarak normal hesapta mahsup edilen geçmiş yıl zararını da asgari matrahtan düşer (Danıştay 3. Dairesinin 25.11.2025 tarihli iptal kararı); tebliğ görüşüyle hesap için bu seçenek kaldırılabilir. İndirimli oran nedeniyle alınmayan vergi asgari vergiden düşülür. Hesaplanan vergi bu tutardan azsa asgari vergi ödenir.'],
        ['q' => 'Geçmiş yıl zararı asgari kurumlar vergisinden düşülür mü?', 'a' => '23 Seri No.lu tebliğe göre düşülmüyordu; Danıştay 3. Dairesi 25.11.2025 tarihli, E.2024/5700 K.2025/4831 sayılı kararla tebliğin bu kısımlarını iptal etti. Bu karara göre normal hesapta mahsup edilen geçmiş yıl zararı asgari vergi matrahından da düşülür. GİB 2025 kurumlar vergisi beyanname programı da geçmiş yıl zararını asgari matrahtan düşmektedir (01.04.2026 ek duyurusu). Tebliğ henüz düzeltilmediği için araçta iki yöntem de seçilebilir.'],
        ['q' => 'İhracat kazancında kurumlar vergisi oranı kaç?', 'a' => 'Münhasıran ihracattan elde edilen kazanca 5 puan indirimli oran uygulanır; genel orana tabi kurumda bu kazanç %20 ile vergilenir. 2026\'ya kadar üretim kazancının ihracata isabet eden kısmına ayrıca 1 puanlık üretim indirimi uygulanmaz. 2027\'den itibaren ise kurumun kendi ürettiği malların ihracat kazancı %12,5 oranlı üretim kazancı sayılır ve bu kazanca ayrıca 5 puan ihracat indirimi uygulanmaz; 5 puan indirim, üretim kapsamı dışındaki ihracat kazancına uygulanır.'],
        ['q' => '2027\'de üretim kazancında kurumlar vergisi oranı kaç?', 'a' => '7582 sayılı Kanunla değişen KVK md. 32/8\'e göre 2027 ve sonraki vergilendirme dönemlerinde sanayi sicil belgesine sahip ve fiilen üretim yapan kurumların münhasıran üretim faaliyetinden, zirai üretim yapan kurumların da münhasıran zirai üretimden elde ettikleri kazançlara %12,5 oran uygulanır. 26 Seri No.lu tebliğe göre indirim matrahın üretim kazancı ÷ ticari bilanço kârı oranındaki kısmına uygulanır; ilk kez halka arz edilen kurumlarda önce 2 puan halka arz indirimi uygulandığından oran %10,5 olur. Bu kazanca ayrıca ihracat indirimi uygulanmaz ve geçici vergi dönemlerinde de aynı oran kullanılır. 7599 sayılı Kanunla (RG 10.12.2026) kıymetli maden rafinerileri, petrol rafinerileri, tütün mamulleri ve alkollü içki üreticileri bu oranın kapsamı dışındadır.'],
        ['q' => 'Geçici vergi kurumlar vergisinden fazlaysa ne olur?', 'a' => 'Yıl içinde ödenen geçici vergi ve kesilen stopajlar yıllık kurumlar vergisinden mahsup edilir. Mahsup edilemeyen geçici vergi, süresi içinde talep edilmesi şartıyla iade edilir ya da diğer vergi borçlarına mahsup edilir.'],
        ['q' => 'Kurumlar vergisi ne zaman ödenir?', 'a' => 'Beyanname hesap dönemini izleyen dördüncü ayın sonuna kadar verilir ve vergi aynı sürede ödenir. Takvim yılını hesap dönemi olarak kullananlar için 2026 dönemi son günü 30.04.2027\'dir.'],
    ],
    'settings' => [
        ['kurumlarvergisi_genel_oran', '25', 'Kurumlar vergisi genel oranı (%, KVK 32/1)', 68],
        ['kurumlarvergisi_finans_oran', '30', 'Kurumlar vergisi %30 oranı: finansal kurumlar, tasarruf finansmanı, YİD/KÖİ (%, KVK 32/1)', 68],
        ['kurumlarvergisi_asgari_oran', '10', 'Yurt içi asgari kurumlar vergisi oranı (%, KVK 32/C)', 68],
        ['kurumlarvergisi_ihracat_puan', '5', 'İhracat kazancı indirimi (puan, KVK 32/7)', 68],
        ['kurumlarvergisi_uretim_puan', '1', 'Üretim kazancı indirimi (puan, KVK 32/8; 2025–2026 dönemleri, 7351 s.K.)', 68],
        ['kurumlarvergisi_uretim_puan_7582', '12.5', 'Üretim kazancı indirimi — 2027 ve sonraki dönemler (puan; KVK 32/8, 7582 s.K. md. 8; 26 Seri No. KVGT: %25 − 12,5 = %12,5)', 68],
        ['kurumlarvergisi_halka_arz_puan', '2', 'Halka arz indirimi (puan, KVK 32/6)', 68],
    ],
];
