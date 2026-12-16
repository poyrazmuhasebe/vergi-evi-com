<?php
declare(strict_types=1);

return [
    'slug' => 'kredi-erken-kapama-hesaplama',
    'name' => 'Kredi Erken Kapama Hesaplama',
    'category' => 'faiz-ve-gecikme',
    'icon' => 'bank',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Krediyi erken kapatan tüketici gelecek taksitlerin içindeki faizi ödemez; erken kapama tutarı esas olarak kalan anapara ile varsa erken ödeme tazminatıdır.',
    'content' => <<<'HTML'
<h2>Krediyi erken kapatınca ne ödenir?</h2>
<p>6502 sayılı Tüketicinin Korunması Hakkında Kanun, tüketiciye kredisini vadesinden önce kısmen ya da tamamen ödeme hakkı tanır. Tüketici kredilerinde 27. madde, konut kredilerinde 37. madde uyarınca kredi veren, erken ödenen tutara göre <strong>tüm faiz ve diğer maliyet unsurlarından indirim yapmak</strong> zorundadır. Yani erken kapamada gelecek taksitlerin içindeki faiz ödenmez; esas olarak kalan anapara ödenir.</p>
<p>Tüketici kredilerinde Tüketici Kredisi Sözleşmeleri Yönetmeliği'nin 16. maddesi uygulanır; bu yönetmelik md. 2/5-a ile konut finansmanı kredilerini kapsam dışı bırakır, konut kredilerinde Konut Finansmanı Sözleşmeleri Yönetmeliği uygulanır. Araç her iki kredi türünde de erken ödeme tutarını aynı yöntemle bulur: borcun tamamı</p>
<ul>
<li><strong>Taksit tarihinde</strong> kapatılıyorsa, o gün vadesi gelen taksit ödendikten sonra kalan anapara ödenir.</li>
<li><strong>İki taksit arasında</strong> kapatılıyorsa, kalan anaparaya son taksit tarihinden ödeme gününe kadar işleyen faiz ve bu faizin vergileri eklenir.</li>
</ul>

<h2>Erken ödeme tazminatı</h2>
<table>
<thead><tr><th>Kredi</th><th>Tazminat</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>İhtiyaç, taşıt ve diğer tüketici kredileri</td><td>Kanunda öngörülmemiştir; yalnız faiz ve maliyet indirimi yapılır</td><td>6502 md. 27</td></tr>
<tr><td>Konut kredisi, sabit faizli, kalan vade 36 ay ve altı</td><td>Erken ödenen tutarın en fazla %1'i</td><td>6502 md. 37/2</td></tr>
<tr><td>Konut kredisi, sabit faizli, kalan vade 36 aydan uzun</td><td>Erken ödenen tutarın en fazla %2'si</td><td>6502 md. 37/2</td></tr>
<tr><td>Konut kredisi, değişken faizli</td><td>Talep edilemez</td><td>6502 md. 37/2</td></tr>
</tbody>
</table>
<p>Konut kredisinde tazminat ancak sözleşmede yer alıyorsa istenebilir. Matrah, kanundaki ifadesiyle "gerekli faiz indirimi yapılarak hesaplanan" erken ödenen tutardır; araç bunu kalan anapara ile ödeme gününe kadar işleyen faizin toplamı olarak alır. Oranlar üst sınırdır; banka daha düşük oran uygulayabilir. Ayrıca TCMB'nin 2020/7 sayılı Tebliği md. 10/4 uyarınca sabit faizli konut kredisinde erken ödeme tazminatı, erken ödeme nedeniyle yapılacak faiz indirimini aşamaz. Kalan vadesi kısa ya da faizi düşük kredilerde bu tavan bağlayıcı olur: örneğin 1.000.000 TL, aylık %0,5 faizli, 60 ay vadeli sabit faizli konut kredisinde 59 taksit ödendikten sonra kalan anapara 19.236,71 TL'dir; %1 oranla tazminat 192,37 TL çıkar, ancak son taksitteki faiz, yani yapılacak faiz indirimi 96,18 TL olduğundan tazminat 96,18 TL ile sınırlanır ve kapama tutarı son taksite (19.332,89 TL) eşit olur.</p>

<h2>Hesap yöntemi</h2>
<ol>
<li>Eşit taksitli ödeme planı kurulur. Tüketici kredilerinde faiz üzerinden %15 KKDF ve %15 BSMV alınır ve taksite eklenir; bu yüzden taksit, <code>aylık faiz × (1 + KKDF + BSMV)</code> brüt oranıyla bulunur. Konut finansmanı kredilerinde KKDF alınmaz; BSMV istisnası ise yalnız kredinin kullanıldığı tarihte üzerine kayıtlı konutu olmayan tüketicilere kullandırılan konut kredileri içindir (6802 sayılı Kanun md. 29/1-y, 7491 sayılı Kanunla değişik). Araç konut kredisini vergisiz hesaplar; başka konutunuz olduğu için banka BSMV yansıtıyorsa sonuç bankanın hesabından farklı çıkar.</li>
<li>Her ay faiz kalan anapara üzerinden hesaplanır; taksitten faiz ve vergiler düşülerek anapara ödemesi bulunur.</li>
<li>Ödenen taksitlerden sonraki kalan anaparaya işleyen faiz (<code>kalan anapara × aylık faiz × gün ÷ 30</code>), vergileri ve varsa tazminat eklenerek kapama tutarı bulunur.</li>
<li>Kapama tutarı, plana göre ödenecek kalan taksitlerin toplamıyla karşılaştırılarak faiz indirimi gösterilir.</li>
</ol>

<h2>Örnek hesaplamalar</h2>
<p><strong>İhtiyaç kredisi:</strong> 200.000 TL, aylık %3,5 faiz, 36 ay vade, KKDF ve BSMV dahil. Brüt aylık oran %4,55, taksit 11.396,76 TL'dir. 12 taksit ödendikten sonra taksit gününde kapatılırsa:</p>
<ul>
<li>Kalan anapara ve kapama tutarı: <strong>164.380,36 TL</strong> (tazminat yok)</li>
<li>Plana göre kalan 24 taksitin toplamı: 273.522,68 TL</li>
<li>Faiz indirimi: 273.522,68 − 164.380,36 = <strong>109.142,32 TL</strong></li>
</ul>
<p>Aynı kredi 12. taksitten 10 gün sonra kapatılırsa 164.380,36 × %3,5 × 10 ÷ 30 = 1.917,77 TL işleyen faiz ve 575,34 TL KKDF+BSMV eklenir; kapama tutarı 166.873,47 TL olur.</p>
<p><strong>Sabit faizli konut kredisi:</strong> 2.000.000 TL, aylık %2,5, 120 ay; taksit 52.723,59 TL. 24 taksit ödendikten sonra kalan anapara 1.911.894,49 TL, kalan vade 96 ay olduğundan tazminat en fazla %2 ile 38.237,89 TL'dir. Kapama tutarı 1.950.132,38 TL'dir. Aynı kredi 90 taksit ödendikten sonra (kalan vade 30 ay) kapatılsaydı tazminat oranı %1'e düşerdi.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sonuç, eşit taksitli plana göre yapılan bir tahmindir. Bankanızın ödeme planındaki kalan anapara ve gün sayımı esas alınır; kuruş düzeyinde fark çıkabilir. Kesin tutarı bankadan erken kapama yazısıyla isteyin.</li>
<li>Erken ödemede yapılacak indirimin hesabında tüketicinin ödemeyi yaptığı tarih esas alınır; bu tarih tüketici aleyhine olacak şekilde değiştirilemez (Tüketici Kredisi Sözleşmeleri Yönetmeliği md. 15/2).</li>
<li>Kısmi erken ödemede kalan anapara azalır; banka taksit tutarını düşürebilir ya da vadeyi kısaltabilir. Bu araç borcun tamamının kapatılmasını hesaplar.</li>
<li>Kredi bağlantılı hayat sigortasında, kredi erken kapatıldığında kalan süreye ait prim iadesi ayrıca sigorta şirketinden talep edilebilir.</li>
</ul>
<p>Yeni bir kredinin taksitini ve ödeme planını çıkarmak için <a href="/araclar/kredi-hesaplama">kredi hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6502&amp;MevzuatTur=1&amp;MevzuatTertip=5">6502 sayılı Tüketicinin Korunması Hakkında Kanun</a> md. 27 ve 37; Tüketici Kredisi Sözleşmeleri Yönetmeliği (<a href="https://www.resmigazete.gov.tr/eskiler/2015/05/20150522.htm">RG 22.05.2015, 29363</a>) md. 15–17; Konut Finansmanı Sözleşmeleri Yönetmeliği (<a href="https://www.resmigazete.gov.tr/eskiler/2015/05/20150528.htm">RG 28.05.2015, 29369</a>); TCMB 2020/7 sayılı Finansal Tüketicilerden Alınacak Ücretlere İlişkin Usul ve Esaslar Hakkında Tebliğ md. 10/4 (tazminat tavanı); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 29/1-y (konut kredisi BSMV istisnası); BSMV oranı: 7345 sayılı Cumhurbaşkanı Kararı (tüketici kredilerinde %15, 07.07.2023'ten itibaren). Son kontrol tarihi: 24.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'İhtiyaç kredisini erken kapatınca ceza öder miyim?', 'a' => 'Hayır. 6502 sayılı Kanun\'un 27. maddesi tüketici kredilerinde erken ödeme tazminatı öngörmez; banka erken ödenen tutara göre faiz ve maliyet indirimi yapmak zorundadır. Taksit gününde kapatırsanız kalan anaparayı ödersiniz.'],
        ['q' => 'Konut kredisinde erken kapama cezası ne kadar?', 'a' => 'Sabit faizli konut kredisinde, sözleşmede yer alıyorsa, kalan vade 36 ay veya daha kısaysa erken ödenen tutarın en fazla %1\'i, 36 aydan uzunsa en fazla %2\'si istenebilir. Değişken faizli kredide tazminat istenemez. Tazminat, erken ödeme nedeniyle yapılacak faiz indirimini de aşamaz (TCMB 2020/7 md. 10/4).'],
        ['q' => 'İki taksit arasında kapatırsam ne öderim?', 'a' => 'Kalan anaparaya, son taksit tarihinden ödeme gününe kadar işleyen faiz ve bu faizin KKDF ile BSMV\'si eklenir. 164.380,36 TL kalan anaparada %3,5 aylık faizle 10 günlük faiz 1.917,77 TL\'dir.'],
        ['q' => 'Erken kapama tutarı neden kalan taksitlerin toplamından düşük?', 'a' => 'Kalan taksitlerin içinde gelecek ayların faizi ve vergileri bulunur. Erken kapamada bu faiz alınmaz; aradaki fark faiz indirimidir.'],
        ['q' => 'Konut kredisinde KKDF ve BSMV var mı?', 'a' => 'Konut finansmanı kredilerinde KKDF alınmaz. BSMV istisnası ise yalnız kredinin kullanıldığı tarihte üzerine kayıtlı konutu olmayanlara kullandırılan konut kredileri için geçerlidir (6802 sayılı Kanun md. 29/1-y, 7491 sayılı Kanunla değişik). Araç konut kredisini vergisiz hesaplar; başka konutunuz varsa bankanın BSMV yansıttığı tutarı esas alın.'],
    ],
    // KKDF ve BSMV ortak kredi parametreleridir (kkdf_tuketici, bsmv_tuketici; Tax::kreditVergileri).
    // Erken ödeme tazminatı (6502 md. 37/2) oranları ve kalan vade eşiği: kanun değişirse buradan (formül de param.* ile okur).
    'settings' => [
        ['erken_odeme_tazminat_esik', '36', 'Konut kredisi erken ödeme tazminatı: kısa oranın uygulandığı en uzun kalan vade (ay, 6502 md. 37/2)', 60],
        ['erken_odeme_tazminat_kisa', '1', 'Konut kredisi erken ödeme tazminatı üst sınırı, kalan vade eşik ve altı (%, 6502 md. 37/2)', 61],
        ['erken_odeme_tazminat_uzun', '2', 'Konut kredisi erken ödeme tazminatı üst sınırı, kalan vade eşikten uzun (%, 6502 md. 37/2)', 62],
    ],
];
