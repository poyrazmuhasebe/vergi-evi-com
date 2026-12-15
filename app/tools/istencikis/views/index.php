<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Kidem\Calculator as Kidem;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="istencikis-hata"' : '';
$T = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$E = static fn (?float $n): string => $n === null ? '—' : ($n > 0 ? '−' . tl($n) : tl($n)) . ' TL';
$N = static fn (?float $n): string => $n === null ? '—' : Num::format($n, 0);
$yil = (string) \App\Core\BaslikYili::aracYili($tool['slug']);
?>
<div class="tool-layout" data-istencikis>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="istencikis-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="istencikis-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <label class="fld"><span>İşe giriş tarihi</span><input type="date" name="giris" value="<?= e($in['giris']) ?>" required<?= $inv('giris') ?>></label>
      <label class="fld"><span>İşten çıkış tarihi</span><input type="date" name="cikis" value="<?= e($in['cikis']) ?>" required<?= $inv('cikis') ?>></label>
    </div>
    <label class="fld"><span>Çıkış nedeni</span>
      <select name="neden"<?= $inv('neden') ?>>
        <?php foreach (Kidem::NEDENLER as $k => $n): ?><option value="<?= e($k) ?>"<?= $in['neden'] === $k ? ' selected' : '' ?>><?= e($n[0]) ?></option><?php endforeach; ?>
      </select>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Aylık brüt (çıplak) ücret</span>
        <span class="input-suffix"><input type="text" name="brut" inputmode="decimal" autocomplete="off" value="<?= e($in['brut']) ?>" placeholder="Örn. 45.000,00" required<?= $inv('brut') ?>><b>TL</b></span></label>
      <label class="fld"><span>Düzenli ek ödemeler (aylık)</span>
        <span class="input-suffix"><input type="text" name="ekler" inputmode="decimal" autocomplete="off" value="<?= e($in['ekler']) ?>" placeholder="Örn. 3.000,00"<?= $inv('ekler') ?>><b>TL</b></span>
        <small>Yemek, yol, düzenli prim gibi; kıdem ve ihbarda ücrete eklenir.</small></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Kullanılmamış yıllık izin</span>
        <span class="input-suffix"><input type="text" name="izin" inputmode="decimal" autocomplete="off" value="<?= e($in['izin']) ?>" placeholder="Örn. 12"<?= $inv('izin') ?>><b>gün</b></span></label>
      <label class="fld"><span>Çıkış ayında çalışılan gün</span>
        <span class="input-suffix"><input type="text" name="gun" inputmode="numeric" autocomplete="off" value="<?= e($in['gun']) ?>" placeholder="Boş: tarihten"<?= $inv('gun') ?>><b>gün</b></span>
        <small>Boşsa çıkış gününe göre bulunur (ay sonunda 30).</small></label>
    </div>
    <details class="adv"<?= $in['kum'] . $in['sonek'] . $in['tavan'] !== '' ? ' open' : '' ?>>
      <summary>Kümülatif matrah, diğer ödemeler ve kıdem tavanı</summary>
      <label class="fld"><span>Çıkış ayından önceki kümülatif GV matrahı</span>
        <span class="input-suffix"><input type="text" name="kum" inputmode="decimal" autocomplete="off" value="<?= e($in['kum']) ?>" placeholder="Boş: önceki aylar aynı ücret"<?= $inv('kum') ?>><b>TL</b></span>
        <small>Ocak'tan çıkış ayından önceki aya kadar bordrolardaki GV matrahı toplamı.</small></label>
      <div class="fld-row">
        <label class="fld"><span>Çıkış ayındaki diğer ücret ödemeleri</span>
          <span class="input-suffix"><input type="text" name="sonek" inputmode="decimal" autocomplete="off" value="<?= e($in['sonek']) ?>" placeholder="Örn. prim, mesai"<?= $inv('sonek') ?>><b>TL</b></span></label>
        <label class="fld"><span>Kıdem tavanı (elle)</span>
          <span class="input-suffix"><input type="text" name="tavan" inputmode="decimal" autocomplete="off" value="<?= e($in['tavan']) ?>" placeholder="Boş: çıkış tarihindeki"<?= $inv('tavan') ?>><b>TL</b></span></label>
      </div>
    </details>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Eline geçecek toplam (net)</span><b data-o="toplamNet"><?= $T($s['toplamNet'] ?? null) ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="istencikis-ozet">
        <caption class="sr-only">Kalem özeti</caption>
        <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Brüt</th></tr></thead>
        <tbody>
          <tr><td>Kıdem tazminatı (<span data-o="hizmetYil" data-f="n"><?= $N($s['hizmetYil'] ?? null) ?></span> yıl <span data-o="hizmetAy" data-f="n"><?= $N($s['hizmetAy'] ?? null) ?></span> ay <span data-o="hizmetGun" data-f="n"><?= $N($s['hizmetGun'] ?? null) ?></span> gün)</td><td class="r" data-o="kidemBrut"><?= $T($s['kidemBrut'] ?? null) ?></td></tr>
          <tr><td>İhbar tazminatı (<span data-o="ihbarHafta" data-f="n"><?= $N($s['ihbarHafta'] ?? null) ?></span> hafta)</td><td class="r" data-o="ihbarBrut"><?= $T($s['ihbarBrut'] ?? null) ?></td></tr>
          <tr><td>Kullanılmamış izin ücreti</td><td class="r" data-o="izinBrut"><?= $T($s['izinBrut'] ?? null) ?></td></tr>
          <tr><td>Çıkış ayı ücreti (<span data-o="ayGun" data-f="n"><?= $N($s['ayGun'] ?? null) ?></span> gün)</td><td class="r" data-o="sonMaas"><?= $T($s['sonMaas'] ?? null) ?></td></tr>
          <tr class="total"><td>Toplam brüt</td><td class="r" data-o="toplamBrut"><?= $T($s['toplamBrut'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="table-wrap">
      <table class="tbl" id="istencikis-sonuc">
        <caption>Kesintiler ve net</caption>
        <tbody>
          <tr><td>Kıdem: damga vergisi</td><td class="r" data-o="kidemDamga" data-f="eksi"><?= $E($s['kidemDamga'] ?? null) ?></td></tr>
          <tr class="total"><td>Net kıdem tazminatı</td><td class="r" data-o="kidemNet"><?= $T($s['kidemNet'] ?? null) ?></td></tr>
          <tr><td>Ücret kalemleri (ihbar + izin + çıkış ayı)</td><td class="r" data-o="ucretBrut"><?= $T($s['ucretBrut'] ?? null) ?></td></tr>
          <tr><td>SGK matrahı (üst sınır <span data-o="sgkUstSinir"><?= $T($s['sgkUstSinir'] ?? null) ?></span>)</td><td class="r" data-o="sgkMatrah"><?= $T($s['sgkMatrah'] ?? null) ?></td></tr>
          <tr><td>SGK işçi payı</td><td class="r" data-o="sgkIsci" data-f="eksi"><?= $E($s['sgkIsci'] ?? null) ?></td></tr>
          <tr><td>İşsizlik sigortası işçi payı</td><td class="r" data-o="issizlikIsci" data-f="eksi"><?= $E($s['issizlikIsci'] ?? null) ?></td></tr>
          <tr><td>Gelir vergisi matrahı (önceki kümülatif <span data-o="kumulatif"><?= $T($s['kumulatif'] ?? null) ?></span>)</td><td class="r" data-o="gvMatrah"><?= $T($s['gvMatrah'] ?? null) ?></td></tr>
          <tr><td>Gelir vergisi (hesaplanan <span data-o="hesaplananGv"><?= $T($s['hesaplananGv'] ?? null) ?></span> − asgari ücret istisnası <span data-o="gvIstisna"><?= $T($s['gvIstisna'] ?? null) ?></span>)</td><td class="r" data-o="gv" data-f="eksi"><?= $E($s['gv'] ?? null) ?></td></tr>
          <tr><td>Damga vergisi (hesaplanan <span data-o="hesaplananDv"><?= $T($s['hesaplananDv'] ?? null) ?></span> − istisna <span data-o="dvIstisna"><?= $T($s['dvIstisna'] ?? null) ?></span>)</td><td class="r" data-o="dv" data-f="eksi"><?= $E($s['dv'] ?? null) ?></td></tr>
          <tr class="total"><td>Ücret kalemleri net</td><td class="r" data-o="ucretNet"><?= $T($s['ucretNet'] ?? null) ?></td></tr>
          <tr class="total"><td>Toplam net</td><td class="r" data-o="toplamNet"><?= $T($s['toplamNet'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#istencikis-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-hak<?= $s && !$s['kidemHak'] ? '' : ' hidden' ?>>Kıdem tazminatı için en az 1 yıl hizmet ve kıdem hakkı doğuran bir çıkış nedeni gerekir; bu girdilerde kıdem ödenmez.</p>
    <p class="result-note"><?= e($yil) ?> parametreleri: kıdem tavanı çıkış tarihine göre (<span data-o="kidemTavan"><?= $T($s['kidemTavan'] ?? null) ?></span>), SGK işçi %<?= e(Tax::get('sgk_isci_orani')) ?> + işsizlik %<?= e(Tax::get('issizlik_isci_orani')) ?>, günlük PEK üst sınırı <?= tl(Tax::float('asgari_ucret_brut') * Tax::float('sgk_tavan_katsayi') / 30) ?> TL, damga binde <?= e(str_replace('.', ',', Tax::get('damga_ucret_binde'))) ?>. İhbar tazminatı SGK primine tabi değildir; kıdem tazminatından yalnız damga vergisi kesilir.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="istencikis-js"><?= json_encode(['nedenler' => array_map(static fn (array $n): array => [$n[1], $n[2]], Kidem::NEDENLER),
    'tavan' => App\Core\Tax::severanceTable()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('istencikis') ?>
<script src="<?= e(asset('js/tools/istencikis.js')) ?>" defer></script>
<?php $this->end(); ?>
