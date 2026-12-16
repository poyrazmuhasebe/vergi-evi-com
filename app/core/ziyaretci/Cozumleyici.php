<?php
declare(strict_types=1);

namespace App\Core\Ziyaretci;

/**
 * Ziyaretçi kaydı için yerel, kütüphanesiz çözümleme (düzenli ifadeler):
 *  - tarayıcı kimliği (User-Agent) → cihaz türü, tarayıcı, işletim sistemi, bilinen bot adı;
 *  - yönlendiren adres → yalnız alan adı (www. atılır) ve arama motoru / yapay zekâ asistanı adı. Tam referrer ve sorgu
 *    parametreleri (arama terimi, e-posta bağlantılarındaki kişisel değerler…) hiçbir yere yazılmaz.
 * Kapsam bilerek sınırlıdır: sürüm numaraları tutulmaz (tarayıcılar UA'yı dondurdu; Windows 10/11 ayırt edilemez).
 */
final class Cozumleyici
{
    /** Bilinen botlar: [desen, görünen ad]. İlk eşleşen kazanır; genel desenler en sonda. */
    private const BOTLAR = [
        ['Googlebot|Google-InspectionTool|GoogleOther|Storebot-Google', 'Googlebot'],
        ['AdsBot-Google|Mediapartners-Google|APIs-Google|FeedFetcher-Google|Google-Read-Aloud|Google-Site-Verification', 'Google (diğer)'],
        ['bingbot|BingPreview|msnbot|adidxbot', 'Bingbot'],
        ['YandexBot|YandexImages|YandexMobileBot|YandexMetrika|YandexAccessibilityBot|Yandex(?:[A-Z][a-z]+)+', 'YandexBot'],
        ['DuckDuckBot|DuckAssistBot', 'DuckDuckBot'],
        ['Baiduspider', 'Baiduspider'],
        ['Applebot', 'Applebot'],
        // Yapay zekâ botları üç işe ayrılır ve panelde ayrı sayılır: kullanıcının sorusu anında sayfayı açan getirici (-User; sitenin
        // yanıtta kaynak olarak kullanıldığının doğrudan izi), arama dizini tarayıcısı (SearchBot) ve eğitim verisi tarayıcısı.
        ['ChatGPT-User', 'ChatGPT-User (soru anında)'],
        ['OAI-SearchBot', 'OAI-SearchBot (ChatGPT arama)'],
        ['GPTBot', 'GPTBot (OpenAI)'],
        ['Claude-User', 'Claude-User (soru anında)'],
        ['Claude-SearchBot', 'Claude-SearchBot (Claude arama)'],
        ['ClaudeBot|anthropic-ai', 'Claude (Anthropic)'],
        ['Perplexity-User', 'Perplexity-User (soru anında)'],
        ['PerplexityBot', 'Perplexity'],
        ['MistralAI-User', 'MistralAI-User (soru anında)'],
        ['CCBot', 'Common Crawl'],
        ['Bytespider|TikTokSpider', 'Bytespider'],
        ['meta-externalagent|meta-externalfetcher|FacebookBot', 'Meta'],
        ['facebookexternalhit|facebookcatalog', 'Facebook önizleme'],
        ['Twitterbot', 'X (Twitter) önizleme'],
        ['LinkedInBot', 'LinkedIn önizleme'],
        ['WhatsApp', 'WhatsApp önizleme'],
        ['TelegramBot', 'Telegram önizleme'],
        ['Slackbot|Slack-ImgProxy', 'Slack önizleme'],
        ['Discordbot', 'Discord önizleme'],
        ['AhrefsBot|AhrefsSiteAudit', 'AhrefsBot'],
        ['SemrushBot|SiteAuditBot', 'SemrushBot'],
        ['MJ12bot', 'MJ12bot'],
        ['DotBot', 'DotBot'],
        ['PetalBot', 'PetalBot'],
        ['SeznamBot', 'SeznamBot'],
        ['Amazonbot', 'Amazonbot'],
        ['DataForSeoBot', 'DataForSeoBot'],
        ['BLEXBot', 'BLEXBot'],
        ['UptimeRobot|Pingdom|StatusCake|Better Uptime|Site24x7|HetrixTools', 'Erişilebilirlik izleme'],
        ['Chrome-Lighthouse|Lighthouse|PageSpeed|GTmetrix', 'Hız ölçümü'],
        ['HeadlessChrome|PhantomJS|Puppeteer|Playwright|Selenium|electron', 'Başsız tarayıcı'],
        ['curl/|Wget/|python-requests|python-urllib|aiohttp|httpx|Go-http-client|Java/|okhttp|libwww-perl|Apache-HttpClient|node-fetch|axios/|undici|GuzzleHttp|Scrapy|PostmanRuntime|HTTPie', 'Betik / HTTP istemcisi'],
        ['zgrab|masscan|Nmap|Nuclei|sqlmap|Nikto|WPScan|Expanse|CensysInspect|InternetMeasurement|Palo Alto|ModatScanner|l9explore|fasthttp', 'Tarayıcı / zafiyet tarayıcısı'],
        ['bot\b|bot/|crawl|spider|slurp|scrap|fetch|archiver|monitor|checker|preview|scan', 'Diğer bot'],
    ];

