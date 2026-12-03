<?php
/** @var App\Core\View $this */
use App\Core\Num;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl(Num::round2($n)) . ' TL';
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="fgk-hata"' : '';
$durum = static function (?array $v): string {
    if (!$v) {
        return '—';
    }
    if ($v['kapsamDisi']) {
        return 'Kapsam dışı (kredi ve finans kuruluşu)';
    }
    return $v['kisitYok'] ? 'Uygulanmaz: yabancı kaynak öz kaynağı aşmıyor' : 'Uygulanır: yabancı kaynak öz kaynağı aşıyor';
};
?>
<div class="tool-layout" data-fgk data-oran="<?= e((string) $oran) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="fgk-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="fgk-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="fgk-kapsam-lbl">İşletme türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="fgk-kapsam-lbl">
        <label><input type="radio" name="kapsam" value="genel"<?= $in['kapsam'] === 'genel' ? ' checked' : '' ?>><span>Diğer işletmeler</span></label>
        <label><input type="radio" name="kapsam" value="finans"<?= $in['kapsam'] === 'finans' ? ' checked' : '' ?>><span>Kredi / finans kuruluşu</span></label>
      </div>
      <small>Kapsam dışı: kredi kuruluşları, finansal kuruluşlar, finansal kiralama, faktoring ve finansman şirketleri.</small>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Yabancı kaynaklar toplamı</span>
        <span class="input-suffix"><input type="text" name="yabanci" inputmode="decimal" autocomplete="off" value="<?= e($in['yabanci']) ?>" placeholder="Örn. 85.000.000,00"<?= $inv('yabanci') ?>><b>TL</b></span>
        <small>Bilançodaki kısa ve uzun vadeli yabancı kaynaklar (3 ve 4 grubu).</small></label>
      <label class="fld"><span>Öz kaynaklar</span>
        <span class="input-suffix"><input type="text" name="ozkaynak" inputmode="decimal" autocomplete="off" value="<?= e($in['ozkaynak']) ?>" placeholder="Örn. 34.000.000,00"<?= $inv('ozkaynak') ?>><b>TL</b></span>
        <small>Dönem sonu VUK bilançosu (5 grubu, dönem kârı dahil). Negatifse başına eksi yazın.</small></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Gider yazılan finansman giderleri</span>
        <span class="input-suffix"><input type="text" name="gider" inputmode="decimal" autocomplete="off" value="<?= e($in['gider']) ?>" placeholder="Örn. 12.600.000,00"<?= $inv('gider') ?>><b>TL</b></span>
        <small>Yabancı kaynaklara ait faiz, komisyon, vade farkı, kâr payı, kur farkı vb.</small></label>
      <label class="fld"><span>Bunun yatırım maliyetine eklenen kısmı</span>
        <span class="input-suffix"><input type="text" name="yatirim" inputmode="decimal" autocomplete="off" value="<?= e($in['yatirim']) ?>" placeholder="0,00"<?= $inv('yatirim') ?>><b>TL</b></span>
        <small>Giderler arasında girdiyseniz düşülür; yatırım maliyetine eklenenler kısıtlamaya konu olmaz.</small></label>
    </div>
    <button class="btn btn-primary btn-block mt-4" type="submit">Kısıtlamayı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>KKEG (kabul edilmeyen finansman gideri)</span><b data-o="kkeg"><?= $tlx($v['kkeg'] ?? null) ?></b></div>
    <table class="tbl" id="fgk-sonuc">
      <caption class="sr-only">Finansman gider kısıtlaması sonucu</caption>
      <tbody>
        <tr><td>Durum</td><td class="r" data-o="durum"><?= e($durum($v)) ?></td></tr>
        <tr><td>Öz kaynağı aşan yabancı kaynak</td><td class="r" data-o="asan"><?= $tlx($v['asan'] ?? null) ?></td></tr>
        <tr><td>Aşım oranı (aşan ÷ yabancı kaynak)</td><td class="r" data-o="asimOrani"><?= $v ? e('%' . Num::format($v['asimOrani'] * 100, 4)) : '—' ?></td></tr>
        <tr><td>Kısıtlamaya esas finansman gideri</td><td class="r" data-o="netGider"><?= $tlx($v['netGider'] ?? null) ?></td></tr>
        <tr><td>Aşan kısma isabet eden gider</td><td class="r" data-o="konu"><?= $tlx($v['konu'] ?? null) ?></td></tr>
        <tr class="total"><td>KKEG (<span data-o-oran>%<?= e(Num::format($oran)) ?></span>)</td><td class="r" data-o="kkeg2"><?= $tlx($v['kkeg'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#fgk-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o-param>Kısıtlama oranı %<?= e(Num::format($oran)) ?> (3490 sayılı Cumhurbaşkanı Kararı, 01.01.2021'den itibaren). KKEG tutarı beyannamede kâra eklenir; muhasebe kaydında gider olarak kalır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['fgk_oran']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/fgk.js')) ?>" defer></script>
<?php $this->end(); ?>
