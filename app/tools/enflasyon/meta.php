<?php
declare(strict_types=1);

return [
    'slug' => 'enflasyon-hesaplama',
    'name' => 'Enflasyon Hesaplama (TÜFE ile Paranın Bugünkü Değeri)',
    'menu_label' => 'Enflasyon Hesaplama',
    'short_desc' => 'Geçmişteki bir tutarın bugünkü değerini TÜFE ya da Yİ-ÜFE endeksiyle bulun; dönem enflasyonu, alım gücü kaybı ve zam ya da getirinin reel karşılığı.',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'percent',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Bir tutarın başka bir tarihteki karşılığı, aynı fiyat endeksinin iki aydaki düzeyi oranlanarak bulunur; endeks TÜİK\'in yayımladığı endekstir ve iki ay arasındaki değişim dönem enflasyonudur.',
    'content' => <<<'HTML'
<h2>Enflasyon hesaplama nasıl yapılır?</h2>
<p>Bir tutarın başka bir tarihteki karşılığı, aynı fiyat endeksinin iki aydaki düzeyi oranlanarak bulunur. Türkiye Cumhuriyet Merkez Bankası'nın (TCMB) enflasyon hesaplayıcısı da bu yöntemi kullanır. Araç, TÜİK'in tüketici fiyat endeksini (TÜFE, 2025=100) ve yurt içi üretici fiyat endeksini (Yİ-ÜFE, 2003=100) aylık düzey olarak saklar.</p>
<p>Aylık yüzde değişimler zincirlenmez. TÜİK bülteni aylık oranları iki haneye yuvarladığı için çarpım sapar: Ocak–Ekim 2026 aylık oranları çarpılırsa %27,51 bulunur, resmî "Aralık ayına göre" değişim ise %27,52'dir. Endeks düzeyleriyle hesap bu farkı önler.</p>

<h2>Paranın bugünkü değeri için katsayı formülü</h2>
<table>
<thead><tr><th>Sonuç</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Enflasyon katsayısı (k)</td><td>Bitiş ayı endeksi ÷ başlangıç ayı endeksi</td></tr>
<tr><td>Güncel tutar</td><td>Tutar × k (kuruşa yuvarlanır)</td></tr>
<tr><td>Dönem enflasyonu</td><td>(k − 1) × 100</td></tr>
<tr><td>Alım gücü kaybı</td><td>(1 − 1 ÷ k) × 100</td></tr>
<tr><td>Yıllık ortalama</td><td>(k<sup>12 ÷ ay sayısı</sup> − 1) × 100 (en az 12 aylık dönemde)</td></tr>
<tr><td>Reel değişim</td><td>((1 + oran ÷ 100) ÷ k − 1) × 100</td></tr>
</tbody>
</table>

<h2>TÜFE ile hesaplama: 100.000 TL, reel getiri ve Yİ-ÜFE</h2>
<p>Aralık 2025'te 100.000 TL olan bir tutarın Ekim 2026 karşılığı: TÜFE Aralık 2025'te 110,386963, Ekim 2026'da 140,77'dir. k = 140,77 ÷ 110,386963 = 1,275241; güncel tutar 127.524,12 TL, dönem enflasyonu %27,52, alım gücü kaybı %21,58 olur.</p>
<p>Reel getiri için Ekim 2025'te yıllık net %40 getirili bir yatırım Ekim 2026'da sonuçlanmış olsun. Aynı dönemde TÜFE %29,77 arttı (k = 1,297687). Reel getiri = 1,40 ÷ 1,297687 − 1 = <strong>%7,88</strong>. "40 − 29,77 = 10,23" şeklindeki kaba çıkarma yanlış sonuç verir.</p>
<p>Yİ-ÜFE kullanılırsa Ekim 2025 → Ekim 2026 arasında 1.000 TL, 5.998,51 ÷ 4.708,20 katsayısıyla 1.274,06 TL olur (%27,41).</p>

<h2>Enflasyon oranları neden toplanmaz?</h2>
<ul>
<li>Yıllık oranlar toplanmaz, aylık oranlar da çarpılmaz; doğru sonuç yalnız endeks düzeylerinin oranıyla bulunur.</li>
<li>Kira artışı bu hesap değildir: konut kirasında yasal sınır 12 aylık TÜFE ortalamasıdır; bunun için <a href="/araclar/kira-artis-orani-hesaplama">kira artış oranı hesaplama</a> aracını kullanın.</li>
<li>TÜİK, Ocak 2026 verisiyle TÜFE'nin baz yılını 2003=100'den 2025=100'e taşıdı. Oranlar değişmedi; yalnız düzeyler farklıdır. İki seriden birer değer alıp oranlamak hatalı sonuç verir.</li>
<li>1 Ocak 2005'te altı sıfır atıldı; 2005 öncesi tutarlar bugünkü TL cinsine çevrilerek girilmelidir (1.000.000 TL = 1 TL).</li>
</ul>

<h2>Endeks düzeyleri nereden alınıyor?</h2>
<p>TÜFE düzeyleri TCMB Elektronik Veri Dağıtım Sistemi'ndeki (EVDS) "Tüketici Fiyat Endeksi (2025=100)" genel endeksinden alınmıştır. TÜİK bu seriyi Ocak 2005'e kadar geriye bağlamıştır; 2003–2004 ayları 2003=100 serisinin Ocak 2005'te zincirlenmesiyle eklenmiştir. Yİ-ÜFE düzeyleri <a href="/oranlar/yi-ufe-endeksi">Yİ-ÜFE endeksi</a> sayfasındaki tablodur. TÜİK her ayın 3'ünde bir önceki ayın verisini yayımlar; yeni ay yayımlanana kadar seçilemez.</p>

<h2>Yasal dayanak</h2>
<p>Endeksler <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5429&amp;MevzuatTur=1&amp;MevzuatTertip=5">5429 sayılı Türkiye İstatistik Kanunu</a> kapsamında TÜİK tarafından derlenir. Nafaka, sözleşme bedeli ve tazminat güncellemesinde hangi endeksin uygulanacağı sözleşmeye ya da mahkeme kararına bağlıdır. Memur ve emekli aylıklarındaki enflasyon farkı kendi kuralıyla hesaplanır: <a href="/araclar/memur-maas-zammi-hesaplama">memur maaş zammı</a> ve <a href="/araclar/emekli-zammi-hesaplama">emekli zammı</a> araçlarına bakın. Maaşın saatlik ve günlük karşılığı <a href="/araclar/saatlik-ucret-hesaplama">saatlik ücret hesaplama</a>, mevduat getirisi <a href="/araclar/mevduat-faizi-hesaplama">mevduat faizi hesaplama</a>, işletme kıymetlerinin katsayısı <a href="/araclar/enflasyon-duzeltmesi-katsayisi">enflasyon düzeltmesi katsayısı</a> sayfasındadır.</p>
<p>Hesaplama bilgilendirme amaçlıdır; genel TÜFE'ye dayanır, kişisel ya da bölgesel enflasyonu yansıtmaz.</p>
HTML,
    'faq' => [
        ['q' => '2020\'deki 10.000 TL bugün kaç TL eder?', 'a' => 'TÜFE Ocak 2020\'de 14,025066, Ekim 2026\'da 140,77\'dir. Katsayı 10,037029 olduğundan Ocak 2020\'deki 10.000 TL, Ekim 2026 fiyatlarıyla 100.370,29 TL\'ye karşılık gelir (Ekim 2026 verisiyle hazırlanmış örnek; tablodaki son veri ayı {{tufe:son-ay}}, güncel karşılık için aracı kullanın).'],
        ['q' => 'Enflasyon katsayısı nasıl hesaplanır?', 'a' => 'Bitiş ayının endeks düzeyi başlangıç ayının endeks düzeyine bölünür. Tutar bu katsayıyla çarpılınca güncel değer bulunur; katsayıdan 1 çıkarılıp 100 ile çarpılınca dönem enflasyonu elde edilir.'],
        ['q' => 'TÜFE baz yılı neden 2025=100 oldu?', 'a' => 'TÜİK, Ocak 2026 verisiyle TÜFE\'nin baz yılını güncelledi ve 2025 yılı ortalamasını 100 kabul etti. Aylık ve yıllık değişim oranları değişmedi; seri geriye zincirlendiği için iki ay arasındaki oran aynı kalır.'],
        ['q' => 'Reel getiri nasıl hesaplanır?', 'a' => 'Reel getiri = (1 + nominal getiri) ÷ (1 + enflasyon) − 1 formülüyle bulunur. %40 nominal getiri ve %29,77 enflasyonda reel getiri %7,88\'dir; iki oranın farkı (%10,23) yanlış sonuç verir.'],
        ['q' => 'Maaş zammım enflasyonun altında mı kaldı?', 'a' => 'Zam oranını "Zam ya da getiriyle karşılaştır" alanına yazın. Reel değişim negatifse zam, aynı dönemdeki fiyat artışını karşılamamış demektir. Enflasyonu tam karşılayan zam oranı dönem enflasyonuna eşittir.'],
        ['q' => 'Yİ-ÜFE ile TÜFE arasındaki fark nedir?', 'a' => 'TÜFE tüketicinin satın aldığı mal ve hizmetlerin fiyatını, Yİ-ÜFE üreticilerin yurt içi satış fiyatlarını izler. Ticari sözleşmelerde ve VUK yeniden değerlemesinde Yİ-ÜFE, kira ve maaş karşılaştırmalarında genellikle TÜFE kullanılır.'],
        ['q' => '{{tufe:sonraki-ay}} verisi neden seçilemiyor?', 'a' => 'TÜİK bir ayın enflasyonunu izleyen ayın 3\'ünde açıklar; hafta sonuna denk gelirse ilk iş günü. {{tufe:sonraki-ay}} verisinin açıklanması beklenen tarih {{tufe:sonraki-tarih}}. Veri yayımlanınca tabloya eklenir. Henüz açıklanmamış ay için araç hata ve beklenen yayım tarihini gösterir.'],
        ['q' => 'Kira artışı için bu aracı kullanabilir miyim?', 'a' => 'Konut kirasında yasal artış sınırı on iki aylık TÜFE ortalamasıdır ve bu araçtaki birikimli değişimden farklıdır. Kira artışı için kira artış oranı hesaplama aracını kullanın.'],
    ],
    'settings' => [
        ['enflasyon_tufe_tablosu', require __DIR__ . '/tufe.php', 'TÜFE (2025=100) aylık genel endeks (JSON): "YYYY-AA": endeks — TÜİK her ayın 3\'ünde yeni ayı yayımlar (kaynak: TCMB EVDS TP.TUKFIY2025.GENEL)', 72],
    ],
];
