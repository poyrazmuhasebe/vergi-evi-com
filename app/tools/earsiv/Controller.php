<?php
declare(strict_types=1);

namespace App\Tools\Earsiv;

use App\Core\Logger;
use App\Core\RateLimit;
use App\Core\Request;
use App\Core\Response;
use App\Core\Seo;
use App\Core\Session;
use App\Core\Settings;
use App\Core\View;

/**
 * e-Arşiv Fatura aracı denetleyicisi. Sayfalar SSR, işlemler JSON API ile (fetch + CSRF başlığı).
 * Tüm GİB istekleri sunucu üzerinden gider; şifre yalnızca login isteğinde kullanılır.
 */
final class Controller
{
    /** IP (IPv6'da /64 önek) başına 15 dk'da başarısız GİB girişi. */
    public const LIMIT_IP = 10;
    /** Kullanıcı kodu başına 15 dk'da başarısız GİB girişi. */
    public const LIMIT_CODE = 5;
    /** Kullanıcı kodu başına günde (24 saat) başarısız GİB girişi (güvenlik denetimi D4). */
    public const LIMIT_CODE_DAY = 10;
    /** Site geneli dakikada GİB giriş isteği (denetim O1: 120 → 30; çok IP'li parola püskürtmeye karşı). */
    public const LIMIT_ALL = 30;

    public function __construct(private readonly array $tool)
    {
    }

    /**
     * GİB giriş sınırı anahtarları: [IP (RateLimit::istemci → IPv6 /64), kod 15 dk, kod günlük]. Kullanıcı kodu anahtara açık yazılmaz:
     * app_key ile HMAC'lenir (RateLimit dosya adını ayrıca HMAC'ler; kod hiçbir dosyaya, log'a düz girmez — CLAUDE.md güvenlik kuralları).
     * @return array{0: string, 1: string, 2: string}
     */
    public static function limitKeys(string $ip, string $code): array
    {
        $codeHash = hash_hmac('sha256', 'gib-kod|' . $code, (string) \App\Core\Config::get('app_key', 'x'));
        return ['gib-ip:' . RateLimit::istemci($ip), 'gib-kod:' . $codeHash, 'gib-kod-gun:' . $codeHash];
    }

    private function base(string $sub = ''): string
    {
        return '/araclar/' . $this->tool['slug'] . ($sub !== '' ? '/' . $sub : '');
    }

    private function client(): GibClient
    {
        $mock = (bool) State::get('mock', false);
        $test = (bool) State::get('test', false);
        return new GibClient($test ? GibClient::HOST_TEST : GibClient::HOST_PROD, State::cookieJar(), $mock ? new MockTransport() : null);
    }

    // ================================================================= sayfalar

    /** Ana araç sayfası: giriş yapılmamışsa tanıtım + giriş formu, yapılmışsa panel. */
    public function main(Request $req, array $data): void
    {
        if (State::isLoggedIn()) {
            $this->app('panel', 'Panel', $data);
            return;
        }
        $data['mockForced'] = Settings::get('earsiv_mock', '0') === '1';
        $data['testPortal'] = Settings::get('earsiv_test_mode', '0') === '1';
        $data['notice'] = Settings::get('earsiv_notice');
        $data['msg'] = Session::pullFlash('earsiv_msg');
        $data['base'] = $this->base();
        View::display('tool:earsiv/login', $data);
    }

    public function page(Request $req, string $name, ?string $ettn = null): void
    {
        $pages = [
            'fatura' => 'Fatura oluştur',
            'belgeler' => 'Belgeler',
            'talepler' => 'Gelen iptal/itiraz talepleri',
            'adima-duzenlenen' => 'Adıma düzenlenen belgeler',
            'kullanici-bilgileri' => 'Kullanıcı bilgileri',
            'defterler' => 'Alıcı ve mal/hizmet defteri',
        ];
        if (!isset($pages[$name])) {
            \App\Core\App::notFound();
        }
        if (!State::isLoggedIn()) {
            Response::redirect($this->base());
        }
        $this->app($name, $pages[$name], ['ettn' => $ettn]);
    }

