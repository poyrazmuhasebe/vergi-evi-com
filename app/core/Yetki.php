<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Yönetim paneli rolleri ve izinleri — rol → izin eşlemesinin TEK yeri.
 *
 * İzin denetimi iki katmanlıdır:
 *  1) Auth::middleware her yönetim isteğinde yolu YOLLAR tablosuna göre izne çevirir (en uzun önek kazanır). Tabloda
 *     olmayan yol yalnız tam yöneticiye açıktır (varsayılan: reddet) — yeni bir panel modülü eklendiğinde unutulsa bile
 *     dar rollere açılmaz.
 *  2) Controller'lar ayrıca AdminController::requirePermission('…') çağırır (requireRole('admin') geriye uyumludur:
 *     'admin' = yalnız tam yönetici).
 *
 * Eski 'editor' rolü 'icerik'e eşlenir (migration 0039 veritabanını da çevirir; eşleme yine de kalır).
 */
final class Yetki
{
    /** Rol kodu => görünen ad */
    public const ROLLER = [
        'admin' => 'Tam yönetici',
        'icerik' => 'İçerik editörü',
        'seo' => 'SEO sorumlusu',
        'hesap' => 'Hesaplama sorumlusu',
    ];

    /** Rol kodu => kısa açıklama (yönetici formunda gösterilir) */
    public const ROL_ACIKLAMA = [
        'admin' => 'Her şey: yedekleme, yöneticiler, site ayarları, formüller, işlem kaydı dahil.',
        'icerik' => 'Sayfalar ve sayfa kategorileri, araç içerikleri ve SSS, kategoriler, menü, görseller, beyanname takvimi, kurum numaraları ve talepleri, hata bildirimleri.',
        'seo' => 'SEO ekranları (sayfa/araç/kategori başlık ve açıklamaları, robots.txt).',
        'hesap' => 'Formüller, parametre dönemleri, otomatik güncelleme (kaynak ayarları, sorgu, öneri onayı; genel aç/kapat ve EVDS anahtarı hariç), kod ile eşitleme.',
    ];

    /** İzin kodu => görünen ad */
    public const IZINLER = [
        'icerik' => 'İçerik (sayfa, araç içeriği/SSS, kategori, menü, takvim, kurumlar, bildirimler)',
        'gorsel' => 'Görseller',
        'seo' => 'SEO',
        'formul' => 'Formüller',
        'parametre' => 'Parametre dönemleri',
        'esitle' => 'Kod ile eşitle',
        'ayar' => 'Site ayarları ve önbellek (otomatik güncellemenin genel anahtarı ve EVDS anahtarı dahil)',
        'yonetici' => 'Yöneticiler',
        'yedek' => 'Yedekleme',
        'islem_kaydi' => 'İşlem kaydı',
        'sistem' => 'Sistem (hata günlüğü, e-Arşiv testi, veritabanı güncelleme)',
    ];

    /** Rol => izinler ('admin' tüm izinlere sahiptir; burada listelenmez). */
    private const ROL_IZIN = [
        'icerik' => ['icerik', 'gorsel'],
        'seo' => ['seo'],
        'hesap' => ['formul', 'parametre', 'esitle'],
    ];

    /** Eski rol adları */
    private const ESKI_ROL = ['editor' => 'icerik'];

    /**
     * Yönetim yolu (admin_path sonrası, baştaki/sondaki / olmadan) => gerekli izin. null = oturum açmış her yönetici.
     * En uzun eşleşen önek kullanılır ('esitle/veritabani' 'esitle'den önce gelir).
     */
    public const YOLLAR = [
        '' => null,
        'parola' => null,
        'profil' => null,
        'giris/dogrulama' => null,
        // Giriş öncesi hesap kurtarma yolları (App.php'de Auth ara katmanı dışında tanımlıdır; burada oturum açmış
        // yönetici için de açık olsun diye null).
        'parola-unuttum' => null,
        'parola-yenile' => null,
        'eposta-onay' => null,
        'araclar' => 'icerik',
        'kategoriler' => 'icerik',
        'menu' => 'icerik',
        'sayfalar' => 'icerik',
        'sayfa-kategorileri' => 'icerik',
        'beyanname-takvimi' => 'icerik',
        'kurum-numaralari' => 'icerik',
        'kurum-talepleri' => 'icerik',
        'hata-bildirimleri' => 'icerik',
        'duyurular' => 'icerik',
        'asistan' => 'icerik',
        'resmi-duyurular' => 'icerik',
        'gorseller' => 'gorsel',
        'seo' => 'seo',
        // Anonim site araması günlüğü (salt okuma): SEO sorumlusu ve tam yönetici ('ayar' yalnız tam yöneticidedir)
        'arama-kayitlari' => 'seo',
        'formuller' => 'formul',
        'parametreler' => 'parametre',
        // Sayfa, sorgu, kaynak ayarları, öneri/geri al: parametre. Genel aç/kapat ve EVDS anahtarı aynı …/ayar yolundadır;
        // controller bunları ayrıca 'ayar' iznine bağlar (OtomatikGuncellemeController::GENEL_IZIN).
        'otomatik-guncelleme' => 'parametre',
        'esitle' => 'esitle',
        'esitle/veritabani' => 'sistem',
        'ayarlar' => 'ayar',
        'eposta' => 'ayar',
        // Ziyaretçi paneli: tam IP içerir (kişisel veri) → yalnız 'ayar' (tam yönetici); IP gösteren ekran açılışı audit_log'a yazılır
        'ziyaretciler' => 'ayar',
        'onbellek-temizle' => 'ayar',
        'yoneticiler' => 'yonetici',
        'yedekleme' => 'yedek',
        'islem-kaydi' => 'islem_kaydi',
        'islem-kaydi/disa-aktar' => 'admin',
        'islem-kaydi/saklama' => 'admin',
        'gunluk' => 'sistem',
        'earsiv-test' => 'sistem',
    ];

