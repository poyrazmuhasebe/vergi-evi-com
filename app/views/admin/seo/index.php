<?php /** @var App\Core\View $this */ use App\Core\AdminListe as L; $this->layout('layouts/admin', ['title' => 'SEO', 'active' => 'seo']); ?>
<div class="page-head"><h1>SEO yönetimi</h1>
  <div class="row-gap">
    <a class="btn btn-ghost" href="<?= e(admin_path('seo/robots')) ?>">robots.txt</a>
    <a class="btn btn-ghost" href="<?= e(path('/sitemap.xml')) ?>" target="_blank" rel="noopener">sitemap.xml</a>
  </div>
</div>
<p class="muted">Boş bırakılan alanlarda sistemin otomatik ürettiği değerler kullanılır. Google doğrulama kodu ve analitik ayarları <a href="<?= e(admin_path('ayarlar')) ?>#analitik">Site Ayarları</a> sayfasındadır.</p>
<form method="get" class="liste-suzgec" role="search" aria-label="SEO hedeflerini süz" data-liste>
  <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Sayfa adı, adres ya da başlık" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Sayfa türü</span><select name="tur"><option value="">Tümü</option>
    <?php foreach (App\Controllers\Admin\SeoController::SEO_TURLERI as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['tur'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Başlık / açıklama</span><select name="eksik"><option value="">Tümü</option>
    <option value="title"<?= $f['eksik'] === 'title' ? ' selected' : '' ?>>Başlığı (title) eksik</option>
    <option value="description"<?= $f['eksik'] === 'description' ? ' selected' : '' ?>>Açıklaması eksik</option>
    <option value="herhangi"<?= $f['eksik'] === 'herhangi' ? ' selected' : '' ?>>Başlık ya da açıklama eksik</option>
    <option value="ozel"<?= $f['eksik'] === 'ozel' ? ' selected' : '' ?>>Özel değer girilmiş</option></select></label>
  <label class="fld"><span>Robots</span><select name="robots"><option value="">Tümü</option>
    <option value="noindex"<?= $f['robots'] === 'noindex' ? ' selected' : '' ?>>Yalnız noindex</option></select></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<div data-liste-sonuc>
<?= L::ozet('seo', $f, $liste['toplam'], $liste['hepsi'], $liste['sayfa'], $liste['toplamSayfa'], 'sayfa') ?>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Sayfa</th><th>Title</th><th>Description</th><th>Robots</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($targets as $t): $m = $meta[$t['key']] ?? null; ?>
    <tr>
      <td><strong><?= L::vurgu((string) $t['label'], $f['q']) ?></strong><br><small class="muted"><?= e($t['path']) ?></small></td>
      <td><?= $m && $m['title'] !== '' ? e($m['title']) : '<span class="muted">otomatik</span>' ?></td>
      <td><?= $m && $m['description'] !== '' ? '<span class="badge badge-ok">' . mb_strlen($m['description']) . ' karakter</span>' : '<span class="muted">otomatik</span>' ?></td>
      <td><?= e($m['robots'] ?? '') ?: '<span class="muted">index</span>' ?></td>
      <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('seo/duzenle')) ?>?key=<?= e(rawurlencode($t['key'])) ?>">Düzenle</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$targets): ?><?= L::bos('seo', $f, 5) ?><?php endif; ?>
  </tbody>
</table></div>
<?= L::sayfaNav('seo', $f, $liste['sayfa'], $liste['toplamSayfa'], 'SEO listesi sayfaları') ?>
</div>
<?= L::betikler() ?>
