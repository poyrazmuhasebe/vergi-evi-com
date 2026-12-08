<?php
declare(strict_types=1);

/*
 * Bölüm sayfası kategorileri (page_categories) ve varsayılan atamalar.
 * İlk kurulum: dev/setup.php (seed); mevcut kurulum: migration 0067 (yalnız category_id'si boş sayfalar atanır); 0070 ile eklenen beş
 * oran sayfası (memur/emekli zam → Ücret ve SGK; yasal faiz, reeskont, kredi kartı, döviz kurları → Enflasyon, endeks ve faiz) migration
 * 0070'te aynı kuralla atanır.
 * Biçim: bölüm => [[slug, ad, sıra, [sayfa slug'ları]], …]. Listede olmayan sayfa kategorisiz kalır (menüde "Diğer").
 * 'menu_gizli': bölüm => [sayfa slug'ları] — show_in_menu = 0 (sütunlarda yok; arayüz menü altındaki
 * "Tüm oranlar ve parametreler" bağlantısıyla gösterir). Panelden (Sayfalar → "Bölüm menüsünde göster") değiştirilebilir.
 */
return [
    'kategoriler' => [
        'oranlar' => [
            ['ucret-sgk', 'Ücret ve SGK', 10, ['zam-ve-oran-tablosu', 'asgari-ucret', 'sgk-taban-tavan', 'kidem-tazminati-tavani', 'memur-maas-katsayilari',
                'memur-ve-emekli-zam-oranlari']],
            ['vergi-harclar', 'Vergi ve harçlar', 20, ['gelir-vergisi-dilimleri', 'damga-vergisi-oranlari', 'ticaret-sicili-harclari',
                'defter-tutma-hadleri', 'fatura-duzenleme-siniri',
                'mtv-tutarlari', 'harc-tutarlari']],
            ['enflasyon-endeks-faiz', 'Enflasyon, endeks ve faiz', 30, ['tufe-endeksi-tablosu', 'yi-ufe-endeksi', 'kira-artis-orani',
                'yeniden-degerleme-orani', 'gecikme-zammi-ve-tecil-faizi-orani', 'yasal-faiz-orani', 'reeskont-ve-avans-faiz-orani',
                'kredi-karti-azami-faiz-oranlari', 'tcmb-doviz-kurlari']],
            ['muhasebe', 'Muhasebe', 40, ['amortisman-oranlari-faydali-omur', 'tek-duzen-hesap-plani']],
        ],
    ],
    'menu_gizli' => [
        'oranlar' => ['parametre-merkezi'],
    ],
];
