<?php
declare(strict_types=1);

/** Gelir vergisi dilimleri testleri — dev/test-araclar.php tarafından yüklenir. */

use App\Core\Tax;
use App\Tools\Gvdilimleri\Dilimler as Gvd;

// Tablo tarifeden üretilir: birikimli vergiler §2.8 ile aynı olmalı
$eq('gvd ücret birikimli', array_column(Gvd::tablo('ucret'), 'birikimli'), [0.0, 28500.0, 70500.0, 367500.0, 1697500.0]);
$eq('gvd ücret dışı birikimli', array_column(Gvd::tablo('diger'), 'birikimli'), [0.0, 28500.0, 70500.0, 232500.0, 1737500.0]);
$eq('gvd satır sayısı = tarife', count(Gvd::tablo('ucret')), count(Tax::tariff('ucret')));
$eq('gvd metin', array_column(Gvd::tablo('ucret'), 'metin'), [
    "190.000 TL'ye kadar",
    "400.000 TL'nin 190.000 TL'si için 28.500 TL, fazlası",
    "1.500.000 TL'nin 400.000 TL'si için 70.500 TL, fazlası",
    "5.300.000 TL'nin 1.500.000 TL'si için 367.500 TL, fazlası",
    "5.300.000 TL'den fazlasının 5.300.000 TL'si için 1.697.500 TL, fazlası",
]);
// İçerikteki örnek: 450.000 TL ücret
$r = Gvd::bul(450000, 'ucret');
$eq('gvd içerik örneği', [$r['dilim'], $r['oran'], $r['birikimli'], $r['asanVergi'], $r['vergi'], round($r['efektif'], 2), $r['sonrakiSinir']],
    [3, 27.0, 70500.0, 13500.0, 84000.0, 18.67, 1050000.0]);
// Kenar: sınıra tam eşit matrah alt dilimde kalır; en üst dilimde sonraki sınır yok
$eq('gvd 400.000 sınırı', [Gvd::bul(400000)['dilim'], Gvd::bul(400000)['vergi']], [2, 70500.0]);
$r = Gvd::bul(1200000, 'diger');
$eq('gvd ücret dışı 1,2M', [$r['dilim'], $r['vergi']], [4, 302500.0]);
$eq('gvd en üst', [Gvd::bul(9000000)['dilim'], Gvd::bul(9000000)['sonrakiSinir']], [5, null]);
// Hata
$eq('gvd negatif', $err(fn () => Gvd::bul(-5)), 'Vergi matrahını girin (0\'dan büyük olmalı).');
// Dilim sınırına tam eşit matrah: kalan 0, bir sonraki liranın oranı raporlanır (görünümde "Dilim sınırında" notu)
$r = Gvd::bul(1000000, 'diger');
$eq('gvd sınırda sonraki oran', [$r['dilim'], $r['sonrakiSinir'], $r['sonrakiOran']], [3, 0.0, 35.0]);
$eq('gvd sonraki oran (içi)', Gvd::bul(450000)['sonrakiOran'], 35.0);
$eq('gvd en üstte sonraki oran yok', Gvd::bul(9000000)['sonrakiOran'], null);
