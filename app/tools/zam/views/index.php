<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Zam\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="zam-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$mod = $in['mod'];
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl(Num::round2($n)) . ' TL';
$pct = static fn (?float $n): string => $n === null ? '—' : '%' . Num::format($n, 2);
$gizle = static fn (string $liste): string => in_array($mod, explode(' ', $liste), true) ? '' : ' hidden';
$uyg = $s && in_array($s['mod'], ['zam', 'indirim'], true) ? $s : null;
$orn = $s && $s['mod'] === 'oran' ? $s : null;
$esk = $s && $s['mod'] === 'eski' ? $s : null;
$ana = match (true) {
    $uyg !== null => $tlx($uyg['son']),
    $orn !== null => ($orn['oran'] >= 0 ? '+' : '−') . $pct(abs($orn['oran'])),
    $esk !== null => $tlx($esk['eski']),
    default => '—',
};
$anaEtiket = ['zam' => 'Zamlı tutar', 'indirim' => 'İndirimli tutar', 'oran' => 'Değişim oranı', 'eski' => 'Eski fiyat'][$mod];
$kelime = $mod === 'indirim' ? 'indirim' : 'zam';
?>
<div class="tool-layout" data-zam>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="zam-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="zam-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="zam-mod-lbl">Hesaplama türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="zam-mod-lbl">
        <?php foreach (Calculator::MODLAR as $k => $ad): ?><label><input type="radio" name="mod" value="<?= e($k) ?>"<?= $chk('mod', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>

    <div data-only="zam indirim"<?= $gizle('zam indirim') ?>>
      <label class="fld"><span>Fiyat veya maaş</span>
        <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 45.000,00"<?= $inv('tutar') ?>><b>TL</b></span>
      </label>
      <?php for ($i = 1; $i <= Calculator::ADIM; $i++): ?>
        <label class="fld"><span><?= $i ?>. <span data-kelime><?= $kelime ?></span> oranı<?= $i > 1 ? ' (isteğe bağlı)' : '' ?></span>
          <span class="input-suffix"><input type="text" name="o<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in['o' . $i]) ?>" placeholder="<?= $i === 1 ? 'Örn. 10' : 'Boş: yok' ?>"<?= $inv('o' . $i) ?>><b>%</b></span>
        </label>
      <?php endfor; ?>
      <small class="muted zam-ipucu">Birden çok oran girildiğinde her biri bir önceki sonucun üzerine uygulanır (ör. önce %10, sonra %5).</small>
    </div>

    <div data-only="oran"<?= $gizle('oran') ?>>
      <div class="fld-row">
        <label class="fld"><span>Eski fiyat</span>
          <span class="input-suffix"><input type="text" name="eski" inputmode="decimal" autocomplete="off" value="<?= e($in['eski']) ?>" placeholder="Örn. 1.250,00"<?= $inv('eski') ?>><b>TL</b></span>
        </label>
        <label class="fld"><span>Yeni fiyat</span>
          <span class="input-suffix"><input type="text" name="yeni" inputmode="decimal" autocomplete="off" value="<?= e($in['yeni']) ?>" placeholder="Örn. 1.400,00"<?= $inv('yeni') ?>><b>TL</b></span>
        </label>
      </div>
    </div>

    <div data-only="eski"<?= $gizle('eski') ?>>
      <fieldset>
        <legend id="zam-yon-lbl">Bilinen fiyat</legend>
        <div class="seg" role="radiogroup" aria-labelledby="zam-yon-lbl">
          <label><input type="radio" name="yon" value="zam"<?= $chk('yon', 'zam') ?>><span>Zamlı fiyat</span></label>
          <label><input type="radio" name="yon" value="indirim"<?= $chk('yon', 'indirim') ?>><span>İndirimli fiyat</span></label>
        </div>
      </fieldset>
      <div class="fld-row">
        <label class="fld"><span>Bugünkü fiyat</span>
          <span class="input-suffix"><input type="text" name="son" inputmode="decimal" autocomplete="off" value="<?= e($in['son']) ?>" placeholder="Örn. 1.380,00"<?= $inv('son') ?>><b>TL</b></span>
        </label>
        <label class="fld"><span>Uygulanan oran</span>
          <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 15"<?= $inv('oran') ?>><b>%</b></span>
        </label>
      </div>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="anaEtiket"><?= e($anaEtiket) ?></span><b data-o="ana"><?= e($ana) ?></b></div>
    <table class="tbl" id="zam-sonuc">
      <caption class="sr-only">Zam ve indirim sonucu</caption>
      <tbody>
        <tr data-only="zam indirim"<?= $gizle('zam indirim') ?>><td>İlk tutar</td><td class="r" data-o="tutar"><?= $tlx($uyg['tutar'] ?? null) ?></td></tr>
        <tr data-only="zam indirim"<?= $gizle('zam indirim') ?>><td data-o="farkEtiket"><?= $mod === 'indirim' ? 'Toplam indirim tutarı' : 'Toplam zam tutarı' ?></td><td class="r" data-o="fark"><?= $uyg ? $tlx(abs($uyg['fark'])) : '—' ?></td></tr>
        <tr data-only="zam indirim"<?= $gizle('zam indirim') ?>><td data-o="oranEtiket"><?= $mod === 'indirim' ? 'Toplam indirim oranı' : 'Toplam zam oranı' ?></td><td class="r" data-o="toplamOran"><?= $uyg ? $pct(abs($uyg['toplamOran'])) : '—' ?></td></tr>
        <tr class="total" data-only="zam indirim"<?= $gizle('zam indirim') ?>><td data-o="sonEtiket"><?= $mod === 'indirim' ? 'İndirimli tutar' : 'Zamlı tutar' ?></td><td class="r" data-o="son"><?= $tlx($uyg['son'] ?? null) ?></td></tr>
        <tr data-only="oran"<?= $gizle('oran') ?>><td>Fiyat farkı</td><td class="r" data-o="oFark"><?= $orn ? ($orn['fark'] < 0 ? '−' : '') . $tlx(abs($orn['fark'])) : '—' ?></td></tr>
        <tr class="total" data-only="oran"<?= $gizle('oran') ?>><td data-o="oEtiket"><?= $orn && $orn['oran'] < 0 ? 'İndirim oranı' : 'Zam oranı' ?></td><td class="r" data-o="oOran"><?= $orn ? $pct(abs($orn['oran'])) : '—' ?></td></tr>
        <tr data-only="oran"<?= $gizle('oran') ?>><td>Yeni fiyat / eski fiyat</td><td class="r" data-o="oKat"><?= $orn ? e(Num::format($orn['kat'], 4)) . ' kat' : '—' ?></td></tr>
        <tr data-only="eski"<?= $gizle('eski') ?>><td>Bugünkü fiyat</td><td class="r" data-o="eSon"><?= $tlx($esk['son'] ?? null) ?></td></tr>
        <tr data-only="eski"<?= $gizle('eski') ?>><td data-o="eFarkEtiket"><?= $in['yon'] === 'indirim' ? 'Yapılan indirim' : 'Yapılan zam' ?></td><td class="r" data-o="eFark"><?= $esk ? $tlx(abs($esk['fark'])) : '—' ?></td></tr>
        <tr class="total" data-only="eski"<?= $gizle('eski') ?>><td>Eski fiyat</td><td class="r" data-o="eEski"><?= $tlx($esk['eski'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#zam-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="not"><?php if ($orn): ?><?= $orn['oran'] < 0 ? 'Fiyat düşmüş; oran eski fiyata göre indirim oranıdır.' : 'Oran eski fiyata göre hesaplanır: (yeni − eski) / eski × 100.' ?><?php elseif ($esk): ?>Eski fiyat = bugünkü fiyat / (1 <?= $esk['yon'] === 'indirim' ? '−' : '+' ?> oran / 100). Bugünkü fiyattan oranı düşmek eski fiyatı vermez.<?php else: ?>Ardışık oranlar toplanmaz, bir önceki sonucun üzerine uygulanır.<?php endif; ?></p>
  </section>
</div>

<section class="plan-wrap" data-adim-wrap<?= $uyg && count($uyg['rows']) > 1 ? '' : ' hidden' ?>>
  <h2>Adım adım hesap</h2>
  <div class="table-wrap" tabindex="0" aria-label="Adım tablosu, yatay kaydırılabilir">
    <table class="tbl" id="zam-adim">
      <thead><tr><th scope="col">Adım</th><th scope="col" class="r">Oran</th><th scope="col" class="r">Önceki tutar</th><th scope="col" class="r">Fark</th><th scope="col" class="r">Yeni tutar</th></tr></thead>
      <tbody data-adim>
        <?php if ($uyg): foreach ($uyg['rows'] as $r): ?>
          <tr><td><?= (int) $r['no'] ?></td><td class="r"><?= ($uyg['mod'] === 'indirim' ? '−' : '+') . e($pct($r['oran'])) ?></td><td class="r"><?= tl(Num::round2($r['once'])) ?></td><td class="r"><?= ($r['fark'] < 0 ? '−' : '+') . tl(Num::round2(abs($r['fark']))) ?></td><td class="r"><?= tl(Num::round2($r['sonra'])) ?></td></tr>
        <?php endforeach; endif; ?>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('zam') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/zam.js')) ?>" defer></script>
<?php $this->end(); ?>
