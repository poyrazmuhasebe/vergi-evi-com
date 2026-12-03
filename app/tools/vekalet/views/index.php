<?php
/** @var App\Core\View $this */
use App\Tools\Vekalet\Calculator as C;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="vekalet-hata"' : '';
$s = $sonuc;
$t = $tarife;
$tur = $in['tur'];
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$tarifeAd = static fn (?array $t): string => $t ? 'AAÜT (Resmî Gazete ' . $t['rg'] . ', yürürlük ' . substr($t['yururluk'], 8, 2) . '.' . substr($t['yururluk'], 5, 2) . '.' . substr($t['yururluk'], 0, 4) . ')' : '—';
$maktu = $t !== null ? ($t['maktu'][$in['mahkeme']] ?? null) : null;
$notlar = [];
if ($s) {
    $u = (int) $s['uygulanan'];
    if ($tur === 'icra') {
        if (($in['tahliye'] ?? '') === '1') {
            $notlar[] = 'Tahliyeye ilişkin icra takibinde maktu ücret uygulanır (md. 11/5).';
        } elseif ($u === 4) {
            $notlar[] = 'Takip tutarı ' . tl($t['icra_esik']) . ' TL eşiğini aşmadığı için maktu icra ücreti uygulandı (md. 11/1).';
        } elseif ($u === 3) {
            $notlar[] = 'Maktu icra ücreti ' . ($t['icra_sinir'] === 'asil_alacak' ? 'asıl alacağı' : 'takipte kesinleşen miktarı') . ' geçemeyeceği için bu tutarla sınırlandı (md. 11/1).';
        } else {
            $notlar[] = 'Takip tutarı eşiği aştığı için nispi ücret uygulandı (md. 11/1).';
        }
        if (($in['odeme'] ?? '') === '1') {
            $notlar[] = 'Borçlu ödeme süresinde ödediği için ücretin dörtte üçü alındı (md. 11/4).';
        }
    } else {
        if ($u === 2) {
            $notlar[] = 'Nispi ücret (' . tl($s['nispi']) . ' TL) mahkemenin maktu ücretinin altında kaldığı için maktu ücret uygulandı (md. ' . ($tur === 'kira' ? '9/1' : '13/1') . ').';
        } elseif ($u === 3 && $s['esas'] > 0) {
            $notlar[] = 'Ücret, hükmedilen miktarı geçemeyeceği için bu miktarla sınırlandı (md. 13/2).';
        } elseif ($u === 4) {
            $notlar[] = $tur === 'maktu' ? 'Konusu para olmayan işte maktu ücret uygulanır.' : 'Seçilen iş tarifenin İkinci Kısım Birinci Bölümünde olduğundan konusu para olsa bile maktu ücret uygulanır.';
        }
        if (($in['erken'] ?? '') === '1') {
            $notlar[] = 'Ön inceleme tutanağı imzalanmadan sona erdiği için ücretin yarısı alındı (md. 6; idari yargıda birinci savunma süresi, md. 15/1).';
        }
        if ($s['ust_sinir'] > 0) {
            $notlar[] = 'Mahkeme ücreti tarifedeki miktarın üç katına (' . tl($s['ust_sinir']) . ' TL) kadar takdir edebilir (md. 3/1).';
        }
    }
}
$ucretEtiket = $tur === 'dava' ? 'Davacı lehine vekâlet ücreti' : ($tur === 'icra' ? 'İcra takibi vekâlet ücreti' : 'Vekâlet ücreti');
$secenek = static function (array $liste, string $sec): string {
    $h = '';
    foreach ($liste as $k => $ad) {
        $h .= '<option value="' . e($k) . '"' . ($sec === $k ? ' selected' : '') . '>' . e($ad) . '</option>';
    }
    return $h;
};
?>
<div class="tool-layout" data-vekalet>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="vekalet-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="vekalet-hata-js" data-err hidden role="alert"></div>
    <fieldset><legend>Hesap türü</legend>
      <div class="seg" role="radiogroup">
        <?php foreach (C::TURLER as $k => $ad): ?><label><input type="radio" name="tur" value="<?= e($k) ?>" <?= $tur === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span>Karar (hüküm) tarihi</span>
      <input type="date" name="tarih" value="<?= e($in['tarih'] !== '' ? $in['tarih'] : $bugun) ?>" min="2025-11-04" max="2100-12-31"<?= $inv('tarih') ?>>
      <small>Boşsa bugün. Ücret, hükmün verildiği tarihteki tarifeye göre belirlenir (md. 21).</small></label>
    <label class="fld" data-alan="mahkeme"><span>Mahkeme veya iş</span>
      <select name="mahkeme"<?= $inv('mahkeme') ?>>
        <optgroup label="Mahkemeler ve işler (İkinci Kısım İkinci Bölüm)"><?= $secenek(C::IKINCI_BOLUM, $in['mahkeme']) ?></optgroup>
        <optgroup label="Konusu para olsa bile maktu (İkinci Kısım Birinci Bölüm)"><?= $secenek(C::BIRINCI_BOLUM, $in['mahkeme']) ?></optgroup>
      </select>
      <small>İş, ticaret, aile ve kadastro mahkemeleri asliye mahkemesi sayılır.</small></label>
    <div class="fld-row" data-alan="dava">
      <label class="fld"><span>Kabul edilen tutar</span>
        <span class="input-suffix"><input type="text" name="kabul" inputmode="decimal" autocomplete="off" value="<?= e($in['kabul']) ?>" placeholder="Örn. 1.000.000,00"<?= $inv('kabul') ?>><b>TL</b></span>
        <small>Davacı vekilinin ücretine esas.</small></label>
      <label class="fld"><span>Reddedilen tutar</span>
        <span class="input-suffix"><input type="text" name="red" inputmode="decimal" autocomplete="off" value="<?= e($in['red']) ?>" placeholder="0"<?= $inv('red') ?>><b>TL</b></span>
        <small>Davalı vekilinin ücretine esas.</small></label>
    </div>
    <label class="check" data-alan="dava"><input type="checkbox" name="maddi" value="1"<?= $in['maddi'] === '1' ? ' checked' : '' ?>> Maddi tazminat davası</label>
    <label class="fld" data-alan="kira"><span>Dava türü</span>
      <select name="kira_tur"<?= $inv('kira_tur') ?>><?= $secenek(C::KIRA_TURLERI, $in['kira_tur']) ?></select></label>
    <div class="fld-row" data-alan="kira">
      <label class="fld"><span>Aylık kira / tespit edilen kira / nafaka</span>
        <span class="input-suffix"><input type="text" name="aylik" inputmode="decimal" autocomplete="off" value="<?= e($in['aylik']) ?>" placeholder="Örn. 30.000,00"<?= $inv('aylik') ?>><b>TL</b></span></label>
      <label class="fld" data-alan="tespit"><span>Eski aylık kira (kira tespiti)</span>
        <span class="input-suffix"><input type="text" name="eski_kira" inputmode="decimal" autocomplete="off" value="<?= e($in['eski_kira']) ?>" placeholder="Örn. 20.000,00"<?= $inv('eski_kira') ?>><b>TL</b></span></label>
    </div>
    <div class="fld-row" data-alan="icra">
      <label class="fld"><span>Takip tutarı</span>
        <span class="input-suffix"><input type="text" name="takip" inputmode="decimal" autocomplete="off" value="<?= e($in['takip']) ?>" placeholder="Örn. 300.000,00"<?= $inv('takip') ?>><b>TL</b></span></label>
      <label class="fld"><span>Takipte kesinleşen miktar</span>
        <span class="input-suffix"><input type="text" name="kesinlesen" inputmode="decimal" autocomplete="off" value="<?= e($in['kesinlesen']) ?>" placeholder="Boşsa takip tutarı"<?= $inv('kesinlesen') ?>><b>TL</b></span>
        <small>2026 tarifesinde asıl alacak.</small></label>
    </div>
    <label class="check" data-alan="icra"><input type="checkbox" name="odeme" value="1"<?= $in['odeme'] === '1' ? ' checked' : '' ?>> Borçlu ödeme süresi içinde ödedi</label>
    <label class="check" data-alan="icra"><input type="checkbox" name="tahliye" value="1"<?= $in['tahliye'] === '1' ? ' checked' : '' ?>> Tahliyeye ilişkin icra takibi</label>
    <label class="check" data-alan="erken"><input type="checkbox" name="erken" value="1"<?= $in['erken'] === '1' ? ' checked' : '' ?>> Ön inceleme tutanağı imzalanmadan sona erdi (sulh, feragat, kabul, konusuz kalma)</label>
    <button class="btn btn-primary btn-block" type="submit">Vekâlet ücretini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="ucret_etiket"><?= e($ucretEtiket) ?></span><b data-o="ucret"><?= $tlx($s['ucret'] ?? null) ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="vekalet-sonuc">
        <caption class="sr-only">Vekâlet ücreti dökümü</caption>
        <tbody>
          <tr><td>Uygulanan tarife</td><td class="r" data-o="tarife"><?= e($tarifeAd($t)) ?></td></tr>
          <tr><td>Ücrete esas tutar</td><td class="r" data-o="esas"><?= $tlx($s['esas'] ?? null) ?></td></tr>
          <tr><td>Nispi ücret (Üçüncü Kısım)</td><td class="r" data-o="nispi"><?= $tlx($s['nispi'] ?? null) ?></td></tr>
          <tr data-g="maktu"<?= $tur === 'icra' ? ' hidden' : '' ?>><td>Mahkemenin / işin maktu ücreti</td><td class="r" data-o="maktu"><?= $tlx($s ? $maktu : null) ?></td></tr>
          <tr class="total"><td data-o="ucret_etiket2"><?= e($ucretEtiket) ?></td><td class="r" data-o="ucret2"><?= $tlx($s['ucret'] ?? null) ?></td></tr>
          <tr data-g="davali"<?= $tur === 'dava' ? '' : ' hidden' ?>><td>Davalı lehine vekâlet ücreti</td><td class="r" data-o="davali_ucret"><?= $tlx($s['davali_ucret'] ?? null) ?></td></tr>
          <tr data-g="ust"<?= $tur === 'icra' ? ' hidden' : '' ?>><td>Mahkemenin takdir edebileceği üst sınır (3 kat)</td><td class="r" data-o="ust_sinir"><?= $tlx($s['ust_sinir'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#vekalet-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="not"><?= e(implode(' ', $notlar)) ?></p>
    <div data-dilim<?= $s && $s['dilimler'] && $s['esas'] > 0 ? '' : ' hidden' ?>>
      <h3>Nispi ücret dilim dökümü</h3>
      <div class="table-wrap">
        <table class="tbl">
          <thead><tr><th scope="col">Dilim</th><th scope="col" class="r">Oran</th><th scope="col" class="r">Dilime düşen</th><th scope="col" class="r">Ücret</th></tr></thead>
          <tbody data-o-dilim><?php foreach ($s['dilimler'] ?? [] as $d): ?>
            <tr><td><?= e(tl($d['alt']) . ' – ' . ($d['ust'] === null ? 've üzeri' : tl($d['ust']))) ?></td><td class="r">%<?= e(App\Core\Num::format($d['oran'])) ?></td><td class="r"><?= e(tl($d['tutar'])) ?></td><td class="r"><?= e(tl($d['ucret'])) ?></td></tr>
          <?php endforeach; ?></tbody>
        </table>
      </div>
    </div>
    <form method="post" action="<?= e(path('/araclar/serbest-meslek-makbuzu-hesaplama')) ?>" data-smm<?= $s && $s['ucret'] > 0 ? '' : ' hidden' ?>>
      <input type="hidden" name="yon" value="brut">
      <input type="hidden" name="tutar" value="<?= e($s ? number_format($s['ucret'], 2, ',', '') : '') ?>">
      <button class="btn btn-ghost btn-sm" type="submit">Bu ücretin serbest meslek makbuzunu hesapla (stopaj, KDV)</button>
    </form>
    <p class="result-note">Tarifedeki tutarlar asgari ücrettir; taraflar daha yüksek ücret kararlaştırabilir. Tarife KDV'nin dahil olup olmadığını belirtmez, uygulamada KDV hariç kabul edilir. Sonuç bilgilendirme amaçlıdır; somut dosya için dosyayı takip eden avukata danışın.</p>
  </section>
</div>

<section class="plan-wrap">
  <h2>Nispi ücret dilimleri (Üçüncü Kısım)</h2>
  <div class="table-wrap" tabindex="0" aria-label="AAÜT nispi ücret dilimleri">
    <table class="tbl">
      <thead><tr><th scope="col">Dilim</th><?php foreach ($tarifeler as $tt): ?><th scope="col" class="r">RG <?= e($tt['rg']) ?></th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php $son = end($tarifeler); foreach ($son['nispi'] as $i => $_): ?>
        <tr><td><?= $i === 0 ? 'İlk dilim' : ($i === count($son['nispi']) - 1 ? 'Kalan tutar' : ($i + 1) . '. dilim') ?></td>
          <?php foreach ($tarifeler as $tt): $d = $tt['nispi'][$i] ?? null; ?><td class="r"><?= $d === null ? '—' : e(($d[0] === null ? 'üzeri' : tl($d[0], 0) . ' TL') . ' × %' . App\Core\Num::format($d[1])) ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        <?php foreach (['asliye', 'sulh_hukuk', 'tuketici', 'icra_dairesi', 'tahliye_takibi', 'icra_mahkemesi_dava', 'idare_vergi_durusmasiz', 'agir_ceza'] as $k): ?>
        <tr><td>Maktu: <?= e(C::IKINCI_BOLUM[$k]) ?></td><?php foreach ($tarifeler as $tt): ?><td class="r"><?= e(tl($tt['maktu'][$k], 0)) ?> TL</td><?php endforeach; ?></tr>
        <?php endforeach; ?>
        <tr><td>İcrada maktu ücret eşiği</td><?php foreach ($tarifeler as $tt): ?><td class="r"><?= e(tl($tt['icra_esik'], 0)) ?> TL</td><?php endforeach; ?></tr>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams([C::ANAHTAR, C::ANAHTAR_KAT]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="vekalet-js"><?= json_encode(['T' => $tarifeler, 'K' => $kat, 'BUGUN' => $bugun, 'TURLER' => array_keys(C::TURLER), 'KIRA' => array_keys(C::KIRA_TURLERI),
    'BIRINCI' => array_keys(C::BIRINCI_BOLUM), 'E' => ['tarih' => C::TARIH_HATA, 'eski' => C::EN_ESKI_HATA]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('vekalet') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/vekalet-motor.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/vekalet.js')) ?>" defer></script>
<?php $this->end(); ?>
