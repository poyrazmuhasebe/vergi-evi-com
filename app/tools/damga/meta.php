<?php
declare(strict_types=1);

return [
    'slug' => 'damga-vergisi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Belli bir para içeren kâğıtta damga vergisi, yazılı tutarın belge türüne göre belirlenen binde oranla çarpılmasıyla bulunur ve kâğıt başına bir üst sınırı vardır; sözleşme, taahhütname, teminat, kira sözleşmesi, ihale kararı ve ücret ödemeleri bu hesaba girer.',
    'content' => <<<'HTML'
<h2>Damga vergisi nasıl hesaplanır?</h2>
<p>Damga vergisi, 488 sayılı Damga Vergisi Kanunu'na ekli (1) sayılı tabloda sayılan kâğıtlar üzerinden alınır. Belli bir parayı içeren kâğıtlarda vergi <strong>nispi</strong>dir: kâğıtta yazılı tutar, belge türüne göre belirlenen binde oranla çarpılır. Belli bir para içermeyen kâğıtlar (beyannameler, bazı tutanaklar gibi) ise <strong>maktu</strong> tutarla vergilendirilir; bu araç nispi vergiyi hesaplar.</p>
<ol>
<li>Belge türünü seçin. Oran, belgenin adına değil niteliğine göre belirlenir.</li>
<li>Matrahı belirleyin. Sözleşmede yazılı bedel, taahhüt ya da teminat tutarı veya brüt ücret matrahtır. Kira sözleşmesinde matrah, aylık kira ile sözleşme süresinin çarpımıdır.</li>
<li>Matrahı binde oranla çarpın: <code>vergi = matrah × oran ÷ 1.000</code>.</li>
<li>Bulunan tutar kağıt başına üst sınırı aşıyorsa üst sınır uygulanır.</li>
<li>Kâğıt birden fazla asıl nüsha olarak imzalansa da nispi vergi yalnızca bir nüsha için ödenir. Her nüshanın ayrı vergilendirilmesi kuralı maktu vergili kâğıtlar için geçerlidir.</li>
</ol>

<h2>2026 nispi damga vergisi oranları</h2>
<table>
<thead><tr><th>Belge türü</th><th>Oran</th></tr></thead>
<tbody>
<tr><td>Belli parayı içeren mukavelenameler (sözleşmeler), taahhütnameler ve temliknameler</td><td>Binde 9,48</td></tr>
<tr><td>Kefalet, teminat ve rehin senetleri</td><td>Binde 9,48</td></tr>
<tr><td>Kira sözleşmeleri (sözleşme süresine göre kira bedeli üzerinden)</td><td>Binde 1,89</td></tr>
<tr><td>Fesihnameler (belli parayı içeren bir kâğıda ilişkin olanlar dahil)</td><td>Binde 1,89</td></tr>
<tr><td>Kamu kurumlarınca yapılan ihalelere ilişkin ihale kararları</td><td>Binde 5,69</td></tr>
<tr><td>Maaş, ücret, gündelik ve benzeri ödemeler</td><td>Binde 7,59</td></tr>
</tbody>
</table>
<p>Fesihname gibi listede ayrıca seçilemeyen kâğıtlar için formda "Diğer" türünü seçip oranı girin. Kağıt başına üst sınır 2026 yılı için <strong>29.115.961,10 TL</strong>'dir. Bu tutar kural olarak yeniden değerleme oranıyla güncellenir; 2026 tutarlarında 2025 yılı yeniden değerleme oranı (%25,49) yerine Cumhurbaşkanı Kararı (10783) ile %18,95 uygulanmıştır (Damga Vergisi Kanunu Genel Tebliği Seri No: 71, Resmî Gazete 31.12.2025). Kaynak ve son kontrol tarihi 23.11.2026: oranlar ve üst sınır, Damga Vergisi Kanunu Genel Tebliği Seri No: 71'in (Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer) metni ve ekindeki (1) sayılı tabloyla karşılaştırılmıştır.</p>

<h2>Sözleşme türüne göre damga vergisi tutarı</h2>
<table>
<thead><tr><th>Belge</th><th>Hesap</th><th>Vergi</th></tr></thead>
<tbody>
<tr><td>1.000.000 TL bedelli hizmet sözleşmesi, 2 asıl nüsha</td><td>1.000.000 × 9,48 ÷ 1.000 (tek nüsha)</td><td>9.480,00 TL</td></tr>
<tr><td>Aylık 25.000 TL, 12 ay süreli kira sözleşmesi</td><td>300.000 × 1,89 ÷ 1.000</td><td>567,00 TL</td></tr>
<tr><td>Aylık 40.000 TL, 36 ay süreli kira sözleşmesi</td><td>1.440.000 × 1,89 ÷ 1.000</td><td>2.721,60 TL</td></tr>
<tr><td>2.000.000 TL tutarlı teminat senedi</td><td>2.000.000 × 9,48 ÷ 1.000</td><td>18.960,00 TL</td></tr>
<tr><td>5.000.000 TL bedelli kamu ihale kararı</td><td>5.000.000 × 5,69 ÷ 1.000</td><td>28.450,00 TL</td></tr>
<tr><td>50.000 TL brüt ücret ödemesi</td><td>50.000 × 7,59 ÷ 1.000</td><td>379,50 TL</td></tr>
<tr><td>4.000.000.000 TL bedelli sözleşme</td><td>Hesaplanan 37.920.000 TL &gt; üst sınır</td><td>29.115.961,10 TL</td></tr>
</tbody>
</table>
<p>İlk örnekte taraflar sözleşmeyi iki asıl nüsha olarak imzalamıştır. 488 sayılı Kanun'un 5. maddesi (6728 sayılı Kanunla yapılan değişiklik, 09.08.2016'dan itibaren) uyarınca nispi vergiye tabi kâğıtlarda yalnızca bir nüsha vergilendirildiği için ödenecek vergi 9.480 TL'dir. Damga Vergisi Kanunu Genel Tebliği Seri No: 60'taki örnek de aynı sonuca varır.</p>

