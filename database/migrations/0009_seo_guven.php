<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Migrator;

/*
 * Faz 3 (SEO ve güven):
 *  - hata_bildirimleri tablosu (/hata-bildir)
 *  - seo_meta: database/content/seo.php başlık/açıklamaları — yalnız kaydı olmayan ya da başlığı ve açıklaması boş rotalara
 *  - varsayılan paylaşım görseli PNG (media og-default varsayılan yolu; yüklenmiş özel görsel varsa o kullanılmaya devam eder)
 *  - yasal sayfalar (hata bildirimi eklendi) ve kurumsal sayfalar (hakkımızda, editoryal ilkeler): yalnız bir önceki varsayılan
 *    metin değiştirilmemişse güncellenir; panelden düzenlenmiş sayfaya dokunulmaz
 */
return [
    'description' => 'Hata bildirimleri, SEO başlık/açıklamaları, PNG paylaşım görseli, yasal ve kurumsal sayfa güncellemeleri',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $auto = $db->driver() === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS hata_bildirimleri (id {$auto}, sayfa VARCHAR(300) NOT NULL DEFAULT '', aciklama TEXT NOT NULL,
            eposta VARCHAR(190) NOT NULL DEFAULT '', durum VARCHAR(20) NOT NULL DEFAULT 'yeni', yonetici_notu VARCHAR(500) NOT NULL DEFAULT '',
            created_at DATETIME NOT NULL, updated_at DATETIME NULL)" . Migrator::tableOptions($db));
        try {
            $db->pdo()->exec('CREATE INDEX idx_hata_durum ON hata_bildirimleri (durum, created_at)');
        } catch (\Throwable) {
            // indeks zaten var
        }

        // SEO başlık ve açıklamaları
        foreach (require dirname(__DIR__) . '/content/seo.php' as $key => [$title, $desc]) {
            $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $title, 'description' => $desc, 'updated_at' => $now]);
            } elseif (trim((string) $row['title']) === '' && trim((string) $row['description']) === '') {
                $db->update('seo_meta', ['title' => $title, 'description' => $desc, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        // Varsayılan paylaşım görseli: PNG (sosyal ağlar SVG göstermez)
        $db->update('media', ['default_path' => 'assets/img/og/og-default.png', 'usage_note' => 'Sosyal medya için 1200×630 PNG; sayfaya özel görseller assets/img/og/ (dev/og-gorselleri.php)', 'updated_at' => $now],
            'mkey = :k', ['k' => 'og-default']);

        // Sayfa metinleri: bir önceki varsayılan metnin özeti tutuyorsa güncelle
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $oncekiler = [
            'iletisim' => 'f83c532426f31117ab8268cae5ee2317bd41df885f9cd20e0d5c22913d3f8577',
            'gizlilik-politikasi' => '7f8f24d0860a94b627d089bf0728d4787b4cc3eb532992342103e477cbc15585',
            'kvkk-aydinlatma-metni' => '76e4ae0559013fac386cf8a5dcf71a8f3aad4599f621888b7eb0c3ff9615f144',
            'hakkimizda' => 'db827fe2992c5490edfb8d01916d9d6a11bb181b2900581906ba24df07320456',
            'editoryal-ilkeler' => 'f162e8a02641a0469484e7ef3e3c9a744b096935ec36795c8a962c86d35d3c42',
        ];
        $yeni = (require dirname(__DIR__) . '/content/yasal-metinler.php') + (require dirname(__DIR__) . '/content/kurumsal-sayfalar.php');
        foreach ($oncekiler as $slug => $hash) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if ($row && isset($yeni[$slug]) && hash('sha256', $norm($row['content'])) === $hash) {
                [$title, $html] = $yeni[$slug];
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => $now], 'slug = :s', ['s' => $slug]);
            }
        }
        Cache::clear();
    },
];
