<?php
/** @var App\Core\View $this */
use App\Core\AdminListe;
use App\Core\IslemKaydi;

$this->layout('layouts/admin', ['title' => 'İşlem kaydı', 'active' => 'islem-kaydi']);
$temel = ['yonetici' => $f['yonetici'] ?: '', 'islem' => $f['islem'], 'aralik' => $f['aralik'] === 'ozel' ? '' : $f['aralik'],
    'bas' => $f['aralik'] === 'ozel' ? $f['bas'] : '', 'bit' => $f['aralik'] === 'ozel' ? $f['bit'] : '', 'ara' => $f['ara']];
$q = static function (array $ek, string $yol = 'islem-kaydi') use ($temel): string {
    $p = array_filter(array_merge($temel, $ek), static fn ($v) => $v !== '' && $v !== null && $v !== 0);
    return admin_path($yol) . ($p ? '?' . http_build_query($p, '', '&', PHP_QUERY_RFC3986) : '');
};
$tr = static fn (string $d): string => date('d.m.Y', (int) strtotime($d));
?>
<div class="page-head"><h1>İşlem kaydı</h1>
  <?php if ($tamYonetici): ?><a class="btn btn-ghost" href="<?= e($q(['sayfa' => ''], 'islem-kaydi/disa-aktar')) ?>" download><?= icon('download') ?> CSV indir</a><?php endif; ?>
</div>
<p class="muted">Yönetim panelindeki girişler, değişiklikler ve güvenlik olayları (en yeni üstte). Parola, doğrulama kodu ve benzeri gizli
bilgiler kayda yazılmaz; değişikliklerde e-posta adresleri maskeli, gizli alanlar yalnız "değişti" olarak görünür.</p>

<nav class="hesap-araliklar" aria-label="Hızlı tarih aralığı">
  <?php foreach (IslemKaydi::ARALIKLAR as $kod => $ad): ?>
    <a class="btn btn-sm <?= $f['aralik'] === $kod ? 'btn-primary' : 'btn-ghost' ?>" href="<?= e($q(['aralik' => $kod, 'bas' => '', 'bit' => '', 'sayfa' => ''])) ?>"<?= $f['aralik'] === $kod ? ' aria-current="true"' : '' ?>><?= e($ad) ?></a>
  <?php endforeach; ?>
</nav>

<form method="get" class="card fld-row guv-filtre hesap-suzgec" aria-label="İşlem kaydını süz">
  <label class="fld"><span>Yönetici</span><select name="yonetici"><option value="">Tümü</option>
    <?php foreach ($admins as $a): ?><option value="<?= (int) $a['id'] ?>"<?= $f['yonetici'] === (int) $a['id'] ? ' selected' : '' ?>><?= e($a['username']) ?><?= $a['name'] !== '' ? ' (' . e($a['name']) . ')' : '' ?></option><?php endforeach; ?>
  </select></label>
  <label class="fld"><span>İşlem</span><select name="islem"><option value="">Tümü</option>
    <?php foreach ($actions as $ac): ?><option value="<?= e($ac) ?>"<?= $f['islem'] === $ac ? ' selected' : '' ?>><?= e($ac) ?></option><?php endforeach; ?>
  </select></label>
  <label class="fld"><span>Başlangıç (özel aralık)</span><input type="date" name="bas" value="<?= e($f['bas']) ?>"></label>
  <label class="fld"><span>Bitiş (özel aralık)</span><input type="date" name="bit" value="<?= e($f['bit']) ?>"></label>
  <label class="fld"><span>Ayrıntı / hedefte ara</span><input type="search" name="ara" maxlength="<?= (int) AdminListe::MAX_Q ?>" value="<?= e($f['ara']) ?>"></label>
  <div class="fld"><span>&nbsp;</span><div class="row-gap"><button class="btn btn-primary" type="submit">Süz</button><a class="btn btn-ghost" href="<?= e(admin_path('islem-kaydi')) ?>">Temizle</a></div></div>
</form>

<?= AdminListe::kesikNotu($kesik, $aramaSiniri) ?>
<p class="muted"><?= (int) $total ?> kayıt
  <?php if ($f['bas'] !== '' || $f['bit'] !== ''): ?> · <?= $f['bas'] !== '' ? e($tr($f['bas'])) : '…' ?> – <?= $f['bit'] !== '' ? e($tr($f['bit'])) : '…' ?><?php endif; ?>
  <?= $pages > 1 ? ' · Sayfa ' . (int) $page . ' / ' . (int) $pages : '' ?></p>
