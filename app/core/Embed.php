<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Gömülebilir araçlar (/gom/{slug}): mali müşavir siteleri hesap araçlarını iframe ile kendi sayfalarına ekler.
 *
 * - Yalnız aktif, modülü (render) olan hesap araçları gömülebilir. Kişisel veri işleyen araçlar ve e-Arşiv
 *   (GİB oturumu) HİÇBİR ZAMAN gömülemez; liste yalnız burada tutulur (EXCLUDED_MODULES).
 * - Yönetimden kapatılabilir: embed_aktif = 0 → /gom/* 404 ve araç sayfasındaki "Bu aracı sitenize ekleyin" bölümü gizli.
 * - /gom yanıtlarında X-Frame-Options gönderilmez; yerine Content-Security-Policy: frame-ancestors gönderilir
 *   (embed_izinli_alanlar boşsa *). Bkz. Response::securityHeaders().
 */
final class Embed
{
    /** Gömülemeyen modüller: e-Arşiv (GİB oturumu), VKN / TCKN / IBAN ve proforma fatura (kişi/firma bilgisi). */
    public const EXCLUDED_MODULES = ['earsiv', 'vkn', 'tckn', 'iban', 'proforma'];

    private static bool $active = false;

    /** Geçerli istek bir gömme sayfası mı (ToolController::embed işaretler). */
    public static function active(): bool
    {
        return self::$active;
    }

    public static function activate(): void
    {
        self::$active = true;
    }

    /** Yönetim ayarı: gömme özelliği açık mı (varsayılan açık). */
    public static function enabled(): bool
    {
        return Settings::get('embed_aktif', '1') === '1';
    }

    /** Araç gömülebilir mi (ayardan bağımsız; aktiflik, modül ve hariç listesi). */
    public static function allows(array $tool): bool
    {
        $module = (string) ($tool['module'] ?? '');
        if ($module === '' || (int) ($tool['is_active'] ?? 0) !== 1 || in_array($module, self::EXCLUDED_MODULES, true)) {
            return false;
        }
        $m = Tools::manifest($module);
        return $m !== null && isset($m['render']) && is_callable($m['render']);
    }

    public static function path(array $tool): string
    {
        return '/gom/' . $tool['slug'];
    }

    /**
     * Hazır gömme kodu (kaçışlanmamış HTML; görünümde e() ile basılır): iframe + altında isteğe bağlı atıf satırı (atif()).
     * Atıf iframe'in DIŞINDADIR: gömen sayfanın kendi HTML'inde yer alır. Kullanıcı silebilir; araç çalışmaya devam eder.
     */
    public static function code(array $tool): string
    {
        return '<iframe src="' . e(url(self::path($tool))) . '" width="100%" height="760" loading="lazy" title="'
            . e((string) $tool['name']) . '" style="border:1px solid #d5dae1;border-radius:6px;max-width:100%"></iframe>' . "\n" . self::atif($tool);
    }

    /**
     * Atıf satırı: bağlantı metni yalnız marka adı (anahtar kelimeli çapa yok), hedef aracın kanonik sayfası. Gizlenmez, zorunlu değildir;
     * arama motorlarının widget bağlantısı kuralı anahtar kelimeli, gizli ya da kaldırılamayan bağlantıları hedefler, bu satır o tanıma girmez.
     */
    public static function atif(array $tool): string
    {
        return '<p style="font-size:13px;margin:4px 0 0">Hesaplama: <a href="' . e(url('/araclar/' . $tool['slug'])) . '">'
            . e(Settings::get('site_name', 'Site Adı')) . '</a></p>';
    }

    /**
     * CSP frame-ancestors değeri. embed_izinli_alanlar: virgül, boşluk ya da satırla ayrılmış alan adları
     * (ör. "ornekmusavirlik.com.tr, *.ornek.com, https://site.com"). Geçersiz girdiler yok sayılır; liste boşsa *.
     */
    public static function frameAncestors(): string
    {
        $raw = Settings::get('embed_izinli_alanlar', '');
        $out = [];
        foreach (preg_split('/[\s,;]+/', strtolower($raw)) ?: [] as $item) {
            $item = rtrim(trim($item), '/');
            if ($item !== '' && preg_match('#^(https?://)?(\*\.)?[a-z0-9]([a-z0-9-]*[a-z0-9])?(\.[a-z0-9]([a-z0-9-]*[a-z0-9])?)*(:\d{1,5})?$#', $item)) {
                $out[$item] = true;
            }
        }
        return $out ? "'self' " . implode(' ', array_keys($out)) : '*';
    }
}
