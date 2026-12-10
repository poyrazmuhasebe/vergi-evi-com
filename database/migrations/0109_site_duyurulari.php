<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Migrator;

/*
 * Site duyuruları (App\Core\Duyuru; partials/duyuru.php, assets/css/duyuru.css, Yönetim → Duyurular):
 *  - duyurular: başlık, üst satır, metin, isteğe bağlı bağlantı, tema (kandil | bayram | genel), kapsam (tum | ana),
 *    başlangıç/bitiş (Europe/Istanbul yerel saati), kapatılabilir, yayında.
 *  - media: tema simgeleri (kandil, bayram) ve şeridin zemin deseni; panelden değiştirilebilir.
 *  - İlk kayıt: Regaip Kandili 2026 (Diyanet dinî günler takvimi: 10 Aralık 2026 Perşembe; Recep'in ilk cuma gecesi);
 *    kandil gecesi boyunca, 11 Aralık 01:00'de kalkar.
 *    Aynı başlık ve başlangıçla kayıt varsa eklenmez.
 *  - Çerez Politikası "Tarayıcı deposu" listesine kapatma kaydı (ve-duyuru-kapali). Çapa tam bir kez geçmiyorsa içeriğe
 *    dokunulmaz, audit_log'a not düşülür (yinelenmez). Kaynak metin database/content/yasal-metinler.php.
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Site duyuruları: duyurular tablosu, tema görselleri, Regaip Kandili duyurusu, Çerez Politikası tarayıcı deposu satırı',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $auto = $sqlite ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS duyurular (id {$auto},
            baslik VARCHAR(120) NOT NULL, ust_baslik VARCHAR(80) NOT NULL DEFAULT '', metin VARCHAR(300) NOT NULL DEFAULT '',
            link_url VARCHAR(300) NOT NULL DEFAULT '', link_metni VARCHAR(60) NOT NULL DEFAULT '',
            tema VARCHAR(20) NOT NULL DEFAULT 'genel', kapsam VARCHAR(10) NOT NULL DEFAULT 'tum',
            baslangic DATETIME NOT NULL, bitis DATETIME NOT NULL,
            kapatilabilir SMALLINT NOT NULL DEFAULT 1, is_active SMALLINT NOT NULL DEFAULT 1,
            created_at DATETIME NOT NULL, updated_at DATETIME NOT NULL)" . Migrator::tableOptions($db));
        try {
            $db->pdo()->exec('CREATE INDEX idx_duyuru_aralik ON duyurular (is_active, baslangic, bitis)');
        } catch (\Throwable) {
            // indeks zaten var
        }
        $now = Database::now();

        $gorseller = [
            ['duyuru-kandil', 'Duyuru: kandil simgesi', 96, 96, 'Kandil temalı duyuru şeridinin solunda. Renkli SVG (koyu zemin üstünde).'],
            ['duyuru-bayram', 'Duyuru: hilal ve yıldız', 96, 96, 'Bayram temalı duyuru şeridinin solunda. Renkli SVG (koyu zemin üstünde).'],
            ['duyuru-desen', 'Duyuru: zemin deseni', 48, 48, 'Kandil ve bayram şeridinin zemininde döşeme olarak tekrarlanır. Maske olarak kullanılır: yalnız şekil önemli, renk CSS\'ten gelir.'],
        ];
        foreach ($gorseller as $i => [$key, $title, $w, $h, $note]) {
            if (!$db->value('SELECT 1 FROM media WHERE mkey = ?', [$key])) {
                $db->insert('media', ['mkey' => $key, 'title' => $title, 'mgroup' => 'illustrasyon',
                    'default_path' => 'assets/img/duyuru/' . substr($key, 7) . '.svg', 'alt_text' => '', 'width' => $w, 'height' => $h,
                    'usage_note' => $note, 'sort_order' => 70 + $i, 'updated_at' => $now]);
            }
        }

        $regaip = ['baslik' => 'Regaip Kandiliniz mübarek olsun', 'baslangic' => '2026-12-10 00:00:00'];
        if (!$db->value('SELECT 1 FROM duyurular WHERE baslik = ? AND baslangic = ?', [$regaip['baslik'], $regaip['baslangic']])) {
            $db->insert('duyurular', $regaip + [
                'ust_baslik' => 'Üç Aylar başladı',
                'metin' => 'Bu mübarek gecenin size ve sevdiklerinize huzur, sağlık ve bereket getirmesini dileriz.',
                'link_url' => '', 'link_metni' => '', 'tema' => 'kandil', 'kapsam' => 'tum',
                'bitis' => '2026-12-11 01:00:00', 'kapatilabilir' => 1, 'is_active' => 1,
                'created_at' => $now, 'updated_at' => $now,
            ]);
        }

        $capa = '<li><strong>ma-tema:</strong> açık/koyu tema tercihiniz.</li>';
        $satir = '<li><strong>ve-duyuru-kapali:</strong> kapattığınız site duyurularının kısa kimlikleri; aynı duyuru size yeniden gösterilmez. Kişisel bilgi içermez.</li>';
        $sayfa = $db->fetch("SELECT id, content FROM pages WHERE slug = 'cerez-politikasi' AND section = ''");
        if ($sayfa) {
            $icerik = str_replace("\r\n", "\n", (string) $sayfa['content']);
            if (!str_contains($icerik, 've-duyuru-kapali')) {
                if (substr_count($icerik, $capa) === 1) {
                    $db->update('pages', ['content' => str_replace($capa, $capa . "\n" . $satir, $icerik), 'updated_at' => $now],
                        'id = :id', ['id' => $sayfa['id']]);
                } else {
                    $not = '0109: /cerez-politikasi içeriği panelden değiştirilmiş; "Tarayıcı deposu" listesine ve-duyuru-kapali satırını '
                        . 'database/content/yasal-metinler.php\'deki metinle elle ekleyin';
                    if (!$db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$not])) {
                        $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'ip' => '', 'created_at' => $now,
                            'detail' => $not]);
                        if (PHP_SAPI === 'cli') {
                            fwrite(STDERR, "0109 not: /cerez-politikasi elle güncellenmeli (ve-duyuru-kapali)\n");
                        }
                    }
                }
            }
        }
        Cache::clear();
    },
];
