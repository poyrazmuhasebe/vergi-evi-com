<?php
/**
 * Örnek yapılandırma. Bu dosyayı "config.php" adıyla kopyalayıp değerleri doldurun.
 * config.php git'e eklenmez (.gitignore).
 */
return [
    // 'production' | 'development'
    'env' => 'production',

    // Boş bırakılırsa istekten otomatik tespit edilir (alt klasör kurulumlarını da destekler).
    // Örn: 'https://www.ornek.com'
    'base_url' => '',

    // base_url boşsa kabul edilecek alan adları (Host başlığı enjeksiyonuna karşı). Üretimde
    // base_url'u ya da bu listeyi MUTLAKA doldurun. Örn: ['www.ornek.com', 'ornek.com']
    'allowed_hosts' => [],

    // Site Cloudflare gibi bir vekil sunucu arkasındaysa true yapın (X-Forwarded-Proto dikkate alınır).
    'trust_proxy' => false,

    // Uygulama gizli anahtarı: en az 32 karakter rastgele değer.
    // Üretmek için: php -r "echo bin2hex(random_bytes(32));"
    'app_key' => 'BURAYA-64-KARAKTERLIK-RASTGELE-DEGER',

    // İlk yönetici hesabını oluşturmak için /admin/kurulum ekranında istenen anahtar.
    // İlk yönetici oluşturulduktan sonra kurulum ekranı kendiliğinden kapanır.
    'install_key' => 'KURULUM-ANAHTARI-DEGISTIRIN',

    'db' => [
        // cPanel'de ve yerel geliştirmede 'mysql' (yerel: taşınabilir MariaDB, dev/mariadb-baslat.ps1). 'sqlite' yalnız isteğe bağlı eski yerel kurulum.
        'driver'   => 'mysql',
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'cpanelkullanici_muhasebe',
        // Yalnız yerel test koşusu (dev/test-db.php): her koşuda şema + başlangıç verisiyle yeniden kurulan ayrı veritabanı.
        // Canlıda boş bırakın.
        'test_name' => '',
        'user'     => 'cpanelkullanici_dbuser',
        'pass'     => '',
        'charset'  => 'utf8mb4',
        // Yalnızca driver = sqlite iken kullanılır (kök dizine göre).
        'sqlite_path' => 'storage/database.sqlite',
    ],

    'session' => [
        'name'     => 'MA_OTURUM',
        // Saniye cinsinden boşta kalma süresi (GİB oturumu da bu süreyle sınırlıdır).
        'idle_timeout' => 1800,
    ],

    'earsiv' => [
        // GİB'e bağlanırken kullanılacak kök sertifika paketi (CA bundle) yolu. Çoğu cPanel sunucusunda gerekmez.
        // Windows'ta boş bırakılırsa işletim sisteminin sertifika deposu kullanılır.
        // "Sertifika doğrulanamadı" hatası alırsanız: https://curl.se/ca/cacert.pem dosyasını storage/ altına koyup yolunu yazın.
        'ca_bundle' => '',
    ],

    // İşlem e-postaları (App\Core\Mailer; Yönetim → E-posta; docs/panel/eposta-dns.md). Tüm anahtarlar isteğe bağlı:
    // yazılmayan anahtar varsayılanı kullanır. Gönderici adı/adresi panelden değiştirilebilir (ayar önceliklidir).
    'mail' => [
        // 'smtp' = yerel posta sunucusuna gönder (üretim) | 'file' = gönderme, storage/mail-out/ altına .eml yaz (geliştirme)
        'transport' => 'smtp',
        'host'      => '127.0.0.1',
        'port'      => 25,
        'timeout'   => 10,
        'from'      => 'noreply@alanadi.com',
        'from_name' => 'Site Adı',
        // DNS denetimi için: alan adı, sunucunun genel IPv4 adresi, DKIM seçicisi ve açık anahtarı (p= değeri, tek satır).
        'domain'          => 'alanadi.com',
        'server_ip'       => '203.0.113.10',
        'dkim_selector'   => 'posta',
        'dkim_public_key' => '',
    ],

    // Yönetim paneli adresi (tahmin edilmesi zor bir yol seçebilirsiniz).
    'admin_path' => 'yonetim',
];
