<?php
declare(strict_types=1);

return [
    'slug' => 'gss-primi-hesaplama',
    'name' => 'GSS Primi Hesaplama (Genel Sağlık Sigortası)',
    'menu_label' => 'GSS Primi',
    'short_desc' => 'Başka bir sigortası olmayıp GSS primini kendisi ödeyenler (5510 md. 60/1-g) için asgari ücret ve %6 oranla aylık ve dönemlik prim; gelir testi ön değerlendirmesi.',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'users',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'GSS primini kendisi ödeyenler; çalışmayan, emekli olmayan, başka bir kapsamda sigortalı olmayan ve kimsenin bakmakla yükümlü olduğu kişi sayılmayan vatandaşlardır. Prim her ayın brüt asgari ücreti ve o aydaki oranla hesaplanır.',
    'content' => <<<'HTML'
<h2>GSS primi kimleri kapsar?</h2>
<p>Genel sağlık sigortası (GSS) primini kendisi ödeyenler, 5510 sayılı Kanun'un 60. maddesinin birinci fıkrasının (g) bendindeki kişilerdir: çalışmayan, emekli olmayan, başka bir kapsamda sigortalı olmayan, eşinin ya da anne-babasının <strong>bakmakla yükümlü olduğu kişi</strong> sayılmayan ve başka bir ülkede sağlık sigortası hakkı bulunmayan Türk vatandaşları. Çalışan eşin üzerinden sağlık hizmeti alabilen ya da 4/a, 4/b veya 4/c kapsamında sigortalı olan kişi bu primi ayrıca ödemez.</p>

<h2>GSS primi nasıl hesaplanır?</h2>
<ol>
<li><strong>Prime esas kazanç:</strong> 5510 md. 80 uyarınca 60/1-g kapsamındakiler için prime esas günlük kazanç alt sınırının 30 katıdır; bu da o ayın <strong>brüt asgari ücreti</strong>ne eşittir (2026: 33.030 TL).</li>
<li><strong>Prim oranı:</strong> md. 81/1-f'ye göre %3 olan oran, 10602 sayılı Cumhurbaşkanı Kararı ile <strong>01.12.2025'ten itibaren %6</strong>'dır. Kasım 2025 ve öncesindeki aylar için %3 uygulanır.</li>
<li><strong>Aylık prim</strong> = brüt asgari ücret × oran; birden çok ay için her ay ayrı hesaplanıp toplanır.</li>
</ol>
<p>6824 sayılı Kanun ile 23.02.2017'den itibaren eski "gelir testi basamakları" (asgari ücretin 1/3'ü, 1 katı, 2 katı üzerinden prim) kaldırılmıştır. Bugün tek bir ayrım vardır: aile içi kişi başı geliri asgari ücretin üçte birinden az olanların primi devletçe ödenir; diğerleri asgari ücret üzerinden primi kendisi öder.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Sonuç</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Aylık GSS primi</td><td>Brüt asgari ücret × %6 (Kasım 2025 ve öncesi %3)</td></tr>
<tr><td>Dönem toplamı</td><td>Aylık primlerin toplamı</td></tr>
<tr><td>Kişi başı gelir</td><td>Hanenin aylık toplam geliri ÷ hanedeki kişi sayısı</td></tr>
<tr><td>Gelir testi eşiği</td><td>Brüt asgari ücret ÷ 3</td></tr>
</tbody>
</table>

