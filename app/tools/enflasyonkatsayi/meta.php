<?php
declare(strict_types=1);

return [
    'slug' => 'enflasyon-duzeltmesi-katsayisi',
    'name' => 'Enflasyon Düzeltmesi Katsayısı Hesaplama',
    'category' => 'donem-sonu-ve-degerleme',
    'icon' => 'layers',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Enflasyon düzeltmesinde parasal olmayan her kalemin tutarı, bilanço ayı Yİ-ÜFE endeksinin kayıt ayı endeksine bölünmesiyle bulunan katsayıyla çarpılır; düzeltme farkı 698 hesaba aktarılır.',
    'content' => <<<'HTML'
<h2>Enflasyon düzeltmesi katsayısı nedir?</h2>
<p>Enflasyon düzeltmesi, Vergi Usul Kanunu'nun mükerrer 298. maddesinin (A) fıkrasına göre parasal olmayan kıymetlerin (stoklar, maddi ve maddi olmayan duran varlıklar, sermaye, yedekler, verilen sipariş avansları gibi) kayıtlı değerlerinin, mali tablonun ait olduğu tarihteki satın alma gücüne getirilmesidir. Bunun için her kalemin düzeltmeye esas tutarı bir <strong>düzeltme katsayısı</strong> ile çarpılır. Katsayı, Türkiye İstatistik Kurumu'nun açıkladığı Yurt İçi Üretici Fiyat Endeksi'ne (Yİ-ÜFE) göre bulunur.</p>
<p>Parasal kıymetler (kasa, banka, alacak ve borçlar, yabancı paralar) düzeltilmez. Bu araç, düzeltilecek kalemlerin katsayısını ve düzeltme farkını hesaplar; parasal–parasal olmayan ayrımını ve kalemlerin düzeltmeye esas tarihlerini sizin belirlemeniz gerekir.</p>

<h2>Formül</h2>
<ul>
<li><code>Düzeltme katsayısı = bilanço ayı Yİ-ÜFE ÷ işlem (kayıt) ayı Yİ-ÜFE</code></li>
<li><code>Düzeltilmiş tutar = düzeltmeye esas tutar × katsayı</code></li>
<li><code>Düzeltme farkı = düzeltilmiş tutar − düzeltmeye esas tutar</code></li>
</ul>
<p>555 Sıra No.lu VUK Genel Tebliği'nin 17. maddesine göre katsayının kesirli kısmı <strong>5 hane</strong> olarak dikkate alınır (altıncı haneye bakılarak beşinci hane yuvarlanır). Katsayı Yİ-ÜFE'deki dalgalanma nedeniyle 1'in altında çıkabilir; bu durumda da formülle bulunan değer kullanılır. Parasal olmayan kalemlerin düzeltilmesinden doğan farklar <strong>698 Enflasyon Düzeltme Hesabı</strong>'na kaydedilir.</p>
<p>Daha önce düzeltilmiş bir bilançoda yer alan kalemler için aynı formül <strong>taşıma katsayısını</strong> verir: işlem ayı olarak önceki düzeltilmiş bilançonun ayı girilir (555 VUK GT md. 35). Örneğin 31.12.2023 düzeltilmiş bilançosunda bulunan bir arsanın 31.12.2024'e taşınmasında katsayı Aralık 2024 / Aralık 2023 endeksidir.</p>

<h2>Örnek hesaplama</h2>
<p>Takvim yılı hesap dönemine sahip bir şirket 31.12.2024 bilançosunu düzeltiyor. Aralık 2024 Yİ-ÜFE'si 3.746,52'dir.</p>
<table>
<thead><tr><th>Kalem</th><th>Kayıt ayı / endeks</th><th>Katsayı</th><th>Tutar</th><th>Düzeltilmiş</th><th>Fark</th></tr></thead>
<tbody>
<tr><td>Makine (16.03.2024'te kaydedildi)</td><td>Mart 2024 / 3.252,79</td><td>1,15179</td><td>1.000.000,00</td><td>1.151.790,00</td><td>151.790,00</td></tr>
<tr><td>Arsa (31.12.2023 düzeltilmiş değeri)</td><td>Aralık 2023 / 2.915,02</td><td>1,28525</td><td>2.000.000,00</td><td>2.570.500,00</td><td>570.500,00</td></tr>
<tr><td>Ticari mal (Haziran 2024 alışı)</td><td>Haziran 2024 / 3.483,25</td><td>1,07558</td><td>300.000,00</td><td>322.674,00</td><td>22.674,00</td></tr>
</tbody>
</table>
<p>Makinenin katsayısı 3.746,52 ÷ 3.252,79 = 1,1517866… olup beş haneye yuvarlanınca 1,15179'dur. Üç kalemin toplam düzeltme farkı 744.964 TL'dir ve 698 hesabın alacağına kaydedilir. Aynı örnek, 555 VUK GT'nin 36. maddesindeki "Mart 2024'te deftere kaydedilen makine" açıklamasıyla aynı yöntemi izler.</p>

<h2>2025–2027 döneminde enflasyon düzeltmesi yapılmayacak</h2>
<p>25.12.2025 tarihli ve 33118 sayılı Resmî Gazete'de yayımlanan 7571 sayılı Kanun'un 34. maddesiyle VUK'a eklenen <strong>geçici 37. madde</strong>ye göre 2025 hesap dönemi ile 2026 ve 2027 hesap dönemlerinde (geçici vergi dönemleri dahil; özel hesap dönemi olanlarda 2026, 2027 ve 2028'de biten dönemlerde) mükerrer 298. maddedeki şartların oluşup oluşmadığına bakılmaksızın mali tablolar enflasyon düzeltmesine tabi tutulmaz. Cumhurbaşkanı bu süreyi üç hesap dönemine kadar uzatabilir. Hüküm, mükerrer 298. maddenin (A) fıkrasının (9) numaralı bendi kapsamındaki mükellefler için uygulanmaz.</p>
<p>Bu nedenle 2025 ve sonrasına ait bilanço ayları için araçtaki sonuç vergisel bir yükümlülük doğurmaz; bilgi, yönetim raporlaması veya TFRS/BOBİ FRS kapsamındaki ayrı hesaplamalar için kullanılabilir. Son yasal enflasyon düzeltmesi 31.12.2024 tarihli bilançoya uygulanmıştır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>İşlem ayı, kıymetin <strong>yasal deftere kaydedildiği</strong> aydır; fatura veya sözleşme tarihi farklıysa kayıt tarihi esas alınır.</li>
<li>Birikmiş amortismanlar, ait oldukları kıymetin değerindeki artış oranıyla düzeltilir (555 VUK GT md. 19); ayrı bir katsayıyla hesaplanmaz.</li>
<li>Yapılmakta olan yatırımlarda her ayın harcaması kendi ayının endeksiyle ayrı ayrı düzeltilir. Bu harcamaları ayrı satırlar halinde girebilirsiniz.</li>
<li>Stoklarda toplulaştırılmış yöntemler (basit ortalama, hareketli ağırlıklı ortalama) seçilmişse katsayı farklı hesaplanır; bu araç gerçek yöntemi uygular.</li>
<li>En eski düzeltmeye esas tarih 31.12.2004'tür: mükerrer 298/A'ya göre düzeltilen son bilançodaki kalemler için Aralık 2004 kullanılır (555 VUK GT md. 17/6-a); daha eski bir ay girilemez. Tablo 2006 öncesini içermediğinden Aralık 2004 gibi aylar için endeksi satırdaki alana elle girin.</li>
</ul>
<p>Amortismana tabi kıymetlerin yıllık yeniden değerlemesi için <a href="/araclar/yeniden-degerleme-hesaplama">yeniden değerleme hesaplama</a> aracını kullanın.</p>

<p>Yabancı paralı parasal kalemler bu katsayıyla değil dönem sonu kuruyla değerlenir; bunun için <a href="/araclar/doviz-degerleme-hesaplama">döviz değerleme hesaplama</a> aracını kullanın.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> mükerrer 298/A, geçici 33 ve geçici 37. maddeler (7571 sayılı Kanun md. 34, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251225.htm">RG 25.12.2025, 33118</a>); 555 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2023/12/20231230M2.htm">RG 30.12.2023, 32415 2. mükerrer</a>) md. 17, 19, 35 ve 36; 12 Sıra No.lu Muhasebe Sistemi Uygulama Genel Tebliği (698 hesap). Endeksler: TÜİK Yİ-ÜFE (2003=100). Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Enflasyon düzeltme katsayısı nasıl bulunur?', 'a' => 'Bilanço ayının Yİ-ÜFE\'si, kalemin deftere kaydedildiği ayın Yİ-ÜFE\'sine bölünür ve sonuç virgülden sonra 5 haneye yuvarlanır. Aralık 2024 (3.746,52) ÷ Mart 2024 (3.252,79) = 1,15179.'],
        ['q' => '2025 yılında enflasyon düzeltmesi yapılacak mı?', 'a' => 'Hayır. 7571 sayılı Kanun\'la VUK\'a eklenen geçici 37. madde uyarınca 2025, 2026 ve 2027 hesap dönemlerinde (geçici vergi dönemleri dahil) mali tablolar enflasyon düzeltmesine tabi tutulmaz (mükerrer 298/A-9 kapsamındaki mükellefler hariç).'],
        ['q' => 'Düzeltme farkı hangi hesaba kaydedilir?', 'a' => 'Parasal olmayan kıymetlerin düzeltilmesinden doğan farklar 698 Enflasyon Düzeltme Hesabı\'na kaydedilir. Aktif kalemlerde artış 698\'in alacağına, pasif kalemlerde (sermaye, yedekler) artış borcuna yazılır.'],
        ['q' => 'Taşıma katsayısı ile düzeltme katsayısı arasındaki fark nedir?', 'a' => 'Düzeltme katsayısı kalemin ilk kayıt ayından, taşıma katsayısı ise kalemin önceki düzeltilmiş bilançodaki değerinden hareket eder. İkisinde de pay bilanço ayının endeksidir; taşıma katsayısında payda önceki bilanço ayının endeksidir.'],
        ['q' => 'Katsayı 1\'in altında çıkabilir mi?', 'a' => 'Evet. Yİ-ÜFE işlem ayından bilanço ayına düşmüşse katsayı 1\'den küçük olur ve kalemin değeri azalır. 555 VUK GT bu durumda da formülle bulunan katsayının kullanılacağını belirtir.'],
    ],
];
