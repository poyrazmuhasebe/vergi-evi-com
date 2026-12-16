<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;

/*
 * Resmî kurum duyuruları (App\Core\Duyurular, toplayıcı App\Core\ResmiDuyuru\Toplayici, cron app/cli/duyurular.php):
 *  - resmi_duyurular: kaynak kodu, başlık, resmî sayfanın bağlantısı, bağlantı özeti (SHA-256, benzersiz: tekrar kayıt yok),
 *    kaynaktaki yayım tarihi (alınamazsa NULL), bulunduğu an, ilk_cekim (kaynağın ilk başarılı çekiminde bulunan tarihsiz kayıt:
 *    gerçek tarihi bilinmediği için listede en sona sıralanır), gizli (panelden).
 *  - resmi_duyuru_kaynak: kaynak başına son deneme/başarı, ardışık hata sayısı, son hata, kayıt sayısı (panel uyarısı).
 * DDL database/schema.sql ile aynı. İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Resmî kurum duyuruları: resmi_duyurular ve resmi_duyuru_kaynak tabloları',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $tablolar = [
            'resmi_duyurular' => "id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                kaynak VARCHAR(30) NOT NULL, baslik VARCHAR(300) NOT NULL, url VARCHAR(600) NOT NULL, url_ozet CHAR(64) NOT NULL,
                yayim_tarihi DATE NULL, bulundu DATETIME NOT NULL, ilk_cekim TINYINT NOT NULL DEFAULT 0, gizli TINYINT NOT NULL DEFAULT 0,
                PRIMARY KEY (id), UNIQUE KEY uq_resmi_duyurular_url_ozet (url_ozet), KEY idx_resmi_duyurular_kaynak (kaynak, gizli)",
            'resmi_duyuru_kaynak' => "kaynak VARCHAR(30) NOT NULL, son_deneme DATETIME NULL, son_basari DATETIME NULL,
                ardisik_hata INT NOT NULL DEFAULT 0, son_hata VARCHAR(255) NOT NULL DEFAULT '', kayit_sayisi INT NOT NULL DEFAULT 0,
                PRIMARY KEY (kaynak)",
        ];
        $indeksler = [];
        foreach ($tablolar as $ad => $sutunlar) {
            if ($sqlite) {
                $sutunlar = (string) preg_replace('/(\w+) INT UNSIGNED NOT NULL AUTO_INCREMENT/', '$1 INTEGER PRIMARY KEY AUTOINCREMENT', $sutunlar);
                $sutunlar = (string) preg_replace('/,\s*PRIMARY KEY \(id\)/', '', $sutunlar);
                $sutunlar = (string) preg_replace('/UNIQUE KEY \w+ \(([^)]+)\)/', 'UNIQUE ($1)', $sutunlar);
                if (preg_match('/,\s*KEY (\w+) \(([^)]+)\)/', $sutunlar, $k)) {
                    $indeksler[] = "CREATE INDEX IF NOT EXISTS {$k[1]} ON {$ad} ({$k[2]})";
                    $sutunlar = str_replace($k[0], '', $sutunlar);
                }
                $sutunlar = str_replace(['INT UNSIGNED', 'DATETIME'], ['INTEGER', 'TEXT'], $sutunlar);
            }
            $db->pdo()->exec("CREATE TABLE IF NOT EXISTS {$ad} ({$sutunlar})" . Migrator::tableOptions($db));
        }
        foreach ($indeksler as $sql) {
            $db->pdo()->exec($sql);
        }
        // Tablonun ilk sürümünü almış geliştirme kurulumları için
        try {
            $db->value('SELECT ilk_cekim FROM resmi_duyurular LIMIT 1');
        } catch (\Throwable) {
            $db->pdo()->exec('ALTER TABLE resmi_duyurular ADD COLUMN ilk_cekim ' . ($sqlite ? 'INTEGER' : 'TINYINT') . ' NOT NULL DEFAULT 0');
        }
    },
];
