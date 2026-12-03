<?php
declare(strict_types=1);

/** Noter ücreti (app/tools/noter): içerik örnekleri, sınırlar, hatalar. */

use App\Tools\Noter\Calculator as Nt;

$ntP = Nt::parametreler(static fn (string $k, string $d): string => $d);
$ntV = static fn (array $r): array => [$r['harc'], $r['ucret'], $r['yazi'], $r['tescil'], $r['kdv'], $r['damga'], $r['toplam']];

// İçerik örnekleri
$near('noter araç', $ntV(Nt::hesapla('arac', 750000.0, null, 1.0, null, $ntP)), [1500, 450, 80.68, 25.21, 111.18, null, 2167.07]);
$near('noter vekâlet', $ntV(Nt::hesapla('vekalet', null, 1.0, 1.0, null, $ntP)), [307.90, 92.37, 80.68, 0, 34.61, null, 515.56]);
$near('noter satış vaadi', $ntV(Nt::hesapla('vaat', 3000000.0, 2.0, 4.0, null, $ntP)), [6780, 2034, 322.72, 0, 471.34, 28440, 38048.06]);
$near('noter taşınmaz', $ntV(Nt::hesapla('tasinmaz', 2500000.0, null, null, null, $ntP)), [0, 2500, 0, 0, 500, null, 3000]);

// Kenarlar: araç harcı alt sınırı, sözleşme alt/üst sınırı, taşınmaz alt/üst, noter ücreti asgarisi
$r = Nt::hesapla('arac', 300000.0, null, 1.0, null, $ntP);
$eq('noter araç alt sınır', [$r['harc'], $r['harcSinir']], [1000.0, 'alt']);
$eq('noter vaat alt sınır', Nt::hesapla('vaat', 100000.0, 2.0, 1.0, null, $ntP)['harcSinir'], 'alt');
$r = Nt::hesapla('vaat', 500000000.0, 2.0, 1.0, null, $ntP);
$near('noter vaat üst sınır', [$r['harc'], $r['damga']], [786596.80, 4740000]);
$near('noter taşınmaz sınırlar', [Nt::hesapla('tasinmaz', 100000.0, null, null, null, $ntP)['ucret'], Nt::hesapla('tasinmaz', 9000000.0, null, null, null, $ntP)['ucret']], [500, 4000]);
$r = Nt::hesapla('suret', null, null, 2.0, null, $ntP);
$near('noter suret asgari ücret', [$r['harc'], $r['ucret'], $r['ucretAsgari'], $r['yazi']], [75.60, 58.82, true, 161.36]);
$near('noter ihtar', Nt::hesapla('ihtar', null, null, 2.0, 3.0, $ntP)['harc'], 1234.80);

// Hatalar
$eq('noter bedel yok', $err(fn () => Nt::hesapla('arac', null, null, 1.0, null, $ntP)), "İşlem bedelini girin (0'dan büyük, ör. 750.000,00).");
$eq('noter imza', $err(fn () => Nt::hesapla('vekalet', null, 0.0, 1.0, null, $ntP)), 'İmza sayısı 1 ile 50 arasında tam sayı olmalı.');
// Form ve parametreler
$q = Nt::sorgu(['islem' => 'vekalet'], $ntP);
$near('noter sorgu varsayılan', $q['sonuc']['toplam'], 515.56);
$eq('noter sorgu hata alanı', Nt::sorgu(['islem' => 'vaat', 'bedel' => 'abc'], $ntP)['hataAlan'], ['bedel']);
$eq('noter boş açılış', Nt::sorgu([], $ntP)['dolu'], false);
$eq('noter bozuk parametre', Nt::parametreler(static fn (string $k, string $d): string => 'x')['harc'], Nt::VARSAYILAN_HARC);
