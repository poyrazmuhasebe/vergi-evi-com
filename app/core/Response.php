<?php
declare(strict_types=1);

namespace App\Core;

final class Response
{
    /** Belirteçli sayfa (parola yenileme, e-posta onayı): Referrer-Policy securityHeaders() tarafından ezilmez. */
    private static bool $noReferrer = false;

    /** Bu yanıtta yönlendiren adres hiç gönderilmesin (adres satırında gizli belirteç var). */
    public static function noReferrer(): void
    {
        self::$noReferrer = true;
        header('Referrer-Policy: no-referrer');
    }

    public static function isNoReferrer(): bool
    {
        return self::$noReferrer;
    }

    public static function redirect(string $to, int $code = 302): never
    {
        if (!preg_match('#^https?://#', $to)) {
            $to = url($to);
        }
        header('Location: ' . $to, true, $code);
        exit;
    }

    public static function back(string $fallback = '/'): never
    {
        $ref = $_SERVER['HTTP_REFERER'] ?? '';
        // Yalnızca aynı siteye geri dön (açık yönlendirme engeli).
        $own = parse_url(Request::baseUrl(), PHP_URL_HOST);
        if ($ref !== '' && is_string($own) && parse_url($ref, PHP_URL_HOST) === $own) {
            header('Location: ' . $ref, true, 302);
            exit;
        }
        self::redirect($fallback);
    }

    public static function json(array $data, int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store');
        echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        exit;
    }

    public static function text(string $body, string $type = 'text/plain', int $code = 200): never
    {
        http_response_code($code);
        header('Content-Type: ' . $type . '; charset=UTF-8');
        echo $body;
        exit;
    }

    public static function download(string $body, string $filename, string $type): never
    {
        $safe = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'dosya';
        header('Content-Type: ' . $type);
        header('Content-Disposition: attachment; filename="' . $safe . '"');
        header('Content-Length: ' . strlen($body));
        header('Cache-Control: no-store');
        echo $body;
        exit;
    }

    /** Tüm HTML yanıtlarında gönderilen güvenlik başlıkları. */
    public static function securityHeaders(): void
    {
        header('X-Content-Type-Options: nosniff');
        if (Embed::active()) {
            // Gömme sayfaları (/gom/*) başka sitelerde iframe içinde açılır: X-Frame-Options yerine izinli üst çerçeveler.
            header_remove('X-Frame-Options');
            header('Content-Security-Policy: ' . self::csp(Embed::frameAncestors()));
        } else {
            header('X-Frame-Options: SAMEORIGIN');
            header('Content-Security-Policy: ' . self::csp("'self'"));
        }
        header('Referrer-Policy: ' . (self::$noReferrer ? 'no-referrer' : 'strict-origin-when-cross-origin'));
        header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
        if (Request::isHttps()) {
            header('Strict-Transport-Security: max-age=31536000; includeSubDomains');
        }
    }

