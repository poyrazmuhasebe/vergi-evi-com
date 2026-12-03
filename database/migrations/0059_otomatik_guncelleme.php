<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;
use App\Core\Settings;

/*
 * Otomatik güncelleme (App\Core\Guncelleme; app/cli/guncelle.php; Yönetim → Otomatik güncelleme):
 *  - guncelleme_kaynak: kaynak başına panel ayarı ve son durum (kod = App\Core\Guncelleme\Kaynak::kod()). Satır yoksa
 *    varsayılan: aktif=1, otomatik_uygula=0 (yalnız öner) — App\Core\Guncelleme\Yonetici satırı ilk sorguda oluşturur.
 *  - guncelleme_gecmis: her sorgu/uygulama kaydı; degisiklikler JSON (eski/yeni + geri alma için ham önceki değer),
 *    onay_durumu yok|bekliyor|onaylandi|reddedildi|geri_alindi.
 *  - settings: otomatik_guncelleme_aktif (varsayılan 0 = kapalı), otomatik_guncelleme_son_calisma (cron'un son çalıştığı gün,
 *    Y-m-d H:i:s, Europe/Istanbul; tarih kısmı "bugün çalıştı mı" denetiminde kullanılır). Etiketleri boş: Site Ayarları'nda görünmez, Yönetim → Otomatik güncelleme ekranından değişir.
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Otomatik güncelleme: kaynak ayarları, sorgu/uygulama geçmişi, açma/kapama ayarı',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $auto = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $int = $sqlite ? 'INTEGER' : 'INT UNSIGNED';
        $tiny = $sqlite ? 'INTEGER' : 'TINYINT(1)';
        $long = $sqlite ? 'TEXT' : 'MEDIUMTEXT';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS guncelleme_kaynak (kod VARCHAR(60) NOT NULL PRIMARY KEY,
            aktif {$tiny} NOT NULL DEFAULT 1, otomatik_uygula {$tiny} NOT NULL DEFAULT 0,
            son_sorgu DATETIME NULL, son_durum VARCHAR(20) NOT NULL DEFAULT '', son_mesaj VARCHAR(500) NOT NULL DEFAULT '',
            updated_at DATETIME NULL)" . Migrator::tableOptions($db));
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS guncelleme_gecmis (id {$auto}, kod VARCHAR(60) NOT NULL,
            zaman DATETIME NOT NULL, tetik VARCHAR(10) NOT NULL DEFAULT 'panel', durum VARCHAR(20) NOT NULL,
            mesaj VARCHAR(500) NOT NULL DEFAULT '', degisiklikler {$long} NULL, ozet CHAR(64) NOT NULL DEFAULT '',
            uygulandi {$tiny} NOT NULL DEFAULT 0, onay_durumu VARCHAR(15) NOT NULL DEFAULT 'yok',
            admin_id {$int} NULL, islem_zamani DATETIME NULL)" . Migrator::tableOptions($db));
        foreach ([
            'CREATE INDEX idx_gg_kod ON guncelleme_gecmis (kod, id)',
            'CREATE INDEX idx_gg_onay ON guncelleme_gecmis (onay_durumu, id)',
        ] as $sql) {
            try {
                $db->pdo()->exec($sql);
            } catch (\Throwable) {
                // indeks zaten var
            }
        }
        foreach (['otomatik_guncelleme_aktif' => '0', 'otomatik_guncelleme_son_calisma' => ''] as $k => $v) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$k])) {
                $db->insert('settings', ['skey' => $k, 'svalue' => $v, 'sgroup' => 'guncelleme', 'label' => '',
                    'stype' => 'text', 'sort_order' => 1, 'updated_at' => Database::now()]);
            }
        }
        Settings::flush();
    },
];
