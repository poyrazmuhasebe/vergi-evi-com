<?php
/** @var App\Core\View $this */
use App\Tools\Earsiv\Constants as C;

$this->layout('tool:earsiv/_app');
$tz = new DateTimeZone('Europe/Istanbul');
$now = new DateTimeImmutable('now', $tz);
$consts = [
    'birimler' => C::BIRIMLER,
    'tevkifat' => C::TEVKIFAT_KODLARI,
    'tevkifatliTipler' => C::TEVKIFATLI_TIPLER,
    'iadeTipleri' => C::IADE_TIPLERI,
    'kdv' => C::KDV_ORANLARI,
];
$this->start('app');
?>
<form class="ea-form" data-invoice-form data-edit="<?= e($ettn ?? '') ?>" novalidate>
  <input type="hidden" name="faturaUuid" value="">
  <input type="hidden" name="belgeNumarasi" value="">
  <div class="alert alert-info" data-edit-note hidden>Taslak düzenleniyor: <strong data-edit-no></strong></div>

  <fieldset class="card">
    <legend class="card-legend">Fatura bilgileri</legend>
    <div class="fld-row">
      <label class="fld"><span>Fatura tarihi</span><input type="date" name="tarih" required value="<?= e($now->format('Y-m-d')) ?>" max="<?= e($now->format('Y-m-d')) ?>"></label>
      <label class="fld"><span>Saat</span><input type="time" name="saat" step="1" value="<?= e($now->format('H:i:s')) ?>"></label>
      <label class="fld"><span>Fatura tipi</span><select name="faturaTipi"><?php foreach (C::FATURA_TIPLERI as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Para birimi</span><select name="paraBirimi"><?php foreach (C::PARA_BIRIMLERI as $k => $v): ?><option value="<?= e($k) ?>"<?= $k === 'TRY' ? ' selected' : '' ?>><?= e($k . ' — ' . $v) ?></option><?php endforeach; ?></select></label>
      <label class="fld" data-kur hidden><span>Döviz kuru (TL)</span><input type="text" name="dovizKuru" inputmode="decimal" autocomplete="off" placeholder="Örn. 41,2550"></label>
    </div>
    <div class="fld-row" data-iade hidden>
      <label class="fld"><span>İade edilen fatura no</span><input type="text" name="iadeFaturaNo" maxlength="32"></label>
      <label class="fld"><span>İade edilen fatura tarihi</span><input type="date" name="iadeFaturaTarihi"></label>
    </div>
  </fieldset>

  <fieldset class="card">
    <legend class="card-legend">Alıcı</legend>
    <div class="fld-row">
      <label class="fld"><span>VKN / TCKN</span><input type="text" name="vknTckn" inputmode="numeric" maxlength="11" autocomplete="off" required aria-describedby="vkn-help"><small id="vkn-help" data-vkn-status>10 haneli VKN ya da 11 haneli TCKN girin; bilgiler GİB'den gelir.</small></label>
      <div class="fld"><span>&nbsp;</span><button class="btn btn-ghost" type="button" data-pick-buyer><?= icon('book') ?> Kayıtlı alıcılardan seç</button></div>
    </div>
    <div class="fld-row">
      <label class="fld" data-unvan-wrap><span>Unvan</span><input type="text" name="unvan" readonly tabindex="-1"></label>
      <label class="fld" data-ad-wrap hidden><span>Ad</span><input type="text" name="ad" readonly tabindex="-1"></label>
      <label class="fld" data-ad-wrap hidden><span>Soyad</span><input type="text" name="soyad" readonly tabindex="-1"></label>
      <label class="fld"><span>Vergi dairesi</span><input type="text" name="vergiDairesi" readonly tabindex="-1"></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Ülke</span><select name="ulke"><?php foreach (C::ULKELER as $u): ?><option value="<?= e($u) ?>"<?= $u === 'Türkiye' ? ' selected' : '' ?>><?= e($u) ?></option><?php endforeach; ?></select></label>
      <label class="fld"><span>İl</span><input type="text" name="il" maxlength="60"></label>
      <label class="fld"><span>İlçe</span><input type="text" name="ilce" maxlength="60"></label>
    </div>
    <label class="fld"><span>Adres</span><textarea name="adres" rows="2" maxlength="500" required></textarea></label>
    <div class="fld-row">
      <label class="fld"><span>Telefon (isteğe bağlı)</span><input type="tel" name="telefon" maxlength="20"></label>
      <label class="fld"><span>E-posta (isteğe bağlı)</span><input type="email" name="eposta" maxlength="120"></label>
    </div>
  </fieldset>

  <fieldset class="card">
    <legend class="card-legend">Mal / hizmet</legend>
    <div class="ea-lines" data-lines></div>
    <button class="btn btn-ghost" type="button" data-add-line><?= icon('plus') ?> Kalem ekle</button>
  </fieldset>

  <fieldset class="card">
    <legend class="card-legend">İrsaliye ve not</legend>
    <div class="fld-row">
      <label class="fld"><span>İrsaliye no</span><input type="text" name="irsaliyeNo" maxlength="50"></label>
      <label class="fld"><span>İrsaliye tarihi</span><input type="date" name="irsaliyeTarihi"></label>
    </div>
    <label class="fld"><span>Not</span><textarea name="not" rows="2" maxlength="1000"></textarea></label>
  </fieldset>

  <div class="card ea-totals" aria-live="polite">
    <table class="tbl" id="ea-totals">
      <caption class="sr-only">Fatura toplamları</caption>
      <tbody>
        <tr><td>Mal/hizmet toplamı</td><td class="r" data-t="malHizmet">0,00</td></tr>
        <tr><td>Toplam iskonto</td><td class="r" data-t="iskonto">0,00</td></tr>
        <tr><td>Hesaplanan KDV</td><td class="r" data-t="kdv">0,00</td></tr>
        <tr data-tev-row hidden><td>KDV tevkifatı</td><td class="r" data-t="tevkifat">0,00</td></tr>
        <tr><td>Vergiler dahil toplam</td><td class="r" data-t="vergilerDahil">0,00</td></tr>
        <tr class="total"><td>Ödenecek tutar</td><td class="r" data-t="odenecek">0,00</td></tr>
      </tbody>
    </table>
    <div class="alert alert-error" data-form-error hidden role="alert"></div>
    <div class="result-actions">
      <button class="btn btn-primary" type="submit" data-submit><?= icon('check') ?> <span data-submit-label>Taslak oluştur</span></button>
      <a class="btn btn-ghost" href="<?= e(path($base . '/belgeler')) ?>">Belgelere git</a>
    </div>
  </div>
</form>

<template id="ea-line-tpl">
  <div class="ea-line">
    <div class="ea-line-head"><strong data-line-no>1. kalem</strong><button class="btn btn-ghost btn-sm" type="button" data-remove-line aria-label="Kalemi sil"><?= icon('trash') ?></button></div>
    <div class="fld-row">
      <label class="fld ea-wide"><span>Mal / hizmet adı</span><input type="text" data-k="ad" maxlength="500" list="ea-items" required></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Miktar</span><input type="text" data-k="miktar" inputmode="decimal" autocomplete="off" value="1"></label>
      <label class="fld"><span>Birim</span><select data-k="birim"><?php foreach (C::BIRIMLER as $k => $v): ?><option value="<?= e($k) ?>"><?= e($v) ?></option><?php endforeach; ?></select></label>
      <label class="fld"><span>Birim fiyat</span><input type="text" data-k="birimFiyat" inputmode="decimal" autocomplete="off"></label>
      <label class="fld"><span>İskonto %</span><input type="text" data-k="iskontoOrani" inputmode="decimal" autocomplete="off" value="0"></label>
      <label class="fld"><span>KDV</span><select data-k="kdvOrani"><?php foreach (C::KDV_ORANLARI as $k): ?><option value="<?= $k ?>"<?= $k === 20 ? ' selected' : '' ?>>%<?= $k ?></option><?php endforeach; ?></select></label>
    </div>
    <label class="fld" data-tev-wrap hidden><span>KDV tevkifat kodu</span><select data-k="tevkifatKodu"><option value="">Tevkifat yok</option><?php foreach (C::TEVKIFAT_KODLARI as $k => $v): ?><option value="<?= e($k) ?>"><?= e($k . ' — ' . $v['oran'] . '/10 — ' . $v['aciklama']) ?></option><?php endforeach; ?></select></label>
    <p class="ea-line-sum muted small" data-line-sum></p>
  </div>
</template>
<datalist id="ea-items"></datalist>
<script type="application/json" id="ea-consts"><?= json_encode($consts, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) ?></script>
<?php $this->end(); ?>
