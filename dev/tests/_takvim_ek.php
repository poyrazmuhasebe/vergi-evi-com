<?php
declare(strict_types=1);

/**
 * Beyanname takvimi ek türleri (ÖTV, BSMV, KKDF, ÖİV, ŞOV, konaklama, turizm payı, DHV, GKKP, DKV, VİV, defter tasdiki):
 * mevcut 101 kayıt birebir korunur (dev/tests/takvim-v1.json), Aralık 2026 tarihleri (GİB/EY ile karşılaştırıldı), 2027 kaydırmaları,
 * kitle süzgeci (sayfa, .ics), teyit rozeti, arama ve migration 0076 (idempotent). dev/test-araclar.php yükler; $eq kullanılabilir.
 */

use App\Controllers\TakvimController as TC;
use App\Core\Database;
use App\Core\Request;
use App\Core\Search;
use App\Core\Takvim as TK;

$teSeed = TK::seedRows();
$teJ = static fn (array $r): string => json_encode([$r['tarih'], $r['baslik'], $r['aciklama'], $r['tur'], $r['arac_slug'], $r['kaynak'], (int) $r['sort_order']], JSON_UNESCAPED_UNICODE);
$teV1 = json_decode((string) file_get_contents(__DIR__ . '/takvim-v1.json'), true);
$teSet = array_flip(array_map($teJ, $teSeed));
$eq('ek türler: eski 101 kayıt birebir korunur (yalnız ekleme)', [count($teV1), array_values(array_map(static fn ($r) => $r['baslik'],
    array_filter($teV1, static fn ($r) => !isset($teSet[$teJ($r)]))))], [101, []]);
$eq('ek türler: her tür bir kitlede, kitle türleri tanımlı', [
    array_values(array_diff(array_keys(TK::TURLER), array_merge(...array_map(static fn ($k) => $k[1], array_values(TK::KITLELER))))),
    array_values(array_diff(array_merge(...array_map(static fn ($k) => $k[1], array_values(TK::KITLELER))), array_keys(TK::TURLER)))], [[], []]);
$teBad = array_values(array_filter($teSeed, static fn ($r) => !TK::isGunu(new DateTimeImmutable($r['tarih'])) || $r['kaynak'] === ''
    || mb_strlen($r['kaynak']) > 300 || mb_strlen($r['baslik']) > 200 || mb_strlen($r['aciklama']) > 1000 || !isset(TK::TURLER[$r['tur']])));
$eq('ek türler: iş günü, kaynaklı, alan uzunlukları', array_column($teBad, 'baslik'), []);

// Aralık 2026 ek kayıtları — EY 2026 takvimiyle aynı (turizm payı GİB süre tablosundan; EY'deki "haberleşme vergisi" eklenmedi)
$teAralik = array_values(array_filter($teSeed, static fn ($r) => substr($r['tarih'], 0, 7) === '2026-12' && TK::kitle($r['tur']) !== 'genel' || in_array($r['tur'], ['defter'], true) && substr($r['tarih'], 0, 4) === '2026'));
$eq('Aralık 2026 ek türler: tarih + başlık', array_map(static fn ($r) => $r['tarih'] . ' ' . $r['baslik'], $teAralik), [
    '2026-12-10 ÖTV (I) sayılı liste beyannamesi (16–30 Kasım 2026)',
    '2026-12-15 ÖTV (II) sayılı liste beyannamesi — kayıt ve tescile tabi olmayan araçlar (Kasım 2026)',
    '2026-12-15 ÖTV (III) sayılı liste beyannamesi (Kasım 2026)',
    '2026-12-15 ÖTV (IV) sayılı liste beyannamesi (Kasım 2026)',
    '2026-12-15 Banka ve sigorta muameleleri vergisi (BSMV) (Kasım 2026)',
    '2026-12-15 KKDF kesinti bildirimi ve ödemesi (Kasım 2026)',
    '2026-12-15 Özel iletişim vergisi (ÖİV) (Kasım 2026)',
    '2026-12-21 Şans oyunları vergisi beyannamesi (Kasım 2026)',
    '2026-12-25 ÖTV (I) sayılı liste beyannamesi (1–15 Aralık 2026)',
    '2026-12-28 Konaklama vergisi beyannamesi (Kasım 2026)',
    '2026-12-31 2027 yılında kullanılacak defterlerin açılış tasdiki',
    '2026-12-31 Dijital hizmet vergisi beyannamesi (Kasım 2026)',
    '2026-12-31 Turizm payı beyannamesi (Kasım 2026)',
]);
$teBul = static function (string $baslik) use ($teSeed): array {
    foreach ($teSeed as $r) {
        if ($r['baslik'] === $baslik) {
            return $r;
        }
    }
    return [];
};
$eq('kaydırma: ŞOV 20 Aralık 2026 Pazar → 21; konaklama 26 Aralık Cumartesi → 28', [
    str_contains($teBul('Şans oyunları vergisi beyannamesi (Kasım 2026)')['aciklama'] ?? '', 'Kanuni son gün 20 Aralık 2026 (hafta sonu)'),
    str_contains($teBul('Konaklama vergisi beyannamesi (Kasım 2026)')['aciklama'] ?? '', 'Kanuni son gün 26 Aralık 2026 (hafta sonu)')], [true, true]);
