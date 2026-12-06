<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Ziyaretçi v2 — Z5 KVKK (docs/denetim/ziyaretci-v2-analiz.md "Uygulama (Z5 KVKK)"): yasal metinler yeni ziyaretçi sistemine göre.
 *  - KVKK Aydınlatma Metni, "Ziyaret istatistiği ve site güvenliği (çerezsiz)" satırı: birincil dil, site içi önceki sayfa YOLU, 30 dk
 *    ziyaret, bot puanı (yalnız istatistik), tam IP/UA 7 gün sonra kısaltma, ayrıntı 30 gün, ziyaret özetleri 400 gün, yedek hariç
 *    tutma ve Aralık 2026 öncesi şifreli yedekler, IP değişiminde site içi sayfayla ziyaret bağlama, yönetici ayrımı (çerez + o gün açık
 *    panel oturumunun IP ve tarayıcı türü), 30 günden sonra ziyaret özetlerinin saate yuvarlanması; "Siteyi ziyaret (sunucu kayıtları)"
 *    satırı: kendi sunucudaki web sunucusu erişim/hata kayıtları, en geç 8 gün (denetim M3, m1; 2026-12-05 düzeltme).
 *  - Gizlilik Politikası, "Ziyaret istatistiği (çerezsiz)" bölümü: aynı bilgiler sade dille (iki paragraf); "Sunucu kayıtları" bölümü.
 *  - Çerez Politikası: zorunlu çerezlerin yalnız formlarda / e-Arşiv'de / panelde açıldığı; "Ziyaret istatistiği" (çerez yok) ve
 *    "Yalnızca site yöneticisinin tarayıcısında" (VE_IC) bölümleri.
 *  - settings.ziyaretci_kaydi etiketi: "30 gün tutulur" yerine 7 gün kısaltma + 30 gün silme (yalnız etiket eski varsayılansa).
 * Panelden düzenlenmiş metne dokunma kuralı (0074 kalıbı, bir adım ileri): içerik bir önceki varsayılanla (sha256) birebir aynıysa
 * sayfa database/content/yasal-metinler.php'deki yeni metinle değiştirilir. Değilse yalnız ilgili parça değiştirilir: eski varsayılan
 * parça metinde TAM OLARAK bir kez geçiyorsa yenisiyle değiştirilir (yeni parça zaten varsa atlanır); bulunamayan parça için
 * audit_log'a "veritabani_guncelle_not" düşülür (elle güncelleme). İdempotent; SQLite ve MySQL uyumlu.
 */
