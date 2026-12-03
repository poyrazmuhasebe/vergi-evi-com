<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Database;
use App\Core\Request;

/** Yönetim → Hata bildirimleri: ziyaretçilerin /hata-bildir formundan gönderdiği kayıtlar. */
final class HataBildirimleriController extends AdminController
{
    /** Metin aramasında taranan en çok aday kayıt (en yeniler; AdminListe::sqlSuz). */
    public const ARAMA_SINIRI = 5000;
    public const DURUMLAR = ['yeni' => 'Yeni', 'inceleniyor' => 'İnceleniyor', 'duzeltildi' => 'Düzeltildi', 'gecersiz' => 'Geçersiz / yinelenen'];

    public function index(Request $req): void
    {
        $this->requirePermission('icerik');
        // Süzgeçler (GET; App\Core\AdminListe): durum, tarih aralığı, metin (açıklama/sayfa/e-posta/not)
        $f = [
            'durum' => AdminListe::secim($req, 'durum', self::DURUMLAR),
            'q' => AdminListe::q($req),
            'bas' => AdminListe::tarih($req, 'bas'),
            'bit' => AdminListe::tarih($req, 'bit'),
        ];
        $durum = $f['durum'];
        $db = Database::instance();
        $where = [];
        $params = [];
        if ($durum !== '') {
            $where[] = 'durum = ?';
            $params[] = $durum;
        }
        if ($f['bas'] !== '') {
            $where[] = 'created_at >= ?';
            $params[] = $f['bas'] . ' 00:00:00';
        }
        if ($f['bit'] !== '') {
            $where[] = 'created_at <= ?';
            $params[] = $f['bit'] . ' 23:59:59';
        }
        $getir = static fn (string $ek, array $ekP, int $sinir = 0): array => $db->fetchAll('SELECT * FROM hata_bildirimleri'
            . (($w = array_merge($where, $ek !== '' ? [$ek] : [])) ? ' WHERE ' . implode(' AND ', $w) : '') . ' ORDER BY created_at DESC, id DESC'
            . ($sinir > 0 ? ' LIMIT ' . $sinir : ''), array_merge($params, $ekP));
        $kesik = false;
        if ($f['q'] === '') {
            $rows = $getir('', []);
        } else {
            // Herkese açık formdan büyüyebilen tablo: SQL ön süzgeç + PHP akıllı son süzgeç (AdminListe::sqlSuz); sayfalama PHP'de
            ['rows' => $rows, 'kesik' => $kesik] = AdminListe::sqlSuz($f['q'], "CONCAT_WS(' ', aciklama, sayfa, eposta, yonetici_notu, CONCAT('#', id))",
                $getir, static fn ($r) => [(string) $r['aciklama'], (string) $r['sayfa'], (string) $r['eposta'], (string) $r['yonetici_notu'], '#' . $r['id']], self::ARAMA_SINIRI);
        }
        $s = AdminListe::sayfala($rows, $req, 25);
        $rows = $s['rows'];
        $sayilar = [];
        foreach ($db->fetchAll('SELECT durum, COUNT(*) AS n FROM hata_bildirimleri GROUP BY durum') as $r) {
            $sayilar[$r['durum']] = (int) $r['n'];
        }
        $this->view('admin/hata-bildirimleri', ['rows' => $rows, 'durum' => $durum, 'sayilar' => $sayilar, 'f' => $f + ['sayfa' => $s['sayfa']], 'liste' => $s + ['kesik' => $kesik]]);
    }

    public function update(Request $req, string $id): void
    {
        $this->requirePermission('icerik');
        $db = Database::instance();
        $row = $db->fetch('SELECT id FROM hata_bildirimleri WHERE id = ?', [(int) $id]);
        if (!$row) {
            $this->flash('error', 'Kayıt bulunamadı.');
            $this->redirect(admin_path('hata-bildirimleri'));
        }
        if ($req->str('_action') === 'delete') {
            $db->delete('hata_bildirimleri', 'id = ?', [(int) $id]);
            Audit::log('hata_bildirimi_sil', '#' . (int) $id);
            $this->flash('success', 'Bildirim silindi.');
        } else {
            $durum = array_key_exists($req->str('durum'), self::DURUMLAR) ? $req->str('durum') : 'yeni';
            $db->update('hata_bildirimleri', ['durum' => $durum, 'yonetici_notu' => mb_substr($req->str('yonetici_notu'), 0, 500), 'updated_at' => Database::now()],
                'id = :id', ['id' => (int) $id]);
            Audit::log('hata_bildirimi_guncelle', '#' . (int) $id . ' → ' . $durum);
            $this->flash('success', 'Bildirim güncellendi.');
        }
        // Süzgeçli listeye geri dönüş: "geri" eskiden yalnız durum adıydı; artık süzgeç sorgu dizgisi de olabilir.
        $geri = $req->str('geri');
        $qs = array_key_exists($geri, self::DURUMLAR) ? 'durum=' . $geri : (preg_match('/^[A-Za-z0-9%=&._~+\-]{1,400}$/', $geri) ? $geri : '');
        $this->redirect(admin_path('hata-bildirimleri') . ($qs !== '' ? '?' . $qs : ''));
    }
}
