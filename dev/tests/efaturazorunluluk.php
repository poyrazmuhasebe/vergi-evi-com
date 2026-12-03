<?php
declare(strict_types=1);

/** e-Fatura / e-Arşiv zorunluluk kontrolü testleri — dev/test-araclar.php tarafından yüklenir ($eq, $err kullanılır). */

use App\Tools\Efaturazorunluluk\Calculator as Efz;

$efzP = Efz::DEFAULT_PARAMS;
$efzBugun = '2026-11-22';
// Girdi kurucu: hasılat ['2024' => …] biçiminde, faaliyetler anahtar listesi.
$efzIn = static fn (string $defter, array $h, array $f = [], ?string $bas = null, array $i = []): array => [
    'defter' => $defter,
    'f' => array_fill_keys($f, true),
    'hasilat' => $h,
    'internet' => $i,
    'baslama' => $bas,
];
$efz = static fn (array $in, string $bugun = '2026-11-22') => Efz::kontrol($in, $efzP, $bugun);
$efzBy = static function (array $s): array {
    $o = [];
    foreach ($s['belgeler'] as $b) {
        $o[$b['kod']] = $b;
    }
    return $o;
};
$efzOzet = static fn (array $b): array => [$b['durum'], $b['tarih'], $b['gecikme']];

// 1) İçerikteki örnek: işletme, 2025 hasılatı 3.250.000 → e-Fatura 01.07.2026 (geçmiş, gecikme uyarısı), e-Arşiv aynı tarih
$r = $efzBy($efz($efzIn('isletme', [2024 => 1000000.0, 2025 => 3250000.0])));
$eq('efz örnek e-Fatura', $efzOzet($r['efatura']), ['zorunlu', '2026-07-01', true]);
$eq('efz örnek e-Fatura metni', $r['efatura']['gerekceler'][0], '01.07.2026 tarihinden itibaren: 2025 brüt satış hasılatı 3.250.000 TL; genel eşik (3.000.000 TL) ve üzerinde (509 IV.1.4/a-1, IV.1.5/a)');
$eq('efz örnek e-Arşiv', [$r['earsiv']['tarih'], $r['earsiv']['dayanak']], ['2026-07-01', '509 IV.2.4.1']);
$eq('efz örnek kâğıt', [$r['kagit']['durum'], $r['kagit']['tarih']], ['yok', '2026-07-01']);
$eq('efz örnek e-SMM yok', $r['esmm']['durum'], 'degil');

// 2) Eşik sınırı: tam 3.000.000 zorunlu, 2.999.999 değil
$eq('efz tam 3M', $efzBy($efz($efzIn('bilanco', [2024 => 0.0, 2025 => 3000000.0])))['efatura']['tarih'], '2026-07-01');
$r = $efzBy($efz($efzIn('bilanco', [2024 => 2999999.0, 2025 => 2999999.0])));
$eq('efz 2.999.999 değil', $r['efatura']['durum'], 'degil');
// Bilanço: e-Arşiv 01.01.2026'dan beri tümü, kâğıt düzenlenemez
$eq('efz bilanço e-Arşiv', $efzOzet($r['earsiv']), ['zorunlu', '2026-01-01', true]);
$eq('efz bilanço kâğıt', [$r['kagit']['durum'], $r['kagit']['etiket']], ['yok', 'Düzenlenemez']);

// 3) Yıl geçişleri: 2021'de 3,5M (4M eşiğin altında) → zorunlu değil; 2022'de 3,5M → 01.07.2023
$eq('efz 2021 4M eşiği', $efzBy($efz($efzIn('bilanco', [2021 => 3500000.0, 2024 => 0.0, 2025 => 0.0])))['efatura']['durum'], 'degil');
$eq('efz 2021 tam 4M', $efzBy($efz($efzIn('bilanco', [2021 => 4000000.0, 2024 => 0.0, 2025 => 0.0])))['efatura']['tarih'], '2022-07-01');
$eq('efz 2022 3M eşiği', $efzBy($efz($efzIn('bilanco', [2021 => 3500000.0, 2022 => 3500000.0, 2024 => 0.0, 2025 => 0.0])))['efatura']['tarih'], '2023-07-01');
// 2018 ve 2019 hasılatı 1.7.2020'ye, 2020 genel eşik 1.7.2021'e bağlanır
$eq('efz 2019 5M', $efzBy($efz($efzIn('bilanco', [2019 => 5000000.0, 2024 => 0.0, 2025 => 0.0])))['efatura']['tarih'], '2020-07-01');
$eq('efz 2020 5M', $efzBy($efz($efzIn('bilanco', [2020 => 5000000.0, 2024 => 0.0, 2025 => 0.0])))['efatura']['tarih'], '2021-07-01');

