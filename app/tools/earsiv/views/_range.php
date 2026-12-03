<?php /** Tarih aralığı + sorgula formu. $id: liste kimliği */ [$bas, $bit] = $range; $toIso = static fn ($d) => implode('-', array_reverse(explode('/', $d))); ?>
<form class="card ea-range" data-range-form="<?= e($id) ?>">
  <div class="fld-row">
    <label class="fld"><span>Başlangıç</span><input type="date" name="bas" value="<?= e($toIso($bas)) ?>" required></label>
    <label class="fld"><span>Bitiş</span><input type="date" name="bit" value="<?= e($toIso($bit)) ?>" required></label>
    <div class="fld"><span>&nbsp;</span><button class="btn btn-primary" type="submit"><?= icon('search') ?> Sorgula</button></div>
  </div>
  <small class="muted">GİB tek sorguda en fazla 7 günlük ve aynı ay içindeki aralığa izin verir.</small>
</form>
