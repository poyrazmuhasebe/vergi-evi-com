<?php
declare(strict_types=1);

/*
 * Kategori sayfalarının giriş içeriği (tool_categories.content; kategori sayfasında araç kartlarının altında gösterilir).
 * Mevcut kurulumlara migration 0036 yalnız içerik boşsa yazar; sonra Yönetim → Kategoriler'den düzenlenir.
 * Metinlerde oran ve tutar yazılmaz (yıllık değişen değerler araç ve oran sayfalarında, kaynaklarıyla birlikte tutulur).
 * Dönüş: kategori slug => HTML
 */
return [
    'vergi-hesaplamalari' => <<<'HTML'
<h2>Vergi hesaplama araçları hakkında</h2>
<p>Bu bölümdeki araçlar katma değer vergisi, gelir ve kurumlar vergisi, stopaj, damga vergisi, gayrimenkul ve taşıt vergileri ile vergi cezaları gibi konularda tutarı adım adım hesaplar. Her araç seçilen dönemde yürürlükte olan oran ve tarifeyi kullanır; kullanılan değer, formül ve mevzuat dayanağı aracın sayfasında yazılıdır.</p>
<h2>Alt başlıklar</h2>
<ul>
<li><strong>KDV ve tevkifat:</strong> <a href="/araclar/kdv-hesaplama">KDV hesaplama</a>, <a href="/araclar/kdv-tevkifat-hesaplama">tevkifat hesaplama</a>, <a href="/araclar/tevkifat-kodu-bul">tevkifat kodları</a>, toplu ya da iki bilinmeyenli KDV hesapları ve ödenecek ya da devreden KDV için <a href="/araclar/kdv-beyannamesi-hesaplama">KDV beyannamesi hesaplama</a>; yurt dışından hizmet alımında <a href="/araclar/kdv2-sorumlu-sifatiyla-hesaplama">KDV-2 sorumlu sıfatıyla KDV</a>.</li>
<li><strong>Gelir ve kurumlar vergisi:</strong> <a href="/araclar/gelir-vergisi-hesaplama">gelir vergisi hesaplama</a>, <a href="/araclar/gelir-vergisi-dilimleri">vergi dilimi hesaplama</a>, kira geliri, geçici vergi, kurumlar vergisi ve kâr dağıtımı; iki yapının vergi yükünü yan yana gösteren <a href="/araclar/sahis-limited-karsilastirma">şahıs mı limited mi karşılaştırması</a>.</li>
<li><strong>Stopaj ve belgeler:</strong> <a href="/araclar/stopaj-hesaplama">stopaj hesaplama</a>, serbest meslek makbuzu ve kira stopajı.</li>
<li><strong>Gayrimenkul ve taşıt:</strong> emlak vergisi, değerli konut vergisi, <a href="/araclar/tapu-harci-hesaplama">tapu harcı</a>, değer artış kazancı, veraset ve intikal vergisi, MTV ve ÖTV.</li>
<li><strong>İthalat:</strong> <a href="/araclar/gumruk-vergisi-hesaplama">gümrük vergisi hesaplama</a> ile gümrük vergisi, KKDF, ÖTV ve ithalde KDV.</li>
<li><strong>Diğer vergiler ve süreler:</strong> döviz alımında <a href="/araclar/kambiyo-vergisi-hesaplama">kambiyo vergisi</a>, otel faturasında <a href="/araclar/konaklama-vergisi-hesaplama">konaklama vergisi</a> ve tebliğ tarihi ile dava, uzlaşma ve ödeme süreleri için <a href="/araclar/e-tebligat-sure-hesaplama">e-Tebligat süre hesaplama</a>.</li>
<li><strong>Ceza, muafiyet ve defter:</strong> vergi cezası, esnaf muafiyeti, engellilik indirimi ve işletme hesabı ile bilanço esası arasındaki geçiş için <a href="/araclar/defter-tutma-usulu-tespiti">defter tutma usulü tespiti</a>.</li>
</ul>
<p>Yıllık tarifeler ve geçmiş dönem değerleri için <a href="/oranlar/gelir-vergisi-dilimleri">gelir vergisi dilimleri</a> ve <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a> sayfalarına bakabilirsiniz.</p>
<h2>Sık sorulan sorular</h2>
<h3>Vergi araçları hangi yılın oranlarını kullanır?</h3>
<p>Araçlar varsayılan olarak bugünkü tarihte yürürlükte olan oranları kullanır. Yeni yılın oranları yayımlandıktan sonra bazı araçlarda formdaki "Hesap yılı" alanından başka bir yıl seçilebilir.</p>
<h3>Sonuçlar resmî midir?</h3>
<p>Hayır. Sonuçlar bilgilendirme amaçlıdır; beyanname ve ödeme gibi resmî işlemler Gelir İdaresi Başkanlığının kendi sistemlerinden yapılır.</p>
HTML,

    'bordro-sgk-tazminat' => <<<'HTML'
<h2>Bordro, SGK ve tazminat araçları hakkında</h2>
<p>Bu bölümdeki araçlar ücret bordrosu, sosyal güvenlik primleri, işten ayrılışta ödenen tazminatlar, emeklilik ve çeşitli ödenekler için hesap yapar. Asgari ücret, prime esas kazanç sınırları ve kıdem tazminatı tavanı gibi değerler seçilen dönemdeki resmî tutarlardan alınır ve aracın sayfasında gösterilir.</p>
<h2>Alt başlıklar</h2>
<ul>
<li><strong>Maaş ve bordro:</strong> <a href="/araclar/maas-hesaplama">brütten nete maaş hesaplama</a>, <a href="/araclar/netten-brute-maas-hesaplama">netten brüte maaş hesaplama</a>, <a href="/araclar/asgari-ucret-hesaplama">asgari ücret hesaplama</a>, işveren maliyeti, fazla mesai, <a href="/araclar/saatlik-ucret-hesaplama">saatlik ücret hesaplama</a> ve yemek-yol istisnası.</li>
<li><strong>Tazminat ve işten çıkış:</strong> <a href="/araclar/kidem-tazminati-hesaplama">kıdem tazminatı hesaplama</a>, <a href="/araclar/ihbar-tazminati-hesaplama">ihbar tazminatı hesaplama</a>, yıllık izin, hepsini tek hesapta toplayan <a href="/araclar/isten-cikis-hesaplama">işten çıkış hesaplama</a> ve <a href="/araclar/sgk-isten-cikis-kodlari">SGK işten çıkış kodları</a>.</li>
<li><strong>SGK ve Bağ-Kur:</strong> SGK primi, Bağ-Kur primi, <a href="/araclar/gss-primi-hesaplama">GSS primi hesaplama</a>, SGK teşvikleri, borçlanma ve inşaat ile ihale işlerinde <a href="/araclar/asgari-iscilik-hesaplama">asgari işçilik hesaplama</a>.</li>
<li><strong>Emeklilik:</strong> <a href="/araclar/emeklilik-hesaplama">emeklilik hesaplama</a>, emekli maaşı, emekli ve memur zammı, <a href="/araclar/emekli-ikramiyesi-hesaplama">memur emekli ikramiyesi</a> ve BES devlet katkısı.</li>
<li><strong>Ödenekler:</strong> <a href="/araclar/issizlik-maasi-hesaplama">işsizlik maaşı</a>, rapor parası, kısa çalışma ödeneği, <a href="/araclar/dogum-izni-hesaplama">doğum izni hesaplama</a> ve evlilik, ölüm ve babalık izni için <a href="/araclar/mazeret-izni-hesaplama">mazeret izni hesaplama</a>.</li>
</ul>
<p>Dönemlere göre tutarlar için <a href="/oranlar/asgari-ucret">asgari ücret</a>, <a href="/oranlar/sgk-taban-tavan">SGK taban ve tavan</a> ve <a href="/oranlar/kidem-tazminati-tavani">kıdem tazminatı tavanı</a> sayfalarına bakabilirsiniz.</p>
<h2>Sık sorulan sorular</h2>
<h3>Bordro araçları hangi yılın tutarlarını kullanır?</h3>
<p>Araçlar hesap tarihinde yürürlükte olan asgari ücret, gelir vergisi tarifesi ve SGK oranlarını kullanır. Yeni yılın değerleri resmî olarak yayımlandığında güncellenir.</p>
<h3>Sonuçlar bordronun yerine geçer mi?</h3>
<p>Hayır. Sonuçlar bilgilendirme amaçlıdır; iş sözleşmesindeki ek ödemeler ve özel durumlar sonucu değiştirebilir.</p>
HTML,

    'faiz-ve-gecikme' => <<<'HTML'
<h2>Faiz ve gecikme araçları hakkında</h2>
<p>Bu bölümdeki araçlar vergi ve SGK borçlarında gecikme zammı, tecil faizi ve yapılandırma tutarlarını, alacaklarda yasal ve ticari faizi, kredi ve mevduat hesaplarını gösterir. Dönem içinde değişen oranlar her dönem için ayrı ayrı uygulanır ve hesap dökümünde gösterilir.</p>
<h2>Alt başlıklar</h2>
<ul>
<li><strong>Vergi ve SGK borçları:</strong> <a href="/araclar/gecikme-zammi-hesaplama">gecikme zammı hesaplama</a>, <a href="/araclar/tecil-faizi-hesaplama">tecil faizi hesaplama</a>, <a href="/araclar/yapilandirma-hesaplama">yapılandırma hesaplama</a>, SGK borcu taksitlendirme ve pişmanlık zammı.</li>
<li><strong>Alacak faizi:</strong> <a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a>, <a href="/araclar/adat-hesaplama">adat hesaplama</a> ve basit ya da bileşik faiz.</li>
<li><strong>Banka ürünleri:</strong> <a href="/araclar/kredi-hesaplama">kredi hesaplama</a>, kredi erken kapama, kredi kartı gecikme faizi, <a href="/araclar/mevduat-faizi-hesaplama">mevduat faizi hesaplama</a>, repo, bono ve fon getirisi için <a href="/araclar/menkul-kiymet-getiri-hesaplama">menkul kıymet getirisi ve stopaj</a> ile kredi ve finansal kiralamayı karşılaştıran <a href="/araclar/leasing-kredi-karsilastirma">leasing mi kredi mi</a>.</li>
</ul>
<p>Gecikme zammı ve tecil faizinin güncel ve geçmiş oranları <a href="/oranlar/gecikme-zammi-ve-tecil-faizi-orani">gecikme zammı ve tecil faizi oranı</a> sayfasındadır.</p>
<h2>Sık sorulan sorular</h2>
<h3>Oran değiştiğinde hesap nasıl yapılır?</h3>
<p>Borcun vadesiyle ödeme tarihi arasında oran değiştiyse her dönem kendi oranıyla hesaplanır ve tutarlar toplanır.</p>
<h3>Hesaplanan tutar vergi dairesinin tutarıyla aynı mı?</h3>
<p>Araçlar aynı yöntemi kullanır, ancak kesin tutar ilgili kurumun kayıtlarına göre belirlenir. Ödeme öncesinde kurumun kendi sisteminden kontrol edilmelidir.</p>
HTML,

    'donem-sonu-ve-degerleme' => <<<'HTML'
<h2>Dönem sonu ve değerleme araçları hakkında</h2>
<p>Bu bölümdeki araçlar bilanço günü yapılan değerleme ve dağıtım işlemlerini hesaplar: amortisman, yeniden değerleme, reeskont, yabancı paraların değerlemesi, stok maliyeti, peşin giderlerin dağıtımı ve kıdem tazminatı karşılığı. Her araç Vergi Usul Kanunu'ndaki değerleme ölçüsünü ve önerilen muhasebe kaydını birlikte gösterir.</p>
<h2>Alt başlıklar</h2>
<ul>
<li><strong>Duran varlıklar:</strong> <a href="/araclar/amortisman-hesaplama">amortisman hesaplama</a>, <a href="/araclar/yeniden-degerleme-hesaplama">yeniden değerleme hesaplama</a> ve enflasyon düzeltmesi katsayısı.</li>
<li><strong>Alacak, borç ve döviz:</strong> <a href="/araclar/reeskont-hesaplama">reeskont hesaplama</a>, <a href="/araclar/doviz-degerleme-hesaplama">döviz değerleme hesaplama</a> ve kur farkı.</li>
<li><strong>Gider ve karşılıklar:</strong> peşin gider dağıtımı, <a href="/araclar/kidem-tazminati-karsiligi-hesaplama">kıdem tazminatı karşılığı</a>, finansman gider kısıtlaması ve geçmiş yıl zararı mahsubu.</li>
<li><strong>Stok:</strong> <a href="/araclar/stok-maliyeti-hesaplama">stok maliyeti hesaplama</a>.</li>
<li><strong>Mali analiz:</strong> <a href="/araclar/finansal-oran-analizi">finansal oran analizi</a> ile bilançodan cari oran, özkaynak oranı ve devir hızları.</li>
</ul>
<p>Yeniden değerleme ve enflasyon düzeltmesinde kullanılan endeksler için <a href="/oranlar/yi-ufe-endeksi">Yİ-ÜFE endeksi</a> ve <a href="/oranlar/yeniden-degerleme-orani">yeniden değerleme oranı</a> sayfalarına bakabilirsiniz.</p>
<h2>Sık sorulan sorular</h2>
<h3>Önerilen kayıtlar doğrudan kullanılabilir mi?</h3>
<p>Kayıt önerileri tek düzen hesap planına göre örnek olarak verilir; işletmenin hesap planı ve muhasebe politikasıyla karşılaştırılarak kullanılmalıdır.</p>
HTML,

    'ticari-hesaplamalar' => <<<'HTML'
<h2>Ticari hesaplama araçları hakkında</h2>
<p>Bu bölümdeki araçlar günlük ticari işlerde sık yapılan hesapları kolaylaştırır: yüzde, zam ve iskonto, kâr marjı, kira artışı, tarih ve vade hesapları, yatırım değerlendirmesi ve hizmet ücretleri. Her araçta formül ve sayısal örnek birlikte verilir.</p>
<h2>Alt başlıklar</h2>
<ul>
<li><strong>Yüzde ve fiyat:</strong> <a href="/araclar/yuzde-hesaplama">yüzde hesaplama</a>, <a href="/araclar/zam-hesaplama">zam hesaplama</a>, <a href="/araclar/iskonto-hesaplama">iskonto hesaplama</a> ve <a href="/araclar/kar-marji-hesaplama">kâr marjı hesaplama</a>; pazaryeri satışında komisyon ve kargo sonrası kâr için <a href="/araclar/pazaryeri-kar-hesaplama">pazaryeri kâr hesaplama</a> ve kargo ücretine esas ağırlık için <a href="/araclar/desi-hesaplama">desi hesaplama</a>.</li>
<li><strong>Kira ve enflasyon:</strong> <a href="/araclar/kira-artis-orani-hesaplama">kira artış oranı hesaplama</a> ve paranın bugünkü değeri için <a href="/araclar/enflasyon-hesaplama">enflasyon hesaplama</a>.</li>
<li><strong>Tarih ve vade:</strong> <a href="/araclar/gun-hesaplama">gün hesaplama</a>, <a href="/araclar/is-gunu-hesaplama">iş günü hesaplama</a>, ortalama vade ve vade farkı.</li>
<li><strong>Yatırım ve maliyet:</strong> başabaş noktası, net bugünkü değer ve şirketlerde <a href="/araclar/sermaye-artirimi-hesaplama">sermaye artırımı masrafı</a>.</li>
<li><strong>Ücret tarifeleri:</strong> noter ücreti, <a href="/araclar/emlakci-komisyonu-hesaplama">emlakçı komisyonu</a>, SMMM ücret tarifesi ve tam tasdik ile KDV iadesinde <a href="/araclar/ymm-tasdik-ucreti-hesaplama">YMM tasdik ücreti</a>.</li>
</ul>
<p>Aylık kira artış sınırları <a href="/oranlar/kira-artis-orani">kira artış oranı</a> sayfasında ay ay listelenir.</p>
<h2>Sık sorulan sorular</h2>
<h3>Kâr marjı ile kâr oranı aynı şey mi?</h3>
<p>Hayır. Kâr marjı kârın satış fiyatına, kâr oranı (markup) ise maliyete oranıdır; aynı satışta iki oran farklı çıkar.</p>
HTML,

    'fatura-ve-belge' => <<<'HTML'
<h2>Fatura ve belge araçları hakkında</h2>
<p>Bu bölümdeki araçlar fatura ve benzeri belgelerin düzenlenmesine yardımcı olur: GİB e-Arşiv Portal üzerinden fatura düzenleme yardımcısı, e-Fatura ve e-Arşiv'e geçiş zorunluluğunun kontrolü, proforma fatura, tutarın yazıyla yazılması, gider pusulası ve müstahsil makbuzu hesapları ile itiraz ve iptal süreleri.</p>
<h2>Alt başlıklar</h2>
<ul>
<li><strong>Elektronik belge:</strong> <a href="/araclar/e-arsiv-fatura">e-Arşiv fatura</a> yardımcısı ve <a href="/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu">e-Fatura zorunluluğu kontrolü</a>.</li>
<li><strong>Belge düzenleme:</strong> <a href="/araclar/proforma-fatura">proforma fatura</a>, <a href="/araclar/tutari-yaziya-cevirme">tutarı yazıya çevirme</a> ve <a href="/araclar/fatura-iptal-suresi">fatura itiraz süresi</a>.</li>
<li><strong>Stopajlı belgeler:</strong> <a href="/araclar/gider-pusulasi-hesaplama">gider pusulası hesaplama</a> ve <a href="/araclar/mustahsil-makbuzu-hesaplama">müstahsil makbuzu hesaplama</a>.</li>
</ul>
<p>Eşikler ve geçiş tarihleri için <a href="/rehber/e-fatura-e-arsiv-zorunlulugu">e-Fatura ve e-Arşiv zorunluluğu</a>, portal başvurusu için <a href="/rehber/e-arsiv-portal-basvurusu">e-Arşiv Portal başvurusu</a> rehberlerine bakabilirsiniz.</p>
<h2>Sık sorulan sorular</h2>
<h3>e-Arşiv yardımcısı GİB şifremi saklar mı?</h3>
<p>Hayır. GİB kullanıcı kodu ve şifresi yalnızca oturum süresince GİB'e giriş isteğini iletmek için kullanılır; veritabanına, dosyaya ya da çerezlere yazılmaz.</p>
HTML,

    'dogrulama-araclari' => <<<'HTML'
<h2>Doğrulama araçları hakkında</h2>
<p>Bu bölümdeki araçlar vergi kimlik numarası, TC kimlik numarası ve TR IBAN'ın kontrol basamaklarını algoritmayla denetler; ödeme ve fatura öncesinde yazım hatalarını bulmaya yardımcı olur. Kontrol yalnızca numaranın biçimsel olarak geçerli olup olmadığını gösterir, kişi ya da firma kaydı sorgulanmaz.</p>
<ul>
<li><a href="/araclar/vkn-dogrulama">VKN doğrulama</a>: 10 haneli vergi kimlik numarası.</li>
<li><a href="/araclar/tckn-dogrulama">TC kimlik numarası doğrulama</a>: 11 haneli kimlik numarası.</li>
<li><a href="/araclar/iban-dogrulama">IBAN doğrulama</a>: TR IBAN ve banka kodu.</li>
<li><a href="/araclar/vergi-dairesi-kodlari">Vergi dairesi kodları</a>: il ve ilçeye göre liste.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>Girilen numaralar kaydedilir mi?</h3>
<p>Hayır. Numaralar kaydedilmez; kontrol algoritmayla yapılır.</p>
HTML,

    'harc-ve-yargi-giderleri' => <<<'HTML'
<h2>Harç ve yargı gideri araçları hakkında</h2>
<p>Bu bölümdeki araçlar dava açarken, dava sürerken ve icra takibinde ödenen başlıca giderleri hesaplar: 492 sayılı Harçlar Kanunu'na bağlı (1) sayılı tarifedeki yargı ve icra harçları, Avukatlık Asgari Ücret Tarifesi'ne göre vekalet ücreti ve takip açılışında yatırılan masraflar. Harç tutarları yılbaşında, vekalet ücreti tarifesi ise Resmî Gazete'de yayımlandığı gün değişir; her araç kullandığı tarifeyi ve dayanağını kendi sayfasında gösterir.</p>
<h2>Alt başlıklar</h2>
<ul>
<li><strong>Dava harçları:</strong> <a href="/araclar/dava-harci-hesaplama">dava harcı hesaplama</a> ile başvurma harcı, peşin harç, ıslah ve tamamlama harcı, karar sonrası bakiye ya da iade ve istinaf veya temyize başvuru harçları.</li>
<li><strong>Vekalet ücreti:</strong> <a href="/araclar/vekalet-ucreti-hesaplama">vekalet ücreti hesaplama</a> ile nispi ve maktu ücret, kısmen kabul ve ret, kira ve tahliye davaları ve icra takibi ücreti. Ücretin makbuz karşılığı için <a href="/araclar/serbest-meslek-makbuzu-hesaplama">serbest meslek makbuzu hesaplama</a>.</li>
<li><strong>İcra masrafları:</strong> <a href="/araclar/icra-masrafi-hesaplama">icra masrafı hesaplama</a> ile başvurma ve peşin harç, vekalet suret harcı, tebligat, tahsil harcı ve cezaevi harcı. Alacağa işleyen faiz için <a href="/araclar/yasal-faiz-hesaplama">yasal faiz hesaplama</a>.</li>
<li><strong>Diğer harçlar:</strong> <a href="/araclar/noter-ucreti-hesaplama">noter ücreti</a>, <a href="/araclar/tapu-harci-hesaplama">tapu harcı</a> ve <a href="/araclar/harc-hesaplama">pasaport, ehliyet ve kimlik harcı</a>.</li>
</ul>
<h2>Sık sorulan sorular</h2>
<h3>Hesaplanan tutar mahkeme veznesindeki tutarla aynı olur mu?</h3>
<p>Çoğu durumda aynı olur, ancak kesin tutarı mahkeme veznesi, icra dairesi ve UYAP belirler. Tebligat ücreti ve gider avansı gibi kalemler yıl içinde ya da daireye göre değişebildiği için araçlarda düzenlenebilir alan olarak sorulur.</p>
<h3>Harçtan muaf olanlar için hesap yapılır mı?</h3>
<p>Hayır. Kamu idareleri ve işçi alacağı davaları gibi kanundaki muafiyetler ile adli yardım hesaplanmaz; araçlar harç ödeyen taraf için genel tarifeyi uygular.</p>
<h3>Sonuçlar hukuki görüş yerine geçer mi?</h3>
<p>Hayır. Sonuçlar bilgilendirme amaçlıdır. Somut dosyadaki tutarlar için dosyayı takip eden avukata ya da ilgili mahkeme ve icra dairesine danışın.</p>
HTML,
];
