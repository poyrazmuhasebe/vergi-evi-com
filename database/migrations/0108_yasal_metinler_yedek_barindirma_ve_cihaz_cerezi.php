<?php
declare(strict_types=1);

use App\Core\Cache;
use App\Core\Database;

/*
 * Gizlilik Politikası ve KVKK Aydınlatma Metni: sunucunun Almanya'daki bir veri merkezinde olduğu, yedeklerin şifrelenip GitHub'ın
 * yurt dışındaki sunucularında herkese kapalı bir depoda tutulduğu, şifre çözme anahtarının GitHub'a verilmediği ve yedek saklama
 * süreleri (şifrelenmemiş kopyalar sunucuda 14 gün; şifreli kopyalar yıllık depolarda, en çok 2 yıl). Çerez Politikası:
 * yöneticinin tarayıcısındaki tanınan cihaz çerezi (VE_TC).
 * Yeni metnin kaynağı database/content/yasal-metinler.php.
 *
 * Sayfa bir önceki varsayılan metni taşıyorsa (sha256 özeti) yeni metin bütünüyle yazılır. Panelden değiştirilmişse yalnız aşağıdaki
 * parçalar eklenir: her parçanın çapası metinde tam bir kez geçiyorsa değiştirilir, işareti zaten varsa (elle eklenmiş) atlanır,
 * çapa bulunamazsa içeriğe dokunulmaz ve audit_log'a parça başına bir not düşülür (yinelenmez). updated_at güncellenir: yasal metinde
 * "Son güncelleme" tarihi okura değişikliği bildirir. İdempotent. Parça dizisi testlerde önceki metni kurmak için de okunur.
 */
