<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
// İşaretli tutar: negatif değer ve indirim satırları "−" (U+2212) ile; kuruşa yuvarlanmış sıfır işaretsiz ("−0,00" görünmez). JS'deki S() ile aynı.
$sgn = static function (float $n, bool $deduct = false): string {
    $r = round($n, 2) * ($deduct ? -1 : 1);
    return ($r < 0 ? '−' : '') . tl(abs($r)) . ' TL';
};
$out = static fn (string $k, string $pre = ''): string => $v ? $sgn((float) $v[$k], $pre !== '') : '—';
$pct = static fn (float $n): string => '%' . App\Core\Num::format($n);
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="kurumlarvergisi-hata"' : '';
$paramNot = static fn (array $p): string => $p['yil'] . ' hesap dönemi: genel oran %' . App\Core\Num::format($p['genel']) . ', finansal kurumlar, tasarruf finansman ve YİD/KÖİ şirketleri %' . App\Core\Num::format($p['finans'])
    . ', asgari kurumlar vergisi %' . App\Core\Num::format($p['asgari']) . ', ihracat ' . App\Core\Num::format($p['ihracat']) . ' puan, üretim '
    . App\Core\Num::format($p['uretim']) . ' puan, halka arz ' . App\Core\Num::format($p['halkaArz']) . ' puan indirim. Takvim yılı için beyan ve ödeme son günü: ' . $p['sonGun'] . '.' . ($p['uretimNot'] ?? '');
