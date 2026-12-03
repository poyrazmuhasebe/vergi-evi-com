<?php
/** @var App\Core\View $this */
use App\Controllers\Admin\ToolsController as TC;
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Araçlar', 'active' => 'araclar']);
$suzgecli = L::etkin($f) || $liste['toplamSayfa'] > 1;
$geri = http_build_query(array_filter($f, static fn ($v) => $v !== '' && $v !== 1), '', '&', PHP_QUERY_RFC3986);
?>
<div class="page-head">
  <h1>Araçlar</h1>
  <a class="btn btn-primary" href="<?= e(admin_path('araclar/yeni')) ?>"><?= icon('plus') ?> Yeni araç</a>
</div>
<p class="muted">Satırları sürükleyerek sıralayabilirsiniz (süzgeç kapalıyken). "Modül", aracın kodunun bulunduğu <code>app/tools/&lt;modül&gt;</code> klasörüdür; modülü olmayan araçlar yayında "hazırlanıyor" sayfası gösterir.</p>
<form method="get" class="liste-suzgec" role="search" aria-label="Araçları süz" data-liste>
  <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Ad, adres (slug) ya da modül" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Kategori</span><select name="kategori"><option value="">Tümü</option>
    <?php foreach ($categories as $c): ?><option value="<?= (int) $c['id'] ?>"<?= $f['kategori'] === (string) $c['id'] ? ' selected' : '' ?>><?= e($c['name']) ?></option><?php endforeach; ?>
    <option value="yok"<?= $f['kategori'] === 'yok' ? ' selected' : '' ?>>Kategorisiz</option></select></label>
  <label class="fld"><span>Durum</span><select name="durum"><option value="">Tümü</option>
    <?php foreach (TC::DURUMLAR as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['durum'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Yayın</span><select name="yayin"><option value="">Tümü</option>
    <option value="aktif"<?= $f['yayin'] === 'aktif' ? ' selected' : '' ?>>Yayında (aktif)</option>
    <option value="pasif"<?= $f['yayin'] === 'pasif' ? ' selected' : '' ?>>Yayında değil (pasif)</option></select></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<div data-liste-sonuc>
<?= L::ozet('araclar', $f, $liste['toplam'], $liste['hepsi'], $liste['sayfa'], $liste['toplamSayfa'], 'araç') ?>
<div class="table-wrap"><table class="tbl"<?= $suzgecli ? '' : ' data-sortable="' . e(admin_path('araclar/sirala')) . '"' ?>>
  <thead><tr><?php if (!$suzgecli): ?><th class="w-drag"></th><?php endif; ?><th>Araç</th><th>Kategori</th><th>Modül</th><th>Durum</th><th>Yayında</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($tools as $t): $hasModule = $t['module'] !== '' && in_array($t['module'], $modules, true); ?>
    <tr data-id="<?= (int) $t['id'] ?>">
      <?php if (!$suzgecli): ?><td class="drag" title="Sürükle"><?= icon('grip') ?></td><?php endif; ?>
      <td><a href="<?= e(admin_path('araclar/' . $t['id'])) ?>"><strong><?= L::vurgu((string) $t['name'], $f['q']) ?></strong></a><br><small class="muted">/<?= e($t['slug']) ?></small></td>
      <td><?= e($t['category_name'] ?? '—') ?></td>
      <td><?= $hasModule ? '<span class="badge badge-ok">' . e($t['module']) . '</span>' : '<span class="badge">yok</span>' ?></td>
      <td><span class="badge badge-<?= e($t['status']) ?>"><?= e(TC::DURUMLAR[$t['status']] ?? $t['status']) ?></span></td>
      <td>
        <form method="post" action="<?= e(admin_path('araclar/' . $t['id'] . '/durum')) ?>" data-ajax-toggle>
          <?= csrf_field() ?><?php if ($geri !== ''): ?><input type="hidden" name="geri" value="<?= e($geri) ?>"><?php endif; ?>
          <button type="submit" class="switch <?= (int) $t['is_active'] ? 'is-on' : '' ?>" aria-pressed="<?= (int) $t['is_active'] ? 'true' : 'false' ?>" aria-label="Yayın durumunu değiştir: <?= e($t['name']) ?>"><span></span></button>
        </form>
      </td>
      <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('araclar/' . $t['id'])) ?>">Düzenle</a>
        <a class="btn btn-ghost btn-sm" href="<?= e(admin_path('seo/duzenle')) ?>?key=<?= e(rawurlencode('tool:' . $t['slug'])) ?>">SEO</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$tools): ?><?= L::bos('araclar', $f, 6) ?><?php endif; ?>
  </tbody>
</table></div>
<?= L::sayfaNav('araclar', $f, $liste['sayfa'], $liste['toplamSayfa'], 'Araç sayfaları') ?>
</div>
<?= L::betikler() ?>
