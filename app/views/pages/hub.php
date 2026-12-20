<?php /** @var App\Core\View $this */ $this->layout('layouts/main', ['seo' => $seo]); ?>
<div class="container">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <?php $bant = \App\Core\PageImages::banner('genel', 'araclar', 'list'); ?>
  <div class="page-head liste-bas<?= $bant !== '' ? ' has-bant liste-bant' : '' ?>"><?= $bant ?><div><h1>Tüm hesaplama araçları</h1>
    <p class="lead">Vergi, bordro, faiz ve fatura işlemleri için hazırladığımız hesaplama araçlarının tamamı. Kategoriye göre gezinin ya da arayın.</p></div></div>
  <?= $this->insert('partials/arama-kutusu', ['sinif' => 'search-page-form', 'ornek' => 'Örn. tevkifat, kıdem, IBAN']) ?>
  <?php foreach ($groups as $g): $c = $g['category']; ?>
    <section class="cat-block" id="<?= e($c['slug']) ?>">
      <h2><a href="<?= e(path('/kategori/' . $c['slug'])) ?>"><?= e($c['name']) ?></a></h2>
      <div class="grid liste-sade"><?php foreach ($g['tools'] as $t): ?><?= $this->insert('partials/tool-card', ['t' => $t]) ?><?php endforeach; ?></div>
    </section>
  <?php endforeach; ?>
</div>
