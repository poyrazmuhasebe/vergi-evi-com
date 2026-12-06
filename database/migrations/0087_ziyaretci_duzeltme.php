<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;
use App\Core\Migrator;

/*
 * Ziyaretçi v2 — bağımsız denetim düzeltmeleri (docs/denetim/ziyaretci-v2-denetim.md "Düzeltmeler"):
 *  1) ziyaretler.sure (sn; son − bas): 30 günden eski ziyaretlerin bas/son zamanı saate yuvarlanır (Depo::ziyaretleriKisalt; Z5
 *     riski 3, denetim m2), süre raporları bu sütundan okur. Var olan satırlar doldurulur.
 *  2) ziyaretci_aktarilan: aktarılan kuyruk dosyalarının özeti (sha1(ad + içerik)), satırlarla aynı işlemde yazılır; yarıda kalan
 *     aktarımın dosyası yeniden işlenince satırlar yinelenmez (denetim m5). IP/UA içermez; 8 gün sonra silinir.
 *  3) KVKK / Gizlilik / Çerez metinleri: 0083'ün ilk sürümünün yazdığı metin düzeltilmiş metne çevrilir (denetim M3).
 * İdempotent; MySQL/MariaDB ve SQLite.
 */
return [
    'description' => 'Ziyaretçi v2 düzeltmeleri: ziyaret süresi sütunu (saat yuvarlama için), idempotent kuyruk aktarımı tablosu, yasal metin düzeltmesi',
    'up' => static function (Database $db): void {
        $sqlite = $db->driver() === 'sqlite';
        $sutunVar = static function (string $tablo, string $sutun) use ($db, $sqlite): bool {
            if ($sqlite) {
                foreach ($db->fetchAll('PRAGMA table_info(' . $tablo . ')') as $c) {
                    if ((string) $c['name'] === $sutun) {
                        return true;
                    }
                }
                return false;
            }
            return (bool) $db->value('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?', [$tablo, $sutun]);
        };
        if (!$sutunVar('ziyaretler', 'sure')) {
            $db->pdo()->exec('ALTER TABLE ziyaretler ADD COLUMN sure INT NOT NULL DEFAULT 0');
            $fark = $sqlite ? "(strftime('%s', son) - strftime('%s', bas))" : 'TIMESTAMPDIFF(SECOND, bas, son)';
            $db->query('UPDATE ziyaretler SET sure = ' . $fark . ' WHERE son > bas');
        }
        $db->pdo()->exec('CREATE TABLE IF NOT EXISTS ziyaretci_aktarilan (anahtar CHAR(40) NOT NULL PRIMARY KEY, zaman DATETIME NOT NULL)'
            . Migrator::tableOptions($db));
        try {
            $db->pdo()->exec('CREATE INDEX idx_ziyaretci_aktarilan_zaman ON ziyaretci_aktarilan (zaman)');
        } catch (\PDOException $e) {
            // Yalnız "indeks zaten var" yutulur (MySQL 1061; SQLite "already exists"); başka DDL hatası yukarı çıkar
            if ((int) ($e->errorInfo[1] ?? 0) !== 1061 && !str_contains($e->getMessage(), 'already exists')) {
                throw $e;
            }
        }
        // 3) Yasal metinler (denetim M3): 0083'ün ilk sürümünün yazdığı metin (geliştirme veritabanı, database.sql, yeni kurulumlar)
        //    düzeltilmiş metne çevrilir. Canlıda 0083 düzeltilmiş hâliyle çalışacağı için orada bu adım bir şey yapmaz. Kural 0083 ile
        //    aynı: önceki varsayılanla birebir aynıysa yeni metin; değilse eski parça tam bir kez geçiyorsa değiştirilir; yeni parça
        //    zaten varsa atlanır; bulunamayan parça varsa audit_log'a tek not (elle güncelleme). İdempotent.
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        $metinler = [
            'gizlilik-politikasi' => ['onceki' => '02aade69a3ad8e2537092591ecffc9b0b3811bca0acd08adc4530fa328d32761', 'parcalar' => [
                ['<p>Siteyi barındıran sunucu, her istek için IP adresi, tarih-saat, istenen adres ve tarayıcı bilgisini teknik erişim kayıtlarına yazar. Bu kayıtlar güvenlik ve hizmetin sürdürülmesi amacıyla barındırma hizmeti sağlayıcısının sunucusunda tutulur. Uygulama hata kayıtlarına parola, kullanıcı kodu, SMS kodu ve benzeri bilgiler yazılmaz.</p>',
                    '<p>Site kendi sunucusunda çalışır. Web sunucusu, güvenlik ve hataların giderilmesi için her istekte IP adresini, tarih-saati, istek türünü, istenen sayfanın yolunu (sorgu parametreleri olmadan), yanıt durumunu ve tarayıcı bilgisini erişim kayıtlarına yazar. Bir istek sunucuda hataya yol açarsa hata kayıtlarına IP adresi, isteğin tam satırı (sorgu parametreleri dahil) ve varsa geldiğiniz sayfanın adresi yazılabilir. Bu kayıtlar her gün döndürülür ve en geç 8 gün içinde otomatik silinir. Uygulama hata kayıtlarına parola, kullanıcı kodu, SMS kodu ve benzeri bilgiler yazılmaz.</p>'],
                ['<p>Güvenlik (kötü amaçlı tarama ve aşırı isteklerin tespiti) ve ziyaret istatistiği için site, görüntülenen her sayfada IP adresinizi, tarih-saati, sayfa adresini (sorgu parametreleri olmadan), tarayıcı bilgisini, tarayıcınızın dil ayarındaki ilk dili (ör. "tr") ve IP adresinden tahmin edilen ülke/şehri kendi veritabanına yazar. Başka bir siteden geldiyseniz o sitenin yalnızca alan adı, site içinde bir sayfadan geldiyseniz o sayfanın yalnızca yolu kaydedilir. Ziyaretçilere bu amaçla çerez konmaz; tarayıcı deposu ya da parmak izi betiği de kullanılmaz. Tekil ziyaretçi sayımı; IP adresi, tarayıcı türü ve ilk dilden, her gün yenilenen ve gün bitince silinen gizli bir anahtarla üretilen tek yönlü bir özetle yapılır. Bu nedenle aynı ziyaretçi farklı günlerde eşleştirilemez.</p>' . "\n" . '<p>Tam IP adresi ve tam tarayıcı bilgisi 7 gün sonra kısaltılır: IP adresinin son bölümü silinir, tarayıcı bilgisi tarayıcı, ana sürüm, işletim sistemi ve cihaz türüne indirgenir. Ayrıntı kayıtları 30 gün sonra otomatik silinir. Sonrasında yalnızca IP adresi ve tarayıcı bilgisi içermeyen ziyaret özetleri (400 gün) ile kimliği doğrudan belirlemeyen toplam sayılar kalır. Ziyaret ayrıntı kayıtları site yedeklerine alınmaz. Ayrıntı <a href="/kvkk-aydinlatma-metni">KVKK Aydınlatma Metni</a>\'ndedir.</p>',
                    '<p>Güvenlik (kötü amaçlı tarama ve aşırı isteklerin tespiti) ve ziyaret istatistiği için site, görüntülenen her sayfada IP adresinizi, tarih-saati, sayfa adresini (sorgu parametreleri olmadan), tarayıcı bilgisini, tarayıcınızın dil ayarındaki ilk dili (ör. "tr") ve IP adresinden tahmin edilen ülke/şehri kendi veritabanına yazar. Başka bir siteden geldiyseniz o sitenin yalnızca alan adı, site içinde bir sayfadan geldiyseniz o sayfanın yalnızca yolu kaydedilir. Ziyaretçilere bu amaçla çerez konmaz; tarayıcı deposu ya da parmak izi betiği de kullanılmaz. Tekil ziyaretçi sayımı; IP adresi, tarayıcı türü ve ilk dilden, her gün yenilenen ve gün bitince silinen gizli bir anahtarla üretilen tek yönlü bir özetle yapılır. Bu nedenle aynı ziyaretçi farklı günlerde eşleştirilemez. 30 dakikadan kısa aralıklarla açılan sayfalar tek ziyaret sayılır. Ağ değiştirdiğinizde (ör. Wi-Fi\'dan mobil ağa geçince) IP adresiniz değişse de, site içindeki bir sayfadan açtığınız sayfa aynı tarayıcı türü ve dille son 30 dakikadaki ziyaretinize bağlanabilir. Site yöneticisinin kendi ziyaretleri, yöneticinin tarayıcısındaki bir çerezle; bu çerezin olmadığı cihazlarda ise o gün açık bir yönetim paneli oturumunun IP adresi ve tarayıcı türüyle eşleşerek ayrılır. Bu yüzden yöneticiyle aynı ağdan aynı tarayıcı türüyle gelen başka birinin ziyaretleri de yönetici ziyareti sayılabilir.</p>' . "\n" . '<p>Tam IP adresi ve tam tarayıcı bilgisi 7 gün sonra kısaltılır: IP adresinin son bölümü silinir, tarayıcı bilgisi tarayıcı, ana sürüm, işletim sistemi ve cihaz türüne indirgenir. Ayrıntı kayıtları 30 gün sonra otomatik silinir. Sonrasında yalnızca IP adresi ve tarayıcı bilgisi içermeyen ziyaret özetleri (400 gün) ile kimliği doğrudan belirlemeyen toplam sayılar kalır; ziyaret özetlerinin başlangıç ve bitiş zamanı 30 günden sonra saat düzeyine yuvarlanır. Ziyaret ayrıntı kayıtları ve ziyaret özetleri site yedeklerine alınmaz. Ayrıntı <a href="/kvkk-aydinlatma-metni">KVKK Aydınlatma Metni</a>\'ndedir.</p>'],
            ]],
            'kvkk-aydinlatma-metni' => ['onceki' => '8e3fa634dcd1c330f68d3d9b3ebb986a6198af4cc00fe3b5e902ba7564b326cc', 'parcalar' => [
                ['<tr><td>Siteyi ziyaret</td><td>IP adresi, tarih-saat, istenen sayfa adresi, tarayıcı ve cihaz bilgisi</td><td>Bilgi güvenliğinin sağlanması, hizmetin sürdürülmesi, hukuki yükümlülüklerin yerine getirilmesi</td><td>Hukuki yükümlülük (5/2-ç), meşru menfaat (5/2-f)</td><td>Barındırma hizmeti sağlayıcısının erişim kayıtlarında, sağlayıcının ve ilgili mevzuatın öngördüğü süre</td></tr>' . "\n" . '<tr><td>Ziyaret istatistiği ve site güvenliği (çerezsiz)</td><td>IP adresi, tarih-saat, istenen sayfa adresi (sorgu parametreleri olmadan), istek türü ve yanıt durumu, tarayıcı kimliği (cihaz türü, tarayıcı ve ana sürümü, işletim sistemi bundan çıkarılır), tarayıcının dil ayarındaki yalnızca ilk dil (ör. "tr"), IP adresinden yerel veritabanıyla tahmin edilen ülke ve şehir. Başka bir siteden gelindiyse o sitenin yalnızca alan adı (tam adres ve arama terimi kaydedilmez), site içindeki bir sayfadan gelindiyse o sayfanın yalnızca yolu (sorgu parametreleri olmadan). Ziyaretçilere çerez konmaz; tarayıcı deposu ya da parmak izi betiği kullanılmaz. Tekil ziyaretçi sayımı için IP adresi, tarayıcı türü ve ilk dilden, her gün yenilenen ve gün bitince silinen gizli bir anahtarla tek yönlü bir özet üretilir; anahtar silindikten sonra özet yeniden üretilemez ve aynı ziyaretçi farklı günlerde eşleştirilemez. Aynı özetle 30 dakikadan kısa aralıklarla açılan sayfalar tek ziyaret sayılır. Site yöneticisinin kendi ziyaretleri, yalnızca yöneticinin tarayıcısına konan bir çerezle ayırt edilir</td><td>Bilgi güvenliğinin sağlanması (kötü amaçlı tarama, aşırı istek ve bot trafiğinin tespiti) ve site ziyaret istatistiklerinin (ziyaret sayısı, giriş ve çıkış sayfaları, trafik kaynağı) oluşturulması. İsteklerin otomatik bir program (bot) olup olmadığı otomatik olarak puanlanır; bu puan yalnızca istatistiklerin ayrılmasında kullanılır, siteye erişiminizi etkilemez</td><td>Meşru menfaat (5/2-f)</td><td>Ayrıntı kayıtları 30 gün; ardından otomatik silinir. Tam IP adresi ve tam tarayıcı kimliği yalnızca ilk 7 gün tutulur; ardından IP adresi kısaltılır (IPv4\'te son bölüm, IPv6\'da ilk 48 bitten sonrası silinir) ve tarayıcı kimliği tarayıcı, ana sürüm, işletim sistemi ve cihaz türüne indirgenir. IP adresi ve tarayıcı kimliği içermeyen ziyaret özetleri (giriş ve çıkış sayfası, sayfa sayısı, süre, kaynak, cihaz türü, ülke) 30 günden sonra günlük ziyaretçi özetinden de ayrılarak 400 gün, kimliği doğrudan belirlemeyen günlük ve saatlik toplam sayılar süresiz tutulur. Ziyaret ayrıntı kayıtları site yedeklerine alınmaz; Aralık 2026\'dan önce alınmış, yalnızca veri sorumlusunun açabildiği şifreli yedeklerde eski kayıtlar bulunabilir. Bu yedekler yalnızca sitenin geri yüklenmesi için tutulur</td></tr>',
                    '<tr><td>Siteyi ziyaret (sunucu kayıtları)</td><td>IP adresi, tarih-saat, istek türü, istenen sayfanın yolu (erişim kayıtlarında sorgu parametreleri olmadan), yanıt durumu, tarayıcı bilgisi; sunucuda hataya yol açan isteklerde ayrıca isteğin tam satırı (sorgu parametreleri dahil) ve varsa gelinen sayfanın adresi</td><td>Bilgi güvenliğinin sağlanması, hizmetin sürdürülmesi ve hataların giderilmesi, hukuki yükümlülüklerin yerine getirilmesi</td><td>Hukuki yükümlülük (5/2-ç), meşru menfaat (5/2-f)</td><td>Sitenin kendi sunucusundaki web sunucusu erişim ve hata kayıtlarında; kayıtlar her gün döndürülür ve en geç 8 gün içinde otomatik silinir</td></tr>' . "\n" . '<tr><td>Ziyaret istatistiği ve site güvenliği (çerezsiz)</td><td>IP adresi, tarih-saat, istenen sayfa adresi (sorgu parametreleri olmadan), istek türü ve yanıt durumu, tarayıcı kimliği (cihaz türü, tarayıcı ve ana sürümü, işletim sistemi bundan çıkarılır), tarayıcının dil ayarındaki yalnızca ilk dil (ör. "tr"), IP adresinden yerel veritabanıyla tahmin edilen ülke ve şehir. Başka bir siteden gelindiyse o sitenin yalnızca alan adı (tam adres ve arama terimi kaydedilmez), site içindeki bir sayfadan gelindiyse o sayfanın yalnızca yolu (sorgu parametreleri olmadan). Ziyaretçilere çerez konmaz; tarayıcı deposu ya da parmak izi betiği kullanılmaz. Tekil ziyaretçi sayımı için IP adresi, tarayıcı türü ve ilk dilden, her gün yenilenen ve gün bitince silinen gizli bir anahtarla tek yönlü bir özet üretilir; anahtar silindikten sonra özet yeniden üretilemez ve aynı ziyaretçi farklı günlerde eşleştirilemez. Aynı özetle 30 dakikadan kısa aralıklarla açılan sayfalar tek ziyaret sayılır. IP adresi değiştiğinde (ör. Wi-Fi\'dan mobil ağa geçişte) istek site içindeki bir sayfadan geliyorsa, o gün ilk kez görülen yeni özet; aynı tarayıcı türü ve ilk dille son 30 dakika içinde o sayfayı görüntülemiş bir ziyarete bağlanır ve ziyaret sürdürülmüş sayılır. Site yöneticisinin kendi ziyaretleri, yöneticinin tarayıcısına konan bir çerezle; bu çerezin bulunmadığı cihazlarda ise o gün açık bir yönetim paneli oturumunun IP adresi ve tarayıcı türüyle (tarayıcı, ana sürüm, işletim sistemi, cihaz türü) aynı olan ziyaretler olarak ayırt edilir. Bu nedenle yöneticiyle aynı ağdan aynı tarayıcı türüyle gelen başka bir kişinin ziyaretleri de yönetici ziyareti sayılabilir</td><td>Bilgi güvenliğinin sağlanması (kötü amaçlı tarama, aşırı istek ve bot trafiğinin tespiti) ve site ziyaret istatistiklerinin (ziyaret sayısı, giriş ve çıkış sayfaları, trafik kaynağı) oluşturulması. İsteklerin otomatik bir program (bot) olup olmadığı otomatik olarak puanlanır; bu puan yalnızca istatistiklerin ayrılmasında kullanılır, siteye erişiminizi etkilemez</td><td>Meşru menfaat (5/2-f)</td><td>Ayrıntı kayıtları 30 gün; ardından otomatik silinir. Tam IP adresi ve tam tarayıcı kimliği yalnızca ilk 7 gün tutulur; ardından IP adresi kısaltılır (IPv4\'te son bölüm, IPv6\'da ilk 48 bitten sonrası silinir) ve tarayıcı kimliği tarayıcı, ana sürüm, işletim sistemi ve cihaz türüne indirgenir. IP adresi ve tarayıcı kimliği içermeyen ziyaret özetleri (giriş ve çıkış sayfası, sayfa sayısı, süre, kaynak, cihaz türü, ülke) 400 gün tutulur; 30 günden sonra günlük ziyaretçi özetinden ayrılır, başlangıç ve bitiş zamanları saat düzeyine yuvarlanır ve sayfa görüntülemesi olmayan ziyaret özetleri silinir; kimliği doğrudan belirlemeyen günlük ve saatlik toplam sayılar süresiz tutulur. Ziyaret ayrıntı kayıtları ve ziyaret özetleri site yedeklerine alınmaz (yedeklerde yalnızca toplam sayılar bulunur); Aralık 2026\'dan önce alınmış, yalnızca veri sorumlusunun açabildiği şifreli yedeklerde eski kayıtlar bulunabilir. Bu yedekler yalnızca sitenin geri yüklenmesi için tutulur</td></tr>'],
            ]],
            'cerez-politikasi' => ['onceki' => '70f54aecd941b09449d78c09e91db841ec7706689c1813e7a38d2dd1b48a85bb', 'parcalar' => [
                ['<tr><td>VE_IC</td><td>Yönetim paneline giriş yapan yöneticinin sitedeki kendi ziyaretlerinin istatistikte ayrı tutulması. İmzalıdır; yönetici numarası ve geçerlilik süresi dışında bilgi içermez. Ziyaretçilere konmaz</td><td>90 gün; panelden çıkışta silinir</td></tr>',
                    '<tr><td>VE_IC</td><td>Yönetim paneline giriş yapan yöneticinin sitedeki kendi ziyaretlerinin istatistikte ayrı tutulması. İmzalıdır; yönetici numarası, geçerlilik süresi ve yöneticinin parolası değişince çerezi geçersiz kılan kısa bir doğrulama kodu dışında bilgi içermez. Ziyaretçilere konmaz</td><td>90 gün; panelden çıkışta silinir</td></tr>'],
            ]],
        ];
        $yeni = require dirname(__DIR__) . '/content/yasal-metinler.php';
        foreach ($metinler as $slug => $mt) {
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
            if ($cur === $mt['onceki']) {
                $db->update('pages', ['title' => $title, 'content' => $html, 'updated_at' => Database::now()], 'slug = :s', ['s' => $slug]);
                continue;
            }
            $degisti = false;
            $eksik = 0;
            foreach ($mt['parcalar'] as [$eskiParca, $yeniParca]) {
                if (str_contains($icerik, $yeniParca)) {
                    continue;
                }
                if (substr_count($icerik, $eskiParca) === 1) {
                    $icerik = str_replace($eskiParca, $yeniParca, $icerik);
                    $degisti = true;
                } else {
                    $eksik++;
                }
            }
            if ($degisti) {
                $db->update('pages', ['content' => $icerik, 'updated_at' => Database::now()], 'slug = :s', ['s' => $slug]);
            }
            if ($eksik > 0) {
                $not = '0087: ' . $title . ' panelden değiştirilmiş; ziyaretçi kaydı ve sunucu kayıtları anlatımı otomatik düzeltilemedi.'
                    . ' Yönetici ayrımını (çerez + o gün açık panel oturumunun IP ve tarayıcı türü), IP değişiminde site içi sayfayla ziyaret'
                    . ' bağlamayı, ziyaret özetlerinin yedeklere alınmadığını ve 30 gün sonra saate yuvarlandığını, sunucu kayıtlarının kendi'
                    . ' sunucuda en geç 8 gün tutulduğunu elle yazın';
                if (!$db->value('SELECT 1 FROM audit_log WHERE action = ? AND detail = ?', ['veritabani_guncelle_not', $not])) {
                    $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'detail' => $not, 'ip' => '', 'created_at' => Database::now()]);
                }
            }
        }
        Cache::clear();
    },
];
