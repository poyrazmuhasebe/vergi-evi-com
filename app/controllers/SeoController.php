<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Database;
use App\Core\Request;
use App\Core\Response;
use App\Core\Seo;
use App\Core\Settings;
use App\Core\Tools;

final class SeoController extends Controller
{
    public function sitemap(Request $req): void
    {
        $xml = self::sitemapXml();
        header('Cache-Control: ' . (Request::hostTrusted() ? 'public, max-age=3600' : 'private, no-store'));
        Response::text($xml, 'application/xml');
    }

    /** sitemap.xml metni (test edilebilsin diye ayrı). */
    public static function sitemapXml(): string
    {
        $db = Database::instance();
        $excluded = array_column($db->fetchAll('SELECT route_key FROM seo_meta WHERE in_sitemap = 0 OR robots LIKE ?', ['%noindex%']), 'route_key');
        $excluded = array_flip($excluded);

        $urls = [];
        // lastmod: içeriğin gerçek değişiklik tarihi (araçta content_updated_at → Seo::contentDate); liste sayfalarında içerdiği
        // kayıtların en yenisi. changefreq/priority basılmaz (Google ve Bing yok sayar).
        $add = static function (string $key, string $p, ?string $mod) use (&$urls, $excluded): void {
            if (!isset($excluded[$key])) {
                $urls[] = [url($p), $mod];
            }
        };
        $max = static function (array $dates): ?string {
            $dates = array_filter($dates, static fn ($d) => is_string($d) && $d !== '' && strtotime($d) !== false);
            return $dates ? (string) max(array_map('strval', $dates)) : null;
        };
        $value = static function (string $sql) use ($db): ?string {
            try {
                $v = $db->value($sql);
                return is_string($v) && $v !== '' ? $v : null;
            } catch (\Throwable) {
                return null;
            }
        };

        $tools = array_values(array_filter(Tools::active(), static fn ($t) => ($t['status'] ?? '') !== 'beta')); // beta: noindex, sitemap dışı
        $byCat = [];
        foreach ($tools as $t) {
            $byCat[(int) $t['category_id']][] = Seo::contentDate($t);
        }
        $allTools = $max(array_map([Seo::class, 'contentDate'], $tools));
        $add('home', '/', $allTools);
        $add('hub', '/araclar', $allTools);
        foreach (Tools::categories() as $c) {
            $add('category:' . $c['slug'], '/kategori/' . $c['slug'], $max([...($byCat[(int) $c['id']] ?? []), $c['updated_at'] ?? null]));
        }
        foreach ($tools as $t) {
            $add('tool:' . $t['slug'], '/araclar/' . $t['slug'], Seo::contentDate($t));
        }
        $add('page:kurum-numaralari', '/kurum-numaralari', $max([
            $value('SELECT MAX(updated_at) FROM kurumlar WHERE is_active = 1'), $value('SELECT MAX(updated_at) FROM kurum_numaralari'),
        ]));
        // İl sayfaları (/kurum-numaralari/il/{il}): yalnız yayımlanan kurumu olan iller; lastmod ilin kurumlarının en yenisi
        foreach (\App\Core\KurumRehberi::iller(\App\Core\KurumRehberi::publicData()) as $ilSlug => $ilVeri) {
            $add('kurum-il:' . $ilSlug, '/kurum-numaralari/il/' . $ilSlug, $max(array_map([\App\Core\KurumRehberi::class, 'sonGuncelleme'], $ilVeri['kurumlar'])));
        }
        // Kurum sayfaları (/kurum-numaralari/{slug}): ince içerik (KurumRehberi::inceMi, noindex) dışarıda; lastmod kurum + numaraları
        foreach (\App\Core\KurumRehberi::publicData() as $k) {
            if (($k['slug'] ?? '') !== '' && !\App\Core\KurumRehberi::inceMi($k)) {
                $add('kurum:' . $k['slug'], \App\Core\KurumRehberi::sayfaYolu($k), \App\Core\KurumRehberi::sonGuncelleme($k));
            }
        }
        $add('takvim', '/beyanname-takvimi', $value('SELECT MAX(updated_at) FROM takvim WHERE is_active = 1'));
        // Resmî kurum haberleri: kayıtlar dış bağlantıdır (ayrı sayfa yok); liste sayfası tek adres, lastmod en son bulunan kayıt
        $add('haberler', '/haberler', $value('SELECT MAX(bulundu) FROM resmi_duyurular WHERE gizli = 0'));
        if (\App\Core\Embed::enabled()) {
            $add('gom', '/gom', $allTools); // gömme tanıtım sayfası (liste araçlardan üretilir); /gom/{slug} noindex, haritada yok
        }
        $pages = $db->fetchAll('SELECT * FROM pages WHERE is_active = 1');
        foreach (array_keys(PageController::SECTIONS) as $sec) {
            // Sayfa tarihi metin + yer tutucu verisi (PageController::modified; OG oran güncellemesi lastmod'u ilerletir)
            $add('section:' . $sec, '/' . $sec, $max(array_map([PageController::class, 'modified'], array_filter($pages, static fn ($p) => $p['section'] === $sec))));
        }
        foreach ($pages as $p) {
            if (str_contains(\App\Core\LegalText::apply((string) $p['content']), \App\Core\LegalText::MISSING)) {
                continue; // veri sorumlusu bilgisi girilmemiş yasal sayfa noindex'tir
            }
            $add('page:' . $p['slug'], PageController::pathOf($p), PageController::modified($p));
        }

        $xml = '<?xml version="1.0" encoding="UTF-8"?>' . "\n" . '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
        foreach ($urls as [$loc, $mod]) {
            $xml .= '  <url><loc>' . e($loc) . '</loc>';
            if ($mod) {
                $xml .= '<lastmod>' . date('Y-m-d', strtotime($mod)) . '</lastmod>';
            }
            $xml .= '</url>' . "\n";
        }
        return $xml . '</urlset>';
    }

