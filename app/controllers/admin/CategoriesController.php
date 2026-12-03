<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;
use App\Core\Tools;

final class CategoriesController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('icerik');
        $rows = Database::instance()->fetchAll(
            'SELECT c.*, (SELECT COUNT(*) FROM tools t WHERE t.category_id = c.id) AS tool_count FROM tool_categories c ORDER BY c.sort_order, c.name'
        );
        // Arama ve süzgeç (GET; App\Core\AdminListe): ad/adres/açıklama, durum
        $f = ['q' => AdminListe::q($req), 'durum' => AdminListe::secim($req, 'durum', ['aktif', 'pasif'])];
        $hepsi = count($rows);
        $rows = AdminListe::suz(array_filter($rows, static fn ($c) => $f['durum'] === '' || (int) $c['is_active'] === ($f['durum'] === 'aktif' ? 1 : 0)),
            $f['q'], static fn ($c) => [(string) $c['name'], (string) $c['slug'], (string) $c['short_desc']]);
        $s = AdminListe::sayfala($rows, $req, 50);
        $this->view('admin/categories/index', ['categories' => $s['rows'], 'f' => $f + ['sayfa' => $s['sayfa']], 'liste' => $s + ['hepsi' => $hepsi]]);
    }

    public function edit(Request $req, ?string $id = null): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $cat = $id !== null ? $db->fetch('SELECT * FROM tool_categories WHERE id = ?', [(int) $id]) : null;
        $error = null;
        if ($req->isPost()) {
            if ($cat && $req->str('_action') === 'delete') {
                $count = (int) $db->value('SELECT COUNT(*) FROM tools WHERE category_id = ?', [$cat['id']]);
                if ($count > 0) {
                    $this->flash('error', 'Bu kategoride araç var; önce araçları başka kategoriye taşıyın.');
                    $this->redirect(admin_path('kategoriler/' . $cat['id']));
                }
                $db->delete('tool_categories', 'id = ?', [$cat['id']]);
                Tools::flush();
                Audit::log('kategori_sil', $cat['name']);
                $this->flash('success', 'Kategori silindi.');
                $this->redirect(admin_path('kategoriler'));
            }
            try {
                $data = [
                    'slug' => self::slugOrFail($req->str('slug') ?: $req->str('name')),
                    'name' => mb_substr($req->str('name'), 0, 160),
                    'short_desc' => mb_substr($req->str('short_desc'), 0, 300),
                    'content' => (string) $req->input('content', ''),
                    'icon' => preg_replace('/[^a-z0-9\-]/', '', $req->str('icon', 'calc')) ?: 'calc',
                    'sort_order' => $req->int('sort_order'),
                    'is_active' => self::bool($req->input('is_active')),
                    'updated_at' => Database::now(),
                ];
                if ($data['name'] === '') {
                    throw new \InvalidArgumentException('Kategori adı zorunludur.');
                }
                if ($db->value('SELECT id FROM tool_categories WHERE slug = ? AND id <> ?', [$data['slug'], (int) ($cat['id'] ?? 0)])) {
                    throw new \InvalidArgumentException('Bu slug kullanılıyor.');
                }
                if ($cat) {
                    $db->update('tool_categories', $data, 'id = :id', ['id' => $cat['id']]);
                    $cid = (int) $cat['id'];
                } else {
                    $cid = $db->insert('tool_categories', $data);
                }
                Tools::flush();
                Audit::log('kategori_kaydet', $data['name']);
                $this->flash('success', 'Kategori kaydedildi.');
                $this->redirect(admin_path('kategoriler/' . $cid));
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
                $cat = array_merge($cat ?? [], $req->all());
            }
        }
        $this->view('admin/categories/edit', ['category' => $cat, 'error' => $error]);
    }
}
