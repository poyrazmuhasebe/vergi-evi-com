<?php
declare(strict_types=1);

/**
 * Migration 0158 (defter tasdik ücreti): eski kurulumda aracı, ayarları, formülü, 2027 taslak satırını ve bağlantıları ekler; ikinci koşu
 * hiçbir şeyi değiştirmez; panelden değiştirilmiş metin ve yayındaki 2027 dönemi korunur (not düşer). Test sonunda satırlar ilk hâline döner.
 */

use App\Core\CodeSync;
use App\Core\Database;
use App\Core\Formul\Arac;
use App\Core\Formul\Depo;
use App\Core\Tax;

$dmDb = Database::instance();
$dmUp = (require ROOT_PATH . '/database/migrations/0158_defter_tasdik_ucreti.php')['up'];
$dmSlug = 'defter-tasdik-ucreti-hesaplama';
$dmTablolar = ['tools', 'settings', 'param_values', 'seo_meta', 'code_sync', 'pages', 'tool_categories', 'audit_log', 'formuller', 'formul_surumleri'];
$dmOnce = [];
foreach ($dmTablolar as $t) {
    $dmOnce[$t] = $dmDb->fetchAll("SELECT * FROM {$t}");
}
$dmYukle = static function () use ($dmDb, $dmTablolar, $dmOnce): void {
    foreach (array_reverse($dmTablolar) as $t) {
        $dmDb->query("DELETE FROM {$t}");
    }
    foreach ($dmTablolar as $t) {
        foreach ($dmOnce[$t] as $r) {
            $dmDb->insert($t, $r);
        }
    }
    Tax::flush();
    Arac::flush();
};
// Eski kurulum: araç, ayar, formül ve bağlantılar yok
$dmEski = static function () use ($dmDb, $dmSlug): void {
    $f = Depo::formul('deftertasdik');
    if ($f) {
        $dmDb->delete('formul_surumleri', 'formul_id = ?', [$f['id']]);
        $dmDb->delete('formuller', 'id = ?', [$f['id']]);
    }
    $dmDb->delete('tools', 'slug = ?', [$dmSlug]);
    $dmDb->delete('code_sync', 'tool_slug = ?', [$dmSlug]);
    $dmDb->delete('seo_meta', 'route_key = ?', ['tool:' . $dmSlug]);
    foreach (['settings', 'param_values'] as $t) {
        $dmDb->query("DELETE FROM {$t} WHERE skey IN ('defter_tasdik_harci', 'defter_onaylama_ucreti')");
    }
    $kes = static fn (string $html): string => str_replace(
        [' Noterde ödeyeceğiniz tutarı <a href="/araclar/defter-tasdik-ucreti-hesaplama">defter tasdik ücreti hesaplama</a> aracında sayfa sayısına göre görebilirsiniz.', ' <a href="/araclar/defter-tasdik-ucreti-hesaplama">defter tasdik ücreti</a>,'],
        '', (string) preg_replace('~<li>[^\n]*/araclar/defter-tasdik-ucreti-hesaplama[^\n]*</li>\n~', '', $html));
    foreach (['noter' => 'noter-ucreti-hesaplama', 'sirketkurulus' => 'sirket-kurulus-masrafi-hesaplama'] as $m => $s) {
        $k = CodeSync::codeValues((require APP_PATH . '/tools/' . $m . '/meta.php') + ['module' => $m]);
        // 0158 öncesi cümleler
        $eskiMetin = static fn (string $t): string => strtr($t, [
            // 0160'ın sonradan eklediği taşınmaz satışı sınırı açıklamaları
            "<tr><td>Taşınmaz satış sözleşmesi</td><td>Satış değerinin binde 1'i, 500 TL ile 4.000 TL arasında</td><td>Satış değerinin binde 1'i; alt ve üst sınırın tutarı tarifede yazmıyor</td></tr>\n" => '',
            "<p>2027 tarifesi taşınmaz satışındaki alt ve üst sınırın Noterlik Kanunu md. 61/A uyarınca her yıl yeniden değerleme oranında artırılarak belirlendiğini söyler, TL tutarı vermez. Resmî tutar duyurulana kadar bu sayfada 2026 sınırları (500 TL ve 4.000 TL) yer alır; noterde satış yapacaksanız 2027 sınırını noterlikten öğrenin.</p>\n" => '',
            ' 2027 tarifesi alt ve üst sınırın yeniden değerleme oranında artırılarak belirlendiğini yazar ama tutarı göstermez.' => '',
            '2026 tarifesinde en az 500 TL' => 'en az 500 TL',
            'md. 61/A ve 112; 2026 Yılı' => 'md. 112 ve 2026 Yılı',
            'son kontrol tarihi 28.12.2026' => 'son kontrol tarihi 01.12.2026',
            'Noter harçları ayrı bir tebliğle ilan edilir. {{yeniyil:noter-ucreti-2027}}' => 'Noter harçları ayrı bir tebliğle belirlenir; o tebliğ yayımlanmadığı için araç 2026 tutarlarıyla hesap yapar.',
            'harçlar her yıl Harçlar Kanunu Genel Tebliği ile ilan edilir.' => '2027 harçları Harçlar Kanunu Genel Tebliği yayımlanınca belli olur.',
            'Vekâletname ya da araç satışında ödenecek toplam harca da bağlıdır. {{yeniyil:noter-ucreti-2027}} Ücretlere KDV eklenir.' => 'KDV eklenir. Vekâletname ya da araç satışında ödenecek toplam, 2027 noter harçları yayımlanınca hesaplanabilir.',
        ]);
        $dmDb->update('tools', ['content' => $eskiMetin($kes($k['content'])), 'faq_json' => $eskiMetin($k['faq_json'])], 'slug = :s', ['s' => $s]);
    }
    $kesBag = static fn (string $html): string => str_replace(
        [' Noterde ödeyeceğiniz tutarı <a href="/araclar/defter-tasdik-ucreti-hesaplama">defter tasdik ücreti hesaplama</a> aracında sayfa sayısına göre görebilirsiniz.', ' <a href="/araclar/defter-tasdik-ucreti-hesaplama">defter tasdik ücreti</a>,'], '', $html);
    // 0161'in sonradan eklediği rehber bağlantısı
    $bilanco = str_replace('<a href="/rehber/yil-sonu-ve-yil-basi-muhasebe-islemleri-2027">stok sayımı yapın</a>', 'stok sayımı yapın',
        (require ROOT_PATH . '/database/content/rehberler.php')['bilanco-esasina-gecis-2027'][1]);
    $dmDb->update('pages', ['content' => $kesBag($bilanco)], 'slug = :s', ['s' => 'bilanco-esasina-gecis-2027']);
    $dmDb->update('tool_categories', ['content' => $kesBag((require ROOT_PATH . '/database/content/kategori-icerikleri.php')['ticari-hesaplamalar'])], 'slug = :s', ['s' => 'ticari-hesaplamalar']);
    $dmDb->query("UPDATE param_values SET status = 'taslak' WHERE valid_from = '2027-01-01'");
    Tax::flush();
    Arac::flush();
};
$dmBag = static fn (): array => array_map(static fn (?string $c): int => substr_count((string) $c, '/araclar/' . $dmSlug), [
    $dmDb->value('SELECT content FROM tools WHERE slug = ?', ['noter-ucreti-hesaplama']),
    $dmDb->value('SELECT content FROM tools WHERE slug = ?', ['sirket-kurulus-masrafi-hesaplama']),
    $dmDb->value('SELECT content FROM pages WHERE slug = ?', ['bilanco-esasina-gecis-2027']),
    $dmDb->value('SELECT content FROM tool_categories WHERE slug = ?', ['ticari-hesaplamalar']),
]);
$dmNot = static fn (): int => (int) $dmDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0158:%'");
$dmHal = static fn (): array => [
    $dmDb->fetch('SELECT name, content, faq_json, is_active, sort_order, keywords FROM tools WHERE slug = ?', [$dmSlug]),
    $dmDb->fetchAll("SELECT skey, svalue, default_value FROM settings WHERE skey LIKE 'defter\\_%' ORDER BY skey"),
    $dmDb->fetchAll("SELECT skey, valid_from, svalue, status FROM param_values WHERE skey LIKE 'defter\\_%' ORDER BY skey"),
    $dmDb->fetch('SELECT title, description FROM seo_meta WHERE route_key = ?', ['tool:' . $dmSlug]),
    (int) $dmDb->value('SELECT COUNT(*) FROM formul_surumleri'), Arac::etkin('deftertasdik'), $dmBag(), $dmNot(),
];

