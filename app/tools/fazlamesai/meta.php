<?php
declare(strict_types=1);

return [
    'slug' => 'fazla-mesai-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Yasal haftalık süreyi aşan her saat için normal saat ücretinin %50 fazlası, sözleşmedeki daha kısa haftayı aşıp yasal sınırı geçmeyen saatler için %25 fazlası ödenir; saat ücreti aylık brüt ücretten çıkar.',
    'content' => <<<'HTML'
<h2>Fazla mesai nasıl hesaplanır?</h2>
<p>4857 sayılı İş Kanunu'na göre haftalık çalışma süresi en çok 45 saattir. Bu sürenin üstü <strong>fazla çalışma</strong>dır; her saatine normal saat ücretinin <strong>%50</strong> fazlası ödenir. Sözleşmede haftalık süre 45 saatin altında belirlenmişse (örneğin 40 saat), sözleşme süresini aşan ama 45 saati geçmeyen çalışmalar <strong>fazla sürelerle çalışma</strong>dır ve saat ücretinin <strong>%25</strong> fazlasıyla ödenir.</p>
<ol>
<li><strong>Saatlik ücret:</strong> aylık brüt ücret 225 saate bölünür. 225, ayın 30 gün ve günlük ortalama 7,5 saat (haftalık 45 saat / 6 gün) kabul edilmesinden gelir.</li>
<li><strong>Zamlı saat ücreti:</strong> fazla çalışmada saatlik × 1,50; fazla sürelerle çalışmada saatlik × 1,25.</li>
<li><strong>Brüt fazla mesai:</strong> zamlı saat ücreti × saat sayısı.</li>
<li><strong>Kesintiler:</strong> fazla mesai ücreti ücretin parçasıdır; SGK (%14) ve işsizlik (%1) primine, gelir vergisine ve damga vergisine tabidir.</li>
</ol>

<h2>Formül</h2>
<p><code>Fazla çalışma ücreti = Aylık brüt / 225 × 1,5 × saat</code></p>
<p><code>Fazla sürelerle çalışma ücreti = Aylık brüt / 225 × 1,25 × saat</code></p>
<p>Gelir vergisi, fazla mesai ödenen aydaki kümülatif matraha göre bulunur: <code>tarife(K + FM matrahı) − tarife(K)</code>. K, aynı ayın maaşı dâhil yıl başından beri biriken matrahtır. Asgari ücret istisnası maaşta kullanıldığı için fazla mesaiye ayrıca uygulanmaz. SGK primi, maaş ve fazla mesai toplamının SGK tavanını (2026'da 297.270 TL, 2027'de 386.694 TL) aşmayan kısmından kesilir.</p>

<h2>Örnek hesaplama</h2>
<p>Aylık brüt ücreti 45.000 TL olan bir çalışan Ocak ayında 10 saat fazla çalışma ve 4 saat fazla sürelerle çalışma yapmıştır.</p>
<table>
<tr><th>Kalem</th><th>Tutar (TL)</th></tr>
<tr><td>Saatlik ücret (45.000 / 225)</td><td>200,00</td></tr>
<tr><td>Fazla çalışma (200 × 1,5 × 10)</td><td>3.000,00</td></tr>
<tr><td>Fazla sürelerle çalışma (200 × 1,25 × 4)</td><td>1.000,00</td></tr>
<tr><td><strong>Toplam brüt</strong></td><td><strong>4.000,00</strong></td></tr>
<tr><td>SGK işçi payı (%14)</td><td>560,00</td></tr>
<tr><td>İşsizlik işçi payı (%1)</td><td>40,00</td></tr>
<tr><td>Gelir vergisi (3.400 × %15; kümülatif 38.250 TL)</td><td>510,00</td></tr>
<tr><td>Damga vergisi (binde 7,59)</td><td>30,36</td></tr>
<tr><td><strong>Yaklaşık net</strong></td><td><strong>2.859,64</strong></td></tr>
</table>
<p>Aynı ödeme, kümülatif matrahın 398.000 TL olduğu bir ayda yapılsaydı 3.400 TL'lik matrahın 2.000 TL'si %20, 1.400 TL'si %27 oranıyla vergilenir; gelir vergisi 778,00 TL, net tutar 2.591,64 TL olurdu.</p>
<p>Asgari ücretle çalışanın 2027'deki saat ücreti 42.966 / 225 = 190,96 TL'dir ({{yeniyil:kayit-asgari-ucret-2027}}). Bir saatlik fazla çalışma 286,44 TL, fazla sürelerle çalışma 238,70 TL brütten az ödenemez.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Fazla çalışmanın toplamı bir yılda <strong>270 saati</strong> aşamaz ve işçinin yazılı onayı gerekir (4857 md. 41/8 ve Fazla Çalışma Yönetmeliği).</li>
<li>İşçi isterse fazla çalışma ücreti yerine her fazla saat için 1 saat 30 dakika, fazla sürelerle çalışmada 1 saat 15 dakika serbest zaman kullanabilir; bu durumda ücret ödenmez.</li>
<li>Denkleştirme uygulanan işyerlerinde haftalık ortalama 45 saati aşmayan çalışmalar fazla çalışma sayılmaz.</li>
<li>Hafta tatili, ulusal bayram ve genel tatil günlerinde yapılan çalışmalar farklı kurallara tabidir; bu araç yalnızca haftalık süreyi aşan çalışmayı hesaplar.</li>
<li>Bazı toplu ve bireysel sözleşmelerde saatlik ücret 30 × 7,5 yerine farklı bir aylık saat ile bulunabilir; sözleşmeniz daha lehe ise onu esas alın.</li>
</ul>

<p>Ulusal bayram ve genel tatil günlerindeki çalışma için <a href="/araclar/resmi-tatil-mesaisi-hesaplama">resmî tatil mesaisi hesaplama</a>, izin hakkı ve kullanılmayan izin ücreti için <a href="/araclar/yillik-izin-hesaplama">yıllık izin hesaplama</a> aracını kullanabilirsiniz.</p>
<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4857&amp;MevzuatTur=1&amp;MevzuatTertip=5">4857 sayılı İş Kanunu</a> md. 41 (fazla çalışma ve fazla sürelerle çalışma), md. 63 (çalışma süresi), İş Kanununa İlişkin Fazla Çalışma ve Fazla Sürelerle Çalışma Yönetmeliği; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5510&amp;MevzuatTur=1&amp;MevzuatTertip=5">5510 sayılı Kanun</a> md. 80 ve 82; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 61 ve 103; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (1) sayılı tablo IV-1-b.</p>
<p>Parametre kaynakları (kaynak ve kontrol tarihi 22.11.2026): %50 ve %25 zam oranları, serbest zaman karşılıkları ve yıllık 270 saat sınırı için 4857 sayılı İş Kanunu md. 41 (mevzuat.gov.tr güncel metni); 225 saatlik bölen için Yargıtay'ın aylık ücretlilerde 30 gün × 7,5 saat kabulü; ücret damga vergisi binde 7,59 için 71 Seri No.lu Damga Vergisi Kanunu Genel Tebliği (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">Resmî Gazete 31.12.2025, 5. mükerrer</a>). Yer altı maden işlerinde haftalık 37,5 saati aşan çalışma için zam en az %100'dür (md. 41, 6552 sayılı Kanunla eklenen fıkra); araç bu durumu hesaplamaz.</p>
HTML,
    'faq' => [
        ['q' => 'Saatlik ücret neden 225 saate bölünerek bulunuyor?', 'a' => 'Aylık ücret 30 günlük kabul edilir; haftalık 45 saatlik çalışma 6 güne bölündüğünde günlük ortalama 7,5 saat eder. 30 × 7,5 = 225 saat, uygulamada aylık ücretin saatlik karşılığını bulmak için kullanılır.'],
        ['q' => 'Fazla çalışma ile fazla sürelerle çalışma arasındaki fark nedir?', 'a' => 'Haftalık 45 saati aşan çalışma fazla çalışmadır ve %50 zamlı ödenir. Sözleşmede 45 saatten kısa süre belirlenmişse, bu süreyi aşıp 45 saate kadar olan çalışma fazla sürelerle çalışmadır ve %25 zamlı ödenir.'],
        ['q' => 'Fazla mesai ücretinden vergi kesilir mi?', 'a' => 'Evet. Fazla mesai ücreti ücretin bir parçasıdır; SGK ve işsizlik primi, gelir vergisi ve damga vergisi kesilir. Gelir vergisi kümülatif matraha göre hesaplandığından yılın sonlarına doğru daha yüksek oranla vergilenebilir.'],
        ['q' => 'Yılda en fazla kaç saat fazla mesai yapılabilir?', 'a' => 'İş Kanunu md. 41 uyarınca fazla çalışmanın toplamı yılda 270 saati geçemez. Sağlık kuralları bakımından günde 7,5 saat veya daha az çalışılması gereken işlerde fazla çalışma yaptırılamaz.'],
        ['q' => 'Fazla mesai yerine izin kullanılabilir mi?', 'a' => 'İşçi isterse fazla çalışma ücreti yerine, fazla çalıştığı her saat için 1 saat 30 dakika (fazla sürelerle çalışmada 1 saat 15 dakika) serbest zaman kullanabilir; bu süre altı ay içinde, çalışma süreleri içinde ve ücret kesilmeden kullandırılır (4857 sayılı İş Kanunu md. 41).'],
    ],
    'settings' => [
        ['fazlamesai_aylik_saat', '225', 'Fazla mesai: saatlik ücret için aylık saat (30 × 7,5)', 60],
        ['fazlamesai_yillik_sinir', '270', 'Fazla mesai: yıllık azami fazla çalışma saati (4857 md. 41)', 61],
    ],
];
