<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Degerlikonut\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$T = static fn (float $n): string => tl($n) . ' TL';
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="degerlikonut-hata"' : '';
$son = 1;
for ($i = 1; $i <= Calculator::SATIR; $i++) {
    if ($in['deger_' . $i] !== '' || $in['hisse_' . $i] !== '' || $in['onceki_' . $i] !== '') {
        $son = $i;
    }
}
$onceYil = (string) (((int) $yil ?: 2026) - 1);
$durum = static fn (array $s): string => $s['muaf'] ? ' (muaf)' : ($s['baslamadi'] ? ' (mükellefiyet başlamadı)' : (!$s['tabi'] ? ' (sınırın altında)' : ''));
$paramNot = $yil . ' (EVK Genel Tebliği Seri No: 88): ' . tl($p['alt'], 0) . ' TL\'yi aşan kısım binde ' . Num::format($p['o1'])
    . ', ' . tl($p['s2'], 0) . ' TL\'yi aşan kısım binde ' . Num::format($p['o2']) . ', ' . tl($p['s3'], 0) . ' TL\'yi aşan kısım binde '
    . Num::format($p['o3']) . '. Dilim, hisseli konutta taşınmazın toplam değerine göre belirlenir. Mükellefiyet için ' . $onceYil . ' bina vergi değerinin ' . tl($p['oncekiAlt'], 0) . ' TL\'yi aşmış olması gerekir (md. 45).';
