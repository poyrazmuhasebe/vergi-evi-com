<?php
declare(strict_types=1);

return [
    'slug' => 'yapilandirma-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'short_desc' => '7440 ve 7326 sayılı Kanunların katsayılarıyla vergi borcu yapılandırma senaryosu: peşin ve taksitli ödeme tutarları.',
    'intro' => 'Vadesi geçmiş borç için yapılandırmaya tecilden farklı olarak yalnız bir kanun çıktığında başvurulabilir; borç özel bir kanunla, gecikme zammı gibi fer\'i alacaklardan kısmen vazgeçilerek yeniden hesaplanır. Vergi ve SGK borçlarında senaryolar geçmiş kanunların katsayılarıyla kurulur.',
    'content' => <<<'HTML'
<h2>Borç yapılandırması nedir?</h2>
<p>Yapılandırma, vadesi geçmiş vergi, SGK primi ve diğer kamu alacaklarının özel bir kanunla, fer'i alacaklardan (gecikme zammı, gecikme faizi, bazı cezalar) kısmen vazgeçilerek yeniden hesaplanması ve peşin ya da taksitle ödenmesidir. Son yıllarda 6736, 7143, 7256, 7326 ve 7440 sayılı kanunlarla benzer düzenlemeler yapılmıştır. Her zaman başvurulabilen tecilden farkı, yalnız bir kanun çıktığında ve o kanunun süresi içinde başvurulabilmesidir.</p>
<p><strong>Güncel durum:</strong> 15.12.2026 itibarıyla başvurusu açık bir genel yapılandırma kanunu tespit edilmemiştir; araç geçmiş kanunların katsayılarıyla senaryo hesabı yapar. Esnafın borçlarına ilişkin teklif (2/3751, TBMM'ye geliş 26.06.2026) Resmî Gazete'de kanun olarak yayımlanmamıştır; içeriği bu hesaba yansıtılmamıştır. 2026'daki düzenlemeler yapılandırma değil tecil niteliğindedir: 7582 sayılı Kanun ile 72 aya kadar tecil, Seri: B Sıra No: 20 tebliği (başvuru süresi 31.08.2026'da bitti) ve 05.02.2027'ye kadar başvurulabilen yıllık %18 faizli tecil (Seri: B Sıra No: 21, aşağıda).</p>
<p>2026 yılında basında "yapılandırma" olarak anılan uygulama, Tahsilat Genel Tebliği (Seri: B Sıra No: 20, Resmî Gazete 16.06.2026) ile getirilen düşük faizli tecildir: gecikme zammı silinmez, Yİ-ÜFE güncellemesi yapılmaz; 05.06.2026 dahil vadesi geçmiş vergi dairesi borçları yıllık %29 tecil faiziyle 72 aya kadar taksitlendirilebilmiştir. Başvuru süresi 31.08.2026 tarihinde sona ermiştir. Tahsilat Genel Tebliği (Seri: B Sıra No: 21, Resmî Gazete 03.12.2026) ise 30.11.2026 dahil vadesi gelmiş vergi dairesi borçlarına, 05.02.2027'ye kadar başvurulursa yıllık %18 tecil faiziyle 72 aya kadar taksit imkânı verir; bu da gecikme zammını silmez. SGK prim borçlarında aynı oran 2026/24 sayılı Genelgeyle uygulanır.</p>

<h2>Hazır senaryolar</h2>
<p>Araçta iki geçmiş kanunun ödeme hükümleri hazır senaryo olarak bulunur. Her ikisinde de tutarın tamamı ilk taksit süresinde peşin ödenirse katsayı uygulanmaz ve Yİ-ÜFE esasıyla hesaplanan tutarın %90'ından vazgeçilir.</p>
<table>
<thead><tr><th>Kanun</th><th>Taksit aralığı</th><th>Taksit sayısı ve katsayı</th><th>Diğer</th></tr></thead>
<tbody>
<tr><td>7440 sayılı Kanun md. 9 (2023)</td><td>Aylık</td><td>12 → 1,09; 18 → 1,135; 24 → 1,18; 36 → 1,27; 48 → 1,36</td><td>—</td></tr>
<tr><td>7326 sayılı Kanun md. 9 (2021)</td><td>İki ayda bir</td><td>6 → 1,09; 9 → 1,135; 12 → 1,18; 18 → 1,27</td><td>İlk taksit süresinde ödenip kalanın tamamı ikinci taksit süresinde ödenirse Yİ-ÜFE tutarından ayrıca %50 indirim yapılır (7326 s.K. md. 9/3-b: tamamının ilk iki taksit süresinde ödenmesi hâlinde katsayı uygulanmaz)</td></tr>
</tbody>
</table>
<p>Yeni bir kanun yayımlandığında "Kendi değerlerim" seçeneğiyle kanundaki oran ve katsayıları girerek ön hesap yapabilirsiniz.</p>

<h2>Yapılandırma nasıl hesaplanır?</h2>
<ol>
<li><strong>Asıl borç</strong> belirlenir. Vergi aslı veya prim aslı yapılandırmada genellikle olduğu gibi kalır.</li>
<li>Gecikme zammı ve gecikme faizi yerine, vade tarihinden kanunun yayımına kadar geçen süredeki <strong>Yİ-ÜFE aylık değişim oranları</strong> esas alınarak bir güncelleme tutarı hesaplanır.</li>
<li>Asıl borç ile güncelleme tutarının toplamı <strong>yapılandırılmış tutardır</strong>.</li>
<li>Peşin ödemede katsayı uygulanmaz ve kanunda belirtilen tutardan (7326 ve 7440'ta Yİ-ÜFE tutarından) belirli bir oranda indirim yapılır.</li>
<li>Taksitli ödemede yapılandırılmış tutar, seçilen taksit sayısına karşılık gelen <strong>katsayıyla</strong> çarpılır ve taksit sayısına bölünür.</li>
</ol>

<h2>Formül</h2>
<ul>
<li><code>Güncelleme tutarı = Asıl borç × Yİ-ÜFE oranı / 100</code></li>
<li><code>Yapılandırılmış tutar = Asıl borç + Güncelleme tutarı</code></li>
<li><code>Peşin tutar = Yapılandırılmış tutar − İndirim tabanı × Peşin indirim oranı / 100</code></li>
<li><code>Taksitli toplam = Yapılandırılmış tutar × Katsayı</code>, <code>Taksit = Taksitli toplam / Taksit sayısı</code></li>
</ul>

<h2>Örnek hesaplama</h2>
<p>Asıl vergi borcu <strong>100.000,00 TL</strong>, bugüne kadar işlemiş gecikme zammı 45.000,00 TL olsun. Yapılandırmasız durumda ödenecek tutar 145.000,00 TL'dir. Yİ-ÜFE güncelleme oranının %30 olduğu varsayılsın (oran borcun vadesine göre değişir; burada örnek değerdir). Güncelleme tutarı 100.000 × %30 = 30.000,00 TL, yapılandırılmış tutar 130.000,00 TL olur. 7440 sayılı Kanun katsayılarıyla sonuç:</p>
<table>
<thead><tr><th>Seçenek</th><th>Hesap</th><th>Toplam</th><th>Aylık taksit</th><th>Yapılandırmasız duruma göre</th></tr></thead>
<tbody>
<tr><td>Peşin</td><td>130.000 − 30.000 × %90</td><td>103.000,00 TL</td><td>—</td><td>42.000,00 TL daha az</td></tr>
<tr><td>12 taksit</td><td>130.000 × 1,09</td><td>141.700,00 TL</td><td>11.808,33 TL</td><td>3.300,00 TL daha az</td></tr>
<tr><td>18 taksit</td><td>130.000 × 1,135</td><td>147.550,00 TL</td><td>8.197,22 TL</td><td>2.550,00 TL daha fazla</td></tr>
<tr><td>24 taksit</td><td>130.000 × 1,18</td><td>153.400,00 TL</td><td>6.391,67 TL</td><td>8.400,00 TL daha fazla</td></tr>
<tr><td>36 taksit</td><td>130.000 × 1,27</td><td>165.100,00 TL</td><td>4.586,11 TL</td><td>20.100,00 TL daha fazla</td></tr>
<tr><td>48 taksit</td><td>130.000 × 1,36</td><td>176.800,00 TL</td><td>3.683,33 TL</td><td>31.800,00 TL daha fazla</td></tr>
</tbody>
</table>
<p>Aynı borç 7326 sayılı Kanun senaryosunda 6 taksitte 141.700,00 TL (iki ayda bir 23.616,67 TL) tutar; tamamı ilk iki taksit süresinde ödenirse 130.000 − 30.000 × %50 = 115.000,00 TL ödenir. Uzun vadeli taksit, katsayı nedeniyle yapılandırmasız tutarı aşabilir.</p>

<h2>Yapılandırma yokken %18 tecil ne kadar tutar?</h2>
<p>Yapılandırma kanunu yokken aynı 145.000,00 TL'lik borç (asıl 100.000 TL ve gecikme zammı 45.000 TL) için başvurulabilen yol, Seri: B Sıra No: 21 kapsamındaki yıllık %18 faizli tecildir. Gecikme zammı silinmez; tutarın tamamı taksitlenir, her taksite tecil faizi eklenir. 15.01.2027'de başvurup ilk taksiti 15.02.2027'de ödeyen borçlu için <a href="/araclar/tecil-faizi-hesaplama">tecil faizi hesaplama</a> aracının sonucu:</p>
<table>
<thead><tr><th>Seçenek</th><th>Toplam faiz</th><th>Toplam ödeme</th><th>Ortalama taksit</th></tr></thead>
<tbody>
<tr><td>12 taksit, %18 tecil</td><td>14.348,96 TL</td><td>159.348,96 TL</td><td>13.279,08 TL</td></tr>
<tr><td>24 taksit, %18 tecil</td><td>27.613,47 TL</td><td>172.613,47 TL</td><td>7.192,23 TL</td></tr>
</tbody>
</table>
<p>Yukarıdaki 7440 senaryosunda (Yİ-ÜFE oranı %30 varsayımıyla) aynı borç 12 taksitte 141.700,00 TL, 24 taksitte 153.400,00 TL tutuyordu. Fark, yapılandırmanın gecikme zammı yerine Yİ-ÜFE güncellemesi uygulamasından gelir. Yeni bir kanun çıkacağı kesin değildir; beklerken borca gecikme zammı işlemeye devam eder.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Her yapılandırma kanunu kapsamı (hangi borçlar, hangi dönemler), oranları, katsayıları ve başvuru sürelerini kendisi belirler; yeni kanunun katsayıları farklı olabilir.</li>
<li>Yİ-ÜFE oranı vade tarihine göre her borç kalemi için ayrı hesaplanır; farklı vadeli borçlarda kalem kalem hesap yapın.</li>
<li>Taksitlerin süresinde ödenmemesi yapılandırmanın bozulmasına ve fer'i alacakların yeniden doğmasına yol açabilir. Kanunlarda genellikle sınırlı sayıda gecikmeye izin verilir.</li>
<li>Vergi cezalarında (vergi ziyaı, usulsüzlük) ve idari para cezalarında indirim kuralları ayrı düzenlenir ve bu hesapta yer almaz. Belediyeler ve spor kulüpleri için kanunlardaki uzun taksit seçenekleri de senaryolara dahil edilmemiştir.</li>
<li>Yapılandırma bilgisi duyurulduğunda bu sayfadaki durum notu güncellenir; resmî tutarı vergi dairesi veya SGK hesaplar.</li>
</ul>

<p>Yapılandırma kapsamı dışındaki vergi borçlarının taksit planı için <a href="/araclar/tecil-faizi-hesaplama">tecil faizi hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p>Her yapılandırma kendi özel kanununa dayanır. Hazır senaryolar: <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7440&amp;MevzuatTur=1&amp;MevzuatTertip=5">7440 sayılı Bazı Alacakların Yeniden Yapılandırılmasına ve Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun</a> md. 9 (<a href="https://www.resmigazete.gov.tr/eskiler/2023/03/20230312.htm">Resmî Gazete 12.03.2023, sayı 32130</a>) ve <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=7326&amp;MevzuatTur=1&amp;MevzuatTertip=5">7326 sayılı Bazı Alacakların Yeniden Yapılandırılmasına ve Bazı Kanunlarda Değişiklik Yapılmasına Dair Kanun</a> md. 9 (<a href="https://www.resmigazete.gov.tr/eskiler/2021/06/20210609.htm">Resmî Gazete 09.06.2021, sayı 31506</a>). Yapılandırmasız durumda gecikme zammı <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Kanun</a> md. 51'e, tecil ise md. 48'e göre uygulanır. Durum bilgisi Resmî Gazete ve Gelir İdaresi duyuruları taranarak kontrol edilmiştir; kontrol tarihi 15.12.2026. Yeni bir düzenleme kısa sürede yayımlanabileceğinden başvurudan önce güncel duyuruyu kontrol edin.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında yürürlükte olan bir vergi yapılandırması var mı?', 'a' => 'Son kontrol tarihi 15.12.2026 itibarıyla başvurusu açık bir genel yapılandırma kanunu tespit edilmemiştir. Esnaf borçlarına ilişkin teklif (2/3751) Resmî Gazete\'de kanun olarak yayımlanmamıştır. 2026\'daki düzenlemeler tecil niteliğindedir: 7582 sayılı Kanun 72 aya kadar tecil imkânı getirmiş, Tahsilat Genel Tebliği (Seri: B Sıra No: 20) kapsamındaki başvuru süresi 31.08.2026\'da sona ermiştir. Seri: B Sıra No: 21 ile 30.11.2026 dahil vadesi gelmiş vergi dairesi borçları için 05.02.2027\'ye kadar yıllık %18 faizli tecil başvurusu yapılabilir. Yeni bir düzenleme yayımlandığında bu sayfa güncellenir.'],
        ['q' => 'Son yapılandırmada taksit katsayıları neydi?', 'a' => '7440 sayılı Kanun md. 9\'a göre aylık taksitlerde 12 taksit için 1,09; 18 için 1,135; 24 için 1,18; 36 için 1,27; 48 için 1,36 katsayısı uygulandı. Peşin ödemede katsayı uygulanmadı ve Yİ-ÜFE tutarının %90\'ından vazgeçildi.'],
        ['q' => 'Yapılandırma ile tecil arasındaki fark nedir?', 'a' => 'Yapılandırma, özel bir kanunla getirilir ve gecikme zammı yerine genellikle daha düşük olan Yİ-ÜFE güncellemesi uygular. Tecil ise 6183 sayılı Kanun md. 48\'e göre her zaman başvurulabilen bir taksitlendirmedir; gecikme zammı silinmez ve tecil faizi eklenir.'],
        ['q' => 'Yİ-ÜFE güncelleme oranını nasıl bulurum?', 'a' => 'Kanunlar genellikle vade tarihinden kanunun yayım tarihine kadar geçen aylardaki Yİ-ÜFE aylık değişim oranlarının toplamını esas alır. Oranlar TÜİK tarafından yayımlanır; kanun yayımlandığında Gelir İdaresi ve SGK uygulama tebliğlerinde ayrıntıyı açıklar.'],
        ['q' => 'Banka kredisi ya da kredi kartı borcu bu araçla yapılandırılır mı?', 'a' => 'Hayır. Bu hesap vergi ve SGK gibi kamu alacaklarının yapılandırma kanunlarına göre yapılır. Banka borcunun yeniden yapılandırılması bankayla yapılan yeni bir kredi sözleşmesidir; yeni taksit tutarı ve toplam maliyet için Kredi Hesaplama aracı kullanılabilir.'],
        ['q' => 'Yapılandırmanın faiz oranı nedir?', 'a' => 'Geçmiş yapılandırma kanunlarında faiz yerine taksit sayısına bağlı katsayı uygulandı. 7440 sayılı Kanunda yapılandırılmış tutar 12 taksitte 1,09; 24 taksitte 1,18; 48 taksitte 1,36 ile çarpıldı. Bugün başvurulabilen %18 tecilde ise her taksite gün sayısına göre tecil faizi eklenir.'],
        ['q' => 'Uzun vadeli taksit her zaman avantajlı mı?', 'a' => 'Hayır. Taksit katsayısı yükseldikçe toplam tutar artar ve bazı durumlarda yapılandırmasız borcu bile aşabilir. Araçtaki karşılaştırma sütunu her seçeneğin farkını gösterir.'],
    ],
    'settings' => [
        ['yapilandirma_yururlukte', '0', 'Yapılandırma — başvurusu açık kanun var mı? (1 = evet, 0 = hayır)', 60],
        ['yapilandirma_kanun', '', 'Yapılandırma — yürürlükteki kanunun adı (sayfada gösterilir)', 61],
        ['yapilandirma_kontrol_tarihi', '2026-12-15', 'Yapılandırma — durum bilgisinin son kontrol tarihi (YYYY-AA-GG)', 62],
        [
            'yapilandirma_senaryolar',
            '{"7440":{"ad":"7440 sayılı Kanun md. 9 (2023)","aralik":"aylık","pesin":90,"baz":"guncelleme","iki":0,"taksit":[[12,1.09],[18,1.135],[24,1.18],[36,1.27],[48,1.36]]},'
                . '"7326":{"ad":"7326 sayılı Kanun md. 9 (2021)","aralik":"iki ayda bir","pesin":90,"baz":"guncelleme","iki":50,"taksit":[[6,1.09],[9,1.135],[12,1.18],[18,1.27]]}}',
            'Yapılandırma — hazır senaryolar (JSON: ad, aralik, pesin %, baz, iki = ilk iki taksitte indirim %, taksit [[sayı, katsayı]]; en çok 5 satır)',
            63,
        ],
    ],
];
