<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Request;
use App\Core\Tax;

/**
 * Yönetim → Parametre dönemleri (Faz 2.1). Site Ayarları → Yıllık Parametreler "temel" (bugün geçerli) değerleri tutar;
 * bu ekran ileri tarihli değerleri (ör. 1 Ocak 2027) taslak olarak girip tek tıkla yayına almayı sağlar.
 * Boş bırakılan alan dönemli değer oluşturmaz: o parametre temel değerinden devam eder.
 */
final class ParamsController extends AdminController
{
    public function index(Request $req): void
    {
        $this->requirePermission('parametre');
        $db = Database::instance();
        $keys = $db->fetchAll("SELECT skey, svalue, label FROM settings WHERE sgroup = 'parametreler' ORDER BY sort_order, skey");
        $rows = $db->fetchAll('SELECT skey, valid_from, svalue, status, note FROM param_values ORDER BY valid_from');
        $periods = [];
        foreach ($rows as $r) {
            $d = substr((string) $r['valid_from'], 0, 10);
            $periods[$d]['values'][$r['skey']] = (string) $r['svalue'];
            $periods[$d]['status'] = $r['status'];
            if ($r['skey'] === 'parametre_yili') {
                $periods[$d]['note'] = (string) $r['note'];
            }
        }
        ksort($periods);
        // Arama ve süzgeç (GET; App\Core\AdminListe): parametre adı/anahtarı; yalnız dönemde değeri girilenler
        $f = ['q' => AdminListe::q($req), 'dolu' => $req->str('dolu') === '1' ? '1' : ''];
        $this->view('admin/params', ['keys' => $keys, 'periods' => $periods, 'baseYear' => Tax::baseYear(), 'f' => $f]);
    }

    /**
     * Tek parametreyi uygular (dönem tablosundaki satır "Uygula" düğmesi). Form tüm değerleri taşısa da yalnız _uygula ile
     * adı verilen parametre kaydedilir; boş değer dönemli değeri siler (temel değere dönülür). fetch → JSON.
     */
    public function applyOne(Request $req): void
    {
        $this->requirePermission('parametre');
        [$date, $status, $k] = $this->target($req, $req->str('_uygula'));
        $vals = (array) $req->input('v', []);
        $raw = is_string($vals[$k['skey']] ?? null) ? trim(str_replace("\r", '', $vals[$k['skey']])) : null;
        if ($raw === null) {
            $this->answer($req, false, 'Değer gönderilmedi.', $date, $k, 422);
        }
        $err = $raw === '' ? null : self::validate((string) $k['svalue'], $raw, (string) $k['skey']);
        if ($err !== null) {
            $this->answer($req, false, ($k['label'] ?: $k['skey']) . ': ' . $err, $date, $k, 422);
        }
        $db = Database::instance();
        $old = (string) $db->value('SELECT svalue FROM param_values WHERE skey = ? AND valid_from = ?', [$k['skey'], $date]);
        $new = $raw === '' ? '' : self::normalize((string) $k['svalue'], $raw);
        $db->transaction(static function () use ($db, $k, $date, $new, $status): void {
            $db->delete('param_values', 'skey = ? AND valid_from = ?', [$k['skey'], $date]);
            if ($new !== '') {
                $db->insert('param_values', ['skey' => $k['skey'], 'valid_from' => $date, 'svalue' => $new, 'status' => $status, 'note' => '', 'updated_at' => Database::now()]);
            }
        });
        self::flushAll();
        Audit::log('parametre_uygula', mb_substr($date . ' ' . $k['skey'] . ': ' . self::auditVal($old) . ' → ' . self::auditVal($new), 0, 500));
        $this->answer($req, true, ($k['label'] ?: $k['skey']) . ($new === '' ? ': dönem değeri kaldırıldı, temel değer kullanılır.' : ' uygulandı.'), $date, $k);
    }