    private function app(string $view, string $title, array $data = []): void
    {
        $seo = Seo::for('tool:' . $this->tool['slug'] . ':app', ['title' => $title . ' · e-Arşiv Fatura']);
        $seo->robots = 'noindex,nofollow';
        header('Cache-Control: no-store');
        [$bas, $bit] = Validator::defaultRange();
        View::display('tool:earsiv/' . $view, $data + [
            'seo' => $seo,
            'tool' => $this->tool,
            'title' => $title,
            'active' => $view,
            'base' => $this->base(),
            'name' => (string) State::get('name', ''),
            'mock' => (bool) State::get('mock', false),
            'userKey' => (string) State::get('userKey', ''),
            'range' => [$bas, $bit],
            'msg' => Session::pullFlash('earsiv_msg'),
        ]);
    }

    // ================================================================= giriş / çıkış

    public function login(Request $req): void
    {
        $code = trim($req->str('kullanici_kodu'));
        $pass = (string) $req->input('sifre', '');
        $mock = Settings::get('earsiv_mock', '0') === '1' || $req->str('mod') === 'deneme';
        $test = !$mock && Settings::get('earsiv_test_mode', '0') === '1';

        // Her hata kısa bir başvuru koduyla gösterilir ve (kimlik bilgisi olmadan) loglanır:
        // kullanıcı ekran mesajını ilettiğinde log satırı kod + saat + iz numarasıyla bulunur.
        $fail = function (string $msg, string $ref, array $ctx = []) use ($mock, $test): never {
            $id = bin2hex(random_bytes(3));
            Logger::info('e-Arşiv giriş başarısız', ['ref' => $ref, 'iz' => $id, 'mock' => $mock, 'test' => $test] + $ctx);
            Session::flash('earsiv_msg', ['type' => 'error', 'text' => $msg, 'ref' => $ref, 'iz' => $id, 'saat' => date('H:i')]);
            Response::redirect($this->base() . '#giris');
        };
        if ($mock && $code === '') {
            $code = 'deneme';
            $pass = $pass !== '' ? $pass : 'deneme';
        }
        if ($code === '' || $pass === '') {
            $fail('Kullanıcı kodu ve şifre zorunludur.', 'FORM-EKSIK');
        }
        if (mb_strlen($code) > 64 || mb_strlen($pass) > 128) {
            $fail('Kullanıcı kodu veya şifre çok uzun.', 'FORM-UZUN');
        }
        // Oturum anahtarı GİB'e gitmeden önce doğrulanır: aksi halde GİB'de açılan oturum sitede başlatılamaz
        // ve GİB tarafında askıda kalır.
        if (!\App\Core\Crypto::appKeyValid((string) \App\Core\Config::get('app_key', ''))) {
            Logger::error('e-Arşiv: config.php app_key geçersiz; GİB girişi yapılamaz.');
            $fail('Oturum başlatılamadı: site yapılandırmasında (app_key) sorun var. Lütfen site yöneticisine bildirin.', 'OTURUM-ANAHTARI');
        }
        // Oturumdan bağımsız sınırlar: sunucumuzun GİB'e karşı kaba kuvvet / parola püskürtme aracı olarak kullanılmasını engeller.
        [$ipKey, $codeKey, $codeDayKey] = self::limitKeys($req->ip(), $code);
        if (!RateLimit::allowed($ipKey, self::LIMIT_IP, 900)) {
            $fail('Çok fazla başarısız giriş denemesi yapıldı. 15 dakika sonra tekrar deneyin.', 'LIMIT-IP');
        }
        if (!$mock && !RateLimit::allowed($codeKey, self::LIMIT_CODE, 900)) {
            $fail('Bu kullanıcı kodu için çok fazla başarısız giriş denemesi yapıldı. 15 dakika sonra tekrar deneyin.', 'LIMIT-KULLANICI');
        }
        if (!$mock && !RateLimit::allowed($codeDayKey, self::LIMIT_CODE_DAY, 86400)) {
            // D4: kod başına günlük üst sınır — 15 dk'lık pencere yenilenerek mükellefin GİB hesabı bizim üzerimizden kilitletilemesin.
            $fail('Bu kullanıcı kodu için bugün çok fazla başarısız giriş denemesi yapıldı. Güvenliğiniz için 24 saat sonra tekrar deneyin '
                . 'ya da GİB e-Arşiv Portalı\'nı doğrudan kullanın.', 'LIMIT-KULLANICI-GUN');
        }
        if (!$mock && !RateLimit::hit('gib-genel', self::LIMIT_ALL, 60)) {
            $fail('Şu an çok sayıda giriş isteği var. Lütfen bir dakika sonra tekrar deneyin.', 'LIMIT-GENEL');
        }
        if (!State::throttle()) {
            $fail('Çok sık deneme yaptınız. Bir dakika sonra tekrar deneyin.', 'LIMIT-OTURUM');
        }
        RateLimit::gc();
        self::cleanupJars();
        $_SESSION['earsiv'] = ['mock' => $mock, 'test' => $test];
        $client = $this->client();
        try {
            $token = $client->login($code, $pass);
        } catch (GibException $e) {
            unset($_SESSION['earsiv']);
            // Yalnızca GİB'in kimlik bilgisini reddettiği denemeler sayılır; sertifika/ağ/GİB kesintisi gibi
            // kullanıcıdan bağımsız hatalar kullanıcıyı 15 dakika kilitlememeli.
            if (!$e->isInfrastructure()) {
                RateLimit::hit($ipKey, self::LIMIT_IP, 900);
                if (!$mock) {
                    RateLimit::hit($codeKey, self::LIMIT_CODE, 900);
                    RateLimit::hit($codeDayKey, self::LIMIT_CODE_DAY, 86400);
                }
            }
            $info = $client->lastInfo();
            $fail($e->getMessage(), $e->ref !== '' ? $e->ref : 'GIB', [
                'http' => $info['http'] ?? 0,
                'errno' => $info['errno'] ?? 0,
                'ms' => $info['ms'] ?? 0,
                // GİB'in kısa metni (ör. "Kullanıcı adı veya şifre hatalı."); olası numara dizileri maskelenir.
                'gib' => mb_substr(preg_replace('/\d{4,}/', '***', $e->raw) ?? '', 0, 160),
            ]);
        } catch (\Throwable $e) {
            // Beklenmeyen hatada ayrıntı (ve argümanlardaki şifre) asla gösterilmez/loglanmaz.
            unset($_SESSION['earsiv']);
            Logger::error('e-Arşiv giriş hatası: ' . get_class($e), ['line' => $e->getLine(), 'file' => basename($e->getFile())]);
            $fail('Giriş sırasında beklenmeyen bir hata oluştu. Lütfen tekrar deneyin.', 'BEKLENMEYEN');
        } finally {
            $pass = '';
            unset($pass);
        }
        $name = '';
        try {
            $name = $client->displayName($token);
        } catch (\Throwable $e) {
            // Ad alınamazsa giriş yine geçerlidir.
            Logger::info('e-Arşiv: kullanıcı adı alınamadı', ['ref' => $e instanceof GibException ? $e->ref : get_class($e)]);
        }
        try {
            State::start($token, $code, $name !== '' ? $name : $code, $mock, $test);
        } catch (\Throwable $e) {
            unset($_SESSION['earsiv']);
            Logger::error('e-Arşiv oturum başlatılamadı: ' . get_class($e), ['line' => $e->getLine(), 'file' => basename($e->getFile())]);
            if (!$mock) {
                $client->logout($token); // GİB oturumu askıda kalmasın.
            }
            $fail('Oturum başlatılamadı. Lütfen tekrar deneyin; sürerse site yöneticisine bildirin.', 'OTURUM-ANAHTARI');
        }
        Logger::info('e-Arşiv giriş başarılı', ['mock' => $mock, 'test' => $test, 'ad' => $name !== '' ? 'var' : 'yok']);
        Response::redirect($this->base());
    }

