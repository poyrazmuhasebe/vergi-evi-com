<?php
declare(strict_types=1);

namespace App\Controllers\Admin;

use App\Core\AdminListe;
use App\Core\Audit;
use App\Core\Cache;
use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Settings;
use App\Core\Tax;
use App\Core\WhatsApp;
use App\Core\YilDevri;

/**
 * Genel site ayarları. Ayar tanımları (etiket, tür, grup) settings tablosundadır;
 * yeni ayar eklemek için tabloya satır eklemek yeterlidir.
 * stype: text | textarea | color | email | url | bool | code | select:a,b,c
 */
final class SettingsController extends AdminController
{
    private const GROUP_LABELS = [
        'genel' => 'Genel',
        'parametreler' => 'Yıllık Parametreler',
        'iletisim' => 'İletişim',
        'yasal' => 'Yasal / Veri Sorumlusu',
        'tasarim' => 'Renk ve Yazı Tipi',
        'analitik' => 'Analitik ve Doğrulama',
        'earsiv' => 'e-Arşiv Aracı',
        'izleme' => 'İzleme ve Uyarılar',
    ];

    public function index(Request $req): void
    {
        $this->requirePermission('ayar');
        $db = Database::instance();
        $rows = $db->fetchAll("SELECT * FROM settings WHERE label <> '' ORDER BY sgroup, sort_order, skey");

        if ($req->isPost()) {
            $errors = [];
            $changed = [];
            $posted = is_array($_POST['s'] ?? null) ? $_POST['s'] : [];
            $eskiYil = Tax::baseYear();
            $yeniYil = null;
            // Yıl devri: aynı istekte temel değeri değişen parametreler taşınmaz (YilDevri); engel önceden denetlenir.
            $degisecek = [];
            foreach ($rows as $r) {
                if ($r['sgroup'] === 'parametreler' && array_key_exists($r['skey'], $posted) && self::normalizeValue($r, $posted[$r['skey']])[0] !== (string) $r['svalue']) {
                    $degisecek[] = (string) $r['skey'];
                }
            }
            foreach ($rows as $r) {
                $key = $r['skey'];
                // Yalnız formda gönderilen ayarlar işlenir (süzgeçli görünümde gizlenen satırlara — özellikle onay kutularına — dokunulmaz).
                if (!array_key_exists($key, $posted)) {
                    continue;
                }
                [$val, $err] = self::normalizeValue($r, $posted[$key]);
                if ($err !== null) {
                    $errors[] = $err;
                    continue;
                }
                if ($val !== (string) $r['svalue']) {
                    if ($key === 'parametre_yili' && ($engel = self::yilEngeli($eskiYil, $val, $degisecek)) !== null) {
                        $errors[] = $engel;
                        continue;
                    }
                    $db->update('settings', ['svalue' => $val, 'updated_at' => Database::now()], 'skey = :k', ['k' => $key]);
                    $changed[] = $key;
                    if ($key === 'parametre_yili') {
                        $yeniYil = (int) $val;
                    }
                }
            }
            Settings::flush();
            Cache::forget('theme_css');
            if (array_intersect($changed, $degisecek) !== []) {
                Tax::flush();
                Cache::clear();
            }
            $devir = $yeniYil !== null ? self::yilDevri($eskiYil, $yeniYil, $degisecek) : '';
            Audit::log('ayar_kaydet', $changed ? mb_substr('Değişen: ' . implode(', ', $changed), 0, 500) : 'Değişiklik yok');
            $this->flash($errors ? 'error' : 'success', ($errors ? implode(' ', $errors) : 'Ayarlar kaydedildi.') . $devir);
            $this->redirect(admin_path('ayarlar') . self::backQuery($req) . '#' . $req->str('_tab', 'genel'));
        }

        // Arama ve süzgeçler (GET; App\Core\AdminListe): ayar adı / anahtar / grup, grup, yalnız değiştirilmişler
        $f = [
            'q' => AdminListe::q($req),
            'grup' => AdminListe::secim($req, 'grup', array_values(array_unique(array_map(static fn ($r) => (string) $r['sgroup'], $rows)))),
            'degisen' => $req->str('degisen') === '1' ? '1' : '',
        ];
        $hepsi = count($rows);
        $groups = [];
        $degisenSayisi = 0;
        $gorunen = [];
        foreach ($rows as $r) {
            $r['_degisti'] = self::isChanged($r);
            $degisenSayisi += $r['_degisti'] ? 1 : 0;
            if (($f['grup'] !== '' && $r['sgroup'] !== $f['grup']) || ($f['degisen'] === '1' && !$r['_degisti'])) {
                continue;
            }
            $gorunen[] = $r;
        }
        foreach (AdminListe::suz($gorunen, $f['q'], static fn ($r) => [(string) $r['label'], (string) $r['skey'],
            self::GROUP_LABELS[$r['sgroup']] ?? (string) $r['sgroup']]) as $r) {
            $groups[$r['sgroup']][] = $r;
        }
        $this->view('admin/settings', ['groups' => $groups, 'labels' => self::GROUP_LABELS, 'f' => $f, 'hepsi' => $hepsi,
            'bulunan' => array_sum(array_map('count', $groups)), 'degisenSayisi' => $degisenSayisi,
            'tumGruplar' => array_values(array_unique(array_map(static fn ($r) => (string) $r['sgroup'], $rows)))]);
    }

