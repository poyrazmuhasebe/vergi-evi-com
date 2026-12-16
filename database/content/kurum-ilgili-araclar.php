<?php
declare(strict_types=1);

/*
 * Kurum sayfasındaki "Bu kurumla ilgili hesaplar" kutusu (KurumController::ilgiliHesaplar). Kurallar sırayla denenir; İLK eşleşen
 * kuralın hedefleri kullanılır, kutuda en çok 4 geçerli hedef görünür. Özel kurallar (ad sözcüğüyle) genel tür kuralından önce gelir:
 * "Rıhtım Veraset ve Harçlar VD" önce veraset kuralına uyar, vergi dairesi genel listesine düşmez.
 *  - 'ad': kurum adında aranan sözcüklerden biri (Türkçe büyük/küçük harf farkı gözetilmez), 'tur': kurum türü; ikisi verilirse ikisi de.
 *  - 'hedef': araç slug'ı (yalnız aktif ve planlanmamış araç basılır), "oranlar/…" ya da "rehber/…" sayfası (yalnız etkin sayfa)
 *    ya da "beyanname-takvimi".
 * Eşleşmeyen kurumda (bakanlık, belediye, sicil dışı diğer birimler) kutu basılmaz. Yeni kurum eklenince adı ve türü uyan kural
 * kendiliğinden geçerli olur.
 */
return [
    ['ad' => ['Nakil Vasıtaları'], 'hedef' => ['mtv-hesaplama', 'otv-hesaplama', 'oranlar/mtv-tutarlari']],
    ['ad' => ['Veraset'], 'hedef' => ['veraset-ve-intikal-vergisi-hesaplama', 'tapu-harci-hesaplama', 'harc-hesaplama', 'oranlar/harc-tutarlari']],
    ['ad' => ['Kurumlar', 'Büyük Mükellefler', 'İhtisas'], 'tur' => 'vergi_dairesi',
        'hedef' => ['kurumlar-vergisi-hesaplama', 'gecici-vergi-hesaplama', 'kdv-tevkifat-hesaplama']],
    ['ad' => ['Defterdarlığı'], 'hedef' => ['vergi-dairesi-kodlari', 'yapilandirma-hesaplama', 'beyanname-takvimi']],
    ['ad' => ['Gelir İdaresi Başkanlığı'],
        'hedef' => ['e-fatura-e-arsiv-zorunluluk-kontrolu', 'e-arsiv-fatura', 'rehber/kagit-fatura-kalkiyor-2027', 'beyanname-takvimi']],
    // VİMER vergi dairesinin telefonla ulaşılan karşılığı: aranan konular (kod, borç, taksit) vergi dairesininkiyle aynı
    ['ad' => ['VİMER'], 'hedef' => ['vergi-dairesi-kodlari', 'gecikme-zammi-hesaplama', 'tecil-faizi-hesaplama', 'yapilandirma-hesaplama']],
    ['tur' => 'vergi_dairesi', 'hedef' => ['vergi-dairesi-kodlari', 'gecikme-zammi-hesaplama', 'tecil-faizi-hesaplama', 'yapilandirma-hesaplama']],
    ['tur' => 'sgk', 'hedef' => ['sgk-borcu-taksitlendirme-hesaplama', 'sgk-primi-hesaplama', 'sgk-isten-cikis-kodlari', 'emekli-ikramiyesi-hesaplama']],
    ['ad' => ['Ticaret Odası', 'Ticaret Sicili'], 'hedef' => ['sirket-kurulus-masrafi-hesaplama', 'sermaye-artirimi-hesaplama', 'oranlar/ticaret-sicili-harclari']],
    ['ad' => ['KOSGEB'], 'hedef' => ['sahis-limited-karsilastirma', 'rehber/sahis-sirketi-nasil-kurulur']],
];
