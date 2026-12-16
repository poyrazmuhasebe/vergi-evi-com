<?php
/** @var App\Core\View $this */
use App\Tools\Smmmucret\Calculator as Sm;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$iller = Sm::iller();
$tlx = static fn (float $n): string => tl($n) . ' TL';
$gruplu = [];
foreach (Sm::SATIRLAR as $k => [$l, $g]) {
    $gruplu[$g][$k] = $l;
}
$hataAlan = match (true) {
    !$hata => null,
    str_starts_with($hata, 'İşletmenin') => 'il',
    str_starts_with($hata, 'Mükellef'), str_starts_with($hata, 'Tarife') => 'satir',
    str_starts_with($hata, 'İşçi') => 'isci',
    str_starts_with($hata, 'Şube') => 'sube',
    str_starts_with($hata, 'Nüfus') => 'nufus',
    str_starts_with($hata, 'Üye') => 'uye',
    str_starts_with($hata, 'Basit usulde'), str_starts_with($hata, 'Şehir içi') => 'satir',
    default => null,
};
$inv = static fn (string $n): string => $n === $hataAlan ? ' aria-invalid="true" aria-describedby="smmmucret-hata"' : '';
$veri = [
    'iller' => $iller,
    'satirlar' => Sm::SATIRLAR,
    'ilaveler' => Sm::ilaveler(),
    'indirimler' => Sm::INDIRIMLER,
    'nufus' => array_keys(Sm::NUFUS),
    'subeOrani' => Sm::oranlar()['subeOrani'],
    'subeTavan' => Sm::oranlar()['subeTavan'],
    'azamiSube' => Sm::AZAMI_SUBE,
    'basitteYok' => Sm::BASITTE_YOK,
    'koopTabanUye' => Sm::oranlar()['koopTabanUye'],
    'koopOran' => Sm::oranlar()['koopOran'],
    'azamiUye' => Sm::AZAMI_UYE,
];
$kip = $kip ?? 'defter';
$kipGizle = static fn (string $k): string => $kip === $k ? '' : ' hidden';
$iv = Sm::islemVeri();
$ip = Sm::islemParams();
$islemGruplu = [];
foreach ($iv['kalemler'] as $k => [$l, $g, $b]) {
    $islemGruplu[$g][$k] = [$l, $b];
}
$islemSatir = [];
foreach ($ip['smmm_islem_tarifesi'] as $r) {
    $islemSatir[$r[0]] = $r;
}
$birimMetni = static function (string $k, string $b) use ($islemSatir): string {
    $r = $islemSatir[$k] ?? null;
    if ($r === null) {
        return '';
    }
    return match ($b) {
        '%' => '%' . App\Core\Num::format((float) $r[2], 3) . ((float) $r[6] > 0 ? ', en az ' . tl((float) $r[6]) . ' TL' : ''),
        'dilim' => 'dilimli' . ((float) $r[6] > 0 ? ', en az ' . tl((float) $r[6]) . ' TL' : ''),
        default => ((float) $r[2] === (float) $r[5] ? tl((float) $r[2]) : tl((float) $r[2]) . '–' . tl((float) $r[5])) . ' ' . $b . ((float) $r[6] > 0 ? ', en az ' . tl((float) $r[6]) . ' TL' : ''),
    };
};
$iin = $iin ?? ['kalem' => 'III-1-D', 'miktar' => '1', 'matrah' => '', 'matrah2' => '', 'isci100' => false, 'ayni' => false, 'iind' => []];
$isonuc = $isonuc ?? null;
$ihata = $ihata ?? null;
$veri['islem'] = ['kalemler' => $iv['kalemler'], 'tarife' => json_decode($iv['tarife'], true), 'dilimler' => array_map(static fn ($x) => json_decode($x, true), $iv['dilimler']),
    'danismanlik' => json_decode($iv['danismanlik'], true), 'skaler' => Sm::ISLEM_SKALER, 'indirimler' => Sm::ISLEM_INDIRIMLER, 'dilimAnahtar' => Sm::ISLEM_DILIM];
