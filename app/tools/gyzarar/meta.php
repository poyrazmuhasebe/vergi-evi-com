<?php
declare(strict_types=1);

return [
    'slug' => 'gecmis-yil-zarari-mahsubu',
    'name' => 'Geçmiş Yıl Zararı Mahsubu Hesaplama',
    'category' => 'donem-sonu-ve-degerleme',
    'icon' => 'layers',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Beyan edilen zarar, geçmiş yıl zararı olarak izleyen beş yılın kazancından indirilebilir; mahsup en eski yıldan başlar, süresinde kullanılamayan zarar kaybolur.',
    'content' => <<<'HTML'
<h2>Geçmiş yıl zararı nasıl mahsup edilir?</h2>
<p>Kurumlar vergisi mükellefleri, bir hesap döneminde oluşan beyan edilmiş zararı izleyen beş hesap döneminin kazancından indirebilir (5520 sayılı Kurumlar Vergisi Kanunu md. 9/1-a). Gelir vergisinde ticari, zirai ve serbest meslek kazancı zararları için de aynı beş yıllık süre geçerlidir (193 sayılı Gelir Vergisi Kanunu md. 88). Süre içinde kullanılamayan zarar kaybolur; beş yıldan fazla nakledilemez.</p>
<p>Uygulamada iki kural belirleyicidir:</p>
<ul>
<li><strong>Süre:</strong> Y yılının zararı en geç Y + 5 yılının kazancından mahsup edilebilir. 2021 zararının son mahsup yılı 2026'dır; 2020 zararının süresi 2025 sonunda dolmuştur.</li>
<li><strong>Sıra:</strong> Birden fazla yılın zararı varsa önce en eski yılın zararı mahsup edilir. Bu, süresi önce dolacak zararın kaybolmasını önler ve beyanname eki zarar tablosunun da düzenleniş biçimidir.</li>
</ul>
<p>Mahsup, cari dönem kazancıyla sınırlıdır: kazanç zararların toplamından azsa kalan zarar, süresi dolmadıysa sonraki yıla devreder. Cari dönem de zararla kapanmışsa o yıl mahsup yapılmaz ve dönem zararı listeye eklenerek beş yıllık süresi işlemeye başlar.</p>

<h2>Formül</h2>
<ul>
<li>Açık zarar = Zarar − önceki yıllarda mahsup edilen</li>
<li>Bu yıl mahsup = min(açık zarar, kalan kazanç) (zarar yılı + 5 ≥ cari yıl ise; en eski yıldan başlayarak)</li>
<li>Devreden = açık zarar − bu yıl mahsup (zarar yılı + 5 &gt; cari yıl ise); son mahsup yılı cari yıl olan satırın kalanı yıl sonunda süresi dolan zarardır</li>
<li>Mahsup sonrası kazanç = cari dönem kazancı − bu yıl mahsup edilen zararların toplamı</li>
</ul>
<p>Kurumlarda "cari dönem kazancı" olarak, ticari bilanço kârına KKEG eklendikten ve zarar olsa dahi indirilecek istisnalar (ör. iştirak kazançları) düşüldükten sonraki tutar girilir. Kazanç şartlı indirimler (Ar-Ge, bağış, yatırım indirimi gibi) beyannamede geçmiş yıl zararından sonra düşüldüğü için bu tutara dahil edilmez.</p>

<h2>Örnek hesaplama</h2>
<p>2026 hesap döneminde zarar mahsubundan önceki kazancı 3.000.000 TL olan bir şirketin zarar kayıtları şöyledir: 2020 yılı 500.000 TL (hiç kullanılmamış), 2021 yılı 1.200.000 TL (400.000 TL'si 2024'te mahsup edilmiş), 2023 yılı 1.500.000 TL ve 2025 yılı 1.000.000 TL.</p>
<table>
<thead><tr><th>Zarar yılı</th><th>Açık zarar</th><th>Bu yıl mahsup</th><th>Süresi dolan</th><th>Devreden</th></tr></thead>
<tbody>
<tr><td>2020 (son yıl 2025)</td><td>500.000,00</td><td>0,00</td><td>500.000,00</td><td>0,00</td></tr>
<tr><td>2021 (son yıl 2026)</td><td>800.000,00</td><td>800.000,00</td><td>0,00</td><td>0,00</td></tr>
<tr><td>2023 (son yıl 2028)</td><td>1.500.000,00</td><td>1.500.000,00</td><td>0,00</td><td>0,00</td></tr>
<tr><td>2025 (son yıl 2030)</td><td>1.000.000,00</td><td>700.000,00</td><td>0,00</td><td>300.000,00</td></tr>
<tr><td><strong>Toplam</strong></td><td><strong>3.800.000,00</strong></td><td><strong>3.000.000,00</strong></td><td><strong>500.000,00</strong></td><td><strong>300.000,00</strong></td></tr>
</tbody>
</table>
<p>2020 zararının beş yıllık süresi 2025 sonunda dolduğu için 2026 kazancından indirilemez. Kazanç önce 2021 zararının kalan 800.000 TL'sine, sonra 2023 zararına, en son 2025 zararına ayrılır. Mahsup sonrası kazanç sıfırdır; 2025 zararının 300.000 TL'si 2030'a kadar devreder. Aynı şirket 2021 zararını bu yıl kullanmasaydı 800.000 TL'lik kısım 2026 sonunda kaybolurdu.</p>

<h2>Devir, bölünme ve yurt dışı zararlar</h2>
<ul>
<li><strong>Devir ve tam bölünme:</strong> Devralınan veya bölünen kurumun zararları, devralan kurumca yalnızca kanunda sayılan şartlarla indirilebilir (KVK md. 9/1-a): devralınan kurumun son beş yıla ait kurumlar vergisi beyannamelerinin kanuni süresinde verilmiş olması, devralınan kurumun faaliyetinin devir tarihinden itibaren en az beş yıl sürdürülmesi ve indirilecek zararın devralınan kurumun devir tarihindeki öz sermaye tutarını aşmaması. Tam bölünmede bölünen kurumun zararı, devralan kuruma geçen varlıkların bölünen kurumun öz sermayesine oranıyla sınırlı olarak indirilebilir. Zararın süresi, ilk doğduğu yıldan itibaren işlemeye devam eder.</li>
<li><strong>Yurt dışı faaliyet zararları:</strong> Yurt dışı şube ve faaliyet zararlarının indirilebilmesi için zararın ilgili ülke mevzuatına göre denetim raporuyla belgelenmesi gerekir; kazancı Türkiye'de istisna olan faaliyetlerin zararları mahsup edilemez (KVK md. 9/1-b).</li>
</ul>
<p>Bu araç kısıtları hesaplamaz; devralınan zararları ayrı satırda, kendi yılıyla ve kısıt sonrası tutarıyla girin.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Yalnızca beyan edilmiş zarar mahsup edilir. İnceleme sonucunda azaltılan zarar varsa düzeltilmiş tutarı girin.</li>
<li>Geçici vergi dönemlerinde de geçmiş yıl zararı mahsup edilebilir; dönem kazancı yetmezse kalan zarar yıllık beyannamede kullanılır.</li>
<li>Asgari kurumlar vergisinde mahsup edilen zararın asgari matrahtan düşülüp düşülmeyeceği ayrı bir konudur; asgari kurumlar vergisi aracında iki yöntem de seçilebilir.</li>
<li>Gelir vergisinde, ticari kazanç zararı önce aynı yılın diğer beyan edilen gelirlerinden indirilir; kalan zarar izleyen yıllara devreder (GVK md. 88).</li>
</ul>

<p>Kurumlar vergisi mükellefleri mahsuptan sonra bulunan vergiyi <a href="/araclar/asgari-kurumlar-vergisi-hesaplama">asgari kurumlar vergisi hesaplama</a> aracıyla asgari vergiyle karşılaştırabilir.</p>
<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5520&amp;MevzuatTur=1&amp;MevzuatTertip=5">5520 sayılı Kurumlar Vergisi Kanunu</a> md. 9 (zarar mahsubu), md. 19–20 (devir ve bölünme).</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 88.</li>
<li>Kurumlar Vergisi Genel Tebliği (Seri No: 1), zarar mahsubuna ilişkin bölüm.</li>
</ul>
<p>Son kontrol tarihi 24.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Geçmiş yıl zararı kaç yıl mahsup edilebilir?', 'a' => 'Beş yıl. Bir yılın zararı izleyen beş hesap döneminin kazancından indirilebilir; 2021 zararının son mahsup yılı 2026\'dır. Süresi içinde kullanılamayan kısım kaybolur (KVK md. 9/1-a, GVK md. 88).'],
        ['q' => 'Birden fazla yılın zararı varsa hangisi önce mahsup edilir?', 'a' => 'En eski yılın zararı önce mahsup edilir. Böylece süresi önce dolacak zarar kullanılır, daha yeni zararlar sonraki yıllara devreder.'],
        ['q' => 'Kazanç zararlardan azsa ne olur?', 'a' => 'Mahsup kazançla sınırlıdır; mahsup sonrası kazanç sıfır olur. Kalan zarar, beş yıllık süresi dolmadıysa sonraki yıllara devreder; son mahsup yılı cari yıl olan zararın kalanı ise yıl sonunda kaybolur.'],
        ['q' => 'Devralınan şirketin zararı mahsup edilebilir mi?', 'a' => 'Evet, KVK md. 9/1-a\'daki şartlarla: devralınan kurumun son beş yılın beyannamelerini süresinde vermiş olması, faaliyetinin devirden sonra en az beş yıl sürdürülmesi ve zararın devralınan kurumun devir tarihindeki öz sermayesini aşmaması gerekir.'],
        ['q' => 'Geçici vergide geçmiş yıl zararı düşülür mü?', 'a' => 'Evet. Geçici vergi matrahının hesabında da geçmiş yıl zararları beş yıllık süre içinde mahsup edilebilir; dönem içinde kullanılamayan kısım yıllık beyannamede dikkate alınır.'],
    ],
    // Zarar mahsup süresi (yasal; formül param.gecmis_yil_zarari_suresi ile okur).
    'settings' => [
        ['gecmis_yil_zarari_suresi', '5', 'Geçmiş yıl zararlarının mahsup edilebileceği süre (yıl, KVK md. 9/1-a, GVK md. 88)', 60],
    ],
];
