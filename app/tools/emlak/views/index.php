<?php
/** @var App\Core\View $this */
use App\Tools\Emlak\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$onceYil = (string) (((int) $yil ?: 2026) - 1);
$bin =static fn (float $n): string => 'binde ' . App\Core\Num::format($n, 2);
$tlv = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$hataAlan = [];
foreach ($hata ? Calculator::HATA_ALAN : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Tutarları'
            ? array_values(array_filter($a, static fn (string $n): bool => is_nan((float) (App\Core\Num::parse($in[$n]) ?? 0))))
            : $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="emlak-hata"' : '';
$oranlar = static function (array $p, bool $bs) use ($bin): string {
    $c = $bs ? 1 + $p['artirim'] / 100 : 1;
    return 'konut ' . $bin($p['konut'] * $c) . ', işyeri ' . $bin($p['isyeri'] * $c) . ', arsa ' . $bin($p['arsa'] * $c) . ', arazi ' . $bin($p['arazi'] * $c);
};
?>
<div class="tool-layout arac-emlak" data-emlak>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="emlak-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="emlak-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="emlak-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="emlak-tur-lbl">Taşınmaz türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="emlak-tur-lbl"<?= $inv('tur') ?>>
        <?php foreach (Calculator::TURLER as $k => $ad): ?>
          <label><input type="radio" name="tur" value="<?= e($k) ?>" <?= $in['tur'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset>
      <legend id="emlak-bs-lbl">Büyükşehir belediyesi sınırları içinde mi?</legend>
      <div class="seg" role="radiogroup" aria-labelledby="emlak-bs-lbl">
        <label><input type="radio" name="bs" value="1" <?= $in['bs'] === '1' ? 'checked' : '' ?>><span>Evet</span></label>
        <label><input type="radio" name="bs" value="0" <?= $in['bs'] === '0' ? 'checked' : '' ?>><span>Hayır</span></label>
      </div>
    </fieldset>
    <fieldset data-yontem-secim>
      <legend id="emlak-yontem-lbl">Vergi değeri (arsa ve arazide)</legend>
      <div class="seg" role="radiogroup" aria-labelledby="emlak-yontem-lbl"<?= $inv('yontem') ?>>
        <label><input type="radio" name="yontem" value="deger" <?= $in['yontem'] === 'deger' ? 'checked' : '' ?>><span>Biliyorum</span></label>
        <label><input type="radio" name="yontem" value="birim" <?= $in['yontem'] === 'birim' ? 'checked' : '' ?>><span>m² × birim değer</span></label>
      </div>
      <small class="arac-not">m² × birim değer yalnız arsa ve arazi içindir. Konut ve işyerinde vergi değeri inşaat maliyeti ve arsa payıyla bulunur; e-Devlet'teki veya belediyedeki değeri girin.</small>
    </fieldset>
    <div data-yontem="deger">
      <label class="fld"><span>Emlak vergi değeri</span>
        <span class="input-suffix"><input type="text" name="deger" inputmode="decimal" autocomplete="off" value="<?= e($in['deger']) ?>" placeholder="Örn. 2.500.000"<?= $inv('deger') ?>><b>TL</b></span>
        <small>Belediyenin emlak vergisi bildirimindeki veya e-Devlet'teki <?= e($yil) ?> değeri (taşınmazın tamamı).</small></label>
    </div>
    <div class="fld-row" data-yontem="birim">
      <label class="fld"><span>Yüzölçümü</span>
        <span class="input-suffix"><input type="text" name="m2" inputmode="decimal" autocomplete="off" value="<?= e($in['m2']) ?>" placeholder="Örn. 600"<?= $inv('m2') ?>><b>m²</b></span>
        <small>Arsa/arazi alanı veya hesaplanmış m².</small></label>
      <label class="fld"><span>Birim değer</span>
        <span class="input-suffix"><input type="text" name="birim" inputmode="decimal" autocomplete="off" value="<?= e($in['birim']) ?>" placeholder="Örn. 4.250"<?= $inv('birim') ?>><b>TL/m²</b></span>
        <small>Takdir komisyonunca belirlenen asgari birim değer.</small></label>
    </div>
    <label class="fld"><span>Hisse oranınız</span>
      <span class="input-suffix"><input type="text" name="hisse" inputmode="decimal" autocomplete="off" value="<?= e($in['hisse']) ?>"<?= $inv('hisse') ?>><b>%</b></span>
      <small>Tek malik iseniz 100; yarı hisse için 50.</small></label>
    <details class="adv"<?= $in['onceki'] !== '' || $in['muaf'] === '1' ? ' open' : '' ?>>
      <summary><?= $p['sinirKat'] > 0 ? 'Artış sınırı ve tek konut muafiyeti' : 'Tek konut muafiyeti' ?></summary>
      <?php if ($p['sinirKat'] > 0): ?>
      <label class="fld mt-3"><span>Önceki yıl (<?= e($onceYil) ?>) vergi değeri</span>
        <span class="input-suffix"><input type="text" name="onceki" inputmode="decimal" autocomplete="off" value="<?= e($in['onceki']) ?>" placeholder="İsteğe bağlı"<?= $inv('onceki') ?>><b>TL</b></span>
        <small>Girilirse <?= e($yil) ?> değeri, <?= e($onceYil) ?> değerinin <?= e(App\Core\Num::format($p['sinirKat'], 2)) ?> katıyla sınırlanır (1319 s.K. geçici md. 23).</small></label>
      <?php endif; ?>
      <label class="check"><input type="checkbox" name="muaf" value="1" <?= $in['muaf'] === '1' ? 'checked' : '' ?>> Tek konut muafiyeti şartlarını taşıyorum (emekli, geliri olmayan, gazi, engelli, şehit dul/yetimi; Türkiye'de tek ve brüt 200 m²'yi geçmeyen konut)</label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Emlak vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Yıllık emlak vergisi</span><b data-o="vergi"><?= ($hata || $sonuc === null) ? '—' : tl($v['vergi'] ?? 0) . ' TL' ?></b></div>
    <table class="tbl" id="emlak-sonuc">
      <caption class="sr-only">Emlak vergisi hesap sonucu</caption>
      <tbody>
        <tr><td>Hesaplanan vergi değeri</td><td class="r" data-o="hesaplanan"><?= ($hata || $sonuc === null) ? '—' : $tlv($v['hesaplanan'] ?? 0) ?></td></tr>
        <tr data-sinir-satir<?= $v && $v['sinir'] !== null ? '' : ' hidden' ?>><td>Sınır (<?= e($onceYil) ?> değeri ×<?= e(App\Core\Num::format($p['sinirKat'], 2)) ?>)</td><td class="r" data-o="sinir"><?= $tlv($v['sinir'] ?? null) ?></td></tr>
        <tr><td>Uygulanan vergi değeri</td><td class="r" data-o="uygulanan"><?= ($hata || $sonuc === null) ? '—' : $tlv($v['uygulanan'] ?? 0) ?></td></tr>
        <tr><td>Hisseye düşen değer (<span data-o-hisse>%<?= e(App\Core\Num::format($v['hisse'] ?? 100, 4)) ?></span>)</td><td class="r" data-o="payDeger"><?= ($hata || $sonuc === null) ? '—' : $tlv($v['payDeger'] ?? 0) ?></td></tr>
        <tr><td>Vergi oranı</td><td class="r" data-o-oran><?= $v ? e($bin($v['oran'])) : '—' ?></td></tr>
        <tr class="total"><td>Yıllık emlak vergisi</td><td class="r" data-o="vergi2"><?= ($hata || $sonuc === null) ? '—' : $tlv($v['vergi'] ?? 0) ?></td></tr>
        <tr><td>1. taksit (Mart–Mayıs)</td><td class="r" data-o="taksit1"><?= ($hata || $sonuc === null) ? '—' : $tlv($v['taksit1'] ?? 0) ?></td></tr>
        <tr><td>2. taksit (Kasım)</td><td class="r" data-o="taksit2"><?= ($hata || $sonuc === null) ? '—' : $tlv($v['taksit2'] ?? 0) ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info mt-4" data-not-sinir<?= $v && $v['sinirli'] ? '' : ' hidden' ?>>Hesaplanan değer <?= e($onceYil) ?> vergi değerinin<?= e(App\Core\Num::format($p['sinirKat'], 2)) ?> katını aştığı için vergi, sınır tutarı üzerinden hesaplandı.</div>
    <div class="alert alert-info mt-4" data-not-muaf<?= $v && $v['muafUygulandi'] ? '' : ' hidden' ?>>Tek konut muafiyetinde oran sıfırdır; belediyeye belgeleriyle başvurmanız gerekir. Muafiyet yalnızca konutlara uygulanır.</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#emlak-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><span data-o-not><?= e($yil) ?> oranları (1319 s.K. md. 8 ve 18): <?= e($oranlar($p, $in['bs'] === '1')) ?><?= $in['bs'] === '1' ? ' (büyükşehir, %' . e(App\Core\Num::format($p['artirim'], 2)) . ' artırımlı)' : '' ?>. Vergi değerinde bin liraya, vergide bir liraya kadar kesirler dikkate alınmaz.</span> Değerli konut vergisi bu hesaba dahil değildir; onun için <a href="<?= e(path('/araclar/degerli-konut-vergisi-hesaplama')) ?>">değerli konut vergisi hesaplama</a> aracını kullanın.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['emlak_oran_konut', 'emlak_oran_isyeri', 'emlak_oran_arsa', 'emlak_oran_arazi', 'emlak_buyuksehir_artirim', 'emlak_sinir_kat']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="emlak-data"><?= json_encode(['HM' => Calculator::HATA_ALAN, 'V' => Calculator::VARSAYILAN, 'yil' => $yil], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('emlak') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/emlak.js')) ?>" defer></script>
<?php $this->end(); ?>
