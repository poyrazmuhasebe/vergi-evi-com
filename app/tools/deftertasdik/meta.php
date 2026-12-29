<?php
declare(strict_types=1);

return [
    'slug' => 'defter-tasdik-ucreti-hesaplama',
    'name' => 'Defter Tasdik Ücreti Hesaplama',
    'menu_label' => 'Defter Tasdik Ücreti',
    'short_desc' => 'Noterde açılış, ara ve kapanış tasdikinin ücreti: defter türü ve sayfa sayısına göre harç, noter ücreti, yazı, onaylama ve KDV.',
    'category' => 'ticari-hesaplamalar',
    'icon' => 'book',
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Defterin türünü, tasdik türünü ve sayfa sayısını seçin; noterde ödeyeceğiniz tutarı kalem kalem görün. Birden çok defteri aynı hesapta toplayabilirsiniz.',
    'content' => <<<'HTML'
<h2>Defter tasdik ücreti nasıl hesaplanır?</h2>
<p>Noterin makbuzunda beş kalem bulunur. Tarife her noterde aynıdır; yalnız yazı ücretinin sayfa sayısı değişebilir.</p>
<table>
<thead><tr><th>Kalem</th><th>Nasıl bulunur?</th></tr></thead>
<tbody>
<tr><td>Harç</td><td>Defter türüne göre maktu tutar. Açılışta sayfaların mühürlenmesi için ayrıca harç alınır: 100 sayfaya kadar bir tutar, 100'den sonraki her 50 sayfa ve fazlası için bir tutar daha.</td></tr>
<tr><td>Noter ücreti</td><td>Harcın %30'u; tarifedeki en az tutarın altına inmez.</td></tr>
<tr><td>Yazı ücreti</td><td>Tasdik şerhinin sayfa sayısı × sayfa ücreti. Türkiye Noterler Birliği'nin fiyat tablosu açılış ve ara tasdiki 4, kapanışı 2 sayfadan hesaplar.</td></tr>
<tr><td>Onaylama ücreti</td><td>Açılışta ilk 100 sayfa için bir tutar, sonraki her 100 sayfa için ek tutar; artan sayfa 50'den azsa alınmaz. Ara tasdikte ve kapanışta sabittir.</td></tr>
<tr><td>KDV</td><td>Noter, yazı ve onaylama ücretinin %20'si. Harca KDV eklenmez.</td></tr>
</tbody>
</table>
<p>2026 tarifesiyle 300 sayfalık bir envanter defterinin açılışında harç 732,00 + 5 × 187,40 = 1.669,00 TL'dir. Noter ücreti 500,70 TL, yazı ücreti 322,72 TL, onaylama ücreti 25,21 + 2 × 9,45 = 44,11 TL, KDV 173,51 TL tutar. Toplam 2.710,04 TL ödenir.</p>
<p>100 sayfayı bir sayfa bile aşan defter bir üst basamaktan ücretlendirilir: 101 sayfalık envanter defteri, 100 sayfalık olandan 254,86 TL pahalıdır. Defteri 100, 150 ya da 200 sayfa hazırlamak bu farkı önler.</p>

<h2>Hangi defter notere götürülür?</h2>
<p><strong>Şahıs işletmesi ve serbest meslek erbabı işletme defteri ya da serbest meslek kazanç defteri için notere gitmez.</strong> Bu defterler Defter Beyan Sistemi'nde tutulur, açılış ve kapanış onayını Gelir İdaresi elektronik yapar. e-Defter'de de yevmiye ve kebir için berat, noter onayının yerine geçer. Bugün notere şunlar gider:</p>
<ul>
<li>Envanter defterini kâğıt tutan e-Defter mükellefi</li>
<li>Yönetim kurulu ya da müdürler kurulu karar defterini kâğıt tutan şirket</li>
<li>Pay defteri veya genel kurul defteri dolan şirket</li>
<li>Defterini kâğıt tutan, kurumlar vergisinden muaf kooperatif</li>
<li>Karar defterini notere mühürletmesi gereken site ve apartman yönetimi</li>
</ul>
<table>
<thead><tr><th>Kâğıt defter</th><th>Açılış</th><th>Kapanış</th></tr></thead>
<tbody>
<tr><td>Yevmiye</td><td>Her yıl</td><td>Haziran sonuna kadar</td></tr>
<tr><td>Kebir, envanter</td><td>Her yıl</td><td>Yok</td></tr>
<tr><td>Yönetim kurulu karar defteri; ayrı tutuluyorsa müdürler kurulu karar defteri</td><td>Her yıl</td><td>Ocak sonuna kadar</td></tr>
<tr><td>Pay defteri, genel kurul toplantı ve müzakere defteri</td><td>Bir kez; dolunca yenisi</td><td>Yok</td></tr>
</tbody>
</table>
<p>Yetkili noter, işyerinin bulunduğu yerdeki noterdir; başka ildeki noter seçilemez. Şirket defterlerini <a href="/rehber/elektronik-pay-ve-karar-defteri-etds">elektronik defter sisteminde</a> açanlar bu defterler için noter onayı yaptırmaz. Tacirler noterde ticaret sicili tasdiknamesini gösterir.</p>
<p>Kooperatif defterinin tasdiki harçtan muaftır, harca bağlı noter ücreti de alınmaz; yazı ve onaylama ücreti ile KDV ödenir. Formda kooperatif seçeneğini kullanın. Kuruluş aşamasındaki tasdikten de harç alınmaz. Anonim, limited şirket ve kooperatifte bu onayı ticaret sicili müdürlüğü yapar; odanın defter tasdik bedeli <a href="/araclar/sirket-kurulus-masrafi-hesaplama">şirket kuruluş masrafı</a> aracındadır.</p>

<h2>2027 defterleri için son günler</h2>
<ul>
<li>Yeni deftere başlayacaksanız açılış tasdiki 31 Aralık 2026 Perşembe gününe kadar yaptırılır.</li>
<li>2026 defterinin boş sayfalarını 2027'de kullanacaksanız ara tasdik Ocak 2027'de yaptırılır.</li>
<li>2026 karar defterinin kapanışı Ocak sonuna kadardır. 31 Ocak 2027 pazara geldiği için işi 29 Ocak Cuma gününe kadar bitirin.</li>
<li>Kâğıt tutulan 2026 yevmiye defterinin kapanışı 30 Haziran 2027'ye kadardır.</li>
<li>İşe yeni başlayan ya da sınıf değiştiren, defterini o tarihten önce tasdik ettirir. <a href="/rehber/bilanco-esasina-gecis-2027">2027'de bilanço esasına geçenler</a> için bu, yıl bitmeden demektir.</li>
</ul>

<h2>Tasdik süresi kaçırılırsa</h2>
<p>Süreden sonraki bir ay içinde yaptırılan tasdik ikinci derece usulsüzlüktür. Bir ay da geçerse defter tasdik ettirilmemiş sayılır; ceza birinci dereceye çıkar ve bu, re'sen takdir sebebidir. Tutarlar bu sayfadaki ceza tablosundadır.</p>
<p>Türk Ticaret Kanunu'nun aradığı açılış ya da kapanış onayını yaptırmayana ayrıca idari para cezası uygulanır: 2026'da 88.997 TL, 2027'de 113.764 TL.</p>

<h2>Aralık'ta mı, Ocak'ta mı daha ucuz?</h2>
<p>Harç ve ücret, noterde işlem yapılırken peşin ödenir (Harçlar Kanunu md. 49); bu yüzden defterin yılı değil, işlem günü yürürlükte olan tarife uygulanır. 2027 defterini Aralık 2026'da tasdik ettiren 2026 tarifesini öder; Ocak'taki ara tasdik ve kapanışa 2027 tarifesi uygulanır. 2027 noterlik ücretleri belli oldu:</p>
<table>
<thead><tr><th>Ücret</th><th>2026</th><th>2027</th></tr></thead>
<tbody>
<tr><td>Harca bağlı noter ücreti</td><td>%30, en az 58,82 TL</td><td>%30, en az 77,64 TL</td></tr>
<tr><td>Yazı ücreti, sayfa başına</td><td>80,68 TL</td><td>106,50 TL</td></tr>
<tr><td>Açılış onaylama, ilk 100 sayfa</td><td>25,21 TL</td><td>33,28 TL</td></tr>
<tr><td>Açılış onaylama, sonraki her 100 sayfa</td><td>9,45 TL</td><td>12,47 TL</td></tr>
<tr><td>Ara tasdik ve kapanış onaylama</td><td>9,45 TL</td><td>12,47 TL</td></tr>
</tbody>
</table>
<p>Toplamın büyük kısmı harçtır. {{yeniyil:defter-tasdik-2027}} Vekâletname ve araç satışı gibi işlemler için <a href="/araclar/noter-ucreti-hesaplama">noter ücreti hesaplama</a> aracını kullanın.</p>

<h2>Yasal dayanak</h2>
<p>Tasdik ve süreler: <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=213&amp;MevzuatTur=1&amp;MevzuatTertip=4">213 sayılı Vergi Usul Kanunu</a> md. 30, 220-226 ve 352; <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=6102&amp;MevzuatTur=1&amp;MevzuatTertip=5">6102 sayılı Türk Ticaret Kanunu</a> md. 64 ve 562; Ticari Defterlere İlişkin Tebliğ (<a href="https://www.resmigazete.gov.tr/eskiler/2012/12/20121219-16.htm">RG 19.12.2012/28502</a>); Defter Beyan Sistemi için VUK Genel Tebliği (Sıra No: 486) md. 9; e-Defter için Elektronik Defter Genel Tebliği (Sıra No: 1). Usulsüzlük cezaları: VUK Genel Tebliği (Sıra No: 588, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231M5-31.pdf">RG 31.12.2025/33124</a> 5. mük.).</p>
<p>Harç: <a href="https://www.mevzuat.gov.tr/mevzuat?MevzuatNo=492&amp;MevzuatTur=1&amp;MevzuatTertip=5">492 sayılı Harçlar Kanunu</a>'na bağlı (2) sayılı tarife, II-4; Harçlar Kanunu Genel Tebliği (Seri No: 98, <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251231.htm">RG 31.12.2025/33124</a> 5. mük.); kooperatifler için 1163 sayılı Kooperatifler Kanunu md. 93 ve Adalet Bakanlığı Teftiş Kurulu'nun <a href="https://teftis.adalet.gov.tr/Resimler/SayfaDokuman/922021112627Noter.pdf">noterlik tavsiyeleri</a> md. 99. Site ve apartman karar defteri: 634 sayılı Kat Mülkiyeti Kanunu md. 32. Ücretler: Noterlik Ücret Tarifesi md. 1, 3 ve 9 (2026 tarifesi: <a href="https://www.resmigazete.gov.tr/eskiler/2025/12/20251230.htm">RG 30.12.2025/33123</a>; 2027 tarifesi: <a href="https://www.resmigazete.gov.tr/ilanlar/eskiilanlar/2026/12/20261223-4-1.pdf">RG 23.12.2026/33469</a>). Hesap, Türkiye Noterler Birliği'nin 25.11.2026 tarihli defter onaylama fiyat tablosuyla karşılaştırıldı. Son kontrol: 26.12.2026.</p>
HTML,
    'faq' => [
        ['q' => '2026\'da 100 sayfalık defterin noter tasdiki ne kadar?', 'a' => 'Bilanço esasına göre tutulan defterlerde ve serbest meslek kazanç defterinde açılış tasdiki 1.667,90 TL, işletme, karar ve pay defteri gibi diğer defterlerde 1.471,24 TL\'dir. Tutara harç, noter ücreti, yazı ücreti, onaylama ücreti ve KDV dahildir.'],
        ['q' => 'Ara tasdik ile kapanış tasdiki aynı şey mi?', 'a' => 'Hayır. Ara tasdik, dolmamış defteri yeni yılda da kullanmak için Ocak ayında yaptırılır. Kapanış tasdiki biten yılın yevmiye ve karar defterine yapılır. 2026\'da bilanço esasındaki defter için ara tasdik 1.394,12 TL, kapanış 1.200,49 TL\'dir.'],
        ['q' => 'e-Defter kullanan şirket defter tasdiki için notere gider mi?', 'a' => 'Yevmiye ve kebir için gitmez; e-Defter beratı noter onayının yerine geçer. Envanter ve karar defteri kâğıt tutuluyorsa bunlar tasdik ettirilir.'],
        ['q' => 'İşletme defteri notere tasdik ettirilir mi?', 'a' => 'Defter Beyan Sistemi\'nde tutulan işletme defteri ve serbest meslek kazanç defteri notere götürülmez. Açılış ve kapanış onayını Gelir İdaresi Başkanlığı sistemde elektronik olarak yapar.'],
        ['q' => 'Pay defteri her yıl tasdik edilir mi?', 'a' => 'Hayır. Pay defteri ile genel kurul toplantı ve müzakere defteri, boş yaprağı kaldıkça ilk açılış onayıyla kullanılır. Defter dolunca yenisi tasdik ettirilir.'],
        ['q' => 'Noterler defter tasdikinde farklı ücret alabilir mi?', 'a' => 'Harç ve ücret tarifesi bütün noterlerde aynıdır. Fark, tasdik şerhinin kaç sayfa sayıldığından doğabilir; yazı ücreti sayfa başına alınır. Kesin tutar noterin verdiği makbuzdadır.'],
    ],
    'settings' => [
        ['defter_tasdik_harci', '{"isletme":587.40,"serbest":732.00,"bilanco":732.00,"muhur":187.40}', 'Defter tasdik harcı (492 s. HK (2) s. tarife II-4) — JSON: işletme ve diğer defterler, serbest meslek kazanç, bilanço esası (defter başına TL) ve açılışta mühürleme (100 sayfaya kadar; üstünde her 50 sayfa).', 89],
        ['defter_onaylama_ucreti', '{"ilk":25.21,"ek":9.45,"ara":9.45}', 'Defter onaylama ücreti (Noterlik Ücret Tarifesi md. 9) — JSON: açılışta ilk 100 sayfa, sonraki her 100 sayfa, ara ve kapanış (TL).', 89],
    ],
];
