<?php
declare(strict_types=1);

return [
    'slug' => 'kambiyo-vergisi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Kambiyo Vergisi Hesaplama (Döviz ve Altın Alımı BSMV)',
    'category' => 'vergi-hesaplamalari',
    'short_desc' => 'Bankadan döviz alırken kesilen binde 2 kambiyo vergisi (BSMV), ödenecek toplam ve TL bütçeyle alınabilecek döviz miktarı.',
    'intro' => 'Bankadan döviz alırken ödenen kambiyo vergisi, bankanın döviz satışında aldığı binde 2 oranındaki banka ve sigorta muameleleri vergisidir; ters hesap, eldeki TL bütçeyle vergi dahil ne kadar döviz alınabileceğini gösterir.',
    'content' => <<<'HTML'
<h2>Kambiyo vergisi nedir?</h2>
<p>Halk arasında "kambiyo vergisi" denen kesinti, bankaların ve yetkili müesseselerin döviz satışı üzerinden aldığı banka ve sigorta muameleleri vergisidir (BSMV). 6802 sayılı Gider Vergileri Kanununun 33. maddesi kambiyo muamelelerinde oranı belirleme yetkisini Cumhurbaşkanına verir. 3031 sayılı Cumhurbaşkanı Kararı (RG 30.09.2020/31260) ile oran <strong>binde 2</strong> (%0,2) olarak belirlenmiştir ve Kasım 2026 sonu itibarıyla değişmemiştir.</p>
<p>Vergi, bankanın size döviz <strong>sattığı</strong> tutar üzerinden alınır. Döviz bozdurduğunuzda, yani bankaya döviz sattığınızda kambiyo vergisi yoktur. Vergiyi banka hesaplar, tahsil eder ve beyan eder.</p>

<h2>Nasıl hesaplanır?</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Döviz tutarı (TL)</td><td>döviz miktarı × bankanın satış kuru</td></tr>
<tr><td>Kambiyo vergisi</td><td>döviz tutarı × binde 2</td></tr>
<tr><td>Ödenecek toplam</td><td>döviz tutarı + kambiyo vergisi</td></tr>
<tr><td>Ters hesap: döviz tutarı</td><td>TL bütçe ÷ 1,002</td></tr>
<tr><td>Ters hesap: alınabilecek döviz</td><td>döviz tutarı ÷ kur (aşağı yuvarlanır)</td></tr>
</tbody>
</table>
<p>Her tutar kuruşa yuvarlanır. Ters hesapta yuvarlama nedeniyle toplam bütçeyi bir kuruş aşarsa fark döviz tutarından düşülür.</p>

<h2>Örnek hesaplama</h2>
<p><strong>1.000 USD alımı:</strong> Bankanın satış kuru 42,50 TL olsun (örnek kur). Döviz tutarı 1.000 × 42,50 = 42.500,00 TL. Kambiyo vergisi 42.500 × 0,002 = <strong>85,00 TL</strong>. Ödenecek toplam <strong>42.585,00 TL</strong>.</p>
<p><strong>5.000 EUR alımı:</strong> Örnek kur 49,80 TL. Döviz tutarı 249.000,00 TL, vergi <strong>498,00 TL</strong>, toplam 249.498,00 TL. Alıcı sanayi sicil belgeli bir işletmeyse oran sıfırdır; toplam 249.000,00 TL olur.</p>
<p><strong>Bütçeden hesap:</strong> 100.000 TL ile kuru 42,50 TL olan dolardan ne kadar alınır? Döviz tutarı 100.000 ÷ 1,002 = 99.800,40 TL, vergi 199,60 TL, toplam 100.000,00 TL. Alınabilecek döviz 99.800,40 ÷ 42,50 = 2.348,24 USD.</p>

<h2>Sıfır oranlı işlemler</h2>
<p>98/11591 sayılı Kararın eki 1/1-(e) maddesine göre bazı döviz satışlarında oran sıfırdır: bankalar ve yetkili müesseselerin kendi aralarındaki satışlar, Hazine ve Maliye Bakanlığına satışlar, döviz kredisinin ödenmesi için krediyi kullandıran bankanın borçluya satışı, sanayi sicil belgeli işletmelere ve ihracatçı birliklerine üye ihracatçılara satışlar, yurt dışında yerleşik finansal kuruluşlara satışlar ile kur korumalı mevduattan dönüşen hesapların vade sonu satışları. Belge şartını banka arar.</p>

<h2>Altın alımı</h2>
<p>9595 sayılı Cumhurbaşkanı Kararı (RG 15.03.2025) ile kıymetli maden depo hesaplarında fiziki teslimat olmadan yapılan alım satımlar da kambiyo işlemi sayılmıştır. Banka altın hesabına alım yapıyorsanız miktar alanına gramı, kur alanına bankanın gram satış fiyatını yazabilirsiniz. Kuyumcudan fiziki altın alımı bu aracın kapsamında değildir; kapsamı bankanızdan teyit edin.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Vergiyi TCMB kuru üzerinden hesaplamak: matrah bankanın size uyguladığı satış tutarıdır.</li>
<li>Döviz bozdururken de vergi kesileceğini düşünmek: bankaya döviz satışında kambiyo vergisi yoktur.</li>
<li>Oranı yüzde 1 sanmak: yüzde 1 oran yalnız 24.05.2020–29.09.2020 arasında uygulandı; bugün oran binde 2'dir.</li>
<li>Bankanın kur makasını vergiyle karıştırmak: alış-satış kuru farkı vergi değil, bankanın gelirdir.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6802&amp;MevzuatTur=1&amp;MevzuatTertip=3">6802 sayılı Gider Vergileri Kanunu</a> md. 28 ve 33</li>
<li>98/11591 sayılı Bakanlar Kurulu Kararı eki md. 1/1-(e)</li>
<li>3031 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2020/09/20200930.htm">RG 30.09.2020/31260</a>): oran binde 2</li>
<li>9595 sayılı Cumhurbaşkanı Kararı (<a href="https://www.resmigazete.gov.tr/eskiler/2025/03/20250315.htm">RG 15.03.2025/32842</a>): kıymetli maden depo hesapları</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Kesin tutar bankanın dekontundaki tutardır; kur makası ve masraflar hesaba katılmaz. Son kontrol: 02.12.2026.</p>

<h2>Döviz işlemlerinde diğer kalemler</h2>
<ul>
<li><a href="/araclar/kur-farki-hesaplama">Kur farkı hesaplama</a></li>
<li><a href="/araclar/doviz-degerleme-hesaplama">Döviz değerleme hesaplama</a></li>
<li><a href="/araclar/gumruk-vergisi-hesaplama">Gümrük vergisi hesaplama</a></li>
<li><a href="/araclar/kdv-hesaplama">KDV hesaplama</a></li>
<li><a href="/araclar/kdv2-sorumlu-sifatiyla-hesaplama">KDV-2 ve yurt dışı hizmet stopajı hesaplama</a> (döviz cinsinden hizmet ödemeleri)</li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Kambiyo vergisi 2026\'da yüzde kaç?', 'a' => 'Binde 2, yani yüzde 0,2. Oran 3031 sayılı Cumhurbaşkanı Kararıyla 30.09.2020\'den beri uygulanıyor ve 02.12.2026 itibarıyla değişmedi.'],
        ['q' => 'Kambiyo vergisi hangi tutar üzerinden alınır?', 'a' => 'Bankanın size sattığı dövizin TL karşılığı, yani döviz miktarı ile bankanın satış kurunun çarpımı üzerinden alınır.'],
        ['q' => 'Döviz bozdururken kambiyo vergisi ödenir mi?', 'a' => 'Hayır. Vergi bankanın döviz satışında doğar; siz bankaya döviz sattığınızda kambiyo vergisi kesilmez.'],
        ['q' => '1.000 dolar alırken ne kadar vergi ödenir?', 'a' => 'Satış kuru 42,50 TL ise döviz tutarı 42.500 TL, kambiyo vergisi 85 TL, toplam 42.585 TL olur.'],
        ['q' => 'Şirketler kambiyo vergisi öder mi?', 'a' => 'Genel kural olarak öder. Sanayi sicil belgesi olan işletmelere ve ihracatçı birliklerine üye ihracatçılara yapılan döviz satışlarında oran sıfırdır; belgeyi banka ister.'],
        ['q' => 'Altın alırken kambiyo vergisi var mı?', 'a' => 'Banka kıymetli maden depo hesabında fiziki teslimatsız alımlar 9595 sayılı Kararla kambiyo işlemi sayılmıştır. Kuyumcudan fiziki altın alımı farklı değerlendirilir; bankanızdan teyit edin.'],
        ['q' => 'Kambiyo vergisini kim beyan eder?', 'a' => 'Dövizi satan banka veya yetkili müessese. Vergi işlem sırasında tahsil edilir; alıcının ayrıca beyanname vermesi gerekmez.'],
        ['q' => 'Elimdeki TL ile ne kadar döviz alabilirim?', 'a' => 'Bütçeyi 1,002\'ye bölüp çıkan döviz tutarını kura bölün. Aracın "TL bütçeden" seçeneği bunu kuruş düzeltmesiyle yapar ve döviz miktarını aşağı yuvarlar.'],
    ],
    'settings' => [
        ['kambiyo_bsmv_binde', '2', 'Kambiyo: döviz satışında BSMV oranı (binde; 6802 md. 33, 3031 s. CK — RG 30.09.2020)', 100],
    ],
];
