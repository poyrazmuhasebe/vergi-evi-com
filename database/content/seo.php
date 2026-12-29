<?php
declare(strict_types=1);
// SEO başlık ve açıklamaları (route_key => [başlık, açıklama]). Migration 0009 seo_meta'ya yalnız boş olanları yazar; sonra Yönetim → SEO'dan düzenlenir.
// {Yıl} yer tutucusu gösterimde parametre yılıyla (2026) değişir. Son kontrol: 01.12.2026 (home, page:hakkimizda: migration 0030; araç ve kategori başlıkları: migration 0036; Y1 yeni araçlar ve harç kategorisi: migration 0053)
return [
    // Ana bölümler
    'home' => [
        'Site Adı: KDV, Maaş, Kıdem ve Vergi Hesaplama Araçları',
        'Site Adı (alanadi.com): ücretsiz vergi, muhasebe ve bordro hesaplama araçları, e-Arşiv yardımcısı ve beyanname takvimi. Resmî kurum değildir.',
    ],
    'hub' => [
        'Tüm Muhasebe ve Vergi Hesaplama Araçları Listesi',
        'Vergi, bordro, SGK, faiz ve gecikme, fatura, ticari hesap ve doğrulama başlıklarındaki tüm araçlar kategoriye göre listelenir; {Yıl} parametreleriyle çalışır.',
    ],
    'section:oranlar' => [
        'Güncel Oranlar {Yıl}: Asgari Ücret, Vergi ve SGK Tutarları',
        'Asgari ücret, gelir vergisi dilimleri, SGK taban ve tavanı, kıdem tazminatı tavanı, gecikme zammı ve yeniden değerleme oranı; resmî kaynaklı tablo ve tarihçe.',
    ],
    'section:rehber' => [
        'Muhasebe Rehberleri: Şirket Kuruluşu, e-Fatura, e-Arşiv',
        'Şahıs ve limited şirket kuruluşu, e-Fatura ve e-Arşiv zorunluluğu, e-Arşiv Portal başvurusu ve kâğıt faturanın kalkması üzerine mevzuat dayanaklı rehberler.',
    ],
    'takvim' => [
        '{yil} Beyanname ve Ödeme Takvimi: KDV, Muhtasar, SGK', // {yil}: gösterilen yıllar (TakvimController), ör. "2026–2027"
        '{yil} vergi beyanname ve ödeme son günleri: KDV, muhtasar ve prim hizmet, damga, geçici vergi, gelir ve kurumlar vergisi, SGK ve e-Defter; takvime ekleyin.',
    ],
    // {kurumlar}: çekilen kurumların kısa adları, {kurumlar_tam}: "A, B ve C" (HaberController; App\Core\Duyurular::kurumMetni).
    // Kurum adı sabit yazılmaz: çekilmeyen bir kurum başlıkta vaat edilmesin, kaynak eklenince metin kendiliğinden uysun; kısa liste
    // başlığa sığsın diye önek kısa ("Duyurular:", sekiz kurumla 56 karakter).
    'haberler' => [
        'Duyurular: {kurumlar}',
        'Yalnız resmî kurum sitelerinden toplanan duyurular ({kurumlar_tam}): başlık, tarih ve kurumun kendi sayfasına bağlantı.',
    ],
    // Kapsam (mevcut kurulumlara migration 0137): GİB il rehberiyle 81 ilin vergi daireleri ve defterdarlıkları; SGK yalnız İstanbul.
    // Başlık arama niyetini (vergi dairesi telefonu, dahili numara) ve il kapsamını söyler; H1 ("Resmî Kurum Numaraları") ve sayfa alt
    // başlığı (kurumlar.php, veriden) ayrı. SGK başka illere genişlerse ikisi güncellenmeli.
    'page:kurum-numaralari' => [
        '81 İl Vergi Dairesi Telefonları, SGK ve Dahili Numaralar',
        '81 ildeki vergi daireleri ve defterdarlıklar, İstanbul SGK merkezleri: santral ve dahili numaralar; VİMER 189 ve ALO 170. İle ya da kuruma göre arayın.',
    ],
    // Oran sayfası açıklaması (migration 0091): ilk paragraftan otomatik açıklama (PageController::describe) bu sayfada
    // tam cümleye sığmıyor. Oran/tutar İÇERMEZ (kurlar her gün değişir; sabit sayı bayatlar). Başlık boş: sayfa başlığı kullanılır.
    // Oran içeren diğer 0070 sayfalarına (yasal faiz, reeskont, kredi kartı, memur/emekli zammı) açıklama yazılmaz: describe() güncel metinden üretir.
    'page:tcmb-doviz-kurlari' => ['', "TCMB'nin her iş günü ilan ettiği gösterge döviz kurları: ABD doları, euro, sterlin ve diğer para birimlerinde döviz alış-satış ve efektif alış-satış kurları."],
    // Kurum sayfaları (kurum:<slug>): resmî ad + " Telefon Numaraları" 60 karakteri aşan kurumlara kısa başlık; SGK ve e-Belge
    // sayfalarında aranan biçim ("SGK", "e-Fatura destek hattı") başa alınır. Açıklama BOŞ: KurumController'ın kurumdan ürettiği
    // açıklama kullanılır (Seo::for boşu varsayılana bırakır). H1, açıklama ve içerikte resmî tam ad kalır.
    'kurum:istanbul-i-no-lu-mali-hizmetler-sosyal-guvenlik-merkezi-anadolu-yakasi' => ["İstanbul I No'lu Mali Hizmetler SGM Telefonları (Anadolu)", ''],
    'kurum:istanbul-ii-no-lu-mali-hizmetler-sosyal-guvenlik-merkezi-avrupa-yakasi' => ["İstanbul II No'lu Mali Hizmetler SGM Telefonları (Avrupa)", ''],
    'kurum:gelir-idaresi-baskanligi-e-belge-uygulamalari' => ['e-Fatura ve e-Arşiv Destek Hattı: GİB e-Belge Telefonları', ''],
    'kurum:sosyal-guvenlik-kurumu-baskanligi' => ['SGK Başkanlığı (Sosyal Güvenlik Kurumu) Telefon Numaraları', ''],
    'kurum:sureyyapasa-saglik-sosyal-guvenlik-merkezi' => ['Süreyyapaşa SGK (Sağlık SGM) Telefonları ve Adresi', ''],
    // GİB İstanbul rehberinden eklenen Defterdarlık birimleri (migration 0134): ad + " Telefon Numaraları" 60 karakteri aşanlar.
    'kurum:buyuk-mukellefler-uygulama-denetim-mudurlugu' => ['Büyük Mükellefler Uygulama Denetim Müdürlüğü Telefonları', ''],
    'kurum:esenler-uygulama-denetim-mudurlugu-buyuk-mukellef' => ['Esenler Uygulama Denetim (Büyük Mükellef) Telefonları', ''],
    'kurum:ihbar-ve-sikayetleri-degerlendirme-mudurlugu' => ['İhbar ve Şikayetleri Değerlendirme Müdürlüğü Telefonları', ''],
    'kurum:tahsilat-takip-koordinasyon-ve-degerlendirme-mudurlugu' => ['Tahsilat Takip Koordinasyon Müdürlüğü Telefonları', ''],
    'kurum:bilgi-islem-ve-elektronik-belge-yonetimi-mudurlugu' => ['Bilgi İşlem ve Elektronik Belge Yönetimi Telefonları', ''],
    'kurum:adli-tip-kurumu-doner-sermaye-saymanlik-mudurlugu' => ['Adli Tıp Kurumu Döner Sermaye Saymanlığı Telefonları', ''],
    'kurum:ataturk-hava-limani-gumruk-saymanlik-mudurlugu' => ['Atatürk Hava Limanı Gümrük Saymanlık Müdürlüğü Telefonları', ''],
    'kurum:bogazici-universitesi-doner-sermaye-saymanlik-mudurlugu' => ['Boğaziçi Üniversitesi Döner Sermaye Saymanlığı Telefonları', ''],
    'kurum:darphane-ve-damga-matbaasi-genel-mudurlugu-doner-sermaye-saymanlik-mudurlugu' => ['Darphane Döner Sermaye Saymanlığı Telefonları', ''],
    'kurum:darphane-ve-damga-matbaasi-saymanlik-mudurlugu' => ['Darphane ve Damga Matbaası Saymanlık Müdürlüğü Telefonları', ''],
    'kurum:galatasaray-universitesi-doner-sermaye-saymanlik-mudurlugu' => ['Galatasaray Üniversitesi Saymanlık Müdürlüğü Telefonları', ''],
    'kurum:istanbul-bogaz-komutanligi-saymanlik-mudurlugu' => ['İstanbul Boğaz Komutanlığı Saymanlık Müdürlüğü Telefonları', ''],
    'kurum:istanbul-havalimani-gumruk-saymanlik-mudurlugu' => ['İstanbul Havalimanı Gümrük Saymanlık Müdürlüğü Telefonları', ''],
    'kurum:istanbul-teknik-universitesi-doner-sermaye-saymanlik-mudurlugu' => ['İstanbul Teknik Üniversitesi Saymanlık Müdürlüğü Telefonları', ''],
    'kurum:istanbul-universitesi-doner-sermaye-saymanlik-mudurlugu' => ['İstanbul Üniversitesi Döner Sermaye Saymanlığı Telefonları', ''],
    'kurum:istanbul-universitesi-cerrahpasa-doner-sermaye-saymanlik-mudurlugu' => ['İÜ-Cerrahpaşa Döner Sermaye Saymanlığı Telefonları', ''],
    'kurum:kultur-bakanligi-istanbul-doner-sermaye-saymanlik-mudurlugu' => ['Kültür Bakanlığı Döner Sermaye Saymanlığı Telefonları', ''],
    'kurum:kuzey-deniz-saha-komutanligi-saymanlik-mudurlugu' => ['Kuzey Deniz Saha Komutanlığı Saymanlık Müdürlüğü Telefonları', ''],
    'kurum:marmara-universitesi-doner-sermaye-saymanlik-mudurlugu' => ['Marmara Üniversitesi Döner Sermaye Saymanlığı Telefonları', ''],
    'kurum:milli-savunma-bakanligi-tedarik-bolge-baskanligi-saymanlik-mudurlugu' => ['MSB Tedarik Bölge Başkanlığı Saymanlığı Telefonları', ''],
    'kurum:yildiz-teknik-universitesi-doner-sermaye-saymanlik-mudurlugu' => ['Yıldız Teknik Üniversitesi Saymanlık Müdürlüğü Telefonları', ''],
    // En çok aranan kurum sayfaları: başlık aranan sözcüğü öne alır ("iletişim", "nerede", "SGM", "kodu"). Açıklaması boş olanlarda
    // KurumController::aciklamaUret kullanılır; dolu olanlar kurum verisinde bulunan bilgiyi söyler (GİB açıklamasındaki VİMER hattı
    // sayfadaki "Sık aranan ilgili hatlar" bölümünde ve cevap cümlesinde var). Kurumun kendisiymiş gibi konuşulmaz ("resmî site" yok).
    'kurum:istanbul-defterdarligi' => [
        'İstanbul Defterdarlığı İletişim: Adres, Santral ve Faks',
        'İstanbul Defterdarlığı santrali 0212 453 82 00; faks ve Vatan Caddesi (Fatih) adresi GİB adres rehberinden. İstanbul vergi dairesi numaraları da burada.',
    ],
    'kurum:gelir-idaresi-baskanligi' => [
        'Gelir İdaresi Başkanlığı Nerede? Adres, Telefon, VİMER 189',
        "GİB Ankara (Çankaya) adresi, santral 0312 415 30 00 ve faks; vergi soruları için VİMER 189 hattı. Bilgiler GİB'in resmî adres rehberinden derlenmiştir.",
    ],
    'kurum:hazine-ve-maliye-bakanligi' => [
        'Hazine ve Maliye Bakanlığı İletişim: Santral ve Adresler',
        'Hazine ve Maliye Bakanlığı Dikmen Yerleşkesi santrali 0312 415 29 00, Emek Yerleşkesi 0312 204 60 00 ve adresleri; hmb.gov.tr iletişim sayfasından.',
    ],
    'kurum:istanbul-ticaret-odasi' => [
        'İTO İletişim: Çağrı Merkezi 444 0 486, KEP ve Adres',
        "İstanbul Ticaret Odası çağrı merkezi 444 0 486, NACE kodu ve üye bilgileri güncelleme hatları, KEP adresi ve adres; İTO'nun iletişim sayfasından derlendi.",
    ],
    'kurum:istanbul-ticaret-sicili-mudurlugu' => [
        'İstanbul Ticaret Sicili Müdürlüğü İletişim ve Telefon',
        'İstanbul Ticaret Sicili Müdürlüğü İTO bünyesindedir; işlemler için İTO çağrı merkezi 444 0 486. Ticaret sicili harçları ve kuruluş masrafı hesabı.',
    ],
    'kurum:topkapi-saglik-sosyal-guvenlik-merkezi' => ['Topkapı SGK (Sağlık SGM) Telefon ve Adresi, Zeytinburnu', ''],
    'kurum:fatih-sosyal-guvenlik-merkezi' => ['Fatih SGK (Sosyal Güvenlik Merkezi) Telefon ve Adresi', ''],
    // Bu iki dairede servisler dahili değil doğrudan numarayla aranır: başlık "dahili" demez
    'kurum:rihtim-veraset-ve-harclar-vergi-dairesi' => ['Rıhtım Veraset ve Harçlar Vergi Dairesi Telefon ve Kodu', ''],
    'kurum:tuna-vergi-dairesi' => ['Tuna Vergi Dairesi Telefon, Servis Numaraları ve Kodu', ''],
    // Karşılaştırma için eski kalıpta sabit tutulan iki sayfa: başlık ve açıklama, açıklama üreteci değişmeden önceki çıktıdır.
    // Kurumun santrali ya da servisleri değişirse bu metin elle güncellenir (üretece bırakılmaz).
    'kurum:bakirkoy-vergi-dairesi' => [
        'Bakırköy Vergi Dairesi Telefon Numaraları',
        'Bakırköy Vergi Dairesi telefon numaraları: santral 0212 453 82 00, Müdür, Özlük, Vergilendirme Servisi ve diğer servislerin dahili numaraları.',
    ],
    'kurum:buyukcekmece-vergi-dairesi' => [
        'Büyükçekmece Vergi Dairesi Telefon Numaraları',
        'Büyükçekmece Vergi Dairesi telefon numaraları: santral 0212 881 33 65, Müdür, Çatalca Dış Vezne — Müdür, Özlük ve diğer servislerin dahili numaraları.',
    ],

    // Kategoriler
    'category:vergi-hesaplamalari' => [
        'Vergi Hesaplama Araçları {Yıl}: KDV, Gelir, Stopaj',
        'KDV ve tevkifat, gelir ve kurumlar vergisi, stopaj, damga, MTV, emlak vergisi, tapu harcı ve değer artış kazancı hesapları; {Yıl} oran ve tarifeleriyle.',
    ],
    'category:bordro-sgk-tazminat' => [
        'Maaş, SGK ve Tazminat Araçları {Yıl}: Bordro Hesapları',
        'Brütten nete maaş, asgari ücret, kıdem ve ihbar tazminatı, işsizlik maaşı, SGK ve Bağ-Kur primi, emeklilik ve emekli maaşı hesapları bir arada.',
    ],
    'category:faiz-ve-gecikme' => [
        'Faiz ve Gecikme Zammı Hesaplama Araçları {Yıl}',
        'Gecikme zammı, tecil faizi, yapılandırma, yasal faiz, mevduat faizi, kredi ve kredi kartı faizi hesapları; dönemsel oranlar ve oran tarihçesiyle birlikte.',
    ],
    'category:donem-sonu-ve-degerleme' => [
        'Dönem Sonu Hesaplamaları: Amortisman, Reeskont, Kur',
        'Amortisman, yeniden değerleme, reeskont, döviz değerleme, kur farkı, stok maliyeti, peşin gider ve kıdem karşılığı gibi dönem sonu hesapları.',
    ],
    'category:ticari-hesaplamalar' => [
        'Ticari Hesaplamalar: Yüzde, Kâr Marjı, Kira Artışı',
        'Yüzde, zam ve iskonto, kâr marjı, kira artış oranı, gün ve iş günü, ortalama vade, vade farkı, noter ücreti ve başabaş noktası hesapları bir arada.',
    ],
    'category:fatura-ve-belge' => [
        'Fatura ve Belge Araçları: e-Arşiv, Proforma, Yazıyla',
        'e-Arşiv fatura yardımcısı, e-Fatura zorunluluk kontrolü, proforma fatura, tutarı yazıya çevirme, gider pusulası, müstahsil makbuzu ve itiraz süresi.',
    ],
    'category:dogrulama-araclari' => [
        'Doğrulama Araçları: VKN, TC Kimlik ve IBAN Kontrolü',
        'Vergi kimlik numarası, TC kimlik numarası ve TR IBAN için algoritma kontrolü ile vergi dairesi kodları listesi; girilen numaralar kaydedilmez.',
    ],
    'category:harc-ve-yargi-giderleri' => [
        'Harç ve Yargı Gideri Hesaplama Araçları {Yıl}',
        'Dava harcı ve gider avansı, ıslah, istinaf ve temyiz harcı, icra takip masrafı ve avukatlık asgari ücret tarifesine göre vekalet ücreti hesapları.',
    ],

    // Vergi hesaplamaları
    'tool:kdv-hesaplama' => [
        'KDV Hesaplama {Yıl}: KDV Dahil ve Hariç',
        'KDV dahil fiyattan KDV hariç tutarı, KDV hariç fiyattan KDV ve toplamı %1, %10 ve %20 oranlarıyla hesaplayın; formül, örnek ve oran tablosu.',
    ],
    'tool:iki-bilinmeyenli-kdv-matrah-hesaplama' => [
        'İki Bilinmeyenli KDV Matrah Hesaplama (Z Raporu)',
        'Genel toplamı ve toplam KDV\'si bilinen iki ya da üç oranlı satışlarda her oranın matrahını bulun; Z raporu ve mali hafıza kontrolü için formül ve örnek.',
    ],
    'tool:kdv-tevkifat-hesaplama' => [
        'Tevkifat Hesaplama {Yıl}: KDV Tevkifat Oranları',
        'İş türünü seçin; tevkif edilen KDV\'yi, satıcıya ödenecek tutarı ve fatura toplamını 2/10–9/10 oranlarıyla hesaplayın. Tevkifat kodları listesi dahil.',
    ],
    'tool:gelir-vergisi-hesaplama' => [
        'Gelir Vergisi Hesaplama {Yıl}: Yıllık Beyan',
        'Yıllık matrahınızdan ücret ya da ücret dışı tarifeyle gelir vergisini dilim dilim hesaplayın; efektif ve marjinal oran, beyan ve ödeme tarihleri.',
    ],
    'tool:gelir-vergisi-dilimleri' => [
        'Vergi Dilimi Hesaplama {Yıl}: Hangi Dilimdeyim?',
        'Matrahınızı girin; ücret ya da ücret dışı tarifeye göre hangi gelir vergisi diliminde olduğunuzu, dilim dilim vergiyi ve marjinal oranı hesaplayın.',
    ],
    'tool:serbest-meslek-makbuzu-hesaplama' => [
        'Serbest Meslek Makbuzu Hesaplama: Brüt, Net',
        'Serbest meslek makbuzunda brütten nete ve netten brüte gelir vergisi stopajını, KDV\'yi ve tahsil edilecek tutarı formül ve örnekle hesaplayın.',
    ],
    'tool:kira-stopaji-hesaplama' => [
        'Kira Stopajı Hesaplama {Yıl}: Brüt ve Net Kira',
        'İşyeri kirasında brüt kiradan stopajı ve net kirayı, net kiradan brüt kirayı hesaplayın; aylık ve dönem toplamları, muhtasar beyan ve KDV notlarıyla.',
    ],
    'tool:kira-geliri-vergisi-hesaplama' => [
        'Kira Geliri Vergisi Hesaplama {Yıl}: İstisna',
        'Konut ve işyeri kira geliriniz için istisna, götürü ya da gerçek gider ve ödenecek gelir vergisini hesaplayın; Mart beyanı ve taksitler dahil.',
    ],
    'tool:kurumlar-vergisi-hesaplama' => [
        'Kurumlar Vergisi Hesaplama {Yıl}: %25 ve Asgari',
        'Ticari kârdan kurum kazancını, kurumlar vergisini ve asgari kurumlar vergisi karşılaştırmasını hesaplayın; indirimli oranlar ve geçici vergi mahsubu.',
    ],
    'tool:damga-vergisi-hesaplama' => [
        'Damga Vergisi Hesaplama {Yıl}: Sözleşme, Kira',
        'Sözleşme, kira sözleşmesi, taahhütname ve ücret ödemelerinde damga vergisini binde oranlarla hesaplayın; nüsha sayısı ve kâğıt başına üst sınır dahil.',
    ],
    'tool:deger-artis-kazanci-hesaplama' => [
        'Değer Artış Kazancı Hesaplama {Yıl}: Ev Satışı',
        '5 yıl içinde satılan ev, arsa veya hissede Yİ-ÜFE endekslemesi, istisna ve tarifeyle değer artış kazancı vergisini hesaplayın; beyan tarihi dahil.',
    ],
    'tool:mtv-hesaplama' => [
        'MTV Hesaplama {Yıl}: Araç Vergisi Tutarı',
        'Taşıt türü, motor hacmi, yaşı ve taşıt değerine göre yıllık MTV tutarını ve Ocak–Temmuz taksitlerini hesaplayın; elektrikli araçlar dahil, örnekli.',
    ],

    // Bordro, SGK ve tazminat
    'tool:maas-hesaplama' => [
        'Brütten Nete Maaş Hesaplama {Yıl}: Net Maaş ve Kesintiler',
        'Brüt maaştan SGK, işsizlik, gelir ve damga vergisini düşerek 12 ay net maaşı ve brüt zammın nete yansımasını hesaplayın; asgari ücret istisnası dahil.',
    ],
    'tool:netten-brute-maas-hesaplama' => [
        'Netten Brüte Maaş Hesaplama {Yıl}',
        'Hedeflediğiniz net maaş için gereken brüt ücreti ay ay hesaplayın; SGK, işsizlik, gelir ve damga vergisi kesintileri ile işveren maliyeti dahil.',
    ],
    'tool:asgari-ucret-hesaplama' => [
        'Asgari Ücret Hesaplama {Yıl}: Net, Brüt, Maliyet',
        'Brüt asgari ücretten SGK ve işsizlik kesintilerini, net ele geçen tutarı ve işverene toplam maliyeti hesaplayın; günlük ve saatlik tutarlar dahil.',
    ],
    'tool:kidem-tazminati-hesaplama' => [
        'Kıdem Tazminatı Hesaplama {Yıl}: Tavan ve Net',
        'Giriş-çıkış tarihi ve giydirilmiş brüt ücretle kıdem tazminatınızı, tavan kontrolünü ve damga vergisi sonrası net tutarı hesaplayın; {Yıl} tavanları dahil.',
    ],
    'tool:ihbar-tazminati-hesaplama' => [
        'İhbar Tazminatı Hesaplama {Yıl}: Süre ve Tutar',
        'Hizmet sürenize göre ihbar süresini (2–8 hafta) bulun, giydirilmiş brüt ücretle ihbar tazminatını ve gelir ile damga vergisi sonrası neti hesaplayın.',
    ],
    'tool:fazla-mesai-hesaplama' => [
        'Fazla Mesai Ücreti Hesaplama {Yıl}: %50 Zamlı Saat',
        'Brüt maaşınızdan saatlik ücreti bulun; %50 zamlı fazla mesai ve %25 zamlı fazla sürelerle çalışma ücretini brüt ve net olarak örnekle hesaplayın.',
    ],
    'tool:borclanma-hesaplama' => [
        'Askerlik, Doğum ve Yurt Dışı Borçlanması Hesaplama {Yıl}',
        'Askerlik, doğum ve yurt dışı borçlanması tutarını gün sayısı ve günlük kazançla hesaplayın; alt ve üst sınır, prim oranı ve emeklilik tarihine etkisi.',
    ],
    'tool:emeklilik-hesaplama' => [
        'Ne Zaman Emekli Olurum? Emeklilik Hesaplama',
        'Doğum tarihi, sigorta başlangıcı ve prim gününüzle emeklilik yaşınızı ve eksik gününüzü hesaplayın; 4/a, 4/b, 4/c ve EYT şartları tablo hâlinde.',
    ],
    'tool:sgk-tesvik-hesaplama' => [
        'SGK Teşvik Hesaplama {Yıl}: Prim Desteği',
        'Çalışan başına 5 puan ve diğer SGK teşviklerinin aylık prim indirimini ve asgari ücret desteğini hesaplayın; teşvik türüne göre şartlar ve örneklerle.',
    ],
    'tool:emekli-maasi-hesaplama' => [
        'Emekli Maaşı Hesaplama {Yıl}: SSK ve Bağ-Kur (4/b)',
        'Prim günü, sigorta başlangıcı ve kazançlarınızla SSK (4/a) ve Bağ-Kur (4/b) tahmini emekli aylığını hesaplayın; bağlama oranı, en düşük aylık ve zamlar.',
    ],
    'tool:isveren-maliyeti-hesaplama' => [
        'İşveren Maliyeti Hesaplama {Yıl}: SGK ve Teşvik',
        'Brüt ya da net ücretten işverenin SGK ve işsizlik payını, 5 puanlık teşviki ve personelin aylık toplam maliyetini hesaplayın; teşvikli ve teşviksiz tablo.',
    ],
    'tool:sgk-primi-hesaplama' => [
        'SGK Primi Hesaplama {Yıl}: İşçi ve İşveren Payı',
        'Prime esas kazançtan SGK işçi ve işveren paylarını, işsizlik sigortasını ve taban-tavan kontrolünü hesaplayın; eksik günlü aylarda prime esas gün dahil.',
    ],
    'tool:bag-kur-primi-hesaplama' => [
        'Bağ-Kur Primi Hesaplama {Yıl}: Aylık 4/b Prim',
        'Seçtiğiniz prime esas kazançla aylık Bağ-Kur (4/b) primini, 5 puan indirimli tutarı ve isteğe bağlı sigorta primini hesaplayın; yıllık toplam dahil.',
    ],
    'tool:memur-maas-zammi-hesaplama' => [
        'Memur Maaş Zammı Hesaplama: Ocak ve Temmuz',
        'Toplu sözleşme artışı ve enflasyon farkıyla Ocak ve Temmuz memur maaş zammını hesaplayın; mevcut maaşınızdan yeni maaşı ve artış tutarını görün.',
    ],
    'tool:emekli-zammi-hesaplama' => [
        'Emekli Zammı Hesaplama: SSK, Bağ-Kur, Memur',
        'Altı aylık enflasyona göre SSK ve Bağ-Kur emekli zammını, toplu sözleşmeyle memur emeklisi zammını hesaplayın; en düşük aylık kontrolü dahil.',
    ],

    // Faiz ve gecikme
    'tool:sgk-borcu-taksitlendirme-hesaplama' => [
        'SGK ve Bağ-Kur Borcu Taksitlendirme Hesaplama',
        'SGK ve Bağ-Kur prim borcunuzun 72 aya kadar taksit planını, tecil faizini ve teminat tutarını hesaplayın; aylık taksit ve toplam ödeme tablo hâlinde.',
    ],
    'tool:tecil-faizi-hesaplama' => [
        'Vergi Borcu Tecil Faizi ve Taksit Hesaplama',
        'Vergi borcunuzun taksit planını ve her taksitin tecil faizini 6183 s.K. md. 48 kurallarıyla hesaplayın; teminat, süre koşulları ve toplam ödenecek tutar.',
    ],
    'tool:gecikme-zammi-hesaplama' => [
        'Gecikme Zammı Hesaplama {Yıl}: Vergi ve SGK',
        'Vadesinde ödenmeyen vergi ve SGK borcunuzun gecikme zammını dönemsel oranlarla gün gün hesaplayın; oran tarihçesi, ay kesri ve tecil seçeneği.',
    ],
    'tool:yapilandirma-hesaplama' => [
        'Vergi ve SGK Borcu Yapılandırma Hesaplama',
        'Vergi ve SGK borcunuzun yapılandırma kapsamında peşin ve taksitli ödeme tutarlarını, silinen gecikme zammını hesaplayın; hazır senaryolar karşılaştırmalı.',
    ],

    // Dönem sonu, ticari
    'tool:amortisman-hesaplama' => [
        'Amortisman Hesaplama: Normal ve Azalan Bakiyeler',
        'Maliyet bedeli ve faydalı ömürle normal ya da azalan bakiyeler yöntemiyle yıllık amortisman tablosunu ve net defter değerini örnekle hesaplayın.',
    ],
    'tool:kar-marji-hesaplama' => [
        'Kâr Marjı Hesaplama: Kâr Oranı ve Satış Fiyatı',
        'Maliyet ve satış fiyatından kâr marjını ve kâr oranını (markup) bulun; hedef marja göre KDV hariç ve KDV dahil satış fiyatını örnekle hesaplayın.',
    ],
    'tool:ortalama-vade-hesaplama' => [
        'Ortalama Vade Hesaplama: Çek ve Senet',
        'Farklı vade ve tutarlardaki çek ve senetlerin ağırlıklı ortalama vade tarihini ve gün sayısını hesaplayın; evrak dökümü ve tutar ağırlıklı gün tablosu.',
    ],
    'tool:kira-artis-orani-hesaplama' => [
        'Kira Artış Oranı Hesaplama {Yıl}: Yeni Kira Bedeli',
        'Mevcut kiranızı ve yenileme ayınızı girin; yasal sınıra göre yeni kira bedelini, artış tutarını ve yıllık farkı hesaplayın. Oran TÜFE 12 aylık ortalaması.',
    ],
    'tool:is-gunu-hesaplama' => [
        'İş Günü Hesaplama {Yıl}: Tatiller Hariç Gün',
        'İki tarih arasındaki iş günü sayısını hafta sonları, resmî tatiller ve arife yarım günleriyle hesaplayın; aralıktaki tatiller tarihleriyle listelenir.',
    ],

    // Fatura ve belge
    'tool:e-arsiv-fatura' => [
        'e-Arşiv Fatura Kesme: GİB Portal Yardımcısı',
        'GİB e-Arşiv Portal kullanıcı bilgilerinizle faturayı düzenleyin, onaylayın ve PDF olarak indirin; şifreniz kaydedilmez. Adımlar sayfada açıklanır.',
    ],
    'tool:tutari-yaziya-cevirme' => [
        'Rakamı Yazıya Çevirme: Tutarı Yazıyla Yaz',
        'Fatura, çek ve senet tutarlarını Türk lirası ve kuruşuyla yazıya çevirin; bitişik ve ayrı yazım seçenekleri, kopyalamaya hazır sonuç ve kurallar.',
    ],
    'tool:e-fatura-e-arsiv-zorunluluk-kontrolu' => [
        'e-Fatura Zorunluluğu Kontrolü {Yıl}: Geçmem Gerekir mi?',
        'Hasılatınız, sektörünüz ve satış kanalınıza göre e-Fatura ve e-Arşiv\'e geçmeniz gerekip gerekmediğini ve son geçiş tarihini kontrol edin; eşikler dahil.',
    ],

    // Doğrulama
    'tool:vkn-dogrulama' => [
        'Vergi Numarası Doğrulama: VKN Kontrolü',
        '10 haneli vergi kimlik numarasının kontrol basamağını algoritmayla doğrulayın; listeyi yapıştırıp toplu kontrol edin, hatalı numaralar ayrı işaretlenir.',
    ],
    'tool:tckn-dogrulama' => [
        'TC Kimlik No Doğrulama: Algoritma Kontrolü',
        '11 haneli TC kimlik numarasının algoritmaya uygunluğunu kontrol edin; numara tarayıcıda denetlenir, kişi bilgisi sorgulanmaz ve sunucuya gönderilmez.',
    ],
    'tool:iban-dogrulama' => [
        'IBAN Doğrulama, Banka ve SWIFT/BIC Kodu Bulma',
        'TR IBAN\'ın kontrol basamaklarını doğrulayın, banka kodundan bankayı ve SWIFT/BIC kodunu bulun; ödeme talimatı öncesinde yanlış yazılmış haneleri yakalayın.',
    ],

    // Kurumsal ve yasal sayfalar
    'page:hakkimizda' => [
        'Hakkımızda: Site Adı Nedir, Kim Hazırlıyor?',
        'Site Adı (alanadi.com) nedir, kim hazırlıyor, veriler nereden alınıyor? Ücretsiz ve bağımsız bir hesaplama platformu; resmî bir kurum değildir.',
    ],
    'page:hesaplama-yontemi-ve-kaynaklar' => [
        'Hesaplama Yöntemi ve Kaynaklar',
        'Site Adı araçlarında sonuç nasıl üretilir, oran ve tutarlar hangi resmî kaynaktan alınır, Son güncelleme ve kaynak karşılaştırma tarihleri ne demektir.',
    ],
    'page:degisiklik-gunlugu' => [
        'Değişiklik Günlüğü: Son 90 Günün Güncellemeleri',
        'Son 90 günde güncellenen hesaplama araçları, oran ve rehber sayfaları ile yayına alınan oran ve tutarlar; liste sitenin kayıtlarından otomatik üretilir.',
    ],
    'page:editoryal-ilkeler' => [
        'Editoryal İlkeler: Formül, Kaynak ve Güncelleme',
        'Hesaplama araçlarında formüllerin mevzuat dayanağı, oran ve tutarların resmî kaynaklardan alınması, kontrol ve güncelleme süreci ile hata düzeltme ilkeleri.',
    ],
    'page:iletisim' => [
        'İletişim: Hata Bildirimi ve Öneriler',
        'Hesaplamalarla ilgili hata bildirimi, öneri ve kişisel verilere ilişkin başvurular için iletişim bilgileri; bildirimde hangi bilgilerin paylaşılması gerektiği.',
    ],
    'page:gizlilik-politikasi' => [
        'Gizlilik Politikası',
        'Siteyi kullanırken hangi bilgilerin nerede işlendiği; hesaplama girdileri, sunucu kayıtları, çerezler ve e-Arşiv oturum bilgilerinin nasıl korunduğu sade dille.',
    ],
    'page:kvkk-aydinlatma-metni' => [
        'KVKK Aydınlatma Metni',
        '6698 sayılı Kişisel Verilerin Korunması Kanunu 10. maddesi kapsamında veri sorumlusu, işlenen kişisel veriler, işleme amaçları, aktarım ve başvuru hakları.',
    ],
    'page:cerez-politikasi' => [
        'Çerez Politikası: Kullanılan Çerezler ve Tercihler',
        'Sitede kullanılan zorunlu ve isteğe bağlı çerezlerin adı, amacı ve saklama süresi; çerez tercihlerinizi nasıl değiştirebileceğiniz ve tarayıcı ayarları.',
    ],
    'page:kullanim-kosullari' => [
        'Kullanım Koşulları',
        'Hesaplama araçlarının ve açıklamaların genel bilgilendirme amacı, sonuçların kullanımındaki sorumluluk, mevzuat değişiklikleri, fikri haklar ve diğer şartlar.',
    ],

    // Oranlar bölümü (2027 sayfaları 2027 aramaları için yılı sabit yazar)
    'page:asgari-ucret' => [
        '2027 Asgari Ücret: Brüt, Net ve İşveren Maliyeti',
        '2027 asgari ücret brüt ve net tutarı, SGK ve işsizlik kesintileri ile işveren maliyeti; 2026 tutarları, geçmiş yıllar tablosu ve açıklanma takvimi tek sayfada.',
    ],
    'page:gelir-vergisi-dilimleri' => [
        '2027 Gelir Vergisi Dilimleri: Ücret ve Ücret Dışı Gelirler',
        '2027 gelir vergisi dilimleri ve oranları; ücret ve ücret dışı gelir tarifeleri, 3. dilimdeki fark, kümülatif matrah ve 2026 tarifesiyle karşılaştırma tablosu.',
    ],
    'page:sgk-taban-tavan' => [
        'SGK Tavanı ve Tabanı 2027: Prime Esas Kazanç Sınırları',
        '2027 SGK prime esas kazanç tabanı ve tavanı, işçi ve işveren prim oranları; 2026 değerleri, asgari ücrete bağlı hesaplama yöntemi ve Bağ-Kur sınırlarına etkisi.',
    ],
    // Oran sayfalarında başlık ve açıklama {{ad:anahtar}} yer tutucusu taşıyabilir (PageController::show çözer; içerikteki
    // RateWidgets/CardValue metinleriyle aynı): tutar ve ay parametreden gelir, elle güncellenmez. Çözülemezse varsayılana düşer.
    'page:kidem-tazminati-tavani' => [
        '2027 Kıdem Tazminatı Tavanı: Ocak ve Temmuz Tutarı',
        '{{kidem:baslangic}} itibarıyla kıdem tazminatı tavanı {{kidem:tavan}} TL. Ocak ve Temmuz tutarları, geçmiş yıllar, yeni tavanın belirlenişi ve çıkış tarihi kuralı.',
    ],
    'page:yeniden-degerleme-orani' => [
        'Yeniden Değerleme Oranı 2026: 2027 Harç ve Ceza Tutarları',
        '2026 yeniden değerleme oranı, TÜİK Yİ-ÜFE verisiyle hesaplanışı ve VUK tebliğiyle kesinleşmesi; 2027 harç, ceza, MTV ve had tutarlarına etkisi ve geçmiş yıllar.',
    ],
    'page:gecikme-zammi-ve-tecil-faizi-orani' => [
        'Gecikme Zammı ve Tecil Faizi Oranı {Yıl}: Güncel Oranlar',
        '{Yıl} gecikme zammı aylık oranı ile tecil faizi ve gecikme faizi yıllık oranları; yürürlük tarihleri, geçmiş dönem tarihçesi ve üç kavram arasındaki farklar.',
    ],
    'page:yi-ufe-endeksi' => [
        'Yİ-ÜFE Endeksi {Yıl}: Aylık Tablo (2003=100)',
        'Yİ-ÜFE (2003=100) aylık endeks tablosu, 2006\'dan bugüne yıl ve ay bazında; değer artış kazancı endekslemesi, yeniden değerleme oranı ve son veri ayı.',
    ],
    'page:kira-artis-orani' => [
        'Kira Artış Oranı {{kira:uygulama-ay}}: %{{kira:oran}} (TÜFE Ortalaması)',
        'Ay ay TÜFE 12 aylık ortalama değişimi tablosu: her kira ayında uygulanabilecek yasal artış sınırı, TÜİK bülten tarihi, örnek hesap ve beş yıl kuralı.',
    ],

    // Başvuru tabloları (02.12.2026, migration 0054)
    'page:amortisman-oranlari-faydali-omur' => [
        'Amortisman Oranları ve Faydalı Ömür Listesi {Yıl}',
        'VUK 333 amortisman listesinin 744 satırı: faydalı ömür, normal ve azalan bakiyeler oranı ve değiştiren tebliğ; kıymet adı ya da sıra no ile arama.',
    ],
    'page:tek-duzen-hesap-plani' => [
        'Tek Düzen Hesap Planı: Tüm Hesap Kodları ve Adları',
        'Tek Düzen Hesap Planı tam liste: 8 sınıf, 58 grup ve 285 büyük defter hesabının kodu ve adı, dayanak MSUGT tebliği ve notlar; kod ya da adla arama.',
    ],
    'page:tufe-endeksi-tablosu' => [
        'TÜFE Endeksi {Yıl}: Aylık Tablo (2025=100)',
        'TÜFE (2025=100) aylık endeks tablosu 2003\'ten bugüne; son ay değeri, aylık ve yıllık değişim, baz yılı değişikliği, örnek hesaplar ve TÜİK açıklama tarihi.',
    ],
    'page:defter-tutma-hadleri' => [
        'Defter Tutma Hadleri {Yıl}: Bilanço Esası Sınırları',
        'VUK 177 bilanço esasına göre defter tutma hadleri 2022–{Yıl}: alış, satış, iş hasılatı ve karma sınırları, dayanak tebliğler ve hesap örnekleri.',
    ],
    'page:fatura-duzenleme-siniri' => [
        'Fatura Düzenleme Sınırı {Yıl}: Kaç TL Üzeri Fatura?',
        'VUK 232 fatura düzenleme sınırı 2025\'te 9.900 TL, 2026\'da 12.000 TL; kimlerin fatura vermek zorunda olduğu, örnekler, KDV tevkifatı ve e-Arşiv ile farkı.',
    ],
    'page:damga-vergisi-oranlari' => [
        'Damga Vergisi Oranları {Yıl}: (1) Sayılı Tablo',
        'Damga Vergisi Kanunu (1) sayılı tablonun tamamı: sözleşme, kira, ihale ve ücret oranları, beyanname ve bilanço maktu tutarları, üst sınır, örnekler.',
    ],
    'page:parametre-merkezi' => [
        '{Yıl} Vergi Oranları ve Tutarları: Parametre Merkezi',
        'Sitedeki araçların kullandığı vergi, SGK, harç ve faiz oran ve tutarları tek tabloda: güncel değer, birim, yürürlük, dayanak ve güncelleme sıklığı.',
    ],
    'page:ticaret-sicili-harclari' => [
        'Ticaret Sicili Harçları {Yıl}: Tescil, TTSG ve Oda Ücreti',
        'Ticaret sicili tescil, değişiklik, temsilci ve terkin harçları; tasdikname harcı, TTSG kelime ücretleri ve İstanbul Ticaret Odası hizmet bedelleri tablosu.',
    ],
    'page:memur-maas-katsayilari' => [
        'Memur Maaş Katsayıları {Yıl}: Aylık, Taban, Yan Ödeme',
        'Memur aylık, taban aylık ve yan ödeme katsayıları: Temmuz 2026 aylık katsayı 1,575512. 2024’ten bu yana tüm dönemler, genelge künyeleri ve hesap örnekleri.',
    ],

    'page:zam-ve-oran-tablosu' => [
        '2027 Zam ve Oran Tablosu: Açıklananlar ve Bekleyenler',
        'Asgari ücret, emekli ve memur zammı, SGK tavanı, gelir vergisi dilimleri, MTV ve harçlarda 2027 değerleri: açıklananlar, bekleyenler, kaynak ve tarih.',
    ],
    'page:mtv-tutarlari' => [
        'MTV Tarifesi 2027: Motor Hacmine Göre Tutar Tablosu',
        '2026 ve 2027 otomobil MTV tarifesi yan yana: motor hacmine göre tutar tablosu, yaş ve değer dilimi kuralları, elektrikli araç oranı ve taksit son günleri.',
    ],
    'page:harc-tutarlari' => [
        'Harç Tutarları Tablosu 2027: 2026 ile Karşılaştırma',
        'Pasaport, sürücü belgesi, IMEI kayıt ve yargı harçlarının 2026 tutarları ile 2027 tutarları yan yana; artışın dayanağı ve harç sayılmayan bedeller.',
    ],

    // Rehber bölümü
    'page:kagit-fatura-kalkiyor-2027' => [
        'Kâğıt Fatura Kalkıyor mu? 2027 e-Arşiv Zorunluluğu',
        '1 Ocak 2027 itibarıyla işletme ve basit usul mükellefleri dahil faturaların tutarı ne olursa olsun e-Arşiv olarak düzenlenmesi; kapsam ve geçiş adımları.',
    ],
    'page:bilgi-fisi-kalkiyor-2027' => [
        'Bilgi Fişi 2027\'de Kalkıyor mu? 598 Sıra No.lu Tebliğ',
        '598 Sıra No.lu VUK Genel Tebliği ile 1 Ocak 2027\'de e-Belge mevzuatındaki bilgi fişi kalkıyor. Yazar kasa fişi sürüyor mu, satıcı ve alıcı ne yapmalı?',
    ],
    'page:vergi-sgk-borcu-yuzde-18-tecil' => [
        'Vergi ve SGK Borcuna %18 Tecil Faizi: 72 Ay Taksit 2027',
        'Vergi borcunda 05.02.2027, SGK prim borcunda 01.02.2027 son başvuru: yıllık %18 tecil faiziyle 72 aya kadar taksit. Kapsam, şartlar ve örnek hesap.',
    ],
    'page:2027de-neler-degisiyor' => [
        '2027\'de Neler Değişiyor? Vergi, SGK, Ticaret Hukuku',
        'Asgari ücret, %12,5 kurumlar vergisi, e-Arşiv, kredi kartı dilimleri, noter ve dava masrafları: 1 Ocak 2027\'de başlayanlar ve henüz beklenen tutarlar.',
    ],
    'page:yil-sonu-ve-yil-basi-muhasebe-islemleri-2027' => [
        'Yıl Sonu Muhasebe İşlemleri 2027: Tarihli Kontrol Listesi',
        '2026 kapanışı için sayım, amortisman, şüpheli alacak ve defter tasdiki; Ocak-Haziran 2027 geçici vergi, gelir ve kurumlar vergisi beyan tarihleri.',
    ],
    'page:taksi-hasilat-esasli-vergilendirme-2027' => [
        'Taksi Hasılat Esaslı Vergilendirme 2027: KDV %1,5',
        'Taksici 2027\'de KDV\'yi hasılatın %1,5\'i olarak öder, gelir vergisinde %10 kazanç sayabilir. Şartlar, başvuru süresi ve gerçek usulle örnek hesap.',
    ],
    'page:asgari-ucret-2027-degisen-tutarlar' => [
        '2027 Asgari Ücret 36.521 TL: Maliyet ve Değişen Tutarlar',
        '2027 asgari ücret brüt 42.966,00 TL, net 36.521,10 TL oldu. İşverene maliyeti, 2.270 TL destek, Bağ-Kur primi, SGK tavanı ve stajyer ücretinin yeni hâli.',
    ],
    'page:elektronik-pay-ve-karar-defteri-etds' => [
        'Elektronik Pay ve Karar Defteri: ETDS Kimlere Zorunlu?',
        '1.1.2026\'dan itibaren kurulan şirkette pay ve genel kurul defteri ETDS\'de, karar defteri isteğe bağlı. Kuruluş adımları, eski şirketin geçişi, ceza.',
    ],
    'page:mali-musavir-e-donusum-bedeli' => [
        'Mali Müşavirin Yıllık e-Dönüşüm Bedeli Neyi Karşılar?',
        'e-Defter\'e geçen firmada noter tasdiki kalktı, yerine yazılım, mali mühür, entegratör ve takip işi geldi. e-Dönüşüm bedelinin karşılığı ve tarifedeki yeri.',
    ],
    'page:bilanco-esasina-gecis-2027' => [
        '2027\'de Bilanço Esasına Kimler Geçiyor? 2026 Hadleri',
        '2026 hadleri: alış 2,5 milyon, satış 3,5 milyon, hizmet 1,2 milyon TL. %20 ve iki yıl kuralı, karma faaliyet örneği, e-Defter ve yıl sonu adımları.',
    ],
    'page:e-fatura-e-arsiv-zorunlulugu' => [
        'e-Fatura ve e-Arşiv Zorunluluğu {Yıl}: Eşikler ve Tarihler',
        'e-Fatura ve e-Arşiv zorunluluğunda genel ve sektörel hasılat eşikleri, geçiş tarihleri, hasılat şartı aranmayan gruplar ve serbest meslekte e-SMM kuralları.',
    ],
    'page:e-arsiv-portal-basvurusu' => [
        'e-Arşiv Portal Başvurusu ve İlk Faturanın Kesilmesi',
        'GİB e-Belge Portalı başvurusunu kimlerin hangi bilgilerle yapabileceği, kullanıcı kodu ve şifrenin alınması ve ilk e-Arşiv faturanın onaylanması adım adım.',
    ],
    'page:resmi-tatiller-2027' => [
        '2027 Resmî Tatiller: Bayramlar, Arife ve Hafta Sonları',
        '2027 resmî tatil günleri: Ramazan Bayramı 9–11 Mart, Kurban Bayramı 16–19 Mayıs, arife yarım günleri, hafta sonuna denk gelenler ve tatil mesaisi ücreti.',
    ],
    // Şirket kuruluşu rehberleri (2026-12; mevcut kurulumlara migration 0046)
    'page:sahis-sirketi-nasil-kurulur' => [
        'Şahıs Şirketi Nasıl Kurulur? Adımlar, Belgeler ve Bağ-Kur',
        'Şahıs şirketi açma adımları: 10 günde işe başlama bildirimi, basit usul ve büyükşehir kuralı, esnaf ya da ticaret sicili, Bağ-Kur ve 2027 e-Arşiv geçişi.',
    ],
    'page:limited-sirket-nasil-kurulur' => [
        'Limited Şirket Nasıl Kurulur? Sermaye, Masraf ve Vergiler',
        'Limited şirket kuruluşu: 50.000 TL sermaye ve 24 ay ödeme süresi, MERSİS ve sicil adımları, harç istisnası, ortakların Bağ-Kur\'u ve kurumlar vergisi.',
    ],
    'tool:yillik-izin-hesaplama' => [
        'Yıllık İzin Hesaplama {Yıl}: Gün ve İzin Ücreti',
        'Kıdeminize ve yaşınıza göre yıllık ücretli izin gününüzü, iş günü sayımını ve işten ayrılışta kullanılmayan izin ücretini örnekle hesaplayın.',
    ],
    'tool:issizlik-maasi-hesaplama' => [
        'İşsizlik Maaşı Hesaplama {Yıl}: Tutar ve Süre',
        'Son 4 aylık brüt kazancınız ve prim gününüzle işsizlik maaşı tutarını, kaç ay alacağınızı ve damga vergisi sonrası net ödemeyi örnekle hesaplayın.',
    ],
    'tool:gecici-vergi-hesaplama' => [
        'Geçici Vergi Hesaplama {Yıl}: Dönem Dönem',
        'Kümülatif dönem kazancından geçici vergiyi ve önceki dönemlerin mahsubunu hesaplayın; gelir ve kurumlar vergisi mükellefleri için dönem son ödeme günleri.',
    ],
    'tool:kar-dagitimi-hesaplama' => [
        'Temettü ve Kâr Dağıtımı Hesaplama {Yıl}',
        'Dağıtılacak kârdan temettü stopajını, ortaklara net kâr payını ve gerçek kişi ortağın beyan durumunu hesaplayın; yedek akçe ve ortak türü ayrımıyla.',
    ],
    'tool:binek-oto-gider-kisitlamasi-hesaplama' => [
        'Binek Oto Gider Kısıtlaması Hesaplama {Yıl}',
        'Binek otomobil kira, amortisman, ÖTV-KDV ve işletme giderlerinde gider yazılabilecek ve KKEG olacak tutarı yıllara göre örnekleriyle hesaplayın.',
    ],
    'tool:yeniden-degerleme-hesaplama' => [
        'Yeniden Değerleme Hesaplama: VUK Mük. 298/Ç',
        'Amortismana tabi iktisadi kıymetlerin VUK mükerrer 298/Ç kapsamında yeniden değerlenmiş tutarını, değer artışını ve yeni amortismanı hesaplayın.',
    ],
    'tool:pismanlik-zammi-hesaplama' => [
        'Pişmanlık Zammı ve Gecikme Faizi Hesaplama',
        'Pişmanlıkla beyanda pişmanlık zammını ve ikmalen tarhiyatta gecikme faizini aylık dönem oranlarıyla hesaplayın; ay ay oran ve tutar dökümüyle birlikte.',
    ],
    'tool:yasal-faiz-hesaplama' => [
        'Yasal Faiz Hesaplama {Yıl}: Ticari ve Temerrüt',
        'Alacağınıza dönemsel oranlarla yasal faiz ve ticari temerrüt (avans) faizini gün gün hesaplayın; oran değiştikçe dönemler ayrı satırda gösterilir.',
    ],
    // İçerik SEO 2026-12 (mevcut kurulumlara migration 0036): önceden kaydı olmayan araçlar
    // Vergi Hesaplamaları
    'tool:toplu-kdv-hesaplama' => [
        'Toplu KDV Hesaplama: Fiyat Listesi KDV',
        'Excel\'den yapıştırdığınız fiyat listesinin KDV dahil ve hariç tutarlarını satır satır, farklı oranlarla tek seferde hesaplayın; sonucu tablo olarak alın.',
    ],
    'tool:tevkifat-kodu-bul' => [
        'KDV Tevkifat Kodları Listesi ve Kod Bulma',
        'İş türüne göre KDV tevkifat kodunu ve oranını bulun; e-Fatura\'da kullanılan kısmi ve tam tevkifat kodlarının aranabilir listesi, iş türü açıklamalarıyla.',
    ],
    'tool:asgari-kurumlar-vergisi-hesaplama' => [
        'Asgari Kurumlar Vergisi Hesaplama {Yıl}',
        'İndirim ve istisnalar öncesi kurum kazancı üzerinden asgari kurumlar vergisini hesaplayın ve hesaplanan kurumlar vergisiyle örnekle karşılaştırın.',
    ],
    'tool:emlak-vergisi-hesaplama' => [
        'Emlak Vergisi Hesaplama {Yıl}: Konut ve Arsa',
        'Konut, işyeri, arsa ve arazi için emlak vergisini vergi değeri ve büyükşehir oranlarıyla hesaplayın; Mayıs ve Kasım taksitleri dahil, örnek hesapla.',
    ],
    'tool:degerli-konut-vergisi-hesaplama' => [
        'Değerli Konut Vergisi Hesaplama {Yıl}',
        'Emlak vergi değerine göre değerli konut vergisini dilimli oranlarla hesaplayın; alt sınır, istisnalar, hisseli konut ve ödeme taksitleriyle birlikte.',
    ],
    'tool:tapu-harci-hesaplama' => [
        'Tapu Harcı Hesaplama {Yıl}: Alıcı ve Satıcı',
        'Satış bedeline göre alıcı ve satıcı tapu harcını (%2 + %2) ve döner sermaye ücretini hesaplayın; ev alım-satımının toplam masrafı tek tabloda gösterilir.',
    ],
    'tool:harc-hesaplama' => [
        'Pasaport, Ehliyet, IMEI ve Yurt Dışı Çıkış Harcı {Yıl}',
        'Pasaport, ehliyet ve kimlik kartı harçlarını, yurt dışından getirilen telefonun IMEI kayıt harcını ve yurt dışı çıkış harcını güncel tarifeyle hesaplayın.',
    ],
    'tool:veraset-ve-intikal-vergisi-hesaplama' => [
        'Veraset ve İntikal Vergisi Hesaplama {Yıl}',
        'Miras ve bağış yoluyla intikallerde istisna tutarları ve dilimli tarifeyle veraset ve intikal vergisini mirasçı başına hesaplayın; taksit tutarları dahil.',
    ],
    'tool:vergi-cezasi-hesaplama' => [
        'Vergi Cezası Hesaplama {Yıl}: Ziya ve Usulsüzlük',
        'Vergi ziyaı, usulsüzlük ve özel usulsüzlük cezalarını güncel tutarlarla hesaplayın; uzlaşma ve indirim senaryolarında ödenecek tutarı karşılaştırın.',
    ],
    'tool:otv-hesaplama' => [
        'ÖTV Hesaplama {Yıl}: Binek Araç ve Motosiklet ÖTV',
        'Otomobil ve motosiklette vergisiz fiyat, motor hacmi ve matraha göre ÖTV ve KDV dahil satış fiyatını hesaplayın; elektrikli, hibrit ve geri hesap.',
    ],
    'tool:esnaf-muafiyeti-kontrol' => [
        'Esnaf Muafiyeti ve Basit Usul Kontrolü {Yıl}',
        'Faaliyetinizin esnaf muaflığı ya da basit usul kapsamında olup olmadığını {Yıl} hadleriyle kontrol edin; internet satışı ve el emeği koşulları.',
    ],
    'tool:ucret-geliri-beyan-kontrolu' => [
        'Ücret Geliri Beyanı {Yıl}: İki İşveren Kontrolü',
        'Birden fazla işverenden ücret alanlar için beyanname verme zorunluluğunu ve beyanla doğacak ek vergiyi hesaplayın; beyan sınırı kontrolüyle.',
    ],
    'tool:engellilik-indirimi-hesaplama' => [
        'Engelli Vergi İndirimi Hesaplama {Yıl}',
        'Engellilik derecesine göre aylık indirim tutarını ve ücretteki gelir vergisi avantajını ay ay hesaplayın; 1., 2. ve 3. derece tutarları karşılaştırmalı.',
    ],
    'tool:stopaj-hesaplama' => [
        'Stopaj Hesaplama {Yıl}: Oranlar, Brüt ve Net',
        'Serbest meslek, kira, telif, hakediş ve kâr payı ödemelerinde stopaj tutarını, brütten nete ve netten brüte hesaplayın; güncel oran tablosu.',
    ],
    // Bordro, SGK ve Tazminat
    'tool:yemek-ve-yol-istisnasi-hesaplama' => [
        'Yemek ve Yol İstisnası {Yıl}: Günlük Tutar',
        'Yemek kartı, nakit yemek ve yol yardımında gelir vergisi ve SGK istisnasını, ücrete eklenecek tutarı ve damga vergisini {Yıl} tutarlarıyla hesaplayın.',
    ],
    'tool:resmi-tatil-mesaisi-hesaplama' => [
        'Resmî Tatil ve Bayram Mesaisi Hesaplama',
        'Ulusal bayram ve genel tatilde çalışılan günler için ek ücreti, saatlik ve günlük esasla brüt ve net hesaplayın; arife yarım günü ve tatil listesiyle.',
    ],
    'tool:rapor-parasi-hesaplama' => [
        'Rapor Parası Hesaplama {Yıl}: İş Göremezlik',
        'Hastalık, iş kazası ve analık raporunda SGK geçici iş göremezlik ödeneğini gün sayısı ve kazancınıza göre hesaplayın; ayakta ve yatarak tedavi ayrımıyla.',
    ],
    'tool:harcirah-hesaplama' => [
        'Memur Harcırahı Hesaplama {Yıl}: Gündelik ve Yolluk',
        'Yurt içi geçici görev yolluğunda gündelik, konaklama ve yol giderinden oluşan harcırahı kadro derecesi ve gün sayısına göre örnekle hesaplayın.',
    ],
    'tool:kisa-calisma-odenegi-hesaplama' => [
        'Kısa Çalışma Ödeneği Hesaplama {Yıl}',
        'Son 12 aylık kazancınıza göre kısa çalışma ödeneğinin günlük ve aylık tutarını, üst sınırını ve şartlarını hesaplayın; ödenek süresi ve damga kesintisiyle.',
    ],
    'tool:huzur-hakki-hesaplama' => [
        'Huzur Hakkı Hesaplama {Yıl}: Brüt ve Net',
        'Yönetim kurulu üyelerine ödenen huzur hakkında gelir vergisi, damga vergisi ve SGK kesintilerini brütten nete hesaplayın; ortak olan ve olmayan üye ayrımı.',
    ],
    'tool:sgk-isten-cikis-kodlari' => [
        'SGK İşten Çıkış Kodları Listesi ve Anlamları',
        'SGK işten ayrılış kodlarının listesi: hangi kodla kıdem tazminatı, ihbar tazminatı ve işsizlik maaşı alınır; istifa, emeklilik ve fesih kodları.',
    ],
    'tool:bes-devlet-katkisi-hesaplama' => [
        'BES Devlet Katkısı Hesaplama {Yıl}',
        'Aylık katkı payınıza göre BES devlet katkısını, yıllık üst sınırı ve hak ediş sürelerini hesaplayın; sistemde kalınan yıla göre hak edilen katkı oranıyla.',
    ],
    // Faiz ve Gecikme
    'tool:mevduat-faizi-hesaplama' => [
        'Mevduat Faizi Hesaplama {Yıl}: Net Getiri',
        'Anapara, faiz oranı ve vadeye göre mevduatın brüt faizini, stopaj kesintisini ve net getirisini hesaplayın; 32 gün, 3 ay ve 1 yıl örnekleri.',
    ],
    'tool:kredi-hesaplama' => [
        'Kredi Hesaplama: Eşit Taksit, Eşit Anapara ve Balon',
        'Eşit taksitli, eşit anaparalı ya da balon ödemeli kredide taksiti, KKDF ve BSMV dahil toplam geri ödemeyi ve ay ay faiz, vergi, anapara planını çıkarın.',
    ],
    'tool:kredi-erken-kapama-hesaplama' => [
        'Kredi Erken Kapama Hesaplama: Kalan Borç',
        'Kalan anapara, işlemiş faiz ve erken ödeme ücretiyle krediyi bugün kapatmak için ödenecek tutarı ve faiz kazancını hesaplayın; erken ödeme ücreti sınırı.',
    ],
    'tool:kredi-karti-gecikme-faizi-hesaplama' => [
        'Kredi Kartı Gecikme Faizi Hesaplama {Yıl}',
        'Kredi kartı borcunuzda asgari ödeme tutarını, akdi ve gecikme faizini TCMB azami oranları, KKDF ve BSMV ile hesaplayın; asgari ödenmezse oluşan faiz dahil.',
    ],
    'tool:adat-hesaplama' => [
        'Adat Hesaplama: Cari Hesap Faizi ve Cetvel',
        'Borç ve alacak hareketlerinden adat cetvelini, net faiz tutarını ve KDV\'li faiz faturası özetini hesaplayın; Excel\'den yapıştırma desteği ve örnek.',
    ],
    'tool:faiz-hesaplama' => [
        'Faiz Hesaplama: Basit ve Bileşik Faiz',
        'Anapara, oran ve süreyle basit faiz ve bileşik faiz getirisini hesaplayın; dönem dönem bileşik büyüme tablosu, 360/365 gün esası seçimi ve formül.',
    ],
    // Dönem Sonu ve Değerleme
    'tool:doviz-degerleme-hesaplama' => [
        'Döviz Değerleme Hesaplama: Dönem Sonu Kur',
        'Yabancı para varlık ve borçlarınızı dönem sonu TCMB döviz alış kuruyla değerleyin; kur farkı geliri, gideri ve hesap bazında yevmiye kaydı önerisi.',
    ],
    'tool:enflasyon-duzeltmesi-katsayisi' => [
        'Enflasyon Düzeltmesi Katsayısı Hesaplama',
        'İşlem ayı ve düzeltme ayının Yİ-ÜFE endekslerinden enflasyon düzeltmesi katsayısını ve düzeltilmiş tutarı hesaplayın; katsayı beş haneye yuvarlanır.',
    ],
    'tool:finansman-gider-kisitlamasi-hesaplama' => [
        'Finansman Gider Kısıtlaması Hesaplama: KKEG Tutarı',
        'Yabancı kaynak öz kaynağı aşan işletmelerde finansman giderinin kanunen kabul edilmeyen kısmını hesaplayın; aşan yabancı kaynağa düşen gider oranıyla.',
    ],
    'tool:gecmis-yil-zarari-mahsubu' => [
        'Geçmiş Yıl Zararı Mahsubu Hesaplama',
        'Önceki beş yılın zararlarını kurum ya da gelir vergisi matrahından yıl sırasıyla mahsup edin; kalan ve süresi dolan zararları örnekle tabloda görün.',
    ],
    'tool:kidem-tazminati-karsiligi-hesaplama' => [
        'Kıdem Tazminatı Karşılığı Hesaplama {Yıl}',
        'Çalışanlarınız için bilanço tarihindeki kıdem tazminatı karşılığını tavan kontrolüyle hesaplayın; çalışan bazında dönem gideri ve yevmiye kaydı önerisi.',
    ],
    'tool:stok-maliyeti-hesaplama' => [
        'Stok Maliyeti Hesaplama: FIFO ve Ortalama',
        'Giriş ve çıkış hareketlerinden FIFO, hareketli ve dönem sonu ağırlıklı ortalama yöntemleriyle satılan malın maliyetini ve kalan stoku hesaplayın.',
    ],
    'tool:kur-farki-hesaplama' => [
        'Kur Farkı Hesaplama: Kur Farkı Faturası, KDV',
        'Dövizli faturada tahsilat ya da ödeme tarihindeki kur farkını, kur farkı faturasının KDV\'sini ve toplamını hesaplayın; lehte ve aleyhte fark ayrımıyla.',
    ],
    'tool:pesin-gider-dagitimi-hesaplama' => [
        'Gelecek Aylara Ait Giderler (180/280): Peşin Gider Dağıtımı',
        'Peşin ödenen sigorta, kira ve benzeri giderleri aylara dağıtın; 180-280 (gelirde 380-480) ayrımı, ay ay gider tablosu ve yevmiye kayıt önerisiyle birlikte.',
    ],
    'tool:reeskont-hesaplama' => [
        'Reeskont Hesaplama: İç ve Dış İskonto',
        'Alacak ve borç senetlerinin dönem sonu reeskont tutarını iç ve dış iskonto yöntemleriyle, TCMB oranlarıyla hesaplayın; senet bazında gün ve tutar dökümü.',
    ],
    // Ticari Hesaplamalar
    'tool:gun-hesaplama' => [
        'Gün Hesaplama: İki Tarih Arası Kaç Gün? Tarihe Gün Ekle',
        'İki tarih arasındaki gün, hafta ve ay farkını bulun ya da bir tarihe gün ekleyip çıkarın: 90 gün sonra hangi tarih? Başlangıç günü dahil seçeneğiyle.',
    ],
    'tool:zam-hesaplama' => [
        'Zam Hesaplama: Yüzde Zam ve İndirim Oranı',
        'Bir fiyata ya da maaşa yüzde zam veya indirim uygulayın, iki fiyat arasındaki zam oranını bulun ve zamlı fiyattan eski fiyatı formülüyle hesaplayın.',
    ],
    'tool:basabas-noktasi-hesaplama' => [
        'Başabaş Noktası Hesaplama: Formül ve Örnek',
        'Sabit gider, birim satış fiyatı ve değişken maliyetle başabaş satış miktarını ve tutarını, katkı payı oranıyla hesaplayın; hedef kâr için satış dahil.',
    ],
    'tool:noter-ucreti-hesaplama' => [
        'Noter Ücreti Hesaplama {Yıl}: Satış, Vekâletname',
        'Araç satışı, vekâletname ve sözleşmelerde noter harcı, değerli kâğıt bedeli ve noter ücretini {Yıl} tarifesiyle hesaplayın; kalem kalem döküm ve toplam.',
    ],
    'tool:defter-tasdik-ucreti-hesaplama' => [
        'Defter Tasdik Ücreti {Yıl}: Noter Fiyatları ve Hesaplama',
        'Noterde {Yıl} defter tasdik ücretini defter türü ve sayfa sayısına göre hesaplayın: harç, noter ücreti, yazı, onaylama ve KDV; açılış, ara, kapanış.',
    ],
    'tool:smmm-ucret-tarifesi-hesaplama' => [
        'SMMM Ücret Tarifesi {Yıl}: Defter Tutma ve Beyanname Ücreti',
        '{Yıl} asgari ücret tarifesine göre basit usul, işletme ve bilanço defteri tutma ücretini il grubu ve işçi sayısıyla hesaplayın; beyanname ücreti ve KDV.',
    ],
    'tool:yuzde-hesaplama' => [
        'Yüzde Hesaplama: Yüzde Kaç, Artış ve Azalış',
        'Bir sayının yüzdesini, bir sayının diğerinin yüzde kaçı olduğunu ve iki değer arasındaki yüzde artış ya da azalışı formülleriyle hesaplayın.',
    ],
    'tool:net-bugunku-deger-hesaplama' => [
        'Net Bugünkü Değer (NPV) ve İç Verim Oranı (IRR) Hesaplama',
        'Nakit akışları ve iskonto oranıyla net bugünkü değeri, iç verim oranını ve geri ödeme süresini dönem tablosuyla hesaplayın; yatırım kararları için.',
    ],
    'tool:vade-farki-hesaplama' => [
        'Vade Farkı Hesaplama ve Vade Farkı Faturası',
        'Geciken ödemeler için vade farkını gün ve oranla hesaplayın; KDV dahil vade farkı faturası tutarını ve faturaya yazılacak matrah ile KDV satırlarını görün.',
    ],
    'tool:iskonto-hesaplama' => [
        'İskonto Hesaplama: Zincir İskonto ve Net Fiyat',
        'Liste fiyatına tek ya da zincir iskonto uygulayın; toplam iskonto oranını, net fiyatı ve KDV dahil tutarı hesaplayın; ardışık iskontoların etkisiyle.',
    ],
    // Fatura ve Belge
    'tool:gider-pusulasi-hesaplama' => [
        'Gider Pusulası Hesaplama {Yıl}: Stopaj Oranı',
        'Esnaf muaflarından alınan mal ve hizmetlerde gider pusulası stopajını ve damga vergisini brütten nete ya da netten brüte formül ve örnekle hesaplayın.',
    ],
    'tool:mustahsil-makbuzu-hesaplama' => [
        'Müstahsil Makbuzu Hesaplama {Yıl}: Stopaj',
        'Çiftçiden alınan zirai ürünlerde müstahsil makbuzu stopajını, SGK kesintisini ve çiftçiye ödenecek net tutarı hesaplayın; ürün ve alıcı türüne göre oranla.',
    ],
    'tool:proforma-fatura' => [
        'Proforma Fatura Oluşturma ve Yazdırma',
        'Kalemleri, KDV oranlarını ve ödeme koşullarını girerek proforma faturayı tarayıcıda hazırlayın, yazdırın ya da PDF kaydedin; KDV oranına göre ara toplam.',
    ],
    'tool:fatura-iptal-suresi' => [
        'Fatura İptal ve İtiraz Süresi Hesaplama',
        'Faturanın tebliğ tarihinden itiraz için son günü ve e-Fatura, e-Arşiv iptal sürelerini hesaplayın; TTK ve VUK dayanakları ve tatil günü kaymasıyla.',
    ],
    // Doğrulama Araçları
    'tool:vergi-dairesi-kodlari' => [
        'Vergi Dairesi Kodu Nedir, Nerede Yazar? İl İl Kod Listesi',
        'Vergi dairesi kodu, dairenize verilen 6 haneli koddur; ilk 3 hane il plakasıdır. Vergi levhanızdaki daire adını yazın, kodunu GİB listesinden bulun.',
    ],
    // Yeni araçlar Y1 (2026-12-02, migration 0053)
    'tool:enflasyon-hesaplama' => [
        'Enflasyon Hesaplama: TÜFE ile Paranın Bugünkü Değeri',
        'Geçmişteki bir tutarın bugünkü değerini TÜFE ya da Yİ-ÜFE endeksiyle bulun; dönem enflasyonu, alım gücü kaybı ve zam ya da getirinin reel karşılığı.',
    ],
    'tool:kdv-beyannamesi-hesaplama' => [
        'KDV Beyannamesi Hesaplama: Ödenecek ve Devreden KDV',
        'Satış matrahı, tevkifatlı satışlar ve indirilecek KDV ile 1 No.lu KDV beyannamesinde ödenecek ya da sonraki döneme devreden KDV tutarını hesaplayın.',
    ],
    'tool:defter-tutma-usulu-tespiti' => [
        'Defter Tutma Usulü Tespiti: İşletme mi Bilanço mu?',
        'Yıllık alış, satış ve hasılatı VUK 177 hadleriyle karşılaştırın; işletme hesabından bilanço esasına geçiş ya da bilançodan işletmeye dönüş zamanını görün.',
    ],
    'tool:saatlik-ucret-hesaplama' => [
        'Saatlik Ücret Hesaplama {Yıl}: Günlük ve Haftalık Ücret',
        'Aylık brüt ya da net maaştan saatlik, günlük ve haftalık ücreti, saat ücretinden aylık ücreti hesaplayın; aylık ücretin neden 225 saate bölündüğü.',
    ],
    'tool:finansal-oran-analizi' => [
        'Finansal Oran Analizi: Cari Oran, Likidite ve Özkaynak',
        'Bilançodan cari oran, asit-test, özkaynak ve devir hızı oranlarını bulun; KİK ihale yeterlik kriterleri ve 6183 tecilinde likidite oranı kontrolü.',
    ],
    'tool:pazaryeri-kar-hesaplama' => [
        'Pazaryeri Komisyon ve Kâr Hesaplama {Yıl}: E-ticaret',
        'Pazaryeri satışında komisyon, kargo, KDV ve e-ticaret stopajı sonrası birim kârı ve hesaba geçen tutarı bulun; hedef kârdan satış fiyatını hesaplayın.',
    ],
    'tool:gumruk-vergisi-hesaplama' => [
        'Gümrük Vergisi Hesaplama {Yıl}: İthalat Maliyeti ve KDV',
        'İthalatta CIF kıymet, gümrük vergisi, İGV, KKDF, ÖTV ve KDV matrahını kalem kalem hesaplayın; posta, hızlı kargo ve reçeteli ilaç gönderileri dahil.',
    ],
    'tool:isten-cikis-hesaplama' => [
        'Tazminat Hesaplama {Yıl}: Kıdem, İhbar, İzin ve Son Maaş',
        'İşten çıkışta kıdem ve ihbar tazminatı, kullanılmamış izin ücreti ve son ay maaşını tek hesapta brüt ve net bulun; SGK, gelir ve damga vergisi kesintisi.',
    ],
    'tool:dogum-izni-hesaplama' => [
        'Doğum İzni Hesaplama {Yıl}: 8+16 Hafta ve Doğum Parası',
        'Doğum izninin başlangıç, bitiş ve işe dönüş tarihlerini 8+16 hafta kuralıyla hesaplayın; erken doğum, çoğul gebelik, yarım çalışma ve doğum parası.',
    ],
    'tool:emekli-ikramiyesi-hesaplama' => [
        'Memur Emekli İkramiyesi Hesaplama {Yıl} (4/c)',
        'Memur (4/c) emekli ikramiyesini derece, kademe, ek gösterge ve hizmet yılına göre {Yıl} katsayılarıyla hesaplayın; beş unsurun dökümü ve örnekler.',
    ],
    'tool:asgari-iscilik-hesaplama' => [
        'SGK Asgari İşçilik Hesaplama {Yıl}: İnşaat ve İhale',
        'Özel bina inşaatı ve ihale işlerinde SGK asgari işçilik tutarını, eksik işçilik farkını ve fark primini ÇŞB yapı yaklaşık birim maliyetleriyle hesaplayın.',
    ],
    'tool:dava-harci-hesaplama' => [
        'Dava Harcı Hesaplama {Yıl}: Peşin, Islah ve İstinaf Harcı',
        'Dava değerinden başvurma ve peşin harcı, gider avansını, ıslah harcını, karar sonrası bakiye harcı ve istinaf, temyiz harçlarını {Yıl} tarifesiyle bulun.',
    ],
    'tool:vekalet-ucreti-hesaplama' => [
        'Vekalet Ücreti Hesaplama: AAÜT 2027 Avukatlık Ücreti',
        'Avukatlık Asgari Ücret Tarifesiyle dava, kira, tahliye ve icra takibinde nispi ve maktu vekalet ücretini karar tarihindeki tarifeye göre hesaplayın.',
    ],
    'tool:icra-masrafi-hesaplama' => [
        'İcra Masrafı Hesaplama {Yıl}: Takip Harcı ve Tahsil Harcı',
        'İcra takibinde başvurma ve peşin harç, vekalet suret harcı, tebligat gideri, tahsil ve cezaevi harcı ile icra vekalet ücretini {Yıl} tarifesiyle bulun.',
    ],
    // Yeni araçlar Y2
    'tool:emlakci-komisyonu-hesaplama' => [
        'Emlakçı Komisyonu Hesaplama {Yıl}: Satış ve Kira',
        'Satışta bedelin %4\'ü, kirada bir aylık kira sınırıyla emlakçı hizmet bedelini, KDV\'sini ve alıcı ile satıcı payını yönetmeliğe göre hesaplayın.',
    ],
    'tool:menkul-kiymet-getiri-hesaplama' => [
        'Repo, Bono ve Fon Getirisi Stopaj Hesaplama {Yıl}',
        'Repo, hazine bonosu, tahvil, yatırım fonu ve eurobond getirisinde kesilen stopajı ve net getiriyi alış tarihine göre geçici 67. madde oranıyla bulun.',
    ],
    'tool:sahis-limited-karsilastirma' => [
        'Şahıs mı Limited mi? Vergi Yükü Karşılaştırma {Yıl}',
        'Aynı yıllık kârda şahıs işletmesinin gelir vergisini limited şirketin kurumlar vergisi, kâr payı stopajı ve ortak beyanıyla karşılaştırın; Bağ-Kur ayrı.',
    ],
    'tool:sermaye-artirimi-hesaplama' => [
        'Sermaye Artırımı Masrafı Hesaplama: Limited ve Anonim',
        'Limited ve anonim şirkette sermaye artırımında Rekabet Kurumu payını, harç ve damga istisnasını, oda, ilan ve noter ücretleriyle toplam masrafı bulun.',
    ],
    'tool:kambiyo-vergisi-hesaplama' => [
        'Kambiyo Vergisi Hesaplama {Yıl}: Döviz Alım BSMV',
        'Döviz alırken bankanın kestiği binde 2 kambiyo vergisini ve ödenecek toplamı hesaplayın; TL bütçeyle vergi dahil kaç dolar ya da avro alınacağını görün.',
    ],
    'tool:konaklama-vergisi-hesaplama' => [
        'Konaklama Vergisi Hesaplama {Yıl}: %1 ve %2 Oran',
        'Otel faturasında konaklama vergisini geceleme tarihindeki oranla, KDV ve toplamla hesaplayın; KDV dahil fiyattan matrahı ve vergiyi kuruşuna ayrıştırın.',
    ],
    'tool:kdv2-sorumlu-sifatiyla-hesaplama' => [
        'KDV-2 Hesaplama: Yurt Dışı Hizmet KDV ve Stopaj',
        'Yurt dışından hizmet alımında sorumlu sıfatıyla KDV ve dar mükellef stopajını hesaplayın; net ödemeyi brüte çevirin, anlaşma oranını kendiniz girin.',
    ],
    'tool:e-tebligat-sure-hesaplama' => [
        'e-Tebligat Tebliğ Tarihi ve Süre Hesaplama',
        'e-Tebligatın tebliğ sayıldığı 5. günü ve dava, uzlaşma, ceza indirimi, ödeme emri sürelerinin son gününü tatil ve adli ara vermeyle hesaplayın.',
    ],
    'tool:memur-maasi-hesaplama' => [
        'Memur Maaşı Hesaplama {Yıl}: Net Maaş, Vergi ve Kesintiler',
        'Memur maaşını derece, kademe, ek gösterge, yan ödeme, ÖHT ve ek ödeme oranıyla {Yıl} katsayılarına göre hesaplayın; aile yardımı, SGK, vergi ve net.',
    ],
    'tool:doviz-cevirici' => [
        'Döviz Çevirici: TCMB Kuru ile Tarihe Göre Kur Hesaplama',
        'TCMB gösterge kurlarıyla dolar, euro ve diğer dövizleri TL\'ye ya da birbirine çevirin; geçmiş bir tarihi, döviz veya efektif alış-satış kurunu seçin.',
    ],
    'tool:desi-hesaplama' => [
        'Desi Hesaplama: Kargo Desi ve Hacimsel Ağırlık',
        'Koli ölçülerinden kargo desisini ve hacimsel ağırlığı hesaplayın; gerçek ağırlıkla karşılaştırıp ücrete esas değeri ve çok kolide toplam desiyi bulun.',
    ],
    'tool:leasing-kredi-karsilastirma' => [
        'Leasing mi Kredi mi? Maliyet Karşılaştırma Hesaplama',
        'Banka kredisi ile leasing teklifini KDV, BSMV, KKDF ve paranın zaman değeriyle karşılaştırın; iki seçeneğin net bugünkü değeri ve aradaki fark.',
    ],
    'tool:gss-primi-hesaplama' => [
        'GSS Primi Hesaplama {Yıl}: Genel Sağlık Sigortası',
        'Yalnız genel sağlık sigortalısı olanların aylık ve dönemlik GSS primini asgari ücret ve %6 oranla hesaplayın; gelir testi ön değerlendirmesi.',
    ],
    'tool:mazeret-izni-hesaplama' => [
        'Mazeret İzni Hesaplama: Evlilik, Ölüm, Babalık İzni',
        'Evlilik, ölüm, babalık ve engelli çocuk izninin işçi ve memur için kaç gün olduğunu, iznin son gününü ve işe dönüş tarihini gün gün hesaplayın.',
    ],
    'tool:ymm-tasdik-ucreti-hesaplama' => [
        'YMM Tasdik Ücreti Hesaplama {Yıl}: Tam Tasdik ve KDV İadesi',
        'YMM asgari ücret tarifesiyle tam tasdik ve KDV iade tasdik ücretini dilim dilim hesaplayın; asgari tutar, il grubu indirimi, KDV ve stopaj dahil.',
    ],
    // P2: şirket kuruluş masrafı
    'tool:sirket-kurulus-masrafi-hesaplama' => [
        'Şirket Kuruluş Masrafı Hesaplama {Yıl}: Ticaret Sicil Harcı',
        'Limited, anonim ve şahıs şirketi kuruluşunda, adres değişikliği, şube ve kapanışta ticaret sicili harcını, TTSG ilanını ve İTO oda ücretlerini hesaplayın.',
    ],
    'page:kira-geliri-beyannamesi-2027' => [
        'Kira Geliri Beyannamesi Mart 2027: Kim, Nasıl Verir?',
        '2026\'da konuttan 58.000 TL\'yi aşan kira alan ev sahibi Mart 2027\'de beyanname verir. İşyeri sınırı, gider seçimi, iki örnek hesap ve ödeme günleri.',
    ],
    'page:ucretli-yillik-beyanname-2027' => [
        'Ücretli Yıllık Beyanname Mart 2027: Kimler Verir?',
        '2026\'da ikinci işverenden 400.000 TL\'yi aşan matrahı olan ücretli Mart 2027\'de beyanname verir. İş değiştirenler, vergi mahsubu, iki örnek ve son günler.',
    ],
];
