<?php
/** @var App\Core\View $this */
use App\Tools\Dovizdegerleme\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$sgn = static fn (float $n): string => ($n < 0 ? '−' : ($n > 0 ? '+' : '')) . tl(abs($n));
$satirlar = $in['satirlar'];
while (count($satirlar) < 4) {
    $satirlar[] = ['tur' => '', 'doviz' => '', 'tutar' => '', 'kayit' => '', 'kur' => ''];
}
$kayitKur = $in['kayit_turu'] === 'kur';
$kayitEtiket = $kayitKur ? 'Kayıt kuru' : 'Kayıtlı TL değer';
$tarih = Calculator::dmy($in['degerleme']);
$sonucAd = ['gelir' => '646', 'gider' => '656', 'yok' => '—'];
?>
<div class="tool-layout arac-dovizdegerleme" data-dovizdegerleme data-azami="<?= Calculator::AZAMI ?>" data-kur-url="<?= e(path('/araclar/' . $tool['slug'] . '/kur')) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" data-err hidden role="alert"></div>
    <?php $tcmb = $tcmb ?? ['not' => null, 'hata' => null]; ?>
    <div class="alert alert-error" data-tcmb-hata role="alert"<?= $tcmb['hata'] ? '' : ' hidden' ?>><?= e((string) $tcmb['hata']) ?></div>
    <div class="alert alert-info" data-tcmb-not role="status"<?= $tcmb['not'] ? '' : ' hidden' ?>><?= e((string) $tcmb['not']) ?></div>
    <label class="fld"><span>Değerleme günü</span>
      <input type="date" name="degerleme" min="2000-01-01" max="2100-12-31" value="<?= e($in['degerleme']) ?>">
      <small>Bilanço günü (31 Aralık) veya geçici vergi dönem sonu. "TCMB kurlarını doldur" bu günün geçerli kurlarını alır (31 Aralık'ta tüm satırlara döviz alış, diğer günlerde kasaya efektif alış) ve önerilen kayıt bu tarihle gösterilir; kur farkını girdiğiniz kurlar belirler.</small>
    </label>
    <fieldset>
      <legend id="dd-kayit-lbl">Kayıtlı değer girişi</legend>
      <div class="seg" role="radiogroup" aria-labelledby="dd-kayit-lbl">
        <label><input type="radio" name="kayit_turu" value="tl"<?= $kayitKur ? '' : ' checked' ?>><span>Kayıtlı TL değer</span></label>
        <label><input type="radio" name="kayit_turu" value="kur"<?= $kayitKur ? ' checked' : '' ?>><span>Kayıt kuru</span></label>
      </div>
      <small>Defterdeki TL bakiyeyi ya da hesabın kayıtlı olduğu kuru girin.</small>
    </fieldset>
    <fieldset>
      <legend>Dövizli hesaplar</legend>
      <div data-body>
        <?php foreach ($satirlar as $i => $x): $n = $i + 1; ?>
          <div class="dd-row" data-satir>
            <div class="dd-no"><span data-no><?= $n ?>. hesap</span><button class="btn btn-ghost btn-sm" type="button" data-sil hidden aria-label="<?= $n ?>. hesabı sil"><?= icon('trash') ?></button></div>
            <label class="dd-tur"><span>Hesap türü</span>
              <select name="tur[]" aria-label="<?= $n ?>. hesap türü">
                <?php foreach (Calculator::TURLER as $k => $t): ?><option value="<?= e($k) ?>"<?= ($x['tur'] ?: 'banka') === $k ? ' selected' : '' ?>><?= e($t[0]) ?></option><?php endforeach; ?>
              </select></label>
            <label><span>Döviz</span>
              <select name="doviz[]" aria-label="<?= $n ?>. hesap döviz cinsi">
                <?php foreach (Calculator::DOVIZLER as $dv): ?><option value="<?= e($dv) ?>"<?= ($x['doviz'] ?: 'USD') === $dv ? ' selected' : '' ?>><?= e($dv) ?></option><?php endforeach; ?>
              </select></label>
            <label><span>Döviz tutarı</span>
              <input type="text" name="tutar[]" inputmode="decimal" autocomplete="off" value="<?= e($x['tutar']) ?>" placeholder="Örn. 20.000,00" aria-label="<?= $n ?>. hesap döviz tutarı"></label>
            <label><span data-kayit-lbl><?= e($kayitEtiket) ?></span>
              <input type="text" name="kayit[]" inputmode="decimal" autocomplete="off" value="<?= e($x['kayit']) ?>" placeholder="<?= $kayitKur ? 'Örn. 41,50' : 'Örn. 830.000' ?>" aria-label="<?= $n ?>. hesap <?= e(mb_strtolower($kayitEtiket)) ?>"></label>
            <label><span>Değerleme kuru</span>
              <input type="text" name="kur[]" inputmode="decimal" autocomplete="off" value="<?= e($x['kur']) ?>" placeholder="Örn. 42,8623" aria-label="<?= $n ?>. hesap değerleme kuru"></label>
          </div>
        <?php endforeach; ?>
      </div>
      <button class="btn btn-ghost btn-sm mt-2" type="button" data-ekle hidden><?= icon('plus') ?> Hesap ekle</button>
      <small class="muted arac-not">Tutarı, kayıtlı değeri ve kuru boş satırlar dikkate alınmaz. 31 Aralık değerlemesinde tüm satırlara tebliğ listesindeki kuru (TCMB döviz alış) girin; diğer günlerde kasadaki efektifler için TCMB efektif alış, diğer dövizli hesaplar için döviz alış kurunu girin.</small>
    </fieldset>
    <?php /* Enter (örtük gönderim) formdaki İLK submit düğmesini tetikler: "Değerlemeyi hesapla" TCMB düğmesinden önce gelir, yoksa
       Enter elle girilen kurların üzerine TCMB kurlarını yazardı (dış denetim F2b). TCMB düğmesi JS kapalıyken de çalışır (tcmb=1 POST). */ ?>
    <button class="btn btn-primary btn-block mt-4" type="submit" data-hesapla>Değerlemeyi hesapla</button>
    <div class="mt-2">
      <button class="btn btn-ghost btn-sm" type="submit" name="tcmb" value="1" data-tcmb formnovalidate>TCMB kurlarını değerleme gününe göre doldur</button>
      <small class="muted arac-not">Değerleme günü geçerli TCMB kurları (önceki iş günü ilan edilen, o gün Resmî Gazete'de yer alan) tutarı girilmiş satırlara yazılır: 31 Aralık'ta tebliğdeki gibi tüm satırlara döviz alış; diğer günlerde kasada efektif alış, diğerlerinde döviz alış. "Diğer" dövizin kurunu elle girin.</small>
    </div>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Net kur farkı (646 − 656)</span><b data-o="net"><?= $s ? e(($s['net'] < 0 ? '−' : '') . tl(abs($s['net'])) . ' TL') : '—' ?></b></div>
    <table class="tbl" id="dd-ozet">
      <caption class="sr-only">Değerleme özeti</caption>
      <tbody>
        <tr><td>Döviz varlıkları: kayıtlı TL</td><td class="r" data-o="varlikEski"><?= $tlx($s['varlikEski'] ?? null) ?></td></tr>
        <tr><td>Döviz varlıkları: değerlenmiş TL</td><td class="r" data-o="varlikYeni"><?= $tlx($s['varlikYeni'] ?? null) ?></td></tr>
        <tr><td>Döviz borçları: kayıtlı TL</td><td class="r" data-o="kaynakEski"><?= $tlx($s['kaynakEski'] ?? null) ?></td></tr>
        <tr><td>Döviz borçları: değerlenmiş TL</td><td class="r" data-o="kaynakYeni"><?= $tlx($s['kaynakYeni'] ?? null) ?></td></tr>
        <tr><td>646 Kambiyo Kârları</td><td class="r" data-o="gelir"><?= $tlx($s['gelir'] ?? null) ?></td></tr>
        <tr><td>656 Kambiyo Zararları</td><td class="r" data-o="gider"><?= $tlx($s['gider'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <h3 class="dd-h">Önerilen muhasebe kaydı<span data-o="tarih"><?= $tarih ? ' (' . e($tarih) . ')' : '' ?></span></h3>
    <div class="table-wrap">
      <table class="tbl" id="dd-kayit">
        <caption class="sr-only">Önerilen yevmiye kayıtları</caption>
        <thead><tr><th scope="col">Borç</th><th scope="col">Alacak</th><th scope="col" class="r">Tutar</th></tr></thead>
        <tbody data-kayit>
          <?php foreach ($s['kayitlar'] ?? [] as $k): ?><tr><td><?= e($k[0]) ?></td><td><?= e($k[1]) ?></td><td class="r"><?= tl($k[2]) ?></td></tr><?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#dd-detay">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Değerleme farkı için fatura düzenlenmez ve KDV hesaplanmaz. Tahsilat veya ödemede doğan kur farkı ve kur farkı faturası için <a href="<?= e(path('/araclar/kur-farki-hesaplama')) ?>">kur farkı aracını</a> kullanın.</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $s ? '' : ' hidden' ?>>
  <h2>Hesap bazında değerleme</h2>
  <div class="table-wrap" tabindex="0" aria-label="Değerleme tablosu, yatay kaydırılabilir">
    <table class="tbl" id="dd-detay">
      <thead><tr><th scope="col">#</th><th scope="col">Hesap</th><th scope="col">Döviz</th><th scope="col" class="r">Döviz tutarı</th><th scope="col" class="r">Kayıtlı TL</th><th scope="col" class="r">Değerleme kuru</th><th scope="col" class="r">Değerlenmiş TL</th><th scope="col" class="r">Kur farkı</th><th scope="col">Hesap</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($s['rows'] ?? [] as $r): ?>
          <tr><td><?= (int) $r['no'] ?></td><td><?= e($r['hesap']) ?></td><td><?= e($r['doviz']) ?></td><td class="r"><?= tl($r['tutar']) ?></td><td class="r"><?= tl($r['eski']) ?></td><td class="r"><?= e(App\Core\Num::format($r['kur'], 6)) ?></td><td class="r"><?= tl($r['yeni']) ?></td><td class="r"><?= e($sgn($r['fark'])) ?></td><td><?= e($sonucAd[$r['sonuc']]) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="dovizdegerleme-js"><?= json_encode(['TURLER' => Calculator::TURLER, 'DOVIZLER' => Calculator::DOVIZLER, 'GELIR' => Calculator::GELIR, 'GIDER' => Calculator::GIDER], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('dovizdegerleme') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/dovizdegerleme.js')) ?>" defer></script>
<?php $this->end(); ?>
