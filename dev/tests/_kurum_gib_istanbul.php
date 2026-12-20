<?php
declare(strict_types=1);

/**
 * İstanbul vergi daireleri GİB İstanbul adres-telefon rehberiyle eşitlenmesi: içerik dosyası, yeni kurulum veritabanı ve migration 0132.
 *  - İçerik: taşınan dairenin adresi/ilçesi/santrali, rehberden eklenen servis numarası, düzeltilen birim adları, kaynak bağlantısı.
 *  - Migration: örnek kurumlar eski hâline döndürülüp 0132 koşturulunca içerik dosyasıyla aynı sonuç; ikinci koşu değişiklik yapmaz;
 *    panelden değiştirilmiş alan ve satıra dokunmaz, not düşer.
 * dev/test-araclar.php yükler; $eq kullanılabilir. Kanal örneği: MUHASEBE_TEST_KANAL=k8 TEST_DOSYA=_kurum_gib_istanbul
 */

use App\Core\Database;
use App\Core\KurumRehberi as GiKR;

$giDb = Database::instance();
$giMig = require ROOT_PATH . '/database/migrations/0132_istanbul_vergi_daireleri_gib_rehberi.php';
$giVeri = ($giMig['veri'])();
$giBuild = GiKR::build();
$giDosya = [];
foreach ($giBuild['kurumlar'] as $k) {
    $giDosya[$k['ad']] = $k + ['numaralar' => []];
}
foreach ($giBuild['numaralar'] as $n) {
    foreach ($giDosya as $ad => $k) {
        if ($k['id'] === $n['kurum_id']) {
            $giDosya[$ad]['numaralar'][] = $n;
            break;
        }
    }
}
$giTel = static fn (array $nums): array => array_values(array_unique(array_map(static fn ($n) => $n['birim'] . '|' . $n['telefon'] . '|' . $n['dahili'], $nums)));

// ---------------------------------------------------------------- içerik dosyası
$giBay = $giDosya['Bayrampaşa Vergi Dairesi'];
$eq('GİB rehberi: Bayrampaşa VD Esenler binasında, santral/faks yeni bina', [$giBay['adres'], $giBay['ilce'],
    in_array('Santral|0212 440 81 00|', $giTel($giBay['numaralar']), true), in_array('Faks|0212 440 80 91|', $giTel($giBay['numaralar']), true),
    in_array('Santral|0212 453 82 00|', $giTel($giBay['numaralar']), true)],
    ['Oruç Reis Mahallesi Tekstilciler Caddesi No:23 Esenler/İstanbul', 'Esenler', true, true, false]);
$eq('GİB rehberi: Başakşehir VD servis telefonları eklendi, birim adı düzeltildi', [
    in_array('İcra Servisi|0212 692 13 27|', $giTel($giDosya['Başakşehir Vergi Dairesi']['numaralar']), true),
    count(array_filter($giBuild['numaralar'], static fn ($n) => preg_match('/İvra|Verilendirme|Süpervizöt|İnveleme|^KAV|Kdv-Ötv/u', $n['birim']) === 1))],
    [true, 0]);
// 0134: aynı birim adıyla iki santral satırı birleşti (GİB'inki kalır); aynı numaralı "Müdür" doğrudan hattı durur
$eq('GİB rehberi: Yeditepe VD santrali GİB değeriyle birleşti, Müdür doğrudan hattı korunur', [
    in_array('Santral|0212 453 82 11|', $giTel($giDosya['Yeditepe Veraset ve Harçlar Vergi Dairesi']['numaralar']), true),
    in_array('Müdür|0212 453 82 11|', $giTel($giDosya['Yeditepe Veraset ve Harçlar Vergi Dairesi']['numaralar']), true),
    in_array('Santral|0212 453 82 00|', $giTel($giDosya['Yeditepe Veraset ve Harçlar Vergi Dairesi']['numaralar']), true)], [false, true, true]);
