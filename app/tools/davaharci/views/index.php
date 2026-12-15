<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Davaharci\Calculator as C;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="davaharci-hata"' : '';
$s = $sonuc;
$a = $in['asama'];
$tlx = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
// Sonuç satırları: [çıktı, etiket, aşamalar, toplam satırı mı]
$satirlar = [
    ['basvurma', 'Başvurma harcı', ['acilis'], false],
    ['nispi_harc', 'Karar ve ilam harcının tamamı (bilgi)', ['acilis', 'karar'], false],
    ['pesin', 'Peşin karar ve ilam harcı', ['acilis'], false],
    ['vekalet_suret', 'Vekâletname suret harcı', ['acilis'], false],
    ['acilis_harc', 'Harçlar toplamı', ['acilis'], false],
    ['vekalet_pulu_toplam', 'Baro vekâlet pulu (harç değil)', ['acilis'], false],
    ['gider_avansi', 'Gider avansı (HMK md. 120)', ['acilis'], false],
    ['acilis_toplam', 'Açılışta yatırılan toplam', ['acilis'], true],
    ['islah_harci', 'Islah / tamamlama harcı', ['islah'], true],
    ['karar_harci', 'Karar ve ilam harcı', ['karar'], false],
    ['odenen_pesin', 'Mahsup edilen peşin harç', ['karar'], false],
    ['bakiye', 'Ödenecek bakiye karar harcı', ['karar'], true],
    ['yol_basvuru', 'Kanun yolu başvurma harcı', ['kanun_yolu'], false],
    ['yol_karar', 'Maktu karar harcı (başvuruda)', ['kanun_yolu'], false],
    ['yol_toplam', 'Başvuruda ödenen toplam', ['kanun_yolu'], true],
];
$ana = ['acilis' => ['acilis_toplam', 'Açılışta yatırılacak toplam'], 'islah' => ['islah_harci', 'Yatırılacak ıslah harcı'],
    'karar' => ['bakiye', 'Ödenecek bakiye karar harcı'], 'kanun_yolu' => ['yol_toplam', 'Kanun yolu başvurusunda ödenen']];