    public function logout(Request $req): void
    {
        State::logout(true);
        Session::flash('earsiv_msg', ['type' => 'success', 'text' => 'GİB oturumunuz kapatıldı.']);
        Response::redirect($this->base());
    }

    /** 2 saatten eski, sahipsiz kalmış GİB çerez kaplarını temizler (oturum süresi bunun çok altında). */
    private static function cleanupJars(): void
    {
        foreach (glob(STORAGE_PATH . '/sessions/gib_*.txt') ?: [] as $f) {
            if (filemtime($f) < time() - 7200) {
                @unlink($f);
            }
        }
    }

    // ================================================================= fatura görüntüleme (iframe)

    public function invoiceHtml(Request $req, string $ettn): void
    {
        if (!State::isLoggedIn()) {
            http_response_code(401);
            exit('Oturum kapalı.');
        }
        if (!preg_match('/^[a-f0-9\-]{20,40}$/i', $ettn)) {
            http_response_code(400);
            exit('Geçersiz belge.');
        }
        $od = (string) $req->query('od', 'Onaylanmadı');
        $od = in_array($od, ['Onaylandı', 'Onaylanmadı', 'Silinmiş'], true) ? $od : 'Onaylanmadı';
        $row = [
            'onayDurumu' => $od,
            'talepDurum' => in_array($req->query('td'), ['0', '1', '2'], true) ? (string) $req->query('td') : '',
            'iptalItiraz' => in_array($req->query('ii'), ['0', '1'], true) ? (string) $req->query('ii') : '',
        ];
        try {
            $html = $this->client()->invoiceHtml((string) State::token(), $ettn, $od);
        } catch (GibException $e) {
            if ($e->sessionError) {
                State::logout(false);
            }
            http_response_code(502);
            header('Content-Type: text/html; charset=UTF-8');
            echo '<!doctype html><meta charset="utf-8"><p style="font-family:sans-serif;padding:16px">' . e($e->getMessage()) . '</p>';
            exit;
        }
        header('Content-Type: text/html; charset=UTF-8');
        header('Content-Security-Policy: ' . InvoiceHtml::CSP . '; sandbox allow-scripts allow-modals');
        header('X-Frame-Options: SAMEORIGIN');
        header('Cache-Control: no-store');
        header('X-Robots-Tag: noindex');
        echo InvoiceHtml::prepare($html, $row);
        exit;
    }

