<?php
/** @var App\Core\View $this */
use App\Core\KurumRehberi as KR;

$k = $k ?? [];
$isNew = empty($k['id']);
$this->layout('layouts/admin', ['title' => $isNew ? 'Yeni kurum' : (string) $k['ad'], 'active' => 'kurum-numaralari']);
$v = static fn (string $f, string $d = '') => (string) ($k[$f] ?? $d);
$rows = $nums;
for ($i = 1; $i <= 3; $i++) {
    $rows[] = ['id' => 'yeni' . $i, 'birim' => '', 'telefon' => '', 'dahili' => '', 'aciklama' => '', 'kaynak_turu' => 'derleme', 'gizli' => 0, 'sort_order' => (count($nums) + $i) * 10];
}
?>
<div class="page-head"><h1><?= $isNew ? 'Yeni kurum' : e($k['ad']) ?></h1>
  <div class="row-gap"><?php if (!$isNew): ?><a class="btn btn-ghost" href="<?= e(path('/kurum-numaralari')) ?>#kurum-<?= (int) $k['id'] ?>" target="_blank" rel="noopener">Sitede gör</a><?php endif; ?>
  <a class="btn btn-ghost" href="<?= e(admin_path('kurum-numaralari')) ?>">Listeye dön</a></div>
</div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="fld-row">
    <label class="fld"><span>Kurum adı</span><input type="text" name="ad" required maxlength="200" value="<?= e($v('ad')) ?>"></label>
    <label class="fld"><span>Tür</span><select name="tur"><?php foreach (KR::TURLER as $tk => $tl): ?><option value="<?= e($tk) ?>"<?= $v('tur', 'diger') === $tk ? ' selected' : '' ?>><?= e($tl) ?></option><?php endforeach; ?></select></label>
  </div>
  <div class="fld-row">
    <label class="fld"><span>İl</span><input type="text" name="il" maxlength="60" value="<?= e($v('il', 'İstanbul')) ?>"></label>
    <label class="fld"><span>İlçe</span><input type="text" name="ilce" maxlength="60" value="<?= e($v('ilce')) ?>"></label>
    <label class="fld"><span>Kurum kodu (ör. vergi dairesi kodu)</span><input type="text" name="kod" maxlength="20" value="<?= e($v('kod')) ?>"></label>
  </div>
  <label class="fld"><span>Adres</span><input type="text" name="adres" maxlength="300" value="<?= e($v('adres')) ?>"></label>
  <div class="fld-row">
    <label class="fld"><span>E-posta</span><input type="email" name="eposta" maxlength="190" value="<?= e($v('eposta')) ?>"></label>
    <label class="fld"><span>Web</span><input type="url" name="web" maxlength="250" value="<?= e($v('web')) ?>"></label>
  </div>
  <label class="fld"><span>Kısa not (ör. "Tasfiye hâlinde", "Bağcılar SGK")</span><input type="text" name="aciklama" maxlength="300" value="<?= e($v('aciklama')) ?>"></label>
  <div class="fld-row">
    <label class="fld"><span>Kaynak türü</span><select name="kaynak_turu"><?php foreach (App\Controllers\Admin\KurumlarController::KAYNAK_TURLERI as $kk => $kl): ?><option value="<?= e($kk) ?>"<?= $v('kaynak_turu', 'derleme') === $kk ? ' selected' : '' ?>><?= e($kl) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span>Kaynak (belge adı / adres)</span><input type="text" name="kaynak" maxlength="300" value="<?= e($v('kaynak')) ?>"></label>
  </div>
  <div class="fld-row">
    <label class="fld"><span>Sıra</span><input type="number" name="sort_order" value="<?= e($v('sort_order', '0')) ?>"></label>
    <div class="fld"><input type="hidden" name="is_active" value="0"><label class="check"><input type="checkbox" name="is_active" value="1"<?= (int) $v('is_active', '1') ? ' checked' : '' ?>> Sitede yayında</label></div>
  </div>

  <h2>Numaralar</h2>
  <p class="muted"><small>Telefon: "0212 453 82 00"; birden fazla numarayı virgülle ayırın. Dahili: "11" ya da "12412, 12413". Telefonu ve dahilisi boş satır kaydedilmez.
  <strong>Gizli</strong> işaretli numara sitede gösterilmez (kişisel olabilecek numaralar için).</small></p>
  <div class="table-wrap"><table class="tbl kurum-admin-tbl">
    <thead><tr><th>Birim / servis</th><th>Telefon</th><th>Dahili</th><th>Not</th><th>Kaynak</th><th>Gizli</th><th>Sıra</th><th>Sil</th></tr></thead>
    <tbody>
    <?php foreach ($rows as $n): $p = 'n[' . $n['id'] . ']'; ?>
      <tr>
        <td><input type="text" name="<?= e($p) ?>[birim]" maxlength="160" value="<?= e((string) $n['birim']) ?>" aria-label="Birim"></td>
        <td><input type="text" name="<?= e($p) ?>[telefon]" maxlength="120" value="<?= e((string) $n['telefon']) ?>" inputmode="tel" aria-label="Telefon"></td>
        <td><input type="text" name="<?= e($p) ?>[dahili]" maxlength="80" value="<?= e((string) $n['dahili']) ?>" aria-label="Dahili"></td>
        <td><input type="text" name="<?= e($p) ?>[aciklama]" maxlength="300" value="<?= e((string) $n['aciklama']) ?>" aria-label="Not"></td>
        <td><select name="<?= e($p) ?>[kaynak_turu]" aria-label="Kaynak türü"><?php foreach (['resmi' => 'Resmî', 'derleme' => 'Derleme', 'ziyaretci' => 'Ziyaretçi'] as $kk => $kl): ?><option value="<?= e($kk) ?>"<?= ($n['kaynak_turu'] ?: 'derleme') === $kk ? ' selected' : '' ?>><?= e($kl) ?></option><?php endforeach; ?></select></td>
        <td><input type="hidden" name="<?= e($p) ?>[gizli]" value="0"><input type="checkbox" name="<?= e($p) ?>[gizli]" value="1"<?= (int) $n['gizli'] ? ' checked' : '' ?> aria-label="Gizli"></td>
        <td><input type="number" name="<?= e($p) ?>[sort_order]" value="<?= (int) $n['sort_order'] ?>" style="width:5em" aria-label="Sıra"></td>
        <td><?php if (is_numeric($n['id'])): ?><input type="checkbox" name="<?= e($p) ?>[sil]" value="1" aria-label="Sil"><?php endif; ?></td>
      </tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <div class="row-gap">
    <button class="btn btn-primary" type="submit">Kaydet</button>
    <?php if (!$isNew): ?><button class="btn btn-danger" type="submit" name="_action" value="delete" data-confirm="Kurum ve tüm numaraları kalıcı olarak silinsin mi?">Kurumu sil</button><?php endif; ?>
  </div>
</form>
