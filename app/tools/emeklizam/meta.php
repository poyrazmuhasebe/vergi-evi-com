<?php
declare(strict_types=1);

return [
    'slug' => 'emekli-zammi-hesaplama',
    'name' => 'Emekli Zammı Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'SSK ve Bağ-Kur emeklilerinin aylığı Ocak ve Temmuz\'da önceki 6 aylık TÜFE değişimi kadar artar; artış, en düşük aylık tamamlaması dışında kalan bağlanmış aylığa uygulanır.',
    'content' => <<<'HTML'
<h2>Emekli zammı nasıl hesaplanır?</h2>
<p>SSK (4/a) ve Bağ-Kur (4/b) emeklilerinin aylıkları her yıl Ocak ve Temmuz ödeme dönemlerinde, bir önceki altı aylık dönemde TÜİK'in açıkladığı tüketici fiyatları endeksindeki (TÜFE) değişim oranı kadar artırılır. Ocak artışında Temmuz–Aralık, Temmuz artışında Ocak–Haziran dönemindeki 6 aylık enflasyon esas alınır. Artış, kişinin bağlanmış aylığına uygulanır; en düşük aylık uygulaması nedeniyle yapılan tamamlama ödemesi bu tutara dahil değildir.</p>
<p>Memur emeklilerinin (5434 sayılı Kanun kapsamındaki emekliler) aylıkları ise memur aylık katsayısına bağlıdır. Bu nedenle memur emeklisi, çalışan memurla aynı oranda zam alır: toplu sözleşmede o dönem için belirlenen artış ve önceki dönemin enflasyon farkı. 8. Dönem Toplu Sözleşme'ye göre artış oranları 2026 için %11 ve %7, 2027 için %5 ve %4'tür.</p>

<h2>Formül</h2>
<ul>
<li>SSK ve Bağ-Kur: <code>Zamlı aylık = Mevcut aylık × (1 + 6 aylık TÜFE)</code></li>
<li>Memur emeklisi: <code>Enflasyon farkı = en az 0; (1 + 6 aylık TÜFE) / (1 + önceki dönem toplu sözleşme artışı) − 1</code></li>
<li>Memur emeklisi: <code>Zamlı aylık = Mevcut aylık × (1 + enflasyon farkı) × (1 + yeni dönem toplu sözleşme artışı)</code></li>
<li>En düşük aylık: <code>Ödenecek = en az en düşük aylık tutarı</code> (SSK ve Bağ-Kur)</li>
</ul>
<p>Ocak 2027 artışında kullanılacak Temmuz–Aralık 2026 TÜFE değişimi, Aralık 2026 enflasyonuyla birlikte açıklanacaktır (beklenen tarih {{tufe:yayim-2026-12}}; TÜİK yayım takvimi yayımlanınca kesinleşir). Oran açıklanmadan Ocak 2027 zammı belli olmaz; araç tahmin üretmez, oranı sizin girmeniz gerekir. Oran açıklanıp siteye eklendiğinde alan otomatik dolar.</p>

<h2>Örnek hesaplama</h2>
<p>Gerçekleşmiş Temmuz 2026 artışı: Ocak–Haziran 2026 döneminde 6 aylık TÜFE değişimi %17,76 olmuştur.</p>
<table>
<thead><tr><th>Durum</th><th>Mevcut aylık</th><th>Hesap</th><th>Ödenecek aylık</th></tr></thead>
<tbody>
<tr><td>SSK emeklisi</td><td>20.000,00 TL</td><td>20.000 × 1,1776</td><td>23.552,00 TL</td></tr>
<tr><td>Bağ-Kur emeklisi, düşük aylık</td><td>15.000,00 TL</td><td>15.000 × 1,1776 = 17.664,00; en düşük aylığa tamamlanır (+5.888,00)</td><td>23.552,00 TL</td></tr>
<tr><td>Memur emeklisi</td><td>40.000,00 TL</td><td>Fark 1,1776 / 1,11 − 1 = %6,09; 40.000 × 1,0609 × 1,07</td><td>45.406,52 TL</td></tr>
</tbody>
</table>
<p>İlk satırdaki sonuç, Temmuz 2026'da en düşük emekli aylığının 20.000 TL'den 23.552 TL'ye çıkarılmasıyla aynı orandır. Memur emeklisinin toplam artışı %13,52 olup memur aylık katsayısının 1,387871'den 1,575512'ye çıkmasıyla uyumludur.</p>
<p>Ocak 2027 için kural: SSK ve Bağ-Kur emeklisi Temmuz–Aralık 2026 TÜFE değişimi kadar artış alır. Memur emeklisi en az toplu sözleşmedeki %5'i alır; Temmuz–Aralık 2026 enflasyonu %7'yi aşarsa aşan kısım enflasyon farkı olarak eklenir. Örneğin 40.000 TL aylık alan memur emeklisi, enflasyon %7'yi aşmazsa 42.000 TL alır.</p>

<h2>En düşük emekli aylığı</h2>
<p>Hesaplanan aylığı belirli bir tutarın altında kalan SSK ve Bağ-Kur emeklilerine aradaki fark dosya bazında ayrıca ödenir. Bu tutar 31.07.2026 tarihli Resmî Gazete'de yayımlanan kanunla Temmuz 2026 ödeme döneminden geçerli olmak üzere 23.552 TL'ye çıkarılmıştır. En düşük aylık otomatik olarak TÜFE ile artmaz; her dönem için yeni bir kanun düzenlemesi gerekir. Araç, yürürlükteki en düşük aylık tutarını kullanır ve sonucu bu tutarla karşılaştırır. Mevcut aylık olarak tamamlama dahil ödenen tutarı değil, e-Devlet'teki aylık bilgisinde görünen bağlanmış aylığı girin; aksi halde zam yüksek hesaplanır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Araç en düşük aylık tamamlamasını yalnızca SSK ve Bağ-Kur aylıklarında gösterir.</li>
<li>Ölüm (dul ve yetim) aylıkları da aynı oranla artırılır; ancak en düşük aylık tamamlaması dosya bazında, hak sahiplerinin toplam aylığına göre yapılır.</li>
<li>6 aylık TÜFE negatif çıkarsa aylık düşürülmez; araç artışı sıfır kabul eder.</li>
<li>Memur emeklisi sonucu yaklaşıktır; ek gösterge ve kalem bazındaki farklar dikkate alınmaz.</li>
<li>Kesin tutar SGK'nın ödeme dönemi hesabıyla belli olur; kuruş farkları oluşabilir.</li>
</ul>

<p>Henüz emekli olmadıysanız bağlanacak ilk aylığın tahmini için <a href="/araclar/emekli-maasi-hesaplama">emekli maaşı hesaplama</a> aracını kullanabilirsiniz.</p>
<p>2024'ten bu yana her dönemin SSK, Bağ-Kur ve memur emeklisi zam oranları <a href="/oranlar/memur-ve-emekli-zam-oranlari">memur ve emekli zam oranları</a> sayfasındadır.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Sosyal Sigortalar ve Genel Sağlık Sigortası Kanunu</a> md. 55/2 (gelir ve aylıkların Ocak ve Temmuz'da 6 aylık TÜFE değişimi kadar artırılması); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı Kanun</a> ile 506 ve 1479 sayılı kanunlara getirilen ve 5510 geçiş hükümleriyle sürdürülen aylık hesaplama esasları; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5434&amp;MevzuatTur=1&amp;MevzuatTertip=3">5434 sayılı T.C. Emekli Sandığı Kanunu</a> (memur emeklisi aylıklarının memur katsayısına bağlılığı); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=657&amp;MevzuatTur=1&amp;MevzuatTertip=5">657 sayılı Devlet Memurları Kanunu</a> md. 154; 8. Dönem Toplu Sözleşme (Kamu Görevlileri Hakem Kurulu kararı, <a href="https://www.resmigazete.gov.tr/eskiler/2025/08/20250827.htm">Resmî Gazete 27.08.2025</a>). En düşük aylık tutarı: 31.07.2026 tarihli Resmî Gazete'de yayımlanan Bazı Kanun ve Kanun Hükmünde Kararnamelerde Değişiklik Yapılmasına Dair Kanun. Son kontrol tarihi: 22.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Ocak 2027 emekli zammı ne kadar olacak?', 'a' => 'SSK ve Bağ-Kur emeklileri Temmuz–Aralık 2026 döneminin 6 aylık TÜFE değişimi kadar artış alır. Bu oran Aralık 2026 enflasyonuyla birlikte TÜİK tarafından açıklanacaktır (beklenen tarih {{tufe:yayim-2026-12}}; TÜİK takvimi yayımlanınca kesinleşir); öncesinde kesin oran yoktur.'],
        ['q' => 'Memur emeklisi zammı SSK ve Bağ-Kur\'dan neden farklı?', 'a' => 'Memur emeklisinin aylığı memur katsayısına bağlıdır. Zam, toplu sözleşme artışı ile önceki dönemin enflasyon farkından oluşur. Ocak 2027 için toplu sözleşme artışı %5\'tir; Temmuz–Aralık 2026 enflasyonu %7\'yi aşarsa aşan kısım eklenir.'],
        ['q' => 'En düşük emekli aylığı ne kadar?', 'a' => 'Temmuz 2026 ödeme döneminden itibaren 23.552 TL\'dir (RG 31.07.2026). Bu tutar TÜFE ile kendiliğinden artmaz; yeni dönem için kanunla belirlenir.'],
        ['q' => 'En düşük aylığı alıyorum, zam hesabında hangi tutarı girmeliyim?', 'a' => 'Tamamlama dahil ödenen tutarı değil, bağlanmış aylığınızı girin. Örneğin bağlanmış aylığınız 15.000 TL ise Temmuz 2026 artışıyla 17.664 TL olur; ödeme en düşük aylık olan 23.552 TL\'ye tamamlanır.'],
        ['q' => 'Temmuz 2026 emekli zammı kaç oldu?', 'a' => 'SSK ve Bağ-Kur emeklileri için Ocak–Haziran 2026 6 aylık TÜFE değişimi olan %17,76. Memur emeklileri için %6,09 enflasyon farkı ve %7 toplu sözleşme artışıyla toplam yaklaşık %13,52.'],
    ],
    'settings' => [
        ['emeklizam_en_dusuk_aylik', '23552', 'Emekli zammı: en düşük emekli aylığı (TL)', 100],
        ['emeklizam_en_dusuk_donem', 'Temmuz 2026', 'Emekli zammı: en düşük aylığın geçerli olduğu dönem', 101],
        ['emeklizam_tufe_2026_1', '17.76', 'Emekli zammı: Ocak–Haziran 2026 6 aylık TÜFE değişimi (%)', 102],
        ['emeklizam_tufe_2026_2', '', 'Emekli zammı: Temmuz–Aralık 2026 6 aylık TÜFE değişimi (%) — TÜİK açıklayınca girin (beklenen 04.01.2027; TÜİK takvimi yayımlanınca kesinleşir)', 103],
        ['emeklizam_tufe_2027_1', '', 'Emekli zammı: Ocak–Haziran 2027 6 aylık TÜFE değişimi (%) — TÜİK açıklayınca girin', 104],
    ],
];
