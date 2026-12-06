<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$o = static fn (string $k, string $suf = ' TL'): string => $sonuc ? tl($sonuc[$k]) . $suf : '—';
// Erişilebilirlik: sunucu hatasında hatalı alan işaretlenir ve hata mesajına bağlanır.
$hataAlan = $hataAlan ?? null;
// $hataAlan tek alan adı ya da iki alanı birden ilgilendiren hatalarda alan adı dizisidir.
$inv = static fn (string $n): string => $hata && in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="borclanma-hata"' : '';
$pc = static fn (float $v): string => str_replace('.', ',', (string) $v);
// Türe göre gün alanı etiketi ve yardım metni (JS aynı veriyi #borclanma-js bloğundan okur).
$gunMetin = [
    'dogum' => ['Her doğum için gün', 'Doğum başına en fazla 720 gün (2 yıl).'],
    'askerlik' => ['Askerlik süresi (gün)', 'Terhis belgesindeki fiilî süre (gün).'],
    'yurtdisi' => ['Yurt dışı süre (gün)', 'Yabancı sigorta kurumu belgesindeki sigortalılık, araya/sona düşen işsizlik (her biri en çok 1 yıl) ve ev kadınlığı süreleri (18 yaşından sonra).'],
    'doktora' => ['Doktora / uzmanlık süresi (gün)', 'Sigortasız geçen normal öğrenim süresi; kabul edilecek süreyi SGK belirler.'],
    'avukatlik' => ['Staj süresi (gün)', 'Sigortasız geçen avukatlık stajı; staj süresi 1 yıldır (en çok 360 gün).'],
    'kismi' => ['Eksik kalan süre (gün)', 'Kısmi süreli çalışmada ay içinde eksik kalan günlerin toplamı.'],
    'diger' => ['Borçlanılacak süre (gün)', 'Grev, lokavt, beraatle sonuçlanan tutukluluk, aylıksız izin, fahrî asistanlık gibi md. 41 süreleri.'],
];
$tur = $in['tur'];
$odemeAy = $sonuc ? (int) $sonuc['odemeSuresiAy'] : null;
?>
<div class="tool-layout arac-borclanma" data-borclanma data-alt="<?= e((string) $p['alt']) ?>" data-ust="<?= e((string) $p['ust']) ?>" data-oran-dogum="<?= e((string) $p['oran']) ?>" data-oran-askerlik="<?= e((string) $p['oranAsk']) ?>" data-oran-yurtdisi="<?= e((string) $p['oranYd']) ?>" data-oran-gss="<?= e((string) $p['oranGss']) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="borclanma-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="borclanma-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="borclanma-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Borçlanma türü</span>
      <select name="tur"<?= $inv('tur') ?>>
        <?php foreach (App\Tools\Borclanma\Calculator::TURLER as $k => $ad): ?><option value="<?= e($k) ?>" <?= $tur === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select>
      <small>Yurt dışı borçlanması 3201 sayılı Kanuna, diğerleri 5510 sayılı Kanun md. 41'e göredir.</small></label>
    <div class="fld-row">
      <label class="fld" data-dogum-only><span>Doğum sayısı</span>
        <select name="dogum"<?= $inv('dogum') ?>>
          <?php for ($i = 1; $i <= 3; $i++): ?><option value="<?= $i ?>" <?= $in['dogum'] === (string) $i ? 'selected' : '' ?>><?= $i ?></option><?php endfor; ?>
        </select>
        <small>En fazla 3 doğum borçlanılabilir.</small></label>
      <label class="fld"><span data-gun-label><?= e($gunMetin[$tur][0]) ?></span>
        <input type="number" name="gun" min="1" max="18000" step="1" inputmode="numeric" value="<?= e($in['gun']) ?>" placeholder="Örn. 720" aria-required="true"<?= $inv('gun') ?>>
        <small data-gun-help><?= e($gunMetin[$tur][1]) ?></small></label>
    </div>
    <label class="check" data-kismi-only<?= $tur === 'kismi' ? '' : ' hidden' ?>><input type="checkbox" name="gss" value="1" <?= $in['gss'] === '1' ? 'checked' : '' ?>><span>Eksik süreler için genel sağlık sigortası primi ödendi (oran %<?= e($pc($p['oranGss'])) ?>)</span></label>
    <fieldset>
      <legend id="borclanma-ktip-lbl">Günlük kazanç</legend>
      <div class="seg" role="radiogroup" aria-labelledby="borclanma-ktip-lbl"<?= $inv('ktip') ?>>
        <label><input type="radio" name="ktip" value="asgari" <?= $in['ktip'] === 'asgari' ? 'checked' : '' ?>><span>Alt sınır (asgari)</span></label>
        <label><input type="radio" name="ktip" value="ozel" <?= $in['ktip'] === 'ozel' ? 'checked' : '' ?>><span>Kendim belirleyeyim</span></label>
      </div>
    </fieldset>
    <label class="fld"><span>Seçilen günlük kazanç</span>
      <span class="input-suffix"><input type="text" name="kazanc" inputmode="decimal" autocomplete="off" value="<?= e($in['kazanc']) ?>" placeholder="<?= e(tl($p['alt'])) ?>"<?= $in['ktip'] === 'ozel' ? ' aria-required="true"' : '' ?><?= $inv('kazanc') ?>><b>TL</b></span>
      <small>Yalnızca "Kendim belirleyeyim" seçiliyse kullanılır. Alt sınır <?= e(tl($p['alt'])) ?>&nbsp;TL, üst sınır <?= e(tl($p['ust'])) ?>&nbsp;TL.</small>
    </label>
    <details class="adv">
      <summary>Prim oranı</summary>
      <label class="fld mt-3"><span>Borçlanma prim oranı</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Boş: türe göre varsayılan"<?= $inv('oran') ?>><b>%</b></span>
        <small>Boş bırakılırsa türe göre varsayılan uygulanır: doğumda %<?= e($pc($p['oran'])) ?>, yurt dışında %<?= e($pc($p['oranYd'])) ?>, kısmi süreli çalışmada GSS primi ödenmiş süre için %<?= e($pc($p['oranGss'])) ?>, askerlik ve diğer türlerde %<?= e($pc($p['oranAsk'])) ?>. Oranlar mevzuat değiştiğinde güncellenir.</small></label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Borçlanma tutarını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ödenecek borçlanma tutarı</span><b data-o="toplam"><?= $o('toplam') ?></b></div>
    <table class="tbl" id="borclanma-sonuc">
      <caption class="sr-only">Borçlanma hesabı</caption>
      <tbody>
        <tr><td>Borçlanılan gün</td><td class="r" data-o="toplamGun"><?= $sonuc ? e(number_format($sonuc['toplamGun'], 0, ',', '.')) . ' gün' : '—' ?></td></tr>
        <tr><td>Günlük kazanç</td><td class="r" data-o="gunlukKazanc"><?= $o('gunlukKazanc') ?></td></tr>
        <tr><td>Prim oranı</td><td class="r" data-o="oran"><?= $sonuc ? '%' . e(str_replace('.', ',', (string) $sonuc['oran'])) : '—' ?></td></tr>
        <tr><td>Günlük prim</td><td class="r" data-o="gunlukPrim"><?= $o('gunlukPrim') ?></td></tr>
        <tr><td>30 günlük karşılık</td><td class="r" data-o="aylikPrim"><?= $o('aylikPrim') ?></td></tr>
        <tr class="total"><td>Toplam borçlanma tutarı</td><td class="r" data-o="toplam2"><?= $o('toplam') ?></td></tr>
        <tr><td>Ödeme süresi (tebliğden itibaren)</td><td class="r" data-o="odemeSuresiAy"><?= $odemeAy !== null ? e((string) $odemeAy) . ' ay' : '—' ?></td></tr>
      </tbody>
    </table>
    <table class="tbl mt-4">
      <caption class="sr-only">Aynı gün sayısı için alt ve üst sınır</caption>
      <tbody>
        <tr><td>Alt sınırdan (en düşük tutar)</td><td class="r" data-o="asgariToplam"><?= $o('asgariToplam') ?></td></tr>
        <tr><td>Üst sınırdan (en yüksek tutar)</td><td class="r" data-o="azamiToplam"><?= $o('azamiToplam') ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info mt-4" data-yurtdisi-not<?= $tur === 'yurtdisi' ? '' : ' hidden' ?>>Yurt dışı borçlanmasında tutar tebliğden itibaren <?= e((string) (int) App\Tools\Borclanma\Calculator::odemeSuresi('yurtdisi')) ?> ay içinde ödenir (3201 s.K. md. 4). Borçlanılan süreler 4/b (Bağ-Kur) kapsamında sayılır; aylık bağlanması için Türkiye'ye kesin dönüş ve yazılı talep gerekir (3201 s.K. md. 5–6).</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#borclanma-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($p['yil']) ?> parametreleri: günlük kazanç alt sınırı <?= e(tl($p['alt'])) ?>&nbsp;TL (brüt asgari ücret / 30), üst sınırı <?= e(tl($p['ust'])) ?>&nbsp;TL, prim oranı doğumda %<?= e($pc($p['oran'])) ?>, askerlik ve diğer md. 41 türlerinde %<?= e($pc($p['oranAsk'])) ?> (01.01.2026 ve sonrası başvurular), yurt dışında %<?= e($pc($p['oranYd'])) ?>, kısmi süreli çalışmada GSS primi ödenmiş süre için %<?= e($pc($p['oranGss'])) ?>. Formül: gün × günlük kazanç × oran. Kesin tutar SGK'nın tebliğ ettiği borçlanma yazısındaki tutardır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="borclanma-js"><?= json_encode(['gun' => $gunMetin, 'sinir' => App\Tools\Borclanma\Calculator::GUN_SINIRI, 'odeme' => ['genel' => App\Tools\Borclanma\Calculator::odemeSuresi('dogum'), 'yurtdisi' => App\Tools\Borclanma\Calculator::odemeSuresi('yurtdisi')]], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('borclanma') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/borclanma.js')) ?>" defer></script>
<?php $this->end(); ?>
