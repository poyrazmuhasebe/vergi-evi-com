<?php
declare(strict_types=1);

return [
    'slug' => 'tckn-dogrulama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'TC kimlik numarasının son iki hanesi ilk dokuz haneden türetilir; 11 haneli numara 10. ve 11. hane kurallarına uymuyorsa geçerli değildir. Numara yalnızca tarayıcınızda denetlenir, sunucuya gönderilmez.',
    'content' => <<<'HTML'
<h2>TCKN doğrulama ne işe yarar?</h2>
<p>TC kimlik numarası (TCKN), Nüfus ve Vatandaşlık İşleri Genel Müdürlüğü tarafından her Türk vatandaşına verilen 11 haneli numaradır. Numaranın son iki hanesi, ilk dokuz haneden türetilen kontrol haneleridir. Bu yapı sayesinde bordro, fatura, sözleşme veya e-Arşiv faturası düzenlerken yazılan numaradaki tek hanelik hatalar ve yer değiştiren rakamlar büyük ölçüde yakalanır.</p>
<p>Araç yalnızca <strong>algoritma kontrolü</strong> yapar. Sonucun "uygun" çıkması numaranın gerçekten verilmiş olduğunu, kime ait olduğunu veya kişinin sağ olduğunu göstermez. Kimlik doğrulaması gereken işlemlerde yetkili kurumların resmî sorgulama hizmetleri kullanılmalıdır.</p>

<h2>Kişisel veri: numara sunucuya gönderilmez</h2>
<p>TC kimlik numarası 6698 sayılı Kişisel Verilerin Korunması Kanunu kapsamında kişisel veridir. Bu nedenle araçta hesap tamamen tarayıcınızda yapılır: giriş alanı form gönderiminde sunucuya iletilmez, adres satırına eklenmez, sunucu kayıtlarına ve veritabanına yazılmaz. JavaScript kapalıysa araç sonuç gösteremez; bu durumda aşağıdaki kuralları elle uygulayabilirsiniz.</p>

<h2>Kontrol kuralları</h2>
<ol>
<li>Numara tam <strong>11 haneden</strong> oluşur ve yalnızca rakam içerir.</li>
<li>İlk hane <strong>0 olamaz</strong>.</li>
<li><strong>10. hane kuralı:</strong> 1, 3, 5, 7 ve 9. hanelerin toplamı 7 ile çarpılır, bundan 2, 4, 6 ve 8. hanelerin toplamı çıkarılır. Sonucun 10'a bölümünden kalan 10. haneye eşit olmalıdır. Fark negatif çıkarsa kalan pozitif olacak şekilde 10 eklenerek alınır.</li>
<li><strong>11. hane kuralı:</strong> ilk 10 hanenin toplamının 10'a bölümünden kalan 11. haneye eşit olmalıdır.</li>
</ol>
<p>Formül olarak: <code>h10 = ((h1 + h3 + h5 + h7 + h9) × 7 − (h2 + h4 + h6 + h8)) mod 10</code> ve <code>h11 = (h1 + h2 + … + h10) mod 10</code>.</p>

<h2>Örnek hesaplama</h2>
<p>Yazılım testlerinde sık kullanılan, kurallara uyan örnek numara <code>10000000146</code> üzerinden adımlar şöyledir:</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Tek sıradaki haneler (1, 3, 5, 7, 9)</td><td>1 + 0 + 0 + 0 + 1</td><td>2</td></tr>
<tr><td>Çift sıradaki haneler (2, 4, 6, 8)</td><td>0 + 0 + 0 + 0</td><td>0</td></tr>
<tr><td>10. hane</td><td>(2 × 7 − 0) mod 10 = 14 mod 10</td><td>4</td></tr>
<tr><td>11. hane</td><td>(1 + 0 + 0 + 0 + 0 + 0 + 0 + 0 + 1 + 4) mod 10 = 6 mod 10</td><td>6</td></tr>
</tbody>
</table>
<p>Hesaplanan 10. hane (4) ve 11. hane (6), numaranın son iki hanesiyle aynı olduğu için numara algoritmaya uygundur. Son haneyi 7 yaparak yazılan <code>10000000147</code> ise 11. hane kuralına takılır ve araç "11. hane 6 olmalıydı, 7 girildi" uyarısını verir.</p>
<p>Son iki hane yer değiştirip <code>10000000164</code> yazılırsa bu kez 10. hane kuralı tutmaz: 10. hane 4 olmalıyken 6 girilmiştir. Araç ilk bozulan kuralı bildirir; hatanın hangi hanede olduğunu göstermez, numarayı belgeden yeniden okumak gerekir.</p>
<p>Negatif fark örneği: tek sıradaki hanelerin toplamı 3, çift sıradakilerin toplamı 30 olsun. 3 × 7 − 30 = −9 bulunur. −9'un 10'a bölümünden pozitif kalan 1'dir; dolayısıyla 10. hane 1 olmalıdır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Gerçek kişilerde TCKN vergi kimlik numarası yerine de kullanılır. 10 haneli bir numara TCKN değil VKN'dir; onu VKN Doğrulama aracıyla kontrol edin.</li>
<li>Yabancılara verilen ve 99 ile başlayan yabancı kimlik numaraları da 11 hanedir ve araç bunları da aynı kurallarla denetler. Ancak bu numaraların aynı kontrol kurallarına göre üretildiğini açıklayan resmî bir kaynak bulunamamıştır; yabancı kimlik numarasında "uygun değil" sonucu çıkarsa numarayı ikamet izni veya ilgili belgeden teyit edin.</li>
<li>Kurallar rastgele hataların çoğunu yakalar, ancak tümünü yakalamaz. Kimlik bilgisi gerektiren işlemlerde nüfus cüzdanı veya resmî sorgu ile teyit edin.</li>
<li>Başkasına ait numarayı yalnızca hukuki bir dayanakla ve amaçla sınırlı olarak işleyin; listeleri e-posta veya açık tablolarla paylaşmaktan kaçının.</li>
<li>GİB e-Arşiv Fatura Uygulaması Kılavuzu, TCKN'sini paylaşmak istemeyen veya TCKN'si olmayan nihai tüketiciye düzenlenen e-Arşiv faturada alıcı kimlik alanına <code>11111111111</code> yazılabileceğini belirtir. Bu gerçek bir kimlik numarası değildir ve kontrol kurallarına uymaz; araç bu numara için "uygun değil" sonucu verir.</li>
</ul>

<h2>İlgili araç ve sayfalar</h2>
<p>Şirket ve kurumların 10 haneli numarası için <a href="/araclar/vkn-dogrulama">VKN Doğrulama</a>, banka hesap numaraları için <a href="/araclar/iban-dogrulama">IBAN Doğrulama</a> aracını kullanabilirsiniz. GİB portalı üzerinden fatura düzenlerken <a href="/araclar/e-arsiv-fatura">e-Arşiv Fatura</a> aracından ve <a href="/rehber/e-arsiv-portal-basvurusu">e-Arşiv Portal başvurusu</a> rehberinden yararlanabilirsiniz.</p>

<h2>Yasal dayanak</h2>
<p>TC kimlik numarası 5490 sayılı Nüfus Hizmetleri Kanunu ile düzenlenen Merkezi Nüfus İdaresi Sistemi (MERNİS) kapsamında verilir. Gerçek kişilerde vergi kimlik numarası olarak kullanılması, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4358&amp;MevzuatTur=1&amp;MevzuatTertip=5">4358 sayılı Vergi Kimlik Numarası Kullanımının Yaygınlaştırılması Hakkında Kanun</a> ile <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>'nun 8. maddesine dayanan Vergi Kimlik Numarası Genel Tebliği (Sıra No: 3; <a href="https://www.resmigazete.gov.tr/eskiler/2006/08/20060829.htm">29.08.2006 tarihli ve 26274 sayılı Resmî Gazete</a>) ile düzenlenmiştir; vergi dairelerince 1/7/2006'dan itibaren uygulanmaktadır. Numaranın işlenmesi <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6698&amp;MevzuatTur=1&amp;MevzuatTertip=5">6698 sayılı Kişisel Verilerin Korunması Kanunu</a>'na tabidir. e-Arşiv faturada alıcı kimlik alanına ilişkin uygulama GİB e-Arşiv Fatura Uygulaması Kılavuzunda açıklanmıştır. Kontrol hanesi kuralları kamu ve özel sektör yazılımlarında yaygın olarak kullanılan yöntemdir. Kaynak: Resmî Gazete'de yayımlanan kanun ve tebliğ metinleri; kaynak ve kontrol tarihi 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Girdiğim TC kimlik numarası kaydediliyor mu?', 'a' => 'Hayır. Hesap tamamen tarayıcınızda yapılır. Giriş alanı form gönderiminde sunucuya iletilmez, adres satırına eklenmez ve hiçbir kayda yazılmaz.'],
        ['q' => 'Algoritmaya uygun numara gerçek bir kişiye mi aittir?', 'a' => 'Bu kesin değildir. Kurallara uyan her 11 haneli numara uygun görünür; numaranın verilmiş olduğu ve kime ait olduğu ancak yetkili kurumların resmî sorgu hizmetleriyle öğrenilebilir.'],
        ['q' => 'Yabancı kimlik numaraları da kontrol edilebilir mi?', 'a' => '99 ile başlayan yabancı kimlik numaraları da 11 hanedir ve araç bunları aynı kurallarla denetler. Bu numaraların aynı kontrol kurallarına göre üretildiği resmî bir kaynakta açıklanmadığından, sonuç uygun çıkmazsa numarayı ikamet izni veya ilgili belgeden teyit edin.'],
        ['q' => 'JavaScript kapalıyken neden sonuç görünmüyor?', 'a' => 'Kişisel veri koruması nedeniyle numara sunucuya gönderilmediği için hesap yalnızca tarayıcıda yapılabilir. JavaScript kapalıysa sayfadaki kuralları kullanarak kontrolü elle yapabilirsiniz.'],
        ['q' => 'Şahıs şirketinin faturasında TCKN mi VKN mi yazılır?', 'a' => 'Gerçek kişi mükelleflerde TC kimlik numarası vergi kimlik numarası yerine geçer; faturada bu 11 haneli numara yazılır. Şirketler ve kurumlar ise 10 haneli VKN kullanır.'],
        ['q' => 'e-Arşiv faturada kullanılan 11111111111 neden uygun değil çıkıyor?', 'a' => 'Bu numara, TCKN\'sini paylaşmayan veya TCKN\'si olmayan nihai tüketiciler için GİB e-Arşiv kılavuzunda öngörülen sistemsel bir değerdir; gerçek bir kimlik numarası olmadığı için kontrol kurallarına uymaz. Sonuç beklenen bir durumdur.'],
    ],
];
