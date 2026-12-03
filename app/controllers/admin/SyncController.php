<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\CodeSync;
use App\Core\Migrator;
use App\Core\Request;

/**
 * Yönetim → Kod ile eşitle: veritabanı güncellemeleri (migration) ve araç meta.php → veritabanı aktarımı.
 * Komut satırı olmayan paylaşımlı hostingde dosya yüklemesinden sonra bu ekran kullanılır.
 */
final class SyncController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('esitle');
        $pending = Migrator::pending();
        // Veritabanı güncellemesi beklerken eşitleme tablosu olmayabilir: önce güncelleme istenir.
        $diff = $pending ? ['tools' => [], 'settings' => [], 'counts' => ['code' => 0, 'conflict' => 0, 'unknown' => 0, 'missing' => 0]] : CodeSync::diff(false);
        foreach ($diff['tools'] as &$t) {
            foreach ($t['fields'] as $f => &$x) {
                $x['lines'] = CodeSync::lineDiff(self::display($f, $x['db']), self::display($f, $x['code']));
            }
            unset($x);
        }
        unset($t);
        $this->view('admin/sync', [
            'pending' => $pending,
            'version' => Migrator::currentVersion(),
            'diff' => $diff,
        ]);
    }

    public function migrate(Request $req): void
    {
        $this->requirePermission('sistem');
        $r = Migrator::run();
        if ($r['applied'] && $r['error'] === null) {
            CodeSync::diff(true);
        }
        if ($r['applied']) {
            Audit::log('veritabani_guncelle', implode(', ', $r['applied']));
        }
        if ($r['error'] !== null) {
            $this->flash('error', 'Veritabanı güncellemesi yarıda kaldı (' . $r['error'] . '). Ayrıntı Hata günlüğünde.');
        } else {
            $this->flash('success', $r['applied'] ? count($r['applied']) . ' veritabanı güncellemesi uygulandı.' : 'Bekleyen güncelleme yok.');
        }
        $this->redirect(admin_path('esitle'));
    }

    public function apply(Request $req): void
    {
        $this->requirePermission('esitle');
        if (Migrator::pending()) {
            $this->flash('error', 'Önce bekleyen veritabanı güncellemelerini uygulayın.');
            $this->redirect(admin_path('esitle'));
        }
        $selection = [];
        foreach ((array) $req->input('f', []) as $slug => $fields) {
            if (is_string($slug) && is_array($fields)) {
                $selection[$slug] = array_values(array_filter($fields, 'is_string'));
            }
        }
        $settings = array_values(array_filter((array) $req->input('s', []), 'is_string'));
        $inserts = array_values(array_filter((array) $req->input('yeni', []), 'is_string'));
        $r = CodeSync::apply($selection, $settings, $inserts);
        Audit::log('kod_esitle', sprintf('%d alan, %d ayar, %d araç', $r['fields'], $r['settings'], $r['tools']));
        $this->flash('success', sprintf('Eşitlendi: %d alan güncellendi, %d ayar eklendi, %d araç eklendi.', $r['fields'], $r['settings'], $r['tools']));
        $this->redirect(admin_path('esitle'));
    }

    /** SSS JSON'unu okunur satırlara çevirir (yalnızca önizleme). */
    private static function display(string $field, string $v): string
    {
        if ($field !== 'faq_json') {
            return $v;
        }
        $faq = json_decode($v, true);
        if (!is_array($faq)) {
            return $v;
        }
        return implode("\n", array_map(static fn ($q) => 'S: ' . ($q['q'] ?? '') . "\nC: " . ($q['a'] ?? ''), $faq));
    }
}
