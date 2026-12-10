<?php
/** @var App\Core\View $this */
/** @var App\Core\Seo $seo */
use App\Core\Menu;
use App\Core\Tools;

$seo ??= App\Core\Seo::for('default');
$header = Menu::tree('header');
$footer = Menu::tree('footer');
$cols = Menu::toolColumns();
$toolCount = count(Tools::active());
// Üst menü: vurgulu düğmeler sağda ayrı; açılır menü bağlantıları (alt öğeler veya bölüm sayfaları) ve aktif sayfa işaretleri hazırlanır.
// Kategorili mega menü (_mega) ortak biçimde: partials/mega-menu.php (masaüstü) ve partials/mnav-cats.php (mobil akordeon).
$cur = (new App\Core\Request())->path();
$arkaPlan = App\Core\Hava\ArkaPlan::sayfa($cur); // hava durumuna göre arka plan; kapalıysa null
$duyuru = App\Core\Duyuru::sayfa($cur); // üst bilginin altındaki duyuru şeridi; yoksa null
$link = static fn (string $u, string $label): array => ['href' => path($u), 'label' => $label, 'current' => $cur === $u];
$toolMega = [
    'cols' => array_map(static fn (array $c): array => [
        'name' => (string) $c['category']['name'],
        'href' => path('/kategori/' . $c['category']['slug']),
        'links' => array_map(static fn (array $t): array => $link('/araclar/' . $t['slug'], (string) ($t['menu_label'] ?: $t['name'])), $c['tools']),
        'more' => ['href' => path('/kategori/' . $c['category']['slug']), 'label' => 'Tümü (' . (int) $c['count'] . ')'],
        'current' => $cur === '/kategori/' . $c['category']['slug'],   // mobil akordeonda kategori sayfasında o kategori açık gelir
    ], $cols),
    'all' => $link('/araclar', 'Tüm araçlar (' . $toolCount . ')'),
];
$navButtons = [];
$navItems = [];
foreach ($header as $item) {
    $item['_current'] = Menu::isActive((string) $item['url'], $cur);
    if ($item['item_type'] === 'button') {
        $navButtons[] = $item;
        continue;
    }
    $item['_links'] = [];
    $item['_all'] = '';
    $item['_mega'] = null;
    $item['_hub'] = $cur === '/' . trim((string) $item['url'], '/');
    if ($item['item_type'] === 'section') {
        $sec = Menu::sectionOf($item);
        // Kategorili bölüm (ör. oranlar): başlık /bölüm#kategori çapasına (/oranlar'daki h2 id'leri), sütunlarda menüde gösterilen
        // tüm sayfalar; menüden gizli sayfalar (kategorili: sectionColumns(…, true); kategorisiz, ör. parametre merkezi: sectionHidden) alttaki "Tüm …" bağlantısının sayısına dahil. Kategori yoksa ([]) düz liste.
        // 3'ten az sütun (ör. 2 konulu rehber) mega menüde boş görünür: düz listede kalır. Sütun başlığı: kategorinin dizindeki yeri
        // (oranlar: /oranlar#çapa, rehber: /rehber?konu=…; PageController::categoryUrl).
        $secCols = Menu::sectionColumns($sec);
        if (count($secCols) >= 3) {
            $mc = [];
            foreach ($secCols as $sc) {
                $mc[] = ['name' => $sc['name'], 'href' => path(\App\Controllers\PageController::categoryUrl($sec, $sc['slug'])), 'more' => null,
                    'links' => array_map(static fn (array $p): array => $link($p['url'], $p['label']), $sc['pages'])];
            }
            $n = array_sum(array_map(static fn (array $sc): int => count($sc['pages']), Menu::sectionColumns($sec, true))) + count(Menu::sectionHidden($sec));
            $item['_mega'] = ['cols' => $mc, 'all' => $link('/' . $sec, ($sec === 'oranlar' ? 'Tüm oranlar ve parametreler' : 'Tümü: ' . $item['label']) . ' (' . $n . ')')];
        } else {
            $item['_links'] = Menu::sectionLinks($sec);
            $item['_all'] = 'Tümü: ' . $item['label'];
        }
    } elseif ($item['item_type'] === 'link') {
        $item['_links'] = $item['children'];
    }
    foreach ($item['_links'] as &$l) {
        $l['_page'] = $cur === '/' . trim((string) strtok((string) $l['url'], '#?'), '/');
        $item['_current'] = $item['_current'] || Menu::isActive((string) $l['url'], $cur);
    }
    unset($l);
    $navItems[] = $item;
}
// Araçlar: /araclar ve /kategori altı; ayrı düğmesi olan araç (ör. e-Arşiv) hariç.
foreach ($navItems as &$item) {
    if ($item['item_type'] === 'tools') {
        $item['_mega'] = $toolMega;
        $item['_current'] = (Menu::isActive('/araclar', $cur) || Menu::isActive('/kategori', $cur))
            && !array_filter($navButtons, static fn ($b) => $b['_current']);
    }
}
unset($item);
$siteName = setting('site_name', 'Site Adı');
?><!doctype html>
<html lang="tr"<?= $arkaPlan ? ' data-hava="' . e($arkaPlan['hava']) . '" data-vakit="' . e($arkaPlan['vakit']) . '"' : '' ?>>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= $seo->render() ?>

