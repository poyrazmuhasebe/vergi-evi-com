<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'Formül sürümü ' . (int) $surum['surum_no'], 'active' => 'formuller']);
$no = (int) $surum['surum_no'];
$yNo = $yayindaki ? (int) $yayindaki['surum_no'] : null;
$degisen = count(array_filter($fark, static fn ($r) => $r[0] !== '='));
?>
<div class="page-head">
  <h1><?= e($tool['name']) ?> <small class="muted">· sürüm <?= $no ?></small></h1>
  <div class="actions">
    <a class="btn btn-ghost btn-sm" href="<?= e(admin_path('formuller/' . $modul)) ?>">Düzenleyiciye dön</a>
    <a class="btn btn-ghost btn-sm" href="<?= e(admin_path('formuller/' . $modul) . '?surum=' . $no) ?>"><?= icon('edit') ?> Bu sürümü düzenleyicide aç</a>
    <?php if ((int) $surum['yayinda'] !== 1): ?>
    <form method="post" action="<?= e(admin_path('formuller/' . $modul . '/yayinla')) ?>" data-confirm="Sürüm <?= $no ?> yayına alınsın mı?"><?= csrf_field() ?>
      <input type="hidden" name="surum" value="<?= $no ?>"><button class="btn btn-primary btn-sm" type="submit"><?= $yNo !== null && $no < $yNo ? 'Geri al (bu sürüme dön)' : 'Yayına al' ?></button></form>
    <?php endif; ?>
  </div>
</div>
<dl class="formul-ornek">
  <dt>Kaydeden</dt><dd><?= e((string) $surum['degistiren']) ?> · <?= e((string) $surum['olusturma']) ?></dd>
  <dt>Not</dt><dd><?= e((string) $surum['notu']) ?: '—' ?></dd>
  <dt>Durum</dt><dd><?= (int) $surum['yayinda'] === 1 ? '<span class="badge badge-ok">Yayında</span>' : '<span class="badge">Taslak</span>' ?></dd>
  <dt>Kayıttaki test sonucu</dt><dd><span class="badge <?= (int) $surum['testler_gecti'] === 1 ? 'badge-ok' : 'badge-err' ?>"><?= e((string) $surum['test_ozeti']) ?></span></dd>
</dl>
<?php $kalan = array_filter($testSonucu, static fn ($r) => is_array($r) && empty($r['gecti'])); if ($kalan): ?>
<div class="alert alert-error"><ul class="formul-hatalar"><?php foreach ($kalan as $r): ?><li><?= e((string) ($r['ad'] ?? '')) ?>: <?= e((string) ($r['mesaj'] ?? '')) ?></li><?php endforeach; ?></ul></div>
<?php endif; ?>
<section class="card">
  <h2><?= $yNo === null ? 'Tanım (yayında sürüm yok)' : ($yNo === $no ? 'Tanım (yayındaki sürüm)' : 'Yayındaki sürüm ' . $yNo . ' ile fark') ?>
    <?php if ($yNo !== null && $yNo !== $no): ?><span class="badge <?= $degisen ? 'badge-warn' : 'badge-ok' ?>"><?= $degisen ? $degisen . ' satır farklı' : 'Aynı' ?></span><?php endif; ?></h2>
  <p class="muted"><span class="formul-fark-ornek is-sil">− yayındaki</span> <span class="formul-fark-ornek is-ekle">+ bu sürüm</span></p>
  <pre class="formul-fark"><?php foreach ($fark as [$t, $satir]): ?><span class="<?= $t === '+' ? 'is-ekle' : ($t === '-' ? 'is-sil' : '') ?>"><?= e(($t === '=' ? '  ' : $t . ' ') . $satir) ?></span>
<?php endforeach; ?></pre>
</section>
