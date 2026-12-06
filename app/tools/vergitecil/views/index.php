<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$oranTxt = static fn (string|float $v): string => str_replace('.', ',', (string) $v);
$sayi = static fn (float $v): string => str_replace('.', ',', (string) $v);
// Erişilebilirlik: sunucu hatasında hatalı alan (Plan mesajına göre) işaretlenir ve hata mesajına bağlanır.
$okTarih = static fn (string $s): bool => (bool) preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $s, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1]);
$hataAlan = match (true) {
    !$hata => null,
    // İki (ya da üç) alanı ilgilendiren hatalarda ilgili alanların hepsi işaretlenir (betikle aynı).
    $hata === App\Tools\Vergitecil\Plan::FMT => array_keys(array_filter(['borc' => is_nan((float) App\Core\Num::parse($in['borc'])), 'oran' => $in['oran'] !== '' && is_nan((float) App\Core\Num::parse($in['oran']))])),
    str_starts_with($hata, 'Borç tutarını') => 'borc',
    str_starts_with($hata, 'Taksit sayısı') => 'taksit',
    str_starts_with($hata, 'Tecil faizi') => 'oran',
    str_starts_with($hata, 'Tarihleri') => array_keys(array_filter(['basvuru' => !$okTarih((string) $in['basvuru']), 'ilk' => !$okTarih((string) $in['ilk'])])),
    $hata === App\Tools\Vergitecil\Plan::HATA_VADE_TARIH => 'vade',
    $hata === App\Tools\Vergitecil\Plan::HATA_ILK => ['basvuru', 'ilk'],
    $hata === App\Tools\Vergitecil\Plan::HATA_VADE => ['ilk', 'vade'],
    default => null,
};
// Oran zaman çizelgesinin metni: "27.11.2026 tarihinden itibaren %29, öncesinde %39" (en çok son iki değişiklik)
$oranlarJs = json_encode($p['oranlar'], JSON_UNESCAPED_UNICODE);
$sonO = array_slice($p['oranlar'], -2);
$oranOzet = count($sonO) === 2
    ? tr_date($sonO[1][0]) . ' tarihinden itibaren %' . $oranTxt($sonO[1][1]) . ', öncesinde %' . $oranTxt($sonO[0][1])
    : '%' . $oranTxt($p['oran']);
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="vergitecil-hata"' : '';
?>
<div class="tool-layout" data-vtecil data-oranlar="<?= e((string) $oranlarJs) ?>" data-azami="<?= (int) $p['azami'] ?>" data-sinir="<?= e($sayi($p['sinir'])) ?>" data-teminat="<?= e($sayi($p['teminatOrani'])) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="vergitecil-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="vergitecil-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="vergitecil-hata-js" data-err hidden role="alert"></div>
    <label class="fld"><span>Tecil edilecek vergi borcu</span>
      <span class="input-suffix"><input type="text" name="borc" inputmode="decimal" autocomplete="off" value="<?= e($in['borc']) ?>" placeholder="Örn. 120.000,00" required<?= $inv('borc') ?>><b>TL</b></span>
      <small>Tecil tarihine kadar hesaplanmış gecikme zammı dahil toplam borç.</small>
    </label>
    <div class="fld-row">
      <label class="fld"><span>Taksit sayısı</span>
        <input type="number" name="taksit" min="1" max="<?= (int) $p['azami'] ?>" step="1" value="<?= e($in['taksit']) ?>" aria-required="true"<?= $inv('taksit') ?>>
        <small>En fazla <?= (int) $p['azami'] ?> ay.</small></label>
      <label class="fld"><span>Yıllık tecil faizi</span>
        <span class="input-suffix"><input type="text" name="oran" inputmode="decimal" autocomplete="off" value="<?= e($in['oran']) ?>" placeholder="Yürürlükteki oran"<?= $inv('oran') ?>><b>%</b></span>
        <small>Boş bırakılırsa her gün o tarihte yürürlükteki oran uygulanır (<?= e($oranOzet) ?>). Sabit oran için yazın.</small></label>
    </div>
    <div class="fld-row">
      <label class="fld"><span>Tecil başvuru (talep) tarihi</span><input type="date" name="basvuru" value="<?= e($in['basvuru']) ?>" aria-required="true"<?= $inv('basvuru') ?>></label>
      <label class="fld"><span>İlk taksit tarihi</span><input type="date" name="ilk" value="<?= e($in['ilk']) ?>" aria-required="true"<?= $inv('ilk') ?>></label>
    </div>
    <label class="fld"><span>Borcun vade tarihi (isteğe bağlı)</span><input type="date" name="vade" value="<?= e($in['vade']) ?>"<?= $inv('vade') ?>>
      <small>Başvuru vadeden önce ya da vade gününde yapıldıysa faiz vade gününden sonraki günden başlar. Vadesi geçmiş borçta boş bırakabilirsiniz.</small></label>
    <label class="check mt-3"><input type="checkbox" name="karar" value="1" <?= $in['karar'] ? 'checked' : '' ?>> Tecil kararı <?= e($sonO !== [] && count($sonO) === 2 ? date('d.m.Y', (int) strtotime($sonO[1][0])) : 'oran değişikliği') ?> tarihinden önce verildi ve taksitler ödeniyor</label>
    <small class="muted">İşaretlenirse (oran alanı boşken) Tahsilat Genel Tebliği Seri: A Sıra No: 1 (A/11-a) gereği bu tarihe kadar vadesi gelen taksitlere eski oran, sonra vadesi gelen taksitlere tüm süre için yeni oran uygulanır. İşaretsizse (yeni ya da bekleyen başvuru) günler kendi tarihindeki oranla hesaplanır.</small>
    <details class="adv">
      <summary>Gün hesabı ayarı</summary>
      <input type="hidden" name="dahil" value="0">
      <label class="check mt-3"><input type="checkbox" name="dahil" value="1" <?= $in['dahil'] ? 'checked' : '' ?>> Başlangıç gününü (başvuru günü ya da vade + 1 günü) gün sayısına kat — Tebliğe göre dahil</label>
      <small class="muted">Tahsilat Genel Tebliği (Seri: A Sıra No: 1) örneklerinde tecil talep tarihi ile ödeme günü süreye dahildir. İşareti kaldırırsanız başlangıç günü sayılmaz.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Ödeme planını hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Toplam ödeme (borç + tecil faizi)</span><b data-o="toplamOdeme"><?= $plan ? tl($plan['toplamOdeme']) . ' TL' : '—' ?></b></div>
    <table class="tbl">
      <caption class="sr-only">Ödeme özeti</caption>
      <tbody>
        <tr><td>Tecil edilen borç</td><td class="r" data-o="anaBorc"><?= $plan ? tl($plan['anaBorc']) . ' TL' : '—' ?></td></tr>
        <tr><td>Aylık ana taksit</td><td class="r" data-o="anaTaksit"><?= $plan ? tl($plan['anaTaksit']) . ' TL' : '—' ?></td></tr>
        <tr><td>Toplam tecil faizi</td><td class="r" data-o="toplamFaiz"><?= $plan ? tl($plan['toplamFaiz']) . ' TL' : '—' ?></td></tr>
        <tr class="total"><td>Ortalama aylık ödeme</td><td class="r" data-o="ortalama"><?= $plan ? tl($plan['ortalama']) . ' TL' : '—' ?></td></tr>
      </tbody>
    </table>
    <div class="alert alert-info mt-4" data-o-teminat <?= $plan ? '' : 'hidden' ?>><?php if ($plan): ?><?= $plan['teminat'] > 0
        ? 'Borç teminatsız tecil sınırını ' . e(tl($plan['teminatAsan'])) . ' TL aşıyor. Tahmini teminat: <strong>' . e(tl($plan['teminat'])) . ' TL</strong>.'
        : 'Borç teminatsız tecil sınırını aşmıyor; bu hesaba göre teminat gerekmez.' ?><?php endif; ?></div>
    <p class="result-note">Teminatsız tecil sınırı: <?= e(tl($p['sinir'])) ?>&nbsp;TL (tahsil dairesi bazında tecil edilen borçların toplamı); aşan kısmın %<?= e(ekli($sayi($p['teminatOrani']), 'si')) ?> kadar teminat istenir (6183 md. 48, 11414 sayılı Cumhurbaşkanı Kararı).</p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#vtecil-plan">Planı kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-csv><?= icon('download') ?> CSV indir</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Formül: tecil faizi = ana taksit × yıllık oran × gün / 36.000 (6183 sayılı Kanun md. 48); oran değişikliğine rastlayan sürede günler, düştükleri tarihteki oranla ayrı ayrı hesaplanır (Tahsilat Genel Tebliği Seri: C Sıra No: 10). Gün: başvuru günü (vadeden önceki başvuruda vade + 1 günü) ile ödeme günü dahil (Tahsilat Genel Tebliği Seri: A Sıra No: 1). Sonuç tahminidir; kesin ödeme planını vergi dairesi düzenler.</p>
  </section>
