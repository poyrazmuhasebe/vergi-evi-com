<?php
declare(strict_types=1);

namespace App\Tools\Earsiv;

use App\Core\Logger;

/**
 * GİB e-Arşiv Portal istemcisi (assos-login + dispatch). Protokol ayrıntıları:
 * docs/E_ARSIV_ANALIZ.md §2. Mobil uygulamanın gibApi.ts dosyasıyla birebir davranır.
 *
 * Güvenlik: kullanıcı kodu/şifre/token hiçbir koşulda loglanmaz; yalnızca cmd, pageName,
 * HTTP kodu ve süre günlüğe yazılabilir. Yazma işlemlerinde otomatik yeniden deneme yoktur.
 */
final class GibClient
{
    private const UA = 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/120.0.0.0 Safari/537.36';
    public const HOST_PROD = 'earsivportal.efatura.gov.tr';
    public const HOST_TEST = 'earsivportaltest.efatura.gov.tr';
    public const SMS_ONAY_CMD = '0lhozfib5410mp';

    /** @var callable|null Deneme modu için istek işleyicisi: fn(string $endpoint, array $form): array{status:int, body:string} */
    private $transport;

    /** @var array{http?:int, ms?:int, errno?:int, error?:string} Son isteğin özeti (kimlik bilgisi içermez). */
    private array $lastInfo = [];

    public function __construct(
        private readonly string $host = self::HOST_PROD,
        private readonly ?string $cookieJar = null,
        ?callable $transport = null,
    ) {
        $this->transport = $transport;
    }

    // ------------------------------------------------------------------ giriş / çıkış

    public function login(string $userCode, string $password): string
    {
        $res = $this->post('assos-login', [
            // Test portalı giriş komutu olarak "login" bekler; canlı portal "anologin".
            // (Test portalında anologin "Sisteme giriş için eksik bilgi verildi" (type 5) döndürüyordu.)
            'assoscmd' => $this->host === self::HOST_TEST ? 'login' : 'anologin',
            'rtype' => 'json',
            'userid' => $userCode,
            'sifre' => $password,
            'sifre2' => $password,
            'parola' => '1',
        ]);
        $status = $res['status'];
        if (in_array($status, [502, 503, 504], true)) {
            throw new GibException(Messages::outage($status), false, '', false, 'GIB-HTTP-' . $status);
        }
        $body = json_decode($res['body'], true);
        if ($status >= 200 && $status < 300) {
            $token = null;
            if (is_string($body)) {
                $token = trim($body, " \t\n\r\"");
            } elseif (is_array($body)) {
                foreach (['token', 'Token', 'TOKEN', 'data'] as $k) {
                    if (isset($body[$k]) && is_string($body[$k])) {
                        $token = $body[$k];
                        break;
                    }
                }
            } elseif ($body === null) {
                $token = trim($res['body'], " \t\n\r\"");
            }
            if ($token !== null && self::isToken($token)) {
                return $token;
            }
        }
        $msg = is_array($body) ? self::loginErrorText($body) : null;
        if ($msg !== null) {
            throw new GibException(Messages::translate($msg), false, $msg, false, 'GIB-MESAJ');
        }
        if ($body === null && stripos($res['body'], '<html') !== false) {
            // HTML bakım/engelleme sayfası: "şifrenizi kontrol edin" demek yanıltıcı olur.
            throw new GibException(Messages::BAKIM, false, '', false, 'GIB-HTML-' . $status);
        }
        if ($status >= 200 && $status < 300) {
            throw new GibException(Messages::GIRIS_BASARISIZ, false, '', false, 'GIB-TOKEN-YOK');
        }
        throw new GibException(sprintf('GİB portalı beklenmeyen bir yanıt döndürdü (HTTP %d). Lütfen daha sonra tekrar deneyin.', $status), false, '', false, 'GIB-HTTP-' . $status);
    }

