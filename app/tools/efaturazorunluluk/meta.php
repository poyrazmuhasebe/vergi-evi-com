<?php
declare(strict_types=1);

return [
    'slug' => 'e-fatura-e-arsiv-zorunluluk-kontrolu',
    'name' => 'e-Fatura ve e-Arşiv Zorunluluk Kontrolü',
    'category' => 'fatura-ve-belge',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'e-Fatura, e-Arşiv fatura ve e-Serbest Meslek Makbuzu zorunluluğu hasılata, defter türüne ve faaliyete göre farklı tarihlerde başlar; sonuç başlangıç tarihini dayanağıyla birlikte söyler.',
    'content' => <<<'HTML'
<h2>Kâğıt fatura ne zaman kalkıyor?</h2>
<p>e-Arşiv fatura uygulamasına dahil olmayan mükellefler için kâğıt fatura kullanımı 509 Sıra No.lu VUK Genel Tebliğinin IV.2.4.3 bölümüyle aşamalı olarak sona erdirildi. 573 Sıra No.lu Tebliğ ile 1.1.2025–31.12.2025 arasında vergiler dahil toplam tutarı <strong>3.000 TL'yi aşan</strong> faturaların e-Arşiv olarak düzenlenmesi, 1.1.2026'dan itibaren ise tutarına bakılmaksızın tüm faturaların e-Arşiv olması öngörüldü. 31.12.2025 tarihli Resmî Gazete'de yayımlanan 589 Sıra No.lu Tebliğ bu takvimi işletme hesabı esasına göre defter tutanlar ile basit usul mükellefleri için bir yıl uzattı.</p>
<table>
<thead><tr><th>Defter türü</th><th>3.000 TL'yi aşan faturalar</th><th>Tüm faturalar</th></tr></thead>
<tbody>
<tr><td>Bilanço esası</td><td>1.1.2025'ten itibaren e-Arşiv</td><td>1.1.2026'dan itibaren e-Arşiv</td></tr>
<tr><td>İşletme hesabı esası</td><td>1.1.2025'ten itibaren e-Arşiv</td><td>1.1.2027'den itibaren e-Arşiv</td></tr>
<tr><td>Basit usul</td><td>1.1.2025'ten itibaren e-Arşiv</td><td>1.1.2027'den itibaren e-Arşiv</td></tr>
</tbody>
</table>
<p>Aynı gün aynı kişiye düzenlenen faturalar birlikte değerlendirilir; toplamları 3.000 TL'yi aşıyorsa hepsi e-Arşiv olmalıdır. e-Arşiv faturayı GİB'in ücretsiz e-Belge Portalı (e-Arşiv Portal) üzerinden ya da özel entegratör aracılığıyla düzenleyebilirsiniz. Portal üzerinden fatura hazırlamak için sitedeki <a href="/araclar/e-arsiv-fatura">e-Arşiv Fatura</a> aracını kullanabilirsiniz.</p>

<h2>e-Fatura'ya geçiş eşikleri</h2>
<p>e-Fatura zorunluluğu hesap dönemi brüt satış hasılatına (veya satışları ile gayrisafi iş hasılatına) bağlıdır. Eşik "ve üzeri" olarak tanımlanır: tam 3.000.000 TL hasılat zorunluluğu doğurur, 2.999.999 TL doğurmaz. Şartı sağladığınız yılı izleyen yılın 1 Temmuz tarihinden itibaren e-Fatura uygulamasına geçmeniz gerekir.</p>
<table>
<thead><tr><th>Hesap dönemi</th><th>Genel eşik</th><th>İnternet satışı, gayrimenkul ve motorlu taşıt işlemleri</th><th>Geçiş tarihi</th></tr></thead>
<tbody>
<tr><td>2018–2019</td><td>5 milyon TL</td><td>—</td><td>1.7.2020</td></tr>
<tr><td>2020</td><td>5 milyon TL</td><td>1 milyon TL</td><td>Genel: 1.7.2021; sektörel: 1.7.2022</td></tr>
<tr><td>2021</td><td>4 milyon TL</td><td>1 milyon TL</td><td>1.7.2022</td></tr>
<tr><td>2022 ve sonrası</td><td>3 milyon TL</td><td>500 bin TL</td><td>İzleyen yılın 1 Temmuzu</td></tr>
</tbody>
</table>
<p>Örnek: İşletme defteri tutan bir mükellefin 2025 brüt satış hasılatı 3.250.000 TL ise 1.7.2026'dan itibaren e-Fatura ve e-Arşiv kullanması gerekir. Aynı mükellefin hasılatı 2.800.000 TL olsaydı e-Fatura zorunluluğu doğmazdı; ancak 1.1.2025'ten itibaren 3.000 TL'yi aşan faturalarını e-Arşiv düzenlemesi, 1.1.2027'den itibaren de tüm faturalarını e-Arşiv olarak düzenlemesi gerekirdi. İnternetten satış yapan bir mükellefte 500 bin TL eşiği, internet satışı tutarına değil toplam brüt satış hasılatına uygulanır.</p>

<h2>Hasılat şartı aranmayan gruplar</h2>
<ul>
<li>E-ticaret aracı hizmet sağlayıcıları (pazaryeri işletmecileri), internette gayrimenkul ve motorlu taşıt ilanı yayımlayan sitelerin işleticileri ve internet reklamcılığı aracıları: yeni işe başlayanlar işe başlamadan itibaren 3 ay içinde e-Fatura ve e-Arşiv'e geçer.</li>
<li>Belgeli otel işletmeleri: faaliyete başlanan ayı izleyen 4. ayın başına kadar.</li>
<li>ÖTV (I) sayılı liste malları nedeniyle EPDK lisansı alanlar ve ÖTV (III) sayılı liste mallarını imal, inşa veya ithal edenler: lisans ya da işlem ayını izleyen 4. ayın başına kadar.</li>
<li>5957 sayılı Kanun kapsamında sebze-meyve komisyoncu ve tüccarları: işe başlamadan itibaren 3 ay içinde.</li>
<li>SGK ile sözleşmeli sağlık hizmeti sunucuları, ilaç ve medikal malzeme tedarikçileri: Kuruma fatura düzenlemeye başlamadan önce.</li>
<li>EPDK şarj ağı işletmecileri ve bunların sertifikalandırdığı şarj istasyonu işletmecileri: faaliyete başlanan tarihte.</li>
</ul>
<p>e-Fatura uygulamasına dahil olan mükellefler aynı süre içinde e-Arşiv uygulamasına da geçer (IV.2.4.1). Bu durumda e-Fatura kullanıcısı alıcılara e-Fatura, diğer alıcılara e-Arşiv fatura düzenlenir. Uygulamaya bir kez dahil olduktan sonra hasılatın düşmesi çıkış nedeni değildir.</p>

<h2>Serbest meslek erbabı ve e-SMM</h2>
<p>Vergiden muaf olmayan serbest meslek erbabı serbest meslek makbuzlarını e-Serbest Meslek Makbuzu (e-SMM) olarak düzenler. 1.2.2020'den önce faaliyette olanlar için zorunluluk 1.6.2020'de başladı; sonradan işe başlayanlar başladıkları ayı izleyen 3. ayın sonuna kadar e-SMM'ye geçer (509 IV.4.4 ve IV.4.5). Mart 2026'da işe başlayan bir avukat için son gün 30.6.2026'dır.</p>

<h2>Cezalar</h2>
<p>e-Belge olarak düzenlenmesi gerekirken kâğıt düzenlenen her fatura için, faturayı düzenleyen ile nihai tüketici dışındaki vergi mükellefi alıcı hakkında ayrı ayrı VUK 353. madde özel usulsüzlük cezası uygulanır. 588 Sıra No.lu VUK Genel Tebliğine göre 2026'da belge başına ceza ilk tespitte 17.000 TL'dir; sonraki tespitlerde 35.000, 53.000, 70.000 ve 87.000 TL, altıncı ve sonraki tespitlerde 170.000 TL olarak uygulanır. Bir takvim yılında her belge türü için toplam ceza 17.000.000 TL'yi aşamaz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Araç girdiğiniz bilgilere göre çalışır; Gelir İdaresi riskli bulduğu mükelleflere yazılı bildirimle ciro ve sektörden bağımsız zorunluluk getirebilir.</li>
<li>Bölünme, birleşme, nev'i değişikliği ya da ferdi işletmenin sermaye şirketine dönüşmesinde yeni şirket, tescili izleyen ayın başından itibaren en geç 3 ay içinde geçer. İşi bırakıp yeniden başlayan gerçek kişiler işe başladıkları tarihte geçer.</li>
<li>2018 öncesi dönemlere ait eski eşikler ve geçmişteki 5.000 TL / 30.000 TL e-Arşiv sınırları artık uygulanmaz.</li>
<li>Bilanço esasına göre defter tutan mükellefler için 1.1.2026'dan beri kâğıt fatura düzenlenemez.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 232, 242 ve mükerrer 257; 509 Sıra No.lu VUK Genel Tebliği IV.1.4 ve IV.1.5 (e-Fatura), IV.2.4.1–IV.2.4.3 (e-Arşiv), IV.4.4 ve IV.4.5 (e-SMM); 573 Sıra No.lu Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2024/11/20241112.htm">RG 12.11.2024</a>) ve 589 Sıra No.lu Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">RG 31.12.2025, 33124 5. mükerrer</a>) ile yapılan değişiklikler; ceza tutarları için VUK md. 353 ve 588 Sıra No.lu VUK Genel Tebliği. Son kontrol tarihi: 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'İşletme defteri tutuyorum; kâğıt fatura kesebilir miyim?', 'a' => '1.1.2026–31.12.2026 tarihli faturalarda vergiler dahil 3.000 TL\'ye kadar kâğıt fatura kullanılabilir, 3.000 TL\'yi aşanlar e-Arşiv olmalıdır. 1.1.2027 ve sonrası tarihli faturaların tamamı tutarına bakılmaksızın e-Arşiv olur (589 Sıra No.lu Tebliğ). Bilanço esasında bu tarih 1.1.2026\'dır.'],
        ['q' => '2025 hasılatım 3.000.000 TL; e-Fatura\'ya geçmem gerekir mi?', 'a' => 'Evet. Eşik "3 milyon TL ve üzeri" olarak tanımlandığından tam 3.000.000 TL hasılat zorunluluk doğurur ve 1.7.2026\'dan itibaren e-Fatura ile e-Arşiv\'e geçmeniz gerekir. 2.999.999 TL hasılatta genel eşik aşılmış sayılmaz.'],
        ['q' => 'İnternetten satış yapıyorum; 500 bin TL eşiğinde internet satışlarım mı dikkate alınır?', 'a' => '509 Sıra No.lu Tebliğ eşiği internet üzerinden satış yapan mükellefin brüt satış hasılatı olarak tanımlar. Bu nedenle araç 500 bin TL eşiğini toplam brüt satış hasılatına uygular; internet satış tutarını girmeniz yalnızca o yıl internet satışınız olduğunu gösterir.'],
        ['q' => 'Pazaryeri işletiyorum; hasılatım düşük olsa da e-Fatura zorunlu mu?', 'a' => 'Evet. E-ticaret aracı hizmet sağlayıcıları, internet ilan siteleri ve internet reklamcılığı aracıları için hasılat şartı yoktur; yeni işe başlayanlar işe başlamadan itibaren 3 ay içinde e-Fatura ve e-Arşiv\'e geçer.'],
        ['q' => 'Serbest meslek erbabı olarak e-Fatura kullanmam gerekir mi?', 'a' => 'Serbest meslek erbabı makbuzlarını e-SMM olarak düzenler; yeni işe başlayanlar başladıkları ayı izleyen 3. ayın sonuna kadar geçer. e-Fatura eşiği "satışları ile gayrisafi iş hasılatı" ifadesiyle tanımlandığından ayrıca ticari satışınız ya da yüksek hasılatınız varsa durumunuzu mali müşavirinizle değerlendirin.'],
        ['q' => 'e-Fatura\'ya geçiş tarihini kaçırdım; ne olur?', 'a' => 'Geçiş tarihinden sonra kâğıt düzenlenen her fatura için düzenleyen ve vergi mükellefi alıcı hakkında VUK 353. madde özel usulsüzlük cezası uygulanır; 2026\'da ilk tespitte belge başına 17.000 TL\'dir. Başvurunuzu ve geçiş hazırlıklarınızı gecikmeden tamamlamanız gerekir.'],
    ],
    'settings' => [
        ['efatura_esik_genel', '3000000', 'e-Fatura genel hasılat eşiği, 2022 ve sonrası (TL, 509 IV.1.4/a-1)', 70],
        ['efatura_esik_sektorel', '500000', 'e-Fatura sektörel eşik (internet satışı, gayrimenkul, motorlu taşıt), 2022 ve sonrası (TL)', 71],
        ['efatura_earsiv_portal_esik', '3000', 'Kâğıt fatura sınırı: bu tutarı (vergiler dahil) aşan faturalar e-Arşiv (TL, 509 IV.2.4.3)', 72],
        ['efatura_kagit_sinir_baslangic', '2025-01-01', 'e-Arşiv 3.000 TL sınırının başladığı tarih (YYYY-AA-GG)', 73],
        ['efatura_kagit_bitis_bilanco', '2026-01-01', 'Bilanço esasında tüm faturaların e-Arşiv olduğu tarih (YYYY-AA-GG)', 74],
        ['efatura_kagit_bitis_isletme', '2027-01-01', 'İşletme hesabı ve basit usulde tüm faturaların e-Arşiv olduğu tarih (YYYY-AA-GG, 589 Sıra No.)', 75],
        ['efatura_esik_2018_2020', '5000000', 'e-Fatura genel eşik, 2018–2020 hesap dönemleri (TL)', 76],
        ['efatura_esik_2021', '4000000', 'e-Fatura genel eşik, 2021 hesap dönemi (TL)', 77],
        ['efatura_esik_sektorel_2020_2021', '1000000', 'e-Fatura sektörel eşik, 2020–2021 hesap dönemleri (TL)', 78],
    ],
];
