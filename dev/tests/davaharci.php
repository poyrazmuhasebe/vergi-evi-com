<?php
declare(strict_types=1);

/** Dava harcı (app/tools/davaharci): mevzuat dosyasındaki çözülmüş örnekler (docs/arastirma/yeni-araclar/dava-harci-hesaplama.md §4), kenarlar, hatalar. */

use App\Tools\Davaharci\Calculator as Dh;

$dhP = Dh::parametreler(static fn (string $k, string $d): string => $d);
$dhA = ['asama' => 'acilis', 'mahkeme' => 'asliye', 'tur' => 'nispi', 'deger' => 100000.0, 'taraf' => 2.0, 'vekalet' => 1.0, 'tebligat' => 265.0];
$dhK = static fn (array $g): array => ['asama' => 'karar', 'tur' => 'nispi', 'deger' => 100000.0] + $g;

// Ö1 açılış
$r = Dh::hesapla($dhA, $dhP);
$near('davaharci Ö1 açılış', [$r['basvurma'], $r['pesin'], $r['vekalet_suret'], $r['gider_avansi'], $r['acilis_harc'], $r['acilis_toplam'], $r['vekalet_pulu_toplam']],
    [732, 1707.75, 104, 3180, 2543.75, 5887.75, 164]); // vekâlet pulu açılış toplamında (icra masrafı aracıyla aynı kural)
// Ö2–Ö5 karar
$near('davaharci Ö2 tam kabul', [Dh::hesapla($dhK(['sonuc' => 'tam']), $dhP)['karar_harci'], Dh::hesapla($dhK(['sonuc' => 'tam']), $dhP)['bakiye']], [6831, 5123.25]);
$near('davaharci Ö3 kısmen', Dh::hesapla($dhK(['sonuc' => 'kismen', 'kabul' => 60000.0]), $dhP)['bakiye'], 2390.85);
$near('davaharci Ö4 ret (iade)', [Dh::hesapla($dhK(['sonuc' => 'ret']), $dhP)['karar_harci'], Dh::hesapla($dhK(['sonuc' => 'ret']), $dhP)['bakiye']], [732, -975.75]);
$near('davaharci Ö5 feragat ilk/sonra', [Dh::hesapla($dhK(['sonuc' => 'feragat_ilk']), $dhP)['bakiye'], Dh::hesapla($dhK(['sonuc' => 'feragat_sonra']), $dhP)['bakiye']], [569.25, 2846.25]);
// Ö6 ıslah ve sonrası karar
$near('davaharci Ö6 ıslah', Dh::hesapla(['asama' => 'islah', 'tur' => 'nispi', 'deger' => 100000.0, 'yeni_deger' => 250000.0], $dhP)['islah_harci'], 2561.63);
$near('davaharci Ö6 karar', Dh::hesapla(['asama' => 'karar', 'tur' => 'nispi', 'sonuc' => 'tam', 'deger' => 250000.0, 'odenen' => 4269.38], $dhP)['bakiye'], 12808.12);
// Ö7 ölüm / cismani zarar 1/20
$near('davaharci Ö7 ölüm', Dh::hesapla(['tur' => 'olum', 'deger' => 1000000.0] + $dhA, $dhP)['pesin'], 3415.50);
// Ö8 alt sınır (peşin 732/4 — [DOĞRULA] uyarısıyla)
$r = Dh::hesapla(['mahkeme' => 'sulh', 'deger' => 5000.0] + $dhA, $dhP);
$near('davaharci Ö8 alt sınır', [$r['nispi_harc'], $r['nispi_alt_uygulandi'], $r['pesin'], $r['basvurma']], [732, 1, 183, 335.20]);
// Ö9 istinaf / temyiz
$near('davaharci Ö9 istinaf', Dh::hesapla(['asama' => 'kanun_yolu', 'tur' => 'nispi', 'yol' => 'istinaf'], $dhP)['yol_toplam'], 2734);
$near('davaharci temyiz', Dh::hesapla(['asama' => 'kanun_yolu', 'tur' => 'nispi', 'yol' => 'temyiz'], $dhP)['yol_toplam'], 4340.50);
// Maktu dava: peşin = maktu karar harcı
$near('davaharci maktu açılış', Dh::hesapla(['tur' => 'maktu', 'deger' => null] + $dhA, $dhP)['acilis_harc'], 1464 + 104);
// Kenar: AYM başvurma, avukatsız, 1e12 değer
$near('davaharci AYM', Dh::hesapla(['mahkeme' => 'aym', 'vekalet' => 0.0] + $dhA, $dhP)['acilis_harc'], 6024.10 + 1707.75);
$near('davaharci 1e12', Dh::hesapla(['deger' => 1e12] + $dhA, $dhP)['pesin'], 17077500000);

// Hatalar
$eq('davaharci değer yok', $err(fn () => Dh::hesapla(['deger' => null] + $dhA, $dhP)), "Dava değerini girin (0'dan büyük, ör. 100.000,00).");
$eq('davaharci taraf', $err(fn () => Dh::hesapla(['taraf' => 1.0] + $dhA, $dhP)), 'Taraf sayısı 2 ile 100 arasında tam sayı olmalı.');
$eq('davaharci ıslah küçük', $err(fn () => Dh::hesapla(['asama' => 'islah', 'tur' => 'nispi', 'deger' => 1000.0, 'yeni_deger' => 1000.0], $dhP)), 'Islah sonrası değer, dava değerinden büyük olmalı.');
$eq('davaharci kabul', $err(fn () => Dh::hesapla($dhK(['sonuc' => 'kismen', 'kabul' => 100000.0]), $dhP)), "Kabul edilen tutar 0'dan büyük ve dava değerinden küçük olmalı.");
$eq('davaharci NaN', $err(fn () => Dh::hesapla(['deger' => NAN] + $dhA, $dhP)), "Dava değerini girin (0'dan büyük, ör. 100.000,00).");
// Form yolu
$q = Dh::sorgu(['asama' => 'acilis', 'mahkeme' => 'asliye', 'tur' => 'nispi', 'deger' => '100.000', 'vekalet' => '1'], $dhP);
$near('davaharci sorgu', $q['sonuc']['acilis_toplam'], 5887.75);
$eq('davaharci sorgu aşama eksik', Dh::sorgu(['tur' => 'nispi', 'mahkeme' => 'asliye', 'deger' => '100.000'], $dhP)['hata'], 'Hesap aşamasını seçin.');
$eq('davaharci sorgu tür boş', Dh::sorgu(['asama' => 'acilis', 'tur' => '', 'mahkeme' => 'asliye', 'deger' => '100.000'], $dhP)['hataAlan'], ['tur']);
$eq('davaharci sorgu hata alanı', Dh::sorgu(['asama' => 'islah', 'tur' => 'nispi', 'deger' => '100', 'yeni_deger' => 'abc'], $dhP)['hataAlan'], ['yeni_deger']);
$eq('davaharci boş açılış', Dh::sorgu([], $dhP)['dolu'], false);
$eq('davaharci bozuk parametre', Dh::parametreler(static fn (string $k, string $d): string => '{"pesin_bolen":0,"nispi_binde":"x"}'), Dh::VARSAYILAN);
