<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Audit;
use App\Core\Database;
use App\Core\Duyuru;
use App\Core\Request;

/** Yönetim → Duyurular: üst bilginin altındaki zamanlı şerit (listele, ekle, düzenle, sil, yayında/pasif). */
final class DuyurularController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('icerik');
        $rows = Database::instance()->fetchAll('SELECT * FROM duyurular ORDER BY baslangic DESC, id DESC');
        $this->view('admin/duyurular/index', ['rows' => $rows, 'simdi' => date('Y-m-d H:i:s')]);
    }

    public function edit(Request $req, ?string $id = null): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $d = $id !== null ? $db->fetch('SELECT * FROM duyurular WHERE id = ?', [(int) $id]) : null;
        if ($id !== null && !$d) {
            $this->flash('error', 'Duyuru bulunamadı.');
            $this->redirect(admin_path('duyurular'));
        }
        $error = null;
        if ($req->isPost()) {
            if ($d && $req->str('_action') === 'delete') {
                $db->delete('duyurular', 'id = ?', [$d['id']]);
                Duyuru::flush();
                Audit::log('duyuru_sil', (string) $d['baslik']);
                $this->flash('success', 'Duyuru silindi.');
                $this->redirect(admin_path('duyurular'));
            }
            try {
                $data = self::veri($req);
                if ($d) {
                    $db->update('duyurular', $data, 'id = :id', ['id' => $d['id']]);
                    $did = (int) $d['id'];
                } else {
                    $did = $db->insert('duyurular', $data + ['created_at' => Database::now()]);
                }
                Duyuru::flush();
                Audit::log('duyuru_kaydet', $data['baslik'] . ' (' . $data['baslangic'] . ' – ' . $data['bitis'] . ')');
                $this->flash('success', 'Duyuru kaydedildi.');
                $this->redirect(admin_path('duyurular/' . $did));
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
                $d = array_merge($d ?? [], $req->all());
            }
        }
        $this->view('admin/duyurular/edit', ['d' => $d, 'error' => $error]);
    }

    public function toggle(Request $req, string $id): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $d = $db->fetch('SELECT id, baslik, is_active FROM duyurular WHERE id = ?', [(int) $id]);
        if (!$d) {
            $this->flash('error', 'Duyuru bulunamadı.');
            $this->redirect(admin_path('duyurular'));
        }
        $yeni = (int) $d['is_active'] === 1 ? 0 : 1;
        $db->update('duyurular', ['is_active' => $yeni, 'updated_at' => Database::now()], 'id = :id', ['id' => $d['id']]);
        Duyuru::flush();
        Audit::log('duyuru_durum', $d['baslik'] . ' → ' . ($yeni ? 'yayında' : 'pasif'));
        $this->flash('success', $yeni ? 'Duyuru yayına alındı (zaman aralığındaysa sitede görünür).' : 'Duyuru pasife alındı.');
        $this->redirect(admin_path('duyurular'));
    }

    /**
     * Formdan doğrulanmış kayıt. Saatler İstanbul saati; bitiş başlangıçtan sonra olmalı.
     * @return array<string, mixed>
     */
    public static function veri(Request $req): array
    {
        $s = static fn (string $f, int $max): string => mb_substr(trim($req->str($f)), 0, $max);
        $data = [
            'baslik' => $s('baslik', 120), 'ust_baslik' => $s('ust_baslik', 80), 'metin' => $s('metin', 300),
            'link_url' => $s('link_url', 300), 'link_metni' => $s('link_metni', 60),
            'tema' => isset(Duyuru::TEMALAR[$req->str('tema')]) ? $req->str('tema') : 'genel',
            'kapsam' => isset(Duyuru::KAPSAMLAR[$req->str('kapsam')]) ? $req->str('kapsam') : 'tum',
            'baslangic' => Duyuru::saat($req->str('baslangic')), 'bitis' => Duyuru::saat($req->str('bitis')),
            'kapatilabilir' => self::bool($req->input('kapatilabilir')), 'is_active' => self::bool($req->input('is_active')),
            'updated_at' => Database::now(),
        ];
        if ($data['baslik'] === '') {
            throw new \InvalidArgumentException('Başlık zorunludur.');
        }
        if ($data['baslangic'] === null || $data['bitis'] === null) {
            throw new \InvalidArgumentException('Başlangıç ve bitiş için geçerli bir tarih ve saat girin.');
        }
        if ($data['bitis'] <= $data['baslangic']) {
            throw new \InvalidArgumentException('Bitiş, başlangıçtan sonra olmalıdır.');
        }
        if ($data['link_url'] !== '' && Duyuru::gecerliLink($data['link_url']) === '') {
            throw new \InvalidArgumentException('Bağlantı "/" ile başlayan bir site içi adres ya da https:// ile başlayan bir adres olmalıdır.');
        }
        return $data;
    }
}
