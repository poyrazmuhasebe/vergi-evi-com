<?php /** @var App\Core\View $this */ use App\Core\AdminListe as L; $this->layout('layouts/admin', ['title' => 'Parametre dönemleri', 'active' => 'parametreler']);
$suzgec = L::etkin($f);
/** Temel (varsayılan) değer: kısa ise tamamı, uzun/JSON ise kısaltılmış + "tamamını gör" */
$temel = static function (string $v): string {
    if ($v === '') {
        return '<em>(boş)</em>';
    }
    if (mb_strlen($v) <= 40 && !str_contains($v, "\n")) {
        return '<code class="params-base">' . e($v) . '</code>';
    }
    return '<code class="params-base">' . e(mb_substr(preg_replace('/\s+/u', ' ', $v) ?? '', 0, 40)) . '…</code><details class="ayar-tam"><summary>tamamını gör</summary><pre>' . e($v) . '</pre></details>';
}; ?>
<div class="page-head"><h1>Parametre dönemleri</h1></div>
<p class="muted">Araçların kullandığı oran ve tutarların <strong>temel değerleri</strong> (<?= (int) $baseYear ?>) <a href="<?= e(admin_path('ayarlar')) ?>#parametreler">Site Ayarları → Yıllık Parametreler</a>
bölümündedir. Yeni yıl ya da yıl içi değişiklik için burada <strong>yürürlük tarihli bir dönem</strong> açın, yalnızca değişen değerleri girin ve Resmî Gazete'de
yayımlandığı gün <strong>Yayına al</strong>'a basın. Taslak dönem sitede kullanılmaz; oran sayfalarında "bekleniyor" görünür. Boş bıraktığınız parametre temel değerinden devam eder.</p>

<section class="card">
  <h2>Yeni dönem</h2>
  <form method="post" action="<?= e(admin_path('parametreler/donem')) ?>" class="params-new">
    <?= csrf_field() ?>
    <label class="fld"><span>Yürürlük tarihi</span><input type="date" name="valid_from" required value="<?= e(((int) $baseYear + 1) . '-01-01') ?>"></label>
    <label class="fld"><span>Kaynak (isteğe bağlı, ör. Resmî Gazete tarih/sayı)</span><input type="text" name="note" maxlength="255"></label>
    <button class="btn btn-primary" type="submit">Taslak dönem ekle</button>
  </form>
</section>

<?php if ($periods): ?>
<form method="get" class="liste-suzgec" role="search" aria-label="Parametreleri süz" data-liste="yerel"<?= $suzgec ? ' data-liste-sunucu' : '' ?>>
  <label class="fld fld-q"><span>Parametre ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Parametre adı ya da anahtarı" autocomplete="off" maxlength="80"></label>
  <label class="check liste-suzgec-onay"><input type="checkbox" name="dolu" value="1"<?= $f['dolu'] === '1' ? ' checked' : '' ?>> Yalnız dönemde değeri girilenler</label>
  <div class="fld liste-suzgec-dugme"><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>
<?php endif; ?>
<div data-liste-sonuc>
<?php $toplamSatir = 0; $gorunen = 0;
// Aramaya uyan parametreler (ortak akıllı arama, AdminListe::suz; yazım hatası kuralı tüm listeye göre)
$eslesen = array_flip(array_map(static fn ($k) => (string) $k['skey'], L::suz($keys, $f['q'], static fn ($k) => [(string) $k['label'], (string) $k['skey']])));
foreach ($periods as $p) { foreach ($keys as $k) { if ($k['skey'] === 'parametre_yili') { continue; } $toplamSatir++;
    if (isset($eslesen[(string) $k['skey']]) && ($f['dolu'] === '' || ($p['values'][$k['skey']] ?? '') !== '')) { $gorunen++; } } }
if ($periods): ?><?= L::ozet('parametreler', $f, $gorunen, $toplamSatir, 1, 1, 'dönem satırı') ?><?php endif; ?>
<?php if ($periods && $suzgec && !$gorunen): ?><?= L::bos('parametreler', $f) ?><?php endif; ?>
<?php if (!$periods): ?>
  <p class="muted">Henüz dönem yok; tüm araçlar temel değerleri kullanıyor.</p>
<?php endif; ?>

