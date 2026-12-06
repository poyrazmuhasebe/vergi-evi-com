<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$pct = static fn (float $n, int $dec = 4): string => rtrim(rtrim(number_format($n, $dec, ',', '.'), '0'), ',');
$dmy = static fn (string $iso): string => substr($iso, 8, 2) . '.' . substr($iso, 5, 2) . '.' . substr($iso, 0, 4);
$guncel = end($rates);
// Erişilebilirlik: sunucu hatasında hatalı alan (Calculator mesajına göre) işaretlenir ve hata mesajına bağlanır.
$okTarih = static fn (string $s): bool => (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
$hataAlan = match (true) {
    !$hata => null,
    str_starts_with($hata, 'Tutarı'), str_starts_with($hata, 'Borç tutarını') => 'tutar',
    // İki tarihi ilgilendiren hatalarda iki alan da işaretlenir (eksik tarih hatasında yalnız eksik olanlar).
    str_starts_with($hata, 'Vade ve ödeme') => array_keys(array_filter(['vade' => !$okTarih($in['vade']), 'odeme' => !$okTarih($in['odeme'])])),
    str_starts_with($hata, 'Ödeme tarihi') => ['vade', 'odeme'],
    str_starts_with($hata, 'Oran tablosu') => 'vade',
    default => null,
};
$turNot = static fn (?array $s): string => $s === null ? '' : ($s['uygulanmaz'] ? 'Bu alacak türüne gecikme zammı uygulanmaz (6183 md. 51/3).'
    : ($s['tekSefer'] ? 'Köylerde tahsildarca toplanan alacaklarda süreye bağlı olmayan tek seferlik zam uygulanır (6183 md. 53).'
    : ($s['katsayi'] != 1 ? 'Mahkemelerce verilen ceza nitelikli alacaklarda oranın yarısı uygulanır (6183 md. 51/3); günlük oran yarıya indirilmiş aylık orandan bulunur.' : '')));
$dokumVar = $sonuc && $sonuc['rows'] !== [];
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="gecikmezammi-hata"' : '';
?>
<div class="tool-layout" data-gz>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="gecikmezammi-hata"' : '' ?>>
    <?php if (!$uyumlu): ?><div class="alert alert-warning" role="note">Oran tablosunun son satırı (aylık %<?= e($pct($guncel[1])) ?>) sitenin genel gecikme zammı parametresiyle (aylık %<?= e($pct($ortakOran)) ?>) uyuşmuyor. Güncel oranı Resmî Gazete'den teyit edin.</div><?php endif; ?>
    <?php if ($hata): ?><div class="alert alert-error" id="gecikmezammi-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="gecikmezammi-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Vadesinde ödenmeyen borç (asıl)</span>
      <span class="input-suffix"><input type="text" name="tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['tutar']) ?>" placeholder="Örn. 10.000,00" required<?= $inv('tutar') ?>><b>TL</b></span>
      <small>Gecikme zammı asıl alacağa uygulanır; fer'i alacakları eklemeyin. Ceza nitelikli alacak için tutarı ayrıca girip aşağıdan alacak türünü seçin.</small>
    </label>
    <label class="fld"><span>Alacak türü</span>
      <select name="tur"><?php foreach (App\Tools\Gecikmezammi\Calculator::ALACAK_TURLERI as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['tur'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?></select>
      <small>Belediye alacaklarında (emlak vergisi, ÇTV) oran vergi dairesi alacaklarıyla aynıdır (2464 s.K. md. 98). Belediye kira ve su alacakları, SGK primleri kapsam dışıdır.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Vade tarihi (son ödeme günü)</span><input type="date" name="vade" value="<?= e($in['vade']) ?>" aria-required="true"<?= $inv('vade') ?>></label>
      <label class="fld"><span>Ödeme tarihi</span><input type="date" name="odeme" value="<?= e($in['odeme']) ?>" aria-required="true"<?= $inv('odeme') ?>></label>
    </div>
    <label class="check"><input type="checkbox" name="kaydir" value="1"<?= ($in['kaydir'] ?? '') === '1' ? ' checked' : '' ?>> Son ödeme günü hafta sonu ya da resmî tatile denk geldiyse ilk iş gününe kaydır</label>
    <small class="muted">Örneğin emlak vergisinin 31 Mayıs ya da 30 Kasım taksiti hafta sonuna denk gelirse süre izleyen ilk iş günü biter (VUK md. 18; 6183 md. 8); zam bu günün ertesinden işler. Arife yarım günleri süreyi uzatmaz.</small>
    <details class="adv">
      <summary>Uygulanan oran tablosu</summary>
      <div class="table-wrap mt-3">
        <table class="tbl">
          <caption class="sr-only">Gecikme zammı oranları</caption>
          <thead><tr><th scope="col">Başlangıç</th><th scope="col" class="r">Aylık oran</th></tr></thead>
          <tbody>
            <?php foreach (array_reverse($rates) as $r): ?><tr><td><?= e($dmy($r[0])) ?></td><td class="r">%<?= e($pct($r[1])) ?></td></tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <small class="muted">Oranlar Resmî Gazete'de yayımlanan Cumhurbaşkanı kararlarından izlenir ve değiştiğinde güncellenir.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Gecikme zammını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Gecikme zammı</span><b data-o="toplamZam"><?= $sonuc ? tl($sonuc['toplamZam']) . ' TL' : '—' ?></b></div>
    <table class="tbl" id="gz-ozet">
      <caption class="sr-only">Gecikme zammı özeti</caption>
      <tbody>
        <tr><td>Asıl borç</td><td class="r" data-o="tutar"><?= $sonuc ? tl($sonuc['tutar']) . ' TL' : '—' ?></td></tr>
        <tr><td>Gecikilen süre</td><td class="r" data-o="toplamGun"><?= $sonuc ? (int) $sonuc['toplamGun'] . ' gün' : '—' ?></td></tr>
        <tr><td>Toplam uygulanan oran</td><td class="r" data-o="toplamOran"><?= $sonuc ? '%' . e($pct($sonuc['toplamOran'])) : '—' ?></td></tr>
        <tr class="total"><td>Ödenecek toplam (asıl + zam)</td><td class="r" data-o="odenecek"><?= $sonuc ? tl($sonuc['odenecek']) . ' TL' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info" data-gz-kayma<?= ($kayma ?? null) === null ? ' hidden' : '' ?>><?= e((string) ($kayma ?? '')) ?></div>
    <div class="alert alert-info" data-gz-not<?= $turNot($sonuc) === '' ? ' hidden' : '' ?>><?= e($turNot($sonuc)) ?></div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#gz-dokum">Dökümü kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Formül: her oran dönemi için tutar × (tam ay × aylık oran + kalan gün × günlük oran). Günlük oran aylık oranın 30'da biridir ve virgülden sonra 6 haneye yukarı yuvarlanır (aylık %<?= e($pct($guncel[1])) ?> için günlük %<?= e($pct(App\Tools\Gecikmezammi\Calculator::gunlukOran($guncel[1]))) ?>). Güncel oran: <?= e($dmy($guncel[0])) ?> tarihinden itibaren aylık %<?= e($pct($guncel[1])) ?>. Vergi gecikme faizi (VUK md. 112) ve pişmanlık zammı da aynı oranla hesaplanır, ancak süre ve ay kesri kuralları farklıdır; bu araç yalnızca 6183 md. 51 gecikme zammını hesaplar.</p>
  </section>
</div>

<section class="plan-wrap" <?= $dokumVar ? '' : 'hidden' ?> data-plan-wrap>
  <h2>Dönemlere göre döküm</h2>
  <div class="table-wrap" tabindex="0" aria-label="Gecikme zammı dökümü, yatay kaydırılabilir">
    <table class="tbl" id="gz-dokum">
      <thead><tr><th scope="col">Başlangıç</th><th scope="col">Bitiş</th><th scope="col" class="r">Ay</th><th scope="col" class="r">Gün</th><th scope="col" class="r">Aylık oran</th><th scope="col" class="r">Uygulanan oran</th><th scope="col" class="r">Gecikme zammı</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($sonuc['rows'] ?? [] as $r): ?>
          <tr><td><?= e($r['baslangic']) ?></td><td><?= e($r['bitis']) ?></td><td class="r"><?= (int) $r['ay'] ?></td><td class="r"><?= (int) $r['gun'] ?></td><td class="r">%<?= e($pct($r['oran'])) ?></td><td class="r">%<?= e($pct($r['uygulanan'])) ?></td><td class="r"><?= tl($r['zam']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($dokumVar): ?><tr class="total"><td colspan="5">Toplam</td><td class="r">%<?= e($pct($sonuc['toplamOran'])) ?></td><td class="r"><?= tl($sonuc['toplamZam']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<script type="application/json" id="gz-oranlar"><?= json_encode($rates, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="gz-takvim"><?= json_encode(['bayramlar' => App\Core\Takvim::bayramlar(), 'yil' => [App\Tools\Gecikmezammi\Calculator::KAYDIRMA_YIL_ALT, App\Tools\Gecikmezammi\Calculator::KAYDIRMA_YIL_UST]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="gz-turler"><?= json_encode($ayarlar ?? App\Tools\Gecikmezammi\Calculator::turAyarlari(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('gecikmezammi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/gecikmezammi.js')) ?>" defer></script>
<?php $this->end(); ?>
