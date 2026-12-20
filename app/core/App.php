<?php
declare(strict_types=1);

namespace App\Core;

use App\Controllers\HomeController;
use App\Controllers\PageController;
use App\Controllers\SeoController;
use App\Controllers\ToolController;
use App\Controllers\InstallController;
use App\Controllers\KurulumController;
use App\Controllers\Admin\AuthController;
use App\Controllers\Admin\DashboardController;
use App\Controllers\Admin\ToolsController as AdminTools;
use App\Controllers\Admin\CategoriesController;
use App\Controllers\Admin\MenuController;
use App\Controllers\Admin\PagesController;
use App\Controllers\Admin\SeoController as AdminSeo;
use App\Controllers\Admin\MediaController;
use App\Controllers\Admin\SettingsController;
use App\Controllers\Admin\AdminsController;

final class App
{
    private static ?App $instance = null;
    private Router $router;

    public static function instance(): self
    {
        return self::$instance ??= new self();
    }

    /**
     * Tekil URL (SEO ve hız sınırı): /index.php öneki, sondaki eğik çizgi, yinelenen eğik çizgi, büyük harfli (ASCII) yol ve
     * gereksiz yüzde kodlaması (%61 → a) temiz adrese yönlendirilir; GET/HEAD 301, diğer yöntemler 308 (gövde ve yöntem korunur).
     * Sorgu dizesi korunur. (.htaccess sondaki eğik çizgiyi zaten kaldırır; bu katman PHP yerleşik sunucusunda ve .htaccess'in
     * kapsamadığı durumlarda da aynı sonucu verir.)
     *
     * Neden her yöntemde: web sunucusu pahalı uçları (hesap POST'u, arama) ham istek satırına bakarak sınıflandırır, uygulama ise
     * yolu çözüp normalleştirerek eşler. Aynı uca farklı yazımla (POST //araclar/…, /%61raclar/…, /ARACLAR/…) gelen istek sunucunun
     * sınırına takılmadan hesaba ulaşabilirdi. Tekil olmayan yazım hesaba hiç ulaşmaz; tekil adres sunucuda yeniden sınıflandırılır.
     * Meşru istemciler (formlar url() ile üretilir) bu yazımları üretmez.
     */
    private static function canonicalRedirect(): void
    {
        $method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
        // parse_url, "//x" ile başlayan yolu alan adı sanar; sorgu dizesini elle ayır
        $raw = explode('?', (string) ($_SERVER['REQUEST_URI'] ?? '/'), 2)[0];
        $base = Request::basePath();
        $path = $base !== '' && str_starts_with($raw, $base) ? substr($raw, strlen($base)) : $raw;
        $clean = self::canonicalPath($path);
        if ($clean === $path || ($path === '' && $clean === '/')) {
            return;
        }
        $qs = (string) ($_SERVER['QUERY_STRING'] ?? '');
        header('Location: ' . url($clean) . ($qs !== '' ? '?' . $qs : ''), true, in_array($method, ['GET', 'HEAD'], true) ? 301 : 308);
        exit;
    }