    public static function rol(?string $rol): string
    {
        $rol = (string) $rol;
        $rol = self::ESKI_ROL[$rol] ?? $rol;
        return isset(self::ROLLER[$rol]) ? $rol : '';
    }

    public static function rolAdi(?string $rol): string
    {
        return self::ROLLER[self::rol($rol)] ?? 'Tanımsız rol';
    }

    /** @return string[] Rolün izinleri */
    public static function izinler(?string $rol): array
    {
        $rol = self::rol($rol);
        if ($rol === 'admin') {
            return array_keys(self::IZINLER);
        }
        return self::ROL_IZIN[$rol] ?? [];
    }

    /**
     * Rol bu izne sahip mi? İzin 'admin' ise yalnız tam yönetici (requireRole('admin') ile aynı anlam);
     * null/boş izin oturum açmış herkese açıktır. Bilinmeyen izin adı yalnız tam yöneticiye açıktır.
     */
    public static function rolIzinli(?string $rol, ?string $izin): bool
    {
        $rol = self::rol($rol);
        if ($rol === '') {
            return false;
        }
        if ($izin === null || $izin === '') {
            return true;
        }
        if ($rol === 'admin') {
            return true;
        }
        return in_array($izin, self::ROL_IZIN[$rol] ?? [], true);
    }

    /** @param array<string, mixed>|null $user Auth::user() satırı */
    public static function izinVar(?array $user, ?string $izin): bool
    {
        return $user !== null && self::rolIzinli((string) ($user['role'] ?? ''), $izin);
    }

    /**
     * Yönetim alt yolu için gereken izin. Bilinmeyen yol → 'admin' (yalnız tam yönetici).
     * $alt: admin_path sonrası kısım ("araclar/5", "/seo/duzenle", "" …).
     */
    public static function yolIzni(string $alt): ?string
    {
        $alt = self::normalYol($alt);
        $enUzun = null;
        foreach (self::YOLLAR as $onek => $izin) {
            if ($onek === '') {
                if ($alt === '') {
                    return null;
                }
                continue;
            }
            if (($alt === $onek || str_starts_with($alt, $onek . '/')) && ($enUzun === null || strlen($onek) > strlen($enUzun))) {
                $enUzun = $onek;
            }
        }
        return $enUzun === null ? 'admin' : self::YOLLAR[$enUzun];
    }

    /**
     * Yol karşılaştırmalarının TEK biçimi: Router rota eşlemesi ASCII büyük/küçük harf duyarsız (#…$#i) olduğu için
     * yol küçük harfe çevrilir; ardışık eğik çizgiler teke iner, baştaki/sondaki eğik çizgiler ve "." parçaları atılır.
     * ".." içeren yol tanınmaz (boş olmayan, hiçbir öneke uymayan değer → varsayılan-ret).
     */
    public static function normalYol(string $yol): string
    {
        $yol = strtolower(str_replace('\\', '/', $yol));
        $parca = array_values(array_filter(explode('/', $yol), static fn (string $p): bool => $p !== '' && $p !== '.'));
        if (in_array('..', $parca, true)) {
            return '..';
        }
        return implode('/', $parca);
    }

    /** İstek yolu (/yonetim/…) → admin_path sonrası alt yol (normalleştirilmiş); yönetim yolu değilse null. */
    public static function altYol(string $path): ?string
    {
        $admin = self::normalYol((string) Config::get('admin_path', 'yonetim'));
        $path = self::normalYol($path);
        if ($path === $admin) {
            return '';
        }
        if (str_starts_with($path, $admin . '/')) {
            return substr($path, strlen($admin) + 1);
        }
        return null;
    }

    /** Menü öğesi gösterilsin mi? $ozelIzin: admin-nav dosyasındaki dördüncü öğe ('admin', izin adı ya da null). */
    public static function menuGorebilir(?array $user, string $yol, ?string $ozelIzin = null): bool
    {
        if ($user === null) {
            return false;
        }
        if ($ozelIzin !== null && $ozelIzin !== '' && !self::izinVar($user, $ozelIzin)) {
            return false;
        }
        return self::izinVar($user, self::yolIzni($yol));
    }
}
