<?php
declare(strict_types=1);

/** Yüzde testleri — dev/test-araclar.php içinden yüklenir ($eq, $near, $err kullanılır). */

use App\Tools\Yuzde\Calculator as Yz;

// İçerikteki örnekler
$near('yz oran', Yz::hesap('oran', 2500, 18)['sonuc'], 450);
$eq('yz oran metin', Yz::hesap('oran', 2500, 18)['metin'], '2.500 × %18 = 450');
$near('yz kaç', Yz::hesap('kac', 450, 2500)['sonuc'], 18);
$r = Yz::hesap('degisim', 40000, 46000);
$near('yz artış', [$r['sonuc'], $r['fark']], [15, 6000]);
$near('yz azalış', Yz::hesap('degisim', 46000, 40000)['sonuc'], -13.04, 0.005);
$near('yz ekle/çıkar', [Yz::hesap('ekle', 1000, 20)['sonuc'], Yz::hesap('ekle', 1000, 20, 'azalis')['sonuc']], [1200, 800]);
$near('yz asıl', [Yz::hesap('asil', 1200, 20)['sonuc'], Yz::hesap('asil', 750, 25, 'azalis')['sonuc']], [1000, 1000]);
$near('yz puan', Yz::hesap('degisim', 40, 45)['sonuc'], 12.5);
// Kenar: eksi başlangıç (mutlak tabana göre), değişim yok, ondalık ve eksi girdi
$near('yz eksi taban', Yz::hesap('degisim', -200, -100)['sonuc'], 50);
$eq('yz değişim yok', Yz::hesap('degisim', 10, 10)['metin'], '10 → 10: %0 değişim yok.');
$near('yz ondalık', Yz::sorgu(['mod' => 'oran', 'a' => '-1.250,50', 'b' => '2,5'])['sonuc']['sonuc'], -31.2625);
$eq('yz 4 basamak', Yz::hesap('kac', 1, 3)['metin'], '1 / 3 = %33,3333');
// Hatalar
$eq('yz bölen 0', $err(fn () => Yz::hesap('kac', 5, 0)), 'İkinci sayı 0 olamaz; bir sayının 0\'a oranı hesaplanamaz.');
$eq('yz taban 0', $err(fn () => Yz::hesap('degisim', 0, 5)), 'Başlangıç değeri 0 olamaz; 0\'dan değişim yüzde olarak ifade edilemez.');
$eq('yz %100 azalış aslı', $err(fn () => Yz::hesap('asil', 50, 100, 'azalis')), '%100 azalmış bir değerin aslı bulunamaz (sonuç 0 olur).');
$eq('yz boş b', $err(fn () => Yz::hesap('oran', 5, null)), 'İkinci sayıyı girin.');
// Sorgu
$eq('yz sorgu harf', Yz::sorgu(['mod' => 'oran', 'a' => 'x', 'b' => '5'])['hata'], 'Sayıları yalnızca rakam, eksi işareti ve ondalık için virgülle girin (ör. 1.250,50).');
$eq('yz sorgu mod', Yz::sorgu(['mod' => 'zz', 'a' => '1', 'b' => '5'])['hata'], 'Hesaplama türünü seçin.');
$eq('yz sorgu yön yok sayılır', Yz::sorgu(['mod' => 'oran', 'a' => '100', 'b' => '5', 'yon' => 'x'])['hata'], null);
$eq('yz sorgu yön geçersiz', Yz::sorgu(['mod' => 'ekle', 'a' => '100', 'b' => '5', 'yon' => 'x'])['hata'], 'Artış veya azalış seçin.');
$eq('yz sorgu boş', Yz::sorgu([])['dolu'], false);
