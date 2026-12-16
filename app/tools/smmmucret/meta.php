<?php
declare(strict_types=1);

$smIslem = require __DIR__ . '/islem.php';

return [
    'slug' => 'smmm-ucret-tarifesi-hesaplama',
    'name' => 'SMMM Ücret Tarifesi Hesaplama',
    'menu_label' => 'SMMM Ücret Tarifesi',
    'short_desc' => '2026 asgari ücret tarifesine göre il grubu, mükellef türü ve işçi sayısından aylık asgari defter tutma ücretini, KDV ve stopajıyla hesaplayın.',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'book',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Serbest muhasebeci mali müşavirlerin alacağı ücretin alt sınırı her yıl yayımlanan tarifeyle belirlenir; 2026 tarifesinde defter tutma ücreti il grubu, mükellef türü ve işçi sayısına göre değişir. Beyanname, kuruluş, rapor ve danışmanlık gibi işlerin ücreti ayrı bir kiptedir.',
    'content' => <<<'HTML'
<h2>SMMM asgari ücret tarifesi nedir?</h2>
<p>3568 sayılı Serbest Muhasebeci Mali Müşavirlik ve Yeminli Mali Müşavirlik Kanunu'nun 46. maddesi, meslek mensuplarının hizmet karşılığı alacakları ücretin asgari sınırlarının her yıl tarifeyle belirlenmesini öngörür. 2026 yılı tarifesi 17.12.2025 tarihli ve 33110 sayılı Resmî Gazete'de yayımlanmış ve 01.01.2026'da yürürlüğe girmiştir. Tarifenin Ek-2 Not 1 hükmüne göre serbest muhasebecilik tarifesindeki ücretler ve notlar, gruplar itibarıyla serbest muhasebeci mali müşavirler için de geçerlidir; bu yüzden defter tutma ücretleri Ek-1-A Tablo I'den alınır.</p>
<p>Tarife <strong>asgari</strong> ücreti gösterir: taraflar işin niteliğine göre daha yüksek bir ücret kararlaştırabilir, ancak notlarda sayılan indirimler dışında tarifenin altına inilemez. Tarifedeki ücretler <strong>aylık ve KDV dahildir</strong> (Ek-1-C Not 2).</p>

<h2>Ücret nasıl belirlenir?</h2>
<ol>
<li><strong>İl grubu:</strong> İller dört gruba ayrılır. 1. grupta İstanbul, Ankara, İzmir, Bursa, Antalya, Kocaeli gibi 18 il; 4. grupta Ardahan, Iğdır, Hakkari gibi 12 il yer alır. Müşteri ile meslek mensubu farklı gruplardaysa işletmenin bulunduğu ilin ücreti uygulanır.</li>
<li><strong>Mükellef türü:</strong> İşletme defteri (faaliyet koluna göre), serbest meslek kazanç defteri, bilanço esası (şahıs ve şahıs şirketleri, limited, anonim, kooperatifler, dernek ve vakıflar) ve basit usul (defter-beyan sistemi) için ayrı satırlar vardır.</li>
<li><strong>İşçi sayısı:</strong> İşçisiz, 1–3, 4–9, 10–49 ve 50'den fazla işçi için ayrı sütunlar bulunur. Basit usulde yalnızca işçili ve işçisiz ayrımı yapılır. Apartman ve site yönetiminde işçi sayısı, apartman ve sitelerde çalışan tüm görevlilerin sayısıdır (Ek-1-C Not 8): kapıcı, bahçıvan, temizlik ve güvenlik görevlisi birlikte sayılır.</li>
<li><strong>İlaveler ve indirimler:</strong> Ek-1-C Not 3 ve Not 4'teki oranlar uygulanır.</li>
</ol>

<h2>Örnek hesaplama</h2>
<p>İstanbul'da faaliyet gösteren, 2 işçi çalıştıran ve hizmet işiyle uğraşan bir limited şirketin aylık asgari defter tutma ücreti 1. grup, "limited — hizmet", 1–3 işçi sütunundan <strong>3.864 TL</strong>'dir (KDV dahil). Bu tutar serbest meslek makbuzunda şöyle ayrışır:</p>
<ul>
<li>KDV hariç brüt ücret = 3.864 / 1,20 = <strong>3.220,00 TL</strong></li>
<li>KDV (%20) = 644,00 TL</li>
<li>Gelir vergisi stopajı (%20, şirket tarafından kesilir) = 3.220 × 0,20 = 644,00 TL</li>
<li>Meslek mensubuna ödenecek tutar = 3.864 − 644 = <strong>3.220,00 TL</strong>; yıllık asgari defter tutma ücreti (KDV dahil) 3.864 × 12 = 46.368 TL</li>
</ul>
<p>Aynı şirketin dış ticaret işlemi (Not 3.5, %10) ve merkez dışında bir şubesi (Not 3.1, %20) varsa ilaveler toplamı %30 olur: 3.864 × 1,30 = <strong>5.023,20 TL</strong>. Bu tutarın KDV hariç karşılığı 4.186 TL, KDV'si ve stopajı 837,20'şer TL'dir.</p>
<p>Basit usulde işçisiz bir esnafın 1. gruptaki aylık ücreti 313 TL, 2–4. gruplarda 229 TL'dir. Erzurum'da (3. grup) işçisiz alım-satım işiyle uğraşan ve 2026'da ilk kez gerçek usule geçen bir işletme defteri mükellefi için tarife ücreti 887 TL, Not 4.4 indirimiyle <strong>443,50 TL</strong>'dir.</p>
<p>Kooperatif ücretleri 50 üyeye kadar geçerlidir. İstanbul'da işçisiz, 120 üyeli bir üretim-satış ve yapı kooperatifinde (ihale usulü) aşan üye sayısı 70'tir; 70 / 50 = 1,4 kesri tama yürütülerek 2 dilim, yani %20 ilave uygulanır: 4.436 × 1,20 = <strong>5.323,20 TL</strong>.</p>

<h2>İlaveler ve indirimler</h2>
<table>
<thead><tr><th>Not</th><th>Durum</th><th>Etki</th></tr></thead>
<tbody>
<tr><td>3.1</td><td>Merkez dışındaki her şube (inşaat firmalarında her şantiye)</td><td>+%20, toplam en fazla %60</td></tr>
<tr><td>3.2</td><td>Çoklu KDV oranı uygulanan firma</td><td>+%10</td></tr>
<tr><td>3.4</td><td>50 üyeyi aşan kooperatifler</td><td>Aşan her 50 üye için +%10 (kesir tama)</td></tr>
<tr><td>3.3</td><td>Hizmetin müşterinin işyerinde yapılması</td><td>+%25</td></tr>
<tr><td>3.5</td><td>Dış ticaret işlemleri</td><td>+%10</td></tr>
<tr><td>3.6</td><td>1. grup illerde merkez nüfusu 1, 2, 3 ve 5 milyonu aşan illerde, işletme defteri (A-B) ve bilanço (A-B-C) satırları</td><td>+%5, %10, %20, %35</td></tr>
<tr><td>3.7</td><td>Enflasyon düzeltmesi yapılan işletmeler</td><td>+%25</td></tr>
<tr><td>3.8</td><td>Teknoloji geliştirme bölgesindeki işletmeler</td><td>+%10</td></tr>
<tr><td>4.2</td><td>Gayrifaal işletmeler</td><td>Tarifenin %40'ı</td></tr>
<tr><td>4.3</td><td>Nüfusu 50.000'in altındaki ilçeler</td><td>%25 eksik</td></tr>
<tr><td>4.4</td><td>2026'da ilk kez gerçek usulde defter tutacak mükellefler ile 2026'da 10380 sayılı Cumhurbaşkanı Kararı uyarınca gerçek usule alınanlar (basit usul satırlarında uygulanmaz)</td><td>İlk iki yıl %50 indirim</td></tr>
<tr><td>4.5</td><td>Müşterinin engelli olması</td><td>İlk iki yıl %25 indirim</td></tr>
<tr><td>4.6</td><td>Şehir içi yolcu taşımacılığında hasılatın tamamı elektronik ücret toplama sistemiyle elde edilen, kazancı hasılat esasıyla belirlenen ve bilanço usulünde defter tutanlar</td><td>%25 indirim</td></tr>
</tbody>
</table>
<p>Tarife, birden fazla ilave veya indirimin birlikte nasıl uygulanacağını ayrıca düzenlememiştir. Araç ilave oranlarını toplayarak tarife ücretine ekler, indirimleri ise bulunan tutara sırayla uygular. Not 3.1 şube ilavesinin "sözleşmedeki ücretin" %60'ını geçemeyeceğini söyler; araç bu tavanı tarife ücretine uygular. Nüfus artırımında hangi ilin hangi dilime girdiği tarifede sayılmadığından dilimi siz seçersiniz. Enflasyon düzeltmesi ilavesi (Not 3.7) ve gerçek usule geçiş indirimi (Not 4.4) basit usul satırlarında seçilemez. Not 3.10 uyarınca vakıf ve derneklerin iktisadi işletmeleri ticari işletmeler gibi ücretlendirilir; bunlar için faaliyetine uygun işletme defteri veya bilanço satırını seçin. Ayni sermaye artırımı ilavesi (Not 3.9) defter tutma ücretiyle ilgili değildir; sermaye artırımı kalemiyle birlikte "Beyanname ve işlem ücretleri" kipinde uygulanır.</p>

<h2>Beyanname ve işlem ücretleri</h2>
<p>Aracın ikinci kipi, defter tutma dışındaki hizmetlerin 2026 asgari ücretini hesaplar. Kalemler üç bölümden gelir:</p>
<ul>
<li><strong>Tablo II (Ek-1-B) — beyanname ve bildirimler:</strong> yıllık gelir vergisi, kurumlar vergisi, KDV-ÖTV-muhtasar, banka hesap vaziyeti ve diğer bildirimler, imzalatma zorunluluğu olmayan e-beyannamelerin gönderilmesi. Ücret il grubuna göre değişir.</li>
<li><strong>Tablo III (Ek-1-B) — işlemler:</strong> şirket ve şube kuruluşu, adres değişikliği, pay devri, ana sözleşme değişikliği, sermaye artırımı, birleşme-bölünme-nevi değişikliği, genel kurul, sermaye ve öz sermaye tespit raporları, barkod-marka-teşvik işlemleri, KOSGEB ve TÜİK işlemleri, vergi iadesi, istisna, tecil-terkin ve düzeltme takibi, vergi ve SGK danışmanlığı, uzlaşma.</li>
<li><strong>Ek-2 — SMMM ücretleri:</strong> sürekli ve arızi danışmanlık, kontrol ve revizyon, muhasebe sisteminin kurulması, uzlaşma, TTK denetçiliği, tasfiye, bilirkişilik, hakemlik, fizibilite raporu, ilaç fiyatları tespiti, dernek ve vakıf hesap denetimi, SPK denetimi, kredi tespiti, SGK ilişiksizlik incelemesi, karşıt inceleme tutanağı desteği. Bu ücretler il grubundan bağımsızdır.</li>
</ul>
<table>
<thead><tr><th>Kalem türü</th><th>Hesap</th></tr></thead>
<tbody>
<tr><td>Maktu (TL)</td><td>tarife ücreti × adet (aylık kalemlerde ay)</td></tr>
<tr><td>Saat ücreti</td><td>saat ücreti × saat; AB fonu ve TÜBİTAK projelerinde en az 16.111 TL, yetki kapsamındaki denetim raporlarında en az 8.037 TL</td></tr>
<tr><td>Yüzde</td><td>tutar × oran; vergi iadesinde %3 (100 işçiye kadar en az 5.130 TL), tecil-terkinde ve uzlaşmada %2 (en az 5.130 TL)</td></tr>
<tr><td>Dilimli (Ek-2)</td><td>fizibilitede yatırım tutarına, SGK ilişiksizlikte hakediş tutarına, dernek denetiminde 44.026.698 TL'yi aşan gelire dilim oranları</td></tr>
<tr><td>Sürekli danışmanlık</td><td>önceki yıl net satışlarına göre aylık ücret × 12 + yıllık 96 saati aşan her saat için 885 TL</td></tr>
<tr><td>Kredi tespiti</td><td>A (aktif toplamı) ve B (kredi tutarı) dilimleri; toplam 26.415 TL'yi aşmazsa yüksek olan, aşarsa taraflar seçer; en az 12.914 TL</td></tr>
</tbody>
</table>
<p>Bu kipte uygulanan notlar: ayni sermaye artırımında sermaye artırımı ücretine %50 ilave (Not 3.9); işletme defteri ve serbest meslek kazanç defteri mükelleflerinde yıllık gelir vergisi beyannamesi ücreti %50 indirimli (Not 4.1, mükellef türü seçiminden kendiliğinden); 50.000 nüfusun altındaki ilçelerde maktu ücretler %25 eksik (Not 4.3); ilk kez gerçek usule geçenlerde ve şehir içi yolcu taşımacılığında Tablo II ücretleri %50 / %25 indirimli (Not 4.4, 4.6); engelli müşteride tüm ücretler %25 indirimli (Not 4.5). Seçilen indirim kalemin kapsamında değilse uygulanmaz ve sonuçta belirtilir.</p>
<p><strong>Örnek:</strong> Ankara'da (1. grup) bir limited şirketin kuruluş ücreti (III-1-D) 5.209 TL'dir; KDV hariç 4.340,83 TL, KDV 868,17 TL. Hakkari'de (4. grup) anonim şirketin ayni sermaye artırımı 9.044 × 1,50 = <strong>13.566 TL</strong>; Van'da (3. grup) 3 saatlik vergi ve SGK danışmanlığı 1.774 × 3 = 5.322 TL'dir. 400.000 TL'lik vergi iadesinin takibinde ücret %3 ile 12.000 TL, 100.000 TL'lik iadede 3.000 TL hesaplanır ve en az ücret olan 5.130 TL uygulanır.</p>
<p>Defterini tutan meslek mensubuna gelir, kurumlar, muhtasar, ÖTV ve KDV beyannamelerini imzalatan mükellef ayrıca beyanname imzalatma ücreti ödemez (Not 1). Tablo II ve III'teki ücretler ve notlar yeminli mali müşavirler için de geçerlidir (Ek-2 Not 2); YMM tasdik ücretleri için <a href="/araclar/ymm-tasdik-ucreti-hesaplama">YMM Tasdik Ücreti Hesaplama</a> aracına bakın.</p>

<h2>KDV ve stopaj</h2>
<p>Serbest meslek faaliyeti olarak yürütülen muhasebe hizmeti genel oranda (%20) KDV'ye tabidir. Müşteri Gelir Vergisi Kanunu md. 94 kapsamında tevkifat yapmakla yükümlüyse (şirketler, bilanço veya işletme esasına göre defter tutan gerçek kişiler, serbest meslek erbabı gibi) KDV hariç brüt ücret üzerinden %20 gelir vergisi stopajı keser ve muhtasar beyannameyle öder. Kazancı basit usulde tespit edilenler tevkifat yapmaz. Apartman ve site yönetimi satırında stopaj kutusu varsayılan olarak kapalıdır; yönetimin tevkifat yükümlülüğü olup olmadığını kontrol ederek işaretleyin. Tek bir makbuzun ayrıntılı dökümü için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">Serbest Meslek Makbuzu Hesaplama</a> aracını kullanabilirsiniz.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Gelir, kurumlar, muhtasar, ÖTV ve KDV beyannamelerini meslek mensubuna imzalatan mükellefler, defter tutma ücreti dışında ayrıca beyanname imzalatma ücreti ödemez (Ek-1-C Not 1). Diğer beyanname ve hizmetlerin ücretleri Tablo II ve III'te ayrıca gösterilir.</li>
<li>Asgari ücret uygulamasında hizmetin yapıldığı yılın tarifesi esas alınır.</li>
<li>Tutarlar resmî tarifeden alınmıştır; son kontrol tarihi 02.12.2026. Yıl içinde değişiklik yapılırsa Resmî Gazete'deki metin esastır.</li>
</ul>

<h2>Yasal dayanak</h2>
<p><a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3568&amp;MevzuatTur=1&amp;MevzuatTertip=5">3568 sayılı Kanun</a> md. 46 ve tarifenin 1. maddesinde atıf yapılan 2/1/1990 tarihli Yönetmelik; 2026 Yılı Serbest Muhasebecilik, Serbest Muhasebeci Mali Müşavirlik ve Yeminli Mali Müşavirlik Asgari Ücret Tarifesi (<a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251217.htm">RG 17.12.2025/33110</a>, Ek-1-A Tablo I, Ek-1-B Tablo II ve III, Ek-1-C Notlar, Ek-2 ve notları).</p>
<p>Bu sayfa bilgilendirme amaçlıdır; tarifenin uygulanmasında Resmî Gazete'deki metin ve meslek odalarının ücret soru belgesi esastır. KDV: <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=3065&amp;MevzuatTur=1&amp;MevzuatTertip=5">3065 sayılı Kanun</a> md. 28; stopaj: <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=193&amp;MevzuatTur=1&amp;MevzuatTertip=4">193 sayılı Gelir Vergisi Kanunu</a> md. 94/2-b.</p>
HTML,
    'faq' => [
        ['q' => 'SMMM ücret tarifesindeki tutarlar KDV dahil mi?', 'a' => 'Evet. 2026 tarifesinin Ek-1-C Not 2 hükmüne göre tarifedeki ücretler aylık ve KDV dahildir. 3.864 TL\'lik ücretin KDV hariç karşılığı 3.220 TL\'dir.'],
        ['q' => 'İl grupları nasıl belirlenir?', 'a' => 'Tarifenin il grupları listesine göre. İstanbul, Ankara, İzmir, Bursa, Antalya gibi 18 il 1. gruptadır. Müşteri ile meslek mensubu farklı gruplardaysa işletmenin bulunduğu ilin ücreti uygulanır.'],
        ['q' => 'Kocaeli hangi il grubunda?', 'a' => 'Kocaeli, tarifenin il grupları listesinde 1. gruptadır; İstanbul, Ankara, İzmir, Bursa ve Sakarya da bu gruptadır. 2026 tarifesinde 1. grupta basit usul mükellefinin aylık defter tutma ücreti işçisizde 313 TL, işçilide 401 TL; işçisiz bir işletme defteri mükellefinde (hizmet, alım-satım) 1.145 TL\'dir (KDV dahil). Tüm illerin grubu sayfadaki il grupları tablosunun altında listelenir.'],
        ['q' => 'Basit usul mükellefi için asgari ücret ne kadar?', 'a' => 'Defter-beyan sistemindeki basit usul mükellefleri için aylık asgari ücret işçisizde 1. grupta 313 TL, diğer gruplarda 229 TL; işçilide 1. grupta 401 TL, diğer gruplarda 313 TL\'dir.'],
        ['q' => 'Muhasebe ücretinden stopaj kesilir mi?', 'a' => 'Müşteri GVK md. 94 kapsamında tevkifat sorumlusuysa KDV hariç brüt ücret üzerinden %20 stopaj keser. Kazancı basit usulde tespit edilenler stopaj yapmaz.'],
        ['q' => 'Şirket kuruluşu için SMMM asgari ücreti ne kadar?', 'a' => '2026 tarifesinin Tablo III-1 satırlarına göre limited şirket ve kooperatif kuruluşu 1. grupta 5.209 TL, 4. grupta 3.606 TL; anonim şirket kuruluşu 1. grupta 6.440 TL, 4. grupta 3.892 TL\'dir (KDV dahil). Araçta "Beyanname ve işlem ücretleri" kipini seçip ili ve kalemi girin.'],
        ['q' => 'Beyanname ücreti ayrıca alınır mı?', 'a' => 'Gelir, kurumlar, muhtasar, ÖTV ve KDV beyannamelerini defterini tutan meslek mensubuna imzalatan mükellef ayrıca beyanname imzalatma ücreti ödemez (Not 1). Defteri tutulmayan mükellefin beyannameleri için Tablo II ücretleri uygulanır; işletme defteri ve serbest meslek mükelleflerinde yıllık gelir vergisi beyannamesi ücreti %50 indirimlidir.'],
        ['q' => 'Apartman yönetiminde işçi sayısı nasıl belirlenir?', 'a' => 'Tarifenin Ek-1-C Not 8 hükmüne göre apartman ve site yönetimi için işçi sayısı, apartman ve sitelerde çalışan tüm görevlilerin sayısıdır. Kapıcı, temizlik, bahçe ve güvenlik görevlileri birlikte sayılarak işçi sütunu seçilir.'],
        ['q' => 'SMMM sürekli danışmanlık ücreti nasıl hesaplanır?', 'a' => 'Ek-2\'ye göre aylık ücret müşterinin önceki yıl net satışlarına göre belirlenir: 33.017.341 TL\'den azsa 6.497 TL, 88.053.387 TL\'ye kadar 7.785 TL, 660.496.659 TL\'yi aşarsa 25.014 TL. Yıllık 96 saati aşan her çalışma saati için 885 TL eklenir.'],
        ['q' => 'Tarifenin altında ücret alınabilir mi?', 'a' => 'Tarife asgari ücreti gösterir; notlarda sayılan indirimler (gayrifaal işletme, küçük ilçe, ilk kez gerçek usule geçiş, engelli müşteri) dışında altına inilemez. Taraflar daha yüksek ücret kararlaştırabilir.'],
    ],
    'settings' => [
        ['smmm_islem_tarifesi', $smIslem['tarife'], 'SMMM beyanname ve işlem ücretleri (JSON [[kod, tür, 1.-4. grup, en az, tablo], …]; tür 1 maktu, 2 saat, 3 %, 5 dilimli, 6 danışmanlık, 7 kredi, 8 kontrol, 9 SPK; Tablo II, III, Ek-2; RG 33110)', 86],
        ['smmm_danismanlik_ucretleri', $smIslem['danismanlik'], 'SMMM sürekli danışmanlık aylık ücretleri (JSON [[önceki yıl net satış üst sınırı, TL/ay], …, [null, TL/ay]]; Ek-2 1-A, ilk basamak sınırın altı)', 87],
        ['smmm_danismanlik_yillik_saat', '96', 'SMMM sürekli danışmanlık: ücrete dahil yıllık çalışma saati (Ek-2 1-A)', 88],
        ['smmm_danismanlik_ilave_saat_ucreti', '885', 'SMMM sürekli danışmanlık: yıllık saati aşan her saat için ilave (TL, Ek-2 1-A)', 89],
        ['smmm_fizibilite_dilimleri', $smIslem['dilimler']['fizibilite'], 'SMMM fizibilite raporu dilimleri (JSON [[kümülatif üst sınır, %], …, [null, %]]; Ek-2 7)', 90],
        ['smmm_kredi_aktif_dilimleri', $smIslem['dilimler']['kredi_aktif'], 'SMMM kredi tespiti A — aktif toplamı dilimleri (JSON [[kümülatif üst sınır, %], …]; Ek-2 11-A)', 91],
        ['smmm_kredi_tutar_dilimleri', $smIslem['dilimler']['kredi_tutar'], 'SMMM kredi tespiti B — kredi tutarı dilimleri (JSON [[kümülatif üst sınır, %], …]; Ek-2 11-B)', 92],
        ['smmm_kredi_esik', '26415', 'SMMM kredi tespiti: A + B bu tutarı aşmazsa yüksek olan, aşarsa taraflarca seçilen uygulanır (TL, Ek-2 11)', 93],
        ['smmm_sgk_iliksizlik_dilimleri', $smIslem['dilimler']['sgk'], 'SMMM SGK ilişiksizlik incelemesi dilimleri (JSON [[kümülatif üst sınır, %], …]; Ek-2 12)', 94],
        ['smmm_dernek_denetim_dilimleri', $smIslem['dilimler']['dernek'], 'SMMM dernek/vakıf (iktisadi işletmesi olan) denetimi: maktu üstü gelir dilimleri (JSON; Ek-2 9-B)', 95],
        ['smmm_spk_denetim_saat', '96', 'SMMM SPK ve diğer kuruluş denetimi: standart saat ücretinin tam uygulandığı saat (Ek-2 10)', 96],
        ['smmm_spk_asan_saat_orani', '50', 'SMMM SPK denetimi: saat sınırını aşan saatlerde standart ücretin en az %\'si (Ek-2 10)', 97],
        ['smmm_ayni_sermaye_ilave_orani', '50', 'SMMM tarifesi: ayni sermaye artırımında ilave (%, Ek-1-C Not 3.9)', 98],
        ['smmm_beyanname_indirim_orani', '50', 'SMMM tarifesi: Tablo I-1/I-2 mükelleflerinin II-1-A beyanname ücreti indirimi (%, Ek-1-C Not 4.1)', 99],
        ['smmmucret_tarife', require __DIR__ . '/tarife.php', 'SMMM asgari ücret tarifesi, defter tutma (JSON, aylık KDV dahil TL): satır => 4 il grubu × [işçisiz, 1-3, 4-9, 10-49, 50+]; basit_* => 4 grup. Kaynak: RG 17.12.2025/33110 Ek-1-A, Ek-1-B', 80],
        ['smmm_ilave_oranlari', '[["coklukdv",10],["isyeri",25],["disticaret",10],["enflasyon",25],["teknokent",10]]', 'SMMM tarifesi ilave oranları (JSON [[anahtar, %], …]: coklukdv Not 3.2, isyeri 3.3, disticaret 3.5, enflasyon 3.7, teknokent 3.8)', 81],
        ['smmm_sube_ilave_orani', '20', 'SMMM tarifesi: her şube için ilave (%, Not 3.1)', 82],
        ['smmm_sube_ilave_tavani', '60', 'SMMM tarifesi: şube ilavesinin üst sınırı (%, Not 3.1)', 83],
        ['smmm_koop_uye_basamagi', '50', 'SMMM tarifesi: kooperatifte ilavesiz üye sayısı ve basamak genişliği (Not 3.4)', 84],
        ['smmm_koop_ilave_orani', '10', 'SMMM tarifesi: kooperatifte her ilave üye basamağı için ilave (%, Not 3.4)', 85],
    ],
];
