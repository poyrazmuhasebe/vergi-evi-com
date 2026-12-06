<?php
declare(strict_types=1);

namespace App\Core\Guncelleme;

use App\Core\Config;

/**
 * Ön deneme HTTP dumanı (OG v2 §6.2 a; İP-4): geliştirme sitesini GERÇEK web yığını üzerinden (127.0.0.1, PHP sunucusu, dosya önbelleği)
 * çağırır. Canlının süreç içi gölgesi bunu yapamaz. Yalnız CLI ve yalnız döngü (loopback) adresi: adres config.php
 * `og_on_deneme_http` (varsayılan http://127.0.0.1:8020); başka bir ana makine reddedilir (SSRF yok).
 * Sayfa listesi sitemap.xml'den (yalnız yol kullanılır, ana makine atılır); kurum numarası sayfaları (parametreyle ilgisiz, ~110) hariç.
 * Denetim: 200, CSP başlığı, `<h1`, PHP hata/uyarı izi yok. Önce/sonra karşılaştırılır: yalnız YENİ sorunlar sayılır.
 */
final class HttpDuman
{
    public const GECTI = 'gecti';
    public const BASARISIZ = 'basarisiz';
    public const YAPILAMADI = 'yapilamadi';
    public const VARSAYILAN = 'http://127.0.0.1:8020';
    public const AZAMI_SAYFA = 400;
    public const SURE_SINIRI = 300.0;
    private const HARIC = ['/kurum-numaralari'];
    private const PHP_HATA = '/(?:<b>)?(?:Fatal error|Parse error|Warning|Notice|Deprecated|Uncaught)(?:<\/b>)?:\s.{0,200}\bon line\b/i';

    /** @var callable(string): array{kod: int, basliklar: string, govde: string} */
    private $getir;

    /** @param ?callable $getir testler için (yol → yanıt); null → curl */
    public function __construct(private ?string $taban = null, ?callable $getir = null)
    {
        $this->taban ??= (string) (Config::get('og_on_deneme_http') ?: self::VARSAYILAN);
        $this->getir = $getir ?? [$this, 'curlGetir'];
    }

    public static function tabanGecerli(string $taban): bool
    {
        $p = parse_url($taban);
        return is_array($p) && ($p['scheme'] ?? '') === 'http' && in_array($p['host'] ?? '', ['127.0.0.1', 'localhost', '[::1]', '::1'], true)
            && !isset($p['user']) && (($p['path'] ?? '') === '' || ($p['path'] ?? '') === '/');
    }

    /**
     * @return array{durum: string, neden: string, sayfa: int, sorunlar: array<string, string>, sure_ms: int}
     *         sorunlar: yol => neden (durum gecti ise boş)
     */
    public function tara(): array
    {
        $t0 = microtime(true);
        $s = ['durum' => self::YAPILAMADI, 'neden' => '', 'sayfa' => 0, 'sorunlar' => [], 'sure_ms' => 0];
        $bitir = static function (array $s) use ($t0): array {
            $s['sure_ms'] = (int) round((microtime(true) - $t0) * 1000);
            return $s;
        };
        if (PHP_SAPI !== 'cli' || !self::tabanGecerli((string) $this->taban)) {
            $s['neden'] = 'HTTP duman yalnız komut satırında ve yerel adreste çalışır.';
            return $bitir($s);
        }
        try {
            $sm = ($this->getir)('/sitemap.xml');
        } catch (\Throwable $e) {
            $sm = ['kod' => 0, 'basliklar' => '', 'govde' => ''];
        }
        if ($sm['kod'] !== 200 || !preg_match_all('#<loc>\s*(?:https?://[^/<]+)?(/[^<\s]*)\s*</loc>#i', $sm['govde'], $m)) {
            $s['neden'] = 'Geliştirme sitesine ulaşılamadı (sitemap.xml ' . $sm['kod'] . ').';
            return $bitir($s);
        }
        $yollar = [];
        foreach ($m[1] as $y) {
            $y = html_entity_decode($y, ENT_QUOTES | ENT_XML1, 'UTF-8');
            foreach (self::HARIC as $h) {
                if (str_starts_with($y, $h)) {
                    continue 2;
                }
            }
            if (preg_match('#^/[A-Za-z0-9._~%/\-]*$#', $y)) {
                $yollar[$y] = true;
            }
        }
        $yollar = array_slice(array_keys($yollar), 0, self::AZAMI_SAYFA);
        foreach ($yollar as $yol) {
            if (microtime(true) - $t0 > self::SURE_SINIRI) {
                $s['neden'] = 'HTTP duman süre sınırını aştı.';
                return $bitir($s);
            }
            try {
                $r = ($this->getir)($yol);
            } catch (\Throwable $e) {
                $r = ['kod' => 0, 'basliklar' => '', 'govde' => ''];
            }
            $s['sayfa']++;
            $n = self::denetle($r);
            if ($n !== '') {
                $s['sorunlar'][$yol] = $n;
            }
        }
        $s['durum'] = $s['sorunlar'] === [] ? self::GECTI : self::BASARISIZ;
        return $bitir($s);
    }

