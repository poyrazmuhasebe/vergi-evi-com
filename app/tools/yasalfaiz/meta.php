<?php
declare(strict_types=1);

return [
    'slug' => 'yasal-faiz-hesaplama',
    'name' => 'Yasal Faiz ve Ticari Temerrüt Faizi Hesaplama',
    'menu_label' => 'Yasal ve Ticari Faiz',
    'short_desc' => 'Yasal (kanuni) faiz, ticari temerrüt (avans) faizi ve TTK 1530 geç ödeme faizi; oran değiştikçe dönem dönem.',
    'category' => 'faiz-ve-gecikme',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Faiz oranı sözleşmede kararlaştırılmamışsa kanuni faiz ya da temerrüt faizi uygulanır ve bu oranlar dönem içinde değişebilir. Ticari temerrüt faizi, TTK 1530 geç ödeme faizi ve sözleşmedeki sabit oran da seçilebilir; her oran dönemi ayrı satırdadır.',
    'content' => <<<'HTML'
<h2>Yasal faiz ve temerrüt faizi nedir?</h2>
<p>Bir para borcunda faiz oranı sözleşmede kararlaştırılmamışsa uygulanacak oran, 3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun ile belirlenir. Kanunun 1. maddesindeki <strong>kanuni faiz</strong> (halk arasında yasal faiz), Türk Borçlar Kanunu ve Türk Ticaret Kanunu'na göre faiz ödenmesi gereken hallerde, taraflar oran belirlememişse uygulanır. 2. madde ise <strong>temerrüt faizini</strong> düzenler: vadesi gelen para borcunu ödemeyen ve temerrüde düşen borçlu, sözleşmede aksi kararlaştırılmadıkça geçmiş günler için kanuni faiz oranında temerrüt faizi öder.</p>
<p>Ticari işlerde alacaklının durumu farklıdır. Türkiye Cumhuriyet Merkez Bankası'nın (TCMB) önceki yılın 31 Aralık günü kısa vadeli avanslar için uyguladığı faiz oranı kanuni faizden yüksekse, arada sözleşme olmasa bile ticari işlerde temerrüt faizi bu oran üzerinden istenebilir. Bu orana uygulamada <strong>avans faizi</strong> veya ticari temerrüt faizi denir. Avans oranı 30 Haziran günü önceki yılın 31 Aralık oranından beş puan veya daha çok farklıysa, yılın ikinci yarısında 30 Haziran'daki oran geçerli olur. Sözleşmedeki akdi faiz bu oranların üstündeyse temerrüt faizi akdi faizden az olamaz.</p>

<h2>7589 sayılı Kanun ile kanuni faizde yapılan değişiklik</h2>
<p>Kanuni faiz oranı uzun süre Bakanlar Kurulu ve Cumhurbaşkanı kararlarıyla belirlendi: 01.05.2005'ten itibaren yıllık %12, 01.01.2006'dan itibaren %9, 8485 sayılı Cumhurbaşkanı Kararı ile 01.06.2024'ten itibaren %24. 31.07.2026 tarihli ve 33326 sayılı Resmî Gazete'de yayımlanan 7589 sayılı Kanun ile 3095 sayılı Kanun'un 1. maddesi değiştirildi ve oran bir kurala bağlandı: kanuni faiz yıllık olarak, TCMB'nin önceki yılın 31 Aralık günü kısa vadeli kredi işlemlerinde uyguladığı <strong>reeskont oranının yüzde sekseni</strong> üzerinden hesaplanır. Reeskont oranı 30 Haziran günü önceki yılın 31 Aralık oranından beş puan veya daha çok farklıysa, yılın ikinci yarısında 30 Haziran oranının yüzde sekseni geçerli olur.</p>
<p>Düzenleme yayımı tarihinde yürürlüğe girdi. 31.12.2025 tarihindeki reeskont oranı %38,75 olduğundan 31.07.2026'dan itibaren kanuni faiz oranı 38,75 × 0,80 = <strong>yıllık %31</strong>'dir; 30.07.2026'ya kadar olan günler için %24 uygulanır. 2027 yılının oranı 31.12.2026 tarihindeki reeskont oranına bağlıdır. Araç, oran tablosunda bulunmayan yılları (2027 ve sonrası) TCMB reeskont tarihçesinden kanun kuralıyla türetir; oran hesap tarihinde henüz kesinleşmemişse ilgili satırı yıldızla işaretleyip bilinen son oranla tahmini hesap yapar.</p>

<h2>Ticari iş nedir, hangi faiz uygulanır?</h2>
<p>Türk Ticaret Kanunu'na göre bir ticari işletmeyi ilgilendiren bütün işlem ve fiiller ticari iştir (md. 3). Bir tacirin borçlarının ticari olması asıldır; gerçek kişi tacir, işlemin ticari işletmesiyle ilgili olmadığını karşı tarafa açıkça bildirmişse veya durum bunun ticari sayılmasına imkân vermiyorsa borç adi sayılır. Taraflardan yalnız biri için ticari olan sözleşmeler, kanunda aksine hüküm yoksa diğeri için de ticari sayılır (md. 19). Ticari iş niteliği taşıyan borçta alacaklı avans faizini isteyebilir; adi işlerde (ör. iki tüketici arasındaki borç, kira alacağı gibi çoğu durumda) kanuni faiz uygulanır.</p>
<p>Ticari temerrüt faizi 6 aylık kurala göre şu oranlarla uygulanır: 2020 %13,75; 2021 %16,75; 2022 %15,75; 2023 ilk yarı %10,75, ikinci yarı %16,75; 2024 ilk yarı %44,25, ikinci yarı %51,75; 2025 ilk yarı %49,25, ikinci yarı %44,25 (30.06.2025 oranı tam 5 puan farklı olduğu için); 2026 %39,75. Bazı kurumlar ve bilirkişi raporları ise avans oranını TCMB'nin her değişiklik tarihinden itibaren uygular. Araçta iki uygulama da seçilebilir; kanun metnine uygun olan varsayılan seçenek 6 aylık kuraldır.</p>

<h2>TTK 1530 geç ödeme faizinin farkı</h2>
<p>Türk Ticaret Kanunu'nun 1530. maddesi, ticari işlemlerde mal ve hizmet tedariki karşılığı ödenecek bedellerde geç ödemeyi ayrıca düzenler. Bu kapsamda borçlu temerrüde düştüğünde, sözleşmede faiz oranı kararlaştırılmamışsa veya kararlaştırılan oran çok düşükse, TCMB'nin her yıl Resmî Gazete'de ilan ettiği oran uygulanır. Oran takvim yılı bazında belirlenir: 2024 %48, 2025 %53,25, 2026 %43. Alacaklı ayrıca, alacağın tahsili için yaptığı masraflar karşılığında TCMB'nin ilan ettiği <strong>asgari giderim tutarını</strong> (2026 için 2.020 TL) isteyebilir. Tüketici işlemleri bu madde kapsamında değildir. Araç TTK 1530 seçeneğinde oranı her yıl için ayrı uygular ve temerrüt yılının asgari giderim tutarını bilgi olarak gösterir; bu tutar faiz toplamına eklenmez.</p>

<h2>Hesaplama yöntemi</h2>
<p>Kanuni faiz ve temerrüt faizi hesaplanırken mürekkep faiz yürütülmez (3095 md. 3); yani işlemiş faiz anaparaya eklenip yeniden faize konu edilmez. Bu nedenle araç basit faiz uygular:</p>
<p><code>Faiz = Anapara × Yıllık oran × Gün sayısı / (100 × 365)</code></p>
<p>Süre, oranın değiştiği tarihlerde dönemlere bölünür ve her dönemin faizi o dönemin oranıyla ayrı hesaplanıp toplanır. Gün sayımında yaygın uygulama, faizin başladığı günü hariç tutup ödeme gününü dahil etmektir; araçta "her iki gün dahil" seçeneği de vardır. Artık yıllarda yıllık oranın 365'e mi 366'ya mı bölüneceğine ilişkin açık bir kural yoktur; uygulamada ve icra hesaplarında yaygın olan 365 gün varsayılandır, isteyen "gerçek gün" seçeneğiyle artık yıl günlerini 366'ya bölebilir.</p>

<h2>Örnek hesaplama</h2>
<p>100.000 TL alacak için 01.01.2026 başlangıç, 31.12.2026 bitiş tarihiyle kanuni faiz hesaplayalım (başlangıç günü hariç, 365 gün esası):</p>
<table>
<thead><tr><th>Dönem</th><th>Gün</th><th>Oran</th><th>Faiz</th></tr></thead>
<tbody>
<tr><td>02.01.2026 – 30.07.2026</td><td>210</td><td>%24</td><td>100.000 × 24 × 210 / 36.500 = 13.808,22 TL</td></tr>
<tr><td>31.07.2026 – 31.12.2026</td><td>154</td><td>%31</td><td>100.000 × 31 × 154 / 36.500 = 13.079,45 TL</td></tr>
<tr><td colspan="3"><strong>Toplam</strong></td><td><strong>26.887,67 TL</strong></td></tr>
</tbody>
</table>
<p>Her iki gün dahil edilirse ilk dönem 211 gün olur ve toplam faiz 26.953,42 TL'ye çıkar. Aynı alacak ticari iş niteliğindeyse 364 gün × %39,75 ile ticari temerrüt faizi 39.641,10 TL'dir. 2025 yılının tamamı için (01.01.2025 – 31.12.2025) ticari temerrüt faizi 6 aylık kurala göre 46.594,52 TL (180 gün %49,25 + 184 gün %44,25), TCMB değişiklik tarihlerine göre ise 44.356,17 TL'dir; iki yöntem arasındaki fark bu nedenle önemlidir.</p>

<h2>İcra takibinde kullanım</h2>
<p>İlamsız icra takibinde takip talebinde asıl alacak, takip tarihine kadar işlemiş faiz ve takipten sonra işleyecek faizin türü ile oranı ayrı ayrı gösterilir. İşlemiş faizi bulmak için araçta bitiş tarihi olarak takip tarihini girin. Takipten sonraki dönem için genellikle "asıl alacağa takip tarihinden itibaren değişen oranlarda kanuni (veya avans) faiz" talep edilir; işlemiş faiz asıl alacağa eklenerek faiz yürütülmez. Temerrüt tarihi; kesin vadeli borçlarda vade gününe, diğerlerinde ihtarın borçluya ulaştığı güne göre belirlenir ve sonucu doğrudan etkiler.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sözleşmede faiz oranı kararlaştırılmışsa öncelik sözleşmenindir; araçta "Sabit oran" seçeneğini kullanın.</li>
<li>Oran tabloları 01.05.2005'ten (kanuni faiz), 2020'den (ticari temerrüt faizi) ve 2019'dan (TTK 1530) başlar; daha eski başlangıç tarihleri için hesap yapılmaz.</li>
<li>Vergi ve SGK borçlarına kanuni faiz değil gecikme zammı uygulanır; bunun için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> aracını kullanın.</li>
<li>Yıldızla işaretli satırlar, hesap tarihinde henüz kesinleşmemiş oranla yapılan tahmini hesaptır.</li>
</ul>

<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3095&amp;MevzuatTur=1&amp;MevzuatTertip=5">3095 sayılı Kanun</a> md. 1, 2 ve 3 (<a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.5.3095.pdf">mevzuat.gov.tr</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7589&amp;MevzuatTur=1&amp;MevzuatTertip=5">7589 sayılı Kanun</a> md. 10, <a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731.htm">RG 31.07.2026/33326</a> (<a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731-1.htm">Resmî Gazete</a>); TCMB reeskont ve avans faiz oranları (<a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Temel+Faaliyetler/Para+Politikasi/Reeskont+ve+Avans+Faiz+Oranlari">tcmb.gov.tr</a>); TTK md. 1530 uyarınca belirlenen temerrüt faiz oranı ve asgari giderim tutarı (<a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Istatistikler/Piyasa+Verileri/TTK+Md.+1530">tcmb.gov.tr</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 3, 19 ve 1530.</p>
<p>Kanuni faiz ve ticari temerrüt faizinin tüm dönemleri için <a href="/oranlar/yasal-faiz-orani">yasal faiz oranı</a> sayfasına bakabilirsiniz.</p>
<p>Son kontrol: 23.11.2026. Oran tabloları her yıl ocak ve temmuz aylarında (31 Aralık ve 30 Haziran oranları için), TCMB'nin reeskont ve avans oranlarını değiştirdiği tarihlerde ve TTK 1530 tebliği yayımlandığında güncellenir. Sonuç bilgilendirme amaçlıdır; uyuşmazlıkta faiz türü, başlangıç tarihi ve oran mahkeme veya icra dairesince belirlenir.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında yasal faiz oranı kaç?', 'a' => '7589 sayılı Kanun ile 31.07.2026 tarihinden itibaren kanuni (yasal) faiz oranı yıllık %31\'dir (31.12.2025 reeskont oranı %38,75 × 0,80). 01.06.2024 – 30.07.2026 arasındaki günler için yıllık %24 uygulanır.'],
        ['q' => '2026 ticari temerrüt (avans) faizi oranı kaç?', 'a' => 'TCMB\'nin 31.12.2025 tarihindeki avans faiz oranı %39,75 olduğundan 2026 için ticari temerrüt faizi yıllık %39,75\'tir. 30.06.2026\'daki avans oranı değişmediği için yılın ikinci yarısında da aynı oran geçerlidir.'],
        ['q' => 'Yasal faiz ile ticari faiz arasındaki fark nedir?', 'a' => 'Kanuni faiz, sözleşmede oran belirlenmemiş her para borcunda uygulanır. Ticari temerrüt faizi ise yalnızca ticari işlerde, borçlu temerrüde düştüğünde istenebilir ve TCMB avans oranına bağlıdır; genellikle kanuni faizden yüksektir.'],
        ['q' => '2027 yılında yasal faiz oranı nasıl belirlenecek?', 'a' => '2027 oranı, TCMB\'nin 31.12.2026 tarihindeki reeskont oranının %80\'i olacaktır. 30.06.2027\'deki reeskont oranı bundan 5 puan veya daha çok farklıysa yılın ikinci yarısında 30 Haziran oranının %80\'i uygulanır.'],
        ['q' => 'Faize faiz işletilebilir mi?', 'a' => 'Hayır. 3095 sayılı Kanun\'un 3. maddesine göre kanuni faiz ve temerrüt faizi hesaplanırken mürekkep faiz yürütülmez; faiz yalnızca anaparaya işler.'],
        ['q' => 'Gün sayısına faiz başlangıç günü dahil mi?', 'a' => 'Kanunda açık bir kural yoktur. Yaygın uygulama başlangıç gününü hariç tutup ödeme gününü dahil etmektir; araçta her iki günü dahil eden seçenek de bulunur.'],
    ],
    'settings' => [
        ['yasal_faiz_tarihcesi', '[["2005-05-01",12],["2006-01-01",9],["2024-06-01",24],["2026-07-31",31]]', 'Kanuni (yasal) faiz tarihçesi — JSON [["başlangıç YYYY-AA-GG", yıllık %], …] (3095 md. 1). Son satırın yılından sonraki yıllar reeskont tarihçesinden 7589 s.K. kuralıyla (× %80) türetilir.', 17],
        ['tcmb_reeskont_avans_tarihcesi', '[["2019-12-21",12.75,13.75],["2020-06-13",9,10],["2020-12-19",15.75,16.75],["2021-12-31",14.75,15.75],["2022-12-31",9.75,10.75],["2023-06-24",15.75,16.75],["2023-09-01",25.75,26.75],["2023-09-28",30.75,31.75],["2023-11-01",35.75,36.75],["2023-12-01",40.75,41.75],["2023-12-23",43.25,44.25],["2024-04-01",50.75,51.75],["2024-12-28",48.25,49.25],["2025-03-08",43.25,44.25],["2025-09-17",41.25,42.25],["2025-12-20",38.75,39.75]]', 'TCMB reeskont/avans oranları — JSON [["yürürlük YYYY-AA-GG", reeskont %, avans %], …]. Ticari temerrüt faizi ve 2027 sonrası kanuni faiz bundan türetilir; her ocak, temmuz ve TCMB değişikliğinde güncelleyin.', 18],
        ['ttk1530_tablosu', '{"2019":[21.25,245],"2020":[15,260],"2021":[18.25,385],"2022":[17.25,555],"2023":[11.75,800],"2024":[48,1310],"2025":[53.25,1475],"2026":[43,2020]}', 'TTK md. 1530 temerrüt faizi ve asgari giderim tutarı — JSON {"yıl": [yıllık %, TL], …} (TCMB tebliği, her yıl ocak başında Resmî Gazete).', 19],
    ],
];
