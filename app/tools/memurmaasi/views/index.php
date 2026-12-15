<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Core\Tax;
use App\Tools\Memurmaasi\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="memurmaasi-hata"' : '';
$T = static fn (?float $n): string => $n === null ? '—' : tl($n) . ' TL';
$tarihTr = static fn (string $t): string => substr($t, 8, 2) . '.' . substr($t, 5, 2) . '.' . substr($t, 0, 4);
$sec = static fn (string $ad, string $deger): string => $in[$ad] === $deger ? ' selected' : '';
$kt = Calculator::katsayilar();
$rejim = $in['rejim'] === '5434' ? '5434' : '5510';
// İsteğe bağlı kalemler: tutar 0 ise satır gizlenir (JS de aynı kuralla açar/kapar)
$gizli = static fn (string $k): string => $s === null || ($s[$k] ?? 0.0) == 0.0 ? ' hidden' : '';
$r5510 = $rejim === '5510' ? '' : ' hidden';
$r5434 = $rejim === '5434' ? '' : ' hidden';
$makamVar = $s !== null && Num::round2((float) (Num::parse($in['makam']) ?? 0.0)) > 0;
$yil = Calculator::hesapYili();
$istemci = ['yil' => $yil, 'katsayilar' => $kt, 'engelli' => Calculator::engelliTutarlari()];
?>
<div class="tool-layout" data-memurmaasi data-katsayi-ipucu="<?= e(Calculator::katsayiIpucu()) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="memurmaasi-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="memurmaasi-hata-js" data-err hidden role="alert"></div>
    <div class="fld-row">
      <div class="fld fld-donem"><label for="donem">Yıl</label>
        <select id="donem" name="donem"<?= $inv('ay') ?>>
          <?php foreach (Calculator::yillar() as $y): ?><option value="<?= $y ?>"<?= $y === $yil ? ' selected' : '' ?>><?= $y ?></option><?php endforeach; ?>
        </select>
      </div>
      <label class="fld"><span>Bordro ayı</span>
        <select name="ay"<?= $inv('ay') ?>>
          <?php foreach (Calculator::AYLAR as $i => $ad): ?><option value="<?= $i + 1 ?>"<?= $sec('ay', (string) ($i + 1)) ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select>
        <small>Katsayılar seçilen aya göre (Ocak–Haziran / Temmuz–Aralık) uygulanır.</small>
      </label>
    </div>
    <fieldset>
      <legend id="memurmaasi-rejim-lbl">Emeklilik rejimi (göreve başlama)</legend>
      <div class="seg" role="radiogroup" aria-labelledby="memurmaasi-rejim-lbl"<?= $inv('rejim') ?>>
        <label><input type="radio" name="rejim" value="5510"<?= $rejim === '5510' ? ' checked' : '' ?>><span>2008 sonrası (5510)</span></label>
        <label><input type="radio" name="rejim" value="5434"<?= $rejim === '5434' ? ' checked' : '' ?>><span>2008 öncesi (5434)</span></label>
      </div>
      <small class="muted">1 Ekim 2008'den önce Emekli Sandığı iştirakçisi olanlar 5434 (emekli keseneği %16), sonra başlayanlar 5510 (4/c, %9 + %5 GSS).</small>
    </fieldset>
    <div class="fld-row">
      <label class="fld"><span>Kadro derecesi</span>
        <select name="derece"<?= $inv('derece') ?>>
          <?php for ($i = 1; $i <= 15; $i++): ?><option value="<?= $i ?>"<?= $sec('derece', (string) $i) ?>><?= $i ?>. derece</option><?php endfor; ?>
        </select>
      </label>
      <label class="fld"><span>Kademe</span>
        <select name="kademe"<?= $inv('kademe') ?>>
          <?php for ($i = 1; $i <= 9; $i++): ?><option value="<?= $i ?>"<?= $sec('kademe', (string) $i) ?>><?= $i ?>. kademe</option><?php endfor; ?>
        </select>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Ek gösterge</span>
        <input type="text" name="ek" inputmode="numeric" autocomplete="off" value="<?= e($in['ek']) ?>" placeholder="Örn. 3600 (yoksa boş)"<?= $inv('ek') ?>>
      </label>
      <label class="fld"><span>Hizmet yılı</span>
        <span class="input-suffix"><input type="text" name="hizmet" inputmode="numeric" autocomplete="off" value="<?= e($in['hizmet']) ?>" placeholder="Örn. 12" required<?= $inv('hizmet') ?>><b>yıl</b></span>
        <small>Kıdem aylığı için (25 yıl ve üzeri aynı).</small>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Yan ödeme puanı</span>
        <span class="input-suffix"><input type="text" name="yan" inputmode="decimal" autocomplete="off" value="<?= e($in['yan']) ?>" placeholder="Örn. 800"<?= $inv('yan') ?>><b>puan</b></span>
        <small>İş güçlüğü puanı ya da bordrodaki toplam yan ödeme puanı.</small>
      </label>
      <label class="fld"><span>Özel hizmet tazminatı</span>
        <span class="input-suffix"><input type="text" name="oht" inputmode="decimal" autocomplete="off" value="<?= e($in['oht']) ?>" placeholder="Örn. 40"<?= $inv('oht') ?>><b>%</b></span>
        <small>Bordrodaki ÖHT oranı.</small>
      </label>
      <label class="fld"><span>Ek ödeme (666 KHK)</span>
        <span class="input-suffix"><input type="text" name="ekodeme" inputmode="decimal" autocomplete="off" value="<?= e($in['ekodeme']) ?>" placeholder="Örn. 85"<?= $inv('ekodeme') ?>><b>%</b></span>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Medeni durum</span>
        <select name="medeni"<?= $inv('medeni') ?>><option value="bekar"<?= $sec('medeni', 'bekar') ?>>Bekâr</option><option value="evli"<?= $sec('medeni', 'evli') ?>>Evli</option></select>
      </label>
      <label class="fld"><span>Eş çalışıyor ya da aylık alıyor mu?</span>
        <select name="es"<?= $inv('es') ?>><option value="hayir"<?= $sec('es', 'hayir') ?>>Hayır (eş yardımı alınır)</option><option value="evet"<?= $sec('es', 'evet') ?>>Evet</option></select>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>0–6 yaş çocuk</span>
        <input type="text" name="c06" inputmode="numeric" autocomplete="off" value="<?= e($in['c06']) ?>" placeholder="0"<?= $inv('c06') ?>>
      </label>
      <label class="fld"><span>6 yaş üstü çocuk</span>
        <input type="text" name="c6" inputmode="numeric" autocomplete="off" value="<?= e($in['c6']) ?>" placeholder="0"<?= $inv('c6') ?>>
        <small>Aile yardımı alınan çocuklar (25 yaş, evlilik ve çalışma sınırları).</small>
      </label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Sendika üyesi</span>
        <select name="sendika"<?= $inv('sendika') ?>><option value="hayir"<?= $sec('sendika', 'hayir') ?>>Hayır</option><option value="evet"<?= $sec('sendika', 'evet') ?>>Evet</option></select>
        <small>Üyeye toplu sözleşme ikramiyesi ödenir.</small>
      </label>
      <label class="fld"><span>Sendika aidatı</span>
        <span class="input-suffix"><input type="text" name="aidat" inputmode="decimal" autocomplete="off" value="<?= e($in['aidat']) ?>" placeholder="Örn. 350"<?= $inv('aidat') ?>><b>TL</b></span>
      </label>
    </div>
    <label class="fld"><span>Önceki ayların kümülatif vergi matrahı (isteğe bağlı)</span>
      <span class="input-suffix"><input type="text" name="kumulatif" inputmode="decimal" autocomplete="off" value="<?= e($in['kumulatif']) ?>" placeholder="Boş: tahmin edilir"<?= $inv('kumulatif') ?>><b>TL</b></span>
      <small>Bir önceki ayın bordrosundaki "kümülatif gelir vergisi matrahı". Boş bırakılırsa önceki aylar aynı kadroyla, her ayın kendi katsayısıyla tahmin edilir.</small>
    </label>
    <details class="adv"<?= ($in['risk'] . $in['temin'] . $in['mali'] . $in['oht_ilave'] . $in['makam'] . $in['ec06'] . $in['ec6'] . $in['kderece'] . $in['kkademe'] . $in['bes_tutar']) !== '' || $in['bes'] === 'evet' || ($in['engelli'] !== '' && $in['engelli'] !== '0') ? ' open' : '' ?>>
      <summary>Diğer yan ödeme puanları, tazminatlar, engellilik ve BES</summary>
      <div class="fld-row mt-3">
        <label class="fld"><span>İş riski puanı</span><input type="text" name="risk" inputmode="decimal" autocomplete="off" value="<?= e($in['risk']) ?>" placeholder="0"<?= $inv('risk') ?>></label>
        <label class="fld"><span>Temininde güçlük puanı</span><input type="text" name="temin" inputmode="decimal" autocomplete="off" value="<?= e($in['temin']) ?>" placeholder="0"<?= $inv('temin') ?>></label>
        <label class="fld"><span>Mali sorumluluk puanı</span><input type="text" name="mali" inputmode="decimal" autocomplete="off" value="<?= e($in['mali']) ?>" placeholder="0"<?= $inv('mali') ?>></label>
      </div>
      <div class="fld-row">
        <label class="fld"><span>İlave ÖHT (toplu sözleşme)</span>
          <span class="input-suffix"><input type="text" name="oht_ilave" inputmode="decimal" autocomplete="off" value="<?= e($in['oht_ilave']) ?>" placeholder="0"<?= $inv('oht_ilave') ?>><b>puan</b></span>
          <small>Şube müdürü vb. +40, şef +22 gibi ilave puanlar; prime esas kazanca girmez.</small>
        </label>
        <label class="fld"><span>Makam, görev, temsil tazminatı</span>
          <span class="input-suffix"><input type="text" name="makam" inputmode="decimal" autocomplete="off" value="<?= e($in['makam']) ?>" placeholder="0"<?= $inv('makam') ?>><b>TL</b></span>
          <small>Bordrodaki aylık tutar (gelir ve damga vergisine, 5510'da prime tabi).</small>
        </label>
      </div>
      <div class="fld-row">
        <label class="fld"><span>Engelli çocuk (0–6 yaş)</span><input type="text" name="ec06" inputmode="numeric" autocomplete="off" value="<?= e($in['ec06']) ?>" placeholder="0"<?= $inv('ec06') ?>></label>
        <label class="fld"><span>Engelli çocuk (6 yaş üstü)</span><input type="text" name="ec6" inputmode="numeric" autocomplete="off" value="<?= e($in['ec6']) ?>" placeholder="0"<?= $inv('ec6') ?>>
          <small>Yukarıdaki çocuk sayılarına dahildir; en az %40 engelli çocukta yardım %60 artırımlı.</small></label>
      </div>
      <div class="fld-row">
        <label class="fld"><span>Engellilik indirimi (memurun kendisi)</span>
          <select name="engelli"<?= $inv('engelli') ?>>
            <option value="0"<?= $sec('engelli', '0') . ($in['engelli'] === '' ? ' selected' : '') ?>>Yok</option>
            <?php foreach (Calculator::engelliTutarlari() as $dr => $tut): ?><option value="<?= $dr ?>"<?= $sec('engelli', (string) $dr) ?>><?= $dr ?>. derece (<?= e(tl($tut, 0)) ?> TL)</option><?php endforeach; ?>
          </select>
        </label>
        <label class="fld"><span>BES otomatik katılım</span>
          <select name="bes"<?= $inv('bes') ?>><option value="hayir"<?= $sec('bes', 'hayir') ?>>Yok</option><option value="evet"<?= $sec('bes', 'evet') ?>>Var</option></select>
          <small>5510'da prime esas kazancın %<?= e(ekli(Num::format(Calculator::p('memur_bes_orani'), 0), 'si')) ?> kendiliğinden hesaplanır.</small>
        </label>
        <label class="fld"><span>BES kesintisi (yalnız 5434)</span>
          <span class="input-suffix"><input type="text" name="bes_tutar" inputmode="decimal" autocomplete="off" value="<?= e($in['bes_tutar']) ?>" placeholder="Bordrodaki tutar"<?= $inv('bes_tutar') ?>><b>TL</b></span>
        </label>
      </div>
      <div class="fld-row">
        <label class="fld"><span>Keseneğe esas derece (5434)</span>
          <select name="kderece"<?= $inv('kderece') ?>><option value="">Kadro derecesi ile aynı</option>
            <?php for ($i = 1; $i <= 15; $i++): ?><option value="<?= $i ?>"<?= $sec('kderece', (string) $i) ?>><?= $i ?>. derece</option><?php endfor; ?>
          </select>
        </label>
        <label class="fld"><span>Keseneğe esas kademe (5434)</span>
          <select name="kkademe"<?= $inv('kkademe') ?>><option value="">Kadro kademesi ile aynı</option>
            <?php for ($i = 1; $i <= 9; $i++): ?><option value="<?= $i ?>"<?= $sec('kkademe', (string) $i) ?>><?= $i ?>. kademe</option><?php endfor; ?>
          </select>
          <small>Bordrodaki "emekli keseneğine esas" derece/kademe kadrodan farklıysa.</small>
        </label>
      </div>
    </details>
    <button class="btn btn-primary btn-block" type="submit">Hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Net maaş</span><b data-o="net_maas"><?= $T($s['net_maas'] ?? null) ?></b></div>
    <div class="alert alert-warning" data-tahmini<?= $s !== null && $s['kumulatifTahmini'] ? '' : ' hidden' ?>>Gelir vergisi, önceki ayları bugünkü kadro ve puanlarınızla, her ayın kendi katsayısıyla hesaplayarak <strong>tahmini</strong> bulundu. Bordronuzdaki kümülatif vergi matrahını girerseniz sonuç kesinleşir.</div>
    <div class="alert alert-warning" data-makam5434<?= $makamVar && $rejim === '5434' ? '' : ' hidden' ?>>5434'e tabi memurlarda makam, görev ve temsil tazminatının emekli keseneğine etkisi doğrulanamadı; araç bu tazminatı keseneğe katmadı. Bordronuzla karşılaştırın.</div>
    <div class="table-wrap">
      <table class="tbl" id="memurmaasi-kalemler">
        <caption>Brüt kalemler ve tabi olduğu kesintiler</caption>
        <thead><tr><th scope="col">Kalem</th><th scope="col" class="r">Tutar</th><th scope="col"><abbr title="GV: gelir vergisi, DV: damga vergisi, SGK: prim ya da emekli keseneği">Tabi</abbr></th></tr></thead>
        <tbody>
          <tr><td>Aylık</td><td class="r nowrap" data-o="aylik"><?= $T($s['aylik'] ?? null) ?></td><td>GV, DV, SGK</td></tr>
          <tr data-satir="ek_gosterge_ayligi"<?= $gizli('ek_gosterge_ayligi') ?>><td>Ek gösterge aylığı</td><td class="r nowrap" data-o="ek_gosterge_ayligi"><?= $T($s['ek_gosterge_ayligi'] ?? null) ?></td><td>GV, DV, SGK</td></tr>
          <tr><td>Taban aylığı</td><td class="r nowrap" data-o="taban_ayligi"><?= $T($s['taban_ayligi'] ?? null) ?></td><td>GV, DV, SGK</td></tr>
          <tr data-satir="kidem_ayligi"<?= $gizli('kidem_ayligi') ?>><td>Kıdem aylığı</td><td class="r nowrap" data-o="kidem_ayligi"><?= $T($s['kidem_ayligi'] ?? null) ?></td><td>GV, DV, SGK</td></tr>
          <tr data-satir="yan_odeme"<?= $gizli('yan_odeme') ?>><td>Yan ödeme</td><td class="r nowrap" data-o="yan_odeme"><?= $T($s['yan_odeme'] ?? null) ?></td><td>GV, DV</td></tr>
          <tr data-satir="oht"<?= $gizli('oht') ?>><td>Özel hizmet tazminatı</td><td class="r nowrap" data-o="oht"><?= $T($s['oht'] ?? null) ?></td><td>GV, DV<span data-rejim="5510"<?= $r5510 ?>>, SGK (asıl oran)</span></td></tr>
          <tr data-satir="makam" data-girdi="makam"<?= $makamVar ? '' : ' hidden' ?>><td>Makam/görev tazminatı</td><td class="r nowrap" data-o="makam" data-f="girdi"><?= $makamVar ? $T(Num::round2((float) Num::parse($in['makam']))) : '—' ?></td><td>GV, DV<span data-rejim="5510"<?= $r5510 ?>>, SGK</span></td></tr>
          <tr data-satir="ek_odeme"<?= $gizli('ek_odeme') ?>><td>Ek ödeme</td><td class="r nowrap" data-o="ek_odeme"><?= $T($s['ek_odeme'] ?? null) ?></td><td>DV</td></tr>
          <tr><td>İlave ödeme</td><td class="r nowrap" data-o="ilave_odeme"><?= $T($s['ilave_odeme'] ?? null) ?></td><td>DV</td></tr>
          <tr data-satir="ts_ikramiyesi"<?= $gizli('ts_ikramiyesi') ?>><td>Toplu sözleşme ikramiyesi</td><td class="r nowrap" data-o="ts_ikramiyesi"><?= $T($s['ts_ikramiyesi'] ?? null) ?></td><td>DV</td></tr>
          <tr data-satir="es_yardimi"<?= $gizli('es_yardimi') ?>><td>Aile yardımı — eş</td><td class="r nowrap" data-o="es_yardimi"><?= $T($s['es_yardimi'] ?? null) ?></td><td>—</td></tr>
          <tr data-satir="cocuk_yardimi"<?= $gizli('cocuk_yardimi') ?>><td>Aile yardımı — çocuk</td><td class="r nowrap" data-o="cocuk_yardimi"><?= $T($s['cocuk_yardimi'] ?? null) ?></td><td>—</td></tr>
          <tr class="total"><td>Toplam brüt</td><td class="r nowrap" data-o="toplam_brut"><?= $T($s['toplam_brut'] ?? null) ?></td><td></td></tr>
        </tbody>
      </table>
    </div>
    <div class="table-wrap">
      <table class="tbl" id="memurmaasi-kesintiler">
        <caption>Matrahlar ve kesintiler</caption>
        <tbody>
          <tr><td>Gelir vergisine tabi kalemler</td><td class="r nowrap" data-o="gv_matrahina_giren"><?= $T($s['gv_matrahina_giren'] ?? null) ?></td></tr>
          <tr><td>Damga vergisi matrahı</td><td class="r nowrap" data-o="dv_matrahi"><?= $T($s['dv_matrahi'] ?? null) ?></td></tr>
          <tr><td><span data-rejim="5510"<?= $r5510 ?>>Prime esas kazanç</span><span data-rejim="5434"<?= $r5434 ?>>Keseneğe esas aylık (yansıma <span data-o="yansima"><?= $T($s['yansima'] ?? null) ?></span> dahil)</span></td><td class="r nowrap" data-o="sosyal_guvenlik_matrahi"><?= $T($s['sosyal_guvenlik_matrahi'] ?? null) ?></td></tr>
          <tr><td><span data-rejim="5510"<?= $r5510 ?>>SGK primi (%<?= e(Num::format(Calculator::p('memur_5510_myo_personel'), 1)) ?> emeklilik + %<?= e(Num::format(Calculator::p('memur_5510_gss_personel'), 1)) ?> GSS)</span><span data-rejim="5434"<?= $r5434 ?>>Emekli keseneği (%<?= e(Num::format(Calculator::p('memur_5434_kesenek'), 1)) ?>)</span></td><td class="r nowrap" data-o="sosyal_guvenlik_kesintisi"><?= $T($s['sosyal_guvenlik_kesintisi'] ?? null) ?></td></tr>
          <tr data-satir="sendika_kesintisi"<?= $gizli('sendika_kesintisi') ?>><td>Sendika aidatı</td><td class="r nowrap" data-o="sendika_kesintisi"><?= $T($s['sendika_kesintisi'] ?? null) ?></td></tr>
          <tr data-satir="engellilik_indirimi"<?= $gizli('engellilik_indirimi') ?>><td>Engellilik indirimi (matrahtan)</td><td class="r nowrap" data-o="engellilik_indirimi"><?= $T($s['engellilik_indirimi'] ?? null) ?></td></tr>
          <tr><td>Bu ayın gelir vergisi matrahı</td><td class="r nowrap" data-o="gv_matrahi"><?= $T($s['gv_matrahi'] ?? null) ?></td></tr>
          <tr><td>Önceki aylar kümülatif matrah <span data-tahmini-etiket<?= $s !== null && $s['kumulatifTahmini'] ? '' : ' hidden' ?>>(tahmini)</span></td><td class="r nowrap" data-o="onceki_kumulatif"><?= $T($s['onceki_kumulatif'] ?? null) ?></td></tr>
          <tr><td>Hesaplanan gelir vergisi</td><td class="r nowrap" data-o="gv_hesaplanan"><?= $T($s['gv_hesaplanan'] ?? null) ?></td></tr>
          <tr><td>Asgari ücret gelir vergisi istisnası</td><td class="r nowrap" data-o="asgari_gv_istisnasi"><?= $T($s['asgari_gv_istisnasi'] ?? null) ?></td></tr>
          <tr><td>Gelir vergisi</td><td class="r nowrap" data-o="gelir_vergisi"><?= $T($s['gelir_vergisi'] ?? null) ?></td></tr>
          <tr><td>Damga vergisi (asgari ücret istisnası sonrası)</td><td class="r nowrap" data-o="damga_vergisi"><?= $T($s['damga_vergisi'] ?? null) ?></td></tr>
          <tr data-satir="bes_kesintisi"<?= $gizli('bes_kesintisi') ?>><td>BES katkı payı</td><td class="r nowrap" data-o="bes_kesintisi"><?= $T($s['bes_kesintisi'] ?? null) ?></td></tr>
          <tr class="total"><td>Toplam kesinti</td><td class="r nowrap" data-o="toplam_kesinti"><?= $T($s['toplam_kesinti'] ?? null) ?></td></tr>
          <tr class="total"><td>Net maaş</td><td class="r nowrap" data-o="net_maas"><?= $T($s['net_maas'] ?? null) ?></td></tr>
        </tbody>
      </table>
    </div>
    <details class="adv">
      <summary>Kurumun ödediği paylar (bilgi)</summary>
      <div class="table-wrap mt-3">
        <table class="tbl" id="memurmaasi-kurum">
          <caption class="sr-only">Kurum maliyeti</caption>
          <tbody>
            <tr><td><span data-rejim="5510"<?= $r5510 ?>>Kurum SGK payı (%<?= e(Num::format(Calculator::p('memur_5510_myo_isveren'), 1)) ?> + GSS %<?= e(Num::format(Calculator::p('memur_5510_gss_isveren'), 1)) ?>)</span><span data-rejim="5434"<?= $r5434 ?>>Kurum karşılığı (%<?= e(Num::format(Calculator::p('memur_5434_kurum'), 1)) ?>) + kurum GSS (%<?= e(Num::format(Calculator::p('memur_5434_gss_kurum'), 1)) ?>)</span></td><td class="r nowrap" data-o="kurum_payi"><?= $T($s['kurum_payi'] ?? null) ?></td></tr>
            <tr class="total"><td>Kuruma toplam maliyet</td><td class="r nowrap" data-o="isveren_maliyeti"><?= $T($s['isveren_maliyeti'] ?? null) ?></td></tr>
          </tbody>
        </table>
      </div>
    </details>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#memurmaasi-kesintiler">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-katsayi-not><?php if ($s !== null): ?>Uygulanan katsayılar (<?= e($tarihTr($s['donemBaslangic'])) ?> itibarıyla): aylık <?= e(Num::format($s['aylikKatsayi'], 6)) ?>, taban <?= e(Num::format($s['tabanKatsayi'], 6)) ?>, yan ödeme <?= e(Num::format($s['yanOdemeKatsayi'], 6)) ?>.<?php else: ?>Kayıtlı son katsayılar (<?= e($tarihTr($kt[count($kt) - 1][0])) ?> itibarıyla): aylık <?= e(Num::format($kt[count($kt) - 1][1], 6)) ?>, taban <?= e(Num::format($kt[count($kt) - 1][2], 6)) ?>, yan ödeme <?= e(Num::format($kt[count($kt) - 1][3], 6)) ?>.<?php endif; ?></p>
    <p class="result-note">Sonuç, bordronuzdan girdiğiniz derece/kademe, ek gösterge, yan ödeme puanı ve tazminat oranlarıyla 657 sayılı Kanuna tabi kadrolu memurun aylık kalemlerini tahmin eder. Vekâlet, fazla çalışma, nöbet, ek ders, döner sermaye, ikinci görev, kıst aylık ve kuruma özgü ödemeler dahil değildir; sözleşmeli personel, hâkim/savcı, öğretim üyesi, asker ve emniyet mensupları için kendi mevzuatları geçerlidir. Bilgilendirme amaçlıdır; kesin tutar kurumunuzun bordrosu ve e-Devlet'teki e-Bordro'dur. <strong>Beta:</strong> Hazine ve Maliye Bakanlığının Temmuz 2026 genelgesindeki şube müdürü örneğinde (net 102.085,23 TL) araç 102.087,31 TL buluyor; 2,08 TL farkın nedeni belirlenemedi.</p>
  </section>
</div>
<script type="application/json" id="memurmaasi-veri"><?= json_encode($istemci, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?></script>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('memurmaasi') ?>
<script src="<?= e(asset('js/tools/memurmaasi.js')) ?>" defer></script>
<?php $this->end(); ?>
