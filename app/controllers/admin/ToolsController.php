<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;
use App\Core\Seo;
use App\Core\Tools;

final class ToolsController extends AdminController
{
    public const DURUMLAR = ['live' => 'Hazır', 'beta' => 'Beta', 'planned' => 'Planlandı'];

    public function index(Request $req): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $tools = $db->fetchAll(
            'SELECT t.*, c.name AS category_name FROM tools t LEFT JOIN tool_categories c ON c.id = t.category_id ORDER BY c.sort_order, t.sort_order, t.name'
        );
        $categories = $db->fetchAll('SELECT id, name FROM tool_categories ORDER BY sort_order, name');
        // Arama ve süzgeçler (GET; App\Core\AdminListe): ad/slug/modül/menü etiketi, kategori, durum, yayın
        $f = [
            'q' => AdminListe::q($req),
            'kategori' => AdminListe::secim($req, 'kategori', array_merge(['yok'], array_map(static fn ($c) => (string) $c['id'], $categories))),
            'durum' => AdminListe::secim($req, 'durum', self::DURUMLAR),
            'yayin' => AdminListe::secim($req, 'yayin', ['aktif', 'pasif']),
        ];
        $hepsi = count($tools);
        $tools = AdminListe::suz(array_filter($tools, static fn ($t) =>
            ($f['kategori'] === '' || ($f['kategori'] === 'yok' ? empty($t['category_id']) : (string) $t['category_id'] === $f['kategori']))
            && ($f['durum'] === '' || $t['status'] === $f['durum'])
            && ($f['yayin'] === '' || (int) $t['is_active'] === ($f['yayin'] === 'aktif' ? 1 : 0))),
            $f['q'], static fn ($t) => [(string) $t['name'], (string) $t['slug'], (string) $t['module'], (string) $t['menu_label']]);
        $s = AdminListe::sayfala($tools, $req, 200);
        $this->view('admin/tools/index', [
            'tools' => $s['rows'],
            'modules' => array_keys(Tools::manifests()),
            'categories' => $categories,
            'f' => $f + ['sayfa' => $s['sayfa']],
            'liste' => $s + ['hepsi' => $hepsi],
        ]);
    }

    public function edit(Request $req, ?string $id = null): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $tool = $id !== null ? $db->fetch('SELECT * FROM tools WHERE id = ?', [(int) $id]) : null;
        if ($id !== null && !$tool) {
            $this->flash('error', 'Araç bulunamadı.');
            $this->redirect(admin_path('araclar'));
        }
        $error = null;

        if ($req->isPost()) {
            try {
                $faq = $this->parseFaq($req);
                $data = [
                    'category_id' => $req->int('category_id') ?: null,
                    'slug' => self::slugOrFail($req->str('slug') ?: $req->str('name')),
                    'module' => preg_replace('/[^a-z0-9_]/', '', strtolower($req->str('module'))) ?? '',
                    'name' => mb_substr($req->str('name'), 0, 160),
                    'menu_label' => mb_substr($req->str('menu_label'), 0, 80),
                    'short_desc' => mb_substr($req->str('short_desc'), 0, 300),
                    'intro' => $req->str('intro'),
                    'content' => (string) $req->input('content', ''),
                    'faq_json' => json_encode($faq, JSON_UNESCAPED_UNICODE),
                    'icon' => preg_replace('/[^a-z0-9\-]/', '', $req->str('icon', 'calc')) ?: 'calc',
                    'hero_media_key' => preg_replace('/[^a-z0-9\-_]/', '', $req->str('hero_media_key')) ?? '',
                    'status' => in_array($req->str('status'), ['live', 'beta', 'planned'], true) ? $req->str('status') : 'planned',
                    'is_active' => self::bool($req->input('is_active')),
                    'is_featured' => self::bool($req->input('is_featured')),
                    'sort_order' => $req->int('sort_order'),
                    'reviewed_by' => mb_substr($req->str('reviewed_by'), 0, 160),
                    'keywords' => self::keywords($req->str('keywords')),
                    'updated_at' => Database::now(),
                ];
                if ($data['name'] === '') {
                    throw new \InvalidArgumentException('Araç adı zorunludur.');
                }
                // Editör yalnızca içerik alanlarını değiştirebilir; adres, modül ve yayın durumu tam yetkilidedir.
                if ((\App\Core\Auth::user()['role'] ?? '') !== 'admin') {
                    if (!$tool) {
                        throw new \InvalidArgumentException('Yeni araç eklemek için tam yetkili yönetici olmalısınız.');
                    }
                    $data['slug'] = $tool['slug'];
                    $data['module'] = $tool['module'];
                    $data['is_active'] = (int) $tool['is_active'];
                }
                $dup =$db->value('SELECT id FROM tools WHERE slug = ? AND id <> ?', [$data['slug'], (int) ($tool['id'] ?? 0)]);
                $dupPage = $db->value('SELECT id FROM pages WHERE slug = ?', [$data['slug']]);
                if ($dup || $dupPage) {
                    throw new \InvalidArgumentException('Bu slug başka bir araç veya sayfa tarafından kullanılıyor.');
                }
                // İçerik tarihi (sitemap lastmod, JSON-LD dateModified) yalnız ad/açıklama/içerik/SSS değişince ilerler.
                if (!$tool || Seo::contentChanged($tool, $data)) {
                    $data['content_updated_at'] = Database::now();
                }
                if ($tool) {
                    $db->update('tools', $data, 'id = :id', ['id' => $tool['id']]);
                    $tid = (int) $tool['id'];
                    Audit::log('arac_guncelle', $data['name']);
                } else {
                    $data['created_at'] = Database::now();
                    $tid = $db->insert('tools', $data);
                    Audit::log('arac_ekle', $data['name']);
                }
                Tools::flush(); // arama dizini de temizlenir (Search::flush)
                $this->flash('success', 'Araç kaydedildi.');
                $this->redirect(admin_path('araclar/' . $tid));
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
                $tool = array_merge($tool ?? [], $req->all());
            }
        }

        $this->view('admin/tools/edit', [
            'tool' => $tool,
            'error' => $error,
            'categories' => $db->fetchAll('SELECT id, name FROM tool_categories ORDER BY sort_order, name'),
            'modules' => array_keys(Tools::manifests()),
            'media' => $db->fetchAll('SELECT mkey, title FROM media ORDER BY mgroup, title'),
        ]);
    }

    public function toggle(Request $req, string $id): void
    {
        $this->requireRole('admin');
        $db = Database::instance();
        $db->query('UPDATE tools SET is_active = 1 - is_active, updated_at = ? WHERE id = ?', [Database::now(), (int) $id]);
        Tools::flush();
        Audit::log('arac_durum', 'Araç #' . (int) $id);
        if ($req->isAjax()) {
            $this->json(['ok' => true, 'active' => (int) $db->value('SELECT is_active FROM tools WHERE id = ?', [(int) $id])]);
        }
        // JS kapalıyken süzgeçli listeye geri dön (yalnız sorgu dizgisi karakterleri)
        $geri = $req->str('geri');
        $this->redirect(admin_path('araclar') . ($geri !== '' && preg_match('/^[A-Za-z0-9%=&._~+\-]{1,400}$/', $geri) ? '?' . $geri : ''));
    }

    /** Sürükle-bırak sıralama: ids[]=3&ids[]=1... */
    public function sort(Request $req): void
    {
        $this->requirePermission('icerik');
        $ids = $req->json()['ids'] ?? ($_POST['ids'] ?? []);
        $db = Database::instance();
        foreach (array_values((array) $ids) as $i => $id) {
            $db->query('UPDATE tools SET sort_order = ? WHERE id = ?', [($i + 1) * 10, (int) $id]);
        }
        Tools::flush();
        $this->json(['ok' => true]);
    }

    /** Arama anahtar kelimeleri: virgülle ayrılmış, kırpılmış, tekrarsız, en fazla 500 karakter. */
    private static function keywords(string $raw): string
    {
        $out = [];
        foreach (preg_split('/[,;\r\n]+/u', $raw) ?: [] as $k) {
            $k = trim((string) preg_replace('/\s+/u', ' ', strip_tags($k)));
            if ($k !== '' && !in_array(mb_strtolower($k), array_map('mb_strtolower', $out), true)) {
                $out[] = mb_substr($k, 0, 80);
            }
        }
        $s = implode(', ', $out);
        while (mb_strlen($s) > 500 && $out) {
            array_pop($out);
            $s = implode(', ', $out);
        }
        return $s;
    }

    private function parseFaq(Request $req): array
    {
        $qs = (array) ($_POST['faq_q'] ?? []);
        $as = (array) ($_POST['faq_a'] ?? []);
        $out = [];
        foreach ($qs as $i => $q) {
            $q = trim((string) $q);
            $a = trim((string) ($as[$i] ?? ''));
            if ($q !== '' && $a !== '') {
                $out[] = ['q' => mb_substr($q, 0, 300), 'a' => $a];
            }
        }
        return $out;
    }
}