    // ================================================================= JSON API

    public function api(Request $req, string $action): void
    {
        if (!State::isLoggedIn()) {
            Response::json(['ok' => false, 'relogin' => true, 'message' => Messages::OTURUM_BITTI], 401);
        }
        if (!State::throttle()) {
            Response::json(['ok' => false, 'message' => 'Çok fazla istek gönderdiniz. Bir dakika bekleyip tekrar deneyin.'], 429);
        }
        $in = $req->json();
        $token = (string) State::token();
        $gib = $this->client();
        try {
            $out = match ($action) {
                'mukellef' => $this->apiTaxpayer($gib, $token, $in),
                'hesapla' => $this->apiCalc($in),
                'olustur' => $this->apiCreate($gib, $token, $in),
                'getir' => $this->apiGet($gib, $token, $in),
                'belgeler' => $this->apiList($gib, $token, $in),
                'sil' => $this->apiDelete($gib, $token, $in),
                'iptal' => $this->apiCancel($gib, $token, $in),
                'sms-telefon' => $this->apiSmsPhone($gib, $token),
                'sms-gonder' => $this->apiSmsSend($gib, $token),
                'sms-onayla' => $this->apiSmsConfirm($gib, $token, $in),
                'talepler' => $this->apiRequests($gib, $token, $in),
                'talep-yanit' => $this->apiAnswer($gib, $token, $in),
                'adima' => $this->apiReceived($gib, $token, $in),
                'kullanici' => ['ok' => true, 'data' => $gib->userDetail($token)],
                'kullanici-kaydet' => $this->apiSaveUser($gib, $token, $in),
                default => null,
            };
            if ($out === null) {
                Response::json(['ok' => false, 'message' => 'Bilinmeyen işlem.'], 404);
            }
            Response::json($out);
        } catch (GibException $e) {
            if ($e->sessionError) {
                State::logout(false);
                Response::json(['ok' => false, 'relogin' => true, 'message' => Messages::OTURUM_BITTI], 401);
            }
            Response::json(['ok' => false, 'message' => $e->getMessage(), 'timeout' => $e->timeout], 502);
        } catch (\InvalidArgumentException $e) {
            Response::json(['ok' => false, 'message' => $e->getMessage()], 422);
        } catch (\Throwable $e) {
            Logger::error('e-Arşiv API hatası: ' . $e->getMessage(), ['action' => $action, 'line' => $e->getLine(), 'file' => basename($e->getFile())]);
            Response::json(['ok' => false, 'message' => 'Beklenmeyen bir hata oluştu. Lütfen tekrar deneyin.'], 500);
        }
    }

    private static function str(array $in, string $k, int $max = 255): string
    {
        $v = $in[$k] ?? '';
        return is_string($v) || is_numeric($v) ? mb_substr(trim((string) $v), 0, $max) : '';
    }

