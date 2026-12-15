<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Harcirah\Harcirah;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$kamu = $in['mod'] === 'kamu';
$k = $s && $kamu ? $s : null;
$oz = $s && !$kamu ? $s : null;
$T = static fn (float $n): string => tl($n) . ' TL';
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="harcirah-hata"' : '';
$money = static fn (string $name, string $label, string $ph, string $help = '') =>
    '<label class="fld"><span>' . e($label) . '</span><span class="input-suffix"><input type="text" name="' . e($name) . '" inputmode="decimal" autocomplete="off" value="' . e($in[$name]) . '" placeholder="' . e($ph) . '"' . $inv($name) . '><b>TL</b></span>'
    . ($help !== '' ? '<small>' . e($help) . '</small>' : '') . '</label>';
$donemMetni = static function (array $donemler): string {
    $parca = [];
    foreach ($donemler as $d) {
        $parca[] = $d['gece'] . ' gece × en çok ' . tl($d['sinir']) . ' TL (%' . Num::format($d['oran']) . ')';
    }
    return $parca ? implode('; ', $parca) : '—';
};
?>
<div class="tool-layout" data-harcirah>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="harcirah-hata" role="alert" data-err-ssr><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="harcirah-hata-js" data-err hidden role="alert"></div>
    <fieldset class="hrz-grup">
      <legend id="harcirah-mod-lbl">Hesap türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="harcirah-mod-lbl">
        <label><input type="radio" name="mod" value="kamu"<?= $kamu ? ' checked' : '' ?>><span>Kamu (Harcırah K.)</span></label>
        <label><input type="radio" name="mod" value="ozel"<?= $kamu ? '' : ' checked' ?>><span>Özel sektör (GV istisnası)</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Gündelik gün sayısı</span>
      <input type="text" name="gun" inputmode="numeric" autocomplete="off" value="<?= e($in['gun']) ?>" placeholder="Örn. 5"<?= $inv('gun') ?>>
      <small>Yolculuk dahil; her 24 saat bir gün, artan kesir tam gün sayılır (md. 43).</small></label>
    <div data-mod="kamu">
      <label class="fld"><span>Kadro / ek gösterge grubu</span>
        <select name="grup">
          <?php foreach (Harcirah::GRUPLAR as $kod => $ad): ?>
            <option value="<?= e($kod) ?>"<?= $in['grup'] === $kod ? ' selected' : '' ?>><?= e($ad . ' — ' . tl($p['gundelik'][$kod], 0) . ' TL') ?></option>
          <?php endforeach; ?>
        </select></label>
      <div class="fld-row">
        <label class="fld"><span>Konaklama gecesi</span>
          <input type="text" name="gece" inputmode="numeric" autocomplete="off" value="<?= e($in['gece']) ?>" placeholder="Örn. 4"<?= $inv('gece') ?>></label>
        <?= $money('otel', 'Belgeli gecelik konaklama ücreti', 'Örn. 1.500,00') ?>
      </div>
      <?= $money('yol', 'Belgeli yol gideri (gidiş-dönüş)', 'Örn. 2.400,00') ?>
    </div>
    <div data-mod="ozel">
      <div class="fld-row">
        <?= $money('brut', 'Çalışanın brüt aylık ücreti', 'Örn. 45.000,00') ?>
        <?= $money('odenen', 'Ödenen günlük gündelik', 'Örn. 1.200,00') ?>
      </div>
    </div>
    <button class="btn btn-primary btn-block mt-4" type="submit">Harcırahı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="baslik"><?= $kamu ? 'Toplam geçici görev yolluğu' : 'Vergiden istisna gündelik toplamı' ?></span><b data-o="ana"><?= $k ? $T($k['toplam']) : ($oz ? $T($oz['istisna']) : '—') ?></b></div>
    <table class="tbl" id="harcirah-kamu" data-sonuc="kamu"<?= $kamu ? '' : ' hidden' ?>>
      <caption class="sr-only">Geçici görev yolluğu hesabı</caption>
      <tbody>
        <tr><td>Günlük gündelik</td><td class="r" data-o="gundelik"><?= $k ? $T($k['gundelik']) : '—' ?></td></tr>
        <tr><td>Tam gündelik günü (ilk 90)</td><td class="r" data-o="tamGun"><?= $k ? (int) $k['tamGun'] . ' gün' : '—' ?></td></tr>
        <tr><td>2/3 gündelik günü (91–180)</td><td class="r" data-o="azGun"><?= $k ? (int) $k['azGun'] . ' gün' : '—' ?></td></tr>
        <tr><td>Gündelik toplamı</td><td class="r" data-o="gundelikTutar"><?= $k ? $T($k['gundelikTutar']) : '—' ?></td></tr>
        <tr><td>Konaklama (<span data-o="donem"><?= $k ? e($donemMetni($k['donemler'])) : '—' ?></span>)</td><td class="r" data-o="konaklama"><?= $k ? $T($k['konaklama']) : '—' ?></td></tr>
        <tr><td>Yol gideri</td><td class="r" data-o="yol"><?= $k ? $T($k['yol']) : '—' ?></td></tr>
        <tr class="total"><td>Toplam</td><td class="r" data-o="toplam"><?= $k ? $T($k['toplam']) : '—' ?></td></tr>
      </tbody>
    </table>
    <table class="tbl" id="harcirah-ozel" data-sonuc="ozel"<?= $kamu ? ' hidden' : '' ?>>
      <caption class="sr-only">Özel sektör gündelik istisnası</caption>
      <tbody>
        <tr><td>Günlük istisna sınırı</td><td class="r" data-o="istisnaGunluk"><?= $oz ? $T($oz['istisnaGunluk']) : '—' ?></td></tr>
        <tr><td>Ödenen gündelik toplamı</td><td class="r" data-o="toplamOdenen"><?= $oz ? $T($oz['toplamOdenen']) : '—' ?></td></tr>
        <tr><td>Gelir vergisinden istisna</td><td class="r" data-o="istisna"><?= $oz ? $T($oz['istisna']) : '—' ?></td></tr>
        <tr class="total"><td>Ücrete eklenecek (vergiye tabi) kısım</td><td class="r" data-o="vergili"><?= $oz ? $T($oz['vergili']) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e((string) \App\Core\BaslikYili::aracYili($tool['slug'])) ?> (H) cetveli: gündelikler <?= e(implode(' / ', array_map(static fn (float $x): string => tl($x, 0), array_values($p['gundelik'])))) ?>&nbsp;TL. Konaklama sınırı ilk 10 gün gündeliğin %<?= e(ekli(Num::format($p['konaklama'][0][1] ?? 0), 'si')) ?>, sonra %<?= e(Num::format($p['konaklama'][1][1] ?? 0)) ?>, 90. günden sonra müstehak gündeliğin %<?= e(ekli(Num::format($p['konaklama'][2][1] ?? 0), 'si')) ?>.
      <?php if ($p['donemBitti']): ?>Özel sektör basamakları son ilan edilen <?= e($p['donem']) ?> dönemine aittir (en üst basamak <?= e(tl($p['basamaklar'][0][1] ?? 0, 0)) ?>&nbsp;TL); yeni dönemin basamakları henüz eklenmedi, hesap bu basamaklarla yapıldı.<?php else: ?>Özel sektör basamakları <?= e($p['donem']) ?> dönemine aittir (en üst basamak <?= e(tl($p['basamaklar'][0][1] ?? 0, 0)) ?>&nbsp;TL).<?php endif; ?></p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="harcirah-js"><?= json_encode(['p' => $p], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('harcirah') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/harcirah.js')) ?>" defer></script>
<?php $this->end(); ?>
