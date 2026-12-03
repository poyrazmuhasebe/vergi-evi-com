<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$kontrol = preg_match('/^\d{4}-\d{2}-\d{2}$/', $p['kontrol']) ? substr($p['kontrol'], 8, 2) . '.' . substr($p['kontrol'], 5, 2) . '.' . substr($p['kontrol'], 0, 4) : $p['kontrol'];
$fark = static fn (float $v): string => $v >= 0 ? tl($v) . ' TL daha az' : tl(-$v) . ' TL daha fazla';
$sen = $p['senaryolar'][$in['senaryo']] ?? null;
$satir = App\Tools\Yapilandirma\Calculator::SATIR;
$virgul = static fn (float|int $v): string => str_replace('.', ',', (string) $v);
// Erişilebilirlik: sunucu hatasında hatalı alan (tool.php/Calculator mesajına göre) işaretlenir ve hata mesajına bağlanır.
$hataAlan = null;
if ($hata) {
    $nan = static fn (string $s): bool => ($x = App\Core\Num::parse($s === '' ? '0' : $s)) === null || is_nan($x);
    $doluSatir = array_values(array_filter(range(1, $satir), static fn (int $i): bool => $in["t{$i}"] !== '' || $in["k{$i}"] !== ''));
    $ilkSatir = static function (callable $kosul) use ($doluSatir): ?int {
        foreach ($doluSatir as $i) {
            if ($kosul($i)) {
                return $i;
            }
        }
        return null;
    };
    if (str_starts_with($hata, 'Geçerli bir senaryo')) {
        $hataAlan = 'senaryo';
    } elseif (preg_match('/^(\d+)\. taksit seçeneği/u', $hata, $hm)) {
        // Taksit sayısı ve katsayı birlikte istenir: eksik/geçersiz olan(lar)ın hepsi işaretlenir.
        $hataAlan = array_keys(array_filter(['t' . $hm[1] => !preg_match('/^\d{1,3}$/', $in['t' . $hm[1]] ?? ''), 'k' . $hm[1] => ($in['k' . $hm[1]] ?? '') === '']));
    } elseif (str_starts_with($hata, 'Tutar ve oranları')) {
        // Biçim hatası: sayı olmayan tüm alanlar (ana alanlar ve dolu satırların katsayıları) işaretlenir; betikle aynı.
        $hataAlan = array_merge(
            array_values(array_filter(['asil', 'fer', 'guncelleme', 'pesin'], static fn (string $k): bool => $nan($in[$k]))),
            array_map(static fn (int $i): string => 'k' . $i, array_values(array_filter($doluSatir, static fn (int $i): bool => $in["k{$i}"] !== '' && $nan($in["k{$i}"])))),
        );
    } elseif (str_starts_with($hata, 'Taksit sayısı')) {
        $i = $ilkSatir(static fn (int $i): bool => (int) $in["t{$i}"] < 2 || (int) $in["t{$i}"] > 120);
        $hataAlan = $i !== null ? 't' . $i : null;
    } elseif (str_starts_with($hata, 'Taksit katsayısı')) {
        $i = $ilkSatir(static fn (int $i): bool => !(($x = App\Core\Num::parse($in["k{$i}"])) >= 1 && $x <= 10));
        $hataAlan = $i !== null ? 'k' . $i : null;
    } else {
        $hataAlan = match (true) {
            str_starts_with($hata, 'Asıl borç') => 'asil',
            str_starts_with($hata, 'Mevcut gecikme') => 'fer',
            str_starts_with($hata, 'Yİ-ÜFE güncelleme') => 'guncelleme',
            str_starts_with($hata, 'Peşin indirim') => 'pesin',
            default => null,
        };
    }
}
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="yapilandirma-hata"' : '';
?>
<div class="yap-tool">
<?php if ($p['yururlukte'] && $p['kanun'] !== ''): ?>
  <div class="alert alert-info" role="note">Yürürlükteki düzenleme: <strong><?= e($p['kanun']) ?></strong>. Güncelleme oranını ve katsayıları kanunun ve uygulama tebliğinin tablolarından girin.</div>
