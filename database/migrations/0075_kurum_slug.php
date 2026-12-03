<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\KurumRehberi;

/*
 * Kurum başına temiz adresli sayfa: /kurum-numaralari/{slug} (Tasarım B, kullanıcı onayı 2026-12-02).
 *  - kurumlar.slug VARCHAR(120) NULL (benzersiz): kurum adından (Türkçe karakter dönüşümü; çakışmada il, sonra -2, -3 …).
 *  - kurum_slug_gecmisi: kurum adı değişince eski slug buraya yazılır; eski adres 301 ile yeni adrese gider (kalıcı).
 *  - Slug'lar KurumRehberi::slugEsitle ile doldurulur (aynı işlev rehber önbelleği yenilenirken de çalışır: yönetimden eklenen ya da
 *    adı değişen kurum kendiliğinden eşitlenir). Site araması dizini yenilenir (kurum belgesi adresi yeni sayfa).
 * İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Kurum sayfası slug sütunu ve eski slug geçmişi',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        try {
            $db->value('SELECT slug FROM kurumlar LIMIT 1');
        } catch (\Throwable) {
            $db->pdo()->exec('ALTER TABLE kurumlar ADD COLUMN slug VARCHAR(120) NULL');
            $db->pdo()->exec('CREATE UNIQUE INDEX uq_kurumlar_slug ON kurumlar (slug)');
        }
        try {
            $db->value('SELECT slug FROM kurum_slug_gecmisi LIMIT 1');
        } catch (\Throwable) {
            $db->pdo()->exec($sqlite
                ? 'CREATE TABLE kurum_slug_gecmisi (slug VARCHAR(120) NOT NULL PRIMARY KEY, kurum_id INTEGER NOT NULL, created_at DATETIME NULL)'
                : 'CREATE TABLE kurum_slug_gecmisi (slug VARCHAR(120) NOT NULL, kurum_id INT UNSIGNED NOT NULL, created_at DATETIME NULL, PRIMARY KEY (slug),'
                    . ' KEY idx_kurum_slug_gecmisi_kurum (kurum_id)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_turkish_ci');
        }
        KurumRehberi::slugEsitle($db);
        Cache::forget('kurum_rehberi');
        if (class_exists(\App\Core\Search::class)) {
            \App\Core\Search::flush();
        }
    },
];
