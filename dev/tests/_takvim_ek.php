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

// Aralık 2026 ek kayıtları — EY 2026 takvimiyle aynı (turizm payı GİB süre tablosundan); haberleşme vergisi ve 2025 YAKV GİB 2026 takvimiyle aynı (06.12.2026)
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
    '2026-12-31 2025 hesap dönemi yerel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi',
    '2026-12-31 Dijital hizmet vergisi beyannamesi (Kasım 2026)',
    '2026-12-31 Turizm payı beyannamesi (Kasım 2026)',
    '2026-12-31 Haberleşme vergisi beyannamesi (Kasım 2026)',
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

// Kapsam ekleme (06.12.2026): haberleşme vergisi — 2464 s.K. md. 33 (tahsilatı izleyen ayın sonu) + VUK md. 18; Aralık 2026–Kasım 2027
$teHab = array_values(array_filter($teSeed, static fn ($r) => $r['tur'] === 'haberlesme'));
$eq('haberleşme: 13 kayıt (Kasım 2026 – Kasım 2027), hafta sonu kaydırmaları (31.01, 28.02, 31.07, 31.10.2027)', array_map(static fn ($r) => $r['tarih'] . ' ' . $r['baslik'], $teHab), [
    '2026-12-31 Haberleşme vergisi beyannamesi (Kasım 2026)',
    '2027-02-01 Haberleşme vergisi beyannamesi (Aralık 2026)',
    '2027-03-01 Haberleşme vergisi beyannamesi (Ocak 2027)',
    '2027-03-31 Haberleşme vergisi beyannamesi (Şubat 2027)',
    '2027-04-30 Haberleşme vergisi beyannamesi (Mart 2027)',
    '2027-05-31 Haberleşme vergisi beyannamesi (Nisan 2027)',
    '2027-06-30 Haberleşme vergisi beyannamesi (Mayıs 2027)',
    '2027-08-02 Haberleşme vergisi beyannamesi (Haziran 2027)',
    '2027-08-31 Haberleşme vergisi beyannamesi (Temmuz 2027)',
    '2027-09-30 Haberleşme vergisi beyannamesi (Ağustos 2027)',
    '2027-11-01 Haberleşme vergisi beyannamesi (Eylül 2027)',
    '2027-11-30 Haberleşme vergisi beyannamesi (Ekim 2027)',
    '2027-12-31 Haberleşme vergisi beyannamesi (Kasım 2027)',
]);
$eq('haberleşme: kaydırma notu yalnız kayan 4 kayıtta; dayanak 2464 md. 29–33 + VUK md. 18; kitle dijital; teyit rozeti yok', [
    count(array_filter($teHab, static fn ($r) => str_contains($r['aciklama'], 'izleyen ilk iş gününe uzar (VUK md. 18)'))),
    str_contains($teBul('Haberleşme vergisi beyannamesi (Aralık 2026)')['aciklama'] ?? '', 'Kanuni son gün 31 Ocak 2027 (hafta sonu)'),
    count(array_filter($teHab, static fn ($r) => str_contains($r['kaynak'], '2464 sayılı Belediye Gelirleri Kanunu md. 29–33') && str_ends_with($r['kaynak'], 'VUK md. 18'))),
    TK::kitle('haberlesme'), count(array_filter($teHab, static fn ($r) => TK::teyitGerekli($r)))], [4, true, 13, 'dijital', 0]);
// GİB 2026 örneği: Ocak 2026 dönemi 28 Şubat 2026 Cumartesi → 2 Mart 2026 (GİB takvimiyle aynı)
$teHab26 = array_values(array_filter(App\Core\TakvimUretici::uret('2026-01-01', '2026-12-31'), static fn ($r) => $r['tur'] === 'haberlesme'));
$eq('haberleşme 2026 (GİB 2026 takvimiyle): 12 kayıt, Ocak 2026 dönemi 02.03.2026', [count($teHab26), $teHab26[1]['tarih'] ?? null, $teHab26[1]['baslik'] ?? null],
    [12, '2026-03-02', 'Haberleşme vergisi beyannamesi (Ocak 2026)']);
