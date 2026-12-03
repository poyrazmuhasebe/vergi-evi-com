<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Defterusulu\Calculator;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$ha = (array) $hataAlan;
$inv = static fn (string $n): string => $hata && in_array($n, $ha, true) ? ' aria-invalid="true" aria-describedby="defterusulu-hata"' : '';
$chk = static fn (string $k, string $v): string => $in[$k] === $v ? ' checked' : '';
$s = $sonuc;
$yil = (int) $in['yil'];
$baslik = static function (array $s): string {
    $u = (string) $s['uygulamaYili'];
    return match ($s['karar']) {
        1 => 'Bilanço esası (zorunlu)',
        2, 3 => $u . ' yılından itibaren bilanço esası (zorunlu)',
        4 => 'İşletme hesabı devam eder',
        5, 6 => 'Kapsam dışı',
        7, 8 => $u . ' yılından itibaren işletme hesabına geçebilirsiniz',
        default => 'Bilanço esası devam eder',
    };
};
// Döküm satırları: [yıl, ölçüt, tutar, had, oran %] — JS (defterusulu.js) aynı satırları üretir
$dokum = [];
if ($s && $s['tur'] === 'gercek') {
    for ($i = 0; $i < 3; $i++) {
        $h = $s['hadler'][$i];
        if (!$s['girildi'][$i] || $h === null) {
            continue;
        }
        $y = (string) ($s['yil'] - $i);
        $v = static fn (string $k): float => (float) (\App\Core\Num::parse($in[$k . '_' . $i]) ?? 0.0);
        if ($s['faaliyet'] === 'alimsatim') {
            $dokum[] = [$y, 'Alış', $v('alis'), $h['alis']];
            $dokum[] = [$y, 'Satış', $v('satis'), $h['satis']];
        } elseif ($s['faaliyet'] === 'hizmet') {
            $dokum[] = [$y, 'Hasılat', $v('hasilat'), $h['hasilat']];
        } else {
            $dokum[] = [$y, 'Karma', 5 * $v('hasilat') + $v('satis'), $h['karma']];
        }
    }
}
$yilBitmedi = $s && $s['tur'] === 'gercek' && $bugun <= $s['yil'] . '-12-31';
?>
<div class="tool-layout" data-defterusulu data-bugun="<?= e($bugun) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <?php if ($hata): ?><div class="alert alert-error" id="defterusulu-hata" role="alert" data-ssr-err><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="defterusulu-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="du-tur-lbl">Mükellef türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="du-tur-lbl">
        <?php foreach (Calculator::TURLER as $k => $ad): ?><label><input type="radio" name="tur" value="<?= e($k) ?>"<?= $chk('tur', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset data-gercek>
      <legend id="du-sinif-lbl">Şu an tuttuğunuz defter</legend>
      <div class="seg" role="radiogroup" aria-labelledby="du-sinif-lbl">
        <?php foreach (Calculator::SINIFLAR as $k => $ad): ?><label><input type="radio" name="sinif" value="<?= e($k) ?>"<?= $chk('sinif', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset data-gercek>
      <legend id="du-fa-lbl">Faaliyet</legend>
      <div class="seg" role="radiogroup" aria-labelledby="du-fa-lbl">
        <?php foreach (Calculator::FAALIYETLER as $k => $ad): ?><label><input type="radio" name="faaliyet" value="<?= e($k) ?>"<?= $chk('faaliyet', $k) ?>><span><?= e($ad) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <label class="fld" data-gercek><span>Hesap yılı (iş hacminin ait olduğu son yıl)</span>
      <select name="yil"<?= $inv('yil') ?>>
        <?php foreach (array_reverse(array_keys($hadler)) as $y): ?><option value="<?= $y ?>"<?= $yil === $y ? ' selected' : '' ?>><?= $y ?></option><?php endforeach; ?>
      </select>
      <small>Karar izleyen yıl için verilir (2026 iş hacmi → 2027 hesap dönemi).</small>
    </label>
    <div class="table-wrap" data-gercek tabindex="0" role="group" aria-label="Yıllık iş hacmi (KDV hariç, TL)">
      <table class="tbl tbl-giris">
        <thead><tr><th scope="col">Yıl</th><th scope="col">Alış</th><th scope="col">Satış</th><th scope="col">İş hasılatı</th></tr></thead>
        <tbody>
        <?php for ($i = 0; $i < 3; $i++): $yl = $yil - $i; ?>
          <tr>
            <th scope="row" data-yil="<?= $i ?>"><?= $yl ?></th>
            <?php foreach (['alis' => 'alış', 'satis' => 'satış', 'hasilat' => 'iş hasılatı'] as $k => $ad): ?>
            <td data-label="<?= e(ucfirst($ad)) ?>"><input type="text" name="<?= $k . '_' . $i ?>" inputmode="decimal" autocomplete="off" value="<?= e($in[$k . '_' . $i]) ?>" placeholder="0,00" aria-label="<?= $i === 0 ? 'Hesap yılı' : ($i === 1 ? 'Önceki yıl' : 'İki önceki yıl') ?> <?= e($ad) ?>"<?= $inv('alis_' . $i) ?>></td>
            <?php endforeach; ?>
          </tr>
        <?php endfor; ?>
        </tbody>
      </table>
    </div>
    <small class="muted" data-gercek>Tutarlar KDV hariçtir. Alım satımda alış ve satış, hizmette yalnız hasılat, karma faaliyette satış ve hasılat kullanılır. Önceki yıllar isteğe bağlıdır; iki ve üç yıllık geçiş kuralları için gerekir.</small>
    <button class="btn btn-primary btn-block" type="submit">Defter usulünü belirle</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Sonuç</span><b data-o="baslik"><?= $s ? e($baslik($s)) : '—' ?></b></div>
    <p data-o="gerekce"><?= $s ? e(Calculator::KARAR[$s['karar']]) : 'Mükellef türünü ve iş hacmini girin.' ?></p>
    <div class="table-wrap" data-o="dokumKap"<?= $dokum ? '' : ' hidden' ?>>
      <table class="tbl" id="defterusulu-sonuc">
        <caption class="sr-only">İş hacmi ve had karşılaştırması</caption>
        <thead><tr><th scope="col">Yıl</th><th scope="col">Ölçüt</th><th scope="col" class="r">Tutar</th><th scope="col" class="r">Had</th><th scope="col" class="r">Oran</th></tr></thead>
        <tbody data-o="dokum"><?php foreach ($dokum as [$y, $olcut, $tutar, $had]): ?><tr><td><?= e($y) ?></td><td><?= e($olcut) ?></td><td class="r"><?= e(tl($tutar)) ?></td><td class="r"><?= e(tl($had)) ?></td><td class="r">%<?= e(Num::format($tutar / $had * 100, 2)) ?></td></tr><?php endforeach; ?></tbody>
      </table>
    </div>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#defterusulu-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <div class="alert alert-info" data-o="ilkAsim"<?= $s && $s['karar'] === 4 && $s['oranlar'][0] > 1 ? '' : ' hidden' ?>>Hesap yılında hadler %20'ye kadar aşıldı. <span data-o="ilkAsimYil"><?= $s ? $s['uygulamaYili'] : '' ?></span> yılında da aşılırsa izleyen yıldan bilanço esasına geçilir.</div>
    <div class="alert alert-warning" data-o="teyit"<?= $s && $s['teyitsiz'] ? '' : ' hidden' ?>><span data-o="teyitYil"><?= $s ? e(implode(', ', $s['teyitsiz'])) : '' ?></span> yılı hadleri ikincil kaynaktan alındı, resmî tebliğ metniyle teyit edilmedi; sonucu tebliğdeki tutarla kontrol edin.</div>
    <div class="alert alert-warning" data-o="bitmedi"<?= $yilBitmedi ? '' : ' hidden' ?>>Seçilen hesap yılı henüz kapanmadı; girdiğiniz tutarlarla yapılan ön değerlendirmedir.</div>
    <p class="result-note">Hadler (<?= e((string) array_key_last($hadler)) ?>, VUK md. 177, 588 Sıra No.lu VUK Genel Tebliği): alış <?= e(tl(end($hadler)['alis'])) ?> TL, satış <?= e(tl(end($hadler)['satis'])) ?> TL, iş hasılatı <?= e(tl(end($hadler)['hasilat'])) ?> TL, karma <?= e(tl(end($hadler)['karma'])) ?> TL. Bilançodan işletmeye geçişte alış ve satış oranlarının büyüğü esas alınır (ihtiyatlı yorum). Ön değerlendirmedir, bilgilendirme amaçlıdır.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="defterusulu-js"><?= json_encode(['hadler' => (object) $hadler, 'karar' => Calculator::KARAR, 'mesaj' => Calculator::MESAJ, 'hataAlan' => Calculator::HATA_ALAN], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION) ?></script>
<script type="application/json" id="calc-params"><?= json_encode(App\Core\Tax::clientParams(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('defterusulu') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/defterusulu.js')) ?>" defer></script>
<?php $this->end(); ?>