$json = static fn ($v): string => json_encode($v, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE);
?>
<script type="application/json" id="calc-params"><?= $json(App\Core\Tax::clientParams(['smmmucret_tarife', ...Sm::islemParametreAnahtarlari()])) ?></script>
<script type="application/json" id="smmmucret-data"><?= $json($veri) ?></script>
<div class="tool-layout" data-smmmucret>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="smmmucret-hata"' : '' ?>>
    <?php if ($kip === 'islem' ? $ihata : $hata): ?><div class="alert alert-error" id="smmmucret-hata" role="alert" data-ssr-err><?= e($kip === 'islem' ? $ihata : $hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="smmmucret-hata-js" data-err hidden role="alert"></div>
    <?= donem_field() ?>
    <fieldset>
      <legend id="sm-kip-lbl">Hesap</legend>
      <div class="seg" role="radiogroup" aria-labelledby="sm-kip-lbl">
        <label><input type="radio" name="kip" value="defter"<?= $kip === 'defter' ? ' checked' : '' ?>><span>Defter tutma ücreti</span></label>
        <label><input type="radio" name="kip" value="islem"<?= $kip === 'islem' ? ' checked' : '' ?>><span>Beyanname ve işlem ücretleri</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>İşletmenin bulunduğu il</span>
      <select name="il"<?= $inv('il') ?>>
        <?php foreach ($iller as $il => $g): ?><option value="<?= e($il) ?>" <?= $in['il'] === $il ? 'selected' : '' ?>><?= e($il) ?> (<?= $g ?>. grup)</option><?php endforeach; ?>
      </select>
      <small>Müşteri ile meslek mensubu farklı il gruplarındaysa işletmenin bulunduğu il esas alınır.</small>
    </label>
    <label class="fld"><span>Mükellef türü ve defter</span>
      <select name="satir"<?= $inv('satir') ?>>
        <?php foreach ($gruplu as $g => $rows): ?><optgroup label="<?= e($g) ?>">
          <?php foreach ($rows as $k => $l): ?><option value="<?= e($k) ?>" <?= $in['satir'] === $k ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </optgroup><?php endforeach; ?>
      </select>
      <small data-kipalan="islem"<?= $kipGizle('islem') ?>>İşletme defteri ve serbest meslek kazanç defteri mükelleflerinde yıllık gelir vergisi beyannamesi ücreti %<?= e(App\Core\Num::format($ip['smmm_beyanname_indirim_orani'])) ?> indirimlidir (Not 4.1).</small>
    </label>
    <div data-kipalan="defter"<?= $kipGizle('defter') ?>>
    <div class="fld-row">
      <label class="fld" data-f="isci"><span>Çalışan işçi sayısı</span>
        <select name="isci"<?= $inv('isci') ?>>
          <?php foreach (Sm::ISCI as $i => $l): ?><option value="<?= $i ?>" <?= (string) $in['isci'] === (string) $i ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
        <small data-js-hide>Basit usulde kullanılmaz.</small></label>
      <label class="fld"><span>Merkez dışı şube sayısı</span>
        <input type="text" name="sube" inputmode="numeric" autocomplete="off" value="<?= e($in['sube']) ?>" placeholder="0"<?= $inv('sube') ?>></label>
    </div>
    <label class="fld" data-f="uye"><span>Kooperatif üye sayısı</span>
      <input type="text" name="uye" inputmode="numeric" autocomplete="off" value="<?= e($in['uye']) ?>" placeholder="Örn. 120"<?= $inv('uye') ?>>
      <small>Not 3.4: tarife <?= e(App\Core\Num::format(Sm::oranlar()['koopTabanUye'])) ?> üyeye kadar geçerlidir; aşan her <?= e(App\Core\Num::format(Sm::oranlar()['koopTabanUye'])) ?> üye (kesir tama) için %<?= e(App\Core\Num::format(Sm::oranlar()['koopOran'])) ?> eklenir. Yalnızca kooperatif satırlarında kullanılır.</small></label>
    <details class="adv"<?= ($in['ilave'] || $in['indirim'] || $in['nufus'] !== '0') ? ' open' : '' ?>>
      <summary>İlaveler ve indirimler</summary>
      <fieldset class="mt-3">
        <legend>İlaveler (tarife ücretine eklenir)</legend>
        <?php foreach (Sm::ilaveler() as $k => [$o, $l]): ?>
          <label class="check"><input type="checkbox" name="ilave[]" value="<?= e($k) ?>" <?= in_array($k, $in['ilave'], true) ? 'checked' : '' ?>> <span><?= e($l) ?> +%<?= e(App\Core\Num::format($o)) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
      <label class="fld"><span>Merkez nüfusuna göre artırım (yalnız 1. grup iller)</span>
        <select name="nufus"<?= $inv('nufus') ?>>
          <?php foreach (Sm::NUFUS as $o => $l): ?><option value="<?= $o ?>" <?= (string) $in['nufus'] === (string) $o ? 'selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?>
        </select>
        <small>Not 3.6: işletme defteri (taşımacılık-hizmet-alım satım, imalat-inşaat) ve bilanço esasında şahıs, limited ve anonim satırlarına uygulanır.</small></label>
      <fieldset class="mt-3">
        <legend>İndirimler (sırayla uygulanır)</legend>
        <?php foreach (Sm::INDIRIMLER as $k => [$c, $l]): ?>
          <label class="check"><input type="checkbox" name="indirim[]" value="<?= e($k) ?>" <?= in_array($k, $in['indirim'], true) ? 'checked' : '' ?>> <span><?= e($l) ?></span></label>
        <?php endforeach; ?>
      </fieldset>
    </details>
    </div>
    <div data-kipalan="islem"<?= $kipGizle('islem') ?>>
      <label class="fld"><span>Beyanname, işlem ya da hizmet</span>
        <select name="kalem"<?= $ihata && str_starts_with($ihata, 'İşlem kalemini') ? ' aria-invalid="true" aria-describedby="smmmucret-hata"' : '' ?>>
          <?php foreach ($islemGruplu as $g => $rows): ?><optgroup label="<?= e($g) ?>">
            <?php foreach ($rows as $k => [$l, $b]): ?><option value="<?= e($k) ?>"<?= $iin['kalem'] === $k ? ' selected' : '' ?>><?= e($k . ' · ' . $l . ' (' . $birimMetni($k, $b) . ')') ?></option><?php endforeach; ?>
          </optgroup><?php endforeach; ?>
        </select>
        <small>Tablo II ve III'te ücret il grubuna göre değişir; Ek-2 ücretleri tüm illerde aynıdır.</small>
      </label>
      <label class="fld" data-itur="miktar"><span>Miktar (adet, saat ya da ay)</span>
        <input type="text" name="miktar" inputmode="decimal" autocomplete="off" value="<?= e($iin['miktar']) ?>"<?= $ihata && str_starts_with($ihata, 'Miktar') ? ' aria-invalid="true" aria-describedby="smmmucret-hata"' : '' ?>>
        <small>Saat ücretli kalemlerde saat, aylık kalemlerde ay, kontrol ve revizyonda kontrol edilen ay, sürekli danışmanlıkta yıllık fiili çalışma saati.</small>
      </label>
      <label class="fld" data-itur="matrah"><span>Hesaba esas tutar</span>
        <span class="input-suffix"><input type="text" name="matrah" inputmode="decimal" autocomplete="off" value="<?= e($iin['matrah']) ?>" placeholder="Örn. 400.000"<?= $ihata && str_starts_with($ihata, 'Hesaba') ? ' aria-invalid="true" aria-describedby="smmmucret-hata"' : '' ?>><b>TL</b></span>
        <small>Yüzdeli kalemlerde iade, tecil, vergi ya da net satış tutarı; fizibilitede yatırım tutarı; danışmanlıkta önceki yıl net satışları; kontrol ve revizyonda tarifedeki aylık karşılık; kredi tespitinde aktif toplamı.</small>
      </label>
      <label class="fld" data-itur="matrah2"><span>Kredi tutarı (yalnız kredi tespiti)</span>
        <span class="input-suffix"><input type="text" name="matrah2" inputmode="decimal" autocomplete="off" value="<?= e($iin['matrah2']) ?>"<?= $ihata && str_starts_with($ihata, 'Kredi') ? ' aria-invalid="true" aria-describedby="smmmucret-hata"' : '' ?>><b>TL</b></span>
      </label>
      <label class="check" data-itur="isci100"><input type="checkbox" name="isci100" value="1"<?= $iin['isci100'] ? ' checked' : '' ?>> <span>İşletmede 100'den fazla işçi var (vergi iadesinde en az ücret uygulanmaz)</span></label>
      <label class="check" data-itur="ayni"><input type="checkbox" name="ayni" value="1"<?= $iin['ayni'] ? ' checked' : '' ?>> <span>Ayni sermaye artırımı (Not 3.9: +%<?= e(App\Core\Num::format($ip['smmm_ayni_sermaye_ilave_orani'])) ?>)</span></label>
      <details class="adv"<?= $iin['iind'] ? ' open' : '' ?>>
        <summary>İndirimler (Not 4)</summary>
        <fieldset class="mt-3">
          <legend>Kalemin kapsamındaysa uygulanır</legend>
          <?php foreach (Sm::ISLEM_INDIRIMLER as $k => [$l]): ?>
            <label class="check"><input type="checkbox" name="iind[]" value="<?= e($k) ?>"<?= in_array($k, $iin['iind'], true) ? ' checked' : '' ?>> <span><?= e($l) ?></span></label>
          <?php endforeach; ?>
        </fieldset>
      </details>
    </div>
    <label class="check mt-3"><input type="checkbox" name="stopaj" value="1" <?= $in['stopaj'] ? 'checked' : '' ?>> <span>Müşteri stopaj (tevkifat) yapıyor</span></label>
    <button class="btn btn-primary btn-block mt-4" type="submit">Asgari ücreti hesapla</button>
  </form>

  <section class="tool-result">
    <div data-kipalan="defter"<?= $kipGizle('defter') ?>>
    <div class="result-main" aria-live="polite"><span>Aylık asgari ücret (KDV dahil)</span><b data-o="aylik"><?= $sonuc ? $tlx($sonuc['aylik']) : '—' ?></b></div>
    <table class="tbl" id="sm-sonuc">
      <caption class="sr-only">SMMM asgari ücret hesaplama sonucu</caption>
      <tbody>
        <tr><td>Tarife ücreti (<span data-o="grup"><?= $sonuc ? (int) $sonuc['grup'] . '. grup' : '—' ?></span>)</td><td class="r" data-o="taban"><?= $sonuc ? $tlx($sonuc['taban']) : '—' ?></td></tr>
        <tr><td>İlaveler (<span data-o="ilaveOran"><?= $sonuc ? '%' . tl($sonuc['ilaveOran']) : '—' ?></span>)</td><td class="r" data-o="ilave"><?= $sonuc ? $tlx($sonuc['ara'] - $sonuc['taban']) : '—' ?></td></tr>
        <tr><td>İndirimler</td><td class="r" data-o="indirim"><?= $sonuc ? $tlx($sonuc['aylik'] - $sonuc['ara']) : '—' ?></td></tr>
        <tr class="total"><td>Aylık asgari ücret (KDV dahil)</td><td class="r" data-o="aylik2"><?= $sonuc ? $tlx($sonuc['aylik']) : '—' ?></td></tr>
        <tr><td>Serbest meslek makbuzu brüt ücret (KDV hariç)</td><td class="r" data-o="brut"><?= $sonuc ? $tlx($sonuc['brut']) : '—' ?></td></tr>
        <tr><td>KDV (%<span data-o="kdvOrani"><?= $sonuc ? e(App\Core\Num::format($sonuc['kdvOrani'])) : '—' ?></span>)</td><td class="r" data-o="kdv"><?= $sonuc ? $tlx($sonuc['kdv']) : '—' ?></td></tr>
        <tr><td>Gelir vergisi stopajı (<span data-o="stopajOrani"><?= $sonuc ? ($sonuc['stopajVar'] ? '%' . e(App\Core\Num::format($sonuc['stopajOrani'])) : 'yok') : '—' ?></span>)</td><td class="r" data-o="stopaj"><?= $sonuc ? $tlx($sonuc['stopaj']) : '—' ?></td></tr>
        <tr><td>Meslek mensubuna ödenecek</td><td class="r" data-o="tahsil"><?= $sonuc ? $tlx($sonuc['tahsil']) : '—' ?></td></tr>
        <tr><td>Yıllık asgari ücret (12 ay, KDV dahil)</td><td class="r" data-o="yillik"><?= $sonuc ? $tlx($sonuc['yillik']) : '—' ?></td></tr>
      </tbody>
    </table>
    <p class="result-note" data-o="not"><?php
      $notlar = [];
      if ($sonuc && $sonuc['apartman']) { $notlar[] = 'Apartman ve site yönetimlerinin serbest meslek ödemelerinde tevkifat yükümlülüğü (GVK md. 94) bulunup bulunmadığını kontrol edin; bu satırda stopaj kutusu varsayılan olarak kapalıdır.'; }
      if ($sonuc && $sonuc['basit']) { $notlar[] = 'Kazancı basit usulde tespit edilenler stopaj (tevkifat) yapmaz.'; }
      if ($sonuc && (int) $in['nufus'] > 0 && !$sonuc['nufusUygulandi']) { $notlar[] = 'Nüfus artırımı seçilen il grubu veya mükellef türü için uygulanmadı.'; }
      echo e(implode(' ', $notlar));
    ?></p>
    <p class="result-note">Tarifedeki ücretler aylık ve KDV dahildir (Ek-1-C Not 2); tarife asgaridir, taraflar daha yüksek ücret kararlaştırabilir. <?= e(Sm::parametreNotu()) ?>. İlaveler tarife ücreti üzerinden toplanır, indirimler sonra sırayla uygulanır.</p>
    </div>
    <div data-kipalan="islem"<?= $kipGizle('islem') ?>>
      <div class="result-main" aria-live="polite"><span data-i="baslik"><?= $isonuc && $isonuc['islem_tur'] == 6 ? 'Yıllık asgari ücret (KDV dahil)' : 'Asgari ücret (KDV dahil)' ?></span><b data-i="aylik"><?= $isonuc ? e(tl($isonuc['aylik'])) . ' TL' : '—' ?></b></div>
      <div class="table-wrap">
        <table class="tbl" id="sm-islem">
          <caption class="sr-only">Beyanname ve işlem ücreti hesaplama sonucu</caption>
          <tbody>
            <tr><td colspan="2" data-i="etiket"><?= $isonuc ? e($isonuc['etiket']) : '—' ?></td></tr>
            <tr><td>Tarife ücreti (<span data-i="grup"><?= $isonuc ? (int) $isonuc['grup'] . '. grup' : '—' ?></span>)</td><td class="r" data-i="islem_tutari"><?= $isonuc ? e(tl($isonuc['islem_tutari'])) . ' TL' : '—' ?></td></tr>
            <tr><td>Ayni sermaye ilavesi (Not 3.9)</td><td class="r" data-i="ayni_ilave"><?= $isonuc ? '+' . e(tl($isonuc['ayni_ilave'])) . ' TL' : '—' ?></td></tr>
            <tr><td>İndirimler (Not 4)</td><td class="r" data-i="indirim"><?= $isonuc ? '−' . e(tl($isonuc['islem_ind_isletme'] + $isonuc['indirim_tutari_ilce'] + $isonuc['indirim_tutari_ilkiki'] + $isonuc['indirim_tutari_engelli'] + $isonuc['indirim_tutari_yolcu'])) . ' TL' : '—' ?></td></tr>
            <tr class="total"><td>Asgari ücret (KDV dahil)</td><td class="r" data-i="aylik2"><?= $isonuc ? e(tl($isonuc['aylik'])) . ' TL' : '—' ?></td></tr>
            <tr><td>Serbest meslek makbuzu brüt ücret (KDV hariç)</td><td class="r" data-i="brut"><?= $isonuc ? e(tl($isonuc['brut'])) . ' TL' : '—' ?></td></tr>
            <tr><td>KDV</td><td class="r" data-i="kdv"><?= $isonuc ? e(tl($isonuc['kdv'])) . ' TL' : '—' ?></td></tr>
            <tr><td>Gelir vergisi stopajı</td><td class="r" data-i="stopaj"><?= $isonuc ? e(tl($isonuc['stopaj'])) . ' TL' : '—' ?></td></tr>
            <tr><td>Meslek mensubuna ödenecek</td><td class="r" data-i="tahsil"><?= $isonuc ? e(tl($isonuc['tahsil'])) . ' TL' : '—' ?></td></tr>
          </tbody>
        </table>
      </div>
      <ul class="result-note" data-i-notlar>
        <?php foreach ($isonuc['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
      </ul>
      <p class="result-note">Tarifedeki ücretler KDV dahildir (Ek-1-C Not 2); tarife asgaridir, taraflar daha yüksek ücret kararlaştırabilir. Ek-2 Not 2 uyarınca Tablo II ve III ücretleri yeminli mali müşavirler için de geçerlidir. <?= e(Sm::parametreNotu()) ?>.</p>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="<?= $kip === 'islem' ? '#sm-islem' : '#sm-sonuc' ?>">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap<?= $kip === 'defter' && $sonuc && ($sonuc['ilaveler'] || $sonuc['indirimler']) ? '' : ' hidden' ?>>
  <h2>İlave ve indirim dökümü</h2>
  <div class="table-wrap" tabindex="0" aria-label="İlave ve indirim dökümü, yatay kaydırılabilir">
    <table class="tbl" id="sm-dokum">
      <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Tutar</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($sonuc['ilaveler'] ?? [] as [$l, $o, $t]): ?><tr><td><?= e($l) ?></td><td class="r">+<?= tl($t) ?></td></tr><?php endforeach; ?>
        <?php foreach ($sonuc['indirimler'] ?? [] as [$l, $t]): ?><tr><td><?= e($l) ?></td><td class="r">−<?= tl($t) ?></td></tr><?php endforeach; ?>
      </tbody>
    </table>
  </div>
</section>
<?php
// İl grubu özeti: "kocaeli basit usul defter tutma ücreti" gibi tek rakam arayan ziyaretçi formu doldurmadan grubu ve tutarı görsün.
// Tutarlar yayındaki tarife parametresinden; yeni yılın tarifesi girilince tablo da kendiliğinden değişir.
$smYil = (string) App\Core\BaslikYili::aracYili($tool['slug']);
$smTarife = Sm::tarife();
$smOzet = [
    'basit_iscisiz' => 'Basit usul, işçisiz',
    'basit_iscili' => 'Basit usul, işçili',
    'isletme_ticari' => 'İşletme defteri (hizmet, alım-satım), işçisiz',
    'serbest_meslek' => 'Serbest meslek kazanç defteri, işçisiz',
    'bilanco_ltd_hizmet' => 'Bilanço, limited şirket (hizmet), işçisiz',
    'bilanco_as_hizmet' => 'Bilanço, anonim şirket (hizmet), işçisiz',
];
$smGrupIl = [];
foreach ($iller as $smIl => $smG) {
    $smGrupIl[$smG][] = $smIl;
}
ksort($smGrupIl);
?>
<section class="plan-wrap" id="il-gruplari">
  <h2>İl grupları ve aylık defter tutma ücreti (<?= e($smYil) ?>)</h2>
  <div class="table-wrap" tabindex="0" aria-label="İl grubuna göre aylık defter tutma ücreti, yatay kaydırılabilir">
    <table class="tbl" id="sm-gruplar">
      <thead><tr><th scope="col">Mükellef</th><?php foreach (array_keys($smGrupIl) as $smG): ?><th scope="col" class="r"><?= e((string) $smG) ?>. grup</th><?php endforeach; ?></tr></thead>
      <tbody>
        <?php foreach ($smOzet as $smSatir => $smEtiket): ?>
        <tr><th scope="row"><?= e($smEtiket) ?></th><?php foreach (array_keys($smGrupIl) as $smG):
            $smV = str_starts_with($smSatir, 'basit_') ? ($smTarife[$smSatir][$smG - 1] ?? null) : ($smTarife[$smSatir][$smG - 1][0] ?? null); ?><td class="r"><?= is_numeric($smV) ? e($tlx((float) $smV)) : '–' ?></td><?php endforeach; ?></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <p class="result-note">Tutarlar aylık ve KDV dahil tarife ücretidir; işçi sayısı, ilave ve indirimler için yukarıdaki formu kullanın.</p>
  <ul class="sm-il-listesi">
    <?php foreach ($smGrupIl as $smG => $smListe): ?><li><strong><?= e((string) $smG) ?>. grup (<?= count($smListe) ?> il):</strong> <?= e(implode(', ', $smListe)) ?></li><?php endforeach; ?>
  </ul>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('smmmucret') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/smmmucret.js')) ?>" defer></script>
<?php $this->end(); ?>
