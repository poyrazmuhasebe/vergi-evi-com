<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Yasalfaiz\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$pct = static fn (float $n): string => '%' . Num::format($n, 4);
$dmy = static fn (string $iso): string => Calculator::dmy($iso);
$turAd = [
    'kanuni' => 'Kanuni (yasal) faiz',
    'ticari' => 'Ticari temerrüt faizi (avans)',
    'ttk1530' => 'TTK 1530 geç ödeme faizi',
    'sabit' => 'Sabit oran',
];
$yontemAd = ['kanun' => 'kanuni 6 aylık kural', 'tcmb' => 'TCMB değişiklik tarihleri'];
$turMetin = static function (?array $s) use ($turAd, $yontemAd): string {
    if (!$s) {
        return '—';
    }
    return $turAd[$s['tur']] . ($s['tur'] === 'ticari' ? ' — ' . $yontemAd[$s['yontem']] : '');
};
// Erişilebilirlik: sunucu hatasında hatalı alan(lar) işaretlenir ve hata mesajına bağlanır. Radyo grubunda işaret role="radiogroup" kapsayıcısına konur.
$inv = static fn (string $n): string => $hata && in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="yasalfaiz-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$sonYasal = $p['yasal'][count($p['yasal']) - 1];
$sonAvans = $p['avans'][count($p['avans']) - 1];
$ttkSon = array_key_last($p['ttk']);
$satir = static function (array $r, string $tur) use ($pct): string {
    return $pct($r['oran']) . ($r['tahmini'] ? ' *' : '') . ($tur === 'ticari' && $r['kaynak'] === 'kanuni' ? ' (kanuni)' : '');
};
?>
<div class="tool-layout" data-yasalfaiz data-bugun="<?= e($today) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="yasalfaiz-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="yasalfaiz-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="yasalfaiz-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="yf-tur-lbl">Faiz türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="yf-tur-lbl"<?= $inv('tur') ?>>
        <label><input type="radio" name="tur" value="kanuni"<?= $chk('tur', 'kanuni') ?>><span>Kanuni faiz</span></label>
        <label><input type="radio" name="tur" value="ticari"<?= $chk('tur', 'ticari') ?>><span>Ticari temerrüt</span></label>
        <label><input type="radio" name="tur" value="ttk1530"<?= $chk('tur', 'ttk1530') ?>><span>TTK 1530</span></label>
        <label><input type="radio" name="tur" value="sabit"<?= $chk('tur', 'sabit') ?>><span>Sabit oran</span></label>
      </div>
      <small class="muted g4-ipucu">Kanuni faiz: 3095 md. 1 · Ticari temerrüt: md. 2/2, TCMB avans oranı · TTK 1530: ticari mal ve hizmet tedarikinde geç ödeme · Sabit oran: sözleşmede kararlaştırılan oran.</small>
    </fieldset>
    <fieldset data-only="ticari">
      <legend id="yf-yontem-lbl">Ticari temerrüt faizinde oran uygulaması</legend>
      <div class="seg" role="radiogroup" aria-labelledby="yf-yontem-lbl"<?= $inv('yontem') ?>>
        <label><input type="radio" name="yontem" value="kanun"<?= $chk('yontem', 'kanun') ?>><span>Kanuni 6 aylık kural</span></label>
        <label><input type="radio" name="yontem" value="tcmb"<?= $chk('yontem', 'tcmb') ?>><span>TCMB değişiklik tarihlerine göre</span></label>
      </div>
      <small class="muted g4-ipucu">Kanun kuralı: önceki yılın 31 Aralık avans oranı; 30 Haziran'daki oran 5 puan veya daha çok farklıysa yılın ikinci yarısında o oran. Bazı kurumlar ve bilirkişi raporları oranı TCMB'nin her değişiklik tarihinden itibaren uygular.</small>
    </fieldset>
    <label class="fld" data-only="sabit"><span>Yıllık faiz oranı</span>
      <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Örn. 45"<?= $inv('oran') ?>><b>%</b></span>
      <small>Yalnızca "Sabit oran" seçiliyse kullanılır; sözleşmedeki yıllık oranı girin.</small>
    </label>
    <label class="fld"><span>Anapara (asıl alacak)</span>
      <span class="input-suffix"><input type="text" name="anapara" inputmode="decimal" autocomplete="off" value="<?= e($in['anapara']) ?>" placeholder="Örn. 100.000,00" aria-required="true"<?= $inv('anapara') ?>><b>TL</b></span>
      <small>Faiz yalnızca anaparaya işler; işlemiş faiz anaparaya eklenmez (3095 md. 3).</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Faiz başlangıç (temerrüt) tarihi</span><input type="date" name="baslangic" min="1900-01-01" max="2100-12-31" value="<?= e($in['baslangic']) ?>" aria-required="true"<?= $inv('baslangic') ?>></label>
      <label class="fld"><span>Bitiş (ödeme / hesap) tarihi</span><input type="date" name="bitis" min="1900-01-01" max="2100-12-31" value="<?= e($in['bitis']) ?>" aria-required="true"<?= $inv('bitis') ?>></label>
    </div>
    <fieldset>
      <legend id="yf-gun-lbl">Gün sayımı</legend>
      <div class="seg" role="radiogroup" aria-labelledby="yf-gun-lbl"<?= $inv('gun') ?>>
        <label><input type="radio" name="gun" value="haric"<?= $chk('gun', 'haric') ?>><span>Başlangıç hariç, bitiş dahil</span></label>
        <label><input type="radio" name="gun" value="dahil"<?= $chk('gun', 'dahil') ?>><span>Her iki gün dahil</span></label>
      </div>
    </fieldset>
    <details class="adv"<?= $in['yil'] !== '365' ? ' open' : '' ?>>
      <summary>Yıl esası</summary>
      <fieldset class="mt-3">
        <legend id="yf-yil-lbl">Yıllık oran kaç güne bölünsün?</legend>
        <div class="seg" role="radiogroup" aria-labelledby="yf-yil-lbl"<?= $inv('yil') ?>>
          <label><input type="radio" name="yil" value="365"<?= $chk('yil', '365') ?>><span>365 gün</span></label>
          <label><input type="radio" name="yil" value="gercek"<?= $chk('yil', 'gercek') ?>><span>Gerçek (artık yılda 366)</span></label>
        </div>
        <small class="muted g4-ipucu">Mevzuatta açık kural yoktur; uygulamada ve icra hesaplarında yaygın olan 365 gündür.</small>
      </fieldset>
    </details>
    <details class="adv">
      <summary>Uygulanan oran tabloları</summary>
      <div class="table-wrap mt-3">
        <table class="tbl">
          <caption>Kanuni faiz (3095 md. 1)</caption>
          <thead><tr><th scope="col">Başlangıç</th><th scope="col" class="r">Yıllık oran</th></tr></thead>
          <tbody>
            <?php foreach (array_reverse($p['yasal']) as $r): ?><tr><td><?= e($dmy($r[0])) ?></td><td class="r"><?= e($pct($r[1])) ?></td></tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <small class="muted">Tablodaki son yıldan sonraki yıllar (en erken <?= Calculator::YIL_7589 ?>): önceki yılın 31 Aralık reeskont oranı × %80; 30 Haziran'da 5 puan veya daha çok değişirse ikinci yarıda o oranın %80'i.</small>
      <div class="table-wrap mt-3">
        <table class="tbl">
          <caption>Ticari temerrüt faizi (3095 md. 2/2, kanun kuralıyla)</caption>
          <thead><tr><th scope="col">Yıl</th><th scope="col" class="r">Ocak–Haziran</th><th scope="col" class="r">Temmuz–Aralık</th></tr></thead>
          <tbody>
            <?php foreach (array_reverse($ticariTablo) as $r): ?><tr><td><?= (int) $r['yil'] ?></td><td class="r"><?= e($pct($r['h1'])) . ($r['t1'] ? ' *' : '') ?></td><td class="r"><?= e($pct($r['h2'])) . ($r['t2'] ? ' *' : '') ?></td></tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <small class="muted">(*) henüz kesinleşmedi, bilinen son avans oranı gösterilir.</small>
      <div class="table-wrap mt-3">
        <table class="tbl">
          <caption>TTK 1530 geç ödeme faizi (TCMB tebliği)</caption>
          <thead><tr><th scope="col">Yıl</th><th scope="col" class="r">Yıllık oran</th><th scope="col" class="r">Asgari giderim</th></tr></thead>
          <tbody>
            <?php foreach (array_reverse($p['ttk'], true) as $y => $v): ?><tr><td><?= (int) $y ?></td><td class="r"><?= e($pct($v[0])) ?></td><td class="r"><?= tl($v[1]) ?>&nbsp;TL</td></tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <div class="table-wrap mt-3">
        <table class="tbl">
          <caption>TCMB reeskont ve avans faiz oranları</caption>
          <thead><tr><th scope="col">Yürürlük</th><th scope="col" class="r">Reeskont</th><th scope="col" class="r">Avans</th></tr></thead>
          <tbody>
            <?php foreach (array_reverse($p['avans']) as $r): ?><tr><td><?= e($dmy($r[0])) ?></td><td class="r"><?= e($pct($r[1])) ?></td><td class="r"><?= e($pct($r[2])) ?></td></tr><?php endforeach; ?>
          </tbody>
        </table>
      </div>
      <small class="muted">Oranlar yönetim panelinden güncellenir (her ocak ve temmuz ayında ve TCMB değişikliklerinde kontrol edilir).</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Faizi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Toplam faiz</span><b data-o="toplamFaiz"><?= $sonuc ? tl($sonuc['toplamFaiz']) . ' TL' : '—' ?></b></div>
    <table class="tbl" id="yf-ozet">
      <caption class="sr-only">Faiz hesabı özeti</caption>
      <tbody>
        <tr><td>Faiz türü</td><td class="r" data-o="tur"><?= e($turMetin($sonuc)) ?></td></tr>
        <tr><td>Anapara</td><td class="r" data-o="anapara"><?= $sonuc ? tl($sonuc['anapara']) . ' TL' : '—' ?></td></tr>
        <tr><td>Faiz işleyen gün</td><td class="r" data-o="toplamGun"><?= $sonuc ? e(number_format($sonuc['toplamGun'], 0, ',', '.')) . ' gün' : '—' ?></td></tr>
        <tr><td>Toplam faiz</td><td class="r" data-o="toplamFaiz2"><?= $sonuc ? tl($sonuc['toplamFaiz']) . ' TL' : '—' ?></td></tr>
        <tr class="total"><td>Anapara + faiz</td><td class="r" data-o="toplam"><?= $sonuc ? tl($sonuc['toplam']) . ' TL' : '—' ?></td></tr>
        <tr data-giderim<?= $sonuc && $sonuc['giderim'] ? '' : ' hidden' ?>><td data-o="giderimEtiket"><?= $sonuc && $sonuc['giderim'] ? 'Asgari giderim tutarı (' . (int) $sonuc['giderim']['yil'] . ($sonuc['giderim']['tahmini'] ? ' *' : '') . '; toplama eklenmedi)' : 'Asgari giderim tutarı' ?></td><td class="r" data-o="giderim"><?= $sonuc && $sonuc['giderim'] ? tl($sonuc['giderim']['tutar']) . ' TL' : '—' ?></td></tr>
      </tbody>
    </table>
    <div data-uyari>
      <?php foreach ($sonuc['uyarilar'] ?? [] as $u): ?><p class="alert alert-info" role="note"><?= e($u) ?></p><?php endforeach; ?>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#yf-dokum">Dökümü kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Formül: her oran dönemi için anapara × yıllık oran × gün / (100 × <span data-o="esas"><?= $in['yil'] === 'gercek' ? '365 veya 366' : '365' ?></span>); basit faiz, faize faiz yürütülmez. Güncel oranlar: kanuni faiz <?= e($dmy($sonYasal[0])) ?> tarihinden itibaren yıllık <?= e($pct($sonYasal[1])) ?>; TCMB avans oranı <?= e($dmy($sonAvans[0])) ?> tarihinden itibaren <?= e($pct($sonAvans[2])) ?>; TTK 1530 oranı <?= (int) $ttkSon ?> yılı için <?= e($pct($p['ttk'][$ttkSon][0])) ?>. Sonuç bilgilendirme amaçlıdır; uyuşmazlıkta faiz türü ve başlangıç tarihi sözleşmeye, ihtara ve mahkeme kararına göre belirlenir.</p>
  </section>
