<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Controllers\PageController;
use App\Core\Audit;
use App\Core\Database;
use App\Core\Menu;
use App\Core\Request;

/**
 * Yönetim → Sayfa kategorileri: bölüm (/oranlar, /rehber) sayfalarının menü/dizin grupları (page_categories).
 * İzin: icerik (Sayfalar ile aynı; Yetki::YOLLAR 'sayfa-kategorileri'). Bir bölümde hiç kategori yoksa menü düz listedir.
 * Silinen kategorinin sayfaları kategorisiz olur (menüde "Diğer"). Her kayıtta Menu::forgetSections.
 */
final class PageCategoriesController extends AdminController
{
    /** Sayfa iskeletinde kullanılan kimlikler (layouts/main.php, pages/section.php, partials): kategori çapası olamaz. */
    private const AYRILMIS = ['icerik', 'mnav', 'hdr-search', 'cerez-bandi', 'ga-config', 'numara-talebi', 'calc-params', 'main', 'top', 'arama'];

    public function index(Request $req): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $rows = $db->fetchAll('SELECT c.*, (SELECT COUNT(*) FROM pages p WHERE p.category_id = c.id) AS page_count
            FROM page_categories c ORDER BY c.section, c.sort_order, c.name, c.id');
        $bySec = array_fill_keys(array_keys(PageController::SECTIONS), []);
        foreach ($rows as $r) {
            $bySec[(string) $r['section']][] = $r;
        }
        $uncategorized = [];
        foreach (array_keys(PageController::SECTIONS) as $sec) {
            $uncategorized[$sec] = (int) $db->value('SELECT COUNT(*) FROM pages p WHERE p.section = ? AND (p.category_id IS NULL
                OR NOT EXISTS (SELECT 1 FROM page_categories c WHERE c.id = p.category_id AND c.section = p.section))', [$sec]);
        }
        $this->view('admin/page-categories/index', ['bySec' => $bySec, 'uncategorized' => $uncategorized, 'sections' => PageController::SECTIONS]);
    }

    public function save(Request $req): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $id = $req->int('id');
        $cat = $id > 0 ? $db->fetch('SELECT * FROM page_categories WHERE id = ?', [$id]) : null;
        if ($id > 0 && !$cat) {
            $this->flash('error', 'Kategori bulunamadı.');
            $this->redirect(admin_path('sayfa-kategorileri'));
        }
        // Var olan kategorinin bölümü değişmez (sayfa atamaları bölüme bağlıdır).
        $section = $cat ? (string) $cat['section'] : $req->str('section');
        try {
            if (!isset(PageController::SECTIONS[$section])) {
                throw new \InvalidArgumentException('Geçerli bir bölüm seçin.');
            }
            $name = trim(mb_substr($req->str('name'), 0, 160));
            if ($name === '') {
                throw new \InvalidArgumentException('Kategori adı zorunludur.');
            }
            $slug = self::slugOrFail($req->str('slug') ?: $name);
            if ($slug === Menu::OTHER_SLUG) {
                throw new \InvalidArgumentException('"' . Menu::OTHER_SLUG . '" adresi kategorisiz sayfaların "Diğer" sütunu için ayrılmıştır.');
            }
            // Kategori adresi /oranlar sayfasında çapa (id) olur: sayfa iskeletindeki kimliklerle çakışmasın
            if (in_array($slug, self::AYRILMIS, true) || str_starts_with($slug, 'kt-') || str_starts_with($slug, 'mnav')) {
                throw new \InvalidArgumentException('"' . $slug . '" adresi sayfada başka bir öğe tarafından kullanılıyor; başka bir adres seçin.');
            }
            if ($db->value('SELECT id FROM page_categories WHERE section = ? AND slug = ? AND id <> ?', [$section, $slug, $id])) {
                throw new \InvalidArgumentException('Bu bölümde aynı adresli bir kategori var.');
            }
        } catch (\InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage());
            $this->redirect(admin_path('sayfa-kategorileri'));
        }
        $data = ['name' => $name, 'slug' => $slug, 'sort_order' => $req->int('sort_order'), 'updated_at' => Database::now()];
        if ($cat) {
            $db->update('page_categories', $data, 'id = :id', ['id' => $id]);
            $log = ($cat['name'] !== $name ? $cat['name'] . ' → ' : '') . $name . ' (/' . $section . ', #' . $slug . ')';
        } else {
            $db->insert('page_categories', $data + ['section' => $section, 'created_at' => Database::now()]);
            $log = $name . ' (/' . $section . ', #' . $slug . ', yeni)';
        }
        Menu::forgetSections();
        Audit::log('sayfa_kategori_kaydet', $log);
        $this->flash('success', 'Kategori kaydedildi.');
        $this->redirect(admin_path('sayfa-kategorileri'));
    }

    public function delete(Request $req, string $id): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $cat = $db->fetch('SELECT * FROM page_categories WHERE id = ?', [(int) $id]);
        if ($cat) {
            $n = (int) $db->value('SELECT COUNT(*) FROM pages WHERE category_id = ?', [$cat['id']]);
            $db->query('UPDATE pages SET category_id = NULL WHERE category_id = ?', [$cat['id']]);
            $db->delete('page_categories', 'id = ?', [$cat['id']]);
            Menu::forgetSections();
            Audit::log('sayfa_kategori_sil', $cat['name'] . ' (/' . $cat['section'] . '; ' . $n . ' sayfa kategorisiz kaldı)');
            $this->flash('success', 'Kategori silindi' . ($n > 0 ? '; ' . $n . ' sayfa kategorisiz kaldı ("Diğer" sütununda görünür).' : '.'));
        }
        $this->redirect(admin_path('sayfa-kategorileri'));
    }
}
