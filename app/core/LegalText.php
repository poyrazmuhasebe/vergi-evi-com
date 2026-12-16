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
        $html = self::kaynakKontrolu($html);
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
            // Yayındaki hesaplama aracı sayısı (Tools::hesapAraciMi; llms.txt ve alt bilgiyle aynı tanım)
            'arac_sayisi' => static fn (): string => (string) count(Tools::yayindakiHesapAraclari()),
            'site_adresi' => e(url('/')),
            'earsiv_dakika' => (string) self::earsivDakika(),
            'oturum_dakika' => (string) self::oturumDakika(),
            // İş günü ve takvim araçlarında tanımlı dinî bayram yılları (Takvim::bayramlar tek kaynak); yalnız istenirse hesaplanır.
            'bayram_yillari' => static fn (): string => self::bayramYillari(),
            // Çerez tercihi bağlantısı yalnızca onay bandı varsa (GA4 tanımlıysa) anlamlıdır.
            'cerez_tercih' => preg_match('/^G-[A-Z0-9]+$/', Settings::get('ga_id', ''))
                ? 'Onayınızı istediğiniz zaman <a href="#cerez-tercihleri">çerez tercihleri</a> bağlantısından (sayfanın alt kısmında da bulunur) değiştirebilirsiniz; onayı geri aldığınızda analitik çerezler silinir.'
                : 'Şu anda sitede analitik çerez kullanılmadığı için bir tercih yapmanız gerekmez.',
        ];
        // Bilinmeyen yer tutucu sayfada çiğ görünmez: boş metin + hata günlüğü (oran/değer yer tutucuları "ad:anahtar" biçimindedir
        // ve App\Core\RateWidgets'ta çözülür; bu desen iki nokta içermediği için onlara dokunmaz).
        return (string) preg_replace_callback('/\{\{\s*([a-z_]+)\s*\}\}/', static function ($m) use ($map): string {
            if (isset($map[$m[1]])) {
                return $map[$m[1]] instanceof \Closure ? ($map[$m[1]])() : $map[$m[1]];
            }
            Logger::error('İçerik yer tutucusu çözülemedi', ['yer_tutucu' => mb_substr($m[0], 0, 80)]);
            return '';
        }, $html);
    }

    /**
     * Metindeki "Son kontrol: GG.AA.YYYY" (ve "Son kontrol tarihi …" biçimleri) sayfa başındaki "Son güncelleme" tarihiyle yan yana
     * iki ayrı güncellik iddiası gibi okunuyordu: biri içeriğin değiştiği gün, öteki kaynak metinlerin karşılaştırıldığı gün.
     * Sayfanın tek güncellik tarihi "Son güncelleme"dir; içerikteki tarih ne olduğunu açıkça söyleyen ifadeye çevrilir ve makine
     * okunur <time> ile işaretlenir. Kaynak metinler değişmez; panelde yazılan biçim de aynı şekilde gösterilir. Yalnız cümle ya da
     * parantez başındaki ifade çevrilir ("dayanak eşlemesi son kontrol" gibi cümle içi kullanım olduğu gibi kalır).
     */
    public static function kaynakKontrolu(string $html): string
    {
        if (stripos($html, 'on kontrol') === false) {
            return $html;
        }
        return (string) preg_replace_callback(
            '~(?<=>|\(|\. |^)([Ss])on kontrol(?: tarihi)?:? ?(\d{2})\.(\d{2})\.(\d{4})~u',
            static fn (array $m): string => ($m[1] === 'S' ? 'Kaynaklarla' : 'kaynaklarla') . ' son karşılaştırma: <time datetime="'
                . $m[4] . '-' . $m[3] . '-' . $m[2] . '">' . $m[2] . '.' . $m[3] . '.' . $m[4] . '</time>',
            $html
        );
    }

    /**
     * Site oturumunun (MA_OTURUM) gerçek hareketsizlik süresi, dakika: Session::start() oturumu tam olarak
     * session.idle_timeout saniye sonra sıfırlar (alt sınır yok); metin bu süreyi olduğu gibi söyler.
     */
    public static function oturumDakika(): int
    {
        return max(1, intdiv((int) Config::get('session.idle_timeout', 1800), 60));
    }

    /**
     * e-Arşiv GİB oturumunun gerçek hareketsizlik süresi, dakika: ayar en az 5 dk (app/tools/earsiv/State.php::isLoggedIn ile
     * aynı kural); site oturumu daha önce biterse GİB oturumu da onunla kapanır (Session onExpire), bu yüzden ondan uzun olamaz.
     * Yasal metinler, e-Arşiv aracı içeriği ({{earsiv_dakika}}) ve giriş ekranı bu tek değeri gösterir.
     */
    public static function earsivDakika(): int
    {
        return min(max(5, (int) Settings::get('earsiv_idle_minutes', '20')), self::oturumDakika());
    }

    /** Bayram tarihleri tanımlı yıllar: ardışıksa "2024–2030", değilse "2024, 2026 ve 2027". */
    public static function bayramYillari(): string
    {
        $yillar = array_values(array_filter(array_keys(Takvim::bayramlar()), static fn ($y): bool => Takvim::bayramTanimli((int) $y)));
        sort($yillar);
        if ($yillar === []) {
            return '';
        }
        $ilk = (int) $yillar[0];
        $son = (int) end($yillar);
        if (count($yillar) > 1 && $son - $ilk + 1 === count($yillar)) {
            return $ilk . '–' . $son;
        }
        $son = array_pop($yillar);
        return $yillar === [] ? (string) $son : implode(', ', $yillar) . ' ve ' . $son;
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