$acik = static fn (array $names): bool => (bool) array_filter($names, static fn (string $k): bool => ($in[$k] ?? '') !== '' || in_array($k, (array) $hataAlan, true));
$kurum = $in['kurum'];
?>
<div class="tool-layout" data-kv>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="kurumlarvergisi-hata"' : '' ?>>
    <label class="fld"><span>Hesap dönemi</span>
      <select name="yil">
        <?php foreach ($yillar as $y): ?><option value="<?= (int) $y ?>" <?= $y === $in['yil'] ? 'selected' : '' ?>><?= (int) $y ?> (beyan Nisan <?= (int) $y + 1 ?>)</option><?php endforeach; ?>
      </select>
    </label>
    <?php if ($hata): ?><div class="alert alert-error" id="kurumlarvergisi-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="kurumlarvergisi-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="kv-sonuc-lbl">Ticari bilanço sonucu</legend>
      <div class="seg" role="radiogroup" aria-labelledby="kv-sonuc-lbl">
        <label><input type="radio" name="sonuc_turu" value="kar" <?= $in['sonuc_turu'] === 'kar' ? 'checked' : '' ?>><span>Kâr</span></label>
        <label><input type="radio" name="sonuc_turu" value="zarar" <?= $in['sonuc_turu'] === 'zarar' ? 'checked' : '' ?>><span>Zarar</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Ticari bilanço kârı / zararı</span>
      <span class="input-suffix"><input type="text" name="ticari" inputmode="decimal" autocomplete="off" value="<?= e($in['ticari']) ?>" placeholder="Örn. 5.000.000,00"<?= $inv('ticari') ?>><b>TL</b></span>
      <small>Zararı da pozitif tutar olarak yazın ve "Zarar" seçeneğini işaretleyin.</small>
    </label>
    <label class="fld"><span>Kanunen kabul edilmeyen giderler (KKEG)</span>
      <span class="input-suffix"><input type="text" name="kkeg" inputmode="decimal" autocomplete="off" value="<?= e($in['kkeg']) ?>" placeholder="0,00"<?= $inv('kkeg') ?>><b>TL</b></span>
    </label>
    <label class="fld"><span>Zarar olsa dahi indirilecek istisna ve indirimler</span>
      <span class="input-suffix"><input type="text" name="zarar_istisna" inputmode="decimal" autocomplete="off" value="<?= e($in['zarar_istisna']) ?>" placeholder="0,00"<?= $inv('zarar_istisna') ?>><b>TL</b></span>
      <small>Ör. yurt içi iştirak kazançları, emisyon primi, taşınmaz ve iştirak hissesi satış kazancı istisnası.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Geçmiş yıl zararları</span>
        <span class="input-suffix"><input type="text" name="gecmis_zarar" inputmode="decimal" autocomplete="off" value="<?= e($in['gecmis_zarar']) ?>" placeholder="0,00"<?= $inv('gecmis_zarar') ?>><b>TL</b></span>
        <small>Son 5 yılın mahsup edilmemiş zararları toplamı.</small></label>
      <label class="fld"><span>Diğer istisna ve indirimler</span>
        <span class="input-suffix"><input type="text" name="diger_indirim" inputmode="decimal" autocomplete="off" value="<?= e($in['diger_indirim']) ?>" placeholder="0,00"<?= $inv('diger_indirim') ?>><b>TL</b></span>
        <small>Kazanç varsa indirilenler: Ar-Ge, bağış, yatırım indirimi vb.</small></label>
    </div>
    <label class="fld"><span>Kurum türü</span>
      <select name="kurum">
        <option value="genel"<?= $kurum === 'genel' ? ' selected' : '' ?>>Genel (%<?= e(App\Core\Num::format($p['genel'])) ?>)</option>
        <option value="finans"<?= $kurum === 'finans' ? ' selected' : '' ?>>Finansal kurum (%<?= e(App\Core\Num::format($p['finans'])) ?>)</option>
        <option value="yid"<?= $kurum === 'yid' ? ' selected' : '' ?>>YİD / KÖİ, tasarruf finansmanı (%<?= e(App\Core\Num::format($p['finans'])) ?>)</option>
      </select>
      <small>Finansal kurum: banka, finansal kiralama, faktoring ve finansman şirketi, ödeme ve elektronik para kuruluşu, yetkili döviz müessesesi, varlık yönetim şirketi, sermaye piyasası kurumu, sigorta, reasürans ve emeklilik şirketi (halka arz indirimi uygulanmaz). YİD / KÖİ, tasarruf finansmanı: %<?= e(App\Core\Num::format($p['finans'])) ?> oranlı, halka arz indirimi uygulanabilen kurumlar; 3996 sayılı Kanun kapsamında yap-işlet-devret ve 6428 sayılı Kanun kapsamında kamu özel iş birliği projelerinde sözleşmenin tarafı olan şirketler (2025 ve sonrası kazançlar) ile 6361 sayılı Kanun kapsamındaki tasarruf finansman şirketleri.</small>
    </label>
    <details class="adv"<?= $acik(['ihracat', 'uretim']) || $in['halka_arz'] === '1' ? ' open' : '' ?>>
      <summary>İndirimli oranlar</summary>
      <div class="fld-row mt-3">
        <label class="fld"><span>İhracat kazancı (<span data-o-ip><?= e(App\Core\Num::format($p['ihracat'])) ?></span> puan)</span>
          <span class="input-suffix"><input type="text" name="ihracat" inputmode="decimal" autocomplete="off" value="<?= e($in['ihracat']) ?>" placeholder="0,00"<?= $inv('ihracat') ?>><b>TL</b></span>
          <small>Matrah içindeki münhasıran ihracat kazancı: matrah × (ihracat kazancı ÷ ticari bilanço kârı). 2027'den itibaren kendi ürettiğiniz malların ihracat kazancı bu alana değil, üretim alanına yazılır.</small></label>
        <label class="fld"><span>Üretim kazancı (<span data-o-up><?= e(App\Core\Num::format($p['uretim'])) ?></span> puan)</span>
          <span class="input-suffix"><input type="text" name="uretim" inputmode="decimal" autocomplete="off" value="<?= e($in['uretim']) ?>" placeholder="0,00"<?= $inv('uretim') ?>><b>TL</b></span>
          <small>Matrah içindeki üretim payı: matrah × (üretim kazancı ÷ ticari bilanço kârı), en fazla üretim kazancı kadar. Sanayi sicil belgeli fiilî üretimden (2027'den itibaren zirai üretim de); 2026'ya kadar ihracata isabet eden kısım hariç, 2027'den itibaren dahil.</small></label>
      </div>
      <p class="muted mt-3">2027 ve sonrası: üretim kazancına 12,5 puan indirim uygulanır (genel oranda %12,5; halka arz indirimiyle %10,5). %30 oranlı kurumlarda oran netleşmediği için üretim kazancı hesaplanmaz.</p>
      <label class="check"><input type="checkbox" name="halka_arz" value="1" <?= $in['halka_arz'] === '1' ? 'checked' : '' ?>> Payları ilk kez halka arz edildi (5 dönem, 2 puan indirim)</label>
    </details>
    <details class="adv"<?= $acik(['asgari_dus']) || $in['asgari_muaf'] === '1' || $in['zarar_asgari'] === '0' ? ' open' : '' ?>>
      <summary>Asgari kurumlar vergisi</summary>
      <label class="check mt-3"><input type="checkbox" name="asgari_muaf" value="1" <?= $in['asgari_muaf'] === '1' ? 'checked' : '' ?>> Asgari vergi uygulanmaz (faaliyete başlanan ilk 3 hesap dönemi, hasılat esaslı kazanç, muaf kurum vb.)</label>
      <input type="hidden" name="zarar_asgari" value="0">
      <label class="check mt-3"><input type="checkbox" name="zarar_asgari" value="1" <?= $in['zarar_asgari'] !== '0' ? 'checked' : '' ?>> Geçmiş yıl zararını asgari matrahtan düş (Danıştay iptal kararı)</label>
      <small class="muted">Danıştay 3. Daire 25.11.2025 tarihli, E.2024/5700 K.2025/4831 sayılı kararla tebliğin zararın düşülmemesine ilişkin kısımlarını iptal etti; düşülen tutar bu dönem mahsup edilen zararla sınırlıdır. İşareti kaldırırsanız tebliğ görüşü (zarar düşülmez) uygulanır.</small>
      <label class="fld mt-3"><span>Asgari matrahtan düşülebilecek tutarlar</span>
        <span class="input-suffix"><input type="text" name="asgari_dus" inputmode="decimal" autocomplete="off" value="<?= e($in['asgari_dus']) ?>" placeholder="0,00"<?= $inv('asgari_dus') ?>><b>TL</b></span>
        <small>Ör. yurt içi iştirak kazançları, emisyon primi, teknokent ve Ar-Ge kazançları, yurt dışı kaynaklı istisnalar (KVK 5/1-b, c, h vb.) gibi KVK 32/C'de sayılan istisna ve indirimler.</small></label>
    </details>
    <div class="fld-row mt-3">
      <label class="fld"><span>Mahsup edilecek geçici vergi</span>
        <span class="input-suffix"><input type="text" name="gecici" inputmode="decimal" autocomplete="off" value="<?= e($in['gecici']) ?>" placeholder="0,00"<?= $inv('gecici') ?>><b>TL</b></span></label>
      <label class="fld"><span>Mahsup edilecek stopajlar</span>
        <span class="input-suffix"><input type="text" name="stopaj" inputmode="decimal" autocomplete="off" value="<?= e($in['stopaj']) ?>" placeholder="0,00"<?= $inv('stopaj') ?>><b>TL</b></span></label>
    </div>
    <button class="btn btn-primary btn-block mt-4" type="submit">Kurumlar vergisini hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ödenecek kurumlar vergisi</span><b data-o="odenecek"><?= $out('odenecek') ?></b></div>
    <table class="tbl" id="kv-sonuc">
      <caption class="sr-only">Kurumlar vergisi hesaplama sonucu</caption>
      <tbody>
        <tr><td>Kurum kazancı (ticari sonuç + KKEG)</td><td class="r" data-o="kurumKazanci"><?= $out('kurumKazanci') ?></td></tr>
        <tr><td>Zarar olsa dahi indirilecekler</td><td class="r" data-o="zararIstisna"><?= $out('zararIstisna', '−') ?></td></tr>
        <tr><td>Mahsup edilen geçmiş yıl zararı</td><td class="r" data-o="gecmisZarar"><?= $out('gecmisZarar', '−') ?></td></tr>
        <tr><td>Diğer istisna ve indirimler</td><td class="r" data-o="digerIndirim"><?= $out('digerIndirim', '−') ?></td></tr>
        <tr class="total"><td>Kurumlar vergisi matrahı</td><td class="r" data-o="matrah"><?= $out('matrah') ?></td></tr>
        <tr><td>Vergi (<span data-o-oran><?= e($pct($v ? $v['oran'] : ($kurum === 'genel' ? $p['genel'] : $p['finans']))) ?></span>)</td><td class="r" data-o="genelVergi"><?= $out('genelVergi') ?></td></tr>
        <tr><td>İndirimli oran nedeniyle alınmayan vergi</td><td class="r" data-o="vazgecilen"><?= $out('vazgecilen', '−') ?></td></tr>
        <tr><td>Hesaplanan kurumlar vergisi</td><td class="r" data-o="hesaplanan"><?= $out('hesaplanan') ?></td></tr>
        <tr><td>Asgari matrahtan düşülen geçmiş yıl zararı</td><td class="r" data-o="asgariZarar"><?= $out('asgariZarar', '−') ?></td></tr>
        <tr><td>Asgari vergi matrahı</td><td class="r" data-o="asgariMatrah"><?= $out('asgariMatrah') ?></td></tr>
        <tr><td>Asgari kurumlar vergisi (alınmayan vergi düşülmüş)</td><td class="r" data-o="asgariNet"><?= $out('asgariNet') ?></td></tr>
        <tr><td>Asgari vergi nedeniyle eklenen fark</td><td class="r" data-o="asgariFark"><?= $out('asgariFark') ?></td></tr>
        <tr class="total"><td>Tahakkuk eden kurumlar vergisi</td><td class="r" data-o="tahakkuk"><?= $out('tahakkuk') ?></td></tr>
        <tr><td>Mahsup edilen geçici vergi ve stopaj</td><td class="r" data-o="mahsup"><?= $out('mahsup', '−') ?></td></tr>
        <tr class="total"><td>Ödenecek kurumlar vergisi</td><td class="r" data-o="odenecek2"><?= $out('odenecek') ?></td></tr>
        <tr><td>İade veya mahsup edilecek</td><td class="r" data-o="iade"><?= $out('iade') ?></td></tr>
        <tr><td>Efektif oran (tahakkuk ÷ matrah)</td><td class="r" data-o="efektif"><?= $v ? e('%' . tl($v['efektif'])) : '—' ?></td></tr>
      </tbody>
    </table>
    <ul class="result-note" data-o-notlar <?= $v && $v['notlar'] ? '' : 'hidden' ?>>
      <?php foreach ($v['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#kv-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o-param><?= e($paramNot($p)) ?></p>
    <p class="result-note">Asgari vergide geçmiş yıl zararı varsayılan olarak düşülür (Danıştay 3. Daire 25.11.2025, E.2024/5700 K.2025/4831 iptal kararı; tebliğ henüz düzeltilmedi). GİB 2025 kurumlar vergisi beyanname programı da geçmiş yıl zararını asgari matrahtan düşmektedir (01.04.2026 ek duyurusu). Eski teşvik belgelerinde yatırıma katkı tutarı kullanımından kaynaklanan ve asgari vergiden düşülen vergi (KVK md. 32/C-3) hesaplanmaz. Beyanname öncesi sonucu mali müşavirinizle kontrol edin.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="kv-params"><?= json_encode($paramlar, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('kurumlarvergisi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/kurumlarvergisi.js')) ?>" defer></script>
<?php $this->end(); ?>
