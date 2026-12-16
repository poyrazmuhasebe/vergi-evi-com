<?php
declare(strict_types=1);

return [
    'slug' => 'kar-dagitimi-hesaplama',
    'name' => 'Kâr Dağıtımı ve Temettü Stopajı Hesaplama',
    'short_desc' => 'Temettü dağıtımında dağıtılabilir kâr, birinci ve ikinci tertip yedek akçe, %15 kâr payı stopajı ve gerçek kişi ortağın yıllık beyanı.',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'chart',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Ortaklara kâr payı dağıtılabilmesi için önce dönem kârından vergiler ve kanuni yedek akçeler ayrılır, ardından ortak türüne göre kâr payı stopajı kesilir; gerçek kişi ortak yıllık beyanda vergi öder ya da geri alır.',
    'content' => <<<'HTML'
<h2>Kâr dağıtımı nasıl hesaplanır?</h2>
<p>Bir sermaye şirketinin ortaklarına kâr payı (temettü) dağıtabilmesi için önce dönem kârından vergiler ve kanuni yedek akçeler ayrılır. Araç bu sırayı izler ve iki bölümden oluşur: şirket tarafında dağıtılabilir kâr ile ortak başına stopaj, gerçek kişi ortak tarafında ise yıllık gelir vergisi beyanı.</p>
<ol>
<li><strong>Vergi sonrası kâr:</strong> Ticari bilanço kârından o yılın kurumlar vergisi düşülür. Vergiyi biliyorsanız tutarı girin; bilmiyorsanız araç ticari kâr üzerinden %25 genel oranla tahmini bir tutar kullanır. Kanunen kabul edilmeyen giderler, istisnalar ve mali zararlar matrahı değiştirdiği için kesin tutarı <a href="/araclar/kurumlar-vergisi-hesaplama">Kurumlar Vergisi Hesaplama</a> aracıyla bulabilirsiniz.</li>
<li><strong>Geçmiş yıl zararları:</strong> Bilançoda kapatılmamış zararlar varsa önce bunlar kârdan karşılanır; kalan tutar yedek akçe ve dağıtım için esas alınır.</li>
<li><strong>1. tertip yedek akçe:</strong> Esas kârın %5'i, genel kanuni yedek akçe ödenmiş sermayenin %20'sine ulaşıncaya kadar ayrılır (TTK md. 519/1). Mevcut yedek akçeyi girerseniz araç kalan sınırı dikkate alır.</li>
<li><strong>Kâr payı ve 2. tertip yedek akçe:</strong> Pay sahiplerine ödenmiş sermayenin %5'i oranında kâr payı ödendikten sonra, kârdan pay alacak kişilere dağıtılacak tutarın %10'u da genel kanuni yedek akçeye eklenir (TTK md. 519/2-c). "Tamamı" seçeneğinde araç brüt kâr payını, kâr payı ile 2. tertip yedek akçenin toplamı dağıtılabilir kâra eşit olacak şekilde bulur. Araç yaygın uygulamayı izler ve %10'u sermayenin %5'ini aşan kâr payı üzerinden hesaplar; öğretide azınlıkta kalan bir görüş ise %10'un, birinci kâr payı dahil dağıtılacak toplam tutar üzerinden hesaplanması gerektiğini savunur. Başlıca amacı başka işletmelere katılmak olan holding şirketlerinde 2. tertip yedek akçe ayrılmaz (TTK md. 519/4); bu şirketlerde 2. tertip satırını dikkate almayın.</li>
<li><strong>Stopaj:</strong> Brüt kâr payı ortakların pay oranına göre bölünür; gerçek kişi ve dar mükellef ortaklarda dağıtım tarihindeki oranla stopaj hesaplanır, tam mükellef kurum ortakta stopaj yapılmaz.</li>
</ol>

<h2>Kâr payı stopaj oranları</h2>
<table>
<thead><tr><th>Ortak türü</th><th>22.12.2021 – 21.12.2024</th><th>22.12.2024 ve sonrası</th></tr></thead>
<tbody>
<tr><td>Tam mükellef gerçek kişi</td><td>%10</td><td>%15</td></tr>
<tr><td>Dar mükellef gerçek kişi veya kurum (Türkiye'de iş yeri ya da daimi temsilcisi aracılığıyla elde etmeyen)</td><td>%10</td><td>%15</td></tr>
<tr><td>Tam mükellef kurum</td><td>Stopaj yok</td><td>Stopaj yok</td></tr>
</tbody>
</table>
<p>Oran, kârın elde edildiği yıla göre değil kâr payının nakden veya hesaben ödendiği (dağıtıldığı) tarihe göre belirlenir. %15 oranı 9286 sayılı Cumhurbaşkanı Kararı ile Resmî Gazete'de yayımlandığı 22.12.2024 tarihinden itibaren dağıtılan kâr paylarına uygulanır; önceki %10 oranı 4936 sayılı Karar ile 22.12.2021'den itibaren geçerliydi. Kârın sermayeye eklenmesi kâr dağıtımı sayılmaz ve stopaja tabi değildir. Dar mükelleflerde çifte vergilendirmeyi önleme anlaşmasında daha düşük bir oran varsa mukimlik belgesiyle anlaşma oranı uygulanır. Stopajsız dağıtım yalnız tam mükellef kurum ortaklar içindir: gelir ve kurumlar vergisinden muaf olanlara dağıtılan kâr payından da aynı oranda stopaj yapılır (GVK md. 94/6-b-i, KVK md. 15/2). Araçta böyle bir ortağı, aynı oranda stopaj hesaplandığı için "Gerçek kişi" türüyle girebilirsiniz.</p>

<h2>Gerçek kişi ortak kâr payını beyan eder mi?</h2>
<p>Tam mükellef kurumlardan elde edilen kâr paylarının yarısı gelir vergisinden istisnadır (GVK md. 22/3). Beyan sınırı (GVK md. 86/1-c) "vergiye tâbi gelir toplamına" uygulanır: kâr payının kalan yarısı, tevkif suretiyle vergilendirilmiş diğer menkul ve gayrimenkul sermaye iratları (ör. stopajı kesilmiş işyeri kirası, brüt tutarıyla) ve beyana tabi diğer gelirler (serbest meslek kazancı, ticari kazanç vb.) birlikte toplanır. Bu toplam ücret dışı gelirler tarifesinin ikinci dilim tutarını aşıyorsa kâr payı ve bu iratlar diğer gelirlerle birlikte yıllık beyannameyle beyan edilir; aşmıyorsa kâr payı beyana girmez ve kesilen stopaj nihai vergi olur. Gelir İdaresi Başkanlığının kira geliri ve menkul sermaye iradı rehberlerindeki örnekler de bu toplamı esas alır. Araç ücreti bu toplama katmaz; ücret ayrı tarifeye tabidir ve birden fazla işverenden alınan, beyanı gereken ücret varsa sonucu ayrıca değerlendirmek gerekir. Beyan edildiğinde stopajın yalnızca beyana giren yarıya isabet eden kısmı değil, brüt kâr payı üzerinden kesilen tamamı hesaplanan vergiden mahsup edilir.</p>
<table>
<thead><tr><th>Gelir yılı</th><th>Beyan sınırı (istisna sonrası kalan)</th><th>Bu sınıra karşılık gelen brüt kâr payı</th></tr></thead>
<tbody>
<tr><td>2025</td><td>330.000 TL</td><td>660.000 TL</td></tr>
<tr><td>2026</td><td>400.000 TL</td><td>800.000 TL</td></tr>
</tbody>
</table>
<p>Araç sınırı sabit yazmaz; seçilen yılın gelir vergisi tarifesinden okur. Stopajı kesilmiş diğer kira veya menkul sermaye iratlarınızı ayrı alana brüt tutarıyla yazın; sınır kontrolüne brüt tutar katılır. Beyana girdiğinde kira geliri gider düşüldükten sonra safi tutarıyla matraha eklenir: araç varsayılan olarak %15 götürü gideri uygular (brüt kiranın %85'i matraha girer); gerçek gider yöntemini seçtiyseniz safi tutarı ayrı alana yazabilir, menkul sermaye iradı için "gider yok" seçeneğini kullanabilirsiniz. Mevduat faizi, repo ve yatırım fonu gelirleri gibi stopajla nihai olarak vergilendirilen ve beyan edilmeyen gelirler bu alana yazılmaz. Ücret dışındaki diğer gelirleri (serbest meslek, ticari kazanç vb.) "beyana tabi diğer gelirler" alanına safi tutarıyla yazın; bunlar sınır kontrolüne katılır, sınır aşılırsa matraha eklenir ve vergi toplam matrah üzerinden artan oranlı tarifeyle hesaplanır.</p>
<p>Örneğin 2026'da 600.000 TL brüt kâr payı (istisna sonrası 300.000 TL, stopaj 90.000 TL) ve 200.000 TL serbest meslek kazancı (kesilen stopaj 20.000 TL) olan ortakta toplam 500.000 TL, 400.000 TL sınırını aştığı için kâr payı da beyan edilir. Matrah 500.000 TL, hesaplanan vergi 190.000 × %15 + 210.000 × %20 + 100.000 × %27 = 97.500 TL'dir; 90.000 + 20.000 = 110.000 TL kesinti mahsup edilince 12.500 TL alacak doğar. Aynı ortağın kâr payı 200.000 TL, serbest meslek kazancı 100.000 TL olsaydı toplam 200.000 TL sınırın altında kalır ve kâr payı beyannameye eklenmezdi.</p>
<p>Stopajlı kira örneği (2026): 1.000.000 TL brüt kâr payı (stopaj 150.000 TL) ve 200.000 TL stopajlı işyeri kirası (stopaj 40.000 TL) olan ortakta sınır kontrolü 500.000 + 200.000 = 700.000 TL'dir. Götürü giderle kira matraha 170.000 TL olarak girer; matrah 670.000 TL, hesaplanan vergi 28.500 + 42.000 + 270.000 × %27 = 143.400 TL'dir. Kesilen 190.000 TL stopaj mahsup edilince 46.600 TL iade veya mahsup alacağı doğar.</p>

<h2>Formül</h2>
<ul>
<li>Net kâr = Ticari bilanço kârı − Kurumlar vergisi</li>
<li>1. tertip yedek akçe = (Net kâr − Geçmiş yıl zararı) × %5, en çok (Ödenmiş sermaye × %20 − Mevcut yedek akçe)</li>
<li>Dağıtılabilir kâr = Net kâr − Geçmiş yıl zararı − 1. tertip yedek akçe</li>
<li>2. tertip yedek akçe = (Brüt kâr payı − Ödenmiş sermaye × %5) × %10</li>
<li>Stopaj = Ortağın brüt kâr payı × Stopaj oranı; Net kâr payı = Brüt − Stopaj</li>
<li>Ortak tarafında: Sınır kontrolü = Brüt kâr payı × %50 + Stopajı kesilmiş diğer kira/menkul sermaye iratları (brüt) + Beyana tabi diğer gelirler (ücret hariç)</li>
<li>Sınır aşılırsa: Matrah = Brüt kâr payı × %50 + İratların safi tutarı (götürü giderde brüt × %85) + Diğer gelirler; Ödenecek = Tarifeye göre vergi − Kesilen stopajların ve kesintilerin tamamı</li>
</ul>

<h2>Örnek hesaplama</h2>
<p><strong>Şirket tarafı:</strong> Ticari bilanço kârı 1.000.000 TL, kurumlar vergisi 250.000 TL, geçmiş yıl zararı yok, ödenmiş sermaye 1.000.000 TL ve mevcut yedek akçe yok. Vergi sonrası kâr 750.000 TL'dir.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Vergi sonrası net kâr</td><td>750.000,00 TL</td></tr>
<tr><td>1. tertip yedek akçe (750.000 × %5)</td><td>−37.500,00 TL</td></tr>
<tr><td>Dağıtılabilir kâr</td><td>712.500,00 TL</td></tr>
<tr><td>Brüt kâr payı (tamamı dağıtılırsa)</td><td>652.272,73 TL</td></tr>
<tr><td>2. tertip yedek akçe ((652.272,73 − 50.000) × %10)</td><td>60.227,27 TL</td></tr>
</tbody>
</table>
<p>Şirketin biri gerçek kişi, diğeri tam mükellef kurum olan %50'şer paylı iki ortağı varsa her birine 326.136,36 TL brüt kâr payı düşer. Gerçek kişi ortaktan %15 oranında 48.920,45 TL stopaj kesilir ve ortağa 277.215,91 TL net ödenir; kurum ortağa stopajsız 326.136,36 TL ödenir. Bu gerçek kişi ortağın 2026 için istisna sonrası kalan tutarı 163.068,18 TL olup 400.000 TL'yi aşmadığından kâr payını beyan etmesi gerekmez.</p>
<p><strong>Ortak tarafı (2026):</strong> Gerçek kişi ortak 1.000.000 TL brüt kâr payı almıştır. Kesilen stopaj 150.000 TL, eline geçen net tutar 850.000 TL'dir. Yarısı istisna olduğundan beyana tabi kısım 500.000 TL'dir; 400.000 TL'yi aştığı için beyan edilir. Ücret dışı tarifeye göre vergi 190.000 × %15 + 210.000 × %20 + 100.000 × %27 = 97.500 TL'dir. Kesilen 150.000 TL stopajın tamamı mahsup edildiğinde 52.500 TL iade veya mahsup alacağı doğar.</p>
<p>2025 gelirleri için 700.000 TL brüt kâr payında beyana tabi kısım 350.000 TL, 330.000 TL sınırını aşar; hesaplanan vergi 63.500 TL, kesilen 105.000 TL stopaj düşüldükten sonra alacak 41.500 TL olur.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kâr payı stopajı, dağıtımı yapan şirket tarafından ödeme ya da ortak cari hesabına kayıt ayını izleyen ayda muhtasar ve prim hizmet beyannamesiyle beyan edilir. Hesaben ödeme de stopajı doğurur.</li>
<li>Geçmiş yıl kârları sonradan dağıtılırsa oran dağıtım tarihine göre belirlenir; bu nedenle dağıtım tarihi alanını doldurun.</li>
<li>Limited şirketlerde yedek akçe kuralları TTK md. 610 atfıyla anonim şirketlerle aynıdır. Esas sözleşmede öngörülen ek yedek akçeler, yönetim kurulu üyelerine ve çalışanlara verilecek paylar ile kâr payı avansı araçta hesaba katılmaz.</li>
<li>Beyan sınırı aşıldığında hesaplanan vergiyi aşan stopaj iade veya mahsup yoluyla geri istenebilir; iade usulü ve istenen belgeler için başvurudan önce güncel Gelir İdaresi düzenlemesini kontrol edin.</li>
<li>Aynı yıl birden fazla şirketten kâr payı alan ortak, tüm tam mükellef kurum kâr paylarının toplamını tek tutar olarak girmelidir.</li>
<li>Sonuçlar bilgilendirme amaçlıdır; genel kurul kararından ve beyannameden önce mali müşavirinizle kontrol edin.</li>
</ul>

<p>Yönetim kurulu üyelerine ödenen huzur hakkının kesintileri için <a href="/araclar/huzur-hakki-hesaplama">huzur hakkı hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 519 (yedek akçeler), 523 (esas sözleşmedeki yedek akçeler), 610 (limited şirketlere uygulanması): <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.5.6102.pdf">mevzuat.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 22/3 (kâr payı istisnası), 86/1-c (beyan sınırı), 94/6-b-i (tevkifat), 103 (tarife): <a href="https://www.mevzuat.gov.tr/mevzuatmetin/1.4.193.pdf">mevzuat.gov.tr</a></li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 5/1-a (iştirak kazancı istisnası), 15/2 ve 30/3 (kâr dağıtımında tevkifat), 32 (oran).</li>
<li>9286 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241222.htm">RG 22.12.2024, sayı 32760</a>): <a href="https://www.resmigazete.gov.tr/eskiler/2024/12/20241222-15.pdf">resmigazete.gov.tr</a>; GİB açıklayıcı notu: <a href="https://cdn.gib.gov.tr/api/gibportal-file/file/getFileResources?objectKey=arsiv%2Ffileadmin%2Fmevzuatek%2Fck9286not.pdf">gib.gov.tr</a>; 4936 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2021/12/20211222.htm">RG 22.12.2021</a>).</li>
<li>329 ve 332 Seri No.lu Gelir Vergisi Genel Tebliğleri (2025 ve 2026 tarifeleri).</li>
</ul>
<p>Son kontrol tarihi 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında kâr payı stopajı yüzde kaç?', 'a' => 'Tam mükellef gerçek kişi ve dar mükellef ortaklara 22.12.2024 tarihinden itibaren dağıtılan kâr paylarında stopaj oranı %15\'tir (9286 sayılı Cumhurbaşkanı Kararı). Bu tarihten önce, 22.12.2021\'den itibaren yapılan dağıtımlarda oran %10\'du. Tam mükellef kurum ortağa yapılan dağıtımda stopaj yoktur.'],
        ['q' => 'Aldığım kâr payını beyan etmem gerekir mi?', 'a' => 'Tam mükellef şirketten alınan kâr payının yarısı istisnadır. Kalan yarı, stopajı kesilmiş diğer kira ve menkul sermaye iratları (brüt) ile beyana tabi diğer gelirlerinizle (serbest meslek, ticari kazanç vb.) birlikte 2026 için 400.000 TL\'yi (2025 için 330.000 TL\'yi) aşıyorsa beyan edilir; başka geliriniz yoksa 2026\'da brüt 800.000 TL\'nin üstündeki kâr payı beyana girer. Tek işverenden alınan ve beyanı gerekmeyen ücret bu toplama eklenmez. Sınır aşılmazsa kesilen stopaj nihai vergidir.'],
        ['q' => 'Beyan edersem kesilen stopajın tamamı mahsup edilir mi?', 'a' => 'Evet. Beyannameye yalnız kâr payının yarısı girse de brüt kâr payı üzerinden kesilen stopajın tamamı hesaplanan gelir vergisinden mahsup edilir. Bu nedenle beyan sonucunda çoğu zaman iade veya mahsup alacağı doğar; iade usulünü başvurudan önce kontrol edin.'],
        ['q' => '2. tertip yedek akçe nasıl hesaplanır?', 'a' => 'Pay sahiplerine ödenmiş sermayenin %5\'i kadar kâr payı ödendikten sonra, dağıtılacak kâr payının bu tutarı aşan kısmının %10\'u 2. tertip yedek akçe olarak ayrılır. Örneğin sermayesi 1.000.000 TL olan şirket 652.272,73 TL kâr payı dağıtırsa 2. tertip yedek akçe 60.227,27 TL olur. 1. tertipten farklı olarak bu ayırmanın sermayeye bağlı bir üst sınırı yoktur. Başlıca amacı başka işletmelere katılmak olan holding şirketlerinde 2. tertip yedek akçe ayrılmaz (TTK md. 519/4).'],
        ['q' => 'Şirket ortağı olan başka bir şirkete dağıtılan kârdan stopaj kesilir mi?', 'a' => 'Tam mükellef bir kuruma dağıtılan kâr payından stopaj kesilmez. Alan kurum bu tutarı iştirak kazancı istisnası kapsamında kurumlar vergisinden müstesna tutar (KVK md. 5/1-a). Dar mükellef kuruma ve gelir ya da kurumlar vergisinden muaf olanlara dağıtımda ise %15 stopaj yapılır (GVK md. 94/6-b-i, KVK md. 15/2).'],
        ['q' => 'Geçmiş yılların kârını bugün dağıtırsam hangi oran uygulanır?', 'a' => 'Stopaj oranı, kârın elde edildiği yıla göre değil kâr payının nakden veya hesaben ödendiği tarihe göre belirlenir. 2023 kârı 2026\'da dağıtılırsa %15 uygulanır.'],
    ],
    'settings' => [
        ['kardagitimi_stopaj_orani', '15', 'Kâr payı stopaj oranı, gerçek kişi ve dar mükellef ortak (%, GVK 94/6-b-i; 22.12.2024 sonrası dağıtımlar)', 69],
        ['kar_payi_istisna_orani', '50', 'Tam mükellef kurumlardan alınan kâr paylarında gelir vergisi istisnası (%, GVK md. 22/3)', 70],
        ['ttk_birinci_tertip_orani', '5', 'Birinci tertip yedek akçe oranı (yıllık kârın %\'si, TTK md. 519/1)', 71],
        ['ttk_yedek_akce_siniri', '20', 'Birinci tertip yedek akçe sınırı (ödenmiş sermayenin %\'si, TTK md. 519/1)', 72],
        ['ttk_ilk_kar_payi_orani', '5', 'Birinci kâr payı (ödenmiş sermayenin %\'si, TTK md. 519/2-c)', 73],
        ['ttk_ikinci_tertip_orani', '10', 'İkinci tertip yedek akçe oranı (%, TTK md. 519/2-c)', 74],
    ],
];
