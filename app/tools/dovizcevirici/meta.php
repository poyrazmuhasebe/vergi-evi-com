<?php
declare(strict_types=1);

return [
    'slug' => 'doviz-cevirici',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Döviz Çevirici (TCMB Kuru ile, Tarihe Göre)',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'bank',
    'short_desc' => 'Tutarı TCMB gösterge kurlarıyla TL\'ye ya da başka bir dövize çevirin; geçmiş bir tarihi, döviz veya efektif alış-satış kurunu seçin.',
    'intro' => 'Döviz çevirisi Türkiye Cumhuriyet Merkez Bankasının (TCMB) seçilen güne ait gösterge kuruyla yapılır; iki yabancı para arasında TL üzerinden çapraz çevrilir, hafta sonu ya da tatilde önceki iş gününün kuru kullanılır.',
    'content' => <<<'HTML'
<h2>Döviz çevirici ne yapar?</h2>
<p>Araç, TCMB'nin her iş günü ilan ettiği <strong>gösterge niteliğindeki kurları</strong> kullanır. Seçtiğiniz tarihin kur dosyası TCMB'nin sitesinden sunucumuzda alınır; tutar bu kurla TL'ye, iki yabancı para arasında ise TL üzerinden (çapraz) çevrilir. Kur alınamazsa hesap yapılmaz, tahmini kur gösterilmez.</p>
<p>TCMB her kur için dört değer yayımlar:</p>
<table>
<thead><tr><th>Kur türü</th><th>Anlamı</th><th>Nerede kullanılır?</th></tr></thead>
<tbody>
<tr><td>Döviz alış</td><td>Hesaptaki (kaydi) dövizin alış kuru</td><td>Dönem sonu değerlemesi, dövizli alacak ve borçlar, banka hesapları</td></tr>
<tr><td>Döviz satış</td><td>Hesaptaki dövizin satış kuru</td><td>Bilgi amaçlı karşılaştırma, bazı sözleşmeler</td></tr>
<tr><td>Efektif alış</td><td>Nakit (banknot) dövizin alış kuru</td><td>Kasadaki nakit dövizin değerlemesi (Bakanlıkça kur ilan edilmeyen günlerde; yıl sonunda tebliğdeki tek kur)</td></tr>
<tr><td>Efektif satış</td><td>Nakit dövizin satış kuru</td><td>Bilgi amaçlı</td></tr>
</tbody>
</table>
<p>Özel çekme hakkı (SDR) gibi bazı kalemlerde TCMB yalnız döviz alış kuru ilan eder; efektif kur seçilirse araç bunu açıkça söyler.</p>

<h2>Nasıl hesaplanır?</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Birim kur</td><td>TCMB kuru ÷ birim (ör. Japon yeni 100 birim için verilir)</td></tr>
<tr><td>TL karşılığı</td><td>tutar × kaynak dövizin birim kuru</td></tr>
<tr><td>Hedef döviz tutarı</td><td>tutar × kaynak birim kuru ÷ hedef birim kuru</td></tr>
<tr><td>Çapraz kur</td><td>kaynak birim kuru ÷ hedef birim kuru (6 hane)</td></tr>
</tbody>
</table>
<p>Tutarlar kuruşa yuvarlanır. Çapraz çevirmede iki döviz için aynı kur türü kullanılır; TCMB'nin dosyasındaki çapraz kur sütunları kullanılmaz.</p>

<h2>Tarih esası: ilan edilen kur ve geçerli kur</h2>
<p>TCMB kurları her iş günü saat 15.30 civarında belirler ve ilan eder; bu kurlar ertesi iş günü Resmî Gazete'de yayımlanır. Bu yüzden bir tarihin kuru için iki okuma vardır:</p>
<ul>
<li><strong>O gün ilan edilen:</strong> TCMB'nin o tarihli dosyası. Bugün 15.30'dan önce bakıyorsanız bugünün dosyası henüz yoktur; son ilan edilen kur kullanılır.</li>
<li><strong>O gün geçerli olan:</strong> önceki iş günü ilan edilen, o gün Resmî Gazete'de yer alan kur. Örneğin 31.12.2025 değerlemesinde kullanılan kurlar (590 Sıra No.lu VUK Genel Tebliği: ABD doları döviz alış 42,8623; euro 50,4532) TCMB'nin 30.12.2025 tarihli dosyasındaki kurlardır.</li>
</ul>
<p>Hafta sonu ve resmî tatillerde TCMB kur ilan etmez. Seçtiğiniz gün böyle bir günse önceki iş gününün kuru kullanılır ve sonuçta hangi tarihin kurunun kullanıldığı yazılır.</p>

<h2>Örnek hesaplama</h2>
<p><strong>1.000 ABD doları, 02.12.2026, döviz alış:</strong> TCMB döviz alış kuru 50,7677 TL. TL karşılığı 1.000 × 50,7677 = <strong>50.767,70 TL</strong>.</p>
<p><strong>500 euro kaç dolar? (31.12.2025 ilan edilen, döviz alış):</strong> Euro 50,2859 TL, dolar 42,8457 TL. TL karşılığı 500 × 50,2859 = 25.142,95 TL; dolar karşılığı 25.142,95 ÷ 42,8457 = <strong>586,83 USD</strong>. Çapraz kur 1 EUR = 1,173651 USD.</p>
<p><strong>Japon yeni:</strong> TCMB 02.12.2026'da 100 yen için 31,4298 TL döviz alış kuru ilan etti. 10.000 yen = 10.000 × 31,4298 ÷ 100 = <strong>3.142,98 TL</strong>.</p>
<p><strong>Hafta sonu:</strong> 29.11.2026 Pazar günü kur ilan edilmedi; araç 27.11.2026 Cuma kurunu (dolar döviz alış 50,6044) kullanır.</p>

<h2>Vergi uygulamasında hangi kur?</h2>
<p>Vergi Usul Kanununun 280. maddesine göre yabancı paralar borsa rayici ile değerlenir; rayici olmayan paralar için kuru Hazine ve Maliye Bakanlığı belirler. Bakanlığın yıl sonu tebliğinde (2025 için 590 Sıra No.lu VUK Genel Tebliği, RG 24.01.2026/33147) kur ilan edilmeyen durumlarda TCMB kurlarının esas alınacağı, efektif yabancı paralarda efektif alış (yoksa döviz alış), döviz cinsi yabancı paralarda döviz alış kurunun uygulanacağı belirtilir. Dönem sonu değerlemesi için <a href="/araclar/doviz-degerleme-hesaplama">döviz değerleme aracı</a> bu kurları değerleme gününe göre doldurabilir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Bankanın kurunu TCMB kuruyla karıştırmak: bankalar ve döviz büroları kendi kurlarını uygular; TCMB kuru gösterge niteliğindedir.</li>
<li>Değerlemede 31 Aralık tarihli dosyayı kullanmak: 31 Aralık günü geçerli kur, 30 Aralık'ta ilan edilen kurdur.</li>
<li>Yıl sonu ile diğer değerleme günlerini karıştırmak: 31 Aralık değerlemesinde Bakanlık tebliğinin listesindeki tek kur (TCMB döviz alış) kasadaki nakit döviz dahil tüm kalemlere uygulanır; efektif alış kuru yalnız Bakanlıkça kur ilan edilmeyen günlerde (ör. geçici vergi dönem sonları) nakit döviz için kullanılır.</li>
<li>Japon yeni gibi 100 birimle verilen kurları 1 birim sanmak.</li>
<li>2005 öncesi kurları bugünkü TL ile karşılaştırmak: o dönemin kurları eski TL'dir; araç bunları 1.000.000'a bölerek gösterir.</li>
</ul>

<h2>Yasal dayanak ve kaynak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 280 (yabancı paraların değerlemesi)</li>
<li>130 Sıra No.lu VUK Genel Tebliği (RG 20.04.1976/15565) ve 217 Seri No.lu Gelir Vergisi Genel Tebliği (RG 27.12.1998/23566)</li>
<li>590 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2026/01/20260124.htm">RG 24.01.2026/33147</a>): 31.12.2025 değerleme kurları</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5083&amp;MevzuatTur=1&amp;MevzuatTertip=5">5083 sayılı Türkiye Cumhuriyeti Devletinin Para Birimi Hakkında Kanun</a> (1.000.000 TL = 1 YTL, 01.01.2005)</li>
<li>Kurlar: TCMB gösterge niteliğindeki kurlar, tcmb.gov.tr (tarihli XML dosyaları)</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Resmî işlemde kurun tarihini ve türünü ilgili mevzuat ya da sözleşmeden kontrol edin. Son kontrol: 02.12.2026.</p>

<h2>Kurla yapılan diğer hesaplar</h2>
<ul>
<li><a href="/oranlar/tcmb-doviz-kurlari">Bugünkü TCMB döviz kurları tablosu</a></li>
<li><a href="/araclar/doviz-degerleme-hesaplama">Döviz değerleme hesaplama (dönem sonu)</a></li>
<li><a href="/araclar/kur-farki-hesaplama">Kur farkı hesaplama</a></li>
<li><a href="/araclar/kambiyo-vergisi-hesaplama">Kambiyo vergisi hesaplama</a></li>
<li><a href="/araclar/gumruk-vergisi-hesaplama">Gümrük vergisi hesaplama</a></li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Döviz çevirici hangi kuru kullanıyor?', 'a' => 'Türkiye Cumhuriyet Merkez Bankasının gösterge niteliğindeki kurlarını kullanır. Kur, seçtiğiniz tarihin TCMB dosyasından alınır; döviz alış, döviz satış, efektif alış ya da efektif satış kurunu seçebilirsiniz.'],
        ['q' => 'Geçmiş bir tarihin döviz kurunu nasıl bulurum?', 'a' => 'Kur tarihi alanından günü seçin. TCMB arşivi 16.04.1996\'dan başlar. Seçilen gün hafta sonu ya da tatilse önceki iş gününün kuru kullanılır ve sonuçta hangi tarihin kuru olduğu yazılır.'],
        ['q' => 'TCMB kurları saat kaçta açıklanır?', 'a' => 'Her iş günü saat 15.30 civarında. Bugünün kurları bu saatten önce henüz yoktur; araç son ilan edilen kuru kullanır ve bunu not olarak gösterir.'],
        ['q' => 'Döviz alış ile efektif alış kuru arasındaki fark nedir?', 'a' => 'Döviz kuru hesaptaki (kaydi) yabancı para için, efektif kuru nakit banknot için verilir. Bakanlıkça kur ilan edilmeyen değerleme günlerinde kasadaki nakit döviz efektif alış, banka hesabındaki döviz ve dövizli alacak-borçlar döviz alış kuruyla değerlenir. Yıl sonunda ise tebliğ listesindeki tek kur (TCMB döviz alış) tüm kalemlere uygulanır.'],
        ['q' => '31 Aralık değerlemesinde hangi tarihin kuru kullanılır?', 'a' => '31 Aralık günü geçerli olan kur, TCMB\'nin önceki iş günü (genellikle 30 Aralık) ilan ettiği kurdur. 590 Sıra No.lu VUK Genel Tebliğindeki 31.12.2025 kurları TCMB\'nin 30.12.2025 dosyasıyla aynıdır. Araçta "O gün geçerli olan" seçeneği bu kuru verir.'],
        ['q' => 'Euro kaç dolar, nasıl hesaplanır?', 'a' => 'İki dövizin TL kurları üzerinden: euro kuru dolar kuruna bölünür. 31.12.2025 döviz alış kurlarıyla 50,2859 ÷ 42,8457 = 1,173651; 500 euro 586,83 dolar eder.'],
        ['q' => 'Bankadaki kurla sonuç neden farklı?', 'a' => 'Bankalar ve döviz büroları kendi alış-satış kurlarını ve masraflarını uygular. TCMB kuru gösterge niteliğindedir; işlem tutarı bankanın dekontundaki tutardır.'],
        ['q' => 'Kur alınamazsa ne olur?', 'a' => 'Araç tahmini kur kullanmaz. TCMB\'ye ulaşılamazsa hata mesajı gösterilir; yalnız bugünün kuru istenirken önbellekte son alınan kur varsa, tarihi ve uyarısıyla birlikte gösterilir.'],
    ],
];
