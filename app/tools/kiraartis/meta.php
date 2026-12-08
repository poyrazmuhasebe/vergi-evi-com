<?php
declare(strict_types=1);

return [
    'slug' => 'kira-artis-orani-hesaplama',
    'name' => 'Kira Artış Oranı Hesaplama',
    'category' => 'ticari-hesaplamalar',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Konut ve çatılı işyeri kirasında yenilenen yılın artışı, TÜFE\'nin 12 aylık ortalamalara göre değişim oranını geçemez; sınır, kira yılının yenilendiği aya göre değişir.',
    'content' => <<<'HTML'
<h2>Kira artış oranı nasıl belirlenir?</h2>
<p>Konut ve çatılı işyeri kiralarında yenilenen kira yılında yapılacak artış, 6098 sayılı Türk Borçlar Kanunu'nun 344. maddesine göre bir önceki kira yılında tüketici fiyat endeksindeki on iki aylık ortalamalara göre değişim oranını geçemez. Bu oran her ay TÜİK'in Tüketici Fiyat Endeksi bülteninde "12 aylık ortalamalara göre değişim" başlığıyla açıklanır ve halk arasında "kira artış oranı" olarak bilinir.</p>
<p>Uygulanacak oran, sözleşmenin yenilendiği ayda açıklanmış en son veridir. Son açıklanan veriye göre: kira yılı {{kira:uygulama-ay}} ayında yenilenen bir sözleşmede, {{kira:ilan}} tarihinde açıklanan {{kira:veri-ay}} verisi (%{{kira:oran}}) kullanılır. {{kira:sonraki-veri-ay}} verisi beklenen {{kira:sonraki-tarih}} tarihinde açıklanacağı için bu yenilemede dikkate alınmaz; o oran {{kira:sonraki-uygulama-ay}} yenilemelerine uygulanır.</p>
<ol>
<li>Kira yılının hangi ay yenilendiğini belirleyin (genellikle sözleşmenin başladığı ay).</li>
<li>O ayda açıklanmış en son TÜFE 12 aylık ortalama değişim oranını bulun.</li>
<li>Mevcut kirayı bu oranla artırın; sonuç yasal olarak istenebilecek en yüksek kiradır.</li>
<li>Sözleşmede daha düşük bir oran kararlaştırılmışsa o oran uygulanır.</li>
</ol>

<h2>Formül</h2>
<ul>
<li>Artış tutarı = Mevcut kira × Oran ÷ 100</li>
<li>Yeni kira = Mevcut kira + Artış tutarı</li>
<li>Yıllık fark = Artış tutarı × 12</li>
</ul>
<p>Araç tutarları kuruşa yuvarlar. Sözleşmede artış oranı yazmıyorsa yasal sınır, istenebilecek en yüksek artışı gösterir; taraflar daha düşük bir oranda anlaşabilir.</p>

<h2>Örnek hesaplama</h2>
<p>Kasım 2026 yenilemesi örneği (Ekim 2026 verisiyle hazırlanmış sabit örnektir; güncel oranla hesap için yukarıdaki aracı kullanın): Aylık kirası 20.000 TL olan bir konutun kira yılı Kasım 2026'da yenilenmiş olsun. O ayda açıklanmış en son oran Ekim 2026 verisi olan %31,23'tür.</p>
<table>
<thead><tr><th>Kalem</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Mevcut kira</td><td>20.000,00 TL</td></tr>
<tr><td>Artış tutarı (20.000 × %31,23)</td><td>6.246,00 TL</td></tr>
<tr><td>Yeni aylık kira</td><td>26.246,00 TL</td></tr>
<tr><td>Yıllık fark (6.246 × 12)</td><td>74.952,00 TL</td></tr>
</tbody>
</table>
<p>Sözleşmede yıllık %40 artış yazılı olsaydı kira 28.000 TL'ye çıkardı; ancak bu oran yasal sınırı aştığı için aşan kısım geçersizdir ve istenebilecek en yüksek kira 26.246,00 TL'dir. Sözleşmede %25 yazılıysa daha düşük olan bu oran uygulanır ve yeni kira 25.000,00 TL olur.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li><strong>Doğru gösterge:</strong> Kira artışında yalnız genel TÜFE'nin 12 aylık ortalamalara göre değişimi kullanılır. Haberlerde zaman zaman yer alan özel kapsamlı TÜFE göstergeleri (ör. Ekim 2026 için %30,45) kira artışı için kullanılmaz. Yıllık enflasyon (bir önceki yılın aynı ayına göre değişim) de kira artış oranı değildir.</li>
<li><strong>%25 sınırı sona erdi:</strong> Konut kiralarında 11.06.2022 ile 01.07.2024 arasında uygulanan %25 sınırı uzatılmamıştır; bugün konutta ve çatılı işyerinde aynı TÜFE sınırı geçerlidir.</li>
<li><strong>Beş yılı dolduran sözleşmeler:</strong> Beş yıldan uzun süreli veya beş yıldan sonra yenilenen sözleşmelerde, yeni kira yılının bedeli dava açılırsa hâkim tarafından TÜFE değişimi, kiralananın durumu ve emsal kiralar dikkate alınarak hakkaniyete göre belirlenir (TBK md. 344/3). Bu tutar bir formülle hesaplanamaz; araç yalnızca bilgi notu verir.</li>
<li><strong>Yabancı para ile kira:</strong> Kira bedeli yabancı para olarak kararlaştırılmışsa TBK md. 344'teki ayrı kural uygulanır; bu araç Türk lirası kiralar içindir.</li>
<li><strong>Açıklanmamış ay:</strong> Yenileme ayının oranı henüz açıklanmadıysa araç beklenen açıklanma tarihini gösterir. TÜİK veriyi genellikle ayın 3'ünde yayımlar; hafta sonuna veya resmî tatile denk gelirse tarih kayabilir.</li>
</ul>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Yıllık enflasyonu kullanmak:</strong> Bülten başlığında öne çıkan yıllık değişim (bir önceki yılın aynı ayına göre) kira artış oranı değildir. Kullanılacak oran, aynı bültendeki "12 aylık ortalamalara göre değişim" satırıdır.</li>
<li><strong>Yenileme ayından sonra açıklanan veriyi almak:</strong> Kasım yenilemesinde Kasım verisi henüz açıklanmamıştır; Kasım ayında açıklanmış Ekim verisi kullanılır.</li>
<li><strong>Atlanan yılların artışını birleştirmek:</strong> Sınır her yenilenen kira yılı için ayrı ayrı geçerlidir ve bir önceki kira yılının bedeline uygulanır. Önceki yıllarda artış yapılmadıysa o yılların oranları toplanarak tek seferde istenemez.</li>
<li><strong>Yanlış tutara uygulamak:</strong> Oran, sözleşmede kararlaştırılan aylık kira bedeline uygulanır. İşyeri kiralarında bedel brüt mü net mi yazıldıysa artış da o tutar üzerinden hesaplanır; stopaj için <a href="/araclar/kira-stopaji-hesaplama">kira stopajı hesaplama</a> aracını ayrıca kullanabilirsiniz.</li>
<li><strong>Beş yıl sonrasını da TÜFE ile sınırlı sanmak:</strong> Beşinci yılın sonunda bedel, taraflar anlaşamazsa kira tespit davasıyla hakkaniyete göre belirlenebilir; hâkim bu belirlemede TÜFE sınırıyla bağlı değildir.</li>
</ul>

<h2>Beş yıllık süreden sonra örnek (TBK md. 344/3)</h2>
<p>Kasım 2020'de başlayan bir konut sözleşmesinde beşinci kira yılı Kasım 2025'te dolmuş olsun. Taraflar anlaşamadığı için kira tespit davası açılmış ve hâkim, Kasım 2025'ten başlayan kira yılı için bedeli örneğin 30.000 TL olarak belirlemiş olsun (tutar yalnız anlatım içindir). Kanuna göre her beş yıldan sonraki kira yılında bu biçimde belirlenen bedel, sonraki yıllarda yeniden TÜFE kuralına göre değiştirilebilir. Kasım 2026 yenilemesinde Ekim 2026 verisi (%31,23) uygulanır: artış 30.000 × %31,23 = 9.369,00 TL, yeni kira en fazla 39.369,00 TL olur. Bir sonraki beş yıllık dönem sonunda (Kasım 2030) hakkaniyet incelemesi yeniden gündeme gelebilir.</p>

<p>Kira artışının uygulanması ve uyuşmazlıklar için sözleşme hükümleri ile güncel yargı kararları ayrıca değerlendirilmelidir. Aylık oranların tamamı <a href="/oranlar/kira-artis-orani">kira artış oranı</a> sayfasında listelenir.</p>

<p>Kira dışındaki fiyat artışlarının oranı için <a href="/araclar/zam-hesaplama">zam hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6098&amp;MevzuatTur=1&amp;MevzuatTertip=5">6098 sayılı Türk Borçlar Kanunu</a> md. 339 (kapsam: konut ve çatılı işyeri kiraları) ve md. 344 (kira bedelinin belirlenmesi)</li>
<li>TÜİK Tüketici Fiyat Endeksi aylık bültenleri (12 aylık ortalamalara göre değişim)</li>
<li>7409 ve 7456 sayılı Kanunlarla eklenen geçici %25 sınırı (11.06.2022–01.07.2024; sona erdi)</li>
</ul>
<p>Son kontrol: 23.11.2026. Kaynak: TÜİK bülten değerleri, bülteni aktaran yayınlarla çapraz kontrol edilmiştir.</p>
HTML,
    'faq' => [
        ['q' => 'Yenilenen kira sözleşmesinde hangi ayın oranı kullanılır?', 'a' => 'Yenileme ayında açıklanmış en son oran kullanılır. Son açıklanan veriye göre {{kira:uygulama-ay}} ayında yenilenen sözleşmelere {{kira:ilan}} tarihinde açıklanan {{kira:veri-ay}} verisi (%{{kira:oran}}) uygulanır. {{kira:sonraki-veri-ay}} verisinin açıklanması beklenen tarih {{kira:sonraki-tarih}}; bu oran {{kira:sonraki-uygulama-ay}} yenilemelerine uygulanır.'],
        ['q' => 'Ev sahibi sözleşmedeki %40 artışı isteyebilir mi?', 'a' => 'Hayır. Yenilenen kira yılında kararlaştırılan artış, TÜFE 12 aylık ortalama değişim oranını aşamaz; aşan kısım geçersizdir. Sözleşmedeki oran sınırdan düşükse sözleşmedeki oran uygulanır.'],
        ['q' => 'Konut kiralarında %25 sınırı hâlâ geçerli mi?', 'a' => 'Hayır. %25 sınırı 11.06.2022–01.07.2024 arasında konut kiralarına uygulanmıştı ve uzatılmadı. Bugün konut ve çatılı işyeri kiralarında aynı TÜFE sınırı geçerlidir.'],
        ['q' => 'Haberlerdeki farklı oranlar neden araçtaki orandan farklı?', 'a' => 'Bazı haberlerde özel kapsamlı TÜFE göstergeleri ya da yıllık enflasyon oranı verilir. Kira artışında yalnız genel TÜFE\'nin 12 aylık ortalamalara göre değişimi kullanılır.'],
        ['q' => 'Sözleşme beş yılı doldurduysa kira nasıl belirlenir?', 'a' => 'Beş yılı dolduran kira ilişkilerinde yeni kira yılının bedeli, taraflar anlaşamazsa kira tespit davasında hâkim tarafından hakkaniyete göre belirlenir (TBK md. 344/3). Bu tutar hesapla bulunamaz; araç yalnız TÜFE sınırını gösterir.'],
        ['q' => 'Kira artış oranı her ay ne zaman açıklanır?', 'a' => 'Oran, TÜİK\'in her ayın 3\'ünde yayımladığı TÜFE verisinden hesaplanan 12 aylık ortalama değişimdir (Türk Borçlar Kanunu md. 344). Sıradaki veri {{kira:sonraki-veri-ay}} verisidir; açıklanması beklenen tarih {{kira:sonraki-tarih}}.'],
    ],
    'settings' => [
        ['kira_artis_tablosu', require __DIR__ . '/tablo.php', 'Kira artış oranları (JSON): "TÜFE veri ayı YYYY-AA": [12 aylık ort. değişim %, "bülten tarihi YYYY-AA-GG"]. Oran izleyen ayın yenilemelerine uygulanır. Yeni ay: son satırın sonuna virgül koyup altına ekleyin.', 60],
    ],
];