    /**
     * Tek ayarı uygular (satırdaki "Uygula"). Form tüm ayarları taşısa da yalnız _uygula ile adı verilen ayar kaydedilir.
     * JS: fetch (X-Requested-With: fetch) → JSON; JS kapalı: yönlendirme + bildirim.
     */
    public function apply(Request $req): void
    {
        $this->requirePermission('ayar');
        $db = Database::instance();
        $key = $req->str('_uygula');
        $r = $key !== '' ? $db->fetch("SELECT * FROM settings WHERE skey = ? AND label <> ''", [$key]) : null;
        if (!$r) {
            $this->respond($req, false, 'Ayar bulunamadı.', null, 404);
        }
        $posted = is_array($_POST['s'] ?? null) ? $_POST['s'] : [];
        if (!array_key_exists($key, $posted)) {
            $this->respond($req, false, 'Ayar değeri gönderilmedi.', $r, 422);
        }
        [$val, $err] = self::normalizeValue($r, $posted[$key]);
        if ($err !== null) {
            $this->respond($req, false, $err, $r, 422);
        }
        $devir = $this->store($r, $val, 'ayar_uygula', $req);
        $r['svalue'] = $val;
        $this->respond($req, true, '"' . $r['label'] . '" uygulandı.' . $devir, $r);
    }

    /**
     * Ayarı varsayılan değerine döndürür (satırdaki "Varsayılana dön"). Onay adımı: JS window.confirm sonrası onay=1 gönderir;
     * JS kapalıyken önce onay sayfası gösterilir (eski ve varsayılan değerle), oradaki form onay=1 ile gönderir.
     */
    public function resetDefault(Request $req): void
    {
        $this->requirePermission('ayar');
        $db = Database::instance();
        $key = $req->str('_varsayilan');
        $r = $key !== '' ? $db->fetch("SELECT * FROM settings WHERE skey = ? AND label <> ''", [$key]) : null;
        if (!$r) {
            $this->respond($req, false, 'Ayar bulunamadı.', null, 404);
        }
        if (!array_key_exists('default_value', $r) || $r['default_value'] === null) {
            $this->respond($req, false, 'Bu ayar için tanımlı bir varsayılan değer yok.', $r, 422);
        }
        if (!self::isChanged($r)) {
            $this->respond($req, true, '"' . $r['label'] . '" zaten varsayılan değerinde.', $r);
        }
        if ($req->str('onay') !== '1') {
            if ($req->isAjax()) {
                $this->respond($req, false, 'Onay gerekli.', $r, 422);
            }
            $this->view('admin/settings-varsayilan', ['r' => $r, 'labels' => self::GROUP_LABELS, 'geri' => self::backQuery($req)]);
            return;
        }
        $devir = $this->store($r, (string) $r['default_value'], 'ayar_varsayilan', $req);
        $r['svalue'] = (string) $r['default_value'];
        $this->respond($req, true, '"' . $r['label'] . '" varsayılan değerine döndürüldü.' . $devir, $r);
    }

    /**
     * Değeri yazar, önbellekleri temizler, işlem kaydına eski → yeni (hassas ayarda maskeli) yazar.
     * parametre_yili ilerliyorsa yıl devri koruması (App\Core\YilDevri) çalışır; engel varsa yazmadan 409 döner. @return string yıl devri notu
     */
    private function store(array $r, string $val, string $action, Request $req): string
    {
        $old = (string) $r['svalue'];
        $eskiYil = Tax::baseYear();
        if ($r['skey'] === 'parametre_yili' && $val !== $old && ($engel = self::yilEngeli($eskiYil, $val)) !== null) {
            $this->respond($req, false, $engel, $r, 409);
        }
        if ($val !== $old) {
            Database::instance()->update('settings', ['svalue' => $val, 'updated_at' => Database::now()], 'skey = :k', ['k' => $r['skey']]);
            Settings::flush();
            Cache::forget('theme_css');
            if ($r['sgroup'] === 'parametreler') {
                \App\Core\Tax::flush();
                Cache::clear();
            }
        }
        $fmt = static fn (string $v): string => self::isSensitive((string) $r['skey']) ? ($v === '' ? '(boş)' : '•••• (gizli)')
            : ($v === '' ? '(boş)' : '"' . mb_substr(str_replace(["\r", "\n"], ' ', $v), 0, 150) . (mb_strlen($v) > 150 ? '…' : '') . '"');
        Audit::log($action, mb_substr($r['skey'] . ': ' . $fmt($old) . ' → ' . $fmt($val), 0, 500));
        return $r['skey'] === 'parametre_yili' && $val !== $old ? self::yilDevri($eskiYil, (int) $val) : '';
    }

