<?php
/**
 * Otomatik güncelleme: onay bekleyen tek öneri kartı (index ve "Güncelleme notları" ekranı ortak). Değişkenler: $o (Geçmiş satırı,
 * Yonetici::gecmisSatiri), $oneriTaban (…/oneri; form yolu {taban}/{id}/onayla|reddet), $kaynakAdi (kod => ad), $don ('' | 'notlar':
 * JS kapalıyken işlemden sonra dönülecek ekran). Onay/ret mevcut uçlara gider (CSRF; data-confirm admin.js). Tüm metinler e() ile.
 *
 * @var App\Core\View $this
 */
$o = isset($o) && is_array($o) ? $o : [];
$kaynakAdi = isset($kaynakAdi) && is_array($kaynakAdi) ? $kaynakAdi : [];
$oneriTaban = isset($oneriTaban) && $oneriTaban !== '' ? rtrim((string) $oneriTaban, '/') : admin_path('otomatik-guncelleme/oneri');
$don = isset($don) && $don === 'notlar' ? 'notlar' : '';
$zaman = static fn (?string $t): string => $t ? (($ts = strtotime($t)) !== false ? date('d.m.Y H:i', $ts) : $t) : '';
$deger = static function ($v): string {
    if ($v === null || $v === '') {
        return '<em class="muted">(yok)</em>';
    }
    $v = is_scalar($v) ? (string) $v : (string) json_encode($v, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
    if (mb_strlen($v) <= 48 && !str_contains($v, "\n")) {
        return '<code>' . e($v) . '</code>';
    }
    return '<code>' . e(mb_substr(preg_replace('/\s+/u', ' ', $v) ?? '', 0, 48)) . '…</code><details class="ayar-tam"><summary>tamamını gör</summary><pre>' . e($v) . '</pre></details>';
};
$degO = $o['degisiklikler'] ?? [];
$degO = is_string($degO) ? (array) json_decode($degO, true) : (array) $degO;
$degO = array_values(array_filter($degO, 'is_array'));
$oid = (int) ($o['id'] ?? 0);
$kodO = (string) ($o['kod'] ?? '');
$donAlan = $don !== '' ? '<input type="hidden" name="don" value="notlar">' : '';
?>
    <article class="og-oneri" aria-labelledby="og-oneri-<?= $oid ?>">
      <header class="og-oneri-bas">
        <h3 id="og-oneri-<?= $oid ?>"><?= e((string) ($o['kaynak_ad'] ?? ($kaynakAdi[$kodO] ?? $kodO))) ?></h3>
        <small class="muted"><?= e($zaman((string) ($o['zaman'] ?? ''))) ?><?php if (!empty($o['mesaj'])): ?> · <?= e((string) $o['mesaj']) ?><?php endif; ?></small>
      </header>
      <div class="table-wrap"><table class="tbl og-fark">
        <thead><tr><th scope="col">Parametre</th><th scope="col">Dönem / yürürlük</th><th scope="col">Eski değer</th><th scope="col">Yeni değer</th><th scope="col">Açıklama</th></tr></thead>
        <tbody>
        <?php foreach ($degO as $d): ?>
          <tr>
            <td data-etiket="Parametre"><strong><?= e((string) ($d['param_adi'] ?? $d['param'] ?? '')) ?></strong><br><small class="muted"><code><?= e((string) ($d['param'] ?? '')) ?></code></small>
              <?php if (array_key_exists('guvenli', $d) && !$d['guvenli']): ?><br><span class="badge badge-warn">denetim gerekli</span><?php endif; ?></td>
            <td data-etiket="Dönem / yürürlük" class="nowrap"><?php if (($d['tur'] ?? '') === 'takvim'): ?>Takvim kaydı #<?= e((string) ($d['anahtar'] ?? '')) ?><br><small class="muted">son gün</small>
              <?php elseif (!empty($d['anahtar'])): ?><?= e((string) $d['anahtar']) ?> <small class="muted">(yeni satır)</small>
              <?php else: ?><?= !empty($d['valid_from']) ? e(tr_date((string) $d['valid_from'])) : '—' ?><?php endif; ?></td>
            <td data-etiket="Eski değer" class="og-eski"><?= $deger($d['eski'] ?? null) ?></td>
            <td data-etiket="Yeni değer" class="og-yeni"><?= $deger($d['yeni'] ?? null) ?></td>
            <td data-etiket="Açıklama"><?= e((string) ($d['aciklama'] ?? '')) ?><?php if (!empty($d['neden'])): ?><br><small class="og-neden">Neden onay gerekiyor: <?= e((string) $d['neden']) ?></small><?php endif; ?>
              <?php if (!empty($d['not'])): ?><br><small class="muted og-not"><?= e((string) $d['not']) ?></small><?php endif; ?>
              <?php $tm = ($d['tur'] ?? '') === 'takvim' && is_array($d['takvim_metin'] ?? null) ? $d['takvim_metin'] : null; ?>
              <?php if ($tm !== null): ?>
              <dl class="og-takvim-metin">
                <dt>Onayla yazılacak açıklama</dt><dd><?= e((string) ($tm['yeni_aciklama'] ?? '')) ?><?php if (($tm['eski_aciklama'] ?? '') !== ($tm['yeni_aciklama'] ?? '')): ?><br><small class="muted">Şu an: <?= e((string) ($tm['eski_aciklama'] ?? '')) ?></small><?php else: ?> <small class="muted">(değişmiyor)</small><?php endif; ?></dd>
                <dt>Onayla yazılacak dayanak</dt><dd><?= ($tm['yeni_kaynak'] ?? '') !== '' ? e((string) $tm['yeni_kaynak']) : '<em class="muted">(yok)</em>' ?><?php if (($tm['eski_kaynak'] ?? '') !== ($tm['yeni_kaynak'] ?? '')): ?><br><small class="muted">Şu an: <?= ($tm['eski_kaynak'] ?? '') !== '' ? e((string) $tm['eski_kaynak']) : '(yok)' ?></small><?php else: ?> <small class="muted">(değişmiyor)</small><?php endif; ?></dd>
              </dl>
              <?php endif; ?></td>
          </tr>
        <?php endforeach; ?>
        <?php if (!$degO): ?><tr><td colspan="5" class="muted">Değişiklik ayrıntısı yok.</td></tr><?php endif; ?>
        </tbody>
      </table></div>
      <?= $this->insert('admin/otomatik-guncelleme/_golge-ozeti', ['golge' => is_array($o['golge'] ?? null) ? $o['golge'] : null,
          'baslik' => 'Gölge denetimi (öneri oluşurken)']) ?>
      <div class="og-oneri-islem">
        <form method="post" action="<?= e($oneriTaban . '/' . $oid . '/onayla') ?>" data-confirm="Bu öneri uygulansın mı? Değerler araçlarda hemen kullanılmaya başlar."><?= csrf_field() ?><?= $donAlan ?>
          <button class="btn btn-primary btn-sm" type="submit"><?= icon('check') ?> Onayla ve uygula</button></form>
        <form method="post" action="<?= e($oneriTaban . '/' . $oid . '/reddet') ?>" data-confirm="Bu öneri reddedilsin mi?"><?= csrf_field() ?><?= $donAlan ?>
          <button class="btn btn-ghost btn-sm" type="submit"><?= icon('ban') ?> Reddet</button></form>
      </div>
      <p class="muted og-oneri-not"><small>Onayda değer yeniden doğrulanır ve yeniden gölge denetiminden geçer; bozan değer onayla da uygulanmaz.</small></p>
    </article>
