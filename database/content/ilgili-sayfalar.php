<?php
declare(strict_types=1);

/*
 * Araç sayfasından oran ve rehber sayfalarına bağlantı: araç slug'ı => [bölüm/sayfa slug'ı, …] (sıralı).
 * Araç sayfasının "İlgili oran ve rehber sayfaları" listesi (App\Core\Tools::ilgiliSayfalar). Yalnız etkin sayfalar gösterilir; sayfa
 * kapatılır ya da silinirse bağlantı kendiliğinden düşer. Aracın kullandığı oranın kaynağı ve yılın durumu bu sayfalarda olduğu için
 * araçtan oraya, oradan araca iki yönlü bağlantı kurulur.
 */
return [
    'asgari-ucret-hesaplama' => ['oranlar/asgari-ucret', 'oranlar/zam-ve-oran-tablosu'],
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
    'tecil-faizi-hesaplama' => ['rehber/vergi-sgk-borcu-yuzde-18-tecil', 'oranlar/gecikme-zammi-ve-tecil-faizi-orani'],
    'sgk-borcu-taksitlendirme-hesaplama' => ['rehber/vergi-sgk-borcu-yuzde-18-tecil', 'oranlar/gecikme-zammi-ve-tecil-faizi-orani'],
];