    /** Dönemdeki değeri siler: parametre varsayılana (temel yıl değerine) döner. Onay: JS confirm → onay=1; JS yokken onay sayfası. */
    public function resetOne(Request $req): void
    {
        $this->requirePermission('parametre');
        [$date, , $k] = $this->target($req, $req->str('_varsayilan'));
        $db = Database::instance();
        $old = $db->value('SELECT svalue FROM param_values WHERE skey = ? AND valid_from = ?', [$k['skey'], $date]);
        if ($old === null || $old === false) {
            $this->answer($req, true, ($k['label'] ?: $k['skey']) . ' bu dönemde zaten temel değeri kullanıyor.', $date, $k);
        }
        if ($req->str('onay') !== '1') {
            if ($req->isAjax()) {
                $this->answer($req, false, 'Onay gerekli.', $date, $k, 422);
            }
            $this->view('admin/params-varsayilan', ['k' => $k, 'date' => $date, 'cur' => (string) $old]);
            return;
        }
        $db->delete('param_values', 'skey = ? AND valid_from = ?', [$k['skey'], $date]);
        self::flushAll();
        Audit::log('parametre_varsayilan', mb_substr($date . ' ' . $k['skey'] . ': ' . self::auditVal((string) $old) . ' → (temel değer)', 0, 500));
        $this->answer($req, true, ($k['label'] ?: $k['skey']) . ' varsayılana (temel değere) döndürüldü.', $date, $k);
    }

    /** @return array{0: string, 1: string, 2: array} [dönem tarihi, dönem durumu, parametre satırı] */
    private function target(Request $req, string $key): array
    {
        $date = self::normDate($req->str('valid_from'));
        $db = Database::instance();
        $status = $date !== '' ? $db->value('SELECT status FROM param_values WHERE valid_from = ? AND skey = ?', [$date, 'parametre_yili']) : null;
        $k = $key !== '' && $key !== 'parametre_yili' ? $db->fetch("SELECT skey, svalue, label FROM settings WHERE sgroup = 'parametreler' AND skey = ?", [$key]) : null;
        if (!$status || !$k) {
            $this->answer($req, false, !$status ? 'Dönem bulunamadı.' : 'Parametre bulunamadı.', $date, null, 404);
        }
        return [$date, (string) $status, $k];
    }

    private function answer(Request $req, bool $ok, string $message, string $date, ?array $k, int $code = 200): never
    {
        if ($req->isAjax()) {
            $out = ['ok' => $ok, 'message' => $message];
            if ($k) {
                $v = Database::instance()->value('SELECT svalue FROM param_values WHERE skey = ? AND valid_from = ?', [$k['skey'], $date]);
                $out += ['key' => $k['skey'], 'value' => $v === null || $v === false ? '' : (string) $v, 'set' => !($v === null || $v === false), 'default' => (string) $k['svalue']];
            }
            \App\Core\Response::json($out, $ok ? 200 : $code);
        }
        $this->flash($ok ? 'success' : 'error', $message);
        $this->redirect(admin_path('parametreler') . ($date !== '' ? '#d' . $date : ''));
    }

    private static function auditVal(string $v): string
    {
        return $v === '' ? '(boş)' : '"' . mb_substr(str_replace("\n", ' ', $v), 0, 150) . (mb_strlen($v) > 150 ? '…' : '') . '"';
    }

    /** Yeni dönem: yalnızca dönem yılını (parametre_yili) taslak olarak oluşturur; değerler sonra girilir. */
    public function create(Request $req): void
    {
        $this->requirePermission('parametre');
        $date = $req->str('valid_from');
        if (!self::validDate($date)) {
            $this->flash('error', 'Geçerli bir yürürlük tarihi girin (GG.AA.YYYY ya da YYYY-AA-GG).');
            $this->redirect(admin_path('parametreler'));
        }
        $date = self::normDate($date);
        $db = Database::instance();
        if ($db->value('SELECT 1 FROM param_values WHERE valid_from = ?', [$date])) {
            $this->flash('error', 'Bu yürürlük tarihli dönem zaten var.');
            $this->redirect(admin_path('parametreler'));
        }
        $db->insert('param_values', ['skey' => 'parametre_yili', 'valid_from' => $date, 'svalue' => substr($date, 0, 4),
            'status' => 'taslak', 'note' => mb_substr($req->str('note'), 0, 255), 'updated_at' => Database::now()]);
        Audit::log('parametre_donem', 'Dönem eklendi: ' . $date);
        $this->flash('success', 'Taslak dönem eklendi. Değerleri girip kaydedin; hazır olunca "Yayına al" ile sitede kullanılmaya başlar.');
        $this->redirect(admin_path('parametreler') . '#d' . $date);
    }