[$anaK, $anaE] = $ana[$a] ?? $ana['acilis'];
$iade = $s && $a === 'karar' && $s['bakiye'] < 0;
if ($iade) {
    $anaE = 'İade edilebilir peşin harç fazlası';
}
$notlar = [];
if ($s) {
    if ($s['nispi_alt_uygulandi'] === 1.0) {
        $notlar[] = 'Nispi harç alt sınırı (' . tl($p['nispi_alt']) . ' TL) uygulandı; peşin harç bu tutarın payı olarak hesaplandı. Bazı mahkemeler peşin harcı da alt sınırdan istiyor; veznede teyit edin.';
    }
    if ($a === 'acilis' && $s['vekalet_pulu_toplam'] > 0) {
        $notlar[] = 'Baro vekâlet pulu (' . tl($s['vekalet_pulu_toplam']) . ' TL) harç değildir; harçlar toplamına girmez, açılışta yatırılan toplama eklendi.';
    }
    if ($a === 'acilis') {
        $notlar[] = 'Gider avansı ilk tebligat giderlerini karşılar; bilirkişi, tanık ve keşif için delil avansı ayrıca istenir.';
    }
    if ($a === 'islah') {
        $notlar[] = 'Islah harcı, artırılan kısmın nispi harcının peşin payıdır; kalan kısım karar harcıyla birlikte alınır.';
    }
    if ($a === 'karar') {
        if ($iade) {
            $notlar[] = 'Karar harcından fazla ödenen peşin harç, istek üzerine iade edilir (HK md. 31).';
        } elseif (in_array($in['sonuc'], ['feragat_ilk', 'feragat_sonra'], true)) {
            $notlar[] = 'Bakiyeyi kimin ödeyeceği karara bağlıdır: feragatte davacı, kabulde davalı, sulhte anlaşmaya göre.';
        } elseif (in_array($in['sonuc'], ['tam', 'kismen'], true)) {
            $notlar[] = 'Bakiye karar harcı davalıya yükletilir ve kararın tebliğinden itibaren bir ay içinde ödenir (HK md. 28/a).';
        }
        if ($in['sonuc'] === 'kismen') {
            $notlar[] = 'Uygulamada reddedilen kısım için davacıdan ayrıca nispi harç alınmaz.';
        }
    }
    if ($a === 'kanun_yolu') {
        $notlar[] = 'Başvuruda alınan maktu karar harcı uygulamaya göre eklendi. Esastan ret hâlinde nispi harç ayrıca istenebilir; tebligat giderleri ayrıca yatırılır.';
    }
}
$deger = static fn (string $k): string => $s === null ? '—' : ($k === 'bakiye' ? $tlx(abs($s['bakiye'])) : $tlx($s[$k]));
?>
<div class="tool-layout" data-davaharci>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="davaharci-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="davaharci-hata-js" data-err hidden role="alert"></div>
    <fieldset><legend>Hesap aşaması</legend>
      <div class="seg" role="radiogroup">
        <?php foreach (C::ASAMALAR as $k => $ad): ?><label><input type="radio" name="asama" value="<?= e($k) ?>" <?= $a === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld"><span>Dava türü</span>
      <select name="tur"<?= $inv('tur') ?>>
        <?php foreach (C::TURLER as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['tur'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select></label>
    <label class="fld" data-alan="mahkeme"><span>Mahkeme (başvurma harcı)</span>
      <select name="mahkeme"<?= $inv('mahkeme') ?>>
        <?php foreach (C::MAHKEMELER as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['mahkeme'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select></label>
    <label class="fld" data-alan="deger"><span>Dava değeri</span>
      <span class="input-suffix"><input type="text" name="deger" inputmode="decimal" autocomplete="off" value="<?= e($in['deger']) ?>" placeholder="Örn. 100.000,00"<?= $inv('deger') ?>><b>TL</b></span>
      <small>Tahliye davasında bir yıllık kira, kısmi davada talep edilen kısım.</small></label>
    <label class="fld" data-alan="yeni_deger"><span>Islah / artırım sonrası değer</span>
      <span class="input-suffix"><input type="text" name="yeni_deger" inputmode="decimal" autocomplete="off" value="<?= e($in['yeni_deger']) ?>" placeholder="Örn. 250.000,00"<?= $inv('yeni_deger') ?>><b>TL</b></span></label>
    <label class="fld" data-alan="sonuc"><span>Karar sonucu</span>
      <select name="sonuc"<?= $inv('sonuc') ?>>
        <?php foreach (C::SONUCLAR as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['sonuc'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select></label>
    <div class="fld-row">
      <label class="fld" data-alan="kabul"><span>Kabul edilen tutar (kısmen kabul)</span>
        <span class="input-suffix"><input type="text" name="kabul" inputmode="decimal" autocomplete="off" value="<?= e($in['kabul']) ?>" placeholder="Örn. 60.000,00"<?= $inv('kabul') ?>><b>TL</b></span></label>
      <label class="fld" data-alan="odenen"><span>Ödenen peşin ve ıslah harcı</span>
        <span class="input-suffix"><input type="text" name="odenen" inputmode="decimal" autocomplete="off" value="<?= e($in['odenen']) ?>" placeholder="Boşsa hesaplanır"<?= $inv('odenen') ?>><b>TL</b></span>
        <small>Boş bırakılırsa dava değerinin peşin harcı mahsup edilir.</small></label>
    </div>
    <fieldset data-alan="yol"><legend>Kanun yolu</legend>
      <div class="seg" role="radiogroup">
        <?php foreach (C::YOLLAR as $k => $ad): ?><label><input type="radio" name="yol" value="<?= e($k) ?>" <?= $in['yol'] === $k ? 'checked' : '' ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <div class="fld-row" data-alan="acilis">
      <label class="fld"><span>Taraf sayısı</span>
        <input type="text" name="taraf" inputmode="numeric" autocomplete="off" value="<?= e($in['taraf']) ?>" placeholder="2"<?= $inv('taraf') ?>></label>
      <label class="fld"><span>Vekâletname sayısı</span>
        <input type="text" name="vekalet" inputmode="numeric" autocomplete="off" value="<?= e($in['vekalet']) ?>" placeholder="0"<?= $inv('vekalet') ?>>
        <small>Avukatsız davada 0.</small></label>
      <label class="fld"><span>Tebligat ücreti</span>
        <span class="input-suffix"><input type="text" name="tebligat" inputmode="decimal" autocomplete="off" value="<?= e($in['tebligat']) ?>" placeholder="<?= e(tl($p['tebligat'])) ?>"<?= $inv('tebligat') ?>><b>TL</b></span>
        <small>PTT tarifesine göre değişir; güncel tutarı girin.</small></label>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Harcı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="ana_etiket"><?= e($anaE) ?></span><b data-o="ana"><?= $s ? e($deger($anaK)) : '—' ?></b></div>
    <div class="table-wrap">
      <table class="tbl" id="davaharci-sonuc">
        <caption class="sr-only">Dava harcı dökümü</caption>
        <tbody>
          <?php foreach ($satirlar as [$k, $etiket, $asamalar, $toplam]): ?>
          <tr data-a="<?= e(implode(' ', $asamalar)) ?>"<?= $toplam ? ' class="total"' : '' ?><?= in_array($a, $asamalar, true) ? '' : ' hidden' ?>>
            <td<?= $k === 'bakiye' ? ' data-o="bakiye_etiket"' : '' ?>><?= e($k === 'bakiye' && $iade ? 'İade edilebilir tutar' : $etiket) ?></td>
            <td class="r" data-o="<?= e($k) ?>"><?= e($deger($k)) ?></td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#davaharci-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o="not"><?= e(implode(' ', $notlar)) ?></p>
    <p class="result-note"><?= e((string) \App\Core\BaslikYili::aracYili($tool['slug'])) ?> tarifesi: nispi harç binde <?= e(Num::format($p['nispi_binde'])) ?> (en az <?= e(tl($p['nispi_alt'])) ?>&nbsp;TL), peşin pay 1/<?= e(Num::format($p['pesin_bolen'])) ?>. Sonuç bilgilendirme amaçlıdır; kesin tutarı mahkeme veznesi ve UYAP belirler. Harç muafiyeti ve adli yardım hesaplanmaz.</p>
  </section>
</div>

<section class="plan-wrap">
  <h2><?= e((string) \App\Core\BaslikYili::aracYili($tool['slug'])) ?> yargı harçları (hukuk davaları)</h2>
  <div class="table-wrap" tabindex="0" aria-label="Yargı harçları tablosu">
    <table class="tbl">
      <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Tutar</th></tr></thead>
      <tbody>
        <tr><td>Başvurma harcı — sulh hukuk</td><td class="r"><?= e(tl($p['basvurma_sulh'])) ?>&nbsp;TL</td></tr>
        <tr><td>Başvurma harcı — asliye mahkemeleri (asliye hukuk, ticaret, iş, aile, tüketici)</td><td class="r"><?= e(tl($p['basvurma_asliye'])) ?>&nbsp;TL</td></tr>
        <tr><td>Başvurma harcı — bölge adliye, Yargıtay, Danıştay</td><td class="r"><?= e(tl($p['basvurma_ust'])) ?>&nbsp;TL</td></tr>
        <tr><td>Başvurma harcı — Anayasa Mahkemesi</td><td class="r"><?= e(tl($p['basvurma_aym'])) ?>&nbsp;TL</td></tr>
        <tr><td>Nispi karar ve ilam harcı</td><td class="r">binde <?= e(Num::format($p['nispi_binde'])) ?>, en az <?= e(tl($p['nispi_alt'])) ?>&nbsp;TL</td></tr>
        <tr><td>Peşin harç</td><td class="r">nispi harcın <?= e(ekli('1/' . Num::format($p['pesin_bolen']), 'si')) ?> (ölüm ve cismani zararda 1/<?= e(Num::format($p['pesin_bolen_olum'])) ?>)</td></tr>
        <tr><td>Maktu karar ve ilam harcı</td><td class="r"><?= e(tl($p['maktu_karar'])) ?>&nbsp;TL</td></tr>
        <tr><td>İstinaf başvurma harcı</td><td class="r"><?= e(tl($p['istinaf_basvuru'])) ?>&nbsp;TL</td></tr>
        <tr><td>Temyiz başvurma harcı</td><td class="r"><?= e(tl($p['temyiz_basvuru'])) ?>&nbsp;TL</td></tr>
        <tr><td>Vekâletname suret harcı (vekâletname başına)</td><td class="r"><?= e(tl($p['vekalet_suret'])) ?>&nbsp;TL</td></tr>
        <tr><td>HMK gider avansı</td><td class="r"><?= e(Num::format($p['avans_tebligat_kat'])) ?> × taraf × tebligat + <?= e(tl($p['avans_sabit'])) ?>&nbsp;TL</td></tr>
      </tbody>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams([C::ANAHTAR]), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="davaharci-js"><?= json_encode(['P' => $p, 'ASAMALAR' => array_keys(C::ASAMALAR), 'MAHKEMELER' => array_keys(C::MAHKEMELER), 'TURLER' => array_keys(C::TURLER),
    'SONUCLAR' => array_keys(C::SONUCLAR), 'YOLLAR' => array_keys(C::YOLLAR), 'ANA' => $ana, 'ALANLAR' => C::ALANLAR], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('davaharci') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/davaharci.js')) ?>" defer></script>
<?php $this->end(); ?>
