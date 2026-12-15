<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Emekliikramiye\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="emekliikramiye-hata"' : '';
$T = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$K = static fn (?float $n, int $b = 6): string => $n === null ? '—' : Num::format($n, $b);
$tarihTr = static fn (string $t): string => substr($t, 8, 2) . '.' . substr($t, 5, 2) . '.' . substr($t, 0, 4);
$kt = Calculator::katsayilar();
?>
<div class="tool-layout" data-emekliikramiye data-katsayi-ipucu="<?= e(Calculator::katsayiIpucu()) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="emekliikramiye-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="emekliikramiye-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Emeklilik (ilişik kesme) tarihi</span>
      <input type="date" name="tarih" value="<?= e($in['tarih']) ?>" required<?= $inv('tarih') ?>>
      <small>Katsayı bu tarihin yarıyılına göre seçilir (Ocak–Haziran / Temmuz–Aralık).</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Derece</span>
        <select name="derece"<?= $inv('derece') ?>>
          <?php for ($i = 1; $i <= 15; $i++): ?><option value="<?= $i ?>"<?= $in['derece'] === (string) $i ? ' selected' : '' ?>><?= $i ?>. derece</option><?php endfor; ?>
        </select>
      </label>
      <label class="fld"><span>Kademe</span>
        <select name="kademe"<?= $inv('kademe') ?>>
          <?php for ($i = 1; $i <= 9; $i++): ?><option value="<?= $i ?>"<?= $in['kademe'] === (string) $i ? ' selected' : '' ?>><?= $i ?>. kademe</option><?php endfor; ?>
        </select>
      </label>
    </div>
    <label class="fld"><span>Ek gösterge</span>
      <input type="text" name="ek" inputmode="numeric" autocomplete="off" value="<?= e($in['ek']) ?>" placeholder="Örn. 3600 (yoksa boş)"<?= $inv('ek') ?>>
      <small>Emekliliğe esas kadronun ek göstergesi; ek göstergesiz kadroda boş bırakın.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Fiili hizmet: tam yıl</span>
        <span class="input-suffix"><input type="text" name="yil" inputmode="numeric" autocomplete="off" value="<?= e($in['yil']) ?>" placeholder="Örn. 30" required<?= $inv('yil') ?>><b>yıl</b></span>
      </label>
      <label class="fld"><span>Artan ay</span>
        <span class="input-suffix"><input type="text" name="ay" inputmode="numeric" autocomplete="off" value="<?= e($in['ay']) ?>" placeholder="0"<?= $inv('ay') ?>><b>ay</b></span>
        <small>Tam yıla ulaşmayan süre ikramiyeye girmez.</small>
      </label>
    </div>
    <details class="adv"<?= $in['onceki'] !== '' || $in['kidem'] !== '' ? ' open' : '' ?>>
      <summary>Daha önce alınan ikramiye ve kıdem yılı</summary>
      <div class="fld-row">
        <label class="fld"><span>Daha önce ikramiyesi ödenmiş yıl</span>
          <span class="input-suffix"><input type="text" name="onceki" inputmode="numeric" autocomplete="off" value="<?= e($in['onceki']) ?>" placeholder="0"<?= $inv('onceki') ?>><b>yıl</b></span>
        </label>
        <label class="fld"><span>Kıdem aylığına esas yıl</span>
          <span class="input-suffix"><input type="text" name="kidem" inputmode="numeric" autocomplete="off" value="<?= e($in['kidem']) ?>" placeholder="Boş: hizmet yılı"<?= $inv('kidem') ?>><b>yıl</b></span>
        </label>
      </div>
    </details>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Brüt emekli ikramiyesi</span><b data-o="ikramiye"><?= $T($s['ikramiye'] ?? null) ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="emekliikramiye-sonuc">
        <caption class="sr-only">Emekli ikramiyesi dökümü</caption>
        <tbody>
          <tr><td>Katsayı dönemi başlangıcı</td><td class="r" data-o="donemBaslangic" data-f="tarih"><?= $s ? e($tarihTr($s['donemBaslangic'])) : '—' ?></td></tr>
          <tr><td>Aylık katsayı / taban katsayı</td><td class="r"><span data-o="aylikKatsayi" data-f="k6"><?= $K($s['aylikKatsayi'] ?? null) ?></span> / <span data-o="tabanKatsayi" data-f="k6"><?= $K($s['tabanKatsayi'] ?? null) ?></span></td></tr>
          <tr><td>Gösterge × aylık katsayı (gösterge <span data-o="gosterge" data-f="k0"><?= $K($s['gosterge'] ?? null, 0) ?></span>)</td><td class="r" data-o="unsurGosterge" data-f="tl"><?= $T(isset($s) ? Num::round2($s['unsurGosterge']) : null) ?></td></tr>
          <tr><td>Ek gösterge × aylık katsayı</td><td class="r" data-o="unsurEk" data-f="tl"><?= $T(isset($s) ? Num::round2($s['unsurEk']) : null) ?></td></tr>
          <tr><td>Kıdem aylığı (gösterge <span data-o="kidemGosterge" data-f="k0"><?= $K($s['kidemGosterge'] ?? null, 0) ?></span>)</td><td class="r" data-o="unsurKidem" data-f="tl"><?= $T(isset($s) ? Num::round2($s['unsurKidem']) : null) ?></td></tr>
          <tr><td>Taban aylık</td><td class="r" data-o="unsurTaban" data-f="tl"><?= $T(isset($s) ? Num::round2($s['unsurTaban']) : null) ?></td></tr>
          <tr><td>Ek md. 70/b tutarı (oran %<span data-o="ek70Orani" data-f="k0"><?= $K($s['ek70Orani'] ?? null, 0) ?></span>)</td><td class="r" data-o="unsurEk70" data-f="tl"><?= $T(isset($s) ? Num::round2($s['unsurEk70']) : null) ?></td></tr>
          <tr class="total"><td>Bir yıllık ikramiye tutarı</td><td class="r" data-o="yillik" data-f="tl"><?= $T($s['yillik'] ?? null) ?></td></tr>
          <tr><td>İkramiyeye esas tam yıl</td><td class="r" data-o="yilSayisi" data-f="k0"><?= $K($s['yilSayisi'] ?? null, 0) ?></td></tr>
          <tr class="total"><td>Brüt emekli ikramiyesi</td><td class="r" data-o="ikramiye" data-f="tl"><?= $T($s['ikramiye'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#emekliikramiye-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Kayıtlı katsayılar: <?php foreach ($kt as $i => $r): ?><?= $i ? '; ' : '' ?><?= e($tarihTr($r[0])) ?> tarihinden itibaren aylık <?= e(Num::format($r[1], 6)) ?>, taban <?= e(Num::format($r[2], 6)) ?><?php endforeach; ?>. Sonuç brüt tahmindir; kesin tutarı SGK belirler. Unsur satırları kuruşa yuvarlanmış gösterilir, yıllık tutar yuvarlanmamış toplamdan bulunur.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('emekliikramiye') ?>
<script src="<?= e(asset('js/tools/emekliikramiye.js')) ?>" defer></script>
<?php $this->end(); ?>