    public function save(Request $req): void
    {
        $this->requirePermission('parametre');
        $date = self::normDate($req->str('valid_from'));
        $db = Database::instance();
        $status = $db->value('SELECT status FROM param_values WHERE valid_from = ? AND skey = ?', [$date, 'parametre_yili']);
        if (!$status) {
            $this->flash('error', 'Dönem bulunamadı.');
            $this->redirect(admin_path('parametreler'));
        }
        $base = [];
        foreach ($db->fetchAll("SELECT skey, svalue, label FROM settings WHERE sgroup = 'parametreler'") as $k) {
            $base[$k['skey']] = $k;
        }
        $errors = [];
        $vals = (array) $req->input('v', []);
        $db->transaction(function () use ($db, $date, $status, $base, $vals, &$errors): void {
            foreach ($base as $key => $k) {
                if ($key === 'parametre_yili' || !array_key_exists($key, $vals)) {
                    continue;
                }
                $raw = is_string($vals[$key]) ? trim(str_replace("\r", '', $vals[$key])) : '';
                $err = $raw === '' ? null : self::validate((string) $k['svalue'], $raw, (string) $key);
                if ($err !== null) {
                    $errors[] = ($k['label'] ?: $key) . ': ' . $err;
                    continue;
                }
                $db->delete('param_values', 'skey = ? AND valid_from = ?', [$key, $date]);
                if ($raw !== '') {
                    $db->insert('param_values', ['skey' => $key, 'valid_from' => $date, 'svalue' => self::normalize((string) $k['svalue'], $raw),
                        'status' => $status, 'note' => '', 'updated_at' => Database::now()]);
                }
            }
            $db->update('param_values', ['note' => mb_substr((string) ($_POST['note'] ?? ''), 0, 255), 'updated_at' => Database::now()],
                'skey = :k AND valid_from = :d', ['k' => 'parametre_yili', 'd' => $date]);
        });
        self::flushAll();
        Audit::log('parametre_kaydet', $date . ($errors ? ' (hatalı alanlar atlandı)' : ''));
        $this->flash($errors ? 'error' : 'success', $errors ? 'Kaydedildi; şu alanlar hatalı olduğu için atlandı: ' . implode(' ', $errors) : 'Dönem değerleri kaydedildi.');
        $this->redirect(admin_path('parametreler') . '#d' . $date);
    }

    /** Dönemi yayına alır / taslağa döndürür. */
    public function status(Request $req): void
    {
        $this->requirePermission('parametre');
        $date = self::normDate($req->str('valid_from'));
        $to = $req->str('durum') === 'yayinda' ? 'yayinda' : 'taslak';
        $n = Database::instance()->update('param_values', ['status' => $to, 'updated_at' => Database::now()], 'valid_from = :d', ['d' => $date]);
        self::flushAll();
        Audit::log('parametre_durum', $date . ' → ' . $to);
        $this->flash('success', $n ? ($to === 'yayinda' ? 'Dönem yayına alındı; araçlar ve oran sayfaları bu değerleri kullanıyor.' : 'Dönem taslağa alındı.') : 'Dönem bulunamadı.');
        $this->redirect(admin_path('parametreler') . '#d' . $date);
    }

    public function delete(Request $req): void
    {
        $this->requirePermission('parametre');
        $date = self::normDate($req->str('valid_from'));
        $db = Database::instance();
        if ($db->value("SELECT 1 FROM param_values WHERE valid_from = ? AND status = 'yayinda'", [$date])) {
            $this->flash('error', 'Yayındaki dönem silinemez; önce taslağa alın.');
            $this->redirect(admin_path('parametreler'));
        }
        $db->delete('param_values', 'valid_from = ?', [$date]);
        self::flushAll();
        Audit::log('parametre_donem_sil', $date);
        $this->flash('success', 'Taslak dönem silindi.');
        $this->redirect(admin_path('parametreler'));
    }

