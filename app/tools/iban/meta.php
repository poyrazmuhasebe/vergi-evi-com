<?php
declare(strict_types=1);

return [
    'slug' => 'iban-dogrulama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'IBAN\'da ülke kodundan sonraki iki hane kontrol basamağıdır; tek karakterlik bir hata para gönderilmeden yakalanır. TR IBAN 26 karakterdir ve mod-97 ile denetlenir, numara 4\'lü gruplara ayrılır, banka kodundan banka adı çıkar; yabancı IBAN\'lar ülke uzunluğuna göre kontrol edilir.',
    'content' => <<<'HTML'
<h2>IBAN doğrulama ne işe yarar?</h2>
<p>IBAN (Uluslararası Banka Hesap Numarası), hesabın ülkesini, bankasını ve hesap numarasını tek bir dizide toplayan standart numaradır. Ülke kodundan sonra gelen iki hane <strong>kontrol basamaklarıdır</strong> ve IBAN'ın geri kalanından hesaplanır. Bu sayede ödeme talimatı, fatura veya sözleşmeye yazılan IBAN'daki tek karakterlik hataların tamamı ve yer değiştiren rakamların neredeyse tamamı, para gönderilmeden önce fark edilir.</p>
<p>Araç IBAN'ın <strong>biçimsel</strong> olarak doğru olup olmadığını denetler: uzunluk, karakter yapısı ve mod-97 kontrolü. Hesabın açık olduğunu, kime ait olduğunu veya alıcı adıyla eşleştiğini göstermez. Ödemeden önce alıcı adını bankanızın havale/EFT ekranında gösterilen unvanla karşılaştırın.</p>

<h2>TR IBAN yapısı</h2>
<table>
<thead><tr><th>Karakter</th><th>Alan</th><th>Açıklama</th></tr></thead>
<tbody>
<tr><td>1–2</td><td>Ülke kodu</td><td>Her zaman <code>TR</code></td></tr>
<tr><td>3–4</td><td>Kontrol basamakları</td><td>mod-97 yöntemiyle hesaplanır</td></tr>
<tr><td>5–9</td><td>Banka kodu</td><td>Bankanın 4 haneli EFT kodunun başına 0 eklenmiş hâli (ör. Ziraat Bankası 00010)</td></tr>
<tr><td>10</td><td>Rezerv alanı</td><td>Şu an için 0</td></tr>
<tr><td>11–26</td><td>Hesap numarası</td><td>Bankanın belirlediği 16 hane</td></tr>
</tbody>
</table>
<p>Toplam uzunluk 26 karakterdir. Yazılı belgelerde okunabilirlik için 4'lü gruplar hâlinde yazılır: <code>TR33 0006 1005 1978 6457 8413 26</code>. Elektronik ortamda ise boşluksuz kullanılır.</p>

<h2>Kontrol nasıl yapılır? (ISO 13616 mod-97)</h2>
<ol>
<li>Boşluklar kaldırılır, harfler büyük harfe çevrilir.</li>
<li>İlk dört karakter (ülke kodu ve kontrol basamakları) IBAN'ın sonuna taşınır.</li>
<li>Her harf iki haneli sayıya çevrilir: A = 10, B = 11, … , T = 29, R = 27, … , Z = 35.</li>
<li>Elde edilen uzun sayının 97'ye bölümünden kalan hesaplanır. Kalan <strong>1</strong> ise IBAN geçerlidir.</li>
</ol>
<p>Sayı çok uzun olduğu için hesap parça parça yapılır: ilk 9 hanenin 97'ye bölümünden kalan bulunur, kalanın önüne sıradaki haneler eklenir ve işlem sayının sonuna kadar sürdürülür.</p>

<h2>Örnek hesaplama</h2>
<p>SWIFT IBAN kayıt belgesinde Türkiye için örnek olarak verilen <code>TR33 0006 1005 1978 6457 8413 26</code> numarasını ele alalım.</p>
<ol>
<li>İlk dört karakter sona alınır: <code>0006100519786457841326TR33</code></li>
<li>T = 29 ve R = 27 yazılır: <code>0006100519786457841326292733</code></li>
<li>Parça parça bölüm: 000610051 mod 97 = 18 · 189786457 mod 97 = 40 · 408413262 mod 97 = 0 · 92733 mod 97 = <strong>1</strong></li>
</ol>
<p>Kalan 1 olduğundan IBAN geçerlidir. Son haneyi 6 yerine 7 yazdığınızda (<code>…8413 27</code>) kalan 28 çıkar ve araç IBAN'ı geçersiz sayar. Bu örnekteki 00061 banka kodu güncel banka listesinde yer almadığından araç banka adı göstermez; bu durum IBAN'ın geçerliliğini etkilemez.</p>

<h2>Banka kodu ve yabancı IBAN'lar</h2>
<p>TR IBAN'larında 5–9. karakterlerdeki banka kodu, aracın içindeki tabloyla eşleştirilerek banka adı gösterilir. Tablo TCMB'nin "FAST Sistemi Katılımcı Listesi (2026)" belgesindeki bankalardan hazırlanmıştır (kaynak ve kontrol tarihi 22.11.2026); ödeme ve elektronik para kuruluşları ile FAST sistemine katılmayan bankalar tabloda yer almaz. Listede bulunmayan bir kod IBAN'ı geçersiz yapmaz, yalnızca banka adı gösterilmez. Banka birleşmeleri ve unvan değişiklikleri nedeniyle eski IBAN'larda farklı bir unvan görülebilir.</p>
<p>Yabancı IBAN'lar da aynı mod-97 yöntemiyle kontrol edilir; uzunluk ülkeye göre değişir. Örneğin Almanya 22, Fransa 27, Birleşik Krallık 22, Hollanda 18 karakterdir. Araç, SWIFT IBAN kayıt listesindeki (IBAN Registry) 89 ülkenin uzunluklarını kullanır; Rusya (33), Umman (23), Yemen (30) ve Honduras (28) gibi son yıllarda eklenen ülkeler de dahildir (kaynak ve kontrol tarihi 22.11.2026).</p>

<h2>IBAN'dan SWIFT/BIC kodu</h2>
<p>Yurt dışından ödeme alırken gönderen banka genellikle IBAN'ın yanında alıcı bankanın <strong>SWIFT kodunu</strong> (BIC, ISO 9362) da ister. BIC 8 ya da 11 karakterdir: 4 harf banka, 2 harf ülke (TR), 2 karakter konum ve isteğe bağlı 3 karakter şube kodu. Araç, geçerli bir TR IBAN'ında banka kodundan bankanın <strong>genel müdürlük BIC'ini</strong> gösterir; 11 karakter isteyen formlar için sonuna "XXX" eklenmiş hâli de verilir. Örneğin <code>TR63 0006 2000 0000 0000 1234 56</code> IBAN'ı Türkiye Garanti Bankası'na aittir ve BIC <strong>TGBATRIS</strong> (11 karakter: TGBATRISXXX) olarak görünür; 00111 kodlu QNB Bank için <strong>FNNBTRIS</strong>, 00203 kodlu Albaraka Türk için <strong>BTFHTRIS</strong> gösterilir.</p>
<ul>
<li>Türkiye'deki bankaların BIC'leri için kamuya açık resmî bir liste yoktur: TCMB katılımcı listesi BIC vermez, SWIFT'in kendi dizini ücretlidir. Araçtaki kodlar üçüncü taraf SWIFT kodu dizinlerinden derlenmiş ve kaynaklarda tutarlı görünenlerle sınırlandırılmıştır (kontrol tarihi 02.12.2026). Kaynakların çeliştiği ya da kodun bulunamadığı bankalarda "Listemizde yok" yazar.</li>
<li>Şube BIC'i IBAN'dan çıkarılamaz. Genel müdürlük koduyla (XXX) gönderilen ödemeyi banka IBAN'a göre hesaba yönlendirir; bankanız şubeye özel kod istiyorsa onu kullanın.</li>
<li>Bazı katılım ve dijital bankalar doğrudan SWIFT üyesi olmayabilir ve muhabir banka üzerinden çalışabilir. <strong>Uluslararası transferden önce BIC'i bankanızdan teyit edin.</strong></li>
<li>Geçersiz IBAN'da ve yabancı IBAN'larda BIC gösterilmez.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kontrol basamakları doğru olan bir IBAN başka bir kişiye ait olabilir. Özellikle e-postayla gelen "IBAN değişikliği" bildirimlerini telefonla teyit edin.</li>
<li>Büyük "O" harfi ile 0 rakamı, büyük "I" ile 1 rakamı karıştırılabilir. TR IBAN'ında ülke kodundan sonra yalnızca rakam bulunur.</li>
<li>JavaScript açıkken kontrol tarayıcınızda yapılır. JavaScript kapalıysa IBAN sorgu olarak sunucuya gönderilir ve sonuç hesaplanıp gösterilir; değer kaydedilmez.</li>
</ul>

<p>Ödeme yapacağınız firmanın vergi kimlik numarasının biçimini de <a href="/araclar/vkn-dogrulama">VKN doğrulama</a> aracıyla kontrol edebilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p>IBAN yapısı ISO 13616 standardıyla, kontrol basamağı yöntemi ISO 7064 MOD 97-10 ile belirlenmiştir. Türkiye'de IBAN kullanımı TCMB'nin Uluslararası Banka Hesap Numarası Hakkında Tebliğ (Sayı: 2008/6; <a href="https://www.resmigazete.gov.tr/eskiler/2008/10/20081010.htm">10.10.2008 tarihli ve 27020 sayılı Resmî Gazete</a>) ile düzenlenmiştir. Tebliğ birkaç kez değiştirilmiş; son olarak 2021/5 sayılı Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2021/08/20210805.htm">05.08.2021 tarihli ve 31559 sayılı Resmî Gazete</a>) ile kapsamı bankalardan ödeme hizmeti sağlayıcılarına genişletilmiştir. Ödeme hizmetleri 6493 sayılı Ödeme ve Menkul Kıymet Mutabakat Sistemleri, Ödeme Hizmetleri ve Elektronik Para Kuruluşları Hakkında Kanun (<a href="https://www.resmigazete.gov.tr/eskiler/2013/06/20130627.htm">27.06.2013 tarihli ve 28690 sayılı Resmî Gazete</a>) kapsamındadır. Kaynak ve kontrol tarihi 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'IBAN geçerli çıktıysa para doğru kişiye gider mi?', 'a' => 'Kesin değildir. Araç IBAN\'ın yazım ve kontrol basamağı açısından doğru olduğunu gösterir. Hesabın kime ait olduğunu göstermez; ödemeden önce bankanızın ekranında görünen alıcı adını kontrol edin.'],
        ['q' => 'TR IBAN kaç karakterdir?', 'a' => 'TR IBAN 26 karakterdir: TR, 2 kontrol basamağı, 5 haneli banka kodu, 1 rezerv hanesi ve 16 haneli hesap numarası. Boşluklar uzunluğa dahil edilmez.'],
        ['q' => 'IBAN\'dan banka nasıl bulunur?', 'a' => 'TR IBAN\'ının 5–9. karakterleri banka kodudur. Örneğin 00010 Ziraat Bankası, 00064 Türkiye İş Bankası, 00062 Garanti Bankası koduna karşılık gelir. Araç bu kodu tablosundaki bankalarla eşleştirir.'],
        ['q' => 'IBAN\'dan şube veya hesap sahibi öğrenilebilir mi?', 'a' => 'Hayır. TR IBAN\'ında şube kodu ayrı bir alan olarak yer almaz ve hesap sahibi bilgisi IBAN\'dan çıkarılamaz. Bu bilgiler yalnızca bankanın kendi sistemlerinde bulunur.'],
        ['q' => 'IBAN\'dan SWIFT kodu nasıl bulunur?', 'a' => 'TR IBAN\'ının 5–9. karakterlerindeki banka kodu bankayı gösterir; araç bu koddan bankanın genel müdürlük SWIFT/BIC kodunu verir (ör. 00062 Garanti Bankası için TGBATRIS). Kodlar üçüncü taraf dizinlerden derlenmiştir; transferden önce bankanızdan teyit edin.'],
        ['q' => 'SWIFT kodunun sonundaki XXX ne anlama gelir?', 'a' => '11 karakterlik BIC\'te son 3 karakter şubeyi gösterir; XXX genel müdürlük (ana ofis) demektir. 8 karakterlik kod ile sonuna XXX eklenmiş kod aynı adresi gösterir. IBAN\'dan şube kodu çıkarılamaz.'],
        ['q' => 'Yabancı IBAN\'ları da kontrol edebilir miyim?', 'a' => 'Evet. Araç SWIFT IBAN kayıt listesindeki ülkelerin uzunluklarını bilir ve mod-97 kontrolünü uygular. Yabancı IBAN\'larda banka adı gösterilmez.'],
    ],
];
