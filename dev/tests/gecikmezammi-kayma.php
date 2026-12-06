<?php
declare(strict_types=1);

/**
 * Gecikme zammı — vade kaydırması (belediye ön ayarı; isteğe bağlı "kaydir"): son ödeme günü hafta sonu ya da tam gün resmî tatile
 * denk gelirse süre izleyen ilk iş günü biter (213 VUK md. 18/4; 6183 md. 8; belediye alacaklarında 2464 md. 98). Zam kaydırılmış
 * vadenin ertesi gününden işler. Kaydırma kapalıyken (varsayılan) sonuçlar eskisiyle aynı. (dev/test-araclar.php yükler: $eq.)
 */

use App\Tools\Gecikmezammi\Calculator as Gz;

$gkTz = new DateTimeZone('Europe/Istanbul');
$gkT = new DateTimeImmutable('2026-12-02', $gkTz);
$gkR = Gz::rates();
$gkQ = static fn (array $q) => Gz::sorgu($q + ['tutar' => '10.000,00', 'tur' => 'belediye'], $gkT, $gkR);
$gkK = static fn (string $v): array => Gz::vadeKaydir(new DateTimeImmutable($v, $gkTz));

// Kaydırma kapalı (varsayılan): mevcut sonuç, not yok
$gk = $gkQ(['vade' => '2026-01-31', 'odeme' => '2026-04-30']);
$eq('gz kayma kapalı: eski sonuç', [$gk['sonuc']['toplamZam'] ?? null, $gk['kayma'], $gk['in']['kaydir']], [1110.0, null, '']);
$eq('gz kayma: kaydir yalnız "1"', [$gkQ(['vade' => '2026-01-31', 'odeme' => '2026-04-30', 'kaydir' => 'evet'])['sonuc']['toplamZam'] ?? null], [1110.0]);

// 31.01.2026 Cumartesi → 02.02.2026 Pazartesi; zam 03.02.2026'dan: 30.04'e 2 ay 28 gün × %3,7 → %7,4 + 28 × 0,1234 = %10,8552 → 1.085,52
$gk = $gkQ(['vade' => '2026-01-31', 'odeme' => '2026-04-30', 'kaydir' => '1']);
$eq('gz kayma hafta sonu', [$gk['sonuc']['toplamZam'] ?? null, $gk['sonuc']['toplamGun'] ?? null, $gk['sonuc']['rows'][0]['baslangic'] ?? null, $gk['sonuc']['rows'][0]['ay'] ?? null, $gk['sonuc']['rows'][0]['gun'] ?? null],
    [1085.52, 87, '03.02.2026', 2, 28]);
$eq('gz kayma notu', $gk['kayma'], 'Kanuni son gün 31 Ocak 2026 (hafta sonu) olduğundan süre izleyen ilk iş gününe (2 Şubat 2026) uzar (VUK md. 18; 6183 md. 8). Gecikme zammı 3 Şubat 2026 tarihinden itibaren işler.');
// Kaydırılmış son gün ödendiyse zam yok (mevcut hata metni), not yine gösterilir
$gk = $gkQ(['vade' => '2026-01-31', 'odeme' => '2026-02-02', 'kaydir' => '1']);
$eq('gz kayma: ilk iş günü ödemesi vadesinde', [$gk['sonuc'], $gk['hata'], $gk['kayma'] !== null], [null, 'Ödeme tarihi vade tarihinden sonra olmalıdır; vadesinde yapılan ödemeye gecikme zammı uygulanmaz.', true]);
// Emlak vergisi taksitleri: 31.05.2026 Pazar → 01.06.2026; 30.11.2025 Pazar → 01.12.2025; 30.11.2026 Pazartesi kaymaz
$eq('gz kayma emlak taksitleri', [$gkK('2026-05-31')[0]->format('Y-m-d'), $gkK('2025-11-30')[0]->format('Y-m-d'), $gkK('2026-11-30')[0]->format('Y-m-d'), $gkK('2026-11-30')[1]],
    ['2026-06-01', '2025-12-01', '2026-11-30', null]);
