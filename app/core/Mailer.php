<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Harici kütüphanesiz e-posta gönderici (yalnız işlem e-postaları: parola sıfırlama, e-posta değişikliği onayı, test).
 *
 * Taşıma (config mail.transport):
 *  - 'smtp' (varsayılan): yerel Postfix'e 127.0.0.1:25 üzerinden SMTP (EHLO, MAIL FROM, RCPT TO, DATA, QUIT). Postfix
 *    iletiyi OpenDKIM ile imzalar ve dışarı yollar. Sunucu yerel değilse ve STARTTLS sunuyorsa TLS'e geçilir.
 *  - 'file': ileti gönderilmez, storage/mail-out/ (test kipinde storage/cache/test[-kanal]/mail-out/) altına .eml yazılır.
 *    Test koşusunda her zaman, üretim dışı ortamda (env ≠ production) açık izin yoksa config'ten bağımsız olarak bu kullanılır
 *    (tasiyiciSec).
 *
 * Güvenlik: başlık değerlerinde CR/LF/NUL reddedilir (başlık enjeksiyonu), adresler doğrulanır, Türkçe başlıklar RFC 2047
 * (UTF-8, base64) ile kodlanır. Günlüğe yalnız maskeli alıcı adresi ve hata yazılır; ileti içeriği asla yazılmaz.
 *
 * Gönderici: ayar mail_from / mail_from_name (Yönetim → E-posta) → config mail.from / mail.from_name → noreply@alanadi.com.
 */
final class Mailer
{
    public const DEFAULTS = [
        'transport' => 'smtp',
        'host' => '127.0.0.1',
        'port' => 25,
        'timeout' => 10,
        'helo' => 'localhost',
        'from' => 'noreply@alanadi.com',
        'from_name' => 'Site Adı',
        'domain' => 'alanadi.com',
        'server_ip' => '203.0.113.10',
        'dkim_selector' => 'posta',
        'dkim_public_key' => '',
        'file_dir' => '',
    ];

    private static string $lastError = '';
    private static string $lastFile = '';

    /** Yapılandırma değeri: config mail.<key> → DEFAULTS. */
    public static function config(string $key): mixed
    {
        $v = Config::get('mail.' . $key);
        return ($v === null || $v === '') ? (self::DEFAULTS[$key] ?? null) : $v;
    }

    /** Gerçek gönderimin üretim dışında yine de istendiğini bildiren config anahtarı (yalnız true kabul edilir). */
    public const GELISTIRMEDE_GONDER = 'posta_gercek_gonder_gelistirme';

    public static function transport(): string
    {
        return self::tasiyiciSec((string) self::config('transport'), Config::isTest(), (string) Config::get('env', 'production'),
            Config::get(self::GELISTIRMEDE_GONDER) === true);
    }

    /**
     * Taşıyıcı kararı. Test koşusu hiçbir koşulda ağ postası göndermez. Üretim dışı ortamda (env ≠ production) config'te smtp
     * yazsa bile ileti dosyaya yazılır; geliştirme sitesi ve yerel kopyalar alanadi.com adına DKIM imzalı posta yollamasın diye
     * gerçek gönderim yalnız açık izinle (GELISTIRMEDE_GONDER = true) yapılır. Üretimde config değeri aynen geçerlidir.
     */
    public static function tasiyiciSec(string $config, bool $test, string $env, bool $gelistirmedeIzin): string
    {
        if ($test) {
            return 'file';
        }
        $t = in_array($config, ['smtp', 'file'], true) ? $config : 'smtp';
        if ($env !== 'production' && !$gelistirmedeIzin) {
            return 'file';
        }
        return $t;
    }

    /** Gönderici adresi (ayar → config → varsayılan; geçersizse varsayılan). */
    public static function fromAddress(): string
    {
        $s = '';
        try {
            $s = trim(Settings::get('mail_from'));
        } catch (\Throwable) {
        }
        foreach ([$s, (string) self::config('from'), self::DEFAULTS['from']] as $a) {
            if ($a !== '' && self::isValidAddress($a)) {
                return $a;
            }
        }
        return self::DEFAULTS['from'];
    }

    public static function fromName(): string
    {
        $s = '';
        try {
            $s = trim(Settings::get('mail_from_name'));
        } catch (\Throwable) {
        }
        $n = $s !== '' ? $s : (string) self::config('from_name');
        return self::hasLineBreak($n) ? self::DEFAULTS['from_name'] : $n;
    }