    /**
     * Ham (kodlanmış) istek yolunun tekil biçimi. Kendi çıktısına uygulandığında aynı sonucu vermelidir (idempotent),
     * aksi halde 301 döngüsü oluşur (dev/tests/_url_tekil.php).
     *
     * Ayrılmamış ASCII karakterlerin (harf, rakam, - . _ ~) yüzde kodlaması çözülür: RFC 3986'nın yüzde kodlaması normalleştirmesine göre eşdeğerdir ve
     * Request yolu zaten çözerek eşler. Kodlanmış eğik çizgi (%2F) de çözülür: Request onu yol ayırıcısı olarak okur, yani uygulama
     * için /araclar%2Fkdv ile /araclar/kdv aynı adrestir. Diğer kodlamalara (Türkçe karakterler %C3..., %25, %3F) dokunulmaz;
     * bunlar çözülünce hiçbir rotanın sabit parçasına ya da parametre desenine ([a-z0-9-_.]) uymaz.
     */
    public static function canonicalPath(string $path): string
    {
        $path = (string) preg_replace_callback(
            '/%(2[dDeEfF]|3[0-9]|[46][1-9a-fA-F]|[57][0-9aA]|5[fF]|7[eE])/',
            static fn ($m) => rawurldecode($m[0]),
            $path
        );
        $clean = (string) preg_replace('#/{2,}#', '/', '/' . ltrim($path, '/'));
        if ($clean === '/index.php' || str_starts_with($clean, '/index.php/')) {
            $clean = substr($clean, strlen('/index.php')) ?: '/';
        }
        if ($clean !== '/' && str_ends_with($clean, '/')) {
            $clean = rtrim($clean, '/') ?: '/';
        }
        // Yalnız ASCII büyük harfler (slug'lar ASCII). %XX dizileri atlanır: hex rakamları küçültülürse sunucu/CDN
        // normalizasyonu (%c3 → %C3) ile sonsuz 301 döngüsü oluşur; kodlanmış Türkçe karakterlere dokunulmaz.
        $clean = (string) preg_replace_callback(
            '/%[0-9A-Fa-f]{2}|[A-Z]+/',
            static fn ($m) => $m[0][0] === '%' ? $m[0] : strtolower($m[0]),
            $clean
        );
        return $clean;
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function run(): void
    {
        // config.php yoksa site kurulmamıştır: her istek web kurulum sihirbazına (/kurulum) gider. Tekil URL yönlendirmesi
        // bilerek atlanır (mod_rewrite çalışmayan sunucuda sihirbaz /index.php ile de açılabilsin).
        if (!Config::isLoaded()) {
            (new KurulumController())->handle(new Request());
            return;
        }
        // Kurulu sitede paketle gelen kurulum anahtarı özeti gereksizdir (güncelleme zip'i yeniden getirebilir).
        if (is_file(Installer::lockPath())) {
            @unlink(Installer::lockPath());
        }
        self::canonicalRedirect();
        $request = new Request();

        foreach (Tools::manifests() as $m) {
            if (isset($m['session_expire']) && is_callable($m['session_expire'])) {
                Session::onExpire($m['session_expire']);
            }
        }
        // Oturum yalnızca gerektiğinde açılır: var olan oturum çerezi ya da (GET/HEAD'de) yönetim paneli veya oturum isteyen
        // bir araç (manifestte 'session' => true). Diğer sayfalar çerezsiz sunulur ve kısa süre önbelleklenebilir.
        // CSRF belirteci ya da flash mesajı gereken her yer oturumu kendisi başlatır (Csrf::token, Session::set/flash).
        // Çerezsiz GET dışı istek oturum açmaz: oturum gerektiren her POST CSRF'lidir ve belirteç ancak var olan bir oturumda
        // geçerli olabilir; böylece botların 404/405/419 ile sonuçlanan POST'ları oturum dosyası üretmez. Hesap formlarının
        // POST'u (/araclar/{slug}) ve gömme (/gom/{slug}) zaten durumsuzdur.
        $path = $request->path();
        $admin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');
        $read = in_array($request->method(), ['GET', 'HEAD'], true);
        if (self::isAdminPath($path)) {
            // Yönetim panelinin tüm yanıtları (sayfa, yönlendirme, JSON, indirme, 404) dizinlenmez; yol robots.txt'de ilan edilmez.
            header('X-Robots-Tag: noindex, nofollow');
        }
        $need = isset($_COOKIE[(string) Config::get('session.name', 'MA_OTURUM')])
            || ($read && ($path === $admin || str_starts_with($path, $admin . '/')));
        // Gömme sayfaları (/gom/{slug}) başka sitelerin iframe'inde açılır: oturum hiç başlatılmaz, çerez yazılmaz.
        // Arama öneri ucu (/arama/oneri) herkese açık ve önbelleklenebilir JSON'dur: oturum açılmaz.
        // Kurum talep formunun numara listesi ucu (/kurum-numaralari/numaralar) de herkese açık JSON'dur.
        // Sohbet asistanının JSON uçları (/asistan/veri|sor|olay) kimliksizdir: oturum açılmaz.
        if (preg_match('#^/gom/[a-z0-9-]+$#', $path) || $path === '/arama/oneri' || $path === '/kurum-numaralari/numaralar'
            || in_array($path, ['/asistan/veri', '/asistan/sor', '/asistan/olay'], true)) {
            $need = false;
        }
        foreach (Tools::manifests() as $module => $m) {
            if (!$need && $read && !empty($m['session']) && ($t = Tools::byModule($module))) {
                $p = '/araclar/' . $t['slug'];
                $need = $path === $p || str_starts_with($path, $p . '/');
            }
        }
        if ($need) {
            Session::start();
        } elseif ($_GET === [] && Request::hostTrusted()) {
            // Oturumsuz, girdisiz GET: tarayıcı ve vekil sunucu 5 dakika önbellekleyebilir (oturum başlarsa PHP bunu ezer).
            // Bir duyuru şeridinin başlangıcı ya da bitişi daha yakınsa süre o ana kadar kısalır: şerit zamanında açılıp kapanır.
            header('Cache-Control: public, max-age=' . Duyuru::onbellekSuresi());
        }
        $this->router = new Router();
        $this->routes($this->router);
        $this->router->dispatch($request);
        unset($_SESSION['_old']);
    }

    /** İstek yolu yönetim paneline (config admin_path) mi ait? Bu yanıtlar X-Robots-Tag: noindex, nofollow taşır. */
    public static function isAdminPath(string $path): bool
    {
        // Router yolları büyük/küçük harf duyarsız eşler; burada da aynı normal biçim (Yetki::normalYol) kullanılır.
        $admin = Yetki::normalYol('/' . trim((string) Config::get('admin_path', 'yonetim'), '/'));
        $path = Yetki::normalYol($path);
        return $path === $admin || str_starts_with($path, $admin . '/');
    }

    private function routes(Router $r): void
    {
        $csrf = Csrf::middleware();
        $auth = Auth::middleware();
        $admin = '/' . trim((string) Config::get('admin_path', 'yonetim'), '/');

        // Genel sayfalar
        $r->get('/', [HomeController::class, 'index']);
        // Web kurulum sihirbazı kurulu sitede kapalıdır (App::run onu yalnız config.php yokken çağırır).
        $r->match(['GET', 'POST'], '/kurulum', static fn () => App::notFound());
        $r->match(['GET', 'POST'], '/kurulum/{x}', static fn () => App::notFound());
        $r->get('/araclar', [ToolController::class, 'hub']);
        $r->get('/kategori/{slug}', [ToolController::class, 'category']);
        $r->get('/sitemap.xml', [SeoController::class, 'sitemap']);
        $r->get('/robots.txt', [SeoController::class, 'robots']);
        $r->get('/llms.txt', [SeoController::class, 'llms']);
        $r->get('/arama', [ToolController::class, 'search']);
        $r->get('/arama/oneri', [ToolController::class, 'suggest']); // JSON öneri ucu; oturumsuz
        $r->get('/asistan/veri', [\App\Controllers\AsistanController::class, 'veri']); // sohbet asistanı JSON uçları; oturumsuz
        // Soru POST gövdesinde: ziyaretçinin yazdığı metin adres satırına ve erişim günlüğüne düşmesin. CSRF'siz (hesap formlarıyla
        // aynı gerekçe): durumsuz, oturum açmaz, hız sınırlı; tek yan etkisi maskeli anonim sayaç.
        $r->post('/asistan/sor', [\App\Controllers\AsistanController::class, 'sor']);
        $r->get('/asistan/olay', [\App\Controllers\AsistanController::class, 'olay']);
        $r->get('/kurum-numaralari', [\App\Controllers\KurumController::class, 'index']);
        $r->get('/kurum-numaralari/numaralar', [\App\Controllers\KurumController::class, 'numaralar']); // JSON; oturumsuz
        $r->post('/kurum-numaralari/talep', [\App\Controllers\KurumController::class, 'talep'], [$csrf]);
        $r->get('/kurum-numaralari/il/{il}', [\App\Controllers\KurumController::class, 'il']); // il sayfası; kurumu olmayan il 404
        $r->get('/kurum-numaralari/{slug}', [\App\Controllers\KurumController::class, 'goster']); // kurum sayfası; numaralar/talep ayrılmış (KurumRehberi::AYRILMIS_SLUGLAR)
        $r->get('/beyanname-takvimi', [\App\Controllers\TakvimController::class, 'index']);
        $r->get('/haberler', [\App\Controllers\HaberController::class, 'index']);
        $r->get('/beyanname-takvimi.ics', [\App\Controllers\TakvimController::class, 'icsAll']);
        $r->get('/beyanname-takvimi/{id}.ics', [\App\Controllers\TakvimController::class, 'icsOne']);
        $r->get('/hata-bildir', [\App\Controllers\HataBildirController::class, 'form']);
        $r->post('/hata-bildir', [\App\Controllers\HataBildirController::class, 'submit'], [$csrf]);

        // Yönetim paneli
        $r->group($admin, [$csrf], function (Router $r) use ($auth): void {
            $r->match(['GET', 'POST'], '/kurulum', [InstallController::class, 'index']);
            $r->get('/giris', [AuthController::class, 'loginForm']);
            $r->post('/giris', [AuthController::class, 'login']);
            $r->post('/cikis', [AuthController::class, 'logout']);
            // Hesap kurtarma (oturum açmadan; Auth ara katmanı DIŞINDA, CSRF içinde): parolamı unuttum, e-postadaki parola
            // yenileme ve e-posta değişikliği onay bağlantıları (App\Core\HesapKurtarma; oturum içi rotalar: routes/admin/hesap.php).
            $r->match(['GET', 'POST'], '/parola-unuttum', [AuthController::class, 'forgot']);
            $r->match(['GET', 'POST'], '/parola-yenile', [AuthController::class, 'reset']);
            $r->match(['GET', 'POST'], '/eposta-onay', [\App\Controllers\Admin\ProfileController::class, 'confirmEmail']);

            $r->group('', [$auth], function (Router $r): void {
                $r->get('', [DashboardController::class, 'index']);
                $r->match(['GET', 'POST'], '/parola', [AuthController::class, 'changePassword']);

                $r->get('/araclar', [AdminTools::class, 'index']);
                $r->match(['GET', 'POST'], '/araclar/yeni', [AdminTools::class, 'edit']);
                $r->post('/araclar/sirala', [AdminTools::class, 'sort']);
                $r->match(['GET', 'POST'], '/araclar/{id}', [AdminTools::class, 'edit']);
                $r->post('/araclar/{id}/durum', [AdminTools::class, 'toggle']);

                $r->get('/kategoriler', [CategoriesController::class, 'index']);
                $r->match(['GET', 'POST'], '/kategoriler/yeni', [CategoriesController::class, 'edit']);
                $r->match(['GET', 'POST'], '/kategoriler/{id}', [CategoriesController::class, 'edit']);

                $r->get('/menu', [MenuController::class, 'index']);
                $r->post('/menu/kaydet', [MenuController::class, 'save']);
                $r->post('/menu/{id}/sil', [MenuController::class, 'delete']);

                $r->get('/sayfalar', [PagesController::class, 'index']);
                $r->match(['GET', 'POST'], '/sayfalar/yeni', [PagesController::class, 'edit']);
                $r->get('/sayfalar/kart-onizleme', [PagesController::class, 'cardPreview']);
                $r->match(['GET', 'POST'], '/sayfalar/{id}', [PagesController::class, 'edit']);

                $r->get('/seo', [AdminSeo::class, 'index']);
                $r->match(['GET', 'POST'], '/seo/duzenle', [AdminSeo::class, 'edit']);
                $r->match(['GET', 'POST'], '/seo/robots', [AdminSeo::class, 'robots']);

                $r->get('/gorseller', [MediaController::class, 'index']);
                $r->post('/gorseller/{id}/yukle', [MediaController::class, 'upload']);
                $r->post('/gorseller/{id}/varsayilan', [MediaController::class, 'reset']);
                $r->post('/gorseller/{id}/bilgi', [MediaController::class, 'meta']);

                $r->match(['GET', 'POST'], '/ayarlar', [SettingsController::class, 'index']);
                $r->post('/onbellek-temizle', [SettingsController::class, 'clearCache']);
                $r->get('/hata-bildirimleri', [\App\Controllers\Admin\HataBildirimleriController::class, 'index']);
                $r->post('/hata-bildirimleri/{id}', [\App\Controllers\Admin\HataBildirimleriController::class, 'update']);
                $r->get('/kurum-talepleri', [\App\Controllers\Admin\KurumTalepleriController::class, 'index']);
                $r->post('/kurum-talepleri/temizle', [\App\Controllers\Admin\KurumTalepleriController::class, 'cleanup']);
                $r->match(['GET', 'POST'], '/kurum-talepleri/{id}', [\App\Controllers\Admin\KurumTalepleriController::class, 'show']);
                $r->get('/kurum-numaralari', [\App\Controllers\Admin\KurumlarController::class, 'index']);
                $r->get('/kurum-numaralari/gib-kontrol', [\App\Controllers\Admin\KurumlarController::class, 'gibKontrol']);
                $r->match(['GET', 'POST'], '/kurum-numaralari/yeni', [\App\Controllers\Admin\KurumlarController::class, 'edit']);
                $r->match(['GET', 'POST'], '/kurum-numaralari/{id}', [\App\Controllers\Admin\KurumlarController::class, 'edit']);
                $r->get('/beyanname-takvimi', [\App\Controllers\Admin\TakvimController::class, 'index']);
                $r->match(['GET', 'POST'], '/beyanname-takvimi/yeni', [\App\Controllers\Admin\TakvimController::class, 'edit']);
                $r->post('/beyanname-takvimi/{id}/durum', [\App\Controllers\Admin\TakvimController::class, 'toggle']);
                $r->match(['GET', 'POST'], '/beyanname-takvimi/{id}', [\App\Controllers\Admin\TakvimController::class, 'edit']);
                $r->get('/parametreler', [\App\Controllers\Admin\ParamsController::class, 'index']);
                $r->post('/parametreler/donem', [\App\Controllers\Admin\ParamsController::class, 'create']);
                $r->post('/parametreler/kaydet', [\App\Controllers\Admin\ParamsController::class, 'save']);
                $r->post('/parametreler/durum', [\App\Controllers\Admin\ParamsController::class, 'status']);
                // Panel modülleri (yedekleme, formüller, …) kendi rotalarını app/routes/admin/<modul>.php dosyasında tanımlar:
                // dosya `fn (Router $r): void` döndürür; ortak App.php'ye dokunmadan yeni yönetim sayfası eklenir.
                foreach (glob(APP_PATH . '/routes/admin/*.php') ?: [] as $__rf) {
                    $__fn = require $__rf;
                    if (is_callable($__fn)) {
                        $__fn($r);
                    }
                }
                $r->post('/parametreler/sil', [\App\Controllers\Admin\ParamsController::class, 'delete']);
                $r->get('/esitle',[\App\Controllers\Admin\SyncController::class, 'index']);
                $r->post('/esitle', [\App\Controllers\Admin\SyncController::class, 'apply']);
                $r->post('/esitle/veritabani', [\App\Controllers\Admin\SyncController::class, 'migrate']);
                $r->get('/gunluk',[\App\Controllers\Admin\LogsController::class, 'index']);
                $r->match(['GET', 'POST'], '/earsiv-test',[\App\Controllers\Admin\EarsivDiagController::class, 'index']);

                $r->get('/yoneticiler', [AdminsController::class, 'index']);
                $r->match(['GET', 'POST'], '/yoneticiler/yeni', [AdminsController::class, 'edit']);
                $r->match(['GET', 'POST'], '/yoneticiler/{id}', [AdminsController::class, 'edit']);
            });
        });

        // Araç eklentilerinin kendi rotaları (ör. e-Arşiv API uçları)
        foreach (Tools::manifests() as $module => $manifest) {
            $tool = Tools::byModule($module);
            if (!$tool || !isset($manifest['routes']) || !is_callable($manifest['routes'])) {
                continue;
            }
            $active = (int) $tool['is_active'] === 1;
            $r->group('/araclar/' . $tool['slug'], [$csrf, static function () use ($active): void {
                if (!$active) {
                    App::notFound();
                }
            }], static fn (Router $g) => $manifest['routes']($g, $tool));
        }

        // Araç sayfası ve en sonda statik sayfalar
        $r->get('/araclar/{slug}', [ToolController::class, 'showBySlug']);
        // Hesap formları POST ile gönderilir (girdiler adres satırına ve erişim günlüğüne düşmesin). Yan etkisi yoktur, CSRF gerekmez.
        $r->post('/araclar/{slug}', [ToolController::class, 'showBySlug']);
        // Gömülebilir araç (iframe). POST hesap aynı gerekçeyle CSRF'siz: durumsuz, yan etkisiz, oturum açmaz (App\Core\Embed).
        // Gömülebilir araçların dizinlenen tanıtım sayfası (liste, koşullar, kodlar); gömme sayfalarının kendisi noindex kalır.
        $r->get('/gom', [ToolController::class, 'embedHub']);
        $r->get('/gom/{slug}', [ToolController::class, 'embed']);
        $r->post('/gom/{slug}', [ToolController::class, 'embed']);
        // İçerik bölümleri: sayfalar yönetimden; oran tabloları {{tablo:...}} ile parametrelerden
        foreach (array_keys(PageController::SECTIONS) as $sec) {
            $r->get('/' . $sec, [PageController::class, 'hub']);
            $r->get('/' . $sec . '/{slug}', [PageController::class, 'inSection']);
        }
        $r->get('/{slug}', [PageController::class, 'resolve']);
    }

    public static function notFound(): never
    {
        $seo = Seo::for('404', ['title' => 'Sayfa bulunamadı']);
        $seo->robots = 'noindex,follow'; // durum kodu zaten 404; meta da tutarlı olsun
        View::display('pages/404', ['seo' => $seo], 404);
        exit;
    }
}
