<?php
/** @var App\Core\View $this */
use App\Core\BaslikYili;
use App\Core\Num;
use App\Tools\Deftertasdik\Calculator as C;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="dt-hata"' : '';
$tlx = static fn (string $k): string => $sonuc ? tl($sonuc['toplam'][$k]) . ' TL' : '—';
$yil = BaslikYili::aracYili((string) $tool['slug']);
?>
<style>
[data-deftertasdik] .dt-satir{border:var(--card-border);border-radius:var(--radius);padding:var(--space-3) var(--space-3) 0;margin-bottom:var(--space-3)}
[data-deftertasdik] .dt-satir legend{padding:0 6px}
[data-deftertasdik] .dt-satir .fld{margin-bottom:var(--space-3)}
[data-deftertasdik] .dt-satir [data-sil]{margin-bottom:var(--space-3)}
[data-deftertasdik] .dt-ipucu{margin:var(--space-3) 0 0;padding-left:1.2em}
[data-deftertasdik] .dt-dokum{margin-top:var(--space-4)}
</style>
<div class="tool-layout" data-deftertasdik>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="dt-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="dt-hata-js" data-err hidden role="alert"></div>
    <div data-satirlar-dt>
      <?php foreach ($satirlar as $i => $r): ?>
      <fieldset class="dt-satir" data-satir>
        <legend><span data-no><?= $i + 1 ?></span>. defter</legend>
        <label class="fld"><span>Defter türü</span>
          <select name="tur[]">
            <?php foreach (C::TURLER as $k => $ad): ?><option value="<?= e($k) ?>" <?= $r['tur'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
          </select>
          <small data-tur-not aria-live="polite" <?= isset(C::TUR_NOTU[$r['tur']]) ? '' : 'hidden' ?>><?= e(C::TUR_NOTU[$r['tur']] ?? '') ?></small></label>
        <label class="fld"><span>Tasdik türü</span>
          <select name="tasdik[]">
            <?php foreach (C::TASDIKLER as $k => $ad): ?><option value="<?= e($k) ?>" <?= $r['tasdik'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
          </select></label>
        <div class="fld-row">
          <label class="fld" data-alan="sayfa"><span>Sayfa sayısı (açılışta)</span>
            <input type="text" name="sayfa[]" inputmode="numeric" autocomplete="off" value="<?= e($r['sayfa']) ?>" placeholder="100"<?= $inv('sayfa:' . $i) ?>></label>
          <label class="fld"><span>Defter adedi</span>
            <input type="text" name="adet[]" inputmode="numeric" autocomplete="off" value="<?= e($r['adet']) ?>" placeholder="1"<?= $inv('adet:' . $i) ?>></label>
        </div>
        <button class="btn btn-ghost btn-sm" type="button" data-sil hidden><?= icon('trash') ?> <span data-sil-ad>Defteri sil</span></button>
      </fieldset>
      <?php endforeach; ?>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Tasdik ücretini hesapla</button>
    <?php /* JS kapalıyken sunucu satır ekler; Enter ilk düğmeyi (hesapla) çalıştırsın diye ondan sonra gelir. */ ?>
    <button class="btn btn-ghost btn-block mt-4" type="submit" name="ekle" value="1" data-ekle><?= icon('plus') ?> Başka defter ekle</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Noterde ödenecek toplam</span><b data-o="toplam"><?= $tlx('toplam') ?></b></div>
    <table class="tbl" id="dt-sonuc">
      <caption class="sr-only">Defter tasdik ücretinin kalemleri</caption>
      <tbody>
        <tr><td>Harç</td><td class="r" data-o="harc"><?= $tlx('harc') ?></td></tr>
        <tr><td><small>Harcın sayfa mühürleme kısmı</small></td><td class="r"><small data-o="muhur"><?= $tlx('muhur') ?></small></td></tr>
        <tr><td>Noter ücreti</td><td class="r" data-o="ucret"><?= $tlx('ucret') ?></td></tr>
        <tr><td>Yazı ücreti</td><td class="r" data-o="yazi"><?= $tlx('yazi') ?></td></tr>
        <tr><td>Onaylama ücreti</td><td class="r" data-o="onay"><?= $tlx('onay') ?></td></tr>
        <tr><td>KDV (%<?= e(Num::format($p['kdv'])) ?>, harç hariç)</td><td class="r" data-o="kdv"><?= $tlx('kdv') ?></td></tr>
        <tr class="total"><td>Toplam</td><td class="r" data-o="toplam2"><?= $tlx('toplam') ?></td></tr>
      </tbody>
    </table>
    <ul class="dt-ipucu result-note" data-ipucu <?= $sonuc && $sonuc['ipuclari'] ? '' : 'hidden' ?>><?php foreach ($sonuc['ipuclari'] ?? [] as $ip): ?><li><?= e($ip) ?></li><?php endforeach; ?></ul>
    <div class="table-wrap dt-dokum" data-dokum tabindex="0" role="region" aria-label="Defter dökümü" <?= $sonuc && count($sonuc['satirlar']) > 1 ? '' : 'hidden' ?>>
      <table class="tbl" id="dt-defterler">
        <caption class="sr-only">Defterlere göre tutar</caption>
        <thead><tr><th scope="col">Defter</th><th scope="col" class="r">Adet</th><th scope="col" class="r">Defter başına (TL)</th><th scope="col" class="r">Tutar (TL)</th></tr></thead>
        <tbody>
          <?php foreach ($sonuc['satirlar'] ?? [] as $r): ?>
          <tr><td><?= e($r['ad']) ?></td><td class="r"><?= (int) $r['adet'] ?></td><td class="r"><?= tl($r['birim']['toplam']) ?></td><td class="r"><?= tl($r['tutar']) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#dt-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= (int) $yil ?> tarifesi: yazı ücreti sayfa başına <?= e(tl($p['ucret']['yazi'])) ?>&nbsp;TL; açılış ve ara tasdik şerhi <?= C::YAZI_SAYFA['acilis'] ?>, kapanış şerhi <?= C::YAZI_SAYFA['kapanis'] ?> sayfa sayıldı. Yazı ücretinin kaç sayfadan alınacağını noterlik belirler; kesin tutar noterin verdiği makbuzdadır.</p>
    <p class="result-note">Kuruluş aşamasındaki şirketin defter tasdikinden harç alınmaz; tasdiki ticaret sicili müdürlüğü yapar ve buradaki toplam geçerli değildir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(array_values(C::ANAHTAR)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="deftertasdik-js"><?= json_encode(['P' => $p, 'KISA' => C::TUR_KISA, 'TUR_NOTU' => C::TUR_NOTU, 'YAZI' => C::YAZI_SAYFA, 'VARSAYILAN' => C::VARSAYILAN_SATIR,
    'AZAMI' => ['sayfa' => C::AZAMI_SAYFA, 'adet' => C::AZAMI_ADET, 'satir' => C::AZAMI_SATIR],
    'HATA' => ['sayfa' => C::HATA_SAYFA, 'adet' => C::HATA_ADET, 'satir' => C::HATA_SATIR]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('deftertasdik') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/deftertasdik.js')) ?>" defer></script>
<?php $this->end(); ?>