    /** Arama motorları ve yapay zekâ asistanları: [alan adı deseni, görünen ad]. */
    private const MOTORLAR = [
        // Gemini ve eski adı Bard google.com alt alan adındadır: genel Google deseninden önce gelmeli, yoksa organik sayılır.
        ['(^|\.)gemini\.google\.com$|(^|\.)bard\.google\.com$|^com\.google\.android\.apps\.bard$', 'Gemini'],
        ['(^|\.)google\.[a-z.]+$|^googlequicksearchbox$|^com\.google\.android', 'Google'],
        ['(^|\.)bing\.com$', 'Bing'],
        ['(^|\.)yandex\.[a-z.]+$|^ya\.ru$', 'Yandex'],
        ['(^|\.)duckduckgo\.com$', 'DuckDuckGo'],
        ['(^|\.)search\.yahoo\.com$|(^|\.)yahoo\.com$', 'Yahoo'],
        ['(^|\.)ecosia\.org$', 'Ecosia'],
        ['(^|\.)search\.brave\.com$', 'Brave Search'],
        ['(^|\.)qwant\.com$', 'Qwant'],
        ['(^|\.)startpage\.com$', 'Startpage'],
        ['(^|\.)baidu\.com$', 'Baidu'],
        ['(^|\.)yaani\.com\.tr$', 'Yaani'],
        ['(^|\.)chatgpt\.com$|(^|\.)openai\.com$', 'ChatGPT'],
        ['(^|\.)perplexity\.ai$', 'Perplexity'],
        ['(^|\.)copilot\.microsoft\.com$|(^|\.)copilot\.com$', 'Copilot'],
        ['(^|\.)claude\.ai$|(^|\.)claude\.com$', 'Claude'],
        ['(^|\.)grok\.com$', 'Grok'],
        ['(^|\.)deepseek\.com$', 'DeepSeek'],
        ['(^|\.)chat\.mistral\.ai$', 'Mistral'],
    ];

    /**
     * utm_source değeri → [alan adı, asistan]. Yapay zekâ uygulamaları bağlantıya utm_source ekler ama mobil uygulamalar ve
     * noreferrer bağlantılar Referer göndermez; bu ziyaretler aksi hâlde "doğrudan" görünür. Yalnız bu listedeki değerler tanınır:
     * serbest utm metni (kampanya adı, kişisel değer) hiçbir yere yazılmaz.
     */
    private const UTM_ASISTANLAR = [
        'chatgpt.com' => ['chatgpt.com', 'ChatGPT'], 'chatgpt' => ['chatgpt.com', 'ChatGPT'], 'chat.openai.com' => ['chatgpt.com', 'ChatGPT'],
        'openai' => ['chatgpt.com', 'ChatGPT'], 'openai.com' => ['chatgpt.com', 'ChatGPT'],
        'perplexity' => ['perplexity.ai', 'Perplexity'], 'perplexity.ai' => ['perplexity.ai', 'Perplexity'], 'www.perplexity.ai' => ['perplexity.ai', 'Perplexity'],
        'copilot' => ['copilot.microsoft.com', 'Copilot'], 'copilot.com' => ['copilot.microsoft.com', 'Copilot'],
        'copilot.microsoft.com' => ['copilot.microsoft.com', 'Copilot'],
        'gemini' => ['gemini.google.com', 'Gemini'], 'gemini.google.com' => ['gemini.google.com', 'Gemini'], 'bard' => ['gemini.google.com', 'Gemini'],
        'claude' => ['claude.ai', 'Claude'], 'claude.ai' => ['claude.ai', 'Claude'],
        'grok' => ['grok.com', 'Grok'], 'grok.com' => ['grok.com', 'Grok'],
        'deepseek' => ['chat.deepseek.com', 'DeepSeek'], 'chat.deepseek.com' => ['chat.deepseek.com', 'DeepSeek'],
        'mistral' => ['chat.mistral.ai', 'Mistral'], 'chat.mistral.ai' => ['chat.mistral.ai', 'Mistral'],
    ];

