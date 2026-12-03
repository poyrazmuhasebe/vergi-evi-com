<?php
declare(strict_types=1);

/** İhbar tazminatı testleri — dev/test-araclar.php tarafından yüklenir ($eq, $err, $d). */

use App\Tools\Ihbar\Calculator as Ihbar;

// İçerikteki örnek: 01.02.2024 → 31.10.2026, 40.000 + 2.000 TL, kümülatif 340.000 TL
$r = Ihbar::hesapla($d('2024-02-01'), $d('2026-10-31'), 40000, 2000, 340000);
$eq('ihbar örnek süre', [$r['sure']['yil'], $r['sure']['ay'], $r['sure']['gun']], [2, 9, 0]);
$eq('ihbar örnek', [$r['hafta'], $r['gun'], $r['gunluk'], $r['brut'], $r['gv'], $r['damga'], $r['net']], [6, 42, 1400.0, 58800.0, 11760.0, 446.29, 46593.71]);

// Süre: giriş ve çıkış günü dahil, ay sonu kırpma
$eq('ihbar süre 1 yıl tam', array_slice(Ihbar::sure($d('2025-01-01'), $d('2025-12-31')), 0, 3), ['yil' => 1, 'ay' => 0, 'gun' => 0]);
$eq('ihbar süre aynı gün', array_slice(Ihbar::sure($d('2026-03-10'), $d('2026-03-10')), 0, 4), ['yil' => 0, 'ay' => 0, 'gun' => 1, 'aylar' => 0]);
// 31.01 + 1 ay = 28.02 (kırpma): 31.01–26.02 dahil 27 gün, 31.01–27.02 dahil 1 ay
$eq('ihbar süre 31 ocak', array_slice(Ihbar::sure($d('2026-01-31'), $d('2026-02-26')), 0, 3), ['yil' => 0, 'ay' => 0, 'gun' => 27]);
$eq('ihbar süre 31 ocak ay', array_slice(Ihbar::sure($d('2026-01-31'), $d('2026-02-27')), 0, 3), ['yil' => 0, 'ay' => 1, 'gun' => 0]);

// Hafta sınırları
$h = static fn (string $g, string $c): int => Ihbar::hafta(Ihbar::sure($d($g), $d($c)));
$eq('ihbar sınırlar', [
    $h('2026-01-01', '2026-06-29'), // 5 ay 29 gün
    $h('2026-01-01', '2026-06-30'), // tam 6 ay
    $h('2025-01-01', '2026-06-29'), // 1 yıl 5 ay 29 gün
    $h('2025-01-01', '2026-06-30'), // tam 1,5 yıl
    $h('2023-01-01', '2025-12-31'), // tam 3 yıl
    $h('2023-01-01', '2026-01-01'), // 3 yıl 1 gün
], [2, 4, 4, 6, 6, 8]);

// Sözleşmeyle artırılmış süre; yasal sürenin altı dikkate alınmaz
$eq('ihbar sözleşme 10 hafta', Ihbar::hesapla($d('2024-02-01'), $d('2026-10-31'), 40000, 2000, 0, 10)['gun'], 70);
$eq('ihbar sözleşme kısa', Ihbar::hesapla($d('2024-02-01'), $d('2026-10-31'), 40000, 2000, 0, 2)['hafta'], 6);

// Dilim geçişi: kümülatif 380.000 + 58.800 → 20.000 × %20 + 38.800 × %27
$eq('ihbar dilim geçişi', Ihbar::hesapla($d('2024-02-01'), $d('2026-10-31'), 40000, 2000, 380000)['gv'], 14476.0);
// Kümülatif yoksa ilk dilim
$eq('ihbar kümülatif 0', Ihbar::hesapla($d('2024-02-01'), $d('2026-10-31'), 40000, 2000)['gv'], 8820.0);

// Hatalar
$eq('ihbar tarih sırası', $err(fn () => Ihbar::hesapla($d('2026-02-01'), $d('2026-01-01'), 40000)), 'Çıkış tarihi giriş tarihinden önce olamaz.');
$eq('ihbar ücret 0', $err(fn () => Ihbar::hesapla($d('2025-01-01'), $d('2026-01-01'), 0)), 'Aylık brüt ücreti girin (0\'dan büyük olmalı).');
$eq('ihbar hafta 53', $err(fn () => Ihbar::hesapla($d('2025-01-01'), $d('2026-01-01'), 1000, 0, 0, 53)), 'Bildirim süresi 1 ile 52 hafta arasında olmalıdır.');

// Düzeltme turu 1: bildirim süresi sınırları 4857/17 metnine göre (6 aydan az / 6 ay–1,5 yıl / 1,5–3 yıl / 3 yıldan fazla).
$eq('ihbar sınır tam 3 yıl ve 1 gün fazlası', [$h('2023-03-01', '2026-02-28'), $h('2023-03-01', '2026-03-01')], [6, 8]);
$eq('ihbar sınır tam 6 ay', [$h('2026-01-15', '2026-07-13'), $h('2026-01-15', '2026-07-14')], [2, 4]);

// Faz 2.6: dört sınır tek kontrolde — tam 6 ay = 4, tam 1,5 yıl = 6 (araç kabulü; 4 de savunulabilir), tam 3 yıl = 6, 3 yıl + 1 gün = 8
$eq('ihbar sınırlar 6 ay / 1,5 yıl / 3 yıl / 3 yıl+1 gün', [
    $h('2026-01-01', '2026-06-30'),
    $h('2025-01-01', '2026-06-30'),
    $h('2023-01-01', '2025-12-31'),
    $h('2023-01-01', '2026-01-01'),
], [4, 6, 6, 8]);
$eq('ihbar 1,5 yıl süre', array_slice(Ihbar::sure($d('2025-01-01'), $d('2026-06-30')), 0, 4), ['yil' => 1, 'ay' => 6, 'gun' => 0, 'aylar' => 18]);
$im = require dirname(__DIR__, 2) . '/app/tools/ihbar/meta.php';
$ihbarUyari = 'Kanun metni 1,5 yıl sınırında hem 4 hem 6 haftalık okumaya elverişlidir; araç';
$eq('ihbar meta', [$im['status'], str_contains($im['content'], $ihbarUyari), str_contains(implode(' ', array_column($im['faq'], 'a')), 'araç 6 hafta uygular, 4 hafta da savunulabilir'), str_contains($im['content'], 'deneme süresinde ihbar tazminatı doğmaz')], ['live', true, true, true]);
