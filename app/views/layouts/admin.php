<?php
/** @var App\Core\View $this */
use App\Core\Session;

$title = $title ?? 'Yönetim';
$active = $active ?? '';
$flash = Session::pullFlash('msg');
$nav = [
    ['', 'Özet', 'dashboard'],
    ['araclar', 'Araçlar', 'calc'],
    ['kategoriler', 'Kategoriler', 'folder'],
    ['menu', 'Menü', 'menu'],
    ['sayfalar', 'Sayfalar', 'file'],
    ['kurum-numaralari', 'Kurum Numaraları', 'book'],
    ['kurum-talepleri', 'Numara talepleri', 'inbox'],
    ['beyanname-takvimi', 'Beyanname takvimi', 'calendar'],
    ['hata-bildirimleri', 'Hata bildirimleri', 'inbox'],
    ['seo', 'SEO', 'search'],
    ['gorseller', 'Görseller', 'image'],
    ['ayarlar', 'Site Ayarları', 'settings'],
    ['parametreler', 'Parametre dönemleri', 'calendar'], ['esitle', 'Kod ile eşitle', 'refresh'], ['earsiv-test', 'e-Arşiv bağlantı testi', 'shield'], ['gunluk', 'Hata günlüğü', 'alert'],
    ['yoneticiler', 'Yöneticiler', 'users'],
];
// Panel modüllerinin menü öğeleri: app/routes/admin-nav/<modul>.php → [[yol, etiket, simge, 'admin'|izin|null], …] (dördüncü öğe 'admin' ise yalnız tam yetkili,
// App\Core\Yetki izin adıysa o izne sahip olan görür). Tüm öğeler ayrıca yolun gerektirdiği izne göre süzülür (Yetki::menuGorebilir).
foreach (glob(APP_PATH . '/routes/admin-nav/*.php') ?: [] as $__nf) {
    foreach ((array) (require $__nf) as $__ni) {
        if (is_array($__ni) && isset($__ni[0], $__ni[1], $__ni[2]) && App\Core\Yetki::menuGorebilir($admin ?? null, (string) $__ni[0], isset($__ni[3]) ? (string) $__ni[3] : null)) {
            array_splice($nav, count($nav) - 1, 0, [[$__ni[0], $__ni[1], $__ni[2]]]);
        }
    }
}
?><!doctype html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<?php if (App\Core\Response::isNoReferrer()): ?><meta name="referrer" content="no-referrer">
<?php endif; ?><meta name="csrf-token" content="<?= e(csrf_token()) ?>">
<title><?= e($title) ?> · Yönetim · <?= e(setting('site_name', 'Site Adı')) ?></title>
<link rel="icon" href="<?= e(media_url('favicon')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('css/admin.css')) ?>">
</head>
<body class="adm">
<?php if (!empty($admin)): ?>
<header class="adm-top">
  <button class="adm-burger" type="button" aria-label="Menüyü aç" data-toggle="adm-side"><?= icon('menu') ?></button>
  <a class="adm-brand" href="<?= e(admin_path()) ?>"><?= e(setting('site_name', 'Site Adı')) ?> <small>Yönetim</small></a>
  <div class="adm-top-r">
    <a href="<?= e(path('/')) ?>" target="_blank" rel="noopener" class="btn btn-ghost btn-sm"><?= icon('external') ?> Siteyi gör</a>
    <span class="adm-user"><?= e($admin['name'] ?: $admin['username']) ?></span>
    <form method="post" action="<?= e(admin_path('cikis')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit">Çıkış</button></form>
  </div>
</header>
<div class="adm-wrap">
  <nav class="adm-side" id="adm-side" aria-label="Yönetim menüsü">
    <?php foreach ($nav as [$p, $label, $ic]):
        if (!App\Core\Yetki::menuGorebilir($admin, (string) $p)) continue; ?>
      <a href="<?= e(admin_path($p)) ?>" class="<?= $active === $p ? 'is-active' : '' ?>"><?= icon($ic) ?><span><?= e($label) ?></span><?php if ($p === 'kurum-talepleri' && ($bekleyenTalep ??= App\Core\KurumTalep::bekleyenSayisi(App\Core\Database::instance())) > 0): ?> <span class="badge badge-warn" aria-label="<?= (int) $bekleyenTalep ?> bekleyen talep"><?= (int) $bekleyenTalep ?></span><?php endif; ?><?php
        // Güncelleme notları rozeti: okunmamış uyarı + alarm (alarm varsa kırmızı); yalnız menüyü gören (parametre izni) için sorgulanır
        if ($p === 'otomatik-guncelleme/notlar' && ($ogRozet ??= App\Core\Guncelleme\NotDeposu::rozet())['toplam'] > 0): ?> <span class="badge <?= $ogRozet['alarm'] > 0 ? 'badge-err' : 'badge-warn' ?>" aria-label="<?= (int) $ogRozet['toplam'] ?> okunmamış uyarı/alarm<?= $ogRozet['alarm'] > 0 ? ', ' . (int) $ogRozet['alarm'] . ' alarm' : '' ?>"><?= (int) $ogRozet['toplam'] ?></span><?php endif; ?></a>
    <?php endforeach; ?>
    <a href="<?= e(admin_path('parola')) ?>" class="<?= $active === 'parola' ? 'is-active' : '' ?>"><?= icon('lock') ?><span>Parolam</span></a>
  </nav>
  <main class="adm-main" id="icerik">
<?php else: ?>
<main class="adm-auth">
<?php endif; ?>
    <?php if ($flash): ?>
      <div class="alert alert-text alert-<?= e($flash['type']) ?>" role="status"><?= e($flash['text']) ?></div>
    <?php endif; ?>
    <?= $this->section('content') ?>
  </main>
<?php if (!empty($admin)): ?>
</div>
<?php endif; ?>
<script src="<?= e(asset('js/admin.js')) ?>" defer></script>
</body>
</html>