    public function robots(Request $req): void
    {
        Response::text(self::robotsText(), 'text/plain');
    }

    /**
     * robots.txt'de adıyla açık yazılan arama ve yapay zekâ botları (robots belirteci). Kullanıcının sorusu anında sayfayı açan
     * getiriciler (ChatGPT-User, Claude-User, Perplexity-User), yanıt motorlarının arama dizini tarayıcıları (OAI-SearchBot,
     * Claude-SearchBot, PerplexityBot, Bingbot) ve eğitim verisi tarayıcıları (GPTBot, ClaudeBot, Google-Extended,
     * Applebot-Extended, CCBot) siteye açıktır. Adıyla yazılması, panelden yanlışlıkla konan bir "User-agent: *" engelinin testte ve
     * kayıtta yakalanmasını sağlar.
     */
    public const AI_BOTLARI = ['OAI-SearchBot', 'ChatGPT-User', 'GPTBot', 'ClaudeBot', 'Claude-SearchBot', 'Claude-User', 'PerplexityBot',
        'Perplexity-User', 'Google-Extended', 'Applebot-Extended', 'CCBot', 'Bingbot'];

    /**
     * Varsayılan robots kuralları (her gruba aynen yazılır). Yönetim paneli yolu burada YAZILMAZ: robots.txt herkese açıktır ve
     * tahmin edilemez yolu ilan eder; panel yanıtları bunun yerine X-Robots-Tag: noindex, nofollow (App::run) ve meta robots taşır.
     * Kurum numarası talep formu (?talep=…) ve hata bildirim formunun sayfa parametreli adresleri (/hata-bildir?sayfa=…, her araç
     * sayfasından bağlantı) oturum açan, noindex form sayfalarıdır; taranmaz (tarama bütçesi). /hata-bildir'in kendisi açık.
     * /arama burada engellenmez: sayfa noindex'tir ve engellenen sayfanın noindex etiketini arama motoru göremez.
     */
    private const VARSAYILAN_KURALLAR = ['Allow: /', 'Disallow: /hata-bildir?', 'Disallow: /kurum-numaralari?talep='];

