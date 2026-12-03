<?php
/** @var App\Core\View $this */
use App\Tools\Erkenkapama\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$f = static fn (float $n): string => App\Core\Num::format($n, 2);
$hataAlan = [];
foreach ($hata ? Calculator::HATA_ALAN : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Tutarı ve oranı'
            ? array_values(array_filter($a, static fn (string $n): bool => ($x = App\Core\Num::parse($in[$n])) !== null && is_nan($x)))
            : $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="erkenkapama-hata"' : '';
$tlx = static fn (string $k): string => $v ? tl($v[$k]) . ' TL' : '—';
?>
<div class="tool-layout arac-erkenkapama" data-erkenkapama>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="erkenkapama-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="erkenkapama-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="erkenkapama-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="ek-tur-lbl">Kredi türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="ek-tur-lbl"<?= $inv('tur') ?>>
        <label><input type="radio" name="tur" value="tuketici" <?= $in['tur'] !== 'konut' ? 'checked' : '' ?>><span>İhtiyaç / taşıt</span></label>
        <label><input type="radio" name="tur" value="konut" <?= $in['tur'] === 'konut' ? 'checked' : '' ?>><span>Konut</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Kredi tutarı (anapara)</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 200.000,00"<?= $inv('tutar') ?>><b>TL</b></span></label>
    <div class="fld-row">
      <label class="fld"><span>Aylık akdi faiz</span>
        <span class="input-suffix"><input type="text" name="faiz" inputmode="decimal" autocomplete="off" value="<?= e($in['faiz']) ?>" placeholder="Örn. 3,5"<?= $inv('faiz') ?>><b>%</b></span>
        <small>Vergiler hariç oran.</small></label>
      <label class="fld"><span>Vade</span>
        <span class="input-suffix"><input type="text" name="vade" inputmode="numeric" autocomplete="off" value="<?= e($in['vade']) ?>" placeholder="Örn. 36"<?= $inv('vade') ?>><b>ay</b></span></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Ödenen taksit sayısı</span>
        <span class="input-suffix"><input type="text" name="odenen" inputmode="numeric" autocomplete="off" value="<?= e($in['odenen']) ?>" placeholder="Örn. 12"<?= $inv('odenen') ?>><b>adet</b></span></label>
      <label class="fld"><span>Son taksitten bu yana geçen gün</span>
        <span class="input-suffix"><input type="text" name="gun" inputmode="numeric" autocomplete="off" value="<?= e($in['gun']) ?>" placeholder="0"<?= $inv('gun') ?>><b>gün</b></span>
        <small>Taksit gününde kapatıyorsanız 0.</small></label>
    </div>
    <label class="check" data-alan="vergi"><input type="checkbox" name="vergi" value="1" <?= $in['vergi'] === '1' ? 'checked' : '' ?>> <span>KKDF (%<?= e($f($kkdf)) ?>) ve BSMV (%<?= e($f($bsmv)) ?>) taksite dahil</span></label>
    <div data-alan="konut">
      <fieldset class="ekp-fs">
        <legend id="ek-ft-lbl">Faiz türü (konut)</legend>
        <div class="seg" role="radiogroup" aria-labelledby="ek-ft-lbl"<?= $inv('faizturu') ?>>
          <label><input type="radio" name="faizturu" value="sabit" <?= $in['faizturu'] !== 'degisken' ? 'checked' : '' ?>><span>Sabit</span></label>
          <label><input type="radio" name="faizturu" value="degisken" <?= $in['faizturu'] === 'degisken' ? 'checked' : '' ?>><span>Değişken</span></label>
        </div>
      </fieldset>
      <label class="check"><input type="checkbox" name="tazminat" value="1" <?= $in['tazminat'] === '1' ? 'checked' : '' ?>> <span>Sözleşmede erken ödeme tazminatı var</span></label>
    </div>
    <button class="btn btn-primary btn-block mt-4" type="submit">Kapama tutarını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Erken kapama tutarı</span><b data-o="kapama"><?= $tlx('kapama') ?></b></div>
    <table class="tbl" id="erkenkapama-sonuc">
      <caption class="sr-only">Kredi erken kapama hesabı</caption>
      <tbody>
        <tr><td>Aylık taksit</td><td class="r" data-o="taksit"><?= $tlx('taksit') ?></td></tr>
        <tr><td>Kalan vade</td><td class="r" data-o="kalanVade"><?= $v ? e((string) $v['kalanVade']) . ' ay' : '—' ?></td></tr>
        <tr><td>Kalan anapara</td><td class="r" data-o="kalanAnapara"><?= $tlx('kalanAnapara') ?></td></tr>
        <tr><td>Son taksitten bu yana işleyen faiz</td><td class="r" data-o="isleyenFaiz"><?= $tlx('isleyenFaiz') ?></td></tr>
        <tr><td>İşleyen faizin KKDF ve BSMV'si</td><td class="r" data-o="isleyenVergi"><?= $tlx('isleyenVergi') ?></td></tr>
        <tr><td>Erken ödeme tazminatı (<span data-o="tazminatOran">%<?= e($f($v['tazminatOran'] ?? 0)) ?></span>)</td><td class="r" data-o="tazminat"><?= $tlx('tazminat') ?></td></tr>
        <tr class="total"><td>Erken kapama tutarı</td><td class="r" data-o="kapama2"><?= $tlx('kapama') ?></td></tr>
        <tr><td>Plana göre kalan taksitler toplamı</td><td class="r" data-o="kalanTaksitToplam"><?= $tlx('kalanTaksitToplam') ?></td></tr>
        <tr><td>Faiz indirimi (kazancınız)</td><td class="r" data-o="indirim"><?= $tlx('indirim') ?></td></tr>
        <tr><td>Şimdiye kadar ödenen faiz ve vergi</td><td class="r" data-o="odenenFaiz"><?= $tlx('odenenFaiz') ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info" data-o="tavanNot"<?= $v && $v['tazminatTavan'] ? '' : ' hidden' ?>>Oranla bulunan tazminat (<span data-o="tazminatHam"><?= $v ? e(tl($v['tazminatHam'])) . ' TL' : '' ?></span>) yapılacak faiz indirimini (<span data-o="faizIndirimi"><?= $v ? e(tl($v['faizIndirimi'])) . ' TL' : '' ?></span>) aştığı için tazminat faiz indirimi tutarıyla sınırlandı (TCMB 2020/7 sayılı Tebliğ md. 10/4).</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#erkenkapama-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Eşit taksitli plan varsayılır; taksit, faize KKDF ve BSMV eklenmiş brüt aylık oranla bulunur. İşleyen faiz = kalan anapara × aylık faiz × gün ÷ 30. Tazminat yalnız sabit faizli konut kredisinde: kalan vade 36 ay ve altı %1, üstü %2 (6502 s.K. md. 37/2); matrahı erken ödenen tutar, yani kalan anapara ile işleyen faizin toplamıdır; tazminat yapılacak faiz indirimini aşamaz (TCMB 2020/7 md. 10/4). Bankanızın ödeme planındaki kalan anapara esas alınır; küçük kuruş farkları olabilir. Taksit ve tam ödeme planı için <a href="<?= e(path('/araclar/kredi-hesaplama')) ?>">kredi hesaplama</a>.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="erkenkapama-js"><?= json_encode(['HM' => Calculator::HATA_ALAN, 'kkdf' => $kkdf, 'bsmv' => $bsmv, 'tz' => Calculator::tazminat()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('erkenkapama') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/erkenkapama.js')) ?>" defer></script>
<?php $this->end(); ?>
