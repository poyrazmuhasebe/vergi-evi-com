<?php /** @var App\Core\View $this */ $this->layout('layouts/main', ['seo' => $seo]); ?>
<div class="container section">
<div class="err-page">
  <?= App\Core\Theme::img('illus-404', ['alt' => '']) ?>
  <p class="err-code">HATA 404</p>
  <h1>Sayfa bulunamadı</h1>
  <p class="muted">Aradığınız sayfa taşınmış ya da kaldırılmış olabilir. Aradığınız araç, oran, tarih ya da kodu buradan bulabilirsiniz.</p>
  <?= $this->insert('partials/arama-kutusu', ['ornek' => 'Örn. KDV, kıdem, vergi dairesi']) ?>
  <ul class="chips">
    <li><a class="chip" href="<?= e(path('/araclar')) ?>">Tüm araçlar</a></li>
    <li><a class="chip" href="<?= e(path('/')) ?>">Ana sayfa</a></li>
  </ul>
</div>
</div>