// YAKV — KVK ek md. 10/3 (izleyen 12. ayın 1'i–son günü); ilk dönem 2024 (31.12.2025); küçük işletme notu
$teYakv = array_values(array_filter($teSeed, static fn ($r) => $r['tur'] === 'yakv'));
$eq('YAKV: 2 kayıt (2025 dönemi 31.12.2026, 2026 dönemi 31.12.2027), kitle çok uluslu, 750 milyon avro ve hesap dönemi notu', [
    array_map(static fn ($r) => $r['tarih'] . ' ' . $r['baslik'], $teYakv), TK::kitle('yakv'),
    count(array_filter($teYakv, static fn ($r) => str_contains($r['aciklama'], '750 milyon avro') && str_contains($r['aciklama'], 'diğer kurumların bu beyannameyle yükümlülüğü yoktur')
        && str_contains($r['kaynak'], 'KVK ek md. 1, 9 ve 10/3'))),
    str_contains($teYakv[1]['aciklama'] ?? '', '1–31 Aralık 2027'), count(array_filter($teYakv, static fn ($r) => TK::teyitGerekli($r)))], [
    ['2026-12-31 2025 hesap dönemi yerel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi', '2027-12-31 2026 hesap dönemi yerel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi'],
    'cokuluslu', 2, true, 0]);
$teYakvU = static fn (string $b, string $s): array => array_map(static fn ($r) => $r['tarih'] . ' ' . substr($r['baslik'], 0, 4),
    array_values(array_filter(App\Core\TakvimUretici::uret($b, $s), static fn ($r) => $r['tur'] === 'yakv')));
$eq('YAKV: 2024 dönemi 31.12.2025 (ilk yıl; 2023 dönemi yok), 31.12.2028 Pazar → 2 Ocak 2029 (1 Ocak tatil) 2029 aralığında, 2028 aralığında değil', [
    $teYakvU('2024-01-01', '2025-12-31'), $teYakvU('2028-01-01', '2028-12-31'), $teYakvU('2029-01-01', '2029-12-31')],
    [['2025-12-31 2024'], [], ['2029-01-02 2027', '2029-12-31 2028']]);
// Küresel asgari tamamlayıcı KV — KVK ek md. 8/4 (15. ay), geçici md. 17/1-b (2024 dönemi ve ilk kez beyan edenler 18. ay); Tebliğ (RG 26.12.2025) 10.1.4
$teKakv = array_values(array_filter($teSeed, static fn ($r) => $r['tur'] === 'kakv'));
$eq('küresel ATV: seed\'de 2 kayıt (2025 dönemi 31.03.2027 genel, 30.06.2027 ilk kez), başlıklar ayrışır, kitle çok uluslu, teyit rozeti yok', [
    array_map(static fn ($r) => $r['tarih'] . ' ' . $r['baslik'], $teKakv), TK::kitle('kakv'), TK::TURLER['kakv'] ?? null,
    count(array_unique(array_column($teKakv, 'baslik'))), count(array_filter($teKakv, static fn ($r) => TK::teyitGerekli($r)))], [[
    '2027-03-31 2025 hesap dönemi küresel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi (genel süre)',
    '2027-06-30 2025 hesap dönemi küresel asgari tamamlayıcı kurumlar vergisi beyannamesi ve ödemesi (ilk kez beyanname verenler)',
], 'cokuluslu', 'Küresel Asgari Tamamlayıcı KV', 2, 0]);
$eq('küresel ATV: metin — 750 milyon avro, diğer kurumlar yükümlü değil, öteki kaydın tarihi, bilgi beyannamesi ekte, dayanak ek md. 8/4 + geçici 17/1-b + Tebliğ', [
    count(array_filter($teKakv, static fn ($r) => str_contains($r['aciklama'], '750 milyon avro') && str_contains($r['aciklama'], 'diğer kurumların yükümlülüğü yoktur')
        && str_contains($r['aciklama'], 'Bilgi beyannamesi bu beyannamenin ekinde verilir') && str_contains($r['kaynak'], 'KVK ek md. 1, 7, 8/4–5 ve geçici md. 17/1-b')
        && str_contains($r['kaynak'], 'Tebliği (RG 26.12.2025)') && mb_strlen($r['kaynak']) <= 300 && mb_strlen($r['aciklama']) <= 1000)),
    str_contains($teKakv[0]['aciklama'] ?? '', 'ilk kez beyanname verecek mükelleflerin son günü 30 Haziran 2027 (ayrı kayıt)'),
    str_contains($teKakv[1]['aciklama'] ?? '', 'Daha önce beyanname vermiş olanlar için son gün 31 Mart 2027'),
    str_contains($teKakv[1]['aciklama'] ?? '', '18. ayın son günü (KVK geçici md. 17/1-b)')], [2, true, true, true]);
