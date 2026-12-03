<?php
declare(strict_types=1);

/** SGK teşvik testleri — dev/test-araclar.php tarafından yüklenir ($eq, $err). */

use App\Tools\Sgktesvik\Calculator as Tesvik;

// İçerikteki örnek: 10 kişi, asgari ücret, 30 gün, 5 puan, 1.269,90 TL destek (2026)
$r = Tesvik::hesapla(10, 33030, 30, 5, 1269.90, 33030, 9, 20.75, 2);
$eq('sgktesvik örnek kişi', [$r['pek'], $r['isverenSgk'], $r['issizlik'], $r['maliyet'], $r['hazine'], $r['destek'], $r['sonra']], [33030.0, 6853.73, 660.6, 7514.33, 1651.5, 1269.9, 4592.93]);
$eq('sgktesvik örnek toplam', [$r['toplamMaliyet'], $r['toplamHazine'], $r['toplamDestek'], $r['toplamTesvik'], $r['toplamSonra']], [75143.3, 16515.0, 12699.0, 29214.0, 45929.3]);
$eq('sgktesvik 2 puan', Tesvik::hesapla(1, 33030, 30, 2, 0, 33030, 9, 20.75, 2)['hazine'], 660.6);
$eq('sgktesvik 2 puan örnek toplam', Tesvik::hesapla(10, 33030, 30, 2, 1269.90, 33030, 9, 20.75, 2)['toplamTesvik'], 19305.0);
// Kenar: tavan üstü ücret tavana çekilir; taban altı ücret tabana çekilir
$eq('sgktesvik tavan', Tesvik::hesapla(1, 500000, 30, 5, 0, 33030, 9, 20.75, 2)['pek'], 297270.0);
$r = Tesvik::hesapla(1, 10000, 15, 5, 1000, 33030, 9, 20.75, 2);
$eq('sgktesvik 15 gün', [$r['pek'], $r['hazine'], $r['destek']], [16515.0, 825.75, 500.0]);
// Hatalar
$eq('sgktesvik gün 31', $err(fn () => Tesvik::hesapla(1, 33030, 31, 5, 0, 33030, 9, 20.75, 2)), 'Prim gün sayısı 1 ile 30 arasında olmalıdır.');
$eq('sgktesvik puan', $err(fn () => Tesvik::hesapla(1, 33030, 30, 25, 0, 33030, 9, 20.75, 2)), 'Teşvik puanı 0 ile işveren SGK oranı arasında olmalıdır.');
$eq('sgktesvik kişi', $err(fn () => Tesvik::hesapla(0, 33030, 30, 5, 0, 33030, 9, 20.75, 2)), 'Çalışan sayısı 1 ile 100.000 arasında olmalıdır.');
// İçerikteki 2026 örneği: imalat dışı 2 puan / imalat 5 puan, 10 kişi, asgari ücret, 1.269,90 TL destek
$eq('sgktesvik içerik imalat dışı', Tesvik::hesapla(10, 33030, 30, 2, 1269.90, 33030, 9, 21.75, 2)['toplamTesvik'], 19305.0);
$eq('sgktesvik içerik imalat', Tesvik::hesapla(10, 33030, 30, 5, 1269.90, 33030, 9, 21.75, 2)['toplamTesvik'], 29214.0);
// Form girdisi (JS kapalı GET): puan boşsa sektör puanı (7566 s.K., SGK 2026/1)
$tq = ['kisi' => '10', 'brut' => '33.030,00', 'gun' => '30', 'sektor' => 'diger', 'puan' => '', 'destek' => '1', 'dtutar' => '1.269,90'];
$eq('sgktesvik form imalat dışı', Tesvik::formdan($tq, 5, 2), ['kisi' => 10, 'brut' => 33030.0, 'gun' => 30, 'sektor' => 'diger', 'puan' => 2.0, 'destek' => 1269.9]);
$eq('sgktesvik form imalat', Tesvik::formdan(['sektor' => 'imalat'] + $tq, 5, 2)['puan'], 5.0);
$eq('sgktesvik form elle puan', Tesvik::formdan(['puan' => '4'] + $tq, 5, 2)['puan'], 4.0);
$eq('sgktesvik form destek kapalı', Tesvik::formdan(['destek' => ''] + $tq, 5, 2)['destek'], 0.0);
// Form hataları: geçersiz değer sessizce varsayılana dönmez
$eq('sgktesvik form sektör', $err(fn () => Tesvik::formdan(['sektor' => 'x'] + $tq, 5, 2)), 'Sektörü seçin (imalat veya diğer).');
$eq('sgktesvik form kişi', $err(fn () => Tesvik::formdan(['kisi' => '1,5'] + $tq, 5, 2)), 'Çalışan sayısını ve prim gününü tam sayı olarak girin.');
$eq('sgktesvik form boş brüt', $err(fn () => Tesvik::formdan(['brut' => ''] + $tq, 5, 2)), 'Kişi başı aylık brüt ücreti girin (0\'dan büyük olmalı).');
$eq('sgktesvik form boş destek', $err(fn () => Tesvik::formdan(['dtutar' => ''] + $tq, 5, 2)), 'Asgari ücret desteği seçiliyken destek tutarını girin.');
$eq('sgktesvik form biçim', $err(fn () => Tesvik::formdan(['puan' => '2a'] + $tq, 5, 2)), 'Tutar ve oranları yalnızca rakam ve ondalık için virgülle girin (ör. 33.030,00).');
// dtutar hiç gönderilmemişse (elle yazılmış bağlantı) varsayılan destek tutarı kullanılır; boş gönderilmişse hata
$tq2 = $tq;
unset($tq2['dtutar']);
$eq('sgktesvik form dtutar yok', Tesvik::formdan($tq2, 5, 2, 1269.90)['destek'], 1269.9);