    /**
     * Teşhis: kimlik bilgisi OLMADAN (boş kullanıcı kodu/şifre) giriş ucuna istek atar. Hesap kilitleme riski yoktur;
     * GİB "Sisteme giriş için eksik bilgi verildi" yanıtı verirse bağlantı, sertifika ve istek biçimi sağlamdır.
     * @return array{http:int, ms:int, errno:int, ref:string, message:string, ok:bool}
     */
    public function probe(): array
    {
        $out = ['http' => 0, 'ms' => 0, 'errno' => 0, 'ref' => '', 'message' => '', 'ok' => false];
        try {
            $res = $this->post('assos-login', [
                'assoscmd' => $this->host === self::HOST_TEST ? 'login' : 'anologin',
                'rtype' => 'json', 'userid' => '', 'sifre' => '', 'sifre2' => '', 'parola' => '1',
            ]);
            $out['http'] = $res['status'];
            $body = json_decode($res['body'], true);
            $msg = is_array($body) ? (self::loginErrorText($body) ?? '') : '';
            $out['message'] = $msg !== '' ? $msg : mb_substr(trim(strip_tags($res['body'])), 0, 160);
            $out['ok'] = $res['status'] >= 200 && $res['status'] < 300 && str_contains(Messages::lower($msg), 'eksik bilgi');
            $out['ref'] = $out['ok'] ? 'TAMAM' : 'GIB-HTTP-' . $res['status'];
        } catch (GibException $e) {
            $out['ref'] = $e->ref;
            $out['message'] = $e->getMessage();
        }
        $out['ms'] = $this->lastInfo['ms'] ?? 0;
        $out['errno'] = $this->lastInfo['errno'] ?? 0;
        return $out;
    }

    /** Son HTTP isteğinin özeti (teşhis için): http, ms, errno, error. */
    public function lastInfo(): array
    {
        return $this->lastInfo;
    }

    public function logout(string $token): void
    {
        try {
            $this->post('assos-login', ['assoscmd' => 'logout', 'rtype' => 'json', 'token' => $token]);
        } catch (\Throwable) {
            // Çıkış hatası yutulur; yerel oturum her durumda temizlenir.
        }
    }

    // ------------------------------------------------------------------ kullanıcı

    /** Kısa kullanıcı bilgisi → görünen ad (unvan ya da ad soyad). */
    public function displayName(string $token): string
    {
        $d = $this->dispatch('EARSIV_PORTAL_KULLANICI_BILGILERI_GETIR', 'RG_BASITFATURA', new \stdClass(), $token);
        if (!is_array($d)) {
            return '';
        }
        $unvan = trim((string) ($d['unvan'] ?? ''));
        return $unvan !== '' ? $unvan : trim(($d['ad'] ?? '') . ' ' . ($d['soyad'] ?? ''));
    }

    public function userDetail(string $token): array
    {
        $d = $this->dispatch('EARSIV_PORTAL_KULLANICI_BILGILERI_GETIR', 'RG_KULLANICI', new \stdClass(), $token);
        return is_array($d) ? $d : [];
    }

    public function saveUserDetail(string $token, array $detail): void
    {
        $this->dispatch('EARSIV_PORTAL_KULLANICI_BILGILERI_KAYDET', 'RG_KULLANICI', $detail, $token);
    }

    /** VKN → [unvan, vergiDairesi]; TCKN → [ad, soyad, vergiDairesi]. Bulunamazsa null. */
    public function lookupTaxpayer(string $token, string $vknTckn): ?array
    {
        if (!preg_match('/^\d{10}(\d)?$/', $vknTckn)) {
            return null;
        }
        $d = $this->dispatch('SICIL_VEYA_MERNISTEN_BILGILERI_GETIR', 'RG_BASITFATURA', ['vknTcknn' => $vknTckn], $token);
        if (is_string($d)) {
            $d = ['unvan' => $d];
        }
        if (!is_array($d)) {
            return null;
        }
        $out = [
            'unvan' => trim((string) ($d['unvan'] ?? '')),
            'ad' => trim((string) ($d['adi'] ?? $d['ad'] ?? '')),
            'soyad' => trim((string) ($d['soyadi'] ?? $d['soyad'] ?? '')),
            'vergiDairesi' => trim((string) ($d['vergiDairesi'] ?? '')),
        ];
        if ($out['unvan'] === '' && $out['ad'] === '' && $out['soyad'] === '') {
            return null;
        }
        return $out;
    }

    // ------------------------------------------------------------------ faturalar

