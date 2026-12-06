<?php
/**
 * Otomatik güncelleme: gölge denetimi kanıtı (geçmiş JSON 'golge' / 'golge_onay' özeti; Yonetici::golgeOzeti biçimi).
 * Değişkenler: $golge (dizi ya da null), $baslik (özet satırı metni, isteğe bağlı). Tüm metinler e() ile; dış veri yok sayılır.
 *
 * @var App\Core\View $this
 */
$golge = isset($golge) && is_array($golge) ? $golge : null;
if ($golge === null) {
    return;
}
$durumAd = ['gecti' => 'geçti', 'basarisiz' => 'başarısız', 'yapilamadi' => 'yapılamadı'];
$gd = (string) ($golge['durum'] ?? '');
$sinif = !empty($golge['alarm']) || $gd === 'basarisiz' ? 'badge-err' : ($gd === 'gecti' ? 'badge-ok' : 'badge-warn');
$liste = static fn ($v): array => array_values(array_filter(array_map(static fn ($x) => is_scalar($x) ? (string) $x : '', is_array($v) ? $v : []), static fn ($x) => $x !== ''));
$sorunlar = $liste($golge['sorunlar'] ?? []);
$etkilenen = $liste($golge['etkilenen'] ?? []);
$metin = $liste($golge['metin'] ?? []);
$paket = $liste($golge['paket'] ?? []);
?>
<details class="og-golge">
  <summary><?= e((string) ($baslik ?? 'Gölge denetimi')) ?>: <span class="badge <?= $sinif ?>"><?= e($durumAd[$gd] ?? ($gd !== '' ? $gd : '—')) ?></span><?php if (!empty($golge['alarm'])): ?> <span class="badge badge-err">ALARM: elle denetleyin</span><?php endif; ?></summary>
  <dl class="og-golge-dl">
    <div><dt>Çizilen sayfa</dt><dd><?= (int) ($golge['sayfa'] ?? 0) ?></dd></div>
    <div><dt>Formül vakası</dt><dd><?= (int) ($golge['vaka'] ?? 0) ?><?php if ((int) ($golge['degisen_vaka'] ?? 0) > 0): ?> <small class="muted">(<?= (int) $golge['degisen_vaka'] ?> sonucu değişti)</small><?php endif; ?></dd></div>
    <div><dt>Yazım</dt><dd><?= (int) ($golge['yazim'] ?? 0) ?></dd></div>
    <div><dt>Süre</dt><dd><?= e(number_format(((int) ($golge['sure_ms'] ?? 0)) / 1000, 1, ',', '.')) ?> sn</dd></div>
    <?php if ($paket): ?><div><dt>Birlikte denenen</dt><dd><?= e(implode(', ', $paket)) ?></dd></div><?php endif; ?>
  </dl>
  <?php if (($golge['neden'] ?? '') !== ''): ?><p class="og-neden"><?= e((string) $golge['neden']) ?></p><?php endif; ?>
  <?php if ($sorunlar): ?><p><strong>Sorunlar</strong></p><ul class="og-golge-liste"><?php foreach ($sorunlar as $x): ?><li><?= e($x) ?></li><?php endforeach; ?></ul><?php endif; ?>
  <?php if ($etkilenen): ?><p class="muted"><small>Etkilenen araçlar (<?= count($etkilenen) ?>): <?= e(implode(', ', array_slice($etkilenen, 0, 20))) ?><?= count($etkilenen) > 20 ? '…' : '' ?></small></p><?php endif; ?>
  <?php if ($metin): ?><p class="muted"><small>Metinde eski değer geçen yerler: <?= e(implode(' · ', array_slice($metin, 0, 5))) ?></small></p><?php endif; ?>
</details>
