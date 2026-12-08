<?php /** @var App\Core\View $this */ use App\Core\Takvim as T; use App\Core\AdminListe as L; $this->layout('layouts/admin', ['title' => 'Beyanname takvimi', 'active' => 'beyanname-takvimi']);
$geri = http_build_query(array_filter($f, static fn ($v) => $v !== '' && $v !== 1), '', '&', PHP_QUERY_RFC3986); ?>
<div class="page-head"><h1>Beyanname takvimi</h1>
  <div class="row-gap">
    <a class="btn btn-ghost" href="<?= e(path('/beyanname-takvimi')) ?>" target="_blank" rel="noopener"><?= icon('external') ?> Sayfayı gör</a>
    <a class="btn btn-primary" href="<?= e(admin_path('beyanname-takvimi/yeni')) ?>"><?= icon('plus') ?> Yeni kayıt</a>
  </div>
</div>
<p class="muted">Sitedeki <a href="<?= e(path('/beyanname-takvimi')) ?>">Beyanname Takvimi</a> sayfasının ve .ics dosyalarının kayıtları. Tarihler kanuni sürelerle hesaplanmıştır;
GİB vergi takvimi ya da süre uzatımı duyurusu çıktığında ilgili kaydı güncelleyin ve kaynak alanına duyuruyu yazın.</p>
<?php
// Yıl devri uyarısı: yayındaki son kayıt 75 günden yakınsa gelecek dönem eksik kalır (ör. Aralık'ta izleyen yılın Ocak–Şubat son günleri)
$tkSon = ''; foreach (T::active() as $tkR) { $tkSon = max($tkSon, (string) $tkR['tarih']); }
$tkSinir = (new DateTimeImmutable('today'))->modify('+75 days')->format('Y-m-d');
if ($tkSon < $tkSinir): $tkYil = (int) substr($tkSon !== '' ? $tkSon : date('Y-m-d'), 0, 4) + 1; ?>
<div class="alert alert-warning" role="status"><strong>Takvim <?= e($tkSon !== '' ? T::tarihKisa(new DateTimeImmutable($tkSon)) : '—') ?> tarihinde bitiyor.</strong>
  <?= e((string) $tkYil) ?> kayıtlarını üretin: sunucuda <code>php app/cli/takvim-uret.php --yil=<?= e((string) $tkYil) ?></code> (önizleme) → GİB vergi takvimiyle
  karşılaştırın → <code>--yaz</code> ile içerik dosyası → migration (Takvim::importMissing). Ayrıntı: <code>docs/PARAMETRELER.md</code> (“Takvim dışı ama yıllık işler”).
  Acil durumda kayıtlar “Yeni kayıt” ile elle de eklenebilir.</div>
<?php endif; ?>
<form method="get" class="liste-suzgec" role="search" aria-label="Takvim kayıtlarını süz" data-liste>
  <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Başlık, açıklama ya da araç" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Tür</span><select name="tur"><option value="">Tüm türler</option><?php foreach (T::TURLER as $k => $l): ?><option value="<?= e($k) ?>"<?= $tur === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Başlangıç</span><input type="date" name="bas" value="<?= e($f['bas']) ?>"></label>
  <label class="fld"><span>Bitiş</span><input type="date" name="bit" value="<?= e($f['bit']) ?>"></label>
  <label class="fld"><span>Zaman</span><select name="zaman"><option value="">Tümü</option>
    <option value="gelecek"<?= $f['zaman'] === 'gelecek' ? ' selected' : '' ?>>Bugün ve sonrası</option>
    <option value="gecmis"<?= $f['zaman'] === 'gecmis' ? ' selected' : '' ?>>Geçmiş</option></select></label>
  <label class="fld"><span>Durum</span><select name="durum"><option value="">Tümü</option>
    <option value="aktif"<?= $f['durum'] === 'aktif' ? ' selected' : '' ?>>Yayında</option>
    <option value="pasif"<?= $f['durum'] === 'pasif' ? ' selected' : '' ?>>Pasif</option></select></label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<div data-liste-sonuc>
<?= L::ozet('beyanname-takvimi', $f, $liste['toplam'], $liste['hepsi'], $liste['sayfa'], $liste['toplamSayfa'], 'kayıt') ?>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>Tarih</th><th>Başlık</th><th>Tür</th><th>Araç</th><th>Durum</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): $d = new DateTimeImmutable((string) $r['tarih']); ?>
    <tr<?= (string) $r['tarih'] < $bugun ? ' class="muted"' : '' ?>>
      <td class="nowrap"><?= e($d->format('d.m.Y')) ?> <small><?= e(T::gunAdi($d)) ?></small></td>
      <td><a href="<?= e(admin_path('beyanname-takvimi/' . $r['id'])) ?>"><strong><?= L::vurgu((string) $r['baslik'], $f['q']) ?></strong></a>
        <?php if (str_contains((string) $r['aciklama'], 'teyit edilmelidir')): ?> <span class="badge badge-warn">teyit</span><?php endif; ?></td>
      <td><?= e(T::TURLER[$r['tur']] ?? $r['tur']) ?></td>
      <td><?= e($r['arac_slug']) ?></td>
      <td>
        <form method="post" action="<?= e(admin_path('beyanname-takvimi/' . $r['id'] . '/durum')) ?>">
          <?= csrf_field() ?><input type="hidden" name="tur" value="<?= e($tur) ?>"><?php if ($geri !== ''): ?><input type="hidden" name="geri" value="<?= e($geri) ?>"><?php endif; ?>
          <button class="btn btn-ghost btn-sm" type="submit" aria-label="<?= (int) $r['is_active'] ? 'Pasife al' : 'Yayına al' ?>: <?= e($r['baslik']) ?>"><?= (int) $r['is_active'] ? '<span class="badge badge-ok">Yayında</span>' : '<span class="badge">Pasif</span>' ?></button>
        </form>
      </td>
      <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('beyanname-takvimi/' . $r['id'])) ?>">Düzenle</a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><?= L::bos('beyanname-takvimi', $f, 6) ?><?php endif; ?>
  </tbody>
</table></div>
<?= L::sayfaNav('beyanname-takvimi', $f, $liste['sayfa'], $liste['toplamSayfa'], 'Takvim sayfaları') ?>
</div>
<?= L::betikler() ?>