try {
    $dmDb->query("DELETE FROM audit_log WHERE detail LIKE '0158:%'");
    $dmEski();
    $eq('0158: eski kurulumda bağlantı yok', $dmBag(), [0, 0, 0, 0]);
    $dmUp($dmDb);
    $dmSon = $dmHal();
    $eq('0158: araç yayında ve sırasında', [(int) $dmSon[0]['is_active'], (int) $dmSon[0]['sort_order'], $dmSon[0]['keywords'] !== ''], [1, 71, true]);
    $eq('0158: iki ayar', array_column($dmSon[1], 'skey'), ['defter_onaylama_ucreti', 'defter_tasdik_harci']);
    $eq('0158: 2027 taslağı yalnız onaylama ücreti', array_map(static fn (array $r): array => [$r['skey'], $r['valid_from'], $r['status']], $dmSon[2]), [['defter_onaylama_ucreti', '2027-01-01', 'taslak']]);
    $eq('0158: SEO, formül yayında, bağlantılar, not yok', [$dmSon[3] !== null, $dmSon[5], $dmSon[6], $dmSon[7]], [true, true, [1, 1, 1, 1], 0]);
    $eq('0158: noter metni duruma bağlı cümleye döner', substr_count((string) $dmDb->value('SELECT CONCAT(content, faq_json) FROM tools WHERE slug = ?', ['noter-ucreti-hesaplama']), '{{yeniyil:noter-ucreti-2027}}'), 2);
    $dmUp($dmDb);
    $eq('0158: ikinci koşu değiştirmez', $dmHal(), $dmSon);

    // Panelden değişmiş metinler, pasife alınmış araç ve yayındaki dönem
    $dmEski();
    $dmDb->update('tools', ['content' => '<p>Elle yazıldı.</p>'], 'slug = :s', ['s' => 'noter-ucreti-hesaplama']);
    $dmDb->update('pages', ['content' => '<p>Elle yazıldı.</p>'], 'slug = :s', ['s' => 'bilanco-esasina-gecis-2027']);
    $dmDb->update('tool_categories', ['content' => '<p>Elle yazıldı.</p>'], 'slug = :s', ['s' => 'ticari-hesaplamalar']);
    $dmDb->query("UPDATE param_values SET status = 'yayinda' WHERE valid_from = '2027-01-01'");
    $dmUp($dmDb);
    $eq('0158: panel metni ve yayındaki dönem korunur, not düşer', [$dmBag(), $dmHal()[2], $dmNot()], [[0, 1, 0, 0], [], 4]);
    $dmDb->query('UPDATE tools SET is_active = 0, sort_order = 5 WHERE slug = ?', [$dmSlug]);
    $dmUp($dmDb);
    $eq('0158: var olan araca dokunulmaz, not yinelenmez', [array_map('intval', array_slice((array) $dmDb->fetch('SELECT is_active, sort_order FROM tools WHERE slug = ?', [$dmSlug]), 0)), $dmNot()], [['is_active' => 0, 'sort_order' => 5], 4]);
} finally {
    $dmYukle();
}
