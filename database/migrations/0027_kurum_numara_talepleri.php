<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Migrator;

/*
 * Kurum numarası ekleme talepleri (/kurum-numaralari → "Numara ekleme talebi"; Yönetim → Numara talepleri).
 * Ziyaretçi talebi doğrudan yayına girmez; yönetici onayıyla kurum_numaralari'na işlenir (App\Core\KurumTalep).
 * tur: yeni_numara | dahili | duzeltme; durum: bekliyor | onaylandi | reddedildi. Ad-soyad istenmez, açık IP saklanmaz
 * (ip_hash = HMAC-SHA256(ip, app_key); yalnız hız sınırı için). Onaylanan numaralar kaynak_turu = 'ziyaretci' etiketlidir.
 * SQLite ve MySQL uyumlu; tablo varsa dokunmaz.
 */
return [
    'description' => 'Kurum numarası ekleme talepleri tablosu (kurum_numara_talepleri)',
    'up' => static function (Database $db): void {
        $auto = $db->driver() === 'sqlite' ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
        $int = $db->driver() === 'sqlite' ? 'INTEGER' : 'INT UNSIGNED';
        $db->pdo()->exec("CREATE TABLE IF NOT EXISTS kurum_numara_talepleri (id {$auto},
            tur VARCHAR(12) NOT NULL DEFAULT 'yeni_numara', kurum_id {$int} NULL, numara_id {$int} NULL,
            kurum_adi VARCHAR(200) NOT NULL DEFAULT '', kurum_turu VARCHAR(20) NOT NULL DEFAULT 'diger',
            il VARCHAR(60) NOT NULL DEFAULT '', ilce VARCHAR(60) NOT NULL DEFAULT '', birim VARCHAR(160) NOT NULL DEFAULT '',
            telefon VARCHAR(40) NOT NULL DEFAULT '', dahili VARCHAR(80) NOT NULL DEFAULT '', aciklama VARCHAR(300) NOT NULL DEFAULT '',
            kaynak VARCHAR(300) NOT NULL DEFAULT '', eposta VARCHAR(190) NOT NULL DEFAULT '', ip_hash VARCHAR(64) NOT NULL DEFAULT '',
            durum VARCHAR(12) NOT NULL DEFAULT 'bekliyor', yonetici_notu VARCHAR(500) NOT NULL DEFAULT '',
            islem_yapan VARCHAR(100) NOT NULL DEFAULT '', islem_tarihi DATETIME NULL, created_at DATETIME NOT NULL)" . Migrator::tableOptions($db));
        foreach (['CREATE INDEX idx_knt_durum ON kurum_numara_talepleri (durum, created_at)',
            'CREATE INDEX idx_knt_ip ON kurum_numara_talepleri (ip_hash, created_at)'] as $sql) {
            try {
                $db->pdo()->exec($sql);
            } catch (\Throwable) {
                // indeks zaten var
            }
        }
    },
];