</div>

<section class="plan-wrap" <?= $plan ? '' : 'hidden' ?> data-plan-wrap>
  <h2>Taksit tablosu</h2>
  <div class="table-wrap" tabindex="0" aria-label="Taksit tablosu, yatay kaydırılabilir">
    <table class="tbl" id="vtecil-plan">
      <thead><tr><th scope="col">Taksit</th><th scope="col">Ödeme tarihi</th><th scope="col" class="r">Gün</th><th scope="col" class="r">Ana taksit</th><th scope="col" class="r">Tecil faizi</th><th scope="col" class="r">Ödenecek</th></tr></thead>
      <tbody data-plan>
        <?php foreach ($plan['rows'] ?? [] as $r): ?>
          <tr><td><?= (int) $r['no'] ?></td><td><?= e($r['tarih']) ?></td><td class="r"><?= (int) $r['gun'] ?></td><td class="r"><?= tl($r['anapara']) ?></td><td class="r"><?= tl($r['faiz']) ?></td><td class="r"><?= tl($r['toplam']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
      <tfoot data-plan-foot>
        <?php if ($plan): ?><tr class="total"><td colspan="3">Toplam</td><td class="r"><?= tl($plan['anaBorc']) ?></td><td class="r"><?= tl($plan['toplamFaiz']) ?></td><td class="r"><?= tl($plan['toplamOdeme']) ?></td></tr><?php endif; ?>
      </tfoot>
    </table>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('vergitecil') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/vergitecil.js')) ?>" defer></script>
<?php $this->end(); ?>