    public static function lastError(): string
    {
        return self::$lastError;
    }

    /** file taşımasında son yazılan .eml dosyası (testler için). */
    public static function lastFile(): string
    {
        return self::$lastFile;
    }

    /** ASCII e-posta adresi doğrulaması (en çok 254 karakter, satır sonu yok). */
    public static function isValidAddress(string $addr): bool
    {
        if ($addr === '' || strlen($addr) > 254 || self::hasLineBreak($addr) || preg_match('/[\s<>"(),;:\\\\\[\]]/', $addr)) {
            return false;
        }
        return filter_var($addr, FILTER_VALIDATE_EMAIL) !== false;
    }

    /** Günlük/ekran için maskeli adres: ahmet@ornek.com → a***@ornek.com */
    public static function mask(string $addr): string
    {
        $at = strrpos($addr, '@');
        if ($at === false || $at === 0) {
            return '***';
        }
        return substr($addr, 0, 1) . '***' . substr($addr, $at);
    }

    /** Metindeki tüm e-posta adreslerini maskeler (SMTP yanıtları günlüğe yazılmadan önce). */
    public static function maskText(string $s): string
    {
        return (string) preg_replace_callback('/[A-Z0-9._%+=-]+@[A-Z0-9.-]+\.[A-Z]{2,}/i', static fn ($m) => self::mask($m[0]), $s);
    }

    private static function hasLineBreak(string $s): bool
    {
        return strpbrk($s, "\r\n\0") !== false;
    }

    /**
     * RFC 2047 başlık kodlaması: yazdırılabilir ASCII ise olduğu gibi; değilse UTF-8 "B" kodlu sözcükler (her biri ≤ 64
     * karakter, çok baytlı karakter bölünmeden), satırlar CRLF + boşlukla katlanır.
     */
    public static function encodeHeader(string $value): string
    {
        if (self::hasLineBreak($value)) {
            throw new \InvalidArgumentException('Başlık değeri satır sonu içeremez.');
        }
        if (preg_match('/^[\x20-\x7E]*$/', $value) && !str_contains($value, '=?')) {
            return $value;
        }
        $words = [];
        $chunk = '';
        foreach (mb_str_split($value, 1, 'UTF-8') as $ch) {
            if (strlen($chunk) + strlen($ch) > 39) {
                $words[] = '=?UTF-8?B?' . base64_encode($chunk) . '?=';
                $chunk = '';
            }
            $chunk .= $ch;
        }
        if ($chunk !== '') {
            $words[] = '=?UTF-8?B?' . base64_encode($chunk) . '?=';
        }
        return implode("\r\n ", $words);
    }

    /** "Ad <adres>" biçimi (ad boşsa yalnız adres). */
    public static function formatAddress(string $addr, string $name = ''): string
    {
        if (!self::isValidAddress($addr)) {
            throw new \InvalidArgumentException('Geçersiz e-posta adresi.');
        }
        if ($name === '') {
            return $addr;
        }
        if (self::hasLineBreak($name)) {
            throw new \InvalidArgumentException('Başlık değeri satır sonu içeremez.');
        }
        if (preg_match('/^[\x20-\x7E]*$/', $name)) {
            $name = '"' . addcslashes($name, '"\\') . '"';
        } else {
            $name = self::encodeHeader($name);
        }
        return $name . ' <' . $addr . '>';
    }

