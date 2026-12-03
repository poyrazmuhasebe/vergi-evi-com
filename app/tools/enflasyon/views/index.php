<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Core\Yiufe;
use App\Tools\Enflasyon\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="enflasyon-hata"' : '';
$s = $sonuc;
$tufe = $tablolar['tufe'];
$ilkYil = (int) substr((string) array_key_first($tufe), 0, 4);
$sonYil = (int) substr((string) array_key_last($tufe), 0, 4);
$tlx = static fn (?float $n): string => $n === null ? '—' : tl(Num::round2($n)) . "\u{00A0}TL";
$pct = static fn (?float $n): string => $n === null ? '—' : '%' . Num::format($n, 2);
$tufeSon = Yiufe::son($tufe);
$yiufeSon = Yiufe::son($tablolar['yiufe']);
$ayAlani = static function (string $on, string $etiket) use ($in, $inv, $ilkYil, $sonYil): string {
    $h = '<fieldset><legend>' . e($etiket) . '</legend><div class="fld-row">';
    $h .= '<label class="fld"><span>Ay</span><select name="' . $on . '_ay"' . $inv($on . '_ay') . '>';
    foreach (Yiufe::AYLAR as $i => $ad) {
        $h .= '<option value="' . ($i + 1) . '"' . ((int) $in[$on . '_ay'] === $i + 1 ? ' selected' : '') . '>' . e($ad) . '</option>';
    }
    $h .= '</select></label><label class="fld"><span>Yıl</span><select name="' . $on . '_yil"' . $inv($on . '_ay') . '>';
    for ($y = $sonYil; $y >= $ilkYil; $y--) {
        $h .= '<option value="' . $y . '"' . ((int) $in[$on . '_yil'] === $y ? ' selected' : '') . '>' . $y . '</option>';
    }
    return $h . '</select></label></div></fieldset>';
};
?>
<div class="tool-layout" data-enflasyon>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="enflasyon-hata" role="alert" data-ssr-err><?= e($hata) ?><?= $bilgi ? ' ' . e($bilgi) : '' ?></div><?php endif; ?>
    <div class="alert alert-error" id="enflasyon-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Tutar</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 10.000,00" aria-required="true"<?= $inv('tutar') ?>><b>TL</b></span>
      <small>2005 öncesi tutarları YTL/TL cinsinden girin (1.000.000 eski TL = 1 TL).</small>
    </label>
    <?= $ayAlani('bas', 'Başlangıç ayı') ?>
    <?= $ayAlani('bit', 'Bitiş ayı') ?>
    <fieldset>
      <legend id="enf-endeks-lbl">Endeks</legend>
      <div class="seg" role="radiogroup" aria-labelledby="enf-endeks-lbl">
        <?php foreach (Calculator::ENDEKSLER as $k => $ad): ?><label><input type="radio" name="endeks" value="<?= e($k) ?>"<?= $in['endeks'] === $k ? ' checked' : '' ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
      <small class="muted">TÜFE verisi Ocak 2003'ten, Yİ-ÜFE verisi Ocak 2006'dan başlar.</small>
    </fieldset>
    <details class="adv"<?= $in['getiri'] !== '' ? ' open' : '' ?>>
      <summary>Zam ya da getiriyle karşılaştır</summary>
      <label class="fld"><span>Zam ya da nominal getiri oranı (aynı dönem)</span>
        <span class="input-suffix"><input type="text" name="getiri" inputmode="decimal" autocomplete="off" value="<?= e($in['getiri']) ?>" placeholder="Örn. 40"<?= $inv('getiri') ?>><b>%</b></span>
        <small>Maaş zammı, kira artışı ya da mevduat/fon getirisi; reel değişim enflasyondan arındırılarak bulunur.</small>
      </label>
    </details>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="baslik"><?= $s && $s['aySayisi'] < 0 ? 'Geçmiş değeri' : 'Güncel tutar' ?></span><b data-o="guncel"><?= $tlx($s['guncel'] ?? null) ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="enflasyon-sonuc">
        <caption class="sr-only">Enflasyon hesaplama sonucu</caption>
        <tbody>
          <tr><td>Girilen tutar</td><td class="r" data-o="tutar"><?= $tlx($s['tutar'] ?? null) ?></td></tr>
          <tr><td>Fark</td><td class="r" data-o="fark"><?= $tlx($s['fark'] ?? null) ?></td></tr>
          <tr><td>Enflasyon katsayısı</td><td class="r" data-o="katsayi"><?= $s ? e(Num::format($s['katsayi'], 6)) : '—' ?></td></tr>
          <tr class="total"><td>Dönem enflasyonu (birikimli)</td><td class="r" data-o="enflasyon"><?= $pct($s['enflasyon'] ?? null) ?></td></tr>
          <tr><td>Alım gücü kaybı</td><td class="r" data-o="alimGucuKaybi"><?= $pct($s['alimGucuKaybi'] ?? null) ?></td></tr>
          <tr><td>Yıllık ortalama enflasyon</td><td class="r" data-o="yillik"><?= $pct($s['yillik'] ?? null) ?></td></tr>
          <tr><td>Reel değişim (zam / getiri)</td><td class="r" data-o="reel"><?= $pct($s['reel'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#enflasyon-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="endeksNot"><?php if ($s): ?><?= e(Calculator::ENDEKS_KISA[$s['endeks']]) ?>: <?= e(Yiufe::label($s['bas'])) ?> = <?= e(Num::format($s['endeksBas'], 6)) ?>, <?= e(Yiufe::label($s['bit'])) ?> = <?= e(Num::format($s['endeksBit'], 6)) ?>; <?= (int) abs($s['aySayisi']) ?> ay.<?php endif; ?></p>
    <div class="alert alert-info" data-o="ters"<?= $s && $s['aySayisi'] < 0 ? '' : ' hidden' ?>>Başlangıç ayı bitiş ayından sonra: tutar geçmiş tarihe indirgenir (katsayı 1'den küçük).</div>
    <div class="alert alert-warning" data-o="ytl"<?= $s && (strcmp($s['bas'], Calculator::YTL_AYI) < 0 || strcmp($s['bit'], Calculator::YTL_AYI) < 0) ? '' : ' hidden' ?>>2005 öncesi bir ay seçildi: 01.01.2005'te 6 sıfır atıldı (1.000.000 TL = 1 YTL). Tutarı bugünkü TL cinsinden girin.</div>
    <p class="result-note">Yöntem: iki ayın endeks düzeyi oranlanır (TCMB Enflasyon Hesaplayıcı ile aynı); aylık oranlar zincirlenmez. Son veri: TÜFE <?= e(Yiufe::label($tufeSon['ay'])) ?>, Yİ-ÜFE <?= e(Yiufe::label($yiufeSon['ay'])) ?>. TÜİK her ayın 3'ünde bir önceki ayın endeksini yayımlar. Sonuç bilgilendirme amaçlıdır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="enflasyon-js"><?= json_encode(['tablolar' => ['tufe' => (object) $tablolar['tufe'], 'yiufe' => (object) $tablolar['yiufe']], 'aylar' => Yiufe::AYLAR, 'kisa' => Calculator::ENDEKS_KISA, 'ytl' => Calculator::YTL_AYI], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('enflasyon') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/enflasyon.js')) ?>" defer></script>
<?php $this->end(); ?>
