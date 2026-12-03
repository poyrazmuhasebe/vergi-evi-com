<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Migrator;

/*
 * Ziyaretçi paneli (docs/planlar/dalga-aa.md "Ek: Ziyaretçi paneli"; App\Core\Ziyaretci\*):
 *  - ziyaretci_kayitlari: istek ayrıntısı (tam IP, UA, yol, durum, cihaz, konum, kaynak alan adı, günlük özet). 30 gün sonra
 *    app/cli/bakim.php siler (Depo::temizle; önce o günün toplamları üretilir).
 *  - ziyaretci_saatlik, ziyaretci_gunluk: anonim toplamlar (IP/özet/UA yok), kalıcı.
 *  - settings.ziyaretci_kaydi (Analitik grubu, bool, varsayılan açık): kapalıyken hiçbir istek kaydedilmez.
 *  - KVKK Aydınlatma Metni (yeni satır + toplama yöntemi) ve Gizlilik Politikası ("Ziyaret istatistiği (çerezsiz)" bölümü):
 *    panelden düzenlenmiş metne dokunulmaz; yalnız içerik bir önceki varsayılanla (sha256 aşağıda) birebir aynıysa güncellenir,
 *    değilse audit_log'a not düşülür (0028/0068 kalıbı).
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Ziyaretçi kayıtları (ayrıntı 30 gün + anonim toplamlar), ziyaretci_kaydi ayarı, KVKK/Gizlilik metinleri',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $auto = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $opt = Migrator::tableOptions($db);
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS ziyaretci_kayitlari (id {$auto}, zaman DATETIME NOT NULL, ziyaretci CHAR(16) NOT NULL,
            ip VARCHAR(45) NOT NULL, yontem CHAR(1) NOT NULL DEFAULT 'G', yol VARCHAR(255) NOT NULL, durum SMALLINT NOT NULL DEFAULT 200,
            cihaz VARCHAR(10) NOT NULL DEFAULT '', tarayici VARCHAR(30) NOT NULL DEFAULT '', os VARCHAR(30) NOT NULL DEFAULT '',
            bot VARCHAR(40) NOT NULL DEFAULT '', ulke CHAR(2) NOT NULL DEFAULT '', bolge VARCHAR(80) NOT NULL DEFAULT '',
            sehir VARCHAR(80) NOT NULL DEFAULT '', kaynak VARCHAR(100) NOT NULL DEFAULT '', motor VARCHAR(20) NOT NULL DEFAULT '',
            ua VARCHAR(400) NOT NULL DEFAULT '')" . $opt);
        $db->pdo()->exec('CREATE TABLE IF NOT EXISTS ziyaretci_saatlik (saat DATETIME NOT NULL, bot SMALLINT NOT NULL DEFAULT 0,
            goruntuleme INT NOT NULL DEFAULT 0, ziyaretci INT NOT NULL DEFAULT 0, PRIMARY KEY (saat, bot))' . $opt);
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS ziyaretci_gunluk (gun DATE NOT NULL, boyut VARCHAR(12) NOT NULL, deger VARCHAR(190) NOT NULL DEFAULT '',
            bot SMALLINT NOT NULL DEFAULT 0, goruntuleme INT NOT NULL DEFAULT 0, ziyaretci INT NOT NULL DEFAULT 0, PRIMARY KEY (gun, boyut, deger, bot))" . $opt);
        foreach ([
            'CREATE INDEX idx_ziyaretci_kayitlari_zaman ON ziyaretci_kayitlari (zaman)',
            'CREATE INDEX idx_ziyaretci_kayitlari_ziyaretci ON ziyaretci_kayitlari (ziyaretci, zaman)',
            'CREATE INDEX idx_ziyaretci_kayitlari_ip ON ziyaretci_kayitlari (ip, zaman)',
            'CREATE INDEX idx_ziyaretci_kayitlari_durum ON ziyaretci_kayitlari (durum, zaman)',
            'CREATE INDEX idx_ziyaretci_gunluk_boyut ON ziyaretci_gunluk (boyut, gun)',
        ] as $sql) {
            try {
                $db->pdo()->exec($sql);
            } catch (\Throwable) {
                // indeks zaten var
            }
        }

        if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', ['ziyaretci_kaydi'])) {
            $db->insert('settings', ['skey' => 'ziyaretci_kaydi', 'svalue' => '1', 'sgroup' => 'analitik',
                'label' => 'Çerezsiz ziyaretçi kaydı (Yönetim → Ziyaretçiler): IP, sayfa, cihaz, konum 30 gün tutulur; kapalıyken hiçbir istek kaydedilmez',
                'stype' => 'bool', 'sort_order' => 7, 'default_value' => '1', 'updated_at' => Database::now()]);
        }

        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $yeni = require dirname(__DIR__) . '/content/yasal-metinler.php';
        $onceki = [
            'kvkk-aydinlatma-metni' => ['c82cfa3f46990ff015485c15340d3252e2bdb20a1c240be3f32f393902a10376', 'Ziyaret istatistiği ve site güvenliği'],
            'gizlilik-politikasi' => ['3eff26b9394b21b6a6781d2450c303f5e6f4a1b30c102e45d490050742787e9b', 'Ziyaret istatistiği (çerezsiz)'],
        ];
        foreach ($onceki as $slug => [$hash, $isaret]) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if (!$row || !isset($yeni[$slug])) {
                continue;
            }
            [$title, $html] = $yeni[$slug];
            $cur = hash('sha256', $norm($row['content']));
            if ($cur === $hash) {
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => Database::now()], 'slug = :s', ['s' => $slug]);
            } elseif ($cur !== hash('sha256', $norm($html)) && !str_contains((string) $row['content'], $isaret)) {
                $not = '0074: ' . $title . ' panelden değiştirilmiş; "' . $isaret . '" bölümünü (çerezsiz ziyaretçi kaydı, IP 30 gün) elle ekleyin';
                if (!$db->value('SELECT 1 FROM audit_log WHERE action = ? AND detail = ?', ['veritabani_guncelle_not', $not])) {
                    $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $not, 'ip' => '', 'created_at' => Database::now()]);
                }
                if (PHP_SAPI === 'cli') {
                    fwrite(STDERR, $not . "\n");
                }
            }
        }
        Cache::clear();
    },
];
