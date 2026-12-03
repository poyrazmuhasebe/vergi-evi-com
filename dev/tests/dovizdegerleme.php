<?php
declare(strict_types=1);

/** Döviz değerleme testleri — dev/test-araclar.php tarafından yüklenir ($eq, $near, $err). */

use App\Tools\Dovizdegerleme\Calculator as Dd;

// İçerikteki örnek (31.12.2025 kurları: USD 42,8623, EUR 50,4532); ilk satır kayıt kuruyla, diğerleri kayıtlı TL ile
$r = Dd::sorgu([
    'kayit_turu' => 'tl', 'degerleme' => '2025-12-31',
    'tur' => ['banka', 'alacak', 'borc', 'kredi', 'banka'], 'doviz' => ['USD', 'EUR', 'USD', 'EUR', 'USD'],
    'tutar' => ['20.000', '15.000', '30.000', '40.000', ''], 'kayit' => ['830.000,00', '735.000', '1.290.000', '1.880.000', ''],
    'kur' => ['42,8623', '50,4532', '42,8623', '50,4532', ''],
], '2026-12-31');
$s = $r['sonuc'];
$near('döviz örnek yeni', array_column($s['rows'], 'yeni'), [857246, 756798, 1285869, 2018128]);
$near('döviz örnek fark', array_column($s['rows'], 'fark'), [27246, 21798, -4131, 138128]);
$eq('döviz örnek yön', array_column($s['rows'], 'sonuc'), ['gelir', 'gelir', 'gelir', 'gider']);
$near('döviz örnek toplam', [$s['gelir'], $s['gider'], $s['net']], [53175, 138128, -84953]);
$near('döviz varlık/kaynak ayrı', [$s['varlikEski'], $s['varlikYeni'], $s['kaynakEski'], $s['kaynakYeni']], [1565000, 1614044, 3170000, 3303997]);
$eq('döviz örnek kayıtlar', $s['kayitlar'], [
    ['102 Bankalar', '646 Kambiyo Kârları', 27246.0], ['120 Alıcılar', '646 Kambiyo Kârları', 21798.0],
    ['320 Satıcılar', '646 Kambiyo Kârları', 4131.0], ['656 Kambiyo Zararları', '300 Banka Kredileri', 138128.0],
]);

// Kenar: kayıt kuru girişi ve aynı hesap çiftinin toplanması; kasada kur düşüşü → 656
$k = Dd::hesapla([
    ['tur' => 'banka', 'doviz' => 'USD', 'tutar' => 20000.0, 'kayit' => 41.5, 'kur' => 42.8623],
    ['tur' => 'banka', 'doviz' => 'EUR', 'tutar' => 1000.0, 'kayit' => 49.0, 'kur' => 50.4532],
    ['tur' => 'kasa', 'doviz' => 'USD', 'tutar' => 500.0, 'kayit' => 43.10, 'kur' => 42.8323],
], true);
$near('döviz kayıt kuru', [$k['rows'][0]['eski'], $k['rows'][0]['fark'], $k['rows'][2]['fark']], [830000, 27246, -133.85]);
$eq('döviz kayıt toplama', $k['kayitlar'], [['102 Bankalar', '646 Kambiyo Kârları', 28699.2], ['656 Kambiyo Zararları', '100 Kasa', 133.85]]);
// Kenar: fark sıfır → kayıt yok
$z = Dd::hesapla([['tur' => 'alacak', 'doviz' => 'GBP', 'tutar' => 100.0, 'kayit' => 5781.59, 'kur' => 57.8159]], false);
$eq('döviz fark yok', [$z['rows'][0]['sonuc'], $z['kayitlar'], $z['net']], ['yok', [], 0.0]);

// Hatalar
$eq('döviz hata kur', Dd::sorgu(['tutar' => ['', '100'], 'kayit' => ['', '4000'], 'kur' => ['', ''], 'tur' => ['banka', 'banka'], 'doviz' => ['USD', 'USD']], '2026-12-31')['hata'], '2. satırın değerleme kurunu girin (0\'dan büyük, ör. 42,8623).');
$eq('döviz hata boş gönderim', Dd::sorgu(['tutar' => ['']], '2026-12-31')['hata'], 'En az bir dövizli hesabın tutarını, kayıtlı değerini ve değerleme kurunu girin.');
$eq('döviz hata tür', $err(fn () => Dd::hesapla([['tur' => 'x', 'doviz' => 'USD', 'tutar' => 1.0, 'kayit' => 1.0, 'kur' => 1.0]], false)), '1. satırın hesap türünü seçin.');
$eq('döviz varsayılan tarih', Dd::sorgu([], '2026-12-31')['in']['degerleme'], '2026-12-31');
