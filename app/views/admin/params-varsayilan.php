<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Varsayılana dön', 'active' => 'parametreler']); ?>
<div class="page-head"><h1>Parametreyi temel değere döndür</h1></div>
<section class="card form-narrow">
  <p><strong><?= e($k['label'] ?: $k['skey']) ?></strong> <small class="muted">(<code><?= e($k['skey']) ?></code>)</small> ·
    <?= e(tr_date($date)) ?> tarihli dönem</p>
  <p class="muted">Bu dönemdeki değer silinir; parametre dönemde temel (varsayılan) değerini kullanır. İşlem kaydına yazılır.</p>
  <h2 class="h3">Bu dönemdeki değer</h2>
  <pre class="ayar-onay-deger"><?= e($cur) ?></pre>
  <h2 class="h3">Varsayılan (temel değer)</h2>
  <pre class="ayar-onay-deger"><?= e((string) $k['svalue']) ?></pre>
  <form method="post" action="<?= e(admin_path('parametreler/varsayilan')) ?>" class="row-gap">
    <?= csrf_field() ?>
    <input type="hidden" name="_varsayilan" value="<?= e($k['skey']) ?>">
    <input type="hidden" name="valid_from" value="<?= e($date) ?>">
    <input type="hidden" name="onay" value="1">
    <button class="btn btn-primary" type="submit">Evet, temel değere dön</button>
    <a class="btn btn-ghost" href="<?= e(admin_path('parametreler') . '#d' . $date) ?>">Vazgeç</a>
  </form>
</section>
