<?php
declare(strict_types=1);

return [
    'slug' => 'harcirah-hesaplama',
    'name' => 'Harcırah Hesaplama',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'briefcase',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Geçici görev yolluğu üç kalemden oluşur: gerçek yol gideri, her gün için gündelik ve sınır içinde kalan belgeli konaklama gideri. 2026 gündeliği kadro ve ek gösterge grubuna göre değişir; özel sektörde gündeliğin yalnız bir kısmı gelir vergisinden istisnadır.',
    'content' => <<<'HTML'
<h2>Harcırah nedir?</h2>
<p>Harcırah, 6245 sayılı Harcırah Kanunu'na göre görev nedeniyle bulunduğu yerin dışına giden personele ödenen yol gideri, gündelik, aile masrafı ve yer değiştirme masrafının ortak adıdır. Yurt içinde geçici görevle başka bir yere gönderilen memur ve sözleşmeli personele <strong>geçici görev yolluğu</strong> ödenir. Geçici görev yolluğu üç kalemden oluşur: gerçek yol gideri, her gün için gündelik ve belgelenen konaklama giderinin sınır içindeki kısmı.</p>

<h2>2026 yurt içi gündelik tutarları</h2>
<p>Gündelikler her yıl Merkezi Yönetim Bütçe Kanunu'na ekli (H) cetveliyle belirlenir (Harcırah K. md. 33/a). 2026 tutarları 7567 sayılı Kanun ekindeki (H) cetvelindedir:</p>
<table>
<thead><tr><th>Kadro / görev</th><th>Günlük (TL)</th></tr></thead>
<tbody>
<tr><td>TBMM Başkanı ve Cumhurbaşkanı Yardımcıları</td><td>925</td></tr>
<tr><td>Bakanlar, milletvekilleri, yüksek yargı başkanları ve cetvelde sayılan diğer üst yöneticiler</td><td>900</td></tr>
<tr><td>Ek göstergesi 8000 ve daha yüksek</td><td>890</td></tr>
<tr><td>Ek göstergesi 6400 (dahil) – 8000 (hariç)</td><td>880</td></tr>
<tr><td>Ek göstergesi 3600 (dahil) – 6400 (hariç)</td><td>870</td></tr>
<tr><td>Aylık/kadro derecesi 1–4</td><td>860</td></tr>
<tr><td>Aylık/kadro derecesi 5–15</td><td>850</td></tr>
</tbody>
</table>

<h2>Nasıl hesaplanır?</h2>
<ol>
<li><strong>Gün sayısı:</strong> yolculuk, aracın hareket saatinden varış saatine kadar her 24 saat için bir gün sayılır. 24 saatten kısa yolculuk bir gün, 24 saati aşan kesir tam gün kabul edilir (md. 43).</li>
<li><strong>Gündelik:</strong> aynı yerde, aynı iş için ilk 90 gün tam, sonraki 90 gün üçte iki oranında ödenir. Bir yıl içinde aynı görev için 180 günden fazla gündelik verilmez (md. 42).</li>
<li><strong>Konaklama:</strong> yatacak yer için ödenen ücret belgelendirilirse, belge tutarını aşmamak üzere bütçe kanununda belirlenen sınıra kadar ayrıca ödenir (md. 33/d). 2026 (H) cetveli dipnotuna göre sınır, görevlendirmenin ilk 10 günü için gündeliğin %60 artırımlı tutarı (gündelik × 1,6), sonraki 80 gün için gündeliğin %50'si, izleyen 90 gün için müstehak olunan gündeliğin %40'ıdır.</li>
<li><strong>Yol gideri:</strong> otobüs, tren ya da uçak biletinin gerçek tutarı ödenir (md. 14).</li>
</ol>

<h2>Örnek hesaplama</h2>
<p>Kadro derecesi 3 olan bir memur 5 gün süren geçici göreve gitmiş, 4 gece gecelik 1.500 TL'den otelde kalmış ve 2.400 TL yol gideri yapmıştır.</p>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th><th>Tutar</th></tr></thead>
<tbody>
<tr><td>Gündelik</td><td>860 × 5 gün</td><td>4.300,00 TL</td></tr>
<tr><td>Konaklama</td><td>4 gece × min(1.500 ; 860 × 1,6 = 1.376)</td><td>5.504,00 TL</td></tr>
<tr><td>Yol gideri</td><td>belgeli tutar</td><td>2.400,00 TL</td></tr>
<tr><td><strong>Toplam geçici görev yolluğu</strong></td><td></td><td><strong>12.204,00 TL</strong></td></tr>
</tbody>
</table>
<p>Aynı görev 30 gün sürseydi ve otel gecelik 1.000 TL olsaydı: derece 5–15 bir personel için gündelik 850 × 30 = 25.500 TL; konaklama ilk 10 gece 10 × 1.000 = 10.000 TL (sınır 1.360 TL), sonraki 20 gece 20 × 425 = 8.500 TL (sınır 850 × %50) olmak üzere 18.500 TL olurdu.</p>

<h2>Özel sektörde harcırah ve vergi istisnası</h2>
<p>Harcırah Kanunu'na tabi olmayan işverenlerin çalışanlarına iş seyahati için ödediği gündeliğin bir kısmı gelir vergisinden istisnadır (GVK md. 24). Gerçek yol giderlerinin tamamı vergi dışıdır. Yemek ve yatma giderlerine karşılık ödenen gündelik ise <strong>aynı aylık seviyesindeki Devlet memuruna verilen gündeliği</strong> aşıyorsa aşan kısım ücret olarak vergilendirilir. Çalışanın brüt ücretinin hangi memur seviyesine denk geldiği Hazine ve Maliye Bakanlığının dönemsel katsayılarıyla bulunur. 1 Temmuz – 31 Aralık 2026 dönemi için uygulamada kullanılan basamaklar şöyledir: brüt aylık ücret 40.762,28 TL ve üzeri 900 TL; 40.478,69 – 40.762,27 TL 890 TL; 37.957,87 – 40.478,68 TL 880 TL; 33.546,43 – 37.957,86 TL 870 TL; 27.236,51 – 33.546,42 TL 860 TL; 27.236,50 TL ve altı 850 TL. 1 Ocak 2027'den itibaren basamaklar 2027 bütçe kanununun (H) cetveli ve Ocak 2027 memur katsayılarıyla yeniden belirlenir; bu tutarlar yalnız 2026'nın ikinci yarısındaki ödemeler içindir.</p>
<p>Örnek: brüt ücreti 45.000 TL olan çalışana 5 gün için günlük 1.200 TL gündelik ödenirse 900 × 5 = 4.500 TL istisnadır, kalan 300 × 5 = 1.500 TL o ayın ücretine eklenerek vergilendirilir.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Teftiş ve denetim elemanlarının gündeliği md. 33/b'ye göre birinci derece gündeliğinin 1,3, 1,1 ya da 0,9 katıdır ve konaklama sınırları farklıdır. Araç bu durumu hesaplamaz.</li>
<li>Görevlendirme yerinde kurumca ücretsiz konaklama sağlanırsa konaklama ödenmez. Kanunda yemek ve yatacak yerin bedelsiz sağlandığı bazı haller için gündelik indirimleri de öngörülmüştür; araç bu indirimleri hesaba katmaz.</li>
<li>Yurt dışı gündelikleri ayrı bir Cumhurbaşkanı Kararıyla ülke bazında belirlenir ve bu aracın kapsamı dışındadır.</li>
<li>Özel sektör basamakları her dönem katsayı değişikliğiyle yeniden belirlenir. Ödeme dönemine ait tabloyu Hazine ve Maliye Bakanlığı genelgesiyle karşılaştırın.</li>
</ul>

<p>Görev yolluğu dışındaki yemek ve yol yardımlarının istisnası için <a href="/araclar/yemek-ve-yol-istisnasi-hesaplama">yemek ve yol istisnası hesaplama</a> aracına bakabilirsiniz. Görevde kalınan otel faturasındaki konaklama vergisini ayrıştırmak için <a href="/araclar/konaklama-vergisi-hesaplama">konaklama vergisi hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak ve kaynaklar</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6245&amp;MevzuatTur=1&amp;MevzuatTertip=3">6245 sayılı Harcırah Kanunu</a> md. 3, 14, 33, 42 ve 43; 7567 sayılı 2026 Yılı Merkezi Yönetim Bütçe Kanunu ekli (H) cetveli ve dipnotları (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M1.htm">Resmî Gazete 31.12.2025, 33124 1. mükerrer</a>); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 24; Hazine ve Maliye Bakanlığı 02.07.2026 tarihli ve 27998389-010.06.02-4870801 sayılı Genelge (Sıra No: 5; 1.7.2026–31.12.2026 aylık katsayısı 1,575512). Özel sektör basamak tablosu bu katsayılarla yapılan uygulama hesabıdır (ikincil kaynak). Son kontrol tarihi: 23.11.2026.</p>
HTML,
    'faq' => [
        ['q' => '2026 yılında memur harcırahı günlük ne kadar?', 'a' => '2026 (H) cetveline göre yurt içi gündelik aylık/kadro derecesi 5–15 olanlar için 850 TL, 1–4 olanlar için 860 TL, ek göstergesi 3600–6400 arası için 870 TL, 6400–8000 arası için 880 TL, 8000 ve üzeri için 890 TL\'dir.'],
        ['q' => 'Otel parası ne kadar ödenir?', 'a' => 'Belgelenen konaklama ücreti, belge tutarını aşmamak üzere görevlendirmenin ilk 10 günü için gündeliğin 1,6 katına kadar ödenir. 11–90. günlerde sınır gündeliğin yarısı, 91–180. günlerde müstehak gündeliğin %40\'ıdır. 860 TL gündelikli bir memur için ilk 10 günde gecelik sınır 1.376 TL\'dir.'],
        ['q' => 'Görev 90 günü geçerse gündelik değişir mi?', 'a' => 'Evet. Aynı yerde aynı iş için ilk 90 gün tam gündelik, sonraki 90 gün gündeliğin üçte ikisi ödenir. 180 günden sonra o görev için gündelik verilmez.'],
        ['q' => 'Özel sektörde harcırah vergiye tabi mi?', 'a' => 'Gerçek yol giderleri vergi dışıdır. Gündeliğin, çalışanın brüt ücretine denk gelen memur gündeliğini aşan kısmı ücret sayılır ve vergilendirilir. 1.7.2026–31.12.2026 döneminde brüt ücreti 40.762,28 TL ve üzerinde olan çalışan için istisna sınırı günlük 900 TL\'dir. 2027 ödemelerinde basamaklar yeni bütçe kanunu ve Ocak 2027 katsayılarıyla değişir.'],
        ['q' => 'Yol gideri nasıl ödenir?', 'a' => 'Geçici görev yolluğunda yol gideri, kullanılan taşıtın bilet ya da faturayla belgelenen gerçek tutarı olarak ödenir. Özel sektörde de belgeli gerçek yol giderinin tamamı gelir vergisi dışındadır ve gündelikten ayrı tutulur.'],
    ],
    'settings' => [
        ['harcirah_gundelikler', '{"a1":925,"a2":900,"b1":890,"b2":880,"b3":870,"b4":860,"b5":850}', 'Harcırah: yurt içi gündelikler, (H) cetveli satırları (JSON; a1 TBMM Bşk./CB Yrd., a2 Bakan vb., b1 ek gös. 8000+, b2 6400–8000, b3 3600–6400, b4 derece 1–4, b5 derece 5–15)', 64],
        ['harcirah_konaklama_oranlari', '[[10,160],[90,50],[180,40]]', 'Harcırah: konaklama sınırı, gündeliğin yüzdesi (JSON [[son gün, %], …]; (H) cetveli dipnotu, md. 33/d; 90 gün sonrası müstehak gündelik)', 64],
        ['harcirah_ozel_donem', '1.7.2026–31.12.2026', 'Harcırah: özel sektör basamak tablosunun geçerli olduğu dönem (sonuç notunda gösterilir)', 64],
        ['harcirah_ozel_basamaklar', '[[40762.28,900],[40478.69,890],[37957.87,880],[33546.43,870],[27236.51,860],[0,850]]', 'Harcırah: özel sektör GV istisnası, brüt aylık ücret alt sınırı → istisna gündelik (JSON; HMB katsayılarıyla, dönemsel)', 64],
        ['harcirah_tam_gundelik_gun', '90', 'Harcırah: aynı yerde tam gündelik ödenen gün sayısı (md. 42)', 65],
        ['harcirah_azalan_gundelik_pay', '2', 'Harcırah: tam gündelik süresinden sonraki gündelik oranı — pay (md. 42: üçte iki)', 65],
        ['harcirah_azalan_gundelik_payda', '3', 'Harcırah: tam gündelik süresinden sonraki gündelik oranı — payda (md. 42: üçte iki)', 65],
    ],
];
