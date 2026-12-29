<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\PageImages;

/*
 * /rehber/elektronik-pay-ve-karar-defteri-etds sayfasına fotoğraflar: içerikte iki fotoğraf (<slug>-foto-1.webp, -foto-2.webp), başlık bandı ve
 * kapanış (media kayıtları, App\Core\PageImages). İdempotent; SQLite ve MySQL uyumlu.
 *  - İçerik YALNIZ bir önceki varsayılanla birebir aynıysa database/content/rehberler.php'deki metinle değişir; panelden
 *    düzenlenmişse dokunulmaz, audit_log'a tek not düşer.
 */
return [
    'description' => 'Elektronik pay ve karar defteri rehberine fotoğraflar',
    'up' => static function (Database $db): void {
        $now = Database::now();
        PageImages::seed($db);
        $slug = 'elektronik-pay-ve-karar-defteri-etds';
        $onceki = '5a601f059c5067038932b509430071392d9162d57d79b5bcad9d3451c16d29ee';
        $norm = static fn (?string $t): string => rtrim(str_replace("\r\n", "\n", (string) $t));
        $yeni = (string) ((require dirname(__DIR__) . '/content/rehberler.php')[$slug][1] ?? '');
        $row = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = 'rehber'", [$slug]);
        if ($row && $yeni !== '' && $norm($row['content']) !== $norm($yeni)) {
            if (hash('sha256', $norm($row['content'])) === $onceki) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } else {
                $detay = "0153: /rehber/{$slug} içeriği panelden değiştirilmiş; fotoğrafları (assets/img/rehber/{$slug}-foto-1.webp, -foto-2.webp) elle ekleyin";
                if (!$db->fetch("SELECT id FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$detay])) {
                    $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $detay, 'ip' => '', 'created_at' => $now]);
                }
            }
        }
        Cache::clear();
    },
];
