<?php
/** @var App\Core\View $this */
use App\Tools\Stopaj\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$f = static fn (float $n): string => App\Core\Num::format($n, 2);
$hataAlan = [];
foreach ($hata ? Calculator::HATA_ALAN : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Tutarı ve oranı'
            ? array_values(array_filter($a, static fn (string $n): bool => ($x = App\Core\Num::parse($in[$n])) === null || is_nan($x)))
            : $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="stopaj-hata"' : '';
$turBilgi = Calculator::TURLER[$in['tur']] ?? Calculator::TURLER['smm'];
$kdvUygun = $turBilgi[2];
$anaEtiket = $in['yon'] === 'net' ? 'Brüt tutar (stopaj dahil)' : 'Alıcıya ödenecek net tutar';
$tlv = static fn (?array $r, string $k): string => $hata ? '—' : tl($r[$k] ?? 0) . ' TL';
$oranGoster = $v['oran'] ?? ($in['tur'] === 'diger' ? App\Core\Num::parse($in['oran']) : ($oranlar[$in['tur']] ?? null));
$oranTxt = $oranGoster !== null && is_finite($oranGoster) ? '%' . $f($oranGoster) : '—';
$kdvGoster = $v !== null && $v['kdvOrani'] > 0;
?>
<div class="tool-layout" data-stopaj>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="stopaj-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="stopaj-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="stopaj-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Ödeme türü</span>
      <select name="tur"<?= $inv('tur') ?>>
        <?php foreach (Calculator::TURLER as $k => $t): ?>
          <option value="<?= e($k) ?>" <?= $in['tur'] === $k ? 'selected' : '' ?>><?= e($t[0]) ?><?= isset($oranlar[$k]) ? ' – %' . e($f($oranlar[$k])) : '' ?></option>
        <?php endforeach; ?>
      </select>
      <small>Mevduat, repo, tahvil faizi gibi vadeye göre değişen oranlar için <a href="/araclar/mevduat-faizi-hesaplama">Mevduat Faizi Hesaplama</a>.</small></label>
    <fieldset>
      <legend id="stopaj-yon-lbl">Bildiğiniz tutar</legend>
      <div class="seg" role="radiogroup" aria-labelledby="stopaj-yon-lbl"<?= $inv('yon') ?>>
        <label><input type="radio" name="yon" value="brut" <?= $in['yon'] !== 'net' ? 'checked' : '' ?>><span>Brüt (stopaj dahil)</span></label>
        <label><input type="radio" name="yon" value="net" <?= $in['yon'] === 'net' ? 'checked' : '' ?>><span>Net (ele geçen)</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Tutar</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 10.000,00"<?= $inv('tutar') ?>><b>TL</b></span>
      <small>KDV hariç tutar.</small></label>
    <label class="fld" data-oran-alan<?= $in['tur'] === 'diger' ? '' : ' hidden' ?>><span>Stopaj oranı (yalnız "Diğer" için)</span>
      <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>"<?= $inv('oran') ?>><b>%</b></span>
      <small>Listede olmayan bir ödeme için GVK 94'teki oranı yazın.</small></label>
    <div data-kdv-alan<?= $kdvUygun ? '' : ' hidden' ?>>
      <label class="check"><input type="checkbox" name="kdvli" value="1" <?= $in['kdvli'] ? 'checked' : '' ?>> <span>KDV'li (makbuz veya faturada KDV gösterilecek)</span></label>
      <label class="fld"><span>KDV oranı</span>
        <select name="kdv"<?= $inv('kdv') ?>>
          <?php foreach ($kdvSecenek as $o): ?>
            <option value="<?= e((string) $o) ?>" <?= (string) $o === $in['kdv'] ? 'selected' : '' ?>>%<?= e(str_replace('.', ',', (string) $o)) ?></option>
          <?php endforeach; ?>
        </select>
        <small>Yalnız serbest meslek, kira ve "Diğer" türlerinde. KDV stopaj matrahına girmez.</small></label>
    </div>
    <button class="btn btn-primary btn-block mt-4" type="submit">Stopajı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o-ana-etiket><?= e($anaEtiket) ?></span><b data-o="ana"><?= $tlv($v, $in['yon'] === 'net' ? 'brut' : 'net') ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="stopaj-sonuc">
        <caption class="sr-only">Stopaj hesap sonucu</caption>
        <tbody>
          <tr><td>Brüt tutar (stopaj matrahı)</td><td class="r" data-o="brut"><?= $tlv($v, 'brut') ?></td></tr>
          <tr><td>Gelir vergisi stopajı (<span data-o-oran><?= e($oranTxt) ?></span>)</td><td class="r" data-o="stopaj"><?= $tlv($v, 'stopaj') ?></td></tr>
          <tr class="total"><td>Net tutar (brüt − stopaj)</td><td class="r" data-o="net"><?= $tlv($v, 'net') ?></td></tr>
          <tr data-kdv-satir<?= $kdvGoster ? '' : ' hidden' ?>><td>KDV (<span data-o-kdv-oran>%<?= e($f((float) ($v['kdvOrani'] ?? 0))) ?></span>)</td><td class="r" data-o="kdv"><?= $tlv($v, 'kdv') ?></td></tr>
          <tr class="total" data-kdv-satir<?= $kdvGoster ? '' : ' hidden' ?>><td>Ödenecek toplam (net + KDV)</td><td class="r" data-o="odenecek"><?= $tlv($v, 'odenecek') ?></td></tr>
          <tr><td>Dayanak</td><td class="r" data-o-dayanak><?= e($turBilgi[1]) ?: '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="alert alert-warning mt-4" data-kira-kdv-not<?= $kdvGoster && $in['tur'] === 'kira' ? '' : ' hidden' ?>><?= e(Calculator::KIRA_KDV_NOT) ?></div>
    <div class="alert alert-info mt-4">Stopajı ödemeyi yapan vergi sorumlusu keser ve ödemeyi izleyen ayın 26'sına kadar muhtasar ve prim hizmet beyannamesiyle beyan eder. Ayrıntılı belge hesapları: <a href="/araclar/serbest-meslek-makbuzu-hesaplama">serbest meslek makbuzu</a>, <a href="/araclar/kira-stopaji-hesaplama">kira stopajı</a>, <a href="/araclar/gider-pusulasi-hesaplama">gider pusulası</a>.</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#stopaj-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Oranlar: GVK md. 94, 2009/14592 sayılı BKK ve değişiklikleri (Yıllık Parametreler: stopaj_smm, stopaj_kira, stopaj_oranlar). Formül: stopaj = brüt × oran; brüt = net ÷ (1 − oran); KDV brüt üzerinden. Tutarlar kuruşa yuvarlanır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="stopaj-data"><?= json_encode(['HM' => Calculator::HATA_ALAN, 'oranlar' => $oranlar, 'turler' => Calculator::TURLER, 'kdv' => $kdvSecenek, 'kiraKdvNot' => Calculator::KIRA_KDV_NOT], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['stopaj_oranlar']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('stopaj') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/stopaj.js')) ?>" defer></script>
<?php $this->end(); ?>
