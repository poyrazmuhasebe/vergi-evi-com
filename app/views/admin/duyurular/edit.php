<?php
/** @var App\Core\View $this */
use App\Core\Duyuru;

$d = $d ?? [];
$isNew = empty($d['id']);
$this->layout('layouts/admin', ['title' => $isNew ? 'Yeni duyuru' : (string) $d['baslik'], 'active' => 'duyurular']);
$v = static fn (string $f, string $def = '') => (string) ($d[$f] ?? $def);
// datetime-local değeri: 'Y-m-d\TH:i' (saniye yok)
$saat = static function (string $deger): string {
    $s = Duyuru::saat($deger);
    return $s === null ? '' : str_replace(' ', 'T', substr($s, 0, 16));
};
$onizleme = $isNew || !empty($error) ? null : $d;
?>
<div class="page-head"><h1><?= $isNew ? 'Yeni duyuru' : e($d['baslik']) ?></h1>
  <div class="row-gap"><a class="btn btn-ghost" href="<?= e(admin_path('duyurular')) ?>">Listeye dön</a></div>
</div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<?php if ($onizleme): ?>
<h2>Önizleme</h2>
<p class="muted">Sitede üst bilginin hemen altında böyle görünür (kapat düğmesi burada gösterilmez). Kaydettikten sonra yenilenir.</p>
<link rel="stylesheet" href="<?= e(asset('css/duyuru.css')) ?>">
<div class="duyuru-onizleme"><?= $this->insert('partials/duyuru', ['duyuru' => $onizleme, 'onizleme' => true]) ?></div>
<?php endif; ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <label class="fld"><span>Başlık (ör. "Regaip Kandiliniz mübarek olsun"; 60 karakteri geçmemesi önerilir, telefonda şerit uzar)</span><input type="text" name="baslik" required maxlength="120" value="<?= e($v('baslik')) ?>"></label>
  <label class="fld"><span>Üst satır (isteğe bağlı, küçük ve büyük harfle; ör. "Üç Aylar başladı")</span><input type="text" name="ust_baslik" maxlength="80" value="<?= e($v('ust_baslik')) ?>"></label>
  <label class="fld"><span>Metin (isteğe bağlı, tek cümle önerilir)</span><textarea name="metin" rows="2" maxlength="300"><?= e($v('metin')) ?></textarea></label>
  <div class="fld-row">
    <label class="fld"><span>Bağlantı adresi (isteğe bağlı; "/..." ya da "https://...")</span><input type="text" name="link_url" maxlength="300" value="<?= e($v('link_url')) ?>"></label>
    <label class="fld"><span>Bağlantı metni</span><input type="text" name="link_metni" maxlength="60" placeholder="Ayrıntılar" value="<?= e($v('link_metni')) ?>"></label>
  </div>
  <div class="fld-row">
    <label class="fld"><span>Tema</span><select name="tema"><?php foreach (Duyuru::TEMALAR as $k => $l): ?><option value="<?= e($k) ?>"<?= $v('tema', 'kandil') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
    <label class="fld"><span>Nerede görünsün</span><select name="kapsam"><?php foreach (Duyuru::KAPSAMLAR as $k => $l): ?><option value="<?= e($k) ?>"<?= $v('kapsam', 'tum') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  </div>
  <div class="fld-row">
    <label class="fld"><span>Başlangıç (İstanbul saati)</span><input type="datetime-local" name="baslangic" required value="<?= e($saat($v('baslangic'))) ?>"></label>
    <label class="fld"><span>Bitiş (İstanbul saati; şerit bu anda kalkar)</span><input type="datetime-local" name="bitis" required value="<?= e($saat($v('bitis'))) ?>"></label>
  </div>
  <div class="fld-row">
    <div class="fld"><input type="hidden" name="kapatilabilir" value="0"><label class="check"><input type="checkbox" name="kapatilabilir" value="1"<?= (int) $v('kapatilabilir', '1') ? ' checked' : '' ?>> Ziyaretçi kapatabilsin (kapatan bir daha görmez; başlık, metin, bağlantı ya da tema değişirse yeniden görür)</label></div>
    <div class="fld"><input type="hidden" name="is_active" value="0"><label class="check"><input type="checkbox" name="is_active" value="1"<?= (int) $v('is_active', '1') ? ' checked' : '' ?>> Yayında (zaman aralığında sitede görünür)</label></div>
  </div>
  <div class="row-gap">
    <button class="btn btn-primary" type="submit">Kaydet</button>
    <?php if (!$isNew): ?><button class="btn btn-danger" type="submit" name="_action" value="delete" data-confirm="Duyuru kalıcı olarak silinsin mi?">Duyuruyu sil</button><?php endif; ?>
  </div>
</form>
