<?php
declare(strict_types=1);

return [
    'slug' => 'sgk-borcu-taksitlendirme-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'content' => <<<'HTML'
<h2>SGK borcu tecil ve taksitlendirme nedir?</h2>
<p>Vadesinde ödenemeyen SGK prim borçları (4/a işveren primleri ve 4/b Bağ-Kur primleri dahil), 6183 sayılı Kanun'un 48. maddesine göre borçlunun başvurusu üzerine tecil edilip taksitle ödenebilir. Borç silinmez, gecikme zammı da kaldırılmaz; tecil edilen tutara, tecil tarihinden her taksitin ödeneceği güne kadar <strong>tecil faizi</strong> eklenir.</p>
<p>Bu işlem bir af ya da yapılandırma kanunu değildir; başvuru SGK il/merkez müdürlüğüne yapılır ve ödeme planını SGK onaylar. Bu araç, başvurudan önce taksit tutarlarını ve toplam faiz yükünü öngörmek için kullanılır; kesin plan SGK'nın düzenleyeceği tecil ve taksitlendirme belgesinde yer alır.</p>

<h2>Hesaplama nasıl yapılır?</h2>
<ol>
<li>Tecil edilecek toplam borç belirlenir. Bu tutar, başvuru tarihine kadar işlemiş gecikme cezası ve gecikme zammı dahil prim borcudur; tutarı SGK'nın borç dökümünden alın.</li>
<li>Toplam borç taksit sayısına bölünür; kuruş farkı son taksite eklenir.</li>
<li>Her taksit için başvuru tarihinden o taksitin ödeme tarihine kadar geçen gün sayısı bulunur.</li>
<li>Her taksitin faizi ayrı ayrı hesaplanır ve ana taksitle birlikte ödenir.</li>
</ol>
<p><code>Tecil faizi = Ana taksit × Yıllık tecil faizi oranı × Gün sayısı / 36.000</code></p>
<p>Faiz her taksitte yalnızca o taksitin ana parası üzerinden ve o taksite kadar geçen gün için hesaplandığından, ilk taksitlerin faizi düşük, son taksitlerin faizi yüksektir. Taksit sayısı arttıkça aylık ödeme azalır ama toplam faiz artar.</p>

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
<p>Planın tamamında toplam tecil faizi 76.611,72 TL, toplam ödeme 326.611,72 TL, ortalama taksit 13.608,82 TL'dir. Aynı borç 12 taksite bölündüğünde faiz yükü belirgin biçimde azalır; araçta taksit sayısını değiştirerek karşılaştırabilirsiniz.</p>

<h2>Güncel tecil şartları</h2>
<ul>
<li><strong>Süre:</strong> 7582 sayılı Kanun (Resmî Gazete 04.06.2026) ile 6183 sayılı Kanun md. 48'deki azami tecil süresi 36 aydan 72 aya çıkarıldı. SGK, 2026/15 sayılı Genelge ile likidite oranı 0,51–1,00 olan borçlulara en fazla 36 ay, 0,50 ve altında olanlara en fazla 72 ay süre tanır.</li>
<li><strong>Teminat:</strong> 11414 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 13.06.2026) ile teminatsız tecil sınırı 10.000.000 TL oldu; SGK, 2026/15 sayılı Genelge ile bu sınırı prim borçlarında da uygular. Sınırı aşan kısmın yarısı kadar teminat istenir. Örneğin 12.500.000 TL'lik borçta (12.500.000 − 10.000.000) / 2 = 1.250.000 TL teminat gerekir. Araçta kullanılan sınır ve oran, formdaki "Teminat ve gün hesabı ayarları" bölümünde gösterilir ve değiştirilebilir.</li>
<li><strong>Faiz:</strong> 5510 sayılı Kanun md. 88 gereği SGK alacaklarında 6183 sayılı Kanun uygulanır; tecil (md. 48) bu maddedeki istisnalar arasında değildir. Bu nedenle Kurum, Tahsilat Genel Tebliği ile belirlenen tecil faizi oranını uygular: Seri: C Sıra No: 10 Tebliğ (Resmî Gazete 27.11.2026, sayı 33443) ile oran <strong>27.11.2026'dan itibaren yıllık %29</strong>'dur. 13.11.2025–26.11.2026 arasında Seri: C Sıra No: 9 ile belirlenen yıllık %39 uygulanmıştı; o indirim ve SGK 2026/15 sayılı Genelge ile başvurusu ve ilk taksiti 31.08.2026'ya kadar yapılan tecillerdeki geçici %29 da SGK'da aynen uygulandı. Araç bugün yürürlükteki yıllık %{{deger:sgk_tecil_faizi}} oranıyla hesaplar; SGK'nın ödeme planında farklı bir oran yazıyorsa oran alanına o oranı girin ve Kurum duyurusuyla karşılaştırın. Oranın tarihçesi <a href="/oranlar/gecikme-zammi-ve-tecil-faizi-orani">gecikme zammı ve tecil faizi oranı</a> sayfasındadır.</li>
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
<p>6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun md. 48 (7582 sayılı Kanunla değişik); 5510 sayılı Kanun md. 88 (6183'ün SGK alacaklarında uygulanması; md. 51 hariç); 11414 sayılı Cumhurbaşkanı Kararı (teminatsız tecil sınırı); Tahsilat Genel Tebliği Seri: C Sıra No: 10 (Resmî Gazete 27.11.2026, sayı 33443; tecil faizi yıllık %29); SGK 2026/15 sayılı Genelge (19.06.2026).</p>
HTML,
    'faq' => [
        ['q' => 'Tecil ve yapılandırma aynı şey mi?', 'a' => 'Hayır. Yapılandırma özel bir kanunla getirilen ve faiz/zam indirimi içeren bir düzenlemedir. Tecil ise 6183 sayılı Kanun\'a göre her zaman başvurulabilen, borcun tecil faiziyle taksitlendirilmesidir; borç ve gecikme zammı silinmez.'],
        ['q' => 'Bağ-Kur borcum da taksitlendirilebilir mi?', 'a' => '4/b (Bağ-Kur) prim borçları da SGK alacağıdır ve şartlar sağlanırsa tecil ve taksitlendirmeye konu edilebilir.'],
        ['q' => 'Gün sayısına başvuru günü dahil mi?', 'a' => 'Uygulamada farklı hesaplamalar görülebildiği için araçta "Başvuru gününü de gün sayısına kat" seçeneği bulunur. Kesin gün sayısı ve faiz SGK\'nın ödeme planında yer alır.'],
        ['q' => 'Ne zaman teminat istenir?', 'a' => 'Borç, teminatsız tecil sınırını (11414 sayılı Cumhurbaşkanı Kararı ile 10.000.000 TL) aşıyorsa aşan kısmın yarısı kadar teminat istenir. Sınır ve oran yeni bir Cumhurbaşkanı kararıyla değişirse araç güncellenir.'],
        ['q' => 'Tecil faizi ilk taksitte neden düşük, son taksitte neden yüksek?', 'a' => 'Her taksitin faizi, başvuru tarihinden o taksitin ödeneceği güne kadar geçen süre için hesaplanır. 250.000 TL\'lik 24 taksitli planda ilk taksitin faizi 260,13 TL, 731 gün sonra ödenen son taksitin faizi 6.134,06 TL\'dir (yıllık %29).'],
        ['q' => 'Tecil edilen borç için "borcu yoktur" yazısı alınabilir mi?', 'a' => 'Taksitler ve cari primler düzenli ödendiği sürece tecil edilmiş borç, borç yoktur yazısı ve teşviklerden yararlanma açısından borç sayılmayabilir. Kesin durum SGK kayıtlarına göre belirlenir.'],
    ],
];