$eq('2027: kaydırmalar (bayram, hafta sonu) ve yıllık tarihler', [
    $teBul('ÖTV (I) sayılı liste beyannamesi (16–31 Ocak 2027)')['tarih'] ?? null,        // 10 Şubat Çarşamba
    $teBul('Banka ve sigorta muameleleri vergisi (BSMV) (Nisan 2027)')['tarih'] ?? null, // 15 Mayıs Cmt + Kurban Bayramı + 19 Mayıs → 20 Mayıs
    $teBul('Şans oyunları vergisi beyannamesi (Şubat 2027)')['tarih'] ?? null,          // 20 Mart Cumartesi → 22 Mart
    $teBul('ÖTV (I) sayılı liste beyannamesi (16–28 Şubat 2027)')['tarih'] ?? null,     // 10 Mart Ramazan Bayramı 2. gün → 12 Mart
    $teBul('2027 yılı değerli konut vergisi beyannamesi')['tarih'] ?? null,             // 20 Şubat Cumartesi → 22 Şubat
    $teBul('2027 yılı değerli konut vergisi 1. taksit')['tarih'] ?? null,               // 28 Şubat Pazar → 1 Mart
    $teBul('Veraset ve intikal vergisi taksiti (Mayıs 2027)')['tarih'] ?? null,
    $teBul('2028 yılında kullanılacak defterlerin açılış tasdiki')['tarih'] ?? null,
    $teBul('Geri kazanım katılım payı beyannamesi (Ekim–Aralık 2026)')['tarih'] ?? null,
    $teBul('Turizm payı beyannamesi (Aralık 2026)')['tarih'] ?? null,
], ['2027-02-10', '2027-05-20', '2027-03-22', '2027-03-12', '2027-02-22', '2027-03-01', '2027-05-31', '2027-12-31', '2027-02-01', '2027-02-01']);
$eq('turizm payı: üç aylık beyan notu yalnız çeyrek sonrası ay', [
    str_contains($teBul('Turizm payı beyannamesi (Aralık 2026)')['aciklama'] ?? '', 'Ekim–Aralık 2026 dönemini de'),
    str_contains($teBul('Turizm payı beyannamesi (Ocak 2027)')['aciklama'] ?? '', 'üç aylık')], [true, false]);
$eq('teyit rozeti: e-Defter ve Haziran 2 No.lu KDV evet, ek türler hayır', [
    TK::teyitGerekli($teBul('2 No.lu KDV beyannamesi (Haziran 2027)')), TK::teyitGerekli(['aciklama' => 'x']),
    count(array_filter($teSeed, static fn ($r) => TK::kitle($r['tur']) !== 'genel' && TK::teyitGerekli($r)))], [true, false, 0]);