    /** parametre_yili ilerletilirken yıl devri engeli (YilDevri::engel); değer yıl değilse ya da ilerlemiyorsa null. */
    private static function yilEngeli(int $eskiYil, string $val, array $atla = []): ?string
    {
        return preg_match('/^\d{4}$/', trim($val)) && (int) $val > $eskiYil ? YilDevri::engel($eskiYil, (int) $val, $atla) : null;
    }

    /** Yıl devri taşıması; kullanıcıya gösterilecek not ('' = taşınacak bir şey yok). */
    private static function yilDevri(int $eskiYil, int $yeniYil, array $atla = []): string
    {
        if ($yeniYil <= $eskiYil) {
            return '';
        }
        $liste = YilDevri::tasi($eskiYil, $yeniYil, $atla);
        return $liste === [] ? '' : ' Yıl devri: önceki yılda yürürlüğe giren ' . count($liste) . ' dönemli değer, kaybolmaması için '
            . tr_date(sprintf('%04d-01-01', $yeniYil)) . ' tarihli döneme taşındı (Parametre dönemleri): ' . YilDevri::ozet($liste) . '.';
    }

    /** JSON (fetch) ya da bildirim + yönlendirme. */
    private function respond(Request $req, bool $ok, string $message, ?array $r, int $status = 200): never
    {
        if ($req->isAjax()) {
            $out = ['ok' => $ok, 'message' => $message];
            if ($r) {
                $out += ['key' => $r['skey'], 'value' => (string) $r['svalue'], 'default' => $r['default_value'] ?? null, 'changed' => self::isChanged($r)];
            }
            Response::json($out, $ok ? 200 : $status);
        }
        $this->flash($ok ? 'success' : 'error', $message);
        $this->redirect(admin_path('ayarlar') . self::backQuery($req) . ($r ? '#' . $r['sgroup'] : ''));
    }

    /** Süzgeçli sayfaya geri dönüş için güvenli sorgu dizgisi (_geri; yalnız q, grup, degisen). */
    private static function backQuery(Request $req): string
    {
        parse_str($req->str('_geri'), $g);
        $p = array_filter(['q' => is_string($g['q'] ?? null) ? mb_substr($g['q'], 0, 80) : '', 'grup' => is_string($g['grup'] ?? null) ? preg_replace('/[^a-z_]/', '', $g['grup']) : '',
            'degisen' => ($g['degisen'] ?? '') === '1' ? '1' : ''], static fn ($v) => $v !== '' && $v !== null);
        return $p ? '?' . http_build_query($p, '', '&', PHP_QUERY_RFC3986) : '';
    }

    /** Ayar varsayılandan farklı mı? (default_value NULL → bilinmiyor, değiştirilmiş sayılmaz) */
    public static function isChanged(array $r): bool
    {
        return isset($r['default_value']) && $r['default_value'] !== null && (string) $r['svalue'] !== (string) $r['default_value'];
    }

    /** İşlem kaydında değeri maskelenecek ayarlar (kişisel veri, iletişim, kod/doğrulama, parola/anahtar). */
    public static function isSensitive(string $key): bool
    {
        return (bool) preg_match('/(sifre|parola|password|pass|secret|token|anahtar|api|smtp|dkim|contact_|whatsapp_numara|^vs_|_code$|verification|_eposta$)/i', $key);
    }

    /**
     * Gönderilen değeri ayar türüne göre biçimlendirir ve doğrular.
     * @return array{0: string, 1: ?string} [değer, hata iletisi]
     */
    private static function normalizeValue(array $r, mixed $posted): array
    {
        $key = (string) $r['skey'];
        if ($r['stype'] === 'bool') {
            return [self::bool(is_string($posted) ? $posted : '0') ? '1' : '0', null];
        }
        $val = is_string($posted) ? str_replace("\r", '', $posted) : (string) $r['svalue'];
        if ($r['stype'] === 'color' && $val !== '' && !preg_match('/^#[0-9a-f]{6}$/i', $val)) {
            return [$val, $r['label'] . ': geçerli bir HEX renk girin (#1a2b3c).'];
        }
        if ($key === 'whatsapp_numara') {
            $val = WhatsApp::normalize($val);
            if ($val !== '' && !WhatsApp::isValid($val)) {
                return [$val, $r['label'] . ': numarayı ülke koduyla ve yalnız rakamla girin (ör. 905xxxxxxxxx).'];
            }
        }
        if ($r['stype'] === 'email' && $val !== '' && !filter_var($val, FILTER_VALIDATE_EMAIL)) {
            return [$val, $r['label'] . ': geçerli bir e-posta girin.'];
        }
        if (str_starts_with((string) $r['stype'], 'select:') && !in_array($val, explode(',', substr((string) $r['stype'], 7)), true)) {
            return [$val, $r['label'] . ': listeden bir seçenek seçin.'];
        }
        return [$val, null];
    }

    public function clearCache(Request $req): void
    {
        $this->requirePermission('ayar');
        Cache::clear();
        Audit::log('onbellek_temizle');
        $this->flash('success', 'Önbellek temizlendi.');
        $this->redirect(admin_path());
    }
}
