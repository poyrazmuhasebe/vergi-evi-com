<?php
declare(strict_types=1);

return [
    'slug' => 'tutari-yaziya-cevirme',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Tutarı yazıya çevirirken rakamlar sağdan üçerli gruplara ayrılır, her grup basamak adıyla okunur ve sonradan ekleme yapılmasın diye başa "Yalnız" yazılır: "Yalnız bin iki yüz otuz dört Türk lirası elli kuruş".',
    'content' => <<<'HTML'
<h2>Tutar yazıya nasıl çevrilir?</h2>
<p>Rakamla yazılan bir tutar, sağdan sola üçerli gruplara ayrılır ve her grup kendi basamak adıyla okunur: birler, bin, milyon, milyar, trilyon. Her üçlü grup önce yüzler, sonra onlar, en son birler basamağıyla yazılır. Lira kısmının ardından "Türk lirası", kuruş kısmının ardından "kuruş" eklenir ve metnin başına, sonradan ekleme yapılmasını önlemek için "Yalnız" yazılır.</p>
<ol>
<li>Tutarı lira ve kuruş olarak ayırın: 1.234,50 TL için 1.234 lira ve 50 kuruş.</li>
<li>Lira kısmını üçlü gruplara bölün: 1 | 234.</li>
<li>Grupları basamak adlarıyla okuyun: "bin" + "iki yüz otuz dört".</li>
<li>Kuruşu ayrıca yazın: "elli kuruş".</li>
<li>Birleştirin: <strong>Yalnız bin iki yüz otuz dört Türk lirası elli kuruş</strong>.</li>
</ol>

<h2>Yazım kuralları</h2>
<ul>
<li>Türk Dil Kurumu yazım kurallarına göre sayılar ayrı yazılır: "iki yüz", "otuz dört", "bin iki yüz".</li>
<li>100 "yüz", 1.000 "bin" olarak okunur; "bir yüz" ya da "bir bin" yazılmaz. Buna karşılık 1.000.000 "bir milyon", 1.000.000.000 "bir milyar" olarak yazılır.</li>
<li>Para biriminin adı "Türk lirası" biçiminde yazılır; "lirası" küçük harfle başlar.</li>
<li>Kuruş sıfırsa kuruş kısmı yazılmaz: 500,00 TL için "Yalnız beş yüz Türk lirası".</li>
<li>Lira kısmı sıfırsa yalnızca kuruş yazılır: 0,75 TL için "Yalnız yetmiş beş kuruş".</li>
<li>Kuruş iki haneye yuvarlanır. 10,999 TL girilirse tutar 11,00 TL olarak yazılır.</li>
</ul>

<h2>Örnekler</h2>
<table>
<thead><tr><th>Rakamla</th><th>Yazıyla</th></tr></thead>
<tbody>
<tr><td>1.234,50 TL</td><td>Yalnız bin iki yüz otuz dört Türk lirası elli kuruş</td></tr>
<tr><td>100,00 TL</td><td>Yalnız yüz Türk lirası</td></tr>
<tr><td>1.001.000,00 TL</td><td>Yalnız bir milyon bin Türk lirası</td></tr>
<tr><td>47.380,05 TL</td><td>Yalnız kırk yedi bin üç yüz seksen Türk lirası beş kuruş</td></tr>
<tr><td>2.500.000.000,00 TL</td><td>Yalnız iki milyar beş yüz milyon Türk lirası</td></tr>
<tr><td>0,75 TL</td><td>Yalnız yetmiş beş kuruş</td></tr>
<tr><td>19.999,99 TL</td><td>Yalnız on dokuz bin dokuz yüz doksan dokuz Türk lirası doksan dokuz kuruş</td></tr>
<tr><td>1.250.000,00 TL</td><td>Yalnız bir milyon iki yüz elli bin Türk lirası</td></tr>
</tbody>
</table>
<p>Birleşik yazımda kelimeler boşluksuz ve her biri büyük harfle başlayarak yazılır: 1.234,50 TL için <code>YalnızBinİkiYüzOtuzDörtTürkLirasıElliKuruş</code>. Büyük harf seçeneği Türkçe kurala uygun çevirir (i → İ, ı → I): <code>YALNIZ BİN İKİ YÜZ OTUZ DÖRT TÜRK LİRASI ELLİ KURUŞ</code>. Kısa birim seçeneğiyle "TL" ve "Kr." kısaltmaları kullanılır.</p>

<h2>Belgelere göre kullanım</h2>
<p>Yazıyla tutar en çok fatura, çek, bono (senet), makbuz ve tediye fişlerinde kullanılır. Faturada yazılacak tutar, KDV dahil genel toplamdır. Örneğin KDV hariç 27.525,00 TL'lik bir hizmetin %20 KDV ile genel toplamı 33.030,00 TL olur ve faturaya "Yalnız otuz üç bin otuz Türk lirası" yazılır. Genel toplamı önce <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracıyla bulup ardından bu araçla yazıya çevirebilirsiniz. Serbest meslek makbuzunda yazılacak tutar ise stopaj ve KDV hesabından sonra kalan tahsil edilen tutardır; bunun için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">serbest meslek makbuzu hesaplama</a> aracını kullanın.</p>
<p>Senet ve çekte tutar genellikle hem rakamla hem yazıyla gösterilir. Taksitli satışlarda her senet için ayrı tutar yazıldığından, toplu satışlarda tutarları tek tek kontrol etmek hata riskini azaltır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Çek ve senette yazıyla tutar, rakamla tutardan önemlidir. İkisi arasında fark varsa yazıyla gösterilen bedel geçerli sayılır; bu yüzden iki tutarın aynı olduğunu mutlaka kontrol edin.</li>
<li>Elle doldurulan belgelerde birleşik yazım ya da metnin başına ve sonuna konan işaretler, araya kelime eklenmesini zorlaştırır.</li>
<li>e-Fatura ve e-Arşiv faturada tutarın yazıyla gösterimi genellikle yazılım tarafından otomatik üretilir. Portal üzerinden <a href="/araclar/e-arsiv-fatura">e-Arşiv fatura</a> düzenlerken bu gösterimi faturanın görüntüsünde kontrol edin. Elle düzenlenen faturalarda bu aracın çıktısını kopyalayarak kullanabilirsiniz.</li>
<li>Araç 999 trilyon TL'ye kadar olan tutarları çevirir. Negatif tutarlar ve harf içeren girişler kabul edilmez.</li>
<li>Yabancı para cinsinden belgelerde para biriminin adını (ör. "Avro", "ABD doları") elle düzeltin; araç yalnızca Türk lirası için yazım üretir.</li>
</ul>

<p>Teklif aşamasındaki belgeleri <a href="/araclar/proforma-fatura">proforma fatura</a> aracıyla hazırlayabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 676/1: poliçe bedeli hem yazı hem rakamla gösterilip iki bedel arasında fark bulunursa yazıyla gösterilen bedel üstün tutulur. Md. 676/2: bedel yalnız yazıyla veya yalnız rakamla birden çok gösterilmiş ve aralarında fark varsa en az olan bedel geçerlidir.</li>
<li>6102 sayılı Türk Ticaret Kanunu md. 778/2-c: md. 676 bonolara da uygulanır.</li>
<li>6102 sayılı Türk Ticaret Kanunu md. 818/1-b: md. 676 çeklere de uygulanır.</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5083&amp;MevzuatTur=1&amp;MevzuatTertip=5">5083 sayılı Türkiye Cumhuriyeti Devletinin Para Birimi Hakkında Kanun</a>: para biriminin adı Türk lirası, alt birimi kuruştur.</li>
</ul>
<p>Kaynak ve kontrol tarihi 22.11.2026: madde numaraları ve metinler mevzuat.gov.tr'deki 6102 sayılı Kanun metniyle karşılaştırılmıştır.</p>
HTML,
    'faq' => [
        ['q' => '1.000 TL yazıyla nasıl yazılır?', 'a' => 'Yalnız bin Türk lirası. "Bir bin" yazılmaz; ancak 1.000.000 TL "bir milyon Türk lirası" olarak yazılır.'],
        ['q' => 'Kuruşsuz tutarlarda "sıfır kuruş" yazmak gerekir mi?', 'a' => 'Gerekmez. Kuruş sıfırsa yalnızca lira kısmı yazılır: "Yalnız beş yüz Türk lirası".'],
        ['q' => 'Yüz ve bin bitişik mi ayrı mı yazılır?', 'a' => 'TDK kurallarına göre sayılar ayrı yazılır: "iki yüz", "bin iki yüz otuz dört". Birleşik yazım, belgelerde değişikliği zorlaştırmak için kullanılan bir uygulamadır.'],
        ['q' => 'Çekte rakamla ve yazıyla tutar farklıysa hangisi geçerli?', 'a' => 'Yazıyla gösterilen tutar geçerlidir (TTK md. 676/1; çeklere md. 818/1-b yollamasıyla uygulanır). Bu nedenle çek doldururken iki tutarı karşılaştırın.'],
        ['q' => 'Türk lirası mı, Türk Lirası mı yazılır?', 'a' => 'TDK yazımında para biriminin adı "Türk lirası" biçimindedir. Büyük harf seçeneği tüm metni büyük harfe çevirir.'],
    ],
    'settings' => [],
];
