<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Request;
use App\Core\Seo;
use App\Core\Settings;
use App\Core\Takvim;
use App\Core\Tools;

final class HomeController extends Controller
{
    public function index(Request $req): void
    {
        $site = Settings::get('site_name', 'Site Adı');
        $seo = Seo::for('home', [
            'title' => Settings::get('home_title', $site . ' — Ücretsiz Online Muhasebe ve Vergi Hesaplama Araçları'),
            'description' => Settings::get('home_description', Seo::HOME_DESCRIPTION),
            'canonical' => '/',
        ]);
        $seo->addSchema(Seo::websiteSchema());
        $seo->addSchema(Seo::organizationSchema());

        $bugun = (new \DateTimeImmutable('today'))->format('Y-m-d');
        $this->view('pages/home', [
            'seo' => $seo,
            'bugun' => $bugun,
            'yaklasan' => Takvim::yaklasan(Takvim::active(), $bugun),
            'groups' => Tools::grouped(),
            'featured' => array_values(array_filter(Tools::active(), static fn ($t) => (int) $t['is_featured'] === 1)),
        ]);
    }
}
