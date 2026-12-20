<?php
declare(strict_types=1);

// Migration 0147 öncesi varsayılan metinler (dondurulmuş): sadeleştirmenin sayı, bağlantı, formül ve SSS kaybetmediğini test denetler
// (dev/tests/_sayfa_fotograflari_faiz_ticari_dogrulama.php); 0147 özetleri bu metinlerin sha256 değeridir. Elle değiştirilmez.
return [
    'sgk-borcu-taksitlendirme-hesaplama' => '<h2>SGK borcu tecil ve taksitlendirme nedir?</h2>
<p>Vadesinde ödenemeyen SGK prim borçları (4/a işveren primleri ve 4/b Bağ-Kur primleri dahil), 6183 sayılı Kanun\'un 48. maddesine göre borçlunun başvurusu üzerine tecil edilip taksitle ödenebilir. Borç silinmez, gecikme zammı da kaldırılmaz; tecil edilen tutara, tecil tarihinden her taksitin ödeneceği güne kadar <strong>tecil faizi</strong> eklenir.</p>
<p>Bu işlem bir af ya da yapılandırma kanunu değildir; başvuru SGK il/merkez müdürlüğüne yapılır ve ödeme planını SGK onaylar. Bu araç, başvurudan önce taksit tutarlarını ve toplam faiz yükünü öngörmek için kullanılır; kesin plan SGK\'nın düzenleyeceği tecil ve taksitlendirme belgesinde yer alır.</p>

<h2>Hesaplama nasıl yapılır?</h2>
<ol>
<li>Tecil edilecek toplam borç belirlenir. Bu tutar, başvuru tarihine kadar işlemiş gecikme cezası ve gecikme zammı dahil prim borcudur; tutarı SGK\'nın borç dökümünden alın.</li>
<li>Toplam borç taksit sayısına bölünür; kuruş farkı son taksite eklenir.</li>
<li>Her taksit için başvuru tarihinden o taksitin ödeme tarihine kadar geçen gün sayısı bulunur.</li>
<li>Her taksitin faizi ayrı ayrı hesaplanır ve ana taksitle birlikte ödenir.</li>
</ol>
<p><code>Tecil faizi = Ana taksit × Yıllık tecil faizi oranı × Gün sayısı / 36.000</code></p>
<p>Faiz her taksitte yalnızca o taksitin ana parası üzerinden ve o taksite kadar geçen gün için hesaplandığından, ilk taksitlerin faizi düşük, son taksitlerin faizi yüksektir. Taksit sayısı arttıkça aylık ödeme azalır ama toplam faiz artar.</p>

<h2>Örnek</h2>
<p>50.000 TL borç, 12 taksit, %29 yıllık faiz, başvuru 31.12.2026, ilk taksit 31.01.2027 için aylık ana taksit 4.166,66 TL\'dir (kuruş farkıyla son taksit 4.166,74 TL). İlk taksitin 31 günlük faizi 4.166,66 × 29 × 31 / 36.000 = 104,05 TL\'dir; sonraki taksitlerde gün sayısı arttığı için faiz de artar. 365 gün sonra ödenen 12. taksitin faizi 1.225,14 TL, toplam faiz 7.931,37 TL\'dir.</p>
<p>Daha uzun vadeli bir örnek: 250.000 TL borç, 24 taksit, %29 faiz, başvuru 30.11.2026, ilk taksit 31.12.2026 (başvuru günü sayılmadan):</p>
<table>
<thead><tr><th>Taksit</th><th>Ödeme tarihi</th><th>Gün</th><th>Ana para</th><th>Tecil faizi</th><th>Taksit toplamı</th></tr></thead>
<tbody>
<tr><td>1</td><td>31.12.2026</td><td>31</td><td>10.416,66 TL</td><td>260,13 TL</td><td>10.676,79 TL</td></tr>
<tr><td>2</td><td>31.01.2027</td><td>62</td><td>10.416,66 TL</td><td>520,25 TL</td><td>10.936,91 TL</td></tr>
<tr><td>24</td><td>30.11.2028</td><td>731</td><td>10.416,82 TL</td><td>6.134,06 TL</td><td>16.550,88 TL</td></tr>
</tbody>
</table>
<p>Planın tamamında toplam tecil faizi 76.611,72 TL, toplam ödeme 326.611,72 TL, ortalama taksit 13.608,82 TL\'dir. Aynı borç 12 taksite bölündüğünde faiz yükü belirgin biçimde azalır; araçta taksit sayısını değiştirerek karşılaştırabilirsiniz.</p>
<p>İki örnek de genel oranla (%29) hesaplandı. Borç Kasım 2026 ve öncesine aitse ve başvuru ile ilk taksit 01.02.2027\'ye kadar yapılırsa 2026/24 sayılı Genelge gereği yıllık %18 uygulanır (aşağıda); bu durumda oran alanına 18 yazın.</p>
<p>%18 ile bir Bağ-Kur örneği: Ekim 2026\'ya kadar birikmiş 120.000 TL Bağ-Kur prim borcu (gecikme zammı dahil) için 15.01.2027\'de başvurulup ilk taksit 01.02.2027\'de ödenirse, 12 taksitte aylık ana taksit 10.000,00 TL olur. İlk taksitin 17 günlük faizi 10.000 × 18 × 17 / 36.000 = 85,00 TL, 01.01.2028\'de ödenen son taksitin 351 günlük faizi 1.755,00 TL\'dir. Toplam tecil faizi 10.975,00 TL, toplam ödeme 130.975,00 TL eder. Aynı borç 24 taksite bölünürse aylık ana taksit 5.000,00 TL\'ye iner, toplam faiz 21.952,50 TL\'ye çıkar.</p>

<h2>Güncel tecil şartları</h2>
<ul>
<li><strong>Süre:</strong> 7582 sayılı Kanun (Resmî Gazete 04.06.2026) ile 6183 sayılı Kanun md. 48\'deki azami tecil süresi 36 aydan 72 aya çıkarıldı. SGK, 2026/15 sayılı Genelge ile likidite oranı 0,51–1,00 olan borçlulara en fazla 36 ay, 0,50 ve altında olanlara en fazla 72 ay süre tanır.</li>
<li><strong>Teminat:</strong> 11414 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 13.06.2026) ile teminatsız tecil sınırı 10.000.000 TL oldu; SGK, 2026/15 sayılı Genelge ile bu sınırı prim borçlarında da uygular. Sınırı aşan kısmın yarısı kadar teminat istenir. Örneğin 12.500.000 TL\'lik borçta (12.500.000 − 10.000.000) / 2 = 1.250.000 TL teminat gerekir. Araçta kullanılan sınır ve oran, formdaki "Teminat ve gün hesabı ayarları" bölümünde gösterilir ve değiştirilebilir.</li>
<li><strong>Faiz:</strong> 5510 sayılı Kanun md. 88 gereği SGK alacaklarında 6183 sayılı Kanun uygulanır; tecil (md. 48) bu maddedeki istisnalar arasında değildir. Bu nedenle Kurum, Tahsilat Genel Tebliği ile belirlenen tecil faizi oranını uygular: Seri: C Sıra No: 10 Tebliğ (Resmî Gazete 27.11.2026, sayı 33443) ile oran <strong>27.11.2026\'dan itibaren yıllık %29</strong>\'dur. 13.11.2025–26.11.2026 arasında Seri: C Sıra No: 9 ile belirlenen yıllık %39 uygulanmıştı. Bu oranlar ve SGK 2026/15 sayılı Genelge ile başvurusu ve ilk taksiti 31.08.2026\'ya kadar yapılan tecillerdeki geçici %29 da SGK\'da aynen uygulandı. Araç bugün yürürlükteki yıllık %{{deger:sgk_tecil_faizi}} oranıyla hesaplar; SGK\'nın ödeme planında farklı bir oran yazıyorsa oran alanına o oranı girin ve Kurum duyurusuyla karşılaştırın. Oranın tarihçesi <a href="/oranlar/gecikme-zammi-ve-tecil-faizi-orani">gecikme zammı ve tecil faizi oranı</a> sayfasındadır.</li>
<li><strong>Yıllık %18 özel tecil (SGK 2026/24 sayılı Genelge, 03.12.2026):</strong> Tahsilat Genel Tebliği (Seri: B Sıra No: 21) üzerine çıkarıldı. Kapsamı 4/a işverenlerinin ve 4/b sigortalılarının Kasım 2026 dahil önceki aylara ait prim ve işsizlik sigortası primi borçları ile 01.02.2027\'ye kadar tebliğ edilip kesinleşen idari para cezalarıdır (gecikme cezası ve zammıyla birlikte). Başvuru ve ilk taksitin (peşinat) tamamının ödenmesi için son gün 01.02.2027\'dir (31.01.2027 pazar); peşinat bu tarihe kadar ödenmezse %18 uygulanmaz. Azami süre likidite oranı 0,50\'nin üzerindeyse 48 ay, 0,50 ve altındaysa 72 aydır; çok zor durum belgesi verilmezse 48 aydır. 03.12.2026\'dan önce başlamış tecillerde başvuru gerekmeden 03.12.2026\'dan itibaren %18 hesaplanır; bu tarihten önceki günlere o dönemin oranı uygulanır. 36 aya kadar tecil edilmiş borçlarda 01.02.2027\'ye kadar istenirse kalan taksitlere en fazla 12 taksit eklenebilir. Aralık 2026 ve sonraki aylara ait borçlar bu kapsama girmez.</li>
<li>Taksitlerin ve cari dönem primlerinin aksatılmadan ödenmesi gerekir; aksi halde tecil bozulabilir ve kalan borç gecikme zammıyla birlikte takibe alınır.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tecil faizi, gecikme zammından farklıdır. Gecikme zammı vadesinde ödenmeyen borca tecil tarihine kadar işler; tecilden sonra borca tecil faizi uygulanır. Tecil öncesi birikmiş zammı görmek için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> aracını kullanabilirsiniz.</li>
<li>Tek bir tutar ve süre için faizi hızlıca görmek isterseniz <a href="/araclar/tecil-faizi-hesaplama">tecil faizi hesaplama</a> aracı daha uygundur.</li>
<li>Nakit planı yaparken tecil taksitine ek olarak her ay o ayın cari priminin de ödeneceğini hesaba katın. Örneğin aylık 15.000 TL cari primi olan bir işveren, 24 taksitli örnekteki ilk ay için toplam 25.676,79 TL ödeme yapar.</li>
<li>Gün sayısına başvuru gününün katılıp katılmayacağı uygulamaya göre değişebilir; araçta bu seçenek ayrıca sunulur. Bir günlük fark, faizde küçük bir değişiklik yaratır.</li>
<li>Bağ-Kur borcunda cari aylık primin tutarını kontrol etmek için <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a> aracını kullanabilirsiniz. SGK iletişim numaraları <a href="/kurum-numaralari">kurum numaraları</a> sayfasında listelenmiştir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun</a> md. 48 (7582 sayılı Kanunla değişik); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 88 (6183\'ün SGK alacaklarında uygulanması; md. 51 hariç); 11414 sayılı Cumhurbaşkanı Kararı (teminatsız tecil sınırı); Tahsilat Genel Tebliği Seri: C Sıra No: 10 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261127.htm">Resmî Gazete 27.11.2026, sayı 33443</a>; tecil faizi yıllık %29) ve Seri: B Sıra No: 21 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261203.htm">Resmî Gazete 03.12.2026, sayı 33449</a>; yıllık %18); SGK 2026/15 sayılı Genelge (19.06.2026); SGK 2026/24 sayılı Genelge (03.12.2026, sayı E-71266071-206.16.01-155673602; %18 tecil faiz oranıyla uygulanacak tecil işlemleri).</p>',
    'yasal-faiz-hesaplama' => '<h2>Yasal faiz ve temerrüt faizi nedir?</h2>
<p>Bir para borcunda faiz oranı sözleşmede kararlaştırılmamışsa uygulanacak oran, 3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun ile belirlenir. Kanunun 1. maddesindeki <strong>kanuni faiz</strong> (halk arasında yasal faiz), Türk Borçlar Kanunu ve Türk Ticaret Kanunu\'na göre faiz ödenmesi gereken hallerde, taraflar oran belirlememişse uygulanır. 2. madde ise <strong>temerrüt faizini</strong> düzenler: vadesi gelen para borcunu ödemeyen ve temerrüde düşen borçlu, sözleşmede aksi kararlaştırılmadıkça geçmiş günler için kanuni faiz oranında temerrüt faizi öder.</p>
<p>Ticari işlerde alacaklının durumu farklıdır. Türkiye Cumhuriyet Merkez Bankası\'nın (TCMB) önceki yılın 31 Aralık günü kısa vadeli avanslar için uyguladığı faiz oranı kanuni faizden yüksekse, arada sözleşme olmasa bile ticari işlerde temerrüt faizi bu oran üzerinden istenebilir. Bu orana uygulamada <strong>avans faizi</strong> veya ticari temerrüt faizi denir. Avans oranı 30 Haziran günü önceki yılın 31 Aralık oranından beş puan veya daha çok farklıysa, yılın ikinci yarısında 30 Haziran\'daki oran geçerli olur. Sözleşmedeki akdi faiz bu oranların üstündeyse temerrüt faizi akdi faizden az olamaz.</p>

<h2>7589 sayılı Kanun ile kanuni faizde yapılan değişiklik</h2>
<p>Kanuni faiz oranı uzun süre Bakanlar Kurulu ve Cumhurbaşkanı kararlarıyla belirlendi: 01.05.2005\'ten itibaren yıllık %12, 01.01.2006\'dan itibaren %9, 8485 sayılı Cumhurbaşkanı Kararı ile 01.06.2024\'ten itibaren %24. 31.07.2026 tarihli ve 33326 sayılı Resmî Gazete\'de yayımlanan 7589 sayılı Kanun ile 3095 sayılı Kanun\'un 1. maddesi değiştirildi ve oran bir kurala bağlandı: kanuni faiz yıllık olarak, TCMB\'nin önceki yılın 31 Aralık günü kısa vadeli kredi işlemlerinde uyguladığı <strong>reeskont oranının yüzde sekseni</strong> üzerinden hesaplanır. Reeskont oranı 30 Haziran günü önceki yılın 31 Aralık oranından beş puan veya daha çok farklıysa, yılın ikinci yarısında 30 Haziran oranının yüzde sekseni geçerli olur.</p>
<p>Düzenleme yayımı tarihinde yürürlüğe girdi. 31.12.2025 tarihindeki reeskont oranı %38,75 olduğundan 31.07.2026\'dan itibaren kanuni faiz oranı 38,75 × 0,80 = <strong>yıllık %31</strong>\'dir; 30.07.2026\'ya kadar olan günler için %24 uygulanır. 2027 yılının oranı 31.12.2026 tarihindeki reeskont oranına bağlıdır. Araç, oran tablosunda bulunmayan yılları (2027 ve sonrası) TCMB reeskont tarihçesinden kanun kuralıyla türetir; oran hesap tarihinde henüz kesinleşmemişse ilgili satırı yıldızla işaretleyip bilinen son oranla tahmini hesap yapar.</p>

<h2>Ticari iş nedir, hangi faiz uygulanır?</h2>
<p>Türk Ticaret Kanunu\'na göre bir ticari işletmeyi ilgilendiren bütün işlem ve fiiller ticari iştir (md. 3). Bir tacirin borçlarının ticari olması asıldır; gerçek kişi tacir, işlemin ticari işletmesiyle ilgili olmadığını karşı tarafa açıkça bildirmişse veya durum bunun ticari sayılmasına imkân vermiyorsa borç adi sayılır. Taraflardan yalnız biri için ticari olan sözleşmeler, kanunda aksine hüküm yoksa diğeri için de ticari sayılır (md. 19). Ticari iş niteliği taşıyan borçta alacaklı avans faizini isteyebilir; adi işlerde (ör. iki tüketici arasındaki borç, kira alacağı gibi çoğu durumda) kanuni faiz uygulanır.</p>
<p>Ticari temerrüt faizi 6 aylık kurala göre şu oranlarla uygulanır: 2020 %13,75; 2021 %16,75; 2022 %15,75; 2023 ilk yarı %10,75, ikinci yarı %16,75; 2024 ilk yarı %44,25, ikinci yarı %51,75; 2025 ilk yarı %49,25, ikinci yarı %44,25 (30.06.2025 oranı tam 5 puan farklı olduğu için); 2026 %39,75. Bazı kurumlar ve bilirkişi raporları ise avans oranını TCMB\'nin her değişiklik tarihinden itibaren uygular. Araçta iki uygulama da seçilebilir; kanun metnine uygun olan varsayılan seçenek 6 aylık kuraldır.</p>

<h2>TTK 1530 geç ödeme faizinin farkı</h2>
<p>Türk Ticaret Kanunu\'nun 1530. maddesi, ticari işlemlerde mal ve hizmet tedariki karşılığı ödenecek bedellerde geç ödemeyi ayrıca düzenler. Bu kapsamda borçlu temerrüde düştüğünde, sözleşmede faiz oranı kararlaştırılmamışsa veya kararlaştırılan oran çok düşükse, TCMB\'nin her yıl Resmî Gazete\'de ilan ettiği oran uygulanır. Oran takvim yılı bazında belirlenir: 2024 %48, 2025 %53,25, 2026 %43. Alacaklı ayrıca, alacağın tahsili için yaptığı masraflar karşılığında TCMB\'nin ilan ettiği <strong>asgari giderim tutarını</strong> (2026 için 2.020 TL) isteyebilir. Tüketici işlemleri bu madde kapsamında değildir. Araç TTK 1530 seçeneğinde oranı her yıl için ayrı uygular ve temerrüt yılının asgari giderim tutarını bilgi olarak gösterir; bu tutar faiz toplamına eklenmez.</p>

<h2>Hesaplama yöntemi</h2>
<p>Kanuni faiz ve temerrüt faizi hesaplanırken mürekkep faiz yürütülmez (3095 md. 3); yani işlemiş faiz anaparaya eklenip yeniden faize konu edilmez. Bu nedenle araç basit faiz uygular:</p>
<p><code>Faiz = Anapara × Yıllık oran × Gün sayısı / (100 × 365)</code></p>
<p>Süre, oranın değiştiği tarihlerde dönemlere bölünür ve her dönemin faizi o dönemin oranıyla ayrı hesaplanıp toplanır. Gün sayımında yaygın uygulama, faizin başladığı günü hariç tutup ödeme gününü dahil etmektir; araçta "her iki gün dahil" seçeneği de vardır. Artık yıllarda yıllık oranın 365\'e mi 366\'ya mı bölüneceğine ilişkin açık bir kural yoktur; uygulamada ve icra hesaplarında yaygın olan 365 gün varsayılandır, isteyen "gerçek gün" seçeneğiyle artık yıl günlerini 366\'ya bölebilir.</p>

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
<p>Her iki gün dahil edilirse ilk dönem 211 gün olur ve toplam faiz 26.953,42 TL\'ye çıkar. Aynı alacak ticari iş niteliğindeyse 364 gün × %39,75 ile ticari temerrüt faizi 39.641,10 TL\'dir. 2025 yılının tamamı için (01.01.2025 – 31.12.2025) ticari temerrüt faizi 6 aylık kurala göre 46.594,52 TL (180 gün %49,25 + 184 gün %44,25), TCMB değişiklik tarihlerine göre ise 44.356,17 TL\'dir; iki yöntem arasındaki fark bu nedenle önemlidir.</p>

<h2>İcra takibinde kullanım</h2>
<p>İlamsız icra takibinde takip talebinde asıl alacak, takip tarihine kadar işlemiş faiz ve takipten sonra işleyecek faizin türü ile oranı ayrı ayrı gösterilir. İşlemiş faizi bulmak için araçta bitiş tarihi olarak takip tarihini girin. Takipten sonraki dönem için genellikle "asıl alacağa takip tarihinden itibaren değişen oranlarda kanuni (veya avans) faiz" talep edilir; işlemiş faiz asıl alacağa eklenerek faiz yürütülmez. Temerrüt tarihi; kesin vadeli borçlarda vade gününe, diğerlerinde ihtarın borçluya ulaştığı güne göre belirlenir ve sonucu doğrudan etkiler.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sözleşmede faiz oranı kararlaştırılmışsa öncelik sözleşmenindir; araçta "Sabit oran" seçeneğini kullanın.</li>
<li>Oran tabloları 01.05.2005\'ten (kanuni faiz), 2020\'den (ticari temerrüt faizi) ve 2019\'dan (TTK 1530) başlar; daha eski başlangıç tarihleri için hesap yapılmaz.</li>
<li>Vergi ve SGK borçlarına kanuni faiz değil gecikme zammı uygulanır; bunun için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> aracını kullanın.</li>
<li>Yıldızla işaretli satırlar, hesap tarihinde henüz kesinleşmemiş oranla yapılan tahmini hesaptır.</li>
</ul>

<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3095&amp;MevzuatTur=1&amp;MevzuatTertip=5">3095 sayılı Kanun</a> md. 1, 2 ve 3 (<a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.5.3095.pdf">mevzuat.gov.tr</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7589&amp;MevzuatTur=1&amp;MevzuatTertip=5">7589 sayılı Kanun</a> md. 10, <a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731.htm">RG 31.07.2026/33326</a> (<a href="https://www.resmigazete.gov.tr/eskiler/2026/07/20260731-1.htm">Resmî Gazete</a>); TCMB reeskont ve avans faiz oranları (<a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Temel+Faaliyetler/Para+Politikasi/Reeskont+ve+Avans+Faiz+Oranlari">tcmb.gov.tr</a>); TTK md. 1530 uyarınca belirlenen temerrüt faiz oranı ve asgari giderim tutarı (<a href="https://www.tcmb.gov.tr/wps/wcm/connect/TR/TCMB+TR/Main+Menu/Istatistikler/Piyasa+Verileri/TTK+Md.+1530">tcmb.gov.tr</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 3, 19 ve 1530.</p>
<p>Kanuni faiz ve ticari temerrüt faizinin tüm dönemleri için <a href="/oranlar/yasal-faiz-orani">yasal faiz oranı</a> sayfasına bakabilirsiniz.</p>
<p>Son kontrol: 23.11.2026. Oran tabloları her yıl ocak ve temmuz aylarında (31 Aralık ve 30 Haziran oranları için), TCMB\'nin reeskont ve avans oranlarını değiştirdiği tarihlerde ve TTK 1530 tebliği yayımlandığında güncellenir. Sonuç bilgilendirme amaçlıdır; uyuşmazlıkta faiz türü, başlangıç tarihi ve oran mahkeme veya icra dairesince belirlenir.</p>',
    'mevduat-faizi-hesaplama' => '<h2>Mevduat faizi nasıl hesaplanır?</h2>
<p>Bankalar vadeli mevduatın faizini basit faizle ve 365 gün esasıyla hesaplar. İlan edilen oran yıllık brüt orandır; vade sonunda bu faizden gelir vergisi tevkifatı (stopaj) kesilir ve kalan net faiz anaparaya eklenir.</p>
<ol>
<li><code>Brüt faiz = Anapara × Yıllık oran × Gün / 36.500</code></li>
<li><code>Stopaj = Brüt faiz × Stopaj oranı / 100</code></li>
<li><code>Net faiz = Brüt faiz − Stopaj</code>; <code>Vade sonu tutarı = Anapara + Net faiz</code></li>
</ol>
<p>Araç ayrıca iki karşılaştırma oranı verir. <strong>Yıllık net getiri (basit)</strong>, net faizin bir yıla oranlanmış halidir: <code>Net faiz / Anapara × 36.500 / Gün</code>. <strong>Vade yenilenirse yıllık getiri</strong> ise mevduatın yıl boyunca aynı oran ve vadeyle, faiziyle birlikte yenilendiği varsayımıyla hesaplanan bileşik getiridir: <code>(1 + Net faiz / Anapara)<sup>365 / Gün</sup> − 1</code>.</p>

<h2>Mevduat stopaj oranları</h2>
<p>Mevduat faizinden yapılacak tevkifat Gelir Vergisi Kanunu\'nun geçici 67. maddesine dayanır; oranlar 2006/10731 sayılı Bakanlar Kurulu Kararı ve onu değiştiren Cumhurbaşkanı kararlarıyla belirlenir. 10041 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 09.07.2025, sayı 32951) ile Türk lirası cinsinden hesaplarda oranlar artırılmıştır. 10041 sayılı Karar, Bakanlar Kurulu Kararının kalıcı hükmünü (md. 1/d) değiştirmiştir; geçmişteki indirimli oranlardan farklı olarak bir bitiş tarihi yoktur. 11444 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 20.06.2026, sayı 33286) ise yalnızca Devlet tahvili, Hazine bonosu ve kamu kira sertifikalarına ilişkin geçici 4. maddedeki süreyi 31.12.2026\'ya uzatmıştır; mevduat oranlarını kapsamaz. Buna göre 09.07.2025 tarihinden itibaren açılan veya vadesi yenilenen hesaplarda uygulanan oranlar şunlardır (son kontrol: 23.11.2026; yeni bir Cumhurbaşkanı Kararı çıkana kadar geçerlidir):</p>
<table>
<thead><tr><th>Hesap türü ve vade</th><th>Stopaj oranı</th></tr></thead>
<tbody>
<tr><td>TL mevduat, katılma hesabı ve kur korumalı hesap: vadesiz, ihbarlı ve 6 aya kadar vadeli</td><td>%17,5</td></tr>
<tr><td>TL: 6 aydan uzun, 1 yıla kadar vadeli</td><td>%15</td></tr>
<tr><td>TL: 1 yıldan uzun vadeli</td><td>%10</td></tr>
<tr><td>Döviz tevdiat hesapları (28.06.2023\'ten itibaren açılan veya yenilenen, tüm vadeler)</td><td>%25</td></tr>
</tbody>
</table>
<p>Oran, hesabın açıldığı veya vadesinin yenilendiği tarihte yürürlükte olan karara göre belirlenir ve vade boyunca değişmez. Araç vadeyi gün olarak aldığı için dilimi gün sayısına göre seçer: 182 güne kadar "6 aya kadar", 365 güne kadar "1 yıla kadar", daha uzunsa "1 yıldan uzun". Ay olarak açılan hesaplarda banka dilimi takvim ayına göre belirler; sınırdaki vadelerde dilimi "Stopaj ayarları" bölümünden seçebilir veya bankanın uyguladığı oranı elle girebilirsiniz.</p>

<h2>Örnek hesaplama</h2>
<p><strong>32 günlük TL mevduat:</strong> 500.000 TL, yıllık %40 brüt oranla 32 gün vadeye yatırılsın.</p>
<ul>
<li>Brüt faiz: 500.000 × 40 × 32 / 36.500 = <strong>17.534,25 TL</strong></li>
<li>Stopaj (%17,5, vade 6 aya kadar): 17.534,25 × 17,5 / 100 = 3.068,49 TL</li>
<li>Net faiz: 17.534,25 − 3.068,49 = <strong>14.465,76 TL</strong>; vade sonu tutarı 514.465,76 TL</li>
<li>Yıllık net getiri (basit): 14.465,76 / 500.000 × 36.500 / 32 = %33; aynı koşullarla bir yıl boyunca yenilenirse yaklaşık %38,45</li>
</ul>
<p><strong>Uzun vadeler:</strong> Aynı tutar %36 oranla 365 gün vadeye yatırılırsa brüt faiz 180.000 TL, stopaj (%15) 27.000 TL, net faiz 153.000 TL olur. %30 oranla 400 günlük vadede brüt faiz 164.383,56 TL, stopaj (%10) 16.438,36 TL, net faiz 147.945,20 TL\'dir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Stopaj gerçek kişiler için nihai vergidir; mevduat faizi için ayrıca beyanname verilmez. Ticari işletmeye kayıtlı mevduatta faiz ticari kazanca girer, kesilen stopaj beyan edilen vergiden mahsup edilir.</li>
<li>Vadesiz hesaplarda faiz genellikle çok düşüktür veya hiç ödenmez; stopaj oranı vadesiz hesaplarda da 6 aya kadar vadeli hesaplarla aynıdır.</li>
<li>Bankaların ilan ettiği "net getiri" veya "hesaba geçecek tutar" bilgisi kuruş düzeyinde farklı çıkabilir; bazı bankalar faizi farklı yuvarlar veya hafta sonuna denk gelen vadeyi uzatır.</li>
<li>Kesirli dönem, kapitalizasyon sıklığı veya stopajsız bileşik faiz senaryoları için <a href="/araclar/faiz-hesaplama">basit ve bileşik faiz hesaplama</a> aracını kullanın.</li>
<li>Repo, hazine bonosu, tahvil ve yatırım fonu getirisinin stopajı mevduattan farklı oranlara tabidir; bunlar için <a href="/araclar/menkul-kiymet-getiri-hesaplama">menkul kıymet getirisi ve stopaj hesaplama</a> aracını kullanın.</li>
<li>Oranlar Cumhurbaşkanı Kararı ile sık değiştirilir. Hesabınızı açmadan önce bankanın dekontundaki stopaj oranını kontrol edin; farklıysa oranı elle girin.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> geçici 67. madde; 2006/10731 sayılı Bakanlar Kurulu Kararı eki Karar md. 1 (d) bendi; döviz tevdiat hesapları için 7332 sayılı Cumhurbaşkanı Kararı (27.06.2023, vade ayrımı olmaksızın %25); 10041 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/07/20250709.htm">RG 09.07.2025/32951</a>) — TL mevduat ve katılma hesaplarında 6 aya kadar vadede %15\'ten %17,5\'e, 1 yıla kadar vadede %12\'den %15\'e artış; 1 yıldan uzun vadede %10 değişmedi. 11444 sayılı Karar (<a href="https://www.resmigazete.gov.tr/eskiler/2026/06/20260620.htm">RG 20.06.2026/33286</a>) yalnızca 1.7.2026\'dan itibaren iktisap edilen Devlet tahvili, Hazine bonosu ve kamu kira sertifikası gelirlerine ilişkin süreyi uzatmış, mevduat oranlarını değiştirmemiştir.</p>',
    'yapilandirma-hesaplama' => '<h2>Borç yapılandırması nedir?</h2>
<p>Yapılandırma, vadesi geçmiş vergi, SGK primi ve diğer kamu alacaklarının özel bir kanunla, fer\'i alacaklardan (gecikme zammı, gecikme faizi, bazı cezalar) kısmen vazgeçilerek yeniden hesaplanması ve peşin ya da taksitle ödenmesidir. Son yıllarda 6736, 7143, 7256, 7326 ve 7440 sayılı kanunlarla benzer düzenlemeler yapılmıştır. Yapılandırma, her zaman başvurulabilen tecilden farklıdır: yalnızca bir kanun çıktığında ve o kanunun belirlediği süre içinde başvurulabilir.</p>
<p><strong>Güncel durum:</strong> 15.12.2026 itibarıyla başvurusu açık bir genel yapılandırma kanunu tespit edilmemiştir; araç geçmiş kanunların katsayılarıyla senaryo hesabı yapar. Esnafın borçlarına ilişkin teklif (2/3751, TBMM\'ye geliş 26.06.2026) Resmî Gazete\'de kanun olarak yayımlanmamıştır; içeriği bu hesaba yansıtılmamıştır. 2026\'daki düzenlemeler yapılandırma değil tecil niteliğindedir: 7582 sayılı Kanun ile 72 aya kadar tecil, Seri: B Sıra No: 20 tebliği (başvuru süresi 31.08.2026\'da bitti) ve 05.02.2027\'ye kadar başvurulabilen yıllık %18 faizli tecil (Seri: B Sıra No: 21, aşağıda).</p>
<p>2026 yılında basında "yapılandırma" olarak anılan uygulama, Tahsilat Genel Tebliği (Seri: B Sıra No: 20, Resmî Gazete 16.06.2026) ile getirilen düşük faizli tecildir: gecikme zammı silinmez, Yİ-ÜFE güncellemesi yapılmaz; 05.06.2026 dahil vadesi geçmiş vergi dairesi borçları yıllık %29 tecil faiziyle 72 aya kadar taksitlendirilebilmiştir. Başvuru süresi 31.08.2026 tarihinde sona ermiştir. Tahsilat Genel Tebliği (Seri: B Sıra No: 21, Resmî Gazete 03.12.2026) ise 30.11.2026 dahil vadesi gelmiş vergi dairesi borçlarına, 05.02.2027\'ye kadar başvurulursa yıllık %18 tecil faiziyle 72 aya kadar taksit imkânı verir; bu da gecikme zammını silmez. SGK prim borçlarında aynı oran 2026/24 sayılı Genelgeyle uygulanır. Bu tür tecil hesabı için vergi borcu tecil faizi aracını kullanın.</p>

<h2>Hazır senaryolar</h2>
<p>Araçta iki geçmiş kanunun ödeme hükümleri hazır senaryo olarak bulunur. Her ikisinde de tutarın tamamı ilk taksit süresinde peşin ödenirse katsayı uygulanmaz ve Yİ-ÜFE esasıyla hesaplanan tutarın %90\'ından vazgeçilir.</p>
<table>
<thead><tr><th>Kanun</th><th>Taksit aralığı</th><th>Taksit sayısı ve katsayı</th><th>Diğer</th></tr></thead>
<tbody>
<tr><td>7440 sayılı Kanun md. 9 (2023)</td><td>Aylık</td><td>12 → 1,09; 18 → 1,135; 24 → 1,18; 36 → 1,27; 48 → 1,36</td><td>—</td></tr>
<tr><td>7326 sayılı Kanun md. 9 (2021)</td><td>İki ayda bir</td><td>6 → 1,09; 9 → 1,135; 12 → 1,18; 18 → 1,27</td><td>İlk taksit süresinde ödenip kalanın tamamı ikinci taksit süresinde ödenirse Yİ-ÜFE tutarından ayrıca %50 indirim yapılır (7326 s.K. md. 9/3-b: tamamının ilk iki taksit süresinde ödenmesi hâlinde katsayı uygulanmaz)</td></tr>
</tbody>
</table>
<p>Yeni bir kanun yayımlandığında "Kendi değerlerim" seçeneğiyle kanundaki oran ve katsayıları girerek ön hesap yapabilirsiniz.</p>

<h2>Yapılandırma nasıl hesaplanır?</h2>
<ol>
<li><strong>Asıl borç</strong> belirlenir. Vergi aslı veya prim aslı yapılandırmada genellikle olduğu gibi kalır.</li>
<li>Gecikme zammı ve gecikme faizi yerine, vade tarihinden kanunun yayımına kadar geçen süredeki <strong>Yİ-ÜFE aylık değişim oranları</strong> esas alınarak bir güncelleme tutarı hesaplanır.</li>
<li>Asıl borç ile güncelleme tutarının toplamı <strong>yapılandırılmış tutardır</strong>.</li>
<li>Peşin ödemede katsayı uygulanmaz ve kanunda belirtilen tutardan (7326 ve 7440\'ta Yİ-ÜFE tutarından) belirli bir oranda indirim yapılır.</li>
<li>Taksitli ödemede yapılandırılmış tutar, seçilen taksit sayısına karşılık gelen <strong>katsayıyla</strong> çarpılır ve taksit sayısına bölünür.</li>
</ol>

<h2>Formül</h2>
<ul>
<li><code>Güncelleme tutarı = Asıl borç × Yİ-ÜFE oranı / 100</code></li>
<li><code>Yapılandırılmış tutar = Asıl borç + Güncelleme tutarı</code></li>
<li><code>Peşin tutar = Yapılandırılmış tutar − İndirim tabanı × Peşin indirim oranı / 100</code></li>
<li><code>Taksitli toplam = Yapılandırılmış tutar × Katsayı</code>, <code>Taksit = Taksitli toplam / Taksit sayısı</code></li>
</ul>

<h2>Örnek hesaplama</h2>
<p>Asıl vergi borcu <strong>100.000,00 TL</strong>, bugüne kadar işlemiş gecikme zammı 45.000,00 TL olsun. Yapılandırmasız durumda ödenecek tutar 145.000,00 TL\'dir. Yİ-ÜFE güncelleme oranının %30 olduğu varsayılsın (oran borcun vadesine göre değişir; burada örnek değerdir). Güncelleme tutarı 100.000 × %30 = 30.000,00 TL, yapılandırılmış tutar 130.000,00 TL olur. 7440 sayılı Kanun katsayılarıyla sonuç:</p>
<table>
<thead><tr><th>Seçenek</th><th>Hesap</th><th>Toplam</th><th>Aylık taksit</th><th>Yapılandırmasız duruma göre</th></tr></thead>
<tbody>
<tr><td>Peşin</td><td>130.000 − 30.000 × %90</td><td>103.000,00 TL</td><td>—</td><td>42.000,00 TL daha az</td></tr>
<tr><td>12 taksit</td><td>130.000 × 1,09</td><td>141.700,00 TL</td><td>11.808,33 TL</td><td>3.300,00 TL daha az</td></tr>
<tr><td>18 taksit</td><td>130.000 × 1,135</td><td>147.550,00 TL</td><td>8.197,22 TL</td><td>2.550,00 TL daha fazla</td></tr>
<tr><td>24 taksit</td><td>130.000 × 1,18</td><td>153.400,00 TL</td><td>6.391,67 TL</td><td>8.400,00 TL daha fazla</td></tr>
<tr><td>36 taksit</td><td>130.000 × 1,27</td><td>165.100,00 TL</td><td>4.586,11 TL</td><td>20.100,00 TL daha fazla</td></tr>
<tr><td>48 taksit</td><td>130.000 × 1,36</td><td>176.800,00 TL</td><td>3.683,33 TL</td><td>31.800,00 TL daha fazla</td></tr>
</tbody>
</table>
<p>Aynı borç 7326 sayılı Kanun senaryosunda 6 taksitte 141.700,00 TL (iki ayda bir 23.616,67 TL) tutar; tamamı ilk iki taksit süresinde ödenirse 130.000 − 30.000 × %50 = 115.000,00 TL ödenir. Örnekte görüldüğü gibi uzun vadeli taksit seçeneği, katsayı nedeniyle yapılandırmasız tutarı aşabilir; karar verirken her seçeneği karşılaştırmak gerekir.</p>

<h2>Yapılandırma yokken %18 tecil ne kadar tutar?</h2>
<p>Yapılandırma kanunu yokken aynı 145.000,00 TL\'lik borç (asıl 100.000 TL ve gecikme zammı 45.000 TL) için başvurulabilen yol, Seri: B Sıra No: 21 kapsamındaki yıllık %18 faizli tecildir. Gecikme zammı silinmez; tutarın tamamı taksitlere bölünür ve her taksite tecil faizi eklenir. 15.01.2027\'de başvurup ilk taksiti 15.02.2027\'de ödeyen borçlu için <a href="/araclar/tecil-faizi-hesaplama">tecil faizi hesaplama</a> aracının sonucu:</p>
<table>
<thead><tr><th>Seçenek</th><th>Toplam faiz</th><th>Toplam ödeme</th><th>Ortalama taksit</th></tr></thead>
<tbody>
<tr><td>12 taksit, %18 tecil</td><td>14.348,96 TL</td><td>159.348,96 TL</td><td>13.279,08 TL</td></tr>
<tr><td>24 taksit, %18 tecil</td><td>27.613,47 TL</td><td>172.613,47 TL</td><td>7.192,23 TL</td></tr>
</tbody>
</table>
<p>Yukarıdaki 7440 senaryosunda (Yİ-ÜFE oranı %30 varsayımıyla) aynı borç 12 taksitte 141.700,00 TL, 24 taksitte 153.400,00 TL tutuyordu. Fark, yapılandırmanın gecikme zammı yerine Yİ-ÜFE güncellemesi uygulamasından gelir. Yeni bir yapılandırma kanunu çıkacağı kesin değildir; beklemek, bu sürede borca gecikme zammı işlemeye devam ettiği için ayrıca maliyet doğurur.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Her yapılandırma kanunu kapsamı (hangi borçlar, hangi dönemler), oranları, katsayıları ve başvuru sürelerini ayrıca belirler. Yeni bir kanunda katsayılar geçmiş kanunlardan farklı olabilir.</li>
<li>Yİ-ÜFE oranı vade tarihine göre her borç kalemi için ayrı hesaplanır; farklı vadeli borçlarda kalem kalem hesap yapın.</li>
<li>Taksitlerin süresinde ödenmemesi yapılandırmanın bozulmasına ve fer\'i alacakların yeniden doğmasına yol açabilir. Kanunlarda genellikle sınırlı sayıda gecikmeye izin verilir.</li>
<li>Vergi cezalarında (vergi ziyaı, usulsüzlük) ve idari para cezalarında indirim kuralları ayrı düzenlenir ve bu hesapta yer almaz. Belediyeler ve spor kulüpleri için kanunlardaki uzun taksit seçenekleri de senaryolara dahil edilmemiştir.</li>
<li>Yapılandırma bilgisi duyurulduğunda bu sayfadaki durum notu güncellenir; resmî tutarı vergi dairesi veya SGK hesaplar.</li>
</ul>

<p>Yapılandırma kapsamı dışındaki vergi borçlarının taksit planı için <a href="/araclar/tecil-faizi-hesaplama">tecil faizi hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p>Her yapılandırma kendi özel kanununa dayanır. Hazır senaryolar: <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7440&amp;MevzuatTur=1&amp;MevzuatTertip=5">7440 sayılı Bazı Alacakların Yeniden Yapılandırılmasına ve Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun</a> md. 9 (<a href="https://www.resmigazete.gov.tr/eskiler/2023/03/20230312.htm">Resmî Gazete 12.03.2023, sayı 32130</a>) ve <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7326&amp;MevzuatTur=1&amp;MevzuatTertip=5">7326 sayılı Bazı Alacakların Yeniden Yapılandırılmasına ve Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun</a> md. 9 (<a href="https://www.resmigazete.gov.tr/eskiler/2021/06/20210609.htm">Resmî Gazete 09.06.2021, sayı 31506</a>). Yapılandırmasız durumda gecikme zammı <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Kanun</a> md. 51\'e, tecil ise md. 48\'e göre uygulanır. Durum bilgisi Resmî Gazete ve Gelir İdaresi duyuruları taranarak kontrol edilmiştir; kontrol tarihi 15.12.2026. Yeni bir düzenleme kısa sürede yayımlanabileceğinden başvurudan önce güncel duyuruyu kontrol edin.</p>',
    'kredi-hesaplama' => '<h2>Kredi taksiti nasıl hesaplanır?</h2>
<p>Bankaların ihtiyaç, taşıt, konut ve çoğu ticari kredide kullandığı yöntem eşit taksitli (anüite) ödeme planıdır. Her ay aynı tutar ödenir; ilk taksitlerde faiz payı yüksek, anapara payı düşüktür, vade ilerledikçe bu oran tersine döner.</p>
<p>Krediden alınan vergiler, Kaynak Kullanımını Destekleme Fonu (KKDF) kesintisi ve Banka ve Sigorta Muameleleri Vergisi (BSMV), faiz tutarı üzerinden hesaplanır. Bu nedenle bankalar taksiti, akdi faiz oranını vergi oranlarıyla büyüterek bulur:</p>
<ol>
<li><code>Vergili aylık oran i = Aylık faiz × (1 + KKDF oranı + BSMV oranı)</code></li>
<li><code>Taksit = Kredi tutarı × i / (1 − (1 + i)<sup>−n</sup>)</code>, n ay sayısı</li>
<li>Her ay: <code>Faiz = Kalan anapara × aylık faiz</code>, <code>KKDF = Faiz × KKDF oranı</code>, <code>BSMV = Faiz × BSMV oranı</code>, <code>Anapara = Taksit − Faiz − KKDF − BSMV</code></li>
</ol>
<p>Tutarlar her ay kuruşa yuvarlandığı için oluşan küçük fark son taksitte kapatılır; son taksit diğerlerinden birkaç kuruş farklı olabilir.</p>

<h2>Kredi türüne göre KKDF ve BSMV</h2>
<table>
<thead><tr><th>Kredi türü</th><th>KKDF</th><th>BSMV</th></tr></thead>
<tbody>
<tr><td>Tüketici kredisi (ihtiyaç, taşıt; gerçek kişiye ticari olmayan amaçla)</td><td>%15</td><td>%15</td></tr>
<tr><td>Konut kredisi (kullanım tarihinde adınıza kayıtlı başka konut yoksa)</td><td>Yok</td><td>Yok</td></tr>
<tr><td>Ticari TL kredi</td><td>%0</td><td>%5</td></tr>
</tbody>
</table>
<p>Tüketici kredilerinde BSMV oranı 7345 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 07.07.2023, sayı 32241) ile %10\'dan %15\'e çıkarılmıştır. Konut finansmanı kapsamındaki kredilerde KKDF alınmaz; BSMV istisnası ise 7491 sayılı Kanunla (RG 28.12.2023) değişik 6802 sayılı Kanun md. 29/1-(y) uyarınca, konut finansmanı kuruluşlarının (6362 sayılı Kanun md. 57/2) kredinin kullanıldığı tarih itibarıyla üzerine kayıtlı konutu olmayan tüketicilere kullandırdığı konut kredileriyle sınırlıdır. İstisna faizle birlikte tahsis ve dosya ücreti gibi lehe alınan paraların tamamını kapsar. Üzerine kayıtlı konutu olan tüketicide istisna yoktur; konut kredisi bir tüketici kredisi olduğundan faize ve tahsis ücretine %15 BSMV uygulanır (98/11591 sayılı BKK eki Karar md. 1/1-ğ). Araçta konut kredisi seçildiğinde "Üzerime kayıtlı bir konut var" kutusunu işaretlerseniz BSMV %15 ile hesaplanır. Döviz ve altın cinsinden kredilerde KKDF farklı (anapara üzerinden) uygulandığından bu araçla hesaplanmaz.</p>

<h2>Örnek hesaplama</h2>
<p><strong>İhtiyaç kredisi:</strong> 100.000 TL, aylık %3,50 faiz, 12 ay vade ve 500 TL tahsis ücreti.</p>
<ul>
<li>Vergili aylık oran: 3,50 × (1 + 0,15 + 0,15) = %4,55</li>
<li>Aylık taksit: 100.000 × 0,0455 / (1 − 1,0455<sup>−12</sup>) = <strong>10.998,01 TL</strong></li>
<li>1. taksitin dağılımı: faiz 3.500,00 TL, KKDF 525,00 TL, BSMV 525,00 TL, anapara 6.448,01 TL; kalan anapara 93.551,99 TL</li>
<li>12 ayda toplam faiz 24.596,99 TL, KKDF 3.689,55 TL, BSMV 3.689,55 TL; son taksit 10.997,98 TL</li>
<li>Toplam geri ödeme <strong>131.976,09 TL</strong>; tahsis ücretiyle birlikte toplam maliyet 32.476,09 TL, yıllık bileşik maliyet oranı yaklaşık %72,29</li>
</ul>
<p><strong>Konut kredisi:</strong> 2.000.000 TL, aylık %2,79, 120 ay; KKDF ve BSMV yoksa taksit 57.932,14 TL, toplam geri ödeme 6.951.856,20 TL olur.</p>
<p><strong>Ticari kredi:</strong> 500.000 TL, aylık %3, 24 ay; yalnızca %5 BSMV ile vergili oran %3,15, taksit 30.002,80 TL, toplam BSMV 10.479,40 TL ve toplam geri ödeme 720.067,25 TL\'dir.</p>

<h2>Eşit anaparalı ve balon ödemeli plan</h2>
<p>Araçta eşit taksitli plana ek olarak iki ödeme planı türü seçilebilir. Her ikisinde de faiz kalan anapara üzerinden işler, KKDF ve BSMV yine <strong>faiz tutarı üzerinden</strong> alınır; yalnız anaparanın vadeye dağılımı değişir.</p>
<table>
<thead><tr><th>Plan türü</th><th>Anapara</th><th>Taksit</th></tr></thead>
<tbody>
<tr><td>Eşit taksit (anüite)</td><td>Taksit − faiz − KKDF − BSMV</td><td>Her ay aynı: tutar × i / (1 − (1 + i)<sup>−n</sup>)</td></tr>
<tr><td>Eşit anapara (azalan taksit)</td><td>Her ay tutar / n (kuruş farkı son ayda)</td><td>Anapara + faiz + KKDF + BSMV; ilk ay en yüksek, her ay azalır</td></tr>
<tr><td>Balon ödemeli</td><td>Taksit − faiz − KKDF − BSMV; son ayda kalanın tamamı</td><td>(tutar − B / (1 + i)<sup>n</sup>) × i / (1 − (1 + i)<sup>−n</sup>); son taksit ≈ taksit + B</td></tr>
</tbody>
</table>
<p><strong>Eşit anapara örneği:</strong> 100.000 TL, aylık %3, 12 ay, tüketici kredisi (KKDF ve BSMV %15). Her ay 8.333,33 TL anapara ödenir. 1. ay faiz 3.000,00 TL, KKDF 450,00 TL, BSMV 450,00 TL olduğundan ilk taksit <strong>12.233,33 TL</strong>; 2. taksit 11.908,33 TL; son ay anapara 8.333,37 TL, faiz 250,00 TL ve son taksit <strong>8.658,37 TL</strong>. Toplam faiz 100.000 × 0,03 × 13 / 2 = 19.500 TL, vergiler 5.850 TL, toplam geri ödeme <strong>125.350,00 TL</strong>. Aynı kredi eşit taksitle daha fazla faiz öder, çünkü anapara daha yavaş azalır.</p>
<p><strong>Balon örneği:</strong> 100.000 TL, aylık %3, 12 ay, tüketici kredisi, son taksite 40.000 TL balon. Vergili oran %3,9; aylık taksit <strong>7.916,09 TL</strong>, son taksit balon dahil <strong>47.916,13 TL</strong>, toplam geri ödeme 134.993,12 TL. Taksit düşer, ancak balon tutarı vade boyunca faiz yürüttüğü için toplam maliyet eşit taksitli plandan yüksektir; araç farkı "toplam ödeme farkı" satırında gösterir.</p>
<p>Balon tutarı 0 ile kredi tutarı arasında olmalı ve vade en az 2 ay olmalıdır; 0 girilirse plan eşit taksitliyle aynıdır. Balon ödemeli yapı mevzuatta tanımlanmış bir yöntem değil, piyasa uygulamasıdır. Her banka ve her tüketici kredisi bu yapıyı sunmaz; taşıt kredilerinde vade ve kredi/değer sınırları BDDK düzenlemeleriyle belirlenir. Ticari kredilerde ödeme planı bankayla serbestçe kararlaştırılır. Muhasebe kaydında her taksitteki faiz, KKDF ve BSMV ayrı ayrı gider yazılır; ödeme planı tablosu bu ayrımı ay ay verir.</p>

<h2>Tahsis ücreti ve maliyet oranı</h2>
<p>Bankalar kredi kullandırımında tahsis ücreti alabilir. Tüketici ve konut kredilerinde bu ücret, Finansal Tüketicilerden Alınacak Ücretlere İlişkin Usul ve Esaslar Hakkında Tebliğ (Sayı: 2020/7) md. 10/1 uyarınca kullandırılan kredi anaparasının <strong>binde 5\'ini (BSMV hariç)</strong> geçemez. TCMB\'nin 13.01.2026 tarihli Uygulama Talimatı md. 3(e) de sınırlanan ücretlere BSMV\'nin dahil olmadığını belirtir; banka ücrete ayrıca BSMV ekler. BSMV oranı tüketici kredisinde <strong>%15</strong>\'tir (98/11591 sayılı BKK eki Karar md. 1/1-ğ, 7345 sayılı CK: tüketici kredisi kapsamında lehe alınan paraların tamamı; tahsis ücreti de buna dahildir), ticari kredide %5\'tir; üzerine kayıtlı konutu olmayan tüketicinin konut kredisinde ise tahsis ücretine de BSMV eklenmez (md. 29/1-y). Örneğin 100.000 TL\'lik ihtiyaç kredisinde 500 TL ücret ve 75 TL BSMV, toplam 575 TL ödeme sınır içindedir. Araçta tahsis ücretini BSMV dahil (ödediğiniz tutar) ya da BSMV hariç girebilirsiniz; sınır kontrolü her durumda BSMV hariç tutarla yapılır ve aşım varsa uyarı verilir. Toplam maliyete BSMV dahil ödenen tutar girer. Tahsis ücreti peşin ödendiği için elinize geçen tutar azalır; araçtaki <strong>yıllık maliyet oranı</strong> bu net tutar ile taksitler arasındaki iç verim oranının yıllık bileşik karşılığıdır ve faiz, vergiler ile tahsis ücretinin toplam etkisini gösterir. Bankanın sözleşme öncesi bilgi formundaki yıllık maliyet oranı; sigorta, ekspertiz ve ipotek gibi ek masrafları da içerebileceği için farklı çıkabilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Bankaların ilan ettiği oran genellikle vergiler hariç aylık akdi faizdir; araca bu oranı girin. Vergiler dahil oranı girerseniz vergiler iki kez sayılır.</li>
<li>Tüketici kredilerinde vade üst sınırları BDDK düzenlemeleriyle tutara göre belirlenir; araç bu sınırları denetlemez.</li>
<li>Erken kapamada kalan anapara ve o güne kadar işleyen faiz ödenir; tüketici kredilerinde erken ödeme indirimi 6502 sayılı Kanun md. 27\'ye göre hesaplanır (konut finansmanında md. 37).</li>
<li>Araç her ayı eşit dönem sayar; bankanın gün sayısına göre faiz hesabı ve ilk taksit tarihindeki kaymalar plana yansımaz. Sonuçlar bilgilendirme amaçlıdır; bankanın ödeme planı esastır.</li>
<li>Taksit dışında hayat ve konut sigortası, ekspertiz, ipotek tesis ücreti gibi masraflar olabilir; bunlar plana dahil değildir.</li>
<li>Faiz oranının tek başına etkisini görmek için <a href="/araclar/faiz-hesaplama">basit ve bileşik faiz</a> aracını kullanabilirsiniz.</li>
</ul>

<p>Krediyi vadesinden önce kapatmak için <a href="/araclar/kredi-erken-kapama-hesaplama">kredi erken kapama hesaplama</a>, kart borcu için <a href="/araclar/kredi-karti-gecikme-faizi-hesaplama">kredi kartı gecikme faizi hesaplama</a> aracını kullanabilirsiniz. Taşıt ya da makine alımında banka kredisini finansal kiralama teklifiyle karşılaştırmak için <a href="/araclar/leasing-kredi-karsilastirma">leasing mi kredi mi karşılaştırma</a> aracına bakın.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 28–33 (BSMV) ve md. 29/1-(y) (konut kredisi istisnası, 7491 sayılı Kanun md. 6 ile değişik; konut finansmanı kuruluşları <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6362&amp;MevzuatTur=1&amp;MevzuatTertip=5">6362 sayılı Kanun</a> md. 57/2) ve 98/11591 sayılı BKK eki Karar (7345 sayılı CK ile değişik); 88/12944 sayılı Kaynak Kullanımını Destekleme Fonu Hakkında Karar; tüketici kredilerinde %15 KKDF için 2010/974 sayılı BKK (KKDF Tebliği No: 6); ticari TL kredilerde KKDF oranını belirleyen 10094 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/07/20250718.htm">RG 18.07.2025, sayı 32959</a>; döviz ve altın kredilerinde %1); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6502&amp;MevzuatTur=1&amp;MevzuatTertip=5">6502 sayılı Tüketicinin Korunması Hakkında Kanun</a> md. 22 ve devamı (tüketici kredisi ve konut finansmanı sözleşmeleri); TCMB 2020/7 sayılı Tebliğ md. 10/1 (tahsis ücreti sınırı, BSMV hariç) ve 13.01.2026 tarihli Uygulama Talimatı md. 3(e). Oranlar son kontrol tarihi 02.12.2026 itibarıyla yazılmıştır; kredi kullanmadan önce bankanızın sözleşme öncesi bilgi formunu esas alın.</p>',
    'tecil-faizi-hesaplama' => '<h2>Vergi borcu tecili nedir?</h2>
<p>Vadesinde ödenemeyen vergi borçları, 6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun\'un 48. maddesine göre borçlunun başvurusu üzerine tecil edilerek taksitle ödenebilir. Tecil için borcun hemen ödenmesinin ya da cebren tahsilinin borçluyu çok zor duruma düşürecek olması gerekir ve talep vergi dairesince değerlendirilir. Tecil borcu silmez; tecil tarihine kadar işlemiş gecikme zammı borca eklenir, tecil tarihinden itibaren ise gecikme zammı yerine <strong>tecil faizi</strong> uygulanır.</p>

<h2>Tecil faizi nasıl hesaplanır?</h2>
<p>Tecil edilen toplam borç taksit sayısına eşit bölünür. Her taksitin tecil faizi, o taksitin ana tutarına, tecil talep tarihinden taksitin ödeneceği güne kadar geçen gün sayısı kadar ayrı ayrı hesaplanır. Böylece ilk taksitin faizi en düşük, son taksitin faizi en yüksek olur.</p>
<p>Gün sayısı Tahsilat Genel Tebliği (Seri: A Sıra No: 1) örneklerindeki kurala göre bulunur: vadesi geçtikten sonra yapılan başvuruda <strong>tecil talep tarihi ile ödeme günü süreye dahil edilir</strong>. Başvuru borcun vade tarihinden önce ya da vade gününde yapılmışsa tecil faizi vade tarihinden itibaren, vade günü hariç uygulanır; sayım vadeden sonraki günden başlar ve ödeme günü yine dahildir.</p>

<h2>Formül</h2>
<p><code>Tecil faizi = Ana taksit × Yıllık tecil faizi oranı × Gün / 36.000</code></p>
<ul>
<li><strong>Ana taksit:</strong> toplam borç / taksit sayısı. Kuruş farkı son taksite eklenir.</li>
<li><strong>Gün:</strong> başlangıç günü ile ödeme günü dahil sayılır. Başlangıç günü tecil talep tarihidir; talep vadeden önce ya da vade gününde yapıldıysa vade tarihinden sonraki gündür. Araçta borcun vade tarihi isteğe bağlıdır; boş bırakılırsa vadesi geçmiş borç kabul edilir. Başlangıç gününü saymama seçeneği gelişmiş ayarlarda bulunur.</li>
<li><strong>Taksit tarihleri:</strong> ilk taksit gününden itibaren her ay aynı gün; o ayda bu gün yoksa ayın son günü (31.01 → 28.02).</li>
</ul>

<h2>Örnek hesaplama</h2>
<p>Vadesi geçmiş <strong>120.000,00 TL</strong> vergi borcu için 01.12.2026 tarihinde tecil talep edilsin; borç yıllık <strong>%29</strong> tecil faiziyle, ilk taksit 31.12.2026 olmak üzere <strong>12 ay</strong> taksitlendirilsin. Aylık ana taksit 10.000,00 TL\'dir. Talep günü ve ödeme günü dahil olduğundan ilk taksit için 31 gün sayılır.</p>
<table>
<thead><tr><th>Taksit</th><th>Tarih</th><th>Gün</th><th>Hesap</th><th>Tecil faizi</th><th>Ödenecek</th></tr></thead>
<tbody>
<tr><td>1</td><td>31.12.2026</td><td>31</td><td>10.000 × 29 × 31 / 36.000</td><td>249,72 TL</td><td>10.249,72 TL</td></tr>
<tr><td>2</td><td>31.01.2027</td><td>62</td><td>10.000 × 29 × 62 / 36.000</td><td>499,44 TL</td><td>10.499,44 TL</td></tr>
<tr><td>12</td><td>30.11.2027</td><td>365</td><td>10.000 × 29 × 365 / 36.000</td><td>2.940,28 TL</td><td>12.940,28 TL</td></tr>
</tbody>
</table>
<p>On iki taksitin toplam tecil faizi <strong>19.091,66 TL</strong>, toplam ödeme <strong>139.091,66 TL</strong>, ortalama aylık ödeme 11.590,97 TL olur. Aynı borç tecil edilmeseydi gecikme zammı aylık %3,2 oranında işlemeye devam ederdi.</p>
<h3>Oran değişikliğinden önce yapılan başvuru</h3>
<p>Tahsilat Genel Tebliği (Seri: C Sıra No: 10) gereği 27.11.2026\'dan önceki başvurulara dayanılarak tecil edilen borçlarda faiz, başvuru tarihinden 26.11.2026\'ya kadar eski oranla (%39), 27.11.2026\'dan itibaren %29 ile hesaplanır. Örnek: 20.11.2026\'da başvurulan 12.000,00 TL borç tek taksitte 31.12.2026\'da ödensin. 20.11–26.11.2026 arası 7 gün %39, 27.11–31.12.2026 arası 35 gün %29 ile: 12.000 × (7 × 39 + 35 × 29) / 36.000 = <strong>429,33 TL</strong>. Tümüyle %39 uygulansaydı faiz 546,00 TL olurdu. Araçta oran alanını boş bırakırsanız her gün o tarihte yürürlükteki oranla hesaplanır; alana bir oran yazarsanız tüm sürede o oran kullanılır.</p>
<h3>27.11.2026\'dan önce tecil edilmiş borçlar</h3>
<p>Tecil kararı 27.11.2026\'dan önce verilmiş ve şartlara uygun ödenmekte olan borçlarda bölüşüm gün değil taksit vadesine göre yapılır (Seri: A Sıra No: 1, A/11-a): 27.11.2026\'ya kadar vadesi gelen taksitlere eski oran (%39), bu tarihten sonra ödenmesi gereken taksitlere yeni oran (%29) uygulanır. Örnek: 20.11.2026\'da başvurulup 27.11.2026\'dan önce tecil edilen 120.000,00 TL, 3 taksit (31.12.2026, 31.01.2027, 28.02.2027): 40.000 × 29 × 42 / 36.000 = 1.353,33; × 73 gün = 2.352,22; × 101 gün = 3.254,44; toplam <strong>6.959,99 TL</strong>. Aynı borç tecil kararı 27.11.2026\'dan sonra verilen bekleyen başvuru olsaydı gün bölüşümüyle 7.193,33 TL olurdu. Araçta bu durum için "Tecil kararı … tarihinden önce verildi ve taksitler ödeniyor" kutusunu işaretleyin.</p>
<h3>Tebliğdeki örneklerle gün sayısı</h3>
<p>Tahsilat Genel Tebliği (Seri: A Sıra No: 1) örneklerinde yıllık %24 oran kullanılmıştır:</p>
<ul>
<li><strong>Vadeden sonra başvuru:</strong> başvuru 05.04.2007, ilk taksit 24.04.2007 → 20 gün; ikinci taksit 24.05.2007 → 50 gün. 222,00 TL\'lik ikinci taksitin faizi 222 × 24 × 50 / 36.000 = 7,40 TL\'dir.</li>
<li><strong>Vadeden önce başvuru:</strong> vade 30.04.2007, başvuru 26.04.2007, ilk taksit 30.05.2007 → 30 gün (01.05.2007 ile 30.05.2007 dahil). 2.000,00 TL\'lik taksitin faizi 2.000 × 24 × 30 / 36.000 = 40,00 TL\'dir. Bu durumda araçta borcun vade tarihi alanını doldurun.</li>
</ul>
<p>Tebliğ örneklerinde taksit küsuratı ilk taksite eklenmiştir; araç kuruş farkını son taksite ekler. Toplam faiz bu nedenle birkaç kuruş farklı çıkabilir.</p>

<h2>Güncel oranlar</h2>
<p>Tecil faizi oranı Hazine ve Maliye Bakanlığınca Tahsilat Genel Tebliği ile belirlenir. Seri: C Sıra No: 10 Tebliğ (Resmî Gazete 27.11.2026, sayı 33443) ile <strong>27.11.2026</strong> tarihinden itibaren genel oran <strong>yıllık %29</strong>\'dur. 13.11.2025–26.11.2026 arasında Seri: C Sıra No: 9 Tebliğ ile belirlenen yıllık %39 uygulanmıştır. Bugün yürürlükteki genel tecil faizi: yıllık %{{deger:vergi_tecil_faizi}}.</p>
<h3>Yıllık %18 özel tecil (Seri: B Sıra No: 21)</h3>
<p>Tahsilat Genel Tebliği (Seri: B Sıra No: 21, Resmî Gazete 03.12.2026, sayı 33449) vergi dairelerine olan borçlar için genel orandan düşük faizli bir tecil getirdi. 30.11.2026 dahil vadesi gelmiş ve 03.12.2026\'ya kadar ödenmemiş alacaklar için <strong>05.02.2027\'ye kadar</strong> (bu tarih dahil) başvurulursa tecil faizi <strong>yıllık %18</strong> olur. İlk taksit Şubat 2027\'de ödenir; taksitler aylık ve eşittir.</p>
<table>
<thead><tr><th>Borçlu ya da borç türü</th><th>Azami taksit</th></tr></thead>
<tbody>
<tr><td>Bilanço ya da işletme esasına göre defter tutan faal mükellef, likidite oranı 0,50 ve üzeri</td><td>48</td></tr>
<tr><td>Aynı mükellef, likidite oranı 0,30\'dan büyük, 0,50\'den küçük</td><td>60</td></tr>
<tr><td>Aynı mükellef, likidite oranı 0,30 ve altı</td><td>72</td></tr>
<tr><td>Diğer borçlular</td><td>60</td></tr>
<tr><td>KDV ve buna bağlı ceza, gecikme faizi ve zam</td><td>36</td></tr>
<tr><td>İl özel idaresi, belediye ve bunların yarıdan fazla paylı şirketleri</td><td>72</td></tr>
</tbody>
</table>
<p>ÖTV, BSMV ve 2026 yılı geçici vergisi (ceza, gecikme zammı ve beyanname damga vergisiyle birlikte) kapsam dışıdır. Teminat kuralı genel tecille aynıdır: 10.000.000 TL\'ye kadar teminat aranmaz. Vadesi 30.11.2026\'dan sonra olan borçlarda ve süresinde yapılmayan başvurularda genel oran uygulanır. Bu kapsamda yeni bir tecili hesaplamak için oran alanına 18 yazın; araç bu oranı tüm süreye uygular.</p>
<p>Tebliğ yayımlandığında şartlara uygun ödenmekte olan tecillerin (Seri: B Sıra No: 20 kapsamındakiler dahil) kalan taksitlerinde faiz, tecil talep tarihinden 02.12.2026\'ya kadar o günlerin oranıyla, 03.12.2026\'dan itibaren %18 ile hesaplanır. Araç tek oranla hesapladığı için böyle bir tecilde 03.12.2026 öncesi günlerin faizi ayrıca bulunmalıdır. Seri: B Sıra No: 20 Tebliğ (Resmî Gazete 16.06.2026) ile 05.06.2026 dahil vadesi gelmiş borçlar için 31.08.2026\'ya kadar yapılan başvurularda yıllık %29 uygulanmıştı.</p>
<p>SGK prim alacaklarında 6183 sayılı Kanun\'u 5510 sayılı Kanun md. 88 gereği Kurum uygular; Tahsilat Genel Tebliği ile belirlenen tecil faizi oranı SGK borçlarında da geçerlidir. %18\'lik tecili SGK, 2026/24 sayılı Genelgeyle ayrı başvuru ve peşinat şartına bağladı (son gün 01.02.2027). SGK borçları için <a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme</a> aracını kullanın.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tecil süresi en fazla <strong>72 aydır</strong>. 6183 sayılı Kanun md. 48\'deki 36 aylık süre, 7582 sayılı Kanun (Resmî Gazete 04.06.2026) ile 72 aya çıkarılmıştır. Vergi dairesi borçlunun mali durumuna göre daha kısa süre belirleyebilir; örneğin Seri: B Sıra No: 21 Tebliğ\'de süre likidite oranına göre 48, 60 veya 72 taksit, KDV borçlarında en fazla 36 taksittir.</li>
<li>Tecil şartlarına uyulmaması (taksitin süresinde ödenmemesi, yeni borçların ödenmemesi) halinde tecil bozulur ve kalan borç için gecikme zammı yeniden işler.</li>
<li>Teminat: tahsil dairesi bazında tecil edilen borçların toplamı <strong>10.000.000 TL</strong>\'yi (bu tutar dahil) aşmıyorsa teminat aranmaz; aşan borçlarda teminat, sınırı aşan kısmın yarısıdır. 7582 sayılı Kanun (Resmî Gazete 04.06.2026, sayı 33270) md. 1 ile 6183 md. 48/2\'deki tutar "bir milyon Türk lirası" olarak değiştirilmiş; bu tutar Cumhurbaşkanınca değiştirilebildiğinden 11414 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 13.06.2026, sayı 33279) ile 10.000.000 TL olarak uygulanmaktadır. Basında geçen "1 milyon TL" kanun metnindeki tutardır, uygulanan sınır 10 milyon TL\'dir. Araç tahmini teminatı bu kurala göre gösterir; teminat türlerini vergi dairesi belirler.</li>
<li>Tecil edilen borca tecil tarihine kadar hesaplanan gecikme zammı da eklenir; bu tutarı gecikme zammı hesaplama aracıyla bulun.</li>
<li>SGK ve Bağ-Kur prim borçları için SGK\'nın kendi genelgeleri ve teminat sınırları geçerlidir; SGK borcu taksitlendirme aracını kullanın.</li>
</ul>

<p>Borç bir yapılandırma kanunu kapsamındaysa peşin ve taksitli tutarları <a href="/araclar/yapilandirma-hesaplama">yapılandırma hesaplama</a> aracıyla karşılaştırabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Kanun</a> md. 48 (7582 sayılı Kanunla değişik; tecil, 72 ay azami süre ve teminat), md. 51 (gecikme zammı), 11414 sayılı Cumhurbaşkanı Kararı (teminatsız tecil sınırı), Tahsilat Genel Tebliği Seri: A Sıra No: 1 (tecil faizi gün hesabı, örnekler ve oran değişikliğinde A/11), Seri: C Sıra No: 9 (13.11.2025\'ten itibaren yıllık %39), Seri: C Sıra No: 10 (27.11.2026\'dan itibaren yıllık %29), Seri: B Sıra No: 20 (geçici yıllık %29) ve Seri: B Sıra No: 21 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261203.htm">Resmî Gazete 03.12.2026, sayı 33449</a>; başvurusu 05.02.2027\'ye kadar yapılan tecillerde yıllık %18). Kaynaklar: mevzuat.gov.tr 6183 sayılı Kanun güncel metni, Hazine ve Maliye Bakanlığı tecil faizi ve gecikme zammı oranları tablosu, Resmî Gazete. Kaynak ve kontrol tarihi 15.12.2026. Sonuç tahminidir; kesin ödeme planını vergi dairesi düzenler.</p>',
    'kredi-erken-kapama-hesaplama' => '<h2>Krediyi erken kapatınca ne ödenir?</h2>
<p>6502 sayılı Tüketicinin Korunması Hakkında Kanun, tüketiciye kredisini vadesinden önce kısmen ya da tamamen ödeme hakkı tanır. Tüketici kredilerinde 27. madde, konut kredilerinde 37. madde uyarınca kredi veren, erken ödenen tutara göre <strong>tüm faiz ve diğer maliyet unsurlarından indirim yapmak</strong> zorundadır. Yani erken kapamada gelecek taksitlerin içindeki faiz ödenmez; esas olarak kalan anapara ödenir.</p>
<p>Tüketici kredilerinde Tüketici Kredisi Sözleşmeleri Yönetmeliği\'nin 16. maddesi uygulanır; bu yönetmelik md. 2/5-a ile konut finansmanı kredilerini kapsam dışı bırakır, konut kredilerinde Konut Finansmanı Sözleşmeleri Yönetmeliği uygulanır. Araç her iki kredi türünde de erken ödeme tutarını aynı yöntemle bulur: borcun tamamı</p>
<ul>
<li><strong>Taksit tarihinde</strong> kapatılıyorsa, o gün vadesi gelen taksit ödendikten sonra kalan anapara ödenir.</li>
<li><strong>İki taksit arasında</strong> kapatılıyorsa, kalan anaparaya son taksit tarihinden ödeme gününe kadar işleyen faiz ve bu faizin vergileri eklenir.</li>
</ul>

<h2>Erken ödeme tazminatı</h2>
<table>
<thead><tr><th>Kredi</th><th>Tazminat</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>İhtiyaç, taşıt ve diğer tüketici kredileri</td><td>Kanunda öngörülmemiştir; yalnız faiz ve maliyet indirimi yapılır</td><td>6502 md. 27</td></tr>
<tr><td>Konut kredisi, sabit faizli, kalan vade 36 ay ve altı</td><td>Erken ödenen tutarın en fazla %1\'i</td><td>6502 md. 37/2</td></tr>
<tr><td>Konut kredisi, sabit faizli, kalan vade 36 aydan uzun</td><td>Erken ödenen tutarın en fazla %2\'si</td><td>6502 md. 37/2</td></tr>
<tr><td>Konut kredisi, değişken faizli</td><td>Talep edilemez</td><td>6502 md. 37/2</td></tr>
</tbody>
</table>
<p>Konut kredisinde tazminat ancak sözleşmede yer alıyorsa istenebilir. Matrah, kanundaki ifadesiyle "gerekli faiz indirimi yapılarak hesaplanan" erken ödenen tutardır; araç bunu kalan anapara ile ödeme gününe kadar işleyen faizin toplamı olarak alır. Oranlar üst sınırdır; banka daha düşük oran uygulayabilir. Ayrıca TCMB\'nin 2020/7 sayılı Tebliği md. 10/4 uyarınca sabit faizli konut kredisinde erken ödeme tazminatı, erken ödeme nedeniyle yapılacak faiz indirimini aşamaz. Kalan vadesi kısa ya da faizi düşük kredilerde bu tavan bağlayıcı olur: örneğin 1.000.000 TL, aylık %0,5 faizli, 60 ay vadeli sabit faizli konut kredisinde 59 taksit ödendikten sonra kalan anapara 19.236,71 TL\'dir; %1 oranla tazminat 192,37 TL çıkar, ancak son taksitteki faiz, yani yapılacak faiz indirimi 96,18 TL olduğundan tazminat 96,18 TL ile sınırlanır ve kapama tutarı son taksite (19.332,89 TL) eşit olur.</p>

<h2>Hesap yöntemi</h2>
<ol>
<li>Eşit taksitli ödeme planı kurulur. Tüketici kredilerinde faiz üzerinden %15 KKDF ve %15 BSMV alınır ve taksite eklenir; bu yüzden taksit, <code>aylık faiz × (1 + KKDF + BSMV)</code> brüt oranıyla bulunur. Konut finansmanı kredilerinde KKDF alınmaz; BSMV istisnası ise yalnız kredinin kullanıldığı tarihte üzerine kayıtlı konutu olmayan tüketicilere kullandırılan konut kredileri içindir (6802 sayılı Kanun md. 29/1-y, 7491 sayılı Kanunla değişik). Araç konut kredisini vergisiz hesaplar; başka konutunuz olduğu için banka BSMV yansıtıyorsa sonuç bankanın hesabından farklı çıkar.</li>
<li>Her ay faiz kalan anapara üzerinden hesaplanır; taksitten faiz ve vergiler düşülerek anapara ödemesi bulunur.</li>
<li>Ödenen taksitlerden sonraki kalan anaparaya işleyen faiz (<code>kalan anapara × aylık faiz × gün ÷ 30</code>), vergileri ve varsa tazminat eklenerek kapama tutarı bulunur.</li>
<li>Kapama tutarı, plana göre ödenecek kalan taksitlerin toplamıyla karşılaştırılarak faiz indirimi gösterilir.</li>
</ol>

<h2>Örnek hesaplamalar</h2>
<p><strong>İhtiyaç kredisi:</strong> 200.000 TL, aylık %3,5 faiz, 36 ay vade, KKDF ve BSMV dahil. Brüt aylık oran %4,55, taksit 11.396,76 TL\'dir. 12 taksit ödendikten sonra taksit gününde kapatılırsa:</p>
<ul>
<li>Kalan anapara ve kapama tutarı: <strong>164.380,36 TL</strong> (tazminat yok)</li>
<li>Plana göre kalan 24 taksitin toplamı: 273.522,68 TL</li>
<li>Faiz indirimi: 273.522,68 − 164.380,36 = <strong>109.142,32 TL</strong></li>
</ul>
<p>Aynı kredi 12. taksitten 10 gün sonra kapatılırsa 164.380,36 × %3,5 × 10 ÷ 30 = 1.917,77 TL işleyen faiz ve 575,34 TL KKDF+BSMV eklenir; kapama tutarı 166.873,47 TL olur.</p>
<p><strong>Sabit faizli konut kredisi:</strong> 2.000.000 TL, aylık %2,5, 120 ay; taksit 52.723,59 TL. 24 taksit ödendikten sonra kalan anapara 1.911.894,49 TL, kalan vade 96 ay olduğundan tazminat en fazla %2 ile 38.237,89 TL\'dir. Kapama tutarı 1.950.132,38 TL\'dir. Aynı kredi 90 taksit ödendikten sonra (kalan vade 30 ay) kapatılsaydı tazminat oranı %1\'e düşerdi.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sonuç, eşit taksitli plana göre yapılan bir tahmindir. Bankanızın ödeme planındaki kalan anapara ve gün sayımı esas alınır; kuruş düzeyinde fark çıkabilir. Kesin tutarı bankadan erken kapama yazısıyla isteyin.</li>
<li>Erken ödemede yapılacak indirimin hesabında tüketicinin ödemeyi yaptığı tarih esas alınır; bu tarih tüketici aleyhine olacak şekilde değiştirilemez (Tüketici Kredisi Sözleşmeleri Yönetmeliği md. 15/2).</li>
<li>Kısmi erken ödemede kalan anapara azalır; banka taksit tutarını düşürebilir ya da vadeyi kısaltabilir. Bu araç borcun tamamının kapatılmasını hesaplar.</li>
<li>Kredi bağlantılı hayat sigortasında, kredi erken kapatıldığında kalan süreye ait prim iadesi ayrıca sigorta şirketinden talep edilebilir.</li>
</ul>
<p>Yeni bir kredinin taksitini ve ödeme planını çıkarmak için <a href="/araclar/kredi-hesaplama">kredi hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6502&amp;MevzuatTur=1&amp;MevzuatTertip=5">6502 sayılı Tüketicinin Korunması Hakkında Kanun</a> md. 27 ve 37; Tüketici Kredisi Sözleşmeleri Yönetmeliği (<a href="https://www.resmigazete.gov.tr/eskiler/2015/05/20150522.htm">RG 22.05.2015, 29363</a>) md. 15–17; Konut Finansmanı Sözleşmeleri Yönetmeliği (<a href="https://www.resmigazete.gov.tr/eskiler/2015/05/20150528.htm">RG 28.05.2015, 29369</a>); TCMB 2020/7 sayılı Finansal Tüketicilerden Alınacak Ücretlere İlişkin Usul ve Esaslar Hakkında Tebliğ md. 10/4 (tazminat tavanı); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 29/1-y (konut kredisi BSMV istisnası); BSMV oranı: 7345 sayılı Cumhurbaşkanı Kararı (tüketici kredilerinde %15, 07.07.2023\'ten itibaren). Son kontrol tarihi: 24.11.2026.</p>',
    'menkul-kiymet-getiri-hesaplama' => '<h2>Menkul kıymet getirisi ve stopajı nasıl hesaplanır?</h2>
<p>Gerçek kişilerin repo, hazine bonosu, devlet tahvili, özel sektör tahvili, yatırım fonu gibi menkul kıymetlerden elde ettiği getiri, Gelir Vergisi Kanunu\'nun geçici 67. maddesine göre banka ya da aracı kurum tarafından kaynakta vergilendirilir (stopaj). Kesilen vergi nihai vergidir; bu gelirler için ayrıca yıllık beyanname verilmez. Oran, menkul kıymetin türüne ve <strong>iktisap (alış) tarihine</strong> göre Cumhurbaşkanı kararlarıyla belirlenir ve son yıllarda sık değişmiştir.</p>
<p>Repoda getiri anapara, yıllık oran ve gün sayısından; diğer kıymetlerde satış ya da itfa bedeli ile alış bedeli arasındaki farktan bulunur. Stopaj bu getiri üzerinden hesaplanır, zararda stopaj çıkmaz. Döviz cinsi ve dövize endeksli kıymetlerde matrah, alış ve satış bedellerinin TL karşılıkları arasındaki farktır; araçta TL tutarları girin.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Repo getirisi</td><td>anapara × yıllık oran × gün / 365 (ya da 360)</td></tr>
<tr><td>Alım satım / itfa getirisi</td><td>satış (itfa) bedeli − alış bedeli</td></tr>
<tr><td>Stopaj</td><td>getiri × stopaj oranı (getiri sıfır ya da negatifse 0)</td></tr>
<tr><td>Net getiri</td><td>getiri − stopaj</td></tr>
</tbody>
</table>

<h2>2026 stopaj oranları (gerçek kişi, tam mükellef)</h2>
<table>
<thead><tr><th>Menkul kıymet</th><th>Oran</th></tr></thead>
<tbody>
<tr><td>Repo</td><td>%15</td></tr>
<tr><td>Hazine bonosu, devlet tahvili, kamu kira sertifikası (22.12.2021–31.12.2026 arası iktisap)</td><td>%0</td></tr>
<tr><td>Aynı kıymetler, 22.12.2021 öncesi ya da 01.01.2027 ve sonrasında iktisap (süreyi uzatan karar yoksa)</td><td>%10</td></tr>
<tr><td>Özel sektör ve banka tahvili, VDMK, özel kira sertifikası (01.02.2025\'ten itibaren)</td><td>%10</td></tr>
<tr><td>Finansman bonosu (24.05.2020\'den itibaren iktisap; öncesi %10)</td><td>%15</td></tr>
<tr><td>Yatırım fonları (para piyasası, borçlanma, değişken, serbest vb.; 09.07.2025\'ten itibaren)</td><td>%17,5</td></tr>
<tr><td>Aynı fonlar, 01.02.2025–08.07.2025 arası iktisap</td><td>%15</td></tr>
<tr><td>Hisse senedi yoğun fon (TEFAS\'ta) ve BİST hisse senedi</td><td>%0</td></tr>
<tr><td>TEFAS dışı serbest hisse yoğun fon (27.03.2026\'dan itibaren iktisap)</td><td>%17,5</td></tr>
<tr><td>Eurobond (yurt dışı ihraç)</td><td>stopaj yok, beyan</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Repo:</strong> 1.000.000 TL, yıllık %38 oranla 32 günlük repo: brüt getiri 1.000.000 × 0,38 × 32 / 365 = <strong>33.315,07 TL</strong>, %15 stopaj 4.997,26 TL, net getiri <strong>28.317,81 TL</strong>.</p>
<p><strong>Para piyasası fonu:</strong> 10.10.2025\'te 200.000 TL\'ye alınan fon payları 220.000 TL\'ye satıldığında getiri 20.000 TL, %17,5 stopaj <strong>3.500,00 TL</strong>, net getiri 16.500,00 TL olur. Aynı fon 15.03.2025\'te alınmışsa oran %15, stopaj 3.000,00 TL\'dir.</p>
<p><strong>Hazine bonosu:</strong> 15.09.2026\'da 900.000 TL\'ye alınıp 1.000.000 TL\'den itfa edilen bononun 100.000 TL getirisinde stopaj %0\'dır. Bono 05.01.2027\'de alınırsa ve yeni karar çıkmazsa %10 oranla 10.000,00 TL stopaj kesilir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Oranı satış tarihine göre belirlemek; geçici 67\'de oran iktisap (alış) tarihine göre belirlenir.</li>
<li>DİBS\'teki %0 oranı her alıma uygulamak; oran yalnız 22.12.2021–31.12.2026 arasında iktisap edilenlere uygulanır, önceki alımlarda %10\'dur. 01.01.2027 ve sonrasındaki alımlarda %0 ancak süreyi uzatan yeni bir Cumhurbaşkanı Kararıyla uygulanır; karar yoksa oran %10\'dur.</li>
<li>Repo getirisini aylık oranla hesaplamak; repo oranları yıllık basit faiz olarak verilir.</li>
<li>Eurobond kupon gelirini stopajlı sanmak; Türkiye\'de stopaj yapılmaz, beyan yükümlülüğü ayrıca değerlendirilir.</li>
<li>Kurumlar vergisi mükelleflerinin oranlarını gerçek kişiye uygulamak; bu araç tam mükellef gerçek kişi içindir.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> geçici 67. madde; 2006/10731 sayılı BKK</li>
<li>2382 sayılı CK (finansman bonosu %15, <a href="https://www.resmigazete.gov.tr/eskiler/2020/05/20200524.htm">RG 24.05.2020</a>); 10041 sayılı CK (yatırım fonları %17,5; <a href="https://www.resmigazete.gov.tr/eskiler/2025/07/20250709.htm">RG 09.07.2025</a>), 9487 sayılı CK (01.02.2025), 11107 sayılı CK (<a href="https://www.resmigazete.gov.tr/eskiler/2026/03/20260327.htm">RG 27.03.2026/33206</a>; TEFAS dışı serbest hisse yoğun fonlar)</li>
<li>4936 sayılı CK (DİBS %0, 22.12.2021\'den itibaren iktisap); 11444 sayılı CK (<a href="https://www.resmigazete.gov.tr/eskiler/2026/06/20260620.htm">RG 20.06.2026/33286</a>; DİBS ve kamu kira sertifikalarında %0 oranın 31.12.2026\'ya uzatılması)</li>
<li>GİB, GVK Geçici 67. Madde Uygulaması Gerçek Kişilere Yönelik Vergi Rehberi (Şubat 2026, Yayın No 598)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır; yatırım tavsiyesi değildir.</strong> Önerilen oranlar yürürlükteki stopaj oranlarıdır; aracı kurumun uyguladığı oran esastır. Son kontrol: 15.12.2026.</p>

<h2>Faiz getirisi ve kâr payında vergi</h2>
<ul>
<li><a href="/araclar/mevduat-faizi-hesaplama">Mevduat faizi hesaplama</a> (mevduat stopajı)</li>
<li><a href="/araclar/faiz-hesaplama">Basit ve bileşik faiz hesaplama</a></li>
<li><a href="/araclar/gelir-vergisi-hesaplama">Gelir vergisi hesaplama</a> (eurobond ve beyan edilen gelirler)</li>
<li><a href="/araclar/kar-dagitimi-hesaplama">Kâr dağıtımı ve temettü stopajı hesaplama</a></li>
</ul>',
    'kredi-karti-gecikme-faizi-hesaplama' => '<h2>Kredi kartında faiz ne zaman işler?</h2>
<p>Ekstredeki dönem borcunun tamamı son ödeme tarihine kadar ödenirse faiz işlemez. Borcun bir kısmı ödenmezse iki tür faiz söz konusudur:</p>
<ul>
<li><strong>Akdi faiz:</strong> Ödenmeyen borcun tamamına, hesap kesim tarihinden son ödeme tarihine kadar; son ödeme tarihinden sonra ise asgari ödeme tutarını aşan ödenmeyen kısma işler.</li>
<li><strong>Gecikme faizi:</strong> Asgari ödeme tutarının ödenmeyen kısmına, son ödeme tarihinden sonraki hesap kesim tarihine kadar işler. Asgari tutar ödendiyse gecikme faizi çıkmaz.</li>
</ul>
<p>Faiz basit faizdir; 5464 sayılı Kanun md. 26 uyarınca kart borçlarında bileşik faiz uygulanamaz. Faiz tutarları üzerinden tüketici kredilerindeki gibi KKDF ve BSMV alınır.</p>

<h2>Formül</h2>
<ol>
<li><code>Asgari ödeme = Dönem borcu × asgari ödeme oranı</code></li>
<li><code>Ödenmeyen = Dönem borcu − Ödeme</code>, <code>Ödenmeyen asgari = Asgari ödeme − Ödeme</code> (negatifse 0)</li>
<li><code>Akdi faiz (1) = Ödenmeyen × akdi oran × gün₁ ÷ 30</code> (hesap kesim → son ödeme)</li>
<li><code>Akdi faiz (2) = (Ödenmeyen − Ödenmeyen asgari) × akdi oran × gün₂ ÷ 30</code> (son ödeme → sonraki hesap kesim)</li>
<li><code>Gecikme faizi = Ödenmeyen asgari × gecikme oranı × gün₂ ÷ 30</code></li>
<li><code>KKDF = Faiz × %15</code>, <code>BSMV = Faiz × %15</code></li>
</ol>

<h2>TCMB azami oranları ve asgari ödeme</h2>
<p>Bankaların uygulayabileceği en yüksek aylık akdi ve gecikme faiz oranlarını TCMB her ay ilan eder (genellikle ayın son haftasında, izleyen ayın ilk gününden geçerli); aracın oran tablosu bu ilanlara göre her ay güncellenir. Aşağıdaki tablo bugün yürürlükteki oranları ({{kredikarti:baslangic}} tarihinden itibaren) ve bir önceki dönemi gösterir. Oran, ekstredeki dönem borcunun tutarına göre üç dilimde belirlenir: {{kredikarti:sinir-1}} TL altı, {{kredikarti:sinir-1}}–{{kredikarti:sinir-2}} TL ve {{kredikarti:sinir-2}} TL üzeri. Kurumsal kartlarda borç tutarına bakılmaksızın en üst dilim uygulanır.</p>
{{tablo:kredikarti}}
<p>Asgari ödeme oranı kartın toplam limitine göre BDDK kararıyla belirlenir. 19.11.2026 tarihli ve 11605 sayılı Kurul Kararına göre limiti 100.000 TL ve altındaki kartlarda dönem borcunun %20\'si, 100.000 TL\'nin üzerinde olup 200.000 TL\'yi aşmayan kartlarda %30\'u, 200.000 TL\'nin üzerindeki kartlarda %40\'ı asgari ödeme tutarıdır. Kararda ayrı bir yürürlük tarihi yoktur; bankalar geçişi farklı tarihlerde yapabilir, ekstrenizdeki oranı kontrol edin. Bu karardan önce 01.10.2026 tarihli ve 11581 sayılı Kararla 100.000 TL\'ye kadar %20, üzerinde %40 uygulanıyordu. Araç, hesap kesim tarihinde yürürlükte olan oranı seçer; ekstrenizdeki oran farklıysa elle yazabilirsiniz.</p>

<h2>Örnek hesaplama</h2>
<p>Kasım 2026 ekstresi örneği (01.01–30.11.2026 oranlarıyla hazırlanmış sabit örnektir): hesap kesim tarihi 25.11.2026, dönem borcu <strong>45.000,00 TL</strong>, kart limiti 120.000 TL, son ödeme tarihine kadar ödenen 10.000,00 TL; kesim ile son ödeme arası 10 gün, son ödeme ile sonraki kesim arası 20 gün.</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Asgari ödeme (%30)</td><td>45.000,00 × %30</td><td>13.500,00 TL</td></tr>
<tr><td>Ödenmeyen borç</td><td>45.000,00 − 10.000,00</td><td>35.000,00 TL</td></tr>
<tr><td>Ödenmeyen asgari</td><td>13.500,00 − 10.000,00</td><td>3.500,00 TL</td></tr>
<tr><td>Akdi faiz (1), %3,75</td><td>35.000,00 × %3,75 × 10 ÷ 30</td><td>437,50 TL</td></tr>
<tr><td>Akdi faiz (2), %3,75</td><td>31.500,00 × %3,75 × 20 ÷ 30</td><td>787,50 TL</td></tr>
<tr><td>Gecikme faizi, %4,05</td><td>3.500,00 × %4,05 × 20 ÷ 30</td><td>94,50 TL</td></tr>
<tr><td>KKDF + BSMV</td><td>1.319,50 × (%15 + %15)</td><td>197,93 + 197,93 TL</td></tr>
<tr><td>Toplam maliyet</td><td>1.319,50 + 395,86</td><td>1.715,36 TL</td></tr>
</tbody>
</table>
<p>Sonraki ekstreye 35.000,00 + 1.715,36 = <strong>36.715,36 TL</strong> devreder. Dönem borcu 45.000 TL olduğu için ikinci dilim oranları kullanılmıştır. Aynı ekstrenin hesap kesim tarihi 05.12.2026 olsaydı yeni oranlarla (%3,58 / %3,88) toplam faiz 1.260,00 TL olurdu.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>TCMB oranları azami sınırdır; bankanız daha düşük oran uygulayabilir. Ekstrenizdeki oranlarla hesaplamak için "Bankamın oranları" seçeneğini kullanın.</li>
<li>Bankalar gün sayısını takvim üzerinden sayar; ekstrenizdeki hesap kesim ve son ödeme tarihlerine göre gün sayılarını değiştirin.</li>
<li>Nakit avans, taksitli nakit avans ve kredili mevduat hesabı için TCMB tablosunda ayrı bir sütun vardır; bugün yürürlükteki dönemde (başlangıç {{kredikarti:baslangic}}) bu oran en yüksek dilimle aynıdır: akdi %{{kredikarti:akdi-3}}, gecikme %{{kredikarti:gecikme-3}}. Bu araç alışveriş borcunu hesaplar. Yabancı para kartlarda oranlar farklıdır.</li>
<li>Önceki dönemden devreden faiz ve vergiler yeni dönem borcunun parçasıdır; araç tek bir ekstre dönemini hesaplar.</li>
<li>KKDF ve BSMV oranları <a href="/araclar/kredi-hesaplama">kredi hesaplama</a> aracıyla aynı ortak parametreden okunur.</li>
<li>Önceki aylarda geçerli azami oranlar için <a href="/oranlar/kredi-karti-azami-faiz-oranlari">kredi kartı azami faiz oranları</a> sayfasına bakabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5464&amp;MevzuatTur=1&amp;MevzuatTertip=5">5464 sayılı Banka Kartları ve Kredi Kartları Kanunu</a> md. 26 (faiz, bileşik faiz yasağı, azami oranların TCMB\'ce belirlenmesi); TCMB\'nin Kredi Kartı İşlemlerinde Uygulanacak Azami Faiz Oranlarına İlişkin Tebliği (Sayı: 2020/16, 2025/28 sayılı Tebliğle değişik) ve aylık ilan edilen oranlar; Banka Kartları ve Kredi Kartları Hakkında Yönetmelik md. 22/7 ve BDDK\'nın 11581 ve 11605 sayılı kararları (asgari ödeme); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 28 (BSMV) ve KKDF kararları. Oranlar son kontrol tarihi 01.12.2026 itibarıyla yazılmıştır; TCMB oranları her ay yeniden ilan edildiğinden tablo aylık güncellenir.</p>',
    'leasing-kredi-karsilastirma' => '<h2>Leasing mi kredi mi: neye göre karar verilir?</h2>
<p>Bir makineyi, aracı ya da ekipmanı finanse etmenin iki yaygın yolu vardır: banka kredisiyle satın almak ya da finansal kiralama (leasing) şirketinden kiralamak. Taksit tutarlarını yan yana koymak yanıltıcı olabilir; iki yolda <strong>KDV\'nin ödenme zamanı</strong>, kredi faizine eklenen <strong>BSMV ve KKDF</strong>, peşinat, dosya masrafı ve satın alma opsiyonu farklıdır. Doğru karşılaştırma, her iki yolun aylık nakit çıkışlarını aynı iskonto oranıyla bugüne indirgeyip <strong>net bugünkü değerlerini</strong> (NBD) karşılaştırmaktır. Düşük NBD daha ucuz seçenektir.</p>

<h2>Hesap nasıl yapılır?</h2>
<ul>
<li><strong>Kredi:</strong> varlık bedeli kadar kredi kullanılır. Taksit, kredi aracındaki yöntemle bulunur: aylık faize BSMV ve KKDF eklenir (vergili oran = faiz × (1 + (KKDF + BSMV) / 100)) ve eşit taksit formülü uygulanır; son taksitte kuruş farkı düzeltilir. Malın KDV\'si alımda peşin ödenir; tahsis ücreti BSMV\'siyle ödenir (ticari kredide %5, tüketici kredisinde %15: tüketici kredilerinde lehe alınan paraların tamamına %15 uygulanır).</li>
<li><strong>Leasing:</strong> peşinat ve dosya masrafı başta (dosya masrafı kiralama bedelinin parçası sayıldığından kiranın KDV oranıyla), kira her ay, satın alma opsiyonu son ayda ödenir; her ödemeye KDV eklenir. Leasing faizini araç türetmez; teklifteki kira tutarını girersiniz. Kiraya BSMV ya da KKDF eklenmez.</li>
<li><strong>KDV indirimi:</strong> KDV mükellefi işletme ödediği KDV\'yi ertesi ay beyannamesinde indirebilir. Araç bunu varsayılan olarak ertesi ay geri gelen nakit sayar; devreden KDV\'niz varsa ya da indirim yapamıyorsanız "İndirilemez" seçin, KDV maliyete eklenir.</li>
<li><strong>NBD:</strong> her ayın nakit çıkışı 1 / (1 + iskonto)<sup>ay</sup> ile çarpılıp toplanır. İskonto oranı, işletmenin parasının alternatif aylık getirisidir (ör. mevduat ya da sermaye maliyeti).</li>
</ul>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Vergili aylık oran</td><td>Faiz × (1 + (KKDF + BSMV) ÷ 100)</td></tr>
<tr><td>Kredi taksiti</td><td>Bedel × i ÷ (1 − (1 + i)<sup>−n</sup>)</td></tr>
<tr><td>Kredi nakit akışı</td><td>Ay 0: KDV + tahsis; ay 1…n: taksit; ay 1: − KDV (indirim)</td></tr>
<tr><td>Leasing nakit akışı</td><td>Ay 0: peşinat + dosya (KDV\'li); ay 1…n: kira × (1 + KDV); son ay: opsiyon; ertesi ay: − KDV</td></tr>
<tr><td>NBD</td><td>Σ nakit çıkışı ÷ (1 + iskonto)<sup>ay</sup></td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p>1.000.000 TL\'lik (KDV hariç, %20 KDV\'li) makine için 24 ay vadeli ticari kredinin aylık faizi %3,5\'tir; BSMV %5, KKDF %0. Vergili oran %3,675 ve aylık taksit <strong>63.422,77 TL</strong>\'dir; taksitler toplamı 1.522.146,65 TL eder. Tahsis ücreti 5.000 TL + BSMV = 5.250 TL. Aylık iskonto oranı %3 alındığında taksitlerin bugünkü değeri, peşin ödenip ertesi ay indirilen 200.000 TL KDV\'nin zaman maliyeti (5.825,24 TL) ve tahsis ücretiyle kredi yolunun NBD\'si <strong>1.085.174,32 TL</strong>\'dir.</p>
<p>Leasing teklifi 24 ay × 60.000 TL + %20 KDV (peşinatsız) olsun. Kiraların bugünkü değeri 1.016.132,53 TL, her ay ödenip ertesi ay indirilen KDV\'nin zaman maliyeti 5.919,22 TL; leasing NBD\'si <strong>1.022.051,75 TL</strong>\'dir. Bu varsayımlarla leasing yaklaşık <strong>63.122,57 TL</strong> daha ucuzdur. Sonuç, kira teklifine ve iskonto oranına duyarlıdır; teklifleri değiştirerek deneyin.</p>

<h2>Leasing teklifindeki faiz oranı</h2>
<p>Teklifte çoğu zaman yalnız kira tutarı yazar. Kiranın içerdiği aylık faiz, kiraların bugünkü değerini finanse edilen bedele eşitleyen orandır (iç verim oranı). Yukarıdaki teklifte 1.000.000 TL\'lik makine için 24 ay boyunca 60.000 TL kira (KDV hariç, peşinatsız, opsiyonsuz) ödenir; bu akışın iç verim oranı aylık %3,149, yıllık bileşik yaklaşık %45,07\'dir. Aynı vadedeki kredinin BSMV\'li oranı aylık %3,675 olduğundan örnekteki farkın çoğu buradan gelir. Kendi teklifinizin oranını <a href="/araclar/net-bugunku-deger-hesaplama">net bugünkü değer hesaplama</a> aracında yatırım tutarına finanse edilen bedeli, dönem akışlarına kiraları (aylık dönemle) yazarak bulabilirsiniz; peşinat varsa bedelden düşülür, opsiyon bedeli son aya eklenir.</p>

<h2>Leasingin muhasebe kaydı</h2>
<p>VUK mük. md. 290\'a göre kiracı, kiralanan kıymeti kullanma hakkını ve sözleşmeden doğan borcu, kıymetin rayiç bedeli ile kira ödemelerinin bugünkü değerinden düşük olanıyla aktifleştirir; kıymet kiracının aktifinde amortismana tabi tutulur. Her kira ödemesi borç anaparası ve faiz gideri olarak ayrılır. Ayırım, kalan borca her dönem aynı faiz oranı uygulanacak şekilde yapılır. Örnekteki teklifte ilk ay kalan borç 1.000.000 TL\'ye %3,149 uygulanınca 60.000 TL\'lik kiranın 31.491,27 TL\'si faiz gideri, 28.508,73 TL\'si anapara ödemesidir. Borç azaldıkça faiz payı küçülür, anapara payı büyür.</p>
<p>Vergi uygulamasında bir kiralamanın finansal kiralama sayılması için mük. md. 290/3\'teki durumlardan birinin bulunması yeterlidir: süre sonunda mülkiyetin kiracıya geçmesi, kiracıya rayiç bedelden düşük bir bedelle satın alma hakkı tanınması, kira süresinin kıymetin ekonomik ömrünün %80\'inden fazlasını kapsaması ya da kiraların bugünkü değerinin rayiç bedelin %90\'ını aşması. Sözleşmenin tanımı 6361 sayılı Kanun md. 18\'dedir; md. 22\'ye göre sözleşme yazılı ya da Kurulun kabul ettiği elektronik yöntemle kurulur ve sicile tescil edilir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Yalnız taksitleri toplamak:</strong> paranın zaman değeri ve KDV\'nin ne zaman ödendiği hesaba katılmazsa sonuç yanıltır.</li>
<li><strong>Kredi faizine BSMV\'yi eklememek:</strong> ticari kredide faiz üzerinden %5 BSMV alınır; taksit buna göre yükselir.</li>
<li><strong>Teşvikli makinede genel oranı kullanmak:</strong> yatırım teşvik belgeli makine ve teçhizatın finansal kiralamasında indirimli KDV uygulanabilir; teklifinizdeki oranı seçin.</li>
<li><strong>Binek otomobilde gider kısıtını unutmak:</strong> binek otomobil kira ve amortismanında gider kısıtlaması vardır; bunun için <a href="/araclar/binek-oto-gider-kisitlamasi-hesaplama">binek oto gider kısıtlaması hesaplama</a> aracına bakın.</li>
</ul>

<h2>Yasal dayanak ve varsayımlar</h2>
<p>Finansal kiralama işlemlerinde, işleme konu malın tabi olduğu KDV oranı uygulanır (2007/13033 sayılı Kararname md. 1/2; teşvik belgeli yatırım malları için (I) sayılı listedeki istisnalar). Kredi faizine ve tahsis ücretine BSMV (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Kanun</a> md. 28; 98/11591 sayılı BKK eki md. 1/1-ğ ve 1/1-h, 7345 sayılı CK: tüketici kredilerinde lehe alınan paralar %15, diğerleri %5) ve tüketici kredilerinde KKDF eklenir; yürürlükteki BSMV ve KKDF oranları kullanılır. Finansal kiralama bedeline BSMV ve KKDF eklenmez; teklifte ayrıca bir vergi ya da masraf gösteriliyorsa kira tutarına dahil edin. Amortisman iki yolda da varlığı kullanan işletmede ayrıldığından (VUK mük. md. 290) vergi kalkanı karşılaştırmaya katılmamıştır. Hesaplama bilgilendirme amaçlıdır; finansman kararı için teklif koşullarını ve vergi durumunuzu birlikte değerlendirin.</p>
<p>Yalnız kredi taksiti ve ödeme planı için <a href="/araclar/kredi-hesaplama">kredi hesaplama</a>, farklı nakit akışlarını karşılaştırmak için <a href="/araclar/net-bugunku-deger-hesaplama">net bugünkü değer hesaplama</a>, varlığın amortismanı için <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> araçlarına bakabilirsiniz.</p>',
    'adat-hesaplama' => '<h2>Adat nedir, nasıl hesaplanır?</h2>
<p>Adat, bir cari hesapta bakiyenin tutarı ile o bakiyenin hesapta kaldığı gün sayısının çarpımıdır. Ortaklarla, grup şirketleriyle ya da vadesi belirlenmemiş ticari ilişkilerde cari hesap bakiyesine faiz yürütülecekse faiz doğrudan tutar üzerinden değil, adat üzerinden hesaplanır. Böylece her gün değişen bakiye, kaldığı süre kadar faize katılmış olur. Uygulamada bu işleme <strong>adatlandırma</strong>, hesap dökümüne de <strong>adat cetveli</strong> denir.</p>
<p>Araç hareketleri tarih sırasına dizer, her hareketten sonra oluşan bakiyeyi bulur ve bu bakiyenin bir sonraki harekete (son bakiye için kapanış tarihine) kadar kaç gün kaldığını sayar. Bakiye borç yönündeyse çarpım <strong>borç adatına</strong>, alacak yönündeyse <strong>alacak adatına</strong> yazılır. İki toplamın farkı net adattır.</p>

<h2>Gün sayımı kuralı</h2>
<p>Bir bakiyenin gün sayısı, iki tarih arasındaki takvim günü farkıdır: <strong>bakiyenin oluştuğu hareket günü sayılır, bir sonraki hareket günü sayılmaz</strong> (o gün yeni bakiyenin ilk günüdür). Son bakiye kapanış tarihine kadar, kapanış günü hariç sayılır. Örneğin 01.03 ile 31.03 arası 30 gündür. Kapanış gününü de faize katmak isterseniz kapanış tarihini bir gün ileri girin. Aynı gün birden fazla hareket varsa önceki bakiyeler 0 gün sayılır; yalnız günün son bakiyesi adat üretir.</p>

<h2>Formül</h2>
<ul>
<li><code>adat = bakiye × gün</code></li>
<li><code>net adat = Σ borç adatı − Σ alacak adatı</code></li>
<li><code>faiz = net adat × yıllık oran / (gün esası × 100)</code></li>
</ul>
<p>Gün esası 365 seçildiğinde payda 36.500, 360 seçildiğinde 36.000 olur; 365 esasında artık yıl da 365 gün sayılır. Net adat borç yönündeyse faizi hesabın borçlusu öder ve faturayı hesabı tutan taraf düzenler; alacak yönündeyse tersi geçerlidir. Fatura özetinde faiz kuruşa yuvarlanarak matrah alınır, KDV bu matrah üzerinden hesaplanır.</p>
<p>Aynı sonuç, her hareketin tutarını kapanış tarihine kalan günle çarpıp (borç artı, alacak eksi) toplayarak da bulunur. Bu yol adatı elle kontrol etmek için kullanılabilir.</p>

<h2>Örnek hesaplama</h2>
<p>Kapanış tarihi 31.03.2026, yıllık oran %36, gün esası 365 olan bir ortak cari hesabı:</p>
<table>
<thead><tr><th>Tarih</th><th>Borç</th><th>Alacak</th><th>Bakiye</th><th>Gün</th><th>Borç adatı</th><th>Alacak adatı</th></tr></thead>
<tbody>
<tr><td>01.01.2026</td><td>100.000</td><td></td><td>100.000 B</td><td>14</td><td>1.400.000</td><td></td></tr>
<tr><td>15.01.2026</td><td></td><td>40.000</td><td>60.000 B</td><td>26</td><td>1.560.000</td><td></td></tr>
<tr><td>10.02.2026</td><td>20.000</td><td></td><td>80.000 B</td><td>19</td><td>1.520.000</td><td></td></tr>
<tr><td>01.03.2026</td><td></td><td>100.000</td><td>20.000 A</td><td>30</td><td></td><td>600.000</td></tr>
<tr><td>Toplam</td><td>120.000</td><td>140.000</td><td>20.000 A</td><td>89</td><td>4.480.000</td><td>600.000</td></tr>
</tbody>
</table>
<p>Net adat 4.480.000 − 600.000 = 3.880.000 (borç). Faiz = 3.880.000 × 36 / 36.500 = <strong>3.826,85 TL</strong>. %20 KDV 765,37 TL, faiz faturası toplamı 4.592,22 TL olur. Aynı hareketler 360 gün esasıyla hesaplanırsa faiz 3.880.000 × 36 / 36.000 = 3.880,00 TL\'dir.</p>

<h2>Listeyi yapıştırma</h2>
<ul>
<li>Her satırda önce tarih (GG.AA.YYYY ya da YYYY-AA-GG), sonra borç ve alacak tutarı bulunur. Excel\'den kopyalanan sekmeli satırlar ve noktalı virgüllü satırlar tanınır.</li>
<li>Tek tutar sütunu kullanılıyorsa artı tutar borç, eksi tutar alacak sayılır.</li>
<li>Harf içeren hücreler açıklama olarak cetvele aktarılır. Bakiye ve yalnız rakamdan oluşan belge numarası sütunları kopyalanmamalıdır.</li>
<li>Devreden bakiye, ilk satıra devir tarihiyle borç ya da alacak olarak yazılır.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Ortaklar ve ilişkili kişilerle cari hesaplarda uygulanacak faiz oranı emsallere uygun olmalıdır (KVK md. 13, transfer fiyatlandırması; ortaklara borç verilmesinde örtülü kazanç değerlendirmesi). Araç oran önermez, girilen oranla hesaplar.</li>
<li>Faiz geliri için düzenlenen faturada KDV doğar; oran genellikle genel orandır. Faiz bir mal teslimine bağlı vade farkı niteliğindeyse teslimin oranı uygulanır (KDVK md. 24/c).</li>
<li>Bankaların kredili hesaplarındaki faiz hesabı farklı kurallara (valör günleri, BSMV, KKDF) tabi olabilir; bu araç ticari cari hesap adatı içindir.</li>
</ul>

<p>Tek bir geciken ödemeye faiz yürütülecekse cari hesap adatı yerine <a href="/araclar/vade-farki-hesaplama">vade farkı hesaplama</a> aracı daha pratiktir.</p>
<h2>Yasal dayanak</h2>
<p>Cari hesap sözleşmesi <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 89 ve devamında düzenlenir; ticari işlerde faiz oranının serbestçe kararlaştırılabileceği TTK md. 8\'de yer alır. Faizin KDV matrahına dahil olması <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 24, ilişkili kişilerle işlemlerde emsal faiz <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 13 kapsamındadır.</p>',
    'faiz-hesaplama' => '<h2>Basit faiz ile bileşik faiz arasındaki fark</h2>
<p>Basit faizde faiz yalnızca başlangıçtaki anaparaya işler; süre uzasa da her günün faizi aynı tutar üzerinden hesaplanır. Bileşik faizde ise belirli aralıklarla (ayda bir, üç ayda bir veya yılda bir) tahakkuk eden faiz anaparaya eklenir ve sonraki dönemin faizi bu büyümüş tutar üzerinden hesaplanır. Bu eklemeye <strong>kapitalizasyon</strong> denir. Aynı yıllık oranda kapitalizasyon sıklaştıkça vade sonunda elde edilen tutar artar.</p>
<p>Uygulamada vadesi dolduğunda faiziyle birlikte yenilenen mevduat bileşik faiz mantığıyla büyür. Tek vadeli bir mevduatın, gecikmiş bir alacağın veya kısa vadeli bir borcun faizi ise genellikle basit faizle hesaplanır. Kanuni faiz ve temerrüt faizinde faizin faizi yürütülmez (3095 sayılı Kanun md. 3); bu tür alacaklar için değişen yasal oranları dönem dönem uygulayan <a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a> aracını kullanın.</p>

<h2>Formüller</h2>
<table>
<thead><tr><th>Yöntem</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Basit faiz (süre gün)</td><td><code>Faiz = Anapara × Oran × Gün / (100 × 365)</code> veya 360 gün esasıyla <code>/ 36.000</code></td></tr>
<tr><td>Basit faiz (süre ay)</td><td><code>Faiz = Anapara × Oran × Ay / 1.200</code></td></tr>
<tr><td>Bileşik faiz</td><td><code>Vade sonu = Anapara × (1 + Oran / (100 × m))<sup>n</sup></code>; m yıldaki dönem sayısı (aylık 12, üç aylık 4, yıllık 1), n toplam dönem sayısı</td></tr>
<tr><td>Efektif yıllık oran</td><td><code>(1 + Oran / (100 × m))<sup>m</sup> − 1</code></td></tr>
</tbody>
</table>
<p>Süre bileşik faizde tam dönemlere bölünmüyorsa (ör. 100 gün ve aylık kapitalizasyon), araç tam dönemleri bileşik işletir, artan kesirli dönemin faizini son bakiye üzerinden basit faizle ekler ve bunu tabloda "kıst" olarak gösterir.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Basit faiz:</strong> 100.000 TL, yıllık %45 brüt oranla 92 gün değerlendirilsin. 365 gün esasıyla faiz 100.000 × 45 × 92 / 36.500 = <strong>11.342,47 TL</strong> olur. Aynı hesap 360 gün esasıyla yapılırsa 100.000 × 45 × 92 / 36.000 = 11.500,00 TL bulunur; gün esası seçimi sonucu yaklaşık %1,4 değiştirir.</p>
<p><strong>Stopajlı net faiz:</strong> Yukarıdaki brüt faize %17,5 stopaj uygulanırsa kesinti 11.342,47 × 17,5 / 100 = 1.984,93 TL, net faiz 9.357,54 TL ve vade sonunda hesaba geçen tutar 109.357,54 TL olur.</p>
<p><strong>Bileşik faiz:</strong> 100.000 TL, yıllık %45 ile 1 yıl boyunca değerlendirildiğinde kapitalizasyon sıklığına göre sonuçlar şöyledir (stopajsız):</p>
<table>
<thead><tr><th>Kapitalizasyon</th><th>Faiz</th><th>Vade sonu</th><th>Efektif yıllık oran</th></tr></thead>
<tbody>
<tr><td>Yıllık</td><td>45.000,00 TL</td><td>145.000,00 TL</td><td>%45,00</td></tr>
<tr><td>Üç aylık</td><td>53.179,30 TL</td><td>153.179,30 TL</td><td>%53,18</td></tr>
<tr><td>Aylık</td><td>55.545,42 TL</td><td>155.545,42 TL</td><td>%55,55</td></tr>
</tbody>
</table>
<p>Aylık kapitalizasyonda her ay %17,5 stopaj kesilip yalnız net faiz anaparaya eklenirse yıl sonundaki net faiz 44.141,20 TL\'ye düşer. Araç bileşik hesapta stopajı her dönemin brüt faizinden keser; dönem tablosunda brüt faiz, stopaj ve net faiz ayrı sütunlarda görünür.</p>

<h2>Mevduat stopajı</h2>
<p>Bankaların mevduat hesaplarına ödediği faizden, Gelir Vergisi Kanunu\'nun geçici 67. maddesi uyarınca gelir vergisi tevkifatı (stopaj) yapılır. Oranlar Cumhurbaşkanı Kararı ile belirlenir ve vadeye ve hesabın türüne (TL, döviz, katılım hesabı) göre farklıdır. 10041 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 09.07.2025, sayı 32951) ile Türk lirası cinsinden vadesiz ve 6 aya kadar vadeli hesaplarda %17,5, 1 yıla kadar vadeli hesaplarda %15, 1 yıldan uzun vadeli hesaplarda %10 oranı belirlenmiştir. Bu oranlar 09.07.2025\'ten itibaren açılan veya vadesi yenilenen TL hesaplara uygulanır; kararda bir bitiş tarihi yoktur, yeni bir kararla değiştirilene kadar geçerlidir. Döviz tevdiat hesaplarında oran %25\'tir (7332 sayılı Cumhurbaşkanı Kararı). 11444 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 20.06.2026, sayı 33286) yalnızca Devlet tahvili, Hazine bonosu ve kamu kira sertifikalarına ilişkin oranların uygulama süresini 31.12.2026\'ya uzatmıştır; mevduat oranlarını değiştirmez. Bu araçta varsayılan stopaj oranı yoktur; hesabınıza uygulanan oranı banka dekontundan kontrol ederek girin. Vadeye ve hesap türüne göre stopajı kendiliğinden uygulayan hesap için <a href="/araclar/mevduat-faizi-hesaplama">mevduat faizi hesaplama</a> aracını kullanın (son kontrol: 24.11.2026).</p>
<p>Mevduat faizinden yapılan tevkifat, gerçek kişiler için kural olarak nihai vergidir; bu gelir için ayrıca yıllık beyanname verilmez. Ticari işletmeye kayıtlı mevduatta ise faiz ticari kazanca dahil edilir ve kesilen stopaj beyan edilen vergiden mahsup edilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Bankaların ilan ettiği oran çoğunlukla brüt yıllık orandır. Net getiri, stopaj düşüldükten sonra kalan tutardır.</li>
<li>Bankalar mevduat faizini genellikle 365 gün esasıyla, gün gün hesaplar. Vade gün sayısını banka ekstresindeki değerle girin.</li>
<li>Kredi faizinde ayrıca BSMV ve KKDF gibi yükler bulunur; bu araç yalnızca faiz tutarını hesaplar.</li>
<li>Araç, bankalarda olduğu gibi her faiz tahakkukunda brüt faizi ve stopajı kuruşa yuvarlar. Bu yüzden bileşik faiz sonucu, formülün tek seferde verdiği tutardan birkaç kuruş farklı olabilir (örnekte aylık kapitalizasyonda 55.545,43 yerine 55.545,42 TL).</li>
<li>Vadesi gelmemiş senetlerin dönem sonu değerlemesi için <a href="/araclar/reeskont-hesaplama">reeskont hesaplama</a> aracını kullanın.</li>
</ul>

<p>Farklı tarihlerdeki nakit akışlarını bugüne indirgemek için <a href="/araclar/net-bugunku-deger-hesaplama">net bugünkü değer hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> geçici 67. madde (mevduat faizinde tevkifat) ve bu maddeye dayanan Cumhurbaşkanı kararları (TL mevduat: 10041 sayılı Karar, <a href="https://www.resmigazete.gov.tr/eskiler/2025/07/20250709.htm">RG 09.07.2025/32951</a>; döviz tevdiat: 7332 sayılı Karar; 11444 sayılı Karar, <a href="https://www.resmigazete.gov.tr/eskiler/2026/06/20260620.htm">RG 20.06.2026/33286</a>, yalnız Devlet tahvili, Hazine bonosu ve kamu kira sertifikası); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3095&amp;MevzuatTur=1&amp;MevzuatTertip=5">3095 sayılı Kanuni Faiz ve Temerrüt Faizine İlişkin Kanun</a> md. 3 (kanuni ve temerrüt faizinde mürekkep faiz yasağı). Basit ve bileşik faiz formülleri finans matematiğinin genel kurallarıdır.</p>',
    'pismanlik-zammi-hesaplama' => '<h2>Pişmanlık zammı nedir?</h2>
<p>Vergi Usul Kanunu\'nun 371. maddesi, beyana dayanan vergilerde vergi ziyaına yol açan mükellefin bu durumu kendiliğinden vergi dairesine bildirmesi halinde vergi ziyaı cezası kesilmemesini düzenler. Buna "pişmanlık ve ıslah" denir. Cezanın kesilmemesinin karşılığında, geç ödenen vergiye <strong>pişmanlık zammı</strong> eklenir. Zammın oranı 6183 sayılı Kanun\'un 51. maddesindeki gecikme zammı oranıdır: 27.11.2026\'dan itibaren aylık <strong>%3,2</strong> (12028 sayılı Cumhurbaşkanı Kararı), 13.11.2025–26.11.2026 arasında aylık %3,7, 21.05.2024–12.11.2025 arasında aylık %4,5.</p>
<p>Pişmanlık zammı, verginin normal vade tarihinden ödendiği güne kadar geçen her ay için ayrı ayrı hesaplanır. Gecikme zammından farklı olarak <strong>ay kesirleri tam ay sayılır</strong>; bir günlük gecikme bile bir aylık zam doğurur.</p>

<h2>Pişmanlıktan yararlanmanın şartları</h2>
<ul>
<li>Pişmanlık dilekçesi, vergi ziyaına ilişkin olarak herhangi bir <strong>ihbarda bulunulmadan önce</strong> verilmelidir.</li>
<li>Mükellef nezdinde <strong>vergi incelemesine başlanmamış</strong> ve durum <strong>takdir komisyonuna sevk edilmemiş</strong> olmalıdır.</li>
<li>Pişmanlıkla verilen beyanname üzerine tahakkuk eden vergi ve pişmanlık zammı, dilekçenin verilmesini izleyen <strong>15 gün içinde</strong> ödenmelidir. Bu sürede eksik veya yanlış kayıtlar da düzeltilmelidir.</li>
<li>Vergi idaresinin ön tespiti üzerine mükellef izaha davet edilmişse, pişmanlık yolu VUK md. 370\'teki izaha davet süresi ve şartlarıyla sınırlıdır; bu süre geçtikten sonra verilen dilekçe kendiliğinden haber verme sayılmaz.</li>
<li>Emlak vergisinde pişmanlık hükümleri uygulanmaz.</li>
</ul>
<p>Pişmanlık yalnızca vergi ziyaı cezasını kaldırır. Beyannamenin süresinde verilmemesi nedeniyle <strong>usulsüzlük cezası kesilir</strong>. Şartlardan biri yerine getirilmezse, örneğin vergi 15 gün içinde ödenmezse, pişmanlık hükümleri uygulanmaz: vergi ikmalen tarh edilir, normal vadeden itibaren <strong>gecikme faizi</strong> hesaplanır ve vergi ziyaı cezası %50 oranında kesilir.</p>

<h2>Pişmanlık zammı nasıl hesaplanır?</h2>
<ol>
<li>Normal vade tarihi, verginin kanuni süresinde ödenmesi gereken son gündür (ör. KDV için beyan ayının 28\'i).</li>
<li>Aylık dönemler vade gününe bağlı takvim aylarıdır: vade 26.08 ise ilk dönem 27.08–26.09, ikincisi 27.09–26.10\'dur. Ayda o gün yoksa ayın son günü alınır.</li>
<li>Ödemenin düştüğü dönem, kaç günü geçmiş olursa olsun tam ay sayılır.</li>
<li>Her dönemin oranı, o dönemin <strong>ilk gününde</strong> yürürlükte olan aylık orandır. Oran ay içinde değişirse o dönemin tamamına eski oran uygulanır; yeni oran sonraki dönemden başlar.</li>
<li>Dönem oranları toplanır, toplam oran vergi aslıyla çarpılır ve sonuç kuruşa yuvarlanır.</li>
</ol>
<p><code>Pişmanlık zammı = Vergi × (dönem oranlarının toplamı) / 100</code></p>
<p>Ödeme tarihi girilmezse araç, pişmanlık beyan tarihini izleyen 15. günü (tatile denk gelirse VUK md. 18\'e göre ilk iş gününü) son ödeme günü kabul eder ve zammı bu güne göre bulur. Son günden önce bir ay sınırı geçiliyorsa, o sınıra kadar yapılacak ödemenin daha düşük zammı ayrıca gösterilir.</p>

<h2>Örnek: GİB rehberindeki hesap</h2>
<p>GİB\'in Pişmanlıkla Beyan Rehberi\'ndeki (Ağustos 2024) örnekte normal vade <strong>26.08.2024</strong>, 15 günlük ödeme süresinin son günü <strong>30.10.2024</strong>\'tür. Süre 27.08–26.09, 27.09–26.10 ve 27.10–26.11 dönemlerine düşer; üçüncü dönem kesir olduğu halde tam ay sayılır ve zam <strong>3 × %4,5 = %13,5</strong> olur. Ödeme 24.10.2024\'te yapılırsa süre iki ayda kalır ve zam %9\'a iner.</p>

<h2>Örnek: oran değişikliği içeren hesap</h2>
<p>Normal vadesi <strong>28.10.2025</strong> olan <strong>100.000,00 TL</strong> KDV için <strong>20.01.2026</strong>\'da pişmanlıkla beyanname verilsin. Son ödeme günü 15 gün sonrası, <strong>04.02.2026</strong>\'dır.</p>
<table>
<thead><tr><th>Dönem</th><th>Başlangıç</th><th>Bitiş</th><th>Aylık oran</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>1</td><td>29.10.2025</td><td>28.11.2025</td><td>%4,5</td><td>4.500,00 TL</td></tr>
<tr><td>2</td><td>29.11.2025</td><td>28.12.2025</td><td>%3,7</td><td>3.700,00 TL</td></tr>
<tr><td>3</td><td>29.12.2025</td><td>28.01.2026</td><td>%3,7</td><td>3.700,00 TL</td></tr>
<tr><td>4</td><td>29.01.2026</td><td>28.02.2026</td><td>%3,7</td><td>3.700,00 TL</td></tr>
<tr><td colspan="3"><strong>Toplam</strong></td><td><strong>%15,6</strong></td><td><strong>15.600,00 TL</strong></td></tr>
</tbody>
</table>
<p>İlk dönem 29.10.2025\'te başladığı için, oran 13.11.2025\'te %3,7\'ye inmiş olsa da bu dönemin tamamına %4,5 uygulanır. Vergi son gün ödenirse toplam 115.600,00 TL ödenir. Ödeme 27.01.2026\'da yapılırsa dördüncü döneme girilmez; zam %11,9 = 11.900,00 TL olur.</p>

<h2>Gecikme faizi (VUK md. 112/3)</h2>
<p>İkmalen, re\'sen veya idarece tarh edilen vergilerde, verginin normal vade tarihinden itibaren gecikme faizi hesaplanır. Faiz, tarhiyat dava konusu yapılmamışsa <strong>tahakkuk tarihine</strong>, dava açılmışsa <strong>yargı organı kararının tebliğ tarihine</strong>, davadan veya kanun yolundan vazgeçilmişse <strong>vazgeçme dilekçesinin verildiği tarihe</strong> kadar işler. Oran yine 6183 md. 51\'deki gecikme zammı oranıdır; ancak <strong>ay kesirleri dikkate alınmaz</strong>, yalnız tamamlanan aylar sayılır.</p>
<p>Örnek: normal vadesi <strong>28.04.2025</strong> olan <strong>100.000,00 TL</strong> vergi için ikmalen tarhiyat <strong>10.02.2026</strong>\'da tahakkuk etsin. Süre 9 ay 13 gündür; 13 gün atılır. İlk yedi dönem (son dönem 29.10.2025\'te başladığı için) %4,5, sonraki iki dönem %3,7 ile hesaplanır: 7 × 4,5 + 2 × 3,7 = <strong>%38,9</strong>, gecikme faizi <strong>38.900,00 TL</strong>.</p>

<h2>Gecikme zammından farkı</h2>
<ul>
<li><strong>Gecikme zammı</strong> (6183 md. 51), vadesi geçmiş ve ödenmemiş amme alacağına vade sonrasından ödeme gününe kadar uygulanır; ay kesri için günlük oran kullanılır. Bunun için <a href="/araclar/gecikme-zammi-hesaplama">Gecikme Zammı Hesaplama</a> aracını kullanın.</li>
<li><strong>Pişmanlık zammı</strong>, kendiliğinden beyan edilen vergide vadeden ödemeye kadar uygulanır ve ay kesri tam ay sayılır.</li>
<li><strong>Gecikme faizi</strong>, tarhiyatla ortaya çıkan vergide vadeden tahakkuka (ya da karar tebliğine) kadar uygulanır ve ay kesri atılır. Tahakkuktan sonra vadesinde ödenmeyen tutara ayrıca gecikme zammı işler.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Danıştay 4. Dairesinin E.2013/5168, K.2017/7036 sayılı kararında, pişmanlık zammının beyannamenin verildiği tarih esas alınarak ve ay kesri için günlük hesapla bulunması gerektiği görüşü yer almıştır. Bu karar yerleşik uygulama hâline gelmemiştir; vergi daireleri GİB rehberindeki yöntemi uygular ve araç da bu yöntemi esas alır.</li>
<li>Zam ve faiz yalnız vergi aslına uygulanır; usulsüzlük cezası ve diğer fer\'i alacaklar matraha eklenmez.</li>
<li>Normal vade günü tatile denk gelmişse, VUK md. 18\'e göre uzayan son günü vade olarak girin.</li>
<li>Tutarlar kuruşa yuvarlanır; dönem tutarlarının yuvarlama farkı tablonun son satırına eklenir. Kesin tutarı vergi dairesi hesaplar.</li>
</ul>

<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> md. 112, 344, 370 ve 371; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Kanun</a> md. 51; Cumhurbaşkanı kararları (8484 sayılı: 21.05.2024 %4,5; 10556 sayılı: 13.11.2025 %3,7; 12028 sayılı: 27.11.2026 %3,2). Hesap yöntemi: Gelir İdaresi Başkanlığı, Pişmanlıkla Beyan Rehberi (Ağustos 2024, Örnek 2); ay içi oran değişikliğinde dönem oranı için Tahsilat Genel Tebliği (Seri: A Sıra No: 1) kıyasen. Oran tarihçesi gecikme zammı aracıyla ortaktır; yeni bir Cumhurbaşkanı kararı yayımlandığında güncellenir. Kaynak ve son kontrol tarihi: 01.12.2026. Sonuç bilgilendirme amaçlıdır.</p>',
    'kar-marji-hesaplama' => '<h2>Kâr marjı nasıl hesaplanır?</h2>
<p>Kâr marjı, satış fiyatının yüzde kaçının kâr olarak işletmede kaldığını gösterir. Kâr oranı (markup ya da maliyet üzerine kâr) ise maliyetin üzerine yüzde kaç eklendiğini ifade eder. İkisi aynı kârı farklı tabana göre ölçer: marj <strong>satışa</strong>, markup <strong>maliyete</strong> göre hesaplanır. Bu nedenle aynı ürün için markup her zaman marjdan büyüktür ve fiyatlama yaparken hangi oranın kastedildiği açıkça belirtilmelidir.</p>
<p>Araç dört farklı soruyu yanıtlar: maliyet ve satış fiyatı bilindiğinde marj ve markup nedir; maliyet ve hedef marj bilindiğinde satış fiyatı ne olmalıdır; maliyet ve markup bilindiğinde satış fiyatı nedir; satış fiyatı ve hedef marj bilindiğinde ürün en fazla kaça alınabilir.</p>

<h2>Formül</h2>
<ul>
<li>Kâr = satış fiyatı − maliyet</li>
<li>Kâr marjı (%) = kâr / satış fiyatı × 100</li>
<li>Kâr oranı / markup (%) = kâr / maliyet × 100</li>
<li>Hedef marjdan satış fiyatı = maliyet / (1 − marj / 100)</li>
<li>Markuptan satış fiyatı = maliyet × (1 + markup / 100)</li>
<li>Satış fiyatı ve marjdan azami maliyet = satış fiyatı × (1 − marj / 100)</li>
<li>Dönüşüm: markup = marj / (1 − marj) · marj = markup / (1 + markup) (oranlar ondalık olarak)</li>
</ul>
<p>Tutarları KDV dahil girdiğinizde araç önce KDV\'yi ayrıştırır: KDV hariç tutar = KDV dahil tutar / (1 + KDV oranı). KDV işletme için gelir ya da gider değil, devlete aktarılan bir vergidir; bu yüzden kâr ve oranlar her zaman KDV hariç tutarlarla hesaplanır. Sonuçta satış fiyatının KDV dahil karşılığı da gösterilir.</p>

<h2>Örnek hesaplama</h2>
<p>KDV hariç 800 TL\'ye alınan bir ürün KDV hariç 1.000 TL\'ye satılıyor:</p>
<ul>
<li>Kâr = 1.000 − 800 = <strong>200 TL</strong></li>
<li>Kâr marjı = 200 / 1.000 × 100 = <strong>%20</strong></li>
<li>Markup = 200 / 800 × 100 = <strong>%25</strong></li>
<li>%20 KDV ile satış fiyatı = 1.000 × 1,20 = <strong>1.200 TL</strong></li>
</ul>
<p>Aynı ürün için %30 marj hedefleniyorsa satış fiyatı 800 / (1 − 0,30) = <strong>1.142,86 TL</strong> olmalıdır. Maliyetin üzerine %30 eklemek ise 800 × 1,30 = 1.040 TL eder ve bu fiyatta marj yalnızca %23,08\'dir. Fiyat listelerinde sık yapılan hata, hedef marj yerine maliyete aynı yüzdeyi eklemektir.</p>
<p>Fiyatlar KDV dahil girilirse: %20 KDV dahil 960 TL alış ve 1.200 TL satış, KDV ayrıştırıldığında yine 800 TL ve 1.000 TL\'ye karşılık gelir; marj %20, markup %25 olarak bulunur.</p>

<h2>Satış fiyatından azami alış maliyeti</h2>
<p>Piyasa fiyatı belli olan bir ürün için tedarikçiyle pazarlık yaparken soru tersine döner: hedef marjı korumak için ürün en fazla kaça alınabilir? KDV hariç 1.500 TL\'ye satılabilen bir ürün için %25 marj hedefleniyorsa azami maliyet 1.500 × (1 − 0,25) = <strong>1.125 TL</strong> olur. Bu maliyetin %20 KDV dahil karşılığı 1.350 TL, satış fiyatınınki 1.800 TL\'dir. Bu fiyatlarda kâr 375 TL, markup %33,33\'tür.</p>

<h2>Komisyon ve kesintilerin marja etkisi</h2>
<p>800 TL\'ye alınıp 1.000 TL\'ye satılan üründe satış kanalı %3 komisyon kesiyorsa işletmeye kalan net satış tutarı 970 TL\'dir. Hesap 970 TL üzerinden yapıldığında kâr 170 TL\'ye, marj %20\'den <strong>%17,53</strong>\'e, markup %25\'ten %21,25\'e düşer. Pazar yeri, kart ödeme ve kargo kesintileri çoğu zaman marjı birkaç puan aşağı çeker; fiyat listesi bu net tutara göre kurulmalıdır.</p>

<h2>Marj ve markup karşılık tablosu</h2>
<table>
<thead><tr><th>Kâr marjı</th><th>Karşılık gelen markup</th><th>800 TL maliyette satış fiyatı</th></tr></thead>
<tbody>
<tr><td>%10</td><td>%11,11</td><td>888,89 TL</td></tr>
<tr><td>%20</td><td>%25,00</td><td>1.000,00 TL</td></tr>
<tr><td>%25</td><td>%33,33</td><td>1.066,67 TL</td></tr>
<tr><td>%30</td><td>%42,86</td><td>1.142,86 TL</td></tr>
<tr><td>%40</td><td>%66,67</td><td>1.333,33 TL</td></tr>
<tr><td>%50</td><td>%100,00</td><td>1.600,00 TL</td></tr>
</tbody>
</table>
<p>Tablo, marj yükseldikçe aynı marjı elde etmek için gereken markup\'ın hızla arttığını gösterir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Maliyet olarak yalnızca alış fiyatını değil, ürüne yüklenebilen nakliye, gümrük ve ambalaj gibi giderleri de kullanın. Genel giderler hesaba katılmazsa brüt kâr marjı bulunur; net kârlılık daha düşüktür.</li>
<li>Kâr marjı %100\'e ulaşamaz; %100 marj, maliyetin sıfır olduğu anlamına gelir. Markup için böyle bir üst sınır yoktur.</li>
<li>Alış ve satışta farklı KDV oranı uygulanıyorsa tutarları KDV hariç girin. KDV dahil seçeneğinde seçilen oran hem maliyete hem satış fiyatına uygulanır.</li>
<li>İskonto, komisyon ve kart ödeme kesintileri satış fiyatını düşürür. Hedef marjı tutturmak için bu kesintileri düştükten sonraki net satış tutarını girin.</li>
<li>Satış fiyatı maliyetin altındaysa kâr ve oranlar eksi çıkar; bu durum zararlı satışı gösterir.</li>
</ul>

<h2>İlgili hesaplamalar</h2>
<p>Tek bir tutarın KDV\'sini ayırmak veya eklemek için <a href="/araclar/kdv-hesaplama">KDV Hesaplama</a> aracını kullanabilirsiniz. Personel giderini birim maliyete yansıtırken brüt ücretin işverene toplam maliyeti <a href="/araclar/isveren-maliyeti-hesaplama">İşveren Maliyeti Hesaplama</a> aracıyla bulunur. Vadeli satışlarda fiyata eklenecek vade farkının hangi gün sayısıyla hesaplanacağını <a href="/araclar/ortalama-vade-hesaplama">Ortalama Vade Hesaplama</a> aracı gösterir.</p>

<p>Satılan malın maliyeti bilinmiyorsa önce <a href="/araclar/stok-maliyeti-hesaplama">stok maliyeti hesaplama</a> aracıyla bulabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p>Kâr marjı ve markup ticari hesap yöntemleridir; doğrudan bir yasal oranı yoktur. KDV ayrıştırmasında <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 28 ve ilgili Cumhurbaşkanı Kararı ile belirlenen %1, %10 ve %20 oranları esas alınır.</p>',
    'kira-artis-orani-hesaplama' => '<h2>Kira artış oranı nasıl belirlenir?</h2>
<p>Konut ve çatılı işyeri kiralarında yenilenen kira yılında yapılacak artış, 6098 sayılı Türk Borçlar Kanunu\'nun 344. maddesine göre bir önceki kira yılında tüketici fiyat endeksindeki on iki aylık ortalamalara göre değişim oranını geçemez. Bu oran her ay TÜİK\'in Tüketici Fiyat Endeksi bülteninde "12 aylık ortalamalara göre değişim" başlığıyla açıklanır ve halk arasında "kira artış oranı" olarak bilinir.</p>
<p>Uygulanacak oran, sözleşmenin yenilendiği ayda açıklanmış en son veridir. Son açıklanan veriye göre: kira yılı {{kira:uygulama-ay}} ayında yenilenen bir sözleşmede, {{kira:ilan}} tarihinde açıklanan {{kira:veri-ay}} verisi (%{{kira:oran}}) kullanılır. {{kira:sonraki-veri-ay}} verisi beklenen {{kira:sonraki-tarih}} tarihinde açıklanacağı için bu yenilemede dikkate alınmaz; o oran {{kira:sonraki-uygulama-ay}} yenilemelerine uygulanır.</p>
<ol>
<li>Kira yılının hangi ay yenilendiğini belirleyin (genellikle sözleşmenin başladığı ay).</li>
<li>O ayda açıklanmış en son TÜFE 12 aylık ortalama değişim oranını bulun.</li>
<li>Mevcut kirayı bu oranla artırın; sonuç yasal olarak istenebilecek en yüksek kiradır.</li>
<li>Sözleşmede daha düşük bir oran kararlaştırılmışsa o oran uygulanır.</li>
</ol>

<h2>Kira zammı hesaplama formülü</h2>
<ul>
<li>Artış tutarı = Mevcut kira × Oran ÷ 100</li>
<li>Yeni kira = Mevcut kira + Artış tutarı</li>
<li>Yıllık fark = Artış tutarı × 12</li>
</ul>
<p>Araç tutarları kuruşa yuvarlar. Sözleşmede artış oranı yazmıyorsa yasal sınır, istenebilecek en yüksek artışı gösterir; taraflar daha düşük bir oranda anlaşabilir.</p>

<h2>Örnek: 20.000 TL kiranın Kasım 2026 yenilemesi</h2>
<p>Kasım 2026 yenilemesi örneği (Ekim 2026 verisiyle hazırlanmış sabit örnektir; güncel oranla hesap için yukarıdaki aracı kullanın): Aylık kirası 20.000 TL olan bir konutun kira yılı Kasım 2026\'da yenilenmiş olsun. O ayda açıklanmış en son oran Ekim 2026 verisi olan %31,23\'tür.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Mevcut kira</td><td>20.000,00 TL</td></tr>
<tr><td>Artış tutarı (20.000 × %31,23)</td><td>6.246,00 TL</td></tr>
<tr><td>Yeni aylık kira</td><td>26.246,00 TL</td></tr>
<tr><td>Yıllık fark (6.246 × 12)</td><td>74.952,00 TL</td></tr>
</tbody>
</table>
<p>Sözleşmede yıllık %40 artış yazılı olsaydı kira 28.000 TL\'ye çıkardı; ancak bu oran yasal sınırı aştığı için aşan kısım geçersizdir ve istenebilecek en yüksek kira 26.246,00 TL\'dir. Sözleşmede %25 yazılıysa daha düşük olan bu oran uygulanır ve yeni kira 25.000,00 TL olur.</p>

<h2>Kira artışında hangi TÜFE oranı geçerli?</h2>
<ul>
<li>Kira artışında yalnız genel TÜFE\'nin 12 aylık ortalamalara göre değişimi kullanılır. Haberlerde zaman zaman yer alan özel kapsamlı TÜFE göstergeleri kira artışında kullanılmaz. Yıllık enflasyon (bir önceki yılın aynı ayına göre değişim) de kira artış oranı değildir.</li>
<li>Konut kiralarında 11.06.2022 ile 01.07.2024 arasında uygulanan %25 sınırı uzatılmamıştır; bugün konutta ve çatılı işyerinde aynı TÜFE sınırı geçerlidir.</li>
<li>Beş yıldan uzun süreli veya beş yıldan sonra yenilenen sözleşmelerde, yeni kira yılının bedeli dava açılırsa hâkim tarafından TÜFE değişimi, kiralananın durumu ve emsal kiralar dikkate alınarak hakkaniyete göre belirlenir (TBK md. 344/3). Bu tutar bir formülle hesaplanamaz; araç yalnızca bilgi notu verir.</li>
<li>Kira bedeli yabancı para olarak kararlaştırılmışsa TBK md. 344\'teki ayrı kural uygulanır; bu araç Türk lirası kiralar içindir.</li>
<li>Yenileme ayının oranı henüz açıklanmadıysa araç beklenen açıklanma tarihini gösterir. TÜİK veriyi genellikle ayın 3\'ünde yayımlar; hafta sonuna veya resmî tatile denk gelirse tarih kayabilir.</li>
</ul>

<h2>Yeni kira bedeli hesabında yanlış oran ve yanlış ay</h2>
<ul>
<li>Bülten başlığında öne çıkan yıllık değişim (bir önceki yılın aynı ayına göre) kira artış oranı değildir. Kullanılacak oran, aynı bültendeki "12 aylık ortalamalara göre değişim" satırıdır.</li>
<li>Yenileme ayından sonra açıklanan veri alınmaz: Kasım yenilemesinde Kasım verisi henüz açıklanmamıştır; Kasım ayında açıklanmış Ekim verisi kullanılır.</li>
<li>Atlanan yılların artışı birleştirilemez. Sınır her yenilenen kira yılı için ayrı ayrı geçerlidir ve bir önceki kira yılının bedeline uygulanır. Önceki yıllarda artış yapılmadıysa o yılların oranları toplanarak tek seferde istenemez.</li>
<li>Oran, sözleşmede kararlaştırılan aylık kira bedeline uygulanır. İşyeri kiralarında bedel brüt mü net mi yazıldıysa artış da o tutar üzerinden hesaplanır. Stopaj ayrı bir kesintidir: <a href="/araclar/kira-stopaji-hesaplama">kira stopajı hesaplama</a>.</li>
<li>Beş yıl sonrası TÜFE ile sınırlı değildir. Beşinci yılın sonunda bedel, taraflar anlaşamazsa kira tespit davasıyla hakkaniyete göre belirlenebilir; hâkim bu belirlemede TÜFE sınırıyla bağlı değildir.</li>
</ul>

<h2>Beş yıllık süreden sonra örnek (TBK md. 344/3)</h2>
<p>Kasım 2020\'de başlayan bir konut sözleşmesinde beşinci kira yılı Kasım 2025\'te dolmuş olsun. Taraflar anlaşamadığı için kira tespit davası açılmış ve hâkim, Kasım 2025\'ten başlayan kira yılı için bedeli örneğin 30.000 TL olarak belirlemiş olsun (tutar yalnız anlatım içindir). Kanuna göre her beş yıldan sonraki kira yılında bu biçimde belirlenen bedel, sonraki yıllarda yeniden TÜFE kuralına göre değiştirilebilir. Kasım 2026 yenilemesinde Ekim 2026 verisi (%31,23) uygulanır: artış 30.000 × %31,23 = 9.369,00 TL, yeni kira en fazla 39.369,00 TL olur. Bir sonraki beş yıllık dönem sonunda (Kasım 2030) hakkaniyet incelemesi yeniden gündeme gelebilir.</p>

<p>Kira artışının uygulanması ve uyuşmazlıklar için sözleşme hükümleri ile güncel yargı kararları ayrıca değerlendirilmelidir. Aylık oranların tamamı <a href="/oranlar/kira-artis-orani">kira artış oranı</a> sayfasında listelenir.</p>

<p>Kira dışındaki fiyat artışlarının oranı <a href="/araclar/zam-hesaplama">zam hesaplama</a> sayfasında bulunur.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6098&amp;MevzuatTur=1&amp;MevzuatTertip=5">6098 sayılı Türk Borçlar Kanunu</a> md. 339 (kapsam: konut ve çatılı işyeri kiraları) ve md. 344 (kira bedelinin belirlenmesi)</li>
<li>TÜİK Tüketici Fiyat Endeksi aylık bültenleri (12 aylık ortalamalara göre değişim)</li>
<li>7409 ve 7456 sayılı Kanunlarla eklenen geçici %25 sınırı (11.06.2022–01.07.2024; sona erdi)</li>
</ul>
<p>Son kontrol: 23.11.2026. Kaynak: TÜİK bülten değerleri, bülteni aktaran yayınlarla çapraz kontrol edilmiştir.</p>',
    'doviz-cevirici' => '<h2>Döviz çevirici ne yapar?</h2>
<p>Araç, TCMB\'nin her iş günü ilan ettiği <strong>gösterge niteliğindeki kurları</strong> kullanır. Seçtiğiniz tarihin kur dosyası TCMB\'nin sitesinden sunucumuzda alınır; tutar bu kurla TL\'ye, iki yabancı para arasında ise TL üzerinden (çapraz) çevrilir. Kur alınamazsa hesap yapılmaz, tahmini kur gösterilmez.</p>
<p>TCMB her kur için dört değer yayımlar:</p>
<table>
<thead><tr><th>Kur türü</th><th>Anlamı</th><th>Nerede kullanılır?</th></tr></thead>
<tbody>
<tr><td>Döviz alış</td><td>Hesaptaki (kaydi) dövizin alış kuru</td><td>Dönem sonu değerlemesi, dövizli alacak ve borçlar, banka hesapları</td></tr>
<tr><td>Döviz satış</td><td>Hesaptaki dövizin satış kuru</td><td>Bilgi amaçlı karşılaştırma, bazı sözleşmeler</td></tr>
<tr><td>Efektif alış</td><td>Nakit (banknot) dövizin alış kuru</td><td>Kasadaki nakit dövizin değerlemesi (Bakanlıkça kur ilan edilmeyen günlerde; yıl sonunda tebliğdeki tek kur)</td></tr>
<tr><td>Efektif satış</td><td>Nakit dövizin satış kuru</td><td>Bilgi amaçlı</td></tr>
</tbody>
</table>
<p>Özel çekme hakkı (SDR) gibi bazı kalemlerde TCMB yalnız döviz alış kuru ilan eder; efektif kur seçilirse araç bunu açıkça söyler.</p>

<h2>Nasıl hesaplanır?</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Birim kur</td><td>TCMB kuru ÷ birim (ör. Japon yeni 100 birim için verilir)</td></tr>
<tr><td>TL karşılığı</td><td>tutar × kaynak dövizin birim kuru</td></tr>
<tr><td>Hedef döviz tutarı</td><td>tutar × kaynak birim kuru ÷ hedef birim kuru</td></tr>
<tr><td>Çapraz kur</td><td>kaynak birim kuru ÷ hedef birim kuru (6 hane)</td></tr>
</tbody>
</table>
<p>Tutarlar kuruşa yuvarlanır. Çapraz çevirmede iki döviz için aynı kur türü kullanılır; TCMB\'nin dosyasındaki çapraz kur sütunları kullanılmaz.</p>

<h2>Tarih esası: ilan edilen kur ve geçerli kur</h2>
<p>TCMB kurları her iş günü saat 15.30 civarında belirler ve ilan eder; bu kurlar ertesi iş günü Resmî Gazete\'de yayımlanır. Bu yüzden bir tarihin kuru için iki okuma vardır:</p>
<ul>
<li><strong>O gün ilan edilen:</strong> TCMB\'nin o tarihli dosyası. Bugün 15.30\'dan önce bakıyorsanız bugünün dosyası henüz yoktur; son ilan edilen kur kullanılır.</li>
<li><strong>O gün geçerli olan:</strong> önceki iş günü ilan edilen, o gün Resmî Gazete\'de yer alan kur. Örneğin 31.12.2025 değerlemesinde kullanılan kurlar (590 Sıra No.lu VUK Genel Tebliği: ABD doları döviz alış 42,8623; euro 50,4532) TCMB\'nin 30.12.2025 tarihli dosyasındaki kurlardır.</li>
</ul>
<p>Hafta sonu ve resmî tatillerde TCMB kur ilan etmez. Seçtiğiniz gün böyle bir günse önceki iş gününün kuru kullanılır ve sonuçta hangi tarihin kurunun kullanıldığı yazılır.</p>

<h2>Örnek hesaplama</h2>
<p><strong>1.000 ABD doları, 02.12.2026, döviz alış:</strong> TCMB döviz alış kuru 50,7677 TL. TL karşılığı 1.000 × 50,7677 = <strong>50.767,70 TL</strong>.</p>
<p><strong>500 euro kaç dolar? (31.12.2025 ilan edilen, döviz alış):</strong> Euro 50,2859 TL, dolar 42,8457 TL. TL karşılığı 500 × 50,2859 = 25.142,95 TL; dolar karşılığı 25.142,95 ÷ 42,8457 = <strong>586,83 USD</strong>. Çapraz kur 1 EUR = 1,173651 USD.</p>
<p><strong>Japon yeni:</strong> TCMB 02.12.2026\'da 100 yen için 31,4298 TL döviz alış kuru ilan etti. 10.000 yen = 10.000 × 31,4298 ÷ 100 = <strong>3.142,98 TL</strong>.</p>
<p><strong>Hafta sonu:</strong> 29.11.2026 Pazar günü kur ilan edilmedi; araç 27.11.2026 Cuma kurunu (dolar döviz alış 50,6044) kullanır.</p>

<h2>Vergi uygulamasında hangi kur?</h2>
<p>Vergi Usul Kanununun 280. maddesine göre yabancı paralar borsa rayici ile değerlenir; rayici olmayan paralar için kuru Hazine ve Maliye Bakanlığı belirler. Bakanlığın yıl sonu tebliğinde (2025 için 590 Sıra No.lu VUK Genel Tebliği, RG 24.01.2026/33147) kur ilan edilmeyen durumlarda TCMB kurlarının esas alınacağı, efektif yabancı paralarda efektif alış (yoksa döviz alış), döviz cinsi yabancı paralarda döviz alış kurunun uygulanacağı belirtilir. Dönem sonu değerlemesi için <a href="/araclar/doviz-degerleme-hesaplama">döviz değerleme aracı</a> bu kurları değerleme gününe göre doldurabilir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Bankanın kurunu TCMB kuruyla karıştırmak: bankalar ve döviz büroları kendi kurlarını uygular; TCMB kuru gösterge niteliğindedir.</li>
<li>Değerlemede 31 Aralık tarihli dosyayı kullanmak: 31 Aralık günü geçerli kur, 30 Aralık\'ta ilan edilen kurdur.</li>
<li>Yıl sonu ile diğer değerleme günlerini karıştırmak: 31 Aralık değerlemesinde Bakanlık tebliğinin listesindeki tek kur (TCMB döviz alış) kasadaki nakit döviz dahil tüm kalemlere uygulanır; efektif alış kuru yalnız Bakanlıkça kur ilan edilmeyen günlerde (ör. geçici vergi dönem sonları) nakit döviz için kullanılır.</li>
<li>Japon yeni gibi 100 birimle verilen kurları 1 birim sanmak.</li>
<li>2005 öncesi kurları bugünkü TL ile karşılaştırmak: o dönemin kurları eski TL\'dir; araç bunları 1.000.000\'a bölerek gösterir.</li>
</ul>

<h2>Yasal dayanak ve kaynak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 280 (yabancı paraların değerlemesi)</li>
<li>130 Sıra No.lu VUK Genel Tebliği (RG 20.04.1976/15565) ve 217 Seri No.lu Gelir Vergisi Genel Tebliği (RG 27.12.1998/23566)</li>
<li>590 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/01/20260124.htm">RG 24.01.2026/33147</a>): 31.12.2025 değerleme kurları</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5083&amp;MevzuatTur=1&amp;MevzuatTertip=5">5083 sayılı Türkiye Cumhuriyeti Devletinin Para Birimi Hakkında Kanun</a> (1.000.000 TL = 1 YTL, 01.01.2005)</li>
<li>Kurlar: TCMB gösterge niteliğindeki kurlar, tcmb.gov.tr (tarihli XML dosyaları)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Resmî işlemde kurun tarihini ve türünü ilgili mevzuat ya da sözleşmeden kontrol edin. Son kontrol: 02.12.2026.</p>

<h2>Kurla yapılan diğer hesaplar</h2>
<ul>
<li><a href="/oranlar/tcmb-doviz-kurlari">Bugünkü TCMB döviz kurları tablosu</a></li>
<li><a href="/araclar/doviz-degerleme-hesaplama">Döviz değerleme hesaplama (dönem sonu)</a></li>
<li><a href="/araclar/kur-farki-hesaplama">Kur farkı hesaplama</a></li>
<li><a href="/araclar/kambiyo-vergisi-hesaplama">Kambiyo vergisi hesaplama</a></li>
<li><a href="/araclar/gumruk-vergisi-hesaplama">Gümrük vergisi hesaplama</a></li>
</ul>',
    'is-gunu-hesaplama' => '<h2>İş günü nasıl hesaplanır?</h2>
<p>İş günü sayısı, iki tarih arasındaki takvim günlerinden hafta tatili ve resmî tatil günleri çıkarılarak bulunur. Sözleşmelerde "iş günü" olarak belirlenen teslim ve ödeme süreleri, proje planları, puantaj ve fazla mesai kontrolleri ile kurum içi işlem sürelerinin takibinde bu sayıya ihtiyaç duyulur.</p>
<p>Araç başlangıç ve bitiş gününü sayıma dahil eder ve her günü sırayla şu kurallara göre değerlendirir:</p>
<ol>
<li>Pazar her zaman tatildir. Cumartesi, "Cumartesi iş günü sayılsın" seçeneği işaretliyse iş günü, değilse tatil kabul edilir.</li>
<li>Hafta içine denk gelen tam gün resmî tatil iş gününden düşülür. Hafta sonuna denk gelen tatil ayrıca düşülmez.</li>
<li>Ramazan ve Kurban Bayramı arifeleri ile 28 Ekim, öğleden sonra tatil olduğu için yarım iş günü (0,5) sayılır. Seçenek kaldırılırsa bu günler tam iş günü sayılır.</li>
</ol>

<h2>Hangi günler resmî tatildir?</h2>
<table>
<thead><tr><th>Tatil</th><th>Tarih</th><th>Süre</th></tr></thead>
<tbody>
<tr><td>Yılbaşı</td><td>1 Ocak</td><td>1 gün</td></tr>
<tr><td>Ulusal Egemenlik ve Çocuk Bayramı</td><td>23 Nisan</td><td>1 gün</td></tr>
<tr><td>Emek ve Dayanışma Günü</td><td>1 Mayıs</td><td>1 gün</td></tr>
<tr><td>Atatürk\'ü Anma, Gençlik ve Spor Bayramı</td><td>19 Mayıs</td><td>1 gün</td></tr>
<tr><td>Demokrasi ve Millî Birlik Günü</td><td>15 Temmuz</td><td>1 gün</td></tr>
<tr><td>Zafer Bayramı</td><td>30 Ağustos</td><td>1 gün</td></tr>
<tr><td>Cumhuriyet Bayramı</td><td>28 Ekim öğleden sonra, 29 Ekim</td><td>1,5 gün</td></tr>
<tr><td>Ramazan Bayramı</td><td>2026: 20–22 Mart · 2027: 9–11 Mart (arifeler 19 Mart 2026, 8 Mart 2027)</td><td>Arife yarım + 3 gün</td></tr>
<tr><td>Kurban Bayramı</td><td>2026: 27–30 Mayıs · 2027: 16–19 Mayıs (arifeler 26 Mayıs 2026, 15 Mayıs 2027)</td><td>Arife yarım + 4 gün</td></tr>
</tbody>
</table>
<p>Sabit tarihli tatiller her yıl için otomatik üretilir. Dinî bayramlar ay takvimine göre her yıl yaklaşık 11 gün öne kaydığından tarihleri yıllık parametre olarak tutulur. Bayram tarihleri tanımlı olmayan bir yıl aralığa girerse araç uyarı verir ve o yıl için yalnızca sabit tatilleri düşer. Bayram tarihleri Diyanet İşleri Başkanlığının resmî Dinî Günler takviminden (vakithesaplama.diyanet.gov.tr) alınmıştır; son kontrol tarihi 05.12.2026. Araçta {{bayram_yillari}} yıllarının bayram tarihleri tanımlıdır; sonraki yıllar Diyanet takvimi yayımlandığında eklenir.</p>

<h2>Örnek hesaplama</h2>
<p>01.05.2026 – 31.05.2026 aralığı, Cumartesi tatil, resmî tatiller düşülüyor ve arife yarım gün sayılıyor:</p>
<ul>
<li>Takvim günü 31; hafta sonu 10 gün (5 Cumartesi, 5 Pazar); hafta içi gün 21.</li>
<li>Hafta içine denk gelen tam gün tatiller: 1 Mayıs (Cuma), 19 Mayıs (Salı), Kurban Bayramı 27, 28 ve 29 Mayıs (Çarşamba–Cuma) = 5 gün. 30 Mayıs Cumartesi olduğu için ayrıca düşülmez.</li>
<li>Kurban Bayramı arifesi 26 Mayıs (Salı) yarım gün: 0,5.</li>
<li>İş günü = 21 − 5 − 0,5 = <strong>15,5 gün</strong>.</li>
</ul>
<p>Aynı ay Cumartesi çalışılan bir işyeri için 19,5 gün çıkar (30 Mayıs Cumartesi de tatil olarak düşülür). 2026 yılının tamamında Cumartesi tatil olan bir işyerinde iş günü sayısı 249,5\'tir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Bayram tatillerinin hafta içi günlerle birleştirilmesi için verilen idari izinler resmî tatil değildir; kamu kurumları için Cumhurbaşkanlığı genelgesiyle ilan edilir ve özel sektörde işvereni bağlamaz. Bu günleri araç düşmez.</li>
<li>Yasal sürelerde (vergi beyannamesi, itiraz, dava açma) sürenin son günü tatile denk gelirse süre ilk iş gününe uzar; bu kural iş günü sayımından farklıdır ve ilgili mevzuatına göre ayrıca kontrol edilmelidir.</li>
<li>İşyerinizde Cumartesi yarım gün çalışılıyorsa sonucu yorumlarken bunu dikkate alın; araç Cumartesiyi ya tam iş günü ya da tatil sayar.</li>
<li>Arife günlerinin yarım gün olması resmî daireler için geçerlidir. Özel sektörde arife günü öğleden sonra çalışma iş sözleşmesine ve işyeri uygulamasına bağlıdır.</li>
</ul>

<p>Hafta sonları ve tatiller dahil takvim günü farkı için <a href="/araclar/gun-hesaplama">gün hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun</a> (md. 1 ve 2; 15 Temmuz, <a href="https://www.resmigazete.gov.tr/eskiler/2016/10/20161029.htm">29.10.2016 tarihli ve 29872 sayılı Resmî Gazete</a>\'de yayımlanıp aynı gün yürürlüğe giren 6752 sayılı Kanunun 2. maddesiyle eklenmiştir; araç bu nedenle 15 Temmuz\'u 2017 ve sonraki yıllarda tatil sayar. Kaynak ve kontrol tarihi 22.11.2026: Resmî Gazete / alomaliye.com kanun metni), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 44 (genel tatil ücreti) ve md. 46 (hafta tatili). Dinî bayram tarihleri: Diyanet İşleri Başkanlığı Hicrî takvimi.</p>',
    'gun-hesaplama' => '<h2>İki tarih arasındaki gün nasıl hesaplanır?</h2>
<p>Gün farkı, bitiş tarihinden başlangıç tarihinin çıkarılmasıyla bulunur. Bu yöntemde başlangıç günü sayılmaz, bitiş günü sayılır; 1 Mart ile 2 Mart arası 1 gündür. Faiz, vade farkı ve gecikme hesaplarında kullanılan gün sayısı genellikle budur. Bazı sürelerde ise iki uç günün de sayılması gerekir: bir izin veya görevlendirme 1 Mart\'ta başlayıp 2 Mart\'ta bitiyorsa kişi 2 gün izin kullanmış olur. Araçtaki "başlangıç ve bitiş günü dahil" seçeneği bu durumda sonuca 1 gün ekler.</p>
<p>Araç takvim günü sayar; hafta sonları ve resmî tatiller düşülmez. Yalnız çalışılan günlerin sayısı gerekiyorsa <a href="/araclar/is-gunu-hesaplama">İş Günü Hesaplama</a> aracını kullanın.</p>

<h2>Ay ve yıl dökümü nasıl yapılır?</h2>
<p>Aylar 28 ile 31 gün arasında değiştiği için gün sayısını 30\'a bölmek kesin sonuç vermez. Araç, başlangıç tarihine tam aylar ekleyerek bitişi geçmeyen en büyük ay sayısını bulur, kalan günleri ayrıca gösterir. 12 tam ay 1 yıl sayılır. Örneğin 15 Ocak\'tan 20 Mart\'a 2 ay 5 gün vardır; bu dökümde şubatın 28 gün çekmesi sonucu değiştirmez.</p>
<p>Ay eklemede gün numarası korunur. Hedef ayda o gün yoksa ayın son günü alınır: 31 Ocak 2026\'ya 1 ay eklenirse sonuç 28 Şubat 2026, 29 Şubat 2024\'e 1 yıl eklenirse sonuç 28 Şubat 2025 olur. Bu kural, sözleşme ve vade hesaplarında yaygın olarak kullanılan "ayın karşılık gelen günü" yaklaşımıdır.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Sonuç</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Gün farkı</td><td><code>Bitiş − Başlangıç</code> (uç günler dahilse <code>+ 1</code>)</td></tr>
<tr><td>Hafta ve gün</td><td><code>Gün ÷ 7</code>; tam kısım hafta, kalan gün</td></tr>
<tr><td>Ay ve gün</td><td>Başlangıca eklendiğinde bitişi geçmeyen en büyük tam ay sayısı ve kalan gün</td></tr>
<tr><td>Yıl, ay ve gün</td><td>Tam ay sayısının 12\'ye bölümü yıl, kalanı ay; artı kalan gün</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>İki tarih arası:</strong> 15.03.2026 (Pazar) ile 23.11.2026 (Pazartesi) arasında <strong>253 gün</strong> vardır. Bu süre 36 hafta 1 gün, 8 ay 8 gün eder: 15 Mart\'a 8 ay eklenince 15 Kasım bulunur, 15 Kasım\'dan 23 Kasım\'a 8 gün kalır. Başlangıç ve bitiş günü dahil sayılırsa sonuç 254 gün, yani 36 hafta 2 gün ve 8 ay 9 gün olur.</p>
<p><strong>Tarihe gün ekleme:</strong> 23.11.2026 tarihine 90 gün eklendiğinde sonuç <strong>21.02.2027 Pazar</strong> olur. Kasım\'da 7, aralıkta 31, ocakta 31 ve şubatta 21 gün sayılır (7 + 31 + 31 + 21 = 90). Sonuç hafta sonuna denk geldiği için, son günü tatile rastlayan yasal sürelerde ilk iş gününe uzama kuralının ayrıca kontrol edilmesi gerekir.</p>
<p><strong>Tarihe ay ekleme:</strong> 31.01.2026\'ya 1 ay eklenirse sonuç 28.02.2026\'dır; aradaki takvim farkı 28 gündür.</p>
<p><strong>Tam yıl:</strong> 01.01.2026 ile 31.12.2026 arası, uç günler dahil sayıldığında 365 gün ve tam 1 yıldır.</p>

<h2>Nerelerde kullanılır?</h2>
<ul>
<li>Faiz, vade farkı ve gecikme hesaplarında gün sayısının bulunması (bu hesaplarda başlangıç günü genellikle sayılmaz).</li>
<li>Kira, abonelik ve hizmet sözleşmelerinde bitiş tarihinin ve kalan sürenin tespiti.</li>
<li>Deneme süresi, ihbar süresi veya yıllık izin gibi gün ve hafta ile ifade edilen sürelerin takvim karşılığı.</li>
<li>Çek, senet ve fatura vadesinin belirlenmesi; vadeye kalan gün sayısının izlenmesi.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kanunlardaki sürelerin hesabında başlangıç günü kural olarak sayılmaz; son gün resmî tatile denk gelirse süre çoğu zaman tatili izleyen ilk iş gününe uzar (ör. Vergi Usul Kanunu md. 18, Hukuk Muhakemeleri Kanunu md. 93). Hangi kuralın uygulanacağı ilgili mevzuata göre değişir.</li>
<li>Ay ile belirlenen sürelerde sonuç, başlangıç gününe karşılık gelen gündür; o gün yoksa ayın son günüdür. Ayı 30 gün sayan hesaplar (ör. bazı ticari vade uygulamaları) farklı sonuç verebilir.</li>
<li>Araç 1900–2200 yılları arasındaki tarihleri ve Gregoryen takvimi kullanır; saat ve saat dilimi farkı hesaba katılmaz.</li>
<li>Gün sayısını bir faiz veya vade farkı hesabında kullanacaksanız <a href="/araclar/faiz-hesaplama">faiz hesaplama</a> ve <a href="/araclar/vade-farki-hesaplama">vade farkı hesaplama</a> araçları tarihlerden gün sayısını kendisi bulur.</li>
</ul>

<p>Faturaya itiraz için sürenin son gününü <a href="/araclar/fatura-iptal-suresi">fatura itiraz süresi</a> aracıyla bulabilirsiniz.</p>
<h2>Dayanak</h2>
<p>Gün ve ay hesabı takvim aritmetiğinin genel kurallarına dayanır; yasal bir parametre kullanılmaz. Sürelerin başlangıç ve bitişine ilişkin özel kurallar için 213 sayılı Vergi Usul Kanunu md. 18, 6100 sayılı Hukuk Muhakemeleri Kanunu md. 92–93 ve 6098 sayılı Türk Borçlar Kanunu md. 92–93 hükümlerine bakılabilir.</p>',
    'zam-hesaplama' => '<h2>Zam nasıl hesaplanır?</h2>
<p>Zamlı tutar, eski tutarın zam oranı kadar artırılmasıyla bulunur: <code>Zamlı tutar = Eski tutar × (1 + Oran / 100)</code>. 45.000 TL\'lik bir maaşa %10 zam yapıldığında yeni maaş 45.000 × 1,10 = 49.500 TL olur. İndirimde aynı hesap ters yönde yapılır: <code>İndirimli tutar = Tutar × (1 − Oran / 100)</code>.</p>
<p>Bu araç zam ve indirim senaryolarına odaklanır: ardışık zamlar, zam oranının bulunması ve zamlı fiyattan geriye gidilmesi. Bir sayının yüzdesini almak veya iki sayının birbirine oranını bulmak gibi genel yüzde işlemleri için <a href="/araclar/yuzde-hesaplama">yüzde hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Ardışık zamlar neden toplanmaz?</h2>
<p>Yılda iki kez zam alan bir çalışanın veya iki ayrı fiyat artışı yapılan bir ürünün toplam artışı, oranların toplamından büyüktür. Çünkü ikinci zam, ilk zamla büyümüş tutarın üzerine uygulanır. Toplam oran şu formülle bulunur:</p>
<p><code>Toplam oran = [(1 + z₁/100) × (1 + z₂/100) × … − 1] × 100</code></p>
<p>Ardışık indirimlerde ise toplam indirim oranı, oranların toplamından küçüktür. %20 ve ardından %10 indirim %30 değil, %28 indirim eder. Ticari faturada liste fiyatına uygulanan zincir iskontolar ve KDV etkisi için <a href="/araclar/iskonto-hesaplama">iskonto hesaplama</a> aracı daha uygundur.</p>

<h2>Zam oranı ve eski fiyat nasıl bulunur?</h2>
<p>İki fiyat arasındaki zam oranı, farkın eski fiyata bölünmesiyle bulunur: <code>Zam oranı = (Yeni − Eski) / Eski × 100</code>. Oran her zaman eski fiyata göre hesaplanır; yeni fiyata bölmek hatalı sonuç verir.</p>
<p>Zamlı fiyattan eski fiyatı bulmak için zamlı fiyat <code>(1 + Oran / 100)</code> değerine bölünür. Sık yapılan hata, zamlı fiyattan zam oranı kadar indirim yapmaktır: 1.380 TL\'den %15 düşmek 1.173 TL verir, oysa doğru eski fiyat 1.200 TL\'dir.</p>

<h2>Örnek hesaplamalar</h2>
<table>
<thead><tr><th>Senaryo</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>45.000 TL maaşa önce %10, sonra %5 zam</td><td>45.000 × 1,10 × 1,05</td><td>51.975,00 TL (toplam %15,5)</td></tr>
<tr><td>38.000 TL maaşa iki kez %12,5 zam</td><td>38.000 × 1,125 × 1,125</td><td>48.093,75 TL (toplam %26,5625)</td></tr>
<tr><td>2.000 TL ürüne önce %20, sonra %10 indirim</td><td>2.000 × 0,80 × 0,90</td><td>1.440,00 TL (toplam %28 indirim)</td></tr>
<tr><td>Fiyat 1.250 TL\'den 1.400 TL\'ye çıktı</td><td>(1.400 − 1.250) / 1.250 × 100</td><td>%12 zam</td></tr>
<tr><td>%15 zamlı fiyat 1.380 TL</td><td>1.380 / 1,15</td><td>Eski fiyat 1.200,00 TL</td></tr>
<tr><td>%28 indirimli fiyat 1.440 TL</td><td>1.440 / 0,72</td><td>Eski fiyat 2.000,00 TL</td></tr>
</tbody>
</table>
<p>Simetri yanılgısına dikkat edin: 100 TL\'ye %50 zam yapılırsa fiyat 150 TL olur, ardından %50 indirim yapılırsa 75 TL\'ye düşer. Fiyatı eski düzeyine döndürmek için gereken indirim %50 değil, yaklaşık %33,33\'tür.</p>

<h2>Maaş zammında dikkat edilmesi gerekenler</h2>
<ul>
<li>Zam oranı genellikle brüt ücrete uygulanır. Net ücretteki artış, gelir vergisi dilimi ve kümülatif matrah nedeniyle yıl içinde farklı çıkabilir. Brüt zammın nete etkisini görmek için <a href="/araclar/maas-hesaplama">maaş hesaplama</a> aracını kullanın.</li>
<li>Toplu iş sözleşmelerinde ve kamu personeli zamlarında dönemsel zam oranına enflasyon farkı eklenebilir; iki oran da ardışık olarak uygulanır. Memur maaş artışları için <a href="/araclar/memur-maas-zammi-hesaplama">memur maaş zammı hesaplama</a> aracı ayrıca bulunur.</li>
<li>Kira artışında yasal sınır (TÜFE on iki aylık ortalaması) vardır; konut ve işyeri kiraları için <a href="/araclar/kira-artis-orani-hesaplama">kira artış oranı hesaplama</a> aracını kullanın.</li>
<li>Araç ara adımlarda yuvarlama yapmaz; sonuçlar yalnızca gösterimde kuruşa yuvarlanır. Her adımda kuruşa yuvarlayan bordro veya fatura hesaplarıyla birkaç kuruşluk fark oluşabilir.</li>
</ul>

<p>Maaş zammının brüt değil net maaşa etkisini (prim ve vergi kesintileri sonrası net fark, net zam oranı, işveren maliyeti) görmek için <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracının "Maaş zammı" bölümünü kullanabilirsiniz.</p>
<h2>Dayanak</h2>
<p>Zam ve indirim hesabı yüzde aritmetiğinin genel kurallarına dayanır; yasal bir oran veya parametre kullanılmaz. Ücret artışlarında iş sözleşmesi veya toplu iş sözleşmesindeki zam maddesi, kira artışlarında 6098 sayılı Türk Borçlar Kanunu md. 344 esas alınır.</p>',
    'ortalama-vade-hesaplama' => '<h2>Ortalama vade nasıl hesaplanır?</h2>
<p>Ortalama vade, farklı tarihlerde ödenecek birden fazla çek, senet ya da fatura alacağının tek bir tarihte ödenmiş sayılması halinde hangi tarihin eşdeğer olacağını gösterir. Basit bir tarih ortalaması değildir; her evrakın vadesi <strong>tutarıyla ağırlıklandırılır</strong>. Büyük tutarlı bir çekin vadesi, küçük tutarlı bir senedin vadesine göre sonucu daha çok etkiler.</p>
<p>Ticari hayatta ortalama vade; müşteriden alınan çek portföyünün ne zaman nakde döneceğini görmek, tedarikçiye verilecek çeklerin ortalama vadesini pazarlıkta kullanmak, vade farkı faturası düzenlemek ve cari hesap mutabakatı yapmak için hesaplanır.</p>

<h2>Formül</h2>
<ol>
<li>Her evrak için gün sayısı bulunur: <code>gün = vade tarihi − baz tarih</code> (takvim günü).</li>
<li>Her evrakın tutarı gün sayısıyla çarpılır: <code>tutar × gün</code>.</li>
<li>Çarpımların toplamı tutarların toplamına bölünür: <code>ortalama gün = Σ (tutar × gün) / Σ tutar</code>.</li>
<li>Ortalama vade tarihi = baz tarih + ortalama gün. Araç küsuratlı günü en yakın tam güne yuvarlar; yarım gün yukarı yuvarlanır.</li>
</ol>
<p>Baz tarih olarak genellikle bugünün tarihi, çeklerin alındığı ya da ciro edildiği tarih kullanılır. Baz tarih değiştiğinde "kaç gün" sonucu değişir, ancak ortalama vade tarihi (yuvarlama farkı dışında) aynı kalır. Vadesi baz tarihten önce olan evraklar eksi gün olarak hesaba girer.</p>

<h2>Örnek hesaplama</h2>
<p>Baz tarih 01.12.2026 olan üç çek:</p>
<table>
<thead><tr><th>Evrak</th><th>Vade</th><th>Tutar</th><th>Gün</th><th>Tutar × gün</th></tr></thead>
<tbody>
<tr><td>1. çek</td><td>31.12.2026</td><td>10.000,00</td><td>30</td><td>300.000</td></tr>
<tr><td>2. çek</td><td>15.02.2027</td><td>25.000,00</td><td>76</td><td>1.900.000</td></tr>
<tr><td>3. çek</td><td>31.03.2027</td><td>15.000,00</td><td>120</td><td>1.800.000</td></tr>
<tr><td><strong>Toplam</strong></td><td></td><td><strong>50.000,00</strong></td><td></td><td><strong>4.000.000</strong></td></tr>
</tbody>
</table>
<p>Ortalama gün = 4.000.000 / 50.000 = <strong>80 gün</strong>. Ortalama vade tarihi 01.12.2026 + 80 gün = <strong>19.02.2027</strong>. Aynı çekler için baz tarih 15.11.2026 alınsaydı her çekin gün sayısı 16 gün artar, ortalama 96 gün çıkar ve tarih yine 19.02.2027 olurdu.</p>
<p>Basit tarih ortalaması alınsaydı (30 + 76 + 120) / 3 = 75,33 gün bulunurdu. Fark, 25.000 TL\'lik çekin sonuca daha fazla ağırlık vermesinden kaynaklanır.</p>

<h2>Vadesi geçmiş evrak içeren örnek</h2>
<p>Baz tarih yine 01.12.2026 olsun. Portföyde vadesi 21.11.2026 olan ve henüz tahsil edilmemiş 20.000 TL\'lik bir senet ile vadesi 30.01.2027 olan 30.000 TL\'lik bir çek bulunuyor. Senet baz tarihten 10 gün önce vadelendiği için −10 gün olarak hesaba girer:</p>
<ul>
<li>Senet: 20.000 × (−10) = −200.000</li>
<li>Çek: 30.000 × 60 = 1.800.000</li>
<li>Ortalama gün = (−200.000 + 1.800.000) / 50.000 = <strong>32 gün</strong>, ortalama vade tarihi <strong>02.01.2027</strong></li>
</ul>
<p>Geçmiş vadeli senet listeden çıkarılsaydı ortalama vade doğrudan çekin vadesi olan 30.01.2027\'ye kayardı. Bu nedenle tahsil edilmemiş ama vadesi geçmiş evrakları listede bırakmak, alacağın gerçek bekleme süresini daha doğru gösterir.</p>

<h2>Ortalama vadeden vade farkına</h2>
<p>Ortalama gün sayısı bulunduktan sonra vade farkı, taraflarca anlaşılan oranla ayrıca hesaplanır. İlk örnekteki 50.000 TL\'lik çekler için aylık %3 vade farkı üzerinde anlaşıldığını varsayalım (oran örnek amaçlıdır, mevzuatla belirlenmez):</p>
<ul>
<li>Vade farkı = 50.000 × 0,03 × 80 / 30 = <strong>4.000,00 TL</strong></li>
<li>Asıl teslim %20 KDV oranına tabiyse vade farkı faturasının KDV\'si = 4.000 × 0,20 = <strong>800,00 TL</strong></li>
</ul>
<p>Vade farkına, bağlı olduğu asıl teslim veya hizmetin KDV oranı uygulanır. KDV tutarını farklı oranlarla denemek için <a href="/araclar/kdv-hesaplama">KDV Hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Gün sayısı takvim günüdür; hafta sonu ve resmî tatiller düşülmez. Vadesi tatile denk gelen çekin ödemesi ilk iş gününe kayar; bu fark hesaba katılmak isteniyorsa vade tarihini ilk iş günü olarak girin.</li>
<li>Para birimleri karıştırılmamalıdır. Döviz cinsinden çekleri ya ayrı hesaplayın ya da aynı kurdan TL\'ye çevirerek girin.</li>
<li>Ortalama vade, vade farkı ya da iskonto hesabının girdisidir; faizin kendisi değildir. Vade farkı için ortalama gün sayısı ile anlaşılan faiz oranı ayrıca uygulanır.</li>
<li>Kısmen tahsil edilmiş evraklarda kalan tutarı girin. Karşılıksız çıkan veya iade edilen evraklar listeden çıkarılmalıdır.</li>
<li>Bir satırda tutar veya vade eksikse araç hangi satır olduğunu belirterek uyarır; tamamen boş satırlar dikkate alınmaz.</li>
<li>Uygulamada ileri tarihli çeklerin üzerindeki düzenleme tarihi vade olarak kabul edilir. Çekin bankaya ibraz süreleri Türk Ticaret Kanunu md. 796\'da düzenlenmiştir; ibraz süresini kaçırmak, cirantalara başvuru hakkını etkileyebilir.</li>
</ul>

<h2>İlgili hesaplamalar</h2>
<p>Vadeye kalan süreyi takvim günü yerine iş günü olarak görmek isterseniz <a href="/araclar/is-gunu-hesaplama">İş Günü Hesaplama</a> aracını, çek veya senet üzerine yazılacak tutarın yazıyla karşılığı için <a href="/araclar/tutari-yaziya-cevirme">Tutarı Yazıya Çevirme</a> aracını kullanabilirsiniz.</p>

<h2>Yasal dayanak</h2>
<p>Ortalama vade bir ticari hesaplama yöntemidir ve oranı mevzuatla belirlenmez. Çek ve senetlerin vade ve ibraz kuralları <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a>\'nun kambiyo senetlerine ilişkin hükümlerinde (bono md. 776 vd., çek md. 780 vd., çekin ibraz süreleri md. 796) düzenlenir. Vade farkı faturası düzenlendiğinde <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 24/c uyarınca vade farkı KDV matrahına dahil edilir. Kaynak ve kontrol tarihi 22.11.2026: mevzuat.gov.tr (6102 sayılı TTK md. 776 bono unsurları, md. 780 çek unsurları, md. 796 ibraz süreleri; 3065 sayılı KDVK md. 24).</p>',
    'basabas-noktasi-hesaplama' => '<h2>Başabaş noktası nedir?</h2>
<p>Başabaş noktası, bir işletmenin toplam gelirinin toplam giderine eşit olduğu, yani ne kâr ne zarar ettiği satış düzeyidir. Bu noktanın altındaki her satış zarar, üstündeki her satış kâr demektir. Maliyet muhasebesinde maliyet-hacim-kâr analizi olarak da anılan bu hesap; fiyat belirleme, yeni bir ürün ya da şube açma, kira veya personel artışının satış hedefine etkisini görme gibi kararlarda kullanılır.</p>
<p>Hesap, giderlerin ikiye ayrılmasına dayanır:</p>
<ul>
<li><strong>Sabit giderler:</strong> Belli bir dönemde satış miktarından bağımsız olarak katlanılan giderler. Kira, idari personel ücreti, amortisman, sigorta, muhasebe ücreti gibi.</li>
<li><strong>Değişken giderler:</strong> Satılan her birimle birlikte artan giderler. Hammadde, satış komisyonu, ambalaj, kargo, birim başına enerji tüketimi gibi.</li>
</ul>

<h2>Formül</h2>
<ul>
<li><code>Birim katkı payı = birim satış fiyatı − birim değişken maliyet</code></li>
<li><code>Katkı payı oranı = birim katkı payı ÷ birim satış fiyatı</code></li>
<li><code>Başabaş miktarı = sabit giderler ÷ birim katkı payı</code></li>
<li><code>Başabaş satış tutarı = sabit giderler ÷ katkı payı oranı</code></li>
<li><code>Hedef kâr için miktar = (sabit giderler + hedef kâr) ÷ birim katkı payı</code></li>
<li><code>Güvenlik marjı = (planlanan satış − başabaş satışı) ÷ planlanan satış</code></li>
<li><code>Faaliyet kaldıracı = toplam katkı payı ÷ faaliyet kârı</code></li>
</ul>
<p>Katkı payı, satılan her birimin sabit giderleri karşılamaya ve kâra yaptığı katkıdır. Sabit giderlerin tamamı karşılandıktan sonra her ek birimin katkı payı doğrudan kâra dönüşür.</p>

<h2>Örnek hesaplama</h2>
<p>Bir atölyenin aylık sabit giderleri 300.000 TL\'dir. Ürünü KDV hariç 250 TL\'ye satıyor; bir ürünün hammadde, ambalaj ve komisyon maliyeti 150 TL\'dir.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Birim katkı payı</td><td>250 − 150</td><td>100 TL</td></tr>
<tr><td>Katkı payı oranı</td><td>100 ÷ 250</td><td>%40</td></tr>
<tr><td>Başabaş miktarı</td><td>300.000 ÷ 100</td><td>3.000 adet</td></tr>
<tr><td>Başabaş satış tutarı</td><td>300.000 ÷ 0,40</td><td>750.000 TL</td></tr>
<tr><td>100.000 TL kâr için miktar</td><td>(300.000 + 100.000) ÷ 100</td><td>4.000 adet (1.000.000 TL)</td></tr>
</tbody>
</table>
<p>Atölye ayda 5.000 adet satmayı planlıyorsa güvenlik marjı (5.000 − 3.000) ÷ 5.000 = <strong>%40</strong>\'tır: satışlar %40\'a kadar düşse bile zarar edilmez. Planlanan satışta kâr 5.000 × 100 − 300.000 = 200.000 TL, faaliyet kaldıracı 500.000 ÷ 200.000 = 2,5\'tir. Bu, satışlardaki %10\'luk bir artışın kârı yaklaşık %25 artıracağı anlamına gelir.</p>
<p>Sonuç tam sayı çıkmadığında başabaş miktarı yukarı yuvarlanır. Örneğin sabit gider 100.000 TL, fiyat 75 TL ve değişken maliyet 42 TL ise başabaş miktarı 100.000 ÷ 33 = 3.030,30\'dur; zarar etmemek için en az <strong>3.031 adet</strong> satılmalıdır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tüm tutarları aynı dönem için girin: aylık sabit giderle aylık satış miktarı, yıllık giderle yıllık miktar karşılaştırılır.</li>
<li>Fiyat ve maliyetleri KDV hariç kullanın. Tahsil edilen KDV işletmenin geliri değildir; indirilebilen KDV de maliyete girmez.</li>
<li>Birden çok ürün satılıyorsa satış karmasına göre ağırlıklı ortalama fiyat ve değişken maliyetle hesaplayın ya da her ürünü ayrı değerlendirin.</li>
<li>Analiz, fiyatın ve birim değişken maliyetin hacimle değişmediğini, sabit giderlerin de belli bir kapasite aralığında sabit kaldığını varsayar. Kapasite artışı (yeni makine, ek vardiya) sabit giderleri basamak şeklinde yükseltir.</li>
<li>Hedef kâr vergi öncesi faaliyet kârıdır. Vergi sonrası bir hedefiniz varsa önce vergi öncesine çevirin: vergi sonrası hedef ÷ (1 − vergi oranı).</li>
</ul>
<p>Satış fiyatını maliyet üzerine kâr oranı ekleyerek belirlemek için <a href="/araclar/kar-marji-hesaplama">kâr marjı hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Dayanak</h2>
<p>Başabaş analizi bir yönetim muhasebesi tekniğidir; yasal bir oran veya parametre içermez. Gider sınıflandırması için Tekdüzen Hesap Planı\'nın 7 numaralı maliyet hesapları ve işletmenin kendi maliyet kayıtları esas alınır.</p>',
    'enflasyon-hesaplama' => '<h2>Enflasyon hesaplama nasıl yapılır?</h2>
<p>Bir tutarın başka bir tarihteki karşılığı, aynı fiyat endeksinin iki aydaki düzeyi oranlanarak bulunur. Türkiye Cumhuriyet Merkez Bankası\'nın (TCMB) enflasyon hesaplayıcısı da bu yöntemi kullanır. Araç, TÜİK\'in tüketici fiyat endeksini (TÜFE, 2025=100) ve yurt içi üretici fiyat endeksini (Yİ-ÜFE, 2003=100) aylık düzey olarak saklar.</p>
<p>Aylık yüzde değişimler zincirlenmez. TÜİK bülteni aylık oranları iki haneye yuvarladığı için çarpım sapar: Ocak–Ekim 2026 aylık oranları çarpılırsa %27,51 bulunur, resmî "Aralık ayına göre" değişim ise %27,52\'dir. Endeks düzeyleriyle hesap bu farkı önler.</p>

<h2>Paranın bugünkü değeri için katsayı formülü</h2>
<table>
<thead><tr><th>Sonuç</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Enflasyon katsayısı (k)</td><td>Bitiş ayı endeksi ÷ başlangıç ayı endeksi</td></tr>
<tr><td>Güncel tutar</td><td>Tutar × k (kuruşa yuvarlanır)</td></tr>
<tr><td>Dönem enflasyonu</td><td>(k − 1) × 100</td></tr>
<tr><td>Alım gücü kaybı</td><td>(1 − 1 ÷ k) × 100</td></tr>
<tr><td>Yıllık ortalama</td><td>(k<sup>12 ÷ ay sayısı</sup> − 1) × 100 (en az 12 aylık dönemde)</td></tr>
<tr><td>Reel değişim</td><td>((1 + oran ÷ 100) ÷ k − 1) × 100</td></tr>
</tbody>
</table>

<h2>TÜFE ile hesaplama: 100.000 TL, reel getiri ve Yİ-ÜFE</h2>
<p>Aralık 2025\'te 100.000 TL olan bir tutarın Ekim 2026 karşılığı: TÜFE Aralık 2025\'te 110,386963, Ekim 2026\'da 140,77\'dir. k = 140,77 ÷ 110,386963 = 1,275241; güncel tutar 127.524,12 TL, dönem enflasyonu %27,52, alım gücü kaybı %21,58 olur.</p>
<p>Reel getiri için Ekim 2025\'te yıllık net %40 getirili bir yatırım Ekim 2026\'da sonuçlanmış olsun. Aynı dönemde TÜFE %29,77 arttı (k = 1,297687). Reel getiri = 1,40 ÷ 1,297687 − 1 = <strong>%7,88</strong>. "40 − 29,77 = 10,23" şeklindeki kaba çıkarma yanlış sonuç verir.</p>
<p>Yİ-ÜFE kullanılırsa Ekim 2025 → Ekim 2026 arasında 1.000 TL, 5.998,51 ÷ 4.708,20 katsayısıyla 1.274,06 TL olur (%27,41).</p>

<h2>Enflasyon oranları neden toplanmaz?</h2>
<ul>
<li>Yıllık oranlar toplanmaz, aylık oranlar da çarpılmaz; doğru sonuç yalnız endeks düzeylerinin oranıyla bulunur.</li>
<li>Kira artışı bu hesap değildir: konut kirasında yasal sınır 12 aylık TÜFE ortalamasıdır; bunun için <a href="/araclar/kira-artis-orani-hesaplama">kira artış oranı hesaplama</a> aracını kullanın.</li>
<li>TÜİK, Ocak 2026 verisiyle TÜFE\'nin baz yılını 2003=100\'den 2025=100\'e taşıdı. Oranlar değişmedi; yalnız düzeyler farklıdır. İki seriden birer değer alıp oranlamak hatalı sonuç verir.</li>
<li>1 Ocak 2005\'te altı sıfır atıldı; 2005 öncesi tutarlar bugünkü TL cinsine çevrilerek girilmelidir (1.000.000 TL = 1 TL).</li>
</ul>

<h2>Endeks düzeyleri nereden alınıyor?</h2>
<p>TÜFE düzeyleri TCMB Elektronik Veri Dağıtım Sistemi\'ndeki (EVDS) "Tüketici Fiyat Endeksi (2025=100)" genel endeksinden alınmıştır. TÜİK bu seriyi Ocak 2005\'e kadar geriye bağlamıştır; 2003–2004 ayları 2003=100 serisinin Ocak 2005\'te zincirlenmesiyle eklenmiştir. Yİ-ÜFE düzeyleri <a href="/oranlar/yi-ufe-endeksi">Yİ-ÜFE endeksi</a> sayfasındaki tablodur. TÜİK her ayın 3\'ünde bir önceki ayın verisini yayımlar; yeni ay yayımlanana kadar seçilemez.</p>

<h2>Yasal dayanak</h2>
<p>Endeksler <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5429&amp;MevzuatTur=1&amp;MevzuatTertip=5">5429 sayılı Türkiye İstatistik Kanunu</a> kapsamında TÜİK tarafından derlenir. Nafaka, sözleşme bedeli ve tazminat güncellemesinde hangi endeksin uygulanacağı sözleşmeye ya da mahkeme kararına bağlıdır. Memur ve emekli aylıklarındaki enflasyon farkı kendi kuralıyla hesaplanır: <a href="/araclar/memur-maas-zammi-hesaplama">memur maaş zammı</a> ve <a href="/araclar/emekli-zammi-hesaplama">emekli zammı</a> araçlarına bakın. Maaşın saatlik ve günlük karşılığı <a href="/araclar/saatlik-ucret-hesaplama">saatlik ücret hesaplama</a>, mevduat getirisi <a href="/araclar/mevduat-faizi-hesaplama">mevduat faizi hesaplama</a>, işletme kıymetlerinin katsayısı <a href="/araclar/enflasyon-duzeltmesi-katsayisi">enflasyon düzeltmesi katsayısı</a> sayfasındadır.</p>
<p>Hesaplama bilgilendirme amaçlıdır; genel TÜFE\'ye dayanır, kişisel ya da bölgesel enflasyonu yansıtmaz.</p>',
    'noter-ucreti-hesaplama' => '<h2>Noter masrafı hangi kalemlerden oluşur?</h2>
<p>Noterde ödenen tutar tek bir "noter ücreti" değildir. Makbuzda genellikle şu kalemler yer alır:</p>
<ul>
<li><strong>Harç:</strong> 492 sayılı Harçlar Kanunu\'na bağlı (2) sayılı tarifeye göre devlet adına alınır. Bedelli işlemlerde nispi (binde), diğerlerinde maktu tutardır.</li>
<li><strong>Noter ücreti:</strong> Noterlik Ücret Tarifesine göre harcın %30\'udur; bir işlemde 58,82 TL\'den az olamaz.</li>
<li><strong>Yazı ücreti:</strong> Noterin yazdığı kâğıtların asıl, dairede kalan nüsha ve örneklerinin her sayfası için 80,68 TL. Dışarıda yazılıp onaya getirilen kâğıtlarda aynı tutar karşılaştırma ücreti olarak alınır.</li>
<li><strong>Tescil ücreti:</strong> Araç satışı gibi tescili gereken işlemlerde işlem başına 25,21 TL.</li>
<li><strong>KDV:</strong> Noter ücreti, yazı ve tescil ücreti üzerinden %20. Harç ve damga vergisine KDV eklenmez.</li>
<li><strong>Damga vergisi:</strong> Bedel içeren sözleşmelerde (ör. satış vaadi) bedel üzerinden binde 9,48.</li>
</ul>

<h2>2026 tutarları</h2>
<table>
<thead><tr><th>İşlem</th><th>Harç</th></tr></thead>
<tbody>
<tr><td>Araç satışı ve devri</td><td>Satış bedelinin binde 2\'si, en az 1.000 TL</td></tr>
<tr><td>Bedel içeren sözleşme (satış vaadi vb.)</td><td>Her imza için binde 1,13; toplam 1.526,20 TL ile 786.596,80 TL arasında</td></tr>
<tr><td>Vekâletname</td><td>İmza başına 307,90 TL</td></tr>
<tr><td>Bedel içermeyen belgede imza onayı</td><td>İmza başına 233,80 TL</td></tr>
<tr><td>Onaylı suret</td><td>Sayfa başına 37,80 TL</td></tr>
<tr><td>İhtarname, ihbarname</td><td>Tebliğ edilecek nüsha başına 411,60 TL*</td></tr>
</tbody>
</table>
<p>* İhtarname harcı: Harçlar Kanunu Genel Tebliği (Seri No: 98, Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer) ekindeki (2) sayılı tarifenin II-2 sırası, "her nevi tebliğ … ihbar, ihtar ve protestolardan muhataba tebliğ edilecek beher nüsha" için 2026 tutarı 411,60 TL\'dir.</p>
<p>Taşınmaz satış sözleşmesini noter düzenlediğinde ücret farklıdır: satış değerinin binde 1\'i, en az 500 TL en çok 4.000 TL. Noter bu işlemde başka ücret alamaz; tapu harcı ve döner sermaye ücreti ayrıca ödenir.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Araç satışı:</strong> 750.000 TL\'lik bir otomobil, satış sözleşmesi tek sayfa.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Harç</td><td>750.000 × binde 2</td><td>1.500,00 TL</td></tr>
<tr><td>Noter ücreti</td><td>1.500,00 × %30</td><td>450,00 TL</td></tr>
<tr><td>Yazı ücreti</td><td>1 sayfa × 80,68</td><td>80,68 TL</td></tr>
<tr><td>Tescil ücreti</td><td>İşlem başına</td><td>25,21 TL</td></tr>
<tr><td>KDV</td><td>(450,00 + 80,68 + 25,21) × %20</td><td>111,18 TL</td></tr>
<tr><td><strong>Toplam</strong></td><td></td><td><strong>2.167,07 TL</strong></td></tr>
</tbody>
</table>
<p><strong>Vekâletname:</strong> tek kişinin verdiği, tek sayfalık vekâletnamede harç 307,90 TL, noter ücreti 92,37 TL, yazı ücreti 80,68 TL ve KDV 34,61 TL\'dir; toplam 515,56 TL olur.</p>
<p><strong>Satış vaadi sözleşmesi:</strong> 3.000.000 TL bedelli, iki imzalı ve dört sayfalık bir sözleşmede harç 3.000.000 × binde 1,13 × 2 = 6.780,00 TL, noter ücreti 2.034,00 TL, yazı ücreti 322,72 TL, KDV 471,34 TL ve damga vergisi 3.000.000 × binde 9,48 = 28.440,00 TL\'dir. Toplam 38.048,06 TL.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sayfa sayısı, noterin yazdığı belgenin tüm nüshalarındaki sayfaların toplamıdır (asıl, dairede kalan, taraflara verilen örnekler). Noterler çoğu işlemde birden fazla nüsha düzenler; kesin sayı için noterliğe sorun.</li>
<li>Vekâletnamede ve araç satışında damga vergisi ayrıca alınabilir; araç bu işlemlerde damga vergisini hesaplamaz.</li>
<li>Noterlik dairesi dışında yapılan işlemlerde gerekli yol giderleri ve yol ödeneği (2026\'da her iş için günlük 319,60 TL); mahkeme, sulh ceza hâkimliği veya Cumhuriyet başsavcılığının istediği evrak aslının fiziken teslimi gerektiğinde ise 26.08.2026 tarihli değişiklikle her bir teslim görevi için en çok 750 TL yol masrafı; çeviri gereken belgelerde çevirme ücreti (sayfa başına 667,67 TL) eklenir.</li>
<li>Tarife tutarları her yıl yeniden belirlenir. 2026 harç tutarları Harçlar Kanunu Genel Tebliği (Seri No: 98) ile %18,95 artırılmıştır. 01.01.2027\'den itibaren 2027 Noterlik Ücret Tarifesi ve yeni Harçlar Kanunu Genel Tebliği uygulanacağından bu sayfadaki tutarlar o tarihte güncellenmelidir; 2027 tarifeleri yayımlanana kadar sayfa 2026 tutarlarını gösterir.</li>
<li>Gayrimenkul satışındaki tapu harcı için <a href="/araclar/tapu-harci-hesaplama">tapu harcı hesaplamasını</a>, sözleşmelerdeki damga vergisi için <a href="/araclar/damga-vergisi-hesaplama">damga vergisi hesaplamasını</a> kullanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1512&amp;MevzuatTur=1&amp;MevzuatTertip=5">1512 sayılı Noterlik Kanunu</a> md. 112 ve 2026 Yılı Noterlik Ücret Tarifesi (Adalet Bakanlığı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251230.htm">RG 30.12.2025/33123</a>; md. 11 değişikliği <a href="https://www.resmigazete.gov.tr/eskiler/2026/08/20260826.htm">RG 26.08.2026/33352</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a>\'na bağlı (2) sayılı tarife (araç satışı harcı 7566 sayılı Kanunla yeniden düzenlenmiştir) ve Harçlar Kanunu Genel Tebliği (Seri No: 98, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025/33124</a> 5. mük.); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a>\'na ekli (1) sayılı tablo; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a>. Tutarlar son kontrol tarihi 01.12.2026 itibarıyla 2026 tarifelerine göre yazılmıştır; 2027 tarifeleri 01.01.2027\'de yürürlüğe girdiğinde güncelleme gerekir. Kesin tutar noterliğin düzenlediği makbuzdadır.</p>',
    'pazaryeri-kar-hesaplama' => '<h2>Pazaryeri kârı nasıl hesaplanır?</h2>
<p>Pazaryerinde satılan bir ürünün kârı, KDV hariç satış tutarından alış maliyeti, komisyon, kargo, platform hizmet bedeli ve diğer giderler düşülerek bulunur. KDV işletmenin geliri değildir: satışta tahsil edilen KDV\'den alış, komisyon ve kargo faturalarındaki KDV indirilir, kalan fark devlete ödenir. Bu yüzden kâr KDV hariç tutarlarla hesaplanır. Komisyon oranları platforma, kategoriye ve sözleşmeye göre değiştiği için araç bir oran önermez; oranı satıcı panelinizdeki tarifeden girersiniz.</p>
<p>1 Ocak 2025\'ten beri aracı hizmet sağlayıcılar, gerçek usulde vergilendirilen satıcılara yaptıkları ödemelerden KDV hariç satış tutarının %1\'i oranında e-ticaret stopajı keser. Bu stopaj gider değildir; geçici vergi ve yıllık beyannamede hesaplanan vergiden mahsup edilir. Bu nedenle kârı azaltmaz, yalnız hesaba geçen nakdi azaltır.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>KDV hariç satış</td><td>satış fiyatı / (1 + KDV oranı)</td></tr>
<tr><td>Komisyon</td><td>KDV dahil satış fiyatı × komisyon oranı (seçenek: KDV hariç tutar üzerinden)</td></tr>
<tr><td>Komisyon KDV\'si</td><td>komisyon × %20</td></tr>
<tr><td>Birim kâr</td><td>KDV hariç satış − alış − komisyon − kargo − hizmet bedeli − diğer giderler</td></tr>
<tr><td>Ödenecek KDV payı</td><td>satış KDV\'si − (alış + komisyon + kargo + hizmet + diğer gider KDV\'leri)</td></tr>
<tr><td>E-ticaret stopajı</td><td>KDV hariç satış × %1 (yalnız gerçek usul ve şirketler)</td></tr>
<tr><td>Hesaba geçen</td><td>satış fiyatı − komisyon ve KDV\'si − kargo ve hizmet (KDV dahil) − stopaj</td></tr>
<tr><td>Hedef kârdan fiyat</td><td>(hedef kâr + giderler) / (1 / (1 + KDV oranı) − komisyon oranı)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p>KDV dahil 1.200 TL\'ye (%20 KDV) satılan, KDV hariç 600 TL\'ye alınmış bir ürün; komisyon %15, kargo 50 TL + KDV, hizmet bedeli 10 TL + KDV, satıcı gerçek usulde:</p>
<ul>
<li>KDV hariç satış 1.000,00 TL; satış KDV\'si 200,00 TL</li>
<li>Komisyon 1.200 × %15 = 180,00 TL; KDV\'si 36,00 TL</li>
<li>Birim kâr = 1.000 − 600 − 180 − 50 − 10 = <strong>160,00 TL</strong>; kâr marjı %16, maliyet üzerine kâr %26,67</li>
<li>Ödenecek KDV payı = 200 − (120 + 36 + 10 + 2) = <strong>32,00 TL</strong></li>
<li>E-ticaret stopajı = 1.000 × %1 = <strong>10,00 TL</strong> (mahsup edilir)</li>
<li>Hesaba geçen = 1.200 − 216 − 60 − 12 − 10 = <strong>902,00 TL</strong></li>
</ul>
<p>Aynı ürünü basit usuldeki bir satıcı satarsa stopaj kesilmez ve hesaba 912,00 TL geçer; kâr yine 160 TL\'dir. Ters yönde, 160 TL birim kâr hedefi için gereken fiyat 820 / (1/1,20 − 0,15) = <strong>1.200,00 TL</strong> olarak bulunur.</p>
<p>Gelir Vergisi Genel Tebliği (Seri No: 330) örneğinde %10 KDV\'li, KDV dahil 440.000 TL\'lik satışta stopaj matrahı 400.000 TL, stopaj 4.000 TL\'dir; komisyon mahsubu matrahı değiştirmez.</p>

<h2>Esnaf muafiyeti ve basit usul</h2>
<p>Basit usuldeki, GVK 9/1-10 kapsamında esnaf muafiyetindeki ve 20/B kazanç istisnasındaki satıcılardan e-ticaret stopajı kesilmez. Esnaf muafiyetindeki satıcı KDV mükellefi değildir: satış KDV\'siz değerlendirilir, alış, komisyon ve kargo faturalarındaki KDV indirilemediği için maliyete eklenir. Araç bu durumu "Esnaf muafiyeti / 20/B" seçeneğiyle ayrı hesaplar.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Kârı KDV dahil satış fiyatından hesaplamak; KDV gelir değildir.</li>
<li>%1 stopajı gider gibi kârdan düşmek; stopaj beyannamede mahsup edilen peşin vergidir.</li>
<li>Komisyon faturasındaki KDV\'yi unutmak; KDV mükellefi bunu indirebilir, muaf satıcı için maliyettir.</li>
<li>Hedef marjı maliyetin üzerine eklemek; komisyon fiyat üzerinden alındığından fiyat ters hesapla bulunmalıdır.</li>
<li>İndirimli oranlı (%1, %10) ürünlerde ödenecek KDV\'nin negatif çıkabileceğini (devreden KDV) hesaba katmamak.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 94/1-19 ve 5520 sayılı KVK md. 15/1-(h), 30 (<a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7524&amp;MevzuatTur=1&amp;MevzuatTertip=5">7524 sayılı Kanun</a>, <a href="https://www.resmigazete.gov.tr/eskiler/2024/08/20240802.htm">RG 02.08.2024</a>)</li>
<li>21.12.2024 tarihli ve 9284 sayılı Cumhurbaşkanı Kararı (oran %1, yürürlük 01.01.2025)</li>
<li>Gelir Vergisi Genel Tebliği Seri No: 330 (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241230.htm">RG 30.12.2024</a>) md. 5–7</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 28 ve 29</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Gelir veya kurumlar vergisi, iade ve kampanya indirimleri hesaba katılmaz; platform adları yalnız arama terimi olarak geçer. Son kontrol: 01.12.2026.</p>

<h2>Fiyat, vergi ve maliyet tarafı</h2>
<ul>
<li><a href="/araclar/kar-marji-hesaplama">Kâr marjı hesaplama</a></li>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
<li><a href="/araclar/esnaf-muafiyeti-kontrol">Esnaf muafiyeti ve basit usul kontrolü</a></li>
<li><a href="/araclar/gecici-vergi-hesaplama">Geçici vergi hesaplama</a></li>
<li><a href="/araclar/basabas-noktasi-hesaplama">Başabaş noktası hesaplama</a></li>
<li><a href="/araclar/gumruk-vergisi-hesaplama">Gümrük vergisi hesaplama</a> (ithal ürünün alış maliyeti için)</li>
<li><a href="/araclar/desi-hesaplama">Desi hesaplama</a> (kargo desisi ve ücrete esas ağırlık)</li>
<li><a href="/araclar/finansal-oran-analizi">Finansal oran analizi</a> (brüt ve net kâr marjı, stok devir hızı)</li>
</ul>',
    'emlakci-komisyonu-hesaplama' => '<h2>Emlakçı komisyonu nasıl hesaplanır?</h2>
<p>Emlakçının (yetki belgeli taşınmaz ticareti işletmesinin) alabileceği hizmet bedeli Taşınmaz Ticareti Hakkında Yönetmelik\'in 20. maddesinde sınırlanmıştır. Alım satımda hizmet bedeli, satış bedelinin KDV hariç <strong>%4\'ünü</strong>; kiralamada KDV hariç <strong>bir aylık kira</strong> bedelini geçemez. Bu tutarlar toplam sınırdır: alıcı ve satıcı (kiracı ve kiraya veren) için ayrı yetki sözleşmesi yapılsa da tek hizmet bedeli alınır ve aksi kararlaştırılmadıkça taraflarca eşit ödenir. Satışta yaygın olarak söylenen "alıcıdan %2, satıcıdan %2" bu eşit paylaşımın sonucudur.</p>
<p>Hizmet bedeline %20 KDV eklenir. Sınırlar azamidir; taraflar daha düşük bir oran ya da tutar üzerinde anlaşabilir. Araç anlaşılan bedel sınırı aşıyorsa uyarır ve hesabı yasal azamiyle yapar.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Azami bedel (satış)</td><td>satış bedeli (KDV hariç) × %4</td></tr>
<tr><td>Azami bedel (kira)</td><td>aylık kira (KDV hariç) × 1</td></tr>
<tr><td>Uygulanan bedel</td><td>en küçük (anlaşılan bedel; azami bedel)</td></tr>
<tr><td>KDV</td><td>uygulanan bedel × %20</td></tr>
<tr><td>Alıcı (kiracı) payı</td><td>uygulanan bedel × alıcı payı (aksi kararlaştırılmadıkça %50)</td></tr>
<tr><td>Satıcı (kiraya veren) payı</td><td>uygulanan bedel − alıcı payı</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Satış:</strong> 5.000.000 TL\'ye satılan bir dairede azami hizmet bedeli 5.000.000 × %4 = <strong>200.000,00 TL</strong>, KDV 40.000,00 TL, toplam 240.000,00 TL\'dir. Eşit paylaşımda alıcı ve satıcı ayrı ayrı 100.000,00 TL + 20.000,00 TL KDV = 120.000,00 TL öder.</p>
<p><strong>Kiralama:</strong> Aylık kirası 25.000 TL olan konutta azami hizmet bedeli <strong>25.000,00 TL</strong>, KDV 5.000,00 TL, toplam 30.000,00 TL\'dir; eşit paylaşımda taraf başına 12.500,00 TL + 2.500,00 TL KDV.</p>
<p><strong>Düşük oran:</strong> 3.250.000 TL\'lik satışta %2 anlaşılır ve bedeli yalnız alıcı öderse hizmet bedeli 65.000,00 TL, KDV 13.000,00 TL, alıcının ödeyeceği toplam 78.000,00 TL olur. 2.000.000 TL\'lik satışta %5 istenirse bedel yasal sınır olan 80.000,00 TL\'ye çekilir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>%4 sınırını her iki taraf için ayrı ayrı uygulamak; sınır işlemin toplam hizmet bedelidir.</li>
<li>Sınırı KDV dahil bedel üzerinden hesaplamak; hem bedel hem sınır KDV hariçtir, KDV hizmet bedelinin üzerine eklenir.</li>
<li>İşyeri kirasında KDV dahil kirayı esas almak; 40.000 TL + KDV kirada sınır 40.000 TL\'dir.</li>
<li>Satışla birlikte verilen ek hizmetler (ekspertiz, tapu takibi) için ayrıca bedel istemek; yönetmelik tek hizmet bedeli öngörür.</li>
<li>Komisyonu tapu harcıyla karıştırmak; tapu harcı ayrı bir yükümlülüktür.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li>Taşınmaz Ticareti Hakkında Yönetmelik (<a href="https://www.resmigazete.gov.tr/eskiler/2018/06/20180605.htm">RG 05.06.2018, sayı 30442</a>) md. 20 "Hizmet bedeli" (madde 14.10.2020 tarihli ve 31274 sayılı RG\'de yayımlanan değişiklik yönetmeliğiyle yeniden düzenlenmiştir)</li>
<li>Yönetmeliğin son değişiklikleri (<a href="https://www.resmigazete.gov.tr/eskiler/2026/04/20260429.htm">RG 29.04.2026/33238</a> ve 01.10.2026/33387) güvenli ödeme sistemiyle ilgilidir; hizmet bedeli maddesini değiştirmemiştir.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 1 ve 28 (aracılık hizmetinde genel oran)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Yönetmelik yetki belgeli işletmelere uygulanır; güvenli ödeme sistemi kullanım bedeli ve emlakçının gelir vergisi hesaba katılmaz. Son kontrol: 15.12.2026.</p>

<h2>Alım satım ve kirada öbür masraflar</h2>
<ul>
<li><a href="/araclar/tapu-harci-hesaplama">Tapu harcı hesaplama</a></li>
<li><a href="/araclar/kira-artis-orani-hesaplama">Kira artış oranı hesaplama</a></li>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
<li><a href="/araclar/deger-artis-kazanci-hesaplama">Değer artış kazancı vergisi hesaplama</a> (konut satışında vergi)</li>
<li><a href="/araclar/degerli-konut-vergisi-hesaplama">Değerli konut vergisi hesaplama</a></li>
<li><a href="/araclar/kira-stopaji-hesaplama">Kira stopajı hesaplama</a></li>
</ul>',
    'sirket-kurulus-masrafi-hesaplama' => '<h2>Şirket kuruluş masrafı nasıl hesaplanır?</h2>
<p>Ticaret siciline yapılan her tescilde ödenen tutar üç parçadan oluşur. Birincisi <strong>ticaret sicili harçlarıdır</strong>: 492 sayılı Harçlar Kanunu\'na ekli (1) sayılı tarifenin C bölümünde yer alır, tutarları her yıl Harçlar Kanunu Genel Tebliği ile ilan edilir ve tüm Türkiye\'de aynıdır. İkincisi <strong>Türkiye Ticaret Sicili Gazetesi (TTSG) ilan ücretidir</strong>: ilanın kelime sayısıyla birim fiyatın çarpımıdır. Üçüncüsü <strong>odanın hizmet ücretleridir</strong>: kuruluş tasdik, defter tasdik, ilan gideri gibi kalemler her odanın kendi tarifesine göre değişir. Limited ve anonim şirket kuruluşunda ve sermaye artırımında bunlara sermayenin on binde dördü olan <strong>Rekabet Kurumu payı</strong> eklenir.</p>
<p>Anonim, limited şirket ve kooperatiflerin kuruluşu, sermaye artırımı ve pay devri işlemleri Harçlar Kanunu md. 123/2 uyarınca harçtan müstesnadır. Bu yüzden 50.000 TL sermayeli bir limited şirketin kuruluşunda tescil harcı ödenmez; masrafın büyük kısmı ilan ve oda ücretleridir. Şahıs işletmesi, kollektif ve adi komandit şirket ise kuruluş harcını öder.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap (2026)</th></tr></thead>
<tbody>
<tr><td>Tescil harcı (kuruluş, şube, merkez nakli)</td><td>Gerçek kişi ve kooperatif 5.466,10 TL; kollektif ve komandit 15.688,40 TL; limited ve anonim 35.354,50 TL (kuruluşta limited, anonim ve kooperatif istisna)</td></tr>
<tr><td>Değişiklik ve temsilci harcı</td><td>2.707,50 / 3.881,60 / 8.598,80 TL; temsilci harcı kişi başına</td></tr>
<tr><td>Kayıt silme (terkin) harcı</td><td>1.053,00 / 1.526,20 / 2.707,50 TL</td></tr>
<tr><td>Sicil tasdiknamesi</td><td>895,80 TL (kuruluş, şube açılışı, merkez nakli)</td></tr>
<tr><td>TTSG ilanı</td><td>kelime sayısı × birim fiyat; şirket kuruluşu 2,48 TL, diğer şirket ilanları 5,53 TL, kooperatif kuruluşu 1,78 TL, diğer kooperatif ilanları 2,85 TL; gerçek kişi ticarete başlama 708 TL maktu</td></tr>
<tr><td>Rekabet Kurumu payı</td><td>sermaye (artırımda artan kısım) × 4 / 10.000</td></tr>
<tr><td>Oda ücretleri (İstanbul)</td><td>kuruluş tasdik 2.160 TL + defter tasdik 2.760 TL (limited, anonim, kooperatif kuruluşu); sermaye artırımı ve pay devri 3.440 TL; her işlemde ilan gideri 250 TL; huzurda imza beyannamesi kişi başı 1.720 TL</td></tr>
</tbody>
</table>
<p>Harç ve belge harcı tutarları Resmî Gazete\'de yayımlanan tebliğden alınmıştır. TTSG kelime ücretleri ve oda ücretleri İstanbul Ticaret Odası\'nın 2026 tablosuna dayanır; TTSG tarifesi ülke genelinde tek olsa da birim fiyatlar Gazete\'nin kendi tarifesinden ayrıca doğrulanamamıştır. Güncel tablonun tamamı <a href="/oranlar/ticaret-sicili-harclari">ticaret sicili harçları</a> sayfasındadır.</p>

<h2>Örnek hesaplama</h2>
<p><strong>İstanbul\'da limited şirket kuruluşu:</strong> 50.000 TL sermaye, 1.500 kelimelik kuruluş ilanı. Harç alınmaz. TTSG ilanı 1.500 × 2,48 = 3.720 TL, defter tasdik 2.760 TL, kuruluş tasdik 2.160 TL, ilan gideri 250 TL, Rekabet Kurumu payı 50.000 × 4 / 10.000 = 20 TL. Toplam <strong>8.910,00 TL</strong>; oda kayıt ücreti ayrıca ödenir.</p>
<p><strong>Şahıs işletmesinin ticaret siciline kaydı:</strong> tescil harcı 5.466,10 TL + sicil tasdiknamesi 895,80 TL + ticarete başlama ilanı 708 TL + ilan gideri 250 TL = <strong>7.319,90 TL</strong>.</p>
<p><strong>Limited şirket şube açılışı:</strong> bir şube müdürü, 300 kelimelik ilan. Şube tescil harcı 35.354,50 TL + temsilci harcı 8.598,80 TL + tasdikname 895,80 TL + ilan 300 × 5,53 = 1.659 TL + ilan gideri 250 TL = <strong>46.758,10 TL</strong>.</p>
<p><strong>Limited şirketin kapanışı (terkin):</strong> 150 kelimelik ilanla terkin harcı 2.707,50 TL + ilan 829,50 TL + ilan gideri 250 TL = <strong>3.787,00 TL</strong>.</p>

<h2>Oda kayıt ücreti</h2>
<p>Şirket kuruluşta bağlı olduğu ticaret veya sanayi odasına kaydolur ve kayıt ücreti öder. Kayıt ücreti, 5174 sayılı Kanun md. 24/2 gereği brüt asgari ücretin %10\'undan az, yarısından fazla olamaz; 2026\'da 3.303 TL ile 16.515 TL arasıdır. Tutarı oda, işletmenin sermayesine göre belirlediği dereceye göre hesaplar. Bu tutar odaya göre değiştiği için araçta isteğe bağlı bir alandır.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Sermayeyi kuruluş masrafı saymak: esas sermaye masraf değildir, limited şirkette tescilden itibaren 24 ay içinde ödenir.</li>
<li>Limited şirket kuruluşunda 35.354,50 TL harç ödeneceğini varsaymak: kuruluş harçtan müstesnadır; bu tutar şube açılışında ve merkez naklinde ödenir.</li>
<li>Temsilci harcını tek seferlik sanmak: harç tescil edilen her temsilci için ayrı alınır.</li>
<li>Kuruluş ilanına diğer ilanların birim fiyatını uygulamak: şirket kuruluş ilanının kelime ücreti daha düşüktür.</li>
<li>Başka bir ildeki odanın ücretini İstanbul tutarlarıyla aynı sanmak: oda hizmet ücretleri her odada farklıdır.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 123/2 ve (1) sayılı tarife C (ticaret sicili harçları); Harçlar Kanunu Genel Tebliği Seri No 98 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">RG 31.12.2025, sayı 33124, 5. mükerrer</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5174&amp;MevzuatTur=1&amp;MevzuatTertip=5">5174 sayılı Kanun</a> md. 10 (terk ilanı ücretsiz), md. 24/2 (kayıt ücreti), md. 26 (oda hizmet ücretleri), md. 71 (TTSG ilan tarifesi)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4054&amp;MevzuatTur=1&amp;MevzuatTertip=5">4054 sayılı Rekabetin Korunması Hakkında Kanun</a> md. 39/1-c ve Rekabet Kurumu Tebliği No 2017/4 md. 5 (<a href="https://www.resmigazete.gov.tr/eskiler/2017/03/20170331.htm">RG 31.03.2017, sayı 30024</a>) (Rekabet Kurumu payı)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo IV-16 (anonim, eshamlı komandit ve limited şirketin kuruluş, pay devri, sermaye artırımı kâğıtları istisnası; diğer türlerde damga vergisi bu araçta hesaplanmaz)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 40, 64, 575, 580, 586–587, 598; 7887 sayılı Cumhurbaşkanı Kararı (asgari sermaye)</li>
<li>İstanbul Ticaret Odası, 2026 Yılı Ticaret Sicili Harçları – TTSG İlan Ücretleri – Hizmet Bedelleri tablosu</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Sonuç tahminidir; kesin tutarı başvuru sırasında sicil müdürlüğü belirler. TTSG kelime ücretleri ve oda ücretleri İstanbul Ticaret Odası 2026 tablosuna dayanır. 2027 harç tutarları ve oda tarifeleri henüz yayımlanmamıştır; Aralık sonu ile Ocak 2027\'de yeniden belirlenecektir. Son kontrol: 02.12.2026.</p>

<h2>İlgili sayfalar</h2>
<ul>
<li><a href="/rehber/limited-sirket-nasil-kurulur">Limited şirket nasıl kurulur?</a></li>
<li><a href="/rehber/sahis-sirketi-nasil-kurulur">Şahıs şirketi nasıl kurulur?</a></li>
<li><a href="/araclar/sermaye-artirimi-hesaplama">Sermaye artırımı masrafı hesaplama</a></li>
<li><a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a> ("Beyanname ve işlem ücretleri" kipinde şirket kuruluşu ücreti)</li>
<li><a href="/araclar/ymm-tasdik-ucreti-hesaplama">YMM tasdik ücreti hesaplama</a></li>
<li><a href="/araclar/noter-ucreti-hesaplama">Noter ücreti hesaplama</a> (vekâletname, pay devri onayı)</li>
<li><a href="/araclar/sahis-limited-karsilastirma">Şahıs mı limited mi? Vergi yükü karşılaştırma</a></li>
<li><a href="/oranlar/ticaret-sicili-harclari">Ticaret sicili harçları 2026 tablosu</a></li>
</ul>',
    'sermaye-artirimi-hesaplama' => '<h2>Sermaye artırımı masrafı nasıl hesaplanır?</h2>
<p>Limited ve anonim şirketlerde sermaye artırımının kanundan doğan tek oransal maliyeti <strong>Rekabet Kurumu payıdır</strong>: 4054 sayılı Kanun\'un 39. maddesine göre sermaye artırımında artan kısmın on binde dördü Rekabet Kurumu hesabına yatırılır. Sermaye artırımına ilişkin ticaret sicil işlemleri Harçlar Kanunu md. 123\'teki istisna nedeniyle harçtan, artırımla ilgili kâğıtlar Damga Vergisi Kanunu\'na ekli (2) sayılı tablonun IV-16 fıkrası nedeniyle damga vergisinden müstesnadır.</p>
<p>Bunların dışında kalan ticaret odası ve sicil ücretleri, Türkiye Ticaret Sicili Gazetesi ilan bedeli ve noter ücretleri odaya, ilanın uzunluğuna ve işlemin şekline göre değişir. Araç bu kalemleri tahmin etmez; makbuz ya da tarifeden girdiğiniz tutarları toplama ekler.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Artırılan sermaye</td><td>yeni sermaye − mevcut sermaye</td></tr>
<tr><td>Rekabet Kurumu payı</td><td>artırılan sermaye × 4 / 10.000</td></tr>
<tr><td>Ticaret sicil harcı, damga vergisi</td><td>0 (istisna)</td></tr>
<tr><td>Toplam masraf</td><td>Rekabet payı + oda + ilan + noter + diğer ücretler</td></tr>
<tr><td>Anonim şirkette tescil öncesi ödeme</td><td>nakdi kısım × %25</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Asgari sermayeye yükseltme:</strong> Sermayesi 10.000 TL olan bir limited şirket sermayesini 50.000 TL\'ye nakden artırırsa artan kısım 40.000 TL, Rekabet Kurumu payı 40.000 × 4 / 10.000 = <strong>16,00 TL</strong> olur. Harç ve damga vergisi doğmaz; artırılan sermaye tescilden itibaren 24 ay içinde ödenebilir.</p>
<p><strong>Anonim şirket:</strong> 250.000 TL sermayeli anonim şirket sermayesini 1.000.000 TL\'ye nakden artırırsa artan kısım 750.000 TL, Rekabet Kurumu payı <strong>300,00 TL</strong>; nakden taahhüt edilen payların en az %25\'i olan <strong>187.500,00 TL</strong> tescilden önce ödenir.</p>
<p><strong>İç kaynaktan artırım:</strong> 100.000 TL sermayeli limited şirket enflasyon düzeltmesi farklarıyla sermayesini 600.000 TL\'ye çıkarırsa artan kısım 500.000 TL, Rekabet Kurumu payı 200,00 TL\'dir; kâr payı stopajı doğmaz.</p>

<h2>Asgari sermaye ve son tarih</h2>
<p>7887 sayılı Cumhurbaşkanı Kararı ile asgari sermaye limited şirketlerde 50.000 TL, anonim şirketlerde 250.000 TL (kayıtlı sermaye sistemindeki halka açık olmayan anonim şirketlerde başlangıç sermayesi 500.000 TL) olarak belirlenmiştir. Sermayesi bu tutarların altında kalan eski şirketlerin sermayelerini 31.12.2027\'ye kadar asgari tutara yükseltmesi gerekir (RG 17.10.2026 tarihli tebliğ). Yeni sermaye asgari tutarın altında kalırsa araç uyarır.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Rekabet payını yeni sermayenin tamamı üzerinden hesaplamak; artırımda yalnız artan kısım esas alınır.</li>
<li>Sermaye artırımında ticaret sicil harcı ve damga vergisi ödeneceğini varsaymak; ikisi de kanunla istisnadır.</li>
<li>Anonim şirkette tescil öncesi %25 ödeme şartını limited şirkete uygulamak.</li>
<li>İç kaynaktan (bedelsiz) artırımı kâr dağıtımı sanıp stopaj hesaplamak.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4054&amp;MevzuatTur=1&amp;MevzuatTertip=5">4054 sayılı Rekabetin Korunması Hakkında Kanun</a> md. 39/1-c (5234 sayılı Kanun ile; <a href="https://www.resmigazete.gov.tr/eskiler/2004/09/20040921.htm">RG 21.09.2004</a>); Rekabet Kurumu Tebliğ No: 2017/4 md. 4/1-d (<a href="https://www.resmigazete.gov.tr/eskiler/2017/03/20170331.htm">RG 31.03.2017</a>; ayni sermaye ve her türlü iç kaynağın sermayeye eklenmesiyle yapılan artırım dahil)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 123 son fıkra (5035 sayılı Kanun ile; <a href="https://www.resmigazete.gov.tr/eskiler/2004/01/20040102.htm">RG 02.01.2004</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo IV-16</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 332, 344, 459/3, 580, 585; 7887 sayılı Cumhurbaşkanı Kararı (asgari sermaye)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 94/6-b (iç kaynaktan artırım kâr dağıtımı sayılmaz); 5520 sayılı KVK md. 10/1-ı (nakdi sermaye artırımı indirimi)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Son kontrol: 15.12.2026.</p>

<h2>İlgili sayfalar</h2>
<ul>
<li><a href="/rehber/limited-sirket-nasil-kurulur">Limited şirket nasıl kurulur?</a> (kuruluş masrafları ve asgari sermaye)</li>
<li><a href="/araclar/kar-dagitimi-hesaplama">Kâr dağıtımı ve temettü stopajı hesaplama</a></li>
<li><a href="/araclar/kurumlar-vergisi-hesaplama">Kurumlar vergisi hesaplama</a></li>
<li><a href="/araclar/noter-ucreti-hesaplama">Noter ücreti hesaplama</a></li>
<li><a href="/araclar/sahis-limited-karsilastirma">Şahıs mı limited mi? Vergi yükü karşılaştırma</a></li>
</ul>',
    'desi-hesaplama' => '<h2>Desi nedir?</h2>
<p>Desi, bir gönderinin kapladığı hacmi ağırlık birimine çeviren ticari bir ölçüdür. Hafif ama büyük bir koli araçta ağır ama küçük bir paket kadar yer kapladığı için kargo şirketleri ücreti yalnız teraziye göre değil, hacme göre de hesaplar. Uluslararası taşımada aynı kavram <strong>hacimsel ağırlık</strong> (boyutsal ağırlık) adıyla kilogram cinsinden kullanılır.</p>
<p><strong>Önemli:</strong> Türkiye\'de desi hesabını düzenleyen bir kanun, yönetmelik ya da resmî standart yoktur. Bölen ve yuvarlama kuralı kargo şirketinin tarifesine ve sizinle yaptığı sözleşmeye göre değişir. Bu araç yaygın uygulamayı hesaplar; kesin tutar için kargo faturanızdaki ya da anlaşmanızdaki değer esastır.</p>

<h2>Desi nasıl hesaplanır?</h2>
<ol>
<li>Kolinin en, boy ve yüksekliği santimetre olarak ölçülür ve çarpılır: hacim (cm³).</li>
<li>Hacim, kargo firmasının bölenine bölünür. Yurt içinde sık kullanılan bölen <strong>3000</strong>\'dir; firmanızın tarifesini kontrol edin. Uluslararası ekspres gönderilerde genellikle 5000, hava kargoda IATA kuralı gereği 6000 kullanılır ve sonuç kilogram (hacimsel ağırlık) olarak ifade edilir.</li>
<li>Çıkan değer firmanın kuralına göre yuvarlanır. Yurt içi firmalarda yukarı tam sayıya yuvarlama yaygındır (1,2 desi → 2 desi); bazıları 0,5\'lik basamak kullanır. Hava kargoda IATA kuralı ölçüleri en yakın tam santimetreye, sonucu bir üst 0,5 kg\'a yuvarlar; araç "Hava kargo (IATA)" seçeneğinde bu kuralı kendiliğinden uygular.</li>
<li>Birden çok koli varsa yuvarlama koli başına yapılır ve koli desileri toplanır.</li>
<li>Toplam desi ile toplam gerçek ağırlık (kg) karşılaştırılır; ücret <strong>hangisi büyükse</strong> onun üzerinden hesaplanır.</li>
</ol>

<h2>Formül</h2>
<table>
<thead><tr><th>Sonuç</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Hacim</td><td>En × Boy × Yükseklik (cm³)</td></tr>
<tr><td>Desi (koli başı)</td><td>Hacim ÷ Bölen, sonra yuvarlama</td></tr>
<tr><td>Toplam desi</td><td>Koli başı desi × Koli adedi</td></tr>
<tr><td>Ücrete esas değer</td><td>En büyük (toplam desi; toplam gerçek ağırlık)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Tek koli:</strong> 40 × 30 × 20 cm ölçülerinde, 5 kg ağırlığında bir koli için hacim 24.000 cm³\'tür. 24.000 ÷ 3000 = <strong>8 desi</strong>. Desi (8) gerçek ağırlıktan (5 kg) büyük olduğu için ücret 8 desi üzerinden hesaplanır.</p>
<p><strong>Ağır koli:</strong> 60 × 40 × 40 cm, 35 kg: hacim 96.000 cm³, desi 96.000 ÷ 3000 = 32. Gerçek ağırlık 35 kg desiden büyük olduğu için ücrete esas değer <strong>35</strong>\'tir.</p>
<p><strong>Yuvarlama:</strong> 25 × 18 × 12 cm koli için 5.400 ÷ 3000 = 1,8 desi bulunur; yukarı tam sayıya yuvarlayan firmada <strong>2 desi</strong> faturalanır.</p>
<p><strong>Çok koli:</strong> 30 × 20 × 15 cm ölçülerinde 3 koli: koli başı 9.000 ÷ 3000 = 3 desi, toplam <strong>9 desi</strong>.</p>
<p><strong>Uluslararası gönderi:</strong> 40 × 30 × 20 cm koli 5000 bölenle 24.000 ÷ 5000 = <strong>4,8 kg</strong> hacimsel ağırlık eder (yuvarlamasız).</p>
<p><strong>Hava kargo (IATA):</strong> 40 × 30 × 21 cm koli için 25.200 ÷ 6000 = 4,2 bulunur; IATA kuralı bir üst 0,5 kg\'a yuvarladığı için hacimsel ağırlık <strong>4,5 kg</strong>\'dır. Yukarı tam sayıya yuvarlansaydı 5 çıkardı.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Ölçüyü ürüne göre almak:</strong> desi ürünün değil, ambalajlı kolinin dış ölçüsüyle hesaplanır. Köpük, karton payı ve şişkinlik ölçüyü büyütür.</li>
<li><strong>Yuvarlamayı toplamda yapmak:</strong> firmalar genellikle her koliyi ayrı yuvarlar; kolilerin hacmini toplayıp tek seferde bölmek daha düşük sonuç verebilir.</li>
<li><strong>Yanlış bölen:</strong> yurt içi tarifeyle uluslararası tarife aynı böleni kullanmaz. Pazaryeri anlaşmalı kargolarında da kendi desi tabloları uygulanır.</li>
<li><strong>Yalnız ağırlığa bakmak:</strong> hafif ama hacimli ürünlerde (yastık, oyuncak, ambalaj malzemesi) ücreti desi belirler.</li>
</ul>

<h2>Dayanak ve uyarı</h2>
<p>Desi hesabı kanunla belirlenmiş bir hesap değildir; kargo şirketlerinin tarifelerinde ve hizmet sözleşmelerinde yer alan ticari bir uygulamadır. Posta mevzuatı ücretleri ve hizmet kalitesini düzenler, hacimsel ağırlık formülünü belirlemez. Araçtaki yaygın bölenler kargo firmalarının yayımladığı tarifelere göre güncellenir; firmanız farklı bir bölen kullanıyorsa "Özel bölen" seçeneğiyle kendi değerinizi girin. Hesaplama bilgilendirme amaçlıdır.</p>
<h3>Bölen ve yuvarlama neden sizin seçiminiz?</h3>
<p>Türkiye\'de desi bölenini ya da yuvarlamasını belirleyen bir kanun, yönetmelik veya resmî standart yoktur; bölen ve yuvarlama taşıyıcıya ve tarifeye göre değişir. Bu yüzden araçta ikisini de siz seçersiniz. Varsayılan bölen (3000) ve yukarı tam sayıya yuvarlama yurt içi uygulamada sık görülür; firmanızın tarifesiyle karşılaştırın. PTT\'nin kargo ücret tarifesi ücreti 0,5, 1, 2 … 30 "kg/desi" basamaklarıyla verir; yani ağırlık ile desi aynı ölçekte karşılaştırılır, ancak tarife bölen belirtmez (<a href="https://medya.barobirlik.org.tr/BaroWebSite/uploads/15/SMS%2F009977%20ptt%20tarife%2FPosta_ve_Telgraf_Ucret_Tarifesi.pdf" rel="noopener">PTT Posta ve Telgraf Ücret Tarifesi, 2025</a>). Kaynağı belli olan tek kural hava kargoya ilişkindir: IATA TACT Rules 3.9.4\'e göre hacimsel ağırlık 6000 cm³/kg ile bulunur, ölçüler en yakın tam santimetreye yuvarlanır ve sonuç bir üst 0,5 kg\'a tamamlanır (<a href="https://asean.org/wp-content/uploads/2023/02/Air-Freight-C5.-Calculation-of-Air-Freight-PPT-Trainer-V2.pdf" rel="noopener">ASEAN Sekreteryası hava kargo eğitim belgesi</a>). Araç "Hava kargo (IATA)" seçeneğinde bu kuralı uygular. Son kontrol: 02.12.2026.</p>
<p>Kargo maliyetini satış kârınıza yansıtmak için <a href="/araclar/pazaryeri-kar-hesaplama">pazaryeri kâr hesaplama</a>, yurt dışından gelen gönderilerin vergileri için <a href="/araclar/gumruk-vergisi-hesaplama">gümrük vergisi hesaplama</a>, fiyatlamada kâr oranı için <a href="/araclar/kar-marji-hesaplama">kâr marjı hesaplama</a> araçlarına bakabilirsiniz.</p>',
    'ymm-tasdik-ucreti-hesaplama' => '<h2>YMM asgari ücret tarifesi nedir?</h2>
<p>3568 sayılı Kanun\'un 46. maddesi uyarınca serbest muhasebeci mali müşavirler ve yeminli mali müşavirler (YMM) için her yıl bir asgari ücret tarifesi yayımlanır. 2026 tarifesi Hazine ve Maliye Bakanlığı (Gelir İdaresi Başkanlığı) tebliği olarak <strong>17.12.2025 tarihli ve 33110 sayılı Resmî Gazete</strong>\'de yayımlanmış, 01.01.2026\'da yürürlüğe girmiştir. YMM tasdik ücretleri tarifenin <strong>Ek-3</strong> bölümündedir.</p>
<p>Bu bir <strong>asgari ücret tarifesidir</strong>: taraflar işin niteliğine göre daha yüksek ücret kararlaştırabilir, ancak tarifenin notlarında sayılan indirimler dışında altına inilemez. Ek-3 Not 4\'e göre tarifedeki ücretler <strong>KDV dahildir</strong>; araç sonucu KDV dahil verir, KDV hariç tutarı ve KDV\'yi ayrıca gösterir.</p>

<h2>Tam tasdik ücreti nasıl hesaplanır?</h2>
<p>Yıllık gelir ve kurumlar vergisi beyannamesi tasdik ücreti, işletmenin önceki yıl gelir tablosundaki "C- Net Satışlar" tutarına artan oranlı dilimler uygulanarak bulunur (Ek-3 I-1, Not 3).</p>
<table>
<thead><tr><th>Net satış dilimi</th><th>Oran</th></tr></thead>
<tbody>
<tr><td>143.103.449 TL\'ye kadar</td><td>%0,2 (binde 2)</td></tr>
<tr><td>Sonraki 143.103.449 TL</td><td>%0,175</td></tr>
<tr><td>Sonraki 214.655.173 TL</td><td>%0,125</td></tr>
<tr><td>Sonraki 214.655.173 TL</td><td>%0,075</td></tr>
<tr><td>Sonraki 572.413.795 TL</td><td>%0,0375</td></tr>
<tr><td>Sonraki 3.005.172.426 TL</td><td>%0,002</td></tr>
<tr><td>4.293.103.466 TL\'yi aşan kısım</td><td>%0,0015</td></tr>
</tbody>
</table>
<ul>
<li>Bulunan ücret kurumlar vergisi mükelleflerinde <strong>186.036 TL</strong>\'den, gelir vergisi mükelleflerinde <strong>168.878 TL</strong>\'den az olamaz.</li>
<li>Gelir vergisi beyanname tasdiklerinde nispi ücrete %10 indirim uygulanır.</li>
<li>İnşaat ve sanayi işletmelerinde "bu rakamlar" %20 artırılır (yorum aşağıda).</li>
<li>Yıl içinde işe başlayanlarda ücret, ay kesirleri tam sayılarak kıst uygulanır (Not 11).</li>
</ul>

<h2>KDV iade tasdik ücreti nasıl hesaplanır?</h2>
<p>KDV ve ÖTV iade ve mahsup işlemlerinin tasdikinde ücret iade tutarına uygulanır (Ek-3 II-1): ilk 772.755 TL için %7, sonraki 1.522.608 TL için %5,5, sonraki 2.261.036 TL için %3,5, sonraki 3.068.136 TL için %1,5, sonraki 3.852.342 TL için %0,55, 11.476.897 TL\'yi aşan kısım için %0,25. Ücret <strong>17.005 TL</strong>\'den az olamaz. Yıllık denetleme ve tasdik sözleşmesi olmayan kuruluşlarda ücret %20 artırılır; rapor tanzimi gerektirmeyen iade taleplerinde ücretin %25\'i alınır. Aynı sözleşme ve raporda yer alan iadeler tek dönem sayılır (Not 5).</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Adım</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Ücrete esas tutar</td><td>Net satış ya da iade tutarı; Not 12-A kapsamındaki sektörlerde ve gayrifaal kurumlarda × %50</td></tr>
<tr><td>Nispi ücret</td><td>Σ dilim tutarı × dilim oranı; gelir vergisi tam tasdikinde × 0,90</td></tr>
<tr><td>Asgari ücret</td><td>KV 186.036 / GV 168.878 / KDV iadesi 17.005 TL; tam tasdikte inşaat-sanayi × 1,20</td></tr>
<tr><td>İndirimler (isteğe bağlı)</td><td>İl grubu indirimi nispi ve asgari ücrete; ardından (a) %20, (b) %35 ya da (c) %35 yalnız nispi ücrete</td></tr>
<tr><td>Tarife ücreti</td><td>max(indirimli nispi ücret; indirimli asgari ücret) — gayrifaal kurumda taban asgarinin %50\'si</td></tr>
<tr><td>KDV iadesine özgü</td><td>sözleşmesizlikte × 1,20; rapor tanzimi gerektirmeyen iadede × 0,25</td></tr>
<tr><td>Kıst (tam tasdik)</td><td>× faaliyet ay sayısı / 12</td></tr>
<tr><td>KDV hariç</td><td>ücret / 1,20; stopaj = KDV hariç × %20 (müşteri tevkifat yapıyorsa)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Tam tasdik, kurumlar vergisi mükellefi, net satış 500.000.000 TL:</strong> 143.103.449 × %0,2 = 286.206,90 TL; sonraki 143.103.449 × %0,175 = 250.431,04 TL; kalan 213.793.102 × %0,125 = 267.241,38 TL. Toplam <strong>803.879,31 TL</strong> (KDV dahil). Asgari 186.036 TL\'nin üzerinde olduğu için nispi ücret uygulanır.</p>
<p><strong>Tam tasdik, inşaat şirketi, net satış 60.000.000 TL:</strong> nispi ücret 60.000.000 × %0,2 = 120.000 TL; asgari 186.036 × 1,20 = 223.243,20 TL. Ücret <strong>223.243,20 TL</strong>.</p>
<p><strong>KDV iadesi 2.000.000 TL:</strong> 772.755 × %7 = 54.092,85 TL; 1.227.245 × %5,5 = 67.498,48 TL; toplam <strong>121.591,33 TL</strong>. Yıllık tasdik sözleşmesi yoksa × 1,20 = 145.909,60 TL; rapor tanzimi gerektirmeyen iadede 121.591,33 × %25 = 30.397,83 TL.</p>

<h2>Tarifenin yorum gerektiren cümleleri ve araçta uygulanan okuma</h2>
<ul>
<li><strong>İnşaat ve sanayi artırımı:</strong> Tarifede "Bu suretle hesaplanacak ücret, Kurumlar Vergisi mükellefleri için 186.036 TL\'den, Gelir Vergisi mükellefleri için 168.878 TL\'den az olamaz. İnşaat ve sanayi işletmelerinde bu rakamlar %20 arttırılarak uygulanır." denir. Araç metnin lafzını uygular: "bu rakamlar" hemen önceki cümlede sayılan iki asgari tutardır; artış asgariye uygulanır (223.243,20 / 202.653,60 TL), nispi ücret artırılmaz.</li>
<li><strong>KDV iadesinde sıra:</strong> Tarife önce "bu suretle hesaplanacak ücret 17.005 TL\'den az olamaz" der, sözleşmesizlik artışını ve %25\'i ise "bu tarifeye göre bulunacak ücret" üzerinden tanımlar. Araç önce dilimli ücreti ve asgariyi, sonra %20 artışı, en son %25\'i uygular. Bunun sonucu olarak rapor tanzimi gerektirmeyen iadede ücret 17.005 TL\'lik asgarinin altına inebilir: 100.000 TL\'lik iadede dilimli ücret 7.000 TL, asgari 17.005 TL, bunun %25\'i <strong>4.251,25 TL</strong>\'dir. Not 12\'deki "indirimle bulunan ücret maktu ücretin altına inemez" kuralı "aksi belirtilmedikçe" diye başlar; %25 kuralı bu kayda giren özel hüküm olarak okunmuştur.</li>
<li><strong>Dilim eşiklerindeki küçük farklar:</strong> Tarifede dilim genişlikleri toplamı ile "… TL\'yi aşan kısım" eşiği tam tasdikte 1 TL (4.293.103.465 / 4.293.103.466), KDV iadesinde 20 TL (11.476.877 / 11.476.897) farklıdır. Araç tarifenin yazılı eşiğini esas alır: son dilimden önceki oran yazılı eşiğe kadar uygulanır. Ücrete etkisi 1 TL\'nin altındadır.</li>
<li><strong>İndirimlerin birlikte uygulanması:</strong> Not 12-B\'deki il grubu indirimi asgari maktu ücretler dahil tüm ücrete, (a)/(b)/(c) indirimleri yalnız nispi ücrete uygulanır; sonuç Not 12\'deki tabanın altına inmez.</li>
</ul>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Cari yılın satışlarını kullanmak: tam tasdikte matrah <strong>önceki yılın</strong> net satışlarıdır. Bankalar, sigorta ve aracı kurumlar gibi finans kurumlarında Not 3\'teki özel tanım, yıllara yaygın inşaatta yıl içinde tahakkuk eden hakedişler esas alınır.</li>
<li>Tutarlara ayrıca KDV eklemek: tarifedeki ücretler KDV dahildir.</li>
<li>Not 12-B il grubu indirimini Ankara, İstanbul ve İzmir\'de uygulamak ya da (b) indirimini gelir ve kurumlar vergisi beyanname tasdikine uygulamak.</li>
<li>SMMM defter tutma tarifesindeki il grubu ücretlerini YMM tasdik ücretiyle karıştırmak. SMMM ücretleri için <a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM Ücret Tarifesi Hesaplama</a> aracına bakın.</li>
</ul>

<h2>KDV ve stopaj</h2>
<p>Tasdik hizmeti serbest meslek faaliyetidir: ücret %20 KDV\'ye tabidir ve müşteri Gelir Vergisi Kanunu md. 94 kapsamında tevkifat yükümlüsüyse KDV hariç ücret üzerinden %20 stopaj keser. Makbuz dökümü için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">Serbest Meslek Makbuzu Hesaplama</a>, KDV ayrıştırması için <a href="/araclar/kdv-hesaplama">KDV Hesaplama</a> araçları kullanılabilir.</p>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3568&amp;MevzuatTur=1&amp;MevzuatTertip=5">3568 sayılı Serbest Muhasebeci Mali Müşavirlik ve Yeminli Mali Müşavirlik Kanunu</a> md. 46; Serbest Muhasebeci, Serbest Muhasebeci Mali Müşavir ve Yeminli Mali Müşavir Ücretlerinin Esasları Hakkında Yönetmelik (RG 02.01.1990/20390); 2026 Yılı Serbest Muhasebecilik, Serbest Muhasebeci Mali Müşavirlik ve Yeminli Mali Müşavirlik Asgari Ücret Tarifesi (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251217.htm">RG 17.12.2025/33110</a>), Ek-3 ve "Ücret tespitinde dikkate alınacak hususlar" notları. Tutarlar Resmî Gazete\'deki ek tablodan alınmıştır; son kontrol tarihi 02.12.2026.</p>
<p>Bu sayfa bilgilendirme amaçlıdır; tarifenin uygulanmasında Resmî Gazete\'deki metin ve meslek odalarının ücret soru belgesi esastır.</p>',
    'net-bugunku-deger-hesaplama' => '<h2>Net bugünkü değer ve iç verim oranı nedir?</h2>
<p>Bir yatırımın getirisi, bugün harcanan paraya karşılık ileride elde edilecek nakit akışlarından oluşur. Bugünkü 1 TL ile beş yıl sonraki 1 TL aynı değerde değildir; aradaki fark, paranın başka bir yerde değerlendirilseydi kazanacağı getiridir. <strong>Net bugünkü değer (NBD)</strong>, gelecekteki nakit akışlarını bu getiri oranıyla (iskonto oranı) bugüne indirger ve başlangıç yatırımını düşer. Sonuç pozitifse yatırım, beklenen getirinin üzerinde değer yaratır.</p>
<p><strong>İç verim oranı (İVO)</strong> ise NBD\'yi tam olarak sıfıra eşitleyen iskonto oranıdır; yatırımın kendi içsel getirisini gösterir. İVO, sermaye maliyetinden ya da beklenen getiriden yüksekse yatırım genellikle cazip kabul edilir. Bu araç ayrıca geri ödeme süresini, iskontolu geri ödeme süresini ve kârlılık endeksini hesaplar.</p>

<h2>Formül</h2>
<ul>
<li><code>NBD = Σ CF<sub>t</sub> ÷ (1 + r)<sup>t</sup> − I<sub>0</sub></code> (t = 1 … n; CF<sub>t</sub> t. dönem sonu nakit akışı, r dönem iskonto oranı, I<sub>0</sub> başlangıç yatırımı)</li>
<li><code>İVO: Σ CF<sub>t</sub> ÷ (1 + İVO)<sup>t</sup> − I<sub>0</sub> = 0</code> eşitliğini sağlayan oran</li>
<li><code>Kârlılık endeksi = gelecek akışların bugünkü değeri ÷ I<sub>0</sub></code></li>
<li><code>Geri ödeme süresi = kümülatif akışın sıfıra ulaştığı dönem</code> (son dönem içinde akışın eşit dağıldığı varsayımıyla kesirli)</li>
</ul>
<p>Excel karşılıkları: NBD için <code>=NPV(oran; 1. dönem:son dönem) − yatırım</code> (Türkçe Excel\'de <code>NBD</code>), İVO için <code>=IRR(−yatırım; akışlar)</code> (Türkçe Excel\'de <code>İÇ_VERİM_ORANI</code>). Excel\'in NPV işlevi ilk değeri de bir dönem iskonto eder; bu yüzden başlangıç yatırımı işlevin dışında düşülür.</p>
<p>İVO kapalı bir formülle bulunamaz; araç −%99 ile %10.000 arasındaki oranları tarar, NBD\'nin işaret değiştirdiği her aralığı ikiye bölme yöntemiyle daraltır, tarama sonuç vermezse Newton yöntemini dener. Aylık dönemde yıllık iskonto oranı aylık bileşik eşdeğerine çevrilir: <code>(1 + yıllık oran)<sup>1/12</sup> − 1</code>; bulunan aylık İVO da aynı yolla yıllığa çevrilerek gösterilir.</p>

<h2>Örnek hesaplama</h2>
<p>Bir işletme 40.000 TL\'lik bir makine almayı düşünüyor. Makinenin beş yıl boyunca yıl sonlarında sırasıyla 8.000, 9.200, 10.000, 12.000 ve 14.500 TL net nakit girişi sağlaması bekleniyor. İşletmenin beklediği getiri yıllık %8\'dir.</p>
<table>
<thead><tr><th>Yıl</th><th>Nakit akışı</th><th>İskonto çarpanı</th><th>Bugünkü değer</th><th>Kümülatif bugünkü değer</th></tr></thead>
<tbody>
<tr><td>0</td><td>−40.000,00</td><td>1,000000</td><td>−40.000,00</td><td>−40.000,00</td></tr>
<tr><td>1</td><td>8.000,00</td><td>0,925926</td><td>7.407,41</td><td>−32.592,59</td></tr>
<tr><td>2</td><td>9.200,00</td><td>0,857339</td><td>7.887,52</td><td>−24.705,08</td></tr>
<tr><td>3</td><td>10.000,00</td><td>0,793832</td><td>7.938,32</td><td>−16.766,75</td></tr>
<tr><td>4</td><td>12.000,00</td><td>0,735030</td><td>8.820,36</td><td>−7.946,39</td></tr>
<tr><td>5</td><td>14.500,00</td><td>0,680583</td><td>9.868,46</td><td>1.922,06</td></tr>
</tbody>
</table>
<ul>
<li><strong>NBD:</strong> 41.922,06 − 40.000 = <strong>1.922,06 TL</strong>. Pozitif olduğu için yatırım %8\'lik getirinin üzerinde değer yaratıyor.</li>
<li><strong>İVO:</strong> yaklaşık <strong>%9,63</strong>; beklenen %8\'den yüksek.</li>
<li><strong>Kârlılık endeksi:</strong> 41.922,06 ÷ 40.000 = <strong>1,0481</strong>.</li>
<li><strong>Geri ödeme süresi:</strong> dördüncü yıl sonunda kümülatif akış −800 TL\'dir; 800 ÷ 14.500 = 0,06 yıl eklenerek <strong>4,06 yıl</strong>.</li>
<li><strong>İskontolu geri ödeme süresi:</strong> 4 + 7.946,39 ÷ 9.868,46 = <strong>4,81 yıl</strong>.</li>
</ul>
<p>Aynı projede altıncı yıl 9.000 TL\'lik bir yenileme gideri (−9.000) eklenirse NBD −3.749,47 TL\'ye düşer ve yatırım %8 getiri beklentisini karşılamaz hâle gelir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li><strong>Birden fazla İVO:</strong> Nakit akışlarının işareti birden fazla kez değişiyorsa (ör. yatırım, gelirler, sonra büyük bir söküm ya da yenileme gideri) NBD\'yi sıfırlayan birden çok oran olabilir. Örneğin −100, +230, −132 akışlarının hem %10 hem %20 İVO\'su vardır. Bu durumda araç bulduğu tüm oranları gösterir ve uyarı verir; karar NBD\'ye göre verilmelidir.</li>
<li><strong>Çözümsüz durum:</strong> Bazı akışlarda NBD hiçbir oranda sıfır olmaz (ör. −100, +300, −250). Tüm akışlar aynı işaretteyse de İVO tanımsızdır.</li>
<li>Nakit akışları kâr değil, nakittir: amortisman gibi nakit çıkışı olmayan giderleri eklemeyin, vergi ödemelerini ve işletme sermayesi değişimlerini akışa katın. Tutarları KDV hariç girin.</li>
<li>İskonto oranı akışlarla tutarlı olmalıdır: akışlar enflasyon dahil (nominal) tahmin edildiyse nominal oran, sabit fiyatlarla tahmin edildiyse reel oran kullanılır.</li>
<li>Farklı büyüklükteki projeleri karşılaştırırken İVO yanıltıcı olabilir; daha yüksek NBD, işletmeye daha fazla değer katan seçenektir. Kârlılık endeksi sınırlı bütçede projeleri sıralamaya yardım eder.</li>
<li>Geri ödeme süresi riskin ve likiditenin kaba bir göstergesidir; geri ödeme sonrasındaki akışları dikkate almaz.</li>
</ul>
<p>Vadeli bir alacağın bugünkü değerini bulmak için <a href="/araclar/iskonto-hesaplama">iskonto hesaplama</a>, satış hedefini belirlemek için <a href="/araclar/basabas-noktasi-hesaplama">başabaş noktası hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Dayanak</h2>
<p>NBD ve İVO, yatırım projelerinin değerlendirilmesinde kullanılan finansal yönetim yöntemleridir; yasal bir oran veya parametre içermez. Sonuçlar girilen tahminlere dayanır ve yatırım tavsiyesi niteliği taşımaz.</p>',
    'smmm-ucret-tarifesi-hesaplama' => '<h2>SMMM asgari ücret tarifesi nedir?</h2>
<p>3568 sayılı Serbest Muhasebeci Mali Müşavirlik ve Yeminli Mali Müşavirlik Kanunu\'nun 46. maddesi, meslek mensuplarının hizmet karşılığı alacakları ücretin asgari sınırlarının her yıl tarifeyle belirlenmesini öngörür. 2026 yılı tarifesi 17.12.2025 tarihli ve 33110 sayılı Resmî Gazete\'de yayımlanmış ve 01.01.2026\'da yürürlüğe girmiştir. Tarifenin Ek-2 Not 1 hükmüne göre serbest muhasebecilik tarifesindeki ücretler ve notlar, gruplar itibarıyla serbest muhasebeci mali müşavirler için de geçerlidir; bu yüzden defter tutma ücretleri Ek-1-A Tablo I\'den alınır.</p>
<p>Tarife <strong>asgari</strong> ücreti gösterir: taraflar işin niteliğine göre daha yüksek bir ücret kararlaştırabilir, ancak notlarda sayılan indirimler dışında tarifenin altına inilemez. Tarifedeki ücretler <strong>aylık ve KDV dahildir</strong> (Ek-1-C Not 2).</p>

<h2>Ücret nasıl belirlenir?</h2>
<ol>
<li><strong>İl grubu:</strong> İller dört gruba ayrılır. 1. grupta İstanbul, Ankara, İzmir, Bursa, Antalya, Kocaeli gibi 18 il; 4. grupta Ardahan, Iğdır, Hakkari gibi 12 il yer alır. Müşteri ile meslek mensubu farklı gruplardaysa işletmenin bulunduğu ilin ücreti uygulanır.</li>
<li><strong>Mükellef türü:</strong> İşletme defteri (faaliyet koluna göre), serbest meslek kazanç defteri, bilanço esası (şahıs ve şahıs şirketleri, limited, anonim, kooperatifler, dernek ve vakıflar) ve basit usul (defter-beyan sistemi) için ayrı satırlar vardır.</li>
<li><strong>İşçi sayısı:</strong> İşçisiz, 1–3, 4–9, 10–49 ve 50\'den fazla işçi için ayrı sütunlar bulunur. Basit usulde yalnızca işçili ve işçisiz ayrımı yapılır. Apartman ve site yönetiminde işçi sayısı, apartman ve sitelerde çalışan tüm görevlilerin sayısıdır (Ek-1-C Not 8): kapıcı, bahçıvan, temizlik ve güvenlik görevlisi birlikte sayılır.</li>
<li><strong>İlaveler ve indirimler:</strong> Ek-1-C Not 3 ve Not 4\'teki oranlar uygulanır.</li>
</ol>

<h2>Örnek hesaplama</h2>
<p>İstanbul\'da faaliyet gösteren, 2 işçi çalıştıran ve hizmet işiyle uğraşan bir limited şirketin aylık asgari defter tutma ücreti 1. grup, "limited — hizmet", 1–3 işçi sütunundan <strong>3.864 TL</strong>\'dir (KDV dahil). Bu tutar serbest meslek makbuzunda şöyle ayrışır:</p>
<ul>
<li>KDV hariç brüt ücret = 3.864 / 1,20 = <strong>3.220,00 TL</strong></li>
<li>KDV (%20) = 644,00 TL</li>
<li>Gelir vergisi stopajı (%20, şirket tarafından kesilir) = 3.220 × 0,20 = 644,00 TL</li>
<li>Meslek mensubuna ödenecek tutar = 3.864 − 644 = <strong>3.220,00 TL</strong>; yıllık asgari defter tutma ücreti (KDV dahil) 3.864 × 12 = 46.368 TL</li>
</ul>
<p>Aynı şirketin dış ticaret işlemi (Not 3.5, %10) ve merkez dışında bir şubesi (Not 3.1, %20) varsa ilaveler toplamı %30 olur: 3.864 × 1,30 = <strong>5.023,20 TL</strong>. Bu tutarın KDV hariç karşılığı 4.186 TL, KDV\'si ve stopajı 837,20\'şer TL\'dir.</p>
<p>Basit usulde işçisiz bir esnafın 1. gruptaki aylık ücreti 313 TL, 2–4. gruplarda 229 TL\'dir. Erzurum\'da (3. grup) işçisiz alım-satım işiyle uğraşan ve 2026\'da ilk kez gerçek usule geçen bir işletme defteri mükellefi için tarife ücreti 887 TL, Not 4.4 indirimiyle <strong>443,50 TL</strong>\'dir.</p>
<p>Kooperatif ücretleri 50 üyeye kadar geçerlidir. İstanbul\'da işçisiz, 120 üyeli bir üretim-satış ve yapı kooperatifinde (ihale usulü) aşan üye sayısı 70\'tir; 70 / 50 = 1,4 kesri tama yürütülerek 2 dilim, yani %20 ilave uygulanır: 4.436 × 1,20 = <strong>5.323,20 TL</strong>.</p>

<h2>İlaveler ve indirimler</h2>
<table>
<thead><tr><th>Not</th><th>Durum</th><th>Etki</th></tr></thead>
<tbody>
<tr><td>3.1</td><td>Merkez dışındaki her şube (inşaat firmalarında her şantiye)</td><td>+%20, toplam en fazla %60</td></tr>
<tr><td>3.2</td><td>Çoklu KDV oranı uygulanan firma</td><td>+%10</td></tr>
<tr><td>3.4</td><td>50 üyeyi aşan kooperatifler</td><td>Aşan her 50 üye için +%10 (kesir tama)</td></tr>
<tr><td>3.3</td><td>Hizmetin müşterinin işyerinde yapılması</td><td>+%25</td></tr>
<tr><td>3.5</td><td>Dış ticaret işlemleri</td><td>+%10</td></tr>
<tr><td>3.6</td><td>1. grup illerde merkez nüfusu 1, 2, 3 ve 5 milyonu aşan illerde, işletme defteri (A-B) ve bilanço (A-B-C) satırları</td><td>+%5, %10, %20, %35</td></tr>
<tr><td>3.7</td><td>Enflasyon düzeltmesi yapılan işletmeler</td><td>+%25</td></tr>
<tr><td>3.8</td><td>Teknoloji geliştirme bölgesindeki işletmeler</td><td>+%10</td></tr>
<tr><td>4.2</td><td>Gayrifaal işletmeler</td><td>Tarifenin %40\'ı</td></tr>
<tr><td>4.3</td><td>Nüfusu 50.000\'in altındaki ilçeler</td><td>%25 eksik</td></tr>
<tr><td>4.4</td><td>2026\'da ilk kez gerçek usulde defter tutacak mükellefler ile 2026\'da 10380 sayılı Cumhurbaşkanı Kararı uyarınca gerçek usule alınanlar (basit usul satırlarında uygulanmaz)</td><td>İlk iki yıl %50 indirim</td></tr>
<tr><td>4.5</td><td>Müşterinin engelli olması</td><td>İlk iki yıl %25 indirim</td></tr>
<tr><td>4.6</td><td>Şehir içi yolcu taşımacılığında hasılatın tamamı elektronik ücret toplama sistemiyle elde edilen, kazancı hasılat esasıyla belirlenen ve bilanço usulünde defter tutanlar</td><td>%25 indirim</td></tr>
</tbody>
</table>
<p>Tarife, birden fazla ilave veya indirimin birlikte nasıl uygulanacağını ayrıca düzenlememiştir. Araç ilave oranlarını toplayarak tarife ücretine ekler, indirimleri ise bulunan tutara sırayla uygular. Not 3.1 şube ilavesinin "sözleşmedeki ücretin" %60\'ını geçemeyeceğini söyler; araç bu tavanı tarife ücretine uygular. Nüfus artırımında hangi ilin hangi dilime girdiği tarifede sayılmadığından dilimi siz seçersiniz. Enflasyon düzeltmesi ilavesi (Not 3.7) ve gerçek usule geçiş indirimi (Not 4.4) basit usul satırlarında seçilemez. Not 3.10 uyarınca vakıf ve derneklerin iktisadi işletmeleri ticari işletmeler gibi ücretlendirilir; bunlar için faaliyetine uygun işletme defteri veya bilanço satırını seçin. Ayni sermaye artırımı ilavesi (Not 3.9) defter tutma ücretiyle ilgili değildir; sermaye artırımı kalemiyle birlikte "Beyanname ve işlem ücretleri" kipinde uygulanır.</p>

<h2>Beyanname ve işlem ücretleri</h2>
<p>Aracın ikinci kipi, defter tutma dışındaki hizmetlerin 2026 asgari ücretini hesaplar. Kalemler üç bölümden gelir:</p>
<ul>
<li><strong>Tablo II (Ek-1-B) — beyanname ve bildirimler:</strong> yıllık gelir vergisi, kurumlar vergisi, KDV-ÖTV-muhtasar, banka hesap vaziyeti ve diğer bildirimler, imzalatma zorunluluğu olmayan e-beyannamelerin gönderilmesi. Ücret il grubuna göre değişir.</li>
<li><strong>Tablo III (Ek-1-B) — işlemler:</strong> şirket ve şube kuruluşu, adres değişikliği, pay devri, ana sözleşme değişikliği, sermaye artırımı, birleşme-bölünme-nevi değişikliği, genel kurul, sermaye ve öz sermaye tespit raporları, barkod-marka-teşvik işlemleri, KOSGEB ve TÜİK işlemleri, vergi iadesi, istisna, tecil-terkin ve düzeltme takibi, vergi ve SGK danışmanlığı, uzlaşma.</li>
<li><strong>Ek-2 — SMMM ücretleri:</strong> sürekli ve arızi danışmanlık, kontrol ve revizyon, muhasebe sisteminin kurulması, uzlaşma, TTK denetçiliği, tasfiye, bilirkişilik, hakemlik, fizibilite raporu, ilaç fiyatları tespiti, dernek ve vakıf hesap denetimi, SPK denetimi, kredi tespiti, SGK ilişiksizlik incelemesi, karşıt inceleme tutanağı desteği. Bu ücretler il grubundan bağımsızdır.</li>
</ul>
<table>
<thead><tr><th>Kalem türü</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Maktu (TL)</td><td>tarife ücreti × adet (aylık kalemlerde ay)</td></tr>
<tr><td>Saat ücreti</td><td>saat ücreti × saat; AB fonu ve TÜBİTAK projelerinde en az 16.111 TL, yetki kapsamındaki denetim raporlarında en az 8.037 TL</td></tr>
<tr><td>Yüzde</td><td>tutar × oran; vergi iadesinde %3 (100 işçiye kadar en az 5.130 TL), tecil-terkinde ve uzlaşmada %2 (en az 5.130 TL)</td></tr>
<tr><td>Dilimli (Ek-2)</td><td>fizibilitede yatırım tutarına, SGK ilişiksizlikte hakediş tutarına, dernek denetiminde 44.026.698 TL\'yi aşan gelire dilim oranları</td></tr>
<tr><td>Sürekli danışmanlık</td><td>önceki yıl net satışlarına göre aylık ücret × 12 + yıllık 96 saati aşan her saat için 885 TL</td></tr>
<tr><td>Kredi tespiti</td><td>A (aktif toplamı) ve B (kredi tutarı) dilimleri; toplam 26.415 TL\'yi aşmazsa yüksek olan, aşarsa taraflar seçer; en az 12.914 TL</td></tr>
</tbody>
</table>
<p>Bu kipte uygulanan notlar: ayni sermaye artırımında sermaye artırımı ücretine %50 ilave (Not 3.9); işletme defteri ve serbest meslek kazanç defteri mükelleflerinde yıllık gelir vergisi beyannamesi ücreti %50 indirimli (Not 4.1, mükellef türü seçiminden kendiliğinden); 50.000 nüfusun altındaki ilçelerde maktu ücretler %25 eksik (Not 4.3); ilk kez gerçek usule geçenlerde ve şehir içi yolcu taşımacılığında Tablo II ücretleri %50 / %25 indirimli (Not 4.4, 4.6); engelli müşteride tüm ücretler %25 indirimli (Not 4.5). Seçilen indirim kalemin kapsamında değilse uygulanmaz ve sonuçta belirtilir.</p>
<p><strong>Örnek:</strong> Ankara\'da (1. grup) bir limited şirketin kuruluş ücreti (III-1-D) 5.209 TL\'dir; KDV hariç 4.340,83 TL, KDV 868,17 TL. Hakkari\'de (4. grup) anonim şirketin ayni sermaye artırımı 9.044 × 1,50 = <strong>13.566 TL</strong>; Van\'da (3. grup) 3 saatlik vergi ve SGK danışmanlığı 1.774 × 3 = 5.322 TL\'dir. 400.000 TL\'lik vergi iadesinin takibinde ücret %3 ile 12.000 TL, 100.000 TL\'lik iadede 3.000 TL hesaplanır ve en az ücret olan 5.130 TL uygulanır.</p>
<p>Defterini tutan meslek mensubuna gelir, kurumlar, muhtasar, ÖTV ve KDV beyannamelerini imzalatan mükellef ayrıca beyanname imzalatma ücreti ödemez (Not 1). Tablo II ve III\'teki ücretler ve notlar yeminli mali müşavirler için de geçerlidir (Ek-2 Not 2); YMM tasdik ücretleri için <a href="/araclar/ymm-tasdik-ucreti-hesaplama">YMM Tasdik Ücreti Hesaplama</a> aracına bakın.</p>

<h2>KDV ve stopaj</h2>
<p>Serbest meslek faaliyeti olarak yürütülen muhasebe hizmeti genel oranda (%20) KDV\'ye tabidir. Müşteri Gelir Vergisi Kanunu md. 94 kapsamında tevkifat yapmakla yükümlüyse (şirketler, bilanço veya işletme esasına göre defter tutan gerçek kişiler, serbest meslek erbabı gibi) KDV hariç brüt ücret üzerinden %20 gelir vergisi stopajı keser ve muhtasar beyannameyle öder. Kazancı basit usulde tespit edilenler tevkifat yapmaz. Apartman ve site yönetimi satırında stopaj kutusu varsayılan olarak kapalıdır; yönetimin tevkifat yükümlülüğü olup olmadığını kontrol ederek işaretleyin. Tek bir makbuzun ayrıntılı dökümü için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">Serbest Meslek Makbuzu Hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Gelir, kurumlar, muhtasar, ÖTV ve KDV beyannamelerini meslek mensubuna imzalatan mükellefler, defter tutma ücreti dışında ayrıca beyanname imzalatma ücreti ödemez (Ek-1-C Not 1). Diğer beyanname ve hizmetlerin ücretleri Tablo II ve III\'te ayrıca gösterilir.</li>
<li>Asgari ücret uygulamasında hizmetin yapıldığı yılın tarifesi esas alınır.</li>
<li>Tutarlar resmî tarifeden alınmıştır; son kontrol tarihi 02.12.2026. Yıl içinde değişiklik yapılırsa Resmî Gazete\'deki metin esastır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3568&amp;MevzuatTur=1&amp;MevzuatTertip=5">3568 sayılı Kanun</a> md. 46 ve tarifenin 1. maddesinde atıf yapılan 2/1/1990 tarihli Yönetmelik; 2026 Yılı Serbest Muhasebecilik, Serbest Muhasebeci Mali Müşavirlik ve Yeminli Mali Müşavirlik Asgari Ücret Tarifesi (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251217.htm">RG 17.12.2025/33110</a>, Ek-1-A Tablo I, Ek-1-B Tablo II ve III, Ek-1-C Notlar, Ek-2 ve notları).</p>
<p>Bu sayfa bilgilendirme amaçlıdır; tarifenin uygulanmasında Resmî Gazete\'deki metin ve meslek odalarının ücret soru belgesi esastır. KDV: <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Kanun</a> md. 28; stopaj: <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 94/2-b.</p>',
    'vade-farki-hesaplama' => '<h2>Vade farkı nedir?</h2>
<p>Vade farkı, bir alacağın kararlaştırılan tarihten sonra ödenmesi veya satışın baştan vadeli yapılması nedeniyle satıcının talep ettiği ek bedeldir. Ekonomik olarak bir faizdir; ancak bir mal veya hizmet satışına bağlı olarak ortaya çıktığı için vergi mevzuatında satış bedelinin parçası sayılır. Oran, taraflar arasındaki sözleşme, sipariş formu ya da fatura üzerindeki "vadesinde ödenmeyen tutarlara aylık %… vade farkı uygulanır" gibi kayıtlarla belirlenir.</p>

<h2>Formül</h2>
<ul>
<li>Aylık oranla: vade farkı = tutar × aylık oran / 100 × gün / 30</li>
<li>Yıllık oranla: vade farkı = tutar × yıllık oran / 100 × gün / 365</li>
<li>Gün sayısı = ödeme tarihi − vade tarihi (vade günü sayılmaz, ödeme günü sayılır)</li>
<li>Vade farkına KDV = vade farkı × malın KDV oranı / 100</li>
</ul>
<p>Araç basit faiz uygular: vade farkı yalnızca anapara üzerinden hesaplanır, önceki dönemlerin vade farkına ayrıca vade farkı işletilmez. Sözleşmenizde bileşik hesap veya farklı bir gün esası (ör. 360 gün) öngörülmüşse sonuç farklılaşır.</p>

<h2>Örnek hesaplama</h2>
<p>100.000 TL\'lik bir fatura vadesinden 45 gün sonra ödeniyor ve sözleşmede aylık %4 vade farkı yazıyor. Satılan mal %20 KDV\'ye tabi:</p>
<ul>
<li>Vade farkı = 100.000 × 4 / 100 × 45 / 30 = <strong>6.000,00 TL</strong> (dönem için uygulanan oran %6)</li>
<li>KDV = 6.000 × 0,20 = <strong>1.200,00 TL</strong></li>
<li>Vade farkı faturası toplamı = <strong>7.200,00 TL</strong>; alıcının ödemesi gereken toplam 107.200,00 TL</li>
</ul>
<p>Yıllık oranla örnek: 250.000 TL\'lik alacağın vadesi 31.10.2026, ödeme tarihi 15.12.2026 ise süre 45 gündür. Yıllık %48 oranla vade farkı 250.000 × 0,48 × 45 / 365 = <strong>14.794,52 TL</strong>, %20 KDV 2.958,90 TL, vade farkı faturası 17.753,42 TL olur.</p>
<p>Taraflar vade farkının KDV dahil olduğunu kararlaştırdıysa "KDV dahil" seçeneği kullanılır: aylık %4 ile hesaplanan 6.000 TL KDV dahil kabul edildiğinde fatura matrahı 6.000 / 1,20 = 5.000 TL, KDV 1.000 TL\'dir.</p>

<h2>Vade farkı ve KDV</h2>
<p>Katma Değer Vergisi Kanunu md. 24/c\'ye göre vade farkı, fiyat farkı ve faiz gibi gelirler KDV matrahına dahildir. KDV Genel Uygulama Tebliği III/B-1.2 bölümüne (sonradan doğan fiyat ve vade farkları) göre vade farkı, asıl teslim veya hizmetin yapıldığı tarihte o işlemin tabi olduğu oranla vergilendirilir ve vade farkı faturasının düzenlendiği döneme ait beyannamede beyan edilir. Bu yüzden %10 KDV\'li bir gıda satışının vade farkına %10, %20\'lik bir makine satışının vade farkına %20 KDV hesaplanır. 10.07.2023 öncesi yapılan ve o tarihte %8 veya %18 orana tabi olan teslimlerin vade farkı için bu eski oranlar seçilebilir. KDV\'den istisna bir teslime bağlı vade farkı için kural olarak asıl işlemin vergilendirme rejimi izlenir; bu durumda %0 seçilir.</p>
<p>Vade farkı satışla birlikte belli ise (ör. taksitli satış) satış faturasında bedele eklenir. Satıştan sonra ortaya çıkan vade farkı için ayrı bir fatura düzenlenir. Alıcı açısından vade farkı faturasındaki KDV, genel şartlar çerçevesinde indirim konusu yapılır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Vade farkı talep edebilmek için oranın sözleşme veya fatura gibi bir belgeyle önceden kararlaştırılmış olması gerekir. Anlaşma yoksa ticari işlerde temerrüt faizi 3095 sayılı Kanun\'a göre işler; bunun için <a href="/araclar/yasal-faiz-hesaplama">Yasal Faiz Hesaplama</a> aracına bakın.</li>
<li>Vade farkı hesaplanacak tutar çoğunlukla KDV dahil fatura toplamıdır, çünkü alıcının geciktirdiği borç budur. Sözleşmeniz farklı bir esas öngörüyorsa tutarı ona göre girin.</li>
<li>Kısmi ödemelerde her ödeme için kalan tutar ve gün sayısıyla ayrı hesap yapın. Birden fazla çek veya senedin tek bir vade tarihine indirgenmesi için <a href="/araclar/ortalama-vade-hesaplama">Ortalama Vade Hesaplama</a> aracını kullanabilirsiniz.</li>
<li>Ödeme vadeden önce yapılırsa vade farkı doğmaz; erken ödeme indirimi bir iskonto konusudur.</li>
</ul>

<p>Hareketli bir cari hesabın bakiyesine faiz yürütülecekse <a href="/araclar/adat-hesaplama">adat hesaplama</a> aracını kullanın.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 24/c (vade farkının matraha dahil olması) ve md. 28 (oranlar); KDV Genel Uygulama Tebliği III/B-1.2 (sonradan doğan fiyat ve vade farkları; asıl işlemin oranı); Cumhurbaşkanı Kararı ile belirlenen %1, %10 ve %20 oranları (10.07.2023\'ten önce %1, %8 ve %18). Vade farkı oranı yasal bir oran değildir; taraflarca belirlenir.</p>',
    'yuzde-hesaplama' => '<h2>Yüzde nasıl hesaplanır?</h2>
<p>Yüzde, bir miktarın 100 birim üzerinden ifadesidir: %18, her 100 birimin 18 birimi demektir. Günlük işlerde yüzde soruları birkaç kalıba indirgenir. Aracın her modu bu kalıplardan birini çözer; iki sayıyı girmeniz yeterlidir. Eksi sayılar ve ondalıklı değerler (virgülle) girilebilir.</p>

<h2>Formüller</h2>
<table>
<thead><tr><th>Soru</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>X sayısının %Y\'si kaçtır?</td><td>X × Y / 100</td></tr>
<tr><td>X, Y\'nin yüzde kaçıdır?</td><td>X / Y × 100</td></tr>
<tr><td>X\'ten Y\'ye yüzde değişim nedir?</td><td>(Y − X) / X × 100</td></tr>
<tr><td>X\'e %Y eklenince / çıkarılınca ne olur?</td><td>X × (1 + Y / 100) · X × (1 − Y / 100)</td></tr>
<tr><td>%Y artıştan / indirimden sonra X olan değerin aslı nedir?</td><td>X / (1 + Y / 100) · X / (1 − Y / 100)</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<ul>
<li><strong>Bir sayının yüzdesi:</strong> 2.500 TL\'nin %18\'i 2.500 × 18 / 100 = <strong>450 TL</strong>\'dir.</li>
<li><strong>Yüzde kaçı:</strong> 450 TL, 2.500 TL\'nin 450 / 2.500 × 100 = <strong>%18</strong>\'idir. Bir giderin toplam bütçedeki payı veya bir ürünün cirodaki ağırlığı bu şekilde bulunur.</li>
<li><strong>Yüzde değişim:</strong> Aylık satış 40.000 TL\'den 46.000 TL\'ye çıktıysa artış (46.000 − 40.000) / 40.000 × 100 = <strong>%15</strong>\'tir. Satış ertesi ay yeniden 40.000 TL\'ye düşerse azalış (40.000 − 46.000) / 46.000 × 100 = <strong>%13,04</strong> olur. Aynı tutardaki artış ve azalışın yüzdesi farklıdır, çünkü taban değişir.</li>
<li><strong>Yüzde ekleme ve çıkarma:</strong> 1.000 TL\'ye %20 eklenince 1.200 TL, %20 çıkarılınca 800 TL bulunur.</li>
<li><strong>Asıl değer:</strong> %20 artışla 1.200 TL\'ye ulaşmış bir fiyatın aslı 1.200 / 1,20 = <strong>1.000 TL</strong>\'dir. %25 indirimle 750 TL\'ye satılan ürünün indirimsiz fiyatı 750 / 0,75 = 1.000 TL\'dir.</li>
</ul>

<h2>Sık yapılan hatalar</h2>
<p><strong>Yüzdeyi geri çıkarmak:</strong> 1.200 TL\'lik fiyattan %20 düşülerek eski fiyata dönülemez; 1.200 × 0,80 = 960 TL eder. %20 artmış bir değerin aslını bulmak için 1,20\'ye bölmek gerekir. KDV dahil tutardan KDV hariç tutarı bulurken de aynı kural geçerlidir.</p>
<p><strong>Ardışık yüzdeleri toplamak:</strong> Bir fiyat önce %10, sonra %10 artarsa toplam artış %20 değil, 1,10 × 1,10 = 1,21 yani %21\'dir. Üst üste uygulanan indirimler için <a href="/araclar/iskonto-hesaplama">İskonto Hesaplama</a> aracı her adımı ayrı gösterir.</p>
<p><strong>Yüzde ile yüzde puanı karıştırmak:</strong> Bir oran %40\'tan %45\'e çıktığında artış <strong>5 yüzde puanıdır</strong>; yüzde olarak ifade edildiğinde (45 − 40) / 40 × 100 = %12,5 artış demektir. Faiz, enflasyon ve vergi oranlarındaki değişimler konuşulurken hangisinin kastedildiği belirtilmelidir.</p>

<h2>Muhasebede yüzde kullanımı</h2>
<p>Yüzde hesapları KDV, stopaj, iskonto, kâr marjı, zam ve kira artışı gibi pek çok işlemin temelidir. Bu işlemlerin her biri için ayrı araçlar vardır: KDV ayrıştırma için <a href="/araclar/kdv-hesaplama">KDV Hesaplama</a>, satış fiyatı ve marj için <a href="/araclar/kar-marji-hesaplama">Kâr Marjı Hesaplama</a>. Bu araç ise oranı belli olmayan genel yüzde sorularına yöneliktir ve yasal bir parametre kullanmaz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>"Yüzde kaçı" modunda bütün (Y) 0 olamaz; "yüzde değişim" modunda başlangıç değeri 0 olamaz.</li>
<li>Başlangıç değeri eksiyse yüzde değişim, başlangıcın mutlak değerine göre hesaplanır; böylece zarardan daha düşük zarara geçiş artış olarak görünür.</li>
<li>Sonuçlar en fazla dört ondalık basamakla gösterilir; para tutarlarında kuruşa yuvarlamayı kendiniz yapın.</li>
</ul>',
    'iskonto-hesaplama' => '<h2>İskonto nasıl hesaplanır?</h2>
<p>İskonto, satıcının liste fiyatından yaptığı indirimdir. Toptan ticarette aynı ürün için birden fazla iskonto üst üste verilebilir: bayi iskontosu, peşin ödeme iskontosu, kampanya iskontosu gibi. Bu durumda oranlar <strong>toplanmaz</strong>; her iskonto, bir önceki iskontodan sonra kalan tutara uygulanır. Fiyat listelerinde "%10+%5+%2" biçiminde yazılan bu uygulamaya zincir (kademeli) iskonto denir.</p>
<p>Araç iki soruyu yanıtlar: liste fiyatına belirli oranlar uygulandığında net fiyat ve toplam etkin iskonto oranı nedir; liste fiyatından belirli bir net fiyata inmek için yüzde kaç iskonto gerekir. İkinci soruda daha önce uygulanmış iskontolar girilirse araç, hedefe ulaşmak için gereken <strong>ek</strong> iskonto oranını verir.</p>

<h2>Formül</h2>
<ul>
<li>Her adımda kalan tutar = önceki kalan tutar × (1 − iskonto oranı / 100)</li>
<li>Net fiyat = liste fiyatı × (1 − r<sub>1</sub>) × (1 − r<sub>2</sub>) × … (oranlar ondalık olarak)</li>
<li>Toplam etkin iskonto oranı = (1 − net fiyat / liste fiyatı) × 100</li>
<li>Hedef fiyat için gereken oran = (1 − hedef net fiyat / iskonto öncesi tutar) × 100</li>
<li>KDV = iskonto sonrası tutar × KDV oranı / 100</li>
</ul>
<p>Zincir iskontonun sırası sonucu değiştirmez: %10+%5 ile %5+%10 aynı net fiyatı verir, çünkü çarpma işleminde sıra önemli değildir. Değişen yalnızca adım adım gösterilen iskonto tutarlarıdır.</p>

<h2>Örnek hesaplama</h2>
<p>KDV hariç liste fiyatı 10.000 TL olan bir ürüne %10+%5+%2 zincir iskonto uygulanıyor:</p>
<table>
<thead><tr><th>Adım</th><th>Oran</th><th>İskonto tutarı</th><th>Kalan tutar</th></tr></thead>
<tbody>
<tr><td>1</td><td>%10</td><td>1.000,00 TL</td><td>9.000,00 TL</td></tr>
<tr><td>2</td><td>%5</td><td>450,00 TL</td><td>8.550,00 TL</td></tr>
<tr><td>3</td><td>%2</td><td>171,00 TL</td><td>8.379,00 TL</td></tr>
</tbody>
</table>
<p>Toplam iskonto 1.621 TL, toplam etkin iskonto oranı 1.621 / 10.000 = <strong>%16,21</strong> olur. Oranlar toplanıp %17 iskonto uygulansaydı net fiyat 8.300 TL çıkardı; aradaki 79 TL fark, zincir iskontonun basit toplamdan her zaman daha az indirim sağlamasından kaynaklanır. Ürün %20 KDV\'ye tabiyse KDV 8.379 × 0,20 = <strong>1.675,80 TL</strong>, faturanın KDV dahil toplamı <strong>10.054,80 TL</strong> olur.</p>

<h2>Hedef fiyattan iskonto oranı</h2>
<p>Müşteri aynı ürünü KDV hariç 8.000 TL\'ye almak istiyorsa liste fiyatı üzerinden gereken tek iskonto (1 − 8.000 / 10.000) × 100 = <strong>%20</strong>\'dir. Faturada %10+%5 iskonto zaten yer alıyorsa fiyat 8.550 TL\'ye inmiştir; hedefe ulaşmak için bu tutara uygulanacak ek iskonto (1 − 8.000 / 8.550) × 100 = <strong>%6,43</strong> olur. Üç adımın toplam etkin oranı yine %20\'dir.</p>

<h2>İskonto ve KDV matrahı</h2>
<p>Fatura üzerinde gösterilen ve ticari teamüllere uygun iskontolar KDV matrahına dahil edilmez. Bu yüzden KDV, liste fiyatı üzerinden değil, iskontolar düşüldükten sonraki tutar üzerinden hesaplanır. Satıştan sonra verilen iskontolar (ciro primi, yıl sonu iskontosu gibi) için ayrıca fatura düzenlenir ve KDV düzeltmesi ilgili döneme göre yapılır; bu durum aracın kapsamı dışındadır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Araç liste fiyatını KDV hariç kabul eder. Elinizde KDV dahil fiyat varsa önce KDV\'yi ayrıştırın; <a href="/araclar/kdv-hesaplama">KDV Hesaplama</a> aracı bunu yapar.</li>
<li>Etkin iskonto oranı, liste fiyatının yüzde kaçının indirildiğini gösterir; tedarikçi tekliflerini karşılaştırırken tek tek oranlara değil bu orana bakın.</li>
<li>%100 iskonto fiyatı sıfırlar. Bedelsiz teslimlerde KDV matrahı emsal bedel üzerinden ayrıca değerlendirilir.</li>
<li>İskontolu satış fiyatının kârlılığını görmek için net fiyatı <a href="/araclar/kar-marji-hesaplama">Kâr Marjı Hesaplama</a> aracına girebilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 25/a uyarınca fatura ve benzeri vesikalarda gösterilmek şartıyla ticari teamüllere uygun olarak yapılan iskontolar matraha dahil edilmez. KDV oranları md. 28 ve ilgili Cumhurbaşkanı Kararı ile belirlenen %1, %10 ve %20 oranlarıdır. İskonto oranı ve hesap yöntemi taraflar arasındaki ticari anlaşmaya bağlıdır; yasal bir oranı yoktur.</p>',
];