// 4) İşletme defteri: 2026 içinde 3.000 TL'ye kadar kâğıt serbest; 2027'den sonra kâğıt yok
$r = $efzBy($efz($efzIn('isletme', [2024 => 800000.0, 2025 => 900000.0])));
$eq('efz işletme 2026 e-Arşiv', $efzOzet($r['earsiv']), ['zorunlu', '2027-01-01', false]);
$eq('efz işletme 2026 kâğıt', [$r['kagit']['durum'], $r['kagit']['tarihMetni']], ['sinirli', '31.12.2026 tarihine kadar']);
$eq('efz işletme 2026 açıklama', $r['kagit']['aciklama'], 'Vergiler dahil 3.000 TL\'ye kadar olan faturalar 31.12.2026 tarihine kadar kâğıt düzenlenebilir; 3.000 TL\'yi aşanlar e-Arşiv olmalıdır. 01.01.2027 tarihinden itibaren kâğıt fatura kalkar.');
$r = $efzBy(Efz::kontrol($efzIn('basit', [2025 => 300000.0, 2026 => 350000.0]), $efzP, '2027-01-01'));
$eq('efz basit 2027 kâğıt', [$r['kagit']['durum'], $r['earsiv']['tarih'], $r['earsiv']['gecikme']], ['yok', '2027-01-01', false]);
$r = $efzBy(Efz::kontrol($efzIn('basit', [2025 => 300000.0, 2026 => 350000.0]), $efzP, '2027-03-10'));
$eq('efz basit 2027 sonrası gecikme', [$r['kagit']['durum'], $r['earsiv']['gecikme']], ['yok', true]);

// 5) Sektörel 500 bin: internet satışı 2025'te 500.000 → 01.07.2026; 499.999 → değil
$r = $efzBy($efz($efzIn('isletme', [2024 => 100000.0, 2025 => 500000.0], ['internet'])));
$eq('efz internet 500 bin', [$r['efatura']['tarih'], $r['efatura']['dayanak']], ['2026-07-01', '509 IV.1.4/a-4, IV.1.5/c']);
$eq('efz internet e-Arşiv IV.2.4.2', [count($r['earsiv']['gerekceler']), str_contains($r['earsiv']['gerekceler'][1], '(509 IV.2.4.2)')], [3, true]);
$eq('efz internet 499.999', $efzBy($efz($efzIn('isletme', [2024 => 0.0, 2025 => 499999.0], ['internet'])))['efatura']['durum'], 'degil');
// İnternet satış tutarı girilmesi faaliyeti işaretler; eşik toplam hasılata uygulanır
$eq('efz internet tutarı', $efzBy($efz($efzIn('isletme', [2024 => 0.0, 2025 => 600000.0], [], null, [2025 => 50000.0])))['efatura']['tarih'], '2026-07-01');
// Gayrimenkul 2021'de 1M → 01.07.2022; 2025'te 2026 hasılatı ile 01.07.2027
$eq('efz gayrimenkul 2021', $efzBy($efz($efzIn('isletme', [2021 => 1000000.0, 2024 => 0.0, 2025 => 0.0], ['gayrimenkul'])))['efatura']['tarih'], '2022-07-01');
$r = $efzBy($efz($efzIn('isletme', [2024 => 0.0, 2025 => 0.0, 2026 => 700000.0], ['motorlu'])));
$eq('efz motorlu 2026 hasılatı', [$r['efatura']['tarih'], $r['efatura']['gecikme'], $r['earsiv']['tarih']], ['2027-07-01', false, '2027-01-01']);

