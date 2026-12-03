<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$pct = static fn (float $v): string => str_replace('.', ',', rtrim(rtrim(number_format($v, 2, '.', ''), '0'), '.'));
$cols = [
    'brut' => 'Gereken brüt', 'net' => 'Net ücret', 'sgk' => 'SGK işçi', 'issizlik' => 'İşsizlik işçi', 'gvMatrah' => 'GV matrahı',
    'kumulatif' => 'Kümülatif matrah', 'gv' => 'Gelir vergisi', 'damga' => 'Damga vergisi', 'sgkIsveren' => 'İşveren SGK',
    'issizlikIsveren' => 'İşveren işsizlik', 'maliyet' => 'İşveren maliyeti',
];
$rows = $sonuc['rows'] ?? [];
$t = $sonuc['toplam'] ?? null;
$v = static fn (?array $a, string $k): string => $a ? tl($a[$k]) . ' TL' : '—';
// Erişilebilirlik: sunucu hatasında hatalı alan işaretlenir ve hata mesajına bağlanır.
$bozuk = static fn (string $k): bool => ($x = App\Core\Num::parse($in[$k])) === null || is_nan($x);
$hataAlan = match (true) {
    !$hata => null,
    // Biçim hatası iki alanı ilgilendirir: sayı olmayan her alan işaretlenir (teşviksizde puan kullanılmaz).
    str_starts_with($hata, 'Tutarları') => array_keys(array_filter(['net' => $bozuk('net'), 'puan' => $in['tesvik'] === '1' && $bozuk('puan')])),
    str_starts_with($hata, 'Teşvik puanı') => 'puan',
    str_starts_with($hata, 'Net ücret') => 'net',
    default => null,
};
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="nettenbrute-hata"' : '';
?>
<div class="tool-layout" data-nettenbrute>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="nettenbrute-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="nettenbrute-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="nettenbrute-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Aylık hedef net ücret</span>
      <span class="input-suffix"><input type="text" name="net" inputmode="decimal" autocomplete="off" value="<?= e($in['net']) ?>" placeholder="Örn. 40.000,00" required<?= $inv('net') ?>><b>TL</b></span>
      <small>Çalışanın eline geçmesini istediğiniz aylık tutar.</small>
    </label>
    <fieldset>
      <legend>İşveren SGK teşviki (5510 md. 81/ı)</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="tesvik" value="1" <?= $in['tesvik'] === '1' ? 'checked' : '' ?>><span>Teşvikli</span></label>
        <label><input type="radio" name="tesvik" value="0" <?= $in['tesvik'] === '0' ? 'checked' : '' ?>><span>Teşviksiz</span></label>
      </div>
    </fieldset>
    <details class="adv">
      <summary>Teşvik puanı</summary>
      <label class="fld mt-3"><span>Teşvik puanı</span>
        <span class="input-suffix"><input type="text" name="puan" inputmode="decimal" autocomplete="off" value="<?= e($in['puan']) ?>"<?= $inv('puan') ?>><b>puan</b></span>
        <small>İşveren SGK payından (%<?= e($pct($p['sgkIsveren'])) ?>) düşülür. 2026'da imalat sektöründe 5, imalat dışı sektörlerde 2 puan (SGK 2026/1 Genelgesi). Brüt ücreti değiştirmez, yalnız işveren maliyetini etkiler.</small></label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Brüt ücreti bul</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ocak ayı gereken brüt ücret</span><b data-o="brut"><?= $v($rows[0] ?? null, 'brut') ?></b></div>
    <table class="tbl" id="nb-ozet">
      <caption class="sr-only">Netten brüte özet</caption>
      <tbody>
        <tr><td>Ocak net ücret</td><td class="r" data-o="net"><?= $v($rows[0] ?? null, 'net') ?></td></tr>
        <tr><td>Ocak işveren maliyeti</td><td class="r" data-o="maliyet"><?= $v($rows[0] ?? null, 'maliyet') ?></td></tr>
        <tr><td>Aralık ayı gereken brüt</td><td class="r" data-o="brut12"><?= $v($rows[11] ?? null, 'brut') ?></td></tr>
        <tr class="total"><td>Yıllık toplam brüt</td><td class="r" data-t="brut"><?= $v($t, 'brut') ?></td></tr>
        <tr><td>Yıllık ortalama brüt</td><td class="r" data-t="ort"><?= $t ? tl($t['brut'] / 12) . ' TL' : '—' ?></td></tr>
        <tr><td>Yıllık işveren maliyeti</td><td class="r" data-t="maliyet"><?= $v($t, 'maliyet') ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-warning mt-4" data-taban <?= $rows && App\Tools\Maas\Bordro::tabanAlti($rows, $p) ? '' : 'hidden' ?>><?= e(App\Tools\Maas\Bordro::tabanUyari($p)) ?></div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#nb-bordro">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Her ay için net ücreti hedefe ulaştıran en küçük brüt, kuruş hassasiyetinde aranır; yuvarlama nedeniyle net 1–2 kuruş fazla çıkabilir.
      <?= e($p['yil']) ?> parametreleri: brüt asgari ücret <?= tl($p['asgari']) ?>&nbsp;TL, SGK tavanı <?= tl($p['tavan']) ?>&nbsp;TL, SGK işçi %<?= e($pct($p['sgkIsci'])) ?>,
      işsizlik işçi %<?= e($pct($p['issizlikIsci'])) ?>, işveren SGK %<?= e($pct($p['sgkIsveren'])) ?>, işveren işsizlik %<?= e($pct($p['issizlikIsveren'])) ?>, damga binde <?= e($pct($p['damgaBinde'])) ?>.</p>
  </section>
</div>

<?= $this->insert('tool:maas/tablo', ['id' => 'nb-bordro', 'cols' => $cols, 'rows' => $rows, 'toplam' => $t, 'baslik' => '12 aylık brüt ücret tablosu']) ?>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="nb-cols"><?= json_encode(array_map(null, array_keys($cols), array_values($cols)), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= $this->insert('tool:maas/bordro-js') ?>
<?= App\Core\Formul\Arac::istemciBlogu('nettenbrute') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/nettenbrute.js')) ?>" defer></script>
<?php $this->end(); ?>
