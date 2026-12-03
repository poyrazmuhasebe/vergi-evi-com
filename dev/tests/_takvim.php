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
