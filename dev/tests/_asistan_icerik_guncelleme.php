<?php
declare(strict_types=1);

/**
 * Yardım penceresi içerik güncellemesi (migration 0115): panelde değiştirilmemiş düğüm ve niyet yeni içerikle değişir, değiştirilmişe
 * dokunulmaz (yalnız eski "Uzmana WhatsApp'tan sor" etiketi yeniden adlandırılır), eksik düğüm/niyet eklenir; KVKK ve Gizlilik
 * metinleri önceki varsayılansa bütünüyle, panelde değiştirilmişse parça parça güncellenir, çapa yoksa işlem kaydına not düşülür.
 * İdempotent. dev/test-araclar.php yükler ($eq).
 */

use App\Core\Asistan\Panel;
use App\Core\Asistan\Tohum;
use App\Core\Asistan\Veri;
use App\Core\Config;
use App\Core\Database;

if (!Config::isTest() || Tohum::oku() === null) {
    return;
}
$igDb = Database::instance();
$igMig = require dirname(__DIR__, 2) . '/database/migrations/0115_yardim_penceresi_icerik_ve_aydinlatma.php';
$igIcerik = Tohum::duzenle(Tohum::oku());
$igYasal = require dirname(__DIR__, 2) . '/database/content/yasal-metinler.php';
$igSayfa = static fn (string $slug): string => rtrim(str_replace("\r\n", "\n", (string) $igDb->value("SELECT content FROM pages WHERE slug = ? AND section = ''", [$slug])));
$igYaz = static fn (string $slug, string $c) => $igDb->query("UPDATE pages SET content = ? WHERE slug = ? AND section = ''", [$c, $slug]);
// Önceki varsayılan metin: yeni metinden yardım penceresi parçaları çıkarılınca elde edilir
$igEskiKvkk = (string) preg_replace(['#<tr><td>Yardım penceresi</td>.*?</tr>\n#s', '#<p><strong>Yardım penceresi:</strong>.*?</p>\n#s'], '', rtrim($igYasal['kvkk-aydinlatma-metni'][1]));
$igEskiGiz = (string) preg_replace('#<h2>Yardım penceresi</h2>\n<p>.*?</p>\n#s', '', rtrim($igYasal['gizlilik-politikasi'][1]));