    /**
     * İsteğin giriş kaynağı: [dış kaynak alan adı, motor, site içi önceki yol]. Referer'dan çıkan motor ve site içi gezinti önce gelir;
     * ikisi de yoksa (Referer yok ya da tanınmayan bir dış site) yapay zekâ utm_source'u kaynak sayılır.
     *
     * @return array{0: string, 1: string, 2: string}
     */
    public static function giris(string $referer, string $kendiHost, string $tabanYol, mixed $utmSource): array
    {
        [$kaynak, $motor] = self::kaynak($referer, $kendiHost);
        $icOnceki = $kaynak === '' ? self::icYol($referer, $kendiHost, $tabanYol) : '';
        if ($motor === '' && $icOnceki === '' && is_string($utmSource)) {
            [$utmKaynak, $utmMotor] = self::utmAsistan($utmSource);
            if ($utmMotor !== '') {
                return [$utmKaynak, $utmMotor, ''];
            }
        }
        return [$kaynak, $motor, $icOnceki];
    }

    /** @return array{0: string, 1: string} tanınmayan değer → ['', ''] */
    public static function utmAsistan(string $utmSource): array
    {
        $v = strtolower(trim($utmSource));
        return self::UTM_ASISTANLAR[$v] ?? ['', ''];
    }

    /**
     * @return array{cihaz: string, tarayici: string, os: string, bot: string}
     *         cihaz: masaustu | mobil | tablet | bot | diger
     */
    public static function ua(string $ua, bool $dilVar = true): array
    {
        $ua = trim($ua);
        $bot = self::bot($ua);
        if ($bot === '' && ($ua === '' || !$dilVar)) {
            // Tarayıcılar her sayfa isteğinde Accept-Language gönderir; göndermeyen ya da UA'sız istemci otomasyon sayılır.
            $bot = $ua === '' ? 'Tarayıcı kimliği yok' : 'Dil başlığı yok (otomasyon)';
        }
        return [
            'cihaz' => $bot !== '' ? 'bot' : self::cihaz($ua),
            'tarayici' => self::tarayici($ua),
            'os' => self::os($ua),
            'bot' => $bot,
        ];
    }

    public static function bot(string $ua): string
    {
        foreach (self::BOTLAR as [$desen, $ad]) {
            if (preg_match('#' . $desen . '#i', $ua)) {
                return $ad;
            }
        }
        return '';
    }

    public static function cihaz(string $ua): string
    {
        if ($ua === '') {
            return 'diger';
        }
        if (preg_match('/iPad|Tablet|PlayBook|Silk\/|Kindle|SM-T\d|Tab\b/i', $ua) || (str_contains($ua, 'Android') && !str_contains($ua, 'Mobile'))) {
            return 'tablet';
        }
        if (preg_match('/Mobi|iPhone|iPod|Android|Windows Phone|Opera Mini|BlackBerry/i', $ua)) {
            return 'mobil';
        }
        if (preg_match('/Windows NT|Macintosh|X11|Linux|CrOS/i', $ua)) {
            return 'masaustu';
        }
        return 'diger';
    }

    public static function tarayici(string $ua): string
    {
        $liste = [
            ['Edg(?:e|A|iOS)?/', 'Edge'], ['OPR/|Opera', 'Opera'], ['YaBrowser', 'Yandex Browser'], ['SamsungBrowser', 'Samsung Internet'],
            ['UCBrowser', 'UC Browser'], ['Vivaldi', 'Vivaldi'], ['Brave', 'Brave'], ['FxiOS|Firefox/', 'Firefox'],
            ['CriOS|Chrome/|Chromium', 'Chrome'], ['Version/[\d.]+.*Safari/|Mobile/\w+ Safari', 'Safari'], ['MSIE |Trident/', 'Internet Explorer'],
        ];
        foreach ($liste as [$d, $ad]) {
            if (preg_match('#' . $d . '#', $ua)) {
                return $ad;
            }
        }
        return $ua === '' ? '' : 'Diğer';
    }

    public static function os(string $ua): string
    {
        $liste = [
            ['Windows Phone', 'Windows Phone'], ['Windows', 'Windows'], ['iPhone|iPod', 'iOS'], ['iPad', 'iPadOS'], ['Android', 'Android'],
            ['CrOS', 'ChromeOS'], ['Mac OS X|Macintosh', 'macOS'], ['Ubuntu|Fedora|Debian|Linux|X11', 'Linux'],
        ];
        foreach ($liste as [$d, $ad]) {
            if (preg_match('#' . $d . '#', $ua)) {
                return $ad;
            }
        }
        return $ua === '' ? '' : 'Diğer';
    }

