<?php
/** @var App\Core\View $this */
$isNew = empty($n['id']);
$this->layout('layouts/admin', ['title' => $isNew ? 'Yeni niyet' : 'Niyet: ' . $n['anahtar'], 'active' => 'asistan']);
$f = static fn (string $k, string $def = '') => (string) ($form[$k] ?? ($n[$k] ?? $def));
$secili = (string) ($form['dugum'] ?? ($n['dugum_anahtar'] ?? $onDugum));
?>
<div class="page-head"><h1><?= $isNew ? 'Yeni niyet' : 'Niyet: ' . e($n['anahtar']) ?></h1>
  <div class="row-gap"><a class="btn btn-ghost" href="<?= e(admin_path('asistan/niyetler')) ?>">Listeye dön</a></div>
</div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="fld-row">
    <?php if ($isNew): ?>
      <label class="fld"><span>Anahtar (küçük harf, rakam, - ve _; sonradan değiştirilemez)</span><input type="text" name="anahtar" required maxlength="60" pattern="[a-z0-9][a-z0-9_\-]{0,59}" value="<?= e($f('anahtar')) ?>"></label>
    <?php endif; ?>
    <label class="fld"><span>Gideceği düğüm</span><select name="dugum" required><option value="">Seçin</option>
      <?php foreach ($dugumAnahtarlari as $a): ?><option value="<?= e($a) ?>"<?= $secili === $a ? ' selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?>
    </select></label>
    <label class="fld"><span>Öncelik (-9…9; yalnız eşit puanda sırayı belirler)</span><input type="number" name="oncelik" min="-9" max="9" value="<?= e($f('oncelik', '0')) ?>"></label>
    <div class="fld"><input type="hidden" name="aktif" value="0"><label class="check"><input type="checkbox" name="aktif" value="1"<?= $f('aktif', '1') === '1' ? ' checked' : '' ?>> Etkin</label></div>
  </div>
  <label class="fld"><span>İfadeler (her satıra bir ifade; en çok 120 karakter. Türkçe karaktersiz ve kısaltmalı yazımları da ekleyin)</span>
    <textarea name="ifadeler" rows="12" required><?= e($f('ifadeler')) ?></textarea></label>
  <div class="row-gap">
    <button class="btn btn-primary" type="submit">Kaydet</button>
    <?php if (!$isNew): ?><button class="btn btn-danger" type="submit" name="_action" value="delete" formnovalidate data-confirm="Niyet kalıcı olarak silinsin mi?">Niyeti sil</button><?php endif; ?>
  </div>
</form>
<?php if (!$isNew): ?><p><a href="<?= e(admin_path('asistan') . '?q=' . rawurlencode((string) (explode("\n", (string) $n['ifadeler'])[0] ?? '')) . '#dene') ?>">İlk ifadeyi "Bu soruyu dene" ile sına</a></p><?php endif; ?>
