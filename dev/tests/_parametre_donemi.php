<?php
declare(strict_types=1);

/**
 * Tax::getAt kuralı: temel yıldan ÖNCE başlayan dönemli kayıtlar (ör. 2025-01-01) temel yıl başından itibaren uygulanmaz;
 * Site Ayarları'ndaki temel değer geçerlidir. Ayrıca migration 0016 (koruyucu kayıtların temizlenmesi) ve
 * database/content/param-donemleri.php. Yerel veritabanında geçici değişiklik yapar, işlem sonunda geri alınır.
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Core\Database;
use App\Core\Settings;
use App\Core\Tax;
use App\Tools\Kirageliri\Calculator as KiraP;

$db = Database::instance();
$pvBase = Tax::baseYear();
$pvAt = static fn (string $s) => new DateTimeImmutable($s);
$pv2025 = [];
foreach (require dirname(__DIR__, 2) . '/database/content/param-donemleri.php' as [$k, $from, $v]) {
    if ($from === '2025-01-01') {
        $pv2025[$k] = $v;
    }
}
$eq('param-donemleri: 2025 anahtarları', array_keys($pv2025), ['parametre_yili', 'gv_tarife_ucret', 'gv_tarife_diger', 'kirageliri_konut_istisna', 'kirageliri_stopajsiz_sinir',
    'kidem_tavani_1', 'kidem_tavani_2', 'kidem_tavani_2_baslangic']); // kıdem: migration 0025

Tax::setDate(null);
Tax::flush();
$pvBefore = Tax::incomeTax(500000, 'diger');
$db->pdo()->beginTransaction();
try {
    // Yerel veritabanında 2025 kaydı yoksa (taze kurulumla aynı durum) geçici olarak eklenir
    foreach ($pv2025 as $k => $v) {
        if (!$db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from = ?', [$k, '2025-01-01'])) {
            $db->insert('param_values', ['skey' => $k, 'valid_from' => '2025-01-01', 'svalue' => $v, 'status' => 'yayinda', 'note' => '', 'updated_at' => Database::now()]);
        }
    }
    // Koruyucu kayıt olmadan (0016 sonrası durum) çalışmalı
    $db->delete('param_values', "valid_from = ? AND skey IN ('gv_tarife_diger','gv_tarife_ucret','kirageliri_konut_istisna','kirageliri_stopajsiz_sinir','parametre_yili')", [$pvBase . '-01-01']);
    Tax::flush();

    $eq('2025-12-31: 2025 ücret dışı tarifesi', Tax::getAt('gv_tarife_diger', $pvAt('2025-12-31')), $pv2025['gv_tarife_diger']);
    $eq('2025-12-31: 2025 konut istisnası', Tax::getAt('kirageliri_konut_istisna', $pvAt('2025-12-31')), '47000');
    $eq('temel yıl başı: Site Ayarları tarifesi', Tax::getAt('gv_tarife_diger', $pvAt($pvBase . '-01-01')), Settings::get('gv_tarife_diger', Tax::DEFAULTS['gv_tarife_diger']));
    $eq('temel yıl: 2025 kaydı temel yılı etkilemez', Tax::get('gv_tarife_ucret'), Settings::get('gv_tarife_ucret', Tax::DEFAULTS['gv_tarife_ucret']));
    $eq('2024 (kayıt yok): temel değer', Tax::getAt('gv_tarife_diger', $pvAt('2024-06-30')), Settings::get('gv_tarife_diger', Tax::DEFAULTS['gv_tarife_diger']));
    $near('temel yıl incomeTax değişmedi', Tax::incomeTax(500000, 'diger'), $pvBefore);
    $k25 = KiraP::params(2025);
    $near('kira 2025 params (getAt 2025-12-31)', [$k25['konutIstisna'], $k25['stopajsizSinir'], $k25['tarife'][0][0], $k25['tarife'][2][0]], [47000, 18000, 158000, 800000]);

    // Site Ayarları'nda tarife değişince temel yıl hesabı değişir (önceden 2026-01-01 koruyucu kaydı bunu engelliyordu)
    Settings::set('gv_tarife_diger', '[[100000,10],[400000,20],[1000000,27],[5300000,35],[null,40]]');
    Tax::flush();
    $near('ayar değişince incomeTax değişir', Tax::incomeTax(500000, 'diger'), 100000 * 0.10 + 300000 * 0.20 + 100000 * 0.27);
    $near('ayar değişince kira temel yıl tarifesi', KiraP::params($pvBase)['tarife'][0][0], 100000);
    $near('ayar değişince 2025 değişmez', KiraP::params(2025)['tarife'][0][0], 158000);
    Settings::flush();

    // Temel yıl dönem kaydı (temel yıl başında/sonrasında başlayan) yine temel değerin önüne geçer
    $db->insert('param_values', ['skey' => 'gv_tarife_diger', 'valid_from' => $pvBase . '-01-01', 'svalue' => '[[111111,15],[400000,20],[1000000,27],[5300000,35],[null,40]]',
        'status' => 'yayinda', 'note' => '', 'updated_at' => Database::now()]);
    Tax::flush();
    $near('temel yıl dönem kaydı geçerli', Tax::tariff('diger')[0][0], 111111);
    // Temel yıl ilerlerse (ör. +1) eski temel yılın kaydı yeni yılda takılı kalmaz
    Settings::set('parametre_yili', (string) ($pvBase + 1));
    Tax::flush();
    $eq('temel yıl +1: eski yıl kaydı uygulanmaz', Tax::getAt('gv_tarife_diger', $pvAt(($pvBase + 1) . '-03-01')), Settings::get('gv_tarife_diger'));
    $near('temel yıl +1: eski yıl tarihinde kendi kaydı', (float) json_decode(Tax::getAt('gv_tarife_diger', $pvAt($pvBase . '-06-30')), true)[0][0], 111111);
    Settings::set('parametre_yili', (string) $pvBase);
    $db->delete('param_values', 'skey = ? AND valid_from = ?', ['gv_tarife_diger', $pvBase . '-01-01']);
    Tax::flush();

    // Migration 0016: ayarla aynı koruyucu kayıt silinir, farklı olan korunur; parametre_yili satırı başka kayıt kalırsa korunur
    $g = $pvBase . '-01-01';
    $now = Database::now();
    $db->insert('param_values', ['skey' => 'parametre_yili', 'valid_from' => $g, 'svalue' => (string) $pvBase, 'status' => 'yayinda', 'note' => 'Temel yıl değerleri. Migration 0015', 'updated_at' => $now]);
    $db->insert('param_values', ['skey' => 'gv_tarife_ucret', 'valid_from' => $g, 'svalue' => Settings::get('gv_tarife_ucret', Tax::DEFAULTS['gv_tarife_ucret']), 'status' => 'yayinda', 'note' => '', 'updated_at' => $now]);
    $db->insert('param_values', ['skey' => 'kirageliri_konut_istisna', 'valid_from' => $g, 'svalue' => '12345', 'status' => 'yayinda', 'note' => '', 'updated_at' => $now]);
    $m16 = require dirname(__DIR__, 2) . '/database/migrations/0016_koruyucu_kayitlar.php';
    $m16['up']($db);
    $eq('0016: ayarla aynı kayıt silindi', (bool) $db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from = ?', ['gv_tarife_ucret', $g]), false);
    $eq('0016: farklı değer korundu', (string) $db->value('SELECT svalue FROM param_values WHERE skey = ? AND valid_from = ?', ['kirageliri_konut_istisna', $g]), '12345');
    $eq('0016: dönemde kayıt kaldığı için yıl satırı korundu', (bool) $db->value('SELECT 1 FROM param_values WHERE skey = ? AND valid_from = ?', ['parametre_yili', $g]), true);
    $db->delete('param_values', 'skey = ? AND valid_from = ?', ['kirageliri_konut_istisna', $g]);
    $m16['up']($db);
    $eq('0016: boş kalan dönemin yıl satırı silindi', (bool) $db->value('SELECT 1 FROM param_values WHERE valid_from = ?', [$g]), false);
    $eq('0016: 2025 kayıtlarına dokunmaz', (int) $db->value("SELECT COUNT(*) FROM param_values WHERE valid_from = '2025-01-01'"), count($pv2025));
} finally {
    $db->pdo()->rollBack();
    Settings::flush();
    Tax::flush();
    Tax::setDate(null);
}
$near('geri alındıktan sonra incomeTax', Tax::incomeTax(500000, 'diger'), $pvBefore);
