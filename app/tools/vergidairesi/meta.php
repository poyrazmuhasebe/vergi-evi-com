<?php
declare(strict_types=1);

return [
    'slug' => 'vergi-dairesi-kodlari',
    'name' => 'Vergi Dairesi Kodları',
    'category' => 'dogrulama-araclari',
    'icon' => 'search',
    // Kodların tamamı GİB "Defterdarlık ve Vergi Daireleri Listesi" (18.06.2026) ile karşılaştırıldı.
    'status' => 'live',
    'is_active' => 1,
    'intro' => 'Şirketin ya da kişinin kendine ait bir vergi dairesi kodu yoktur: Gelir İdaresi Başkanlığı altı haneli kodu daireye verir, bu yüzden şirketinizin kodu bağlı olduğu vergi dairesinin kodudur. Dairenizin adı vergi levhasında, İnteraktif Vergi Dairesi\'ndeki mükellef bilgilerinde ve faturalarda yazar; o adı, ili ya da kodun ilk üç hanesini (il plakası) aşağıya yazarak kodu bulun.',
    'content' => <<<'HTML'
<h2>Vergi dairesi kodu nedir?</h2>
<p>Gelir İdaresi Başkanlığı (GİB) her vergi dairesine altı haneli bir kod verir. Kodun ilk üç hanesi dairenin bulunduğu ilin plaka numarasıdır: Adana'daki daireler <code>001</code>, Ankara'dakiler <code>006</code>, İstanbul'dakiler <code>034</code> ile başlar. Son üç hane aynı ildeki daireleri birbirinden ayırır. Örneğin Kadıköy Vergi Dairesinin kodu <strong>034272</strong>, Çankaya Vergi Dairesininki <strong>006257</strong>'dir.</p>
<p>Kod; e-Beyanname'de mükellefin bağlı olduğu dairenin seçilmesinde, muhasebe ve bordro programlarındaki mükellef kartlarında, banka veya aracı kurum aracılığıyla yapılan vergi ödemelerinde ve vergi dairesine verilen dilekçe ve bildirimlerde kullanılır. Vergi levhasında ve GİB İnteraktif Vergi Dairesi'ndeki mükellef bilgilerinde dairenin adı ile birlikte yer alır.</p>

<h2>Araç nasıl kullanılır?</h2>
<ol>
<li><strong>Ad, kod ya da il yazın.</strong> "kadıköy", "Çankaya", "034272" ya da yalnız "272" yazabilirsiniz. Türkçe karakter ve büyük-küçük harf farkı aranmaz; "CANKAYA", "çankaya" ve "Cankaya" aynı sonucu verir. Birden çok sözcük yazarsanız hepsini içeren kayıtlar listelenir ("ihtisas izmir" gibi).</li>
<li><strong>İl seçin.</strong> İl kutusu sonuçları tek ile daraltır; arama kutusuyla birlikte kullanılabilir.</li>
<li><strong>Sonuçlar sayfa sayfa gelir.</strong> Her sayfada en fazla 50 daire gösterilir; sayfa bağlantılarıyla ilerleyebilirsiniz. Tarayıcınızda JavaScript kapalıysa "Ara" düğmesi aynı aramayı sunucuda yapar.</li>
</ol>
<p>Kodun yalnız ilk üç hanesini (ör. <code>035</code>) ya da plaka numarasını (ör. 35) yazmak, o ildeki tüm daireleri kod sırasıyla getirir. Üç haneli bir sayı kodun başında veya sonunda aranır; kodun ortasındaki rakamlar eşleşme sayılmaz. Sözcükler kelime başından eşleşir: "kadı" Kadıköy'ü bulur, kelimenin ortasındaki harfler eşleşme sayılmaz.</p>

<h2>Liste neyi kapsar?</h2>
<p>Listede GİB'in 859 vergi dairesi müdürlüğü (ihtisas, kurumlar, veraset ve harçlar, nakil vasıtaları gibi özel görevli daireler dahil) ile vergi dairesi ve tahsil dairesi sıfatı bulunan Eskişehir Defterdarlığı yer alır; 81 ilin tamamı listededir. Adlar kısaltılarak "… Vergi Dairesi" biçiminde yazılmıştır (resmî adı "… Vergi Dairesi Müdürlüğü"). Bazı ilçelerdeki işlemler vergi dairesi müdürlüğüne ya da Eskişehir'de defterdarlığa bağlı şubelerce yürütülür. Şubeler ayrı kod taşımaz, bağlı oldukları müdürlüğün koduyla işlem görür; bu yüzden listede ayrıca yer almazlar.</p>
<ul>
<li><strong>Kapanmış ya da birleşmiş daireler:</strong> Kapatılan bir dairenin mükellefleri başka bir daireye devredilir ve yeni beyanlar devralan dairenin koduyla verilir. Adalar ve Kocamustafapaşa vergi daireleri GİB listesinde müdürlük olarak yer alır, ama İstanbul'daki resmî listelerde tasfiye sürecinde görünür; tabloda bu iki satırda not vardır.</li>
<li><strong>Aynı adlı daireler:</strong> Selçuk (İzmir ve Konya) ile Ereğli (Konya ve Zonguldak) gibi aynı adı taşıyan dairelerde il sütununa ve satırdaki nota bakın.</li>
</ul>

<h2>Örnek</h2>
<p>İstanbul Kadıköy'de faaliyet gösteren bir şirketin muhtasar ve prim hizmet beyannamesi hazırlanırken mükellef kartındaki daire kodu boş bırakılmış olsun. Arama kutusuna "kadikoy" yazıldığında <strong>034272 – Kadıköy Vergi Dairesi (İstanbul)</strong> çıkar. Şirket kurumlar vergisi mükellefi olarak Anadolu Kurumlar Vergi Dairesine kayıtlıysa doğru kod o dairenin kodudur; il kutusunda İstanbul seçilip "kurumlar" yazıldığında İstanbul'daki kurumlar vergi daireleri ve kodları listelenir. Hangi daireye bağlı olduğunuzu kodla değil, vergi levhanızdaki daire adıyla belirleyin; kod yalnızca o adın karşılığıdır.</p>

<h2>Dikkat edilmesi gerekenler</h2>
<ul>
<li>Mükellefin bağlı olduğu daire, adresine ve mükellefiyet türüne göre belirlenir. Aynı ilçede birden çok daire bulunabilir; ilçe adını taşıyan daire her zaman sizin daireniz değildir.</li>
<li>Adres değişikliğiyle başka bir daireye nakil yapıldığında yeni beyanlar yeni dairenin koduyla verilir. Eski dönemlere ait düzeltme beyannamelerinde hangi dairenin yetkili olduğunu nakil tarihine göre kontrol edin.</li>
<li>Vergi dairesi kodu ile vergi kimlik numarası (VKN) farklı şeylerdir. VKN mükellefe, kod daireye aittir. VKN'nin biçim kontrolü için <a href="/araclar/vkn-dogrulama">VKN doğrulama</a> aracını kullanabilirsiniz.</li>
<li>Dairelerin telefon ve servis numaraları için <a href="/kurum-numaralari">kurum numaraları</a> sayfasına bakabilirsiniz.</li>
</ul>

<h2>Kaynak ve güncellik</h2>
<p>Kaynak: Gelir İdaresi Başkanlığı, "Defterdarlık ve Vergi Daireleri Listesi" (18.06.2026), gib.gov.tr › Yardım ve Kaynaklar › Yararlı Bilgiler › Vergi Dairesi Kodları. GİB listesinde kod 5 hanelidir ("muhasebe birim kodu", ör. 34272); beyanname ve muhasebe programlarında kullanılan 6 haneli biçim başına 0 eklenerek elde edilir (034272). Bu araçtaki 860 kaydın tamamı resmî listeyle kod, il ve ad bakımından karşılaştırılmıştır. Daire açılışı, kapanışı ve birleşmeleri için GİB duyurularını takip edin. Son kontrol tarihi: 24.11.2026.</p>
HTML,
    'faq' => [
        ['q' => 'Vergi dairesi kodu ne demek?', 'a' => 'Gelir İdaresi Başkanlığının her vergi dairesine verdiği altı haneli kimlik numarasıdır. e-Beyanname, muhasebe ve bordro programları ve banka aracılığıyla yapılan vergi ödemelerinde dairenin kendisini belirtmek için kullanılır.'],
        ['q' => 'Şirketimin vergi dairesi kodu nedir?', 'a' => 'Şirketin kendine ait bir vergi dairesi kodu yoktur; bağlı olduğu vergi dairesinin kodu kullanılır. Dairenin adını vergi levhasından ya da İnteraktif Vergi Dairesi\'nden öğrenip bu listede aratın. Kurumlar vergisi mükellefleri ilçedeki daireye değil, bir kurumlar vergi dairesine bağlı olabilir.'],
        ['q' => 'Vergi dairesi kodu nerede yazar?', 'a' => 'Belgelerde çoğunlukla kodun kendisi değil dairenin adı yazar: vergi levhasında, İnteraktif Vergi Dairesi\'ndeki mükellef bilgilerinde ve faturalarda. Kodu bu adla listeden bulursunuz. GİB listesinde kod 5 hanelidir (34272); programlarda başına 0 eklenmiş 6 haneli biçim (034272) kullanılır.'],
        ['q' => 'Vergi dairesi kodu sorgulama nasıl yapılır?', 'a' => 'Arama kutusuna daire adını, ili ya da kodun bir kısmını yazın. Kodun ilk üç hanesini (ör. 026) yazmak o ildeki tüm daireleri getirir; il kutusu sonuçları tek ile daraltır.'],
        ['q' => 'Vergi dairesi kodunun ilk üç hanesi neyi gösterir?', 'a' => 'Dairenin bulunduğu ilin plaka numarasını. 001 Adana, 006 Ankara, 034 İstanbul, 035 İzmir. Arama kutusuna yalnız bu üç haneyi yazarsanız o ildeki tüm daireler listelenir.'],
        ['q' => 'Vergi dairemin kodunu nereden öğrenirim?', 'a' => 'Bağlı olduğunuz dairenin adı vergi levhasında ve GİB İnteraktif Vergi Dairesi\'ndeki mükellef bilgilerinde yazar. Adı bu araçta aratarak kodu bulabilirsiniz; örneğin Kadıköy Vergi Dairesinin kodu 034272\'dir.'],
        ['q' => 'Vergi dairesi kodu ile vergi numarası aynı şey mi?', 'a' => 'Hayır. Vergi kimlik numarası (VKN) 10 hanelidir ve mükellefe aittir; vergi dairesi kodu 6 hanelidir ve mükellefin bağlı olduğu daireyi gösterir.'],
        ['q' => 'Kapanan bir vergi dairesinin kodu kullanılabilir mi?', 'a' => 'Kapatılan ya da tasfiye edilen dairenin mükellefleri başka bir daireye devredilir; yeni beyanlar devralan dairenin koduyla verilir. Devralan daireyi GİB duyurusundan veya güncel vergi levhanızdan öğrenin.'],
        ['q' => 'Vergi dairesi şubelerinin ayrı kodu var mı?', 'a' => 'Hayır. Şubeler ayrı kod taşımaz; bağlı oldukları vergi dairesi müdürlüğünün (Eskişehir\'de Eskişehir Defterdarlığının, 026250) koduyla işlem görür. Şubenin bağlı olduğu müdürlüğü vergi levhanızdan görebilirsiniz.'],
    ],
];
