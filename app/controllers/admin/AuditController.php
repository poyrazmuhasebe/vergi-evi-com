<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Auth;
use App\Core\Database;
use App\Core\IslemKaydi;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;

/**
 * Yönetim → İşlem kaydı (audit_log): yönetici, işlem, hızlı tarih aralığı (bugün / 1 hafta / 1 ay / 3 ay / tümü) ya da
 * özel tarih aralığı ve metin araması (ayrıntı + hedef) ile süzgeçli, sayfalı liste. Her kayıtta hedef, eski→yeni
 * değişiklik özeti (hassas değerler maskeli), IP ve tarayıcı özeti. İzin: islem_kaydi (yalnız tam yönetici).
 * CSV dışa aktarma ve saklama süresi ayarı (audit_saklama_gun; app/cli/bakim.php uygular) yalnız tam yönetici.
 */
final class AuditController extends AdminController
{
    public const PER_PAGE = 50;
    public const CSV_MAX = 50000;
    /** Metin aramasında taranan en çok aday (en yeni kayıtlar; ölçüm: docs/planlar/dalga-aa.md §E). */
    public const ARAMA_SINIRI = 20000;
    /** Metin aramasının SQL ön süzgeç ifadesi (ayrıntı + hedef). */
    private const METIN = "CONCAT_WS(' ', l.detail, l.target)";

    public function index(Request $req): void
    {
        $this->requirePermission('islem_kaydi');
        $db = Database::instance();
        $f = self::filters($req);
        $kesik = false;
        $sutunlar = 'SELECT l.id, l.admin_id, l.action, l.detail, l.target, l.changes, l.ip, l.ua, l.created_at, a.username, a.name FROM audit_log l LEFT JOIN admins a ON a.id = l.admin_id';
        if ($f['ara'] === '') {
            [$where, $params] = self::where($f);
            $total = (int) $db->value('SELECT COUNT(*) FROM audit_log l' . $where, $params);
            $pages = max(1, (int) ceil($total / self::PER_PAGE));
            $page = min(max(1, $req->int('sayfa', 1)), $pages);
            $offset = ($page - 1) * self::PER_PAGE;
            // LIMIT/OFFSET tamsayıya zorlanmış değerlerdir (yer tutucu yerine; PDO emüle kapalıyken MariaDB uyumu).
            $rows = $db->fetchAll($sutunlar . $where . ' ORDER BY l.id DESC LIMIT ' . self::PER_PAGE . ' OFFSET ' . (int) $offset, $params);
        } else {
            // Metin araması: SQL ön süzgeç (yalnız id/ayrıntı/hedef) + PHP akıllı son süzgeç; toplam ve sayfa eşleşen kimliklerden
            ['rows' => $esle, 'kesik' => $kesik] = self::ara($f, 'SELECT l.id, l.detail, l.target FROM audit_log l', self::ARAMA_SINIRI);
            $total = count($esle);
            $pages = max(1, (int) ceil($total / self::PER_PAGE));
            $page = min(max(1, $req->int('sayfa', 1)), $pages);
            $ids = array_map(static fn ($r) => (int) $r['id'], array_slice($esle, ($page - 1) * self::PER_PAGE, self::PER_PAGE));
            $rows = $ids ? $db->fetchAll($sutunlar . ' WHERE l.id IN (' . implode(',', array_fill(0, count($ids), '?')) . ') ORDER BY l.id DESC', $ids) : [];
        }
        $this->view('admin/islem-kaydi/index', [
            'kesik' => $kesik,
            'aramaSiniri' => self::ARAMA_SINIRI,
            'rows' => $rows,
            'f' => $f,
            'total' => $total,
            'page' => $page,
            'pages' => $pages,
            'admins' => $db->fetchAll('SELECT id, username, name FROM admins ORDER BY username'),
            'actions' => array_map('strval', array_column($db->fetchAll('SELECT DISTINCT action FROM audit_log ORDER BY action'), 'action')),
            'tamYonetici' => Auth::can('admin'),
            'saklama' => IslemKaydi::saklamaGun(),
            'enEski' => $db->value('SELECT MIN(created_at) FROM audit_log'),
        ]);
    }

