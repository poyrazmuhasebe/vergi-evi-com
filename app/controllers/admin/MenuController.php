<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Menu;
use App\Core\Request;

/**
 * Üst ve alt menü yönetimi. item_type:
 *   link    — sabit bağlantı (kök öğenin alt öğeleri varsa açılır menü)
 *   tools   — araçlar mega menüsü; aktif kategori/araçlardan otomatik (alt menüde kategori listesi)
 *   section — url'deki bölümün (/oranlar, /rehber) sayfalarından otomatik açılır menü
 *   button  — üst menünün sağında vurgulu düğme
 */
final class MenuController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('icerik');
        $all = Database::instance()->fetchAll('SELECT * FROM menu_items ORDER BY location, parent_id, sort_order, id');
        // Arama ve süzgeçler (GET; App\Core\AdminListe): etiket/bağlantı, konum, tür, durum
        $f = [
            'q' => AdminListe::q($req),
            'konum' => AdminListe::secim($req, 'konum', ['header', 'footer']),
            'tur' => AdminListe::secim($req, 'tur', Menu::TYPES),
            'durum' => AdminListe::secim($req, 'durum', ['aktif', 'pasif']),
        ];
        $items = AdminListe::suz(array_filter($all, static fn ($i) => ($f['konum'] === '' || $i['location'] === $f['konum'])
            && ($f['tur'] === '' || $i['item_type'] === $f['tur'])
            && ($f['durum'] === '' || (int) $i['is_active'] === ($f['durum'] === 'aktif' ? 1 : 0))),
            $f['q'], static fn ($i) => [(string) $i['label'], (string) $i['url']]);
        $this->view('admin/menu/index', ['items' => $items, 'all' => $all, 'f' => $f]);
    }

    public function save(Request $req): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $id = $req->int('id');
        $url = $req->str('url');
        if ($url !== '' && !preg_match('#^(/|https?://|mailto:|tel:)#i', $url)) {
            $url = '/' . ltrim($url, '/');
        }
        $data = [
            'location' => in_array($req->str('location'), ['header', 'footer'], true) ? $req->str('location') : 'header',
            'parent_id' => $req->int('parent_id'),
            'label' => mb_substr($req->str('label'), 0, 120),
            'url' => mb_substr($url, 0, 300),
            'item_type' => array_key_exists($req->str('item_type'), Menu::TYPES) ? $req->str('item_type') : 'link',
            'new_tab' => self::bool($req->input('new_tab')),
            'sort_order' => $req->int('sort_order'),
            'is_active' => self::bool($req->input('is_active')),
        ];
        // Üst öğe yalnızca kök seviyedeki bir öğe olabilir (döngü ve derin iç içe geçme olmasın).
        if ($data['parent_id'] > 0 && (int) $db->value('SELECT parent_id FROM menu_items WHERE id = ?', [$data['parent_id']]) !== 0) {
            $data['parent_id'] = 0;
        }
        if ($data['label'] === '') {
            $this->flash('error', 'Menü etiketi zorunludur.');
            $this->redirect(admin_path('menu'));
        }
        if ($data['item_type'] === 'section' && Menu::sectionOf($data) === '') {
            $this->flash('error', '"Bölüm sayfaları" türü için bağlantı bir bölüm adresi olmalıdır: '
                . implode(', ', array_map(static fn ($s) => '/' . $s, array_keys(\App\Controllers\PageController::SECTIONS))) . '.');
            $this->redirect(admin_path('menu'));
        }
        if ($id > 0) {
            if ($data['parent_id'] === $id) {
                $data['parent_id'] = 0;
            }
            // Menü iki seviyelidir: alt öğesi olan bir öğe başka bir öğenin altına taşınamaz.
            if ($data['parent_id'] > 0 && (int) $db->value('SELECT COUNT(*) FROM menu_items WHERE parent_id = ?', [$id]) > 0) {
                $this->flash('error', 'Alt öğeleri olan bir menü öğesi başka bir öğenin altına taşınamaz.');
                $this->redirect(admin_path('menu'));
            }
            $db->update('menu_items', $data, 'id = :id', ['id' => $id]);
        } else {
            $db->insert('menu_items', $data);
        }
        Cache::forget('menu');
        Menu::forgetSections();
        Audit::log('menu_kaydet', $data['label']);
        $this->flash('success', 'Menü öğesi kaydedildi.');
        $this->redirect(admin_path('menu'));
    }

    public function delete(Request $req, string $id): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $db->delete('menu_items', 'id = ? OR parent_id = ?', [(int) $id, (int) $id]);
        Cache::forget('menu');
        Menu::forgetSections();
        Audit::log('menu_sil', 'Menü #' . (int) $id);
        $this->flash('success', 'Menü öğesi silindi.');
        $this->redirect(admin_path('menu'));
    }
}
