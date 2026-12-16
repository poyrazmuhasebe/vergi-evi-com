<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Asistan\Eslestirici;
use App\Core\Asistan\Kayit;
use App\Core\Asistan\Veri;
use App\Core\Config;
use App\Core\RateLimit;
use App\Core\Request;

/**
 * Sohbet asistanının JSON uçları. Oturum açmaz (App::run istisnası), çerez yazmaz, yalnız JSON döner.
 *  - GET /asistan/veri  düğümler + WhatsApp bilgisi; ETag ve kısa önbellek (304 destekli).
 *  - POST /asistan/sor  gövdede q, d=<bağlam düğümü> (form ya da JSON; CSRF'siz, oturumsuz); IP başına dakikada SOR_SINIRI. Yanıt önbelleklenmez.
 *  - GET /asistan/olay  ?d=<düğüm>&o=acildi|cozuldu|whatsapp|baglanti; anonim günlük sayaç, 204. IP başına dakikada OLAY_SINIRI.
 * Sayaçların yan etkisi GET'te olsa da CSRF gerekmez: kimliksiz, anonim, hız sınırlı; başka sitenin tetiklemesi yalnız bir sayacı artırır.
 * Asistan kapalıyken (asistan_aktif = 0) uçlar 404 döner.
 */
final class AsistanController
{
    public const SOR_SINIRI = 30;
    public const OLAY_SINIRI = 60;
    public const VERI_ONBELLEK_SN = 300;

    public function veri(Request $req): void
    {
        if (!Veri::aktif()) {
            self::json(404, ['hata' => 'Yardım penceresi kapalı.']);
            return;
        }
        $govde = self::kodla(Veri::veri());
        $etag = '"' . substr(sha1($govde), 0, 20) . '"';
        header('ETag: ' . $etag);
        header('Cache-Control: public, max-age=' . self::VERI_ONBELLEK_SN);
        $gelen = (string) ($_SERVER['HTTP_IF_NONE_MATCH'] ?? '');
        if ($gelen !== '' && in_array($etag, array_map(static fn ($e) => trim(str_replace('W/', '', $e)), explode(',', $gelen)), true)) {
            self::basliklar();
            http_response_code(304);
            return;
        }
        self::ham(200, $govde);
    }

    public function sor(Request $req): void
    {
        if (!Veri::aktif()) {
            self::json(404, ['hata' => 'Yardım penceresi kapalı.']);
            return;
        }
        if (!self::sinir('asistan-sor', self::SOR_SINIRI)) {
            return;
        }
        // Gövde form (application/x-www-form-urlencoded) ya da JSON olabilir; sorgu dizesi okunmaz
        $j = $req->json();
        $q = $_POST['q'] ?? $j['q'] ?? '';
        $d = $_POST['d'] ?? $j['d'] ?? '';
        $q = is_string($q) ? Eslestirici::temizle($q) : '';
        $d = is_string($d) && preg_match('/^[a-z0-9][a-z0-9_-]{0,59}$/', $d) ? $d : '';
        if ($q === '') {
            self::json(400, ['hata' => 'Soru boş.'], false);
            return;
        }
        self::json(200, Eslestirici::sor($q, $d), false);
    }

    public function olay(Request $req): void
    {
        if (!Veri::aktif()) {
            self::json(404, ['hata' => 'Yardım penceresi kapalı.']);
            return;
        }
        if (!self::sinir('asistan-olay', self::OLAY_SINIRI)) {
            return;
        }
        $d = $req->query('d', '');
        $o = $req->query('o', '');
        $d = is_string($d) ? $d : '';
        $o = is_string($o) ? $o : '';
        // Yalnız bilinen olay ve var olan düğüm sayılır: rastgele anahtarlar sayaç tablosunu şişiremez. Yanıt yine 204 (bilgi sızdırmaz).
        if (in_array($o, Kayit::ISTEMCI_OLAYLARI, true) && ($d === '' || isset(Veri::dugumler()[$d]))) {
            Kayit::olay($d, $o);
        }
        self::basliklar();
        header('Cache-Control: no-store');
        http_response_code(204);
    }

    /** IP başına dakikalık sınır (IPv6 /64). Komut satırında yalnız test açıkça isterse uygulanır. Aşıldıysa 429 yazıp false. */
    private static function sinir(string $ad, int $max): bool
    {
        if (PHP_SAPI === 'cli' && !(Config::isTest() && getenv('MUHASEBE_TEST_HIZ_SINIRI') === '1')) {
            return true;
        }
        RateLimit::gc();
        if (RateLimit::hit($ad . ':' . RateLimit::istemci(Request::clientIp()), $max, 60)) {
            return true;
        }
        header('Retry-After: 60');
        self::json(429, ['hata' => 'Çok fazla istek. Lütfen biraz sonra tekrar deneyin.'], false);
        return false;
    }

    private static function basliklar(): void
    {
        header('X-Content-Type-Options: nosniff');
        header('X-Robots-Tag: noindex');
    }

    private static function kodla(array $v): string
    {
        return (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    private static function json(int $kod, array $v, bool $onbellek = true): void
    {
        if (!$onbellek || $kod !== 200) {
            header('Cache-Control: no-store');
        }
        self::ham($kod, self::kodla($v));
    }

    private static function ham(int $kod, string $govde): void
    {
        self::basliklar();
        http_response_code($kod);
        header('Content-Type: application/json; charset=utf-8');
        echo $govde;
    }
}
