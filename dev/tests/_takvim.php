<?php
declare(strict_types=1);

/**
 * Beyanname takvimi: VUK md. 18 tarih kaydırma, .ics satır katlama ve kaçışlama, başlangıç verisi (sıra, Aralık 2026 + 2027, araç slug'ları).
 * Aralık 2026, üretici ve dinamik başlık: dev/tests/_takvim_2026.php.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Takvim as TK;

$tkD = static fn (string $s): string => TK::kaydir(new DateTimeImmutable($s))->format('Y-m-d');
$eq('takvim: iş günü değişmez', $tkD('2027-01-28'), '2027-01-28');
$eq('takvim: Pazar → Pazartesi (31 Ocak 2027)', $tkD('2027-01-31'), '2027-02-01');
$eq('takvim: Cumartesi + Zafer Bayramı → Salı (28 Ağustos 2027)', $tkD('2027-08-28'), '2027-08-31');
$eq('takvim: Kurban Bayramı + 19 Mayıs → 20 Mayıs 2027', $tkD('2027-05-17'), '2027-05-20');
$eq('takvim: Ramazan Bayramı 2. gün → 12 Mart 2027', $tkD('2027-03-10'), '2027-03-12');
$eq('takvim: arife (yarım gün) kaydırmaz', [$tkD('2027-10-28'), $tkD('2027-03-08')], ['2027-10-28', '2027-03-08']);
$eq('takvim: 29 Ekim Cuma → 1 Kasım', $tkD('2027-10-29'), '2027-11-01');
$eq('takvim: yılbaşı Cuma → 4 Ocak 2027', $tkD('2027-01-01'), '2027-01-04');
$eq('takvim: sonGun ay sonu ve kısa ay', [TK::sonGun(2027, 2, 0)['asil']->format('Y-m-d'), TK::sonGun(2027, 2, 30)['asil']->format('Y-m-d'), TK::sonGun(2027, 7, 0)['son']->format('Y-m-d')],
    ['2027-02-28', '2027-02-28', '2027-08-02']);
$eq('takvim: gün adı ve kısa tarih', [TK::gunAdi(new DateTimeImmutable('2027-01-28')), TK::tarihKisa(new DateTimeImmutable('2027-03-01'))], ['Perşembe', '1 Mart 2027']);
$eq('takvim: kayma notu', TK::kaymaNotu(new DateTimeImmutable('2027-05-17'), new DateTimeImmutable('2027-05-20')),
    'Kanuni son gün 17 Mayıs 2027 (Kurban Bayramı 2. gün) olduğundan süre izleyen ilk iş gününe uzar (VUK md. 18).');

// .ics kaçışlama (RFC 5545 3.3.11) ve katlama (3.1)
$eq('ics kaçışlama', TK::icsEscape("a,b;c\\d\r\ne"), 'a\\,b\\;c\\\\d\\ne');
$tkLine = 'DESCRIPTION:' . str_repeat('çğ', 60) . 'son';
$tkFold = TK::icsFold($tkLine);
$tkParts = explode("\r\n", $tkFold);
$eq('ics katlama: her satır ≤ 75 oktet', array_filter($tkParts, static fn ($p) => strlen($p) > 75), []);
$eq('ics katlama: devam satırı boşlukla başlar', array_filter(array_slice($tkParts, 1), static fn ($p) => $p[0] !== ' '), []);
$eq('ics katlama: UTF-8 bölünmez ve açınca aynı', [array_filter($tkParts, static fn ($p) => !mb_check_encoding($p, 'UTF-8')), str_replace("\r\n ", '', $tkFold)], [[], $tkLine]);
$eq('ics katlama: kısa satır aynı', TK::icsFold('SUMMARY:KDV'), 'SUMMARY:KDV');

$tkIcs = TK::ics([['id' => 7, 'tarih' => '2027-01-28', 'baslik' => 'KDV beyannamesi, ödemesi; (Aralık 2026)', 'aciklama' => 'Satır 1', 'kaynak' => 'KDVK md. 41', 'tur' => 'kdv',
    'updated_at' => '2026-11-23 10:00:00']], 'ornek.test', 'Takvim', static fn () => 'https://ornek.test/beyanname-takvimi#t-7',
    new DateTimeImmutable('2026-11-24 12:30:00', new DateTimeZone('Europe/Istanbul')));
$tkLines = explode("\r\n", rtrim($tkIcs, "\r\n"));
$eq('ics: CRLF ile biter, yalın LF yok', [str_ends_with($tkIcs, "\r\n"), preg_match("/(?<!\r)\n/", $tkIcs)], [true, 0]);
$eq('ics: zarf ve tüm gün etkinlik', [$tkLines[0], $tkLines[1], end($tkLines),
    in_array('DTSTART;VALUE=DATE:20270128', $tkLines, true), in_array('DTEND;VALUE=DATE:20270129', $tkLines, true),
    in_array('SUMMARY:KDV beyannamesi\\, ödemesi\\; (Aralık 2026)', $tkLines, true)],
    ['BEGIN:VCALENDAR', 'VERSION:2.0', 'END:VCALENDAR', true, true, true]);
// UID tarih içermez (tarih düzenlenince aynı etkinlik güncellenir); DTSTAMP üretim anı, LAST-MODIFIED/SEQUENCE updated_at'ten (UTC)
$eq('ics: UID/DTSTAMP/LAST-MODIFIED/SEQUENCE', [
    array_values(array_filter($tkLines, static fn ($l) => preg_match('/^(UID|DTSTAMP|LAST-MODIFIED|SEQUENCE):/', $l) === 1))],
    [['UID:takvim-7@ornek.test', 'DTSTAMP:20261124T093000Z', 'LAST-MODIFIED:20261123T070000Z', 'SEQUENCE:469860']]);
$tkIcs2 = TK::ics([['id' => 7, 'tarih' => '2027-02-01', 'baslik' => 'X', 'aciklama' => '', 'kaynak' => '', 'tur' => 'kdv', 'updated_at' => '2026-11-24 12:30:00']], 'ornek.test', 'Takvim');
$eq('ics: tarih değişince UID aynı, SEQUENCE artar', [str_contains($tkIcs2, "\r\nUID:takvim-7@ornek.test\r\n"), str_contains($tkIcs2, "\r\nSEQUENCE:471450\r\n")], [true, true]);
$tkIcs3 = TK::ics([['id' => 8, 'tarih' => '2027-02-01', 'baslik' => 'X', 'aciklama' => '', 'kaynak' => '', 'tur' => 'kdv']], 'ornek.test', 'Takvim');
$eq('ics: zaman damgası yoksa LAST-MODIFIED yok, SEQUENCE 0, DTSTAMP UTC', [str_contains($tkIcs3, 'LAST-MODIFIED'), str_contains($tkIcs3, "\r\nSEQUENCE:0\r\n"),
    preg_match('/\r\nDTSTAMP:\d{8}T\d{6}Z\r\n/', $tkIcs3)], [false, true, 1]);
$eq('ics: satırlar ≤ 75 oktet', array_filter($tkLines, static fn ($l) => strlen($l) > 75), []);

// Başlangıç verisi: tarih sırası, yalnız 2027, hafta içi iş günü, geçerli tür ve araç slug'ı (app/tools/*/meta.php)
$tkRows = TK::seedRows();
$tkSlugs = [];
foreach (glob(ROOT_PATH . '/app/tools/*/meta.php') ?: [] as $tkMf) {
    $tkM = require $tkMf;
    $tkSlugs[(string) ($tkM['slug'] ?? '')] = true;
}
$eq('takvim verisi: kayıt var', count($tkRows) > 80, true);
$eq('takvim verisi: tarih sırasında', array_column($tkRows, 'tarih'), array_column(TK::sirala(array_reverse($tkRows)), 'tarih'));
$tkBad = [];
foreach ($tkRows as $tkR) {
    $tkDt = new DateTimeImmutable($tkR['tarih']);
    if ((substr($tkR['tarih'], 0, 4) !== '2027' && substr($tkR['tarih'], 0, 7) !== '2026-12') || !TK::isGunu($tkDt) || !isset(TK::TURLER[$tkR['tur']]) || ($tkR['arac_slug'] !== '' && !isset($tkSlugs[$tkR['arac_slug']]))
        || $tkR['kaynak'] === '' || mb_strlen($tkR['aciklama']) > 1000 || mb_strlen($tkR['baslik']) > 200) {
        $tkBad[] = $tkR['tarih'] . ' ' . $tkR['baslik'];
    }
}
$eq('takvim verisi: Aralık 2026 + 2027, iş günü, geçerli tür/araç/kaynak', $tkBad, []);
$tkFind = static fn (string $tur, string $needle): array => array_values(array_map(static fn ($r) => $r['tarih'],
    array_filter($tkRows, static fn ($r) => $r['tur'] === $tur && str_contains($r['baslik'], $needle))));
