<?php
declare(strict_types=1);

/** Bağ-Kur primi testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err kullanılır). */

use App\Tools\Bagkurprimi\Calculator as Bk;

$bkP = ['taban' => 33030.0, 'tavan' => 297270.0, 'myo' => 21.0, 'gss' => 12.5, 'kv' => 2.25, 'indirim' => 5.0, 'istege' => 33.0, 'istegeGss' => 12.0];
$bkPick = static fn (array $r): array => [$r['pek'], $r['myo'], $r['gss'], $r['kv'], $r['toplam'], $r['indirim'], $r['aylik'], $r['yillik']];

// İçerik örneği: taban, indirimli, 12 ay
$eq('bagkur içerik örneği', $bkPick(Bk::hesapla(33030, 12, 'zorunlu', true, $bkP)), [33030.0, 6936.3, 4128.75, 743.18, 11808.23, 1651.5, 10156.73, 121880.76]);
// İndirimsiz (prim borcu var)
$r = Bk::hesapla(33030, 12, 'zorunlu', false, $bkP);
$eq('bagkur indirimsiz', [$r['indirim'], $r['aylik'], $r['yillik']], [0.0, 11808.23, 141698.76]);
// 50.000 TL indirimli → 15.375
$eq('bagkur 50.000', Bk::hesapla(50000, 1, 'zorunlu', true, $bkP)['aylik'], 15375.0);
// Tavan: toplam 106.274,03, indirimli 91.410,53
$r = Bk::hesapla(297270, 1, 'zorunlu', true, $bkP);
$eq('bagkur tavan', [$r['toplam'], $r['aylik'], $r['ustunde']], [106274.03, 91410.53, false]);
// Tavan üstü → tavana çekilir; taban altı → tabana çekilir
$r = Bk::hesapla(400000, 1, 'zorunlu', true, $bkP);
$eq('bagkur tavan üstü', [$r['pek'], $r['ustunde'], $r['aylik']], [297270.0, true, 91410.53]);
$r = Bk::hesapla(20000, 1, 'zorunlu', true, $bkP);
$eq('bagkur taban altı', [$r['pek'], $r['altinda'], $r['aylik']], [33030.0, true, 10156.73]);
// İsteğe bağlı: %33, indirim yok, kısa vade yok (indirim işaretli olsa bile)
$r = Bk::hesapla(33030, 2, 'istege', true, $bkP);
$eq('bagkur isteğe bağlı taban', [$r['myo'], $r['gss'], $r['kv'], $r['toplam'], $r['indirim'], $r['aylik'], $r['yillik']], [6936.3, 3963.6, 0.0, 10899.9, 0.0, 10899.9, 21799.8]);
$eq('bagkur isteğe bağlı tavan', Bk::hesapla(297270, 1, 'istege', false, $bkP)['aylik'], 98099.1);
// Kod varsayılanları (ayar yoksa) içerikteki oranlarla aynı
$bkD = Bk::params();
$near('bagkur parametreler', [$bkD['myo'] + $bkD['gss'] + $bkD['kv'], $bkD['indirim'], $bkD['istege']], [35.75, 5, 33]);
// Hatalar
$eq('bagkur sıfır kazanç', $err(fn () => Bk::hesapla(0, 1, 'zorunlu', true, $bkP)), 'Prime esas kazancı girin (0\'dan büyük olmalı).');
$eq('bagkur 13 ay', $err(fn () => Bk::hesapla(33030, 13, 'zorunlu', true, $bkP)), 'Ay sayısı 1 ile 12 arasında olmalıdır.');
$eq('bagkur statü', $err(fn () => Bk::hesapla(33030, 1, 'ssk', true, $bkP)), 'Sigortalılık türünü seçin: zorunlu Bağ-Kur (4/b) ya da isteğe bağlı sigorta.');
