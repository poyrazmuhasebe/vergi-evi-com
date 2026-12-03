<?php
declare(strict_types=1);

return [
    'slug' => 'gun-hesaplama',
    'name' => 'Tarih ve Gün Farkı Hesaplama',
    'menu_label' => 'Gün Farkı',
    'short_desc' => 'İki tarih arasındaki gün, hafta, ay ve yıl farkını bulun; bir tarihe gün, hafta, ay veya yıl ekleyip çıkarın.',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'calendar',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'İki tarih seçerek aradaki takvim günü sayısını, hafta ve ay karşılığını ve yıl-ay-gün dökümünü görün; ya da bir tarihe belirli sayıda gün, hafta, ay veya yıl ekleyerek vade ve süre sonunu bulun.',
    'content' => <<<'HTML'
<h2>İki tarih arasındaki gün nasıl hesaplanır?</h2>
<p>Gün farkı, bitiş tarihinden başlangıç tarihinin çıkarılmasıyla bulunur. Bu yöntemde başlangıç günü sayılmaz, bitiş günü sayılır; 1 Mart ile 2 Mart arası 1 gündür. Faiz, vade farkı ve gecikme hesaplarında kullanılan gün sayısı genellikle budur. Bazı sürelerde ise iki uç günün de sayılması gerekir: bir izin veya görevlendirme 1 Mart'ta başlayıp 2 Mart'ta bitiyorsa kişi 2 gün izin kullanmış olur. Araçtaki "başlangıç ve bitiş günü dahil" seçeneği bu durumda sonuca 1 gün ekler.</p>
<p>Araç takvim günü sayar; hafta sonları ve resmî tatiller düşülmez. Yalnız çalışılan günlerin sayısı gerekiyorsa <a href="/araclar/is-gunu-hesaplama">İş Günü Hesaplama</a> aracını kullanın.</p>

<h2>Ay ve yıl dökümü nasıl yapılır?</h2>
<p>Aylar 28 ile 31 gün arasında değiştiği için gün sayısını 30'a bölmek kesin sonuç vermez. Araç, başlangıç tarihine tam aylar ekleyerek bitişi geçmeyen en büyük ay sayısını bulur, kalan günleri ayrıca gösterir. 12 tam ay 1 yıl sayılır. Örneğin 15 Ocak'tan 20 Mart'a 2 ay 5 gün vardır; bu dökümde şubatın 28 gün çekmesi sonucu değiştirmez.</p>
<p>Ay eklemede gün numarası korunur. Hedef ayda o gün yoksa ayın son günü alınır: 31 Ocak 2026'ya 1 ay eklenirse sonuç 28 Şubat 2026, 29 Şubat 2024'e 1 yıl eklenirse sonuç 28 Şubat 2025 olur. Bu kural, sözleşme ve vade hesaplarında yaygın olarak kullanılan "ayın karşılık gelen günü" yaklaşımıdır.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Sonuç</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Gün farkı</td><td><code>Bitiş − Başlangıç</code> (uç günler dahilse <code>+ 1</code>)</td></tr>
<tr><td>Hafta ve gün</td><td><code>Gün ÷ 7</code>; tam kısım hafta, kalan gün</td></tr>
<tr><td>Ay ve gün</td><td>Başlangıca eklendiğinde bitişi geçmeyen en büyük tam ay sayısı ve kalan gün</td></tr>
<tr><td>Yıl, ay ve gün</td><td>Tam ay sayısının 12'ye bölümü yıl, kalanı ay; artı kalan gün</td></tr>
</tbody>
</table>

<h2>Örnek hesaplama</h2>
<p><strong>İki tarih arası:</strong> 15.03.2026 (Pazar) ile 23.11.2026 (Pazartesi) arasında <strong>253 gün</strong> vardır. Bu süre 36 hafta 1 gün, 8 ay 8 gün eder: 15 Mart'a 8 ay eklenince 15 Kasım bulunur, 15 Kasım'dan 23 Kasım'a 8 gün kalır. Başlangıç ve bitiş günü dahil sayılırsa sonuç 254 gün, yani 36 hafta 2 gün ve 8 ay 9 gün olur.</p>
<p><strong>Tarihe gün ekleme:</strong> 23.11.2026 tarihine 90 gün eklendiğinde sonuç <strong>21.02.2027 Pazar</strong> olur. Kasım'da 7, aralıkta 31, ocakta 31 ve şubatta 21 gün sayılır (7 + 31 + 31 + 21 = 90). Sonuç hafta sonuna denk geldiği için, son günü tatile rastlayan yasal sürelerde ilk iş gününe uzama kuralının ayrıca kontrol edilmesi gerekir.</p>
<p><strong>Tarihe ay ekleme:</strong> 31.01.2026'ya 1 ay eklenirse sonuç 28.02.2026'dır; aradaki takvim farkı 28 gündür.</p>
<p><strong>Tam yıl:</strong> 01.01.2026 ile 31.12.2026 arası, uç günler dahil sayıldığında 365 gün ve tam 1 yıldır.</p>

<h2>Nerelerde kullanılır?</h2>
<ul>
<li>Faiz, vade farkı ve gecikme hesaplarında gün sayısının bulunması (bu hesaplarda başlangıç günü genellikle sayılmaz).</li>
<li>Kira, abonelik ve hizmet sözleşmelerinde bitiş tarihinin ve kalan sürenin tespiti.</li>
<li>Deneme süresi, ihbar süresi veya yıllık izin gibi gün ve hafta ile ifade edilen sürelerin takvim karşılığı.</li>
<li>Çek, senet ve fatura vadesinin belirlenmesi; vadeye kalan gün sayısının izlenmesi.</li>
</ul>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Kanunlardaki sürelerin hesabında başlangıç günü kural olarak sayılmaz; son gün resmî tatile denk gelirse süre çoğu zaman tatili izleyen ilk iş gününe uzar (ör. Vergi Usul Kanunu md. 18, Hukuk Muhakemeleri Kanunu md. 93). Hangi kuralın uygulanacağı ilgili mevzuata göre değişir.</li>
<li>Ay ile belirlenen sürelerde sonuç, başlangıç gününe karşılık gelen gündür; o gün yoksa ayın son günüdür. Ayı 30 gün sayan hesaplar (ör. bazı ticari vade uygulamaları) farklı sonuç verebilir.</li>
<li>Araç 1900–2200 yılları arasındaki tarihleri ve Gregoryen takvimi kullanır; saat ve saat dilimi farkı hesaba katılmaz.</li>
<li>Gün sayısını bir faiz veya vade farkı hesabında kullanacaksanız <a href="/araclar/faiz-hesaplama">faiz hesaplama</a> ve <a href="/araclar/vade-farki-hesaplama">vade farkı hesaplama</a> araçları tarihlerden gün sayısını kendisi bulur.</li>
</ul>

<p>Faturaya itiraz için sürenin son gününü <a href="/araclar/fatura-iptal-suresi">fatura itiraz süresi</a> aracıyla bulabilirsiniz.</p>
<h2>Dayanak</h2>
<p>Gün ve ay hesabı takvim aritmetiğinin genel kurallarına dayanır; yasal bir parametre kullanılmaz. Sürelerin başlangıç ve bitişine ilişkin özel kurallar için 213 sayılı Vergi Usul Kanunu md. 18, 6100 sayılı Hukuk Muhakemeleri Kanunu md. 92–93 ve 6098 sayılı Türk Borçlar Kanunu md. 92–93 hükümlerine bakılabilir.</p>
HTML,
    'faq' => [
        ['q' => 'İki tarih arasındaki gün sayısına başlangıç günü dahil mi?', 'a' => 'Standart hesapta başlangıç günü sayılmaz, bitiş günü sayılır; 1 Mart ile 2 Mart arası 1 gündür. İzin veya görev süresi gibi iki uç günün de sayıldığı durumlarda "başlangıç ve bitiş günü dahil" seçeneğini işaretleyin; sonuç 1 gün artar.'],
        ['q' => '15 Mart 2026 ile 23 Kasım 2026 arası kaç gün?', 'a' => '253 gündür; bu 36 hafta 1 gün veya 8 ay 8 gün eder. Uç günler dahil sayılırsa 254 gün olur.'],
        ['q' => '31 Ocak\'a 1 ay eklenince hangi tarih çıkar?', 'a' => 'Şubatta 31. gün olmadığı için ayın son günü alınır: 2026 için 28 Şubat, artık yıllarda 29 Şubat. Araç bu durumda sonucun ayın son gününe çekildiğini ayrıca belirtir.'],
        ['q' => 'Hafta sonları ve resmî tatiller düşülüyor mu?', 'a' => 'Hayır, bu araç takvim günü sayar. Hafta sonu ve resmî tatiller düşülmüş iş günü sayısı için İş Günü Hesaplama aracını kullanın.'],
        ['q' => 'Bir tarihten geriye doğru gün sayılabilir mi?', 'a' => 'Evet. "Tarihe ekle / çıkar" seçeneğinde işlemi "Çıkar" yapıp gün, hafta, ay veya yıl girin. Örneğin 23.11.2026\'dan 90 gün geriye gidildiğinde 25.08.2026 bulunur.'],
    ],
];
