<?php
/** @var App\Core\View $this */
use App\Core\KurumRehberi as KR;
use App\Core\KurumTalep as KT;

$v = static fn (string $f): string => (string) ($t[$f] ?? '');
$bekliyor = $v('durum') === 'bekliyor';
$this->layout('layouts/admin', ['title' => 'Talep #' . (int) $t['id'], 'active' => 'kurum-talepleri']);
$durumRozet = ['bekliyor' => 'badge-warn', 'onaylandi' => 'badge-ok', 'reddedildi' => ''];
$kurumAd = '';
foreach ($kurumlar as $k) {
    if ((string) $k['id'] === $v('kurum_id')) {
        $kurumAd = (string) $k['ad'];
    }
}
$inv = static fn (string $n): string => isset($hata[$n]) ? ' aria-invalid="true"' : '';
?>
<div class="page-head"><h1>Talep #<?= (int) $t['id'] ?> · <?= e(KT::TURLER[$v('tur')] ?? $v('tur')) ?></h1>
  <div class="row-gap"><a class="btn btn-ghost" href="<?= e(admin_path('kurum-talepleri')) ?>">Listeye dön</a>
  <?php if ($v('durum') === 'onaylandi' && $v('kurum_id') !== ''): ?><a class="btn btn-ghost" href="<?= e(admin_path('kurum-numaralari/' . (int) $v('kurum_id'))) ?>">Kurumu düzenle</a><?php endif; ?></div>
</div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>

<section class="card">
  <p><span class="badge <?= e($durumRozet[$v('durum')] ?? '') ?>"><?= e(KT::DURUMLAR[$v('durum')] ?? $v('durum')) ?></span>
    · Gönderim: <?= e(date('d.m.Y H:i', strtotime($v('created_at')))) ?>
    <?php if ($v('islem_tarihi') !== ''): ?> · İşlem: <?= e(date('d.m.Y H:i', strtotime($v('islem_tarihi')))) ?> (<?= e($v('islem_yapan')) ?>)<?php endif; ?></p>
  <p class="muted">E-posta: <?= $v('eposta') !== '' ? '<a href="mailto:' . e($v('eposta')) . '">' . e($v('eposta')) . '</a> (yalnız talebe dönüş için)' : 'verilmedi' ?>
    · IP özeti: <code><?= e(substr($v('ip_hash'), 0, 12)) ?>…</code> (açık IP saklanmaz)</p>
  <?php if ($v('kaynak') !== ''): ?><p class="muted">Ziyaretçinin belirttiği kaynak: <?= e($v('kaynak')) ?></p><?php endif; ?>
  <?php if (KT::gsmMi($v('telefon'))): ?><div class="alert alert-warning">Önerilen numara bir cep telefonu (05xx). Kişisel olabilir; onaydan sonra gerekiyorsa Kurum Numaraları ekranında "gizli" işaretleyin.</div><?php endif; ?>
</section>

<?php if ($v('tur') !== 'yeni_numara'): ?>
<section class="card">
  <h2>Mevcut numara ve öneri</h2>
  <?php if ($mevcut): ?>
  <p class="muted"><?= e($mevcut['kurum_ad']) ?> · numara #<?= (int) $mevcut['id'] ?> · kaynak: <?= e($mevcut['kaynak_turu']) ?><?= (int) $mevcut['gizli'] ? ' · gizli' : '' ?></p>
  <div class="table-wrap"><table class="tbl">
    <thead><tr><th>Alan</th><th>Şimdiki değer</th><th>Önerilen</th><th>Onayda</th></tr></thead>
    <tbody>
    <?php foreach (['birim' => 'Birim', 'telefon' => 'Telefon', 'dahili' => 'Dahili'] as $f => $l):
        $simdi = (string) $mevcut[$f];
        $oneri = $v($f);
        if ($v('tur') === 'dahili') {
            $sonra = $f === 'dahili' ? KT::dahiliBirlestir($simdi, $oneri) : ($f === 'birim' && trim($simdi) === '' && $oneri !== '' ? $oneri : $simdi);
        } else {
            $sonra = $oneri !== '' ? $oneri : $simdi;
        } ?>
      <tr><th scope="row"><?= e($l) ?></th><td><?= e($simdi !== '' ? $simdi : '—') ?></td><td><?= e($oneri !== '' ? $oneri : '—') ?></td>
        <td><?= $sonra !== $simdi ? '<strong>' . e($sonra) . '</strong>' : '<span class="muted">değişmez</span>' ?></td></tr>
    <?php endforeach; ?>
    </tbody>
  </table></div>
  <?php else: ?>
  <p class="muted">Ziyaretçi hedef numarayı seçmemiş. Aşağıda kurumu ve numarayı seçip <strong>Kaydet</strong>'e basın; karşılaştırma burada görünür. Açıklama: "<?= e($v('aciklama')) ?>"</p>
  <?php endif; ?>
</section>
<?php endif; ?>