    /**
     * İletiyi oluşturur (göndermez). Testler ve send() kullanır.
     * $opt: to_name, reply_to, from, from_name
     * @return array{envelope_from: string, to: string, data: string, message_id: string}
     */
    public static function build(string $to, string $subject, string $text, ?string $html = null, array $opt = []): array
    {
        foreach ([$to, $subject, (string) ($opt['to_name'] ?? ''), (string) ($opt['reply_to'] ?? ''), (string) ($opt['from'] ?? ''), (string) ($opt['from_name'] ?? '')] as $v) {
            if (self::hasLineBreak($v)) {
                throw new \InvalidArgumentException('Başlık değeri satır sonu içeremez.');
            }
        }
        if (!self::isValidAddress($to)) {
            throw new \InvalidArgumentException('Geçersiz alıcı adresi.');
        }
        $from = (string) ($opt['from'] ?? '') ?: self::fromAddress();
        $fromName = array_key_exists('from_name', $opt) ? (string) $opt['from_name'] : self::fromName();
        if (!self::isValidAddress($from)) {
            throw new \InvalidArgumentException('Geçersiz gönderici adresi.');
        }
        $replyTo = (string) ($opt['reply_to'] ?? '');
        if ($replyTo !== '' && !self::isValidAddress($replyTo)) {
            throw new \InvalidArgumentException('Geçersiz yanıt adresi.');
        }
        $domain = substr($from, (int) strrpos($from, '@') + 1);
        $messageId = '<' . bin2hex(random_bytes(12)) . '.' . time() . '@' . $domain . '>';

        $h = [];
        $h[] = 'Date: ' . date(DATE_RFC2822);
        $h[] = 'From: ' . self::formatAddress($from, $fromName);
        $h[] = 'To: ' . self::formatAddress($to, (string) ($opt['to_name'] ?? ''));
        if ($replyTo !== '') {
            $h[] = 'Reply-To: ' . $replyTo;
        }
        $h[] = 'Subject: ' . self::encodeHeader($subject);
        $h[] = 'Message-ID: ' . $messageId;
        $h[] = 'MIME-Version: 1.0';
        $h[] = 'Auto-Submitted: auto-generated';

        $textPart = self::qp($text);
        if ($html === null || $html === '') {
            $h[] = 'Content-Type: text/plain; charset=UTF-8';
            $h[] = 'Content-Transfer-Encoding: quoted-printable';
            $body = $textPart;
        } else {
            $b = '=_ve_' . bin2hex(random_bytes(10));
            $h[] = 'Content-Type: multipart/alternative; boundary="' . $b . '"';
            $body = "This is a multi-part message in MIME format.\r\n\r\n"
                . '--' . $b . "\r\nContent-Type: text/plain; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
                . $textPart . "\r\n"
                . '--' . $b . "\r\nContent-Type: text/html; charset=UTF-8\r\nContent-Transfer-Encoding: quoted-printable\r\n\r\n"
                . self::qp($html) . "\r\n"
                . '--' . $b . "--\r\n";
        }
        return [
            'envelope_from' => $from,
            'to' => $to,
            'data' => implode("\r\n", $h) . "\r\n\r\n" . $body,
            'message_id' => $messageId,
        ];
    }

    /** Satır sonlarını CRLF'ye çevirip quoted-printable kodlar. */
    private static function qp(string $s): string
    {
        $s = str_replace(["\r\n", "\r"], "\n", $s);
        return quoted_printable_encode(str_replace("\n", "\r\n", $s));
    }

    /**
     * Gönderir. Başarıda true; hata olursa false döner, lastError() Türkçe kısa açıklama verir ve hata günlüğe yazılır
     * (alıcı maskeli, içerik yok). Geçersiz girdi (CRLF, adres) de false döner.
     */
    public static function send(string $to, string $subject, string $text, ?string $html = null, array $opt = []): bool
    {
        self::$lastError = '';
        self::$lastFile = '';
        try {
            $msg = self::build($to, $subject, $text, $html, $opt);
        } catch (\InvalidArgumentException $e) {
            self::$lastError = $e->getMessage();
            Logger::error('E-posta oluşturulamadı: ' . $e->getMessage(), ['alici' => self::mask($to)]);
            return false;
        }
        try {
            if (self::transport() === 'file') {
                self::writeFile($msg);
            } else {
                self::smtpSend($msg);
            }
        } catch (\Throwable $e) {
            self::$lastError = self::maskText($e->getMessage());
            Logger::error('E-posta gönderilemedi: ' . self::$lastError, ['alici' => self::mask($to), 'tasima' => self::transport()]);
            return false;
        }
        Logger::info('E-posta gönderildi', ['alici' => self::mask($to), 'tasima' => self::transport()]);
        return true;
    }

    /** Şablonla gönderir (bkz. template()). */
    public static function sendTemplate(string $to, string $subject, string $title, string $body, array $tpl = [], array $opt = []): bool
    {
        $t = self::template($title, $body, $tpl);
        return self::send($to, $subject, $t['text'], $t['html'], $opt);
    }

