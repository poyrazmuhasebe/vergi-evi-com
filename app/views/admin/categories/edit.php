<?php
/** @var App\Core\View $this */
$c = $category ?? [];
$isNew = empty($c['id']);
$this->layout('layouts/admin', ['title' => $isNew ? 'Yeni kategori' : $c['name'], 'active' => 'kategoriler']);
$v = static fn (string $k, string $d = '') => (string) ($c[$k] ?? $d);
?>
<div class="page-head"><h1><?= $isNew ? 'Yeni kategori' : e($c['name']) ?></h1><a class="btn btn-ghost" href="<?= e(admin_path('kategoriler')) ?>">Listeye dön</a></div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card form-narrow">
  <?= csrf_field() ?>
  <label class="fld"><span>Kategori adı</span><input type="text" name="name" required maxlength="160" value="<?= e($v('name')) ?>"></label>
  <label class="fld"><span>Slug</span><input type="text" name="slug" maxlength="120" value="<?= e($v('slug')) ?>"></label>
  <label class="fld"><span>Kısa açıklama</span><textarea name="short_desc" rows="2" maxlength="300"><?= e($v('short_desc')) ?></textarea></label>
  <label class="fld"><span>Kategori sayfası içeriği (HTML)</span><textarea name="content" rows="8" class="code"><?= e($v('content')) ?></textarea></label>
  <div class="fld-row">
    <label class="fld"><span>İkon</span><input type="text" name="icon" value="<?= e($v('icon', 'calc')) ?>"></label>
    <label class="fld"><span>Sıra</span><input type="number" name="sort_order" value="<?= e($v('sort_order', '0')) ?>"></label>
  </div>
  <label class="check"><input type="checkbox" name="is_active" value="1" <?= (int) $v('is_active', '1') ? 'checked' : '' ?>> Aktif</label>
  <div class="row-gap">
    <button class="btn btn-primary" type="submit">Kaydet</button>
    <?php if (!$isNew): ?><button class="btn btn-danger" type="submit" name="_action" value="delete" data-confirm="Kategori silinsin mi?">Sil</button><?php endif; ?>
  </div>
</form>
