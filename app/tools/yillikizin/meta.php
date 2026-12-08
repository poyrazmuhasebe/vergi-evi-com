<?php
declare(strict_types=1);

return [
    'slug' => 'yillik-izin-hesaplama',
    'name' => 'Yıllık İzin Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'calendar',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Aynı işverende deneme süresi dahil en az bir yıl çalışan işçi yıllık ücretli izne hak kazanır; süre hizmet yılına ve yaşa göre iş günü olarak belirlenir. İşe dönüş tarihinde resmî tatiller atlanır, sözleşme bitince kullanılmayan izin ücrete çevrilir.',
    'content' => <<<'HTML'
<h2>Yıllık izin nasıl hesaplanır?</h2>
<p>4857 sayılı İş Kanunu'na göre işyerinde deneme süresi dahil en az bir yıl çalışan işçi yıllık ücretli izne hak kazanır ve bu haktan vazgeçemez. Süre <strong>iş günü</strong> olarak, aynı işverendeki hizmet süresine göre belirlenir. Aynı işverenin farklı işyerlerinde geçen süreler birleştirilir; giriş tarihi olarak o işverendeki ilk girişi kullanın.</p>
<table>
<thead><tr><th>Hizmet süresi</th><th>En az izin</th><th>Yer altı işlerinde</th></tr></thead>
<tbody>
<tr><td>1 yıldan 5 yıla kadar (5 yıl dahil)</td><td>14 iş günü</td><td>18 iş günü</td></tr>
<tr><td>5 yıldan fazla, 15 yıldan az</td><td>20 iş günü</td><td>24 iş günü</td></tr>
<tr><td>15 yıl ve üstü</td><td>26 iş günü</td><td>30 iş günü</td></tr>
</tbody>
</table>
<p>18 yaş ve altındaki işçilerle 50 yaş ve üstündeki işçilere verilecek izin 20 günden az olamaz. Yer altı işlerinde çalışanların izin süreleri 4'er gün artırılarak uygulanır. Bu süreler sözleşmeyle artırılabilir, azaltılamaz.</p>

<h2>Araç hangi kuralları uygular?</h2>
<ol>
<li><strong>Hizmet yılı:</strong> Giriş günü ve hesap günü dahil sayılır (kıdem tazminatı aracıyla aynı). 15.03.2020'de işe giren işçinin 1. hizmet yılı 14.03.2021 günü sonunda dolar ve izin hakkı bu tarihte doğar. 29 Şubat'ta işe girenlerde yıldönümü artık olmayan yıllarda 28 Şubat'a çekilir; 29.02.2024 girişli işçinin 1. hizmet yılı 27.02.2025'te dolar.</li>
<li><strong>Her yıl ayrı hesaplanır:</strong> 1–5. hizmet yıllarının her biri için 14, 6–14. yıllar için 20, 15. yıl ve sonrası için 26 gün izin hakkı doğar. Tam 5 yıl dolduğunda kıdeme göre izin süresi 14 gündür; 5 yılı bir gün geçen işçinin işlemekte olan 6. hizmet yılı için süre 20 gündür. Tam 15 yıl dolduğunda 26 gün uygulanır.</li>
<li><strong>Yaş kuralı:</strong> Her hizmet yılı için o yılın dolduğu tarihteki yaşa bakılır; işçi 18 yaş veya altında ya da 50 yaş veya üstündeyse o yılın izni en az 20 gündür. Kanun yaşın hangi tarihe göre belirleneceğini açıkça söylemez; bu konuda farklı görüşler vardır.</li>
<li><strong>Yer altı ve toplam:</strong> Yer altı işi seçilirse yaş kuralından sonra her yıla 4 gün eklenir. Tamamlanan yılların izni toplanır; kullanılan gün girilirse kalan bulunur.</li>
</ol>

<h2>İzin planı: bitiş ve işe dönüş tarihi</h2>
<p>İzin süresine denk gelen hafta tatili, ulusal bayram ve genel tatil günleri izin süresinden sayılmaz (md. 56). Araç günleri sırayla sayar, Pazar ve tam gün resmî tatilleri atlar; son izin gününü ve ardından gelen ilk çalışma gününü gösterir. Ramazan ve Kurban Bayramı arifeleri ile 28 Ekim öğleden sonra tatil olduğu için sabahı çalışma günüdür; araç bu günleri izin günü sayar.</p>
<p>Haftada 5 gün çalışılan işyerlerinde Cumartesinin izinden sayılıp sayılmayacağı tartışmalıdır: kanun yalnızca hafta tatili ile bayram ve genel tatillerin sayılmayacağını söyler; çalışılmayan bir günün izin günü sayılmaması gerektiğini kabul eden görüş de vardır. Araç 5 günlük çalışmada varsayılan olarak Cumartesiyi saymaz; işyerinizin uygulamasına göre "Cumartesi izin gününden sayılsın" seçeneğini işaretleyebilirsiniz.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Hak edilen izin:</strong> 15.03.2012'de işe giren, 10.06.1977 doğumlu işçi için 23.11.2026 itibarıyla hizmet süresi 14 yıl 8 ay 9 gündür. 1–5. yıllar için 5 × 14 = 70 gün, 6–14. yıllar için 9 × 20 = 180 gün olmak üzere toplam <strong>250 gün</strong> izin hakkı doğmuştur. İşlemekte olan 15. hizmet yılı 14.03.2027'de dolar ve bu yılın izni 26 gündür. İşçi bugüne kadar 180 gün kullandıysa kalan izin <strong>70 gündür</strong>.</p>
<p><strong>Yaş kuralı:</strong> 01.02.2023'te işe giren, 20.01.1975 doğumlu işçinin 1. hizmet yılı 31.01.2024'te dolar; o gün 49 yaşında olduğu için izni 14 gündür. 2. yıl 31.01.2025'te dolduğunda 50 yaşındadır ve izni 20 gün olur; 3. yıl da 20 gündür. 23.11.2026 itibarıyla toplam hak <strong>54 gündür</strong>.</p>
<p><strong>Bayrama denk gelen izin:</strong> 5 günlük çalışılan bir işyerinde 25.05.2026 Pazartesi başlayan 10 günlük izinde 26 Mayıs arifesi izin günü sayılır; 27, 28 ve 29 Mayıs Kurban Bayramı günleri izinden sayılmaz, 30 Mayıs Cumartesi ve 31 Mayıs Pazar da atlanır. Son izin günü <strong>10.06.2026 Çarşamba</strong>, işe dönüş <strong>11.06.2026 Perşembe</strong> olur. Aynı izin 6 günlük çalışmada 09.06.2026'da biter ve işçi 10.06.2026'da işe döner.</p>
<p><strong>Kullanılmayan izin ücreti:</strong> Aylık brüt ücreti 45.000 TL olan işçinin sözleşmesi 12 gün kullanılmamış izinle sona eriyor; yıl içi kümülatif gelir vergisi matrahı 344.250 TL. Brüt izin ücreti 45.000 / 30 × 12 = 18.000 TL'dir. SGK işçi payı ve işsizlik sigortası işçi payı (%15) 2.700 TL, gelir vergisi matrahı 15.300 TL'dir. Matrah %20 dilimine girdiğinden gelir vergisi 3.060 TL, damga vergisi (binde 7,59) 136,62 TL'dir. Net izin ücreti <strong>12.103,38 TL</strong> olur.</p>

<h2>Kullanılmayan izin ücreti</h2>
<p>Sözleşme herhangi bir nedenle sona erdiğinde kullanılmayan izin sürelerinin ücreti, sona erme tarihindeki ücret üzerinden ödenir (md. 59). Günlük ücret, çıplak aylık brüt ücretin 30'da biridir. İzin ücreti prime esas kazanç olarak sona erme ayının kazancına eklenir; SGK kesintisi o ayın üst sınırını aşamaz ve bu sınır günlüktür (5510 md. 82: prim günü × günlük üst sınır; ayın ortasında ayrılışta yalnız çalışılan günler kadar). Prim günü girilmezse tam ay (30 gün) kabul edilir; gelir ve damga vergisine tabidir. Hesap kıdem tazminatı aracıyla aynıdır; asgari ücret istisnalarının çıkış ayının normal ücretinde kullanıldığı varsayılır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>İzin işveren tarafından bölünemez; tarafların anlaşmasıyla bir bölümü 10 günden aşağı olmamak üzere bölümler hâlinde kullanılabilir.</li>
<li>İznini işyerinin bulunduğu yerden başka yerde geçirecek işçiye, belgelemesi kaydıyla toplam 4 güne kadar ücretsiz yol izni verilir; araç bu günleri hesaba katmaz.</li>
<li>Yıllık izin hakkı çalışma sürerken düşmez; kullanılmayan izin ücreti alacağı için zamanaşımı, iş sözleşmesinin sona erdiği tarihten başlayarak 5 yıldır (Ek md. 3).</li>
<li>Gazetecilere 5953 sayılı Kanun md. 21 uyarınca 4 hafta, meslekte 10 yılı aşanlara 6 hafta izin verilir; gemiadamlarının süreleri 854 sayılı Deniz İş Kanunu md. 40'ta ayrıca düzenlenmiştir. Bu araç yalnızca 4857 sayılı İş Kanunu sürelerini hesaplar.</li>
</ul>

<p>Sözleşme sona erdiğinde ödenecek izin ücretini <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı</a>, <a href="/araclar/ihbar-tazminati-hesaplama">ihbar tazminatı</a> ve son ay maaşıyla birlikte görmek için <a href="/araclar/isten-cikis-hesaplama">işten çıkış hesaplama</a> aracını kullanabilirsiniz. İki tarih arasındaki iş günü sayısını ayrıca <a href="/araclar/is-gunu-hesaplama">iş günü hesaplama</a> aracıyla görebilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 53 (izin hakkı ve süreleri, yaş ve yer altı kuralı), md. 54 (hizmet sürelerinin birleştirilmesi), md. 56 (bölme, yol izni, tatillerin izinden sayılmaması), md. 57 (izin ücreti), md. 59 (sözleşme sona erdiğinde izin ücreti), Ek md. 3 (zamanaşımı); Yıllık Ücretli İzin Yönetmeliği (<a href="https://www.resmigazete.gov.tr/eskiler/2004/03/20040303.htm">Resmî Gazete 03.03.2004, sayı 25391</a>); Sosyal Sigorta İşlemleri Yönetmeliği md. 97 (izin ücretinin bildirileceği ay); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun</a>. Kanun metni kaynağı: mevzuat.gov.tr 4857 sayılı Kanun güncel metni. Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => '5 yılı dolduran işçi kaç gün izin kullanır?', 'a' => '1. yıldan 5. yıla kadar (5. yıl dahil) her hizmet yılı için 14 gün izin hakkı doğar. 5 yılı bir gün bile geçen işçinin işlemekte olan 6. hizmet yılı için süre 20 gündür; 6. yıl dolduğunda 20 günlük hak doğar. 15 yıl ve üstünde süre 26 gündür.'],
        ['q' => 'İzin sırasında gelen resmî tatil izinden düşülür mü?', 'a' => 'Hayır. İzne denk gelen hafta tatili, ulusal bayram ve genel tatil günleri izin süresinden sayılmaz; izin o kadar uzar. Araç izin planı bölümünde bu günleri atlayarak son izin gününü ve işe dönüş tarihini bulur.'],
        ['q' => '5 gün çalışılan işyerinde Cumartesi izinden sayılır mı?', 'a' => 'Bu konu tartışmalıdır. Araç 5 günlük çalışmada varsayılan olarak Cumartesiyi izin gününden saymaz; işyeri uygulamanız farklıysa "Cumartesi izin gününden sayılsın" seçeneğini işaretleyin.'],
        ['q' => '50 yaşını dolduran işçinin izni artar mı?', 'a' => '50 yaş ve üstündeki işçinin yıllık izni 20 günden az olamaz. Araç her hizmet yılı için o yılın dolduğu tarihteki yaşa bakar; 14 günlük kademedeki işçi 50 yaşındaysa o yılın izni 20 gün olur. 20 ve 26 günlük kademelerde süre değişmez.'],
        ['q' => 'Kullanılmayan izin ücreti nasıl vergilendirilir?', 'a' => 'Brüt izin ücretinden SGK işçi payı ve işsizlik sigortası işçi payı düşülür, kalan tutar yıl içi kümülatif matraha eklenerek gelir vergisi tarifesine göre vergilendirilir. Ayrıca brüt tutar üzerinden binde 7,59 damga vergisi kesilir.'],
        ['q' => 'Kullanılmayan izin ücreti ne zaman zamanaşımına uğrar?', 'a' => 'İzin ücreti alacağı için zamanaşımı süresi 5 yıldır ve iş sözleşmesinin sona erdiği tarihte başlar. Çalışma devam ederken izin hakkı yanmaz.'],
        ['q' => 'Kaç gün yıllık izin hakkım var?', 'a' => 'Hizmeti 1 yıldan 5 yıla kadar (5 yıl dahil) olana 14 gün, 5 yıldan fazla 15 yıldan az olana 20 gün, 15 yıl (dahil) ve fazlası olana 26 gündür. 18 ve daha küçük yaştaki işçilerle 50 ve daha yukarı yaştaki işçilere verilecek izin 20 günden az olamaz (4857 sayılı İş Kanunu md. 53).'],
    ],
];
