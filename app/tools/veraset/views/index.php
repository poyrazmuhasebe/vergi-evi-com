<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Veraset\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$T = static fn (float $n): string => tl($n) . ' TL';
$out = static fn (string $k) => $v ? $T((float) $v[$k]) : '—';
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="veraset-hata"' : '';
$dilimAd = static function (array $d): string {
    if ($d['ust'] === null) {
        return $d['alt'] > 0 ? tl($d['alt'], 0) . ' TL\'yi aşan kısım' : 'Matrahın tamamı';
    }
    return tl($d['alt'], 0) . ' – ' . tl($d['ust'], 0) . ' TL';
};
$alt = 0.0;
$tarifeSatir = [];
foreach ($p['tarife'] as [$gen, $ov, $oi]) {
    $tarifeSatir[] = ($gen === null ? tl($alt, 0) . ' TL üstü' : 'sonraki ' . tl($gen, 0) . ' TL') . ' %' . Num::format($ov) . ' / %' . Num::format($oi);
    $alt += (float) $gen;
}
$paramNot = $yil . ' (VİV GT Seri No: 57): istisna füruğ ve eşe ' . tl($p['fer'], 0) . ' TL, füruğ yokken eşe ' . tl($p['es'], 0)
    . ' TL, ivazsız intikalde ' . tl($p['ivazsiz'], 0) . ' TL. Tarife (veraset / ivazsız): ilk ' . implode(', ', $tarifeSatir) . '.';
$paramNot = str_replace('ilk sonraki ', 'ilk ', $paramNot);
?>
<div class="tool-layout" data-veraset>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="veraset-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="veraset-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="veraset-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="viv-tur-lbl">İntikal türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="viv-tur-lbl">
        <label><input type="radio" name="tur" value="veraset" <?= $in['tur'] === 'veraset' ? 'checked' : '' ?>><span>Veraset (miras)</span></label>
        <label><input type="radio" name="tur" value="ivazsiz" <?= $in['tur'] === 'ivazsiz' ? 'checked' : '' ?>><span>İvazsız intikal (bağış)</span></label>
      </div>
    </fieldset>
    <label class="fld" data-tur="veraset"><span>Mirasçının ölen kişiye yakınlığı</span>
      <select name="yakinlik_v">
        <?php foreach (Calculator::YAKINLIK_V as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['yakinlik_v'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select>
      <small>Füruğ: çocuklar, torunlar ve evlatlıklar. İstisna her mirasçının kendi hissesine ayrı uygulanır.</small></label>
    <label class="fld" data-tur="ivazsiz"><span>Bağışlayan kişi</span>
      <select name="yakinlik_i">
        <?php foreach (Calculator::YAKINLIK_I as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['yakinlik_i'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select>
      <small>Anne, baba, eş ve çocuklardan bağışta oranlar yarı uygulanır (evlatlıktan evlat edinene bağış hariç).</small></label>
    <label class="fld"><span>Size intikal eden malların değeri</span>
      <span class="input-suffix"><input type="text" name="deger" inputmode="decimal" autocomplete="off" value="<?= e($in['deger']) ?>" placeholder="Örn. 12.000.000"<?= $inv('deger') ?>><b>TL</b></span>
      <small>Mirasta yalnız sizin hissenize düşen kısım. Taşınmaz emlak vergi değeriyle, araç ve diğer menkuller rayiç bedelle değerlenir.</small></label>
    <label class="fld"><span>Düşülecek borç ve masraflar</span>
      <span class="input-suffix"><input type="text" name="borc" inputmode="decimal" autocomplete="off" value="<?= e($in['borc']) ?>" placeholder="0"<?= $inv('borc') ?>><b>TL</b></span>
      <small>Hissenize düşen belgeli miras borçları, vergi borçları ve cenaze masrafları (md. 12). Ev eşyası ve kişisel eşya zaten vergi dışıdır.</small></label>
    <label class="check" data-tur="veraset"><input type="checkbox" name="gvk20d" value="1" <?= $in['gvk20d'] === '1' ? 'checked' : '' ?>> Ölen kişi (muris) GVK mükerrer 20/D istisnasından yararlanıyordu ve ölüm 20 yıllık istisna süresi içinde gerçekleşti (oran %1)</label>
    <button class="btn btn-primary btn-block mt-4" type="submit">Veraset ve intikal vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Veraset ve intikal vergisi</span><b data-o="vergi"><?= $v ? $T($v['vergi']) : ($hata ? '—' : $T(0)) ?></b></div>
    <table class="tbl" id="viv-sonuc">
      <caption class="sr-only">Veraset ve intikal vergisi hesap sonucu</caption>
      <tbody>
        <tr><td>İntikal eden malların değeri</td><td class="r" data-o="deger"><?= $out('deger') ?></td></tr>
        <tr><td>Düşülen borç ve masraflar</td><td class="r" data-o="borc"><?= $out('borc') ?></td></tr>
        <tr><td>Uygulanan istisna</td><td class="r" data-o="istisna"><?= $out('istisna') ?></td></tr>
        <tr class="total"><td>Vergi matrahı</td><td class="r" data-o="matrah"><?= $out('matrah') ?></td></tr>
      </tbody>
      <tbody data-o-dilimler>
        <?php foreach ($v['dilimler'] ?? [] as $d): ?>
          <tr><td><?= e($dilimAd($d)) ?> × %<?= e(Num::format($d['oran'])) ?></td><td class="r"><?= e($T($d['vergi'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tbody>
        <tr class="total"><td>Hesaplanan vergi</td><td class="r" data-o="vergi2"><?= $out('vergi') ?></td></tr>
        <tr><td>Taksit tutarı (3 yıl, Mayıs ve Kasım, 6 taksit)</td><td class="r" data-o="taksit"><?= $out('taksit') ?></td></tr>
        <tr><td>Efektif oran (vergi ÷ net değer)</td><td class="r" data-o="efektif"><?= $v ? '%' . e(tl($v['efektif'])) : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info mt-4" data-not-sifir<?= $v && $v['matrah'] <= 0 ? '' : ' hidden' ?>>Net değer istisna tutarının altında kaldığı için vergi çıkmaz. Veraset yoluyla intikallerde beyanname yine verilmelidir.</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#viv-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($paramNot) ?> Son taksit kuruş farkını içerir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="veraset-data"><?= json_encode(['P' => $p, 'N' => Calculator::taksitSayisi(), 'SO' => Calculator::sabitOran(), 'E' => ['bicim' => Calculator::BICIM_HATA, 'deger' => Calculator::DEGER_HATA, 'borc' => Calculator::BORC_HATA, 'tur' => Calculator::TUR_HATA, 'yakinlik' => Calculator::YAKINLIK_HATA], 'YV' => array_keys(Calculator::YAKINLIK_V), 'YI' => array_keys(Calculator::YAKINLIK_I)], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('veraset') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/veraset.js')) ?>" defer></script>
<?php $this->end(); ?>
