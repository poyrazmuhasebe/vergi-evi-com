<?php
declare(strict_types=1);

return [
    'slug' => 'e-tebligat-sure-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'e-Tebligat Tebliğ Tarihi ve Süre Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'short_desc' => 'e-Tebligat hangi gün tebliğ edilmiş sayılır (iletimi izleyen 5. gün), dava, uzlaşma, ceza indirimi ve ödeme emri süreleri ne zaman biter?',
    'intro' => 'e-Tebligat, iletildiği tarihi izleyen beşinci günün sonunda tebliğ edilmiş sayılır; daha önce açmanız bu tarihi öne çekmez. Dava, uzlaşma, cezada indirim ve ödeme emrine itiraz süreleri bu tarihe göre işler, hafta sonu, resmî tatil, mali tatil ve adli ara verme hesaba katılır.',
    'content' => <<<'HTML'
<h2>e-Tebligat ne zaman tebliğ edilmiş sayılır?</h2>
<p>Vergi Usul Kanununun 107/A maddesine göre elektronik ortamda tebligat, muhataba <strong>iletildiği tarihi izleyen beşinci günün sonunda</strong> yapılmış sayılır. Madde 7587 sayılı Kanunun 9. maddesiyle değişti ve 01.07.2026'dan itibaren "elektronik adrese ulaştığı" yerine "sistem ile muhatabına iletildiği" ifadesini kullanıyor; hesap kuralı aynı kaldı. Tebligatı beşinci günden önce açmanız tebliğ tarihini öne çekmez.</p>
<p>Örneğin 03.12.2026 Perşembe günü iletilen ihbarname 08.12.2026 Salı günü tebliğ edilmiş sayılır.</p>

<h2>Süreler nasıl hesaplanır?</h2>
<p>Gün olarak belirlenen sürelerde tebliğ günü sayılmaz; süre ertesi gün başlar ve son günün mesai saati bitiminde sona erer. Aradaki tatiller süreye dahildir. Son gün hafta sonuna ya da resmî tatile rastlarsa süre izleyen ilk iş gününün bitimine kadar uzar (VUK md. 18, İYUK md. 8).</p>
<table>
<thead><tr><th>Belge</th><th>Süre</th><th>Uzunluk</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>Vergi / ceza ihbarnamesi</td><td>Vergi mahkemesinde dava</td><td>30 gün</td><td>İYUK md. 7</td></tr>
<tr><td>Vergi / ceza ihbarnamesi</td><td>Cezada indirim başvurusu</td><td>30 gün</td><td>VUK md. 376</td></tr>
<tr><td>Vergi / ceza ihbarnamesi</td><td>Tarhiyat sonrası uzlaşma başvurusu</td><td>30 gün</td><td>VUK ek md. 1, Uzlaşma Yönetmeliği md. 9</td></tr>
<tr><td>Ödeme emri</td><td>Dava (itiraz)</td><td>15 gün</td><td>6183 s. K. md. 58</td></tr>
<tr><td>Ödeme emri</td><td>Ödeme veya mal bildirimi</td><td>15 gün</td><td>6183 s. K. md. 55</td></tr>
<tr><td>Diğer idari işlem</td><td>İdare mahkemesinde dava</td><td>60 gün</td><td>İYUK md. 7</td></tr>
</tbody>
</table>

<h2>Mali tatil</h2>
<p>Her yıl 1–20 Temmuz arası mali tatildir (5604 sayılı Kanun md. 1). Araç mali tatili şu kurallarla uygular:</p>
<ul>
<li>Tebliğ mali tatil içindeyse süre tatilin son gününden itibaren işlemeye başlar (md. 1/5).</li>
<li>Vergiyle ilgili işlemlere karşı dava açma süresi mali tatil boyunca işlemez; tatil bitince kaldığı yerden devam eder (md. 1/3).</li>
<li>Uzlaşma ve cezada indirim başvurusunun son günü mali tatile rastlarsa süre tatilin bitiminden itibaren 7 gün uzar (md. 1/2-c).</li>
<li>Mali tatilin bitimini izleyen 5 gün içinde biten süreler 5. günün mesai bitiminde sona erer (md. 1/6).</li>
<li>ÖTV, BSMV, ÖİV, şans oyunları vergisi ile gümrük idareleri, il özel idareleri ve belediyelerin vergi, resim ve harçlarında mali tatil uygulanmaz (md. 1/7); bu durumda formdaki kutuyu işaretleyin.</li>
</ul>
<p>Haziranın son günü tatile rastlarsa mali tatil temmuzun ilk iş gününü izleyen gün başlar. 6183 sayılı Kanundaki ödeme emri sürelerine mali tatilin uygulanıp uygulanmayacağı tartışmalı olduğundan araç bu süreleri uzatmaz.</p>

<h2>Adli ara verme</h2>
<p>İdare ve vergi mahkemeleri her yıl 20 Temmuz – 31 Ağustos arasında çalışmaya ara verir (İYUK md. 61). İYUK'taki dava açma süresinin son günü bu döneme rastlarsa süre, ara vermenin bittiği günü izleyen günden itibaren 7 gün uzar (İYUK md. 8/3); son gün böylece 7 Eylül olur, o gün tatilse izleyen iş günü. Bu uzama cezada indirim, uzlaşma ve 6183 sayılı Kanundaki süreler için uygulanmaz.</p>

<h2>Örnek hesaplama</h2>
<ul>
<li><strong>İhbarname, iletim 03.12.2026:</strong> tebliğ 08.12.2026; dava ve cezada indirim başvurusu için son gün <strong>07.01.2027 Perşembe</strong>.</li>
<li><strong>Ödeme emri, iletim 25.12.2026:</strong> tebliğ 30.12.2026; 15 günlük süre <strong>14.01.2027 Perşembe</strong> sona erer.</li>
<li><strong>İhbarname, iletim 11.04.2027:</strong> tebliğ 16.04.2027. Otuzuncu gün 16.05.2027 Pazar ve Kurban Bayramının ilk günü; bayram ve 19 Mayıs nedeniyle dava için son gün <strong>20.05.2027 Perşembe</strong>.</li>
<li><strong>İhbarname, iletim 02.07.2027:</strong> tebliğ 07.07.2027 mali tatil içinde olduğundan süreler 20.07.2027'den itibaren işler. Cezada indirim ve uzlaşma başvurusu <strong>19.08.2027 Perşembe</strong> günü biter; dava süresinin son günü adli ara vermeye rastladığından dava için son gün <strong>07.09.2027 Salı</strong>.</li>
<li><strong>İhbarname, iletim 08.06.2026:</strong> tebliğ 13.06.2026. Cezada indirim ve uzlaşma başvurusunun otuzuncu günü (13.07.2026) mali tatile rastladığından süre <strong>27.07.2026 Pazartesi</strong> günü biter. Dava süresi mali tatilde işlemez: 02.08.2026'ya uzar, bu da adli ara vermeye rastladığından son gün <strong>07.09.2026 Pazartesi</strong> olur.</li>
</ul>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Süreyi tebligatı açtığınız günden başlatmak: esas olan iletimi izleyen beşinci gündür.</li>
<li>Tebliğ gününü de süreye saymak: süre ertesi gün başlar.</li>
<li>Adli ara vermeyi uzlaşma ya da cezada indirim başvurusuna da uygulamak; bu başvurular adli ara vermeden değil mali tatilden yararlanır.</li>
<li>ÖTV, BSMV ya da belediye vergisi ihbarnamesinde mali tatil uzaması beklemek.</li>
<li>Arife gününü tam gün tatil saymak: araç arife ve 28 Ekim'i iş günü kabul eder; bu günlerde süre mesai bitiminde sona erebilir.</li>
<li>Beşinci gün tatile denk geldiğinde tebliğ tarihini kendiliğinden ertelemek: kanun metni bu günü uzatmaz; tartışmalı durumda erken davranın.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 18, 107/A (7587 sayılı Kanunla değişik), 376 ve ek md. 1</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2577&amp;MevzuatTur=1&amp;MevzuatTertip=5">2577 sayılı İdari Yargılama Usulü Kanunu</a> md. 7, 8 ve 61</li>
<li>5604 sayılı Mali Tatil İhdas Edilmesi Hakkında Kanun md. 1 (<a href="https://www.resmigazete.gov.tr/eskiler/2007/03/20070328.htm">RG 28.03.2007/26476</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6183&amp;MevzuatTur=1&amp;MevzuatTertip=3">6183 sayılı Amme Alacaklarının Tahsil Usulü Hakkında Kanun</a> md. 55 ve 58</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=2429&amp;MevzuatTur=1&amp;MevzuatTertip=5">2429 sayılı Ulusal Bayram ve Genel Tatiller Hakkında Kanun</a></li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Tebligattaki açıklama ve süreler esastır; hak kaybına uğramamak için süreyi son güne bırakmayın. Vergi dışı UETS ve UYAP tebligatları ayrı düzenlemelere tabidir. Son kontrol: 02.12.2026.</p>

<h2>Tebliğden sonra işleyen süre ve cezalar</h2>
<ul>
<li><a href="/araclar/is-gunu-hesaplama">İş günü hesaplama</a></li>
<li><a href="/araclar/gun-hesaplama">Tarih ve gün farkı hesaplama</a></li>
<li><a href="/araclar/vergi-cezasi-hesaplama">Vergi cezası hesaplama</a></li>
<li><a href="/araclar/gecikme-zammi-hesaplama">Gecikme zammı hesaplama</a></li>
<li><a href="/araclar/pismanlik-zammi-hesaplama">Pişmanlık zammı hesaplama</a></li>
</ul>
HTML,
    'faq' => [
        ['q' => 'e-Tebligat kaç günde tebliğ edilmiş sayılır?', 'a' => 'Tebligatın sisteme iletildiği tarihi izleyen beşinci günün sonunda (VUK md. 107/A). 03.12.2026\'da iletilen tebligat 08.12.2026\'da tebliğ edilmiş sayılır.'],
        ['q' => 'e-Tebligatı erken açarsam süre erken mi başlar?', 'a' => 'Hayır. Kanun tebligatın beşinci günün sonunda yapılmış sayılacağını söyler; daha önce açmanız tebliğ tarihini değiştirmez.'],
        ['q' => 'Vergi ihbarnamesine karşı dava açma süresi kaç gün?', 'a' => 'Tebliği izleyen günden itibaren 30 gündür (İYUK md. 7). Son gün tatile rastlarsa izleyen ilk iş günü, adli ara vermeye rastlarsa ara vermenin bitiminden itibaren 7 gün uzar.'],
        ['q' => 'Ödeme emrine itiraz süresi kaç gün?', 'a' => '15 gündür (6183 sayılı Kanun md. 58). Aynı sürede borç ödenmeli ya da mal bildiriminde bulunulmalıdır (md. 55).'],
        ['q' => 'Cezada indirim (VUK 376) için ne kadar sürem var?', 'a' => 'İhbarnamenin tebliğinden itibaren 30 gün içinde vergi dairesine başvurulmalıdır. Bu süre adli ara verme nedeniyle uzamaz.'],
        ['q' => 'Son gün bayrama denk gelirse ne olur?', 'a' => 'Süre bayramı izleyen ilk iş gününün bitimine kadar uzar. Araç dinî bayramları İş günü aracındaki bayram tarihleriyle hesaba katar.'],
        ['q' => 'Adli ara verme hangi süreleri uzatır?', 'a' => 'Yalnız İdari Yargılama Usulü Kanunundaki süreleri, örneğin vergi ve idare mahkemesinde dava açma süresini. Son gün 20 Temmuz – 31 Ağustos arasına rastlarsa süre 7 Eylül\'e uzar.'],
        ['q' => 'Mali tatil e-Tebligat sürelerini etkiler mi?', 'a' => 'Evet. 1–20 Temmuz mali tatilinde tebliğ edilen ihbarnamelerde süre 20 Temmuz\'dan itibaren işler; vergi davası süresi tatilde işlemez; uzlaşma ve cezada indirim başvurusunun son günü tatile rastlarsa 7 gün uzar (5604 sayılı Kanun md. 1). ÖTV, BSMV, ÖİV ve belediye vergilerinde mali tatil uygulanmaz.'],
        ['q' => 'Beşinci gün tatile denk gelirse tebliğ tarihi değişir mi?', 'a' => 'Kanun metni "beşinci günün sonunda" der ve bu günün tatil nedeniyle uzayacağını söylemez. Konu tartışmalı olduğundan araç tarihi uzatmaz ve uyarı gösterir.'],
    ],
    'settings' => [
        ['etebligat_teblig_gunu', '5', 'e-Tebligat: iletimi izleyen kaçıncı günün sonunda tebliğ sayılır (VUK md. 107/A)', 107],
        ['etebligat_sureler', '[["vergi_dava",30,1,"ihbarname","dava"],["ceza_indirim",30,0,"ihbarname","basvuru"],["uzlasma",30,0,"ihbarname","basvuru"],["odeme_emri_itiraz",15,0,"odeme_emri","yok"],["odeme_emri_odeme",15,0,"odeme_emri","yok"],["idari_dava",60,1,"idari","yok"]]', 'e-Tebligat süreleri — JSON [[kod, gün, adli ara verme 1/0, belge türü, mali tatil: basvuru/dava/yok], …] (İYUK 7; VUK 376; 6183 md. 55, 58; Uzlaşma Yön. md. 9; 5604)', 108],
        ['etebligat_mali_tatil', '[[7,1,7,20,7,5]]', 'e-Tebligat: mali tatil — JSON [[başlangıç ay, gün, bitiş ay, gün, başvuru uzama günü (md. 1/2-c), bitimi izleyen gün (md. 1/6)]] (5604 s. K. md. 1)', 110],
        ['etebligat_ara_verme', '[[7,20,8,31,7]]', 'e-Tebligat: adli ara verme — JSON [[başlangıç ay, gün, bitiş ay, gün, uzama günü]] (İYUK md. 61 ve 8/3)', 109],
    ],
];
