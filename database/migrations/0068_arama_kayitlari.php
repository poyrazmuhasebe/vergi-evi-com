<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Migrator;

/*
 * Site araması (docs/planlar/site-arama.md, kararlar 2026-12-02):
 *  - arama_kayitlari: anonim arama günlüğü (App\Core\Arama\Gunluk). Yalnız gün, yüzey ('sayfa'|'oneri'), normalleştirilmiş sorgu
 *    (≤ 80 karakter), sonuç sayısı ve sayaç; IP/çerez/oturum/saat YOK. UNIQUE(gun, yuzey, sorgu): aynı gün aynı sorgu sayaç artırır.
 *    90 günden eskiler app/cli/bakim.php ile silinir.
 *  - KVKK Aydınlatma Metni: "Site araması" satırı (database/content/yasal-metinler.php). Panelden düzenlenmiş metne dokunulmaz:
 *    yalnız içerik bir önceki varsayılanla (sha256 aşağıda; 0028/0063 kalıbı) birebir aynıysa güncellenir, değilse audit_log'a not.
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Anonim arama günlüğü (arama_kayitlari) ve KVKK Aydınlatma Metni site araması satırı',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $auto = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS arama_kayitlari (id {$auto}, gun DATE NOT NULL, yuzey VARCHAR(10) NOT NULL,
            sorgu VARCHAR(80) NOT NULL, sonuc INT NOT NULL DEFAULT 0, sayac INT NOT NULL DEFAULT 1)" . Migrator::tableOptions($db));
        foreach ([
            'CREATE UNIQUE INDEX uq_arama_kayitlari_gun_yuzey_sorgu ON arama_kayitlari (gun, yuzey, sorgu)',
            'CREATE INDEX idx_arama_kayitlari_sorgu ON arama_kayitlari (sorgu)',
        ] as $sql) {
            try {
                $db->pdo()->exec($sql);
            } catch (\Throwable) {
                // indeks zaten var
            }
        }

        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $onceki = '3d8a271ec839f69e545704fcad14e696840253ffcb99786d2616fcd69cdbd726';
        $yeni = require dirname(__DIR__) . '/content/yasal-metinler.php';
        $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', ['kvkk-aydinlatma-metni']);
        if ($row && isset($yeni['kvkk-aydinlatma-metni'])) {
            [$title, $html] = $yeni['kvkk-aydinlatma-metni'];
            $cur = hash('sha256', $norm($row['content']));
            if ($cur === $onceki) {
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => Database::now()], 'slug = :s', ['s' => 'kvkk-aydinlatma-metni']);
            } elseif ($cur !== hash('sha256', $norm($html)) && !str_contains((string) $row['content'], 'Site araması')) {
                $not = '0068: KVKK Aydınlatma Metni panelden değiştirilmiş; "Site araması" satırını (anonim arama günlüğü, 90 gün) elle ekleyin';
                // Elle yeniden koşuda not yinelenmez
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
