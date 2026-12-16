<?php
/** @var App\Core\View $this */
use App\Core\Asistan\Panel;

$isNew = empty($d['id']);
$this->layout('layouts/admin', ['title' => $isNew ? 'Yeni düğüm' : 'Düğüm: ' . $d['anahtar'], 'active' => 'asistan']);
$f = static fn (string $k, string $def = '') => (string) ($form[$k] ?? ($d[$k] ?? $def));
$zorunlu = !$isNew && in_array($d['anahtar'], Panel::ZORUNLU, true);
// Boş satırlar: yeni mesaj ve seçenek eklemek için (JS gerekmez)
$mesajSatirlari = array_pad(array_slice($mesajlar, 0, max(Panel::MESAJ_SAYISI, count($mesajlar))), max(Panel::MESAJ_SAYISI, count($mesajlar)), '');
$secSatirlari = array_merge($secenekler, array_fill(0, 3, ['etiket' => '', 'tur' => 'baglanti', 'hedef' => '', 'sira' => '']));
?>
<div class="page-head"><h1><?= $isNew ? 'Yeni düğüm' : 'Düğüm: ' . e($d['anahtar']) ?></h1>
  <div class="row-gap"><a class="btn btn-ghost" href="<?= e(admin_path('asistan/dugumler')) ?>">Listeye dön</a></div>
</div>
<?php if (!empty($error)): ?><div class="alert alert-error" role="alert"><?= e($error) ?></div><?php endif; ?>
<form method="post" class="card">
  <?= csrf_field() ?>
  <div class="fld-row">
    <?php if ($isNew): ?>
      <label class="fld"><span>Anahtar (küçük harf, rakam, - ve _; sonradan değiştirilemez)</span><input type="text" name="anahtar" required maxlength="60" pattern="[a-z0-9][a-z0-9_\-]{0,59}" value="<?= e($f('anahtar')) ?>"></label>
    <?php endif; ?>
    <label class="fld"><span>Sıra (listede)</span><input type="number" name="sira" value="<?= e($f('sira', '0')) ?>"></label>
    <div class="fld"><input type="hidden" name="aktif" value="0"><label class="check"><input type="checkbox" name="aktif" value="1"<?= $f('aktif', '1') === '1' ? ' checked' : '' ?><?= $zorunlu ? ' disabled' : '' ?>> Etkin</label>
      <?php if ($zorunlu): ?><input type="hidden" name="aktif" value="1"><?php endif; ?></div>
  </div>
  <fieldset>
    <legend>Mesajlar (her kutu bir söyleyiş; gösterimde biri seçilir. Düz metin, en çok 1000 karakter)</legend>
    <?php foreach ($mesajSatirlari as $i => $m): ?>
      <label class="fld"><span><?= $i + 1 ?>. söyleyiş</span><textarea name="mesajlar[]" rows="2" maxlength="1000"><?= e($m) ?></textarea></label>
    <?php endforeach; ?>
  </fieldset>
  <fieldset>
    <legend>Seçenekler</legend>
    <p class="muted">Hedef: "Düğüme git" için düğüm anahtarı (<?= e(implode(', ', array_slice($dugumAnahtarlari, 0, 12))) ?><?= count($dugumAnahtarlari) > 12 ? ' …' : '' ?>),
    "Sayfa bağlantısı" için "/" ile başlayan site içi adres (ör. /araclar/kdv-hesaplama#sss-2), "WhatsApp" için hazır mesaja eklenecek kısa not (isteğe bağlı).
    Sıra küçükten büyüğe; boş bırakılan satır kaydedilmez.</p>
    <div class="table-wrap"><table class="tbl">
      <thead><tr><th>Etiket</th><th>Tür</th><th>Hedef</th><th>Sıra</th><th>Sil</th></tr></thead>
      <tbody>
      <?php foreach ($secSatirlari as $i => $s): $n = 'secenekler[' . $i . ']'; ?>
        <tr>
          <td><input type="text" name="<?= e($n) ?>[etiket]" maxlength="120" aria-label="<?= $i + 1 ?>. seçenek etiketi" value="<?= e((string) ($s['etiket'] ?? '')) ?>"></td>
          <td><select name="<?= e($n) ?>[tur]" aria-label="<?= $i + 1 ?>. seçenek türü"><?php foreach (Panel::TUR_ADLARI as $k => $l): ?><option value="<?= e($k) ?>"<?= ($s['tur'] ?? '') === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></td>
          <td><input type="text" name="<?= e($n) ?>[hedef]" maxlength="300" list="asistan-dugumler" aria-label="<?= $i + 1 ?>. seçenek hedefi" value="<?= e((string) ($s['hedef'] ?? '')) ?>"></td>
          <td><input type="number" name="<?= e($n) ?>[sira]" style="width:6em" aria-label="<?= $i + 1 ?>. seçenek sırası" value="<?= e((string) ($s['sira'] ?? (($i + 1) * 10))) ?>"></td>
          <td><label class="check"><input type="checkbox" name="<?= e($n) ?>[sil]" value="1"<?= !empty($s['sil']) ? ' checked' : '' ?>><span class="sr-only"><?= $i + 1 ?>. seçeneği sil</span></label></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <datalist id="asistan-dugumler"><?php foreach ($dugumAnahtarlari as $a): ?><option value="<?= e($a) ?>"></option><?php endforeach; ?></datalist>
  </fieldset>
  <div class="row-gap">
    <button class="btn btn-primary" type="submit">Kaydet</button>
    <?php if (!$isNew && !$zorunlu): ?><button class="btn btn-danger" type="submit" name="_action" value="delete" formnovalidate data-confirm="Düğüm kalıcı olarak silinsin mi?">Düğümü sil</button><?php endif; ?>
  </div>
</form>
<?php if (!$isNew): ?>
<h2>Bu düğüme giden niyetler</h2>
<?php if (!$niyetler): ?><p class="muted">Yok: serbest metinle bu düğüme ulaşılamaz (yalnız seçenekle).</p><?php else: ?>
<ul><?php foreach ($niyetler as $ni): ?><li><a href="<?= e(admin_path('asistan/niyetler/' . $ni['id'])) ?>"><?= e($ni['anahtar']) ?></a></li><?php endforeach; ?></ul>
<?php endif; ?>
<p><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('asistan/niyetler/yeni') . '?dugum=' . rawurlencode((string) $d['anahtar'])) ?>"><?= icon('plus') ?> Bu düğüme niyet ekle</a></p>
<?php endif; ?>
