<?php
declare(strict_types=1);

return [
    'slug' => 'sirket-kurulus-masrafi-hesaplama',
    'status' => 'live',
    'is_active' => 1,
    'name' => 'Şirket Kuruluş ve Ticaret Sicili Masrafı Hesaplama',
    'menu_label' => 'Şirket Kuruluş Masrafı',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'briefcase',
    'short_desc' => 'Şirket kuruluşunda (limited, anonim, şahıs, kollektif, komandit, kooperatif) ve sonraki tescillerde ticaret sicili harcı, TTSG ilanı ve oda ücretleri.',
    'intro' => 'Ticaret siciline yapılan her tescilde üç ana kalem ödenir: sicil harcı, Türkiye Ticaret Sicili Gazetesi ilan ücreti ve odanın hizmet ücreti. Oda ücretleri İstanbul Ticaret Odası 2026 tarifesindendir; başka bir odadaysanız kendiniz girebilirsiniz.',
    'content' => <<<'HTML'
<h2>Şirket kuruluş masrafı nasıl hesaplanır?</h2>
<p>Ticaret siciline yapılan her tescilde ödenen tutar üç parçadan oluşur. Birincisi <strong>ticaret sicili harçlarıdır</strong>: 492 sayılı Harçlar Kanunu'na ekli (1) sayılı tarifenin C bölümünde yer alır, tutarları her yıl Harçlar Kanunu Genel Tebliği ile ilan edilir ve tüm Türkiye'de aynıdır. İkincisi <strong>Türkiye Ticaret Sicili Gazetesi (TTSG) ilan ücretidir</strong>: ilanın kelime sayısıyla birim fiyatın çarpımıdır. Üçüncüsü <strong>odanın hizmet ücretleridir</strong>: kuruluş tasdik, defter tasdik, ilan gideri gibi kalemler her odanın kendi tarifesine göre değişir. Limited ve anonim şirket kuruluşunda ve sermaye artırımında bunlara sermayenin on binde dördü olan <strong>Rekabet Kurumu payı</strong> eklenir.</p>
<p>Anonim, limited şirket ve kooperatiflerin kuruluşu, sermaye artırımı ve pay devri işlemleri Harçlar Kanunu md. 123/2 uyarınca harçtan müstesnadır. 50.000 TL sermayeli limited şirket kuruluşunda tescil harcı ödenmez; masrafın çoğu ilan ve oda ücretidir. Şahıs işletmesi, kollektif ve adi komandit şirket ise kuruluş harcını öder.</p>

<h2>Formül</h2>
<table>
<thead><tr><th>Kalem</th><th>Hesap (2026)</th></tr></thead>
<tbody>
<tr><td>Tescil harcı (kuruluş, şube, merkez nakli)</td><td>Gerçek kişi ve kooperatif 5.466,10 TL; kollektif ve komandit 15.688,40 TL; limited ve anonim 35.354,50 TL (kuruluşta limited, anonim ve kooperatif istisna)</td></tr>
<tr><td>Değişiklik ve temsilci harcı</td><td>2.707,50 / 3.881,60 / 8.598,80 TL; temsilci harcı kişi başına</td></tr>
<tr><td>Kayıt silme (terkin) harcı</td><td>1.053,00 / 1.526,20 / 2.707,50 TL</td></tr>
<tr><td>Sicil tasdiknamesi</td><td>895,80 TL (kuruluş, şube açılışı, merkez nakli)</td></tr>
<tr><td>TTSG ilanı</td><td>kelime sayısı × birim fiyat; şirket kuruluşu 2,48 TL, diğer şirket ilanları 5,53 TL, kooperatif kuruluşu 1,78 TL, diğer kooperatif ilanları 2,85 TL; gerçek kişi ticarete başlama 708 TL maktu</td></tr>
<tr><td>Rekabet Kurumu payı</td><td>sermaye (artırımda artan kısım) × 4 / 10.000</td></tr>
<tr><td>Oda ücretleri (İstanbul)</td><td>kuruluş tasdik 2.160 TL + defter tasdik 2.760 TL (limited, anonim, kooperatif kuruluşu); sermaye artırımı ve pay devri 3.440 TL; her işlemde ilan gideri 250 TL; huzurda imza beyannamesi kişi başı 1.720 TL</td></tr>
</tbody>
</table>
<p>Harç ve belge harcı tutarları Resmî Gazete'de yayımlanan tebliğden alınmıştır. TTSG kelime ücretleri ve oda ücretleri İstanbul Ticaret Odası'nın 2026 tablosuna dayanır; TTSG tarifesi ülke genelinde tek olsa da birim fiyatlar Gazete'nin kendi tarifesinden ayrıca doğrulanamamıştır. Güncel tablonun tamamı <a href="/oranlar/ticaret-sicili-harclari">ticaret sicili harçları</a> sayfasındadır.</p>

<h2>Örnek hesaplama</h2>
<p><strong>İstanbul'da limited şirket kuruluşu:</strong> 50.000 TL sermaye, 1.500 kelimelik kuruluş ilanı. Harç alınmaz. TTSG ilanı 1.500 × 2,48 = 3.720 TL, defter tasdik 2.760 TL, kuruluş tasdik 2.160 TL, ilan gideri 250 TL, Rekabet Kurumu payı 50.000 × 4 / 10.000 = 20 TL. Toplam <strong>8.910,00 TL</strong>; oda kayıt ücreti ayrıca ödenir. Pay ve genel kurul defteri artık <a href="/rehber/elektronik-pay-ve-karar-defteri-etds">elektronik açılıyor</a>; hiç kâğıt defter tutmayacaksanız defter tasdik kalemini odaya sorun.</p>
<p><strong>Şahıs işletmesinin ticaret siciline kaydı:</strong> tescil harcı 5.466,10 TL + sicil tasdiknamesi 895,80 TL + ticarete başlama ilanı 708 TL + ilan gideri 250 TL = <strong>7.319,90 TL</strong>.</p>
<p><strong>Limited şirket şube açılışı:</strong> bir şube müdürü, 300 kelimelik ilan. Şube tescil harcı 35.354,50 TL + temsilci harcı 8.598,80 TL + tasdikname 895,80 TL + ilan 300 × 5,53 = 1.659 TL + ilan gideri 250 TL = <strong>46.758,10 TL</strong>.</p>
<p><strong>Limited şirketin kapanışı (terkin):</strong> 150 kelimelik ilanla terkin harcı 2.707,50 TL + ilan 829,50 TL + ilan gideri 250 TL = <strong>3.787,00 TL</strong>.</p>

<h2>Oda kayıt ücreti</h2>
<p>Şirket kuruluşta bağlı olduğu ticaret veya sanayi odasına kaydolur ve kayıt ücreti öder. Kayıt ücreti, 5174 sayılı Kanun md. 24/2 gereği brüt asgari ücretin %10'undan az, yarısından fazla olamaz; 2026'da 3.303 TL ile 16.515 TL arasıdır, 2027'de 4.296,60 TL ile 21.483 TL arasıdır (asgari ücret {{yeniyil:kayit-asgari-ucret-2027}}). Tutarı oda, sermayeye göre belirlediği dereceden hesaplar; bu yüzden araçta isteğe bağlı alandır.</p>

<h2>Sık yapılan hatalar</h2>
<ul>
<li>Sermayeyi kuruluş masrafı saymak: esas sermaye masraf değildir, limited şirkette tescilden itibaren 24 ay içinde ödenir.</li>
<li>Limited şirket kuruluşunda 35.354,50 TL harç ödeneceğini varsaymak: kuruluş harçtan müstesnadır; bu tutar şube açılışında ve merkez naklinde ödenir.</li>
<li>Temsilci harcını tek seferlik sanmak: harç tescil edilen her temsilci için ayrı alınır.</li>
<li>Kuruluş ilanına diğer ilanların birim fiyatını uygulamak: şirket kuruluş ilanının kelime ücreti daha düşüktür.</li>
<li>Başka ildeki odanın ücretini İstanbul'la aynı sanmak: her odanın tarifesi farklıdır.</li>
</ul>

<h2>Yasal dayanak</h2>
<ul>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a> md. 123/2 ve (1) sayılı tarife C (ticaret sicili harçları); Harçlar Kanunu Genel Tebliği Seri No 98 (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5.htm">RG 31.12.2025, sayı 33124, 5. mükerrer</a>)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=5174&amp;MevzuatTur=1&amp;MevzuatTertip=5">5174 sayılı Kanun</a> md. 10 (terk ilanı ücretsiz), md. 24/2 (kayıt ücreti), md. 26 (oda hizmet ücretleri), md. 71 (TTSG ilan tarifesi)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=4054&amp;MevzuatTur=1&amp;MevzuatTertip=5">4054 sayılı Rekabetin Korunması Hakkında Kanun</a> md. 39/1-c ve Rekabet Kurumu Tebliği No 2017/4 md. 5 (<a href="https://www.resmigazete.gov.tr/eskiler/2017/03/20170331.htm">RG 31.03.2017, sayı 30024</a>) (Rekabet Kurumu payı)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=488&amp;MevzuatTur=1&amp;MevzuatTertip=5">488 sayılı Damga Vergisi Kanunu</a> (2) sayılı tablo IV-16 (anonim, eshamlı komandit ve limited şirketin kuruluş, pay devri, sermaye artırımı kâğıtları istisnası; diğer türlerde damga vergisi bu araçta hesaplanmaz)</li>
<li><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 40, 64, 575, 580, 586–587, 598; 7887 sayılı Cumhurbaşkanı Kararı (asgari sermaye)</li>
<li>İstanbul Ticaret Odası, 2026 Yılı Ticaret Sicili Harçları – TTSG İlan Ücretleri – Hizmet Bedelleri tablosu</li>
</ul>
<p><strong>Bilgilendirme amaçlıdır.</strong> Sonuç tahminidir; kesin tutarı başvuru sırasında sicil müdürlüğü belirler. 2027 harç tutarları ve oda tarifeleri henüz yayımlanmamıştır; Aralık sonu ile Ocak 2027'de belirlenecektir. Son kontrol: 02.12.2026.</p>

<h2>İlgili sayfalar</h2>
<ul>
<li><a href="/rehber/limited-sirket-nasil-kurulur">Limited şirket nasıl kurulur?</a></li>
<li><a href="/rehber/sahis-sirketi-nasil-kurulur">Şahıs şirketi nasıl kurulur?</a></li>
<li><a href="/araclar/sermaye-artirimi-hesaplama">Sermaye artırımı masrafı hesaplama</a></li>
<li><a href="/araclar/smmm-ucret-tarifesi-hesaplama">SMMM ücret tarifesi hesaplama</a> ("Beyanname ve işlem ücretleri" kipinde şirket kuruluşu ücreti)</li>
<li><a href="/araclar/ymm-tasdik-ucreti-hesaplama">YMM tasdik ücreti hesaplama</a></li>
<li><a href="/araclar/noter-ucreti-hesaplama">Noter ücreti hesaplama</a> (vekâletname, pay devri onayı)</li>
<li><a href="/araclar/defter-tasdik-ucreti-hesaplama">Defter tasdik ücreti hesaplama</a> (kuruluştan sonra noterde yapılan tasdik)</li>
<li><a href="/araclar/sahis-limited-karsilastirma">Şahıs mı limited mi? Vergi yükü karşılaştırma</a></li>
<li><a href="/oranlar/ticaret-sicili-harclari">Ticaret sicili harçları 2026 tablosu</a></li>
</ul>
HTML,
    'faq' => [
        ['q' => 'Limited şirket kurmanın masrafı ne kadar?', 'a' => 'İstanbul\'da 50.000 TL sermayeli, kuruluş ilanı 1.500 kelime olan bir limited şirkette ilan 3.720 TL, defter tasdik 2.760 TL, kuruluş tasdik 2.160 TL, ilan gideri 250 TL ve Rekabet Kurumu payı 20 TL ile toplam 8.910 TL\'dir (2026). Hiç kâğıt defter tutmayacaksanız defter tasdik kalemini odaya sorun. Oda kayıt ücreti, noter ve mali müşavir ücreti ayrıca ödenir.'],
        ['q' => 'Limited şirket kuruluşunda ticaret sicili harcı ödenir mi?', 'a' => 'Hayır. Anonim, limited şirket ve kooperatiflerin kuruluş işlemleri Harçlar Kanunu md. 123/2 uyarınca harçtan müstesnadır. İstanbul Ticaret Odası kuruluşta müdür tescili için de harç almaz.'],
        ['q' => 'Şahıs şirketi ticaret siciline kaydı ne kadar?', 'a' => '2026\'da gerçek kişi tescil harcı 5.466,10 TL, sicil tasdiknamesi 895,80 TL ve ticarete başlama ilanı 708 TL\'dir. İstanbul\'da 250 TL ilan gideriyle toplam 7.319,90 TL olur. Esnaf siciline kayıt bu hesabın kapsamında değildir.'],
        ['q' => 'TTSG ilan ücreti nasıl hesaplanır?', 'a' => 'İlan metnindeki kelime sayısı birim fiyatla çarpılır. İstanbul Ticaret Odası\'nın 2026 tablosuna göre şirket kuruluş ilanında kelime başı 2,48 TL, diğer şirket ilanlarında 5,53 TL\'dir. İlan ücreti bir kez alınır.'],
        ['q' => 'Ticaret sicili harçları her yerde aynı mı?', 'a' => 'Evet. Tescil, değişiklik, temsilci ve terkin harçları ile belge harçları Harçlar Kanunu\'na ekli tarifeden gelir ve tüm sicil müdürlüklerinde aynıdır. Oda hizmet ücretleri ve kayıt ücreti ise odadan odaya değişir.'],
        ['q' => 'Adres değişikliği ticaret sicilinde ne kadar tutar?', 'a' => 'Limited ve anonim şirkette değişiklik harcı 8.598,80 TL\'dir; buna ilan kelime sayısına göre TTSG ücreti (kelime başı 5,53 TL) ve İstanbul\'da 250 TL ilan gideri eklenir. 200 kelimelik ilanla toplam 9.954,80 TL olur.'],
        ['q' => 'Şirket kapatma (terkin) masrafı ne kadar?', 'a' => 'Limited ve anonim şirkette terkin harcı 2.707,50 TL\'dir; ilan ve oda ücretleri eklenir. Tasfiyeye giriş ayrıca değişiklik harcı ve tasfiye memuru başına temsilci harcı gerektirir.'],
        ['q' => 'Oda kayıt ücreti ne kadar?', 'a' => 'Kanuna göre brüt asgari ücretin %10\'u ile %50\'si arasındadır; 2026\'da 3.303 TL ile 16.515 TL, 2027\'de 4.296,60 TL ile 21.483 TL arası. Tutarı oda, sermayeye göre belirlediği dereceye göre hesaplar. Kayıt ücreti alınan yıl ayrıca yıllık aidat alınmaz.'],
    ],
    'settings' => [
        ['ts_harc_tescil_gercek', '5466.10', 'Ticaret sicili tescil harcı: gerçek kişi ve kooperatif (TL; HK (1) s. tarife C-I-1; kuruluş, şube, merkez nakli)', 99],
        ['ts_harc_tescil_sahis', '15688.40', 'Ticaret sicili tescil harcı: kollektif ve adi komandit (TL; HK (1) s. tarife C-I-1)', 99],
        ['ts_harc_tescil_sermaye', '35354.50', 'Ticaret sicili tescil harcı: limited ve anonim (TL; HK (1) s. tarife C-I-1; şube ve merkez nakli)', 99],
        ['ts_harc_temsilci_gercek', '2707.50', 'Ticaret sicili temsilci harcı, kişi başı: gerçek kişi ve kooperatif (TL; HK (1) s. tarife C-I-2)', 99],
        ['ts_harc_temsilci_sahis', '3881.60', 'Ticaret sicili temsilci harcı, kişi başı: kollektif ve adi komandit (TL; HK (1) s. tarife C-I-2)', 99],
        ['ts_harc_temsilci_sermaye', '8598.80', 'Ticaret sicili temsilci harcı, kişi başı: limited ve anonim (TL; HK (1) s. tarife C-I-2)', 99],
        ['ts_harc_degisiklik_gercek', '2707.50', 'Ticaret sicili değişiklik harcı: gerçek kişi ve kooperatif (TL; HK (1) s. tarife C-I-3)', 99],
        ['ts_harc_degisiklik_sahis', '3881.60', 'Ticaret sicili değişiklik harcı: kollektif ve adi komandit (TL; HK (1) s. tarife C-I-3)', 99],
        ['ts_harc_degisiklik_sermaye', '8598.80', 'Ticaret sicili değişiklik harcı: limited ve anonim (TL; HK (1) s. tarife C-I-3)', 99],
        ['ts_harc_terkin_gercek', '1053', 'Ticaret sicili kayıt silme (terkin) harcı: gerçek kişi ve kooperatif (TL; HK (1) s. tarife C-I-4)', 99],
        ['ts_harc_terkin_sahis', '1526.20', 'Ticaret sicili kayıt silme (terkin) harcı: kollektif ve adi komandit (TL; HK (1) s. tarife C-I-4)', 99],
        ['ts_harc_terkin_sermaye', '2707.50', 'Ticaret sicili kayıt silme (terkin) harcı: limited ve anonim (TL; HK (1) s. tarife C-I-4)', 99],
        ['ts_harc_tasdikname', '895.80', 'Ticaret sicili tasdiknamesi ve diğer belge harçları (TL; HK (1) s. tarife C-II-2)', 99],
        ['ts_harc_suret', '266.30', 'Ticaret sicili belge sureti harcı, sayfa başı (TL; HK (1) s. tarife C-II-1)', 99],
        ['ttsg_kelime_sirket', '5.53', 'TTSG şirket ilanı kelime ücreti (TL; İTO 2026 tablosu; 5174 md. 71)', 99],
        ['ttsg_kelime_sirket_kurulus', '2.48', 'TTSG şirket kuruluş ilanı kelime ücreti (TL; İTO 2026 tablosu)', 99],
        ['ttsg_kelime_koop', '2.85', 'TTSG kooperatif ilanı kelime ücreti (TL; İTO 2026 tablosu)', 99],
        ['ttsg_kelime_koop_kurulus', '1.78', 'TTSG kooperatif kuruluş ilanı kelime ücreti (TL; İTO 2026 tablosu)', 99],
        ['ttsg_gercek_baslama', '708', 'TTSG gerçek kişi ticarete başlama ilanı, maktu (TL; İTO 2026 tablosu)', 99],
        ['ito_kurulus_tasdik', '2160', 'İstanbul Ticaret Odası kuruluş tasdik ücreti (TL; İTO 2026 tarifesi, 5174 md. 26)', 99],
        ['ito_defter_tasdik', '2760', 'İTO limited, anonim ve kooperatif kuruluş defter tasdik ücreti (TL; İTO 2026 tarifesi)', 99],
        ['ito_islem_ucreti', '3440', 'İTO birleşme, bölünme, pay devri, sermaye artırımı, tür değişikliği hizmet ücreti (TL; İTO 2026)', 99],
        ['ito_ilan_gideri', '250', 'İTO ilan giderleri (TL; İTO 2026 tarifesi)', 99],
        ['ito_imza_beyani', '1720', 'İTO huzurda imza beyannamesi ücreti, kişi başı (TL; İTO 2026 tarifesi)', 99],
        ['oda_kayit_alt_orani', '10', 'Oda kayıt ücreti alt sınırı: brüt asgari ücretin yüzdesi (%; 5174 md. 24/2)', 99],
        ['oda_kayit_ust_orani', '50', 'Oda kayıt ücreti üst sınırı: brüt asgari ücretin yüzdesi (%; 5174 md. 24/2)', 99],
    ],
];
