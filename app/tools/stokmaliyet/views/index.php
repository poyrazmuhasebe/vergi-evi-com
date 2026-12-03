<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Stokmaliyet\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc['secili'] ?? null;
$satirlar = $in['satirlar'];
while (count($satirlar) < 6) {
    $satirlar[] = ['tarih' => '', 'tur' => 'giris', 'miktar' => '', 'birim' => ''];
}
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$mik = static fn (float $n): string => Num::format($n, 6);
// Sunucu hatasında ilgili alan işaretlenir (JS'teki alan eşlemesiyle aynı).
$hataAlan = null;
if ($hata && preg_match('/^(\d+)\. satır: (\S+)/u', $hata, $hm)) {
    $alan = ['miktarı' => 'miktar', 'çıkış' => 'miktar', 'giriş' => 'birim', 'tarih' => 'tarih', 'işlem' => 'tur'][$hm[2]] ?? 'miktar';
    $hataAlan = $alan . ':' . ((int) $hm[1] - 1);
}
$inv = static fn (string $n): string => $hataAlan === $n ? ' aria-invalid="true" aria-describedby="stokmaliyet-hata"' : '';
?>
<div class="tool-layout" data-stokmaliyet data-azami="<?= Calculator::AZAMI ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="stokmaliyet-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="sm-yontem-lbl">Maliyet yöntemi</legend>
      <div class="seg" role="radiogroup" aria-labelledby="sm-yontem-lbl">
        <?php foreach (['hao' => 'Hareketli ort.', 'dsao' => 'Dönem sonu ort.', 'fifo' => 'FIFO'] as $k => $ad): ?>
          <label><input type="radio" name="yontem" value="<?= e($k) ?>"<?= $in['yontem'] === $k ? ' checked' : '' ?>><span><?= e($ad) ?></span></label>
        <?php endforeach; ?>
      </div>
      <small>Üç yöntemin sonucu ayrıca karşılaştırma tablosunda gösterilir. LIFO vergi mevzuatında kullanılamaz.</small>
    </fieldset>
    <fieldset>
      <legend>Stok hareketleri</legend>
      <div class="table-wrap">
        <table class="tbl tbl-giris sm-giris">
          <thead><tr><th scope="col">Tarih</th><th scope="col">İşlem</th><th scope="col">Miktar</th><th scope="col">Birim maliyet (TL)</th><th scope="col" aria-label="Sil"></th></tr></thead>
          <tbody data-body>
            <?php foreach ($satirlar as $i => $x): $n = $i + 1; ?>
              <tr data-satir>
                <td data-label="Tarih"><input type="date" name="tarih[]" min="1900-01-01" max="2200-12-31" value="<?= e($x['tarih']) ?>" aria-label="<?= $n ?>. hareket tarihi"<?= $inv('tarih:' . $i) ?>></td>
                <td data-label="İşlem"><select name="tur[]" aria-label="<?= $n ?>. hareket işlem türü"<?= $inv('tur:' . $i) ?>>
                  <option value="giris"<?= $x['tur'] === 'giris' ? ' selected' : '' ?>>Giriş</option>
                  <option value="cikis"<?= $x['tur'] === 'cikis' ? ' selected' : '' ?>>Çıkış</option>
                </select></td>
                <td data-label="Miktar"><input type="text" name="miktar[]" inputmode="decimal" autocomplete="off" value="<?= e($x['miktar']) ?>" placeholder="100" aria-label="<?= $n ?>. hareket miktarı"<?= $inv('miktar:' . $i) ?>></td>
                <td data-label="Birim maliyet (TL)"><input type="text" name="birim[]" inputmode="decimal" autocomplete="off" value="<?= e($x['birim']) ?>" placeholder="<?= $x['tur'] === 'cikis' ? 'Hesaplanır' : '12,50' ?>" aria-label="<?= $n ?>. hareket birim maliyeti"<?= $x['tur'] === 'cikis' ? ' readonly' : '' ?><?= $inv('birim:' . $i) ?>></td>
                <td><button class="btn btn-ghost btn-sm" type="button" data-sil hidden aria-label="<?= $n ?>. hareketi sil"><?= icon('trash') ?></button></td>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <button class="btn btn-ghost btn-sm mt-2" type="button" data-ekle hidden><?= icon('plus') ?> Hareket ekle</button>
      <small class="muted g4-ipucu">Hareketleri tarih sırasıyla girin; dönem başı stoku ilk satıra giriş olarak yazın. Çıkışta birim maliyet girilmez, yönteme göre hesaplanır. Miktarı ve birim maliyeti boş satırlar dikkate alınmaz; tarih isteğe bağlıdır.</small>
    </fieldset>
    <button class="btn btn-primary btn-block mt-4" type="submit">Stok maliyetini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Satılan malın maliyeti (SMM)</span><b data-o="smm"><?= $tlx($s['smm'] ?? null) ?></b></div>
    <table class="tbl" id="sm-ozet">
      <caption class="sr-only">Stok maliyeti özeti</caption>
      <tbody>
        <tr><td>Yöntem</td><td class="r" data-o="yontem"><?= $s ? e(Calculator::YONTEMLER[$sonuc['yontem']]) : '—' ?></td></tr>
        <tr><td>Toplam giriş</td><td class="r" data-o="giris"><?= $s ? e($mik($s['girisMiktar'])) . ' birim / ' . tl($s['girisTutar']) . ' TL' : '—' ?></td></tr>
        <tr><td>Toplam çıkış miktarı</td><td class="r" data-o="cikis"><?= $s ? e($mik($s['cikisMiktar'])) . ' birim' : '—' ?></td></tr>
        <tr><td>Dönem sonu stok miktarı</td><td class="r" data-o="kalanMiktar"><?= $s ? e($mik($s['kalanMiktar'])) . ' birim' : '—' ?></td></tr>
        <tr><td>Dönem sonu birim maliyet</td><td class="r" data-o="kalanBirim"><?= $s && $s['kalanBirim'] !== null ? e(Calculator::birimTxt($s['kalanBirim'])) . ' TL' : '—' ?></td></tr>
        <tr class="total"><td>Dönem sonu stok değeri</td><td class="r" data-o="kalanTutar"><?= $tlx($s['kalanTutar'] ?? null) ?></td></tr>
      </tbody>
    </table>
    <h3 class="sm-alt-baslik">Yöntem karşılaştırması</h3>
    <div class="table-wrap">
      <table class="tbl" id="sm-karsilastirma">
        <caption class="sr-only">Üç yöntemin karşılaştırması</caption>
        <thead><tr><th scope="col">Yöntem</th><th scope="col" class="r">SMM</th><th scope="col" class="r">Dönem sonu stok</th><th scope="col" class="r">SMM + stok</th></tr></thead>
        <tbody data-karsilastirma>
          <?php foreach ($sonuc['hepsi'] ?? [] as $k => $y): ?>
            <tr<?= $k === $sonuc['yontem'] ? ' class="sm-secili"' : '' ?>><td><?= e(Calculator::YONTEMLER[$k]) ?></td><td class="r"><?= tl($y['smm']) ?></td><td class="r"><?= tl($y['kalanTutar']) ?></td><td class="r"><?= tl(Num::round2($y['smm'] + $y['kalanTutar'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#sm-detay">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Kuruş kuralı: giriş tutarı ve her çıkış maliyeti kuruşa yuvarlanır (yarım kuruş yukarı); stok sıfırlanan çıkış ya da biten FIFO katmanı kuruş artığını alır. Ortalama birim maliyet yuvarlanmadan kullanılır. Bu nedenle her yöntemde SMM + dönem sonu stok = toplam giriş.</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $s ? '' : ' hidden' ?>>
  <h2>Hareket tablosu <span data-o="baslik"><?= $s ? '(' . e(Calculator::YONTEMLER[$sonuc['yontem']]) . ')' : '' ?></span></h2>
  <div class="table-wrap" tabindex="0" aria-label="Hareket tablosu, yatay kaydırılabilir">
    <table class="tbl" id="sm-detay">
      <thead><tr><th scope="col">#</th><th scope="col">Tarih</th><th scope="col">İşlem</th><th scope="col" class="r">Miktar</th><th scope="col" class="r">Birim maliyet</th><th scope="col" class="r">Tutar</th><th scope="col" class="r">Kalan miktar</th><th scope="col" class="r">Kalan tutar</th><th scope="col">Açıklama</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($s['rows'] ?? [] as $r): ?>
          <tr><td><?= (int) $r['no'] ?></td><td><?= e(Calculator::dmy($r['tarih']) ?? '—') ?></td><td><?= $r['tur'] === 'giris' ? 'Giriş' : 'Çıkış' ?></td><td class="r"><?= e($mik($r['miktar'])) ?></td><td class="r"><?= e(Calculator::birimTxt($r['bm'])) ?></td><td class="r"><?= tl($r['tutar']) ?></td><td class="r"><?= e($mik($r['kalanMiktar'])) ?></td><td class="r"><?= $r['kalanTutar'] === null ? '—' : tl($r['kalanTutar']) ?></td><td><?= e($r['aciklama']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="result-note" data-o="katman"<?= $s && $s['katman'] ? '' : ' hidden' ?>><?php if ($s && $s['katman']): ?>Kalan FIFO katmanları: <?= e(implode(' + ', array_map(static fn ($k) => $mik($k['miktar']) . ' × ' . Calculator::birimTxt($k['birim']), $s['katman']))) ?><?php endif; ?></p>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="stokmaliyet-js"><?= json_encode(['YONTEMLER' => Calculator::YONTEMLER], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/stokmaliyet.js')) ?>" defer></script>
<?php $this->end(); ?>
