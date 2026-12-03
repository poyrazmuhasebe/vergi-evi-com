<?php
/** @var App\Core\View $this */
$this->layout('layouts/admin', ['title' => 'SEO: ' . $target['label'], 'active' => 'seo']);
$m = $meta ?? [];
$v = static fn (string $k, string $d = '') => (string) ($m[$k] ?? $d);
?>
<div class="page-head"><h1>SEO: <?= e($target['label']) ?></h1><a class="btn btn-ghost" href="<?= e(admin_path('seo')) ?>">Listeye dön</a></div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="grid-form">
  <?= csrf_field() ?>
  <input type="hidden" name="key" value="<?= e($target['key']) ?>">
  <div class="card col-main">
    <label class="fld"><span>Title</span><input type="text" name="title" maxlength="200" value="<?= e($v('title')) ?>" data-count="60"><small>Önerilen: 50-60 karakter. Site adı otomatik eklenir.</small></label>
    <label class="fld"><span>Meta description</span><textarea name="description" rows="3" maxlength="320" data-count="160"><?= e($v('description')) ?></textarea><small>Önerilen: 140-160 karakter.</small></label>
    <label class="fld"><span>Canonical</span><input type="text" name="canonical" maxlength="300" value="<?= e($v('canonical')) ?>" placeholder="<?= e($target['path']) ?>"><small>Boşsa sayfanın kendi adresi kullanılır.</small></label>
    <label class="fld"><span>Ek Schema.org JSON-LD</span><textarea name="schema_json" rows="10" class="code" placeholder='{"@context":"https://schema.org","@type":"HowTo", ...}'><?= e($v('schema_json')) ?></textarea><small>BreadcrumbList, WebApplication ve FAQPage otomatik üretilir; buraya yalnızca ek şema yazın.</small></label>

    <div class="serp" aria-label="Google önizlemesi">
      <div class="serp-url"><?= e(url($target['path'])) ?></div>
      <div class="serp-title" data-serp-title><?= e($v('title') ?: $target['label']) ?></div>
      <div class="serp-desc" data-serp-desc><?= e($v('description')) ?></div>
    </div>
  </div>
  <aside class="card col-side">
    <label class="fld"><span>Robots</span>
      <select name="robots">
        <?php foreach (['' => 'Varsayılan (index,follow)', 'index,follow' => 'index,follow', 'noindex,follow' => 'noindex,follow', 'noindex,nofollow' => 'noindex,nofollow'] as $k => $l): ?>
          <option value="<?= e($k) ?>" <?= $v('robots') === $k ? 'selected' : '' ?>><?= e($l) ?></option>
        <?php endforeach; ?>
      </select></label>
    <label class="check"><input type="checkbox" name="in_sitemap" value="1" <?= (int) $v('in_sitemap', '1') ? 'checked' : '' ?>> sitemap.xml'e ekle</label>
    <label class="fld"><span>OG başlık</span><input type="text" name="og_title" maxlength="200" value="<?= e($v('og_title')) ?>"></label>
    <label class="fld"><span>OG açıklama</span><textarea name="og_description" rows="3" maxlength="320"><?= e($v('og_description')) ?></textarea></label>
    <label class="fld"><span>OG görseli</span>
      <select name="og_image_key"><option value="">Varsayılan paylaşım görseli</option>
        <?php foreach ($media as $md): ?><option value="<?= e($md['mkey']) ?>" <?= $v('og_image_key') === $md['mkey'] ? 'selected' : '' ?>><?= e($md['title']) ?></option><?php endforeach; ?>
      </select></label>
    <button class="btn btn-primary btn-block" type="submit">Kaydet</button>
  </aside>
</form>
