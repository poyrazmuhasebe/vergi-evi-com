<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Dış denetim Departman 2 (SEO) düzeltmeleri — veri kısmı (docs/denetim/dis-denetim/D2.md). İdempotent.
 *  - S2b pages (oranlar: kira-artis-orani, tufe-endeksi-tablosu): elle yazılmış bayat "Son kontrol: …" cümlesi kaldırıldı; yerine
 *    tablodaki son veri ayı yer tutucuyla ({{kira:veri-ay}} / {{tufe:son-ay}}) basılır (Yİ-ÜFE sayfasındaki kalıp). TÜFE'de Ekim 2026
 *    karşılaştırmasının tarihi kapsamıyla birlikte kalır. Sayfanın "Son güncelleme" tarihi artık veri tarihini de içerir
 *    (PageController::modified, RateWidgets::dataDate). Yalnız mevcut metin bir önceki varsayılanla (sha256; 0064 kalıbı) birebir
 *    aynıysa database/content/oranlar.php'deki yeni metin yazılır; panelden düzenlenmiş metne dokunulmaz, audit_log'a not düşülür.
 *  - S3 seo_meta (page:tcmb-doviz-kurlari): oran içermeyen açıklama (database/content/seo.php). Kayıt yoksa eklenir (başlık boş →
 *    sayfa başlığı); kayıt var ve açıklaması boşsa yalnız açıklama yazılır; panelden açıklama girilmişse dokunulmaz.
 *  - S4 seo_meta (kurum:<slug>): resmî adı + " Telefon Numaraları" 60 karakteri aşan dört kuruma kısa başlık
 *    (database/content/seo.php'deki kurum: kayıtları). Kayıt yoksa eklenir (açıklama boş → KurumController üretir); kayıt var ve
 *    başlığı boşsa yalnız başlık yazılır; panelden başlık girilmişse dokunulmaz.
 */
return [
    'description' => 'Dış denetim SEO: kira/TÜFE sabit "Son kontrol" yerine veri ayı; döviz kurları açıklaması; uzun kurum başlıklarına kısa başlık',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $notlar = [];
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $sha = static fn (?string $s): string => hash('sha256', $norm($s));

        // 1) Oran sayfaları: slug => bir önceki varsayılan içeriğin sha256 özeti (0064/0054 sonrası metin)
        $sayfalar = [
            'kira-artis-orani' => '62e17b6324bb9362f9587e7a5416244b4208d8a505d0fc4ebbc1004a60fbf057',
            'tufe-endeksi-tablosu' => '3e4cbbca26fecab5b01da2a04a01ae2db7977df7bd74408f5b6cb361f8728219',
        ];
        $oranlar = require dirname(__DIR__) . '/content/oranlar.php';
        foreach ($sayfalar as $slug => $onceki) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ? AND section = ?', [$slug, 'oranlar']);
            if (!$row || !isset($oranlar[$slug])) {
                continue;
            }
            $yeni = (string) $oranlar[$slug][1];
            $cur = $sha($row['content']);
            if ($cur === $sha($yeni)) {
                continue;
            }
            if ($cur === $onceki) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'slug = :s AND section = :sec', ['s' => $slug, 'sec' => 'oranlar']);
            } else {
                $notlar[] = "/oranlar/{$slug} içeriği panelden değiştirilmiş; sondaki sabit \"Son kontrol\" cümlesini elle kaldırın ya da veri ayı yer tutucusuyla değiştirin (database/content/oranlar.php)";
            }
        }

        $seo = require dirname(__DIR__) . '/content/seo.php';

        // 2) Döviz kurları sayfası açıklaması (oransız)
        $key = 'page:tcmb-doviz-kurlari';
        if (isset($seo[$key])) {
            $desc = (string) $seo[$key][1];
            $row = $db->fetch('SELECT id, description FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => '', 'description' => $desc, 'updated_at' => $now]);
            } elseif (trim((string) $row['description']) === '') {
                $db->update('seo_meta', ['description' => $desc, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            }
        }

        // 3) Kurum sayfası kısa başlıkları (seo.php kurum: kayıtları)
        foreach ($seo as $key => [$title]) {
            if (!str_starts_with((string) $key, 'kurum:')) {
                continue;
            }
            $row = $db->fetch('SELECT id, title FROM seo_meta WHERE route_key = ?', [$key]);
            if (!$row) {
                $db->insert('seo_meta', ['route_key' => $key, 'title' => $title, 'description' => '', 'updated_at' => $now]);
            } elseif (trim((string) $row['title']) === '') {
                $db->update('seo_meta', ['title' => $title, 'updated_at' => $now], 'id = :id', ['id' => $row['id']]);
            } elseif ((string) $row['title'] !== $title) {
                $notlar[] = "{$key} başlığı panelden girilmiş; dokunulmadı (önerilen kısa başlık: {$title})";
            }
        }

        foreach ($notlar as $n) {
            $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => mb_substr('0091: ' . $n, 0, 500), 'ip' => '', 'created_at' => $now]);
            if (PHP_SAPI === 'cli') {
                fwrite(STDERR, "0091 not: {$n}\n");
            }
        }
        Cache::clear();
    },
];