</div>

<section class="plan-wrap" <?= $sonuc ? '' : 'hidden' ?> data-plan-wrap>
  <h2>Dönemlere göre faiz dökümü</h2>
  <div class="table-wrap" tabindex="0" aria-label="Faiz dökümü, yatay kaydırılabilir">
    <table class="tbl" id="yf-dokum">
      <thead><tr><th scope="col">Başlangıç</th><th scope="col">Bitiş</th><th scope="col" class="r">Gün</th><th scope="col" class="r">Yıl esası</th><th scope="col" class="r">Yıllık oran</th><th scope="col" class="r">Faiz</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($sonuc['rows'] ?? [] as $r): ?>
          <tr><td><?= e($r['baslangic']) ?></td><td><?= e($r['bitis']) ?></td><td class="r"><?= (int) $r['gun'] ?></td><td class="r"><?= (int) $r['esas'] ?></td><td class="r"><?= e($satir($r, $sonuc['tur'])) ?></td><td class="r"><?= tl($r['faiz']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($sonuc): ?><tr class="total"><td colspan="2">Toplam</td><td class="r"><?= (int) $sonuc['toplamGun'] ?></td><td colspan="2"></td><td class="r"><?= tl($sonuc['toplamFaiz']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<script type="application/json" id="yf-veri"><?= json_encode([
    'yasal' => $p['yasal'],
    'avans' => $p['avans'],
    'ttk' => array_map(null, array_keys($p['ttk']), array_column($p['ttk'], 0), array_column($p['ttk'], 1)),
], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script type="application/json" id="yasalfaiz-js"><?= json_encode(['YIL_7589' => Calculator::YIL_7589, 'KATSAYI' => Calculator::KATSAYI_7589, 'ESIK' => Calculator::ESIK], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/tools/yasalfaiz.js')) ?>" defer></script>
<?php $this->end(); ?>