<h2>Matrah, istisna ve ödeme</h2>
<ul>
<li>Sözleşme bedeline KDV dahil edilmez; KDV ayrıca gösteriliyorsa matrah KDV hariç tutardır.</li>
<li>Kanuna ekli (1) sayılı tablonun I/A-2 bendi, kira sözleşmelerinde matrahı "mukavele süresine göre kira bedeli" olarak belirler. Süresi belirsiz kira sözleşmelerinde matrahın nasıl hesaplanacağına ilişkin Kanunda ve tebliğlerde açık bir kural yoktur. Araç yalnızca formda girdiğiniz süreyle hesap yapar; süresiz bir sözleşmede esas alınacak matrahı vergi dairesinden veya özelge yoluyla teyit edin.</li>
<li>Ücretlerde asgari ücrete isabet eden kısım damga vergisinden istisnadır. 2026'da brüt asgari ücret 33.030,00 TL olduğundan istisna tutarı aylık 33.030,00 × 7,59 ÷ 1.000 = 250,70 TL'dir; 50.000 TL brüt ücretli bir çalışanın bordrosunda kesilecek damga vergisi 379,50 − 250,70 = 128,80 TL olur. Aynı oranla 2027 istisnası 42.966,00 TL ({{yeniyil:kayit-asgari-ucret-2027}}) üzerinden 326,11 TL'dir; 50.000 TL brütten kesilen damga vergisi 53,39 TL'ye iner. Bordrodaki damga vergisini bu araçla değil, <a href="/araclar/maas-hesaplama">maaş hesaplama</a> aracıyla hesaplayın; asgari ücret tutarları <a href="/oranlar/asgari-ucret">asgari ücret</a> sayfasındadır.</li>
<li>Kira sözleşmesinin damga vergisi, kira ödemelerindeki gelir vergisi stopajından ayrıdır. İşyeri kirasında stopaj tutarı için <a href="/araclar/kira-stopaji-hesaplama">kira stopajı hesaplama</a> aracını kullanın.</li>
<li>Vergiyi kim öder: kâğıdı imzalayanlar müteselsilen sorumludur; taraflar vergiyi aralarında paylaştırabilir.</li>
<li>Resmî dairelerle yapılan işlemlerde vergi genellikle ödeme sırasında kesilerek tahsil edilir. Diğer durumlarda vergi, kâğıdın düzenlendiği ayı izleyen ayın muhtasar beyannamesiyle ya da damga vergisi beyannamesiyle beyan edilir.</li>
<li>Kanuna ekli (2) sayılı tabloda sayılan kâğıtlar (örneğin bazı kredi ve ihracat işlemleri) istisnadır.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> md. 1 (konu), md. 5 (nüshalar: nispi vergide yalnızca bir nüsha), md. 14 (her bir kâğıt için üst sınır) ve ekli (1) sayılı tablo.</li>
<li>Damga Vergisi Kanunu Genel Tebliği Seri No: 60: 6728 sayılı Kanunla yapılan nüsha değişikliğinin uygulanması.</li>
<li>Damga Vergisi Kanunu Genel Tebliği Seri No: 71: 2026 yılı maktu tutarlar ve üst sınır.</li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Sözleşmelerde damga vergisi oranı kaç?', 'a' => 'Belli parayı içeren sözleşmelerde damga vergisi binde 9,48\'dir. 100.000 TL bedelli bir sözleşme için 948 TL damga vergisi ödenir.'],
        ['q' => 'Kira sözleşmesinde damga vergisi nasıl hesaplanır?', 'a' => 'Aylık kira, sözleşme süresiyle (ay) çarpılır ve bulunan toplam kira bedeli binde 1,89 ile çarpılır. Aylık 25.000 TL, 12 ay süreli sözleşmede vergi 567 TL\'dir.'],
        ['q' => 'Damga vergisinde üst sınır var mı?', 'a' => 'Evet. Bir kâğıt için ödenecek nispi damga vergisi 2026 yılında 29.115.961,10 TL\'yi aşamaz (488 sayılı Kanun md. 14, Genel Tebliğ Seri No: 71).'],
        ['q' => 'Her nüsha için ayrı damga vergisi ödenir mi?', 'a' => 'Nispi vergiye tabi kâğıtlarda hayır: birden fazla asıl nüsha düzenlense de vergi yalnızca bir nüsha üzerinden ödenir (488 sayılı Kanun md. 5, 09.08.2016\'dan itibaren). Maktu vergiye tabi kâğıtlarda ise her nüsha ayrı vergilendirilir.'],
        ['q' => 'Damga vergisini kim öder?', 'a' => 'Kâğıdı imzalayan taraflar vergiden müteselsilen sorumludur. Taraflar sözleşmede paylaşımı serbestçe belirleyebilir.'],
        ['q' => 'Maaş bordrosunda damga vergisi oranı kaç?', 'a' => 'Ücret ödemelerinde damga vergisi binde 7,59\'dur; asgari ücrete isabet eden kısım istisnadır. Sözleşmelerde oran binde 9,48, kira sözleşmelerinde binde 1,89\'dur (488 sayılı Kanuna ekli (1) sayılı tablo). Bir kâğıt için üst sınır 01.01.2026\'dan itibaren 29.115.961,10 TL\'dir (Damga Vergisi Kanunu Genel Tebliği Seri No: 71, RG 31.12.2025).'],
    ],
    'settings' => [
        ['damga_sozlesme_binde', '9.48', 'Damga vergisi: belli parayı içeren sözleşmeler (binde)', 60],
        ['damga_taahhut_binde', '9.48', 'Damga vergisi: taahhütnameler (binde)', 61],
        ['damga_kefalet_binde', '9.48', 'Damga vergisi: kefalet, teminat ve rehin senetleri (binde)', 62],
        ['damga_kira_binde', '1.89', 'Damga vergisi: kira sözleşmeleri (binde)', 63],
        ['damga_ihale_binde', '5.69', 'Damga vergisi: kamu ihale kararları (binde)', 64],
        ['damga_ust_sinir', '29115961.10', 'Damga vergisi kağıt başına üst sınır (TL, 2026)', 65],
    ],
];