<div class="table-wrap"><table class="tbl guv-kayit hesap-kayit">
  <thead><tr><th>Tarih</th><th>Yönetici</th><th>İşlem</th><th>Hedef ve ayrıntı</th><th>IP / tarayıcı</th></tr></thead>
  <tbody>
  <?php foreach ($rows as $l): $deg = IslemKaydi::degisiklikleriCoz($l['changes'] ?? null); ?>
    <tr>
      <td class="nowrap"><?= e(date('d.m.Y H:i:s', (int) strtotime($l['created_at']))) ?></td>
      <td><?= $l['username'] !== null ? '<a href="' . e($q(['yonetici' => (int) $l['admin_id'], 'sayfa' => ''])) . '">' . e($l['username']) . '</a>' : ((int) $l['admin_id'] > 0 ? '#' . (int) $l['admin_id'] : '—') ?></td>
      <td><a href="<?= e($q(['islem' => $l['action'], 'sayfa' => ''])) ?>"><code><?= e($l['action']) ?></code></a></td>
      <td class="guv-ayrinti">
        <?php if ((string) ($l['target'] ?? '') !== ''): ?><span class="hesap-hedef"><?= AdminListe::vurgu((string) $l['target'], $f['ara']) ?></span><?php endif; ?>
        <?= AdminListe::vurgu((string) $l['detail'], $f['ara']) ?>
        <?php if ($deg): ?>
          <details class="hesap-degisiklik"><summary><?= count($deg) ?> değişiklik</summary>
            <table class="tbl"><thead><tr><th>Alan</th><th>Eski</th><th>Yeni</th></tr></thead><tbody>
            <?php foreach ($deg as [$alan, $eski, $yeni]): ?><tr><td><?= e($alan) ?></td><td><?= e($eski) ?></td><td><?= e($yeni) ?></td></tr><?php endforeach; ?>
            </tbody></table>
          </details>
        <?php endif; ?>
      </td>
      <td class="nowrap"><?= e($l['ip']) ?><?php if ((string) ($l['ua'] ?? '') !== ''): ?><br><small class="muted"><?= e($l['ua']) ?></small><?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="muted">Bu süzgece uyan kayıt yok.</td></tr><?php endif; ?>
  </tbody>
</table></div>
<?php if ($pages > 1): ?>
<nav class="row-gap guv-sayfalar" aria-label="Sayfalar">
  <?php if ($page > 1): ?><a class="btn btn-ghost btn-sm" href="<?= e($q(['sayfa' => $page - 1])) ?>" rel="prev">← Önceki</a><?php endif; ?>
  <span class="muted">Sayfa <?= (int) $page ?> / <?= (int) $pages ?></span>
  <?php if ($page < $pages): ?><a class="btn btn-ghost btn-sm" href="<?= e($q(['sayfa' => $page + 1])) ?>" rel="next">Sonraki →</a><?php endif; ?>
</nav>
<?php endif; ?>

<section class="card guv-kart hesap-saklama" aria-labelledby="hesap-saklama-b">
  <h2 id="hesap-saklama-b">Kayıt saklama süresi</h2>
  <p>Şu an: <strong><?= e(IslemKaydi::SAKLAMA_SECENEK[$saklama]) ?></strong>.
    <?php if ($enEski): ?>En eski kayıt: <?= e(date('d.m.Y', (int) strtotime((string) $enEski))) ?>.<?php endif; ?>
    Süreden eski kayıtlar saatlik bakım görevinde (<code>app/cli/bakim.php</code>) kalıcı olarak silinir.</p>
  <?php if ($tamYonetici): ?>
    <form method="post" action="<?= e(admin_path('islem-kaydi/saklama')) ?>" class="row-gap hesap-saklama-form">
      <?= csrf_field() ?>
      <label class="fld"><span>Saklama süresi</span><select name="saklama">
        <?php foreach (IslemKaydi::SAKLAMA_SECENEK as $gun => $ad): ?><option value="<?= (int) $gun ?>"<?= $gun === $saklama ? ' selected' : '' ?>><?= e($ad) ?></option><?php endforeach; ?>
      </select></label>
      <button class="btn btn-primary" type="submit" data-confirm="Saklama süresi değiştirilsin mi? Kısaltırsanız eski kayıtlar bir sonraki bakımda silinir.">Kaydet</button>
    </form>
    <p class="muted">KVKK Aydınlatma Metni yönetici işlem kayıtları için 2 yıl der; süreyi değiştirirseniz metni de güncelleyin.</p>
  <?php endif; ?>
</section>
