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
        // Kurum sayfaları (/kurum-numaralari/{slug}): ince içerik (KurumRehberi::inceMi, noindex) dışarıda; lastmod kurum + numaraları
        foreach (\App\Core\KurumRehberi::publicData() as $k) {
            if (($k['slug'] ?? '') !== '' && !\App\Core\KurumRehberi::inceMi($k)) {
                $add('kurum:' . $k['slug'], \App\Core\KurumRehberi::sayfaYolu($k), \App\Core\KurumRehberi::sonGuncelleme($k));
            }
        }
        $add('takvim', '/beyanname-takvimi', $value('SELECT MAX(updated_at) FROM takvim WHERE is_active = 1'));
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

    /** robots.txt metni. Yönetim paneli yolu (config admin_path) hiçbir durumda yazılmaz. */
    public static function robotsText(): string
    {
        $custom = Settings::get('robots_txt');
        if ($custom === '') {
            // Yönetim paneli yolu burada YAZILMAZ: robots.txt herkese açıktır ve tahmin edilemez yolu ilan eder. Panel yanıtları
            // bunun yerine X-Robots-Tag: noindex, nofollow başlığı (App::run, App::isAdminPath) ve meta robots noindex taşır.
            // Kurum numarası talep formu (?talep=…) ve hata bildirim formunun sayfa parametreli adresleri (/hata-bildir?sayfa=…, her
            // araç sayfasından bağlantı) oturum açan, noindex form sayfalarıdır; taranmaz (tarama bütçesi). /hata-bildir'in kendisi açık.
            // /arama burada engellenmez: sayfa noindex'tir ve engellenen sayfanın noindex etiketini arama motoru göremez.
            $custom = "User-agent: *\nAllow: /\nDisallow: /hata-bildir?\nDisallow: /kurum-numaralari?talep=\n";
        } else {
            // Panelden girilmiş özel metinde yönetim yolu geçen satırlar da yayımlanmaz.
            $admin = '/' . trim((string) \App\Core\Config::get('admin_path', 'yonetim'), '/');
            $custom = implode("\n", array_filter(preg_split('/\R/', $custom) ?: [], static fn (string $l): bool =>
                !preg_match('#' . preg_quote($admin, '#') . '(?:/|\s|\*|$)#i', $l)));
        }
        if (Settings::get('site_indexing', '1') !== '1') {
            $custom = "User-agent: *\nDisallow: /\n";
        }
        return rtrim($custom) . "\n\nSitemap: " . url('/sitemap.xml') . "\n";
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
        $count = count(Tools::active());
        $about = $count >= 100 ? '100\'ü aşkın' : (string) $count;
        $l = static fn (string $name, string $p, string $note = ''): string => '- [' . $name . '](' . url($p) . ')' . ($note !== '' ? ': ' . $note : '');

        $out = ['# ' . $site, '', '> ' . \App\Core\Seo::siteDescription(), ''];
        $out[] = 'Diğer yazılışlar: ' . implode(', ', \App\Core\Seo::ALTERNATE_NAMES) . '. Site Türkçedir; araçlar mali müşavirler, işletmeler ve çalışanlar için hazırlanır.';
        $out[] = '';
        $out[] = '## Ne sunar';
        $out[] = '';
        $out[] = '- ' . $about . ' ücretsiz hesaplama aracı: vergi, muhasebe ve ticari hesaplar, bordro ve SGK, faiz ve gecikme zammı, dönem sonu ve değerleme; VKN, TCKN ve IBAN biçimsel kontrolü.';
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
        $out[] = $l('Tüm hesaplama araçları', '/araclar');
        foreach (Tools::grouped() as $g) {
            $out[] = $l((string) $g['category']['name'], '/kategori/' . $g['category']['slug'], count($g['tools']) . ' araç');
        }
        if ((int) (Tools::bySlug('e-arsiv-fatura')['is_active'] ?? 0) === 1) {
            $out[] = $l('e-Arşiv fatura yardımcısı', '/araclar/e-arsiv-fatura');
        }
        $out[] = $l('Beyanname ve ödeme takvimi', '/beyanname-takvimi');
        $out[] = $l('Resmî kurum telefon rehberi', '/kurum-numaralari');
        foreach (PageController::SECTIONS as $sec => [$title]) {
            $out[] = $l($title, '/' . $sec);
        }
        $out[] = $l('Editoryal ilkeler', '/editoryal-ilkeler', 'formül, kaynak ve güncelleme kuralları');
        $out[] = '';
        $out[] = '## İsteğe bağlı';
        $out[] = '';
        $out[] = $l('Site haritası', '/sitemap.xml');
        return implode("\n", $out) . "\n";
    }
}
