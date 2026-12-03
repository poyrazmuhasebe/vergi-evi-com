<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Kurfarki\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kurfarki-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$durum = static function (?array $s): string {
    if (!$s) {
        return '—';
    }
    return $s['lehte'] === null ? 'Kur farkı yok' : ($s['lehte'] ? 'Lehte — kambiyo kârı (646)' : 'Aleyhte — kambiyo zararı (656)');
};
$dovizAd = ['USD' => 'ABD doları (USD)', 'EUR' => 'Avro (EUR)', 'GBP' => 'İngiliz sterlini (GBP)', 'CHF' => 'İsviçre frangı (CHF)', 'JPY' => 'Japon yeni (JPY)', 'diger' => 'Diğer'];
$f = $s['fatura'] ?? null;
?>
<div class="tool-layout" data-kurfarki>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="kurfarki-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kurfarki-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="kf-poz-lbl">Döviz cinsinden</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kf-poz-lbl">
        <label><input type="radio" name="pozisyon" value="alacak"<?= $chk('pozisyon', 'alacak') ?>><span>Alacak (satış)</span></label>
        <label><input type="radio" name="pozisyon" value="borc"<?= $chk('pozisyon', 'borc') ?>><span>Borç (alış)</span></label>
      </div>
    </fieldset>
    <fieldset>
      <legend id="kf-islem-lbl">Hesap türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kf-islem-lbl">
        <label><input type="radio" name="islem" value="tahsil"<?= $chk('islem', 'tahsil') ?>><span>Tahsilat / ödeme</span></label>
        <label><input type="radio" name="islem" value="degerleme"<?= $chk('islem', 'degerleme') ?>><span>Dönem sonu değerleme</span></label>
      </div>
      <small class="muted ipucu">Tahsilat/ödemede satıcı lehine kur farkı için kur farkı faturası düzenlenir. Dönem sonu değerlemesinde (VUK 280) fatura ve KDV yoktur.</small>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Döviz tutarı</span>
        <input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 10.000,00" aria-required="true"<?= $inv('tutar') ?>>
      </label>
      <label class="fld"><span>Döviz cinsi</span>
        <select name="doviz">
          <?php foreach ($dovizAd as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['doviz'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>İşlem (kayıtlı) kuru</span>
        <span class="input-suffix"><input type="text" name="eskiKur" inputmode="decimal" autocomplete="off" value="<?= e($in['eskiKur']) ?>" placeholder="Örn. 38,5000" aria-required="true"<?= $inv('eskiKur') ?>><b>TL</b></span>
        <small>Fatura tarihindeki kur veya son değerleme kuru.</small>
      </label>
      <label class="fld"><span data-o="yeniKurEtiket"><?= $in['islem'] === 'degerleme' ? 'Değerleme kuru' : 'Tahsil / ödeme kuru' ?></span>
        <span class="input-suffix"><input type="text" name="yeniKur" inputmode="decimal" autocomplete="off" value="<?= e($in['yeniKur']) ?>" placeholder="Örn. 41,2000" aria-required="true"<?= $inv('yeniKur') ?>><b>TL</b></span>
        <small>TCMB kurunu kendiniz girin; araç kur çekmez.</small>
      </label>
    </div>
    <fieldset data-only="tahsil">
      <legend id="kf-kapsam-lbl">Döviz tutarı KDV açısından</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kf-kapsam-lbl">
        <label><input type="radio" name="kapsam" value="haric"<?= $chk('kapsam', 'haric') ?>><span>Yalnız bedel (KDV TL)</span></label>
        <label><input type="radio" name="kapsam" value="dahil"<?= $chk('kapsam', 'dahil') ?>><span>KDV dahil</span></label>
        <label><input type="radio" name="kapsam" value="yok"<?= $chk('kapsam', 'yok') ?>><span>KDV yok / istisna</span></label>
      </div>
      <small class="muted ipucu">Matraha yalnız mal ve hizmet bedeline isabet eden kur farkı girer; KDV'ye isabet eden fark girmez (KDV GUT III/A-5.3).</small>
    </fieldset>
    <label class="fld" data-only="tahsil"><span>KDV oranı (teslim tarihindeki)</span>
      <span class="input-suffix"><input type="text" name="kdv" inputmode="decimal" autocomplete="off" value="<?= e($in['kdv']) ?>"<?= $inv('kdv') ?>><b>%</b></span>
      <small>Kur farkına asıl teslimin tabi olduğu oran uygulanır. Genel oran %<?= e($kdvGenel) ?>.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Kur farkını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="durum"><?= e($durum($s)) ?></span><b data-o="tutar"><?= $tlx($s['tutar'] ?? null) ?></b></div>
    <table class="tbl" id="kurfarki-sonuc">
      <caption class="sr-only">Kur farkı hesaplama sonucu</caption>
      <tbody>
        <tr><td>İşlem kuruyla TL karşılığı</td><td class="r" data-o="eski"><?= $tlx($s['eski'] ?? null) ?></td></tr>
        <tr><td data-o="yeniEtiket"><?= $in['islem'] === 'degerleme' ? 'Değerleme kuruyla TL karşılığı' : 'Tahsil / ödeme kuruyla TL karşılığı' ?></td><td class="r" data-o="yeni"><?= $tlx($s['yeni'] ?? null) ?></td></tr>
        <tr class="total"><td>Kur farkı</td><td class="r" data-o="tutar2"><?= $tlx($s['tutar'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <div data-fatura<?= $f ? '' : ' hidden' ?>>
      <h3 class="kayit-h" data-o="faturaBaslik"><?= e($f['baslik'] ?? 'Kur farkı faturası') ?></h3>
      <table class="tbl" id="kurfarki-fatura">
        <caption class="sr-only">Kur farkı faturası</caption>
        <tbody>
          <tr><td>Matrah (kur farkı)</td><td class="r" data-o="matrah"><?= $tlx($f['matrah'] ?? null) ?></td></tr>
          <tr><td>KDV (<span data-o="kdvOran">%<?= e(Num::format($f['oran'] ?? 0, 2)) ?></span>)</td><td class="r" data-o="kdv"><?= $tlx($f['kdv'] ?? null) ?></td></tr>
          <tr class="total"><td>Fatura toplamı</td><td class="r" data-o="toplam"><?= $tlx($f['toplam'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <h3 class="kayit-h">Önerilen muhasebe kaydı</h3>
    <div class="table-wrap">
      <table class="tbl" id="kurfarki-kayit">
        <caption class="sr-only">Önerilen yevmiye kayıtları</caption>
        <thead><tr><th scope="col">Hesap</th><th scope="col" class="r">Borç</th><th scope="col" class="r">Alacak</th></tr></thead>
        <tbody data-kayit>
          <?php foreach ($s['kayitlar'] ?? [] as $k): ?>
            <tr><th scope="rowgroup" colspan="3"><?= e($k[0]) ?></th></tr>
            <?php foreach ($k[1] as $l): ?><tr><td><?= e($l[0]) ?></td><td class="r"><?= $l[1] > 0 ? e(tl($l[1])) : '' ?></td><td class="r"><?= $l[2] > 0 ? e(tl($l[2])) : '' ?></td></tr><?php endforeach; ?>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <ul class="result-note" data-notlar>
      <?php foreach ($s['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kurfarki-kayit">Kaydı kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Hesap kodları genel örnektir (120/320 yerine 121, 300, 102 döviz tevdiat vb. kullanılabilir). Kurları TCMB'nin ilgili tarihli döviz alış kuru gibi esas aldığınız kaynaktan girin.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kurfarki') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kurfarki.js')) ?>" defer></script>
<?php $this->end(); ?>