<?= App\Core\Theme::themeColorMeta() ?>

<link rel="icon" href="<?= e(path('/favicon.ico')) ?>" sizes="48x48">
<link rel="icon" href="<?= e(media_url('favicon')) ?>" type="image/svg+xml">
<link rel="apple-touch-icon" href="<?= e(asset('img/brand/apple-touch-icon.png')) ?>">
<?php if (setting('gsc_verification') !== ''): ?><meta name="google-site-verification" content="<?= e(setting('gsc_verification')) ?>">
<?php endif; ?>
<?php if (setting('bing_verification') !== ''): ?><meta name="msvalidate.01" content="<?= e(setting('bing_verification')) ?>">
<?php endif; ?>
<?php if (setting('yandex_verification') !== ''): ?><meta name="yandex-verification" content="<?= e(setting('yandex_verification')) ?>">
<?php endif; ?>
<script src="<?= e(asset('js/tema.js')) ?>"></script>
<?= App\Core\Theme::preloadTags() ?>
<link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
<?php if ($duyuru): ?><link rel="stylesheet" href="<?= e(asset('css/duyuru.css')) ?>">
<?php endif; ?><?= App\Core\Theme::styleTag() ?>
<?= $this->section('head') ?>
<?php if (setting('head_code') !== ''): ?><?= setting('head_code') ?>
<?php endif; ?>
</head>
<body>
<a class="skip" href="#icerik">İçeriğe geç</a>
<?php if (preg_match('/^G-[A-Z0-9]+$/', setting('ga_id'))): ?>
<?php /* Çerez onayı: GA4 yalnızca "Kabul et" seçilirse site.js tarafından yüklenir; seçim MA_CEREZ çerezinde (6 ay).
   Bant DOM'un başında durur (klavyeyle ilk ulaşılan öğe), görünümü position:fixed ile alttadır. */ ?>
<div class="cookie-bar" id="cerez-bandi" role="region" aria-label="Çerez tercihi" tabindex="-1" hidden>
  <div class="container cookie-bar-in">
    <p>Zorunlu çerezlerin yanında, ziyaret istatistikleri için Google Analytics çerezlerini yalnızca onay verirseniz kullanırız (veriler yurt dışına aktarılır). <a href="<?= e(path('/cerez-politikasi')) ?>">Ayrıntılar</a></p>
    <div class="cookie-bar-act">
      <button type="button" class="btn btn-primary btn-sm" data-cerez="1">Kabul et</button>
      <button type="button" class="btn btn-primary btn-sm" data-cerez="0">Reddet</button>
    </div>
  </div>
</div>
<?php endif; ?>
<header class="site-header">
  <div class="container hdr">
    <a class="logo" href="<?= e(path('/')) ?>" aria-label="<?= e($siteName) ?> ana sayfa"><?php
      // Koyu tema logosu: 'logo_koyu' kaydı varsa ve yönetici açık logoyu değiştirip koyuyu değiştirmediyse gösterilmez (özel logo korunur). Koyu logo loading="lazy": açık temada display:none olduğundan tarayıcı indirmez.
      $lAcik = App\Core\Media::find('logo'); $lKoyu = App\Core\Media::find('logo_koyu');
      $koyuVar = $lKoyu && (empty($lAcik['file_path']) || !empty($lKoyu['file_path']));
      ?><?= media_img('logo', ['loading' => 'eager', 'alt' => $siteName, 'height' => 34, 'width' => 170, 'class' => $koyuVar ? 'logo-acik' : null]) ?><?php if ($koyuVar): ?><?= media_img('logo_koyu', ['loading' => 'lazy', 'alt' => $siteName, 'height' => 34, 'width' => 170, 'class' => 'logo-koyu']) ?><?php endif; ?></a>
    <nav class="nav" aria-label="Ana menü">
      <ul class="nav-list">
      <?php foreach ($navItems as $item): $pid = 'dd-' . (int) $item['id']; ?>
        <?php if ($item['_mega']): ?>