$eq('takvim verisi: geçici vergi tarihleri', $tkFind('gecici', 'Geçici vergi'), ['2027-02-17', '2027-05-20', '2027-08-17', '2027-11-17']);
$eq('takvim verisi: KDV Ocak 2027 (28 Şubat Pazar) ve Temmuz 2027', [$tkFind('kdv', 'KDV beyannamesi ve ödemesi (Ocak 2027)'), $tkFind('kdv', 'KDV beyannamesi ve ödemesi (Temmuz 2027)')],
    [['2027-03-01'], ['2027-08-31']]);
$eq('takvim verisi: yıllık beyanlar', [$tkFind('gelir', 'beyannamesi'), $tkFind('kurumlar', 'kurumlar'), $tkFind('gelir', '2. taksit')], [['2027-03-31'], ['2027-04-30'], ['2027-08-02']]);
$eq('takvim verisi: Ba-Bs kaydı yok (565 Sıra No.lu VUK GT ile kaldırıldı)', $tkFind('babs', ''), []);
$eq('takvim: sıradaki kayıt', TK::siradaki([['tarih' => '2027-01-01', 'baslik' => 'a'], ['tarih' => '2026-12-01', 'baslik' => 'b'], ['tarih' => '2027-02-01', 'baslik' => 'c']], '2026-12-02')['baslik'] ?? null, 'a');
// Ana sayfa "Yaklaşan son günler": bugün dahil, tarih sırası, yalnız genel kitle türleri, en çok 3
$tkY = TK::yaklasan([
    ['tarih' => '2026-12-01', 'tur' => 'kdv', 'baslik' => 'gecti'], ['tarih' => '2026-12-10', 'tur' => 'otv', 'baslik' => 'sektorel'],
    ['tarih' => '2026-12-28', 'tur' => 'muhtasar', 'baslik' => 'c'], ['tarih' => '2026-12-08', 'tur' => 'edefter', 'baslik' => 'a'],
    ['tarih' => '2026-12-26', 'tur' => 'kdv', 'baslik' => 'b'], ['tarih' => '2026-12-31', 'tur' => 'sgk', 'baslik' => 'd'],
], '2026-12-08');
$eq('takvim: yaklaşan son günler (bugün dahil, sektörel hariç, 3 kayıt)', array_column($tkY, 'baslik'), ['a', 'b', 'c']);
$eq('takvim: kalan gün metni', [TK::kalanMetni('2026-12-08', '2026-12-08'), TK::kalanMetni('2026-12-09', '2026-12-08'), TK::kalanMetni('2027-01-04', '2026-12-08')],
    ['Bugün son gün', 'Yarın', '27 gün kaldı']);