// Faz 2.6: asgari ücret desteğinin geçerlilik süresi (7573 s.K., SGK 2026/8 — yalnız Ocak–Aralık 2026).
// Hesap tarihi Tax::date() (seçili dönem); bitiş günü dahil geçerli.
$eq('sgktesvik destek bitiş parametresi', App\Core\Tax::get('sgktesvik_destek_bitis'), '2026-12-31');
$bitti = static function (string $tarih): bool {
    App\Core\Tax::setDate(new DateTimeImmutable($tarih));
    $r = Tesvik::destekSonaErdi(App\Core\Tax::date(), App\Core\Tax::get('sgktesvik_destek_bitis'));
    App\Core\Tax::setDate(null);
    return $r;
};
$eq('sgktesvik destek bitiş öncesi/günü/sonrası', [$bitti('2026-01-01'), $bitti('2026-12-31'), $bitti('2027-01-01')], [false, false, true]);
$eq('sgktesvik destek bitiş boş/biçimsiz: sınır yok', [Tesvik::destekSonaErdi($d('2030-01-01'), ''), Tesvik::destekSonaErdi($d('2030-01-01'), '31.12.2026')], [false, false]);
// Süre dolunca tool.php destek tutarını 0 verir: 10 kişi asgari ücret imalat dışı → yalnız hazine indirimi
$eq('sgktesvik destek sona erdi toplam', Tesvik::hesapla(10, 33030, 30, 2, 0.0, 33030, 9, 21.75, 2)['toplamTesvik'], 6606.0);
// Hazine puanları ortak parametreden (Tax::get): 2026 imalat 5, imalat dışı 2
$eq('sgktesvik ortak puan parametreleri', [App\Core\Tax::float('sgk_tesvik_imalat'), App\Core\Tax::float('sgk_tesvik_diger')], [5.0, 2.0]);
// İçerik: beta cümlesi kaldırıldı, 2026 sınırı notu var, durum live
$sm = require dirname(__DIR__, 2) . '/app/tools/sgktesvik/meta.php';
$eq('sgktesvik meta', [$sm['status'], str_contains($sm['content'], 'beta durumundadır'), str_contains($sm['content'], '2027 için uzatma kararı yayımlanmadıkça imalatta da 2 puan uygulanır ve destek yoktur')], ['live', false, true]);
