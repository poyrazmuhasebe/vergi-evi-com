<?php
declare(strict_types=1);

/*
 * Bölüm dizini varsayılanları (Tasarım A): /oranlar kart değerleri (pages.card_value), öne çıkan
 * sayfalar (pages.is_featured) ve /rehber konuları (page_categories, section = rehber).
 * İlk kurulum: dev/setup.php (seed); mevcut kurulum: migration 0071 (kart değeri yalnız boşsa; öne çıkan yalnız sütun yeni eklendiyse;
 * rehber konuları yalnız bölümde hiç kategori yoksa ve sayfa yalnız category_id'si boşsa).
 * Kart değeri biçimi: "[etiket |] değer [| açıklama]" (App\Core\CardValue). Canlı değerler yalnız yer tutucudan (elle sayı yok);
 * sabit metinli olanlar sayısal tek değeri olmayan sayfalar.
 */
return [
    'kart' => [
        'asgari-ucret' => 'Asgari ücret (brüt) | {{asgari:brut}} TL | {{asgari:not}}',
        'sgk-taban-tavan' => 'SGK prim tavanı | {{sgk:tavan}} TL | {{sgk:not}}',
        'kidem-tazminati-tavani' => '{{kidem:tavan}} TL | bugün geçerli tavan',
        'memur-maas-katsayilari' => '{{memur:aylik}} | aylık katsayı, {{memur:baslangic}} itibarıyla',
        'gelir-vergisi-dilimleri' => '%{{gv:en-dusuk}} – %{{gv:en-yuksek}} | ücret gelirleri tarifesi',
        'defter-tutma-hadleri' => '{{defter:alis}} TL | {{defter:yil}} yıllık alış haddi (bilanço esası)',
        'fatura-duzenleme-siniri' => '{{deger:kdvtevkifat_alt_sinir}} TL | bu tutarı aşan satışta fatura zorunlu',
        'damga-vergisi-oranlari' => 'binde {{deger:damga_sozlesme_binde}} | sözleşmelerde nispi oran',
        'ticaret-sicili-harclari' => 'Harç ve ücret tabloları | tescil harcı, TTSG ilanı, oda ücretleri',
        'yeniden-degerleme-orani' => 'Yeniden değerleme oranı | %{{ydo:oran}} | {{ydo:yil}} yılı oranı',
        'kira-artis-orani' => 'Kira artış oranı | %{{kira:oran}} | {{kira:veri-ay}} verisi, {{kira:uygulama-ay}} kiraları',
        'yi-ufe-endeksi' => '{{yiufe:yillik}} | yıllık değişim, {{yiufe:son-ay}}',
        'gecikme-zammi-ve-tecil-faizi-orani' => 'Gecikme zammı | %{{gecikme:oran}} | aylık, {{gecikme:baslangic}} itibarıyla',
        'tufe-endeksi-tablosu' => 'TÜFE yıllık | {{tufe:yillik}} | {{tufe:son-ay}} verisi',
        'amortisman-oranlari-faydali-omur' => 'Faydalı ömür listesi | VUK 333 Sıra No.lu Tebliğ',
        'tek-duzen-hesap-plani' => 'Hesap kodları ve adları | sınıf, grup ve büyük defter hesapları',
        // 0070 ile eklenen oran sayfaları (sayfa yoksa atlanır)
        'reeskont-ve-avans-faiz-orani' => '%{{reeskont:oran}} | reeskont; avans %{{reeskont:avans}}',
        'kredi-karti-azami-faiz-oranlari' => '%{{kredikarti:akdi-1}} | aylık azami akdi faiz (en düşük dilim)',
        'yasal-faiz-orani' => '%{{yasalfaiz:oran}} | yıllık kanuni faiz',
        'memur-ve-emekli-zam-oranlari' => '%{{zam:ssk-oran}} | SSK ve Bağ-Kur emekli zammı, {{zam:son-donem}}',
        'tcmb-doviz-kurlari' => 'Günlük gösterge kurlar | TCMB döviz ve efektif alış-satış',
        // Yeni yıl sayfaları: açıklanan kalem sayısı yayındaki değerlerden sayılır
        'zam-ve-oran-tablosu' => '2027 zam ve oran tablosu | {{yeniyil:aciklanan-2027}}/{{yeniyil:toplam-2027}} | kalem açıklandı',
        'mtv-tutarlari' => 'Otomobil MTV tarifesi | 2027 tarifesi {{yeniyil:durum-mtv-2027}}',
        'harc-tutarlari' => 'Pasaport, ehliyet, IMEI, dava harcı | 2027 tutarları {{yeniyil:durum-harc-2027}}',
    ],
    'one_cikan' => ['asgari-ucret', 'sgk-taban-tavan', 'kira-artis-orani', 'gecikme-zammi-ve-tecil-faizi-orani', 'yeniden-degerleme-orani', 'tufe-endeksi-tablosu'],
    // Biçim: [slug, ad, sıra, [sayfa slug'ları]]
    'rehber_konulari' => [
        ['e-fatura-e-arsiv', 'e-Fatura ve e-Arşiv', 10, ['kagit-fatura-kalkiyor-2027', 'bilgi-fisi-kalkiyor-2027', 'e-fatura-e-arsiv-zorunlulugu', 'e-arsiv-portal-basvurusu']],
        ['sirket-kurulusu', 'Şirket kuruluşu', 20, ['sahis-sirketi-nasil-kurulur', 'limited-sirket-nasil-kurulur']],
        ['bordro-ve-ucret', 'Bordro ve ücret', 25, ['asgari-ucret-2027-degisen-tutarlar']],
        ['takvim-ve-tatiller', 'Takvim ve tatiller', 30, ['resmi-tatiller-2027']],
        ['defter-ve-muhasebe', 'Defter ve muhasebe', 40, ['bilanco-esasina-gecis-2027', 'elektronik-pay-ve-karar-defteri-etds', 'mali-musavir-e-donusum-bedeli',
            'yil-sonu-ve-yil-basi-muhasebe-islemleri-2027']],
        ['vergi-ve-mevzuat', 'Vergi ve mevzuat', 45, ['2027de-neler-degisiyor', 'taksi-hasilat-esasli-vergilendirme-2027']],
        ['gelir-vergisi-beyannamesi', 'Gelir vergisi beyannamesi', 46, ['kira-geliri-beyannamesi-2027', 'ucretli-yillik-beyanname-2027']],
        ['vergi-ve-sgk-borclari', 'Vergi ve SGK borçları', 50, ['vergi-sgk-borcu-yuzde-18-tecil']],
    ],
];
