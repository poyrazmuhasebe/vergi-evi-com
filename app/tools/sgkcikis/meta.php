<?php
declare(strict_types=1);

return [
    'slug' => 'sgk-isten-cikis-kodlari',
    'name' => 'SGK İşten Çıkış Kodları',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'search',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'SGK\'ya verilen işten ayrılış bildirgesinde ayrılış nedeni iki haneli bir kodla gösterilir; her kodun kıdem tazminatı, ihbar tazminatı ve işsizlik ödeneğine genel etkisi farklıdır.',
    'content' => <<<'HTML'
<h2>İşten çıkış kodu nedir?</h2>
<p>İş sözleşmesi sona eren her sigortalı için işveren, ayrılış tarihinden itibaren 10 gün içinde SGK'ya <strong>Sigortalı İşten Ayrılış Bildirgesi</strong> verir (e-Bildirge üzerinden). Bildirgede ayrılışın nedeni iki haneli bir kodla gösterilir. Kod listesi SGK'nın 2013/11 sayılı Genelgesi ekindeki tabloya dayanır; 01.04.2021 tarihli 2021/9 sayılı Genelge ile eski 29 kodu ("işçinin ahlak ve iyi niyet kurallarına aykırı davranışı") kaldırılmış, yerine İş Kanunu'nun 25/II maddesinin her bendi için ayrı kod (42–50) getirilmiştir. Listede 06 ve 07 numaralı kod yoktur.</p>
<p>Kod en çok işsizlik ödeneği başvurusunda önem taşır: İŞKUR başvuruyu öncelikle bildirgedeki koda göre değerlendirir. Kıdem ve ihbar tazminatında ise belirleyici olan kod değil, iş sözleşmesinin gerçekte hangi nedenle ve nasıl sona erdiğidir.</p>

<h2>Araç nasıl kullanılır?</h2>
<ol>
<li><strong>Arama:</strong> Kod numarasını ("4" ya da "04"), ayrılış nedenini ("istifa", "askerlik", "devamsızlık", "maaş ödenmedi") ya da kanun maddesini ("25/II-a", "24/II") yazın. Türkçe karakter ve büyük-küçük harf farkı aranmaz.</li>
<li><strong>Hak türü:</strong> Kıdem tazminatı, ihbar tazminatı veya işsizlik ödeneği seçildiğinde, altındaki seçimle o hakkı doğuran ("Hak doğurur"), olaya göre değişen ("Duruma bağlı") ya da doğurmayan ("Hak doğurmaz") kodlar listelenir.</li>
<li>Her kodda kısa açıklama, yasal dayanak ve üç hakkın genel durumu gösterilir. JavaScript kapalıysa "Kodları listele" düğmesi aynı süzmeyi sunucuda yapar.</li>
</ol>

<h2>Hakların genel kuralları</h2>
<ul>
<li><strong>Kıdem tazminatı</strong> (1475 s.K. md. 14): Aynı işverende en az 1 yıl çalışmış işçiye; işverenin 25/II dışındaki fesihlerinde, işçinin haklı nedenle feshinde (İş Kanunu md. 24), askerlik, emeklilik, kadın işçinin evlenmesi ve ölüm hallerinde ödenir. Her tam yıl için 30 günlük giydirilmiş brüt ücret, tavanla sınırlıdır.</li>
<li><strong>İhbar tazminatı</strong> (4857 s.K. md. 17): Belirsiz süreli sözleşmeyi bildirim süresine uymadan fesheden taraf öder. Süreler kıdeme göre 2, 4, 6 ve 8 haftadır. Haklı nedenle fesihte ve belirli süreli sözleşmenin bitiminde ihbar tazminatı doğmaz.</li>
<li><strong>İşsizlik ödeneği</strong> (4447 s.K. md. 51): Sözleşmenin kanunda sayılan hallerden biriyle (işveren feshi, işçinin haklı feshi, süre bitimi, işyerinin kapanması veya devri, özelleştirme vb.) sona ermesi; son 3 yılda en az 600 gün prim, son 120 gün kesintisiz çalışma ve ayrılıştan sonra 30 gün içinde İŞKUR'a başvuru gerekir.</li>
</ul>

<h2>Örnek</h2>
<p>Üç yıl iki aydır çalışan bir işçinin sözleşmesi, işveren tarafından gerekçe gösterilmeden ve bildirim süresi verilmeden sona erdiriliyor. Doğru kod <strong>04</strong>'tür; aramaya "4" yazıldığında kodun kıdem tazminatı, ihbar tazminatı ve işsizlik ödeneği için "Var" olduğu görülür. İşçi 3 tam yıl için kıdem tazminatı, 3 yıldan fazla kıdemi olduğu için 8 haftalık ihbar tazminatı alır; prim şartlarını sağlıyorsa 30 gün içinde İŞKUR'a başvurarak işsizlik ödeneği de alabilir. Aynı işçi kendi isteğiyle ayrılsaydı kod <strong>03</strong> olur ve üç hakkın da genel kuralda doğmadığı görülürdü.</p>

<h2>Yanlış kod bildirilirse</h2>
<ul>
<li>İşveren hatalı kodu bildirgenin verilmesinden sonra e-Bildirge üzerinden ya da SGK'ya başvurarak düzeltebilir; düzeltme işsizlik ödeneği başvurusunu doğrudan etkiler.</li>
<li>İşçi, gerçekte işveren tarafından çıkarıldığı halde "istifa" (03) ya da 42–50 kodlarından biriyle bildirildiğini düşünüyorsa İŞKUR'a ve SGK'ya başvurabilir; kıdem ve ihbar alacakları için zorunlu arabuluculuk ve iş mahkemesi yolu açıktır. Mahkemede kod değil, ispatlanan fesih nedeni esas alınır.</li>
<li>42–50 kodları (25/II halleri) kıdem, ihbar ve işsizlik ödeneği haklarının hiçbirini doğurmaz; bu nedenle işveren bu kodları kullanırken olayı tutanak ve savunma ile belgelemelidir.</li>
<li>Hukuk yayınlarında yer alan karar metnine göre Danıştay 10. Dairesi 14.10.2024 tarihli, E. 2020/2598, K. 2024/3991 sayılı kararıyla Sosyal Sigorta İşlemleri Yönetmeliği ekindeki ayrılış bildirgesinde 29 kodunu ve açıklamasını iptal etmiştir (karar Danıştay'ın resmî yayınından ayrıca doğrulanamamıştır). Basına yansıyan bilgilere göre bu karar sonrasında, 2026 başından itibaren işverenlerin gördüğü hizmet dökümü belgesinde önceki işyerlerindeki çıkış kodu ve açıklaması gösterilmemektedir; çalışan kendi kodunu e-Devlet'ten görmeye devam eder. Bu konuda SGK'nın yayımlanmış bir duyurusuna ulaşılamamıştır. Kod listesi ve ayrılış bildirgesinde doğru kodu bildirme yükümlülüğü değişmemiştir.</li>
</ul>
<p>"Duruma bağlı" gösterilen kodlarda (ör. 21 statü değişikliği, 22 diğer nedenler, 26 disiplin kurulu kararı, KHK kodları) sonuç olayın ayrıntısına göre değişir; bu kodlarda tablo genel bir yön gösterir, somut durum için sözleşme, toplu sözleşme ve ilgili düzenleme birlikte incelenmelidir.</p>

<p>Kodun kıdem tazminatı hakkı verdiği durumlarda tutarı <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı hesaplama</a> aracıyla bulabilirsiniz.</p>
<h2>Yasal dayanak ve kaynak</h2>
<p>SGK 2013/11 sayılı Genelge (İşten Ayrılış Nedenleri tablosu) ve 2021/9 sayılı Genelge (01.04.2021); <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=1475&amp;MevzuatTur=1&amp;MevzuatTertip=5">1475 sayılı İş Kanunu</a> md. 14; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 15, 17, 24, 25, 29; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4447&amp;MevzuatTur=1&amp;MevzuatTertip=5">4447 sayılı İşsizlik Sigortası Kanunu</a> md. 51; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 9. Son kontrol tarihi: 01.12.2026.</p>
HTML,
    'faq' => [
        ['q' => 'İstifa eden işçinin çıkış kodu nedir?', 'a' => 'Haklı bir neden göstermeden kendi isteğiyle ayrılan işçi için kod 03\'tür. Bu kodla kıdem tazminatı, ihbar tazminatı ve işsizlik ödeneği genel kuralda doğmaz. Ayrılış ücretin ödenmemesi gibi haklı bir nedene dayanıyorsa 25 kodu kullanılır.'],
        ['q' => 'İşsizlik maaşı alınabilen çıkış kodları hangileri?', 'a' => 'Genel kuralda 04, 05, 15, 17, 18, 23, 24, 25, 27, 28, 31, 32 ve 34 kodları işsizlik ödeneği hakkı doğurur. Ayrıca son 3 yılda 600 gün prim, son 120 gün kesintisiz çalışma ve 30 gün içinde İŞKUR\'a başvuru şartları aranır.'],
        ['q' => '29 kodu neden kaldırıldı?', 'a' => '29 kodu, İş Kanunu md. 25/II\'deki tüm halleri tek kodda topluyordu. 2021/9 sayılı SGK Genelgesi ile 01.04.2021\'den itibaren kaldırıldı ve her bent için ayrı kod (42–50) getirildi; böylece fesih nedeni bildirgede açıkça görülür.'],
        ['q' => 'Askerlik nedeniyle ayrılan işçi kıdem tazminatı alır mı?', 'a' => 'Evet. Muvazzaf askerlik nedeniyle ayrılan ve en az 1 yıl çalışmış işçi kıdem tazminatı alır (kod 12). İşçi kendisi ayrıldığı için ihbar tazminatı doğmaz; askerlik işsizlik ödeneği doğuran haller arasında sayılmaz.'],
        ['q' => 'Çıkış kodu yanlış bildirilirse ne yapılır?', 'a' => 'İşveren bildirgeyi SGK üzerinden düzeltebilir. İşçi, gerçek ayrılış nedenini gösteren belgelerle İŞKUR ve SGK\'ya başvurabilir; tazminat alacakları için arabulucuya ve iş mahkemesine gidebilir. Mahkeme kodu değil, gerçek fesih nedenini esas alır.'],
    ],
];
