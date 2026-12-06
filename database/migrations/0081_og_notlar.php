<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;

/*
 * OG v2 İP-3 (dalga 2, docs/denetim/og-v2-mimari.md §4): güncelleme notları — K2 bildirim yalnız panelde (e-posta YOK).
 *  - guncelleme_not: insanın okuması gereken her şey (App\Core\Guncelleme\NotDeposu; Notlar::ekle tek giriş noktası).
 *      onem   bilgi | uyari | alarm (rozet = açık uyarı + alarm)
 *      tur    uygulandi | onay_bekliyor | karantina | hata | eksik | okunamadi | golge_yapilamadi | golge_alarm | oneri_eskidi
 *             | metin_tutarsiz | ardisik_hata | duzeldi | ozet | …
 *      kod    kaynak kodu (özet notunda NULL) · gecmis_id ilgili guncelleme_gecmis.id · kosu koşu günü (Y-m-d, İstanbul)
 *      baslik kodun kalıbı (düz metin); kaynaktan gelen metin yalnız ayrinti JSON'unda (görünümde e() ile)
 *      ozet   yineleme önleme (UNIQUE) · durum acik | okundu | kapatildi (sistem kapattı: öneri sonuçlandı, kaynak düzeldi)
 *      okuyan_id / okunma: okundu işaretleyen yönetici ve zaman (sistem kapatmasında okuyan_id NULL)
 *  - guncelleme_kaynak.ardisik_hata (cron koşusunda hata/eksik/okunamadı → +1, başarı → 0; 3'te bir kez ALARM) ve son_basari.
 * Kişisel veri yok (yönetici adı tutulmaz, yalnız id). Okunmuş bilgi notları 180 gün sonra app/cli/bakim.php ile silinir; uyarı/alarm silinmez.
 * guncelleme_kaynak yoksa (0059 uygulanmamış) sütun eklenmez. İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'OG notları: guncelleme_not tablosu, kaynak ardışık hata sayacı',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $auto = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $int = $sqlite ? 'INTEGER' : 'INT UNSIGNED';
        $long = $sqlite ? 'TEXT' : 'MEDIUMTEXT';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS guncelleme_not (id {$auto}, zaman DATETIME NOT NULL,
            onem VARCHAR(10) NOT NULL DEFAULT 'bilgi', tur VARCHAR(30) NOT NULL DEFAULT '', kod VARCHAR(60) NULL,
            gecmis_id {$int} NULL, kosu CHAR(10) NULL, baslik VARCHAR(200) NOT NULL DEFAULT '', ayrinti {$long} NULL,
            ozet CHAR(64) NOT NULL, durum VARCHAR(12) NOT NULL DEFAULT 'acik', okuyan_id {$int} NULL, okunma DATETIME NULL)" . Migrator::tableOptions($db));
        foreach ([
            'CREATE UNIQUE INDEX uq_gn_ozet ON guncelleme_not (ozet)',
            'CREATE INDEX idx_gn_durum ON guncelleme_not (durum, onem, id)',
            'CREATE INDEX idx_gn_kod ON guncelleme_not (kod, tur, id)',
            'CREATE INDEX idx_gn_gecmis ON guncelleme_not (gecmis_id)',
        ] as $sql) {
            try {
                $db->pdo()->exec($sql);
            } catch (\Throwable) {
                // indeks zaten var
            }
        }
        try {
            $db->value('SELECT COUNT(*) FROM guncelleme_kaynak');
        } catch (\Throwable) {
            return;
        }
        $sutunVar = static function (string $sutun) use ($db, $sqlite): bool {
            if ($sqlite) {
                foreach ($db->fetchAll('PRAGMA table_info(guncelleme_kaynak)') as $c) {
                    if ((string) $c['name'] === $sutun) {
                        return true;
                    }
                }
                return false;
            }
            return (bool) $db->value('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', ['guncelleme_kaynak', $sutun]);
        };
        foreach (['ardisik_hata' => 'SMALLINT NOT NULL DEFAULT 0', 'son_basari' => 'DATETIME NULL'] as $sutun => $tanim) {
            if (!$sutunVar($sutun)) {
                $db->pdo()->exec('ALTER TABLE guncelleme_kaynak ADD COLUMN ' . $sutun . ' ' . $tanim);
            }
        }
    },
];
