<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Database;
use App\Core\Menu;
use App\Core\Request;

final class PagesController extends AdminController
{
    private const RESERVED = ['araclar', 'kategori', 'sitemap-xml', 'robots-txt', 'arama', 'assets', 'uploads', 'yonetim', 'oranlar', 'rehber', 'kurum-numaralari', 'hata-bildir'];

    public function index(Request $req): void
    {
        $this->requirePermission('icerik');
        $pages = Database::instance()->fetchAll('SELECT * FROM pages ORDER BY sort_order, title');
        // Arama ve süzgeçler (GET; App\Core\AdminListe): başlık/adres, bölüm, durum
        $f = [
            'q' => AdminListe::q($req),
            'bolum' => AdminListe::secim($req, 'bolum', array_merge(['genel'], array_keys(\App\Controllers\PageController::SECTIONS))),
            'durum' => AdminListe::secim($req, 'durum', ['yayinda', 'taslak']),
            'kategori' => AdminListe::secim($req, 'kategori', array_map('strval', array_column(self::categories(), 'id'))),
        ];
        $hepsi = count($pages);
        $pages = AdminListe::suz(array_filter($pages, static fn ($p) => ($f['bolum'] === '' || (string) $p['section'] === ($f['bolum'] === 'genel' ? '' : $f['bolum']))
            && ($f['durum'] === '' || (int) $p['is_active'] === ($f['durum'] === 'yayinda' ? 1 : 0))
            && ($f['kategori'] === '' || (string) ($p['category_id'] ?? '') === $f['kategori'])),
            $f['q'], static fn ($p) => [(string) $p['title'], (string) $p['slug']]);
        $s = AdminListe::sayfala($pages, $req, 50);
        $this->view('admin/pages/index', ['pages' => $s['rows'], 'f' => $f + ['sayfa' => $s['sayfa']], 'liste' => $s + ['hepsi' => $hepsi],
            'sections' => \App\Controllers\PageController::SECTIONS, 'categories' => array_column(self::categories(), null, 'id')]);
    }

    public function edit(Request $req, ?string $id = null): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $page = $id !== null ? $db->fetch('SELECT * FROM pages WHERE id = ?', [(int) $id]) : null;
        $error = null;
        if ($req->isPost()) {
            if ($page && $req->str('_action') === 'delete') {
                $db->delete('pages', 'id = ?', [$page['id']]);
                Menu::forgetSections();
                \App\Core\Search::flush(); // site araması dizini (sayfa içeriği dizinlidir)
                Audit::log('sayfa_sil', $page['title']);
                $this->flash('success', 'Sayfa silindi.');
                $this->redirect(admin_path('sayfalar'));
            }
            try {
                $data = [
                    'slug' => self::slugOrFail($req->str('slug') ?: $req->str('title')),
                    'title' => mb_substr($req->str('title'), 0, 200),
                    'section' => array_key_exists($req->str('section'), \App\Controllers\PageController::SECTIONS) ? $req->str('section') : '',
                    'content' => (string) $req->input('content', ''),
                    'is_active' => self::bool($req->input('is_active')),
                    'show_in_footer' => self::bool($req->input('show_in_footer')),
                    'sort_order' => $req->int('sort_order'),
                    'category_id' => $req->int('category_id') ?: null,
                    'show_in_menu' => self::bool($req->input('show_in_menu')),
                    // /oranlar kart değeri (CardValue biçimi; boş = özet) ve dizinde öne çıkan büyük kart
                    'card_value' => mb_substr(trim((string) preg_replace('/\s+/u', ' ', $req->str('card_value'))), 0, \App\Core\CardValue::MAX) ?: null,
                    'is_featured' => self::bool($req->input('is_featured')),
                    'updated_at' => Database::now(),
                ];
                if ($data['title'] === '') {
                    throw new \InvalidArgumentException('Başlık zorunludur.');
                }
                // Kategori yalnız sayfanın bölümüne ait olabilir (boş = kategorisiz; menüde "Diğer").
                if ($data['category_id'] !== null
                    && !$db->value('SELECT id FROM page_categories WHERE id = ? AND section = ?', [$data['category_id'], $data['section']])) {
                    throw new \InvalidArgumentException('Seçilen kategori bu bölüme ait değil.');
                }
                if (in_array($data['slug'], self::RESERVED, true)
                    || $db->value('SELECT id FROM pages WHERE slug = ? AND id <> ?', [$data['slug'], (int) ($page['id'] ?? 0)])
                    || $db->value('SELECT id FROM tools WHERE slug = ?', [$data['slug']])) {
                    throw new \InvalidArgumentException('Bu slug kullanılamaz veya kullanımda.');
                }
                if ($page) {
                    $db->update('pages', $data, 'id = :id', ['id' => $page['id']]);
                    $pid = (int) $page['id'];
                } else {
                    $pid = $db->insert('pages', $data + ['published_at' => Database::now()]); // Article datePublished
                }
                Menu::forgetSections();
                \App\Core\Search::flush(); // site araması dizini (sayfa içeriği dizinlidir)
                $catName = $data['category_id'] !== null ? (string) $db->value('SELECT name FROM page_categories WHERE id = ?', [$data['category_id']]) : '';
                Audit::log('sayfa_kaydet', $data['title'] . ($data['section'] !== '' ? ' (kategori: ' . ($catName !== '' ? $catName : 'yok') . ')' : ''));
                $this->flash('success', 'Sayfa kaydedildi.');
                $this->redirect(admin_path('sayfalar/' . $pid));
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
                $page = array_merge($page ?? [], $req->all());
            }
        }
        $this->view('admin/pages/edit', ['page' => $page, 'error' => $error, 'categories' => self::categories()]);
    }

    /**
     * GET /yonetim/sayfalar/kart-onizleme?v=…: kart değeri metninin bugünkü çözümü (sayfa düzenlemedeki canlı önizleme; admin.js).
     * Yan etkisiz; çözülemeyen yer tutucu ya da tablo yer tutucusu → ok:false (dizinde özet gösterilir).
     */
    public function cardPreview(Request $req): void
    {
        $this->requirePermission('icerik');
        $v = $req->query('v', '');
        $v = mb_substr(trim(is_string($v) ? $v : ''), 0, \App\Core\CardValue::MAX);
        $c = \App\Core\CardValue::resolve($v);
        $this->json($c === null ? ['ok' => false, 'empty' => $v === ''] : ['ok' => true] + $c);
    }

    /** Tüm bölüm kategorileri (section, sort_order) — düzenleme formunda bölüm başına optgroup. */
    private static function categories(): array
    {
        return Database::instance()->fetchAll('SELECT id, section, slug, name FROM page_categories ORDER BY section, sort_order, name, id');
    }
}
