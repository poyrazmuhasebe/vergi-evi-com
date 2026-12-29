<?php
declare(strict_types=1);

/*
 * Araç sayfasından oran ve rehber sayfalarına bağlantı: araç slug'ı => [bölüm/sayfa slug'ı, …] (sıralı).
 * Araç sayfasının "İlgili oran ve rehber sayfaları" listesi (App\Core\Tools::ilgiliSayfalar). Yalnız etkin sayfalar gösterilir; sayfa
 * kapatılır ya da silinirse bağlantı kendiliğinden düşer. Aracın kullandığı oranın kaynağı ve yılın durumu bu sayfalarda olduğu için
 * araçtan oraya, oradan araca iki yönlü bağlantı kurulur.
 */
return [
    'asgari-ucret-hesaplama' => ['rehber/asgari-ucret-2027-degisen-tutarlar', 'oranlar/asgari-ucret', 'oranlar/zam-ve-oran-tablosu'],
    'isveren-maliyeti-hesaplama' => ['rehber/asgari-ucret-2027-degisen-tutarlar'],
    'maas-hesaplama' => ['oranlar/zam-ve-oran-tablosu', 'oranlar/gelir-vergisi-dilimleri', 'oranlar/sgk-taban-tavan'],
    'netten-brute-maas-hesaplama' => ['oranlar/zam-ve-oran-tablosu', 'oranlar/gelir-vergisi-dilimleri'],
    'emekli-zammi-hesaplama' => ['oranlar/memur-ve-emekli-zam-oranlari', 'oranlar/zam-ve-oran-tablosu'],
    'memur-maas-zammi-hesaplama' => ['oranlar/memur-ve-emekli-zam-oranlari', 'oranlar/memur-maas-katsayilari', 'oranlar/zam-ve-oran-tablosu'],
    'mtv-hesaplama' => ['oranlar/mtv-tutarlari', 'oranlar/zam-ve-oran-tablosu'],
    'harc-hesaplama' => ['oranlar/harc-tutarlari', 'oranlar/zam-ve-oran-tablosu'],
    'dava-harci-hesaplama' => ['oranlar/harc-tutarlari'],
    'resmi-tatil-mesaisi-hesaplama' => ['rehber/resmi-tatiller-2027'],
    'fazla-mesai-hesaplama' => ['rehber/resmi-tatiller-2027'],
    'is-gunu-hesaplama' => ['rehber/resmi-tatiller-2027'],
    'yillik-izin-hesaplama' => ['rehber/resmi-tatiller-2027'],
    'defter-tutma-usulu-tespiti' => ['rehber/bilanco-esasina-gecis-2027', 'oranlar/defter-tutma-hadleri'],
    'sirket-kurulus-masrafi-hesaplama' => ['rehber/limited-sirket-nasil-kurulur', 'rehber/elektronik-pay-ve-karar-defteri-etds'],
    'tecil-faizi-hesaplama' => ['rehber/vergi-sgk-borcu-yuzde-18-tecil', 'oranlar/gecikme-zammi-ve-tecil-faizi-orani'],
    'sgk-borcu-taksitlendirme-hesaplama' => ['rehber/vergi-sgk-borcu-yuzde-18-tecil', 'oranlar/gecikme-zammi-ve-tecil-faizi-orani'],
    'defter-tasdik-ucreti-hesaplama' => ['rehber/yil-sonu-ve-yil-basi-muhasebe-islemleri-2027', 'rehber/elektronik-pay-ve-karar-defteri-etds'],
    'amortisman-hesaplama' => ['rehber/yil-sonu-ve-yil-basi-muhasebe-islemleri-2027', 'oranlar/amortisman-oranlari-faydali-omur'],
    'doviz-degerleme-hesaplama' => ['rehber/yil-sonu-ve-yil-basi-muhasebe-islemleri-2027', 'oranlar/tcmb-doviz-kurlari'],
    'stok-maliyeti-hesaplama' => ['rehber/yil-sonu-ve-yil-basi-muhasebe-islemleri-2027'],
    'reeskont-hesaplama' => ['rehber/yil-sonu-ve-yil-basi-muhasebe-islemleri-2027', 'oranlar/reeskont-ve-avans-faiz-orani'],
    'pesin-gider-dagitimi-hesaplama' => ['rehber/yil-sonu-ve-yil-basi-muhasebe-islemleri-2027'],
    'kidem-tazminati-karsiligi-hesaplama' => ['rehber/yil-sonu-ve-yil-basi-muhasebe-islemleri-2027', 'oranlar/kidem-tazminati-tavani'],
    'gecici-vergi-hesaplama' => ['rehber/yil-sonu-ve-yil-basi-muhasebe-islemleri-2027'],
    'kurumlar-vergisi-hesaplama' => ['rehber/2027de-neler-degisiyor', 'rehber/yil-sonu-ve-yil-basi-muhasebe-islemleri-2027'],
    'noter-ucreti-hesaplama' => ['rehber/2027de-neler-degisiyor'],
    'sgk-tesvik-hesaplama' => ['rehber/2027de-neler-degisiyor'],
    'kredi-karti-gecikme-faizi-hesaplama' => ['rehber/2027de-neler-degisiyor', 'oranlar/kredi-karti-azami-faiz-oranlari'],
    'esnaf-muafiyeti-kontrol' => ['rehber/taksi-hasilat-esasli-vergilendirme-2027', 'rehber/kagit-fatura-kalkiyor-2027'],
    'kdv-beyannamesi-hesaplama' => ['rehber/taksi-hasilat-esasli-vergilendirme-2027'],
    'kira-geliri-vergisi-hesaplama' => ['rehber/kira-geliri-beyannamesi-2027', 'oranlar/gelir-vergisi-dilimleri'],
    'kira-stopaji-hesaplama' => ['rehber/kira-geliri-beyannamesi-2027'],
    'ucret-geliri-beyan-kontrolu' => ['rehber/ucretli-yillik-beyanname-2027', 'oranlar/gelir-vergisi-dilimleri'],
    'gelir-vergisi-hesaplama' => ['oranlar/gelir-vergisi-dilimleri', 'rehber/ucretli-yillik-beyanname-2027', 'rehber/kira-geliri-beyannamesi-2027'],
    'gelir-vergisi-dilimleri' => ['oranlar/gelir-vergisi-dilimleri', 'rehber/ucretli-yillik-beyanname-2027'],
];