    /** CSV dışa aktarma (aynı süzgeçler; en çok CSV_MAX satır). Yalnız tam yönetici. */
    public function export(Request $req): void
    {
        $this->requirePermission('admin');
        $db = Database::instance();
        $f = self::filters($req);
        $secim = 'SELECT l.admin_id, l.action, l.detail, l.target, l.changes, l.ip, l.ua, l.created_at, a.username FROM audit_log l LEFT JOIN admins a ON a.id = l.admin_id';
        if ($f['ara'] === '') {
            [$where, $params] = self::where($f);
            $rows = $db->fetchAll($secim . $where . ' ORDER BY l.id DESC LIMIT ' . self::CSV_MAX, $params);
        } else {
            $rows = self::ara($f, $secim, self::CSV_MAX)['rows'];
        }
        $c = [IslemKaydi::class, 'csvHucre'];
        $out = "\xEF\xBB\xBF" . implode(';', array_map($c, ['Tarih', 'Yönetici', 'İşlem', 'Hedef', 'Ayrıntı', 'Değişiklikler (eski → yeni)', 'IP', 'Tarayıcı'])) . "\r\n";
        foreach ($rows as $l) {
            $deg = implode(' | ', array_map(static fn (array $d): string => $d[0] . ': ' . $d[1] . ' → ' . $d[2], IslemKaydi::degisiklikleriCoz($l['changes'] ?? null)));
            $out .= implode(';', array_map($c, [
                date('d.m.Y H:i:s', (int) strtotime((string) $l['created_at'])),
                $l['username'] !== null ? (string) $l['username'] : ((int) $l['admin_id'] > 0 ? '#' . (int) $l['admin_id'] : '—'),
                (string) $l['action'], (string) $l['target'], (string) $l['detail'], $deg, (string) $l['ip'], (string) $l['ua'],
            ])) . "\r\n";
        }
        Audit::log('islem_kaydi_disa_aktar', count($rows) . ' kayıt CSV olarak indirildi', null, 'işlem kaydı', [['süzgeç', '—', self::filterSummary($f)]]);
        Response::download($out, 'islem-kaydi-' . date('Ymd-His') . '.csv', 'text/csv; charset=UTF-8');
    }

    /** Saklama süresi ayarı (audit_saklama_gun). Yalnız tam yönetici. */
    public function retention(Request $req): void
    {
        $this->requirePermission('admin');
        $v = $req->str('saklama');
        if (!ctype_digit($v) || !array_key_exists((int) $v, IslemKaydi::SAKLAMA_SECENEK)) {
            $this->flash('error', 'Geçersiz saklama süresi.');
            $this->redirect(admin_path('islem-kaydi'));
        }
        $eski = IslemKaydi::saklamaGun();
        $yeni = (int) $v;
        if ($eski !== $yeni) {
            Settings::set('audit_saklama_gun', (string) $yeni);
            Audit::log('ayar', 'İşlem kaydı saklama süresi değişti', null, 'ayar: audit_saklama_gun',
                [['audit_saklama_gun', $eski === 0 ? 'süresiz' : $eski . ' gün', $yeni === 0 ? 'süresiz' : $yeni . ' gün']]);
        }
        $this->flash('success', 'Saklama süresi: ' . IslemKaydi::SAKLAMA_SECENEK[$yeni] . '. Eski kayıtlar saatlik bakım görevinde (app/cli/bakim.php) silinir.');
        $this->redirect(admin_path('islem-kaydi'));
    }

