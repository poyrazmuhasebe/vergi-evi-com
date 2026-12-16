<?php
declare(strict_types=1);

return [
    'slug' => 'vergi-cezasi-hesaplama',
    'name' => 'Vergi Cezası Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'shield',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Vergi ziyaı cezası ziyaa uğratılan vergiye oranla (1 kat, kaçakçılıkta 3 kat) bulunur; usulsüzlük ve özel usulsüzlük cezaları ise cetveldeki maktu tutarlardır. Tekerrür artırımı, 376. madde indirimi ve uzlaşma sınırı 2026 tutarlarıyla uygulanır.',
    'content' => <<<'HTML'
<h2>Vergi cezası nasıl hesaplanır?</h2>
<p>213 sayılı Vergi Usul Kanunu (VUK) vergi cezalarını iki ana gruba ayırır. <strong>Vergi ziyaı cezası</strong>, verginin zamanında veya eksiksiz tahakkuk ettirilmemesi hâlinde ziyaa uğratılan vergi üzerinden oranla hesaplanır. <strong>Usulsüzlük</strong> ve <strong>özel usulsüzlük cezaları</strong> ise şekil ve usul kurallarına uyulmamasının karşılığıdır; tutarları kanuna bağlı cetvellerde maktu olarak yer alır ve her yıl yeniden değerleme oranında artırılır. 2026 tutarları, 2025 yeniden değerleme oranı %25,49 uygulanarak VUK Genel Tebliği (Sıra No: 588) ile belirlenmiştir.</p>

<h2>Vergi ziyaı cezası (VUK md. 344)</h2>
<ul>
<li>Ziyaa uğratılan verginin <strong>1 katı</strong> kesilir.</li>
<li>Ziya, 359. maddedeki kaçakçılık fiilleriyle (sahte veya yanıltıcı belge, defter ve kayıtlarda hile) yapılmışsa <strong>3 kat</strong>, bu fiillere iştirak edenlere 1 kat uygulanır.</li>
<li>Kanuni süresi geçtikten sonra, inceleme başlamadan ve takdire sevk edilmeden kendiliğinden verilen beyannamelerde ceza <strong>%50</strong> oranında uygulanır. Pişmanlık şartlarına uyulursa (VUK md. 371) ceza hiç kesilmez; bunun yerine pişmanlık zammı ödenir.</li>
<li>Mükellefiyet tesis ettirmeden ticari, zirai veya mesleki faaliyette bulunularak ziyaa sebebiyet verilmişse ceza <strong>%50 artırılır</strong>.</li>
<li>Diğer vergilerde 300 TL'ye ulaşmayan ceza kesilmez; damga vergisinde ise kesilecek ceza her kâğıt için 150 TL'den az olamaz (md. 343). Araç damga vergisinde tek kâğıt varsayar.</li>
</ul>

<h2>2026 usulsüzlük cezaları (VUK md. 352)</h2>
<table>
<thead><tr><th>Mükellef grubu</th><th>I. derece</th><th>II. derece</th></tr></thead>
<tbody>
<tr><td>Sermaye şirketleri</td><td>35.000 TL</td><td>17.000 TL</td></tr>
<tr><td>Birinci sınıf tüccar ve serbest meslek erbabı</td><td>17.000 TL</td><td>8.700 TL</td></tr>
<tr><td>İkinci sınıf tüccarlar</td><td>8.700 TL</td><td>6.000 TL</td></tr>
<tr><td>Beyanname usulüyle gelir vergisine tabi diğerleri</td><td>6.000 TL</td><td>4.000 TL</td></tr>
<tr><td>Kazancı basit usulde tespit edilenler</td><td>4.000 TL</td><td>2.600 TL</td></tr>
<tr><td>Gelir vergisinden muaf esnaf</td><td>2.600 TL</td><td>1.700 TL</td></tr>
</tbody>
</table>
<p>Usulsüzlük re'sen takdiri gerektirirse ceza iki kat kesilir. Aynı takvim yılında aynı nevi usulsüzlük birden fazla yapılırsa ilki için tam ceza, sonrakilerin her biri için ilk cezanın dörtte biri kesilir (md. 337).</p>

<h2>Özel usulsüzlük cezaları (VUK md. 353)</h2>
<ul>
<li><strong>Fatura, gider pusulası, müstahsil ve serbest meslek makbuzu</strong> verilmemesi veya alınmaması: her belge için belgeye yazılması gereken tutarın %10'u; ilk tespitte 17.000 TL'den, sonraki tespitlerde 2 sayılı cetveldeki tutarlardan (35.000, 53.000, 70.000, 87.000 ve altıncı tespitten itibaren 170.000 TL) az olamaz. Her belge türü için yıllık üst sınır 17.000.000 TL'dir.</li>
<li><strong>Perakende satış fişi, ödeme kaydedici cihaz fişi, sevk irsaliyesi</strong> ve benzerleri: her belge için ilk tespitte 17.000 TL, sonraki tespitlerde aynı cetvel tutarları; tespit başına 1.700.000 TL, yıllık 17.000.000 TL üst sınır.</li>
<li>Vergi mükellefi olmayan kişilerin belge almaması: belge başına 8.700 TL, yıllık en fazla 87.000 TL.</li>
<li>Defterlerin işyerinde bulundurulmaması, günü gününe kayıt yapılmaması, levha asılmaması: her tespit için 3.000 TL.</li>
</ul>
<p>Belgeyi alması gereken kişi, belgenin düzenlenmediğini idarenin bilgisine girmeden önce 5 iş günü içinde bildirirse alıcıya ceza kesilmez, düzenleyene ceza 3 kat uygulanır. VUK kapsamı dışında bir belge düzenlenmişse ceza 2 kat, bu durum da bildirilmişse 6 kat olur. Kanun, katlanmış cezaya tespit başı ve yıllık üst sınırların nasıl uygulanacağını açıkça düzenlemez; araç üst sınırı kat uygulandıktan sonraki tutara uygular (yorum).</p>

<h2>Tekerrür, indirim ve uzlaşma</h2>
<ul>
<li><strong>Tekerrür (md. 339):</strong> Vergi ziyaı cezası kesinleştikten sonra 5 yıl, usulsüzlük cezası kesinleştikten sonra 2 yıl içinde (sürelerin bittiği takvim yılı sonuna kadar) yeniden ceza kesilirse vergi ziyaı cezası %50, usulsüzlük cezası %25 artırılır. Artırım, kesinleşen önceki cezayı aşamaz.</li>
<li><strong>İndirim (md. 376):</strong> İhbarnamenin tebliğinden itibaren 30 gün içinde başvurup vergiyi ve cezanın kalan kısmını vadesinde öderseniz cezanın <strong>yarısı</strong> indirilir. Fiil bazında toplamı 40.000 TL'yi aşmayan usulsüzlük ve özel usulsüzlük cezalarında indirim oranı %50 artırımlı uygulanır, yani cezanın <strong>%75</strong>'i indirilir.</li>
<li><strong>Uzlaşma (ek md. 1 ve 11):</strong> Vergi ziyaı cezaları (359. madde fiilleri hariç) ile 40.000 TL'yi aşan usulsüzlük ve özel usulsüzlük cezaları için tarhiyat öncesi veya sonrası uzlaşma istenebilir. Uzlaşma talep edilen tarhiyatta 376. madde indiriminden yararlanılamaz.</li>
</ul>

<h2>Örnek hesaplamalar</h2>
<ol>
<li>İncelemede 100.000 TL KDV farkı bulunursa vergi ziyaı cezası 100.000 TL'dir. 30 gün içinde indirim talep edilip ödeme yapılırsa ceza <strong>50.000 TL</strong>'ye iner; vergiyle birlikte 150.000 TL ve vergi aslına gecikme faizi ödenir. Aynı fark sahte belge kullanımından doğduysa ceza 300.000 TL, indirimli tutar 150.000 TL olur.</li>
<li>KDV beyannamesini süresinde vermeyen sermaye şirketine 35.000 TL birinci derece usulsüzlük cezası kesilir. Tutar 40.000 TL'yi aşmadığı için indirimli ödeme <strong>8.750 TL</strong>'dir. Aynı yıl üç beyanname geç verilmişse ceza 35.000 + 2 × 8.750 = 52.500 TL olur; indirimli tutar 26.250 TL'dir ve uzlaşma istenebilir.</li>
<li>250.000 TL'lik fatura ilk tespitte düzenlenmemişse ceza 250.000 × %10 = 25.000 TL'dir (17.000 TL'nin üzerinde). İndirimle <strong>6.250 TL</strong> ödenir.</li>
</ol>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Aynı fiille hem vergi ziyaı hem usulsüzlük oluşursa yalnız miktarca ağır olan ceza kesilir (md. 336); özel usulsüzlükte bu kural uygulanmaz.</li>
<li>Vergi aslı için ayrıca gecikme faizi hesaplanır; tutarını <a href="/araclar/pismanlik-zammi-hesaplama">pişmanlık zammı ve gecikme faizi hesaplama</a> aracıyla bulabilirsiniz.</li>
<li>Ceza ihbarnamesine karşı dava açma, uzlaşma ve indirim başvurusu süreleri tebliğ tarihinden başlar; e-Tebligatla gelen ihbarnamede tebliğ tarihini ve son günleri <a href="/araclar/e-tebligat-sure-hesaplama">e-Tebligat süre hesaplama</a> aracıyla bulabilirsiniz.</li>
<li>İzaha davet (md. 370) ve pişmanlık (md. 371) kapsamındaki durumlarda ceza kesilmez veya indirimli kesilir; bu araç o hesapları yapmaz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 336, 337, 339, 343, 344, 352, 353, 359, 376, ek md. 1 ve ek md. 11 (7524 sayılı Kanunla değişik); VUK Genel Tebliği (Sıra No: 588), <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">Resmî Gazete 31.12.2025, 33124</a> (5. mükerrer); VUK Genel Tebliği (Sıra No: 592, uzlaşma komisyonları), <a href="https://www.resmigazete.gov.tr/eskiler/2026/03/20260328.htm">Resmî Gazete 28.03.2026, 33207</a>; Gelir İdaresi Başkanlığı Vergi Cezalarında İndirim Uygulaması Broşürü (Ağustos 2026). Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Vergi ziyaı cezası ne kadar?', 'a' => 'Ziyaa uğratılan verginin bir katıdır. Kaçakçılık fiilleriyle (VUK 359) ziyaa sebebiyet verilmişse üç katı uygulanır. 376. madde indiriminden yararlanılırsa ödenecek ceza yarıya iner.'],
        ['q' => 'Beyannameyi geç verdim, ne kadar ceza öderim?', 'a' => 'Beyannamenin süresinde verilmemesi birinci derece usulsüzlüktür; 2026\'da sermaye şirketinde 35.000 TL, birinci sınıf tüccarda 17.000 TL\'dir. 40.000 TL\'yi aşmayan cezalarda 376. madde ile %75 indirim uygulanır. Geç beyan nedeniyle vergi de geç ödendiyse ayrıca vergi ziyaı cezası veya pişmanlık zammı gündeme gelir.'],
        ['q' => 'Fatura kesmemenin cezası 2026\'da ne kadar?', 'a' => 'Her fatura için belgeye yazılması gereken tutarın %10\'u kadar özel usulsüzlük cezası kesilir; ilk tespitte bu tutar 17.000 TL\'den az olamaz. Sonraki tespitlerde alt sınır 35.000, 53.000, 70.000, 87.000 ve 170.000 TL\'dir.'],
        ['q' => 'Ceza indirimi için ne yapmak gerekir?', 'a' => 'İhbarnamenin tebliğinden itibaren 30 gün içinde vergi dairesine başvurup vergiyi ve indirimden sonra kalan cezayı vadesinde ödemeniz gerekir. Dava açarsanız veya ödemeyi yapmazsanız indirim düşer.'],
        ['q' => 'Hangi cezalar için uzlaşma istenebilir?', 'a' => 'Vergi ziyaı cezaları (kaçakçılık fiilleri ve bunlara iştirak hariç) ile fiil bazında 40.000 TL\'yi aşan usulsüzlük ve özel usulsüzlük cezaları için uzlaşma talep edilebilir.'],
    ],
    'settings' => [
        ['vergicezasi_usulsuzluk', '{"sermaye":[35000,17000],"birinci":[17000,8700],"ikinci":[8700,6000],"beyan":[6000,4000],"basit":[4000,2600],"muaf":[2600,1700]}', 'VUK 352 – 1 sayılı usulsüzlük cezaları cetveli (JSON: grup → [I. derece, II. derece] TL; VUK GT 588)', 110],
        ['vergicezasi_ozel_cetvel', '[17000,35000,53000,70000,87000,170000]', 'VUK 353/1-2 – 2 sayılı cetvel: 1.–6. ve sonraki tespitte belge başına tutar (JSON, TL)', 111],
        ['vergicezasi_ozel_tespit_ust', '1700000', 'VUK 353/2 – her belge nevi için tespit başına üst sınır (TL)', 112],
        ['vergicezasi_ozel_yillik_ust', '17000000', 'VUK 353/1-2 – her belge nevi için takvim yılı üst sınırı (TL)', 113],
        ['vergicezasi_ozel_3', '8700', 'VUK 353/3 – belge almayan vergi mükellefi olmayanlara belge başına ceza (TL)', 114],
        ['vergicezasi_ozel_3_yillik', '87000', 'VUK 353/3 – takvim yılı üst sınırı (TL)', 115],
        ['vergicezasi_ozel_4', '3000', 'VUK 353/4 – defter bulundurmama, günü gününe kayıt, levha (her tespit, TL)', 116],
        ['vergicezasi_uzlasma_siniri', '40000', 'VUK ek md. 1 – uzlaşma (aşan) ve %75 indirim (aşmayan) sınırı, usulsüzlük cezaları (TL)', 117],
        ['vergicezasi_en_az', '300', 'VUK 343 – en az ceza haddi, diğer vergiler (TL)', 118],
        ['vergicezasi_en_az_damga', '150', 'VUK 343 – damga vergisinde kâğıt başına en az ceza (TL)', 119],
    ],
];
