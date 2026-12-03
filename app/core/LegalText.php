<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Sayfa içeriklerindeki {{yer_tutucu}} ifadelerini Site Ayarları → Yasal / Veri Sorumlusu değerleriyle doldurur.
 * Böylece KVKK, gizlilik ve iletişim metinlerindeki kişi/adres bilgisi tek yerden yönetilir ve depoya yazılmaz.
 * İçerik önce HtmlSanitizer'dan geçer; buradaki değerler e() ile kaçışlanır.
 */
final class LegalText
{
    public const MISSING = '<strong>[henüz girilmedi]</strong>';

    /** Zorunlu bilgiler (Kurulum kontrollerinde uyarı verilir). */
    public const REQUIRED = ['vs_ad_soyad' => 'Veri sorumlusu ad soyad', 'contact_email' => 'İletişim e-postası', 'contact_address' => 'Adres'];

    public static function apply(string $html): string
    {
        // Kök göreli bağlantılar alt klasör kurulumunda da doğru adrese gitsin.
        $base = rtrim(path('/'), '/');
        if ($base !== '') {
            $html = str_replace('href="/', 'href="' . e($base) . '/', $html);
        }
        if (!str_contains($html, '{{')) {
            return $html;
        }
        $v = static fn (string $k): string => trim(Settings::get($k, ''));
        $or = static fn (string $s): string => $s !== '' ? e($s) : self::MISSING;

        $name = $v('vs_ad_soyad');
        $title = $v('vs_unvan');
        $email = $v('contact_email');
        $map = [
            'ad_soyad' => $or($name),
            'unvan' => $or($title),
            'veri_sorumlusu' => $name !== '' ? e($name . ($title !== '' ? ', ' . $title : '')) : self::MISSING,
            'adres' => $v('contact_address') !== '' ? nl2br(e($v('contact_address')), false) : self::MISSING,
            'eposta' => $or($email),
            'eposta_baglanti' => $email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL)
                ? '<a href="mailto:' . e($email) . '">' . e($email) . '</a>' : self::MISSING,
            'kep_satiri' => $v('vs_kep') !== '' ? '<li><strong>KEP adresi:</strong> ' . e($v('vs_kep')) . '</li>' : '',
            'oda_satiri' => $v('vs_oda') !== '' ? '<li><strong>Bağlı olduğu oda / sicil:</strong> ' . e($v('vs_oda')) . '</li>' : '',
            // Siteyi hazırlayan (Hakkımızda): yalnız ad (unvan yok); ad girilmemişse cümle hiç basılmaz, sayfa noindex olmaz.
            'isleten_cumlesi' => $name !== '' ? 'Site, ' . e($name) . ' tarafından hazırlanır ve güncellenir. ' : '',
            // WhatsApp mesajlarını yanıtlayan mali müşavir/ofis (isteğe bağlı ayar; işleten değildir): doluysa adı, boşsa genel ifade.
            'whatsapp_yanitlayan' => $v('whatsapp_yanitlayan') !== '' ? e($v('whatsapp_yanitlayan')) : 'bir mali müşavir',
            'site_adi' => e(Settings::get('site_name', 'Site Adı')),
            'site_adresi' => e(url('/')),
            // e-Arşiv GİB oturumu: ayar (en az 5 dk), site oturumundan uzun olamaz (app/tools/earsiv/State.php ile aynı kural)
            'earsiv_dakika' => (string) min(
                max(5, (int) Settings::get('earsiv_idle_minutes', '20')),
                max(30, intdiv((int) Config::get('session.idle_timeout', 1800), 60))
            ),
            'oturum_dakika' => (string) max(30, intdiv((int) Config::get('session.idle_timeout', 1800), 60)),
            // Çerez tercihi bağlantısı yalnızca onay bandı varsa (GA4 tanımlıysa) anlamlıdır.
            'cerez_tercih' => preg_match('/^G-[A-Z0-9]+$/', Settings::get('ga_id', ''))
                ? 'Onayınızı istediğiniz zaman <a href="#cerez-tercihleri">çerez tercihleri</a> bağlantısından (sayfanın alt kısmında da bulunur) değiştirebilirsiniz; onayı geri aldığınızda analitik çerezler silinir.'
                : 'Şu anda sitede analitik çerez kullanılmadığı için bir tercih yapmanız gerekmez.',
        ];
        // Bilinmeyen yer tutucu sayfada çiğ görünmez: boş metin + hata günlüğü (oran/değer yer tutucuları "ad:anahtar" biçimindedir
        // ve App\Core\RateWidgets'ta çözülür; bu desen iki nokta içermediği için onlara dokunmaz).
        return (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', static function ($m) use ($map): string {
            if (isset($map[$m[1]])) {
                return $map[$m[1]];
            }
            Logger::error('İçerik yer tutucusu çözülemedi', ['yer_tutucu' => mb_substr($m[0], 0, 80)]);
            return '';
        }, $html);
    }

    /** @return string[] eksik zorunlu bilgilerin etiketleri */
    public static function missing(): array
    {
        $out = [];
        foreach (self::REQUIRED as $k => $label) {
            if (trim(Settings::get($k, '')) === '') {
                $out[] = $label;
            }
        }
        return $out;
    }
}