    /** robots.txt metni. Yönetim paneli yolu (config admin_path) hiçbir durumda yazılmaz. */
    public static function robotsText(): string
    {
        $custom = Settings::get('robots_txt');
        if ($custom === '') {
            // Robots grupları birleşmez: adıyla eşleşen bot yalnız kendi grubunu okur ve "*" grubunu yok sayar. Bu yüzden her grup
            // kuralların tamamını taşır; bir Disallow yalnız "*" grubuna eklenirse adı yazılı botlar için geçersiz kalır.
            $gruplar = [];
            foreach (['*', ...self::AI_BOTLARI] as $ua) {
                $gruplar[] = 'User-agent: ' . $ua . "\n" . implode("\n", self::VARSAYILAN_KURALLAR);
            }
            $custom = implode("\n\n", $gruplar) . "\n";
        } else {
            // Panelden girilmiş özel metin olduğu gibi yayımlanır; yalnız yönetim yolu geçen satırlar çıkarılır.
            $admin = '/' . trim((string) \App\Core\Config::get('admin_path', 'yonetim'), '/');
            $custom = implode("\n", array_filter(preg_split('/\R/', $custom) ?: [], static fn (string $l): bool =>
                !preg_match('#' . preg_quote($admin, '#') . '(?:/|\s|\*|$)#i', $l)));
        }
        if (Settings::get('site_indexing', '1') !== '1') {
            $custom = "User-agent: *\nDisallow: /\n";
        }
        return rtrim($custom) . "\n\nSitemap: " . url('/sitemap.xml') . "\n";
    }

    /**
     * Verilen robots metninde $yol adresi taranamayan botlar (RFC 9309: bot adıyla eşleşen grup, yoksa "*" grubu; en uzun eşleşen
     * kural kazanır, eşitlikte Allow). Panelde özel metin kaydedilirken uyarı ve testler için; * ve $ joker karakterleri desteklenir.
     *
     * @param list<string> $botlar
     * @return list<string>
     */
    public static function engellenenBotlar(string $robots, string $yol = '/', array $botlar = self::AI_BOTLARI): array
    {
        $gruplar = []; // [User-agent listesi, [[allow?, desen], ...]]
        $uaListesi = [];
        $kurallar = [];
        $kuralGeldi = false;
        $kapat = static function () use (&$gruplar, &$uaListesi, &$kurallar): void {
            if ($uaListesi) {
                $gruplar[] = [$uaListesi, $kurallar];
            }
            $uaListesi = [];
            $kurallar = [];
        };
        foreach (preg_split('/\R/', $robots) ?: [] as $satir) {
            $satir = trim((string) preg_replace('/#.*$/', '', $satir));
            if (!preg_match('/^([A-Za-z-]+)\s*:\s*(.*)$/', $satir, $m)) {
                continue;
            }
            $alan = strtolower($m[1]);
            $deger = trim($m[2]);
            if ($alan === 'user-agent') {
                if ($kuralGeldi) {
                    $kapat();
                    $kuralGeldi = false;
                }
                $uaListesi[] = strtolower($deger);
            } elseif ($alan === 'allow' || $alan === 'disallow') {
                $kuralGeldi = true;
                if ($deger !== '') {
                    $kurallar[] = [$alan === 'allow', $deger];
                }
            }
        }
        $kapat();

        $engelli = [];
        foreach ($botlar as $bot) {
            $secili = null;
            $yildiz = null;
            foreach ($gruplar as [$aj, $kr]) {
                if (in_array(strtolower($bot), $aj, true)) {
                    $secili = array_merge($secili ?? [], $kr);
                } elseif (in_array('*', $aj, true)) {
                    $yildiz = array_merge($yildiz ?? [], $kr);
                }
            }
            $en = null; // [uzunluk, allow?]
            foreach ($secili ?? $yildiz ?? [] as [$izin, $desen]) {
                $re = self::robotsDeseni($desen);
                if (preg_match($re, $yol)) {
                    $uz = strlen($desen);
                    if ($en === null || $uz > $en[0] || ($uz === $en[0] && $izin)) {
                        $en = [$uz, $izin];
                    }
                }
            }
            if ($en !== null && !$en[1]) {
                $engelli[] = $bot;
            }
        }
        return $engelli;
    }

