<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
use App\Tools\Efaturazorunluluk\Calculator as Efz;

$badge = ['zorunlu' => 'badge badge-warn', 'degil' => 'badge', 'sinirli' => 'badge badge-info', 'yok' => 'badge badge-err'];
$gecikmeMetni = 'Bu tarih geçti; geçişi henüz yapmadıysanız gecikmiş olabilirsiniz.';
$gruplar = [
    'Hasılat eşiği 500.000 TL olan faaliyetler' => ['internet', 'gayrimenkul', 'motorlu'],
    'Hasılat şartı aranmayan faaliyetler' => ['araci', 'ilanreklam', 'otel', 'epdk', 'otv3', 'sebze', 'sgk', 'sarj'],
    'Serbest meslek' => ['serbest'],
];
// Erişilebilirlik: sunucu hatasında hatalı alan(lar) (Calculator::kontrol mesajına göre) işaretlenir ve hata mesajına bağlanır.
// Betikteki alanBul() ile aynı kurallar; iki alanı ilgilendiren hatalarda iki alan da işaretlenir.
$hataAlan = (static function (?string $m) use ($in): array {
    if (!$m) {
        return [];
    }
    $neg = static fn (?float $v): bool => $v !== null && $v < 0;
    if (str_starts_with($m, 'Defter türünü')) {
        return ['defter'];
    }
    if (preg_match('/^(\d{4}) (brüt|internet) satış hasılatını yalnızca/u', $m, $x)) {
        return [($x[2] === 'brüt' ? 'h' : 'i') . $x[1]];
    }
    if (preg_match('/^(\d{4}) yılı için girilen hasılat negatif/u', $m, $x)) {
        $y = (int) $x[1];
        return array_keys(array_filter(['h' . $y => $neg($in['hasilat'][$y] ?? null), 'i' . $y => $neg($in['internet'][$y] ?? null)]));
    }
    if (preg_match('/^(\d{4}) yılı için önce brüt/u', $m, $x)) {
        return ['h' . $x[1]];
    }
    if (preg_match('/^(\d{4}) internet satış hasılatı, aynı yılın/u', $m, $x)) {
        return ['h' . $x[1], 'i' . $x[1]];
    }
    if (preg_match('/^(\d{4}) ve (\d{4}) yılı brüt satış hasılatını girin/u', $m, $x)) {
        return array_keys(array_filter(['h' . $x[1] => ($in['hasilat'][(int) $x[1]] ?? null) === null, 'h' . $x[2] => ($in['hasilat'][(int) $x[2]] ?? null) === null]));
    }
    return str_starts_with($m, 'Faaliyete başlama') ? ['baslama'] : [];
})($hata);
$inv = static fn (string $n): string => in_array($n, $hataAlan, true) ? ' aria-invalid="true" aria-describedby="efaturazorunluluk-hata"' : '';
$yilInput = static function (int $y, bool $zorunlu) use ($raw, $inv): string {
    $h = '<tr><th scope="row">' . $y . ($zorunlu ? '' : ' <small>(isteğe bağlı)</small>') . '</th>'
        . '<td><span class="input-suffix"><input type="text" name="h' . $y . '" inputmode="decimal" autocomplete="off" aria-label="' . $y . ' brüt satış hasılatı" value="' . e($raw['h'][$y]) . '" placeholder="' . ($zorunlu ? 'Örn. 2.750.000' : '') . '"' . ($zorunlu ? ' aria-required="true"' : '') . $inv('h' . $y) . '><b>TL</b></span></td>'
        . '<td><span class="input-suffix"><input type="text" name="i' . $y . '" inputmode="decimal" autocomplete="off" aria-label="' . $y . ' internet satış hasılatı" value="' . e($raw['i'][$y]) . '"' . $inv('i' . $y) . '><b>TL</b></span></td></tr>';
    return $h;
};
$eFatura = $sonuc['belgeler'][0] ?? null;
?>
<div class="tool-layout arac-efaturazorunluluk" data-efz data-bugun="<?= e($bugun) ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="efaturazorunluluk-hata"' : '' ?>>
    <?php if ($hata): ?><div class="alert alert-error" id="efaturazorunluluk-hata" role="alert"><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="efaturazorunluluk-hata-js" data-err hidden role="alert"></div>
    <fieldset class="efz-fs">
      <legend id="efz-defter-lbl">Defter türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="efz-defter-lbl"<?= $inv('defter') ?>>
        <?php foreach (Efz::DEFTERLER as $k => $ad): ?><label><input type="radio" name="defter" value="<?= e($k) ?>" <?= $in['defter'] === $k ? 'checked' : '' ?>><span><?= e($ad === 'İşletme hesabı esası' ? 'İşletme' : ($ad === 'Bilanço esası' ? 'Bilanço' : $ad)) ?></span></label><?php endforeach; ?>
      </div>
    </fieldset>
    <fieldset class="efz-fs">
      <legend>Brüt satış hasılatı (vergiler hariç, yıllık)</legend>
      <table class="efz-yil">
        <thead><tr><th scope="col">Yıl</th><th scope="col">Toplam hasılat</th><th scope="col">İnternetten satış (isteğe bağlı)</th></tr></thead>
        <tbody>
          <?= $yilInput($buYil - 2, true) ?>
          <?= $yilInput($buYil - 1, true) ?>
          <?= $yilInput($buYil, false) ?>
        </tbody>
      </table>
      <small>Hasılat yoksa 0 yazın. Eşik, internet satışı yapanlarda da toplam brüt satış hasılatına uygulanır.</small>
    </fieldset>
    <details class="adv"<?php for ($y = Efz::ILK_YIL; $y <= $buYil - 3; $y++) { if ($raw['h'][$y] !== '' || $raw['i'][$y] !== '') { echo ' open'; break; } } ?>>
      <summary>Önceki yıllar (<?= Efz::ILK_YIL ?>–<?= $buYil - 3 ?>)</summary>
      <table class="efz-yil"><tbody>
        <?php for ($y = $buYil - 3; $y >= Efz::ILK_YIL; $y--): ?><?= $yilInput($y, false) ?><?php endfor; ?>
      </tbody></table>
    </details>
    <?php foreach ($gruplar as $baslik => $keys): ?>
      <fieldset class="efz-fs">
        <legend><?= e($baslik) ?></legend>
        <?php foreach ($keys as $k): ?>
          <label class="check"><input type="checkbox" name="f_<?= e($k) ?>" value="1" <?= $in['f'][$k] ? 'checked' : '' ?>> <?= e(Efz::FAALIYETLER[$k]) ?></label>
        <?php endforeach; ?>
      </fieldset>
    <?php endforeach; ?>
    <label class="fld"><span>Faaliyete başlama tarihi (isteğe bağlı)</span>
      <input type="date" name="baslama" value="<?= e($raw['baslama']) ?>"<?= $inv('baslama') ?>>
      <small>Hasılat şartı aranmayan gruplar ve serbest meslek için yeni işe başlayanların süresini hesaplar. Boş bırakırsanız faaliyetin ilgili kuralın yürürlüğünden önce başladığı varsayılır.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Kontrol et</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>e-Fatura durumu</span><b data-o-ozet><?= $eFatura ? e($eFatura['etiket'] . ($eFatura['tarih'] ? ' · ' . Efz::fd($eFatura['tarih']) : '')) : '—' ?></b></div>
    <div data-o-list id="efz-sonuc">
      <?php if (!$sonuc): ?>
        <p class="efz-bos">Defter türünü, hasılatı ve faaliyetlerinizi girip "Kontrol et" düğmesine basın.</p>
      <?php else: foreach ($sonuc['belgeler'] as $b): ?>
        <article class="efz-item">
          <h3><?= e($b['ad']) ?> <span class="<?= e($badge[$b['durum']]) ?>"><?= e($b['etiket']) ?></span></h3>
          <?php if ($b['tarihMetni'] !== ''): ?><p class="efz-tarih"><?= e($b['tarihMetni']) ?></p><?php endif; ?>
          <p><?= e($b['aciklama']) ?></p>
          <?php if ($b['gecikme']): ?><div class="alert alert-warning"><?= e($gecikmeMetni) ?></div><?php endif; ?>
          <?php if ($b['gerekceler']): ?><ul class="efz-ger"><?php foreach ($b['gerekceler'] as $g): ?><li><?= e($g) ?></li><?php endforeach; ?></ul><?php endif; ?>
          <p class="efz-day">Dayanak: <?= e($b['dayanak']) ?></p>
        </article>
      <?php endforeach; endif; ?>
    </div>
    <ul class="efz-ger" data-o-notlar<?= $sonuc && $sonuc['notlar'] ? '' : ' hidden' ?>>
      <?php foreach ($sonuc['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">Bilgilendirme amaçlıdır; kesin değerlendirme için mali müşavirinize danışın. Kontrol tarihi: <span data-o-bugun><?= e(Efz::fd($bugun)) ?></span>. Eşikler: genel <?= e(Efz::tl((float) $params['esik_genel'])) ?>&nbsp;TL, sektörel <?= e(Efz::tl((float) $params['esik_sektorel'])) ?>&nbsp;TL, kâğıt fatura sınırı <?= e(Efz::tl((float) $params['portal_esik'])) ?>&nbsp;TL. e-Arşiv faturayı <a href="<?= e(path('/araclar/e-arsiv-fatura')) ?>">e-Arşiv Fatura aracıyla</a> GİB portalında hazırlayabilirsiniz.</p>
    <p class="result-note">Son kontrol: 22.11.2026. Kaynak: 509 Sıra No.lu VUK Genel Tebliği (573 ve 589 Sıra No.lu tebliğlerle değişik hâli), 588 Sıra No.lu VUK Genel Tebliği.</p>
  </section>
</div>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="efz-params"><?= json_encode($params, JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script type="application/json" id="efz-meta"><?= json_encode(['defterler' => Efz::DEFTERLER, 'faaliyetler' => array_keys(Efz::FAALIYETLER), 'ilkYil' => Efz::ILK_YIL, 'gecikme' => $gecikmeMetni, 'badge' => $badge], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<script src="<?= e(asset('js/tools/efaturazorunluluk.js')) ?>" defer></script>
<?php $this->end(); ?>
