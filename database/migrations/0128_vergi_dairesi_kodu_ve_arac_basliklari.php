<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\CodeSync;
use App\Core\Database;

/*
 * Arama sorgusunun diliyle örtüşen araç başlık ve açıklamaları, vergi dairesi kodu sayfasının giriş metni ve SSS'si. İdempotent.
 *  1) seo_meta: vergi dairesi kodları ("nedir, nerede yazar"), SMMM tarifesi ("defter tutma ücreti"), harcırah ("memur harcırahı"),
 *     şirket kuruluş masrafı ("ticaret sicil harcı"), emekli ikramiyesi (açıklama), SGK taban/tavan (başlık sırası), gün hesaplama
 *     ("tarihe gün ekle"). Yeni metin database/content/seo.php'den okunur.
 *  2) tools: vergi dairesi kodlarının giriş metni (kodun daireye ait olduğunu ve daire adının nerede yazdığını söyleyen iki cümle;
 *     eski metindeki "ile göre" yazım hatası da gider) ve dört yeni SSS; SMMM tarifesinde "Kocaeli hangi il grubunda?" SSS'si.
 *     Yeni değer aracın meta.php'sinden okunur.
 * Alan yalnız önceki varsayılanı (sha256 özeti) ya da kodla son eşitlenen değeri (code_sync) taşıyorsa değişir; panelden yazılmış
 * metne dokunulmaz, audit_log'a not düşülür. Giriş metinleri hiç eşitlenmemiş kurulumda boş giriş metni boş kalır. seo_meta
 * satırı hiç yoksa seo.php'deki başlık ve açıklamayla eklenir.
 * content_updated_at ilerlemez: hesap ve mevzuat içeriği değişmedi.
 */
