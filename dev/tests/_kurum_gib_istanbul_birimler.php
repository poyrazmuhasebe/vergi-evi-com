<?php
declare(strict_types=1);

/**
 * GİB İstanbul adres-telefon rehberinin ikinci uygulaması (migration 0134):
 *  - İçerik: vergi dairesi dışındaki Defterdarlık birimleri (tür defterdarlik) ve Kocamustafapaşa VD dizinin sonunda; kişisel veri yok;
 *    kaynak istanbul.gib.gov.tr; aynı birim adındaki eski/GİB satırları birleşmiş, birden çok eski satırlı santral listeleri duruyor.
 *  - Migration verisi = içerik dosyası (yeni kurumlar alan alan, güncellenen ve birleştirilen satırlar).
 *  - Migration: örnek kurumlar eski hâle döndürülüp 0134 koşturulunca ilk hâl; ikinci koşu değişiklik yapmaz; panelden değiştirilmiş satıra
 *    ve aynı adla panelden eklenmiş kuruma dokunmaz, birer not düşer (ikinci koşuda tekrar düşmez).
 * dev/test-araclar.php yükler; $eq kullanılabilir. Kanal örneği: MUHASEBE_TEST_KANAL=k8 TEST_DOSYA=_kurum_gib_istanbul_birimler
 */

use App\Core\Database;
use App\Core\KurumRehberi as GbKR;

$gbDb = Database::instance();
$gbMig = require ROOT_PATH . '/database/migrations/0134_gib_istanbul_rehberi_birimler_ve_birlestirme.php';
$gbVeri = ($gbMig['veri'])();
$gbBuild = GbKR::build();
$gbKurum = [];
foreach ($gbBuild['kurumlar'] as $k) {
    $gbKurum[$k['ad']] = $k + ['numaralar' => []];
}
$gbAdById = array_column($gbBuild['kurumlar'], 'ad', 'id');
foreach ($gbBuild['numaralar'] as $n) {
    $gbKurum[$gbAdById[$n['kurum_id']]]['numaralar'][] = $n;
}
$gbSatir = static fn (array $nums): array => array_map(static fn ($n) => $n['birim'] . '|' . $n['telefon'] . '|' . $n['dahili'], $nums);
$gbBn = static fn (string $s): string => trim((string) preg_replace(['/\b(servisi|servis)\b/u', '/\s+/u'], ['', ' '], GbKR::norm($s)));
$gbRakam = static fn (string $s): string => (string) preg_replace('/\D/', '', $s);

// ---------------------------------------------------------------- içerik dosyası
// Yalnız İstanbul: diğer illerin defterdarlık birimleri il dosyalarından gelir (_kurum_gib_iller), dizinin daha sonunda
$gbIst = array_values(array_filter($gbBuild['kurumlar'], [GbKR::class, 'dizindeMi']));
$gbDef = array_values(array_filter($gbIst, static fn ($k) => $k['tur'] === 'defterdarlik'));
$gbKmp = $gbKurum['Kocamustafapaşa Vergi Dairesi'] ?? null;
$gbDigerMax = max(array_map(static fn ($k) => $k['sort_order'], array_filter($gbIst, static fn ($k) => $k['tur'] !== 'defterdarlik' && $k['ad'] !== 'Kocamustafapaşa Vergi Dairesi')));
$eq('GİB birimleri: 91 Defterdarlık birimi ve Kocamustafapaşa VD dizinin sonunda', [
    count($gbDef), isset(GbKR::TURLER['defterdarlik']), $gbKmp['kod'] ?? null, $gbKmp['aciklama'] ?? null, $gbKmp['tur'] ?? null,
    min(array_column($gbDef, 'sort_order')) > $gbDigerMax, ($gbKmp['sort_order'] ?? 0) === max(array_column($gbIst, 'sort_order')),
    $gbSatir($gbKmp['numaralar'] ?? [])],
    [91, true, '034273', 'Tasfiye hâlinde', 'vergi_dairesi', true, true, ['Santral|0212 453 82 00|']]);