$eq('GİB rehberi: kaynak bağlantısı istanbul.gib.gov.tr, sayfada tıklanır', [
    GiKR::kaynakParcala($giDosya['Kadıköy Vergi Dairesi']['kaynak'])[0]['url'] ?? null,
    GiKR::resmiAdresMi(GiKR::kaynakParcala($giDosya['Kadıköy Vergi Dairesi']['kaynak'])[0]['url'] ?? null),
    count(GiKR::kaynakParcala($giDosya['Kadıköy Vergi Dairesi']['kaynak']))],
    ['https://istanbul.gib.gov.tr/iletisim/adres-ve-telefon-bilgileri?il=34&katman=Vergi+Daireleri&vdKod=KADIK%C3%96Y+VERG%C4%B0+DA%C4%B0RES%C4%B0+M%C3%9CD.', true, 2]);
$eq('GİB rehberi: kaynak alanı 300 karakteri aşmaz', max(array_map(static fn ($k) => mb_strlen((string) $k['kaynak']), $giBuild['kurumlar'])) <= 300, true);

// ---------------------------------------------------------------- migration verisi = içerik dosyası (yeni değerler)
$giUyumsuz = [];
foreach ($giVeri as $ad => [$tur, $alanlar, $guncelle, $ekle]) {
    $k = $giDosya[$ad] ?? null;
    if (!$k) {
        $giUyumsuz[] = "{$ad}: dosyada yok";
        continue;
    }
    foreach ($alanlar as $alan => [, $yeni]) {
        if ($k[$alan] !== $yeni) {
            $giUyumsuz[] = "{$ad} {$alan}";
        }
    }
    $t = $giTel($k['numaralar']);
    foreach ($guncelle as [$birim, , $yeni]) {
        if (!in_array("{$birim}|{$yeni}|", $t, true)) {
            $giUyumsuz[] = "{$ad} {$birim} {$yeni}";
        }
    }
    foreach ($ekle as [$birim, $tel, $dah]) {
        if (!in_array("{$birim}|{$tel}|{$dah}", $t, true)) {
            $giUyumsuz[] = "{$ad} {$birim} {$tel} {$dah}";
        }
    }
}
$eq('0132 verisi içerik dosyasıyla aynı', $giUyumsuz, []);