<?php else: ?>
  <div class="alert alert-warning" role="note"><strong>Şu an başvurusu açık bir yapılandırma kanunu yoktur</strong> (son kontrol: <?= e($kontrol) ?>). Araç, geçmiş kanunların (7440 ve 7326 sayılı Kanunlar) katsayılarıyla senaryo hesabı yapar; yeni bir kanun çıktığında "Kendi değerlerim" seçeneğiyle kanundaki değerleri girebilirsiniz.</div>
<?php endif; ?>
</div>
<div class="tool-layout" data-yap>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="yapilandirma-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="yapilandirma-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="yapilandirma-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Senaryo</span>
      <select name="senaryo"<?= $inv('senaryo') ?>>
        <?php foreach ($p['senaryolar'] as $k => $s): ?>
          <option value="<?= e((string) $k) ?>" <?= $in['senaryo'] === (string) $k ? 'selected' : '' ?>><?= e($s['ad']) ?><?= $s['aralik'] !== '' ? ' — ' . e($s['aralik']) . ' taksit' : '' ?></option>
        <?php endforeach; ?>
        <option value="ozel" <?= $in['senaryo'] === 'ozel' ? 'selected' : '' ?>>Kendi değerlerim</option>
      </select>
      <small>Hazır senaryoda peşin indirim ve taksit katsayıları kanundan gelir. Değerleri değiştirmek için "Kendi değerlerim"i seçin.</small></label>
    <div class="fld-row">
      <label class="fld"><span>Asıl borç</span>
        <span class="input-suffix"><input type="text" name="asil" inputmode="decimal" autocomplete="off" value="<?= e($in['asil']) ?>" placeholder="Örn. 100.000,00" required<?= $inv('asil') ?>><b>TL</b></span>
        <small>Vergi aslı veya prim aslı.</small></label>
      <label class="fld"><span>Bugünkü gecikme zammı / faizi</span>
        <span class="input-suffix"><input type="text" name="fer" inputmode="decimal" autocomplete="off" value="<?= e($in['fer']) ?>" placeholder="Örn. 45.000,00"<?= $inv('fer') ?>><b>TL</b></span>
        <small>Yapılandırmasız durumla karşılaştırma için.</small></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Yİ-ÜFE güncelleme oranı</span>
        <span class="input-suffix"><input type="text" name="guncelleme" inputmode="decimal" autocomplete="off" value="<?= e($in['guncelleme']) ?>" placeholder="Örn. 30"<?= $inv('guncelleme') ?>><b>%</b></span>
        <small>Vade tarihinden kanunun yayımına kadar Yİ-ÜFE değişimi.</small></label>
      <label class="fld"><span>Peşin ödeme indirimi</span>
        <span class="input-suffix"><input type="text" name="pesin" inputmode="decimal" autocomplete="off" value="<?= e($in['pesin']) ?>" data-sen<?= $inv('pesin') ?>><b>%</b></span></label>
    </div>
    <fieldset>
      <legend>Peşin indirim uygulanan tutar</legend>
      <div class="seg" role="radiogroup">
        <label><input type="radio" name="baz" value="guncelleme" data-sen <?= $in['baz'] === 'guncelleme' ? 'checked' : '' ?>><span>Yİ-ÜFE tutarı</span></label>
        <label><input type="radio" name="baz" value="toplam" data-sen <?= $in['baz'] === 'toplam' ? 'checked' : '' ?>><span>Yapılandırılmış toplam</span></label>
      </div>
    </fieldset>
    <details class="adv" open>
      <summary>Taksit seçenekleri ve katsayılar</summary>
      <?php for ($i = 1; $i <= $satir; $i++): ?>
      <div class="fld-row mt-3">
        <label class="fld"><span><?= $i ?>. seçenek: taksit sayısı</span><input type="number" name="t<?= $i ?>" min="2" max="120" step="1" value="<?= e($in["t{$i}"]) ?>" data-sen<?= $inv('t' . $i) ?>></label>
        <label class="fld"><span>Katsayı</span><input type="text" name="k<?= $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in["k{$i}"]) ?>" placeholder="Örn. 1,09" data-sen<?= $inv('k' . $i) ?>></label>
      </div>
      <?php endfor; ?>
      <small class="muted">Kullanmadığınız seçeneği boş bırakın.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Senaryoyu hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Peşin ödenecek tutar</span><b data-o="pesin"><?= $sonuc ? tl($sonuc['pesin']) . ' TL' : '—' ?></b></div>
    <table class="tbl" id="yap-ozet">
      <caption class="sr-only">Yapılandırma özeti</caption>
      <tbody>
        <tr><td>Yapılandırmasız borç (asıl + gecikme zammı)</td><td class="r" data-o="mevcut"><?= $sonuc ? tl($sonuc['mevcut']) . ' TL' : '—' ?></td></tr>
        <tr><td>Yİ-ÜFE güncelleme tutarı</td><td class="r" data-o="guncelleme"><?= $sonuc ? tl($sonuc['guncelleme']) . ' TL' : '—' ?></td></tr>
        <tr><td>Yapılandırılmış tutar</td><td class="r" data-o="yapilandirilmis"><?= $sonuc ? tl($sonuc['yapilandirilmis']) . ' TL' : '—' ?></td></tr>
        <tr><td>Peşin ödeme indirimi</td><td class="r" data-o="pesinIndirim"><?= $sonuc ? tl($sonuc['pesinIndirim']) . ' TL' : '—' ?></td></tr>
        <tr class="total"><td>Peşin ödemede fark</td><td class="r" data-o="pesinFark"><?= $sonuc ? e($fark($sonuc['pesinFark'])) : '—' ?></td></tr>
        <tr data-iki-row <?= $sonuc && $sonuc['iki'] !== null ? '' : 'hidden' ?>><td>İlk iki taksit süresinde tamamı ödenirse</td><td class="r" data-o="iki"><?= $sonuc && $sonuc['iki'] !== null ? tl($sonuc['iki']) . ' TL (' . e($fark($sonuc['ikiFark'])) . ')' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="table-wrap mt-4">
      <table class="tbl" id="yap-taksit">
        <caption class="sr-only">Taksit seçenekleri</caption>
        <thead><tr><th scope="col">Taksit</th><th scope="col" class="r">Katsayı</th><th scope="col" class="r">Toplam</th><th scope="col" class="r">Taksit tutarı</th><th scope="col" class="r">Yapılandırmasız duruma göre</th></tr></thead>
        <tbody data-sec>
          <?php foreach ($sonuc['secenekler'] ?? [] as $s): ?>
            <tr><td><?= (int) $s['n'] ?></td><td class="r"><?= e($virgul($s['katsayi'])) ?></td><td class="r"><?= tl($s['toplam']) ?></td><td class="r"><?= tl($s['taksit']) ?></td><td class="r"><?= e($fark($s['fark'])) ?></td></tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#yap-taksit">Tabloyu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-sen-note><?= $sen ? e($sen['ad'] . ': taksitler ' . $sen['aralik'] . ' ödenir; peşin ödemede indirim oranı %' . $virgul($sen['pesin']) . '.') : 'Kendi girdiğiniz oran ve katsayılar kullanılıyor.' ?></p>
    <p class="result-note" data-iki-note <?= $sonuc && $sonuc['iki'] !== null ? '' : 'hidden' ?>>İlk iki taksit satırı: 7326 sayılı Kanun'a göre ilk taksit süresinde ödenip kalanın tamamı ikinci taksit süresinde ödenirse Yİ-ÜFE tutarından ayrıca %50 indirim yapılır. Bu tutara taksit katsayısı uygulanmaz (7326 s.K. md. 9/3-b: tamamının ilk iki taksit süresinde ödenmesi hâlinde katsayı uygulanmaz).</p>
    <p class="result-note">Formül: yapılandırılmış tutar = asıl × (1 + Yİ-ÜFE oranı); taksitli toplam = yapılandırılmış tutar × katsayı; taksit = toplam / taksit sayısı. Senaryo hesabıdır; kesin tutarları vergi dairesi veya SGK hesaplar.</p>
  </section>
</div>
<script type="application/json" id="yap-senaryolar"><?= json_encode($p['senaryolar'], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="yapilandirma-js"><?= json_encode(['SATIR' => (int) $satir], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?= App\Core\Formul\Arac::istemciBlogu('yapilandirma') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/yapilandirma.js')) ?>" defer></script>
<?php $this->end(); ?>