    /** İstemciden gelen liste satırını yalnızca bilinen alanlarla al. */
    private static function row(array $in): array
    {
        $r = is_array($in['row'] ?? null) ? $in['row'] : [];
        $keys = ['faturaOid', 'toplamTutar', 'belgeNumarasi', 'aliciVknTckn', 'aliciUnvanAdSoyad', 'saticiVknTckn', 'saticiUnvanAdSoyad', 'belgeTarihi', 'belgeTuru', 'onayDurumu', 'ettn', 'talepDurumColumn', 'iptalItiraz', 'talepDurum'];
        $out = [];
        foreach ($keys as $k) {
            if (isset($r[$k]) && (is_string($r[$k]) || is_numeric($r[$k]))) {
                $out[$k] = mb_substr((string) $r[$k], 0, 300);
            }
        }
        if (!preg_match('/^[a-f0-9\-]{20,40}$/i', $out['ettn'] ?? '')) {
            throw new \InvalidArgumentException('Belge kimliği (ETTN) geçersiz.');
        }
        return $out;
    }

    /** Satırın GİB'deki güncel hâlini liste üzerinden doğrular (istemciye güvenmemek için). */
    private function fresh(GibClient $gib, string $token, array $row): array
    {
        $d = \DateTimeImmutable::createFromFormat('!d-m-Y', (string) ($row['belgeTarihi'] ?? ''), new \DateTimeZone('Europe/Istanbul'));
        if (!$d) {
            throw new \InvalidArgumentException('Belge tarihi okunamadı; listeyi yenileyin.');
        }
        $s = $d->format('d/m/Y');
        foreach ($gib->listDrafts($token, $s, $s) as $r) {
            if (($r['ettn'] ?? '') === $row['ettn']) {
                return $r;
            }
        }
        throw new \InvalidArgumentException('Belge GİB listesinde bulunamadı; listeyi yenileyin.');
    }

    private function apiTaxpayer(GibClient $gib, string $token, array $in): array
    {
        $v = preg_replace('/\D/', '', self::str($in, 'vknTckn', 11)) ?? '';
        if (!Validator::vknTckn($v)) {
            return ['ok' => false, 'message' => strlen($v) === 10 ? 'Geçersiz VKN (kontrol basamağı hatalı). Lütfen numarayı kontrol edin.' : 'Geçersiz TCKN (kontrol basamağı hatalı). Lütfen numarayı kontrol edin.'];
        }
        $r = $gib->lookupTaxpayer($token, $v);
        return $r ? ['ok' => true, 'data' => $r] : ['ok' => false, 'message' => 'GİB kayıtlarında bu numarayla eşleşen mükellef bulunamadı.'];
    }

    private function apiCalc(array $in): array
    {
        $b = Invoice::build((array) ($in['form'] ?? []));
        $t = $b['totals'];
        return ['ok' => true, 'totals' => array_map(static fn ($v) => is_float($v) ? round($v, 2) : $v, $t)];
    }

    private function apiCreate(GibClient $gib, string $token, array $in): array
    {
        $form = (array) ($in['form'] ?? []);
        $editing = ($form['faturaUuid'] ?? '') !== '';
        if (!$editing) {
            $form['faturaUuid'] = '';
            $form['belgeNumarasi'] = '';
        } elseif (!preg_match('/^[a-f0-9\-]{20,40}$/i', (string) $form['faturaUuid']) || !preg_match('/^[A-Z0-9]{3}\d{13}$/', (string) ($form['belgeNumarasi'] ?? ''))) {
            throw new \InvalidArgumentException('Düzenlenen taslağın kimliği geçersiz.');
        }
        // Önce doğrula, sonra form anahtarını harca: geçersiz formda kullanıcı düzeltip aynı formu gönderebilir.
        $b = Invoice::build($form);
        if (!State::useNonce(self::str($in, 'nonce', 64))) {
            return ['ok' => false, 'message' => 'Bu form zaten gönderildi. Mükerrer fatura oluşmaması için sonucu "Belgeler" listesinden kontrol edin.'];
        }
        if ($editing) {
            $msg = $gib->updateDraft($token, $b['payload']);
            return ['ok' => true, 'message' => 'Taslak güncellendi.', 'gib' => $msg, 'ettn' => $form['faturaUuid'], 'belgeNumarasi' => $form['belgeNumarasi']];
        }
        $r = $gib->createInvoice($token, $b['payload']);
        return ['ok' => true, 'message' => 'Fatura GİB\'de taslak olarak oluşturuldu. Kesinleşmesi için "Belgeler" ekranından SMS ile onaylayın.', 'ettn' => $r['ettn'], 'belgeNumarasi' => $r['belgeNumarasi']];
    }

