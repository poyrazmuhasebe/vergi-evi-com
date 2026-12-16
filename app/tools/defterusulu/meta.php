<?php
declare(strict_types=1);

return [
    'slug' => 'defter-tutma-usulu-tespiti',
    'name' => 'Defter Tutma Usulü ve Sınıf Tespiti',
    'menu_label' => 'Defter Tutma Usulü',
    'short_desc' => 'Yıllık alış, satış ve hasılata göre VUK 177 hadleri aşıldı mı, bilanço esasına geçiş ya da işletme hesabına dönüş ne zaman?',
    'category' => 'vergi-hesaplamalari',
    'icon' => 'book',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Ticaret şirketleri iş hacminden bağımsız olarak bilanço esasına göre defter tutar; gerçek kişi tüccarlarda sınıfı yıllık iş hacmi ve Vergi Usul Kanunu\'ndaki hadler belirler. Sonuç, izleyen yıl hangi esasta defter tutulacağını gerekçesiyle söyler.',
    'content' => <<<'HTML'
<h2>Defter tutma usulü nasıl belirlenir?</h2>
<p>Vergi Usul Kanunu tüccarları iki sınıfa ayırır (VUK md. 176). <strong>Birinci sınıf tüccarlar</strong> bilanço esasına, <strong>ikinci sınıf tüccarlar</strong> işletme hesabı esasına göre defter tutar. Ticaret şirketleri (kollektif, komandit, limited, anonim) ve kurumlar vergisi mükellefleri iş hacminden bağımsız olarak birinci sınıftır (md. 177/4–5). Gerçek kişi tüccarlar ve adi ortaklıklar ise yıllık iş hacmine göre sınıflandırılır.</p>
<p>İş hacmi faaliyetin türüne göre ölçülür ve o yılın hadleriyle karşılaştırılır:</p>
<ul>
<li><strong>Alım satım ve imalat (177/1):</strong> yıllık alış ya da satış tutarı haddi aşarsa.</li>
<li><strong>Hizmet ve diğer işler (177/2):</strong> yıllık gayrisafi iş hasılatı haddi aşarsa.</li>
<li><strong>Karma faaliyet (177/3):</strong> iş hasılatının beş katı ile yıllık satış tutarının toplamı haddi aşarsa.</li>
</ul>

<h2>2026 yılı hadleri</h2>
<table>
<thead><tr><th>Ölçüt</th><th>Had (TL)</th></tr></thead>
<tbody>
<tr><td>Yıllık alış tutarı (177/1)</td><td>2.500.000</td></tr>
<tr><td>Yıllık satış tutarı (177/1)</td><td>3.500.000</td></tr>
<tr><td>Gayrisafi iş hasılatı (177/2)</td><td>1.200.000</td></tr>
<tr><td>5 × hasılat + satış (177/3)</td><td>2.500.000</td></tr>
</tbody>
</table>
<p>Hadler 588 Sıra No.lu VUK Genel Tebliği ile 1.1.2026'dan geçerlidir (VUK mük. 298 yeniden değerleme). 2027 hadleri tebliğ yayımlanınca eklenir; tahmini tutar kullanılmaz.</p>

<h2>Sınıf değiştirme kuralları</h2>
<table>
<thead><tr><th>Durum</th><th>Sonuç</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>İşletme hesabında, bir yılda hadler %20'yi aşan oranda aşıldı (oran &gt; 1,20)</td><td>İzleyen yıldan bilanço esası (zorunlu)</td><td>VUK 180/1</td></tr>
<tr><td>İşletme hesabında, arka arkaya iki yıl hadler aşıldı</td><td>İkinci yılı izleyen yıldan bilanço esası (zorunlu)</td><td>VUK 180/2</td></tr>
<tr><td>Bilanço esasında, bir yılda iş hacmi hadlerin %20'sinden fazla altında (oran &lt; 0,80)</td><td>İzleyen yıldan işletme hesabına geçebilir (isteğe bağlı)</td><td>VUK 179/1</td></tr>
<tr><td>Bilanço esasında, arka arkaya üç yıl hadlerin altında</td><td>Üçüncü yılı izleyen yıldan işletme hesabına geçebilir</td><td>VUK 179/2</td></tr>
</tbody>
</table>
<p>Her yıl kendi hadleriyle karşılaştırılır. Kanun "aşanlar" dediği için hadde tam eşit tutar aşım sayılmaz.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Tek yılda %20 üzeri aşım:</strong> İşletme hesabı tutan bir gerçek kişinin 2026 satışı 4.300.000 TL, alışı 2.400.000 TL'dir. Satış oranı 4.300.000 ÷ 3.500.000 = 1,2286, alış oranı 0,96; büyük olan 1,2286, 1,20'yi aştığı için <strong>2027'den itibaren bilanço esası</strong> zorunludur.</p>
<p><strong>İki yıl üst üste aşım:</strong> Hizmet işletmesinin hasılatı 2025'te 1.100.000 TL (had 990.000 TL, oran 1,11), 2026'da 1.300.000 TL'dir (had 1.200.000 TL, oran 1,08). İki yıl da hadler aşıldığından 2027'den bilanço esasına geçilir. Yalnız 2026'da aşılsaydı işletme hesabı devam ederdi.</p>
<p><strong>Bilançodan işletmeye:</strong> Bilanço esasındaki gerçek kişinin 2026 alışı 1.800.000 TL (0,72), satışı 2.700.000 TL'dir (0,77). İki oranın büyüğü 0,80'in altında olduğu için 2027'den işletme hesabına geçebilir. Aynı tutarlarla bir limited şirket bilanço esasında kalır.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Tutarlara KDV'yi dahil etmek:</strong> alış, satış ve hasılat KDV hariç alınır.</li>
<li><strong>Eski yılı yeni hadle karşılaştırmak:</strong> her yılın iş hacmi o yılın hadleriyle değerlendirilir.</li>
<li><strong>Şirketlerde işletme hesabı beklemek:</strong> ticaret şirketleri iş hacmi düşük olsa da bilanço esasında defter tutar.</li>
<li><strong>Serbest meslek kazancını bu kurallara tabi tutmak:</strong> serbest meslek erbabı serbest meslek kazanç defteri tutar.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 176 (tüccar sınıfları), 177 (birinci sınıf), 178 (ikinci sınıf), 179 (birinciden ikinciye geçiş), 180 (ikinciden birinciye geçiş), 181 (isteğe bağlı bilanço) ve mükerrer 298 (yeniden değerleme); 588 Sıra No.lu VUK Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025, 33124</a> 5. Mük.). Yeni işe başlayanlar yıllık iş hacmine göre sınıflandırılıncaya kadar ikinci sınıf tüccar gibi hareket edebilir (md. 178).</p>
<p>Basit usul ve esnaf muaflığı için <a href="/araclar/esnaf-muafiyeti-kontrol">esnaf muafiyeti kontrolü</a>, aylık KDV beyannamesi için <a href="/araclar/kdv-beyannamesi-hesaplama">KDV beyannamesi hesaplama</a>, e-Defter ve e-Fatura yükümlülüğü için <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura ve e-Arşiv zorunluluk kontrolü</a>, yeniden değerleme oranı için <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a> sayfasına bakabilirsiniz.</p>
<p>Sonuç ön değerlendirmedir ve bilgilendirme amaçlıdır. Karma faaliyet, ortaklıklar ve kıst yıl gibi özel durumlarda Gelir İdaresi özelgelerine bakılmalıdır.</p>
HTML,
    'faq' => [
        ['q' => '2026 defter tutma hadleri nedir?', 'a' => 'Alım satımda yıllık alış 2.500.000 TL ya da satış 3.500.000 TL; hizmette yıllık gayrisafi iş hasılatı 1.200.000 TL; karma faaliyette iş hasılatının beş katı ile satışların toplamı 2.500.000 TL. Bu tutarları aşan gerçek kişiler birinci sınıf tüccardır.'],
        ['q' => 'İşletme hesabından bilanço esasına ne zaman geçilir?', 'a' => 'Bir yılda hadler %20\'yi aşan oranda aşılırsa izleyen yıldan; arka arkaya iki yıl hadler aşılırsa ikinci yılı izleyen yıldan bilanço esasına geçilir. Geçiş zorunludur (VUK md. 180).'],
        ['q' => 'Bilanço esasından işletme hesabına dönebilir miyim?', 'a' => 'Gerçek kişi tüccar, iş hacmi bir yılda hadlerin %20\'sinden fazla altında kalırsa ya da arka arkaya üç yıl hadlerin altında kalırsa izleyen yıldan işletme hesabına geçebilir. Geçiş isteğe bağlıdır; ticaret şirketleri yararlanamaz.'],
        ['q' => 'Limited şirket işletme defteri tutabilir mi?', 'a' => 'Hayır. Ticaret şirketleri iş hacimlerinden bağımsız olarak birinci sınıf tüccardır ve bilanço esasına göre defter tutar (VUK md. 177/4). Adi ortaklıklar ise faaliyetlerine göre had kuralına tabidir.'],
        ['q' => 'Hadde tam eşit iş hacmi aşım sayılır mı?', 'a' => 'Sayılmaz. Kanun hadleri "aşanlar" ifadesini kullanır; iş hacmi hadde eşitse sınır aşılmamıştır.'],
        ['q' => 'Karma faaliyette iş hacmi nasıl hesaplanır?', 'a' => 'Alım satım ile hizmet birlikte yapılıyorsa iş hasılatının beş katı ile yıllık satış tutarı toplanır ve karma hadle (2026\'da 2.500.000 TL) karşılaştırılır (VUK md. 177/3).'],
        ['q' => '2027 hadleri belli oldu mu?', 'a' => 'Hadler her yıl yeniden değerleme oranında artırılıp Vergi Usul Kanunu Genel Tebliği ile ilan edilir. 2027 tutarları tebliğ Resmî Gazete\'de yayımlanınca araca eklenir; o zamana kadar tahmini tutar kullanılmaz.'],
        ['q' => 'Serbest meslek erbabı hangi defteri tutar?', 'a' => 'Serbest meslek erbabı serbest meslek kazanç defteri tutar (VUK md. 210); tüccar sınıflandırması ve hadler uygulanmaz. Dilerse bilanço esasına göre de defter tutabilir.'],
    ],
    'settings' => [
        ['defterusulu_hadleri', require __DIR__ . '/hadler.php', 'Defter tutma hadleri (VUK 177, JSON): {"YYYY": {alis, satis, hasilat, karma, teyit}} — teyit 1 resmî metinle doğrulandı; her yıl VUK genel tebliğiyle eklenir', 73],
    ],
];
