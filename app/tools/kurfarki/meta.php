<?php
declare(strict_types=1);

return [
    'slug' => 'kur-farki-hesaplama',
    'name' => 'Kur Farkı Hesaplama (Kur Farkı Faturası ve KDV)',
    'menu_label' => 'Kur Farkı',
    'short_desc' => 'Dövizli alacak tahsil edildiğinde ya da borç ödendiğinde lehte/aleyhte kur farkı, kur farkı faturasının matrahı ve KDV\'si; dönem sonu değerleme farkı ve 646/656 kayıtları.',
    'category' => 'donem-sonu-ve-degerleme',
    'icon' => 'bank',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Faturanın kaydedildiği gündeki kur ile tahsil ya da ödeme günündeki kur farklıysa TL karşılıklar arasında kur farkı doğar: kur artınca döviz alacağı olanın lehine, döviz borcu olanın aleyhine. Gerekiyorsa kur farkı faturası KDV\'siyle birlikte kesilir.',
    'content' => <<<'HTML'
<h2>Kur farkı ne zaman doğar?</h2>
<p>Bedeli döviz cinsinden veya dövize endeksli belirlenen bir satış ya da alışta, faturanın kaydedildiği gündeki kur ile alacağın tahsil edildiği veya borcun ödendiği gündeki kur farklıysa TL karşılıklar arasında fark oluşur. Kur artmışsa döviz alacağı olan işletme lehine (kambiyo kârı), döviz borcu olan işletme aleyhine (kambiyo zararı) fark doğar; kur düşmüşse durum tersine döner.</p>
<p>Kur farkı iki ayrı durumda hesaplanır ve ikisinin vergisel sonucu farklıdır:</p>
<ul>
<li><strong>Tahsilat veya ödeme anı:</strong> Gerçekleşen kur farkıdır. Satıcı lehine oluşan farkta satıcı alıcıya, alıcı lehine oluşan farkta alıcı satıcıya kur farkı faturası düzenler ve KDV hesaplanır.</li>
<li><strong>Dönem sonu değerlemesi:</strong> Vadesi gelmemiş döviz alacak ve borçları bilanço gününde VUK md. 280 uyarınca değerlenir. Bu, gerçekleşmemiş bir farktır; gelir veya gider yazılır ancak fatura düzenlenmez ve KDV hesaplanmaz.</li>
</ul>

<h2>Kur farkı faturasında KDV</h2>
<p>KDV Kanunu md. 24/c, vade farkı ve fiyat farkı gibi kur farkını da matraha dahil eder. KDV Genel Uygulama Tebliği'nin (III/A-5.3) bölümüne göre, bedelin döviz cinsinden veya dövize endekslenerek belirlendiği işlemlerde bedel vergiyi doğuran olaydan sonra ödenirse, satıcı lehine ortaya çıkan kur farkı KDV matrahına dahildir. Matraha yalnızca <strong>mal ve hizmet bedeline isabet eden</strong> kur farkı girer; hesaplanan KDV'ye isabet eden kur farkı matraha dahil edilmez. Kur farkı faturasında asıl teslimin tabi olduğu KDV oranı uygulanır.</p>
<p>Bu nedenle araçta döviz tutarının neyi kapsadığını seçmeniz gerekir:</p>
<table>
<thead><tr><th>Seçenek</th><th>Matrah</th><th>KDV</th></tr></thead>
<tbody>
<tr><td>Yalnız bedel dövizle, KDV TL olarak ayrıca</td><td>Kur farkının tamamı</td><td>Matrah × oran</td></tr>
<tr><td>KDV dahil tutar dövizle</td><td>Kur farkı / (1 + oran)</td><td>Kur farkı − matrah</td></tr>
<tr><td>KDV yok / istisna (ör. ihracat)</td><td>KDV hesaplanmaz</td><td>—</td></tr>
</tbody>
</table>
<p>Kur alıcı lehine değişmişse (satıcı aleyhine) bu kez <strong>alıcı</strong>, kur farkı tutarı üzerinden satıcıya fatura düzenler ve teslim ve hizmetin yapıldığı tarihteki oran üzerinden KDV hesaplar. Matrah ve KDV yukarıdaki tablodaki kuralla bulunur. Örneğin 1.000 USD bedelli ve KDV'si TL olarak ödenmiş bir satışta kur 40,00 TL'den 38,00 TL'ye düşerse, alıcı satıcıya 2.000,00 TL matrah ve %20 ile 400,00 TL KDV içeren, toplam 2.400,00 TL'lik bir kur farkı faturası düzenler. Satıcı bu faturayı 656 Kambiyo Zararları ve 191 İndirilecek KDV hesaplarına, alıcı ise 646 Kambiyo Kârları ve 391 Hesaplanan KDV hesaplarına kaydeder.</p>

<h2>Örnek hesaplama</h2>
<p><strong>KDV TL olarak ayrıca:</strong> 10.000 USD bedelli mal satılmış, KDV faturada TL olarak gösterilip ayrıca tahsil edilmiştir. Fatura günü kur 38,50, tahsil günü 41,20 TL'dir. TL karşılıklar 385.000,00 TL ve 412.000,00 TL, kur farkı 27.000,00 TL'dir. Kur farkı faturasında matrah 27.000,00 TL, %20 KDV 5.400,00 TL, fatura toplamı <strong>32.400,00 TL</strong> olur. Müşteri dövizle 412.000,00 TL öder; 5.400,00 TL KDV'yi ayrıca öder.</p>
<p><strong>KDV dahil döviz:</strong> Aynı satışta KDV de dövizle belirlenmiş ve alacak 12.000 USD olsun. TL karşılıklar 462.000,00 TL ve 494.400,00 TL, kur farkı 32.400,00 TL'dir. Bu tutar KDV dahil kabul edilir: matrah 32.400 / 1,20 = 27.000,00 TL, KDV 5.400,00 TL. Sonuç ilk örnekle aynıdır; çünkü her iki durumda da yalnız bedele isabet eden kur farkı matraha girer.</p>
<p><strong>Dönem sonu değerlemesi:</strong> 5.000 EUR'luk bir satıcı borcu 44,00 TL kurla kayıtlıyken 31 Aralık değerleme kuru 42,10 TL olsun. Borcun TL karşılığı 220.000,00 TL'den 210.500,00 TL'ye iner; 9.500,00 TL lehte kur farkı 320 Satıcılar hesabının borcuna, 646 Kambiyo Kârları hesabının alacağına kaydedilir. Fatura düzenlenmez.</p>

<h2>Muhasebe kaydı</h2>
<ul>
<li>Satışta düzenlenen kur farkı faturası: 120 Alıcılar (B) / 646 Kambiyo Kârları (A) ve 391 Hesaplanan KDV (A).</li>
<li>Alışta alınan kur farkı faturası: 656 Kambiyo Zararları (B) ve 191 İndirilecek KDV (B) / 320 Satıcılar (A).</li>
<li>Alıcı lehine farkta alıcının düzenlediği fatura: satıcıda 656 (B) ve 191 (B) / 120 (A); alıcıda 320 (B) / 646 (A) ve 391 (A).</li>
<li>Faturasız kur farkı (yalnız dönem sonu değerlemesi ile KDV'siz veya istisna işlemler): kâr 646, zarar 656 hesaba; karşılığı ilgili alacak veya borç hesabına.</li>
</ul>
<p>Önceki yıl sonunda değerleme yapılmışsa, kur farkı faturasının matrahı yine fatura günü kuru ile tahsil günü kuru arasındaki farktan bulunur. Ancak bu yılın gelir tablosuna yansıyacak kur farkı, tahsil kuru ile son değerleme kuru arasındaki farktır; önceki yıl kaydedilen kısım tekrar gelir yazılmaz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Araç kur çekmez; TCMB'nin ilgili tarihli kurunu veya sözleşmede kararlaştırılan kuru kendiniz girin. Dönem sonu değerlemesinde borsa rayici esas alınır; uygulamada TCMB döviz alış kuru kullanılır.</li>
<li>Kısmi tahsilatta yalnız tahsil edilen döviz tutarını girin.</li>
<li>İhracat gibi KDV'den istisna teslimlerde kur farkı da istisna kapsamında kalır.</li>
<li>Döviz cinsinden vadeli senetlerin değerlemesinde ayrıca <a href="/araclar/reeskont-hesaplama">reeskont</a> uygulanabilir.</li>
<li>Kur farkı faturasının KDV dahil/hariç toplamını kontrol etmek için <a href="/araclar/kdv-hesaplama">KDV hesaplama</a> aracını kullanabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı KDV Kanunu</a> md. 24/c (kur farkının matraha dahil olması, 7161 sayılı Kanunla eklendi); KDV Genel Uygulama Tebliği (III/A-5.3) — Seri No: 25 Değişiklik Tebliği ile değişik (<a href="https://www.resmigazete.gov.tr/eskiler/2019/03/20190323.htm">RG 23.03.2019, sayı 30723</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı VUK</a> md. 280 (yabancı paraların ve döviz alacak/borçlarının değerlemesi).</p>
HTML,
    'faq' => [
        ['q' => 'Kur farkı faturası kesmek zorunlu mu?', 'a' => 'Döviz cinsinden veya dövize endeksli bir satışta bedel teslimden sonra tahsil edilir ve kur satıcı lehine değişirse, kur farkı KDV matrahına dahildir; satıcı alıcıya kur farkı faturası düzenler (KDV GUT III/A-5.3).'],
        ['q' => 'Kur farkı faturasında KDV nasıl hesaplanır?', 'a' => 'Yalnız mal veya hizmet bedeline isabet eden kur farkı matraha girer. KDV TL olarak ayrıca ödenmişse kur farkının tamamı matrahtır; KDV de dövizle belirlenmişse kur farkı KDV dahil kabul edilip (1 + oran) değerine bölünür. 27.000 TL matrahta %20 KDV 5.400 TL\'dir.'],
        ['q' => 'Kur düşerse kur farkı faturasını kim düzenler?', 'a' => 'Kur alıcı lehine değişmişse kur farkı tutarı üzerinden alıcı satıcıya fatura düzenler ve teslim tarihindeki oranla KDV hesaplar (KDV GUT III/A-5.3). 1.000 USD bedelde kur 40\'tan 38\'e düşerse fatura 2.000 TL matrah ve %20 ile 400 TL KDV içerir. Satıcı bu farkı kambiyo zararı, alıcı kambiyo kârı olarak kaydeder.'],
        ['q' => 'Dönem sonu kur değerlemesinde KDV hesaplanır mı?', 'a' => 'Hayır. VUK md. 280\'e göre yapılan değerleme gerçekleşmemiş bir farktır; 646 veya 656 hesaba kaydedilir, fatura düzenlenmez ve KDV hesaplanmaz.'],
        ['q' => 'Kur farkı faturasında hangi KDV oranı uygulanır?', 'a' => 'Kur farkı asıl teslimin bedelinin parçası sayıldığından, teslimin tabi olduğu oran uygulanır. Örneğin genel oranın %18 olduğu dönemde yapılan bir teslimin sonradan doğan kur farkında da o oran kullanılır.'],
    ],
];
