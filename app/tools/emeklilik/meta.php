<?php
declare(strict_types=1);

return [
    'slug' => 'emeklilik-hesaplama',
    'name' => 'Emeklilik Hesaplama: Ne Zaman Emekli Olurum?',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Emeklilik için yaş, sigortalılık süresi ve prim günü birlikte aranır; hangisinin ne kadar olduğunu ilk sigortalılık tarihi belirler. Sonuç bir tahmindir.',
    'content' => <<<'HTML'
<h2>Emeklilik tarihi nasıl hesaplanır?</h2>
<p>Yaşlılık aylığı için üç şart birlikte aranır: yaş, sigortalılık süresi ve prim ödeme gün sayısı. Hangi şartın ne kadar olduğunu belirleyen bilgi, ilk kez sigortalı olduğunuz tarihtir. Türkiye'de bu tarih üç döneme ayrılır: 08.09.1999 ve öncesi, 09.09.1999 ile 30.04.2008 arası ve 01.05.2008 sonrası. Sınırlar 5510 sayılı Kanun geçici md. 9'da 4/a (SSK), 4/b (Bağ-Kur) ve 4/c (Emekli Sandığı) için aynı tarihlerle yazılıdır. Araç, girdiğiniz başlangıç tarihine göre dönemi bulur, her emeklilik seçeneği için şartların hangi tarihte tamamlanacağını hesaplar ve en erken tarihi gösterir.</p>
<h2>Dönemlere göre şartlar (4/a)</h2>
<table>
<thead><tr><th>İlk sigortalılık</th><th>Tam emeklilik</th><th>Yaştan (kısmi) emeklilik / alternatif şart</th></tr></thead>
<tbody>
<tr><td>08.09.1999 ve öncesi</td><td>Kadın 20, erkek 25 yıl sigortalılık; 5000–5975 gün; yaş şartı yok (EYT)</td><td>15 yıl sigortalılık; 3600 gün; yaş, şartların tamamlandığı tarihe göre (24.05.2014 sonrası kadın 58, erkek 60)</td></tr>
<tr><td>09.09.1999 – 30.04.2008</td><td>Kadın 58, erkek 60 yaş; 7000 gün</td><td>Alternatif şart (5510 geçici md. 9): kadın 58, erkek 60 yaş; 25 yıl sigortalılık; 4500 gün</td></tr>
<tr><td>01.05.2008 ve sonrası</td><td>Kadın 58, erkek 60 yaş; 7200 gün</td><td>Tam emeklilik yaşının 3 fazlası; 5400 gün (4/a'da 2008 girişlilerde 4600'den başlayan kademe); sigortalılık süresi şartı yok</td></tr>
</tbody>
</table>
<h2>4/b (Bağ-Kur) ve 4/c (Emekli Sandığı) şartları</h2>
<table>
<thead><tr><th>İlk sigortalılık</th><th>4/b</th><th>4/c</th></tr></thead>
<tbody>
<tr><td>08.09.1999 ve öncesi</td><td>Yaş aranmadan kadın 20, erkek 25 tam yıl prim (1479 geçici md. 10, 7438 s.K.)</td><td>Yaş aranmadan kadın 20, erkek 25 fiilî hizmet yılı (5434 geçici md. 205, 7438 s.K.)</td></tr>
<tr><td>09.09.1999 – 30.04.2008</td><td>Kadın 58, erkek 60 yaş + 25 tam yıl; kısmi: kadın 60, erkek 62 yaş + 15 tam yıl</td><td>Kadın 58, erkek 60 yaş + 25 tam yıl; kısmi: kadın ve erkek 61 yaş + 15 tam yıl</td></tr>
<tr><td>01.05.2008 ve sonrası</td><td colspan="2">Kadın 58, erkek 60 yaş + 9000 gün; yaştan aylık: yaşın 3 fazlası + 5400 gün (5510 md. 28; 4/c için Tahsis Tebliği md. 8)</td></tr>
</tbody>
</table>
<p>Araç 4/b ve 4/c için 2008 sonrası başlangıçlarda tarih hesaplar; 2008 öncesi başlangıçlarda şartlar hizmet yılı üzerinden tanımlandığından sonucu tarih olarak değil, yukarıdaki şartları gösteren bilgi notu olarak verir. 01.05.2008 – 30.09.2008 arasında 4/c kapsamında başlayanlarda şartlar 5510 md. 28'e göredir; aylık tutarı 5434 sayılı Kanuna göre hesaplanabilir.</p>
<h3>1999 öncesi girişlerde prim günü tablosu</h3>
<p>Tam emeklilikte gereken gün, 506 sayılı Kanun geçici md. 81/B'ye göre 23.05.2002 tarihindeki sigortalılık sürenize ve cinsiyetinize bağlıdır. Tablo ilk giriş tarihine çevrildiğinde:</p>
<table>
<thead><tr><th>Prim günü</th><th>Kadın: ilk giriş</th><th>Erkek: ilk giriş</th></tr></thead>
<tbody>
<tr><td>5000</td><td>23.05.1985 ve öncesi</td><td>23.11.1980 ve öncesi</td></tr>
<tr><td>5075</td><td>24.05.1985 – 23.05.1986</td><td>24.11.1980 – 23.05.1982</td></tr>
<tr><td>5150</td><td>24.05.1986 – 23.05.1987</td><td>24.05.1982 – 23.11.1983</td></tr>
<tr><td>5225</td><td>24.05.1987 – 23.05.1988</td><td>24.11.1983 – 23.05.1985</td></tr>
<tr><td>5300</td><td>24.05.1988 – 23.05.1989</td><td>24.05.1985 – 23.11.1986</td></tr>
<tr><td>5375</td><td>24.05.1989 – 23.05.1990</td><td>24.11.1986 – 23.05.1988</td></tr>
<tr><td>5450</td><td>24.05.1990 – 23.05.1991</td><td>24.05.1988 – 23.11.1989</td></tr>
<tr><td>5525</td><td>24.05.1991 – 23.05.1992</td><td>24.11.1989 – 23.05.1991</td></tr>
<tr><td>5600</td><td>24.05.1992 – 23.05.1993</td><td>24.05.1991 – 23.11.1992</td></tr>
<tr><td>5675</td><td>24.05.1993 – 23.05.1994</td><td>24.11.1992 – 23.05.1994</td></tr>
<tr><td>5750</td><td>24.05.1994 – 23.05.1995</td><td>24.05.1994 – 23.11.1995</td></tr>
<tr><td>5825</td><td>24.05.1995 – 23.05.1996</td><td>24.11.1995 – 23.05.1997</td></tr>
<tr><td>5900</td><td>24.05.1996 – 23.05.1997</td><td>24.05.1997 – 23.11.1998</td></tr>
<tr><td>5975</td><td>24.05.1997 – 08.09.1999</td><td>24.11.1998 – 08.09.1999</td></tr>
</tbody>
</table>
<p>Yaştan (kısmi) emeklilikte 15 yıl ve 3600 gün aranır; yaş, bu şartların yerine getirildiği tarihe göre belirlenir (506 geçici md. 81/C): 23.05.2002'ye kadar kadın 50, erkek 55; 24.05.2002–23.05.2005 arasında 52/56; 24.05.2005–23.05.2008 arasında 54/57; 24.05.2008–23.05.2011 arasında 56/58; 24.05.2011–23.05.2014 arasında kadın 58, erkek 59; 24.05.2014'ten sonra kadın 58, erkek 60.</p>
<p>2008 sonrası girişlerde yaş şartı 2036'dan itibaren kademeli artar: prim günü şartını 2036–2037'de dolduranlar için kadın 59, erkek 61; 2038–2039'da 60/62; her iki yılda bir yaş artarak 2048 ve sonrasında 65 olur (erkekte 2044'ten itibaren 65). Yaş, 5510 md. 28/2 uyarınca prim günü şartının doldurulduğu tarihte geçerli olan yaş haddidir. Yaştan emeklilik (md. 28/3) tüm statülerde vardır: tam emeklilik yaşının 3 fazlası ve 5400 gün; yaş, 5400 gün şartının yerine getirildiği tarihe göre 2035'e kadar kadın 61, erkek 63; 2036–2037'de 62/64; 2038–2039'da 63/65; 2040–2041'de kadın 64, erkek 65; 2042 ve sonrasında 65'tir. 4/a'da 5400 gün, geçici md. 6'ya göre 2008'de sigortalı olanlar için 4600 gündür ve her takvim yılı 100 gün artarak 2016 ve sonrası girişlerde 5400 güne ulaşır. Bu kademe yalnızca 4/a için geçerlidir; 4/b ve 4/c'de 5400 gün aranır.</p>
<h2>Eksik gün nasıl tahmin edilir?</h2>
<p>Eksik prim günü <code>şart − mevcut gün</code> olarak bulunur. Tamamlanma tarihi, yılda kaç gün prim ödeneceği varsayımına göre <code>bugün + eksik gün × 365 / yıllık gün</code> formülüyle tahmin edilir. Kesintisiz çalışan biri için yıllık gün 360'tır.</p>
<h2>Örnek hesaplama</h2>
<p>10.05.1977 doğumlu, ilk girişi 15.03.1995 olan ve 22.11.2026 itibarıyla 5.200 prim günü bulunan bir kadın 4/a sigortalı düşünelim. 23.05.2002'de sigortalılık süresi 7 yıl 2 ay olduğundan (24.05.1994 – 23.05.1995 girişliler) tam emeklilikte 20 yıl ve 5.750 gün aranır. 20 yıl 15.03.2015'te dolmuştur; eksik 550 gün, kesintisiz çalışmayla 558 takvim gününde, yani 02.06.2028'de tamamlanır. Yaştan emeklilikte 15 yıl ve 3.600 gün şartı sağlanmıştır; şartlar 24.05.2014'ten sonra tamamlandığı için yaş 58'dir ve 10.05.2035'te dolar. Bu sigortalı en erken 02.06.2028'de tam aylıkla emekli olabilir.</p>
<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Sonuç bir tahmindir. Kesin emeklilik tarihinizi SGK hizmet dökümünüzle ve SGK'dan alacağınız emeklilik ön değerlendirmesiyle doğrulayın.</li>
<li>Birden fazla statüde (4/a, 4/b, 4/c) çalıştıysanız, son 7 yıldaki fiilî hizmetin çoğunun geçtiği statünün şartları uygulanır. Araç tek statü için hesap yapar.</li>
<li>4/b ve 4/c sigortalılarında 2008 öncesi başlangıçlarda şartlar tam yıl / fiilî hizmet yılı olarak tanımlandığından araç tarih hesaplamaz, şartları bilgi olarak gösterir. 4/b'de 1999 öncesi başlangıçta 15 tam yıl ile kısmi aylığın yaş tablosu gösterilmez.</li>
<li>1999 öncesi yaştan emeklilikte prim günü zaten tamamlanmışsa araç şartın bugün tamamlandığını varsayar. Şartları geçmişte (ör. 24.05.2014'ten önce) tamamladıysanız gereken yaş daha düşük olabilir.</li>
<li>Askerlik borçlanması ilk girişten önceki bir süreye aitse sigortalılık başlangıcı geriye çekilebilir ve dönem değişebilir. Başlangıç tarihi olarak borçlanma sonrası tarihi girin.</li>
<li>Girdiğiniz tarihler sitede kaydedilmez ve adres çubuğuna yazılmaz; yalnızca "Bağlantıyı paylaş" düğmesini kullanırsanız girdileri içeren bir bağlantı üretilir.</li>
<li>Ağır ve tehlikeli işler, malulen emeklilik, yıpranma payı ve engellilik indirimi bu hesapta dikkate alınmaz.</li>
</ul>
<p>Sigorta başlangıcından bugüne geçen takvim süresini gün olarak görmek için <a href="/araclar/gun-hesaplama">gün hesaplama</a> aracından yararlanabilirsiniz. 4/c kapsamındaki memurların emeklilikte alacağı ikramiye için <a href="/araclar/emekli-ikramiyesi-hesaplama">memur emekli ikramiyesi hesaplama</a> aracına bakabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=506&amp;MevzuatTur=1&amp;MevzuatTertip=5">506 sayılı Kanun</a> geçici md. 81/B ve 81/C (4759 sayılı Kanunla 23.05.2002'de yeniden düzenlenmiş hâli), <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 28, geçici md. 6 ve geçici md. 9, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1479&amp;MevzuatTur=1&amp;MevzuatTertip=5">1479 sayılı Kanun</a> geçici md. 10, <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5434&amp;MevzuatTur=1&amp;MevzuatTertip=3">5434 sayılı Kanun</a> geçici md. 205, 7438 sayılı Kanun (<a href="https://www.resmigazete.gov.tr/eskiler/2023/03/20230303.htm">RG 03.03.2023/32121</a>, yaşa takılanlar düzenlemesi), Kamu Görevlilerinin Tahsis Yardımlarına İlişkin Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2008/10/20081009.htm">RG 09.10.2008/27019</a>) md. 8. Kaynak: mevzuat.gov.tr'deki 506, 1479, 5434 ve 5510 sayılı Kanun metinleri ile SGK 4/a, 4/b ve 4/c bilgi sayfaları; son kontrol tarihi 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'EYT kapsamında yaş şartı tamamen kalktı mı?', 'a' => '08.09.1999 ve öncesinde ilk kez sigortalı olanlar için tam emeklilikte yaş şartı 7438 sayılı Kanunla kaldırıldı. Sigortalılık süresi (kadın 20, erkek 25 yıl) ve 23.05.2002\'deki sigortalılık sürenize göre 5000–5975 gün prim şartı devam eder. Yaştan (kısmi) emeklilikte yaş şartı sürer.'],
        ['q' => '1999–2008 arası işe girenler kaç günle emekli olur?', 'a' => '4/a sigortalılar kadın 58, erkek 60 yaşında 7000 günle ya da aynı yaşta 25 yıl sigortalılık ve 4500 günle emekli olabilir.'],
        ['q' => '2008 sonrası işe girenler için şartlar nedir?', 'a' => '4/a\'da kadın 58, erkek 60 yaş ve 7200 gün; 4/b ve 4/c\'de aynı yaş ve 9000 gün aranır. Yaş şartı 2036\'dan itibaren kademeli olarak 65\'e kadar yükselir. Tüm statülerde yaşın 3 fazlası ve 5400 günle yaştan (kısmi) aylık da mümkündür; 4/a\'da bu gün sayısı 2008 girişlilerde 4600\'den başlayıp her yıl 100 gün artar, 4/b ve 4/c\'de 5400\'dür.'],
        ['q' => 'Bağ-Kur (4/b) ve Emekli Sandığı (4/c) sigortalıları yaştan emekli olabilir mi?', 'a' => 'Evet. 01.05.2008 ve sonrasında ilk kez sigortalı olanlar 5510 sayılı Kanun md. 28/3 uyarınca tam emeklilik yaşının 3 fazlasında (2035\'e kadar kadın 61, erkek 63) ve 5400 günle kısmi aylık alabilir. 09.09.1999 – 30.04.2008 arası başlayanlarda geçici md. 9 uygulanır: 15 tam yıl ile 4/b\'de kadın 60, erkek 62; 4/c\'de kadın ve erkek 61 yaş.'],
        ['q' => 'Prim günüm doldu ama yaşım tutmuyor, ne olur?', 'a' => 'Yaş şartı olan dönemlerde, prim ve sigortalılık şartları tamamlansa bile yaş doluncaya kadar beklenir. Bu sürede çalışmaya devam etmeniz zorunlu değildir; yaş dolduğunda başvuru yapılır.'],
        ['q' => 'Hesaplanan tarih kesin midir?', 'a' => 'Hayır. Hesap, girdiğiniz bilgilere ve kesintisiz çalışma varsayımına dayanır. Kesin tarih için e-Devlet\'teki SGK hizmet dökümünüzü inceleyin ve SGK\'dan bilgi alın.'],
        ['q' => 'Hizmet dökümümü nereden alırım?', 'a' => 'e-Devlet\'te Sosyal Güvenlik Kurumu başlığındaki "SGK Tescil ve Hizmet Dökümü" hizmetinden prim günlerinizi ve ilk sigorta giriş tarihinizi görebilirsiniz. Araca bu bilgileri girmeniz yeterlidir.'],
    ],
];