    /** Tarihler GG/AA/YYYY. Aralık ≤7 gün ve aynı ay olmalı (DateRange ile doğrulanır). */
    public function listDrafts(string $token, string $start, string $end): array
    {
        $d = $this->dispatch('EARSIV_PORTAL_TASLAKLARI_GETIR', 'RG_BASITTASLAKLAR', ['baslangic' => $start, 'bitis' => $end, 'hangiTip' => '5000/30000'], $token);
        return self::rows($d);
    }

    /**
     * Yeni taslak oluşturur ve ETTN + belge numarasını döndürür. GİB yanıtı ETTN içermediği için
     * oluşturma öncesi/sonrası liste farkı kullanılır (§2.10).
     * @return array{ettn:string, belgeNumarasi:string, mesaj:string}
     */
    public function createInvoice(string $token, array $payload): array
    {
        $date = (string) $payload['faturaTarihi'];
        $before = [];
        try {
            foreach ($this->listDrafts($token, $date, $date) as $r) {
                $before[(string) ($r['ettn'] ?? '')] = true;
            }
        } catch (GibException $e) {
            if ($e->sessionError) {
                throw $e;
            }
        }
        $res = $this->dispatch('EARSIV_PORTAL_FATURA_OLUSTUR', 'RG_BASITFATURA', $payload, $token);
        if (is_array($res) && (isset($res['ettn']) || isset($res['uuid']))) {
            return ['ettn' => (string) ($res['ettn'] ?? $res['uuid']), 'belgeNumarasi' => (string) ($res['belgeNumarasi'] ?? ''), 'mesaj' => ''];
        }
        $msg = is_string($res) ? trim($res) : '';
        foreach ($this->listDrafts($token, $date, $date) as $r) {
            $ettn = (string) ($r['ettn'] ?? '');
            if ($ettn !== '' && !isset($before[$ettn])) {
                return ['ettn' => $ettn, 'belgeNumarasi' => (string) ($r['belgeNumarasi'] ?? ''), 'mesaj' => $msg];
            }
        }
        throw new GibException($msg !== '' ? Messages::translate($msg) : 'GİB taslak faturayı oluşturmadı.', false, $msg);
    }

    public function getInvoice(string $token, string $ettn): array
    {
        $d = $this->dispatch('EARSIV_PORTAL_FATURA_GETIR', 'RG_BASITFATURA', ['ettn' => $ettn], $token);
        return is_array($d) ? $d : [];
    }

    /** Taslak güncelleme: payload'da faturaUuid ve belgeNumarasi dolu olmalı. */
    public function updateDraft(string $token, array $payload): string
    {
        if (($payload['faturaUuid'] ?? '') === '' || ($payload['belgeNumarasi'] ?? '') === '') {
            throw new GibException('Taslak kimliği eksik; güncelleme yapılamadı.');
        }
        $res = $this->dispatch('EARSIV_PORTAL_FATURA_OLUSTUR', 'RG_BASITFATURA', $payload, $token);
        return is_string($res) ? $res : 'Taslak güncellendi.';
    }

    public function deleteDraft(string $token, array $row, string $reason): string
    {
        $res = $this->dispatch('EARSIV_PORTAL_FATURA_SIL', 'RG_BASITTASLAKLAR', ['silinecekler' => [self::row14($row)], 'aciklama' => $reason], $token);
        return is_string($res) ? $res : 'Fatura silindi.';
    }

    public function invoiceHtml(string $token, string $ettn, string $onayDurumu): string
    {
        $d = $this->dispatch('EARSIV_PORTAL_FATURA_GOSTER', 'RG_BASITTASLAKLAR', ['ettn' => $ettn, 'onayDurumu' => $onayDurumu ?: 'Onaylanmadı'], $token);
        if (!is_string($d) || trim($d) === '') {
            throw new GibException('Fatura HTML içeriği alınamadı.');
        }
        return $d;
    }

    // ------------------------------------------------------------------ talepler

    public function createCancelRequest(string $token, array $row, string $reason): string
    {
        $res = $this->dispatch('EARSIV_PORTAL_IPTAL_TALEBI_OLUSTUR', 'RG_BASITTASLAKLAR', [
            'ettn' => (string) $row['ettn'],
            'onayDurumu' => (string) ($row['onayDurumu'] ?? 'Onaylandı'),
            'belgeTuru' => (string) ($row['belgeTuru'] ?? 'FATURA'),
            'talepAciklama' => $reason,
        ], $token);
        return is_string($res) ? $res : 'İptal talebiniz oluşturuldu.';
    }