    /** @param array{kod: int, basliklar: string, govde: string} $r @return string sorun ('' = sağlam) */
    public static function denetle(array $r): string
    {
        if ($r['kod'] !== 200) {
            return 'HTTP ' . $r['kod'];
        }
        if (stripos($r['basliklar'], 'content-security-policy:') === false) {
            return 'CSP başlığı yok';
        }
        if (stripos($r['govde'], '<h1') === false) {
            return '<h1> yok';
        }
        if (preg_match(self::PHP_HATA, $r['govde'])) {
            return 'PHP hata/uyarı izi';
        }
        return '';
    }

    /**
     * Önce/sonra: yalnız YENİ sorunlar (taban sorunları 'onceden'). Taban yoksa (yapılamadı) sonraki sorunların hepsi yeni sayılır.
     * @return array{durum: string, neden: string, sayfa: int, sorunlar: string[], onceden: string[], sure_ms: int}
     */
    public static function karsilastir(?array $once, array $sonra): array
    {
        $out = ['durum' => $sonra['durum'], 'neden' => (string) $sonra['neden'], 'sayfa' => (int) $sonra['sayfa'], 'sorunlar' => [], 'onceden' => [],
            'sure_ms' => (int) $sonra['sure_ms'] + (int) ($once['sure_ms'] ?? 0)];
        if ($sonra['durum'] === self::YAPILAMADI) {
            return $out;
        }
        $taban = $once !== null && $once['durum'] !== self::YAPILAMADI ? (array) $once['sorunlar'] : [];
        foreach ($sonra['sorunlar'] as $yol => $neden) {
            if (isset($taban[$yol])) {
                $out['onceden'][] = $yol . ': ' . $neden;
            } else {
                $out['sorunlar'][] = $yol . ': ' . $neden;
            }
        }
        $out['durum'] = $out['sorunlar'] === [] ? self::GECTI : self::BASARISIZ;
        return $out;
    }

    /** @return array{kod: int, basliklar: string, govde: string} */
    private function curlGetir(string $yol): array
    {
        $ch = curl_init(rtrim((string) $this->taban, '/') . $yol);
        $bas = '';
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 3, CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_PROTOCOLS => CURLPROTO_HTTP, CURLOPT_USERAGENT => 'VergiEvi-OnDeneme/1 (bot; yerel duman denetimi)',
            CURLOPT_HTTPHEADER => ['Accept: text/html,application/xml'],
            CURLOPT_HEADERFUNCTION => static function ($c, string $h) use (&$bas): int {
                $bas .= $h;
                return strlen($h);
            },
        ]);
        $govde = curl_exec($ch);
        $kod = (int) curl_getinfo($ch, CURLINFO_RESPONSE_CODE);
        curl_close($ch);
        return ['kod' => $govde === false ? 0 : $kod, 'basliklar' => $bas, 'govde' => is_string($govde) ? $govde : ''];
    }
}
