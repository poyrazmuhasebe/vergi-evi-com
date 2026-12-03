<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Menü yapısı (tek satır üst bilgi):
 *   Üst: Araçlar (tools) · Oranlar (section) · Beyanname Takvimi · Kaynaklar ▾ (Rehberler, Kurum Numaraları) · [e-Arşiv Fatura] (button)
 *   Alt: Araç kategorileri (tools) · Kaynaklar · Kurumsal · Yasal
 * Yalnızca hâlâ varsayılan hâlinde duran kayıtlar değiştirilir (konum + üst + etiket + adres + tür eşleşmesi);
 * yönetim panelinden elle değiştirilmiş öğelere dokunulmaz. Eksik yeni öğeler eklenir.
 */
return [
    'description' => 'Menü yapısı: Araçlar, Oranlar (bölüm), Kaynaklar açılır menüsü, e-Arşiv düğmesi; 4 sütunlu alt menü',
    'up' => static function (Database $db): void {
        /** Varsayılan hâlindeki üst menü kök öğesinin id'si (yoksa 0). */
        $find = static function (string $loc, string $label, string $url, string $type) use ($db): int {
            return (int) $db->value(
                'SELECT id FROM menu_items WHERE location = ? AND parent_id = 0 AND label = ? AND url = ? AND item_type = ? ORDER BY id LIMIT 1',
                [$loc, $label, $url, $type]
            );
        };
        $set = static function (int $id, array $data) use ($db): void {
            if ($id > 0) {
                $db->update('menu_items', $data, 'id = :id', ['id' => $id]);
            }
        };
        $add = static function (array $data) use ($db): int {
            return $db->insert('menu_items', $data + ['parent_id' => 0, 'item_type' => 'link', 'is_active' => 1, 'new_tab' => 0]);
        };

        // ---- Üst menü ----
        $set($find('header', 'Muhasebe Araçları', '/araclar', 'tools'), ['label' => 'Araçlar', 'sort_order' => 10]);
        $set($find('header', 'Oranlar', '/oranlar', 'link'), ['item_type' => 'section', 'sort_order' => 20]);
        $set($find('header', 'Beyanname Takvimi', '/beyanname-takvimi', 'link'), ['sort_order' => 30]);
        $set($find('header', 'e-Arşiv Fatura', '/araclar/e-arsiv-fatura', 'link'), ['item_type' => 'button', 'sort_order' => 90]);

        $rehber = $find('header', 'Rehberler', '/rehber', 'link');
        $kurum = $find('header', 'Kurum Numaraları', '/kurum-numaralari', 'link');
        if (($rehber || $kurum) && !$find('header', 'Kaynaklar', '/rehber', 'link')) {
            $kaynak = $add(['location' => 'header', 'label' => 'Kaynaklar', 'url' => '/rehber', 'sort_order' => 40]);
            $set($rehber, ['parent_id' => $kaynak, 'sort_order' => 10]);
            $set($kurum, ['parent_id' => $kaynak, 'sort_order' => 20]);
        }

        // Hakkımızda üst menüden kalkar (alt menüde Kurumsal altında durur); alt öğesi yoksa silinir.
        $hak = $find('header', 'Hakkımızda', '/hakkimizda', 'link');
        if ($hak && !(int) $db->value('SELECT COUNT(*) FROM menu_items WHERE parent_id = ?', [$hak])) {
            $db->delete('menu_items', 'id = ?', [$hak]);
        }

        // ---- Alt menü ----
        if (!$db->value("SELECT 1 FROM menu_items WHERE location = 'footer' AND parent_id = 0 AND item_type = 'tools'")) {
            $add(['location' => 'footer', 'label' => 'Araç kategorileri', 'url' => '/araclar', 'item_type' => 'tools', 'sort_order' => 2]);
        }
        if (!$db->value("SELECT 1 FROM menu_items WHERE location = 'footer' AND parent_id = 0 AND label = 'Kaynaklar'")) {
            $col = $add(['location' => 'footer', 'label' => 'Kaynaklar', 'url' => '', 'sort_order' => 5]);
            foreach ([['Oranlar', '/oranlar'], ['Beyanname Takvimi', '/beyanname-takvimi'], ['Rehberler', '/rehber'],
                ['Kurum Numaraları', '/kurum-numaralari'], ['e-Arşiv Fatura', '/araclar/e-arsiv-fatura']] as $n => [$label, $url]) {
                $add(['location' => 'footer', 'parent_id' => $col, 'label' => $label, 'url' => $url, 'sort_order' => ($n + 1) * 10]);
            }
        }
        Cache::clear();
    },
];
