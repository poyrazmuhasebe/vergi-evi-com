<?php
/** @var App\Core\View $this */
use App\Tools\Gyzarar\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$satirlar = $in['satirlar'];
while (count($satirlar) < 5) {
    $satirlar[] = ['yil' => '', 'zarar' => '', 'kullanilan' => ''];
}
?>
<div class="tool-layout" data-gyzarar data-azami="<?= Calculator::AZAMI ?>" data-sure="<?= Calculator::sure() ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" data-err hidden role="alert"></div>
    <label class="fld"><span>Cari hesap dönemi (yıl)</span>
      <input type="text" name="cari_yil" inputmode="numeric" maxlength="4" autocomplete="off" value="<?= e($in['cari_yil']) ?>" placeholder="Örn. 2026">
      <small>Zararların mahsup edileceği dönem. Takvim yılı dışında özel hesap dönemi varsa dönemin başladığı yılı yazın.</small>
    </label>
    <fieldset>
      <legend id="gz-sonuc-lbl">Cari dönem sonucu</legend>
      <div class="seg" role="radiogroup" aria-labelledby="gz-sonuc-lbl">
        <label><input type="radio" name="sonuc_turu" value="kar"<?= $in['sonuc_turu'] === 'kar' ? ' checked' : '' ?>><span>Kazanç</span></label>
        <label><input type="radio" name="sonuc_turu" value="zarar"<?= $in['sonuc_turu'] === 'zarar' ? ' checked' : '' ?>><span>Zarar</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Zarar mahsubundan önceki kazanç (veya dönem zararı)</span>
      <span class="input-suffix"><input type="text" name="sonuc" inputmode="decimal" autocomplete="off" value="<?= e($in['sonuc']) ?>" placeholder="Örn. 3.000.000,00"><b>TL</b></span>
      <small>Kurumlarda: ticari kâr + KKEG − zarar olsa dahi indirilecek istisnalar. Dönem zararıysa pozitif yazıp "Zarar"ı seçin.</small>
    </label>
    <fieldset>
      <legend>Geçmiş yıl zararları</legend>
      <div class="table-wrap">
        <table class="tbl tbl-giris" data-satirlar>
          <thead><tr><th scope="col">Yıl</th><th scope="col">Zarar (TL)</th><th scope="col">Önceden mahsup edilen (TL)</th><th scope="col" aria-label="Sil"></th></tr></thead>
          <tbody data-body>
            <?php foreach ($satirlar as $i => $x): ?>
              <tr data-satir>
                <td data-label="Yıl"><input type="text" name="yil[]" inputmode="numeric" maxlength="4" autocomplete="off" value="<?= e($x['yil']) ?>" placeholder="2023" aria-label="<?= $i + 1 ?>. satır zarar yılı"></td>
                <td data-label="Zarar (TL)"><input type="text" name="zarar[]" inputmode="decimal" autocomplete="off" value="<?= e($x['zarar']) ?>" placeholder="0,00" aria-label="<?= $i + 1 ?>. satır zarar tutarı"></td>
                <td data-label="Önceden mahsup edilen (TL)"><input type="text" name="kullanilan[]" inputmode="decimal" autocomplete="off" value="<?= e($x['kullanilan']) ?>" placeholder="0,00" aria-label="<?= $i + 1 ?>. satır önceki yıllarda mahsup edilen"></td>
                <td><button class="btn btn-ghost btn-sm" type="button" data-sil hidden aria-label="<?= $i + 1 ?>. satırı sil"><?= icon('trash') ?></button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <button class="btn btn-ghost btn-sm mt-2" type="button" data-ekle hidden><?= icon('plus') ?> Yıl ekle</button>
      <small class="muted gyz-ipucu">Boş satırlar dikkate alınmaz. Satırları yıl sırasıyla girmeniz gerekmez; hesap en eski yıldan başlar.</small>
    </fieldset>
    <button class="btn btn-primary btn-block mt-4" type="submit">Mahsubu hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Bu dönem mahsup edilen zarar</span><b data-o="mahsup"><?= $tlx($s['mahsup'] ?? null) ?></b></div>
    <table class="tbl" id="gz-ozet">
      <caption class="sr-only">Zarar mahsubu özeti</caption>
      <tbody>
        <tr><td>Zarar mahsubundan önceki kazanç</td><td class="r" data-o="kazanc"><?= $tlx($s['kazanc'] ?? null) ?></td></tr>
        <tr><td>Mahsup edilen geçmiş yıl zararı</td><td class="r" data-o="mahsup2"><?= $s ? ($s['mahsup'] > 0 ? '−' : '') . $tlx($s['mahsup']) : '—' ?></td></tr>
        <tr class="total"><td>Mahsup sonrası kazanç</td><td class="r" data-o="matrah"><?= $tlx($s['matrah'] ?? null) ?></td></tr>
        <tr><td>Sonraki yıllara devreden zarar</td><td class="r" data-o="devreden"><?= $tlx($s['devreden'] ?? null) ?></td></tr>
        <tr><td>Bu yıl sonunda süresi dolan zarar</td><td class="r" data-o="buYilDolan"><?= $tlx($s['buYilDolan'] ?? null) ?></td></tr>
        <tr><td>Daha önce süresi dolmuş zarar</td><td class="r" data-o="dolan"><?= $tlx($s['dolan'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <p class="result-note" data-o-not<?= $s && $s['cariZarar'] > 0 ? '' : ' hidden' ?>><?= $s && $s['cariZarar'] > 0 ? 'Cari dönem zarar olduğu için bu yıl mahsup yapılmaz; ' . e(tl($s['cariZarar'])) . ' TL dönem zararı ' . (int) ($s['cariYil'] + Calculator::sure()) . ' yılına kadar devreder.' : '' ?></p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#gz-tablo">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Beş yıllık süre: bir yılın zararı izleyen beş hesap döneminin kazancından indirilebilir (KVK md. 9/1-a, GVK md. 88). Mahsup en eski yıldan başlar.</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $s ? '' : ' hidden' ?>>
  <h2>Yıl yıl zarar mahsubu</h2>
  <div class="table-wrap" tabindex="0" aria-label="Zarar tablosu, yatay kaydırılabilir">
    <table class="tbl" id="gz-tablo">
      <thead><tr><th scope="col">Zarar yılı</th><th scope="col" class="r">Zarar</th><th scope="col" class="r">Önceden mahsup</th><th scope="col" class="r">Bu yıl mahsup</th><th scope="col" class="r">Süresi dolan</th><th scope="col" class="r">Devreden</th><th scope="col">Durum</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($s['rows'] ?? [] as $r): ?>
          <tr><td><?= (int) $r['yil'] ?></td><td class="r"><?= tl($r['zarar']) ?></td><td class="r"><?= tl($r['kullanilan']) ?></td><td class="r"><?= tl($r['mahsup']) ?></td><td class="r"><?= tl($r['dolan']) ?></td><td class="r"><?= tl($r['devreden']) ?></td><td><?= e(Calculator::durumMetni($r, (int) $s['cariYil'])) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($s): ?><tr class="total"><td>Toplam</td><td class="r"><?= tl($s['toplamZarar']) ?></td><td class="r"><?= tl(array_sum(array_column($s['rows'], 'kullanilan'))) ?></td><td class="r"><?= tl($s['mahsup']) ?></td><td class="r"><?= tl($s['dolan'] + $s['buYilDolan']) ?></td><td class="r"><?= tl($s['devreden']) ?></td><td></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('gyzarar') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/gyzarar.js')) ?>" defer></script>
<?php $this->end(); ?>
