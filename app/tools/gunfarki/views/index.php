<?php
/** @var App\Core\View $this */
use App\Tools\Gunfarki\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="gunfarki-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$sel = static fn (string $k, string $v): string => $in[$k] === $v ? ' selected' : '';
$s = $sonuc;
$fark = $s && $s['mod'] === 'fark' ? $s : null;
$ekle = $s && $s['mod'] === 'ekle' ? $s : null;
$n0 = static fn (int $n): string => number_format($n, 0, ',', '.');
$ana = '—';
if ($fark) {
    $ana = $n0($fark['gun']) . ' gün';
} elseif ($ekle) {
    $ana = Calculator::tr($ekle['sonuc']) . ' ' . $ekle['sonucGun'];
}
$ekleMod = $in['mod'] === 'ekle';
?>
<div class="tool-layout" data-gunfarki>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="gunfarki-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="gunfarki-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="gf-mod-lbl">Hesaplama türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="gf-mod-lbl">
        <label><input type="radio" name="mod" value="fark"<?= $chk('mod', 'fark') ?>><span>İki tarih arası</span></label>
        <label><input type="radio" name="mod" value="ekle"<?= $chk('mod', 'ekle') ?>><span>Tarihe ekle / çıkar</span></label>
      </div>
    </fieldset>
    <?php /* İlerletici geliştirme: kipe özgü alanlar sunucuda HER ZAMAN görünür (JS kapalıyken tek gönderimde doldurulabilir);
             gunfarki.js seçili kip dışındakini gizler. Sonuç tabloları seçili kipe göre. */ ?>
    <div data-only="fark">
      <div class="fld-row">
        <label class="fld"><span>Başlangıç tarihi</span>
          <input type="date" name="bas" min="1900-01-01" max="2200-12-31" value="<?= e($in['bas']) ?>"<?= $inv('bas') ?>>
        </label>
        <label class="fld"><span>Bitiş tarihi</span>
          <input type="date" name="bit" min="1900-01-01" max="2200-12-31" value="<?= e($in['bit']) ?>"<?= $inv('bit') ?>>
        </label>
      </div>
      <label class="check gf-dahil"><input type="checkbox" name="dahil" value="1"<?= $in['dahil'] === '1' ? ' checked' : '' ?>> <span>Başlangıç ve bitiş günü dahil (gün sayısına 1 eklenir)</span></label>
    </div>
    <div data-only="ekle">
      <label class="fld"><span>Tarih</span>
        <input type="date" name="tarih" min="1900-01-01" max="2200-12-31" value="<?= e($in['tarih']) ?>"<?= $inv('tarih') ?>>
      </label>
      <fieldset>
        <legend id="gf-yon-lbl">İşlem</legend>
        <div class="seg" role="radiogroup" aria-labelledby="gf-yon-lbl">
          <label><input type="radio" name="yon" value="ekle"<?= $chk('yon', 'ekle') ?>><span>Ekle (ileri)</span></label>
          <label><input type="radio" name="yon" value="cikar"<?= $chk('yon', 'cikar') ?>><span>Çıkar (geri)</span></label>
        </div>
      </fieldset>
      <div class="fld-row">
        <label class="fld"><span>Miktar</span>
          <input type="text" name="miktar" inputmode="numeric" autocomplete="off" value="<?= e($in['miktar']) ?>" placeholder="Örn. 90"<?= $inv('miktar') ?>>
        </label>
        <label class="fld"><span>Birim</span>
          <select name="birim">
            <?php foreach (Calculator::BIRIMLER as $k => $ad): ?><option value="<?= e($k) ?>"<?= $sel('birim', $k) ?>><?= e(mb_convert_case($ad, MB_CASE_TITLE)) ?></option><?php endforeach; ?>
          </select>
        </label>
      </div>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="anaEtiket"><?= $ekleMod ? 'Sonuç tarihi' : 'İki tarih arasındaki gün' ?></span><b data-o="ana"><?= e($ana) ?></b></div>
    <table class="tbl" id="gunfarki-sonuc" data-only="fark"<?= $ekleMod ? ' hidden' : '' ?>>
      <caption class="sr-only">Tarih farkı sonucu</caption>
      <tbody>
        <tr><td>Başlangıç</td><td class="r" data-o="bas"><?= $fark ? e(Calculator::tr($fark['bas']) . ' ' . $fark['basGun']) : '—' ?></td></tr>
        <tr><td>Bitiş</td><td class="r" data-o="bit"><?= $fark ? e(Calculator::tr($fark['bit']) . ' ' . $fark['bitGun']) : '—' ?></td></tr>
        <tr class="total"><td>Toplam gün</td><td class="r" data-o="gun"><?= $fark ? $n0($fark['gun']) . ' gün' : '—' ?></td></tr>
        <tr><td>Hafta ve gün</td><td class="r" data-o="hafta"><?= $fark ? $n0($fark['hafta']) . ' hafta ' . $fark['haftaGun'] . ' gün' : '—' ?></td></tr>
        <tr><td>Ay ve gün</td><td class="r" data-o="ayGun"><?= $fark ? $n0($fark['ayToplam']) . ' ay ' . $fark['ayGun'] . ' gün' : '—' ?></td></tr>
        <tr><td>Yıl, ay ve gün</td><td class="r" data-o="ymd"><?= $fark ? $n0($fark['yil']) . ' yıl ' . $fark['ay'] . ' ay ' . $fark['ayGun'] . ' gün' : '—' ?></td></tr>
      </tbody>
    </table>
    <table class="tbl" id="gunfarki-ekle" data-only="ekle"<?= $ekleMod ? '' : ' hidden' ?>>
      <caption class="sr-only">Tarihe ekleme sonucu</caption>
      <tbody>
        <tr><td>Başlangıç tarihi</td><td class="r" data-o="eTarih"><?= $ekle ? e(Calculator::tr($ekle['tarih'])) : '—' ?></td></tr>
        <tr><td>İşlem</td><td class="r" data-o="eIslem"><?= $ekle ? ($ekle['yon'] > 0 ? '+ ' : '− ') . $n0($ekle['miktar']) . ' ' . e(Calculator::BIRIMLER[$ekle['birim']]) : '—' ?></td></tr>
        <tr class="total"><td>Sonuç tarihi</td><td class="r" data-o="eSonuc"><?= $ekle ? e(Calculator::tr($ekle['sonuc']) . ' ' . $ekle['sonucGun']) : '—' ?></td></tr>
        <tr><td>Takvim günü farkı</td><td class="r" data-o="eFark"><?= $ekle ? $n0(abs($ekle['fark'])) . ' gün' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="<?= $ekleMod ? '#gunfarki-ekle' : '#gunfarki-sonuc' ?>">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="not"><?php if ($fark): ?><?= $fark['dahil'] ? 'Başlangıç ve bitiş günü dahil sayıldı.' : 'Başlangıç günü sayılmadı, bitiş günü sayıldı (takvim farkı).' ?><?= $fark['ters'] ? ' Bitiş tarihi başlangıçtan önce olduğu için tarihler yer değiştirilerek hesaplandı.' : '' ?><?php elseif ($ekle): ?><?= $ekle['kirpildi'] ? 'Hedef ayda bu gün bulunmadığı için sonuç ayın son gününe çekildi.' : 'Ay ve yıl eklemede gün numarası korunur; hedef ayda o gün yoksa ayın son günü alınır.' ?><?php else: ?>Takvim günü esas alınır; hafta sonu ve resmî tatiller düşülmez.<?php endif; ?></p>
    <p class="result-note">Hafta sonu ve resmî tatiller düşülmüş iş günü sayısı için <a href="<?= e(path('/araclar/is-gunu-hesaplama')) ?>">İş Günü Hesaplama</a> aracını kullanın.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<?= App\Core\Formul\Arac::istemciBlogu('gunfarki') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/gunfarki.js')) ?>" defer></script>
<?php $this->end(); ?>
