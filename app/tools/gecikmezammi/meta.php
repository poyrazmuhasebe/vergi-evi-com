<?php
declare(strict_types=1);

return [
    'slug' => 'gecikme-zammi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Amme alacağı vadesinde ödenmezse vadenin bittiği günden itibaren fer\'i alacak olarak gecikme zammı işler; oran dönem içinde değiştiyse her dönem kendi oranıyla ayrı hesaplanır.',
    'content' => <<<'HTML'
<h2>Gecikme zammı nedir?</h2>
<p>Gecikme zammı, 6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun'un 51. maddesine göre, amme alacağının ödeme süresi içinde ödenmemesi halinde vadenin bittiği tarihten itibaren uygulanan bir fer'i alacaktır. Vergi dairesince takip edilen vergi ve harçlarda, belediyelerin vergi, harç ve katılma paylarında bu oran kullanılır; ceza nitelikli alacaklarda kural farklıdır (aşağıda). SGK prim alacaklarında ise 5510 sayılı Kanun md. 88, 6183'ün 51. maddesini uygulama dışında bırakır; gecikme cezası ve gecikme zammı 5510 md. 89'a göre hesaplanır. Oranı Cumhurbaşkanı belirler ve zaman içinde değişir; bu nedenle eski bir borcun zammı tek bir oranla değil, her dönemde geçerli olan oranla ayrı ayrı hesaplanır.</p>
<p>Vergi Usul Kanunu'nun 112. maddesindeki gecikme faizi (ikmalen, re'sen veya idarece tarh edilen vergilerde) ve VUK md. 371'deki pişmanlık zammı da aynı aylık oranla hesaplanır. Oran aynı olsa da süre ve ay kesri kuralları farklıdır: örneğin pişmanlık zammında ay kesirleri tam ay sayılır, gecikme faizi ise normal vadeden tarhiyatın tahakkuk tarihine (dava açılmışsa yargı kararının tebliğine) kadar hesaplanır ve ay kesirleri dikkate alınmaz. Bu araç yalnızca 6183 md. 51 gecikme zammını, ay kesrini günlük oranla hesaplayarak bulur; pişmanlık zammı ve gecikme faizi için sitedeki <a href="/araclar/pismanlik-zammi-hesaplama">Pişmanlık Zammı ve Gecikme Faizi Hesaplama</a> aracını kullanın.</p>

<h2>Gecikme zammı nasıl hesaplanır?</h2>
<ol>
<li>Vade tarihini (son ödeme gününü) ve ödemenin yapılacağı tarihi belirleyin. Zam, vadenin ertesi gününden ödeme gününe kadar işler.</li>
<li>Bu süre, oranın değiştiği tarihlerde dönemlere bölünür.</li>
<li>Her dönemde tam aylar aylık oranla, ay kesri olan günler ise günlük oranla çarpılır. Günlük oran, aylık oranın 30'a bölünmesiyle bulunur ve kesir olarak virgülden sonra 6 haneye yukarı yuvarlanır: aylık %3,2 için 0,032 / 30 = 0,0010666… → 0,001067, yani günlük %0,1067; aylık %3,7 için 0,0012333… → %0,1234; aylık %4,5 için tam olarak %0,15.</li>
<li>Dönem oranları asıl borca uygulanır ve dönem tutarları toplanır.</li>
</ol>

<h2>Kalan günlere günlük oran: aylık oranın 30'da biri</h2>
<p><code>Dönem zammı = Asıl borç × (tam ay × aylık oran + kalan gün × günlük oran) / 100</code></p>
<p><code>Günlük oran = aylık oran / 30 (kesir olarak virgülden sonra 6 haneye yukarı yuvarlanır)</code></p>
<p>Toplam gecikme zammı, tüm dönem zamlarının toplamıdır. Ay sayımında vade gününden itibaren takvim ayı ilerletilir; 31'inde başlayan bir süre, 30 çeken aylarda ayın son gününde tamamlanmış sayılır. Araç her dönemin zammını kuruşa yuvarlar ve toplamı bu tutarlardan oluşturur. Günlük oranın yuvarlama kuralı TÜRMOB'un "Gecikme zammı" pratik bilgi notundaki uygulamaya dayanır.</p>

