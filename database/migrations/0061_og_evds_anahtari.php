<?php
declare(strict_types=1);

use App\Core\Database;
use App\Core\Settings;

/*
 * OG izleme bildirimleri ve EVDS anahtarı (iş OG, adaptör-b).
 * ŞEMA DEĞİŞİKLİĞİ YOK: izleme bildirimleri mevcut guncelleme_gecmis tablosuna durum 'izleme' (VARCHAR(20)) ve onay_durumu
 * 'incelenecek'|'incelendi' (VARCHAR(15)) değerleriyle yazılır; tekrar engeli mevcut ozet sütunuyla (sha256: bağlantı + konu) yapılır.
 * Yalnız gizli ayar satırı: evds_api_anahtari (TCMB EVDS API anahtarı; App\Core\Guncelleme\GizliAyar şifreli yazar; etiket boş →
 * Site Ayarları'nda görünmez). GizliAyar satır yoksa ilk kayıtta kendisi de oluşturur; bu migration kurulumlar arası tutarlılık içindir.
 * İdempotent; SQLite ve MySQL uyumlu. database/schema.sql + dev/seed-data.php'ye aynı satır eklendi.
 */
return [
    'description' => 'Otomatik güncelleme: EVDS API anahtarı gizli ayarı (izleme bildirimleri mevcut geçmiş tablosunu kullanır)',
    'up' => static function (Database $db): void {
        if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', ['evds_api_anahtari'])) {
            $db->insert('settings', ['skey' => 'evds_api_anahtari', 'svalue' => '', 'sgroup' => 'guncelleme', 'label' => '',
                'stype' => 'text', 'sort_order' => 1, 'updated_at' => Database::now()]);
        }
        Settings::flush();
    },
];