$eq('GİB birimleri: dosya sırası korunur (uygulama denetim → takdir komisyonları 1..24 → … → saymanlıklar)', [
    $gbDef[0]['ad'], $gbDef[12]['ad'], $gbDef[21]['ad'], $gbDef[35]['ad'], end($gbDef)['ad']],
    ['Avcılar Uygulama Denetim Müdürlüğü', '1 No\'lu Daimi Takdir Komisyonu', '10 No\'lu Daimi Takdir Komisyonu', '24 No\'lu Daimi Takdir Komisyonu',
        'Yıldız Teknik Üniversitesi Döner Sermaye Saymanlık Müdürlüğü']);
$gbYeni = [...$gbDef, $gbKmp];
$gbYeniNum = array_merge(...array_map(static fn ($k) => $gbKurum[$k['ad']]['numaralar'], $gbYeni));
$gbSorun = [];
foreach ($gbYeni as $k) {
    $url = GbKR::kaynakParcala($k['kaynak'])[0]['url'] ?? null;
    if ($k['il'] !== 'İstanbul' || $k['ilce'] === '' || !str_ends_with($k['adres'], $k['ilce'] . '/İstanbul') && !str_ends_with($k['adres'], '/İstanbul')
        || $k['kaynak_turu'] !== 'resmi' || !str_starts_with((string) $url, 'https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34')
        || !GbKR::resmiAdresMi($url) || mb_strlen($k['kaynak']) > 300 || !$gbKurum[$k['ad']]['numaralar']) {
        $gbSorun[] = $k['ad'];
    }
}
$eq('GİB birimleri: il İstanbul, ilçe dolu, adres GİB yazımıyla, kaynak istanbul.gib.gov.tr (≤300), en az bir numara', $gbSorun, []);
$eq('GİB birimleri: kişisel veri yok (kişi unvanı, cep numarası, gizli satır yok), telefon biçimi doğru', [
    array_values(array_filter($gbYeniNum, static fn ($n) => preg_match('/\b(bey|hanım|bay|bayan)\b/iu', $n['birim']) === 1 || str_starts_with($n['telefon'], '05')
        || $n['gizli'] !== 0 || preg_match('/^0\d{3} \d{3} \d{2} \d{2}$/', $n['telefon']) !== 1)),
    count(array_filter($gbYeni, static fn ($k) => preg_match('/\b(bey|hanım)\b/iu', $k['ad'] . ' ' . $k['adres']) === 1))],
    [[], 0]);
$eq('GİB birimleri: birim adı yazım düzeltmeleri, yarım numara ve olası yazım hatası eklenmedi', [
    count(array_filter($gbYeniNum, static fn ($n) => preg_match('/İnveleme|Matbalar|\w-\d/u', $n['birim']) === 1)),
    $gbKurum['İdari ve Mali İşler Müdürlüğü']['ad'] ?? null, isset($gbKurum['Strateji Müdürlüğü (1)']), isset($gbKurum['İstanbul Kurumlar Saymanlık Müdürlüğü']),
    in_array('0212 454 83 69', array_column($gbYeniNum, 'telefon'), true), count(array_filter($gbYeniNum, static fn ($n) => str_contains($n['telefon'], '?')))],
    [0, 'İdari ve Mali İşler Müdürlüğü', false, false, false, 0]);
$eq('GİB birimleri: Mecidiyeköy Uygulama Denetim Müdürlüğü servisleri (izaha davet, yoklama)', array_slice($gbSatir($gbKurum['Mecidiyeköy Uygulama Denetim Müdürlüğü']['numaralar']), 0, 4),
    ['Santral|0212 212 45 41|', 'Sekreter|0212 212 45 41|3010', 'Yoklama 1|0212 212 45 41|3111', 'Yoklama 2|0212 212 45 41|3112']);

