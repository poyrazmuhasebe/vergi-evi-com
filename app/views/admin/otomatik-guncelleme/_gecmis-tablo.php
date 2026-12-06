<?php
/**
 * Otomatik güncelleme: geçmiş tablosu (index ve gecmis görünümleri ortak). Değişkenler: $rows (Geçmiş satırı listesi),
 * $kaynakAdi (kod => ad), $geriAlTaban (…/gecmis; satır yolu {taban}/{id}/geri-al). Sözleşme: otomatik-guncelleme/altyapi/GORUNUM-VERILERI.md
 *
 * @var App\Core\View $this
 */
$rows = isset($rows) && is_array($rows) ? array_values($rows) : [];
$kaynakAdi = isset($kaynakAdi) && is_array($kaynakAdi) ? $kaynakAdi : [];
$geriAlTaban = isset($geriAlTaban) && $geriAlTaban !== '' ? rtrim((string) $geriAlTaban, '/') : admin_path('otomatik-guncelleme/gecmis');
$zaman = static fn (?string $t): string => $t ? (($ts = strtotime($t)) !== false ? date('d.m.Y H:i', $ts) : $t) : '';
$deger = static function ($v): string {
    if ($v === null || $v === '') {
        return '<em class="muted">—</em>';
    }
    $v = is_scalar($v) ? (string) $v : (string) json_encode($v, JSON_UNESCAPED_UNICODE);
    if (mb_strlen($v) <= 48 && !str_contains($v, "\n")) {
        return '<code>' . e($v) . '</code>';
    }
    return '<code>' . e(mb_substr(preg_replace('/\s+/u', ' ', $v) ?? '', 0, 48)) . '…</code><details class="ayar-tam"><summary>tamamını gör</summary><pre>' . e($v) . '</pre></details>';
};
?>
<div class="table-wrap"><table class="tbl og-gecmis-tbl">
  <thead><tr><th scope="col">Zaman</th><th scope="col">Tetik</th><th scope="col">Kaynak</th><th scope="col">Sonuç</th><th scope="col">Değişiklikler</th><th scope="col"><span class="sr-only">İşlem</span></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $g):
      $gid = (int) ($g['id'] ?? 0); $kodG = (string) ($g['kod'] ?? '');
      $degG = $g['degisiklikler'] ?? [];
      $degG = is_string($degG) ? (array) json_decode($degG, true) : (array) $degG;
      $degG = array_values(array_filter($degG, 'is_array'));
      $onay = (string) ($g['onay_durumu'] ?? 'yok'); $uyg = !empty($g['uygulandi']); $dur = (string) ($g['durum'] ?? ''); $tetik = (string) ($g['tetik'] ?? '');
      $geriAlinabilir = array_key_exists('geri_alinabilir', $g) ? !empty($g['geri_alinabilir']) : ($uyg && $onay !== 'geri_alindi'); ?>
    <tr>
      <td data-etiket="Zaman" class="nowrap"><?= e($zaman((string) ($g['zaman'] ?? ''))) ?></td>
      <td data-etiket="Tetik"><?= $tetik === 'cron' ? 'Cron (otomatik)' : ($tetik === 'panel' ? 'Panel' : e($tetik !== '' ? $tetik : '—')) ?>
        <?php if (!empty($g['admin_adi'])): ?><br><small class="muted"><?= e((string) $g['admin_adi']) ?></small><?php endif; ?></td>
      <td data-etiket="Kaynak"><?= e((string) ($g['kaynak_ad'] ?? ($kaynakAdi[$kodG] ?? $kodG))) ?></td>
      <td data-etiket="Sonuç">
        <?php if ($dur === 'izleme'): ?><span class="badge badge-info">Düzenleme bildirimi</span> <?= $onay === 'incelendi' ? '<span class="badge badge-ok">İncelendi</span>' : '<span class="badge badge-warn">İncelenecek</span>' ?>
        <?php elseif ($onay === 'geri_alindi'): ?><span class="badge">Geri alındı</span>
        <?php elseif ($onay === 'bekliyor'): ?><span class="badge badge-warn">Onay bekliyor</span>
        <?php elseif ($onay === 'reddedildi'): ?><span class="badge">Reddedildi</span>
        <?php elseif ($uyg): ?><span class="badge badge-ok">Güncellendi<?= $onay === 'onaylandi' ? ' (onaylı)' : '' ?></span>
        <?php elseif ($dur === 'hata'): ?><span class="badge badge-err">Hata</span>
        <?php elseif ($dur === 'karantina'): ?><span class="badge badge-err">Karantina (uygulanmadı)</span><?php if (!empty($g['karantina']['alarm'])): ?> <span class="badge badge-err og-alarm">ALARM: elle denetleyin</span><?php endif; ?>
        <?php elseif ($dur === 'okunamadi'): ?><span class="badge badge-err">Okunamadı</span>
        <?php elseif ($dur === 'eksik'): ?><span class="badge badge-warn">Eksik</span>
        <?php elseif ($dur === 'guncelleme_var'): ?><span class="badge badge-info">Güncelleme var</span>
        <?php else: ?><span class="badge badge-ok">Güncel</span><?php endif; ?>
        <?php if (!empty($g['mesaj'])): ?><br><small class="muted og-mesaj"><?= e(mb_strimwidth((string) $g['mesaj'], 0, 160, '…')) ?></small><?php endif; ?></td>
      <td data-etiket="Değişiklikler"><?php $bil = is_array($g['bildirim'] ?? null) ? $g['bildirim'] : null;
        if ($bil !== null && preg_match('#^https://#', (string) ($bil['url'] ?? ''))): ?><a href="<?= e((string) $bil['url']) ?>" target="_blank" rel="noopener noreferrer">Düzenleme metni<span class="sr-only"> (yeni sekmede açılır)</span></a>
          <?php if (!empty($bil['konu'])): ?><br><small class="muted"><?= e((string) $bil['konu']) ?></small><?php endif; ?>
        <?php elseif ($degG): ?><details class="og-param"><summary><?= count($degG) ?> değişiklik</summary><ul class="og-degisim">
          <?php foreach ($degG as $d): ?><li><strong><?= e((string) ($d['param_adi'] ?? $d['param'] ?? '')) ?></strong><?php
            if (!empty($d['anahtar'])): ?> · <?= e((string) $d['anahtar']) ?><?php elseif (!empty($d['valid_from'])): ?> · <?= e(tr_date((string) $d['valid_from'])) ?><?php endif; ?>:
            <span class="og-eski"><?= $deger($d['eski'] ?? null) ?></span> → <span class="og-yeni"><?= $deger($d['yeni'] ?? null) ?></span>
            <?php if (array_key_exists('uygulandi', $d) && !$d['uygulandi'] && $uyg): ?><small class="muted">(uygulanmadı)</small><?php endif; ?>
            <?php if (!empty($d['not']) && !empty($d['uygulandi'])): ?><br><small class="muted og-not"><?= e((string) $d['not']) ?></small><?php endif; ?></li><?php endforeach; ?>
        </ul></details><?php else: ?><span class="muted">—</span><?php endif; ?></td>
      <td class="actions" data-etiket="İşlem"><?php if ($geriAlinabilir && $gid > 0): ?>
        <form method="post" action="<?= e($geriAlTaban . '/' . $gid . '/geri-al') ?>" data-confirm="Bu güncelleme geri alınsın mı? Önceki değerler geri yüklenir."><?= csrf_field() ?>
          <button class="btn btn-ghost btn-sm" type="submit"><?= icon('refresh') ?> Geri al</button></form>
      <?php endif; ?></td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table></div>
