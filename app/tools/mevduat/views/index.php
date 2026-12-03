<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Mevduat\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="mevduat-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$sel = static fn (string $k, string $v): string => $in[$k] === $v ? ' selected' : '';
$s = $sonuc;
$doviz = ($s['tur'] ?? $in['tur']) === 'doviz';
$tlx = static fn (?float $n): string => $n === null ? '—' : tl(Num::round2($n)) . ($doviz ? '' : ' TL');
$pct = static fn (float $n, int $d = 2): string => '%' . Num::format($n, $d);
$not = 'TL mevduat stopajı: vadesiz ve 6 aya kadar ' . $pct($p['6ay']) . ', 1 yıla kadar ' . $pct($p['1yil']) . ', 1 yıldan uzun ' . $pct($p['uzun']) . '; döviz mevduatı ' . $pct($p['doviz']) . '.';
$kaynakAd = static function (array $s): string {
    return match ($s['kaynak']) {
        'elle' => 'elle girilen oran',
        'doviz' => 'döviz mevduatı',
        default => 'TL, ' . Calculator::DILIM_AD[$s['dilim']],
    };
};
?>
<div class="tool-layout" data-mevduat>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="mevduat-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="mevduat-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Mevduat tutarı</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 500.000,00" aria-required="true"<?= $inv('tutar') ?>><b data-birim><?= $doviz ? 'Döviz' : 'TL' ?></b></span>
      <small>Döviz hesabında tutarı döviz cinsinden girin; sonuçlar aynı birimle okunur.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Yıllık brüt faiz oranı</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 40" aria-required="true"<?= $inv('oran') ?>><b>%</b></span>
      </label>
      <label class="fld"><span>Vade</span>
        <span class="input-suffix"><input type="text" name="gun" inputmode="numeric" autocomplete="off" value="<?= e($in['gun']) ?>" placeholder="Örn. 32" aria-required="true"<?= $inv('gun') ?>><b>gün</b></span>
      </label>
    </div>
    <fieldset>
      <legend id="mv-tur-lbl">Hesap türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="mv-tur-lbl">
        <?php foreach (Calculator::TURLER as $k => $ad): ?><label><input type="radio" name="tur" value="<?= e($k) ?>"<?= $chk('tur', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
      <small class="muted ipucu">TL seçeneği vadeli TL mevduat, katılım bankası katılma hesabı ve kur korumalı hesapları kapsar.</small>
    </fieldset>
    <details class="adv"<?= $in['dilim'] !== 'oto' || $in['stopaj'] !== '' ? ' open' : '' ?>>
      <summary>Stopaj ayarları</summary>
      <label class="fld"><span>Vade dilimi (TL hesaplarda)</span>
        <select name="dilim">
          <?php foreach (Calculator::DILIMLER as $k => $ad): ?><option value="<?= e($k) ?>"<?= $sel('dilim', $k) ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select>
        <small>Otomatik: 182 güne kadar "6 aya kadar", 365 güne kadar "1 yıla kadar", üstü "1 yıldan uzun".</small>
      </label>
      <label class="fld"><span>Stopaj oranı (elle)</span>
        <span class="input-suffix"><input type="text" name="stopaj" inputmode="decimal" autocomplete="off" value="<?= e($in['stopaj']) ?>" placeholder="Boş: otomatik"<?= $inv('stopaj') ?>><b>%</b></span>
        <small>Hesabınıza farklı bir oran uygulanıyorsa (eski tarihli hesap, altın hesabı vb.) girin.</small>
      </label>
    </details>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Net faiz</span><b data-o="net"><?= $tlx($s['net'] ?? null) ?></b></div>
    <table class="tbl" id="mevduat-sonuc">
      <caption class="sr-only">Mevduat faizi hesaplama sonucu</caption>
      <tbody>
        <tr><td>Anapara</td><td class="r" data-o="tutar"><?= $tlx($s['tutar'] ?? null) ?></td></tr>
        <tr><td>Brüt faiz</td><td class="r" data-o="brut"><?= $tlx($s['brut'] ?? null) ?></td></tr>
        <tr><td>Stopaj (<span data-o="stopajOran"><?= $s ? e($pct($s['stopajOran'])) : '—' ?></span>)</td><td class="r" data-o="stopaj"><?= $tlx($s['stopaj'] ?? null) ?></td></tr>
        <tr><td>Net faiz</td><td class="r" data-o="net2"><?= $tlx($s['net'] ?? null) ?></td></tr>
        <tr class="total"><td>Vade sonu tutarı</td><td class="r" data-o="vadeSonu"><?= $tlx($s['vadeSonu'] ?? null) ?></td></tr>
        <tr><td>Günlük net faiz</td><td class="r" data-o="gunluk"><?= $tlx($s['gunluk'] ?? null) ?></td></tr>
        <tr><td>Yıllık net getiri (basit)</td><td class="r" data-o="netYillik"><?= $s ? e($pct($s['netYillik'])) : '—' ?></td></tr>
        <tr><td>Yıllık net getiri (vade yenilenirse)</td><td class="r" data-o="netBilesik"><?= $s ? e($pct($s['netBilesik'])) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#mevduat-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-warning" data-o="sinir"<?= $s && $s['sinirda'] ? '' : ' hidden' ?>>Vade, dilim sınırına yakın. Hesap ay olarak açıldıysa banka dilimi aya göre belirler; gerekirse "Stopaj ayarları"ndan dilimi seçin.</div>
    <p class="result-note" data-o="kaynak"><?= $s ? 'Uygulanan stopaj: ' . e($pct($s['stopajOran'])) . ' (' . e($kaynakAd($s)) . '). ' : '' ?>Brüt faiz = tutar × oran × gün / 36.500.</p>
    <p class="result-note" data-not><?= e($not) ?> Oranlar 09.07.2025 ve sonrasında açılan veya vadesi yenilenen hesaplar içindir (10041 s. CK; süre sınırı yok).</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(array_values(Calculator::ANAHTAR)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="mevduat-js"><?= json_encode(['VARSAYILAN' => Calculator::VARSAYILAN, 'ANAHTAR' => Calculator::ANAHTAR, 'DILIM_AD' => Calculator::DILIM_AD], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('mevduat') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/mevduat.js')) ?>" defer></script>
<?php $this->end(); ?>
