<?php
declare(strict_types=1);

/**
 * Kambiyo Vergisi Hesaplama (app/tools/kambiyo): mevzuat dosyasındaki çözülmüş örnekler (docs/arastirma/yeni-araclar/kambiyo-vergisi-hesaplama.md §4),
 * kenar durumlar ve hatalar. dev/test-araclar.php yükler.
 */

use App\Tools\Kambiyo\Calculator as Kb;

$eq('kambiyo parametresi (binde 2)', Kb::params(), ['kambiyo_bsmv_binde' => 2.0]);
$kbQ = static fn (array $q): array => Kb::girdi($q + ['kip' => 'miktar', 'yon' => 'alis', 'alici' => 'genel']);

// Örnek 1: 1.000 USD, kur 42,50
$r = Kb::hesapla($kbQ(['miktar' => '1.000', 'kur' => '42,50']));
$near('kb örnek 1', [$r['satis_tutari'], $r['bsmv'], $r['toplam'], $r['vergi_binde']], [42500, 85, 42585, 2]);
// Örnek 2: 5.000 EUR, kur 49,80
$r = Kb::hesapla($kbQ(['miktar' => '5.000', 'kur' => '49,80']));
$near('kb örnek 2', [$r['satis_tutari'], $r['bsmv'], $r['toplam']], [249000, 498, 249498]);
// Örnek 3: sanayi sicil belgeli işletme → 0
$r = Kb::hesapla($kbQ(['miktar' => '5.000', 'kur' => '49,80', 'alici' => 'sanayi']));
$near('kb örnek 3 sanayi sicil', [$r['vergi_binde'], $r['bsmv'], $r['toplam']], [0, 0, 249000]);
$near('kb ihracatçı da sıfır', Kb::hesapla($kbQ(['miktar' => '100', 'kur' => '40', 'alici' => 'ihracatci']))['bsmv'], 0);
// Örnek 4: ters hesap 100.000 TL, kur 42,50
$r = Kb::hesapla($kbQ(['kip' => 'butce', 'butce' => '100.000', 'kur' => '42,50']));
$near('kb örnek 4 ters', [$r['satis_tutari'], $r['bsmv'], $r['toplam'], $r['doviz'], $r['kurus_farki']], [99800.40, 199.60, 100000, 2348.24, 0]);
$eq('kb örnek 4 döviz aşağı yuvarlanır', $r['doviz'], 2348.24);
// Örnek 5: döviz bozdurma → vergi yok
$r = Kb::hesapla($kbQ(['miktar' => '1.000', 'kur' => '42,50', 'yon' => 'bozdurma']));
$near('kb örnek 5 bozdurma', [$r['bsmv'], $r['toplam']], [0, 42500]);
// Kenar: ters hesapta kuruş farkı satıştan düşülür, toplam bütçeyi aşmaz
$r = Kb::hesapla($kbQ(['kip' => 'butce', 'butce' => '1.004,50', 'kur' => '40']));
$near('kb ters kuruş farkı', [$r['satis_tutari'], $r['bsmv'], $r['toplam'], $r['kurus_farki'], $r['doviz']], [1002.49, 2.0, 1004.49, 0.01, 25.06]);
$fazla = 0;
for ($i = 100000; $i < 103000; $i++) {
    $r = Kb::hesapla($kbQ(['kip' => 'butce', 'butce' => (string) ($i / 100), 'kur' => '40']));
    $fazla += $r['toplam'] > $i / 100 + 1e-9 || $r['toplam'] < $i / 100 - 0.0200001 ? 1 : 0;
}
$eq('kb ters: 3.000 bütçede toplam ≤ bütçe ve en çok 2 kuruş eksik', $fazla, 0);
// Kenar: kuruşa yuvarlama (0,005 → yukarı)
$near('kb küçük tutar', Kb::hesapla($kbQ(['miktar' => '1', 'kur' => '2,5']))['bsmv'], 0.01);
// Koddaki yedek hesap parametreyle: binde 10
$near('kb kod() binde 10', Kb::kod($kbQ(['miktar' => '100', 'kur' => '40']), ['kambiyo_bsmv_binde' => 10.0])['bsmv'], 40);
// Hatalar ve alanları (sorgu: JS kapalı yol)
$kbS = static fn (array $q): array => Kb::sorgu($q + ['kip' => 'miktar']);
$eq('kb hata: kur boş', [$kbS(['miktar' => '10', 'kur' => ''])['hata'], $kbS(['miktar' => '10', 'kur' => ''])['hataAlan']], ['Bankanın döviz satış kurunu girin (ör. 42,5000); 0\'dan büyük olmalı.', 'kur']);
$eq('kb hata: miktar sıfır', [$kbS(['miktar' => '0', 'kur' => '40'])['hata'], $kbS(['miktar' => '0', 'kur' => '40'])['hataAlan']], ['Döviz miktarını girin; 0\'dan büyük olmalı.', 'miktar']);
$eq('kb hata: miktar sayı değil', $kbS(['miktar' => 'abc', 'kur' => '40'])['hataAlan'], 'miktar');
$eq('kb hata: bütçe negatif', $kbS(['kip' => 'butce', 'butce' => '-5', 'kur' => '40'])['hataAlan'], 'butce');
$eq('kb hata: miktar çok büyük', $kbS(['miktar' => '2.000.000.000.000', 'kur' => '40'])['hataAlan'], 'miktar');
$eq('kb hata: kur çok büyük', $kbS(['miktar' => '1', 'kur' => '1000001'])['hataAlan'], 'kur');
$eq('kb girdisiz açılış', [$kbS([])['sonuc'], $kbS([])['hata']], [null, null]);
$eq('kb gönderilmiş boş miktar', Kb::sorgu(['miktar' => ''])['hata'], 'Döviz miktarını girin; 0\'dan büyük olmalı.');
$eq('kb bütçe kipinde miktar yok sayılır', $kbS(['kip' => 'butce', 'butce' => '1.000', 'miktar' => 'x', 'kur' => '40'])['hata'], null);
// Notlar
$eq('kb not: bozdurma', count(Kb::sorgu(['miktar' => '10', 'kur' => '40', 'yon' => 'bozdurma'])['notlar']), 1);
$eq('kb not: ters + kuruş farkı', count(Kb::sorgu(['kip' => 'butce', 'butce' => '1.004,50', 'kur' => '40'])['notlar']), 2);
$eq('kb seçim dışı değerler varsayılana döner', Kb::girdi(['kip' => 'x', 'yon' => 'y', 'alici' => 'z', 'miktar' => '1', 'kur' => '1']),
    ['kip' => 'miktar', 'yon' => 'alis', 'sifir_oran' => 'hayir', 'miktar' => 1.0, 'butce' => 0.0, 'kur' => 1.0]);
