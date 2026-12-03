<?php
declare(strict_types=1);

/** Başabaş noktası testleri (dev/test-araclar.php yükler: $eq, $near, $err). */

use App\Tools\Basabas\Calculator as Bb;

// İçerikteki örnek: F 300.000, p 250, v 150, hedef 100.000, plan 5.000
$r = Bb::hesapla(300000, 250, 150, 100000, 5000);
$near('bb katkı', [$r['katki'], $r['katkiOrani']], [100, 40]);
$near('bb başabaş', [$r['bepMiktar'], $r['bepAdet'], $r['bepTutar']], [3000, 3000, 750000]);
$near('bb hedef', [$r['hedefMiktar'], $r['hedefAdet'], $r['hedefTutar']], [4000, 4000, 1000000]);
$near('bb güvenlik', [$r['guvenlikMiktar'], $r['guvenlikOrani'], $r['planSatis'], $r['planKar'], $r['kaldirac']], [2000, 40, 1250000, 200000, 2.5]);
// İçerikteki yukarı yuvarlama örneği: 100.000 / 33 = 3.030,30 → 3.031 adet
$r = Bb::hesapla(100000, 75, 42);
$near('bb kesirli', [$r['bepMiktar'], $r['bepAdet']], [3030.303, 3031], 0.001);
$eq('bb isteğe bağlı boş', [$r['hedefMiktar'], $r['guvenlikOrani'], $r['kaldirac']], [null, null, null]);

// Kenar durumlar
$r = Bb::hesapla(0, 10, 0);
$near('bb sabit gider 0', [$r['bepMiktar'], $r['bepAdet'], $r['katkiOrani']], [0, 0, 100]);
// Plan başabaşın altında: negatif güvenlik marjı, zarar, kaldıraç tanımsız
$r = Bb::hesapla(300000, 250, 150, null, 2000);
$near('bb plan altı', [$r['guvenlikMiktar'], $r['guvenlikOrani'], $r['planKar']], [-1000, -50, -100000]);
$eq('bb kaldıraç yok', $r['kaldirac'], null);
// Kayan nokta: 0,3 / 0,1 tam 3 adet olmalı (3,0000000004 → 4 olmamalı)
$eq('bb kayan nokta adet', Bb::hesapla(0.3, 0.2, 0.1)['bepAdet'], 3);

// Hatalar
$eq('bb fiyat ≤ maliyet', $err(fn () => Bb::hesapla(1000, 100, 100)), Bb::KATKI_HATA);
$eq('bb fiyat 0', $err(fn () => Bb::hesapla(1000, 0, 0)), Bb::FIYAT_HATA);
$eq('bb sabit boş', $err(fn () => Bb::hesapla(null, 10, 5)), Bb::SABIT_HATA);
$eq('bb plan 0', $err(fn () => Bb::hesapla(1000, 10, 5, null, 0.0)), Bb::PLAN_HATA);

// Form (JS kapalı yol)
$eq('bb form boş', [Bb::form([])['girdi'], Bb::form([])['sonuc']], [false, null]);
$eq('bb form biçim', Bb::form(['sabit' => '300.000', 'fiyat' => 'a', 'degisken' => '1'])['hata'], Bb::BICIM_HATA);
$r = Bb::form(['sabit' => '300.000', 'fiyat' => '250', 'degisken' => '150', 'hedef' => '', 'plan' => '5.000']);
$eq('bb form sonuç', [$r['hata'], $r['sonuc']['bepAdet'] ?? null, $r['sonuc']['guvenlikOrani'] ?? null], [null, 3000, 40.0]);
