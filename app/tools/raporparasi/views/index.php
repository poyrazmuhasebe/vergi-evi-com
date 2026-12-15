<?php
/** @var App\Core\View $this */
use App\Core\Tax;
use App\Tools\Raporparasi\RaporParasi;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$hak = $s && $s['hak'];
$T = static fn (float $n): string => tl($n) . ' TL';
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="raporparasi-hata"' : '';
$sinirNot = [
    'alt' => 'Günlük kazanç alt sınıra yükseltildi.',
    'ust' => 'Günlük kazanç üst sınırla (SGK tavanı / 30) sınırlandı.',
    '180' => 'Son 12 ayda ' . (int) $p['sinirGun'] . ' günden az prim olduğundan günlük kazanç alt sınırın 2 katıyla sınırlandı.',
];
?>
<div class="tool-layout" data-raporparasi>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="raporparasi-hata" role="alert" data-err-ssr><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="raporparasi-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="raporparasi-tur-lbl">Rapor türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="raporparasi-tur-lbl">
        <?php foreach (RaporParasi::TURLER as $k => $ad): ?>
          <label><input type="radio" name="tur" value="<?= e($k) ?>"<?= $in['tur'] === $k ? ' checked' : '' ?>><span><?= e($k === 'iskazasi' ? 'İş kazası / meslek h.' : $ad) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Son 12 ayın prime esas kazanç toplamı</span>
        <span class="input-suffix"><input type="text" name="kazanc" inputmode="decimal" autocomplete="off" value="<?= e($in['kazanc']) ?>" placeholder="Örn. 540.000,00"<?= $inv('kazanc') ?>><b>TL</b></span>
        <small>SGK hizmet dökümündeki brüt kazançlar (rapordan önceki 12 ay).</small></label>
      <label class="fld"><span>Bu kazançlara ait prim günü</span>
        <input type="text" name="prim" inputmode="numeric" autocomplete="off" value="<?= e($in['prim']) ?>" placeholder="Örn. 360"<?= $inv('prim') ?>>
        <small>En fazla 360. Hastalık ve analıkta en az <?= (int) $p['primSarti'] ?> gün gerekir.</small></label>
    </div>
    <div data-mod="gun">
      <div class="fld-row">
        <label class="fld"><span>Yatarak tedavi günü</span>
          <input type="text" name="yatarak" inputmode="numeric" autocomplete="off" value="<?= e($in['yatarak']) ?>" placeholder="Örn. 0"<?= $inv('yatarak') ?>></label>
        <label class="fld"><span>Ayakta tedavi / istirahat günü</span>
          <input type="text" name="ayakta" inputmode="numeric" autocomplete="off" value="<?= e($in['ayakta']) ?>" placeholder="Örn. 10"<?= $inv('ayakta') ?>></label>
      </div>
      <fieldset data-mod="hastalik">
        <legend id="raporparasi-bas-lbl">Hastalık raporu hangi tedaviyle başladı? (ilk <?= (int) $p['beklemeGun'] ?> gün ödenmez)</legend>
        <div class="seg" role="radiogroup" aria-labelledby="raporparasi-bas-lbl">
          <label><input type="radio" name="baslangic" value="ayakta"<?= $in['baslangic'] === 'ayakta' ? ' checked' : '' ?>><span>Ayakta</span></label>
          <label><input type="radio" name="baslangic" value="yatarak"<?= $in['baslangic'] === 'yatarak' ? ' checked' : '' ?>><span>Yatarak</span></label>
        </div>
      </fieldset>
    </div>
    <fieldset data-mod="analik">
      <legend id="raporparasi-geb-lbl">Gebelik (yalnız analıkta)</legend>
      <div class="seg" role="radiogroup" aria-labelledby="raporparasi-geb-lbl">
        <label><input type="radio" name="gebelik" value="tekil"<?= $in['gebelik'] === 'tekil' ? ' checked' : '' ?>><span>Tekil (<?= (int) $p['analikTekil'] ?> gün)</span></label>
        <label><input type="radio" name="gebelik" value="cogul"<?= $in['gebelik'] === 'cogul' ? ' checked' : '' ?>><span>Çoğul (<?= (int) $p['analikCogul'] ?> gün)</span></label>
      </div>
    </fieldset>
    <button class="btn btn-primary btn-block mt-2" type="submit">Rapor parasını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Toplam rapor parası</span><b data-o="toplam"><?= $hak ? $T($s['toplam']) : ($s ? 'Hak yok' : '—') ?></b></div>
    <div class="alert alert-warning" data-o-uyari<?= $s && (!$hak || $s['sinir']) ? '' : ' hidden' ?>><?= $s ? e(!$hak ? (string) $s['neden'] : ($sinirNot[$s['sinir']] ?? '')) : '' ?></div>
    <table class="tbl" id="raporparasi-sonuc">
      <caption class="sr-only">Geçici iş göremezlik ödeneği hesabı</caption>
      <tbody>
        <tr><td>Ortalama günlük kazanç</td><td class="r" data-o="ham"><?= $s ? $T($s['ham']) : '—' ?></td></tr>
        <tr><td>Ödeneğe esas günlük kazanç</td><td class="r" data-o="gk"><?= $s ? $T($s['gk']) : '—' ?></td></tr>
        <tr><td>Günlük ödenek, yatarak (1/2)</td><td class="r" data-o="gunlukYatarak"><?= $s ? $T($s['gunlukYatarak']) : '—' ?></td></tr>
        <tr><td>Günlük ödenek, ayakta (2/3)</td><td class="r" data-o="gunlukAyakta"><?= $s ? $T($s['gunlukAyakta']) : '—' ?></td></tr>
        <tr><td>Rapor günü</td><td class="r" data-o="raporGun"><?= $s ? (int) $s['raporGun'] . ' gün' : '—' ?></td></tr>
        <tr><td>Ödenmeyen ilk günler (hastalık)</td><td class="r" data-o="bekleme"><?= $s ? (int) $s['bekleme'] . ' gün' : '—' ?></td></tr>
        <tr><td>Yatarak ödenek (<span data-o="yatarakGun"><?= $hak ? (int) $s['yatarakGun'] : 0 ?></span> gün)</td><td class="r" data-o="yatarakTutar"><?= $hak ? $T($s['yatarakTutar']) : '—' ?></td></tr>
        <tr><td>Ayakta ödenek (<span data-o="ayaktaGun"><?= $hak ? (int) $s['ayaktaGun'] : 0 ?></span> gün)</td><td class="r" data-o="ayaktaTutar"><?= $hak ? $T($s['ayaktaTutar']) : '—' ?></td></tr>
        <tr class="total"><td>Toplam rapor parası</td><td class="r" data-o="toplam2"><?= $hak ? $T($s['toplam']) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#raporparasi-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e((string) \App\Core\BaslikYili::aracYili($tool['slug'])) ?> parametreleri: günlük kazanç alt sınırı <?= tl($p['asgari'] / 30) ?>&nbsp;TL, üst sınırı <?= tl($p['asgari'] * $p['tavanKatsayi'] / 30) ?>&nbsp;TL;
      hastalık ve analıkta en az <?= (int) $p['primSarti'] ?> gün prim; analık <?= (int) $p['analikTekil'] ?> gün (çoğul <?= (int) $p['analikCogul'] ?>). Ödenek gelir vergisinden istisnadır; tutar brüttür ve SGK'nın ödeyeceği tutardır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(Tax::clientParams(['raporparasi_prim_sarti', 'raporparasi_sinir_gun', 'raporparasi_bekleme_gun', 'raporparasi_analik_gun', 'raporparasi_analik_cogul_gun']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="raporparasi-js"><?= json_encode(['sinirNot' => ['alt' => $sinirNot['alt'], 'ust' => $sinirNot['ust']]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('raporparasi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/raporparasi.js')) ?>" defer></script>
<?php $this->end(); ?>