// Kitle süzgeci: filtre, sorgu dizgesi, .ics
$teAktif = TK::active();
$teOtv = TC::filter($teAktif, ['ay' => 0, 'tur' => '', 'kitle' => 'otv', 'aktif' => true]);
$teGenel = TC::filter($teAktif, ['ay' => 0, 'tur' => '', 'kitle' => 'genel', 'aktif' => true]);
$eq('kitle süzgeci: ÖTV yalnız ÖTV; genel sektörel içermez; toplam korunur', [
    count($teOtv) > 0 && !array_filter($teOtv, static fn ($r) => $r['tur'] !== 'otv'),
    (bool) array_filter($teGenel, static fn ($r) => in_array($r['tur'], ['otv', 'bsmv', 'kkdf', 'oiv', 'dhv', 'konaklama', 'turizm', 'sov', 'gkkp'], true)),
    array_sum(array_map(static fn ($k) => count(TC::filter($teAktif, ['ay' => 0, 'tur' => '', 'kitle' => $k, 'aktif' => true])), array_keys(TK::KITLELER))) === count($teAktif),
    TC::query(['ay' => 12, 'tur' => '', 'kitle' => 'finans'])], [true, false, true, '?ay=12&kitle=finans']);
$teIcs = TK::ics($teOtv, 'ornek.test', 'Takvim');
$eq('.ics kitle süzgeciyle: yalnız ÖTV etkinlikleri', [substr_count($teIcs, 'BEGIN:VEVENT') === count($teOtv), substr_count($teIcs, 'CATEGORIES:ÖTV') === count($teOtv)], [true, true]);

// Sayfa: kitle seçimi, noindex, teyit rozeti
$teSayfa = static function (array $get): string {
    $keep = $_GET;
    $_GET = $get;
    $_SERVER['REQUEST_URI'] = '/beyanname-takvimi';
    $_SERVER['SCRIPT_NAME'] ??= '/index.php';
    set_error_handler(static fn (int $no, string $msg): bool => str_contains($msg, 'header') || str_contains($msg, 'response code'));
    ob_start();
    try {
        (new TC())->index(new Request());
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
    }
    return $html;
};
$teH = $teSayfa(['kitle' => 'otv']);
$teHTum = $teSayfa([]);
$eq('sayfa: kitle süzgeci seçili, noindex, yalnız ÖTV, .ics bağlantısı süzgeçli', [
    str_contains($teH, '<option value="otv" selected>'), (bool) preg_match('#<meta name="robots" content="noindex#', $teH),
    str_contains($teH, 'KKDF kesinti bildirimi'), str_contains($teH, 'ÖTV (III) sayılı liste beyannamesi'),
    str_contains($teH, 'beyanname-takvimi.ics?kitle=otv')], [true, true, false, true, true]);
$eq('sayfa: varsayılan hepsi görünür, teyit rozeti var, robots index', [str_contains($teHTum, 'KKDF kesinti bildirimi'), str_contains($teHTum, 'Muhtasar ve prim hizmet'),
    str_contains($teHTum, 'Teyit edilmeli'), (bool) preg_match('#<meta name="robots" content="noindex#', $teHTum)], [true, true, true, false]);

// Arama: yeni türler bulunur
$teAra = static function (string $q) use ($teAktif): string {
    $u = (string) (Search::ara($q)['en_iyi']['url'] ?? '');
    $id = preg_match('/#t-(\d+)$/', $u, $m) ? (int) $m[1] : 0;
    foreach ($teAktif as $r) {
        if ((int) $r['id'] === $id) {
            return (string) $r['tur'];
        }
    }
    return $u;
};
$eq('arama: ötv / bsmv / konaklama vergisi / dijital hizmet vergisi son gün → takvim olayı', [
    $teAra('ötv beyannamesi son gün'), $teAra('bsmv son gün'), $teAra('konaklama vergisi beyannamesi ne zaman'), $teAra('dijital hizmet vergisi son gün')],
    ['otv', 'bsmv', 'konaklama', 'dhv']);

// Migration 0076: veritabanında tüm ek kayıtlar; ikinci çalıştırma eklemez
$teDb = Database::instance();
$teSay = static fn (): int => (int) $teDb->value('SELECT COUNT(*) FROM takvim');
$teOnce = $teSay();
$eq('0076: seed kayıtlarının tümü veritabanında', $teOnce >= count($teSeed) && (int) $teDb->value("SELECT COUNT(*) FROM takvim WHERE tur = 'otv'")
    === count(array_filter($teSeed, static fn ($r) => $r['tur'] === 'otv')), true);
$teMig = require ROOT_PATH . '/database/migrations/0076_takvim_ek_turler.php';
$teMig['up']($teDb);
$eq('0076: ikinci çalıştırma kayıt eklemez', $teSay(), $teOnce);
TK::flush();
