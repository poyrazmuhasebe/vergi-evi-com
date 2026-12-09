<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Hava durumuna göre statik arka plan (App\Core\Hava; İstanbul, Open-Meteo, saatte bir tembel yenileme):
 *  - settings.stype 20 → 255 karakter (MySQL; SQLite uzunluk uygulamaz): önizleme seçeneklerinin listesi 20 karaktere sığmıyor.
 *  - arka_plan: yok | ana | tum. Varsayılan tum; servisin lisansı (CC BY 4.0) atıf istediği için Editoryal İlkeler'e
 *    "Dış veri kaynakları" bölümü eklenir (yalnız sayfanın o noktası panelde değişmemişse; değişmişse panel notu).
 *  - arka_plan_hava: otomatik ya da sabit bir hava (önizleme / zorlama); arka_plan_vakit: otomatik | gunduz | gece.
 *  - media: sekiz katman görseli (assets/img/arka-plan; maske olarak kullanılır, renk CSS'ten).
 * Yalnız eksikse eklenir (panelde değiştirilmiş değere dokunulmaz). İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'Hava durumuna göre arka plan: ayarlar, katman görselleri, settings.stype 255',
    'up' => static function (Database $db): void {
        if ($db->driver() !== 'sqlite') {
            $db->pdo()->exec("ALTER TABLE settings MODIFY stype VARCHAR(255) NOT NULL DEFAULT 'text'");
        }
        $now = Database::now();
        $ayarlar = [
            ['arka_plan', 'tum', 'select:yok,ana,tum', 10,
                'Hava durumuna göre arka plan (İstanbul, saatte bir güncellenir; yok: kapalı, ana: yalnız ana sayfa, tum: tüm sayfalar)'],
            ['arka_plan_hava', 'otomatik', 'select:otomatik,acik,parcali,kapali,sis,yagmur,kar,firtina,notr', 11,
                'Arka plan havası: otomatik (güncel hava) ya da önizleme için sabit bir hava; sabit seçim tüm ziyaretçilere görünür'],
            ['arka_plan_vakit', 'otomatik', 'select:otomatik,gunduz,gece', 12,
                'Arka plan vakti: otomatik (İstanbul gün doğumu/batımı) ya da önizleme için sabit gündüz/gece'],
        ];
        foreach ($ayarlar as [$key, $value, $type, $sort, $label]) {
            if (!$db->value('SELECT 1 FROM settings WHERE skey = ?', [$key])) {
                $db->insert('settings', ['skey' => $key, 'svalue' => $value, 'sgroup' => 'tasarim', 'label' => $label,
                    'stype' => $type, 'sort_order' => $sort, 'default_value' => $value, 'updated_at' => $now]);
            }
        }
        $not = ' Maske olarak kullanılır: yalnız şekil (saydam zemin üstünde dolu alan) önemli, renk temaya göre CSS\'ten gelir.';
        $gorseller = [
            ['gunes', 'Arka plan: güneş', 120, 120, 'Açık havada gündüz, sağ üstte.'],
            ['ay', 'Arka plan: ay', 120, 120, 'Açık ve parçalı havada gece, sağ üstte.'],
            ['yildiz', 'Arka plan: yıldızlar', 600, 200, 'Gece, üst bantta yatay tekrarlanır.'],
            ['bulut', 'Arka plan: bulut', 480, 160, 'Parçalı, kapalı, yağmur, kar ve fırtınada; üç boyda kullanılır.'],
            ['yagmur', 'Arka plan: yağmur', 48, 48, 'Yağmur ve fırtınada; döşeme olarak tekrarlanır.'],
            ['kar', 'Arka plan: kar', 80, 80, 'Karda; döşeme olarak tekrarlanır.'],
            ['sis', 'Arka plan: sis bantları', 600, 200, 'Siste; bandın genişliğine uzatılır.'],
            ['simsek', 'Arka plan: şimşek', 60, 120, 'Fırtınada, sağ üstte.'],
        ];
        foreach ($gorseller as $i => [$ad, $title, $w, $h, $note]) {
            if (!$db->value('SELECT 1 FROM media WHERE mkey = ?', ['arka-plan-' . $ad])) {
                $db->insert('media', ['mkey' => 'arka-plan-' . $ad, 'title' => $title, 'mgroup' => 'illustrasyon',
                    'default_path' => 'assets/img/arka-plan/' . $ad . '.svg', 'alt_text' => '', 'width' => $w, 'height' => $h,
                    'usage_note' => $note . $not, 'sort_order' => 50 + $i, 'updated_at' => $now]);
            }
        }
        // Open-Meteo atfı: "Sınırlar" bölümünün önüne eklenir; metnin kaynağı database/content/kurumsal-sayfalar.php.
        $icerik = (require dirname(__DIR__) . '/content/kurumsal-sayfalar.php')['editoryal-ilkeler'][1] ?? '';
        $baslik = '<h2>Dış veri kaynakları</h2>';
        $bas = strpos($icerik, $baslik);
        $son = $bas === false ? false : strpos($icerik, '<h2>Sınırlar</h2>', $bas);
        $sayfa = $db->fetch("SELECT id, content FROM pages WHERE slug = 'editoryal-ilkeler' AND section = ''");
        if ($sayfa && $bas !== false && $son !== false) {
            $bolum = substr($icerik, $bas, $son - $bas);
            $metin = str_replace("\r\n", "\n", (string) $sayfa['content']);
            $capa = "<h2>Sınırlar</h2>\n<p>İçerikler genel bilgilendirme amacıyla";
            if (!str_contains($metin, $baslik)) {
                if (substr_count($metin, $capa) === 1) {
                    $db->update('pages', ['content' => str_replace($capa, $bolum . $capa, $metin), 'updated_at' => $now], 'id = :id', ['id' => $sayfa['id']]);
                } else {
                    $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'ip' => '', 'created_at' => $now,
                        'detail' => '0104: /editoryal-ilkeler içeriği panelden değiştirilmiş; Open-Meteo atfını ("Dış veri kaynakları" bölümü) database/content/kurumsal-sayfalar.php\'deki metinle elle ekleyin']);
                    if (PHP_SAPI === 'cli') {
                        fwrite(STDERR, "0104 not: /editoryal-ilkeler elle güncellenmeli (Open-Meteo atfı)\n");
                    }
                }
            }
        }
        Cache::clear();
    },
];
