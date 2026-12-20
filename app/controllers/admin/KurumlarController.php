<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Cache;
use App\Core\Database;
use App\Core\KurumRehberi;
use App\Core\Request;

/** Yönetim → Kurum Numaraları: kurum ve numara kayıtları (gizli numaralar yalnız burada görünür). */
final class KurumlarController extends AdminController
{
    /** Kaynak türleri: resmî, derleme (doğrulanmamış), ziyaretçi bildirimi (yönetici onaylı; App\Core\KurumTalep). */
    public const KAYNAK_TURLERI = ['resmi' => 'Resmî', 'derleme' => 'Derleme (doğrulanmamış)', 'ziyaretci' => 'Ziyaretçi bildirimi, yönetici onaylı'];

    private static function kaynakTuru(string $v): string
    {
        return isset(self::KAYNAK_TURLERI[$v]) ? $v : 'derleme';
    }

    public function index(Request $req): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $q = AdminListe::q($req);
        $rows = $db->fetchAll('SELECT k.*, (SELECT COUNT(*) FROM kurum_numaralari n WHERE n.kurum_id = k.id) AS adet,
            (SELECT COUNT(*) FROM kurum_numaralari n WHERE n.kurum_id = k.id AND n.gizli = 1) AS gizli_adet,
            (SELECT COUNT(*) FROM kurum_numaralari n WHERE n.kurum_id = k.id AND n.kaynak_turu = ?) AS derleme_adet
            FROM kurumlar k ORDER BY k.sort_order, k.ad', ['derleme']);
        $hepsi = count($rows);
        if ($q !== '') {
            // Rehberin akıllı araması (kurum eş anlamlıları, numara); bulunamazsa panelin ortak akıllı araması (AdminListe::suz)
            $akilli = KurumRehberi::yonetimAra($rows, $q);
            $rows = $akilli ?: AdminListe::suz($rows, $q, static fn ($r) => [(string) $r['ad'], (string) $r['il'], (string) $r['ilce'], (string) $r['kod']]);
        }
        // Süzgeçler (GET; App\Core\AdminListe): tür, kaynak türü, durum
        $f = [
            'q' => $q,
            'tur' => AdminListe::secim($req, 'tur', KurumRehberi::TURLER),
            'kaynak' => AdminListe::secim($req, 'kaynak', self::KAYNAK_TURLERI),
            'durum' => AdminListe::secim($req, 'durum', ['aktif', 'pasif']),
        ];
        $rows = array_values(array_filter($rows, static fn ($r) => ($f['tur'] === '' || $r['tur'] === $f['tur'])
            && ($f['kaynak'] === '' || $r['kaynak_turu'] === $f['kaynak'])
            && ($f['durum'] === '' || (int) $r['is_active'] === ($f['durum'] === 'aktif' ? 1 : 0))));
        $s = AdminListe::sayfala($rows, $req, 50);
        $this->view('admin/kurumlar/index', ['rows' => $s['rows'], 'q' => $q, 'f' => $f + ['sayfa' => $s['sayfa']], 'liste' => $s + ['hepsi' => $hepsi]]);
    }