    private function apiGet(GibClient $gib, string $token, array $in): array
    {
        $ettn = self::str($in, 'ettn', 40);
        if (!preg_match('/^[a-f0-9\-]{20,40}$/i', $ettn)) {
            throw new \InvalidArgumentException('Geçersiz ETTN.');
        }
        return ['ok' => true, 'form' => Invoice::fromGib($gib->getInvoice($token, $ettn))];
    }

    private function apiList(GibClient $gib, string $token, array $in): array
    {
        $bas = self::str($in, 'bas', 10);
        $bit = self::str($in, 'bit', 10);
        if (($err = Validator::range($bas, $bit)) !== null) {
            throw new \InvalidArgumentException($err);
        }
        $rows = $gib->listDrafts($token, $bas, $bit);
        usort($rows, static fn ($a, $b) => strcmp((string) ($b['belgeNumarasi'] ?? ''), (string) ($a['belgeNumarasi'] ?? '')));
        return ['ok' => true, 'rows' => $rows];
    }

    private function apiDelete(GibClient $gib, string $token, array $in): array
    {
        $reason = self::str($in, 'aciklama', 500);
        if ($reason === '') {
            throw new \InvalidArgumentException('Silme gerekçesini girin.');
        }
        $row = $this->fresh($gib, $token, self::row($in));
        if (($row['onayDurumu'] ?? '') !== 'Onaylanmadı') {
            throw new \InvalidArgumentException('Yalnızca onaylanmamış taslaklar silinebilir.');
        }
        $gib->deleteDraft($token, $row, $reason);
        return ['ok' => true, 'message' => 'Taslak fatura silindi.'];
    }

    private function apiCancel(GibClient $gib, string $token, array $in): array
    {
        $reason = self::str($in, 'aciklama', 255);
        if ($reason === '') {
            throw new \InvalidArgumentException('İptal talebi gerekçesini girin.');
        }
        $row = $this->fresh($gib, $token, self::row($in));
        if (($row['onayDurumu'] ?? '') !== 'Onaylandı') {
            throw new \InvalidArgumentException('İptal talebi yalnızca onaylanmış faturalar için oluşturulabilir.');
        }
        if (in_array((string) ($row['talepDurum'] ?? ''), ['0', '1', '2'], true)) {
            throw new \InvalidArgumentException('Bu fatura için zaten bir talep var.');
        }
        $gib->createCancelRequest($token, $row, $reason);
        return ['ok' => true, 'message' => 'İptal talebiniz oluşturuldu ve alıcıya iletildi.'];
    }

    private function apiSmsPhone(GibClient $gib, string $token): array
    {
        $tel = $gib->smsPhone($token);
        State::set('smsTel', $tel);
        $mask = preg_match('/^(\d{3})(\d{3})(\d{2})(\d{2})$/', $tel, $m) ? "({$m[1]}) *** ** {$m[4]}" : '***';
        return ['ok' => true, 'masked' => $mask];
    }

    private function apiSmsSend(GibClient $gib, string $token): array
    {
        $tel = (string) State::get('smsTel', '');
        if (!preg_match('/^\d{10}$/', $tel)) {
            $tel = $gib->smsPhone($token);
        }
        $oid = $gib->sendSmsCode($token, $tel);
        State::set('smsOid', $oid);
        State::set('smsAt', time());
        return ['ok' => true, 'seconds' => 180, 'message' => 'Doğrulama şifresi GİB\'de kayıtlı cep telefonunuza gönderildi.'];
    }