return [
    'description' => 'KVKK, Gizlilik ve Çerez metinleri: ziyaretçi v2 (7 gün IP kısaltma, 30 gün silme, yedek hariç, VE_IC); ziyaretci_kaydi etiketi',
    'up' => static function (Database $db): void {
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        // slug => önceki varsayılanın sha256'sı ve [ad, eski parça, yeni parça] listesi (database/content/yasal-metinler.php'den üretildi)
        $metinler = [
            'gizlilik-politikasi' => ['onceki' => '0e9bfa7e1796769cca132c24c56ba1b515b1de3255b649ea7d73e6f9fbf574d3', 'parcalar' => [
                ['"Ziyaret istatistiği (çerezsiz)" bölümü',
                    '<h2>Ziyaret istatistiği (çerezsiz)</h2>' . "\n" . '<p>Güvenlik (kötü amaçlı tarama ve aşırı isteklerin tespiti) ve ziyaret istatistiği için site, görüntülenen her sayfada IP adresinizi, tarih-saati, sayfa adresini (sorgu parametreleri olmadan), tarayıcı bilgisini, IP adresinden tahmin edilen ülke/şehri ve geldiğiniz sitenin yalnızca alan adını kendi veritabanına yazar. Bunun için çerez kullanılmaz; tekil ziyaretçi sayımı, her gün değişen ve gün bitince silinen gizli bir anahtarla üretilen geri döndürülemez bir özetle yapılır. Bu kayıtlar 30 gün sonra otomatik silinir; yalnızca kişiyle ilişkilendirilemeyen toplam sayılar kalır. Ayrıntı <a href="/kvkk-aydinlatma-metni">KVKK Aydınlatma Metni</a>\'ndedir.</p>' . "\n" . '',
                    '<h2>Ziyaret istatistiği (çerezsiz)</h2>' . "\n" . '<p>Güvenlik (kötü amaçlı tarama ve aşırı isteklerin tespiti) ve ziyaret istatistiği için site, görüntülenen her sayfada IP adresinizi, tarih-saati, sayfa adresini (sorgu parametreleri olmadan), tarayıcı bilgisini, tarayıcınızın dil ayarındaki ilk dili (ör. "tr") ve IP adresinden tahmin edilen ülke/şehri kendi veritabanına yazar. Başka bir siteden geldiyseniz o sitenin yalnızca alan adı, site içinde bir sayfadan geldiyseniz o sayfanın yalnızca yolu kaydedilir. Ziyaretçilere bu amaçla çerez konmaz; tarayıcı deposu ya da parmak izi betiği de kullanılmaz. Tekil ziyaretçi sayımı; IP adresi, tarayıcı türü ve ilk dilden, her gün yenilenen ve gün bitince silinen gizli bir anahtarla üretilen tek yönlü bir özetle yapılır. Bu nedenle aynı ziyaretçi farklı günlerde eşleştirilemez. 30 dakikadan kısa aralıklarla açılan sayfalar tek ziyaret sayılır. Ağ değiştirdiğinizde (ör. Wi-Fi\'dan mobil ağa geçince) IP adresiniz değişse de, site içindeki bir sayfadan açtığınız sayfa aynı tarayıcı türü ve dille son 30 dakikadaki ziyaretinize bağlanabilir. Site yöneticisinin kendi ziyaretleri, yöneticinin tarayıcısındaki bir çerezle; bu çerezin olmadığı cihazlarda ise o gün açık bir yönetim paneli oturumunun IP adresi ve tarayıcı türüyle eşleşerek ayrılır. Bu yüzden yöneticiyle aynı ağdan aynı tarayıcı türüyle gelen başka birinin ziyaretleri de yönetici ziyareti sayılabilir.</p>' . "\n" . '<p>Tam IP adresi ve tam tarayıcı bilgisi 7 gün sonra kısaltılır: IP adresinin son bölümü silinir, tarayıcı bilgisi tarayıcı, ana sürüm, işletim sistemi ve cihaz türüne indirgenir. Ayrıntı kayıtları 30 gün sonra otomatik silinir. Sonrasında yalnızca IP adresi ve tarayıcı bilgisi içermeyen ziyaret özetleri (400 gün) ile kimliği doğrudan belirlemeyen toplam sayılar kalır; ziyaret özetlerinin başlangıç ve bitiş zamanı 30 günden sonra saat düzeyine yuvarlanır. Ziyaret ayrıntı kayıtları ve ziyaret özetleri site yedeklerine alınmaz. Ayrıntı <a href="/kvkk-aydinlatma-metni">KVKK Aydınlatma Metni</a>\'ndedir.</p>' . "\n" . ''],
                ['"Sunucu kayıtları" bölümü',
                    '<h2>Sunucu kayıtları</h2>' . "\n" . '<p>Siteyi barındıran sunucu, her istek için IP adresi, tarih-saat, istenen adres ve tarayıcı bilgisini teknik erişim kayıtlarına yazar. Bu kayıtlar güvenlik ve hizmetin sürdürülmesi amacıyla barındırma hizmeti sağlayıcısının sunucusunda tutulur. Uygulama hata kayıtlarına parola, kullanıcı kodu, SMS kodu ve benzeri bilgiler yazılmaz.</p>' . "\n" . '',
                    '<h2>Sunucu kayıtları</h2>' . "\n" . '<p>Site kendi sunucusunda çalışır. Web sunucusu, güvenlik ve hataların giderilmesi için her istekte IP adresini, tarih-saati, istek türünü, istenen sayfanın yolunu (sorgu parametreleri olmadan), yanıt durumunu ve tarayıcı bilgisini erişim kayıtlarına yazar. Bir istek sunucuda hataya yol açarsa hata kayıtlarına IP adresi, isteğin tam satırı (sorgu parametreleri dahil) ve varsa geldiğiniz sayfanın adresi yazılabilir. Bu kayıtlar her gün döndürülür ve en geç 8 gün içinde otomatik silinir. Uygulama hata kayıtlarına parola, kullanıcı kodu, SMS kodu ve benzeri bilgiler yazılmaz.</p>' . "\n" . ''],
                ['"Sunucu kayıtları" bölümü',
                    '<h2>Sunucu kayıtları</h2>' . "\n" . '<p>Siteyi barındıran sunucu, her istek için IP adresi, tarih-saat, istenen adres ve tarayıcı bilgisini teknik erişim kayıtlarına yazar. Bu kayıtlar güvenlik ve hizmetin sürdürülmesi amacıyla barındırma hizmeti sağlayıcısının sunucusunda tutulur. Uygulama hata kayıtlarına parola, kullanıcı kodu, SMS kodu ve benzeri bilgiler yazılmaz.</p>' . "\n" . '',
                    '<h2>Sunucu kayıtları</h2>' . "\n" . '<p>Site kendi sunucusunda çalışır. Web sunucusu, güvenlik ve hataların giderilmesi için her istekte IP adresini, tarih-saati, istek türünü, istenen sayfanın yolunu (sorgu parametreleri olmadan), yanıt durumunu ve tarayıcı bilgisini erişim kayıtlarına yazar. Bir istek sunucuda hataya yol açarsa hata kayıtlarına IP adresi, isteğin tam satırı (sorgu parametreleri dahil) ve varsa geldiğiniz sayfanın adresi yazılabilir. Bu kayıtlar her gün döndürülür ve en geç 8 gün içinde otomatik silinir. Uygulama hata kayıtlarına parola, kullanıcı kodu, SMS kodu ve benzeri bilgiler yazılmaz.</p>' . "\n" . ''],
            ]],
            'kvkk-aydinlatma-metni' => ['onceki' => 'd7bad4e0903f7e58e1a21f83dbab044752ec6ca3cab5601a7ac9df0d713a7abc', 'parcalar' => [
                ['"Ziyaret istatistiği ve site güvenliği (çerezsiz)" satırı',
                    '<tr><td>Ziyaret istatistiği ve site güvenliği (çerezsiz)</td><td>IP adresi, tarih-saat, istenen sayfa adresi (sorgu parametreleri olmadan), yanıt durumu, tarayıcı kimliği (cihaz türü, tarayıcı ve işletim sistemi bundan çıkarılır), IP adresinden yerel veritabanıyla tahmin edilen ülke ve şehir, gelinen sitenin yalnızca alan adı (tam adres ve arama terimi kaydedilmez). Tekil ziyaretçi sayımı için çerez kullanılmaz: IP adresi ve tarayıcı kimliğinden, her gün yenilenen ve gün bitince imha edilen gizli bir anahtarla geri döndürülemez bir özet üretilir</td><td>Bilgi güvenliğinin sağlanması (kötü amaçlı tarama, aşırı istek ve bot trafiğinin tespiti) ve site ziyaret istatistiklerinin oluşturulması</td><td>Meşru menfaat (5/2-f)</td><td>30 gün; ardından otomatik silinir. Kişiyle ilişkilendirilemeyen günlük ve saatlik toplam sayılar (ör. bir sayfanın kaç kez görüntülendiği) süresiz tutulur</td></tr>' . "\n" . '',
                    '<tr><td>Ziyaret istatistiği ve site güvenliği (çerezsiz)</td><td>IP adresi, tarih-saat, istenen sayfa adresi (sorgu parametreleri olmadan), istek türü ve yanıt durumu, tarayıcı kimliği (cihaz türü, tarayıcı ve ana sürümü, işletim sistemi bundan çıkarılır), tarayıcının dil ayarındaki yalnızca ilk dil (ör. "tr"), IP adresinden yerel veritabanıyla tahmin edilen ülke ve şehir. Başka bir siteden gelindiyse o sitenin yalnızca alan adı (tam adres ve arama terimi kaydedilmez), site içindeki bir sayfadan gelindiyse o sayfanın yalnızca yolu (sorgu parametreleri olmadan). Ziyaretçilere çerez konmaz; tarayıcı deposu ya da parmak izi betiği kullanılmaz. Tekil ziyaretçi sayımı için IP adresi, tarayıcı türü ve ilk dilden, her gün yenilenen ve gün bitince silinen gizli bir anahtarla tek yönlü bir özet üretilir; anahtar silindikten sonra özet yeniden üretilemez ve aynı ziyaretçi farklı günlerde eşleştirilemez. Aynı özetle 30 dakikadan kısa aralıklarla açılan sayfalar tek ziyaret sayılır. IP adresi değiştiğinde (ör. Wi-Fi\'dan mobil ağa geçişte) istek site içindeki bir sayfadan geliyorsa, o gün ilk kez görülen yeni özet; aynı tarayıcı türü ve ilk dille son 30 dakika içinde o sayfayı görüntülemiş bir ziyarete bağlanır ve ziyaret sürdürülmüş sayılır. Site yöneticisinin kendi ziyaretleri, yöneticinin tarayıcısına konan bir çerezle; bu çerezin bulunmadığı cihazlarda ise o gün açık bir yönetim paneli oturumunun IP adresi ve tarayıcı türüyle (tarayıcı, ana sürüm, işletim sistemi, cihaz türü) aynı olan ziyaretler olarak ayırt edilir. Bu nedenle yöneticiyle aynı ağdan aynı tarayıcı türüyle gelen başka bir kişinin ziyaretleri de yönetici ziyareti sayılabilir</td><td>Bilgi güvenliğinin sağlanması (kötü amaçlı tarama, aşırı istek ve bot trafiğinin tespiti) ve site ziyaret istatistiklerinin (ziyaret sayısı, giriş ve çıkış sayfaları, trafik kaynağı) oluşturulması. İsteklerin otomatik bir program (bot) olup olmadığı otomatik olarak puanlanır; bu puan yalnızca istatistiklerin ayrılmasında kullanılır, siteye erişiminizi etkilemez</td><td>Meşru menfaat (5/2-f)</td><td>Ayrıntı kayıtları 30 gün; ardından otomatik silinir. Tam IP adresi ve tam tarayıcı kimliği yalnızca ilk 7 gün tutulur; ardından IP adresi kısaltılır (IPv4\'te son bölüm, IPv6\'da ilk 48 bitten sonrası silinir) ve tarayıcı kimliği tarayıcı, ana sürüm, işletim sistemi ve cihaz türüne indirgenir. IP adresi ve tarayıcı kimliği içermeyen ziyaret özetleri (giriş ve çıkış sayfası, sayfa sayısı, süre, kaynak, cihaz türü, ülke) 400 gün tutulur; 30 günden sonra günlük ziyaretçi özetinden ayrılır, başlangıç ve bitiş zamanları saat düzeyine yuvarlanır ve sayfa görüntülemesi olmayan ziyaret özetleri silinir; kimliği doğrudan belirlemeyen günlük ve saatlik toplam sayılar süresiz tutulur. Ziyaret ayrıntı kayıtları ve ziyaret özetleri site yedeklerine alınmaz (yedeklerde yalnızca toplam sayılar bulunur); Aralık 2026\'dan önce alınmış, yalnızca veri sorumlusunun açabildiği şifreli yedeklerde eski kayıtlar bulunabilir. Bu yedekler yalnızca sitenin geri yüklenmesi için tutulur</td></tr>' . "\n" . ''],
                ['"Siteyi ziyaret" satırı',
                    '<tr><td>Siteyi ziyaret</td><td>IP adresi, tarih-saat, istenen sayfa adresi, tarayıcı ve cihaz bilgisi</td><td>Bilgi güvenliğinin sağlanması, hizmetin sürdürülmesi, hukuki yükümlülüklerin yerine getirilmesi</td><td>Hukuki yükümlülük (5/2-ç), meşru menfaat (5/2-f)</td><td>Barındırma hizmeti sağlayıcısının erişim kayıtlarında, sağlayıcının ve ilgili mevzuatın öngördüğü süre</td></tr>' . "\n" . '',
                    '<tr><td>Siteyi ziyaret (sunucu kayıtları)</td><td>IP adresi, tarih-saat, istek türü, istenen sayfanın yolu (erişim kayıtlarında sorgu parametreleri olmadan), yanıt durumu, tarayıcı bilgisi; sunucuda hataya yol açan isteklerde ayrıca isteğin tam satırı (sorgu parametreleri dahil) ve varsa gelinen sayfanın adresi</td><td>Bilgi güvenliğinin sağlanması, hizmetin sürdürülmesi ve hataların giderilmesi, hukuki yükümlülüklerin yerine getirilmesi</td><td>Hukuki yükümlülük (5/2-ç), meşru menfaat (5/2-f)</td><td>Sitenin kendi sunucusundaki web sunucusu erişim ve hata kayıtlarında; kayıtlar her gün döndürülür ve en geç 8 gün içinde otomatik silinir</td></tr>' . "\n" . ''],
                ['"Siteyi ziyaret" satırı',
                    '<tr><td>Siteyi ziyaret</td><td>IP adresi, tarih-saat, istenen sayfa adresi, tarayıcı ve cihaz bilgisi</td><td>Bilgi güvenliğinin sağlanması, hizmetin sürdürülmesi, hukuki yükümlülüklerin yerine getirilmesi</td><td>Hukuki yükümlülük (5/2-ç), meşru menfaat (5/2-f)</td><td>Barındırma hizmeti sağlayıcısının erişim kayıtlarında, sağlayıcının ve ilgili mevzuatın öngördüğü süre</td></tr>' . "\n" . '',
                    '<tr><td>Siteyi ziyaret (sunucu kayıtları)</td><td>IP adresi, tarih-saat, istek türü, istenen sayfanın yolu (erişim kayıtlarında sorgu parametreleri olmadan), yanıt durumu, tarayıcı bilgisi; sunucuda hataya yol açan isteklerde ayrıca isteğin tam satırı (sorgu parametreleri dahil) ve varsa gelinen sayfanın adresi</td><td>Bilgi güvenliğinin sağlanması, hizmetin sürdürülmesi ve hataların giderilmesi, hukuki yükümlülüklerin yerine getirilmesi</td><td>Hukuki yükümlülük (5/2-ç), meşru menfaat (5/2-f)</td><td>Sitenin kendi sunucusundaki web sunucusu erişim ve hata kayıtlarında; kayıtlar her gün döndürülür ve en geç 8 gün içinde otomatik silinir</td></tr>' . "\n" . ''],
            ]],
            'cerez-politikasi' => ['onceki' => '070a448000cc0c4e12707be16eaf48e42d96aae0d90b5ecfbb9a6c692757c0a8', 'parcalar' => [
                ['"Zorunlu çerezler" açıklama paragrafı',
                    '<p>Bu çerezler olmadan oturum güvenliği ve e-Arşiv aracı çalışmaz; bu nedenle onay gerektirmez (Kanun md. 5/2-c ve 5/2-f).</p>' . "\n" . '',
                    '<p>Bu çerezler yalnızca gerektiği yerde oluşturulur: oturum çerezi hata bildirimi ve numara ekleme talebi formlarında, e-Arşiv aracında ve yönetim panelinde açılır. Sayfaları okumak ve hesaplama araçlarını kullanmak için çerez yazılmaz. Bu çerezler olmadan form güvenliği ve e-Arşiv aracı çalışmaz; bu nedenle onay gerektirmez (Kanun md. 5/2-c ve 5/2-f).</p>' . "\n" . ''],
                ['"Ziyaret istatistiği" ve "VE_IC" bölümleri',
                    '<h2>Analitik çerezler (isteğe bağlı)</h2>',
                    '<h2>Ziyaret istatistiği</h2>' . "\n" . '<p>Sitenin kendi ziyaret istatistiği çerez kullanmaz; ziyaretçilerin tarayıcısına bu amaçla çerez ya da tarayıcı deposu kaydı yazılmaz. Nasıl çalıştığı <a href="/gizlilik-politikasi">Gizlilik Politikası</a>\'nda anlatılır.</p>' . "\n" . '<h2>Yalnızca site yöneticisinin tarayıcısında</h2>' . "\n" . '<table>' . "\n" . '<thead><tr><th>Çerez</th><th>Amaç</th><th>Süre</th></tr></thead>' . "\n" . '<tbody>' . "\n" . '<tr><td>VE_IC</td><td>Yönetim paneline giriş yapan yöneticinin sitedeki kendi ziyaretlerinin istatistikte ayrı tutulması. İmzalıdır; yönetici numarası, geçerlilik süresi ve yöneticinin parolası değişince çerezi geçersiz kılan kısa bir doğrulama kodu dışında bilgi içermez. Ziyaretçilere konmaz</td><td>90 gün; panelden çıkışta silinir</td></tr>' . "\n" . '</tbody>' . "\n" . '</table>' . "\n" . '<h2>Analitik çerezler (isteğe bağlı)</h2>'],
            ]],
        ];
        // Ekleme parçasında yeni bölümün varlığını gösteren işaret (yönetici elle eklemişse yinelenmez)
        $isaret = ['"Ziyaret istatistiği" ve "VE_IC" bölümleri' => 'VE_IC'];
        $yeni = require dirname(__DIR__) . '/content/yasal-metinler.php';
        foreach ($metinler as $slug => $m) {
            $row = $db->fetch('SELECT content FROM pages WHERE slug = ?', [$slug]);
            if (!$row || !isset($yeni[$slug])) {
                continue;
            }
            [$title, $html] = $yeni[$slug];
            $icerik = $norm($row['content']);
            $cur = hash('sha256', $icerik);
            if ($cur === hash('sha256', $norm($html))) {
                continue;
            }
            if ($cur === $m['onceki']) {
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => Database::now()], 'slug = :s', ['s' => $slug]);
                continue;
            }
            $degisti = false;
            $eksik = [];
            foreach ($m['parcalar'] as [$ad, $eskiParca, $yeniParca]) {
                if (str_contains($icerik, $yeniParca) || isset($isaret[$ad]) && str_contains($icerik, $isaret[$ad])) {
                    continue;
                }
                if (substr_count($icerik, $eskiParca) === 1) {
                    $icerik = str_replace($eskiParca, $yeniParca, $icerik);
                    $degisti = true;
                } else {
                    $eksik[] = $ad;
                }
            }
            if ($degisti) {
                $db->update('pages', ['content' => $icerik, 'updated_at' => Database::now()], 'slug = :s', ['s' => $slug]);
            }
            foreach ($eksik as $ad) {
                $not = '0083: ' . $title . ' panelden değiştirilmiş; ' . $ad . ' otomatik güncellenemedi. Ziyaretçi kaydının yeni işleyişini'
                    . ' (tam IP 7 gün sonra kısaltılır, ayrıntı 30 gün sonra silinir, yedeklere alınmaz, ziyaretçiye çerez yok; sunucu kayıtları kendi sunucuda en geç 8 gün) elle yazın';
                if (!$db->value('SELECT 1 FROM audit_log WHERE action = ? AND detail = ?', ['veritabani_guncelle_not', $not])) {
                    $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $not, 'ip' => '', 'created_at' => Database::now()]);
                }
                if (PHP_SAPI === 'cli') {
                    fwrite(STDERR, $not . "\n");
                }
            }
        }
        $db->query('UPDATE settings SET label = ? WHERE skey = ? AND label = ?', [
            'Çerezsiz ziyaretçi kaydı (Yönetim → Ziyaretçiler): tam IP ve tarayıcı bilgisi 7 gün sonra kısaltılır, ayrıntı kayıtları 30 gün sonra silinir; kapalıyken hiçbir istek kaydedilmez',
            'ziyaretci_kaydi',
            'Çerezsiz ziyaretçi kaydı (Yönetim → Ziyaretçiler): IP, sayfa, cihaz, konum 30 gün tutulur; kapalıyken hiçbir istek kaydedilmez',
        ]);
        Cache::clear();
    },
];
