<?php
declare(strict_types=1);

return [
    'slug' => 'konaklama-vergisi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Konaklama Vergisi Hesaplama',
    'category' => 'vergi-hesaplamalari',
    'short_desc' => 'Otel ve pansiyon faturasında hizmet tarihindeki oranla (%1 veya %2) konaklama vergisi, KDV ve fatura toplamı; KDV dahil tutardan ayrıştırma.',
    'intro' => 'Konaklama vergisini otel, pansiyon gibi tesisler geceleme hizmeti üzerinden hesaplar ve faturada ayrıca gösterir. Oran değiştiyse konaklama gece gece ayrılır, her şey dahil fiyattan matrah da ayrıştırılabilir.',
    'content' => <<<'HTML'
<h2>Konaklama vergisi nedir?</h2>
<p>Konaklama vergisi, 6802 sayılı Gider Vergileri Kanununun 34. maddesiyle getirilen ve otel, motel, tatil köyü, pansiyon, apart otel, misafirhane, kamping, dağ evi ve yayla evi gibi tesislerdeki <strong>geceleme hizmetinden</strong> alınan bir vergidir. Gecelemeyle birlikte satılıp tesiste sunulan yeme, içme, havuz, spor ve termal gibi hizmetler de vergiye dahildir. Mükellef hizmeti sunan işletmedir; vergi faturada ayrıca gösterilir.</p>

<h2>Nasıl hesaplanır?</h2>
<p>Matrah, KDV hariç olmak üzere alınan veya borçlanılan bedeldir. Konaklama vergisi <strong>KDV matrahına girmez</strong>: KDV ve konaklama vergisi aynı matrah üzerinden ayrı ayrı hesaplanır.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Konaklama vergisi</td><td>KDV hariç bedel × oran</td></tr>
<tr><td>KDV</td><td>KDV hariç bedel × KDV oranı (genellikle %10)</td></tr>
<tr><td>Fatura toplamı</td><td>bedel + KDV + konaklama vergisi</td></tr>
<tr><td>Dahil tutardan matrah</td><td>toplam ÷ (1 + KDV oranı + konaklama vergisi oranı)</td></tr>
</tbody>
</table>
<p>Faturada konaklama vergisi ayrı bir satırda gösterilir ve herhangi bir ad altında indirim yapılamaz. Acente ya da çevrim içi platform üzerinden yapılan satışta da matrah, müşteriden alınan bedelin tamamıdır; aracının komisyonu matrahı küçültmez.</p>
<p>Vergiyi doğuran olay hizmetin sunulmasıdır; oran geceleme tarihine göre belirlenir:</p>
<table>
<thead><tr><th>Dönem</th><th>Oran</th><th>Dayanak</th></tr></thead>
<tbody>
<tr><td>01.01.2023 – 30.04.2026</td><td>%2</td><td>6802 md. 34 (kanuni oran)</td></tr>
<tr><td>01.05.2026 – 31.12.2027</td><td>%1</td><td>11263 s. CK (RG 01.05.2026), 12059 s. CK (RG 28.11.2026)</td></tr>
<tr><td>01.01.2028'den itibaren</td><td>%2</td><td>Yeni karar çıkmazsa kanuni oran</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>Aralık 2026, KDV hariç 5.000 TL:</strong> Konaklama vergisi 5.000 × %1 = <strong>50,00 TL</strong>, KDV 5.000 × %10 = 500,00 TL, fatura toplamı <strong>5.550,00 TL</strong>. Aynı konaklama Nisan 2026'da olsaydı vergi %2 ile 100,00 TL, toplam 5.600,00 TL olurdu.</p>
<p><strong>Her şey dahil fiyattan:</strong> Müşteriye 11.100 TL fiyat söylendi, tarih 01.12.2026. Matrah 11.100 ÷ 1,11 = 10.000,00 TL; KDV 1.000,00 TL; konaklama vergisi 100,00 TL.</p>
<p><strong>Oran değişimine yayılan konaklama:</strong> 30.04.2026 girişli, 02.05.2026 çıkışlı, gecesi 3.000 TL iki gece. 30 Nisan gecesi %2 ile 60 TL, 1 Mayıs gecesi %1 ile 30 TL; konaklama vergisi 90,00 TL. Tek faturada gece bazlı ayrımın uygulaması Gelir İdaresince ayrıca açıklanmadığından araç bu kipi uyarıyla sunar.</p>

<h2>İstisnalar</h2>
<ul>
<li>Öğrenci yurtları, pansiyonları ve kamplarında öğrencilere verilen hizmetler.</li>
<li>Karşılıklılık şartıyla diplomatik temsilcilik, konsolosluk ve uluslararası kuruluşlar ile mensuplarına verilen hizmetler.</li>
</ul>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Konaklama vergisini KDV matrahına eklemek: KDV, vergi eklenmeden önceki bedel üzerinden hesaplanır.</li>
<li>Fatura tarihindeki oranı kullanmak: esas olan hizmetin sunulduğu tarihtir.</li>
<li>Konaklamadan ayrı satılan hizmetleri (yalnız restoran müşterisi gibi) vergiye dahil etmek.</li>
<li>Aracı platform komisyonunu matrahtan düşmek: matrah müşteriden alınan bedelin tamamıdır.</li>
<li>Vergiyi faturada ayrı göstermemek ya da "indirim" adı altında müşteriden almamak.</li>
</ul>

<h2>Beyan ve ödeme</h2>
<p>Konaklama vergisi aylık dönemler hâlinde beyan edilir; beyanname izleyen ayın 26. günü akşamına kadar verilir ve vergi aynı sürede ödenir. Turizm payı (7183 sayılı Kanun) ayrı bir yükümlülüktür ve bu aracın kapsamında değildir.</p>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 34 (7194 sayılı Kanunla eklendi)</li>
<li>11263 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/05/20260501.htm">RG 01.05.2026/33240</a>)</li>
<li>12059 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2026/11/20261128.htm">RG 28.11.2026/33444</a>)</li>
<li>Gelir Vergisi Kanunu Genel Tebliği Seri No: 330, örnek 3</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Kesin tutar faturadaki ve beyannamedeki tutardır. Son kontrol: 02.12.2026.</p>

<h2>Otel faturası ve seyahat giderleri</h2>
<ul>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
<li><a href="/araclar/pazaryeri-kar-hesaplama">Pazaryeri kâr hesaplama</a></li>
<li><a href="/araclar/harcirah-hesaplama">Harcırah hesaplama</a></li>
<li><a href="/araclar/kambiyo-vergisi-hesaplama">Kambiyo vergisi hesaplama</a></li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Konaklama vergisi 2026\'da yüzde kaç?', 'a' => '30.04.2026\'ya kadar %2, 01.05.2026\'dan itibaren %1\'dir (11263 sayılı Cumhurbaşkanı Kararı).'],
        ['q' => 'Konaklama vergisi 2027\'de yüzde kaç olacak?', 'a' => '%1. 12059 sayılı Cumhurbaşkanı Kararı (RG 28.11.2026) indirimli oranın süresini 31.12.2027\'ye kadar uzattı.'],
        ['q' => 'Konaklama vergisi KDV matrahına dahil mi?', 'a' => 'Hayır. 6802 sayılı Kanunun 34. maddesine göre konaklama vergisi KDV matrahına dahil edilmez; KDV ve konaklama vergisi aynı KDV hariç bedel üzerinden ayrı ayrı hesaplanır.'],
        ['q' => 'KDV dahil fiyattan konaklama vergisi nasıl bulunur?', 'a' => 'Toplam tutar (1 + KDV oranı + konaklama vergisi oranı) toplamına bölünerek matrah bulunur. %10 KDV ve %1 vergide 11.100 TL\'lik toplamın matrahı 10.000 TL, vergisi 100 TL\'dir.'],
        ['q' => 'Hangi tarihin oranı uygulanır?', 'a' => 'Vergiyi doğuran olay hizmetin sunulmasıdır; geceleme tarihindeki oran uygulanır. Fatura tarihi belirleyici değildir.'],
        ['q' => 'Kahvaltı ve yemek de vergiye dahil mi?', 'a' => 'Gecelemeyle birlikte satılıp tesis içinde sunulan yeme, içme, aktivite, havuz ve termal gibi hizmetler dahildir. Konaklama müşterisi olmayan birine ayrıca satılan hizmetler vergiye konu değildir.'],
        ['q' => 'Konaklama vergisi beyannamesi ne zaman verilir?', 'a' => 'Aylık olarak, izleyen ayın 26. günü akşamına kadar verilir ve vergi aynı sürede ödenir.'],
        ['q' => 'Öğrenci yurtları konaklama vergisi öder mi?', 'a' => 'Öğrenci yurtları, pansiyonları ve kamplarında öğrencilere verilen hizmetler istisnadır; araçta istisna kutusunu işaretleyin.'],
    ],
    'settings' => [
        ['konaklama_vergisi_orani_tarihcesi', '[["2023-01-01",2],["2026-05-01",1],["2028-01-01",2]]', 'Konaklama vergisi oran tarihçesi — JSON [["başlangıç YYYY-AA-GG", %], …] (6802 md. 34; 11263 ve 12059 s. CK: 01.05.2026–31.12.2027 %1; 2028 satırı kanuni orana dönüş)', 101],
    ],
];
