<?php
/** Ziyaretçi paneli alt notu: saklama, çerezsiz sayım, konum verisi atfı (DB-IP, CC BY 4.0). Değişken: $geo (GeoIp::bilgi()). */
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\GeoIp;
?>
<footer class="zy-not muted">
  <p>Kayıtlar çerezsizdir: tekil ziyaretçi, IP adresi ve tarayıcı kimliğinin günlük değişen gizli anahtarla üretilen özetidir (gün değişince aynı kişi yeni ziyaretçi sayılır).
  Tam IP içeren ayrıntı <?= (int) Depo::SAKLAMA_GUN ?> gün sonra silinir; yalnız anonim günlük/saatlik toplamlar kalır. Yönetim paneli istekleri sayılmaz. IP içeren ekranların açılışı işlem kaydına yazılır.</p>
  <p><?php if ($geo): ?><a href="<?= e(GeoIp::ATIF_URL) ?>" target="_blank" rel="noopener noreferrer">IP Geolocation by DB-IP</a> — <?= e(GeoIp::ATIF) ?> Sürüm: <?= e((string) ($geo['surum'] ?? '?')) ?>.
  <?php else: ?>Konum veritabanı kurulu değil: konumlar "Bilinmiyor" görünür. Sunucuda <code>php app/cli/geoip-guncelle.php</code> çalıştırın (DB-IP Lite, CC BY 4.0; ayda bir güncellenir).<?php endif; ?></p>
</footer>
