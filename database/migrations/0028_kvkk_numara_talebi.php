<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * KVKK Aydınlatma Metni: numara ekleme talebi formu (/kurum-numaralari, migration 0027) eklendi — işlenen veriler (talep içeriği,
 * isteğe bağlı e-posta, IP'den üretilen geri döndürülemez özet), amaç, hukuki sebep ve saklama süreleri (IP özeti 30 gün, e-posta
 * 1 yıl, reddedilen talepler 90 gün); "tek form … hata bildirimi" cümlesi düzeltildi; 24 saatlik IP özeti satırı ayrıştırıldı.
 * Metin database/content/yasal-metinler.php'den gelir. Panelden düzenlenmiş sayfaya dokunulmaz: yalnız içerik bir önceki
 * varsayılan metinle (özeti aşağıda) birebir aynıysa güncellenir (0009 ile aynı desen).
 */
return [
    'description' => 'KVKK Aydınlatma Metni: numara ekleme talebi formu satırı ve form cümlesi',
    'up' => static function (Database $db): void {
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $onceki = 'b11f8e09d90eb97e52bf2379e140f196ffef8737f4c89d7d2d25d2c02a4d8602';
        $yeni = require dirname(__DIR__) . '/content/yasal-metinler.php';
        $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', ['kvkk-aydinlatma-metni']);
        if ($row && isset($yeni['kvkk-aydinlatma-metni']) && hash('sha256', $norm($row['content'])) === $onceki) {
            [$title, $html] = $yeni['kvkk-aydinlatma-metni'];
            $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => Database::now()], 'slug = :s', ['s' => 'kvkk-aydinlatma-metni']);
        }
        Cache::clear();
    },
];
