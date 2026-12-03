<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Kdvbeyan\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$ha = (array) $hataAlan;
$inv = static fn (string $n): string => $hata && in_array($n, $ha, true) ? ' aria-invalid="true" aria-describedby="kdvbeyan-hata"' : '';
$s = $sonuc;
$oranAd = static fn (float $o): string => '%' . Num::format($o, 2);
$tlx = static fn (float $n): string => tl($n) . "\u{00A0}TL";
// Özet tablo satırları: [etiket, matrah|null, kdv, toplam satırı mı] — JS (kdvbeyan.js) aynı satırları üretir
$satirlar = [];
if ($s) {
    foreach ($s['satirlar'] as $r) {
        if ($r['matrah'] != 0) {
            $satirlar[] = [$oranAd($r['oran']) . ' oranlı işlemler', $r['matrah'], $r['kdv'], false];
        }
    }
    foreach ($s['tevkifatSatirlari'] as $r) {
        $satirlar[] = [$oranAd($r['oran']) . ', ' . (int) $r['pay'] . '/10 tevkifatlı satış (KDV ' . tl($r['kdv']) . ' − tevkif ' . tl($r['tevkif']) . ')', $r['matrah'], $r['beyan'], false];
    }
    $satirlar[] = ['Matrah toplamı ve hesaplanan KDV', $s['matrahToplami'], $s['hesaplanan'], true];
    if ($s['tek']['ilave'] > 0) {
        $satirlar[] = ['İlave edilecek KDV', null, $s['tek']['ilave'], false];
    }
    $satirlar[] = ['Toplam KDV', null, $s['toplamKdv'], true];
    foreach (['devreden', 'indirilecek', 'sorumlu', 'ithalat', 'diger'] as $k) {
        if ($s['tek'][$k] > 0) {
            $satirlar[] = [Calculator::ALANLAR[$k], null, $s['tek'][$k], false];
        }
    }
    $satirlar[] = ['İndirimler toplamı', null, $s['indirimler'], true];
    $satirlar[] = ['Bu dönemde ödenecek KDV', null, $s['odenecek'], true];
    $satirlar[] = ['Sonraki döneme devreden KDV', null, $s['devredenSonraki'], true];
    if ($s['tevkifEdilen'] > 0) {
        $satirlar[] = ['Alıcının tevkif edeceği KDV (bilgi, 2 No.lu)', null, $s['tevkifEdilen'], false];
    }
}
$fld = static function (string $ad, string $etiket, string $ipucu = '') use ($in, $inv): string {
    return '<label class="fld"><span>' . e($etiket) . '</span><span class="input-suffix"><input type="text" name="' . e($ad) . '" inputmode="decimal" autocomplete="off" value="'
        . e($in[$ad]) . '" placeholder="0,00"' . $inv($ad) . '><b>TL</b></span>' . ($ipucu !== '' ? '<small>' . e($ipucu) . '</small>' : '') . '</label>';
};
?>
<div class="tool-layout" data-kdvbeyan>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="kdvbeyan-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kdvbeyan-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend>Tevkifat uygulanmayan satışlar (KDV hariç matrah)</legend>
      <div class="fld-row">
        <?php foreach ($oranlar as $o): $ad = Calculator::alanAdi($o); ?>
        <label class="fld"><span><?= e($oranAd($o)) ?> matrah</span><span class="input-suffix"><input type="text" name="<?= e($ad) ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['m'][$ad]) ?>" placeholder="0,00" data-matrah<?= $inv('matrah') ?>><b>TL</b></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <details class="adv"<?= array_filter($in['tm'], static fn (string $v): bool => $v !== '') || array_intersect(['tm', 'to', 'tp'], $ha) ? ' open' : '' ?>>
      <summary>Kısmi tevkifatlı satışlar</summary>
      <div class="table-wrap" tabindex="0" role="group" aria-label="Kısmi tevkifatlı satışlar">
        <table class="tbl tbl-giris">
          <thead><tr><th scope="col">Matrah (KDV hariç)</th><th scope="col">KDV oranı</th><th scope="col">Tevkifat oranı</th></tr></thead>
          <tbody>
          <?php for ($i = 0; $i < Calculator::SATIR; $i++): ?>
            <tr>
              <td data-label="Matrah"><input type="text" name="tm[]" inputmode="decimal" autocomplete="off" value="<?= e($in['tm'][$i]) ?>" placeholder="0,00" aria-label="<?= $i + 1 ?>. satır matrah"<?= $inv('tm') ?>></td>
              <td data-label="KDV oranı"><select name="to[]" aria-label="<?= $i + 1 ?>. satır KDV oranı"<?= $inv('to') ?>>
                <?php $secili = $in['to'][$i] !== '' ? Num::parse($in['to'][$i]) : (float) end($oranlar); foreach ($oranlar as $o): ?><option value="<?= e(Num::format($o, 2)) ?>"<?= $secili === (float) $o ? ' selected' : '' ?>><?= e($oranAd($o)) ?></option><?php endforeach; ?>
              </select></td>
              <td data-label="Tevkifat oranı"><select name="tp[]" aria-label="<?= $i + 1 ?>. satır tevkifat oranı"<?= $inv('tp') ?>>
                <?php $sp = $in['tp'][$i] !== '' ? $in['tp'][$i] : '5'; foreach ([2, 3, 4, 5, 7, 9, 10] as $p): ?><option value="<?= $p ?>"<?= $sp === (string) $p ? ' selected' : '' ?>><?= $p ?>/10</option><?php endforeach; ?>
              </select></td>
            </tr>
          <?php endfor; ?>
          </tbody>
        </table>
      </div>
      <small class="muted">Tevkifat oranı iş türüne göre belirlenir (yapım işi 4/10, temizlik ve özel güvenlik 9/10 gibi); bilmiyorsanız KDV tevkifatı aracından bakın. Satıcı yalnız tevkif edilmeyen kısmı beyan eder.</small>
    </details>
    <?= $fld('ilave', 'İlave edilecek KDV', 'Düzeltme ve indirim iptali gibi tutarlar; isteğe bağlı.') ?>
    <fieldset>
      <legend>İndirimler</legend>
      <?= $fld('devreden', 'Önceki dönemden devreden KDV') ?>
      <?= $fld('indirilecek', 'Bu döneme ait indirilecek KDV', 'Yurt içi alımlarda faturada gösterilen KDV; tevkifatlı alımda yalnız satıcıya ödenen kısım.') ?>
      <?= $fld('sorumlu', 'Sorumlu sıfatıyla ödenen KDV (2 No.lu)', 'Tevkifatlı alımlarda 2 No.lu beyannameyle beyan edilip ödenen KDV.') ?>
      <?= $fld('ithalat', 'İthalatta ödenen KDV', 'Gümrükte ödenen KDV; indirilecek KDV alanına da yazdıysanız burada tekrar girmeyin.') ?>
      <?= $fld('diger', 'Diğer indirimler') ?>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">KDV'yi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="baslik"><?= $s && $s['devredenSonraki'] > 0 ? 'Sonraki döneme devreden KDV' : 'Bu dönemde ödenecek KDV' ?></span><b data-o="ana"><?= $s ? e($tlx($s['devredenSonraki'] > 0 ? $s['devredenSonraki'] : $s['odenecek'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="kdvbeyan-sonuc">
        <caption class="sr-only">KDV beyannamesi özeti</caption>
        <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Matrah</th><th scope="col" class="r">KDV</th></tr></thead>
        <tbody data-o="ozet"><?php foreach ($satirlar as [$etiket, $matrah, $kdv, $top]): ?><tr<?= $top ? ' class="total"' : '' ?>><td><?= e($etiket) ?></td><td class="r"><?= $matrah === null ? '' : e($tlx($matrah)) ?></td><td class="r"><?= e($tlx($kdv)) ?></td></tr><?php endforeach; ?><?php if (!$s): ?><tr><td colspan="3">Matrah ve indirim tutarlarını girin.</td></tr><?php endif; ?></tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kdvbeyan-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-warning" data-o="sinir"<?= $s && $s['sinirAlti'] > 0 ? '' : ' hidden' ?>>Tevkifatlı satırlardan <span data-o="sinirSayi"><?= $s ? (int) $s['sinirAlti'] : 0 ?></span> tanesinde KDV dahil tutar <?= e(tl($altSinir)) ?> TL'yi aşmıyor: bu işlemlerde kısmi tevkifat uygulanmaz, KDV'nin tamamı satıcı tarafından beyan edilir. Hesap girdiğiniz satıra göre yapıldı.</div>
    <div class="alert alert-info" data-o="sorumluNot"<?= $s && $s['tek']['sorumlu'] > 0 ? '' : ' hidden' ?>>2 No.lu beyannamedeki KDV, 1 No.lu beyanname verilmeden önce ödenmiş olmalıdır; ödenmemişse e-Beyanname indirime izin vermez.</div>
    <div class="alert alert-info" data-o="ithalatNot"<?= $s && $s['tek']['ithalat'] > 0 && $s['tek']['indirilecek'] > 0 ? '' : ' hidden' ?>>İthalatta ödenen KDV'yi indirilecek KDV alanına da yazdıysanız iki kez indirilmiş olur; tutarı yalnız bir alanda gösterin.</div>
    <p class="result-note">Satır bazında kuruşa yuvarlanır. KDV oranları: <?= e(implode(', ', array_map($oranAd, $oranlar))) ?> (KDVK md. 28). Tahmini hesaptır; iade, kısmi istisna ve indirim koşulları (belge, süre, KDVK 30) denetlenmez. Bilgilendirme amaçlıdır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['kdvtevkifat_alt_sinir']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="kdvbeyan-js"><?= json_encode(['ALANLAR' => Calculator::ALANLAR, 'MESAJ' => Calculator::MESAJ, 'HATA_ALAN' => Calculator::HATA_ALAN, 'SATIR' => Calculator::SATIR], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kdvbeyan') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kdvbeyan.js')) ?>" defer></script>
<?php $this->end(); ?>