// Birleştirme kuralı içerikte: aynı (normalize) birim adında tek eski satır + GİB satırı → yalnız GİB'inki; birden çok eski satırlı grup durur
$gbBes = $gbSatir($gbKurum['Beşiktaş Vergi Dairesi']['numaralar']);
$gbBc = $gbKurum['Büyükçekmece Vergi Dairesi']['numaralar'];
$eq('GİB birleştirme: Beşiktaş özlük/sekreter GİB dahilisiyle, müdür ve eski santral listesi duruyor; dahili satırına santral eklendi', [
    in_array('Sekreter|0212 217 01 37|', $gbBes, true), in_array('Sekreter|0212 212 45 41|3005', $gbBes, true), in_array('Müdür|0212 217 01 37|', $gbBes, true),
    in_array('Santral|0212 266 20 29|', $gbBes, true), in_array('Vergilendirme 1 Servisi|0212 212 45 41|3075', $gbBes, true), in_array('Vergilendirme 1 Servisi||3075', $gbBes, true)],
    [false, true, true, true, true, false]);
$eq('GİB birleştirme: Büyükçekmece kaymalı PDF satırları GİB dahilisiyle resmî oldu, kaymalı müdür satırı (GİB rehberinde müdür yok) derleme kaldı', [
    array_values(array_map(static fn ($n) => [$n['dahili'], $n['kaynak_turu'], $n['aciklama']], array_filter($gbBc, static fn ($n) => $n['birim'] === 'İcra Servisi'))),
    array_values(array_map(static fn ($n) => $n['kaynak_turu'], array_filter($gbBc, static fn ($n) => $n['birim'] === 'Müdür')))],
    [[['118', 'resmi', '']], ['resmi', 'derleme']]);

// ---------------------------------------------------------------- migration verisi = içerik dosyası
$gbUyumsuz = [];
foreach ($gbVeri['kurumlar'] as [$ad, $tur, $ilce, $kod, $adres, $aciklama, $sira, $kaynak, $numaralar]) {
    $k = $gbKurum[$ad] ?? null;
    if (!$k || [$k['tur'], $k['ilce'], $k['kod'], $k['adres'], $k['aciklama'], $k['sort_order'], $k['kaynak'], $k['eposta'], $k['web'], $k['il']]
        !== [$tur, $ilce, $kod, $adres, $aciklama, $sira, $kaynak, '', '', 'İstanbul']
        // Derlemeden birleşen numaralar (doğrulanmamış, 0135) karşılaştırmaya girmez
        || $gbSatir(array_filter($k['numaralar'], static fn ($n) => $n['kaynak_turu'] === 'resmi')) !== array_map(static fn ($n) => implode('|', $n), $numaralar)) {
        $gbUyumsuz[] = $ad;
    }
}
foreach ($gbVeri['guncelle'] as $ad => $satirlar) {
    foreach ($satirlar as [$birim, $eTel, $eDah, $yTel, $yDah]) {
        if (!in_array("{$birim}|{$yTel}|{$yDah}", $gbSatir($gbKurum[$ad]['numaralar']), true)) {
            $gbUyumsuz[] = "{$ad} {$birim} {$yTel} {$yDah}";
        }
    }
}
foreach ($gbVeri['birlestir'] as $ad => $satirlar) {
    foreach ($satirlar as [$birim, $tel, $dah, $gib]) {
        $gibAnahtar = array_map(static fn ($g) => $gbRakam($g[0]) . '/' . $gbRakam($g[1]), $gib);
        $kalan = array_filter($gbKurum[$ad]['numaralar'], static fn ($n) => $gbBn($n['birim']) === $gbBn($birim)
            && in_array($gbRakam($n['telefon']) . '/' . $gbRakam($n['dahili']), $gibAnahtar, true));
        if (in_array("{$birim}|{$tel}|{$dah}", $gbSatir($gbKurum[$ad]['numaralar']), true) || !$kalan) {
            $gbUyumsuz[] = "{$ad} {$birim} {$tel} {$dah}";
        }
    }
}
$eq('0134 verisi içerik dosyasıyla aynı (92 kurum, 63 güncelleme, 44 birleştirme)', [$gbUyumsuz, count($gbVeri['kurumlar']),
    array_sum(array_map('count', $gbVeri['guncelle'])), array_sum(array_map('count', $gbVeri['birlestir']))], [[], 92, 63, 44]);

