<?php
/** @var App\Core\View $this */
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Kategoriler', 'active' => 'kategoriler']);
?>
<div class="page-head">
  <h1>Araç kategorileri</h1>
  <a class="btn btn-primary" href="<?= e(admin_path('kategoriler/yeni')) ?>"><?= icon('plus') ?> Yeni kategori</a>
</div>
<p class="muted">Kategoriler "Araçlar" açılır menüsünün başlıklarıdır. Adresleri: /kategori/slug</p>
<form method="get" class="liste-suzgec" role="search" aria-label="Kategorileri süz" data-liste>
  <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Ad, adres ya da açıklama" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Durum</span><select name="durum"><option value="">Tümü</option>
    <option value="aktif"<?= $f['durum'] === 'aktif' ? ' selected' : '' ?>>Aktif</option>
    <option value="pasif"<?= $f['durum'] === 'pasif' ? ' selected' : '' ?>>Pasif</option></select></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<div data-liste-sonuc>
<?= L::ozet('kategoriler', $f, $liste['toplam'], $liste['hepsi'], $liste['sayfa'], $liste['toplamSayfa'], 'kategori') ?>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Sıra</th><th>Kategori</th><th>Araç sayısı</th><th>Durum</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($categories as $c): ?>
    <tr>
      <td><?= (int) $c['sort_order'] ?></td>
      <td><strong><?= L::vurgu((string) $c['name'], $f['q']) ?></strong><br><small class="muted">/kategori/<?= e($c['slug']) ?></small></td>
      <td><a href="<?= e(L::url('araclar', ['kategori' => (string) $c['id']])) ?>"><?= (int) $c['tool_count'] ?></a></td>
      <td><?= (int) $c['is_active'] ? '<span class="badge badge-ok">Aktif</span>' : '<span class="badge">Pasif</span>' ?></td>
      <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('kategoriler/' . $c['id'])) ?>">Düzenle</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$categories): ?><?= L::bos('kategoriler', $f, 5) ?><?php endif; ?>
  </tbody>
</table></div>
<?= L::sayfaNav('kategoriler', $f, $liste['sayfa'], $liste['toplamSayfa'], 'Kategori sayfaları') ?>
</div>
<?= L::betikler() ?>