<h2>Örnek: 10.000 TL vergi borcu iki oran döneminde</h2>
<p>Vadesi 26.03.2025 olan 10.000,00 TL vergi borcunun 15.01.2026 tarihinde ödendiğini varsayalım. Bu süre iki oran dönemine düşer:</p>
<table>
<thead><tr><th>Dönem</th><th>Süre</th><th>Aylık oran</th><th>Uygulanan oran</th><th>Gecikme zammı</th></tr></thead>
<tbody>
<tr><td>27.03.2025 – 12.11.2025</td><td>7 ay 17 gün</td><td>%4,5</td><td>7 × 4,5 + 17 × 0,15 = %34,05</td><td>3.405,00 TL</td></tr>
<tr><td>13.11.2025 – 15.01.2026</td><td>2 ay 3 gün</td><td>%3,7</td><td>2 × 3,7 + 3 × 0,1234 = %7,7702</td><td>777,02 TL</td></tr>
<tr><td colspan="4"><strong>Toplam</strong></td><td><strong>4.182,02 TL</strong></td></tr>
</tbody>
</table>
<p>Borçlunun ödemesi gereken toplam tutar 10.000,00 + 4.182,02 = <strong>14.182,02 TL</strong> olur. Aynı borca tek oranla (%3,7) hesap yapılsaydı zam belirgin biçimde düşük çıkardı; dönemsel ayrım bu yüzden önemlidir.</p>
<h3>27.11.2026 oran değişikliğini içeren örnek</h3>
<p>Vadesi 15.10.2026 olan 10.000,00 TL borç 15.12.2026'da ödensin. 26.11.2026'ya kadar %3,7, 27.11.2026'dan itibaren %3,2 uygulanır:</p>
<table>
<thead><tr><th>Dönem</th><th>Süre</th><th>Aylık oran</th><th>Uygulanan oran</th><th>Gecikme zammı</th></tr></thead>
<tbody>
<tr><td>16.10.2026 – 26.11.2026</td><td>1 ay 11 gün</td><td>%3,7</td><td>3,7 + 11 × 0,1234 = %5,0574</td><td>505,74 TL</td></tr>
<tr><td>27.11.2026 – 15.12.2026</td><td>19 gün</td><td>%3,2</td><td>19 × 0,1067 = %2,0273</td><td>202,73 TL</td></tr>
<tr><td colspan="4"><strong>Toplam</strong></td><td><strong>708,47 TL</strong></td></tr>
</tbody>
</table>
<p>Oran değişmeseydi aynı süre (2 ay) için zam 2 × 3,7 = %7,4, yani 740,00 TL olurdu.</p>

