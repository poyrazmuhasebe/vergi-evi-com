<?php /** @var App\Core\View $this */ use App\Core\AdminListe as L; use App\Controllers\Admin\KurumlarController as KC; $this->layout('layouts/admin', ['title' => 'Kurum Numaraları', 'active' => 'kurum-numaralari']); ?>
<div class="page-head"><h1>Kurum numaraları</h1>
  <div class="row-gap">
    <a class="btn btn-ghost" href="<?= e(admin_path('kurum-talepleri')) ?>">Numara talepleri</a>
    <a class="btn btn-ghost" href="<?= e(admin_path('kurum-numaralari/gib-kontrol')) ?>">GİB kontrolü</a>
    <a class="btn btn-ghost" href="<?= e(path('/kurum-numaralari')) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Sayfayı gör</a>
    <a class="btn btn-primary" href="<?= e(admin_path('kurum-numaralari/yeni')) ?>"><?= icon('plus') ?> Yeni kurum</a>
  </div>
</div>
<p class="muted">Sitedeki <a href="<?= e(path('/kurum-numaralari')) ?>">Kurum Numaraları</a> sayfasının kayıtları. "Doğrulanmamış" numaralar sitede uyarı etiketiyle,
<strong>gizli</strong> numaralar (ör. kişisel olabilecek cep numaraları) yalnız bu panelde görünür. Personel adı ve kişisel numara yayımlamayın.</p>
<form method="get" class="liste-suzgec" role="search" aria-label="Kurumları süz" data-liste>
  <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($q) ?>" placeholder="Kurum, il ya da ilçe" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Tür</span><select name="tur"><option value="">Tümü</option>
    <?php foreach (App\Core\KurumRehberi::TURLER as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['tur'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Kaynak</span><select name="kaynak"><option value="">Tümü</option>
    <?php foreach (KC::KAYNAK_TURLERI as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['kaynak'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Durum</span><select name="durum"><option value="">Tümü</option>
    <option value="aktif"<?= $f['durum'] === 'aktif' ? ' selected' : '' ?>>Yayında</option>
    <option value="pasif"<?= $f['durum'] === 'pasif' ? ' selected' : '' ?>>Pasif</option></select></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<div data-liste-sonuc>
<?= L::ozet('kurum-numaralari', $f, $liste['toplam'], $liste['hepsi'], $liste['sayfa'], $liste['toplamSayfa'], 'kurum') ?>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Kurum</th><th>Tür</th><th>İlçe</th><th>Numara</th><th>Kaynak</th><th>Durum</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><a href="<?= e(admin_path('kurum-numaralari/' . $r['id'])) ?>"><strong><?= L::vurgu((string) $r['ad'], $f['q']) ?></strong></a></td>
      <td><?= e(App\Core\KurumRehberi::TURLER[$r['tur']] ?? $r['tur']) ?></td>
      <td><?= e($r['ilce']) ?></td>
      <td><?= (int) $r['adet'] ?><?php if ((int) $r['gizli_adet']): ?> <span class="badge">gizli <?= (int) $r['gizli_adet'] ?></span><?php endif; ?><?php if ((int) $r['derleme_adet']): ?> <span class="badge badge-warn">doğrulanmamış <?= (int) $r['derleme_adet'] ?></span><?php endif; ?></td>
      <td><?= $r['kaynak_turu'] === 'resmi' ? '<span class="badge badge-ok">Resmî</span>' : ($r['kaynak_turu'] === 'ziyaretci' ? '<span class="badge badge-info">Ziyaretçi</span>' : '<span class="badge badge-warn">Derleme</span>') ?></td>
      <td><?= (int) $r['is_active'] ? '<span class="badge badge-ok">Yayında</span>' : '<span class="badge">Pasif</span>' ?></td>
      <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('kurum-numaralari/' . $r['id'])) ?>">Düzenle</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><?= L::bos('kurum-numaralari', $f, 7) ?><?php endif; ?>
  </tbody>
</table></div>
<?= L::sayfaNav('kurum-numaralari', $f, $liste['sayfa'], $liste['toplamSayfa'], 'Kurum sayfaları') ?>
</div>
<?= L::betikler() ?>
