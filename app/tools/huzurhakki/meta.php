<?php
declare(strict_types=1);

return [
    'slug' => 'huzur-hakki-hesaplama',
    'name' => 'Huzur Hakkı Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'users',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Yönetim kurulu üyelerine ödenen huzur hakkı Gelir Vergisi Kanunu\'na göre ücrettir ve ücret gibi vergilenir; gelir ve damga vergisi, asgari ücret istisnası ve varsa SGK kesintisi brütten nete ya da netten brüte hesaplanır.',
    'content' => <<<'HTML'
<h2>Huzur hakkı nasıl vergilendirilir?</h2>
<p>Anonim şirketlerde yönetim kurulu üyelerine, tutarı esas sözleşmede veya genel kurul kararında belirlenmek şartıyla huzur hakkı ödenebilir (TTK md. 394). Gelir Vergisi Kanunu'nun 61. maddesi (fıkra 3, bent 4) yönetim ve denetim kurulu başkan ve üyelerine bu sıfatları nedeniyle ödenen para, ayın ve menfaatleri açıkça <strong>ücret</strong> sayar; ödemenin "huzur hakkı" adıyla yapılması bu niteliği değiştirmez. Bu nedenle huzur hakkı, ödeyen şirket tarafından GVK md. 94/1 uyarınca ücret tarifesiyle (GVK md. 103) kümülatif olarak gelir vergisi kesintisine ve 488 sayılı Damga Vergisi Kanunu'na ekli (1) sayılı tablonun IV-1-b fıkrası uyarınca binde 7,59 damga vergisine tabi tutulur; muhtasar ve prim hizmet beyannamesiyle beyan edilir.</p>
<p>Huzur hakkına GVK md. 23/18'deki <strong>asgari ücret gelir vergisi istisnası</strong> ve DVK'ya ekli (2) sayılı tablodaki <strong>asgari ücret damga vergisi istisnası</strong> da uygulanır. Bunu yönetim ve denetim kurulu üyelerine ödenen huzur hakkı için doğrudan söyleyen özelge Bolu Defterdarlığı Gelir Müdürlüğü'nün 18.05.2023 tarihli, E-68509125-120.03[2022/18]-10124 sayılı özelgesidir (oda yönetim ve denetim kurulu üyeleri; anonim şirket yönetim kurulu üyelerine ödenen huzur hakkı da aynı hükümle ücret sayılır). Limited şirket ortaklarına ödenen huzur hakkı için de aynı sonuçta bir özelge vardır (İstanbul VDB, 22.05.2023, E-62030549-125-562790). GVK md. 23/18'e göre istisna nedeniyle alınmayan vergi, aylık asgari ücret üzerinden hesaplanan vergiyi aşamaz; birden fazla işverenden ücret alanlarda istisna yalnız en yüksek ücrete uygulanır. Bu durumda araçtaki istisna işaretini kaldırın.</p>

<h2>Hesaplama adımları</h2>
<ol>
<li>SGK primine tabiyse: SGK işçi payı = prime esas kazanç × %14, işsizlik işçi payı = × %1 (tavan dahilinde).</li>
<li>GV matrahı = brüt huzur hakkı − SGK ve işsizlik işçi payları.</li>
<li>Hesaplanan GV = tarife(önceki kümülatif matrah + bu ödeme) − tarife(önceki kümülatif matrah).</li>
<li>GV istisnası = asgari ücretin ödeme ayındaki vergisi; damga istisnası = brüt asgari ücret × binde 7,59. İstisna, hesaplanan vergiyi aşamaz.</li>
<li>Net = brüt − SGK ve işsizlik payları − gelir vergisi − damga vergisi.</li>
</ol>
<p>Netten brüte hesapta araç, istenen nete kuruşu kuruşuna ulaşan en küçük brütü bulur. Hesap, sitedeki <a href="/araclar/maas-hesaplama">Maaş Hesaplama</a> aracıyla aynı bordro motorunu kullanır.</p>

<h2>Örnek hesaplama</h2>
<p>Ocak 2026'da yıl içindeki ilk ödeme olarak 50.000 TL brüt huzur hakkı alan, şirkette hizmet akdiyle çalışmayan bir yönetim kurulu üyesi:</p>
<table>
<tbody>
<tr><td>Gelir vergisi matrahı</td><td>50.000,00 TL</td></tr>
<tr><td>Hesaplanan gelir vergisi (%15)</td><td>7.500,00 TL</td></tr>
<tr><td>Asgari ücret GV istisnası (Ocak)</td><td>4.211,33 TL</td></tr>
<tr><td>Gelir vergisi kesintisi</td><td>3.288,67 TL</td></tr>
<tr><td>Damga vergisi (379,50 − 250,70)</td><td>128,80 TL</td></tr>
<tr><td><strong>Net ödenecek</strong></td><td><strong>46.582,53 TL</strong></td></tr>
</tbody>
</table>
<p>İstisna uygulanmasaydı gelir vergisi 7.500,00 TL, damga vergisi 379,50 TL ve net 42.120,50 TL olurdu. Aynı üye şirkette hizmet akdiyle çalışıyor ve huzur hakkı prime tabi tutuluyorsa SGK işçi payı 7.000,00 TL ve işsizlik payı 500,00 TL düşülür, net 40.207,53 TL olur; işveren payları (imalat sanayiinde 5 puanlık teşvikle %16,75 ve %2) eklendiğinde şirket maliyeti 59.375,00 TL'dir. İmalat dışı sektörlerde 2026 teşviki 2 puandır; araçta "İmalat dışı — 2 puan" seçildiğinde işveren SGK payı %19,75 olur ve maliyet 60.875,00 TL'ye çıkar.</p>
<p>Netten brüte örnek: Mart ayında, öncesinde 100.000 TL kümülatif matrahı bulunan üyeye 40.000 TL net ödenmek istenirse brüt 42.186,07 TL olur; gelir vergisi 2.116,58 TL ve damga vergisi 69,49 TL kesilir.</p>

<h2>SGK primi kesilir mi?</h2>
<p>Huzur hakkının prime tabi olup olmadığı üyenin sigortalılık durumuna bağlıdır.</p>
<ul>
<li><strong>Şirket ortağı olmayan ve şirkette hizmet akdiyle çalışmayan üye:</strong> prim kesilmez (araçta varsayılan). 5510 sayılı Kanun md. 4/1-a yalnız hizmet akdiyle çalışanları, md. 4/1-b-3 ise anonim şirketlerin yönetim kurulu üyesi olan <strong>ortaklarını</strong> sigortalı sayar; ortak olmayan, hizmet akdi bulunmayan üye bu sıfatla sigortalı değildir. SGK'nın 2013/11 sayılı Sigortalılık İşlemleri Genelgesi (§1.21 ve §1.24) seçimle gelen dernek ve kooperatif yönetim ve denetim kurulu üyelerinin, aralarındaki ilişki vekâlet akdine dayandığı için sigortalı sayılmayacağını ve "huzur hakkı veya sair bir ad altında ücret almaları akdin niteliğini değiştirmeyecektir" der. Genel kurulca seçilen anonim şirket yönetim kurulu üyesi için aynı gerekçe kıyas yoluyla uygulanır; SGK'nın anonim şirketlere özgü bir yazısı yoktur.</li>
<li><strong>Ortak olan üye:</strong> 5510 md. 4/1-b-3 kapsamında kendi primini öder; md. 53/2'ye göre ortağı olduğu işyerinden 4/1-a kapsamında bildirilemez. Huzur hakkından ayrıca prim kesilmez.</li>
<li><strong>Şirkette 4/1-a kapsamında hizmet akdiyle çalışan üye:</strong> SGK'nın bu durumdaki huzur hakkına ilişkin yayımlanmış bir görüşü yoktur. Uygulamada, 5510 md. 80/1-a-2'deki "prim, ikramiye ve bu nitelikteki her çeşit istihkak" ifadesine dayanılarak prime esas kazanca katıldığı görüşü yaygındır; 2013/11 Genelgesi'nin vekâlet gerekçesi ise tersini düşündürür. Araç bu hesabı yalnız siz "Kesilir" seçeneğini işaretlerseniz yapar; bu bir kullanıcı tercihidir, işvereninizin ve SGK'nın uygulamasıyla teyit edin. Hesap yapılırsa aynı ayın ücretiyle birlikte SGK tavanını aşan kısım prime tabi tutulmaz.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Huzur hakkı her ay ödeniyorsa kümülatif matrah her ay artar ve vergi dilimi yükselebilir. Araç, sonraki ödemede kullanmanız için yeni kümülatif matrahı gösterir.</li>
<li>Aynı şirket üyeye ücret de ödüyorsa huzur hakkı o ayın ücretiyle birlikte bordrolanır; istisna o ay ücrette kullanıldıysa huzur hakkında tekrar uygulanmaz.</li>
<li>Prim kesildiğinde işveren SGK payına 5510 md. 81/1-ı'daki Hazine teşviki uygulanabilir: araçta "İmalat dışı — 2 puan" ya da "İmalat sanayii — 5 puan" seçin (2026 değerleri; teşvik şartlarını, ör. prim borcu bulunmaması, işvereniniz sağlamalıdır).</li>
<li>Birden fazla işverenden ücret alanlarda yıllık beyanname yükümlülüğü doğabilir (GVK md. 86/1-b).</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li>6102 sayılı TTK md. 394 (huzur hakkı).</li>
<li>2026 tutarları: asgari ücret istisnası için Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>), gelir vergisi tarifesi için 332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 23/18 (asgari ücret istisnası), 61/2 ve 61/3-4 (huzur hakkı ücrettir), 94/1, 103: <a href="https://www.mevzuat.gov.tr/MevzuatMetin/1.4.193.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li>488 sayılı DVK ekli (1) sayılı tablo IV-1-b (huzur hakkı, binde 7,59) ve (2) sayılı tablo (asgari ücret istisnası): <a href="https://www.turmob.org.tr/arsiv/mbs/pratikBilgiler/damga_vergisi-2023.pdf" rel="noopener">TÜRMOB damga vergisi tablosu</a></li>
<li>Bolu Defterdarlığı Gelir Müdürlüğü özelgesi, 18.05.2023, E-68509125-120.03[2022/18]-10124 (yönetim ve denetim kurulu üyelerinin huzur hakkına asgari ücret istisnaları): <a href="https://www.alomaliye.com/2023/05/18/huzur-hakki-olarak-odenen-ucretlerden-yapilan-gelir-vergisi-kesintisi/" rel="noopener">özelge metni</a>; limited şirket ortakları için İstanbul VDB özelgesi, 22.05.2023, E-62030549-125-562790.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 4/1-a, 4/1-b-3, 53/2, 80, 81/1-ı ve 82: <a href="https://www.mevzuat.gov.tr/MevzuatMetin/1.5.5510.pdf" rel="noopener">mevzuat.gov.tr</a></li>
<li>SGK 2013/11 sayılı Sigortalılık İşlemleri Genelgesi (güncel metin) §1.21 ve §1.24: <a href="https://www.alomaliye.com/wp-content/uploads/2025/10/sgk-genelgesi-2013-11-guncel-2025.pdf" rel="noopener">genelge metni (PDF)</a></li>
</ul>
<p><strong>SGK primi değerlendirmesi:</strong> Şirket ortağı olmayan ve şirkette hizmet akdiyle çalışmayan üye 5510 md. 4'e göre bu sıfatla sigortalı sayılmaz. SGK 2013/11 Genelgesi seçimle gelen kurul üyelerinin huzur hakkının sigortalılık doğurmadığını dernek ve kooperatifler için açıkça söyler; anonim şirket için aynı gerekçe kıyas yoluyla uygulanır. Şirkette 4/a kapsamında çalışan üyenin huzur hakkının prime esas kazanca girip girmediğine ilişkin SGK'nın yayımlanmış görüşü yoktur; araç bu durumu yalnız siz "Kesilir"i seçerseniz hesaplar. Son kontrol: 02.12.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Huzur hakkından hangi vergiler kesilir?', 'a' => 'Huzur hakkı GVK md. 61\'e göre ücret sayıldığından ücret tarifesiyle gelir vergisi ve binde 7,59 damga vergisi kesilir. Asgari ücret gelir ve damga vergisi istisnaları da uygulanabilir. 2026 Ocak ayında ilk ödeme olarak verilen 50.000 TL brüt huzur hakkının neti 46.582,53 TL\'dir.'],
        ['q' => 'Huzur hakkına asgari ücret istisnası uygulanır mı?', 'a' => 'Uygulanır. Bolu Defterdarlığı Gelir Müdürlüğü\'nün 18.05.2023 tarihli, E-68509125-120.03[2022/18]-10124 sayılı özelgesi yönetim ve denetim kurulu üyelerine ödenen huzur hakkına GVK md. 23/18 ve DVK (2) sayılı tablodaki asgari ücret istisnalarının uygulanacağını belirtir (limited şirket ortakları için İstanbul VDB, 22.05.2023, E-62030549-125-562790). Üye aynı dönemde başka işverenden daha yüksek ücret alıyorsa istisna yalnız o ücrete uygulanır.'],
        ['q' => 'Huzur hakkından SGK primi kesilir mi?', 'a' => 'Şirket ortağı olmayan ve şirkette hizmet akdiyle çalışmayan üye 5510 md. 4\'e göre bu sıfatla sigortalı sayılmaz; SGK 2013/11 Genelgesi seçimle gelen kurul üyelerinin huzur hakkının sigortalılık doğurmadığını dernek ve kooperatifler için açıkça söyler, anonim şirkette aynı gerekçe kıyasla uygulanır. Ortak olan üye primini 4/1-b kapsamında kendisi öder. Şirkette 4/a kapsamında çalışan üye için SGK\'nın yayımlanmış görüşü yoktur; araç bu durumu yalnız "Kesilir" seçilirse hesaplar, sonucu işvereninizle teyit edin.'],
        ['q' => 'Kümülatif matrah alanına ne yazmalıyım?', 'a' => 'Aynı yıl içinde bu şirketten daha önce aldığınız huzur hakkı ve ücretlerin gelir vergisi matrahları toplamını yazın. İlk ödemede boş bırakın. Araç her hesaptan sonra yeni kümülatif matrahı gösterir.'],
        ['q' => 'Huzur hakkında işveren SGK teşviki uygulanır mı?', 'a' => 'Huzur hakkı prime tabi tutuluyorsa işveren SGK payına 5510 md. 81/1-ı\'deki Hazine teşviki uygulanabilir: 2026\'da imalat sanayiinde 5, diğer sektörlerde 2 puan. 50.000 TL brüt huzur hakkında şirket maliyeti teşviksiz 61.875,00 TL, 2 puanla 60.875,00 TL, 5 puanla 59.375,00 TL\'dir.'],
        ['q' => 'Netten brüte nasıl hesaplanır?', 'a' => '"Net" seçeneğini işaretleyip üyenin eline geçecek tutarı girin. Araç bordro motoruyla istenen nete ulaşan en küçük brütü bulur; örneğin Mart ayında 100.000 TL kümülatif matrahla 40.000 TL net için brüt 42.186,07 TL\'dir.'],
    ],
];