    /** @return array{yonetici: int, islem: string, aralik: string, bas: string, bit: string, ara: string} */
    public static function filters(Request $req): array
    {
        $date = static fn (string $v): string => preg_match('/^\d{4}-\d{2}-\d{2}$/', $v) && checkdate((int) substr($v, 5, 2), (int) substr($v, 8, 2), (int) substr($v, 0, 4)) ? $v : '';
        $islem = $req->str('islem');
        $aralik = $req->str('aralik');
        $bas = $date($req->str('bas'));
        $bit = $date($req->str('bit'));
        if (isset(IslemKaydi::ARALIKLAR[$aralik]) && $aralik !== 'tumu') {
            [$bas, $bit] = IslemKaydi::aralik($aralik);
        } elseif ($aralik === 'tumu') {
            $bas = $bit = '';
        } else {
            $aralik = ($bas !== '' || $bit !== '') ? 'ozel' : 'tumu';
        }
        return [
            'yonetici' => max(0, $req->int('yonetici')),
            'islem' => preg_match('/^[a-z0-9_]{1,60}$/', $islem) ? $islem : '',
            'aralik' => $aralik,
            'bas' => $bas,
            'bit' => $bit,
            'ara' => AdminListe::q($req, 'ara'),
        ];
    }

    /**
     * Süzgeç WHERE'i. $metin: arama sorgusunun SQL ön süzgecini de ekle (üst küme; sayım/test için) — liste ve CSV metinde ara() kullanır.
     * @return array{0: string, 1: array<int, mixed>}
     */
    public static function where(array $f, bool $metin = true): array
    {
        $w = [];
        $p = [];
        if ($f['yonetici'] > 0) {
            $w[] = 'l.admin_id = ?';
            $p[] = $f['yonetici'];
        }
        if ($f['islem'] !== '') {
            $w[] = 'l.action = ?';
            $p[] = $f['islem'];
        }
        if ($f['bas'] !== '') {
            $w[] = 'l.created_at >= ?';
            $p[] = $f['bas'] . ' 00:00:00';
        }
        if ($f['bit'] !== '') {
            $w[] = 'l.created_at <= ?';
            $p[] = $f['bit'] . ' 23:59:59';
        }
        if ($metin && $f['ara'] !== '') {
            // Akıllı aramanın SQL ön süzgeci (üst küme; kesin sonuç ara() içinde AdminListe::suz ile)
            [$k, $kp] = AdminListe::sqlOnSuzgec($f['ara'], self::METIN);
            if ($k !== '') {
                $w[] = $k;
                array_push($p, ...$kp);
            }
        }
        return [$w ? ' WHERE ' . implode(' AND ', $w) : '', $p];
    }

    /**
     * Metin aramalı liste (AdminListe::sqlSuz): $secim ("SELECT … FROM audit_log l …") süzgeçlerle, en yeni önce.
     * @return array{rows: list<array>, kesik: bool}
     */
    private static function ara(array $f, string $secim, int $sinir): array
    {
        $db = Database::instance();
        [$where, $params] = self::where($f, false);
        $getir = static fn (string $ek, array $ekP, int $lim): array => $db->fetchAll($secim
            . ($ek === '' ? $where : ($where === '' ? ' WHERE ' : $where . ' AND ') . $ek) . ' ORDER BY l.id DESC LIMIT ' . $lim, array_merge($params, $ekP));
        return AdminListe::sqlSuz($f['ara'], self::METIN, $getir, static fn ($r) => [(string) $r['detail'], (string) $r['target']], $sinir);
    }

    /** İşlem kaydına yazılan kısa süzgeç özeti. */
    private static function filterSummary(array $f): string
    {
        $s = [];
        foreach (['yonetici' => 'yönetici #', 'islem' => 'işlem ', 'bas' => 'başlangıç ', 'bit' => 'bitiş ', 'ara' => 'arama '] as $k => $etiket) {
            if (!empty($f[$k])) {
                $s[] = $etiket . $f[$k];
            }
        }
        return $s ? implode(', ', $s) : 'tümü';
    }
}
