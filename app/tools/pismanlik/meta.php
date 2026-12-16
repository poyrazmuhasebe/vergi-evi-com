<?php
declare(strict_types=1);

return [
    'slug' => 'pismanlik-zammi-hesaplama',
    'name' => 'Pişmanlık Zammı ve Gecikme Faizi Hesaplama',
    'short_desc' => 'Pişmanlıkla verilen beyannamede pişmanlık zammı (VUK md. 371), ikmalen ya da re\'sen tarhiyatta gecikme faizi (VUK md. 112); her ay kendi oranıyla.',
    'category' => 'faiz-ve-gecikme',
    'icon' => 'clock',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Vergi ziyaını kendiliğinden bildiren mükellefe vergi ziyaı cezası kesilmez; karşılığında geç ödenen vergiye pişmanlık zammı (VUK md. 371) eklenir. İkmalen ya da re\'sen tarhiyatta ise gecikme faizi (VUK md. 112) uygulanır.',
    'content' => <<<'HTML'
<h2>Pişmanlık zammı nedir?</h2>
<p>Vergi Usul Kanunu'nun 371. maddesi, beyana dayanan vergilerde vergi ziyaına yol açan mükellefin bu durumu kendiliğinden vergi dairesine bildirmesi halinde vergi ziyaı cezası kesilmemesini düzenler. Buna "pişmanlık ve ıslah" denir. Cezanın kesilmemesinin karşılığında, geç ödenen vergiye <strong>pişmanlık zammı</strong> eklenir. Zammın oranı 6183 sayılı Kanun'un 51. maddesindeki gecikme zammı oranıdır: 27.11.2026'dan itibaren aylık <strong>%3,2</strong> (12028 sayılı Cumhurbaşkanı Kararı), 13.11.2025–26.11.2026 arasında aylık %3,7, 21.05.2024–12.11.2025 arasında aylık %4,5.</p>
<p>Pişmanlık zammı, verginin normal vade tarihinden ödendiği güne kadar geçen her ay için ayrı ayrı hesaplanır. Gecikme zammından farklı olarak <strong>ay kesirleri tam ay sayılır</strong>; bir günlük gecikme bile bir aylık zam doğurur.</p>

<h2>Pişmanlıktan yararlanmanın şartları</h2>
<ul>
<li>Pişmanlık dilekçesi, vergi ziyaına ilişkin olarak herhangi bir <strong>ihbarda bulunulmadan önce</strong> verilmelidir.</li>
<li>Mükellef nezdinde <strong>vergi incelemesine başlanmamış</strong> ve durum <strong>takdir komisyonuna sevk edilmemiş</strong> olmalıdır.</li>
<li>Pişmanlıkla verilen beyanname üzerine tahakkuk eden vergi ve pişmanlık zammı, dilekçenin verilmesini izleyen <strong>15 gün içinde</strong> ödenmelidir. Bu sürede eksik veya yanlış kayıtlar da düzeltilmelidir.</li>
<li>Vergi idaresinin ön tespiti üzerine mükellef izaha davet edilmişse, pişmanlık yolu VUK md. 370'teki izaha davet süresi ve şartlarıyla sınırlıdır; bu süre geçtikten sonra verilen dilekçe kendiliğinden haber verme sayılmaz.</li>
<li>Emlak vergisinde pişmanlık hükümleri uygulanmaz.</li>
</ul>
<p>Pişmanlık yalnızca vergi ziyaı cezasını kaldırır. Beyannamenin süresinde verilmemesi nedeniyle <strong>usulsüzlük cezası kesilir</strong>. Şartlardan biri yerine getirilmezse, örneğin vergi 15 gün içinde ödenmezse, pişmanlık hükümleri uygulanmaz: vergi ikmalen tarh edilir, normal vadeden itibaren <strong>gecikme faizi</strong> hesaplanır ve vergi ziyaı cezası %50 oranında kesilir.</p>

<h2>Pişmanlık zammı nasıl hesaplanır?</h2>
<ol>
<li>Normal vade tarihi, verginin kanuni süresinde ödenmesi gereken son gündür (ör. KDV için beyan ayının 28'i).</li>
<li>Aylık dönemler vade gününe bağlı takvim aylarıdır: vade 26.08 ise ilk dönem 27.08–26.09, ikincisi 27.09–26.10'dur. Ayda o gün yoksa ayın son günü alınır.</li>
<li>Ödemenin düştüğü dönem, kaç günü geçmiş olursa olsun tam ay sayılır.</li>
<li>Her dönemin oranı, o dönemin <strong>ilk gününde</strong> yürürlükte olan aylık orandır. Oran ay içinde değişirse o dönemin tamamına eski oran uygulanır; yeni oran sonraki dönemden başlar.</li>
<li>Dönem oranları toplanır, toplam oran vergi aslıyla çarpılır ve sonuç kuruşa yuvarlanır.</li>
</ol>
<p><code>Pişmanlık zammı = Vergi × (dönem oranlarının toplamı) / 100</code></p>
<p>Ödeme tarihi girilmezse araç, pişmanlık beyan tarihini izleyen 15. günü (tatile denk gelirse VUK md. 18'e göre ilk iş gününü) son ödeme günü kabul eder ve zammı bu güne göre bulur. Son günden önce bir ay sınırı geçiliyorsa, o sınıra kadar yapılacak ödemenin daha düşük zammı ayrıca gösterilir.</p>

<h2>Örnek: GİB rehberindeki hesap</h2>
<p>GİB'in Pişmanlıkla Beyan Rehberi'ndeki (Ağustos 2024) örnekte normal vade <strong>26.08.2024</strong>, 15 günlük ödeme süresinin son günü <strong>30.10.2024</strong>'tür. Süre 27.08–26.09, 27.09–26.10 ve 27.10–26.11 dönemlerine düşer; üçüncü dönem kesir olduğu halde tam ay sayılır ve zam <strong>3 × %4,5 = %13,5</strong> olur. Ödeme 24.10.2024'te yapılırsa süre iki ayda kalır ve zam %9'a iner.</p>

<h2>Örnek: oran değişikliği içeren hesap</h2>
<p>Normal vadesi <strong>28.10.2025</strong> olan <strong>100.000,00 TL</strong> KDV için <strong>20.01.2026</strong>'da pişmanlıkla beyanname verilsin. Son ödeme günü 15 gün sonrası, <strong>04.02.2026</strong>'dır.</p>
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
<p>İlk dönem 29.10.2025'te başladığı için, oran 13.11.2025'te %3,7'ye inmiş olsa da bu dönemin tamamına %4,5 uygulanır. Vergi son gün ödenirse toplam 115.600,00 TL ödenir. Ödeme 27.01.2026'da yapılırsa dördüncü döneme girilmez; zam %11,9 = 11.900,00 TL olur.</p>

<h2>Gecikme faizi (VUK md. 112/3)</h2>
<p>İkmalen, re'sen veya idarece tarh edilen vergilerde, verginin normal vade tarihinden itibaren gecikme faizi hesaplanır. Faiz, tarhiyat dava konusu yapılmamışsa <strong>tahakkuk tarihine</strong>, dava açılmışsa <strong>yargı organı kararının tebliğ tarihine</strong>, davadan veya kanun yolundan vazgeçilmişse <strong>vazgeçme dilekçesinin verildiği tarihe</strong> kadar işler. Oran yine 6183 md. 51'deki gecikme zammı oranıdır; ancak <strong>ay kesirleri dikkate alınmaz</strong>, yalnız tamamlanan aylar sayılır.</p>
<p>Örnek: normal vadesi <strong>28.04.2025</strong> olan <strong>100.000,00 TL</strong> vergi için ikmalen tarhiyat <strong>10.02.2026</strong>'da tahakkuk etsin. Süre 9 ay 13 gündür; 13 gün atılır. İlk yedi dönem (son dönem 29.10.2025'te başladığı için) %4,5, sonraki iki dönem %3,7 ile hesaplanır: 7 × 4,5 + 2 × 3,7 = <strong>%38,9</strong>, gecikme faizi <strong>38.900,00 TL</strong>.</p>

<h2>Gecikme zammından farkı</h2>
<ul>
<li><strong>Gecikme zammı</strong> (6183 md. 51), vadesi geçmiş ve ödenmemiş amme alacağına vade sonrasından ödeme gününe kadar uygulanır; ay kesri için günlük oran kullanılır. Bunun için <a href="/araclar/gecikme-zammi-hesaplama">Gecikme Zammı Hesaplama</a> aracını kullanın.</li>
<li><strong>Pişmanlık zammı</strong>, kendiliğinden beyan edilen vergide vadeden ödemeye kadar uygulanır ve ay kesri tam ay sayılır.</li>
<li><strong>Gecikme faizi</strong>, tarhiyatla ortaya çıkan vergide vadeden tahakkuka (ya da karar tebliğine) kadar uygulanır ve ay kesri atılır. Tahakkuktan sonra vadesinde ödenmeyen tutara ayrıca gecikme zammı işler.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Danıştay 4. Dairesinin E.2013/5168, K.2017/7036 sayılı kararında, pişmanlık zammının beyannamenin verildiği tarih esas alınarak ve ay kesri için günlük hesapla bulunması gerektiği görüşü yer almıştır. Bu karar yerleşik uygulama hâline gelmemiştir; vergi daireleri GİB rehberindeki yöntemi uygular ve araç da bu yöntemi esas alır.</li>
<li>Zam ve faiz yalnız vergi aslına uygulanır; usulsüzlük cezası ve diğer fer'i alacaklar matraha eklenmez.</li>
<li>Normal vade günü tatile denk gelmişse, VUK md. 18'e göre uzayan son günü vade olarak girin.</li>
<li>Tutarlar kuruşa yuvarlanır; dönem tutarlarının yuvarlama farkı tablonun son satırına eklenir. Kesin tutarı vergi dairesi hesaplar.</li>
</ul>

<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> md. 112, 344, 370 ve 371; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Kanun</a> md. 51; Cumhurbaşkanı kararları (8484 sayılı: 21.05.2024 %4,5; 10556 sayılı: 13.11.2025 %3,7; 12028 sayılı: 27.11.2026 %3,2). Hesap yöntemi: Gelir İdaresi Başkanlığı, Pişmanlıkla Beyan Rehberi (Ağustos 2024, Örnek 2); ay içi oran değişikliğinde dönem oranı için Tahsilat Genel Tebliği (Seri: A Sıra No: 1) kıyasen. Oran tarihçesi gecikme zammı aracıyla ortaktır; yeni bir Cumhurbaşkanı kararı yayımlandığında güncellenir. Kaynak ve son kontrol tarihi: 01.12.2026. Sonuç bilgilendirme amaçlıdır.</p>
HTML,
    'faq' => [
        ['q' => 'Pişmanlık zammında ay kesri nasıl hesaplanır?', 'a' => 'Ay kesri tam ay sayılır. Normal vadeden sonraki her aylık dönem vade gününe bağlıdır; ödeme bir dönemin ilk gününde bile yapılsa o dönem için tam aylık oran uygulanır.'],
        ['q' => 'Oran ay içinde değişirse hangi oran uygulanır?', 'a' => 'Her aylık dönemin oranı o dönemin ilk gününde yürürlükteki orandır. Örneğin 29.10.2025–28.11.2025 dönemine, oran 13.11.2025\'te %3,7\'ye inmiş olsa da %4,5 uygulanır.'],
        ['q' => 'Pişmanlık zammı beyan tarihine mi, ödeme tarihine mi hesaplanır?', 'a' => 'Uygulamada ödeme tarihine kadar hesaplanır; vergi dairesi tahakkuku 15 günlük ödeme süresinin son gününe göre yapar, daha erken ödemede zam düzeltilir. Danıştay 4. Dairesinin beyan tarihini esas alan aykırı bir kararı bulunmakla birlikte uygulama değişmemiştir.'],
        ['q' => 'Pişmanlıkla beyan edilen vergi 15 gün içinde ödenmezse ne olur?', 'a' => 'Pişmanlık hükümlerinden yararlanılamaz. Vergi ikmalen tarh edilir, normal vadeden itibaren gecikme faizi hesaplanır ve vergi ziyaı cezası %50 oranında kesilir.'],
        ['q' => 'Gecikme faizinde ay kesri hesaba katılır mı?', 'a' => 'Hayır. VUK md. 112\'ye göre gecikme faizinin hesabında ay kesirleri dikkate alınmaz; yalnız tamamlanan aylar sayılır.'],
        ['q' => 'Pişmanlıkla beyanda usulsüzlük cezası kesilir mi?', 'a' => 'Evet. Pişmanlık yalnız vergi ziyaı cezasını kaldırır; beyannamenin süresinde verilmemesi nedeniyle usulsüzlük cezası kesilir.'],
    ],
    // Pişmanlık ödeme süresi (yasal; formül param.pismanlik_odeme_suresi ile okur).
    'settings' => [
        ['pismanlik_odeme_suresi', '15', 'Pişmanlık beyanını izleyen ödeme süresi (gün, VUK md. 371/1-4)', 60],
    ],
];
