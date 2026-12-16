<?php
declare(strict_types=1);

use App\Core\Asistan\Tohum;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Migrator;

/*
 * Sohbet asistanı "Site Adı Yardım" (App\Core\Asistan; uçlar /asistan/veri|sor|olay; sağ alttaki WhatsApp düğmesinin yerine):
 *  - tablolar: asistan_dugum, asistan_secenek, asistan_niyet, asistan_bulunamayan (maskeli anlaşılamayan sorular), asistan_olay
 *    (günlük anonim sayaçlar). DDL database/schema.sql ile aynı.
 *  - ayarlar (İletişim grubu, yalnız eksikse): asistan_aktif = 0 (var olan kurulumda pencere yönetimden açılana dek eski WhatsApp düğmesi kalır), asistan_baslik.
 *  - içerik: database/content/asistan.php → Tohum::uygula (anahtar yoksa eklenir; dosya yoksa ya da bozuksa atlanır, hata vermez).
 *    İçeriğin sonraki sürümleri yeni bir migration'dan aynı çağrıyla gelir.
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Sohbet asistanı: düğüm, seçenek, niyet, anlaşılamayan soru ve olay tabloları, ayarlar ve başlangıç içeriği',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $tablolar = [
            'asistan_dugum' => "id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                anahtar VARCHAR(60) NOT NULL, mesajlar TEXT NOT NULL, aktif SMALLINT NOT NULL DEFAULT 1, sira INT NOT NULL DEFAULT 0,
                updated_at DATETIME NOT NULL, PRIMARY KEY (id), UNIQUE KEY uq_asistan_dugum_anahtar (anahtar)",
            'asistan_secenek' => "id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                dugum_id INT UNSIGNED NOT NULL, etiket VARCHAR(120) NOT NULL, tur VARCHAR(12) NOT NULL, hedef VARCHAR(300) NOT NULL DEFAULT '',
                sira INT NOT NULL DEFAULT 0, PRIMARY KEY (id), KEY idx_asistan_secenek_dugum (dugum_id, sira)",
            'asistan_niyet' => "id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                anahtar VARCHAR(60) NOT NULL, ifadeler TEXT NOT NULL, dugum_anahtar VARCHAR(60) NOT NULL, oncelik SMALLINT NOT NULL DEFAULT 0,
                aktif SMALLINT NOT NULL DEFAULT 1, updated_at DATETIME NOT NULL, PRIMARY KEY (id), UNIQUE KEY uq_asistan_niyet_anahtar (anahtar)",
            'asistan_bulunamayan' => "id INT UNSIGNED NOT NULL AUTO_INCREMENT,
                metin VARCHAR(120) NOT NULL, sayi INT NOT NULL DEFAULT 1, ilk_gorulme DATE NOT NULL, son_gorulme DATE NOT NULL,
                PRIMARY KEY (id), UNIQUE KEY uq_asistan_bulunamayan_metin (metin)",
            'asistan_olay' => "gun DATE NOT NULL, dugum_anahtar VARCHAR(60) NOT NULL DEFAULT '', olay VARCHAR(12) NOT NULL,
                sayi INT NOT NULL DEFAULT 0, PRIMARY KEY (gun, dugum_anahtar, olay)",
        ];
        $indeksler = [];
        foreach ($tablolar as $ad => $sutunlar) {
            if ($sqlite) {
                // SQLite: AUTOINCREMENT birincil anahtar, UNIQUE kısıtı satır içi, ikincil indeks ayrı komutla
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

        $now = Database::now();
        $ayarlar = [
            ['asistan_aktif', '0', 'iletisim', 'Sayfaların sağ altında "Site Adı Yardım" sohbet penceresini göster (kapalıyken yerine WhatsApp düğmesi basılır; WhatsApp seçenekleri aşağıdaki WhatsApp ayarlarını kullanır)', 'bool', 8],
            ['asistan_baslik', 'Site Adı Yardım', 'iletisim', 'Sohbet penceresinin başlığı', 'text', 9],
        ];
        foreach ($ayarlar as [$k, $v, $g, $label, $type, $order]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$k])) {
                $db->insert('settings', ['skey' => $k, 'svalue' => $v, 'sgroup' => $g, 'label' => $label, 'stype' => $type, 'sort_order' => $order,
                    'default_value' => $v, 'updated_at' => $now]);
            }
        }

        $t = Tohum::uygula($db);
        if ($t['dosya'] && $t['atlanan'] && PHP_SAPI === 'cli') {
            fwrite(STDERR, '0114 not: asistan içeriğinde atlanan ' . count($t['atlanan']) . ' satır (' . implode('; ', array_slice($t['atlanan'], 0, 5)) . ")\n");
        }
        Cache::clear();
    },
];
