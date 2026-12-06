<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Kredi\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kredi-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl(Num::round2($n)) . ' TL';
$pct = static fn (float $n, int $d = 2): string => '%' . Num::format($n, $d);
$vg = Calculator::vergiler($in['tur'], $p, $in['tur'] === 'konut' && $in['konut_var'] === '1');
$ozel = $vg === null;
$pt = $s['planTuru'] ?? $in['plan'];
$kip = $s && $pt !== 'anuite';
$fark = static fn (?float $n): string => $n === null ? '—' : ($n > 0 ? '+' : '') . tl(Num::round2($n)) . ' TL';
$balonUyari = $in['plan'] === 'balon' && in_array($in['tur'], ['tuketici', 'konut'], true);
$turNot = 'Tüketici kredisi: KKDF ' . $pct($p['kkdfTuketici']) . ', BSMV ' . $pct($p['bsmvTuketici']) . '. Konut kredisi (adınıza kayıtlı konut yoksa): ' . ($p['kkdfKonut'] == 0 && $p['bsmvKonut'] == 0 ? 'KKDF ve BSMV yok, tahsis ücreti dahil' : 'KKDF ' . $pct($p['kkdfKonut']) . ', BSMV ' . $pct($p['bsmvKonut']))
    . '; adınıza kayıtlı konut varsa BSMV ' . $pct($p['bsmvTuketici']) . ' (faiz ve tahsis ücreti). Ticari TL kredi: KKDF '
    . $pct($p['kkdfTicari']) . ', BSMV ' . $pct($p['bsmvTicari']) . '. Vergiler faiz tutarı üzerinden alınır.';
