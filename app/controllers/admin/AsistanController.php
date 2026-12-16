<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Asistan\Eslestirici;
use App\Core\Asistan\Panel;
use App\Core\Asistan\Veri;
use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;

/**
 * Yönetim → Yardım penceresi: özet (olay sayaçları, "Bu soruyu dene"), düğümler, niyetler, anlaşılamayan sorular.
 * Kurallar ve doğrulama App\Core\Asistan\Panel'de; her kayıt işlem kaydına yazılır, önbellekler Panel içinde bırakılır.
 */
final class AsistanController extends AdminController
{
    public const IZIN = 'icerik';

    public function index(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $db = Database::instance();
        $q = $req->query('q', '');
        $q = is_string($q) ? Eslestirici::temizle($q) : '';
        $d = $req->query('d', '');
        $d = is_string($d) ? $d : '';
        $dene = null;
        if ($q !== '') {
            // Deneme sayaç yazmaz: panelde denenen soru anlaşılamayanlar listesine düşmesin
            $dene = ['q' => $q, 'd' => $d, 'niyet' => Eslestirici::niyetBul($q, $d), 'yanit' => Eslestirici::sor($q, $d, false)];
        }
        $this->view('admin/asistan/index', [
            'ozet' => Panel::olayOzeti($db, 30),
            'sayilar' => [
                'dugum' => (int) $db->value('SELECT COUNT(*) FROM asistan_dugum'),
                'niyet' => (int) $db->value('SELECT COUNT(*) FROM asistan_niyet'),
                'bulunamayan' => (int) $db->value('SELECT COUNT(*) FROM asistan_bulunamayan'),
            ],
            'aktif' => Veri::aktif(),
            'dugumAnahtarlari' => array_column($db->fetchAll('SELECT anahtar FROM asistan_dugum ORDER BY anahtar'), 'anahtar'),
            'dene' => $dene,
        ]);
    }

    public function dugumler(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $this->view('admin/asistan/dugumler', ['rows' => Panel::dugumler(Database::instance())]);
    }

    public function dugum(Request $req, ?string $id = null): void
    {
        $this->requirePermission(self::IZIN);
        $db = Database::instance();
        $d = $id !== null ? $db->fetch('SELECT * FROM asistan_dugum WHERE id = ?', [(int) $id]) : null;
        if ($id !== null && !$d) {
            $this->flash('error', 'Düğüm bulunamadı.');
            $this->redirect(admin_path('asistan/dugumler'));
        }
        $error = null;
        $form = null;
        if ($req->isPost()) {
            try {
                if ($d && $req->str('_action') === 'delete') {
                    Panel::dugumSil($db, $d);
                    Audit::log('asistan_dugum_sil', (string) $d['anahtar']);
                    $this->flash('success', 'Düğüm silindi.');
                    $this->redirect(admin_path('asistan/dugumler'));
                }
                $girdi = ['anahtar' => $req->str('anahtar'), 'mesajlar' => (array) ($req->input('mesajlar') ?? []),
                    'aktif' => $req->str('aktif', '0'), 'sira' => $req->int('sira'), 'secenekler' => (array) ($req->input('secenekler') ?? [])];
                $yeniId = Panel::dugumKaydet($db, $d ?: null, $girdi);
                $anahtar = $d ? (string) $d['anahtar'] : $girdi['anahtar'];
                Audit::log('asistan_dugum_kaydet', $anahtar);
                $this->flash('success', 'Düğüm kaydedildi.');
                $this->redirect(admin_path('asistan/dugumler/' . $yeniId));
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
                $form = $req->all();
            }
        }
        $this->view('admin/asistan/dugum', [
            'd' => $d, 'form' => $form, 'error' => $error,
            'mesajlar' => $form !== null ? array_map('strval', (array) ($form['mesajlar'] ?? [])) : ($d ? Panel::mesajlar((string) $d['mesajlar']) : []),
            'secenekler' => $form !== null ? array_values(array_filter((array) ($form['secenekler'] ?? []), 'is_array'))
                : ($d ? Panel::secenekler($db, (int) $d['id']) : []),
            'dugumAnahtarlari' => array_column($db->fetchAll('SELECT anahtar FROM asistan_dugum ORDER BY anahtar'), 'anahtar'),
            'niyetler' => $d ? $db->fetchAll('SELECT id, anahtar FROM asistan_niyet WHERE dugum_anahtar = ? ORDER BY anahtar', [$d['anahtar']]) : [],
        ]);
    }

