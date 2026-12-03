<?php
/** @var App\Core\View $this */
$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$s = $sonuc;
$ok = $s['gecerli'] ?? false;
$dash = '—';
$rows = [
    'bicimli' => ['IBAN (4\'lü gruplar)', $s && $s['iban'] !== '' ? $s['bicimli'] : $dash],
    'ulke' => ['Ülke kodu', $s['ulke'] ?? $dash],
    'uzunluk' => ['Uzunluk', $s ? $s['uzunluk'] . ($s['beklenenUzunluk'] ? ' / ' . $s['beklenenUzunluk'] . ' karakter' : ' karakter') : $dash],
    'bankaKodu' => ['Banka kodu', $s['bankaKodu'] ?? $dash],
    'banka' => ['Banka', $s && $s['bankaKodu'] !== null ? ($s['banka'] ?? 'Listede yok') : $dash],
    'hesapNo' => ['Hesap numarası (16 hane)', $s['hesapNo'] ?? $dash],
    'bic' => ['SWIFT/BIC kodu (genel müdürlük)', $s && $s['bic'] !== null ? $s['bic'] . ' / ' . $s['bic11'] : ($s && $s['gecerli'] && $s['bankaKodu'] !== null ? 'Listemizde yok, bankanızdan öğrenin' : $dash)],
    'kalan' => ['mod 97 sonucu', $s && $s['kalan'] !== null ? (string) $s['kalan'] : $dash],
];
?>
<div class="tool-layout iban-tool" data-iban data-no-share>
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate>
    <label class="fld"><span>IBAN</span>
      <input type="text" name="iban" class="iban-mono" autocomplete="off" autocapitalize="characters" spellcheck="false" maxlength="50" value="<?= e($ibanRaw) ?>" placeholder="TR00 0000 0000 0000 0000 0000 00" aria-describedby="iban-help"<?= $s && !$ok ? ' aria-invalid="true"' : '' ?>>
      <small id="iban-help">Boşluklu veya bitişik yazabilirsiniz. TR IBAN 26 karakterdir.</small>
    </label>
    <button class="btn btn-primary btn-block" type="submit">Kontrol et</button>
    <details class="adv mt-4">
      <summary>Banka kodu listesi (<?= count($banks) ?> banka)</summary>
      <div class="table-wrap mt-3" tabindex="0" aria-label="Banka kodu listesi">
        <table class="tbl">
          <thead><tr><th scope="col">Kod</th><th scope="col">Banka</th><th scope="col">SWIFT/BIC</th></tr></thead>
          <tbody><?php foreach ($banks as $k => $v): ?><tr><td class="iban-mono"><?= e($k) ?></td><td><?= e($v) ?></td><td class="iban-mono"><?= e($bics[$k] ?? '—') ?></td></tr><?php endforeach; ?></tbody>
        </table>
      </div>
      <small class="muted">Kaynak: <?= e($bankSource) ?>. Listede olmayan kod IBAN'ı geçersiz yapmaz. SWIFT/BIC kodları: <?= e(App\Tools\Iban\Banks::BIC_SOURCE) ?>; "—" olanlar teyit edilemedi.</small>
    </details>
    <p class="result-note mt-3">Bu araç IBAN'ın yazım ve kontrol basamağı açısından doğru olduğunu gösterir; hesabın açık olduğunu veya kime ait olduğunu göstermez.</p>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Sonuç</span>
      <b class="iban-durum <?= $s ? ($ok ? 'iban-ok' : 'iban-err') : '' ?>" data-out="durum"><?php if ($s): ?><?= icon($ok ? 'check' : 'alert') ?><?= $ok ? 'Geçerli IBAN' : 'Geçersiz' ?><?php else: ?>—<?php endif; ?></b>
    </div>
    <p data-out="mesaj"><?= $s ? e($s['mesaj']) : 'IBAN\'ı yazdığınızda sonuç burada görünür.' ?></p>
    <div class="alert alert-warning" data-out="uyari" <?= !empty($s['uyari']) ? '' : 'hidden' ?>><?= e($s['uyari'] ?? '') ?></div>
    <table class="tbl" id="iban-sonuc">
      <caption class="sr-only">IBAN kontrol sonucu</caption>
      <tbody>
        <?php foreach ($rows as $k => [$label, $val]): ?>
          <tr><td><?= e($label) ?></td><td class="r<?= in_array($k, ['bicimli', 'bankaKodu', 'hesapNo', 'bic'], true) ? ' iban-mono' : '' ?>" data-out="<?= e($k) ?>"><?= e($val) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-iban>IBAN'ı kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#iban-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note">SWIFT/BIC kodu bankaların resmî yayınlarından değil, üçüncü taraf dizinlerden derlenmiştir; uluslararası transferden önce bankanızdan teyit edin. Gösterilen kod genel müdürlüğe aittir (sondaki XXX); şube kodu IBAN'dan çıkarılamaz, banka parayı hesaba kendisi yönlendirir.</p>
    <p class="result-note">Yöntem: ilk 4 karakter sona alınır, harfler sayıya çevrilir (A=10 … Z=35), sayının 97'ye bölümünden kalan 1 ise IBAN geçerlidir (ISO 13616, ISO 7064 MOD 97-10).</p>
  </section>
</div>
<script type="application/json" id="iban-data"><?= json_encode(['banks' => $banks, 'bics' => $bics, 'lengths' => App\Tools\Iban\IbanCheck::LENGTHS], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script src="<?= e(asset('js/tools/iban.js')) ?>" defer></script>
<?php $this->end(); ?>