$teKakvU = static fn (string $b, string $s): array => array_map(static fn ($r) => $r['tarih'] . ' ' . substr($r['baslik'], 0, 4) . (str_contains($r['baslik'], '(genel') ? ' G' : (str_contains($r['baslik'], '(ilk') ? ' I' : ''))
    . (str_contains($r['aciklama'], App\Core\TakvimUretici::MALI_TATIL) ? ' MT' : ''),
    array_values(array_filter(App\Core\TakvimUretici::uret($b, $s), static fn ($r) => $r['tur'] === 'kakv')));
$eq('küresel ATV üretici: 2024 dönemi tek kayıt 30.06.2026 (herkese 18 ay), 2025 öncesi yok; 2026 dönemi 2028; 31.03/30.06.2029 hafta sonu → 02.04 / 02.07 (mali tatil teyit notu)', [
    $teKakvU('2024-01-01', '2026-12-31'), $teKakvU('2028-01-01', '2028-12-31'), $teKakvU('2029-01-01', '2029-12-31')],
    [['2026-06-30 2024'], ['2028-03-31 2026 G', '2028-06-30 2026 I'], ['2029-04-02 2027 G', '2029-07-02 2027 I MT']]);

// 7440 sayılı Kanun taksitleri — md. 9/1-b (ilk taksit Haziran 2023, aylık en çok 48), 9/2 (tatil kaydırması), CK 7300 (yalnız 1. taksit 31.07.2023)
$te7440 = array_values(array_filter($teSeed, static fn ($r) => $r['tur'] === 'yapilandirma'));
$eq('7440: seed\'de 43.–48. taksit (Aralık 2026 – Mayıs 2027), kaydırmalar, kitle genel, tür adı, teyit rozeti yok', [
    array_map(static fn ($r) => $r['tarih'] . ' ' . $r['baslik'], $te7440), TK::kitle('yapilandirma'), TK::TURLER['yapilandirma'] ?? null,
    count(array_filter($te7440, static fn ($r) => TK::teyitGerekli($r)))], [[
    '2026-12-31 7440 sayılı Kanun yapılandırması 43. taksit ödemesi',
    '2027-02-01 7440 sayılı Kanun yapılandırması 44. taksit ödemesi',
    '2027-03-01 7440 sayılı Kanun yapılandırması 45. taksit ödemesi',
    '2027-03-31 7440 sayılı Kanun yapılandırması 46. taksit ödemesi',
    '2027-04-30 7440 sayılı Kanun yapılandırması 47. taksit ödemesi',
    '2027-05-31 7440 sayılı Kanun yapılandırması 48. (son) taksit ödemesi',
], 'genel', 'Yapılandırma Taksiti (7440)', 0]);
$eq('7440: metin — 48 taksit, ihlal kuralı (üçten fazla, son taksiti izleyen ay 30 Haziran 2027), deprem ve 120 taksit uyarısı, dayanak; kaydırma notu md. 9/2 (VUK md. 18 değil)', [
    count(array_filter($te7440, static fn ($r) => str_contains($r['aciklama'], '48 taksitle ödeyenlerin') && str_contains($r['aciklama'], 'üçten fazla taksit süresinde ödenmezse')
        && str_contains($r['aciklama'], 'son taksiti izleyen ayın sonuna (30 Haziran 2027)') && str_contains($r['aciklama'], 'Deprem nedeniyle mücbir sebep')
        && str_contains($r['aciklama'], 'daha az taksit seçenlerin ödemeleri bitmiştir') && !str_contains($r['aciklama'], 'VUK md. 18')
        && str_contains($r['kaynak'], '7440 sayılı Kanun md. 9/1-b') && str_contains($r['kaynak'], 'Cumhurbaşkanı Kararı 7300') && mb_strlen($r['aciklama']) <= 1000)),
    array_values(array_map(static fn ($r) => substr($r['tarih'], 0, 7), array_filter($te7440, static fn ($r) => str_contains($r['aciklama'], 'olduğundan süre izleyen ilk iş gününe uzar (7440 s.K. md. 9/2)')))),
    str_contains($te7440[1]['aciklama'] ?? '', 'Kanuni son gün 31 Ocak 2027 (hafta sonu)')], [6, ['2027-02', '2027-03'], true]);
