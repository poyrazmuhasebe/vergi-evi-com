<?php
declare(strict_types=1);

return [
    'slug' => 'fatura-iptal-suresi',
    'name' => 'Fatura İptal ve İtiraz Süresi Hesaplama',
    'category' => 'fatura-ve-belge',
    'icon' => 'calendar',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Hatalı faturayı düzeltmenin yolu faturanın türüne ve aradan geçen süreye göre değişir: e-Arşiv ve e-Fatura iptal talebinin, TTK md. 21/2 itirazının ve VUK md. 231/5 fatura düzenleme süresinin son günü ayrı ayrıdır.',
    'content' => <<<'HTML'
<h2>Hangi süreler hesaplanır?</h2>
<p>Hatalı bir faturayı düzeltmenin yolu, faturanın türüne ve aradan geçen süreye göre değişir. Araç dört süreyi birlikte gösterir:</p>
<table>
<thead><tr><th>Süre</th><th>Uzunluk</th><th>Başlangıç</th><th>Tatilde uzar mı?</th></tr></thead>
<tbody>
<tr><td>e-Arşiv fatura / e-SMM iptal talebi</td><td>8 gün</td><td>Alıcıya iletildiği tarih</td><td>Hayır (GİB sistemi)</td></tr>
<tr><td>e-Fatura iptal talebi (temel senaryo) veya ret yanıtı (ticari senaryo)</td><td>8 gün</td><td>Alıcıya iletildiği tarih</td><td>Hayır (GİB sistemi)</td></tr>
<tr><td>Fatura içeriğine itiraz (TTK md. 21/2)</td><td>8 gün</td><td>Faturanın alındığı tarih</td><td>TBK md. 93'e göre uzayabilir</td></tr>
<tr><td>İtiraz talebinin kabulü (Ba-Bs etkisi)</td><td>İzleyen ayın 15'i</td><td>Faturanın ait olduğu ay</td><td>Hayır</td></tr>
<tr><td>Fatura düzenleme (VUK md. 231/5)</td><td>7 gün</td><td>Teslim veya hizmet tarihi</td><td>Araç uzatmaz</td></tr>
</tbody>
</table>
<p>GİB'in Ocak 2025 tarihli e-Arşiv ve e-Fatura iptal, ihtar/itiraz bildirim kılavuzlarına göre iptal işlemlerinde 8 günlük süre e-belgenin alıcıya iletilme tarihinden itibaren başlar ve iptal her durumda bu süre içinde yapılmalıdır; 8 günü aşan sürelerde sistem talep oluşturmaya ya da talebi onaylamaya izin vermez. Uygulamada sıkça dile getirilen "7 gün" ifadesi iptal süresi değil, VUK md. 231/5'teki fatura düzenleme süresidir.</p>

<h2>Gün nasıl sayılır?</h2>
<p>Süre "aldığı tarihten itibaren sekiz gün" olarak tanımlandığından faturanın alındığı gün sayılmaz; son gün, alındığı tarihe 8 takvim günü eklenerek bulunur. VUK md. 231/5'te de teslim günü sayılmaz: İstanbul Vergi Dairesi Başkanlığının 17.02.2020 tarihli ve 11395140-105[VUK-1-22879]-177270 sayılı özelgesinde 31 Ocak'ta sevk edilen mal için son günün 7 Şubat olduğu belirtilmiştir. Hafta sonları ve resmî tatiller süreye dahildir.</p>
<p>TTK md. 21/2'deki itiraz süresinin son günü resmî tatile rastlarsa Türk Borçlar Kanunu md. 93 uyarınca süre tatili izleyen ilk güne geçebilir. Araç bu durumda uzamış tarihi ayrıca gösterir, ancak ana sonuç olarak asıl son günü verir. GİB sistemindeki iptal ve ret işlemleri takvim günüyle yürür ve tatil nedeniyle uzamaz.</p>

<h2>Örnek hesaplama</h2>
<p>20 Kasım 2026 Cuma günü e-posta ile iletilen, Kasım ayına ait bir e-Arşiv faturada mal 16 Kasım 2026'da teslim edilmiş olsun:</p>
<ul>
<li><strong>İptal talebi:</strong> 20 Kasım + 8 gün = <strong>28 Kasım 2026 Cumartesi</strong>. Sistem süresi olduğundan uzamaz. 24 Kasım'da kontrol edildiğinde 4 gün kalmıştır.</li>
<li><strong>TTK itirazı:</strong> Asıl son gün yine 28 Kasım 2026 Cumartesidir. TBK md. 93 son günü "kanunlarda tatil olarak kabul edilen" güne rastlayan süreleri uzatır; Cumartesinin bu anlamda tatil sayılıp sayılmadığı tartışmalıdır. Cumartesi tatil sayılırsa süre 30 Kasım 2026 Pazartesi gününe geçer. Hak kaybı riskine karşı itirazı 28 Kasım'a kadar yapmak güvenlidir.</li>
<li><strong>Ba-Bs etkisi:</strong> Fatura Kasım ayına ait olduğundan itiraz talebinin satıcı tarafından en geç <strong>15 Aralık 2026</strong> sonuna kadar kabul edilmesi gerekir.</li>
<li><strong>Düzenleme süresi:</strong> 16 Kasım + 7 gün = 23 Kasım 2026. Fatura 20 Kasım'da düzenlendiği için süre içindedir; araç bu kalemi "Fatura süresinde düzenlenmiş" olarak gösterir.</li>
</ul>

<h2>Süre geçtiyse ne yapılır?</h2>
<ul>
<li>8 günlük iptal süresi geçen e-Arşiv faturada alıcı mükellefse genellikle iade faturası düzenler; alıcı nihai tüketiciyse satıcı iadeyi gider pusulası veya iade belgesiyle belgeleyebilir.</li>
<li>Ticari senaryoda süresinde ret yanıtı verilmeyen e-Fatura kabul edilmiş sayılır; mal iade edilecekse alıcı iade faturası düzenler.</li>
<li>Harici yollarla (noter, taahhütlü mektup, telgraf, KEP) yapılan itiraz, Ba-Bs formlarının doğru oluşması için GİB portalında ayrıca bildirilmelidir.</li>
<li>VUK md. 231/5 süresini aşan fatura düzenlenmemiş sayılır; VUK md. 353 uyarınca özel usulsüzlük cezası söz konusu olabilir. Ceza tutarını <a href="/araclar/vergi-cezasi-hesaplama">Vergi Cezası</a> aracından inceleyebilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 18/3 ve 21/2; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6098&amp;MevzuatTur=1&amp;MevzuatTertip=5">6098 sayılı Türk Borçlar Kanunu</a> md. 93; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 231/5 ve 353; 509 Sıra No.lu VUK Genel Tebliği; GİB e-Arşiv Uygulamaları İptal, İhtar/İtiraz Bildirim Kılavuzu (sürüm 1.1) ve e-Fatura Uygulaması İptal, İhtar/İtiraz Bildirim Kılavuzu (sürüm 1.2), Ocak 2025 (https://ebelge.gib.gov.tr/dosyalar/kilavuzlar/e-Arsiv_Uygulamalari_Iptal_Ihtar_Itiraz_Bildirim_Kilavuzu_V.1.1.pdf ve https://ebelge.gib.gov.tr/dosyalar/kilavuzlar/e-Fatura_Iptal_Ihtar_Itiraz_Bildirim_Kilavuzu_V_1.2.pdf). Resmî tatiller <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Kanun</a>'a göre; dinî bayram tarihleri Diyanet takviminden alınır. Son kontrol: 24.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'e-Arşiv fatura iptal süresi 7 gün mü, 8 gün mü?', 'a' => 'GİB\'in e-Arşiv iptal ve itiraz bildirim kılavuzuna göre iptal süresi, faturanın alıcıya iletildiği tarihten itibaren 8 gündür. 7 gün, VUK md. 231/5\'teki fatura düzenleme süresidir; iki süre sık karıştırılır.'],
        ['q' => 'Son gün hafta sonuna denk gelirse iptal süresi uzar mı?', 'a' => 'GİB sistemindeki iptal talebi ve ret yanıtı takvim günüyle çalışır ve uzamaz. TTK md. 21/2 itirazında ise son gün resmî tatile rastlarsa TBK md. 93\'e göre süre izleyen iş gününe geçebilir (Cumartesinin tatil sayılıp sayılmadığı tartışmalıdır); araç bu tarihi ayrıca gösterir, ancak asıl son gün içinde işlem yapmanız önerilir.'],
        ['q' => 'Faturayı aldığım gün süreye dahil mi?', 'a' => 'Hayır. Süre alındığı günün ertesinden başlar. 3 Kasım\'da alınan bir faturada 8 günlük itiraz süresinin son günü 11 Kasım\'dır.'],
        ['q' => 'İptal talebini karşı taraf onaylamazsa ne olur?', 'a' => 'Kılavuza göre karşı tarafın onaylama zorunluluğu yoktur. İtiraz talebi faturanın ait olduğu ayı izleyen ayın 15. günü sonuna kadar kabul edilmezse fatura, talebi onaylamayan tarafın sanal Ba veya Bs formunda yer almaya devam eder.'],
        ['q' => 'Kâğıt faturaya nasıl itiraz edilir?', 'a' => 'Faturanın alındığı tarihten itibaren 8 gün içinde noter, taahhütlü mektup, telgraf veya güvenli elektronik imzalı KEP ile itiraz edilir (TTK md. 18/3 ve 21/2). Süresinde itiraz edilmeyen faturanın içeriği kabul edilmiş sayılır.'],
    ],
];
