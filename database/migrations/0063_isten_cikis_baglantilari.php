<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Plan K "kıdem + ihbar: ortak giriş ve çapraz bağlantı": kıdem tazminatı ve yıllık izin araçlarının içeriğine
 * İşten Çıkış Hesaplama (/araclar/isten-cikis-hesaplama) bağlantısı (ihbar içeriğinde zaten var). İdempotent.
 *  - tools.content: yalnız mevcut metin bir önceki varsayılanla (sha256; 0010/0053/0062 kalıbı) birebir aynıysa meta.php'deki yeni
 *    metinle güncellenir (content_updated_at ilerler). Panelden düzenlenmiş metne dokunulmaz; audit_log'a not düşülür.
 *  - Zaten yeni metinle aynıysa (ör. Kod ile eşitle uygulanmış) hiçbir şey yapılmaz.
 */
return [
    'description' => 'Kıdem ve yıllık izin içeriğine İşten Çıkış Hesaplama bağlantısı (panelden düzenlenmemişse)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // slug => [modül, bir önceki varsayılan içeriğin sha256 özeti]
        $araclar = [
            'kidem-tazminati-hesaplama' => ['kidem', '57fa8d0b0986601659146fc62abaf2f646354e857e0c04b2af57ef478aa6d353'],
            'yillik-izin-hesaplama' => ['yillikizin', '0d1c11a4a577ba3064659e6b45cd72756767e51a410ca3c73f02ba20e0837dbc'],
        ];
        foreach ($araclar as $slug => [$modul, $onceki]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT content FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $m = require $f;
            $yeni = (string) ($m['content'] ?? '');
            $cur = $sha($row['content']);
            if ($yeni === '' || $cur === $sha($yeni)) {
                continue;
            }
            if ($cur === $onceki) {
                $db->update('tools', ['content' => $yeni, 'updated_at' => $now, 'content_updated_at' => $now], 'slug = :s', ['s' => $slug]);
            } else {
                $notlar[] = "{$slug} içeriği panelden değiştirilmiş; İşten Çıkış Hesaplama bağlantısını (/araclar/isten-cikis-hesaplama) elle ekleyin (Kod ile eşitle)";
            }
        }

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0063: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0063 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
