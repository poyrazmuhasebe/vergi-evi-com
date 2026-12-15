<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$out = static fn (?array $v, string $k): string => $v ? tl($v[$k]) . ' TL' : '—';
$pct = static fn (float $n): string => '%' . rtrim(rtrim(number_format($n, 2, ',', '.'), '0'), ',');
$zorunlu = $in['statu'] === 'zorunlu';
// Erişilebilirlik: hata mesajı → hatalı alan(lar); aynı tablo betikte de kullanılır (JS ve sunucu aynı alanları işaretler).
$hataMap = [
    'Sigortalılık türünü' => ['statu'],
    'Kazanç seçimini' => ['secim'],
    'Ay sayısı' => ['ay'],
    'Prime esas kazancı' => ['kazanc'],
    'Kazancı yalnızca' => ['kazanc'],
];
$hataAlan = [];
foreach ($hata ? $hataMap : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $a;
        break;
    }
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="bagkurprimi-hata"' : '';
?>
<div class="tool-layout arac-bagkurprimi" data-bagkur>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="bagkurprimi-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="bagkurprimi-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="bagkurprimi-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="bagkur-statu-lbl">Sigortalılık türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="bagkur-statu-lbl"<?= $inv('statu') ?>>
        <label><input type="radio" name="statu" value="zorunlu" <?= $zorunlu ? 'checked' : '' ?>><span>Zorunlu Bağ-Kur (4/b)</span></label>
        <label><input type="radio" name="statu" value="istege" <?= !$zorunlu ? 'checked' : '' ?>><span>İsteğe bağlı</span></label>
      </div>
    </fieldset>
    <fieldset>
      <legend id="bagkur-secim-lbl">Prime esas kazanç</legend>
      <div class="seg" role="radiogroup" aria-labelledby="bagkur-secim-lbl"<?= $inv('secim') ?>>
        <label><input type="radio" name="secim" value="taban" <?= $in['secim'] === 'taban' ? 'checked' : '' ?>><span>Taban</span></label>
        <label><input type="radio" name="secim" value="tavan" <?= $in['secim'] === 'tavan' ? 'checked' : '' ?>><span>Tavan</span></label>
        <label><input type="radio" name="secim" value="tutar" <?= $in['secim'] === 'tutar' ? 'checked' : '' ?>><span>Tutar gir</span></label>
      </div>
      <small>Taban <?= e(tl($p['taban'])) ?>&nbsp;TL (asgari ücret), tavan <?= e(tl($p['tavan'])) ?>&nbsp;TL.</small>
    </fieldset>
    <label class="fld"><span>Beyan edilen aylık kazanç</span>
      <span class="input-suffix"><input type="text" name="kazanc" inputmode="decimal" autocomplete="off" value="<?= e($in['kazanc']) ?>" placeholder="Örn. 50.000,00"<?= $inv('kazanc') ?>><b>TL</b></span>
      <small>"Tutar gir" seçiliyken kullanılır. Taban ile tavan arasında olmalıdır.</small>
    </label>
    <label class="fld"><span>Ay sayısı</span>
      <select name="ay"<?= $inv('ay') ?>>
        <?php for ($i = 1; $i <= 12; $i++): ?><option value="<?= $i ?>" <?= $in['ay'] === (string) $i ? 'selected' : '' ?>><?= $i ?> ay</option><?php endfor; ?>
      </select>
    </label>
    <label class="check" data-indirim-kutu><input type="checkbox" name="indirim" value="1" <?= $in['indirim'] ? 'checked' : '' ?><?= $zorunlu ? '' : ' disabled' ?>> 5 puan Hazine indirimi (vadesi geçmiş prim borcu yok, prim süresinde ödeniyor)</label>
    <button class="btn btn-primary btn-block mt-4" type="submit">Bağ-Kur primini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Aylık ödenecek prim</span><b data-o="aylik"><?= $out($v, 'aylik') ?></b></div>
    <table class="tbl" id="bagkur-sonuc">
      <caption class="sr-only">Bağ-Kur primi hesaplama sonucu</caption>
      <tbody>
        <tr><td>Prime esas kazanç</td><td class="r" data-o="pek"><?= $out($v, 'pek') ?></td></tr>
        <tr><td>Malullük, yaşlılık, ölüm (<span data-o-r="myo"><?= e($pct($zorunlu ? $p['myo'] : $p['istege'] - $p['istegeGss'])) ?></span>)</td><td class="r" data-o="myo"><?= $out($v, 'myo') ?></td></tr>
        <tr><td>Genel sağlık sigortası (<span data-o-r="gss"><?= e($pct($zorunlu ? $p['gss'] : $p['istegeGss'])) ?></span>)</td><td class="r" data-o="gss"><?= $out($v, 'gss') ?></td></tr>
        <tr><td>Kısa vadeli sigorta (<span data-o-r="kv"><?= e($pct($zorunlu ? $p['kv'] : 0)) ?></span>)</td><td class="r" data-o="kv"><?= $out($v, 'kv') ?></td></tr>
        <tr><td>Toplam prim (<span data-o-r="oran"><?= e($pct($v ? $v['oran'] : $p['myo'] + $p['gss'] + $p['kv'])) ?></span>)</td><td class="r" data-o="toplam"><?= $out($v, 'toplam') ?></td></tr>
        <tr><td>Hazine indirimi (<?= e($pct($p['indirim'])) ?>)</td><td class="r" data-o="indirim"><?= $v ? '−' . tl($v['indirim']) . ' TL' : '—' ?></td></tr>
        <tr class="total"><td>Aylık ödenecek</td><td class="r" data-o="aylik2"><?= $out($v, 'aylik') ?></td></tr>
        <tr><td><span data-o-ay><?= $v ? (int) $v['ay'] : (int) $in['ay'] ?></span> aylık toplam</td><td class="r" data-o="yillik"><?= $out($v, 'yillik') ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-warning mt-4" data-o-uyari <?= $v && ($v['altinda'] || $v['ustunde']) ? '' : 'hidden' ?>><?php
      if ($v && $v['altinda']) {
          echo 'Girdiğiniz tutar alt sınırın altında; prim taban kazanç (' . e(tl($p['taban'])) . ' TL) üzerinden hesaplandı.';
      } elseif ($v && $v['ustunde']) {
          echo 'Girdiğiniz tutar üst sınırı aşıyor; prim tavan kazanç (' . e(tl($p['tavan'])) . ' TL) üzerinden hesaplandı.';
      }
    ?></div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#bagkur-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e((string) \App\Core\BaslikYili::aracYili($tool['slug'])) ?> parametreleri: taban <?= e(tl($p['taban'])) ?>&nbsp;TL, tavan <?= e(tl($p['tavan'])) ?>&nbsp;TL; 4/b oranı <?= e($pct($p['myo'] + $p['gss'] + $p['kv'])) ?> (indirimli <?= e($pct($p['myo'] + $p['gss'] + $p['kv'] - $p['indirim'])) ?>), isteğe bağlı <?= e($pct($p['istege'])) ?>. Tutarlar kuruşa yuvarlanır; kesin tahakkuk SGK kayıtlarına göre yapılır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['bagkur_myo_orani', 'bagkur_gss_orani', 'bagkur_kisa_vade_orani', 'bagkur_indirim_puani', 'bagkur_istege_orani', 'bagkur_istege_gss_orani']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="bagkurprimi-js"><?= json_encode(['HM' => $hataMap], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('bagkurprimi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/bagkurprimi.js')) ?>" defer></script>
<?php $this->end(); ?>