// --- Dinî bayramlar: tek kaynak (isgunu_dini_bayramlar ayarı + Takvim::BAYRAMLAR yedeği), 2024–2030 (migration 0079)
// Diyanet Dinî Günler (vakithesaplama.diyanet.gov.tr icerik=185/186/187, kontrol 05.12.2026): arifeler 25.02/04.05.2028,
// 13.02/23.04.2029, 03.02/12.04.2030.
$tkJson = static fn (string $j): array => json_decode($j, true);
$eq('bayram: Isgunu varsayılanı = Takvim::BAYRAMLAR', App\Tools\Isgunu\Calculator::bayramlar(App\Tools\Isgunu\Calculator::VARSAYILAN_BAYRAMLAR), TK::BAYRAMLAR);
$tkMeta = require ROOT_PATH . '/app/tools/isgunu/meta.php';
$eq('bayram: isgunu meta varsayılanı = Takvim::BAYRAMLAR', TK::bayramCoz($tkMeta['settings'][0][1]), TK::BAYRAMLAR);
$eq('bayram: tanımlı yıllar 2024–2030', array_keys(TK::BAYRAMLAR), range(2024, 2030));
$eq('bayram: ayar (migration 0079 sonrası) = Takvim::BAYRAMLAR', TK::bayramCoz(App\Core\Settings::get(TK::BAYRAM_AYARI)), TK::BAYRAMLAR);
$eq('bayram: Takvim::bayramlar() = yedek (ayar aynı)', TK::bayramlar(), TK::BAYRAMLAR);
$eq('bayram: her yıl ramazan < kurban ve aynı yıl', array_filter(TK::BAYRAMLAR, static fn (array $b, int $y): bool
    => !($b['ramazan'] < $b['kurban'] && str_starts_with($b['ramazan'], "{$y}-") && str_starts_with($b['kurban'], "{$y}-")), ARRAY_FILTER_USE_BOTH), []);
