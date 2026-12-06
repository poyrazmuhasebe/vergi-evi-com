<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\Database;
use App\Core\Request;

final class DashboardController extends AdminController
{
    public function index(Request $req): void
    {
        $db = Database::instance();
        $stats = [
            'tools_active' => (int) $db->value('SELECT COUNT(*) FROM tools WHERE is_active = 1'),
            'tools_total'  => (int) $db->value('SELECT COUNT(*) FROM tools'),
            'categories'   => (int) $db->value('SELECT COUNT(*) FROM tool_categories WHERE is_active = 1'),
            'pages'        => (int) $db->value('SELECT COUNT(*) FROM pages'),
            'media_custom' => (int) $db->value("SELECT COUNT(*) FROM media WHERE file_path <> ''"),
            'media_total'  => (int) $db->value('SELECT COUNT(*) FROM media'),
            'seo_missing'  => (int) $db->value(
                "SELECT COUNT(*) FROM tools t WHERE t.is_active = 1 AND NOT EXISTS (SELECT 1 FROM seo_meta s WHERE s.route_key = " .
                ($db->driver() === 'sqlite' ? "'tool:' || t.slug" : "CONCAT('tool:', t.slug)") . " AND s.title <> '')"
            ),
        ];
        try {
            $stats['hata_yeni'] = (int) $db->value("SELECT COUNT(*) FROM hata_bildirimleri WHERE durum = 'yeni'");
        } catch (\Throwable) {
            $stats['hata_yeni'] = 0; // tablo henüz yok (veritabanı güncellemesi bekleniyor)
        }
        $stats['talep_bekleyen'] = \App\Core\KurumTalep::bekleyenSayisi($db);
        $logs = $db->fetchAll('SELECT l.*, a.username FROM audit_log l LEFT JOIN admins a ON a.id = l.admin_id ORDER BY l.id DESC LIMIT 12');
        $isAdmin = (\App\Core\Auth::user()['role'] ?? '') === 'admin';
        // Otomatik güncelleme özet kutusu (İP-7): yalnız 'parametre' izni olana; tablolar yoksa gösterilmez
        $og = null;
        if (\App\Core\Yetki::izinVar(\App\Core\Auth::user(), 'parametre') && \App\Core\Guncelleme\NotDeposu::tabloHazir()) {
            try {
                $og = \App\Core\Guncelleme\NotDeposu::ozetKutusu() + ['aktif' => \App\Core\Guncelleme\Yonetici::aktifMi()];
            } catch (\Throwable) {
                $og = null;
            }
        }
        $this->view('admin/dashboard', [
            'stats' => $stats,
            'logs' => $logs,
            'health' => $isAdmin ? \App\Core\Health::checks() : [],
            'errors7' => $isAdmin ? \App\Core\Health::recentErrorCount() : 0,
            'isAdmin' => $isAdmin,
            'og' => $og,
        ]);
    }
}