    public function edit(Request $req, ?string $id = null): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $k = $id !== null ? $db->fetch('SELECT * FROM kurumlar WHERE id = ?', [(int) $id]) : null;
        if ($id !== null && !$k) {
            $this->flash('error', 'Kurum bulunamadı.');
            $this->redirect(admin_path('kurum-numaralari'));
        }
        $error = null;
        if ($req->isPost()) {
            if ($k && $req->str('_action') === 'delete') {
                $db->transaction(static function () use ($db, $k): void {
                    $db->delete('kurum_numaralari', 'kurum_id = ?', [$k['id']]);
                    $db->delete('kurumlar', 'id = ?', [$k['id']]);
                });
                Cache::forget('kurum_rehberi');
                \App\Core\Search::flush(); // site araması: kurum kaynağı
                Audit::log('kurum_sil', $k['ad']);
                $this->flash('success', 'Kurum ve numaraları silindi.');
                $this->redirect(admin_path('kurum-numaralari'));
            }
            try {
                $s = static fn (string $f, int $max): string => mb_substr(trim($req->str($f)), 0, $max);
                $data = [
                    'ad' => $s('ad', 200), 'tur' => isset(KurumRehberi::TURLER[$req->str('tur')]) ? $req->str('tur') : 'diger',
                    'il' => $s('il', 60), 'ilce' => $s('ilce', 60), 'kod' => $s('kod', 20), 'adres' => $s('adres', 300),
                    'eposta' => $s('eposta', 190), 'web' => $s('web', 250), 'aciklama' => $s('aciklama', 300),
                    'kaynak_turu' => self::kaynakTuru($req->str('kaynak_turu')), 'kaynak' => $s('kaynak', 300),
                    'is_active' => self::bool($req->input('is_active')), 'sort_order' => $req->int('sort_order'),
                    'updated_at' => Database::now(),
                ];
                if ($data['ad'] === '') {
                    throw new \InvalidArgumentException('Kurum adı zorunludur.');
                }
                if ($data['eposta'] !== '' && !filter_var($data['eposta'], FILTER_VALIDATE_EMAIL)) {
                    throw new \InvalidArgumentException('Geçerli bir e-posta girin.');
                }
                if ($data['web'] !== '' && !preg_match('#^https?://#i', $data['web'])) {
                    throw new \InvalidArgumentException('Web adresi http:// ya da https:// ile başlamalıdır.');
                }
                $nums = [];
                foreach ((array) $req->input('n', []) as $nid => $n) {
                    if (!is_array($n)) {
                        continue;
                    }
                    $g = static fn (string $f, int $max): string => mb_substr(trim(is_string($n[$f] ?? null) ? $n[$f] : ''), 0, $max);
                    $row = ['birim' => $g('birim', 160), 'telefon' => $g('telefon', 120), 'dahili' => $g('dahili', 80), 'aciklama' => $g('aciklama', 300),
                        'kaynak_turu' => self::kaynakTuru(is_string($n['kaynak_turu'] ?? null) ? $n['kaynak_turu'] : ''), 'gizli' => self::bool($n['gizli'] ?? '0'),
                        'sort_order' => (int) ($n['sort_order'] ?? 0)];
                    if ($row['telefon'] !== '' && !preg_match('/^[0-9 +()\-,\/–]+$/u', $row['telefon'])) {
                        throw new \InvalidArgumentException('Telefon yalnız rakam, boşluk ve + ( ) - , / içerebilir: ' . $row['telefon']);
                    }
                    $nums[] = ['id' => is_numeric($nid) ? (int) $nid : 0, 'sil' => !empty($n['sil']), 'row' => $row];
                }
                $kid = $db->transaction(function () use ($db, $k, $data, $nums): int {
                    if ($k) {
                        $db->update('kurumlar', $data, 'id = :id', ['id' => $k['id']]);
                        $kid = (int) $k['id'];
                    } else {
                        $kid = $db->insert('kurumlar', $data);
                    }
                    foreach ($nums as $n) {
                        $bos = $n['row']['telefon'] === '' && $n['row']['dahili'] === '';
                        if ($n['id'] > 0) {
                            if ($n['sil'] || $bos) {
                                $db->delete('kurum_numaralari', 'id = ? AND kurum_id = ?', [$n['id'], $kid]);
                            } else {
                                $db->update('kurum_numaralari', $n['row'] + ['updated_at' => Database::now()], 'id = :id AND kurum_id = :k', ['id' => $n['id'], 'k' => $kid]);
                            }
                        } elseif (!$bos && !$n['sil']) {
                            $db->insert('kurum_numaralari', $n['row'] + ['kurum_id' => $kid, 'updated_at' => Database::now()]);
                        }
                    }
                    return $kid;
                });
                Cache::forget('kurum_rehberi');
                \App\Core\Search::flush(); // site araması: kurum kaynağı
                Audit::log('kurum_kaydet', $data['ad']);
                $this->flash('success', 'Kurum kaydedildi.');
                $this->redirect(admin_path('kurum-numaralari/' . $kid));
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
                $k = array_merge($k ?? [], $req->all());
            }
        }
        $nums = !empty($k['id']) ? $db->fetchAll('SELECT * FROM kurum_numaralari WHERE kurum_id = ? ORDER BY sort_order, id', [(int) $k['id']]) : [];
        $this->view('admin/kurumlar/edit', ['k' => $k, 'nums' => $nums, 'error' => $error]);
    }

    /**
     * GET /kurum-numaralari/gib-kontrol[?kosu=ID]: aylık GİB rehberi kontrolünün son koşuları ve seçili koşunun farkları (uygulanan,
     * onay bekleyen, bilgi). Salt okunur: onay bekleyen değişiklikler kurum düzenleme ekranından elle işlenir.
     */
    public function gibKontrol(Request $req): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $kosular = [];
        $secili = null;
        if (\App\Core\KurumKontrol\Kontrol::tabloHazir($db)) {
            $kosular = $db->fetchAll('SELECT id, donem, kapsam, kuru, baslangic, bitis, durum, mesaj, istek, uygulanan, bekleyen, geri_alindi
                FROM kurum_rehberi_kosu ORDER BY id DESC LIMIT 24');
            $id = $req->int('kosu');
            if ($id <= 0) {
                foreach ($kosular as $k) {
                    if ($k['durum'] !== 'suruyor') {
                        $id = (int) $k['id'];
                        break;
                    }
                }
            }
            if ($id > 0) {
                $secili = $db->fetch('SELECT * FROM kurum_rehberi_kosu WHERE id = ?', [$id]);
                if ($secili) {
                    $a = json_decode((string) $secili['ayrinti'], true);
                    $secili['ayrinti'] = is_array($a) ? $a : [];
                }
            }
        }
        $this->view('admin/kurumlar/gib-kontrol', ['kosular' => $kosular, 'secili' => $secili]);
    }
}
