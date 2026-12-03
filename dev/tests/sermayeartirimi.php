<?php
declare(strict_types=1);

/**
 * Sermaye Artırımı Masrafı (app/tools/sermayeartirimi): mevzuat dosyasındaki çözülmüş örnekler
 * (docs/arastirma/yeni-araclar/sermaye-artirimi-hesaplama.md §4), kenar durumlar ve hatalar. dev/test-araclar.php yükler.
 */

use App\Tools\Sermayeartirimi\Calculator as Sa;

$eq('sermayeartirimi parametreleri (2026)', Sa::params(), ['rekabet_payi_onbinde' => 4.0, 'sermaye_anonim_on_odeme_orani' => 25.0,
    'asgari_sermaye_limited' => 50000.0, 'asgari_sermaye_anonim' => 250000.0, 'asgari_sermaye_anonim_kayitli' => 500000.0]);
$saQ = static fn (array $q): array => Sa::girdi($q + ['sirket' => 'limited', 'artirim' => 'nakdi']);

// Örnek 1: limited 10.000 → 50.000
$r = Sa::hesapla($saQ(['mevcut' => '10.000', 'yeni' => '50.000']));
$near('sermaye örnek 1', [$r['artis'], $r['rekabet_payi'], $r['on_odeme'], $r['toplam_masraf'], $r['asgari_alti']], [40000, 16, 0, 16, 0]);
// Örnek 2: 50.000 → 250.000
$near('sermaye örnek 2', Sa::hesapla($saQ(['mevcut' => '50.000', 'yeni' => '250.000']))['rekabet_payi'], 80);
// Örnek 3: AŞ 250.000 → 1.000.000
$r = Sa::hesapla($saQ(['sirket' => 'anonim', 'mevcut' => '250.000', 'yeni' => '1.000.000']));
$near('sermaye örnek 3', [$r['artis'], $r['rekabet_payi'], $r['on_odeme']], [750000, 300, 187500]);
// Örnek 5: iç kaynak 100.000 → 600.000, ücretlerle
$s = Sa::sorgu(['sirket' => 'limited', 'artirim' => 'ic', 'mevcut' => '100.000', 'yeni' => '600.000', 'oda' => '1.500', 'ilan' => '750,50', 'noter' => '1.200']);
$near('sermaye örnek 5', [$s['sonuc']['rekabet_payi'], $s['sonuc']['nakdi_kisim'], $s['sonuc']['ic_kaynak_kisim'], $s['sonuc']['ucretler'], $s['sonuc']['toplam_masraf']],
    [200, 0, 500000, 3450.5, 3650.5]);
$eq('sermaye örnek 5 iç kaynak notu', str_starts_with($s['notlar'][1], 'İç kaynaklardan'), true);
// Karma AŞ
$r = Sa::hesapla($saQ(['sirket' => 'anonim', 'artirim' => 'karma', 'mevcut' => '250.000', 'yeni' => '1.000.000', 'nakdi' => '300.000']));
$near('sermaye karma AŞ', [$r['nakdi_kisim'], $r['ic_kaynak_kisim'], $r['on_odeme']], [300000, 450000, 75000]);
// Asgari altı uyarısı
$s = Sa::sorgu(['sirket' => 'limited', 'mevcut' => '10.000', 'yeni' => '30.000']);
$eq('sermaye asgari altı', [$s['sonuc']['asgari_alti'], str_contains($s['notlar'][0], '50.000,00 TL')], [1.0, true]);
$s = Sa::sorgu(['sirket' => 'anonim', 'mevcut' => '50.000', 'yeni' => '200.000']);
$eq('sermaye AŞ asgari altı', [$s['sonuc']['asgari_alti'], $s['sonuc']['asgari_sermaye']], [1.0, 250000.0]);
// Denetim m7: kayıtlı sermayeli AŞ başlangıç sermayesi 500.000; ön ödeme %25
$s = Sa::sorgu(['sirket' => 'anonim_kayitli', 'mevcut' => '250.000', 'yeni' => '400.000']);
$eq('sermaye kayıtlı AŞ (m7)', [$s['sonuc']['asgari_sermaye'], $s['sonuc']['asgari_alti'], $s['sonuc']['on_odeme'], str_contains($s['notlar'][0], 'kayıtlı sermaye sistemindeki')],
    [500000.0, 1.0, 37500.0, true]);
// Kuruş: 12.345,67 artış → 4,94
$near('sermaye kuruş', Sa::hesapla($saQ(['mevcut' => '50.000', 'yeni' => '62.345,67']))['rekabet_payi'], 4.94);
// Hatalar
$eq('sermaye örnek 4 hata', [Sa::sorgu(['mevcut' => '50.000', 'yeni' => '40.000'])['hata'], Sa::sorgu(['mevcut' => '50.000', 'yeni' => '40.000'])['hataAlan']],
    ['Yeni sermaye mevcut sermayeden büyük olmalı.', 'yeni']);
$eq('sermaye hata: mevcut boş', Sa::sorgu(['mevcut' => '', 'yeni' => '50.000'])['hataAlan'], 'mevcut');
$eq('sermaye hata: karma', Sa::sorgu(['artirim' => 'karma', 'mevcut' => '50.000', 'yeni' => '60.000', 'nakdi' => '10.000'])['hata'],
    'Karma artırımda nakdi kısım 0\'dan büyük ve artış tutarından küçük olmalı.');
$eq('sermaye hata: ilan negatif', Sa::sorgu(['mevcut' => '50.000', 'yeni' => '60.000', 'ilan' => '-1'])['hataAlan'], 'oda');
$eq('sermaye girdisiz açılış', [Sa::sorgu([])['sonuc'], Sa::sorgu([])['hata']], [null, null]);
