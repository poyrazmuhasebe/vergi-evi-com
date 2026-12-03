<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Request;
use App\Core\Takvim;
use App\Core\Tools;

/** Yönetim → Beyanname takvimi: takvim kayıtları (listele, ekle, düzenle, sil, aktif/pasif). */
final class TakvimController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('icerik');
        // Arama ve süzgeçler (GET; App\Core\AdminListe): başlık/açıklama/araç, tür, tarih aralığı, durum, zaman
        $f = [
            'q' => AdminListe::q($req),
            'tur' => AdminListe::secim($req, 'tur', Takvim::TURLER),
            'bas' => AdminListe::tarih($req, 'bas'),
            'bit' => AdminListe::tarih($req, 'bit'),
            'durum' => AdminListe::secim($req, 'durum', ['aktif', 'pasif']),
            'zaman' => AdminListe::secim($req, 'zaman', ['gelecek', 'gecmis']),
        ];
        $bugun = date('Y-m-d');
        $where = [];
        $params = [];
        foreach ([['tur', 'tur = ?'], ['bas', 'tarih >= ?'], ['bit', 'tarih <= ?']] as [$k, $cond]) {
            if ($f[$k] !== '') {
                $where[] = $cond;
                $params[] = $f[$k];
            }
        }
        if ($f['durum'] !== '') {
            $where[] = 'is_active = ?';
            $params[] = $f['durum'] === 'aktif' ? 1 : 0;
        }
        if ($f['zaman'] !== '') {
            $where[] = $f['zaman'] === 'gelecek' ? 'tarih >= ?' : 'tarih < ?';
            $params[] = $bugun;
        }
        $db = Database::instance();
        $hepsi = (int) $db->value('SELECT COUNT(*) FROM takvim');
        $rows = $db->fetchAll('SELECT * FROM takvim' . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY tarih, sort_order, baslik', $params);
        $rows = AdminListe::suz($rows, $f['q'], static fn ($r) => [(string) $r['baslik'], (string) $r['aciklama'], (string) $r['arac_slug']]);
        $s = AdminListe::sayfala($rows, $req, 100);
        $this->view('admin/takvim/index', ['rows' => $s['rows'], 'tur' => $f['tur'], 'bugun' => $bugun, 'f' => $f + ['sayfa' => $s['sayfa']], 'liste' => $s + ['hepsi' => $hepsi]]);
    }

    public function edit(Request $req, ?string $id = null): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $t = $id !== null ? $db->fetch('SELECT * FROM takvim WHERE id = ?', [(int) $id]) : null;
        if ($id !== null && !$t) {
            $this->flash('error', 'Kayıt bulunamadı.');
            $this->redirect(admin_path('beyanname-takvimi'));
        }
        $araclar = [];
        foreach (Tools::all() as $tool) {
            $araclar[(string) $tool['slug']] = (string) $tool['name'];
        }
        asort($araclar);
        $error = null;
        if ($req->isPost()) {
            if ($t && $req->str('_action') === 'delete') {
                $db->delete('takvim', 'id = ?', [$t['id']]);
                self::changed();
                Audit::log('takvim_sil', $t['tarih'] . ' ' . $t['baslik']);
                $this->flash('success', 'Takvim kaydı silindi.');
                $this->redirect(admin_path('beyanname-takvimi'));
            }
            try {
                $s = static fn (string $f, int $max): string => mb_substr(trim($req->str($f)), 0, $max);
                $data = [
                    'tarih' => $s('tarih', 10), 'baslik' => $s('baslik', 200), 'aciklama' => $s('aciklama', 1000),
                    'tur' => isset(Takvim::TURLER[$req->str('tur')]) ? $req->str('tur') : 'diger',
                    'arac_slug' => $s('arac_slug', 120), 'kaynak' => $s('kaynak', 300),
                    'is_active' => self::bool($req->input('is_active')), 'sort_order' => $req->int('sort_order'),
                    'updated_at' => Database::now(),
                ];
                if (!Takvim::gecerliTarih($data['tarih'])) {
                    throw new \InvalidArgumentException('Geçerli bir tarih seçin.');
                }
                if ($data['baslik'] === '') {
                    throw new \InvalidArgumentException('Başlık zorunludur.');
                }
                if ($data['arac_slug'] !== '' && !isset($araclar[$data['arac_slug']])) {
                    throw new \InvalidArgumentException('Seçilen araç bulunamadı.');
                }
                if ($t) {
                    $db->update('takvim', $data, 'id = :id', ['id' => $t['id']]);
                    $tid = (int) $t['id'];
                } else {
                    $tid = $db->insert('takvim', $data + ['created_at' => Database::now()]);
                }
                self::changed();
                Audit::log('takvim_kaydet', $data['tarih'] . ' ' . $data['baslik']);
                $this->flash('success', 'Takvim kaydı kaydedildi.');
                $this->redirect(admin_path('beyanname-takvimi/' . $tid));
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
                $t = array_merge($t ?? [], $req->all());
            }
        }
        $this->view('admin/takvim/edit', ['t' => $t, 'araclar' => $araclar, 'error' => $error]);
    }

    public function toggle(Request $req, string $id): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $t = $db->fetch('SELECT id, tarih, baslik, is_active FROM takvim WHERE id = ?', [(int) $id]);
        if (!$t) {
            $this->flash('error', 'Kayıt bulunamadı.');
            $this->redirect(admin_path('beyanname-takvimi'));
        }
        $yeni = (int) $t['is_active'] === 1 ? 0 : 1;
        $db->update('takvim', ['is_active' => $yeni, 'updated_at' => Database::now()], 'id = :id', ['id' => $t['id']]);
        self::changed();
        Audit::log('takvim_durum', $t['tarih'] . ' ' . $t['baslik'] . ' → ' . ($yeni ? 'yayında' : 'pasif'));
        $this->flash('success', $yeni ? 'Kayıt yayına alındı.' : 'Kayıt pasife alındı.');
        $back = $req->str('tur');
        $geri = $req->str('geri'); // süzgeçli listeye geri dönüş (yalnız sorgu dizgisi karakterleri)
        if ($geri !== '' && preg_match('/^[A-Za-z0-9%=&._~+\-]{1,400}$/', $geri)) {
            $this->redirect(admin_path('beyanname-takvimi') . '?' . $geri);
        }
        $this->redirect(admin_path('beyanname-takvimi' . (isset(Takvim::TURLER[$back]) ? '?tur=' . $back : '')));
    }

    /** Sitedeki liste önbellekten okunur; sayfa önbelleği de temizlenir. */
    private static function changed(): void
    {
        Takvim::flush();
        Cache::clear();
    }
}
