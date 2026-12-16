<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Seo;

/*
 * Ana sayfa meta açıklaması "100'ü aşkın … hesaplama aracı" yerine sayı içermeyen ifade (Seo::HOME_DESCRIPTION,
 * database/content/seo.php 'home'). Yuvarlak sayı Hakkımızda, llms.txt ve alt bilgideki gerçek araç sayısıyla çelişiyordu; açıklama
 * panelden düzenlenen düz metin olduğu için sayı orada kendiliğinden güncellenemez. İdempotent; SQLite ve MySQL uyumlu.
 *  - settings home_description (değer ve "varsayılana dön" değeri) ve seo_meta 'home' açıklaması YALNIZ önceki varsayılanla birebir
 *    aynıysa güncellenir; panelden değiştirilmiş ama hâlâ "100'ü aşkın" içeren değere dokunulmaz, audit_log'a not düşülür.
 */
return [
    'description' => "Ana sayfa açıklaması: \"100'ü aşkın\" yerine sayı içermeyen ifade (yalnız eski varsayılan değerler)",
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $eski = "Site Adı (alanadi.com): 100'ü aşkın ücretsiz vergi, muhasebe ve bordro hesaplama aracı, e-Arşiv yardımcısı ve beyanname takvimi. Resmî kurum değildir.";
        $seo = require dirname(__DIR__) . '/content/seo.php';
        $yeniAyar = Seo::HOME_DESCRIPTION;
        $yeniSeo = (string) ($seo['home'][1] ?? Seo::HOME_DESCRIPTION);
        $norm = static fn (?string $s): string => trim(str_replace("\r\n", "\n", (string) $s));
        $yuvarlak = static fn (?string $s): bool => (bool) preg_match("/100\\s*['’‘]?\\s*ü aşkın/u", (string) $s);

        $ayar = $db->fetch("SELECT svalue, default_value FROM settings WHERE skey = 'home_description'");
        if ($ayar) {
            if ($norm($ayar['svalue']) === $eski) {
                $db->query("UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = 'home_description'", [$yeniAyar, $now]);
            } elseif ($yuvarlak($ayar['svalue'])) {
                $notlar[] = "Ayarlar → home_description panelden değiştirilmiş ve hâlâ \"100'ü aşkın\" içeriyor; sayı içermeyen ifadeyle elle düzeltin (Seo::HOME_DESCRIPTION)";
            }
            if ($norm($ayar['default_value'] ?? '') === $eski) {
                $db->query("UPDATE settings SET default_value = ? WHERE skey = 'home_description'", [$yeniAyar]);
            }
        }

        $row = $db->fetch("SELECT id, description FROM seo_meta WHERE route_key = 'home'");
        if ($row) {
            if ($norm($row['description']) === $eski) {
                $db->update('seo_meta', ['description' => $yeniSeo, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } elseif ($yuvarlak($row['description'])) {
                $notlar[] = "SEO → ana sayfa (home) açıklaması panelden değiştirilmiş ve hâlâ \"100'ü aşkın\" içeriyor; sayı içermeyen ifadeyle elle düzeltin (database/content/seo.php)";
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0124: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0124 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