    public function listIncomingRequests(string $token, string $start, string $end): array
    {
        return self::rows($this->dispatch('EARSIV_PORTAL_GELEN_IPTAL_ITIRAZ_TALEPLERINI_GETIR', 'RG_IPTALITIRAZTASLAKLAR', ['baslangic' => $start, 'bitis' => $end], $token));
    }

    public function answerRequest(string $token, string $oid, string $belgeTuru, bool $accept, string $rejectReason = ''): string
    {
        $res = $this->dispatch('EARSIV_PORTAL_IPTAL_ITIRAZ_TALEP_DURUM_GUNCELLE', 'RG_IPTALITIRAZTASLAKLAR', [
            'iptalItirazOid' => $oid,
            'talepCevabi' => $accept ? 1 : 2,
            'belgeTuru' => $belgeTuru ?: 'FATURA',
            'retAciklama' => $accept ? '' : $rejectReason,
        ], $token);
        return is_string($res) ? $res : 'Talep yanıtlandı.';
    }

    public function listReceived(string $token, string $start, string $end): array
    {
        return self::rows($this->dispatch('EARSIV_PORTAL_ADIMA_KESILEN_BELGELERI_GETIR', 'RG_ALICI_TASLAKLAR', ['baslangic' => $start, 'bitis' => $end, 'hourlySearchInterval' => 'NONE'], $token));
    }

    // ------------------------------------------------------------------ SMS imza

    /** Kayıtlı cep telefonu, başında 0 olmadan 10 hane. */
    public function smsPhone(string $token): string
    {
        try {
            $this->dispatch('EARSIV_PORTAL_TELEFONNO_SORGULA', 'RG_BASITTASLAKLAR', new \stdClass(), $token);
        } catch (GibException $e) {
            if ($e->sessionError) {
                throw $e;
            }
            // Yanıtı kullanılmaz; yalnızca GİB tarafındaki durumu hazırlar.
        }
        $tel = preg_replace('/\D/', '', (string) ($this->userDetail($token)['telNo'] ?? '')) ?? '';
        $tel = preg_replace('/^0/', '', $tel) ?? '';
        if ($tel === '') {
            throw new GibException('GİB\'de kayıtlı cep telefonu numarası alınamadı. Numaranızı "Kullanıcı bilgileri" ekranından kontrol edin.');
        }
        return $tel;
    }

    public function sendSmsCode(string $token, string $phone10): string
    {
        $d = $this->dispatch('EARSIV_PORTAL_SMSSIFRE_GONDER', 'RG_SMSONAY', ['CEPTEL' => $phone10, 'KCEPTEL' => false, 'TIP' => ''], $token);
        $oid = is_string($d) ? trim($d) : (string) ($d['oid'] ?? (is_string($d['data'] ?? null) ? $d['data'] : ''));
        if ($oid === '') {
            throw new GibException('SMS gönderme yanıtından işlem kimliği (OID) okunamadı.');
        }
        return $oid;
    }

    /** @return array{durum:string, mesaj:string} durum: basarili | basarisiz | belirsiz */
    public function confirmSmsCode(string $token, array $row, string $code, string $oid): array
    {
        // Bu adımda "süresi dol" SMS kodu için de geçebildiğinden oturum hatası tespiti yapılmaz.
        $d = $this->dispatch(self::SMS_ONAY_CMD, 'RG_SMSONAY', ['SIFRE' => $code, 'OID' => $oid, 'OPR' => 1, 'DATA' => [self::row14($row)]], $token, false);
        return SmsResult::interpret($d);
    }

    // ------------------------------------------------------------------ çekirdek

