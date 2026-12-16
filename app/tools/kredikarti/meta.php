<?php
declare(strict_types=1);

return [
    'slug' => 'kredi-karti-gecikme-faizi-hesaplama',
    'name' => 'Kredi Kartı Gecikme Faizi Hesaplama',
    'menu_label' => 'Kredi Kartı Gecikme Faizi',
    'short_desc' => 'Kredi kartı borcunda asgari ödeme, akdi ve gecikme faizini TCMB azami oranları ve vergilerle hesaplayın.',
    'category' => 'faiz-ve-gecikme',
    'icon' => 'clock',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Dönem borcunun tamamı son ödeme tarihine kadar ödenirse faiz işlemez; bir kısmı ödenmezse akdi faiz, asgari ödemenin altında kalınırsa gecikme faizi de işler. Oranlar TCMB\'nin belirlediği azami oranlardır, KKDF ve BSMV faize eklenir.',
    'content' => <<<'HTML'
<h2>Kredi kartında faiz ne zaman işler?</h2>
<p>Ekstredeki dönem borcunun tamamı son ödeme tarihine kadar ödenirse faiz işlemez. Borcun bir kısmı ödenmezse iki tür faiz söz konusudur:</p>
<ul>
<li><strong>Akdi faiz:</strong> Ödenmeyen borcun tamamına, hesap kesim tarihinden son ödeme tarihine kadar; son ödeme tarihinden sonra ise asgari ödeme tutarını aşan ödenmeyen kısma işler.</li>
<li><strong>Gecikme faizi:</strong> Asgari ödeme tutarının ödenmeyen kısmına, son ödeme tarihinden sonraki hesap kesim tarihine kadar işler. Asgari tutar ödendiyse gecikme faizi çıkmaz.</li>
</ul>
<p>Faiz basit faizdir; 5464 sayılı Kanun md. 26 uyarınca kart borçlarında bileşik faiz uygulanamaz. Faiz tutarları üzerinden tüketici kredilerindeki gibi KKDF ve BSMV alınır.</p>

<h2>Formül</h2>
<ol>
<li><code>Asgari ödeme = Dönem borcu × asgari ödeme oranı</code></li>
<li><code>Ödenmeyen = Dönem borcu − Ödeme</code>, <code>Ödenmeyen asgari = Asgari ödeme − Ödeme</code> (negatifse 0)</li>
<li><code>Akdi faiz (1) = Ödenmeyen × akdi oran × gün₁ ÷ 30</code> (hesap kesim → son ödeme)</li>
<li><code>Akdi faiz (2) = (Ödenmeyen − Ödenmeyen asgari) × akdi oran × gün₂ ÷ 30</code> (son ödeme → sonraki hesap kesim)</li>
<li><code>Gecikme faizi = Ödenmeyen asgari × gecikme oranı × gün₂ ÷ 30</code></li>
<li><code>KKDF = Faiz × %15</code>, <code>BSMV = Faiz × %15</code></li>
</ol>

<h2>TCMB azami oranları ve asgari ödeme</h2>
<p>Bankaların uygulayabileceği en yüksek aylık akdi ve gecikme faiz oranlarını TCMB her ay ilan eder (genellikle ayın son haftasında, izleyen ayın ilk gününden geçerli); aracın oran tablosu bu ilanlara göre her ay güncellenir. Aşağıdaki tablo bugün yürürlükteki oranları ({{kredikarti:baslangic}} tarihinden itibaren) ve bir önceki dönemi gösterir. Oran, ekstredeki dönem borcunun tutarına göre üç dilimde belirlenir: {{kredikarti:sinir-1}} TL altı, {{kredikarti:sinir-1}}–{{kredikarti:sinir-2}} TL ve {{kredikarti:sinir-2}} TL üzeri. Kurumsal kartlarda borç tutarına bakılmaksızın en üst dilim uygulanır.</p>
{{tablo:kredikarti}}
<p>Asgari ödeme oranı kartın toplam limitine göre BDDK kararıyla belirlenir. 19.11.2026 tarihli ve 11605 sayılı Kurul Kararına göre limiti 100.000 TL ve altındaki kartlarda dönem borcunun %20'si, 100.000 TL'nin üzerinde olup 200.000 TL'yi aşmayan kartlarda %30'u, 200.000 TL'nin üzerindeki kartlarda %40'ı asgari ödeme tutarıdır. Kararda ayrı bir yürürlük tarihi yoktur; bankalar geçişi farklı tarihlerde yapabilir, ekstrenizdeki oranı kontrol edin. Bu karardan önce 01.10.2026 tarihli ve 11581 sayılı Kararla 100.000 TL'ye kadar %20, üzerinde %40 uygulanıyordu. Araç, hesap kesim tarihinde yürürlükte olan oranı seçer; ekstrenizdeki oran farklıysa elle yazabilirsiniz.</p>

<h2>Örnek hesaplama</h2>
<p>Kasım 2026 ekstresi örneği (01.01–30.11.2026 oranlarıyla hazırlanmış sabit örnektir): hesap kesim tarihi 25.11.2026, dönem borcu <strong>45.000,00 TL</strong>, kart limiti 120.000 TL, son ödeme tarihine kadar ödenen 10.000,00 TL; kesim ile son ödeme arası 10 gün, son ödeme ile sonraki kesim arası 20 gün.</p>
<table>
<thead><tr><th>Adım</th><th>Hesap</th><th>Sonuç</th></tr></thead>
<tbody>
<tr><td>Asgari ödeme (%30)</td><td>45.000,00 × %30</td><td>13.500,00 TL</td></tr>
<tr><td>Ödenmeyen borç</td><td>45.000,00 − 10.000,00</td><td>35.000,00 TL</td></tr>
<tr><td>Ödenmeyen asgari</td><td>13.500,00 − 10.000,00</td><td>3.500,00 TL</td></tr>
<tr><td>Akdi faiz (1), %3,75</td><td>35.000,00 × %3,75 × 10 ÷ 30</td><td>437,50 TL</td></tr>
<tr><td>Akdi faiz (2), %3,75</td><td>31.500,00 × %3,75 × 20 ÷ 30</td><td>787,50 TL</td></tr>
<tr><td>Gecikme faizi, %4,05</td><td>3.500,00 × %4,05 × 20 ÷ 30</td><td>94,50 TL</td></tr>
<tr><td>KKDF + BSMV</td><td>1.319,50 × (%15 + %15)</td><td>197,93 + 197,93 TL</td></tr>
<tr><td>Toplam maliyet</td><td>1.319,50 + 395,86</td><td>1.715,36 TL</td></tr>
</tbody>
</table>
<p>Sonraki ekstreye 35.000,00 + 1.715,36 = <strong>36.715,36 TL</strong> devreder. Dönem borcu 45.000 TL olduğu için ikinci dilim oranları kullanılmıştır. Aynı ekstrenin hesap kesim tarihi 05.12.2026 olsaydı yeni oranlarla (%3,58 / %3,88) toplam faiz 1.260,00 TL olurdu.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>TCMB oranları azami sınırdır; bankanız daha düşük oran uygulayabilir. Ekstrenizdeki oranlarla hesaplamak için "Bankamın oranları" seçeneğini kullanın.</li>
<li>Bankalar gün sayısını takvim üzerinden sayar; ekstrenizdeki hesap kesim ve son ödeme tarihlerine göre gün sayılarını değiştirin.</li>
<li>Nakit avans, taksitli nakit avans ve kredili mevduat hesabı için TCMB tablosunda ayrı bir sütun vardır; bugün yürürlükteki dönemde (başlangıç {{kredikarti:baslangic}}) bu oran en yüksek dilimle aynıdır: akdi %{{kredikarti:akdi-3}}, gecikme %{{kredikarti:gecikme-3}}. Bu araç alışveriş borcunu hesaplar. Yabancı para kartlarda oranlar farklıdır.</li>
<li>Önceki dönemden devreden faiz ve vergiler yeni dönem borcunun parçasıdır; araç tek bir ekstre dönemini hesaplar.</li>
<li>KKDF ve BSMV oranları <a href="/araclar/kredi-hesaplama">kredi hesaplama</a> aracıyla aynı ortak parametreden okunur.</li>
<li>Önceki aylarda geçerli azami oranlar için <a href="/oranlar/kredi-karti-azami-faiz-oranlari">kredi kartı azami faiz oranları</a> sayfasına bakabilirsiniz.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5464&amp;MevzuatTur=1&amp;MevzuatTertip=5">5464 sayılı Banka Kartları ve Kredi Kartları Kanunu</a> md. 26 (faiz, bileşik faiz yasağı, azami oranların TCMB'ce belirlenmesi); TCMB'nin Kredi Kartı İşlemlerinde Uygulanacak Azami Faiz Oranlarına İlişkin Tebliği (Sayı: 2020/16, 2025/28 sayılı Tebliğle değişik) ve aylık ilan edilen oranlar; Banka Kartları ve Kredi Kartları Hakkında Yönetmelik md. 22/7 ve BDDK'nın 11581 ve 11605 sayılı kararları (asgari ödeme); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 28 (BSMV) ve KKDF kararları. Oranlar son kontrol tarihi 01.12.2026 itibarıyla yazılmıştır; TCMB oranları her ay yeniden ilan edildiğinden tablo aylık güncellenir.</p>
HTML,
    'faq' => [
        ['q' => 'Asgari ödemeyi yaparsam faiz öder miyim?', 'a' => 'Evet. Asgari tutarı ödediğinizde gecikme faizi işlemez, ama ödenmeyen kalan borca akdi faiz işler. Faiz ödememek için dönem borcunun tamamını son ödeme tarihine kadar ödemeniz gerekir.'],
        ['q' => 'Kredi kartı gecikme faizi nasıl hesaplanır?', 'a' => 'Asgari ödeme tutarının ödenmeyen kısmı, aylık gecikme faizi oranı ve son ödeme tarihinden sonraki hesap kesimine kadar geçen gün sayısıyla çarpılıp 30\'a bölünür. 3.500 TL eksik asgari ödemede %4,05 oran ve 20 günle gecikme faizi 94,50 TL\'dir.'],
        ['q' => 'Kredi kartı azami faiz oranı kaç?', 'a' => '{{kredikarti:baslangic}} tarihinden itibaren TCMB azami aylık oranları: dönem borcu {{kredikarti:sinir-1}} TL altındaki kartlarda akdi faiz %{{kredikarti:akdi-1}}, gecikme faizi %{{kredikarti:gecikme-1}}; {{kredikarti:sinir-1}}–{{kredikarti:sinir-2}} TL arasında akdi %{{kredikarti:akdi-2}}, gecikme %{{kredikarti:gecikme-2}}; {{kredikarti:sinir-2}} TL üzerinde akdi %{{kredikarti:akdi-3}}, gecikme %{{kredikarti:gecikme-3}}.'],
        ['q' => 'Asgari ödeme oranı neden %20, %30 ya da %40?', 'a' => 'Oran kartın toplam limitine göre BDDK kararıyla belirlenir. 19.11.2026 tarihli karara göre 100.000 TL\'ye kadar limitte %20, 100.000–200.000 TL arasında %30, 200.000 TL üzerinde %40\'tır.'],
        ['q' => 'Kredi kartı faizine KKDF ve BSMV ekleniyor mu?', 'a' => 'Evet. Faiz tutarı üzerinden %15 KKDF ve %15 BSMV hesaplanır ve ekstreye yansıtılır. 1.319,50 TL faizde vergiler toplamı 395,86 TL\'dir.'],
    ],
    'settings' => [
        ['kredikarti_oran_tarihcesi', '[["2026-01-01",30000,180000,3.25,3.55,3.75,4.05,4.25,4.55],["2026-12-01",30000,180000,3.08,3.38,3.58,3.88,4.08,4.38]]', 'Kredi kartı TCMB azami aylık faiz oranları — JSON [["yürürlük",alt sınır,üst sınır,akdi1,gecikme1,akdi2,gecikme2,akdi3,gecikme3],…] (TL, dönem borcuna göre). TCMB her ayın son haftasında ilan eder: AYLIK güncelleyin.', 88],
        ['kredikarti_asgari_tarihcesi', '[["2026-01-01",[[50000,20],[null,40]]],["2026-10-01",[[100000,20],[null,40]]],["2026-11-19",[[100000,20],[200000,30],[null,40]]]]', 'Kredi kartı asgari ödeme oranları — JSON [["yürürlük",[[limit üst sınırı,%],…,[null,%]]],…] (BDDK kararları, Yönetmelik md. 22/7).', 88],
    ],
];
