<?php
declare(strict_types=1);

return [
    'slug' => 'sermaye-artirimi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Sermaye Artırımı Masrafı Hesaplama (Limited, Anonim)',
    'menu_label' => 'Sermaye Artırımı',
    'category' => 'ticari-hesaplamalar',
    'short_desc' => 'Limited ve anonim şirkette sermaye artırımının Rekabet Kurumu payını, harç ve damga istisnasını, oda ve ilan ücretleriyle toplam masrafı hesaplayın.',
    'intro' => 'Sermaye artırımının kanundan doğan tek oransal maliyeti Rekabet Kurumu payıdır: artan kısmın on binde dördü. Oda, ilan ve noter ücretleri girilen tutarlarla toplam masrafa eklenir; asgari sermayeye yükseltme zorunluluğu varsa uyarı çıkar.',
    'content' => <<<'HTML'
<h2>Sermaye artırımı masrafı nasıl hesaplanır?</h2>
<p>Limited ve anonim şirketlerde sermaye artırımının kanundan doğan tek oransal maliyeti <strong>Rekabet Kurumu payıdır</strong>: 4054 sayılı Kanun'un 39. maddesine göre sermaye artırımında artan kısmın on binde dördü Rekabet Kurumu hesabına yatırılır. Sermaye artırımına ilişkin ticaret sicil işlemleri Harçlar Kanunu md. 123'teki istisna nedeniyle harçtan, artırımla ilgili kâğıtlar Damga Vergisi Kanunu'na ekli (2) sayılı tablonun IV-16 fıkrası nedeniyle damga vergisinden müstesnadır.</p>
<p>Bunların dışında kalan ticaret odası ve sicil ücretleri, Türkiye Ticaret Sicili Gazetesi ilan bedeli ve noter ücretleri odaya, ilanın uzunluğuna ve işlemin şekline göre değişir. Araç bu kalemleri tahmin etmez; makbuz ya da tarifeden girdiğiniz tutarları toplama ekler.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Artırılan sermaye</td><td>yeni sermaye − mevcut sermaye</td></tr>
<tr><td>Rekabet Kurumu payı</td><td>artırılan sermaye × 4 / 10.000</td></tr>
<tr><td>Ticaret sicil harcı, damga vergisi</td><td>0 (istisna)</td></tr>
<tr><td>Toplam masraf</td><td>Rekabet payı + oda + ilan + noter + diğer ücretler</td></tr>
<tr><td>Anonim şirkette tescil öncesi ödeme</td><td>nakdi kısım × %25</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Asgari sermayeye yükseltme:</strong> Sermayesi 10.000 TL olan bir limited şirket sermayesini 50.000 TL'ye nakden artırırsa artan kısım 40.000 TL, Rekabet Kurumu payı 40.000 × 4 / 10.000 = <strong>16,00 TL</strong> olur. Harç ve damga vergisi doğmaz; artırılan sermaye tescilden itibaren 24 ay içinde ödenebilir.</p>
<p><strong>Anonim şirket:</strong> 250.000 TL sermayeli anonim şirket sermayesini 1.000.000 TL'ye nakden artırırsa artan kısım 750.000 TL, Rekabet Kurumu payı <strong>300,00 TL</strong>; nakden taahhüt edilen payların en az %25'i olan <strong>187.500,00 TL</strong> tescilden önce ödenir.</p>
<p><strong>İç kaynaktan artırım:</strong> 100.000 TL sermayeli limited şirket enflasyon düzeltmesi farklarıyla sermayesini 600.000 TL'ye çıkarırsa artan kısım 500.000 TL, Rekabet Kurumu payı 200,00 TL'dir; kâr payı stopajı doğmaz.</p>

<h2>Asgari sermaye ve son tarih</h2>
<p>7887 sayılı Cumhurbaşkanı Kararı ile asgari sermaye limited şirketlerde 50.000 TL, anonim şirketlerde 250.000 TL (kayıtlı sermaye sistemindeki halka açık olmayan anonim şirketlerde başlangıç sermayesi 500.000 TL) olarak belirlenmiştir. Sermayesi bu tutarların altında kalan eski şirketlerin sermayelerini 31.12.2027'ye kadar asgari tutara yükseltmesi gerekir (RG 17.10.2026 tarihli tebliğ). Yeni sermaye asgari tutarın altında kalırsa araç uyarır.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Rekabet payını yeni sermayenin tamamı üzerinden hesaplamak; artırımda yalnız artan kısım esas alınır.</li>
<li>Sermaye artırımında ticaret sicil harcı ve damga vergisi ödeneceğini varsaymak; ikisi de kanunla istisnadır.</li>
<li>Anonim şirkette tescil öncesi %25 ödeme şartını limited şirkete uygulamak.</li>
<li>İç kaynaktan (bedelsiz) artırımı kâr dağıtımı sanıp stopaj hesaplamak.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4054&amp;MevzuatTur=1&amp;MevzuatTertip=5">4054 sayılı Rekabetin Korunması Hakkında Kanun</a> md. 39/1-c (5234 sayılı Kanun ile; <a href="https://www.resmigazete.gov.tr/eskiler/2004/09/20040921.htm">RG 21.09.2004</a>); Rekabet Kurumu Tebliğ No: 2017/4 md. 4/1-d (<a href="https://www.resmigazete.gov.tr/eskiler/2017/03/20170331.htm">RG 31.03.2017</a>; ayni sermaye ve her türlü iç kaynağın sermayeye eklenmesiyle yapılan artırım dahil)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 123 son fıkra (5035 sayılı Kanun ile; <a href="https://www.resmigazete.gov.tr/eskiler/2004/01/20040102.htm">RG 02.01.2004</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo IV-16</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 332, 344, 459/3, 580, 585; 7887 sayılı Cumhurbaşkanı Kararı (asgari sermaye)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı GVK</a> md. 94/6-b (iç kaynaktan artırım kâr dağıtımı sayılmaz); 5520 sayılı KVK md. 10/1-ı (nakdi sermaye artırımı indirimi)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Son kontrol: 15.12.2026.</p>

<h2>İlgili sayfalar</h2>
<ul>
<li><a href="/rehber/limited-sirket-nasil-kurulur">Limited şirket nasıl kurulur?</a> (kuruluş masrafları ve asgari sermaye)</li>
<li><a href="/araclar/kar-dagitimi-hesaplama">Kâr dağıtımı ve temettü stopajı hesaplama</a></li>
<li><a href="/araclar/kurumlar-vergisi-hesaplama">Kurumlar vergisi hesaplama</a></li>
<li><a href="/araclar/noter-ucreti-hesaplama">Noter ücreti hesaplama</a></li>
<li><a href="/araclar/sahis-limited-karsilastirma">Şahıs mı limited mi? Vergi yükü karşılaştırma</a></li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Sermaye artırımında Rekabet Kurumu payı ne kadar?', 'a' => 'Artan sermayenin on binde dördüdür (4054 s. K. md. 39/1-c). Örneğin 40.000 TL artırımda 16 TL, 750.000 TL artırımda 300 TL ödenir.'],
        ['q' => 'Sermaye artırımında harç ödenir mi?', 'a' => 'Anonim ve limited şirketlerin sermaye artırımına ilişkin ticaret sicil işlemleri Harçlar Kanunu md. 123 uyarınca harçtan müstesnadır. Oda, ilan ve noter ücretleri ise ayrıca ödenir.'],
        ['q' => 'Sermaye artırımında damga vergisi var mı?', 'a' => 'Damga Vergisi Kanunu\'na ekli (2) sayılı tablonun IV-16 fıkrasına göre şirketlerin sermaye artırımıyla ilgili kâğıtları damga vergisinden istisnadır.'],
        ['q' => 'Limited şirkette artırılan sermaye ne zaman ödenir?', 'a' => 'Limited şirkette nakdi payların tescilden önce ödenmesi şartı yoktur; artırılan sermaye tescilden itibaren 24 ay içinde ödenir.'],
        ['q' => 'Anonim şirkette sermaye artırımında ne kadar peşin ödenir?', 'a' => 'Nakden taahhüt edilen payların itibari değerinin en az %25\'i tescilden önce ödenir; kalan kısım genel kurul ya da yönetim kurulu kararıyla belirlenen sürede ödenir.'],
        ['q' => 'Bedelsiz (iç kaynaktan) sermaye artırımı vergi doğurur mu?', 'a' => 'Yedeklerin ya da enflasyon düzeltmesi farklarının sermayeye eklenmesi GVK md. 94/6-b\'ye göre kâr dağıtımı sayılmaz; bu nedenle kâr payı stopajı yapılmaz.'],
        ['q' => 'Asgari sermayeye yükseltme için son tarih nedir?', 'a' => 'Sermayesi limited şirkette 50.000 TL\'nin, anonim şirkette 250.000 TL\'nin altında kalan şirketlerin 31.12.2027\'ye kadar sermayelerini asgari tutara yükseltmesi gerekir.'],
    ],
    'settings' => [
        ['rekabet_payi_onbinde', '4', 'Rekabet Kurumu payı (on binde; sermaye ve sermaye artırımında artan kısım — 4054 s. K. md. 39/1-c)', 99],
        ['sermaye_anonim_on_odeme_orani', '25', 'Anonim şirkette nakdi payların tescilden önce ödenecek en az oranı (%, TTK 344/1)', 99],
        ['asgari_sermaye_limited', '50000', 'Limited şirket asgari sermayesi (TL, 7887 s. CK)', 99],
        ['asgari_sermaye_anonim_kayitli', '500000', 'Kayıtlı sermaye sistemindeki (halka açık olmayan) anonim şirketin başlangıç sermayesi (TL, 7887 s. CK)', 99],
        ['asgari_sermaye_anonim', '250000', 'Anonim şirket asgari sermayesi (TL, 7887 s. CK; kayıtlı sermayede başlangıç 500.000)', 99],
    ],
];