// ---------------------------------------------------------------- migration: eski hâlden içerik dosyasına
$giOrnek = ['Bayrampaşa Vergi Dairesi', 'Sarıyer Vergi Dairesi', 'Başakşehir Vergi Dairesi', 'Beşiktaş Vergi Dairesi', 'Büyük Mükellefler Vergi Dairesi', 'İstanbul Defterdarlığı'];
$giNotSay = static fn (): int => (int) $giDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0132:%'");
$giDurum = static function () use ($giDb, $giOrnek): array {
    $out = [];
    foreach ($giOrnek as $ad) {
        $k = $giDb->fetch('SELECT id, adres, ilce, kaynak FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        $n = $giDb->fetchAll('SELECT birim, telefon, dahili FROM kurum_numaralari WHERE kurum_id = ? ORDER BY sort_order, id', [$k['id']]);
        $out[$ad] = [$k['adres'], $k['ilce'], $k['kaynak'], array_map(static fn ($r) => "{$r['birim']}|{$r['telefon']}|{$r['dahili']}", $n)];
    }
    return $out;
};
// Eski hâle döndürme: alanlar eski değere, güncellenen satırlar eski numaraya, eklenen satırlar silinir
$giEskiyeDon = static function () use ($giDb, $giOrnek, $giVeri): void {
    foreach ($giOrnek as $ad) {
        [, $alanlar, $guncelle, $ekle] = $giVeri[$ad];
        $id = (int) $giDb->value('SELECT id FROM kurumlar WHERE ad = ? AND il = ?', [$ad, 'İstanbul']);
        foreach ($alanlar as $alan => [$eski]) {
            $giDb->update('kurumlar', [$alan => $eski], 'id = :id', ['id' => $id]);
        }
        foreach ($guncelle as [$birim, $eski, $yeni]) {
            $giDb->query('UPDATE kurum_numaralari SET telefon = ? WHERE kurum_id = ? AND birim = ? AND telefon = ?', [$eski, $id, $birim, $yeni]);
        }
        foreach ($ekle as [$birim, $tel, $dah]) {
            $giDb->query('DELETE FROM kurum_numaralari WHERE kurum_id = ? AND birim = ? AND telefon = ? AND dahili = ?', [$id, $birim, $tel, $dah]);
        }
    }
};
$giOnce = $giDurum();
$giNot0 = $giNotSay();
try {
    $giEskiyeDon();
    $eq('0132 öncesi: Bayrampaşa eski adreste', $giDb->value('SELECT adres FROM kurumlar WHERE ad = ?', ['Bayrampaşa Vergi Dairesi']), 'Akşemsettin Mah. Adnan Menderes Bul. No:56 Fatih/İstanbul');
    ($giMig['up'])($giDb);
    $eq('0132: eski kurulum içerik dosyasıyla aynı sonuca varır, not düşmez', [$giDurum(), $giNotSay()], [$giOnce, $giNot0]);
    ($giMig['up'])($giDb);
    $eq('0132 idempotent: ikinci koşu değişiklik yapmaz', [$giDurum(), $giNotSay()], [$giOnce, $giNot0]);

    // Panel düzenlemesi: adres ve santral satırı elle değiştirilmişse korunur, not düşer; panelde silinmemiş eklemeler yine yapılır
    $giEskiyeDon();
    $giBayId = (int) $giDb->value('SELECT id FROM kurumlar WHERE ad = ?', ['Bayrampaşa Vergi Dairesi']);
    $giDb->update('kurumlar', ['adres' => 'Panelden yazılmış adres'], 'id = :id', ['id' => $giBayId]);
    $giDb->query("UPDATE kurum_numaralari SET birim = 'Santral (panel)' WHERE kurum_id = ? AND birim = 'Santral' AND telefon = '0212 453 82 00'", [$giBayId]);
    ($giMig['up'])($giDb);
    $eq('0132: panelden değiştirilmiş adres ve santral satırı korunur, iki not düşer, ilçe ve faks yine güncellenir', [
        $giDb->value('SELECT adres FROM kurumlar WHERE id = ?', [$giBayId]), $giDb->value('SELECT ilce FROM kurumlar WHERE id = ?', [$giBayId]),
        (int) $giDb->value("SELECT COUNT(*) FROM kurum_numaralari WHERE kurum_id = ? AND telefon = '0212 453 82 00'", [$giBayId]),
        (int) $giDb->value("SELECT COUNT(*) FROM kurum_numaralari WHERE kurum_id = ? AND telefon = '0212 440 80 91'", [$giBayId]),
        $giNotSay() - $giNot0],
        ['Panelden yazılmış adres', 'Esenler', 1, 1, 2]);
    ($giMig['up'])($giDb);
    $eq('0132: aynı not ikinci kez düşmez', $giNotSay() - $giNot0, 2);
} finally {
    // İlk hâle dönüş: içerik dosyasındaki değerler
    $giBayId = (int) $giDb->value('SELECT id FROM kurumlar WHERE ad = ?', ['Bayrampaşa Vergi Dairesi']);
    $giDb->query("UPDATE kurum_numaralari SET birim = 'Santral', telefon = '0212 440 81 00' WHERE kurum_id = ? AND birim = 'Santral (panel)'", [$giBayId]);
    $giEskiyeDon();
    ($giMig['up'])($giDb);
    $giDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0132:%'");
    App\Core\Cache::forget('kurum_rehberi');
}
$eq('0132 testi sonrası veritabanı ilk hâlinde', $giDurum(), $giOnce);