return [
    'description' => 'Vergi dairesi kodu giriş metni ve SSS, SMMM il grubu SSS, altı aracın başlık ve açıklaması',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // 1) route_key => [eski başlığın özeti | null (değişmiyor), eski açıklamanın özeti | null]
        $seoEski = [
            'tool:vergi-dairesi-kodlari' => ['67b8f9b35c704d0afa9599453ce4bed0aa856745dd0284cb18239e8598c293c9', '951baff47b02949a726c3592724eb9ae08da3435928efb2d5fc717256c6dc09c'],
            'tool:smmm-ucret-tarifesi-hesaplama' => ['d5ef57ed0dbad35d7c185c2adf2c07740100f790c727c1b5dc21c43fb852e9d3', '4a0caebdd04a6f36aca735f21d9880b51bfb8fe8ef5ce74fa278c59af9820776'],
            'tool:harcirah-hesaplama' => ['ef47065463e024bd65471453aa4de91c26bbda75e76842bf08e99422618632fa', null],
            'tool:sirket-kurulus-masrafi-hesaplama' => ['36f4972253ae8797aaff953baf463d4c4b45c99463e3e3e08e69b94a574914af', null],
            'tool:emekli-ikramiyesi-hesaplama' => [null, '7445f6721db1f17220b7e8074c30a463c5977b9e2d101bcd9e027f7e53229092'],
            'page:sgk-taban-tavan' => ['262eb96c012abde09a334bed23f784ec5d83cf7d5f6d269833bc38203e3d1492', null],
            'tool:gun-hesaplama' => ['6cf369211bc853b4fca337f4696f22618db545925d8e3e48b9c4eedea26e368c', '7dfba3b1ed6fa403f9e26b5aa4e385f326dc8af1aee3449f6110916eb4b0f0dd'],
        ];
        $seo = require dirname(__DIR__) . '/content/seo.php';
        foreach ($seoEski as $key => [$eskiT, $eskiD]) {
            if (!isset($seo[$key])) {
                continue;
            }
            [$yeniT, $yeniD] = $seo[$key];
            try {
                $row = $db->fetch('SELECT id, title, description FROM seo_meta WHERE route_key = ?', [$key]);
            } catch (\Throwable) {
                return;
            }
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $yeniT, 'description' => $yeniD, 'updated_at' => $now]);
                continue;
            }
            $guncel = [];
            foreach (['title' => [$eskiT, $yeniT], 'description' => [$eskiD, $yeniD]] as $alan => [$eski, $yeni]) {
                $mevcut = (string) $row[$alan];
                if ($eski === null || $norm($mevcut) === $norm($yeni)) {
                    continue;
                }
                if ($sha($mevcut) === $eski) {
                    $guncel[$alan] = $yeni;
                } else {
                    $notlar[] = "seo_meta {$key} {$alan} panelden değiştirilmiş; önerilen metin database/content/seo.php'de";
                }
            }
            if ($guncel) {
                $db->update('seo_meta', $guncel + ['updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        // 2) slug => [modül, [alan => önceki varsayılanın özeti]]
        $araclar = [
            'vergi-dairesi-kodlari' => ['vergidairesi', [
                'intro' => 'b126c753e0275ba45e761fbaf73d6be24ec0a4294488a5d5437c5658d6128e34',
                'faq_json' => '63182411216bbc39c3d90b470b2f22ec4a7b645c415c823f7d4d56ca5f651a27',
            ]],
            'smmm-ucret-tarifesi-hesaplama' => ['smmmucret', [
                'faq_json' => '56bbb6a0737423b6d8da3ed37d94e8ddbc0e379269b40bebe84b79ff48c21e28',
            ]],
        ];
        // Yeni kurulumda (database.sql) tüm giriş metinleri boştur ve "Kod ile eşitle" doldurur; orada boş giriş metni not gerektirmez
        $girisEslenmis = (int) $db->value("SELECT COUNT(*) FROM tools WHERE intro IS NOT NULL AND intro <> ''") > 0;
        foreach ($araclar as $slug => [$modul, $alanlar]) {
            $f = ROOT_PATH . '/app/tools/' . $modul . '/meta.php';
            $row = $db->fetch('SELECT * FROM tools WHERE slug = ?', [$slug]);
            if (!$row || !is_file($f)) {
                continue;
            }
            $kod = CodeSync::codeValues(((array) require $f) + ['module' => $modul]);
            $degisen = [];
            foreach ($alanlar as $alan => $eski) {
                $yeni = (string) ($kod[$alan] ?? '');
                $mevcut = (string) ($row[$alan] ?? '');
                if ($yeni === '' || $norm($mevcut) === $norm($yeni)) {
                    continue;
                }
                if ($alan === 'intro' && trim($mevcut) === '' && !$girisEslenmis) {
                    continue;
                }
                $eslenen = $db->value('SELECT hash FROM code_sync WHERE tool_slug = ? AND field = ?', [$slug, $alan]);
                if ($sha($mevcut) === $eski || (is_string($eslenen) && $eslenen === $sha($mevcut))) {
                    $degisen[$alan] = $yeni;
                } else {
                    $notlar[] = "{$slug} {$alan} alanı panelden değiştirilmiş; önerilen metin aracın meta.php dosyasında (Kod ile eşitle ile karşılaştırın)";
                }
            }
            if (!$degisen) {
                continue;
            }
            $guncel = $degisen + ['updated_at' => $now];
            if (trim((string) ($row['content_updated_at'] ?? '')) === '' && !empty($row['updated_at'])) {
                // İçerik tarihi boşsa sayfa tarihi updated_at'ten okunur; o tarih korunsun (SSS eklemek "Son güncelleme"yi ilerletmez)
                $guncel['content_updated_at'] = $row['updated_at'];
            }
            $db->update('tools', $guncel, 'id = :id', ['id' => $row['id']]);
            foreach ($degisen as $alan => $deger) {
                $db->delete('code_sync', 'tool_slug = ? AND field = ?', [$slug, $alan]);
                $db->insert('code_sync', ['tool_slug' => $slug, 'field' => $alan, 'hash' => $sha($deger), 'synced_at' => $now]);
            }
        }

        foreach ($notlar as $not) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0128: ' . $not, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0128 not: {$not}\n");
            }
        }
        Cache::clear();
    },
];
