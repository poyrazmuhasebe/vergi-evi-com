<?php
/** @var App\Core\View $this */
use App\Tools\Kdvmatrah\Calculator as C;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$fr = static fn (float $r): string => '%' . C::fmtRate($r);
$rv = static fn (string $v): string => e(str_replace('.', ',', $v));
// Erişilebilirlik: sunucu hatasında hatalı alan(lar) (mesaja göre) işaretlenir ve hata mesajına bağlanır.
// Alanlar arası hatalarda ilgili tüm alanlar işaretlenir: eşit oranlar, toplam ile KDV uyumsuzluğu, %0 grubu + KDV türü.
$gecerli = static fn (string $k, float $max = 1e13): bool => App\Core\Num::valid(App\Core\Num::parse($in[$k]), 0, $max);
$oranK = array_slice(['r1', 'r2', 'r3'], 0, (int) $in['sayi']);
$oranAnahtar = static fn (string $k): string => $gecerli($k, 100) ? (string) round((float) App\Core\Num::parse($in[$k]), 4) : $k;
$oranSay = array_count_values(array_map($oranAnahtar, $oranK));
$hataAlan = match (true) {
    !$hata => null,
    str_starts_with($hata, 'KDV oranlarını'), str_starts_with($hata, 'KDV oranları 0 ile') => array_values(array_filter($oranK, static fn (string $k): bool => !$gecerli($k, 100))),
    str_starts_with($hata, 'KDV oranları birbirinden') => array_values(array_filter($oranK, static fn (string $k): bool => $oranSay[$oranAnahtar($k)] > 1)),
    str_starts_with($hata, 'Tutarı ve KDV') => array_keys(array_filter(['tutar' => !$gecerli('tutar'), 'kdv' => !$gecerli('kdv')])),
    str_starts_with($hata, 'Matrah toplamı sıfırdan'), str_starts_with($hata, 'Bu KDV tutarı') => ['tutar', 'kdv'],
    str_starts_with($hata, 'Toplam KDV negatif') => 'kdv',
    str_starts_with($hata, '%0 oranlı grubun') => ['bg', 'bt'],
    str_starts_with($hata, 'Bilinen değer') => 'bd',
    str_starts_with($hata, 'Toplu hesap için'), str_starts_with($hata, 'Satırda iki') => 'satirlar',
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kdvmatrah-hata"' : '';
?>
<div class="tool-layout kdvm" data-kdvm>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="kdvmatrah-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="kdvmatrah-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kdvmatrah-hata-js" data-err hidden role="alert"></div>

    <fieldset><legend>Hesap türü</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="mod" value="tek" <?= $in['mod'] === 'tek' ? 'checked' : '' ?>><span>Tek tutar</span></label>
        <label><input type="radio" name="mod" value="toplu" <?= $in['mod'] === 'toplu' ? 'checked' : '' ?>><span>Toplu (Excel'den yapıştır)</span></label>
      </div>
    </fieldset>
    <fieldset data-only="tek"><legend>KDV oranı sayısı</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="sayi" value="2" <?= $in['sayi'] === 2 ? 'checked' : '' ?>><span>İki oran</span></label>
        <label><input type="radio" name="sayi" value="3" <?= $in['sayi'] === 3 ? 'checked' : '' ?>><span>Üç oran</span></label>
      </div>
    </fieldset>
    <fieldset><legend>Elinizdeki tutar</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="giris" value="toplam" <?= $in['giris'] === 'toplam' ? 'checked' : '' ?>><span>KDV dahil genel toplam</span></label>
        <label><input type="radio" name="giris" value="matrah" <?= $in['giris'] === 'matrah' ? 'checked' : '' ?>><span>Matrah toplamı</span></label>
      </div>
    </fieldset>

    <div class="fld-row" data-only="tek">
      <label class="fld"><span data-tutar-label><?= $in['giris'] === 'matrah' ? 'Matrah toplamı' : 'Genel toplam (KDV dahil)' ?></span>
        <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 20.000,00" aria-required="true"<?= $inv('tutar') ?>><b>TL</b></span></label>
      <label class="fld"><span>Toplam KDV</span>
        <span class="input-suffix"><input type="text" name="kdv" inputmode="decimal" autocomplete="off" value="<?= e($in['kdv']) ?>" placeholder="Örn. 2.658,51" aria-required="true"<?= $inv('kdv') ?>><b>TL</b></span></label>
    </div>

    <label class="fld" data-only="toplu"><span>Satırlar (her satırda tutar ve KDV)</span>
      <textarea name="satirlar" rows="8" class="code" placeholder="15.000,00&#9;2.000,00&#10;8.250,40&#9;1.012,30" spellcheck="false" aria-required="true"<?= $inv('satirlar') ?>><?= e($in['satirlar']) ?></textarea>
      <small>Excel'de iki sütunu (tutar ve KDV) seçip kopyalayın, buraya yapıştırın. En fazla 200 satır. Toplu hesap iki oranla yapılır.</small></label>

    <div class="fld-row">
      <label class="fld"><span>1. KDV oranı</span><span class="input-suffix"><input type="text" name="r1" inputmode="decimal" autocomplete="off" value="<?= $rv($in['r1']) ?>"<?= $inv('r1') ?>><b>%</b></span></label>
      <label class="fld"><span>2. KDV oranı</span><span class="input-suffix"><input type="text" name="r2" inputmode="decimal" autocomplete="off" value="<?= $rv($in['r2']) ?>"<?= $inv('r2') ?>><b>%</b></span></label>
      <label class="fld" data-only="uc"><span>3. KDV oranı</span><span class="input-suffix"><input type="text" name="r3" inputmode="decimal" autocomplete="off" value="<?= $rv($in['r3']) ?>"<?= $inv('r3') ?>><b>%</b></span></label>
    </div>

    <details class="adv" data-only="uc" <?= $in['bg'] !== '' ? 'open' : '' ?>>
      <summary>Bir grubun değerini biliyorum (üç oranda kesin sonuç için)</summary>
      <p class="small muted kdvm-not">Üç oranda yalnızca toplam ve KDV ile tek bir sonuç bulunamaz. Bir grubun matrahını, KDV'sini ya da KDV dahil tutarını girerseniz kalan ikisi kesin hesaplanır; girmezseniz her grubun alabileceği aralık gösterilir.</p>
      <div class="fld-row">
        <label class="fld"><span>Bilinen grup</span><select name="bg"<?= $inv('bg') ?>>
          <option value="">— Bilmiyorum, aralığı göster</option>
          <?php foreach (['r1', 'r2', 'r3'] as $i => $k): ?><option value="<?= $i ?>" <?= $in['bg'] === (string) $i ? 'selected' : '' ?> data-bg-opt="<?= $i ?>"><?= $i + 1 ?>. oran (%<?= $rv($in[$k]) ?>)</option><?php endforeach; ?>
        </select></label>
        <label class="fld"><span>Bilinen değer türü</span><select name="bt"<?= $inv('bt') ?>>
          <option value="matrah" <?= $in['bt'] === 'matrah' ? 'selected' : '' ?>>Matrah</option>
          <option value="kdv" <?= $in['bt'] === 'kdv' ? 'selected' : '' ?>>KDV</option>
          <option value="toplam" <?= $in['bt'] === 'toplam' ? 'selected' : '' ?>>KDV dahil tutar</option>
        </select></label>
        <label class="fld"><span>Değer</span><span class="input-suffix"><input type="text" name="bd" inputmode="decimal" autocomplete="off" value="<?= e($in['bd']) ?>"<?= $inv('bd') ?>><b>TL</b></span></label>
      </div>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Matrahları hesapla</button>
  </form>

  <section class="tool-result" aria-live="polite" data-only="tek">
    <div data-out-tek>
    <?php if ($sonuc && empty($sonuc['aralik'])): ?>
      <div class="table-wrap">
        <table class="tbl" id="kdvm-sonuc">
          <caption class="sr-only">Oranlara göre matrah ve KDV</caption>
          <thead><tr><th scope="col">Oran</th><th scope="col" class="r">Matrah</th><th scope="col" class="r">KDV</th><th scope="col" class="r">KDV dahil</th></tr></thead>
          <tbody>
          <?php foreach ($sonuc['rows'] as $r): ?>
            <tr><td><?= e($fr($r['oran'])) ?><?= !empty($r['bilinen']) ? ' <small class="muted">(bilinen)</small>' : '' ?></td><td class="r"><?= tl($r['matrah']) ?></td><td class="r"><?= tl($r['kdv']) ?></td><td class="r"><?= tl($r['toplam']) ?></td></tr>
          <?php endforeach; ?>
            <tr class="total"><td>Toplam</td><td class="r"><?= tl($sonuc['M']) ?></td><td class="r"><?= tl($sonuc['K']) ?></td><td class="r"><?= tl($sonuc['T']) ?></td></tr>
          </tbody>
        </table>
      </div>
      <p class="result-note">Sağlama: matrah + KDV = <?= tl($sonuc['T']) ?>&nbsp;TL (fark 0,00).</p>
      <?php if ($sonuc['uyari']): ?><div class="alert alert-warning"><?= e($sonuc['uyari']) ?></div><?php endif; ?>
    <?php elseif ($sonuc && !empty($sonuc['aralik'])): ?>
      <div class="alert alert-info">Üç oranda yalnızca toplam ve KDV ile tek sonuç yoktur. Aşağıda her grubun matrahının alabileceği en düşük ve en yüksek değer var. Kesin sonuç için bir grubun değerini girin.</div>
      <table class="tbl"><thead><tr><th scope="col">Oran</th><th scope="col" class="r">En düşük matrah</th><th scope="col" class="r">En yüksek matrah</th></tr></thead><tbody>
        <?php foreach ($sonuc['araliklar'] as $r): ?><tr><td><?= e($fr($r['oran'])) ?></td><td class="r"><?= tl($r['min']) ?></td><td class="r"><?= tl($r['max']) ?></td></tr><?php endforeach; ?>
      </tbody></table>
    <?php else: ?>
      <div class="result-main"><span>Sonuç</span><b>—</b></div>
      <p class="muted">Tutarı, toplam KDV'yi ve oranları girin; her oranın matrahı ve KDV'si hesaplanır.</p>
    <?php endif; ?>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kdvm-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
  </section>
</div>

<section class="plan-wrap kdvm-toplu" data-only="toplu" <?= $toplu ? '' : 'data-empty' ?>>
  <h2>Toplu sonuç</h2>
  <div class="result-actions kdvm-toplu-act">
    <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kdvm-toplu">Tabloyu kopyala (Excel'e yapıştırılabilir)</button>
    <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
  </div>
  <div class="table-wrap" tabindex="0" aria-label="Toplu sonuç tablosu, yatay kaydırılabilir">
    <table class="tbl" id="kdvm-toplu">
      <thead><tr><th scope="col">#</th><th scope="col" class="r">Matrah</th><th scope="col" class="r">KDV</th><th scope="col" class="r" data-h1>1. oran matrah</th><th scope="col" class="r" data-h1k>1. oran KDV</th><th scope="col" class="r" data-h2>2. oran matrah</th><th scope="col" class="r" data-h2k>2. oran KDV</th><th scope="col" class="r">Sağlama</th></tr></thead>
      <tbody data-toplu-body>
      <?php foreach ($toplu['rows'] ?? [] as $r): ?>
        <?php if (isset($r['hata'])): ?>
          <tr><td><?= (int) $r['no'] ?></td><td colspan="7" class="err-text"><?= e($r['hata']) ?> <small class="muted">(<?= e($r['ham']) ?>)</small></td></tr>
        <?php else: $s = $r['s']; ?>
          <tr><td><?= (int) $r['no'] ?></td><td class="r"><?= tl($r['M']) ?></td><td class="r"><?= tl($r['K']) ?></td><td class="r"><?= tl($s['rows'][0]['matrah']) ?></td><td class="r"><?= tl($s['rows'][0]['kdv']) ?></td><td class="r"><?= tl($s['rows'][1]['matrah']) ?></td><td class="r"><?= tl($s['rows'][1]['kdv']) ?></td><td class="r">0,00</td></tr>
        <?php endif; ?>
      <?php endforeach; ?>
      </tbody>
      <tfoot data-toplu-foot>
        <?php if ($toplu): $t = $toplu['top']; ?><tr class="total"><td>Toplam</td><td class="r"><?= tl($t['M']) ?></td><td class="r"><?= tl($t['K']) ?></td><td class="r"><?= tl($t['m1']) ?></td><td class="r"><?= tl($t['k1']) ?></td><td class="r"><?= tl($t['m2']) ?></td><td class="r"><?= tl($t['k2']) ?></td><td class="r">0,00</td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kdvmatrah') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kdvmatrah.js')) ?>" defer></script>
<?php $this->end(); ?>
