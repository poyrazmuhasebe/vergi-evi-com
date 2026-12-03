<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Vergicezasi\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="vergicezasi-hata"' : '';
$mod = $in['mod'];
$paramNot = $yil . ' tutarları (VUK GT Sıra No: 588): usulsüzlük cezası sermaye şirketlerinde I. derece ' . tl($p['usul']['sermaye'][0], 0)
    . ' TL, II. derece ' . tl($p['usul']['sermaye'][1], 0) . ' TL; 353/1 ve 353/2 ilk tespitte ' . tl($p['cetvel'][0], 0) . ' TL; uzlaşma ve %75 indirim sınırı '
    . tl($p['uzlasma'], 0) . ' TL; diğer vergilerde ' . tl($p['enAz'], 0) . ' TL\'ye ulaşmayan ceza kesilmez; damga vergisinde ceza kâğıt başına en az ' . tl($p['enAzDamga'], 0) . ' TL. 353. maddede 3, 2 ve 6 kat uygulamasında üst sınırların kat sonrası tutara uygulanması kanunda açık değildir; araç bu yorumla hesaplar.';
?>
<div class="tool-layout" data-vergicezasi>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="vergicezasi-hata"' : '' ?>>
    <?= donem_field() ?>
    <?php if ($hata): ?><div class="alert alert-error" id="vergicezasi-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="vergicezasi-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="vc-mod-lbl">Ceza türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="vc-mod-lbl">
        <label><input type="radio" name="mod" value="vz" <?= $mod === 'vz' ? 'checked' : '' ?>><span>Vergi ziyaı</span></label>
        <label><input type="radio" name="mod" value="usul" <?= $mod === 'usul' ? 'checked' : '' ?>><span>Usulsüzlük</span></label>
        <label><input type="radio" name="mod" value="ozel" <?= $mod === 'ozel' ? 'checked' : '' ?>><span>Özel usulsüzlük</span></label>
      </div>
    </fieldset>

    <div data-mod="vz">
      <label class="fld"><span>Ziyaa uğratılan vergi</span>
        <span class="input-suffix"><input type="text" name="vergi" inputmode="decimal" autocomplete="off" value="<?= e($in['vergi']) ?>" placeholder="Örn. 100.000"<?= $inv('vergi') ?>><b>TL</b></span>
        <small>İkmalen, re'sen veya idarece tarh edilen vergi (vergi farkı).</small></label>
      <label class="fld"><span>Fiil</span>
        <select name="fiil">
          <?php foreach (Calculator::FIILLER as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['fiil'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select>
        <small>VUK 359: sahte veya muhteviyatı itibarıyla yanıltıcı belge, defter ve kayıtlarda hesap hileleri gibi kaçakçılık fiilleri.</small></label>
      <label class="check"><input type="checkbox" name="gec" value="1" <?= $in['gec'] === '1' ? 'checked' : '' ?>> Beyanname süresinden sonra, inceleme başlamadan kendiliğimden verildi (ceza %50 uygulanır)</label>
      <label class="check"><input type="checkbox" name="kayitdisi" value="1" <?= $in['kayitdisi'] === '1' ? 'checked' : '' ?>> Mükellefiyet tesis ettirmeden faaliyette bulunuldu (ceza %50 artırılır)</label>
      <label class="check"><input type="checkbox" name="damga" value="1" <?= $in['damga'] === '1' ? 'checked' : '' ?>> Damga vergisi (ceza kâğıt başına en az <?= e(tl($p['enAzDamga'], 0)) ?>&nbsp;TL; tek kâğıt varsayılır)</label>
    </div>

    <div data-mod="usul">
      <label class="fld"><span>Mükellef grubu</span>
        <select name="grup">
          <?php foreach (Calculator::GRUPLAR as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['grup'] === $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select></label>
      <fieldset>
        <legend id="vc-derece-lbl">Usulsüzlük derecesi</legend>
        <div class="seg" role="radiogroup" aria-labelledby="vc-derece-lbl">
          <label><input type="radio" name="derece" value="1" <?= $in['derece'] === '1' ? 'checked' : '' ?>><span>I. derece</span></label>
          <label><input type="radio" name="derece" value="2" <?= $in['derece'] === '2' ? 'checked' : '' ?>><span>II. derece</span></label>
        </div>
        <small class="muted g4-ipucu">I. derece: beyannamenin süresinde verilmemesi, defter tutmama, işe başlamayı bildirmeme gibi. II. derece: bildirimlerin zamanında yapılmaması, şekil ve içerik hataları gibi.</small>
      </fieldset>
      <label class="fld"><span>Aynı takvim yılında aynı nevi usulsüzlük sayısı</span>
        <input type="text" name="adet" inputmode="numeric" autocomplete="off" value="<?= e($in['adet']) ?>"<?= $inv('adet') ?>>
        <small>İlki tam, sonrakilerin her biri için ilk cezanın 1/4'ü kesilir (md. 337).</small></label>
      <label class="check"><input type="checkbox" name="resen" value="1" <?= $in['resen'] === '1' ? 'checked' : '' ?>> Usulsüzlük re'sen takdiri gerektiriyor (ceza 2 kat)</label>
    </div>

    <div data-mod="ozel">
      <label class="fld"><span>Özel usulsüzlük</span>
        <select name="bent">
          <?php foreach (Calculator::BENTLER as $k => $ad): ?><option value="<?= e($k) ?>" <?= $in['bent'] === (string) $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select></label>
      <label class="fld" data-bent="1"><span>Belgeye yazılması gereken tutar (belge başına)</span>
        <span class="input-suffix"><input type="text" name="meblag" inputmode="decimal" autocomplete="off" value="<?= e($in['meblag']) ?>" placeholder="Örn. 250.000"<?= $inv('meblag') ?>><b>TL</b></span>
        <small>Gerçek meblağdan farklı tutar yazılmışsa fark tutarını girin. Farklı tutarlı belgeleri ayrı ayrı hesaplayın.</small></label>
      <div class="fld-row">
        <label class="fld"><span>Belge / tespit sayısı</span>
          <input type="text" name="oadet" inputmode="numeric" autocomplete="off" value="<?= e($in['oadet']) ?>"<?= $inv('oadet') ?>></label>
        <label class="fld" data-bent="12"><span>Takvim yılındaki tespit sırası</span>
          <select name="tespit">
            <?php for ($t = 1; $t <= 6; $t++): ?><option value="<?= $t ?>" <?= $in['tespit'] === (string) $t ? 'selected' : '' ?>><?= $t === 6 ? '6. ve sonraki' : $t . '.' ?> tespit (<?= e(tl($p['cetvel'][$t - 1], 0)) ?>&nbsp;TL)</option><?php endfor; ?>
          </select></label>
      </div>
      <label class="fld" data-bent="12"><span>Durum</span>
        <select name="katsayi">
          <?php foreach (Calculator::KATLAR as $k => $ad): ?><option value="<?= e((string) $k) ?>" <?= $in['katsayi'] === (string) $k ? 'selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
        </select>
        <small>Belgeyi alması gereken kişi belgenin düzenlenmediğini 5 iş günü içinde bildirirse alıcıya ceza kesilmez, düzenleyene 3 kat uygulanır (7524 s.K.).</small></label>
    </div>

    <details class="adv" data-mod="vz usul"<?= $in['tekerrur'] === '1' ? ' open' : '' ?>>
      <summary>Tekerrür</summary>
      <label class="check mt-3"><input type="checkbox" name="tekerrur" value="1" <?= $in['tekerrur'] === '1' ? 'checked' : '' ?>> Tekerrür var (vergi ziyaında 5, usulsüzlükte 2 yıl içinde yeniden ceza)</label>
      <label class="fld"><span>Kesinleşen önceki ceza (en yükseği)</span>
        <span class="input-suffix"><input type="text" name="onceki" inputmode="decimal" autocomplete="off" value="<?= e($in['onceki']) ?>" placeholder="İsteğe bağlı"<?= $inv('onceki') ?>><b>TL</b></span>
        <small>Artırım tutarı bu cezayı aşamaz (md. 339). Boş bırakılırsa sınır uygulanmaz.</small></label>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Cezayı hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>İndirimli ödenecek ceza</span><b data-o="indirimli"><?= $v ? e(tl($v['indirimli'])) . ' TL' : ($hata ? '—' : '0,00 TL') ?></b></div>
    <table class="tbl" id="vc-sonuc">
      <caption class="sr-only">Vergi cezası hesap sonucu</caption>
      <tbody data-o-satirlar>
        <?php foreach ($v ? Calculator::satirlar($v) : [] as [$a, $b, $c]): ?>
          <tr<?= $c ? ' class="' . e($c) . '"' : '' ?>><td><?= e($a) ?></td><td class="r"><?= e($b) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="alert alert-info mt-4">İndirim için ihbarnamenin tebliğinden itibaren 30 gün içinde vergi dairesine başvurulmalı; vergi ve cezanın kalan kısmı vadesinde (ya da teminat gösterilerek vadeden itibaren 3 ay içinde) ödenmeli ve dava açılmamalıdır. Uzlaşma ve indirimden birlikte yararlanılamaz.</div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#vc-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note"><?= e($paramNot) ?> Vergi aslına işleyen gecikme faizini <a href="<?= e(path('/araclar/pismanlik-zammi-hesaplama')) ?>">pişmanlık zammı ve gecikme faizi hesaplama</a> aracıyla bulabilirsiniz.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="vergicezasi-data"><?= json_encode(['P' => $p, 'E' => ['bicim' => Calculator::BICIM_HATA, 'vergi' => Calculator::VERGI_HATA, 'onceki' => Calculator::ONCEKI_HATA, 'adet' => Calculator::ADET_HATA, 'meblag' => Calculator::MEBLAG_HATA, 'secim' => Calculator::SECIM_HATA], 'F' => array_keys(Calculator::FIILLER), 'G' => array_keys(Calculator::GRUPLAR), 'B' => array_map('strval', array_keys(Calculator::BENTLER)), 'K' => array_map('strval', array_keys(Calculator::KATLAR))], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('vergicezasi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/vergicezasi.js')) ?>" defer></script>
<?php $this->end(); ?>