<h2>Alacak türüne göre gecikme zammı</h2>
<p>2464 sayılı Belediye Gelirleri Kanunu md. 98 uyarınca belediyelerin vergi, harç ve katılma paylarının tahsilinde Vergi Usul Kanunu ve 6183 sayılı Kanun uygulanır. Bu yüzden emlak vergisi, çevre temizlik vergisi, ilan ve reklam vergisi ile belediye harçlarında gecikme zammı, vergi dairesi alacaklarıyla aynı oran ve aynı dönem kuralıyla hesaplanır. Araçtaki "Alacak türü" seçimi oran tarihçesini değiştirmez; yalnız 6183 md. 51/3 ve md. 53'teki farklı kuralları uygular:</p>
<table>
<thead><tr><th>Alacak türü</th><th>Uygulanan kural</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Vergi dairesi alacağı, belediye alacağı</td><td>Tam oran</td><td>6183 md. 51; 2464 md. 98</td></tr>
<tr><td>Vergi ziyaı cezası</td><td>Tam oran</td><td>6183 md. 51/3</td></tr>
<tr><td>Mahkemelerce verilen ceza nitelikli alacak</td><td>Oranın yarısı (günlük oran yarıya indirilmiş aylık orandan)</td><td>6183 md. 51/3</td></tr>
<tr><td>Diğer para cezaları (usulsüzlük, idari para cezası)</td><td>Gecikme zammı uygulanmaz</td><td>6183 md. 51/3</td></tr>
<tr><td>Ecrimisil</td><td>Rızaen ödenmezse 6183'e göre takip edilir; tam oran</td><td>2886 sayılı Kanun md. 75</td></tr>
<tr><td>Belediye sınırları dışındaki köylerde tahsildarca toplanan alacak</td><td>Süreye bağlı olmayan, tek seferlik %10</td><td>6183 md. 53</td></tr>
</tbody>
</table>
<p>Belediyenin 10.000,00 TL'lik emlak vergisi birinci taksitinin son günü 31.05.2026 Pazar olduğundan süre 01.06.2026 Pazartesi biter; borç 15.12.2026'da ödensin. 02.06–26.11.2026 arasındaki 5 ay 25 gün %3,7 oranıyla (5 × 3,7 + 25 × 0,1234 = %21,585) 2.158,50 TL; 27.11–15.12.2026 arasındaki 19 gün %3,2 oranıyla (19 × 0,1067 = %2,0273) 202,73 TL; toplam <strong>2.361,23 TL</strong>. Bu sonuç "ilk iş gününe kaydır" kutusu işaretliyken çıkar; kutu boşsa vade 31.05.2026 sayılır ve zam 2.373,57 TL olur. Vadesi 30.11.2026 Pazartesi olan 2.500,00 TL'lik ikinci taksit 30.01.2027'de ödenirse 2 tam ay × %3,2 = %6,4, yani <strong>160,00 TL</strong> zam çıkar.</p>
<p>Aynı 10.000,00 TL ve aynı tarihler mahkemelerce verilen ceza nitelikli bir alacağa aitse oran yarıya iner: günlük oranlar %0,0617 ve %0,0534 olur, zam 1.079,25 + 101,46 = <strong>1.180,71 TL</strong>. Yarım oranda günlük oranın yarıya indirilmiş aylık orandan bulunması uygulamaya dayanır; tutarı ilgili tahsil dairesinden teyit edin.</p>
<p>Köylerde tahsildarca toplanan 1.000,00 TL'lik alacakta ise süre ne olursa olsun zam tek seferlik %10, yani <strong>100,00 TL</strong>'dir.</p>
<p>Kapsam dışı kalanlar: belediyenin kira alacağı özel hukuk alacağıdır, sözleşmedeki ya da kanuni faiz uygulanır (<a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a>). SGK prim borçlarında 5510 md. 89 rejimi geçerlidir. Su ücreti gecikmesi belediye ya da su idaresinin tarifesine bağlıdır. Trafik idari para cezalarında gecikme zammı yerine 5326 sayılı Kanun md. 17'deki artırım kuralı uygulanır. Emlak vergisi taksitlerinin tutarı <a href="/araclar/emlak-vergisi-hesaplama">emlak vergisi hesaplama</a> sayfasında. Vade olarak girdiğiniz tarih, "ilk iş gününe kaydır" kutusu işaretlenmedikçe olduğu gibi kullanılır.</p>

<h2>Güncel oran ve tarihçe</h2>
<p>Bugün yürürlükteki gecikme zammı oranı: her ay için <strong>%{{deger:gecikme_zammi_aylik}}</strong> ({{gecikme:baslangic}} tarihinden beri). Son değişiklik: 27.11.2026 tarihinden itibaren oran aylık %3,2 olarak belirlenmiştir (12028 sayılı Cumhurbaşkanı Kararı, Resmî Gazete 27.11.2026, sayı 33443). Önceki oranlar: 13.11.2025'ten itibaren %3,7; 21.05.2024'ten itibaren %4,5; 14.11.2023'ten itibaren %3,5; 21.07.2022'den itibaren %2,5; 30.12.2019'dan itibaren %1,6; 02.10.2019'dan itibaren %2; 01.07.2019'dan itibaren %2,5; 05.09.2018'den itibaren %2; 19.10.2010'dan itibaren %1,4; 19.11.2009'dan itibaren %1,95. Araçtaki oran tablosu 19.11.2009 öncesi vadeleri kapsamaz.</p>

