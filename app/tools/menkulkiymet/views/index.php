<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Menkulkiymet\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="menkulkiymet-hata"' : '';
$r = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$pct = static fn (?float $n): string => $n === null ? '—' : '%' . tl($n);
$repo = $in['tur'] === 'repo';
$p = $params;
$alan = static fn (string $ad, string $etiket, string $ek, string $ph) => '<label class="fld"><span>' . e($etiket) . '</span><span class="input-suffix"><input type="text" name="'
    . e($ad) . '" inputmode="decimal" autocomplete="off" value="' . e($in[$ad]) . '" placeholder="' . e($ph) . '"' . $inv($ad) . '><b>' . e($ek) . '</b></span></label>';
?>
<div class="tool-layout" data-menkulkiymet>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="menkulkiymet-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="menkulkiymet-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Menkul kıymet türü</span>
      <select name="tur">
        <?php foreach (Calculator::TURLER as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['tur'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select>
    </label>
    <label class="fld"><span>İktisap (alış) tarihi</span>
      <input type="date" name="iktisap" value="<?= e($in['iktisap']) ?>" min="2000-01-01" max="2100-12-31">
      <small>Stopaj oranı iktisap tarihine göre belirlenir; boşsa bugünün oranı önerilir.</small>
    </label>
    <div data-repo<?= $repo ? '' : ' hidden' ?>>
      <div class="fld-row">
        <?= $alan('anapara', 'Anapara', 'TL', 'Örn. 1.000.000') ?>
        <?= $alan('faiz', 'Yıllık faiz oranı', '%', 'Örn. 38') ?>
      </div>
      <div class="fld-row">
        <label class="fld"><span>Gün sayısı</span>
          <input type="text" name="gun" inputmode="numeric" autocomplete="off" value="<?= e($in['gun']) ?>" placeholder="Örn. 32"<?= $inv('gun') ?>>
        </label>
        <label class="fld"><span>Gün esası</span>
          <select name="esas"<?= $inv('esas') ?>>
            <option value="365"<?= $in['esas'] === '365' ? ' selected' : '' ?>>365 gün</option>
            <option value="360"<?= $in['esas'] === '360' ? ' selected' : '' ?>>360 gün</option>
          </select>
        </label>
      </div>
    </div>
    <div class="fld-row" data-alim<?= $repo ? ' hidden' : '' ?>>
      <?= $alan('alis', 'Alış bedeli', 'TL', 'Örn. 200.000') ?>
      <?= $alan('satis', 'Satış ya da itfa bedeli', 'TL', 'Örn. 220.000') ?>
    </div>
    <label class="fld"><span>Stopaj oranı</span>
      <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>"<?= $inv('oran') ?>><b>%</b></span>
      <small>Türe ve tarihe göre önerilen oranla doldurulur (<span data-o="onerilen">%<?= e(Num::format($varsayilan, 4)) ?></span>); aracı kurumunuzun uyguladığı oran farklıysa değiştirin.</small>
    </label>
    <input type="hidden" name="oran_onceki" value="<?= e($in['oran_onceki']) ?>">
    <button class="btn btn-primary btn-block" type="submit">Getiriyi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Net getiri</span><b data-o="net_getiri"><?= $r ? e($tlx($r['net_getiri'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="menkulkiymet-sonuc">
        <caption class="sr-only">Getiri ve stopaj dökümü</caption>
        <tbody>
          <tr><td>Yatırılan tutar</td><td class="r" data-o="maliyet"><?= $tlx($r['maliyet'] ?? null) ?></td></tr>
          <tr><td>Brüt getiri (stopaj matrahı)</td><td class="r" data-o="getiri"><?= $tlx($r['getiri'] ?? null) ?></td></tr>
          <tr><td>Stopaj</td><td class="r" data-o="stopaj"><?= $tlx($r['stopaj'] ?? null) ?></td></tr>
          <tr class="total"><td>Net getiri</td><td class="r" data-o="net2"><?= $tlx($r['net_getiri'] ?? null) ?></td></tr>
          <tr><td>Net getiri oranı (dönemlik)</td><td class="r" data-o="net_oran"><?= $pct($r['net_oran'] ?? null) ?></td></tr>
          <tr data-repo<?= $repo ? '' : ' hidden' ?>><td>Yıllık net getiri oranı (basit)</td><td class="r" data-o="yillik_net_oran"><?= $pct($r['yillik_net_oran'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Bilgilendirme amaçlıdır; yatırım tavsiyesi değildir. Tam mükellef gerçek kişi için hesaplanır; tevkifatı aracı kurum ya da banka yapar. Kurumlar ve dar mükellefler için oranlar farklı olabilir. Önerilen oranlar: repo %<?= e(Num::format($p['repo'])) ?>, DİBS %<?= e(Num::format($p['dibs_indirimli'])) ?> (<?= e(implode('.', array_reverse(explode('-', $p['dibs_son'])))) ?> sonrası iktisapta %<?= e(Num::format($p['dibs'])) ?>), özel sektör tahvili %<?= e(Num::format($p['ozel_tahvil'])) ?>, finansman bonosu %<?= e(Num::format($p['finansman_bonosu'])) ?>, yatırım fonu %<?= e(Num::format((float) end($p['fon'])[1])) ?>.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="menkulkiymet-js"><?= json_encode(['P' => $params, 'BUGUN' => Calculator::bugun()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('menkulkiymet') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/menkulkiymet.js')) ?>" defer></script>
<?php $this->end(); ?>