<h2>Örnek hesaplamalar</h2>
<p><strong>Aralık 2026:</strong> 33.030 × %6 = <strong>1.981,80 TL</strong> aylık prim. 2026 yılının tamamı için 12 × 1.981,80 = <strong>23.781,60 TL</strong>.</p>
<p>2027 primi 42.966 × %6 = 2.577,96 TL, yıllığı 30.935,52 TL'dir. Gelir testinde kişi başı eşik 42.966 ÷ 3 = 14.322 TL'ye yükselir (asgari ücret {{yeniyil:kayit-asgari-ucret-2027}}; prim oranı değişmediği sürece).</p>
<p><strong>Geçmiş dönem:</strong> 2025 yılında brüt asgari ücret 26.005,50 TL'dir. Kasım 2025 primi 26.005,50 × %3 = <strong>780,17 TL</strong>, Aralık 2025 primi 26.005,50 × %6 = <strong>1.560,33 TL</strong>'dir.</p>
<p><strong>Gelir testi:</strong> Hanenin aylık toplam geliri 30.000 TL ve hanede 3 kişi varsa kişi başı gelir 10.000 TL'dir. 2026 eşiği 33.030 ÷ 3 = 11.010 TL olduğundan prim devletçe ödenir. Gelir 45.000 TL, hane 4 kişi olsaydı kişi başı 11.250 TL eşiği aşar, aylık prim 1.981,80 TL olurdu.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Eski basamakları kullanmak:</strong> asgari ücretin 2 katı üzerinden prim gibi hesaplar 2017'de kaldırıldı.</li>
<li><strong>Gelir testini kendi hesabıyla kesin saymak:</strong> testi Sosyal Güvenlik Kurumu yapar ve hanedeki taşınır, taşınmaz ve harcamaları da değerlendirir. Araçtaki hane geliri girişi yalnız ön değerlendirmedir; gelir testi başvurusu yapılmadan devlet ödemesi başlamaz.</li>
<li><strong>Bağ-Kur'daki GSS payıyla karıştırmak:</strong> isteğe bağlı sigortalıların ödediği %12 genel sağlık sigortası payı farklı bir statüdür.</li>
<li><strong>Gecikme zammını unutmak:</strong> vadesinde ödenmeyen primlere gecikme cezası ve zammı eklenir; araç yalnız asıl primi hesaplar.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 60/1-g (kapsam), 60/1-c-1 (gelir testi: kişi başı geliri asgari ücretin üçte birinden az olanlar), 80 (prime esas kazanç; 6824 sayılı Kanunla 23.02.2017'de değişik), 81/1-f (prim oranı) ve 10602 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/11/20251121.htm">RG 21.11.2025, 33084</a>; %6, yürürlük 01.12.2025); geçici md. 114 (7599 sayılı Kanun md. 10, <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261210.htm">RG 10.12.2026</a>; 01.01.2017 öncesi ödenmemiş primlerin tahsilinden vazgeçilmesi). Oran tarihçesi, gelir testi paydası ve geçmiş yılların asgari ücretleri mevzuat değiştikçe güncellenir; henüz yayımlanmamış yılların asgari ücreti hesaplanmaz. Son kontrol: 15.12.2026. Hesaplama bilgilendirme amaçlıdır.</p>
<p>Bağ-Kur primleri için <a href="/araclar/bag-kur-primi-hesaplama">Bağ-Kur primi hesaplama</a>, işçi ve işveren primleri için <a href="/araclar/sgk-primi-hesaplama">SGK primi hesaplama</a>, birikmiş prim borcunu taksitlendirmek için <a href="/araclar/sgk-borcu-taksitlendirme-hesaplama">SGK borcu taksitlendirme</a> araçlarına; güncel tutarlar için <a href="/oranlar/asgari-ucret">asgari ücret</a> sayfasına bakabilirsiniz.</p>
HTML,
    'faq' => [
        ['q' => '2026 GSS primi ne kadar?', 'a' => 'Brüt asgari ücret 33.030 TL ve oran %6 olduğundan aylık GSS primi 1.981,80 TL\'dir. Yıllık toplam 23.781,60 TL eder. 2027\'de brüt asgari ücret 42.966 TL olduğu için aylık prim 2.577,96 TL\'ye çıkar.'],
        ['q' => 'GSS prim oranı neden %6 oldu?', 'a' => '5510 sayılı Kanun 60/1-g kapsamındakiler için oranı %3 olarak belirler ve Cumhurbaşkanına %12\'ye kadar artırma yetkisi verir. 10602 sayılı Cumhurbaşkanı Kararı ile oran 01.12.2025\'ten itibaren %6\'ya çıkarıldı.'],
        ['q' => 'Gelir testi nedir, kimin primini devlet öder?', 'a' => 'Aynı hanede yaşayan eş, evli olmayan çocuklar ve diğer aile bireylerinin toplam gelirinin kişi sayısına bölümü asgari ücretin üçte birinden azsa prim devletçe ödenir. 2026\'da eşik kişi başı aylık 11.010 TL\'dir. Testi SGK yapar.'],
        ['q' => 'GSS primi asgari ücretin iki katından hesaplanır mı?', 'a' => 'Hayır. Gelir düzeyine göre 1, 2 ya da 3 kat prim alınan eski uygulama 6824 sayılı Kanunla 23.02.2017\'de kaldırıldı. Bugün prim, devletçe ödenmiyorsa brüt asgari ücret üzerinden hesaplanır.'],
        ['q' => 'Geçmiş aylardaki GSS borcu nasıl hesaplanır?', 'a' => 'Her ay o ayın asgari ücreti ve oranıyla ayrı hesaplanır: Kasım 2025 ve öncesi %3, Aralık 2025 ve sonrası %6. Gecikme cezası ve gecikme zammı ayrıca eklenir; araç yalnız asıl primi gösterir.'],
        ['q' => '2017 öncesi GSS borcum silindi mi?', 'a' => 'Evet. 7599 sayılı Kanunun 10. maddesiyle 5510 sayılı Kanuna eklenen geçici 114. madde (Resmî Gazete 10.12.2026, sayı 33456) gereği, 60/1-g kapsamında 01.01.2017\'den önceki aylara ait ödenmemiş GSS primlerinin, gecikme cezası ve gecikme zammıyla birlikte tamamının tahsilinden vazgeçildi. Kanunda başvuru şartı yoktur. Bu aylar için 10.12.2026\'ya kadar ödenmiş primler iade ya da mahsup edilmez. 01.01.2017 ve sonrasına ait borçlar sürer.'],
        ['q' => 'Eşimin sigortasından yararlanıyorsam GSS primi öder miyim?', 'a' => 'Eşinizin bakmakla yükümlü olduğu kişi sayılıyorsanız 60/1-g kapsamında olmazsınız ve ayrıca GSS primi ödemezsiniz. Çocuklar ve anne-baba için de yaş, gelir ve öğrenim şartlarına bağlı aynı kural geçerlidir.'],
        ['q' => 'Bağ-Kur\'daki %12 genel sağlık sigortası primi ile aynı mı?', 'a' => 'Hayır. İsteğe bağlı sigortalıların ödediği %12 GSS payı uzun vadeli sigorta primiyle birlikte alınan ayrı bir statüdür. Bu araç yalnız sigortası olmayan ve yalnızca GSS\'ye tabi olanların primini hesaplar.'],
    ],
    'settings' => [
        ['gssprimi_oran_tarihcesi', '[["2017-02-23",3],["2025-12-01",6]]', 'GSS primi: 5510 md. 60/1-g prim oranı tarihçesi (JSON [yürürlük, %]; 10602 s. CK ile 01.12.2025\'ten %6)', 92],
        ['gssprimi_gelir_testi_payda', '3', 'GSS primi: gelir testi eşiği = brüt asgari ücret / bu sayı (5510 md. 60/1-c-1)', 92],
        ['gssprimi_gecmis_asgari_ucret', '[["2025-01-01",26005.5]]', 'GSS primi: temel yıldan önceki aylar için brüt asgari ücret tablosu (JSON [yürürlük, TL]); tablo dışı aylar hesaplanmaz', 92],
    ],
];
