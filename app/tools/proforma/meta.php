<?php
declare(strict_types=1);

return [
    'slug' => 'proforma-fatura',
    'name' => 'Proforma Fatura Hazırlama',
    'category' => 'fatura-ve-belge',
    'icon' => 'invoice',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Satıştan önce alıcıya teklif olarak verilen proforma fatura malın cinsini, miktarını, fiyatını, iskontosunu ve vergisini gösterir. Belge yazdırılabilir ya da PDF olarak kaydedilebilir; firma ve kişi bilgileri sunucuya gönderilmez.',
    'content' => <<<'HTML'
<h2>Proforma fatura nedir, ne işe yarar?</h2>
<p>Proforma fatura, satış gerçekleşmeden önce alıcıya verilen ve malın veya hizmetin cinsini, miktarını, birim fiyatını, iskontosunu, vergisini ve teklifin geçerlilik süresini gösteren bir <strong>teklif belgesidir</strong>. Alıcı bu belgeyle bütçe onayı alır, ön ödeme ya da avans gönderir, ithalatta akreditif açtırır veya kredi başvurusuna ekler. Satıcı açısından ise fiyatın ve koşulların yazılı hâle gelmesini sağlar.</p>
<p>Proforma fatura, Vergi Usul Kanunu'nun 229. maddesinde tanımlanan fatura değildir. Bu nedenle satışı belgelemez, alıcı bu belgeye dayanarak KDV indirimi yapamaz ve gider kaydı oluşturamaz. Mal teslim edildiğinde veya hizmet yapıldığında, VUK md. 231/5 uyarınca en geç yedi gün içinde fatura (e-Fatura ya da e-Arşiv fatura) düzenlenmesi gerekir. Kendi başına vergiyi doğuran olay da sayılmaz; KDV'de vergiyi doğuran olay teslim, hizmetin yapılması veya bunlardan önce fatura ya da benzeri belge düzenlenmesidir (KDV Kanunu md. 10).</p>

<h2>Araç nasıl hesaplar?</h2>
<ol>
<li><strong>Satır tutarı</strong> = miktar × birim fiyat (KDV hariç)</li>
<li><strong>İskonto</strong> = satır tutarı × iskonto oranı</li>
<li><strong>Net tutar (KDV matrahı)</strong> = satır tutarı − iskonto</li>
<li><strong>KDV</strong> = net tutar × KDV oranı</li>
<li><strong>Genel toplam</strong> = tüm net tutarlar + tüm KDV tutarları</li>
</ol>
<p>Her satırdaki tutar, iskonto ve KDV kuruşa yuvarlanır; alt toplamlar yuvarlanmış satır tutarlarının toplamıdır. Böylece basılan belgede satırları toplayan kişi alt toplamla aynı sonuca ulaşır. KDV dökümü oran bazında verilir: %1, %10 ve %20 oranlı kalemlerin matrahı ve KDV'si ayrı satırlarda görünür. KDV'den istisna bir teslim için %0 seçilebilir; bu durumda istisna gerekçesini notlar alanına yazmanız yerinde olur.</p>

<h2>Örnek hesaplama</h2>
<table>
<thead><tr><th>Kalem</th><th>Miktar × birim fiyat</th><th>İskonto</th><th>Net</th><th>KDV</th></tr></thead>
<tbody>
<tr><td>Ofis koltuğu</td><td>4 × 3.750,00 = 15.000,00</td><td>%10 → 1.500,00</td><td>13.500,00</td><td>%20 → 2.700,00</td></tr>
<tr><td>Kurulum hizmeti</td><td>1 × 2.000,00 = 2.000,00</td><td>—</td><td>2.000,00</td><td>%20 → 400,00</td></tr>
<tr><td>Sarf malzemesi</td><td>12 × 87,45 = 1.049,40</td><td>%5 → 52,47</td><td>996,93</td><td>%10 → 99,69</td></tr>
</tbody>
</table>
<p>Ara toplam 18.049,40 TL, toplam iskonto 1.552,47 TL ve KDV matrahı 16.496,93 TL olur. KDV dökümünde %10 oranlı matrah 996,93 TL için 99,69 TL, %20 oranlı matrah 15.500,00 TL için 3.100,00 TL KDV görünür; toplam KDV 3.199,69 TL'dir. Genel toplam 19.696,62 TL, yazıyla "Yalnız on dokuz bin altı yüz doksan altı Türk lirası altmış iki kuruş" olarak belgeye yazılır.</p>

<h2>Belgede neler yer almalı?</h2>
<ul>
<li>Satıcının ve alıcının unvanı, adresi, vergi dairesi ve vergi kimlik numarası</li>
<li>Belge numarası, düzenleme tarihi ve teklifin geçerli olduğu son gün</li>
<li>Kalemlerin açıklaması, miktarı, birimi, birim fiyatı, iskontosu ve KDV oranı</li>
<li>Ödeme şekli, teslim süresi ve yeri, döviz cinsinden tekliflerde kur ve fiyat koşulu</li>
<li>Belgenin proforma olduğu ve fatura yerine geçmediği ibaresi (araç bunu otomatik ekler)</li>
</ul>
<p>Döviz cinsinden teklif hazırlarken para birimini USD, EUR veya GBP seçebilirsiniz; tutar o para biriminin adıyla yazıya çevrilir. Satış gerçekleştiğinde düzenlenecek faturada döviz tutarının Türk lirası karşılığı da gösterilir; kur farkı doğarsa <a href="/araclar/kur-farki-hesaplama">Kur Farkı</a> aracından yararlanabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Proforma fatura üzerinden avans alınırsa bu tahsilat fatura düzenleme yükümlülüğünü ortadan kaldırmaz; teslim veya hizmet tamamlandığında fatura düzenlenir.</li>
<li>Teklifin geçerlilik süresi dolduktan sonra fiyat değişebilir; süre belgeye yazıldığında taraflar için açık bir sınır oluşur.</li>
<li>Gümrük işlemlerinde veya akreditifte istenen proforma faturada mal tanımı ve teslim şekli, sonraki ticari fatura ile tutarlı olmalıdır.</li>
<li>Girdiğiniz bilgiler kaydedilmez. Sayfayı yenilediğinizde veya kapattığınızda form temizlenir; belgeyi PDF olarak saklamak için "Yazdır / PDF" düğmesinden "PDF olarak kaydet" hedefini seçin.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 229 (fatura tanımı), md. 230 (faturada bulunması gereken bilgiler) ve md. 231 (fatura düzenleme süresi); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 10 (vergiyi doğuran olay) ve md. 28 ile ilgili Cumhurbaşkanı Kararları (KDV oranları). Proforma fatura bu düzenlemelerde tanımlı bir vergi belgesi değildir; ticari teamülde teklif belgesi olarak kullanılır. Son kontrol: 24.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Proforma fatura yasal bir belge midir?', 'a' => 'Hayır. Proforma fatura bir satış teklifidir; VUK md. 229 anlamında fatura değildir. KDV indirimi ve gider kaydı için kullanılamaz. Satış gerçekleşince fatura, e-Fatura veya e-Arşiv fatura düzenlenir.'],
        ['q' => 'Girdiğim firma bilgileri bir yere kaydediliyor mu?', 'a' => 'Hayır. Satıcı ve alıcı bilgileri, belge numarası, kalem adları ve notlar yalnız tarayıcınızda kullanılır; sunucuya gönderilmez, kaydedilmez ve paylaşım bağlantısına eklenmez. Belgeyi saklamak için PDF olarak kaydedin.'],
        ['q' => 'Proforma faturada KDV gösterilmeli mi?', 'a' => 'Gösterilmesi alıcının toplam maliyeti görmesi için yararlıdır. Araç KDV\'yi oran bazında ayrı ayrı gösterir. Örneğin 15.500 TL matrahlı %20 oranlı kalemler için 3.100 TL KDV, 996,93 TL matrahlı %10 oranlı kalem için 99,69 TL KDV hesaplanır.'],
        ['q' => 'Proforma faturaya göre alınan avans için ne yapılır?', 'a' => 'Avans tahsilatı satış değildir; makbuz veya dekontla belgelenir. Mal teslim edildiğinde ya da hizmet tamamlandığında fatura düzenlenir ve avans faturadan mahsup edilir.'],
        ['q' => 'Dövizli proforma hazırlayabilir miyim?', 'a' => 'Evet. Para birimini USD, EUR veya GBP seçin; tutarlar ve yazıyla karşılığı o para birimiyle gösterilir (ör. "Yalnız yüz Amerikan doları beş sent"). Satış faturasında döviz tutarının Türk lirası karşılığı da gösterilir.'],
    ],
];