// Tam gün resmî tatil (adıyla) ve bayram zinciri: 29.10.2026 Perşembe → 30.10.2026; Kurban Bayramı 27–30.05.2026 → 01.06.2026
$eq('gz kayma resmî tatil', [$gkK('2026-10-29')[0]->format('Y-m-d'), str_contains((string) $gkK('2026-10-29')[1], '(Cumhuriyet Bayramı)'), $gkK('2026-05-27')[0]->format('Y-m-d')], ['2026-10-30', true, '2026-06-01']);
// Arife (yarım gün) süreyi uzatmaz; not uyarır
$eq('gz kayma arife', [$gkK('2026-10-28')[0]->format('Y-m-d'), $gkK('2026-10-28')[1]], ['2026-10-28', 'Son gün Cumhuriyet Bayramı arifesi (yarım gün); yarım gün tatil süreyi uzatmaz, işlemleri öğleden önce tamamlayın.']);
// Bayram tarihi tanımsız yıl: yalnız hafta sonu / sabit tatiller, notta belirtilir
// (2031: Takvim::BAYRAMLAR 2024–2030 tanımlı; 31.05.2031 Cumartesi)
$eq('gz kayma bayramsız yıl', [$gkK('2031-05-31')[0]->format('Y-m-d'), str_ends_with((string) $gkK('2031-05-31')[1], '2031 yılı dinî bayram tarihleri sitede tanımlı olmadığından yalnız hafta sonu ve sabit tatiller dikkate alındı.'),
    $gkK('2031-06-03')[1] !== null], ['2031-06-02', true, true]);
// Kapsam dışı yıl (2000 öncesi / 2100 sonrası): tarih olduğu gibi
$eq('gz kayma yıl sınırı', [$gkK('1999-01-02')[0]->format('Y-m-d'), $gkK('1999-01-02')[1]], ['1999-01-02', null]);
// Tüm türlerde aynı kural (6183 md. 8); köy alacağında (tek sefer) tutar değişmez; mahkeme cezası yarım oranla kaydırılmış vadeden
$eq('gz kayma diğer türler', [$gkQ(['tur' => 'koy', 'vade' => '2026-01-31', 'odeme' => '2026-04-30', 'kaydir' => '1'])['sonuc']['toplamZam'] ?? null,
    $gkQ(['tur' => 'vergi', 'vade' => '2026-01-31', 'odeme' => '2026-04-30', 'kaydir' => '1'])['sonuc']['toplamZam'] ?? null], [1000.0, 1085.52]);
// Geçersiz tarih: kaydırma denenmez, not yok
$eq('gz kayma geçersiz tarih', [$gkQ(['vade' => '2026-02-30', 'odeme' => '2026-04-30', 'kaydir' => '1'])['kayma'], $gkQ(['tutar' => '', 'vade' => '2026-01-31', 'kaydir' => '1'])['kayma']], [null, null]);
// Formül açık / kapalı aynı (kaydırma kodda, formüle kaydırılmış vade gider)
App\Core\Formul\Arac::kodYolunaZorla(true);
$gkKod = $gkQ(['vade' => '2026-01-31', 'odeme' => '2026-04-30', 'kaydir' => '1']);
App\Core\Formul\Arac::kodYolunaZorla(false);
$eq('gz kayma formül = kod', serialize($gkKod), serialize($gkQ(['vade' => '2026-01-31', 'odeme' => '2026-04-30', 'kaydir' => '1'])));
// Görünüm: onay kutusu ve takvim verisi
$gkV = (string) file_get_contents(dirname(__DIR__, 2) . '/app/tools/gecikmezammi/views/index.php');
$eq('gz kayma görünüm', [str_contains($gkV, 'name="kaydir"'), str_contains($gkV, 'id="gz-takvim"'), str_contains($gkV, 'data-gz-kayma')], [true, true, true]);