    /**
     * robots.txt yol deseni → düzenli ifade (RFC 9309 §2.2.3): "*" herhangi bir karakter dizisi; "$" yalnız desenin son karakteriyse
     * yolun sonunu bildirir, başka konumda sıradan karakterdir.
     */
    public static function robotsDeseni(string $desen): string
    {
        $sonda = str_ends_with($desen, '$');
        $govde = $sonda ? substr($desen, 0, -1) : $desen;
        return '#^' . str_replace('\\*', '.*', preg_quote($govde, '#')) . ($sonda ? '$' : '') . '#';
    }

    /** /llms.txt: siteyi yapay zekâ sistemlerine tanıtan kısa Markdown (llmstxt.org biçimi). */
    public function llms(Request $req): void
    {
        header('Cache-Control: ' . (Request::hostTrusted() ? 'public, max-age=3600' : 'private, no-store'));
        Response::text(self::llmsText(), 'text/plain');
    }

    public static function llmsText(): string
    {
        $site = Settings::get('site_name', 'Site Adı');
        // Sayı Hakkımızda ve alt bilgiyle aynı tanımdan (Tools::hesapAraciMi); e-Arşiv yardımcısı aşağıda ayrıca anılır
        $tools = Tools::yayindakiHesapAraclari();
        $l = static fn (string $name, string $p, string $note = ''): string => '- [' . self::mdMetin($name) . '](' . url($p) . ')'
            . ($note !== '' ? ': ' . self::mdMetin($note) : '');
        $pages = Database::instance()->fetchAll("SELECT * FROM pages WHERE is_active = 1 AND section <> '' ORDER BY section, sort_order, id");
        $tarihler = array_filter([...array_map([Seo::class, 'contentDate'], $tools), ...array_map([PageController::class, 'modified'], $pages)]);

        $out = ['# ' . $site, '', '> ' . Seo::siteDescription(), ''];
        $out[] = 'Diğer yazılışlar: ' . implode(', ', Seo::ALTERNATE_NAMES) . '. Site Türkçedir; araçlar mali müşavirler, işletmeler ve çalışanlar için hazırlanır.';
        if ($tarihler) {
            $out[] = 'İçeriğin son güncellenme tarihi: ' . date('Y-m-d', (int) strtotime((string) max($tarihler))) . '.';
        }
        $out[] = '';
        $out[] = '## Ne sunar';
        $out[] = '';
        $out[] = '- ' . count($tools) . ' ücretsiz araç: vergi, muhasebe ve ticari hesaplar, bordro ve SGK, faiz ve gecikme zammı, dönem sonu ve değerleme; VKN, TCKN ve IBAN biçimsel kontrolü.';
        $out[] = '- e-Arşiv fatura yardımcısı: kullanıcının kendi GİB e-Arşiv Portal hesabıyla fatura düzenlemesine yardımcı olur; GİB kullanıcı kodu ve şifresi kaydedilmez.';
        $out[] = '- Beyanname ve ödeme takvimi; resmî kurumların (vergi daireleri, SGK merkezleri) telefon rehberi; güncel oran sayfaları ve rehberler.';
        $out[] = '';
        $out[] = '## Ne değildir';
        $out[] = '';
        $out[] = '- Resmî bir kurum değildir; Gelir İdaresi Başkanlığı (GİB), Sosyal Güvenlik Kurumu (SGK) ya da e-Devlet ile bağlantısı yoktur ve onlar adına işlem yapmaz.';
        $out[] = '- Resmî işlemler kurumların kendi sistemlerinden yapılır: https://dijital.gib.gov.tr ve https://www.turkiye.gov.tr.';
        $out[] = '- Hesap sonuçları bilgilendirme amaçlıdır; oran ve tutarlar Resmî Gazete, GİB ve SGK gibi resmî kaynaklardan alınır ve yayımlandıkça güncellenir.';
        $out[] = '';
        $out[] = '## Ana bölümler';
        $out[] = '';
        $out[] = $l('Hakkımızda', '/hakkimizda', $site . ' nedir, kim hazırlar, veriler nereden alınır');
        $out[] = $l('Tüm hesaplama araçları', '/araclar', count($tools) . ' araç');
        foreach (Tools::grouped() as $g) {
            $n = count(array_filter($g['tools'], [Tools::class, 'hesapAraciMi']));
            if ($n > 0) {
                $out[] = $l((string) $g['category']['name'], '/kategori/' . $g['category']['slug'], $n . ' araç');
            }
        }
        if ((int) (Tools::bySlug('e-arsiv-fatura')['is_active'] ?? 0) === 1) {
            $out[] = $l('e-Arşiv fatura yardımcısı', '/araclar/e-arsiv-fatura');
        }
        $out[] = $l('Beyanname ve ödeme takvimi', '/beyanname-takvimi');
        $out[] = $l('Resmî kurum telefon rehberi', '/kurum-numaralari');
        $out[] = $l('Editoryal ilkeler', '/editoryal-ilkeler', 'formül, kaynak ve güncelleme kuralları');
        $out[] = $l('Hesaplama yöntemi ve kaynaklar', '/hesaplama-yontemi-ve-kaynaklar', 'hesapların nasıl kurulduğu, hangi değerin hangi resmî kaynaktan geldiği');
        $out[] = $l('Değişiklik günlüğü', '/degisiklik-gunlugu', 'son değişen araçlar, oran sayfaları ve yayına alınan değerler, tarihiyle');
        // Tekil oran ve rehber sayfaları: başlık (sayfanın H1'i) + panel açıklaması ya da metnin ilk cümleleri
        foreach (PageController::SECTIONS as $sec => [$title, $desc]) {
            $bolum = array_values(array_filter($pages, static fn ($p) => $p['section'] === $sec));
            if (!$bolum) {
                continue;
            }
            $out[] = '';
            $out[] = '## ' . $title;
            $out[] = '';
            $out[] = $l($title, '/' . $sec, $desc);
            foreach ($bolum as $p) {
                $out[] = $l((string) $p['title'], PageController::pathOf($p), self::sayfaOzeti($p));
            }
        }
        $out[] = '';
        $out[] = '## Haberler';
        $out[] = '';
        // Kurum adları yalnız gerçekten çekilen kaynaklardan (bağlantı kartıyla gösterilen kurum kaynak sayılmaz)
        $kurumlar = \App\Core\Duyurular::kurumMetni(false, PHP_INT_MAX);
        $out[] = $l('Resmî kurum haberleri ve duyuruları', '/haberler', ($kurumlar !== '' ? $kurumlar . ' sitelerinden' : 'Resmî kurumların sitelerinden')
            . ' derlenen duyuru başlıkları; her kayıt kurumun kendi sayfasına bağlanır');
        $out[] = '';
        $out[] = '## İsteğe bağlı';
        $out[] = '';
        $out[] = $l('Site haritası', '/sitemap.xml', 'tüm sayfaların tam listesi ve son değişiklik tarihleri');
        return implode("\n", $out) . "\n";
    }

