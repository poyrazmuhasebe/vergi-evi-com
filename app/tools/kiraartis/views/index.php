<?php
/** @var App\Core\View $this */
use App\Tools\Kiraartis\Calculator as K;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$pct = static fn (float $n): string => '%' . tl($n);
$tlv = static fn (?array $s, string $k, string $suf = ''): string => $s ? tl($s[$k]) . $suf : '—';
// Erişilebilirlik: hata mesajı → hatalı alan(lar); aynı tablo betikte de kullanılır (JS ve sunucu aynı alanları işaretler).
// Biçim hatasında (iki alanı ilgilendirir) yalnız sayı olmayan alanlar işaretlenir.
$hataMap = [
    'Tutar ve oranı' => ['kira', 'oran'],
    'Mevcut kira' => ['kira'],
    'Kararlaştırılan artış' => ['oran'],
    'Yenileme ayı' => ['ay', 'yil'],
    'Sözleşme başlangıç' => ['baslangic'],
];
$hataAlan = [];
foreach ($hata ? $hataMap : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $k === 'Tutar ve oranı' ? array_values(array_filter($a, static fn (string $n): bool => is_nan((float) App\Core\Num::parse($in[$n])))) : $a;
        break;
    }
}
if ($hata && ($hataAlani ?? null) !== null) {
    $hataAlan = $hataAlani; // formül doğrulamasının alan anahtarı (mesaj panelden değişse de doğru alan)
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kiraartis-hata"' : '';
$secili = $in['ym'];
$next = K::addMonths($table[count($table) - 1]['kira'], 1);
$kiraVal = App\Core\Num::parse($in['kira']);
$kiraOk = $kiraVal !== null && !is_nan($kiraVal) && $kiraVal > 0 && $kiraVal <= 1e11;
$yeniFor = static fn (float $oran): string => $kiraOk ? tl(App\Core\Num::round2($kiraVal + App\Core\Num::round2($kiraVal * $oran / 100))) : '—';
$bekleMsg = static function (?array $d): string {
    if (!$d || $d['durum'] !== 'bekleniyor') {
        return '';
    }
    $ym = K::addMonths($d['veri'], 1);
    return $d['gecti']
        ? K::label($d['veri']) . ' TÜFE verisi ' . K::fd($d['tarih']) . ' tarihinde açıklanmış olmalı, ancak bu sitedeki tabloya henüz eklenmedi. ' . K::label($ym) . ' yenilemeleri için TÜİK bültenindeki "12 aylık ortalamalara göre değişim" oranını kullanın.'
        : K::label($ym) . ' yenilemelerine uygulanacak oran (' . K::label($d['veri']) . ' TÜFE verisi) henüz açıklanmadı. Bu ayın oranı ' . K::fd($d['tarih']) . ' tarihinde açıklanacak (yaklaşık tarih: TÜİK veriyi genellikle ayın 3\'ünde, hafta sonuna denk gelirse izleyen iş günü yayımlar; kesin tarih TÜİK Ulusal Veri Yayımlama Takvimi\'ndedir).';
};
$kaynak = static function (?array $s, ?array $d): string {
    if (!$s || !$d || !$d['satir']) {
        return '';
    }
    $r = $d['satir'];
    $src = K::label($r['veri']) . ' TÜFE 12 aylık ortalama değişimi' . ($r['bulten'] ? ', bülten ' . K::fd($r['bulten']) : '');
    return $s['karar'] !== null && !$s['asim']
        ? 'Kararlaştırılan oran uygulandı. Yasal sınır %' . tl($s['yasal']) . ' (' . $src . ').'
        : 'Yasal sınır: ' . $src . '.';
};
$kararMsg = static function (?array $s): array {
    if (!$s || $s['karar'] === null) {
        return ['', ''];
    }
    return $s['asim']
        ? ['warning', 'Sözleşmedeki %' . App\Core\Num::format($s['karar']) . ' artış yasal sınırı (%' . tl($s['yasal']) . ') aşıyor. TBK md. 344 uyarınca sınırı aşan kısım geçersizdir; uygulanabilecek en yüksek kira ' . tl($s['yasalYeni']) . ' TL (kararlaştırılan oranla ' . tl((float) $s['kararYeni']) . ' TL olurdu).']
        : ['info', 'Sözleşmedeki %' . App\Core\Num::format($s['karar']) . ' artış yasal sınırın (%' . tl($s['yasal']) . ') altında kalıyor; kararlaştırılan oran uygulanır. Yasal sınırla en yüksek kira ' . tl($s['yasalYeni']) . ' TL olurdu.'];
};
$besMsg = static fn (?array $s): string => $s && $s['besYil']
    ? 'Sözleşme ' . $s['yil'] . ' yılını doldurmuş. Beş yılı aşan kira ilişkilerinde yeni kira yılının bedeli, dava açılırsa hâkim tarafından TÜFE değişimi, kiralananın durumu ve emsal kira bedelleri dikkate alınarak hakkaniyete göre belirlenir (TBK md. 344/3); bu tutar araçla hesaplanamaz. Yukarıdaki sonuç yalnız TÜFE sınırını gösterir.'
    : '';
$ayMsg = static fn (?array $s): string => $s && $s['ayFarki'] ? 'Kira yılı genellikle sözleşmenin başladığı ayda yenilenir; seçtiğiniz yenileme ayı başlangıç ayından farklı. Artış, kira yılının başladığı ayda açıklanmış en son orana göre yapılır.' : '';
$turMsg = static fn (string $t): string => $t === 'konut'
    ? 'Konut kiralarında artış sınırı TÜFE 12 aylık ortalamasıdır; 11.06.2022–01.07.2024 arasında uygulanan %25 sınırı sona ermiştir.'
    : 'Çatılı işyeri kiralarında da konutla aynı TÜFE sınırı uygulanır (TBK md. 339 ve 344).';
[$kTur, $kTxt] = $kararMsg($sonuc);
$acik = $in['oran'] !== '' || $in['baslangic'] !== '';
?>
<div class="tool-layout kiraa" data-kiraa data-bugun="<?= e($bugun) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="kiraartis-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="kiraartis-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kiraartis-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Mevcut aylık kira bedeli</span>
      <span class="input-suffix"><input type="text" name="kira" inputmode="decimal" autocomplete="off" value="<?= e($in['kira']) ?>" placeholder="Örn. 20.000,00"<?= $inv('kira') ?>><b>TL</b></span>
      <small>Artıştan önceki, sözleşmede geçerli aylık kira.</small></label>
    <div class="fld-row">
      <label class="fld"><span>Kira yenileme ayı</span>
        <select name="ay"<?= $inv('ay') ?>>
          <?php foreach (K::AYLAR as $i => $a): ?><option value="<?= $i + 1 ?>" <?= (int) $in['ay'] === $i + 1 ? 'selected' : '' ?>><?= e($a) ?></option><?php endforeach; ?>
        </select></label>
      <label class="fld"><span>Kira yenileme yılı</span>
        <select name="yil"<?= $inv('yil') ?>>
          <?php foreach ($in['years'] as $y): ?><option value="<?= (int) $y ?>" <?= (int) $in['yil'] === $y ? 'selected' : '' ?>><?= (int) $y ?></option><?php endforeach; ?>
        </select></label>
    </div>
    <p class="muted kiraa-ipucu"><small>Yeni kira yılının başladığı ay. O ayda açıklanmış en son oran uygulanır (ör. Kasım yenilemesinde Ekim verisi).</small></p>
    <fieldset><legend>Taşınmaz türü</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="tur" value="konut" <?= $in['tur'] === 'konut' ? 'checked' : '' ?>><span>Konut</span></label>
        <label><input type="radio" name="tur" value="isyeri" <?= $in['tur'] === 'isyeri' ? 'checked' : '' ?>><span>Çatılı işyeri</span></label>
      </div>
    </fieldset>
    <details class="adv"<?= $acik ? ' open' : '' ?>>
      <summary>Sözleşmedeki oran ve başlangıç tarihi (isteğe bağlı)</summary>
      <div class="fld-row mt-3">
        <label class="fld"><span>Kararlaştırılan artış oranı</span>
          <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 25"<?= $inv('oran') ?>><b>%</b></span>
          <small>Girilirse yasal sınırla karşılaştırılır.</small></label>
        <label class="fld"><span>Sözleşme başlangıç tarihi</span>
          <input type="date" name="baslangic" value="<?= e($in['baslangic']) ?>"<?= $inv('baslangic') ?>>
          <small>Beş yıl dolduysa bilgi notu gösterilir.</small></label>
      </div>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Yeni kirayı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Yeni aylık kira bedeli</span><b data-o="yeni"><?= $tlv($sonuc, 'yeni', ' TL') ?></b></div>
    <div class="alert alert-info" data-o-bekle <?= $bekleMsg($durum) === '' ? 'hidden' : '' ?>><?= e($bekleMsg($durum)) ?></div>
    <table class="tbl" id="kiraa-sonuc">
      <caption class="sr-only">Kira artışı hesap sonucu</caption>
      <tbody>
        <tr><td>Mevcut kira (aylık)</td><td class="r" data-o="kira"><?= $tlv($sonuc, 'kira') ?></td></tr>
        <tr><td>Uygulanan artış oranı</td><td class="r" data-o="oran"><?= $sonuc ? e($pct($sonuc['oran'])) : '—' ?></td></tr>
        <tr><td>Artış tutarı (aylık fark)</td><td class="r" data-o="artis"><?= $tlv($sonuc, 'artis') ?></td></tr>
        <tr class="total"><td>Yeni kira (aylık)</td><td class="r" data-o="yeni2"><?= $tlv($sonuc, 'yeni') ?></td></tr>
        <tr><td>Yıllık fark (12 ay)</td><td class="r" data-o="yillikFark"><?= $tlv($sonuc, 'yillikFark') ?></td></tr>
        <tr><td>Yeni yıllık kira toplamı</td><td class="r" data-o="yeniYillik"><?= $tlv($sonuc, 'yeniYillik') ?></td></tr>
      </tbody>
    </table>
    <p class="meta-line" data-o-kaynak<?= $kaynak($sonuc, $durum) === '' ? ' hidden' : '' ?>><?= e($kaynak($sonuc, $durum)) ?></p>
    <div class="alert alert-<?= $kTur ?: 'info' ?>" data-o-karar <?= $kTxt === '' ? 'hidden' : '' ?>><?= e($kTxt) ?></div>
    <div class="alert alert-warning" data-o-bes <?= $besMsg($sonuc) === '' ? 'hidden' : '' ?>><?= e($besMsg($sonuc)) ?></div>
    <div class="alert alert-info" data-o-ayfark <?= $ayMsg($sonuc) === '' ? 'hidden' : '' ?>><?= e($ayMsg($sonuc)) ?></div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kiraa-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><span data-o-tur><?= e($turMsg($in['tur'])) ?></span> Formül: yeni kira = mevcut kira × (1 + oran / 100); tutarlar kuruşa yuvarlanır. Oranlar TÜİK'in açıkladığı TÜFE 12 aylık ortalamalara göre değişimdir; özel kapsamlı göstergeler kullanılmaz.</p>
  </section>
</div>

<section class="plan-wrap kiraa-tablo">
  <h2>Aylık kira artış oranları</h2>
  <div class="table-wrap" tabindex="0" aria-label="Aylık kira artış oranları tablosu, yatay kaydırılabilir">
    <table class="tbl" id="kiraa-oranlar">
      <thead><tr><th scope="col">Kira yenileme ayı</th><th scope="col">TÜFE veri ayı</th><th scope="col" class="r">Azami artış</th><th scope="col">Bülten tarihi</th><th scope="col" class="r">Yeni kira (TL)</th></tr></thead>
      <tbody>
        <tr data-ym="<?= e($next) ?>"<?= $secili === $next ? ' class="is-sel" aria-current="true"' : '' ?>><td><?= e(K::label($next)) ?></td><td><?= e(K::label(K::addMonths($next, -1))) ?></td><td class="r"><span class="badge badge-warn">Açıklanacak</span></td><td><?= e(K::fd(K::expectedBulletin($next))) ?> (beklenen)</td><td class="r">—</td></tr>
        <?php foreach (array_reverse($table) as $r): ?>
          <tr data-ym="<?= e($r['kira']) ?>" data-oran="<?= e((string) $r['oran']) ?>"<?= $secili === $r['kira'] ? ' class="is-sel" aria-current="true"' : '' ?>><td><?= e(K::label($r['kira'])) ?></td><td><?= e(K::label($r['veri'])) ?></td><td class="r"><?= e($pct($r['oran'])) ?></td><td><?= e($r['bulten'] ? K::fd($r['bulten']) : '—') ?></td><td class="r" data-yeni><?= $yeniFor($r['oran']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="meta-line">Seçili yenileme ayı vurgulanır. "Yeni kira" sütunu girdiğiniz kiraya o ayın azami oranı uygulandığında ulaşılan tutardır. Oranlar her ay TÜİK enflasyon bülteni yayımlandıktan sonra güncellenir; sözleşmede kullanmadan önce TÜİK bülteniyle karşılaştırın.</p>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="kiraa-veri"><?= json_encode($table, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="kiraartis-js"><?= json_encode(['AY' => K::AYLAR, 'HM' => $hataMap, 'TUR' => ['konut' => $turMsg('konut'), 'isyeri' => $turMsg('isyeri')]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('kiraartis') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kiraartis.js')) ?>" defer></script>
<?php $this->end(); ?>
