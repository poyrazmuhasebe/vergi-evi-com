<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Media;
use App\Core\PageImages;

/*
 * /rehber/asgari-ucret-2027-degisen-tutarlar sayfasına fotoğraflar: içerikte iki fotoğraf (<slug>-foto-1.webp, -foto-2.webp), başlık bandı ve
 * kapanış (media kayıtları, App\Core\PageImages). İdempotent; SQLite ve MySQL uyumlu.
 *  - İçerik YALNIZ bir önceki varsayılanla birebir aynıysa database/content/rehberler.php'deki metinle değişir; panelden
 *    düzenlenmişse dokunulmaz, audit_log'a tek not düşer.
 */
return [
    'description' => '2027 asgari ücret rehberine fotoğraflar',
    'up' => static function (Database $db): void {
        $now = Database::now();
        PageImages::seed($db);
        $key = 'duyuru-asgari-ucret-2027';
        if (!$db->value('SELECT 1 FROM media WHERE mkey = ?', [$key])) {
            $db->insert('media', [
                'mkey' => $key, 'title' => 'Duyuru: 2027 asgari ücret', 'mgroup' => 'illustrasyon',
                'default_path' => 'assets/img/duyuru/asgari-ucret-2027.webp', 'alt_text' => '',
                'width' => 2172, 'height' => 258, 'usage_note' => 'Asgari ücret duyurusunun panoramik arka planı.',
                'sort_order' => 73, 'updated_at' => $now,
            ]);
            Media::flush();
        }
        $slug = 'asgari-ucret-2027-degisen-tutarlar';
        $onceki = '63f7a7337b0d32b38e2681a8d8210cb86e17ac10eb7028542e9aa52c9b144411';
        $norm = static fn (?string $t): string => rtrim(str_replace("\r\n", "\n", (string) $t));
        $yeni = (string) ((require dirname(__DIR__) . '/content/rehberler.php')[$slug][1] ?? '');
        $row = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = 'rehber'", [$slug]);
        if ($row && $yeni !== '' && $norm($row['content']) !== $norm($yeni)) {
            if (hash('sha256', $norm($row['content'])) === $onceki) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $detay = "0155: /rehber/{$slug} içeriği panelden değiştirilmiş; fotoğrafları (assets/img/rehber/{$slug}-foto-1.webp, -foto-2.webp) elle ekleyin";
                if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                    $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
                }
            }
        }
        Cache::clear();
    },
];