    private static function flushAll(): void
    {
        Tax::flush();
        Cache::clear();
    }

    private static function validDate(string $s): bool
    {
        $d = self::normDate($s);
        $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $d);
        return $dt !== false && $dt->format('Y-m-d') === $d && (int) substr($d, 0, 4) >= 2000 && (int) substr($d, 0, 4) <= 2100;
    }

    private static function normDate(string $s): string
    {
        $s = trim($s);
        if (preg_match('/^(\d{2})\.(\d{2})\.(\d{4})$/', $s, $m)) {
            return $m[3] . '-' . $m[2] . '-' . $m[1];
        }
        return preg_match('/^\d{4}-\d{2}-\d{2}$/', $s) ? $s : '';
    }

    /** Temel değerin biçimine göre doğrulama: sayı → sayı, JSON → geçerli JSON (tarife → tarife yapısı), tarih → gerçek tarih. */
    public static function validate(string $base, string $v, string $key = ''): ?string
    {
        $b = trim($base);
        if ($b !== '' && ($b[0] === '[' || $b[0] === '{')) {
            $data = json_decode($v, true);
            if (json_last_error() !== JSON_ERROR_NONE) {
                return 'geçerli JSON değil (' . json_last_error_msg() . ').';
            }
            if (str_starts_with($key, 'gv_tarife_')) {
                return self::validateTariff($data);
            }
            // Diğer JSON'larda en az temel değerin üst düzey türü (dizi/nesne) korunmalı
            $baseData = json_decode($b, true);
            if (is_array($baseData) && (!is_array($data) || array_is_list($baseData) !== array_is_list($data) || $data === [])) {
                return 'yapı temel değerle uyumlu değil (aynı biçimde, boş olmayan bir ' . (array_is_list($baseData) ? 'dizi' : 'nesne') . ' girin).';
            }
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $b)) {
            $dt = \DateTimeImmutable::createFromFormat('!Y-m-d', $v);
            return $dt !== false && $dt->format('Y-m-d') === $v ? null : 'geçerli bir tarih girin (YYYY-AA-GG).';
        }
        if (preg_match('/^-?\d+([.,]\d+)?$/', $b)) {
            return preg_match('/^-?\d+([.,]\d+)?$/', $v) ? null : 'sayı girin (binlik ayırıcı kullanmayın; ondalık için nokta ya da virgül).';
        }
        return null;
    }

    /** GV tarifesi: [[üst_sınır, oran], …, [null, oran]] — sınırlar artan, oranlar 0–100, son satır null. */
    private static function validateTariff(mixed $t): ?string
    {
        if (!is_array($t) || !array_is_list($t) || count($t) < 2) {
            return 'tarife en az iki dilimli bir dizi olmalı: [[190000,15], …, [null,40]].';
        }
        $prev = 0.0;
        foreach ($t as $i => $row) {
            if (!is_array($row) || count($row) !== 2 || !is_numeric($row[1]) || $row[1] < 0 || $row[1] > 100) {
                return ($i + 1) . '. dilim [üst sınır, oran] biçiminde olmalı (oran 0–100).';
            }
            $last = $i === count($t) - 1;
            if ($last ? $row[0] !== null : (!is_numeric($row[0]) || (float) $row[0] <= $prev)) {
                return $last ? 'son dilimin üst sınırı null olmalı.' : ($i + 1) . '. dilimin üst sınırı bir öncekinden büyük bir sayı olmalı.';
            }
            $prev = $last ? $prev : (float) $row[0];
        }
        return null;
    }

    public static function normalize(string $base, string $v): string
    {
        return preg_match('/^-?\d+([.,]\d+)?$/', trim($base)) ? str_replace(',', '.', $v) : $v;
    }
}
