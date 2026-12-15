<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Core\Tax;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$hak = $s && $s['hak'];
$T = static fn (float $n): string => tl($n) . ' TL';
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kisacalisma-hata"' : '';
$fld = static fn (string $name, string $label, string $ph, string $suffix, string $help = '', string $mode = 'decimal') =>
    '<label class="fld"><span>' . e($label) . '</span>' . ($suffix !== '' ? '<span class="input-suffix">' : '')
    . '<input type="text" name="' . e($name) . '" inputmode="' . $mode . '" autocomplete="off" value="' . e($in[$name]) . '" placeholder="' . e($ph) . '"' . $inv($name) . '>'
    . ($suffix !== '' ? '<b>' . e($suffix) . '</b></span>' : '') . ($help !== '' ? '<small>' . e($help) . '</small>' : '') . '</label>';
?>
<div class="tool-layout" data-kisacalisma>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="kisacalisma-hata" role="alert" data-err-ssr><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kisacalisma-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <?= $fld('kazanc', 'Son 12 ayın prime esas kazanç toplamı', 'Örn. 480.000,00', 'TL', 'SGK hizmet dökümündeki brüt kazançlar.') ?>
      <?= $fld('prim', 'Bu kazançlara ait prim günü', 'Örn. 360', '', 'En fazla 360.', 'numeric') ?>
    </div>
    <div class="fld-row">
      <?= $fld('normal', 'Normal haftalık çalışma süresi', '45', 'saat') ?>
      <?= $fld('kisa', 'Kısa çalışmada haftalık çalışma', '0', 'saat', '0: faaliyet tamamen durdu.') ?>
    </div>
    <div class="fld-row">
      <?= $fld('ay', 'Kısa çalışma süresi', '3', 'ay', 'En çok ' . $p['azamiAy'] . ' ay; Cumhurbaşkanı kararıyla ' . $p['uzatmaAy'] . ' aya kadar.', 'numeric') ?>
      <?= $fld('prim3', 'Son 3 yıldaki işsizlik sigortası prim günü', 'Örn. 900', '', 'İsteğe bağlı; en az ' . $p['primGun'] . ' gün gerekir.', 'numeric') ?>
    </div>
    <fieldset>
      <legend id="kisacalisma-hizmet-lbl">Kısa çalışmadan önceki son <?= (int) $p['hizmetGun'] ?> gün hizmet akdiyle çalıştınız mı?</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kisacalisma-hizmet-lbl">
        <label><input type="radio" name="hizmet" value="evet"<?= $in['hizmet'] === 'evet' ? ' checked' : '' ?>><span>Evet</span></label>
        <label><input type="radio" name="hizmet" value="hayir"<?= $in['hizmet'] === 'hayir' ? ' checked' : '' ?>><span>Hayır</span></label>
      </div>
    </fieldset>
    <button class="btn btn-primary btn-block mt-2" type="submit">Kısa çalışma ödeneğini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Aylık net ödenek</span><b data-o="aylikNet"><?= $hak ? $T($s['aylikNet']) : ($s ? 'Hak yok' : '—') ?></b></div>
    <div class="alert alert-warning" data-o-durum<?= $s && (!$hak || $s['uzatma']) ? '' : ' hidden' ?>>
      <?php if ($s && !$hak): ?><strong>Kısa çalışma ödeneği şartları sağlanmıyor.</strong>
        <ul class="kisacalisma-nedenler"><?php foreach ($s['nedenler'] as $nd): ?><li><?= e($nd) ?></li><?php endforeach; ?></ul>
      <?php elseif ($s && $s['uzatma']): ?><?= e((int) $p['azamiAy'] . ' aydan uzun kısa çalışma için Cumhurbaşkanı kararı gerekir.') ?><?php endif; ?>
    </div>
    <table class="tbl" id="kisacalisma-sonuc">
      <caption class="sr-only">Kısa çalışma ödeneği hesabı</caption>
      <tbody>
        <tr><td>Günlük ortalama brüt kazanç</td><td class="r" data-o="ortalama"><?= $s ? $T($s['ortalama']) : '—' ?></td></tr>
        <tr><td>Günlük ödenek (%<?= e(Num::format($p['oran'])) ?>)<span data-o-tavan<?= $s && $s['tavanUygulandi'] ? '' : ' hidden' ?>> — üst sınır uygulandı</span></td><td class="r" data-o="gunluk"><?= $s ? $T($s['gunluk']) : '—' ?></td></tr>
        <tr><td>Haftalık süredeki azalma</td><td class="r" data-o="azalma"><?= $s ? '%' . e(Num::format($s['azalma'] * 100)) : '—' ?></td></tr>
        <tr><td>Aylık ödenek günü</td><td class="r" data-o="odenekGun"><?= $s ? e(Num::format($s['odenekGun'])) . ' gün' : '—' ?></td></tr>
        <tr><td>Aylık brüt ödenek</td><td class="r" data-o="aylikBrut"><?= $hak ? $T($s['aylikBrut']) : '—' ?></td></tr>
        <tr><td>Damga vergisi (binde <?= e(Num::format($p['damgaBinde'])) ?>)</td><td class="r" data-o="aylikDamga"><?= $hak ? '−' . $T($s['aylikDamga']) : '—' ?></td></tr>
        <tr class="total"><td>Aylık net ödenek</td><td class="r" data-o="aylikNet2"><?= $hak ? $T($s['aylikNet']) : '—' ?></td></tr>
        <tr><td>Toplam brüt (<span data-o="ay"><?= $s ? (int) $s['ay'] : '—' ?></span> ay)</td><td class="r" data-o="toplamBrut"><?= $hak ? $T($s['toplamBrut']) : '—' ?></td></tr>
        <tr class="total"><td>Toplam net ödenek</td><td class="r" data-o="toplamNet"><?= $hak ? $T($s['toplamNet']) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kisacalisma-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e((string) \App\Core\BaslikYili::aracYili($tool['slug'])) ?> parametreleri: ödenek oranı %<?= e(Num::format($p['oran'])) ?>, üst sınır brüt asgari ücretin %<?= e(ekli(Num::format($p['tavanOrani']), 'si')) ?> (<?= tl($p['asgari'] * $p['tavanOrani'] / 100) ?>&nbsp;TL; günlük <?= tl($p['asgari'] * $p['tavanOrani'] / 100 / 30) ?>&nbsp;TL), damga vergisi binde <?= e(Num::format($p['damgaBinde'])) ?>, hak şartı son 3 yılda <?= (int) $p['primGun'] ?> gün prim ve son <?= (int) $p['hizmetGun'] ?> gün hizmet akdi. Aylık ödenek günü, azalan haftalık saat oranıyla tahmin edilir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(Tax::clientParams(['kisacalisma_oran', 'kisacalisma_tavan_orani', 'kisacalisma_prim_gun', 'kisacalisma_hizmet_gun', 'kisacalisma_azami_ay', 'kisacalisma_uzatma_ay']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kisacalisma') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kisacalisma.js')) ?>" defer></script>
<?php $this->end(); ?>
