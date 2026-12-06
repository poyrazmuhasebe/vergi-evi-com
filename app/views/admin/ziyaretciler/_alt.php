<?php
/** Ziyaretçi paneli alt notu: sayım yöntemi (dürüst sınırlar), saklama, konum verisi atfı (DB-IP, CC BY 4.0). Değişken: $geo (GeoIp::bilgi()). */
use App\Core\Ziyaretci\Depo;
use App\Core\Ziyaretci\GeoIp;
?>
<footer class="zy-not muted">
  <p><strong>Nasıl sayılır?</strong> Tekil ziyaretçi çerezsiz ve yaklaşık sayılır (IP + tarayıcı + dil, günlük; aynı ağdaki aynı tarayıcılı kişiler tek sayılabilir;
  günler arası geri dönen ziyaretçi bilinmez). Ziyaret: 30 dakika hareketsizlikle biter. IP adresi değişen kişi site içi bir sayfadan geldiyse
  ziyareti sürer (aynı tarayıcı ve dil, o gün ilk kez görülen IP); bu durumda ziyaret bir, tekil kişi iki sayılır. Tekil kişi bütün ekranlarda aynı tanımdandır. Sayfa görüntüleme her başarılı sayfa açılışında bir artar;
  form gönderimleri ve hatalı istekler ayrı sayılır. Botlar, şüpheli trafik ve yönetici (iç) trafiği varsayılan olarak sayılara katılmaz.</p>
  <p>Tam IP <?= (int) Depo::IP_TAM_GUN ?> gün sonra maskelenir (IPv4 son bölüm, IPv6 /48 sonrası), ayrıntı <?= (int) Depo::SAKLAMA_GUN ?> gün sonra silinir;
  yalnız kimliği doğrudan belirlemeyen günlük/saatlik toplamlar ve IP/tarayıcı içermeyen ziyaret özetleri (<?= (int) Depo::ZIYARET_SAKLAMA_GUN ?> gün; <?= (int) Depo::SAKLAMA_GUN ?> günden sonra
  başlangıç ve bitiş zamanı saat düzeyine yuvarlanır, yedeklere girmez) kalır. Yönetim paneli istekleri sayılmaz. IP içeren ekranların açılışı işlem kaydına yazılır.</p>
  <p><?php if ($geo): ?><a href="<?= e(GeoIp::ATIF_URL) ?>" target="_blank" rel="noopener noreferrer">IP Geolocation by DB-IP</a> — <?= e(GeoIp::ATIF) ?> Sürüm: <?= e((string) ($geo['surum'] ?? '?')) ?>.
  <?php else: ?>Konum veritabanı kurulu değil: konumlar "Bilinmiyor" görünür. Sunucuda <code>php app/cli/geoip-guncelle.php</code> çalıştırın (DB-IP Lite, CC BY 4.0; ayda bir güncellenir).<?php endif; ?></p>
</footer>
