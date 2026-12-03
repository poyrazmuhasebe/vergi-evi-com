<?php
/** @var App\Core\View $this */
use App\Core\AdminListe as L;

$this->layout('layouts/admin', ['title' => 'Sayfalar', 'active' => 'sayfalar']);
?>
<div class="page-head"><h1>Sayfalar</h1><div class="row-gap"><a class="btn btn-ghost" href="<?= e(admin_path('sayfa-kategorileri')) ?>">Sayfa kategorileri</a><a class="btn btn-primary" href="<?= e(admin_path('sayfalar/yeni')) ?>"><?= icon('plus') ?> Yeni sayfa</a></div></div>
<form method="get" class="liste-suzgec" role="search" aria-label="Sayfaları süz" data-liste>
  <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Başlık ya da adres" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Bölüm</span><select name="bolum"><option value="">Tümü</option>
    <option value="genel"<?= $f['bolum'] === 'genel' ? ' selected' : '' ?>>Genel sayfalar (bölümsüz)</option>
    <?php foreach ($sections as $k => $sec): ?><option value="<?= e($k) ?>"<?= $f['bolum'] === $k ? ' selected' : '' ?>><?= e($sec[0]) ?> (/<?= e($k) ?>)</option><?php endforeach; ?></select></label>
  <?php if ($categories): ?><label class="fld"><span>Kategori</span><select name="kategori"><option value="">Tümü</option>
    <?php foreach ($categories as $cid => $c): ?><option value="<?= (int) $cid ?>"<?= $f['kategori'] === (string) $cid ? ' selected' : '' ?>><?= e($c['name']) ?> (/<?= e($c['section']) ?>)</option><?php endforeach; ?></select></label><?php endif; ?>
  <label class="fld"><span>Durum</span><select name="durum"><option value="">Tümü</option>
    <option value="yayinda"<?= $f['durum'] === 'yayinda' ? ' selected' : '' ?>>Yayında</option>
    <option value="taslak"<?= $f['durum'] === 'taslak' ? ' selected' : '' ?>>Taslak</option></select></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<div data-liste-sonuc>
<?= L::ozet('sayfalar', $f, $liste['toplam'], $liste['hepsi'], $liste['sayfa'], $liste['toplamSayfa'], 'sayfa') ?>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Başlık</th><th>Adres</th><th>Bölüm</th><th>Alt menüde</th><th>Durum</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($pages as $p): $adres = '/' . ($p['section'] !== '' ? $p['section'] . '/' : '') . $p['slug']; ?>
    <tr>
      <td><strong><?= L::vurgu((string) $p['title'], $f['q']) ?></strong></td><td><?= e($adres) ?></td>
      <td><?= $p['section'] !== '' ? e($sections[$p['section']][0] ?? $p['section']) : '<span class="muted">—</span>' ?><?php if (isset($categories[(int) ($p['category_id'] ?? 0)])): ?><br><small class="muted"><?= e($categories[(int) $p['category_id']]['name']) ?></small><?php endif; ?></td>
      <td><?= (int) $p['show_in_footer'] ? 'Evet' : 'Hayır' ?></td>
      <td><?= (int) $p['is_active'] ? '<span class="badge badge-ok">Yayında</span>' : '<span class="badge">Taslak</span>' ?></td>
      <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('sayfalar/' . $p['id'])) ?>">Düzenle</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$pages): ?><?= L::bos('sayfalar', $f, 6) ?><?php endif; ?>
  </tbody>
</table></div>
<?= L::sayfaNav('sayfalar', $f, $liste['sayfa'], $liste['toplamSayfa'], 'Sayfa listesi sayfaları') ?>
</div>
<?= L::betikler() ?>