    /**
     * Basit "Site Adı" şablonu; düz metin önceliklidir, HTML onun sade karşılığıdır.
     * $body: düz metin (boş satırlar paragraf ayırır). $tpl: link, link_label, note (alt not).
     * @return array{text: string, html: string}
     */
    public static function template(string $title, string $body, array $tpl = []): array
    {
        $site = 'Site Adı';
        try {
            $site = Settings::get('site_name', 'Site Adı');
        } catch (\Throwable) {
        }
        $link = (string) ($tpl['link'] ?? '');
        if ($link !== '' && !preg_match('~^https?://~i', $link)) {
            $link = '';
        }
        $label = (string) ($tpl['link_label'] ?? 'Bağlantı');
        $note = (string) ($tpl['note'] ?? 'Bu ileti otomatik olarak gönderilmiştir; lütfen yanıtlamayın.');
        $body = trim(str_replace(["\r\n", "\r"], "\n", $body));

        $text = $site . "\n" . str_repeat('=', mb_strlen($site)) . "\n\n" . $title . "\n\n" . $body . "\n";
        if ($link !== '') {
            $text .= "\n" . $label . ":\n" . $link . "\n";
        }
        $text .= "\n-- \n" . $note . "\n";

        $e = static fn (string $s): string => htmlspecialchars($s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $paras = '';
        foreach (preg_split('/\n{2,}/', $body) ?: [] as $p) {
            $paras .= '<p style="margin:0 0 14px">' . nl2br($e($p), false) . "</p>\n";
        }
        $btn = $link === '' ? '' : '<p style="margin:20px 0"><a href="' . $e($link) . '" style="display:inline-block;padding:10px 18px;background:#1f4d3a;color:#ffffff;text-decoration:none;border-radius:4px">' . $e($label) . '</a></p>'
            . "\n" . '<p style="margin:0 0 14px;font-size:13px;color:#555">Düğme çalışmazsa bu adresi tarayıcınıza yapıştırın:<br>' . $e($link) . '</p>';
        $html = '<!doctype html><html lang="tr"><head><meta charset="utf-8"><title>' . $e($title) . "</title></head>\n"
            . '<body style="margin:0;padding:24px;background:#f4f4f1;font-family:Arial,Helvetica,sans-serif;font-size:15px;line-height:1.5;color:#1d1d1b">' . "\n"
            . '<div style="max-width:560px;margin:0 auto;background:#ffffff;border:1px solid #deded8;padding:24px">' . "\n"
            . '<p style="margin:0 0 18px;font-weight:bold;font-size:18px;color:#1f4d3a">' . $e($site) . "</p>\n"
            . '<h1 style="margin:0 0 16px;font-size:20px">' . $e($title) . "</h1>\n"
            . $paras . $btn . "\n"
            . '<p style="margin:24px 0 0;padding-top:12px;border-top:1px solid #deded8;font-size:12px;color:#666">' . $e($note) . "</p>\n"
            . "</div></body></html>\n";
        return ['text' => $text, 'html' => $html];
    }

    /** file taşıması: .eml dosyası (zarf bilgisi X-Envelope-* başlıklarıyla). */
    private static function writeFile(array $msg): void
    {
        $dir = self::fileDir();
        if (!is_dir($dir) && !@mkdir($dir, 0770, true) && !is_dir($dir)) {
            throw new \RuntimeException('E-posta klasörü oluşturulamadı.');
        }
        if (!is_file($dir . '/.htaccess')) {
            @file_put_contents($dir . '/.htaccess', "Require all denied\n");
            @file_put_contents($dir . '/.gitignore', "*\n");
        }
        $file = $dir . '/' . date('Ymd-His') . '-' . bin2hex(random_bytes(4)) . '.eml';
        $data = 'X-Envelope-From: <' . $msg['envelope_from'] . ">\r\nX-Envelope-To: <" . $msg['to'] . ">\r\n" . $msg['data'];
        if (@file_put_contents($file, $data, LOCK_EX) === false) {
            throw new \RuntimeException('E-posta dosyası yazılamadı.');
        }
        @chmod($file, 0640);
        self::$lastFile = $file;
    }

    public static function fileDir(): string
    {
        if (Config::isTest()) {
            return STORAGE_PATH . Config::testCacheDir() . '/mail-out';
        }
        $d = (string) self::config('file_dir');
        return $d !== '' ? $d : STORAGE_PATH . '/mail-out';
    }

    // ------------------------------------------------------------------ SMTP

    /** @return resource */
    private static function connect()
    {
        $host = (string) self::config('host');
        $port = (int) self::config('port');
        $timeout = max(1, (int) self::config('timeout'));
        $errno = 0;
        $errstr = '';
        $target = (str_contains($host, ':') ? '[' . $host . ']' : $host) . ':' . $port;
        $fp = @stream_socket_client('tcp://' . $target, $errno, $errstr, $timeout);
        if (!is_resource($fp)) {
            throw new \RuntimeException('Posta sunucusuna bağlanılamadı (' . $target . '): ' . ($errstr ?: 'bilinmeyen hata'));
        }
        stream_set_timeout($fp, $timeout);
        return $fp;
    }

    /** @param resource $fp @return array{0:int,1:string[]} */
    private static function read($fp): array
    {
        $lines = [];
        while (($line = fgets($fp, 1024)) !== false) {
            $lines[] = rtrim($line, "\r\n");
            if (strlen($line) < 4 || $line[3] !== '-') {
                break;
            }
        }
        $meta = stream_get_meta_data($fp);
        if (!empty($meta['timed_out'])) {
            throw new \RuntimeException('Posta sunucusu zaman aşımına uğradı.');
        }
        if (!$lines) {
            throw new \RuntimeException('Posta sunucusu bağlantıyı kapattı.');
        }
        return [(int) substr($lines[0], 0, 3), $lines];
    }

    /** @param resource $fp */
    private static function cmd($fp, string $line, array $expect): array
    {
        if (@fwrite($fp, $line . "\r\n") === false) {
            throw new \RuntimeException('Posta sunucusuna yazılamadı.');
        }
        [$code, $lines] = self::read($fp);
        if (!in_array($code, $expect, true)) {
            $verb = strtok($line, ' :') ?: $line;
            throw new \RuntimeException('SMTP ' . $verb . ' reddedildi: ' . implode(' ', $lines));
        }
        return $lines;
    }

    private static function isLocalHost(string $host): bool
    {
        return in_array($host, ['127.0.0.1', '::1', 'localhost'], true);
    }

    /** @param resource $fp @return string[] EHLO yanıtı */
    private static function hello($fp): array
    {
        [$code, $banner] = self::read($fp);
        if ($code !== 220) {
            throw new \RuntimeException('Posta sunucusu hazır değil: ' . implode(' ', $banner));
        }
        $helo = (string) self::config('helo');
        $ehlo = self::cmd($fp, 'EHLO ' . $helo, [250]);
        $host = (string) self::config('host');
        if (!self::isLocalHost($host) && preg_grep('/^250[ -]STARTTLS/i', $ehlo)) {
            self::cmd($fp, 'STARTTLS', [220]);
            if (!@stream_socket_enable_crypto($fp, true, STREAM_CRYPTO_METHOD_TLSv1_2_CLIENT | STREAM_CRYPTO_METHOD_TLSv1_3_CLIENT)) {
                throw new \RuntimeException('STARTTLS kurulamadı.');
            }
            $ehlo = self::cmd($fp, 'EHLO ' . $helo, [250]);
        }
        return $ehlo;
    }

    private static function smtpSend(array $msg): void
    {
        $fp = self::connect();
        try {
            self::hello($fp);
            self::cmd($fp, 'MAIL FROM:<' . $msg['envelope_from'] . '>', [250]);
            self::cmd($fp, 'RCPT TO:<' . $msg['to'] . '>', [250, 251]);
            self::cmd($fp, 'DATA', [354]);
            // Nokta doldurma (RFC 5321 §4.5.2) ve CRLF normalizasyonu
            $data = (string) preg_replace('/\r\n|\r|\n/', "\r\n", $msg['data']);
            $data = (string) preg_replace('/^\./m', '..', $data);
            if (@fwrite($fp, $data . "\r\n.\r\n") === false) {
                throw new \RuntimeException('İleti posta sunucusuna yazılamadı.');
            }
            [$code, $lines] = self::read($fp);
            if ($code !== 250) {
                throw new \RuntimeException('İleti kabul edilmedi: ' . implode(' ', $lines));
            }
            @fwrite($fp, "QUIT\r\n");
        } finally {
            @fclose($fp);
        }
    }

    /**
     * Bağlantı denetimi: bağlan, EHLO, QUIT (ileti göndermez).
     * @return array{ok: bool, banner: string, ehlo: string[], error: string}
     */
    public static function probe(): array
    {
        try {
            $fp = self::connect();
        } catch (\Throwable $e) {
            return ['ok' => false, 'banner' => '', 'ehlo' => [], 'error' => $e->getMessage()];
        }
        try {
            $ehlo = self::hello($fp);
            @fwrite($fp, "QUIT\r\n");
            return ['ok' => true, 'banner' => (string) ($ehlo[0] ?? ''), 'ehlo' => $ehlo, 'error' => ''];
        } catch (\Throwable $e) {
            return ['ok' => false, 'banner' => '', 'ehlo' => [], 'error' => $e->getMessage()];
        } finally {
            @fclose($fp);
        }
    }
}