try {
    Tohum::uygula($igDb);
    $igId = static fn (string $a): int => (int) $igDb->value('SELECT id FROM asistan_dugum WHERE anahtar = ?', [$a]);
    // Önceki içerik: MTV mesajı ve "gv dilimi" söyleyişleri yokken (panelde dokunulmamış)
    $igDb->query('UPDATE asistan_dugum SET mesajlar = ? WHERE anahtar = ?', [str_replace('2018 ve sonrasında', "2018'den sonra",
        Tohum::json($igIcerik['dugumler']['mtv']['mesajlar'])), 'mtv']);
    $igDb->query('UPDATE asistan_niyet SET ifadeler = ? WHERE anahtar = ?', [implode("\n", array_diff($igIcerik['niyetler']['vergi_dilimi']['ifadeler'],
        ['gv dilimi', 'gv dilimleri'])), 'vergi_dilimi']);
    // Panelde değiştirilmiş düğüm (kendi mesajı) ve niyet; eski WhatsApp etiketi
    $igDb->query('UPDATE asistan_dugum SET mesajlar = ? WHERE anahtar = ?', [Tohum::json(['Panelde yazılmış kıdem mesajı.']), 'kidem']);
    $igDb->query("UPDATE asistan_secenek SET etiket = ? WHERE dugum_id = ? AND tur = 'whatsapp'", ["Uzmana WhatsApp'tan sor", $igId('kidem')]);
    $igDb->query('UPDATE asistan_niyet SET ifadeler = ? WHERE anahtar = ?', ["döviz\npanel söyleyişi", 'doviz']);
    // Eksik yeni düğüm ve niyet
    $igDb->query('DELETE FROM asistan_secenek WHERE dugum_id = ?', [$igId('konu_disi')]);
    $igDb->query("DELETE FROM asistan_dugum WHERE anahtar = 'konu_disi'");
    $igDb->query("DELETE FROM asistan_niyet WHERE anahtar = 'konu_disi'");
    // Yasal metinler: KVKK önceki varsayılan, Gizlilik panelde değiştirilmiş (çapa duruyor)
    $igYaz('kvkk-aydinlatma-metni', $igEskiKvkk);
    $igYaz('gizlilik-politikasi', $igEskiGiz . "\n<p>Panelden eklenen paragraf.</p>");

    $igMig['up']($igDb);
    $igMig['up']($igDb); // idempotent
    Veri::gecersiz();

    $eq('asistan güncelleme: dokunulmamış düğüm/niyet yeni içerikle', [
        Panel::mesajlar((string) $igDb->value("SELECT mesajlar FROM asistan_dugum WHERE anahtar = 'mtv'")) === $igIcerik['dugumler']['mtv']['mesajlar'],
        $igDb->value("SELECT ifadeler FROM asistan_niyet WHERE anahtar = 'vergi_dilimi'") === implode("\n", $igIcerik['niyetler']['vergi_dilimi']['ifadeler']),
    ], [true, true]);
    $eq('asistan güncelleme: panelde değiştirilmiş korunur, yalnız eski WhatsApp etiketi yeniden adlandırılır', [
        Panel::mesajlar((string) $igDb->value("SELECT mesajlar FROM asistan_dugum WHERE anahtar = 'kidem'")),
        $igDb->value("SELECT etiket FROM asistan_secenek WHERE dugum_id = ? AND tur = 'whatsapp'", [$igId('kidem')]),
        $igDb->value("SELECT ifadeler FROM asistan_niyet WHERE anahtar = 'doviz'"),
        (int) $igDb->value("SELECT COUNT(*) FROM asistan_secenek WHERE etiket LIKE 'Uzmana%'"),
    ], [['Panelde yazılmış kıdem mesajı.'], "WhatsApp'tan yazın", "döviz\npanel söyleyişi", 0]);
    $eq('asistan güncelleme: eksik düğüm ve niyet eklenir', [$igId('konu_disi') > 0,
        (int) $igDb->value('SELECT COUNT(*) FROM asistan_secenek WHERE dugum_id = ?', [$igId('konu_disi')]) === count($igIcerik['dugumler']['konu_disi']['secenekler']),
        (int) $igDb->value("SELECT COUNT(*) FROM asistan_niyet WHERE anahtar = 'konu_disi'")], [true, true, 1]);
    $eq('asistan güncelleme: KVKK önceki varsayılandan yeni metne; Gizlilik panel metni korunarak bölüm eklenir (bir kez)', [
        $igSayfa('kvkk-aydinlatma-metni') === rtrim($igYasal['kvkk-aydinlatma-metni'][1]),
        substr_count($igSayfa('gizlilik-politikasi'), '<h2>Yardım penceresi</h2>'), str_contains($igSayfa('gizlilik-politikasi'), 'Panelden eklenen paragraf.'),
        strpos($igSayfa('gizlilik-politikasi'), '<h2>Yardım penceresi</h2>') < strpos($igSayfa('gizlilik-politikasi'), '<h2>Sunucu kayıtları</h2>'),
    ], [true, 1, true, true]);

    // Çapası silinmiş panel metni: içeriğe dokunulmaz, işlem kaydına tek not
    $igDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0115:%'");
    $igYaz('gizlilik-politikasi', '<p>Tamamen panelde yazılmış gizlilik metni.</p>');
    ob_start();
    $igMig['up']($igDb);
    $igMig['up']($igDb);
    ob_end_clean();
    $eq('asistan güncelleme: çapasız panel metnine dokunulmaz, not bir kez düşer', [$igSayfa('gizlilik-politikasi'),
        (int) $igDb->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0115: /gizlilik-politikasi%'")],
        ['<p>Tamamen panelde yazılmış gizlilik metni.</p>', 1]);
} finally {
    // Test veritabanı içerik dosyasıyla ve yasal metinlerle aynı hâle döner
    foreach (['kidem', 'mtv'] as $a) {
        $d = $igIcerik['dugumler'][$a];
        $id = (int) $igDb->value('SELECT id FROM asistan_dugum WHERE anahtar = ?', [$a]);
        $igDb->query('UPDATE asistan_dugum SET mesajlar = ? WHERE id = ?', [Tohum::json($d['mesajlar']), $id]);
        $igDb->query('DELETE FROM asistan_secenek WHERE dugum_id = ?', [$id]);
        foreach ($d['secenekler'] as $i => $s) {
            $igDb->insert('asistan_secenek', $s + ['dugum_id' => $id, 'sira' => ($i + 1) * 10]);
        }
    }
    foreach (['doviz', 'vergi_dilimi'] as $a) {
        $igDb->query('UPDATE asistan_niyet SET ifadeler = ? WHERE anahtar = ?', [implode("\n", $igIcerik['niyetler'][$a]['ifadeler']), $a]);
    }
    Tohum::uygula($igDb);
    $igYaz('kvkk-aydinlatma-metni', rtrim($igYasal['kvkk-aydinlatma-metni'][1]));
    $igYaz('gizlilik-politikasi', rtrim($igYasal['gizlilik-politikasi'][1]));
    $igDb->query("DELETE FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail LIKE '0115:%'");
    Veri::gecersiz();
}
