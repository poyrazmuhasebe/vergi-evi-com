<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Reeskont\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl(Num::round2($n)) . ' TL';
$pct = static fn (float $n): string => '%' . Num::format($n, 4);
$satirlar = $in['senetler'];
while (count($satirlar) < 3) {
    $satirlar[] = ['tutar' => '', 'vade' => ''];
}
$sonOran = $tarihce[count($tarihce) - 1];
$turAd = ['alacak' => 'Alacak senetleri (VUK 281)', 'borc' => 'Borç senetleri (VUK 285)'];
$oranAd = ['reeskont' => 'TCMB reeskont (iskonto) oranı', 'avans' => 'TCMB avans faiz oranı', 'ozel' => 'Senetteki / özel oran'];
?>
<script type="application/json" id="reeskont-data"><?= json_encode(['tarihce' => $tarihce, 'azami' => Calculator::AZAMI_SENET], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<div class="tool-layout" data-reeskont>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="reeskont-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="reeskont-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="rk-tur-lbl">Senet türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="rk-tur-lbl">
        <label><input type="radio" name="tur" value="alacak"<?= $chk('tur', 'alacak') ?>><span>Alacak senetleri</span></label>
        <label><input type="radio" name="tur" value="borc"<?= $chk('tur', 'borc') ?>><span>Borç senetleri</span></label>
      </div>
    </fieldset>
    <fieldset>
      <legend id="rk-yontem-lbl">İskonto yöntemi</legend>
      <div class="seg" role="radiogroup" aria-labelledby="rk-yontem-lbl">
        <label><input type="radio" name="yontem" value="dis"<?= $chk('yontem', 'dis') ?>><span>Dış iskonto</span></label>
        <label><input type="radio" name="yontem" value="ic"<?= $chk('yontem', 'ic') ?>><span>İç iskonto</span></label>
      </div>
      <small class="muted ipucu">Dış iskonto: A × n × t / 36.000 · İç iskonto: A × n × t / (36.000 + n × t)</small>
    </fieldset>
    <label class="fld"><span>Değerleme günü</span>
      <input type="date" name="degerleme" min="2000-01-01" max="2100-12-31" value="<?= e($in['degerleme']) ?>" aria-required="true">
      <small>Bilanço günü; genellikle 31 Aralık (geçici vergi dönemlerinde dönem sonu).</small>
    </label>
    <fieldset>
      <legend id="rk-oran-lbl">İskonto oranı</legend>
      <div class="seg" role="radiogroup" aria-labelledby="rk-oran-lbl">
        <label><input type="radio" name="oranTuru" value="reeskont"<?= $chk('oranTuru', 'reeskont') ?>><span>TCMB reeskont</span></label>
        <label><input type="radio" name="oranTuru" value="avans"<?= $chk('oranTuru', 'avans') ?>><span>TCMB avans</span></label>
        <label><input type="radio" name="oranTuru" value="ozel"<?= $chk('oranTuru', 'ozel') ?>><span>Senetteki oran</span></label>
      </div>
      <small class="muted ipucu" data-o="oranBilgi"><?= $oranSatiri
          ? 'Değerleme gününde geçerli TCMB oranları (' . e(Calculator::dmy($oranSatiri[0])) . ' yürürlüklü): reeskont ' . e($pct($oranSatiri[1])) . ', avans ' . e($pct($oranSatiri[2])) . '.'
          : 'Tablodaki son TCMB oranları (' . e(Calculator::dmy($sonOran[0])) . '): reeskont ' . e($pct($sonOran[1])) . ', avans ' . e($pct($sonOran[2])) . '.' ?></small>
    </fieldset>
    <label class="fld" data-only="ozel"><span>Senetteki yıllık faiz oranı</span>
      <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 42,5"><b>%</b></span>
      <small>Yalnız "Senetteki oran" seçiliyse kullanılır. Senette faiz oranı yazılıysa VUK bu oranın uygulanmasını öngörür.</small>
    </label>
    <fieldset>
      <legend>Senetler</legend>
      <div class="table-wrap">
        <table class="tbl tbl-giris" data-senetler>
          <thead><tr><th scope="col">#</th><th scope="col">Nominal tutar (TL)</th><th scope="col">Vade tarihi</th><th scope="col" aria-label="Sil"></th></tr></thead>
          <tbody data-senet-body>
            <?php foreach ($satirlar as $i => $x): ?>
              <tr data-senet>
                <td data-no><?= $i + 1 ?></td>
                <td data-label="Nominal tutar (TL)"><input type="text" name="tutar[]" inputmode="decimal" autocomplete="off" value="<?= e($x['tutar']) ?>" placeholder="Örn. 250.000,00" aria-label="<?= $i + 1 ?>. senet nominal tutarı"></td>
                <td data-label="Vade tarihi"><input type="date" name="vade[]" min="2000-01-01" max="2100-12-31" value="<?= e($x['vade']) ?>" aria-label="<?= $i + 1 ?>. senet vade tarihi"></td>
                <td><button class="btn btn-ghost btn-sm" type="button" data-sil hidden aria-label="<?= $i + 1 ?>. senedi sil"><?= icon('trash') ?></button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <button class="btn btn-ghost btn-sm mt-2" type="button" data-ekle hidden><?= icon('plus') ?> Senet ekle</button>
      <small class="muted ipucu">Boş satırlar dikkate alınmaz. En fazla <?= Calculator::AZAMI_SENET ?> senet.</small>
    </fieldset>
    <details class="adv">
      <summary>Gün esası</summary>
      <div class="seg mt-3" role="radiogroup" aria-label="Gün esası">
        <label><input type="radio" name="esas" value="360"<?= $chk('esas', '360') ?>><span>360 gün (36.000)</span></label>
        <label><input type="radio" name="esas" value="365"<?= $chk('esas', '365') ?>><span>365 gün (36.500)</span></label>
      </div>
      <small class="muted ipucu">Uygulamada reeskont hesabında 360 gün esası yaygındır; bazı işletmeler 365 gün kullanır. Seçimi yıllar itibarıyla tutarlı uygulayın.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Reeskontu hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Toplam reeskont tutarı</span><b data-o="reeskont"><?= $tlx($s['reeskont'] ?? null) ?></b></div>
    <table class="tbl" id="reeskont-sonuc">
      <caption class="sr-only">Reeskont özeti</caption>
      <tbody>
        <tr><td>Senet türü</td><td class="r" data-o="tur"><?= e($turAd[$in['tur']]) ?></td></tr>
        <tr><td>Toplam nominal değer</td><td class="r" data-o="nominal"><?= $tlx($s['nominal'] ?? null) ?></td></tr>
        <tr><td>Uygulanan oran</td><td class="r" data-o="oran"><?= $s ? e($pct($s['oran']) . ' (' . $oranAd[$in['oranTuru']] . ')') : '—' ?></td></tr>
        <tr><td>Yöntem / gün esası</td><td class="r" data-o="yontem"><?= $s ? e(($s['yontem'] === 'ic' ? 'İç iskonto' : 'Dış iskonto') . ' / ' . $s['esas']) : '—' ?></td></tr>
        <tr><td>Ağırlıklı ortalama vade</td><td class="r" data-o="ortGun"><?= $s ? e(Num::format($s['ortGun'], 1)) . ' gün' : '—' ?></td></tr>
        <tr><td>Reeskont tutarı</td><td class="r" data-o="reeskont2"><?= $tlx($s['reeskont'] ?? null) ?></td></tr>
        <tr class="total"><td>Değerleme günü değeri</td><td class="r" data-o="deger"><?= $tlx($s['deger'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <h3 class="kayit-h">Önerilen muhasebe kaydı</h3>
    <div class="table-wrap">
      <table class="tbl" id="reeskont-kayit">
        <caption class="sr-only">Önerilen yevmiye kayıtları</caption>
        <thead><tr><th scope="col">Tarih</th><th scope="col">Borç</th><th scope="col">Alacak</th><th scope="col" class="r">Tutar</th></tr></thead>
        <tbody data-kayit>
          <?php foreach ($kayitlar as $k): ?><tr><td><?= e($k[0]) ?></td><td><?= e($k[1]) ?></td><td><?= e($k[2]) ?></td><td class="r"><?= e(tl($k[3])) ?></td></tr><?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="result-note" data-uzun<?= ($s['uzun'] ?? 0) > 0 ? '' : ' hidden' ?>><?= ($s['uzun'] ?? 0) > 0 ? 'Bu tutarın ' . e(tl($s['uzun'])) . ' TL\'lik kısmı vadesi değerleme gününden itibaren bir yılı aşan senetlere aittir; bu kısım ' . ($in['tur'] === 'borc' ? '422 Borç Senetleri Reeskontu' : '222 Alacak Senetleri Reeskontu') . ' hesabında izlenir.' : '' ?></p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#reeskont-detay">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Oran kaynağı: TCMB "Reeskont ve Avans Faiz Oranları" tablosu (site parametresi, son kontrol 23.11.2026). VUK md. 281 ve 285, senette faiz yazılı değilse TCMB resmî iskonto haddini öngörür.</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $s ? '' : ' hidden' ?>>
  <h2>Senet bazında reeskont</h2>
  <div class="table-wrap" tabindex="0" aria-label="Senet tablosu, yatay kaydırılabilir">
    <table class="tbl" id="reeskont-detay">
      <thead><tr><th scope="col">#</th><th scope="col">Vade</th><th scope="col" class="r">Gün</th><th scope="col" class="r">Nominal</th><th scope="col" class="r">Reeskont</th><th scope="col" class="r">Değerlenmiş değer</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($s['rows'] ?? [] as $r): ?>
          <tr><td><?= (int) $r['no'] ?></td><td><?= e(Calculator::dmy($r['vade'])) ?></td><td class="r"><?= (int) $r['gun'] ?></td><td class="r"><?= tl($r['tutar']) ?></td><td class="r"><?= tl($r['reeskont']) ?></td><td class="r"><?= tl($r['deger']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($s): ?><tr class="total"><td colspan="3">Toplam</td><td class="r"><?= tl($s['nominal']) ?></td><td class="r"><?= tl($s['reeskont']) ?></td><td class="r"><?= tl($s['deger']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/reeskont.js')) ?>" defer></script>
<?php $this->end(); ?>
