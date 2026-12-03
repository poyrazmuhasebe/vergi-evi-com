<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Konaklama\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="konaklama-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$r = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$gizle = static fn (string $kip): string => $in['kip'] === $kip ? '' : ' hidden';
$tarihMetni = static fn (string $t): string => substr($t, 8, 2) . '.' . substr($t, 5, 2) . '.' . substr($t, 0, 4);
?>
<div class="tool-layout" data-konaklama>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="konaklama-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="konaklama-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="kn-kip-lbl">Hesap türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kn-kip-lbl">
        <label><input type="radio" name="kip" value="tek"<?= $chk('kip', 'tek') ?>><span>Tek tarih</span></label>
        <label><input type="radio" name="kip" value="gece"<?= $chk('kip', 'gece') ?>><span>Gece gece (giriş–çıkış)</span></label>
      </div>
    </fieldset>
    <div data-only="tek"<?= $gizle('tek') ?>>
      <fieldset>
        <legend id="kn-tur-lbl">Tutarın türü</legend>
        <div class="seg" role="radiogroup" aria-labelledby="kn-tur-lbl">
          <label><input type="radio" name="tur" value="haric"<?= $chk('tur', 'haric') ?>><span>KDV ve KV hariç</span></label>
          <label><input type="radio" name="tur" value="dahil"<?= $chk('tur', 'dahil') ?>><span>KDV ve KV dahil</span></label>
        </div>
      </fieldset>
      <label class="fld"><span>Hizmet (geceleme) tarihi</span>
        <input type="date" name="tarih" value="<?= e($in['tarih']) ?>" min="2023-01-01"<?= $inv('tarih') ?>>
      </label>
    </div>
    <div class="fld-row" data-only="gece"<?= $gizle('gece') ?>>
      <label class="fld"><span>Giriş tarihi</span>
        <input type="date" name="giris" value="<?= e($in['giris']) ?>" min="2023-01-01"<?= $inv('giris') ?>>
      </label>
      <label class="fld"><span>Çıkış tarihi</span>
        <input type="date" name="cikis" value="<?= e($in['cikis']) ?>"<?= $inv('cikis') ?>>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span data-o="tutar_etiket"><?= $in['kip'] === 'gece' ? 'Gecelik bedel (KDV hariç)' : 'Tutar' ?></span>
        <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 5.000" aria-required="true"<?= $inv('tutar') ?>><b>TL</b></span>
      </label>
      <label class="fld"><span>KDV oranı</span>
        <select name="kdv"<?= $inv('kdv') ?>>
          <?php foreach (Calculator::kdvSecenekleri() as $o): ?><option value="<?= e((string) $o) ?>"<?= Num::parse($in['kdv']) === (float) $o ? ' selected' : '' ?>><?= $o == 0 ? 'İstisna (%0)' : '%' . e(Num::format((float) $o)) ?></option><?php endforeach; ?>
        </select>
        <small>Geceleme hizmetinde genellikle %10.</small>
      </label>
    </div>
    <label class="check"><input type="checkbox" name="muaf" value="1"<?= $in['muaf'] === '1' ? ' checked' : '' ?>> <span>İstisna: öğrenci yurdu ya da diplomatik misyon</span></label>
    <button class="btn btn-primary btn-block" type="submit">Konaklama vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Konaklama vergisi</span><b data-o="konaklama_vergisi"><?= $tlx($r['konaklama_vergisi'] ?? null) ?></b></div>
    <div class="table-wrap">
      <table class="tbl">
        <caption class="sr-only">Konaklama vergisi dökümü</caption>
        <tbody>
          <tr><td>Matrah (KDV hariç bedel<span data-o="gece_m"><?= $r && $in['kip'] === 'gece' ? ', ' . e(Num::format($r['gece_sayisi'])) . ' gece' : '' ?></span>)</td><td class="r" data-o="matrah"><?= $tlx($r['matrah'] ?? null) ?></td></tr>
          <tr><td>Konaklama vergisi (<span data-o="oran_m"><?= $r ? ($in['kip'] === 'gece' && $in['muaf'] !== '1' ? 'gece bazında' : '%' . e(Num::format($r['oran']))) : '—' ?></span>)</td><td class="r" data-o="konaklama_vergisi2"><?= $tlx($r['konaklama_vergisi'] ?? null) ?></td></tr>
          <tr><td>KDV</td><td class="r" data-o="kdv"><?= $tlx($r['kdv'] ?? null) ?></td></tr>
          <tr class="total"><td>Fatura toplamı</td><td class="r" data-o="toplam"><?= $tlx($r['toplam'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($notlar as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="alert alert-warning"><strong>Bilgilendirme amaçlıdır.</strong> Konaklama vergisi KDV matrahına girmez ve faturada ayrıca gösterilir; beyan ve ödeme izleyen ayın 26'sına kadar yapılır.</p>
    <p class="result-note">Oran tarihçesi: <?php foreach ($tarihce as $i => $s): ?><?= $i ? '; ' : '' ?><?= e($tarihMetni($s[0])) ?> itibarıyla %<?= e(Num::format($s[1])) ?><?php endforeach; ?>.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('konaklama') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/konaklama.js')) ?>" defer></script>
<?php $this->end(); ?>
