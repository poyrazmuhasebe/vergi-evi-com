<?php
/** @var App\Core\View $this */
use App\Tools\Earsiv\Constants as C;
$this->layout('tool:earsiv/_app');
$f = static fn (string $n, string $l, string $type = 'text', int $max = 120) => '<label class="fld"><span>' . e($l) . '</span><input type="' . $type . '" name="' . $n . '" maxlength="' . $max . '"></label>';
$this->start('app');
?>
<p class="muted">Bu bilgiler GİB e-Arşiv Portal'daki satıcı bilgilerinizdir ve faturalarınızda görünür. VKN/TCKN değiştirilemez.</p>
<form class="ea-form" data-user-form>
  <fieldset class="card"><legend class="card-legend">Kimlik</legend>
    <div class="fld-row"><label class="fld"><span>VKN / TCKN</span><input type="text" name="vknTckn" readonly></label><?= $f('unvan', 'Unvan', 'text', 250) ?></div>
    <div class="fld-row"><?= $f('ad', 'Ad') ?><?= $f('soyad', 'Soyad') ?><?= $f('vergiDairesi', 'Vergi dairesi') ?></div>
    <div class="fld-row"><?= $f('sicilNo', 'Ticaret sicil no') ?><?= $f('mersisNo', 'MERSİS no') ?><?= $f('isMerkezi', 'İş merkezi') ?></div>
  </fieldset>
  <fieldset class="card"><legend class="card-legend">Adres</legend>
    <div class="fld-row"><?= $f('cadde', 'Cadde / sokak', 'text', 200) ?><?= $f('kasaba', 'Mahalle') ?></div>
    <div class="fld-row"><?= $f('apartmanAdi', 'Bina adı') ?><?= $f('apartmanNo', 'Bina no', 'text', 20) ?><?= $f('kapiNo', 'Kapı no', 'text', 20) ?></div>
    <div class="fld-row"><?= $f('ilce', 'İlçe') ?>
      <label class="fld"><span>İl</span><select name="il"><option value="">—</option><?php foreach (C::KULLANICI_ILLERI as $il): ?><option value="<?= e($il) ?>"><?= e($il) ?></option><?php endforeach; ?></select></label>
      <?= $f('postaKodu', 'Posta kodu', 'text', 10) ?></div>
    <label class="fld"><span>Ülke</span><select name="ulke"><?php foreach (C::KULLANICI_ULKELERI as $u): ?><option value="<?= e($u) ?>"><?= e($u) ?></option><?php endforeach; ?></select></label>
  </fieldset>
  <fieldset class="card"><legend class="card-legend">İletişim</legend>
    <div class="fld-row"><?= $f('telNo', 'Cep telefonu (SMS onayı bu numaraya gelir)', 'tel', 20) ?><?= $f('faksNo', 'Faks', 'tel', 20) ?></div>
    <div class="fld-row"><?= $f('ePostaAdresi', 'E-posta', 'email', 120) ?><?= $f('webSitesiAdresi', 'Web sitesi', 'text', 120) ?></div>
  </fieldset>
  <div class="alert alert-error" data-form-error hidden role="alert"></div>
  <button class="btn btn-primary" type="submit" data-submit>GİB'de güncelle</button>
</form>
<?php $this->end(); ?>
