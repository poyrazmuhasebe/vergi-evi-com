<?php
/** @var App\Core\View $this */
use App\Core\Num;
use App\Tools\Gecicivergi\Calculator as Gv;

$this->layout('pages/tool', compact('seo', 'tool', 'faq', 'related'));
$this->start('tool');
$v = $sonuc;
$s = $v['son'] ?? null;
// İşaretli tutar: indirim satırları "−" (U+2212) ile; kuruşa yuvarlanmış sıfır işaretsiz. JS'deki S() ile aynı.
$sgn = static function (float $n, bool $deduct = false): string {
    $r = round($n, 2) * ($deduct ? -1 : 1);
    return ($r < 0 ? '−' : '') . tl(abs($r)) . ' TL';
};
$out = static fn (string $k, bool $ded = false): string => $s ? $sgn((float) $s[$k], $ded) : '—';
$fmt = static fn (float $n): string => Num::format($n);
$inv = static fn (string $n): string => in_array($n, (array) $hataAlan, true) ? ' aria-invalid="true" aria-describedby="gecicivergi-hata"' : '';
$paramNot = static function (array $p) use ($fmt): string {
    $k = $p['kv'];
    $gunler = [];
    foreach ($p['sonGunler'] as $c => $g) {
        $gunler[] = $c . '. dönem ' . $g;
    }
    return $p['yil'] . ' parametreleri: gerçek kişi %' . $fmt($p['gercek']) . ' (gelir vergisi tarifesinin ilk dilim oranı); kurum genel %' . $fmt($k['genel'])
        . ', finansal kurum, YİD/KÖİ ve tasarruf finansman şirketleri %' . $fmt($k['finans']) . ', asgari kurumlar vergisi %' . $fmt($k['asgari'])
        . ', indirim ihracat ' . $fmt($k['ihracat']) . ', üretim ' . $fmt($k['uretim']) . ', halka arz ' . $fmt($k['halkaArz'])
        . ' puan. Ödeme son günleri: ' . implode(', ', $gunler) . '.' . ($k['uretimNot'] ?? '');
};
$kurumMu = $in['mukellef'] === 'kurum';
$kOnly = $kurumMu ? '' : ' hidden';
$ceyrek = (int) $in['ceyrek'];
$oranGoster = $v ? $v['oran'] : ($kurumMu ? ($in['kurum'] === 'genel' ? $p['kv']['genel'] : $p['kv']['finans']) : $p['gercek']);
$satirlar = [
    'ticari' => ['Ticari kâr / zarar', 'ticari kâr veya zarar'],
    'kkeg' => ['KKEG', 'kanunen kabul edilmeyen giderler'],
    'istisna' => ['İstisna ve indirimler', 'istisna ve indirimler'],
    'zarar' => ['Geçmiş yıl zararı', 'mahsup edilecek geçmiş yıl zararı'],
    'stopaj' => ['Kesilen stopaj', 'kesilen stopaj (kümülatif)'],
];
$kurumSatirlar = [
    'ihracat' => ['İhracat kazancı (matrah payı)', 'ihracat kazancı'],
    'uretim' => ['Üretim kazancı (matrah payı)', 'üretim kazancı'],
    'asgaridus' => ['Asgari matrahtan düşülebilen', 'asgari matrahtan düşülebilen tutar'],
];
$giris = static function (array $rows) use ($in, $inv): string {
    $h = '';
    foreach ($rows as $a => [$etiket, $aria]) {
        $h .= '<tr><th scope="row">' . e($etiket) . '</th>';
        for ($c = 1; $c <= 4; $c++) {
            $name = $a . '_' . $c;
            $h .= '<td class="gv-c' . $c . '" data-label="' . $c . '. dönem"><input type="text" name="' . e($name) . '" inputmode="decimal" autocomplete="off" value="' . e($in[$name]) . '"'
                . ' aria-label="' . e($c . '. dönem ' . $aria) . '" placeholder="' . ($a === 'ticari' ? 'Örn. 1.000.000' : '0') . '"' . $inv($name) . '></td>';
        }
        $h .= '</tr>';
    }
    return $h;
};
$baslik = '';
for ($c = 1; $c <= 4; $c++) {
    $baslik .= '<th scope="col" class="r gv-c' . $c . '">' . $c . '. dönem<br><small>' . e(Gv::DONEMLER[$c]) . '</small></th>';
}
?>
<div class="tool-layout" data-gv data-ceyrek="<?= $ceyrek ?>">
  <form class="tool-form" method="post" action="<?= e(path('/araclar/' . $tool['slug'])) ?>" novalidate<?= $hata && !$hataAlan ? ' aria-describedby="gecicivergi-hata"' : '' ?>>
    <div class="fld-row">
      <label class="fld"><span>Yıl</span>
        <select name="yil"<?= $inv('yil') ?>>
          <?php foreach ($yillar as $y): ?><option value="<?= (int) $y ?>" <?= $y === $in['yil'] ? 'selected' : '' ?>><?= (int) $y ?></option><?php endforeach; ?>
        </select>
      </label>
      <label class="fld"><span>Geçici vergi dönemi</span>
        <select name="ceyrek"<?= $inv('ceyrek') ?>>
          <?php foreach (Gv::DONEMLER as $c => $ad): ?><option value="<?= (int) $c ?>" <?= $c === $ceyrek ? 'selected' : '' ?>><?= (int) $c ?>. dönem (<?= e($ad) ?>)</option><?php endforeach; ?>
        </select>
      </label>
    </div>
    <?php if ($hata): ?><div class="alert alert-error" id="gecicivergi-hata" role="alert"<?= array_intersect(['yil', 'ceyrek'], (array) $hataAlan) ? ' data-secim-hata' : '' ?>><?= e($hata) ?></div><?php endif; ?>
    <div class="alert alert-error" id="gecicivergi-hata-js" data-err hidden role="alert"></div>
    <fieldset>
      <legend id="gv-mukellef-lbl">Mükellef türü</legend>
      <div class="seg" role="radiogroup" aria-labelledby="gv-mukellef-lbl">
        <label><input type="radio" name="mukellef" value="gercek" <?= !$kurumMu ? 'checked' : '' ?>><span>Gerçek kişi (%<?= e($fmt($p['gercek'])) ?>)</span></label>
        <label><input type="radio" name="mukellef" value="kurum" <?= $kurumMu ? 'checked' : '' ?>><span>Kurum</span></label>
      </div>
    </fieldset>
    <label class="fld" data-kurum-only<?= $kOnly ?>><span>Kurum türü</span>
      <select name="kurum">
        <option value="genel"<?= $in['kurum'] === 'genel' ? ' selected' : '' ?>>Genel (%<?= e($fmt($p['kv']['genel'])) ?>)</option>
        <option value="finans"<?= $in['kurum'] === 'finans' ? ' selected' : '' ?>>Finansal kurum (%<?= e($fmt($p['kv']['finans'])) ?>)</option>
        <option value="yid"<?= $in['kurum'] === 'yid' ? ' selected' : '' ?>>YİD / KÖİ, tasarruf finansmanı (%<?= e($fmt($p['kv']['finans'])) ?>)</option>
      </select>
      <small>Finansal kurum: banka, finansal kiralama, faktoring ve finansman şirketi, ödeme ve elektronik para kuruluşu, yetkili döviz müessesesi, varlık yönetim şirketi, sermaye piyasası kurumu, sigorta, reasürans ve emeklilik şirketi.</small>
    </label>
    <p class="gv-tablo-lbl" id="gv-tablo-lbl">Kümülatif tutarlar (TL, dönem başından itibaren)</p>
    <div class="table-wrap" tabindex="0" role="group" aria-labelledby="gv-tablo-lbl">
      <table class="tbl tbl-giris gv-giris">
        <thead><tr><th scope="col">Kalem</th><?= $baslik ?></tr></thead>
        <tbody><?= $giris($satirlar) ?></tbody>
      </table>
    </div>
    <small class="muted gv-ipucu">Zararı ticari kâr satırına eksi işaretiyle yazın (ör. -250.000). İstisna ve indirimler geçmiş yıl zararından önce düşülür. Stopaj satırına yıl başından itibaren kesilen toplam tutarı yazın. Önceki dönemlerde ödenen geçici vergi önceki sütunlardan hesaplanır.</small>
    <details class="adv" data-kurum-only<?= $kOnly ?><?= $in['halka_arz'] === '1' || $in['asgari_muaf'] === '1' || $in['zarar_asgari'] === '0' || array_filter(array_keys($kurumSatirlar), static function (string $a) use ($in, $hataAlan): bool {
        foreach (range(1, 4) as $c) {
            if ($in[$a . '_' . $c] !== '' || in_array($a . '_' . $c, (array) $hataAlan, true)) {
                return true;
            }
        }
        return false;
    }) ? ' open' : '' ?>>
      <summary>İndirimli oranlar ve asgari kurumlar vergisi</summary>
      <div class="table-wrap mt-3" tabindex="0" role="group" aria-label="İndirimli oranlar ve asgari vergi, kümülatif tutarlar">
        <table class="tbl tbl-giris gv-giris">
          <thead><tr><th scope="col">Kalem</th><?= $baslik ?></tr></thead>
          <tbody><?= $giris($kurumSatirlar) ?></tbody>
        </table>
      </div>
      <small class="muted gv-ipucu">İhracat ve üretim kazancı matrah içindeki kümülatif paydır: matrah × (kazanç ÷ ticari bilanço kârı); indirim en fazla matrah kadar uygulanır. İndirim puanları dönem parametrelerindedir (2027'den itibaren üretim 12,5 puan, ihraç edilen ürünlerin kazancı üretim satırına yazılır; %30 oranlı kurumlarda üretim kazancı hesaplanmaz). Asgari matrahtan düşülebilenler KVK md. 32/C'de sayılan istisna ve indirimlerdir (ör. yurt içi iştirak kazançları, teknokent ve Ar-Ge kazançları).</small>
      <label class="check mt-3"><input type="checkbox" name="halka_arz" value="1" <?= $in['halka_arz'] === '1' ? 'checked' : '' ?>> Payları ilk kez halka arz edildi (5 dönem, 2 puan indirim)</label>
      <label class="check mt-3"><input type="checkbox" name="asgari_muaf" value="1" <?= $in['asgari_muaf'] === '1' ? 'checked' : '' ?>> Asgari vergi uygulanmaz (faaliyete başlanan ilk 3 hesap dönemi, hasılat esaslı kazanç vb.)</label>
      <input type="hidden" name="zarar_asgari" value="0">
      <label class="check mt-3"><input type="checkbox" name="zarar_asgari" value="1" <?= $in['zarar_asgari'] !== '0' ? 'checked' : '' ?>> Geçmiş yıl zararını asgari matrahtan düş (Danıştay iptal kararı)</label>
      <small class="muted">Danıştay 3. Daire 25.11.2025 tarihli, E.2024/5700 K.2025/4831 sayılı kararla tebliğin zararın düşülmemesine ilişkin kısımlarını iptal etti; düşülen tutar o dönem mahsup edilen zararla sınırlıdır. İşareti kaldırırsanız tebliğ görüşü uygulanır.</small>
    </details>
    <button class="btn btn-primary btn-block mt-4" type="submit">Ödenecek geçici vergiyi hesapla</button>
  </form>

  <section class="tool-result">
    <div class="result-main" aria-live="polite"><span>Ödenecek geçici vergi (<span data-o-baslik><?= $ceyrek ?>. dönem <?= (int) $in['yil'] ?></span>)</span><b data-o="odenecek"><?= $out('odenecek') ?></b></div>
    <table class="tbl" id="gv-sonuc">
      <caption class="sr-only">Seçilen dönemin geçici vergi hesabı</caption>
      <tbody>
        <tr><td>Dönem kazancı (ticari sonuç + KKEG)</td><td class="r" data-o="kazanc"><?= $out('kazanc') ?></td></tr>
        <tr><td>İstisna, indirim ve geçmiş yıl zararı</td><td class="r" data-o="indirim"><?= $out('indirim', true) ?></td></tr>
        <tr class="total"><td>Geçici vergi matrahı</td><td class="r" data-o="matrah"><?= $out('matrah') ?></td></tr>
        <tr><td>Vergi (<span data-o-oran>%<?= e($fmt($oranGoster)) ?></span>)</td><td class="r" data-o="vergi"><?= $out('vergi') ?></td></tr>
        <tr data-kurum-only<?= $kOnly ?>><td>İndirimli oran nedeniyle alınmayan vergi</td><td class="r" data-o="vazgecilen"><?= $out('vazgecilen', true) ?></td></tr>
        <tr data-kurum-only<?= $kOnly ?>><td>Asgari vergi matrahı</td><td class="r" data-o="asgariMatrah"><?= $out('asgariMatrah') ?></td></tr>
        <tr data-kurum-only<?= $kOnly ?>><td>Asgari kurumlar vergisi</td><td class="r" data-o="asgari"><?= $out('asgari') ?></td></tr>
        <tr data-kurum-only<?= $kOnly ?>><td>Asgari vergi nedeniyle eklenen fark</td><td class="r" data-o="asgariFark"><?= $out('asgariFark') ?></td></tr>
        <tr class="total"><td>Hesaplanan geçici vergi (kümülatif)</td><td class="r" data-o="hesaplanan"><?= $out('hesaplanan') ?></td></tr>
        <tr><td>Önceki dönemlerde ödenen geçici vergi</td><td class="r" data-o="onceki"><?= $out('onceki', true) ?></td></tr>
        <tr><td>Mahsup edilen stopaj (kümülatif)</td><td class="r" data-o="stopaj"><?= $out('stopaj', true) ?></td></tr>
        <tr class="total"><td>Ödenecek geçici vergi</td><td class="r" data-o="odenecek2"><?= $out('odenecek') ?></td></tr>
        <tr><td>Ödeme son günü</td><td class="r" data-o="sonGun"><?= e($p['sonGunler'][$ceyrek]) ?></td></tr>
      </tbody>
    </table>
    <ul class="result-note" data-o-notlar <?= $v && $v['notlar'] ? '' : 'hidden' ?>>
      <?php foreach ($v['notlar'] ?? [] as $n): ?><li><?= e($n) ?></li><?php endforeach; ?>
    </ul>
    <p class="result-note" data-o-kayma <?= $p['kaymaNotlari'][$ceyrek] !== '' ? '' : 'hidden' ?>><?= e($p['kaymaNotlari'][$ceyrek]) ?></p>
    <div class="result-actions">
      <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#gv-sonuc">Sonucu kopyala</button>
      <button class="btn btn-ghost btn-sm" type="button" data-print><?= icon('printer') ?> Yazdır</button>
    </div>
    <p class="result-note" data-o-param><?= e($paramNot($p)) ?></p>
    <p class="result-note">Yanılma payı: geçici vergi %10'u aşan oranda eksik beyan edilirse eksik kısım için vergi ziyaı cezası ve gecikme faizi uygulanır; %10'a kadar eksiklik için ceza yoktur (GVK mük. md. 120). Ödeme son günü izleyen ikinci ayın 17'sidir; tatile denk gelirse ilk iş gününe kayar. Kanunda beyan ayın 14'ü, ödeme 17'sidir; GİB uygulamasında beyan da 17'sine kadar verilir. Sonuç tahminidir; beyan öncesi mali müşavirinizle kontrol edin.</p>
  </section>
</div>

<section class="plan-wrap" data-plan-wrap <?= $v ? '' : 'hidden' ?>>
  <h2>Dönem dönem geçici vergi</h2>
  <div class="table-wrap" tabindex="0" aria-label="Dönem dönem geçici vergi tablosu, yatay kaydırılabilir">
    <table class="tbl" id="gv-dokum">
      <caption class="sr-only">Dönem dönem geçici vergi</caption>
      <thead><tr><th scope="col">Dönem</th><th scope="col" class="r">Matrah</th><th scope="col" class="r">Hesaplanan</th><th scope="col" class="r">Önceki ödenen</th><th scope="col" class="r">Stopaj</th><th scope="col" class="r">Ödenecek</th><th scope="col" class="r">Ödeme son günü</th></tr></thead>
      <tbody data-o-dokum>
        <?php foreach ($v['satirlar'] ?? [] as $r): ?>
        <tr><td><?= (int) $r['donem'] ?>. dönem (<?= e(Gv::DONEMLER[$r['donem']]) ?>)</td><td class="r"><?= e($sgn($r['matrah'])) ?></td><td class="r"><?= e($sgn($r['hesaplanan'])) ?></td><td class="r"><?= e($sgn($r['onceki'])) ?></td><td class="r"><?= e($sgn($r['stopaj'])) ?></td><td class="r"><?= e($sgn($r['odenecek'])) ?></td><td class="r"><?= e($r['sonGun']) ?></td></tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
  <div class="result-actions">
    <button class="btn btn-ghost btn-sm" type="button" data-copy-table="#gv-dokum">Tabloyu kopyala</button>
  </div>
</section>
<?php $this->end(); ?>
<?php $this->start('scripts'); ?>
<script type="application/json" id="gv-params"><?= json_encode(['paramlar' => $paramlar, 'donemler' => Gv::DONEMLER, 'alanlar' => Gv::ALANLAR, 'kurumAlanlari' => Gv::KURUM_ALANLARI], JSON_HEX_TAG | JSON_HEX_AMP | JSON_UNESCAPED_UNICODE) ?></script>
<script src="<?= e(asset('js/calc-kit.js')) ?>" defer></script>
<?= App\Core\Formul\Arac::istemciBlogu('gecicivergi') /* yayındaki formül (JSON veri bloğu) + formul.js; yoksa boş */ ?>
<script src="<?= e(asset('js/tools/gecicivergi.js')) ?>" defer></script>
<?php $this->end(); ?>
