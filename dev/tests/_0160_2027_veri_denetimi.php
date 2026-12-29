<?php
declare(strict_types=1);

/**
 * Göç 0160 (2027 veri denetimi): kodla eşit eski metin güncellenir, panel metni ve elle yazılmış not korunur, değer ve durum değişmez,
 * ikinci koşu aynı sonucu verir. Noter sayfası 2027'de resmî taşınmaz satışı sınırı girilene kadar 2026 sınırını kullandığını yazar.
 * dev/test-araclar.php tarafından yüklenir; $eq kullanılabilir.
 */

use App\Core\Database;
use App\Core\Tax;

$vdDb = Database::instance();
$vdUp = (require ROOT_PATH . '/database/migrations/0160_2027_veri_denetimi.php')['up'];
$vdEskiNot = '2027 Noterlik Ücret Tarifesi (RG 23.12.2026/33469). Noter harçlarıyla birlikte yayına alın. Taşınmaz satışı alt/üst sınırı (500–4.000) tarifede yazmıyor, 1512 md. 61/A\'ya göre doğrulayın';
$vdSlug = ['dava-harci-hesaplama' => '3.600 TL', 'dogum-izni-hesaplama' => '2.000 TL', 'esnaf-muafiyeti-kontrol' => '%1,5', 'gecici-vergi-hesaplama' => '20261218-7.htm',
    'kdv-beyannamesi-hesaplama' => '20261224-16.pdf', 'kdv2-sorumlu-sifatiyla-hesaplama' => 'Curaçao', 'noter-ucreti-hesaplama' => 'tarifede yazmıyor', 'stopaj-hesaplama' => 'Curaçao'];
$vdDb->pdo()->beginTransaction();
try {
    $vdDb->delete('audit_log', "detail LIKE '0160:%'");
    $vdDb->delete('param_values', "valid_from = '2027-01-01'");
    $vdDb->insert('param_values', ['skey' => 'noter_ucret_tarifesi', 'valid_from' => '2027-01-01', 'svalue' => '{"asgari":77.64}', 'status' => 'taslak', 'note' => $vdEskiNot, 'updated_at' => Database::now()]);
    foreach (array_keys($vdSlug) as $s) {
        $vdDb->update('tools', ['content' => 'kodla eşit eski metin'], 'slug = :s', ['s' => $s]);
        $vdDb->delete('code_sync', 'tool_slug = ? AND field = ?', [$s, 'content']);
        $vdDb->insert('code_sync', ['tool_slug' => $s, 'field' => 'content', 'hash' => hash('sha256', 'kodla eşit eski metin'), 'synced_at' => Database::now()]);
    }
    $vdDb->update('tools', ['content' => 'panel metni'], 'slug = :s', ['s' => 'stopaj-hesaplama']);
    $vdOku = static function () use ($vdDb, $vdSlug): array {
        $o = [];
        foreach ($vdSlug as $s => $ara) {
            $c = (string) $vdDb->value('SELECT content FROM tools WHERE slug = ?', [$s]);
            $o[$s] = $c === 'panel metni' ? $c : str_contains($c, $ara);
        }
        $p = $vdDb->fetch("SELECT svalue, status, note FROM param_values WHERE skey = 'noter_ucret_tarifesi' AND valid_from = '2027-01-01'");
        return [$o, $p['svalue'], $p['status'], str_contains((string) $p['note'], '2027 tutarı ilan edilmedi'),
            (int) $vdDb->value("SELECT COUNT(*) FROM audit_log WHERE detail LIKE '0160:%stopaj-hesaplama (content)'")];
    };
    $vdUp($vdDb);
    $vdIlk = $vdOku();
    $vdUp($vdDb);
    $eq('0160: metinler güncellenir, panel metni korunur, taslak değer aynı kalır; ikinci koşu aynı', [$vdIlk, $vdOku() === $vdIlk],
        [[array_merge(array_fill_keys(array_keys($vdSlug), true), ['stopaj-hesaplama' => 'panel metni']), '{"asgari":77.64}', 'taslak', true, 1], true]);
    $vdDb->query("UPDATE param_values SET note = 'elle yazılmış not' WHERE skey = 'noter_ucret_tarifesi' AND valid_from = '2027-01-01'");
    $vdUp($vdDb);
    $eq('0160: elle yazılmış not korunur', $vdDb->value("SELECT note FROM param_values WHERE skey = 'noter_ucret_tarifesi' AND valid_from = '2027-01-01'"), 'elle yazılmış not');
} finally {
    $vdDb->pdo()->rollBack();
    Tax::flush();
    App\Core\Cache::clear();
}
