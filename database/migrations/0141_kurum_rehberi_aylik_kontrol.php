<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;

/*
 * Kurum rehberinin aylık GİB kontrolü (app/cli/kurum-rehberi-kontrol.php; App\Core\KurumKontrol):
 *  - kurum_rehberi_kaynak: il başına son kabul edilen GİB görüntüsü (Donusturucu::il çıktısı, JSON). Aylık koşu yeni taramayı bununla
 *    karşılaştırır; otomatik uygulanan ve sitede zaten güncel olan farklar görüntüye işlenir, onay bekleyenler işlenmez (yeniden bildirilir).
 *    Başlangıç verisi araştırma taramasından dondurulmuş dosya (veri/0141_kurum_rehberi_kaynak.php); yalnız boş il satırı eklenir.
 *  - kurum_rehberi_kosu: koşu kaydı (dönem, kapsam tam|il, kuru, durum, sayılar, ayrıntı JSON: farklar + sınıf/neden, il özeti, eşikler,
 *    uygulama kaydı eski/yeni değerlerle — geri alma bu kayıttan yapılır). Kişisel veri yok (cep/kişi adı satırları yalnız sayı olarak).
 * İdempotent; SQLite ve MySQL uyumlu.
 */
$veri = static fn (): array => require __DIR__ . '/veri/0141_kurum_rehberi_kaynak.php';

return [
    'description' => 'Kurum rehberi aylık GİB kontrolü: kaynak görüntüsü ve koşu kayıtları',
    'veri' => $veri,
    'up' => static function (Database $db) use ($veri): void {
        $sqlite = $db->driver() === 'sqlite';
        $auto = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $long = $sqlite ? 'TEXT' : 'MEDIUMTEXT';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS kurum_rehberi_kaynak (il VARCHAR(60) NOT NULL PRIMARY KEY, veri {$long} NOT NULL,
            birim_sayisi INT NOT NULL DEFAULT 0, kurum_sayisi INT NOT NULL DEFAULT 0, satir_sayisi INT NOT NULL DEFAULT 0,
            tarama DATETIME NULL, updated_at DATETIME NULL)" . Migrator::tableOptions($db));
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS kurum_rehberi_kosu (id {$auto}, donem CHAR(7) NOT NULL, kapsam VARCHAR(10) NOT NULL DEFAULT 'tam',
            kuru SMALLINT NOT NULL DEFAULT 0, baslangic DATETIME NOT NULL, bitis DATETIME NULL, durum VARCHAR(20) NOT NULL DEFAULT 'suruyor',
            mesaj VARCHAR(500) NOT NULL DEFAULT '', istek INT NOT NULL DEFAULT 0, uygulanan INT NOT NULL DEFAULT 0, bekleyen INT NOT NULL DEFAULT 0,
            ayrinti {$long} NULL, geri_alindi DATETIME NULL)" . Migrator::tableOptions($db));
        try {
            $db->pdo()->exec('CREATE INDEX idx_krk_donem ON kurum_rehberi_kosu (donem, id)');
        } catch (\Throwable) {
            // indeks zaten var
        }
        $now = Database::now();
        $db->transaction(static function () use ($db, $veri, $now): void {
            foreach ($veri() as $il => $json) {
                if ($db->value('SELECT 1 FROM kurum_rehberi_kaynak WHERE il = ?', [$il])) {
                    continue;
                }
                $g = json_decode($json, true);
                $db->insert('kurum_rehberi_kaynak', ['il' => $il, 'veri' => $json, 'birim_sayisi' => (int) $g['birim_sayisi'],
                    'kurum_sayisi' => count($g['kurumlar']), 'satir_sayisi' => array_sum(array_map(static fn ($k) => count($k['satirlar']), $g['kurumlar'])),
                    'tarama' => '2026-12-19 19:49:00', 'updated_at' => $now]);
            }
        });
    },
];
