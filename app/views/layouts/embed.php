<?php
/**
 * Gömme düzeni (/gom/{slug}): başka sitelerin iframe'inde açılan en sade araç sayfası.
 * Site başlığı, menü, alt bilgi, çerez bandı, analitik ve yönetimden eklenen head/body kodu YOKTUR (oturum/çerez açılmaz).
 * Araç formlarının action'ı /gom/{slug}'a çevrilir; diğer bağlantılar yeni sekmede açılır (<base target="_blank">).
 * @var App\Core\View $this
 * @var App\Core\Seo $seo
 * @var array $tool
 */
use App\Core\Embed;

$seo->schemas = [];      // Yapılandırılmış veri kanonik araç sayfasında; gömme sayfası dizinlenmez.
$seo->customSchema = '';
// Gömme sayfası noindex (rakip/gömen sitenin bizim içerikle dizinlenmemesi için KALIR); farklı adrese canonical verilmez
// (noindex + başka URL'ye canonical çelişkili sinyal). Yalnız <link> çıktısı kapanır, $seo->canonical değişkeni korunur.
$seo->canonicalLink = false;
$siteName = setting('site_name', 'Site Adı');
// Formlar kendi sayfasına (/gom/{slug}) gönderilir ve çerçeve içinde kalır.
// (#sonuc bağlantısı gömmede eklenmez: çerçeve kısa, JS açıkken site.js sonuca kaydırır.)
$content = str_replace(
    'action="' . e(path('/araclar/' . $tool['slug'])) . '"',
    'action="' . e(path(Embed::path($tool))) . '" target="_self"',
    $this->section('content')
);
?><!doctype html>
<html lang="tr" class="is-embed">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?= $seo->render() ?>

<base target="_blank">
<link rel="icon" href="<?= e(media_url('favicon')) ?>" type="image/svg+xml">
<?= App\Core\Theme::preloadTags() ?>
<link rel="stylesheet" href="<?= e(asset('css/main.css')) ?>">
<?= App\Core\Theme::styleTag() ?>
<?= $this->section('head') ?>
</head>
<body class="embed-body">
<main id="icerik">
<?= $content ?>
</main>
<p class="embed-source container">Kaynak: <a href="<?= e(url('/araclar/' . $tool['slug'])) ?>" target="_blank" rel="noopener"><?= e($siteName) ?> — <?= e($tool['name']) ?></a></p>
<script src="<?= e(asset('js/site.js')) ?>" defer></script>
<?= $this->section('scripts') ?>
</body>
</html>
