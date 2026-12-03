<?php
/** @var App\Core\View $this */
$this->layout('layouts/admin', ['title' => 'Varsayılana dön', 'active' => 'ayarlar']);
$goster = static function (array $r, string $v): string {
    if ($r['stype'] === 'bool') {
        return $v === '1' ? 'Açık' : 'Kapalı';
    }
    return $v === '' ? '(boş)' : $v;
};
?>
<div class="page-head"><h1>Ayarı varsayılana döndür</h1></div>
<section class="card form-narrow">
  <p><strong><?= e($r['label']) ?></strong> <small class="muted">(<code><?= e($r['skey']) ?></code> · <?= e($labels[$r['sgroup']] ?? $r['sgroup']) ?>)</small></p>
  <p class="muted">Bu ayar ilk kurulumdaki varsayılan değerine döndürülecek. İşlem kaydına yazılır.</p>
  <h2 class="h3">Şu anki değer</h2>
  <pre class="ayar-onay-deger"><?= e($goster($r, (string) $r['svalue'])) ?></pre>
  <h2 class="h3">Varsayılan değer</h2>
  <pre class="ayar-onay-deger"><?= e($goster($r, (string) $r['default_value'])) ?></pre>
  <form method="post" action="<?= e(admin_path('ayarlar/varsayilan')) ?>" class="row-gap">
    <?= csrf_field() ?>
    <input type="hidden" name="_varsayilan" value="<?= e($r['skey']) ?>">
    <input type="hidden" name="onay" value="1">
    <?php if ($geri !== ''): ?><input type="hidden" name="_geri" value="<?= e(ltrim($geri, '?')) ?>"><?php endif; ?>
    <button class="btn btn-primary" type="submit">Evet, varsayılana dön</button>
    <a class="btn btn-ghost" href="<?= e(admin_path('ayarlar') . $geri . '#' . $r['sgroup']) ?>">Vazgeç</a>
  </form>
</section>
