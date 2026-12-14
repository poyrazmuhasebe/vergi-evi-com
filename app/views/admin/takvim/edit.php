<?php
/** @var App\Core\View $this */
use App\Core\Takvim as T;

$t = $t ?? [];
$isNew = empty($t['id']);
$this->layout('layouts/admin', ['title' => $isNew ? 'Yeni takvim kaydı' : (string) $t['baslik'], 'active' => 'beyanname-takvimi']);
$v = static fn (string $f, string $d = '') => (string) ($t[$f] ?? $d);
?>
<div class="page-head"><h1><?= $isNew ? 'Yeni takvim kaydı' : e($t['baslik']) ?></h1>
  <div class="row-gap"><?php if (!$isNew && (int) ($t['is_active'] ?? 0) === 1 && (string) ($t['tarih'] ?? '') >= date('Y-m-d')): ?><a class="btn btn-ghost" href="<?= e(path('/beyanname-takvimi')) ?>#t-<?= (int) $t['id'] ?>" target="_blank" rel="noopener">Sitede gör</a><?php elseif (!$isNew): ?><span class="muted">Sitede listelenmez (pasif ya da son günü geçmiş).</span><?php endif; ?>
  <a class="btn btn-ghost" href="<?= e(admin_path('beyanname-takvimi')) ?>">Listeye dön</a></div>
</div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="fld-row">
    <label class="fld"><span>Son gün</span><input type="date" name="tarih" required value="<?= e($v('tarih')) ?>"></label>
    <label class="fld"><span>Tür</span><select name="tur"><?php foreach (T::TURLER as $k => $l): ?><option value="<?= e($k) ?>"<?= $v('tur', 'diger') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  </div>
  <label class="fld"><span>Başlık (ör. "KDV beyannamesi ve ödemesi (Ocak 2027)")</span><input type="text" name="baslik" required maxlength="200" value="<?= e($v('baslik')) ?>"></label>
  <label class="fld"><span>Açıklama (kesin olmayan tarihlerde "GİB takvimi yayımlanınca teyit edilmelidir." notunu ekleyin)</span><textarea name="aciklama" rows="4" maxlength="1000"><?= e($v('aciklama')) ?></textarea></label>
  <label class="fld"><span>Dayanak / kaynak (ör. "KDVK md. 41; VUK md. 18" ya da süre uzatımı sirküleri)</span><input type="text" name="kaynak" maxlength="300" value="<?= e($v('kaynak')) ?>"></label>
  <div class="fld-row">
    <label class="fld"><span>İlgili araç</span><select name="arac_slug"><option value="">— Yok —</option><?php foreach ($araclar as $slug => $ad): ?><option value="<?= e($slug) ?>"<?= $v('arac_slug') === $slug ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span>Aynı gün içinde sıra</span><input type="number" name="sort_order" value="<?= e($v('sort_order', '0')) ?>"></label>
    <div class="fld"><input type="hidden" name="is_active" value="0"><label class="check"><input type="checkbox" name="is_active" value="1"<?= (int) $v('is_active', '1') ? ' checked' : '' ?>> Sitede yayında</label></div>
  </div>
  <div class="row-gap">
    <button class="btn btn-primary" type="submit">Kaydet</button>
    <?php if (!$isNew): ?><button class="btn btn-danger" type="submit" name="_action" value="delete" data-confirm="Takvim kaydı kalıcı olarak silinsin mi?">Kaydı sil</button><?php endif; ?>
  </div>
</form>