// GİB vergi takvimi (canlı API, sorgu 06.12.2026; 2025 öncesini döndürmüyor): 20.–43. taksitler — numara ve son gün üreticiyle birebir
$te7440Gib = json_decode((string) file_get_contents(__DIR__ . '/gib-takvim-fikstur/takvim-7440-2025-2026.json'), true)['kayitlar'] ?? [];
$te7440U = static fn (string $b, string $s): array => array_map(static fn ($r) => $r['tarih'] . ' ' . (preg_match('/ (\d+)\. /', $r['baslik'], $m) ? $m[1] : '?'),
    array_values(array_filter(App\Core\TakvimUretici::uret($b, $s), static fn ($r) => $r['tur'] === 'yapilandirma')));
$eq('7440 üretici = GİB 2025–2026 (24 taksit, 6 kaydırma dahil: 02.04.2025 bayram, 02.06.2025 Cumartesi …)', [count($te7440Gib),
    $te7440U('2025-01-01', '2026-12-31') === array_map(static fn ($g) => $g['stop'] . ' ' . (int) $g['period'], $te7440Gib)], [24, true]);
$eq('7440 üretici: 48. (son) taksit 31.05.2027; sonrasında kayıt yok (Haziran 2027–2028 boş), Aralık 2026–2027 aralığında 6 kayıt', [
    (static function (): array {
        $r = array_values(array_filter(App\Core\TakvimUretici::uret('2027-06-01', '2028-12-31'), static fn ($r) => $r['tur'] === 'yapilandirma'));
        return $r;
    })(), $te7440U('2026-12-01', '2027-12-31')[5] ?? null, count($te7440U('2026-12-01', '2027-12-31'))], [[], '2027-05-31 48', 6]);

// Kitle süzgeci: filtre, sorgu dizgesi, .ics
$teAktif = TK::active();
$teOtv = TC::filter($teAktif, ['ay' => '', 'tur' => '', 'kitle' => 'otv', 'aktif' => true]);
$teGenel = TC::filter($teAktif, ['ay' => '', 'tur' => '', 'kitle' => 'genel', 'aktif' => true]);
$eq('kitle süzgeci: ÖTV yalnız ÖTV; genel sektörel içermez; toplam korunur', [
    count($teOtv) > 0 && !array_filter($teOtv, static fn ($r) => $r['tur'] !== 'otv'),
    (bool) array_filter($teGenel, static fn ($r) => in_array($r['tur'], ['otv', 'bsmv', 'kkdf', 'oiv', 'dhv', 'konaklama', 'turizm', 'sov', 'gkkp'], true)),
    array_sum(array_map(static fn ($k) => count(TC::filter($teAktif, ['ay' => '', 'tur' => '', 'kitle' => $k, 'aktif' => true])), array_keys(TK::KITLELER))) === count($teAktif),
    TC::query(['ay' => '2026-12', 'tur' => '', 'kitle' => 'finans']), TC::query(['ay' => '', 'tur' => 'kdv', 'kitle' => '', 'gelecek' => true])],
    [true, false, true, '?ay=2026-12&kitle=finans', '?tur=kdv&gelecek=1']);
