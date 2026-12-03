<?php
/** @var App\Core\View $this */
use App\Tools\Kidemkarsilik\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$satirlar = $in['satirlar'];
while (count($satirlar) < 3) {
    $satirlar[] = ['giris' => '', 'brut' => '', 'ek' => ''];
}
$tmsAcik = $in['tms'];
$farkMetni = static fn (array $s): string => $s['fark'] < 0 ? '−' . tl(-$s['fark']) . ' TL' : tl($s['fark']) . ' TL';
?>
<div class="tool-layout" data-kidemkarsilik data-azami="<?= Calculator::AZAMI ?>" data-temel-yil="<?= (int) App\Core\Tax::baseYear() ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" data-err hidden role="alert"></div>
    <label class="fld"><span>Değerleme günü</span>
      <input type="date" name="degerleme" min="2000-01-01" max="2100-12-31" value="<?= e($in['degerleme']) ?>">
      <small>Bilanço günü. Kıdem tavanı bu tarihte yürürlükteki tutardır.</small>
    </label>
    <fieldset>
      <legend>Çalışanlar</legend>
      <div data-body>
        <?php foreach ($satirlar as $i => $x): $n = $i + 1; ?>
          <div class="kk-row" data-satir>
            <div class="kk-no"><span data-no><?= $n ?>. çalışan</span><button class="btn btn-ghost btn-sm" type="button" data-sil hidden aria-label="<?= $n ?>. çalışanı sil"><?= icon('trash') ?></button></div>
            <label class="kk-giris"><span>İşe giriş tarihi</span>
              <input type="date" name="giris[]" min="1950-01-01" max="2100-12-31" value="<?= e($x['giris']) ?>" aria-label="<?= $n ?>. çalışan işe giriş tarihi"></label>
            <label><span>Aylık brüt ücret (TL)</span>
              <input type="text" name="brut[]" inputmode="decimal" autocomplete="off" value="<?= e($x['brut']) ?>" placeholder="Örn. 60.000,00" aria-label="<?= $n ?>. çalışan aylık brüt ücret"></label>
            <label><span>Ek ödemeler (TL/ay)</span>
              <input type="text" name="ek[]" inputmode="decimal" autocomplete="off" value="<?= e($x['ek']) ?>" placeholder="0,00" aria-label="<?= $n ?>. çalışan düzenli ek ödemeler"></label>
          </div>
        <?php endforeach; ?>
      </div>
      <button class="btn btn-ghost btn-sm mt-2" type="button" data-ekle hidden><?= icon('plus') ?> Çalışan ekle</button>
      <small class="muted kk-ipucu">Ek ödemeler: yol, yemek, ikramiyenin aylık payı gibi süreklilik arz eden ödemeler (giydirilmiş ücret). Boş satırlar dikkate alınmaz.</small>
    </fieldset>
    <details class="adv"<?= $in['tavan'] !== '' || $in['mevcut'] !== '' || $in['yildan_az'] ? ' open' : '' ?>>
      <summary>Tavan, önceki bakiye ve kapsam</summary>
      <div class="fld-row mt-3">
        <label class="fld"><span>Kıdem tavanı (elle)</span>
          <span class="input-suffix"><input type="text" name="tavan" inputmode="decimal" autocomplete="off" value="<?= e($in['tavan']) ?>" placeholder="Otomatik"><b>TL</b></span>
          <small>Boş bırakılırsa değerleme günündeki tavan kullanılır.</small></label>
        <label class="fld"><span>Önceki dönemden devreden karşılık</span>
          <span class="input-suffix"><input type="text" name="mevcut" inputmode="decimal" autocomplete="off" value="<?= e($in['mevcut']) ?>" placeholder="0,00"><b>TL</b></span>
          <small>472 hesabının değerleme öncesi bakiyesi.</small></label>
      </div>
      <label class="check"><input type="checkbox" name="yildan_az" value="1"<?= $in['yildan_az'] ? ' checked' : '' ?>> Bir yılını doldurmayan çalışanları da dahil et</label>
    </details>
    <details class="adv"<?= $tmsAcik ? ' open' : '' ?>>
      <summary>TMS 19 basit tahmin</summary>
      <label class="check mt-3"><input type="checkbox" name="tms" value="1"<?= $tmsAcik ? ' checked' : '' ?>> Basit TMS 19 tahminini hesapla ve kayda esas al</label>
      <div class="fld-row">
        <label class="fld"><span>Yıllık iskonto oranı</span>
          <span class="input-suffix"><input type="text" name="iskonto" inputmode="decimal" autocomplete="off" value="<?= e($in['iskonto']) ?>" placeholder="Örn. 28"><b>%</b></span></label>
        <label class="fld"><span>Yıllık ücret / tavan artışı</span>
          <span class="input-suffix"><input type="text" name="artis" inputmode="decimal" autocomplete="off" value="<?= e($in['artis']) ?>" placeholder="Örn. 24"><b>%</b></span></label>
      </div>
      <div class="fld-row">
        <label class="fld"><span>Ayrılmaya kadar beklenen süre</span>
          <span class="input-suffix"><input type="text" name="sure" inputmode="decimal" autocomplete="off" value="<?= e($in['sure']) ?>" placeholder="Örn. 8"><b>yıl</b></span></label>
        <label class="fld"><span>Tazminat alarak ayrılma olasılığı</span>
          <span class="input-suffix"><input type="text" name="olasilik" inputmode="decimal" autocomplete="off" value="<?= e($in['olasilik']) ?>" placeholder="Örn. 60"><b>%</b></span></label>
      </div>
      <small class="muted">Aktüeryal değerleme değildir: tüm çalışanlara aynı varsayımlar uygulanır. TMS 19 raporlamasında aktüerya hesabı kullanın.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Karşılığı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Kıdem tazminatı karşılığı</span><b data-o="esasToplam"><?= $tlx($s['esasToplam'] ?? null) ?></b></div>
    <table class="tbl" id="kk-ozet">
      <caption class="sr-only">Karşılık özeti</caption>
      <tbody>
        <tr><td>Değerleme günündeki kıdem tavanı</td><td class="r" data-o="tavan"><?= $tlx($s['tavan'] ?? null) ?></td></tr>
        <tr><td>Kanuni tutar (değerleme gününde ayrılsalar)</td><td class="r" data-o="kanuni"><?= $tlx($s['kanuni'] ?? null) ?></td></tr>
        <tr><td>TMS 19 basit tahmin</td><td class="r" data-o="tms"><?= $s && $s['tms'] !== null ? $tlx($s['tms']) : '—' ?></td></tr>
        <tr><td>Önceki dönemden devreden karşılık</td><td class="r" data-o="mevcut"><?= $tlx($s['mevcut'] ?? null) ?></td></tr>
        <tr class="total"><td>Bu dönem ayrılacak (iptal edilecek) tutar</td><td class="r" data-o="fark"><?= $s ? e($farkMetni($s)) : '—' ?></td></tr>
        <tr><td>Beyannamede KKEG olarak eklenecek</td><td class="r" data-o="kkeg"><?= $tlx($s['kkeg'] ?? null) ?></td></tr>
        <tr><td>Hesaba dahil / dışı çalışan</td><td class="r" data-o="sayi"><?= $s ? (int) $s['dahil'] . ' / ' . (int) $s['haric'] : '—' ?></td></tr>
      </tbody>
    </table>
    <h3 class="kk-alt-baslik">Önerilen muhasebe kaydı</h3>
    <div class="table-wrap">
      <table class="tbl" id="kk-kayit">
        <caption class="sr-only">Önerilen yevmiye kaydı</caption>
        <thead><tr><th scope="col">Borç</th><th scope="col">Alacak</th><th scope="col" class="r">Tutar</th></tr></thead>
        <tbody data-kayit>
          <?php if ($s && $s['kayit']): ?><tr><td><?= e($s['kayit'][0]) ?></td><td><?= e($s['kayit'][1]) ?></td><td class="r"><?= tl($s['kayit'][2]) ?></td></tr><?php endif; ?>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kk-detay">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Kıdem tazminatı karşılığı vergi matrahının tespitinde gider yazılamaz; ayrılan tutar KKEG olarak beyannamede kâra eklenir, tazminat fiilen ödendiği dönemde gider olur. Kayıttaki 654 yerine 7/A seçeneğinde ilgili gider hesabı (ör. 770) kullanılabilir. Tek bir çalışanın tazminatını hesaplamak için <a href="<?= e(path('/araclar/kidem-tazminati-hesaplama')) ?>">kıdem tazminatı aracını</a> kullanın.</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $s ? '' : ' hidden' ?>>
  <h2>Çalışan bazında karşılık</h2>
  <div class="table-wrap" tabindex="0" aria-label="Çalışan tablosu, yatay kaydırılabilir">
    <table class="tbl" id="kk-detay">
      <thead><tr><th scope="col">#</th><th scope="col">Giriş</th><th scope="col">Kıdem</th><th scope="col" class="r">Giydirilmiş ücret</th><th scope="col" class="r">Esas ücret</th><th scope="col" class="r">Kanuni tutar</th><th scope="col" class="r">TMS 19 tahmin</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($s['rows'] ?? [] as $r): ?>
          <tr><td><?= (int) $r['no'] ?></td><td><?= e($r['giris']) ?></td><td><?= e(Calculator::sureMetni($r['sure'])) ?><?= $r['kidemli'] ? '' : ' (1 yıldan az)' ?></td><td class="r"><?= tl($r['giydirilmis']) ?></td><td class="r"><?= tl($r['esas']) ?><?= $r['tavanli'] ? ' (tavan)' : '' ?></td><td class="r"><?= tl($r['kanuni']) ?></td><td class="r"><?= $r['tms'] !== null ? tl($r['tms']) : '—' ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kidemkarsilik') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kidemkarsilik.js')) ?>" defer></script>
<?php $this->end(); ?>
