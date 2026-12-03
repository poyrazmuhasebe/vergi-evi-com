<?php
/** @var App\Core\View $this */
use App\Core\AdminListe as L;
use App\Core\KurumTalep as KT;

$this->layout('layouts/admin', ['title' => 'Numara talepleri', 'active' => 'kurum-talepleri']);
$q = static function (array $ek) use ($f): string {
    $p = array_filter(array_merge(['durum' => $f['durum'] === 'bekliyor' ? '' : $f['durum'], 'tur' => $f['tur'], 'kurum' => $f['kurum'] ?: '', 'bas' => $f['bas'], 'bit' => $f['bit'], 'q' => $f['q']], $ek),
        static fn ($v) => $v !== '' && $v !== null);
    return admin_path('kurum-talepleri') . ($p ? '?' . http_build_query($p, '', '&', PHP_QUERY_RFC3986) : '');
};
$durumRozet = ['bekliyor' => 'badge-warn', 'onaylandi' => 'badge-ok', 'reddedildi' => ''];
?>
<div class="page-head"><h1>Numara talepleri</h1>
  <div class="row-gap">
    <a class="btn btn-ghost" href="<?= e(admin_path('kurum-numaralari')) ?>">Kurum numaraları</a>
    <form method="post" action="<?= e(admin_path('kurum-talepleri/temizle')) ?>"><?= csrf_field() ?>
      <button class="btn btn-ghost btn-sm" type="submit" data-confirm="90 günden eski reddedilmiş talepler kalıcı olarak silinsin mi? Bu işlem geri alınamaz.">Eski reddedilenleri temizle</button></form>
  </div>
</div>
<p class="muted">Ziyaretçilerin <a href="<?= e(path('/kurum-numaralari')) ?>#numara-talebi">Kurum Numaraları</a> sayfasından gönderdiği yeni numara, dahili ve düzeltme
talepleri. Talepler yönetici onayıyla rehbere işlenir ve sitede "<?= e(KT::KAYNAK_ETIKET) ?>" etiketiyle görünür. Açık IP saklanmaz; e-posta isteğe bağlıdır
ve yalnız talebe dönüş içindir. Bakım betiği e-postayı 1 yıl, IP özetini 30 gün sonra boşaltır; reddedilen talepleri 90 gün sonra siler (düğme aynı temizliği hemen yapar).</p>

<nav class="row-gap" aria-label="Duruma göre süz">
  <?php foreach (KT::DURUMLAR + ['tum' => 'Tümü'] as $k => $l): $n = $k === 'tum' ? array_sum($sayilar) : (int) ($sayilar[$k] ?? 0); ?>
    <a class="btn btn-sm <?= $f['durum'] === $k ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e($q(['durum' => $k === 'bekliyor' ? '' : $k, 'sayfa' => ''])) ?>"<?= $f['durum'] === $k ? ' aria-current="page"' : '' ?>><?= e($l) ?> (<?= $n ?>)</a>
  <?php endforeach; ?>
</nav>

<form method="get" class="card fld-row kt-adm-filtre liste-suzgec" role="search" aria-label="Talepleri süz" data-liste>
  <?php if ($f['durum'] !== 'bekliyor'): ?><input type="hidden" name="durum" value="<?= e($f['durum']) ?>"><?php endif; ?>
  <label class="fld fld-q"><span>Ara</span><input type="search" name="q" value="<?= e($f['q']) ?>" placeholder="Kurum, birim, telefon, açıklama" autocomplete="off" maxlength="80"></label>
  <label class="fld"><span>Tür</span><select name="tur"><option value="">Tümü</option><?php foreach (KT::TURLER as $k => $l): ?><option value="<?= e($k) ?>"<?= $f['tur'] === $k ? ' selected' : '' ?>><?= e($l) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Kurum</span><select name="kurum"><option value="">Tümü</option><?php foreach ($kurumlar as $k): ?><option value="<?= (int) $k['id'] ?>"<?= $f['kurum'] === (int) $k['id'] ? ' selected' : '' ?>><?= e($k['ad']) ?></option><?php endforeach; ?></select></label>
  <label class="fld"><span>Başlangıç</span><input type="date" name="bas" value="<?= e($f['bas']) ?>"></label>
  <label class="fld"><span>Bitiş</span><input type="date" name="bit" value="<?= e($f['bit']) ?>"></label>
  <div class="fld"><span>&nbsp;</span><button class="btn btn-ghost" type="submit">Süz</button></div>