return [
    'description' => 'Gizlilik ve KVKK metinleri: barındırma yeri, şifreli yedekler ve saklama süreleri; Çerez Politikası: tanınan cihaz çerezi',
    'up' => static function (Database $db): void {
        $now = Database::now();
        $norm = static fn (?string $s): string => rtrim(str_replace("\r\n", "\n", (string) $s));
        // slug => önceki varsayılanın sha256'sı ve [ad, çapa (eski parça), yeni parça, varlık işareti] listesi
        $metinler = [
            'gizlilik-politikasi' => ['onceki' => 'ba48b07a80a365c6371cf02474a7f38c5305600eb1a307d8977591abc59fc6a5', 'parcalar' => [
                ['Barındırma yeri paragrafı ve "Yedekler" bölümü',
                    '<h2>Ziyaret istatistiği (çerezsiz)</h2>',
                    '<p>Sitenin sunucusu Almanya\'daki bir veri merkezindedir; bu sayfada anlatılan veriler yurt dışındaki bu sunucuda işlenir ve saklanır.</p>' . "\n" . '<h2>Yedekler</h2>' . "\n" . '<p>Veri kaybına karşı sitenin veritabanı ve yüklenen dosyalar her gece ve her yazılım güncellemesinden önce yedeklenir. Yedeklerin şifrelenmemiş kopyaları site sunucusunda 14 gün tutulur. Her yedeğin bir kopyası da sunucuda şifrelendikten sonra GitHub\'ın (GitHub, Inc.) yurt dışındaki sunucularında, herkese kapalı bir depoda saklanır; şifre çözme anahtarı GitHub\'a verilmez. Şifreli kopyalar her yıl yeni bir depoya yazılır ve her yılın deposu, o yıl bittikten bir yıl sonra silinir; böylece şifreli bir kopya en çok 2 yıl saklanır. Saklama süresi dolup sitenin veritabanından silinen bir kaydın yedeklerdeki kopyası, o yedeğin saklama süresi dolana kadar kalabilir.</p>' . "\n" . '<h2>Ziyaret istatistiği (çerezsiz)</h2>',
                    '<h2>Yedekler</h2>'],
            ]],
            'kvkk-aydinlatma-metni' => ['onceki' => '8fae2d04e4c103bce932a86681108dc147d92f9ef0c23445bd7159e909a7b0e1', 'parcalar' => [
                ['"Barındırma hizmeti sağlayıcısı" ve "Yedekleme hizmeti" maddeleri',
                    '<li><strong>Barındırma hizmeti sağlayıcısı:</strong> sitenin çalıştığı sunucunun sağlayıcısı, teknik altyapı hizmeti kapsamında.</li>',
                    '<li><strong>Barındırma hizmeti sağlayıcısı:</strong> sitenin çalıştığı sunucunun sağlayıcısı, teknik altyapı hizmeti kapsamında. Sunucu Almanya\'daki bir veri merkezindedir; bu metinde sayılan veriler yurt dışındaki bu sunucuda işlenir ve saklanır.</li>' . "\n" . '<li><strong>Yedekleme hizmeti (GitHub, Inc.):</strong> veri kaybına karşı veritabanının ve yüklenen dosyaların yedekleri, site sunucusunda şifrelendikten sonra GitHub\'ın yurt dışındaki sunucularında herkese kapalı bir depoda saklanır. Şifre çözme anahtarı GitHub\'a verilmez. Ziyaret ayrıntı kayıtları ve ziyaret özetleri yedeklere alınmaz.</li>',
                    'Yedekleme hizmeti (GitHub'],
                ['"Yedekler" paragrafı',
                    '<h2>3. Kişisel verilerin aktarılması</h2>',
                    '<p><strong>Yedekler:</strong> Sitenin veritabanı ve yüklenen dosyalar her gece ve her yazılım güncellemesinden önce yedeklenir. Yedeklerin şifrelenmemiş kopyaları site sunucusunda 14 gün tutulur. Şifreli kopyalar her yıl yeni bir depoya yazılır ve her yılın deposu, o yıl bittikten bir yıl sonra silinir; böylece şifreli bir kopya en çok 2 yıl saklanır. Yukarıdaki saklama süresi dolup sitenin veritabanından silinen bir kaydın yedeklerdeki kopyası, o yedeğin saklama süresi dolana kadar kalabilir; yedekler yalnızca sitenin geri yüklenmesi için kullanılır.</p>' . "\n" . '<h2>3. Kişisel verilerin aktarılması</h2>',
                    '<strong>Yedekler:</strong>'],
            ]],
            'cerez-politikasi' => ['onceki' => '3480e1d6da6bdf3fe6ddbf701ace199596eb54f5b574631057fe941b4c459b62', 'parcalar' => [
                ['VE_TC çerezi satırı',
                    '<tr><td>MA_CEREZ</td><td>Çerez tercihinizin (kabul/ret) hatırlanması</td><td>6 ay</td></tr>',
                    '<tr><td>MA_CEREZ</td><td>Çerez tercihinizin (kabul/ret) hatırlanması</td><td>6 ay</td></tr>' . "\n" . '<tr><td>VE_TC</td><td>Yönetim paneli girişinin güvenliği: yöneticinin daha önce başarıyla giriş yaptığı tarayıcıyı tanır; böylece başkalarının hatalı giriş denemeleri yöneticinin bu tarayıcıdan girişini kilitleyemez (parola yine sorulur). İmzalıdır; yönetici numarası, geçerlilik süresi ve yöneticinin parolası değişince çerezi geçersiz kılan kısa bir doğrulama kodu dışında bilgi içermez; parola ya da parolanın özeti çereze yazılmaz. Yalnızca yönetim paneli adreslerine gönderilir, tarayıcıdaki betikler okuyamaz. Yalnızca yönetim paneline giriş yapan yöneticinin tarayıcısına konur; ziyaretçilere konmaz</td><td>90 gün; her başarılı girişte yenilenir, parola değişince geçersiz olur</td></tr>',
                    '<td>VE_TC</td>'],
            ]],
        ];
        $yasal = require dirname(__DIR__) . '/content/yasal-metinler.php';
        foreach ($metinler as $slug => $m) {
            $yeni = $norm($yasal[$slug][1] ?? '');
            $sayfa = $db->fetch("SELECT id, content FROM pages WHERE slug = ? AND section = ''", [$slug]);
            if (!$sayfa || $yeni === '') {
                continue;
            }
            $icerik = $norm($sayfa['content']);
            if ($icerik === $yeni) {
                continue;
            }
            if (hash('sha256', $icerik) === $m['onceki']) {
                $db->update('pages', ['content' => $yeni, 'updated_at' => $now], 'id = :id', ['id' => $sayfa['id']]);
                continue;
            }
            $degisti = false;
            foreach ($m['parcalar'] as [$ad, $capa, $parca, $isaret]) {
                if (str_contains($icerik, $isaret)) {
                    continue;
                }
                if (substr_count($icerik, $capa) === 1) {
                    $icerik = str_replace($capa, $parca, $icerik);
                    $degisti = true;
                    continue;
                }
                $not = "0108: /{$slug} içeriği panelden değiştirilmiş; {$ad} otomatik eklenemedi. "
                    . 'database/content/yasal-metinler.php\'deki metinle elle ekleyin';
                if (!$db->value("SELECT COUNT(*) FROM audit_log WHERE action = 'veritabani_guncelle_not' AND detail = ?", [$not])) {
                    $db->insert('audit_log', ['admin_id' => 0, 'action' => 'veritabani_guncelle_not', 'ip' => '', 'created_at' => $now,
                        'detail' => $not]);
                    if (PHP_SAPI === 'cli') {
                        fwrite(STDERR, "0108 not: /{$slug} elle güncellenmeli ({$ad})\n");
                    }
                }
            }
            if ($degisti) {
                $db->update('pages', ['content' => $icerik, 'updated_at' => $now], 'id = :id', ['id' => $sayfa['id']]);
            }
        }
        Cache::clear();
    },
];
