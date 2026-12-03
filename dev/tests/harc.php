<?php
declare(strict_types=1);

/** Harç hesaplama (app/tools/harc): içerik örnekleri, kenarlar, hatalar. */

use App\Tools\Harc\Calculator as Hc;

$hcP = Hc::parametreler(static fn (string $k, string $d): string => $d);
$hcV = static fn (array $r): array => [$r['harc'], $r['degerli'], $r['vakif'], $r['toplam']];

// İçerik örnekleri
$near('harc pasaport 10 yıl', $hcV(Hc::hesapla(['belge' => 'pasaport', 'sure' => '3yilfazla'], $hcP)), [13410.40, 1351, 0, 14761.40]);
$near('harc pasaport 3 kişi', Hc::hesapla(['belge' => 'pasaport', 'sure' => '3yilfazla', 'adet' => 3], $hcP)['toplam'], 44284.20);
$near('harc B ehliyet', $hcV(Hc::hesapla(['belge' => 'surucu', 'islem' => 'ilk', 'sinif' => 'B'], $hcP)), [6754.60, 1690, 425, 8869.60]);
$near('harc öğrenci pasaport', $hcV(Hc::hesapla(['belge' => 'pasaport', 'sure' => '1yil', 'muaf' => true], $hcP)), [0, 1351, 0, 1351]);
// NVİ tablosu toplamları
$near('harc pasaport tablo', array_map(static fn ($s) => Hc::hesapla(['belge' => 'pasaport', 'sure' => $s], $hcP)['toplam'], array_keys(Hc::SURELER)), [4157.50, 5454.00, 8049.50, 10867.00, 14761.40]);
$near('harc ehliyet tablo', [Hc::hesapla(['belge' => 'surucu', 'islem' => 'ilk', 'sinif' => 'A'], $hcP)['toplam'], Hc::hesapla(['belge' => 'surucu', 'islem' => 'ilk', 'sinif' => 'diger'], $hcP)['toplam']], [4354.90, 13386.20]);
// Kenarlar: yenileme harçsız, kimlik kaybı
$near('harc ehliyet yenileme', $hcV(Hc::hesapla(['belge' => 'surucu', 'islem' => 'yenileme', 'sinif' => ''], $hcP)), [0, 1690, 425, 2115]);
$near('harc kimlik', [Hc::hesapla(['belge' => 'kimlik', 'neden' => 'degistirme'], $hcP)['toplam'], Hc::hesapla(['belge' => 'kimlik', 'neden' => 'kayip'], $hcP)['harc'], Hc::hesapla(['belge' => 'kimlik', 'neden' => 'kayip'], $hcP)['degerli']], [220, 0, 440]);

// Hatalar
$eq('harc adet', $err(fn () => Hc::hesapla(['belge' => 'pasaport', 'sure' => '1yil', 'adet' => 21], $hcP)), 'Kişi / belge sayısı 1 ile 20 arasında olmalı.');
$eq('harc belge', $err(fn () => Hc::hesapla(['belge' => 'x'], $hcP)), 'Belge türünü seçin.');
// Form: varsayılanlar, adet hatası, parametre biçimi
$q = Hc::sorgu([], $hcP);
$near('harc boş açılış', [$q['dolu'], $q['sonuc']['toplam']], [false, 14761.40]);
$eq('harc sorgu adet hatası', Hc::sorgu(['belge' => 'kimlik', 'adet' => 'abc'], $hcP)['hata'], 'Kişi / belge sayısı 1 ile 20 arasında olmalı.');
$eq('harc parametre', Hc::parametreler(static fn (string $k, string $d): string => ['harc_pasaport_defter' => '1.351', 'harc_surucu' => 'bozuk'][$k] ?? $d)['defter'], 1351.0);

// Kip (02.12.2026): cep telefonu IMEI kayıt harcı (492 s. HK (8) s. tarife VIII/1) ve yurt dışı çıkış harcı (5597 s.K. md. 1)
// docs/arastirma/yeni-araclar/kip-harc-imei-yurtdisicikis.md §4 çözülmüş örnekleri
$near('harc IMEI 1 cihaz', $hcV(Hc::hesapla(['belge' => 'imei', 'adet' => 1], $hcP)), [54258.00, 0, 0, 54258.00]);
$near('harc IMEI 2 cihaz', Hc::hesapla(['belge' => 'imei', 'adet' => 2], $hcP)['toplam'], 108516.00);
$near('harc yurt dışı 4 kişi', $hcV(Hc::hesapla(['belge' => 'yurtdisi', 'adet' => 4], $hcP)), [5000.00, 0, 0, 5000.00]);
$r = Hc::hesapla(['belge' => 'yurtdisi', 'muaf' => true], $hcP);
$eq('harc yurt dışı muaf', [$r['toplam'], $r['aciklama']], [0.0, 'Yurt dışı çıkış harcı, kişi başına, harçtan muaf']);
$near('harc yurt dışı 1 kişi', Hc::hesapla(['belge' => 'yurtdisi'], $hcP)['toplam'], 1250.00);
$eq('harc belge xyz', $err(fn () => Hc::hesapla(['belge' => 'xyz'], $hcP)), 'Belge türünü seçin.');
$eq('harc IMEI adet 21', $err(fn () => Hc::hesapla(['belge' => 'imei', 'adet' => 21], $hcP)), 'Kişi / belge sayısı 1 ile 20 arasında olmalı.');
// Form: yurt dışı çıkışta muafiyet ayrı kutudan (cmuaf); pasaportun muaf kutusu yurt dışı hesabını etkilemez
$eq('harc sorgu yurt dışı cmuaf', [Hc::sorgu(['belge' => 'yurtdisi', 'cmuaf' => '1', 'adet' => '3'], $hcP)['sonuc']['toplam'], Hc::sorgu(['belge' => 'yurtdisi', 'muaf' => '1', 'adet' => '3'], $hcP)['sonuc']['toplam']], [0.0, 3750.0]);
$eq('harc sorgu pasaport cmuaf etkisiz', Hc::sorgu(['belge' => 'pasaport', 'sure' => '1yil', 'cmuaf' => '1'], $hcP)['sonuc']['toplam'], 5454.0);
// Parametreler: yeni anahtarlar, bozuk değerde varsayılan
$eq('harc yeni parametreler', [$hcP['imei'], $hcP['yurtdisi'], Hc::parametreler(static fn (string $k, string $d): string => ['harc_imei' => 'x', 'harc_yurtdisi_cikis' => '1.590'][$k] ?? $d)['imei'],
    Hc::parametreler(static fn (string $k, string $d): string => ['harc_yurtdisi_cikis' => '1590'][$k] ?? $d)['yurtdisi']], [54258.0, 1250.0, 54258.0, 1590.0]);
$hcM = require dirname(__DIR__, 2) . '/app/tools/harc/meta.php';
$eq('harc içerik kip tutarları', [str_contains($hcM['content'], '54.258,00 TL'), str_contains($hcM['content'], '1.250,00 TL'), str_contains($hcM['content'], 'VIII/1'), str_contains($hcM['content'], '5597 sayılı')], [true, true, true, true]);