    /**
     * Oran/rehber sayfasının tek satırlık açıklaması: panelde girilen meta açıklama (canlı değer yer tutucuları çözülerek), yoksa
     * sayfa metninin ilk cümleleri (metin yer tutucuları kayıtlı parametreden çözülür). Canlı dış veri çekebilen tablo yer tutucuları
     * burada açılmaz: llms.txt isteği ağa çıkmaz.
     */
    private static function sayfaOzeti(array $p): string
    {
        $meta = (string) (Database::instance()->value('SELECT description FROM seo_meta WHERE route_key = ?', ['page:' . $p['slug']]) ?? '');
        $metin = $meta !== '' ? \App\Core\CardValue::fill($meta) : null;
        if ($metin === null || $metin === '') {
            $ham = (string) preg_replace_callback('/\{\{\s*([a-z_]+):([a-z0-9_-]+)\s*\}\}/', static function (array $m): string {
                try {
                    return $m[1] === 'tablo' ? '' : (string) \App\Core\RateWidgets::metin($m[1], $m[2]);
                } catch (\Throwable) {
                    return '';
                }
            }, \App\Core\LegalText::apply((string) $p['content']));
            $metin = PageController::describe($ham);
        }
        return Seo::clip(Seo::fill($metin, 'page:' . $p['slug']), 200);
    }

    /** Markdown bağlantı metni ve açıklamada köşeli parantez ve satır sonu yapıyı bozmasın. */
    private static function mdMetin(string $s): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', strtr($s, ['[' => '(', ']' => ')'])));
    }
}
