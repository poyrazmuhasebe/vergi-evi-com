<?php
declare(strict_types=1);

/**
 * Saatlik ve Günlük Ücret Hesaplama (app/tools/saatlikucret). Örnekler: docs/arastirma/yeni-araclar/saatlik-ucret-hesaplama.md §4
 * (4857 md. 49, 63; Yargıtay 9. HD: aylık ücret / 225). Bordro parametreleri 2026 dönemine sabitlenir.
 */

use App\Tools\Maas\Bordro;
use App\Tools\Saatlikucret\Calculator as Su;

App\Core\Tax::setPeriod('2026');
$suP = Bordro::params();
$su = static fn (string $y, string $t, float $tu, float $h = 45.0, float $as = 225.0): array => Su::hesapla($y, $t, $tu, $h, $suP, $as);

$eq('saatlikucret: 2026 parametreleri', [$suP['asgari'], Su::aylikSaat('225'), Su::aylikSaat('x')], [33030.0, 225.0, 225.0]);
// Örnek 1: asgari ücret 33.030 → günlük 1.101,00, saatlik 146,80; net 28.075,50 → 124,78
$r = $su('aylik', 'brut', 33030.0);
$eq('saatlikucret ö1: asgari ücret', [$r['gunluk'], $r['saatlik'], $r['ocakNetSaatlik'], $r['aylikBolen'], $r['gunlukSaat']], [1101.0, 146.8, 124.78, 225.0, 7.5]);
$r = $su('aylik', 'net', 28075.5);
$eq('saatlikucret ö1: net asgari ücret', [$r['saatlik'], $r['brutSaatlik']], [124.78, 146.8]);
// Örnek 2: brüt 45.000 → 1.500 / 200 / 10.500; Ocak neti 36.632,98 → net saatlik 162,81
$r = $su('aylik', 'brut', 45000.0);
$eq('saatlikucret ö2: brüt 45.000', [$r['gunluk'], $r['saatlik'], $r['haftalik'], $r['ocakSatir']['net'], $r['ocakNetSaatlik']], [1500.0, 200.0, 10500.0, 36632.98, 162.81]);
// Örnek 3: yer altı 37,5 saat, brüt 60.000 → bölen 187,5, saatlik 320, günlük 2.000
$r = $su('aylik', 'brut', 60000.0, 37.5);
$eq('saatlikucret ö3: yer altı', [$r['aylikBolen'], $r['saatlik'], $r['gunluk']], [187.5, 320.0, 2000.0]);
// Örnek 4: saatlik 250 → aylık 56.250
$r = $su('saatlik', 'brut', 250.0);
$eq('saatlikucret ö4: ters yön', [$r['aylik'], $r['saatlik'], $r['gunluk'], $r['ocakNetSaatlik']], [56250.0, 250.0, 1875.0, 0.0]);
// Kenar: kısmi süreli 30 saat (bölen 150), asgari altı uyarısı; parametre 240 (sözleşme)
$r = $su('aylik', 'brut', 20000.0, 30.0);
$eq('saatlikucret: kısmi süreli', [$r['aylikBolen'], $r['saatlik'], $r['tabanAlti']], [150.0, 133.33, true]);
$eq('saatlikucret: parametre 240', $su('aylik', 'brut', 48000.0, 45.0, 240.0)['saatlik'], 200.0);
$eq('saatlikucret: 45 saat tam sınır', $su('aylik', 'brut', 45000.0, 45.0)['hafta'], 45.0);
// Form yolu ve hatalar
$suQ = static fn (array $q): array => Su::sorgu($q, $suP, 225.0);
$s = $suQ(['tutar' => '45.000', 'yon' => 'aylik', 'tur' => 'brut']);
$eq('saatlikucret: form (haftalık varsayılan 45)', [$s['hata'], $s['in']['hafta'], $s['sonuc']['saatlik']], [null, '45', 200.0]);
$eq('saatlikucret: boş form', $suQ([])['dolu'], false);
$s = $suQ(['tutar' => '45.000', 'hafta' => '50']);
$eq('saatlikucret: 45 saat üstü', [$s['hata'], $s['hataAlan']], ['Haftalık çalışma süresi 0\'dan büyük ve en fazla 45 saat olmalıdır (45 saati aşan süre fazla çalışmadır).', ['hafta']]);
$s = $suQ(['tutar' => 'abc']);
$eq('saatlikucret: sayı olmayan tutar', [$s['hata'], $s['hataAlan']], ['Ücreti girin (0\'dan büyük, en fazla 100.000.000 TL; ondalık için virgül).', ['tutar']]);
$eq('saatlikucret: 0 tutar', $err(fn () => $su('aylik', 'brut', 0.0)), 'Ücreti girin (0\'dan büyük, en fazla 100.000.000 TL; ondalık için virgül).');
$eq('saatlikucret: sınır üstü', $err(fn () => $su('aylik', 'brut', 1e8 + 1)), 'Ücreti girin (0\'dan büyük, en fazla 100.000.000 TL; ondalık için virgül).');
App\Core\Tax::setPeriod(null);
