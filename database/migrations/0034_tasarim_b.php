<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Theme;

/*
 * Tasarım yönü B ("Gece Mavisi ve Kum", 2026-12): yönetim panelindeki renk ve yazı tipi ayarları.
 *  - color_primary / color_primary_hover / color_primary_dark / color_accent: değer ESKİ varsayılana (2026-11 mavi paleti,
 *    App\Core\Theme::LEGACY_COLORS) birebir eşitse (büyük/küçük harf duyarsız) yeni B değerine geçirilir. Panelde başka bir
 *    değer girilmişse dokunulmaz (bilinçli özelleştirme korunur). Aksi hâlde eski mavi, yeni paletin üstüne satır içi
 *    ezme olarak basılırdı.
 *  - font_family: 'inter' seçeneğinin dosyası hiç yoktu (sessizce sistem yazı tipine düşüyordu); 'sistem' de eski varsayılandı.
 *    Her ikisi yeni varsayılan 'onest'e geçer; seçenek listesi 'onest,sistem' olur (sistem: cihazın yazı tipi, bilinçli seçim).
 *  - Ayar etiketleri dev/seed-data.php ile aynı metne çekilir.
 *  - media: koyu tema illüstrasyonları (*_koyu, App\Core\Theme::img) yalnız eksikse eklenir; earsiv-steps boyutu yalnız eski 720×180 ise 640×384.
 * İdempotent (0029/0031 deseni).
 */
return [
    'description' => 'Tasarım B: eski varsayılan renk ayarları yeni palete, yazı tipi ayarı onest, koyu tema görselleri (media *_koyu)',
    'up' => static function (Database $db): void {
        $now = Database::now();
        foreach (Theme::LEGACY_COLORS as $key => $old) {
            $new = Theme::COLORS[$key][0];
            $cur = $db->value('SELECT svalue FROM settings WHERE skey = ?', [$key]);
            if ($cur !== null && $cur !== false && strcasecmp(trim((string) $cur), $old) === 0) {
                $db->query('UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ?', [$new, $now, $key]);
            }
        }
        $labels = [
            'color_primary' => 'Ana renk (yalnız açık tema; varsayılan #1F3B61 gece mavisi)',
            'color_primary_hover' => 'Ana renk — üzerine gelince (varsayılan #182F4E)',
            'color_primary_dark' => 'Koyu ana renk — alt bilgi zemini (varsayılan #14243A)',
            'color_accent' => 'Vurgu rengi — mercan (varsayılan #B0442A; metin olarak kullanıldığından açık zeminde ≥ 4,5:1 olmalı)',
        ];
        foreach ($labels as $key => $label) {
            $db->query('UPDATE settings SET label = ?, updated_at = ? WHERE skey = ?', [$label, $now, $key]);
        }
        $db->query("UPDATE settings SET svalue = ?, updated_at = ? WHERE skey = ? AND svalue IN ('sistem', 'inter', '')",
            ['onest', $now, 'font_family']);
        $db->query('UPDATE settings SET stype = ?, label = ?, updated_at = ? WHERE skey = ?',
            ['select:onest,sistem', 'Yazı tipi (onest: sitenin yazı tipi, assets/fonts/onest; sistem: cihazın kendi yazı tipi)', $now, 'font_family']);

        // Görseller: koyu tema varyantları (*_koyu; yalnız eksikse) ve 2×2'ye geçen e-Arşiv adım şemasının boyutu (yalnız eski 720×180 ise)
        $koyu = [
            ['hero-home_koyu', 'Ana sayfa illüstrasyonu (koyu tema)', 'illustrasyon', 'assets/img/illus/hero-home-dark.svg', 560, 420, 'Koyu temada ana sayfa üst bölüm', 11],
            ['illus-trust_koyu', 'Güven bölümü illüstrasyonu (koyu tema)', 'illustrasyon', 'assets/img/illus/trust-dark.svg', 480, 320, 'Koyu temada ana sayfa alt bölüm', 21],
            ['illus-coming_koyu', 'Hazırlanıyor görseli (koyu tema)', 'illustrasyon', 'assets/img/illus/coming-dark.svg', 260, 180, 'Koyu temada hazırlanıyor sayfası', 31],
            ['illus-404_koyu', 'Sayfa bulunamadı görseli (koyu tema)', 'illustrasyon', 'assets/img/illus/not-found-dark.svg', 280, 200, 'Koyu temada 404 sayfası', 41],
            ['earsiv-hero_koyu', 'e-Arşiv giriş illüstrasyonu (koyu tema)', 'arac', 'assets/img/illus/earsiv-login-dark.svg', 420, 320, 'Koyu temada e-Arşiv giriş ekranı', 11],
            ['earsiv-steps_koyu', 'e-Arşiv adımlar şeması (koyu tema)', 'arac', 'assets/img/illus/earsiv-steps-dark.svg', 640, 384, 'Koyu temada e-Arşiv rehber içeriği', 21],
        ];
        foreach ($koyu as [$key, $title, $group, $path, $w, $h, $note, $sort]) {
            if (!$db->value('SELECT 1 FROM media WHERE mkey = ?', [$key])) {
                $db->insert('media', ['mkey' => $key, 'title' => $title, 'mgroup' => $group, 'default_path' => $path, 'alt_text' => '',
                    'width' => $w, 'height' => $h, 'usage_note' => $note, 'sort_order' => $sort, 'updated_at' => $now]);
            }
        }
        $db->query('UPDATE media SET width = ?, height = ?, updated_at = ? WHERE mkey = ? AND width = ? AND height = ?',
            [640, 384, $now, 'earsiv-steps', 720, 180]);
        Cache::clear();
        if (class_exists(App\Core\Media::class)) {
            App\Core\Media::flush();
        }
    },
];