    /**
     * Yönlendiren adres → [alan adı, motor]. Kendi sitemizden gelen (iç gezinti) ya da geçersiz adres → ['', ''].
     * Yalnız alan adı döner: yol, sorgu dizesi ve parça atılır.
     *
     * @return array{0: string, 1: string}
     */
    public static function kaynak(string $referer, string $kendiHost): array
    {
        $referer = trim($referer);
        if ($referer === '') {
            return ['', ''];
        }
        if (str_starts_with($referer, 'android-app://')) {
            $host = strtolower((string) strtok(substr($referer, 14), '/'));
        } else {
            $host = strtolower((string) parse_url($referer, PHP_URL_HOST));
        }
        $host = (string) preg_replace('/^www\d?\./', '', rtrim($host, '.'));
        if ($host === '' || strlen($host) > 100 || !preg_match('/^[a-z0-9.\-_\[\]:]+$/', $host)) {
            return ['', ''];
        }
        $kendi = (string) preg_replace('/^www\d?\./', '', strtolower((string) preg_replace('/:\d+$/', '', $kendiHost)));
        if ($kendi !== '' && ($host === $kendi || str_ends_with($host, '.' . $kendi))) {
            return ['', ''];
        }
        foreach (self::MOTORLAR as [$d, $ad]) {
            if (preg_match('#' . $d . '#', $host)) {
                return [$host, $ad];
            }
        }
        return [$host, ''];
    }

    /** Sosyal ağlar ve mesajlaşma (kaynak alan adı deseni). Eşleşen yönlendiren "sosyal" kanalına girer. */
    private const SOSYAL = '(^|\\.)(facebook\\.com|fb\\.me|instagram\\.com|t\\.co|x\\.com|twitter\\.com|linkedin\\.com|lnkd\\.in|youtube\\.com|youtu\\.be'
        . '|reddit\\.com|pinterest\\.[a-z.]+|tiktok\\.com|t\\.me|telegram\\.org|whatsapp\\.com|wa\\.me|threads\\.net|bsky\\.app|eksisozluk\\.com|vk\\.com)$'
        . '|^com\\.(facebook|instagram|whatsapp|linkedin|twitter)\\.';

    /** Yapay zekâ asistanları (MOTORLAR'daki görünen adlar): "asistan" kanalı. */
    public const ASISTANLAR = ['ChatGPT', 'Perplexity', 'Gemini', 'Copilot', 'Claude', 'Grok', 'DeepSeek', 'Mistral'];

    /** Kanal kodları → panel etiketi. */
    public const KANALLAR = ['organik' => 'Arama motoru', 'asistan' => 'Yapay zekâ asistanı', 'sosyal' => 'Sosyal medya', 'yonlendiren' => 'Yönlendiren site',
        'gomme' => 'Gömülü araç', 'dogrudan' => 'Doğrudan', 'ic' => 'İç (oturum aşımından sonra)'];

    /**
     * Ziyaretin kanalı (ilk isteğinden): gömme (/gom/…) > arama motoru > asistan > sosyal > yönlendiren site > iç (site içi Referer ile
     * başlayan ziyaret: 30 dk aradan sonra açık sekmeden devam) > doğrudan (Referer yok).
     */
    public static function kanal(string $kaynak, string $motor, string $icOnceki, string $yol): string
    {
        if ($yol === '/gom' || str_starts_with($yol, '/gom/')) {
            return 'gomme';
        }
        if ($motor !== '') {
            return in_array($motor, self::ASISTANLAR, true) ? 'asistan' : 'organik';
        }
        if ($kaynak !== '') {
            return preg_match('#' . self::SOSYAL . '#', $kaynak) ? 'sosyal' : 'yonlendiren';
        }
        return $icOnceki !== '' ? 'ic' : 'dogrudan';
    }

    /**
     * Site içi Referer → yalnız yol (sorgu dizesi ve parça atılır; alt klasör kurulumunda taban yol çıkarılır; Request::path ile aynı
     * biçim). Dış ya da geçersiz Referer → "". Arama sayfasının ?q= değeri gibi kişisel olabilecek parametreler asla saklanmaz.
     */
    public static function icYol(string $referer, string $kendiHost, string $tabanYol = ''): string
    {
        $referer = trim($referer);
        if ($referer === '' || !preg_match('#^https?://#i', $referer)) {
            return '';
        }
        $host = (string) preg_replace('/^www\d?\./', '', strtolower(rtrim((string) parse_url($referer, PHP_URL_HOST), '.')));
        $kendi = (string) preg_replace('/^www\d?\./', '', strtolower((string) preg_replace('/:\d+$/', '', $kendiHost)));
        if ($host === '' || $kendi === '' || $host !== $kendi) {
            return '';
        }
        $yol = rawurldecode((string) parse_url($referer, PHP_URL_PATH));
        if ($tabanYol !== '' && str_starts_with($yol, $tabanYol)) {
            $yol = substr($yol, strlen($tabanYol));
        }
        $yol = '/' . trim($yol, '/');
        return mb_substr(mb_scrub($yol === '/index.php' ? '/' : $yol, 'UTF-8'), 0, 255);
    }

    /** Panel etiketleri */
    public const CIHAZLAR = ['masaustu' => 'Masaüstü', 'mobil' => 'Mobil', 'tablet' => 'Tablet', 'bot' => 'Bot', 'diger' => 'Diğer'];
}