?>
<div class="tool-layout" data-kredi>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="kredi-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kredi-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="kr-tur-lbl">Kredi türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kr-tur-lbl">
        <?php foreach (Calculator::TURLER as $k => $ad): ?><label><input type="radio" name="tur" value="<?= e($k) ?>"<?= $chk('tur', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span>Kredi tutarı</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 100.000,00" aria-required="true"<?= $inv('tutar') ?>><b>TL</b></span>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Aylık faiz oranı</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 3,5" aria-required="true"<?= $inv('oran') ?>><b>%</b></span>
        <small>Bankanın ilan ettiği aylık akdi faiz (vergiler hariç).</small>
      </label>
      <label class="fld"><span>Vade</span>
        <span class="input-suffix"><input type="text" name="vade" inputmode="numeric" autocomplete="off" value="<?= e($in['vade']) ?>" placeholder="Örn. 12" aria-required="true"<?= $inv('vade') ?>><b>ay</b></span>
      </label>
    </div>
    <fieldset>
      <legend id="kr-plan-lbl">Ödeme planı</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kr-plan-lbl">
        <?php foreach (Calculator::PLAN_TURLERI as $k => $ad): ?><label><input type="radio" name="plan" value="<?= e($k) ?>"<?= $chk('plan', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
      <small>Eşit anaparada anapara her ay aynıdır, taksit azalır. Balon ödemelide taksitler düşer, son taksite balon tutarı eklenir.</small>
    </fieldset>
    <label class="fld" data-balon<?= $in['plan'] === 'balon' ? '' : ' hidden' ?>><span>Balon tutarı (son taksite eklenir)</span>
      <span class="input-suffix"><input type="text" name="balon" inputmode="decimal" autocomplete="off" value="<?= e($in['balon']) ?>" placeholder="Örn. 40.000,00"<?= $inv('balon') ?>><b>TL</b></span>
      <small>0 ile kredi tutarı arasında olmalıdır; 0 girilirse plan eşit taksitliyle aynıdır. Vade en az 2 ay.</small>
    </label>
    <div class="fld" data-konut<?= $in['tur'] === 'konut' ? '' : ' hidden' ?>>
      <label class="check"><input type="checkbox" name="konut_var" value="1"<?= $in['konut_var'] === '1' ? ' checked' : '' ?>><span>Kredinin kullanıldığı tarihte üzerime kayıtlı bir konut var</span></label>
      <small>İşaretlemezseniz BSMV istisnası uygulanır (6802 md. 29/1-y): faize ve tahsis ücretine BSMV eklenmez. Kayıtlı konutunuz varsa istisna yoktur; tüketici kredisi oranı (<?= e($pct($p['bsmvTuketici'])) ?>) uygulanır.</small>
    </div>
    <div class="fld-row" data-ozel<?= $ozel ? '' : ' hidden' ?>>
      <label class="fld"><span>KKDF oranı</span>
        <span class="input-suffix"><input type="text" name="kkdf" inputmode="decimal" autocomplete="off" value="<?= e($in['kkdf']) ?>" placeholder="Örn. 0"<?= $inv('kkdf') ?>><b>%</b></span>
      </label>
      <label class="fld"><span>BSMV oranı</span>
        <span class="input-suffix"><input type="text" name="bsmv" inputmode="decimal" autocomplete="off" value="<?= e($in['bsmv']) ?>" placeholder="Örn. 5"<?= $inv('bsmv') ?>><b>%</b></span>
      </label>
    </div>
    <label class="fld"><span>Tahsis ücreti (isteğe bağlı)</span>
      <span class="input-suffix"><input type="text" name="tahsis" inputmode="decimal" autocomplete="off" value="<?= e($in['tahsis']) ?>" placeholder="Boş: yok"<?= $inv('tahsis') ?>><b>TL</b></span>
      <small>Kredi kullanımında peşin alınan ücret. Tüketici ve konut kredisinde en fazla anaparanın binde <?= e(ekli(Num::format($p['tahsisBinde']), 'sidir')) ?>; bu sınıra BSMV dahil değildir.</small>
    </label>
    <fieldset>
      <legend id="kr-tbs-lbl">Girdiğim tahsis ücreti</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kr-tbs-lbl">
        <label><input type="radio" name="tahsis_bsmv" value="dahil"<?= $chk('tahsis_bsmv', 'dahil') ?>><span>BSMV dahil (ödenen tutar)</span></label>
        <label><input type="radio" name="tahsis_bsmv" value="haric"<?= $chk('tahsis_bsmv', 'haric') ?>><span>BSMV hariç (ücret)</span></label>
      </div>
      <small>Bankalar ücrete BSMV ekler: tüketici kredisinde ve kayıtlı konutu olanın konut kredisinde <?= e($pct($p['bsmvTuketici'])) ?>, ticari kredide <?= e($pct($p['tahsisBsmv'])) ?>, ilk konut kredisinde yok; ör. tüketici kredisinde 500 TL ücret + 75 TL BSMV = 575 TL ödenir. Sınır kontrolü BSMV hariç tutarla yapılır.</small>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">Ödeme planını çıkar</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="taksitEtiket"><?= e($pt === 'esit_anapara' ? 'İlk taksit' : ($pt === 'balon' ? 'Aylık taksit (son taksit hariç)' : 'Aylık taksit')) ?></span><b data-o="taksit"><?= $tlx($s['taksit'] ?? null) ?></b></div>
    <table class="tbl" id="kredi-sonuc">
      <caption class="sr-only">Kredi hesaplama sonucu</caption>
      <tbody>
        <tr><td>Kredi tutarı</td><td class="r" data-o="tutar"><?= $tlx($s['tutar'] ?? null) ?></td></tr>
        <tr data-kip<?= $kip ? '' : ' hidden' ?>><td>İlk taksit / son taksit</td><td class="r" data-o="ilkSon"><?= $kip ? e(tl($s['ilkTaksit']) . ' / ' . tl($s['sonTaksit'])) . ' TL' : '—' ?></td></tr>
        <tr data-kip<?= $kip ? '' : ' hidden' ?>><td>Eşit taksitli plandaki taksit</td><td class="r" data-o="anuiteTaksit"><?= $kip ? $tlx($s['anuiteTaksit']) : '—' ?></td></tr>
        <tr data-kip<?= $kip ? '' : ' hidden' ?>><td>Toplam ödeme farkı (eşit taksitli plana göre)</td><td class="r" data-o="odemeFarki"><?= $kip ? e($fark($s['odemeFarki'])) : '—' ?></td></tr>
        <tr><td>Vergiler dahil aylık oran</td><td class="r" data-o="vergiliOran"><?= $s ? e($pct($s['vergiliOran'], 4)) : '—' ?></td></tr>
        <tr><td>Toplam faiz</td><td class="r" data-o="faiz"><?= $tlx($s['faiz'] ?? null) ?></td></tr>
        <tr><td>Toplam KKDF (<span data-o="kkdfOran"><?= $s ? e($pct($s['kkdf'])) : '—' ?></span>)</td><td class="r" data-o="kkdfT"><?= $tlx($s['kkdfT'] ?? null) ?></td></tr>
        <tr><td>Toplam BSMV (<span data-o="bsmvOran"><?= $s ? e($pct($s['bsmv'])) : '—' ?></span>)</td><td class="r" data-o="bsmvT"><?= $tlx($s['bsmvT'] ?? null) ?></td></tr>
        <tr class="total"><td>Toplam geri ödeme</td><td class="r" data-o="odeme"><?= $tlx($s['odeme'] ?? null) ?></td></tr>
        <tr><td>Tahsis ücreti (BSMV dahil ödenen)</td><td class="r" data-o="tahsis"><?= $tlx($s['tahsis'] ?? null) ?></td></tr>
        <tr><td>Tahsis ücreti (BSMV hariç)</td><td class="r" data-o="tahsisNet"><?= $tlx($s['tahsisNet'] ?? null) ?></td></tr>
        <tr><td>Toplam kredi maliyeti</td><td class="r" data-o="maliyet"><?= $tlx($s['maliyet'] ?? null) ?></td></tr>
        <tr><td>Yıllık maliyet oranı (bileşik)</td><td class="r" data-o="yillikMaliyet"><?= $s ? ($s['yillikMaliyet'] === null ? 'hesaplanamadı' : e($pct($s['yillikMaliyet']))) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kredi-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-warning" data-o="tahsisUyari"<?= $s && $s['tahsisAsim'] ? '' : ' hidden' ?>>Tahsis ücretinin BSMV hariç tutarı (<span data-o="tahsisNet2"><?= $s ? e(tl($s['tahsisNet'])) . ' TL' : '' ?></span>), kredi anaparasının binde <?= e(ekli(Num::format($p['tahsisBinde']), 'sini')) ?> (<span data-o="tahsisSinir"><?= $s && $s['tahsisSinir'] !== null ? e(tl($s['tahsisSinir'])) . ' TL' : '' ?></span>) aşıyor.</div>
    <div class="alert alert-info" data-o="balonUyari"<?= $balonUyari ? '' : ' hidden' ?>>Balon ödemeli plan her bankada ve her tüketici kredisinde sunulmaz; taşıt kredisinde vade ve kredi/değer sınırları BDDK düzenlemeleriyle belirlenir. Bankanızın ödeme planını esas alın.</div>
    <p class="result-note">Eşit taksit = tutar × i / (1 − (1 + i)<sup>−n</sup>); i = aylık faiz × (1 + KKDF + BSMV). Eşit anaparada her ay anapara = tutar / n; balonda taksit = (tutar − B / (1 + i)<sup>n</sup>) × i / (1 − (1 + i)<sup>−n</sup>). Kuruş farkı son taksitte kapatılır.</p>
    <p class="result-note" data-not><?= e($turNot) ?></p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $s ? '' : ' hidden' ?>>
  <h2>Ödeme planı</h2>
  <div class="table-wrap" tabindex="0" aria-label="Ödeme planı, yatay kaydırılabilir">
    <table class="tbl" id="kredi-plan">
      <thead><tr><th scope="col">Taksit</th><th scope="col" class="r">Taksit tutarı</th><th scope="col" class="r">Faiz</th><th scope="col" class="r">KKDF</th><th scope="col" class="r">BSMV</th><th scope="col" class="r">Anapara</th><th scope="col" class="r">Kalan anapara</th></tr></thead>
      <tbody data-plan>
        <?php if ($s): foreach ($s['rows'] as $r): ?>
          <tr><td><?= (int) $r['no'] ?></td><td class="r"><?= tl($r['taksit']) ?></td><td class="r"><?= tl($r['faiz']) ?></td><td class="r"><?= tl($r['kkdf']) ?></td><td class="r"><?= tl($r['bsmv']) ?></td><td class="r"><?= tl($r['anapara']) ?></td><td class="r"><?= tl($r['kalan']) ?></td></tr>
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
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(array_values(Calculator::ANAHTAR)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="kredi-js"><?= json_encode(['VARSAYILAN' => Calculator::VARSAYILAN, 'ANAHTAR' => Calculator::ANAHTAR], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kredi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kredi.js')) ?>" defer></script>
<?php $this->end(); ?>
