<?php
declare(strict_types=1);

return [
    'slug' => 'sgk-borcu-taksitlendirme-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Vadesi geçmiş SGK prim borcu 6183 sayılı Kanun md. 48\'e göre taksitlendirilebilir; borç ana taksitlere bölünür ve her ana taksite, başvurudan o taksitin ödeneceği güne kadar ana taksit × yıllık oran × gün / 36.000 kadar tecil faizi eklenir.',
    'content' => <<<'HTML'
<h2>SGK borcu tecil ve taksitlendirme nedir?</h2>
<p>Vadesinde ödenemeyen SGK prim borçları (4/a işveren primleri ve 4/b Bağ-Kur primleri dahil), 6183 sayılı Kanun'un 48. maddesine göre borçlunun başvurusu üzerine tecil edilip taksitle ödenebilir. Borç silinmez, gecikme zammı da kaldırılmaz; tecil edilen tutara, tecil tarihinden her taksitin ödeneceği güne kadar <strong>tecil faizi</strong> eklenir.</p>
<p>Bu bir af ya da yapılandırma kanunu değildir: başvuru SGK il/merkez müdürlüğüne yapılır, ödeme planını SGK onaylar. Araçtaki sonuç ön hesaptır; kesin plan SGK'nın tecil ve taksitlendirme belgesindedir.</p>

<h2>Hesaplama nasıl yapılır?</h2>
<ol>
<li>Tecil edilecek toplam borç belirlenir. Bu tutar, başvuru tarihine kadar işlemiş gecikme cezası ve gecikme zammı dahil prim borcudur; tutarı SGK'nın borç dökümünden alın.</li>
<li>Toplam borç taksit sayısına bölünür; kuruş farkı son taksite eklenir.</li>
<li>Her taksit için başvuru tarihinden o taksitin ödeme tarihine kadar geçen gün sayısı bulunur.</li>
<li>Her taksitin faizi ayrı ayrı hesaplanır ve ana taksitle birlikte ödenir.</li>
</ol>
<p><code>Tecil faizi = Ana taksit × Yıllık tecil faizi oranı × Gün sayısı / 36.000</code></p>
<p>Faiz her taksitte yalnız o taksitin ana parası ve o güne kadar geçen gün için hesaplanır; bu yüzden ilk taksitlerin faizi düşük, sonuncuların yüksektir. Taksit sayısı arttıkça aylık ödeme azalır, toplam faiz artar.</p>

<h2>Örnek</h2>
<p>50.000 TL borç, 12 taksit, %29 yıllık faiz, başvuru 31.12.2026, ilk taksit 31.01.2027 için aylık ana taksit 4.166,66 TL'dir (kuruş farkıyla son taksit 4.166,74 TL). İlk taksitin 31 günlük faizi 4.166,66 × 29 × 31 / 36.000 = 104,05 TL'dir; sonraki taksitlerde gün sayısı arttığı için faiz de artar. 365 gün sonra ödenen 12. taksitin faizi 1.225,14 TL, toplam faiz 7.931,37 TL'dir.</p>
<p>Daha uzun vadeli bir örnek: 250.000 TL borç, 24 taksit, %29 faiz, başvuru 30.11.2026, ilk taksit 31.12.2026 (başvuru günü sayılmadan):</p>
<table>
<thead><tr><th>Taksit</th><th>Ödeme tarihi</th><th>Gün</th><th>Ana para</th><th>Tecil faizi</th><th>Taksit toplamı</th></tr></thead>
<tbody>
<tr><td>1</td><td>31.12.2026</td><td>31</td><td>10.416,66 TL</td><td>260,13 TL</td><td>10.676,79 TL</td></tr>
<tr><td>2</td><td>31.01.2027</td><td>62</td><td>10.416,66 TL</td><td>520,25 TL</td><td>10.936,91 TL</td></tr>
<tr><td>24</td><td>30.11.2028</td><td>731</td><td>10.416,82 TL</td><td>6.134,06 TL</td><td>16.550,88 TL</td></tr>
</tbody>
</table>
<p>Planın tamamında toplam tecil faizi 76.611,72 TL, toplam ödeme 326.611,72 TL, ortalama taksit 13.608,82 TL'dir. Aynı borç 12 taksite bölünürse faiz yükü belirgin biçimde azalır.</p>
<p>İki örnek de genel oranla (%29) hesaplandı. Borç Kasım 2026 ve öncesine aitse ve başvuru ile ilk taksit 01.02.2027'ye kadar yapılırsa 2026/24 sayılı Genelge gereği yıllık %18 uygulanır (aşağıda); bu durumda oran alanına 18 yazın.</p>
<p>%18 ile bir Bağ-Kur örneği: Ekim 2026'ya kadar birikmiş 120.000 TL Bağ-Kur prim borcu (gecikme zammı dahil) için 15.01.2027'de başvurulup ilk taksit 01.02.2027'de ödenirse, 12 taksitte aylık ana taksit 10.000,00 TL olur. İlk taksitin 17 günlük faizi 10.000 × 18 × 17 / 36.000 = 85,00 TL, 01.01.2028'de ödenen son taksitin 351 günlük faizi 1.755,00 TL'dir. Toplam tecil faizi 10.975,00 TL, toplam ödeme 130.975,00 TL eder. Aynı borç 24 taksite bölünürse aylık ana taksit 5.000,00 TL'ye iner, toplam faiz 21.952,50 TL'ye çıkar.</p>

<h2>Güncel tecil şartları</h2>
<ul>
<li><strong>Süre:</strong> 7582 sayılı Kanun (Resmî Gazete 04.06.2026) ile 6183 sayılı Kanun md. 48'deki azami tecil süresi 36 aydan 72 aya çıkarıldı. SGK, 2026/15 sayılı Genelge ile likidite oranı 0,51–1,00 olan borçlulara en fazla 36 ay, 0,50 ve altında olanlara en fazla 72 ay süre tanır.</li>
<li><strong>Teminat:</strong> 11414 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 13.06.2026) ile teminatsız tecil sınırı 10.000.000 TL oldu; SGK, 2026/15 sayılı Genelge ile bu sınırı prim borçlarında da uygular. Sınırı aşan kısmın yarısı kadar teminat istenir. Örneğin 12.500.000 TL'lik borçta (12.500.000 − 10.000.000) / 2 = 1.250.000 TL teminat gerekir. Sınır ve oran formdaki "Teminat ve gün hesabı ayarları" bölümünden değiştirilebilir.</li>
<li><strong>Faiz:</strong> 5510 sayılı Kanun md. 88 gereği SGK alacaklarında da 6183 sayılı Kanun geçerlidir (tecil, md. 48, istisna değildir); Kurum, Tahsilat Genel Tebliği'ndeki tecil faizi oranını uygular: Seri: C Sıra No: 10 Tebliğ (Resmî Gazete 27.11.2026, sayı 33443) ile oran <strong>27.11.2026'dan itibaren yıllık %29</strong>'dur. 13.11.2025–26.11.2026 arasında Seri: C Sıra No: 9 ile belirlenen yıllık %39 uygulanmıştı. Bu oranlar ve SGK 2026/15 sayılı Genelge ile başvurusu ve ilk taksiti 31.08.2026'ya kadar yapılan tecillerdeki geçici %29 da SGK'da aynen uygulandı. Araç bugün yürürlükteki yıllık %{{deger:sgk_tecil_faizi}} oranıyla hesaplar; SGK'nın ödeme planında farklı bir oran yazıyorsa oran alanına o oranı girin ve Kurum duyurusuyla karşılaştırın. Oranın tarihçesi <a href="/oranlar/gecikme-zammi-ve-tecil-faizi-orani">gecikme zammı ve tecil faizi oranı</a> sayfasındadır.</li>
<li><strong>Yıllık %18 özel tecil (SGK 2026/24 sayılı Genelge, 03.12.2026):</strong> Tahsilat Genel Tebliği (Seri: B Sıra No: 21) üzerine çıkarıldı. Kapsamı 4/a işverenlerinin ve 4/b sigortalılarının Kasım 2026 dahil önceki aylara ait prim ve işsizlik sigortası primi borçları ile 01.02.2027'ye kadar tebliğ edilip kesinleşen idari para cezalarıdır (gecikme cezası ve zammıyla birlikte). Başvuru ve ilk taksitin (peşinat) tamamının ödenmesi için son gün 01.02.2027'dir (31.01.2027 pazar); peşinat bu tarihe kadar ödenmezse %18 uygulanmaz. Azami süre likidite oranı 0,50'nin üzerindeyse 48 ay, 0,50 ve altındaysa 72 aydır; çok zor durum belgesi verilmezse 48 aydır. 03.12.2026'dan önce başlamış tecillerde başvuru gerekmeden 03.12.2026'dan itibaren %18 hesaplanır; bu tarihten önceki günlere o dönemin oranı uygulanır. 36 aya kadar tecil edilmiş borçlarda 01.02.2027'ye kadar istenirse kalan taksitlere en fazla 12 taksit eklenebilir. Aralık 2026 ve sonraki aylara ait borçlar bu kapsama girmez.</li>
<li>Taksitler ve cari primler aksatılırsa tecil bozulabilir, kalan borç gecikme zammıyla takibe alınır.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tecil faizi, gecikme zammından farklıdır. Gecikme zammı vadesinde ödenmeyen borca tecil tarihine kadar işler; tecilden sonra borca tecil faizi uygulanır. Birikmiş zam için <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a> aracını kullanabilirsiniz.</li>
<li>Tek bir tutar ve süre için faizi hızlıca görmek isterseniz <a href="/araclar/tecil-faizi-hesaplama">tecil faizi hesaplama</a> aracı daha uygundur.</li>
<li>Nakit planı yaparken tecil taksitine ek olarak her ay o ayın cari priminin de ödeneceğini hesaba katın. Örneğin aylık 15.000 TL cari primi olan işveren, 24 taksitli örnekte ilk ay 25.676,79 TL öder.</li>
<li>Başvuru gününün gün sayısına katılması uygulamaya göre değişir; araçta bu seçenek ayrıca var, faizdeki fark küçüktür.</li>
<li>Bağ-Kur borcunda cari aylık primin tutarını kontrol etmek için <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a> aracını kullanabilirsiniz. SGK iletişim numaraları <a href="/kurum-numaralari">kurum numaraları</a> sayfasında listelenmiştir.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun</a> md. 48 (7582 sayılı Kanunla değişik); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 88 (6183'ün SGK alacaklarında uygulanması; md. 51 hariç); 11414 sayılı Cumhurbaşkanı Kararı (teminatsız tecil sınırı); Tahsilat Genel Tebliği Seri: C Sıra No: 10 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261127.htm">Resmî Gazete 27.11.2026, sayı 33443</a>; tecil faizi yıllık %29) ve Seri: B Sıra No: 21 (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261203.htm">Resmî Gazete 03.12.2026, sayı 33449</a>; yıllık %18); SGK 2026/15 sayılı Genelge (19.06.2026); SGK 2026/24 sayılı Genelge (03.12.2026, sayı E-71266071-206.16.01-155673602; %18 tecil faiz oranıyla uygulanacak tecil işlemleri).</p>
HTML,
    'faq' => [
        ['q' => 'Tecil ve yapılandırma aynı şey mi?', 'a' => 'Hayır. Yapılandırma özel bir kanunla getirilen ve faiz/zam indirimi içeren bir düzenlemedir. Tecil ise 6183 sayılı Kanun\'a göre her zaman başvurulabilen, borcun tecil faiziyle taksitlendirilmesidir; borç ve gecikme zammı silinmez.'],
        ['q' => 'Bağ-Kur borcum da taksitlendirilebilir mi?', 'a' => '4/b (Bağ-Kur) prim borçları da SGK alacağıdır ve şartlar sağlanırsa tecil ve taksitlendirmeye konu edilebilir.'],
        ['q' => 'Bağ-Kur borcu için yapılandırma var mı?', 'a' => 'Bu sayfanın son kontrolünde başvurusu açık bir yapılandırma kanunu yoktu. Bağ-Kur borcu için kullanılabilen yol 6183 sayılı Kanun md. 48\'e göre tecil ve taksitlendirmedir; Kasım 2026 dahil önceki aylara ait borçlarda 01.02.2027\'ye kadar başvurup ilk taksiti ödeyenlere yıllık %18 tecil faizi uygulanır. 120.000 TL\'lik borç bu oranla 12 taksitte 10.975,00 TL faizle ödenir.'],
        ['q' => 'Gün sayısına başvuru günü dahil mi?', 'a' => 'Uygulamada farklı hesaplamalar görülebildiği için araçta "Başvuru gününü de gün sayısına kat" seçeneği bulunur. Kesin gün sayısı ve faiz SGK\'nın ödeme planında yer alır.'],
        ['q' => 'Ne zaman teminat istenir?', 'a' => 'Borç, teminatsız tecil sınırını (11414 sayılı Cumhurbaşkanı Kararı ile 10.000.000 TL) aşıyorsa aşan kısmın yarısı kadar teminat istenir. Sınır ve oran yeni bir Cumhurbaşkanı kararıyla değişirse araç güncellenir.'],
        ['q' => 'Tecil faizi ilk taksitte neden düşük, son taksitte neden yüksek?', 'a' => 'Her taksitin faizi, başvuru tarihinden o taksitin ödeneceği güne kadar geçen süre için hesaplanır. 250.000 TL\'lik 24 taksitli planda ilk taksitin faizi 260,13 TL, 731 gün sonra ödenen son taksitin faizi 6.134,06 TL\'dir (yıllık %29).'],
        ['q' => 'SGK borcunda %18 tecil faizi nasıl uygulanır?', 'a' => 'SGK 2026/24 sayılı Genelgeye göre Kasım 2026 dahil önceki aylara ait prim ve işsizlik sigortası primi borçları için 01.02.2027\'ye kadar başvurup ilk taksiti (peşinatı) bu tarihe kadar tamamen ödeyenlere yıllık %18 tecil faizi uygulanır. Peşinat süresinde ödenmezse %18 uygulanmaz. Azami süre likidite oranına göre 48 ya da 72 aydır. 03.12.2026\'dan önce başlamış tecillerde 03.12.2026\'dan itibaren başvuru gerekmeden %18 hesaplanır.'],
        ['q' => 'Tecil edilen borç için "borcu yoktur" yazısı alınabilir mi?', 'a' => 'Taksitler ve cari primler düzenli ödendiği sürece tecil edilmiş borç, borç yoktur yazısı ve teşviklerden yararlanma açısından borç sayılmayabilir. Kesin durum SGK kayıtlarına göre belirlenir.'],
    ],
];
