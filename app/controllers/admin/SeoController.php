<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;
use App\Core\Settings;

/**
 * Her sayfa/araç/kategori için Title, Description, Canonical, Robots, OpenGraph ve
 * özel JSON-LD yönetimi; robots.txt ve indeksleme anahtarı.
 */
final class SeoController extends AdminController
{
    /** SEO listesi sayfa türü süzgeci: route_key öneki => etiket ('genel' = ana sayfa ve araç hub'ı) */
    public const SEO_TURLERI = ['genel' => 'Ana sayfa ve tüm araçlar', 'category' => 'Kategori', 'tool' => 'Araç', 'page' => 'Sayfa'];

    /** Sitedeki tüm SEO hedeflerini (route_key) listeler. */
    private function targets(): array
    {
        $db = Database::instance();
        $t = [
            ['key' => 'home', 'label' => 'Ana sayfa', 'path' => '/'],
            ['key' => 'hub', 'label' => 'Araçlar (tüm araçlar)', 'path' => '/araclar'],
        ];
        foreach ($db->fetchAll('SELECT slug, name FROM tool_categories ORDER BY sort_order') as $c) {
            $t[] = ['key' => 'category:' . $c['slug'], 'label' => 'Kategori: ' . $c['name'], 'path' => '/kategori/' . $c['slug']];
        }
        foreach ($db->fetchAll('SELECT slug, name, is_active FROM tools ORDER BY name') as $x) {
            $t[] = ['key' => 'tool:' . $x['slug'], 'label' => 'Araç: ' . $x['name'] . ((int) $x['is_active'] ? '' : ' (pasif)'), 'path' => '/araclar/' . $x['slug']];
        }
        foreach ($db->fetchAll('SELECT slug, title FROM pages ORDER BY title') as $p) {
            $t[] = ['key' => 'page:' . $p['slug'], 'label' => 'Sayfa: ' . $p['title'], 'path' => '/' . $p['slug']];
        }
        return $t;
    }

    public function index(Request $req): void
    {
        $this->requirePermission('seo');
        $rows = [];
        foreach (Database::instance()->fetchAll('SELECT * FROM seo_meta') as $r) {
            $rows[$r['route_key']] = $r;
        }
        $targets = $this->targets();
        // Arama ve süzgeçler (GET; App\Core\AdminListe): sayfa adı/adres/başlık, sayfa türü, eksik başlık-açıklama, robots
        $f = [
            'q' => AdminListe::q($req),
            'tur' => AdminListe::secim($req, 'tur', self::SEO_TURLERI),
            'eksik' => AdminListe::secim($req, 'eksik', ['title', 'description', 'herhangi', 'ozel']),
            'robots' => AdminListe::secim($req, 'robots', ['noindex']),
        ];
        $hepsi = count($targets);
        $targets = AdminListe::suz(array_filter($targets, static function (array $t) use ($f, $rows): bool {
            $m = $rows[$t['key']] ?? null;
            $title = trim((string) ($m['title'] ?? ''));
            $desc = trim((string) ($m['description'] ?? ''));
            $tur = str_contains($t['key'], ':') ? strstr($t['key'], ':', true) : 'genel';
            return ($f['tur'] === '' || $tur === $f['tur'])
                && match ($f['eksik']) {
                    'title' => $title === '',
                    'description' => $desc === '',
                    'herhangi' => $title === '' || $desc === '',
                    'ozel' => $title !== '' || $desc !== '',
                    default => true,
                }
                && ($f['robots'] === '' || str_starts_with((string) ($m['robots'] ?? ''), 'noindex'));
        }), $f['q'], static fn (array $t) => [$t['label'], $t['path'], trim((string) ($rows[$t['key']]['title'] ?? '')), trim((string) ($rows[$t['key']]['description'] ?? ''))]);
        $s = AdminListe::sayfala($targets, $req, 50);
        $this->view('admin/seo/index', ['targets' => $s['rows'], 'meta' => $rows, 'f' => $f + ['sayfa' => $s['sayfa']], 'liste' => $s + ['hepsi' => $hepsi]]);
    }

