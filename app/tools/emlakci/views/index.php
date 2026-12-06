<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Emlakci\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="emlakci-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$gizle = static fn (string $v): string => $in['yontem'] === $v ? '' : ' hidden';
$r = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$p = $params;
$kira = $in['islem'] === 'kira';
?>
<div class="tool-layout" data-emlakci>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="emlakci-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="emlakci-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="em-islem-lbl">İşlem</legend>
      <div class="seg" role="radiogroup" aria-labelledby="em-islem-lbl">
        <label><input type="radio" name="islem" value="satis"<?= $chk('islem', 'satis') ?>><span>Satış</span></label>
        <label><input type="radio" name="islem" value="kira"<?= $chk('islem', 'kira') ?>><span>Kiralama</span></label>
      </div>
    </fieldset>
    <label class="fld"><span data-o="bedelEtiket"><?= $kira ? 'Aylık kira (KDV hariç)' : 'Satış bedeli (KDV hariç)' ?></span>
      <span class="input-suffix"><input type="text" name="bedel" inputmode="decimal" autocomplete="off" value="<?= e($in['bedel']) ?>" placeholder="Örn. 5.000.000" aria-required="true"<?= $inv('bedel') ?>><b>TL</b></span>
    </label>
    <fieldset>
      <legend id="em-yontem-lbl">Hizmet bedeli</legend>
      <div class="seg" role="radiogroup" aria-labelledby="em-yontem-lbl">
        <?php foreach (Calculator::YONTEMLER as $k => $ad): ?><label><input type="radio" name="yontem" value="<?= e($k) ?>"<?= $chk('yontem', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
      <small>Yasal azami: satışta bedelin %<?= e(ekli(Num::format($p['emlak_komisyon_satis_azami']), 'si')) ?>, kiralamada <?= e(Num::format($p['emlak_komisyon_kira_azami_ay'])) ?> aylık kira (KDV hariç).</small>
    </fieldset>
    <label class="fld" data-yontem="oran"<?= $gizle('oran') ?>><span>Anlaşılan oran (bedelin yüzdesi)</span>
      <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 2"<?= $inv('oran') ?>><b>%</b></span>
    </label>
    <label class="fld" data-yontem="tutar"<?= $gizle('tutar') ?>><span>Anlaşılan hizmet bedeli (KDV hariç)</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 60.000"<?= $inv('tutar') ?>><b>TL</b></span>
    </label>
    <div class="fld-row">
      <label class="fld"><span data-o="payEtiket"><?= $kira ? 'Kiracının payı' : 'Alıcının payı' ?></span>
        <span class="input-suffix"><input type="text" name="alici_pay" inputmode="decimal" autocomplete="off" value="<?= e($in['alici_pay']) ?>"<?= $inv('alici_pay') ?>><b>%</b></span>
        <small>Aksi kararlaştırılmadıkça %50.</small>
      </label>
      <label class="fld"><span>KDV oranı</span>
        <select name="kdv"<?= $inv('kdv') ?>>
          <?php foreach (Calculator::kdvOranlari() as $o): ?><option value="<?= e((string) $o) ?>"<?= Num::parse($in['kdv']) === (float) $o ? ' selected' : '' ?>><?= $o == 0 ? '%0 / KDV yok' : '%' . e(Num::format((float) $o)) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Komisyonu hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Hizmet bedeli (KDV dahil)</span><b data-o="toplam"><?= $r ? e($tlx($r['toplam'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="emlakci-sonuc">
        <caption class="sr-only">Hizmet bedeli dökümü</caption>
        <tbody>
          <tr><td>Yasal azami bedel (KDV hariç)</td><td class="r" data-o="azami_bedel"><?= $tlx($r['azami_bedel'] ?? null) ?></td></tr>
          <tr><td>Anlaşılan bedel</td><td class="r" data-o="istenen_bedel"><?= $tlx($r['istenen_bedel'] ?? null) ?></td></tr>
          <tr><td>Uygulanan hizmet bedeli (KDV hariç)</td><td class="r" data-o="hizmet_bedeli"><?= $tlx($r['hizmet_bedeli'] ?? null) ?></td></tr>
          <tr><td>Bedelin işlem tutarına oranı</td><td class="r" data-o="uygulanan_oran"><?= $r ? '%' . e(Num::format($r['uygulanan_oran'], 4)) : '—' ?></td></tr>
          <tr><td>KDV</td><td class="r" data-o="kdv_tutari"><?= $tlx($r['kdv_tutari'] ?? null) ?></td></tr>
          <tr class="total"><td>Toplam (KDV dahil)</td><td class="r" data-o="toplam2"><?= $tlx($r['toplam'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <h3 class="kayit-h">Taraflara düşen pay</h3>
    <div class="table-wrap">
      <table class="tbl" id="emlakci-pay">
        <caption class="sr-only">Taraf başına hizmet bedeli</caption>
        <thead><tr><th>Taraf</th><th class="r">Bedel</th><th class="r">KDV</th><th class="r">Toplam</th></tr></thead>
        <tbody>
          <tr><td data-o="aliciAd"><?= $kira ? 'Kiracı' : 'Alıcı' ?></td><td class="r" data-o="alici_bedel"><?= $tlx($r['alici_bedel'] ?? null) ?></td><td class="r" data-o="alici_kdv"><?= $tlx($r['alici_kdv'] ?? null) ?></td><td class="r" data-o="alici_toplam"><?= $tlx($r['alici_toplam'] ?? null) ?></td></tr>
          <tr><td data-o="saticiAd"><?= $kira ? 'Kiraya veren' : 'Satıcı' ?></td><td class="r" data-o="satici_bedel"><?= $tlx($r['satici_bedel'] ?? null) ?></td><td class="r" data-o="satici_kdv"><?= $tlx($r['satici_kdv'] ?? null) ?></td><td class="r" data-o="satici_toplam"><?= $tlx($r['satici_toplam'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Bilgilendirme amaçlıdır. Sınırlar azamidir; daha düşük bedel serbestçe kararlaştırılabilir. <?= e((string) App\Core\Tax::period()) ?> parametreleri: satışta %<?= e(Num::format($p['emlak_komisyon_satis_azami'])) ?>, kiralamada <?= e(Num::format($p['emlak_komisyon_kira_azami_ay'])) ?> aylık kira (Taşınmaz Ticareti Hakkında Yönetmelik md. 20).</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('emlakci') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/emlakci.js')) ?>" defer></script>
<?php $this->end(); ?>
