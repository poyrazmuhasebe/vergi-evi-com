<?php /** @var App\Core\View $this */
$seo->robots = 'noindex,follow'; // /gom yanıtında gömme düzeni ve frame-ancestors (Response::securityHeaders, Embed::active) — iframe'de görünür
$this->layout(App\Core\Embed::active() && !empty($tool) ? 'layouts/embed' : 'layouts/main', ['seo' => $seo, 'tool' => $tool ?? []]); ?>
<div class="container section">
<div class="err-page">
  <p class="err-code">Hata 429</p>
  <h1><?= e($baslik ?? 'Çok fazla hesaplama isteği') ?></h1>
  <p class="muted"><?= e($aciklama ?? 'Kısa sürede çok sayıda hesaplama gönderildi; sınır bir dakika içinde kalkar. Tarayıcınızda JavaScript açıksa hesap sayfada, sunucuya gönderilmeden yapılır ve bu sınıra takılmaz.') ?></p>
  <ul class="chips">
    <li><a class="chip" href="<?= e(path('/araclar')) ?>">Tüm araçlar</a></li>
    <li><a class="chip" href="<?= e(path('/')) ?>">Ana sayfa</a></li>
  </ul>
</div>
</div>
