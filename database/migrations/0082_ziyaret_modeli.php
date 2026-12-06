<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;

/*
 * Ziyaretçi v2 — Z2 dalga 1 (docs/denetim/ziyaretci-v2-analiz.md "Uygulama (Z2 dalga 1)"; App\Core\Ziyaretci\*):
 *  1) ziyaretci_kayitlari'na sütunlar: ziyaret_id, giris, kanal, ic_onceki (site içi Referer YOLU, sorgusuz), dil (birincil etiket),
 *     aile (UA-ailesi), baslik (Sec-Fetch var 1 / yok 0 / bilinmiyor NULL), ic (yönetici trafiği), sinif (i/s/b), bot_puan, maskeli
 *     (tam IP/UA 7 gün sonra maskelendi mi). İndeksler (ziyaret_id), (maskeli, zaman). Var olan bot adlı satırlar hemen 'b'/100 olur.
 *  2) ziyaretci_asim'e maskeli sütunu.
 *  3) Yeni tablo ziyaretler (ziyaret özeti; IP ve UA İÇERMEZ; 400 gün).
 *  4) settings.ziyaretci_siniflama_surum = '0' (gizli, etiketsiz: panelde görünmez): geçmişin (son 30 gün) yeni sınıflama ve ziyaret modeliyle yeniden hesaplanmasını
 *     bekletir. Hesaplama migration'da YAPILMAZ (süre/kilit): app/cli/ziyaretci-yeniden.php ya da ilk bakım cron'u (app/cli/bakim.php)
 *     çalıştırır; o bitene dek IP maskeleme başlamaz.
 * İdempotent (sütun/indeks varsa atlanır); MySQL/MariaDB ve SQLite.
 */
return [
    'description' => 'Ziyaretçi v2: ziyaret modeli, kanal, bot puanı/sınıfı, iç trafik, IP maskeleme sütunları; ziyaretler tablosu',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $sutunVar = static function (string $tablo, string $sutun) use ($db, $sqlite): bool {
            if ($sqlite) {
                foreach ($db->fetchAll('PRAGMA table_info(' . $tablo . ')') as $c) {
                    if ((string) $c['name'] === $sutun) {
                        return true;
                    }
                }
                return false;
            }
            return (bool) $db->value('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$tablo, $sutun]);
        };
        $ekle = [
            'ziyaret_id' => 'INT NOT NULL DEFAULT 0',
            'giris' => 'SMALLINT NOT NULL DEFAULT 0',
            'kanal' => "VARCHAR(12) NOT NULL DEFAULT ''",
            'ic_onceki' => "VARCHAR(255) NOT NULL DEFAULT ''",
            'dil' => "VARCHAR(8) NOT NULL DEFAULT ''",
            'aile' => "VARCHAR(60) NOT NULL DEFAULT ''",
            'baslik' => 'SMALLINT NULL DEFAULT NULL',
            'ic' => 'SMALLINT NOT NULL DEFAULT 0',
            'sinif' => "CHAR(1) NOT NULL DEFAULT 'i'",
            'bot_puan' => 'SMALLINT NOT NULL DEFAULT 0',
            'maskeli' => 'SMALLINT NOT NULL DEFAULT 0',
        ];
        foreach ($ekle as $sutun => $tanim) {
            if (!$sutunVar('ziyaretci_kayitlari', $sutun)) {
                $db->pdo()->exec('ALTER TABLE ziyaretci_kayitlari ADD COLUMN ' . $sutun . ' ' . $tanim);
            }
        }
        if (!$sutunVar('ziyaretci_asim', 'maskeli')) {
            $db->pdo()->exec('ALTER TABLE ziyaretci_asim ADD COLUMN maskeli SMALLINT NOT NULL DEFAULT 0');
        }
        $auto = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS ziyaretler (id {$auto}, gun DATE NOT NULL, kimlik CHAR(16) NOT NULL DEFAULT '',
            bas DATETIME NOT NULL, son DATETIME NOT NULL, goruntuleme INT NOT NULL DEFAULT 0, istek INT NOT NULL DEFAULT 0,
            giris_yol VARCHAR(255) NOT NULL DEFAULT '', cikis_yol VARCHAR(255) NOT NULL DEFAULT '', kanal VARCHAR(12) NOT NULL DEFAULT '',
            motor VARCHAR(20) NOT NULL DEFAULT '', kaynak_alan VARCHAR(100) NOT NULL DEFAULT '', cihaz VARCHAR(10) NOT NULL DEFAULT '',
            ulke CHAR(2) NOT NULL DEFAULT '', sinif CHAR(1) NOT NULL DEFAULT 'i', bot_puan SMALLINT NOT NULL DEFAULT 0, ic SMALLINT NOT NULL DEFAULT 0)"
            . Migrator::tableOptions($db));
        foreach ([
            'CREATE INDEX idx_ziyaretci_kayitlari_ziyaret ON ziyaretci_kayitlari (ziyaret_id)',
            'CREATE INDEX idx_ziyaretci_kayitlari_maskeli ON ziyaretci_kayitlari (maskeli, zaman)',
            'CREATE INDEX idx_ziyaretler_gun ON ziyaretler (gun, sinif)',
            'CREATE INDEX idx_ziyaretler_kimlik ON ziyaretler (kimlik, gun)',
        ] as $sql) {
            try {
                $db->pdo()->exec($sql);
            } catch (\PDOException $e) {
                // Yalnız "indeks zaten var" yutulur (MySQL 1061; SQLite "already exists"); başka DDL hatası yukarı çıkar (denetim notu)
                if ((int) ($e->errorInfo[1] ?? 0) !== 1061 && !str_contains($e->getMessage(), 'already exists')) {
                    throw $e;
                }
            }
        }
        // Var olan bot adlı satırlar: yeniden hesaplama gelene dek de doğru kovada görünsün
        $db->query("UPDATE ziyaretci_kayitlari SET sinif = 'b', bot_puan = 100 WHERE bot <> '' AND sinif <> 'b'");
        if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', ['ziyaretci_siniflama_surum'])) {
            $db->insert('settings', ['skey' => 'ziyaretci_siniflama_surum', 'svalue' => '0', 'sgroup' => 'gizli',
                'label' => '', 'stype' => 'text',
                'sort_order' => 99, 'default_value' => '0', 'updated_at' => Database::now()]);
        }
    },
];
