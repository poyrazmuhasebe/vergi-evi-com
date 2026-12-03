<?php
declare(strict_types=1);

return [
    'slug' => 'pesin-gider-dagitimi-hesaplama',
    'name' => 'Peşin Gider Dağıtımı Hesaplama',
    'menu_label' => 'Peşin Gider Dağıtımı',
    'short_desc' => 'Peşin ödenen giderleri ve peşin tahsil edilen gelirleri aylara dağıtın; 180/280 (380/480) ayrımını ve yevmiye kayıtlarını görün.',
    'keywords' => 'peşin gider, gelecek aylara ait giderler, 180 hesap, 280 hesap, 380 hesap, 480 hesap, gelecek aylara ait gelirler, peşin ödenen sigorta, peşin kira, dönemsellik',
    'category' => 'donem-sonu-ve-degerleme',
    'icon' => 'calendar',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Peşin ödenen sigorta, kira, abonelik gibi giderleri ya da peşin tahsil edilen gelirleri hizmet süresine göre aylara dağıtın; bilanço günündeki 180/280 (gelirde 380/480) bakiyelerini ve önerilen yevmiye kayıtlarını görün.',
    'content' => <<<'HTML'
<h2>Peşin ödenen gider nasıl dağıtılır?</h2>
<p>Bir yıllık sigorta poliçesi, iki yıllık kira ya da yıllık yazılım aboneliği gibi bedeli peşin ödenen hizmetlerin tamamı ödendiği ay gider yazılmaz. Dönemsellik kavramı gereği gider, hizmetten yararlanılan dönemlere dağıtılır. Tek Düzen Hesap Planında henüz döneme ait olmayan kısım bilanço gününden itibaren 12 ay içinde gidere dönüşecekse <strong>180 Gelecek Aylara Ait Giderler</strong>, daha sonraki yıllara ait kısım <strong>280 Gelecek Yıllara Ait Giderler</strong> hesabında izlenir. Peşin tahsil edilen gelirlerde aynı ayrım <strong>380 Gelecek Aylara Ait Gelirler</strong> ve <strong>480 Gelecek Yıllara Ait Gelirler</strong> hesaplarıyla yapılır.</p>
<p>Araç hizmet süresini takvim aylarına böler, her ayın payını bulur, bilanço günü itibarıyla önceki dönem, cari dönem, kısa vadeli (180/380) ve uzun vadeli (280/480) tutarları ayırır ve ödeme, ay sonu ve dönem sonu aktarım kayıtlarını hesap kodlarıyla önerir.</p>

<h2>Formül</h2>
<ul>
<li>Her ayın hizmet günü = O ay içinde hizmet süresine giren gün sayısı (başlangıç ve bitiş günü dahil)</li>
<li><strong>Gün esası:</strong> Aylık pay = Toplam tutar × aydaki hizmet günü ÷ toplam hizmet günü</li>
<li><strong>Ay esası:</strong> Ayın ağırlığı = aydaki hizmet günü ÷ ayın gün sayısı (tam ay 1); aylık pay = Toplam tutar × ayın ağırlığı ÷ ağırlıklar toplamı</li>
<li>Paylar kuruşa yuvarlanır; yuvarlama farkı son aya eklenir, böylece paylar toplamı tutara tam eşit olur</li>
<li>Cari dönem = bilanço gününde biten 12 ay; bilanço gününden sonraki 12 ay içinde biten aylar 180 (380), daha sonrakiler 280 (480)</li>
</ul>
<p>Gün esasında Şubat gibi kısa aylar daha az pay alır; artık yılda Şubat 29 gün sayılır ve yıl 366 gündür. Ay esasında her tam ay eşit pay alır (ör. yıllık tutarın 1/12'si), yalnız kıst aylar gün oranında dağıtılır.</p>

<h2>Örnek hesaplama</h2>
<p><strong>Sigorta poliçesi:</strong> 15.03.2026 – 14.03.2027 dönemi için 12.000 TL peşin ödenmiştir; bilanço günü 31.12.2026, gün esası. Toplam süre 365 gündür; 2026'ya düşen 292 gün için cari dönem gideri 12.000 × 292 ÷ 365 = <strong>9.600,00 TL</strong>, 2027'ye düşen 73 gün için 180 hesabında kalan tutar <strong>2.400,00 TL</strong>'dir. Mart 2026 payı 17 gün için 558,90 TL, 31 günlük aylar 1.019,18 TL, 30 günlük aylar 986,30 TL'dir. Ay esası seçilirse her tam ay 1.000,00 TL, Mart 2026 (17/31 ay) 548,39 TL olur; cari dönem gideri 9.548,39 TL, 180 bakiyesi 2.451,61 TL'dir.</p>
<p><strong>İki yıllık kira:</strong> 01.07.2026 – 30.06.2028 dönemi için 240.000 TL peşin ödenmiştir (ay esası, aylık 10.000 TL). Ödeme gününde ilk 12 aya ait 120.000 TL 180, kalan 120.000 TL 280 hesabına alınır. 31.12.2026 bilançosunda durum şöyledir:</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar (TL)</th></tr></thead>
<tbody>
<tr><td>2026 gideri (Temmuz–Aralık)</td><td>60.000,00</td></tr>
<tr><td>180 Gelecek Aylara Ait Giderler (2027)</td><td>120.000,00</td></tr>
<tr><td>280 Gelecek Yıllara Ait Giderler (Ocak–Haziran 2028)</td><td>60.000,00</td></tr>
</tbody>
</table>
<p>31.12.2026'da 2027'nin ikinci yarısına ait 60.000 TL 280'den 180'e aktarılır (180 borç, 280 alacak); 31.12.2027'de kalan 60.000 TL için aynı kayıt tekrarlanır.</p>

<h2>Önerilen kayıtlar</h2>
<ul>
<li>Ödeme: 180 ve 280 borç, 102 Bankalar alacak (gelirde 102 borç, 380 ve 480 alacak)</li>
<li>Her ay sonu: ilgili gider hesabı (ör. 770 Genel Yönetim Giderleri) borç, 180 alacak (gelirde 380 borç, 649 veya 600 alacak)</li>
<li>Dönem sonu: izleyen 12 aya giren tutar 280'den 180'e (480'den 380'e) aktarılır</li>
</ul>
<p>Ay sonu kayıtları yapılmayan işletmelerde cari dönem payı dönem sonunda tek kayıtla gidere aktarılabilir; tutar araçtaki "cari dönem" satırıdır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Tutar KDV hariç girilmelidir; KDV indirimi faturanın alındığı dönemde yapılır ve dağıtıma girmez.</li>
<li>Araç tutarın hizmet başlangıç gününde ödendiğini (tahsil edildiğini) varsayar. Bilanço günü başlangıçtan önceyse ödemenin bilanço gününe kadar yapıldığı kabul edilir ve tutarın tamamı 180/280'de görünür. Ödeme kaydında ödeme gününden itibaren 12 ay sınırı bir ayın içine düşerse (ör. 15.03 başlangıçta 14.03 sınırı) o ayın payı gün oranında 180 ile 280 arasında bölünür.</li>
<li>Bilanço günü ayın son günü olmalıdır. Özel hesap dönemi kullanan işletmeler dönemlerinin son gününü girer; cari dönem bu günde biten 12 aydır. Geçici vergi dönemleri için ay ay tablodaki payları toplayın.</li>
<li>Karşı hesaplar örnektir: giderin niteliğine göre 740, 750, 760 veya 7/A seçeneğinde 7 grubu hesaplar kullanılabilir.</li>
</ul>

<p>Birden fazla yıl kullanılan demirbaşlar peşin gider olarak değil, amortisman yoluyla gidere dönüşür; bunun için <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a> aracını kullanın.</p>
<h2>Yasal dayanak</h2>
<p>Dönemsellik kavramı ve 180/280, 380/480 hesaplarının işleyişi 1 Sıra No.lu Muhasebe Sistemi Uygulama Genel Tebliği'ndeki muhasebenin temel kavramları ve Tek Düzen Hesap Planı açıklamalarına dayanır. Kurumlar vergisi ve gelir vergisi matrahının tespitinde de giderler ait oldukları döneme göre dikkate alınır.</p>
HTML,
    'faq' => [
        ['q' => '180 ile 280 hesabı arasındaki fark nedir?', 'a' => '180 Gelecek Aylara Ait Giderler, bilanço gününden itibaren 12 ay içinde gidere dönüşecek peşin ödemeleri; 280 Gelecek Yıllara Ait Giderler ise 12 aydan sonraki dönemlere ait kısmı gösterir. Her dönem sonunda izleyen 12 aya giren tutar 280\'den 180\'e aktarılır.'],
        ['q' => 'Gün esası mı ay esası mı kullanılmalı?', 'a' => 'İkisi de dönemsellik kavramına uygundur. Gün esası her güne eşit pay verir ve kısa aylarda gider azalır; ay esası her tam aya eşit pay verir. Seçilen yöntem tutarlı biçimde uygulanmalıdır.'],
        ['q' => 'Kuruş farkı nereye yazılır?', 'a' => 'Aylık paylar kuruşa yuvarlanır ve paylar toplamının tutara tam eşit olması için yuvarlama farkı son aya eklenir.'],
        ['q' => 'Peşin tahsil edilen kira geliri nasıl izlenir?', 'a' => 'Tahsilatta 102 borç, izleyen 12 aya ait kısım 380, sonrası 480 alacak yazılır. Her ay sonu 380 borç, gelir hesabı (ör. 649 veya esas faaliyetse 600) alacak kaydedilir; dönem sonunda 480\'den 380\'e aktarım yapılır.'],
        ['q' => 'Artık yıl hesabı nasıl etkiler?', 'a' => 'Gün esasında Şubat ayı artık yılda 29 gün sayılır ve yıl 366 gün olur; toplam tutar 366 güne bölünür. Ay esasında Şubat da tam ay olarak diğer aylarla aynı payı alır.'],
    ],
];