<?= $this->insert('partials/mega-menu', ['item' => $item, 'pid' => $pid, 'cols' => $item['_mega']['cols'], 'all' => $item['_mega']['all']]) ?>
        <?php elseif ($item['_links']): ?>
        <li class="dd<?= $item['_current'] ? ' is-current' : '' ?>" data-dd>
          <a class="nav-link" href="<?= e(Menu::href($item)) ?>" data-dd-trigger aria-controls="<?= e($pid) ?>"><?= e($item['label']) ?> <?= icon('chevron-down', 'ico caret') ?></a>
          <div class="dd-panel dd-list" id="<?= e($pid) ?>">
            <ul>
              <?php foreach ($item['_links'] as $l): ?><li><a href="<?= e(Menu::href($l)) ?>"<?= !empty($l['new_tab']) ? ' target="_blank" rel="noopener"' : '' ?><?= $l['_page'] ? ' aria-current="page"' : '' ?>><?= e($l['label']) ?></a></li><?php endforeach; ?>
            </ul>
            <?php if ($item['_all'] !== ''): ?><a class="all" href="<?= e(Menu::href($item)) ?>"<?= $item['_hub'] ? ' aria-current="page"' : '' ?>><?= e($item['_all']) ?></a><?php endif; ?>
          </div>
        </li>
        <?php else: ?>
        <li><a class="nav-link<?= $item['_current'] ? ' is-current' : '' ?>" href="<?= e(Menu::href($item)) ?>"<?= (int) $item['new_tab'] ? ' target="_blank" rel="noopener"' : '' ?><?= $item['_current'] ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a></li>
        <?php endif; ?>
      <?php endforeach; ?>
      </ul>
    </nav>
    <div class="hdr-actions">
      <a class="icon-btn" href="<?= e(path('/arama')) ?>" aria-label="Sitede ara" data-search-open<?= $cur === '/arama' ? ' aria-current="page"' : '' ?>><?= icon('search') ?></a>
      <button class="icon-btn" type="button" data-theme-toggle aria-label="Açık ya da koyu temaya geç" title="Açık ya da koyu temaya geç"><svg class="theme-ico theme-ico-moon" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><path d="M20.5 14.2A8.5 8.5 0 0 1 9.8 3.5a8.5 8.5 0 1 0 10.7 10.7Z"/></svg><svg class="theme-ico theme-ico-sun" viewBox="0 0 24 24" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="4"/><path d="M12 2.5v2M12 19.5v2M4.6 4.6 6 6M18 18l1.4 1.4M2.5 12h2M19.5 12h2M4.6 19.4 6 18M18 6l1.4-1.4"/></svg></button>
      <?php foreach ($navButtons as $b): ?><a class="btn btn-ghost btn-sm hdr-cta" href="<?= e(Menu::href($b)) ?>"<?= (int) $b['new_tab'] ? ' target="_blank" rel="noopener"' : '' ?><?= $b['_current'] ? ' aria-current="page"' : '' ?>><?= e($b['label']) ?></a><?php endforeach; ?>
      <button class="icon-btn m-only" type="button" data-mnav aria-expanded="false" aria-controls="mnav" aria-label="Menüyü aç"><?= icon('menu', 'ico ico-menu') ?><?= icon('close', 'ico ico-close') ?></button>
    </div>
  </div>
  <?php /* Masaüstü arama paneli: search.js büyüteç düğmesiyle, "/" ve Ctrl+K ile açar; JS yokken gizli kalır, büyüteç /arama'ya gider. */ ?>
  <div class="hdr-search" id="hdr-search" hidden>
    <div class="container">
      <?= $this->insert('partials/arama-kutusu', ['kapat' => true]) ?>
    </div>
  </div>
  <div class="container mnav" id="mnav">
    <?= $this->insert('partials/arama-kutusu') ?>
    <nav aria-label="Mobil menü">
    <?php foreach ($navItems as $item): ?>
      <?php if ($item['_mega']): ?>
