<?php
declare(strict_types=1);

/**
 * Faz 2.1 dönem altyapısı (App\Core\Tax): yayındaki dönemli değerler, taslağın kullanılmaması, dönem seçimi, istemci paketi.
 * Yerel veritabanında geçici satırlar açar ve sonunda siler (işlem sonunda geri alınır).
 * dev/test-araclar.php tarafından yüklenir; $eq, $near kullanılabilir.
 */

use App\Core\Database;
use App\Core\Tax;

$db = Database::instance();
$base = (float) Tax::get('asgari_ucret_brut');
$db->pdo()->beginTransaction();
try {
    $db->delete('param_values', "valid_from IN ('2031-01-01','2031-07-01')");
    // Yayında: 2031 başı asgari ücret + tarife; 2031 Temmuz yalnız asgari ücret. Taslak: kıdem tavanı (kullanılmamalı).
    foreach ([
        ['parametre_yili', '2031-01-01', '2031', 'yayinda'],
        ['asgari_ucret_brut', '2031-01-01', '50000', 'yayinda'],
        ['gv_tarife_ucret', '2031-01-01', '[[250000,15],[600000,20],[2000000,27],[7000000,35],[null,40]]', 'yayinda'],
        ['asgari_ucret_brut', '2031-07-01', '55000', 'yayinda'],
        ['kidem_tavani_1', '2031-01-01', '99999', 'taslak'],
    ] as [$k, $from, $v, $st]) {
        $db->insert('param_values', ['skey' => $k, 'valid_from' => $from, 'svalue' => $v, 'status' => $st, 'note' => '', 'updated_at' => Database::now()]);
    }
    Tax::flush();

    $eq('dönem listesi', Tax::periods(), [Tax::baseYear(), 2031]);
    $eq('varsayılan dönem bugünün yılı', Tax::period(), Tax::baseYear());
    $near('seçimsiz: temel değer', (float) Tax::get('asgari_ucret_brut'), $base);

    Tax::setPeriod('2031');
    $eq('seçilen dönem', Tax::period(), 2031);
    $near('2031 başı asgari ücret', (float) Tax::get('asgari_ucret_brut'), 50000);
    $near('2031 tarifesi ilk dilim sınırı', Tax::tariff('ucret')[0][0], 250000);
    $eq('taslak değer 99999 değil', Tax::get('kidem_tavani_1') !== '99999', true);
    $eq('dönem yılı parametresi', Tax::get('parametre_yili'), '2031');

    Tax::setDate(new DateTimeImmutable('2031-08-15'));
    $near('yıl içi değişiklik (Temmuz)', (float) Tax::get('asgari_ucret_brut'), 55000);

    Tax::setPeriod('1999'); // listede yok → yok sayılır
    $eq('geçersiz dönem yok sayılır', Tax::period(), Tax::baseYear());
    Tax::setPeriod('2031abc');
    $eq('biçimsiz dönem yok sayılır', Tax::period(), Tax::baseYear());

    Tax::setPeriod(null);
    $cp = Tax::clientParams(['kdvtevkifat_alt_sinir']);
    $eq('istemci paketi dönemleri', array_map('strval', array_keys($cp['_donemler'] ?? [])), [(string) Tax::baseYear(), '2031']);
    $near('istemci 2031 asgari ücret', (float) $cp['_donemler']['2031']['asgari_ucret_brut'], 50000);
    $eq('istemci paketi araç parametresi', array_key_exists('kdvtevkifat_alt_sinir', $cp), true);
    $eq('paket sonrası seçim korunur', Tax::period(), Tax::baseYear());
    $eq('dönem alanı basılır', str_contains(donem_field(), 'name="donem"'), true);

    // Kıdem tavanı çıkış tarihine göre (seçili dönemden bağımsız)
    $db->update('param_values', ['svalue' => '88888', 'status' => 'yayinda'], 'skey = :k AND valid_from = :d', ['k' => 'kidem_tavani_1', 'd' => '2031-01-01']);
    Tax::flush();
    Tax::setPeriod('2031');
    $near('2031 seçiliyken 2026 çıkışı temel tavan', Tax::severanceCeiling(new DateTimeImmutable('2026-03-15')), (float) Tax::getAt('kidem_tavani_1', new DateTimeImmutable('2026-03-15')));
    Tax::setPeriod(null);
    $near('temel dönemdeyken 2031 çıkışı 2031 tavanı', Tax::severanceCeiling(new DateTimeImmutable('2031-03-01')), 88888);
    // Yıl içinde kaydı olan anahtarlar (oran tablolarında "Bekleniyor" kararı)
    $eq('2031 asgari ücret kaydı var', Tax::hasValueInYear('asgari_ucret_brut', 2031), true);
    $eq('2031 damga kaydı yok', Tax::hasValueInYear('damga_ucret_binde', 2031), false);
    $eq('temel yıl her zaman var', Tax::hasValueInYear('damga_ucret_binde', Tax::baseYear()), true);
} finally {
    $db->pdo()->rollBack();
    Tax::flush();
    Tax::setPeriod(null);
}
$eq('geri alındıktan sonra tek dönem', Tax::periods(), [Tax::baseYear()]);
$eq('tek dönemde alan basılmaz', donem_field(), '');
