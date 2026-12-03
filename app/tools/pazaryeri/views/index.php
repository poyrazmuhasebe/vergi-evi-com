<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Pazaryeri\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="pazaryeri-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$r = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$pct = static fn (?float $n): string => $n === null ? '—' : '%' . tl($n);
$gizle = static fn (string $k, string $v): string => $in[$k] === $v ? '' : ' hidden';
$kdvliGizle = $in['satici'] === 'muaf' ? ' hidden' : '';
$secim = static function (string $ad, array $liste, string $deger, bool $sifir) use ($inv): string {
    $h = '<select name="' . e($ad) . '"' . $inv($ad) . '>';
    foreach ($liste as $o) {
        $h .= '<option value="' . e((string) $o) . '"' . (Num::parse($deger) === (float) $o ? ' selected' : '') . '>' . ($o == 0 && $sifir ? '%0 / KDV yok' : '%' . e(Num::format((float) $o))) . '</option>';
    }
    return $h . '</select>';
};
$p = $params;
?>
<div class="tool-layout" data-pazaryeri>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="pazaryeri-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="pazaryeri-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="py-kip-lbl">Ne hesaplansın?</legend>
      <div class="seg" role="radiogroup" aria-labelledby="py-kip-lbl">
        <label><input type="radio" name="kip" value="kar"<?= $chk('kip', 'kar') ?>><span>Satış fiyatından kâr</span></label>
        <label><input type="radio" name="kip" value="fiyat"<?= $chk('kip', 'fiyat') ?>><span>Hedef kârdan fiyat</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Satıcı</span>
      <select name="satici">
        <?php foreach (Calculator::SATICILAR as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['satici'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select>
      <small>E-ticaret stopajı (%<?= e(Num::format($p['eticaret_stopaj_orani'])) ?>) yalnız gerçek usul ve şirket satıcılardan kesilir.</small>
    </label>
    <div class="fld-row">
      <label class="fld" data-only="kar"<?= $gizle('kip', 'kar') ?>><span>Satış fiyatı (KDV dahil)</span>
        <span class="input-suffix"><input type="text" name="satis" inputmode="decimal" autocomplete="off" value="<?= e($in['satis']) ?>" placeholder="Örn. 1.200,00"<?= $inv('satis') ?>><b>TL</b></span>
      </label>
      <label class="fld" data-only="fiyat"<?= $gizle('kip', 'fiyat') ?>><span>Hedef</span>
        <span class="input-suffix"><input type="text" name="hedef" inputmode="decimal" autocomplete="off" value="<?= e($in['hedef']) ?>" placeholder="Örn. 160"<?= $inv('hedef') ?>><b data-o="hedefEk"><?= $in['hedef_tur'] === 'marj' ? '%' : 'TL' ?></b></span>
      </label>
      <label class="fld" data-kdvli<?= $kdvliGizle ?>><span>Satış KDV oranı</span>
        <?= $secim('satis_kdv', Calculator::satisKdvleri(), $in['satis_kdv'], false) ?>
      </label>
    </div>
    <fieldset data-only="fiyat"<?= $gizle('kip', 'fiyat') ?>>
      <legend id="py-hedef-lbl">Hedef türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="py-hedef-lbl">
        <label><input type="radio" name="hedef_tur" value="tutar"<?= $chk('hedef_tur', 'tutar') ?>><span>Birim kâr (TL)</span></label>
        <label><input type="radio" name="hedef_tur" value="marj"<?= $chk('hedef_tur', 'marj') ?>><span>Kâr marjı (%)</span></label>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Ürün alış maliyeti</span>
        <span class="input-suffix"><input type="text" name="alis" inputmode="decimal" autocomplete="off" value="<?= e($in['alis']) ?>" placeholder="Örn. 600,00" aria-required="true"<?= $inv('alis') ?>><b>TL</b></span>
      </label>
      <label class="fld"><span>Alış KDV oranı</span>
        <?= $secim('alis_kdv', Calculator::giderKdvleri(), $in['alis_kdv'], true) ?>
      </label>
    </div>
    <fieldset>
      <legend id="py-alis-lbl">Alış tutarı</legend>
      <div class="seg" role="radiogroup" aria-labelledby="py-alis-lbl">
        <label><input type="radio" name="alis_kdv_durumu" value="haric"<?= $chk('alis_kdv_durumu', 'haric') ?>><span>KDV hariç</span></label>
        <label><input type="radio" name="alis_kdv_durumu" value="dahil"<?= $chk('alis_kdv_durumu', 'dahil') ?>><span>KDV dahil</span></label>
      </div>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Komisyon oranı</span>
        <span class="input-suffix"><input type="text" name="komisyon" inputmode="decimal" autocomplete="off" value="<?= e($in['komisyon']) ?>" placeholder="Örn. 15" aria-required="true"<?= $inv('komisyon') ?>><b>%</b></span>
        <small>Kategori ve sözleşmenize göre; platformun güncel tarifesinden alın.</small>
      </label>
      <label class="fld"><span>Komisyonun tabanı</span>
        <select name="komisyon_baz">
          <option value="dahil"<?= $in['komisyon_baz'] === 'dahil' ? ' selected' : '' ?>>KDV dahil satış fiyatı</option>
          <option value="haric"<?= $in['komisyon_baz'] === 'haric' ? ' selected' : '' ?>>KDV hariç satış</option>
        </select>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Kargo (KDV hariç)</span>
        <span class="input-suffix"><input type="text" name="kargo" inputmode="decimal" autocomplete="off" value="<?= e($in['kargo']) ?>" placeholder="0"<?= $inv('kargo') ?>><b>TL</b></span>
      </label>
      <label class="fld"><span>Hizmet / işlem bedeli (KDV hariç)</span>
        <span class="input-suffix"><input type="text" name="hizmet" inputmode="decimal" autocomplete="off" value="<?= e($in['hizmet']) ?>" placeholder="0"<?= $inv('hizmet') ?>><b>TL</b></span>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Diğer gider (reklam, ambalaj; KDV hariç)</span>
        <span class="input-suffix"><input type="text" name="diger" inputmode="decimal" autocomplete="off" value="<?= e($in['diger']) ?>" placeholder="0"<?= $inv('diger') ?>><b>TL</b></span>
      </label>
      <label class="fld"><span>Diğer gider KDV oranı</span>
        <?= $secim('diger_kdv', Calculator::giderKdvleri(), $in['diger_kdv'], true) ?>
      </label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Kârı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="anaEtiket"><?= $in['kip'] === 'fiyat' ? 'Satış fiyatı (KDV dahil)' : 'Birim kâr' ?></span><b data-o="ana"><?= $r ? e($in['kip'] === 'fiyat' ? $tlx($r['satis_fiyati']) : $tlx($r['kar'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="pazaryeri-sonuc">
        <caption class="sr-only">Birim kâr dökümü</caption>
        <tbody>
          <tr><td>Satış fiyatı (KDV dahil)</td><td class="r" data-o="satis_fiyati"><?= $tlx($r['satis_fiyati'] ?? null) ?></td></tr>
          <tr data-kdvli<?= $kdvliGizle ?>><td>Satış KDV'si</td><td class="r" data-o="satis_kdv_tutari"><?= $tlx($r['satis_kdv_tutari'] ?? null) ?></td></tr>
          <tr><td>KDV hariç satış</td><td class="r" data-o="satis_matrahi"><?= $tlx($r['satis_matrahi'] ?? null) ?></td></tr>
          <tr><td>Alış maliyeti (KDV hariç)</td><td class="r" data-o="alis_haric"><?= $tlx($r['alis_haric'] ?? null) ?></td></tr>
          <tr><td>Komisyon</td><td class="r" data-o="komisyon_tutari"><?= $tlx($r['komisyon_tutari'] ?? null) ?></td></tr>
          <tr><td>Toplam gider</td><td class="r" data-o="toplam_gider"><?= $tlx($r['toplam_gider'] ?? null) ?></td></tr>
          <tr class="total"><td>Birim kâr (vergi öncesi)</td><td class="r" data-o="kar"><?= $tlx($r['kar'] ?? null) ?></td></tr>
          <tr><td>Kâr marjı (satışa göre)</td><td class="r" data-o="kar_marji"><?= $pct($r['kar_marji'] ?? null) ?></td></tr>
          <tr><td>Maliyet üzerine kâr</td><td class="r" data-o="maliyet_uzeri"><?= $pct($r['maliyet_uzeri'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <h3 class="kayit-h">KDV, stopaj ve nakit</h3>
    <div class="table-wrap">
      <table class="tbl" id="pazaryeri-kdv">
        <caption class="sr-only">KDV, stopaj ve hesaba geçen tutar</caption>
        <tbody>
          <tr><td>Alış KDV'si</td><td class="r" data-o="alis_kdv_tutari"><?= $tlx($r['alis_kdv_tutari'] ?? null) ?></td></tr>
          <tr><td>Komisyon KDV'si</td><td class="r" data-o="komisyon_kdv"><?= $tlx($r['komisyon_kdv'] ?? null) ?></td></tr>
          <tr><td>Kargo, hizmet ve diğer gider KDV'si</td><td class="r" data-o="gider_kdv"><?= $r ? $tlx($r['kargo_kdv'] + $r['hizmet_kdv'] + $r['diger_kdv_tutari']) : '—' ?></td></tr>
          <tr data-kdvli<?= $kdvliGizle ?>><td>Ödenecek KDV payı</td><td class="r" data-o="odenecek_kdv"><?= $tlx($r['odenecek_kdv'] ?? null) ?></td></tr>
          <tr><td>E-ticaret stopajı (mahsup edilir)</td><td class="r" data-o="stopaj"><?= $tlx($r['stopaj'] ?? null) ?></td></tr>
          <tr class="total"><td>Hesaba geçen tutar</td><td class="r" data-o="hesaba_gecen"><?= $tlx($r['hesaba_gecen'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Bilgilendirme amaçlıdır. Komisyon, kargo ve hizmet bedelleri platforma, kategoriye ve sözleşmeye göre değişir. Hesaba geçen tutar, kargo ve hizmet bedelinin platformca kesildiği varsayımıyla bulunur. <?= e((string) App\Core\Tax::period()) ?> parametreleri: e-ticaret stopajı %<?= e(Num::format($p['eticaret_stopaj_orani'])) ?>, genel KDV %<?= e(Num::format($p['kdv_genel'])) ?>.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('pazaryeri') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/pazaryeri.js')) ?>" defer></script>
<?php $this->end(); ?>
