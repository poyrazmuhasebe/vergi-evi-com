<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$pct = static fn (float $v): string => '%' . str_replace('.', ',', rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
$o = static fn (string $k): string => $sonuc ? tl($sonuc[$k]) . ' TL' : '—';
$kal = [];
foreach ($sonuc['kalemler'] ?? [] as $k) {
    $kal[$k['kod']] = $k;
}
$ko = static fn (string $kod, string $yan): string => isset($kal[$kod]) ? tl($kal[$kod][$yan]) . ' TL' : '—';
$oranlar = [
    'myo' => ['Malullük, yaşlılık ve ölüm sigortası', $p['myoIsci'], $p['myoIsveren']],
    'gss' => ['Genel sağlık sigortası', $p['sgkIsci'] - $p['myoIsci'], $p['gssIsveren']],
    'kv' => ['Kısa vadeli sigorta kolları', 0.0, max(0.0, $p['sgkIsveren'] - $p['myoIsveren'] - $p['gssIsveren'])],
    'issizlik' => ['İşsizlik sigortası', $p['issizlikIsci'], $p['issizlikIsveren']],
];
// Erişilebilirlik: sunucu hatasında hatalı alan (Prim mesajına göre) işaretlenir ve hata mesajına bağlanır.
$hataAlan = match (true) {
    !$hata => null,
    !empty($hataAlanF ?? null) => $hataAlanF,
    str_starts_with($hata, 'Prim gün') => 'gun',
    str_starts_with($hata, 'Aylık brüt'), str_starts_with($hata, 'Brüt ücret') => 'brut',
    str_starts_with($hata, 'İşyeri türünü') => 'isyeri',
    default => null,
};
$inv = static fn (string $n): string => $hataAlan === $n ? ' aria-invalid="true" aria-describedby="sgkprimi-hata"' : '';
?>
<div class="tool-layout" data-sgkprimi>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="sgkprimi-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="sgkprimi-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="sgkprimi-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Aylık brüt ücret (prime esas kazanç)</span>
      <span class="input-suffix"><input type="text" name="brut" inputmode="decimal" autocomplete="off" value="<?= e($in['brut']) ?>" placeholder="Örn. 50.000,00" required<?= $inv('brut') ?>><b>TL</b></span>
      <small>Ayın prime tabi tüm kazançları (ücret, prim, ikramiye vb.). Binlik ayırıcı nokta, ondalık virgül.</small>
    </label>
    <label class="fld"><span>Prim gün sayısı</span>
      <input type="number" name="gun" min="1" max="30" step="1" inputmode="numeric" value="<?= e($in['gun']) ?>" aria-required="true"<?= $inv('gun') ?>>
      <small>1–30 gün. Eksik günlü ayda taban ve tavan gün sayısıyla orantılı uygulanır.</small></label>
    <fieldset>
      <legend id="sgkprimi-isyeri-lbl">İşyeri türü (Hazine teşviki, 5510 md. 81/1-ı)</legend>
      <div class="seg" role="radiogroup" aria-labelledby="sgkprimi-isyeri-lbl"<?= $inv('isyeri') ?>>
        <label><input type="radio" name="isyeri" value="imalat" <?= $in['isyeri'] === 'imalat' ? 'checked' : '' ?>><span>İmalat (<?= e(str_replace('%', '', $pct($p['puanImalat']))) ?> puan)</span></label>
        <label><input type="radio" name="isyeri" value="diger" <?= $in['isyeri'] === 'diger' ? 'checked' : '' ?>><span>İmalat dışı (<?= e(str_replace('%', '', $pct($p['puanDiger']))) ?> puan)</span></label>
        <label><input type="radio" name="isyeri" value="yok" <?= $in['isyeri'] === 'yok' ? 'checked' : '' ?>><span>Teşviksiz</span></label>
      </div>
    </fieldset>
    <button class="btn btn-primary btn-block" type="submit">Primi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>SGK'ya ödenecek toplam prim (işçi + işveren)</span><b data-o="toplam"><?= $o('toplam') ?></b></div>
    <table class="tbl" id="sp-ozet">
      <caption class="sr-only">Prime esas kazanç</caption>
      <tbody>
        <tr><td>Prime esas kazanç (PEK)</td><td class="r" data-o="pek"><?= $o('pek') ?></td></tr>
        <tr><td>Günlük PEK</td><td class="r" data-o="gunluk"><?= $o('gunluk') ?></td></tr>
        <tr><td>PEK alt sınırı (gün orantılı)</td><td class="r" data-o="taban"><?= $o('taban') ?></td></tr>
        <tr><td>PEK üst sınırı (gün orantılı)</td><td class="r" data-o="tavan"><?= $o('tavan') ?></td></tr>
      </tbody>
    </table>
    <div class="table-wrap mt-4" tabindex="0" aria-label="SGK primi dökümü">
      <table class="tbl" id="sp-sonuc">
        <caption class="sr-only">Sigorta kollarına göre SGK primi</caption>
        <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Oran (işçi / işveren)</th><th scope="col" class="r">İşçi</th><th scope="col" class="r">İşveren</th></tr></thead>
        <tbody>
          <?php foreach ($oranlar as $kod => [$ad, $oi, $ov]): ?>
            <tr><td><?= e($ad) ?></td><td class="r"><?= e($pct($oi)) ?> / <?= e($pct($ov)) ?></td>
              <td class="r" data-o="<?= e($kod) ?>.isci"><?= $ko($kod, 'isci') ?></td><td class="r" data-o="<?= e($kod) ?>.isveren"><?= $ko($kod, 'isveren') ?></td></tr>
          <?php endforeach; ?>
          <tr class="total"><td>Toplam (teşvik öncesi)</td><td class="r"><?= e($pct($p['sgkIsci'] + $p['issizlikIsci'])) ?> / <?= e($pct($p['sgkIsveren'] + $p['issizlikIsveren'])) ?></td>
            <td class="r" data-o="isci"><?= $o('isci') ?></td><td class="r" data-o="isverenOnce"><?= $o('isverenOnce') ?></td></tr>
          <tr><td>Hazine teşviki</td><td class="r" data-o-puan><?= $sonuc ? e('−' . str_replace('%', '', $pct($sonuc['puan'])) . ' puan') : '—' ?></td>
            <td class="r">—</td><td class="r" data-o="tesvik"><?= $sonuc ? (abs($sonuc['tesvik']) >= 0.005 ? '−' . tl($sonuc['tesvik']) : tl(0.0)) . ' TL' : '—' /* teşvik yoksa "−0,00" basılmaz */ ?></td></tr>
          <tr class="total"><td>Ödenecek prim</td><td class="r"></td><td class="r" data-o="isci"><?= $o('isci') ?></td><td class="r" data-o="isveren"><?= $o('isveren') ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="alert alert-warning mt-4" data-taban <?= $sonuc && $sonuc['tabanAlti'] ? '' : 'hidden' ?>><?= $sonuc && $sonuc['tabanAlti'] ? e('Brüt ücret, ' . $sonuc['gun'] . ' günlük PEK alt sınırının (' . tl($sonuc['taban']) . ' TL) altında; primler alt sınır üzerinden hesaplandı. Kısmi süreli çalışmada ay içindeki gün sayısını çalışılan saate göre girin.') : '' ?></div>
    <div class="alert alert-warning mt-4" data-tavan <?= $sonuc && $sonuc['tavanAsimi'] > 0 ? '' : 'hidden' ?>><?= $sonuc && $sonuc['tavanAsimi'] > 0 ? e('Brüt ücret, ' . $sonuc['gun'] . ' günlük PEK üst sınırını (' . tl($sonuc['tavan']) . ' TL) aşıyor; aşan ' . tl($sonuc['tavanAsimi']) . ' TL için prim hesaplanmaz.') : '' ?></div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#sp-sonuc">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($p['yil']) ?> parametreleri: brüt asgari ücret <?= tl($p['asgari']) ?>&nbsp;TL (günlük <?= tl($p['asgari'] / 30) ?>&nbsp;TL), tavan katsayısı <?= e(str_replace('%', '', $pct($p['katsayi']))) ?>,
      SGK işçi <?= e($pct($p['sgkIsci'])) ?>, işveren <?= e($pct($p['sgkIsveren'])) ?>, işsizlik işçi <?= e($pct($p['issizlikIsci'])) ?>, işveren <?= e($pct($p['issizlikIsveren'])) ?>.
      Hesap 4/a (hizmet akdiyle çalışan) sigortalılar içindir; işsizlik sigortasının %1 devlet payı ve asgari ücret desteği dahil değildir.
      Kendi adına çalışanlar için <a href="<?= e(path('/araclar/bag-kur-primi-hesaplama')) ?>">Bağ-Kur primi hesaplama</a> aracına bakın.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(['sgkprimi_myo_isci', 'sgkprimi_myo_isveren', 'sgkprimi_gss_isveren', 'sgk_tesvik_imalat', 'sgk_tesvik_diger']), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('sgkprimi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/sgkprimi.js')) ?>" defer></script>
<?php $this->end(); ?>