<?= $this->insert('partials/mnav-cats', ['item' => $item, 'cols' => $item['_mega']['cols'], 'all' => $item['_mega']['all']]) ?>
      <?php elseif ($item['_links']): ?>
      <details class="mnav-sec"<?= $item['_current'] ? ' open' : '' ?>><summary><?= e($item['label']) ?></summary>
        <ul><?php foreach ($item['_links'] as $l): ?><li><a href="<?= e(Menu::href($l)) ?>"<?= !empty($l['new_tab']) ? ' target="_blank" rel="noopener"' : '' ?><?= $l['_page'] ? ' aria-current="page"' : '' ?>><?= e($l['label']) ?></a></li><?php endforeach; ?>
          <?php if ($item['_all'] !== ''): ?><li><a href="<?= e(Menu::href($item)) ?>"<?= $item['_hub'] ? ' aria-current="page"' : '' ?>><strong><?= e($item['_all']) ?></strong></a></li><?php endif; ?></ul>
      </details>
      <?php else: ?>
      <a class="mnav-link" href="<?= e(Menu::href($item)) ?>"<?= (int) $item['new_tab'] ? ' target="_blank" rel="noopener"' : '' ?><?= $item['_current'] ? ' aria-current="page"' : '' ?>><?= e($item['label']) ?></a>
      <?php endif; ?>
    <?php endforeach; ?>
    <?php foreach ($navButtons as $b): ?><a class="btn btn-primary btn-block mnav-cta" href="<?= e(Menu::href($b)) ?>"<?= (int) $b['new_tab'] ? ' target="_blank" rel="noopener"' : '' ?><?= $b['_current'] ? ' aria-current="page"' : '' ?>><?= e($b['label']) ?></a><?php endforeach; ?>
    </nav>
  </div>
</header>
<?= $this->insert('partials/duyuru', ['duyuru' => $duyuru]) ?>

<main id="icerik">
<?= $this->section('content') ?>
</main>
<?= $this->insert('partials/whatsapp') ?>
<footer class="site-footer">
  <div class="container">
    <div class="ftr-grid">
      <?php foreach ($footer as $col): ?>
      <div class="ftr-col">
        <h2><?= e($col['label']) ?></h2>
        <ul>
        <?php if ($col['item_type'] === 'tools'): ?>
          <?php foreach ($cols as $c): ?><li><a href="<?= e(path('/kategori/' . $c['category']['slug'])) ?>"><?= e($c['category']['name']) ?></a></li><?php endforeach; ?>
          <li><a href="<?= e(path('/araclar')) ?>">Tüm araçlar (<?= $toolCount ?>)</a></li>
        <?php else: ?>
          <?php foreach ($col['item_type'] === 'section' ? Menu::sectionLinks(Menu::sectionOf($col)) : $col['children'] as $ch): ?><li><a href="<?= e(Menu::href($ch)) ?>"<?= !empty($ch['new_tab']) ? ' target="_blank" rel="noopener"' : '' ?>><?= e($ch['label']) ?></a></li><?php endforeach; ?>
        <?php endif; ?>
        </ul>
      </div>
      <?php endforeach; ?>
    </div>
    <div class="ftr-legal">
      <p><?= e(setting('footer_disclaimer', 'Hesaplamalar bilgilendirme amaçlıdır. Beyanname ve bordro işlemlerinde son kontrolü mali müşavirinizle yapın.')) ?></p>
      <p>© <?= date('Y') ?> <?= e(setting('org_name', $siteName)) ?><?php if (setting('contact_email') !== ''): ?> · <a href="mailto:<?= e(setting('contact_email')) ?>"><?= e(setting('contact_email')) ?></a><?php endif; ?><?php $kaynakUrl = (string) setting('kaynak_kodu_url'); if (str_starts_with($kaynakUrl, 'https://')): ?> · <a href="<?= e($kaynakUrl) ?>" rel="noopener">Kaynak kodu (AGPL-3.0)</a><?php endif; ?></p>
    </div>
  </div>
</footer>
<?= $this->insert('partials/arka-plan', ['arkaPlan' => $arkaPlan]) ?>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<script src="<?= e(asset('js/search.js')) ?>" defer></script>
<?= $this->section('scripts') ?>
<?php if (preg_match('/^G-[A-Z0-9]+$/', setting('ga_id'))): ?>
<script type="application/json" id="ga-config"><?= json_encode(['id' => setting('ga_id'), 'path' => path('/')], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_SLASHES) ?></script>
<?php endif; ?>
<?php if (setting('body_end_code') !== ''): ?><?= setting('body_end_code') ?><?php endif; ?>
</body>
</html>
