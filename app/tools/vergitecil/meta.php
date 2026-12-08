<?php
declare(strict_types=1);

return [
    'slug' => 'tecil-faizi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Tecil borcu silmez: tecil tarihine kadar işlemiş gecikme zammı borca eklenir, kalan tutara her taksitin ödeneceği güne kadar tecil faizi işler. Hesap 6183 sayılı Kanun md. 48 kapsamındaki taksitlendirme içindir.',
    'content' => <<<'HTML'
<h2>Vergi borcu tecili nedir?</h2>
<p>Vadesinde ödenemeyen vergi borçları, 6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun'un 48. maddesine göre borçlunun başvurusu üzerine tecil edilerek taksitle ödenebilir. Tecil için borcun hemen ödenmesinin ya da cebren tahsilinin borçluyu çok zor duruma düşürecek olması gerekir ve talep vergi dairesince değerlendirilir. Tecil borcu silmez; tecil tarihine kadar işlemiş gecikme zammı borca eklenir, tecil tarihinden itibaren ise gecikme zammı yerine <strong>tecil faizi</strong> uygulanır.</p>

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
<p>Vadesi geçmiş <strong>120.000,00 TL</strong> vergi borcu için 01.12.2026 tarihinde tecil talep edilsin; borç yıllık <strong>%29</strong> tecil faiziyle, ilk taksit 31.12.2026 olmak üzere <strong>12 ay</strong> taksitlendirilsin. Aylık ana taksit 10.000,00 TL'dir. Talep günü ve ödeme günü dahil olduğundan ilk taksit için 31 gün sayılır.</p>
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
<p>Tahsilat Genel Tebliği (Seri: C Sıra No: 10) gereği 27.11.2026'dan önceki başvurulara dayanılarak tecil edilen borçlarda faiz, başvuru tarihinden 26.11.2026'ya kadar eski oranla (%39), 27.11.2026'dan itibaren %29 ile hesaplanır. Örnek: 20.11.2026'da başvurulan 12.000,00 TL borç tek taksitte 31.12.2026'da ödensin. 20.11–26.11.2026 arası 7 gün %39, 27.11–31.12.2026 arası 35 gün %29 ile: 12.000 × (7 × 39 + 35 × 29) / 36.000 = <strong>429,33 TL</strong>. Tümüyle %39 uygulansaydı faiz 546,00 TL olurdu. Araçta oran alanını boş bırakırsanız her gün o tarihte yürürlükteki oranla hesaplanır; alana bir oran yazarsanız tüm sürede o oran kullanılır.</p>
<h3>27.11.2026'dan önce tecil edilmiş borçlar</h3>
<p>Tecil kararı 27.11.2026'dan önce verilmiş ve şartlara uygun ödenmekte olan borçlarda bölüşüm gün değil taksit vadesine göre yapılır (Seri: A Sıra No: 1, A/11-a): 27.11.2026'ya kadar vadesi gelen taksitlere eski oran (%39), bu tarihten sonra ödenmesi gereken taksitlere yeni oran (%29) uygulanır. Örnek: 20.11.2026'da başvurulup 27.11.2026'dan önce tecil edilen 120.000,00 TL, 3 taksit (31.12.2026, 31.01.2027, 28.02.2027): 40.000 × 29 × 42 / 36.000 = 1.353,33; × 73 gün = 2.352,22; × 101 gün = 3.254,44; toplam <strong>6.959,99 TL</strong>. Aynı borç tecil kararı 27.11.2026'dan sonra verilen bekleyen başvuru olsaydı gün bölüşümüyle 7.193,33 TL olurdu. Araçta bu durum için "Tecil kararı … tarihinden önce verildi ve taksitler ödeniyor" kutusunu işaretleyin.</p>
<h3>Tebliğdeki örneklerle gün sayısı</h3>
<p>Tahsilat Genel Tebliği (Seri: A Sıra No: 1) örneklerinde yıllık %24 oran kullanılmıştır:</p>
<ul>
<li><strong>Vadeden sonra başvuru:</strong> başvuru 05.04.2007, ilk taksit 24.04.2007 → 20 gün; ikinci taksit 24.05.2007 → 50 gün. 222,00 TL'lik ikinci taksitin faizi 222 × 24 × 50 / 36.000 = 7,40 TL'dir.</li>
<li><strong>Vadeden önce başvuru:</strong> vade 30.04.2007, başvuru 26.04.2007, ilk taksit 30.05.2007 → 30 gün (01.05.2007 ile 30.05.2007 dahil). 2.000,00 TL'lik taksitin faizi 2.000 × 24 × 30 / 36.000 = 40,00 TL'dir. Bu durumda araçta borcun vade tarihi alanını doldurun.</li>
</ul>
<p>Tebliğ örneklerinde taksit küsuratı ilk taksite eklenmiştir; araç kuruş farkını son taksite ekler. Toplam faiz bu nedenle birkaç kuruş farklı çıkabilir.</p>

<h2>Güncel oranlar</h2>
<p>Tecil faizi oranı Hazine ve Maliye Bakanlığınca Tahsilat Genel Tebliği ile belirlenir. Seri: C Sıra No: 10 Tebliğ (Resmî Gazete 27.11.2026, sayı 33443) ile <strong>27.11.2026</strong> tarihinden itibaren genel oran <strong>yıllık %29</strong>'dur. 13.11.2025–26.11.2026 arasında Seri: C Sıra No: 9 Tebliğ ile belirlenen yıllık %39 uygulanmıştır. Bugün yürürlükteki genel tecil faizi: yıllık %{{deger:vergi_tecil_faizi}}.</p>
<p>Tahsilat Genel Tebliği (Seri: B Sıra No: 20, Resmî Gazete 16.06.2026) kapsamında, 05.06.2026 dahil vadesi geldiği hâlde ödenmemiş vergi dairesi alacakları için 31.08.2026 tarihine kadar (bu tarih dahil) yapılan ve tebliğ şartlarına uyan tecil başvurularında <strong>yıllık %29</strong> tecil faizi uygulanır. Bu tebliğin başvuru süresi sona ermiştir; yeni tecil başvurularında genel oran geçerlidir. Tebliğ kapsamındaki bir tecil için oran alanına 29 yazarak hesap yapabilirsiniz.</p>
<p>SGK prim alacaklarında 6183 sayılı Kanun'u 5510 sayılı Kanun md. 88 gereği Kurum uygular; SGK tecil faizi oranı bu Tebliğle kendiliğinden değişmez. SGK borçları için <a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme</a> aracını kullanın.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tecil süresi en fazla <strong>72 aydır</strong>. 6183 sayılı Kanun md. 48'deki 36 aylık süre, 7582 sayılı Kanun (Resmî Gazete 04.06.2026) ile 72 aya çıkarılmıştır. Vergi dairesi borçlunun mali durumuna göre daha kısa süre belirleyebilir; örneğin Seri: B Sıra No: 20 Tebliğ'de süre likidite oranına göre 36, 48 veya 72 taksit, KDV ve BSMV borçlarında en fazla 12 taksit olarak belirlenmiştir.</li>
<li>Tecil şartlarına uyulmaması (taksitin süresinde ödenmemesi, yeni borçların ödenmemesi) halinde tecil bozulur ve kalan borç için gecikme zammı yeniden işler.</li>
<li>Teminat: tahsil dairesi bazında tecil edilen borçların toplamı <strong>10.000.000 TL</strong>'yi (bu tutar dahil) aşmıyorsa teminat aranmaz; aşan borçlarda teminat, sınırı aşan kısmın yarısıdır. 7582 sayılı Kanun (Resmî Gazete 04.06.2026, sayı 33270) md. 1 ile 6183 md. 48/2'deki tutar "bir milyon Türk lirası" olarak değiştirilmiş; bu tutar Cumhurbaşkanınca değiştirilebildiğinden 11414 sayılı Cumhurbaşkanı Kararı (Resmî Gazete 13.06.2026, sayı 33279) ile 10.000.000 TL olarak uygulanmaktadır. Basında geçen "1 milyon TL" kanun metnindeki tutardır, uygulanan sınır 10 milyon TL'dir. Araç tahmini teminatı bu kurala göre gösterir; teminat türlerini vergi dairesi belirler.</li>
<li>Tecil edilen borca tecil tarihine kadar hesaplanan gecikme zammı da eklenir; bu tutarı gecikme zammı hesaplama aracıyla bulun.</li>
<li>SGK ve Bağ-Kur prim borçları için SGK'nın kendi genelgeleri ve teminat sınırları geçerlidir; SGK borcu taksitlendirme aracını kullanın.</li>
</ul>

<p>Borç bir yapılandırma kanunu kapsamındaysa peşin ve taksitli tutarları <a href="/araclar/yapilandirma-hesaplama">yapılandırma hesaplama</a> aracıyla karşılaştırabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p>6183 sayılı Kanun md. 48 (7582 sayılı Kanunla değişik; tecil, 72 ay azami süre ve teminat), md. 51 (gecikme zammı), 11414 sayılı Cumhurbaşkanı Kararı (teminatsız tecil sınırı), Tahsilat Genel Tebliği Seri: A Sıra No: 1 (tecil faizi gün hesabı, örnekler ve oran değişikliğinde A/11), Seri: C Sıra No: 9 (13.11.2025'ten itibaren yıllık %39), Seri: C Sıra No: 10 (27.11.2026'dan itibaren yıllık %29) ve Seri: B Sıra No: 20 (geçici yıllık %29). Kaynaklar: mevzuat.gov.tr 6183 sayılı Kanun güncel metni, Hazine ve Maliye Bakanlığı tecil faizi ve gecikme zammı oranları tablosu (13.11.2025 sürümü), Resmî Gazete. Kaynak ve kontrol tarihi 01.12.2026. Sonuç tahminidir; kesin ödeme planını vergi dairesi düzenler.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında vergi borcu tecil faizi oranı kaç?', 'a' => '27.11.2026 tarihinden itibaren genel tecil faizi oranı yıllık %29\'dur (Tahsilat Genel Tebliği Seri: C Sıra No: 10, RG 27.11.2026). 13.11.2025–26.11.2026 arasında yıllık %39 uygulanmıştır (Seri: C Sıra No: 9). 27.11.2026\'dan önce başvurulan tecillerde başvuru tarihinden 26.11.2026\'ya kadar %39, sonrasında %29 uygulanır. Bugün yürürlükteki genel oran: yıllık %{{deger:vergi_tecil_faizi}}.'],
        ['q' => 'Vergi borcu en fazla kaç ay taksitlendirilebilir?', 'a' => '6183 sayılı Kanun md. 48\'e göre tecil süresi 72 ayı geçemez; süre 7582 sayılı Kanunla 36 aydan 72 aya çıkarıldı. Vergi dairesi borçlunun durumuna ve tebliğdeki kurallara göre daha kısa süre belirleyebilir.'],
        ['q' => 'Tecil faizi her taksit için neden farklı çıkıyor?', 'a' => 'Faiz her taksitin ana tutarına, tecil tarihinden o taksitin ödeme gününe kadar geçen gün sayısıyla hesaplanır. Sonraki taksitlerin süresi daha uzun olduğu için faizleri de daha yüksektir.'],
        ['q' => 'Tecil faizinde başvuru günü ve ödeme günü sayılır mı?', 'a' => 'Evet. Tahsilat Genel Tebliği (Seri: A Sıra No: 1) örneklerine göre tecil talep tarihi ile ödeme günü süreye dahildir; 05.04.2007\'de başvurulan borcun 24.04.2007\'de ödenen taksiti için 20 gün sayılır. Başvuru vadeden önce ya da vade gününde yapılmışsa faiz vade gününden sonraki günden başlar: vade 30.04.2007, ödeme 30.05.2007 ise 30 gün.'],
        ['q' => 'Tecil başvurusu yapınca gecikme zammı durur mu?', 'a' => 'Tecil tarihine kadar gecikme zammı işler ve borca eklenir. Tecil tarihinden sonra gecikme zammı yerine tecil faizi uygulanır. Tecil bozulursa kalan borca yeniden gecikme zammı uygulanır.'],
        ['q' => 'Tecil için teminat gerekir mi?', 'a' => 'Tahsil dairesi bazında tecil edilen borç toplamı 10.000.000 TL\'yi (dahil) aşmıyorsa teminat aranmaz (11414 sayılı Cumhurbaşkanı Kararı, 13.06.2026). Aşan borçlarda sınırı aşan kısmın yarısı kadar teminat istenir.'],
    ],
    'settings' => [
        ['vergi_tecil_faizi', '39', 'Vergi dairesi tecil faizi — yıllık % (6183 md. 48, Tahsilat Genel Tebliği; temel değer, 27.11.2026\'dan itibaren %29 Parametre dönemlerinde — Seri: C Sıra No: 10)', 10],
        ['vergitecil_azami_taksit', '72', 'Vergi borcu tecili — azami taksit sayısı (ay, 6183 md. 48; 7582 sayılı Kanunla 72)', 12],
        ['vergitecil_teminatsiz_sinir', '10000000', 'Vergi borcu tecili — teminatsız tecil sınırı (TL, 6183 md. 48/2: kanunda 1 milyon; 11414 sayılı CK, RG 13.06.2026, ile 10 milyon)', 13],
        ['vergitecil_teminat_orani', '50', 'Vergi borcu tecili — sınırı aşan kısım için teminat oranı (%, 6183 md. 48/2: yarısı)', 14],
    ],
];
