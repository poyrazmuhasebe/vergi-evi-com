<?php
/** @var App\Core\View $this */
use App\Core\Tax;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$sureTxt = static fn (array $x): string => $x['yil'] . ' yıl ' . $x['ay'] . ' ay ' . $x['gun'] . ' gün';
$damgaBinde = str_replace('.', ',', Tax::get('damga_ucret_binde'));
// Erişilebilirlik: sunucu hatasında hatalı alan işaretlenir ve hata mesajına bağlanır.
$hataAlan = $hataAlan ?? null;
// $hataAlan tek alan adı ya da iki alanı birden ilgilendiren hatalarda alan adı dizisidir.
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="ihbar-hata"' : '';
?>
<div class="tool-layout" data-ihbar>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="ihbar-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="ihbar-hata" role="alert" data-err-ssr><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="ihbar-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>İşe giriş tarihi</span><input type="date" name="giris" value="<?= e($in['giris']) ?>" required<?= $inv('giris') ?>></label>
      <label class="fld"><span>İşten çıkış tarihi</span><input type="date" name="cikis" value="<?= e($in['cikis']) ?>" required<?= $inv('cikis') ?>></label>
    </div>
    <label class="fld"><span>Son aylık brüt ücret</span>
      <span class="input-suffix"><input type="text" name="brut" inputmode="decimal" autocomplete="off" value="<?= e($in['brut']) ?>" placeholder="Örn. 40.000,00" required<?= $inv('brut') ?>><b>TL</b></span>
      <small>Çıkış tarihindeki aylık brüt (çıplak) ücret.</small>
    </label>
    <label class="fld"><span>Düzenli ek ödemeler (aylık)</span>
      <span class="input-suffix"><input type="text" name="ekler" inputmode="decimal" autocomplete="off" value="<?= e($in['ekler']) ?>" placeholder="Örn. 2.000,00"<?= $inv('ekler') ?>><b>TL</b></span>
      <small>Yemek, yol, düzenli prim ve ikramiyenin aylık karşılığı. Ücrete eklenerek giydirilmiş ücret bulunur.</small>
    </label>
    <label class="fld"><span>Yıl içi kümülatif gelir vergisi matrahı</span>
      <span class="input-suffix"><input type="text" name="kum" inputmode="decimal" autocomplete="off" value="<?= e($in['kum']) ?>" placeholder="Örn. 340.000,00"<?= $inv('kum') ?>><b>TL</b></span>
      <small>Çıkış ayının normal ücreti dahil, bu yıl bordroda oluşan toplam GV matrahı. Bilinmiyorsa boş bırakın (0 alınır).</small>
    </label>
    <details class="adv"<?= $in['hafta'] !== '' ? ' open' : '' ?>>
      <summary>Sözleşmeyle artırılmış bildirim süresi</summary>
      <label class="fld mt-3"><span>Bildirim süresi (hafta)</span>
        <input type="number" name="hafta" min="1" max="52" step="1" value="<?= e($in['hafta']) ?>" placeholder="Boş: yasal süre"<?= $inv('hafta') ?>>
        <small>Süreler sözleşmeyle artırılabilir, azaltılamaz. Yasal süreden kısa bir değer girilirse yasal süre uygulanır.</small>
      </label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">İhbar tazminatını hesapla</button>
    <?php if (!App\Core\Embed::active()): ?>
    <div class="mt-2">
      <?php /* Formdaki değerler GET ile işten çıkış aracına taşınır (JS gerekmez; fesih türü: işverenin bildirimsiz feshi). */ ?>
      <button class="btn btn-ghost btn-sm" type="submit" formaction="<?= e(path('/araclar/isten-cikis-hesaplama')) ?>" formmethod="get" formnovalidate name="neden" value="isveren" data-tum-haklar>Tüm hakları birlikte hesapla</button>
      <small class="muted arac-not">Kıdem ve ihbar tazminatı, kullanılmamış izin ücreti ve son ay maaşı tek tabloda (İşten Çıkış Hesaplama).</small>
    </div>
    <?php endif; ?>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Net ihbar tazminatı</span><b data-o="net"><?= $s ? tl($s['net']) . ' TL' : '—' ?></b></div>
    <table class="tbl" id="ihbar-sonuc">
      <caption class="sr-only">İhbar tazminatı hesap sonucu</caption>
      <tbody>
        <tr><td>Hizmet süresi</td><td class="r" data-o="sure"><?= $s ? e($sureTxt($s['sure'])) : '—' ?></td></tr>
        <tr><td>Bildirim süresi</td><td class="r" data-o="hafta"><?= $s ? (int) $s['hafta'] . ' hafta (' . (int) $s['gun'] . ' gün)' : '—' ?></td></tr>
        <tr><td>Giydirilmiş aylık brüt ücret</td><td class="r" data-o="giydirilmis"><?= $s ? tl($s['giydirilmis']) . ' TL' : '—' ?></td></tr>
        <tr><td>Günlük giydirilmiş ücret</td><td class="r" data-o="gunluk"><?= $s ? tl($s['gunluk']) . ' TL' : '—' ?></td></tr>
        <tr><td>Brüt ihbar tazminatı</td><td class="r" data-o="brut"><?= $s ? tl($s['brut']) . ' TL' : '—' ?></td></tr>
        <tr><td>Gelir vergisi</td><td class="r" data-o="gv"><?= $s ? '−' . tl($s['gv']) . ' TL' : '—' ?></td></tr>
        <tr><td>Damga vergisi (binde <?= e($damgaBinde) ?>)</td><td class="r" data-o="damga"><?= $s ? '−' . tl($s['damga']) . ' TL' : '—' ?></td></tr>
        <tr class="total"><td>Net ihbar tazminatı</td><td class="r" data-o="net2"><?= $s ? tl($s['net']) . ' TL' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info mt-4" data-o-not <?= $s && $s['hafta'] !== $s['yasalHafta'] ? '' : 'hidden' ?>><?= $s ? 'Yasal bildirim süresi ' . (int) $s['yasalHafta'] . ' hafta; sözleşmedeki ' . (int) $s['hafta'] . ' haftalık süre uygulandı.' : '' ?></div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#ihbar-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Formül: giydirilmiş aylık ücret / 30 × bildirim haftası × 7. Gelir vergisi kümülatif matraha göre ücret tarifesinden, damga vergisi binde <?= e($damgaBinde) ?> oranıyla hesaplanır; SGK primi kesilmez. Oran ve tutarlar <?= e((string) \App\Core\BaslikYili::aracYili($tool['slug'])) ?> yılında yürürlükte olanlardır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('ihbar') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/ihbar.js')) ?>" defer></script>
<?php $this->end(); ?>
