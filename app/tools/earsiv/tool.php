<?php
declare(strict_types=1);

/**
 * e-Arşiv Fatura aracı manifesti. Rotalar /araclar/{slug} altında kaydedilir
 * (slug yönetim panelinden değiştirilebilir; varsayılan e-arsiv-fatura).
 */

use App\Core\Request;
use App\Core\Router;
use App\Tools\Earsiv\Controller;

return [
    'module' => 'earsiv',
    // Bu aracın tüm sayfaları oturum ister (GİB girişi, CSRF); diğer içerik sayfaları oturumsuz sunulur.
    'session' => true,
    'routes' => static function (Router $r, array $tool): void {
        $c = static fn () => new Controller($tool);
        $r->post('/giris', static fn (Request $q) => $c()->login($q));
        $r->post('/cikis', static fn (Request $q) => $c()->logout($q));
        $r->post('/api/{action}', static fn (Request $q, string $a) => $c()->api($q, $a));
        $r->get('/goruntule/{ettn}', static fn (Request $q, string $e) => $c()->invoiceHtml($q, $e));
        $r->get('/fatura/{ettn}', static fn (Request $q, string $e) => $c()->page($q, 'fatura', $e));
        $r->get('/{sayfa}', static fn (Request $q, string $p) => $c()->page($q, $p));
    },
    // Site oturumu süre aşımıyla bitince GİB'den de çıkış yap ve çerez kabını sil.
    'session_expire' => static function (): void {
        if (isset($_SESSION['earsiv'])) {
            App\Tools\Earsiv\State::logout(true);
        }
    },
    'render' => static function (Request $req, array $tool, array $data): void {
        (new Controller($tool))->main($req, $data);
    },
];