    /**
     * @param array|object $jp
     * @return mixed GİB yanıtındaki data (veya gövde)
     */
    public function dispatch(string $cmd, string $pageName, array|object $jp, string $token, bool $detectSession = true): mixed
    {
        $json = json_encode(self::normalizeNumbers($jp), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $res = $this->post('dispatch', [
            'cmd' => $cmd,
            'callid' => self::callId(),
            'pageName' => $pageName,
            'token' => $token,
            'jp' => $json === '[]' ? '{}' : $json,
        ]);
        $status = $res['status'];
        $body = json_decode($res['body'], true);
        $isJson = json_last_error() === JSON_ERROR_NONE;

        if ($status >= 400) {
            if (in_array($status, [502, 503, 504], true)) {
                throw new GibException(Messages::outage($status), false, '', false, 'GIB-HTTP-' . $status);
            }
            $raw = is_array($body) ? self::messagesText($body) : '';
            throw new GibException($raw !== '' ? Messages::translate($raw) : sprintf('GİB portalı %d durum kodu döndürdü.', $status),
                $detectSession && $raw !== '' && Messages::isSessionError($raw), $raw, false, 'GIB-HTTP-' . $status);
        }
        if (!$isJson) {
            // HTML bakım sayfası vb.
            if (stripos($res['body'], '<html') !== false) {
                throw new GibException(Messages::BAKIM, false, '', false, 'GIB-HTML-' . $status);
            }
            return $res['body'];
        }
        if (is_array($body) && array_key_exists('error', $body) && self::isError($body['error'])) {
            $raw = self::messagesText($body);
            if ($raw === '') {
                $raw = isset($body['messages']) ? 'GİB mesajı: ' . json_encode($body['messages'], JSON_UNESCAPED_UNICODE) : 'GİB portalı işlemi reddetti.';
            }
            throw new GibException(Messages::translate($raw), $detectSession && Messages::isSessionError($raw), $raw, false, 'GIB-MESAJ');
        }
        if (is_array($body) && array_key_exists('data', $body)) {
            return $body['data'];
        }
        return $body;
    }

    /** @return array{status:int, body:string} */
    private function post(string $endpoint, array $form): array
    {
        $form = array_filter($form, static fn ($v) => $v !== null);
        if ($this->transport !== null) {
            return ($this->transport)($endpoint, $form);
        }
        $url = 'https://' . $this->host . '/earsiv-services/' . $endpoint;
        $ch = curl_init($url);
        $opts = [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => http_build_query($form, '', '&', PHP_QUERY_RFC1738),
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => 20,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_ENCODING => '',
            CURLOPT_HTTPHEADER => [
                'Content-Type: application/x-www-form-urlencoded; charset=UTF-8',
                'Accept: application/json, text/javascript, */*; q=0.01',
                'Accept-Language: tr-TR,tr;q=0.9,en-US;q=0.8,en;q=0.7',
                'X-Requested-With: XMLHttpRequest',
                'Referer: https://' . $this->host . '/intragiris.html',
                'Origin: https://' . $this->host,
            ],
            CURLOPT_USERAGENT => self::UA,
        ];
        // SSL doğrulaması asla kapatılmaz. Sertifika deposu: config'te earsiv.ca_bundle (dosya yolu) verilmişse o,
        // Windows'ta ise işletim sisteminin sertifika deposu kullanılır (PHP'nin Windows paketlerinde CA dosyası yoktur).
        $ca = (string) \App\Core\Config::get('earsiv.ca_bundle', '');
        if ($ca !== '' && is_file($ca)) {
            $opts[CURLOPT_CAINFO] = $ca;
        } elseif (PHP_OS_FAMILY === 'Windows' && defined('CURLSSLOPT_NATIVE_CA')) {
            $opts[CURLOPT_SSL_OPTIONS] = CURLSSLOPT_NATIVE_CA;
        }
        if ($this->cookieJar !== null) {
            // Çerez motoru açılır ama dosya libcurl'e verilmez: Windows'ta libcurl, Türkçe karakter içeren
            // (UTF-8) yollardaki çerez dosyasını okuyamıyor/yazamıyor. Kap PHP ile okunup yazılır.
            $opts[CURLOPT_COOKIEFILE] = '';
        }
        curl_setopt_array($ch, $opts);
        if ($this->cookieJar !== null) {
            foreach (self::readJar($this->cookieJar) as $line) {
                curl_setopt($ch, CURLOPT_COOKIELIST, $line);
            }
        }
        $t = microtime(true);
        $body = curl_exec($ch);
        $errno = curl_errno($ch);
        $error = $errno !== 0 ? curl_error($ch) : '';
        $status = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        if ($this->cookieJar !== null && $errno === 0) {
            self::writeJar($this->cookieJar, (array) curl_getinfo($ch, CURLINFO_COOKIELIST));
        }
        curl_close($ch);
        $ms = (int) ((microtime(true) - $t) * 1000);
        $this->lastInfo = ['http' => $status, 'ms' => $ms, 'errno' => $errno, 'error' => mb_substr($error, 0, 200)];

        $logCmd = $form['cmd'] ?? ($form['assoscmd'] ?? '?');
        Logger::info('GİB isteği', ['cmd' => $logCmd, 'page' => $form['pageName'] ?? '', 'http' => $status, 'ms' => $ms, 'errno' => $errno]);

        if ($body === false || $errno !== 0) {
            if ($errno === CURLE_OPERATION_TIMEDOUT) {
                throw new GibException(Messages::ZAMAN_ASIMI, false, '', true, 'ZAMAN-ASIMI');
            }
            // 35: SSL bağlantı, 51/60: sertifika doğrulama, 58: istemci sertifikası, 77: CA dosyası okunamadı
            if (in_array($errno, [35, 51, 58, 60, 77], true)) {
                Logger::error('GİB SSL doğrulaması başarısız (sunucunun kök sertifika paketi eksik olabilir)', ['errno' => $errno, 'curl' => mb_substr($error, 0, 200)]);
                throw new GibException(Messages::SSL_HATASI, false, '', false, 'SSL-' . $errno);
            }
            throw new GibException(Messages::BAGLANTI_YOK, false, '', false, 'AG-' . $errno);
        }
        return ['status' => $status, 'body' => (string) $body];
    }

    /**
     * Çerez kabını okur. Dosya Crypto (AES-256-GCM, anahtarın yarısı tarayıcıdaki MA_K çerezinde) ile şifrelidir;
     * çözülemezse (anahtar yok/değişmiş, dosya bozuk ya da eski düz metin biçiminde) kap boş kabul edilir.
     *
     * @return list<string> Netscape biçimli çerez satırları
     */
    private static function readJar(string $path): array
    {
        $raw = is_file($path) ? @file_get_contents($path, false, null, 0, 262144) : false;
        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }
        $plain = \App\Core\Crypto::decrypt(trim($raw));
        if ($plain === null || $plain === '') {
            return [];
        }
        $out = [];
        foreach (preg_split('/\r?\n/', $plain) ?: [] as $line) {
            // "#HttpOnly_" önekli satırlar geçerlidir; diğer yorum satırları atlanır.
            if ($line !== '' && ($line[0] !== '#' || str_starts_with($line, '#HttpOnly_')) && substr_count($line, "\t") === 6) {
                $out[] = $line;
            }
        }
        return array_slice($out, 0, 100);
    }

