<?php
declare(strict_types=1);

return [
    'slug' => 'saatlik-ucret-hesaplama',
    'name' => 'Saatlik ve Günlük Ücret Hesaplama',
    'menu_label' => 'Saatlik Ücret',
    'short_desc' => 'Aylık brüt ya da net maaşı 225 saate bölerek saatlik, günlük ve haftalık ücreti bulur; saat ücretinden aylığa da çevirir.',
    'category' => 'bordro-sgk-tazminat',
    'icon' => 'clock',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Aylık ücret hafta tatili dahil bütün ayı karşıladığı için saatlik ücret, aylığın ayda düşen normal çalışma saatlerine bölünmesiyle bulunur; brüt girişte kesintilerden sonraki net saatlik ücret de görünür.',
    'content' => <<<'HTML'
<h2>Saatlik ücret nasıl hesaplanır?</h2>
<p>Aylık ücret, hafta tatili dahil ayın 30 gününü karşılar (4857 sayılı İş Kanunu md. 46, 49). Haftalık en çok 45 saatlik normal çalışma (md. 63) haftanın 6 iş gününe bölündüğünde günlük çalışma 7,5 saat olur. Bu yüzden aylık ücret <strong>30 × 7,5 = 225</strong> saate bölünür.</p>
<p>225 sayısı kanunda yazmaz; Yargıtay 9. Hukuk Dairesi kararlarında aylık ücretin 225'e, günlük ücretin 7,5'e bölünmesi yerleşik uygulamadır. Saat ücretiyle çalışan işçinin hafta tatili ücreti de saat ücretinin 7,5 katıdır (md. 49/3).</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Sonuç</th><th>Formül</th></tr></thead>
<tbody>
<tr><td>Günlük ücret</td><td>Aylık ücret ÷ 30</td></tr>
<tr><td>Saatlik ücret</td><td>Aylık ücret ÷ 225 (haftalık 45 saat)</td></tr>
<tr><td>Haftalık ücret</td><td>Günlük ücret × 7</td></tr>
<tr><td>Aylık bölen (farklı haftalık süre)</td><td>225 × haftalık saat ÷ 45 (37,5 saatte 187,5; 30 saatte 150)</td></tr>
<tr><td>Saat ücretinden aylık</td><td>Saatlik ücret × aylık bölen</td></tr>
</tbody>
</table>
<p>Ara bölmeler yuvarlanmaz; sonuçlar kuruşa yuvarlanır.</p>

<h2>Örnek hesaplamalar</h2>
<p><strong>Asgari ücret (2026):</strong> 33.030 TL brüt ücretin günlük karşılığı 33.030 ÷ 30 = <strong>1.101,00 TL</strong>, saatlik karşılığı 33.030 ÷ 225 = <strong>146,80 TL</strong>'dir. Net asgari ücret 28.075,50 TL'nin saatlik karşılığı 124,78 TL'dir.</p>
<p>Asgari ücretin 2027 karşılığı günlük 42.966 ÷ 30 = 1.432,20 TL, saatlik 42.966 ÷ 225 = 190,96 TL'dir ({{yeniyil:kayit-asgari-ucret-2027}}). Net 36.521,10 TL'den bulunan saatlik tutar 162,32 TL eder.</p>
<p><strong>Brüt 45.000 TL:</strong> Günlük 1.500,00 TL, saatlik 200,00 TL, haftalık 10.500,00 TL. Ocak ayında kesintiler sonrası net ücret 36.632,98 TL olduğundan net saatlik ücret 36.632,98 ÷ 225 = <strong>162,81 TL</strong> olur.</p>
<p><strong>Yer altı maden işçisi:</strong> Haftalık süre 37,5 saat, günlük 6,25 saattir; bölen 6,25 × 30 = 187,5. Brüt 60.000 TL ücretin saatlik karşılığı 320,00 TL, günlük karşılığı 2.000,00 TL'dir.</p>
<p><strong>Ters yön:</strong> Saat ücreti 250 TL olan tam süreli işçinin aylık karşılığı 250 × 225 = 56.250,00 TL'dir.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li><strong>Ayı 4 haftaya bölmek:</strong> aylık ücret 4 × 45 = 180 saate bölünürse saatlik ücret olduğundan yüksek çıkar; aylık ücret hafta tatillerini de karşılar.</li>
<li><strong>Net saatlik ücreti sabit sanmak:</strong> gelir vergisi kümülatif matrahla ilerlediği için net ücret ve net saatlik ücret yıl içinde aydan aya değişir. Araç Ocak ayı netini ve yıllık ortalamayı ayrı gösterir.</li>
<li><strong>Fazla çalışmayı haftalık süreye eklemek:</strong> haftalık 45 saati aşan süre fazla çalışmadır ve %50 zamlı ödenir; bunun için <a href="/araclar/fazla-mesai-hesaplama">fazla mesai hesaplama</a> aracını kullanın.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 46 (hafta tatili ücreti), 49 (ücretin ödenmesi; saat ücretlide tatil ücreti saat ücretinin 7,5 katı) ve 63 (haftalık en çok 45 saat; yer altı maden işlerinde 37,5 saat); Yargıtay 9. HD 2025/3595 E., 2025/4600 K. Net saatlik ücretteki kesintiler 2026 asgari ücretiyle (Asgari Ücret Tespit Komisyonu Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251226.htm">Resmî Gazete 26.12.2025, sayı 33119</a>; 2027 için <a href="https://www.resmigazete.gov.tr/eskiler/2026/12/20261225-6-1.pdf">Resmî Gazete 25.12.2026, sayı 33471</a>)) ve 2026 gelir vergisi tarifesiyle (332 Seri No.lu Gelir Vergisi Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, sayı 33124, 5. mükerrer</a>)) hesaplanır. Sözleşme ya da toplu iş sözleşmesi farklı bir bölen öngörebilir. Kısmi süreli çalışmada bölen haftalık süreye göre orantılanır; SGK prim günü toplam saatin 7,5'e bölünmesiyle bulunur.</p>
<p>Brütten nete ayrıntılı bordro için <a href="/araclar/maas-hesaplama">maaş hesaplama</a>, netten brüte için <a href="/araclar/netten-brute-maas-hesaplama">netten brüte maaş hesaplama</a>, asgari ücret tutarları için <a href="/araclar/asgari-ucret-hesaplama">asgari ücret hesaplama</a>, bayram çalışması için <a href="/araclar/resmi-tatil-mesaisi-hesaplama">resmî tatil mesaisi hesaplama</a>, zammın enflasyon karşısındaki reel değişimi için <a href="/araclar/enflasyon-hesaplama">enflasyon hesaplama</a> araçlarına bakabilirsiniz.</p>
<p>Hesaplama bilgilendirme amaçlıdır.</p>
HTML,
    'faq' => [
        ['q' => 'Saatlik ücret neden 225\'e bölünerek hesaplanır?', 'a' => 'Haftalık 45 saatlik çalışma 6 iş gününe bölünür ve günlük 7,5 saat bulunur. Aylık ücret hafta tatilleri dahil 30 günü karşıladığından 30 × 7,5 = 225 saat esas alınır. Yargıtay da aylık ücreti 225\'e bölerek saat ücretini hesaplar.'],
        ['q' => '2026 asgari ücretin saatlik karşılığı ne kadar?', 'a' => 'Brüt asgari ücret 33.030 TL olduğundan saatlik brüt ücret 146,80 TL, günlük brüt ücret 1.101,00 TL\'dir. Net asgari ücret 28.075,50 TL\'nin saatlik karşılığı 124,78 TL\'dir. 2027\'de saatlik tutar brüt 190,96 TL, net 162,32 TL\'dir.'],
        ['q' => 'Günlük ücret nasıl hesaplanır?', 'a' => 'Aylık ücret 30\'a bölünür. Ay 28, 29 ya da 31 gün çekse de aylık ücretli işçide hesap 30 gün üzerinden yapılır.'],
        ['q' => 'Net maaştan saatlik ücret nasıl bulunur?', 'a' => 'Net aylık ücret 225\'e bölünür. Ücret türü olarak "Net" seçildiğinde araç ayrıca Ocak ayında bu nete karşılık gelen brüt ücretin saatlik karşılığını da gösterir.'],
        ['q' => 'Haftalık 37,5 saat çalışanın saatlik ücreti nasıl hesaplanır?', 'a' => 'Günlük çalışma 37,5 ÷ 6 = 6,25 saat, aylık bölen 6,25 × 30 = 187,5 saattir. Aylık ücret 187,5\'e bölünür; Yargıtay yer altı maden işçileri için bu yöntemi uygular.'],
        ['q' => 'Kısmi süreli çalışanın saatlik ücreti nasıl bulunur?', 'a' => 'Bölen haftalık süreye göre orantılanır: haftada 30 saat çalışan için 30 ÷ 6 × 30 = 150 saat. Aylık ücret 150\'ye bölünerek saatlik ücret bulunur.'],
        ['q' => 'Haftalık ücret nasıl hesaplanır?', 'a' => 'Günlük ücret 7 ile çarpılır; hafta tatili de ücretli olduğu için 6 değil 7 gün esas alınır. Brüt 45.000 TL aylık ücretin haftalık karşılığı 10.500 TL\'dir.'],
        ['q' => 'Net saatlik ücret neden yıl içinde değişiyor?', 'a' => 'Gelir vergisi yıl başından itibaren biriken matraha göre artan oranlı hesaplanır. Matrah üst dilime geçtikçe kesilen vergi artar ve net ücret düşer; bu yüzden araç Ocak ayı ile yıllık ortalama net saatlik ücreti ayrı gösterir.'],
    ],
];