<form method="post" class="card">
  <?= csrf_field() ?>
  <h2><?= $bekliyor ? 'İncele ve düzenle' : 'Talep bilgileri' ?></h2>
  <?php if ($bekliyor): ?><p class="muted"><small>Onaydan önce alanları düzeltebilirsiniz. Kurum değiştirdiyseniz numara listesinin yenilenmesi için önce <strong>Kaydet</strong>'e basın.
  Yeni numarada açıklama sitede numaranın notu olarak yayımlanır; düzeltmede yalnız dolu alanlar (birim, telefon, dahili) güncellenir; dahilide yeni dahililer mevcutlarla birleştirilir.</small></p><?php endif; ?>
  <fieldset<?= $bekliyor ? '' : ' disabled' ?>>
  <div class="fld-row">
    <label class="fld"><span>Tür</span><select name="tur"<?= $inv('tur') ?>><?php foreach (KT::TURLER as $k => $l): ?><option value="<?= e($k) ?>"<?= $v('tur') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span>Kurum</span><select name="kurum_id"<?= $inv('kurum_id') ?>>
      <option value=""<?= $v('kurum_id') === '' ? ' selected' : '' ?>>Yeni kurum (listede yok)</option>
      <?php foreach ($kurumlar as $k): ?><option value="<?= (int) $k['id'] ?>"<?= $v('kurum_id') === (string) $k['id'] ? ' selected' : '' ?>><?= e($k['ad'] . ($k['ilce'] !== '' ? ' (' . $k['ilce'] . ')' : '')) ?></option><?php endforeach; ?>
    </select></label>
    <label class="fld"><span>Hedef numara (dahili / düzeltme)</span><select name="numara_id"<?= $inv('numara_id') ?>>
      <option value="">—</option>
      <?php foreach ($numaralar as $n): ?><option value="<?= (int) $n['id'] ?>"<?= $v('numara_id') === (string) $n['id'] ? ' selected' : '' ?>><?= e('#' . $n['id'] . ' ' . App\Controllers\KurumController::numaraEtiketi($n) . ((int) $n['gizli'] ? ' (gizli)' : '')) ?></option><?php endforeach; ?>
    </select></label>
  </div>
  <?php if ($v('kurum_id') === ''): ?>
  <fieldset class="kt-yeni-kurum"><legend>Yeni kurum (onayda oluşturulur)</legend>
    <div class="fld-row">
      <label class="fld"><span>Kurum adı</span><input type="text" name="kurum_adi" maxlength="200" value="<?= e($v('kurum_adi')) ?>"<?= $inv('kurum_adi') ?>></label>
      <label class="fld"><span>Kurum türü</span><select name="kurum_turu"><?php foreach (KR::TURLER as $k => $l): ?><option value="<?= e($k) ?>"<?= ($v('kurum_turu') ?: 'diger') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>İl</span><input type="text" name="il" maxlength="60" value="<?= e($v('il')) ?>"<?= $inv('il') ?>></label>
      <label class="fld"><span>İlçe</span><input type="text" name="ilce" maxlength="60" value="<?= e($v('ilce')) ?>"<?= $inv('ilce') ?>></label>
    </div>
  </fieldset>
  <?php else: ?>
    <p class="muted">Kurum: <strong><?= e($kurumAd) ?></strong><?php if ($v('kurum_adi') !== ''): ?> · ziyaretçinin yazdığı ad: <?= e($v('kurum_adi')) ?><?php endif; ?></p>
  <?php endif; ?>
  <label class="fld"><span>Birim / bölüm</span><input type="text" name="birim" maxlength="160" value="<?= e($v('birim')) ?>"<?= $inv('birim') ?>></label>
  <div class="fld-row">
    <label class="fld"><span>Telefon</span><input type="text" name="telefon" maxlength="40" inputmode="tel" value="<?= e($v('telefon')) ?>"<?= $inv('telefon') ?>></label>
    <label class="fld"><span>Dahili</span><input type="text" name="dahili" maxlength="80" inputmode="numeric" value="<?= e($v('dahili')) ?>"<?= $inv('dahili') ?>></label>
  </div>
  <label class="fld"><span>Açıklama (ziyaretçi)</span><textarea name="aciklama" rows="3" maxlength="300"<?= $inv('aciklama') ?>><?= e($v('aciklama')) ?></textarea></label>
  <label class="fld"><span>Kaynak</span><input type="text" name="kaynak" maxlength="300" value="<?= e($v('kaynak')) ?>"<?= $inv('kaynak') ?>></label>
  <input type="hidden" name="eposta" value="<?= e($v('eposta')) ?>">
  </fieldset>
  <label class="fld"><span>Yönetici notu <span class="muted">(yalnız yönetimde görünür; retlerde gerekçe)</span></span><textarea name="yonetici_notu" rows="2" maxlength="500"><?= e($v('yonetici_notu')) ?></textarea></label>
  <div class="row-gap">
  <?php if ($bekliyor): ?>
    <button class="btn btn-primary" type="submit" name="_action" value="onayla" data-confirm="Talep onaylansın ve rehbere işlensin mi?">Onayla ve yayımla</button>
    <button class="btn btn-ghost" type="submit" name="_action" value="kaydet">Kaydet</button>
    <button class="btn btn-ghost" type="submit" name="_action" value="reddet" data-confirm="Talep reddedilsin mi? (Kayıt silinmez; durum Reddedildi olur.)">Reddet</button>
  <?php else: ?>
    <button class="btn btn-ghost" type="submit" name="_action" value="not">Notu kaydet</button>
  <?php endif; ?>
  </div>
</form>