$teIcs = TK::ics($teOtv, 'ornek.test', 'Takvim');
$eq('.ics kitle süzgeciyle: yalnız ÖTV etkinlikleri', [substr_count($teIcs, 'BEGIN:VEVENT') === count($teOtv), substr_count($teIcs, 'CATEGORIES:ÖTV') === count($teOtv)], [true, true]);

// Sayfa: kitle seçimi, noindex, teyit rozeti ("bugün" sabit: sayfa yalnız bugün ve sonrasını gösterir)
$teSayfa = static function (array $get): string {
    $keep = $_GET;
    $_GET = $get;
    $_SERVER['REQUEST_URI'] = '/beyanname-takvimi';
    $_SERVER['SCRIPT_NAME'] ??= '/index.php';
    set_error_handler(static fn (int $no, string $msg): bool => str_contains($msg, 'header') || str_contains($msg, 'response code'));
    ob_start();
    TC::bugunAyarla('2026-12-14');
    try {
        (new TC())->index(new Request());
    } finally {
        $html = (string) ob_get_clean();
        restore_error_handler();
        $_GET = $keep;
        TC::bugunAyarla(null);
    }
    return $html;
};
$teH = $teSayfa(['kitle' => 'otv']);
$teHTum = $teSayfa([]);
$eq('sayfa: kitle süzgeci seçili, noindex, yalnız ÖTV, .ics bağlantısı süzgeçli', [
    str_contains($teH, '<option value="otv" selected>'), (bool) preg_match('#<meta name="robots" content="noindex#', $teH),
    str_contains($teH, 'KKDF kesinti bildirimi'), str_contains($teH, 'ÖTV (III) sayılı liste beyannamesi'),
    str_contains($teH, 'beyanname-takvimi.ics?kitle=otv&amp;gelecek=1')], [true, true, false, true, true]);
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
$eq('7440: genel süzgeçte görünür, arama "7440 taksit" takvim kaydını bulur', [
    count(array_filter($teGenel, static fn ($r) => $r['tur'] === 'yapilandirma')) === count(array_filter($teAktif, static fn ($r) => $r['tur'] === 'yapilandirma')),
    count(array_filter($teAktif, static fn ($r) => $r['tur'] === 'yapilandirma')) > 0, $teAra('7440 taksit son gün')], [true, true, 'yapilandirma']);

// Migration 0076: veritabanında tüm ek kayıtlar; ikinci çalıştırma eklemez
$teDb = Database::instance();
$teSay = static fn (): int => (int) $teDb->value('SELECT COUNT(*) FROM takvim');
$teOnce = $teSay();
$eq('0076: seed kayıtlarının tümü veritabanında', $teOnce >= count($teSeed) && (int) $teDb->value("SELECT COUNT(*) FROM takvim WHERE tur = 'otv'")
    === count(array_filter($teSeed, static fn ($r) => $r['tur'] === 'otv')), true);