<?php foreach ($periods as $date => $p): $live = ($p['status'] ?? '') === 'yayinda'; ?>
<section class="card" id="d<?= e($date) ?>">
  <div class="page-head">
    <h2><?= e(tr_date($date)) ?> tarihinden itibaren <span class="badge <?= $live ? 'badge-ok' : 'badge-warn' ?>"><?= $live ? 'Yayında' : 'Taslak' ?></span></h2>
    <div class="actions">
      <form method="post" action="<?= e(admin_path('parametreler/durum')) ?>"><?= csrf_field() ?>
        <input type="hidden" name="valid_from" value="<?= e($date) ?>"><input type="hidden" name="durum" value="<?= $live ? 'taslak' : 'yayinda' ?>">
        <button class="btn <?= $live ? 'btn-ghost' : 'btn-primary' ?> btn-sm" type="submit"><?= $live ? 'Taslağa al' : 'Yayına al' ?></button></form>
      <?php if (!$live): ?>
      <form method="post" action="<?= e(admin_path('parametreler/sil')) ?>" data-confirm="Bu taslak dönem ve girilen tüm değerleri silinsin mi?"><?= csrf_field() ?>
        <input type="hidden" name="valid_from" value="<?= e($date) ?>"><button class="btn btn-ghost btn-sm" type="submit"><?= icon('trash') ?> Sil</button></form>
      <?php endif; ?>
    </div>
  </div>
  <form method="post" action="<?= e(admin_path('parametreler/kaydet')) ?>" data-ayar-form data-ayar-tur="parametre">
    <?= csrf_field() ?>
    <button type="submit" class="sr-only" tabindex="-1" aria-hidden="true">Dönem değerlerini kaydet</button>
    <input type="hidden" name="valid_from" value="<?= e($date) ?>">
    <label class="fld"><span>Kaynak</span><input type="text" name="note" maxlength="255" value="<?= e($p['note'] ?? '') ?>"></label>
    <div class="table-wrap"><table class="tbl params-tbl">
      <thead><tr><th>Parametre</th><th>Varsayılan (temel değer, <?= (int) $baseYear ?>)</th><th>Bu dönemdeki değer</th></tr></thead>
      <tbody>
      <?php foreach ($keys as $k): if ($k['skey'] === 'parametre_yili') { continue; }
          $cur = $p['values'][$k['skey']] ?? ''; $long = strlen((string) $k['svalue']) > 40 || str_starts_with(trim((string) $k['svalue']), '[');
          if (!isset($eslesen[(string) $k['skey']]) || ($f['dolu'] === '1' && $cur === '')) { continue; } ?>
        <tr class="<?= $cur !== '' ? 'is-set' : '' ?>" data-ayar="<?= e($k['skey']) ?>" data-ara="<?= e(L::metin((string) $k['label'], (string) $k['skey'])) ?>" data-f-dolu="<?= $cur !== '' ? '1' : '0' ?>">
          <td><label for="v-<?= e($date . $k['skey']) ?>" data-vurgu><?= L::vurgu((string) ($k['label'] ?: $k['skey']), $f['q']) ?></label><br><small class="muted"><code><?= e($k['skey']) ?></code></small></td>
          <td><?= $temel((string) $k['svalue']) ?></td>
          <td><?php if ($long): ?>
            <textarea id="v-<?= e($date . $k['skey']) ?>" name="v[<?= e($k['skey']) ?>]" rows="2" class="code" placeholder="Boş: temel değer kullanılır"><?= e($cur) ?></textarea>
          <?php else: ?>
            <input id="v-<?= e($date . $k['skey']) ?>" type="text" name="v[<?= e($k['skey']) ?>]" value="<?= e($cur) ?>" placeholder="Boş: temel değer kullanılır">
          <?php endif; ?>
            <div class="ayar-alt">
              <span class="badge badge-info" data-ayar-rozet<?= $cur !== '' ? '' : ' hidden' ?>>Dönem değeri var</span>
              <span class="ayar-dugmeler">
                <button type="submit" class="btn btn-ghost btn-sm" formaction="<?= e(admin_path('parametreler/uygula')) ?>" name="_uygula" value="<?= e($k['skey']) ?>" data-ayar-uygula aria-label="Uygula: <?= e($k['label'] ?: $k['skey']) ?>">Uygula</button>
                <button type="submit" class="btn btn-ghost btn-sm" formaction="<?= e(admin_path('parametreler/varsayilan')) ?>" name="_varsayilan" value="<?= e($k['skey']) ?>" data-ayar-varsayilan
                  aria-label="Varsayılana (temel değere) dön: <?= e($k['label'] ?: $k['skey']) ?>"<?= $cur !== '' ? '' : ' disabled' ?>>Varsayılana dön</button>
              </span>
              <span class="ayar-durum" role="status" aria-live="polite" data-ayar-durum></span>
            </div></td>
        </tr>
      <?php endforeach; ?>
      </tbody>
    </table></div>
    <p><button class="btn btn-primary" type="submit">Dönem değerlerini kaydet</button></p>
  </form>
</section>
<?php endforeach; ?>
</div>
<?= L::betikler() ?>
<script src="<?= e(asset('js/admin-ayar.js')) ?>" defer></script>
