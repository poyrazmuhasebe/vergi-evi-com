<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Faiz\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="faiz-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$sel = static fn (string $k, string $v): string => $in[$k] === $v ? ' selected' : '';
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl(Num::round2($n)) . ' TL';
$birimAd = ['gun' => 'gün', 'ay' => 'ay', 'yil' => 'yıl'];
// Bilgi amaçlı güncel mevduat stopajı: mevduat aracının yıllık parametreleri (bu araç varsayılan stopaj uygulamaz).
$mvs = static fn (string $k, string $d): string => '%' . Num::format((float) str_replace(',', '.', App\Core\Tax::get('mevduat_stopaj_' . $k, $d)), 2);
?>
<div class="tool-layout arac-faiz" data-faiz>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="faiz-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="faiz-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="fz-yontem-lbl">Faiz türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="fz-yontem-lbl">
        <label><input type="radio" name="yontem" value="basit"<?= $chk('yontem', 'basit') ?>><span>Basit faiz</span></label>
        <label><input type="radio" name="yontem" value="bilesik"<?= $chk('yontem', 'bilesik') ?>><span>Bileşik faiz</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Anapara</span>
      <span class="input-suffix"><input type="text" name="anapara" inputmode="decimal" autocomplete="off" value="<?= e($in['anapara']) ?>" placeholder="Örn. 100.000,00" aria-required="true"<?= $inv('anapara') ?>><b>TL</b></span>
    </label>
    <label class="fld"><span>Yıllık faiz oranı (brüt)</span>
      <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 45" aria-required="true"<?= $inv('oran') ?>><b>%</b></span>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Süre</span>
        <input type="text" name="sure" inputmode="decimal" autocomplete="off" value="<?= e($in['sure']) ?>" placeholder="Örn. 92" aria-required="true"<?= $inv('sure') ?>>
      </label>
      <label class="fld"><span>Süre birimi</span>
        <select name="birim">
          <option value="gun"<?= $sel('birim', 'gun') ?>>Gün</option>
          <option value="ay"<?= $sel('birim', 'ay') ?>>Ay</option>
          <option value="yil"<?= $sel('birim', 'yil') ?>>Yıl</option>
        </select>
      </label>
    </div>
    <fieldset data-only-gun>
      <legend id="fz-esas-lbl">Gün esası (süre gün olarak girildiğinde)</legend>
      <div class="seg" role="radiogroup" aria-labelledby="fz-esas-lbl">
        <label><input type="radio" name="esas" value="365"<?= $chk('esas', '365') ?>><span>365 gün</span></label>
        <label><input type="radio" name="esas" value="360"<?= $chk('esas', '360') ?>><span>360 gün</span></label>
      </div>
      <small class="muted arac-not">Mevduat ve kredilerde genellikle 365, ticari senet ve reeskont hesaplarında çoğu zaman 360 gün esas alınır.</small>
    </fieldset>
    <fieldset data-only="bilesik">
      <legend id="fz-kap-lbl">Kapitalizasyon (bileşik faizde)</legend>
      <div class="seg" role="radiogroup" aria-labelledby="fz-kap-lbl">
        <?php foreach (Calculator::KAP_AD as $k => $ad): ?><label><input type="radio" name="kap" value="<?= e($k) ?>"<?= $chk('kap', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span>Stopaj oranı (isteğe bağlı)</span>
      <span class="input-suffix"><input type="text" name="stopaj" inputmode="decimal" autocomplete="off" value="<?= e($in['stopaj']) ?>" placeholder="Boş: stopajsız"<?= $inv('stopaj') ?>><b>%</b></span>
      <small>Mevduat faizinde bankanın keseceği gelir vergisi tevkifatı. Oran vadeye ve hesap türüne göre değişir; hesabınıza uygulanan oranı girin.
        Güncel oranlar: TL vadesiz ve 6 aya kadar <?= e($mvs('tl_6ay', '17.5')) ?>, 1 yıla kadar <?= e($mvs('tl_1yil', '15')) ?>, 1 yıldan uzun <?= e($mvs('tl_uzun', '10')) ?>; döviz <?= e($mvs('doviz', '25')) ?>.
        Vadeye göre otomatik stopaj için <a href="<?= e(path('/araclar/mevduat-faizi-hesaplama')) ?>">mevduat faizi hesaplama</a>.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Faizi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Vade sonu tutarı (net)</span><b data-o="vadeSonu"><?= $tlx($s['vadeSonu'] ?? null) ?></b></div>
    <table class="tbl" id="faiz-sonuc">
      <caption class="sr-only">Faiz hesaplama sonucu</caption>
      <tbody>
        <tr><td>Anapara</td><td class="r" data-o="anapara"><?= $tlx($s['anapara'] ?? null) ?></td></tr>
        <tr><td>Brüt faiz</td><td class="r" data-o="brutFaiz"><?= $tlx($s['brutFaiz'] ?? null) ?></td></tr>
        <tr><td>Stopaj (<span data-o="stopajOran">%<?= e(Num::format($s['stopajOran'] ?? 0, 4)) ?></span>)</td><td class="r" data-o="stopaj"><?= $tlx($s['stopaj'] ?? null) ?></td></tr>
        <tr><td>Net faiz</td><td class="r" data-o="netFaiz"><?= $tlx($s['netFaiz'] ?? null) ?></td></tr>
        <tr class="total"><td>Vade sonu tutarı</td><td class="r" data-o="vadeSonu2"><?= $tlx($s['vadeSonu'] ?? null) ?></td></tr>
        <tr><td>Efektif yıllık oran (brüt)</td><td class="r" data-o="efektif"><?= $s ? '%' . e(Num::format($s['efektif'], 4)) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#faiz-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="not"><?php if ($s): ?><?= $s['yontem'] === 'basit'
        ? 'Basit faiz: ' . e(Num::format($s['sure'], 4)) . ' ' . $birimAd[$s['birim']] . ($s['birim'] === 'gun' ? ', ' . $s['esas'] . ' gün esası' : '') . '.'
        : 'Bileşik faiz: ' . e(Calculator::KAP_AD[$s['kap']]) . ' kapitalizasyon, ' . e(Num::format($s['donem'], 4)) . ' dönem' . ($s['birim'] === 'gun' ? ', ' . $s['esas'] . ' gün esası' : '') . '. Kesirli son dönem basit faizle eklenir.' ?><?php else: ?>Basit faiz = anapara × oran × gün / (100 × 365 veya 360). Bileşik faiz = anapara × (1 + oran / (100 × m))<sup>n</sup> − anapara.<?php endif; ?></p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $s && $s['yontem'] === 'bilesik' ? '' : ' hidden' ?>>
  <h2>Dönem dönem faiz tablosu</h2>
  <div class="table-wrap" tabindex="0" aria-label="Dönem tablosu, yatay kaydırılabilir">
    <table class="tbl" id="faiz-plan">
      <thead><tr><th scope="col">Dönem</th><th scope="col" class="r">Dönem başı</th><th scope="col" class="r">Brüt faiz</th><th scope="col" class="r">Stopaj</th><th scope="col" class="r">Net faiz</th><th scope="col" class="r">Dönem sonu</th></tr></thead>
      <tbody data-plan>
        <?php if ($s && $s['yontem'] === 'bilesik'): foreach ($s['rows'] as $r): ?>
          <tr><td><?= (int) $r['no'] ?><?= $r['kist'] ? ' (kıst)' : '' ?></td><td class="r"><?= tl(Num::round2($r['bas'])) ?></td><td class="r"><?= tl(Num::round2($r['brut'])) ?></td><td class="r"><?= tl(Num::round2($r['stopaj'])) ?></td><td class="r"><?= tl(Num::round2($r['net'])) ?></td><td class="r"><?= tl(Num::round2($r['son'])) ?></td></tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
  <div class="result-actions mt-3">
    <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('faiz') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/faiz.js')) ?>" defer></script>
<?php $this->end(); ?>