$teMig = require ROOT_PATH . '/database/migrations/0076_takvim_ek_turler.php';
$teMig['up']($teDb);
$eq('0076: ikinci çalıştırma kayıt eklemez', $teSay(), $teOnce);
// Migration 0088 (haberleşme + YAKV): yalnız bu iki türü ekler, panelden düzenlenmiş kayda dokunmaz, idempotent
$teYeni = static fn (): array => $teDb->fetchAll("SELECT id, tarih, baslik, aciklama FROM takvim WHERE tur IN ('haberlesme', 'yakv') ORDER BY id");
$eq('0088: seed\'deki 15 haberleşme + YAKV kaydı veritabanında', count($teYeni()), count($teHab) + count($teYakv));
$teM88 = require ROOT_PATH . '/database/migrations/0088_takvim_yakv_haberlesme.php';
$teIlk = $teYeni()[0];
$teDb->update('takvim', ['tarih' => '2027-01-05', 'aciklama' => 'Panelden düzenlendi'], 'id = :id', ['id' => $teIlk['id']]); // ±15 gün içinde elle değiştirilmiş
$teSil = $teYeni()[1];
$teDb->delete('takvim', 'id = :id', ['id' => $teSil['id']]);
$teOtvOnce = (int) $teDb->value("SELECT COUNT(*) FROM takvim WHERE tur = 'otv'");
$teDb->delete('takvim', "tur = 'otv' AND baslik = ?", [$teBul('ÖTV (III) sayılı liste beyannamesi (Kasım 2026)')['baslik'] ?? '']);
$teM88['up']($teDb);
$teSonra = $teYeni();
$eq('0088: silinen kayıt geri gelir, düzenlenen kayda dokunulmaz (eklenmez de), diğer türler (silinen ÖTV) eklenmez; ikinci çalıştırma eklemez', [
    count($teSonra), (bool) array_filter($teSonra, static fn ($r) => $r['baslik'] === $teSil['baslik'] && $r['tarih'] === $teSil['tarih']),
    $teDb->value('SELECT aciklama FROM takvim WHERE id = ?', [$teIlk['id']]), count(array_filter($teSonra, static fn ($r) => $r['baslik'] === $teIlk['baslik'])),
    (int) $teDb->value("SELECT COUNT(*) FROM takvim WHERE tur = 'otv'") === $teOtvOnce - 1,
    (static function () use ($teM88, $teDb, $teYeni): int { $teM88['up']($teDb); return count($teYeni()); })()],
    [count($teHab) + count($teYakv), true, 'Panelden düzenlendi', 1, true, count($teHab) + count($teYakv)]);
// geri yükle: düzenlenen kayıt ve silinen ÖTV
$teDb->update('takvim', ['tarih' => $teIlk['tarih'], 'aciklama' => $teIlk['aciklama']], 'id = :id', ['id' => $teIlk['id']]);
$teMig['up']($teDb);
$eq('0088 testi sonrası takvim eski sayıda', $teSay(), $teOnce);
// Migration 0089 (küresel ATV): yalnız kakv ekler, panelden düzenlenmiş kayda dokunmaz, başka türü (YAKV) geri getirmez, idempotent
$teKk = static fn (): array => $teDb->fetchAll("SELECT id, tarih, baslik, aciklama FROM takvim WHERE tur = 'kakv' ORDER BY id");
$eq('0089: seed\'deki 2 küresel ATV kaydı veritabanında', array_column($teKk(), 'tarih'), array_column($teKakv, 'tarih'));
$teM89 = require ROOT_PATH . '/database/migrations/0089_takvim_kakv.php';
[$teKIlk, $teKSil] = $teKk();
$teDb->update('takvim', ['tarih' => '2027-04-12', 'aciklama' => 'Panelden düzenlendi'], 'id = :id', ['id' => $teKIlk['id']]); // ±15 gün içinde (ör. sirkülerle uzatıldı)
$teDb->delete('takvim', 'id = :id', ['id' => $teKSil['id']]);
$teYakvSil = $teDb->fetchAll("SELECT id FROM takvim WHERE tur = 'yakv' ORDER BY id")[0]['id'] ?? 0;
$teYakvRow = $teDb->fetchAll('SELECT tarih, baslik, aciklama, tur, arac_slug, kaynak, sort_order, is_active, created_at, updated_at FROM takvim WHERE id = ?', [$teYakvSil])[0] ?? [];
$teDb->delete('takvim', 'id = :id', ['id' => $teYakvSil]);
$teM89['up']($teDb);
$teKSonra = $teKk();
$eq('0089: silinen kayıt geri gelir, düzenlenen kayda dokunulmaz, silinen YAKV geri gelmez; ikinci çalıştırma eklemez', [
    count($teKSonra), (bool) array_filter($teKSonra, static fn ($r) => $r['baslik'] === $teKSil['baslik'] && $r['tarih'] === $teKSil['tarih']),
    $teDb->value('SELECT aciklama FROM takvim WHERE id = ?', [$teKIlk['id']]), (int) $teDb->value("SELECT COUNT(*) FROM takvim WHERE tur = 'yakv'"),
    (static function () use ($teM89, $teDb, $teKk): int { $teM89['up']($teDb); return count($teKk()); })()],
    [2, true, 'Panelden düzenlendi', count($teYakv) - 1, 2]);
