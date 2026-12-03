<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Otv\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$T = static fn (float $n): string => tl($n) . ' TL';
$out = static fn (string $k): string => $v ? $T((float) $v[$k]) : '—';
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="otv-hata"' : '';
$dilimMetni = static function (?array $d): string {
    if (!$d) {
        return '';
    }
    $parca = [];
    foreach ($d as [$ust, $oran]) {
        $parca[] = ($ust === null ? (count($d) > 1 ? 'üzeri' : 'tüm matrahlar') : Num::tl($ust, 0) . ' TL\'ye kadar') . ' %' . Num::format($oran);
    }
    return implode(', ', $parca);
};
?>
<div class="tool-layout" data-otv>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="otv-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="otv-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="otv-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="otv-yon-lbl">Hesap yönü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="otv-yon-lbl">
        <label><input type="radio" name="yon" value="ileri" <?= $in['yon'] === 'ileri' ? 'checked' : '' ?>><span>Vergisiz fiyattan</span></label>
        <label><input type="radio" name="yon" value="geri" <?= $in['yon'] === 'geri' ? 'checked' : '' ?>><span>Anahtar teslim fiyattan</span></label>
      </div>
    </fieldset>
    <fieldset>
      <legend id="otv-arac-lbl">Araç</legend>
      <div class="seg" role="radiogroup" aria-labelledby="otv-arac-lbl">
        <?php foreach (Calculator::ARACLAR as $k => $ad): ?>
          <label><input type="radio" name="arac" value="<?= e($k) ?>" <?= $in['arac'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label>
        <?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset data-alan="tip">
      <legend id="otv-tip-lbl">Araç türü (otomobil)</legend>
      <div class="seg" role="radiogroup" aria-labelledby="otv-tip-lbl">
        <?php foreach (Calculator::TIPLER as $k => $ad): ?>
          <label><input type="radio" name="tip" value="<?= e($k) ?>" <?= $in['tip'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label>
        <?php endforeach; ?>
      </div>
      <small class="ipucu">Şarj edilebilir hibrit: CO₂ emisyonu 25 g/km'nin altında ve elektrikli menzili en az 70 km olan araçlar. Bu şartları taşımayan şarj edilebilir araçlar için "Hibrit" seçin.</small>
    </fieldset>
    <fieldset data-alan="mtip">
      <legend id="otv-mtip-lbl">Motosiklet türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="otv-mtip-lbl">
        <?php foreach (Calculator::MOTO_TIPLER as $k => $ad): ?>
          <label><input type="radio" name="mtip" value="<?= e($k) ?>" <?= $in['mtip'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label>
        <?php endforeach; ?>
      </div>
      <small class="ipucu">Hibrit motosikletler silindir hacmine göre vergilenir. "Elektrikli" yalnız elektrik motorlu motosikletler içindir; pedal yardımlı seçeneği, sürekli nominal gücü 250 W'ı geçmeyen yardımcı motorlu bisiklet ve benzeri taşıtlar içindir.</small>
    </fieldset>
    <div class="fld-row">
      <label class="fld" data-alan="cc"><span>Motor silindir hacmi</span>
        <span class="input-suffix"><input type="text" name="cc" inputmode="numeric" autocomplete="off" value="<?= e($in['cc']) ?>" placeholder="Örn. 1.498"<?= $inv('cc') ?>><b>cm³</b></span>
        <small>Ruhsattaki silindir hacmi, cm³ olarak (1,6 litre için ör. 1.598).</small></label>
      <label class="fld" data-alan="kw"><span>Elektrik motor gücü</span>
        <span class="input-suffix"><input type="text" name="kw" inputmode="decimal" autocomplete="off" value="<?= e($in['kw']) ?>" placeholder="Örn. 150"<?= $inv('kw') ?>><b>kW</b></span>
        <small>Hibrit otomobilde elektrik motorunun gücü; elektrikli otomobil ve motosiklette motor gücü.</small></label>
    </div>
    <label class="fld"><span data-fiyat-etiket><?= $in['yon'] === 'geri' ? 'Anahtar teslim fiyat (ÖTV ve KDV dahil)' : 'Vergisiz fiyat (ÖTV matrahı)' ?></span>
      <span class="input-suffix"><input type="text" name="fiyat" inputmode="decimal" autocomplete="off" value="<?= e($in['fiyat']) ?>" placeholder="Örn. 1.000.000"<?= $inv('fiyat') ?>><b>TL</b></span>
      <small>Vergisiz fiyattan hesapta ÖTV ve KDV hariç fiyatı, anahtar teslim fiyattan hesapta ÖTV ve KDV dahil fiyatı girin.</small></label>
    <button class="btn btn-primary btn-block mt-4" type="submit">ÖTV'yi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o-baslik><?= $in['yon'] === 'geri' ? 'Vergisiz fiyat' : 'Anahtar teslim fiyat' ?></span><b data-o="ana"><?= $v ? $T($in['yon'] === 'geri' ? $v['matrah'] : $v['toplam']) : ($hata ? '—' : $T(0)) ?></b></div>
    <table class="tbl" id="otv-sonuc">
      <caption class="sr-only">ÖTV hesap sonucu</caption>
      <tbody>
        <tr><td>Vergisiz fiyat (ÖTV matrahı)</td><td class="r" data-o="matrah"><?= $out('matrah') ?></td></tr>
        <tr><td>ÖTV oranı</td><td class="r" data-o="oran"><?= $v ? '%' . e(Num::format($v['oran'])) : '—' ?></td></tr>
        <tr><td>Oranla hesaplanan ÖTV</td><td class="r" data-o="oranla"><?= $out('oranla') ?></td></tr>
        <tr class="total"><td>ÖTV <span data-o-asgari><?= $v && $v['asgariUyg'] ? '(asgari maktu tutar)' : '' ?></span></td><td class="r" data-o="otv"><?= $out('otv') ?></td></tr>
        <tr><td>KDV matrahı (fiyat + ÖTV)</td><td class="r" data-o="kdvMatrah"><?= $out('kdvMatrah') ?></td></tr>
        <tr><td>KDV (%<?= e(Num::format($p['kdv'])) ?>)</td><td class="r" data-o="kdv"><?= $out('kdv') ?></td></tr>
        <tr class="total"><td>Anahtar teslim fiyat</td><td class="r" data-o="toplam"><?= $out('toplam') ?></td></tr>
        <tr><td>Vergilerin fiyattaki payı</td><td class="r" data-o="vergiPayi"><?= $v ? '%' . e(tl($v['vergiPayi'])) : '—' ?></td></tr>
      </tbody>
    </table>
    <p class="result-note" data-o-grup<?= $grup ? '' : ' hidden' ?>><strong>Uygulanan grup:</strong> <span data-o-grup-ad><?= e((string) $grup) ?></span>. Dilimler: <span data-o-dilim><?= e($dilimMetni($dilimler)) ?></span>.</p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#otv-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-not="motosiklet"<?= $in['arac'] === 'motosiklet' ? '' : ' hidden' ?>>Motosiklet oranları 4760 sayılı ÖTV Kanununa ekli (II) sayılı listenin 87.11 pozisyonundadır (Gelir İdaresi güncel listesi, 31.07.2026); matrah dilimi ve asgari ÖTV tutarı yoktur. Noter, plaka ve tescil harçları ile trafik sigortası anahtar teslim fiyata dahil değildir.</p>
    <p class="result-note" data-not="otomobil"<?= $in['arac'] === 'motosiklet' ? ' hidden' : '' ?>>Oranlar 10115 sayılı Cumhurbaşkanı Kararı (RG 24.07.2025) ile belirlenen 87.03 dilimleridir; <?= e($p['asgariBaslangic']) ?> tarihinden itibaren oranla hesaplanan ÖTV <?= e(tl($p['asgari'], 0)) ?>&nbsp;TL'den az olamaz (4760 s.K. md. 12/1, 7590 s.K. md. 14). Noter, plaka ve tescil harçları ile trafik sigortası anahtar teslim fiyata dahil değildir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="otv-data"><?= json_encode(['P' => $p, 'TL' => Calculator::tarifeListesi($p), 'CC_ALT' => Calculator::CC_ALT, 'TIP' => array_keys(Calculator::TIPLER), 'MTIP' => array_keys(Calculator::MOTO_TIPLER), 'MOTO' => ['ccAlt' => Calculator::MOTO_CC_ALT, 'ccUst' => Calculator::MOTO_CC_UST, 'kwUst' => Calculator::MOTO_KW_UST], 'E' => ['mcc' => Calculator::MOTO_CC_HATA, 'mccLitre' => Calculator::MOTO_CC_LITRE_HATA, 'mkw' => Calculator::MOTO_KW_HATA, 'bicim' => Calculator::BICIM_HATA, 'fiyat' => Calculator::FIYAT_HATA, 'cc' => Calculator::CC_HATA, 'ccLitre' => Calculator::CC_LITRE_HATA, 'kw' => Calculator::KW_HATA, 'tip' => Calculator::TIP_HATA, 'dusuk' => Calculator::DUSUK_HATA, 'aralik' => Calculator::ARALIK_HATA, 'boslukCc' => Calculator::BOSLUK_CC_HATA, 'boslukMatrah' => Calculator::BOSLUK_MATRAH_HATA, 'boslukSon' => Calculator::BOSLUK_SON]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('otv') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/otv.js')) ?>" defer></script>
<?php $this->end(); ?>