// 6) Eşiksiz gruplar ve yeni işe başlayanlar
$eq('efz otel yeni', $efzBy($efz($efzIn('bilanco', [2024 => 0.0, 2025 => 0.0], ['otel'], '2026-03-15')))['efatura']['tarih'], '2026-07-01');
$eq('efz otel eski', $efzBy($efz($efzIn('bilanco', [2024 => 0.0, 2025 => 0.0], ['otel'])))['efatura']['tarih'], '2022-07-01');
$r = $efzBy($efz($efzIn('isletme', [2024 => 0.0, 2025 => 0.0], ['araci'], '2026-01-31')));
$eq('efz aracı +3 ay', [$r['efatura']['tarih'], $r['efatura']['tarihMetni'], $r['earsiv']['tarih']], ['2026-04-30', 'en geç 30.04.2026 tarihine kadar', '2026-04-30']);
$eq('efz EPDK yeni', $efzBy($efz($efzIn('bilanco', [2024 => 0.0, 2025 => 0.0], ['epdk'], '2026-10-05')))['efatura']['tarih'], '2027-02-01');
$eq('efz sebze eski', $efzBy($efz($efzIn('isletme', [2024 => 0.0, 2025 => 0.0], ['sebze'])))['efatura']['tarih'], '2020-01-01');
$r = $efzBy($efz($efzIn('isletme', [2024 => 0.0, 2025 => 0.0], ['sgk'], '2026-12-01')));
$eq('efz SGK yeni', [$r['efatura']['tarih'], $r['efatura']['tarihMetni'], $r['efatura']['gecikme']], ['2026-12-01', 'SGK\'ya ilk faturayı düzenlemeden önce (01.12.2026)', false]);
$eq('efz şarj eski', $efzBy($efz($efzIn('bilanco', [2024 => 0.0, 2025 => 0.0], ['sarj'])))['efatura']['tarih'], '2024-01-02');
// En erken tarih seçilir: otel (2022) + hasılat (2026)
$r = $efzBy($efz($efzIn('bilanco', [2024 => 0.0, 2025 => 3100000.0], ['otel'])));
$eq('efz en erken neden', [$r['efatura']['tarih'], count($r['efatura']['gerekceler'])], ['2022-07-01', 2]);

// 7) Serbest meslek e-SMM: Mart 2026 başlangıç → 30.06.2026; eski → 01.06.2020
$r = $efzBy($efz($efzIn('isletme', [2024 => 0.0, 2025 => 0.0], ['serbest'], '2026-03-10')));
$eq('efz e-SMM yeni', [$r['esmm']['durum'], $r['esmm']['tarih'], $r['esmm']['tarihMetni']], ['zorunlu', '2026-06-30', 'en geç 30.06.2026 tarihine kadar']);
$eq('efz e-SMM eski', $efzBy($efz($efzIn('isletme', [2024 => 0.0, 2025 => 0.0], ['serbest'])))['esmm']['tarih'], '2020-06-01');

// 8) Notlar: yıl kapanmadı / yıl hasılatı girilmedi
$eq('efz not girilmedi', $efz($efzIn('isletme', [2024 => 0.0, 2025 => 0.0]))['notlar'], ['2026 hasılatı girilmedi. 2026 hesap dönemi hasılatınız eşiğe ulaşırsa e-Fatura 01.07.2027 tarihinden itibaren zorunlu olur.']);
$eq('efz not kapanmadı', $efz($efzIn('isletme', [2024 => 0.0, 2025 => 0.0, 2026 => 10.0]))['notlar'], ['2026 hesap dönemi henüz kapanmadı; 2026 için sonuç girdiğiniz tutara göredir.']);

// 9) Yardımcılar
$eq('efz tl', [Efz::tl(3000000.0), Efz::tl(1234.5), Efz::tl(0.0)], ['3.000.000', '1.234,50', '0']);
$eq('efz tarih', [Efz::firstOfMonth('2026-11-15', 4), Efz::endOfMonth('2025-11-20', 3), Efz::addMonths('2027-11-30', 3), Efz::addDays('2026-01-01', -1)], ['2027-03-01', '2026-02-28', '2028-02-29', '2025-12-31']);

// 10) Hatalar
$eq('efz hata eksik yıl', $err(fn () => $efz($efzIn('isletme', [2025 => 1.0]))), '2024 ve 2025 yılı brüt satış hasılatını girin (hasılat yoksa 0 yazın).');
$eq('efz hata defter', $err(fn () => $efz($efzIn('xx', [2024 => 0.0, 2025 => 0.0]))), 'Defter türünü seçin (bilanço esası, işletme hesabı esası veya basit usul).');
$eq('efz hata negatif', $err(fn () => $efz($efzIn('isletme', [2024 => -5.0, 2025 => 0.0]))), '2024 yılı için girilen hasılat negatif olamaz.');
$eq('efz hata NaN', $err(fn () => $efz($efzIn('isletme', [2024 => NAN, 2025 => 0.0]))), '2024 brüt satış hasılatını yalnızca rakam ve ondalık için virgülle girin (ör. 3.000.000).');
$eq('efz hata internet büyük', $err(fn () => $efz($efzIn('isletme', [2024 => 0.0, 2025 => 100.0], [], null, [2025 => 200.0]))), '2025 internet satış hasılatı, aynı yılın brüt satış hasılatından büyük olamaz.');
$eq('efz hata tarih', $err(fn () => $efz($efzIn('isletme', [2024 => 0.0, 2025 => 0.0], ['otel'], '2026-02-30'))), 'Faaliyete başlama tarihini takvimden geçerli bir tarih olarak seçin ya da boş bırakın.');
