<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\AramaKayitlariController as C;
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Arama kayıtlarını sil', 'active' => 'arama-kayitlari']);
$geri = L::url('arama-kayitlari', ['sayfa' => ''] + C::param($f));
?>
<div class="page-head"><h1>Arama kayıtlarını sil</h1></div>
<section class="card form-narrow">
  <p><strong><?= e($turAdi) ?></strong> · <?= e($kapsam) ?></p>
  <?php if ($sorgular): ?>
    <p>Sorgular (<?= count($sorgular) ?>):</p>
    <ul><?php foreach (array_slice($sorgular, 0, 50) as $s): ?><li><?= e($s) ?></li><?php endforeach; ?><?php if (count($sorgular) > 50): ?><li class="muted">… ve <?= count($sorgular) - 50 ?> sorgu daha</li><?php endif; ?></ul>
  <?php endif; ?>
  <p><strong><?= number_format($adet, 0, ',', '.') ?></strong> kayıt satırı (gün × yüzey × sorgu) kalıcı olarak silinecek. Geri alınamaz; işlem kaydına yazılır.</p>
  <?php if ($adet === 0): ?>
    <p class="muted">Bu kapsamda silinecek kayıt yok.</p>
    <a class="btn btn-ghost" href="<?= e($geri) ?>">Listeye dön</a>
  <?php else: ?>
  <form method="post" action="<?= e(admin_path('arama-kayitlari/sil')) ?>" class="stack">
    <?= csrf_field() ?>
    <?php foreach (['aralik', 'bas', 'bit', 'yuzey', 'sonucsuz', 'q', 'sira'] as $k): if ((string) $f[$k] === '') { continue; } ?>
      <input type="hidden" name="<?= e($k) ?>" value="<?= e((string) $f[$k]) ?>">
    <?php endforeach; ?>
    <input type="hidden" name="boyut" value="<?= (int) $f['boyut'] ?>">
    <input type="hidden" name="tur" value="<?= e($tur === 'tek' ? 'secili' : $tur) ?>">
    <?php foreach ($sorgular as $s): ?><input type="hidden" name="sorgular[]" value="<?= e($s) ?>"><?php endforeach; ?>
    <input type="hidden" name="onay" value="1">
    <?php if ($tur === 'tumu'): ?>
      <?php if ($yanlisMetin): ?><div class="alert alert-error" role="alert">Onay metni eşleşmedi; silinmedi.</div><?php endif; ?>
      <label class="fld"><span>Onaylamak için kutuya <strong>SİL</strong> yazın</span><input type="text" name="onay_metni" required autocomplete="off" maxlength="10"></label>
    <?php endif; ?>
    <div class="row-gap">
      <button class="btn btn-primary" type="submit">Evet, <?= number_format($adet, 0, ',', '.') ?> kaydı sil</button>
      <a class="btn btn-ghost" href="<?= e($geri) ?>">Vazgeç</a>
    </div>
  </form>
  <?php endif; ?>
</section>
