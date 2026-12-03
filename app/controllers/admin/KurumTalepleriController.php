<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\KurumTalep;
use App\Core\Request;

/**
 * Yönetim → Numara talepleri: ziyaretçilerin /kurum-numaralari sayfasından gönderdiği yeni numara / dahili / düzeltme talepleri.
 * Onay App\Core\KurumTalep::onayla ile tek transaction'da rehbere işlenir; ret kaydı silmez, durumu değiştirir.
 * Tüm POST'lar yönetim grubunun CSRF ara katmanından geçer; işlemler audit_log'a yazılır. Listede e-posta ve ip_hash maskelidir.
 */
final class KurumTalepleriController extends AdminController
{
    public const SAYFA_BOYUTU = 25;

    public function index(Request $req): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $durum = $req->str('durum', 'bekliyor');
        $durum = $durum === 'tum' || isset(KurumTalep::DURUMLAR[$durum]) ? $durum : 'bekliyor';
        $tur = isset(KurumTalep::TURLER[$req->str('tur')]) ? $req->str('tur') : '';
        $kurum = max(0, $req->int('kurum'));
        $tarih = static fn (string $v): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) ? $v : '';
        $bas = $tarih($req->str('bas'));
        $bit = $tarih($req->str('bit'));

        $where = [];
        $params = [];
        if ($durum !== 'tum') {
            $where[] = 't.durum = ?';
            $params[] = $durum;
        }
        if ($tur !== '') {
            $where[] = 't.tur = ?';
            $params[] = $tur;
        }
        if ($kurum > 0) {
            $where[] = 't.kurum_id = ?';
            $params[] = $kurum;
        }
        if ($bas !== '') {
            $where[] = 't.created_at >= ?';
            $params[] = $bas . ' 00:00:00';
        }
        if ($bit !== '') {
            $where[] = 't.created_at <= ?';
            $params[] = $bit . ' 23:59:59';
        }
        $rows = $db->fetchAll('SELECT t.*, k.ad AS kurum_ad FROM ' . KurumTalep::TABLO . ' t LEFT JOIN kurumlar k ON k.id = t.kurum_id'
            . ($where ? ' WHERE ' . implode(' AND ', $where) : '') . ' ORDER BY t.created_at DESC, t.id DESC', $params);
        // Metin araması (ortak akıllı arama; App\Core\AdminListe::suz): kurum, birim, telefon, dahili, açıklama
        $ara = AdminListe::q($req);
        $rows = AdminListe::suz($rows, $ara, static fn ($r) => [(string) ($r['kurum_ad'] ?? ''), (string) $r['kurum_adi'],
            (string) $r['birim'], (string) $r['telefon'], (string) $r['dahili'], (string) $r['aciklama'], '#' . $r['id']]);
        $toplam = count($rows);
        $toplamSayfa = max(1, (int) ceil($toplam / self::SAYFA_BOYUTU));
        $sayfa = min(max(1, $req->int('sayfa', 1)), $toplamSayfa);
        $rows = array_slice($rows, ($sayfa - 1) * self::SAYFA_BOYUTU, self::SAYFA_BOYUTU);
        $sayilar = [];
        foreach ($db->fetchAll('SELECT durum, COUNT(*) AS n FROM ' . KurumTalep::TABLO . ' GROUP BY durum') as $r) {
            $sayilar[$r['durum']] = (int) $r['n'];
        }
        $kurumlar = $db->fetchAll('SELECT DISTINCT k.id, k.ad FROM kurumlar k JOIN ' . KurumTalep::TABLO . ' t ON t.kurum_id = k.id ORDER BY k.ad');
        $this->view('admin/kurum-talepleri/index', ['rows' => $rows, 'sayilar' => $sayilar, 'kurumlar' => $kurumlar, 'toplam' => $toplam,
            'f' => ['durum' => $durum, 'tur' => $tur, 'kurum' => $kurum, 'bas' => $bas, 'bit' => $bit, 'q' => $ara], 'sayfa' => $sayfa, 'toplamSayfa' => $toplamSayfa]);
    }

    public function show(Request $req, string $id): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $id = (int) $id;
        $row = KurumTalep::bul($db, $id);
        if (!$row) {
            $this->flash('error', 'Talep bulunamadı.');
            $this->redirect(admin_path('kurum-talepleri'));
        }
        $error = null;
        $hata = [];
        $edits = [];
        if ($req->isPost()) {
            $act = $req->str('_action');
            $not = mb_substr($req->str('yonetici_notu'), 0, 500);
            $yonetici = (string) (Auth::user()['username'] ?? ('#' . (int) (Auth::user()['id'] ?? 0)));
            foreach (array_merge(KurumTalep::ALANLAR, ['kurum_turu']) as $k) {
                $edits[$k] = mb_substr($req->str($k), 0, 400);
            }
            try {
                if ($act === 'onayla') {
                    $r = KurumTalep::onayla($db, $id, $edits, $yonetici, $not);
                    Audit::log('kurum_talep_onayla', '#' . $id . ' ' . $row['tur'] . ' → numara #' . $r['numara_id'] . ' (kurum #' . $r['kurum_id'] . ')');
                    $this->flash('success', 'Talep onaylandı ve rehbere işlendi.');
                    $this->redirect(admin_path('kurum-talepleri'));
                }
                if ($act === 'reddet') {
                    KurumTalep::reddet($db, $id, $not, $yonetici);
                    Audit::log('kurum_talep_reddet', '#' . $id . ' ' . $row['tur']);
                    $this->flash('success', 'Talep reddedildi.');
                    $this->redirect(admin_path('kurum-talepleri'));
                }
                if ($act === 'not') {
                    $db->update(KurumTalep::TABLO, ['yonetici_notu' => KurumTalep::metin($not)], 'id = :id', ['id' => $id]);
                    Audit::log('kurum_talep_not', '#' . $id);
                    $this->flash('success', 'Not kaydedildi.');
                    $this->redirect(admin_path('kurum-talepleri/' . $id));
                }
                // Kaydet (onaysız düzenleme)
                $hata = KurumTalep::guncelle($db, $id, $edits);
                if (!$hata) {
                    $db->update(KurumTalep::TABLO, ['yonetici_notu' => KurumTalep::metin($not)], 'id = :id', ['id' => $id]);
                    Audit::log('kurum_talep_duzenle', '#' . $id);
                    $this->flash('success', 'Talep kaydedildi.');
                    $this->redirect(admin_path('kurum-talepleri/' . $id));
                }
                $error = 'Talep kaydedilemedi: ' . implode(' ', array_unique(array_values($hata)));
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
            $row = array_merge($row, $edits, ['yonetici_notu' => $not]);
        }
        // Seçili kurumun numaraları (hedef numara seçimi; gizli numaralar dahil — yönetim görünümü) ve hedefin şimdiki değeri
        $kid = ctype_digit((string) ($row['kurum_id'] ?? '')) ? (int) $row['kurum_id'] : 0;
        $numaralar = $kid > 0 ? $db->fetchAll('SELECT * FROM kurum_numaralari WHERE kurum_id = ? ORDER BY sort_order, id', [$kid]) : [];
        $nid = ctype_digit((string) ($row['numara_id'] ?? '')) ? (int) $row['numara_id'] : 0;
        $mevcut = $nid > 0 ? $db->fetch('SELECT n.*, k.ad AS kurum_ad FROM kurum_numaralari n JOIN kurumlar k ON k.id = n.kurum_id WHERE n.id = ?', [$nid]) : null;
        $kurumlar = $db->fetchAll('SELECT id, ad, ilce, tur FROM kurumlar ORDER BY ad');
        $this->view('admin/kurum-talepleri/show', ['t' => $row, 'error' => $error, 'hata' => $hata, 'numaralar' => $numaralar, 'mevcut' => $mevcut, 'kurumlar' => $kurumlar]);
    }

    /** 90 günden eski reddedilmiş talepleri kalıcı siler (düğme onaylı: data-confirm). */
    public function cleanup(Request $req): void
    {
        $this->requirePermission('icerik');
        $n = KurumTalep::eskiReddedilenleriSil(Database::instance(), 90);
        Audit::log('kurum_talep_temizle', $n . ' reddedilmiş talep silindi (90 günden eski)');
        $this->flash('success', $n . ' eski reddedilmiş talep silindi.');
        $this->redirect(admin_path('kurum-talepleri?durum=reddedildi'));
    }
}
