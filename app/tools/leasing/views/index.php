<?php
/** @var App\Core\View $this */
use App\Core\Formul\Arac;
use App\Core\Num;
use App\Tools\Leasing\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="leasing-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$T = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$kdvSec = Calculator::kdvSecenekleri();
$opt = static function (string $sec) use ($kdvSec): string {
    $h = '';
    foreach ($kdvSec as $o) {
        $v = (string) $o;
        $h .= '<option value="' . e($v) . '"' . ($sec === $v ? ' selected' : '') . '>%' . e(Num::format((float) $o, 2)) . '</option>';
    }
    return $h;
};
$tlKutu = static fn (string $ad, string $ph, string $ek = '') => '<span class="input-suffix"><input type="text" name="' . $ad . '" inputmode="decimal" autocomplete="off" value="' . e($in[$ad]) . '" placeholder="' . e($ph) . '"' . $inv($ad) . $ek . '><b>TL</b></span>';
$ana = static function (?array $s) use ($T): string {
    if (!$s) {
        return '—';
    }
    if ($s['fark'] == 0) {
        return 'Eşit maliyet';
    }
    return ($s['fark'] > 0 ? 'Leasing' : 'Kredi') . ' ' . $T(abs($s['fark'])) . ' ucuz';
};
$bicim = static fn (mixed $v, string $k): string => $k === 'ay' ? (string) (int) $v : tl((float) $v) . ' TL';
?>
<div class="tool-layout" data-leasing>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="leasing-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="leasing-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>Varlık bedeli (KDV hariç)</span><?= $tlKutu('bedel', 'Örn. 1.000.000') ?></label>
      <label class="fld"><span>Varlığın KDV oranı</span><select name="kdv"<?= $inv('kdv') ?>><?= $opt($in['kdv']) ?></select></label>
    </div>
    <fieldset>
      <legend id="ls-kredi-lbl">Banka kredisi</legend>
      <div class="seg" role="radiogroup" aria-labelledby="ls-kredi-lbl">
        <?php foreach (Calculator::KREDI_TURLERI as $k => $ad): ?><label><input type="radio" name="kredi_tur" value="<?= e($k) ?>"<?= $chk('kredi_tur', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Aylık faiz oranı</span>
        <span class="input-suffix"><input type="text" name="faiz" inputmode="decimal" autocomplete="off" value="<?= e($in['faiz']) ?>" placeholder="Örn. 3,5"<?= $inv('faiz') ?>><b>%</b></span></label>
      <label class="fld"><span>Vade (kredi ve leasing)</span>
        <span class="input-suffix"><input type="text" name="vade" inputmode="numeric" autocomplete="off" value="<?= e($in['vade']) ?>" placeholder="Örn. 24"<?= $inv('vade') ?>><b>ay</b></span></label>
      <label class="fld"><span>Tahsis ücreti (BSMV hariç)</span><?= $tlKutu('tahsis', 'Örn. 5.000') ?></label>
    </div>
    <fieldset>
      <legend>Leasing teklifi</legend>
      <div class="fld-row">
        <label class="fld"><span>Aylık kira (KDV hariç)</span><?= $tlKutu('kira', 'Örn. 60.000') ?></label>
        <label class="fld"><span>Kiranın KDV oranı</span><select name="leasing_kdv"<?= $inv('leasing_kdv') ?>><?= $opt($in['leasing_kdv']) ?></select>
          <small>Kiralanan malın oranı; teşvik belgeli makinede indirimli oran olabilir.</small></label>
      </div>
      <div class="fld-row">
        <label class="fld"><span>Peşinat (KDV hariç)</span><?= $tlKutu('pesinat', 'Boş: yok') ?></label>
        <label class="fld"><span>Dosya masrafı (KDV hariç)</span><?= $tlKutu('dosya', 'Boş: yok') ?></label>
        <label class="fld"><span>Satın alma opsiyonu</span><?= $tlKutu('opsiyon', 'Boş: yok') ?></label>
      </div>
    </fieldset>
    <label class="fld"><span>Aylık iskonto oranı (paranın alternatif getirisi)</span>
      <span class="input-suffix"><input type="text" name="iskonto" inputmode="decimal" autocomplete="off" value="<?= e($in['iskonto']) ?>" placeholder="Örn. 3"<?= $inv('iskonto') ?>><b>%</b></span></label>
    <fieldset>
      <legend id="ls-kdv-lbl">Ödenen KDV</legend>
      <div class="seg" role="radiogroup" aria-labelledby="ls-kdv-lbl">
        <label><input type="radio" name="kdv_indirim" value="1"<?= $chk('kdv_indirim', '1') ?>><span>Ertesi ay indirilir</span></label>
        <label><input type="radio" name="kdv_indirim" value="0"<?= $chk('kdv_indirim', '0') ?>><span>İndirilemez (maliyet)</span></label>
      </div>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">Karşılaştır</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Net bugünkü değere göre</span><b data-o="ana"><?= e($ana($s)) ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="leasing-sonuc">
        <caption class="sr-only">Leasing ve kredi karşılaştırması</caption>
        <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Kredi</th><th scope="col" class="r">Leasing</th></tr></thead>
        <tbody>
          <tr class="total"><td>Net bugünkü değer</td><td class="r" data-o="krediNbd"><?= e($T($s['krediNbd'] ?? null)) ?></td><td class="r" data-o="leasingNbd"><?= e($T($s['leasingNbd'] ?? null)) ?></td></tr>
          <tr><td>Toplam net nakit çıkışı</td><td class="r" data-o="krediNakit"><?= e($T($s['krediNakit'] ?? null)) ?></td><td class="r" data-o="leasingNakit"><?= e($T($s['leasingNakit'] ?? null)) ?></td></tr>
          <tr><td>Aylık ödeme (KDV hariç)</td><td class="r" data-o="taksit"><?= e($T($s['taksit'] ?? null)) ?></td><td class="r" data-o="kira"><?= $s ? e($T(Num::parse($in['kira']))) : '—' ?></td></tr>
          <tr><td>Taksitler / kiralar toplamı</td><td class="r" data-o="krediToplamTaksit"><?= e($T($s['krediToplamTaksit'] ?? null)) ?></td><td class="r" data-o="leasingToplamKira"><?= e($T($s['leasingToplamKira'] ?? null)) ?></td></tr>
          <tr><td>Ödenen KDV</td><td class="r" data-o="krediKdv"><?= e($T($s['krediKdv'] ?? null)) ?></td><td class="r" data-o="leasingKdv"><?= e($T($s['leasingKdv'] ?? null)) ?></td></tr>
          <tr><td>Faiz</td><td class="r" data-o="krediFaiz"><?= e($T($s['krediFaiz'] ?? null)) ?></td><td class="r">Kiraya dahil</td></tr>
          <tr><td>BSMV / KKDF</td><td class="r" data-o="krediVergi"><?= $s ? e($T($s['krediBsmv']) . ' / ' . $T($s['krediKkdf'])) : '—' ?></td><td class="r">—</td></tr>
          <tr><td>Tahsis ücreti (BSMV dahil<span data-o="tahsisOran"><?= $s ? ', %' . e(Num::format($s['tahsisBsmvOrani'], 2)) : '' ?></span>)</td><td class="r" data-o="tahsisOdenen"><?= e($T($s['tahsisOdenen'] ?? null)) ?></td><td class="r">—</td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#leasing-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-warning" data-kiraaz<?= $s && $s['kiraAz'] ? '' : ' hidden' ?>>Leasing ödemelerinin toplamı (peşinat + kiralar + opsiyon) varlık bedelinden az; teklifteki kira tutarını ve vadeyi kontrol edin.</div>
    <p class="result-note" data-o="not"><?= $s ? e('Kredi: vergili aylık oran %' . Num::format($s['vergiliOran'], 4) . ' (KKDF %' . Num::format($s['kkdfOrani'], 2) . ', BSMV %' . Num::format($s['bsmvOrani'], 2) . '). ') : '' ?>Nakit çıkışları aylık iskonto oranıyla bugüne indirgenir; düşük net bugünkü değer daha ucuzdur. Amortisman iki yolda da aynı kabul edilir, vergi kalkanı dahil değildir. Bilgilendirme amaçlıdır.</p>
  </section>
</div>

<section class="plan-wrap" data-akis-wrap<?= $s ? '' : ' hidden' ?>>
  <h2>Aylık nakit akışı</h2>
  <p class="muted">Ay 0 peşin ödemelerdir; KDV indirimi seçiliyse ödenen KDV ertesi ay eksi olarak görünür.</p>
  <div class="table-wrap" tabindex="0" aria-label="Aylık nakit akışı tablosu, yatay kaydırılabilir" data-akis>
    <?= $s ? Arac::planTablosu(Calculator::plan($s['rows']), ['ay' => 'Ay', 'kredi' => 'Kredi nakit çıkışı', 'leasing' => 'Leasing nakit çıkışı'], $bicim) : '' ?>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= Arac::istemciBlogu('leasing') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/leasing.js')) ?>" defer></script>
<?php $this->end(); ?>
