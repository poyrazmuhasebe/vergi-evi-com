<?php
declare(strict_types=1);

return [
    'slug' => 'sgk-tesvik-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'İşverenin her çalışan için ödediği SGK payının bir kısmını teşvikle devlet ya da İşsizlik Sigortası Fonu üstlenir; Hazine prim indirimi ve asgari ücret desteğinin aylık etkisi çalışan sayısıyla birlikte verilir.',
    'content' => <<<'HTML'
<h2>SGK teşviki nasıl hesaplanır?</h2>
<p>İşveren, her çalışan için prime esas kazanç (PEK) üzerinden işveren SGK payı ve işsizlik sigortası işveren payı öder. Teşvikler bu yükün bir kısmını devletin ya da İşsizlik Sigortası Fonu'nun üstlenmesi demektir. Araç kuralı açık iki desteği hesaplar: 5510 sayılı Kanun md. 81/1-ı kapsamındaki hazine prim indirimi ve 5510 geçici md. 112 kapsamındaki asgari ücret desteği. Şartları çalışana ve işyerine göre değişen diğer teşvikler aşağıda bilgi olarak listelenir.</p>
<h2>Formül</h2>
<ul>
<li><code>PEK = brüt ücret</code>; gün orantılı tabanın (asgari ücret / 30 × gün) altındaysa tabana, tavanın (taban × 9) üstündeyse tavana çekilir.</li>
<li><code>İşveren primi = PEK × işveren SGK oranı + PEK × %2</code> (işveren SGK payı ve işsizlik işveren payı; o yıl yürürlükteki oranlar)</li>
<li><code>Hazine indirimi = PEK × teşvik puanı / 100</code>. 2026'da imalat sektöründe (NACE C) 5 puan, diğer sektörlerde 2 puandır.</li>
<li><code>Asgari ücret desteği = günlük destek × prim günü</code>; 2026'da günlük 42,33 TL, 30 gün için 1.269,90 TL. İşyerinde desteklenen toplam gün, 2025'in aynı ayında günlük PEK'i 1.300 TL (toplu iş sözleşmesi kapsamındaki işyerlerinde 2.600 TL) ve altında bildirilen sigortalıların gün sayısını aşamaz.</li>
<li><code>Teşvik sonrası işveren primi = işveren primi − hazine indirimi − asgari ücret desteği</code></li>
</ul>
<h2>Örnek hesaplama</h2>
<p>Asgari ücretle (33.030,00 TL brüt, günlük PEK 1.101,00 TL), 30 gün çalışan 10 kişilik bir işyerinde 2026 için teşvik tutarları:</p>
<table>
<thead><tr><th>Kalem</th><th>İmalat dışı (2 puan)</th><th>İmalat (5 puan)</th></tr></thead>
<tbody>
<tr><td>Hazine indirimi, kişi başı</td><td>33.030,00 × %2 = 660,60 TL</td><td>33.030,00 × %5 = 1.651,50 TL</td></tr>
<tr><td>Hazine indirimi, 10 kişi</td><td>6.606,00 TL</td><td>16.515,00 TL</td></tr>
<tr><td>Asgari ücret desteği, 10 kişi</td><td>12.699,00 TL</td><td>12.699,00 TL</td></tr>
<tr><td>Aylık toplam teşvik</td><td><strong>19.305,00 TL</strong></td><td><strong>29.214,00 TL</strong></td></tr>
</tbody>
</table>
<p>Teşvik sonrası işveren primi, toplam işveren priminden teşvik düşülerek bulunur; araç işveren primini o yılın işveren SGK ve işsizlik oranlarıyla hesaplar. Örnek, işyerinin 2025'in aynı ayında da 10 kişiyi 30'ar gün günlük 1.300 TL ve altı PEK ile bildirdiğini varsayar.</p>
<p>Hazine indirimi 2027'nin 42.966,00 TL'lik brüt asgari ücretinde ({{yeniyil:kayit-asgari-ucret-2027}}) kişi başı 859,32 TL, imalatta 2.148,30 TL'ye çıkar.</p>
<h2>Bilgi olarak: diğer işveren teşvikleri</h2>
<p>Aşağıdakiler araçta hesaplanmaz; şartları çalışanın yaşına, işsizlik süresine, kayıtlı olduğu listelere ve işyerinin önceki istihdamına göre değişir.</p>
<ul>
<li><strong>4447 sayılı Kanun geçici md. 10 (6111 teşviki):</strong> genç ve kadın istihdamında, ilave istihdam şartıyla işveren SGK payının tamamı, 12 ile 54 ay arasında değişen sürelerle İşsizlik Sigortası Fonu'ndan karşılanır. Hazine indirimiyle birlikte uygulanmaz. Madde, 7599 sayılı Kanunun 3. maddesiyle (Resmî Gazete 10.12.2026, sayı 33456) 31.12.2028'e kadar uygulanır; Cumhurbaşkanı bu süreyi 31.12.2029'a kadar uzatabilir. Daha önce süre 10769 sayılı Cumhurbaşkanı Kararıyla (Resmî Gazete 25.12.2025) 31.12.2026'ya uzatılmıştı.</li>
<li><strong>Engelli çalışan teşviki (5510 md. 81 ve 4857 md. 30):</strong> kontenjan dahilinde çalıştırılan engelli sigortalıların işveren payı Hazine tarafından karşılanır.</li>
<li><strong>Ar-Ge ve tasarım merkezleri (5746 sayılı Kanun):</strong> Ar-Ge personelinin işveren payının yarısı Hazine tarafından karşılanır.</li>
<li><strong>Yatırım teşvik belgesi kapsamındaki sigorta primi desteği:</strong> belgede yazan ilave istihdam için, bölgeye ve süreye göre işveren payı desteklenir.</li>
<li><strong>İşbaşı eğitim programı ve mesleki eğitim sonrası istihdam:</strong> İŞKUR programlarından gelenler için ek süreler ve destekler söz konusu olabilir.</li>
</ul>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Teşvik için kural olarak SGK'ya vadesi geçmiş prim borcu olmamalı, aylık prim ve hizmet belgeleri süresinde verilmeli, kayıt dışı sigortalı çalıştırılmamalıdır.</li>
<li>Aynı çalışan için birden fazla teşvikin şartı sağlanıyorsa genellikle yalnız biri uygulanır; işveren en avantajlısını seçer.</li>
<li>Asgari ücret desteği özel sektör işverenlerine verilir; kamu idareleri yararlanamaz. Destekli gün sayısı 2025'in aynı ayında günlük PEK'i 1.300 TL (TİS'te 2.600 TL) ve altında bildirilenlerin prim gün sayısıyla sınırlıdır ve 2026'daki sigortalı sayısı 2025'te en az sigortalı bildirilen ayın altına düşerse destek uygulanmaz. Araç bu sınırları hesaba katmaz.</li>
<li>İmalattaki 5 puan (5510 geçici md. 108) 31.12.2027'ye kadar uygulanır; süre 12145 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261224-17.pdf">Resmî Gazete 24.12.2026, sayı 33470</a>) ile bir yıl uzatıldı. Asgari ücret desteği ise 31.12.2026'da biter. Asgari Ücret Tespit Komisyonu 2027 için aylık 2.270 TL destek önerdi (<a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>); uygulanması için kanun gerekir, kanun henüz çıkmadı. Araç, hesap dönemi 31.12.2026'dan sonraysa desteği sıfır alır.</li>
<li>Sektör puanı, SGK sisteminde işyerinin NACE koduna göre otomatik belirlenir; NACE değişikliği izleyen aydan itibaren uygulanır.</li>
</ul>
<p>Teşvik sonrası toplam personel maliyeti için <a href="/araclar/isveren-maliyeti-hesaplama">işveren maliyeti hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 81/1-ı (prim indirimi; 7566 sayılı Kanunla 2026'da imalat dışı 2 puan, imalatta geçici md. 108 uyarınca 5 puan — SGK 2026/1 Genelgesi, 06.01.2026), geçici md. 112 (asgari ücret desteği; 7573 sayılı Kanun md. 8 — SGK 2026/8 Genelgesi, 05.03.2026: günlük 42,33 TL; gün sınırının hesabında 2025 aynı ayındaki günlük PEK eşiği 1.300 TL / TİS'li işyerinde 2.600 TL), md. 82 (prime esas kazanç alt ve üst sınırı) ve <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> geçici md. 10 (7599 sayılı Kanun md. 3 ile 31.12.2028'e kadar). Kaynaklar: SGK genelgeleri (alomaliye.com yayımı), mevzuat.gov.tr, Resmî Gazete; kaynak ve kontrol tarihi 15.12.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Hazine prim indirimi 2026\'da kaç puan?', 'a' => '7566 sayılı Kanunla 2026\'da imalat sektöründe (NACE C) 5 puan, diğer sektörlerde 2 puandır. Asgari ücretli bir çalışan için 30 günde imalatta 33.030,00 × %5 = 1.651,50 TL, diğer sektörlerde 660,60 TL\'dir. Puanlar 2027\'de de aynıdır: imalattaki 5 puan 31.12.2027\'ye uzatıldı.'],
        ['q' => 'Hazine indirimi ve 6111 teşviki birlikte uygulanır mı?', 'a' => 'Hayır. 6111 teşviki işveren payının tamamını kapsadığı için aynı çalışan için hazine indirimiyle birlikte uygulanmaz.'],
        ['q' => 'Asgari ücret desteği hangi çalışanlar için verilir?', 'a' => '2026\'da özel sektör işverenlerine, prim gün sayısı başına günlük 42,33 TL olarak verilir (SGK 2026/8 Genelgesi). Desteklenen gün, 2025\'in aynı ayında günlük PEK\'i 1.300 TL (TİS kapsamındaki işyerlerinde 2.600 TL) ve altında bildirilen sigortalıların gün sayısıyla sınırlıdır. Ayrıca başvuru gerekmez; SGK hesaplayıp prim borcundan mahsup eder.'],
        ['q' => 'Prim borcum varsa teşvikten yararlanabilir miyim?', 'a' => 'Vadesi geçmiş prim borcu olan işverenler kural olarak teşviklerden yararlanamaz. Borç tecil veya yapılandırma kapsamındaysa ve taksitler düzenli ödeniyorsa yararlanma imkânı olabilir.'],
    ],
    'settings' => [
        ['sgktesvik_asgari_destek', '1269.90', 'SGK teşvik: asgari ücret desteği (TL/kişi, 30 gün) — SGK 2026/8, günlük 42,33 TL', 80],
        ['sgktesvik_asgari_destek_donem', '2026', 'SGK teşvik: asgari ücret desteği tutarının ait olduğu dönem', 81],
        ['sgktesvik_destek_bitis', '2026-12-31', 'SGK teşvik: asgari ücret desteğinin son geçerli günü (YYYY-AA-GG; 7573 s.K., uzatılırsa güncelleyin)', 82],
    ],
];