?>
<div class="tool-layout arac-degerlikonut" data-degerlikonut>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="degerlikonut-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="degerlikonut-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="degerlikonut-hata-js" data-err hidden role="alert"></div>
    <p class="muted mt-0">Türkiye'deki mesken nitelikli taşınmazlarınızı (konut) belediyedeki <?= e($yil) ?> bina vergi değeriyle girin. Hisseli konutta taşınmazın <strong>tamamının</strong> değerini ve hissenizi yazın. Vergi, <?= e($onceYil) ?> bina vergi değeri <?= e(tl($p['oncekiAlt'], 0)) ?>&nbsp;TL'yi aşan konutlar için başlar; <?= e($onceYil) ?> değerini boş bırakırsanız bu eşiğin aşıldığı varsayılır.</p>
    <?php for ($i = 1; $i <= Calculator::SATIR; $i++): ?>
      <div class="dkv-satir" data-satir="<?= $i ?>"<?= $i > max(1, $son) ? ' data-bos' : '' ?>>
        <label class="fld"><span><?= $i ?>. konut – bina vergi değeri</span>
          <span class="input-suffix"><input type="text" name="deger_<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['deger_' . $i]) ?>" placeholder="<?= $i === 1 ? 'Örn. 30.000.000' : 'İsteğe bağlı' ?>"<?= $inv('deger_' . $i) ?>><b>TL</b></span></label>
        <label class="fld dkv-onceki"><span><?= e($onceYil) ?> değeri (isteğe bağlı)</span>
          <span class="input-suffix"><input type="text" name="onceki_<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['onceki_' . $i]) ?>" placeholder="Eşiği aştı"<?= $inv('onceki_' . $i) ?>><b>TL</b></span></label>
        <label class="fld"><span>Hisseniz</span>
          <span class="input-suffix"><input type="text" name="hisse_<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['hisse_' . $i]) ?>" placeholder="100"<?= $inv('hisse_' . $i) ?>><b>%</b></span></label>
      </div>
    <?php endfor; ?>
    <button class="btn btn-ghost btn-sm" type="button" data-ekle hidden>+ Konut ekle</button>
    <fieldset class="dkv-fs">
      <legend id="dkv-muaf-lbl">Tek konut / en düşük değerli konut muafiyeti (md. 46/b)</legend>
      <div class="seg" role="radiogroup" aria-labelledby="dkv-muaf-lbl">
        <label><input type="radio" name="muafiyet" value="1" <?= $in['muafiyet'] === '1' ? 'checked' : '' ?>><span>Listedeki en düşük değerliye uygula</span></label>
        <label><input type="radio" name="muafiyet" value="0" <?= $in['muafiyet'] === '0' ? 'checked' : '' ?>><span>Uygulama</span></label>
      </div>
      <small class="arac-not">"Uygulama" seçeneği, muafiyeti bu listede olmayan ve vergiye tabi başka bir konutunuzda kullanıyorsanız içindir.</small>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">Değerli konut vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ödenecek değerli konut vergisi</span><b data-o="toplam"><?= $v ? $T($v['toplam']) : ($hata ? '—' : $T(0)) ?></b></div>
    <div class="table-wrap">
      <table class="tbl dkv-tbl" id="dkv-sonuc">
        <caption class="sr-only">Konut bazında değerli konut vergisi</caption>
        <thead><tr><th>Konut</th><th class="r">Bina vergi değeri</th><th class="r">Vergi (tamamı)</th><th class="r">Hisseniz</th><th class="r">Size düşen</th></tr></thead>
        <tbody data-o-satirlar>
          <?php foreach ($v['satirlar'] ?? [] as $s): ?>
            <tr>
              <td><?= (int) $s['no'] ?>. konut<?= e($durum($s)) ?></td>
              <td class="r"><?= e($T($s['deger'])) ?></td>
              <td class="r"><?= e($T($s['vergi'])) ?></td>
              <td class="r">%<?= e(Num::format($s['hisse'], 4)) ?></td>
              <td class="r"><?= e($T($s['odenecek'])) ?></td>
            </tr>
          <?php endforeach; ?>
        </tbody>
        <tfoot>
          <tr class="total"><td colspan="4">Yıllık değerli konut vergisi</td><td class="r" data-o="toplam2"><?= $v ? e($T($v['toplam'])) : '—' ?></td></tr>
          <tr><td colspan="4">1. taksit (Şubat sonu)</td><td class="r" data-o="taksit1"><?= $v ? e($T($v['taksit1'])) : '—' ?></td></tr>
          <tr><td colspan="4">2. taksit (Ağustos sonu)</td><td class="r" data-o="taksit2"><?= $v ? e($T($v['taksit2'])) : '—' ?></td></tr>
        </tfoot>
      </table>
    </div>
    <div class="alert alert-info mt-4" data-not-muaf<?= $v && $v['muafIndex'] !== null ? '' : ' hidden' ?>>Vergiye tabi konutlarınızdan bina vergi değeri en düşük olan <span data-o-muaf><?= $v && $v['muafIndex'] !== null ? (int) $v['satirlar'][$v['muafIndex']]['no'] . '. konut' : '' ?></span> muaf tutuldu. Birden fazla konutunuz varsa muaf konutu beyanname süresi içinde vergi dairesine bildirmeniz gerekir.</div>
    <div class="alert alert-info mt-4" data-not-yok<?= $v && $v['tabiSayisi'] === 0 ? '' : ' hidden' ?>>Girilen konutların hiçbiri <?= e($yil) ?> için vergiye tabi değil: bina vergi değeri <?= e(tl($p['alt'], 0)) ?>&nbsp;TL'yi aşmıyor ya da <?= e($onceYil) ?> değeri <?= e(tl($p['oncekiAlt'], 0)) ?>&nbsp;TL'yi aşmadığı için mükellefiyet henüz başlamadı.</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#dkv-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($paramNot) ?> Emlak vergisi ayrıca ödenir; tutarını <a href="<?= e(path('/araclar/emlak-vergisi-hesaplama')) ?>">emlak vergisi hesaplama</a> aracıyla görebilirsiniz.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="degerlikonut-data"><?= json_encode(['P' => $p, 'N' => Calculator::SATIR, 'E' => ['bicim' => Calculator::BICIM_HATA, 'deger' => Calculator::DEGER_HATA, 'hisse' => Calculator::HISSE_HATA, 'hissesiz' => Calculator::HISSESIZ_HATA, 'onceki' => Calculator::ONCEKI_HATA]],JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('degerlikonut') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/degerlikonut.js')) ?>" defer></script>
<?php $this->end(); ?>