    /**
     * İçerik güvenlik politikası (ön yüz, gömme ve yönetim paneli için tek politika). Satır içi betik çalışmaz:
     * sayfa betikleri assets/js altındadır, PHP verisi <script type="application/json"> bloklarıyla taşınır (çalıştırılmaz).
     * Stil özniteliği/blokları (tema renkleri, @font-face, style="") için style-src 'unsafe-inline' bilinçli olarak açıktır.
     * Ek kaynaklar yalnız ayarlardan gelir:
     *  - ga_id (G-XXXX) geçerliyse Google Analytics 4 (gtag.js betiği ve ölçüm istekleri; yükleme yine çerez onayına bağlı, site.js)
     *  - head_code / body_end_code (yönetici girişli ham kod): dış betik adresinin kökeni script-src'ye, satır içi betiğin
     *    SHA-256 özeti script-src'ye, iframe kökeni frame-src'ye eklenir. Kodun kendisinin dinamik yüklediği başka alan adları
     *    (ör. bir etiket yöneticisinin çağırdığı betikler) politikada yoktur; bu tür kod eklenirse tarayıcı konsolu kontrol edilmeli.
     * e-Arşiv fatura görüntüleme yanıtı (GİB HTML'i) bu politikayı kullanmaz; kendi sandbox'lı politikası vardır (InvoiceHtml::CSP).
     *
     * @param string $frameAncestors frame-ancestors değeri ('self' ya da Embed::frameAncestors())
     */
    public static function csp(string $frameAncestors): string
    {
        $script = ["'self'"];
        $connect = ["'self'"];
        $frame = ["'self'"];
        // Veritabanı yokken (kurulum/hata sayfası) ayarsız temel politika.
        $get = static function (string $k): string {
            try {
                return Settings::get($k);
            } catch (\Throwable) {
                return '';
            }
        };
        if (preg_match('/^G-[A-Z0-9]+$/', $get('ga_id'))) {
            $script[] = 'https://www.googletagmanager.com';
            array_push($connect, 'https://www.googletagmanager.com', 'https://*.google-analytics.com', 'https://*.analytics.google.com');
        }
        foreach (['head_code', 'body_end_code'] as $key) {
            $code = $get($key);
            if ($code === '') {
                continue;
            }
            [$s, $f] = self::codeSources($code);
            array_push($script, ...$s);
            array_push($frame, ...$f);
        }
        $list = static fn (array $a): string => implode(' ', array_values(array_unique($a)));
        return "default-src 'self'; script-src " . $list($script) . "; style-src 'self' 'unsafe-inline'; img-src 'self' data: https:; "
            . "font-src 'self'; connect-src " . $list($connect) . '; frame-src ' . $list($frame) . "; object-src 'none'; "
            . "base-uri 'self'; form-action 'self'; frame-ancestors " . $frameAncestors;
    }

    /**
     * Yönetici girişli ham koddaki betik/iframe kaynakları.
     * @return array{0: string[], 1: string[]} [script-src ekleri, frame-src ekleri]
     */
    public static function codeSources(string $html): array
    {
        $script = [];
        $frame = [];
        $origin = static function (string $url): ?string {
            $url = html_entity_decode(trim($url), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            if (str_starts_with($url, '//')) {
                $url = 'https:' . $url;
            }
            $p = parse_url($url);
            if (!is_array($p) || ($p['scheme'] ?? '') !== 'https' || !isset($p['host']) || !preg_match('/^[a-z0-9.-]+$/i', $p['host'])) {
                return null;
            }
            return 'https://' . strtolower($p['host']) . (isset($p['port']) ? ':' . (int) $p['port'] : '');
        };
        preg_match_all('#<script\b([^>]*)>(.*?)</script\s*>#is', $html, $m, PREG_SET_ORDER);
        foreach ($m as [, $attrs, $body]) {
            if (preg_match('/\bsrc\s*=\s*(["\']?)([^"\'\s>]+)\1/i', $attrs, $src)) {
                if (($o = $origin($src[2])) !== null) {
                    $script[] = $o;
                }
                continue;
            }
            // Veri blokları (JSON, ld+json, şablon) çalıştırılmaz; yalnız JS türleri özetlenir.
            if (preg_match('/\btype\s*=\s*(["\']?)([^"\'\s>]+)\1/i', $attrs, $t)
                && !in_array(strtolower($t[2]), ['text/javascript', 'application/javascript', 'module'], true)) {
                continue;
            }
            if ($body !== '') {
                // Tarayıcı ayrıştırmadan önce CRLF/CR → LF yapar; özet aynı metin üzerinden alınır (textarea CRLF gönderir).
                $script[] = "'sha256-" . base64_encode(hash('sha256', str_replace(["\r\n", "\r"], "\n", $body), true)) . "'";
            }
        }
        preg_match_all('/<iframe\b[^>]*\bsrc\s*=\s*(["\']?)([^"\'\s>]+)\1/i', $html, $fm, PREG_SET_ORDER);
        foreach ($fm as $x) {
            if (($o = $origin($x[2])) !== null) {
                $frame[] = $o;
            }
        }
        return [$script, $frame];
    }
}
