<?php /** @var App\Core\View $this */ $this->layout('layouts/main', ['seo' => $seo]); ?>
<div class="container section">
<div class="err-page">
  <p class="err-code">Hata 404</p>
  <h1>Sayfa bulunamadı</h1>
  <p class="muted">Bu adreste bir sayfa yok; adres değişmiş ya da sayfa kaldırılmış olabilir. Hesabın, oranın ya da kodun adını yazarak arayın:</p>
  <?= $this->insert('partials/arama-kutusu', ['ornek' => 'Örn. KDV, kıdem, vergi dairesi']) ?>
  <ul class="chips">
    <li><a class="chip" href="<?= e(path('/araclar')) ?>">Tüm araçlar</a></li>
    <li><a class="chip" href="<?= e(path('/')) ?>">Ana sayfa</a></li>
  </ul>
</div>
</div>
