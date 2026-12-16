<?php
declare(strict_types=1);

/**
 * "Site Adı Yardım" sohbet penceresinin karar ağacı ve niyet tablosu (tohum verisi).
 *
 * dugumler: anahtar => [mesaj => 1-3 söyleyiş (biri rastgele seçilir), secenekler => [etiket, tur, hedef]]
 *   tur: dugum (hedef = düğüm anahtarı) | baglanti (site içi yol) | whatsapp (hedef = hazır mesaja eklenecek kısa bağlam) | cozuldu
 * niyetler: serbest metin eşleştirmesi; ifadeler halk dilinde, aksansız ve kısaltmalı biçimleri de içerir.
 *
 * Mesajlar düz metindir. Hüküm vermez, araca ya da resmî tabloya yönlendirir; kişiye özel durumlar için WhatsApp'tan yazma seçeneği sunar.
 * WhatsApp seçeneği açılış düğümünde yoktur, en erken ikinci adımda çıkar.
 * Sayılar elle yazılmaz: {{ns:anahtar}} yer tutucuları (RateWidgets) güncel değeri basar.
 */
return [
    'surum' => 1,
    'dugumler' => [

        // ---------------------------------------------------------------- Açılış ve genel
        'baslangic' => [
            'mesaj' => [
                "Ne yapmak istiyorsunuz? Aşağıdan bir konu seçin ya da sorunuzu birkaç kelimeyle yazın.",
                "Hangi konuda yardım lazım? Bir seçeneğe dokunun veya kısaca yazın (ör. kıdem tazminatı, kira artışı).",
                "Merhaba. Konuyu seçerek ilerleyin ya da aradığınızı yazın: \"KDV dahil fiyat\", \"vergi dairesi telefonu\" gibi.",
            ],
            'secenekler' => [
                ['etiket' => "Hesaplama yapmak", 'tur' => 'dugum', 'hedef' => 'hesaplama'],
                ['etiket' => "Bir oran/tutar öğrenmek", 'tur' => 'dugum', 'hedef' => 'oran_tutar'],
                ['etiket' => "Kurum telefonu bulmak", 'tur' => 'dugum', 'hedef' => 'kurum_telefon'],
                ['etiket' => "Vergi/SGK sorum var", 'tur' => 'dugum', 'hedef' => 'vergi_sgk_soru'],
                ['etiket' => "Belge/fatura işlemleri", 'tur' => 'dugum', 'hedef' => 'belge_fatura'],
                ['etiket' => "Başka bir şey", 'tur' => 'dugum', 'hedef' => 'baska'],
            ],
        ],

        'anlasilamadi' => [
            'mesaj' => [
                "Yazdığınız ifade hazır yanıtlarla eşleşmedi. Farklı kelimelerle yeniden yazabilir, konu listesinden seçebilir ya da sorunuzu WhatsApp'tan iletebilirsiniz.",
                "Bu soru için hazır bir yanıt yok. Konu listesinden ilerleyin ya da sorunuzu WhatsApp'tan yazın.",
                "Bunu karşılayan bir yanıt bulunamadı. Daha kısa yazmak (ör. \"gecikme zammı\") çoğu zaman sonucu değiştirir.",
            ],
            'secenekler' => [
                ['etiket' => "Konu listesinden seç", 'tur' => 'dugum', 'hedef' => 'baslangic'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Hazır yanıtlarda bulunamayan soru"],
                ['etiket' => "Tüm araçların listesi", 'tur' => 'baglanti', 'hedef' => '/araclar'],
                ['etiket' => "Site içinde ara", 'tur' => 'baglanti', 'hedef' => '/arama'],
            ],
        ],

        'uzman' => [
            'mesaj' => [
                "Sorunuzu WhatsApp üzerinden iletebilirsiniz. Buradaki konuşmada izlediğiniz yol, hazır mesaja eklenir.",
                "WhatsApp'tan yazabilirsiniz; mesajın başında bu pencerede seçtiğiniz konu yer alır. Kişisel bilgilerinizi (TC kimlik, vergi no) yazmanız gerekmez.",
            ],
            'secenekler' => [
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Genel soru"],
                ['etiket' => "Önce konu listesine bakayım", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'tesekkur' => [
            'mesaj' => [
                "Rica ederiz. Başka bir konu olursa buraya yazmanız yeterli.",
                "İyi çalışmalar. Yeni bir sorunuz olursa pencere burada.",
            ],
            'secenekler' => [
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Hesaplama
        'hesaplama' => [
            'mesaj' => [
                "Hangi konuda hesap yapacaksınız?",
                "Hesabın konusu ne? Seçtikten sonra uygun araç çıkar.",
                "Konuyu seçin; bir sonraki adımda ilgili hesap aracı gelir.",
            ],
            'secenekler' => [
                ['etiket' => "Maaş ve bordro", 'tur' => 'dugum', 'hedef' => 'maas_bordro'],
                ['etiket' => "İşten ayrılış (kıdem, ihbar, işsizlik)", 'tur' => 'dugum', 'hedef' => 'isten_ayrilis'],
                ['etiket' => "Kira", 'tur' => 'dugum', 'hedef' => 'kira'],
                ['etiket' => "KDV ve tevkifat", 'tur' => 'dugum', 'hedef' => 'kdv'],
                ['etiket' => "Gecikme zammı, tecil, borç", 'tur' => 'dugum', 'hedef' => 'gecikme_tecil'],
                ['etiket' => "Emlak vergisi, MTV, tapu", 'tur' => 'dugum', 'hedef' => 'emlak_mtv'],
                ['etiket' => "Şirket kuruluşu, şahıs mı limited mi", 'tur' => 'dugum', 'hedef' => 'sirket'],
                ['etiket' => "Diğer hesaplar", 'tur' => 'dugum', 'hedef' => 'hesaplama_diger'],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'maas_bordro' => [
            'mesaj' => [
                "Brütten nete mi, netten brüte mi hesaplayacaksınız?",
                "Elinizdeki rakam brüt mü, net mi?",
                "Maaşta hangi yönde hesap lazım: brütten nete mi, netten brüte mi, yoksa işverenin toplam maliyeti mi?",
            ],
            'secenekler' => [
                ['etiket' => "Brütten nete", 'tur' => 'dugum', 'hedef' => 'maas_brut_net'],
                ['etiket' => "Netten brüte", 'tur' => 'dugum', 'hedef' => 'maas_net_brut'],
                ['etiket' => "İşverene toplam maliyet", 'tur' => 'dugum', 'hedef' => 'isveren_maliyeti'],
                ['etiket' => "Asgari ücret", 'tur' => 'dugum', 'hedef' => 'asgari_ucret'],
                ['etiket' => "Mesai, izin, rapor parası", 'tur' => 'dugum', 'hedef' => 'izin_mesai'],
                ['etiket' => "Memur maaşı", 'tur' => 'dugum', 'hedef' => 'memur'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Maaş/bordro"],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'maas_brut_net' => [
            'mesaj' => [
                "Brüt maaştan SGK işçi payı, işsizlik sigortası, gelir vergisi ve damga vergisi düşülünce net ücret kalır. Ayı seçerek hesaplarsanız yıl içindeki dilim geçişi de görünür.",
                "Brüt tutarı ve ayı girdiğinizde kesintiler tek tek listelenir; ocaktan aralığa her ayın neti ayrı çıkar, çünkü vergi matrahı yıl boyunca birikir.",
            ],
            'secenekler' => [
                ['etiket' => "Brütten nete maaş hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/maas-hesaplama'],
                ['etiket' => "Yemek ve yol istisnası", 'tur' => 'baglanti', 'hedef' => '/araclar/yemek-ve-yol-istisnasi-hesaplama'],
                ['etiket' => "Gelir vergisi dilimleri", 'tur' => 'baglanti', 'hedef' => '/oranlar/gelir-vergisi-dilimleri'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'maas_net_brut' => [
            'mesaj' => [
                "Anlaşılan net ücretin brüt karşılığı geriye doğru hesaplanır. Aynı net, yıl içinde vergi dilimi değiştikçe farklı bir brüte denk gelir.",
                "Net maaştan brüte dönmek için netten brüte aracı var; sonuç tablosunda brütün aydan aya nasıl değiştiği de görünür.",
            ],
            'secenekler' => [
                ['etiket' => "Netten brüte maaş hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/netten-brute-maas-hesaplama'],
                ['etiket' => "İşveren maliyetini de gör", 'tur' => 'baglanti', 'hedef' => '/araclar/isveren-maliyeti-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'isveren_maliyeti' => [
            'mesaj' => [
                "İşverenin toplam maliyeti, brüt ücrete SGK işveren payı ile işsizlik sigortası işveren payı eklenerek bulunur. Teşvik uygulanıyorsa maliyet düşer.",
                "Bir çalışanın aylık maliyeti brüt ücret artı işveren primleridir. Teşvikli hesap ayrı bir araçta.",
            ],
            'secenekler' => [
                ['etiket' => "İşveren maliyeti hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/isveren-maliyeti-hesaplama'],
                ['etiket' => "SGK teşviki hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/sgk-tesvik-hesaplama'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "İşveren maliyeti ve teşvik"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'asgari_ucret' => [
            'mesaj' => [
                "Bugün yürürlükteki asgari ücret brüt {{asgari:brut}} TL, net {{asgari:net}} TL (bekâr, teşviksiz).",
                "Asgari ücret şu an brüt {{asgari:brut}} TL; çalışanın eline geçen tutar {{asgari:net}} TL.",
            ],
            'secenekler' => [
                ['etiket' => "Asgari ücret tablosu", 'tur' => 'baglanti', 'hedef' => '/oranlar/asgari-ucret'],
                ['etiket' => "Asgari ücret hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/asgari-ucret-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'izin_mesai' => [
            'mesaj' => [
                "Çalışma süresi, izin ve ek ödemelerle ilgili araçlar aşağıda. Hangisi?",
                "Mesai, izin ya da rapor: aradığınız hesabı seçin.",
            ],
            'secenekler' => [
                ['etiket' => "Fazla mesai", 'tur' => 'baglanti', 'hedef' => '/araclar/fazla-mesai-hesaplama'],
                ['etiket' => "Resmî tatil ve bayram mesaisi", 'tur' => 'baglanti', 'hedef' => '/araclar/resmi-tatil-mesaisi-hesaplama'],
                ['etiket' => "Yıllık izin", 'tur' => 'baglanti', 'hedef' => '/araclar/yillik-izin-hesaplama'],
                ['etiket' => "Rapor parası", 'tur' => 'baglanti', 'hedef' => '/araclar/rapor-parasi-hesaplama'],
                ['etiket' => "Doğum izni", 'tur' => 'baglanti', 'hedef' => '/araclar/dogum-izni-hesaplama'],
                ['etiket' => "Saatlik ve günlük ücret", 'tur' => 'baglanti', 'hedef' => '/araclar/saatlik-ucret-hesaplama'],
                ['etiket' => "Harcırah", 'tur' => 'baglanti', 'hedef' => '/araclar/harcirah-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'memur' => [
            'mesaj' => [
                "Memur maaşı katsayılarla hesaplanır; bu dönemin aylık katsayısı {{memur:aylik}}.",
                "Memur maaşında aylık, taban ve yan ödeme katsayıları her altı ayda bir güncellenir. Şu anki aylık katsayı {{memur:aylik}}.",
            ],
            'secenekler' => [
                ['etiket' => "Memur maaşı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/memur-maasi-hesaplama'],
                ['etiket' => "Memur maaş zammı", 'tur' => 'baglanti', 'hedef' => '/araclar/memur-maas-zammi-hesaplama'],
                ['etiket' => "Katsayı tablosu", 'tur' => 'baglanti', 'hedef' => '/oranlar/memur-maas-katsayilari'],
                ['etiket' => "Memur emekli ikramiyesi", 'tur' => 'baglanti', 'hedef' => '/araclar/emekli-ikramiyesi-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- İşten ayrılış
        'isten_ayrilis' => [
            'mesaj' => [
                "İşten ayrılırken hangisini hesaplamak istiyorsunuz?",
                "Kıdem, ihbar ya da işsizlik maaşı: hangisi? Hepsini birlikte görmek için tek bir araç da var.",
            ],
            'secenekler' => [
                ['etiket' => "Kıdem tazminatı", 'tur' => 'dugum', 'hedef' => 'kidem'],
                ['etiket' => "İhbar tazminatı", 'tur' => 'dugum', 'hedef' => 'ihbar'],
                ['etiket' => "İşsizlik maaşı", 'tur' => 'dugum', 'hedef' => 'issizlik'],
                ['etiket' => "Hepsi bir arada (kıdem, ihbar, izin, son maaş)", 'tur' => 'baglanti', 'hedef' => '/araclar/isten-cikis-hesaplama'],
                ['etiket' => "SGK işten çıkış kodları", 'tur' => 'baglanti', 'hedef' => '/araclar/sgk-isten-cikis-kodlari'],
                ['etiket' => "Hakkım var mı, bilmiyorum", 'tur' => 'dugum', 'hedef' => 'isci_hak'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "İşten ayrılış"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'kidem' => [
            'mesaj' => [
                "Kıdem tazminatı en az 1 yıl çalışmada, her tam yıl için 30 günlük brüt giydirilmiş ücret üzerinden hesaplanır; yıldan artan süreler oranlanır, ücret tavanla sınırlıdır. {{kidem:baslangic}} itibarıyla tavan {{kidem:tavan}} TL.",
                "Bugün geçerli kıdem tazminatı tavanı {{kidem:tavan}} TL. Giriş ve çıkış tarihini, brüt ücreti ve düzenli yan ödemeleri girince tutar ve damga vergisi kesintisi çıkar.",
                "Kıdem hesabı için giriş-çıkış tarihi ve son brüt ücret yeterli; yemek, yol gibi düzenli ödemeler ücrete eklenir. Tavan şu an {{kidem:tavan}} TL.",
            ],
            'secenekler' => [
                ['etiket' => "Kıdem tazminatı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/kidem-tazminati-hesaplama'],
                ['etiket' => "Kıdem tavanı tablosu", 'tur' => 'baglanti', 'hedef' => '/oranlar/kidem-tazminati-tavani'],
                ['etiket' => "Hak kazanıp kazanmadığımı bilmiyorum", 'tur' => 'dugum', 'hedef' => 'isci_hak'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Kıdem tazminatı"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'kidem_tavani' => [
            'mesaj' => [
                "{{kidem:baslangic}} itibarıyla kıdem tazminatı tavanı {{kidem:tavan}} TL. Bir yıl için ödenecek tazminat bu tutarı geçemez.",
                "Kıdem tazminatı tavanı bugün {{kidem:tavan}} TL ({{kidem:baslangic}} tarihinden beri). Önceki dönemler tabloda.",
            ],
            'secenekler' => [
                ['etiket' => "Kıdem tavanı tablosu", 'tur' => 'baglanti', 'hedef' => '/oranlar/kidem-tazminati-tavani'],
                ['etiket' => "Kıdem tazminatı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/kidem-tazminati-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'ihbar' => [
            'mesaj' => [
                "İhbar süresi çalışma süresine göre 2 ile 8 hafta arasındadır; tazminat bu sürenin brüt giydirilmiş ücretiyle hesaplanır, gelir ve damga vergisi kesilir.",
                "İhbar tazminatında önce süre bulunur (2, 4, 6 ya da 8 hafta), sonra o sürenin ücreti hesaplanır. Giriş-çıkış tarihi ve brüt ücret yeterli.",
            ],
            'secenekler' => [
                ['etiket' => "İhbar tazminatı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/ihbar-tazminati-hesaplama'],
                ['etiket' => "Kıdem ve ihbar birlikte", 'tur' => 'baglanti', 'hedef' => '/araclar/isten-cikis-hesaplama'],
                ['etiket' => "Hak kazanıp kazanmadığımı bilmiyorum", 'tur' => 'dugum', 'hedef' => 'isci_hak'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "İhbar tazminatı"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'issizlik' => [
            'mesaj' => [
                "İşsizlik maaşı son 4 aylık brüt kazanç ortalamasının %40'ıdır ve brüt asgari ücretin %80'ini geçemez. Süre, son 3 yıldaki prim gününe göre 180, 240 ya da 300 gündür.",
                "Günlük ödenek son dört ayın prime esas kazancından hesaplanır, üst sınırı brüt asgari ücretin %80'i. Kaç ay alınacağı prim gün sayısına bağlı.",
            ],
            'secenekler' => [
                ['etiket' => "İşsizlik maaşı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/issizlik-maasi-hesaplama'],
                ['etiket' => "Kısa çalışma ödeneği", 'tur' => 'baglanti', 'hedef' => '/araclar/kisa-calisma-odenegi-hesaplama'],
                ['etiket' => "Hak kazanıp kazanmadığımı bilmiyorum", 'tur' => 'dugum', 'hedef' => 'isci_hak'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "İşsizlik maaşı"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'isci_hak' => [
            'mesaj' => [
                "Tazminat ve işsizlik maaşı hakkı; çıkış nedenine, çalışma süresine, prim günlerine ve feshin nasıl yapıldığına göre değişir. Bu, hazır yanıtla karara bağlanacak bir konu değil.",
                "Hak kazanıp kazanmadığınız belgelerinize ve ayrılış biçiminize bağlı. Genel çerçeve için çıkış kodları listesine bakılabilir; kendi durumunuz için WhatsApp'tan yazabilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "İşten ayrılış: hak durumu"],
                ['etiket' => "SGK işten çıkış kodları", 'tur' => 'baglanti', 'hedef' => '/araclar/sgk-isten-cikis-kodlari'],
                ['etiket' => "ALO 170 SGK hattı", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/alo-170-sgk-iletisim-merkezi'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Kira
        'kira' => [
            'mesaj' => [
                "Kirada hangi hesap?",
                "Kira artışı mı, işyeri kirasında stopaj mı, yoksa kira gelirinin vergisi mi?",
            ],
            'secenekler' => [
                ['etiket' => "Kira artış oranı", 'tur' => 'dugum', 'hedef' => 'kira_artis'],
                ['etiket' => "İşyeri kira stopajı", 'tur' => 'dugum', 'hedef' => 'kira_stopaj'],
                ['etiket' => "Kira geliri vergisi ve beyan", 'tur' => 'dugum', 'hedef' => 'kira_beyan'],
                ['etiket' => "Emlakçı komisyonu", 'tur' => 'baglanti', 'hedef' => '/araclar/emlakci-komisyonu-hesaplama'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Kira"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'kira_artis' => [
            'mesaj' => [
                "{{kira:uygulama-ay}} ayında yenilenen kira sözleşmelerinde uygulanabilecek en yüksek artış oranı %{{kira:oran}} (TÜFE 12 aylık ortalama).",
                "{{kira:uygulama-ay}} yenilemeleri için üst sınır %{{kira:oran}}. Mevcut kirayı ve yenileme ayını girince yeni kira bedeli çıkar.",
            ],
            'secenekler' => [
                ['etiket' => "Kira artışı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/kira-artis-orani-hesaplama'],
                ['etiket' => "Aylık kira artış oranları tablosu", 'tur' => 'baglanti', 'hedef' => '/oranlar/kira-artis-orani'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'kira_stopaj' => [
            'mesaj' => [
                "İşyeri kiralarında kiracı işletme, brüt kira üzerinden stopaj keser ve muhtasar beyannameyle öder. Elinizdeki tutar netse önce brüte çevrilir.",
                "Stopajlı kirada sözleşmedeki tutarın brüt mü net mi olduğu önemli; araç iki yönü de hesaplar.",
            ],
            'secenekler' => [
                ['etiket' => "Kira stopajı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/kira-stopaji-hesaplama'],
                ['etiket' => "Diğer stopaj türleri", 'tur' => 'baglanti', 'hedef' => '/araclar/stopaj-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'kira_beyan' => [
            'mesaj' => [
                "Konut kira gelirinde istisna tutarı, götürü ya da gerçek gider seçimi ve gelir vergisi dilimleri sonucu belirler. Hesap yıllık brüt kira geliriyle yapılır.",
                "Kira gelirinin vergisi için bir yılda tahsil edilen toplam kira yeterli; istisna ve gider yöntemi araçta seçilir.",
            ],
            'secenekler' => [
                ['etiket' => "Kira geliri vergisi hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/kira-geliri-vergisi-hesaplama'],
                ['etiket' => "Beyanname takvimi", 'tur' => 'baglanti', 'hedef' => '/beyanname-takvimi'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Kira geliri beyanı"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- KDV
        'kdv' => [
            'mesaj' => [
                "KDV'de hangi işlem?",
                "KDV dahil-hariç hesabı mı, tevkifat mı, beyanname mi?",
            ],
            'secenekler' => [
                ['etiket' => "KDV dahil / hariç", 'tur' => 'dugum', 'hedef' => 'kdv_hesap'],
                ['etiket' => "KDV tevkifatı", 'tur' => 'dugum', 'hedef' => 'kdv_tevkifat'],
                ['etiket' => "KDV beyannamesi, devreden KDV", 'tur' => 'dugum', 'hedef' => 'kdv_beyan'],
                ['etiket' => "Fiyat listesinde toplu KDV", 'tur' => 'baglanti', 'hedef' => '/araclar/toplu-kdv-hesaplama'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "KDV"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'kdv_hesap' => [
            'mesaj' => [
                "Elinizdeki tutar KDV dahil mi, hariç mi? Dahilse matrah ayrılır, hariçse KDV eklenir; iki yön de aynı araçta.",
                "KDV dahil tutardan matrahı ayırmak ya da hariç tutara KDV eklemek için oranı seçmeniz yeter (%1, %10, %20).",
            ],
            'secenekler' => [
                ['etiket' => "KDV hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/kdv-hesaplama'],
                ['etiket' => "KDV ve stopaj birlikteyse matrah", 'tur' => 'baglanti', 'hedef' => '/araclar/iki-bilinmeyenli-kdv-matrah-hesaplama'],
                ['etiket' => "Toplu fiyat listesi", 'tur' => 'baglanti', 'hedef' => '/araclar/toplu-kdv-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'kdv_tevkifat' => [
            'mesaj' => [
                "Tevkifatta KDV'nin bir kısmını alıcı beyan eder. Oran işin türüne göre değişir (ör. 2/10, 5/10, 9/10); önce doğru tevkifat kodunu bulmak gerekir.",
                "Tevkifatlı faturada önce işin kodu ve oranı belirlenir, sonra satıcının tahsil edeceği KDV ile alıcının ödeyeceği kısım ayrılır.",
            ],
            'secenekler' => [
                ['etiket' => "Tevkifat kodunu bul", 'tur' => 'baglanti', 'hedef' => '/araclar/tevkifat-kodu-bul'],
                ['etiket' => "KDV tevkifatı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/kdv-tevkifat-hesaplama'],
                ['etiket' => "Sorumlu sıfatıyla KDV (KDV-2)", 'tur' => 'baglanti', 'hedef' => '/araclar/kdv2-sorumlu-sifatiyla-hesaplama'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "KDV tevkifatı"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'kdv_beyan' => [
            'mesaj' => [
                "Ödenecek ya da devreden KDV, hesaplanan KDV'den indirilecek KDV düşülerek bulunur. Önceki aydan devreden tutar da indirime girer.",
                "Ay sonunda bakılacak rakam: hesaplanan KDV eksi indirilecek KDV. Sonuç artıysa ödenir, eksiyse sonraki aya devreder.",
            ],
            'secenekler' => [
                ['etiket' => "KDV beyannamesi hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/kdv-beyannamesi-hesaplama'],
                ['etiket' => "Beyanname son günleri", 'tur' => 'baglanti', 'hedef' => '/beyanname-takvimi'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "KDV beyannamesi"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Borç, gecikme, tecil
        'gecikme_tecil' => [
            'mesaj' => [
                "Borcun durumu hangisi?",
                "Vadesi geçmiş ya da geçecek borç için hangi hesap lazım?",
            ],
            'secenekler' => [
                ['etiket' => "Gecikme zammı", 'tur' => 'dugum', 'hedef' => 'gecikme_zammi'],
                ['etiket' => "Tecil ve taksit", 'tur' => 'dugum', 'hedef' => 'tecil'],
                ['etiket' => "Pişmanlıkla beyan", 'tur' => 'dugum', 'hedef' => 'pismanlik'],
                ['etiket' => "Borç yapılandırma", 'tur' => 'dugum', 'hedef' => 'yapilandirma'],
                ['etiket' => "Vergi cezası", 'tur' => 'dugum', 'hedef' => 'vergi_cezasi'],
                ['etiket' => "SGK ve Bağ-Kur borcu taksiti", 'tur' => 'baglanti', 'hedef' => '/araclar/sgk-borcu-taksitlendirme-hesaplama'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Vergi/SGK borcu"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'gecikme_zammi' => [
            'mesaj' => [
                "Vergi borçlarında gecikme zammı bugün aylık %{{gecikme:oran}}. Vade tarihinden ödeme gününe kadar işler; ay kesirleri için gün hesabı yapılır. SGK prim borçlarında ayrıca gecikme cezası uygulanır.",
                "Gecikme zammı oranı şu an aylık %{{gecikme:oran}}. Borç tutarını, vadeyi ve ödeme tarihini girince toplam zam çıkar; oran değişen aylar ayrı hesaplanır.",
            ],
            'secenekler' => [
                ['etiket' => "Gecikme zammı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/gecikme-zammi-hesaplama'],
                ['etiket' => "Gecikme zammı ve tecil faizi oranları", 'tur' => 'baglanti', 'hedef' => '/oranlar/gecikme-zammi-ve-tecil-faizi-orani'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'tecil' => [
            'mesaj' => [
                "Tecil, borcun vergi dairesinin onayıyla taksitlendirilmesidir; yıllık tecil faizi bugün %{{deger:vergi_tecil_faizi}}. Faiz hesaplanabilir, başvurunun kabulü ise vergi dairesine bağlıdır.",
                "Vergi dairesi alacaklarında tecil faizi yıllık %{{deger:vergi_tecil_faizi}}, SGK alacaklarında %{{deger:sgk_tecil_faizi}}. Taksit sayısını seçerek ödeme planını görebilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "Tecil faizi hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/tecil-faizi-hesaplama'],
                ['etiket' => "SGK borcu taksitlendirme", 'tur' => 'baglanti', 'hedef' => '/araclar/sgk-borcu-taksitlendirme-hesaplama'],
                ['etiket' => "Tecil başvurusu için WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Tecil başvurusu"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'pismanlik' => [
            'mesaj' => [
                "Pişmanlıkla beyanda vergi, gecikilen süre için pişmanlık zammıyla birlikte ödenir. Şartların sağlanıp sağlanmadığı her dosyada ayrıca değerlendirilir.",
                "Geç verilen beyanname için pişmanlık zammı araçta hesaplanır (gecikme faizi pişmanlıkta değil, ikmalen ya da re'sen tarhiyatta uygulanır). Şartların size uyup uymadığını WhatsApp'tan sorabilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "Pişmanlık zammı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/pismanlik-zammi-hesaplama'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Pişmanlıkla beyan"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'yapilandirma' => [
            'mesaj' => [
                "Yapılandırmada borç, düzenlemenin öngördüğü katsayı ve taksit sayısıyla yeniden hesaplanır. Kapsam ve başvuru süresi her düzenlemede ayrıca belirlenir.",
                "Taksit sayısını seçerek yapılandırılmış borcun peşin ve taksitli tutarlarını karşılaştırabilirsiniz. Başvuru yapıp yapamayacağınız borcun türüne ve dönemine bağlı.",
            ],
            'secenekler' => [
                ['etiket' => "Yapılandırma hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/yapilandirma-hesaplama'],
                ['etiket' => "SGK borcu taksitlendirme", 'tur' => 'baglanti', 'hedef' => '/araclar/sgk-borcu-taksitlendirme-hesaplama'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Borç yapılandırma"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'vergi_cezasi' => [
            'mesaj' => [
                "Ceza tutarı türüne (usulsüzlük, özel usulsüzlük, vergi ziyaı) ve indirim ya da uzlaşma seçeneklerine göre değişir. Genel hesap için araç var; size tebliğ edilmiş bir cezada ne yapılacağı belgeye bakılarak değerlendirilir.",
                "Vergi cezasında süreler tebliğ tarihinden işlemeye başlar. Tutarı araçla görebilirsiniz; itiraz, indirim ya da uzlaşma kararı belgeye bakılarak verilir; WhatsApp'tan yazabilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Vergi cezası"],
                ['etiket' => "Vergi cezası hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/vergi-cezasi-hesaplama'],
                ['etiket' => "Tebliğ tarihi ve süre hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/e-tebligat-sure-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Emlak, MTV, tapu
        'emlak_mtv' => [
            'mesaj' => [
                "Hangi vergi ya da harç?",
                "Ev, arsa ya da araçla ilgili hangi hesap?",
            ],
            'secenekler' => [
                ['etiket' => "Emlak vergisi", 'tur' => 'dugum', 'hedef' => 'emlak'],
                ['etiket' => "MTV (araç vergisi)", 'tur' => 'dugum', 'hedef' => 'mtv'],
                ['etiket' => "Tapu harcı", 'tur' => 'dugum', 'hedef' => 'tapu'],
                ['etiket' => "Ev satışında değer artış kazancı", 'tur' => 'baglanti', 'hedef' => '/araclar/deger-artis-kazanci-hesaplama'],
                ['etiket' => "Veraset ve intikal vergisi", 'tur' => 'baglanti', 'hedef' => '/araclar/veraset-ve-intikal-vergisi-hesaplama'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Emlak/araç vergisi"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'emlak' => [
            'mesaj' => [
                "Emlak vergisi belediyenin belirlediği değer üzerinden hesaplanır ve yılda iki taksitte ödenir: mayıs ve kasım sonu.",
                "Emlak vergisinde oran; konut, işyeri ya da arsa olmasına ve büyükşehir sınırında olup olmamasına göre değişir. Değeri girince yıllık tutar çıkar.",
            ],
            'secenekler' => [
                ['etiket' => "Emlak vergisi hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/emlak-vergisi-hesaplama'],
                ['etiket' => "Değerli konut vergisi", 'tur' => 'baglanti', 'hedef' => '/araclar/degerli-konut-vergisi-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'mtv' => [
            'mesaj' => [
                "MTV; aracın türüne, motor hacmine, yaşına ve 2018 ve sonrasında tescil edildiyse taşıt değerine göre belirlenir. Ocak ve temmuzda iki taksitte ödenir.",
                "Motorlu taşıtlar vergisi için motor hacmi, araç yaşı ve ilk tescil yılı yeterli; yeni araçlarda taşıt değeri de istenir.",
            ],
            'secenekler' => [
                ['etiket' => "MTV hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/mtv-hesaplama'],
                ['etiket' => "MTV tarifesi", 'tur' => 'baglanti', 'hedef' => '/oranlar/mtv-tutarlari'],
                ['etiket' => "Binek araç ÖTV", 'tur' => 'baglanti', 'hedef' => '/araclar/otv-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'tapu' => [
            'mesaj' => [
                "Tapu harcı alım-satımda beyan edilen değer üzerinden alıcıdan ve satıcıdan ayrı ayrı alınır. Döner sermaye ücreti ayrıca ödenir.",
                "Ev alırken çıkan masraflar: tapu harcı, döner sermaye ve varsa emlakçı komisyonu. Satış değerini girince harç tutarı çıkar.",
            ],
            'secenekler' => [
                ['etiket' => "Tapu harcı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/tapu-harci-hesaplama'],
                ['etiket' => "Emlakçı komisyonu", 'tur' => 'baglanti', 'hedef' => '/araclar/emlakci-komisyonu-hesaplama'],
                ['etiket' => "Satışta değer artış kazancı", 'tur' => 'baglanti', 'hedef' => '/araclar/deger-artis-kazanci-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Şirket
        'sirket' => [
            'mesaj' => [
                "Şirketle ilgili hangi konu?",
                "Kuruluş masrafı mı, şahıs-limited karşılaştırması mı, yoksa kurumlar vergisi mi?",
            ],
            'secenekler' => [
                ['etiket' => "Şahıs mı limited mi", 'tur' => 'dugum', 'hedef' => 'sahis_limited'],
                ['etiket' => "Kuruluş masrafı", 'tur' => 'dugum', 'hedef' => 'sirket_kurulus'],
                ['etiket' => "Kurumlar vergisi, kâr dağıtımı", 'tur' => 'dugum', 'hedef' => 'kurumlar'],
                ['etiket' => "Esnaf muaflığı, defter türü", 'tur' => 'dugum', 'hedef' => 'esnaf_defter'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Şirket kuruluşu"],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'sahis_limited' => [
            'mesaj' => [
                "Karşılaştırma, aynı kâr için şahıs işletmesinde gelir vergisini, limitedde kurumlar vergisi ile kâr dağıtımı stopajını yan yana koyar. Sonuç kâr düzeyine göre değişir.",
                "Hangisinin daha az vergi çıkardığı yıllık kâra ve kârın ne kadarının dağıtılacağına bağlı. Tahmini kârı girerek iki türü karşılaştırabilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "Şahıs mı limited mi karşılaştır", 'tur' => 'baglanti', 'hedef' => '/araclar/sahis-limited-karsilastirma'],
                ['etiket' => "Şahıs şirketi nasıl kurulur", 'tur' => 'baglanti', 'hedef' => '/rehber/sahis-sirketi-nasil-kurulur'],
                ['etiket' => "Limited şirket nasıl kurulur", 'tur' => 'baglanti', 'hedef' => '/rehber/limited-sirket-nasil-kurulur'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Şahıs mı limited mi"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'sirket_kurulus' => [
            'mesaj' => [
                "Kuruluşta noter, ticaret sicili tescil harcı, TTSG ilanı ve oda kayıt ücreti gibi kalemler çıkar. Şirket türünü ve sermayeyi girince toplam görünür.",
                "Limited ve anonim şirket kuruluş masrafları sermayeye göre değişir. Adım adım kuruluş için rehberler de var.",
            ],
            'secenekler' => [
                ['etiket' => "Kuruluş masrafı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/sirket-kurulus-masrafi-hesaplama'],
                ['etiket' => "Ticaret sicili harçları", 'tur' => 'baglanti', 'hedef' => '/oranlar/ticaret-sicili-harclari'],
                ['etiket' => "Limited şirket nasıl kurulur", 'tur' => 'baglanti', 'hedef' => '/rehber/limited-sirket-nasil-kurulur'],
                ['etiket' => "Şahıs şirketi nasıl kurulur", 'tur' => 'baglanti', 'hedef' => '/rehber/sahis-sirketi-nasil-kurulur'],
                ['etiket' => "Sermaye artırımı masrafı", 'tur' => 'baglanti', 'hedef' => '/araclar/sermaye-artirimi-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'kurumlar' => [
            'mesaj' => [
                "Kurumlar vergisi, geçici vergi ve kâr dağıtımında stopaj ayrı araçlarda hesaplanır. Hangisi?",
                "Şirket kazancının vergisi için aşağıdaki araçlardan birini seçin.",
            ],
            'secenekler' => [
                ['etiket' => "Kurumlar vergisi", 'tur' => 'baglanti', 'hedef' => '/araclar/kurumlar-vergisi-hesaplama'],
                ['etiket' => "Asgari kurumlar vergisi", 'tur' => 'baglanti', 'hedef' => '/araclar/asgari-kurumlar-vergisi-hesaplama'],
                ['etiket' => "Geçici vergi", 'tur' => 'baglanti', 'hedef' => '/araclar/gecici-vergi-hesaplama'],
                ['etiket' => "Kâr dağıtımı ve temettü stopajı", 'tur' => 'baglanti', 'hedef' => '/araclar/kar-dagitimi-hesaplama'],
                ['etiket' => "Geçmiş yıl zararı mahsubu", 'tur' => 'baglanti', 'hedef' => '/araclar/gecmis-yil-zarari-mahsubu'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Diğer hesaplar
        'hesaplama_diger' => [
            'mesaj' => [
                "Aşağıdakilerden biri mi?",
                "Diğer hesaplar şu başlıklarda toplanıyor. Bulamazsanız aracın adını yazın.",
            ],
            'secenekler' => [
                ['etiket' => "Amortisman ve dönem sonu", 'tur' => 'dugum', 'hedef' => 'amortisman'],
                ['etiket' => "Faiz ve kredi", 'tur' => 'dugum', 'hedef' => 'faiz_kredi'],
                ['etiket' => "Yüzde, zam, kâr marjı", 'tur' => 'dugum', 'hedef' => 'ticari'],
                ['etiket' => "SGK primi ve emeklilik", 'tur' => 'dugum', 'hedef' => 'sgk_emeklilik'],
                ['etiket' => "Gelir vergisi, stopaj, damga", 'tur' => 'dugum', 'hedef' => 'vergi_hesap'],
                ['etiket' => "Dava, icra, noter, harç", 'tur' => 'dugum', 'hedef' => 'harc_yargi'],
                ['etiket' => "Tarih ve gün hesabı", 'tur' => 'dugum', 'hedef' => 'tarih_gun'],
                ['etiket' => "Tüm araçlar", 'tur' => 'baglanti', 'hedef' => '/araclar'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'amortisman' => [
            'mesaj' => [
                "Amortisman, varlığın faydalı ömrüne göre belirlenen oranla normal ya da azalan bakiyeler yöntemiyle ayrılır. Önce oranı listeden bulup sonra araçta yöntemi seçebilirsiniz.",
                "Dönem sonu işlemlerinden hangisi? Amortisman oranı faydalı ömür listesinde, diğer değerleme hesapları ayrı araçlarda.",
            ],
            'secenekler' => [
                ['etiket' => "Amortisman hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/amortisman-hesaplama'],
                ['etiket' => "Amortisman oranları listesi", 'tur' => 'baglanti', 'hedef' => '/oranlar/amortisman-oranlari-faydali-omur'],
                ['etiket' => "Yeniden değerleme", 'tur' => 'baglanti', 'hedef' => '/araclar/yeniden-degerleme-hesaplama'],
                ['etiket' => "Döviz değerleme", 'tur' => 'baglanti', 'hedef' => '/araclar/doviz-degerleme-hesaplama'],
                ['etiket' => "Kıdem tazminatı karşılığı", 'tur' => 'baglanti', 'hedef' => '/araclar/kidem-tazminati-karsiligi-hesaplama'],
                ['etiket' => "Stok maliyeti (FIFO, ortalama)", 'tur' => 'baglanti', 'hedef' => '/araclar/stok-maliyeti-hesaplama'],
                ['etiket' => "Binek oto gider kısıtlaması", 'tur' => 'baglanti', 'hedef' => '/araclar/binek-oto-gider-kisitlamasi-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'faiz_kredi' => [
            'mesaj' => [
                "Faiz ve krediyle ilgili hangi hesap?",
                "Kredi taksiti, erken kapama, mevduat getirisi ya da yasal faiz: hangisi?",
            ],
            'secenekler' => [
                ['etiket' => "Kredi ve ödeme planı", 'tur' => 'baglanti', 'hedef' => '/araclar/kredi-hesaplama'],
                ['etiket' => "Kredi erken kapama", 'tur' => 'baglanti', 'hedef' => '/araclar/kredi-erken-kapama-hesaplama'],
                ['etiket' => "Mevduat faizi", 'tur' => 'baglanti', 'hedef' => '/araclar/mevduat-faizi-hesaplama'],
                ['etiket' => "Basit ve bileşik faiz", 'tur' => 'baglanti', 'hedef' => '/araclar/faiz-hesaplama'],
                ['etiket' => "Yasal faiz", 'tur' => 'baglanti', 'hedef' => '/araclar/yasal-faiz-hesaplama'],
                ['etiket' => "Kredi kartı gecikme faizi", 'tur' => 'baglanti', 'hedef' => '/araclar/kredi-karti-gecikme-faizi-hesaplama'],
                ['etiket' => "Leasing mi kredi mi", 'tur' => 'baglanti', 'hedef' => '/araclar/leasing-kredi-karsilastirma'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'ticari' => [
            'mesaj' => [
                "Ticari hesaplardan hangisi?",
                "Zam, iskonto, kâr marjı, vade farkı: aradığınızı seçin.",
            ],
            'secenekler' => [
                ['etiket' => "Yüzde hesaplama", 'tur' => 'baglanti', 'hedef' => '/araclar/yuzde-hesaplama'],
                ['etiket' => "Zam ve indirim", 'tur' => 'baglanti', 'hedef' => '/araclar/zam-hesaplama'],
                ['etiket' => "Kâr marjı", 'tur' => 'baglanti', 'hedef' => '/araclar/kar-marji-hesaplama'],
                ['etiket' => "İskonto", 'tur' => 'baglanti', 'hedef' => '/araclar/iskonto-hesaplama'],
                ['etiket' => "Vade farkı", 'tur' => 'baglanti', 'hedef' => '/araclar/vade-farki-hesaplama'],
                ['etiket' => "Pazaryeri komisyonu ve kâr", 'tur' => 'baglanti', 'hedef' => '/araclar/pazaryeri-kar-hesaplama'],
                ['etiket' => "Başabaş noktası", 'tur' => 'baglanti', 'hedef' => '/araclar/basabas-noktasi-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'sgk_emeklilik' => [
            'mesaj' => [
                "Emeklilik ve SGK ile ilgili hangisi?",
                "Ne zaman emekli olacağınızı, emekli maaşını ya da borçlanma tutarını ayrı araçlarla hesaplayabilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "Ne zaman emekli olurum", 'tur' => 'baglanti', 'hedef' => '/araclar/emeklilik-hesaplama'],
                ['etiket' => "Emekli maaşı", 'tur' => 'baglanti', 'hedef' => '/araclar/emekli-maasi-hesaplama'],
                ['etiket' => "Emekli zammı", 'tur' => 'baglanti', 'hedef' => '/araclar/emekli-zammi-hesaplama'],
                ['etiket' => "Doğum ve askerlik borçlanması", 'tur' => 'baglanti', 'hedef' => '/araclar/borclanma-hesaplama'],
                ['etiket' => "BES devlet katkısı", 'tur' => 'baglanti', 'hedef' => '/araclar/bes-devlet-katkisi-hesaplama'],
                ['etiket' => "SGK primi", 'tur' => 'dugum', 'hedef' => 'sgk_prim'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Emeklilik"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'vergi_hesap' => [
            'mesaj' => [
                "Hangi vergi hesabı?",
                "Gelir vergisi, stopaj ya da damga vergisi: aradığınızı seçin.",
            ],
            'secenekler' => [
                ['etiket' => "Gelir vergisi", 'tur' => 'baglanti', 'hedef' => '/araclar/gelir-vergisi-hesaplama'],
                ['etiket' => "Hangi dilimdeyim", 'tur' => 'baglanti', 'hedef' => '/araclar/gelir-vergisi-dilimleri'],
                ['etiket' => "Stopaj", 'tur' => 'baglanti', 'hedef' => '/araclar/stopaj-hesaplama'],
                ['etiket' => "Damga vergisi", 'tur' => 'baglanti', 'hedef' => '/araclar/damga-vergisi-hesaplama'],
                ['etiket' => "Ücret geliri beyan kontrolü", 'tur' => 'baglanti', 'hedef' => '/araclar/ucret-geliri-beyan-kontrolu'],
                ['etiket' => "Gümrük vergisi ve ithalat", 'tur' => 'baglanti', 'hedef' => '/araclar/gumruk-vergisi-hesaplama'],
                ['etiket' => "Engellilik indirimi", 'tur' => 'baglanti', 'hedef' => '/araclar/engellilik-indirimi-hesaplama'],
                ['etiket' => "Konaklama vergisi", 'tur' => 'baglanti', 'hedef' => '/araclar/konaklama-vergisi-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'harc_yargi' => [
            'mesaj' => [
                "Harç ve yargı giderlerinden hangisi?",
                "Dava harcı, icra masrafı, vekalet ücreti ya da pasaport-ehliyet harcı: seçin.",
            ],
            'secenekler' => [
                ['etiket' => "Dava harcı", 'tur' => 'baglanti', 'hedef' => '/araclar/dava-harci-hesaplama'],
                ['etiket' => "İcra masrafı", 'tur' => 'baglanti', 'hedef' => '/araclar/icra-masrafi-hesaplama'],
                ['etiket' => "Vekalet ücreti", 'tur' => 'baglanti', 'hedef' => '/araclar/vekalet-ucreti-hesaplama'],
                ['etiket' => "Noter ücreti", 'tur' => 'baglanti', 'hedef' => '/araclar/noter-ucreti-hesaplama'],
                ['etiket' => "Pasaport, ehliyet, kimlik, IMEI harcı", 'tur' => 'baglanti', 'hedef' => '/araclar/harc-hesaplama'],
                ['etiket' => "Harç tutarları tablosu", 'tur' => 'baglanti', 'hedef' => '/oranlar/harc-tutarlari'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'tarih_gun' => [
            'mesaj' => [
                "Tarih ve süreyle ilgili hangisi?",
                "İki tarih arası gün, iş günü, tebligat süresi ya da resmî tatiller: seçin.",
            ],
            'secenekler' => [
                ['etiket' => "İki tarih arası gün", 'tur' => 'baglanti', 'hedef' => '/araclar/gun-hesaplama'],
                ['etiket' => "İş günü", 'tur' => 'baglanti', 'hedef' => '/araclar/is-gunu-hesaplama'],
                ['etiket' => "e-Tebligat tebliğ tarihi", 'tur' => 'baglanti', 'hedef' => '/araclar/e-tebligat-sure-hesaplama'],
                ['etiket' => "2027 resmî tatiller", 'tur' => 'baglanti', 'hedef' => '/rehber/resmi-tatiller-2027'],
                ['etiket' => "Beyanname takvimi", 'tur' => 'baglanti', 'hedef' => '/beyanname-takvimi'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Oran ve tutarlar
        'oran_tutar' => [
            'mesaj' => [
                "Hangi oran ya da tutar?",
                "Hangi rakamı arıyorsunuz? Aşağıda en çok sorulanlar var; tümü oranlar sayfasında.",
            ],
            'secenekler' => [
                ['etiket' => "Asgari ücret", 'tur' => 'dugum', 'hedef' => 'asgari_ucret'],
                ['etiket' => "Kıdem tazminatı tavanı", 'tur' => 'dugum', 'hedef' => 'kidem_tavani'],
                ['etiket' => "SGK taban ve tavan", 'tur' => 'dugum', 'hedef' => 'sgk_taban_tavan'],
                ['etiket' => "Gecikme zammı ve tecil faizi", 'tur' => 'dugum', 'hedef' => 'gecikme_zammi'],
                ['etiket' => "Kira artış oranı", 'tur' => 'dugum', 'hedef' => 'kira_artis'],
                ['etiket' => "Gelir vergisi dilimleri", 'tur' => 'dugum', 'hedef' => 'gv_dilim'],
                ['etiket' => "Yasal faiz, reeskont", 'tur' => 'dugum', 'hedef' => 'faiz_oranlari'],
                ['etiket' => "Döviz kuru, enflasyon", 'tur' => 'dugum', 'hedef' => 'doviz_enflasyon'],
                ['etiket' => "Tüm oranlar", 'tur' => 'baglanti', 'hedef' => '/oranlar'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'sgk_taban_tavan' => [
            'mesaj' => [
                "Prime esas kazancın alt sınırı {{sgk:taban}} TL, üst sınırı {{sgk:tavan}} TL.",
                "SGK tabanı bugün {{sgk:taban}} TL, tavanı {{sgk:tavan}} TL. Tavanı aşan ücret kısmından prim kesilmez.",
            ],
            'secenekler' => [
                ['etiket' => "SGK taban ve tavan tablosu", 'tur' => 'baglanti', 'hedef' => '/oranlar/sgk-taban-tavan'],
                ['etiket' => "SGK primi hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/sgk-primi-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'gv_dilim' => [
            'mesaj' => [
                "Gelir vergisi tarifesi ücret ve ücret dışı gelirler için ayrı tablolarla uygulanır. Hangi dilimde olduğunuz yıllık matrahla bulunur.",
                "Dilim tablosu oranlar sayfasında; yıl içinde hangi aydan itibaren üst dilime geçeceğinizi araçla görebilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "Gelir vergisi dilimleri tablosu", 'tur' => 'baglanti', 'hedef' => '/oranlar/gelir-vergisi-dilimleri'],
                ['etiket' => "Hangi dilimdeyim", 'tur' => 'baglanti', 'hedef' => '/araclar/gelir-vergisi-dilimleri'],
                ['etiket' => "Gelir vergisi hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/gelir-vergisi-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'faiz_oranlari' => [
            'mesaj' => [
                "Kanuni (yasal) faiz bugün yıllık %{{yasalfaiz:oran}}, ticari temerrüt faizi yıllık %{{yasalfaiz:ticari}}. TCMB reeskont oranı %{{reeskont:oran}}, avans oranı %{{reeskont:avans}}.",
                "Yasal faiz yıllık %{{yasalfaiz:oran}}; ticari işlerde istenebilecek temerrüt faizi %{{yasalfaiz:ticari}}. Reeskont ve avans oranları ayrı tabloda.",
            ],
            'secenekler' => [
                ['etiket' => "Yasal faiz oranı tablosu", 'tur' => 'baglanti', 'hedef' => '/oranlar/yasal-faiz-orani'],
                ['etiket' => "Reeskont ve avans faizi", 'tur' => 'baglanti', 'hedef' => '/oranlar/reeskont-ve-avans-faiz-orani'],
                ['etiket' => "Kredi kartı azami faiz oranları", 'tur' => 'baglanti', 'hedef' => '/oranlar/kredi-karti-azami-faiz-oranlari'],
                ['etiket' => "Yasal faiz hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/yasal-faiz-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'doviz_enflasyon' => [
            'mesaj' => [
                "TCMB döviz kurları her iş günü güncellenir. Yıllık TÜFE değişimi şu an {{tufe:yillik}}.",
                "Kur ve enflasyonla ilgili tablolar ve çeviri araçları aşağıda. Son açıklanan yıllık enflasyon (TÜFE) {{tufe:yillik}}.",
            ],
            'secenekler' => [
                ['etiket' => "TCMB döviz kurları", 'tur' => 'baglanti', 'hedef' => '/oranlar/tcmb-doviz-kurlari'],
                ['etiket' => "Döviz çevirici", 'tur' => 'baglanti', 'hedef' => '/araclar/doviz-cevirici'],
                ['etiket' => "TÜFE endeksi", 'tur' => 'baglanti', 'hedef' => '/oranlar/tufe-endeksi-tablosu'],
                ['etiket' => "Yİ-ÜFE endeksi", 'tur' => 'baglanti', 'hedef' => '/oranlar/yi-ufe-endeksi'],
                ['etiket' => "Paranın bugünkü değeri (enflasyon)", 'tur' => 'baglanti', 'hedef' => '/araclar/enflasyon-hesaplama'],
                ['etiket' => "Döviz ve altın alımında kambiyo vergisi", 'tur' => 'baglanti', 'hedef' => '/araclar/kambiyo-vergisi-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Kurum telefonları
        'kurum_telefon' => [
            'mesaj' => [
                "Hangi kuruma ulaşmak istiyorsunuz?",
                "Kurum rehberinde İstanbul'daki vergi daireleri ve SGK merkezleri ile ülke geneli hatlar var. Hangisi?",
            ],
            'secenekler' => [
                ['etiket' => "Vergi dairesi", 'tur' => 'dugum', 'hedef' => 'vergi_dairesi'],
                ['etiket' => "SGK", 'tur' => 'dugum', 'hedef' => 'sgk_kurum'],
                ['etiket' => "GİB, VİMER, e-Belge destek", 'tur' => 'dugum', 'hedef' => 'gib_kurum'],
                ['etiket' => "Ticaret sicili", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/istanbul-ticaret-sicili-mudurlugu'],
                ['etiket' => "Ticaret odası", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/istanbul-ticaret-odasi'],
                ['etiket' => "Tüm kurum numaraları", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'vergi_dairesi' => [
            'mesaj' => [
                "Vergi dairelerinin telefon ve adresleri kurum rehberinde. Vergi dairesi kodunu arıyorsanız ayrı bir liste var.",
                "Vergi dairesinin numarasını rehberde ilçeye göre bulabilirsiniz. Genel sorular için VİMER hattı da var.",
            ],
            'secenekler' => [
                ['etiket' => "Vergi dairesi telefonları", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari?tur=vergi_dairesi'],
                ['etiket' => "Vergi dairesi kodları", 'tur' => 'baglanti', 'hedef' => '/araclar/vergi-dairesi-kodlari'],
                ['etiket' => "VİMER (Vergi İletişim Merkezi)", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/vergi-iletisim-merkezi-vimer'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'sgk_kurum' => [
            'mesaj' => [
                "SGK'nın ülke geneli hattı ALO 170. İl müdürlüğü ve sosyal güvenlik merkezlerinin numaraları rehberde.",
                "SGK merkezlerinin telefonları rehberde ilçeye göre listeli; genel sorular için ALO 170 kullanılır.",
            ],
            'secenekler' => [
                ['etiket' => "ALO 170 SGK", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/alo-170-sgk-iletisim-merkezi'],
                ['etiket' => "SGK merkezleri telefonları", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari?tur=sgk'],
                ['etiket' => "İstanbul SGK İl Müdürlüğü", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/istanbul-sosyal-guvenlik-il-mudurlugu'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'gib_kurum' => [
            'mesaj' => [
                "Gelir İdaresi'nin genel hattı VİMER; e-Fatura, e-Arşiv ve e-Defter teknik sorunları için e-Belge destek hattı ayrı.",
                "Vergi sorularında VİMER, e-Belge uygulamalarında GİB e-Belge destek hattı aranır. Numaralar kurum sayfalarında.",
            ],
            'secenekler' => [
                ['etiket' => "VİMER", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/vergi-iletisim-merkezi-vimer'],
                ['etiket' => "GİB e-Belge destek", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/gelir-idaresi-baskanligi-e-belge-uygulamalari'],
                ['etiket' => "Gelir İdaresi Başkanlığı", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/gelir-idaresi-baskanligi'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Vergi/SGK soruları
        'vergi_sgk_soru' => [
            'mesaj' => [
                "Sorunuz hangi konuda?",
                "Konuyu seçin. Genel bilgi ve ilgili araç gelir; kendi dosyanıza dair sorular için bir sonraki adımda WhatsApp'tan yazma seçeneği de var.",
            ],
            'secenekler' => [
                ['etiket' => "Beyanname son günleri", 'tur' => 'dugum', 'hedef' => 'beyanname_takvim'],
                ['etiket' => "Vergi cezası geldi", 'tur' => 'dugum', 'hedef' => 'vergi_cezasi'],
                ['etiket' => "Beyanname düzeltme", 'tur' => 'dugum', 'hedef' => 'beyanname_duzeltme'],
                ['etiket' => "Vergi incelemesi", 'tur' => 'dugum', 'hedef' => 'inceleme'],
                ['etiket' => "Borç tecili, taksit", 'tur' => 'dugum', 'hedef' => 'tecil'],
                ['etiket' => "SGK primi, teşvik", 'tur' => 'dugum', 'hedef' => 'sgk_prim'],
                ['etiket' => "Defter türü, esnaf muaflığı", 'tur' => 'dugum', 'hedef' => 'esnaf_defter'],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'beyanname_takvim' => [
            'mesaj' => [
                "Beyanname ve ödeme son günleri takvimde ay ay listeli; takvimi telefonunuzun takvimine de ekleyebilirsiniz.",
                "Muhtasar, KDV, geçici vergi ve diğer beyannamelerin son günleri beyanname takviminde. Son gün tatile denk gelirse takvim kaydırılmış tarihi gösterir.",
            ],
            'secenekler' => [
                ['etiket' => "Beyanname takvimi", 'tur' => 'baglanti', 'hedef' => '/beyanname-takvimi'],
                ['etiket' => "e-Tebligat süre hesabı", 'tur' => 'baglanti', 'hedef' => '/araclar/e-tebligat-sure-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'beyanname_duzeltme' => [
            'mesaj' => [
                "Verilmiş bir beyannamenin düzeltilmesi; hatanın türüne, verginin artıp azalmasına ve sürelere göre farklı yollarla yapılır. Hangi yolun uygun olduğu beyannamenin kendisine bakılarak belirlenir.",
                "Düzeltme beyannamesi, pişmanlık ya da düzeltme başvurusu: hangisinin gerektiği dosyaya göre değişir. Bu konuda WhatsApp'tan yazabilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Beyanname düzeltme"],
                ['etiket' => "Pişmanlık zammı hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/pismanlik-zammi-hesaplama'],
                ['etiket' => "VİMER'i ara", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/vergi-iletisim-merkezi-vimer'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'inceleme' => [
            'mesaj' => [
                "Vergi incelemesi, izaha davet ve tarhiyat süreçleri tamamen dosyaya özeldir; süreler tebliğ tarihinden başlar. Tebliğ tarihini hesaplamak için araç var; süreç dosyaya bakılarak değerlendirilir.",
                "İnceleme yazısı ya da izaha davet aldıysanız ilk bakılacak şey süre. Tebliğ tarihini araçla bulabilir, dosyanız için WhatsApp'tan yazabilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Vergi incelemesi"],
                ['etiket' => "e-Tebligat tebliğ tarihi", 'tur' => 'baglanti', 'hedef' => '/araclar/e-tebligat-sure-hesaplama'],
                ['etiket' => "Vergi Denetim Kurulu iletişim", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/vergi-denetim-inceleme'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'sgk_prim' => [
            'mesaj' => [
                "SGK primi, Bağ-Kur, GSS ya da teşvik: hangisi? Prime esas kazanç {{sgk:taban}} TL ile {{sgk:tavan}} TL arasında kalır.",
                "Prim hesapları ayrı araçlarda. Teşviklerde hangi desteğin uygulanabileceği işyerinin ve çalışanın durumuna bağlı.",
            ],
            'secenekler' => [
                ['etiket' => "SGK primi hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/sgk-primi-hesaplama'],
                ['etiket' => "Bağ-Kur primi", 'tur' => 'baglanti', 'hedef' => '/araclar/bag-kur-primi-hesaplama'],
                ['etiket' => "GSS primi", 'tur' => 'baglanti', 'hedef' => '/araclar/gss-primi-hesaplama'],
                ['etiket' => "SGK teşviki", 'tur' => 'baglanti', 'hedef' => '/araclar/sgk-tesvik-hesaplama'],
                ['etiket' => "Asgari işçilik (inşaat)", 'tur' => 'baglanti', 'hedef' => '/araclar/asgari-iscilik-hesaplama'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "SGK primi ve teşvik"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'esnaf_defter' => [
            'mesaj' => [
                "Basit usul, işletme defteri ya da bilanço esası; alış, satış ve hasılat tutarlarına göre belirlenir. Hadler her yıl güncellenir.",
                "Hangi defteri tutacağınız yıllık alış-satış ya da hasılat tutarına bağlı. Esnaf muaflığı için ayrı bir kontrol aracı var.",
            ],
            'secenekler' => [
                ['etiket' => "Defter tutma usulü tespiti", 'tur' => 'baglanti', 'hedef' => '/araclar/defter-tutma-usulu-tespiti'],
                ['etiket' => "Esnaf muaflığı ve basit usul", 'tur' => 'baglanti', 'hedef' => '/araclar/esnaf-muafiyeti-kontrol'],
                ['etiket' => "Defter tutma hadleri", 'tur' => 'baglanti', 'hedef' => '/oranlar/defter-tutma-hadleri'],
                ['etiket' => "SMMM ücret tarifesi", 'tur' => 'baglanti', 'hedef' => '/araclar/smmm-ucret-tarifesi-hesaplama'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Defter türü ve esnaf muaflığı"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Belge ve fatura
        'belge_fatura' => [
            'mesaj' => [
                "Belge ya da faturayla ilgili ne yapacaksınız?",
                "e-Arşiv kesmek mi, zorunluluk kontrolü mü, başka bir belge mi?",
            ],
            'secenekler' => [
                ['etiket' => "e-Arşiv fatura kesmek", 'tur' => 'dugum', 'hedef' => 'earsiv'],
                ['etiket' => "e-Fatura/e-Arşiv zorunluluğu", 'tur' => 'dugum', 'hedef' => 'efatura_zorunluluk'],
                ['etiket' => "Fatura iptali, itiraz süresi", 'tur' => 'dugum', 'hedef' => 'fatura_iptal'],
                ['etiket' => "Serbest meslek makbuzu", 'tur' => 'dugum', 'hedef' => 'smm'],
                ['etiket' => "Gider pusulası, müstahsil, proforma", 'tur' => 'dugum', 'hedef' => 'diger_belge'],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'earsiv' => [
            'mesaj' => [
                "e-Arşiv faturayı GİB portal bilgilerinizle bu sitede de düzenleyebilirsiniz; kullanıcı kodu ve şifre kaydedilmez. Portal başvurunuz yoksa önce rehbere bakın.",
                "e-Arşiv fatura için önce GİB e-Arşiv portal kaydı gerekir. Kayıtlıysanız faturayı buradan kesebilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "e-Arşiv fatura kes", 'tur' => 'baglanti', 'hedef' => '/araclar/e-arsiv-fatura'],
                ['etiket' => "e-Arşiv portal başvurusu", 'tur' => 'baglanti', 'hedef' => '/rehber/e-arsiv-portal-basvurusu'],
                ['etiket' => "GİB e-Belge destek hattı", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/gelir-idaresi-baskanligi-e-belge-uygulamalari'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "e-Arşiv fatura"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'efatura_zorunluluk' => [
            'mesaj' => [
                "e-Fatura ve e-Arşiv'e geçiş zorunluluğu brüt satış hasılatına ve sektöre göre belirlenir. Kontrol aracı yıl ve tutara göre sonucu gösterir.",
                "Kâğıt faturadan e-Belgeye geçiş eşikleri ve tarihleri rehberde; kendi tutarınızla kontrol için araç var.",
            ],
            'secenekler' => [
                ['etiket' => "Zorunluluk kontrolü", 'tur' => 'baglanti', 'hedef' => '/araclar/e-fatura-e-arsiv-zorunluluk-kontrolu'],
                ['etiket' => "Eşikler ve geçiş tarihleri", 'tur' => 'baglanti', 'hedef' => '/rehber/e-fatura-e-arsiv-zorunlulugu'],
                ['etiket' => "Kâğıt fatura 2027'de kalkıyor mu", 'tur' => 'baglanti', 'hedef' => '/rehber/kagit-fatura-kalkiyor-2027'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'fatura_iptal' => [
            'mesaj' => [
                "Fatura iptali ve itiraz süresi faturanın türüne ve düzenlenme tarihine göre hesaplanır. Tarihi girince son gün çıkar.",
                "Faturaya itiraz ya da iptal için son günü araçla bulabilirsiniz; süre geçmişse ne yapılacağı duruma göre değişir.",
            ],
            'secenekler' => [
                ['etiket' => "İptal ve itiraz süresi hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/fatura-iptal-suresi'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Fatura iptali"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'smm' => [
            'mesaj' => [
                "Serbest meslek makbuzunda brüt ücretten stopaj düşülür, KDV eklenir. Brüt, net ya da tahsil edilecek tutardan başlayabilirsiniz.",
                "Makbuzdaki brüt, stopaj, KDV ve net tutarlar birbirinden türetilir; elinizdeki herhangi biriyle hesap yapılır.",
            ],
            'secenekler' => [
                ['etiket' => "Serbest meslek makbuzu hesapla", 'tur' => 'baglanti', 'hedef' => '/araclar/serbest-meslek-makbuzu-hesaplama'],
                ['etiket' => "KDV ve stopaj birlikteyse matrah", 'tur' => 'baglanti', 'hedef' => '/araclar/iki-bilinmeyenli-kdv-matrah-hesaplama'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'diger_belge' => [
            'mesaj' => [
                "Hangi belge? Bugün fatura düzenleme sınırı {{deger:kdvtevkifat_alt_sinir}} TL; bu tutarı aşan satışta fatura zorunlu; altında da alıcı isterse düzenlenmesi gerekir.",
                "Gider pusulası, müstahsil makbuzu ya da proforma: seçin. Tutarı yazıyla yazmak için de bir araç var.",
            ],
            'secenekler' => [
                ['etiket' => "Gider pusulası", 'tur' => 'baglanti', 'hedef' => '/araclar/gider-pusulasi-hesaplama'],
                ['etiket' => "Müstahsil makbuzu", 'tur' => 'baglanti', 'hedef' => '/araclar/mustahsil-makbuzu-hesaplama'],
                ['etiket' => "Proforma fatura", 'tur' => 'baglanti', 'hedef' => '/araclar/proforma-fatura'],
                ['etiket' => "Tutarı yazıya çevir", 'tur' => 'baglanti', 'hedef' => '/araclar/tutari-yaziya-cevirme'],
                ['etiket' => "Fatura düzenleme sınırı", 'tur' => 'baglanti', 'hedef' => '/oranlar/fatura-duzenleme-siniri'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        // ---------------------------------------------------------------- Başka bir şey
        'baska' => [
            'mesaj' => [
                "Aradığınız konu aşağıdakilerden biri mi? Değilse sorunuzu yazın.",
                "Diğer konular burada. Listede yoksa birkaç kelimeyle yazmanız yeterli.",
            ],
            'secenekler' => [
                ['etiket' => "Vergi no, TC kimlik, IBAN doğrulama", 'tur' => 'dugum', 'hedef' => 'dogrulama'],
                ['etiket' => "Tarih, gün, resmî tatil", 'tur' => 'dugum', 'hedef' => 'tarih_gun'],
                ['etiket' => "Dava, icra, noter, harç", 'tur' => 'dugum', 'hedef' => 'harc_yargi'],
                ['etiket' => "Siteyle ilgili (hata, iletişim)", 'tur' => 'dugum', 'hedef' => 'site'],
                ['etiket' => "WhatsApp'tan yazmak istiyorum", 'tur' => 'dugum', 'hedef' => 'uzman'],
                ['etiket' => "Tüm araçlar", 'tur' => 'baglanti', 'hedef' => '/araclar'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başa dön", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'dogrulama' => [
            'mesaj' => [
                "Hangi numarayı doğrulayacaksınız? Araçlar numaranın biçimini ve kontrol hanesini denetler; kişinin ya da firmanın kaydını sorgulamaz.",
                "VKN, TC kimlik ve IBAN doğrulama ayrı araçlarda. Sonuç yalnız numaranın geçerli yapıda olup olmadığını gösterir.",
            ],
            'secenekler' => [
                ['etiket' => "Vergi kimlik numarası (VKN)", 'tur' => 'baglanti', 'hedef' => '/araclar/vkn-dogrulama'],
                ['etiket' => "TC kimlik numarası", 'tur' => 'baglanti', 'hedef' => '/araclar/tckn-dogrulama'],
                ['etiket' => "IBAN", 'tur' => 'baglanti', 'hedef' => '/araclar/iban-dogrulama'],
                ['etiket' => "Vergi dairesi kodları", 'tur' => 'baglanti', 'hedef' => '/araclar/vergi-dairesi-kodlari'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],

        'site' => [
            'mesaj' => [
                "Bir hesapta hata gördüyseniz bildirim formu var; diğer konular için iletişim sayfası kullanılır.",
                "Yanlış sonuç, eksik oran ya da çalışmayan bir sayfa için hata bildirimi gönderebilirsiniz.",
            ],
            'secenekler' => [
                ['etiket' => "Hata bildir", 'tur' => 'baglanti', 'hedef' => '/hata-bildir'],
                ['etiket' => "İletişim", 'tur' => 'baglanti', 'hedef' => '/iletisim'],
                ['etiket' => "Hakkımızda", 'tur' => 'baglanti', 'hedef' => '/hakkimizda'],
                ['etiket' => "WhatsApp'tan yazın", 'tur' => 'whatsapp', 'hedef' => "Site hakkında"],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],
        'konu_disi' => [
            'mesaj' => [
                "Bu konu sitedeki araçların kapsamında değil. Trafik ve geçiş cezaları, IMEI kaydı, bedelli askerlik ya da doğum yardımı gibi işlemler ilgili kurumun sayfasından ya da e-Devlet'ten yürütülür.",
                "Bunun için bir hesaplama aracımız yok; ilgili kurumun resmî sayfasına ya da e-Devlet'e bakmanız gerekir. Vergi, SGK, maaş ve fatura konularında yardımcı olabiliriz.",
            ],
            'secenekler' => [
                ['etiket' => "Konu listesinden seç", 'tur' => 'dugum', 'hedef' => 'baslangic'],
                ['etiket' => "Tüm araçlar", 'tur' => 'baglanti', 'hedef' => '/araclar'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
            ],
        ],

        'hukuki' => [
            'mesaj' => [
                "Bu, hesaplamayla değil hukuki değerlendirmeyle yanıtlanan bir konu. İşçi alacaklarında ALO 170 ve zorunlu arabuluculuk, kira uyuşmazlıklarında arabuluculuk ve sulh hukuk mahkemesi yolu var; kendi durumunuz için bir avukata danışmanız gerekir.",
                "Ödenmeyen ücret ya da tahliye gibi uyuşmazlıklar hazır yanıtla çözülmez. Tutarı hesaplamak için araçlar var; hak ve süreç için bir avukata danışın.",
            ],
            'secenekler' => [
                ['etiket' => "ALO 170 SGK hattı", 'tur' => 'baglanti', 'hedef' => '/kurum-numaralari/alo-170-sgk-iletisim-merkezi'],
                ['etiket' => "Kira artış oranı", 'tur' => 'dugum', 'hedef' => 'kira_artis'],
                ['etiket' => "Kıdem tazminatı", 'tur' => 'dugum', 'hedef' => 'kidem'],
                ['etiket' => "Sorunum çözüldü", 'tur' => 'cozuldu', 'hedef' => ''],
                ['etiket' => "Başka bir şey sormak istiyorum", 'tur' => 'dugum', 'hedef' => 'baslangic'],
            ],
        ],
    ],

    'niyetler' => [
        // Genel
        ['anahtar' => 'selam', 'ifadeler' => ['merhaba', 'selam', 'slm', 'selamlar', 'iyi günler', 'iyi gunler', 'yardım', 'yardim', 'yardım eder misin', 'menü', 'ana menü', 'başa dön', 'basa don'], 'dugum' => 'baslangic', 'oncelik' => 0],
        ['anahtar' => 'tesekkur', 'ifadeler' => ['teşekkürler', 'tesekkurler', 'teşekkür ederim', 'tesekkur ederim', 'sağol', 'sağ ol', 'sagol', 'eyvallah', 'tşk', 'tsk', 'çok sağ olun', 'tamamdır', 'anladım'], 'dugum' => 'tesekkur', 'oncelik' => 0],
        ['anahtar' => 'uzman', 'ifadeler' => ['whatsapp', 'watsap', 'vatsap', 'uzmanla görüşmek', 'uzmana sormak', 'uzman', 'insanla konuşmak', 'canlı destek', 'canli destek', 'gerçek kişi', 'biriyle konuşmak istiyorum', 'müşteri hizmetleri', 'temsilci'], 'dugum' => 'uzman', 'oncelik' => 1],
        ['anahtar' => 'hesaplama_menu', 'ifadeler' => ['hesaplama yapmak', 'hesap yapmak', 'hesaplama', 'hesap makinesi', 'hesaplama aracı'], 'dugum' => 'hesaplama', 'oncelik' => 0],
        ['anahtar' => 'baska_menu', 'ifadeler' => ['başka bir şey', 'baska bir sey', 'diğer konular', 'başka konu'], 'dugum' => 'baska', 'oncelik' => 0],

        // Maaş ve bordro
        ['anahtar' => 'maas_genel', 'ifadeler' => ['maaş', 'maas', 'bordro', 'maaşım ne kadar', 'maas hesaplama', 'maaş hesaplama', 'ücret hesaplama', 'ucret', 'aylık ücret', 'bordro hesaplama', 'bordro hesaplamak'], 'dugum' => 'maas_bordro', 'oncelik' => 0],
        ['anahtar' => 'brut_net', 'ifadeler' => ['brütten nete', 'bruttan nete', 'brutten nete', 'brüt maaş', 'brut maas', 'brüt net', 'brüt ücret', 'net maaşım ne kadar', 'eline geçen', 'ele geçen', 'elime ne geçer', 'brüt maaşın neti', 'bruttan nete maas', 'brütten nete maaş'], 'dugum' => 'maas_brut_net', 'oncelik' => 1],
        ['anahtar' => 'net_brut', 'ifadeler' => ['netten brüte', 'netten bruta', 'netten brute', 'net brüt', 'net maaşın brütü', 'brüt karşılığı', 'net anlaştım brüt', 'netten brüt', 'brütü ne olmalı', 'brütü ne olur', 'elime geçsin'], 'dugum' => 'maas_net_brut', 'oncelik' => 2],
        ['anahtar' => 'istisna_maas', 'ifadeler' => ['asgari ücret istisnası', 'vergi istisnası maaş', 'agi', 'yemek kartı', 'yemek parası istisnası', 'yol parası', 'yemek ve yol'], 'dugum' => 'maas_brut_net', 'oncelik' => 1],
        ['anahtar' => 'isveren_maliyet', 'ifadeler' => ['işveren maliyeti', 'isveren maliyeti', 'personel maliyeti', 'çalışanın maliyeti', 'işçinin maliyeti', 'işveren payı', 'isveren payi', 'sgk işveren payı', 'toplam maliyet', 'işverene maliyeti', 'işverene maliyet', 'asgari ücretli maliyeti', 'asgari ücret maliyeti', 'eleman maliyeti'], 'dugum' => 'isveren_maliyeti', 'oncelik' => 1],
        ['anahtar' => 'asgari', 'ifadeler' => ['asgari ücret', 'asgari ucret', 'asgari', 'minimum ücret', 'asgari ücret ne kadar', 'asgari net', 'asgari brüt', 'asgari ücretli'], 'dugum' => 'asgari_ucret', 'oncelik' => 1],
        ['anahtar' => 'fazla_mesai', 'ifadeler' => ['fazla mesai', 'fazla mesaı', 'fazla calisma', 'fazla çalışma', 'mesai ücreti', 'mesai ucreti', 'mesai'], 'dugum' => 'izin_mesai', 'oncelik' => 1],
        ['anahtar' => 'yillik_izin', 'ifadeler' => ['yıllık izin', 'yillik izin', 'izin günü', 'kaç gün izin', 'izin hakkım', 'izin ücreti', 'kullanılmayan izin', 'yıllık iznim', 'yillik iznim', 'iznim', 'izin günlerim'], 'dugum' => 'izin_mesai', 'oncelik' => 1],
        ['anahtar' => 'rapor', 'ifadeler' => ['rapor parası', 'rapor parasi', 'iş göremezlik', 'is goremezlik', 'istirahat raporu', 'raporlu', 'hastalık raporu'], 'dugum' => 'izin_mesai', 'oncelik' => 1],
        ['anahtar' => 'dogum_izni', 'ifadeler' => ['doğum izni', 'dogum izni', 'analık izni', 'babalık izni', 'süt izni', 'mazeret izni', 'evlilik izni'], 'dugum' => 'izin_mesai', 'oncelik' => 1],
        ['anahtar' => 'bayram_mesai', 'ifadeler' => ['resmi tatil mesaisi', 'resmî tatil mesaisi', 'bayram mesaisi', 'bayramda çalışma', 'tatilde çalıştım', 'genel tatil ücreti', 'bayramda çalıştım', 'bayramda calistim'], 'dugum' => 'izin_mesai', 'oncelik' => 2],
        ['anahtar' => 'saatlik', 'ifadeler' => ['saatlik ücret', 'saatlik ucret', 'günlük ücret', 'gunluk ucret', 'yevmiye', 'saat ücreti'], 'dugum' => 'izin_mesai', 'oncelik' => 1],
        ['anahtar' => 'harcirah', 'ifadeler' => ['harcırah', 'harcirah', 'yolluk', 'huzur hakkı', 'huzur hakki'], 'dugum' => 'izin_mesai', 'oncelik' => 1],
        ['anahtar' => 'memur', 'ifadeler' => ['memur maaşı', 'memur maasi', 'memur zammı', 'memur zammi', 'memur katsayısı', 'katsayı', 'katsayi', 'emekli ikramiyesi', 'memur ikramiye'], 'dugum' => 'memur', 'oncelik' => 1],

        // İşten ayrılış
        ['anahtar' => 'isten_cikis', 'ifadeler' => ['işten çıkış', 'isten cikis', 'işten ayrıldım', 'isten ayrildim', 'işten ayrılış', 'istifa', 'işten atıldım', 'kovuldum', 'işten çıkarıldım', 'kovdu', 'işten attı', 'beni çıkardı', 'tazminat', 'tazminatlar', 'tazminatım ne kadar', 'son maaş', 'işten ayrılırken', 'ayrılırken alacağım'], 'dugum' => 'isten_ayrilis', 'oncelik' => 0],
        ['anahtar' => 'cikis_kodu', 'ifadeler' => ['çıkış kodu', 'cikis kodu', 'sgk çıkış kodu', 'işten çıkış kodu', 'kod 03', 'kod 04', 'kod 29'], 'dugum' => 'isten_ayrilis', 'oncelik' => 1],
        ['anahtar' => 'kidem', 'ifadeler' => ['kıdem', 'kidem', 'kıdem tazminatı', 'kidem tazminati', 'kıdemim', 'kıdemim ne kadar', 'kıdem tazminatı ne kadar', 'kıdem hesaplama', 'kidem hesapla'], 'dugum' => 'kidem', 'oncelik' => 1],
        ['anahtar' => 'kidem_tavan', 'ifadeler' => ['kıdem tavanı', 'kidem tavani', 'kıdem tazminatı tavanı', 'kidem tazminati tavani', 'kıdem tavan', 'tavan kıdem'], 'dugum' => 'kidem_tavani', 'oncelik' => 2],
        ['anahtar' => 'ihbar', 'ifadeler' => ['ihbar', 'ihbar tazminatı', 'ihbar tazminati', 'ihbar süresi', 'ihbar suresi', 'ihbar öneli', 'bildirim süresi'], 'dugum' => 'ihbar', 'oncelik' => 1],
        ['anahtar' => 'issizlik', 'ifadeler' => ['işsizlik maaşı', 'issizlik maasi', 'işsizlik parası', 'issizlik parasi', 'işkur maaşı', 'iskur', 'işsizlik ödeneği', 'işsizlik'], 'dugum' => 'issizlik', 'oncelik' => 1],
        ['anahtar' => 'kisa_calisma', 'ifadeler' => ['kısa çalışma', 'kisa calisma', 'kısa çalışma ödeneği'], 'dugum' => 'issizlik', 'oncelik' => 1],
        ['anahtar' => 'isci_hak', 'ifadeler' => ['tazminat alabilir miyim', 'tazminat alır mıyım', 'hakkım var mı', 'hakkim var mi', 'tazminat hakkım', 'istifa edersem tazminat', 'kıdem alabilir miyim', 'kidem alabilir miyim', 'işsizlik maaşı alabilir miyim', 'hak kazanır mıyım'], 'dugum' => 'isci_hak', 'oncelik' => 3],

        // Kira
        ['anahtar' => 'kira_menu', 'ifadeler' => ['kira', 'kira hesaplama', 'kiracı', 'ev sahibi', 'kiralama'], 'dugum' => 'kira', 'oncelik' => 0],
        ['anahtar' => 'kira_artis', 'ifadeler' => ['kira artışı', 'kira artisi', 'kira artış', 'kira zammı', 'kira zammi', 'kira artış oranı', 'kira ne kadar artacak', 'kiraya zam', 'kira artış oranı ne', 'tüfe ortalaması', 'kira tavanı', 'kira artar', 'kira yenilenince', 'kiraya ne kadar zam', 'kira zam', 'kira artırma', 'kirayı artırmak'], 'dugum' => 'kira_artis', 'oncelik' => 2],
        ['anahtar' => 'kira_stopaj', 'ifadeler' => ['kira stopajı', 'kira stopaji', 'işyeri kirası', 'isyeri kirasi', 'dükkan kirası', 'dukkan kirasi', 'ofis kirası', 'brüt kira', 'net kira', 'kirası stopaj', 'kira stopaj hesaplama'], 'dugum' => 'kira_stopaj', 'oncelik' => 2],
        ['anahtar' => 'kira_geliri', 'ifadeler' => ['kira geliri', 'kira beyannamesi', 'kira vergisi', 'ev kirası vergisi', 'kira geliri beyanı', 'kira istisnası', 'kira beyan'], 'dugum' => 'kira_beyan', 'oncelik' => 2],
        ['anahtar' => 'emlakci', 'ifadeler' => ['emlakçı komisyonu', 'emlakci komisyonu', 'emlakçı', 'emlak komisyonu', 'komisyon emlak'], 'dugum' => 'kira', 'oncelik' => 1],

        // KDV
        ['anahtar' => 'kdv_menu', 'ifadeler' => ['kdv', 'katma değer vergisi', 'katma deger vergisi', 'k.d.v'], 'dugum' => 'kdv', 'oncelik' => 0],
        ['anahtar' => 'kdv_hesap', 'ifadeler' => ['kdv hesaplama', 'kdv hesapla', 'kdv dahil', 'kdv dahil fiyat', 'kdv hariç', 'kdv haric', 'kdvli fiyat', "kdv'li", 'kdvsiz', "kdv'siz", 'kdv ekle', 'kdv çıkar', 'kdv ayır', 'yüzde 20 kdv', '%20 kdv', '%10 kdv', 'kdv dahilden', 'kdv matrahı'], 'dugum' => 'kdv_hesap', 'oncelik' => 1],
        ['anahtar' => 'tevkifat', 'ifadeler' => ['tevkifat', 'tevkifatı', 'tevkifatli', 'tevkifatlı fatura', 'kdv tevkifatı', 'kdv tevkifati', 'tevkifat oranı', 'tevkifat kodu', '5/10', '9/10', '2/10', '7/10', 'kısmi tevkifat'], 'dugum' => 'kdv_tevkifat', 'oncelik' => 2],
        ['anahtar' => 'kdv2', 'ifadeler' => ['kdv2', 'kdv-2', 'kdv 2', 'sorumlu sıfatıyla', 'yurt dışı hizmet', 'yurtdışı hizmet alımı'], 'dugum' => 'kdv_tevkifat', 'oncelik' => 2],
        ['anahtar' => 'kdv_beyan', 'ifadeler' => ['kdv beyannamesi', 'kdv beyanname', 'devreden kdv', 'ödenecek kdv', 'odenecek kdv', 'indirilecek kdv', 'kdv iadesi', 'kdv mahsup'], 'dugum' => 'kdv_beyan', 'oncelik' => 2],

        // Borç, gecikme, tecil, ceza
        ['anahtar' => 'borc_menu', 'ifadeler' => ['vergi borcu', 'sgk borcu', 'borcum var', 'borç', 'borc', 'geç ödedim', 'gec odedim', 'ödeyemedim', 'vadesi geçti', 'zamanında ödemedim', 'vergimi ödemedim', 'vergiyi ödemedim'], 'dugum' => 'gecikme_tecil', 'oncelik' => 0],
        ['anahtar' => 'gecikme', 'ifadeler' => ['gecikme zammı', 'gecikme zammi', 'gecikme faizi', 'geç ödeme zammı', 'gecikme oranı', 'gecikme zammı oranı', 'gecikme', 'borca faiz', 'borcuma faiz', 'vergi borcu faizi', 'borç faizi'], 'dugum' => 'gecikme_zammi', 'oncelik' => 2],
        ['anahtar' => 'tecil', 'ifadeler' => ['tecil', 'tecil faizi', 'tecil başvurusu', 'tecil basvurusu', 'taksitlendirme', 'vergi borcu taksit', 'borcu taksitle', 'taksit yapmak'], 'dugum' => 'tecil', 'oncelik' => 2],
        ['anahtar' => 'sgk_taksit', 'ifadeler' => ['sgk borcu taksit', 'sgk taksitlendirme', 'bağkur borcu taksit', 'bagkur borcu', 'prim borcu taksit'], 'dugum' => 'tecil', 'oncelik' => 2],
        ['anahtar' => 'pismanlik', 'ifadeler' => ['pişmanlık', 'pismanlik', 'pişmanlıkla beyan', 'pişmanlık zammı', 'pismanlik zammi', 'geç beyanname', 'beyannameyi geç verdim', 'süresinde vermedim'], 'dugum' => 'pismanlik', 'oncelik' => 2],
        ['anahtar' => 'yapilandirma', 'ifadeler' => ['yapılandırma', 'yapilandirma', 'vergi affı', 'vergi affi', 'borç yapılandırma', 'borc yapilandirma', 'af çıktı mı', 'yapılandırma var mı', 'vergi borcu yapılandırma', 'sgk borcu yapılandırma'], 'dugum' => 'yapilandirma', 'oncelik' => 2],
        ['anahtar' => 'ceza', 'ifadeler' => ['vergi cezası', 'vergi cezasi', 'ceza geldi', 'ceza yedim', 'usulsüzlük cezası', 'usulsuzluk', 'özel usulsüzlük', 'vergi ziyaı', 'vergi ziyai', 'ceza ihbarnamesi', 'ceza indirimi', 'uzlaşma', 'cezaya itiraz', 'ceza'], 'dugum' => 'vergi_cezasi', 'oncelik' => 2],

        // Emlak, MTV, tapu
        ['anahtar' => 'emlak_menu', 'ifadeler' => ['gayrimenkul vergisi', 'ev vergisi', 'emlak'], 'dugum' => 'emlak_mtv', 'oncelik' => 0],
        ['anahtar' => 'emlak', 'ifadeler' => ['emlak vergisi', 'emlak vergisi ne kadar', 'arsa vergisi', 'rayiç değer', 'rayic deger', 'belediye vergisi', 'değerli konut', 'degerli konut', 'lüks konut vergisi'], 'dugum' => 'emlak', 'oncelik' => 2],
        ['anahtar' => 'mtv', 'ifadeler' => ['mtv', 'motorlu taşıtlar vergisi', 'motorlu tasitlar vergisi', 'araç vergisi', 'arac vergisi', 'araba vergisi', 'mtv ne kadar', 'ötv', 'otv', 'araç ötv', 'ötv hesaplama', 'otv hesaplama'], 'dugum' => 'mtv', 'oncelik' => 2],
        ['anahtar' => 'tapu', 'ifadeler' => ['tapu harcı', 'tapu harci', 'tapu masrafı', 'tapu masrafi', 'ev alırken masraf', 'tapu', 'döner sermaye'], 'dugum' => 'tapu', 'oncelik' => 1],
        ['anahtar' => 'deger_artis', 'ifadeler' => ['değer artış kazancı', 'deger artis kazanci', 'ev satışı vergisi', 'ev satarken vergi', 'konut satış vergisi', 'veraset', 'veraset ve intikal', 'miras vergisi', 'intikal vergisi', 'bağış vergisi'], 'dugum' => 'emlak_mtv', 'oncelik' => 2],

        // Şirket
        ['anahtar' => 'sirket_menu', 'ifadeler' => ['şirket', 'sirket', 'şirket kurmak', 'sirket kurmak', 'firma kurmak', 'işletme açmak', 'iş yeri açmak', 'vergi levhası'], 'dugum' => 'sirket', 'oncelik' => 0],
        ['anahtar' => 'sahis_limited', 'ifadeler' => ['şahıs mı limited mi', 'sahis mi limited mi', 'şahıs limited', 'sahis limited', 'limited mi şahıs mı', 'şahıs şirketi mi limited mi', 'hangi şirket türü', 'şahıstan limitede geçiş', 'ltd mi şahıs mı', 'ltd mi', 'limited mi açayım', 'şahıs mı açayım'], 'dugum' => 'sahis_limited', 'oncelik' => 3],
        ['anahtar' => 'kurulus', 'ifadeler' => ['kuruluş masrafı', 'kurulus masrafi', 'şirket kuruluş maliyeti', 'limited kurmak ne kadar', 'şirket kurmak ne kadar', 'ticaret sicil masrafı', 'limited şirket nasıl kurulur', 'şahıs şirketi nasıl kurulur', 'anonim şirket kurmak', 'sermaye artırımı', 'limited şirket kurmak', 'şahıs şirketi kurmak'], 'dugum' => 'sirket_kurulus', 'oncelik' => 2],
        ['anahtar' => 'kurumlar', 'ifadeler' => ['kurumlar vergisi', 'kurumlar vergisi oranı', 'kar dağıtımı', 'kâr dağıtımı', 'temettü', 'temettu', 'temettü stopajı', 'geçici vergi', 'gecici vergi', 'asgari kurumlar vergisi', 'geçmiş yıl zararı'], 'dugum' => 'kurumlar', 'oncelik' => 2],

        // Diğer hesaplar
        ['anahtar' => 'diger_hesap', 'ifadeler' => ['başka hesap', 'diğer hesaplar', 'diger hesaplar'], 'dugum' => 'hesaplama_diger', 'oncelik' => 0],
        ['anahtar' => 'amortisman', 'ifadeler' => ['amortisman', 'amortisman oranı', 'amortisman orani', 'faydalı ömür', 'faydali omur', 'faydalı ömrü', 'demirbaş', 'demirbas', 'azalan bakiyeler', 'dönem sonu', 'donem sonu'], 'dugum' => 'amortisman', 'oncelik' => 1],
        ['anahtar' => 'degerleme', 'ifadeler' => ['yeniden değerleme', 'yeniden degerleme', 'enflasyon düzeltmesi', 'döviz değerleme', 'kur değerleme', 'kıdem tazminatı karşılığı', 'kidem karsiligi', 'stok maliyeti', 'fifo', 'binek oto', 'binek araç gider'], 'dugum' => 'amortisman', 'oncelik' => 3],
        ['anahtar' => 'faiz_kredi', 'ifadeler' => ['faiz hesaplama', 'kredi', 'kredi hesaplama', 'kredi taksiti', 'taksit hesaplama', 'erken kapama', 'mevduat faizi', 'mevduat', 'bileşik faiz', 'basit faiz', 'leasing', 'faiz getirisi'], 'dugum' => 'faiz_kredi', 'oncelik' => 1],
        ['anahtar' => 'kredi_karti', 'ifadeler' => ['kredi kartı faizi', 'kredi karti faizi', 'kredi kartı gecikme', 'kart borcu faizi', 'asgari ödeme'], 'dugum' => 'faiz_kredi', 'oncelik' => 2],
        ['anahtar' => 'ticari', 'ifadeler' => ['yüzde hesaplama', 'yuzde hesaplama', 'yüzde kaç', 'zam hesaplama', 'indirim hesaplama', 'kar marjı', 'kâr marjı', 'kar marji', 'iskonto', 'vade farkı', 'vade farki', 'başabaş', 'maliyet üzerine kar'], 'dugum' => 'ticari', 'oncelik' => 1],
        ['anahtar' => 'pazaryeri', 'ifadeler' => ['pazaryeri', 'pazaryeri komisyon', 'trendyol komisyon', 'hepsiburada komisyon', 'e-ticaret kâr', 'eticaret kar', 'desi', 'kargo desi'], 'dugum' => 'ticari', 'oncelik' => 2],
        ['anahtar' => 'emeklilik', 'ifadeler' => ['emeklilik', 'ne zaman emekli olurum', 'emekli olabilir miyim', 'emekli maaşı', 'emekli maasi', 'emeklilik yaşı', 'prim günü', 'emekli zammı', 'emekli zammi', 'emekliliğime', 'emekliliğime kaç gün', 'emekliliğe kaç gün', 'emekliliğe ne kadar kaldı', 'borçlanma', 'askerlik borçlanması', 'doğum borçlanması', 'bes', 'bes devlet katkısı', 'eyt'], 'dugum' => 'sgk_emeklilik', 'oncelik' => 1],
        ['anahtar' => 'sgk_prim', 'ifadeler' => ['sgk primi', 'sgk prim', 'sgk prim hesaplama', 'prim oranı', 'bağkur', 'bagkur', 'bağ-kur primi', 'bag-kur', 'gss', 'genel sağlık sigortası', 'gss primi', 'sgk'], 'dugum' => 'sgk_prim', 'oncelik' => 1],
        ['anahtar' => 'tesvik', 'ifadeler' => ['sgk teşvik', 'sgk tesvik', 'teşvik', 'tesvik', '5510 teşviki', 'işveren teşviki', 'asgari işçilik', 'asgari iscilik', 'inşaat işçiliği'], 'dugum' => 'sgk_prim', 'oncelik' => 2],
        ['anahtar' => 'gelir_vergisi', 'ifadeler' => ['gelir vergisi', 'gelir vergisi hesaplama', 'gv', 'yıllık beyanname', 'ücret geliri beyan', 'iki işverenden ücret', 'birden fazla işveren', 'serbest meslek kazancı', 'engellilik indirimi', 'engelli vergi indirimi'], 'dugum' => 'vergi_hesap', 'oncelik' => 1],
        ['anahtar' => 'stopaj', 'ifadeler' => ['stopaj', 'stopaj hesaplama', 'gelir vergisi kesintisi', 'tevkifat gelir vergisi', 'muhtasar'], 'dugum' => 'vergi_hesap', 'oncelik' => 1],
        ['anahtar' => 'damga', 'ifadeler' => ['damga vergisi', 'damga vergisi oranı', 'sözleşme damga vergisi', 'damga'], 'dugum' => 'vergi_hesap', 'oncelik' => 2],
        ['anahtar' => 'gumruk', 'ifadeler' => ['gümrük vergisi', 'gumruk vergisi', 'ithalat', 'yurt dışı alışveriş vergisi', 'konaklama vergisi'], 'dugum' => 'vergi_hesap', 'oncelik' => 2],
        ['anahtar' => 'vergi_dilimi', 'ifadeler' => ['vergi dilimi', 'vergi dilimleri', 'hangi dilimdeyim', 'gelir vergisi dilimleri', 'gelir vergisi dilimi', 'dilim değişti', 'dilim', 'vergi tarifesi', 'gv dilimi', 'gv dilimleri'], 'dugum' => 'gv_dilim', 'oncelik' => 3],
        ['anahtar' => 'harc', 'ifadeler' => ['dava harcı', 'dava harci', 'icra masrafı', 'icra masrafi', 'vekalet ücreti', 'vekalet ucreti', 'avukatlık ücreti', 'avukat ücreti', 'avukata ödenecek', 'noter ücreti', 'noter ucreti', 'noter masrafı', 'noter masrafi', 'harç', 'harc', 'pasaport harcı', 'ehliyet harcı', 'imei harcı', 'kimlik harcı'], 'dugum' => 'harc_yargi', 'oncelik' => 1],
        ['anahtar' => 'tarih', 'ifadeler' => ['gün hesaplama', 'gun hesaplama', 'iki tarih arası', 'kaç gün', 'kac gun', 'iş günü', 'is gunu', 'gün farkı'], 'dugum' => 'tarih_gun', 'oncelik' => 1],
        ['anahtar' => 'resmi_tatil', 'ifadeler' => ['resmi tatil', 'resmî tatil', 'resmi tatiller', 'bayram tatili', 'arife', 'tatil günleri'], 'dugum' => 'tarih_gun', 'oncelik' => 1],
        ['anahtar' => 'tebligat', 'ifadeler' => ['e-tebligat', 'etebligat', 'e tebligat', 'tebligat süresi', 'tebliğ tarihi', 'tebligat'], 'dugum' => 'tarih_gun', 'oncelik' => 1],

        // Oran ve tutarlar
        ['anahtar' => 'oran_menu', 'ifadeler' => ['oranlar', 'güncel oranlar', 'guncel oranlar', 'oran tablosu', 'tutarlar', 'parametreler', 'zam oranları', 'yeni yıl oranları'], 'dugum' => 'oran_tutar', 'oncelik' => 0],
        ['anahtar' => 'sgk_tavan', 'ifadeler' => ['sgk tavanı', 'sgk tavani', 'sgk tabanı', 'sgk tabani', 'prime esas kazanç', 'sgk taban tavan', 'pek tavanı', 'sgk tavan ücret', 'prim tavanı'], 'dugum' => 'sgk_taban_tavan', 'oncelik' => 3],
        ['anahtar' => 'faiz_oran', 'ifadeler' => ['yasal faiz', 'kanuni faiz', 'ticari faiz', 'temerrüt faizi', 'temerrut faizi', 'reeskont', 'reeskont oranı', 'avans faizi', 'tcmb faiz'], 'dugum' => 'faiz_oranlari', 'oncelik' => 2],
        ['anahtar' => 'doviz', 'ifadeler' => ['döviz', 'doviz', 'dolar kuru', 'euro kuru', 'avro kuru', 'kur', 'tcmb kuru', 'efektif kur', 'döviz çevir', 'kambiyo vergisi', 'altın alım vergisi', 'döviz kuru', 'sterlin kuru', 'sterlin'], 'dugum' => 'doviz_enflasyon', 'oncelik' => 1],
        ['anahtar' => 'enflasyon', 'ifadeler' => ['enflasyon', 'tüfe', 'tufe', 'yi-üfe', 'yiüfe', 'yi ufe', 'üfe', 'paranın bugünkü değeri', 'enflasyon oranı'], 'dugum' => 'doviz_enflasyon', 'oncelik' => 1],

        // Kurum telefonları
        ['anahtar' => 'kurum_menu', 'ifadeler' => ['telefon', 'telefon numarası', 'numara', 'kurum telefonu', 'iletişim numarası', 'nereyi aramalıyım', 'kimi aramalıyım'], 'dugum' => 'kurum_telefon', 'oncelik' => 0],
        ['anahtar' => 'vergi_dairesi', 'ifadeler' => ['vergi dairesi', 'vergi dairesi telefonu', 'vergi dairesi numarası', 'vergi dairesi adresi', 'vergi dairesi kodu', 'vd kodu', 'vergi dairem', 'vd telefonu', 'vd tel'], 'dugum' => 'vergi_dairesi', 'oncelik' => 2],
        ['anahtar' => 'gib', 'ifadeler' => ['vimer', 'vimer numarası', 'vimer telefon', 'gib', 'gelir idaresi', 'gib telefon', 'e-belge destek', 'interaktif vergi dairesi', 'vergi iletişim merkezi', 'destek hattı', 'e-fatura destek hattı', 'e-belge destek hattı'], 'dugum' => 'gib_kurum', 'oncelik' => 2],
        ['anahtar' => 'sgk_tel', 'ifadeler' => ['sgk telefonu', 'sgk telefon', 'sgk telefon numarası', 'alo 170', 'sgk numarası', 'sgk il müdürlüğü', 'sosyal güvenlik merkezi', 'sgm', 'sgk adres'], 'dugum' => 'sgk_kurum', 'oncelik' => 3],
        ['anahtar' => 'ticaret_sicil', 'ifadeler' => ['ticaret sicili', 'ticaret odası', 'ito', 'kosgeb', 'sanayi sicil'], 'dugum' => 'kurum_telefon', 'oncelik' => 1],

        // Vergi/SGK soruları
        ['anahtar' => 'vergi_menu', 'ifadeler' => ['vergi sorusu', 'sgk sorusu', 'bir sorum var', 'sorum var', 'vergi', 'vergiler'], 'dugum' => 'vergi_sgk_soru', 'oncelik' => 0],
        ['anahtar' => 'takvim', 'ifadeler' => ['beyanname takvimi', 'beyanname ne zaman', 'son gün', 'son gun', 'muhtasar ne zaman', 'kdv son gün', 'ba bs', 'ba-bs', 'son ödeme günü', 'vergi takvimi', 'beyanname tarihi', 'beyannamesi son gün', 'son gün ne zaman'], 'dugum' => 'beyanname_takvim', 'oncelik' => 2],
        ['anahtar' => 'duzeltme', 'ifadeler' => ['beyanname düzeltme', 'beyanname duzeltme', 'beyannameyi yanlış verdim', 'düzeltme beyannamesi', 'hatalı beyanname', 'yanlış beyanname', 'beyanname iptal', 'eksik beyan', 'düzeltme başvurusu', 'yanlış beyan', 'beyanı düzeltmek', 'hatalı beyan'], 'dugum' => 'beyanname_duzeltme', 'oncelik' => 3],
        ['anahtar' => 'inceleme', 'ifadeler' => ['vergi incelemesi', 'inceleme', 'vergi müfettişi', 'müfettiş', 'tarhiyat', 'izaha davet', 'vdk', 'vergi denetim', 'inceleme yazısı', 'sahte fatura', 'incelemeye aldı', 'incelemeye alındım', 'inceleme başladı'], 'dugum' => 'inceleme', 'oncelik' => 3],
        ['anahtar' => 'esnaf', 'ifadeler' => ['esnaf muafiyeti', 'esnaf muaflığı', 'esnaf muafligi', 'basit usul', 'bilanço esası', 'bilanco esasi', 'işletme defteri', 'defter tutma', 'hangi defter', 'defter hadleri', 'muhasebeci ücreti', 'smmm ücret', 'muhasebe ücreti'], 'dugum' => 'esnaf_defter', 'oncelik' => 2],

        // Belge ve fatura
        ['anahtar' => 'belge_menu', 'ifadeler' => ['fatura', 'belge', 'fatura kesmek', 'fatura işlemleri', 'fatura kesme'], 'dugum' => 'belge_fatura', 'oncelik' => 0],
        ['anahtar' => 'earsiv', 'ifadeler' => ['e-arşiv', 'e-arsiv', 'earşiv', 'earsiv', 'e arşiv', 'e arsiv', 'e-arşiv fatura', 'earsiv fatura', 'e-arşiv fatura kes', 'gib portal', 'portal fatura', 'earşiv portal'], 'dugum' => 'earsiv', 'oncelik' => 2],
        ['anahtar' => 'efatura', 'ifadeler' => ['e-fatura', 'efatura', 'e fatura', 'e-fatura zorunlu', 'e-faturaya geçiş', 'kağıt fatura kalkıyor', 'kagit fatura', 'e-fatura sınırı', 'e-belge zorunluluğu'], 'dugum' => 'efatura_zorunluluk', 'oncelik' => 2],
        ['anahtar' => 'iptal', 'ifadeler' => ['fatura iptali', 'fatura iptal', 'faturaya itiraz', 'fatura itiraz', 'fatura iade', 'iptal süresi', 'faturayı iptal etmek', 'faturayı geri almak', 'faturayı geri çekmek', 'yanlış fatura kestim', 'hatalı fatura'], 'dugum' => 'fatura_iptal', 'oncelik' => 3],
        ['anahtar' => 'smm', 'ifadeler' => ['serbest meslek makbuzu', 'serbest meslek', 'smm', 'sm makbuzu', 'makbuz kesmek', 'avukat makbuzu', 'doktor makbuzu', 'e-smm'], 'dugum' => 'smm', 'oncelik' => 2],
        ['anahtar' => 'diger_belge', 'ifadeler' => ['gider pusulası', 'gider pusulasi', 'müstahsil makbuzu', 'mustahsil', 'müstahsil', 'proforma', 'proforma fatura', 'tutarı yazıya', 'rakamı yazıya', 'yazıyla', 'fatura sınırı', 'fatura düzenleme sınırı'], 'dugum' => 'diger_belge', 'oncelik' => 2],

        // Ek söyleyişler
        ['anahtar' => 'kdv_oran', 'ifadeler' => ['kdv oranı', 'kdv orani', 'kdv oranları', 'kdv yüzde kaç', 'kdv kaç'], 'dugum' => 'kdv_hesap', 'oncelik' => 2],
        ['anahtar' => 'indirim', 'ifadeler' => ['indirimli fiyat', 'indirim oranı', 'yüzdesi', 'yüzde', 'yuzde', 'kaç yüzde'], 'dugum' => 'ticari', 'oncelik' => 1],
        ['anahtar' => 'ev_alim', 'ifadeler' => ['ev alacağım', 'ev alacagim', 'ev satın alma', 'daire alırken', 'ev alım masrafı', 'konut alırken'], 'dugum' => 'tapu', 'oncelik' => 2],
        ['anahtar' => 'emekli_maas', 'ifadeler' => ['emekli aylığı', 'emekli ayligi', 'emekli maaşım ne kadar', 'emekli olunca maaş', 'emekli maaşı hesaplama'], 'dugum' => 'sgk_emeklilik', 'oncelik' => 2],
        ['anahtar' => 'sgk_gecikme', 'ifadeler' => ['sgk gecikme zammı', 'prim gecikme', 'sgk gecikme', 'prim borcu faizi'], 'dugum' => 'gecikme_zammi', 'oncelik' => 3],
        ['anahtar' => 'beyanname_genel', 'ifadeler' => ['beyanname', 'beyanname vermek', 'beyannameler', 'beyan dönemi'], 'dugum' => 'beyanname_takvim', 'oncelik' => 0],
        ['anahtar' => 'kurum_adres', 'ifadeler' => ['adres', 'kurum adresi', 'adresi nerede', 'çalışma saatleri'], 'dugum' => 'kurum_telefon', 'oncelik' => 0],
        ['anahtar' => 'kredi_erken', 'ifadeler' => ['krediyi kapatmak', 'kredi kapatma', 'erken ödeme', 'kredi erken ödeme', 'kalan borç'], 'dugum' => 'faiz_kredi', 'oncelik' => 2],
        ['anahtar' => 'ceza_tebligat', 'ifadeler' => ['ihbarname geldi', 'tebligat geldi', 'vergi dairesinden yazı', 'vergi dairesinden mektup', 'e-tebligat geldi'], 'dugum' => 'vergi_cezasi', 'oncelik' => 3],
        ['anahtar' => 'kidem_hesap_ornek', 'ifadeler' => ['yıl çalıştım tazminat', 'yil calistim tazminat', 'yıllık kıdem', 'kıdem ne kadar alırım', 'kaç maaş tazminat', 'işçiye tazminat', 'tazminat öderim', 'tazminat ödeyeceğim'], 'dugum' => 'kidem', 'oncelik' => 2],

        // Başka
        ['anahtar' => 'dogrulama', 'ifadeler' => ['vkn doğrulama', 'vkn', 'vergi numarası', 'vergi kimlik numarası', 'tc kimlik doğrulama', 'tckn', 'tc no', 'iban doğrulama', 'iban', 'iban kontrol'], 'dugum' => 'dogrulama', 'oncelik' => 1],
        ['anahtar' => 'konu_disi', 'ifadeler' => ['trafik cezası', 'trafik cezasi', 'hgs cezası', 'ogs cezası', 'kaçak geçiş', 'kacak gecis', 'köprü cezası', 'otoyol cezası', 'park cezası', 'imei', 'imei kayıt', 'imei kaydı', 'telefon kayıt harcı', 'telefon harcı', 'bedelli askerlik', 'doğum parası', 'dogum parasi', 'doğum yardımı'], 'dugum' => 'konu_disi', 'oncelik' => 3],
        ['anahtar' => 'hukuki', 'ifadeler' => ['maaşım yatmadı', 'maasim yatmadi', 'maaşımı ödemiyor', 'maaşımı vermiyor', 'maaş ödenmedi', 'maaşım ödenmedi', 'ücretim ödenmedi', 'ev sahibi çıkarabilir mi', 'ev sahibi evden çıkarabilir mi', 'evden çıkarma', 'tahliye', 'tahliye davası', 'kiracı çıkarma', 'kiracıyı çıkarmak', 'arabulucu', 'arabuluculuk'], 'dugum' => 'hukuki', 'oncelik' => 3],
        ['anahtar' => 'site', 'ifadeler' => ['hata buldum', 'yanlış hesap', 'yanlış hesaplıyor', 'site çalışmıyor', 'iletişim', 'hata bildirimi', 'hata bildir', 'öneri', 'siteye ulaşmak', 'sayfa açılmıyor', 'adresiniz', 'ofisiniz', 'neredesiniz', 'sizin adresiniz'], 'dugum' => 'site', 'oncelik' => 1],
    ],
];