// ---------------------------------------------------------------- migration: eski hâlden içerik dosyasına
$gbOrnek = ['Beşiktaş Vergi Dairesi', 'Büyükçekmece Vergi Dairesi', 'Hocapaşa Vergi Dairesi', 'Yeditepe Veraset ve Harçlar Vergi Dairesi', 'Halkalı Vergi Dairesi', 'Beyoğlu Vergi Dairesi'];
$gbOrnekYeni = ['Mecidiyeköy Uygulama Denetim Müdürlüğü', '1 No\'lu Daimi Takdir Komisyonu', 'Strateji Müdürlüğü', 'Yıldız Teknik Üniversitesi Döner Sermaye Saymanlık Müdürlüğü', 'Kocamustafapaşa Vergi Dairesi'];
$gbKayma = 'PDF tablosu kaymalı; servis–dahili eşleşmesi doğrulanmadı';
$gbNotSay = static fn (): int => (int) $gbDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0134:%'");
$gbDurum = static function () use ($gbDb, $gbOrnek, $gbOrnekYeni): array {
    $out = [];
    foreach ([...$gbOrnek, ...$gbOrnekYeni] as $ad) {
        $k = $gbDb->fetch('SELECT id, ad, tur, il, ilce, kod, adres, eposta, web, aciklama, kaynak_turu, kaynak, is_active, sort_order FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        if (!$k) {
            $out[$ad] = null;
            continue;
        }
        $n = $gbDb->fetchAll('SELECT birim, telefon, dahili, aciklama, kaynak_turu, gizli FROM kurum_numaralari WHERE kurum_id = ? ORDER BY sort_order, id', [$k['id']]);
        unset($k['id']);
        $out[$ad] = [$k, array_map(static fn ($r) => implode('|', $r), $n)];
    }
    return $out;
};
// Eski hâle döndürme: güncellenen satırlar eski değere (derlemeden çıkanlar derlemeye), birleştirilen eski satırlar geri, yeni kurumlar silinir
$gbEskiyeDon = static function () use ($gbDb, $gbOrnek, $gbOrnekYeni, $gbVeri, $gbKayma): void {
    foreach ($gbOrnek as $ad) {
        $id = (int) $gbDb->value('SELECT id FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        foreach ($gbVeri['guncelle'][$ad] ?? [] as $s) {
            [$birim, $eTel, $eDah, $yTel, $yDah] = $s;
            $gbDb->query('UPDATE kurum_numaralari SET telefon = ?, dahili = ?' . (!empty($s[5]) ? ", kaynak_turu = 'derleme', aciklama = ?" : '')
                . ' WHERE kurum_id = ? AND birim = ? AND telefon = ? AND dahili = ?', [$eTel, $eDah, ...(!empty($s[5]) ? [$gbKayma] : []), $id, $birim, $yTel, $yDah]);
        }
        foreach ($gbVeri['birlestir'][$ad] ?? [] as [$birim, $tel, $dah]) {
            $gbDb->insert('kurum_numaralari', ['kurum_id' => $id, 'birim' => $birim, 'telefon' => $tel, 'dahili' => $dah, 'aciklama' => '', 'kaynak_turu' => 'resmi',
                'gizli' => 0, 'sort_order' => 5, 'updated_at' => Database::now()]);
        }
    }
    foreach ($gbOrnekYeni as $ad) {
        $id = (int) $gbDb->value('SELECT id FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        $gbDb->query('DELETE FROM kurum_numaralari WHERE kurum_id = ?', [$id]);
        $gbDb->query('DELETE FROM kurumlar WHERE id = ?', [$id]);
    }
};
$gbOnce = $gbDurum();
$gbNot0 = $gbNotSay();
$gbHalkali = (int) $gbDb->value('SELECT id FROM kurumlar WHERE ad = ?', ['Halkalı Vergi Dairesi']);
try {
    $eq('0134 öncesi (yeni kurulum): yeni kurumlar ve birleşmiş satırlar veritabanında', [count(array_filter($gbOnce)), $gbOnce['Kocamustafapaşa Vergi Dairesi'][0]['sort_order'] ?? null,
        (int) $gbDb->value("SELECT COUNT(*) FROM kurumlar WHERE tur = 'defterdarlik' AND il = 'İstanbul'")], [11, $gbKmp['sort_order'], 91]);
    $gbEskiyeDon();
    $eq('0134 öncesi: Halkalı sicil eski numarada, Kocamustafapaşa yok', [
        (int) $gbDb->value("SELECT COUNT(*) FROM kurum_numaralari WHERE kurum_id = ? AND birim = 'Sicil Servisi' AND telefon = '0212 692 12 71'", [$gbHalkali]),
        $gbDb->value('SELECT id FROM kurumlar WHERE ad = ?', ['Kocamustafapaşa Vergi Dairesi'])], [1, null]);
    ($gbMig['up'])($gbDb);
    $eq('0134: eski kurulum içerik dosyasıyla aynı sonuca varır, not düşmez', [$gbDurum(), $gbNotSay()], [$gbOnce, $gbNot0]);
    ($gbMig['up'])($gbDb);
    $eq('0134 idempotent: ikinci koşu değişiklik yapmaz', [$gbDurum(), $gbNotSay()], [$gbOnce, $gbNot0]);

    // Panel düzenlemesi: güncellenecek satırın birim adı değişmiş, yeni kurumun adıyla başka türde kurum panelden eklenmiş → dokunulmaz, iki not
    $gbEskiyeDon();
    $gbDb->query("UPDATE kurum_numaralari SET birim = 'Sicil (panel)' WHERE kurum_id = ? AND birim = 'Sicil Servisi' AND telefon = '0212 692 12 71'", [$gbHalkali]);
    $gbPanelKurum = (int) $gbDb->insert('kurumlar', ['ad' => 'Strateji Müdürlüğü', 'tur' => 'diger', 'il' => 'İstanbul', 'is_active' => 1, 'sort_order' => 9999]);
    ($gbMig['up'])($gbDb);
    $eq('0134: panelden değiştirilmiş satır ve aynı adla panelden eklenmiş kurum korunur, iki not düşer, diğer işler yine yapılır', [
        (int) $gbDb->value("SELECT COUNT(*) FROM kurum_numaralari WHERE kurum_id = ? AND birim = 'Sicil (panel)' AND telefon = '0212 692 12 71'", [$gbHalkali]),
        (int) $gbDb->value("SELECT COUNT(*) FROM kurumlar WHERE ad = 'Strateji Müdürlüğü'"),
        (int) $gbDb->value("SELECT COUNT(*) FROM kurum_numaralari WHERE kurum_id = ?", [$gbPanelKurum]),
        $gbDurum()['Mecidiyeköy Uygulama Denetim Müdürlüğü'], $gbDurum()['Beşiktaş Vergi Dairesi'], $gbNotSay() - $gbNot0],
        [1, 1, 0, $gbOnce['Mecidiyeköy Uygulama Denetim Müdürlüğü'], $gbOnce['Beşiktaş Vergi Dairesi'], 2]);
    ($gbMig['up'])($gbDb);
    $eq('0134: aynı not ikinci kez düşmez', $gbNotSay() - $gbNot0, 2);
} finally {
    // İlk hâle dönüş: panel değişiklikleri geri alınır, eski hâlden 0134 koşturulur
    $gbDb->query("UPDATE kurum_numaralari SET birim = 'Sicil Servisi' WHERE kurum_id = ? AND birim = 'Sicil (panel)'", [$gbHalkali]);
    $gbDb->query("DELETE FROM kurumlar WHERE ad = 'Strateji Müdürlüğü' AND tur = 'diger'");
    $gbEskiyeDon();
    ($gbMig['up'])($gbDb);
    $gbDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0134:%'");
    App\Core\Cache::forget('kurum_rehberi');
}
$eq('0134 testi sonrası veritabanı ilk hâlinde', $gbDurum(), $gbOnce);