$tkT = static fn (int $y): array => TK::tatiller($y);
$eq('bayram 2028 arifeler ve günler', [$tkT(2028)['2028-02-25'][1], isset($tkT(2028)['2028-02-28']), isset($tkT(2028)['2028-02-29']),
    $tkT(2028)['2028-05-04'][1], isset($tkT(2028)['2028-05-08']), isset($tkT(2028)['2028-05-09'])], [true, true, false, true, true, false]);
$eq('bayram 2029: Kurban arifesi 23 Nisan ile çakışır, tam gün', [$tkT(2029)['2029-04-23'][1], isset($tkT(2029)['2029-02-16']), isset($tkT(2029)['2029-04-27'])], [false, true, true]);
$eq('bayram 2030 arifeler', [$tkT(2030)['2030-02-03'][1], $tkT(2030)['2030-04-12'][1], isset($tkT(2030)['2030-04-16'])], [true, true, true]);
$eq('bayram: 2028 kaydırma (28 Şubat Pzt bayram 3. gün → 29 Şubat)', $tkD('2028-02-28'), '2028-02-29');
$eq('bayram: 2024–2025 kaydırma (1 Nisan 2025 Ramazan 3. gün → 2 Nisan)', [$tkD('2025-04-01'), $tkD('2024-06-18')], ['2025-04-02', '2024-06-20']);
$eq('bayram: bayramTanimli 2024/2030/2031', [TK::bayramTanimli(2024), TK::bayramTanimli(2030), TK::bayramTanimli(2031), TK::bayramTanimli(2023)], [true, true, false, false]);
$eq('bayram: çözücü yanlış yıla yazılmış tarihi atlar', TK::bayramCoz('{"2031":{"ramazan":"2030-02-04","kurban":"2031-04-02"},"x":{"ramazan":"2031-01-01"}}'), [2031 => ['kurban' => '2031-04-02']]);

// Ayar önceliği ve yedekle tamamlama: panelde düzeltilen değer kazanır, ayarda olmayan yıl yedekten gelir.
$tkEski = App\Core\Settings::get(TK::BAYRAM_AYARI);
App\Core\Settings::set(TK::BAYRAM_AYARI, '{"2026":{"ramazan":"2026-03-21"},"2031":{"ramazan":"2031-01-24","kurban":"2031-04-02"}}');
$tkB = TK::bayramlar();
$eq('bayram: ayar yedeğin önüne geçer, eksik anahtar yedekten', [$tkB[2026], $tkB[2031]['kurban'], array_keys($tkB)],
    [['ramazan' => '2026-03-21', 'kurban' => '2026-05-27'], '2031-04-02', range(2024, 2031)]);
$eq('bayram: iş günü araçları aynı tabloyu görür', [App\Tools\Etebligat\Calculator::bayramlar() === $tkB, App\Tools\Mazeretizni\Calculator::bayramlar() === $tkB], [true, true]);
App\Core\Settings::set(TK::BAYRAM_AYARI, '{bozuk');
$eq('bayram: bozuk ayar → yalnız yedek', TK::bayramlar(), TK::BAYRAMLAR);

// Migration 0079: eksik yılları ekler, mevcut (panelde düzeltilmiş) değeri korur, idempotent, bozuk JSON'a dokunmaz.
$tkMig = require ROOT_PATH . '/database/migrations/0079_dini_bayramlar_2024_2030.php';
App\Core\Settings::set(TK::BAYRAM_AYARI, '{"2026":{"ramazan":"2026-03-21","kurban":"2026-05-27"},"2027":{"ramazan":"2027-03-09","kurban":"2027-05-16"}}');
($tkMig['up'])(App\Core\Database::instance());
$tkSonra = App\Core\Settings::get(TK::BAYRAM_AYARI);
$eq('mig 0079: 2024–2030 tamam, düzeltilmiş 2026 korunur', [array_keys($tkJson($tkSonra)), $tkJson($tkSonra)['2026']['ramazan'], $tkJson($tkSonra)['2028']],
    [range(2024, 2030), '2026-03-21', ['ramazan' => '2028-02-26', 'kurban' => '2028-05-05']]);
($tkMig['up'])(App\Core\Database::instance());
$eq('mig 0079: idempotent', App\Core\Settings::get(TK::BAYRAM_AYARI), $tkSonra);
App\Core\Settings::set(TK::BAYRAM_AYARI, '{bozuk');
($tkMig['up'])(App\Core\Database::instance());
$eq('mig 0079: bozuk JSON\'a dokunmaz', App\Core\Settings::get(TK::BAYRAM_AYARI), '{bozuk');
App\Core\Settings::set(TK::BAYRAM_AYARI, $tkEski);
$eq('bayram: ayar geri yüklendi', TK::bayramlar(), TK::BAYRAMLAR);