$teDb->update('takvim', ['tarih' => $teKIlk['tarih'], 'aciklama' => $teKIlk['aciklama']], 'id = :id', ['id' => $teKIlk['id']]);
if ($teYakvRow) {
    $teDb->insert('takvim', $teYakvRow);
}
$eq('0089 testi sonrası takvim eski sayıda', $teSay(), $teOnce);
// Migration 0090 (7440 taksitleri): yalnız yapilandirma ekler, panelden düzenlenmiş kayda dokunmaz, başka türü (KAKV) geri getirmez, idempotent
$teY = static fn (): array => $teDb->fetchAll("SELECT id, tarih, baslik, aciklama FROM takvim WHERE tur = 'yapilandirma' ORDER BY tarih, id");
$eq('0090: seed\'deki 6 taksit kaydı veritabanında', array_column($teY(), 'tarih'), array_column($te7440, 'tarih'));
$teM90 = require ROOT_PATH . '/database/migrations/0090_takvim_7440.php';
$teYKayit = $teY();
[$teYIlk, $teYSil] = [$teYKayit[0], $teYKayit[5]];
$teDb->update('takvim', ['tarih' => '2027-01-04', 'aciklama' => 'Panelden düzenlendi'], 'id = :id', ['id' => $teYIlk['id']]); // ±15 gün içinde
$teDb->delete('takvim', 'id = :id', ['id' => $teYSil['id']]);
$teKakvSil = $teDb->fetchAll("SELECT id FROM takvim WHERE tur = 'kakv' ORDER BY id")[0]['id'] ?? 0;
$teKakvRow = $teDb->fetchAll('SELECT tarih, baslik, aciklama, tur, arac_slug, kaynak, sort_order, is_active, created_at, updated_at FROM takvim WHERE id = ?', [$teKakvSil])[0] ?? [];
$teDb->delete('takvim', 'id = :id', ['id' => $teKakvSil]);
$teM90['up']($teDb);
$teYSonra = $teY();
$eq('0090: silinen 48. taksit geri gelir, düzenlenen 43. taksite dokunulmaz, silinen KAKV geri gelmez; ikinci çalıştırma eklemez', [
    count($teYSonra), (bool) array_filter($teYSonra, static fn ($r) => $r['baslik'] === $teYSil['baslik'] && $r['tarih'] === '2027-05-31'),
    $teDb->value('SELECT aciklama FROM takvim WHERE id = ?', [$teYIlk['id']]), (int) $teDb->value("SELECT COUNT(*) FROM takvim WHERE tur = 'kakv'"),
    (static function () use ($teM90, $teDb, $teY): int { $teM90['up']($teDb); return count($teY()); })()],
    [6, true, 'Panelden düzenlendi', count($teKakv) - 1, 6]);
$teDb->update('takvim', ['tarih' => $teYIlk['tarih'], 'aciklama' => $teYIlk['aciklama']], 'id = :id', ['id' => $teYIlk['id']]);
if ($teKakvRow) {
    $teDb->insert('takvim', $teKakvRow);
}
$eq('0090 testi sonrası takvim eski sayıda', $teSay(), $teOnce);
TK::flush();
