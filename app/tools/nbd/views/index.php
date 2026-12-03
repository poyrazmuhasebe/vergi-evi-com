<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Nbd\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$hataAlan = [];
foreach ($hata ? Calculator::HATA_ALAN : [] as $k => $a) {
    if (str_starts_with($hata, $k)) {
        $hataAlan = $a;
        break;
    }
}
if ($hata && preg_match('/^\d+\. satırdaki/u', $hata)) {
    $hataAlan = ['akislar'];
}
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="nbd-hata"' : '';
$birim = $in['donem'] === 'ay' ? 'ay' : 'yıl';
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$pct = static fn (float $n): string => '%' . Num::tl($n, 2);
$ivoMetin = static function (array $l) use ($pct): string {
    return $l === [] ? '—' : implode(' ve ', array_map($pct, $l));
};
$sure = static fn (?float $n): string => $n === null ? 'Süre içinde geri ödenmiyor' : Num::tl($n, 2) . ' ' . $birim;
?>
<div class="tool-layout" data-nbd>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="nbd-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="nbd-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="nbd-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Başlangıç yatırımı (0. dönem)</span>
      <span class="input-suffix"><input type="text" name="yatirim" inputmode="decimal" autocomplete="off" value="<?= e($in['yatirim']) ?>" placeholder="Örn. 40.000,00" aria-required="true"<?= $inv('yatirim') ?>><b>TL</b></span>
      <small>Pozitif tutar olarak yazın; hesapta çıkış (−) sayılır.</small></label>
    <label class="fld"><span>Dönem nakit akışları (her satıra bir dönem)</span>
      <textarea name="akislar" rows="8" class="code" spellcheck="false" placeholder="8.000&#10;9.200&#10;10.000&#10;12.000&#10;14.500" aria-required="true"<?= $inv('akislar') ?>><?= e($in['akislar']) ?></textarea>
      <small>1. dönemden başlayarak dönem sonu net nakit akışı. Excel'den bir sütunu (ya da "dönem ⇥ tutar" iki sütununu) kopyalayıp yapıştırabilirsiniz; çıkışları eksi ile yazın. En fazla 600 dönem.</small></label>
    <div class="fld-row">
      <label class="fld"><span>Yıllık iskonto oranı</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 8" aria-required="true"<?= $inv('oran') ?>><b>%</b></span>
        <small>Beklenen getiri ya da sermaye maliyeti.</small></label>
      <fieldset><legend>Dönem tipi</legend>
        <div class="seg" role="radiogroup">
          <label><input type="radio" name="donem" value="yil" <?= $in['donem'] === 'yil' ? 'checked' : '' ?>><span>Yıllık</span></label>
          <label><input type="radio" name="donem" value="ay" <?= $in['donem'] === 'ay' ? 'checked' : '' ?>><span>Aylık</span></label>
        </div>
        <small>Aylıkta yıllık oran aylık bileşik eşdeğere çevrilir.</small>
      </fieldset>
    </div>
    <button class="btn btn-primary btn-block mt-4" type="submit">NBD ve İVO'yu hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Net bugünkü değer (NBD)</span><b data-o="ana"><?= $v ? e($tlx($v['nbd'])) : '—' ?></b></div>
    <div class="alert alert-warning" data-o="ivoMesaj"<?= $v && $v['ivoDurum'] !== 'tek' ? '' : ' hidden' ?>><?= $v && $v['ivoDurum'] !== 'tek' ? e(Calculator::IVO_MESAJ[$v['ivoDurum']]) : '' ?></div>
    <div class="table-wrap">
      <table class="tbl" id="nbd-ozet">
        <caption class="sr-only">NBD, İVO ve geri ödeme özeti</caption>
        <tbody>
          <tr class="total"><td>Net bugünkü değer</td><td class="r" data-o="nbd"><?= $v ? e($tlx($v['nbd'])) : '—' ?></td></tr>
          <tr><td>Gelecek akışların bugünkü değeri</td><td class="r" data-o="bdGelecek"><?= $v ? e($tlx($v['bdGelecek'])) : '—' ?></td></tr>
          <tr><td>İç verim oranı (İVO)<span data-o="ivoEtiket"><?= $in['donem'] === 'ay' ? ', aylık' : '' ?></span></td><td class="r" data-o="ivo"><?= $v ? e($ivoMetin($v['ivo'])) : '—' ?></td></tr>
          <tr data-o="ivoYillikSatir"<?= $in['donem'] === 'ay' ? '' : ' hidden' ?>><td>İVO, yıllık eşdeğer</td><td class="r" data-o="ivoYillik"><?= $v ? e($ivoMetin($v['ivoYillik'])) : '—' ?></td></tr>
          <tr><td>Kârlılık endeksi</td><td class="r" data-o="ke"><?= $v && $v['ke'] !== null ? e(Num::tl($v['ke'], 4)) : '—' ?></td></tr>
          <tr><td>Geri ödeme süresi</td><td class="r" data-o="geri"><?= $v ? e($sure($v['geri'])) : '—' ?></td></tr>
          <tr><td>İskontolu geri ödeme süresi</td><td class="r" data-o="iGeri"><?= $v ? e($sure($v['iGeri'])) : '—' ?></td></tr>
          <tr><td>Kullanılan dönem iskonto oranı</td><td class="r" data-o="oranDonem"><?= $v ? e('%' . Num::tl($v['oranDonem'], 4)) : '—' ?></td></tr>
        </tbody>
      </table>
    </div>
    <p data-o="yorum"><?= $v ? e(Calculator::YORUM[$v['yorum']]) : '' ?></p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#nbd-tablo">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="table-wrap" tabindex="0" aria-label="Dönem tablosu, yatay kaydırılabilir">
      <table class="tbl" id="nbd-tablo">
        <caption class="sr-only">Dönem dönem nakit akışı ve bugünkü değer tablosu</caption>
        <thead><tr><th scope="col">Dönem</th><th scope="col" class="r">Nakit akışı</th><th scope="col" class="r">İskonto çarpanı</th><th scope="col" class="r">Bugünkü değer</th><th scope="col" class="r">Kümülatif akış</th><th scope="col" class="r">Kümülatif bugünkü değer</th></tr></thead>
        <tbody data-o="satirlar">
          <?php foreach ($v['rows'] ?? [] as $r): ?>
          <tr><td><?= (int) $r['t'] ?></td><td class="r"><?= e(tl($r['akis'])) ?></td><td class="r"><?= e(Num::tl($r['faktor'], 6)) ?></td><td class="r"><?= e(tl($r['bd'])) ?></td><td class="r"><?= e(tl($r['kum'])) ?></td><td class="r"><?= e(tl($r['kumBd'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <p class="result-note">NBD = Σ nakit akışı ÷ (1 + r)<sup>t</sup> − başlangıç yatırımı; akışlar dönem sonunda gerçekleşir kabul edilir (Excel: NPV(r; akışlar) + 0. dönem). İVO, NBD'yi sıfırlayan orandır (Excel: IRR). Geri ödeme süreleri dönem içinde akışın eşit dağıldığı varsayımıyla kesirli gösterilir. Yasal parametre kullanılmaz.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="nbd-js"><?= json_encode(['HM' => Calculator::HATA_ALAN, 'IVO' => Calculator::IVO_MESAJ, 'YORUM' => Calculator::YORUM, 'E' => [
    'yatirim' => Calculator::YATIRIM_HATA, 'oran' => Calculator::ORAN_HATA, 'yok' => Calculator::AKIS_YOK_HATA, 'fazla' => Calculator::AKIS_FAZLA_HATA,
    'sinir' => Calculator::AKIS_SINIR_HATA, 'sifir' => Calculator::SIFIR_HATA, 'satir' => Calculator::SATIR_HATA,
], 'AZAMI_DONEM' => Calculator::AZAMI_DONEM], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/nbd.js')) ?>" defer></script>
<?php $this->end(); ?>
