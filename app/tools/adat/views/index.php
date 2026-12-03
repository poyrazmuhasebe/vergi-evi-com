<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Adat\Calculator as C;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$oranlar = C::kdvOranlari();
$tlx = static fn (float $n): string => tl($n) . ' TL';
$ba = static fn (float $b): string => $b > 0 ? 'B' : ($b < 0 ? 'A' : '');
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="adat-hata"' : '';
$yonMetni = static fn (array $s): string => match ($s['yon']) {
    'borc' => 'Net borç adatı: faiz hesabın borçlusu tarafından ödenir; faturayı hesabı tutan (alacaklı) taraf düzenler.',
    'alacak' => 'Net alacak adatı: faiz hesabı tutan taraf tarafından ödenir; faturayı karşı taraf düzenler.',
    default => 'Borç ve alacak adatları birbirini karşılıyor; faiz doğmuyor.',
};
$kdvSec = Num::parse($in['kdvoran']);
?>
<div class="tool-layout adat arac-adat" data-adat data-no-share>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="adat-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="adat-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="adat-hata-js" data-err hidden role="alert"></div>

    <label class="fld"><span>Hesap hareketleri (tarih, borç, alacak)</span>
      <textarea name="hareketler" rows="9" spellcheck="false" placeholder="01.01.2026&#9;100.000,00&#9;&#10;15.01.2026&#9;&#9;40.000,00&#10;10.02.2026;20.000;&#10;01.03.2026;-100.000" aria-required="true"<?= $inv('hareketler') ?>><?= e($in['hareketler']) ?></textarea>
      <small>Excel'den tarih, borç ve alacak sütunlarını kopyalayıp yapıştırın (sekme veya noktalı virgül ayraç). Tek tutar sütununda artı borç, eksi alacak sayılır. Açıklama sütunu olabilir; bakiye sütununu almayın. Devir bakiyesini ilk satıra yazın. En fazla <?= Num::tl(C::AZAMI_SATIR, 0) ?> satır.</small>
    </label>

    <div class="fld-row">
      <label class="fld"><span>Yıllık faiz oranı</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 36" aria-required="true"<?= $inv('oran') ?>><b>%</b></span>
      </label>
      <label class="fld"><span>Adat kapanış tarihi</span>
        <input type="date" name="kapanis" value="<?= e($in['kapanis']) ?>" aria-required="true"<?= $inv('kapanis') ?>>
      </label>
    </div>

    <fieldset><legend>Gün esası</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="esas" value="365" <?= $in['esas'] === '365' ? 'checked' : '' ?>><span>365 gün</span></label>
        <label><input type="radio" name="esas" value="360" <?= $in['esas'] === '360' ? 'checked' : '' ?>><span>360 gün</span></label>
      </div>
      <small>Faiz = net adat × oran / (gün esası × 100). 365 esasında artık yıl da 365 gün sayılır.</small>
    </fieldset>

    <div class="fld-row">
      <label class="check"><input type="checkbox" name="kdv" value="1"<?= $in['kdv'] ? ' checked' : '' ?>> Faiz faturasına KDV ekle</label>
      <label class="fld"><span>KDV oranı</span>
        <select name="kdvoran"<?= $inv('kdvoran') ?>>
          <?php foreach ($oranlar as $o): ?><option value="<?= e((string) $o) ?>" <?= $kdvSec !== null && (float) $o === $kdvSec ? 'selected' : '' ?>>%<?= e(Num::format((float) $o)) ?></option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Adatı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Net faiz</span><b data-o="faiz"><?= $s ? $tlx(abs($s['faiz'])) : '—' ?></b></div>
    <p class="adat-yon" data-o="yon"><?= $s ? e($yonMetni($s)) : 'Hareketleri yapıştırın; adat cetveli, net faiz ve fatura özeti burada görünür.' ?></p>
    <div class="table-wrap">
      <table class="tbl" id="adat-ozet">
        <caption class="sr-only">Adat özeti</caption>
        <tbody>
          <tr><td>Dönem</td><td class="r" data-o="donem"><?= $s ? e($s['ilk'] . ' – ' . $s['kapanis'] . ' (' . $s['toplamGun'] . ' gün)') : '—' ?></td></tr>
          <tr><td>Toplam borç / alacak</td><td class="r" data-o="ba"><?= $s ? tl($s['borc']) . ' / ' . tl($s['alacak']) : '—' ?></td></tr>
          <tr><td>Kapanış bakiyesi</td><td class="r" data-o="bakiye"><?= $s ? tl(abs($s['sonBakiye'])) . ' ' . $ba($s['sonBakiye']) : '—' ?></td></tr>
          <tr><td>Borç adatı</td><td class="r" data-o="borcAdat"><?= $s ? tl($s['borcAdat']) : '—' ?></td></tr>
          <tr><td>Alacak adatı</td><td class="r" data-o="alacakAdat"><?= $s ? tl($s['alacakAdat']) : '—' ?></td></tr>
          <tr><td>Net adat</td><td class="r" data-o="netAdat"><?= $s ? tl(abs($s['netAdat'])) . ' ' . $ba($s['netAdat']) : '—' ?></td></tr>
          <tr><td>Borç faizi / alacak faizi</td><td class="r" data-o="faizler"><?= $s ? tl($s['borcFaiz']) . ' / ' . tl($s['alacakFaiz']) : '—' ?></td></tr>
          <tr class="total"><td>Net faiz</td><td class="r" data-o="faiz2"><?= $s ? $tlx(abs($s['faiz'])) . ' ' . $ba($s['faiz']) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <h3>Faiz faturası özeti</h3>
    <div class="table-wrap">
      <table class="tbl" id="adat-fatura">
        <caption class="sr-only">Faiz faturası özeti</caption>
        <tbody>
          <tr><td>Matrah (faiz, kuruşa yuvarlanmış)</td><td class="r" data-o="matrah"><?= $s ? $tlx($s['fatura']['matrah']) : '—' ?></td></tr>
          <tr><td>KDV <span data-o="kdvoran"><?= $s && $s['fatura']['kdvOrani'] !== null ? '(%' . e(Num::format((float) $s['fatura']['kdvOrani'])) . ')' : '(uygulanmadı)' ?></span></td><td class="r" data-o="kdv"><?= $s ? $tlx($s['fatura']['kdv']) : '—' ?></td></tr>
          <tr class="total"><td>Fatura toplamı</td><td class="r" data-o="toplam"><?= $s ? $tlx($s['fatura']['toplam']) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#adat-ozet">Özeti kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="baslik"<?= $baslik ? '' : ' hidden' ?>>İlk satır başlık olarak atlandı.</p>
    <p class="result-note">Gün sayımı: bakiye, oluştuğu hareket günü dahil, bir sonraki hareket günü (son bakiyede kapanış günü) hariç sayılır. Hareketler tarih sırasına dizilir. Liste uzun olabileceği için paylaşım bağlantısı yoktur; sonucu CSV olarak saklayın.</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $s ? '' : ' hidden' ?>>
  <h2>Adat cetveli</h2>
  <div class="table-wrap" tabindex="0" aria-label="Adat cetveli, yatay kaydırılabilir">
    <table class="tbl" id="adat-cetvel">
      <thead><tr><th scope="col">Tarih</th><th scope="col">Açıklama</th><th scope="col" class="r">Borç</th><th scope="col" class="r">Alacak</th><th scope="col" class="r">Bakiye</th><th scope="col">B/A</th><th scope="col" class="r">Gün</th><th scope="col" class="r">Borç adatı</th><th scope="col" class="r">Alacak adatı</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($s['rows'] ?? [] as $r): ?>
          <tr><td><?= e($r['tarih']) ?></td><td><?= e($r['aciklama']) ?></td><td class="r"><?= $r['borc'] ? tl($r['borc']) : '' ?></td><td class="r"><?= $r['alacak'] ? tl($r['alacak']) : '' ?></td><td class="r"><?= tl(abs($r['bakiye'])) ?></td><td><?= $ba($r['bakiye']) ?></td><td class="r"><?= (int) $r['gun'] ?></td><td class="r"><?= $r['borcAdat'] ? tl($r['borcAdat']) : '' ?></td><td class="r"><?= $r['alacakAdat'] ? tl($r['alacakAdat']) : '' ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-tfoot>
        <?php if ($s): ?><tr class="total"><td colspan="2">Toplam</td><td class="r"><?= tl($s['borc']) ?></td><td class="r"><?= tl($s['alacak']) ?></td><td class="r"><?= tl(abs($s['sonBakiye'])) ?></td><td><?= $ba($s['sonBakiye']) ?></td><td class="r"><?= (int) $s['toplamGun'] ?></td><td class="r"><?= tl($s['borcAdat']) ?></td><td class="r"><?= tl($s['alacakAdat']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="adat-js"><?= json_encode(['AZAMI' => C::AZAMI_SATIR, 'AZAMI_KARAKTER' => C::AZAMI_KARAKTER], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('adat') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/adat.js')) ?>" defer></script>
<?php $this->end(); ?>
