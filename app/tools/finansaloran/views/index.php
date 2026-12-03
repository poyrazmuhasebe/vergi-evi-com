<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Finansaloran\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$inv = static fn (string $n): string => $hata && $hataAlan === $n ? ' aria-invalid="true" aria-describedby="finansaloran-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$kip = $in['kip'];
$gizle = static fn (string $kipler): string => in_array($kip, explode(' ', $kipler), true) ? '' : ' hidden';
$defterGizle = static fn (string $d): string => $kip === 'genel' || $in['defter'] === $d ? '' : ' hidden';
$p = $params;
$s = $sonuc;
// Gösterim biçimleri (assets/js/tools/finansaloran.js'teki bic() ile aynı)
$bic = static function (mixed $v, string $f): string {
    if ($v === null) {
        return $f === 'saglar' ? 'Sağlar (KV borç yok)' : '—';
    }
    return match ($f) {
        'o4' => Num::tl((float) $v, 4),
        'o2' => Num::tl((float) $v, 2),
        'pct' => '%' . Num::tl((float) $v, 2),
        'tl' => Num::tl((float) $v) . ' TL',
        'gun' => Num::tl((float) $v, 2) . ' gün',
        'kez' => Num::tl((float) $v, 2) . ' kez',
        'saglar' => $v ? 'Sağlar' : 'Sağlamaz',
        'ay' => (float) $v > 0 ? 'En fazla ' . Num::format((float) $v) . ' ay' : 'Tecil yapılmaz',
        default => (string) $v,
    };
};
$o = static function (string $bolum, string $k, string $f) use ($s, $bic): string {
    $v = $s[$bolum][$k] ?? null;
    $bos = $s === null || ($s[$bolum] ?? null) === null;
    return '<td class="r" data-o="' . e($bolum . '.' . $k) . '" data-f="' . e($f) . '">' . e($bos ? '—' : $bic($v, $f)) . '</td>';
};
$ana = '—';
$anaEtiket = ['kik' => 'Bilanço yeterliği', 'tecil' => 'Likidite oranı (SGK, kesilmiş)', 'genel' => 'Cari oran'][$kip];
if ($s) {
    $ana = match ($kip) {
        'kik' => $s['kik']['yeterli'] ? 'Yeterli' : 'Yetersiz',
        'tecil' => Num::tl($s['tecil']['likidite_kesik'], 2),
        default => Num::tl($s['genel']['cari_oran'], 2),
    };
}
$yilAd = [1 => 'Son yıl', 2 => 'Önceki yıl', 3 => 'İki önceki yıl'];
$alan = static function (string $ad, string $etiket, string $deger, string $yer = '', string $ipucu = '', string $ek = '') use ($inv): string {
    return '<label class="fld"' . $ek . '><span>' . e($etiket) . '</span><span class="input-suffix"><input type="text" name="' . e($ad) . '" inputmode="decimal" autocomplete="off" value="'
        . e($deger) . '"' . ($yer !== '' ? ' placeholder="' . e($yer) . '"' : '') . $inv($ad) . '><b>TL</b></span>' . ($ipucu !== '' ? '<small>' . e($ipucu) . '</small>' : '') . '</label>';
};
?>
<div class="tool-layout" data-finansaloran data-bugun="<?= e(App\Core\Tax::date()->format('Y-m-d')) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="finansaloran-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="finansaloran-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="fo-kip-lbl">Analiz</legend>
      <div class="seg" role="radiogroup" aria-labelledby="fo-kip-lbl">
        <label><input type="radio" name="kip" value="kik"<?= $chk('kip', 'kik') ?>><span>İhale yeterliği (KİK)</span></label>
        <label><input type="radio" name="kip" value="tecil"<?= $chk('kip', 'tecil') ?>><span>Tecil likiditesi</span></label>
        <label><input type="radio" name="kip" value="genel"<?= $chk('kip', 'genel') ?>><span>Genel oranlar</span></label>
      </div>
    </fieldset>

    <div data-only="kik"<?= $gizle('kik') ?>>
      <div class="fld-row">
        <label class="fld"><span>İşin türü</span>
          <select name="is_turu">
            <?php foreach (Calculator::IS_TURLERI as $k => $ad): ?><option value="<?= e($k) ?>"<?= $in['is_turu'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
          </select>
        </label>
        <label class="fld"><span>İhale (son başvuru) tarihi</span>
          <input type="date" name="ihale_tarihi" value="<?= e($in['ihale_tarihi']) ?>">
        </label>
      </div>
      <p class="muted">Tutarları TL olarak girin. Kriterler son yılla sağlanmıyorsa önceki yılları da doldurun: yapımda üç, mal ve hizmette iki yıla kadar ortalama alınır.</p>
      <div class="table-wrap">
        <table class="tbl tbl-giris">
          <caption class="sr-only">Yıllara göre bilanço tutarları</caption>
          <thead><tr><th scope="col">Kalem</th><?php foreach ($yilAd as $ad): ?><th scope="col"><?= e($ad) ?></th><?php endforeach; ?></tr></thead>
          <tbody>
            <?php foreach (Calculator::KIK_KALEMLER as $c => $etiket): ?>
              <tr><th scope="row"><?= e($etiket) ?></th>
                <?php foreach ($yilAd as $y => $ad): $n = 'k' . $y . '_' . $c; ?>
                  <td data-label="<?= e($ad) ?>"><input type="text" name="<?= e($n) ?>" inputmode="decimal" autocomplete="off" value="<?= e($in[$n]) ?>" aria-label="<?= e($etiket . ' — ' . $ad) ?>"<?= $inv($n) ?>></td>
                <?php endforeach; ?>
              </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <details class="adv">
        <summary>İş hacmi (isteğe bağlı)</summary>
        <fieldset>
          <legend id="fo-usul-lbl">İhale usulü</legend>
          <div class="seg" role="radiogroup" aria-labelledby="fo-usul-lbl">
            <label><input type="radio" name="usul" value="acik"<?= $chk('usul', 'acik') ?>><span>Açık ihale</span></label>
            <label><input type="radio" name="usul" value="belli"<?= $chk('usul', 'belli') ?>><span>Belli istekliler</span></label>
          </div>
        </fieldset>
        <div class="fld-row">
          <?= $alan('teklif', 'Teklif bedeli', $in['teklif'], '', 'Açık ihalede asgari tutarlar bundan hesaplanır.') ?>
          <?= $alan('toplam_ciro', 'Toplam ciro', $in['toplam_ciro']) ?>
        </div>
        <div class="fld-row">
          <?= $alan('is_ciro', 'İşle ilgili ciro', $in['is_ciro'], '', 'Yapım işleri, mal satışı ya da hizmet cirosu.') ?>
          <label class="fld"><span>Cironun elde edildiği yıl</span>
            <input type="text" name="ciro_yili" inputmode="numeric" autocomplete="off" value="<?= e($in['ciro_yili']) ?>" placeholder="Örn. 2025"<?= $inv('ciro_yili') ?>>
            <small>Toplam ciro o yılın Haziran Yİ-ÜFE'sinden güncellenir. Güncellenmiş tutarı girdiyseniz boş bırakın.</small>
          </label>
        </div>
        <div class="fld-row">
          <label class="fld"><span>İlk ilan / davet tarihi</span>
            <input type="date" name="ilan_tarihi" value="<?= e($in['ilan_tarihi']) ?>">
            <small>Boşsa ihale tarihi kullanılır; katsayı bu aydan önceki ayın endeksiyle bulunur.</small>
          </label>
          <label class="fld"><span>İşle ilgili ciro fatura tarihi</span>
            <input type="date" name="fatura_tarihi" value="<?= e($in['fatura_tarihi']) ?>"<?= $inv('fatura_tarihi') ?>>
            <small>Girilirse işle ilgili ciro fatura ayına göre güncellenir.</small>
          </label>
        </div>
        <div class="fld-row">
          <?= $alan('asgari_toplam_idare', 'İdarenin asgari toplam ciro tutarı', $in['asgari_toplam_idare'], '', 'Belli isteklilerde ihale dokümanından.') ?>
          <?= $alan('asgari_is_idare', 'İdarenin asgari işle ilgili ciro tutarı', $in['asgari_is_idare']) ?>
        </div>
        <label class="fld"><span>Hizmet alımında iş süresi</span>
          <select name="yaygin_yil">
            <?php foreach (['0' => 'Bir yıl ve daha kısa', '1' => 'Bir yıldan fazla (4/5)', '2' => 'İki yıldan fazla (3/5)', '3' => 'Üç yıldan fazla (2/5)'] as $k => $ad): ?>
              <option value="<?= e($k) ?>"<?= $in['yaygin_yil'] === $k ? ' selected' : '' ?>><?= e($ad) ?></option>
            <?php endforeach; ?>
          </select>
        </label>
        <label class="check"><input type="checkbox" name="yalniz_b" value="1"<?= $in['yalniz_b'] === '1' ? ' checked' : '' ?>> <span>Yapımda yalnız yapım işleri cirosu istendi (açık ihale)</span></label>
      </details>
    </div>

    <div data-only="tecil genel"<?= $gizle('tecil genel') ?>>
      <fieldset data-only="tecil"<?= $gizle('tecil') ?>>
        <legend id="fo-defter-lbl">Defter</legend>
        <div class="seg" role="radiogroup" aria-labelledby="fo-defter-lbl">
          <label><input type="radio" name="defter" value="bilanco"<?= $chk('defter', 'bilanco') ?>><span>Bilanço esası</span></label>
          <label><input type="radio" name="defter" value="isletme"<?= $chk('defter', 'isletme') ?>><span>İşletme hesabı</span></label>
        </div>
      </fieldset>
      <div class="fld-row">
        <?= $alan('dv', 'Dönen varlıklar (1)', $in['dv'], 'Örn. 3.000.000', '', ' data-defter="bilanco"' . $defterGizle('bilanco')) ?>
        <?= $alan('stok', 'Stoklar (15)', $in['stok'], '', '', ' data-defter="bilanco"' . $defterGizle('bilanco')) ?>
      </div>
      <div class="fld-row">
        <?= $alan('hazir', 'Kasa ve bankalar (hazır değerler)', $in['hazir'], '', '', ' data-defter="isletme"' . $defterGizle('isletme')) ?>
        <?= $alan('alacak', 'Ticari / kısa vadeli alacaklar', $in['alacak'], '', '', ' data-defter="isletme"' . $defterGizle('isletme')) ?>
      </div>
      <?= $alan('kvyk', 'Kısa vadeli yabancı kaynaklar / borçlar (3)', $in['kvyk'], 'Örn. 2.400.000', 'Tecilde vergi ve SGK borcu da eklenmiş olmalı.') ?>
      <details class="adv" data-only="tecil"<?= $gizle('tecil') ?>>
        <summary>Vergi dairesi eşikleri (doğrulanmadı)</summary>
        <p class="muted">2014/1 Tahsilat İç Genelgesindeki değerler girilidir. 7582 sayılı Kanundan sonra güncellendiği doğrulanamadı; vergi dairesinin güncel uygulamasıyla değiştirebilirsiniz.</p>
        <div class="fld-row">
          <label class="fld"><span>Tecil yapılmayan oran (üstü)</span><input type="text" name="gib_red_ust" inputmode="decimal" value="<?= e($in['gib_red_ust']) ?>"<?= $inv('gib_red_ust') ?>></label>
          <label class="fld"><span>Uzun süre için oran (en çok)</span><input type="text" name="gib_dusuk_ust" inputmode="decimal" value="<?= e($in['gib_dusuk_ust']) ?>"></label>
        </div>
        <div class="fld-row">
          <label class="fld"><span>Orta kademe süre (ay)</span><input type="text" name="gib_orta_ay" inputmode="numeric" value="<?= e($in['gib_orta_ay']) ?>"></label>
          <label class="fld"><span>Düşük oranda süre (ay)</span><input type="text" name="gib_dusuk_ay" inputmode="numeric" value="<?= e($in['gib_dusuk_ay']) ?>"></label>
        </div>
      </details>
      <div data-only="genel"<?= $gizle('genel') ?>>
        <div class="fld-row">
          <?= $alan('menkul', 'Menkul kıymetler (11)', $in['menkul']) ?>
          <?= $alan('gaag', 'Gelecek aylara ait giderler (18)', $in['gaag']) ?>
        </div>
        <div class="fld-row">
          <?= $alan('ta', 'Aktif toplamı', $in['ta']) ?>
          <?= $alan('uvyk', 'Uzun vadeli yabancı kaynaklar (4)', $in['uvyk']) ?>
        </div>
        <div class="fld-row">
          <?= $alan('ok', 'Özkaynaklar (5)', $in['ok'], '', 'Negatifse eksi işaretiyle.') ?>
          <?= $alan('satis', 'Net satışlar (60 − 61)', $in['satis']) ?>
        </div>
        <div class="fld-row">
          <?= $alan('smm', 'Satışların maliyeti (62)', $in['smm']) ?>
          <?= $alan('faaliyet_gider', 'Faaliyet giderleri (63)', $in['faaliyet_gider']) ?>
        </div>
        <div class="fld-row">
          <?= $alan('amortisman', 'Amortisman ve itfa payları', $in['amortisman']) ?>
          <?= $alan('net_kar', 'Dönem net kârı (zarar eksi)', $in['net_kar']) ?>
        </div>
        <label class="fld"><span>Yıl gün sayısı</span>
          <select name="gun"><option value="365"<?= $in['gun'] === '365' ? ' selected' : '' ?>>365</option><option value="360"<?= $in['gun'] === '360' ? ' selected' : '' ?>>360</option></select>
        </label>
        <details class="adv">
          <summary>Dönem başı tutarları (ortalamalar için)</summary>
          <div class="fld-row">
            <?= $alan('stok_bas', 'Dönem başı stok', $in['stok_bas']) ?>
            <?= $alan('alacak_bas', 'Dönem başı ticari alacak', $in['alacak_bas']) ?>
          </div>
          <div class="fld-row">
            <?= $alan('ok_bas', 'Dönem başı özkaynak', $in['ok_bas']) ?>
            <?= $alan('ta_bas', 'Dönem başı aktif toplamı', $in['ta_bas']) ?>
          </div>
        </details>
      </div>
    </div>
    <button class="btn btn-primary btn-block" type="submit">Oranları hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span data-o="anaEtiket"><?= e($anaEtiket) ?></span><b data-o="ana"><?= e($ana) ?></b></div>
    <div data-sonuc="kik"<?= $gizle('kik') ?>>
      <p class="result-note" data-o="yilMetni"><?= $s && $s['kik'] ? e(Calculator::yilMetni($f, $s['kik'])) : '' ?></p>
      <div class="table-wrap">
        <table class="tbl">
          <caption class="sr-only">KİK bilanço kriterleri</caption>
          <thead><tr><th scope="col">Kriter</th><th scope="col" class="r">Oran</th><th scope="col" class="r">Eşik</th><th scope="col" class="r">Sonuç</th></tr></thead>
          <tbody>
            <tr><td>Cari oran</td><?= $o('kik', 'cari_oran', 'o4') ?><td class="r">≥ <?= e(Num::format($p['fo_kik_cari_oran_min'], 4)) ?></td><?= $o('kik', 'cari_saglar', 'saglar') ?></tr>
            <tr><td>Özkaynak oranı</td><?= $o('kik', 'ozkaynak_orani', 'o4') ?><td class="r">≥ <?= e(Num::format($p['fo_kik_ozkaynak_oran_min'], 4)) ?></td><?= $o('kik', 'ozkaynak_saglar', 'saglar') ?></tr>
            <tr><td>KV banka borçları / özkaynak</td><?= $o('kik', 'kvbb_orani', 'o4') ?><td class="r">&lt; <?= e(Num::format($p['fo_kik_kvbb_ozkaynak_max'], 4)) ?></td><?= $o('kik', 'kvbb_saglar', 'saglar') ?></tr>
          </tbody>
        </table>
      </div>
      <div class="table-wrap">
        <table class="tbl">
          <caption class="sr-only">Ortalama ve düzeltilmiş tutarlar</caption>
          <tbody>
            <tr><td>Ortalaması alınan yıl</td><?= $o('kik', 'yil_sayisi', 'sayi') ?></tr>
            <tr><td>Düzeltilmiş dönen varlıklar</td><?= $o('kik', 'duz_dv', 'tl') ?></tr>
            <tr><td>Düzeltilmiş KVYK</td><?= $o('kik', 'duz_kvyk', 'tl') ?></tr>
            <tr><td>Düzeltilmiş aktif toplamı</td><?= $o('kik', 'duz_ta', 'tl') ?></tr>
            <tr><td>Özkaynak (ortalama)</td><?= $o('kik', 'ort_ok', 'tl') ?></tr>
            <tr><td>KV banka borçları (ortalama)</td><?= $o('kik', 'ort_kvbb', 'tl') ?></tr>
          </tbody>
        </table>
      </div>
      <div class="table-wrap" data-ishacmi<?= $s && $s['is_hacmi'] && $s['is_hacmi']['is_hacmi_var'] ? '' : ' hidden' ?>>
        <table class="tbl">
          <caption class="sr-only">İş hacmi</caption>
          <tbody>
            <tr><td>Toplam ciro güncelleme katsayısı (Yİ-ÜFE)</td><?= $o('is_hacmi', 'toplam_katsayi', 'o4') ?></tr>
            <tr><td>Güncellenmiş toplam ciro</td><?= $o('is_hacmi', 'guncel_toplam_ciro', 'tl') ?></tr>
            <tr><td>Asgari toplam ciro</td><?= $o('is_hacmi', 'asgari_toplam', 'tl') ?></tr>
            <tr><td>Toplam ciro</td><?= $o('is_hacmi', 'toplam_saglar', 'saglar') ?></tr>
            <tr><td>İşle ilgili ciro katsayısı</td><?= $o('is_hacmi', 'is_katsayi', 'o4') ?></tr>
            <tr><td>Güncellenmiş işle ilgili ciro</td><?= $o('is_hacmi', 'guncel_is_ciro', 'tl') ?></tr>
            <tr><td>Asgari işle ilgili ciro</td><?= $o('is_hacmi', 'asgari_is', 'tl') ?></tr>
            <tr><td>İşle ilgili ciro</td><?= $o('is_hacmi', 'is_saglar', 'saglar') ?></tr>
            <tr class="total"><td>İş hacmi</td><?= $o('is_hacmi', 'is_hacmi_yeterli', 'saglar') ?></tr>
          </tbody>
        </table>
      </div>
      <p class="result-note">Oranlar yuvarlama yapılmadan değerlendirilir (0,7499 &lt; 0,75). Ortak girişimde her ortak kriterleri ayrı ayrı sağlamalıdır. Yapımda iş hacmi sağlanamazsa birbirini izleyen son altı yıla kadar cirolar ortalanabilir (YİİUY 36/4); araç tek tutar alır.</p>
    </div>
    <div data-sonuc="tecil"<?= $gizle('tecil') ?>>
      <div class="table-wrap">
        <table class="tbl">
          <caption class="sr-only">Tecil likiditesi</caption>
          <tbody>
            <tr><td>Likidite oranı</td><?= $o('tecil', 'likidite', 'o4') ?></tr>
            <tr><td>İki hane, yuvarlamasız</td><?= $o('tecil', 'likidite_kesik', 'o2') ?></tr>
            <tr class="total"><td>SGK (2026/15 Genelge)</td><?= $o('tecil', 'sgk_ay', 'ay') ?></tr>
            <tr><td>Vergi dairesi (girdiğiniz eşiklerle)</td><?= $o('tecil', 'gib_ay', 'ay') ?></tr>
          </tbody>
        </table>
      </div>
      <p class="result-note">Süreler azami süredir; idare daha kısa süre verebilir. Likidite oranı tek ölçüt değildir: teminat, borç türü ve tecil yetkisi de rol oynar. 72 aylık plan için <a href="<?= e(path('/araclar/tecil-faizi-hesaplama')) ?>">tecil faizi</a> ve <a href="<?= e(path('/araclar/sgk-borcu-taksitlendirme-hesaplama')) ?>">SGK taksitlendirme</a> araçlarını kullanın.</p>
    </div>
    <div data-sonuc="genel"<?= $gizle('genel') ?>>
      <div class="table-wrap">
        <table class="tbl">
          <caption class="sr-only">Genel finansal oranlar</caption>
          <tbody>
            <tr><td>Cari oran</td><?= $o('genel', 'cari_oran', 'o2') ?></tr>
            <tr><td>Asit-test oranı</td><?= $o('genel', 'asit_test', 'o2') ?></tr>
            <tr><td>Asit-test (gelecek aylara ait giderler hariç)</td><?= $o('genel', 'asit_test_gaag', 'o2') ?></tr>
            <tr><td>Nakit oranı</td><?= $o('genel', 'nakit_orani', 'o2') ?></tr>
            <tr><td>Borç / özkaynak</td><?= $o('genel', 'borc_ozkaynak', 'o2') ?></tr>
            <tr><td>Kaldıraç (yabancı kaynak / aktif)</td><?= $o('genel', 'kaldirac', 'pct') ?></tr>
            <tr><td>Özkaynak / aktif</td><?= $o('genel', 'ozkaynak_aktif', 'pct') ?></tr>
            <tr><td>Stok devir hızı</td><?= $o('genel', 'stok_devir_hizi', 'kez') ?></tr>
            <tr><td>Stok devir süresi</td><?= $o('genel', 'stok_devir_suresi', 'gun') ?></tr>
            <tr><td>Alacak devir hızı</td><?= $o('genel', 'alacak_devir_hizi', 'kez') ?></tr>
            <tr><td>Alacak tahsil süresi</td><?= $o('genel', 'alacak_tahsil_suresi', 'gun') ?></tr>
            <tr><td>Brüt kâr marjı</td><?= $o('genel', 'brut_kar_marji', 'pct') ?></tr>
            <tr><td>Faaliyet kârı</td><?= $o('genel', 'faaliyet_kari', 'tl') ?></tr>
            <tr><td>Faaliyet kâr marjı</td><?= $o('genel', 'faaliyet_kar_marji', 'pct') ?></tr>
            <tr><td>FAVÖK</td><?= $o('genel', 'favok', 'tl') ?></tr>
            <tr><td>FAVÖK marjı</td><?= $o('genel', 'favok_marji', 'pct') ?></tr>
            <tr><td>Net kâr marjı</td><?= $o('genel', 'net_kar_marji', 'pct') ?></tr>
            <tr><td>Özkaynak kârlılığı (ROE)</td><?= $o('genel', 'roe', 'pct') ?></tr>
            <tr><td>Aktif kârlılığı (ROA)</td><?= $o('genel', 'roa', 'pct') ?></tr>
          </tbody>
        </table>
      </div>
      <p class="result-note">Yorum aralıkları sektöre göre değişir ve yasal eşik değildir. Dönem başı tutarı girilmeyen ortalamalarda dönem sonu tutarı kullanılır.</p>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="alert alert-warning"><strong>Bilgilendirme amaçlıdır.</strong> KİK yeterliğini ihale komisyonu, tecil süresini vergi dairesi veya SGK belirler.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(Calculator::PARAMETRELER), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="finansaloran-js"><?= json_encode(['yiufe' => (object) App\Core\Yiufe::all()], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('finansaloran') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/finansaloran.js')) ?>" defer></script>
<?php $this->end(); ?>
