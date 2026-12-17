<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Bilgi fişi 2027, mali müşavir e-dönüşüm bedeli ve %18 tecil rehberlerinde çizim görselleri yerine fotoğraflar
 * (<slug>-foto-1.webp, -foto-2.webp; 1200x675). Görseller uzun süreli değişmez önbellekle sunulduğu için yeni dosya adları kullanılır;
 * eski <slug>-1.webp / -2.webp dosyaları paylaşılmış bağlantılar kırılmasın diye yerinde kalır. İdempotent; SQLite ve MySQL uyumlu.
 *  - Sayfa içeriği YALNIZ bir önceki varsayılanla birebir aynıysa database/content/rehberler.php'deki yeni varsayılanla değiştirilir;
 *    panelden düzenlenmişse dokunulmaz, audit_log'a not düşülür (aynı not ikinci kez yazılmaz).
 *  - Önbellek temizlenir.
 */
return [
    'description' => 'Bilgi fişi, e-dönüşüm bedeli ve %18 tecil rehberlerinde çizimler yerine fotoğraf görselleri',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $rehber = require dirname(__DIR__) . '/content/rehberler.php';
        // slug => bir önceki varsayılanın sha256'sı (satır sonu normalleştirilmiş, sondaki boşluk kırpılmış)
        $oncekiler = [
            'bilgi-fisi-kalkiyor-2027' => '5ce4cafbe74a2d705ddbdbc898a7d6de341e36f4fe4c6628c3f9ed175bd83797',
            'mali-musavir-e-donusum-bedeli' => '7e4fb0b3772659d77921297d315bb37ea3269cb74ce2c2176e52ae7679938fb6',
            'vergi-sgk-borcu-yuzde-18-tecil' => '0ab91ceb74a5c7eaafe5b52307b71eb977c4f7c507b5d1259b9d4f7a5f054d30',
        ];
        $norm = static fn (?string $t): string => rtrim(str_replace("\r\n", "\n", (string) $t));

        foreach ($oncekiler as $slug => $eski) {
            $yeni = (string) ($rehber[$slug][1] ?? '');
            $row = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = 'rehber'", [$slug]);
            if (!$row || $yeni === '' || $norm($row['content']) === $norm($yeni)) {
                continue;
            }
            if (hash('sha256', $norm($row['content'])) === $eski) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
                continue;
            }
            $not = "0131: /rehber/{$slug} içeriği panelden değiştirilmiş; çizim görsellerini ({$slug}-1.webp, -2.webp) "
                . "fotoğraflarla ({$slug}-foto-1.webp, -foto-2.webp, 1200x675) ve yeni alt metinlerle elle değiştirin (database/content/rehberler.php)";
            $detay = mb_substr($not, 0, 500);
            // Göç yeniden çalışırsa aynı not ikinci kez düşülmez
            if ($db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                continue;
            }
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay,
                'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, $not . "\n");
            }
        }
        Cache::clear();
    },
];