    /**
     * Çerez kabını şifreleyerek yazar (0600, LOCK_EX). Tarayıcı yarım anahtarı (MA_K) yoksa Crypto::encrypt onu
     * üretir; giriş isteğinde token şifrelemesiyle aynı anahtar kullanılır. Çerez içeriği hiçbir koşulda günlüğe yazılmaz.
     */
    private static function writeJar(string $path, array $lines): void
    {
        if (!is_dir(dirname($path))) {
            return;
        }
        $lines = array_values(array_filter($lines, static fn ($l) => is_string($l) && $l !== '' && !preg_match('/[\r\n]/', $l)));
        $lines = array_slice($lines, 0, 100);
        // Şifreli metin her yazımda farklıdır; değişiklik düz satırlar üzerinden kontrol edilir.
        if (is_file($path) && $lines === self::readJar($path) && ($lines !== [] || (int) @filesize($path) === 0)) {
            return;
        }
        $data = '';
        if ($lines !== []) {
            try {
                $data = \App\Core\Crypto::encrypt(implode("\n", $lines) . "\n");
            } catch (\Throwable $e) {
                // Şifrelenemeyen çerezler düz metin olarak asla yazılmaz; kap boşaltılır.
                Logger::error('GİB çerez kabı şifrelenemedi; kap boşaltıldı', ['tur' => get_class($e)]);
                $data = '';
            }
        }
        $umask = umask(0077);
        @file_put_contents($path, $data, LOCK_EX);
        umask($umask);
        @chmod($path, 0600);
    }

    // ------------------------------------------------------------------ yardımcılar