    public function niyetler(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $this->view('admin/asistan/niyetler', ['rows' => Panel::niyetler(Database::instance())]);
    }

    public function niyet(Request $req, ?string $id = null): void
    {
        $this->requirePermission(self::IZIN);
        $db = Database::instance();
        $n = $id !== null ? $db->fetch('SELECT * FROM asistan_niyet WHERE id = ?', [(int) $id]) : null;
        if ($id !== null && !$n) {
            $this->flash('error', 'Niyet bulunamadı.');
            $this->redirect(admin_path('asistan/niyetler'));
        }
        $error = null;
        $form = null;
        if ($req->isPost()) {
            if ($n && $req->str('_action') === 'delete') {
                Panel::niyetSil($db, $n);
                Audit::log('asistan_niyet_sil', (string) $n['anahtar']);
                $this->flash('success', 'Niyet silindi.');
                $this->redirect(admin_path('asistan/niyetler'));
            }
            try {
                $girdi = ['anahtar' => $req->str('anahtar'), 'ifadeler' => $req->str('ifadeler'), 'dugum' => $req->str('dugum'),
                    'oncelik' => $req->int('oncelik'), 'aktif' => $req->str('aktif', '0')];
                $yeniId = Panel::niyetKaydet($db, $n ?: null, $girdi);
                Audit::log('asistan_niyet_kaydet', ($n ? (string) $n['anahtar'] : $girdi['anahtar']) . ' → ' . $girdi['dugum']);
                $this->flash('success', 'Niyet kaydedildi.');
                $this->redirect(admin_path('asistan/niyetler/' . $yeniId));
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
                $form = $req->all();
            }
        }
        $onDugum = $req->query('dugum', '');
        $this->view('admin/asistan/niyet', ['n' => $n, 'form' => $form, 'error' => $error, 'onDugum' => is_string($onDugum) ? $onDugum : '',
            'dugumAnahtarlari' => array_column($db->fetchAll('SELECT anahtar FROM asistan_dugum ORDER BY anahtar'), 'anahtar')]);
    }

    public function bulunamayan(Request $req): void
    {
        $this->requirePermission(self::IZIN);
        $db = Database::instance();
        $rows = $db->fetchAll('SELECT * FROM asistan_bulunamayan ORDER BY sayi DESC, son_gorulme DESC, id DESC LIMIT 500');
        // Soru bugün bir niyetle eşleşiyorsa (içerik kayıttan sonra değişmiş olabilir) o niyet seçili gelir; yönetici değiştirebilir
        foreach ($rows as &$r) {
            $r['oneri'] = Eslestirici::niyetBul((string) $r['metin'])['niyet'] ?? '';
        }
        unset($r);
        $this->view('admin/asistan/bulunamayan', ['rows' => $rows, 'toplam' => (int) $db->value('SELECT COUNT(*) FROM asistan_bulunamayan'),
            'niyetler' => $db->fetchAll('SELECT id, anahtar, dugum_anahtar FROM asistan_niyet ORDER BY anahtar')]);
    }

    public function bulunamayaniEkle(Request $req, string $id): void
    {
        $this->requirePermission(self::IZIN);
        $db = Database::instance();
        try {
            $metin = (string) $db->value('SELECT metin FROM asistan_bulunamayan WHERE id = ?', [(int) $id]);
            $niyet = (string) $db->value('SELECT anahtar FROM asistan_niyet WHERE id = ?', [$req->int('niyet_id')]);
            $eklendi = Panel::bulunamayaniEkle($db, (int) $id, $req->int('niyet_id'));
            Audit::log('asistan_ifade_ekle', $niyet . ' ← ' . $metin);
            $this->flash('success', $eklendi ? '"' . $metin . '" ifadesi "' . $niyet . '" niyetine eklendi.' : 'İfade niyette zaten vardı; kayıt silindi.');
        } catch (\InvalidArgumentException $e) {
            $this->flash('error', $e->getMessage());
        }
        $this->redirect(admin_path('asistan/bulunamayan'));
    }

    public function bulunamayaniSil(Request $req, string $id): void
    {
        $this->requirePermission(self::IZIN);
        $db = Database::instance();
        $metin = (string) $db->value('SELECT metin FROM asistan_bulunamayan WHERE id = ?', [(int) $id]);
        if ($db->delete('asistan_bulunamayan', 'id = ?', [(int) $id]) > 0) {
            Audit::log('asistan_bulunamayan_sil', $metin);
            $this->flash('success', 'Kayıt silindi.');
        }
        $this->redirect(admin_path('asistan/bulunamayan'));
    }
}