</form>

<div data-liste-sonuc>
<p class="liste-ozet" role="status" aria-live="polite"><span><?= (int) $toplam ?> talep<?= $toplamSayfa > 1 ? ' · Sayfa ' . (int) $sayfa . ' / ' . (int) $toplamSayfa : '' ?></span>
  <?php if ($f['q'] !== '' || $f['tur'] !== '' || $f['kurum'] || $f['bas'] !== '' || $f['bit'] !== ''): ?> <a class="btn btn-ghost btn-sm" href="<?= e($q(['tur' => '', 'kurum' => '', 'bas' => '', 'bit' => '', 'q' => ''])) ?>" data-liste-temizle>Süzgeci temizle</a><?php endif; ?></p>
<div class="table-wrap"><table class="tbl">
  <thead><tr><th>#</th><th>Tarih</th><th>Tür</th><th>Kurum</th><th>Önerilen</th><th>Durum</th><th>E-posta</th><th>IP özeti</th><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <td><?= (int) $r['id'] ?></td>
      <td class="nowrap"><?= e(date('d.m.Y H:i', strtotime((string) $r['created_at']))) ?></td>
      <td><?= e(KT::TURLER[$r['tur']] ?? $r['tur']) ?></td>
      <td><?= $r['kurum_ad'] !== null ? L::vurgu((string) $r['kurum_ad'], $f['q']) : '<span class="badge badge-info">Yeni kurum</span> ' . L::vurgu((string) $r['kurum_adi'], $f['q']) ?></td>
      <td><?= e(implode(' · ', array_filter([(string) $r['birim'], (string) $r['telefon'], $r['dahili'] !== '' ? 'dahili ' . $r['dahili'] : '']))) ?>
        <?php if (KT::gsmMi((string) $r['telefon'])): ?> <span class="badge badge-warn" title="Cep telefonu kişisel olabilir">GSM</span><?php endif; ?></td>
      <td><span class="badge <?= e($durumRozet[$r['durum']] ?? '') ?>"><?= e(KT::DURUMLAR[$r['durum']] ?? $r['durum']) ?></span></td>
      <td><?= e(KT::epostaMaske((string) $r['eposta'])) ?></td>
      <td><code><?= e($r['ip_hash'] !== '' ? substr((string) $r['ip_hash'], 0, 8) . '…' : '') ?></code></td>
      <td class="actions"><a class="btn btn-ghost btn-sm" href="<?= e(admin_path('kurum-talepleri/' . (int) $r['id'])) ?>"><?= $r['durum'] === 'bekliyor' ? 'İncele' : 'Görüntüle' ?></a></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr class="liste-bos"><td colspan="9" class="muted"><?= $f['q'] !== '' || $f['tur'] !== '' || $f['kurum'] || $f['bas'] !== '' || $f['bit'] !== '' ? 'Süzgece uyan talep yok. <a href="' . e($q(['tur' => '', 'kurum' => '', 'bas' => '', 'bit' => '', 'q' => ''])) . '" data-liste-temizle>Süzgeci temizleyin</a>.' : 'Kayıt yok.' ?></td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php if ($toplamSayfa > 1): ?>
<nav class="pager row-gap" aria-label="Talep sayfaları">
  <?php for ($p = 1; $p <= $toplamSayfa; $p++): ?>
    <?php if ($p === $sayfa): ?><span class="btn btn-sm btn-primary" aria-current="page"><?= $p ?></span><?php else: ?><a class="btn btn-sm btn-ghost" href="<?= e($q(['sayfa' => $p > 1 ? (string) $p : ''])) ?>"><?= $p ?></a><?php endif; ?>
  <?php endfor; ?>
</nav>
<?php endif; ?>
</div>
<?= App\Core\AdminListe::betikler() ?>