<h2>Vade tatile denk gelirse ya da borç tecil edilirse</h2>
<ul>
<li>Gecikme zammı asıl alacağa uygulanır. Ceza nitelikli alacaklarda 6183 md. 51/3 kuralı geçerlidir: vergi ziyaı cezasına tam oran, mahkemelerce verilen ceza nitelikli alacaklara oranın yarısı uygulanır, diğer para cezalarına gecikme zammı uygulanmaz. Gecikme zammına yeniden gecikme zammı hesaplanmaması yerleşik uygulamadır; araç zammı yalnız girdiğiniz asıl tutara uygular.</li>
<li>Son ödeme günü hafta sonuna ya da tam gün resmî tatile denk gelirse süre izleyen ilk iş gününün mesai bitiminde sona erer (213 sayılı VUK md. 18/4; 6183 sayılı Kanun md. 8 gereği amme alacaklarındaki sürelerde de uygulanır). Araçta "ilk iş gününe kaydır" kutusunu işaretlerseniz vade bu güne kaydırılır ve zam ertesi günden işler; örneğin 31 Mayıs 2026 Pazar günü biten emlak vergisi taksitinin son günü 1 Haziran 2026'dır. Arife gibi yarım gün tatiller süreyi uzatmaz. Belediyenin tahsilat sistemindeki tarih esastır.</li>
<li>Kısmi ödemelerde, ödenen kısım önce ilgili dönemin asıl borcuna mahsup edilir; her kısım için ayrı hesap gerekir.</li>
<li>Tecil edilen borçta gecikme zammı tecil tarihine kadar hesaplanır, sonrasında tecil faizi işler.</li>
<li>SGK prim borçlarında gecikme cezası ve gecikme zammı 5510 md. 89'a göre hesaplanır (5510 md. 88, 6183 md. 51'i SGK alacaklarında uygulamaz); bu araç 6183 md. 51 oranlarını kullanır, SGK borcunun kesin tutarını SGK hesaplar.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Kanun</a> md. 51 (gecikme zammı) ve md. 53 (köylerde tahsildarca toplanan alacaklar), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2464&amp;MevzuatTur=1&amp;MevzuatTertip=5">2464 sayılı Belediye Gelirleri Kanunu</a> md. 98, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> md. 112 (gecikme faizi), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 89 ve ilgili Cumhurbaşkanı kararları. Oranlar Hazine ve Maliye Bakanlığı yayımlı "tecil faizi ve gecikme zammı oranları" tablosundan ve ilgili Cumhurbaşkanı kararlarından (62, 1266, 1592, 1947, 10556 ve 12028 sayılı) alınmıştır. 12028 sayılı Karar yürürlük tarihi belirtmediğinden Resmî Gazete'de yayımlandığı 27.11.2026'dan itibaren uygulanır. Günlük oranın 6 haneye yukarı yuvarlanması: TÜRMOB pratik bilgiler, "Gecikme zammı" (<a href="https://www.turmob.org.tr/arsiv/mbs/pratikBilgiler/Gecikmezamm%C4%B1.pdf" rel="noopener">TÜRMOB gecikme zammı pratik bilgi notu</a>). Kaynak ve kontrol tarihi 02.12.2026. Sonuç bilgilendirme amaçlıdır; kesin tutarı ilgili vergi dairesi veya SGK hesaplar.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında gecikme zammı oranı kaç?', 'a' => 'Bugün yürürlükteki oran: aylık %{{deger:gecikme_zammi_aylik}} ({{gecikme:baslangic}} tarihinden beri). 27.11.2026 tarihinden itibaren belirlenen aylık %3,2 oranında ay kesirleri için günlük %0,1067 uygulanır (3,2 / 30 = 0,10666…; kesir olarak 6 haneye yukarı yuvarlanır). 13.11.2025–26.11.2026 arasında aylık %3,7 (günlük %0,1234) uygulanmıştır.'],
        ['q' => 'Gecikme zammı ile gecikme faizi arasındaki fark nedir?', 'a' => 'Gecikme zammı vadesi geçmiş amme alacağına ödeme gününe kadar uygulanır (6183 md. 51). Gecikme faizi ise ikmalen, re\'sen veya idarece tarh edilen vergilerde, normal vadeden tarhiyatın tahakkuk tarihine (dava açılmışsa yargı kararının tebliğine) kadar geçen süre için uygulanır; ay kesirleri dikkate alınmaz (VUK md. 112). İkisinin oranı aynıdır.'],
        ['q' => 'Oran değiştiğinde eski borçlar nasıl hesaplanır?', 'a' => 'Süre oranın değiştiği tarihte bölünür. Değişiklik öncesi günlere eski oran, sonrasına yeni oran uygulanır. Araçtaki döküm tablosu bu dönemleri ayrı satırlarda gösterir.'],
        ['q' => 'Vergi cezasına gecikme zammı uygulanır mı?', 'a' => '6183 sayılı Kanun md. 51/3\'e göre vergi ziyaı cezasına tam oranda gecikme zammı uygulanır; mahkemelerce verilen ceza nitelikli alacaklara oranın yarısı uygulanır; usulsüzlük cezası ve idari para cezası gibi diğer para cezalarına gecikme zammı uygulanmaz. Araçta "Alacak türü" alanından seçebilirsiniz.'],
        ['q' => 'Emlak vergisi gecikme zammı nasıl hesaplanır?', 'a' => 'Belediye alacaklarında 2464 sayılı Kanun md. 98 gereği 6183 sayılı Kanun uygulanır; oran ve hesap vergi dairesi alacaklarıyla aynıdır. Örneğin 2026 birinci taksitinin son günü 31.05.2026 Pazar olduğundan süre 01.06.2026 Pazartesi biter; 10.000 TL taksit 15.12.2026\'da ödenirse zam 2.361,23 TL olur (5 ay 25 gün %3,7, 19 gün %3,2 oranıyla).'],
        ['q' => 'Köylerde toplanan vergilerde gecikme zammı farklı mı?', 'a' => 'Belediye sınırları dışındaki köylerde tahsildarca toplanan amme alacakları vadesinde ödenmezse süreye bağlı olmayan tek seferlik %10 zam uygulanır (6183 md. 53). 1.000 TL için 100 TL\'dir.'],
        ['q' => 'Son ödeme günü hafta sonuna denk gelirse gecikme zammı ne zaman başlar?', 'a' => 'Süre izleyen ilk iş günü biter (VUK md. 18/4; 6183 sayılı Kanun md. 8), o gün yapılan ödemeye gecikme zammı uygulanmaz; zam bu günün ertesinden işler. Örneğin vadesi 31.01.2026 Cumartesi olan 10.000 TL belediye borcu 30.04.2026\'da ödenirse son gün 02.02.2026 Pazartesi olur ve zam 1.085,52 TL çıkar (kaydırmasız hesapta 1.110,00 TL). Araçta "ilk iş gününe kaydır" kutusunu işaretleyin.'],
        ['q' => 'Ay kesri nasıl hesaplanıyor?', 'a' => 'Tam aylardan artan günler için aylık oranın otuzda biri, virgülden sonra 6 haneye yukarı yuvarlanarak günlük oran olarak kullanılır. Örneğin %3,2 oranında günlük oran %0,1067, 10 günlük kesir için %1,067 uygulanır.'],
        ['q' => 'Gecikme zammı oranı en son ne zaman değişti?', 'a' => 'Aylık oran 27.11.2026\'dan itibaren %3,2\'dir (Cumhurbaşkanı Kararı 12028, RG 27.11.2026; 6183 sayılı Kanun md. 51). Önceki dönemde 13.11.2025\'ten itibaren aylık %3,7 uygulanıyordu (Cumhurbaşkanı Kararı 10556). Bugün yürürlükteki oran: aylık %{{deger:gecikme_zammi_aylik}} ({{gecikme:baslangic}} tarihinden beri).'],
    ],
    'settings' => [
        ['gecikmezammi_mahkeme_ceza_katsayi', '0.5', 'Gecikme zammı — mahkemelerce verilen ceza nitelikli alacaklarda aylık orana katsayı (6183 md. 51/3: oranın yarısı)', 16],
        ['gecikmezammi_koy_orani', '10', 'Gecikme zammı — köylerde tahsildarca toplanan alacaklarda tek seferlik zam oranı (%; 6183 md. 53)', 16],
        ['gecikmezammi_oran_tarihcesi', '[["2009-11-19",1.95],["2010-10-19",1.4],["2018-09-05",2],["2019-07-01",2.5],["2019-10-02",2],["2019-12-30",1.6],["2022-07-21",2.5],["2023-11-14",3.5],["2024-05-21",4.5],["2025-11-13",3.7],["2026-11-27",3.2]]', 'Gecikme zammı oran tarihçesi — JSON [["başlangıç YYYY-AA-GG", aylık %], …] (6183 md. 51). Son satırın oranı genel "gecikme_zammi_aylik" parametresiyle aynı tutulmalı; ikisi birlikte güncellenir.', 16],
    ],
];
