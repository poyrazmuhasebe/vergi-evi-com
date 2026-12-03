<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\HataBildirimleriController as H;
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Hata bildirimleri', 'active' => 'hata-bildirimleri']);
$geri = http_build_query(array_filter($f, static fn ($v) => $v !== '' && $v !== 1), '', '&', PHP_QUERY_RFC3986);
?>
<div class="page-head"><h1>Hata bildirimleri</h1></div>
<p class="muted">Ziyaretçilerin araç ve içerik sayfalarındaki "Hata bildir" bağlantısından gönderdiği kayıtlar. IP adresi saklanmaz;
isteğe bağlı e-posta adresleri 1 yıl sonra, kayıtlar 2 yıl sonra bakım betiğiyle silinir.</p>
<nav class="row-gap" aria-label="Duruma göre süz">
  <a class="btn btn-sm <?= $durum === '' ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(L::url('hata-bildirimleri', ['q' => $f['q'], 'bas' => $f['bas'], 'bit' => $f['bit']])) ?>"<?= $durum === '' ? ' aria-current="page"' : '' ?>>Tümü (<?= array_sum($sayilar) ?>)</a>
  <?php foreach (H::DURUMLAR as $k => $l): ?>
    <a class="btn btn-sm <?= $durum === $k ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e(L::url('hata-bildirimleri', ['durum' => $k, 'q' => $f['q'], 'bas' => $f['bas'], 'bit' => $f['bit']])) ?>"<?= $durum === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?> (<?= (int) ($sayilar[$k] ?? 0) ?>)</a>
  <?php endforeach; ?>
</nav>
<form method="get" class="liste-suzgec" role="search" aria-label="Bildirimleri süz" data-liste>
  <?php if ($durum !== ''): ?><input type="hidden" name="durum" value="<?= e($durum) ?>"><?php endif; ?>
  <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Açıklama, sayfa, e-posta ya da not" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Başlangıç</span><input type="date" name="bas" value="<?= e($f['bas']) ?>"></label>
  <label class="fld"><span>Bitiş</span><input type="date" name="bit" value="<?= e($f['bit']) ?>"></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<div data-liste-sonuc>
<?= L::ozet('hata-bildirimleri', $f, $liste['toplam'], array_sum($sayilar), $liste['sayfa'], $liste['toplamSayfa'], 'bildirim') ?>
<?= L::kesikNotu($liste['kesik'], H::ARAMA_SINIRI) ?>
<?php if (!$rows): ?><?= L::bos('hata-bildirimleri', $f) ?><?php endif; ?>
<?php foreach ($rows as $r): ?>
  <section class="card hb-kayit">
    <p class="muted"><strong>#<?= (int) $r['id'] ?></strong> · <?= e(date('d.m.Y H:i', strtotime((string) $r['created_at']))) ?>
      <?php if ($r['sayfa'] !== ''): ?> · Sayfa: <a href="<?= e(path((string) $r['sayfa'])) ?>" target="_blank" rel="noopener"><?= e($r['sayfa']) ?></a><?php endif; ?>
      <?php if ($r['eposta'] !== ''): ?> · E-posta: <a href="mailto:<?= e($r['eposta']) ?>"><?= e($r['eposta']) ?></a><?php endif; ?>
      · <span class="badge <?= $r['durum'] === 'yeni' ? 'badge-warn' : ($r['durum'] === 'duzeltildi' ? 'badge-ok' : '') ?>"><?= e(H::DURUMLAR[$r['durum']] ?? $r['durum']) ?></span></p>
    <p class="hb-metin"><?= nl2br(L::vurgu((string) $r['aciklama'], $f['q'])) ?></p>
    <form method="post" action="<?= e(admin_path('hata-bildirimleri/' . (int) $r['id'])) ?>" class="row-gap">
      <?= csrf_field() ?>
      <input type="hidden" name="geri" value="<?= e($geri) ?>">
      <label class="sr-only" for="d<?= (int) $r['id'] ?>">Durum</label>
      <select id="d<?= (int) $r['id'] ?>" name="durum"><?php foreach (H::DURUMLAR as $k => $l): ?><option value="<?= e($k) ?>"<?= $r['durum'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select>
      <label class="sr-only" for="n<?= (int) $r['id'] ?>">Not</label>
      <input id="n<?= (int) $r['id'] ?>" type="text" name="yonetici_notu" maxlength="500" value="<?= e((string) $r['yonetici_notu']) ?>" placeholder="İç not (yalnız yönetim)">
      <button class="btn btn-primary btn-sm" type="submit">Kaydet</button>
      <button class="btn btn-ghost btn-sm" type="submit" name="_action" value="delete" data-confirm="Bildirim kalıcı olarak silinsin mi?">Sil</button>
    </form>
  </section>
<?php endforeach; ?>
<?= L::sayfaNav('hata-bildirimleri', $f, $liste['sayfa'], $liste['toplamSayfa'], 'Bildirim sayfaları') ?>
</div>
<?= L::betikler() ?>
