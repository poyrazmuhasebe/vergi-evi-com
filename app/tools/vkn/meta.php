<?php
declare(strict_types=1);

return [
    'slug' => 'vkn-dogrulama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => '10 haneli vergi kimlik numarasının son hanesi ilk dokuz haneden türetilen kontrol basamağıdır; yanlış yazılmış bir hane çoğu zaman bu basamakla yakalanır. Doğrulama biçimseldir, GİB mükellef sorgusu değildir.',
    'content' => <<<'HTML'
<h2>VKN doğrulama ne işe yarar?</h2>
<p>Vergi kimlik numarası (VKN), Gelir İdaresi Başkanlığı tarafından tüzel kişilere, kurumlara ve TC kimlik numarası kullanmayan mükelleflere verilen 10 haneli numaradır. Son hane, ilk dokuz haneden belirli bir algoritmayla türetilen <strong>kontrol basamağıdır</strong>. Bu sayede fatura, cari kart veya e-Fatura alıcı tanımı girilirken yapılan tek hanelik yazım hatalarının tamamı ve yer değiştirmiş rakamların büyük kısmı daha kayıt aşamasında yakalanır.</p>
<p>Araç yalnızca <strong>biçimsel doğrulama</strong> yapar: numaranın 10 haneden oluşup oluşmadığını ve son hanenin algoritmaya uyup uymadığını kontrol eder. Numaranın gerçekten verilmiş olduğunu, faal bir mükellefe ait olduğunu veya hangi vergi dairesine bağlı olduğunu göstermez. Bunun için GİB'in İnteraktif Vergi Dairesi üzerindeki vergi kimlik numarası sorgulama ekranı ya da e-Fatura kayıtlı kullanıcı listesi kullanılmalıdır. Araç herhangi bir resmî sisteme bağlanmaz.</p>

<h2>Kontrol basamağı nasıl hesaplanır?</h2>
<p>İlk dokuz hanenin her biri soldan sağa 1'den 9'a kadar sıra numarası alır. Her hane için şu adımlar uygulanır:</p>
<ol>
<li><code>x = (rakam + 10 − sıra) mod 10</code> bulunur.</li>
<li><code>x</code> sıfır değilse <code>p = (x × 2<sup>10 − sıra</sup>) mod 9</code> hesaplanır; sonuç 0 çıkarsa <code>p = 9</code> alınır.</li>
<li><code>x</code> sıfırsa o hanenin katkısı <code>p = 0</code> olur.</li>
</ol>
<p>Dokuz <code>p</code> değeri toplanır. Kontrol basamağı <code>(10 − (Σp mod 10)) mod 10</code> formülüyle bulunur. Bu değer numaranın 10. hanesine eşitse numara biçimsel olarak geçerlidir.</p>

<h2>Örnek hesaplama</h2>
<p>Örnek olarak <code>9876543217</code> numarasını ele alalım. İlk dokuz hane 9, 8, 7, 6, 5, 4, 3, 2, 1'dir.</p>
<table>
<thead><tr><th>Sıra</th><th>Rakam</th><th>x</th><th>2<sup>n</sup></th><th>x × 2<sup>n</sup></th><th>p</th></tr></thead>
<tbody>
<tr><td>1</td><td>9</td><td>8</td><td>512</td><td>4096</td><td>1</td></tr>
<tr><td>2</td><td>8</td><td>6</td><td>256</td><td>1536</td><td>6</td></tr>
<tr><td>3</td><td>7</td><td>4</td><td>128</td><td>512</td><td>8</td></tr>
<tr><td>4</td><td>6</td><td>2</td><td>64</td><td>128</td><td>2</td></tr>
<tr><td>5</td><td>5</td><td>0</td><td>32</td><td>—</td><td>0</td></tr>
<tr><td>6</td><td>4</td><td>8</td><td>16</td><td>128</td><td>2</td></tr>
<tr><td>7</td><td>3</td><td>6</td><td>8</td><td>48</td><td>3</td></tr>
<tr><td>8</td><td>2</td><td>4</td><td>4</td><td>16</td><td>7</td></tr>
<tr><td>9</td><td>1</td><td>2</td><td>2</td><td>4</td><td>4</td></tr>
</tbody>
</table>
<p>p değerlerinin toplamı 1 + 6 + 8 + 2 + 0 + 2 + 3 + 7 + 4 = <strong>33</strong>'tür. 33 mod 10 = 3 olduğundan kontrol basamağı (10 − 3) mod 10 = <strong>7</strong> bulunur. Numaranın son hanesi de 7 olduğu için <code>9876543217</code> biçimsel olarak geçerlidir. Aynı ilk dokuz haneyle biten <code>9876543210</code> ise kontrol basamağı tutmadığından geçersiz sayılır.</p>

<h2>Yakalanan yazım hatalarına örnekler</h2>
<ul>
<li><strong>Tek hane hatası:</strong> <code>9876543217</code> yazılırken 8. hane 2 yerine 3 girilirse numara <code>9876543317</code> olur. Araç "son hane 2 olmalıydı, 7 girildi" uyarısı verir.</li>
<li><strong>Yer değiştirme:</strong> 8. ve 9. haneler yer değiştirip <code>9876543127</code> yazılırsa beklenen kontrol basamağı 9'dur; numara geçersiz sayılır.</li>
</ul>
<p>Uyarıdaki beklenen hane, doğru numarayı tahmin etmek için kullanılmamalıdır. Hatanın hangi hanede olduğu bilinemez; numarayı belgeden yeniden okuyun veya karşı taraftan teyit isteyin.</p>

<h2>Toplu kontrol</h2>
<p>Cari hesap listesi veya müşteri aktarımı öncesinde çok sayıda numarayı tek seferde denetlemek için "Toplu kontrol" seçeneğini kullanın. Her satıra bir numara yazın ya da bir tablodan sütunu kopyalayıp yapıştırın; numaralar virgül veya noktalı virgülle de ayrılabilir. Boş satırlar atlanır, tek seferde en fazla 200 satır kontrol edilir. Sonuç tablosu kopyalanabilir veya CSV olarak indirilebilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Gerçek kişilerde TC kimlik numarası 1 Temmuz 2006'dan itibaren vergi dairelerince vergi kimlik numarası olarak uygulanmaya başlanmış, 1 Ocak 2007'den itibaren Türk vatandaşı gerçek kişiler için vergi kimlik numarası olarak yalnızca TC kimlik numarası kullanılmaktadır. 11 haneli bir numara VKN değildir; onu TCKN Doğrulama aracıyla kontrol edin.</li>
<li>Kontrol basamağı tek hanelik yazım hatalarını yakalar; ancak bazı yer değiştirme hatalarını ve algoritmaya tesadüfen uyan rastgele numaraları ayırt edemez. Geçerli sonuç, numaranın size verilen belgeyle tutarlı olduğunu kendiliğinden kanıtlamaz.</li>
<li>Boşluk, nokta ve tire karakterleri kontrol öncesinde kaldırılır. Harf veya başka işaret içeren girdiler geçersiz sayılır.</li>
<li>Fatura düzenlerken alıcının unvanını ve vergi dairesini mutlaka resmî kayıtlardan teyit edin; e-Fatura mükellefiyeti de ayrıca sorgulanmalıdır.</li>
</ul>

<h2>İlgili araç ve sayfalar</h2>
<p>Gerçek kişi alıcıların 11 haneli numarası için <a href="/araclar/tckn-dogrulama">TCKN Doğrulama</a>, cari karttaki banka hesabı için <a href="/araclar/iban-dogrulama">IBAN Doğrulama</a> aracını kullanabilirsiniz. Alıcının hangi belge türüne tabi olduğu <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a> rehberinde, vergi dairelerinin iletişim bilgileri <a href="/kurum-numaralari">Resmî Kurum Numaraları</a> sayfasında yer alır.</p>

<p>Vergi dairesinin kodunu <a href="/araclar/vergi-dairesi-kodlari">vergi dairesi kodları</a> listesinde bulabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p>Vergi numarası <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a>'nun 8. maddesinin son fıkrasıyla Maliye Bakanlığına verilen yetkiye dayanır; kullanımının yaygınlaştırılması <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4358&amp;MevzuatTur=1&amp;MevzuatTertip=5">4358 sayılı Vergi Kimlik Numarası Kullanımının Yaygınlaştırılması Hakkında Kanun</a> ile düzenlenmiştir. Gerçek kişilerde TC kimlik numarasının vergi kimlik numarası olarak kullanılması Vergi Kimlik Numarası Genel Tebliği (Sıra No: 3; <a href="https://www.resmigazete.gov.tr/eskiler/2006/08/20060829.htm">29.08.2006 tarihli ve 26274 sayılı Resmî Gazete</a>) ile düzenlenmiştir: numara 1/7/2006'dan itibaren vergi dairelerince fiilen uygulanmış, 1/1/2007'den itibaren Türk vatandaşı gerçek kişiler için vergi kimlik numarası olarak yalnızca TC kimlik numarası kullanılmaktadır. Faturada müşterinin adı, ticaret unvanı, adresi, varsa vergi dairesi ve hesap numarası Vergi Usul Kanunu'nun 230. maddesinde sayılan bilgiler arasındadır. Kontrol basamağı algoritması muhasebe ve e-Belge yazılımlarında yaygın olarak kullanılan yöntemdir. Kaynak: Resmî Gazete'de yayımlanan kanun ve tebliğ metinleri; kaynak ve kontrol tarihi 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Bu araç VKN\'nin hangi firmaya ait olduğunu gösterir mi?', 'a' => 'Hayır. Araç yalnızca numaranın 10 hane olup olmadığını ve kontrol basamağının algoritmaya uyup uymadığını denetler. Unvan, vergi dairesi ve faaliyet durumu için GİB İnteraktif Vergi Dairesi üzerindeki sorgulama ekranını kullanmanız gerekir.'],
        ['q' => 'Geçerli görünen bir VKN kesin olarak doğru mudur?', 'a' => 'Kesin değildir. Algoritmaya uyan her 10 haneli numara geçerli görünür; numaranın gerçekten verilmiş olduğu ayrıca teyit edilmelidir. Araç daha çok yazım hatalarını yakalamak için kullanılır.'],
        ['q' => 'Şahıs işletmeleri için hangi numara kullanılır?', 'a' => 'Gerçek kişi mükelleflerde TC kimlik numarası vergi kimlik numarası yerine geçer. 11 haneli bu numarayı TCKN Doğrulama aracıyla kontrol edebilirsiniz. Şirketler, dernekler ve kamu kurumları 10 haneli VKN kullanır.'],
        ['q' => 'Toplu kontrolde girdiğim numaralar kaydediliyor mu?', 'a' => 'Hayır. Tarayıcınızda JavaScript açıksa hesap tamamen tarayıcıda yapılır. JavaScript kapalıysa form sunucuya gönderilir, sonuç hesaplanıp sayfada gösterilir; numaralar veritabanına yazılmaz.'],
        ['q' => 'Numaranın başındaki sıfır önemli mi?', 'a' => 'Evet. VKN tam 10 hanedir ve baştaki sıfır da numaranın parçasıdır. Tablolardan kopyalarken Excel baştaki sıfırı silebilir; bu durumda numara 9 hane görüneceği için araç uzunluk hatası verir.'],
        ['q' => 'Araç beklenen son haneyi gösteriyor; numarayı buna göre düzeltebilir miyim?', 'a' => 'Düzeltmeyin. Hata son hanede değil, önceki dokuz haneden birinde olabilir. Beklenen hane yalnızca numaranın tutarsız olduğunu gösterir; doğru numarayı belgeden veya karşı taraftan teyit edin.'],
    ],
];
