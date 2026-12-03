<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Dovizcevirici\Calculator;
use App\Tools\Dovizcevirici\TcmbKur;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="dc-hata"' : '';
$r = $sonuc;
$kurx = static fn (?float $v): string => $v === null ? '—' : Num::format($v, 6);
$ad = static fn (string $k): string => Calculator::DOVIZLER[$k] ?? $k;
$tarihKur = $gun['tarih'] ?? null;
$notlar = $gun['notlar'] ?? [];
$turAd = TcmbKur::TURLER[$in['tur']][1];
$gk = static fn (string $k): string => $k === 'TRY' ? 'TL' : $k; // gösterimde TL
?>
<div class="tool-layout" data-dovizcevirici data-kur-url="<?= e(path('/araclar/' . $tool['slug'] . '/kur')) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="dc-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="dc-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>Tutar</span>
        <input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 1.000" aria-required="true"<?= $inv('tutar') ?>>
      </label>
      <label class="fld"><span>Kur tarihi</span>
        <input type="date" name="tarih" min="<?= e(TcmbKur::ILK_TARIH) ?>" max="<?= e($bugun) ?>" value="<?= e($in['tarih']) ?>"<?= $inv('tarih') ?>>
        <small>Geçmiş bir günün kurunu da seçebilirsiniz.</small>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Kaynak döviz</span>
        <select name="kaynak"<?= $inv('kaynak') ?>>
          <?php foreach (Calculator::DOVIZLER as $k => $a): ?><option value="<?= e($k) ?>"<?= $in['kaynak'] === $k ? ' selected' : '' ?>><?= e($k . ' – ' . $a) ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="fld"><span>Hedef döviz</span>
        <select name="hedef"<?= $inv('hedef') ?>>
          <?php foreach (Calculator::DOVIZLER as $k => $a): ?><option value="<?= e($k) ?>"<?= $in['hedef'] === $k ? ' selected' : '' ?>><?= e($k . ' – ' . $a) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <label class="fld"><span>Kur türü</span>
      <select name="tur"<?= $inv('tur') ?>>
        <?php foreach (TcmbKur::TURLER as $k => [, $etiket]): ?><option value="<?= e($k) ?>"<?= $in['tur'] === $k ? ' selected' : '' ?>><?= e($etiket) ?></option><?php endforeach; ?>
      </select>
      <small>VUK değerlemesinde döviz alış kullanılır (Bakanlıkça kur ilan edilmeyen günlerde kasadaki efektifte efektif alış; 31 Aralık'ta tebliğdeki tek kur). Çapraz çevirmede iki döviz için aynı tür uygulanır.</small>
    </label>
    <fieldset>
      <legend id="dc-esas-lbl">Tarih esası</legend>
      <div class="seg" role="radiogroup" aria-labelledby="dc-esas-lbl">
        <label><input type="radio" name="esas" value="ilan"<?= $in['esas'] === 'ilan' ? ' checked' : '' ?>><span>O gün ilan edilen</span></label>
        <label><input type="radio" name="esas" value="gecerli"<?= $in['esas'] === 'gecerli' ? ' checked' : '' ?>><span>O gün geçerli olan</span></label>
      </div>
      <small>TCMB kurları her iş günü 15.30 civarında ilan edilir ve ertesi gün Resmî Gazete'de yayımlanır. "O gün geçerli olan", önceki iş günü ilan edilen kurdur (dönem sonu değerlemesinde kullanılan kur).</small>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">Çevir</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Sonuç</span><b data-o="sonuc"><?= $r ? e(tl($r['sonuc']) . ' ' . $gk($in['hedef'])) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl">
        <caption class="sr-only">Çevirme dökümü</caption>
        <tbody>
          <tr><td>Kur tarihi (TCMB)</td><td class="r" data-o="kur_tarihi"><?= $tarihKur ? e(TcmbKur::dmy($tarihKur)) : '—' ?></td></tr>
          <tr><td>Kur türü</td><td class="r" data-o="tur"><?= e($turAd) ?></td></tr>
          <tr><td>Kaynak kuru</td><td class="r" data-o="kaynak_kur"><?= $r ? e($in['kaynak'] === 'TRY' ? '1' : $kurx($f['kaynak_kur']) . ' TL / ' . (int) $f['kaynak_birim'] . ' ' . $in['kaynak']) : '—' ?></td></tr>
          <tr><td>Hedef kuru</td><td class="r" data-o="hedef_kur"><?= $r ? e($in['hedef'] === 'TRY' ? '1' : $kurx($f['hedef_kur']) . ' TL / ' . (int) $f['hedef_birim'] . ' ' . $in['hedef']) : '—' ?></td></tr>
          <tr><td>TL karşılığı</td><td class="r" data-o="tl_tutari"><?= $r ? e(tl($r['tl_tutari'])) . ' TL' : '—' ?></td></tr>
          <tr class="total"><td>Çapraz kur</td><td class="r" data-o="capraz"><?= $r ? e('1 ' . $gk($in['kaynak']) . ' = ' . Num::format($r['capraz_kur'], 6) . ' ' . $gk($in['hedef'])) : '—' ?></td></tr>
          <tr><td>Ters kur</td><td class="r" data-o="ters"><?= $r ? e('1 ' . $gk($in['hedef']) . ' = ' . Num::format($r['ters_kur'], 6) . ' ' . $gk($in['kaynak'])) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="alert alert-warning"><strong>Bilgilendirme amaçlıdır.</strong> TCMB kurları gösterge niteliğindedir; bankaların ve döviz bürolarının uyguladığı kurlar farklıdır. Kur TCMB'nin tarihli dosyasından alınır; alınamazsa hesap yapılmaz.</p>
  </section>
</div>

<section class="plan-wrap" data-gun-wrap<?= $gun && $gun['kurlar'] ? '' : ' hidden' ?>>
  <h2>TCMB gösterge kurları <span data-o="gun_baslik"><?= $tarihKur ? '(' . e(TcmbKur::dmy($tarihKur)) . ($gun['bulten'] ? ', bülten ' . e($gun['bulten']) : '') . ')' : '' ?></span></h2>
  <div class="table-wrap" tabindex="0" aria-label="Günün kur tablosu, yatay kaydırılabilir">
    <table class="tbl" id="dc-gun">
      <thead><tr><th scope="col">Döviz</th><th scope="col" class="r">Birim</th><th scope="col" class="r">Döviz alış</th><th scope="col" class="r">Döviz satış</th><th scope="col" class="r">Efektif alış</th><th scope="col" class="r">Efektif satış</th></tr></thead>
      <tbody data-gun>
        <?php foreach ($gun['kurlar'] ?? [] as $k => $v): ?>
          <tr><td><?= e($k . ' – ' . (Calculator::DOVIZLER[$k] ?? $v['isim'])) ?></td><td class="r"><?= (int) $v['birim'] ?></td><td class="r"><?= e($kurx($v['doviz_alis'])) ?></td><td class="r"><?= e($kurx($v['doviz_satis'])) ?></td><td class="r"><?= e($kurx($v['efektif_alis'])) ?></td><td class="r"><?= e($kurx($v['efektif_satis'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="muted">Kaynak: Türkiye Cumhuriyet Merkez Bankası, gösterge niteliğindeki kurlar (tcmb.gov.tr). Kurlar TL cinsindendir; birim sütunu kurun kaç birim döviz için verildiğini gösterir.</p>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="dovizcevirici-js"><?= json_encode([
    'DOVIZLER' => Calculator::DOVIZLER,
    'TURLER' => array_map(static fn (array $t): string => $t[1], TcmbKur::TURLER),
    'gun' => $gun && $gun['tarih'] ? ['istenen' => $gun['istenen'], 'esas' => $gun['esas'], 'tarih' => $gun['tarih'], 'bulten' => $gun['bulten'], 'kurlar' => $gun['kurlar'], 'notlar' => $gun['notlar']] : null,
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('dovizcevirici') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/dovizcevirici.js')) ?>" defer></script>
<?php $this->end(); ?>
