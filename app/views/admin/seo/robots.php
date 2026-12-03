<?php /** @var App\Core\View $this */ $this->layout('layouts/admin', ['title' => 'robots.txt', 'active' => 'seo']); ?>
<div class="page-head"><h1>robots.txt ve indeksleme</h1><a class="btn btn-ghost" href="<?= e(path('/robots.txt')) ?>" target="_blank" rel="noopener">Canlı dosyayı gör</a></div>
<form method="post" class="card form-narrow">
  <?= csrf_field() ?>
  <label class="check"><input type="checkbox" name="site_indexing" value="1" <?= $indexing === '1' ? 'checked' : '' ?>> Arama motorları siteyi indeksleyebilir</label>
  <p class="muted">Kapatılırsa robots.txt tüm siteyi engeller (yayın öncesi test için).</p>
  <label class="fld"><span>Özel robots.txt içeriği</span><textarea name="robots_txt" rows="10" class="code" placeholder="Boş bırakılırsa varsayılan kurallar kullanılır."><?= e($robots) ?></textarea><small>Sitemap satırı otomatik eklenir.</small></label>
  <button class="btn btn-primary" type="submit">Kaydet</button>
</form>