    public static function callId(): string
    {
        return base_convert((string) (int) floor(microtime(true) * 1000), 10, 36) . '-' . random_int(0, 9);
    }

    public static function isToken(string $t): bool
    {
        $len = strlen($t);
        return $len >= 1 && $len <= 2048 && !preg_match('/[\s<>]/', $t);
    }

    private static function isError(mixed $v): bool
    {
        if ($v === null || $v === false) {
            return false;
        }
        if (is_string($v)) {
            return $v !== '' && $v !== '0';
        }
        return (bool) $v;
    }

    private static function messagesText(array $body): string
    {
        $parts = [];
        foreach ((array) ($body['messages'] ?? []) as $m) {
            if (is_string($m)) {
                $parts[] = $m;
            } elseif (is_array($m)) {
                $t = $m['message'] ?? $m['text'] ?? null;
                if (is_string($t) && $t !== '') {
                    $parts[] = $t;
                }
            }
        }
        return trim(implode(' ', $parts));
    }

    private static function loginErrorText(array $body): ?string
    {
        $cands = [];
        foreach ((array) ($body['messages'] ?? []) as $m) {
            if (is_array($m)) {
                $cands[] = $m['text'] ?? $m['message'] ?? null;
            } elseif (is_string($m)) {
                $cands[] = $m;
            }
        }
        foreach (['error', 'message', 'mesaj', 'hata'] as $k) {
            $cands[] = $body[$k] ?? null;
        }
        foreach ($cands as $c) {
            if (!is_string($c)) {
                continue;
            }
            $c = trim($c);
            if ($c !== '' && mb_strlen($c) <= 200 && !preg_match('/<[a-z!\/]/i', $c) && !in_array(strtolower($c), ['0', '1', 'true', 'false'], true)) {
                return $c;
            }
        }
        return null;
    }

    /** Liste yanıtı: dizi ya da {data:[...]} */
    private static function rows(mixed $d): array
    {
        if (is_array($d) && isset($d['data']) && is_array($d['data'])) {
            $d = $d['data'];
        }
        if (!is_array($d) || !array_is_list($d)) {
            return [];
        }
        return array_values(array_filter($d, 'is_array'));
    }

    /** FATURA_SIL ve SMS onayında gönderilen 14 alanlı satır (§2.7). */
    public static function row14(array $r): array
    {
        return [
            'faturaOid' => (string) ($r['faturaOid'] ?? ''),
            'toplamTutar' => (string) ($r['toplamTutar'] ?? '0'),
            'belgeNumarasi' => (string) ($r['belgeNumarasi'] ?? ''),
            'aliciVknTckn' => (string) ($r['aliciVknTckn'] ?? ''),
            'aliciUnvanAdSoyad' => (string) ($r['aliciUnvanAdSoyad'] ?? ''),
            'saticiVknTckn' => (string) ($r['saticiVknTckn'] ?? ''),
            'saticiUnvanAdSoyad' => (string) ($r['saticiUnvanAdSoyad'] ?? ''),
            'belgeTarihi' => (string) ($r['belgeTarihi'] ?? ''),
            'belgeTuru' => (string) (($r['belgeTuru'] ?? '') ?: 'FATURA'),
            'onayDurumu' => (string) ($r['onayDurumu'] ?? ''),
            'ettn' => (string) ($r['ettn'] ?? ''),
            'talepDurumColumn' => (string) (($r['talepDurumColumn'] ?? '') ?: '----------'),
            'iptalItiraz' => (string) (($r['iptalItiraz'] ?? '') !== '' ? $r['iptalItiraz'] : '-99'),
            'talepDurum' => (string) (($r['talepDurum'] ?? '') !== '' ? $r['talepDurum'] : '-99'),
        ];
    }

    /** Tam sayı değerli float'ları int'e çevirir (JS JSON.stringify ile aynı çıktı: 7 yerine 7.0 değil). */
    private static function normalizeNumbers(mixed $v): mixed
    {
        if (is_object($v)) {
            return $v;
        }
        if (is_array($v)) {
            if ($v === []) {
                return $v;
            }
            return array_map([self::class, 'normalizeNumbers'], $v);
        }
        if (is_float($v) && floor($v) === $v && abs($v) < 1e15) {
            return (int) $v;
        }
        return $v;
    }
}
