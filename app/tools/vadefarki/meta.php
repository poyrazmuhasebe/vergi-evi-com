<?php
declare(strict_types=1);

return [
    'slug' => 'vade-farki-hesaplama',
    'name' => 'Vade Farkı Hesaplama',
    'menu_label' => 'Vade Farkı',
    'short_desc' => 'Geç ödenen fatura veya vadeli satış için gün sayısına göre vade farkını, KDV\'sini ve vade farkı faturası tutarlarını hesaplayın.',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'clock',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Vade farkı ekonomik olarak bir faizdir, ama bir satışa bağlı doğduğu için vergide satış bedelinin parçası sayılır; bu yüzden KDV\'si hesaplanır ve fatura kesilir.',
    'content' => <<<'HTML'
<h2>Vade farkı nedir?</h2>
<p>Vade farkı, bir alacağın kararlaştırılan tarihten sonra ödenmesi veya satışın baştan vadeli yapılması nedeniyle satıcının talep ettiği ek bedeldir. Ekonomik olarak bir faizdir; ancak bir mal veya hizmet satışına bağlı olarak ortaya çıktığı için vergi mevzuatında satış bedelinin parçası sayılır. Oran, taraflar arasındaki sözleşme, sipariş formu ya da fatura üzerindeki "vadesinde ödenmeyen tutarlara aylık %… vade farkı uygulanır" gibi kayıtlarla belirlenir.</p>

<h2>Formül</h2>
<ul>
<li>Aylık oranla: vade farkı = tutar × aylık oran / 100 × gün / 30</li>
<li>Yıllık oranla: vade farkı = tutar × yıllık oran / 100 × gün / 365</li>
<li>Gün sayısı = ödeme tarihi − vade tarihi (vade günü sayılmaz, ödeme günü sayılır)</li>
<li>Vade farkına KDV = vade farkı × malın KDV oranı / 100</li>
</ul>
<p>Araç basit faiz uygular: vade farkı yalnızca anapara üzerinden hesaplanır, önceki dönemlerin vade farkına ayrıca vade farkı işletilmez. Sözleşmenizde bileşik hesap veya farklı bir gün esası (ör. 360 gün) öngörülmüşse sonuç farklılaşır.</p>

<h2>Örnek hesaplama</h2>
<p>100.000 TL'lik bir fatura vadesinden 45 gün sonra ödeniyor ve sözleşmede aylık %4 vade farkı yazıyor. Satılan mal %20 KDV'ye tabi:</p>
<ul>
<li>Vade farkı = 100.000 × 4 / 100 × 45 / 30 = <strong>6.000,00 TL</strong> (dönem için uygulanan oran %6)</li>
<li>KDV = 6.000 × 0,20 = <strong>1.200,00 TL</strong></li>
<li>Vade farkı faturası toplamı = <strong>7.200,00 TL</strong>; alıcının ödemesi gereken toplam 107.200,00 TL</li>
</ul>
<p>Yıllık oranla örnek: 250.000 TL'lik alacağın vadesi 31.10.2026, ödeme tarihi 15.12.2026 ise süre 45 gündür. Yıllık %48 oranla vade farkı 250.000 × 0,48 × 45 / 365 = <strong>14.794,52 TL</strong>, %20 KDV 2.958,90 TL, vade farkı faturası 17.753,42 TL olur.</p>
<p>Taraflar vade farkının KDV dahil olduğunu kararlaştırdıysa "KDV dahil" seçeneği kullanılır: aylık %4 ile hesaplanan 6.000 TL KDV dahil kabul edildiğinde fatura matrahı 6.000 / 1,20 = 5.000 TL, KDV 1.000 TL'dir.</p>

<h2>Vade farkı ve KDV</h2>
<p>Katma Değer Vergisi Kanunu md. 24/c'ye göre vade farkı, fiyat farkı ve faiz gibi gelirler KDV matrahına dahildir. KDV Genel Uygulama Tebliği III/B-1.2 bölümüne (sonradan doğan fiyat ve vade farkları) göre vade farkı, asıl teslim veya hizmetin yapıldığı tarihte o işlemin tabi olduğu oranla vergilendirilir ve vade farkı faturasının düzenlendiği döneme ait beyannamede beyan edilir. Bu yüzden %10 KDV'li bir gıda satışının vade farkına %10, %20'lik bir makine satışının vade farkına %20 KDV hesaplanır. 10.07.2023 öncesi yapılan ve o tarihte %8 veya %18 orana tabi olan teslimlerin vade farkı için bu eski oranlar seçilebilir. KDV'den istisna bir teslime bağlı vade farkı için kural olarak asıl işlemin vergilendirme rejimi izlenir; bu durumda %0 seçilir.</p>
<p>Vade farkı satışla birlikte belli ise (ör. taksitli satış) satış faturasında bedele eklenir. Satıştan sonra ortaya çıkan vade farkı için ayrı bir fatura düzenlenir. Alıcı açısından vade farkı faturasındaki KDV, genel şartlar çerçevesinde indirim konusu yapılır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Vade farkı talep edebilmek için oranın sözleşme veya fatura gibi bir belgeyle önceden kararlaştırılmış olması gerekir. Anlaşma yoksa ticari işlerde temerrüt faizi 3095 sayılı Kanun'a göre işler; bunun için <a href="/araclar/yasal-faiz-hesaplama">Yasal Faiz Hesaplama</a> aracına bakın.</li>
<li>Vade farkı hesaplanacak tutar çoğunlukla KDV dahil fatura toplamıdır, çünkü alıcının geciktirdiği borç budur. Sözleşmeniz farklı bir esas öngörüyorsa tutarı ona göre girin.</li>
<li>Kısmi ödemelerde her ödeme için kalan tutar ve gün sayısıyla ayrı hesap yapın. Birden fazla çek veya senedin tek bir vade tarihine indirgenmesi için <a href="/araclar/ortalama-vade-hesaplama">Ortalama Vade Hesaplama</a> aracını kullanabilirsiniz.</li>
<li>Ödeme vadeden önce yapılırsa vade farkı doğmaz; erken ödeme indirimi bir iskonto konusudur.</li>
</ul>

<p>Hareketli bir cari hesabın bakiyesine faiz yürütülecekse <a href="/araclar/adat-hesaplama">adat hesaplama</a> aracını kullanın.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Katma Değer Vergisi Kanunu</a> md. 24/c (vade farkının matraha dahil olması) ve md. 28 (oranlar); KDV Genel Uygulama Tebliği III/B-1.2 (sonradan doğan fiyat ve vade farkları; asıl işlemin oranı); Cumhurbaşkanı Kararı ile belirlenen %1, %10 ve %20 oranları (10.07.2023'ten önce %1, %8 ve %18). Vade farkı oranı yasal bir oran değildir; taraflarca belirlenir.</p>
HTML,
    'faq' => [
        ['q' => 'Vade farkı nasıl hesaplanır?', 'a' => 'Aylık oranda tutar × oran × gün / 30, yıllık oranda tutar × oran × gün / 365. 100.000 TL için aylık %4 ve 45 gün: 100.000 × 0,04 × 45 / 30 = 6.000 TL.'],
        ['q' => 'Vade farkına KDV uygulanır mı?', 'a' => 'Evet. KDV Kanunu md. 24/c\'ye göre vade farkı matraha dahildir ve asıl mal veya hizmetin KDV oranıyla vergilendirilir. 6.000 TL vade farkının %20 KDV\'si 1.200 TL\'dir.'],
        ['q' => 'Vade farkı faturası hangi KDV oranıyla kesilir?', 'a' => 'Vade farkının ilişkin olduğu teslim veya hizmetin yapıldığı tarihteki oranla kesilir. %10\'luk bir teslimin vade farkı %10, %20\'lik bir teslimin vade farkı %20 KDV\'ye tabidir.'],
        ['q' => 'Gün sayısı nasıl belirlenir?', 'a' => 'Vade tarihi ile ödeme tarihi arasındaki takvim günüdür; vade günü sayılmaz, ödeme günü sayılır. 31.10.2026 vadeli alacak 15.12.2026\'da ödenirse süre 45 gündür.'],
        ['q' => 'Sözleşmede vade farkı yoksa ne talep edilebilir?', 'a' => 'Kararlaştırılmış bir vade farkı yoksa temerrüt hâlinde 3095 sayılı Kanun\'a göre yasal veya ticari temerrüt faizi işletilebilir.'],
    ],
];