    public function edit(Request $req): void
    {
        $this->requirePermission('seo');
        $key = $req->str('key');
        $target = null;
        foreach ($this->targets() as $t) {
            if ($t['key'] === $key) {
                $target = $t;
            }
        }
        if (!$target) {
            $this->flash('error', 'SEO hedefi bulunamadı.');
            $this->redirect(admin_path('seo'));
        }
        $db = Database::instance();
        $meta = $db->fetch('SELECT * FROM seo_meta WHERE route_key = ?', [$key]);
        $error = null;

        if ($req->isPost()) {
            $schema = trim((string) $req->input('schema_json', ''));
            if ($schema !== '' && !is_array(json_decode($schema, true))) {
                $error = 'Schema alanı geçerli bir JSON olmalıdır.';
            } else {
                $canonical = $req->str('canonical');
                $data = [
                    'title' => mb_substr($req->str('title'), 0, 200),
                    'description' => mb_substr($req->str('description'), 0, 320),
                    'canonical' => $canonical !== '' && !preg_match('#^(/|https?://)#', $canonical) ? '/' . $canonical : mb_substr($canonical, 0, 300),
                    'robots' => in_array($req->str('robots'), ['', 'index,follow', 'noindex,follow', 'noindex,nofollow'], true) ? $req->str('robots') : '',
                    'og_title' => mb_substr($req->str('og_title'), 0, 200),
                    'og_description' => mb_substr($req->str('og_description'), 0, 320),
                    'og_image_key' => preg_replace('/[^a-z0-9\-_]/', '', $req->str('og_image_key')) ?? '',
                    'schema_json' => $schema,
                    'in_sitemap' => self::bool($req->input('in_sitemap')),
                    'updated_at' => Database::now(),
                ];
                if ($meta) {
                    $db->update('seo_meta', $data, 'id = :id', ['id' => $meta['id']]);
                } else {
                    $db->insert('seo_meta', $data + ['route_key' => $key]);
                }
                Audit::log('seo_kaydet', $key);
                $this->flash('success', 'SEO ayarları kaydedildi.');
                $this->redirect(admin_path('seo/duzenle') . '?key=' . rawurlencode($key));
            }
            $meta = array_merge($meta ?? [], $req->all());
        }
        $this->view('admin/seo/edit', [
            'target' => $target,
            'meta' => $meta,
            'error' => $error,
            'media' => $db->fetchAll('SELECT mkey, title FROM media ORDER BY mgroup, title'),
        ]);
    }

    public function robots(Request $req): void
    {
        $this->requirePermission('seo');
        if ($req->isPost()) {
            Settings::set('robots_txt', str_replace("\r", '', (string) $req->input('robots_txt', '')));
            Settings::set('site_indexing', self::bool($req->input('site_indexing')) ? '1' : '0');
            Audit::log('robots_kaydet');
            // Özel metin olduğu gibi yayımlanır; arama ve yapay zekâ botlarını siteden kesiyorsa kaydedene hemen söylenir.
            $engelli = Settings::get('site_indexing', '1') === '1'
                ? \App\Controllers\SeoController::engellenenBotlar(\App\Controllers\SeoController::robotsText(), '/', ['*', ...\App\Controllers\SeoController::AI_BOTLARI])
                : [];
            if ($engelli) {
                $this->flash('error', 'robots.txt kaydedildi, ancak şu botlar ana sayfayı tarayamıyor: ' . implode(', ', $engelli)
                    . '. Arama motorlarında ve yapay zekâ yanıtlarında görünmek için bu engeli kaldırın.');
            } else {
                $this->flash('success', 'robots.txt ayarları kaydedildi.');
            }
            $this->redirect(admin_path('seo/robots'));
        }
        $this->view('admin/seo/robots', [
            'robots' => Settings::get('robots_txt'),
            'indexing' => Settings::get('site_indexing', '1'),
        ]);
    }
}