    private function apiSmsConfirm(GibClient $gib, string $token, array $in): array
    {
        $code = preg_replace('/\D/', '', self::str($in, 'kod', 10)) ?? '';
        if (!preg_match('/^\d{4,8}$/', $code)) {
            throw new \InvalidArgumentException('SMS ile gelen şifreyi girin.');
        }
        $oid = (string) State::get('smsOid', '');
        if ($oid === '' || time() - (int) State::get('smsAt', 0) > 185) {
            throw new \InvalidArgumentException('SMS şifresinin süresi doldu. Yeni şifre isteyin.');
        }
        $row = $this->fresh($gib, $token, self::row($in));
        if (($row['onayDurumu'] ?? '') !== 'Onaylanmadı') {
            throw new \InvalidArgumentException('Bu belge onay beklemiyor.');
        }
        $res = $gib->confirmSmsCode($token, $row, $code, $oid);
        if ($res['durum'] === 'basarisiz') {
            return ['ok' => false, 'message' => $res['mesaj'] !== '' ? Messages::translate($res['mesaj']) : 'SMS onayı başarısız.'];
        }
        State::set('smsOid', '');
        // Sonuç her durumda listeden doğrulanır.
        $now = $this->fresh($gib, $token, $row);
        if (($now['onayDurumu'] ?? '') === 'Onaylandı') {
            return ['ok' => true, 'message' => 'Fatura onaylandı.' . ($res['mesaj'] !== '' ? ' GİB: ' . $res['mesaj'] : ''), 'row' => $now];
        }
        return ['ok' => false, 'message' => 'Onay doğrulanamadı — GİB listesinde bu fatura "' . ($now['onayDurumu'] ?? 'bilinmiyor') . '" görünüyor. Birkaç dakika sonra listeyi yenileyin; hâlâ onaysızsa tekrar deneyin.', 'row' => $now];
    }

    private function apiRequests(GibClient $gib, string $token, array $in): array
    {
        $bas = self::str($in, 'bas', 10);
        $bit = self::str($in, 'bit', 10);
        if (($err = Validator::range($bas, $bit)) !== null) {
            throw new \InvalidArgumentException($err);
        }
        return ['ok' => true, 'rows' => $gib->listIncomingRequests($token, $bas, $bit)];
    }

    private function apiAnswer(GibClient $gib, string $token, array $in): array
    {
        $oid = self::str($in, 'oid', 40);
        if (!preg_match('/^[a-z0-9]{6,40}$/i', $oid)) {
            throw new \InvalidArgumentException('Talep kimliği geçersiz.');
        }
        $accept = ($in['kabul'] ?? false) === true;
        $reason = self::str($in, 'aciklama', 255);
        if (!$accept && $reason === '') {
            throw new \InvalidArgumentException('Ret gerekçesini girin.');
        }
        $tur = self::str($in, 'belgeTuru', 20) ?: 'FATURA';
        if (!preg_match('/^[A-ZÇĞİÖŞÜ_]{3,20}$/u', $tur)) {
            throw new \InvalidArgumentException('Belge türü geçersiz.');
        }
        $gib->answerRequest($token, $oid, $tur, $accept, $reason);
        return ['ok' => true, 'message' => $accept ? 'Talep kabul edildi.' : 'Talep reddedildi.'];
    }

    private function apiReceived(GibClient $gib, string $token, array $in): array
    {
        $bas = self::str($in, 'bas', 10);
        $bit = self::str($in, 'bit', 10);
        if (($err = Validator::range($bas, $bit)) !== null) {
            throw new \InvalidArgumentException($err);
        }
        return ['ok' => true, 'rows' => $gib->listReceived($token, $bas, $bit)];
    }

    private function apiSaveUser(GibClient $gib, string $token, array $in): array
    {
        $fields = ['vknTckn', 'unvan', 'ad', 'soyad', 'sicilNo', 'mersisNo', 'vergiDairesi', 'cadde', 'apartmanAdi', 'apartmanNo', 'kapiNo', 'kasaba', 'ilce', 'il', 'postaKodu', 'ulke', 'telNo', 'faksNo', 'ePostaAdresi', 'webSitesiAdresi', 'isMerkezi'];
        $current = $gib->userDetail($token);
        $data = (array) ($in['data'] ?? []);
        $out = [];
        foreach ($fields as $f) {
            $out[$f] = $f === 'vknTckn' ? (string) ($current['vknTckn'] ?? '') : self::str($data, $f, 200);
        }
        if ($out['il'] !== '' && !in_array($out['il'], Constants::KULLANICI_ILLERI, true) && !isset(Constants::KULLANICI_ILLERI[$out['il']])) {
            throw new \InvalidArgumentException('Geçersiz il.');
        }
        if ($out['ePostaAdresi'] !== '' && !filter_var($out['ePostaAdresi'], FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Geçerli bir e-posta adresi girin.');
        }
        $gib->saveUserDetail($token, $out);
        return ['ok' => true, 'message' => 'Kullanıcı bilgileriniz GİB\'de güncellendi.'];
    }
}
