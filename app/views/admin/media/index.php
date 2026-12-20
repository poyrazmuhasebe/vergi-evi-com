<?php
/** @var App\Core\View $this */
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Görseller', 'active' => 'gorseller']);
$groupLabels = ['marka' => 'Marka (logo, favicon, paylaşım)', 'illustrasyon' => 'İllüstrasyonlar', 'arac' => 'Araç görselleri', 'anasayfa' => 'Ana sayfa fotoğrafları', 'sayfa' => 'Sayfa fotoğrafları (başlık bandı, içerik, kapanış)', 'genel' => 'Genel'];
?>
<div class="page-head"><h1>Görsel yönetimi</h1></div>
<p class="muted">Sitedeki her görsel burada listelenir. Yeni dosya seçtiğiniz anda yüklenir ve sitede hemen değişir. "Varsayılana dön" sistemin çizdiği özgün SVG'yi geri getirir. Desteklenen: SVG, PNG, JPG, WEBP, GIF, ICO (en fazla 4 MB).</p>
<form method="get" class="liste-suzgec" role="search" aria-label="Görselleri süz" data-liste="yerel"<?= L::etkin($f) ? ' data-liste-sunucu' : '' ?>>
  <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Anahtar, başlık ya da kullanım yeri" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Grup</span><select name="grup"><option value="">Tümü</option>
    <?php foreach ($grupAdlari as $g): ?><option value="<?= e($g) ?>"<?= $f['grup'] === $g ? ' selected' : '' ?>><?= e($groupLabels[$g] ?? ucfirst($g)) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Dosya</span><select name="kaynak"><option value="">Tümü</option>
    <option value="ozel"<?= $f['kaynak'] === 'ozel' ? ' selected' : '' ?>>Özel yüklenmiş</option>
    <option value="varsayilan"<?= $f['kaynak'] === 'varsayilan' ? ' selected' : '' ?>>Varsayılan SVG</option></select></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<div data-liste-sonuc>
<?= L::ozet('gorseller', $f, $bulunan, $hepsi, 1, 1, 'görsel') ?>
<?php if (!$groups): ?><?= L::bos('gorseller', $f) ?><?php endif; ?>
<?php foreach ($groups as $g => $items): ?>
<section class="card" data-liste-grup>
  <h2><?= e($groupLabels[$g] ?? ucfirst($g)) ?></h2>
  <div class="media-grid">
  <?php foreach ($items as $m): $custom = $m['file_path'] !== ''; ?>
    <article class="media-card" id="m<?= (int) $m['id'] ?>" data-ara="<?= e(L::metin((string) $m['mkey'], (string) $m['title'], (string) $m['usage_note'], (string) $m['alt_text'])) ?>" data-f-grup="<?= e($g) ?>" data-f-kaynak="<?= $custom ? 'ozel' : 'varsayilan' ?>">
      <div class="media-prev"><img src="<?= e(media_url($m['mkey'])) ?>" alt="" loading="lazy" data-media-img></div>
      <div class="media-body">
        <h3><span data-vurgu><?= L::vurgu((string) $m['title'], $f['q']) ?></span> <?= $custom ? '<span class="badge badge-ok">özel</span>' : '<span class="badge">varsayılan</span>' ?></h3>
        <p class="muted small"><code><?= e($m['mkey']) ?></code><?= $m['width'] ? ' · ' . (int) $m['width'] . '×' . (int) $m['height'] : '' ?><?= $m['usage_note'] ? ' · ' . e($m['usage_note']) : '' ?></p>
        <form method="post" action="<?= e(admin_path('gorseller/' . $m['id'] . '/yukle')) ?>" enctype="multipart/form-data" data-media-upload>
          <?= csrf_field() ?>
          <label class="btn btn-primary btn-sm file-btn"><?= icon('upload') ?> Yeni görsel yükle
            <input type="file" name="file" accept=".svg,.png,.jpg,.jpeg,.webp,.gif,.ico,image/*" required>
          </label>
          <noscript><button class="btn btn-sm" type="submit">Yükle</button></noscript>
        </form>
        <?php if ($custom): ?>
        <form method="post" action="<?= e(admin_path('gorseller/' . $m['id'] . '/varsayilan')) ?>"><?= csrf_field() ?><button class="btn btn-ghost btn-sm" type="submit" data-confirm="Varsayılan görsele dönülsün mü? Yüklenen dosya silinir.">Varsayılana dön</button></form>
        <?php endif; ?>
        <form method="post" action="<?= e(admin_path('gorseller/' . $m['id'] . '/bilgi')) ?>" class="inline-form">
          <?= csrf_field() ?>
          <input type="text" name="alt_text" value="<?= e($m['alt_text']) ?>" placeholder="Alternatif metin (alt)" maxlength="250" aria-label="Alternatif metin">
          <button class="btn btn-ghost btn-sm" type="submit">Kaydet</button>
        </form>
      </div>
    </article>
  <?php endforeach; ?>
  </div>
</section>
<?php endforeach; ?>
</div>
<?= L::betikler() ?>
