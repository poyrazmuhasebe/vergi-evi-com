<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Database;
use App\Core\Media;
use App\Core\Request;
use App\Core\Upload;

/**
 * Görsel yönetimi: sitedeki her görsel (logo, favicon, OG, illüstrasyonlar, ikonlar)
 * tek tıkla yeni dosya yüklenerek değiştirilebilir veya varsayılan SVG'ye döndürülebilir.
 */
final class MediaController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('gorsel');
        $rows = Database::instance()->fetchAll('SELECT * FROM media ORDER BY mgroup, sort_order, title');
        // Arama ve süzgeçler (GET; App\Core\AdminListe): anahtar/başlık/kullanım/alt metin, grup, özel-varsayılan
        $f = [
            'q' => AdminListe::q($req),
            'grup' => AdminListe::secim($req, 'grup', array_values(array_unique(array_map(static fn ($r) => (string) $r['mgroup'], $rows)))),
            'kaynak' => AdminListe::secim($req, 'kaynak', ['ozel', 'varsayilan']),
        ];
        $grupAdlari = array_values(array_unique(array_map(static fn ($r) => (string) $r['mgroup'], $rows)));
        $hepsi = count($rows);
        $rows = AdminListe::suz(array_filter($rows, static fn ($r) => ($f['grup'] === '' || $r['mgroup'] === $f['grup'])
            && ($f['kaynak'] === '' || (($r['file_path'] !== '') === ($f['kaynak'] === 'ozel')))),
            $f['q'], static fn ($r) => [(string) $r['mkey'], (string) $r['title'], (string) $r['usage_note'], (string) $r['alt_text']]);
        $groups = [];
        foreach ($rows as $r) {
            $groups[$r['mgroup']][] = $r;
        }
        $this->view('admin/media/index', ['groups' => $groups, 'f' => $f, 'grupAdlari' => $grupAdlari, 'bulunan' => count($rows), 'hepsi' => $hepsi]);
    }

    public function upload(Request $req, string $id): void
    {
        $this->requirePermission('gorsel');
        $db = Database::instance();
        $m = $db->fetch('SELECT * FROM media WHERE id = ?', [(int) $id]);
        $file = $req->file('file');
        try {
            if (!$m || !$file) {
                throw new \RuntimeException('Görsel veya dosya bulunamadı.');
            }
            // SVG (betik taşıyabilen tek biçim) yalnızca tam yetkili yöneticiye açık.
            if ((\App\Core\Auth::user()['role'] ?? '') !== 'admin' && preg_match('/\.svgz?$/i', (string) ($file['name'] ?? ''))) {
                throw new \RuntimeException('SVG yüklemek için tam yetkili yönetici olmalısınız; PNG, JPG veya WEBP yükleyebilirsiniz.');
            }
            $saved = Upload::image($file);
            if (str_ends_with($saved['path'], '.svg') && (\App\Core\Auth::user()['role'] ?? '') !== 'admin') {
                @unlink(ROOT_PATH . '/' . $saved['path']);
                throw new \RuntimeException('SVG yüklemek için tam yetkili yönetici olmalısınız.');
            }
            $this->removeOld($m);
            $db->update('media', [
                'file_path' => $saved['path'],
                'width' => $saved['width'] ?? $m['width'],
                'height' => $saved['height'] ?? $m['height'],
                'updated_at' => Database::now(),
            ], 'id = :id', ['id' => $m['id']]);
            Media::flush();
            Audit::log('gorsel_yukle', $m['mkey']);
            $result = ['ok' => true, 'url' => Media::url($m['mkey']), 'message' => 'Görsel güncellendi.'];
        } catch (\RuntimeException $e) {
            $result = ['ok' => false, 'message' => $e->getMessage()];
        }
        if ($req->isAjax()) {
            $this->json($result, $result['ok'] ? 200 : 422);
        }
        $this->flash($result['ok'] ? 'success' : 'error', $result['message']);
        $this->redirect(admin_path('gorseller') . '#m' . (int) $id);
    }

    public function reset(Request $req, string $id): void
    {
        $this->requirePermission('gorsel');
        $db = Database::instance();
        $m = $db->fetch('SELECT * FROM media WHERE id = ?', [(int) $id]);
        if ($m) {
            $this->removeOld($m);
            // Varsayılan fotoğraf (WEBP/PNG) da olabilir: boyutu yüklenen dosyanınkinde kalmasın, <img width/height> oranı bozulmasın.
            $def = ROOT_PATH . '/' . $m['default_path'];
            $size = [null, null];
            if (is_file($def)) {
                $size = str_ends_with($def, '.svg') ? Upload::svgSize((string) file_get_contents($def)) : array_slice(getimagesize($def) ?: [null, null], 0, 2);
            }
            $db->update('media', ['file_path' => '', 'width' => $size[0] ?? $m['width'], 'height' => $size[1] ?? $m['height'], 'updated_at' => Database::now()], 'id = :id', ['id' => $m['id']]);
            Media::flush();
            Audit::log('gorsel_varsayilan', $m['mkey']);
        }
        if ($req->isAjax()) {
            $this->json(['ok' => (bool) $m, 'url' => $m ? Media::url($m['mkey']) : '', 'message' => 'Varsayılan görsele dönüldü.']);
        }
        $this->flash('success', 'Varsayılan görsele dönüldü.');
        $this->redirect(admin_path('gorseller') . '#m' . (int) $id);
    }

    public function meta(Request $req, string $id): void
    {
        $this->requirePermission('gorsel');
        Database::instance()->update('media', [
            'alt_text' => mb_substr($req->str('alt_text'), 0, 250),
            'updated_at' => Database::now(),
        ], 'id = :id', ['id' => (int) $id]);
        Media::flush();
        $this->flash('success', 'Alternatif metin kaydedildi.');
        $this->redirect(admin_path('gorseller') . '#m' . (int) $id);
    }

    private function removeOld(array $m): void
    {
        $old = (string) $m['file_path'];
        if ($old !== '' && str_starts_with($old, 'uploads/') && !str_contains($old, '..')) {
            @unlink(ROOT_PATH . '/' . $old);
        }
    }
}
