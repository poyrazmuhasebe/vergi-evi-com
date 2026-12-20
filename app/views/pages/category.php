<?php /** @var App\Core\View $this */ $this->layout('layouts/main', ['seo' => $seo]); ?>
<div class="container">
  <?= $this->insert('partials/crumbs', ['seo' => $seo]) ?>
  <?php /* İnce başlık bandı (App\Core\PageImages, 'genel' türü, slug liste adı): kaydı yoksa basılmaz; listeyi aşağı itmez. */ ?>
  <?php $bant = \App\Core\PageImages::banner('genel', 'kategori-' . $category['slug'], 'list'); ?>
  <div class="page-head liste-bas<?= $bant !== '' ? ' has-bant liste-bant' : '' ?>"><?= $bant ?><div><h1><?= e($category['name']) ?></h1><p class="lead"><?= e($category['short_desc']) ?></p></div></div>
  <?php if ($tools): ?>
    <h2 class="sr-only">Araçlar</h2>
    <div class="grid liste-sade"><?php foreach ($tools as $t): ?><?= $this->insert('partials/tool-card', ['t' => $t]) ?><?php endforeach; ?></div>
  <?php else: ?>
    <p class="muted">Bu kategoride yayında araç bulunmuyor.</p>
  <?php endif; ?>
  <?php if (!empty($category['content'])): ?><div class="prose section"><?= $this->insert('partials/prose', ['html' => safe_html($category['content'])]) ?></div><?php endif; ?>
</div>
